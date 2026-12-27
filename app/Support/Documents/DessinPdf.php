<?php

declare(strict_types=1);

namespace App\Support\Documents;

/**
 * Page de PDF redessinée (D-095). « Microsoft Print to PDF » et certaines imprimantes virtuelles transforment chaque lettre en contour :
 * le fichier ne contient alors plus aucun texte. On redessine les lettres seules, en noir sur blanc (fonds, pastilles, barres et puces sont
 * laissés de côté, même un texte blanc sur fond sombre devient lisible), et on sépare les colonnes : le lecteur de photo lit alors sans confusion.
 */
final class DessinPdf
{
    private const HAUT = 3300;   // dessin en grand, puis réduit : bords lissés

    private const RENDU = 2400;

    private \GdImage $im;

    private int $formes = 0;

    /** @var list<array{0:float,1:float,2:float,3:float}> cadre de chaque forme dessinée */
    private array $cadres = [];

    /** @param \Closure(string,array):?array{0:string,1:array,2:list<float>} $forme contenu d'un bloc réutilisé (nom, ressources)
     * @param \Closure(string,array):float $opacite opacité d'un réglage graphique (nom, ressources) */
    private function __construct(private readonly \Closure $forme, private readonly \Closure $opacite, private readonly float $fin)
    {
    }

    /** Images JPEG de la page dans l'ordre de lecture (en-tête, colonne large, colonne étroite) ; vide si elle n'a presque pas de contours.
     * @param list<float> $cadre x0, y0, x1, y1 @return list<string> */
    public static function page(string $flux, array $res, array $cadre, \Closure $forme, \Closure $opacite, float $fin): array
    {
        [$x0, $y0, $x1, $y1] = $cadre;
        $l = $x1 - $x0;
        $h = $y1 - $y0;
        if ($l < 50 || $h < 50 || ! function_exists('imagefilledpolygon')) {
            return [];
        }
        $k = self::HAUT / max($l, $h);
        $d = new self($forme, $opacite, $fin);
        $im = imagecreatetruecolor((int) ceil($l * $k), (int) ceil($h * $k));
        if (! $im) {
            return [];
        }
        $d->im = $im;
        imagefill($im, 0, 0, 0xFFFFFF);
        $d->executer($flux, $res, [$k, 0, 0, -$k, -$x0 * $k, $y1 * $k], 0);
        if ($d->formes < 150) {
            return [];
        }
        $out = [];
        foreach ($d->zones((float) imagesx($im), (float) imagesy($im)) as [$zx, $zy, $zl, $zh]) {
            $r = self::RENDU / self::HAUT;
            $petit = imagecreatetruecolor(max(1, (int) round($zl * $r)), max(1, (int) round($zh * $r)));
            imagecopyresampled($petit, $im, 0, 0, (int) $zx, (int) $zy, imagesx($petit), imagesy($petit), (int) $zl, (int) $zh);
            ob_start();
            imagejpeg($petit, null, 85);
            $out[] = (string) ob_get_clean();
        }

        return $out;
    }

    /**
     * Zones à lire l'une après l'autre. Une gouttière est une bande verticale qu'aucune lettre ne traverse à partir d'une certaine hauteur
     * jusqu'en bas ; il faut du texte en quantité des deux côtés. @return list<array{0:float,1:float,2:float,3:float}> x, y, largeur, hauteur
     */
    private function zones(float $l, float $h): array
    {
        $n = 240;
        $pas = $l / $n;
        $bas = array_fill(0, $n, 0.0);   // pour chaque bande : bas de la dernière lettre qui la traverse
        foreach ($this->cadres as [$x0, , $x1, $y1]) {
            for ($i = max(0, (int) floor($x0 / $pas)), $f = min($n - 1, (int) floor($x1 / $pas)); $i <= $f; $i++) {
                $bas[$i] = max($bas[$i], $y1);
            }
        }
        $mieux = null;
        for ($i = (int) ($n * 0.15); $i < $n * 0.85; $i++) {
            if ($bas[$i] > $h * 0.45) {
                continue;
            }
            for ($j = $i, $haut = 0.0; $j < $n && $bas[$j] <= $h * 0.45; $j++) {
                $haut = max($haut, $bas[$j]);
            }
            $x = ($i + $j) / 2 * $pas;
            $g = $d = 0;
            foreach ($this->cadres as [$x0, $y0]) {
                if ($y0 >= $haut) {
                    $x0 < $x ? $g++ : $d++;
                }
            }
            if ($j - $i >= 3 && min($g, $d) >= max(40, 0.08 * ($g + $d)) && ($mieux === null || $j - $i > $mieux[0])) {
                $mieux = [$j - $i, $x, $haut + 4, $g, $d];
            }
            $i = $j;
        }
        if ($mieux === null) {
            return [[0.0, 0.0, $l, $h]];
        }
        [, $x, $y, $g, $d] = $mieux;
        $cols = [[0.0, $y, $x, $h - $y], [$x, $y, $l - $x, $h - $y]];

        return array_merge($y > $h * 0.02 ? [[0.0, 0.0, $l, $y]] : [], $g >= $d ? $cols : array_reverse($cols));
    }

