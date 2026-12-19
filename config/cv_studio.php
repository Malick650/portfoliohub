<?php

/**
 * ─────────────────────────────────────────────────────────────────────────────
 *  CV STUDIO — configuration centrale
 * ─────────────────────────────────────────────────────────────────────────────
 *  C'est LE fichier à modifier pour faire évoluer le studio, sans toucher au code :
 *
 *    • ajouter une police            → section « fonts »
 *    • ajouter un motif de fond      → section « backgrounds »
 *    • ajouter une langue            → section « languages » (+ « words »)
 *    • brancher un NOUVEAU modèle    → fichier voisin config/cv_studio_templates.php (voir docs/CV_STUDIO.md, §5)
 *
 *  Principe de fond : un CV sans personnalisation (cv.design_config = NULL) doit s'afficher
 *  EXACTEMENT comme avant. Tout ce qui est décrit ici ne s'applique donc que si l'utilisateur
 *  a choisi une valeur ; les valeurs « d'origine » de chaque modèle vivent dans leur propre fichier.
 *
 *  Lecture côté PHP : App\Support\Cv\CvStudioConfig  (jamais config('cv_studio') en direct).
 */

return [

    /*
     * Polices proposées. clé => label, stack CSS, famille Google Fonts (null = police système).
     * La clé est ce qui est stocké en base : ne jamais la renommer.
     */
    'fonts' => [
        'arial'     => ['label' => 'Arial',           'stack' => "Arial, 'Helvetica Neue', Helvetica, sans-serif", 'google' => null],
        'calibri'   => ['label' => 'Calibri',         'stack' => "Calibri, Carlito, 'Segoe UI', sans-serif",       'google' => 'Carlito:wght@400;700'],
        'courier'   => ['label' => 'Courier New',     'stack' => "'Courier New', Courier, monospace",              'google' => null],
        'dejavu'    => ['label' => 'DejaVu Sans',     'stack' => "'DejaVu Sans', Verdana, sans-serif",             'google' => null],
        'garamond'  => ['label' => 'Garamond',        'stack' => "'EB Garamond', Garamond, 'Times New Roman', serif", 'google' => 'EB+Garamond:wght@400;500;700'],
        'georgia'   => ['label' => 'Georgia',         'stack' => "Georgia, 'Times New Roman', serif",              'google' => null],
        'helvetica' => ['label' => 'Helvetica',       'stack' => "'Helvetica Neue', Helvetica, Arial, sans-serif", 'google' => null],
        'lato'      => ['label' => 'Lato',            'stack' => "'Lato', Arial, sans-serif",                      'google' => 'Lato:wght@400;700'],
        'noto-sans' => ['label' => 'Noto Sans',       'stack' => "'Noto Sans', Arial, sans-serif",                 'google' => 'Noto+Sans:wght@400;500;700'],
        'noto-serif'=> ['label' => 'Noto Serif',      'stack' => "'Noto Serif', Georgia, serif",                   'google' => 'Noto+Serif:wght@400;700'],
        'poppins'   => ['label' => 'Poppins',         'stack' => "'Poppins', Arial, sans-serif",                   'google' => 'Poppins:wght@400;500;600;700'],
        'times'     => ['label' => 'Times New Roman', 'stack' => "'Times New Roman', Times, serif",                'google' => null],
        'trebuchet' => ['label' => 'Trebuchet',       'stack' => "'Trebuchet MS', 'Lucida Grande', sans-serif",    'google' => null],
    ],

    /*
     * Tailles de police : clé => coefficient appliqué à TOUS les textes du modèle.
     * « m » (1.0) = taille d'origine du modèle.
     */
    'font_sizes' => ['xs' => 0.88, 's' => 0.94, 'm' => 1.0, 'l' => 1.08, 'xl' => 1.16],

    /*
     * Espacements : coefficients multipliés aux marges d'origine du modèle (« m » = d'origine).
     *   paragraph = espace entre blocs de texte / entrées ;  section = espace entre sections ;
     *   margins   = marges de la page.
     */
    'spacing' => [
        'paragraph' => ['s' => 0.6, 'm' => 1.0, 'l' => 1.5],
        'section'   => ['s' => 0.6, 'm' => 1.0, 'l' => 1.5],
        'margins'   => ['s' => 0.7, 'm' => 1.0, 'l' => 1.3],
    ],
    /** Hauteur de ligne : coefficient continu appliqué à la hauteur d'origine (bornes du curseur). */
    'line_height' => ['min' => 0.8, 'max' => 1.4, 'step' => 0.05],

    /*
     * Tailles de l'en-tête (19/12/2026) : nom et prénom, titre du poste, coordonnées agrandis ou réduits À PART du reste du texte.
     * Coefficient continu (1 = taille d'origine du modèle), appliqué par CSS `zoom` aux éléments désignés par chaque modèle
     * (config/cv_studio_templates.php › header).
     */
    'header_sizes' => [
        'name'    => ['min' => 0.7, 'max' => 2.0, 'step' => 0.05],
        'title'   => ['min' => 0.7, 'max' => 2.0, 'step' => 0.05],
        'contact' => ['min' => 0.7, 'max' => 1.6, 'step' => 0.05],
    ],

    /** Formats de page pour l'impression / le PDF (règle CSS @page). */
    'page_sizes' => ['A4' => 'A4', 'Letter' => 'Lettre'],

    /** Couleurs d'accent proposées en un clic (la couleur libre reste possible). */
    'palettes' => ['#2563eb', '#0f766e', '#15803d', '#7c3aed', '#be123c', '#c2410c', '#334155', '#111827'],

    /*
     * Motifs de fond de la feuille. id => label + tuile SVG (le jeton %C% est remplacé par la couleur d'accent).
     * Le motif est discret (opacité faible) et ne passe jamais devant le texte.
     * « none » est implicite : c'est l'absence de motif.
     */
    'backgrounds' => [
        'dots' => ['label' => 'Points', 'w' => 22, 'h' => 22,
            'svg' => '<circle cx="3" cy="3" r="1.1" fill="%C%"/><circle cx="14" cy="14" r="1.1" fill="%C%"/>'],
        'lines' => ['label' => 'Lignes', 'w' => 16, 'h' => 16,
            'svg' => '<path d="M-2 18 L18 -2 M-2 10 L10 -2 M6 18 L18 6" stroke="%C%" stroke-width="1" fill="none"/>'],
        'waves' => ['label' => 'Vagues', 'w' => 120, 'h' => 28,
            'svg' => '<path d="M0 14 Q15 0 30 14 T60 14 T90 14 T120 14" stroke="%C%" stroke-width="1" fill="none"/>'],
        'contours' => ['label' => 'Courbes de niveau', 'w' => 200, 'h' => 80,
            'svg' => '<path d="M0 20 C40 0 80 40 120 20 S180 0 200 20 M0 50 C40 30 80 70 120 50 S180 30 200 50 M0 78 C40 58 80 98 120 78 S180 58 200 78" stroke="%C%" stroke-width="1" fill="none"/>'],
        'circles' => ['label' => 'Cercles', 'w' => 180, 'h' => 180,
            'svg' => '<circle cx="90" cy="90" r="30" stroke="%C%" fill="none"/><circle cx="90" cy="90" r="52" stroke="%C%" fill="none"/><circle cx="90" cy="90" r="74" stroke="%C%" fill="none"/>'],
        'triangles' => ['label' => 'Triangles', 'w' => 90, 'h' => 78,
            'svg' => '<path d="M45 6 L84 72 L6 72 Z" stroke="%C%" stroke-width="1" fill="none"/><path d="M0 0 L22 38 L-22 38 Z" stroke="%C%" stroke-width="1" fill="none"/>'],
        'constellation' => ['label' => 'Constellation', 'w' => 220, 'h' => 220,
            'svg' => '<path d="M20 40 L90 90 L150 50 M90 90 L110 170 L190 150" stroke="%C%" stroke-width="1" fill="none"/><circle cx="20" cy="40" r="2.5" fill="%C%"/><circle cx="90" cy="90" r="3" fill="%C%"/><circle cx="150" cy="50" r="2.5" fill="%C%"/><circle cx="110" cy="170" r="2.5" fill="%C%"/><circle cx="190" cy="150" r="3" fill="%C%"/>'],
    ],

    /*
     * Langues du CV. Seuls les LIBELLÉS FIXES des modèles sont traduits (titres de sections, « Présent »,
     * « Naissance »…) ; le texte saisi par l'utilisateur n'est jamais modifié.
     * Les traductions sont dans CvLabels (clé « words »), une entrée par langue.
     */
    'languages' => [
        'fr' => 'Français',
        'en' => 'English',
        'es' => 'Español',
        'de' => 'Deutsch',
        'pt' => 'Português',
        'it' => 'Italiano',
        'nl' => 'Nederlands',
        'pl' => 'Polski',
        'ro' => 'Română',
        'ru' => 'Русский',
        'uk' => 'Українська',
        'tr' => 'Türkçe',
        'sv' => 'Svenska',
        'da' => 'Dansk',
        'no' => 'Norsk',
        'fi' => 'Suomi',
        'cs' => 'Čeština',
        'sk' => 'Slovenčina',
        'hu' => 'Magyar',
        'el' => 'Ελληνικά',
        'bg' => 'Български',
        'hr' => 'Hrvatski',
        'id' => 'Bahasa Indonesia',
        'sw' => 'Kiswahili',
    ],

    /** Nom ANGLAIS de chaque langue (utilisé dans les consignes données à l'IA de traduction). */
    'language_english' => [
        'fr' => 'French',
        'en' => 'English',
        'es' => 'Spanish',
        'de' => 'German',
        'pt' => 'Portuguese',
        'it' => 'Italian',
        'nl' => 'Dutch',
        'pl' => 'Polish',
        'ro' => 'Romanian',
        'ru' => 'Russian',
        'uk' => 'Ukrainian',
        'tr' => 'Turkish',
        'sv' => 'Swedish',
        'da' => 'Danish',
        'no' => 'Norwegian',
        'fi' => 'Finnish',
        'cs' => 'Czech',
        'sk' => 'Slovak',
        'hu' => 'Hungarian',
        'el' => 'Greek',
        'bg' => 'Bulgarian',
        'hr' => 'Croatian',
        'id' => 'Indonesian',
        'sw' => 'Swahili',
    ],
    'default_language' => 'fr',
];
