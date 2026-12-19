<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Chercheurs;

use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Texte;

/** Chercheur par l index de Google (R5 : pas de connexion, pas de contournement). */
final class LinkedInChercheur extends ChercheurGoogle
{
    public function cle(): string
    {
        return 'linkedin';
    }

    public function libelle(): string
    {
        return 'LinkedIn';
    }

    protected function garde(string $url): bool
    {
        return str_ends_with(Texte::domaine($url), 'linkedin.com') && (bool) preg_match('#linkedin\.com/(jobs/view|posts|feed/update)#i', $url);
    }
}
