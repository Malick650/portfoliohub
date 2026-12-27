<?php

declare(strict_types=1);

namespace App\Support\Documents;

/**
 * Lecture des documents envoyés (CV, offres, lettres) : un seul endroit pour tout le site (D-091).
 * PDF, Word et texte sont lus sur le serveur, sans IA ; les photos et les PDF scannés sont allégés avant d'être confiés à l'IA.
 */
final class TexteDocument
{
    /** PDF dont les lettres sont des dessins, quand l'appareil ne peut pas les lire. */
    public const DESSINE = 'Dans ce PDF, les lettres sont des dessins (« Imprimer en PDF » de Windows). Votre navigateur n’arrive pas à les lire : envoyez le PDF d’origine, un fichier Word ou une photo de la page.';

    public const IMAGES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

    /** Texte du fichier ; vide si rien n'est lisible, null si le format n'est pas pris en charge. */
    public static function lire(string $chemin, string $ext): ?string
    {
        return match (strtolower($ext)) {
            'pdf' => self::pdf($chemin),
            'docx' => self::docx($chemin),
            'txt', 'md' => self::brut($chemin),
            default => null,
        };
    }

    public static function pdf(string $chemin): string
    {
        $t = LecteurPdf::texte($chemin);
        if (mb_strlen(trim($t)) >= 40) {
            return $t;
        }
        // police sans table de texte : l'outil du serveur, s'il existe, sait parfois mieux
        if (function_exists('exec') && ! in_array('exec', array_map('trim', explode(',', (string) ini_get('disable_functions'))), true)) {
            $out = [];
            $rien = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';
            @exec('pdftotext -enc UTF-8 -l 15 ' . escapeshellarg($chemin) . ' - 2>' . $rien, $out, $rc);
            if ($rc === 0 && mb_strlen(trim(implode("\n", $out))) >= 40) {
                return self::utf8(implode("\n", $out));
            }
        }

        return $t;
    }

    /** Word : en-tête du document compris (le nom et les contacts y sont souvent), zones de texte sans doublon, tableaux. */
    public static function docx(string $chemin): string
    {
        $zip = new \ZipArchive;
        if ($zip->open($chemin) !== true) {
            return '';
        }
        $parties = [];
        for ($i = 0; $i < min($zip->numFiles, 400); $i++) {
            $nom = (string) $zip->getNameIndex($i);
            if (preg_match('#^word/(header\d*|document\d*|footer\d*)\.xml$#', $nom, $m)) {
                $parties[(str_starts_with($m[1], 'header') ? '0' : (str_starts_with($m[1], 'document') ? '1' : '2')) . $nom] = $nom;
            }
        }
        ksort($parties);
        $t = '';
        $vus = [];
        foreach ($parties as $nom) {
            if (($zip->statName($nom)['size'] ?? 0) > 20 * 1024 * 1024) {
                continue;   // archive piégée ou document démesuré
            }
            $x = (string) $zip->getFromName($nom);
            $x = (string) preg_replace(['#<mc:Fallback>.*?</mc:Fallback>#s', '#<w:instrText[^>]*>.*?</w:instrText>#s', '#<w:del [^>]*>.*?</w:del>#s', '#<w:tab/>#', '#<w:br[^>]*/>|</w:p>|</w:tr>#', '#</w:p>\s*</w:tc>|</w:tc>#', '#<w:numPr>#'],
                ['', '', '', "\t", "\n", "\t", "\u{2022} <w:numPr>"], $x);
            $x = trim(html_entity_decode(strip_tags($x), ENT_QUOTES | ENT_XML1, 'UTF-8'));
            if ($x !== '' && ! isset($vus[$x])) {
                $vus[$x] = true;
                $t .= $x . "\n";
            }
        }
        $zip->close();

        return trim((string) preg_replace(['/[ \x{00A0}]{2,}/u', "/\n{3,}/"], [' ', "\n\n"], $t));
    }

    private static function brut(string $chemin): string
    {
        return trim(self::utf8((string) @file_get_contents($chemin, false, null, 0, 2 * 1024 * 1024)));
    }

    private static function utf8(string $t): string
    {
        if (str_starts_with($t, "\xFF\xFE") || str_starts_with($t, "\xFE\xFF")) {
            return (string) mb_convert_encoding(substr($t, 2), 'UTF-8', $t[0] === "\xFF" ? 'UTF-16LE' : 'UTF-16BE');
        }
        $t = str_starts_with($t, "\xEF\xBB\xBF") ? substr($t, 3) : $t;

        return mb_check_encoding($t, 'UTF-8') ? $t : (string) mb_convert_encoding($t, 'UTF-8', 'Windows-1252');
    }

