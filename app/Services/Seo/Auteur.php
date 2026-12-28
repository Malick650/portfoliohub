<?php

declare(strict_types=1);

namespace App\Services\Seo;

/** Qui signe les pages (D-125) : une vraie personne, et rien de plus que ce qu'elle a choisi de rendre public. */
final class Auteur
{
    public const NOM = 'Malick Ismael';

    public const ROLE = 'fondateur';

    public const FACEBOOK = 'https://www.facebook.com/profile.php?id=61582327716284';

    /** @return array<string,mixed> personne au sens de schema.org */
    public static function donnees(string $base): array
    {
        return ['@type' => 'Person', '@id' => "$base/a-propos#fondateur", 'name' => self::NOM, 'jobTitle' => 'Fondateur', 'url' => "$base/a-propos#fondateur", 'sameAs' => [self::FACEBOOK]];
    }
}
