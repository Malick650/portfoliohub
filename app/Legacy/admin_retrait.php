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

    // ── D-060 : soldes calculés comme partout ailleurs (App\Support\Paiement\Soldes) : montants reçus des paiements
    // vérifiés auprès de Moneroo, moins les retraits réussis et en cours. ─────
    $soldes = \App\Support\Paiement\Soldes::parMode();
    foreach (['sandbox', 'live'] as $m) {
        $modeStats[$m] = [
            'revenue' => $soldes[$m]['recu'], 'paye' => $soldes[$m]['paye'], 'frais' => $soldes[$m]['frais'], 'nb' => $soldes[$m]['nb'],
            'non_verifies' => $soldes[$m]['non_verifies'], 'retire' => $soldes[$m]['retire'], 'attente' => $soldes[$m]['en_cours'],
            'nbAttente' => $soldes[$m]['nb_en_cours'], 'retirable' => $soldes[$m]['retirable'],
        ];
    }

    // ── Liste des retraits (historique) ─────────────────────────────
    $retraits = $pdo->query("SELECT * FROM retraits ORDER BY created_at DESC LIMIT 500")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($retraits as $i => &$r) {
        $r['mode']     = strtolower(trim($r['mode'] ?? ''));
        $r['date_fmt'] = \App\Support\Heure::date('d/m/Y H:i', \App\Support\Heure::base((string) $r['created_at']));
        $r['_idx']     = $i;
    }
    unset($r);

} catch (Exception $e) { $retraits = []; }

$soldeDisponible = [
    'sandbox' => (float)($modeStats['sandbox']['retirable'] ?? 0),
    'live'    => (float)($modeStats['live']['retirable'] ?? 0),
];

/** D-060 : contenu du volet « Détail » d'un retrait (même présentation que les transactions). */
$voletRetrait = function (array $r): array {
    $n = fn ($v) => \App\Support\Paiement\Devises::montant($v, $r['devise'] ?? '');
    $st = (string)($r['statut'] ?? 'pending');
    $lib = ['success' => 'Réussi', 'failed' => 'Échoué', 'processing' => 'En cours'][$st] ?? 'En attente';
    $brut = (string)($r['moneroo_statut'] ?? '');
    $sections = [
        ['titre' => 'Destinataire', 'lignes' => [
            ['Nom', (string)($r['destinataire_nom'] ?? ''), false], ['Numéro', (string)($r['destinataire_msisdn'] ?? ''), true],
            ['E-mail', (string)($r['destinataire_email'] ?? ''), false], ['Méthode', (string)($r['methode'] ?? ''), true],
        ]],
        ['titre' => 'Statut', 'lignes' => [
            ['Statut sur le site', $lib, false],
            ['Statut chez Moneroo', $brut !== '' ? \App\Support\Paiement\PaiementAffichage::statutMoneroo($brut) : (empty($r['moneroo_payout_id']) ? ($st === 'pending' ? 'Réponse non reçue, à vérifier' : 'Refusé avant création chez Moneroo') : 'Pas encore lu'), false],
            ['Motif', (string)($r['motif_echec'] ?? ''), false],
            ['Explication', $st === 'failed' ? \App\Support\Paiement\ErreursPasserelle::phrase((string)($r['motif_echec'] ?? '') . ' ' . (string)($r['erreur_technique'] ?? '')) : '', false],
            ['Erreur technique', (string)($r['erreur_technique'] ?? ''), true],
            ['Environnement', ($r['mode'] ?? '') === 'live' ? 'Live (réel)' : 'Sandbox (test)', false],
        ]],
        ['titre' => 'Dates', 'lignes' => [
            ['Demandé le', (string)($r['date_fmt'] ?? ''), false],
            ['Traité le', !empty($r['processed_at']) ? \App\Support\Heure::date('d/m/Y H:i', \App\Support\Heure::base((string) $r['processed_at'])) : '', false],
            ['Dernière vérification', !empty($r['verifie_le']) ? \App\Support\Heure::date('d/m/Y H:i', \App\Support\Heure::base((string) $r['verifie_le'])) : '', false],
        ]],
        ['titre' => 'Références', 'lignes' => [
            ['Référence Moneroo', (string)($r['moneroo_payout_id'] ?? ''), true], ['Référence interne', (string)($r['reference'] ?? ''), true],
            ['Description', (string)($r['description'] ?? ''), false], ['Initié par', (string)($r['admin_nom'] ?? ''), false],
            ['Adresse IP', (string)($r['ip_admin'] ?? ''), true],
        ]],
    ];
    foreach ($sections as &$sec) { $sec['lignes'] = array_values(array_filter($sec['lignes'], fn ($l) => trim((string)$l[1]) !== '')); }
    unset($sec);
    return ['titre' => 'Retrait #' . ($r['id'] ?? ''), 'montant' => $n($r['montant'] ?? 0), 'sous_montant' => '', 'statut' => $lib,
        'ton' => $st === 'success' ? 'ok' : ($st === 'failed' ? 'ko' : 'attente'), 'copier' => (string)(($r['moneroo_payout_id'] ?? '') ?: ($r['reference'] ?? '')),
        'sections' => array_values(array_filter($sections, fn ($x) => $x['lignes'] !== []))];
};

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
    'erreur_technique'    => $r['erreur_technique'] ?? '',
    'volet'               => $voletRetrait($r),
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

