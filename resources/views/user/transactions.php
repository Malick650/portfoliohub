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
    --text:#1a1a2c; --text-2:#4a5568; --text-3:#64708a;
    --accent:#173dff; --accent-2:#1230d6;
    --grad:#173dff;
    --grad-soft:rgba(23,61,255,.09);
    --border:rgba(23,61,255,.15); --border-card:rgba(0,0,0,.07);
    --shadow:0 4px 24px rgba(23,61,255,.12); --shadow-lg:0 20px 60px rgba(23,61,255,.2);
    --radius:16px; --radius-sm:10px; --radius-lg:24px;
    --sidebar-w:16.75rem; --header-h:4.25rem;
    --font-display:'Instrument Serif',Georgia,serif; --font-body:'Nunito',sans-serif;
    --ease:cubic-bezier(.4,0,.2,1); --transition:all .25s var(--ease);
    --success:#047857; --success-soft:rgba(34,197,94,.1);
    --warning:#b45309; --warning-soft:rgba(245,158,11,.1);
    --danger:#dc2626;  --danger-soft:rgba(239,68,68,.1);
    --info:#0891b2;    --info-soft:rgba(8,145,178,.1);
    --surface:var(--bg-card);
}
html{height:100%}
body{font-family:var(--font-body);background:var(--bg);color:var(--text);min-height:100vh;display:flex;overflow-x:hidden;width:100%}
a{text-decoration:none;color:inherit}
button{cursor:pointer;border:none;background:none;font-family:var(--font-body)}
::-webkit-scrollbar{width:.25rem}
::-webkit-scrollbar-thumb{background:rgba(23,61,255,.2);border-radius:10px}

/* FIXES RESPONSIFS GLOBAUX */
html,body{max-width:100%;overflow-x:hidden}
*,*::before,*::after{box-sizing:border-box}
.main{min-width:0;max-width:100%}

/* ── SIDEBAR ─────────────────────────────────── */

/* ── MAIN ────────────────────────────────────── */
.main{margin-left:var(--sidebar-w);flex:1;min-height:100vh;display:flex;flex-direction:column;min-width:0;overflow-x:hidden;padding-top:var(--header-h)}
.topbar{height:var(--header-h);background:rgba(244,243,255,.94);backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);border-bottom:1px solid rgba(23,61,255,.1);display:flex;align-items:center;justify-content:space-between;padding:0 2rem;position:fixed;top:0;left:var(--sidebar-w);right:0;z-index:100}
.topbar-left{display:flex;align-items:center;gap:.875rem;min-width:0}
.topbar-title{font-family:var(--font-display);font-size:1.25rem;font-weight:400;color:var(--text);line-height:1}
.topbar-breadcrumb{font-size:.875rem;color:var(--text-3);margin-top:.125rem}
.topbar-right{display:flex;align-items:center;gap:.5rem;flex-shrink:0}
.topbar-btn{position:relative;width:2.5rem;height:2.5rem;border-radius:.6875rem;display:flex;align-items:center;justify-content:center;background:var(--bg-card);border:1px solid rgba(23,61,255,.12);color:var(--text-2);transition:var(--transition);text-decoration:none;cursor:pointer}
.topbar-btn:hover{background:var(--grad-soft);border-color:var(--border);color:var(--accent-texte, var(--accent))}
.topbar-btn svg{width:1.125rem;height:1.125rem;stroke-width:2;fill:none;stroke:currentColor}
.notif-badge{position:absolute;top:-.375rem;right:-.375rem;min-width:1.125rem;height:1.125rem;background:#ef4444;color:#fff;font-size:.875rem;font-weight:600;border-radius:.5rem;padding:0 .25rem;display:flex;align-items:center;justify-content:center;border:2px solid var(--bg);line-height:1;box-sizing:border-box;white-space:nowrap;pointer-events:none}

.content{flex:1;padding:1.75rem;max-width:72.5rem;width:100%;box-sizing:border-box;overflow-x:hidden}
.page-header{margin-bottom:1.5rem}
.page-header h1{font-family:var(--font-display);font-size:2rem;font-weight:400;line-height:1.2;margin-bottom:.375rem}
.page-header h1 span{background:var(--grad);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
.page-header p{color:var(--text-3);font-size:.9rem}

/* ── TABS ────────────────────────────────────── */
.tabs-wrap{display:flex;align-items:center;gap:.3125rem;background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:.3125rem;margin-bottom:1.25rem;overflow-x:auto;-webkit-overflow-scrolling:touch;scrollbar-width:none}
.tabs-wrap::-webkit-scrollbar{display:none}
.tab-btn{display:flex;align-items:center;gap:.4375rem;padding:.5625rem 1rem;border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;font-weight:600;color:var(--text-3);transition:all .2s;cursor:pointer;white-space:nowrap;background:transparent;flex-shrink:0;border:none}
.tab-btn svg{width:.875rem;height:.875rem;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}
.tab-btn:hover{color:var(--text-2);background:var(--bg)}
.tab-btn.active{background:var(--grad);color:#fff;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.tab-count{display:inline-flex;background:rgba(255,255,255,.25);color:inherit;font-size:.875rem;font-weight:600;padding:1px .375rem;border-radius:3.125rem;margin-left:1px}
.tab-btn:not(.active) .tab-count{background:rgba(23,61,255,.1);color:var(--accent-texte, var(--accent))}

/* ── STATS ───────────────────────────────────── */
.stats-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,10.625rem),1fr));gap:.875rem;margin-bottom:1.25rem}

