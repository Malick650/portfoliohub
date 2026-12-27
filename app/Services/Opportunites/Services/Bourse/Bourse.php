<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Services\Bourse;

use App\Services\Opportunites\Noyau\Texte;
use App\Services\Opportunites\Services\Service;

/** Service Bourse : bourses d'études, fellowships, programmes de mobilité. Pas sur Google Jobs. */
final class Bourse extends Service
{
    private const DECLENCHEURS = [
        'fr' => ['bourse d etudes', 'bourse', 'appel a candidatures', 'entierement financee', 'bourse de master', 'bourse doctorale', 'programme de mobilite'],
        'en' => ['scholarship', 'fully funded', 'fellowship', 'call for applications', 'grant', 'phd position'],
        'pt' => ['bolsa de estudo', 'bolsas', 'candidaturas abertas'],
        'de' => ['stipendium', 'stipendien', 'forderprogramm'],
        'es' => ['beca', 'becas', 'convocatoria de becas'],
        'it' => ['borsa di studio', 'borse di studio', 'bando'],
        'nl' => ['studiebeurs', 'beurs', 'beurzen'],
        'ar' => ['منحة', 'scholarship'],
        'tr' => ['burs', 'scholarship'],
        'pl' => ['stypendium', 'scholarship'],
        'ro' => ['bursă', 'scholarship'],
        'ru' => ['стипендия', 'scholarship'],
        'id' => ['beasiswa', 'scholarship'],
    ];

    public function cle(): string
    {
        return 'bourse';
    }

    public function libelle(): string
    {
        return 'Bourse';
    }

    public function motsDeclencheurs(string $langue): array
    {
        return self::DECLENCHEURS[$langue] ?? self::DECLENCHEURS['en'];
    }

    public function motsExclusion(): array
    {
        return ['bourse garantie', 'bourse des valeurs', 'bourse de commerce', 'cotation', 'action en bourse', 'crypto', 'frais de dossier'];
    }

    /** « Appel à candidatures pour le recrutement d'un conducteur », « … pour le poste de secrétaire » : un emploi, pas une bourse (D-089). */
    public static function estUnEmploi(string $titre): bool
    {
        $n = Texte::normaliser($titre);

        return preg_match('/\b(recrut\w*|(?:au|aux|le|les|un|plusieurs|de) postes?|poste (?:de|d)|offres? d emploi|job vacanc\w*|vacanc\w*|hiring|recruitment)\b/', $n) === 1
            && preg_match('/bours|scholar|fellow|stipend|\bbecas?\b|bolsa|grant|\betudes\b|\bphd\b|doctora|\bmaster\b|these\b/', $n) !== 1;
    }

    public function signal(string $titre, string $texte): int
    {
        return self::estUnEmploi($titre) ? 0 : parent::signal($titre, $texte);
    }

    public function chercheursActifs(): array
    {
        return ['sites_web', 'facebook', 'linkedin', 'telegram'];
    }

    /** niveau et ouvert_a (pays ou régions éligibles) quand le texte les dit. */
    public function champs(string $titre, string $texte): array
    {
        $n = Texte::normaliser($titre . ' ' . $texte);
        $niveau = match (true) {
            (bool) preg_match('/\b(post doc|postdoc|post doctora)/', $n) => 'post-doctorat',
            (bool) preg_match('/\b(doctora|phd|these)\b/', $n) => 'doctorat',
            (bool) preg_match('/\b(master|msc|mba)\b/', $n) => 'master',
            (bool) preg_match('/\b(licence|bachelor|undergraduate)\b/', $n) => 'licence',
            default => null,
        };
        $ouvert = null;
        if (preg_match('/\b(tous les pays|all countries|toutes nationalites|any nationality)\b/', $n)) {
            $ouvert = 'tous';
        } elseif (preg_match('/\b(africains?|african|afrique|africa)\b/', $n)) {
            $ouvert = 'afrique';
        }

        return array_filter(['niveau' => $niveau, 'ouvert_a' => $ouvert]);
    }
}
