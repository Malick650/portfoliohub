<?php

namespace App\Services\Jobs\Categories;

/**
 * BOURSE : bourses d'études, programmes financés, fellowships. Google Jobs ne les connaît pas : la recherche passe par
 * les sites de bourses (mondiaux « XX » et du pays, app/Services/Jobs/Sites/Bourses.php), la découverte de nouveaux
 * sites, et les publications LinkedIn / Facebook. Le pays choisi est celui du candidat : la requête le nomme
 * (« bourse … Bénin ») pour faire remonter les bourses ouvertes à ses ressortissants.
 */
class Bourse extends Categorie
{
    public const MOT = ['fr' => 'bourse d\'études', 'en' => 'scholarship', 'es' => 'beca', 'pt' => 'bolsa de estudos', 'ar' => 'scholarship'];

    public const RESEAUX = [
        'fr' => ['bourse', '"bourses d\'études"', '"appel à candidatures"', '"entièrement financée"', 'scholarship'],
        'en' => ['scholarship', '"fully funded"', 'fellowship', '"call for applications"'],
        'es' => ['beca', 'becas', '"convocatoria"'],
        'pt' => ['bolsa', '"bolsas de estudo"', 'edital'],
        'ar' => ['scholarship', 'منحة', 'bourse'],
    ];

    public const SIGNAL = 'bourse\w*|scholarship\w*|fellowship\w*|beca\b|becas\b|bolsa\w*|appel a candidature\w*|call for application\w*|fully funded|entierement financ\w*|programme financ\w*|grant\w*|erasmus|chevening|fulbright|daad|mastercard foundation';

    /** Mots qui SUFFISENT à classer une annonce en bourse (« appel à candidatures » seul ne suffit pas : souvent un recrutement). */
    public const STRICT = 'bourses?|scholarships?|fellowships?|beca|becas|bolsas?|fully funded|entierement financ\w*|erasmus|chevening|fulbright|daad|mastercard foundation|allocations? d etudes';

    public function cle(): string
    {
        return 'bourse';
    }

    public function libelle(): string
    {
        return 'Bourse';
    }

    public function requeteJobs(string $q, string $lang): ?string
    {
        return null;
    }

    public function requeteVide(string $lang): string
    {
        return self::MOT[$lang] ?? 'scholarship';
    }

    public function motsDecouverte(string $lang): string
    {
        return ['fr' => 'bourse "appel à candidatures" 2026 OR 2027', 'es' => 'beca convocatoria 2026 OR 2027', 'pt' => 'bolsa edital 2026 OR 2027'][$lang] ?? 'scholarship "fully funded" 2026 OR 2027';
    }

    public function motsReseaux(string $lang): array
    {
        return self::RESEAUX[$lang] ?? self::RESEAUX['en'];
    }

    public function signal(): string
    {
        return self::SIGNAL;
    }
}
