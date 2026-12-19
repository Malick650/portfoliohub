<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Budget;

use App\Services\Opportunites\Noyau\Reglages;
use Illuminate\Support\Facades\DB;

/**
 * Plafonds des appels payants (R3) : par chasse, par utilisateur et par jour, par clé (jour et mois), global par jour.
 * La réservation d'un appel pour une chasse est atomique en base (UPDATE … WHERE appels_serp < budget_serp) :
 * elle tient même si plusieurs tâches d'une même chasse tournent sur plusieurs serveurs (test d'acceptation 3).
 */
final class Budget
{
    public const SERP = 'serpapi';
    public const IA = 'openrouter_opp';

    /** Budget SerpApi d'une chasse selon son palier (palier 1 : serp_par_chasse ; chaque palier suivant ajoute serp_par_palier_suivant). */
    public static function ouvrirChasse(int $palier): int
    {
        return Reglages::entier('serp_par_chasse') + max(0, $palier - 1) * Reglages::entier('serp_par_palier_suivant');
    }

    /** Vérification sans réserver (pour le planificateur et l'affichage). */
    public static function peutSerp(int $chasseId, ?int $userId): bool
    {
        return self::restantSerp($chasseId, $userId) > 0 && ComptesCles::utilisables(self::SERP) !== [];
    }

    public static function restantSerp(int $chasseId, ?int $userId): int
    {
        $c = DB::table('chasses')->where('id', $chasseId)->first(['appels_serp', 'budget_serp']);
        if (! $c) {
            return 0;
        }
        $chasse = (int) $c->budget_serp - (int) $c->appels_serp;
        $global = Reglages::entier('serp_global_jour') - ComptesCles::totalDuJour(self::SERP);
        $user = $userId ? Reglages::entier('serp_par_utilisateur_jour') - self::usageUtilisateur($userId, 'serp') : PHP_INT_MAX;

        return max(0, min($chasse, $global, $user));
    }

    /**
     * Réserve un appel SerpApi pour la chasse et choisit la clé. null = budget atteint (chasse, utilisateur, global ou clés).
     *
     * @return array{id:int,cle:string}|null
     */
    public static function reserverSerp(int $chasseId, ?int $userId): ?array
    {
        if (ComptesCles::totalDuJour(self::SERP) >= Reglages::entier('serp_global_jour')) {
            return null;
        }
        if ($userId && self::usageUtilisateur($userId, 'serp') >= Reglages::entier('serp_par_utilisateur_jour')) {
            return null;
        }
        $pris = DB::table('chasses')->where('id', $chasseId)->whereColumn('appels_serp', '<', 'budget_serp')
            ->update(['appels_serp' => DB::raw('appels_serp + 1')]);
        if ($pris !== 1) {
            return null;
        }
        foreach (ComptesCles::utilisables(self::SERP) as $k) {
            if (ComptesCles::verifierSolde($k['id'], $k['cle'])) {
                if ($userId) {
                    self::ajouterUsage($userId, 'serp');
                }

                return $k;
            }
        }
        DB::table('chasses')->where('id', $chasseId)->update(['appels_serp' => DB::raw('appels_serp - 1')]);   // aucune clé : on rend la place

        return null;
    }

    /** Appel d'IA permis pour cette chasse (ia_par_chasse) et aujourd'hui (ia_global_jour) ; réservé si oui. */
    public static function reserverIa(?int $chasseId): bool
    {
        if (ComptesCles::totalDuJour(self::IA) >= Reglages::entier('ia_global_jour')) {
            return false;
        }
        if ($chasseId) {
            $pris = DB::table('chasses')->where('id', $chasseId)->where('appels_ia', '<', Reglages::entier('ia_par_chasse'))
                ->update(['appels_ia' => DB::raw('appels_ia + 1')]);
            if ($pris !== 1) {
                return false;
            }
        }
        ComptesCles::compter(self::IA, 0, false);

        return true;
    }

    public static function usageUtilisateur(int $userId, string $col): int
    {
        return (int) DB::table('usage_utilisateur_jour')->where(['user_id' => $userId, 'jour' => date('Y-m-d')])->value($col);
    }

    public static function ajouterUsage(int $userId, string $col): void
    {
        $w = ['user_id' => $userId, 'jour' => date('Y-m-d')];
        DB::table('usage_utilisateur_jour')->insertOrIgnore($w + ['serp' => 0, 'ia' => 0, 'chasses' => 0]);
        DB::table('usage_utilisateur_jour')->where($w)->update([$col => DB::raw($col . ' + 1')]);
    }

    /** Le budget global du jour est-il épuisé ? (message neutre « Je reprends la recherche approfondie demain ») */
    public static function epuiseAujourdhui(): bool
    {
        return ComptesCles::totalDuJour(self::SERP) >= Reglages::entier('serp_global_jour');
    }
}
