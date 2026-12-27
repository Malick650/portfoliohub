<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\Ui\Plateforme;

/**
 * Images qui portent la marque (D-105) : icônes de l'application, image de partage (WhatsApp, Facebook, Google).
 * Le logo et le nom viennent toujours de l'administration (Paramètres › Général), jamais d'un fichier :
 * les changer là-bas les change partout. Sans logo enregistré : logo d'origine (public/img/app). Images gardées dans storage/app/marque.
 */
class Marque
{
    private const ICONES = ['icone-32.png' => 32, 'icone-180.png' => 180, 'icone-192.png' => 192, 'icone-512.png' => 512, 'adaptable-512.png' => 512];

    private const ORIGINE = ['icone-32.png' => 'favicon-32.png', 'icone-180.png' => 'apple-touch-icon.png', 'icone-192.png' => 'icone-192.png', 'icone-512.png' => 'icone-512.png', 'adaptable-512.png' => 'icone-maskable-512.png'];

    /** Adresse publique d'une image de la marque. Le numéro change avec le nom ou le logo : les navigateurs reprennent la bonne. */
    public static function url(string $f): string
    {
        return rtrim(defined('BASE_PATH') ? (string) BASE_PATH : '', '/') . '/marque/' . $f . '?v=' . substr(self::cle($f), 0, 8);
    }

    /** Chemin du fichier à servir, ou null si le nom n'est pas dans la liste. */
    public static function fichier(string $f): ?string
    {
        $icone = isset(self::ICONES[$f]);
        if (! $icone && $f !== 'partage.jpg') {
            return null;
        }
        $logo = self::logo();
        $origine = public_path('img/app/' . ($icone ? self::ORIGINE[$f] : $f));
        if ($icone && $logo === null) {
            return $origine;
        }
        $dir = storage_path('app/marque');
        $but = $dir . '/' . self::cle($f) . '-' . $f;
        if (is_file($but)) {
            return $but;
        }
        try {
            is_dir($dir) || @mkdir($dir, 0775, true);
            $im = $icone ? self::icone($logo, self::ICONES[$f], $f === 'adaptable-512.png') : self::partage($origine, $logo);
            $tmp = $but . '.' . bin2hex(random_bytes(4));
            $ok = $icone ? imagepng($im, $tmp, 9) : imagejpeg($im, $tmp, 88);
            foreach (glob($dir . '/*-' . $f) ?: [] as $vieux) {
                @unlink($vieux);
            }

            return $ok && @rename($tmp, $but) ? $but : $origine;
        } catch (\Throwable $e) {
            report($e);

            return $origine;
        }
    }

    private static function nom(): string
    {
        return mb_substr(trim(Setting::platformName()), 0, 40);
    }

    /** Chemin du logo enregistré, ou null. */
    private static function logo(): ?string
    {
        $l = Plateforme::logo();
        $p = $l === null ? null : public_path('uploads/plateforme/' . basename($l));

        return $p && is_file($p) ? $p : null;
    }

    private static function cle(string $f): string
    {
        return md5('4|' . self::nom() . '|' . basename((string) self::logo()) . '|' . (isset(self::ICONES[$f]) ? '' : (int) @filemtime(public_path('img/app/partage.jpg'))));
    }

    private static function ouvrir(string $p): \GdImage
    {
        $im = imagecreatefromstring((string) file_get_contents($p));
        if (! $im) {
            throw new \RuntimeException('Image illisible : ' . basename($p));
        }
        imagepalettetotruecolor($im);

        return $im;
    }

    /** Pose le logo entier dans un carré. */
    private static function poser(\GdImage $im, string $logo, int $x, int $y, int $c): void
    {
        $l = self::ouvrir($logo);
        $e = $c / max(imagesx($l), imagesy($l));
        $w = (int) round(imagesx($l) * $e);
        $h = (int) round(imagesy($l) * $e);
        imagealphablending($im, true);
        imagecopyresampled($im, $l, $x + intdiv($c - $w, 2), $y + intdiv($c - $h, 2), 0, 0, $w, $h, imagesx($l), imagesy($l));
    }

    private static function icone(string $logo, int $t, bool $adaptable): \GdImage
    {
        $im = imagecreatetruecolor($t, $t);
        imagealphablending($im, false);
        imagesavealpha($im, true);
        // iPhone et icône adaptable d'Android : fond plein, sinon les parties transparentes deviennent noires.
        imagefill($im, 0, 0, $adaptable || $t === 180 ? imagecolorallocate($im, 255, 255, 255) : imagecolorallocatealpha($im, 255, 255, 255, 127));
        $c = $adaptable ? (int) round($t * 0.72) : $t;
        self::poser($im, $logo, intdiv($t - $c, 2), intdiv($t - $c, 2), $c);

        return $im;
    }

    private static function police(string $f): string
    {
        return public_path('fonts/pdf/' . $f . '.ttf');
    }

    private static function partage(string $fond, ?string $logo): \GdImage
    {
        $im = self::ouvrir($fond);
        imagefilledrectangle($im, 40, 60, 600, 130, imagecolorat($im, 20, 20));
        $blanc = imagecolorallocate($im, 255, 255, 255);
        // Pastille blanche aux angles arrondis, le logo dedans
        imagefilledrectangle($im, 77, 66, 109, 122, $blanc);
        imagefilledrectangle($im, 65, 78, 121, 110, $blanc);
        foreach ([[77, 78], [109, 78], [77, 110], [109, 110]] as [$x, $y]) {
            imagefilledellipse($im, $x, $y, 24, 24, $blanc);
        }
        self::poser($im, $logo ?? public_path('img/app/icone-512.png'), 69, 70, 48);
        self::ecrire($im, self::nom(), 138, 108, 27, self::police('inter-600'), $blanc, 440);

        return $im;
    }

    /** Écrit une ligne ; réduite si elle dépasse la largeur donnée. */
    private static function ecrire(\GdImage $im, string $t, int $x, int $y, float $taille, string $police, int $couleur, int $max): void
    {
        $b = imagettfbbox($taille, 0, $police, $t);
        if (($l = $b[2] - $b[0]) > $max) {
            $taille *= $max / $l;
        }
        imagettftext($im, $taille, 0, $x, $y, $couleur, $police, $t);
    }
}
