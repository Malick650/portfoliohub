<?php

$pageTitle  = 'Templates';
$activePage = 'templates';
require_once app_path('Legacy/admin_layout.php');
requireAdminPerm('templates');

$LT = \App\Support\Letter\LetterTemplates::class;
// Vignette d'un modèle de lettre (identité fictive)
if (isset($_GET['lettre_apercu']) && isset($LT::TEMPLATES[$_GET['lettre_apercu']])) {
    $k = (string) $_GET['lettre_apercu'];
    echo $LT::render($LT::sample('fr'), $k, $LT::design([], $k), 'fr', ['thumb' => empty($_GET['plein']), 'title' => $LT::TEMPLATES[$k]['name']]);
    return;
}
if (request()->isMethod('post')) {
    $cle = (string) request()->input('lettre');
    $ok = ! request()->has('nom') || $LT::regler($cle, (string) request()->input('nom'), (string) request()->input('description'), (int) request()->input('plan') ?: null);
    $ok = $ok && ($cle !== '' && $LT::activer($cle, (bool) request()->input('actif')));
    header('Content-Type: application/json');
    echo json_encode(['success' => $ok, 'message' => $ok ? 'Enregistré' : 'Non enregistré : donnez un nom, et gardez au moins un modèle gratuit actif.']);
    return;
}
$lettresActives = $LT::actifs();
$ltModeles = $LT::tous();
$ltUsages = $LT::utilisations();
$activeTab = (string) ($_GET['tab'] ?? $_COOKIE['ph_tpl_tab'] ?? 'portfolio');
if (! in_array($activeTab, ['portfolio', 'cv', 'lettre'], true)) { $activeTab = 'portfolio'; }

try {
    $pdo = getDB();
    $abonnements = $pdo->query("SELECT id, nom, prix, devise FROM abonnements ORDER BY prix ASC")->fetchAll(PDO::FETCH_ASSOC);
    $colCheck = $pdo->query("SHOW COLUMNS FROM templates LIKE 'is_active'")->fetchAll();
    $hasPfIsActive = !empty($colCheck);
    $isActiveSelect = $hasPfIsActive ? 't.is_active,' : '1 AS is_active,';
    $stmtT = $pdo->query("SELECT t.id, t.nom, t.nb_utilisations, t.created_at, $isActiveSelect a.id AS abo_id, a.nom AS abo_nom, a.prix AS abo_prix, a.devise AS abo_devise FROM templates t LEFT JOIN abonnements a ON a.id = t.abonnement_id ORDER BY t.created_at DESC");
    $pfTemplates = $stmtT->fetchAll(PDO::FETCH_ASSOC);
    $pfTotal = count($pfTemplates);
    $pfActive = count(array_filter($pfTemplates, fn($t) => $t['is_active']));
    $pfPremium = count(array_filter($pfTemplates, fn($t) => (float) ($t['abo_prix'] ?? 0) > 0));
    $pfUsages = array_sum(array_column($pfTemplates, 'nb_utilisations'));
    $hasAboCol = !empty($pdo->query("SHOW COLUMNS FROM cv_templates LIKE 'abonnement_id'")->fetchAll());
    $cvQ = $hasAboCol
        ? "SELECT ct.id,ct.nom,ct.slug,ct.file_path,ct.preview_img,ct.description,ct.is_active,ct.created_at, a.id AS abo_id,a.nom AS abo_nom,a.prix AS abo_prix,a.devise AS abo_devise, (SELECT COUNT(*) FROM cv c WHERE c.template_id=ct.id) AS nb_utilisations FROM cv_templates ct LEFT JOIN abonnements a ON a.id=ct.abonnement_id ORDER BY nb_utilisations DESC,ct.id ASC"
        : "SELECT ct.id,ct.nom,ct.slug,ct.file_path,ct.preview_img,ct.description,ct.is_active,ct.created_at, NULL AS abo_id,NULL AS abo_nom,NULL AS abo_prix,NULL AS abo_devise, (SELECT COUNT(*) FROM cv c WHERE c.template_id=ct.id) AS nb_utilisations FROM cv_templates ct ORDER BY nb_utilisations DESC,ct.id ASC";
    $cvTemplates = $pdo->query($cvQ)->fetchAll(PDO::FETCH_ASSOC);
    $cvTotal = count($cvTemplates);
    $cvActive = count(array_filter($cvTemplates, fn($t) => $t['is_active']));
    $cvPremium = count(array_filter($cvTemplates, fn($t) => (float) ($t['abo_prix'] ?? 0) > 0));
    $cvUsages = array_sum(array_column($cvTemplates, 'nb_utilisations'));
    $deviseGlobale = !empty($abonnements) ? $abonnements[0]['devise'] : 'XOF';
} catch (Exception $e) {
    $error = $e->getMessage();
    $abonnements = []; $pfTemplates = []; $cvTemplates = [];
    $pfTotal=$pfActive=$pfPremium=$pfUsages=0;
    $cvTotal=$cvActive=$cvPremium=$cvUsages=0;
    $hasPfIsActive = false; $deviseGlobale = 'XOF';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Templates — <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<?php adminCSS(); ?>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#f0f2f8;--surface:#fff;--border:#e4e8f0;
  --accent:#7b2fff;--accent-soft:rgba(123,47,255,.10);
  --success:#047857;--danger:#ef476f;--danger-soft:rgba(239,71,111,.10);
  --warning:#b45309;--purple:#7b2fff;
  --text-1:#1e2d50;--text-2:#5e6e8c;--text-3:#64708a;
  --radius:14px;--radius-sm:10px;--radius-xs:6px;
  --shadow:0 2px 12px rgba(30,45,80,.08);--shadow-md:0 8px 32px rgba(30,45,80,.12);
  --sidebar-w:16.25rem;
  --font-ui:'Nunito',sans-serif;--font-display:'Instrument Serif',Georgia,serif;--font-display-alt:'Syne',sans-serif;
  --transition:all .2s ease;
}
html,body{height:100%;font-family:var(--font-ui);background:var(--bg);color:var(--text-1)}
a{text-decoration:none;color:inherit}button{cursor:pointer;border:none;background:none;font-family:inherit}
input,select,textarea{font-family:inherit}
.main{margin-left:var(--sidebar-w);width:calc(100% - var(--sidebar-w));min-height:100vh;display:flex;flex-direction:column}
.content{flex:1;padding:1.5rem 1.75rem}

