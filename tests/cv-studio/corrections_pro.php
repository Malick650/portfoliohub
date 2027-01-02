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
    ok(! str_contains($soc, 'talents <span>inspirants</span> ✦') && str_contains($soc, '<div class="topbar-breadcrumb">Communauté › Réseau social</div>'), 'réseau social : en-tête sobre, titre dans la barre du haut');
    ok(str_contains($soc, 'class="sc-card"') && str_contains($socl, 'class=\"sc-card\"'), 'réseau social : même carte sobre côté serveur et côté navigateur');
    ok(str_contains($soc, 'id="like-btn-${c.id}"') && str_contains($soc, 'like-val-${c.id}') && str_contains($socl, 'like-val-{$id}'), 'réseau social : les « J\'aime » gardent leurs repères');
    ok(! str_contains($soc, "'❤️ Portfolio liké !'"), 'réseau social : messages sans émoji');

    $sup = $lire('app/Http/Controllers/User/SupportController.php');
    ok(str_contains($sup, '\Illuminate\Support\defer(fn () => $this->notifyAdmins(') && str_contains($sup, '\Illuminate\Support\defer(fn () => $this->notifyUserOfReplies('), 'support : courriels envoyés après la réponse (l\'envoi n\'attend plus le SMTP)');
    ok(str_contains($lire('app/Legacy/admin_support.php'), 'defer(fn () => sendAdminReplyEmailToUser(') && str_contains($lire('app/Legacy/admin_api_admin_support_messages.php'), 'defer(fn () => checkAndNotifyAdmin('), 'support (admin) : courriels envoyés après la réponse');
});

group('Lot du 21/12/2026 : en-tête du CV, éditeur du portfolio, réseau social, notifications, thème sombre (D-055)', function () {
    $root = dirname(__DIR__, 2);
    $lire = fn (string $f) => (string) file_get_contents($root . '/' . $f);

    $tb = $lire('public/js/cv-studio/studio.toolbar.js');
    ok(str_contains($tb, "class: 'cvs-headsize'") && str_contains($tb, '.cvopt-chips[data-cvopt-zone="perso"]'), 'CV : taille de l\'en-tête visible dans le formulaire, sous les informations personnelles');
    ok(str_contains($tb, "'bold_' + role") && str_contains($tb, "'italic_' + role"), 'CV : boutons gras et italique pour le nom, le titre et les coordonnées');
    $c = \App\Support\Cv\CvDesign::sanitize(['bold_title' => true, 'italic_name' => '1', 'bold_name' => 'oui', 'italic_contact' => false]);
    ok(($c['bold_title'] ?? null) === true && ($c['italic_name'] ?? null) === true && ! isset($c['bold_name']) && ! isset($c['italic_contact']), 'CV : gras / italique enregistrés seulement s\'ils valent vrai');
    $k = array_key_first(array_filter(config('cv_studio_templates'), fn ($t) => ! empty($t['header']['name'])));
    $css = \App\Support\Cv\CvDesign::css(['italic_name' => true], $k);
    ok($k !== null && str_contains($css, '{font-style:italic!important}'), 'CV : l\'italique du nom s\'applique au modèle');

    $sav = $lire('public/css/cv-studio.css');
    ok(str_contains($sav, '.cvsv-text{color:var(--text,#27272a)}'), 'fenêtre « CV enregistré » : couleurs lisibles en thème sombre');
    ok(str_contains($lire('app/Legacy/user_offres_emploi.php'), 'html[data-theme="dark"] .js-empty{background:#0b0b0d'), 'offres : liste et message d\'attente noirs en thème sombre');

    $js = $lire('public/js/portfolio-editor-studio.js');
    $ed = $lire('resources/views/user/portfolio-editor.php');
    ok(str_contains($js, "bouton('pfs-undo', 'Annuler'") && str_contains($js, "bouton('pfs-redo', 'Rétablir'"), 'portfolio : Annuler et Rétablir dans la barre du haut');
    ok(str_contains($js, 'Traduction automatique bientôt disponible') && str_contains($js, "['en', 'English']"), 'portfolio : bouton de langue qui liste les langues (sans traduire)');
    ok(str_contains($ed, 'body.pf-editor-mode #btnPreviewTop,body.pf-editor-mode #notifBtn{display:none!important}'), 'portfolio : plus de bouton « Prévisualiser » (aperçu en direct)');
    ok(str_contains($js, "la liste se ferme après le choix"), 'portfolio : la liste des modèles se ferme après un choix');

    $socl = $lire('app/Legacy/social.php');
    $soc = $lire('resources/views/user/social.php');
    ok(str_contains($socl, 'function social_photo(array $pf)') && str_contains($socl, "ltrim(\$p, '/')") && str_contains($soc, '$photoSrc = social_photo($pf);'), 'réseau social : photos réparées (chemin avec « / » en tête, repli sur la photo du compte)');
    ok(str_contains($socl, 'class=\"sc-skills\"') && str_contains($soc, 'class="sc-skills"'), 'réseau social : compétences sur une ligne discrète');
    ok(str_contains($soc, '.search-wrap{position:sticky'), 'réseau social : recherche fixe en haut au défilement');

    ok(str_contains($lire('resources/views/user/notifications.php'), 'class="nt-retention"') && ! str_contains($lire('app/Legacy/admin_notifications.php'), '💳'), 'notifications (utilisateur et administrateur) : pages sobres, sans émojis');
});

