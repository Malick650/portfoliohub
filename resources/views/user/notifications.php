<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Notifications — <?= htmlspecialchars(APP_NAME) ?></title>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-sidebar.css?v=<?= (int) @filemtime(public_path('css/ph-sidebar.css')) ?>">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}

:root{
    --bg:#F4F3FF;
    --bg-card:#FFFFFF;
    --sidebar:#12112a;
    --sidebar-border:rgba(255,255,255,.04);
    --text:#1a1a2c;
    --text-2:#4a5568;
    --text-3:#64708a;
    --accent:#173dff;
    --accent-2:#1230d6;
    --grad:#173dff;
    --grad-soft:rgba(23,61,255,.09);
    --grad-green:#11998e;
    --grad-orange:#173dff;
    --grad-blue:#4facfe;
    --grad-pink:#f472b6;
    --border:rgba(23,61,255,.15);
    --border-card:rgba(0,0,0,.07);
    --shadow:0 4px 24px rgba(23,61,255,.12);
    --shadow-lg:0 20px 60px rgba(23,61,255,.2);
    --radius:16px;
    --radius-sm:10px;
    --radius-lg:24px;
    --sidebar-w:16.75rem;
    --header-h:4.25rem;
    --font-display:'Instrument Serif',Georgia,serif;
    --font-body:'Nunito',sans-serif;
    --ease:cubic-bezier(.4,0,.2,1);
    --transition:all .25s var(--ease);
}

html{height:100%}
body{font-family:var(--font-body);background:var(--bg);color:var(--text);min-height:100vh;display:flex;overflow-x:hidden}
a{text-decoration:none;color:inherit}
button{cursor:pointer;border:none;background:none;font-family:var(--font-body)}
::-webkit-scrollbar{width:.25rem}
::-webkit-scrollbar-thumb{background:rgba(23,61,255,.2);border-radius:10px}

/* ═══════════════════════════════════════════
   SIDEBAR (identique dashboard)
═══════════════════════════════════════════ */










































/* ═══════════════════════════════════════════
   MAIN
═══════════════════════════════════════════ */
.main{margin-left:var(--sidebar-w);flex:1;min-width:0;display:flex;flex-direction:column;min-height:100vh;padding-top:var(--header-h);}

