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
            return self::noter($id, ['success' => false, 'statut' => (string) $retrait['statut'], 'message' => 'Vérification impossible : ' . $r['erreur'], 'technique' => $r['erreur']]);
        }

        $brut = (string) $r['statut'];
        // Horloge de la base (comme created_at), pour que « demandé » et « traité » soient dans le même fuseau.
        $maintenant = DB::raw('CURRENT_TIMESTAMP');
        $maj = ['metadata' => json_encode($r['data']), 'updated_at' => $maintenant];
        $cols = Schema::getColumnListing('retraits');
        if (in_array('moneroo_statut', $cols, true)) {
            $maj += ['moneroo_statut' => mb_substr($brut, 0, 30), 'verifie_le' => $maintenant, 'erreur_technique' => null];
        }
        $q = DB::table('retraits')->where('id', $id)->whereNotIn('statut', ['success', 'failed']);
        if ($brut === 'success') {
            $q->update($maj + ['statut' => 'success', 'processed_at' => $maintenant]);

            return ['success' => true, 'statut' => 'success', 'moneroo' => $brut];
        }
        if (in_array($brut, ['failed', 'cancelled', 'canceled', 'rejected', 'expired'], true)) {
            $motif = MonerooRetraits::motif($r['data']) ?? ('Retrait ' . $brut . ' chez Moneroo (aucun motif communiqué).');
            $q->update($maj + ['statut' => 'failed', 'motif_echec' => $motif, 'processed_at' => $maintenant]);

            return ['success' => true, 'statut' => 'failed', 'message' => $motif, 'moneroo' => $brut];
        }
        $q->update($maj);   // initiated, pending… : reste en attente

        return ['success' => true, 'statut' => 'pending', 'moneroo' => $brut];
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
        foreach (DB::table('retraits')->where('statut', 'pending')->whereNull('moneroo_payout_id')->distinct()->pluck('mode') as $mode) {
            $cle = self::cle((string) $mode);
            $r = $cle ? (new MonerooRetraits($cle))->verifier($payoutId) : ['ok' => false];
            $ref = $r['ok'] ? ($r['data']['metadata']['reference'] ?? null) : null;
            if (is_string($ref) && $ref !== '') {
                $q = DB::table('retraits')->where(['reference' => $ref, 'mode' => $mode, 'statut' => 'pending'])->whereNull('moneroo_payout_id');
                $ligne = (clone $q)->first();
                if ($ligne && (int) round((float) $ligne->montant) === (int) round((float) ($r['data']['amount'] ?? -1)) && $q->update(['moneroo_payout_id' => $payoutId, 'motif_echec' => null])) {
                    return DB::table('retraits')->find($ligne->id);
                }
            }
        }

        return null;
    }

    public static function cle(string $mode): ?string
    {
        $moyen = DB::table('moyens_paiements')->where('active', 1)->first();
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
