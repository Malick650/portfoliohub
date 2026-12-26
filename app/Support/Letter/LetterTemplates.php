<?php

namespace App\Support\Letter;

/**
 * Modèles de lettre et rendu HTML (aperçu, impression / PDF, miniatures).
 *
 * Un modèle = une clé + un nom + une couleur et une police par défaut + SA PAGE (resources/views/letter/templates/<clé>.php : feuille de style et balisage).
 * La coquille commune (police, feuille A4 ou Lettre, morceaux réutilisables, impression) est resources/views/letter/page.php.
 * Ajouter un modèle : une entrée dans TEMPLATES + un fichier dans letter/templates/.
 *
 * Le rendu ne touche jamais la base : il reçoit le contenu (déjà normalisé par LetterContent::normalize) et renvoie une page A4 complète.
 * Chaque valeur est échappée à l'affichage ; la couleur et la police viennent de listes blanches (jamais de CSS libre).
 */
final class LetterTemplates
{
    /**
     * Modèles. Chacun a SA PAGE : resources/views/letter/templates/<clé>.php (feuille de style + balisage complets).
     * Les clés `classique`, `moderne`, `elegant`, `minimal`, `bandeau` existaient déjà : les lettres enregistrées gardent leur modèle.
     *
     * @var array<string,array{name:string,hint:string,accent:string,font:string}>
     */
    public const TEMPLATES = [
        'chrono' => ['name' => 'Chrono', 'hint' => 'Bandeau gris, grand nom en couleur, photo ronde', 'accent' => '#173dff', 'font' => 'arial'],
        'professionnel' => ['name' => 'Professionnel', 'hint' => 'Bande de couleur pleine, photo ronde à gauche', 'accent' => '#173dff', 'font' => 'sans'],
        'elegant' => ['name' => 'Élégant', 'hint' => 'Empattements, bande verticale, encadré teinté', 'accent' => '#1f3a8a', 'font' => 'serif'],
        'circulaire' => ['name' => 'Circulaire', 'hint' => 'Colonne arrondie à gauche, photo ronde', 'accent' => '#173dff', 'font' => 'sans'],
        'moderne' => ['name' => 'Moderne', 'hint' => 'Barre de couleur à gauche, très grand nom', 'accent' => '#173dff', 'font' => 'sans'],
        'luxe' => ['name' => 'Luxe', 'hint' => 'En-tête centré, doubles filets, empattements', 'accent' => '#9a7b2f', 'font' => 'serif'],
        'classique' => ['name' => 'Classique', 'hint' => 'Sobre et lisible, filet de couleur', 'accent' => '#173dff', 'font' => 'sans'],
        'minimal' => ['name' => 'Minimal', 'hint' => "Beaucoup d'espace, très épuré", 'accent' => '#173dff', 'font' => 'sans'],
        'bandeau' => ['name' => 'Bandeau', 'hint' => 'En-tête plein format en couleur', 'accent' => '#0f2fcc', 'font' => 'humanist'],
        // Quatre modèles ajoutés le 20/12/2026 (mises en page inspirées de la gamme de cv.fr, dessin et code propres à PortfolioHub).
        'vertical' => ['name' => 'Vertical', 'hint' => 'Liseré de couleur, colonne teintée, coordonnées à gauche', 'accent' => '#9b2335', 'font' => 'arial'],
        'horizontal' => ['name' => 'Horizontal', 'hint' => 'Bandes de couleur en haut et en bas, fiche à gauche', 'accent' => '#12946b', 'font' => 'arial'],
        'informel' => ['name' => 'Informel', 'hint' => 'Colonne foncée, grand nom, fiche à libellés', 'accent' => '#2b4a7a', 'font' => 'arial'],
        'metro' => ['name' => 'Metro', 'hint' => 'Grand nom en capitales, filet épais, sans aplat', 'accent' => '#111318', 'font' => 'arial'],
    ];

    /** Modèle des nouvelles lettres. */
    public const DEFAULT_TEMPLATE = 'chrono';

    public const FONTS = [
        'sans' => ['name' => 'Moderne', 'stack' => "'Inter','Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif"],
        'serif' => ['name' => 'Classique (empattements)', 'stack' => "Georgia,'Times New Roman',Times,serif"],
        'humanist' => ['name' => 'Humaniste', 'stack' => "'Trebuchet MS','Segoe UI',Verdana,sans-serif"],
    ];

    /**
     * Polices proposées : les trois d'origine (lettres existantes, valeurs par défaut des modèles) puis celles des CV
     * (config/cv_studio.php « fonts » : même liste que l'éditeur de CV). `google` = famille à charger chez Google Fonts.
     *
     * @return array<string,array{name:string,stack:string,google:?string}>
     */
    public static function fonts(): array
    {
        $out = [];
        foreach (self::FONTS as $k => $f) {
            $out[$k] = $f + ['google' => null];
        }
        foreach (\App\Support\Cv\CvStudioConfig::fonts() as $k => $f) {
            if (! isset($out[$k]) && preg_match('/^[a-z0-9\-]{2,20}$/', (string) $k) === 1) {
                $out[$k] = ['name' => (string) $f['label'], 'stack' => (string) $f['stack'], 'google' => $f['google'] ?? null];
            }
        }

        return $out;
    }

