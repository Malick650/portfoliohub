<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Services\Stage;

use App\Services\Opportunites\Services\Service;

/** Service Stage : stages académiques et professionnels, alternance, internships. */
final class Stage extends Service
{
    private const DECLENCHEURS = [
        'fr' => ['offre de stage', 'stage', 'stagiaire', 'stage professionnel', 'stage academique', 'alternance', 'stage de fin d etudes'],
        'en' => ['internship', 'intern', 'trainee', 'graduate program', 'apprenticeship'],
        'pt' => ['estagio', 'estagiario'],
        'de' => ['praktikum', 'praktikant', 'werkstudent', 'ausbildung'],
        'es' => ['practicas', 'pasantia', 'becario', 'practicante'],
        'it' => ['tirocinio', 'stagista', 'tirocinante', 'apprendistato'],
        'nl' => ['stageplaats', 'stagiair', 'afstudeerstage'],
        'ar' => ['تدريب', 'internship'],
        'tr' => ['staj', 'stajyer', 'internship'],
        'pl' => ['staż', 'praktyki', 'internship'],
        'ro' => ['stagiu', 'internship', 'practică'],
        'ru' => ['стажировка', 'стажер', 'internship'],
        'id' => ['magang', 'internship', 'pkl'],
    ];

    public function cle(): string
    {
        return 'stage';
    }

    public function libelle(): string
    {
        return 'Stage';
    }

    public function motsDeclencheurs(string $langue): array
    {
        return self::DECLENCHEURS[$langue] ?? self::DECLENCHEURS['en'];
    }

    public function motsExclusion(): array
    {
        return ['stage de formation payant', 'frais de stage', 'rapport de stage', 'exemple de', 'modele de', 'bourse d etudes', 'scholarship'];
    }

    public function chercheursActifs(): array
    {
        return ['google_jobs', 'sites_web', 'facebook', 'linkedin', 'telegram'];
    }
}
