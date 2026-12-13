<?php

namespace App\Services\Jobs\Categories;

/**
 * EMPLOI : CDI, CDD, missions. Toutes les sources servent : listes des sites locaux lues directement, Google Jobs
 * localisé, sites du répertoire (découverte puis sites connus), publications LinkedIn et Facebook.
 */
class Emploi extends Categorie
{
    public const RESEAUX = [
        'fr' => ['recrute', 'recrutement', '"offre d\'emploi"', 'hiring'],
        'en' => ['hiring', '"we are hiring"', 'vacancy', '"job opening"', 'recruiting'],
        'es' => ['"se busca"', 'vacante', 'contratando', '"oferta de empleo"', 'hiring'],
        'pt' => ['vaga', 'contratando', '"oferta de emprego"', 'recrutamento', 'hiring'],
        'ar' => ['hiring', 'recrute', 'vacancy', 'توظيف'],
    ];

    public const SIGNAL = 'recrut\w*|h f|f h|poste|offre|cdi|cdd|stage\w*|hiring|avis de|appel a candidature|vacance|vacanc\w*|job opening|we are hiring|recruiting'
        . '|se busca|vacante|contratando|oferta de empleo|empleo|vaga|vagas|oferta de emprego|emprego|recrutamento';

    public function cle(): string
    {
        return 'emploi';
    }

    public function libelle(): string
    {
        return 'Emploi';
    }

    public function requeteJobs(string $q, string $lang): ?string
    {
        return $q;
    }

    public function requeteVide(string $lang): string
    {
        return ['fr' => 'emploi', 'es' => 'empleo', 'pt' => 'emprego'][$lang] ?? 'jobs';
    }

    public function motsDecouverte(string $lang): string
    {
        return ['fr' => 'offre emploi recrutement', 'es' => 'oferta empleo vacante', 'pt' => 'vaga emprego', 'ar' => 'jobs vacancy'][$lang] ?? 'jobs vacancy hiring';
    }

    public function motsReseaux(string $lang): array
    {
        return self::RESEAUX[$lang] ?? self::RESEAUX['en'];
    }

    public function signal(): string
    {
        return self::SIGNAL;
    }

    public function lectureDirecte(): bool
    {
        return true;
    }

    /** Les sites d'emploi sont propres à chaque pays (pas de « monde entier »). */
    public function paysSites(string $pays): array
    {
        return [$pays];
    }
}
