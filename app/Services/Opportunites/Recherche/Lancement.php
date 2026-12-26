<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Recherche;

use App\Models\User;
use App\Services\Billing\QuotaRecherche;
use App\Services\Opportunites\Budget\Budget;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Pays;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Orchestration\Chasse;
use App\Services\Opportunites\Services\Registre as Services;
use Illuminate\Support\Facades\DB;

/**
 * Lance (ou rejoint) les chasses d'une recherche faite par un utilisateur inscrit (R1). Aucun appel externe ici.
 *  - « Tout » : trois chasses liées (emploi, stage, bourse) qui se partagent le budget 60 / 20 / 20 ;
 *  - « Tous les pays » : aucune chasse, la base seulement ;
 *  - compte visiteur : aucune chasse (test d'acceptation 7).
 */
final class Lancement
{
    /** @return list<array<string,mixed>>  états des chasses (pour le navigateur) */
    public static function chasses(int $userId, string $q, string $ville, string $pays, string $cat, int $palier = 1): array
    {
        if ($userId <= 0 || $pays === Pays::TOUS || $pays === '' || self::visiteur($userId)) {
            return [];
        }
        if (QuotaRecherche::reste(User::find($userId)) <= 0) {
            return [];   // limite du plan atteinte : aucune nouvelle recherche en direct
        }
        $palier = max(1, min(Reglages::entier('paliers_max') ?: 4, $palier));
        $budget = Budget::ouvrirChasse($palier);
        $services = $cat === Services::TOUT ? Services::PARTS_TOUT : [Services::cle($cat) => 1.0];
        $out = [];
        foreach ($services as $service => $part) {
            $b = $part >= 1.0 ? $budget : ($service === 'emploi' ? (int) ceil($budget * $part) : max(1, (int) round($budget * $part)));
            $c = new Contexte($pays, $service, $q, famille: \App\Services\Opportunites\Classement\Intitules::famille($q), ville: $ville, palier: $palier, userId: $userId);
            $r = Chasse::declencher($c, $b);
            if ($r['ulid'] !== '') {
                $out[] = Chasse::etat($r['ulid']) + ['service' => $service];
            }
        }

        return $out;
    }

    /**
     * Palier de la prochaine chasse pour une recherche refaite (19/12/2026) : « Rechercher » à nouveau ne rejoue plus la même
     * chasse pendant cache_heures. Palier 1 si rien de récent ; une chasse identique en cours est rejointe ; une chasse identique
     * terminée récemment fait passer au palier suivant (synonymes, pays entier, autres réseaux), jusqu'à paliers_max.
     */
    public static function palierSuivant(string $q, string $ville, string $pays, string $cat): int
    {
        $max = max(1, Reglages::entier('paliers_max') ?: 4);
        if ($pays === Pays::TOUS || $pays === '') {
            return 1;
        }
        $service = $cat === Services::TOUT ? (string) array_key_first(Services::PARTS_TOUT) : Services::cle($cat);
        $duree = Reglages::entier('chasse_duree_max_s');
        for ($p = 1; $p <= $max; $p++) {
            $cle = (new Contexte($pays, $service, $q, ville: $ville, palier: $p))->cle();
            if (DB::table('chasses')->where('cle', $cle)->whereIn('statut', ['attente', 'en_cours'])->where('created_at', '>=', now()->subSeconds($duree + 120))->exists()) {
                return $p;   // la même recherche tourne déjà à ce palier : on la suit
            }
            $finie = DB::table('chasses')->where('cle', $cle)->where('statut', 'terminee')
                ->where(fn ($q) => $q->whereNull('motif_fin')->orWhere('motif_fin', '<>', 'compte'))
                ->where('fin_le', '>=', now()->subHours(max(1, Reglages::entier('cache_heures'))))->exists();
            if (! $finie) {
                return $p;
            }
        }

        return $max;   // tout a déjà été fouillé récemment : la chasse du dernier palier est rejointe (aucun appel en plus)
    }

    public static function visiteur(int $userId): bool
    {
        return (int) DB::table('users')->where('id', $userId)->value('is_guest') === 1;
    }
}
