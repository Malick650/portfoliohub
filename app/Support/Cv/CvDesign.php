<?php

namespace App\Support\Cv;

/**
 * Réglages de design d'un CV (colonne cv.design_config) — le « contrat » entre l'éditeur, la base et les modèles.
 *
 * ┌ Principe ──────────────────────────────────────────────────────────────────────────────────────────────┐
 * │ On ne stocke que les ÉCARTS par rapport au modèle. Un CV sans personnalisation a design_config = NULL  │
 * │ et s'affiche exactement comme avant. Les modèles consomment les réglages via des variables CSS         │
 * │ « --cv-* » (jetons de design) dont ils portent eux-mêmes la valeur de repli (voir tools/cv-studio).     │
 * └────────────────────────────────────────────────────────────────────────────────────────────────────────┘
 *
 * Forme stockée (toutes les clés sont facultatives) :
 *   font          clé de police (config cv_studio.fonts)            font_size   xs|s|l|xl   (m = d'origine)
 *   line_height   coefficient continu (bornes config)               gap_paragraph | gap_section | margins   s|l
 *   colors        { accent, ink, paper } en #rrggbb                 background  id de motif (config)
 *   columns       'swap' (colonnes inversées)                       lang        code de langue
 *   date_format   'short' | 'numeric'                               page        'Letter' (A4 = d'origine)
 *   size_name | size_title | size_contact   coefficients de l'en-tête (nom et prénom, titre du poste, coordonnées), bornes config
 *   bold_name | bold_title | bold_contact | italic_name | italic_title | italic_contact   true : gras / italique imposés (D-055)
 *
 * Toute valeur hors liste blanche est ignorée : aucune chaîne utilisateur n'atteint jamais le CSS.
 */
final class CvDesign
{
    /** Pas de dérivation des teintes (en %) — doivent rester synchronisés avec tools/cv-studio/token-maps.json. */
    public const ACCENT_LIGHT = [10, 25, 50, 75, 88, 94];
    public const ACCENT_DARK = [10, 20, 32, 45];
    public const INK_LIGHT = [35, 55];
    public const PAPER_DARK = [4, 8];

    public const DATE_FORMATS = ['short', 'numeric'];

    /** Réglages possibles de chaque niveau d'espacement (« m » = valeur d'origine, donc jamais stocké). */
    private const LEVEL_KEYS = ['gap_paragraph' => 'paragraph', 'gap_section' => 'section', 'margins' => 'margins'];

    /** Tailles de l'en-tête : clé stockée => rôle (config cv_studio.header_sizes, config cv_studio_templates.*.header). */
    public const HEADER_KEYS = ['size_name' => 'name', 'size_title' => 'title', 'size_contact' => 'contact'];

    /** Gras / italique de l'en-tête (21/12/2026, D-055) : clé stockée => [rôle, déclaration CSS]. */
    public const HEADER_STYLE_KEYS = [
        'bold_name' => ['name', 'font-weight:700'], 'bold_title' => ['title', 'font-weight:700'], 'bold_contact' => ['contact', 'font-weight:700'],
        'italic_name' => ['name', 'font-style:italic'], 'italic_title' => ['title', 'font-style:italic'], 'italic_contact' => ['contact', 'font-style:italic'],
    ];

    /**
     * Décode ce qui est stocké en base (JSON ou tableau) puis nettoie. Ne lève jamais d'exception.
     *
     * @return array<string,mixed>
     */
    public static function decode(mixed $stored): array
    {
        if (is_string($stored)) {
            $stored = json_decode($stored, true);
        }

        return is_array($stored) ? self::sanitize($stored) : [];
    }

