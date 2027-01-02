<?php

$pageTitle  = 'Moyens de paiement';
$activePage = 'payment-methods';
require_once app_path('Legacy/admin_layout.php');

// ── Vérification accès ──────────────────────────────────────
requireAdminPerm('payment-methods');

$paymentMethods = [];
try {
    $paymentMethods = \Illuminate\Support\Facades\DB::table('moyens_paiements')->orderByDesc('active')->orderBy('id')->get()
        ->map(fn ($m) => \App\Services\Payment\MoyensAdmin::etat($m))->all();   // jamais une clé, seulement « en place » ou non
} catch (Exception $e) {
    report($e);
}
$pmAjoutables = array_diff_key(\App\Services\Payment\Passerelles::NOMS, array_flip(array_column($paymentMethods, 'passerelle')));
$pmActif = current(array_filter($paymentMethods, fn ($m) => $m['active'])) ?: null;
$pmWebhook = url('/webhooks/fedapay');

// Numéros d'essai, montrés tant qu'un moyen est en mode essai.
$sandboxNumbers = [
    'KKiaPay' => ['number' => '0197000000', 'desc' => 'Paiement d’essai réussi'],
    'FedaPay' => ['number' => '64000001', 'desc' => 'Paiement d’essai réussi'],
];
$hasSandbox = (bool) array_filter($paymentMethods, fn ($m) => $m['mode'] === 'Sandbox');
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
.pm-grid{display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;margin-bottom:1.25rem}
.card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden}
.card-header{padding:1rem 1.25rem;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:.625rem}
.card-header-icon{width:2.125rem;height:2.125rem;border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:center;flex-shrink:0}
.card-header-icon svg{width:1.0625rem;height:1.0625rem;stroke:currentColor;fill:none;stroke-width:2}
.card-header-icon.blue{background:var(--accent-soft);color:var(--accent-texte, var(--accent))}
.card-header-icon.green{background:var(--success-soft);color:var(--success)}
.card-header-icon.orange{background:var(--warning-soft);color:var(--warning)}
.card-title{font-family:var(--font-display);font-size:.875rem;font-weight:600;color:var(--text)}
.card-sub{font-size:.875rem;color:var(--text-3);margin-top:1px}
.card-body{padding:1rem 1.25rem}

/* Methods table */
.table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch}
table{width:100%;border-collapse:collapse;min-width:25rem}
th{padding:.625rem .875rem;text-align:left;font-size:.875rem;font-weight:600;color:var(--text-3);text-transform:none;letter-spacing:0;background:var(--bg);border-bottom:1px solid var(--border);white-space:nowrap}
td{padding:.6875rem .875rem;border-bottom:1px solid var(--border);font-size:.875rem;vertical-align:middle}
tr:last-child td{border-bottom:none}
tr:hover td{background:rgba(23,61,255,.02)}
.method-name{font-weight:600;color:var(--text)}
.mode-badge{display:inline-flex;align-items:center;gap:.3125rem;font-size:.875rem;font-weight:600;padding:.1875rem .625rem;border-radius:.5rem}
.mode-badge.sandbox{background:var(--warning-soft);color:var(--warning)}
.mode-badge.live{background:var(--success-soft);color:var(--success)}
.status-badge{display:inline-flex;align-items:center;gap:.25rem;font-size:.875rem;font-weight:600;padding:.1875rem .5625rem;border-radius:.5rem}
.status-badge.active{background:var(--success-soft);color:var(--success)}
.status-badge.inactive{background:var(--danger-soft);color:var(--danger)}
.action-btns{display:flex;gap:.375rem}
.abtn{display:inline-flex;align-items:center;gap:.3125rem;padding:.375rem .75rem;border-radius:var(--radius-sm);font-size:.875rem;font-weight:600;border:1.5px solid var(--border);background:var(--bg);color:var(--text-2);cursor:pointer;transition:all .18s}
.abtn:hover{border-color:var(--accent);color:var(--accent-texte, var(--accent));background:var(--accent-soft)}
.abtn.danger:hover{border-color:var(--danger);color:var(--danger);background:var(--danger-soft)}
.abtn svg{width:.75rem;height:.75rem;stroke:currentColor;fill:none;stroke-width:2}
.empty-methods{text-align:center;padding:1.875rem;color:var(--text-3);font-size:.875rem}

