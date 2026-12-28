<?php

declare(strict_types=1);

namespace App\Support\Ui;

/**
 * Pages plus légères (D-122) : les gros scripts et styles écrits dans une vue, identiques pour tout le monde, partent dans un fichier que le navigateur garde.
 *
 * Sécurité : un fichier n'est JAMAIS fabriqué à partir d'une page affichée, seulement à partir du code source des vues. Une page n'est allégée que si son
 * bloc est, au caractère près, celui du code source. Aucune donnée d'utilisateur ne peut donc arriver dans un fichier public.
 * Valeur propre à la page au milieu d'un gros script : ph_val(…) dans la vue ; elle reste dans la page (tableau PHV_…), le reste part dans le fichier.
 * Rien à lancer à la mise en ligne : l'index se refait seul après une réponse. Fichier absent ou vue changée : le bloc reste dans la page, comme avant.
 */
final class BlocsFixes
{
    private const MIN = 2000;

    private const M = '/*§*/';

    /** @var array{sig:string,vu:int,blocs:array<string,string>}|null */
    private static ?array $index = null;

    /** Valeur JavaScript (déjà encodée) propre à la page, au milieu d'un script fixe. */
    public static function valeur(string|int|float $js): string
    {
        return self::M . $js . self::M;
    }

    public static function appliquer(string $html): string
    {
        $i = self::index();
        if ($i['blocs'] === []) {
            return $html;
        }

        return (string) (preg_replace_callback('#<(script|style)>(.*?)</\1>#s', function (array $m) use ($i): string {
            if (strlen($m[2]) < self::MIN) {
                return $m[0];
            }
            $vals = [];
            $fixe = $m[2];
            if ($m[1] === 'script' && str_contains($fixe, self::M)) {
                $p = explode(self::M, $fixe);
                if (count($p) % 2 === 0) {
                    return $m[0];
                }
                $fixe = '';
                foreach ($p as $n => $x) {
                    if ($n % 2) {
                        $fixe .= 'PHV[' . count($vals) . ']';
                        $vals[] = $x;
                    } else {
                        $fixe .= $x;
                    }
                }
            }
            $f = $i['blocs'][sha1($fixe)] ?? null;
            if ($f === null || ! is_file(self::dossier() . '/' . strtok($f, '?'))) {
                return $m[0];
            }
            $b = defined('BASE_PATH') ? BASE_PATH : '';

            return $m[1] === 'style'
                ? '<link rel="stylesheet" href="' . $b . '/blocs/' . $f . '">'
                : ($vals ? '<script>var PHV_' . substr($f, 0, 12) . '=[' . implode(',', $vals) . ']</script>' : '') . '<script src="' . $b . '/blocs/' . $f . '"></script>';
        }, $html) ?? $html);
    }

    /** @return array{sig:string,vu:int,blocs:array<string,string>} */
    private static function index(): array
    {
        if (self::$index === null) {
            $x = is_file($f = self::fichier()) ? @include $f : null;
            self::$index = is_array($x) && isset($x['sig'], $x['vu'], $x['blocs']) ? $x : ['sig' => '', 'vu' => 0, 'blocs' => []];
            if (time() - self::$index['vu'] >= 60) {
                app()->terminating(static fn () => rescue(static fn () => self::refaire(), null, false));   // après la réponse : la page n'attend pas
            }
        }

        return self::$index;
    }

