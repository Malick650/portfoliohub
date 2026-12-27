<?php

declare(strict_types=1);

namespace App\Support\Documents;

/**
 * Lecture d'un PDF en PHP seul (D-091), sans programme installé sur le serveur.
 * texte()  : texte des pages, polices intégrées comprises (tables ToUnicode : exports de Word, Canva, Google Docs, Chrome, LibreOffice…) ;
 * images() : images des pages d'un PDF scanné (JPEG tel quel, image brute convertie en PNG), pour la lecture par l'IA.
 * Un fichier abîmé ou inattendu donne un résultat vide, jamais une erreur.
 */
final class LecteurPdf
{
    private const PAGES = 15;

    private const DUREE = 12.0;

    /** @var array<int,array{0:mixed,1:?string}> objets : [valeur, flux brut] */
    private array $objets = [];

    /** @var array<int,int> position du début de chaque objet dans le fichier */
    private array $positions = [];

    private string $s = '';

    private int $p = 0;

    private float $fin;

    /** @var array<int|string,array<string,mixed>> */
    private array $polices = [];

    private function __construct(private readonly string $brut)
    {
        $this->fin = microtime(true) + self::DUREE;
        if (preg_match_all('/(?<!\d)(\d{1,8})\s+\d{1,5}\s+obj\b/', $brut, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[1] as $i => $n) {
                $this->positions[(int) $n[0]] = $m[0][$i][1] + strlen($m[0][$i][0]);   // la dernière version d'un objet l'emporte
            }
        }
        foreach (array_keys($this->positions) as $n) {   // objets rangés dans des flux compressés (PDF 1.5 et plus)
            [$d] = $this->objet($n);
            if (is_array($d) && ($d['/Type'] ?? '') === '/ObjStm') {
                $this->deplier($n, $d);
            }
        }
    }

    public static function texte(string $chemin): string
    {
        return self::proteger($chemin, '', fn (self $l) => $l->lireTexte());
    }

    /** @return list<array{mime:string,data:string}> */
    public static function images(string $chemin, int $max = 4): array
    {
        return self::proteger($chemin, [], fn (self $l) => $l->lireImages($max));
    }

    public static function protege(string $chemin): bool
    {
        return preg_match('/\/Encrypt\s+\d+\s+\d+\s+R/', (string) @file_get_contents($chemin)) === 1;
    }

    private static function proteger(string $chemin, mixed $defaut, \Closure $lire): mixed
    {
        $brut = (string) @file_get_contents($chemin);
        if (! str_contains(substr($brut, 0, 1024), '%PDF') || self::protege($chemin)) {
            return $defaut;
        }
        try {
            return $lire(new self($brut));
        } catch (\Throwable $e) {
            report($e);

            return $defaut;
        }
    }

    /* ───────── objets ───────── */

    /** @return array{0:mixed,1:?string} */
    private function objet(int $n): array
    {
        if (isset($this->objets[$n])) {
            return $this->objets[$n];
        }
        if (! isset($this->positions[$n])) {
            return [null, null];
        }
        $avant = [$this->s, $this->p];
        [$this->s, $this->p] = [$this->brut, $this->positions[$n]];
        $v = $this->valeur();
        $flux = null;
        $this->blancs();
        if (is_array($v) && substr_compare($this->s, 'stream', $this->p, 6) === 0) {
            $d = $this->p + 6;
            $d += ($this->s[$d] ?? '') === "\r" ? 1 : 0;
            $d += ($this->s[$d] ?? '') === "\n" ? 1 : 0;
            $l = $v['/Length'] ?? null;
            if (is_float($l) && $l > 0 && preg_match('/\G\s*endstream/', $this->brut, $x, 0, $d + (int) $l)) {
                $flux = substr($this->brut, $d, (int) $l);
            } else {
                $f = strpos($this->brut, 'endstream', $d);
                $flux = $f === false ? '' : rtrim(substr($this->brut, $d, $f - $d), "\r\n");
            }
        }
        [$this->s, $this->p] = $avant;

        return $this->objets[$n] = [$v, $flux];
    }

    private function deplier(int $n, array $d): void
    {
        $t = $this->flux($n);
        $debut = (int) ($this->v($d['/First'] ?? 0));
        $paires = preg_split('/\s+/', trim(substr($t, 0, $debut))) ?: [];
        for ($i = 0; $i + 1 < count($paires); $i += 2) {
            $num = (int) $paires[$i];
            if (isset($this->positions[$num])) {
                continue;
            }
            $avant = [$this->s, $this->p];
            [$this->s, $this->p] = [$t, $debut + (int) $paires[$i + 1]];
            $this->objets[$num] = [$this->valeur(), null];
            [$this->s, $this->p] = $avant;
        }
    }

    /** Valeur réelle derrière une référence. */
    private function v(mixed $x): mixed
    {
        for ($i = 0; $i < 6 && is_array($x) && ($x[0] ?? null) === 'R'; $i++) {
            $x = $this->objet($x[1])[0];
        }

        return $x;
    }

    /** Flux décodé d'un objet (Flate, ASCII85, ASCIIHex, prédicteurs PNG). */
    private function flux(int $n): string
    {
        [$d, $f] = $this->objet($n);
        if ($f === null || ! is_array($d)) {
            return '';
        }
        $filtres = $this->v($d['/Filter'] ?? []);
        $filtres = is_array($filtres) ? $filtres : [$filtres];
        $params = $this->v($d['/DecodeParms'] ?? []);
        $params = is_array($params) && array_is_list($params) ? $params : [$params];
        foreach (array_values($filtres) as $i => $nom) {
            $nom = $this->v($nom);
            if ($nom === '/FlateDecode' || $nom === '/Fl') {
                $x = @gzuncompress($f);
                $x = $x !== false ? $x : @gzinflate(substr($f, 2));
                $f = $x !== false ? $x : self::degonfler($f);
                $dp = $this->v($params[$i] ?? []);
                if (is_array($dp) && (int) ($dp['/Predictor'] ?? 1) >= 10) {
                    $f = self::predicteur($f, max(1, (int) ceil((int) ($dp['/Colors'] ?? 1) * (int) ($dp['/BitsPerComponent'] ?? 8) / 8)),
                        (int) ceil((int) ($dp['/Columns'] ?? 1) * (int) ($dp['/Colors'] ?? 1) * (int) ($dp['/BitsPerComponent'] ?? 8) / 8));
                }
            } elseif ($nom === '/ASCII85Decode' || $nom === '/A85') {
                $f = self::ascii85($f);
            } elseif ($nom === '/ASCIIHexDecode' || $nom === '/AHx') {
                $h = (string) preg_replace('/[^0-9a-f]/i', '', explode('>', $f)[0]);
                $f = (string) hex2bin(strlen($h) % 2 ? $h . '0' : $h);
            } else {
                return $f;   // image (DCT, JPX…) : le reste est laissé tel quel
            }
        }

        return $f;
    }

