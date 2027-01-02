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
                   u.phone as user_phone,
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
                   u.phone as user_phone,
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
        $services = \Illuminate\Support\Facades\Schema::hasColumn('paiement_cv', 'service') ? \Illuminate\Support\Facades\DB::table('paiement_cv')->whereIn('id', array_column($rows, 'id'))->whereNotNull('service')->pluck('service', 'id') : [];
        foreach ($rows as $r) {
            if ($s = $services[$r['id']] ?? null) { $r['type_label'] = 'Service'; $r['item_nom'] = \App\Services\Billing\Tarifs::nom((string) $s); }
            $r['_table']='paiement_cv'; $allTransactions[]=$r;
        }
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
                   u.phone as user_phone,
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

        $tx['initials'] = mb_strtoupper(mb_substr($tx['user_fullname']?:$tx['user_email']?:'?',0,1));
        $tx['date_fmt'] = \App\Support\Heure::date('d/m/Y H:i', \App\Support\Paiement\PaiementAffichage::instant($tx, ($tx['statut'] === 'success' ? ($tx['paye_le'] ?? null) : null) ?: ($tx['date_paiement'] ?: $tx['created_at'])));
        $tx['_idx'] = $i;
        // D-059 : montant réellement payé, frais, moyen réel et numéro masqué quand Moneroo a été interrogé.
        $tx = \App\Support\Paiement\PaiementAffichage::completer($tx);
    }
    unset($tx);

    $totalTx    = count($transactions);
    $nbSucces   = count(array_filter($transactions, fn($t) => $t['statut']==='success'));
    $nbAttente  = count(array_filter($transactions, fn($t) => $t['statut']==='pending'));
    $nbEchec    = count(array_filter($transactions, fn($t) => $t['statut']==='failed'));

    // D-060 : encaissé = montants réellement payés (vérifiés chez Moneroo, frais compris) des paiements réussis affichés.
    $totalEncaisse = array_sum(array_map(fn ($t) => $t['statut'] === 'success' ? (float) $t['fcfa_paye'] : 0.0, $transactions));

} catch(Exception $e){ $transactions=[]; }

