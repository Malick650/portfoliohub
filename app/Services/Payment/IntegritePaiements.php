<?php

namespace App\Services\Payment;

use App\Services\JournalSecurite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Sceau d'intégrité (D-075) : chaque paiement réussi et chaque formule payante portent une signature calculée avec la clé du site (APP_KEY).
 * Quelqu'un qui modifie la base directement ne connaît pas cette clé : la ligne modifiée n'a plus un sceau valable, donc elle ne donne aucun droit,
 * l'administration est prévenue, et le paiement est relu chez Moneroo (PaymentService::actualiser).
 * Changer APP_KEY annule tous les sceaux : les paiements se rescellent en relisant Moneroo, les formules offertes sont à réactiver.
 */
final class IntegritePaiements
{
    public const TABLES = ['abonnement' => 'paiements', 'portfolio' => 'paiement', 'cv' => 'paiement_cv'];
    private const REUSSIS = ['success', 'succes'];

    // ───────────────────────────── Paiements ─────────────────────────────

    public static function sceau(string $kind, array|object $p): string
    {
        $p = (array) $p;
        $t = fn (string $c) => trim((string) ($p[$c] ?? ''));
        $n = fn (string $c) => ($p[$c] ?? null) === null || $p[$c] === '' ? '' : number_format((float) $p[$c], 2, '.', '');

        return self::signer([
            $kind, (int) $p['id'], (int) ($p['user_id'] ?? 0), (int) ($p[['abonnement' => 'abonnement_id', 'portfolio' => 'portfolio_id', 'cv' => 'cv_id'][$kind]] ?? 0),
            (int) ($p['collab_user_id'] ?? 0), $n('montant'), strtoupper($t('devise')), $t('mode'), $t('reference'), $t('moneroo_payment_id'), $t('statut'),
            $n('montant_paye'), strtoupper($t('devise_payee')), $t('payeur_numero'),
            // Service à l'unité (D-144) : ce qui a été acheté est scellé aussi. Les anciens sceaux restent valables.
            ...($t('service') !== '' ? [$t('service'), $t('quantite'), $t('modifications')] : []),
        ]);
    }

    /** Un paiement non réussi ne donne aucun droit : il n'a pas besoin de sceau. */
    public static function valide(string $kind, array|object $p): bool
    {
        $a = (array) $p;

        return ! self::actif(self::TABLES[$kind], 'sceau') || ! in_array((string) ($a['statut'] ?? ''), self::REUSSIS, true)
            || hash_equals(self::sceau($kind, $a), (string) ($a['sceau'] ?? ''));
    }

    /** Relit la ligne telle que la base l'a gardée (arrondis compris), puis la scelle. */
    public static function sceller(string $kind, int $id): void
    {
        $table = self::TABLES[$kind];
        if (self::colonne($table, 'sceau') && ($p = DB::table($table)->find($id))) {
            DB::table($table)->where('id', $id)->update(['sceau' => in_array((string) $p->statut, self::REUSSIS, true) ? self::sceau($kind, $p) : null]);
        }
    }

    public static function scellerModele(string $kind, Model $p): void
    {
        self::sceller($kind, (int) $p->id);
    }

    /** Paiement réussi ET authentique pour ce document : seule preuve acceptée pour débloquer un CV ou un portfolio. */
    public static function documentPaye(string $kind, int $itemId): bool
    {
        $table = self::TABLES[$kind];
        if ($itemId <= 0 || ! Schema::hasTable($table)) {   // 0 = achat d'un service, jamais un document
            return false;
        }

        return DB::table($table)->where([$kind . '_id' => $itemId, 'statut' => 'success'])->get()->contains(fn ($p) => ($p->service ?? null) === null && self::valide($kind, $p));
    }

    // ───────────────────────────── Formules des comptes ─────────────────────────────

    public static function sceauFormule(int $userId, mixed $plan, mixed $fin): string
    {
        return self::signer(['formule', $userId, (int) $plan, substr((string) $fin, 0, 10)]);
    }

    /** À appeler après CHAQUE écriture légitime de users.plan / users.plan_end_date. */
    public static function scellerFormule(int $userId): void
    {
        if (self::colonne('users', 'plan_sceau') && ($u = DB::table('users')->where('id', $userId)->first(['id', 'plan', 'plan_end_date']))) {
            DB::table('users')->where('id', $userId)->update(['plan_sceau' => self::sceauFormule($userId, $u->plan, $u->plan_end_date)]);
        }
    }

    /** La formule payante de ce compte a-t-elle été écrite par le site ? Sinon elle ne donne aucun droit payant. */
    public static function formuleValide(int $userId): bool
    {
        if (! self::actif('users', 'plan_sceau')) {
            return true;
        }
        $u = DB::table('users')->where('id', $userId)->first(['plan', 'plan_end_date', 'plan_sceau']);
        if (! $u || hash_equals(self::sceauFormule($userId, $u->plan, $u->plan_end_date), (string) $u->plan_sceau)) {
            return true;
        }
        self::alerter('formule_falsifiee', "La formule du compte n° {$userId} a été modifiée directement dans la base. Elle est ignorée ; réactivez-la depuis la fiche du client si elle est légitime.", $userId, "formule:{$userId}");

        return false;
    }

    // ───────────────────────────── Alertes ─────────────────────────────

    /** Journal de sécurité + notification de l'administration, une fois par jour et par sujet. */
    public static function alerter(string $type, string $message, ?int $userId, string $sujet, int $gravite = JournalSecurite::GRAVE): void
    {
        if (! Cache::add('ph-integrite:' . sha1($type . $sujet), 1, 86400)) {
            return;
        }
        Log::critical('[intégrité] ' . $message);
        JournalSecurite::noter($type, $gravite, $message, $userId);
        try {
            DB::table('admin_payment_notifications')->insert(['type' => 'alerte', 'user_id' => (int) $userId, 'montant' => 0, 'devise' => 'XOF',
                'reference' => mb_substr($message, 0, 250), 'is_read' => 0, 'created_at' => now()]);
        } catch (\Throwable $e) {
            Log::warning('[intégrité] Notification impossible : ' . $e->getMessage());
        }
    }

    // ───────────────────────────── outils ─────────────────────────────

    private static function signer(array $valeurs): string
    {
        return hash_hmac('sha256', json_encode($valeurs, JSON_UNESCAPED_UNICODE), hash_hmac('sha256', 'portfoliohub.integrite.v1', (string) config('app.key'), true));
    }

    private static function actif(string $table, string $colonne): bool
    {
        return config('portfoliohub.integrite', true) && self::colonne($table, $colonne);
    }

    private static array $colonnes = [];

    private static function colonne(string $table, string $colonne): bool
    {
        $cle = DB::getDefaultConnection() . '.' . $table . '.' . $colonne;

        return (self::$colonnes[$cle] ?? false) ?: (self::$colonnes[$cle] = Schema::hasTable($table) && Schema::hasColumn($table, $colonne));
    }
}