    /** JSON à stocker, ou null quand il n'y a aucun écart (CV « comme avant »). */
    public static function encode(array $config): ?string
    {
        $clean = self::sanitize($config);

        return $clean === [] ? null : json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Ne conserve que des valeurs valides ET différentes de la valeur d'origine.
     *
     * @return array<string,mixed>
     */
    public static function sanitize(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }
        $out = [];

        $font = $raw['font'] ?? null;
        if (is_string($font) && isset(CvStudioConfig::fonts()[$font])) {
            $out['font'] = $font;
        }

        $size = $raw['font_size'] ?? null;
        if (is_string($size) && $size !== 'm' && isset(CvStudioConfig::fontSizes()[$size])) {
            $out['font_size'] = $size;
        }

        if (isset($raw['line_height']) && is_numeric($raw['line_height'])) {
            $b = CvStudioConfig::lineHeight();
            $lh = round(max($b['min'], min($b['max'], (float) $raw['line_height'])) / $b['step']) * $b['step'];
            if (abs($lh - 1.0) > 0.001) {
                $out['line_height'] = round($lh, 2);
            }
        }

        foreach (self::HEADER_KEYS as $key => $role) {
            $b = CvStudioConfig::headerSizes()[$role] ?? null;
            if ($b && isset($raw[$key]) && is_numeric($raw[$key])) {
                $v = round(round(max($b['min'], min($b['max'], (float) $raw[$key])) / $b['step']) * $b['step'], 2);
                if (abs($v - 1.0) > 0.001) {
                    $out[$key] = $v;
                }
            }
        }

        foreach (array_keys(self::HEADER_STYLE_KEYS) as $key) {
            if (isset($raw[$key]) && ($raw[$key] === true || $raw[$key] === 1 || $raw[$key] === '1')) {
                $out[$key] = true;
            }
        }

        foreach (self::LEVEL_KEYS as $key => $role) {
            $lvl = $raw[$key] ?? null;
            if (is_string($lvl) && $lvl !== 'm' && isset(CvStudioConfig::spacing()[$role][$lvl])) {
                $out[$key] = $lvl;
            }
        }

        if (isset($raw['colors']) && is_array($raw['colors'])) {
            foreach (['accent', 'ink', 'paper'] as $k) {
                $c = CvColor::normalize($raw['colors'][$k] ?? null);
                if ($c !== null) {
                    $out['colors'][$k] = $c;
                }
            }
        }

        $bg = $raw['background'] ?? null;
        if (is_string($bg) && CvBackgrounds::exists($bg)) {
            $out['background'] = $bg;
        }

        if (($raw['columns'] ?? null) === 'swap') {
            $out['columns'] = 'swap';
        }

        $lang = $raw['lang'] ?? null;
        if (is_string($lang) && $lang !== CvStudioConfig::defaultLanguage() && isset(CvStudioConfig::languages()[$lang])) {
            $out['lang'] = $lang;
        }

        $df = $raw['date_format'] ?? null;
        if (is_string($df) && in_array($df, self::DATE_FORMATS, true)) {
            $out['date_format'] = $df;
        }

        if (! empty($raw['one_page'])) {
            $out['one_page'] = 1;          // « Tenir sur 1 page » ; absent = autant de pages A4 que nécessaire
        }

        if (($raw['page'] ?? null) === 'Letter' && isset(CvStudioConfig::pageSizes()['Letter'])) {
            $out['page'] = 'Letter';
        }

        return $out;
    }

    /** Langue effective du CV (code). */
    public static function language(array $config): string
    {
        return $config['lang'] ?? CvStudioConfig::defaultLanguage();
    }

    /**
     * Variables CSS (jetons) correspondant aux réglages : « --cv-nom » => valeur.
     * Les jetons absents ne sont PAS émis : le modèle retombe alors sur sa valeur d'origine.
     *
     * @return array<string,string>
     */
    public static function tokens(array $config): array
    {
        $t = [];
        $colors = $config['colors'] ?? [];

        if (isset($colors['accent'])) {
            $a = $colors['accent'];
            $t['--cv-accent'] = $a;
            foreach (self::ACCENT_LIGHT as $n) {
                $t["--cv-accent-l$n"] = CvColor::lighten($a, $n / 100);
            }
            foreach (self::ACCENT_DARK as $n) {
                $t["--cv-accent-d$n"] = CvColor::darken($a, $n / 100);
            }
            $t['--cv-accent-rgb'] = CvColor::rgbList($a);
        }
        if (isset($colors['ink'])) {
            $i = $colors['ink'];
            $t['--cv-ink'] = $i;
            foreach (self::INK_LIGHT as $n) {
                $t["--cv-ink-l$n"] = CvColor::lighten($i, $n / 100);
            }
            $t['--cv-ink-rgb'] = CvColor::rgbList($i);
        }
        if (isset($colors['paper'])) {
            $p = $colors['paper'];
            $t['--cv-paper'] = $p;
            foreach (self::PAPER_DARK as $n) {
                $t["--cv-paper-d0$n"] = CvColor::darken($p, $n / 100);
            }
        }

        if (! empty($config['one_page'])) {
            $t['--cv-one-page'] = '1';     // lu par public/js/cv-studio/cv-fit.js
        }
        if (isset($config['font'])) {
            $t['--cv-font'] = CvStudioConfig::fonts()[$config['font']]['stack'];
        }
        if (isset($config['font_size'])) {
            $t['--cv-fs'] = self::num(CvStudioConfig::fontSizes()[$config['font_size']]);
        }
        if (isset($config['line_height'])) {
            $t['--cv-lh'] = self::num($config['line_height']);
        }
        $spacing = CvStudioConfig::spacing();
        $vars = ['gap_paragraph' => '--cv-gp', 'gap_section' => '--cv-gs', 'margins' => '--cv-gm'];
        foreach (self::LEVEL_KEYS as $key => $role) {
            if (isset($config[$key])) {
                $t[$vars[$key]] = self::num($spacing[$role][$config[$key]]);
            }
        }

        return $t;
    }