/* Form */
.form-group{margin-bottom:1rem}
.form-group label{display:block;font-size:.875rem;font-weight:600;color:var(--text-2);margin-bottom:.375rem}
.form-group input,.form-group select,.form-group textarea{width:100%;padding:.5625rem .75rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;color:var(--text);background:var(--surface);transition:border-color .18s;outline:none}
.form-group input:focus,.form-group select:focus{border-color:var(--accent)}
.form-group input[type=password]{font-family:inherit;font-variant-numeric:tabular-nums}
/* Œil afficher / masquer sur les champs de clé (ajouté automatiquement, formulaires d'ajout et de modification) */
.pm-secret{position:relative}
.pm-secret input{padding-right:2.625rem!important;font-family:inherit;font-variant-numeric:tabular-nums}
.pm-eye{position:absolute;right:.25rem;top:50%;transform:translateY(-50%);width:2.125rem;height:2rem;display:flex;align-items:center;justify-content:center;border:0;border-radius:.375rem;background:none;color:var(--text-3);cursor:pointer}
.pm-eye:hover{color:var(--accent-texte, var(--accent));background:var(--bg)}
.pm-eye svg{width:1.0625rem;height:1.0625rem;stroke:currentColor;fill:none;stroke-width:2}
.pm-eye.on{color:var(--accent-texte, var(--accent))}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:.875rem}
.toggle-wrap{display:flex;align-items:center;gap:.625rem}
.toggle{position:relative;width:2.625rem;height:1.5rem;flex-shrink:0}
.toggle input{opacity:0;width:0;height:0}
.toggle-slider{position:absolute;inset:0;background:var(--border);border-radius:3.125rem;cursor:pointer;transition:.3s}
.toggle-slider::before{content:'';position:absolute;width:1.125rem;height:1.125rem;left:.1875rem;top:.1875rem;background:#fff;border-radius:50%;transition:.3s;box-shadow:0 2px 4px rgba(0,0,0,.2)}
.toggle input:checked+.toggle-slider{background:var(--accent)}
.toggle input:checked+.toggle-slider::before{transform:translateX(18px)}
.toggle-label{font-size:.875rem;font-weight:600;color:var(--text)}
.btn-primary{display:inline-flex;align-items:center;gap:.4375rem;padding:.625rem 1.25rem;background:var(--accent);color:#fff;border:none;border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;font-weight:600;cursor:pointer;transition:background .18s}
.btn-primary:hover{background:#3250d4}
.btn-primary svg{width:.9375rem;height:.9375rem;stroke:currentColor;fill:none;stroke-width:2.5}
.btn-secondary{display:inline-flex;align-items:center;gap:.4375rem;padding:.625rem 1.125rem;background:var(--bg);color:var(--text-2);border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;font-weight:600;cursor:pointer;transition:all .18s}
.btn-secondary:hover{border-color:var(--accent);color:var(--accent-texte, var(--accent))}
.form-actions{display:flex;gap:.625rem;margin-top:1.25rem;flex-wrap:wrap}

/* Sandbox info box */
.sandbox-info{background:rgba(248,150,30,.07);border:1px solid rgba(248,150,30,.25);border-radius:var(--radius);padding:1rem 1.25rem;margin-bottom:1.25rem}
.sandbox-info-header{display:flex;align-items:center;gap:.625rem;margin-bottom:.875rem}
.sandbox-info-header svg{width:1.25rem;height:1.25rem;stroke:var(--warning);fill:none;stroke-width:2;flex-shrink:0}
.sandbox-info-title{font-family:var(--font-display);font-size:.875rem;font-weight:600;color:var(--warning)}
.sandbox-info-sub{font-size:.875rem;color:var(--text-3);margin-top:1px}
.sandbox-numbers{display:grid;grid-template-columns:repeat(auto-fill,minmax(15rem,1fr));gap:.75rem}
.sandbox-number-card{background:var(--surface);border:1px solid rgba(248,150,30,.2);border-radius:var(--radius);padding:1.25rem;transition:all .25s}
.sandbox-number-card:hover{transform:none;box-shadow:0 4px 24px rgba(248,150,30,.15)}
.sn-provider{font-size:.875rem;font-weight:600;text-transform:none;letter-spacing:0;color:var(--text-3);margin-bottom:.4375rem}
.sn-number{font-family:var(--font-display);font-size:2rem;font-weight:400;color:var(--text);letter-spacing:1px;margin-bottom:.25rem;cursor:pointer;transition:color .18s;line-height:1}
.sn-number:hover{color:var(--warning)}
.sn-desc{font-size:.875rem;color:var(--text-3)}
.sn-copy{display:inline-flex;align-items:center;gap:.3125rem;font-size:.875rem;font-weight:600;padding:.25rem .625rem;border-radius:.5rem;background:var(--warning-soft);color:var(--warning);cursor:pointer;border:none;margin-top:.5rem;font-family:var(--font-body);transition:all .18s}
.sn-copy:hover{background:var(--warning);color:#fff}

/* Edit modal */
.emodal-overlay{display:none;position:fixed;inset:0;background:rgba(10,14,36,.65);backdrop-filter:blur(5px);z-index:9998;align-items:center;justify-content:center;padding:1rem}
.emodal-overlay.active{display:flex;animation:fadeInM .2s ease}
.emodal{background:var(--surface);border-radius:1.125rem;width:100%;max-width:30rem;max-height:90vh;overflow-y:auto;box-shadow:0 24px 80px rgba(0,0,0,.25);animation:popUpM .25s ease}
@keyframes popUpM{from{transform:scale(.92);opacity:0}to{transform:scale(1);opacity:1}}
.emodal-header{padding:1.125rem 1.375rem .875rem;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;background:var(--surface);z-index:1}
.emodal-title{font-family:var(--font-display);font-size:.9375rem;font-weight:600;color:var(--text)}
.emodal-close{width:2rem;height:2rem;border-radius:var(--radius-sm);background:var(--bg);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;cursor:pointer;color:var(--text-2);transition:all .18s}
.emodal-close:hover{background:var(--danger-soft);color:var(--danger)}
.emodal-close svg{width:.9375rem;height:.9375rem;stroke:currentColor;fill:none;stroke-width:2.5}
.emodal-body{padding:1.125rem 1.375rem}

/* Bouton Ajouter flottant pour mobile */
.fab-add{display:none;position:fixed;bottom:1.5rem;right:1.5rem;z-index:9000;width:3.25rem;height:3.25rem;border-radius:50%;background:var(--accent);color:#fff;border:none;box-shadow:0 1px 2px rgba(16,24,40,.08);cursor:pointer;align-items:center;justify-content:center;transition:transform .18s}
.fab-add:hover{transform:scale(1.08)}
.fab-add svg{width:1.5rem;height:1.5rem;stroke:#fff;fill:none;stroke-width:2.5}
/* Add modal */
.add-modal-overlay{display:none;position:fixed;inset:0;background:rgba(10,14,36,.65);backdrop-filter:blur(5px);z-index:9998;align-items:center;justify-content:center;padding:1rem}
.add-modal-overlay.active{display:flex;animation:fadeInM .2s ease}
.add-modal{background:var(--surface);border-radius:1.125rem;width:100%;max-width:32.5rem;max-height:90vh;overflow-y:auto;box-shadow:0 24px 80px rgba(0,0,0,.25);animation:popUpM .25s ease}
.add-modal-header{padding:1.125rem 1.375rem .875rem;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;background:var(--surface);z-index:1}
.add-modal-title{font-family:var(--font-display);font-size:.9375rem;font-weight:600;color:var(--text)}
.add-modal-close{width:2rem;height:2rem;border-radius:var(--radius-sm);background:var(--bg);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;cursor:pointer;color:var(--text-2);transition:all .18s}
.add-modal-close:hover{background:var(--danger-soft);color:var(--danger)}
.add-modal-close svg{width:.9375rem;height:.9375rem;stroke:currentColor;fill:none;stroke-width:2.5}
.add-modal-body{padding:1.125rem 1.375rem}
/* Table responsive: buttons don't overflow */
.action-btns{display:flex;gap:.375rem;flex-wrap:wrap}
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
    th:nth-child(4),td:nth-child(4){padding-left:.375rem!important;padding-right:.375rem!important}
}
@media(max-width:600px){
    .form-row{grid-template-columns:1fr}
    .sandbox-numbers{grid-template-columns:1fr}
    /* Reduce padding on mobile table */
    th{padding:.5rem .625rem;font-size:.875rem}
    td{padding:.5rem .625rem;font-size:.875rem}
    .mode-badge,.status-badge{font-size:.875rem;padding:.125rem .4375rem}
    .abtn{padding:.3125rem .5rem;font-size:.875rem}
    .abtn span{display:none}
    .abtn svg{width:.875rem!important;height:.875rem!important}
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
    html body #methodsWrap tr{display:flex;flex-wrap:wrap;align-items:center;gap:.5rem;padding:.875rem;border-bottom:1px solid var(--border)}
    html body #methodsWrap tr:last-child{border-bottom:0}
    html body #methodsWrap td{display:block;padding:0!important;border:0;background:none}
    html body #methodsWrap td:first-child{flex:1 1 0;min-width:0;overflow-wrap:anywhere;font-size:.875rem}
    html body #methodsWrap td:last-child{flex:0 0 100%;margin-top:.25rem}
    html body #methodsWrap .action-btns{display:grid;grid-template-columns:1fr 1fr;gap:.5rem}
    html body #methodsWrap .abtn{justify-content:center;min-height:2.5rem;font-size:.875rem}
}
/* D-146 : qui encaisse, cartes des passerelles, formulaire */
.pq-liste{display:grid;gap:.875rem;max-width:53.75rem}
.pq-carte{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:1rem}
.pq-carte.on{border-color:var(--success)}
.pq-tete{display:grid;grid-template-columns:2rem minmax(0,1fr) auto auto;align-items:center;gap:.75rem 1rem}
.pq-tete img{width:2rem;height:2rem;object-fit:contain;border-radius:.5rem}
.pq-nom{display:block;font-size:.90625rem;line-height:1.35;font-weight:600;color:var(--text);overflow-wrap:anywhere}
.pq-cle{display:block;font-size:.875rem;line-height:1.5;color:var(--text-3);white-space:nowrap;font-variant-numeric:tabular-nums}
.pq-etats{display:flex;flex-wrap:wrap;gap:.5rem;justify-content:flex-end}
.pq-etat{font-size:.875rem;font-weight:600;padding:.25rem .625rem;border-radius:.5rem;background:var(--bg);color:var(--text-2);white-space:nowrap}
.pq-carte.on .pq-etat{background:var(--success-soft);color:var(--success)}
.pq-etat.essai{background:var(--warning-soft)!important;color:var(--warning)!important}
.pq-cles{list-style:none;margin:1rem 0 0;padding:.875rem 0 0;border-top:1px solid var(--border);display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,17rem),1fr));gap:.5rem 2rem;font-size:.875rem;color:var(--text-2)}
.pq-cles li{display:flex;justify-content:space-between;align-items:baseline;gap:1rem}
.pq-cles b,.pq-cles span{text-align:right;font-weight:600}
.pq-cles b{color:var(--text);white-space:nowrap;font-variant-numeric:tabular-nums}
.pq-cles .non{color:var(--warning)}
.pq-actions{display:flex;flex-wrap:wrap;gap:.5rem;justify-content:flex-end}
.pq-actions .btn-primary,.pq-actions .btn-secondary,.pq-actions .pq-sup{min-height:2.25rem;flex:0 1 auto;width:auto;padding:.4375rem .875rem;font-size:.875rem;justify-content:center}
.pq-sup{border:1.5px solid var(--border);background:none;color:var(--danger);border-radius:var(--radius-sm);font-weight:600;cursor:pointer;font-family:inherit}
.pq-titre{display:flex;align-items:center;gap:.75rem;font-size:1.0625rem}
.pq-titre img{width:2.25rem;height:2.25rem;object-fit:contain;border-radius:.5rem}
.pq-vide{color:var(--text-2);line-height:1.6;margin:0}
.pq-form label{display:block;font-size:.9375rem;font-weight:600;color:var(--text);margin:0 0 .375rem}
.pq-form .pq-champ{margin-bottom:1.125rem}
.pq-form small{display:block;font-size:.875rem;line-height:1.5;color:var(--text-2);margin-top:.375rem}
.pq-form input[type=text],.pq-form input[type=password],.pq-form select{width:100%;min-height:2.75rem;font-size:1rem}
.pq-oui{display:flex!important;gap:.625rem;align-items:flex-start;font-weight:500!important;line-height:1.5}
.pq-oui input{width:1.25rem;height:1.25rem;flex-shrink:0;margin-top:1px}
.pq-adresse{display:flex;gap:.5rem;align-items:stretch}
.pq-adresse code{flex:1;min-width:0;overflow-wrap:anywhere;padding:.625rem .75rem;background:var(--bg);border-radius:var(--radius-sm);font-size:.875rem;color:var(--text)}
.pq-adresse button{flex-shrink:0;min-height:2.75rem;width:auto}
.pq-err{color:var(--danger);font-size:.9375rem;line-height:1.5;margin:0 0 .875rem}
.pq-form [hidden]{display:none!important}
@media(max-width:760px){.pq-tete{grid-template-columns:2rem minmax(0,1fr) auto}.pq-actions{grid-column:1/-1;justify-content:flex-start}}
@media(max-width:600px){.pq-etats{grid-column:1/-1;justify-content:flex-start}
.pq-actions{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,8rem),1fr))}.pq-actions>*{width:100%!important}
.pq-actions .btn-primary{grid-column:1/-1}.pq-actions .btn-primary,.pq-actions .btn-secondary,.pq-actions .pq-sup{min-height:2.75rem}
html body .emodal-overlay#editModal{padding:0!important;align-items:stretch}
html body #editModal .emodal{width:100%!important;max-width:none!important;height:100dvh!important;max-height:none!important;border:0!important;border-radius:0!important}}
.sandbox-info{max-width:53.75rem;margin-top:1.25rem}.sandbox-info{padding:.875rem 1rem}.sandbox-info-header{margin-bottom:.75rem}
.sandbox-info .sandbox-number-card{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:.125rem .75rem;padding:.625rem .75rem}
.sandbox-info .sn-provider{margin:0}.sandbox-info .sn-number{grid-column:1;margin:0;font-family:inherit;font-size:.90625rem;font-weight:600;line-height:1.4;letter-spacing:0;font-variant-numeric:tabular-nums}.sandbox-info .sn-desc{grid-column:1}
.sandbox-info .sn-copy{grid-column:2;grid-row:1/4;margin:0;min-height:2.25rem}.sandbox-info .sn-copy svg{fill:none;stroke:currentColor;stroke-width:2}
</style>
<?php $phEmbed = ($_GET['embed'] ?? '') === '1'; /* affichée dans l'onglet « Moyens de paiement » de la page API : sans menu ni barre du haut */ ?>
<?php if ($phEmbed): ?><style>body{background:transparent}.main{margin:0!important;padding:0!important;width:100%!important}.content{padding:0!important}.pq-liste,.sandbox-info{max-width:none!important}html{scrollbar-width:none}.pq-plein{overflow:hidden}.pq-plein .content{visibility:hidden}</style>
<script>/* Cadre plus étroit que la page : il reprend la taille de texte de la page, sinon il se croit sur une tablette et grossit tout (D-147) */
(function(){function t(){try{var p=window.parent;if(p!==window){document.documentElement.style.fontSize=p.getComputedStyle(p.document.documentElement).fontSize;}}catch(e){}}t();window.addEventListener('resize',t);try{window.parent.addEventListener('resize',t);}catch(e){}})();
</script><?php endif; ?>
</head>
<body<?= $phEmbed ? ' class="ph-embed"' : '' ?>>
<?php if (! $phEmbed) { adminSidebar($activePage,$navItems ?? [],$adminInitials,$adminAvatar,$adminName,$adminEmail,$adminId,$totalNotifs); } ?>
<div class="main">
<?php if (! $phEmbed) { adminTopbar('Moyens de paiement','Administration &rsaquo; Moyens de paiement',$totalNotifs,$adminInitials,$adminAvatar,$adminName); } ?>
<div class="content">

    <div id="methodsWrap">
    <div class="pq-liste">
        <?php if (! $paymentMethods): ?>
        <div class="pq-carte"><p class="pq-vide">Aucune passerelle n’est réglée : les clients ne peuvent pas payer. Ajoutez Moneroo ou FedaPay.</p></div>
        <?php elseif (! $pmActif): ?>
        <div class="pq-carte"><p class="pq-vide">Aucune passerelle n’encaisse : les clients ne peuvent pas payer. Choisissez-en une ci-dessous.</p></div>
        <?php endif; ?>
        <?php foreach ($paymentMethods as $m): $reel = $m['mode'] === 'Live'; ?>
        <article class="pq-carte <?= $m['active'] ? 'on' : '' ?>" data-moyen="<?= $m['id'] ?>">
            <?php $cle = $m['masques'][$reel ? 'live' : 'sandbox']; ?>
            <div class="pq-tete">
                <img src="<?= BASE_PATH ?>/img/passerelles/<?= $m['passerelle'] ?>.png" alt="" width="40" height="40">
                <div><strong class="pq-nom method-name" role="heading" aria-level="2"><?= htmlspecialchars($m['nom']) ?></strong><?php if ($cle !== ''): ?><span class="pq-cle"><?= htmlspecialchars($cle) ?></span><?php endif; ?></div>
                <div class="pq-etats"><span class="pq-etat status-badge <?= $m['active'] ? 'active' : 'inactive' ?>"><?= $m['active'] ? 'Encaisse les paiements' : 'N’encaisse pas' ?></span><?php if (! $reel): ?><span class="pq-etat essai">Mode essai</span><?php endif; ?></div>
                <div class="pq-actions">
                    <?php if (! $m['active']): ?><button type="button" class="btn-primary" onclick="pqEncaisser(<?= $m['id'] ?>)">Encaisser avec <?= htmlspecialchars(\App\Services\Payment\Passerelles::NOMS[$m['passerelle']]) ?></button><?php endif; ?>
                    <button type="button" class="btn-secondary" onclick="pqOuvrir(<?= $m['id'] ?>)">Modifier</button>
                    <?php if ($m['active']): ?><button type="button" class="pq-sup" onclick="pqArreter(<?= $m['id'] ?>)">Désactiver</button><?php endif; ?>
                    <?php if (! $m['active']): ?><button type="button" class="pq-sup" onclick="pqSupprimer(<?= $m['id'] ?>)">Supprimer</button><?php endif; ?>
                </div>
            </div>
            <ul class="pq-cles">
                <li>Clé des paiements réels <?= $m['cles']['live'] ? '<b>' . htmlspecialchars($m['masques']['live'] ?: 'en place') . '</b>' : '<span class="non">à ajouter</span>' ?></li>
                <li>Clé d’essai <?= $m['cles']['sandbox'] ? '<b>' . htmlspecialchars($m['masques']['sandbox'] ?: 'en place') . '</b>' : '<span>aucune</span>' ?></li>
                <?php if ($m['passerelle'] === 'fedapay'): $sig = $m['cles'][$reel ? 'signature_live' : 'signature_sandbox']; ?>
                <li>Confirmation immédiate <?= $sig ? '<b>en place</b>' : '<span class="non">à régler dans « Modifier »</span>' ?></li>
                <?php endif; ?>
            </ul>
        </article>
        <?php endforeach; ?>
        <?php foreach ($pmAjoutables as $code => $nom): ?>
        <div class="pq-carte">
            <div class="pq-tete"><img src="<?= BASE_PATH ?>/img/passerelles/<?= $code ?>.png" alt="" width="40" height="40"><strong class="pq-nom" role="heading" aria-level="2"><?= $nom ?></strong><div class="pq-etats"><span class="pq-etat">Pas encore relié</span></div>
            <div class="pq-actions"><button type="button" class="btn-primary" onclick="pqOuvrir(0, '<?= $code ?>')">Relier <?= $nom ?></button></div></div>
        </div>
        <?php endforeach; ?>
    </div>
    </div>
    <!-- Sandbox test numbers — visible seulement si au moins un moyen est en mode Sandbox -->
    <div class="sandbox-info" id="sandboxInfoBox" style="<?= $hasSandbox ? '' : 'display:none' ?>">
        <div class="sandbox-info-header">
            <svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            <div>
                <div class="sandbox-info-title">Mode essai : numéros à utiliser</div>
                <div class="sandbox-info-sub">Aucun argent ne bouge. Ces numéros disparaissent en mode réel.</div>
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
</div>
</div>