// Encode transactions JSON for JS
// Complète les numéros manquants auprès de Moneroo, après l'envoi de la page (au plus une fois par heure).
if (\Illuminate\Support\Facades\Cache::add('ph:numeros-payeurs', 1, 3600)) {
    app()->terminating(function () {
        try { \Illuminate\Support\Facades\Artisan::call('ph:paiements-rattrapage', ['--numeros' => true, '--apply' => true, '--limite' => 100]); }
        catch (\Throwable $e) { report($e); }
    });
}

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
] + \App\Support\Paiement\PaiementAffichage::json($t) + ['volet' => \App\Support\Paiement\PaiementAffichage::volet($t, true) + (($t['statut'] ?? '') !== 'success' ? [] : ['facture' => ['lien' => \App\Services\Payment\Recu::lien((string) ($t['_table'] ?? ''), (int) $t['id'])]])], $transactions), JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP);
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
.tabs-wrap{display:flex;align-items:center;gap:.3125rem;background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:.3125rem;margin-bottom:1.25rem;overflow-x:auto;-webkit-overflow-scrolling:touch;scrollbar-width:none}
.tabs-wrap::-webkit-scrollbar{display:none}
.tab-btn{display:flex;align-items:center;gap:.4375rem;padding:.5625rem 1rem;border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;font-weight:600;color:var(--text-3);transition:all .2s;cursor:pointer;white-space:nowrap;background:transparent;flex-shrink:0;border:none}
.tab-btn svg{width:.875rem;height:.875rem;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}
.tab-btn:hover{color:var(--text-2);background:var(--bg)}
.tab-btn.active{background:var(--grad);color:#fff;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.tab-count{display:inline-flex;background:rgba(255,255,255,.25);color:inherit;font-size:.875rem;font-weight:600;padding:1px .375rem;border-radius:3.125rem;margin-left:1px}
.tab-btn:not(.active) .tab-count{background:rgba(23,61,255,.1);color:var(--accent-texte, var(--accent))}

/* ── STATS ────────────────────────────────────── */
.stats-row{display:grid;grid-template-columns:repeat(3,1fr);gap:.875rem;margin-bottom:1.25rem}

/* ── TOOLBAR ──────────────────────────────────── */
.toolbar{display:flex;gap:.625rem;margin-bottom:1rem;flex-wrap:wrap;align-items:center}
html body .toolbar:not(.ph-fixe)>#txTypeFilter{display:none!important}
@media(max-width:640px){html body .content .toolbar:not(.ph-fixe)>#txStatutFilter{grid-column:1/-1}}
.search-wrap{position:relative;flex:1;min-width:11.25rem}
.search-wrap svg{position:absolute;left:.6875rem;top:50%;transform:translateY(-50%);width:.9375rem;height:.9375rem;stroke:var(--text-3);fill:none;stroke-width:2;pointer-events:none}
.search-inp{width:100%;padding:.5625rem .75rem .5625rem 2.125rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;color:var(--text);background:var(--surface);outline:none;transition:border-color .18s}
.search-inp:focus{border-color:var(--accent)}
.fsel{padding:.5625rem .75rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;color:var(--text);background:var(--surface);cursor:pointer;outline:none;flex-shrink:0}
.tx-count{font-size:.875rem;color:var(--text-3);font-weight:600;margin-left:auto;white-space:nowrap}

/* ── TABLE (desktop) ──────────────────────────── */
.table-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden}
.table-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch}
table.tx-table{width:100%;border-collapse:collapse;min-width:42.5rem}
.tx-table th{padding:.625rem .875rem;text-align:left;font-size:.875rem;font-weight:600;color:var(--text-3);text-transform:none;letter-spacing:0;background:var(--bg);border-bottom:1px solid var(--border);white-space:nowrap}
.tx-table td{padding:.6875rem .875rem;border-bottom:1px solid var(--border);font-size:.875rem;color:var(--text);vertical-align:middle}
.tx-table tr:last-child td{border-bottom:none}
.tx-table tr:hover td{background:rgba(23,61,255,.02)}
.user-cell{display:flex;align-items:center;gap:.5625rem}
.mini-av{width:32px;height:32px;border-radius:50%;background:#1230d6;display:flex;align-items:center;justify-content:center;font-family:var(--font-body);font-weight:600;font-size:.875rem;color:#fff;flex-shrink:0;overflow:hidden}
.mini-av img{width:100%;height:100%;object-fit:cover}
.uname{font-weight:600;font-size:.875rem;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:8.125rem}
.uemail{font-size:.875rem;color:var(--text-3);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:8.125rem}
.amount{font-family:var(--font-display);font-size:.9375rem;font-weight:400;color:var(--text);white-space:nowrap}
.statut-pill{display:inline-flex;align-items:center;gap:.25rem;font-size:.875rem;font-weight:600;padding:.1875rem .625rem;border-radius:.5rem}
.statut-pill.success{background:var(--success-soft);color:var(--success)}
.statut-pill.pending{background:var(--warning-soft);color:var(--warning)}
.statut-pill.failed,.statut-pill.cancelled{background:var(--danger-soft);color:var(--danger)}
.type-badge{font-size:.875rem;font-weight:600;padding:.125rem .5625rem;border-radius:.5rem;background:var(--accent-soft);color:var(--accent-texte, var(--accent));white-space:nowrap}
.type-badge.cv{background:rgba(76,201,240,.12);color:#0891b2}
.type-badge.portfolio{background:rgba(23,61,255,.1);color:var(--accent-texte, var(--accent))}
.type-badge.abonnement{background:rgba(6,214,160,.12);color:#059669}
.type-badge.service{background:rgba(180,83,9,.12);color:#b45309}
.empty-tx{text-align:center;padding:2.5rem;color:var(--text-3);font-size:.875rem}

/* ── DETAIL BUTTON ────────────────────────────── */
.btn-detail{display:inline-flex;align-items:center;justify-content:center;gap:.3125rem;padding:.3125rem .75rem;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:var(--bg);color:var(--text-2);font-family:var(--font-body);font-size:.875rem;font-weight:600;cursor:pointer;transition:all .18s;white-space:nowrap}
.btn-detail:hover{border-color:var(--accent);color:var(--accent-texte, var(--accent));background:var(--accent-soft)}
.btn-detail svg{width:.8125rem;height:.8125rem;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}

/* ── MOBILE CARDS ─────────────────────────────── */
.mobile-list{display:none;flex-direction:column;gap:.625rem}
/* D-059 : détail du paiement réel */
.tx-sub{font-size:.875rem;color:var(--text-3);font-weight:500;margin-top:.125rem}
.tx-moyen{font-size:.875rem;color:var(--text-2);max-width:11.875rem}
.tx-nonverif{color:var(--text-3);font-style:italic}
.m-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:.875rem;transition:transform .15s}
.m-card:active{transform:scale(.99)}
.m-card-top{display:flex;align-items:center;gap:.625rem;margin-bottom:.625rem}
.m-card-user{flex:1;min-width:0}
.m-card-name{font-weight:600;font-size:.875rem;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.m-card-email{font-size:.875rem;color:var(--text-3);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:1px}
.m-card-mid{display:flex;align-items:center;justify-content:space-between;margin-bottom:.625rem}
.m-card-amount{font-family:var(--font-display);font-size:1.4rem;font-weight:400;color:var(--text)}
.m-card-badges{display:flex;gap:.375rem;flex-wrap:wrap}
.m-card-foot{display:flex;align-items:center;justify-content:space-between;padding-top:.625rem;border-top:1px solid var(--border)}
.m-card-date{font-size:.875rem;color:var(--text-3);font-weight:600}
.m-card-btn{display:inline-flex;align-items:center;gap:.3125rem;padding:.375rem .875rem;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:var(--bg);color:var(--text-2);font-family:var(--font-body);font-size:.875rem;font-weight:600;cursor:pointer;transition:all .18s}
.m-card-btn:hover,.m-card-btn:active{border-color:var(--accent);color:var(--accent-texte, var(--accent));background:var(--accent-soft)}
.m-card-btn svg{width:.8125rem;height:.8125rem;stroke:currentColor;fill:none;stroke-width:2}

/* ── DETAIL MODAL ─────────────────────────────── */
.detail-overlay{display:none;position:fixed;inset:0;background:rgba(10,14,36,.65);backdrop-filter:blur(6px);z-index:9000;align-items:flex-end;justify-content:center;padding:0}
.detail-overlay.open{display:flex;animation:fadeInM .2s ease}
@keyframes fadeInM{from{opacity:0}to{opacity:1}}
.detail-modal{background:var(--surface);width:100%;max-width:35rem;border-radius:1.375rem 1.375rem 0 0;max-height:92vh;overflow-y:auto;box-shadow:0 -8px 60px rgba(0,0,0,.25);animation:slideUp .3s cubic-bezier(.4,0,.2,1)}
@keyframes slideUp{from{transform:translateY(100%)}to{transform:translateY(0)}}
.detail-handle{width:2.5rem;height:.25rem;background:var(--border);border-radius:.25rem;margin:.75rem auto 0}
.detail-header{padding:1rem 1.25rem .875rem;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
.detail-title{font-family:var(--font-display);font-size:1.0625rem;font-weight:400;color:var(--text)}
.detail-close{width:2.125rem;height:2.125rem;border-radius:var(--radius-sm);background:var(--bg);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;cursor:pointer;color:var(--text-2);transition:all .18s;flex-shrink:0}
.detail-close:hover{background:var(--danger-soft);color:var(--danger)}
.detail-close svg{width:1rem;height:1rem;stroke:currentColor;fill:none;stroke-width:2.5}
.detail-body{padding:1.25rem}

/* User hero in modal */
.detail-user-hero{display:flex;align-items:center;gap:.875rem;padding:1rem;background:var(--bg);border-radius:var(--radius);margin-bottom:1rem}
.detail-hero-av{width:3.25rem;height:3.25rem;border-radius:50%;background:#1230d6;display:flex;align-items:center;justify-content:center;font-family:var(--font-body);font-weight:600;font-size:1rem;color:#fff;flex-shrink:0;overflow:hidden;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.detail-hero-av img{width:100%;height:100%;object-fit:cover}
.detail-hero-name{font-family:var(--font-display);font-weight:400;font-size:1rem;color:var(--text)}
.detail-hero-email{font-size:.875rem;color:var(--text-3);margin-top:.125rem}

/* Amount hero */
.detail-amount-hero{display:flex;align-items:center;justify-content:space-between;padding:1rem 1.25rem;background:rgba(23,61,255,.07);border:1px solid rgba(23,61,255,.15);border-radius:var(--radius);margin-bottom:1rem}
.detail-amount-val{font-family:var(--font-display);font-size:2rem;font-weight:400;color:var(--text);line-height:1}
.detail-amount-devise{font-size:.875rem;color:var(--text-3);font-weight:600;margin-top:.25rem}

/* Detail rows */
.detail-grid{display:grid;grid-template-columns:1fr 1fr;gap:.625rem;margin-bottom:1rem}
.detail-item{background:var(--bg);border-radius:var(--radius-sm);padding:.75rem .875rem}
.detail-item.full{grid-column:1/-1}
.detail-lbl{font-size:.875rem;font-weight:600;color:var(--text-3);text-transform:none;letter-spacing:0;margin-bottom:.3125rem}
.detail-val{font-size:.875rem;font-weight:600;color:var(--text);word-break:break-all}
.detail-val.mono{font-family:inherit;font-variant-numeric:tabular-nums;font-size:.875rem;color:var(--text-2);word-break:break-all}
.detail-val.muted{color:var(--text-3);font-weight:600}

/* On desktop, modal is centered, not bottom sheet */
@media(min-width:640px){
    .detail-overlay{align-items:center;padding:1rem}
    .detail-modal{border-radius:1.25rem;max-height:88vh}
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

}
@media(max-width:480px){
    .stats-row{grid-template-columns:1fr 1fr}

    .tabs-wrap{gap:.1875rem}
    .tab-btn{padding:.5rem .75rem;font-size:.875rem}
    .detail-grid{grid-template-columns:1fr}
}

/* « Réussis » et « Encaissé » en vert (au lieu du bleu des autres cartes). */
html body .ph-kpi:has(#statSucces),html body .ph-kpi:has(#statEncaisse){border-left-color:#059669!important}
/* Téléphone : « Encaissé » prend toute la largeur. */
@media(max-width:700px){html body .main .content .stats-row>div:has(#statEncaisse){grid-column:1/-1!important}}
</style>
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/ph-tx-volet.css?v=<?= (int) @filemtime(public_path('css/ph-tx-volet.css')) ?>">
<script src="<?= BASE_PATH ?>/js/ph-facture.js?v=<?= (int) @filemtime(public_path('js/ph-facture.js')) ?>"></script>
<script src="<?= BASE_PATH ?>/js/ph-tx-volet.js?v=<?= (int) @filemtime(public_path('js/ph-tx-volet.js')) ?>"></script>
</head>
<body>

<?php adminSidebar($activePage,$navItems ?? [],$adminInitials,$adminAvatar,$adminName,$adminEmail,$adminId,$totalNotifs); ?>

<div class="main">
<?php adminTopbar('Historique paiements','Administration &rsaquo; Historique paiements',$totalNotifs,$adminInitials,$adminAvatar,$adminName,true); ?>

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

    <div class="ph-devise-ligne"><div><?php include app_path('Legacy/admin__choix_devise.php'); ?></div></div>

    <!-- STATS -->
    <div class="stats-row">
        <div class="scard ph-kpi<?= $totalTx > 0 ? ' ph-ok' : '' ?>">
            <div class="scard-content"><div class="scard-val ph-v" id="statTotal"><?= number_format((float) $totalTx, 0, ",", "\u{00A0}") ?></div><div class="scard-lbl ph-l">Total</div></div>
        </div>
        <div class="scard ph-kpi<?= $nbSucces > 0 ? ' ph-ok' : '' ?>">
            <div class="scard-content"><div class="scard-val ph-v" id="statSucces"><?= number_format((float) $nbSucces, 0, ",", "\u{00A0}") ?></div><div class="scard-lbl ph-l">Réussis</div></div>
        </div>
        <div class="scard ph-kpi<?= $totalEncaisse > 0 ? ' ph-ok' : '' ?>">
            <div class="scard-content"><div class="scard-val ph-v" id="statEncaisse"><?= htmlspecialchars(\App\Support\Paiement\Devises::total($totalEncaisse)) ?></div><div class="scard-lbl ph-l">Encaissé</div></div>
        </div>
    </div>

    <!-- TOOLBAR -->
    <div class="toolbar ph-tous">
        <div class="search-wrap">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" class="search-inp" id="txSearch" placeholder="Nom, email, référence…">
        </div>
        <select class="fsel" id="txStatutFilter">
            <option value="">Tous statuts</option>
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
                        <th>Date</th>
                        <th>Détail</th>
                    </tr>
                </thead>
                <tbody id="txTableBody">
                <?php if(empty($transactions)): ?>
                    <tr><td colspan="7"><div class="empty-tx">Aucune transaction trouvée</div></td></tr>
                <?php else: ?>
                    <?php foreach($transactions as $tx): ?>
                    <tr class="tx-row" tabindex="0" data-tx-idx="<?= $tx['_idx'] ?>"
                        data-idx="<?= $tx['_idx'] ?>"
                        data-search="<?= mb_strtolower(htmlspecialchars(($tx['user_fullname']?:'').($tx['user_email']?:'').($tx['reference']?:'').($tx['abonnement_nom']?:''))) ?>"
                        data-statut="<?= htmlspecialchars($tx['statut']) ?>"
                        data-type="<?= htmlspecialchars(strtolower($tx['type_label']??'')) ?>"
                        data-mode="<?= htmlspecialchars($tx['mode_paiement']??'') ?>"
                        data-montant="<?= (float)($tx['fcfa_paye']??0) ?>">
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
                        <td><span class="amount"><?= htmlspecialchars($tx['montant_lisible']) ?></span><?php if ($tx['montant_reel'] !== ''): ?><div class="tx-sub"><?= in_array($tx['statut'] ?? '', ['success', 'succes'], true) ? 'payé' : 'soit' ?> <?= htmlspecialchars($tx['montant_reel']) ?></div><?php elseif ($tx['frais'] !== null && $tx['frais'] > 0): ?><div class="tx-sub">dont <?= number_format((float)$tx['frais'],0,',',' ') ?> de frais · prix <?= number_format((float)$tx['prix'],0,',',' ') ?></div><?php elseif (! $tx['verifie']): ?><div class="tx-sub">prix enregistré, non vérifié</div><?php endif; ?></td>
                        <td class="tx-moyen"><span class="<?= $tx['verifie'] ? '' : 'tx-nonverif' ?>"><?= htmlspecialchars($tx['moyen_affiche']) ?></span><?php if ($tx['payeur_affiche'] !== '' || $tx['passerelle'] !== ''): ?><div class="tx-sub"><?= htmlspecialchars(trim($tx['payeur_affiche'] . ($tx['payeur_affiche'] !== '' && $tx['passerelle'] !== '' ? ' · ' : '') . $tx['passerelle'])) ?></div><?php endif; ?></td>
                        <td><span class="statut-pill <?= htmlspecialchars($tx['statut']) ?>"><?= htmlspecialchars($tx['etape_libelle']) ?></span></td>
                        <td>
                            <span class="type-badge <?= strtolower($tx['type_label']??'') ?>"><?= htmlspecialchars($tx['type_label']??'—') ?></span><?php if (($tx['type_label'] ?? '') === 'Service'): ?><small style="display:block;margin-top:.25rem;font-size:.875rem;color:var(--text-2)"><?= htmlspecialchars((string) ($tx['item_nom'] ?? '')) ?></small><?php endif; ?>
                        </td>
                        <td style="white-space:nowrap;font-size:.875rem;color:var(--text-3)"><?= htmlspecialchars($tx['date_fmt']) ?></td>
                        <td>
                            <button class="btn-detail" onclick="openDetail(<?= $tx['_idx'] ?>)">
                                Détail
                                <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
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
        <div class="m-card tx-row" tabindex="0" data-tx-idx="<?= $tx['_idx'] ?>"
             data-idx="<?= $tx['_idx'] ?>"
             data-search="<?= mb_strtolower(htmlspecialchars(($tx['user_fullname']?:'').($tx['user_email']?:'').($tx['reference']?:'').($tx['abonnement_nom']?:''))) ?>"
             data-statut="<?= htmlspecialchars($tx['statut']) ?>"
             data-type="<?= htmlspecialchars(strtolower($tx['type_label']??'')) ?>"
             data-mode="<?= htmlspecialchars($tx['mode_paiement']??'') ?>"
             data-montant="<?= (float)($tx['fcfa_paye']??0) ?>">
            <div class="m-card-top">
                <div class="mini-av">
                    <?php if(!empty($tx['user_avatar'])): ?><img src="<?= htmlspecialchars($tx['user_avatar']) ?>" alt="<?= $tx['initials'] ?>"><?php else: ?><?= $tx['initials'] ?><?php endif; ?>
                </div>
                <div class="m-card-user">
                    <div class="m-card-name"><?= htmlspecialchars($tx['user_fullname']?:'Anonyme') ?></div>
                    <div class="m-card-email"><?= htmlspecialchars($tx['user_email']??'') ?></div>
                </div>
            </div>
            <div class="pc-head">
                    <div class="pc-service"><?= htmlspecialchars(($tx['item_nom'] ?? '') ?: ($tx['type_label'] ?? '—')) ?><small><?= htmlspecialchars($tx['type_label'] ?? '') ?></small></div>
                    <span class="statut-pill <?= htmlspecialchars($tx['statut']) ?>"><?= htmlspecialchars($tx['etape_libelle']) ?></span>
                </div>
                <div class="m-card-amount"><?= htmlspecialchars($tx['montant_lisible']) ?><div class="tx-sub"><?= htmlspecialchars($tx['montant_reel'] !== '' ? (in_array($tx['statut'] ?? '', ['success', 'succes'], true) ? 'payé ' : 'soit ') . $tx['montant_reel'] . ' · ' : '') ?><?= htmlspecialchars($tx['moyen_affiche'] . ($tx['payeur_affiche'] !== '' ? ' · ' . $tx['payeur_affiche'] : '')) ?></div></div>
                <?php if ($tx['payeur_affiche'] !== '' || ! empty($tx['user_phone'])): ?><div class="tx-sub"><?= htmlspecialchars($tx['payeur_affiche'] !== '' ? $tx['payeur_affiche'] : $tx['user_phone']) ?></div><?php endif; ?>
                <div class="m-card-foot">
                <span class="m-card-date"><?= htmlspecialchars($tx['date_fmt']) ?></span>
                <button class="m-card-btn" onclick="openDetail(<?= $tx['_idx'] ?>)">
                    Détail
                    <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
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

<?php adminFooterScripts(); ?>
<?= \App\Support\Paiement\Devises::script() ?>
<script>
const TX_DATA = <?= $txJson ?>;
let currentTab = 'all';

// ── TABS ─────────────────────────────────────────
function switchTab(tab) {
    currentTab = tab;
    document.getElementById('txTypeFilter').value = tab;
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + tab).classList.add('active');
    filterTx();
}

// ── FILTER ───────────────────────────────────────
function fmtMontant(n) {
    return phArgent(n);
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
            // D-060 : seul un paiement réussi est encaissé (montant réellement payé chez Moneroo, frais compris).
            if (normalizeStatut(row.dataset.statut) === 'success') cEncaisse += parseFloat(row.dataset.montant || '0');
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
    let saved = phModeGarde();   // dernier choix fait sur cet appareil
    applyRevMode(saved, false);
})();

// Initialiser les stats dès le chargement (prend en compte l'onglet et les filtres dès le départ)
document.addEventListener('DOMContentLoaded', filterTx);

// ── DETAIL MODAL ─────────────────────────────────
// D-060 : détail d'une transaction dans le volet latéral commun (même présentation que le détail d'une offre d'emploi).
function openDetail(idx) { const tx = TX_DATA[idx]; if (tx && window.PHTxVolet) PHTxVolet.ouvrir(tx.volet); }
if (window.PHTxVolet) PHTxVolet.brancher(function (idx) { const tx = TX_DATA[idx]; return tx ? tx.volet : null; });

/* ── D-059 : paiements en direct — un paiement initié, en cours, réussi ou échoué apparaît sans recharger la page ── */
(function () {
    var dernier = null, enCours = false;
    document.addEventListener('ph:devise', function () { enCours = false; recharger(); });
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

function closeDetail() { if (window.PHTxVolet) PHTxVolet.fermer(); }

function escHtml(s) {
    if (!s && s!==0) return '';
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>