<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Historique de paiement — <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-sidebar.css?v=<?= (int) @filemtime(public_path('css/ph-sidebar.css')) ?>">
<style>
:root {
    --bg:#F4F3FF; --bg-card:#FFFFFF; --sidebar:#12112a; --sidebar-border:rgba(255,255,255,.04);
    --text:#1a1a2c; --text-2:#4a5568; --text-3:#94a3b8;
    --accent:#173dff; --accent-2:#1230d6;
    --grad:#173dff;
    --grad-soft:rgba(23,61,255,.09);
    --border:rgba(23,61,255,.15); --border-card:rgba(0,0,0,.07);
    --shadow:0 4px 24px rgba(23,61,255,.12); --shadow-lg:0 20px 60px rgba(23,61,255,.2);
    --radius:16px; --radius-sm:10px; --radius-lg:24px;
    --sidebar-w:268px; --header-h:68px;
    --font-display:'Instrument Serif',Georgia,serif; --font-body:'Nunito',sans-serif;
    --ease:cubic-bezier(.4,0,.2,1); --transition:all .25s var(--ease);
    --success:#16a34a; --success-soft:rgba(34,197,94,.1);
    --warning:#d97706; --warning-soft:rgba(245,158,11,.1);
    --danger:#dc2626;  --danger-soft:rgba(239,68,68,.1);
    --info:#0891b2;    --info-soft:rgba(8,145,178,.1);
    --surface:var(--bg-card);
}
html{height:100%}
body{font-family:var(--font-body);background:var(--bg);color:var(--text);min-height:100vh;display:flex;overflow-x:hidden;width:100%}
a{text-decoration:none;color:inherit}
button{cursor:pointer;border:none;background:none;font-family:var(--font-body)}
::-webkit-scrollbar{width:4px}
::-webkit-scrollbar-thumb{background:rgba(23,61,255,.2);border-radius:10px}

/* FIXES RESPONSIFS GLOBAUX */
html,body{max-width:100%;overflow-x:hidden}
*,*::before,*::after{box-sizing:border-box}
.main{min-width:0;max-width:100%}

/* ── SIDEBAR ─────────────────────────────────── */





































