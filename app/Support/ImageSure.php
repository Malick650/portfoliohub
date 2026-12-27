<?php

declare(strict_types=1);

namespace App\Support;

use App\Services\JournalSecurite;

/**
 * Une vraie image, et rien d'autre (D-096). Une image peut porter du code après ses points : elle s'affiche normalement et ne s'exécute pas ici,
 * mais le deviendrait au premier réglage maladroit du serveur. Une image de 60 000 points de côté pèse 100 octets et bloque qui l'ouvre.
 */
final class ImageSure
{
    /** Au-dessus des plus grands appareils photo de téléphone courants (108 millions de points). */
    public const PIXELS_MAX = 120_000_000;

    public static function octets(string $o): bool
    {
        $d = @getimagesizefromstring($o);
        $bon = $d !== false && $d[0] > 0 && $d[1] > 0 && $d[0] * $d[1] <= self::PIXELS_MAX && ! preg_match('/<\?php|<script\b/i', $o);
        if (! $bon) {
            rescue(static fn () => JournalSecurite::noter('fichier_refuse', JournalSecurite::SUSPECT, 'image piégée ou démesurée'), null, false);
        }

        return $bon;
    }

    public static function fichier(string $chemin): bool
    {
        return is_file($chemin) && self::octets((string) file_get_contents($chemin));
    }
}
