<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Recherche;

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
        $palier = max(1, min(Reglages::entier('paliers_max') ?: 4, $palier));
        $budget = Budget::ouvrirChasse($palier);
        $services = $cat === Services::TOUT ? Services::PARTS_TOUT : [Services::cle($cat) => 1.0];
        $out = [];
        foreach ($services as $service => $part) {
            $b = $part >= 1.0 ? $budget : ($service === 'emploi' ? (int) ceil($budget * $part) : max(1, (int) round($budget * $part)));
            $c = new Contexte($pays, $service, $q, ville: $ville, palier: $palier, userId: $userId);
            $r = Chasse::declencher($c, $b);
            if ($r['ulid'] !== '') {
                $out[] = Chasse::etat($r['ulid']) + ['service' => $service];
            }
        }

        return $out;
    }

    public static function visiteur(int $userId): bool
    {
        return (int) DB::table('users')->where('id', $userId)->value('is_guest') === 1;
    }
}