    private function executer(string $flux, array $res, array $m, int $prof): void
    {
        $args = $pile = $sous = $tous = [];
        $cx = $cy = $dx = $dy = 0.0;
        $visible = true;
        $n = 0;
        $long = strlen($flux);
        $pos = 0;
        $fermer = function () use (&$sous, &$tous): void {
            if (count($sous) >= 6) {
                $tous[] = $sous;
            }
            $sous = [];
        };
        while ($pos < $long) {
            $pos += strspn($flux, " \t\r\n\0\f", $pos);
            $t = substr($flux, $pos, strcspn($flux, " \t\r\n\0\f", $pos));
            $pos += strlen($t);
            if ($t === '') {
                break;
            }
            $c = $t[0];
            if (($c >= '0' && $c <= '9') || $c === '-' || $c === '.' || $c === '+') {
                $args[] = (float) $t;

                continue;
            }
            if ($c === '/') {
                $args[] = $t;

                continue;
            }
            if ((++$n & 4095) === 0 && microtime(true) > $this->fin) {
                return;
            }
            $a = $args;
            $args = [];
            $nb = count($a);
            switch ($t) {
                case 'm':
                    $fermer();
                    if ($nb < 2) {
                        break;
                    }
                    [$cx, $cy] = [$dx, $dy] = [(float) $a[0], (float) $a[1]];
                    $sous = [$m[0] * $cx + $m[2] * $cy + $m[4], $m[1] * $cx + $m[3] * $cy + $m[5]];
                    break;
                case 'l':
                    if ($nb < 2) {
                        break;
                    }
                    [$cx, $cy] = [(float) $a[0], (float) $a[1]];
                    $sous[] = $m[0] * $cx + $m[2] * $cy + $m[4];
                    $sous[] = $m[1] * $cx + $m[3] * $cy + $m[5];
                    break;
                case 'c':
                case 'v':
                case 'y':
                    if ($nb < ($t === 'c' ? 6 : 4)) {
                        break;
                    }
                    $p = array_map('floatval', $t === 'c' ? $a : ($t === 'v' ? [$cx, $cy, ...$a] : [$a[0], $a[1], $a[2], $a[3], $a[2], $a[3]]));
                    // autant de segments que la taille à l'écran le demande
                    $s = min(8, max(2, (int) ((abs($p[4] - $cx) + abs($p[5] - $cy)) * (abs($m[0]) + abs($m[1])) / 5)));
                    for ($i = 1; $i <= $s; $i++) {
                        $u = $i / $s;
                        $w = 1 - $u;
                        [$q0, $q1, $q2, $q3] = [$w * $w * $w, 3 * $w * $w * $u, 3 * $w * $u * $u, $u * $u * $u];
                        $x = $q0 * $cx + $q1 * $p[0] + $q2 * $p[2] + $q3 * $p[4];
                        $y = $q0 * $cy + $q1 * $p[1] + $q2 * $p[3] + $q3 * $p[5];
                        $sous[] = $m[0] * $x + $m[2] * $y + $m[4];
                        $sous[] = $m[1] * $x + $m[3] * $y + $m[5];
                    }
                    [$cx, $cy] = [$p[4], $p[5]];
                    break;
                case 'h':
                    $fermer();
                    [$cx, $cy] = [$dx, $dy];
                    break;
                case 're':
                    $fermer();
                    if ($nb >= 4) {
                        [$x, $y, $l, $h] = array_map('floatval', $a);
                        foreach ([[$x, $y], [$x + $l, $y], [$x + $l, $y + $h], [$x, $y + $h]] as [$px, $py]) {
                            $sous[] = $m[0] * $px + $m[2] * $py + $m[4];
                            $sous[] = $m[1] * $px + $m[3] * $py + $m[5];
                        }
                        $fermer();
                    }
                    break;
                case 'f':
                case 'F':
                case 'f*':
                case 'B':
                case 'B*':
                case 'b':
                case 'b*':
                    $fermer();
                    if ($visible && $tous !== []) {
                        $this->remplir($tous, str_contains($t, '*'));
                    }
                    $tous = [];
                    break;
                case 'n':
                case 'S':
                case 's':
                    $sous = $tous = [];
                    break;
                case 'q':
                    $pile[] = [$m, $visible];
                    break;
                case 'Q':
                    if ($pile !== []) {
                        [$m, $visible] = array_pop($pile);
                    }
                    break;
                case 'cm':
                    if ($nb >= 6) {
                        $a = array_map('floatval', $a);
                        $m = [$a[0] * $m[0] + $a[1] * $m[2], $a[0] * $m[1] + $a[1] * $m[3], $a[2] * $m[0] + $a[3] * $m[2], $a[2] * $m[1] + $a[3] * $m[3], $a[4] * $m[0] + $a[5] * $m[2] + $m[4], $a[4] * $m[1] + $a[5] * $m[3] + $m[5]];
                    }
                    break;
                case 'gs':
                    $visible = ($this->opacite)((string) ($a[0] ?? ''), $res) >= 0.45;
                    break;
                case 'Do':
                    if ($prof < 4 && ($f = ($this->forme)((string) ($a[0] ?? ''), $res)) !== null) {
                        $b = $f[2];
                        $this->executer($f[0], $f[1], [$b[0] * $m[0] + $b[1] * $m[2], $b[0] * $m[1] + $b[1] * $m[3], $b[2] * $m[0] + $b[3] * $m[2], $b[2] * $m[1] + $b[3] * $m[3], $b[4] * $m[0] + $b[5] * $m[2] + $m[4], $b[4] * $m[1] + $b[5] * $m[3] + $m[5]], $prof + 1);
                    }
                    break;
            }
        }
    }