<div class="emodal-overlay" id="editModal">
    <div class="emodal" role="dialog" aria-modal="true" aria-labelledby="pqTitre">
        <div class="emodal-header">
            <div class="emodal-title pq-titre"><img id="pqLogo" alt="" width="36" height="36"><span id="pqTitre"></span></div>
            <button type="button" class="emodal-close" onclick="closeEditModal()" aria-label="Fermer">
                <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="emodal-body">
            <form id="pqForm" class="pq-form" autocomplete="off" novalidate>
                <p class="pq-err" id="pqErr" role="alert" hidden></p>
                <div class="pq-champ">
                    <label for="pqMode">Mode</label>
                    <select id="pqMode" name="mode"><option value="Live">Réel : les clients paient vraiment</option><option value="Sandbox">Essai : aucun argent ne bouge</option></select>
                </div>
                <div data-mode="Live">
                    <div class="pq-champ">
                        <label for="pqLive">Clé secrète</label>
                        <input type="password" id="pqLive" name="cle_live" maxlength="3000" autocomplete="new-password" spellcheck="false">
                        <small data-aide="live"></small>
                    </div>
                <div class="pq-champ" data-fedapay>
                    <label>Adresse à donner à FedaPay</label>
                    <div class="pq-adresse"><code id="pqAdresse"><?= htmlspecialchars($pmWebhook) ?></code><button type="button" class="btn-secondary" onclick="copyNumber(document.getElementById('pqAdresse').textContent)">Copier</button></div>
                    <small>Chez FedaPay, ouvrez « Webhooks », ajoutez cette adresse, puis copiez la clé de signature affichée ci-dessous. Un paiement est alors confirmé même si le client ferme la page.</small>
                </div>
                    <div class="pq-champ" data-fedapay>
                        <label for="pqSigLive">Clé de signature du webhook</label>
                        <input type="password" id="pqSigLive" name="signature_live" maxlength="500" autocomplete="new-password" spellcheck="false">
                        <small data-aide="signature_live"></small>
                    </div>
                </div>
                <div data-mode="Sandbox">
                    <div class="pq-champ">
                        <label for="pqSand">Clé secrète d’essai</label>
                        <input type="password" id="pqSand" name="cle_sandbox" maxlength="3000" autocomplete="new-password" spellcheck="false">
                        <small data-aide="sandbox"></small>
                    </div>
                <div class="pq-champ" data-fedapay>
                    <label>Adresse à donner à FedaPay</label>
                    <div class="pq-adresse"><code id="pqAdresse2"><?= htmlspecialchars($pmWebhook) ?></code><button type="button" class="btn-secondary" onclick="copyNumber(document.getElementById('pqAdresse2').textContent)">Copier</button></div>
                    <small>Chez FedaPay, ouvrez « Webhooks », ajoutez cette adresse, puis copiez la clé de signature affichée ci-dessous. Un paiement est alors confirmé même si le client ferme la page.</small>
                </div>
                    <div class="pq-champ" data-fedapay>
                        <label for="pqSigSand">Clé de signature du webhook d’essai</label>
                        <input type="password" id="pqSigSand" name="signature_sandbox" maxlength="500" autocomplete="new-password" spellcheck="false">
                        <small data-aide="signature_sandbox"></small>
                    </div>
                </div>
                <div class="pq-champ"><label class="pq-oui"><input type="checkbox" id="pqActif" name="active" value="1"><span>Encaisser tous les nouveaux paiements avec <b id="pqNomP"></b></span></label>
                    <small>Une seule passerelle encaisse à la fois. Les paiements déjà lancés se terminent chez l’ancienne.</small>
                    <small data-fedapay>La page de paiement montre tous les moyens ouverts sur votre compte FedaPay. Si la carte bancaire n’y est pas, demandez à FedaPay de l’activer.</small></div>
                <div class="form-actions"><button type="submit" class="btn-primary" id="pqOk">Enregistrer</button><button type="button" class="btn-secondary" onclick="closeEditModal()">Annuler</button></div>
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
    return phLiveSwap(['#methodsWrap']).then(function (r) {
        try {
            var j = r && r.doc && r.doc.getElementById('methodsJson');
            if (j) methodsData = JSON.parse(j.textContent);
        } catch (e) {}
        updateSandboxBox();
    });
}

