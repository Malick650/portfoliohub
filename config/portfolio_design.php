<?php

/**
 * PERSONNALISATION DES PORTFOLIOS (D-065) — réglages proposés sous l'aperçu et description des modèles.
 *
 *  • ajouter une police  → « fonts » (la clé est stockée en base : ne jamais la renommer)
 *  • brancher un modèle  → « templates » :
 *      title / body   variables CSS des polices (title null = une seule police dans le modèle : on vise les titres)
 *      accent         famille de la couleur principale, la première est la base (remplacée partout, y compris en rgba)
 *      paper / ink    variables CSS des fonds et des textes, la première est la base
 *      page           sélecteur qui porte le fond de la page quand ce n'est pas « body »
 *      sections       sélecteurs dont la marge intérieure verticale suit « Espacement »
 *      inner, width   sélecteurs du contenu et largeur d'origine en px
 *      buttons        sélecteurs des boutons principaux
 */
return [
    'fonts' => [
        'inter'        => ['label' => 'Inter',               'stack' => "'Inter',Arial,sans-serif",               'google' => 'Inter:wght@400;500;600;700'],
        'manrope'      => ['label' => 'Manrope',             'stack' => "'Manrope',Arial,sans-serif",             'google' => 'Manrope:wght@400;500;600;700;800'],
        'dm-sans'      => ['label' => 'DM Sans',             'stack' => "'DM Sans',Arial,sans-serif",             'google' => 'DM+Sans:wght@400;500;600;700'],
        'poppins'      => ['label' => 'Poppins',             'stack' => "'Poppins',Arial,sans-serif",             'google' => 'Poppins:wght@400;500;600;700'],
        'montserrat'   => ['label' => 'Montserrat',          'stack' => "'Montserrat',Arial,sans-serif",          'google' => 'Montserrat:wght@400;500;600;700'],
        'host-grotesk' => ['label' => 'Host Grotesk',        'stack' => "'Host Grotesk',Arial,sans-serif",        'google' => 'Host+Grotesk:wght@300;400;500;600;700'],
        'space'        => ['label' => 'Space Grotesk',       'stack' => "'Space Grotesk',Arial,sans-serif",       'google' => 'Space+Grotesk:wght@400;500;600;700'],
        'bricolage'    => ['label' => 'Bricolage Grotesque', 'stack' => "'Bricolage Grotesque',Arial,sans-serif", 'google' => 'Bricolage+Grotesque:wght@400;500;600;700'],
        'syne'         => ['label' => 'Syne',                'stack' => "'Syne',Arial,sans-serif",                'google' => 'Syne:wght@400;500;600;700;800'],
        'playfair'     => ['label' => 'Playfair Display',    'stack' => "'Playfair Display',Georgia,serif",       'google' => 'Playfair+Display:wght@400;500;600;700'],
        'fraunces'     => ['label' => 'Fraunces',            'stack' => "'Fraunces',Georgia,serif",               'google' => 'Fraunces:wght@300;400;500;600;700'],
        'instrument'   => ['label' => 'Instrument Serif',    'stack' => "'Instrument Serif',Georgia,serif",       'google' => 'Instrument+Serif'],
        'cormorant'    => ['label' => 'Cormorant Garamond',  'stack' => "'Cormorant Garamond',Georgia,serif",     'google' => 'Cormorant+Garamond:wght@400;500;600;700'],
        'lora'         => ['label' => 'Lora',                'stack' => "'Lora',Georgia,serif",                   'google' => 'Lora:wght@400;500;600;700'],
        'georgia'      => ['label' => 'Georgia',             'stack' => "Georgia,'Times New Roman',serif",        'google' => null],
        'arial'        => ['label' => 'Arial',               'stack' => 'Arial,Helvetica,sans-serif',             'google' => null],
    ],

    // Coefficients (« m » = d'origine, jamais stocké)
    'font_size'   => ['xs' => 0.88, 's' => 0.94, 'm' => 1.0, 'l' => 1.08, 'xl' => 1.16],
    'line_height' => ['min' => 0.8, 'max' => 1.4, 'step' => 0.05],
    'gap'         => ['s' => 0.6, 'm' => 1.0, 'l' => 1.4],
    'width'       => ['s' => 0.82, 'm' => 1.0, 'l' => 1.2],
    'corners'     => ['square', 'round'],
    'buttons'     => ['square' => '0', 'soft' => '12px', 'pill' => '999px'],
    'motion'      => ['soft', 'none'],
    // D-135 : effets choisis par le membre, par partie (ou par carte : « projets:2 »). Mêmes noms dans public/js/portfolio-effets.js.
    'effets' => [
        'parties'  => ['tout' => 'Tout le site', 'titres' => 'Les titres', 'why' => 'Pourquoi me choisir', 'parcours' => 'Parcours', 'projets' => 'Réalisations', 'services' => 'Services',
            'offres' => 'Offres et formations', 'temoignages' => 'Témoignages', 'faq' => 'Questions fréquentes', 'contact' => 'Contact'],
        'entrees'  => ['montee' => 'Montée', 'chute' => 'Chute', 'cotes' => 'Des côtés', 'zoom' => 'Zoom', 'rebond' => 'Rebond', 'eventail' => 'Éventail', 'pliage' => 'Pliage', 'volet' => 'Volet', 'rideau' => 'Rideau', 'brume' => 'Brume'],
        'survols'  => ['souleve' => 'Soulevée', 'agrandit' => 'Agrandie', 'incline' => 'Inclinée', 'trait' => 'Contour', 'lueur' => 'Lueur', 'reflet' => 'Reflet'],
        'cartes'   => 12,
        'ambiances' => [
            'Élégante'  => ['effets' => ['tout' => 'rideau', 'titres' => 'volet', 'faq' => 'montee', 'contact' => 'montee'], 'survol' => ['tout' => 'trait']],
            'Dynamique' => ['effets' => ['tout' => 'rebond', 'titres' => 'cotes', 'projets' => 'eventail', 'temoignages' => 'chute'], 'survol' => ['tout' => 'incline', 'services' => 'agrandit']],
            'Cinéma'    => ['effets' => ['tout' => 'brume', 'titres' => 'zoom', 'projets' => 'volet', 'why' => 'pliage'], 'survol' => ['tout' => 'lueur', 'projets' => 'reflet']],
        ],
    ],

    'palettes' => ['#4a2c1d', '#1534d6', '#0f766e', '#15803d', '#7c3aed', '#be123c', '#c2410c', '#b8902a', '#334155', '#111827'],

    'templates' => [
        'marron' => [
            'title' => '--fd', 'body' => '--fb', 'accent' => ['#4a2c1d', '#6b442f'],
            'paper' => ['--bg', '--paper'], 'ink' => ['--ink', '--stone'],
            'sections' => ['.sec'], 'inner' => ['.in'], 'width' => 1280, 'buttons' => ['.bt', '.nav-cta', '.pm-b'],
        ],
        'clair' => [
            'title' => '--fd', 'body' => '--fb', 'accent' => ['#0b6b5f', '#0f8a7b'],
            'paper' => ['--bg', '--bg2'], 'ink' => ['--ink', '--stone'],
            'sections' => ['.sec'], 'inner' => ['.in'], 'width' => 1240, 'buttons' => ['.bt', '.nav-cta', '.pm-b'],
        ],
        'doree' => [
            'title' => '--fd', 'body' => '--fb', 'accent' => ['#b8902a', '#c9a543', '#d4b86a', '#e8d4a0'],
            'paper' => ['--cream', '--cream2', '--cream3', '--cream4'], 'ink' => ['--dark', '--dark2', '--mid', '--light', '--lighter'],
            'sections' => ['.dk-section'], 'inner' => ['.dk-inner'], 'width' => 1200, 'buttons' => ['.btn-gold', '.btn-outline-gold', '.nav-cta', '.dk-stack-btn'],
        ],
        'lima' => [
            'title' => '--fd', 'body' => '--fb', 'accent' => ['#0ae448', '#abff84'],
            'paper' => ['--bg', '--carte'], 'ink' => ['--ink', '--stone'],
            'sections' => ['.sec'], 'inner' => ['.in'], 'width' => 1280, 'buttons' => ['.bt', '.nav-cta', '.pm-b'],
        ],
        'mack' => [
            'title' => '--fh', 'body' => '--fb', 'accent' => ['#ff0022', '#ff3347', '#c40016'],
            'paper' => ['--black', '--black2', '--black3', '--black4'], 'ink' => ['--white', '--gray', '--gray2'],
            'sections' => ['.mk-section'], 'inner' => ['.mk-inner'], 'width' => 1320, 'buttons' => ['.btn-red', '.btn-outline', '.mk-nav-cta', '.mk-stack-btn', '.mk-btn'],
        ],
        'nova' => [
            'title' => '--fd', 'body' => '--ff', 'accent' => ['#8b29f0', '#b06dff'],
            'paper' => ['--bg', '--bg2', '--bg3', '--surf'], 'ink' => ['--txt', '--txt2', '--txt3'],
            'sections' => ['.section', '.orbit-section', '.lang-section'], 'inner' => ['.section-inner'], 'width' => 1200,
            'buttons' => ['.btn-dark', '.btn-outline', '.btn-submit', '.btn-faq-contact', '.nav-cta', '.pm-b'],
        ],
        'ras' => [
            'title' => '--fd', 'body' => '--fb', 'accent' => ['#5eead4', '#b8f5ea'],
            'paper' => ['--bg', '--carte'], 'ink' => ['--ink', '--stone'],
            'sections' => ['.sec'], 'inner' => ['.in'], 'width' => 1280, 'buttons' => ['.bt', '.nav-cta', '.pm-b'],
        ],
        'side' => [
            'title' => '--font-display', 'body' => '--font-ui', 'accent' => ['#6b3fa0', '#8b5cc8', '#a97de0', '#4a2b72', '#ddd0f0', '#f0e9f9'],
            'paper' => ['--off-white', '--light-gray'], 'ink' => ['--text', '--text-2', '--text-3'], 'page' => 'body,.section:not(.section-alt)',
            'sections' => ['.section'], 'inner' => ['.section-inner'], 'width' => 1200, 'buttons' => ['.btn-primary', '.btn-outline', '.nav-cta', '.pm-b'],
        ],
        'solo' => [
            'title' => '--fd', 'body' => '--fb', 'accent' => ['#5266eb', '#7b8bf5'],
            'paper' => ['--bg', '--carte'], 'ink' => ['--ink', '--stone'],
            'sections' => ['.sec'], 'inner' => ['.in'], 'width' => 1280, 'buttons' => ['.bt', '.nav-cta', '.pm-b'],
        ],
    ],
];