    /** Une lettre (ou un mot d'un seul tenant), pas un fond, une barre ni une puce ronde. */
    private function lettre(array $tous): bool
    {
        $x0 = $y0 = INF;
        $x1 = $y1 = -INF;
        foreach ($tous as $s) {
            for ($i = 0, $n = count($s); $i < $n; $i += 2) {
                [$x0, $x1, $y0, $y1] = [min($x0, $s[$i]), max($x1, $s[$i]), min($y0, $s[$i + 1]), max($y1, $s[$i + 1])];
            }
        }
        $l = $x1 - $x0;
        $h = $y1 - $y0;
        if ($h > self::HAUT * 0.05 || $x1 < 0 || $y1 < 0 || $x0 > imagesx($this->im) || $y0 > imagesy($this->im)) {
            return false;
        }
        if (count($tous) === 1 && $l > 0 && $h > 0) {
            $s = $tous[0];
            for ($i = 0, $a = 0.0, $n = count($s); $i < $n; $i += 2) {
                $j = ($i + 2) % $n;
                $a += $s[$i] * $s[$j + 1] - $s[$j] * $s[$i + 1];
            }
            $plein = abs($a) / 2 / ($l * $h);
            if (($l > 80 && $plein > 0.8) || ($h > 14 && $l >= $h * 0.9 && $plein > 0.74)) {
                return false;
            }
        }
        if ($l > 1 || $h > 1) {
            $this->cadres[] = [$x0, $y0, $x1, $y1];
        }

        return true;
    }

    /**
     * Règle habituelle des lettres : un contour tourné dans l'autre sens est un trou (o, e, a), rattaché au plein qui l'entoure ;
     * deux pleins qui se croisent (barre du t) restent pleins. $alterne : règle « pair-impair », tout est réuni.
     */
    private function remplir(array $tous, bool $alterne): void
    {
        if (! $this->lettre($tous)) {
            return;
        }
        if ($alterne || count($tous) === 1) {
            $this->peindre($tous);

            return;
        }
        $f = [];
        foreach ($tous as $s) {
            $aire = 0.0;
            $x0 = $y0 = INF;
            $x1 = $y1 = -INF;
            for ($i = 0, $n = count($s); $i < $n; $i += 2) {
                $j = ($i + 2) % $n;
                $aire += $s[$i] * $s[$j + 1] - $s[$j] * $s[$i + 1];
                [$x0, $x1, $y0, $y1] = [min($x0, $s[$i]), max($x1, $s[$i]), min($y0, $s[$i + 1]), max($y1, $s[$i + 1])];
            }
            $f[] = [$aire, $x0, $y0, $x1, $y1, $s];
        }
        usort($f, fn ($a, $b) => abs($b[0]) <=> abs($a[0]));
        $sens = $f[0][0] >= 0;
        $pleins = [];
        foreach ($f as $x) {
            $chez = null;
            if (($x[0] >= 0) !== $sens) {
                foreach ($pleins as $k => $p) {   // le plus petit plein qui l'entoure
                    $chez = $p[0][1] <= $x[1] + 1 && $p[0][2] <= $x[2] + 1 && $p[0][3] >= $x[3] - 1 && $p[0][4] >= $x[4] - 1 ? $k : $chez;
                }
            }
            if ($chez === null) {
                $pleins[] = [$x, [$x[5]]];
            } else {
                $pleins[$chez][1][] = $x[5];
            }
        }
        foreach ($pleins as $p) {
            $this->peindre($p[1]);
        }
    }

    /** Contours réunis par des ponts d'épaisseur nulle : les trous restent de la couleur du fond. */
    private function peindre(array $tous): void
    {
        $p = $tous[0];
        [$x, $y] = [$p[0], $p[1]];
        for ($i = 1, $n = count($tous); $i < $n; $i++) {
            array_push($p, $x, $y, ...$tous[$i]);
            array_push($p, $tous[$i][0], $tous[$i][1]);
        }
        foreach ($p as &$v) {
            $v = (int) round(max(-20000, min(20000, $v)));
        }
        unset($v);
        imagefilledpolygon($this->im, $p, 0x000000);
        $this->formes++;
    }
}