    /** Flux coupé ou abîmé : ce qui a pu être décompressé est gardé. */
    private static function degonfler(string $f): string
    {
        $c = @inflate_init(ZLIB_ENCODING_DEFLATE);
        $out = '';
        foreach ($c ? str_split($f, 512) : [] as $bout) {
            $x = @inflate_add($c, $bout);
            if ($x === false) {
                break;
            }
            $out .= $x;
        }

        return $out;
    }

    private static function predicteur(string $f, int $bpp, int $large): string
    {
        $out = '';
        $prec = str_repeat("\0", $large);
        for ($i = 0; $i + 1 < strlen($f); $i += $large + 1) {
            $type = ord($f[$i]);
            $l = str_pad(substr($f, $i + 1, $large), $large, "\0");
            for ($j = 0; $type > 0 && $j < $large; $j++) {
                $a = $j >= $bpp ? ord($l[$j - $bpp]) : 0;
                $b = ord($prec[$j]);
                $c = $j >= $bpp ? ord($prec[$j - $bpp]) : 0;
                $q = $a + $b - $c;
                $paeth = abs($q - $a) <= abs($q - $b) && abs($q - $a) <= abs($q - $c) ? $a : (abs($q - $b) <= abs($q - $c) ? $b : $c);
                $l[$j] = chr((ord($l[$j]) + match ($type) { 1 => $a, 2 => $b, 3 => intdiv($a + $b, 2), 4 => $paeth, default => 0 }) & 255);
            }
            $out .= $l;
            $prec = $l;
        }

        return $out;
    }

    private static function ascii85(string $s): string
    {
        $s = (string) preg_replace('/\s+/', '', explode('~>', ltrim($s, '<~'))[0]);
        $out = '';
        foreach (str_split(str_replace('z', '!!!!!', $s), 5) as $g) {
            $n = strlen($g);
            $v = 0;
            foreach (str_split(str_pad($g, 5, 'u')) as $c) {
                $v = $v * 85 + ord($c) - 33;
            }
            $out .= substr(pack('N', $v & 0xFFFFFFFF), 0, max(0, $n - 1));
        }

        return $out;
    }

    /* ───────── analyse : nombres = float, noms = « /Nom », chaînes = ['S', octets], références = ['R', n], opérateurs = ['O', nom] ───────── */

    private function blancs(): void
    {
        while (true) {
            $this->p += strspn($this->s, " \t\r\n\f\0", $this->p);
            if (($this->s[$this->p] ?? '') !== '%') {
                return;
            }
            $this->p += strcspn($this->s, "\r\n", $this->p);
        }
    }

    private function valeur(): mixed
    {
        $this->blancs();
        $c = $this->s[$this->p] ?? '';
        if ($c === '') {
            return null;
        }
        if ($c === '/') {
            $l = strcspn($this->s, " \t\r\n\f\0/<>[](){}%", $this->p + 1);
            $nom = substr($this->s, $this->p, $l + 1);
            $this->p += $l + 1;

            return str_contains($nom, '#') ? (string) preg_replace_callback('/#([0-9a-f]{2})/i', fn ($m) => chr((int) hexdec($m[1])), $nom) : $nom;
        }
        if ($c === '<' && ($this->s[$this->p + 1] ?? '') === '<') {
            $this->p += 2;
            $d = [];
            while (true) {
                $this->blancs();
                if (substr($this->s, $this->p, 2) === '>>' || ! isset($this->s[$this->p])) {
                    $this->p += 2;

                    return $d;
                }
                $k = $this->valeur();
                $v = $this->valeur();
                if (is_string($k)) {
                    $d[$k] = $v;
                } elseif ($k === null) {
                    return $d;
                }
            }
        }
        if ($c === '<') {
            $f = strpos($this->s, '>', $this->p);
            $h = (string) preg_replace('/[^0-9a-f]/i', '', substr($this->s, $this->p + 1, ($f === false ? strlen($this->s) : $f) - $this->p - 1));
            $this->p = $f === false ? strlen($this->s) : $f + 1;

            return ['S', (string) hex2bin(strlen($h) % 2 ? $h . '0' : $h)];
        }
        if ($c === '(') {
            return ['S', $this->chaine()];
        }
        if ($c === '[') {
            $this->p++;
            $a = [];
            while (true) {
                $this->blancs();
                if (($this->s[$this->p] ?? ']') === ']') {
                    $this->p++;

                    return $a;
                }
                $a[] = $this->valeur();
            }
        }
        if (preg_match('/\G(\d+)\s+\d+\s+R(?![A-Za-z])/', $this->s, $m, 0, $this->p)) {
            $this->p += strlen($m[0]);

            return ['R', (int) $m[1]];
        }
        if (preg_match('/\G[+-]*(?:\d+\.?\d*|\.\d+)/', $this->s, $m, 0, $this->p)) {
            $this->p += strlen($m[0]);

            return (float) $m[0];
        }
        $l = max(1, strcspn($this->s, " \t\r\n\f\0/<>[](){}%", $this->p));
        $mot = substr($this->s, $this->p, $l);
        $this->p += $l;

        return match ($mot) {
            'true' => true, 'false' => false, 'null' => '', default => ['O', $mot]
        };
    }

