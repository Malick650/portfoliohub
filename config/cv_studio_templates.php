<?php

/**
 * ─────────────────────────────────────────────────────────────────────────────
 *  CV STUDIO — modèles branchés au studio
 * ─────────────────────────────────────────────────────────────────────────────
 *  Une entrée par fichier de modèle (resources/views/cv/templates/<clé>.php).
 *  La clé est le nom du fichier SANS « .php ».
 *
 *  Pour chaque modèle :
 *    label     nom affiché dans l'éditeur
 *    defaults  couleurs d'ORIGINE du modèle (celles qu'affiche le sélecteur de couleurs tant que
 *              l'utilisateur n'a rien choisi) — doivent refléter les valeurs de repli des jetons
 *              « var(--cv-accent, #…) » écrites dans le fichier du modèle.
 *    pattern   sélecteur CSS de la zone de contenu qui reçoit le motif de fond
 *    swap      CSS qui INVERSE les deux colonnes (null = le modèle ne le permet pas : l'option est grisée)
 *
 *  Les valeurs d'espacement et de typographie, elles, vivent dans les modèles eux-mêmes
 *  (tokenisation : tools/cv-studio/tokenize-templates.mjs). Procédure complète : docs/CV_STUDIO.md §5.
 */

return [

    'cvclassique' => [
        'header'   => ['name' => '.hd-name', 'title' => '.hd-tit', 'contact' => '.hd-c,.civil-item'],   // tailles de l'en-tête (19/12/2026)
        'label'    => 'Classique',
        'defaults' => ['accent' => '#1a3a6c', 'ink' => '#1a202c', 'paper' => '#ffffff'],
        'pattern'  => '.main-col',
        'swap'     => '.body{grid-template-columns:270px 1fr}.main-col{order:2;border-right:0;border-left:1px solid var(--bd)}.side-col{order:1}',
    ],

    'cvgray' => [
        'header'   => ['name' => '.nm', 'title' => '.tt', 'contact' => '.s-row,.civ'],   // tailles de l'en-tête (19/12/2026)
        'label'    => 'Gris',
        'defaults' => ['accent' => '#c9707d', 'ink' => '#1f2328', 'paper' => '#ffffff'],
        'pattern'  => '.mn',
        'swap'     => '.body{grid-template-columns:1fr 300px}.sd{order:2}.sd::after{display:none}.mn{order:1;padding-left:calc(36px*var(--cv-gm,1))}',
    ],

    'cvgreen' => [
        'header'   => ['name' => '.hd-n', 'title' => '.hd-t', 'contact' => '.hd-c,.hd-i'],   // tailles de l'en-tête (19/12/2026)
        'label'    => 'Vert',
        'defaults' => ['accent' => '#1f1f1f', 'ink' => '#1f1f1f', 'paper' => '#ffffff'],
        'pattern'  => '.cv',
        'swap'     => null,
    ],

    'cvmoderne' => [
        'header'   => ['name' => '.s-name', 'title' => '.s-tit', 'contact' => '.s-row,.civ-item'],   // tailles de l'en-tête (19/12/2026)
        'label'    => 'Moderne',
        'defaults' => ['accent' => '#2563eb', 'ink' => '#0f172a', 'paper' => '#ffffff'],
        'pattern'  => '.mn',
        'swap'     => '.cv{grid-template-columns:1fr 270px}.sd{order:2}.mn{order:1}',
    ],

    'cvnavy' => [
        'header'   => ['name' => '.s-name,.mn-name', 'title' => '.s-poste,.mn-poste', 'contact' => '.ct-row'],   // tailles de l'en-tête (19/12/2026)
        'label'    => 'Marine',
        'defaults' => ['accent' => '#1d6f72', 'ink' => '#1f2d2d', 'paper' => '#ffffff'],
        'pattern'  => '.mn',
        'swap'     => '.cv{grid-template-columns:1fr 255px}.sd{order:2}.mn{order:1}',
    ],

    'cvorange' => [
        'header'   => ['name' => '.hd-n', 'title' => '.hd-t', 'contact' => '.ct-row,.civ'],   // tailles de l'en-tête (19/12/2026)
        'label'    => 'Orange',
        'defaults' => ['accent' => '#22b3a2', 'ink' => '#1d2733', 'paper' => '#ffffff'],
        'pattern'  => '.mn',
        'swap'     => '.cv{grid-template-columns:1fr 280px}.sd{order:2}.mn{order:1}',
    ],

    'cvrouge' => [
        'header'   => ['name' => '.h-name', 'title' => '.h-title', 'contact' => '.s-row,.civ-it'],   // tailles de l'en-tête (19/12/2026)
        'label'    => 'Rouge',
        'defaults' => ['accent' => '#2d3e54', 'ink' => '#1c2a3a', 'paper' => '#ffffff'],
        'pattern'  => '.mn',
        'swap'     => '.cv-body{grid-template-columns:1fr 220px}.sd{order:2;border-right:0;border-left:1px solid var(--bd)}.mn{order:1}',
    ],

    'cvteal' => [
        'header'   => ['name' => '.mn-name', 'title' => '.mn-poste', 'contact' => '.c-row,.inf-item'],   // tailles de l'en-tête (19/12/2026)
        'label'    => 'Sarcelle',
        'defaults' => ['accent' => '#4a8fa3', 'ink' => '#1e2c39', 'paper' => '#ffffff'],
        'pattern'  => '.mn-body',
        'swap'     => '.cv{grid-template-columns:1fr 255px}.sd{order:2}.mn{order:1}',
    ],

    'cvtwocol' => [
        'header'   => ['name' => '.hd-nm', 'title' => '.hd-tit', 'contact' => '.hd-c,.cv-item'],   // tailles de l'en-tête (19/12/2026)
        'label'    => 'Deux colonnes',
        'defaults' => ['accent' => '#0f766e', 'ink' => '#134e4a', 'paper' => '#ffffff'],
        'pattern'  => '.mc',
        'swap'     => '.body{grid-template-columns:260px 1fr}.mc{order:2;border-right:0;border-left:1px solid var(--bd)}.sc{order:1}',
    ],

];