/* Les numéros de test s'affichent dès qu'un moyen enregistré est en Sandbox ; masqués sinon. */
function updateSandboxBox() {
    var hasSandbox = methodsData.some(function (m) { return m.mode && String(m.mode).toLowerCase() === 'sandbox'; });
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

const PQ_NOMS = <?= json_encode(\App\Services\Payment\Passerelles::NOMS) ?>;
let pqCourant = null;

function pqOuvrir(id, code) {
    const m = id ? methodsData.find(x => x.id == id) : { id: 0, passerelle: code, mode: 'Live', active: 0, cles: {} };
    if (!m) return;
    pqCourant = m;
    const f = document.getElementById('pqForm'), nom = PQ_NOMS[m.passerelle], feda = m.passerelle === 'fedapay';
    f.reset();
    document.getElementById('pqTitre').textContent = (id ? 'Modifier ' : 'Relier ') + nom;
    document.getElementById('pqNomP').textContent = nom;
    document.getElementById('pqLogo').src = `${BASE}/img/passerelles/${m.passerelle}.png`;
    document.getElementById('pqMode').value = m.mode;
    document.getElementById('pqActif').checked = !!m.active;
    f.querySelectorAll('[data-fedapay]').forEach(x => { x.hidden = !feda; });
    f.querySelectorAll('[data-aide]').forEach(x => {
        const c = x.dataset.aide, essai = c.indexOf('sandbox') !== -1;
        x.textContent = m.cles && m.cles[c] ? 'Déjà en place. Laissez vide pour la garder.'
            : (c.indexOf('signature') === 0 ? 'Affichée par FedaPay quand vous ajoutez l’adresse ci-dessus' + (essai ? ', dans votre compte d’essai.' : '.')
                : (feda ? 'Elle commence par ' + (essai ? 'sk_sandbox_' : 'sk_live_') + '. Chez FedaPay : menu « API ».' : 'Chez Moneroo : menu « Développeurs », « Clés API ».'));
    });
    pqMode();
    pqErreur('');
    document.getElementById('editModal').classList.add('active');
    document.querySelectorAll('#editModal .emodal, #editModal .emodal-body').forEach(x => { x.scrollTop = 0; });
}
/* Seuls les champs du mode choisi sont montrés ; les autres clés restent gardées. */
function pqMode() { const v = document.getElementById('pqMode').value; document.querySelectorAll('#pqForm [data-mode]').forEach(x => { x.hidden = x.dataset.mode !== v; }); }
document.getElementById('pqMode').addEventListener('change', pqMode);
function pqErreur(t) { const e = document.getElementById('pqErr'); e.textContent = t; e.hidden = !t; if (t) e.scrollIntoView({ block: 'nearest' }); }

document.getElementById('pqForm').addEventListener('submit', async e => {
    e.preventDefault();
    const btn = document.getElementById('pqOk'), fd = new FormData(e.target);
    fd.set('active', document.getElementById('pqActif').checked ? '1' : '0');
    if (pqCourant.active && !document.getElementById('pqActif').checked && !await pqDemandeArret(pqCourant)) return;
    fd.set('passerelle', pqCourant.passerelle); fd.set('id', pqCourant.id); fd.set('csrf_token', CSRF_TOKEN);
    btn.disabled = true; btn.textContent = 'Vérification…'; pqErreur('');
    try {
        const d = await (await fetch(`${BASE}/api/admin/payment_methods/${pqCourant.id ? 'update' : 'create'}`, { method: 'POST', body: fd })).json();
        if (d.success) { showToast(d.message, 'success'); closeEditModal(); phRefreshMethods(); } else { pqErreur(d.message || d.error || 'Enregistrement impossible.'); }
    } catch { pqErreur('Le site ne répond pas. Réessayez.'); }
    btn.disabled = false; btn.textContent = 'Enregistrer';
});
function closeEditModal() { document.getElementById('editModal').classList.remove('active'); document.getElementById('pqForm').reset(); }
document.getElementById('editModal').addEventListener('click', e => { if (e.target === e.currentTarget) closeEditModal(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeEditModal(); });

function pqDemandeArret(m) {
    const nom = PQ_NOMS[m.passerelle];
    return customConfirm(`Plus aucun client ne pourra payer tant qu’aucune passerelle n’encaisse. Les paiements déjà lancés seront quand même confirmés. Les clés sont gardées.`, { title: `Désactiver ${nom} ?`, okText: 'Désactiver' });
}
async function pqArreter(id) {
    const m = methodsData.find(x => x.id == id);
    if (m && await pqDemandeArret(m)) pqEnvoyer('toggle', id, 0);
}
async function pqEnvoyer(action, id, actif) {
    try {
        const d = await (await fetch(`${BASE}/api/admin/payment_methods/${action}`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id, actif, csrf_token: CSRF_TOKEN }) })).json();
        showToast(d.message || d.error || 'Erreur', d.success ? 'success' : 'error');
        if (d.success) phRefreshMethods();
    } catch { showToast('Le site ne répond pas. Réessayez.', 'error'); }
}
async function pqEncaisser(id) {
    const m = methodsData.find(x => x.id == id); if (!m) return;
    const nom = PQ_NOMS[m.passerelle];
    if (await customConfirm(`Tous les nouveaux paiements passeront par ${nom}` + (m.mode === 'Live' ? '.' : ', en mode essai : aucun client ne pourra payer vraiment.'), { title: `Encaisser avec ${nom} ?`, okText: 'Encaisser' })) pqEnvoyer('toggle', id, 1);
}
async function pqSupprimer(id) {
    const m = methodsData.find(x => x.id == id); if (!m) return;
    if (await customConfirm('Ses clés seront effacées du site. Ses paiements encore en attente ne pourront plus être confirmés.', { title: `Supprimer ${m.nom} ?`, okText: 'Supprimer' })) pqEnvoyer('delete', id);
}
</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
<script>
/* Champs de clé : bouton œil pour afficher / masquer la valeur saisie (y compris dans la fenêtre de modification, créée à la volée). */
(function () {
  var EYE = '<svg viewBox="0 0 24 24"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>';
  function enhance(root) {
    (root || document).querySelectorAll('#pqForm input[type="password"]').forEach(function (i) {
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
    var p = { active: document.querySelectorAll('#methodsWrap .status-badge.active').length, total: document.querySelectorAll('#methodsWrap [data-moyen]').length };
    var sig = p.active + '/' + p.total;
    if (sig !== last) { last = sig; parent.postMessage({ phPay: p }, location.origin); }
  }
  new MutationObserver(annoncer).observe(document.body, { childList: true, subtree: true });
  annoncer();
  /* Fenêtre ouverte : le cadre prend tout l'écran (menu et barre du haut compris), et reprend sa place à la fermeture. */
  var fen = [document.getElementById('editModal'), document.getElementById('cconfirmOverlay')].filter(Boolean), plein = false;
  function etendre() {
    var o = fen.some(function (x) { return x.classList.contains('active'); });
    if (o === plein) { return; }
    plein = o; document.body.classList.toggle('pq-plein', o);
    parent.postMessage({ phPayPlein: o }, location.origin);
  }
  fen.forEach(function (x) { new MutationObserver(etendre).observe(x, { attributes: true, attributeFilter: ['class'] }); });
})();
</script>
<?php endif; ?>
</body>
</html>