    private function chaine(): string
    {
        $out = '';
        $niveau = 1;
        $n = strlen($this->s);
        for ($this->p++; $this->p < $n; $this->p++) {
            $l = strcspn($this->s, '()\\', $this->p);
            $out .= substr($this->s, $this->p, $l);
            $this->p += $l;
            $c = $this->s[$this->p] ?? '';
            if ($c === '\\') {
                $s = $this->s[++$this->p] ?? '';
                if (preg_match('/\G[0-7]{1,3}/', $this->s, $m, 0, $this->p)) {
                    $out .= chr((int) octdec($m[0]) & 255);
                    $this->p += strlen($m[0]) - 1;
                } elseif ($s === "\r") {
                    $this->p += ($this->s[$this->p + 1] ?? '') === "\n" ? 1 : 0;
                } elseif ($s !== "\n") {
                    $out .= ['n' => "\n", 'r' => "\r", 't' => "\t", 'b' => "\x08", 'f' => "\f"][$s] ?? $s;
                }
            } elseif ($c === '(') {
                $niveau++;
                $out .= '(';
            } elseif ($c === ')') {
                if (--$niveau === 0) {
                    $this->p++;

                    return $out;
                }
                $out .= ')';
            }
        }

        return $out;
    }

    /* ───────── pages ───────── */

    /** @return list<array<string,mixed>> pages dans l'ordre, ressources héritées */
    private function pages(): array
    {
        $out = [];
        $racine = null;
        foreach (array_unique(array_merge(array_keys($this->positions), array_keys($this->objets))) as $n) {
            $d = $this->objet((int) $n)[0];
            if (is_array($d) && ($d['/Type'] ?? '') === '/Catalog') {
                $racine = $this->v($d['/Pages'] ?? null);
            }
        }
        $vus = 0;
        $suivre = function (mixed $noeud, mixed $res) use (&$suivre, &$out, &$vus): void {
            if (! is_array($noeud) || ++$vus > 2000 || count($out) >= self::PAGES) {
                return;
            }
            $res = $noeud['/Resources'] ?? $res;
            if (isset($noeud['/Kids'])) {
                foreach ((array) $this->v($noeud['/Kids']) as $k) {
                    $suivre($this->v($k), $res);
                }
            } else {
                $out[] = ['/Resources' => $res] + $noeud;
            }
        };
        $suivre($racine, []);
        if ($out === []) {   // arbre des pages abîmé : toutes les pages trouvées
            foreach (array_keys($this->positions) as $n) {
                $d = $this->objet($n)[0];
                if (is_array($d) && ($d['/Type'] ?? '') === '/Page' && count($out) < self::PAGES) {
                    $out[] = $d;
                }
            }
        }

        return $out;
    }

    private function lireTexte(): string
    {
        $pages = [];
        foreach ($this->pages() as $page) {
            if (! $this->aDuTexte((array) $this->v($page['/Resources'] ?? []))) {   // aucune police : rien à lire, inutile de tout parcourir
                $pages[] = self::lignes([]);

                continue;
            }
            $flux = $this->contenu($page);
            $morceaux = [];
            $this->executer($flux, (array) $this->v($page['/Resources'] ?? []), [1, 0, 0, 1, 0, 0], $morceaux, 0);
            $pages[] = self::lignes($morceaux);
        }

        return trim((string) preg_replace("/\n{3,}/", "\n\n", self::assembler($pages)));
    }

    /** La page, ou un bloc qu'elle réutilise, a-t-elle au moins une police ? */
    private function aDuTexte(array $res, int $prof = 0): bool
    {
        if ((array) $this->v($res['/Font'] ?? []) !== []) {
            return true;
        }
        foreach ($prof < 6 ? (array) $this->v($res['/XObject'] ?? []) : [] as $r) {
            $d = $this->v($r);
            if (is_array($d) && ($d['/Subtype'] ?? '') === '/Form' && $this->aDuTexte((array) $this->v($d['/Resources'] ?? []), $prof + 1)) {
                return true;
            }
        }

        return false;
    }

    /** Contenu entier d'une page, qu'il soit d'un seul tenant ou en plusieurs flux. */
    private function contenu(array $page): string
    {
        $contenu = $page['/Contents'] ?? null;
        $refs = is_array($contenu) && ($contenu[0] ?? null) === 'R' && $this->objet($contenu[1])[1] !== null ? [$contenu] : (array) $this->v($contenu);
        $flux = '';
        foreach ($refs as $r) {
            $flux .= is_array($r) && ($r[0] ?? null) === 'R' ? $this->flux($r[1]) . "\n" : '';
        }

        return $flux;
    }

