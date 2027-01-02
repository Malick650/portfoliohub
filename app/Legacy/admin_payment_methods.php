<?php

$pageTitle  = 'Moyens de paiement';
$activePage = 'payment-methods';
require_once app_path('Legacy/admin_layout.php');

// ── Vérification accès ──────────────────────────────────────
requireAdminPerm('payment-methods');

try {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT id, nom, mode, active, created_at FROM moyens_paiements ORDER BY created_at DESC");
    $paymentMethods = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($paymentMethods as &$m) {
        $m['created_at_formatted'] = \App\Support\Heure::date('d/m/Y à H:i', \App\Support\Heure::base((string) $m['created_at']));
    }
    unset($m);
} catch (Exception $e) {
    $paymentMethods = [];
}

// Sandbox test numbers
$sandboxNumbers = [
    'Kkiapay'  => ['number' => '0197000000', 'desc' => 'Numéro de test pour paiements réussis'],
    'Fedapay'  => ['number' => '0166000001', 'desc' => 'Numéro de test pour paiements réussis'],
];

// Check if any method is in sandbox mode
$hasSandbox = !empty(array_filter($paymentMethods, fn($m) => strtolower($m['mode']) === 'sandbox'));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
<title>Moyens de paiement — <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<?php adminCSS(); ?>
<style>
.pm-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px}
.card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden}
.card-header{padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px}
.card-header-icon{width:34px;height:34px;border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:center;flex-shrink:0}
.card-header-icon svg{width:17px;height:17px;stroke:currentColor;fill:none;stroke-width:2}
.card-header-icon.blue{background:var(--accent-soft);color:var(--accent-texte, var(--accent))}
.card-header-icon.green{background:var(--success-soft);color:var(--success)}
.card-header-icon.orange{background:var(--warning-soft);color:var(--warning)}
.card-title{font-family:var(--font-display);font-size:.875rem;font-weight:600;color:var(--text)}
.card-sub{font-size:.8125rem;color:var(--text-3);margin-top:1px}
.card-body{padding:16px 20px}

/* Methods table */
.table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch}
table{width:100%;border-collapse:collapse;min-width:400px}
th{padding:10px 14px;text-align:left;font-size:.8125rem;font-weight:600;color:var(--text-3);text-transform:none;letter-spacing:0;background:var(--bg);border-bottom:1px solid var(--border);white-space:nowrap}
td{padding:11px 14px;border-bottom:1px solid var(--border);font-size:.8125rem;vertical-align:middle}
tr:last-child td{border-bottom:none}
tr:hover td{background:rgba(23,61,255,.02)}
.method-name{font-weight:600;color:var(--text)}
.mode-badge{display:inline-flex;align-items:center;gap:5px;font-size:.8125rem;font-weight:600;padding:3px 10px;border-radius:8px}
.mode-badge.sandbox{background:var(--warning-soft);color:var(--warning)}
.mode-badge.live{background:var(--success-soft);color:var(--success)}
.status-badge{display:inline-flex;align-items:center;gap:4px;font-size:.8125rem;font-weight:600;padding:3px 9px;border-radius:8px}
.status-badge.active{background:var(--success-soft);color:var(--success)}
.status-badge.inactive{background:var(--danger-soft);color:var(--danger)}
.action-btns{display:flex;gap:6px}
.abtn{display:inline-flex;align-items:center;gap:5px;padding:6px 12px;border-radius:var(--radius-sm);font-size:.8125rem;font-weight:600;border:1.5px solid var(--border);background:var(--bg);color:var(--text-2);cursor:pointer;transition:all .18s}
.abtn:hover{border-color:var(--accent);color:var(--accent-texte, var(--accent));background:var(--accent-soft)}
.abtn.danger:hover{border-color:var(--danger);color:var(--danger);background:var(--danger-soft)}
.abtn svg{width:12px;height:12px;stroke:currentColor;fill:none;stroke-width:2}
.empty-methods{text-align:center;padding:30px;color:var(--text-3);font-size:.8125rem}