    /**
     * Images du fichier prêtes pour l'IA (« data:… ») : la photo elle-même, ou les pages d'un PDF scanné.
     * $nettes devient vrai quand les pages ont été redessinées (DessinPdf) : l'appareil les lit alors mieux et plus vite que l'IA. @return list<string>
     */
    public static function images(string $chemin, string $ext, bool &$nettes = false): array
    {
        $ext = strtolower($ext);
        $l = isset(self::IMAGES[$ext]) ? [['mime' => self::IMAGES[$ext], 'data' => (string) @file_get_contents($chemin)]] : ($ext === 'pdf' ? LecteurPdf::images($chemin) : []);

        $nettes = $l !== [] && array_filter($l, fn ($i) => ! isset($i['dessin'])) === [];

        return array_values(array_filter(array_map(fn ($i) => isset($i['dessin']) ? 'data:image/jpeg;base64,' . base64_encode($i['data']) : self::alleger($i['data'], $i['mime']), $l)));
    }

    /** Photo redressée, 1700 points au plus, JPEG : dix fois moins lourde à envoyer, aussi lisible pour l'IA. */
    private static function alleger(string $data, string $mime): string
    {
        $info = @getimagesizefromstring($data);
        if (! $info || ! in_array($info['mime'] ?? '', self::IMAGES, true)) {
            return '';
        }
        $tel = 'data:' . $info['mime'] . ';base64,' . base64_encode($data);
        if (! function_exists('imagecreatefromstring')) {
            return $tel;
        }
        $besoin = $info[0] * $info[1] * 5 + 40 * 1024 * 1024;
        $limite = (string) ini_get('memory_limit');
        $max = $limite === '-1' ? PHP_INT_MAX : (int) $limite * (['K' => 1024, 'M' => 1048576, 'G' => 1073741824][strtoupper(substr($limite, -1))] ?? 1);
        if (memory_get_usage() + $besoin > $max && (memory_get_usage() + $besoin > 768 * 1048576 || @ini_set('memory_limit', (string) (int) (memory_get_usage() + $besoin)) === false)) {
            return $tel;   // photo trop grande pour la mémoire du serveur : envoyée telle quelle
        }
        $im = @imagecreatefromstring($data);
        if (! $im) {
            return '';
        }
        $f = 1700 / max($info[0], $info[1]);
        if ($f < 1) {
            $im = imagescale($im, max(1, (int) round($info[0] * $f)), max(1, (int) round($info[1] * $f))) ?: $im;
        }
        // photo prise téléphone tourné
        $sens = $info['mime'] === 'image/jpeg' && preg_match('/^\xFF\xD8.{0,60000}?Exif\0\0(II|MM)/s', substr($data, 0, 65536), $m, PREG_OFFSET_CAPTURE) ? self::orientation(substr($data, $m[1][1], 4096)) : 1;
        if (isset([3 => 180, 6 => -90, 8 => 90][$sens])) {
            $im = imagerotate($im, [3 => 180, 6 => -90, 8 => 90][$sens], 0xFFFFFF) ?: $im;
        }
        $fond = imagecreatetruecolor(imagesx($im), imagesy($im));
        imagefill($fond, 0, 0, 0xFFFFFF);   // PNG transparent : fond blanc, sinon texte noir sur noir
        imagecopy($fond, $im, 0, 0, 0, 0, imagesx($im), imagesy($im));
        ob_start();
        imagejpeg($fond, null, 82);
        $jpg = (string) ob_get_clean();

        return $jpg !== '' && ($f < 1 || $sens !== 1 || strlen($jpg) < strlen($data)) ? 'data:image/jpeg;base64,' . base64_encode($jpg) : $tel;
    }

    private static function orientation(string $tiff): int
    {
        $petit = str_starts_with($tiff, 'II');
        $n = fn (int $o, int $t): int => (int) (unpack($t === 2 ? ($petit ? 'v' : 'n') : ($petit ? 'V' : 'N'), substr($tiff, $o, $t) . "\0\0\0\0")[1] ?? 0);
        $d = $n(4, 4);
        for ($i = 0, $nb = min(60, $n($d, 2)); $i < $nb; $i++) {
            if ($n($d + 2 + 12 * $i, 2) === 0x0112) {
                return $n($d + 2 + 12 * $i + 8, 2);
            }
        }

        return 1;
    }
}
