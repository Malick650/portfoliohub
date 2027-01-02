<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<?php $__base = rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/'); $__e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); ?>
<title>Mon abonnement – <?= $__e($dynamicAppName ?? APP_NAME) ?></title>
<link rel="stylesheet" href="<?= $__base ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<link rel="stylesheet" href="<?= $__base ?>/css/ph-sidebar.css?v=<?= (int) @filemtime(public_path('css/ph-sidebar.css')) ?>">
<link rel="stylesheet" href="<?= $__base ?>/css/ph-buttons.css?v=<?= (int) @filemtime(public_path('css/ph-buttons.css')) ?>">
<link rel="stylesheet" href="<?= $__base ?>/css/user-abonnement.css?v=<?= (int) @filemtime(public_path('css/user-abonnement.css')) ?>">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
    --bg: #F4F3FF; --bg-card: #FFFFFF;
    --text: #1a1a2c; --text-2: #4a5568; --text-3: #64708a;
    --accent: #173dff; --accent-2: #1230d6;
    --grad: #173dff;
    --grad-soft: rgba(23,61,255,.09);
    --border: rgba(23,61,255,.2); --border-card: rgba(15,23,42,.08);
    --sidebar-w: 16rem; --header-h: 4.25rem;
    --font-body: var(--ph-font, 'Inter', system-ui, sans-serif);
}
html { height: 100%; }
body { font-family: var(--font-body); background: var(--bg); color: var(--text); min-height: 100vh; display: flex; overflow-x: hidden; }
a { text-decoration: none; color: inherit; }
button { cursor: pointer; border: none; background: none; font-family: inherit; color: inherit; }
.main { margin-left: var(--sidebar-w); flex: 1; min-width: 0; display: flex; flex-direction: column; min-height: 100vh; padding-top: var(--header-h); }

