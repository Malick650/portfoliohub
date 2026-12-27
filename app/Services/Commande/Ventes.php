<?php

declare(strict_types=1);

namespace App\Services\Commande;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Ventes du centre de commandement (D-095) : mêmes règles que Soldes (montant reçu vérifié, sinon le prix), avec la date du paiement. */
final class Ventes
{
    private const SOURCES = ['paiement' => 'Portfolio', 'paiement_cv' => 'CV', 'paiements' => 'Abonnement'];

    /**
     * Toutes les tentatives de paiement d'une période. @return list<array{type:string,ok:bool,montant:float,frais:float,date:int,user_id:int,plan:?int,devise:string,moyen:string}>
     */
    public static function lignes(string $mode, int $du, int $au): array
    {
        $out = [];
        foreach (self::SOURCES as $table => $type) {
            try {
                if (! Schema::hasTable($table)) {
                    continue;
                }
                $c = array_flip(Schema::getColumnListing($table));
                $env = isset($c['moneroo_env']) ? "COALESCE(NULLIF(moneroo_env,''), LOWER(COALESCE(mode,'')))" : (isset($c['mode']) ? "LOWER(COALESCE(mode,''))" : "''");
                $verif = isset($c['verifie_le']) ? 'verifie_le IS NOT NULL' : '0=1';
                $recu = isset($c['montant_recu']) ? "CASE WHEN $verif AND montant_recu IS NOT NULL THEN montant_recu ELSE montant END" : 'montant';
                $date = 'COALESCE(' . implode(', ', array_filter([isset($c['paye_le']) ? 'paye_le' : null, isset($c['date_paiement']) ? 'date_paiement' : null, 'created_at'])) . ')';
                foreach (DB::table($table)->whereRaw("$env = ?", [$mode])->whereRaw("$date >= ? AND $date < ?", [date('Y-m-d H:i:s', $du), date('Y-m-d H:i:s', $au)])
                    ->selectRaw("statut, user_id, $recu AS recu, " . (isset($c['frais']) ? "CASE WHEN $verif THEN COALESCE(frais,0) ELSE 0 END" : '0') . " AS f, $date AS quand, "
                        . (isset($c['abonnement_id']) ? 'abonnement_id' : 'NULL') . ' AS plan, ' . (isset($c['devise']) ? 'devise' : "'XOF'") . ' AS devise, ' . (isset($c['moyen_libelle']) ? 'moyen_libelle' : 'NULL') . ' AS moyen')
                    ->limit(20000)->get() as $l) {
                    $out[] = ['type' => $type, 'ok' => in_array($l->statut, ['succes', 'success'], true), 'montant' => (float) $l->recu, 'frais' => (float) $l->f, 'date' => (int) strtotime((string) $l->quand),
                        'user_id' => (int) $l->user_id, 'plan' => $l->plan === null ? null : (int) $l->plan, 'devise' => (string) ($l->devise ?: 'XOF'), 'moyen' => (string) $l->moyen];
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $out;
    }

    /** Abonnements en cours et ceux qui se terminent bientôt. @return array{actifs:int,bientot:int,gratuits:int} */
    public static function abonnes(): array
    {
        $q = fn () => DB::table('users')->where('role', 1)->whereRaw('COALESCE(is_guest, 0) = 0');
        $actifs = (int) $q()->whereNotNull('plan')->where('plan_end_date', '>', now())->count();

        return ['actifs' => $actifs, 'bientot' => (int) $q()->whereNotNull('plan')->whereBetween('plan_end_date', [now(), now()->addDays(7)])->count(), 'gratuits' => max(0, (int) $q()->count() - $actifs)];
    }
}
