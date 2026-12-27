<?php

declare(strict_types=1);

namespace App\Support\Documents;

/**
 * Page A4 en PDF écrite par le serveur, sans bibliothèque (D-096) : textes à la police du site (Inter, incluse dans le fichier, donc
 * copiable et identique partout), aplats, traits, cadres arrondis et une image. Unité : le point ; origine en haut à gauche.
 */
final class PagePdf
{
    public const L = 595.28;

    public const H = 841.89;

    /** @var array<string,array{cmap:array<int,int>, larg:array<int,int>, u:int, bbox:list<int>, asc:int, desc:int, bin:string, vus:array<int,int>}> */
    private array $polices = [];

    private string $flux = '';

    /** @var list<array{string,int,int}> JPEG, largeur, hauteur */
    private array $images = [];

    /** @var list<array{float,float,float,float,string}> */
    private array $liens = [];

    public function __construct(private readonly string $titre, private readonly string $auteur)
    {
    }

    /** Texte sur une ligne. $align : g, d (fin en $x) ou c (centré sur $x). Renvoie la largeur écrite. */
    public function texte(float $x, float $y, string $s, float $t = 10, int $graisse = 400, string $coul = '#101828', string $align = 'g'): float
    {
        $l = $this->largeur($s, $t, $graisse);
        $x -= $align === 'd' ? $l : ($align === 'c' ? $l / 2 : 0);
        $p = &$this->police($graisse);
        $hex = '';
        foreach (mb_str_split($s) as $c) {
            $u = mb_ord($c);
            $g = $p['cmap'][$u] ?? $p['cmap'][63];
            $p['vus'][$g] = isset($p['cmap'][$u]) ? $u : 63;
            $hex .= sprintf('%04X', $g);
        }
        $this->flux .= sprintf("BT /F%d %.2F Tf %s rg %.2F %.2F Td <%s> Tj ET\n", $graisse, $t, self::rvb($coul), $x, self::H - $y, $hex);

        return $l;
    }

    /** Texte renvoyé à la ligne ; renvoie l'ordonnée de la ligne suivante. */
    public function bloc(float $x, float $y, float $large, string $s, float $t = 10, int $graisse = 400, string $coul = '#101828', float $inter = 1.45, int $max = 4): float
    {
        $lignes = [''];
        foreach (preg_split('/\s+/u', trim($s)) ?: [] as $mot) {
            while ($this->largeur($mot, $t, $graisse) > $large && mb_strlen($mot) > 4) {   // adresse ou nom sans espace
                $n = mb_strlen($mot);
                while ($n > 1 && $this->largeur(mb_substr($mot, 0, $n), $t, $graisse) > $large) {
                    $n--;
                }
                if (end($lignes) !== '') {
                    $lignes[] = '';
                }
                $lignes[count($lignes) - 1] = mb_substr($mot, 0, $n);
                $lignes[] = '';
                $mot = mb_substr($mot, $n);
            }
            $essai = ltrim(end($lignes) . ' ' . $mot);
            if ($this->largeur($essai, $t, $graisse) <= $large) {
                $lignes[count($lignes) - 1] = $essai;
            } else {
                $lignes[] = $mot;
            }
        }
        foreach (array_slice($lignes, 0, $max) as $i => $l) {
            $this->texte($x, $y, $i === $max - 1 && count($lignes) > $max ? $l . '…' : $l, $t, $graisse, $coul);
            $y += $t * $inter;
        }

        return $y;
    }

    public function largeur(string $s, float $t, int $graisse = 400): float
    {
        $p = &$this->police($graisse);
        $n = 0;
        foreach (mb_str_split($s) as $c) {
            $n += $p['larg'][$p['cmap'][mb_ord($c)] ?? $p['cmap'][63]] ?? 0;
        }

        return $n / $p['u'] * $t;
    }

    /** Rectangle plein ou en trait, coins arrondis de $r. */
    public function cadre(float $x, float $y, float $l, float $h, ?string $fond = null, ?string $trait = null, float $r = 0, float $ep = 0.8): void
    {
        $y = self::H - $y - $h;
        $k = $r * 0.4477;
        $f = '%.2F';
        $d = $r <= 0 ? sprintf("$f $f $f $f re", $x, $y, $l, $h) : sprintf(
            "$f $f m $f $f l $f $f $f $f $f $f c $f $f l $f $f $f $f $f $f c $f $f l $f $f $f $f $f $f c $f $f l $f $f $f $f $f $f c h",
            $x + $r, $y, $x + $l - $r, $y, $x + $l - $k, $y, $x + $l, $y + $k, $x + $l, $y + $r, $x + $l, $y + $h - $r, $x + $l, $y + $h - $k, $x + $l - $k, $y + $h, $x + $l - $r, $y + $h,
            $x + $r, $y + $h, $x + $k, $y + $h, $x, $y + $h - $k, $x, $y + $h - $r, $x, $y + $r, $x, $y + $k, $x + $k, $y, $x + $r, $y);
        $this->flux .= 'q ' . ($fond ? self::rvb($fond) . ' rg ' : '') . ($trait ? self::rvb($trait) . sprintf(' RG %.2F w ', $ep) : '') . $d . ' ' . ($fond && $trait ? 'B' : ($fond ? 'f' : 'S')) . " Q\n";
    }

