<?php

$pageTitle  = 'Historique paiements';
$activePage = 'payment-history';
require_once app_path('Legacy/admin_layout.php');

// ── Vérification accès ──────────────────────────────────────
requireAdminPerm('payment-history');

$totalTx=$nbSucces=$nbAttente=$nbEchec=0;
$totalEncaisse=0.0;
$transactions=[];

try {
    $pdo = getDB();

    // Marquer les notifications de paiement comme lues quand l'admin consulte l'historique
    try {
        $pdo->exec("UPDATE admin_payment_notifications SET is_read=1 WHERE is_read=0");
    } catch(Exception $eNotif){}

    $allTransactions = [];

    // S'assure que la colonne mode (Sandbox/Live) existe sur les tables
    // paiement et paiement_cv avant de les interroger (installations
    // existantes qui ne l'auraient pas encore).
    ensurePaiementModeColumn($pdo, 'paiement');
    ensurePaiementModeColumn($pdo, 'paiement_cv');

    // Table paiement (portfolios)
    try {
        $rows = $pdo->query("
            SELECT p.id,
                   p.reference,
                   p.montant,
                   COALESCE(p.devise,'XOF') as devise,
                   COALESCE(p.mode,'') as mode_paiement,
                   p.statut,
                   p.created_at as date_paiement,
                   p.created_at,
                   u.email as user_email,
                   u.fullname as user_fullname,
                   u.avatar_url as user_avatar,
                   COALESCE(po.titre, TRIM(CONCAT(COALESCE(po.prenom,''),' ',COALESCE(po.nom,'')))) as abonnement_nom,
                   NULL as moyen_nom,
                   'Portfolio' as type_label,
                   p.moneroo_payment_id as payment_gateway_id,
                   p.ip_payeur as ip_payeur,
                   " . \App\Support\Paiement\PaiementAffichage::select('paiement') . "
            FROM paiement p
            LEFT JOIN users u ON u.id = p.user_id
            LEFT JOIN portfolios po ON po.id = p.portfolio_id
            ORDER BY p.created_at DESC LIMIT 300
        ")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) { $r['_table']='paiement'; $allTransactions[]=$r; }
    } catch(Exception $e){ error_log('paiement query error: '.$e->getMessage()); }

    // Table paiement_cv (CV)
    try {
        $rows = $pdo->query("
            SELECT p.id,
                   p.reference,
                   p.montant,
                   COALESCE(p.devise,'XOF') as devise,
                   COALESCE(p.mode,'') as mode_paiement,
                   p.statut,
                   p.created_at as date_paiement,
                   p.created_at,
                   u.email as user_email,
                   u.fullname as user_fullname,
                   u.avatar_url as user_avatar,
                   NULL as abonnement_nom,
                   NULL as moyen_nom,
                   'CV' as type_label,
                   p.moneroo_payment_id as payment_gateway_id,
                   NULL as ip_payeur,
                   " . \App\Support\Paiement\PaiementAffichage::select('paiement_cv') . "
            FROM paiement_cv p
            LEFT JOIN users u ON u.id = p.user_id
            ORDER BY p.created_at DESC LIMIT 300
        ")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) { $r['_table']='paiement_cv'; $allTransactions[]=$r; }
    } catch(Exception $e){}

    // Table paiements (abonnements)
    try {
        $rows = $pdo->query("
            SELECT p.id,
                   p.reference,
                   p.montant,
                   COALESCE(p.devise,'XOF') as devise,
                   COALESCE(p.mode,'') as mode_paiement,
                   CASE p.statut
                       WHEN 'succes' THEN 'success'
                       WHEN 'echec' THEN 'failed'
                       WHEN 'en_attente' THEN 'pending'
                       ELSE p.statut
                   END as statut,
                   p.date_paiement,
                   p.created_at,
                   u.email as user_email,
                   u.fullname as user_fullname,
                   u.avatar_url as user_avatar,
                   a.nom as abonnement_nom,
                   mp.nom as moyen_nom,
                   'Abonnement' as type_label,
                   p.reference as payment_gateway_id,
                   NULL as ip_payeur,
                   " . \App\Support\Paiement\PaiementAffichage::select('paiements') . "
            FROM paiements p
            LEFT JOIN users u ON u.id = p.user_id
            LEFT JOIN abonnements a ON a.id = p.abonnement_id
            LEFT JOIN moyens_paiements mp ON mp.id = p.moyen_paiement_id
            ORDER BY p.created_at DESC LIMIT 300
        ")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) { $r['_table']='paiements'; $allTransactions[]=$r; }
    } catch(Exception $e){}

    usort($allTransactions, fn($a,$b) => strtotime($b['created_at']) - strtotime($a['created_at']));
    $transactions = array_slice($allTransactions, 0, 500);

    foreach($transactions as $i => &$tx) {
        // Normalise le statut pour cohérence JS
        $s = strtolower(trim($tx['statut'] ?? ''));
        if ($s === 'succes' || $s === 'success') $tx['statut'] = 'success';
        elseif ($s === 'en_attente' || $s === 'pending') $tx['statut'] = 'pending';
        elseif ($s === 'echec' || $s === 'failed' || $s === 'cancelled') $tx['statut'] = 'failed';

        // Normalise le mode (Sandbox/Live) — vide = inconnu (ancien paiement
        // enregistré avant l'ajout de cette colonne).
        $tx['mode_paiement'] = strtolower(trim($tx['mode_paiement'] ?? ''));
        if (!in_array($tx['mode_paiement'], ['sandbox','live'], true)) $tx['mode_paiement'] = '';

        $tx['initials'] = strtoupper(substr($tx['user_fullname']?:$tx['user_email']?:'?',0,1));
        $tx['date_fmt'] = date('d/m/Y H:i', strtotime($tx['date_paiement']?:$tx['created_at']));
        $tx['_idx'] = $i;
        // D-059 : montant réellement payé, frais, moyen réel et numéro masqué quand Moneroo a été interrogé.
        $tx = \App\Support\Paiement\PaiementAffichage::completer($tx);
    }
    unset($tx);

    $totalTx    = count($transactions);
    $nbSucces   = count(array_filter($transactions, fn($t) => $t['statut']==='success'));
    $nbAttente  = count(array_filter($transactions, fn($t) => $t['statut']==='pending'));
    $nbEchec    = count(array_filter($transactions, fn($t) => $t['statut']==='failed'));

    try { $totalEncaisse += (float)$pdo->query("SELECT COALESCE(SUM(montant),0) FROM paiement WHERE statut='success'")->fetchColumn(); } catch(Exception $e){}
    try { $totalEncaisse += (float)$pdo->query("SELECT COALESCE(SUM(montant),0) FROM paiement_cv WHERE statut='success'")->fetchColumn(); } catch(Exception $e){}
    try { $totalEncaisse += (float)$pdo->query("SELECT COALESCE(SUM(montant),0) FROM paiements WHERE statut='succes'")->fetchColumn(); } catch(Exception $e){}

} catch(Exception $e){ $transactions=[]; }

// Encode transactions JSON for JS
$txJson = json_encode(array_map(fn($t) => [
    'idx'         => $t['_idx'],
    'id'          => $t['id'],
    'reference'   => $t['reference'] ?? '',
    'montant'     => $t['montant'] ?? 0,
    'devise'      => $t['devise'] ?? 'XOF',
    'statut'      => $t['statut'] ?? '',
    'type_label'  => $t['type_label'] ?? '',
    'mode_paiement' => $t['mode_paiement'] ?? '',
    'date_fmt'    => $t['date_fmt'] ?? '',
    'user_fullname'=> $t['user_fullname'] ?? 'Anonyme',
    'user_email'  => $t['user_email'] ?? '',
    'user_avatar' => $t['user_avatar'] ?? '',
    'initials'    => $t['initials'] ?? '?',
    'abonnement_nom' => $t['abonnement_nom'] ?? '',
    'moyen_nom'   => $t['moyen_nom'] ?? '',
    'payment_gateway_id' => $t['payment_gateway_id'] ?? '',
    'ip_payeur'   => $t['ip_payeur'] ?? '',
    '_table'      => $t['_table'] ?? '',
    'created_at'  => $t['created_at'] ?? '',
] + \App\Support\Paiement\PaiementAffichage::json($t), $transactions), JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
<title>Historique paiements — <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<?php adminCSS(); ?>
<style>
/* ── TABS ─────────────────────────────────────── */
.tabs-wrap{display:flex;align-items:center;gap:5px;background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:5px;margin-bottom:20px;overflow-x:auto;-webkit-overflow-scrolling:touch;scrollbar-width:none}
.tabs-wrap::-webkit-scrollbar{display:none}
.tab-btn{display:flex;align-items:center;gap:7px;padding:9px 16px;border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.82rem;font-weight:600;color:var(--text-3);transition:all .2s;cursor:pointer;white-space:nowrap;background:transparent;flex-shrink:0;border:none}
.tab-btn svg{width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}
.tab-btn:hover{color:var(--text-2);background:var(--bg)}
.tab-btn.active{background:var(--grad);color:#fff;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.tab-count{display:inline-flex;background:rgba(255,255,255,.25);color:inherit;font-size:.64rem;font-weight:600;padding:1px 6px;border-radius:50px;margin-left:1px}
.tab-btn:not(.active) .tab-count{background:rgba(23,61,255,.1);color:var(--accent)}

/* ── STATS ────────────────────────────────────── */
.stats-row{display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-bottom:20px}
.scard{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:18px;display:flex;align-items:center;gap:14px}
.scard-icon{width:48px;height:48px;border-radius:13px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.scard-icon.ic-total{background:#1230d6;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.scard-icon.ic-success{background:#059669;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.scard-icon.ic-pending{background:#d97706;box-shadow:0 6px 16px rgba(217,119,6,.3)}
.scard-icon.ic-failed{background:#dc2626;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.scard-icon.ic-money{background:#0891b2;box-shadow:0 6px 16px rgba(8,145,178,.3)}
.scard-icon svg{width:22px;height:22px;stroke:#fff;fill:none;stroke-width:2}
.scard-content{flex:1;min-width:0}
.scard-val{font-family:var(--font-display);font-size:1.9rem;font-weight:400;color:var(--text);line-height:1}
.scard-val.green{color:var(--success)}.scard-val.orange{color:var(--warning)}.scard-val.red{color:var(--danger)}.scard-val.blue{color:var(--accent)}
.scard-lbl{font-size:10px;font-weight:600;color:var(--text-3);text-transform:none;letter-spacing:0;margin-top:5px}

/* ── TOOLBAR ──────────────────────────────────── */
.toolbar{display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap;align-items:center}
.search-wrap{position:relative;flex:1;min-width:180px}
.search-wrap svg{position:absolute;left:11px;top:50%;transform:translateY(-50%);width:15px;height:15px;stroke:var(--text-3);fill:none;stroke-width:2;pointer-events:none}
.search-inp{width:100%;padding:9px 12px 9px 34px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:13px;color:var(--text);background:var(--surface);outline:none;transition:border-color .18s}
.search-inp:focus{border-color:var(--accent)}
.fsel{padding:9px 12px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:13px;color:var(--text);background:var(--surface);cursor:pointer;outline:none;flex-shrink:0}
.tx-count{font-size:12px;color:var(--text-3);font-weight:600;margin-left:auto;white-space:nowrap}

/* ── TABLE (desktop) ──────────────────────────── */
.table-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden}
.table-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch}
table.tx-table{width:100%;border-collapse:collapse;min-width:680px}
.tx-table th{padding:10px 14px;text-align:left;font-size:10.5px;font-weight:600;color:var(--text-3);text-transform:none;letter-spacing:0;background:var(--bg);border-bottom:1px solid var(--border);white-space:nowrap}
.tx-table td{padding:11px 14px;border-bottom:1px solid var(--border);font-size:13px;color:var(--text);vertical-align:middle}
.tx-table tr:last-child td{border-bottom:none}
.tx-table tr:hover td{background:rgba(23,61,255,.02)}
.user-cell{display:flex;align-items:center;gap:9px}
.mini-av{width:32px;height:32px;border-radius:50%;background:#1230d6;display:flex;align-items:center;justify-content:center;font-family:var(--font-body);font-weight:600;font-size:11px;color:#fff;flex-shrink:0;overflow:hidden}
.mini-av img{width:100%;height:100%;object-fit:cover}
.uname{font-weight:600;font-size:13px;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:130px}
.uemail{font-size:11px;color:var(--text-3);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:130px}
.amount{font-family:var(--font-display);font-size:15px;font-weight:400;color:var(--text);white-space:nowrap}
.statut-pill{display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:600;padding:3px 10px;border-radius:8px}
.statut-pill::before{content:'';width:6px;height:6px;border-radius:50%;background:currentColor}
.statut-pill.success{background:var(--success-soft);color:var(--success)}
.statut-pill.pending{background:var(--warning-soft);color:var(--warning)}
.statut-pill.failed,.statut-pill.cancelled{background:var(--danger-soft);color:var(--danger)}
.type-badge{font-size:11px;font-weight:600;padding:2px 9px;border-radius:8px;background:var(--accent-soft);color:var(--accent);white-space:nowrap}
.type-badge.cv{background:rgba(76,201,240,.12);color:#0891b2}
.type-badge.portfolio{background:rgba(23,61,255,.1);color:var(--accent)}
.type-badge.abonnement{background:rgba(6,214,160,.12);color:#059669}
.mode-badge{display:inline-flex;align-items:center;font-size:11px;font-weight:600;padding:2px 9px;border-radius:8px;white-space:nowrap;margin-left:6px}
.mode-badge.sandbox{background:rgba(248,150,30,.12);color:#c2670a}
.mode-badge.live{background:rgba(6,214,160,.12);color:#059669}
.empty-tx{text-align:center;padding:40px;color:var(--text-3);font-size:13px}

/* ── DETAIL BUTTON ────────────────────────────── */
.btn-detail{display:inline-flex;align-items:center;justify-content:center;gap:5px;padding:5px 12px;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:var(--bg);color:var(--text-2);font-family:var(--font-body);font-size:12px;font-weight:600;cursor:pointer;transition:all .18s;white-space:nowrap}
.btn-detail:hover{border-color:var(--accent);color:var(--accent);background:var(--accent-soft)}
.btn-detail svg{width:13px;height:13px;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}

/* ── MOBILE CARDS ─────────────────────────────── */
.mobile-list{display:none;flex-direction:column;gap:10px}
/* D-059 : détail du paiement réel */
.tx-sub{font-size:11px;color:var(--text-3);font-weight:500;margin-top:2px}
.tx-moyen{font-size:12px;color:var(--text-2);max-width:190px}
.tx-nonverif{color:var(--text-3);font-style:italic}
.m-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:14px;transition:transform .15s}
.m-card:active{transform:scale(.99)}
.m-card-top{display:flex;align-items:center;gap:10px;margin-bottom:10px}
.m-card-user{flex:1;min-width:0}
.m-card-name{font-weight:600;font-size:13.5px;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.m-card-email{font-size:11px;color:var(--text-3);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:1px}
.m-card-mid{display:flex;align-items:center;justify-content:space-between;margin-bottom:10px}
.m-card-amount{font-family:var(--font-display);font-size:1.4rem;font-weight:400;color:var(--text)}
.m-card-badges{display:flex;gap:6px;flex-wrap:wrap}
.m-card-foot{display:flex;align-items:center;justify-content:space-between;padding-top:10px;border-top:1px solid var(--border)}
.m-card-date{font-size:11px;color:var(--text-3);font-weight:600}
.m-card-btn{display:inline-flex;align-items:center;gap:5px;padding:6px 14px;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:var(--bg);color:var(--text-2);font-family:var(--font-body);font-size:12px;font-weight:600;cursor:pointer;transition:all .18s}
.m-card-btn:hover,.m-card-btn:active{border-color:var(--accent);color:var(--accent);background:var(--accent-soft)}
.m-card-btn svg{width:13px;height:13px;stroke:currentColor;fill:none;stroke-width:2}

/* ── DETAIL MODAL ─────────────────────────────── */
.detail-overlay{display:none;position:fixed;inset:0;background:rgba(10,14,36,.65);backdrop-filter:blur(6px);z-index:9000;align-items:flex-end;justify-content:center;padding:0}
.detail-overlay.open{display:flex;animation:fadeInM .2s ease}
@keyframes fadeInM{from{opacity:0}to{opacity:1}}
.detail-modal{background:var(--surface);width:100%;max-width:560px;border-radius:22px 22px 0 0;max-height:92vh;overflow-y:auto;box-shadow:0 -8px 60px rgba(0,0,0,.25);animation:slideUp .3s cubic-bezier(.4,0,.2,1)}
@keyframes slideUp{from{transform:translateY(100%)}to{transform:translateY(0)}}
.detail-handle{width:40px;height:4px;background:var(--border);border-radius:4px;margin:12px auto 0}
.detail-header{padding:16px 20px 14px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
.detail-title{font-family:var(--font-display);font-size:17px;font-weight:400;color:var(--text)}
.detail-close{width:34px;height:34px;border-radius:var(--radius-sm);background:var(--bg);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;cursor:pointer;color:var(--text-2);transition:all .18s;flex-shrink:0}
.detail-close:hover{background:var(--danger-soft);color:var(--danger)}
.detail-close svg{width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2.5}
.detail-body{padding:20px}

/* User hero in modal */
.detail-user-hero{display:flex;align-items:center;gap:14px;padding:16px;background:var(--bg);border-radius:var(--radius);margin-bottom:16px}
.detail-hero-av{width:52px;height:52px;border-radius:50%;background:#1230d6;display:flex;align-items:center;justify-content:center;font-family:var(--font-body);font-weight:600;font-size:16px;color:#fff;flex-shrink:0;overflow:hidden;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.detail-hero-av img{width:100%;height:100%;object-fit:cover}
.detail-hero-name{font-family:var(--font-display);font-weight:400;font-size:16px;color:var(--text)}
.detail-hero-email{font-size:12px;color:var(--text-3);margin-top:2px}

/* Amount hero */
.detail-amount-hero{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;background:rgba(23,61,255,.07);border:1px solid rgba(23,61,255,.15);border-radius:var(--radius);margin-bottom:16px}
.detail-amount-val{font-family:var(--font-display);font-size:2rem;font-weight:400;color:var(--text);line-height:1}
.detail-amount-devise{font-size:13px;color:var(--text-3);font-weight:600;margin-top:4px}

/* Detail rows */
.detail-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px}
.detail-item{background:var(--bg);border-radius:var(--radius-sm);padding:12px 14px}
.detail-item.full{grid-column:1/-1}
.detail-lbl{font-size:10.5px;font-weight:600;color:var(--text-3);text-transform:none;letter-spacing:0;margin-bottom:5px}
.detail-val{font-size:13px;font-weight:600;color:var(--text);word-break:break-all}
.detail-val.mono{font-family:'Courier New',monospace;font-size:11.5px;color:var(--text-2);word-break:break-all}
.detail-val.muted{color:var(--text-3);font-weight:600}

/* On desktop, modal is centered, not bottom sheet */
@media(min-width:640px){
    .detail-overlay{align-items:center;padding:16px}
    .detail-modal{border-radius:20px;max-height:88vh}
    @keyframes slideUp{from{transform:scale(.94);opacity:0}to{transform:scale(1);opacity:1}}
    .detail-handle{display:none}
}

/* ── RESPONSIVE ──────────────────────────────── */
@media(max-width:1200px){.stats-row{grid-template-columns:repeat(3,1fr)}}
@media(max-width:900px){
    .toolbar{flex-direction:column;align-items:stretch}
    .search-wrap{max-width:none}
    .fsel{width:100%}
    .tx-count{margin-left:0}
    .stats-row{grid-template-columns:repeat(3,1fr)}
}
@media(max-width:700px){
    /* Switch to card view, hide table */
    .table-card{display:none}
    .mobile-list{display:flex}
    .stats-row{grid-template-columns:repeat(2,1fr)}
    .scard-val{font-size:1.4rem}
}
@media(max-width:480px){
    .stats-row{grid-template-columns:1fr 1fr}
    .scard{padding:12px}
    .scard-val{font-size:1.2rem}
    .tabs-wrap{gap:3px}
    .tab-btn{padding:8px 12px;font-size:.76rem}
    .detail-grid{grid-template-columns:1fr}
}
</style>
</head>
<body>

<?php adminSidebar($activePage,$navItems ?? [],$adminInitials,$adminAvatar,$adminName,$adminEmail,$adminId,$totalNotifs); ?>

<div class="main">
<?php adminTopbar('Historique paiements','Administration &rsaquo; Historique paiements',$totalNotifs,$adminInitials,$adminAvatar,$adminName,true); ?>

<div class="content">

    <!-- TABS -->
    <div class="tabs-wrap">
        <button class="tab-btn active" id="tab-all" onclick="switchTab('all')">
            <svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
            Toutes <span class="tab-count" id="cnt-all"><?= $totalTx ?></span>
        </button>
        <button class="tab-btn" id="tab-portfolio" onclick="switchTab('portfolio')">
            <svg viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
            Portfolios <span class="tab-count" id="cnt-portfolio"><?= count(array_filter($transactions,fn($t)=>strtolower($t['type_label']??'')=='portfolio')) ?></span>
        </button>
        <button class="tab-btn" id="tab-cv" onclick="switchTab('cv')">
            <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            CV <span class="tab-count" id="cnt-cv"><?= count(array_filter($transactions,fn($t)=>strtolower($t['type_label']??'')=='cv')) ?></span>
        </button>
        <button class="tab-btn" id="tab-abonnement" onclick="switchTab('abonnement')">
            <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            Abonnements <span class="tab-count" id="cnt-abonnement"><?= count(array_filter($transactions,fn($t)=>strtolower($t['type_label']??'')=='abonnement')) ?></span>
        </button>
    </div>

    <!-- STATS -->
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
            <div class="scard-content"><div class="scard-val" id="statEncaisse" style="font-size:1.1rem;white-space:nowrap"><?= number_format($totalEncaisse,0,',',' ') ?> XOF</div><div class="scard-lbl">Encaissé</div></div>
        </div>
    </div>

    <!-- TOOLBAR -->
    <div class="toolbar">
        <div class="search-wrap">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" class="search-inp" id="txSearch" placeholder="Nom, email, référence…">
        </div>
        <select class="fsel" id="txStatutFilter">
            <option value="">Tous les statuts</option>
            <option value="success">Réussis</option>
            <option value="pending">En attente</option>
            <option value="failed">Échoués</option>
        </select>
        <span class="tx-count" id="txCount"><?= $totalTx ?> transaction<?= $totalTx>1?'s':'' ?></span>
    </div>

    <!-- TABLE (desktop) -->
    <div class="table-card">
        <div class="table-scroll">
            <table class="tx-table">
                <thead>
                    <tr>
                        <th>Utilisateur</th>
                        <th>Montant payé</th>
                        <th>Moyen</th>
                        <th>Statut</th>
                        <th>Type</th>
                        <th>Info / Plan</th>
                        <th>Date</th>
                        <th>Détails</th>
                    </tr>
                </thead>
                <tbody id="txTableBody">
                <?php if(empty($transactions)): ?>
                    <tr><td colspan="8"><div class="empty-tx">Aucune transaction trouvée</div></td></tr>
                <?php else: ?>
                    <?php foreach($transactions as $tx): ?>
                    <tr class="tx-row"
                        data-idx="<?= $tx['_idx'] ?>"
                        data-search="<?= strtolower(htmlspecialchars(($tx['user_fullname']?:'').($tx['user_email']?:'').($tx['reference']?:'').($tx['abonnement_nom']?:''))) ?>"
                        data-statut="<?= htmlspecialchars($tx['statut']) ?>"
                        data-type="<?= htmlspecialchars(strtolower($tx['type_label']??'')) ?>"
                        data-mode="<?= htmlspecialchars($tx['mode_paiement']??'') ?>"
                        data-montant="<?= (float)($tx['montant_affiche']??0) ?>">
                        <td>
                            <div class="user-cell">
                                <div class="mini-av">
                                    <?php if(!empty($tx['user_avatar'])): ?><img src="<?= htmlspecialchars($tx['user_avatar']) ?>" alt="<?= $tx['initials'] ?>"><?php else: ?><?= $tx['initials'] ?><?php endif; ?>
                                </div>
                                <div>
                                    <div class="uname"><?= htmlspecialchars($tx['user_fullname']?:'Anonyme') ?></div>
                                    <div class="uemail"><?= htmlspecialchars($tx['user_email']??'') ?></div>
                                </div>
                            </div>
                        </td>
                        <td><span class="amount"><?= number_format((float)$tx['montant_affiche'],0,',',' ') ?> <?= htmlspecialchars($tx['devise_affichee']) ?></span><?php if ($tx['frais'] !== null && $tx['frais'] > 0): ?><div class="tx-sub">dont <?= number_format((float)$tx['frais'],0,',',' ') ?> de frais · prix <?= number_format((float)$tx['prix'],0,',',' ') ?></div><?php elseif (! $tx['verifie']): ?><div class="tx-sub">prix enregistré, non vérifié</div><?php endif; ?></td>
                        <td class="tx-moyen"><span class="<?= $tx['verifie'] ? '' : 'tx-nonverif' ?>"><?= htmlspecialchars($tx['moyen_affiche']) ?></span><?php if ($tx['payeur_masque'] !== '' || $tx['passerelle'] !== ''): ?><div class="tx-sub"><?= htmlspecialchars(trim($tx['payeur_masque'] . ($tx['payeur_masque'] !== '' && $tx['passerelle'] !== '' ? ' · ' : '') . $tx['passerelle'])) ?></div><?php endif; ?></td>
                        <td><span class="statut-pill <?= htmlspecialchars($tx['statut']) ?>"><?= htmlspecialchars($tx['etape_libelle']) ?></span></td>
                        <td>
                            <span class="type-badge <?= strtolower($tx['type_label']??'') ?>"><?= htmlspecialchars($tx['type_label']??'—') ?></span>
                            <?php if ($tx['mode_paiement'] === 'sandbox'): ?><span class="mode-badge sandbox"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0;vertical-align:middle"><path d="M9 3h6M10 3v6.5L4.5 18a2 2 0 001.7 3h11.6a2 2 0 001.7-3L14 9.5V3"/></svg> Sandbox</span>
                            <?php elseif ($tx['mode_paiement'] === 'live'): ?><span class="mode-badge live"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0;vertical-align:middle"><circle cx="12" cy="12" r="2"/><path d="M16.24 7.76a6 6 0 010 8.49M7.76 16.24a6 6 0 010-8.49M19.07 4.93a10 10 0 010 14.14M4.93 4.93a10 10 0 000 14.14"/></svg> Live</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-size:12px;color:var(--text-3);max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($tx['abonnement_nom']?:'—') ?></td>
                        <td style="white-space:nowrap;font-size:12px;color:var(--text-3)"><?= htmlspecialchars($tx['date_fmt']) ?></td>
                        <td>
                            <button class="btn-detail" onclick="openDetail(<?= $tx['_idx'] ?>)">
                                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                                Détails
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MOBILE CARDS -->
    <div class="mobile-list" id="mobileList">
        <?php foreach($transactions as $tx): ?>
        <div class="m-card tx-row"
             data-idx="<?= $tx['_idx'] ?>"
             data-search="<?= strtolower(htmlspecialchars(($tx['user_fullname']?:'').($tx['user_email']?:'').($tx['reference']?:'').($tx['abonnement_nom']?:''))) ?>"
             data-statut="<?= htmlspecialchars($tx['statut']) ?>"
             data-type="<?= htmlspecialchars(strtolower($tx['type_label']??'')) ?>"
             data-mode="<?= htmlspecialchars($tx['mode_paiement']??'') ?>"
             data-montant="<?= (float)($tx['montant_affiche']??0) ?>">
            <div class="m-card-top">
                <div class="mini-av">
                    <?php if(!empty($tx['user_avatar'])): ?><img src="<?= htmlspecialchars($tx['user_avatar']) ?>" alt="<?= $tx['initials'] ?>"><?php else: ?><?= $tx['initials'] ?><?php endif; ?>
                </div>
                <div class="m-card-user">
                    <div class="m-card-name"><?= htmlspecialchars($tx['user_fullname']?:'Anonyme') ?></div>
                    <div class="m-card-email"><?= htmlspecialchars($tx['user_email']??'') ?></div>
                </div>
                <span class="type-badge <?= strtolower($tx['type_label']??'') ?>"><?= htmlspecialchars($tx['type_label']??'—') ?></span>
            </div>
            <div class="m-card-mid">
                <div class="m-card-amount"><?= number_format((float)$tx['montant_affiche'],0,',',' ') ?> <span style="font-size:.75rem;font-weight:600;color:var(--text-3)"><?= htmlspecialchars($tx['devise_affichee']) ?></span><div class="tx-sub"><?= htmlspecialchars($tx['moyen_affiche'] . ($tx['payeur_masque'] !== '' ? ' · ' . $tx['payeur_masque'] : '')) ?></div></div>
                <span class="statut-pill <?= htmlspecialchars($tx['statut']) ?>"><?= htmlspecialchars($tx['etape_libelle']) ?></span>
                <?php if ($tx['mode_paiement'] === 'sandbox'): ?><span class="mode-badge sandbox"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0;vertical-align:middle"><path d="M9 3h6M10 3v6.5L4.5 18a2 2 0 001.7 3h11.6a2 2 0 001.7-3L14 9.5V3"/></svg> Sandbox</span>
                <?php elseif ($tx['mode_paiement'] === 'live'): ?><span class="mode-badge live"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0;vertical-align:middle"><circle cx="12" cy="12" r="2"/><path d="M16.24 7.76a6 6 0 010 8.49M7.76 16.24a6 6 0 010-8.49M19.07 4.93a10 10 0 010 14.14M4.93 4.93a10 10 0 000 14.14"/></svg> Live</span>
                <?php endif; ?>
            </div>
            <div class="m-card-foot">
                <span class="m-card-date"><?= htmlspecialchars($tx['date_fmt']) ?></span>
                <button class="m-card-btn" onclick="openDetail(<?= $tx['_idx'] ?>)">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    Voir détails
                </button>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if(empty($transactions)): ?>
        <div class="empty-tx">Aucune transaction trouvée</div>
        <?php endif; ?>
    </div>

</div>
</div>

<!-- DETAIL MODAL -->
<div class="detail-overlay" id="detailOverlay" onclick="handleOverlayClick(event)">
    <div class="detail-modal" id="detailModal">
        <div class="detail-handle"></div>
        <div class="detail-header">
            <div class="detail-title" id="detailTitle">Détails de la transaction</div>
            <button class="detail-close" onclick="closeDetail()">
                <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="detail-body" id="detailBody"></div>
    </div>
</div>

<?php adminFooterScripts(); ?>
<script>
const TX_DATA = <?= $txJson ?>;
let currentTab = 'all';

// ── TABS ─────────────────────────────────────────
function switchTab(tab) {
    currentTab = tab;
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + tab).classList.add('active');
    filterTx();
}

// ── FILTER ───────────────────────────────────────
function fmtMontant(n) {
    return Math.round(n).toLocaleString('fr-FR') + ' XOF';
}

function normalizeStatut(s) {
    s = (s || '').toLowerCase();
    if (s === 'succes' || s === 'success') return 'success';
    if (s === 'en_attente' || s === 'pending') return 'pending';
    if (s === 'echec' || s === 'failed' || s === 'cancelled') return 'failed';
    return s;
}

function filterTx() {
    const s   = document.getElementById('txSearch').value.toLowerCase().trim();
    const st  = document.getElementById('txStatutFilter').value.toLowerCase();
    const md  = currentRevMode; // mode actif depuis le toggle de l'en-tête
    let count=0, cSucces=0, cAttente=0, cEchec=0, cEncaisse=0;

    // Filter table rows (desktop)
    document.querySelectorAll('#txTableBody .tx-row').forEach(row => {
        const ms   = !s  || row.dataset.search.includes(s);
        const norm = normalizeStatut(row.dataset.statut);
        const mst  = !st || norm === st || (st==='failed' && norm==='failed');
        const type = row.dataset.type || '';
        const mty  = currentTab==='all' || type.includes(currentTab);
        const mmd  = !md || (row.dataset.mode || '') === md;
        const show = ms && mst && mty && mmd;

        row.style.display = show ? '' : 'none';
        if (show) {
            count++;
            const montant = parseFloat(row.dataset.montant || '0');
            cEncaisse += montant;
            if (norm==='success') cSucces++;
            else if (norm==='pending') cAttente++;
            else cEchec++;
        }
    });

    // Filter mobile cards (same logic)
    document.querySelectorAll('#mobileList .tx-row').forEach(card => {
        const ms   = !s  || card.dataset.search.includes(s);
        const norm = normalizeStatut(card.dataset.statut);
        const mst  = !st || norm === st || (st==='failed' && norm==='failed');
        const type = card.dataset.type || '';
        const mty  = currentTab==='all' || type.includes(currentTab);
        const mmd  = !md || (card.dataset.mode || '') === md;
        card.style.display = (ms && mst && mty && mmd) ? '' : 'none';
    });

    document.getElementById('txCount').textContent     = count+' transaction'+(count>1?'s':'');
    document.getElementById('statTotal').textContent    = count;
    document.getElementById('statSucces').textContent   = cSucces;
    document.getElementById('statAttente').textContent  = cAttente;
    document.getElementById('statEchec').textContent    = cEchec;
    document.getElementById('statEncaisse').textContent = fmtMontant(cEncaisse);
}

document.getElementById('txSearch').addEventListener('input', filterTx);
document.getElementById('txStatutFilter').addEventListener('change', filterTx);

// ── Interrupteur Sandbox / Live de l'en-tête (état partagé avec le Tableau de bord) ──
const REV_MODE_STORAGE_KEY = 'ph_admin_rev_mode';
let currentRevMode = ''; // '' = tous, 'sandbox' ou 'live'
function applyRevMode(mode, save) {
    // '' signifie "tous les modes" (aucun bouton actif)
    currentRevMode = (mode === 'sandbox' || mode === 'live') ? mode : '';
    const switchEl = document.getElementById('revModeSwitch');
    if (switchEl) switchEl.querySelectorAll('.topbar-mode-btn').forEach(b => b.classList.toggle('active', b.dataset.mode === mode));
    filterTx(); // re-filtrer les transactions selon le mode actif
    if (save !== false) { try { localStorage.setItem(REV_MODE_STORAGE_KEY, mode); } catch(e){} }
}
function setRevMode(mode) { applyRevMode(mode, true); }
(function initRevMode(){
    let saved = 'live';
    try { saved = localStorage.getItem(REV_MODE_STORAGE_KEY) || 'live'; } catch(e){}
    applyRevMode(saved, false);
})();

// Initialiser les stats dès le chargement (prend en compte l'onglet et les filtres dès le départ)
document.addEventListener('DOMContentLoaded', filterTx);

// ── DETAIL MODAL ─────────────────────────────────
function openDetail(idx) {
    const tx = TX_DATA[idx];
    if (!tx) return;

    const statusColors = {
        success:  {bg:'var(--success-soft)',color:'var(--success)',label:'Réussi'},
        pending:  {bg:'var(--warning-soft)',color:'var(--warning)',label:'En attente'},
        failed:   {bg:'var(--danger-soft)', color:'var(--danger)', label:'Échoué'},
        cancelled:{bg:'var(--danger-soft)', color:'var(--danger)', label:'Annulé'},
    };
    const sc = statusColors[tx.statut] || {bg:'var(--bg)',color:'var(--text-3)',label:tx.statut};

    const typeColors = {portfolio:'var(--accent)',cv:'#0891b2',abonnement:'#059669'};
    const tc = typeColors[tx.type_label?.toLowerCase()] || 'var(--accent)';

    const avatarHtml = tx.user_avatar
        ? `<img src="${escHtml(tx.user_avatar)}" alt="${escHtml(tx.initials)}" style="width:100%;height:100%;object-fit:cover">`
        : `<span>${escHtml(tx.initials)}</span>`;

    document.getElementById('detailTitle').textContent = 'Transaction #'+tx.id+' — '+tx.type_label;

    document.getElementById('detailBody').innerHTML = `
        <!-- User hero -->
        <div class="detail-user-hero">
            <div class="detail-hero-av">${avatarHtml}</div>
            <div>
                <div class="detail-hero-name">${escHtml(tx.user_fullname||'Anonyme')}</div>
                <div class="detail-hero-email">${escHtml(tx.user_email||'—')}</div>
            </div>
        </div>

        <!-- Amount hero -->
        <div class="detail-amount-hero">
            <div>
                <div class="detail-amount-val">${Number(tx.montant_affiche).toLocaleString('fr-FR')}</div>
                <div class="detail-amount-devise">${escHtml(tx.devise_affichee||'XOF')} · ${tx.verifie ? 'payé par le client, vérifié auprès de Moneroo' : 'prix enregistré, paiement non vérifié auprès de Moneroo'}</div>
            </div>
            <div style="text-align:right">
                <span style="display:inline-flex;align-items:center;gap:5px;padding:6px 14px;border-radius:50px;background:${sc.bg};color:${sc.color};font-weight:600;font-size:13px">
                    <span style="width:7px;height:7px;border-radius:50%;background:${sc.color};display:inline-block"></span>
                    ${escHtml(tx.etape || sc.label)}
                </span>
                <div style="margin-top:8px">
                    <span style="padding:4px 12px;border-radius:50px;background:rgba(23,61,255,.1);color:${tc};font-size:12px;font-weight:600">${escHtml(tx.type_label)}</span>
                    ${tx.mode_paiement === 'sandbox' ? `<span class="mode-badge sandbox" style="margin-left:6px"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0;vertical-align:middle"><path d="M9 3h6M10 3v6.5L4.5 18a2 2 0 001.7 3h11.6a2 2 0 001.7-3L14 9.5V3"/></svg> Sandbox</span>` : ''}
                    ${tx.mode_paiement === 'live' ? `<span class="mode-badge live" style="margin-left:6px"><svg viewBox="0 0 24 24" style="width:11px;height:11px;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0;vertical-align:middle"><circle cx="12" cy="12" r="2"/><path d="M16.24 7.76a6 6 0 010 8.49M7.76 16.24a6 6 0 010-8.49M19.07 4.93a10 10 0 010 14.14M4.93 4.93a10 10 0 000 14.14"/></svg> Live</span>` : ''}
                </div>
            </div>
        </div>

        <!-- Detail grid -->
        <div class="detail-grid">
            <div class="detail-item">
                <div class="detail-lbl">Date</div>
                <div class="detail-val">${escHtml(tx.date_fmt||'—')}</div>
            </div>
            <div class="detail-item">
                <div class="detail-lbl">Type</div>
                <div class="detail-val">${escHtml(tx.type_label||'—')}</div>
            </div>
            ${tx.reference ? `
            <div class="detail-item full">
                <div class="detail-lbl">Référence</div>
                <div class="detail-val mono">${escHtml(tx.reference)}</div>
            </div>` : ''}
            ${tx.abonnement_nom ? `
            <div class="detail-item full">
                <div class="detail-lbl">${tx.type_label==='Abonnement' ? 'Plan' : 'Portfolio'}</div>
                <div class="detail-val">${escHtml(tx.abonnement_nom)}</div>
            </div>` : ''}
            ${dItem('Moyen de paiement réel', tx.moyen + (tx.moyen_type && tx.moyen.indexOf(tx.moyen_type) < 0 ? ' (' + tx.moyen_type + ')' : '') + (tx.moyen_code ? ' · ' + tx.moyen_code : ''), true)}
            ${dItem('Numéro ou carte (masqué)', tx.payeur)}
            ${dItem('Passerelle', tx.passerelle)}
            ${dItem('Montant payé (frais compris)', tx.verifie ? dMontant(tx.montant_affiche, tx.devise_affichee) : '')}
            ${dItem('Frais', tx.frais !== null && tx.frais !== undefined ? dMontant(tx.frais, tx.devise_affichee) : (tx.verifie ? 'Non communiqués par Moneroo' : ''))}
            ${dItem('Montant reçu (Moneroo)', tx.montant_recu !== null && tx.montant_recu !== undefined ? dMontant(tx.montant_recu, tx.devise_recue || tx.devise) : '')}
            ${dItem('Prix enregistré', dMontant(tx.prix, tx.devise))}
            ${dItem('Payé le', tx.paye_le)}
            ${dItem('Vérifié auprès de Moneroo le', tx.verifie_le)}
            ${dItem('Référence de la passerelle', tx.passerelle_ref, true, true)}
            ${dItem('Motif du refus ou de l\'échec', tx.statut === 'failed' ? tx.motif_echec : '', true)}
            ${tx.payment_gateway_id ? `
            <div class="detail-item full">
                <div class="detail-lbl">Référence Moneroo</div>
                <div class="detail-val mono">${escHtml(tx.payment_gateway_id)}</div>
            </div>` : ''}
            <div class="detail-item">
                <div class="detail-lbl">Table source</div>
                <div class="detail-val muted">${escHtml(tx._table||'—')}</div>
            </div>
            <div class="detail-item">
                <div class="detail-lbl">ID transaction</div>
                <div class="detail-val muted">#${escHtml(String(tx.id))}</div>
            </div>
            ${tx.ip_payeur ? `
            <div class="detail-item full">
                <div class="detail-lbl">IP payeur</div>
                <div class="detail-val mono">${escHtml(tx.ip_payeur)}</div>
            </div>` : ''}
        </div>
    `;

    document.getElementById('detailOverlay').classList.add('open');
    document.body.style.overflow = 'hidden';

}



// D-059 : cases de la fenêtre « Détails » (vides = non affichées).
function dItem(label, val, full, mono) {
    if (val === null || val === undefined || val === '') return '';
    return `<div class="detail-item${full ? ' full' : ''}"><div class="detail-lbl">${escHtml(label)}</div><div class="detail-val${mono ? ' mono' : ''}">${escHtml(String(val))}</div></div>`;
}
function dMontant(n, dev) { return (n === null || n === undefined || n === '') ? '' : Number(n).toLocaleString('fr-FR') + ' ' + (dev || ''); }

/* ── D-059 : paiements en direct — un paiement initié, en cours, réussi ou échoué apparaît sans recharger la page ── */
(function () {
    var dernier = null, enCours = false;
    function recharger() {
        if (enCours) return;
        enCours = true;
        fetch(location.pathname + location.search, { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-PH-Live': '1', 'Accept': 'text/html' } })
            .then(function (r) { if (!r.ok) throw 0; return r.text(); })
            .then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                ['#txTableBody', '#mobileList', '#cnt-all', '#cnt-portfolio', '#cnt-cv', '#cnt-abonnement'].forEach(function (sel) {
                    var o = document.querySelector(sel), n = doc.querySelector(sel);
                    if (o && n && o.innerHTML !== n.innerHTML) o.innerHTML = n.innerHTML;
                });
                var m = html.match(/const TX_DATA = (\[[\s\S]*?\]);\s*\n/);
                if (m) { try { var arr = JSON.parse(m[1]); TX_DATA.splice.apply(TX_DATA, [0, TX_DATA.length].concat(arr)); } catch (e) {} }
                if (typeof filterTx === 'function') filterTx();
            })
            .catch(function () {})
            .then(function () { enCours = false; });
    }
    function verifier() {
        if (document.hidden) return;
        fetch('<?= BASE_PATH ?>/api/admin/paiements/version', { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                if (!d || !d.success) return;
                if (dernier !== null && d.v !== dernier) recharger();
                dernier = d.v;
            })
            .catch(function () {});
    }
    verifier();
    setInterval(verifier, 5000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) verifier(); });
})();

function closeDetail() {
    document.getElementById('detailOverlay').classList.remove('open');
    document.body.style.overflow = '';
}

function handleOverlayClick(e) {
    if (e.target === document.getElementById('detailOverlay')) closeDetail();
}

document.addEventListener('keydown', e => { if(e.key==='Escape') closeDetail(); });

function escHtml(s) {
    if (!s && s!==0) return '';
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>