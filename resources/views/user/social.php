<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Explorer les portfolios – <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-sidebar.css?v=<?= (int) @filemtime(public_path('css/ph-sidebar.css')) ?>">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --primary:#667eea;--primary-dark:#5a6fd8;--secondary:#764ba2;
  --grad:linear-gradient(135deg,#667eea 0%,#764ba2 100%);
  --grad-soft:linear-gradient(135deg,rgba(102,126,234,.09),rgba(118,75,162,.09));
  --grad-green:linear-gradient(135deg,#11998e,#38ef7d);
  --grad-orange:linear-gradient(135deg,#f093fb,#f5576c);
  --grad-blue:linear-gradient(135deg,#4facfe,#00f2fe);
  --grad-pink:linear-gradient(135deg,#f472b6,#ec4899);
  --bg:#F4F3FF;--bg-card:#fff;--sidebar:#12112a;
  --text:#1a1a2c;--text-2:#4a5568;--text-3:#94a3b8;
  --border:rgba(102,126,234,.15);--border-card:rgba(0,0,0,.07);
  --radius:16px;--radius-sm:10px;--radius-lg:24px;
  --sidebar-w:270px;--header-h:60px;
  --font-display:'Instrument Serif',Georgia,serif;--font-body:'Nunito',sans-serif;
  --ease:cubic-bezier(.4,0,.2,1);--transition:all .25s var(--ease);
}
html{height:100%;-webkit-text-size-adjust:100%}
body{font-family:var(--font-body);background:var(--bg);color:var(--text);min-height:100vh;display:flex;overflow-x:hidden}
a{text-decoration:none;color:inherit}
button{cursor:pointer;border:none;background:none;font-family:inherit}
img{max-width:100%}
::-webkit-scrollbar{width:5px}
::-webkit-scrollbar-track{background:transparent}
::-webkit-scrollbar-thumb{background:rgba(102,126,234,.25);border-radius:10px}

/* ── SIDEBAR ── */







































/* Logout modal */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(13,12,10,.6);backdrop-filter:blur(5px);z-index:9999;align-items:center;justify-content:center;padding:16px}
.modal-overlay.open{display:flex;animation:fadeIn .2s ease}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
.modal-box{background:var(--bg-card);border-radius:20px;padding:36px 32px;max-width:400px;width:100%;text-align:center;box-shadow:0 20px 60px rgba(10,9,30,.35);animation:popUp .25s ease}
@keyframes popUp{from{transform:translateY(16px) scale(.97);opacity:0}to{transform:translateY(0) scale(1);opacity:1}}
.modal-icon{width:60px;height:60px;border-radius:18px;background:rgba(220,38,38,.08);display:flex;align-items:center;justify-content:center;margin:0 auto 18px}
.modal-icon svg{width:26px;height:26px;stroke:#dc2626;fill:none}
.modal-title{font-size:1.35rem;font-weight:700;color:var(--text);margin-bottom:8px}
.modal-sub{font-size:.86rem;color:var(--text-3);line-height:1.65;margin-bottom:24px}
.modal-actions{display:flex;gap:10px;flex-direction:row}
.btn-sm{display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:13px 18px;border-radius:50px;font-size:.86rem;font-weight:700;transition:var(--transition);text-decoration:none;cursor:pointer;border:none;flex:1}
.btn-sm.outline{background:var(--bg);border:1.5px solid var(--border-card);color:var(--text-2)}
.btn-sm.outline:hover{border-color:rgba(102,126,234,.3);color:var(--primary)}
.btn-sm.danger{background:#dc2626;color:#fff}
.btn-sm.danger:hover{background:#b91c1c}

/* ── MAIN ── */
.main{margin-left:var(--sidebar-w);flex:1;min-width:0;display:flex;flex-direction:column;min-height:100vh;padding-top:var(--header-h);}
.topbar{height:var(--header-h);background:rgba(255,255,255,.95);backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);border-bottom:1px solid rgba(102,126,234,.1);display:flex;align-items:center;justify-content:space-between;padding:0 24px;position: fixed; top: 0; left: var(--sidebar-w); right: 0;z-index:100}
.topbar-left{display:flex;align-items:center;gap:12px;min-width:0;flex:1}
.topbar-title{font-family:var(--font-display);font-size:1.05rem;font-weight:400;color:var(--text);white-space:nowrap}
.topbar-breadcrumb{font-size:.7rem;color:var(--text-3);margin-top:1px}
.topbar-right{display:flex;align-items:center;gap:8px;flex-shrink:0}
.topbar-btn{width:38px;height:38px;border-radius:11px;background:var(--bg);border:1px solid rgba(102,126,234,.12);display:flex;align-items:center;justify-content:center;color:var(--text-2);transition:var(--transition);position:relative;text-decoration:none;flex-shrink:0}
.topbar-btn:hover{background:var(--grad-soft);color:var(--primary)}
.topbar-btn svg{width:18px;height:18px}
.notif-badge{position:absolute;top:-6px;right:-6px;min-width:18px;height:18px;background:#ef4444;color:#fff;font-size:.62rem;font-weight:700;border-radius:999px;padding:0 4px;display:flex;align-items:center;justify-content:center;border:2px solid var(--bg);line-height:1;box-sizing:border-box;white-space:nowrap;pointer-events:none}

.content{padding:24px 28px;flex:1;min-width:0}

/* ── PLAN ALERT ── */
.plan-alert{display:flex;align-items:center;gap:12px;background:rgba(245,158,11,.07);border:1px solid rgba(245,158,11,.2);border-radius:var(--radius);padding:12px 16px;margin-bottom:18px;font-size:.85rem;color:#92400e;flex-wrap:wrap}
.plan-alert svg{width:18px;height:18px;flex-shrink:0;color:#d97706}
.plan-alert a{color:#d97706;font-weight:700;text-decoration:underline;margin-left:2px}

/* ── HERO ── */
.social-hero{background:var(--sidebar);border-radius:var(--radius-lg);padding:28px 32px;margin-bottom:24px;position:relative;overflow:hidden;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px}
.social-hero::before{content:'';position:absolute;top:-60px;left:-60px;width:260px;height:260px;background:radial-gradient(circle,rgba(102,126,234,.35) 0%,transparent 70%);pointer-events:none}
.social-hero::after{content:'';position:absolute;bottom:-40px;right:-40px;width:180px;height:180px;background:radial-gradient(circle,rgba(118,75,162,.22) 0%,transparent 70%);pointer-events:none}
.hero-text{position:relative;z-index:1;flex:1;min-width:200px}
.hero-text h1{font-family:var(--font-display);font-size:1.45rem;font-weight:400;color:#fff;margin-bottom:5px;line-height:1.2}
.hero-text h1 span{background:var(--grad-pink);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
.hero-text p{font-size:.82rem;color:rgba(255,255,255,.45);line-height:1.6}
.hero-stats{display:flex;gap:20px;position:relative;z-index:1;flex-shrink:0}
.hero-stat{text-align:center}
.hero-stat-val{font-family:var(--font-display);font-size:1.7rem;font-weight:400;color:#fff;line-height:1}
.hero-stat-lbl{font-size:.65rem;color:rgba(255,255,255,.38);font-weight:700;text-transform:uppercase;letter-spacing:.07em;margin-top:4px}

/* ── SEARCH ── */
.search-wrap{margin-bottom:20px}
.search-inner{display:flex;align-items:center;gap:10px;background:var(--bg-card);border:1.5px solid var(--border-card);border-radius:50px;padding:5px 6px 5px 18px;transition:var(--transition);box-shadow:0 2px 12px rgba(102,126,234,.07)}
.search-inner:focus-within{border-color:var(--primary);box-shadow:0 0 0 3px rgba(102,126,234,.1)}
.search-icon-el{width:17px;height:17px;color:var(--text-3);flex-shrink:0}
#searchInput{flex:1;border:none;background:transparent;font-family:var(--font-body);font-size:.875rem;color:var(--text);outline:none;padding:8px 0;min-width:0}
#searchInput::placeholder{color:var(--text-3)}
.search-clear{display:none;width:30px;height:30px;border-radius:50%;background:var(--bg);border:1px solid var(--border-card);color:var(--text-3);align-items:center;justify-content:center;flex-shrink:0;transition:var(--transition);cursor:pointer}
.search-clear.visible{display:flex}
.search-clear:hover{background:rgba(239,68,68,.08);color:#ef4444;border-color:#fca5a5}
.search-clear svg{width:12px;height:12px}
.search-status{font-size:.75rem;color:var(--text-3);margin-top:8px;min-height:20px;display:none;align-items:center;gap:7px}
.search-status.show{display:flex}
.search-spinner{width:13px;height:13px;border:2px solid rgba(102,126,234,.2);border-top-color:var(--primary);border-radius:50%;animation:spin .65s linear infinite;flex-shrink:0}
@keyframes spin{to{transform:rotate(360deg)}}

/* ── RESULTS BAR ── */
.results-bar{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;flex-wrap:wrap;gap:8px}
.results-count{font-size:.8rem;color:var(--text-3)}
.results-count strong{color:var(--primary);font-size:.88rem}
.sort-lbl{font-size:.72rem;color:var(--text-3);display:flex;align-items:center;gap:4px}
.sort-lbl svg{width:12px;height:12px;color:var(--primary)}

/* ── GRID ── */
.social-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:18px;margin-bottom:32px;transition:opacity .2s ease}
.social-grid.loading{opacity:.45;pointer-events:none}

/* ── CARD ── */
.pf-card{background:var(--bg-card);border:1px solid var(--border-card);border-radius:22px;overflow:hidden;transition:transform .28s var(--ease),box-shadow .28s var(--ease),border-color .2s;position:relative;display:flex;flex-direction:column;animation:cardIn .3s ease both}
@keyframes cardIn{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:translateY(0)}}
.pf-card:hover{transform:translateY(-5px);box-shadow:0 16px 40px rgba(102,126,234,.16);border-color:rgba(102,126,234,.22)}

.pf-card-hero{height:280px;position:relative;overflow:hidden;flex-shrink:0}
.pf-card-hero::before{content:'';position:absolute;top:-30px;right:-30px;width:110px;height:110px;border-radius:50%;background:rgba(255,255,255,.1);pointer-events:none;z-index:2}
.pf-card-hero::after{content:'';position:absolute;bottom:0;left:0;right:0;height:70%;background:linear-gradient(to top,rgba(0,0,0,.68) 0%,rgba(0,0,0,.32) 38%,transparent 100%);pointer-events:none;z-index:2}

.pf-card-avatar-wrap{position:absolute;inset:0;z-index:1}
.pf-card-avatar{width:100%;height:100%;border-radius:0;border:none;display:flex;align-items:center;justify-content:center;font-family:var(--font-display);font-weight:400;font-size:4.2rem;color:#fff;overflow:hidden;box-shadow:none}
.pf-card-avatar img{width:100%;height:100%;object-fit:cover;object-position:center top;display:block;transition:transform .45s var(--ease)}
.pf-card:hover .pf-card-avatar img{transform:scale(1.06)}

/* Nom / titre / localisation superposés sur la photo, en bas du hero, pour une lecture immédiate */
.pf-card-overlay-info{position:absolute;left:0;right:0;bottom:0;z-index:3;padding:14px 16px 12px;text-align:left}
.pf-card-overlay-info .pf-card-name{color:#fff;text-align:left;text-shadow:0 2px 8px rgba(0,0,0,.4);font-size:1.05rem;margin-bottom:2px}
.pf-card-overlay-info .pf-card-titre{color:#fff !important;opacity:.95;text-align:left;text-shadow:0 1px 6px rgba(0,0,0,.4);font-size:.78rem}
.pf-card-overlay-info .pf-card-loc{color:rgba(255,255,255,.85);justify-content:flex-start;margin-bottom:0}

/* Bouton like : positionné en haut-droit du hero, au-dessus de la photo */
.pf-card-like-btn{
  position:absolute;top:12px;right:12px;z-index:5;
  width:38px;height:38px;border-radius:50%;
  background:rgba(255,255,255,.22);
  backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);
  border:1.5px solid rgba(255,255,255,.4);
  display:flex;align-items:center;justify-content:center;
  transition:var(--transition);cursor:pointer;flex-shrink:0;
  padding:0
}
.pf-card-like-btn:hover:not(:disabled){background:rgba(255,255,255,.38);transform:scale(1.12)}
.pf-card-like-btn:active:not(:disabled){transform:scale(.95)}
.pf-card-like-btn:disabled{cursor:not-allowed;opacity:.4}
.pf-card-like-btn svg{width:16px;height:16px;display:block;transition:var(--transition);pointer-events:none}

.pf-card-body{padding:14px 16px 18px;text-align:center;flex:1;display:flex;flex-direction:column;align-items:center}
.pf-card-name{font-family:var(--font-display);font-size:.93rem;font-weight:400;color:var(--text);margin-bottom:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;width:100%}
.pf-card-titre{font-size:.72rem;font-weight:700;margin-bottom:5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;width:100%}
.pf-card-loc{font-size:.67rem;color:var(--text-3);display:flex;align-items:center;justify-content:center;gap:3px;margin-bottom:12px}
.pf-card-loc svg{width:10px;height:10px;flex-shrink:0}

.pf-card-skills{display:flex;gap:4px;flex-wrap:wrap;justify-content:center;margin-bottom:14px;min-height:22px;width:100%}
.sk-pill{font-size:.6rem;font-weight:700;padding:3px 9px;border-radius:50px;white-space:nowrap;max-width:120px;overflow:hidden;text-overflow:ellipsis}
.sk-more{font-size:.6rem;font-weight:700;padding:3px 8px;border-radius:50px;background:var(--bg);color:var(--text-3);border:1px solid var(--border-card)}

.pf-card-stats{display:flex;justify-content:center;width:100%;border-top:1px solid var(--border-card);border-bottom:1px solid var(--border-card);margin-bottom:14px}
.pf-stat{flex:1;padding:9px 4px;text-align:center;border-right:1px solid var(--border-card)}
.pf-stat:last-child{border-right:none}
.pf-stat-val{font-family:var(--font-display);font-size:.9rem;font-weight:400;color:var(--text);line-height:1}
.pf-stat-lbl{font-size:.55rem;color:var(--text-3);font-weight:700;text-transform:uppercase;letter-spacing:.05em;margin-top:3px}

.pf-card-actions{display:flex;align-items:center;width:100%;margin-top:auto}
.btn-visit{flex:1;padding:10px 14px;border-radius:50px;color:#fff;font-weight:700;font-size:.78rem;text-align:center;transition:var(--transition);text-decoration:none;display:flex;align-items:center;justify-content:center;gap:5px;border:none;cursor:pointer;white-space:nowrap}
.btn-visit:hover{filter:brightness(1.1);transform:translateY(-1px)}
.btn-visit svg{width:12px;height:12px;flex-shrink:0}

/* ── EMPTY ── */
.social-empty{grid-column:1/-1;text-align:center;padding:60px 24px;background:var(--bg-card);border-radius:var(--radius-lg);border:2px dashed rgba(102,126,234,.18)}
.social-empty svg{width:52px;height:52px;stroke:var(--primary);fill:none;opacity:.35;margin:0 auto 14px;display:block}
.social-empty h3{font-family:var(--font-display);font-size:1.1rem;font-weight:400;color:var(--text);margin-bottom:6px}
.social-empty p{font-size:.83rem;color:var(--text-3)}

/* ── PAGINATION ── */
.pagination{display:flex;align-items:center;justify-content:center;gap:8px;margin-top:8px;flex-wrap:wrap}
.page-btn{min-width:38px;height:38px;padding:0 10px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:.82rem;font-weight:700;color:var(--text-2);background:var(--bg-card);border:1px solid var(--border-card);transition:var(--transition);text-decoration:none;cursor:pointer}
.page-btn:hover:not(.disabled){border-color:var(--primary);color:var(--primary);background:var(--grad-soft)}
.page-btn.active{background:var(--grad);color:#fff;border-color:transparent;box-shadow:0 4px 12px rgba(102,126,234,.3)}
.page-btn.disabled{opacity:.38;pointer-events:none}
.page-dots{color:var(--text-3);padding:0 2px;line-height:38px;font-size:.85rem}

/* ── TOAST ── */
#toast{position:fixed;bottom:20px;left:50%;transform:translateX(-50%) translateY(70px);background:var(--sidebar);color:#fff;padding:11px 18px;border-radius:var(--radius-sm);font-size:.83rem;font-weight:600;box-shadow:0 10px 30px rgba(18,17,42,.35);display:flex;align-items:center;gap:10px;z-index:10002;min-width:200px;max-width:calc(100vw - 40px);border:1px solid rgba(255,255,255,.08);transition:transform .35s cubic-bezier(.22,1,.36,1),opacity .3s;opacity:0;pointer-events:none}
#toast.show{transform:translateX(-50%) translateY(0);opacity:1;pointer-events:auto}
#toast svg{width:18px;height:18px;flex-shrink:0}



/* ══ RESPONSIVE ══════════════════════════ */
@media(max-width:1024px){.topbar{left:0;right:0;}
  
  
  .main{margin-left:0}
  
  .content{padding:16px}
  .topbar{padding:0 14px}
}
@media(max-width:900px){
  .social-grid{grid-template-columns:repeat(2,1fr);gap:14px}
}
@media(max-width:768px){
  .social-hero{padding:20px 18px}
  .hero-text h1{font-size:1.2rem}
  .hero-stat-val{font-size:1.4rem}
}
/* Mobile : 2 colonnes obligatoires */
@media(max-width:600px){
  :root{--header-h:56px}
  .content{padding:12px 10px}
  .topbar{padding:0 10px}
  .topbar-title{font-size:.88rem}
  .topbar-breadcrumb{display:none}
  .social-grid{grid-template-columns:repeat(2,1fr);gap:10px}
  .pf-card-hero{height:190px}
  .pf-card-avatar{font-size:2.8rem}
  .pf-card-overlay-info{padding:10px 10px 9px}
  .pf-card-overlay-info .pf-card-name{font-size:.86rem}
  .pf-card-overlay-info .pf-card-titre{font-size:.66rem}
  .pf-card-body{padding:10px 10px 14px}
  .pf-card-loc{font-size:.6rem;margin-bottom:8px}
  .pf-card-skills{gap:3px;margin-bottom:10px}
  .sk-pill,.sk-more{font-size:.55rem;padding:2px 7px}
  .pf-stat{padding:7px 2px}
  .pf-stat-val{font-size:.82rem}
  .pf-stat-lbl{font-size:.5rem}
  .btn-visit{font-size:.7rem;padding:8px 10px}
  .btn-visit svg{width:10px;height:10px}
  .pf-card-like-btn{width:30px;height:30px;top:7px;right:7px}
  .pf-card-like-btn svg{width:13px;height:13px}
  .social-hero{padding:16px 14px}
  .hero-text h1{font-size:1rem}
  .hero-text p{font-size:.72rem}
  .hero-stat-val{font-size:1.2rem}
  .hero-stat-lbl{font-size:.57rem}
}
@media(max-width:380px){
  .social-grid{gap:8px}
  .pf-card-hero{height:170px}
  .pf-card-body{padding:8px 8px 12px}
  .hero-stats{gap:12px}
}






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
        <polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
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


<!-- SIDEBAR -->
<?php include resource_path('views/user/partials/sidebar.php'); ?>

<!-- MAIN -->
<div class="main">
  <header class="topbar">
    <div class="topbar-left">
      <div style="min-width:0">
        <div class="topbar-title">Explorer les portfolios</div>
        <div class="topbar-breadcrumb">Communauté › Réseau social</div>
      </div>
    </div>
    <div class="topbar-right">
      <?php if ($isLoggedIn): ?>
      <a href="<?= BASE_PATH ?>/utilisateur/notifications" class="topbar-btn" id="notifBtn" title="Notifications">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/>
          <path d="M13.73 21a2 2 0 01-3.46 0"/>
        </svg>
        <?php $total_notif = ($nb_notifs ?? 0) + ($nb_support_unread ?? 0); if ($total_notif > 0): ?>
          <span class="notif-badge" id="notifBadge"><?= $total_notif > 99 ? '99+' : $total_notif ?></span>
        <?php else: ?>
          <span class="notif-badge" id="notifBadge" style="display:none">0</span>
        <?php endif; ?>
      </a>
      <?php else: ?>
      <a href="<?= BASE_PATH ?>/login" style="display:flex;align-items:center;gap:6px;padding:8px 14px;border-radius:50px;background:rgba(102,126,234,.1);border:1.5px solid rgba(102,126,234,.2);color:var(--primary);font-size:.78rem;font-weight:700;text-decoration:none;transition:all .25s">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
        Connexion
      </a>
      <a href="<?= BASE_PATH ?>/register" style="display:flex;align-items:center;gap:6px;padding:8px 14px;border-radius:50px;background:var(--grad);color:#fff;font-size:.78rem;font-weight:700;text-decoration:none;box-shadow:0 4px 12px rgba(102,126,234,.3);transition:all .25s">
        Inscription
      </a>
      <?php endif; ?>
    </div>
  </header>

  <div class="content">

    <?php if ($jours_restants !== null && $jours_restants <= 7 && $jours_restants > 0): ?>
    <div class="plan-alert">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
        <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
      </svg>
      Votre abonnement <strong><?= htmlspecialchars($user_plan_name) ?></strong> expire dans
      <strong><?= $jours_restants ?> jour<?= $jours_restants > 1 ? 's' : '' ?></strong>.
      <a href="<?= BASE_PATH ?>/utilisateur/abonnement">Renouveler maintenant →</a>
    </div>
    <?php endif; ?>

    <!-- Hero -->
    <div class="social-hero">
      <div class="hero-text">
        <h1>Découvrez des talents <span>inspirants</span> ✦</h1>
        <p id="heroDesc">Explorez <strong style="color:#fff"><?= $total_count ?></strong> portfolio<?= $total_count > 1 ? 's' : '' ?> de notre communauté. Likez les profils qui vous inspirent !</p>
      </div>
      <div class="hero-stats">
        <div class="hero-stat">
          <div class="hero-stat-val" id="heroTotal"><?= $total_count ?></div>
          <div class="hero-stat-lbl">Portfolios</div>
        </div>
        <div class="hero-stat">
          <div class="hero-stat-val" id="heroLikes">–</div>
          <div class="hero-stat-lbl">Likes</div>
        </div>
      </div>
    </div>

    <!-- Recherche live -->
    <div class="search-wrap">
      <div class="search-inner">
        <svg class="search-icon-el" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
        </svg>
        <input
          type="text"
          id="searchInput"
          placeholder="Rechercher par nom, titre, ville…"
          value="<?= htmlspecialchars($search) ?>"
          autocomplete="off"
          spellcheck="false"
        >
        <button class="search-clear <?= $search ? 'visible' : '' ?>" id="searchClear" onclick="clearSearch()" aria-label="Effacer la recherche">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
          </svg>
        </button>
      </div>
      <div class="search-status" id="searchStatus"></div>
    </div>

    <!-- Barre résultats -->
    <div class="results-bar">
      <div class="results-count" id="resultsCount">
        <strong><?= $total_count ?></strong> portfolio<?= $total_count > 1 ? 's' : '' ?> publiés
      </div>
      <div class="sort-lbl">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/>
          <line x1="8" y1="18" x2="21" y2="18"/>
          <line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/>
          <line x1="3" y1="18" x2="3.01" y2="18"/>
        </svg>
        Triés par popularité
      </div>
    </div>

    <!-- Grille -->
    <div class="social-grid" id="socialGrid">
      <?php if (empty($portfolios)): ?>
      <div class="social-empty">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
          <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/>
          <path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>
        </svg>
        <h3>Aucun portfolio publié</h3>
        <p>Aucun portfolio disponible pour le moment.</p>
      </div>
      <?php else: ?>
        <?php foreach ($portfolios as $pf):
          $hasPhoto = !empty($pf['photo_path']) && file_exists(ph_public_file($pf['photo_path']));
          $photoSrc = $hasPhoto ? BASE_PATH . '/' . htmlspecialchars($pf['photo_path']) : '';
          $c        = $pf['_colors'];
          echo renderCard([
            'id'      => $pf['id'],
            'slug'    => $pf['slug'],
            'fullname'=> trim($pf['nom'] . ' ' . $pf['prenom']),
            'initials'=> strtoupper(substr($pf['nom'] ?? 'H', 0, 1) . substr($pf['prenom'] ?? 'P', 0, 1)),
            'titre'   => $pf['titre'] ?: 'Portfolio professionnel',
            'loc'     => $pf['localisation'] ?? '',
            'skills'  => array_slice($pf['competences'], 0, 3),
            'more'    => max(0, count($pf['competences']) - 3),
            'views'   => (int)$pf['nb_visites'],
            'likes'   => (int)$pf['nb_likes'],
            'liked'   => (int)$pf['user_liked'] > 0,
            'own'     => ($pf['owner_id'] == $user_id),
            'photo'   => $photoSrc,
            'heroBg'  => $c['heroBg'],
            'primary' => $c['primary'],
            'pillBg'  => $c['pillBg'],
          ]);
        endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Pagination -->
    <div id="paginationWrap">
      <?= renderPagination($page, $total_pages, $search) ?>
    </div>

  </div>
</div>

<!-- MODAL CONNEXION REQUISE (visiteurs) -->
<div id="loginModal" style="display:none;position:fixed;inset:0;background:rgba(10,9,30,.78);z-index:10003;align-items:flex-end;justify-content:center;padding:0;backdrop-filter:blur(10px)">
  <div style="background:#fff;border-radius:24px 24px 0 0;width:100%;padding:28px 20px 36px;text-align:center;box-shadow:0 -20px 60px rgba(10,9,30,.3);animation:smUp .4s cubic-bezier(.22,1,.36,1) both">
    <div style="width:40px;height:4px;background:rgba(0,0,0,.12);border-radius:2px;margin:0 auto 20px"></div>
    <div style="width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,#667eea,#764ba2);display:flex;align-items:center;justify-content:center;margin:0 auto 16px;box-shadow:0 12px 30px rgba(102,126,234,.35)">
      <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" width="28" height="28"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>
    </div>
    <div style="font-family:var(--font-display);font-size:1.2rem;color:var(--text);margin-bottom:8px">Connexion requise ✨</div>
    <div style="font-size:.85rem;color:var(--text-3);line-height:1.6;margin-bottom:20px">Pour liker un portfolio et soutenir ses créateurs,<br>créez un compte gratuit ou connectez-vous !</div>
    <div style="display:flex;flex-direction:column;gap:10px">
      <a href="<?= BASE_PATH ?>/register" style="display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:14px 20px;border-radius:50px;background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;font-weight:700;font-size:.92rem;box-shadow:0 6px 20px rgba(102,126,234,.35);text-decoration:none">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="16" height="16"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
        Créer un compte gratuit
      </a>
      <a href="<?= BASE_PATH ?>/login" style="display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:12px 20px;border-radius:50px;background:#f4f3ff;border:1.5px solid rgba(102,126,234,.2);color:#667eea;font-weight:700;font-size:.85rem;text-decoration:none">
        J'ai déjà un compte — Me connecter
      </a>
      <button onclick="closeLoginModal()" style="background:none;border:none;color:#94a3b8;font-size:.82rem;margin-top:4px;cursor:pointer;text-decoration:underline;padding:8px;font-family:inherit">Continuer sans compte</button>
    </div>
  </div>
</div>

<!-- ══ PORTFOLIO PREVIEW MODAL ══ -->
<div id="portfolioPreviewModal" style="display:none;position:fixed;inset:0;z-index:10000;background:rgba(10,10,30,.82);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);align-items:center;justify-content:center;padding:12px;">
  <div style="background:#fff;border-radius:20px;width:100%;max-width:1200px;height:92vh;max-height:92vh;display:flex;flex-direction:column;box-shadow:0 40px 100px rgba(0,0,0,.45);overflow:hidden;animation:pfPopUp .25s ease;">
    <!-- Header -->
    <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid rgba(0,0,0,.07);flex-shrink:0;gap:12px;background:#fafafa;">
      <div style="display:flex;align-items:center;gap:8px;font-size:.9rem;font-weight:700;color:#1a1a2c;min-width:0;">
        <svg viewBox="0 0 24 24" fill="none" stroke="#667eea" stroke-width="2" style="width:16px;height:16px;flex-shrink:0"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
        <span id="pfPreviewTitle" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">Portfolio</span>
      </div>
      <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
        <a id="pfPreviewNewTab" href="#" target="_blank" rel="noopener"
           style="display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:50px;background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;font-size:.78rem;font-weight:700;text-decoration:none;box-shadow:0 3px 10px rgba(102,126,234,.3);transition:all .25s;">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:13px;height:13px;"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
          Ouvrir dans un onglet
        </a>
        <button onclick="closePortfolioPreview()" aria-label="Fermer"
           style="width:34px;height:34px;border-radius:50%;background:rgba(239,68,68,.08);border:none;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#ef4444;flex-shrink:0;transition:all .25s;">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px;"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
      </div>
    </div>
    <!-- URL bar -->
    <div style="display:flex;align-items:center;gap:8px;padding:7px 16px;background:#F4F3FF;border-bottom:1px solid rgba(0,0,0,.06);flex-shrink:0;">
      <div style="display:flex;gap:5px;flex-shrink:0;"><span style="width:10px;height:10px;border-radius:50%;background:rgba(100,116,139,.25);display:inline-block;"></span><span style="width:10px;height:10px;border-radius:50%;background:rgba(100,116,139,.25);display:inline-block;"></span><span style="width:10px;height:10px;border-radius:50%;background:rgba(100,116,139,.25);display:inline-block;"></span></div>
      <div style="flex:1;background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:50px;padding:5px 14px;font-size:.72rem;color:#4a5568;display:flex;align-items:center;gap:6px;overflow:hidden;">
        <svg viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2" style="width:11px;height:11px;flex-shrink:0;"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
        <span id="pfPreviewUrl" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"></span>
      </div>
    </div>
    <!-- Body -->
    <div style="flex:1;position:relative;min-height:0;">
      <div id="pfPreviewLoading" style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;background:#fff;z-index:2;transition:opacity .3s;">
        <div style="width:40px;height:40px;border:3px solid rgba(102,126,234,.15);border-top-color:#667eea;border-radius:50%;animation:pfSpin .8s linear infinite;"></div>
        <p style="font-size:.84rem;color:#94a3b8;font-weight:600;margin:0;">Chargement du portfolio…</p>
      </div>
      <iframe id="pfPreviewIframe" src="" title="Aperçu portfolio" style="width:100%;height:100%;border:none;display:block;" sandbox="allow-same-origin allow-scripts allow-forms allow-popups allow-popups-to-escape-sandbox"></iframe>
    </div>
  </div>
</div>
<style>
@keyframes pfPopUp { from { opacity:0; transform:scale(.96) translateY(12px); } to { opacity:1; transform:none; } }
@keyframes pfSpin  { to { transform:rotate(360deg); } }
@media(max-width:600px){ #portfolioPreviewModal > div { height:97vh; border-radius:12px; } }
</style>

<div id="toast" role="status" aria-live="polite">
  <svg viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
  <span id="toastMsg"></span>
</div>

<script>
const BASE_PATH   = '<?= BASE_PATH ?>';
const IS_LOGGED_IN = <?= $isLoggedIn ? 'true' : 'false' ?>;
let currentPage   = <?= $page ?>;
let totalPages    = <?= $total_pages ?>;
let currentQuery  = <?= json_encode($search) ?>;
let searchTimer   = null;
let abortCtrl     = null;

// ── SIDEBAR / MODALS ─────────────────────────

function openLogoutModal()  { document.getElementById('logoutModal').classList.add('open'); document.body.style.overflow='hidden'; }
function closeLogoutModal() { document.getElementById('logoutModal').classList.remove('open'); document.body.style.overflow=''; }

// ── Portfolio Preview Modal ────────────────────────
function openPortfolioPreview(url, slug) {
  const modal   = document.getElementById('portfolioPreviewModal');
  const iframe  = document.getElementById('pfPreviewIframe');
  const loading = document.getElementById('pfPreviewLoading');
  const title   = document.getElementById('pfPreviewTitle');
  const urlBar  = document.getElementById('pfPreviewUrl');
  const newTab  = document.getElementById('pfPreviewNewTab');
  title.textContent = slug ? decodeURIComponent(slug) : 'Portfolio';
  urlBar.textContent = url.replace(/^https?:\/\//, '');
  newTab.href = url;
  loading.style.opacity = '1';
  loading.style.pointerEvents = 'auto';
  iframe.src = '';
  iframe.onload = function() {
    loading.style.opacity = '0';
    loading.style.pointerEvents = 'none';
  };
  iframe.src = url;
  modal.style.display = 'flex';
  document.body.style.overflow = 'hidden';
}
function closePortfolioPreview() {
  const modal  = document.getElementById('portfolioPreviewModal');
  const iframe = document.getElementById('pfPreviewIframe');
  modal.style.display = 'none';
  iframe.src = '';
  document.body.style.overflow = '';
}
document.getElementById('portfolioPreviewModal').addEventListener('click', function(e) {
  if (e.target === this) closePortfolioPreview();
});
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') { closeLogoutModal(); closePortfolioPreview(); }
});
function openLoginModal()  { const m=document.getElementById('loginModal'); m.style.display='flex'; document.body.style.overflow='hidden'; }
function closeLoginModal() { const m=document.getElementById('loginModal'); m.style.display='none'; document.body.style.overflow=''; }
document.getElementById('loginModal').addEventListener('click', e => { if(e.target===e.currentTarget) closeLoginModal(); });
document.getElementById('logoutModal').addEventListener('click', e => { if (e.target === e.currentTarget) closeLogoutModal(); });
// Escape key handled above

// ── LIVE SEARCH ───────────────────────────────
const searchInput  = document.getElementById('searchInput');
const searchClear  = document.getElementById('searchClear');
const searchStatus = document.getElementById('searchStatus');
const socialGrid   = document.getElementById('socialGrid');
const resultsCount = document.getElementById('resultsCount');
const paginWrap    = document.getElementById('paginationWrap');
const heroTotal    = document.getElementById('heroTotal');
const heroLikes    = document.getElementById('heroLikes');

searchInput.addEventListener('input', () => {
  const val = searchInput.value; // garder les espaces pour l'affichage
  searchClear.classList.toggle('visible', val.trim().length > 0);
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => doSearch(val.trim(), 1), 280);
});
searchInput.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });

function clearSearch() {
  searchInput.value = '';
  searchClear.classList.remove('visible');
  doSearch('', 1);
  searchInput.focus();
}

async function doSearch(query, page) {
  currentQuery = query;
  currentPage  = page;

  // Spinner
  searchStatus.innerHTML = '<div class="search-spinner"></div> Recherche en cours…';
  searchStatus.classList.add('show');
  searchStatus.style.color = '';
  socialGrid.classList.add('loading');

  if (abortCtrl) abortCtrl.abort();
  abortCtrl = new AbortController();

  try {
    const url = new URL(window.location.pathname, window.location.origin);
    url.searchParams.set('ajax', '1');
    url.searchParams.set('q', query);
    url.searchParams.set('page', String(page));

    const res  = await fetch(url.toString(), { signal: abortCtrl.signal });
    const data = await res.json();

    if (!data.success) throw new Error(data.message || 'Erreur serveur');

    renderGrid(data.cards);
    updateResultsBar(data.total, query);
    renderPaginJS(data.total_pages, page, query);
    updateHero(data.total, data.cards);
    totalPages = data.total_pages;

    // Mettre à jour l'URL proprement
    const newUrl = new URL(window.location.href);
    query ? newUrl.searchParams.set('q', query) : newUrl.searchParams.delete('q');
    page > 1 ? newUrl.searchParams.set('page', String(page)) : newUrl.searchParams.delete('page');
    history.replaceState({}, '', newUrl.toString());

    searchStatus.classList.remove('show');

  } catch (err) {
    if (err.name === 'AbortError') return;
    searchStatus.innerHTML = '⚠ Erreur lors de la recherche.';
    searchStatus.style.color = '#f87171';
  } finally {
    socialGrid.classList.remove('loading');
  }
}

function renderGrid(cards) {
  if (!cards || cards.length === 0) {
    socialGrid.innerHTML = `
      <div class="social-empty">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
          <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/>
          <circle cx="9" cy="7" r="4"/>
          <path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>
        </svg>
        <h3>Aucun résultat</h3>
        <p>Essayez d'autres mots-clés ou vérifiez l'orthographe.</p>
      </div>`;
    return;
  }
  socialGrid.innerHTML = cards.map((c, i) => buildCard(c, i * 35)).join('');
}

function buildCard(c, delay) {
  const avatar = c.photo
    ? `<img src="${esc(c.photo)}" alt="" loading="lazy">`
    : esc(c.initials);

  const skillsHtml = [
    ...c.skills.map(s => `<span class="sk-pill" style="background:${c.pillBg};color:${c.primary};border:1px solid ${c.primary}22">${esc(s)}</span>`),
    c.more > 0 ? `<span class="sk-more">+${c.more}</span>` : ''
  ].join('') || '<span style="font-size:.6rem;color:var(--text-3);font-style:italic">Aucune compétence</span>';

  const locHtml = c.loc
    ? `<div class="pf-card-loc">
         <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
           <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/>
           <circle cx="12" cy="10" r="3"/>
         </svg>${esc(c.loc)}</div>`
    : '';

  const likedCls  = c.liked ? 'liked' : '';
  const svgStyle  = c.liked ? 'fill:#ff4d6d;stroke:#ff4d6d' : 'fill:none;stroke:#fff';
  // Visiteur non connecté → ouvre le modal de connexion ; propre portfolio → désactivé
  const lkOnClick = c.own ? '' : `onclick="toggleLike(${c.id})"`;
  const lkDisable = c.own ? 'disabled title="Votre portfolio"' : `title="${c.liked ? 'Retirer le like' : 'Liker'}"`;
  const views     = Number(c.views).toLocaleString('fr-FR');

  return `
<div class="pf-card" id="card-${c.id}" style="animation-delay:${delay}ms">
  <div class="pf-card-hero" style="background:${c.heroBg}">
    <div class="pf-card-avatar-wrap">
      <div class="pf-card-avatar" style="background:${c.heroBg}">${avatar}</div>
    </div>
    <button class="pf-card-like-btn ${likedCls}" id="like-btn-${c.id}"
            ${lkOnClick} ${lkDisable} aria-label="Like">
      <svg viewBox="0 0 24 24" stroke-width="2.2" style="${svgStyle}">
        <path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/>
      </svg>
    </button>
    <div class="pf-card-overlay-info">
      <div class="pf-card-name">${esc(c.fullname || 'Profil')}</div>
      <div class="pf-card-titre">${esc(c.titre)}</div>
      ${locHtml}
    </div>
  </div>
  <div class="pf-card-body">
    <div class="pf-card-skills">${skillsHtml}</div>
    <div class="pf-card-stats">
      <div class="pf-stat">
        <div class="pf-stat-val">${views}</div>
        <div class="pf-stat-lbl">Vues</div>
      </div>
      <div class="pf-stat">
        <div class="pf-stat-val like-val-${c.id}">${c.likes}</div>
        <div class="pf-stat-lbl">❤ Likes</div>
      </div>
    </div>
    <div class="pf-card-actions">
      <button onclick="openPortfolioPreview('${BASE_PATH}/portfolio/${encodeURIComponent(c.slug)}', '${esc(c.slug)}')"
         class="btn-visit" style="background:${c.heroBg};box-shadow:0 3px 10px ${c.primary}44;border:none;cursor:pointer;width:100%;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
          <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
          <circle cx="12" cy="12" r="3"/>
        </svg>
        Voir le portfolio
      </button>
    </div>
  </div>
</div>`;
}

function updateResultsBar(total, query) {
  resultsCount.innerHTML = query
    ? `<strong>${total}</strong> résultat${total > 1 ? 's' : ''} pour « ${esc(query)} »`
    : `<strong>${total}</strong> portfolio${total > 1 ? 's' : ''} publiés`;
}

function updateHero(total, cards) {
  if (heroTotal) heroTotal.textContent = total;
  if (heroLikes) {
    let likes = 0;
    cards.forEach(c => { likes += c.likes || 0; });
    heroLikes.textContent = likes;
  }
}

function renderPaginJS(tp, pg, query) {
  if (tp <= 1) { paginWrap.innerHTML = ''; return; }
  const q = query ? '&q=' + encodeURIComponent(query) : '';
  let html = '<div class="pagination">';
  html += paginBtn('‹', pg - 1, pg <= 1, q);
  for (let i = 1; i <= tp; i++) {
    if (i === 1 || i === tp || Math.abs(i - pg) <= 1) {
      html += `<a class="page-btn ${i === pg ? 'active' : ''}" data-page="${i}" href="?page=${i}${q}">${i}</a>`;
    } else if (Math.abs(i - pg) === 2) {
      html += '<span class="page-dots">…</span>';
    }
  }
  html += paginBtn('›', pg + 1, pg >= tp, q);
  html += '</div>';
  paginWrap.innerHTML = html;
  paginWrap.querySelectorAll('.page-btn:not(.disabled)').forEach(btn => {
    btn.addEventListener('click', e => {
      e.preventDefault();
      const p = parseInt(btn.dataset.page);
      if (!isNaN(p)) { doSearch(currentQuery, p); window.scrollTo({top:0,behavior:'smooth'}); }
    });
  });
}

function paginBtn(label, p, disabled, q) {
  const cls = disabled ? 'disabled' : '';
  const svg = label === '‹'
    ? `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><polyline points="15 18 9 12 15 6"/></svg>`
    : `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><polyline points="9 18 15 12 9 6"/></svg>`;
  return `<a class="page-btn ${cls}" data-page="${p}" href="?page=${p}${q}">${svg}</a>`;
}

// Relier la pagination PHP initiale
document.querySelectorAll('#paginationWrap .page-btn:not(.disabled)').forEach(btn => {
  btn.addEventListener('click', e => {
    e.preventDefault();
    const p = parseInt(btn.dataset.page);
    if (!isNaN(p)) { doSearch(currentQuery, p); window.scrollTo({top:0,behavior:'smooth'}); }
  });
});

// ── LIKE ──────────────────────────────────────
async function toggleLike(portfolioId) {
  if (!IS_LOGGED_IN) {
    openLoginModal();
    return;
  }
  const btn = document.getElementById('like-btn-' + portfolioId);
  if (!btn || btn.disabled) return;
  btn.disabled = true;

  try {
    const res  = await fetch(BASE_PATH + '/api/utilisateur/portfolio/like', {
      method : 'POST',
      headers: { 'Content-Type': 'application/json' },
      body   : JSON.stringify({ portfolio_id: portfolioId })
    });
    const data = await res.json();

    if (data.success) {
      const liked = data.liked;
      const count = data.count;

      btn.classList.toggle('liked', liked);
      const svg = btn.querySelector('svg');
      if (svg) svg.style.cssText = liked ? 'fill:#ff4d6d;stroke:#ff4d6d' : 'fill:none;stroke:#fff';

      const valEl = document.querySelector('.like-val-' + portfolioId);
      if (valEl) valEl.textContent = count;

      // Recalcul total hero
      let tot = 0;
      document.querySelectorAll('[class*="like-val-"]').forEach(el => { tot += parseInt(el.textContent) || 0; });
      if (heroLikes) heroLikes.textContent = tot;

      showToast(liked ? '❤️ Portfolio liké !' : '💔 Like retiré', liked ? 'success' : 'info');
    } else {
      showToast('⚠ ' + (data.message || 'Erreur'), 'error');
    }
  } catch (e) {
    showToast('⚠ Erreur réseau', 'error');
  }
  btn.disabled = false;
}

// ── TOAST ─────────────────────────────────────
let toastTimer = null;
function showToast(msg, type = 'success') {
  const t   = document.getElementById('toast');
  const svg = t.querySelector('svg');
  document.getElementById('toastMsg').textContent = msg;
  svg.setAttribute('stroke', type === 'error' ? '#f87171' : type === 'info' ? '#94a3b8' : '#22c55e');
  t.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => t.classList.remove('show'), 3200);
}

// ── ESCAPE HTML ───────────────────────────────
function esc(str) {
  if (!str) return '';
  return String(str)
    .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
    .replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}

// ── INIT ──────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  let tot = 0;
  document.querySelectorAll('[class*="like-val-"]').forEach(el => { tot += parseInt(el.textContent) || 0; });
  if (heroLikes) heroLikes.textContent = tot;
});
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
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>