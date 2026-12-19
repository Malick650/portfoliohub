<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Chercheurs;

use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Texte;

/** Chercheur par l index de Google (R5 : pas de connexion, pas de contournement). */
final class TikTokChercheur extends ReseauSecondaire
{
    public function cle(): string
    {
        return 'tiktok';
    }

    public function libelle(): string
    {
        return 'TikTok';
    }

    protected function garde(string $url): bool
    {
        return Texte::domaine($url) === 'tiktok.com' && str_contains($url, '/video/');
    }
}
