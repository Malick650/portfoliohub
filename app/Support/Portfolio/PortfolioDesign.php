<?php

namespace App\Support\Portfolio;

use App\Support\Cv\CvColor;

/**
 * Réglages de design d'un portfolio (colonne portfolios.design_config, D-065).
 *
 * On ne stocke que les ÉCARTS par rapport au modèle ; sans réglage, le HTML du modèle ressort à l'identique.
 * Toute valeur hors liste blanche (config/portfolio_design.php) est ignorée : aucune chaîne de l'utilisateur n'atteint le CSS.
 *
 * Forme : font_title | font_body (clé de police), font_size xs|s|l|xl, line_height (coefficient), gap s|l, width s|l,
 *         colors { accent, paper, ink } en #rrggbb, corners square|round, buttons square|soft|pill, motion soft|none,
 *         effets { partie[:n°] : apparition }, survol { partie[:n°] : effet de carte } (D-135).
 *
 * Application : on retouche le CSS du modèle déjà rendu, donc tous les modèles sont servis par le même code.
 * Un modèle clair reste clair et un modèle sombre reste sombre (la teinte choisie est gardée, la clarté bornée),
 * et le texte est corrigé si son contraste avec le fond passe sous 4,5.
 */
final class PortfolioDesign
{
    /** @return array<string,mixed> */
    public static function sanitize(mixed $raw): array
    {
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }
        if (! is_array($raw)) {
            return [];
        }
        $c = config('portfolio_design');
        $out = [];
        foreach (['font_title', 'font_body'] as $k) {
            if (is_string($raw[$k] ?? null) && isset($c['fonts'][$raw[$k]])) {
                $out[$k] = $raw[$k];
            }
        }
        foreach (['font_size', 'gap', 'width', 'buttons'] as $k) {
            if (is_string($raw[$k] ?? null) && $raw[$k] !== 'm' && isset($c[$k][$raw[$k]])) {
                $out[$k] = $raw[$k];
            }
        }
        foreach (['corners', 'motion'] as $k) {
            if (in_array($raw[$k] ?? null, $c[$k], true)) {
                $out[$k] = $raw[$k];
            }
        }
        foreach (['effets' => 'entrees', 'survol' => 'survols'] as $k => $choix) {
            foreach (is_array($raw[$k] ?? null) ? array_slice($raw[$k], 0, 80, true) : [] as $partie => $v) {
                [$nom, $n] = explode(':', (string) $partie, 2) + [1 => null];
                $carte = $n === null || (ctype_digit($n) && (int) $n >= 1 && (int) $n <= $c['effets']['cartes'] && ! in_array($nom, ['tout', 'titres'], true));
                if (is_string($v) && isset($c['effets'][$choix][$v], $c['effets']['parties'][$nom]) && $carte && ($k === 'effets' || $nom !== 'titres')) {
                    $out[$k][$n === null ? $nom : $nom . ':' . (int) $n] = $v;
                }
            }
        }
        if (is_numeric($raw['line_height'] ?? null)) {
            $b = $c['line_height'];
            $v = round(round(max($b['min'], min($b['max'], (float) $raw['line_height'])) / $b['step']) * $b['step'], 2);
            if (abs($v - 1.0) > 0.001) {
                $out['line_height'] = $v;
            }
        }
        foreach (['accent', 'paper', 'ink'] as $k) {
            $v = is_array($raw['colors'] ?? null) ? CvColor::normalize($raw['colors'][$k] ?? null) : null;
            if ($v !== null) {
                $out['colors'][$k] = $v;
            }
        }