    public function trait(float $x, float $y, float $x2, string $coul = '#e4e7ec', float $ep = 0.8): void
    {
        $this->flux .= sprintf("q %s RG %.2F w %.2F %.2F m %.2F %.2F l S Q\n", self::rvb($coul), $ep, $x, self::H - $y, $x2, self::H - $y);
    }

    /** Image du site posée dans un cadre (proportions gardées, fond blanc). */
    public function image(string $chemin, float $x, float $y, float $l, float $h): bool
    {
        $im = is_file($chemin) && function_exists('imagecreatefromstring') ? @imagecreatefromstring((string) @file_get_contents($chemin)) : false;
        if (! $im) {
            return false;
        }
        $w0 = imagesx($im);
        $h0 = imagesy($im);
        $e = min(1, 400 / max($w0, $h0));
        $w = max(1, (int) round($w0 * $e));
        $hh = max(1, (int) round($h0 * $e));
        $o = imagecreatetruecolor($w, $hh);
        imagefill($o, 0, 0, 0xFFFFFF);
        imagecopyresampled($o, $im, 0, 0, 0, 0, $w, $hh, $w0, $h0);
        ob_start();
        imagejpeg($o, null, 92);
        $this->images[] = [(string) ob_get_clean(), $w, $hh];
        $k = min($l / $w, $h / $hh);
        $this->flux .= sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /I%d Do Q\n", $w * $k, $hh * $k, $x + ($l - $w * $k) / 2, self::H - $y - $h + ($h - $hh * $k) / 2, count($this->images));

        return true;
    }

    public function lien(float $x, float $y, float $l, float $h, string $url): void
    {
        $this->liens[] = [$x, self::H - $y - $h, $x + $l, self::H - $y, $url];
    }

