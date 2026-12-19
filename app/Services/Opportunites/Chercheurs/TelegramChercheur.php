<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Chercheurs;

use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Texte;

/** Chercheur par l index de Google (R5 : pas de connexion, pas de contournement). */
final class TelegramChercheur extends ChercheurGoogle
{
    public function cle(): string
    {
        return 'telegram';
    }

    public function libelle(): string
    {
        return 'Telegram';
    }

    protected function garde(string $url): bool
    {
        return Texte::domaine($url) === 't.me' && (bool) preg_match('#t\.me/(s/)?[a-z0-9_]{4,}/\d+#i', $url);
    }
}
