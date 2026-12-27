<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Statistiques &mdash; <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-sidebar.css?v=<?= (int) @filemtime(public_path('css/ph-sidebar.css')) ?>">
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-stats.css?v=<?= (int) @filemtime(public_path('css/ph-stats.css')) ?>">
</head>
<body>
<?php /* Page construite par public/js/ph-stats.js à partir des chiffres de App\Services\Portfolio\Statistiques (D-096). */ ?>
<!-- SIDEBAR -->
<?php include resource_path('views/user/partials/sidebar.php'); ?>

<!-- MAIN -->
<div class="main">
  <header class="topbar">
    <div class="topbar-left">
      <div>
        <div class="topbar-title">Statistiques</div>
      </div>
    </div>
    <div class="topbar-right">
      <a href="<?= BASE_PATH ?>/utilisateur/notifications" class="topbar-btn" id="notifBtn" title="Notifications">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
        <?php $total_notif = ($nb_notifs_unread ?? 0) + ($nb_support_unread ?? 0); if ($total_notif > 0): ?><span class="notif-badge" id="notifBadge"><?= $total_notif > 99 ? '99+' : $total_notif ?></span><?php else: ?><span class="notif-badge" id="notifBadge" style="display:none">0</span><?php endif; ?>
      </a>
    </div>
  </header>

  <div class="content">
    <div class="st" id="st" data-api="<?= BASE_PATH ?>/utilisateur/stats-ajax" data-base="<?= BASE_PATH ?>">
      <noscript><p class="st-note">Activez JavaScript dans votre navigateur pour voir vos statistiques.</p></noscript>
    </div>
  </div>
</div>
<script type="application/json" id="stData"><?= json_encode($stats, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= BASE_PATH ?>/js/ph-stats.js?v=<?= (int) @filemtime(public_path('js/ph-stats.js')) ?>"></script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>