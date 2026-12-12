<?php

$pageTitle  = 'Retrait';
$activePage = 'retrait';
require_once app_path('Legacy/admin_layout.php');

// ── Vérification accès ──────────────────────────────────────
requireAdminPerm('retrait');

$modeStats = [
    'sandbox' => ['revenue' => 0.0, 'retire' => 0.0, 'attente' => 0.0, 'nbAttente' => 0],
    'live'    => ['revenue' => 0.0, 'retire' => 0.0, 'attente' => 0.0, 'nbAttente' => 0],
];
$retraits = [];

try {
    $pdo = getDB();
    ensureRetraitsTable($pdo);
    ensurePaiementModeColumn($pdo, 'paiement');
    ensurePaiementModeColumn($pdo, 'paiement_cv');

    // ── Chiffre d'affaires total (transactions réussies), par mode ─────
    $revSources = [
        ['table' => 'paiement',    'statut' => 'success'],
        ['table' => 'paiement_cv', 'statut' => 'success'],
        ['table' => 'paiements',   'statut' => 'succes'],
    ];
    foreach (['sandbox','live'] as $m) {
        foreach ($revSources as $src) {
            try {
                $stmtR = $pdo->prepare("SELECT COALESCE(SUM(montant),0) FROM `{$src['table']}` WHERE statut = ? AND LOWER(COALESCE(mode,'')) = ?");
                $stmtR->execute([$src['statut'], $m]);
                $modeStats[$m]['revenue'] += (float)$stmtR->fetchColumn();
            } catch (Exception $e) {}
        }
    }

    // ── Retraits effectués (réussis) et en attente, par mode ───────────
    foreach (['sandbox','live'] as $m) {
        try {
            $stmtRet = $pdo->prepare("SELECT COALESCE(SUM(montant),0) FROM retraits WHERE mode = ? AND statut = 'success'");
            $stmtRet->execute([$m]);
            $modeStats[$m]['retire'] = (float)$stmtRet->fetchColumn();

            $stmtAtt = $pdo->prepare("SELECT COALESCE(SUM(montant),0), COUNT(*) FROM retraits WHERE mode = ? AND statut IN ('pending','processing')");
            $stmtAtt->execute([$m]);
            $rowAtt = $stmtAtt->fetch(PDO::FETCH_NUM);
            $modeStats[$m]['attente']   = (float)($rowAtt[0] ?? 0);
            $modeStats[$m]['nbAttente'] = (int)($rowAtt[1] ?? 0);
        } catch (Exception $e) {}
    }

    // ── Liste des retraits (historique) ─────────────────────────────
    $retraits = $pdo->query("SELECT * FROM retraits ORDER BY created_at DESC LIMIT 500")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($retraits as $i => &$r) {
        $r['mode']     = strtolower(trim($r['mode'] ?? ''));
        $r['date_fmt'] = date('d/m/Y H:i', strtotime($r['created_at']));
        $r['_idx']     = $i;
    }
    unset($r);

} catch (Exception $e) { $retraits = []; }

$soldeDisponible = [
    'sandbox' => $modeStats['sandbox']['revenue'] - $modeStats['sandbox']['retire'] - $modeStats['sandbox']['attente'],
    'live'    => $modeStats['live']['revenue']    - $modeStats['live']['retire']    - $modeStats['live']['attente'],
];

$retraitsJson = json_encode(array_map(fn($r) => [
    'idx'                 => $r['_idx'],
    'id'                  => $r['id'],
    'reference'           => $r['reference'] ?? '',
    'montant'             => $r['montant'] ?? 0,
    'devise'              => $r['devise'] ?? 'XOF',
    'mode'                => $r['mode'] ?? '',
    'methode'             => $r['methode'] ?? '',
    'statut'              => $r['statut'] ?? 'pending',
    'destinataire_nom'    => $r['destinataire_nom'] ?? '',
    'destinataire_email'  => $r['destinataire_email'] ?? '',
    'destinataire_msisdn' => $r['destinataire_msisdn'] ?? '',
    'description'         => $r['description'] ?? '',
    'motif_echec'         => $r['motif_echec'] ?? '',
    'admin_nom'           => $r['admin_nom'] ?? '',
    'date_fmt'            => $r['date_fmt'] ?? '',
    'moneroo_payout_id'   => $r['moneroo_payout_id'] ?? '',
], $retraits), JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP);