    /** Exécute les opérateurs de texte d'un flux ; chaque morceau garde sa position. */
    private function executer(string $flux, array $res, array $ctm, array &$out, int $prof): void
    {
        $avant = [$this->s, $this->p];
        [$this->s, $this->p] = [$flux, 0];
        $polices = (array) $this->v($res['/Font'] ?? []);
        $xo = (array) $this->v($res['/XObject'] ?? []);
        $pile = $args = [];
        $tm = $tlm = [1, 0, 0, 1, 0, 0];
        $police = null;
        $taille = 12.0;
        $inter = $car = $mot = 0.0;
        $echelle = 1.0;
        $x = function (int $i) use (&$args): float {
            return is_float($args[$i] ?? null) ? $args[$i] : 0.0;
        };
        $ligne = function (float $tx, float $ty) use (&$tlm, &$tm): void {
            $tlm = $tm = self::fois([1, 0, 0, 1, $tx, $ty], $tlm);
        };
        $montrer = function (string $octets) use (&$tm, &$ctm, &$out, &$police, &$taille, &$car, &$mot, &$echelle): void {
            [$t, $large, $nb, $esp] = $this->decoder($octets, $police);
            $m = self::fois($tm, $ctm);
            $avance = ($large / 1000 * $taille + $nb * $car + $esp * $mot) * $echelle;
            if ($t !== '') {
                $k = hypot($m[0], $m[1]);
                $out[] = ['x' => $m[4], 'y' => $m[5], 'l' => $avance * $k, 'h' => max(1.0, abs($taille * hypot($m[2], $m[3]))), 't' => $t];
            }
            $tm = self::fois([1, 0, 0, 1, $avance, 0], $tm);
        };
        while (microtime(true) < $this->fin && $this->p < strlen($this->s)) {
            $v = $this->valeur();
            if ($v === null) {
                break;
            }
            if (! is_array($v) || ($v[0] ?? null) !== 'O') {
                $args[] = $v;
                if (count($args) > 40) {
                    array_shift($args);
                }

                continue;
            }
            switch ($v[1]) {
                case 'q': $pile[] = $ctm; break;
                case 'Q': $ctm = array_pop($pile) ?? $ctm; break;
                case 'cm': $ctm = self::fois([$x(0), $x(1), $x(2), $x(3), $x(4), $x(5)], $ctm); break;
                case 'BT': $tm = $tlm = [1, 0, 0, 1, 0, 0]; break;
                case 'Tf': $police = $this->police($polices[$args[0] ?? ''] ?? null); $taille = $x(1); break;
                case 'Tc': $car = $x(0); break;
                case 'Tw': $mot = $x(0); break;
                case 'Tz': $echelle = $x(0) / 100 ?: 1.0; break;
                case 'TL': $inter = $x(0); break;
                case 'Td': $ligne($x(0), $x(1)); break;
                case 'TD': $inter = -$x(1); $ligne($x(0), $x(1)); break;
                case 'Tm': $tm = $tlm = [$x(0), $x(1), $x(2), $x(3), $x(4), $x(5)]; break;
                case 'T*': $ligne(0, -$inter); break;
                case 'Tj': $montrer((string) ($args[0][1] ?? '')); break;
                case "'": $ligne(0, -$inter); $montrer((string) ($args[0][1] ?? '')); break;
                case '"': $mot = $x(0); $car = $x(1); $ligne(0, -$inter); $montrer((string) ($args[2][1] ?? '')); break;
                case 'TJ':
                    foreach (is_array($args[0] ?? null) ? $args[0] : [] as $e) {
                        if (is_float($e)) {
                            $tm = self::fois([1, 0, 0, 1, -$e / 1000 * $taille * $echelle, 0], $tm);
                        } elseif (is_array($e) && ($e[0] ?? null) === 'S') {
                            $montrer($e[1]);
                        }
                    }
                    break;
                case 'Do':
                    $r = $xo[$args[0] ?? ''] ?? null;
                    if ($prof < 5 && is_array($r) && ($r[0] ?? null) === 'R' && is_array($d = $this->v($r)) && ($d['/Subtype'] ?? '') === '/Form') {
                        $mat = array_map('floatval', (array) ($this->v($d['/Matrix'] ?? null) ?: [1, 0, 0, 1, 0, 0]));
                        $this->executer($this->flux($r[1]), (array) $this->v($d['/Resources'] ?? $res), self::fois(count($mat) === 6 ? $mat : [1, 0, 0, 1, 0, 0], $ctm), $out, $prof + 1);
                    }
                    break;
                case 'BI':   // image dans le flux : sautée
                    $f = preg_match('/\sEI\s/', $this->s, $m, PREG_OFFSET_CAPTURE, $this->p) ? $m[0][1] + 4 : strlen($this->s);
                    $this->p = $f;
                    break;
            }
            $args = [];
        }
        [$this->s, $this->p] = $avant;
    }

    private static function fois(array $a, array $b): array
    {
        return [$a[0] * $b[0] + $a[1] * $b[2], $a[0] * $b[1] + $a[1] * $b[3], $a[2] * $b[0] + $a[3] * $b[2], $a[2] * $b[1] + $a[3] * $b[3],
            $a[4] * $b[0] + $a[5] * $b[2] + $b[4], $a[4] * $b[1] + $a[5] * $b[3] + $b[5]];
    }

    /** Morceaux → lignes, dans l'ordre du document ; deux colonnes sur une même hauteur restent séparées par une tabulation. */
    private static function lignes(array $m): array
    {
        $lignes = [];
        $l = null;
        foreach ($m as $e) {
            if ($l !== null && abs($e['y'] - $l['y']) < 0.45 * max($e['h'], $l['h']) && $e['x'] >= $l['x0'] - 1 && $e['x'] - $l['x'] < 40 * $e['h']) {
                $ecart = $e['x'] - $l['x'];
                if ($ecart > 0.12 * $e['h'] && ! preg_match('/\s$/u', $l['t']) && ! preg_match('/^\s/u', $e['t'])) {
                    $l['t'] .= $ecart > 1.1 * $e['h'] ? "\t" : ' ';
                }
                $l['t'] .= $e['t'];
                $l['s'][] = [$ecart, $e['t']];
                $l['x'] = max($l['x'], $e['x'] + $e['l']);

                continue;
            }
            if ($l !== null) {
                $lignes[] = $l;
            }
            $l = ['x0' => $e['x'], 'x' => $e['x'] + $e['l'], 'y' => $e['y'], 'h' => $e['h'], 't' => $e['t'], 's' => [[0.0, $e['t']]]];
        }
        if ($l !== null) {
            $lignes[] = $l;
        }
        foreach ($lignes as $i => $l) {
            $lignes[$i]['t'] = trim((string) preg_replace('/[ \x{00A0}]+/u', ' ', self::espacees($l)));
        }
        return self::ordonner(self::recoller(array_values(array_filter($lignes, fn ($l) => $l['t'] !== ''))));
    }

    /** « P R O F I L » (lettres espacées pour le style) : l'écart le plus courant sépare des lettres, un écart plus grand sépare des mots. */
    private static function espacees(array $l): string
    {
        $s = $l['s'];
        $courts = count(array_filter($s, fn ($e) => mb_strlen($e[1]) <= 2));
        if (count($s) < 4 || $courts < 0.8 * count($s)) {
            return $l['t'];
        }
        $ecarts = array_column(array_slice($s, 1), 0);
        sort($ecarts);
        $courant = $ecarts[intdiv(count($ecarts), 2)];
        if ($courant < 0.06 * $l['h']) {
            return $l['t'];
        }
        $t = '';
        foreach ($s as $i => [$e, $x]) {
            $t .= ($i > 0 && $e > $courant + 0.17 * $l['h'] ? ($e > $courant + 2.5 * $l['h'] ? "\t" : ' ') : '') . $x;
        }

        return $t;
    }

