<?php

namespace App\Support\Paiement;

use App\Services\Payment\MonerooRetraits;
use App\Support\SecretVault;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * D-060 — Mise à jour d'un retrait d'après Moneroo (GET /v1/payouts/{id}/verify), commune au bouton « Vérifier » de
 * l'administration, au suivi automatique de la page Retraits et au webhook payout.*. Seul Moneroo fait passer un retrait
 * à « réussi » ou « échoué » ; un statut final n'est jamais modifié.
 */
final class RetraitSuivi
{
    /** @return array{success:bool, statut:string, message?:string, technique?:string, moneroo?:string} */
    public static function verifier(array $retrait, ?string $cle = null): array
    {
        $id = (int) ($retrait['id'] ?? 0);
        if (in_array((string) ($retrait['statut'] ?? ''), ['success', 'failed'], true) || empty($retrait['moneroo_payout_id'])) {
            return ['success' => true, 'statut' => (string) ($retrait['statut'] ?? 'pending')];
        }
        $cle ??= self::cle((string) ($retrait['mode'] ?? 'sandbox'));
        if (! $cle) {
            return self::noter($id, ['success' => false, 'statut' => (string) $retrait['statut'], 'message' => 'Clé API introuvable pour le mode ' . ($retrait['mode'] ?? '?') . '.', 'technique' => 'Clé API du mode ' . ($retrait['mode'] ?? '?') . ' absente du moyen de paiement actif.']);
        }

        $r = (new MonerooRetraits($cle))->verifier((string) $retrait['moneroo_payout_id']);
        if (! $r['ok']) {
            return self::noter($id, ['success' => false, 'statut' => (string) $retrait['statut'], 'message' => 'Vérification impossible. ' . (ErreursPasserelle::expliquer((string) $r['erreur'])['cause'] ?? 'Réessayez dans un instant.'), 'technique' => $r['erreur']]);
        }

        $brut = (string) $r['statut'];
        // D-103 : le retrait lu chez Moneroo doit être le nôtre. Sinon (numéro échangé dans la base, erreur chez Moneroo) rien n'est validé ni libéré.
        if ($ecart = self::ecart($retrait, $r['data'])) {
            \App\Services\JournalSecurite::noter('retrait_different', 3, 'retrait n° ' . $id . ' : ' . $ecart);

            return self::noter($id, ['success' => false, 'statut' => (string) $retrait['statut'], 'message' => 'Le retrait lu chez Moneroo ne correspond pas à celui du site (' . $ecart . '). Il reste réservé : comparez avec votre tableau de bord Moneroo.', 'technique' => 'Écart : ' . $ecart]);
        }
        // Horloge de la base (comme created_at), pour que « demandé » et « traité » soient dans le même fuseau.
        $maintenant = DB::raw('CURRENT_TIMESTAMP');
        $maj = ['metadata' => json_encode($r['data']), 'updated_at' => $maintenant];
        $cols = Schema::getColumnListing('retraits');
        if (in_array('moneroo_statut', $cols, true)) {
            $maj += ['moneroo_statut' => mb_substr($brut, 0, 30), 'verifie_le' => $maintenant, 'erreur_technique' => null];
        }
        $q = DB::table('retraits')->where('id', $id)->whereNotIn('statut', ['success', 'failed']);
        if ($brut === 'success') {
            // D-158 : Moneroo peut répondre « success » avec un message d'échec de la passerelle dans la même réponse. Jamais annoncé réussi.
            if ($m = self::contradiction($r['data'])) {
                $essai = strtolower((string) ($retrait['mode'] ?? '')) !== 'live';
                \App\Services\JournalSecurite::noter('retrait_contradictoire', $essai ? 1 : 3, 'retrait n° ' . $id . ' : ' . $m);
                // Argent réel : la somme reste sortie du solde tant qu'un humain n'a pas regardé chez la passerelle.
                $q->update($maj + ['statut' => $essai ? 'failed' : 'success', 'motif_echec' => $m, 'processed_at' => $maintenant]);

                return ['success' => true, 'statut' => $essai ? 'failed' : 'doute', 'message' => $m, 'moneroo' => $brut];
            }
            $q->update($maj + ['statut' => 'success', 'processed_at' => $maintenant]);

            return ['success' => true, 'statut' => 'success', 'moneroo' => $brut];
        }
        if (in_array($brut, ['failed', 'cancelled', 'canceled', 'rejected', 'expired'], true)) {
            // Motif exact de l'opérateur, jamais remplacé ; l'explication simple (ErreursPasserelle) est écrite à côté dans l'administration.
            $motif = MonerooRetraits::motif($r['data']) ?? ('Retrait ' . $brut . ' chez Moneroo (aucun motif communiqué).');
            $q->update($maj + ['statut' => 'failed', 'motif_echec' => $motif, 'processed_at' => $maintenant]);

            return ['success' => true, 'statut' => 'failed', 'message' => $motif, 'moneroo' => $brut];
        }
        $q->update($maj);   // initiated, pending… : reste en attente

        return ['success' => true, 'statut' => 'pending', 'moneroo' => $brut];
    }

