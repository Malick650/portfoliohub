<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Chercheurs;

use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Texte;

/** Chercheur par l index de Google (R5 : pas de connexion, pas de contournement). */
final class InstagramChercheur extends ReseauSecondaire
{
    public function cle(): string
    {
        return 'instagram';
    }

    public function libelle(): string
    {
        return 'Instagram';
    }

    protected function garde(string $url): bool
    {
        return Texte::domaine($url) === 'instagram.com' && (bool) preg_match('#instagram\.com/(p|reel)/#i', $url);
    }
}