    /** Un bout de ligne peint plus tard (texte transparent, autre couleur) rejoint la ligne qu'il prolonge : « Banque du Sahel » + « · Bamako, Mali ». */
    private static function recoller(array $lignes): array
    {
        foreach ($lignes as $i => $l) {
            foreach ($lignes as $j => $g) {
                if ($j !== $i && isset($lignes[$i], $lignes[$j]) && abs($g['y'] - $l['y']) < 0.3 * max($l['h'], $g['h'])
                    && $l['x0'] >= $lignes[$j]['x'] - 1 && $l['x0'] - $lignes[$j]['x'] < 0.7 * $l['h']) {
                    $lignes[$j]['t'] .= ' ' . $lignes[$i]['t'];
                    $lignes[$j]['x'] = $lignes[$i]['x'];
                    unset($lignes[$i]);
                }
            }
        }

        return array_values($lignes);
    }

    /** @param list<list<array{x0:float,x:float,y:float,h:float,t:string}>> $pages */
    private static function assembler(array $pages): string
    {
        $tete = array_map(fn ($l) => mb_strtolower($l['t']), array_slice($pages[0] ?? [], 0, 6));
        foreach ($pages as $n => $lignes) {   // numéros de page, et nom répété en haut des pages suivantes
            $pages[$n] = array_values(array_filter($lignes, fn ($l, $i) => ! preg_match('/^(?:page\s*)?\d{1,2}\s*(?:\/|sur|of)\s*\d{1,2}$|^page\s*\d{1,2}$/iu', $l['t'])
                && ! ($n > 0 && $i < 3 && in_array(mb_strtolower($l['t']), $tete, true)), ARRAY_FILTER_USE_BOTH));
        }
        $marges = array_count_values(array_map(fn ($l) => (int) round($l['x0'] / 2), array_merge(...($pages ?: [[]]))));
        $out = '';
        $prec = $base = null;
        foreach ($pages as $lignes) {
            $out .= $out === '' ? '' : "\n";
            [$out, $prec, $base] = self::ecrire($lignes, $marges, $out, $prec, $base);
        }

        return $out;
    }

    /** @return array{0:string,1:?array,2:?float} le retrait des listes est suivi d'une page à l'autre */
    private static function ecrire(array $lignes, array $marges, string $out, ?array $prec, ?float $base): array
    {
        foreach ($lignes as $l) {
            // adresse coupée par une colonne étroite : « mariam@example.te » puis « st »
            if ($prec !== null && $l['y'] < $prec['y'] && $prec['y'] - $l['y'] < 1.75 * $l['h'] && abs($l['x0'] - $prec['x0']) < 2
                && preg_match('/^[a-z0-9.\-\/_][\w.\-\/%]*$/', $l['t']) && preg_match('~^(?:\S+@\S+|(?:https?://|www\.)\S+)$~', $prec['t'])) {
                $out .= $l['t'];
                $prec = ['t' => $prec['t'] . $l['t']] + $l;

                continue;
            }
            $t = $l['t'];
            // suite d'une phrase coupée par la largeur de la page ou de la colonne : même ligne de texte
            $suite = $prec !== null && $l['y'] < $prec['y'] && $prec['y'] - $l['y'] < 1.75 * $l['h'] && abs($l['h'] - $prec['h']) < 0.6 && $l['x0'] >= $prec['x0'] - 1
                && $l['x0'] - $prec['x0'] < 2.5 * $l['h'] && preg_match('/^[\p{Ll}(]/u', $t) && ! preg_match('/[.:;!?]$/u', $prec['t'])
                && (mb_strlen($prec['t']) > 45 || preg_match('/(?:^|\s)(?:de|du|des|la|le|les|et|à|au|aux|en|pour|sur|d[\'’]un|d[\'’]une|of|and|the|for|to|in|y|e|el|los|las|para|con|com|do|da)$/iu', $prec['t']));
            if (! $suite) {
                // liste dont les puces sont dessinées : reconnue à son retrait, partagé par plusieurs lignes
                $retrait = $base === null ? 0 : ($l['x0'] - $base) / $l['h'];
                if ($retrait > 0.8 && $retrait < 5 && ($marges[(int) round($l['x0'] / 2)] ?? 0) >= 2 && ($marges[(int) round($base / 2)] ?? 0) >= 3) {
                    $t = preg_match('/^(?:[-–—•▪●◦*✓➢➤»·]|\d+[.)])\s/u', $t) ? $t : '• ' . $t;
                } else {
                    $base = $l['x0'];
                }
            }
            $out .= ($prec === null ? '' : ($suite ? ' ' : "\n")) . $t;
            $prec = $l;
        }

        return [$out, $prec, $base];
    }

    /**
     * Ordre de lecture : une date alignée à droite rejoint le poste écrit à sa gauche, et la colonne qui porte le plus grand titre (le nom)
     * passe avant la colonne latérale.
     */
    private static function ordonner(array $lignes): array
    {
        $date = '/^[(\[]?(?:(?:\p{L}{3,10}\.?|\d{1,2})[\s\/.\-]*)?(?:19|20)\d{2}(?:\s*(?:[-–—]|à|au|to)\s*(?:[\p{L}\'’.]{0,12}[\s\/.\-]*(?:19|20)?\d{0,4}))?[)\]]?$/u';
        foreach ($lignes as $i => $d) {
            if (! preg_match($date, $d['t'])) {
                continue;
            }
            $a = null;
            foreach ($lignes as $j => $l) {
                if ($j !== $i && isset($lignes[$j]) && abs($l['y'] - $d['y']) < 0.6 * max($l['h'], $d['h']) && $l['x'] < $d['x0'] + 1 && ($a === null || $l['x'] > $lignes[$a]['x'])) {
                    $a = $j;
                }
            }
            if ($a !== null) {
                $lignes[$a]['t'] .= "\t" . $d['t'];
                unset($lignes[$i]);
            }
        }
        if (($rangees = self::colonnes(array_values($lignes))) !== null) {
            return $rangees;
        }
        $blocs = [];
        $prec = null;
        foreach ($lignes as $l) {
            if ($prec === null || $l['y'] > $prec['y'] + 3 * $l['h']) {
                $blocs[] = [];
            }
            $blocs[array_key_last($blocs)][] = $l;
            $prec = $l;
        }
        $max = array_map(fn ($b) => max(array_column($b, 'h')), $blocs);
        if (count($blocs) > 1) {
            $g = (int) array_search(max($max), $max, true);
            $autres = $max;
            unset($autres[$g]);
            if ($g > 0 && $max[$g] > 1.25 * max($autres)) {
                $tete = $blocs[$g];
                unset($blocs[$g]);
                array_unshift($blocs, $tete);
            }
        }

        return array_merge(...array_values($blocs ?: [[]]));
    }

