<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Budget;

use App\Models\User;
use App\Services\Billing\QuotaRecherche;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Noyau\Verrou;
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
        $user = $userId ? QuotaRecherche::reste(User::find($userId)) : PHP_INT_MAX;   // limite du plan (jour et mois)

        return max(0, min($chasse, $global, $user));
    }

    /**
     * Réserve un appel SerpApi pour la chasse et choisit la clé. null = limite atteinte (chasse, compte, global ou clés).
     * L'appel est COMPTÉ ici, sous verrou, avant d'être envoyé : des tâches lancées en même temps ne peuvent pas
     * dépasser la limite du compte, ni celles de la page « API ».
     *
     * @return array{id:int,cle:string}|null
     */
    public static function reserverSerp(int $chasseId, ?int $userId): ?array
    {
        // solde relu chez le fournisseur (appel réseau) avant de prendre le verrou
        // comme avant : on s'arrête à la première clé qui a du solde (les autres ne sont pas interrogées)
        $verifiee = null;
        foreach (ComptesCles::utilisables(self::SERP) as $k) {
            if (ComptesCles::verifierSolde($k['id'], $k['cle'])) {
                $verifiee = $k['id'];
                break;
            }
        }
        if ($verifiee === null) {
            return null;
        }

        // verrou de 5 s, attente de 8 s : un verrou abandonné expire avant que les autres recherches renoncent
        return Verrou::sous('serp:reserve', 5, function () use ($chasseId, $userId, $verifiee) {
            if (ComptesCles::totalDuJour(self::SERP) >= Reglages::entier('serp_global_jour')) {
                return null;
            }
            // la clé vérifiée si elle est encore sous ses limites, sinon la suivante (le relais entre clés est gardé)
            $libres = ComptesCles::utilisables(self::SERP);
            $memes = array_values(array_filter($libres, fn ($k) => $k['id'] === $verifiee));
            $choix = $memes[0] ?? $libres[0] ?? null;
            if ($choix === null) {
                return null;
            }
            $pris = DB::table('chasses')->where('id', $chasseId)->whereColumn('appels_serp', '<', 'budget_serp')
                ->update(['appels_serp' => DB::raw('appels_serp + 1')]);
            if ($pris !== 1) {
                return null;
            }
            if ($userId && ! QuotaRecherche::reserver($userId)) {
                DB::table('chasses')->where('id', $chasseId)->update(['appels_serp' => DB::raw('appels_serp - 1')]);

                return null;
            }
            ComptesCles::compter(self::SERP, $choix['id'], false);

            return $choix;
        }, 8.0);
    }

    /** Appel d'IA permis pour cette chasse (ia_par_chasse) et aujourd'hui (ia_global_jour) ; réservé si oui. */
    public static function reserverIa(?int $chasseId): bool
    {
        // compte d'IA gratuit : 50 demandes par jour pour tout le site ; le moteur n'en prend qu'une part, le reste est aux utilisateurs (D-090)
        $max = \App\Services\Ai\LimiteIa::gratuit() ? min(Reglages::entier('ia_global_jour'), Reglages::entier('ia_gratuite_moteur_jour')) : Reglages::entier('ia_global_jour');
        if (\App\Services\Ai\LimiteIa::epuisee() || ComptesCles::totalDuJour(self::IA) >= $max) {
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
