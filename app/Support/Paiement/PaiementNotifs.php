<?php

namespace App\Support\Paiement;

use App\Services\Billing\Tarifs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Notifications de paiement. Client : réussi ou non abouti (table settings, aucune migration).
 * Administration : texte personnalisé du dernier paiement RÉUSSI (table admin_payment_notifications).
 */
final class PaiementNotifs
{
    private const GARDEES = 30;

    /** Ne lève jamais d'erreur : une notification ne doit pas bloquer un paiement. */
    public static function noter(string $kind, Model $p, bool $reussi): void
    {
        try {
            // Un vieux paiement resté ouvert et soldé aujourd'hui ne dérange pas le client.
            if (! $reussi && $p->created_at && strtotime((string) $p->created_at) < time() - 7 * 86400) {
                return;
            }
            $uid = (int) (($p->collab_user_id ?? null) ?: $p->user_id);
            $cle = $kind . ':' . $p->id;
            $attente = ! $reussi && ($p->moneroo_statut ?? '') === 'pending' && str_contains((string) ($p->motif_echec ?? ''), 'confirmation sur téléphone');
            $url = match ($kind) {
                'abonnement' => '/utilisateur/paiement/' . (int) $p->abonnement_id,
                'cv' => ($p->service ?? null) ? '/utilisateur/service/' . $p->service : '/utilisateur/payer_cv/' . rawurlencode((string) $p->cv_slug),
                default => '/utilisateur/payer/' . rawurlencode((string) $p->portfolio_slug),
            };
            $liste = self::liste($uid);
            foreach ($liste as $e) {
                if ($e['cle'] === $cle && $e['ok'] === $reussi && $e['attente'] === $attente) {
                    return; // déjà signalé
                }
            }
            // Le nouvel état remplace l'ancien ; une réussite retire aussi les « non abouti » du même achat.
            $liste = array_filter($liste, fn ($e) => $e['cle'] !== $cle && ! ($reussi && ! $e['ok'] && $e['url'] === $url));

            $montant = self::montant($p->montant_paye ?? $p->montant, $p->devise_payee ?? $p->devise);
            $objet = ($p->service ?? null) ? 'pour : ' . lcfirst(Tarifs::nom((string) $p->service)) : self::objet($kind, (int) ($p->abonnement_id ?? 0));
            $texte = $reussi
                ? "Vous avez bien effectué votre paiement de {$montant} {$objet}. Merci !"
                : ($attente
                    ? "Votre paiement de {$montant} {$objet} n’est pas confirmé. Refusez toute demande encore affichée sur votre téléphone, puis vous pourrez le relancer."
                    : "Votre paiement de {$montant} {$objet} n’a pas abouti. Vous pouvez le relancer.");

            array_unshift($liste, ['cle' => $cle, 'ok' => $reussi, 'attente' => $attente, 'texte' => $texte, 'url' => $url,
                'maj' => (int) floor(microtime(true) * 1000), 'date' => date('Y-m-d H:i:s'), 'lu' => false]);
            self::ecrire($uid, $liste);
        } catch (\Throwable $e) {
            Log::warning('[paiement] Notification impossible : ' . $e->getMessage());
        }
    }

    /** Du plus récent au plus ancien. */
    public static function liste(int $uid): array
    {
        $liste = array_values((array) json_decode((string) DB::table('settings')->where('setting_key', 'notif_paie_' . $uid)->value('setting_value'), true));

        // Les messages déjà enregistrés avec une parenthèse sont réécrits.
        return array_map(function ($e) {
            $e['texte'] = preg_replace_callback('/ \((abonnement|publication de CV|publication de portfolio)\)/u', fn ($m) => ' ' . ($m[1] === 'abonnement'
                ? self::objet('abonnement', (int) basename($e['url'])) : 'pour la ' . $m[1]), $e['texte']);

            return $e;
        }, $liste);
    }

    public static function visibles(int $uid): array
    {
        return array_values(array_filter(self::liste($uid), fn ($e) => empty($e['masque'])));
    }

    /** La croix : l'entrée est gardée (pas de nouveau signalement) mais n'est plus affichée. */
    public static function masquer(int $uid, string $cle): void
    {
        self::ecrire($uid, array_map(fn ($e) => $e['cle'] === $cle ? ['masque' => true, 'lu' => true] + $e : $e, self::liste($uid)));
    }

    private static function requeteAdmin()
    {
        return DB::table('admin_payment_notifications as n')->leftJoin('users as u', 'u.id', '=', 'n.user_id')
            ->orderByDesc('n.id')->select(['n.id', 'n.type', 'n.user_id', 'n.reference', 'n.montant', 'n.devise', 'n.created_at', 'u.fullname', 'u.email']);
    }

    private static function texteAdmin(object $n): string
    {
        if ($n->type === 'alerte') {
            return 'Alerte de sécurité : ' . $n->reference;   // D-075
        }
        $abo = 0;
        if ($n->type === 'abonnement') {
            $q = DB::table('paiements')->where('user_id', $n->user_id);
            $abo = (int) ((string) $n->reference !== '' ? $q->where('reference', $n->reference) : $q->orderByDesc('id'))->value('abonnement_id');
        }

        return 'Vous avez reçu un nouveau paiement : ' . self::montant($n->montant, $n->devise)
            . ' de ' . (trim((string) $n->fullname) ?: (string) $n->email ?: 'un client') . ' ' . self::objet((string) $n->type, $abo) . '.';
    }

    public static function nonLues(int $uid): int
    {
        return count(array_filter(self::liste($uid), fn ($e) => ! $e['lu']));
    }

    public static function marquerLues(int $uid): void
    {
        if (self::nonLues($uid) > 0) {
            self::ecrire($uid, array_map(fn ($e) => ['lu' => true] + $e, self::liste($uid)));
        }
    }

    public static function vider(int $uid): int
    {
        return DB::table('settings')->where('setting_key', 'notif_paie_' . $uid)->delete();
    }

    /** @return array{id:int,texte:string} dernier paiement réussi, pour l'administration */
    public static function dernierAdmin(): array
    {
        $n = self::requeteAdmin()->first();

        return $n ? ['id' => (int) $n->id, 'texte' => self::texteAdmin($n)] : ['id' => 0, 'texte' => ''];
    }

    private static function objet(string $kind, int $abonnementId = 0): string
    {
        if ($kind === 'service') {
            return 'pour un service à l’unité';
        }
        if ($kind !== 'abonnement') {
            return $kind === 'cv' ? 'pour la publication de CV' : 'pour la publication de portfolio';
        }
        $nom = trim((string) DB::table('abonnements')->where('id', $abonnementId)->value('nom'));
        $nom = trim((string) preg_replace('/^abonnement\s+/iu', '', $nom));

        return rtrim('pour l’abonnement ' . $nom);
    }

    private static function montant($m, $devise): string
    {
        return Devises::montant($m, $devise);
    }

    private static function ecrire(int $uid, array $liste): void
    {
        DB::table('settings')->updateOrInsert(['setting_key' => 'notif_paie_' . $uid],
            ['setting_value' => json_encode(array_slice(array_values($liste), 0, self::GARDEES), JSON_UNESCAPED_UNICODE)]);
    }
}