group('Lot du 21/12/2026 (suite) : saut de page, aperçu du portfolio sans rechargement, admin sobre (D-055)', function () {
    $root = dirname(__DIR__, 2);
    $lire = fn (string $f) => (string) file_get_contents($root . '/' . $f);
    ok(str_contains($lire('public/js/cv-studio/preview-bridge.js'), "closest('.cvx-break')") && str_contains($lire('public/js/cv-studio/studio.sections.js'), "classList.add('cvs-break-hit')"), 'CV : un clic sur un saut de page de l\'aperçu amène sa ligne dans le formulaire');
    $js = $lire('public/js/portfolio-editor-studio.js');
    ok(str_contains($js, 'function afficher(html') && str_contains($js, 'back.srcdoc = html') && ! str_contains($js, "f.target = 'pfsFrame'"), 'portfolio : aperçu en double tampon (aucun rechargement visible, défilement conservé)');
    $avec = array_values(array_map(fn ($f) => basename($f, '.php'), array_filter(glob($root . '/app/Legacy/admin_*.php'), fn ($f) => (bool) preg_match('/^(?!function ).*(adminTopbar\(.*,\s*true\)|<\?php (if \(adminCan\(.payment-history.\)\) \{ )?adminModeSwitch\(\))/m', (string) file_get_contents($f)))));
    ok($avec === ['admin_dashboard', 'admin_payment_history', 'admin_retrait'] && str_contains($lire('app/Legacy/admin_layout.php'), 'if ($showRevModeSwitch) { adminModeSwitch(); }'), 'administration : bouton Live / Sandbox sur le tableau de bord, l\'historique et les retraits seulement');
    ok(str_contains($lire('public/js/ph-volets.js'), '@media(min-width:769px){.user-list,.cp-body,.conv-list,.chat-messages{overscroll-behavior:contain}}') && str_contains($lire('app/Legacy/admin_ocean_portfolio.php'), 'html body .op-layout .user-list{overflow:visible}'), 'administration : CV & Portfolios défile sur téléphone');
    ok((bool) preg_match('/\.preview-header\{[^}]*flex-wrap:nowrap/', $lire('app/Legacy/admin_templates_index.php')) && str_contains($lire('app/Legacy/admin_templates_index.php'), '.preview-header-actions{flex:none;margin-left:auto'), 'administration : la croix de l\'aperçu reste à droite');
    ok(! str_contains($lire('app/Legacy/admin_layout.php'), 'stat-mini-icon'), 'administration : anciennes icônes de statistiques retirées');
    ok(! str_contains($lire('app/Legacy/admin_offres_emploi.php'), 'background:#fafbff'), 'administration des offres : plus de carte blanche au survol en thème sombre');
    ok(str_contains($lire('app/Legacy/social.php'), 'MediaStore::normalize($p)') && str_contains($lire('resources/views/user/social.php'), 'onerror="this.remove()"'), 'réseau social : photo d\'après le chemin enregistré, initiales si l\'image manque');
});

group('CV : sauts de page visibles quand la rubrique est repliée (D-056)', function () {
    $root = dirname(__DIR__, 2);
    $js = (string) file_get_contents($root . '/public/js/cv-studio/studio.sections.js');
    $css = (string) file_get_contents($root . '/public/css/cv-studio.css');
    ok(str_contains($js, "class: 'cvs-break-folded'") && str_contains($js, 'g.panel.insertBefore(fold, after.nextSibling)'), 'bloc des sauts de page placé sous le titre, hors du contenu replié');
    ok(str_contains($js, 'Saut de page avant « ') && str_contains($js, 'function entryName(item)'), 'chaque saut dit avant quelle entrée il se trouve');
    ok(str_contains($css, '.cvs-break-folded[hidden],.cvs-acc-open>.cvs-break-folded{display:none}'), 'bloc masqué quand la rubrique est ouverte (les lignes sont alors dans la liste)');
});
