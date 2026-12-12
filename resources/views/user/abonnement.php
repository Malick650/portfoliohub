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
    --text: #1a1a2c; --text-2: #4a5568; --text-3: #7c8aa0;
    --accent: #667eea; --accent-2: #764ba2;
    --grad: linear-gradient(135deg,#667eea 0%,#764ba2 100%);
    --grad-soft: linear-gradient(135deg,rgba(102,126,234,.09) 0%,rgba(118,75,162,.09) 100%);
    --border: rgba(102,126,234,.2); --border-card: rgba(15,23,42,.08);
    --sidebar-w: 256px; --header-h: 68px;
    --font-body: var(--ph-font, 'Inter', system-ui, sans-serif);
}
html { height: 100%; }
body { font-family: var(--font-body); background: var(--bg); color: var(--text); min-height: 100vh; display: flex; overflow-x: hidden; }
a { text-decoration: none; color: inherit; }
button { cursor: pointer; border: none; background: none; font-family: inherit; color: inherit; }
.main { margin-left: var(--sidebar-w); flex: 1; min-width: 0; display: flex; flex-direction: column; min-height: 100vh; padding-top: var(--header-h); }

/* Barre du haut */
.topbar { position: fixed; top: 0; left: var(--sidebar-w); right: 0; z-index: 100; height: var(--header-h); padding: 0 28px; display: flex; align-items: center; justify-content: space-between; background: rgba(244,243,255,.94); -webkit-backdrop-filter: blur(16px); backdrop-filter: blur(16px); border-bottom: 1px solid rgba(102,126,234,.1); }
.topbar-title { font-size: 1.2rem; font-weight: 650; letter-spacing: -.02em; color: var(--text); line-height: 1.1; }
.topbar-breadcrumb { margin-top: 3px; font-size: .75rem; color: var(--text-3); }
.topbar-right { display: flex; align-items: center; gap: 8px; }
.topbar-btn { position: relative; width: 40px; height: 40px; border-radius: 12px; background: var(--bg-card); border: 1px solid rgba(102,126,234,.14); display: flex; align-items: center; justify-content: center; color: var(--text-2); transition: background .15s, color .15s; }
.topbar-btn:hover { background: var(--grad-soft); color: var(--accent); }
.topbar-btn svg { width: 18px; height: 18px; }
.notif-badge { position: absolute; top: -6px; right: -6px; min-width: 18px; height: 18px; padding: 0 4px; display: flex; align-items: center; justify-content: center; background: #ef4444; color: #fff; font-size: .62rem; font-weight: 700; line-height: 1; border: 2px solid var(--bg); border-radius: 999px; pointer-events: none; }
@media (max-width: 1024px) { .topbar { left: 0; padding: 0 16px; } .main { margin-left: 0; } }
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

        <div class="ab-head">
            <h1>Mon abonnement</h1>
            <p>Gérez votre plan et accédez à toutes les fonctionnalités de <?= $__e($dynamicAppName ?? APP_NAME) ?>.</p>
        </div>

        <?php if ($__isExpired): ?>
        <div class="ab-alert ab-alert--expired" role="alert">
            <svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
            <span>Votre abonnement <strong><?= $__e($currentSub['name']) ?></strong> a expiré le <strong><?= $__e($currentSub['expires_at']) ?></strong>.</span>
            <a href="#plans-section">Renouveler maintenant &rarr;</a>
        </div>
        <?php elseif ($__isSoon): ?>
        <div class="ab-alert" role="status">
            <svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0zM12 9v4M12 17h.01"/></svg>
            <span>Votre abonnement <strong><?= $__e($currentSub['name']) ?></strong> expire dans <strong><?= (int) $daysLeft ?> jour<?= $daysLeft > 1 ? 's' : '' ?></strong>.</span>
            <a href="#plans-section">Renouveler maintenant &rarr;</a>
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
                        <p class="ab-cur-price"><?php if ((float) ($currentSub['price'] ?? 0) > 0): ?><?= $__fmt($currentSub['price']) ?> <?= $__e($currentSub['currency'] ?? 'FCFA') ?><?php if ((int) ($currentSub['duration_days'] ?? 0) > 0): ?> / <?= (int) $currentSub['duration_days'] ?> jours<?php endif; ?><?php else: ?>Gratuit<?php endif; ?></p>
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
                    <div class="ab-fact"><dt>Inclus</dt><dd><?= $__e($currentSub['description']) ?></dd></div>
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

        <section id="plans-section" aria-labelledby="plansTitle">
            <div class="ab-sec-head">
                <h2 id="plansTitle">Choisir un abonnement</h2>
                <p>Sélectionnez le plan qui correspond à vos besoins et souscrivez en un clic.</p>
            </div>

            <?php if (! empty($allPlans)): ?>
            <div class="ab-plans">
                <?php
                $totalPlans = count($allPlans);
                foreach ($allPlans as $i => $plan):
                    $planId       = (int) $plan['id'];
                    $planPrix     = (float) $plan['prix'];
                    $isCurrent    = $currentSub && ! empty($currentSub['id']) && (int) $currentSub['id'] === $planId && ($currentSub['is_active'] ?? false);
                    $isPopular    = ($planPrix > 0 && $i > 0 && $i < $totalPlans - 1);
                    $isFree       = ($planPrix == 0);
                    $isPaid       = ! $isFree;
                    $prixCreation = (float) ($plan['prix_creation_portfolio'] ?? 0);
                    $prixCv       = isset($plan['prix_creation_cv']) ? (float) $plan['prix_creation_cv'] : 500.0;
                    $devise       = $__e($plan['devise'] ?? 'FCFA');
                    $duree        = (int) ($plan['duree_jours'] ?? 0);
                    $maxPf        = (int) ($plan['nombre_portfolios_max'] ?? 0);
                    $nbModif      = (int) ($plan['nb_tentatives_modification'] ?? 0);
                    $classes      = 'ab-plan' . ($isCurrent ? ' is-current' : '') . ($isPopular && ! $isCurrent ? ' is-popular' : '');
                ?>
                <article class="<?= $classes ?>">
                    <div class="ab-plan-top">
                        <h3 class="ab-plan-name"><?= $__e($plan['nom']) ?></h3>
                        <?php if ($isCurrent): ?><span class="ab-pill">Plan actuel</span><?php elseif ($isPopular): ?><span class="ab-pill ab-pill--pop">Populaire</span><?php endif; ?>
                    </div>

                    <div class="ab-price">
                        <?php if ($planPrix > 0): ?>
                            <span class="ab-price-amt"><?= $__fmt($planPrix) ?></span><span class="ab-price-cur"><?= $devise ?></span>
                        <?php else: ?>
                            <span class="ab-price-amt">Gratuit</span>
                        <?php endif; ?>
                    </div>
                    <p class="ab-per"><?php
                        if ($isFree)            echo 'pour toujours';
                        elseif ($duree === 0)   echo 'durée illimitée';
                        elseif ($duree === 30)  echo 'par mois';
                        elseif ($duree === 365) echo 'par an';
                        else                    echo 'pour ' . $duree . ' jours';
                    ?></p>

                    <dl class="ab-kv">
                        <div><dt>Création d'un portfolio</dt>
                            <?php if ($isPaid || $prixCreation === 0.0): ?><dd class="is-free">Gratuit</dd><?php else: ?><dd><?= $__fmt($prixCreation) ?> <?= $devise ?></dd><?php endif; ?>
                        </div>
                        <div><dt>Création d'un CV</dt>
                            <?php if ($isPaid): ?><dd class="is-free">Gratuit</dd><?php else: ?><dd><?= $__fmt($prixCv) ?> <?= $devise ?></dd><?php endif; ?>
                        </div>
                    </dl>

                    <ul class="ab-feat">
                        <li><?= $maxPf === 0 ? 'Portfolios illimités' : $maxPf . ' portfolio(s)' ?></li>
                        <li>Extraction IA incluse (tous les plans)</li>
                        <li><?= $nbModif > 0 ? $nbModif . ' modification(s) CV/Portfolio' : 'Modifications CV/Portfolio illimitées' ?></li>
                        <?php if (! empty($plan['description'])): ?><li><?= $__e($plan['description']) ?></li><?php endif; ?>
                        <?php if ($isPaid): ?>
                        <li>Tous les templates inclus</li>
                        <li>Analytics avancés</li>
                        <li>Support prioritaire</li>
                        <?php endif; ?>
                    </ul>

                    <?php if ($isCurrent): ?>
                        <button type="button" class="phb phb--soft" disabled>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>Plan actuel
                        </button>
                    <?php elseif ($isFree): ?>
                        <a href="<?= $__base ?>/utilisateur/paiement/<?= $planId ?>" class="phb phb--line">Activer gratuitement</a>
                    <?php else: ?>
                        <a href="<?= $__base ?>/utilisateur/paiement/<?= $planId ?>" class="phb <?= ($isPopular || $planId == $premium_plan_id) ? 'phb--primary' : 'phb--soft' ?>">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>Souscrire
                        </a>
                    <?php endif; ?>
                </article>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
                <div class="ab-empty"><div><h2>Aucun plan disponible</h2><p>Aucun plan n'est proposé pour le moment. Revenez bientôt.</p></div></div>
            <?php endif; ?>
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
<form id="ph-logout-form" method="POST" action="<?= $__base ?>/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>