$nbTotal   = count($retraits);
$nbSucces  = count(array_filter($retraits, fn($r) => $r['statut']==='success'));
$nbAttente = count(array_filter($retraits, fn($r) => in_array($r['statut'], ['pending','processing'], true)));
$nbEchec   = count(array_filter($retraits, fn($r) => $r['statut']==='failed'));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
<title>Retrait — <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<?php adminCSS(); ?>
<style>
/* ── STATS ────────────────────────────────────── */
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px}
.scard{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:18px;display:flex;align-items:center;gap:14px}
.scard-icon{width:48px;height:48px;border-radius:13px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.scard-icon.ic-revenue{background:linear-gradient(135deg,#0891b2,#0ea5e9);box-shadow:0 6px 16px rgba(8,145,178,.3)}
.scard-icon.ic-retire{background:linear-gradient(135deg,#6D28D9,#7C3AED);box-shadow:0 6px 16px rgba(109,40,217,.3)}
.scard-icon.ic-solde{background:linear-gradient(135deg,#059669,#16a34a);box-shadow:0 6px 16px rgba(5,150,105,.3)}
.scard-icon.ic-pending{background:linear-gradient(135deg,#d97706,#f59e0b);box-shadow:0 6px 16px rgba(217,119,6,.3)}
.scard-icon svg{width:22px;height:22px;stroke:#fff;fill:none;stroke-width:2}
.scard-content{flex:1;min-width:0}
.scard-val{font-family:var(--font-display);font-size:1.35rem;font-weight:400;color:var(--text);line-height:1;white-space:nowrap}
.scard-val.green{color:var(--success)}.scard-val.orange{color:var(--warning)}
.scard-lbl{font-size:10px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.8px;margin-top:5px}
@media(max-width:1200px){.stats-row{grid-template-columns:repeat(2,1fr)}}
@media(max-width:640px){.stats-row{grid-template-columns:1fr 1fr}.scard{padding:14px}.scard-val{font-size:1.05rem}}

/* ── TOOLBAR / NEW WITHDRAWAL BUTTON ─────────────── */
.toolbar{display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap;align-items:center}
.search-wrap{position:relative;flex:1;min-width:180px}
.search-wrap svg{position:absolute;left:11px;top:50%;transform:translateY(-50%);width:15px;height:15px;stroke:var(--text-3);fill:none;stroke-width:2;pointer-events:none}
.search-inp{width:100%;padding:9px 12px 9px 34px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:13px;color:var(--text);background:var(--surface);outline:none;transition:border-color .18s}
.search-inp:focus{border-color:var(--accent)}
.fsel{padding:9px 12px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:13px;color:var(--text);background:var(--surface);cursor:pointer;outline:none;flex-shrink:0}
.btn-new-retrait{display:inline-flex;align-items:center;gap:7px;padding:10px 18px;border-radius:var(--radius-sm);border:none;background:var(--grad);color:#fff;font-family:var(--font-body);font-size:13px;font-weight:700;cursor:pointer;white-space:nowrap;box-shadow:0 4px 14px rgba(67,97,238,.3);transition:transform .15s}
.btn-new-retrait:hover{transform:translateY(-1px)}
.btn-new-retrait svg{width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:2.4}

/* ── TABLE (desktop) ──────────────────────────── */
.table-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden}
.table-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch}
table.tx-table{width:100%;border-collapse:collapse;min-width:760px}
.tx-table th{padding:10px 14px;text-align:left;font-size:10.5px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.8px;background:var(--bg);border-bottom:1px solid var(--border);white-space:nowrap}
.tx-table td{padding:11px 14px;border-bottom:1px solid var(--border);font-size:13px;color:var(--text);vertical-align:middle}
.tx-table tr:last-child td{border-bottom:none}
.tx-table tr:hover td{background:rgba(67,97,238,.02)}
.amount{font-family:var(--font-display);font-size:15px;font-weight:400;color:var(--text);white-space:nowrap}
.statut-pill{display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:700;padding:3px 10px;border-radius:50px}
.statut-pill::before{content:'';width:6px;height:6px;border-radius:50%;background:currentColor}
.statut-pill.success{background:var(--success-soft);color:var(--success)}
.statut-pill.pending,.statut-pill.processing{background:var(--warning-soft);color:var(--warning)}
.statut-pill.failed{background:var(--danger-soft);color:var(--danger)}
.mode-badge{display:inline-flex;align-items:center;font-size:11px;font-weight:700;padding:2px 9px;border-radius:50px;white-space:nowrap;margin-left:6px}
.mode-badge.sandbox{background:rgba(248,150,30,.12);color:#c2670a}
.mode-badge.live{background:rgba(6,214,160,.12);color:#059669}
.dest-cell{display:flex;flex-direction:column;gap:1px}
.dest-name{font-weight:700;font-size:13px;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:150px}
.dest-sub{font-size:11px;color:var(--text-3);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:150px}
.method-badge{font-size:11px;font-weight:700;padding:2px 9px;border-radius:50px;background:var(--accent-soft);color:var(--accent);white-space:nowrap}
.motif-echec-inline{display:block;font-size:11px;color:var(--danger);margin-top:3px;max-width:220px;white-space:normal;line-height:1.3}
.empty-tx{text-align:center;padding:40px;color:var(--text-3);font-size:13px}
.btn-detail{display:inline-flex;align-items:center;justify-content:center;gap:5px;padding:5px 12px;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:var(--bg);color:var(--text-2);font-family:var(--font-body);font-size:12px;font-weight:700;cursor:pointer;transition:all .18s;white-space:nowrap}
.btn-detail:hover{border-color:var(--accent);color:var(--accent);background:var(--accent-soft)}
.btn-detail svg{width:13px;height:13px;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}
.btn-detail.verify:hover{border-color:var(--warning);color:var(--warning);background:var(--warning-soft)}

/* ── MOBILE CARDS ─────────────────────────────── */
.mobile-list{display:none;flex-direction:column;gap:10px}
.m-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:14px}
.m-card-top{display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;gap:8px}
.m-card-mid{display:flex;align-items:center;justify-content:space-between;margin-bottom:8px}
.m-card-amount{font-family:var(--font-display);font-size:1.2rem;color:var(--text)}
.m-card-foot{display:flex;align-items:center;justify-content:space-between;margin-top:8px}
.m-card-date{font-size:11px;color:var(--text-3)}
.m-card-btn{display:inline-flex;align-items:center;gap:5px;padding:6px 12px;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:var(--bg);color:var(--text-2);font-family:var(--font-body);font-size:12px;font-weight:700;cursor:pointer}
.m-card-btn svg{width:13px;height:13px;stroke:currentColor;fill:none;stroke-width:2}
@media(max-width:900px){.table-card{display:none}.mobile-list{display:flex}}

/* ── DETAIL / NEW WITHDRAWAL MODAL (shared bottom-sheet style) ── */
.detail-overlay{display:none;position:fixed;inset:0;z-index:9999;background:rgba(10,14,36,.55);backdrop-filter:blur(4px);align-items:flex-end;justify-content:center}
.detail-overlay.open{display:flex;animation:fadeIn .18s ease}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
.detail-modal{background:var(--surface);width:100%;max-width:560px;border-radius:20px 20px 0 0;max-height:88vh;overflow-y:auto;padding:0 0 22px;animation:slideUp .22s ease}
@media(min-width:640px){.detail-overlay{align-items:center}.detail-modal{border-radius:20px;max-height:85vh;margin:20px}}
@keyframes slideUp{from{transform:translateY(30px);opacity:0}to{transform:translateY(0);opacity:1}}
.detail-handle{width:40px;height:4px;background:var(--border);border-radius:50px;margin:12px auto 4px}
.detail-header{display:flex;align-items:center;justify-content:space-between;padding:10px 22px 14px;border-bottom:1px solid var(--border)}
.detail-title{font-family:var(--font-display);font-size:1.15rem;color:var(--text)}
.detail-close{width:32px;height:32px;border-radius:10px;border:none;background:var(--bg);color:var(--text-3);display:flex;align-items:center;justify-content:center;cursor:pointer}
.detail-close svg{width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2}
.detail-body{padding:20px 22px 0}
.detail-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:16px}
.detail-item{background:var(--bg);border-radius:var(--radius-sm);padding:11px 13px}
.detail-item.full{grid-column:1/-1}
.detail-lbl{font-size:10px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.6px;margin-bottom:4px}
.detail-val{font-size:13px;color:var(--text);font-weight:600;word-break:break-word}
.detail-val.mono{font-family:monospace;font-size:12px}
.detail-val.muted{color:var(--text-3);font-weight:500}

/* Form (new withdrawal) */
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.form-grid .full{grid-column:1/-1}
.form-group{display:flex;flex-direction:column;gap:6px}
.form-label{font-size:12px;font-weight:700;color:var(--text-2)}
.form-inp,.form-select{padding:10px 13px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:13.5px;color:var(--text);background:var(--bg);outline:none;transition:border-color .18s;width:100%}
.form-inp:focus,.form-select:focus{border-color:var(--accent)}
.form-hint{font-size:11.5px;color:var(--text-3);margin-top:2px}
.solde-info{background:var(--accent-soft);border-radius:var(--radius-sm);padding:12px 14px;margin-bottom:16px;font-size:13px;color:var(--text-2);display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap}
.solde-info strong{color:var(--accent);font-family:var(--font-display);font-size:1.05rem;font-weight:400}
.form-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:20px;padding-top:16px;border-top:1px solid var(--border)}
.btn-cancel{padding:10px 18px;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:var(--surface);color:var(--text-2);font-family:var(--font-body);font-size:13px;font-weight:700;cursor:pointer}
.btn-submit{padding:10px 20px;border-radius:var(--radius-sm);border:none;background:var(--grad);color:#fff;font-family:var(--font-body);font-size:13px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:7px}
.btn-submit:disabled{opacity:.6;cursor:not-allowed}
</style>
</head>
<body>

<?php adminSidebar($activePage,$navItems ?? [],$adminInitials,$adminAvatar,$adminName,$adminEmail,$adminId,$totalNotifs); ?>

<div class="main">
<?php adminTopbar('Retrait','Administration &rsaquo; Retrait',$totalNotifs,$adminInitials,$adminAvatar,$adminName,true); ?>

<div class="content">

    <!-- STATS -->
    <div class="stats-row">
        <div class="scard">
            <div class="scard-icon ic-revenue"><svg viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg></div>
            <div class="scard-content"><div class="scard-val" id="statRevenue">0 XOF</div><div class="scard-lbl">Chiffre d'affaires total</div></div>
        </div>
        <div class="scard">
            <div class="scard-icon ic-retire"><svg viewBox="0 0 24 24"><line x1="12" y1="19" x2="12" y2="5"/><polyline points="5 12 12 5 19 12"/></svg></div>
            <div class="scard-content"><div class="scard-val" id="statRetire">0 XOF</div><div class="scard-lbl">Retrait effectué</div></div>
        </div>
        <div class="scard">
            <div class="scard-icon ic-solde"><svg viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg></div>
            <div class="scard-content"><div class="scard-val green" id="statSolde">0 XOF</div><div class="scard-lbl">Solde disponible / retirable</div></div>
        </div>
        <div class="scard">
            <div class="scard-icon ic-pending"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></div>
            <div class="scard-content"><div class="scard-val orange" id="statAttente">0 XOF</div><div class="scard-lbl">En attente (<span id="statAttenteNb">0</span>)</div></div>
        </div>
    </div>

    <!-- TOOLBAR -->
    <div class="toolbar">
        <div class="search-wrap">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" class="search-inp" id="rtSearch" placeholder="Référence, destinataire, méthode…">
        </div>
        <select class="fsel" id="rtStatutFilter">
            <option value="">Tous les statuts</option>
            <option value="success">Réussis</option>
            <option value="pending">En attente</option>
            <option value="failed">Échoués</option>
        </select>
        <span class="tx-count" id="rtCount" style="font-size:12px;color:var(--text-3);font-weight:600;white-space:nowrap"><?= $nbTotal ?> retrait<?= $nbTotal>1?'s':'' ?></span>
        <button class="btn-new-retrait" onclick="openNewRetrait()">
            <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Nouveau retrait
        </button>
    </div>

    <!-- TABLE (desktop) -->
    <div class="table-card">
        <div class="table-scroll">
            <table class="tx-table">
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Montant</th>
                        <th>Méthode</th>
                        <th>Destinataire</th>
                        <th>Statut</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="rtTableBody">
                <?php if(empty($retraits)): ?>
                    <tr><td colspan="7"><div class="empty-tx">Aucun retrait effectué pour le moment</div></td></tr>
                <?php else: foreach($retraits as $r): ?>
                    <tr class="tx-row"
                        data-idx="<?= $r['_idx'] ?>"
                        data-search="<?= strtolower(htmlspecialchars(($r['reference']??'').($r['destinataire_nom']??'').($r['destinataire_msisdn']??'').($r['methode']??''))) ?>"
                        data-statut="<?= htmlspecialchars($r['statut']) ?>"
                        data-mode="<?= htmlspecialchars($r['mode']) ?>"
                        data-montant="<?= (float)($r['montant']??0) ?>">
                        <td class="mono" style="font-size:12px;color:var(--text-3)"><?= htmlspecialchars($r['reference']) ?></td>
                        <td><span class="amount"><?= number_format((float)$r['montant'],0,',',' ') ?> <?= htmlspecialchars($r['devise']?:'XOF') ?></span></td>
                        <td><span class="method-badge"><?= htmlspecialchars($r['methode']) ?></span></td>
                        <td>
                            <div class="dest-cell">
                                <span class="dest-name"><?= htmlspecialchars($r['destinataire_nom']?:'—') ?></span>
                                <span class="dest-sub"><?= htmlspecialchars($r['destinataire_msisdn']?:'') ?></span>
                            </div>
                        </td>
                        <td>
                            <span class="statut-pill <?= htmlspecialchars($r['statut']) ?>"><?= htmlspecialchars(['success'=>'Réussi','pending'=>'En attente','processing'=>'En cours','failed'=>'Échoué'][$r['statut']] ?? $r['statut']) ?></span>
                            <?php if ($r['mode'] === 'sandbox'): ?><span class="mode-badge sandbox">Sandbox</span>
                            <?php elseif ($r['mode'] === 'live'): ?><span class="mode-badge live">Live</span>
                            <?php endif; ?>
                            <?php if ($r['statut'] === 'failed' && !empty($r['motif_echec'])): ?>
                                <span class="motif-echec-inline"><?= htmlspecialchars($r['motif_echec']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td style="white-space:nowrap;font-size:12px;color:var(--text-3)"><?= htmlspecialchars($r['date_fmt']) ?></td>
                        <td style="display:flex;gap:6px;flex-wrap:wrap">
                            <button class="btn-detail" onclick="openDetail(<?= $r['_idx'] ?>)">
                                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                                Détails
                            </button>
                            <?php if (in_array($r['statut'], ['pending','processing'], true)): ?>
                            <button class="btn-detail verify" onclick="verifyRetrait(<?= $r['id'] ?>, this)">
                                <svg viewBox="0 0 24 24"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 11-2.12-9.36L23 10"/></svg>
                                Vérifier
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MOBILE CARDS -->
    <div class="mobile-list" id="rtMobileList">
        <?php foreach($retraits as $r): ?>
        <div class="m-card tx-row"
             data-idx="<?= $r['_idx'] ?>"
             data-search="<?= strtolower(htmlspecialchars(($r['reference']??'').($r['destinataire_nom']??'').($r['destinataire_msisdn']??'').($r['methode']??''))) ?>"
             data-statut="<?= htmlspecialchars($r['statut']) ?>"
             data-mode="<?= htmlspecialchars($r['mode']) ?>"
             data-montant="<?= (float)($r['montant']??0) ?>">
            <div class="m-card-top">
                <span class="method-badge"><?= htmlspecialchars($r['methode']) ?></span>
                <span class="statut-pill <?= htmlspecialchars($r['statut']) ?>"><?= htmlspecialchars(['success'=>'Réussi','pending'=>'En attente','processing'=>'En cours','failed'=>'Échoué'][$r['statut']] ?? $r['statut']) ?></span>
            </div>
            <div class="m-card-mid">
                <div class="m-card-amount"><?= number_format((float)$r['montant'],0,',',' ') ?> <span style="font-size:.75rem;font-weight:600;color:var(--text-3)"><?= htmlspecialchars($r['devise']?:'XOF') ?></span></div>
                <?php if ($r['mode'] === 'sandbox'): ?><span class="mode-badge sandbox">Sandbox</span>
                <?php elseif ($r['mode'] === 'live'): ?><span class="mode-badge live">Live</span>
                <?php endif; ?>
            </div>
            <?php if ($r['statut'] === 'failed' && !empty($r['motif_echec'])): ?>
                <span class="motif-echec-inline" style="margin-bottom:8px;max-width:none"><?= htmlspecialchars($r['motif_echec']) ?></span>
            <?php endif; ?>
            <div class="dest-cell" style="margin-bottom:8px">
                <span class="dest-name"><?= htmlspecialchars($r['destinataire_nom']?:'—') ?></span>
                <span class="dest-sub"><?= htmlspecialchars($r['destinataire_msisdn']?:'') ?></span>
            </div>
            <div class="m-card-foot">
                <span class="m-card-date"><?= htmlspecialchars($r['date_fmt']) ?></span>
                <div style="display:flex;gap:6px">
                    <?php if (in_array($r['statut'], ['pending','processing'], true)): ?>
                    <button class="m-card-btn" onclick="verifyRetrait(<?= $r['id'] ?>, this)">Vérifier</button>
                    <?php endif; ?>
                    <button class="m-card-btn" onclick="openDetail(<?= $r['_idx'] ?>)">Détails</button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if(empty($retraits)): ?>
        <div class="empty-tx">Aucun retrait effectué pour le moment</div>
        <?php endif; ?>
    </div>

</div>
</div>

<!-- NEW WITHDRAWAL MODAL -->
<div class="detail-overlay" id="newRetraitOverlay" onclick="if(event.target===this) closeNewRetrait()">
    <div class="detail-modal">
        <div class="detail-handle"></div>
        <div class="detail-header">
            <div class="detail-title">Nouveau retrait</div>
            <button class="detail-close" onclick="closeNewRetrait()">
                <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="detail-body">
            <div class="solde-info">
                <span>Solde retirable (mode <span id="soldeModeLabel">Live</span>)</span>
                <strong id="soldeModalVal">0 XOF</strong>
            </div>
            <form id="retraitForm" onsubmit="return submitRetrait(event)">
                <div class="form-grid">
                    <div class="form-group full">
                        <label class="form-label">Mode du retrait</label>
                        <select class="form-select" id="rtMode" onchange="onRtModeChange()">
                            <option value="sandbox">Sandbox (test)</option>
                            <option value="live">Live (réel)</option>
                        </select>
                        <div class="form-hint">Détermine la clé API Moneroo utilisée et le solde décompté. Doit correspondre au mode réellement voulu pour ce retrait.</div>
                    </div>
                    <div class="form-group full">
                        <label class="form-label">Montant à retirer</label>
                        <input type="number" min="1" step="1" class="form-inp" id="rtMontant" required placeholder="Ex: 50000">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Devise</label>
                        <select class="form-select" id="rtDevise">
                            <option value="XOF">XOF</option>
                            <option value="XAF">XAF</option>
                            <option value="GHS">GHS</option>
                            <option value="USD">USD</option>
                            <option value="NGN">NGN</option>
                            <option value="RWF">RWF</option>
                            <option value="UGX">UGX</option>
                            <option value="ZMW">ZMW</option>
                            <option value="KES">KES</option>
                            <option value="TZS">TZS</option>
                            <option value="MWK">MWK</option>
                            <option value="CDF">CDF</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Pays</label>
                        <select class="form-select" id="rtPays" required onchange="onPaysChange()">
                            <option value="">— Sélectionner un pays —</option>
                        </select>
                    </div>
                    <div class="form-group full">
                        <label class="form-label">Moyen de paiement</label>
                        <select class="form-select" id="rtMethode" required disabled onchange="onMethodeChange()">
                            <option value="">— Choisissez d'abord un pays —</option>
                        </select>
                        <div class="form-hint">Liste des moyens de retrait disponibles chez Moneroo pour le pays sélectionné. La devise est mise à jour automatiquement selon le moyen choisi.</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Numéro (MSISDN)</label>
                        <input type="text" class="form-inp" id="rtMsisdn" required placeholder="Ex: 22951345020">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="closeNewRetrait()">Annuler</button>
                    <button type="submit" class="btn-submit" id="rtSubmitBtn">
                        <svg viewBox="0 0 24 24" width="14" height="14" stroke="currentColor" fill="none" stroke-width="2.4"><line x1="12" y1="19" x2="12" y2="5"/><polyline points="5 12 12 5 19 12"/></svg>
                        Envoyer le retrait
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- DETAIL MODAL -->
<div class="detail-overlay" id="detailOverlay" onclick="if(event.target===this) closeDetail()">
    <div class="detail-modal" id="detailModal">
        <div class="detail-handle"></div>
        <div class="detail-header">
            <div class="detail-title" id="detailTitle">Détails du retrait</div>
            <button class="detail-close" onclick="closeDetail()">
                <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="detail-body" id="detailBody"></div>
    </div>
</div>

<?php adminFooterScripts(); ?>
<script>
const RT_DATA = <?= $retraitsJson ?>;
const MODE_STATS = <?= json_encode($modeStats, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>;
const SOLDE_DISPONIBLE = <?= json_encode($soldeDisponible, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>;
const CSRF_TOKEN = <?= json_encode(csrfToken()) ?>;

function fmtMontant(n) {
    return Math.round(n).toLocaleString('fr-FR') + ' XOF';
}
function escHtml(s) {
    if (!s && s!==0) return '';
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ── Interrupteur Sandbox / Live de l'en-tête (état partagé avec le Tableau de bord / Historique paiements) ──
const REV_MODE_STORAGE_KEY = 'ph_admin_rev_mode';
let currentRevMode = 'live';
// Mise à jour sur place : tableau, liste mobile, compteurs et soldes (sans rechargement).
function phRefreshRetraits() {
    return phLiveSwap(['#rtTableBody', '#rtMobileList']).then(function (r) {
        try {
            var ms = r && r.html && r.html.match(/const MODE_STATS = (\{[\s\S]*?\});\n/);
            var sd = r && r.html && r.html.match(/const SOLDE_DISPONIBLE = (\{[\s\S]*?\});\n/);
            if (ms) { var a = JSON.parse(ms[1]); Object.keys(MODE_STATS).forEach(function (k) { delete MODE_STATS[k]; }); Object.assign(MODE_STATS, a); }
            if (sd) { var b = JSON.parse(sd[1]); Object.keys(SOLDE_DISPONIBLE).forEach(function (k) { delete SOLDE_DISPONIBLE[k]; }); Object.assign(SOLDE_DISPONIBLE, b); }
            if (typeof applyRevMode === 'function') applyRevMode(currentRevMode, false);
            if (typeof filterRt === 'function') filterRt();
        } catch (e) {}
    });
}

function applyRevMode(mode, save) {
    currentRevMode = (mode === 'sandbox' || mode === 'live') ? mode : 'live';
    const switchEl = document.getElementById('revModeSwitch');
    if (switchEl) switchEl.querySelectorAll('.topbar-mode-btn').forEach(b => b.classList.toggle('active', b.dataset.mode === currentRevMode));

    const stats = MODE_STATS[currentRevMode] || {revenue:0,retire:0,attente:0,nbAttente:0};
    const solde = SOLDE_DISPONIBLE[currentRevMode] || 0;
    document.getElementById('statRevenue').textContent    = fmtMontant(stats.revenue);
    document.getElementById('statRetire').textContent     = fmtMontant(stats.retire);
    document.getElementById('statSolde').textContent      = fmtMontant(solde);
    document.getElementById('statAttente').textContent    = fmtMontant(stats.attente);
    document.getElementById('statAttenteNb').textContent  = stats.nbAttente;
    document.getElementById('soldeModeLabel').textContent = currentRevMode==='live' ? 'Live' : 'Sandbox';
    document.getElementById('soldeModalVal').textContent  = fmtMontant(solde);

    filterRt();
    if (save !== false) { try { localStorage.setItem(REV_MODE_STORAGE_KEY, currentRevMode); } catch(e){} }
}
function setRevMode(mode) { applyRevMode(mode, true); }
(function initRevMode(){
    let saved = 'live';
    try { saved = localStorage.getItem(REV_MODE_STORAGE_KEY) || 'live'; } catch(e){}
    applyRevMode(saved, false);
})();

// ── FILTER TABLE ─────────────────────────────────
function filterRt() {
    const s  = document.getElementById('rtSearch').value.toLowerCase().trim();
    const st = document.getElementById('rtStatutFilter').value.toLowerCase();
    const md = currentRevMode;
    let count = 0;

    document.querySelectorAll('#rtTableBody .tx-row').forEach(row => {
        const ms  = !s || row.dataset.search.includes(s);
        const stt = row.dataset.statut === 'processing' ? 'pending' : row.dataset.statut;
        const mst = !st || stt === st;
        const mmd = !md || row.dataset.mode === md;
        const show = ms && mst && mmd;
        row.style.display = show ? '' : 'none';
        if (show) count++;
    });
    document.querySelectorAll('#rtMobileList .tx-row').forEach(card => {
        const ms  = !s || card.dataset.search.includes(s);
        const stt = card.dataset.statut === 'processing' ? 'pending' : card.dataset.statut;
        const mst = !st || stt === st;
        const mmd = !md || card.dataset.mode === md;
        card.style.display = (ms && mst && mmd) ? '' : 'none';
    });

    document.getElementById('rtCount').textContent = count + ' retrait' + (count>1?'s':'');
}
document.getElementById('rtSearch').addEventListener('input', filterRt);
document.getElementById('rtStatutFilter').addEventListener('change', filterRt);

// ── MOYENS DE RETRAIT MONEROO, PAR PAYS ──────────────
// Liste statique issue de la documentation Moneroo (docs.moneroo.io/payouts/available-methods).
// Chaque entrée : code Moneroo, libellé lisible, devise, pays (ISO 3166-1 alpha-2), exemple de MSISDN.
const PAYOUT_METHODS = [
    {code:'mtn_bj',              name:'MTN MoMo',                 currency:'XOF', country:'BJ', example:'229XXXXXXXXX'},
    {code:'moov_bj',             name:'Moov Money',               currency:'XOF', country:'BJ', example:'229XXXXXXXXX'},
    {code:'mtn_ci',              name:'MTN MoMo',                 currency:'XOF', country:'CI', example:'225XXXXXXXXX'},
    {code:'orange_ci',           name:'Orange Money',              currency:'XOF', country:'CI', example:'225XXXXXXXXX'},
    {code:'moov_ci',             name:'Moov Money',               currency:'XOF', country:'CI', example:'225XXXXXXXXX'},
    {code:'wave_ci',             name:'Wave',                     currency:'XOF', country:'CI', example:'225XXXXXXXXX'},
    {code:'djamo_ci',            name:'Djamo',                    currency:'XOF', country:'CI', example:'225XXXXXXXXX'},
    {code:'orange_sn',           name:'Orange Money',              currency:'XOF', country:'SN', example:'221XXXXXXXXX'},
    {code:'wave_sn',             name:'Wave',                     currency:'XOF', country:'SN', example:'221XXXXXXXXX'},
    {code:'freemoney_sn',        name:'Free Money',                currency:'XOF', country:'SN', example:'221XXXXXXXXX'},
    {code:'e_money_sn',          name:'E-Money',                  currency:'XOF', country:'SN', example:'221XXXXXXXXX'},
    {code:'djamo_sn',            name:'Djamo',                    currency:'XOF', country:'SN', example:'221XXXXXXXXX'},
    {code:'mtn_cm',              name:'MTN MoMo',                 currency:'XAF', country:'CM', example:'237XXXXXXXXX'},
    {code:'orange_cm',           name:'Orange Money',              currency:'XAF', country:'CM', example:'237XXXXXXXXX'},
    {code:'eu_mobile_cm',        name:'EU Mobile Money',          currency:'XAF', country:'CM', example:'237XXXXXXXXX'},
    {code:'mtn_gh',              name:'MTN MoMo',                 currency:'GHS', country:'GH', example:'233XXXXXXXXX'},
    {code:'vodafone_gh',         name:'Vodafone Cash',            currency:'GHS', country:'GH', example:'233XXXXXXXXX'},
    {code:'tigo_gh',             name:'AirtelTigo',               currency:'GHS', country:'GH', example:'233XXXXXXXXX'},
    {code:'mtn_ng',              name:'MTN',                      currency:'NGN', country:'NG', example:'234XXXXXXXXX'},
    {code:'airtel_ng',           name:'Airtel Money',             currency:'NGN', country:'NG', example:'234XXXXXXXXX'},
    {code:'mtn_rw',              name:'MTN MoMo',                 currency:'RWF', country:'RW', example:'250XXXXXXXXX'},
    {code:'airtel_rw',           name:'Airtel Money',             currency:'RWF', country:'RW', example:'250XXXXXXXXX'},
    {code:'mtn_ug',              name:'MTN MoMo',                 currency:'UGX', country:'UG', example:'256XXXXXXXXX'},
    {code:'airtel_ug',           name:'Airtel Money',             currency:'UGX', country:'UG', example:'256XXXXXXXXX'},
    {code:'mtn_zm',              name:'MTN MoMo',                 currency:'ZMW', country:'ZM', example:'260XXXXXXXXX'},
    {code:'airtel_zm',           name:'Airtel Money',             currency:'ZMW', country:'ZM', example:'260XXXXXXXXX'},
    {code:'zamtel_zm',           name:'Zamtel Kwacha',            currency:'ZMW', country:'ZM', example:'260XXXXXXXXX'},
    {code:'mpesa_ke',            name:'M-Pesa',                   currency:'KES', country:'KE', example:'254XXXXXXXXX'},
    {code:'mpesa_tz',            name:'Vodacom M-Pesa',           currency:'TZS', country:'TZ', example:'255XXXXXXXXX'},
    {code:'airtel_tz',           name:'Airtel Money',             currency:'TZS', country:'TZ', example:'255XXXXXXXXX'},
    {code:'tigo_tz',             name:'Tigo Pesa',                currency:'TZS', country:'TZ', example:'255XXXXXXXXX'},
    {code:'halopesa_tz',         name:'Halopesa',                 currency:'TZS', country:'TZ', example:'255XXXXXXXXX'},
    {code:'airtel_mw',           name:'Airtel Money',             currency:'MWK', country:'MW', example:'265XXXXXXXXX'},
    {code:'tnm_mw',              name:'TNM Mpamba',               currency:'MWK', country:'MW', example:'265XXXXXXXXX'},
    {code:'orange_ml',           name:'Orange Money',              currency:'XOF', country:'ML', example:'223XXXXXXXXX'},
    {code:'moov_tg',             name:'Moov Money',               currency:'XOF', country:'TG', example:'228XXXXXXXXX'},
    {code:'togocel',             name:'Togocel Money',            currency:'XOF', country:'TG', example:'228XXXXXXXXX'},
    {code:'airtel_cd',           name:'Airtel Money',             currency:'CDF', country:'CD', example:'243XXXXXXXXX'},
    {code:'orange_cd',           name:'Orange Money',              currency:'CDF', country:'CD', example:'243XXXXXXXXX'},
    {code:'vodacom_cd',          name:'Vodacom',                  currency:'CDF', country:'CD', example:'243XXXXXXXXX'},
    {code:'moneroo_payout_demo', name:'Moyen de test Moneroo',    currency:'USD', country:'US', example:'1XXXXXXXXX'},
];
const COUNTRY_NAMES = {
    BJ:'Bénin', CI:'Côte d\'Ivoire', SN:'Sénégal', CM:'Cameroun', GH:'Ghana',
    NG:'Nigéria', RW:'Rwanda', UG:'Ouganda', ZM:'Zambie', KE:'Kenya', TZ:'Tanzanie',
    MW:'Malawi', ML:'Mali', TG:'Togo', CD:'RD Congo', US:'États-Unis (test)',
};
function populatePaysSelect() {
    const sel = document.getElementById('rtPays');
    if (!sel) return;
    const countries = [...new Set(PAYOUT_METHODS.map(m => m.country))]
        .sort((a, b) => (COUNTRY_NAMES[a] || a).localeCompare(COUNTRY_NAMES[b] || b, 'fr'));
    sel.innerHTML = '<option value="">— Sélectionner un pays —</option>' +
        countries.map(c => `<option value="${c}">${escHtml(COUNTRY_NAMES[c] || c)}</option>`).join('');
}
function onPaysChange() {
    const pays = document.getElementById('rtPays').value;
    const methodeSel = document.getElementById('rtMethode');
    const methods = PAYOUT_METHODS.filter(m => m.country === pays);
    if (!pays || methods.length === 0) {
        methodeSel.innerHTML = '<option value="">— Choisissez d\'abord un pays —</option>';
        methodeSel.disabled = true;
        return;
    }
    methodeSel.disabled = false;
    methodeSel.innerHTML = '<option value="">— Sélectionner un moyen —</option>' +
        methods.map(m => `<option value="${m.code}">${escHtml(m.name)}</option>`).join('');
    onMethodeChange();
}
function onMethodeChange() {
    const code = document.getElementById('rtMethode').value;
    const method = PAYOUT_METHODS.find(m => m.code === code);
    if (!method) return;
    document.getElementById('rtDevise').value = method.currency;
    const msisdnInp = document.getElementById('rtMsisdn');
    if (!msisdnInp.value) msisdnInp.placeholder = 'Ex: ' + method.example;
}
populatePaysSelect();

// ── NEW WITHDRAWAL MODAL ─────────────────────────
function openNewRetrait() {
    // Pré-sélectionne le mode du formulaire sur le mode actuellement affiché
    // dans l'en-tête (Sandbox/Live), et rafraîchit le solde affiché en accord.
    const modeSel = document.getElementById('rtMode');
    if (modeSel) modeSel.value = currentRevMode;
    onRtModeChange();
    // Réinitialise le sélecteur pays / moyen de paiement à chaque ouverture.
    document.getElementById('rtPays').value = '';
    onPaysChange();
    document.getElementById('newRetraitOverlay').classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeNewRetrait() {
    document.getElementById('newRetraitOverlay').classList.remove('open');
    document.body.style.overflow = '';
}
// Quand l'admin change le mode DANS le formulaire (indépendamment du filtre
// d'en-tête), on met à jour le libellé et le solde affichés en conséquence,
// pour que ce qui est affiché corresponde toujours au mode qui sera
// réellement envoyé au serveur.
function onRtModeChange() {
    const mode  = document.getElementById('rtMode').value === 'live' ? 'live' : 'sandbox';
    const solde = SOLDE_DISPONIBLE[mode] || 0;
    document.getElementById('soldeModeLabel').textContent = mode === 'live' ? 'Live' : 'Sandbox';
    document.getElementById('soldeModalVal').textContent  = fmtMontant(solde);
}

async function submitRetrait(e) {
    e.preventDefault();
    const btn = document.getElementById('rtSubmitBtn');
    btn.disabled = true;
    const originalHtml = btn.innerHTML;
    btn.innerHTML = 'Envoi en cours…';

    const payload = {
        montant:     parseFloat(document.getElementById('rtMontant').value || '0'),
        devise:      document.getElementById('rtDevise').value,
        mode:        document.getElementById('rtMode').value === 'live' ? 'live' : 'sandbox',
        methode:     document.getElementById('rtMethode').value.trim(),
        msisdn:      document.getElementById('rtMsisdn').value.trim(),
        csrf_token:  CSRF_TOKEN,
    };

    try {
        const r = await fetch('<?= BASE_PATH ?>/api/admin/retraits/create', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(payload),
        });
        const d = await r.json();
        if (d.success) {
            showToast(d.message || 'Retrait initié avec succès', 'success');
            closeNewRetrait();
            phRefreshRetraits();
        } else {
            showToast(d.message || 'Erreur lors de la demande de retrait', 'error');
            btn.disabled = false;
            btn.innerHTML = originalHtml;
        }
    } catch (err) {
        showToast('Erreur réseau', 'error');
        btn.disabled = false;
        btn.innerHTML = originalHtml;
    }
    return false;
}

// ── VERIFY STATUS ─────────────────────────────────
async function verifyRetrait(id, btn) {
    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.textContent = 'Vérification…';
    try {
        const r = await fetch('<?= BASE_PATH ?>/api/admin/retraits/verify', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({id: id, csrf_token: CSRF_TOKEN}),
        });
        const d = await r.json();
        if (d.success) {
            if (d.statut === 'pending') {
                showToast('Retrait toujours en attente chez Moneroo', 'success');
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            } else {
                showToast('Statut mis à jour : ' + (d.statut === 'success' ? 'Réussi' : 'Échoué'), 'success');
                phRefreshRetraits();
            }
        } else {
            showToast(d.message || 'Erreur de vérification', 'error');
            btn.disabled = false;
            btn.innerHTML = originalHtml;
        }
    } catch (err) {
        showToast('Erreur réseau', 'error');
        btn.disabled = false;
        btn.innerHTML = originalHtml;
    }
}

// ── DETAIL MODAL ─────────────────────────────────
function openDetail(idx) {
    const r = RT_DATA[idx];
    if (!r) return;

    const statusColors = {
        success:    {bg:'var(--success-soft)',color:'var(--success)',label:'Réussi'},
        pending:    {bg:'var(--warning-soft)',color:'var(--warning)',label:'En attente'},
        processing: {bg:'var(--warning-soft)',color:'var(--warning)',label:'En cours'},
        failed:     {bg:'var(--danger-soft)', color:'var(--danger)', label:'Échoué'},
    };
    const sc = statusColors[r.statut] || {bg:'var(--bg)',color:'var(--text-3)',label:r.statut};

    document.getElementById('detailTitle').textContent = 'Retrait #' + r.id;
    document.getElementById('detailBody').innerHTML = `
        <div class="detail-amount-hero" style="display:flex;justify-content:space-between;align-items:center;padding:16px;background:var(--bg);border-radius:var(--radius-sm)">
            <div>
                <div style="font-family:var(--font-display);font-size:1.6rem;color:var(--text)">${Number(r.montant).toLocaleString('fr-FR')}</div>
                <div style="font-size:12px;color:var(--text-3)">${escHtml(r.devise||'XOF')}</div>
            </div>
            <span style="display:inline-flex;align-items:center;gap:5px;padding:6px 14px;border-radius:50px;background:${sc.bg};color:${sc.color};font-weight:700;font-size:13px">
                <span style="width:7px;height:7px;border-radius:50%;background:${sc.color};display:inline-block"></span>
                ${sc.label}
            </span>
        </div>
        <div class="detail-grid">
            <div class="detail-item full">
                <div class="detail-lbl">Référence Moneroo</div>
                <div class="detail-val mono">${escHtml(r.reference||'—')}</div>
            </div>
            <div class="detail-item">
                <div class="detail-lbl">Méthode</div>
                <div class="detail-val">${escHtml(r.methode||'—')}</div>
            </div>
            <div class="detail-item">
                <div class="detail-lbl">Mode</div>
                <div class="detail-val">${r.mode==='live'?'Live':'Sandbox'}</div>
            </div>
            <div class="detail-item">
                <div class="detail-lbl">Destinataire</div>
                <div class="detail-val">${escHtml(r.destinataire_nom||'—')}</div>
            </div>
            <div class="detail-item">
                <div class="detail-lbl">Numéro</div>
                <div class="detail-val mono">${escHtml(r.destinataire_msisdn||'—')}</div>
            </div>
            <div class="detail-item full">
                <div class="detail-lbl">Email</div>
                <div class="detail-val">${escHtml(r.destinataire_email||'—')}</div>
            </div>
            <div class="detail-item full">
                <div class="detail-lbl">Description</div>
                <div class="detail-val">${escHtml(r.description||'—')}</div>
            </div>
            ${r.motif_echec ? `
            <div class="detail-item full">
                <div class="detail-lbl">Motif d'échec</div>
                <div class="detail-val" style="color:var(--danger)">${escHtml(r.motif_echec)}</div>
            </div>` : ''}
            <div class="detail-item">
                <div class="detail-lbl">Initié par</div>
                <div class="detail-val muted">${escHtml(r.admin_nom||'—')}</div>
            </div>
            <div class="detail-item">
                <div class="detail-lbl">Date</div>
                <div class="detail-val muted">${escHtml(r.date_fmt||'—')}</div>
            </div>
        </div>
    `;
    document.getElementById('detailOverlay').classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeDetail() {
    document.getElementById('detailOverlay').classList.remove('open');
    document.body.style.overflow = '';
}
document.addEventListener('keydown', e => { if(e.key==='Escape'){ closeDetail(); closeNewRetrait(); } });
</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>
