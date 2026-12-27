<?php
/**
 * Banc d'essai « Mes CV » : rend le VRAI composant resources/views/user/partials/cv-list.php avec des données d'exemple, dans une page qui reprend
 * la mise en page de la vraie (barre latérale à gauche ≥ 1025 px, .content, .cv-form-grid / .cv-form-col), SANS base de données.
 * La fenêtre « Partager » (balisage + script) est EXTRAITE de resources/views/user/cv-editor.php : on teste le vrai code, pas une copie.
 *
 * Usage : php tests/cv-studio/e2e/render_cvlist.php [scénario]
 *   normal (défaut) : 4 CV (publié avec photo, brouillon, quota atteint avec lien de paiement, nom long renommé) + 2 CV partagés
 *   vide            : aucun CV
 *   limite          : limite de CV du plan atteinte (pas de carte « nouveau », « Dupliquer » masqué)
 *   editeur         : page en mode éditeur (la liste doit être masquée)
 *   xss             : noms et titres hostiles (balises, script) : tout doit s'afficher comme TEXTE
 */
define('BASE_PATH', '');
require_once dirname(__DIR__, 3) . '/app/Support/Heure.php';   // dates à l'heure du Bénin (D-112)
$root = dirname(__DIR__, 3);
if (! function_exists('resource_path')) { function resource_path(string $p = ''): string { return dirname(__DIR__, 3) . '/resources/' . $p; } }   // composant rendu sans Laravel
if (! function_exists('public_path')) { function public_path(string $p = ''): string { return dirname(__DIR__, 3) . '/public/' . $p; } }
$scenario = $argv[1] ?? 'normal';

$nb_tentatives_modification = 5;
$prix_creation_cv = 2000;
$devise_cv = 'XOF';
$cvId = $scenario === 'editeur' ? 1 : 0;
$cv_limit_reached = $scenario === 'limite';
$userCvList = [];
$sharedCvList = [];
if ($scenario === 'xss') {
    $userCvList = [['id' => 7, 'slug' => 'x"><img src=x onerror=window.__xss=3>', 'doc_name' => '"><img src=x onerror=window.__xss=1>Nom', 'prenom' => '<b>A</b>', 'nom' => '<i>B</i>', 'titre_poste' => '<script>window.__xss=2</script>Poste', 'est_publie' => 1, 'photo_path' => 'x" onerror="window.__xss=4', 'updated_at' => '2026-12-06 10:00:00', 'created_at' => '2026-12-06 10:00:00', 'nb_modifications' => 0]];
    $sharedCvList = [['id' => 8, 'slug' => 'ok', 'doc_name' => '', 'prenom' => '<u>C</u>', 'nom' => 'D', 'titre_poste' => '', 'est_publie' => 1, 'photo_path' => '', 'updated_at' => '2026-12-06 10:00:00', 'access_level' => 'view', 'collab_nb_modifications' => 0, 'owner_fullname' => '<img src=x onerror=window.__xss=5>']];
} elseif ($scenario !== 'vide') {
    $userCvList = [
        ['id' => 1, 'slug' => 'awa-kone', 'doc_name' => '', 'prenom' => 'Awa', 'nom' => 'Koné', 'titre_poste' => 'Développeuse web full-stack', 'est_publie' => 1, 'photo_path' => '__avatar.png', 'updated_at' => '2026-12-06 10:20:00', 'created_at' => '2026-11-01 09:00:00', 'nb_modifications' => 1],
        ['id' => 2, 'slug' => 'moussa-diallo', 'doc_name' => '', 'prenom' => 'Moussa', 'nom' => 'Diallo', 'titre_poste' => '', 'est_publie' => 0, 'photo_path' => '', 'updated_at' => '2026-12-01 18:00:00', 'created_at' => '2026-11-20 09:00:00', 'nb_modifications' => 0],
        ['id' => 3, 'slug' => 'fatou-sow', 'doc_name' => '', 'prenom' => 'Fatou', 'nom' => 'Sow', 'titre_poste' => 'Chargée de communication digitale', 'est_publie' => 1, 'photo_path' => '', 'updated_at' => '2026-11-28 08:15:00', 'created_at' => '2026-11-10 09:00:00', 'nb_modifications' => 5],
        ['id' => 4, 'slug' => 'ismael-adjovi', 'doc_name' => 'Candidature chef de projet – Banque Atlantique Bénin (version courte)', 'prenom' => 'Malick Ismaël', 'nom' => 'Adjovi-Houngbadji', 'titre_poste' => 'Spécialiste en marketing digital et développeur web', 'est_publie' => 0, 'photo_path' => '', 'updated_at' => '2026-11-15 12:00:00', 'created_at' => '2026-11-15 12:00:00', 'nb_modifications' => 2],
    ];
    $sharedCvList = [
        ['id' => 21, 'slug' => 'kofi-mensah', 'doc_name' => '', 'prenom' => 'Kofi', 'nom' => 'Mensah', 'titre_poste' => 'Comptable', 'est_publie' => 1, 'photo_path' => '', 'updated_at' => '2026-12-03 09:00:00', 'access_level' => 'edit', 'collab_nb_modifications' => 0, 'owner_fullname' => 'Kofi Mensah'],
        ['id' => 22, 'slug' => 'adjoa-tete', 'doc_name' => '', 'prenom' => 'Adjoa', 'nom' => 'Tété', 'titre_poste' => 'Infirmière', 'est_publie' => 1, 'photo_path' => '', 'updated_at' => '2026-12-02 09:00:00', 'access_level' => 'view', 'collab_nb_modifications' => 0, 'owner_fullname' => 'Adjoa Tété'],
    ];
}
$nb_cvs_total = count($userCvList) + count($sharedCvList);