.topbar{
    height:var(--header-h);background:rgba(244,243,255,.94);
    backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);
    border-bottom:1px solid rgba(23,61,255,.1);
    display:flex;align-items:center;justify-content:space-between;
    padding:0 2rem;position: fixed; top: 0; left: var(--sidebar-w); right: 0;z-index:100;
}
.topbar-left{display:flex;align-items:center;gap:.875rem}
.topbar-title{font-family:var(--font-display);font-size:1.2rem;font-weight:400;color:var(--text);line-height:1}
.topbar-breadcrumb{font-size:.875rem;color:var(--text-3);margin-top:.1875rem}
.topbar-right{display:flex;align-items:center;gap:.5rem}
.topbar-btn{width:2.5rem;height:2.5rem;border-radius:.6875rem;background:var(--bg-card);border:1px solid rgba(23,61,255,.12);display:flex;align-items:center;justify-content:center;color:var(--text-2);transition:var(--transition);text-decoration:none;cursor:pointer;position:relative}
.topbar-btn:hover{background:var(--grad-soft);border-color:var(--border);color:var(--accent-texte, var(--accent))}
.notif-badge{position:absolute;top:-.375rem;right:-.375rem;min-width:1.125rem;height:1.125rem;background:#ef4444;color:#fff;font-size:.875rem;font-weight:600;border-radius:.5rem;padding:0 .25rem;display:flex;align-items:center;justify-content:center;border:2px solid var(--bg);line-height:1;box-sizing:border-box;white-space:nowrap;pointer-events:none}
.topbar-btn svg{width:1.125rem;height:1.125rem;stroke:currentColor;fill:none;stroke-width:2}



.content{padding:1.75rem 2rem;flex:1}

/* ═══════════════════════════════════════════
   SUMMARY CARDS — toujours 3 colonnes
═══════════════════════════════════════════ */
.notif-summary{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:.875rem;
    margin-bottom:1.625rem;
}

/* ═══════════════════════════════════════════
   TABS
═══════════════════════════════════════════ */
.notif-tabs{display:flex;gap:.25rem;background:var(--bg-card);border:1px solid var(--border-card);border-radius:.875rem;padding:.25rem;margin-bottom:1.375rem;width:fit-content}
.notif-tab{padding:.5625rem 1.25rem;border-radius:.625rem;font-family:var(--font-display);font-size:.875rem;font-weight:600;color:var(--text-3);transition:var(--transition);cursor:pointer;display:flex;align-items:center;gap:.4375rem;border:none;background:none}
.notif-tab svg{width:.875rem;height:.875rem;stroke:currentColor;fill:none;flex-shrink:0}
.notif-tab:hover{background:var(--grad-soft);color:var(--accent-texte, var(--accent))}
.notif-tab.active{background:var(--grad);color:#fff;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.notif-tab .tab-count{font-size:.875rem;font-weight:600;padding:.125rem .4375rem;border-radius:3.125rem;background:rgba(255,255,255,.2)}
.notif-tab:not(.active) .tab-count{background:rgba(23,61,255,.1);color:var(--accent-texte, var(--accent))}
.notif-tab-panel{display:none}
.notif-tab-panel.active{display:block}
.panel-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:.875rem}
.btn-clear-history{display:inline-flex;align-items:center;gap:.375rem;background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.2);color:#ef4444;font-size:.875rem;font-weight:600;padding:.4375rem .875rem;border-radius:.5rem;cursor:pointer;transition:var(--transition);white-space:nowrap}
.btn-clear-history:hover{background:rgba(239,68,68,.15);border-color:rgba(239,68,68,.4);transform:none}
.btn-clear-history svg{width:.8125rem;height:.8125rem;stroke:currentColor;fill:none;flex-shrink:0}
.modal-clear{display:none;position:fixed;inset:0;z-index:500;background:rgba(18,17,42,.6);backdrop-filter:blur(4px);align-items:center;justify-content:center}
.modal-clear.open{display:flex}
.modal-clear-box{background:var(--bg-card);border:1px solid var(--border-card);border-radius:1.25rem;padding:2rem 1.75rem;max-width:25rem;width:calc(100% - 2.5rem);box-shadow:0 24px 60px rgba(0,0,0,.3);text-align:center}
.modal-clear-icon{width:3.25rem;height:3.25rem;background:rgba(239,68,68,.1);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem}
.modal-clear-icon svg{width:1.5rem;height:1.5rem;stroke:#ef4444;fill:none}
.modal-clear-box h3{font-size:1.05rem;font-weight:600;color:var(--text);margin-bottom:.5rem}
.modal-clear-box p{font-size:.875rem;color:var(--text-2);margin-bottom:1.5rem;line-height:1.6}
.modal-clear-actions{display:flex;gap:.625rem;justify-content:center}
.btn-cancel-clear{padding:.625rem 1.375rem;border-radius:.5rem;font-size:.875rem;font-weight:600;border:1px solid var(--border-card);background:transparent;color:var(--text-2);cursor:pointer;transition:var(--transition)}
.btn-cancel-clear:hover{background:var(--bg)}
.btn-confirm-clear{padding:.625rem 1.375rem;border-radius:.5rem;font-size:.875rem;font-weight:600;border:none;background:#ef4444;color:#fff;cursor:pointer;transition:var(--transition);box-shadow:0 1px 2px rgba(16,24,40,.08)}
.btn-confirm-clear:hover{transform:none;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.btn-confirm-clear:disabled{opacity:.6;cursor:not-allowed;transform:none}

/* ═══════════════════════════════════════════
   NOTIFICATION LIST
═══════════════════════════════════════════ */
.notif-list{display:flex;flex-direction:column;gap:.625rem}
.notif-item{display:flex;align-items:center;gap:.875rem;padding:.875rem 1.125rem;background:var(--bg-card);border:1px solid var(--border-card);border-radius:var(--radius);transition:var(--transition);position:relative;cursor:pointer}
.notif-item:hover{border-color:rgba(23,61,255,.2);box-shadow:0 1px 2px rgba(16,24,40,.08);transform:translateX(3px)}
.notif-item.unread{border-color:rgba(23,61,255,.25);background:rgba(23,61,255,.04)}
.notif-item.unread::before{content:'';position:absolute;left:0;top:20%;height:60%;width:.1875rem;background:var(--grad);border-radius:0 .1875rem .1875rem 0}
.notif-avatar{width:2.75rem;height:2.75rem;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:600;font-size:.875rem;color:#fff;flex-shrink:0;overflow:hidden;box-shadow:0 3px 10px rgba(0,0,0,.12);position:relative}
.notif-avatar img{width:100%;height:100%;object-fit:cover}
.notif-avatar.like-av{background:var(--grad-pink)}
.notif-avatar.visit-av{background:var(--grad)}
.notif-icon-badge{position:absolute;bottom:-.125rem;right:-.125rem;width:1.125rem;height:1.125rem;border-radius:50%;border:2px solid #fff;display:flex;align-items:center;justify-content:center;font-size:.875rem}
.notif-icon-badge.like{background:#ec4899}
.notif-icon-badge.visit{background:var(--accent)}
.notif-body{flex:1;min-width:0}
.notif-body h4{font-size:.875rem;font-weight:600;color:var(--text);margin-bottom:.1875rem;display:flex;align-items:center;flex-wrap:wrap;gap:.3125rem}
.pf-name-tag{font-size:.875rem;font-weight:600;color:var(--accent-texte, var(--accent));background:rgba(23,61,255,.08);padding:.125rem .5rem;border-radius:.5rem;border:1px solid rgba(23,61,255,.15);white-space:nowrap}
.notif-body p{font-size:.875rem;color:var(--text-3);line-height:1.5}
.notif-link{color:var(--accent-texte, var(--accent));font-size:.875rem;font-weight:600;text-decoration:underline;margin-top:.25rem;display:inline-block}
.notif-link:hover{color:var(--accent-2)}
.notif-time{font-size:.875rem;color:var(--text-3);white-space:nowrap;background:var(--bg);padding:.1875rem .5625rem;border-radius:.5rem;border:1px solid var(--border-card);flex-shrink:0}
.notif-pf-thumb{width:40px;height:40px;border-radius:10px;overflow:hidden;flex-shrink:0;background:var(--grad);display:flex;align-items:center;justify-content:center;font-size:.875rem;font-weight:600;color:#fff}
.notif-pf-thumb img{width:100%;height:100%;object-fit:cover}

.visit-chips{display:flex;flex-wrap:wrap;gap:.25rem;margin-top:.3125rem;margin-bottom:.25rem}
.vchip{display:inline-flex;align-items:center;gap:.1875rem;font-size:.875rem;border-radius:.5rem;padding:.125rem .5rem;font-weight:600;white-space:nowrap}
.vchip-loc{background:rgba(23,61,255,.10);color:var(--accent-texte, var(--accent))}
.vchip-device{background:rgba(23,61,255,.07);color:var(--accent-2)}
.vchip-browser{background:rgba(16,185,129,.08);color:#059669}
.vchip-os{background:rgba(245,158,11,.08);color:#b45309}
.vchip-src{background:rgba(23,61,255,.08);color:var(--accent-texte, #173dff)}
.vchip-isp{background:rgba(156,163,175,.10);color:var(--text-2)}
.vchip svg{flex-shrink:0}
.device-chip{display:inline-flex;align-items:center;gap:.25rem;font-size:.875rem;background:rgba(23,61,255,.1);color:var(--accent-texte, var(--accent));border-radius:.5rem;padding:.125rem .4375rem;font-weight:600}
.device-chip svg{width:.5625rem;height:.5625rem}
.country-chip{display:inline-flex;align-items:center;gap:.25rem;font-size:.875rem;background:rgba(23,61,255,.08);color:var(--accent-texte, var(--accent));border-radius:.5rem;padding:.125rem .4375rem;font-weight:600}

.notif-empty{text-align:center;padding:3rem 1.5rem;background:var(--bg-card);border:2px dashed rgba(23,61,255,.15);border-radius:var(--radius-lg)}
.notif-empty-icon{width:4.375rem;height:4.375rem;border-radius:1.25rem;background:var(--grad-soft);display:flex;align-items:center;justify-content:center;margin:0 auto 1rem}
.notif-empty-icon svg{width:1.875rem;height:1.875rem;stroke:var(--accent);fill:none;opacity:.6}
.notif-empty h3{font-family:var(--font-display);font-size:1rem;font-weight:400;color:var(--text);margin-bottom:.375rem}
.notif-empty p{font-size:.875rem;color:var(--text-3);line-height:1.6}

/* ═══════════════════════════════════════════
   LOGOUT MODAL
═══════════════════════════════════════════ */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(18,17,42,.6);backdrop-filter:blur(5px);z-index:9999;align-items:center;justify-content:center}
.modal-overlay.open{display:flex;animation:fadeIn .2s ease}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
.modal-box{background:var(--bg-card);border-radius:var(--radius-lg);padding:2.25rem 2rem;max-width:25rem;width:calc(100% - 2rem);text-align:center;box-shadow:var(--shadow-lg);animation:popUp .25s ease}
@keyframes popUp{from{transform:translateY(16px);opacity:0}to{transform:translateY(0);opacity:1}}
.modal-icon{width:3.75rem;height:3.75rem;border-radius:1.125rem;background:rgba(220,38,38,.08);display:flex;align-items:center;justify-content:center;margin:0 auto 1.125rem}
.modal-icon svg{width:1.625rem;height:1.625rem;stroke:#dc2626;fill:none}
.modal-title{font-family:var(--font-display);font-size:1.4rem;font-weight:600;color:var(--text);margin-bottom:.5rem}
.modal-sub{font-size:.88rem;color:var(--text-3);line-height:1.65;margin-bottom:1.5rem}
.modal-actions{display:flex;gap:.625rem}
.btn-sm{display:inline-flex;align-items:center;gap:.375rem;padding:.5rem 1rem;border-radius:.5rem;font-size:.875rem;font-weight:600;transition:var(--transition);text-decoration:none;cursor:pointer;border:none;white-space:nowrap;font-family:var(--font-body)}
.btn-sm.outline{background:var(--bg-card);border:1.5px solid var(--border-card);color:var(--text-2)}
.btn-sm.outline:hover{border-color:rgba(23,61,255,.3);color:var(--accent-texte, var(--accent))}
.btn-sm.danger{background:#dc2626;color:#fff}
.btn-sm.danger:hover{background:#b91c1c}
.modal-actions .btn-sm{flex:1;justify-content:center}




/* ═══════════════════════════════════════════
   RESPONSIVE
═══════════════════════════════════════════ */
@media(max-width:1024px){.topbar{left:0;right:0;}
    
    
    .main{margin-left:0}
    
    .content{padding:1.375rem 1.125rem}
    .topbar{padding:0 1.125rem}
}

/* Sur tablette : summary en 3 colonnes compactes */
@media(max-width:900px){
    .notif-summary{gap:.625rem}
}

/* Mobile : summary toujours sur 1 ligne (3 colonnes) mais très compact */
@media(max-width:640px){
    .content{padding:.875rem .75rem}
    .topbar{padding:0 .75rem}
    /* On garde 3 colonnes mais on adapte */
    .notif-summary{grid-template-columns:repeat(3,1fr);gap:.5rem}
    .notif-tabs{width:100%}
    .notif-tab{flex:1;justify-content:center;padding:.5625rem .625rem;font-size:.875rem}
    .notif-item{padding:.75rem .875rem;gap:.625rem}
    .notif-pf-thumb{display:none}
    .notif-time{display:none}
    .notif-body p{margin-top:.1875rem}
    .notif-avatar{width:2.375rem;height:2.375rem}
}

@media(max-width:380px){
    .notif-summary{gap:.375rem}
}/* ── Page sobre (21/12/2026, D-055) : une seule couleur d'accent, icônes neutres, pas de dégradés ── */
.nt-retention{display:flex;align-items:center;gap:.625rem;margin-bottom:1.125rem;padding:.625rem .875rem;border:1px solid var(--border-card,#e5e7eb);border-radius:.5rem;color:var(--text-2,#6b7280);font-size:.875rem;line-height:1.45}
.nt-retention strong{color:var(--text);font-weight:600}
.notif-tab.active{background:#173dff!important;box-shadow:none}
.notif-tab:not(.active) .tab-count{background:rgba(127,127,127,.12);color:var(--text-2,#6b7280)}
.notif-item:hover{transform:none;border-color:rgba(127,127,127,.35);box-shadow:none}
.notif-item.unread{border-color:var(--border-card);background:rgba(23,61,255,.04)}
.notif-item.unread::before{background:#173dff}
.notif-avatar,.notif-avatar.like-av,.notif-avatar.visit-av{background:rgba(127,127,127,.14)!important;color:var(--text)!important;box-shadow:none!important}
.notif-icon-badge{border-color:var(--bg-card,#fff)}
.notif-icon-badge.like{background:#e11d48}.notif-icon-badge.visit{background:#173dff}
.pf-name-tag{color:var(--text-2,#6b7280);background:transparent;border-color:var(--border-card,#e5e7eb)}
.notif-pf-thumb{background:rgba(127,127,127,.14)!important;color:var(--text-2,#6b7280)!important}
.vchip,.vchip-loc,.vchip-device,.vchip-browser,.vchip-os,.vchip-src,.vchip-isp{background:transparent!important;border:1px solid var(--border-card,#e5e7eb);color:var(--text-2,#6b7280)!important;font-weight:500}
.notif-empty-icon{background:rgba(127,127,127,.1)!important;border-radius:.875rem}
.notif-empty-icon svg{stroke:var(--text-2,#6b7280)!important;opacity:1}
/* ── Lisibilité : textes plus épais et un peu plus grands ── */
html body .notif-body h4{font-size:.9375rem;font-weight:600;line-height:1.4}
html body .notif-body p{font-size:.875rem;font-weight:500;color:var(--text-2,#4a5568)}
html body .pf-name-tag{font-size:.875rem;font-weight:600}
html body .notif-link{font-size:.875rem;font-weight:600}
html body .notif-time{font-size:.875rem!important;font-weight:600!important;color:var(--text-2,#4a5568)}
html body :is(.vchip,.device-chip,.country-chip){font-size:.875rem;font-weight:600}
html body .nt-retention{font-size:.875rem;font-weight:500}
html body :is(.notif-tab,.btn-clear-history){font-size:.875rem;font-weight:600}
html body .notif-tab-panel .panel-header span{font-size:.875rem!important;color:var(--text-2,#4a5568)!important}
html body .content{font-weight:500}
</style>
<style>
/* Onglets : ils restent fixés sous la barre du haut pendant le défilement. */
.nt-barre{display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap;margin-bottom:1.375rem;position:sticky;top:var(--header-h);z-index:40;background:var(--bg)}
@media(max-width:760px){.nt-barre{display:contents}.nt-barre .notif-tabs{position:sticky;top:var(--header-h);z-index:40;width:100%;margin-bottom:.75rem!important;background:var(--bg)!important}.nt-barre .btn-clear-history{display:flex;width:fit-content;margin:0 0 1rem auto}}
</style>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-notifs.css?v=<?= (int) @filemtime(public_path('css/ph-notifs.css')) ?>">
</head>
<body>

<script>

function openLogoutModal(){var m=document.getElementById("logoutModal");if(m)m.classList.add("open");}
function closeLogoutModal(){var m=document.getElementById("logoutModal");if(m)m.classList.remove("open");}
</script>
<!-- LOGOUT MODAL -->
<div class="modal-overlay" id="logoutModal">
    <div class="modal-box">
        <div class="modal-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" y1="12" x2="9" y2="12"/>
            </svg>
        </div>
        <div class="modal-title">Se déconnecter ?</div>
        <div class="modal-sub">Vous allez quitter votre espace. Toutes vos données sont sauvegardées automatiquement.</div>
        <div class="modal-actions">
            <button class="btn-sm outline" onclick="closeLogoutModal()">Annuler</button>
            <a href="#" onclick="document.getElementById('ph-logout-form').submit();return false" class="btn-sm danger">Se déconnecter</a>
        </div>
    </div>
</div>


<!-- ═══════════════════════ SIDEBAR ═══════════════════════ -->
<?php include resource_path('views/user/partials/sidebar.php'); ?>

<!-- ═══════════════════════ MAIN ═══════════════════════ -->
<div class="main">
    <header class="topbar">
        <div class="topbar-left">
            <div>
                <div class="topbar-title">Notifications</div>
                <div class="topbar-breadcrumb">Accueil &rsaquo; Notifications</div>
            </div>
        </div>
        <div class="topbar-right">
            <a href="<?= BASE_PATH ?>/utilisateur/notifications" class="topbar-btn" id="notifBtn" title="Notifications" style="position:relative;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                    <path d="M13.73 21a2 2 0 01-3.46 0"/>
                </svg>
                <?php $total_notif_tp = ($nb_notifs_unread ?? 0) + ($nb_support_unread ?? 0); if ($total_notif_tp > 0): ?>
                    <span class="notif-badge" id="notifBadge"><?= $total_notif_tp > 99 ? '99+' : $total_notif_tp ?></span>
                <?php else: ?>
                    <span class="notif-badge" id="notifBadge" style="display:none">0</span>
                <?php endif; ?>
            </a>
        </div>
    </header>

    <div class="content">
        <?php if (! empty($paiementNotifs)): ?>
        <section class="nf-pay" data-url="<?= BASE_PATH ?>/api/utilisateur/notifications/paiement/masquer">
            <h2>Mes paiements</h2>
            <?php foreach (array_slice($paiementNotifs, 0, 10) as $pn): ?>
            <div class="nf-item<?= $pn['ok'] ? '' : ' ko' ?>">
                <?= htmlspecialchars($pn['texte']) ?>
                <small><?= \App\Support\Heure::date('d/m/Y à H:i', strtotime($pn['date'])) ?></small>
                <?php if (! $pn['ok']): ?><a class="nf-btn" href="<?= htmlspecialchars(BASE_PATH . $pn['url']) ?>">Relancer le paiement</a><?php endif; ?>
                <button type="button" class="nf-x" data-id="<?= htmlspecialchars($pn['cle']) ?>" aria-label="Retirer cette notification">&times;</button>
            </div>
            <?php endforeach; ?>
        </section>
        <?php endif; ?>

        <!-- SUMMARY CARDS — 3 colonnes même sur mobile -->
        <div class="notif-summary">
            <div class="summary-card ph-kpi ph-ok">
                <div style="min-width:0">
                    <div class="summary-val ph-v"><?= number_format($nb_notifs_total_count + $nb_visits_total + $nb_cv_visits_total, 0, ',', ' ') ?></div>
                    <div class="summary-lbl ph-l">Total notifs</div>
                </div>
            </div>
            <div class="summary-card ph-kpi ph-ok">
                <div style="min-width:0">
                    <div class="summary-val ph-v"><?= $nb_likes_total ?></div>
                    <div class="summary-lbl ph-l">Likes reçus</div>
                </div>
            </div>
            <div class="summary-card ph-kpi ph-ok">
                <div style="min-width:0">
                    <div class="summary-val ph-v"><?= number_format($nb_visits_total + $nb_cv_visits_total, 0, ',', ' ') ?></div>
                    <div class="summary-lbl ph-l">Visites totales</div>
                </div>
            </div>
        </div>

        <!-- BANNIÈRE INFO 30 JOURS -->
        <div class="nt-retention">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16" style="flex-shrink:0"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span>
                Les notifications sont conservées <strong>30&nbsp;jours</strong>, puis supprimées automatiquement.
            </span>
        </div>

        <!-- TABS + BOUTONS SUPPRIMER -->
        <div class="api-tabs">
                <button class="api-tab active" onclick="switchTab('likes', this)">
                    Notifications
                </button>
                <button class="api-tab" onclick="switchTab('visites', this)">
                    Portfolios
                </button>
                <button class="api-tab" onclick="switchTab('visites-cv', this)">
                    CV
                </button>
            </div>
        <div class="nf-actions">
            <button type="button" class="nf-btn danger" id="btnClearActive" onclick="clearActiveTab()">
                <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg>
                Supprimer l'historique
            </button>
        </div>

        <!-- Panel LIKES -->
        <div class="notif-tab-panel active" id="panel-likes">
            <div class="panel-header">
                <span style="font-size:.875rem;color:var(--text-3);font-weight:600"><?= count($notifications) ?> notification<?= count($notifications) > 1 ? 's' : '' ?></span>
            </div>
            <div class="notif-list" id="list-notifs">
                <?php if (empty($notifications)): ?>
                <div class="notif-empty">
                    <div class="notif-empty-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg></div>
                    <h3>Aucun like pour l'instant</h3>
                    <p>Lorsque quelqu'un aimera votre portfolio, vous le verrez ici.</p>
                </div>
                <?php else: foreach ($notifications as $notif):
                    $notifType = $notif['type'] ?? 'like';
                    $pfName    = trim(($notif['pf_prenom'] ?? '') . ' ' . ($notif['pf_nom'] ?? '')) ?: 'Portfolio';
                    $fromName  = $notif['from_name'] ?? 'Un utilisateur';
                    $fromIni   = mb_strtoupper(mb_substr($fromName, 0, 1));
                    $pfThumb   = mb_strtoupper(mb_substr($notif['pf_prenom'] ?? 'P', 0, 1) . mb_substr($notif['pf_nom'] ?? 'H', 0, 1));
                    $meta      = json_decode($notif['meta'] ?? '{}', true) ?? [];
                ?>
                <div class="notif-item <?= in_array((int)$notif['id'], $unreadIdsBeforeVisit, true) ? 'unread' : '' ?>" onclick="this.classList.remove('unread')">
                    <?php if (in_array($notifType, ['payment','payment_cv','payment_subscription'])): ?>
                        <!-- Notification paiement -->
                        <div class="notif-avatar" style="background:#06d6a0">
                            <?= ico('carte', '1.4rem') ?>
                            <span class="notif-icon-badge" style="background:#06d6a0"><?= ico('ok', '.7rem') ?></span>
                        </div>
                        <div class="notif-body">
                            <h4>Paiement confirmé</h4>
                            <?php if ($notifType === 'payment'): ?>
                                <p>Votre portfolio a été publié avec succès !</p>
                            <?php elseif ($notifType === 'payment_cv'): ?>
                                <p>Votre CV a été enregistré avec succès !</p>
                            <?php elseif ($notifType === 'payment_subscription'): ?>
                                <p>Votre abonnement a été activé avec succès !</p>
                            <?php endif; ?>
                        </div>
                    <?php elseif ($notifType === 'visit'): ?>
                        <!-- Notification visite portfolio -->
                        <?php
                            $metaV  = json_decode($notif['meta'] ?? '{}', true) ?? [];
                            $devV   = $metaV['device'] ?? 'desktop';
                            $devIcoV = match($devV) {
                                'mobile' => ico('telephone'),
                                'tablet' => ico('tablette'),
                                default  => ico('ordinateur'),
                            };
                            $pfNameV = trim(($notif['pf_prenom'] ?? '') . ' ' . ($notif['pf_nom'] ?? '')) ?: ($metaV['slug'] ?? 'votre portfolio');
                        ?>
                        <div class="notif-avatar visit-av" style="background:#4facfe;display:flex;align-items:center;justify-content:center;position:relative;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" style="width:1.125rem;height:1.125rem"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <span class="notif-icon-badge visit" style="font-size:.875rem;line-height:1"><?= $devIcoV ?></span>
                        </div>
                        <div class="notif-body">
                            <h4>Nouvelle visite sur <span class="pf-name-tag"><?= htmlspecialchars($pfNameV) ?></span></h4>
                            <p><?= ucfirst($devV) ?> · <?= htmlspecialchars($metaV['ip'] ?? '') ?></p>
                            <?php if (!empty($notif['slug'])): ?>
                            <a href="<?= BASE_PATH ?>/portfolio/<?= urlencode($notif['slug']) ?>" class="notif-link" target="_blank">Voir le portfolio →</a>
                            <?php endif; ?>
                        </div>
                    <?php elseif ($notifType === 'cv_visit'): ?>
                        <!-- Notification visite CV -->
                        <?php
                            $metaCV  = json_decode($notif['meta'] ?? '{}', true) ?? [];
                            $devCV   = $metaCV['device'] ?? 'desktop';
                            $devIcoCV = match($devCV) {
                                'mobile' => ico('telephone'),
                                'tablet' => ico('tablette'),
                                default  => ico('ordinateur'),
                            };
                            $cvNameNotif = $metaCV['cv_nom'] ?? 'votre CV';
                            $cvSlugNotif = $metaCV['cv_slug'] ?? '';
                            $cvLieuNotif = trim(implode(', ', array_filter([$metaCV['ville'] ?? '', $metaCV['pays'] ?? ''])));
                        ?>
                        <div class="notif-avatar" style="background:#173dff;display:flex;align-items:center;justify-content:center;position:relative;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" style="width:1.125rem;height:1.125rem"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                            <span class="notif-icon-badge visit" style="font-size:.875rem;line-height:1"><?= $devIcoCV ?></span>
                        </div>
                        <div class="notif-body">
                            <h4>Nouvelle visite sur le CV <span class="pf-name-tag"><?= htmlspecialchars($cvNameNotif) ?></span></h4>
                            <p><?= ucfirst($devCV) ?><?= $cvLieuNotif ? ' · ' . htmlspecialchars($cvLieuNotif) : '' ?></p>
                            <?php if ($cvSlugNotif): ?>
                            <a href="<?= BASE_PATH ?>/cv/<?= urlencode($cvSlugNotif) ?>" class="notif-link" target="_blank">Voir le CV →</a>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <!-- Notification like (défaut) -->
                        <div class="notif-avatar like-av">
                            <?php if (!empty($notif['from_avatar'])): ?>
                                <img src="<?= htmlspecialchars($notif['from_avatar']) ?>" alt="">
                            <?php else: ?>
                                <?= htmlspecialchars($fromIni) ?>
                            <?php endif; ?>
                            <span class="notif-icon-badge like" style="display:flex;align-items:center;justify-content:center;font-size:.875rem">
                                <svg viewBox="0 0 24 24" fill="#fff" stroke="#fff" stroke-width="1" style="width:.5625rem;height:.5625rem"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>
                            </span>
                        </div>
                        <div class="notif-body">
                            <h4>
                                <?= htmlspecialchars($fromName) ?> a aimé
                                <?php if (!empty($notif['slug'])): ?>
                                <span class="pf-name-tag"><?= htmlspecialchars($pfName) ?></span>
                                <?php endif; ?>
                            </h4>
                            <p>Votre portfolio a reçu un nouveau like</p>
                            <?php if (!empty($notif['slug'])): ?>
                            <a href="<?= BASE_PATH ?>/portfolio/<?= urlencode($notif['slug']) ?>" class="notif-link" target="_blank">Voir le portfolio →</a>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($notif['slug'])): ?>
                        <div class="notif-pf-thumb">
                            <?php if (!empty($notif['pf_photo']) && file_exists(ph_public_file($notif['pf_photo']))): ?>
                                <img src="<?= BASE_PATH ?>/<?= htmlspecialchars($notif['pf_photo']) ?>" alt="">
                            <?php else: ?>
                                <?= htmlspecialchars($pfThumb) ?>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>
                    <div class="notif-time"><?= timeAgo2(date('Y-m-d H:i:s', \App\Support\Heure::base((string) $notif['created_at']))) ?></div>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

        <!-- Panel VISITES -->
        <div class="notif-tab-panel" id="panel-visites">
            <div class="panel-header">
                <span style="font-size:.875rem;color:var(--text-3);font-weight:600"><?= number_format($nb_visits_total, 0, ',', ' ') ?> visite<?= $nb_visits_total > 1 ? 's' : '' ?> enregistrée<?= $nb_visits_total > 1 ? 's' : '' ?></span>
            </div>
            <div class="notif-list" id="list-visites">
                <?php if (empty($recent_visits)): ?>
                <div class="notif-empty">
                    <div class="notif-empty-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></div>
                    <h3>Aucune visite enregistrée</h3>
                    <p>Les visites de vos portfolios apparaîtront ici en temps réel.</p>
                </div>
                <?php else: foreach ($recent_visits as $visit):
                    $pfName  = trim(($visit['prenom'] ?? '') . ' ' . ($visit['nom'] ?? '')) ?: ($visit['slug'] ?? 'Portfolio');
                    $lieu    = array_filter([$visit['ville'] ?? '', $visit['pays_nom'] ?? '']);
                    $lieuStr = implode(', ', $lieu) ?: 'Localisation inconnue';
                    $device  = ucfirst($visit['device_type'] ?? 'desktop');
                    $pfThumb = mb_strtoupper(mb_substr($visit['prenom'] ?? 'P', 0, 1) . mb_substr($visit['nom'] ?? 'H', 0, 1));
                    $nav     = $visit['navigateur'] ?? '';
                    $navVer  = $visit['browser_version'] ?? '';
                    $os      = $visit['os'] ?? '';
                    $osVer   = $visit['os_version'] ?? '';
                    $phone   = $visit['phone_model'] ?? '';
                    $isp     = $visit['isp'] ?? '';
                    $org     = $visit['organisation'] ?? '';
                    $src     = $visit['traffic_source'] ?? 'direct';
                    $region  = $visit['region'] ?? '';
                    $paysCode = strtolower($visit['pays_code'] ?? '');
                    $flag    = ico('lieu');
                    $deviceIcon = match(strtolower($visit['device_type'] ?? '')) {
                        'mobile' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="11" height="11"><rect x="5" y="2" width="14" height="20" rx="2"/></svg>',
                        'tablet' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="11" height="11"><rect x="4" y="2" width="16" height="20" rx="2"/></svg>',
                        default  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="11" height="11"><rect x="2" y="3" width="20" height="14" rx="2"/></svg>',
                    };
                    $srcIcon = match(strtolower($src)) {
                        'google'   => ico('recherche'),
                        'facebook' => ico('partage'),
                        'twitter','x' => ico('partage'),
                        'linkedin' => ico('partage'),
                        'direct'   => ico('lien'),
                        default    => ico('monde'),
                    };
                ?>
                <div class="notif-item visit-detail-item">
                    <div class="notif-avatar visit-av" style="display:flex;align-items:center;justify-content:center;position:relative;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" style="width:1.125rem;height:1.125rem"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <span class="notif-icon-badge visit" style="display:flex;align-items:center;justify-content:center;"><?= $deviceIcon ?></span>
                    </div>
                    <div class="notif-body" style="flex:1;min-width:0;">
                        <h4 style="display:flex;align-items:center;gap:.375rem;flex-wrap:wrap;">
                            Visite sur <span class="pf-name-tag"><?= htmlspecialchars($pfName) ?></span>
                        </h4>
                        <div class="visit-chips">
                            <span class="vchip vchip-loc"><?= ico('lieu') ?> <?= htmlspecialchars($lieuStr) ?><?= $region ? ' · ' . htmlspecialchars($region) : '' ?></span>
                            <span class="vchip vchip-device"><?= $deviceIcon ?> <?= htmlspecialchars($device) ?><?= $phone ? ' · ' . htmlspecialchars($phone) : '' ?></span>
                            <?php if ($nav): ?>
                            <span class="vchip vchip-browser"><?= ico('monde') ?> <?= htmlspecialchars($nav) ?><?= $navVer ? ' ' . htmlspecialchars($navVer) : '' ?></span>
                            <?php endif; ?>
                            <?php if ($os): ?>
                            <span class="vchip vchip-os"><?= ico('ordinateur') ?> <?= htmlspecialchars($os) ?><?= $osVer ? ' ' . htmlspecialchars($osVer) : '' ?></span>
                            <?php endif; ?>
                            <span class="vchip vchip-src"><?= $srcIcon ?> <?= htmlspecialchars(ucfirst($src)) ?></span>
                            <?php if ($isp || $org): ?>
                            <span class="vchip vchip-isp"><?= ico('entreprise') ?> <?= htmlspecialchars($org ?: $isp) ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($visit['slug'])): ?>
                        <a href="<?= BASE_PATH ?>/portfolio/<?= urlencode($visit['slug']) ?>" class="notif-link" target="_blank">Voir le portfolio →</a>
                        <?php endif; ?>
                    </div>
                    <div class="notif-pf-thumb">
                        <?php if (!empty($visit['photo_path']) && file_exists(ph_public_file($visit['photo_path']))): ?>
                            <img src="<?= BASE_PATH ?>/<?= htmlspecialchars($visit['photo_path']) ?>" alt="">
                        <?php else: ?>
                            <?= htmlspecialchars($pfThumb) ?>
                        <?php endif; ?>
                    </div>
                    <div class="notif-time"><?= timeAgo2($visit['created_at']) ?></div>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

        <!-- Panel VISITES CV -->
        <div class="notif-tab-panel" id="panel-visites-cv">
            <div class="panel-header">
                <span style="font-size:.875rem;color:var(--text-3);font-weight:600"><?= number_format($nb_cv_visits_total, 0, ',', ' ') ?> visite<?= $nb_cv_visits_total > 1 ? 's' : '' ?> enregistrée<?= $nb_cv_visits_total > 1 ? 's' : '' ?></span>
            </div>
            <div class="notif-list" id="list-visites-cv">
                <?php if (empty($recent_cv_visits)): ?>
                <div class="notif-empty">
                    <div class="notif-empty-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    </div>
                    <h3>Aucune visite de CV enregistrée</h3>
                    <p>Les visites de vos CV en ligne apparaîtront ici automatiquement.</p>
                </div>
                <?php else: foreach ($recent_cv_visits as $visit):
                    $cvName   = trim(($visit['prenom'] ?? '') . ' ' . ($visit['nom'] ?? '')) ?: ($visit['cv_slug'] ?? 'CV');
                    $cvTitle  = $visit['titre_poste'] ?? '';
                    $cvThumb  = mb_strtoupper(mb_substr($visit['prenom'] ?? 'C', 0, 1) . mb_substr($visit['nom'] ?? 'V', 0, 1));
                    $lieuCv   = array_filter([$visit['ville'] ?? '', $visit['pays_nom'] ?? '']);
                    $lieuStrCv= implode(', ', $lieuCv) ?: 'Localisation inconnue';
                    $deviceCv = ucfirst($visit['device_type'] ?? 'desktop');
                    $navCv    = $visit['navigateur'] ?? '';
                    $navVerCv = $visit['browser_version'] ?? '';
                    $osCv     = $visit['os'] ?? '';
                    $osVerCv  = $visit['os_version'] ?? '';
                    $phoneCv  = $visit['phone_model'] ?? '';
                    $ispCv    = $visit['isp'] ?? '';
                    $regionCv = $visit['region'] ?? '';
                    $srcCv    = $visit['traffic_source'] ?? 'direct';
                    $deviceIconCv = match(strtolower($visit['device_type'] ?? '')) {
                        'mobile' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="11" height="11"><rect x="5" y="2" width="14" height="20" rx="2"/></svg>',
                        'tablet' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="11" height="11"><rect x="4" y="2" width="16" height="20" rx="2"/></svg>',
                        default  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="11" height="11"><rect x="2" y="3" width="20" height="14" rx="2"/></svg>',
                    };
                    $srcIconCv = match(strtolower($srcCv)) {
                        'search'   => ico('recherche'),
                        'social'   => ico('partage'),
                        'direct'   => ico('lien'),
                        default    => ico('monde'),
                    };
                ?>
                <div class="notif-item visit-detail-item">
                    <div class="notif-avatar" style="background:#4facfe;display:flex;align-items:center;justify-content:center;position:relative;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" style="width:1.125rem;height:1.125rem"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        <span class="notif-icon-badge visit" style="display:flex;align-items:center;justify-content:center;"><?= $deviceIconCv ?></span>
                    </div>
                    <div class="notif-body" style="flex:1;min-width:0;">
                        <h4 style="display:flex;align-items:center;gap:.375rem;flex-wrap:wrap;">
                            Visite du CV&nbsp;<span class="pf-name-tag"><?= htmlspecialchars($cvName) ?></span>
                        </h4>
                        <div class="visit-chips">
                            <?php if ($cvTitle): ?>
                            <span class="vchip" style="background:rgba(79,172,254,.1);color:#0284c7"><?= ico('document') ?> <?= htmlspecialchars($cvTitle) ?></span>
                            <?php endif; ?>
                            <span class="vchip vchip-loc"><?= ico('lieu') ?> <?= htmlspecialchars($lieuStrCv) ?><?= $regionCv ? ' · ' . htmlspecialchars($regionCv) : '' ?></span>
                            <span class="vchip vchip-device"><?= $deviceIconCv ?> <?= htmlspecialchars($deviceCv) ?><?= $phoneCv ? ' · ' . htmlspecialchars($phoneCv) : '' ?></span>
                            <?php if ($navCv): ?>
                            <span class="vchip vchip-browser"><?= ico('monde') ?> <?= htmlspecialchars($navCv) ?><?= $navVerCv ? ' ' . htmlspecialchars($navVerCv) : '' ?></span>
                            <?php endif; ?>
                            <?php if ($osCv): ?>
                            <span class="vchip vchip-os"><?= ico('ordinateur') ?> <?= htmlspecialchars($osCv) ?><?= $osVerCv ? ' ' . htmlspecialchars($osVerCv) : '' ?></span>
                            <?php endif; ?>
                            <span class="vchip vchip-src"><?= $srcIconCv ?> <?= htmlspecialchars(ucfirst($srcCv)) ?></span>
                            <?php if ($ispCv): ?>
                            <span class="vchip vchip-isp"><?= ico('entreprise') ?> <?= htmlspecialchars($ispCv) ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($visit['cv_slug'])): ?>
                        <a href="<?= BASE_PATH ?>/cv/<?= urlencode($visit['cv_slug']) ?>" class="notif-link" target="_blank">Voir le CV →</a>
                        <?php endif; ?>
                    </div>
                    <div class="notif-pf-thumb" style="background:#4facfe">
                        <?php if (!empty($visit['photo_path']) && file_exists(ph_public_file($visit['photo_path']))): ?>
                            <img src="<?= BASE_PATH ?>/<?= htmlspecialchars($visit['photo_path']) ?>" alt="">
                        <?php else: ?>
                            <?= htmlspecialchars($cvThumb) ?>
                        <?php endif; ?>
                    </div>
                    <div class="notif-time"><?= timeAgo2($visit['visited_at']) ?></div>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

    </div><!-- /content -->
</div><!-- /main -->

<script>

function openLogoutModal()  { document.getElementById('logoutModal').classList.add('open'); }
function closeLogoutModal() { document.getElementById('logoutModal').classList.remove('open'); }
document.getElementById('logoutModal').addEventListener('click', function(e) {
    if (e.target === this) closeLogoutModal();
});
var _activeTab = 'likes';

function switchTab(name, btn) {
    _activeTab = name;
    document.getElementById('btnClearActive').style.display = '';
    document.querySelectorAll('.notif-tab-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.api-tab').forEach(b => b.classList.remove('active'));
    document.getElementById('panel-' + name)?.classList.add('active');
    btn.classList.add('active');
}

function clearActiveTab() {
    if (_activeTab === 'likes') openClearModal('notifs');
    else if (_activeTab === 'visites') openClearModal('portfolio');
    else if (_activeTab === 'visites-cv') openClearModal('cv');
}
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeLogoutModal(); });
</script>
<script>
// ── Polling notifications (toutes les 3s) ─────────────────
(function() {
function refreshNotifBadge() {
    fetch('<?= BASE_PATH ?>/api/utilisateur/notifications/count', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    .then(function(r) { return r.json(); })
    .then(function(d) {
        var total = (d.count || 0);
        var badge = document.getElementById('notifBadge');
        if (badge) { badge.textContent = total > 99 ? '99+' : total; badge.style.display = total > 0 ? 'flex' : 'none'; }
        var sBadge = document.getElementById('supportBadgeSidebar');
        if (sBadge) { var sc = d.support||0; sBadge.textContent = sc>9?'9+':sc; sBadge.style.display = sc>0?'flex':'none'; }
    })
    .catch(function() {});
}
(function(){var f=refreshNotifBadge,t=setInterval(function(){if(!document.hidden)f();},15000);document.addEventListener('visibilitychange',function(){if(!document.hidden)f();});})();
})();
</script>
<!-- Modal confirmation suppression historique -->
<div class="modal-clear" id="clearHistoryModal">
    <div class="modal-clear-box">
        <div class="modal-clear-icon">
            <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg>
        </div>
        <h3 id="clearModalTitle">Supprimer l'historique</h3>
        <p id="clearModalText">Cette action est irréversible. Toutes les visites seront définitivement supprimées.</p>
        <div class="modal-clear-actions">
            <button class="btn-cancel-clear" onclick="closeClearModal()">Annuler</button>
            <button class="btn-confirm-clear" id="btnConfirmClear" onclick="confirmClearHistory()">
                Supprimer
            </button>
        </div>
    </div>
</div>

<script>
var _clearType = null;

function openClearModal(type) {
    _clearType = type;
    var title = document.getElementById('clearModalTitle');
    var text  = document.getElementById('clearModalText');
    if (type === 'portfolio') {
        title.textContent = 'Supprimer l\'historique des visites';
        text.textContent  = 'Cette action est irréversible. Toutes les visites de vos portfolios seront définitivement supprimées.';
    } else if (type === 'cv') {
        title.textContent = 'Supprimer l\'historique des visites CV';
        text.textContent  = 'Cette action est irréversible. Toutes les visites de vos CV seront définitivement supprimées.';
    } else {
        title.textContent = 'Supprimer l\'historique des notifications';
        text.textContent  = 'Cette action est irréversible. Toutes vos notifications (likes, visites) seront définitivement supprimées.';
    }
    document.getElementById('clearHistoryModal').classList.add('open');
}

function closeClearModal() {
    document.getElementById('clearHistoryModal').classList.remove('open');
    _clearType = null;
}

document.getElementById('clearHistoryModal').addEventListener('click', function(e) {
    if (e.target === this) closeClearModal();
});

function confirmClearHistory() {
    if (!_clearType) return;
    var btn = document.getElementById('btnConfirmClear');
    btn.disabled = true;
    btn.textContent = 'Suppression…';

    fetch('<?= BASE_PATH ?>/api/utilisateur/notifications/clear-history', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
        body: 'type=' + encodeURIComponent(_clearType)
    })
    .then(function(r) { return r.json(); })
    .then(function(d) {
        if (d.success) {
            var t = _clearType;
            closeClearModal();
            if (t === 'notifs') {
                var listN = document.getElementById('list-notifs');
                if (listN) listN.innerHTML = '<div class="notif-empty"><div class="notif-empty-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg></div><h3>Aucune notification</h3><p>L\'historique a été supprimé avec succès.</p></div>';
                var btnA = document.getElementById('btnClearActive');
                if (btnA) btnA.style.display = 'none';
            }
            if (t === 'portfolio') {
                var list = document.getElementById('list-visites');
                if (list) list.innerHTML = '<div class="notif-empty"><div class="notif-empty-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></div><h3>Aucune visite enregistrée</h3><p>L\'historique a été supprimé avec succès.</p></div>';
                var btnA = document.getElementById('btnClearActive');
                if (btnA) btnA.style.display = 'none';
            }
            if (t === 'cv') {
                var listCv = document.getElementById('list-visites-cv');
                if (listCv) listCv.innerHTML = '<div class="notif-empty"><div class="notif-empty-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></div><h3>Aucune visite enregistrée</h3><p>L\'historique a été supprimé avec succès.</p></div>';
                var btnA = document.getElementById('btnClearActive');
                if (btnA) btnA.style.display = 'none';
            }
        } else {
            (window.showToast || alert)('Une erreur est survenue : ' + (d.error || 'Veuillez réessayer.'), 'error');
        }
    })
    .catch(function() { (window.showToast || alert)('Erreur réseau. Veuillez réessayer.', 'error'); })
    .finally(function() { btn.disabled = false; btn.textContent = 'Supprimer'; });
}


</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
<script src="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/js/ph-notifs.js?v=<?= (int) @filemtime(public_path('js/ph-notifs.js')) ?>"></script>
</body>
</html>