    /** Message d'échec de la passerelle glissé dans une réponse « success » ; null si la réponse est cohérente (D-158). */
    public static function contradiction(array $d): ?string
    {
        $g = is_array($d['disburse']['gateway'] ?? null) ? $d['disburse']['gateway'] : [];
        $m = trim(is_string($g['transaction_failure_message'] ?? null) ? $g['transaction_failure_message'] : '') ?: trim(is_string($d['disburse']['failure_message'] ?? null) ? $d['disburse']['failure_message'] : '');
        if ($m !== '' && ! preg_match('/^(success|successful|succeeded|completed|approved|ok|none|null)\b/i', $m)) {
            return mb_substr($m, 0, 250);
        }
        $s = strtolower(trim(is_string($g['transaction_status'] ?? null) ? $g['transaction_status'] : ''));

        return preg_match('/fail|error|reject|declin|cancel|expire/', $s) ? 'Statut de la passerelle : ' . mb_substr($s, 0, 60) : null;
    }

    /** Statut à montrer pour une ligne de la base : celui de la passerelle, contradictions comprises, même pour un ancien retrait. @return array{0:string,1:string} [statut, motif] */
    public static function vu(array $r): array
    {
        $st = (string) ($r['statut'] ?? 'pending');
        $motif = trim((string) ($r['motif_echec'] ?? ''));
        if ($st !== 'success') {
            return [$st, $motif];
        }
        $d = json_decode((string) ($r['metadata'] ?? ''), true);
        $m = is_array($d) ? self::contradiction($d) : null;

        return $m === null ? [$st, ''] : [strtolower((string) ($r['mode'] ?? '')) === 'live' ? 'doute' : 'failed', $m];
    }

    /** @return array{0:string,1:string} libellé et ton (ok, ko, attente) d'un statut montré */
    public static function libelle(string $statut): array
    {
        return ['success' => ['Réussi', 'ok'], 'failed' => ['Échoué', 'ko'], 'doute' => ['À vérifier', 'attente'], 'processing' => ['En cours', 'attente']][$statut] ?? ['En attente', 'attente'];
    }

    /** Ce que la fenêtre de retrait affiche : titre, ton, message de la passerelle et quoi faire. */
    public static function ecran(array $r): array
    {
        [$st, $motif] = self::vu($r);
        [$lib, $ton] = self::libelle($st);
        $x = $motif !== '' ? ErreursPasserelle::expliquer($motif . ' ' . (string) ($r['erreur_technique'] ?? '')) : null;

        return ['statut' => $st, 'ton' => $ton, 'titre' => ['success' => 'Retrait réussi', 'failed' => 'Retrait échoué', 'doute' => 'Retrait à vérifier'][$st] ?? 'En attente de la passerelle', 'libelle' => $lib,
            'passerelle' => $st === 'success' ? '' : $motif,
            'explication' => $x ? trim($x['cause'] . ' ' . $x['faire']) : match ($st) {
                'success' => 'Moneroo et la passerelle confirment l’envoi.',
                'failed' => 'La passerelle n’a pas donné d’autre explication.',
                'doute' => 'Moneroo annonce un succès, mais la passerelle donne ce message. Vérifiez l’arrivée de l’argent avant de recommencer.',
                default => 'Moneroo a reçu la demande. La passerelle n’a pas encore répondu : le statut changera tout seul dans la liste.',
            }];
    }