/* Form */
.form-group{margin-bottom:16px}
.form-group label{display:block;font-size:.8125rem;font-weight:600;color:var(--text-2);margin-bottom:6px}
.form-group input,.form-group select,.form-group textarea{width:100%;padding:9px 12px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.8125rem;color:var(--text);background:var(--surface);transition:border-color .18s;outline:none}
.form-group input:focus,.form-group select:focus{border-color:var(--accent)}
.form-group input[type=password]{font-family:inherit;font-variant-numeric:tabular-nums}
/* Œil afficher / masquer sur les champs de clé (ajouté automatiquement, formulaires d'ajout et de modification) */
.pm-secret{position:relative}
.pm-secret input{padding-right:42px!important;font-family:inherit;font-variant-numeric:tabular-nums}
.pm-eye{position:absolute;right:4px;top:50%;transform:translateY(-50%);width:34px;height:32px;display:flex;align-items:center;justify-content:center;border:0;border-radius:6px;background:none;color:var(--text-3);cursor:pointer}
.pm-eye:hover{color:var(--accent-texte, var(--accent));background:var(--bg)}
.pm-eye svg{width:17px;height:17px;stroke:currentColor;fill:none;stroke-width:2}
.pm-eye.on{color:var(--accent-texte, var(--accent))}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.toggle-wrap{display:flex;align-items:center;gap:10px}
.toggle{position:relative;width:42px;height:24px;flex-shrink:0}
.toggle input{opacity:0;width:0;height:0}
.toggle-slider{position:absolute;inset:0;background:var(--border);border-radius:50px;cursor:pointer;transition:.3s}
.toggle-slider::before{content:'';position:absolute;width:18px;height:18px;left:3px;top:3px;background:#fff;border-radius:50%;transition:.3s;box-shadow:0 2px 4px rgba(0,0,0,.2)}
.toggle input:checked+.toggle-slider{background:var(--accent)}
.toggle input:checked+.toggle-slider::before{transform:translateX(18px)}
.toggle-label{font-size:.8125rem;font-weight:600;color:var(--text)}
.btn-primary{display:inline-flex;align-items:center;gap:7px;padding:10px 20px;background:var(--accent);color:#fff;border:none;border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.8125rem;font-weight:600;cursor:pointer;transition:background .18s}
.btn-primary:hover{background:#3250d4}
.btn-primary svg{width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:2.5}
.btn-secondary{display:inline-flex;align-items:center;gap:7px;padding:10px 18px;background:var(--bg);color:var(--text-2);border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.8125rem;font-weight:600;cursor:pointer;transition:all .18s}
.btn-secondary:hover{border-color:var(--accent);color:var(--accent-texte, var(--accent))}
.form-actions{display:flex;gap:10px;margin-top:20px;flex-wrap:wrap}

/* Sandbox info box */
.sandbox-info{background:rgba(248,150,30,.07);border:1px solid rgba(248,150,30,.25);border-radius:var(--radius);padding:16px 20px;margin-bottom:20px}
.sandbox-info-header{display:flex;align-items:center;gap:10px;margin-bottom:14px}
.sandbox-info-header svg{width:20px;height:20px;stroke:var(--warning);fill:none;stroke-width:2;flex-shrink:0}
.sandbox-info-title{font-family:var(--font-display);font-size:.875rem;font-weight:600;color:var(--warning)}
.sandbox-info-sub{font-size:.8125rem;color:var(--text-3);margin-top:1px}
.sandbox-numbers{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:12px}
.sandbox-number-card{background:var(--surface);border:1px solid rgba(248,150,30,.2);border-radius:var(--radius);padding:20px;transition:all .25s}
.sandbox-number-card:hover{transform:none;box-shadow:0 4px 24px rgba(248,150,30,.15)}
.sn-provider{font-size:.8125rem;font-weight:600;text-transform:none;letter-spacing:0;color:var(--text-3);margin-bottom:7px}
.sn-number{font-family:var(--font-display);font-size:2rem;font-weight:400;color:var(--text);letter-spacing:1px;margin-bottom:4px;cursor:pointer;transition:color .18s;line-height:1}
.sn-number:hover{color:var(--warning)}
.sn-desc{font-size:.8125rem;color:var(--text-3)}
.sn-copy{display:inline-flex;align-items:center;gap:5px;font-size:.8125rem;font-weight:600;padding:4px 10px;border-radius:8px;background:var(--warning-soft);color:var(--warning);cursor:pointer;border:none;margin-top:8px;font-family:var(--font-body);transition:all .18s}
.sn-copy:hover{background:var(--warning);color:#fff}

/* Edit modal */
.emodal-overlay{display:none;position:fixed;inset:0;background:rgba(10,14,36,.65);backdrop-filter:blur(5px);z-index:9998;align-items:center;justify-content:center;padding:16px}
.emodal-overlay.active{display:flex;animation:fadeInM .2s ease}
.emodal{background:var(--surface);border-radius:18px;width:100%;max-width:480px;max-height:90vh;overflow-y:auto;box-shadow:0 24px 80px rgba(0,0,0,.25);animation:popUpM .25s ease}
@keyframes popUpM{from{transform:scale(.92);opacity:0}to{transform:scale(1);opacity:1}}
.emodal-header{padding:18px 22px 14px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;background:var(--surface);z-index:1}
.emodal-title{font-family:var(--font-display);font-size:.9375rem;font-weight:600;color:var(--text)}
.emodal-close{width:32px;height:32px;border-radius:var(--radius-sm);background:var(--bg);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;cursor:pointer;color:var(--text-2);transition:all .18s}
.emodal-close:hover{background:var(--danger-soft);color:var(--danger)}
.emodal-close svg{width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:2.5}
.emodal-body{padding:18px 22px}

/* Bouton Ajouter flottant pour mobile */
.fab-add{display:none;position:fixed;bottom:24px;right:24px;z-index:9000;width:52px;height:52px;border-radius:50%;background:var(--accent);color:#fff;border:none;box-shadow:0 1px 2px rgba(16,24,40,.08);cursor:pointer;align-items:center;justify-content:center;transition:transform .18s}
.fab-add:hover{transform:scale(1.08)}
.fab-add svg{width:24px;height:24px;stroke:#fff;fill:none;stroke-width:2.5}
/* Add modal */
.add-modal-overlay{display:none;position:fixed;inset:0;background:rgba(10,14,36,.65);backdrop-filter:blur(5px);z-index:9998;align-items:center;justify-content:center;padding:16px}
.add-modal-overlay.active{display:flex;animation:fadeInM .2s ease}
.add-modal{background:var(--surface);border-radius:18px;width:100%;max-width:520px;max-height:90vh;overflow-y:auto;box-shadow:0 24px 80px rgba(0,0,0,.25);animation:popUpM .25s ease}
.add-modal-header{padding:18px 22px 14px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;background:var(--surface);z-index:1}
.add-modal-title{font-family:var(--font-display);font-size:.9375rem;font-weight:600;color:var(--text)}
.add-modal-close{width:32px;height:32px;border-radius:var(--radius-sm);background:var(--bg);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;cursor:pointer;color:var(--text-2);transition:all .18s}
.add-modal-close:hover{background:var(--danger-soft);color:var(--danger)}
.add-modal-close svg{width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:2.5}
.add-modal-body{padding:18px 22px}
/* Table responsive: buttons don't overflow */
.action-btns{display:flex;gap:6px;flex-wrap:wrap}
.abtn{white-space:nowrap;flex-shrink:0}
@media(max-width:900px){.pm-grid{grid-template-columns:1fr}}
@media(max-width:768px){
    .pm-grid{grid-template-columns:1fr}
    /* Hide add card on mobile - use FAB instead */
    .pm-grid > div:last-child{display:none}
    .fab-add{display:flex}
    /* Table: allow wrapping without horizontal scroll */
    table{min-width:0!important}
    .table-wrap{overflow-x:visible}
    th:nth-child(4),td:nth-child(4){padding-left:6px!important;padding-right:6px!important}
}
@media(max-width:600px){
    .form-row{grid-template-columns:1fr}
    .sandbox-numbers{grid-template-columns:1fr}
    /* Reduce padding on mobile table */
    th{padding:8px 10px;font-size:.8125rem}
    td{padding:8px 10px;font-size:.8125rem}
    .mode-badge,.status-badge{font-size:.8125rem;padding:2px 7px}
    .abtn{padding:5px 8px;font-size:.8125rem}
    .abtn span{display:none}
    .abtn svg{width:14px!important;height:14px!important}
}
/* formulaire sous la liste, sur tous les écrans ; boutons avec leur texte */
.pm-grid{grid-template-columns:minmax(0,1fr)!important}
.pm-grid>div:last-child{display:block!important}
.fab-add{display:none!important}
.abtn span{display:inline!important}
/* Téléphone : chaque moyen = nom, mode et statut sur une ligne, puis Éditer / Supprimer en dessous. */
@media(max-width:600px){
    html body #methodsWrap table,html body #methodsWrap tbody{display:block;width:100%;min-width:0!important}
    html body #methodsWrap thead{display:none}
    html body #methodsWrap tr{display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding:14px;border-bottom:1px solid var(--border)}
    html body #methodsWrap tr:last-child{border-bottom:0}
    html body #methodsWrap td{display:block;padding:0!important;border:0;background:none}
    html body #methodsWrap td:first-child{flex:1 1 0;min-width:0;overflow-wrap:anywhere;font-size:.875rem}
    html body #methodsWrap td:last-child{flex:0 0 100%;margin-top:4px}
    html body #methodsWrap .action-btns{display:grid;grid-template-columns:1fr 1fr;gap:8px}
    html body #methodsWrap .abtn{justify-content:center;min-height:40px;font-size:.8125rem}
}
</style>
<?php $phEmbed = ($_GET['embed'] ?? '') === '1'; /* affichée dans l'onglet « Moyens de paiement » de la page API : sans menu ni barre du haut */ ?>
<?php if ($phEmbed): ?><style>body{background:transparent}.main{margin:0!important;padding:0!important;width:100%!important}.content{padding:0!important}</style><?php endif; ?>
</head>
<body<?= $phEmbed ? ' class="ph-embed"' : '' ?>>
<?php if (! $phEmbed) { adminSidebar($activePage,$navItems ?? [],$adminInitials,$adminAvatar,$adminName,$adminEmail,$adminId,$totalNotifs); } ?>
<div class="main">
<?php if (! $phEmbed) { adminTopbar('Moyens de paiement','Administration &rsaquo; Moyens de paiement',$totalNotifs,$adminInitials,$adminAvatar,$adminName); } ?>
<div class="content">

    <!-- Sandbox test numbers — visible seulement si au moins un moyen est en mode Sandbox -->
    <div class="sandbox-info" id="sandboxInfoBox" style="<?= $hasSandbox ? '' : 'display:none' ?>">
        <div class="sandbox-info-header">
            <svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            <div>
                <div class="sandbox-info-title">Mode Sandbox actif — Numéros de test</div>
                <div class="sandbox-info-sub">Utilisez ces numéros pour tester les paiements. Ils seront masqués en mode Live.</div>
            </div>
        </div>
        <div class="sandbox-numbers">
            <?php foreach($sandboxNumbers as $provider => $info): ?>
            <div class="sandbox-number-card">
                <div class="sn-provider"><?= $provider ?></div>
                <div class="sn-number" onclick="copyNumber('<?= $info['number'] ?>', this)"><?= $info['number'] ?></div>
                <div class="sn-desc"><?= $info['desc'] ?></div>
                <button class="sn-copy" onclick="copyNumber('<?= $info['number'] ?>', this)">
                    <svg viewBox="0 0 24 24" width="11" height="11"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                    Copier
                </button>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="pm-grid">
        <!-- Left: list -->
        <div>
            <div class="card">
                <div class="card-header">
                    <div class="card-header-icon blue"><svg viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg></div>
                    <div>
                        <div class="card-title">Moyens configurés</div>
                        <div class="card-sub" id="methodsCount"><?= count($paymentMethods) ?> moyen<?= count($paymentMethods)>1?'s':'' ?> de paiement</div>
                    </div>
                </div>
                <div class="card-body" style="padding:0">
                    <div class="table-wrap" id="methodsWrap">
                        <?php if(empty($paymentMethods)): ?>
                        <div class="empty-methods">Aucun moyen de paiement configuré</div>
                        <?php else: ?>
                        <table>
                            <thead>
                                <tr><th>Nom</th><th>Mode</th><th>Statut</th><th>Actions</th></tr>
                            </thead>
                            <tbody id="methodsTableBody">
                            <?php foreach($paymentMethods as $m): ?>
                            <tr id="method-row-<?= $m['id'] ?>">
                                <td><span class="method-name"><?= htmlspecialchars($m['nom']) ?></span></td>
                                <td><span class="mode-badge <?= strtolower($m['mode']) ?>"><?= htmlspecialchars($m['mode']) ?></span></td>
                                <td><span class="status-badge <?= $m['active']?'active':'inactive' ?>"><?= $m['active']?'Actif':'Inactif' ?></span></td>
                                <td>
                                    <div class="action-btns">
                                        <button class="abtn" onclick="openEditModal(<?= $m['id'] ?>)" title="Éditer">
                                            <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg> <span>Éditer</span>
                                        </button>
                                        <button class="abtn danger" onclick="deleteMethod(<?= $m['id'] ?>, '<?= htmlspecialchars(addslashes($m['nom'])) ?>')" title="Supprimer">
                                            <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg> <span>Supprimer</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: add form -->
        <div>
            <div class="card">
                <div class="card-header">
                    <div class="card-header-icon green"><svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></div>
                    <div>
                        <div class="card-title">Ajouter un moyen</div>
                        <div class="card-sub">Kkiapay, Fedapay, Stripe…</div>
                    </div>
                </div>
                <div class="card-body">
                    <form id="addForm">
                        <div class="form-group">
                            <label>Nom du moyen de paiement *</label>
                            <input type="text" name="nom" id="addNom" placeholder="ex: Kkiapay, Fedapay…" required>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Mode *</label>
                                <select name="mode" id="addMode" required onchange="updateSandboxBox()">
                                    <option value="">-- Sélectionner --</option>
                                    <option value="Sandbox">Sandbox (Test)</option>
                                    <option value="Live" selected>Live (Production)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Statut</label>
                                <div class="toggle-wrap" style="margin-top:8px">
                                    <label class="toggle"><input type="checkbox" name="active" id="addActive" checked><span class="toggle-slider"></span></label>
                                    <span class="toggle-label">Actif</span>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Clé publique</label>
                            <input type="password" name="cle_api" id="addCleApi" placeholder="Votre clé publique" autocomplete="off">
                        </div>
                        <div class="form-group">
                            <label>Clé Secrète</label>
                            <input type="password" name="cle_secret" id="addCleSecret" placeholder="Votre clé secrète" autocomplete="off">
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn-primary">
                                <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                Ajouter
                            </button>
                            <button type="reset" class="btn-secondary">Réinitialiser</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

</div>
</div>

<!-- EDIT MODAL -->
<div class="emodal-overlay" id="editModal">
    <div class="emodal">
        <div class="emodal-header">
            <div class="emodal-title">Modifier le moyen de paiement</div>
            <button class="emodal-close" onclick="closeEditModal()">
                <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="emodal-body" id="editModalBody">
            <div style="text-align:center;padding:30px;color:var(--text-3)">Chargement…</div>
        </div>
    </div>
</div>

<!-- FAB Ajouter (mobile) -->
<button class="fab-add" id="fabAdd" onclick="openAddModal()" title="Ajouter un moyen de paiement">
    <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
</button>

<!-- ADD MODAL (mobile) -->
<div class="add-modal-overlay" id="addModal">
    <div class="add-modal">
        <div class="add-modal-header">
            <div class="add-modal-title">Ajouter un moyen de paiement</div>
            <button class="add-modal-close" onclick="closeAddModal()">
                <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="add-modal-body">
            <form id="addFormModal">
                <div class="form-group">
                    <label>Nom du moyen de paiement *</label>
                    <input type="text" name="nom" id="addNomModal" placeholder="ex: Kkiapay, Fedapay…" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Mode *</label>
                        <select name="mode" id="addModeModal" required onchange="updateSandboxBox()">
                            <option value="">-- Sélectionner --</option>
                            <option value="Sandbox">Sandbox (Test)</option>
                            <option value="Live" selected>Live (Production)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Statut</label>
                        <div class="toggle-wrap" style="margin-top:8px">
                            <label class="toggle"><input type="checkbox" name="active" id="addActiveModal" checked><span class="toggle-slider"></span></label>
                            <span class="toggle-label">Actif</span>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Clé publique</label>
                    <input type="password" name="cle_api" id="addCleApiModal" placeholder="Votre clé publique" autocomplete="off">
                </div>
                <div class="form-group">
                    <label>Clé Secrète</label>
                    <input type="password" name="cle_secret" id="addCleSecretModal" placeholder="Votre clé secrète" autocomplete="off">
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-primary">
                        <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        Ajouter
                    </button>
                    <button type="button" class="btn-secondary" onclick="closeAddModal()">Annuler</button>
                </div>
            </form>
        </div>
    </div>
</div>
</div>
<?php adminFooterScripts(); ?>
<script type="application/json" id="methodsJson"><?= json_encode($paymentMethods, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?></script>
<script>
const BASE = '<?= BASE_PATH ?>';
const CSRF_TOKEN = <?= json_encode(csrfToken(), JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>;
let methodsData = <?= json_encode($paymentMethods, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>;
const sandboxNums = <?= json_encode($sandboxNumbers, JSON_HEX_TAG) ?>;
function esc(v) {
    return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
        return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
    });
}

/* Rafraîchit la liste, le compteur ET la boîte des numéros Sandbox, sans recharger la page. */
function phRefreshMethods() {
    return phLiveSwap(['#methodsWrap', '#methodsCount']).then(function (r) {
        try {
            var j = r && r.doc && r.doc.getElementById('methodsJson');
            if (j) methodsData = JSON.parse(j.textContent);
        } catch (e) {}
        updateSandboxBox();
    });
}

/* Les numéros de test s'affichent dès qu'un moyen enregistré est en Sandbox
   (ou qu'on choisit Sandbox dans un formulaire d'ajout) ; masqués sinon. */
function updateSandboxBox() {
    var hasSandbox = methodsData.some(function (m) { return m.mode && String(m.mode).toLowerCase() === 'sandbox'; });
    ['addMode', 'addModeModal'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el && el.value === 'Sandbox') hasSandbox = true;
    });
    var box = document.getElementById('sandboxInfoBox');
    if (box) box.style.display = hasSandbox ? '' : 'none';
}

function copyNumber(num, el) {
    navigator.clipboard.writeText(num).then(() => {
        showToast('Numéro copié : ' + num, 'success');
    }).catch(() => {
        showToast(num, 'success');
    });
}

// Add form
document.getElementById('addForm').addEventListener('submit', async e => {
    e.preventDefault();
    const btn = e.target.querySelector('[type=submit]');
    btn.disabled = true;
    const fd = new FormData(e.target);
    fd.append('active', document.getElementById('addActive').checked ? '1' : '0');
    fd.append('csrf_token', CSRF_TOKEN);
    try {
        const r = await fetch(`${BASE}/api/admin/payment_methods/create`, {method:'POST', body:fd});
        const d = await r.json();
        if (d.success || d.id) {
            showToast('Moyen de paiement ajouté', 'success');
            e.target.reset();
            phRefreshMethods();
        } else { showToast(d.message || d.error || 'Erreur', 'error'); }
    } catch { showToast('Erreur réseau', 'error'); }
    btn.disabled = false;
});
document.getElementById('addForm').addEventListener('reset', function () { setTimeout(updateSandboxBox, 0); });

function openEditModal(id) {
    const m = methodsData.find(x => x.id == id);
    if (!m) return;
    document.getElementById('editModalBody').innerHTML = `
        <form id="editForm">
            <input type="hidden" name="id" value="${m.id}">
            <div class="form-group">
                <label>Nom *</label>
                <input type="text" name="nom" value="${esc(m.nom)}" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Mode *</label>
                    <select name="mode" required>
                        <option value="Sandbox" ${String(m.mode).toLowerCase()==='sandbox'?'selected':''}>Sandbox (Test)</option>
                        <option value="Live" ${String(m.mode).toLowerCase()==='live'?'selected':''}>Live (Production)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Statut</label>
                    <div class="toggle-wrap" style="margin-top:8px">
                        <label class="toggle"><input type="checkbox" name="active" ${m.active?'checked':''}><span class="toggle-slider"></span></label>
                        <span class="toggle-label">Actif</span>
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label>Clé publique (laissez vide pour ne pas modifier)</label>
                <input type="password" name="cle_api" placeholder="••••••••" autocomplete="off">
            </div>
            <div class="form-group">
                <label>Clé Secrète (laissez vide pour ne pas modifier)</label>
                <input type="password" name="cle_secret" placeholder="••••••••" autocomplete="off">
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-primary">Enregistrer</button>
                <button type="button" class="btn-secondary" onclick="closeEditModal()">Annuler</button>
            </div>
        </form>`;
    document.getElementById('editForm').addEventListener('submit', async e => {
        e.preventDefault();
        const btn = e.target.querySelector('[type=submit]');
        btn.disabled = true;
        const fd = new FormData(e.target);
        fd.set('active', e.target.querySelector('[name=active]').checked ? '1' : '0');
        fd.set('id', m.id);
        fd.set('csrf_token', CSRF_TOKEN);
        try {
            const r = await fetch(`${BASE}/api/admin/payment_methods/update`, {method:'POST', body:fd});
            const d = await r.json();
            if (d.success || d.id) {
                showToast('Moyen de paiement mis à jour', 'success');
                closeEditModal();
                phRefreshMethods();
            } else { showToast(d.message || 'Erreur', 'error'); btn.disabled = false; }
        } catch { showToast('Erreur réseau', 'error'); btn.disabled = false; }
    });
    document.getElementById('editModal').classList.add('active');
}

function closeEditModal() { document.getElementById('editModal').classList.remove('active'); }
document.getElementById('editModal').addEventListener('click', e => { if(e.target===document.getElementById('editModal')) closeEditModal(); });
document.addEventListener('keydown', e => { if(e.key==='Escape') closeEditModal(); });

async function deleteMethod(id, name) {
    const ok = await customConfirm(`Supprimer le moyen de paiement "${name}" ?`, {title: 'Confirmer la suppression', okText: 'Supprimer'});
    if (!ok) return;
    const b = document.querySelector(`[onclick^="deleteMethod(${id},"]`), remettre = phOter(b && (b.closest('tr') || b.closest('.pm-card')));
    fetch(`${BASE}/api/admin/payment_methods/delete`, {
        method:'POST', headers:{'Content-Type':'application/json'},
        body: JSON.stringify({id, csrf_token: CSRF_TOKEN})
    }).then(r=>r.json()).then(d => {
        if (d.success) {
            showToast('Supprimé', 'success');
            methodsData = methodsData.filter(m => m.id != id);
            phRefreshMethods();
        } else { remettre(); showToast(d.message||'Erreur', 'error'); }
    }).catch(() => { remettre(); showToast('Erreur réseau', 'error'); });
}

function openAddModal() { document.getElementById('addModal').classList.add('active'); }
function closeAddModal() { document.getElementById('addModal').classList.remove('active'); }
document.getElementById('addModal').addEventListener('click', e => { if(e.target===document.getElementById('addModal')) closeAddModal(); });

document.getElementById('addFormModal').addEventListener('submit', async e => {
    e.preventDefault();
    const btn = e.target.querySelector('[type=submit]');
    btn.disabled = true;
    const fd = new FormData(e.target);
    fd.set('active', document.getElementById('addActiveModal').checked ? '1' : '0');
    fd.set('csrf_token', CSRF_TOKEN);
    try {
        const r = await fetch(`${BASE}/api/admin/payment_methods/create`, {method:'POST', body:fd});
        const d = await r.json();
        if (d.success || d.id) {
            showToast('Moyen de paiement ajouté', 'success');
            closeAddModal();
            e.target.reset();
            phRefreshMethods();
        } else { showToast(d.message || d.error || 'Erreur', 'error'); }
    } catch { showToast('Erreur réseau', 'error'); }
    btn.disabled = false;
});
</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
<script>
/* Champs de clé : bouton œil pour afficher / masquer la valeur saisie (y compris dans la fenêtre de modification, créée à la volée). */
(function () {
  var EYE = '<svg viewBox="0 0 24 24"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>';
  function enhance(root) {
    (root || document).querySelectorAll('input[name="cle_api"], input[name="cle_secret"]').forEach(function (i) {
      if (i.parentNode.classList.contains('pm-secret')) { return; }
      var w = document.createElement('div'); w.className = 'pm-secret';
      i.parentNode.insertBefore(w, i); w.appendChild(i);
      var b = document.createElement('button'); b.type = 'button'; b.className = 'pm-eye'; b.setAttribute('aria-label', 'Afficher la clé'); b.title = 'Afficher / masquer'; b.innerHTML = EYE;
      w.appendChild(b);
    });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.pm-eye'); if (!b) { return; }
    var i = b.parentNode.querySelector('input'), show = i.type === 'password';
    i.type = show ? 'text' : 'password'; b.classList.toggle('on', show); b.setAttribute('aria-label', show ? 'Masquer la clé' : 'Afficher la clé'); i.focus();
  });
  document.addEventListener('reset', function (e) { e.target.querySelectorAll('.pm-secret input').forEach(function (i) { i.type = 'password'; }); e.target.querySelectorAll('.pm-eye').forEach(function (b) { b.classList.remove('on'); }); });
  enhance();
  new MutationObserver(function () { enhance(); }).observe(document.body, { childList: true, subtree: true });
})();
</script><?php if ($phEmbed): ?>
<script>
(function () {
  var last = '';
  function annoncer() {
    var p = { active: document.querySelectorAll('#methodsWrap .status-badge.active').length, total: document.querySelectorAll('#methodsWrap tbody tr').length };
    var sig = p.active + '/' + p.total;
    if (sig !== last) { last = sig; parent.postMessage({ phPay: p }, location.origin); }
  }
  new MutationObserver(annoncer).observe(document.body, { childList: true, subtree: true });
  annoncer();
})();
</script>
<?php endif; ?>
</body>
</html>
