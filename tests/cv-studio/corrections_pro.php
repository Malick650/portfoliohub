<?php
/**
 * Corrections du 20/12/2026 (D-054) : titres de section fixes dans le formulaire du portfolio, barre du haut de l'éditeur
 * comme le CV, « Mes outils » / « Aide » utilisables sur la page des portfolios, flèches des centres d'intérêt au-dessus du champ,
 * admin des modèles sobre, page « Réseau social » sobre, courriels du support envoyés après la réponse.
 * Chargé par tests/cv-studio/run.php après portfolio_formulaire.php (aucun appel réseau).
 */

group('Corrections du 20/12/2026 : formulaires, admin des modèles, réseau social, support (D-054)', function () {
    $root = dirname(__DIR__, 2);
    $lire = fn (string $f) => (string) file_get_contents($root . '/' . $f);

    $ed = $lire('resources/views/user/portfolio-editor.php');
    $js = $lire('public/js/portfolio-editor-studio.js');
    ok(str_contains($ed, 'body.pf-editor-mode .section-block-title.pfs-title{position:sticky') && str_contains($ed, 'body.pf-editor-mode .panel{overflow:clip}'), 'portfolio : titre de section fixe en haut jusqu\'à la fin de la section (comme le CV)');
    ok(str_contains($js, "sec.className = 'pfs-sec'") && str_contains($js, "classList.toggle('is-stuck'"), 'portfolio : sections regroupées pour le titre fixe, ombre quand le titre est collé');
    ok(str_contains($ed, '<span>Portfolio</span>') && str_contains($ed, 'id="pfTbName"') && str_contains($ed, 'body.pf-editor-mode .topbar-left{display:none}'), 'portfolio : barre du haut comme le CV (flèche « Portfolio », nom au centre)');
    ok(! preg_match('/\.topbar\{[^}]*position:fixed[^}]*overflow:hidden\}/', $ed), 'portfolios : la barre du haut ne coupe plus les menus « Mes outils » et « Aide »');

    $cv = $lire('resources/views/user/cv-editor.php');
    $p = strpos($cv, 'window.addInteret = function addInteret');
    $bloc = substr($cv, $p, 4000);
    ok($p !== false && strpos($bloc, 'dyn-item-header') !== false && strpos($bloc, 'dyn-item-header') < strpos($bloc, 'data-key="interet"'), 'CV : flèches des centres d\'intérêt sur une ligne au-dessus du champ');

    $adm = $lire('app/Legacy/admin_templates_index.php');
    ok(str_contains($adm, 'Palette sobre') && str_contains($adm, '.action-btn.del{background:transparent'), 'admin des modèles : palette sobre (accent unique, suppression discrète)');

    $soc = $lire('resources/views/user/social.php');
    $socl = $lire('app/Legacy/social.php');
    ok(! str_contains($soc, 'talents <span>inspirants</span> ✦') && str_contains($soc, '<h1>Réseau social</h1>'), 'réseau social : en-tête sobre');
    ok(str_contains($soc, 'class="sc-card"') && str_contains($socl, 'class=\"sc-card\"'), 'réseau social : même carte sobre côté serveur et côté navigateur');
    ok(str_contains($soc, 'id="like-btn-${c.id}"') && str_contains($soc, 'like-val-${c.id}') && str_contains($socl, 'like-val-{$id}'), 'réseau social : les « J\'aime » gardent leurs repères');
    ok(! str_contains($soc, "'❤️ Portfolio liké !'"), 'réseau social : messages sans émoji');

    $sup = $lire('app/Http/Controllers/User/SupportController.php');
    ok(str_contains($sup, '\Illuminate\Support\defer(fn () => $this->notifyAdmins(') && str_contains($sup, '\Illuminate\Support\defer(fn () => $this->notifyUserOfReplies('), 'support : courriels envoyés après la réponse (l\'envoi n\'attend plus le SMTP)');
    ok(str_contains($lire('app/Legacy/admin_support.php'), 'defer(fn () => sendAdminReplyEmailToUser(') && str_contains($lire('app/Legacy/admin_api_admin_support_messages.php'), 'defer(fn () => checkAndNotifyAdmin('), 'support (admin) : courriels envoyés après la réponse');
});
