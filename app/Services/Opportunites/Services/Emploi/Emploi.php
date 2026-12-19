<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Services\Emploi;

use App\Services\Opportunites\Services\Service;

/** Service Emploi : postes salariés, CDD, consultances, missions, tous secteurs (R10). */
final class Emploi extends Service
{
    private const DECLENCHEURS = [
        'fr' => ['avis de recrutement', 'recrute', 'on recrute', 'recrutement', 'offre d emploi', 'appel a candidatures', 'avis de vacance de poste',
            'poste a pourvoir', 'nous recrutons', 'cdi', 'cdd', 'h f', 'f h', 'consultant', 'vacancy', 'we are hiring'],
        'en' => ['vacancy', 'we are hiring', 'hiring', 'job opening', 'now recruiting', 'recruitment', 'apply now', 'position', 'job offer', 'full time'],
        'pt' => ['vaga', 'recrutamento', 'oferta de emprego', 'estamos a recrutar', 'contratamos'],
        'ar' => ['توظيف', 'وظيفة', 'hiring'],
    ];

    public function cle(): string
    {
        return 'emploi';
    }

    public function libelle(): string
    {
        return 'Emploi';
    }

    public function motsDeclencheurs(string $langue): array
    {
        return self::DECLENCHEURS[$langue] ?? self::DECLENCHEURS['fr'];
    }

    public function motsExclusion(): array
    {
        return ['formation payante', 'cours en ligne', 'astuces', 'conseils pour', 'comment trouver', 'salaire moyen', 'top 10', 'webinaire',
            'stage', 'stagiaire', 'internship', 'bourse d etudes', 'scholarship', 'demande d emploi', 'je cherche un emploi', 'cv disponible'];
    }

    public function chercheursActifs(): array
    {
        return ['google_jobs', 'sites_web', 'facebook', 'linkedin', 'telegram', 'x', 'instagram', 'tiktok'];
    }
}
