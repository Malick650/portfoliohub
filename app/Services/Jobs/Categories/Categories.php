<?php

namespace App\Services\Jobs\Categories;

use App\Services\Jobs\JobSearchEngine;

/**
 * Registre des catégories du moteur d'offres (13/12/2026).
 *  - « tout » (par défaut, quand l'utilisateur ne choisit rien) : emploi en entier + stages et bourses en passage léger ;
 *  - « emploi », « stage », « bourse » : la catégorie seule, avec toutes ses sources.
 * classer() range chaque offre enregistrée dans une catégorie, d'après son intitulé (puis la recherche qui l'a trouvée).
 */
final class Categories
{
    public const TOUT = 'tout';

    public const LIBELLES = ['tout' => 'Tout', 'emploi' => 'Emploi', 'stage' => 'Stage', 'bourse' => 'Bourse'];

    /** @var array<string, Categorie> */
    private static array $cache = [];

    public static function get(string $cle): Categorie
    {
        $cle = self::cle($cle);
        if ($cle === self::TOUT) {
            $cle = 'emploi';
        }

        return self::$cache[$cle] ??= match ($cle) {
            'stage' => new Stage(),
            'bourse' => new Bourse(),
            default => new Emploi(),
        };
    }

    /** Clé valide (tout | emploi | stage | bourse) ; toute autre valeur = « tout ». */
    public static function cle(?string $cle): string
    {
        $cle = strtolower(trim((string) $cle));

        return isset(self::LIBELLES[$cle]) ? $cle : self::TOUT;
    }

    /** Catégorie d'une offre : bourse ou stage si l'intitulé le dit, sinon celle de la recherche qui l'a trouvée (bourse), sinon emploi. */
    public static function classer(string $titre, string $contrat = '', string $recherche = 'emploi'): string
    {
        $t = JobSearchEngine::norm($titre);
        $recrute = (bool) preg_match('/\b(recrut\w*|poste|postes|emploi|hiring|vacancy|conducteur|chauffeur|expert|consultant)\b/', $t);
        if (preg_match('/\b(' . Bourse::STRICT . ')\b/', $t) && ! preg_match('/\bbourse (de l emploi|des valeurs|du travail)\b/', $t)) {
            return 'bourse';
        }
        if (preg_match('/\b(' . Stage::SIGNAL . ')\b/', $t) || stripos($contrat, 'stage') !== false || stripos($contrat, 'intern') !== false) {
            return 'stage';
        }

        // trouvée par une recherche de bourses sans mot clair : bourse, sauf si l'intitulé annonce un recrutement
        return $recherche === 'bourse' && ! $recrute ? 'bourse' : 'emploi';
    }
}