    /**
     * Le document peint ses textes dans le désordre (titres d'abord, contenu ensuite) : l'ordre est refait d'après les positions,
     * colonne par colonne. null quand l'ordre du document est déjà bon (cas le plus courant : rien n'est touché).
     */
    private static function colonnes(array $lignes): ?array
    {
        if (count($lignes) < 8) {
            return null;
        }
        $bas = fn (array $a, array $b): int => abs($a['y'] - $b['y']) < 0.4 * min($a['h'], $b['h']) ? $a['x0'] <=> $b['x0'] : $b['y'] <=> $a['y'];
        $desordre = function (array $c): int {
            $n = 0;
            for ($i = 1; $i < count($c); $i++) {
                $n += $c[$i]['y'] > $c[$i - 1]['y'] + 0.6 * $c[$i]['h'] ? 1 : 0;
            }

            return $n;
        };
        // gouttière : bord gauche d'au moins 4 lignes, qu'aucune ligne ne traverse à la hauteur des deux colonnes
        $mieux = null;
        $tableau = false;
        foreach (array_unique(array_map(fn ($l) => round($l['x0']), $lignes)) as $g) {
            $gauche = array_filter($lignes, fn ($l) => $l['x'] <= $g + 1 && $l['x0'] < $g - 5);
            $droite = array_filter($lignes, fn ($l) => $l['x0'] >= $g - 1);
            if (count($gauche) < 4 || count($droite) < 4) {
                continue;
            }
            $haut = min(max(array_column($gauche, 'y')), max(array_column($droite, 'y')));
            $fond = max(min(array_column($gauche, 'y')), min(array_column($droite, 'y')));
            $coupe = array_filter($lignes, fn ($l) => $l['x'] > $g + 1 && $l['x0'] < $g - 1);
            if ($haut - $fond < 80 || array_filter($coupe, fn ($l) => $l['y'] < $haut - 2 && $l['y'] > $fond + 2) !== []) {
                continue;
            }
            // un tableau « date | poste » n'est pas deux colonnes : ses lignes vont par paires
            $seules = array_filter($gauche, fn ($l) => preg_match('/^(?:\p{L}{3,10}\.?\s+|\d{1,2}\/)?(?:19|20)\d{2}\b[^|]{0,22}$/u', $l['t']) === 1);
            $enFace = array_filter($seules, fn ($d) => array_filter($droite, fn ($l) => abs($l['y'] - $d['y']) < 0.8 * $l['h']) !== []);
            if (count($enFace) >= 2 && count($enFace) >= 0.6 * count($seules)) {
                $tableau = true;

                continue;
            }
            $vide = $g - max(array_column($gauche, 'x'));
            if ($mieux === null || $vide > $mieux[0]) {
                $mieux = [$vide, $coupe, $gauche, $droite, $haut];
            }
        }
        if ($mieux === null) {
            if ($tableau || $desordre($lignes) < 1) {
                return null;
            }
            usort($lignes, $bas);
            $paires = 0;   // colonnes non reconnues : trop de lignes côte à côte, les mêler serait pire que l'ordre d'origine
            for ($i = 1; $i < count($lignes); $i++) {
                $paires += abs($lignes[$i]['y'] - $lignes[$i - 1]['y']) < 0.4 * $lignes[$i]['h'] ? 1 : 0;
            }
            if ($paires > 0.25 * count($lignes)) {
                return null;
            }

            return $lignes;
        }
        [, $coupe, $gauche, $droite, $haut] = $mieux;
        if ($desordre(array_values($gauche)) + $desordre(array_values($droite)) + $desordre(array_values($coupe)) < 1) {
            return null;
        }
        $tete = array_filter($coupe, fn ($l) => $l['y'] >= $haut - 2);
        if ($tete !== []) {   // en-tête sur toute la largeur : tout ce qui est à sa hauteur ou plus haut en fait partie
            $limite = min(array_column($tete, 'y')) - 2;
            $tete = array_filter($lignes, fn ($l) => $l['y'] >= $limite);
            [$gauche, $droite] = array_map(fn ($c) => array_filter($c, fn ($l) => $l['y'] < $limite), [$gauche, $droite]);
            if ($gauche === [] || $droite === []) {
                return null;
            }
        }
        $pied = array_filter($coupe, fn ($l) => $l['y'] < $haut - 2);
        usort($tete, $bas);
        usort($pied, $bas);
        usort($gauche, $bas);
        usort($droite, $bas);
        $grand = fn (array $c): float => max(array_column($c, 'h'));

        return $grand($droite) > 1.25 * $grand($gauche) ? array_merge($tete, $droite, $gauche, $pied) : array_merge($tete, $gauche, $droite, $pied);
    }

    /* ───────── polices ───────── */