    /**
     * Retrait dont Moneroo n'a pas répondu à la création : le numéro reçu ensuite est relu chez Moneroo et rattaché par notre référence interne,
     * si le montant est le même. Un webhook ne suffit donc jamais à lui seul.
     */
    public static function rattacher(string $payoutId): ?object
    {
        if (! Schema::hasTable('retraits')) {
            return null;
        }
        // En attente sans numéro, ou déclaré « pas parti » à la main (D-103) : si Moneroo le connaît, c'est Moneroo qui a raison.
        $ouverts = fn () => DB::table('retraits')->whereNull('moneroo_payout_id')->where(fn ($q) => $q->where('statut', 'pending')->orWhere(fn ($x) => $x->where('statut', 'failed')->where('motif_echec', 'like', 'Pas parti%')));
        foreach ($ouverts()->distinct()->pluck('mode') as $mode) {
            $cle = self::cle((string) $mode);
            $r = $cle ? (new MonerooRetraits($cle))->verifier($payoutId) : ['ok' => false];
            $ref = $r['ok'] ? ($r['data']['metadata']['reference'] ?? null) : null;
            if (is_string($ref) && $ref !== '') {
                $q = $ouverts()->where(['reference' => $ref, 'mode' => $mode]);
                $ligne = (clone $q)->first();
                if ($ligne && isset($r['data']['amount']) && self::ecart((array) $ligne, $r['data']) === null && $q->update(['moneroo_payout_id' => $payoutId, 'motif_echec' => null, 'statut' => 'pending'])) {
                    if ($ligne->statut === 'failed') {
                        \App\Services\JournalSecurite::noter('retrait_rouvert', 3, 'retrait ' . $ref);
                    }
                    return DB::table('retraits')->find($ligne->id);
                }
            }
        }

        return null;
    }

    /** Montant, monnaie ou référence différents de notre ligne ; null si tout correspond (une information absente n'est pas un écart). */
    private static function ecart(array $retrait, array $d): ?string
    {
        $m = \App\Services\Payment\MonerooPaiement::nombre($d['amount'] ?? null);
        if ($m !== null && isset($retrait['montant']) && abs($m - (float) $retrait['montant']) > 0.01) {
            return 'montant ' . $m . ' au lieu de ' . (float) $retrait['montant'];
        }
        $c = \App\Services\Payment\MonerooPaiement::codeDevise($d['currency'] ?? null);
        if ($c !== null && ! empty($retrait['devise']) && $c !== Devises::code($retrait['devise'])) {
            return 'monnaie ' . $c . ' au lieu de ' . Devises::code($retrait['devise']);
        }
        $ref = $d['metadata']['reference'] ?? null;
        if (is_string($ref) && str_starts_with($ref, 'RET-') && str_starts_with((string) ($retrait['reference'] ?? ''), 'RET-') && $ref !== $retrait['reference']) {
            return 'référence ' . mb_substr($ref, 0, 40);
        }

        return null;
    }

    public static function cle(string $mode): ?string
    {
        $moyen = \App\Services\Payment\Passerelles::moyen('moneroo');   // jamais la clé d'une autre passerelle (D-146)
        if (! $moyen) {
            return null;
        }
        $k = SecretVault::decrypt(strtolower($mode) === 'live' ? ($moyen->cle_live ?? null) : ($moyen->cle_sandbox ?? null));

        return $k ?: null;
    }

    /** Garde la dernière erreur technique sur le retrait (visible dans l'administration). */
    private static function noter(int $id, array $res): array
    {
        if ($id > 0 && Schema::hasColumn('retraits', 'erreur_technique')) {
            DB::table('retraits')->where('id', $id)->update(['erreur_technique' => mb_substr((string) ($res['technique'] ?? ''), 0, 900), 'verifie_le' => DB::raw('CURRENT_TIMESTAMP')]);
        }

        return $res;
    }
}
