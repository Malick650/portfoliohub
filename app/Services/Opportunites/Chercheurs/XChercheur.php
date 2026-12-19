<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Chercheurs;

use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Texte;

/** Chercheur par l index de Google (R5 : pas de connexion, pas de contournement). */
final class XChercheur extends ReseauSecondaire
{
    public function cle(): string
    {
        return 'x';
    }

    public function libelle(): string
    {
        return 'X';
    }

    protected function garde(string $url): bool
    {
        return in_array(Texte::domaine($url), ['x.com', 'twitter.com'], true) && str_contains($url, '/status/');
    }
}