    public function sortie(): string
    {
        $o = [1 => '<< /Type /Catalog /Pages 2 0 R /Lang (fr-FR) /ViewerPreferences << /DisplayDocTitle true >> >>', 2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>', 3 => ''];
        $flux = static fn (string $dict, string $s): string => '<< ' . $dict . ' /Length ' . strlen($s) . " >>\nstream\n" . $s . "\nendstream";
        $o[] = $flux('/Filter /FlateDecode', (string) gzcompress($this->flux, 9));
        $o[] = '<< /Title ' . self::chaine($this->titre) . ' /Author ' . self::chaine($this->auteur) . ' /Creator ' . self::chaine($this->auteur) . ' /CreationDate (D:' . gmdate('YmdHis') . 'Z) >>';
        $refs = $img = $ann = '';
        foreach ($this->polices as $g => $p) {
            $n = count($o) + 1;
            ksort($p['vus']);
            $em = static fn (int $v): int => (int) round($v * 1000 / $p['u']);
            $w = $uni = '';
            foreach ($p['vus'] as $gid => $u) {
                $w .= $gid . ' [' . $em($p['larg'][$gid] ?? 0) . '] ';
                $uni .= sprintf("<%04X> <%s>\n", $gid, strtoupper(bin2hex(mb_convert_encoding(mb_chr($u), 'UTF-16BE', 'UTF-8'))));
            }
            $blocs = '';
            foreach (array_chunk(array_filter(explode("\n", $uni)), 100) as $c) {
                $blocs .= count($c) . " beginbfchar\n" . implode("\n", $c) . "\nendbfchar\n";
            }
            $nom = 'Inter-' . $g;
            $o[$n] = "<< /Type /Font /Subtype /Type0 /BaseFont /$nom /Encoding /Identity-H /DescendantFonts [" . ($n + 1) . ' 0 R] /ToUnicode ' . ($n + 4) . ' 0 R >>';
            $o[$n + 1] = "<< /Type /Font /Subtype /CIDFontType2 /BaseFont /$nom /CIDSystemInfo << /Registry (Adobe) /Ordering (Identity) /Supplement 0 >> /FontDescriptor " . ($n + 2) . " 0 R /CIDToGIDMap /Identity /DW 600 /W [$w] >>";
            $o[$n + 2] = "<< /Type /FontDescriptor /FontName /$nom /Flags 32 /FontBBox [" . implode(' ', array_map($em, $p['bbox'])) . '] /ItalicAngle 0 /Ascent ' . $em($p['asc']) . ' /Descent ' . $em($p['desc'])
                . ' /CapHeight 727 /StemV ' . ($g > 500 ? 120 : 80) . ' /FontFile2 ' . ($n + 3) . ' 0 R >>';
            $o[$n + 3] = $flux('/Filter /FlateDecode /Length1 ' . strlen($p['bin']), (string) gzcompress($p['bin'], 9));
            $o[$n + 4] = $flux('', "/CIDInit /ProcSet findresource begin 12 dict begin begincmap /CMapName /U def /CMapType 2 def\n1 begincodespacerange <0000> <FFFF> endcodespacerange\n" . $blocs . 'endcmap end end');
            $refs .= "/F$g $n 0 R ";
        }
        foreach ($this->images as $i => [$bin, $l, $h]) {
            $o[] = $flux("/Type /XObject /Subtype /Image /Width $l /Height $h /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode", $bin);
            $img .= '/I' . ($i + 1) . ' ' . count($o) . ' 0 R ';
        }
        foreach ($this->liens as [$a, $b, $c, $d, $url]) {
            $ann .= sprintf('<< /Type /Annot /Subtype /Link /Border [0 0 0] /Rect [%.2F %.2F %.2F %.2F] /A << /S /URI /URI (%s) >> >> ', $a, $b, $c, $d, addcslashes($url, '\\()'));
        }
        $o[3] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Contents 4 0 R /Resources << /Font << %s>> /XObject << %s>> >> /Annots [%s] >>', self::L, self::H, $refs, $img, $ann);
        $s = "%PDF-1.7\n%\xE2\xE3\xCF\xD3\n";
        $pos = '';
        foreach ($o as $n => $corps) {
            $pos .= sprintf("%010d 00000 n \n", strlen($s));
            $s .= "$n 0 obj\n$corps\nendobj\n";
        }

        return $s . "xref\n0 " . (count($o) + 1) . "\n0000000000 65535 f \n" . $pos . 'trailer << /Size ' . (count($o) + 1) . ' /Root 1 0 R /Info 5 0 R >>' . "\nstartxref\n" . strrpos($s . 'xref', 'xref') . "\n%%EOF";
    }

    private static function rvb(string $h): string
    {
        return implode(' ', array_map(fn ($c) => rtrim(rtrim(sprintf('%.3F', hexdec($c) / 255), '0'), '.'), str_split(ltrim($h, '#'), 2)));
    }

    private static function chaine(string $s): string
    {
        return '<FEFF' . strtoupper(bin2hex(mb_convert_encoding($s, 'UTF-16BE', 'UTF-8'))) . '>';
    }

    /** Lecture du fichier TrueType : caractères connus, largeurs, mesures. */
    private function &police(int $graisse): array
    {
        if (! isset($this->polices[$graisse])) {
            $b = (string) file_get_contents(public_path("fonts/pdf/inter-$graisse.ttf"));
            $u16 = static fn (int $p): int => (ord($b[$p]) << 8) | ord($b[$p + 1]);
            $s16 = static fn (int $p): int => ($v = $u16($p)) > 32767 ? $v - 65536 : $v;
            $u32 = static fn (int $p): int => unpack('N', $b, $p)[1];
            $t = [];
            for ($i = 0; $i < $u16(4); $i++) {
                $t[substr($b, 12 + 16 * $i, 4)] = $u32(12 + 16 * $i + 8);
            }
            $cmap = [];
            for ($i = 0; $i < $u16($t['cmap'] + 2); $i++) {
                $s = $t['cmap'] + $u32($t['cmap'] + 4 + 8 * $i + 4);
                if ($u16($s) !== 4) {
                    continue;
                }
                $n = $u16($s + 6);
                for ($k = 0; $k < $n; $k += 2) {
                    $fin = $u16($s + 14 + $k);
                    $deb = $u16($s + 16 + $n + $k);
                    $delta = $u16($s + 16 + 2 * $n + $k);
                    $pr = $s + 16 + 3 * $n + $k;
                    $ro = $u16($pr);
                    for ($c = $deb; $c <= $fin && $c !== 0xFFFF; $c++) {
                        $g = $ro === 0 ? ($c + $delta) & 0xFFFF : $u16($pr + $ro + 2 * ($c - $deb));
                        if ($ro !== 0 && $g !== 0) {
                            $g = ($g + $delta) & 0xFFFF;
                        }
                        if ($g !== 0) {
                            $cmap[$c] = $g;
                        }
                    }
                }
                break;
            }
            $larg = [];
            $nh = $u16($t['hhea'] + 34);
            for ($g = 0, $ng = $u16($t['maxp'] + 4); $g < $ng; $g++) {
                $larg[$g] = $u16($t['hmtx'] + 4 * min($g, $nh - 1));
            }
            $this->polices[$graisse] = ['cmap' => $cmap, 'larg' => $larg, 'u' => $u16($t['head'] + 18), 'bbox' => array_map($s16, [$t['head'] + 36, $t['head'] + 38, $t['head'] + 40, $t['head'] + 42]),
                'asc' => $s16($t['hhea'] + 4), 'desc' => $s16($t['hhea'] + 6), 'bin' => $b, 'vus' => []];
        }

        return $this->polices[$graisse];
    }
}
