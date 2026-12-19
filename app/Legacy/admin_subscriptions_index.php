<?php

// pages/admin/subscriptions/index.php

$pageTitle  = 'Abonnements';
$activePage = 'subscriptions';
require_once app_path('Legacy/admin_layout.php');

// ── Vérification accès ──────────────────────────────────────
requireAdminPerm('subscriptions');

try {
    $pdo = getDB();

    $stmt = $pdo->query("SELECT * FROM abonnements ORDER BY prix ASC");
    $abonnements = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $error = $e->getMessage();
    $abonnements = [];
}

// Devise unique : on prend la devise du premier abonnement existant, sinon XOF
$deviseGlobale = 'XOF';
if (!empty($abonnements)) {
    $deviseGlobale = $abonnements[0]['devise'];
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
<title>Abonnements — <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<?php adminCSS(); ?>
<style>
.plan-card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius); overflow: hidden;
            transition: transform .2s, box-shadow .2s; position: relative;
        }
        .plan-card:hover { transform:none; box-shadow: var(--shadow-md); }

        .plan-card-top {
            padding: 22px 22px 18px;
            border-bottom: 1px solid var(--border);
            position: relative;
        }
        .plan-header { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 12px; }
        .plan-icon {
            width: 46px; height: 46px; border-radius: 12px;
            background: #1230d6;
            display: flex; align-items: center; justify-content: center;
            box-shadow:0 1px 2px rgba(16,24,40,.08);
        }
        .plan-icon svg { width: 22px; height: 22px; stroke: #fff; fill: none; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .plan-actions { display: flex; gap: 6px; }
        .action-btn {
            width: 32px; height: 32px; border-radius: 8px; border: 1px solid var(--border);
            background: var(--bg); cursor: pointer; display: flex; align-items: center; justify-content: center;
            transition: all .18s; color: var(--text-3);
        }
        .action-btn:hover.edit   { background: var(--accent-soft); border-color: var(--accent); color: var(--accent); }
        .action-btn:hover.delete { background: var(--danger-soft); border-color: var(--danger); color: var(--danger); }
        .action-btn svg { width: 14px; height: 14px; stroke: currentColor; fill: none; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }

        .plan-name { font-family: 'Instrument Serif', Georgia, serif; font-size: 18px; font-weight: 400; color: var(--text); margin-bottom: 5px; }
        .plan-desc { font-size: 12.5px; color: var(--text-2); line-height: 1.5; }

        .plan-price-row {
            display: flex; align-items: baseline; gap: 5px; margin: 14px 0 0;
        }
        .plan-price {
            font-family: 'Instrument Serif', Georgia, serif; font-size: 32px; font-weight: 400; color: var(--text);
        }
        .plan-currency { font-size: 14px; font-weight: 600; color: var(--text-3); }
        .plan-free-badge {
            display: inline-flex; align-items: center; gap: 5px;
            background: var(--success-soft); color: var(--success);
            font-size: 13px; font-weight: 600; padding: 5px 12px; border-radius:8px;
        }

        .plan-card-bottom { padding: 16px 22px; }
        .plan-meta { display: flex; flex-direction: column; gap: 9px; }
        .plan-meta-item {
            display: flex; align-items: center; gap: 9px;
            font-size: 13px; color: var(--text-2);
        }
        .plan-meta-item svg { width: 15px; height: 15px; stroke: var(--accent); fill: none; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; flex-shrink: 0; }
        .plan-meta-item strong { color: var(--text); }
        /* Prix portfolio mis en valeur sur la carte */
        .plan-meta-item.portfolio-price svg { stroke: var(--warning); }
        .plan-meta-item.portfolio-price strong { color: var(--warning); }

        .plan-date {
            margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--border);
            font-size: 11px; color: var(--text-3); display: flex; align-items: center; gap: 5px;
        }
        .plan-date svg { width: 11px; height: 11px; stroke: currentColor; fill: none; stroke-width: 2; }

        .empty-state {
            grid-column: 1 / -1; padding: 60px 22px;
            text-align: center; color: var(--text-3);
        }
        .empty-state svg { width: 48px; height: 48px; stroke: var(--border); fill: none; stroke-width: 1.5; margin-bottom: 12px; }
        .empty-state p { font-size: 14px; font-weight: 600; }

        /* ── MODAL ── */
        .modal-overlay {
            position: fixed; inset: 0; background: rgba(15,20,40,.55);
            backdrop-filter: blur(4px); z-index: 200;
            display: none; align-items: center; justify-content: center; padding: 20px;
        }
        .modal-overlay.open { display: flex; }

        .modal {
            background: var(--surface); border-radius: var(--radius);
            width: 100%; max-width: 540px;
            box-shadow: 0 24px 64px rgba(15,20,40,.25);
            animation: slideUp .22s ease;
            max-height: 90vh; overflow-y: auto;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .modal-header {
            padding: 22px 26px 18px; border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
        }
        .modal-title {
            font-family: var(--font-display); font-size: 16px; font-weight: 600; color: var(--text);
            display: flex; align-items: center; gap: 9px;
        }
        .modal-title svg { width: 18px; height: 18px; stroke: var(--accent); fill: none; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .modal-close {
            width: 34px; height: 34px; border-radius: 8px; background: var(--bg); border: 1px solid var(--border);
            cursor: pointer; display: flex; align-items: center; justify-content: center; color: var(--text-3);
            transition: all .18s;
        }
        .modal-close:hover { background: var(--danger-soft); border-color: var(--danger); color: var(--danger); }
        .modal-close svg { width: 16px; height: 16px; stroke: currentColor; fill: none; stroke-width: 2.5; stroke-linecap: round; }

        .modal-body { padding: 22px 26px; }

        /* Séparateur section dans le modal */
        .form-section-sep {
            border: none; border-top: 1.5px dashed var(--border);
            margin: 6px 0 18px;
        }
        .form-section-title {
            font-size: 10.5px; font-weight: 600; letter-spacing:0;
            text-transform:none; color: var(--text-3);
            margin-bottom: 14px; display: flex; align-items: center; gap: 7px;
        }
        .form-section-title svg { width: 13px; height: 13px; stroke: var(--warning); fill: none; stroke-width: 2.5; }

        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .form-group { margin-bottom: 18px; }
        .form-group.full { grid-column: 1 / -1; }
        .form-label {
            display: block; font-size: 12px; font-weight: 600;
            color: var(--text-2); text-transform:none; letter-spacing:0; margin-bottom: 7px;
        }
        .form-label span { color: var(--danger); margin-left: 2px; }
        .form-control {
            width: 100%; padding: 10px 14px;
            border: 1.5px solid var(--border); border-radius: var(--radius-sm);
            font-family: var(--font-body); font-size: 14px; color: var(--text);
            background: var(--bg); transition: all .18s; outline: none;
        }
        .form-control:focus { border-color: var(--accent); background: var(--surface); box-shadow: 0 0 0 3px rgba(23,61,255,.12); }
        .form-control.warning-focus:focus { border-color: var(--warning); box-shadow: 0 0 0 3px rgba(248,150,30,.12); }
        textarea.form-control { resize: vertical; min-height: 80px; }
        .form-hint { font-size: 11px; color: var(--text-3); margin-top: 5px; }

        /* Alerte devise unique dans le modal */
        .devise-lock-info {
            display: flex; align-items: flex-start; gap: 9px;
            background: var(--warning-soft); border: 1px solid rgba(248,150,30,.3);
            border-radius: var(--radius-sm); padding: 10px 13px;
            margin-bottom: 18px; font-size: 12px; color: var(--text-2); line-height: 1.5;
        }
        .devise-lock-info svg { width: 15px; height: 15px; stroke: var(--warning); fill: none; stroke-width: 2; flex-shrink: 0; margin-top: 1px; }
        .devise-lock-info strong { color: var(--warning); }

        .modal-footer {
            padding: 16px 26px; border-top: 1px solid var(--border);
            display: flex; align-items: center; justify-content: flex-end; gap: 10px;
        }
        .btn-cancel {
            padding: 10px 20px; border-radius: var(--radius-sm); border: 1.5px solid var(--border);
            background: var(--bg); color: var(--text-2); font-family: var(--font-body);
            font-size: 13px; font-weight: 600; cursor: pointer; transition: all .18s;
        }
        .btn-cancel:hover { border-color: var(--accent); color: var(--accent); }
        .btn-save {
            padding: 10px 24px; border-radius: var(--radius-sm); border: none;
            background: #1230d6; color: #fff;
            font-family: var(--font-body); font-size: 13px; font-weight: 600;
            cursor: pointer; transition: all .2s; box-shadow:0 1px 2px rgba(16,24,40,.08);
            display: flex; align-items: center; gap: 7px;
        }
        .btn-save:hover { transform:none; box-shadow:0 1px 2px rgba(16,24,40,.08); }
        .btn-save:disabled { opacity: .6; cursor: not-allowed; transform: none; }
        .btn-save svg { width: 15px; height: 15px; stroke: currentColor; fill: none; stroke-width: 2.5; stroke-linecap: round; }

        /* ── CONFIRM MODAL ── */
        .confirm-modal {
            background: var(--surface); border-radius: var(--radius);
            width: 100%; max-width: 400px;
            box-shadow: 0 24px 64px rgba(15,20,40,.25);
            animation: slideUp .22s ease;
        }
        .confirm-modal-header { padding: 22px 24px 16px; }
        .confirm-icon {
            width: 50px; height: 50px; border-radius: 14px;
            background: var(--danger-soft); display: flex; align-items: center; justify-content: center; margin-bottom: 14px;
        }
        .confirm-icon svg { width: 24px; height: 24px; stroke: var(--danger); fill: none; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .confirm-title { font-family: var(--font-display); font-size: 17px; font-weight: 600; color: var(--text); margin-bottom: 7px; }
        .confirm-text { font-size: 13px; color: var(--text-2); line-height: 1.6; }
        .confirm-footer {
            padding: 0 24px 22px;
            display: flex; gap: 10px;
        }
        .btn-confirm-delete {
            flex: 1; padding: 11px; border-radius: var(--radius-sm); border: none;
            background: var(--danger); color: #fff; font-family: var(--font-body);
            font-size: 13px; font-weight: 600; cursor: pointer; transition: all .18s;
        }
        .btn-confirm-delete:hover { background: #c81029; }
        .btn-confirm-cancel {
            flex: 1; padding: 11px; border-radius: var(--radius-sm); border: 1.5px solid var(--border);
            background: var(--bg); color: var(--text-2); font-family: var(--font-body);
            font-size: 13px; font-weight: 600; cursor: pointer; transition: all .18s;
        }
        .btn-confirm-cancel:hover { border-color: var(--text-2); color: var(--text); }

        /* ── TOAST ── */
        .toast {
            position: fixed; bottom: 24px; right: 24px; z-index: 500;
            display: flex; align-items: center; gap: 12px;
            padding: 14px 18px; border-radius: var(--radius-sm);
            background: var(--surface); border: 1px solid var(--border);
            box-shadow: var(--shadow-md); font-size: 13.5px; font-weight: 600;
            transform: translateY(80px); opacity: 0; transition: all .3s ease;
            max-width: 340px;
        }
        .toast.show { transform: translateY(0); opacity: 1; }
        .toast.success { border-color: var(--success); }
        .toast.success .toast-icon { color: var(--success); }
        .toast.error { border-color: var(--danger); }
        .toast.error .toast-icon { color: var(--danger); }
        .toast-icon svg { width: 18px; height: 18px; stroke: currentColor; fill: none; stroke-width: 2.5; stroke-linecap: round; }

        /* ── RESPONSIVE ── */
        @media (max-width: 640px) {
            .datetime-chip { display: none; }
            .form-row { grid-template-columns: 1fr; }
            .ppb-form { width: 100%; }
            .ppb-input { width: 100%; }
        }

        /* ── Mobile toggle ── */
        .mobile-toggle { display:none; align-items:center; justify-content:center; width:38px; height:38px; border-radius:10px; background:var(--surface); border:1px solid var(--border); color:var(--text); cursor:pointer; flex-shrink:0; }
        .mobile-toggle svg { width:20px; height:20px; stroke:currentColor; fill:none; stroke-width:2; }
        /* ── Sidebar overlay ── */
        .sidebar-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:99; }
        .sidebar-overlay.show { display:block; }
        /* ── Logout modal ── */
        .modal-overlay { display:none; position:fixed; inset:0; background:rgba(10,14,36,.65); backdrop-filter:blur(5px); z-index:9999; align-items:center; justify-content:center; }
        .modal-overlay.open { display:flex; animation:fadeInM .2s ease; }
        @keyframes fadeInM { from{opacity:0} to{opacity:1} }
        .modal-box { background:var(--surface); border-radius:18px; padding:36px 32px; max-width:400px; width:calc(100% - 32px); text-align:center; box-shadow:0 24px 80px rgba(0,0,0,.35); animation:popUpM .25s ease; }
        @keyframes popUpM { from{transform:translateY(16px);opacity:0} to{transform:translateY(0);opacity:1} }
        .modal-icon { width:60px; height:60px; border-radius:18px; background:rgba(220,38,38,.1); display:flex; align-items:center; justify-content:center; margin:0 auto 18px; }
        .modal-icon svg { width:26px; height:26px; stroke:#ef4444; fill:none; stroke-width:2; }
        .modal-title { font-family:var(--font-display); font-size:1.35rem; font-weight:600; color:var(--text); margin-bottom:8px; }
        .modal-sub { font-size:.88rem; color:var(--text-3,#8892b3); line-height:1.65; margin-bottom:24px; }
        .modal-actions { display:flex; gap:10px; }
        .modal-actions .btn-sm-m { flex:1; justify-content:center; padding:11px 16px; border-radius:10px; font-weight:600; font-size:.875rem; cursor:pointer; border:none; text-decoration:none; display:inline-flex; align-items:center; transition:all .18s; }
        .modal-actions .btn-sm-m.outline { background:transparent; border:1.5px solid var(--border); color:var(--text); }
        .modal-actions .btn-sm-m.outline:hover { background:rgba(255,255,255,.05); }
        .modal-actions .btn-sm-m.danger { background:#ef4444; color:#fff; }
        .modal-actions .btn-sm-m.danger:hover { background:#dc2626; }
        @media (max-width: 1024px) {
            .sidebar { transform: translateX(-260px); transition: transform .25s ease; z-index: 200; position: fixed; }
            .sidebar.open { transform: translateX(0); }
            .main { margin-left: 0 !important; }
            .mobile-toggle { display: flex; }
            .content { padding: 18px 16px; }
            .topbar { padding: 0 16px; }
        }
        @media (max-width: 768px) {
            .topbar { padding: 0 12px; height: 56px; }
            .datetime-chip { display: none; }
            .status-indicator { display: none; }
            .content { padding: 14px 12px; }
        }
        @media (max-width: 480px) {
            .modal-box { padding: 28px 20px; }
        }
    
/* Override old sidebar styles - layout now handled by _layout.php */
.main { margin-left: var(--sidebar-w) !important; width: calc(100% - var(--sidebar-w)) !important; }
@media(max-width:1024px){ .main { margin-left:0 !important; width:100% !important; } }
@media(max-width:768px){
    .content { padding: 16px !important; }
    .stats-row { grid-template-columns: repeat(2,1fr) !important; }
    .cards-grid { grid-template-columns: 1fr !important; }
    .banner-row { flex-direction: column; align-items:flex-start; }
}
@media(max-width:520px){
    .content { padding: 12px !important; }
    .stats-row { grid-template-columns: 1fr 1fr !important; }
    .form-row-2 { grid-template-columns: 1fr !important; }
}
/* ── PLAN GRID ── */
.plan-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 20px; margin-bottom: 28px; }
@media(max-width:900px){.plan-grid{grid-template-columns:1fr!important}}

/* ── PORTFOLIO PRICE BANNER ── */
.portfolio-price-banner {
    display: flex; align-items: center; gap: 18px; flex-wrap: wrap;
    background: var(--surface); border: 1px solid var(--border);
    border-left: 4px solid var(--accent);
    border-radius: var(--radius); padding: 18px 22px; margin-bottom: 22px;
    box-shadow: var(--shadow-sm);
}
.ppb-icon {
    width: 46px; height: 46px; border-radius: 12px; flex-shrink: 0;
    background: #1230d6; display: flex; align-items: center; justify-content: center;
    box-shadow:0 1px 2px rgba(16,24,40,.08);
}
.ppb-icon svg { width: 22px; height: 22px; stroke: #fff; fill: none; stroke-width: 2; }
.ppb-info { flex: 1; min-width: 180px; }
.ppb-title { font-family: var(--font-display); font-size: 14px; font-weight: 600; color: var(--text); margin-bottom: 4px; }
.ppb-desc { font-size: 12px; color: var(--text-2); line-height: 1.55; }
.ppb-form { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.ppb-input-wrap { position: relative; display: flex; align-items: center; }
.ppb-input {
    width: 140px; padding: 9px 52px 9px 12px;
    border: 1.5px solid var(--border); border-radius: var(--radius-sm);
    font-family: var(--font-body); font-size: 14px; font-weight: 600;
    color: var(--text); background: var(--bg); outline: none;
    transition: border-color .18s;
}
.ppb-input:focus { border-color: var(--accent); background: #fff; }
.ppb-devise-badge {
    position: absolute; right: 10px; font-size: 11px; font-weight: 600;
    color: var(--text-3); letter-spacing: .05em; pointer-events: none;
}
.btn-ppb-save {
    display: inline-flex; align-items: center; gap: 7px;
    padding: 9px 18px; background: #1230d6; color: #fff;
    border: none; border-radius: var(--radius-sm); font-family: var(--font-body);
    font-size: 13px; font-weight: 600; cursor: pointer; transition: all .18s;
    white-space: nowrap; box-shadow:0 1px 2px rgba(16,24,40,.08);
}
.btn-ppb-save:hover { background: #5B21B6; box-shadow:0 1px 2px rgba(16,24,40,.08); }
.btn-ppb-save:disabled { opacity: .6; pointer-events: none; }
.btn-ppb-save svg { width: 14px; height: 14px; stroke: currentColor; fill: none; stroke-width: 2.5; }
@media(max-width:768px){
    .portfolio-price-banner { flex-direction: column; align-items: flex-start; }
    .ppb-form { width: 100%; }
    .ppb-input { width: 100%; }
}
@media(max-width:600px){.price-group{flex-direction:column} .plan-actions{flex-direction:column}}

/* ── Overrides couleur violet pour cohérence avec dashboard ── */
.stat-mini-icon.blue,.stat-mini-icon.green,.stat-mini-icon.orange{background:#1230d6 !important;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.stat-mini-value{font-family:var(--font-display);font-size:1.6rem;font-weight:400;color:var(--text)}
.plan-meta-item svg{stroke:var(--accent) !important}
.plan-meta-item.portfolio-price strong{color:var(--accent) !important}
.plan-free-badge{background:rgba(109,40,217,.12);color:#1230d6;border:1px solid rgba(109,40,217,.25);padding:4px 12px;border-radius:8px;font-size:13px;font-weight:600;display:inline-block}
.sb-free{border-left-color:#1f4fff}.sb-free-t{display:flex;flex-direction:column;gap:8px;align-items:flex-start}.sb-free-t label{display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;cursor:pointer;white-space:nowrap}.sb-free-t input{width:17px;height:17px;accent-color:#1f4fff}
</style>
</head>
<body>
<?php adminSidebar($activePage,$navItems ?? [],$adminInitials,$adminAvatar,$adminName,$adminEmail,$adminId,$totalNotifs); ?>
<div class="main">
<?php adminTopbar('Abonnements','Administration &rsaquo; Abonnements',$totalNotifs,$adminInitials,$adminAvatar,$adminName); ?>
<div class="content">
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:22px;flex-wrap:wrap;gap:12px">
    <div>
        <div style="font-family:var(--font-display);font-size:1.6rem;font-weight:400;font-style:italic;color:var(--text)">Abonnements</div>
        <div style="font-size:12px;color:var(--text-3);margin-top:3px">Gérez les plans d'abonnement et leurs tarifs</div>
    </div>
    <button onclick="openCreateModal()" style="display:inline-flex;align-items:center;gap:8px;padding:10px 20px;background:#1230d6;color:#fff;border:none;border-radius:var(--radius-sm);font-family:var(--font-body);font-size:13px;font-weight:600;cursor:pointer;box-shadow:0 4px 14px rgba(109,40,217,.35);transition:all .2s" onmouseover="this.style.transform='translateY(-1px)';this.style.boxShadow='0 6px 20px rgba(109,40,217,.45)'" onmouseout="this.style.transform='';this.style.boxShadow='0 4px 14px rgba(109,40,217,.35)'">
        <svg viewBox="0 0 24 24" style="width:15px;height:15px;stroke:#fff;fill:none;stroke-width:2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Nouvel abonnement
    </button>
</div>

        <?php if (isset($error)): ?>
            <div class="error-message"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php $prixPortfolio = !empty($abonnements) ? (float)$abonnements[0]['prix_creation_portfolio'] : 0; ?>

        <!-- ══ BANNER PRIX DE CRÉATION DE PORTFOLIO (tous les plans) ══ -->
        <div class="portfolio-price-banner">
            <div class="ppb-icon">
                <svg viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/><line x1="12" y1="10" x2="12" y2="10"/></svg>
            </div>
            <div class="ppb-info">
                <div class="ppb-title">Prix de création de portfolio</div>
                <div class="ppb-desc">
                    Ce prix s'applique à <strong>tous les abonnements</strong> de façon uniforme, comme pour le CV.
                    La devise utilisée est <strong id="deviseBannerLabel"><?= htmlspecialchars($deviseGlobale) ?></strong>
                    (devise commune à tous les abonnements). Saisir <strong>0</strong> pour rendre la création gratuite.
                </div>
            </div>
            <div class="ppb-form">
                <div class="ppb-input-wrap">
                    <input
                        type="number"
                        class="ppb-input"
                        id="globalPortfolioPrice"
                        value="<?= number_format($prixPortfolio, 2, '.', '') ?>"
                        min="0"
                        step="0.01"
                        placeholder="0.00"
                    >
                    <span class="ppb-devise-badge" id="ppbDeviseBadge"><?= htmlspecialchars($deviseGlobale) ?></span>
                </div>
                <button class="btn-ppb-save" id="ppbSaveBtn" onclick="savePortfolioPrice()">
                    <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                    Appliquer à tous
                </button>
            </div>
        </div>

        <!-- ══ BANNER PRIX DE CRÉATION DE CV ══ -->
        <div class="portfolio-price-banner" style="border-left-color:#4facfe">
            <div class="ppb-icon">
                <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            </div>
            <div class="ppb-info">
                <div class="ppb-title">Prix de création de CV</div>
                <div class="ppb-desc">
                    Ce prix s'applique à <strong>tous les abonnements</strong> de façon uniforme.
                    La devise utilisée est <strong><?= htmlspecialchars($deviseGlobale) ?></strong>.
                    Saisir <strong>0</strong> pour rendre la création gratuite. Défaut recommandé : <strong>500</strong>.
                </div>
            </div>
            <div class="ppb-form">
                <?php
                $prixCv = !empty($abonnements) ? (float)$abonnements[0]['prix_creation_cv'] : 500;
                ?>
                <div class="ppb-input-wrap">
                    <input type="number" class="ppb-input" id="globalCvPrice"
                        value="<?= number_format($prixCv, 2, '.', '') ?>"
                        min="0" step="0.01" placeholder="500.00">
                    <span class="ppb-devise-badge"><?= htmlspecialchars($deviseGlobale) ?></span>
                </div>
                <button class="btn-ppb-save" id="cvPriceBtn" onclick="saveCvPrice()" style="background:#1230d6">
                    <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                    Appliquer à tous
                </button>
            </div>
        </div>

        <!-- ══ GRATUITÉ DU PREMIER CV / PORTFOLIO (déplacé depuis Paramètres, 19/12/2026) ══ -->
        <?php
            $__pg = []; try { foreach (getDB()->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('premier_cv_gratuit','premier_portfolio_gratuit')") as $__r) { $__pg[$__r['setting_key']] = $__r['setting_value']; } } catch (Exception $e) {}
            $__pgOn = fn ($k) => ($__pg[$k] ?? '1') === '1';
        ?>
        <div class="portfolio-price-banner sb-free">
            <div class="ppb-icon"><svg viewBox="0 0 24 24"><path d="M20 12v10H4V12M2 7h20v5H2zM12 22V7M12 7H7.5a2.5 2.5 0 010-5C11 2 12 7 12 7zM12 7h4.5a2.5 2.5 0 000-5C13 2 12 7 12 7z"/></svg></div>
            <div class="ppb-info">
                <div class="ppb-title">Premier CV et premier portfolio gratuits</div>
                <div class="ppb-desc">Activé : le tout premier CV (ou portfolio) d'un compte est publié sans paiement. Quand les deux sont désactivés, le bandeau « gratuit » disparaît de l'accueil.</div>
            </div>
            <div class="ppb-form sb-free-t">
                <label><input type="checkbox" data-pg="premier_cv_gratuit" <?= $__pgOn('premier_cv_gratuit') ? 'checked' : '' ?>> Premier CV gratuit</label>
                <label><input type="checkbox" data-pg="premier_portfolio_gratuit" <?= $__pgOn('premier_portfolio_gratuit') ? 'checked' : '' ?>> Premier portfolio gratuit</label>
            </div>
        </div>

        <!-- STATS -->
        <div class="stats-row">
            <div class="stat-mini">
                <div class="stat-mini-icon blue">
                    <svg viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                </div>
                <div>
                    <div class="stat-mini-value"><?= count($abonnements) ?></div>
                    <div class="stat-mini-label">Plans actifs</div>
                </div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-icon green">
                    <svg viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
                </div>
                <div>
                    <?php
                        $maxPrice = !empty($abonnements) ? max(array_column($abonnements, 'prix')) : 0;
                        $devises  = $deviseGlobale;
                    ?>
                    <div class="stat-mini-value"><?= number_format($maxPrice, 0, ',', ' ') ?></div>
                    <div class="stat-mini-label">Prix max (<?= htmlspecialchars($devises) ?>)</div>
                </div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-icon orange">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div>
                <div>
                    <?php $illimites = count(array_filter($abonnements, fn($a) => $a['duree_jours'] == 0)); ?>
                    <div class="stat-mini-value"><?= $illimites ?></div>
                    <div class="stat-mini-label">Plans illimités</div>
                </div>
            </div>
        </div>

        <!-- CARDS -->
        <div class="cards-grid" id="cardsGrid">

            <?php if (empty($abonnements)): ?>
                <div class="empty-state">
                    <svg viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                    <p>Aucun abonnement. Créez votre premier plan !</p>
                </div>
            <?php else: ?>
                <?php foreach ($abonnements as $plan): ?>
                <div class="plan-card" id="card-<?= $plan['id'] ?>">
                    <div class="plan-card-top">
                        <div class="plan-header">
                            <div class="plan-icon">
                                <svg viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                            </div>
                            <div class="plan-actions">
                                <button class="action-btn edit" onclick="editPlanById(<?= $plan['id'] ?>)" title="Modifier" data-plan="<?= htmlspecialchars(json_encode($plan), ENT_QUOTES) ?>">
                                    <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                </button>
                                <button class="action-btn delete" onclick="confirmDelete(<?= $plan['id'] ?>, '<?= htmlspecialchars(addslashes($plan['nom']), ENT_QUOTES) ?>')" title="Supprimer">
                                    <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg>
                                </button>
                            </div>
                        </div>
                        <div class="plan-name"><?= htmlspecialchars($plan['nom']) ?></div>
                        <?php if (!empty($plan['description'])): ?>
                            <div class="plan-desc"><?= htmlspecialchars($plan['description']) ?></div>
                        <?php endif; ?>
                        <div class="plan-price-row">
                            <?php if ((float)$plan['prix'] == 0): ?>
                                <span class="plan-free-badge">✨ Gratuit</span>
                            <?php else: ?>
                                <span class="plan-price"><?= number_format((float)$plan['prix'], 0, ',', ' ') ?></span>
                                <span class="plan-currency"><?= htmlspecialchars($plan['devise']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="plan-card-bottom">
                        <div class="plan-meta">
                            <div class="plan-meta-item">
                                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                Durée :
                                <strong>
                                    <?= $plan['duree_jours'] == 0 ? 'Illimitée' : $plan['duree_jours'] . ' jour(s)' ?>
                                </strong>
                            </div>
                            <div class="plan-meta-item">
                                <svg viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                                Portfolios max :
                                <strong>
                                    <?= $plan['nombre_portfolios_max'] == 0 ? 'Illimité' : $plan['nombre_portfolios_max'] ?>
                                </strong>
                            </div>
                            <div class="plan-meta-item">
                                <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                CV max :
                                <strong>
                                    <?= (isset($plan['nombre_cv_max']) && $plan['nombre_cv_max'] == 0) ? 'Illimité' : ($plan['nombre_cv_max'] ?? 'Illimité') ?>
                                </strong>
                            </div>
                            <!-- Modifications CV/Portfolio -->
                            <div class="plan-meta-item">
                                <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                Modif. CV/Portfolio :
                                <strong>
                                    <?php if ((float)$plan['prix'] == 0): ?>
                                        <?= (int)($plan['nb_tentatives_modification'] ?? 0) == 0 ? 'Illimitées' : (int)($plan['nb_tentatives_modification'] ?? 0) . ' fois' ?>
                                    <?php else: ?>
                                        Illimitées
                                    <?php endif; ?>
                                </strong>
                            </div>
                            <!-- Accès modèle IA -->
                            <div class="plan-meta-item">
                                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg>
                                IA : <strong><?= array_key_exists('ia_active', $plan) && ! (int) $plan['ia_active'] ? 'Désactivée' : 'Incluse' ?></strong>
                            </div>
                            <div class="plan-meta-item">
                                <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.3-4.3"/></svg>
                                Offres : <strong><?= array_key_exists('offres_temps_reel', $plan) && ! (int) $plan['offres_temps_reel'] ? 'Base seulement' : 'Recherche en direct' ?></strong>
                            </div>
                            <div class="plan-meta-item">
                                <svg viewBox="0 0 24 24"><path d="M4 5h16v14H4z"/><path d="M4 7l8 6 8-6"/></svg>
                                Lettres : <strong><?= isset($plan['lettres_max']) && $plan['lettres_max'] !== null ? (int) $plan['lettres_max'] : 'Illimitées' ?></strong> · Traductions/mois : <strong><?= isset($plan['traductions_mois']) && $plan['traductions_mois'] !== null ? (int) $plan['traductions_mois'] : 'Illimitées' ?></strong>
                            </div>
                        </div>
                        <div class="plan-date">
                            <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                            Créé le <?= date('d/m/Y', strtotime($plan['created_at'])) ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>

        </div>

    </div>
</div><!-- /main -->

<!-- ══ MODAL CRÉER / MODIFIER ══ -->
<div class="modal-overlay" id="formModal" onclick="handleOverlayClick(event)">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title" id="modalTitle">
                <svg viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                Nouvel abonnement
            </div>
            <button class="modal-close" onclick="closeModal()">
                <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="planId">

            <!-- Alerte devise unique (affichée si abonnements existent déjà) -->
            <div class="devise-lock-info" id="deviseLockInfo" style="display:none">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <span>La devise est verrouillée sur <strong id="deviseLockLabel">XOF</strong> car des abonnements existent déjà. Tous les abonnements partagent la même devise.</span>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="planNom">Nom du plan <span>*</span></label>
                    <input type="text" class="form-control" id="planNom" placeholder="Ex: Premium, Standard…" maxlength="100">
                </div>
                <div class="form-group">
                    <label class="form-label" for="planDevise">Devise <span>*</span></label>
                    <select class="form-control" id="planDevise">
                        <option value="XOF">XOF — Franc CFA</option>
                        <option value="EUR">EUR — Euro</option>
                        <option value="USD">USD — Dollar</option>
                        <option value="GNF">GNF — Franc Guinéen</option>
                        <option value="MAD">MAD — Dirham</option>
                        <option value="NGN">NGN — Naira</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="planDesc">Description</label>
                <textarea class="form-control" id="planDesc" placeholder="Décrivez les avantages de ce plan…"></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="planPrix">Prix abonnement <span>*</span></label>
                    <input type="number" class="form-control" id="planPrix" placeholder="0.00" min="0" step="0.01">
                    <div class="form-hint">Saisir 0 pour un plan gratuit</div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="planDuree">Durée (jours) <span>*</span></label>
                    <input type="number" class="form-control" id="planDuree" placeholder="0 = Illimité" min="0">
                    <div class="form-hint">0 pour une durée illimitée</div>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="planPortfolios">Portfolios max <span>*</span></label>
                <input type="number" class="form-control" id="planPortfolios" placeholder="0 = Illimité" min="0">
                <div class="form-hint">0 pour un nombre illimité de portfolios</div>
            </div>
            <div class="form-group">
                <label class="form-label" for="planCvMax">CV max <span>*</span></label>
                <input type="number" class="form-control" id="planCvMax" placeholder="0 = Illimité" min="0">
                <div class="form-hint">0 pour un nombre illimité de CV</div>
            </div>

            <!-- Modifications CV/Portfolio -->
            <div class="form-group" id="tentativesGroup">
                <label class="form-label" for="planTentatives">
                    Nb. modifications CV/Portfolio
                    <span style="font-size:10px;color:var(--text-3);font-weight:400;text-transform:none;letter-spacing:0;margin-left:6px;">(tous les plans — 0 = illimité)</span>
                </label>
                <input type="number" class="form-control" id="planTentatives" placeholder="0 = illimité" min="0" value="0">
                <div class="form-hint">Nombre de modifications de CV et de portfolio autorisées par élément, quel que soit le plan (gratuit ou payant). Mettre 0 pour des modifications illimitées.</div>
            </div>
            <!-- Info IA pour tous les plans -->
            <!-- Droits du plan (D-047) : IA, lettres, traductions, offres d'emploi -->
            <div class="form-group" style="margin-top:6px">
                <div class="form-label" style="margin-bottom:8px">Droits du plan</div>
                <label class="pd-check"><input type="checkbox" id="planIa" checked> <span><b>Intelligence artificielle</b><small>Assistant du CV, import par IA, lettres générées, traductions. Décoché : les boutons IA disparaissent partout.</small></span></label>
                <label class="pd-check"><input type="checkbox" id="planTempsReel" checked> <span><b>Recherche d'offres en direct sur Internet</b><small>Décoché : la recherche lit seulement les offres déjà dans la base (pas de chasse, pas de « Chercher plus loin »).</small></span></label>
                <label class="pd-check"><input type="checkbox" id="planAlertes" checked> <span><b>Alertes de nouvelles offres</b><small>Notifications quand une offre correspond au profil de recherche.</small></span></label>
            </div>
            <div class="pd-grid">
                <div class="form-group"><label class="form-label" for="planLettresMax">Lettres de motivation</label><input type="number" class="form-control" id="planLettresMax" min="0" placeholder="vide = illimité"><div class="form-hint">Nombre de lettres enregistrées.</div></div>
                <div class="form-group"><label class="form-label" for="planLettresIa">Lettres IA par mois</label><input type="number" class="form-control" id="planLettresIa" min="0" placeholder="vide = illimité"><div class="form-hint">Générations et réécritures IA de lettres.</div></div>
                <div class="form-group"><label class="form-label" for="planTraductions">Traductions par mois</label><input type="number" class="form-control" id="planTraductions" min="0" placeholder="vide = illimité"><div class="form-hint">Traductions du CV par l'IA. 0 = aucune.</div></div>
                <div class="form-group"><label class="form-label" for="planPrixTraduction">Prix d'une traduction en plus</label><input type="number" class="form-control" id="planPrixTraduction" min="0" step="1" placeholder="0 = non vendue"><div class="form-hint">Affiché quand le quota du mois est épuisé.</div></div>
            </div>
            <style>
            .pd-check{display:flex;gap:10px;align-items:flex-start;padding:8px 0;cursor:pointer}
            .pd-check input{margin-top:3px;width:16px;height:16px;accent-color:var(--accent,#173dff)}
            .pd-check span{display:flex;flex-direction:column}.pd-check b{font-size:13px;font-weight:600}.pd-check small{font-size:11.5px;color:var(--text-3);line-height:1.4}
            .pd-grid{display:grid;grid-template-columns:1fr 1fr;gap:0 14px}
            </style>

        </div>
        <div class="modal-footer">
            <button class="btn-cancel" onclick="closeModal()">Annuler</button>
            <button class="btn-save" id="saveBtn" onclick="savePlan()">
                <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                Enregistrer
            </button>
        </div>
    </div>
</div>

<!-- ══ MODAL CONFIRMATION SUPPRESSION ══ -->
<div class="modal-overlay" id="confirmModal" onclick="handleConfirmOverlay(event)">
    <div class="confirm-modal">
        <div class="confirm-modal-header">
            <div class="confirm-icon">
                <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg>
            </div>
            <div class="confirm-title">Supprimer l'abonnement ?</div>
            <div class="confirm-text" id="confirmText">Cette action est irréversible.</div>
        </div>
        <div class="confirm-footer">
            <button class="btn-confirm-cancel" onclick="closeConfirm()">Annuler</button>
            <button class="btn-confirm-delete" onclick="deletePlan()">Supprimer</button>
        </div>
    </div>
</div>

<!-- ══ TOAST ══ -->
<div class="toast" id="toast">
    <div class="toast-icon" id="toastIcon">
        <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
    </div>
    <span id="toastMsg"></span>
</div>

<script>
    const API           = '<?= BASE_PATH ?>/api/admin/subscriptions';
    // Devise globale courante (depuis PHP)
    let deviseGlobale   = '<?= htmlspecialchars($deviseGlobale) ?>';
    // Prix portfolio courant (pré-rempli depuis PHP)
    let prixPortfolioCourant = <?= number_format($prixPortfolio, 2, '.', '') ?>;
    // Y a-t-il déjà des abonnements ? (pour verrouiller la devise)
    const hasAbonnements = <?= !empty($abonnements) ? 'true' : 'false' ?>;

    let deleteId = null;

    // ── Toast ──
    function showToast(msg, type = 'success') {
        const t = document.getElementById('toast');
        const icon = document.getElementById('toastIcon');
        document.getElementById('toastMsg').textContent = msg;
        t.className = 'toast ' + type;
        icon.innerHTML = type === 'success'
            ? '<svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>'
            : '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>';
        t.classList.add('show');
        setTimeout(() => t.classList.remove('show'), 3500);
    }

    // ── Devise — toujours éditable ──
    function applyDeviseLock() {
        const select = document.getElementById('planDevise');
        const lockInfo = document.getElementById('deviseLockInfo');
        // Devise is always editable; lock info hidden
        select.disabled = false;
        if (lockInfo) lockInfo.style.display = 'none';
    }

    // ── Modals ──

    function openCreateModal() {
        document.getElementById('planId').value = '';
        document.getElementById('planNom').value = '';
        document.getElementById('planDesc').value = '';
        document.getElementById('planPrix').value = '';
        document.getElementById('planDevise').value = deviseGlobale;
        document.getElementById('planDuree').value = '';
        document.getElementById('planPortfolios').value = '';
        // Pré-remplir le prix portfolio avec la valeur actuelle
        document.getElementById('planCvMax').value = '';
        document.getElementById('planTentatives').value = '0';
        pdRemplir({});
        document.getElementById('tentativesGroup').style.display = 'block';
        document.getElementById('modalTitle').innerHTML = `
            <svg viewBox="0 0 24 24" style="width:18px;height:18px;stroke:var(--accent);fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Nouvel abonnement`;
        applyDeviseLock();
        document.getElementById('formModal').classList.add('open');
    }

    // editPlanById: looks up plan data from button's data-plan attribute (safe with special chars)
    function editPlanById(id) {
        const btn = document.querySelector(`.action-btn.edit[onclick="editPlanById(${id})"]`);
        if (!btn) return;
        let plan;
        try { plan = JSON.parse(btn.getAttribute('data-plan')); } catch(e) { return; }
        editPlan(plan);
    }

    function editPlan(plan) {
        document.getElementById('planId').value = plan.id;
        document.getElementById('planNom').value = plan.nom;
        document.getElementById('planDesc').value = plan.description || '';
        document.getElementById('planPrix').value = plan.prix;
        document.getElementById('planDevise').value = plan.devise;
        document.getElementById('planDuree').value = plan.duree_jours;
        document.getElementById('planPortfolios').value = plan.nombre_portfolios_max;
        document.getElementById('planCvMax').value = plan.nombre_cv_max ?? 0;
        document.getElementById('planTentatives').value = plan.nb_tentatives_modification ?? 0;
        pdRemplir(plan);
        // Champ « modifications » disponible pour tous les plans (0 = illimité)
        document.getElementById('tentativesGroup').style.display = 'block';
        document.getElementById('modalTitle').innerHTML = `
            <svg viewBox="0 0 24 24" style="width:18px;height:18px;stroke:var(--accent);fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            Modifier l'abonnement`;
        applyDeviseLock();
        document.getElementById('formModal').classList.add('open');
    }

    // Droits du plan (D-047) : champs vides = illimité ; un plan sans les colonnes (avant migration) garde tout permis.
    function pdRemplir(p) {
        const b = (v) => v === undefined || v === null ? true : (v === true || v === 1 || v === '1');
        const n = (v) => v === undefined || v === null ? '' : String(v);
        document.getElementById('planIa').checked = b(p.ia_active);
        document.getElementById('planTempsReel').checked = b(p.offres_temps_reel);
        document.getElementById('planAlertes').checked = b(p.offres_alertes);
        document.getElementById('planLettresMax').value = n(p.lettres_max);
        document.getElementById('planLettresIa').value = n(p.lettres_ia_mois);
        document.getElementById('planTraductions').value = n(p.traductions_mois);
        document.getElementById('planPrixTraduction').value = p.prix_traduction ? String(parseFloat(p.prix_traduction)) : '';
    }

    function closeModal() {
        document.getElementById('formModal').classList.remove('open');
    }

    function handleOverlayClick(e) {
        if (e.target === document.getElementById('formModal')) closeModal();
    }

    // ── Save abonnement ──
    // Afficher/masquer le champ tentatives selon le prix
    document.getElementById('planPrix').addEventListener('input', function() {
        const val = parseFloat(this.value);
        document.getElementById('tentativesGroup').style.display = 'block';
    });

    async function savePlan() {
        const id             = document.getElementById('planId').value;
        const nom            = document.getElementById('planNom').value.trim();
        const prix           = document.getElementById('planPrix').value;
        const duree          = document.getElementById('planDuree').value;
        const portfolios     = document.getElementById('planPortfolios').value;
        const cvMax          = document.getElementById('planCvMax').value;
        const tentatives     = document.getElementById('planTentatives').value;

        if (!nom)             { showToast('Le nom est requis.', 'error'); return; }
        if (prix === '')      { showToast('Le prix est requis.', 'error'); return; }
        if (duree === '')     { showToast('La durée est requise.', 'error'); return; }
        if (portfolios === '') { showToast('Le nombre de portfolios est requis.', 'error'); return; }
        if (cvMax === '')     { showToast('Le nombre de CV est requis.', 'error'); return; }

        const btn = document.getElementById('saveBtn');
        btn.disabled = true;
        btn.innerHTML = '<svg viewBox="0 0 24 24" style="width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:2;animation:spin .7s linear infinite"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 11-2.12-9.36L23 10"/></svg> Enregistrement…';

        // Devise : si verrouillée, on force la valeur globale
        const devise = hasAbonnements ? deviseGlobale : document.getElementById('planDevise').value;

        const payload = {
            nom,
            description: document.getElementById('planDesc').value.trim(),
            prix: parseFloat(prix),
            devise,
            duree_jours: parseInt(duree),
            nombre_portfolios_max: parseInt(portfolios),
            nombre_cv_max: parseInt(cvMax),
            nb_tentatives_modification: Math.max(0, parseInt(tentatives || 0) || 0),
            ia_active: document.getElementById('planIa').checked,
            offres_temps_reel: document.getElementById('planTempsReel').checked,
            offres_alertes: document.getElementById('planAlertes').checked,
            lettres_max: document.getElementById('planLettresMax').value,
            lettres_ia_mois: document.getElementById('planLettresIa').value,
            traductions_mois: document.getElementById('planTraductions').value,
            prix_traduction: document.getElementById('planPrixTraduction').value || 0
        };

        const url = id ? `${API}/update` : `${API}/create`;
        if (id) payload.id = parseInt(id);

        try {
            const res     = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const rawText = await res.text();
            let data;
            try {
                data = JSON.parse(rawText);
            } catch (_) {
                console.error('Réponse non-JSON :', rawText);
                showToast('Erreur serveur — réponse invalide. Voir console.', 'error');
                return;
            }

            if (data.success) {
                showToast(id ? 'Abonnement mis à jour !' : 'Abonnement créé !', 'success');
                closeModal();
                phLiveSwap(['#cardsGrid', '.stats-row']);
            } else {
                showToast(data.message || 'Une erreur est survenue.', 'error');
            }
        } catch (e) {
            showToast('Erreur réseau : ' + e.message, 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<svg viewBox="0 0 24 24" style="width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:2.5;stroke-linecap:round"><polyline points="20 6 9 17 4 12"/></svg> Enregistrer';
        }
    }

    // ── Sauvegarder le prix portfolio depuis la banner (applique à TOUS) ──
    async function savePortfolioPrice() {
        const prix = document.getElementById('globalPortfolioPrice').value;
        if (prix === '' || parseFloat(prix) < 0) {
            showToast('Veuillez saisir un prix valide (≥ 0).', 'error');
            return;
        }

        const btn = document.getElementById('ppbSaveBtn');
        btn.disabled = true;
        btn.innerHTML = '<svg viewBox="0 0 24 24" style="width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:2;animation:spin .7s linear infinite"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 11-2.12-9.36L23 10"/></svg> Enregistrement…';

        try {
            const res     = await fetch(`${API}/update-portfolio-price`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ prix_creation_portfolio: parseFloat(prix) })
            });
            const rawText = await res.text();
            let data;
            try { data = JSON.parse(rawText); }
            catch (_) {
                console.error('Réponse non-JSON :', rawText);
                showToast('Erreur serveur — réponse invalide.', 'error');
                return;
            }

            if (data.success) {
                prixPortfolioCourant = parseFloat(prix);
                showToast('Prix de création portfolio mis à jour pour tous les abonnements !', 'success');
                phLiveSwap(['#cardsGrid', '.stats-row']);
            } else {
                showToast(data.message || 'Une erreur est survenue.', 'error');
            }
        } catch (e) {
            showToast('Erreur réseau : ' + e.message, 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<svg viewBox="0 0 24 24" style="width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:2.5;stroke-linecap:round"><polyline points="20 6 9 17 4 12"/></svg> Enregistrer';
        }
    }

    // ── Gratuité du premier CV / portfolio : enregistrée dès le clic ──
    document.querySelectorAll('[data-pg]').forEach(function (cb) {
        cb.addEventListener('change', async function () {
            const k = cb.getAttribute('data-pg'), body = { premiers_gratuits: {} }; body.premiers_gratuits[k] = cb.checked;
            try {
                const r = await fetch(`${API}/update-cv-price`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
                const d = await r.json();
                if (d.success) { showToast('Réglage enregistré.', 'success'); } else { cb.checked = !cb.checked; showToast(d.message || 'Erreur.', 'error'); }
            } catch (e) { cb.checked = !cb.checked; showToast('Erreur réseau.', 'error'); }
        });
    });

    // ── Sauvegarder le prix CV (applique à TOUS) ──
    async function saveCvPrice() {
        const prix = document.getElementById('globalCvPrice').value;
        if (prix === '' || parseFloat(prix) < 0) {
            showToast('Veuillez saisir un prix valide (≥ 0).', 'error');
            return;
        }
        const btn = document.getElementById('cvPriceBtn');
        btn.disabled = true;
        btn.innerHTML = '<svg viewBox="0 0 24 24" style="width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:2;animation:spin .7s linear infinite"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 11-2.12-9.36L23 10"/></svg> Application…';
        try {
            const res  = await fetch(`${API}/update-cv-price`, {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ prix_creation_cv: parseFloat(prix) })
            });
            const data = await res.json();
            if (data.success) {
                showToast('Prix de création CV mis à jour pour tous les abonnements !', 'success');
                phLiveSwap(['#cardsGrid', '.stats-row']);
            } else {
                showToast(data.message || 'Une erreur est survenue.', 'error');
            }
        } catch(e) {
            showToast('Erreur réseau : ' + e.message, 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<svg viewBox="0 0 24 24" style="width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:2.5;stroke-linecap:round"><polyline points="20 6 9 17 4 12"/></svg> Appliquer à tous';
        }
    }

    // ── Delete ──
    function confirmDelete(id, nom) {
        deleteId = id;
        document.getElementById('confirmText').textContent = `Voulez-vous vraiment supprimer le plan « ${nom} » ? Cette action est irréversible.`;
        document.getElementById('confirmModal').classList.add('open');
    }

    function closeConfirm() {
        document.getElementById('confirmModal').classList.remove('open');
        deleteId = null;
    }

    function handleConfirmOverlay(e) {
        if (e.target === document.getElementById('confirmModal')) closeConfirm();
    }

    async function deletePlan() {
        if (!deleteId) return;
        try {
            const res  = await fetch(`${API}/delete`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: deleteId })
            });
            const data = await res.json();
            if (data.success) {
                document.getElementById('card-' + deleteId)?.remove();
                showToast('Abonnement supprimé.', 'success');
            } else {
                showToast(data.message || 'Erreur lors de la suppression.', 'error');
            }
        } catch (e) {
            showToast('Erreur réseau.', 'error');
        }
        closeConfirm();
    }

    // Spin anim
    const style = document.createElement('style');
    style.textContent = '@keyframes spin { to { transform: rotate(360deg); } }';
    document.head.appendChild(style);
</script>
</div>
<?php adminFooterScripts(); ?>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>