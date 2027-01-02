<?php

declare(strict_types=1);

namespace App\Services\Commande;

use App\Support\Paiement\Devises;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Ventes du centre de commandement (D-095) : mêmes règles que Soldes (montant reçu vérifié, sinon le prix), avec la date du paiement. */
final class Ventes
{
    private const SOURCES = ['paiement' => 'Portfolio', 'paiement_cv' => 'CV', 'paiements' => 'Abonnement'];

    /**
     * Toutes les tentatives de paiement d'une période. @return list<array{type:string,ok:bool,montant:float,frais:float,date:int,user_id:int,plan:?int,devise:string,moyen:string,hors:?string}> Montants dans la devise d'affichage (D-103) ; « hors » : montant d'origine d'un paiement impossible à convertir (montant 0).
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
                $date = 'COALESCE(' . implode(', ', array_filter([isset($c['paye_le']) ? 'paye_le' : null, isset($c['date_paiement']) ? 'date_paiement' : null, 'created_at'])) . ', NULL)';
                foreach (DB::table($table)->whereRaw("$env = ?", [$mode])->whereRaw("$date >= ? AND $date < ?", [date('Y-m-d H:i:s', $du), date('Y-m-d H:i:s', $au)])
                    ->selectRaw("*, $date AS quand")->limit(20000)->cursor() as $l) {
                    $v = Devises::valeurs($l);
                    $out[] = ['type' => ($l->service ?? null) ? 'Service' : $type, 'ok' => in_array($l->statut, ['succes', 'success'], true), 'montant' => Devises::affiche($v['recu'] ?? 0.0), 'frais' => Devises::affiche($v['frais'] ?? 0.0), 'date' => (int) strtotime((string) $l->quand),
                        'user_id' => (int) $l->user_id, 'plan' => ($l->abonnement_id ?? null) === null ? null : (int) $l->abonnement_id, 'devise' => Devises::nom(Devises::affichage()), 'moyen' => (string) ($l->moyen_libelle ?? ''),
                        'hors' => $v['recu'] === null ? Devises::montant($l->montant_recu ?? $l->montant, ($l->devise_recue ?? '') ?: ($l->devise ?? '')) : null];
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
