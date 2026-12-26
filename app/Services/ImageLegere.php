<?php

namespace App\Services;

/**
 * Version légère des photos envoyées (D-081) : WebP, dimensions utiles, fabriquée une seule fois puis servie directement par le serveur web
 * (public/.htaccess). L'original n'est jamais modifié ; sa version légère suit la même adresse, avec public/mini/ à la place de public/uploads/.
 */
final class ImageLegere
{
    /** Plus grand côté, selon le dossier : une photo de profil n'est jamais affichée en grand. */
    private const COTE = ['avatars' => 480, 'cv' => 900];

    private const COTE_DEFAUT = 1280;

    private const PIXELS_MAX = 40_000_000;

    /** Chemin de la version légère (fabriquée si besoin), ou null : l'original est alors servi. */
    public static function chemin(string $relatif): ?string
    {
        $relatif = ltrim(str_replace('\\', '/', $relatif), '/');
        if (! preg_match('#^[A-Za-z0-9_][A-Za-z0-9_./\-]*\.(jpe?g|png)$#i', $relatif) || str_contains($relatif, '..')) {
            return null;
        }
        $source = public_path('uploads/' . $relatif);
        $cible = public_path('mini/' . $relatif . '.webp');
        if (! is_file($source)) {
            return null;
        }
        if (is_file($cible) && filemtime($cible) >= filemtime($source)) {
            return $cible;
        }
        try {
            return self::fabriquer($source, $cible, self::COTE[strtok($relatif, '/')] ?? self::COTE_DEFAUT) ? $cible : null;
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    public static function supprimer(string $relatif): void
    {
        $f = public_path('mini/' . ltrim($relatif, '/') . '.webp');
        if (! str_contains($relatif, '..') && is_file($f)) {
            @unlink($f);
        }
    }

    private static function fabriquer(string $source, string $cible, int $cote): bool
    {
        $info = @getimagesize($source);
        if (! $info || ! function_exists('imagewebp') || $info[0] * $info[1] > self::PIXELS_MAX || $info[0] < 1 || $info[1] < 1) {
            return false;
        }
        @ini_set('memory_limit', '512M');
        $im = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            IMAGETYPE_PNG => @imagecreatefrompng($source),
            default => false,
        };
        if (! $im) {
            return false;
        }
        $r = min(1, $cote / max($info[0], $info[1]));
        $l = max(1, (int) round($info[0] * $r));
        $h = max(1, (int) round($info[1] * $r));
        $out = imagecreatetruecolor($l, $h);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagecopyresampled($out, $im, 0, 0, 0, 0, $l, $h, $info[0], $info[1]);
        unset($im);
        $angle = $info[2] === IMAGETYPE_JPEG ? [3 => 180, 6 => -90, 8 => 90][self::orientation($source)] ?? 0 : 0;
        if ($angle) {
            $out = imagerotate($out, $angle, 0);
        }
        if (! is_dir(dirname($cible)) && ! @mkdir(dirname($cible), 0755, true) && ! is_dir(dirname($cible))) {
            return false;
        }
        $tmp = $cible . '.' . bin2hex(random_bytes(4));   // jamais de fichier à moitié écrit
        if (! imagewebp($out, $tmp, 78) || ! filesize($tmp)) {
            @unlink($tmp);

            return false;
        }

        return @rename($tmp, $cible);
    }

    /** Sens de prise de vue d'une photo de téléphone (EXIF), lu sans l'extension exif, qui n'est pas toujours installée. */
    public static function orientation(string $fichier): int
    {
        $d = (string) @file_get_contents($fichier, false, null, 0, 65536);
        $p = strpos($d, "Exif\0\0");
        if ($p === false || strlen($d) < $p + 16) {
            return 1;
        }
        $t = substr($d, $p + 6);
        $petit = str_starts_with($t, 'II');
        $n2 = fn (int $o) => strlen($t) >= $o + 2 ? unpack($petit ? 'v' : 'n', $t, $o)[1] : 0;
        $o = strlen($t) >= 8 ? unpack($petit ? 'V' : 'N', $t, 4)[1] : 0;
        for ($i = 0, $nb = min(200, $n2($o)); $i < $nb; $i++) {
            if ($n2($o + 2 + $i * 12) === 0x0112) {
                return $n2($o + 10 + $i * 12);
            }
        }

        return 1;
    }
}
