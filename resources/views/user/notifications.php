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
    --text-3:#94a3b8;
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
    --sidebar-w:268px;
    --header-h:68px;
    --font-display:'Instrument Serif',Georgia,serif;
    --font-body:'Nunito',sans-serif;
    --ease:cubic-bezier(.4,0,.2,1);
    --transition:all .25s var(--ease);
}

html{height:100%}
body{font-family:var(--font-body);background:var(--bg);color:var(--text);min-height:100vh;display:flex;overflow-x:hidden}
a{text-decoration:none;color:inherit}
button{cursor:pointer;border:none;background:none;font-family:var(--font-body)}
::-webkit-scrollbar{width:4px}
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
    padding:0 32px;position: fixed; top: 0; left: var(--sidebar-w); right: 0;z-index:100;
}
.topbar-left{display:flex;align-items:center;gap:14px}
.topbar-title{font-family:var(--font-display);font-size:1.2rem;font-weight:400;color:var(--text);line-height:1}
.topbar-breadcrumb{font-size:.72rem;color:var(--text-3);margin-top:3px}
.topbar-right{display:flex;align-items:center;gap:8px}
.topbar-btn{width:40px;height:40px;border-radius:11px;background:var(--bg-card);border:1px solid rgba(23,61,255,.12);display:flex;align-items:center;justify-content:center;color:var(--text-2);transition:var(--transition);text-decoration:none;cursor:pointer;position:relative}
.topbar-btn:hover{background:var(--grad-soft);border-color:var(--border);color:var(--accent)}
.notif-badge{position:absolute;top:-6px;right:-6px;min-width:18px;height:18px;background:#ef4444;color:#fff;font-size:.62rem;font-weight:600;border-radius:8px;padding:0 4px;display:flex;align-items:center;justify-content:center;border:2px solid var(--bg);line-height:1;box-sizing:border-box;white-space:nowrap;pointer-events:none}
.topbar-btn svg{width:18px;height:18px;stroke:currentColor;fill:none;stroke-width:2}



.content{padding:28px 32px;flex:1}

/* ═══════════════════════════════════════════
   SUMMARY CARDS — toujours 3 colonnes
═══════════════════════════════════════════ */
.notif-summary{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:14px;
    margin-bottom:26px;
}
.summary-card{
    background:var(--bg-card);border:1px solid var(--border-card);
    border-radius:var(--radius-lg);padding:18px 16px;
    display:flex;align-items:center;gap:12px;
    transition:var(--transition);min-width:0;
}
.summary-card:hover{transform:none;box-shadow:var(--shadow)}
.summary-icon{width:44px;height:44px;border-radius:13px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.summary-icon svg{width:20px;height:20px;stroke:#fff;fill:none;stroke-width:2}
.summary-val{font-family:var(--font-display);font-size:1.6rem;font-weight:400;color:var(--text);line-height:1;white-space:nowrap}
.summary-lbl{font-size:.68rem;color:var(--text-3);font-weight:600;text-transform:none;letter-spacing:0;margin-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}

/* ═══════════════════════════════════════════
   TABS
═══════════════════════════════════════════ */
.notif-tabs{display:flex;gap:4px;background:var(--bg-card);border:1px solid var(--border-card);border-radius:14px;padding:4px;margin-bottom:22px;width:fit-content}
.notif-tab{padding:9px 20px;border-radius:10px;font-family:var(--font-display);font-size:.83rem;font-weight:600;color:var(--text-3);transition:var(--transition);cursor:pointer;display:flex;align-items:center;gap:7px;border:none;background:none}
.notif-tab svg{width:14px;height:14px;stroke:currentColor;fill:none;flex-shrink:0}
.notif-tab:hover{background:var(--grad-soft);color:var(--accent)}
.notif-tab.active{background:var(--grad);color:#fff;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.notif-tab .tab-count{font-size:.65rem;font-weight:600;padding:2px 7px;border-radius:50px;background:rgba(255,255,255,.2)}
.notif-tab:not(.active) .tab-count{background:rgba(23,61,255,.1);color:var(--accent)}
.notif-tab-panel{display:none}
.notif-tab-panel.active{display:block}
.panel-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px}
.btn-clear-history{display:inline-flex;align-items:center;gap:6px;background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.2);color:#ef4444;font-size:.75rem;font-weight:600;padding:7px 14px;border-radius:8px;cursor:pointer;transition:var(--transition);white-space:nowrap}
.btn-clear-history:hover{background:rgba(239,68,68,.15);border-color:rgba(239,68,68,.4);transform:none}
.btn-clear-history svg{width:13px;height:13px;stroke:currentColor;fill:none;flex-shrink:0}
.modal-clear{display:none;position:fixed;inset:0;z-index:500;background:rgba(18,17,42,.6);backdrop-filter:blur(4px);align-items:center;justify-content:center}
.modal-clear.open{display:flex}
.modal-clear-box{background:var(--bg-card);border:1px solid var(--border-card);border-radius:20px;padding:32px 28px;max-width:400px;width:calc(100% - 40px);box-shadow:0 24px 60px rgba(0,0,0,.3);text-align:center}
.modal-clear-icon{width:52px;height:52px;background:rgba(239,68,68,.1);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px}
.modal-clear-icon svg{width:24px;height:24px;stroke:#ef4444;fill:none}
.modal-clear-box h3{font-size:1.05rem;font-weight:600;color:var(--text);margin-bottom:8px}
.modal-clear-box p{font-size:.84rem;color:var(--text-2);margin-bottom:24px;line-height:1.6}
.modal-clear-actions{display:flex;gap:10px;justify-content:center}
.btn-cancel-clear{padding:10px 22px;border-radius:8px;font-size:.82rem;font-weight:600;border:1px solid var(--border-card);background:transparent;color:var(--text-2);cursor:pointer;transition:var(--transition)}
.btn-cancel-clear:hover{background:var(--bg)}
.btn-confirm-clear{padding:10px 22px;border-radius:8px;font-size:.82rem;font-weight:600;border:none;background:#ef4444;color:#fff;cursor:pointer;transition:var(--transition);box-shadow:0 1px 2px rgba(16,24,40,.08)}
.btn-confirm-clear:hover{transform:none;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.btn-confirm-clear:disabled{opacity:.6;cursor:not-allowed;transform:none}

/* ═══════════════════════════════════════════
   NOTIFICATION LIST
═══════════════════════════════════════════ */
.notif-list{display:flex;flex-direction:column;gap:10px}
.notif-item{display:flex;align-items:center;gap:14px;padding:14px 18px;background:var(--bg-card);border:1px solid var(--border-card);border-radius:var(--radius);transition:var(--transition);position:relative;cursor:pointer}
.notif-item:hover{border-color:rgba(23,61,255,.2);box-shadow:0 1px 2px rgba(16,24,40,.08);transform:translateX(3px)}
.notif-item.unread{border-color:rgba(23,61,255,.25);background:rgba(23,61,255,.04)}
.notif-item.unread::before{content:'';position:absolute;left:0;top:20%;height:60%;width:3px;background:var(--grad);border-radius:0 3px 3px 0}
.notif-avatar{width:44px;height:44px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:600;font-size:.85rem;color:#fff;flex-shrink:0;overflow:hidden;box-shadow:0 3px 10px rgba(0,0,0,.12);position:relative}
.notif-avatar img{width:100%;height:100%;object-fit:cover}
.notif-avatar.like-av{background:var(--grad-pink)}
.notif-avatar.visit-av{background:var(--grad)}
.notif-icon-badge{position:absolute;bottom:-2px;right:-2px;width:18px;height:18px;border-radius:50%;border:2px solid #fff;display:flex;align-items:center;justify-content:center;font-size:.6rem}
.notif-icon-badge.like{background:#ec4899}
.notif-icon-badge.visit{background:var(--accent)}
.notif-body{flex:1;min-width:0}
.notif-body h4{font-size:.85rem;font-weight:600;color:var(--text);margin-bottom:3px;display:flex;align-items:center;flex-wrap:wrap;gap:5px}
.pf-name-tag{font-size:.74rem;font-weight:600;color:var(--accent);background:rgba(23,61,255,.08);padding:2px 8px;border-radius:8px;border:1px solid rgba(23,61,255,.15);white-space:nowrap}
.notif-body p{font-size:.72rem;color:var(--text-3);line-height:1.5}
.notif-link{color:var(--accent);font-size:.72rem;font-weight:600;text-decoration:underline;margin-top:4px;display:inline-block}
.notif-link:hover{color:var(--accent-2)}
.notif-time{font-size:.65rem;color:var(--text-3);white-space:nowrap;background:var(--bg);padding:3px 9px;border-radius:8px;border:1px solid var(--border-card);flex-shrink:0}
.notif-pf-thumb{width:40px;height:40px;border-radius:10px;overflow:hidden;flex-shrink:0;background:var(--grad);display:flex;align-items:center;justify-content:center;font-size:.7rem;font-weight:600;color:#fff}
.notif-pf-thumb img{width:100%;height:100%;object-fit:cover}

.visit-chips{display:flex;flex-wrap:wrap;gap:4px;margin-top:5px;margin-bottom:4px}
.vchip{display:inline-flex;align-items:center;gap:3px;font-size:.62rem;border-radius:8px;padding:2px 8px;font-weight:600;white-space:nowrap}
.vchip-loc{background:rgba(23,61,255,.10);color:var(--accent)}
.vchip-device{background:rgba(23,61,255,.07);color:var(--accent-2)}
.vchip-browser{background:rgba(16,185,129,.08);color:#059669}
.vchip-os{background:rgba(245,158,11,.08);color:#b45309}
.vchip-src{background:rgba(23,61,255,.08);color:#173dff}
.vchip-isp{background:rgba(156,163,175,.10);color:var(--text-2)}
.vchip svg{flex-shrink:0}
.device-chip{display:inline-flex;align-items:center;gap:4px;font-size:.65rem;background:rgba(23,61,255,.1);color:var(--accent);border-radius:8px;padding:2px 7px;font-weight:600}
.device-chip svg{width:9px;height:9px}
.country-chip{display:inline-flex;align-items:center;gap:4px;font-size:.65rem;background:rgba(23,61,255,.08);color:var(--accent);border-radius:8px;padding:2px 7px;font-weight:600}

.notif-empty{text-align:center;padding:48px 24px;background:var(--bg-card);border:2px dashed rgba(23,61,255,.15);border-radius:var(--radius-lg)}
.notif-empty-icon{width:70px;height:70px;border-radius:20px;background:var(--grad-soft);display:flex;align-items:center;justify-content:center;margin:0 auto 16px}
.notif-empty-icon svg{width:30px;height:30px;stroke:var(--accent);fill:none;opacity:.6}
.notif-empty h3{font-family:var(--font-display);font-size:1rem;font-weight:400;color:var(--text);margin-bottom:6px}
.notif-empty p{font-size:.82rem;color:var(--text-3);line-height:1.6}

/* ═══════════════════════════════════════════
   LOGOUT MODAL
═══════════════════════════════════════════ */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(18,17,42,.6);backdrop-filter:blur(5px);z-index:9999;align-items:center;justify-content:center}
.modal-overlay.open{display:flex;animation:fadeIn .2s ease}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
.modal-box{background:var(--bg-card);border-radius:var(--radius-lg);padding:36px 32px;max-width:400px;width:calc(100% - 32px);text-align:center;box-shadow:var(--shadow-lg);animation:popUp .25s ease}
@keyframes popUp{from{transform:translateY(16px);opacity:0}to{transform:translateY(0);opacity:1}}
.modal-icon{width:60px;height:60px;border-radius:18px;background:rgba(220,38,38,.08);display:flex;align-items:center;justify-content:center;margin:0 auto 18px}
.modal-icon svg{width:26px;height:26px;stroke:#dc2626;fill:none}
.modal-title{font-family:var(--font-display);font-size:1.4rem;font-weight:600;color:var(--text);margin-bottom:8px}
.modal-sub{font-size:.88rem;color:var(--text-3);line-height:1.65;margin-bottom:24px}
.modal-actions{display:flex;gap:10px}
.btn-sm{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:8px;font-size:.8rem;font-weight:600;transition:var(--transition);text-decoration:none;cursor:pointer;border:none;white-space:nowrap;font-family:var(--font-body)}
.btn-sm.outline{background:var(--bg-card);border:1.5px solid var(--border-card);color:var(--text-2)}
.btn-sm.outline:hover{border-color:rgba(23,61,255,.3);color:var(--accent)}
.btn-sm.danger{background:#dc2626;color:#fff}
.btn-sm.danger:hover{background:#b91c1c}
.modal-actions .btn-sm{flex:1;justify-content:center}




/* ═══════════════════════════════════════════
   RESPONSIVE
═══════════════════════════════════════════ */
@media(max-width:1024px){.topbar{left:0;right:0;}
    
    
    .main{margin-left:0}
    
    .content{padding:22px 18px}
    .topbar{padding:0 18px}
}

/* Sur tablette : summary en 3 colonnes compactes */
@media(max-width:900px){
    .notif-summary{gap:10px}
    .summary-val{font-size:1.35rem}
    .summary-lbl{font-size:.62rem}
    .summary-icon{width:38px;height:38px;border-radius:11px}
    .summary-icon svg{width:17px;height:17px}
    .summary-card{padding:14px 12px;gap:10px}
}

/* Mobile : summary toujours sur 1 ligne (3 colonnes) mais très compact */
@media(max-width:640px){
    .content{padding:14px 12px}
    .topbar{padding:0 12px}
    /* On garde 3 colonnes mais on adapte */
    .notif-summary{grid-template-columns:repeat(3,1fr);gap:8px}
    .summary-card{padding:12px 8px;gap:8px;flex-direction:column;align-items:center;text-align:center}
    .summary-icon{width:36px;height:36px;border-radius:10px}
    .summary-icon svg{width:16px;height:16px}
    .summary-val{font-size:1.2rem}
    .summary-lbl{font-size:.58rem;letter-spacing:0}
    .notif-tabs{width:100%}
    .notif-tab{flex:1;justify-content:center;padding:9px 10px;font-size:.78rem}
    .notif-item{padding:12px 14px;gap:10px}
    .notif-pf-thumb{display:none}
    .notif-time{display:none}
    .notif-body p{margin-top:3px}
    .notif-avatar{width:38px;height:38px}
}

@media(max-width:380px){
    .notif-summary{gap:6px}
    .summary-card{padding:10px 6px}
    .summary-val{font-size:1.05rem}
    .summary-icon{width:30px;height:30px}
    .summary-icon svg{width:13px;height:13px}
}






/* ── Page sobre (21/12/2026, D-055) : une seule couleur d'accent, icônes neutres, pas de dégradés ── */
.summary-icon{background:rgba(127,127,127,.1)!important;border-radius:10px}
.summary-icon svg{stroke:var(--text-2,#6b7280)!important}
.summary-val{color:var(--text)!important;background:none!important;-webkit-text-fill-color:currentColor!important}
.nt-retention{display:flex;align-items:center;gap:10px;margin-bottom:18px;padding:10px 14px;border:1px solid var(--border-card,#e5e7eb);border-radius:8px;color:var(--text-2,#6b7280);font-size:.8rem;line-height:1.45}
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
.notif-empty-icon{background:rgba(127,127,127,.1)!important;border-radius:14px}
.notif-empty-icon svg{stroke:var(--text-2,#6b7280)!important;opacity:1}
</style>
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
            <a href="<?= BASE_PATH ?>/utilisateur/dashboard" class="topbar-btn" title="Tableau de bord">
                <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            </a>
        </div>
    </header>

    <div class="content">

        <!-- SUMMARY CARDS — 3 colonnes même sur mobile -->
        <div class="notif-summary">
            <div class="summary-card">
                <div class="summary-icon" style="background:var(--grad)">
                    <svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
                </div>
                <div style="min-width:0">
                    <div class="summary-val"><?= number_format($nb_notifs_total_count + $nb_visits_total + $nb_cv_visits_total, 0, ',', ' ') ?></div>
                    <div class="summary-lbl">Total notifs</div>
                </div>
            </div>
            <div class="summary-card">
                <div class="summary-icon" style="background:var(--grad)">
                    <svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>
                </div>
                <div style="min-width:0">
                    <div class="summary-val"><?= $nb_likes_total ?></div>
                    <div class="summary-lbl">Likes reçus</div>
                </div>
            </div>
            <div class="summary-card">
                <div class="summary-icon" style="background:var(--grad)">
                    <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </div>
                <div style="min-width:0">
                    <div class="summary-val"><?= number_format($nb_visits_total + $nb_cv_visits_total, 0, ',', ' ') ?></div>
                    <div class="summary-lbl">Visites totales</div>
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
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:22px;">
            <div class="notif-tabs" style="margin-bottom:0;">
                <button class="notif-tab active" onclick="switchTab('likes', this)">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
                    Notifications <span class="tab-count"><?= count($notifications) ?></span>
                </button>
                <button class="notif-tab" onclick="switchTab('visites', this)">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    Portfolios <span class="tab-count"><?= number_format($nb_visits_total, 0, ",", " ") ?></span>
                </button>
                <button class="notif-tab" onclick="switchTab('visites-cv', this)">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    CV <span class="tab-count"><?= number_format($nb_cv_visits_total, 0, ",", " ") ?></span>
                </button>
            </div>
            <!-- Bouton supprimer contextuel selon l'onglet actif -->
            <button class="btn-clear-history" id="btnClearActive" onclick="clearActiveTab()">
                <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg>
                Supprimer l'historique
            </button>
        </div>

        <!-- Panel LIKES -->
        <div class="notif-tab-panel active" id="panel-likes">
            <div class="panel-header">
                <span style="font-size:.82rem;color:var(--text-3);font-weight:600"><?= count($notifications) ?> notification<?= count($notifications) > 1 ? 's' : '' ?></span>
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
                    $fromIni   = strtoupper(substr($fromName, 0, 1));
                    $pfThumb   = strtoupper(substr($notif['pf_prenom'] ?? 'P', 0, 1) . substr($notif['pf_nom'] ?? 'H', 0, 1));
                    $meta      = json_decode($notif['meta'] ?? '{}', true) ?? [];
                ?>
                <div class="notif-item <?= in_array((int)$notif['id'], $unreadIdsBeforeVisit, true) ? 'unread' : '' ?>" onclick="this.classList.remove('unread')">
                    <?php if (in_array($notifType, ['payment','payment_cv','payment_subscription'])): ?>
                        <!-- Notification paiement -->
                        <div class="notif-avatar" style="background:#06d6a0">
                            💳
                            <span class="notif-icon-badge" style="background:#06d6a0">✓</span>
                        </div>
                        <div class="notif-body">
                            <h4>Paiement confirmé ✅</h4>
                            <?php if ($notifType === 'payment'): ?>
                                <p>Votre portfolio a été publié avec succès !</p>
                            <?php elseif ($notifType === 'payment_cv'): ?>
                                <p>Votre CV a été publié avec succès !</p>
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
                                'mobile' => '📱',
                                'tablet' => '📟',
                                default  => '🖥️',
                            };
                            $pfNameV = trim(($notif['pf_prenom'] ?? '') . ' ' . ($notif['pf_nom'] ?? '')) ?: ($metaV['slug'] ?? 'votre portfolio');
                        ?>
                        <div class="notif-avatar visit-av" style="background:#4facfe;display:flex;align-items:center;justify-content:center;position:relative;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" style="width:18px;height:18px"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <span class="notif-icon-badge visit" style="font-size:.7rem;line-height:1"><?= $devIcoV ?></span>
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
                                'mobile' => '📱',
                                'tablet' => '📟',
                                default  => '🖥️',
                            };
                            $cvNameNotif = $metaCV['cv_nom'] ?? 'votre CV';
                            $cvSlugNotif = $metaCV['cv_slug'] ?? '';
                            $cvLieuNotif = trim(implode(', ', array_filter([$metaCV['ville'] ?? '', $metaCV['pays'] ?? ''])));
                        ?>
                        <div class="notif-avatar" style="background:#173dff;display:flex;align-items:center;justify-content:center;position:relative;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" style="width:18px;height:18px"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                            <span class="notif-icon-badge visit" style="font-size:.7rem;line-height:1"><?= $devIcoCV ?></span>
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
                            <span class="notif-icon-badge like" style="display:flex;align-items:center;justify-content:center;font-size:.5rem">
                                <svg viewBox="0 0 24 24" fill="#fff" stroke="#fff" stroke-width="1" style="width:9px;height:9px"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>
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
                    <div class="notif-time"><?= timeAgo2($notif['created_at']) ?></div>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

        <!-- Panel VISITES -->
        <div class="notif-tab-panel" id="panel-visites">
            <div class="panel-header">
                <span style="font-size:.82rem;color:var(--text-3);font-weight:600"><?= number_format($nb_visits_total, 0, ',', ' ') ?> visite<?= $nb_visits_total > 1 ? 's' : '' ?> enregistrée<?= $nb_visits_total > 1 ? 's' : '' ?></span>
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
                    $pfThumb = strtoupper(substr($visit['prenom'] ?? 'P', 0, 1) . substr($visit['nom'] ?? 'H', 0, 1));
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
                    $flag    = $paysCode ? '&#x' . (0x1F1E6 + (ord(strtoupper($paysCode)[0]) - 65)) . ';&#x' . (0x1F1E6 + (ord(strtoupper($paysCode)[1]) - 65)) . ';' : '🌍';
                    $deviceIcon = match(strtolower($visit['device_type'] ?? '')) {
                        'mobile' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="11" height="11"><rect x="5" y="2" width="14" height="20" rx="2"/></svg>',
                        'tablet' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="11" height="11"><rect x="4" y="2" width="16" height="20" rx="2"/></svg>',
                        default  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="11" height="11"><rect x="2" y="3" width="20" height="14" rx="2"/></svg>',
                    };
                    $srcIcon = match(strtolower($src)) {
                        'google'   => '🔍',
                        'facebook' => '📘',
                        'twitter','x' => '🐦',
                        'linkedin' => '💼',
                        'direct'   => '🔗',
                        default    => '🌐',
                    };
                ?>
                <div class="notif-item visit-detail-item">
                    <div class="notif-avatar visit-av" style="display:flex;align-items:center;justify-content:center;position:relative;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" style="width:18px;height:18px"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <span class="notif-icon-badge visit" style="display:flex;align-items:center;justify-content:center;"><?= $deviceIcon ?></span>
                    </div>
                    <div class="notif-body" style="flex:1;min-width:0;">
                        <h4 style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                            Visite sur <span class="pf-name-tag"><?= htmlspecialchars($pfName) ?></span>
                        </h4>
                        <div class="visit-chips">
                            <span class="vchip vchip-loc">🌍 <?= htmlspecialchars($lieuStr) ?><?= $region ? ' · ' . htmlspecialchars($region) : '' ?></span>
                            <span class="vchip vchip-device"><?= $deviceIcon ?> <?= htmlspecialchars($device) ?><?= $phone ? ' · ' . htmlspecialchars($phone) : '' ?></span>
                            <?php if ($nav): ?>
                            <span class="vchip vchip-browser">🌐 <?= htmlspecialchars($nav) ?><?= $navVer ? ' ' . htmlspecialchars($navVer) : '' ?></span>
                            <?php endif; ?>
                            <?php if ($os): ?>
                            <span class="vchip vchip-os">💻 <?= htmlspecialchars($os) ?><?= $osVer ? ' ' . htmlspecialchars($osVer) : '' ?></span>
                            <?php endif; ?>
                            <span class="vchip vchip-src"><?= $srcIcon ?> <?= htmlspecialchars(ucfirst($src)) ?></span>
                            <?php if ($isp || $org): ?>
                            <span class="vchip vchip-isp">🏢 <?= htmlspecialchars($org ?: $isp) ?></span>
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
                <span style="font-size:.82rem;color:var(--text-3);font-weight:600"><?= number_format($nb_cv_visits_total, 0, ',', ' ') ?> visite<?= $nb_cv_visits_total > 1 ? 's' : '' ?> enregistrée<?= $nb_cv_visits_total > 1 ? 's' : '' ?></span>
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
                    $cvThumb  = strtoupper(substr($visit['prenom'] ?? 'C', 0, 1) . substr($visit['nom'] ?? 'V', 0, 1));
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
                        'search'   => '🔍',
                        'social'   => '📱',
                        'direct'   => '🔗',
                        default    => '🌐',
                    };
                ?>
                <div class="notif-item visit-detail-item">
                    <div class="notif-avatar" style="background:#4facfe;display:flex;align-items:center;justify-content:center;position:relative;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" style="width:18px;height:18px"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        <span class="notif-icon-badge visit" style="display:flex;align-items:center;justify-content:center;"><?= $deviceIconCv ?></span>
                    </div>
                    <div class="notif-body" style="flex:1;min-width:0;">
                        <h4 style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                            Visite du CV&nbsp;<span class="pf-name-tag"><?= htmlspecialchars($cvName) ?></span>
                        </h4>
                        <div class="visit-chips">
                            <?php if ($cvTitle): ?>
                            <span class="vchip" style="background:rgba(79,172,254,.1);color:#0284c7">📄 <?= htmlspecialchars($cvTitle) ?></span>
                            <?php endif; ?>
                            <span class="vchip vchip-loc">🌍 <?= htmlspecialchars($lieuStrCv) ?><?= $regionCv ? ' · ' . htmlspecialchars($regionCv) : '' ?></span>
                            <span class="vchip vchip-device"><?= $deviceIconCv ?> <?= htmlspecialchars($deviceCv) ?><?= $phoneCv ? ' · ' . htmlspecialchars($phoneCv) : '' ?></span>
                            <?php if ($navCv): ?>
                            <span class="vchip vchip-browser">🌐 <?= htmlspecialchars($navCv) ?><?= $navVerCv ? ' ' . htmlspecialchars($navVerCv) : '' ?></span>
                            <?php endif; ?>
                            <?php if ($osCv): ?>
                            <span class="vchip vchip-os">💻 <?= htmlspecialchars($osCv) ?><?= $osVerCv ? ' ' . htmlspecialchars($osVerCv) : '' ?></span>
                            <?php endif; ?>
                            <span class="vchip vchip-src"><?= $srcIconCv ?> <?= htmlspecialchars(ucfirst($srcCv)) ?></span>
                            <?php if ($ispCv): ?>
                            <span class="vchip vchip-isp">🏢 <?= htmlspecialchars($ispCv) ?></span>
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
    document.querySelectorAll('.notif-tab-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.notif-tab').forEach(b => b.classList.remove('active'));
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
            alert('Une erreur est survenue : ' + (d.error || 'Veuillez réessayer.'));
        }
    })
    .catch(function() { alert('Erreur réseau. Veuillez réessayer.'); })
    .finally(function() { btn.disabled = false; btn.textContent = 'Supprimer'; });
}


</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>