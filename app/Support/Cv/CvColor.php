<?php

namespace App\Support\Cv;

/**
 * Utilitaires de couleur du CV Studio : validation d'un code hexadécimal et dérivation de teintes.
 *
 * Toutes les couleurs manipulées sont des chaînes « #rrggbb » en minuscules ; toute autre entrée est refusée
 * (jamais de couleur libre injectée dans le CSS : voir normalize()).
 */
final class CvColor
{
    /** « #abc » / « #AABBCC » → « #aabbcc » ; null si la valeur n'est pas un hexadécimal valide. */
    public static function normalize(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $v = strtolower(trim($value));
        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $v, $m)) {
            return '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
        }

        return preg_match('/^#[0-9a-f]{6}$/', $v) ? $v : null;
    }

    /** @return array{0:int,1:int,2:int} */
    public static function rgb(string $hex): array
    {
        return [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
    }

    /** Mélange la couleur avec du blanc : $ratio 0 = inchangée, 1 = blanc. */
    public static function lighten(string $hex, float $ratio): string
    {
        return self::mix($hex, [255, 255, 255], $ratio);
    }

    /** Mélange la couleur avec du noir : $ratio 0 = inchangée, 1 = noir. */
    public static function darken(string $hex, float $ratio): string
    {
        return self::mix($hex, [0, 0, 0], $ratio);
    }

    /** « r,g,b » — pour rgba(var(--cv-accent-rgb), .3). */
    public static function rgbList(string $hex): string
    {
        return implode(',', self::rgb($hex));
    }

    /** Luminance relative (0 = noir, 1 = blanc), formule WCAG. */
    public static function luminance(string $hex): float
    {
        [$r, $g, $b] = array_map(function (int $c): float {
            $c /= 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, self::rgb($hex));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    /** Rapport de contraste WCAG entre deux couleurs (1 à 21). */
    public static function contrast(string $a, string $b): float
    {
        $la = self::luminance($a);
        $lb = self::luminance($b);

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    /** @param array{0:int,1:int,2:int} $to */
    private static function mix(string $hex, array $to, float $ratio): string
    {
        $ratio = max(0.0, min(1.0, $ratio));
        $from = self::rgb($hex);
        $out = [];
        foreach ([0, 1, 2] as $i) {
            $out[] = (int) round($from[$i] + ($to[$i] - $from[$i]) * $ratio);
        }

        return sprintf('#%02x%02x%02x', ...$out);
    }
}
