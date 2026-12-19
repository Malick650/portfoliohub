<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Chercheurs;

use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Texte;

/**
 * Chercheurs des réseaux, tous par l'index de Google (§ 7.1 à 7.4). Pas de connexion, pas de contournement (R5).
 * Telegram : la lecture directe de t.me/s/<chaîne> (gratuite) arrive à l'étape 4 ; ici, la découverte par Google.
 */
final class FacebookChercheur extends ChercheurGoogle
{
    public function cle(): string
    {
        return 'facebook';
    }

    public function libelle(): string
    {
        return 'Facebook';
    }

    protected function garde(string $url): bool
    {
        return str_ends_with(Texte::domaine($url), 'facebook.com')
            && ! preg_match('#facebook\.com/(watch|events|marketplace|login|share|hashtag|help|policies)#i', $url);
    }
}