    /** Relit les vues si elles ont changé. Rend le nombre de blocs. */
    public static function refaire(): int
    {
        $vues = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS)) as $f) {
            if (str_ends_with($f->getPathname(), '.php') && ! str_contains(str_replace('\\', '/', $f->getPathname()), 'views/portfolio/')) {   // sites publics : une seule visite le plus souvent
                $vues[] = $f->getPathname();
            }
        }
        $vues = array_merge($vues, glob(app_path('Legacy/*.php')) ?: []);
        sort($vues);
        $sig = sha1(implode('|', array_map(static fn ($f) => $f . filemtime($f) . filesize($f), $vues)) . filemtime(__FILE__) . filemtime(app_path('Support/Legacy/ph_live.js')));
        $ancien = self::index();
        $dir = self::dossier();
        $blocs = $ancien['blocs'];
        if ($sig !== $ancien['sig'] || ($blocs && ! is_file($dir . '/' . strtok((string) reset($blocs), '?')))) {
            if (! is_dir($dir) && ! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
                return 0;
            }
            $blocs = [];
            $sources = array_map(static fn ($v) => (string) file_get_contents($v), $vues);
            $sources[] = '<script>' . file_get_contents(app_path('Support/Legacy/ph_live.js')) . '</script>';
            foreach ($sources as $src) {
                foreach (self::extraire($src) as [$type, $txt]) {
                    $h = sha1($txt);
                    $nom = $h . ($type === 'style' ? '.css' : '.js');
                    $contenu = $type === 'script' ? str_replace('PHV[', 'PHV_' . substr($h, 0, 12) . '[', $txt) : $txt;
                    if (is_file("$dir/$nom") || self::ecrire("$dir/$nom", $contenu)) {
                        $blocs[$h] = $nom . '?v=1000000000';   // le nom est l'empreinte du contenu : le navigateur peut le garder un an
                    }
                }
            }
            foreach (glob($dir . '/*.{js,css}', GLOB_BRACE) ?: [] as $f) {   // anciens fichiers, gardés 30 jours pour les pages encore ouvertes
                if (! isset($blocs[pathinfo($f, PATHINFO_FILENAME)]) && filemtime($f) < time() - 30 * 86400) {
                    @unlink($f);
                }
            }
        }
        self::$index = ['sig' => $sig, 'vu' => time(), 'blocs' => $blocs];
        self::ecrire(self::fichier(), '<?php return ' . var_export(self::$index, true) . ';');
        function_exists('opcache_invalidate') && @opcache_invalidate(self::fichier(), true);

        return count($blocs);
    }

    /** Blocs entièrement fixes d'une vue. Un morceau de PHP inconnu dans le bloc : il est laissé dans la page. @return list<array{0:string,1:string}> */
    public static function extraire(string $src): array
    {
        $l = [];
        preg_match_all('#<(script|style)>(.*?)</\1>#s', $src, $m, PREG_SET_ORDER);
        foreach ($m as [, $type, $t]) {
            if (strlen($t) < self::MIN || str_contains($t, 'currentScript') || str_contains($t, 'PHV[')) {
                continue;
            }
            $t = preg_replace_callback('#<\?=\s*(?:(BASE_PATH)|ico\(\'([a-z0-9-]+)\'\))\s*;?\s*\?>(\n?)#', static fn ($x) => ! empty($x[1]) ? (defined('BASE_PATH') ? BASE_PATH : '') : (function_exists('ico') ? ico($x[2]) : $x[0]), $t);
            if ($type === 'script') {
                $n = 0;
                $t = preg_replace_callback('#<\?=\s*ph_val\((?:(?!\?>).)*\)\s*;?\s*\?>\n?#s', static function () use (&$n) {
                    return 'PHV[' . $n++ . ']';
                }, (string) $t);
            }
            if (str_contains((string) $t, '<?') || str_contains((string) $t, '{{') || preg_match('/url\(\s*["\']?(?!["\']?(?:\/|data:|https?:))/', $type === 'style' ? (string) $t : '')) {
                continue;
            }
            $l[] = [$type, (string) $t];
        }

        return $l;
    }

    private static function ecrire(string $f, string $c): bool
    {
        $t = $f . '.' . getmypid() . '.tmp';

        return @file_put_contents($t, $c) === strlen($c) && @rename($t, $f);
    }

    private static function fichier(): string
    {
        return self::essai() !== '' ? self::essai() . '/index.php' : storage_path('framework/cache/blocs-fixes.php');
    }

    private static function dossier(): string
    {
        return self::essai() !== '' ? self::essai() : public_path('blocs');
    }

    /** Dossier des tests, jamais celui du site. */
    private static function essai(): string
    {
        return (string) config('portfoliohub.blocs_dossier', '');
    }

    public static function oublier(): void
    {
        self::$index = null;
    }
}
