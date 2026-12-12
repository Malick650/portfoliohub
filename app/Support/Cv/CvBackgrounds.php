<?php

namespace App\Support\Cv;

/**
 * Motifs de fond de la feuille (catalogue : config/cv_studio.php → « backgrounds »).
 *
 * Chaque motif est une tuile SVG répétée ; le jeton %C% est remplacé par la couleur d'accent.
 * Le motif est volontairement discret (opacité fixe) : il ne doit jamais gêner la lecture.
 */
final class CvBackgrounds
{
    private const OPACITY = '.16';

    public static function exists(string $id): bool
    {
        return isset(CvStudioConfig::backgrounds()[$id]);
    }

    /** SVG complet d'une tuile, ou null si le motif est inconnu. */
    public static function svg(string $id, string $color): ?string
    {
        $bg = CvStudioConfig::backgrounds()[$id] ?? null;
        if (! $bg) {
            return null;
        }
        $color = CvColor::normalize($color) ?? '#64748b';
        $inner = str_replace('%C%', $color, $bg['svg']);

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d"><g opacity="%s">%s</g></svg>',
            $bg['w'], $bg['h'], $bg['w'], $bg['h'], self::OPACITY, $inner
        );
    }

    /** Valeur CSS « url("data:image/svg+xml,…") » prête à l'emploi, ou null. */
    public static function cssUrl(string $id, string $color): ?string
    {
        $svg = self::svg($id, $color);

        return $svg === null ? null : 'url("data:image/svg+xml,' . rawurlencode($svg) . '")';
    }
}