/* Barre du haut */
.topbar { position: fixed; top: 0; left: var(--sidebar-w); right: 0; z-index: 100; height: var(--header-h); padding: 0 1.75rem; display: flex; align-items: center; justify-content: space-between; background: rgba(244,243,255,.94); -webkit-backdrop-filter: blur(16px); backdrop-filter: blur(16px); border-bottom: 1px solid rgba(23,61,255,.1); }
.topbar-title { font-size: 1.2rem; font-weight: 600; letter-spacing: -.02em; color: var(--text); line-height: 1.1; }
.topbar-breadcrumb { margin-top: .1875rem; font-size: .875rem; color: var(--text-3); }
.topbar-right { display: flex; align-items: center; gap: .5rem; }
.topbar-btn { position: relative; width: 2.5rem; height: 2.5rem; border-radius: .75rem; background: var(--bg-card); border: 1px solid rgba(23,61,255,.14); display: flex; align-items: center; justify-content: center; color: var(--text-2); transition: background .15s, color .15s; }
.topbar-btn:hover { background: var(--grad-soft); color:var(--accent-texte, var(--accent)); }
.topbar-btn svg { width: 1.125rem; height: 1.125rem; }
.notif-badge { position: absolute; top: -.375rem; right: -.375rem; min-width: 1.125rem; height: 1.125rem; padding: 0 .25rem; display: flex; align-items: center; justify-content: center; background: #ef4444; color: #fff; font-size: .875rem; font-weight: 600; line-height: 1; border: 2px solid var(--bg); border-radius:.5rem; pointer-events: none; }
@media (max-width: 1024px) { .topbar { left: 0; padding: 0 1rem; } .main { margin-left: 0; } }
</style>
</head>
<body>
<?php
/**
 * ESPACE UTILISATEUR — Mon abonnement.
 *
 * Contrôleur : App\Http\Controllers\User\BillingPagesController@subscription
 * Variables  : menu (voir partials/sidebar.php) + $allPlans (offres), $currentSub (abonnement en cours : name, price, currency, duration_days,
 *              max_portfolios, description, is_active, expires_at, pct_used), $daysLeft, $premium_plan_id.
 * Style      : public/css/user-abonnement.css (une seule famille de couleurs : celle de la marque) + public/css/ph-buttons.css (boutons communs `.phb`).
 */
$__fmt = static fn ($n): string => number_format((float) $n, 0, ',', "\u{202F}");
$__check = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
$__isExpired = $currentSub && isset($currentSub['is_active']) && ! $currentSub['is_active'] && ! empty($currentSub['expires_at']);
$__isSoon = $currentSub && ! $__isExpired && isset($daysLeft) && $daysLeft !== null && $daysLeft > 0 && $daysLeft <= 7;
?>

<?php include resource_path('views/user/partials/sidebar.php'); ?>

<div class="main">
    <header class="topbar">
        <div>
            <div class="topbar-title">Mon abonnement</div>
            <div class="topbar-breadcrumb">Accueil &rsaquo; Abonnement</div>
        </div>
        <div class="topbar-right">
            <a href="<?= $__base ?>/utilisateur/notifications" class="topbar-btn" id="notifBtn" title="Notifications" aria-label="Notifications">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
                <span class="notif-badge" id="notifBadge"<?= ($nb_notifs_unread ?? 0) > 0 ? '' : ' style="display:none"' ?>><?= ($nb_notifs_unread ?? 0) > 99 ? '99+' : (int) ($nb_notifs_unread ?? 0) ?></span>
            </a>
        </div>
    </header>

    <main class="ab-content">

        <?php if ($__isExpired): ?>
        <div class="ab-alert ab-alert--expired" role="alert">
            <svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
            <span>Votre abonnement <strong><?= $__e($currentSub['name']) ?></strong> a expiré le <strong><?= $__e($currentSub['expires_at']) ?></strong>.</span>
            <a href="#plans-section"><?= (float) $currentSub['price'] > 0 ? 'Renouveler maintenant' : 'Choisir un abonnement' ?> &rarr;</a>
        </div>
        <?php elseif ($__isSoon): ?>
        <div class="ab-alert" role="status">
            <svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0zM12 9v4M12 17h.01"/></svg>
            <span>Votre abonnement <strong><?= $__e($currentSub['name']) ?></strong> expire dans <strong><?= (int) $daysLeft ?> jour<?= $daysLeft > 1 ? 's' : '' ?></strong>.</span>
            <a href="#plans-section"><?= (float) $currentSub['price'] > 0 ? 'Renouveler maintenant' : 'Choisir un abonnement' ?> &rarr;</a>
        </div>
        <?php endif; ?>

        <?php if ($currentSub && ! empty($currentSub['name'])): ?>
            <?php $isActive = $currentSub['is_active'] ?? true; ?>
            <section class="ab-current<?= $isActive ? '' : ' is-expired' ?>" aria-label="Votre abonnement actuel">
                <div class="ab-cur-main">
                    <span class="ab-cur-ic" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><?php if ($isActive): ?><path d="M9 12l2 2 4-4"/><?php endif; ?></svg></span>
                    <div class="ab-cur-tx">
                        <span class="ab-status<?= $isActive ? '' : ' ab-status--off' ?>"><?= $isActive ? 'Abonnement actif' : 'Abonnement expiré' ?></span>
                        <h2 class="ab-cur-name"><?= $__e($currentSub['name']) ?></h2>
                        <p class="ab-cur-price"><?php if ((float) ($currentSub['price'] ?? 0) > 0): ?><?= $__fmt($currentSub['price']) ?> <?= $__e(\App\Support\Paiement\Devises::nom($currentSub['currency'] ?? '')) ?><?php if ((int) ($currentSub['duration_days'] ?? 0) > 0): ?> / <?= (int) $currentSub['duration_days'] ?> jours<?php endif; ?><?php else: ?><?= $__e(\App\Support\Paiement\Devises::montant(0, $currentSub['currency'] ?? 'XOF')) ?><?php endif; ?></p>
                    </div>
                </div>

                <dl class="ab-facts">
                    <?php if (isset($currentSub['max_portfolios'])): ?>
                    <div class="ab-fact"><dt>Portfolios</dt><dd><?= (int) $currentSub['max_portfolios'] === 0 ? 'Illimités' : (int) $currentSub['max_portfolios'] . ' maximum' ?></dd></div>
                    <?php endif; ?>
                    <?php if (! empty($currentSub['expires_at'])): ?>
                    <div class="ab-fact"><dt><?= $isActive ? 'Expire le' : 'Expiré le' ?></dt><dd><?= $__e($currentSub['expires_at']) ?></dd></div>
                    <?php endif; ?>
                    <?php if ($isActive && $daysLeft !== null && (int) ($currentSub['duration_days'] ?? 0) > 0): ?>
                    <div class="ab-fact"><dt>Jours restants</dt><dd><?= (int) $daysLeft ?> jour<?= $daysLeft > 1 ? 's' : '' ?></dd></div>
                    <?php endif; ?>
                    <?php if (! empty($currentSub['description'])): ?>
                    <div class="ab-fact ab-fact--inclus"><dt>Inclus</dt><dd><ul>
                        <?php foreach (preg_split('/[;\r\n]+|(?<!\d),|,(?!\d)/u', (string) $currentSub['description']) as $__item): ?>
                            <?php if (trim($__item) !== ''): ?><li><?= $__e(trim($__item)) ?></li><?php endif; ?>
                        <?php endforeach; ?>
                    </ul></dd></div>
                    <?php endif; ?>
                </dl>

                <?php if ($isActive && $daysLeft !== null && (int) ($currentSub['duration_days'] ?? 0) > 0): ?>
                <div class="ab-period">
                    <div class="ab-period-row"><span>Période en cours</span><strong><?= (int) $daysLeft ?> jour<?= $daysLeft > 1 ? 's' : '' ?> restant<?= $daysLeft > 1 ? 's' : '' ?></strong><span>Fin : <?= $__e($currentSub['expires_at'] ?? '') ?></span></div>
                    <div class="ab-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) ($currentSub['pct_used'] ?? 0) ?>" aria-label="Période utilisée"><span class="ab-bar-fill" id="daysBar" data-pct="<?= (int) ($currentSub['pct_used'] ?? 0) ?>"></span></div>
                </div>
                <?php endif; ?>
            </section>
        <?php else: ?>
            <div class="ab-empty">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                <div>
                    <h2>Aucun abonnement actif</h2>
                    <p>Choisissez un plan ci-dessous pour accéder à toutes les fonctionnalités de <?= $__e($dynamicAppName ?? APP_NAME) ?>.</p>
                </div>
            </div>
        <?php endif; ?>

        <?php $__conso = \App\Services\Billing\PlanDroits::consommation(auth()->user()); ?>
        <section class="ab-conso" aria-labelledby="consoTitre">
            <div class="ab-sec-head">
                <h2 id="consoTitre">Votre consommation</h2>
                <p>Ce que vous avez utilisé, et ce que votre abonnement permet encore.</p>
            </div>
            <ul>
                <?php foreach ($__conso as [$__l, $__u, $__m, $__p]): $__plein = $__m !== null && $__u >= $__m; ?>
                <li<?= $__plein ? ' class="is-plein"' : '' ?>>
                    <span class="ab-co-l"><?= $__l ?> <small><?= $__p ?></small></span>
                    <span class="ab-co-v"><?= $__m === null ? $__u . ' <small>sans limite</small>' : ($__m === 0 ? 'Non compris' : $__u . ' <small>sur ' . $__m . '</small>') ?></span>
                    <?php if ($__m): ?><span class="ab-co-b" aria-hidden="true"><i style="width:<?= min(100, (int) round($__u / $__m * 100)) ?>%"></i></span><?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section id="plans-section" aria-labelledby="plansTitle">
            <div class="ab-sec-head">
                <h2 id="plansTitle">Choisir un abonnement</h2>
                <p>Choisissez l’offre qui vous convient.</p>
            </div>
<?php include resource_path('views/user/partials/plans-grille.php'); ?>
</section>

    </main>
</div>

<script>
// Barre de période : se remplit en douceur à l'affichage.
document.addEventListener('DOMContentLoaded', function () {
    var bar = document.getElementById('daysBar');
    if (bar) { setTimeout(function () { bar.style.width = Math.max(0, Math.min(100, parseInt(bar.dataset.pct, 10) || 0)) + '%'; }, 300); }
});
</script>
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
<?php /* Activation d'un plan gratuit : même fenêtre que les autres confirmations du site. */ ?>
<div class="modal-overlay" id="freeModal" aria-hidden="true">
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="freeTitle" aria-describedby="freeText">
        <div class="modal-icon fm-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></div>
        <div class="modal-title" id="freeTitle">Continuer avec ce plan ?</div>
        <div class="modal-sub" id="freeText">Vous allez passer au plan <strong id="freeName"></strong>, sans rien payer pour le plan lui-même. Certains services restent payants à l’unité : leurs prix sont dans la liste du plan.<?php if ($currentSub && ($currentSub['is_active'] ?? false) && (float) ($currentSub['price'] ?? 0) > 0): ?> Il remplacera votre plan <strong><?= $__e($currentSub['name']) ?></strong> en cours.<?php endif; ?></div>
        <form method="POST" action="<?= $__base ?>/utilisateur/paiement" class="modal-actions fm-actions">
            <?= csrf_field() ?>
            <input type="hidden" name="plan_id" id="freePlanId">
            <button type="button" class="phb phb--line" data-free-close>Annuler</button>
            <button type="submit" class="phb phb--primary primary">Continuer</button>
        </form>
    </div>
</div>
<style>
#freeModal{display:none;position:fixed;inset:0;z-index:9999}
#freeModal.open{display:flex}
#freeModal .modal-box{background:#fff}
#freeModal .fm-icon{background:rgba(23,61,255,.09)}
#freeModal .fm-icon svg{width:1.75rem;height:1.75rem;fill:none;stroke:#173dff;stroke-width:2.4;stroke-linecap:round;stroke-linejoin:round}
#freeModal .modal-title{color:#1a1a2c}
#freeModal .modal-sub{margin-bottom:1.5rem;overflow-wrap:anywhere}
#freeModal .fm-actions{display:flex;gap:.625rem}
#freeModal .fm-actions .phb{flex:1;min-width:0}
@media (max-width:420px){html body #freeModal .modal-box{padding:1.75rem 1.25rem!important}}
</style>
<script>
// « Activer gratuitement » ouvre la fenêtre ; ?activer=ID (lien venu d'une autre page) l'ouvre aussi.
(function () {
    var modal = document.getElementById('freeModal'), last = null;
    function open(link) {
        last = link;
        document.getElementById('freePlanId').value = link.dataset.freeId;
        document.getElementById('freeName').textContent = link.dataset.freeName;
        modal.classList.add('open'); modal.setAttribute('aria-hidden', 'false'); document.body.style.overflow = 'hidden';
        modal.querySelector('[data-free-close]').focus();
    }
    function close() {
        modal.classList.remove('open'); modal.setAttribute('aria-hidden', 'true'); document.body.style.overflow = '';
        if (last) { last.focus(); }
    }
    document.querySelectorAll('[data-free-id]').forEach(function (a) {
        a.addEventListener('click', function (e) { e.preventDefault(); open(a); });
    });
    modal.addEventListener('click', function (e) { if (e.target === modal || e.target.closest('[data-free-close]')) { close(); } });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && modal.classList.contains('open')) { close(); } });
    var wanted = new URLSearchParams(location.search).get('activer');
    var link = wanted && /^\d+$/.test(wanted) && document.querySelector('[data-free-id="' + wanted + '"]');
    if (link) { open(link); history.replaceState(null, '', location.pathname); }
})();
</script>
<form id="ph-logout-form" method="POST" action="<?= $__base ?>/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>