/* Fenêtre « Partager » : le VRAI composant (partial + script externe), partagé avec la page « Mes lettres » */
ob_start();
include $root . '/resources/views/user/partials/share-modal.php';
$modal = ob_get_clean();

ob_start();
include $root . '/resources/views/user/partials/cv-list.php';
$list = ob_get_clean();
$mode = $cvId > 0 ? 'cv-editor-mode' : 'cv-list-mode';
?><!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Banc d'essai — Mes CV</title>
<link rel="stylesheet" href="/css/ph-buttons.css"><link rel="stylesheet" href="/css/cv-list.css">
<style>
:root{--sidebar-w:268px;--header-h:68px;--accent:#667eea;--text:#1a1a2e}
*{box-sizing:border-box}
body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#f4f3ff;color:#1a1a2e;min-height:100vh}
.side{position:fixed;left:0;top:0;bottom:0;width:var(--sidebar-w);background:#1c1c1f;color:#fff;padding:20px}
.main{margin-left:var(--sidebar-w);padding-top:var(--header-h);min-width:0}
.topbar{position:fixed;left:var(--sidebar-w);right:0;top:0;height:var(--header-h);background:#f4f3ff;border-bottom:1px solid #e3e5f0;display:flex;align-items:center;padding:0 28px;font-weight:800}
.t-list{display:none}.t-edit{display:inline}
.btn-save-topbar,.btn-save-topbar-icon{display:inline-flex;padding:8px 14px;background:#667eea;color:#fff;border-radius:8px;margin-left:auto}.btn-save-topbar-icon{display:none}
.content{padding:24px 28px}
.dash-welcome h1{margin:0 0 4px;font-size:1.9rem}.dash-welcome h1 em{font-style:normal}.dash-welcome p{margin:0 0 18px;color:#6b7280}
.cv-form-grid{display:grid;grid-template-columns:1fr;gap:20px;align-items:start}.cv-form-col{min-width:0}.cv-preview-panel{display:none}
.panel{background:#fff;border:1px solid #e3e5f0;border-radius:16px;padding:20px;margin-bottom:16px}
#toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%);background:#1a1a2e;color:#fff;padding:10px 16px;border-radius:10px;z-index:20000;display:none}#toast.show{display:block}
@media(max-width:1024px){.side{display:none}.main{margin-left:0}.topbar{left:0;padding:0 14px}.content{padding:16px}}
@media(max-width:600px){:root{--header-h:56px}.content{padding:12px 10px;max-width:100%;overflow-x:hidden}.dash-welcome h1{font-size:1.65rem}}
</style></head>
<body class="cv-page <?= $mode ?>">
<div class="side">Menu</div>
<div class="main">
<header class="topbar"><span class="t-edit">Créer un CV</span><span class="t-list">Mes CV</span><span class="btn-save-topbar">Enregistrer</span><span class="btn-save-topbar-icon">💾</span></header>
<div class="content">
<div class="dash-welcome"><h1><em class="t-edit">Créer un </em><em class="t-list">Mes </em><span>CV</span></h1><p>Construisez un CV professionnel</p></div>
<div class="cv-form-grid"><div class="cv-form-col">
<?= $list ?>
<div class="panel" id="legacyForm"><h3>Informations personnelles</h3><p>Formulaire de création (visible seulement dans l'éditeur).</p></div>
</div><div class="cv-preview-panel">Aperçu</div></div>
</div></div>
<?= $modal ?>
<div id="toast"></div>
<script>
window.CV_STUDIO_BOOT = { urls: { rename: '/api/utilisateur/cv/rename', duplicate: '/api/utilisateur/cv/duplicate' }, options: {}, cv: {} };
window.showToast = function (m, t) { var e = document.getElementById('toast'); e.textContent = m; e.className = 'show ' + (t || ''); window.__lastToast = { m: m, t: t }; clearTimeout(window.__tt); window.__tt = setTimeout(function () { e.className = ''; }, 2500); };
window.customConfirm = function () { window.__confirmed = (window.__confirmed || 0) + 1; return Promise.resolve(true); };
window.openInlinePreview = function (u, t) { window.__preview = { url: u, title: t }; };
</script>
<script src="/js/cv-studio/studio.core.js"></script>
<script src="/js/cv-studio/studio.list.js"></script>
<script src="/js/share-modal.js"></script>
</body></html>