.rt-calcul{margin:0 0 10px;color:var(--text)}
/* ── STATS ────────────────────────────────────── */
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px}
@media(max-width:1200px){.stats-row{grid-template-columns:repeat(2,1fr)}}
@media(max-width:640px){.stats-row{grid-template-columns:1fr 1fr}}

/* ── TOOLBAR / NEW WITHDRAWAL BUTTON ─────────────── */
.toolbar{display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap;align-items:center}
.search-wrap{position:relative;flex:1;min-width:180px}
.search-wrap svg{position:absolute;left:11px;top:50%;transform:translateY(-50%);width:15px;height:15px;stroke:var(--text-3);fill:none;stroke-width:2;pointer-events:none}
.search-inp{width:100%;padding:9px 12px 9px 34px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.8125rem;color:var(--text);background:var(--surface);outline:none;transition:border-color .18s}
.search-inp:focus{border-color:var(--accent)}
.fsel{padding:9px 12px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.8125rem;color:var(--text);background:var(--surface);cursor:pointer;outline:none;flex-shrink:0}
.btn-new-retrait{display:inline-flex;align-items:center;gap:7px;padding:10px 18px;border-radius:var(--radius-sm);border:none;background:var(--grad);color:#fff;font-family:var(--font-body);font-size:.8125rem;font-weight:600;cursor:pointer;white-space:nowrap;box-shadow:0 1px 2px rgba(16,24,40,.08);transition:transform .15s}
.btn-new-retrait:hover{transform:none}
.btn-new-retrait svg{width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:2.4}

/* ── TABLE (desktop) ──────────────────────────── */
.table-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden}
.table-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch}
table.tx-table{width:100%;border-collapse:collapse;min-width:760px}
.tx-table th{padding:10px 14px;text-align:left;font-size:.8125rem;font-weight:600;color:var(--text-3);text-transform:none;letter-spacing:0;background:var(--bg);border-bottom:1px solid var(--border);white-space:nowrap}
.tx-table td{padding:11px 14px;border-bottom:1px solid var(--border);font-size:.8125rem;color:var(--text);vertical-align:middle}
.tx-table tr:last-child td{border-bottom:none}
.tx-table tr:hover td{background:rgba(23,61,255,.02)}
.amount{font-family:var(--font-display);font-size:.9375rem;font-weight:400;color:var(--text);white-space:nowrap}
.statut-pill{display:inline-flex;align-items:center;gap:4px;font-size:.8125rem;font-weight:600;padding:3px 10px;border-radius:8px}
.statut-pill.success{background:var(--success-soft);color:var(--success)}
.statut-pill.pending,.statut-pill.processing{background:var(--warning-soft);color:var(--warning)}
.statut-pill.failed{background:var(--danger-soft);color:var(--danger)}
.mode-badge{display:inline-flex;align-items:center;font-size:.8125rem;font-weight:600;padding:2px 9px;border-radius:8px;white-space:nowrap;margin-left:6px}
.mode-badge.sandbox{background:rgba(248,150,30,.12);color:#c2670a}
.mode-badge.live{background:rgba(6,214,160,.12);color:#059669}
.dest-cell{display:flex;flex-direction:column;gap:1px}
.dest-name{font-weight:600;font-size:.8125rem;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:150px}
.dest-sub{font-size:.8125rem;color:var(--text-3);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:150px}
.method-badge{font-size:.8125rem;font-weight:600;padding:2px 9px;border-radius:8px;background:var(--accent-soft);color:var(--accent-texte, var(--accent));white-space:nowrap}
.motif-echec-inline{display:block;font-size:.8125rem;color:var(--danger);margin-top:3px;max-width:220px;white-space:normal;line-height:1.3}
.empty-tx{text-align:center;padding:40px;color:var(--text-3);font-size:.8125rem}
.btn-detail{display:inline-flex;align-items:center;justify-content:center;gap:5px;padding:5px 12px;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:var(--bg);color:var(--text-2);font-family:var(--font-body);font-size:.8125rem;font-weight:600;cursor:pointer;transition:all .18s;white-space:nowrap}
.btn-detail:hover{border-color:var(--accent);color:var(--accent-texte, var(--accent));background:var(--accent-soft)}
.btn-detail svg{width:13px;height:13px;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}
.btn-detail.verify:hover{border-color:var(--warning);color:var(--warning);background:var(--warning-soft)}

/* ── MOBILE CARDS ─────────────────────────────── */
.mobile-list{display:none;flex-direction:column;gap:10px}
.m-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:14px}
.m-card-top{display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;gap:8px}
.m-card-mid{display:flex;align-items:center;justify-content:space-between;margin-bottom:8px}
.m-card-amount{font-family:var(--font-display);font-size:1.2rem;color:var(--text)}
.m-card-foot{display:flex;align-items:center;justify-content:space-between;margin-top:8px}
.m-card-date{font-size:.8125rem;color:var(--text-3)}
.m-card-btn{display:inline-flex;align-items:center;gap:5px;padding:6px 12px;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:var(--bg);color:var(--text-2);font-family:var(--font-body);font-size:.8125rem;font-weight:600;cursor:pointer}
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
.detail-lbl{font-size:.8125rem;font-weight:600;color:var(--text-3);text-transform:none;letter-spacing:0;margin-bottom:4px}
.detail-val{font-size:.8125rem;color:var(--text);font-weight:600;word-break:break-word}
.detail-val.mono{font-family:inherit;font-variant-numeric:tabular-nums;font-size:.8125rem}
.detail-val.muted{color:var(--text-3);font-weight:500}

/* Form (new withdrawal) */
.form-inp{padding:11px 13px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font:inherit;font-size:1rem;color:var(--text);background:var(--bg);outline:none;width:100%}
.form-inp:focus,.rt-form :is(.rt-montant,.rt-tel):focus-within,.rt-form select:focus{border-color:var(--accent);outline:none}
.rt-form,#rtBlocNouveau,#rtBlocGarde,.rt-numeros{grid-template-columns:minmax(0,1fr)}.rt-form>*,#rtBlocNouveau>*{min-width:0}
.rt-form{display:grid;gap:20px}.rt-form [hidden]{display:none!important}
.rt-form button{font:inherit;cursor:pointer}.rt-form button:focus-visible,.rt-garder input:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
.rt-tete{display:flex;justify-content:space-between;align-items:center;gap:12px}
.rt-petit{display:block;font-size:.8125rem;color:var(--text-3)}.rt-tete strong{font-size:1.35rem;color:var(--text);font-variant-numeric:tabular-nums}
.rt-mode{display:flex;background:var(--bg);border:1px solid var(--border);border-radius:10px;padding:3px}
.rt-mode button{border:0;background:none;color:var(--text-2);padding:7px 13px;border-radius:7px;font-size:.8125rem;font-weight:600}
.rt-mode button[aria-pressed=true]{background:var(--accent);color:#fff}
.rt-note{font-size:.8125rem;line-height:1.5;color:var(--text-3);margin:0}
.rt-titre{display:block;font-size:.8438rem;font-weight:600;color:var(--text);margin-bottom:8px}
.rt-montant{display:flex;align-items:baseline;gap:8px;border:1.5px solid var(--border);border-radius:12px;background:var(--bg);padding:10px 14px}
.rt-montant input{flex:1;min-width:0;border:0;background:none;outline:none;font:inherit;font-size:1.75rem;font-weight:600;color:var(--text);font-variant-numeric:tabular-nums;appearance:textfield;-moz-appearance:textfield}
.rt-montant input::-webkit-inner-spin-button{display:none}.rt-montant input[aria-invalid=true]{color:#c62828}.rt-montant span{color:var(--text-3);font-weight:600}
.rt-parts{display:flex;gap:8px;margin-top:8px}.rt-parts button{flex:1;min-height:38px;border:1px solid var(--border);border-radius:9px;background:var(--surface);color:var(--text-2);font-size:.8125rem;font-weight:600}
.rt-numeros{display:grid;gap:8px}
.rt-num{display:flex;align-items:center;border:1.5px solid var(--border);border-radius:12px;background:var(--surface)}
.rt-num.est{border-color:var(--accent);background:var(--accent-soft)}
.rt-num-c{flex:1;min-width:0;display:flex;align-items:center;gap:12px;padding:11px 12px;border:0;background:none;text-align:left;color:var(--text)}
.rt-num-t{min-width:0}.rt-num-t b{display:block;font-size:.9375rem;font-variant-numeric:tabular-nums}.rt-num-t small{display:block;font-size:.8125rem;color:var(--text-3)}
.rt-num-x{flex:none;min-width:44px;min-height:44px;border:0;background:none;color:var(--text-3);font-size:.8125rem;padding:0 10px}.rt-num-x.sur{color:#c62828;font-weight:600}
.rt-num-x svg{width:15px;height:15px;stroke:currentColor;stroke-width:2;fill:none}
.rt-logo{flex:none;display:grid;place-items:center;width:42px;height:42px;border-radius:12px;font-size:.8125rem;font-weight:600;letter-spacing:-.02em}
.rt-lien{justify-self:start;border:0;background:none;color:var(--accent-texte,var(--accent));font-size:.8438rem;font-weight:600;padding:8px 0}
.rt-ligne{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:8px}.rt-ligne .rt-titre{margin:0}
.rt-ligne select{border:1px solid var(--border);border-radius:9px;background:var(--surface);color:var(--text);font:inherit;font-size:.875rem;padding:7px 10px;max-width:60%}
.rt-reseaux{display:grid;grid-template-columns:repeat(auto-fill,minmax(98px,1fr));gap:8px}
.rt-res{display:grid;justify-items:center;gap:7px;padding:12px 6px;border:1.5px solid var(--border);border-radius:12px;background:var(--surface);color:var(--text);font-size:.8125rem!important;font-weight:600;line-height:1.25;text-align:center}
.rt-res.est{border-color:var(--accent);background:var(--accent-soft)}
#rtBlocNouveau{display:grid;gap:18px}#rtBlocGarde{display:grid;gap:14px}
.rt-tel{display:flex;align-items:center;border:1.5px solid var(--border);border-radius:12px;background:var(--bg);overflow:hidden}
.rt-tel span{padding:0 4px 0 14px;color:var(--text-2);font-weight:600}.rt-tel input{flex:1;min-width:0;border:0;background:none;outline:none;font:inherit;font-size:1.125rem;color:var(--text);padding:13px 12px 13px 6px;letter-spacing:.02em}
.rt-garder{display:flex;align-items:center;gap:10px;font-size:.875rem;color:var(--text);cursor:pointer}.rt-garder input{width:19px;height:19px;accent-color:var(--accent);flex:none}
.rt-deux{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.rt-erreur{margin:0;padding:11px 13px;border-radius:10px;background:rgba(198,40,40,.1);color:#c62828;font-size:.8438rem;line-height:1.45}
[data-theme=dark] .rt-erreur,html.dark .rt-erreur{color:#ff9d9d}
.rt-envoyer{justify-content:center;width:100%;min-height:50px;font-size:.9375rem!important}
.rt-envoyer:disabled{opacity:1!important;background:var(--bg)!important;color:var(--text-3)!important;border:1.5px solid var(--border)!important}
@media(max-width:420px){.rt-deux{grid-template-columns:minmax(0,1fr)}}
.btn-submit{padding:10px 20px;border-radius:var(--radius-sm);border:none;background:var(--grad);color:#fff;font-family:var(--font-body);font-size:.8125rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:7px}
.btn-submit:disabled{opacity:.6;cursor:not-allowed}
</style>
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/ph-tx-volet.css?v=<?= (int) @filemtime(public_path('css/ph-tx-volet.css')) ?>">
<script src="<?= BASE_PATH ?>/js/ph-tx-volet.js?v=<?= (int) @filemtime(public_path('js/ph-tx-volet.js')) ?>"></script>
</head>
<body>

<?php adminSidebar($activePage,$navItems ?? [],$adminInitials,$adminAvatar,$adminName,$adminEmail,$adminId,$totalNotifs); ?>

<div class="main">
<?php adminTopbar('Retrait','Administration &rsaquo; Retrait',$totalNotifs,$adminInitials,$adminAvatar,$adminName,true); ?>

<div class="content">

    <?= \App\Support\Paiement\Devises::script() ?>
    <?php require app_path('Legacy/admin__soldes.php'); ?>

    <!-- STATS -->
    <div class="ph-devise-ligne"><h2 class="rt-calcul">Calculé par le site</h2><div><?php include app_path('Legacy/admin__choix_devise.php'); ?></div></div>
    <div class="stats-row">
        <div class="scard ph-kpi ph-ok">
            <div class="scard-content"><div class="scard-val ph-v" id="statRevenue">0</div><div class="scard-lbl ph-l" title="Montants des achats crédités par Moneroo (paiements réussis et vérifiés), hors frais payés par les clients">Montants reçus</div></div>
        </div>
        <div class="scard ph-kpi ph-ok">
            <div class="scard-content"><div class="scard-val ph-v" id="statRetire">0</div><div class="scard-lbl ph-l">Retrait effectué</div></div>
        </div>
        <div class="scard ph-kpi ph-ok">
            <div class="scard-content"><div class="scard-val ph-v green" id="statSolde">0</div><div class="scard-lbl ph-l">Retirable d’après nos paiements</div></div>
        </div>
        <div class="scard ph-kpi ph-ok">
            <div class="scard-content"><div class="scard-val ph-v orange" id="statAttente">0</div><div class="scard-lbl ph-l">En attente (<span id="statAttenteNb">0</span>)</div></div>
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
        <span class="tx-count" id="rtCount" style="font-size:.8125rem;color:var(--text-3);font-weight:600;white-space:nowrap"><?= $nbTotal ?> retrait<?= $nbTotal>1?'s':'' ?></span>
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
                    <tr class="tx-row" tabindex="0" data-tx-idx="<?= $r['_idx'] ?>"
                        data-idx="<?= $r['_idx'] ?>"
                        data-search="<?= strtolower(htmlspecialchars(($r['reference']??'').($r['destinataire_nom']??'').($r['destinataire_msisdn']??'').($r['methode']??''))) ?>"
                        data-statut="<?= htmlspecialchars($r['statut']) ?>"
                        data-mode="<?= htmlspecialchars($r['mode']) ?>"
                        data-montant="<?= (float)($r['montant']??0) ?>">
                        <td class="mono" style="font-size:.8125rem;color:var(--text-3)"><?= htmlspecialchars($r['reference']) ?></td>
                        <td><span class="amount"><?= htmlspecialchars(\App\Support\Paiement\Devises::montant($r['montant'], $r['devise'])) ?></span></td>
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
                            <?php if (!empty($r['motif_echec']) && ($r['statut'] === 'failed' || empty($r['moneroo_payout_id']))): ?>
                                <span class="motif-echec-inline"><?= htmlspecialchars($r['motif_echec']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td style="white-space:nowrap;font-size:.8125rem;color:var(--text-3)"><?= htmlspecialchars($r['date_fmt']) ?></td>
                        <td>
<div style="display:flex;gap:6px;flex-wrap:nowrap;align-items:center">
                            <button class="btn-detail" onclick="openDetail(<?= $r['_idx'] ?>)">
                                Détail
                                <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                            </button>
                            <?php if (in_array($r['statut'], ['pending','processing'], true)): ?>
                            <button class="btn-detail verify" onclick="verifyRetrait(<?= $r['id'] ?>, this)">
                                <svg viewBox="0 0 24 24"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 11-2.12-9.36L23 10"/></svg>
                                Vérifier
                            </button>
                            <?php endif; ?>
                        </div>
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
        <div class="m-card tx-row" tabindex="0" data-tx-idx="<?= $r['_idx'] ?>"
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
                <div class="m-card-amount"><?= htmlspecialchars(\App\Support\Paiement\Devises::montant($r['montant'], $r['devise'])) ?></div>
                <?php if ($r['mode'] === 'sandbox'): ?><span class="mode-badge sandbox">Sandbox</span>
                <?php elseif ($r['mode'] === 'live'): ?><span class="mode-badge live">Live</span>
                <?php endif; ?>
            </div>
            <?php if (!empty($r['motif_echec']) && ($r['statut'] === 'failed' || empty($r['moneroo_payout_id']))): ?>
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
                    <button class="m-card-btn" onclick="openDetail(<?= $r['_idx'] ?>)">Détail</button>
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
            <form id="retraitForm" class="rt-form" autocomplete="off" novalidate>
                <div class="rt-tete">
                    <div><span class="rt-petit">Solde à retirer</span><strong id="rtSolde">0 FCFA</strong></div>
                    <div class="rt-mode" id="rtMode" role="group" aria-label="Argent réel ou essai">
                        <button type="button" data-mode="live" aria-pressed="true">Réel</button><button type="button" data-mode="sandbox" aria-pressed="false">Essai</button>
                    </div>
                </div>
                <p class="rt-note" id="rtModeNote" hidden>Mode essai : aucun argent n'est envoyé.</p>

                <div class="rt-champ">
                    <label class="rt-titre" for="rtMontant">Montant</label>
                    <div class="rt-montant"><input type="number" inputmode="decimal" min="0" step="any" id="rtMontant" placeholder="0"><span id="rtUnite">FCFA</span></div>
                    <p class="rt-note" id="rtEnvoi" aria-live="polite" hidden></p>
                    <?php $phDevId = 'rtDevise'; include app_path('Legacy/admin__choix_devise.php'); unset($phDevId); ?>
                    <div class="rt-parts"><button type="button" data-part="25">25 %</button><button type="button" data-part="50">La moitié</button><button type="button" data-part="100">Tout</button></div>
                </div>

                <div class="rt-champ" id="rtBlocNumeros" hidden>
                    <span class="rt-titre">Vers quel numéro ?</span>
                    <div id="rtNumeros" class="rt-numeros"></div>
                </div>

                <div id="rtBlocNouveau" hidden>
                    <div class="rt-champ">
                        <div class="rt-ligne"><span class="rt-titre">Réseau</span>
                            <select id="rtPays" aria-label="Pays"><?php foreach (\App\Support\Paiement\ReseauxRetrait::tous() as $rtc => $rtp): ?><option value="<?= $rtc ?>"><?= htmlspecialchars($rtp['nom']) ?></option><?php endforeach; ?></select></div>
                        <div class="rt-reseaux" id="rtReseaux" role="radiogroup" aria-label="Réseau"></div>
                    </div>
                    <div class="rt-champ">
                        <label class="rt-titre" for="rtMsisdn">Numéro</label>
                        <div class="rt-tel"><span id="rtIndicatif">+229</span><input type="tel" inputmode="tel" id="rtMsisdn" autocomplete="off"></div>
                    </div>
                    <div id="rtBlocGarde">
                        <label class="rt-garder"><input type="checkbox" id="rtGarder" checked><span>Enregistrer ce numéro pour la prochaine fois</span></label>
                        <div class="rt-deux">
                            <div class="rt-champ"><label class="rt-titre" for="rtNom">Nom du titulaire</label><input class="form-inp" id="rtNom" maxlength="60" placeholder="<?= htmlspecialchars((string) $adminName) ?>"></div>
                            <div class="rt-champ"><label class="rt-titre" for="rtMdp">Votre mot de passe</label><input class="form-inp" type="password" id="rtMdp" autocomplete="current-password"></div>
                        </div>
                        <p class="rt-note">Demandé une seule fois par numéro, pour que personne d'autre ne puisse détourner un retrait.</p>
                    </div>
                </div>

                <p class="rt-erreur" id="rtErreur" role="alert" hidden></p>
                <button type="submit" class="btn-submit rt-envoyer" id="rtSubmitBtn">Indiquez le montant</button>
            </form>
        </div>
    </div>
</div>

<?php adminFooterScripts(); ?>
<script>
const RT_DATA = <?= $retraitsJson ?>;
const MODE_STATS = <?= json_encode($modeStats, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>;
const SOLDE_DISPONIBLE = <?= json_encode($soldeDisponible, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>;
const CSRF_TOKEN = <?= json_encode(csrfToken()) ?>;

function fmtMontant(n) {
    return phArgent(n);
}
function escHtml(s) {
    if (!s && s!==0) return '';
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ── Interrupteur Sandbox / Live de l'en-tête (état partagé avec le Tableau de bord / Historique paiements) ──
const REV_MODE_STORAGE_KEY = 'ph_admin_rev_mode';
let currentRevMode = 'live';
// Mise à jour sur place : tableau, liste mobile, compteurs et soldes (sans rechargement).
document.addEventListener('ph:devise', function () { applyRevMode(currentRevMode, false); phRefreshRetraits(); });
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

    filterRt();
    window.PH_SOLDES_MODE = currentRevMode;
    if (window.phSoldesMode) phSoldesMode(currentRevMode);
    if (save !== false) { try { localStorage.setItem(REV_MODE_STORAGE_KEY, currentRevMode); } catch(e){} }
}
function setRevMode(mode) { applyRevMode(mode, true); }
(function initRevMode(){
    let saved = phModeGarde();   // dernier choix fait sur cet appareil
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

function rtDemander() {
    return new Promise(function (ok) {
        const f = document.createElement('dialog');
        f.setAttribute('aria-labelledby', 'rtDemT');
        f.style.cssText = 'margin:auto;border:1px solid var(--border);border-radius:12px;padding:24px;max-width:420px;width:calc(100% - 32px);background:var(--surface);color:var(--text)';
        f.innerHTML = '<h2 id="rtDemT" style="margin:0 0 10px;font-size:1.0625rem;font-weight:600">Ce retrait est-il parti ?</h2><p style="margin:0 0 18px;line-height:1.6;color:var(--text-2)">Moneroo n’avait pas répondu. Ouvrez votre compte Moneroo et cherchez ce retrait. S’il y est, ne faites rien : la liste se mettra à jour. S’il n’y est pas, le montant redevient disponible.</p>'
            + '<div style="display:flex;gap:10px;flex-wrap:wrap"><button type="button" data-n style="flex:1;min-height:44px;border:0;border-radius:8px;background:#173dff;color:#fff;font-family:inherit;font-weight:600;font-size:.875rem;cursor:pointer">Il n’y est pas</button><button type="button" data-o class="btn-detail" style="flex:1;min-height:44px">Je ne sais pas encore</button></div>';
        const fin = v => { f.close(); f.remove(); ok(v); };
        f.querySelector('[data-n]').onclick = () => fin(true); f.querySelector('[data-o]').onclick = () => fin(false);
        f.addEventListener('cancel', e => { e.preventDefault(); fin(false); });
        document.body.appendChild(f); f.showModal();
        f.style.boxShadow = '0 0 0 100vmax rgba(0,0,0,.6)';   // fond assombri
    });
}

async function verifyRetrait(id, btn, pasParti) {
    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.textContent = 'Vérification…';
    try {
        const r = await fetch('<?= BASE_PATH ?>/api/admin/retraits/verify', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({id: id, csrf_token: CSRF_TOKEN, pas_parti: pasParti === true}),
        });
        const d = await r.json();
        if (d.sans_reponse) {   // Moneroo n'a pas répondu à l'envoi (D-096) : seul un regard sur Moneroo tranche
            btn.disabled = false; btn.innerHTML = originalHtml;
            if (await rtDemander()) verifyRetrait(id, btn, true);
            return;
        }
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
            showToast((d.message || 'Erreur de vérification') + (d.technique && (d.message || '').indexOf(d.technique) < 0 ? ' — ' + d.technique : ''), 'error');
            if (d.technique) console.error('[Retrait] ' + d.technique);
            btn.disabled = false;
            btn.innerHTML = originalHtml;
        }
    } catch (err) {
        showToast('Erreur réseau', 'error');
        btn.disabled = false;
        btn.innerHTML = originalHtml;
    }
}

// ── D-060 : détail d'un retrait dans le volet latéral commun (comme les transactions et les offres d'emploi) ──
function openDetail(idx) { const r = RT_DATA[idx]; if (r && window.PHTxVolet) PHTxVolet.ouvrir(r.volet); }
function closeDetail() { if (window.PHTxVolet) PHTxVolet.fermer(); }
if (window.PHTxVolet) PHTxVolet.brancher(function (idx) { const r = RT_DATA[idx]; return r ? r.volet : null; });

// ── D-060 : suivi automatique des retraits en attente (toutes les 20 s, page visible) : Moneroo est relu côté serveur ──
(function () {
  let enCours = false;
  function suivre() {
    if (enCours || document.hidden) return;
    const ids = RT_DATA.filter(r => (r.statut === 'pending' || r.statut === 'processing') && r.moneroo_payout_id).map(r => r.id).slice(0, 5);
    if (!ids.length) return;
    enCours = true;
    Promise.all(ids.map(id => fetch('<?= BASE_PATH ?>/api/admin/retraits/verify', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({id: id, csrf_token: CSRF_TOKEN}) })
      .then(r => r.json()).catch(() => null)))
      .then(res => { if (res.some(d => d && d.success && d.statut !== 'pending')) phRefreshRetraits(); })
      .then(() => { enCours = false; }, () => { enCours = false; });
  }
  setInterval(suivre, 20000);
  setTimeout(suivre, 3000);
})();

document.addEventListener('keydown', e => { if(e.key==='Escape'){ closeNewRetrait(); } });
</script>
<script>window.PH_RETRAIT = <?= json_encode(['pays' => \App\Support\Paiement\ReseauxRetrait::tous(), 'essai' => \App\Support\Paiement\ReseauxRetrait::ESSAI,
    'numeros' => \App\Services\Payment\NumerosRetrait::liste((int) $adminId), 'jeton' => csrf_token(), 'base' => BASE_PATH], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="<?= BASE_PATH ?>/js/ph-retrait.js?v=<?= (int) @filemtime(public_path('js/ph-retrait.js')) ?>"></script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>