    private function police(mixed $ref): array
    {
        $cle = is_array($ref) && ($ref[0] ?? null) === 'R' ? $ref[1] : md5(serialize($ref));
        if (isset($this->polices[$cle])) {
            return $this->polices[$cle];
        }
        $d = $this->v($ref);
        $d = is_array($d) ? $d : [];
        $o = ['absente' => $d === [], 'deux' => ($d['/Subtype'] ?? '') === '/Type0', 'table' => [], 'large' => [], 'defaut' => 500.0];
        $u = $d['/ToUnicode'] ?? null;
        if (is_array($u) && ($u[0] ?? null) === 'R') {
            $o['table'] = self::cmap($this->flux($u[1]));
        }
        if ($o['deux']) {
            $desc = $this->v(((array) $this->v($d['/DescendantFonts'] ?? []))[0] ?? null);
            $desc = is_array($desc) ? $desc : [];
            $o['defaut'] = (float) ($this->v($desc['/DW'] ?? 1000.0) ?: 1000.0);
            $w = array_values((array) $this->v($desc['/W'] ?? []));
            for ($i = 0; $i < count($w); $i++) {
                $a = $this->v($w[$i]);
                $b = $this->v($w[$i + 1] ?? null);
                if (is_array($b)) {
                    foreach (array_values($b) as $j => $l) {
                        $o['large'][(int) $a + $j] = (float) $this->v($l);
                    }
                    $i++;
                } else {
                    for ($j = (int) $a; $j <= min((int) $b, (int) $a + 5000); $j++) {
                        $o['large'][$j] = (float) $this->v($w[$i + 2] ?? 0);
                    }
                    $i += 2;
                }
            }
        } else {
            $prem = (int) $this->v($d['/FirstChar'] ?? 0);
            foreach (array_values((array) $this->v($d['/Widths'] ?? [])) as $j => $l) {
                $o['large'][$prem + $j] = (float) $this->v($l);
            }
            $enc = $this->v($d['/Encoding'] ?? null);
            $base = is_array($enc) ? ($enc['/BaseEncoding'] ?? '') : $enc;
            $o['jeu'] = $base === '/MacRomanEncoding' ? 'MACINTOSH' : 'Windows-1252';
            $code = 0;
            foreach (is_array($enc) ? (array) $this->v($enc['/Differences'] ?? []) : [] as $e) {
                if (is_float($e)) {
                    $code = (int) $e;
                } elseif (is_string($e)) {
                    $o['table'][$code] ??= self::glyphe(substr($e, 1));
                    $code++;
                }
            }
        }

        return $this->polices[$cle] = $o;
    }

    /** @return array{0:string,1:float,2:int,3:int} texte, largeur (millièmes), nombre de signes, nombre d'espaces */
    private function decoder(string $s, ?array $f): array
    {
        if ($f === null || ! empty($f['absente'])) {
            return ['', 0.0, 0, 0];   // police perdue (fichier coupé) : mieux vaut rien qu'un texte faux
        }
        $out = '';
        $large = 0.0;
        $codes = $f['deux'] ? array_values((array) unpack('n*', strlen($s) % 2 ? $s . "\0" : $s)) : array_values((array) unpack('C*', $s));
        $esp = 0;
        foreach ($s === '' ? [] : $codes as $c) {
            $large += $f['large'][$c] ?? $f['defaut'];
            $esp += ! $f['deux'] && $c === 32 ? 1 : 0;
            if (isset($f['table'][$c])) {
                $out .= $f['table'][$c];
            } elseif ($f['deux'] && $f['table'] === [] && $c >= 3 && $c <= 97) {
                $out .= chr($c + 29);   // police sans table : rang habituel des signes dans une police TrueType
            } elseif (! $f['deux'] && $c >= 32) {
                $out .= $c < 128 ? chr($c) : (string) @iconv($f['jeu'] ?? 'Windows-1252', 'UTF-8//IGNORE', chr($c));
            }
        }

        return [strtr((string) preg_replace('/[\x00-\x08\x0B-\x1F\x{FFFD}\x{E000}-\x{F8FF}]/u', '', $out), ["\t" => ' ', 'ﬁ' => 'fi', 'ﬂ' => 'fl', 'ﬀ' => 'ff', 'ﬃ' => 'ffi', 'ﬄ' => 'ffl', "\u{AD}" => '']),
            $large, $s === '' ? 0 : count($codes), $esp];
    }

    /** Table ToUnicode : code du signe → texte. @return array<int,string> */
    private static function cmap(string $t): array
    {
        $u = fn (string $h): string => (string) @mb_convert_encoding((string) hex2bin(strlen($h) % 2 ? '0' . $h : (strlen($h) === 2 ? '00' . $h : $h)), 'UTF-8', 'UTF-16BE');
        $o = [];
        preg_match_all('/beginbfchar(.*?)endbfchar/s', $t, $b);
        foreach ($b[1] as $x) {
            preg_match_all('/<\s*([0-9a-f]+)\s*>\s*<\s*([0-9a-f\s]+)>/i', $x, $m, PREG_SET_ORDER);
            foreach ($m as $l) {
                $o[(int) hexdec($l[1])] = $u((string) preg_replace('/\s/', '', $l[2]));
            }
        }
        preg_match_all('/beginbfrange(.*?)endbfrange/s', $t, $b);
        foreach ($b[1] as $x) {
            preg_match_all('/<\s*([0-9a-f]+)\s*>\s*<\s*([0-9a-f]+)\s*>\s*(?:<\s*([0-9a-f]+)\s*>|\[([^\]]*)\])/i', $x, $m, PREG_SET_ORDER);
            foreach ($m as $l) {
                $a = (int) hexdec($l[1]);
                $z = min((int) hexdec($l[2]), $a + 65535);
                if (($l[4] ?? '') !== '') {
                    preg_match_all('/<\s*([0-9a-f]+)\s*>/i', $l[4], $v);
                    foreach ($v[1] as $i => $h) {
                        $o[$a + $i] = $u($h);
                    }

                    continue;
                }
                $base = substr($l[3], 0, -4);
                $dern = (int) hexdec(substr($l[3], -4));
                for ($i = $a; $i <= $z; $i++) {
                    $o[$i] = $u($base . sprintf('%04x', ($dern + $i - $a) & 0xFFFF));
                }
            }
        }

        return $o;
    }