/* ── MAIN ────────────────────────────────────── */
.main{margin-left:var(--sidebar-w);flex:1;min-height:100vh;display:flex;flex-direction:column;min-width:0;overflow-x:hidden;padding-top:var(--header-h)}
.topbar{height:var(--header-h);background:rgba(244,243,255,.94);backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);border-bottom:1px solid rgba(23,61,255,.1);display:flex;align-items:center;justify-content:space-between;padding:0 32px;position:fixed;top:0;left:var(--sidebar-w);right:0;z-index:100}
.topbar-left{display:flex;align-items:center;gap:14px;min-width:0}
.topbar-title{font-family:var(--font-display);font-size:1.25rem;font-weight:400;font-style:italic;color:var(--text);line-height:1}
.topbar-breadcrumb{font-size:.72rem;color:var(--text-3);margin-top:2px}
.topbar-right{display:flex;align-items:center;gap:8px;flex-shrink:0}
.topbar-btn{position:relative;width:40px;height:40px;border-radius:11px;display:flex;align-items:center;justify-content:center;background:var(--bg-card);border:1px solid rgba(23,61,255,.12);color:var(--text-2);transition:var(--transition);text-decoration:none;cursor:pointer}
.topbar-btn:hover{background:var(--grad-soft);border-color:var(--border);color:var(--accent)}
.topbar-btn svg{width:18px;height:18px;stroke-width:2;fill:none;stroke:currentColor}
.notif-badge{position:absolute;top:-6px;right:-6px;min-width:18px;height:18px;background:#ef4444;color:#fff;font-size:.62rem;font-weight:600;border-radius:8px;padding:0 4px;display:flex;align-items:center;justify-content:center;border:2px solid var(--bg);line-height:1;box-sizing:border-box;white-space:nowrap;pointer-events:none}

.content{flex:1;padding:28px;max-width:1160px;width:100%;box-sizing:border-box;overflow-x:hidden}
.page-header{margin-bottom:24px}
.page-header h1{font-family:var(--font-display);font-size:2rem;font-weight:400;font-style:italic;line-height:1.2;margin-bottom:6px}
.page-header h1 span{background:var(--grad);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
.page-header p{color:var(--text-3);font-size:.9rem}

/* ── TABS ────────────────────────────────────── */
.tabs-wrap{display:flex;align-items:center;gap:5px;background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:5px;margin-bottom:20px;overflow-x:auto;-webkit-overflow-scrolling:touch;scrollbar-width:none}
.tabs-wrap::-webkit-scrollbar{display:none}
.tab-btn{display:flex;align-items:center;gap:7px;padding:9px 16px;border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.82rem;font-weight:600;color:var(--text-3);transition:all .2s;cursor:pointer;white-space:nowrap;background:transparent;flex-shrink:0;border:none}
.tab-btn svg{width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}
.tab-btn:hover{color:var(--text-2);background:var(--bg)}
.tab-btn.active{background:var(--grad);color:#fff;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.tab-count{display:inline-flex;background:rgba(255,255,255,.25);color:inherit;font-size:.64rem;font-weight:600;padding:1px 6px;border-radius:50px;margin-left:1px}
.tab-btn:not(.active) .tab-count{background:rgba(23,61,255,.1);color:var(--accent)}

/* ── STATS ───────────────────────────────────── */
.stats-row{display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-bottom:20px}
.scard{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:18px;display:flex;align-items:center;gap:14px;box-shadow:var(--shadow)}
.scard-icon{width:48px;height:48px;border-radius:13px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.scard-icon svg{width:22px;height:22px;stroke:#fff;fill:none;stroke-width:2}
/* Couleurs distinctes par carte */
.scard-icon.ic-total{background:var(--grad);box-shadow:0 1px 2px rgba(16,24,40,.08)}
.scard-icon.ic-success{background:#059669;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.scard-icon.ic-pending{background:#d97706;box-shadow:0 6px 16px rgba(217,119,6,.3)}
.scard-icon.ic-failed{background:#dc2626;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.scard-icon.ic-money{background:#0891b2;box-shadow:0 6px 16px rgba(8,145,178,.3)}
.scard-content{flex:1;min-width:0}
.scard-val{font-family:var(--font-display);font-size:1.9rem;font-weight:400;color:var(--text);line-height:1}
.scard-lbl{font-size:10px;font-weight:600;color:var(--text-3);text-transform:none;letter-spacing:0;margin-top:5px}

/* ── TOOLBAR ─────────────────────────────────── */
.toolbar{display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap;align-items:center}
.search-wrap{position:relative;flex:1;min-width:180px}
.search-wrap svg{position:absolute;left:11px;top:50%;transform:translateY(-50%);width:15px;height:15px;stroke:var(--text-3);fill:none;stroke-width:2;pointer-events:none}
.search-inp{width:100%;padding:9px 12px 9px 34px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:13px;color:var(--text);background:var(--bg-card);outline:none;transition:border-color .18s}
.search-inp:focus{border-color:var(--accent)}
.fsel{padding:9px 12px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:13px;color:var(--text);background:var(--bg-card);cursor:pointer;outline:none;flex-shrink:0}
.tx-count{font-size:12px;color:var(--text-3);font-weight:600;margin-left:auto;white-space:nowrap}

/* ── TABLE desktop ───────────────────────────── */
.table-card{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;box-shadow:var(--shadow)}
.table-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch}
table.tx-table{width:100%;border-collapse:collapse;min-width:680px}
.tx-table th{padding:10px 14px;text-align:left;font-size:10.5px;font-weight:600;color:var(--text-3);text-transform:none;letter-spacing:0;background:var(--bg);border-bottom:1px solid var(--border);white-space:nowrap}
.tx-table td{padding:11px 14px;border-bottom:1px solid var(--border);font-size:13px;color:var(--text);vertical-align:middle}
.tx-table tr:last-child td{border-bottom:none}
.tx-table tr:hover td{background:rgba(23,61,255,.02)}
.amount{font-family:var(--font-display);font-size:15px;font-weight:400;color:var(--text);white-space:nowrap}
/* Pills de statut avec couleurs distinctes */
.statut-pill{display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:600;padding:3px 10px;border-radius:8px}
.statut-pill::before{content:'';width:6px;height:6px;border-radius:50%;background:currentColor}
.statut-pill.success{background:var(--success-soft);color:var(--success)}
.statut-pill.pending{background:var(--warning-soft);color:var(--warning)}
.statut-pill.failed,.statut-pill.cancelled{background:var(--danger-soft);color:var(--danger)}
/* Badges de type */
.type-badge{font-size:11px;font-weight:600;padding:2px 9px;border-radius:8px;white-space:nowrap}
.type-badge.cv{background:rgba(8,145,178,.1);color:#0891b2}
.type-badge.portfolio{background:rgba(23,61,255,.1);color:var(--accent)}
.type-badge.abonnement{background:rgba(5,150,105,.1);color:#059669}
.empty-tx{text-align:center;padding:40px;color:var(--text-3);font-size:13px}
.btn-detail{display:inline-flex;align-items:center;justify-content:center;gap:5px;padding:5px 12px;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:var(--bg);color:var(--text-2);font-family:var(--font-body);font-size:12px;font-weight:600;cursor:pointer;transition:all .18s;white-space:nowrap}
.btn-detail:hover{border-color:var(--accent);color:var(--accent);background:rgba(23,61,255,.08)}
.btn-detail svg{width:13px;height:13px;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}

/* ── MOBILE CARDS ────────────────────────────── */
.mobile-list{display:none;flex-direction:column;gap:10px}
/* D-059 : détail du paiement réel sous le montant et le moyen */
.tx-sub{font-size:11px;color:var(--text-3);font-weight:500;margin-top:2px}
.tx-moyen{font-size:12px;color:var(--text-2);max-width:170px}
.tx-nonverif{color:var(--text-3);font-style:italic}
.m-card{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:14px;transition:transform .15s}
.m-card:active{transform:scale(.99)}
.m-card-top{display:flex;align-items:center;gap:10px;margin-bottom:10px}
.m-card-info{flex:1;min-width:0}
.m-card-type{font-weight:600;font-size:13.5px;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.m-card-ref{font-size:11px;color:var(--text-3);font-family:monospace;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:1px}
.m-card-mid{display:flex;align-items:center;justify-content:space-between;margin-bottom:10px}
.m-card-amount{font-family:var(--font-display);font-size:1.4rem;font-weight:400;color:var(--text)}
.m-card-foot{display:flex;align-items:center;justify-content:space-between;padding-top:10px;border-top:1px solid var(--border)}
.m-card-date{font-size:11px;color:var(--text-3);font-weight:600}
.m-card-btn{display:inline-flex;align-items:center;gap:5px;padding:6px 14px;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:var(--bg);color:var(--text-2);font-family:var(--font-body);font-size:12px;font-weight:600;cursor:pointer;transition:all .18s}
.m-card-btn:hover{border-color:var(--accent);color:var(--accent)}
.m-card-btn svg{width:13px;height:13px;stroke:currentColor;fill:none;stroke-width:2}

/* ── DETAIL MODAL ────────────────────────────── */
.detail-overlay{display:none;position:fixed;inset:0;background:rgba(10,14,36,.65);backdrop-filter:blur(6px);z-index:9000;align-items:flex-end;justify-content:center;padding:0}
.detail-overlay.open{display:flex;animation:fadeInM .2s ease}
@keyframes fadeInM{from{opacity:0}to{opacity:1}}
.detail-modal{background:var(--bg-card);width:100%;max-width:520px;border-radius:22px 22px 0 0;max-height:92vh;overflow-y:auto;box-shadow:0 -8px 60px rgba(0,0,0,.25);animation:slideUp .3s cubic-bezier(.4,0,.2,1)}
@keyframes slideUp{from{transform:translateY(100%)}to{transform:translateY(0)}}
.detail-handle{width:40px;height:4px;background:var(--border);border-radius:4px;margin:12px auto 0}
.detail-header{padding:16px 20px 14px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
.detail-title{font-family:var(--font-display);font-size:17px;font-weight:400;color:var(--text)}
.detail-close{width:34px;height:34px;border-radius:var(--radius-sm);background:var(--bg);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;cursor:pointer;color:var(--text-2);transition:all .18s;flex-shrink:0}
.detail-close:hover{background:var(--danger-soft);color:var(--danger)}
.detail-close svg{width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2.5}
.detail-body{padding:20px}
/* Amount hero — couleur selon statut */
.detail-amount-hero{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;background:var(--bg);border:1px solid var(--border);border-radius:var(--radius);margin-bottom:16px}
.detail-amount-hero.s-success{background:rgba(5,150,105,.06);border-color:rgba(5,150,105,.2)}
.detail-amount-hero.s-pending{background:rgba(217,119,6,.06);border-color:rgba(217,119,6,.2)}
.detail-amount-hero.s-failed{background:rgba(220,38,38,.06);border-color:rgba(220,38,38,.2)}
.detail-amount-val{font-family:var(--font-display);font-size:2rem;font-weight:400;color:var(--text);line-height:1}
.detail-amount-devise{font-size:13px;color:var(--text-3);font-weight:600;margin-top:4px}
.detail-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px}
.detail-item{background:var(--bg);border-radius:var(--radius-sm);padding:12px 14px}
.detail-item.full{grid-column:1/-1}
.detail-lbl{font-size:10.5px;font-weight:600;color:var(--text-3);text-transform:none;letter-spacing:0;margin-bottom:5px}
.detail-val{font-size:13px;font-weight:600;color:var(--text);word-break:break-all}
.detail-val.mono{font-family:'Courier New',monospace;font-size:11.5px;color:var(--text-2);word-break:break-all}
.detail-val.muted{color:var(--text-3);font-weight:600}

/* ── LOGOUT MODAL ────────────────────────────── */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(18,17,42,.6);backdrop-filter:blur(5px);z-index:9999;align-items:center;justify-content:center}
.modal-overlay.open{display:flex;animation:fadeInLM .2s ease}
@keyframes fadeInLM{from{opacity:0}to{opacity:1}}
.modal-box{background:var(--bg-card);border-radius:var(--radius-lg);padding:36px 32px;max-width:400px;width:calc(100% - 32px);text-align:center;box-shadow:var(--shadow-lg);animation:popUpLM .25s ease}
@keyframes popUpLM{from{transform:translateY(16px);opacity:0}to{transform:translateY(0);opacity:1}}
.modal-icon{width:60px;height:60px;border-radius:18px;background:rgba(220,38,38,.08);display:flex;align-items:center;justify-content:center;margin:0 auto 18px}
.modal-icon svg{width:26px;height:26px;stroke:#dc2626;fill:none}
.modal-title{font-family:var(--font-display);font-size:1.4rem;font-weight:600;color:var(--text);margin-bottom:8px}
.modal-sub{font-size:.88rem;color:var(--text-3);line-height:1.65;margin-bottom:24px}
.modal-actions{display:flex;gap:10px}
.modal-actions .btn-sm{flex:1;justify-content:center}
.btn-sm{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:8px;font-size:.8rem;font-weight:600;transition:var(--transition);text-decoration:none;cursor:pointer;border:none;white-space:nowrap}
.btn-sm.outline{background:var(--bg-card);border:1.5px solid var(--border-card);color:var(--text-2)}
.btn-sm.outline:hover{border-color:rgba(23,61,255,.3);color:var(--accent)}
.btn-sm.danger{background:#dc2626;color:#fff}
.btn-sm.danger:hover{background:#b91c1c;transform:none}
.btn-sm svg{width:13px;height:13px}

/* ── RESPONSIVE ──────────────────────────────── */
@media(min-width:640px){
    .detail-overlay{align-items:center;padding:16px}
    .detail-modal{border-radius:20px;max-height:88vh}
    @keyframes slideUp{from{transform:scale(.94);opacity:0}to{transform:scale(1);opacity:1}}
    .detail-handle{display:none}
}
@media(max-width:1200px){.stats-row{grid-template-columns:repeat(3,1fr)}}
@media(max-width:900px){.toolbar{flex-direction:column;align-items:stretch}.search-wrap{max-width:none}.fsel{width:100%}.tx-count{margin-left:0}.stats-row{grid-template-columns:repeat(3,1fr)}}
/* Sidebar responsive — doit être avant le masquage de la table */
@media(max-width:1024px){
    
    
    .main{margin-left:0}
    .topbar{left:0!important;right:0!important;padding:0 18px;}
    
}
@media(max-width:768px){
    
    
    .main{margin-left:0}
    .topbar{left:0!important;right:0!important;padding:0 14px;}
    
    .content{padding:16px}
    /* Masquer la table et afficher les cards mobiles dès 768px */
    .table-card{display:none}
    .mobile-list{display:flex}
    .stats-row{grid-template-columns:repeat(2,1fr)}
}
@media(max-width:480px){
    .stats-row{grid-template-columns:1fr 1fr}
    .detail-grid{grid-template-columns:1fr}
    .content{padding:12px}
    .page-header h1{font-size:1.5rem}
    .m-card{padding:12px}
}






</style>
</head>
<body>

<script>

function openLogoutModal(){var m=document.getElementById("logoutModal");if(m)m.classList.add("open");}
function closeLogoutModal(){var m=document.getElementById("logoutModal");if(m)m.classList.remove("open");}
</script>

<?php include resource_path('views/user/partials/sidebar.php'); ?>

<div class="main">
    <header class="topbar">
        <div class="topbar-left">
            <div>
                <div class="topbar-title">Historique de paiement</div>
                <div class="topbar-breadcrumb">Accueil &rsaquo; Paiements</div>
            </div>
        </div>
        <div class="topbar-right">
            <a href="<?= BASE_PATH ?>/utilisateur/notifications" class="topbar-btn" title="Notifications">
                <svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
                <?php if ($total_notif_badge > 0): ?><span class="notif-badge" id="notifBadge"><?= $total_notif_badge > 99 ? '99+' : $total_notif_badge ?></span><?php else: ?><span class="notif-badge" id="notifBadge" style="display:none">0</span><?php endif; ?>
            </a>
        </div>
    </header>

    <div class="content">
        <div class="page-header">
            <h1>Historique de <span>paiement</span></h1>
            <p>Consultez toutes vos transactions et paiements effectués sur la plateforme.</p>
        </div>

        <!-- TABS -->
        <div class="tabs-wrap">
            <button class="tab-btn active" id="tab-all" onclick="switchTab('all')">
                <svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                Toutes <span class="tab-count" id="cnt-all"><?= $totalTx ?></span>
            </button>
            <button class="tab-btn" id="tab-portfolio" onclick="switchTab('portfolio')">
                <svg viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                Portfolios <span class="tab-count" id="cnt-portfolio"><?= count(array_filter($transactions, fn($t) => strtolower($t['type_label'] ?? '') === 'portfolio')) ?></span>
            </button>
            <button class="tab-btn" id="tab-cv" onclick="switchTab('cv')">
                <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                CV <span class="tab-count" id="cnt-cv"><?= count(array_filter($transactions, fn($t) => strtolower($t['type_label'] ?? '') === 'cv')) ?></span>
            </button>
            <button class="tab-btn" id="tab-abonnement" onclick="switchTab('abonnement')">
                <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                Abonnements <span class="tab-count" id="cnt-abonnement"><?= count(array_filter($transactions, fn($t) => strtolower($t['type_label'] ?? '') === 'abonnement')) ?></span>
            </button>
        </div>

        <!-- STATS — couleurs distinctes par carte -->
        <div class="stats-row">
            <div class="scard">
                <div class="scard-icon ic-total"><svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg></div>
                <div class="scard-content"><div class="scard-val" id="statTotal"><?= number_format($totalTx) ?></div><div class="scard-lbl">Total</div></div>
            </div>
            <div class="scard">
                <div class="scard-icon ic-success"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg></div>
                <div class="scard-content"><div class="scard-val" id="statSucces"><?= number_format($nbSucces) ?></div><div class="scard-lbl">Réussis</div></div>
            </div>
            <div class="scard">
                <div class="scard-icon ic-pending"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></div>
                <div class="scard-content"><div class="scard-val" id="statAttente"><?= number_format($nbAttente) ?></div><div class="scard-lbl">En attente</div></div>
            </div>
            <div class="scard">
                <div class="scard-icon ic-failed"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg></div>
                <div class="scard-content"><div class="scard-val" id="statEchec"><?= number_format($nbEchec) ?></div><div class="scard-lbl">Échoués</div></div>
            </div>
            <div class="scard">
                <div class="scard-icon ic-money"><svg viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg></div>
                <div class="scard-content"><div class="scard-val" id="statEncaisse" style="font-size:1.1rem;white-space:nowrap"><?= number_format($totalEncaisse, 0, ',', ' ') ?> XOF</div><div class="scard-lbl">Payé</div></div>
            </div>
        </div>

        <!-- TOOLBAR -->
        <div class="toolbar">
            <div class="search-wrap">
                <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" class="search-inp" id="txSearch" placeholder="Référence, objet…">
            </div>
            <select class="fsel" id="txStatutFilter">
                <option value="">Tous les statuts</option>
                <option value="success">Réussis</option>
                <option value="pending">En attente</option>
                <option value="failed">Échoués</option>
            </select>
            <span class="tx-count" id="txCount"><?= $totalTx ?> transaction<?= $totalTx > 1 ? 's' : '' ?></span>
        </div>

        <!-- TABLE desktop -->
        <div class="table-card">
            <div class="table-scroll">
                <table class="tx-table">
                    <thead>
                        <tr>
                            <th>Montant payé</th>
                            <th>Moyen</th>
                            <th>Statut</th>
                            <th>Type</th>
                            <th>Info / Objet</th>
                            <th>Référence</th>
                            <th>Date</th>
                            <th>Détails</th>
                        </tr>
                    </thead>
                    <tbody id="txTableBody">
                    <?php if (empty($transactions)): ?>
                        <tr><td colspan="8"><div class="empty-tx">Aucune transaction trouvée</div></td></tr>
                    <?php else: foreach ($transactions as $tx): ?>
                    <tr class="tx-row"
                        data-idx="<?= $tx['_idx'] ?>"
                        data-search="<?= strtolower(htmlspecialchars(($tx['reference'] ?? '') . ' ' . ($tx['item_nom'] ?? ''))) ?>"
                        data-statut="<?= htmlspecialchars($tx['statut']) ?>"
                        data-type="<?= htmlspecialchars(strtolower($tx['type_label'] ?? '')) ?>"
                        data-montant="<?= (float)($tx['montant_affiche'] ?? 0) ?>">
                        <td><span class="amount"><?= number_format((float)$tx['montant_affiche'], 0, ',', ' ') ?> <span style="font-size:11px;color:var(--text-3);font-weight:600"><?= htmlspecialchars($tx['devise_affichee']) ?></span></span><?php if ($tx['frais'] !== null && $tx['frais'] > 0): ?><div class="tx-sub">dont <?= number_format((float)$tx['frais'], 0, ',', ' ') ?> de frais</div><?php elseif (! $tx['verifie']): ?><div class="tx-sub">prix enregistré</div><?php endif; ?></td>
                        <td class="tx-moyen"><span class="<?= $tx['verifie'] ? '' : 'tx-nonverif' ?>"><?= htmlspecialchars($tx['moyen_affiche']) ?></span><?php if ($tx['payeur_masque'] !== ''): ?><div class="tx-sub"><?= htmlspecialchars($tx['payeur_masque']) ?></div><?php endif; ?></td>
                        <td><span class="statut-pill <?= htmlspecialchars($tx['statut']) ?>"><?= htmlspecialchars($tx['etape_libelle']) ?></span></td>
                        <td><span class="type-badge <?= strtolower($tx['type_label'] ?? '') ?>"><?= htmlspecialchars($tx['type_label'] ?? '—') ?></span></td>
                        <td style="font-size:12px;color:var(--text-3);max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($tx['item_nom'] ?: '—') ?></td>
                        <td style="font-family:monospace;font-size:11px;color:var(--text-3);max-width:130px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= htmlspecialchars($tx['reference'] ?? '') ?>"><?= htmlspecialchars($tx['reference'] ?: '—') ?></td>
                        <td style="white-space:nowrap;font-size:12px;color:var(--text-3)"><?= htmlspecialchars($tx['date_fmt']) ?></td>
                        <td><button class="btn-detail" onclick="openDetail(<?= $tx['_idx'] ?>)"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>Détails</button></td>
                    </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MOBILE CARDS -->
        <div class="mobile-list" id="mobileList">
            <?php foreach ($transactions as $tx): ?>
            <div class="m-card tx-row"
                 data-idx="<?= $tx['_idx'] ?>"
                 data-search="<?= strtolower(htmlspecialchars(($tx['reference'] ?? '') . ' ' . ($tx['item_nom'] ?? ''))) ?>"
                 data-statut="<?= htmlspecialchars($tx['statut']) ?>"
                 data-type="<?= htmlspecialchars(strtolower($tx['type_label'] ?? '')) ?>"
                 data-montant="<?= (float)($tx['montant_affiche'] ?? 0) ?>">
                <div class="m-card-top">
                    <span class="type-badge <?= strtolower($tx['type_label'] ?? '') ?>"><?= htmlspecialchars($tx['type_label'] ?? '—') ?></span>
                    <div class="m-card-info">
                        <div class="m-card-type"><?= htmlspecialchars($tx['item_nom'] ?: ($tx['type_label'] ?? '—')) ?></div>
                        <div class="m-card-ref"><?= htmlspecialchars($tx['reference'] ?: '—') ?></div>
                    </div>
                </div>
                <div class="m-card-mid">
                    <div class="m-card-amount"><?= number_format((float)$tx['montant_affiche'], 0, ',', ' ') ?> <span style="font-size:.75rem;font-weight:600;color:var(--text-3)"><?= htmlspecialchars($tx['devise_affichee']) ?></span><div class="tx-sub"><?= htmlspecialchars($tx['moyen_affiche'] . ($tx['payeur_masque'] !== '' ? ' · ' . $tx['payeur_masque'] : '')) ?></div></div>
                    <span class="statut-pill <?= htmlspecialchars($tx['statut']) ?>"><?= htmlspecialchars($tx['etape_libelle']) ?></span>
                </div>
                <div class="m-card-foot">
                    <span class="m-card-date"><?= htmlspecialchars($tx['date_fmt']) ?></span>
                    <button class="m-card-btn" onclick="openDetail(<?= $tx['_idx'] ?>)"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>Voir détails</button>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($transactions)): ?><div class="empty-tx">Aucune transaction trouvée</div><?php endif; ?>
        </div>
    </div>
</div>

<!-- DETAIL MODAL -->
<div class="detail-overlay" id="detailOverlay" onclick="handleOverlayClick(event)">
    <div class="detail-modal" id="detailModal">
        <div class="detail-handle"></div>
        <div class="detail-header">
            <div class="detail-title" id="detailTitle">Détails de la transaction</div>
            <button class="detail-close" onclick="closeDetail()"><svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
        </div>
        <div class="detail-body" id="detailBody"></div>
    </div>
</div>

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

<script>
const BASE = '<?= BASE_PATH ?>';
const TX_DATA = <?= $txJson ?>;
const USER_NAME    = '<?= addslashes(htmlspecialchars($user_name)) ?>';
const USER_EMAIL   = '<?= addslashes(htmlspecialchars($user_email)) ?>';
const USER_AVATAR  = '<?= addslashes(htmlspecialchars($user_avatar_url ?? '')) ?>';
const USER_INITIALS = '<?= addslashes(htmlspecialchars($user_initials)) ?>';
let currentTab = 'all';


function openLogoutModal(){document.getElementById('logoutModal').classList.add('open');}
function closeLogoutModal(){document.getElementById('logoutModal').classList.remove('open');}
document.getElementById('logoutModal').addEventListener('click',function(e){if(e.target===this)closeLogoutModal();});
document.addEventListener('keydown',function(e){if(e.key==='Escape'){closeLogoutModal();closeDetail();}});

function switchTab(tab) {
    currentTab = tab;
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + tab).classList.add('active');
    filterTx();
}

function fmtMontant(n){return Math.round(n).toLocaleString('fr-FR')+' XOF';}

function normalizeStatut(s){
    s=(s||'').toLowerCase();
    if(s==='succes'||s==='success')return 'success';
    if(s==='en_attente'||s==='pending')return 'pending';
    if(s==='echec'||s==='failed'||s==='cancelled')return 'failed';
    return s;
}

function filterTx(){
    const s  = document.getElementById('txSearch').value.toLowerCase().trim();
    const st = document.getElementById('txStatutFilter').value.toLowerCase();
    let count=0,cSucces=0,cAttente=0,cEchec=0,cEncaisse=0;

    document.querySelectorAll('#txTableBody .tx-row').forEach(function(row){
        const ms   = !s  || row.dataset.search.includes(s);
        const norm = normalizeStatut(row.dataset.statut);
        const mst  = !st || norm===st;
        const type = (row.dataset.type||'').toLowerCase();
        const mty  = currentTab==='all'||type===currentTab;
        const show = ms&&mst&&mty;
        row.style.display=show?'':'none';
        if(show){
            count++;
            if(norm==='success'){cSucces++;cEncaisse+=parseFloat(row.dataset.montant||'0');}
            else if(norm==='pending')cAttente++;
            else cEchec++;
        }
    });
    document.querySelectorAll('#mobileList .tx-row').forEach(function(card){
        const ms   = !s  || card.dataset.search.includes(s);
        const norm = normalizeStatut(card.dataset.statut);
        const mst  = !st || norm===st;
        const type = (card.dataset.type||'').toLowerCase();
        const mty  = currentTab==='all'||type===currentTab;
        card.style.display=(ms&&mst&&mty)?'':'none';
    });
    document.getElementById('txCount').textContent    = count+' transaction'+(count>1?'s':'');
    document.getElementById('statTotal').textContent   = count;
    document.getElementById('statSucces').textContent  = cSucces;
    document.getElementById('statAttente').textContent = cAttente;
    document.getElementById('statEchec').textContent   = cEchec;
    document.getElementById('statEncaisse').textContent = fmtMontant(cEncaisse);
}

document.getElementById('txSearch').addEventListener('input', filterTx);
document.getElementById('txStatutFilter').addEventListener('change', filterTx);
document.addEventListener('DOMContentLoaded', filterTx);

function openDetail(idx){
    const tx = TX_DATA[idx];
    if(!tx) return;
    // Couleurs selon statut (distinctes)
    const sc = {
        success:{bg:'rgba(5,150,105,.08)',border:'rgba(5,150,105,.25)',color:'var(--success)',label:'Réussi ✓'},
        pending:{bg:'rgba(217,119,6,.08)',border:'rgba(217,119,6,.25)',color:'var(--warning)',label:'En attente ⏳'},
        failed: {bg:'rgba(220,38,38,.08)',border:'rgba(220,38,38,.25)',color:'var(--danger)', label:'Échoué ✗'},
    }[tx.statut]||{bg:'var(--bg)',border:'var(--border)',color:'var(--text-3)',label:tx.statut};

    const tc = {portfolio:'var(--accent)',cv:'#0891b2',abonnement:'#059669'}[(tx.type_label||'').toLowerCase()]||'var(--accent)';
    const statusClass = 's-'+(tx.statut||'');
    const avatarHtml = USER_AVATAR
        ? '<img src="'+escHtml(USER_AVATAR)+'" alt="'+escHtml(USER_INITIALS)+'" style="width:100%;height:100%;object-fit:cover">'
        : '<span>'+escHtml(USER_INITIALS)+'</span>';

    document.getElementById('detailTitle').textContent = 'Transaction #'+tx.id+' — '+tx.type_label;
    document.getElementById('detailBody').innerHTML =
        // En-tête utilisateur
        '<div style="display:flex;align-items:center;gap:14px;padding:14px;background:var(--bg);border-radius:var(--radius);margin-bottom:14px">'
        +'<div style="width:48px;height:48px;border-radius:50%;background:var(--grad);display:flex;align-items:center;justify-content:center;font-weight:600;font-size:15px;color:#fff;flex-shrink:0;overflow:hidden;box-shadow:0 4px 12px rgba(23,61,255,.3)">'+avatarHtml+'</div>'
        +'<div><div style="font-family:var(--font-display);font-size:15px;color:var(--text)">'+escHtml(USER_NAME||'Moi')+'</div>'
        +'<div style="font-size:12px;color:var(--text-3);margin-top:2px">'+escHtml(USER_EMAIL||'—')+'</div></div>'
        +'</div>'
        // Montant + statut (fond coloré selon statut)
        +'<div style="display:flex;align-items:center;justify-content:space-between;padding:16px 20px;background:'+sc.bg+';border:1px solid '+sc.border+';border-radius:var(--radius);margin-bottom:14px">'
        +'<div><div style="font-family:var(--font-display);font-size:2rem;font-weight:400;color:var(--text);line-height:1">'+Number(tx.montant_affiche).toLocaleString('fr-FR')+'</div>'
        +'<div style="font-size:12px;color:var(--text-3);font-weight:600;margin-top:3px">'+escHtml(tx.devise_affichee||'XOF')+' · '+(tx.verifie?'montant payé, vérifié auprès de Moneroo':'prix enregistré, paiement non vérifié')+'</div></div>'
        +'<div style="text-align:right">'
        +'<span style="display:inline-flex;align-items:center;gap:5px;padding:6px 14px;border-radius:50px;background:'+sc.bg+';color:'+sc.color+';font-weight:600;font-size:12px;border:1px solid '+sc.border+'">'+sc.label+'</span>'
        +'<div style="margin-top:8px"><span style="padding:3px 12px;border-radius:50px;font-size:11px;font-weight:600;background:rgba(0,0,0,.05);color:'+tc+'">'+escHtml(tx.type_label)+'</span></div>'
        +'</div></div>'
        // Grille de détails
        +'<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">'
        +txPaiementReel(tx)
        +'<div style="background:var(--bg);border-radius:var(--radius-sm);padding:12px 14px"><div style="font-size:10px;font-weight:600;color:var(--text-3);text-transform:uppercase;letter-spacing:.7px;margin-bottom:4px">Date</div><div style="font-size:13px;font-weight:600;color:var(--text)">'+escHtml(tx.date_fmt||'—')+'</div></div>'
        +'<div style="background:var(--bg);border-radius:var(--radius-sm);padding:12px 14px"><div style="font-size:10px;font-weight:600;color:var(--text-3);text-transform:uppercase;letter-spacing:.7px;margin-bottom:4px">Type</div><div style="font-size:13px;font-weight:600;color:'+tc+'">'+escHtml(tx.type_label||'—')+'</div></div>'
        +(tx.reference?'<div style="background:var(--bg);border-radius:var(--radius-sm);padding:12px 14px;grid-column:1/-1"><div style="font-size:10px;font-weight:600;color:var(--text-3);text-transform:uppercase;letter-spacing:.7px;margin-bottom:4px">Référence</div><div style="font-size:12px;font-weight:600;color:var(--text-2);font-family:monospace;word-break:break-all">'+escHtml(tx.reference)+'</div></div>':'')
        +(tx.item_nom?'<div style="background:var(--bg);border-radius:var(--radius-sm);padding:12px 14px;grid-column:1/-1"><div style="font-size:10px;font-weight:600;color:var(--text-3);text-transform:uppercase;letter-spacing:.7px;margin-bottom:4px">'+(tx.type_label==='Abonnement'?'Plan':'Objet')+'</div><div style="font-size:13px;font-weight:600;color:var(--text)">'+escHtml(tx.item_nom)+'</div></div>':'')
        +(tx.payment_gateway_id?'<div style="background:var(--bg);border-radius:var(--radius-sm);padding:12px 14px;grid-column:1/-1"><div style="font-size:10px;font-weight:600;color:var(--text-3);text-transform:uppercase;letter-spacing:.7px;margin-bottom:4px">Référence Moneroo</div><div style="font-size:11.5px;font-weight:600;color:var(--text-2);font-family:monospace;word-break:break-all">'+escHtml(tx.payment_gateway_id)+'</div></div>':'')
        +'<div style="background:var(--bg);border-radius:var(--radius-sm);padding:12px 14px"><div style="font-size:10px;font-weight:600;color:var(--text-3);text-transform:uppercase;letter-spacing:.7px;margin-bottom:4px">ID Transaction</div><div style="font-size:13px;font-weight:600;color:var(--text-3)">#'+escHtml(String(tx.id))+'</div></div>'
        +'</div>';

    document.getElementById('detailOverlay').classList.add('open');
    document.body.style.overflow='hidden';
}

// D-059 : ce que Moneroo a réellement encaissé (montant payé frais compris, frais, prix, moyen réel, numéro masqué).
function txCase(label,val,full){
    if(val===null||val===undefined||val==='')return '';
    return '<div style="background:var(--bg);border-radius:var(--radius-sm);padding:12px 14px'+(full?';grid-column:1/-1':'')+'"><div style="font-size:10px;font-weight:600;color:var(--text-3);text-transform:uppercase;letter-spacing:.7px;margin-bottom:4px">'+escHtml(label)+'</div><div style="font-size:13px;font-weight:600;color:var(--text);word-break:break-word">'+escHtml(String(val))+'</div></div>';
}
function txMontant(n,dev){return (n===null||n===undefined)?'':Number(n).toLocaleString('fr-FR')+' '+(dev||'');}
function txPaiementReel(tx){
    var dev=tx.devise_affichee||'XOF';
    return txCase('Moyen de paiement',tx.moyen+(tx.moyen_type&&tx.moyen.indexOf(tx.moyen_type)<0?' ('+tx.moyen_type+')':''),true)
        +txCase('Numéro ou carte',tx.payeur)
        +txCase('Frais',tx.frais!==null&&tx.frais!==undefined?txMontant(tx.frais,dev):(tx.verifie?'Non communiqués':''))
        +txCase('Prix',txMontant(tx.prix,tx.devise))
        +txCase('Payé le',tx.paye_le)
        +txCase('Motif',tx.statut==='failed'?tx.motif_echec:'',true);
}
function closeDetail(){document.getElementById('detailOverlay').classList.remove('open');document.body.style.overflow='';}
function handleOverlayClick(e){if(e.target===document.getElementById('detailOverlay'))closeDetail();}

function escHtml(s){if(!s&&s!==0)return '';return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}

// Polling notifications
(function(){
function refreshNotifBadge(){
    fetch(BASE+'/api/utilisateur/notifications/count',{headers:{'X-Requested-With':'XMLHttpRequest'}})
    .then(function(r){return r.json();})
    .then(function(d){
        var total=d.count||0;
        var badge=document.getElementById('notifBadge');
        if(badge){badge.textContent=total>99?'99+':total;badge.style.display=total>0?'flex':'none';}
        var sb=document.getElementById('supportBadgeSidebar');
        if(sb){var sc=d.support||0;sb.textContent=sc>9?'9+':sc;sb.style.display=sc>0?'flex':'none';}
    }).catch(function(){});
}
(function(){var f=refreshNotifBadge,t=setInterval(function(){if(!document.hidden)f();},15000);document.addEventListener('visibilitychange',function(){if(!document.hidden)f();});})();
})();


</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>