/* Couleurs distinctes par carte */

/* ── TOOLBAR ─────────────────────────────────── */
.toolbar{display:flex;gap:.625rem;margin-bottom:1rem;flex-wrap:wrap;align-items:center}
.search-wrap{position:relative;flex:1;min-width:11.25rem}
.search-wrap svg{position:absolute;left:.6875rem;top:50%;transform:translateY(-50%);width:.9375rem;height:.9375rem;stroke:var(--text-3);fill:none;stroke-width:2;pointer-events:none}
.search-inp{width:100%;padding:.5625rem .75rem .5625rem 2.125rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;color:var(--text);background:var(--bg-card);outline:none;transition:border-color .18s}
.search-inp:focus{border-color:var(--accent)}
.fsel{padding:.5625rem .75rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;color:var(--text);background:var(--bg-card);cursor:pointer;outline:none;flex-shrink:0}
.tx-count{font-size:.875rem;color:var(--text-3);font-weight:600;margin-left:auto;white-space:nowrap}

/* ── TABLE desktop ───────────────────────────── */
.table-card{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;box-shadow:var(--shadow)}
.table-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch}
table.tx-table{width:100%;border-collapse:collapse;min-width:42.5rem}
.tx-table th{padding:.625rem .875rem;text-align:left;font-size:.875rem;font-weight:600;color:var(--text-3);text-transform:none;letter-spacing:0;background:var(--bg);border-bottom:1px solid var(--border);white-space:nowrap}
.tx-table td{padding:.6875rem .875rem;border-bottom:1px solid var(--border);font-size:.875rem;color:var(--text);vertical-align:middle}
.tx-table tr:last-child td{border-bottom:none}
.tx-table tr:hover td{background:rgba(23,61,255,.02)}
.amount{font-family:var(--font-display);font-size:.9375rem;font-weight:400;color:var(--text);white-space:nowrap}
/* Pills de statut avec couleurs distinctes */
.statut-pill{display:inline-flex;align-items:center;gap:.25rem;font-size:.875rem;font-weight:600;padding:.1875rem .625rem;border-radius:.5rem}
.statut-pill.success{background:var(--success-soft);color:var(--success)}
.statut-pill.pending{background:var(--warning-soft);color:var(--warning)}
.statut-pill.failed,.statut-pill.cancelled{background:var(--danger-soft);color:var(--danger)}
/* Badges de type */
.type-badge{font-size:.875rem;font-weight:600;padding:.125rem .5625rem;border-radius:.5rem;white-space:nowrap}
.type-badge.cv{background:rgba(8,145,178,.1);color:#0891b2}
.type-badge.portfolio{background:rgba(23,61,255,.1);color:var(--accent-texte, var(--accent))}
.type-badge.abonnement{background:rgba(5,150,105,.1);color:#059669}
.type-badge.service{background:rgba(180,83,9,.12);color:#b45309}
.empty-tx{text-align:center;padding:2.5rem;color:var(--text-3);font-size:.875rem}
.btn-detail{display:inline-flex;align-items:center;justify-content:center;gap:.3125rem;padding:.3125rem .75rem;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:var(--bg);color:var(--text-2);font-family:var(--font-body);font-size:.875rem;font-weight:600;cursor:pointer;transition:all .18s;white-space:nowrap}
.btn-detail:hover{border-color:var(--accent);color:var(--accent-texte, var(--accent));background:rgba(23,61,255,.08)}
.btn-detail svg{width:.8125rem;height:.8125rem;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}

/* ── MOBILE CARDS ────────────────────────────── */
.mobile-list{display:none;flex-direction:column;gap:.625rem}
/* D-059 : détail du paiement réel sous le montant et le moyen */
.tx-sub{font-size:.875rem;color:var(--text-3);font-weight:500;margin-top:.125rem}
.tx-moyen{font-size:.875rem;color:var(--text-2);max-width:10.625rem}
.tx-nonverif{color:var(--text-3);}
.m-card{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:.875rem;transition:transform .15s}
.m-card:active{transform:scale(.99)}
.m-card-top{display:flex;align-items:center;gap:.625rem;margin-bottom:.625rem}
.m-card-info{flex:1;min-width:0}
.m-card-type{font-weight:600;font-size:.875rem;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.m-card-ref{font-size:.875rem;color:var(--text-3);font-family:inherit;font-variant-numeric:tabular-nums;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:1px}
.m-card-mid{display:flex;align-items:center;justify-content:space-between;margin-bottom:.625rem}
.m-card-amount{font-family:var(--font-display);font-size:1.4rem;font-weight:400;color:var(--text)}
.m-card-foot{display:flex;align-items:center;justify-content:space-between;padding-top:.625rem;border-top:1px solid var(--border)}
.m-card-date{font-size:.875rem;color:var(--text-3);font-weight:600}
.m-card-btn{display:inline-flex;align-items:center;gap:.3125rem;padding:.375rem .875rem;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:var(--bg);color:var(--text-2);font-family:var(--font-body);font-size:.875rem;font-weight:600;cursor:pointer;transition:all .18s}
.m-card-btn:hover{border-color:var(--accent);color:var(--accent-texte, var(--accent))}
.m-card-btn svg{width:.8125rem;height:.8125rem;stroke:currentColor;fill:none;stroke-width:2}

/* ── DETAIL MODAL ────────────────────────────── */
.detail-overlay{display:none;position:fixed;inset:0;background:rgba(10,14,36,.65);backdrop-filter:blur(6px);z-index:9000;align-items:flex-end;justify-content:center;padding:0}
.detail-overlay.open{display:flex;animation:fadeInM .2s ease}
@keyframes fadeInM{from{opacity:0}to{opacity:1}}
.detail-modal{background:var(--bg-card);width:100%;max-width:32.5rem;border-radius:1.375rem 1.375rem 0 0;max-height:92vh;overflow-y:auto;box-shadow:0 -8px 60px rgba(0,0,0,.25);animation:slideUp .3s cubic-bezier(.4,0,.2,1)}
@keyframes slideUp{from{transform:translateY(100%)}to{transform:translateY(0)}}
.detail-handle{width:2.5rem;height:.25rem;background:var(--border);border-radius:.25rem;margin:.75rem auto 0}
.detail-header{padding:1rem 1.25rem .875rem;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
.detail-title{font-family:var(--font-display);font-size:1.0625rem;font-weight:400;color:var(--text)}
.detail-close{width:2.125rem;height:2.125rem;border-radius:var(--radius-sm);background:var(--bg);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;cursor:pointer;color:var(--text-2);transition:all .18s;flex-shrink:0}
.detail-close:hover{background:var(--danger-soft);color:var(--danger)}
.detail-close svg{width:1rem;height:1rem;stroke:currentColor;fill:none;stroke-width:2.5}
.detail-body{padding:1.25rem}
/* Amount hero — couleur selon statut */
.detail-amount-hero{display:flex;align-items:center;justify-content:space-between;padding:1rem 1.25rem;background:var(--bg);border:1px solid var(--border);border-radius:var(--radius);margin-bottom:1rem}
.detail-amount-hero.s-success{background:rgba(5,150,105,.06);border-color:rgba(5,150,105,.2)}
.detail-amount-hero.s-pending{background:rgba(217,119,6,.06);border-color:rgba(217,119,6,.2)}
.detail-amount-hero.s-failed{background:rgba(220,38,38,.06);border-color:rgba(220,38,38,.2)}
.detail-amount-val{font-family:var(--font-display);font-size:2rem;font-weight:400;color:var(--text);line-height:1}
.detail-amount-devise{font-size:.875rem;color:var(--text-3);font-weight:600;margin-top:.25rem}
.detail-grid{display:grid;grid-template-columns:1fr 1fr;gap:.625rem;margin-bottom:1rem}
.detail-item{background:var(--bg);border-radius:var(--radius-sm);padding:.75rem .875rem}
.detail-item.full{grid-column:1/-1}
.detail-lbl{font-size:.875rem;font-weight:600;color:var(--text-3);text-transform:none;letter-spacing:0;margin-bottom:.3125rem}
.detail-val{font-size:.875rem;font-weight:600;color:var(--text);word-break:break-all}
.detail-val.mono{font-family:inherit;font-variant-numeric:tabular-nums;font-size:.875rem;color:var(--text-2);word-break:break-all}
.detail-val.muted{color:var(--text-3);font-weight:600}

/* ── LOGOUT MODAL ────────────────────────────── */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(18,17,42,.6);backdrop-filter:blur(5px);z-index:9999;align-items:center;justify-content:center}
.modal-overlay.open{display:flex;animation:fadeInLM .2s ease}
@keyframes fadeInLM{from{opacity:0}to{opacity:1}}
.modal-box{background:var(--bg-card);border-radius:var(--radius-lg);padding:2.25rem 2rem;max-width:25rem;width:calc(100% - 2rem);text-align:center;box-shadow:var(--shadow-lg);animation:popUpLM .25s ease}
@keyframes popUpLM{from{transform:translateY(16px);opacity:0}to{transform:translateY(0);opacity:1}}
.modal-icon{width:3.75rem;height:3.75rem;border-radius:1.125rem;background:rgba(220,38,38,.08);display:flex;align-items:center;justify-content:center;margin:0 auto 1.125rem}
.modal-icon svg{width:1.625rem;height:1.625rem;stroke:#dc2626;fill:none}
.modal-title{font-family:var(--font-display);font-size:1.4rem;font-weight:600;color:var(--text);margin-bottom:.5rem}
.modal-sub{font-size:.88rem;color:var(--text-3);line-height:1.65;margin-bottom:1.5rem}
.modal-actions{display:flex;gap:.625rem}
.modal-actions .btn-sm{flex:1;justify-content:center}
.btn-sm{display:inline-flex;align-items:center;gap:.375rem;padding:.5rem 1rem;border-radius:.5rem;font-size:.875rem;font-weight:600;transition:var(--transition);text-decoration:none;cursor:pointer;border:none;white-space:nowrap}
.btn-sm.outline{background:var(--bg-card);border:1.5px solid var(--border-card);color:var(--text-2)}
.btn-sm.outline:hover{border-color:rgba(23,61,255,.3);color:var(--accent-texte, var(--accent))}
.btn-sm.danger{background:#dc2626;color:#fff}
.btn-sm.danger:hover{background:#b91c1c;transform:none}
.btn-sm svg{width:.8125rem;height:.8125rem}

/* ── RESPONSIVE (refonte) ────────────────────── */
/* Éléments qui avaient des styles « en ligne » : désormais pilotés par la feuille de style */

.amount-cur{font-family:var(--font-body);font-size:.875rem;color:var(--text-3);font-weight:600}
.tx-cell-ell{font-size:.875rem;color:var(--text-3);max-width:10rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.tx-cell-ref{font-family:inherit;font-variant-numeric:tabular-nums;font-size:.875rem;color:var(--text-3);max-width:8.125rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.tx-cell-date{white-space:nowrap;font-size:.875rem;color:var(--text-3)}
.mobile-list{display:none;grid-template-columns:repeat(auto-fill,minmax(min(100%,18.75rem),1fr));gap:.75rem}
.m-card{min-width:0}
.m-card-info,.m-card-amount{min-width:0}
.m-card-amount{font-size:clamp(1.15rem,4.6vw,1.4rem);overflow-wrap:anywhere}
.m-card-mid{gap:.625rem;flex-wrap:wrap}
.m-card-foot{gap:.625rem}

.detail-overlay{padding:0}

@media(min-width:640px){
    .detail-overlay{align-items:center;padding:1rem}
    .detail-modal{border-radius:1.25rem;max-height:88vh}
    @keyframes slideUp{from{transform:scale(.94);opacity:0}to{transform:scale(1);opacity:1}}
    .detail-handle{display:none}
}
/* Grands écrans à barre latérale (1025 – 1280 px) : on retire d'abord les colonnes secondaires au lieu de faire défiler le tableau */
@media(max-width:1280px){.col-ref{display:none}table.tx-table{min-width:0}}
@media(max-width:1024px){
    .main{margin-left:0}
    .topbar{left:0!important;right:0!important;padding:0 1.125rem}
    .content{padding:1.375rem 1.125rem}
}
@media(max-width:900px){
    .toolbar{flex-direction:column;align-items:stretch}
    .search-wrap{max-width:none;min-width:0;width:100%}
    .fsel{width:100%}
    .tx-count{margin-left:0}
}
/* Tablette et téléphone : le tableau laisse la place aux cartes */
@media(max-width:820px){
    .table-card{display:none}
    .mobile-list{display:grid}
    .topbar{padding:0 .875rem!important}
    .content{padding:1rem .875rem}
}
@media(max-width:600px){
    .page-header{margin-bottom:1.125rem}
    .page-header h1{font-size:1.6rem}
    .page-header p{font-size:.875rem}
    .tabs-wrap{margin-left:-.125rem;margin-right:-.125rem}
    .tab-btn{padding:.5625rem .8125rem}
    .stats-row{grid-template-columns:repeat(2,minmax(0,1fr));gap:.625rem}

    .search-inp,.fsel{font-size:1rem}
    .mobile-list{grid-template-columns:minmax(0,1fr)}
}
@media(max-width:480px){
    .detail-grid{grid-template-columns:1fr}
    .content{padding:.75rem}
    .m-card{padding:.75rem}
    .m-card-foot{flex-wrap:wrap}
    .m-card-btn{flex:1 1 auto;justify-content:center;min-height:2.375rem}
    .modal-box{padding:1.625rem 1.125rem}
    .modal-actions{flex-direction:column-reverse}
}
@media(max-width:340px){
    .stats-row{grid-template-columns:minmax(0,1fr)}
    .topbar-title{font-size:1.05rem}
    .topbar-breadcrumb{display:none}
}

/* ── TÉLÉPHONE : aucun défilement horizontal ── */
/* Sans cette ligne, la marge par défaut du navigateur (8px) s'ajoute à width:100% et la page dépasse l'écran */
html,body{margin:0;padding-left:0;padding-right:0}
@media(max-width:600px){
    /* les 4 onglets sur 2 lignes au lieu d'une rangée qui défile */
    .tabs-wrap{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));overflow:visible;margin-left:0;margin-right:0}
    .tab-btn{justify-content:center;min-width:0;padding:.625rem .375rem}
}
/* La barre de recherche se fixe sous la barre du haut (« clip » et non « hidden » sur les conteneurs) */
html,body{overflow-x:clip!important}
html body{overflow-y:visible!important}
html body .main,html body .main .content{overflow:visible!important}
html body .toolbar:not(.ph-fixe)>#txTypeFilter{display:none!important}
@media(max-width:640px){
    /* recherche sur toute la largeur ; statuts seuls au repos, statuts + type côte à côte une fois la barre fixée */
    html body .content .toolbar:not(.ph-fixe)>#txStatutFilter{grid-column:1/-1}
}
</style>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-tx-volet.css?v=<?= (int) @filemtime(public_path('css/ph-tx-volet.css')) ?>">
<script src="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/js/ph-facture.js?v=<?= (int) @filemtime(public_path('js/ph-facture.js')) ?>"></script>
<script src="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/js/ph-tx-volet.js?v=<?= (int) @filemtime(public_path('js/ph-tx-volet.js')) ?>"></script>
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

        <!-- TABS -->
        <div class="tabs-wrap">
            <button class="tab-btn active" id="tab-all" onclick="switchTab('all')">
                Toutes
            </button>
            <button class="tab-btn" id="tab-portfolio" onclick="switchTab('portfolio')">
                Portfolios
            </button>
            <button class="tab-btn" id="tab-cv" onclick="switchTab('cv')">
                CV
            </button>
            <button class="tab-btn" id="tab-service" onclick="switchTab('service')">
                Services
            </button>
            <button class="tab-btn" id="tab-abonnement" onclick="switchTab('abonnement')">
                Abonnements
            </button>
        </div>

        <!-- STATS -->
        <div class="stats-row">
            <div class="scard ph-kpi<?= $totalTx > 0 ? ' ph-ok' : '' ?>">
                <div class="scard-content"><div class="scard-val ph-v" id="statTotal"><?= number_format((float) $totalTx, 0, ",", "\u{00A0}") ?></div><div class="scard-lbl ph-l">Total</div></div>
            </div>
            <div class="scard ph-kpi<?= $nbSucces > 0 ? ' ph-ok' : '' ?>">
                <div class="scard-content"><div class="scard-val ph-v" id="statSucces"><?= number_format((float) $nbSucces, 0, ",", "\u{00A0}") ?></div><div class="scard-lbl ph-l">Réussis</div></div>
            </div>
            <div class="scard scard--money ph-kpi<?= $totalEncaisse > 0 ? ' ph-ok' : '' ?>">
                <div class="scard-content"><div class="scard-val scard-val--money ph-v" id="statEncaisse"><?= htmlspecialchars(\App\Support\Paiement\Devises::total($totalEncaisse)) ?></div><div class="scard-lbl ph-l">Payé</div></div>
            </div>
        </div>

        <!-- TOOLBAR -->
        <div class="toolbar ph-tous">
            <div class="search-wrap">
                <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" class="search-inp" id="txSearch" placeholder="Référence, objet…">
            </div>
            <select class="fsel" id="txStatutFilter">
                <option value="">Tous les statuts</option>
                <option value="success">Réussis</option>
                <option value="pending">En attente</option>
                <option value="failed">Échoués / annulés</option>
            </select>
            <!-- Visible seulement quand la barre est fixée au défilement : reprend les onglets du haut -->
            <select class="fsel" id="txTypeFilter" aria-label="Type de paiement" onchange="switchTab(this.value)">
                <option value="all">Tous types</option>
                <option value="portfolio">Portfolios</option>
                <option value="cv">CV</option>
                <option value="service">Services</option>
                <option value="abonnement">Abonnements</option>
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
                            <th class="col-ref">Référence</th>
                            <th>Date</th>
                            <th>Détail</th>
                        </tr>
                    </thead>
                    <tbody id="txTableBody">
                    <?php if (empty($transactions)): ?>
                        <tr><td colspan="7"><div class="empty-tx">Aucune transaction trouvée</div></td></tr>
                    <?php else: foreach ($transactions as $tx): ?>
                    <tr class="tx-row" tabindex="0" data-tx-idx="<?= $tx['_idx'] ?>"
                        data-idx="<?= $tx['_idx'] ?>"
                        data-search="<?= strtolower(htmlspecialchars(($tx['reference'] ?? '') . ' ' . ($tx['item_nom'] ?? ''))) ?>"
                        data-statut="<?= htmlspecialchars($tx['statut']) ?>"
                        data-type="<?= htmlspecialchars(strtolower($tx['type_label'] ?? '')) ?>"
                        data-montant="<?= (float)($tx['fcfa_paye'] ?? 0) ?>">
                        <td><span class="amount"><?= htmlspecialchars($tx['montant_lisible']) ?></span><?php if ($tx['montant_reel'] !== ''): ?><div class="tx-sub">payé <?= htmlspecialchars($tx['montant_reel']) ?></div><?php endif; ?></td>
                        <td class="tx-moyen"><?= htmlspecialchars($tx['moyen_client']) ?></td>
                        <td><span class="statut-pill <?= htmlspecialchars($tx['statut']) ?>"><?= htmlspecialchars($tx['etape_libelle']) ?></span></td>
                        <td><span class="type-badge <?= strtolower($tx['type_label'] ?? '') ?>"><?= htmlspecialchars($tx['type_label'] ?? '—') ?></span></td>
                        <td class="col-ref tx-cell-ref" title="<?= htmlspecialchars($tx['reference'] ?? '') ?>"><?= htmlspecialchars($tx['reference'] ?: '—') ?></td>
                        <td class="tx-cell-date"><?= htmlspecialchars($tx['date_fmt']) ?></td>
                        <td><button class="btn-detail" onclick="openDetail(<?= $tx['_idx'] ?>)">Détail <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></button></td>
                    </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MOBILE CARDS -->
        <div class="mobile-list" id="mobileList">
            <?php foreach ($transactions as $tx): ?>
            <div class="m-card tx-row" tabindex="0" data-tx-idx="<?= $tx['_idx'] ?>"
                 data-idx="<?= $tx['_idx'] ?>"
                 data-search="<?= strtolower(htmlspecialchars(($tx['reference'] ?? '') . ' ' . ($tx['item_nom'] ?? ''))) ?>"
                 data-statut="<?= htmlspecialchars($tx['statut']) ?>"
                 data-type="<?= htmlspecialchars(strtolower($tx['type_label'] ?? '')) ?>"
                 data-montant="<?= (float)($tx['fcfa_paye'] ?? 0) ?>">
                <div class="pc-head">
                    <div class="pc-service"><?= htmlspecialchars(($tx['item_nom'] ?? '') ?: ($tx['type_label'] ?? '—')) ?><small><?= htmlspecialchars($tx['type_label'] ?? '') ?></small></div>
                    <span class="statut-pill <?= htmlspecialchars($tx['statut']) ?>"><?= htmlspecialchars($tx['etape_libelle']) ?></span>
                </div>
                <div class="m-card-amount"><?= htmlspecialchars($tx['montant_lisible']) ?><?php if ($tx['montant_reel'] !== ''): ?><div class="tx-sub">payé <?= htmlspecialchars($tx['montant_reel']) ?></div><?php endif; ?><div class="tx-sub"><?= htmlspecialchars($tx['moyen_client']) ?></div></div>
                <div class="m-card-foot">
                    <span class="m-card-date"><?= htmlspecialchars($tx['date_fmt']) ?></span>
                    <button class="m-card-btn" onclick="openDetail(<?= $tx['_idx'] ?>)">Détail <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></button>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($transactions)): ?><div class="empty-tx">Aucune transaction trouvée</div><?php endif; ?>
        </div>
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
const USER_NAME    = <?= json_encode((string) (htmlspecialchars($user_name)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
const USER_EMAIL   = <?= json_encode((string) (htmlspecialchars($user_email)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
const USER_AVATAR  = <?= json_encode((string) (htmlspecialchars($user_avatar_url ?? '')), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
const USER_INITIALS = <?= json_encode((string) (htmlspecialchars($user_initials)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
let currentTab = 'all';


function openLogoutModal(){document.getElementById('logoutModal').classList.add('open');}
function closeLogoutModal(){document.getElementById('logoutModal').classList.remove('open');}
document.getElementById('logoutModal').addEventListener('click',function(e){if(e.target===this)closeLogoutModal();});
document.addEventListener('keydown',function(e){if(e.key==='Escape'){closeLogoutModal();closeDetail();}});

function switchTab(tab) {
    currentTab = tab;
    document.getElementById('txTypeFilter').value = tab;
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + tab).classList.add('active');
    filterTx();
}

function fmtMontant(n){return Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g,'\u00a0')+' FCFA';}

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
    document.getElementById('statEncaisse').textContent = fmtMontant(cEncaisse);
}

document.getElementById('txSearch').addEventListener('input', filterTx);
document.getElementById('txStatutFilter').addEventListener('change', filterTx);
document.addEventListener('DOMContentLoaded', filterTx);

// D-060 : détail d'une transaction dans le volet latéral commun (même présentation que le détail d'une offre d'emploi).
function openDetail(idx){ const tx = TX_DATA[idx]; if (tx && window.PHTxVolet) PHTxVolet.ouvrir(tx.volet); }
function closeDetail(){ if (window.PHTxVolet) PHTxVolet.fermer(); }
if (window.PHTxVolet) PHTxVolet.brancher(function (idx) { const tx = TX_DATA[idx]; return tx ? tx.volet : null; });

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