        return $out;
    }

    /** JSON à stocker, ou null quand rien n'est personnalisé. */
    public static function encode(mixed $raw): ?string
    {
        $clean = self::sanitize($raw);

        return $clean === [] ? null : (string) json_encode($clean);
    }

    /** Applique les réglages au HTML rendu par le modèle $tpl (nom du fichier de vue). */
    public static function apply(string $html, mixed $config, string $tpl): string
    {
        $c = config('portfolio_design');
        $t = $c['templates'][$tpl] ?? null;
        $config = self::sanitize($config);
        if ($config === [] || ! $t || stripos($html, '</head>') === false) {
            return $html;
        }
        $css = '';

        // ── couleurs ──
        $colors = $config['colors'] ?? [];
        if ($colors) {
            $root = self::rootVars($html);
            if (isset($colors['accent'])) {
                // Couleur presque invisible sur le fond : même teinte, juste assez foncée (ou claire) pour rester lisible (D-093).
                $fond = $colors['paper'] ?? self::varHex($root, $t['paper'][0]) ?? '#ffffff';
                [$ah, $as, $al] = self::hsl($colors['accent']);
                $sombre = self::isDark(self::varHex($root, $t['paper'][0]) ?? $fond);
                if (CvColor::contrast($colors['accent'], $fond) < 2.2) {
                    for ($i = 0; $i < 40 && CvColor::contrast($colors['accent'], $fond) < 3; $i++) {
                        $al = $sombre ? min(1, $al + 0.02) : max(0, $al - 0.02);
                        $colors['accent'] = self::fromHsl($ah, $as, $al);
                    }
                }
                $html = self::recolor($html, $t['accent'], $colors['accent']);
            }
            $html = self::encreSurAccent($html, $colors['accent'] ?? $t['accent'][0], $t['ink'], self::varHex($root, $t['ink'][0]) ?? '#111111');
            if (isset($colors['paper']) || isset($colors['ink'])) {
                $css .= self::paperInk($t, $root, $colors);
            }
        }

        // ── tailles, interligne, espacements, coins : retouche des feuilles de style du modèle ──
        $k = $c['font_size'][$config['font_size'] ?? 'm'];
        $lh = $config['line_height'] ?? 1.0;
        $gap = $c['gap'][$config['gap'] ?? 'm'];
        $corners = $config['corners'] ?? null;
        if ($k !== 1.0 || $lh !== 1.0 || $gap !== 1.0 || $corners) {
            $html = self::eachBlock($html, 'style', function (string $s) use ($k, $lh, $gap, $corners, $t) {
                if ($gap !== 1.0) {
                    $s = self::scaleSections($s, $t['sections'], $gap);
                }

                return self::declarations($s, $k, $lh, $corners);
            });
        }

        // ── polices ──
        $links = [];
        foreach (['font_title' => 'title', 'font_body' => 'body'] as $key => $role) {
            if (! isset($config[$key])) {
                continue;
            }
            $f = $c['fonts'][$config[$key]];
            $links[] = $f['google'];
            $css .= $t[$role] !== null
                ? ':root:root{' . $t[$role] . ':' . $f['stack'] . '}'
                : 'body :is(h1,h2,h3,h4,[class*="title"]){font-family:' . $f['stack'] . '}';
        }

        // ── largeur, boutons, animations ──
        $sel = fn (array $list) => implode(',', array_map(fn ($s) => 'body ' . $s, $list));
        if (isset($config['width'])) {
            $css .= $sel($t['inner']) . '{max-width:' . (int) round($t['width'] * $c['width'][$config['width']]) . 'px!important;margin-left:auto!important;margin-right:auto!important}';
        }
        if (isset($config['buttons'])) {
            $css .= $sel($t['buttons']) . '{border-radius:' . $c['buttons'][$config['buttons']] . '!important}';
        }
        if (isset($config['motion'])) {
            $html = preg_replace('/<html\b/i', '<html data-pf-motion="' . $config['motion'] . '"', $html, 1) ?? $html;
            $css .= $config['motion'] === 'none'
                ? '*,*::before,*::after{animation-duration:.001s!important;animation-delay:0s!important;animation-iteration-count:1!important;transition-duration:.001s!important;transition-delay:0s!important}'
                  . 'body [class*="reveal"],body .tl-item{opacity:1!important;transform:none!important;clip-path:none!important;filter:none!important}html{scroll-behavior:auto!important}'
                : '*,*::before,*::after{animation-iteration-count:1!important}body [class*="reveal"]{transform:none!important;clip-path:none!important}';
        }

        $fx = array_intersect_key($config, ['effets' => 1, 'survol' => 1]);
        $effets = '';
        if ($fx && ($config['motion'] ?? '') !== 'none') {
            $html = preg_replace('/<html\b/i', '<html data-pf-effets="' . htmlspecialchars((string) json_encode($fx), ENT_QUOTES) . '"', $html, 1) ?? $html;
            $css .= ':root{--pfx-c:' . ($colors['accent'] ?? $t['accent'][0]) . '}';
            $v = fn (string $f) => '/' . $f . '?v=' . @filemtime(public_path($f));
            $effets = '<link rel="stylesheet" href="' . $v('css/portfolio-effets.css') . '"><script src="' . $v('js/portfolio-effets.js') . '" defer></script>';
        }

        $links = array_unique(array_filter($links));
        $add = ($links ? '<link rel="stylesheet" href="/css/polices.css?v=1">' : '')
            . ($css !== '' ? '<style id="pf-design">' . $css . '</style>' : '') . $effets;
        $head = (int) stripos($html, '</head>');

        return substr($html, 0, $head) . $add . substr($html, $head);
    }

    /** Ce dont la barre de l'éditeur a besoin (public/js/portfolio-editor-design.js). */
    public static function editorConfig(): array
    {
        $c = config('portfolio_design');
        $tpl = [];
        foreach ($c['templates'] as $slug => $t) {
            $root = self::rootVars((string) @file_get_contents(resource_path("views/portfolio/templates/$slug.php")));
            $paper = self::varHex($root, $t['paper'][0]) ?? '#ffffff';
            $tpl[$slug] = ['accent' => $t['accent'][0], 'paper' => $paper, 'ink' => self::varHex($root, $t['ink'][0]) ?? '#111111', 'dark' => self::isDark($paper)];
        }

        return [
            'fonts' => array_map(fn ($k, $f) => ['key' => $k] + $f, array_keys($c['fonts']), $c['fonts']),
            'fontSizes' => array_keys($c['font_size']), 'lineHeight' => $c['line_height'],
            'gap' => array_keys($c['gap']), 'width' => array_keys($c['width']),
            'palettes' => $c['palettes'], 'templates' => $tpl, 'effets' => $c['effets'],
        ];
    }

    // ───────────── couleurs ─────────────

    private static function isDark(string $paper): bool
    {
        return CvColor::luminance($paper) < 0.2;
    }

    /** Variables déclarées dans les blocs :root du modèle. */
    private static function rootVars(string $html): array
    {
        $vars = [];
        preg_match_all('/:root\s*\{([^}]*)\}/', $html, $m);
        foreach ($m[1] as $body) {
            preg_match_all('/(--[\w-]+)\s*:\s*([^;]+);/', $body, $v, PREG_SET_ORDER);
            foreach ($v as $x) {
                $vars[$x[1]] = trim($x[2]);
            }
        }

        return $vars;
    }

    private static function varHex(array $root, string $name): ?string
    {
        $v = $root[$name] ?? '';
        if (preg_match('/^var\((--[\w-]+)\)$/', $v, $m)) {
            $v = $root[$m[1]] ?? '';
        }

        return CvColor::normalize($v);
    }

    /**
     * Texte posé sur la couleur principale (boutons, étiquettes) : il garde sa couleur d'origine tant qu'elle se lit, sinon il devient blanc ou foncé.
     * La couleur choisie, elle, ne change pas ; la couleur de texte choisie pour la page ne s'applique pas sur un bouton (D-093).
     */
    private static function encreSurAccent(string $html, string $accent, array $encres, string $encre0): string
    {
        $lisible = function (string $c) use ($accent) {
            if (CvColor::contrast($c, $accent) >= 2.6) {
                return $c;
            }

            return CvColor::contrast('#17130a', $accent) > CvColor::contrast('#ffffff', $accent) ? '#17130a' : '#ffffff';
        };
        $vars = implode('|', array_map(fn ($v) => preg_quote($v, '/'), $encres));

        return self::eachBlock($html, 'style', function (string $css) use ($accent, $encre0, $lisible, $vars) {
            preg_match_all('/(--[\w-]+)\s*:\s*' . preg_quote($accent, '/') . '\s*[;}]/i', $css, $m);
            $noms = array_map(fn ($v) => preg_quote('var(' . $v . ')', '/'), array_unique($m[1]));
            $fond = '/background(?:-color)?\s*:\s*(?:linear-gradient\([^,]*,\s*)?(?:' . implode('|', [...$noms, preg_quote($accent, '/')]) . ')/i';

            return preg_replace_callback('/\{[^{}]*\}/', fn ($r) => preg_match($fond, $r[0])
                ? (preg_replace_callback('/(?<![\w-])color\s*:\s*(?:#fff(?:fff)?\b|white\b|(var\((?:' . $vars . ')\)))/i',
                    fn ($x) => 'color:' . $lisible(isset($x[1]) ? $encre0 : '#ffffff'), $r[0]) ?? $r[0]) : $r[0], $css) ?? $css;
        });
    }

    private static function recolor(string $html, array $family, string $accent): string
    {
        [$h, $s, $l] = self::hsl($accent);
        $l0 = self::hsl($family[0])[2];
        $from = $to = $rgb = [];
        foreach ($family as $i => $old) {
            $new = $i === 0 ? $accent : self::fromHsl($h, $s, max(0.06, min(0.95, $l + self::hsl($old)[2] - $l0)));
            $from[] = $old;
            $to[] = $new;
            $rgb['/\b' . implode('\s*,\s*', CvColor::rgb($old)) . '\b/'] = implode(',', CvColor::rgb($new));
        }
        $swap = fn (string $x) => preg_replace(array_keys($rgb), array_values($rgb), str_ireplace($from, $to, $x)) ?? $x;
        $html = self::eachBlock(self::eachBlock($html, 'style', $swap), 'script', $swap);

        return preg_replace_callback('/\b(style|fill|stroke|stop-color)="[^"]*"/i', fn ($m) => $swap($m[0]), $html) ?? $html;
    }

    /** Fonds et textes : mêmes écarts de clarté qu'à l'origine, clair reste clair, sombre reste sombre, texte toujours lisible. */
    private static function paperInk(array $t, array $root, array $colors): string
    {
        $paper0 = self::varHex($root, $t['paper'][0]) ?? '#ffffff';
        $ink0 = self::varHex($root, $t['ink'][0]) ?? '#111111';
        $dark = self::isDark($paper0);
        [$h, $s, $l] = self::hsl($colors['paper'] ?? $paper0);
        $l = $dark ? min($l, 0.16) : max($l, 0.88);
        $paper = self::fromHsl($h, $s, $l);
        $ink = $colors['ink'] ?? $ink0;
        [$ih, $is, $il] = self::hsl($ink);
        for ($i = 0; $i < 40 && CvColor::contrast($ink, $paper) < 4.5; $i++) {
            $il = $dark ? min(1, $il + 0.03) : max(0, $il - 0.03);
            $ink = self::fromHsl($ih, $is, $il);
        }
        $lp = self::hsl($paper0)[2];
        $li = self::hsl($ink0)[2];
        $css = '';
        foreach ($t['paper'] as $i => $name) {
            $old = self::varHex($root, $name) ?? $paper0;
            $css .= $name . ':' . ($i === 0 ? $paper : self::fromHsl($h, $s, max(0, min(1, $l + self::hsl($old)[2] - $lp)))) . ';';
        }
        foreach ($t['ink'] as $i => $name) {
            $old = self::varHex($root, $name) ?? $ink0;
            $mix = max(0, min(0.62, ($li - self::hsl($old)[2]) / (($li - $lp) ?: 1)));
            while ($i > 0 && $mix > 0 && CvColor::contrast(self::blend($ink, $paper, $mix), $paper) < 4.5) {
                $mix = max(0, $mix - 0.05);          // textes secondaires : plus discrets, mais toujours lisibles
            }
            $css .= $name . ':' . ($i === 0 ? $ink : self::blend($ink, $paper, $mix)) . ';';
        }

        return ':root:root{' . $css . '}' . ($t['page'] ?? 'body') . '{background-color:' . $paper . '}';
    }

    private static function blend(string $a, string $b, float $k): string
    {
        [$x, $y] = [CvColor::rgb($a), CvColor::rgb($b)];

        return vsprintf('#%02x%02x%02x', array_map(fn ($i) => (int) round($x[$i] + ($y[$i] - $x[$i]) * $k), [0, 1, 2]));
    }

    /** @return array{0:float,1:float,2:float} teinte, saturation, clarté (0 à 1) */
    private static function hsl(string $hex): array
    {
        [$r, $g, $b] = array_map(fn ($v) => $v / 255, CvColor::rgb($hex));
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;
        $d = $max - $min;
        if ($d <= 0.0) {
            return [0.0, 0.0, $l];
        }
        $h = $max === $r ? fmod(($g - $b) / $d + 6, 6) : ($max === $g ? ($b - $r) / $d + 2 : ($r - $g) / $d + 4);

        return [$h / 6, $d / (1 - abs(2 * $l - 1)), $l];
    }

    private static function fromHsl(float $h, float $s, float $l): string
    {
        $f = function (int $n) use ($h, $s, $l) {
            $k = fmod($n + $h * 12, 12);

            return (int) round(255 * max(0, min(1, $l - $s * min($l, 1 - $l) * max(-1, min($k - 3, 9 - $k, 1)))));
        };

        return sprintf('#%02x%02x%02x', $f(0), $f(8), $f(4));
    }

    // ───────────── feuilles de style ─────────────

    /** Applique $fn au contenu de chaque <$tag>…</$tag> (découpage par position : pas de limite de regex sur les gros blocs). */
    private static function eachBlock(string $html, string $tag, callable $fn): string
    {
        $out = '';
        $pos = 0;
        while (($a = stripos($html, "<$tag", $pos)) !== false
            && ($b = strpos($html, '>', $a)) !== false
            && ($e = stripos($html, "</$tag", $b)) !== false) {
            $out .= substr($html, $pos, $b + 1 - $pos) . $fn(substr($html, $b + 1, $e - $b - 1));
            $pos = $e;
        }

        return $out . substr($html, $pos);
    }

    /** Tailles de texte, interlignes des textes courants (≥ 1.3) et coins, sur toutes les déclarations d'une feuille. */
    private static function declarations(string $css, float $k, float $lh, ?string $corners): string
    {
        if ($k !== 1.0) {
            $css = preg_replace_callback('/(?<![\w-])font-size\s*:\s*([^;}!]+)/i', function ($m) use ($k) {
                $v = trim($m[1]);
                // em et % suivent déjà le parent : les multiplier compterait deux fois

                return preg_match('/px|rem|vw/', $v) && ! preg_match('/[\d.]em\b|var\(/', $v) ? "font-size:calc(($v) * $k)" : $m[0];
            }, $css) ?? $css;
            // le texte sans taille propre hérite de body
            $css = preg_replace('/(^|\})(\s*body\s*\{)(?![^}]*font-size)/i', '$1$2font-size:' . round(16 * $k, 2) . 'px;', $css) ?? $css;
        }
        if ($lh !== 1.0) {
            $css = preg_replace_callback('/(?<![\w-])line-height\s*:\s*(\d*\.?\d+)(?=\s*[;}!])/i',
                fn ($m) => (float) $m[1] >= 1.3 ? 'line-height:' . round((float) $m[1] * $lh, 3) : $m[0], $css) ?? $css;
        }
        if ($corners) {
            $px = fn (string $v) => preg_replace_callback('/(\d*\.?\d+)px/',
                fn ($m) => (float) $m[1] >= 48 ? $m[0] : ($corners === 'square' ? '0px' : round((float) $m[1] * 1.8, 1) . 'px'), $v) ?? $v;
            $css = preg_replace_callback('/((?<![\w-])border(?:-(?:top|bottom)-(?:left|right))?-radius\s*:|--(?:mk-)?r(?:\d|-sm|-lg|btn)?\s*:)([^;}]+)/i',
                fn ($m) => $m[1] . $px($m[2]), $css) ?? $css;
        }

        return $css;
    }

    /** Multiplie la marge intérieure haute et basse des sections (toutes tailles d'écran). */
    private static function scaleSections(string $css, array $selectors, float $k): string
    {
        return preg_replace_callback('/([^{}]*)\{([^{}]*)\}/', function ($m) use ($selectors, $k) {
            $names = array_map('trim', explode(',', preg_replace('~/\*.*?\*/~s', '', $m[1]) ?? $m[1]));
            if (! array_intersect($names, $selectors)) {
                return $m[0];
            }
            $body = preg_replace_callback('/(?<![\w-])(padding|padding-top|padding-bottom)\s*:\s*([^;!]+)/i', function ($p) use ($k) {
                preg_match_all('/[a-z-]*\((?:[^()]|\([^()]*\))*\)|[^\s()]+/i', trim($p[2]), $parts);
                foreach ($parts[0] as $i => $x) {
                    if (($i === 0 || $i === 2) && $x !== '0') {
                        $parts[0][$i] = "calc($x * $k)";
                    }
                }

                return $p[1] . ':' . implode(' ', $parts[0]);
            }, $m[2]) ?? $m[2];

            return $m[1] . '{' . $body . '}';
        }, $css) ?? $css;
    }
}
