<?php
/**
 * Formulaire du portfolio disposé comme celui du CV (menus ⋮, aperçu en direct à droite, sans barre latérale),
 * boutons des offres dans l'administration, mention légale des offres, recherches enregistrées seulement
 * quand la personne les demande (D-052, 19/12/2026). Chargé par tests/cv-studio/run.php après portfolios_liste.php.
 */

group('Formulaire du portfolio comme le CV, admin des offres, mention légale (D-052, 19/12/2026)', function () {
    $root = dirname(__DIR__, 2);
    $lire = fn (string $f) => (string) file_get_contents($root . '/' . $f);

    $ed = $lire('resources/views/user/portfolio-editor.php');
    $js = $lire('public/js/portfolio-editor-studio.js');
    ok(str_contains($js, 'function preparer(') && str_contains($lire('app/Legacy/pub_template_preview.php'), 'X-PH-Photo') && str_contains($lire('public/js/portfolio-scene.js'), 'window.phApres'), 'portfolio : modèles préparés avant le clic (D-119)');
    ok(str_contains($ed, '/js/portfolio-editor-studio.js') && str_contains($ed, 'window.PH_PFS'), 'portfolio : module de l\'éditeur chargé (mode éditeur)');
    ok(str_contains($ed, 'class="pf-tb-back"') && str_contains($ed, 'body.pf-editor-mode .phs'), 'portfolio : flèche « Portfolios » en haut, barre latérale masquée dans l\'éditeur (comme le CV)');
    foreach (["'Renommer la section'", "'Monter la section'", "'Descendre la section'", 'pfResetBlockOrder', 'pfs-fold'] as $m) {
        ok(str_contains($js, $m), 'menu ⋮ des sections du portfolio : ' . $m);
    }
    ok(str_contains($ed, '.st-box>.st-toggle{display:none}') && str_contains($ed, '.pfs-title .pf-mv{display:none!important}'), 'portfolio : anciens boutons « Personnaliser le titre » et « Monter / Descendre » remplacés par le menu');
    ok(str_contains($js, "'/template/' + encodeURIComponent(slug) + '/live'") && str_contains($js, 'collectLivePreviewData'), 'aperçu en direct : vrai modèle rendu avec la saisie non enregistrée');
    ok(str_contains($js, 'cle === lastSent') && str_contains($js, 'delai == null ? 90 : delai'), 'aperçu en direct : regroupé sur 90 ms et seulement si la saisie change (D-073)');
    ok(str_contains($js, "'ph_pf_preview_device'") && str_contains($js, 'data-pfs-dev'), 'aperçu en direct : Ordinateur / Téléphone mémorisé');
    ok(str_contains($ed, 'body.pfs-split .main{box-sizing:border-box;height:100vh') && str_contains($ed, 'body.pfs-split .dash-grid>:first-child{height:100%;min-height:0;overflow-y:auto'), 'portfolio : la page ne défile pas, seul le formulaire défile, l\'aperçu reste fixe (comme le CV)');
    ok(! str_contains($ed, 'accept="video/*"') && ! str_contains($ed, 'Uploader une vidéo') && str_contains($ed, 'proj-video-link') && str_contains($ed, 'temo-video-link'), 'portfolio : plus d\'envoi de fichier vidéo, seulement des liens');
    ok(str_contains($ed, '<div id="proj-video-player-${idx}"></div>'), 'portfolio : une vidéo envoyée autrefois reste affichée et peut être retirée');
    ok(str_contains($js, 'function buildModels(pane)') && str_contains($js, "'Modèles de portfolio'") && str_contains($js, "orig.classList.contains('locked')"), 'portfolio : modèles dans une barre « Modèles » sous l\'aperçu (comme le CV), modèle verrouillé par l\'ancienne action');
    ok(str_contains($ed, 'body.pf-editor-mode .form-actions{display:none!important}'), 'portfolio : plus de bouton « Enregistrer » en bas du formulaire (les boutons sont en haut)');
    ok(! str_contains($js, 'pfs-live'), 'portfolio : pas de pastille verte « en direct » (retirée du CV)');
    ok(str_contains($lire('resources/views/portfolio/templates/doree.php'), 'json_encode($PALL ?? []'), 'modèle Dorée : plus d\'erreur quand il n\'y a aucune réalisation');
    ok(str_contains($ed, 'function collectLivePreviewData()') && str_contains($ed, 'pfMoveBlock') , 'les fonctions de la page utilisées par le module existent');

    // ── admin des offres : actions en haut de la fenêtre et sous chaque annonce ──
    $ao = $lire('app/Legacy/admin_offres_emploi.php');
    ok(strpos($ao, 'id="aoDrF"') !== false && strpos($ao, 'id="aoDrF"') < strpos($ao, 'id="aoDrB"'), 'admin des offres : boutons en haut de la fenêtre de détail');
    ok(str_contains($ao, 'job-actions ao-acts'), 'admin des offres : boutons juste sous chaque annonce');

    // ── mention légale : offres trouvées sur Internet ──
    $cgu = $lire('app/Legacy/pub_cgu.php');
    $conf = $lire('app/Legacy/pub_confidentialite.php');
    $page = $lire('app/Legacy/user_offres_emploi.php');
    ok(str_contains($cgu, 'Offres d') && str_contains($cgu, 'Internet') && str_contains($cgu, 'ne demande jamais d'), 'CGU : article sur les offres collectées sur Internet');
    ok(str_contains($conf, 'Offres d') && str_contains($conf, 'sources publiques'), 'confidentialité : paragraphe sur les offres');
    ok(str_contains($page, 'class="js-legal"'), 'page des offres : mention visible renvoyant aux CGU');

    // ── recherches : seules celles demandées par la personne sont enregistrées ──
    $ctl = $lire('app/Http/Controllers/User/JobSearchController.php');
    ok(str_contains($ctl, "\$request->boolean('h') && (\$q !== '' || \$pays !== JobSearchEngine::ALL)"), 'recherches : « Pour vous » et l\'ouverture de la page ne remplissent plus « Vos recherches »');
    ok(str_contains($page, 'collect(undefined, explicit)') && str_contains($page, 'if (demande) { a.h = 1; }'), 'recherches : la chasse lancée par « Rechercher » est marquée comme demandée');
});
