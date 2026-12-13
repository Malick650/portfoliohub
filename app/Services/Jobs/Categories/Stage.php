<?php

namespace App\Services\Jobs\Categories;

/**
 * STAGE : stages, alternance, apprentissage, internships. Google Jobs avec le mot « stage » de la langue du pays,
 * sites de stages ET sites d'emploi du pays (beaucoup de stages y sont publiés), sites de stages valables partout
 * (organisations internationales), publications LinkedIn et Facebook.
 */
class Stage extends Categorie
{
    /** Mot « stage » par langue (requête Google Jobs et recherche vide). */
    public const MOT = ['fr' => 'stage', 'en' => 'internship', 'es' => 'prácticas', 'pt' => 'estágio', 'ar' => 'stage'];

    public const RESEAUX = [
        'fr' => ['"offre de stage"', 'stagiaire', '"stage de"', 'alternance', '"recrute un stagiaire"'],
        'en' => ['internship', '"intern"', '"internship opportunity"', 'trainee', 'graduate programme'],
        'es' => ['prácticas', 'becario', 'pasantía', '"oferta de prácticas"'],
        'pt' => ['estágio', 'estagiário', '"vaga de estágio"'],
        'ar' => ['internship', 'stage', 'stagiaire'],
    ];

    /** « intern » seul ou « internship » (jamais « international », « interne ») ; pas de « vie » (trop courant). */
    public const SIGNAL = 'stages?|stagiaires?|interns?|internships?|alternance|alternant\w*|apprenti\w*|trainee\w*|graduate program\w*|practicas|becari\w*|pasant\w*|estagi\w*|service civique';

    public function cle(): string
    {
        return 'stage';
    }

    public function libelle(): string
    {
        return 'Stage';
    }

    public function requeteJobs(string $q, string $lang): ?string
    {
        $mot = self::MOT[$lang] ?? 'internship';

        return trim($mot . ' ' . $q);
    }

    public function requeteVide(string $lang): string
    {
        return self::MOT[$lang] ?? 'internship';
    }

    public function motsDecouverte(string $lang): string
    {
        return ['fr' => '"offre de stage" stagiaire', 'es' => 'prácticas becario', 'pt' => 'vaga estágio', 'ar' => 'internship stage'][$lang] ?? 'internship intern';
    }

    public function motsReseaux(string $lang): array
    {
        return self::RESEAUX[$lang] ?? self::RESEAUX['en'];
    }

    public function signal(): string
    {
        return self::SIGNAL;
    }

    public function categoriesSites(): array
    {
        return ['stage', 'emploi'];
    }
}
