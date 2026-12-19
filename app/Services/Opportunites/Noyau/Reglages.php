<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Noyau;

use App\Services\SiteConfig;
use Illuminate\Support\Facades\Cache;

/**
 * Réglages du détecteur : config/opportunites.php, remplaçables par site_config « opportunites.<clé> » (JSON ou texte).
 * Cache 60 s : sur plusieurs serveurs, un changement fait en administration est vu partout en moins d'une minute.
 */
final class Reglages
{
    /** @var array<string,mixed> valeurs imposées par les tests */
    private static array $force = [];

    public static function get(string $cle, mixed $defaut = null): mixed
    {
        if (array_key_exists($cle, self::$force)) {
            return self::$force[$cle];
        }
        $base = config('opportunites.' . $cle, $defaut);
        try {
            $brut = Cache::remember('opp:reglage:' . $cle, 60, fn () => SiteConfig::ready() ? (SiteConfig::get('opportunites.' . $cle) ?? '') : '');
        } catch (\Throwable) {
            $brut = '';
        }
        if (! is_string($brut) || $brut === '') {
            return $base;
        }
        $json = json_decode($brut, true);
        $val = json_last_error() === JSON_ERROR_NONE ? $json : $brut;
        if (is_int($base)) {
            return (int) $val;
        }
        if (is_float($base)) {
            return (float) $val;
        }

        return $val;
    }

    public static function entier(string $cle): int
    {
        return (int) self::get($cle, 0);
    }

    public static function decimal(string $cle): float
    {
        return (float) self::get($cle, 0.0);
    }

    /** Pour les tests : impose des valeurs (tableau vide = tout remettre). */
    public static function forcer(array $valeurs): void
    {
        self::$force = $valeurs === [] ? [] : array_merge(self::$force, $valeurs);
    }
}
