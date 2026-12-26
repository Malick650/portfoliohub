<?php
// pages/utilisateur/cv_preview.php
// Route : GET /utilisateur/cv/{id}/preview
// Prévisualise le CV avec les vraies données — réservé au propriétaire

if (isset($_SESSION['user_id'])) checkUserStillExists();

if (empty($_SESSION['user_id'])) {
    ph_header('Location: ' . BASE_PATH . '/login');
    ph_exit();
}

$cvId  = (int)($_GET['cv_id'] ?? 0);
$userId = (int)$_SESSION['user_id'];
$isThumb = !empty($_GET['thumb']); // vignette de la liste « Mes CV » : le CV seul, sans barre ni scripts

if (!$cvId) {
    ph_status(400);
    abort(404);
    ph_exit();
}

try {
    $pdo = getDB();

    $stmt = $pdo->prepare("
        SELECT c.*, t.nom AS template_nom, t.slug AS template_slug, t.file_path AS template_file
        FROM cv c
        JOIN cv_templates t ON t.id = c.template_id
        WHERE c.id = ? AND c.user_id = ?
        LIMIT 1
    ");
    $stmt->execute([$cvId, $userId]);
    $cvRow = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cvRow) {
        ph_status(404);
        abort(404);
        ph_exit();
    }

    $jsonFields = ['competences','langues','formations','experiences','projets','certifications','centres_interet','references_pro'];
    foreach ($jsonFields as $field) {
        if (isset($cvRow[$field]) && is_string($cvRow[$field])) {
            $cvRow[$field] = json_decode($cvRow[$field], true) ?: [];
        }
    }

    $cv = $cvRow;
    $cvNom = htmlspecialchars(trim(($cv['prenom'] ?? '') . ' ' . ($cv['nom'] ?? '')) ?: 'CV');
    $templateNom = htmlspecialchars($cv['template_nom'] ?? 'CV');
    $isPublished = !empty($cv['est_publie']);

    // ── Statut de la limite de modification (propriétaire) ─────────────
    $modifLimitReached = false;
    $resetPrix   = 0;
    $resetDevise = 'XOF';
    try {
        $stmtOwnerPlanPv = $pdo->prepare("SELECT COALESCE(a.prix,0) AS prix, COALESCE(a.nb_tentatives_modification,0) AS nb_tent, COALESCE(a.prix_creation_cv,0) AS prix_reset, COALESCE(a.devise,'XOF') AS devise FROM users u LEFT JOIN abonnements a ON a.id=u.plan WHERE u.id=? LIMIT 1");
        $stmtOwnerPlanPv->execute([$userId]);
        $ownerPlanRowPv = $stmtOwnerPlanPv->fetch(PDO::FETCH_ASSOC);
        if ($ownerPlanRowPv) {
            $modifLimitReached = ((int)$ownerPlanRowPv['nb_tent'] > 0 && (int)($cv['nb_modifications'] ?? 0) >= (int)$ownerPlanRowPv['nb_tent']);
            $resetPrix   = (float)$ownerPlanRowPv['prix_reset'];
            $resetDevise = $ownerPlanRowPv['devise'];
        }
    } catch (Exception $ePlanPv) {}

    $wmText = 'OBTENTION ILLÉGALE DE CE CV   •   INTERDIT D\'UTILISER   •   ' . date('d/m/Y');
    $wmSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="560" height="240">'
        . '<g transform="rotate(-28 280 120)">'
        . '<text x="-60" y="70" font-family="Nunito, sans-serif" font-size="21" font-weight="800" fill="rgba(20,20,50,0.10)">' . $wmText . '</text>'
        . '<text x="220" y="190" font-family="Nunito, sans-serif" font-size="21" font-weight="800" fill="rgba(20,20,50,0.10)">' . $wmText . '</text>'
        . '</g></svg>';
    $wmDataUri = 'data:image/svg+xml;base64,' . base64_encode($wmSvg);

    $templateFilePath = $cv['template_file'] ?? '';
    $__v = \App\Services\Portfolio\TemplateResolver::cvView($templateFilePath, null)
        ?? \App\Services\Portfolio\TemplateResolver::cvView(str_replace('-', '', (string)$templateFilePath), null);
    if (!$__v) { ph_status(500); ph_exit(); }
    $templateFile = view()->getFinder()->find($__v); // vue du modèle (resources/views/cv/templates)

} catch (Exception $e) {
    // abort(404) lance une exception HTTP : on la laisse passer pour garder le vrai code (404), pas une erreur 500.
    if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
        throw $e;
    }
    // Jamais de détail technique au visiteur ; jamais d'exit() natif (il court-circuiterait Laravel) : voir docs/ETAT_ACTUEL.md, P-13.
    \Illuminate\Support\Facades\Log::error('[user_cv_preview] ' . $e->getMessage(), ['cv_id' => $cvId, 'exception' => $e]);
    ph_status(500);
    echo 'Erreur : impossible d\'afficher l\'aperçu de ce CV pour le moment. Veuillez réessayer.';
    ph_exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Aperçu CV — <?= $cvNom ?></title>
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
    --accent:#667eea;--accent2:#764ba2;
    --grad:linear-gradient(135deg,#667eea,#764ba2);
    --green:linear-gradient(135deg,#22c55e,#16a34a);
    --orange:linear-gradient(135deg,#f59e0b,#d97706);
    --toolbar-h:64px;
}
body{font-family:'Nunito',sans-serif;background:#e8e7f8;min-height:100vh;padding-top:var(--toolbar-h)}

/* ── TOOLBAR ── */
.cv-toolbar{
    position:fixed;top:0;left:0;right:0;height:var(--toolbar-h);
    background:rgba(18,17,42,.95);backdrop-filter:blur(16px);
    display:flex;align-items:center;justify-content:space-between;
    padding:0 20px;z-index:9999;border-bottom:1px solid rgba(255,255,255,.08);
    gap:12px;
}
.cv-toolbar-left{display:flex;align-items:center;gap:12px;min-width:0;flex:1}
.cv-toolbar-back{
    display:flex;align-items:center;gap:6px;
    padding:8px 14px;border-radius:50px;
    background:rgba(255,255,255,.08);color:rgba(255,255,255,.7);
    font-size:.78rem;font-weight:700;text-decoration:none;
    transition:all .2s;border:1px solid rgba(255,255,255,.1);white-space:nowrap;
}
.cv-toolbar-back:hover{background:rgba(255,255,255,.14);color:#fff}
.cv-toolbar-back svg{width:14px;height:14px;flex-shrink:0}
.cv-toolbar-info{min-width:0}
.cv-toolbar-name{font-size:.88rem;font-weight:700;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.cv-toolbar-tpl{font-size:.68rem;color:rgba(255,255,255,.4);margin-top:1px}

.cv-toolbar-actions{display:flex;align-items:center;gap:8px;flex-shrink:0}
.cv-btn{
    display:inline-flex;align-items:center;gap:7px;
    padding:9px 18px;border-radius:50px;
    font-size:.8rem;font-weight:700;cursor:pointer;
    transition:all .25s;border:none;font-family:'Nunito',sans-serif;
    white-space:nowrap;
}
.cv-btn svg{width:15px;height:15px;flex-shrink:0}
.cv-btn-print{background:rgba(255,255,255,.1);color:#fff;border:1px solid rgba(255,255,255,.15)}
.cv-btn-print:hover{background:rgba(255,255,255,.18)}
.cv-btn-download{background:var(--grad);color:#fff;box-shadow:0 4px 14px rgba(102,126,234,.4)}
.cv-btn-download:hover{transform:translateY(-1px);box-shadow:0 8px 22px rgba(102,126,234,.5)}
.cv-btn-edit{background:var(--green);color:#fff;box-shadow:0 4px 14px rgba(34,197,94,.3)}
.cv-btn-edit:hover{transform:translateY(-1px);box-shadow:0 8px 20px rgba(34,197,94,.4)}
.cv-btn-pay{background:linear-gradient(135deg,#f59e0b,#dc2626);color:#fff;box-shadow:0 4px 14px rgba(220,38,38,.35);text-decoration:none}
.cv-btn-pay:hover{transform:translateY(-1px);box-shadow:0 8px 22px rgba(220,38,38,.45)}
.cv-btn-upgrade{background:linear-gradient(135deg,#7c3aed,#4338ca);color:#fff;box-shadow:0 4px 14px rgba(124,58,237,.35);text-decoration:none}
.cv-btn-upgrade:hover{transform:translateY(-1px);box-shadow:0 8px 22px rgba(124,58,237,.45)}
.cv-btn[disabled]{opacity:.6;cursor:wait;pointer-events:none}

/* Labels masqués sur petit écran */
.cv-btn-label{display:inline}

/* ── LOGO ── */
.cv-toolbar-logo{
    display:flex;align-items:center;gap:7px;text-decoration:none;flex-shrink:0;
}
.cv-toolbar-logo-icon{
    width:30px;height:30px;border-radius:9px;
    background:var(--grad);display:flex;align-items:center;justify-content:center;flex-shrink:0;
}
.cv-toolbar-logo-icon svg{width:16px;height:16px;stroke:#fff;fill:none;stroke-width:2.5;}
.cv-toolbar-logo-text{
    font-family:'Nunito',sans-serif;font-weight:800;font-size:.9rem;
    background:var(--grad);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;
    white-space:nowrap;
}

/* ── DIVIDER ── */
.cv-toolbar-divider{width:1px;height:24px;background:rgba(255,255,255,.1);flex-shrink:0;}

/* ── BANNIÈRE LIMITE DE MODIFICATION (propriétaire) ── */
.cv-modiflimit-banner{
    background:linear-gradient(135deg,rgba(220,38,38,.14),rgba(124,58,237,.08));
    border-bottom:1px solid rgba(220,38,38,.28);
    padding:12px 20px;
    display:flex;align-items:center;justify-content:center;gap:14px;flex-wrap:wrap;
}
.cv-modiflimit-text{
    color:#7f1d1d;font-size:.8rem;font-weight:700;line-height:1.4;
    display:flex;align-items:center;gap:8px;flex:1 1 260px;min-width:0;
}
.cv-modiflimit-text svg{flex-shrink:0;color:#dc2626;}
.cv-modiflimit-actions{display:flex;gap:10px;flex-wrap:wrap;flex:0 0 auto;}
.cv-modiflimit-btn{
    display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:50px;
    font-size:.78rem;font-weight:800;text-decoration:none;white-space:nowrap;
    transition:.2s;font-family:'Nunito',sans-serif;border:none;
}
.cv-modiflimit-btn svg{width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0;}
.cv-modiflimit-btn.pay{background:linear-gradient(135deg,#f59e0b,#dc2626);color:#fff;box-shadow:0 4px 14px rgba(220,38,38,.35)}
.cv-modiflimit-btn.pay:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(220,38,38,.45)}
.cv-modiflimit-btn.upgrade{background:linear-gradient(135deg,#7c3aed,#4338ca);color:#fff;box-shadow:0 4px 14px rgba(124,58,237,.35)}
.cv-modiflimit-btn.upgrade:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(124,58,237,.45)}
@media(max-width:768px){
    .cv-modiflimit-banner{padding:10px 14px;gap:10px;}
    .cv-modiflimit-text{font-size:.74rem;flex-basis:100%;justify-content:center;text-align:center;}
    .cv-modiflimit-actions{flex-basis:100%;justify-content:center;}
    .cv-modiflimit-btn{flex:1 1 auto;justify-content:center;font-size:.72rem;padding:8px 10px;}
}
@media(max-width:380px){
    .cv-modiflimit-actions{flex-direction:column;width:100%;}
    .cv-modiflimit-btn{width:100%;}
}
@media print{
    .cv-modiflimit-banner{display:none!important}
}

/* ── CONTENU CV ── */
/* Sur desktop : centré, max 960px */
.cv-preview-wrap{
    width:960px;
    margin:24px auto;
    box-shadow:0 8px 40px rgba(10,9,30,.3);
    border-radius:4px;overflow:hidden;
    transform-origin:top left;
    position:relative;
}
.cv-watermark{
    position:absolute;inset:0;z-index:500;pointer-events:none;
    background-repeat:repeat;background-size:280px 120px;
}
.cv-locked-notice{
    display:none;
}
@media print{
    .cv-watermark{ display:block!important; }
}
body.cv-nocopy{ -webkit-user-select:none; user-select:none; -webkit-touch-callout:none; }
body.cv-nocopy img{ -webkit-user-drag:none; user-drag:none; pointer-events:none; }
.cv-preview-outer{
    overflow:hidden;
    /* hauteur ajustée par JS */
}
html,body{overflow-x:hidden;}

/* ── FORCE TEMPLATES TO KEEP DESKTOP LAYOUT (scale handles mobile) ─*/
/* cvmoderne/gray/green/navy/orange/rouge/teal: root=.cv, sidebar=.sd, main=.mn */
.cv-preview-wrap .cv{grid-template-columns:286px 1fr!important;min-height:100vh!important;}
/* Sidebar et main remplissent toute la hauteur du grid */
.cv-preview-wrap .sd{display:flex!important;flex-direction:column!important;min-height:inherit!important;align-self:stretch!important;}
.cv-preview-wrap .mn{padding:38px 34px!important;align-self:stretch!important;}
/* cvclassique: root=.page, body=.body */
.cv-preview-wrap .page{min-height:100vh!important;display:flex!important;flex-direction:column!important;}
.cv-preview-wrap .body{flex:1!important;}
.cv-preview-wrap .main-col{padding:36px 32px!important;align-self:stretch!important;}
.cv-preview-wrap .side-col{padding:36px 24px!important;align-self:stretch!important;}
/* cvtwocol: body=.body, main=.mc, side=.sc, header=.hd */
.cv-preview-wrap .mc{padding:28px 24px!important;align-self:stretch!important;}
.cv-preview-wrap .sc{padding:28px 20px 24px!important;align-self:stretch!important;}
.cv-preview-wrap .hd{flex-direction:row!important;text-align:left!important;}
/* Legacy classes (old templates) */
.cv-preview-wrap .cv-wrap{grid-template-columns:280px 1fr!important;min-height:100vh!important;}
.cv-preview-wrap .cv-side{display:flex!important;flex-direction:column!important;}
.cv-preview-wrap .cv-page{padding:40px 48px!important;}
.cv-preview-wrap .cv-body{grid-template-columns:1fr 1fr!important;}
.cv-preview-wrap .cv-header{flex-direction:row!important;align-items:flex-start!important;text-align:left!important;}
.cv-preview-wrap .cv-header-contacts{justify-content:flex-start!important;}

@media print{
    .cv-toolbar{display:none!important}
    #print-hint{display:none!important}
    body{padding-top:0!important;background:white!important;overflow:visible!important}
    /* Annuler TOUS les transforms appliqués par le JS de scaling */
    .cv-preview-outer{height:auto!important;overflow:visible!important}
    .cv-preview-wrap{
        width:100%!important;min-width:0!important;max-width:100%!important;
        margin:0!important;box-shadow:none!important;border-radius:0!important;
        transform:none!important;transform-origin:initial!important;
    }
    /* Forcer l'impression des couleurs de fond */
    * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; color-adjust: exact !important; }
    @page { size: A4; margin: 0; }
}

@media(max-width:860px){
    .cv-toolbar-logo-text{display:none}
    .cv-toolbar-divider{display:none}
}
@media(max-width:640px){
    :root{--toolbar-h:56px}
    .cv-toolbar{padding:0 10px;gap:6px}
    .cv-btn{padding:7px 10px;font-size:.72rem;gap:4px}
    .cv-toolbar-back span{display:block;font-size:.62rem;line-height:1}
    .cv-toolbar-back{flex-direction:column;align-items:center;gap:1px;padding:5px 8px}
    .cv-toolbar-logo{display:none}
    /* Sur mobile : le JS scale le CV pour tenir dans la largeur */
    .cv-preview-wrap{margin:0;border-radius:0}
}
@media(max-width:380px){
    .cv-toolbar{padding:0 8px;gap:4px}
    .cv-btn{padding:6px 8px}
    .cv-toolbar-info{display:none}
}
<?php if ($isThumb): ?>body{padding:0;min-height:0;background:#fff;overflow:hidden}.cv-preview-wrap{width:960px;margin:0;border-radius:0;box-shadow:none}.cv-preview-wrap .cv,.cv-preview-wrap .page{min-height:1358px;margin:0}<?php endif; ?>
</style>
</head>
<body<?= $isPublished ? '' : ' class="cv-nocopy"' ?>>
<?php if (!$isThumb): ?>

<!-- ═══ TOOLBAR ACTIONS ═══ -->
<div class="cv-toolbar">
    <div class="cv-toolbar-left">
        <a href="<?= BASE_PATH ?>/utilisateur/dashboard" class="cv-toolbar-logo" title="Accueil">
            <div class="cv-toolbar-logo-icon">
                <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
            </div>
            <span class="cv-toolbar-logo-text"><?= htmlspecialchars(defined('APP_NAME') ? (string) APP_NAME : 'PortfolioHub') ?></span>
        </a>
        <div class="cv-toolbar-divider"></div>
        <a href="<?= BASE_PATH ?>/utilisateur/cv/<?= $cvId ?>/edit" class="cv-toolbar-back">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
            <span>Retour</span>
        </a>
        <div class="cv-toolbar-info">
            <div class="cv-toolbar-name"><?= $cvNom ?></div>
            <div class="cv-toolbar-tpl">Modèle : <?= $templateNom ?></div>
        </div>
    </div>
    <div class="cv-toolbar-actions">
        <?php if ($isPublished): ?>
        <button type="button" class="cv-btn cv-btn-download" id="cvBtnDownloadPreview" onclick="downloadPreviewPdf()" title="Télécharger le CV en PDF (format A4)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            <span class="cv-btn-label">Télécharger</span>
        </button>
        <?php else: ?>
        <a href="<?= BASE_PATH ?>/utilisateur/payer_cv/<?= htmlspecialchars($cv['slug'] ?? '') ?>" class="cv-btn cv-btn-pay" title="Payer pour télécharger ce CV">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
            <span class="cv-btn-label">Payer pour télécharger</span>
        </a>
        <a href="<?= BASE_PATH ?>/utilisateur/abonnement" class="cv-btn cv-btn-upgrade" title="Passer à un plan supérieur">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
            <span class="cv-btn-label">Plan supérieur</span>
        </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($modifLimitReached): ?>
<!-- ═══ BANNIÈRE LIMITE DE MODIFICATION ═══ -->
<div class="cv-modiflimit-banner">
    <div class="cv-modiflimit-text">
        <svg viewBox="0 0 24 24" width="16" height="16"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <span>Limite de modifications atteinte sur votre plan — payez pour continuer à modifier ce CV, ou passez à un plan supérieur.</span>
    </div>
    <div class="cv-modiflimit-actions">
        <a href="<?= BASE_PATH ?>/utilisateur/payer_cv/<?= htmlspecialchars($cv['slug'] ?? '') ?>" class="cv-modiflimit-btn pay" title="Payer <?= number_format($resetPrix,0,',',' ') ?> <?= htmlspecialchars($resetDevise) ?> pour réinitialiser votre quota de modifications">
            <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
            Payer <?= number_format($resetPrix,0,',',' ') ?> <?= htmlspecialchars($resetDevise) ?> pour continuer à modifier
        </a>
        <a href="<?= BASE_PATH ?>/utilisateur/abonnement" class="cv-modiflimit-btn upgrade" title="Passer à un plan supérieur">
            <svg viewBox="0 0 24 24"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
            Passer à un plan supérieur
        </a>
    </div>
</div>
<?php endif; ?>

<?php endif; ?>
<!-- ═══ CV CONTENT ═══ -->
<div class="cv-preview-outer" id="cvPreviewOuter">
<div class="cv-preview-wrap" id="cvPreviewWrap">
<?php require $templateFile; ?>
<?php if (!$isPublished): ?>
<div class="cv-watermark" style="background-image:url('<?= $wmDataUri ?>')"></div>
<?php endif; ?>
</div>
</div>

<?php if (!$isThumb): ?>
<script>
var CV_IS_PUBLISHED = <?= $isPublished ? 'true' : 'false' ?>;

if (!CV_IS_PUBLISHED) {
    // Désactive le clic droit (menu contextuel)
    document.addEventListener('contextmenu', function(e){ e.preventDefault(); });

    // Désactive la sélection de texte et le glisser-déposer des images
    document.addEventListener('selectstart', function(e){ e.preventDefault(); });
    document.addEventListener('dragstart', function(e){ e.preventDefault(); });

    // Bloque les raccourcis clavier d'impression/enregistrement/inspection
    document.addEventListener('keydown', function(e){
        var k = e.key ? e.key.toLowerCase() : '';
        if (e.ctrlKey && (k === 'p' || k === 's' || k === 'u' || k === 'c')) { e.preventDefault(); }
        if (e.key === 'F12') { e.preventDefault(); }
        if (e.ctrlKey && e.shiftKey && (k === 'i' || k === 'j' || k === 'c')) { e.preventDefault(); }
        if (e.key === 'PrintScreen') { e.preventDefault(); }
    });
}

// ── Téléchargement PDF (uniquement si le CV est déjà payé/publié) ──
// NOTE : capture html2canvas → PDF image, téléchargement automatique en 1
// clic. Choix explicite de l'utilisateur : ce PDF n'est pas lisible par les
// ATS (aucun texte extractible), au profit d'un téléchargement instantané
// sans passer par la boîte de dialogue d'impression du navigateur.
function loadScriptOncePreview(src) {
    return new Promise(function(resolve, reject) {
        var existing = document.querySelector('script[src="' + src + '"]');
        if (existing) { existing.dataset.loaded === '1' ? resolve() : existing.addEventListener('load', resolve); return; }
        var s = document.createElement('script');
        s.src = src;
        s.onload = function() { s.dataset.loaded = '1'; resolve(); };
        s.onerror = reject;
        document.head.appendChild(s);
    });
}
function loadPdfLibsPreview() {
    var jobs = [];
    if (typeof window.html2canvas === 'undefined') {
        jobs.push(loadScriptOncePreview('https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js'));
    }
    if (typeof window.jspdf === 'undefined') {
        jobs.push(loadScriptOncePreview('https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js'));
    }
    return Promise.all(jobs);
}
async function downloadPreviewPdf() {
    if (!CV_IS_PUBLISHED) return;
    var btn   = document.getElementById('cvBtnDownloadPreview');
    var label = btn ? btn.querySelector('.cv-btn-label') : null;
    var originalLabel = label ? label.textContent : '';
    if (btn) btn.disabled = true;
    if (label) label.textContent = 'Génération…';

    var wrap  = document.getElementById('cvPreviewWrap');
    var outer = document.getElementById('cvPreviewOuter');

    try {
        await loadPdfLibsPreview();

        // Capture à la largeur native (960px), sans transform, pour un rendu net.
        wrap.style.transform = 'none';
        wrap.style.transformOrigin = 'top left';
        wrap.style.width = '960px';
        if (outer) { outer.style.height = ''; outer.style.overflow = 'visible'; }
        await new Promise(function(r) { setTimeout(r, 60); });

        const canvas = await html2canvas(wrap, {
            scale: 2,
            useCORS: true,
            backgroundColor: '#ffffff',
            logging: false,
            windowWidth: 960,
            onclone: function(clonedDoc) {
                // Correctif : html2canvas éclate les mots en majuscules quand
                // un letter-spacing est appliqué (ex. "PROFIL PROFESSIONNEL"
                // devenait "P ROFILP ROFESSIONNEL" dans le PDF téléchargé).
                // On neutralise le letter-spacing uniquement sur le clone
                // utilisé pour la capture, sans changer l'affichage à l'écran.
                var all = clonedDoc.querySelectorAll('*');
                for (var i = 0; i < all.length; i++) {
                    all[i].style.letterSpacing = 'normal';
                }
            }
        });

        // Restaurer la mise à l'échelle normale de l'aperçu
        if (typeof window.__cvApplyScale === 'function') window.__cvApplyScale();

        const imgData = canvas.toDataURL('image/jpeg', 0.95);
        const { jsPDF } = window.jspdf;
        const pdf = new jsPDF('p', 'mm', 'a4');

        // Toujours UNE seule page A4 obligatoire (210 x 297mm). On respecte
        // le ratio réel de l'image (plus d'étirement qui déformait texte et
        // photos) en l'ajustant pour qu'elle tienne entièrement dans la
        // page, SANS la centrer : elle reste ancrée en haut à gauche (0,0),
        // à sa position naturelle, comme une vraie page.
        const pageW = 210, pageH = 297;
        const ratioImg = canvas.width / canvas.height;
        let imgW = pageW, imgH = pageW / ratioImg;
        if (imgH > pageH) {
            imgH = pageH;
            imgW = pageH * ratioImg;
        }

        pdf.addImage(imgData, 'JPEG', 0, 0, imgW, imgH);
        pdf.save('CV-<?= addslashes(preg_replace('/[^A-Za-z0-9\-_]/', '', trim(($cv['prenom'] ?? '').'-'.($cv['nom'] ?? '')))) ?>.pdf');
    } catch (err) {
        if (typeof window.__cvApplyScale === 'function') window.__cvApplyScale();
        console.error('Erreur génération PDF :', err);
        alert('Une erreur est survenue lors de la génération du PDF. Merci de réessayer.');
    } finally {
        if (btn) btn.disabled = false;
        if (label) label.textContent = originalLabel;
    }
}
</script>
<script>
// Scale CV to fit viewport width AND fill full available screen height
(function(){
    var CV_W = 960;
    var wrap  = document.getElementById('cvPreviewWrap');
    var outer = document.getElementById('cvPreviewOuter');

    function getToolbarH(){
        var tb = document.querySelector('.cv-toolbar');
        var h = tb ? tb.offsetHeight : (parseInt(getComputedStyle(document.documentElement).getPropertyValue('--toolbar-h')) || 64);
        var banner = document.querySelector('.cv-modiflimit-banner');
        if (banner) h += banner.offsetHeight;
        return h;
    }

    // Trouve l'élément racine du CV dans le wrapper (varie selon les templates)
    function getCvRoot(){
        if (!wrap) return null;
        return wrap.querySelector('.cv, .page');
    }

    function applyScale(){
        if (!wrap || !outer) return;
        var vw  = window.innerWidth;
        var vh  = window.innerHeight;
        var tbH = getToolbarH();
        var availH = vh - tbH;   // hauteur disponible sous la toolbar
        var cvRoot  = getCvRoot();

        if (vw < CV_W) {
            // — Mode mobile : scale pour adapter la largeur —
            // 1. Réinitialiser d'abord pour mesurer correctement
            wrap.style.transform      = '';
            wrap.style.transformOrigin= '';
            wrap.style.width          = CV_W + 'px';
            if (cvRoot) cvRoot.style.minHeight = '';

            var sc = vw / CV_W;

            // 2. Hauteur naturelle minimale pour que le CV remplisse tout l'écran
            //    après application du scale : naturalH * sc >= availH
            var naturalMinH = Math.ceil(availH / sc);
            if (cvRoot) cvRoot.style.minHeight = naturalMinH + 'px';

            // 3. Appliquer le scale
            wrap.style.transform      = 'scale(' + sc + ')';
            wrap.style.transformOrigin= 'top left';
            outer.style.overflow      = 'hidden';

            // 4. Hauteur de l'outer = contenu scalé (au minimum = availH)
            var scaledH = Math.ceil(wrap.scrollHeight * sc);
            outer.style.height = Math.max(scaledH, availH) + 'px';

        } else {
            // — Mode desktop : le CV doit aussi remplir la hauteur disponible —
            if (cvRoot) cvRoot.style.minHeight = availH + 'px';
            wrap.style.transform      = '';
            wrap.style.transformOrigin= '';
            wrap.style.width          = '';
            outer.style.height        = '';
            outer.style.overflow      = '';
        }
    }

    function delayedScale(){
        applyScale();
        // Re-run après chargement fonts/images pour hauteur précise
        setTimeout(applyScale, 400);
    }

    if (document.readyState === 'complete') delayedScale();
    else window.addEventListener('load', delayedScale);
    document.addEventListener('DOMContentLoaded', applyScale);
    window.addEventListener('resize', applyScale);
    window.__cvApplyScale = applyScale;
})();

// Injecter les styles d'animation
const style = document.createElement('style');
style.textContent = '@keyframes spin{to{transform:rotate(360deg)}}';
document.head.appendChild(style);

</script>
<?php endif; ?>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
<script src="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/js/ph-bandeau-fixe.js?v=<?= (int) @filemtime(public_path('js/ph-bandeau-fixe.js')) ?>" defer></script>
</body>
</html>