/* TABS */
.tabs-bar{display:flex;gap:.25rem;background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-sm);padding:.3125rem;margin-bottom:1.5rem;width:fit-content;box-shadow:var(--shadow)}
.tab-btn{display:flex;align-items:center;gap:.5rem;padding:.5625rem 1.25rem;border-radius:.5rem;font-size:.875rem;font-weight:700;color:var(--text-2);transition:var(--transition);white-space:nowrap;cursor:pointer;border:none;background:none;font-family:inherit}
.tab-btn:hover{background:rgba(123,47,255,.06);color:var(--purple)}
.tab-btn.active{background:var(--purple);color:#fff;box-shadow:0 4px 12px rgba(123,47,255,.3)}
.tab-btn svg{width:.9375rem;height:.9375rem;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}
.tab-count{background:rgba(255,255,255,.3);border-radius:3.125rem;padding:1px .4375rem;font-size:.875rem;font-weight:800;min-width:1.25rem;text-align:center}
.tab-btn:not(.active) .tab-count{background:rgba(123,47,255,.1);color:var(--purple)}
.tab-panel{display:none}.tab-panel.active{display:block}

/* STATS */
.stats-row{display:grid;grid-template-columns:repeat(auto-fill,minmax(10rem,1fr));gap:.875rem;margin-bottom:1.25rem}

/* TOOLBAR */
.tpl-toolbar{display:flex;align-items:center;gap:.625rem;margin-bottom:1.125rem;flex-wrap:wrap}
.toolbar-search{position:relative;flex:1;min-width:11.25rem;max-width:20rem}
.toolbar-search svg{position:absolute;left:.625rem;top:50%;transform:translateY(-50%);width:.9375rem;height:.9375rem;stroke:var(--text-3);fill:none;stroke-width:2;pointer-events:none}
.toolbar-search input{width:100%;padding:.5rem .75rem .5rem 2.125rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-size:.875rem;color:var(--text-1);background:var(--surface);outline:none;transition:var(--transition)}
.toolbar-search input:focus{border-color:var(--purple);box-shadow:0 0 0 3px rgba(123,47,255,.08)}
.toolbar-filter{display:flex;align-items:center;gap:.375rem;flex-wrap:wrap}
.filter-btn{display:inline-flex;align-items:center;gap:.3125rem;padding:.4375rem .75rem;border-radius:.625rem;font-size:.875rem;font-weight:700;border:1.5px solid var(--border);background:var(--surface);color:var(--text-2);cursor:pointer;transition:var(--transition);white-space:nowrap}
.filter-btn:hover{border-color:var(--purple);color:var(--purple)}
.filter-btn.active{background:var(--purple);color:#fff;border-color:var(--purple)}
.filter-btn.f-actif.active{background:#06d6a0;border-color:#06d6a0}
.filter-btn.f-inactif.active{background:#ef476f;border-color:#ef476f}
.filter-btn.f-gratuit.active{background:#0ea5e9;border-color:#0ea5e9}
.filter-btn svg{width:.6875rem;height:.6875rem;stroke:currentColor;fill:none;stroke-width:2.5}
.filter-sep{width:1px;height:1.25rem;background:var(--border);margin:0 .125rem}
.btn-new{display:flex;align-items:center;gap:.4375rem;background:linear-gradient(135deg,var(--purple),#4361ee);color:#fff;padding:.5rem 1rem;border-radius:var(--radius-xs);font-size:.875rem;font-weight:700;transition:var(--transition);white-space:nowrap;margin-left:auto}
.btn-new:hover{opacity:.88;transform:translateY(-1px)}
.btn-new svg{width:.875rem;height:.875rem;stroke:#fff;fill:none;stroke-width:2.5}
.no-results{text-align:center;padding:2.5rem 1.25rem;color:var(--text-3);font-size:.9rem;display:none}
.no-results svg{width:2.75rem;height:2.75rem;stroke:var(--text-3);fill:none;stroke-width:1.5;opacity:.35;display:block;margin:0 auto .75rem}

/* TPL GRID */
.tpl-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(16.25rem,1fr));gap:1.125rem}
.tpl-card{background:var(--surface);border:1.5px solid var(--border);border-radius:var(--radius);overflow:hidden;transition:var(--transition);display:flex;flex-direction:column}
.tpl-card:hover{border-color:var(--purple);box-shadow:var(--shadow-md)}
.tpl-card.inactive{opacity:.65}
.tpl-thumb{height:170px;position:relative;overflow:hidden;display:flex;align-items:center;justify-content:center}
.tpl-thumb-img{width:100%;height:100%;object-fit:cover}
.tpl-thumb-placeholder{width:100%;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px}
.tpl-thumb-placeholder svg{width:40px;height:40px;stroke:rgba(255,255,255,.7);fill:none;stroke-width:1.5}
.tpl-thumb-placeholder span{font-size:.875rem;font-weight:700;color:rgba(255,255,255,.8);letter-spacing:.04em;text-align:center;padding:0 12px}

.tpl-usage-badge{position:absolute;top:.625rem;right:.625rem;background:rgba(6,214,160,.22);color:#06d6a0;border:1px solid rgba(6,214,160,.35);border-radius:3.125rem;font-size:.875rem;font-weight:800;padding:.1875rem .5625rem;backdrop-filter:blur(8px);display:flex;align-items:center;gap:.25rem;z-index:3}
.tpl-usage-badge svg{width:.5625rem;height:.5625rem;stroke:currentColor;fill:none;stroke-width:2.5}
.tpl-status-bar{position:absolute;top:.625rem;left:.625rem;display:flex;gap:.375rem;flex-wrap:wrap;z-index:3}
.tpl-badge{display:inline-flex;align-items:center;gap:.25rem;padding:.1875rem .5625rem;border-radius:3.125rem;font-size:.875rem;font-weight:700;backdrop-filter:blur(10px)}
.tpl-badge.active{background:rgba(6,214,160,.2);color:#06d6a0;border:1px solid rgba(6,214,160,.3)}
.tpl-badge.inactive{background:rgba(239,71,111,.2);color:#ef476f;border:1px solid rgba(239,71,111,.3)}
.tpl-badge.free{background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.25)}
.tpl-badge.premium{background:rgba(255,209,102,.25);color:#ffd166;border:1px solid rgba(255,209,102,.3)}
.tpl-badge svg{width:.5625rem;height:.5625rem;stroke:currentColor;fill:none;stroke-width:2.5}

.tpl-body{padding:.875rem;flex:1;display:flex;flex-direction:column;gap:.375rem}
.tpl-name{font-family:var(--font-display-alt);font-size:.92rem;font-weight:700;color:var(--purple)}
.tpl-slug-txt{font-size:.875rem;color:var(--text-3);font-family:monospace}
.tpl-desc-txt{font-size:.875rem;color:var(--text-2);line-height:1.5;flex:1}
.tpl-meta-row{display:flex;flex-wrap:wrap;gap:.375rem;margin-top:.25rem}
.tpl-meta-pill{display:inline-flex;align-items:center;gap:.3125rem;padding:.1875rem .625rem;border-radius:3.125rem;font-size:.875rem;font-weight:700;border:1px solid var(--border)}
.tpl-meta-pill.abo-pill{background:rgba(123,47,255,.08);color:var(--purple);border-color:rgba(123,47,255,.2)}
.tpl-meta-pill.free-pill{background:rgba(6,214,160,.08);color:var(--success);border-color:rgba(6,214,160,.2)}
.tpl-meta-pill svg{width:.625rem;height:.625rem;stroke:currentColor;fill:none;stroke-width:2.5}

/* Actions */
.tpl-actions-row{display:flex;align-items:center;gap:.375rem;padding:.625rem .75rem;border-top:1px solid var(--border);background:rgba(240,242,248,.5)}
.action-btn{display:inline-flex;align-items:center;justify-content:center;gap:.3125rem;padding:.4375rem .6875rem;border-radius:var(--radius-xs);font-size:.875rem;font-weight:700;transition:var(--transition);white-space:nowrap;flex-shrink:0;cursor:pointer;border:none;font-family:inherit}
.action-btn.toggle-on{background:rgba(6,214,160,.1);color:var(--success)}.action-btn.toggle-on:hover{background:var(--success);color:#fff}
.action-btn.toggle-off{background:rgba(239,71,111,.08);color:#d9506d}.action-btn.toggle-off:hover{background:#d9506d;color:#fff}
.action-btn.del{background:#ef476f;color:#fff;margin-left:auto}.action-btn.del:hover{background:#c9294f}
.action-btn svg{width:.8125rem;height:.8125rem;stroke:currentColor;fill:none;stroke-width:2.5;flex-shrink:0}
.action-btn .btn-lbl{display:inline}
.empty-state{text-align:center;padding:3.75rem 1.25rem;color:var(--text-3)}
.empty-state svg{width:3.25rem;height:3.25rem;stroke:var(--text-3);fill:none;stroke-width:1.5;margin-bottom:1rem;opacity:.4;display:block;margin-left:auto;margin-right:auto}

/* MODALS — noms de classes préfixés "tm-" (Template Modal) pour éviter
   toute collision avec les classes globales .modal-overlay/.modal-title-txt
   définies dans _layout.php (utilisées par la modale de déconnexion).
   Cette collision de noms faisait que l'une des deux définitions écrasait
   l'autre selon l'ordre de chargement CSS, ce qui empêchait le fond sombre
   de la popup de couvrir correctement toute l'étendue de l'écran. */
.tm-overlay{display:none;position:fixed;top:0;left:0;right:0;bottom:0;width:100%;height:100%;margin:0;background:rgba(18,22,40,.55);backdrop-filter:blur(6px);z-index:5000;align-items:center;justify-content:center;padding:1.25rem;box-sizing:border-box}
.tm-overlay.open{display:flex;animation:fadeIn .2s ease}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
.modal{background:var(--surface);border-radius:var(--radius);width:100%;max-width:32.5rem;max-height:90vh;overflow-y:auto;box-shadow:0 24px 80px rgba(18,22,40,.25);animation:popUp .25s ease}
@keyframes popUp{from{opacity:0;transform:scale(.96) translateY(12px)}to{opacity:1;transform:none}}
.modal-header{display:flex;align-items:center;justify-content:space-between;padding:1.125rem 1.375rem;border-bottom:1px solid var(--border)}
.tm-title{font-family:var(--font-display-alt);font-size:1rem;font-weight:700;color:var(--purple)}
.modal-close{width:1.875rem;height:1.875rem;border-radius:.5rem;background:rgba(94,110,140,.08);display:flex;align-items:center;justify-content:center;color:var(--text-2);transition:var(--transition);cursor:pointer;border:none}
.modal-close:hover{background:var(--danger-soft);color:var(--danger)}
.modal-close svg{width:.9375rem;height:.9375rem;stroke:currentColor;fill:none;stroke-width:2}
.modal-body{padding:1.25rem 1.375rem;display:flex;flex-direction:column;gap:.875rem}
.mfg{display:flex;flex-direction:column;gap:.375rem}
.mfl{font-size:.875rem;font-weight:700;color:var(--purple)}
.mfrow{display:grid;grid-template-columns:1fr 1fr;gap:.75rem}
.mfhint{font-size:.875rem;color:var(--text-3);line-height:1.5}
.form-control{width:100%;padding:.625rem .875rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-size:.875rem;color:var(--text-1);background:var(--surface);transition:var(--transition);outline:none}
.form-control:focus{border-color:var(--purple);box-shadow:0 0 0 3px rgba(123,47,255,.08)}
textarea.form-control{resize:vertical;min-height:3.75rem}
.modal-footer{display:flex;justify-content:flex-end;gap:.625rem;padding:1rem 1.375rem;border-top:1px solid var(--border)}
.btn-cancel{padding:.5rem 1.125rem;border-radius:var(--radius-xs);font-size:.875rem;font-weight:700;color:var(--text-2);background:rgba(94,110,140,.08);cursor:pointer;border:none;font-family:inherit}
.btn-cancel:hover{background:rgba(94,110,140,.15)}
.btn-save{display:flex;align-items:center;gap:.4375rem;padding:.5rem 1.125rem;border-radius:var(--radius-xs);font-size:.875rem;font-weight:700;background:var(--purple);color:#fff;cursor:pointer;border:none;font-family:inherit}
.btn-save:hover{opacity:.88}.btn-save:disabled{opacity:.5;pointer-events:none}
.btn-save svg{width:.8125rem;height:.8125rem;stroke:#fff;fill:none;stroke-width:2.5}

/* PREVIEW — plein écran sur toutes les tailles (desktop, tablette, mobile),
   même comportement que l'aperçu du panneau utilisateur (.inline-preview-overlay
   dans pages/utilisateur/portfolios.php) : aucune boîte centrée limitée, la
   modale occupe systématiquement 100% de l'écran. */
.preview-overlay{display:none;position:fixed;top:0;left:0;right:0;bottom:0;width:100%;height:100%;margin:0;background:rgba(18,22,40,.7);backdrop-filter:blur(8px);z-index:5100;flex-direction:column;box-sizing:border-box;overflow:hidden}
.preview-overlay.open{display:flex;animation:fadeIn .2s ease}
.preview-box{background:var(--surface);width:100%;height:100%;max-width:100%;max-height:100%;border-radius:0;display:flex;flex-direction:column;box-shadow:none;overflow:hidden}
.preview-header{display:flex;align-items:center;justify-content:space-between;padding:14px 20px;padding-top:max(14px,env(safe-area-inset-top,14px));border-bottom:1px solid var(--border);flex-shrink:0;gap:12px;flex-wrap:nowrap;position:sticky;top:0;z-index:10;background:var(--surface);}
.preview-title span{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.preview-title{flex:1;min-width:0;display:flex;align-items:center;gap:8px;font-family:var(--font-display-alt);font-size:.95rem;font-weight:700;color:var(--purple)}
.preview-title svg{flex:none;width:16px;height:16px;stroke:var(--purple);fill:none;stroke-width:2}
.preview-header-actions{flex:none;margin-left:auto;display:flex;align-items:center;gap:8px}
.btn-preview-open{display:flex;align-items:center;gap:6px;padding:7px 14px;border-radius:var(--radius-xs);background:var(--purple);color:#fff;font-size:.875rem;font-weight:700;transition:var(--transition)}
.btn-preview-open:hover{opacity:.85}
.btn-preview-open svg{width:12px;height:12px;stroke:#fff;fill:none;stroke-width:2.5}
.btn-preview-close{width:32px;height:32px;border-radius:8px;background:rgba(94,110,140,.08);display:flex;align-items:center;justify-content:center;transition:var(--transition);color:var(--text-2);cursor:pointer;border:none}
.btn-preview-close:hover{background:var(--danger-soft);color:var(--danger)}
.btn-preview-close svg{width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2}
.preview-body{flex:1;position:relative;overflow:hidden;min-height:0}
.preview-loading{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:12px;color:var(--text-3);font-size:.875rem;font-weight:600;background:var(--bg)}
.preview-spinner{width:36px;height:36px;border:3px solid var(--border);border-top-color:var(--purple);border-radius:50%;animation:spin .7s linear infinite}
@keyframes spin{to{transform:rotate(360deg)}}
.preview-iframe{width:100%;height:100%;border:none;display:block}
@media(max-width:768px){
  .btn-preview-open span{display:none}
  .preview-header{padding-left:14px;padding-right:12px}.btn-preview-open{height:40px;padding:0 13px}.btn-preview-open svg{width:16px;height:16px}.btn-preview-close{width:40px;height:40px}
}

/* CONFIRM */
.confirm-overlay{display:none;position:fixed;top:0;left:0;right:0;bottom:0;width:100%;height:100%;margin:0;background:rgba(18,22,40,.55);backdrop-filter:blur(6px);z-index:5200;align-items:center;justify-content:center;padding:1.25rem;box-sizing:border-box}
.confirm-overlay.open{display:flex}
.confirm-box{background:var(--surface);border-radius:var(--radius);padding:1.75rem 1.5rem;max-width:26.25rem;width:100%;text-align:center;box-shadow:0 24px 80px rgba(18,22,40,.25)}
.confirm-icon{width:3.25rem;height:3.25rem;border-radius:1rem;background:var(--danger-soft);display:flex;align-items:center;justify-content:center;margin:0 auto 1rem}
.confirm-icon svg{width:1.5rem;height:1.5rem;stroke:var(--danger);fill:none;stroke-width:2}
.confirm-title{font-family:var(--font-display-alt);font-size:1.1rem;font-weight:700;color:var(--purple);margin-bottom:.5rem}
.confirm-sub{font-size:.875rem;color:var(--text-2);line-height:1.6;margin-bottom:1.5rem}
.confirm-actions{display:flex;gap:.625rem;justify-content:center}
.btn-confirm-cancel{padding:.5625rem 1.25rem;border-radius:var(--radius-xs);font-size:.875rem;font-weight:700;color:var(--text-2);background:rgba(94,110,140,.08);cursor:pointer;border:none}
.btn-confirm-cancel:hover{background:rgba(94,110,140,.15)}
.btn-confirm-del{padding:.5625rem 1.25rem;border-radius:var(--radius-xs);font-size:.875rem;font-weight:700;background:var(--danger);color:#fff;cursor:pointer;border:none}
.btn-confirm-del:hover{opacity:.85}

#toast{position:fixed;bottom:1.375rem;left:50%;transform:translateX(-50%) translateY(60px);background:#1e2d50;color:#fff;padding:.625rem 1.125rem;border-radius:var(--radius-sm);font-size:.875rem;font-weight:600;box-shadow:var(--shadow-md);display:flex;align-items:center;gap:.625rem;z-index:9999;opacity:0;transition:all .35s cubic-bezier(.22,1,.36,1);pointer-events:none;white-space:nowrap}
#toast.show{transform:translateX(-50%) translateY(0);opacity:1}
#toast.success svg{stroke:#06d6a0}#toast.error svg{stroke:#ef476f}
#toast svg{width:1rem;height:1rem;fill:none;stroke-width:2.5;flex-shrink:0}

/* RESPONSIVE */
@media(max-width:1024px){.main{margin-left:0!important;width:100%!important}}
@media(max-width:900px){.mfrow{grid-template-columns:1fr}.tpl-grid{grid-template-columns:repeat(auto-fill,minmax(13.75rem,1fr))}}
@media(max-width:768px){
  .content{padding:.875rem!important}
  .tpl-grid{grid-template-columns:1fr 1fr;gap:.75rem}
  .tpl-thumb{height:140px}
  .tpl-actions-row{gap:.3125rem;padding:.5rem .625rem}
  .action-btn{padding:.4375rem .625rem;font-size:.875rem}
  .stats-row{grid-template-columns:repeat(2,1fr)}
  .tabs-bar{width:100%}
  .tab-btn{flex:1;justify-content:center;padding:.5625rem .625rem;font-size:.875rem}
  .tpl-toolbar{gap:.5rem}
  .toolbar-search{max-width:100%;flex:1 1 8.75rem}
  .btn-new{padding:.4375rem .75rem;font-size:.875rem}
}
@media(max-width:520px){
  .content{padding:.625rem!important}
  .tpl-grid{grid-template-columns:1fr}
  .tpl-thumb{height:155px}
  .stats-row{grid-template-columns:1fr 1fr}
  .tpl-toolbar{flex-direction:column;align-items:stretch}
  .toolbar-filter{justify-content:flex-start}
  .btn-new{width:100%;justify-content:center;margin-left:0}
  .tpl-actions-row .action-btn{flex:1 1 0;min-width:0;min-height:2.25rem;margin:0}
  .action-btn .btn-lbl{display:inline}
}
/* ── Palette sobre (20/12/2026, D-054) : une seule couleur d'accent (le bleu du site), étiquettes neutres avec un point de statut,
      actions discrètes ; plus de violet / vert / jaune / rouge plein ni de dégradés sur les vignettes. ── */
:root{--accent:#173dff;--accent-soft:rgba(23,61,255,.10);--purple:#173dff;--success:#047857;--danger:#dc2626;--danger-soft:rgba(220,38,38,.08);--warning:#a16207}
.tab-btn.active,.filter-btn.active,.filter-btn.f-actif.active,.filter-btn.f-inactif.active,.filter-btn.f-gratuit.active{background:#173dff;border-color:#173dff;color:#fff;box-shadow:none}
.btn-new,.action-btn.modif{background:#173dff;box-shadow:none}
.btn-new:hover,.action-btn.modif:hover{background:#1230d6}
.tpl-thumb{background:var(--surface,rgba(127,127,127,.06))!important;border-bottom:1px solid var(--border,rgba(127,127,127,.18))}
.tpl-thumb-placeholder svg{stroke:currentColor;opacity:.45}.tpl-thumb-placeholder span{color:inherit;opacity:.75}
.tpl-badge,.tpl-badge.active,.tpl-badge.inactive,.tpl-badge.free,.tpl-badge.premium,.tpl-usage-badge{background:var(--bg-card,rgba(0,0,0,.55));color:inherit;border:1px solid var(--border,rgba(127,127,127,.3));backdrop-filter:none;font-weight:600}
.tpl-badge.active svg,.tpl-badge.inactive svg{display:none}
.action-btn.toggle-on,.action-btn.toggle-off{background:transparent;color:inherit;border:1px solid var(--border,rgba(127,127,127,.3))}
.action-btn.toggle-on:hover,.action-btn.toggle-off:hover{background:var(--accent-soft);color:var(--accent-texte, #173dff);border-color:#173dff}
.action-btn.del{background:transparent;color:#dc2626;border:1px solid rgba(220,38,38,.35)}
.action-btn.del:hover{background:rgba(220,38,38,.08);color:#b91c1c}
#toast.success svg{stroke:#16a34a}#toast.error svg{stroke:#dc2626}
/* ═══ Barre de recherche et de filtres fixée sous la barre du haut (22/12/2026), comme la page Utilisateurs ═══ */
html,body{overflow-x:clip!important;height:auto;min-height:100%}   /* « hidden » empêche le collage */
body .main,body .content{overflow-x:clip!important;overflow-y:visible!important}
html body .tab-panel>.tpl-toolbar{position:sticky;top:var(--topbar-h,4.25rem);z-index:90;display:flex;flex-direction:row;flex-wrap:wrap;align-items:center;gap:.5rem;margin:0 -1.75rem .75rem;padding:.625rem 1.75rem;background:var(--bg)}
html body .tpl-toolbar .toolbar-search{flex:1 1 13.75rem;max-width:none;min-width:0}
html body .tpl-toolbar .toolbar-search input{height:2.375rem;border-radius:.5rem;border:1px solid var(--border);font-size:.875rem;-webkit-appearance:none;appearance:none}
.tf-chip{position:relative;display:flex;align-items:center;gap:.375rem;height:2.375rem;padding:0 .625rem;border:1px solid var(--border);border-radius:.5rem;background:var(--surface);color:var(--text-2);min-width:0;cursor:pointer}
.tf-chip.on{border-color:#173dff;color:var(--accent-texte, #173dff)}
.tf-chip svg{flex:0 0 .9375rem;width:.9375rem;height:.9375rem;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.tf-chip select{border:0;background:transparent;color:inherit;font-size:.875rem;font-weight:600;height:2.25rem;outline:none;cursor:pointer;min-width:0;max-width:10.625rem;text-overflow:ellipsis}
.tf-chip:focus-within{outline:2px solid #173dff;outline-offset:1px}
.tf-chip option{color:#1f2430;background:#fff}
html[data-theme="dark"] .tf-chip select{color-scheme:dark}
html[data-theme="dark"] .tf-chip option{color:#f4f4f5;background:#17171c}
html body .tpl-toolbar .btn-new{height:2.375rem;width:auto;margin:0 0 0 auto;border-radius:.5rem;justify-content:center;white-space:nowrap}
.tf-info{display:flex;flex-wrap:wrap;gap:.375rem .875rem;align-items:center;margin:0 0 .75rem;font-size:.875rem;color:var(--text-3)}
.tf-info[hidden]{display:none}
.tf-info button{color:var(--accent-texte, #173dff);font-weight:600;font-size:.875rem;padding:.125rem 0}
@media(max-width:768px){
  html body .tab-panel>.tpl-toolbar{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));margin:0 -.875rem .75rem;padding:.5rem .875rem}
  html body .tpl-toolbar .toolbar-search{grid-column:1/3;grid-row:1}
  html body .tpl-toolbar .btn-new{grid-column:3;grid-row:1;width:100%;padding:0 .5rem;font-size:.875rem}
  .tf-chip{padding:0 .25rem;grid-row:2}
  .tf-chip svg{display:none}
  .tf-chip select{width:100%;max-width:none;font-size:.875rem}
}
@media(max-width:768px){.tpl-toolbar .btn-new span{font-size:0}.tpl-toolbar .btn-new span::after{content:"Nouveau";font-size:.875rem}}
@media(max-width:520px){html body .tab-panel>.tpl-toolbar{margin:0 -.625rem .625rem;padding:.5rem .625rem}}
.tabs-bar{max-width:100%;overflow-x:auto}
/* Filtres : une seule bordure, celle de la pastille */
html body .tpl-toolbar label.tf-chip{margin:0;box-sizing:border-box;overflow:hidden}
html body .tpl-toolbar .tf-chip select{flex:1;width:100%;margin:0!important;padding:0 .125rem!important;border:0!important;border-radius:0!important;box-shadow:none!important;outline:0;background-color:transparent!important;min-height:0!important;line-height:normal}
html body .tpl-toolbar label.tf-chip select{-webkit-appearance:none!important;-moz-appearance:none!important;appearance:none!important;border:0!important;outline:0!important;box-shadow:none!important;background:transparent!important;padding-right:1rem!important}
html body .tpl-toolbar label.tf-chip::after{content:"";position:absolute;right:.6875rem;top:50%;width:.375rem;height:.375rem;margin-top:-.3125rem;border:solid currentColor;border-width:0 1.6px 1.6px 0;transform:rotate(45deg);pointer-events:none}
#cvGrid .tpl-thumb,#ltGrid .tpl-thumb{height:auto;aspect-ratio:210/297;background:#fff!important}
#cvGrid .tpl-thumb-img{object-position:top}
.pf-vue{position:absolute;inset:0;overflow:hidden}
.pf-vue iframe{position:absolute;top:0;left:0;width:1280px;height:800px;border:0;transform-origin:0 0;pointer-events:none}
#pfGrid .tpl-thumb{height:auto;aspect-ratio:16/10}
/* Étiquettes et actions sous la vignette : le modèle reste visible, même sur téléphone (D-095) */
.tpl-thumb .tpl-status-bar,.tpl-thumb .tpl-usage-badge{color:var(--text)}
.tpl-badge,.tpl-badge.active,.tpl-badge.inactive,.tpl-badge.free,.tpl-badge.premium,.tpl-usage-badge{background:var(--surface);font-size:.875rem;font-weight:600;padding:.1875rem .5625rem}
.tpl-body .tpl-name{color:var(--text);font-size:.9375rem}
.tpl-meta-pill{font-size:.875rem}
.tpl-voir-row{display:flex;gap:.5rem;padding:0 .75rem .625rem}
.tpl-voir-row .action-btn,.tpl-actions-row .action-btn{flex:1 1 0;min-height:2.5rem;margin:0;font-size:.875rem;font-weight:600}
.tpl-voir-row .action-btn.voir{background:var(--surface);color:var(--text);border:1px solid var(--border)}
.tpl-voir-row .action-btn.voir:hover{border-color:#173dff;color:var(--accent-texte,#173dff)}
.tpl-voir-row .action-btn.modif{color:#fff}
.tpl-actions-row{gap:.5rem;background:none}
.lt-vue{position:absolute;inset:0;overflow:hidden}
.lt-vue iframe{position:absolute;top:0;left:0;width:794px;height:1123px;border:0;transform-origin:0 0;pointer-events:none}
/* Onglets fixés sous la barre du haut, filtres fixés juste en dessous (comme la page API). */
html body .content>.tabs-bar{position:sticky;top:var(--topbar-h,4.25rem);z-index:91;width:auto;max-width:none;margin:0 0 1rem;background:var(--bg,#f0f2f8)!important;box-shadow:0 0 0 100vmax var(--bg,#f0f2f8);clip-path:inset(0 -100vmax)}
html body .tab-panel>.tpl-toolbar{top:calc(var(--topbar-h,4.25rem) + var(--tabs-h,2.875rem))}
/* Cartes réparties sur toute la largeur */
.stats-row{grid-template-columns:repeat(4,minmax(0,1fr))}
@media(max-width:768px){.stats-row{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(min-width:901px){.tpl-grid{grid-template-columns:repeat(auto-fit,minmax(16.25rem,1fr))}.tpl-grid>.tpl-card{max-width:35rem}#cvGrid,#ltGrid{grid-template-columns:repeat(auto-fill,minmax(15.625rem,1fr))}}
</style>
</head>
<body>
<?php adminSidebar($activePage,$navItems ?? [],$adminInitials,$adminAvatar,$adminName,$adminEmail,$adminId,$totalNotifs); ?>
<div class="main">
<?php adminTopbar('<span>Templates</span>','Administration &rsaquo; Templates',$totalNotifs,$adminInitials,$adminAvatar,$adminName); ?>
<div class="content">
<?php if (isset($error)): ?>
<div style="background:rgba(239,71,111,.08);border:1px solid rgba(239,71,111,.2);border-radius:.625rem;padding:.875rem 1.125rem;color:var(--danger);font-size:.875rem;margin-bottom:1.25rem">&#9888; <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="tabs-bar">
  <button class="tab-btn <?= $activeTab==='portfolio'?'active':'' ?>" onclick="switchTab('portfolio',this)">
    Portfolios
  </button>
  <button class="tab-btn <?= $activeTab==='cv'?'active':'' ?>" onclick="switchTab('cv',this)">
    Templates CV
  </button>
  <button class="tab-btn <?= $activeTab==='lettre'?'active':'' ?>" onclick="switchTab('lettre',this)">Lettres de motivation</button>
</div>

<!-- LETTRES -->
<div class="tab-panel <?= $activeTab==='lettre'?'active':'' ?>" id="tab-lettre">
  <div class="stats-row">
    <?php foreach (['Total' => count($ltModeles), 'Actifs' => count($lettresActives), 'Payants' => count(array_filter($ltModeles, fn ($m) => $m['plan_prix'] > 0)), 'Utilisations' => array_sum($ltUsages)] as $l => $v): ?>
    <div class="stat-card ph-kpi ph-ok"><div><div class="stat-value ph-v"><?= (int) $v ?></div><div class="stat-lbl ph-l"><?= $l ?></div></div></div>
    <?php endforeach; ?>
  </div>
  <div class="tpl-toolbar">
    <div class="toolbar-search"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg><input type="search" data-tf="q" data-p="lt" placeholder="Rechercher un modèle de lettre..." aria-label="Rechercher un modèle de lettre"></div>
    <label class="tf-chip"><select data-tf="statut" data-p="lt" aria-label="Statut"><option value="">Statut</option><option value="actif">Actifs</option><option value="inactif">Inactifs</option></select></label>
    <label class="tf-chip"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="11" width="18" height="10" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg><select data-tf="plan" data-p="lt" aria-label="Abonnement"><option value="">Plan</option><option value="gratuit">Gratuit</option><option value="premium">Payants (tous)</option><?php foreach($abonnements as $a): ?><option value="<?= (int)$a['id'] ?>"><?= htmlspecialchars($a['nom']) ?></option><?php endforeach; ?></select></label>
    <label class="tf-chip"><select data-tf="tri" data-p="lt" aria-label="Trier"><option value="">Trier</option><option value="usage">Plus utilisés</option><option value="nom">Nom (A à Z)</option></select></label>
  </div>
  <div class="tf-info" id="ltInfo" hidden><span></span><button type="button" data-tf-reset="lt">Réinitialiser les filtres</button></div>
  <div class="tpl-grid" id="ltGrid">
    <?php uksort($ltModeles, fn ($x, $y) => ($ltUsages[$y] ?? 0) <=> ($ltUsages[$x] ?? 0)); ?>
    <?php foreach ($ltModeles as $k => $m): $on = in_array($k, $lettresActives, true); $n = (int) ($ltUsages[$k] ?? 0); ?>
    <div class="tpl-card <?= $on ? '' : 'inactive' ?>" data-nom="<?= htmlspecialchars($m['name']) ?>" data-actif="<?= $on ? 'actif' : 'inactif' ?>" data-abo="<?= $m['plan'] ? 'premium' : 'gratuit' ?>" data-plan="<?= (int) $m['plan'] ?>" data-usage="<?= $n ?>">
      <div class="tpl-thumb">
        <div class="lt-vue"><iframe loading="lazy" tabindex="-1" title="<?= htmlspecialchars($m['name']) ?>" src="<?= BASE_PATH ?>/admin/templates?lettre_apercu=<?= $k ?>"></iframe></div>
        <div class="tpl-status-bar"><span class="tpl-badge <?= $on ? 'active' : 'inactive' ?>"><?= $on ? 'Actif' : 'Inactif' ?></span><span class="tpl-badge <?= $m['plan'] ? 'premium' : 'free' ?>"><?= $m['plan'] ? htmlspecialchars($m['plan_nom']) : 'Gratuit' ?></span></div>
        <span class="tpl-usage-badge"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/></svg><?= number_format($n) ?> lettre<?= $n > 1 ? 's' : '' ?></span>
      </div>
      <div class="tpl-body"><div class="tpl-name"><?= htmlspecialchars($m['name']) ?></div><div class="tpl-slug-txt">slug: <?= $k ?></div><div class="tpl-desc-txt"><?= htmlspecialchars($m['hint']) ?></div><div class="tpl-meta-row"><span class="tpl-meta-pill <?= $m['plan'] ? 'abo-pill' : 'free-pill' ?>"><?= $m['plan'] ? htmlspecialchars($m['plan_nom'] . ' — ' . number_format($m['plan_prix'], 0, ',', ' ') . ' ' . \App\Support\Paiement\Devises::nom($m['plan_devise'] ?: 'XOF')) : 'Gratuit' ?></span></div></div>
      <div class="tpl-voir-row"><button type="button" class="action-btn voir" onclick="openPreview('<?= BASE_PATH ?>/admin/templates?lettre_apercu=<?= $k ?>&amp;plein=1','<?= htmlspecialchars(addslashes($m['name'])) ?>')"><svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>Aperçu</button>
        <button type="button" class="action-btn modif" onclick="ltModifier(<?= htmlspecialchars(json_encode(['k' => $k, 'nom' => $m['name'], 'description' => $m['hint'], 'plan' => $m['plan'], 'actif' => $on], JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>)"><svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>Modifier</button></div>
    <div class="tpl-actions-row"><button type="button" class="action-btn <?= $on ? 'toggle-off' : 'toggle-on' ?>" onclick="ltToggle('<?= $k ?>',<?= $on ? 0 : 1 ?>,this)"><?= $on ? 'Désactiver' : 'Activer' ?></button></div>
    </div>
    <?php endforeach; ?>
  </div>
  <div class="no-results" id="ltNoResults">Aucun modèle ne correspond</div>
</div>

<!-- PORTFOLIO TAB -->
<div class="tab-panel <?= $activeTab==='portfolio'?'active':'' ?>" id="tab-portfolio">
  <div class="stats-row">
    <div class="stat-card ph-kpi ph-ok"><div><div class="stat-value ph-v"><?= $pfTotal ?></div><div class="stat-lbl ph-l">Total</div></div></div>
    <div class="stat-card ph-kpi ph-ok"><div><div class="stat-value ph-v"><?= $pfActive ?></div><div class="stat-lbl ph-l">Actifs</div></div></div>
    <div class="stat-card ph-kpi ph-ok"><div><div class="stat-value ph-v"><?= $pfPremium ?></div><div class="stat-lbl ph-l">Payants</div></div></div>
    <div class="stat-card ph-kpi ph-ok"><div><div class="stat-value ph-v"><?= $pfUsages ?></div><div class="stat-lbl ph-l">Utilisations</div></div></div>
  </div>
  <div class="tpl-toolbar">
    <div class="toolbar-search"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg><input type="search" id="pfSearch" data-tf="q" data-p="pf" placeholder="Rechercher un template..." aria-label="Rechercher un template..."></div>
    <label class="tf-chip"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></svg><select data-tf="statut" data-p="pf" aria-label="Statut"><option value="">Statut</option><option value="actif">Actifs</option><option value="inactif">Inactifs</option></select></label>
    <label class="tf-chip"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="11" width="18" height="10" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg><select data-tf="plan" data-p="pf" aria-label="Abonnement"><option value="">Plan</option><option value="gratuit">Gratuit</option><option value="premium">Payants (tous)</option><?php foreach($abonnements as $a): ?><option value="<?= (int)$a['id'] ?>"><?= htmlspecialchars($a['nom']) ?></option><?php endforeach; ?></select></label>
    <label class="tf-chip"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4v16M7 20l-3-3M7 4l3 3M14 7h7M14 12h5M14 17h3"/></svg><select data-tf="tri" data-p="pf" aria-label="Trier"><option value="">Trier</option><option value="recent">Plus récents</option><option value="ancien">Plus anciens</option><option value="usage">Plus utilisés</option><option value="nom">Nom (A à Z)</option></select></label>
    <button type="button" class="btn-new" onclick="pfOpenCreate()"><svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg><span>Nouveau template</span></button>
  </div>
  <div class="tf-info" id="pfInfo" hidden><span></span><button type="button" data-tf-reset="pf">Réinitialiser les filtres</button></div>
  <?php if(empty($pfTemplates)): ?>
  <div class="empty-state"><svg viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg><p>Aucun template portfolio.</p></div>
  <?php else: ?>
  <div class="tpl-grid" id="pfGrid">
  <?php
    $pfG=['ocean'=>'linear-gradient(135deg,#0ea5e9,#2563eb)','pro'=>'linear-gradient(135deg,#334155,#1e293b)','creative'=>'linear-gradient(135deg,#8b5cf6,#ec4899)','minimal'=>'linear-gradient(135deg,#64748b,#475569)','elegant'=>'linear-gradient(135deg,#a16207,#ca8a04)','dark'=>'linear-gradient(135deg,#1e1b4b,#312e81)','fresh'=>'linear-gradient(135deg,#059669,#10b981)','bold'=>'linear-gradient(135deg,#dc2626,#ea580c)','marron'=>'linear-gradient(135deg,#0ea5e9,#2563eb)','clair'=>'linear-gradient(135deg,#1e1b4b,#334155)','side'=>'linear-gradient(135deg,#8b5cf6,#ec4899)'];
  $pfGList=array_values($pfG);
  // Fonction de slugification ASCII (supprime les accents, garde lettres/chiffres/tirets)
  function pfToUrlSlug($str) {
      $str = mb_strtolower(trim($str), 'UTF-8');
      $str = \Illuminate\Support\Str::ascii($str);
      $str = preg_replace('/[^a-z0-9]+/', '-', $str);
      return trim($str, '-');
  }
  foreach($pfTemplates as $idx=>$tpl):
    $sk=strtolower(str_replace([' ','-','_'],'',$tpl['nom']));
    $g='linear-gradient(135deg,#7b2fff,#4361ee)';
    foreach($pfG as $k=>$v){if(stripos($sk,$k)!==false){$g=$v;break;}}
    if($g==='linear-gradient(135deg,#7b2fff,#4361ee)')$g=$pfGList[$idx%count($pfGList)];
    $ia=(int)($tpl['is_active']??1);$hp=!empty($tpl['abo_id']);
    $pu=BASE_PATH.'/template/'.pfToUrlSlug($tpl['slug']??$tpl['nom']).'/demo';
    $pfJd=htmlspecialchars(json_encode(['id'=>$tpl['id'],'nom'=>$tpl['nom'],'abo_id'=>$tpl['abo_id']??null,'is_active'=>$ia],JSON_UNESCAPED_UNICODE),ENT_QUOTES);
    $nbUtil=(int)($tpl['nb_utilisations']??0);
  ?>
  <div class="tpl-card <?= !$ia?'inactive':'' ?>" id="pfcard-<?= $tpl['id'] ?>"
       data-nom="<?= htmlspecialchars(strtolower($tpl['nom'])) ?>"
       data-actif="<?= $ia?'actif':'inactif' ?>"
       data-abo="<?= !empty($tpl['abo_id'])?'premium':'gratuit' ?>"
       data-plan="<?= (int)($tpl['abo_id'] ?? 0) ?>" data-usage="<?= (int)($tpl['nb_utilisations'] ?? 0) ?>" data-date="<?= (int) strtotime((string)($tpl['created_at'] ?? '')) ?>">
    <div class="tpl-thumb" style="background:<?= $g ?>">
      <?php $vig = 'img/galerie/portfolio-' . preg_replace('/[^a-z0-9]/', '', strtolower(pfToUrlSlug($tpl['slug'] ?? $tpl['nom']))) . '.webp'; ?>
      <?php if (is_file(public_path($vig))): ?><img class="tpl-thumb-img" loading="lazy" decoding="async" width="720" height="450" alt="Modèle <?= htmlspecialchars($tpl['nom']) ?>" src="<?= BASE_PATH . '/' . $vig ?>">
      <?php else: ?><div class="pf-vue"><iframe loading="lazy" tabindex="-1" aria-hidden="true" title="<?= htmlspecialchars($tpl['nom']) ?>" src="<?= $pu ?>"></iframe></div><?php endif; ?>
      <div class="tpl-status-bar">
        <span class="tpl-badge <?= $ia?'active':'inactive' ?>"><svg viewBox="0 0 24 24"><?= $ia?'<polyline points="20 6 9 17 4 12"/>':'<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>' ?></svg><?= $ia?'Actif':'Inactif' ?></span>
        <?php if($hp): ?><span class="tpl-badge premium"><svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg><?= htmlspecialchars($tpl['abo_nom']) ?></span><?php else: ?><span class="tpl-badge free">Gratuit</span><?php endif; ?>
      </div>
      <span class="tpl-usage-badge"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/></svg><?= number_format($nbUtil) ?> utilisation<?= $nbUtil>1?'s':'' ?></span>
    </div>
    <div class="tpl-body">
      <div class="tpl-name"><?= htmlspecialchars($tpl['nom']) ?></div>
      <div class="tpl-meta-row">
        <?php if($hp): ?><span class="tpl-meta-pill abo-pill"><svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg><?= htmlspecialchars($tpl['abo_nom']) ?> &#8212; <?= number_format((float)$tpl['abo_prix'],0,',',' ') ?> <?= htmlspecialchars(\App\Support\Paiement\Devises::nom($tpl['abo_devise']??'XOF')) ?></span>
        <?php else: ?><span class="tpl-meta-pill free-pill"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>Accessible à tous</span><?php endif; ?>
      </div>
    </div>
    <div class="tpl-voir-row">
        <button class="action-btn voir" onclick="openPreview('<?= $pu ?>','<?= htmlspecialchars(addslashes($tpl['nom'])) ?>')"><svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>Aperçu</button>
        <button class="action-btn modif" onclick="pfOuvrirModif(<?= $pfJd ?>)"><svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>Modifier</button>
      </div>
    <div class="tpl-actions-row">
      <?php if($ia): ?><button class="action-btn toggle-off" onclick="pfToggle(<?= $tpl['id'] ?>,0,'<?= htmlspecialchars(addslashes($tpl['nom'])) ?>')"><svg viewBox="0 0 24 24"><path d="M18.36 6.64a9 9 0 11-12.73 0"/><line x1="12" y1="2" x2="12" y2="12"/></svg><span class="btn-lbl">Désactiver</span></button>
      <?php else: ?><button class="action-btn toggle-on" onclick="pfToggle(<?= $tpl['id'] ?>,1,'<?= htmlspecialchars(addslashes($tpl['nom'])) ?>')"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg><span class="btn-lbl">Activer</span></button><?php endif; ?>
      <button class="action-btn del" onclick="pfSupprimer(<?= $tpl['id'] ?>,'<?= htmlspecialchars(addslashes($tpl['nom'])) ?>')"><svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg><span class="btn-lbl">Supprimer</span></button>
    </div>
  </div>
  <?php endforeach; ?>
  </div>
  <div class="no-results" id="pfNoResults"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>Aucun template ne correspond</div>
  <?php endif; ?>
</div>

<!-- CV TAB -->
<div class="tab-panel <?= $activeTab==='cv'?'active':'' ?>" id="tab-cv">
  <div class="stats-row">
    <div class="stat-card ph-kpi ph-ok"><div><div class="stat-value ph-v"><?= $cvTotal ?></div><div class="stat-lbl ph-l">Total</div></div></div>
    <div class="stat-card ph-kpi ph-ok"><div><div class="stat-value ph-v"><?= $cvActive ?></div><div class="stat-lbl ph-l">Actifs</div></div></div>
    <div class="stat-card ph-kpi ph-ok"><div><div class="stat-value ph-v"><?= $cvPremium ?></div><div class="stat-lbl ph-l">Payants</div></div></div>
    <div class="stat-card ph-kpi ph-ok"><div><div class="stat-value ph-v"><?= $cvUsages ?></div><div class="stat-lbl ph-l">CV crées</div></div></div>
  </div>
  <div class="tpl-toolbar">
    <div class="toolbar-search"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg><input type="search" id="cvSearch" data-tf="q" data-p="cv" placeholder="Rechercher un template CV..." aria-label="Rechercher un template CV..."></div>
    <label class="tf-chip"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></svg><select data-tf="statut" data-p="cv" aria-label="Statut"><option value="">Statut</option><option value="actif">Actifs</option><option value="inactif">Inactifs</option></select></label>
    <label class="tf-chip"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="11" width="18" height="10" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg><select data-tf="plan" data-p="cv" aria-label="Abonnement"><option value="">Plan</option><option value="gratuit">Gratuit</option><option value="premium">Payants (tous)</option><?php foreach($abonnements as $a): ?><option value="<?= (int)$a['id'] ?>"><?= htmlspecialchars($a['nom']) ?></option><?php endforeach; ?></select></label>
    <label class="tf-chip"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4v16M7 20l-3-3M7 4l3 3M14 7h7M14 12h5M14 17h3"/></svg><select data-tf="tri" data-p="cv" aria-label="Trier"><option value="">Trier</option><option value="recent">Plus récents</option><option value="ancien">Plus anciens</option><option value="usage">Plus utilisés</option><option value="nom">Nom (A à Z)</option></select></label>
    <button type="button" class="btn-new" onclick="cvOpenCreate()"><svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg><span>Nouveau template CV</span></button>
  </div>
  <div class="tf-info" id="cvInfo" hidden><span></span><button type="button" data-tf-reset="cv">Réinitialiser les filtres</button></div>
  <?php if(empty($cvTemplates)): ?>
  <div class="empty-state"><svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg><p>Aucun template CV.</p></div>
  <?php else: ?>
  <div class="tpl-grid" id="cvGrid">
  <?php
  $cvG=['cvmoderne'=>'linear-gradient(135deg,#667eea,#764ba2)','cvclassique'=>'linear-gradient(135deg,#1a1f36,#2563eb)','cvteal'=>'linear-gradient(135deg,#0d9488,#0891b2)','cvnavy'=>'linear-gradient(135deg,#1e3a5f,#1e40af)','cvgray'=>'linear-gradient(135deg,#374151,#6b7280)','cvgris'=>'linear-gradient(135deg,#374151,#6b7280)','cvorange'=>'linear-gradient(135deg,#ea580c,#f59e0b)','cvrouge'=>'linear-gradient(135deg,#be123c,#e11d48)','cvgreen'=>'linear-gradient(135deg,#15803d,#16a34a)','cvvert'=>'linear-gradient(135deg,#15803d,#16a34a)','cvtwocol'=>'linear-gradient(135deg,#0f766e,#0d9488)'];
  foreach($cvTemplates as $tpl):
    $sk=str_replace('-','',strtolower($tpl['slug']));
    $g=$cvG[$sk]??'linear-gradient(135deg,#667eea,#764ba2)';
    $ia=(int)$tpl['is_active'];$hp=!empty($tpl['abo_id']);
    $pu=BASE_PATH.'/admin/cv_templates/preview/'.htmlspecialchars($tpl['slug']);
    $jd=htmlspecialchars(json_encode(['id'=>$tpl['id'],'nom'=>$tpl['nom'],'slug'=>$tpl['slug'],'file_path'=>$tpl['file_path'],'description'=>$tpl['description']??'','is_active'=>$ia,'abonnement_id'=>$tpl['abo_id'],'preview_img'=>$tpl['preview_img']??''],JSON_UNESCAPED_UNICODE),ENT_QUOTES);
  ?>
  <div class="tpl-card <?= !$ia?'inactive':'' ?>" id="cvcard-<?= $tpl['id'] ?>"
       data-nom="<?= htmlspecialchars(strtolower($tpl['nom'])) ?>"
       data-actif="<?= $ia?'actif':'inactif' ?>"
       data-abo="<?= !empty($tpl['abo_id'])?'premium':'gratuit' ?>"
       data-plan="<?= (int)($tpl['abo_id'] ?? 0) ?>" data-usage="<?= (int)($tpl['nb_utilisations'] ?? 0) ?>" data-date="<?= (int) strtotime((string)($tpl['created_at'] ?? '')) ?>">
    <div class="tpl-thumb" style="background:<?= $g ?>">
      <?php $img = (string) ($tpl['preview_img'] ?? '');
        $cle = basename((string) $tpl['file_path'], '.php');
        $vig = 'img/galerie/cv-' . substr($cle, 2) . '.webp';
        if ($img === '' && is_file(public_path($vig))) { $img = BASE_PATH . '/' . $vig; }
        if ($img !== ''): ?><img src="<?= htmlspecialchars($img) ?>" class="tpl-thumb-img" alt="<?= htmlspecialchars($tpl['nom']) ?>" loading="lazy">
      <?php else: ?><div class="tpl-thumb-placeholder"><svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg><span><?= htmlspecialchars($tpl['nom']) ?></span></div><?php endif; ?>
      <div class="tpl-status-bar">
        <span class="tpl-badge <?= $ia?'active':'inactive' ?>"><svg viewBox="0 0 24 24"><?= $ia?'<polyline points="20 6 9 17 4 12"/>':'<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>' ?></svg><?= $ia?'Actif':'Inactif' ?></span>
        <?php if($hp): ?><span class="tpl-badge premium"><svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg><?= htmlspecialchars($tpl['abo_nom']) ?></span><?php else: ?><span class="tpl-badge free">Gratuit</span><?php endif; ?>
      </div>
      <span class="tpl-usage-badge"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/></svg><?= number_format((int)($tpl['nb_utilisations']??0)) ?> CV</span>
    </div>
    <div class="tpl-body">
      <div class="tpl-name"><?= htmlspecialchars($tpl['nom']) ?></div>
      <div class="tpl-slug-txt">slug: <?= htmlspecialchars($tpl['slug']) ?></div>
      <?php if(!empty($tpl['description'])): ?><div class="tpl-desc-txt"><?= htmlspecialchars($tpl['description']) ?></div><?php endif; ?>
      <div class="tpl-meta-row">
        <?php if($hp): ?><span class="tpl-meta-pill abo-pill"><svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg><?= htmlspecialchars($tpl['abo_nom']) ?> &#8212; <?= number_format((float)$tpl['abo_prix'],0,',',' ') ?> <?= htmlspecialchars(\App\Support\Paiement\Devises::nom($tpl['abo_devise']??'XOF')) ?></span>
        <?php else: ?><span class="tpl-meta-pill free-pill"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>Gratuit</span><?php endif; ?>
      </div>
    </div>
    <div class="tpl-voir-row">
        <button class="action-btn voir" onclick="openPreview('<?= $pu ?>','<?= htmlspecialchars(addslashes($tpl['nom'])) ?>')"><svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>Aperçu</button>
        <button class="action-btn modif" onclick="cvEditTemplate(<?= $jd ?>)"><svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>Modifier</button>
      </div>
    <div class="tpl-actions-row">
      <?php if($ia): ?><button class="action-btn toggle-off" onclick="cvToggle(<?= $tpl['id'] ?>,0,'<?= htmlspecialchars(addslashes($tpl['nom'])) ?>')"><svg viewBox="0 0 24 24"><path d="M18.36 6.64a9 9 0 11-12.73 0"/><line x1="12" y1="2" x2="12" y2="12"/></svg><span class="btn-lbl">Désactiver</span></button>
      <?php else: ?><button class="action-btn toggle-on" onclick="cvToggle(<?= $tpl['id'] ?>,1,'<?= htmlspecialchars(addslashes($tpl['nom'])) ?>')"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg><span class="btn-lbl">Activer</span></button><?php endif; ?>
      <button class="action-btn del" onclick="cvConfirmDelete(<?= $tpl['id'] ?>,'<?= htmlspecialchars(addslashes($tpl['nom'])) ?>')"><svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg><span class="btn-lbl">Supprimer</span></button>
    </div>
  </div>
  <?php endforeach; ?>
  </div>
  <div class="no-results" id="cvNoResults"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>Aucun template ne correspond</div>
  <?php endif; ?>
</div>
</div></div>
<!-- APERCU -->
<div class="preview-overlay" id="previewOverlay" onclick="if(event.target===this)closePreview()">
  <div class="preview-box">
    <div class="preview-header">
      <div class="preview-title"><svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg><span id="previewTitle">Aperçu</span></div>
      <div class="preview-header-actions">
        <a href="#" id="previewOpenLink" target="_blank" class="btn-preview-open" aria-label="Ouvrir dans un onglet"><svg viewBox="0 0 24 24"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg><span>Ouvrir dans un onglet</span></a>
        <button type="button" class="btn-preview-close" aria-label="Fermer l'aperçu" onclick="closePreview()"><svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
      </div>
    </div>
    <div class="preview-body">
      <div class="preview-loading" id="previewLoading"><div class="preview-spinner"></div>Chargement&hellip;</div>
      <iframe class="preview-iframe" id="previewIframe" src="" onload="document.getElementById('previewLoading').style.display='none'"></iframe>
    </div>
  </div>
</div>

<!-- MODAL PORTFOLIO -->
<div class="tm-overlay" id="pfModal" onclick="if(event.target===this)pfCloseModal()">
  <div class="modal">
    <div class="modal-header"><div class="tm-title" id="pfModalTitle">Nouveau template Portfolio</div><button class="modal-close" onclick="pfCloseModal()"><svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button></div>
    <div class="modal-body">
      <input type="hidden" id="pf-mid">
      <div class="mfg"><label class="mfl">Nom du template <span style="color:var(--danger)">*</span></label><input type="text" id="pf-mnom" class="form-control" maxlength="150" placeholder="ex : Portfolio Ocean, Portfolio Pro..."></div>
      <div class="mfg"><label class="mfl">Abonnement requis</label><select id="pf-mabo" class="form-control"><option value="">— Tous les plans (gratuit) —</option><?php foreach($abonnements as $a): ?><option value="<?= $a['id'] ?>"><?= htmlspecialchars($a['nom']) ?> — <?= number_format($a['prix'],0) ?> <?= htmlspecialchars(\App\Support\Paiement\Devises::nom($a['devise'])) ?></option><?php endforeach; ?></select></div>
      <?php if($hasPfIsActive): ?><div id="pf-status-field" style="display:none"><div class="mfg"><label class="mfl">Statut</label><select id="pf-mact" class="form-control"><option value="1">Actif</option><option value="0">Inactif</option></select></div></div><?php endif; ?>
    </div>
    <div class="modal-footer"><button class="btn-cancel" onclick="pfCloseModal()">Annuler</button><button class="btn-save" id="pfBtnSave" onclick="pfSave()"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg><span id="pfBtnTxt">Créer</span></button></div>
  </div>
</div>

<!-- MODAL LETTRE -->
<div class="tm-overlay" id="ltModal" onclick="if(event.target===this)ltFermer()">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="ltModalTitle">
    <div class="modal-header"><div class="tm-title" id="ltModalTitle">Modifier</div><button type="button" class="modal-close" aria-label="Fermer" onclick="ltFermer()"><svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button></div>
    <div class="modal-body">
      <input type="hidden" id="lt-mid">
      <div class="mfg"><label class="mfl" for="lt-mnom">Nom du modèle <span style="color:var(--danger)">*</span></label><input type="text" class="form-control" id="lt-mnom" maxlength="60"></div>
      <div class="mfg"><label class="mfl" for="lt-mdesc">Description</label><textarea class="form-control" id="lt-mdesc" rows="2" maxlength="160"></textarea></div>
      <div class="mfg"><label class="mfl" for="lt-mabo">Abonnement requis</label><select class="form-control" id="lt-mabo"><option value="">&#8212; Tous les plans (gratuit) &#8212;</option><?php foreach($abonnements as $abo): ?><option value="<?= $abo['id'] ?>"><?= htmlspecialchars($abo['nom']) ?> &#8212; <?= number_format((float)$abo['prix'],0,',',' ') ?> <?= htmlspecialchars(\App\Support\Paiement\Devises::nom($abo['devise'])) ?></option><?php endforeach; ?></select></div>
      <div class="mfg"><label class="mfl" for="lt-mact">Statut</label><select class="form-control" id="lt-mact"><option value="1">Actif</option><option value="0">Inactif</option></select></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn-cancel" onclick="ltFermer()">Annuler</button><button type="button" class="btn-save" id="ltBtnSave" onclick="ltEnregistrer()"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg><span>Enregistrer</span></button></div>
  </div>
</div>

<!-- MODAL CV -->
<div class="tm-overlay" id="cvModal" onclick="if(event.target===this)cvCloseModal()">
  <div class="modal">
    <div class="modal-header"><div class="tm-title" id="cvModalTitle">Nouveau template CV</div><button class="modal-close" onclick="cvCloseModal()"><svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button></div>
    <div class="modal-body">
      <input type="hidden" id="cv-mid"><input type="hidden" id="cv-mslug"><input type="hidden" id="cv-mfp"><input type="hidden" id="cv-mact" value="1">
      <div class="mfg"><label class="mfl">Nom du template <span style="color:var(--danger)">*</span></label><input type="text" class="form-control" id="cv-mnom" placeholder="ex : CV Moderne"></div>
      <div class="mfg"><label class="mfl">Abonnement requis</label><select class="form-control" id="cv-mabo"><option value="">&#8212; Tous les plans (gratuit) &#8212;</option><?php foreach($abonnements as $abo): ?><option value="<?= $abo['id'] ?>"><?= htmlspecialchars($abo['nom']) ?> &#8212; <?= number_format((float)$abo['prix'],0,',',' ') ?> <?= htmlspecialchars(\App\Support\Paiement\Devises::nom($abo['devise'])) ?></option><?php endforeach; ?></select></div>
      <!-- Statut : visible uniquement en mode modification -->
      <div id="cv-status-field" style="display:none">
        <div class="mfg"><label class="mfl">Statut</label><select class="form-control" id="cv-mact-vis"><option value="1">Actif</option><option value="0">Inactif</option></select></div>
      </div>
      <!-- Champs avancés cachés (slug, fichier, description, image) — jamais affichés dans le formulaire -->
      <div id="cv-extra-fields" style="display:none;flex-direction:column;gap:.875rem">
        <div class="mfg"><label class="mfl">Slug</label><input type="text" class="form-control" id="cv-mslug-vis" placeholder="cv-moderne"><div class="mfhint">Minuscules et tirets</div></div>
        <div class="mfg"><label class="mfl">Fichier (file_path)</label><input type="text" class="form-control" id="cv-mfp-vis" placeholder="pages/utilisateur/cvtemplates/cvmoderne.php"><div class="mfhint" style="color:#f59e0b;margin-top:.25rem">Dossier correct : <strong>cvtemplates/</strong> (ex: cvmoderne.php, cvclassique.php) — PAS <strong>templates/</strong></div></div>
        <div class="mfg"><label class="mfl">Description</label><textarea class="form-control" id="cv-mdesc" rows="2" placeholder="Design épuré..."></textarea></div>
        <div class="mfg"><label class="mfl">Image de prévisualisation (URL)</label><input type="text" class="form-control" id="cv-mpi" placeholder="https://..."></div>
      </div>
    </div>
    <div class="modal-footer"><button class="btn-cancel" onclick="cvCloseModal()">Annuler</button><button class="btn-save" id="cvBtnSave" onclick="cvSubmit()"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg><span id="cvBtnTxt">Créer</span></button></div>
  </div>
</div>

<!-- CONFIRM -->
<div class="confirm-overlay" id="confirmModal">
  <div class="confirm-box">
    <div class="confirm-icon"><svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg></div>
    <div class="confirm-title">Supprimer le template ?</div>
    <div class="confirm-sub" id="confirmSub">Cette action est irréversible.</div>
    <div class="confirm-actions"><button class="btn-confirm-cancel" onclick="closeConfirm()">Annuler</button><button class="btn-confirm-del" id="btnConfirmDel">Supprimer</button></div>
  </div>
</div>
<div id="toast"><svg viewBox="0 0 24 24" id="toastIcon"><polyline points="20 6 9 17 4 12"/></svg><span id="toastMsg">OK</span></div>

<script>
const BASE = '<?= BASE_PATH ?>';
function switchTab(tab,btn){
  document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));
  document.querySelectorAll('.tab-panel').forEach(p=>p.classList.remove('active'));
  document.getElementById('tab-'+tab).classList.add('active');
  btn.classList.add('active');
  history.replaceState(null,'',location.pathname+'?tab='+tab);
  try{sessionStorage.setItem('ph_tpl_tab',tab);}catch(e){}
  document.cookie='ph_tpl_tab='+tab+';path=/;max-age=31536000;samesite=lax';
  ltAjuster();
}
function tabsHauteur(){const t=document.querySelector('.content>.tabs-bar');if(t)document.documentElement.style.setProperty('--tabs-h',t.offsetHeight+'px');}
window.addEventListener('resize',tabsHauteur);
document.addEventListener('DOMContentLoaded',tabsHauteur);
function ltAjuster(){document.querySelectorAll('.pf-vue').forEach(v=>{if(v.clientWidth)v.firstElementChild.style.transform='scale('+v.clientWidth/1280+')';});document.querySelectorAll('.lt-vue').forEach(v=>{if(v.clientWidth)v.firstElementChild.style.transform='scale('+v.clientWidth/794+')';});}
window.addEventListener('resize',ltAjuster);
document.addEventListener('DOMContentLoaded',ltAjuster);
async function ltToggle(k,on,b){b.disabled=true;
  const r=await apiFetch('/admin/templates',{lettre:k,actif:on});
  showToast(r.message,r.success?'success':'error');
  if(r.success)phLiveSwap(['#tab-lettre']);else b.disabled=false;}
function ltModifier(t){const g=i=>document.getElementById(i);g('lt-mid').value=t.k;g('lt-mnom').value=t.nom;g('lt-mdesc').value=t.description;g('lt-mabo').value=t.plan||'';g('lt-mact').value=t.actif?'1':'0';g('ltModalTitle').textContent='Modifier — '+t.nom;g('ltModal').classList.add('open');document.body.style.overflow='hidden';}
function ltFermer(){document.getElementById('ltModal').classList.remove('open');document.body.style.overflow='';}
async function ltEnregistrer(){const v=i=>document.getElementById(i).value,b=document.getElementById('ltBtnSave');if(!v('lt-mnom').trim()){showToast('Nom requis','error');return;}b.disabled=true;
  const r=await apiFetch('/admin/templates',{lettre:v('lt-mid'),nom:v('lt-mnom').trim(),description:v('lt-mdesc').trim(),plan:Number(v('lt-mabo'))||0,actif:Number(v('lt-mact'))});
  b.disabled=false;showToast(r.message,r.success?'success':'error');if(r.success){ltFermer();phLiveSwap(['#tab-lettre']);}}
function openPreview(url,name){const o=document.getElementById('previewOverlay'),i=document.getElementById('previewIframe'),l=document.getElementById('previewLoading'),t=document.getElementById('previewTitle'),a=document.getElementById('previewOpenLink');t.textContent=name?'Aperçu — '+name:'Aperçu';l.style.display='flex';i.src='';a.href=url;o.classList.add('open');document.body.style.overflow='hidden';setTimeout(()=>{i.src=url;},80);}
function closePreview(){document.getElementById('previewOverlay').classList.remove('open');document.getElementById('previewIframe').src='';document.body.style.overflow='';}

/* === FILTRES (portfolios : pf, CV : cv) === */
const TF={pf:{q:'',statut:'',plan:'',tri:''},cv:{q:'',statut:'',plan:'',tri:''},lt:{q:'',statut:'',plan:'',tri:''}};
const tfNorm=s=>(s||'').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').trim();
function tfApply(p){
  const f=TF[p], grid=document.getElementById(p+'Grid');
  document.querySelectorAll('[data-tf][data-p="'+p+'"]').forEach(el=>{const k=el.dataset.tf;if(el.value!==f[k])el.value=f[k];if(k!=='q')el.parentNode.classList.toggle('on',!!f[k]);});
  if(!grid)return;
  const cards=Array.from(grid.querySelectorAll('.tpl-card')), q=tfNorm(f.q);
  cards.forEach((c,i)=>{if(c.dataset.i===undefined)c.dataset.i=i;});
  let n=0;
  cards.forEach(c=>{const d=c.dataset, ok=(!q||tfNorm(d.nom).includes(q))&&(!f.statut||d.actif===f.statut)&&(!f.plan||d.abo===f.plan||d.plan===f.plan);c.style.display=ok?'':'none';if(ok)n++;});
  const num=(c,k)=>Number(c.dataset[k])||0;
  const tri={recent:(a,b)=>num(b,'date')-num(a,'date'),ancien:(a,b)=>num(a,'date')-num(b,'date'),usage:(a,b)=>num(b,'usage')-num(a,'usage'),nom:(a,b)=>a.dataset.nom.localeCompare(b.dataset.nom,'fr')}[f.tri]||((a,b)=>num(a,'i')-num(b,'i'));
  cards.slice().sort(tri).forEach(c=>grid.appendChild(c));
  const nr=document.getElementById(p+'NoResults');if(nr)nr.style.display=n===0?'block':'none';
  const info=document.getElementById(p+'Info');
  if(info){info.hidden=!(f.q||f.statut||f.plan);info.querySelector('span').textContent=n+' sur '+cards.length+' template'+(cards.length>1?'s':'');}
}
function tfChange(e){const el=e.target.closest&&e.target.closest('[data-tf]');if(!el)return;TF[el.dataset.p][el.dataset.tf]=el.value;tfApply(el.dataset.p);}
document.addEventListener('input',tfChange);
document.addEventListener('change',tfChange);
document.addEventListener('click',e=>{const b=e.target.closest('[data-tf-reset]');if(!b)return;const p=b.dataset.tfReset;Object.assign(TF[p],{q:'',statut:'',plan:''});tfApply(p);});
// après un enregistrement, le contenu des onglets est remplacé sans rechargement : les filtres choisis sont remis
/* Après actualisation : même onglet (Portfolios ou CV), même recherche et mêmes filtres. */
(function(){
  let tab=new URLSearchParams(location.search).get('tab'), tf=null;
  try{tab=tab||sessionStorage.getItem('ph_tpl_tab');tf=JSON.parse(sessionStorage.getItem('ph_tpl_tf'));}catch(e){}
  const ordre=['portfolio','cv','lettre'];
  if(!ordre.includes(tab))tab=<?= json_encode($activeTab) ?>;
  switchTab(tab,document.querySelectorAll('.tabs-bar .tab-btn')[ordre.indexOf(tab)]);
  if(tf){['pf','cv','lt'].forEach(p=>{Object.assign(TF[p],tf[p]||{});tfApply(p);});}
  window.addEventListener('pagehide',()=>{try{sessionStorage.setItem('ph_tpl_tf',JSON.stringify(TF));}catch(e){}});
})();
document.addEventListener('live:updated',()=>{tfApply('pf');tfApply('cv');tfApply('lt');ltAjuster();});

/* === CRUD PF === */
function pfOpenCreate(){document.getElementById('pf-mid').value='';document.getElementById('pf-mnom').value='';document.getElementById('pf-mabo').value='';const sa=document.getElementById('pf-mact');if(sa)sa.value='1';const sf=document.getElementById('pf-status-field');if(sf)sf.style.display='none';document.getElementById('pfModalTitle').textContent='Nouveau template Portfolio';document.getElementById('pfBtnTxt').textContent='Créer le template';document.getElementById('pfModal').classList.add('open');document.body.style.overflow='hidden';setTimeout(()=>document.getElementById('pf-mnom').focus(),50);}
function pfOuvrirModif(t){document.getElementById('pf-mid').value=t.id;document.getElementById('pf-mnom').value=t.nom||'';document.getElementById('pf-mabo').value=t.abo_id||'';const sa=document.getElementById('pf-mact');if(sa){sa.value=t.is_active?'1':'0';const sf=document.getElementById('pf-status-field');if(sf)sf.style.display='block';}document.getElementById('pfModalTitle').textContent='Modifier — '+t.nom;document.getElementById('pfBtnTxt').textContent='Enregistrer';document.getElementById('pfModal').classList.add('open');document.body.style.overflow='hidden';}
function pfCloseModal(){document.getElementById('pfModal').classList.remove('open');document.body.style.overflow='';}
async function pfSave(){const id=document.getElementById('pf-mid').value,nom=document.getElementById('pf-mnom').value.trim(),abo=document.getElementById('pf-mabo').value;const sA=document.getElementById('pf-mact');if(!nom){showToast('Nom requis','error');return;}const btn=document.getElementById('pfBtnSave');btn.disabled=true;const p={nom,abonnement_id:abo||null};if(id)p.id=id;if(sA)p.is_active=parseInt(sA.value);const ep=id?'/api/admin/templates/update':'/api/admin/templates/create';const r=await apiFetch(ep,p);if(r.success){showToast(id?'Modifié !':'Template créé !','success');pfCloseModal();phLiveSwap(['#tab-portfolio','#tab-cv','.tab-count']);}else showToast(r.message||'Erreur','error');btn.disabled=false;}
async function pfToggle(id,act,name){const r=await apiFetch('/api/admin/templates/update',{id,is_active:act});if(r.success){showToast((act?'Activé':'Désactivé')+' : '+name,'success');phLiveSwap(['#tab-portfolio','#tab-cv','.tab-count']);}else showToast(r.message||'Erreur','error');}
function pfSupprimer(id,nom){document.getElementById('confirmSub').textContent='Supprimer "'+nom+'" ?';document.getElementById('btnConfirmDel').onclick=()=>pfDoDelete(id);document.getElementById('confirmModal').classList.add('open');document.body.style.overflow='hidden';}
async function pfDoDelete(id){closeConfirm();const c=document.getElementById('pfcard-'+id),remettre=phOter(c),r=await apiFetch('/api/admin/templates/delete',{id});if(r.success){showToast('Supprimé','success');if(c)c.remove();}else{remettre();showToast(r.message||'Erreur','error');}}

/* === CRUD CV === */
function cvOpenCreate(){document.getElementById('cv-mid').value='';document.getElementById('cv-mnom').value='';document.getElementById('cv-mslug').value='';document.getElementById('cv-mfp').value='';document.getElementById('cv-mact').value='1';document.getElementById('cv-mabo').value='';document.getElementById('cv-extra-fields').style.display='none';document.getElementById('cv-status-field').style.display='none';document.getElementById('cvModalTitle').textContent='Nouveau template CV';document.getElementById('cvBtnTxt').textContent='Créer le template';document.getElementById('cvModal').classList.add('open');document.body.style.overflow='hidden';setTimeout(()=>document.getElementById('cv-mnom').focus(),50);}
function cvEditTemplate(t){document.getElementById('cv-mid').value=t.id||'';document.getElementById('cv-mnom').value=t.nom||'';document.getElementById('cv-mslug').value=t.slug||'';document.getElementById('cv-mfp').value=t.file_path||'';document.getElementById('cv-mact').value=t.is_active?'1':'0';document.getElementById('cv-mabo').value=t.abonnement_id||'';/* Pré-remplir les champs cachés avancés sans les afficher */document.getElementById('cv-mslug-vis').value=t.slug||'';document.getElementById('cv-mfp-vis').value=t.file_path||'';document.getElementById('cv-mdesc').value=t.description||'';document.getElementById('cv-mpi').value=t.preview_img||'';/* N'afficher que le champ statut */document.getElementById('cv-extra-fields').style.display='none';document.getElementById('cv-status-field').style.display='block';document.getElementById('cv-mact-vis').value=t.is_active?'1':'0';document.getElementById('cvModalTitle').textContent='Modifier — '+t.nom;document.getElementById('cvBtnTxt').textContent='Enregistrer';document.getElementById('cvModal').classList.add('open');document.body.style.overflow='hidden';}
function cvCloseModal(){document.getElementById('cvModal').classList.remove('open');document.body.style.overflow='';}
document.getElementById('cv-mslug-vis').addEventListener('input',function(){document.getElementById('cv-mslug').value=this.value;});
async function cvSubmit(){const id=document.getElementById('cv-mid').value,nom=document.getElementById('cv-mnom').value.trim(),abo=document.getElementById('cv-mabo').value||null;if(!nom){showToast('Le nom est obligatoire','error');return;}let slug,fp,desc='',pi='',act=1;if(id){slug=document.getElementById('cv-mslug-vis').value.trim()||document.getElementById('cv-mslug').value.trim();fp=document.getElementById('cv-mfp-vis').value.trim()||document.getElementById('cv-mfp').value.trim();desc=document.getElementById('cv-mdesc').value.trim();pi=document.getElementById('cv-mpi').value.trim();act=parseInt(document.getElementById('cv-mact-vis').value);document.getElementById('cv-mslug').value=slug;document.getElementById('cv-mfp').value=fp;document.getElementById('cv-mact').value=act;}else{slug=nom.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'');fp='pages/utilisateur/cvtemplates/cv'+slug.replace(/^cv-?/,'')+'.php';act=1;}if(!slug||!fp){showToast('Slug et fichier sont requis','error');return;}const btn=document.getElementById('cvBtnSave');btn.disabled=true;const url=id?BASE+'/api/admin/cv_templates/'+id:BASE+'/api/admin/cv-templates';try{const r=await fetch(url,{method:id?'PUT':'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({nom,slug,file_path:fp,description:desc,preview_img:pi,abonnement_id:abo,is_active:act})});const d=await r.json();if(d.success){showToast(id?'Mis à jour !':'Créé !','success');cvCloseModal();phLiveSwap(['#tab-portfolio','#tab-cv','.tab-count']);}else showToast(d.message||'Erreur','error');}catch(e){showToast('Erreur réseau','error');}finally{btn.disabled=false;}}
async function cvToggle(id,act,name){try{const r=await fetch(BASE+'/api/admin/cv_templates/'+id+'/toggle',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({is_active:act})});const d=await r.json();if(d.success){showToast((act?'Activé':'Désactivé')+' : '+name,'success');phLiveSwap(['#tab-portfolio','#tab-cv','.tab-count']);}else showToast(d.message||'Erreur','error');}catch(e){showToast('Erreur réseau','error');}}
function cvConfirmDelete(id,name){document.getElementById('confirmSub').textContent='Supprimer "'+name+'" ?';document.getElementById('btnConfirmDel').onclick=()=>cvDoDelete(id);document.getElementById('confirmModal').classList.add('open');document.body.style.overflow='hidden';}
async function cvDoDelete(id){closeConfirm();const c=document.getElementById('cvcard-'+id),remettre=phOter(c);try{const r=await fetch(BASE+'/api/admin/cv_templates/'+id,{method:'DELETE'});const d=await r.json();if(d.success){showToast('Supprimé','success');if(c)c.remove();}else{remettre();showToast(d.message||'Erreur','error');}}catch(e){remettre();showToast('Erreur réseau','error');}}

/* === UTILS === */
function closeConfirm(){document.getElementById('confirmModal').classList.remove('open');document.body.style.overflow='';}
function rm(id){const c=document.getElementById(id);if(c){c.style.transition='all .3s';c.style.opacity='0';c.style.transform='scale(.95)';setTimeout(()=>c.remove(),300);}}
async function apiFetch(ep,data){try{const r=await fetch(BASE+ep,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)});return await r.json();}catch(e){return{success:false,message:'Erreur réseau'};}}
let _tt;function showToast(msg,type='success'){const t=document.getElementById('toast'),ic=document.getElementById('toastIcon');document.getElementById('toastMsg').textContent=msg;t.className=type;ic.innerHTML=type==='success'?'<polyline points="20 6 9 17 4 12"/>':'<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>';t.classList.add('show');clearTimeout(_tt);_tt=setTimeout(()=>t.classList.remove('show'),3500);}
document.addEventListener('keydown',e=>{if(e.key==='Escape'){pfCloseModal();cvCloseModal();ltFermer();closeConfirm();closePreview();}});
</script>
<?php adminFooterScripts(); ?>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>