    public const ACCENTS =['#173dff', '#0f766e', '#be185d', '#b45309', '#374151', '#1f3a8a', '#7c3aed', '#9a7b2f'];

    /** Hauteur de ligne (curseur « Hauteur de ligne »), marges de page, alignement du texte, format de page. */
    public const LH_MIN = 1.2;

    public const LH_MAX = 2.1;

    public const MARGINS = ['s' => 'S', 'm' => 'M', 'l' => 'L'];

    public const ALIGNS = ['left' => 'Aligné à gauche', 'justify' => 'Justifié'];

    public const PAGES = ['a4' => 'A4'];

    /** @return array<string,array> modèles affichés dans « Modèle » (+ celui de la lettre ouverte, s'il n'en fait pas partie) */
    public static function offered(?string $current = null): array
    {
        $keys = self::actifs();
        if ($current !== null && isset(self::TEMPLATES[$current]) && ! in_array($current, $keys, true)) {
            $keys[] = $current;
        }

        return array_intersect_key(self::TEMPLATES, array_flip($keys));
    }

    /** Modèles activés par l'administrateur (page Templates) ; sans réglage enregistré : tous les modèles. */
    public static function actifs(): array
    {
        try {
            $v = json_decode((string) \Illuminate\Support\Facades\DB::table('settings')->where('setting_key', 'lettre_templates_actifs')->value('setting_value'), true);
        } catch (\Throwable) {
            $v = null;
        }
        $v = is_array($v) ? array_values(array_intersect(array_keys(self::TEMPLATES), $v)) : [];

        return $v ?: array_keys(self::TEMPLATES);
    }

    /** Active ou désactive un modèle ; au moins un modèle reste actif. */
    public static function activer(string $cle, bool $actif): bool
    {
        $liste = array_values(array_diff(self::actifs(), [$cle]));
        if ($actif) {
            $liste[] = $cle;
        }
        if (! isset(self::TEMPLATES[$cle]) || ! $liste) {
            return false;
        }
        \Illuminate\Support\Facades\DB::table('settings')->updateOrInsert(['setting_key' => 'lettre_templates_actifs'], ['setting_value' => json_encode($liste)]);

        return true;
    }

    public static function defaut(): string
    {
        $a = self::actifs();

        return in_array(self::DEFAULT_TEMPLATE, $a, true) ? self::DEFAULT_TEMPLATE : $a[0];
    }

    public static function key(mixed $k): string
    {
        return isset(self::TEMPLATES[(string) $k]) ? (string) $k : self::DEFAULT_TEMPLATE;
    }

    /**
     * Réglages de design valides pour le modèle (valeur inconnue → valeur par défaut) : couleur (#rrggbb), police, hauteur de ligne, marges, alignement, format.
     *
     * @return array{accent:string,font:string,lh:float,margin:string,align:string,page:string}
     */
    public static function design(mixed $in, string $template): array
    {
        $tpl = self::TEMPLATES[self::key($template)];
        $in = is_array($in) ? $in : [];
        $accent = strtolower((string) ($in['accent'] ?? ''));
        $font = (string) ($in['font'] ?? '');
        $lh = is_numeric($in['lh'] ?? null) ? (float) $in['lh'] : 1.5;
        $margin = (string) ($in['margin'] ?? 'm');
        $align = (string) ($in['align'] ?? '');
        $page = (string) ($in['page'] ?? '');

        return [
            'accent' => preg_match('/^#[0-9a-f]{6}$/', $accent) === 1 ? $accent : $tpl['accent'],
            'font' => isset(self::fonts()[$font]) ? $font : $tpl['font'],
            'lh' => round(min(self::LH_MAX, max(self::LH_MIN, $lh)) * 100) / 100,
            'margin' => isset(self::MARGINS[$margin]) ? $margin : 'm',
            'align' => isset(self::ALIGNS[$align]) ? $align : ($template === 'classique' || $template === 'elegant' ? 'justify' : 'left'),
            'page' => isset(self::PAGES[$page]) ? $page : 'a4',
            // Comme la barre du CV : taille de police (pt), espacement des paragraphes (mm), des blocs (coefficient), couleur du texte et du fond.
            'fs' => self::level($in['fs'] ?? null, \App\Support\Cv\CvStudioConfig::fontSizes()),
            'gp' => self::level($in['gp'] ?? null, \App\Support\Cv\CvStudioConfig::spacing()['paragraph']),
            'gs' => self::level($in['gs'] ?? null, \App\Support\Cv\CvStudioConfig::spacing()['section']),
            'bg' => is_string($in['bg'] ?? null) && \App\Support\Cv\CvBackgrounds::exists($in['bg']) ? $in['bg'] : '',
            'ink' => preg_match('/^#[0-9a-f]{6}$/', strtolower((string) ($in['ink'] ?? ''))) === 1 ? strtolower((string) $in['ink']) : '#1f2430',
            'paper' => preg_match('/^#[0-9a-f]{6}$/', strtolower((string) ($in['paper'] ?? ''))) === 1 ? strtolower((string) $in['paper']) : '#ffffff',
        ];
    }

