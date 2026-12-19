<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Chercheurs;

use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Texte;

/** X, Instagram, TikTok : texte indexé seulement, rendement de départ bas (le planificateur ne les essaie qu'en exploration). */
abstract class ReseauSecondaire extends ChercheurGoogle
{
    public function aPriori(): float
    {
        return 0.1;
    }

    public function sait(Contexte $c): bool
    {
        return parent::sait($c) && $c->palier >= 1;
    }
}
