<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<?php $__base = rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/'); $__e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); $__v = static fn (string $f): int => (int) @filemtime(public_path($f)); ?>
<title>Mes lettres de motivation – <?= $__e($dynamicAppName ?? APP_NAME) ?></title>
<link rel="stylesheet" href="<?= $__base ?>/css/ph-typography.css?v=<?= $__v('css/ph-typography.css') ?>">
<link rel="stylesheet" href="<?= $__base ?>/css/ph-sidebar.css?v=<?= $__v('css/ph-sidebar.css') ?>">
<link rel="stylesheet" href="<?= $__base ?>/css/ph-buttons.css?v=<?= $__v('css/ph-buttons.css') ?>">
<link rel="stylesheet" href="<?= $__base ?>/css/ph-toast.css?v=<?= $__v('css/ph-toast.css') ?>">
<link rel="stylesheet" href="<?= $__base ?>/css/cv-list.css?v=<?= $__v('css/cv-list.css') ?>">
<link rel="stylesheet" href="<?= $__base ?>/css/letter-list.css?v=<?= $__v('css/letter-list.css') ?>">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
    --bg: #F4F3FF; --bg-card: #FFFFFF;
    --text: #1a1a2c; --text-2: #4a5568; --text-3: #64708a;
    --accent: #173dff; --accent-2: #1230d6;
    --grad: #173dff;
    --grad-soft: rgba(23,61,255,.09);
    --sidebar-w: 16rem; --header-h: 4.25rem;
    --font-body: var(--ph-font, 'Inter', system-ui, sans-serif);
}
html { height: 100%; }
body { font-family: var(--font-body); background: var(--bg); color: var(--text); min-height: 100vh; display: flex; overflow-x: hidden; }
a { text-decoration: none; color: inherit; }
button { cursor: pointer; border: none; background: none; font-family: inherit; color: inherit; }
.main { margin-left: var(--sidebar-w); flex: 1; min-width: 0; display: flex; flex-direction: column; min-height: 100vh; padding-top: var(--header-h); }

/* Barre du haut (même gabarit que les autres pages de l'espace utilisateur) */
.topbar { position: fixed; top: 0; left: var(--sidebar-w); right: 0; z-index: 100; height: var(--header-h); padding: 0 1.75rem; display: flex; align-items: center; justify-content: space-between; background: rgba(244,243,255,.92); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border-bottom: 1px solid rgba(23,61,255,.12); }
.topbar-title { font-size: 1.2rem; font-weight: 600; letter-spacing:normal; color: var(--text); line-height: 1.1; }
.topbar-breadcrumb { margin-top: .1875rem; font-size: .875rem; color: var(--text-3); }
.topbar-right { display: flex; align-items: center; gap: .5rem; }
.topbar-btn { position: relative; width: 2.5rem; height: 2.5rem; border-radius:.5rem; background: var(--bg-card); border: 1px solid rgba(23,61,255,.14); display: flex; align-items: center; justify-content: center; color: var(--text-2); }
.topbar-btn:hover { background: var(--grad-soft); color:var(--accent-texte, var(--accent)); }
.topbar-btn svg { width: 1.125rem; height: 1.125rem; }
.notif-badge { position: absolute; top: -.375rem; right: -.375rem; min-width: 1.125rem; height: 1.125rem; padding: 0 .25rem; display: flex; align-items: center; justify-content: center; background: #ef4444; color: #fff; font-size: .875rem; font-weight: 600; border-radius:.5625rem; }
@media (max-width: 1024px) { .topbar { left: 0; padding: 0 1rem; } .main { margin-left: 0; } }
</style>
</head>
<body class="cv-page lt-list-page">
<?php
/**
 * ESPACE UTILISATEUR — Mes lettres de motivation (liste).
 *
 * Contrôleur : App\Http\Controllers\User\LetterController@index
 * Variables  : menu (voir partials/sidebar.php) + $userLetters, $sharedLetters, $letterMax, $limitReached, $cvChoices, $letterLangs.
 * Composants : partials/letter-list.php (liste) · partials/share-modal.php (partage) · public/js/letter/letter-list.js · docs/LETTRES.md
 */
$ph_nav_active = 'lettre';
$__boot = [
    'base' => $__base,
    'urls' => [
        'create' => $__base . '/api/utilisateur/lettres/create',
        'rename' => $__base . '/api/utilisateur/lettres/{id}/rename',
        'duplicate' => $__base . '/api/utilisateur/lettres/{id}/duplicate',
        'remove' => $__base . '/api/utilisateur/lettres/{id}/delete',
        'offers' => $__base . '/api/utilisateur/lettres/offres',
    ],
    'cvs' => array_map(static fn ($c) => ['id' => (int) $c['id'], 'label' => (string) $c['label']], (array) ($cvChoices ?? [])),
    'langs' => (array) ($letterLangs ?? ['fr' => 'Français']),
    'max' => (int) ($letterMax ?? 50),
    'autoNew' => (string) request()->query('nouvelle', '') !== '' && empty($limitReached),
];
?>

<?php include resource_path('views/user/partials/sidebar.php'); ?>

<div class="main">
    <header class="topbar">
        <div>
            <div class="topbar-title">Lettres de motivation</div>
            <div class="topbar-breadcrumb">Accueil &rsaquo; Lettres de motivation</div>
        </div>
        <div class="topbar-right">
            <a href="<?= $__base ?>/utilisateur/notifications" class="topbar-btn" id="notifBtn" title="Notifications" aria-label="Notifications">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
                <span class="notif-badge" id="notifBadge"<?= ($nb_notifs_unread ?? 0) > 0 ? '' : ' style="display:none"' ?>><?= ($nb_notifs_unread ?? 0) > 99 ? '99+' : (int) ($nb_notifs_unread ?? 0) ?></span>
            </a>
        </div>
    </header>

    <main class="lt-content">
        <?php include resource_path('views/user/partials/letter-list.php'); ?>
    </main>
</div>

<?php include resource_path('views/user/partials/share-modal.php'); ?>
<div id="toast" role="status" aria-live="polite"><span id="toastMsg"></span></div>

<script>window.PH_LETTERS = <?= json_encode($__boot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;</script>
<script src="<?= $__base ?>/js/ph-toast.js?v=<?= $__v('js/ph-toast.js') ?>"></script>
<script src="<?= $__base ?>/js/share-modal.js?v=<?= $__v('js/share-modal.js') ?>"></script>
<script src="<?= $__base ?>/js/ph-pdf.js?v=<?= $__v('js/ph-pdf.js') ?>"></script>
<script src="<?= $__base ?>/js/letter/letter-list.js?v=<?= $__v('js/letter/letter-list.js') ?>"></script>
<script>
// Pastilles en direct (cloche + « Support » du menu) : le composant du menu recopie #supportBadgeSidebar vers la version mobile.
(function () {
    function refreshBadges() {
        fetch('<?= $__base ?>/api/utilisateur/notifications/count', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                var total = d.count || 0, badge = document.getElementById('notifBadge');
                if (badge) { badge.textContent = total > 99 ? '99+' : total; badge.style.display = total > 0 ? 'flex' : 'none'; }
                var s = document.getElementById('supportBadgeSidebar'), n = d.support || 0;
                if (s) { s.textContent = n > 9 ? '9+' : n; s.style.display = n > 0 ? 'flex' : 'none'; }
            }).catch(function () {});
    }
    setInterval(function () { if (!document.hidden) refreshBadges(); }, 15000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) refreshBadges(); });
})();
</script>
<form id="ph-logout-form" method="POST" action="<?= $__base ?>/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>