    /** Niveau de la barre du CV (xs…xl ; s, m, l) : clé connue, sinon « m » (valeur d'origine). */
    private static function level(mixed $v, array $levels): string
    {
        return is_string($v) && isset($levels[$v]) ? $v : 'm';
    }

    /**
     * Lettre d'exemple (identité fictive) pour les vignettes du sélecteur de modèle : aucune donnée de l'utilisateur, aucune photo.
     *
     * @return array<string,mixed>
     */
    public static function sample(string $lang = 'fr'): array
    {
        $lang = LetterContent::lang($lang);
        $t = LetterContent::texts($lang);
        $c = LetterContent::defaults($lang);
        $c['sender'] = ['prenom' => 'Camille', 'nom' => 'Laurent', 'poste' => 'Chargée de projet', 'poste_titre' => '1', 'photo' => '', 'adresse' => '12 rue des Lilas', 'cp' => '75011', 'ville' => 'Paris', 'email' => 'camille.laurent@exemple.com', 'telephone' => '06 12 34 56 78'];
        $c['recipient'] = ['entreprise' => 'Atelier Horizon', 'nom' => 'Mme Martin', 'fonction' => '', 'adresse' => '8 avenue du Parc', 'cp' => '69002', 'ville' => 'Lyon'];
        $c['lieu'] = 'Paris';
        $c['date'] = '2026-01-15';
        $c['objet'] = $t['apply'] . 'chargée de projet';
        $c['body'] = "Votre annonce a retenu toute mon attention : elle correspond à mon parcours et à mes envies.\n\nPendant cinq ans, j'ai coordonné des équipes et mené à bien des projets variés, dans le respect des délais et des budgets.\n\nJe serais ravie de vous rencontrer pour vous présenter ma motivation.";
        $c['signature'] = ['mode' => 'texte', 'image' => '', 'text' => 'Camille Laurent', 'font' => 'dancing'];

        return $c;
    }

    /** Mélange une couleur #rrggbb avec du blanc (`$t` > 0 : 0.9 = très clair) ou du noir (`$t` < 0 : -0.35 = plus foncé). */
    public static function shade(string $hex, float $t): string
    {
        if (preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', $hex, $m) !== 1) {
            return '#173dff';
        }
        $out = '#';
        for ($i = 1; $i <= 3; $i++) {
            $v = hexdec($m[$i]);
            $v = $t >= 0 ? $v + (255 - $v) * $t : $v * (1 + $t);
            $out .= str_pad(dechex((int) round(max(0, min(255, $v)))), 2, '0', STR_PAD_LEFT);
        }

        return $out;
    }

    /**
     * Page HTML complète d'une lettre.
     *
     * @param array $content  contenu normalisé (LetterContent::normalize)
     * @param array $opts     preview (bool : indications grisées pour les champs vides, jamais imprimées) · print (bool : lance l'impression à l'ouverture)
     *                        thumb (bool : vignette de la liste, sans repères grisés ni ajustement à l'écran) · filigrane (bool : formule non payée, D-069) · title (titre de l'onglet) · base (préfixe d'URL du site, pour les polices)
     */
    public static function render(array $content, string $template, mixed $design, string $lang, array $opts = []): string
    {
        $template = self::key($template);
        $lang = LetterContent::lang($lang);
        $c = LetterContent::normalize($content, $lang);
        $dz = self::design($design, $template);
        $preview = ! empty($opts['preview']) && empty($opts['thumb']);
        $print = ! empty($opts['print']);
        $thumb = ! empty($opts['thumb']);
        $filigrane = ! empty($opts['filigrane']);
        $title = LetterContent::line($opts['title'] ?? 'Lettre de motivation', 120);
        $base = rtrim((string) ($opts['base'] ?? (defined('BASE_PATH') ? BASE_PATH : '')), '/');
        $T = LetterContent::texts($lang);
        $fontStack = self::fonts()[$dz['font']]['stack'];
        $fontGoogle = self::fonts()[$dz['font']]['google'];
        $accent = $dz['accent'];
        $tint = self::shade($accent, 0.9);
        $dark = self::shade($accent, -0.35);
        $sigFont = LetterContent::SIGNATURE_FONTS[$c['signature']['font']];
        $dateText = LetterContent::formatDate($c['date'], $lang);

        ob_start();
        include resource_path('views/letter/page.php');

        return (string) ob_get_clean();
    }
}