    /** Nom d'un signe (« eacute », « uni00E9 ») → texte. */
    private static function glyphe(string $n): string
    {
        if (preg_match('/^(?:uni|u)([0-9A-F]{4,6})/', $n, $m)) {
            return (string) mb_chr((int) hexdec($m[1]));
        }
        if (strlen($n) === 1) {
            return $n;
        }
        static $t = ['space' => ' ', 'hyphen' => '-', 'period' => '.', 'comma' => ',', 'colon' => ':', 'semicolon' => ';', 'slash' => '/', 'at' => '@', 'plus' => '+', 'parenleft' => '(',
            'parenright' => ')', 'quotesingle' => "'", 'quoteright' => '’', 'quoteleft' => '‘', 'quotedblleft' => '“', 'quotedblright' => '”', 'guillemotleft' => '«', 'guillemotright' => '»',
            'endash' => '–', 'emdash' => '—', 'bullet' => '•', 'ampersand' => '&', 'percent' => '%', 'underscore' => '_', 'numbersign' => '#', 'exclam' => '!', 'question' => '?', 'degree' => '°',
            'zero' => '0', 'one' => '1', 'two' => '2', 'three' => '3', 'four' => '4', 'five' => '5', 'six' => '6', 'seven' => '7', 'eight' => '8', 'nine' => '9', 'fi' => 'fi', 'fl' => 'fl',
            'ff' => 'ff', 'ffi' => 'ffi', 'ffl' => 'ffl', 'oe' => 'œ', 'OE' => 'Œ', 'ae' => 'æ', 'AE' => 'Æ', 'germandbls' => 'ß', 'periodcentered' => '·', 'bar' => '|', 'equal' => '=', 'Euro' => '€'];

        return $t[$n] ?? html_entity_decode('&' . $n . ';', ENT_QUOTES | ENT_HTML5, 'UTF-8') === '&' . $n . ';' ? ($t[$n] ?? '') : html_entity_decode('&' . $n . ';', ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /* ───────── images d'un PDF scanné ───────── */

    /** @return list<array{mime:string,data:string}> */
    private function lireImages(int $max): array
    {
        $out = [];
        $dessinees = 0;
        foreach ($this->pages() as $page) {
            $res = (array) $this->v($page['/Resources'] ?? []);
            if (! $this->aDuTexte($res) && ($dessins = $this->dessiner($page, $res)) !== []) {   // lettres transformées en contours (« Microsoft Print to PDF »)
                array_push($out, ...$dessins);
                if (++$dessinees >= $max) {
                    break;
                }

                continue;
            }
            $grande = null;
            $chercher = function (array $res, int $prof) use (&$chercher, &$grande): void {
                foreach ((array) $this->v($res['/XObject'] ?? []) as $r) {
                    $d = is_array($r) && ($r[0] ?? null) === 'R' ? $this->v($r) : null;
                    if (! is_array($d)) {
                        continue;
                    }
                    if (($d['/Subtype'] ?? '') === '/Form' && $prof < 4) {
                        $chercher((array) $this->v($d['/Resources'] ?? []), $prof + 1);
                    }
                    $aire = (float) $this->v($d['/Width'] ?? 0) * (float) $this->v($d['/Height'] ?? 0);
                    if (($d['/Subtype'] ?? '') === '/Image' && $aire >= 250000 && $aire > ($grande[0] ?? 0)) {
                        $grande = [$aire, $r[1], $d];
                    }
                }
            };
            $chercher($res, 0);
            if ($grande !== null && ($im = $this->image($grande[1], $grande[2])) !== null) {
                $out[] = $im;
            }
            if (count($out) >= $max) {
                break;
            }
        }

        return $out;
    }

    /** @return list<array{mime:string,data:string,dessin:true}> */
    private function dessiner(array $page, array $res): array
    {
        $flux = $this->contenu($page);
        if (strlen($flux) < 30000) {   // scan ou page presque vide
            return [];
        }
        $cadre = array_map(fn ($x) => (float) $this->v($x), array_values((array) $this->v($page['/CropBox'] ?? $page['/MediaBox'] ?? [])));
        $forme = function (string $nom, array $r): ?array {
            $x = ((array) $this->v($r['/XObject'] ?? []))[$nom] ?? null;
            $d = $this->v($x);
            if (! is_array($d) || ($d['/Subtype'] ?? '') !== '/Form' || ($x[0] ?? null) !== 'R') {
                return null;
            }
            $m = array_map(fn ($v) => (float) $this->v($v), array_values((array) $this->v($d['/Matrix'] ?? [])));

            return [$this->flux($x[1]), (array) $this->v($d['/Resources'] ?? $r), count($m) === 6 ? $m : [1.0, 0.0, 0.0, 1.0, 0.0, 0.0]];
        };
        $opacite = function (string $nom, array $r): float {
            $g = $this->v(((array) $this->v($r['/ExtGState'] ?? []))[$nom] ?? null);

            return is_array($g) ? (float) $this->v($g['/ca'] ?? 1.0) : 1.0;
        };
        $l = DessinPdf::page($flux, $res, count($cadre) === 4 ? $cadre : [0.0, 0.0, 595.0, 842.0], $forme, $opacite, max($this->fin, microtime(true) + 6));

        return array_map(fn (string $jpg): array => ['mime' => 'image/jpeg', 'data' => $jpg, 'dessin' => true], $l);
    }

    private function image(int $n, array $d): ?array
    {
        $data = $this->flux($n);
        if (str_starts_with($data, "\xFF\xD8")) {
            return ['mime' => 'image/jpeg', 'data' => $data];
        }
        $l = (int) $this->v($d['/Width'] ?? 0);
        $h = (int) $this->v($d['/Height'] ?? 0);
        $bits = (int) $this->v($d['/BitsPerComponent'] ?? 8);
        $cs = $this->v($d['/ColorSpace'] ?? '/DeviceGray');
        $canaux = $cs === '/DeviceRGB' || $cs === '/CalRGB' ? 3 : 1;
        if (is_array($cs) && $this->v($cs[0] ?? '') === '/ICCBased') {
            $canaux = (int) ($this->v($this->v($cs[1] ?? null)['/N'] ?? 1.0));
        } elseif (is_array($cs) && ! in_array($this->v($cs[0] ?? ''), ['/CalGray', '/CalRGB'], true)) {
            return null;
        }
        $rang = (int) ceil($l * $canaux * $bits / 8);
        if (! in_array($canaux, [1, 3], true) || ! in_array($bits, [1, 8], true) || $h < 1 || strlen($data) < $rang * $h || $rang * $h > 60000000) {
            return null;
        }
        $lignes = '';
        for ($y = 0; $y < $h; $y++) {
            $lignes .= "\0" . substr($data, $y * $rang, $rang);
        }
        $bloc = fn (string $t, string $c): string => pack('N', strlen($c)) . $t . $c . pack('N', crc32($t . $c));

        return ['mime' => 'image/png', 'data' => "\x89PNG\r\n\x1a\n" . $bloc('IHDR', pack('NNCCCCC', $l, $h, $bits, $canaux === 3 ? 2 : 0, 0, 0, 0)) . $bloc('IDAT', (string) gzcompress($lignes, 6)) . $bloc('IEND', '')];
    }
}
