<?php

namespace App\Services\Jobs\Sites;

/**
 * Sites de départ du répertoire job_sites, par pays et par catégorie (13/12/2026).
 * Ils entrent au répertoire au premier passage du pays (actifs) ; ensuite le moteur apprend seul : chaque recherche
 * découvre d'abord de NOUVEAUX sites (les sites connus sont exclus de la requête), puis interroge les sites connus
 * qui rapportent le plus ; tout site où une offre est trouvée est mémorisé pour les recherches suivantes de tous
 * les utilisateurs.
 */
final class Repertoire
{
    /** @return list<string> domaines (sans www) */
    public static function depart(string $pays, string $cat): array
    {
        $liste = match ($cat) {
            'bourse' => Bourses::pour($pays),
            default => array_merge(Afrique::pour($pays, $cat), Europe::pour($pays, $cat), Monde::pour($pays, $cat)),
        };

        return array_values(array_unique(array_map('strtolower', $liste)));
    }
}