    /**
     * Contenu CSS complet (sans balise <style>) pour un modèle donné. Chaîne vide si aucun écart.
     *
     * @param  string|null  $templateKey  nom du fichier du modèle sans .php (ex. « cvclassique »)
     */
    public static function css(array $config, ?string $templateKey = null): string
    {
        if ($config === []) {
            return '';
        }
        $css = '';
        $tokens = self::tokens($config);
        if ($tokens) {
            $decl = '';
            foreach ($tokens as $name => $value) {
                $decl .= $name . ':' . $value . ';';
            }
            $css .= ':root{' . $decl . "}\n";
        }

        $meta = CvStudioConfig::template($templateKey);

        if (isset($config['background']) && $meta && ! empty($meta['pattern'])) {
            $color = $config['colors']['accent'] ?? ($meta['defaults']['accent'] ?? '#64748b');
            $url = CvBackgrounds::cssUrl($config['background'], $color);
            if ($url !== null) {
                $css .= $meta['pattern'] . '{background-image:' . $url . ';background-repeat:repeat}' . "\n";
            }
        }

        if (($config['columns'] ?? null) === 'swap' && $meta && ! empty($meta['swap'])) {
            // Les modèles passent en une colonne sur petit écran : l'inversion ne s'applique qu'à la mise en page à deux colonnes.
            $css .= '@media print,(min-width:761px){' . $meta['swap'] . "}\n";
        }

        // tailles de l'en-tête : zoom sur les éléments désignés par le modèle (la valeur vient de la liste blanche, jamais de l'utilisateur)
        foreach (self::HEADER_KEYS as $key => $role) {
            if (isset($config[$key]) && $meta && ! empty($meta['header'][$role])) {
                $css .= $meta['header'][$role] . '{zoom:' . self::num((float) $config[$key]) . "}\n";
            }
        }

        // gras / italique de l'en-tête : sur l'élément et son contenu (les modèles mettent souvent le nom dans des <span>)
        foreach (self::HEADER_STYLE_KEYS as $key => [$role, $decl]) {
            if (! empty($config[$key]) && $meta && ! empty($meta['header'][$role])) {
                $sel = implode(',', array_map(fn ($s) => trim($s) . ',' . trim($s) . ' *', explode(',', $meta['header'][$role])));
                $css .= $sel . '{' . $decl . "!important}\n";
            }
        }

        if (($config['page'] ?? null) === 'Letter') {
            $css .= "@page{size:Letter}\n";
        }

        return $css;
    }

    /**
     * Bloc <head> à insérer dans un modèle : <style> des réglages + <link> de la police Google éventuelle.
     * Renvoie '' quand le CV n'est pas personnalisé (le rendu est alors strictement celui d'origine).
     *
     * @param  array|object  $cv  ligne du CV (tableau ou objet) ; seule la clé « design_config » est lue
     */
    public static function head(array|object $cv, ?string $templateKey = null): string
    {
        $stored = is_array($cv) ? ($cv['design_config'] ?? null) : ($cv->design_config ?? null);

        return self::headFromConfig(self::decode($stored), $templateKey);
    }

    public static function headFromConfig(array $config, ?string $templateKey = null): string
    {
        $css = self::css($config, $templateKey);
        if ($css === '') {
            return '';
        }
        $html = '';
        $google = isset($config['font']) ? (CvStudioConfig::fonts()[$config['font']]['google'] ?? null) : null;
        if ($google) {
            $html .= '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=' . $google . '&display=swap">' . "\n";
        }

        return $html . '<style id="cv-design">' . "\n" . $css . '</style>' . "\n";
    }

    /** Nombre → texte CSS stable (« 1.08 », pas « 1,08 » selon la locale). */
    private static function num(float|int $n): string
    {
        return rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.');
    }
}
