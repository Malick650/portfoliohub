<?php
/**
 * Banc d'essai « Mes lettres » : rend le VRAI composant de la liste (resources/views/user/partials/letter-list.php) et la VRAIE fenêtre « Partager »
 * dans une page minimale (sans base de données ni menu réel). Usage : php render_letterlist.php [scénario]
 *   normal  : 5 lettres (un modèle chacune), 2 partagées avec moi (lecture / modification)
 *   vide    : aucune lettre
 *   limite  : limite de lettres atteinte (pas de bouton « Nouvelle lettre »)
 *   xss     : noms et textes hostiles (tout doit être échappé)
 */
$root = dirname(__DIR__, 3);
if (! function_exists('resource_path')) { function resource_path(string $p = ''): string { return dirname(__DIR__, 3) . '/resources/' . $p; } }   // composant rendu sans Laravel
if (! function_exists('public_path')) { function public_path(string $p = ''): string { return dirname(__DIR__, 3) . '/public/' . $p; } }
define('BASE_PATH', '');
require_once dirname(__DIR__, 3) . '/app/Support/Heure.php';   // dates à l'heure du Bénin (D-112)
$scn = $argv[1] ?? 'normal';
$row = static fn (int $id, string $name, string $tpl, string $accent, string $poste, string $ent, string $lang = 'fr', string $date = '2026-12-06 10:00:00'): array => [
    'id' => $id, 'doc_name' => $name, 'has_name' => true, 'template' => $tpl, 'accent' => $accent, 'langue' => $lang, 'poste' => $poste, 'entreprise' => $ent,
    'sender' => 'Awa Koné', 'excerpt' => '', 'page' => 'a4', 'access' => 'owner', 'updated_at' => $date, 'created_at' => $date,
];
$userLetters = [];
$sharedLetters = [];
$limitReached = false;
if ($scn === 'normal' || $scn === 'limite') {
    $userLetters = [
        $row(1, 'Lettre — Banque Atlantique', 'classique', '#667eea', 'Développeuse web', 'Banque Atlantique Bénin'),
        $row(2, 'Lettre — MTN', 'moderne', '#667eea', 'Chef de projet digital', 'MTN Bénin', 'fr', '2026-12-05 09:00:00'),
        $row(3, 'Application — Acme Ltd', 'elegant', '#5b4b8a', 'Product designer', 'Acme Ltd', 'en', '2026-12-04 09:00:00'),
        $row(4, 'Lettre — sans entreprise', 'minimal', '#0f766e', 'Comptable', '', 'fr', '2026-12-03 09:00:00'),
        $row(5, 'Lettre — Orange (nom très long pour vérifier que le texte ne déborde jamais de la carte ni de la ligne sur un écran étroit)', 'bandeau', '#764ba2', 'Responsable communication et relations publiques', 'Orange Côte d\'Ivoire', 'fr', '2026-12-02 09:00:00'),
    ];
    $sharedLetters = [
        ['id' => 8, 'doc_name' => 'Lettre de Kofi', 'template' => 'classique', 'accent' => '#667eea', 'langue' => 'fr', 'poste' => 'Infirmier', 'entreprise' => 'CHU', 'access' => 'edit', 'owner_fullname' => 'Kofi Mensah', 'updated_at' => '2026-12-01 10:00:00', 'created_at' => '2026-12-01 10:00:00'],
        ['id' => 9, 'doc_name' => 'Lettre en lecture seule', 'template' => 'moderne', 'accent' => '#2563eb', 'langue' => 'fr', 'poste' => '', 'entreprise' => '', 'access' => 'view', 'owner_fullname' => 'Ama', 'updated_at' => '2026-11-30 10:00:00', 'created_at' => '2026-11-30 10:00:00'],
    ];
    $limitReached = $scn === 'limite';
}
if ($scn === 'xss') {
    $userLetters = [$row(1, '<img src=x onerror=window.__xss=1>', 'classique', '"><script>window.__xss=2</script>', '<b>Dev</b>', '"onmouseover="window.__xss=3')];
    $sharedLetters = [['id' => 8, 'doc_name' => '</li><script>window.__xss=4</script>', 'template' => 'bandeau"><i>', 'accent' => 'red;background:url(x)', 'langue' => 'fr', 'poste' => '', 'entreprise' => '', 'access' => 'view', 'owner_fullname' => '<img src=x onerror=window.__xss=5>', 'updated_at' => '2026-11-30 10:00:00', 'created_at' => '2026-11-30 10:00:00']];
}
$letterMax = 50;

ob_start();
include $root . '/resources/views/user/partials/letter-list.php';
$list = ob_get_clean();
ob_start();
include $root . '/resources/views/user/partials/share-modal.php';
$modal = ob_get_clean();
$boot = [
    'base' => '', 'max' => 50, 'autoNew' => ($argv[2] ?? '') === 'auto',
    'urls' => ['create' => '/api/utilisateur/lettres/create', 'rename' => '/api/utilisateur/lettres/{id}/rename', 'duplicate' => '/api/utilisateur/lettres/{id}/duplicate', 'remove' => '/api/utilisateur/lettres/{id}/delete', 'offers' => '/api/utilisateur/lettres/offres'],
    'cvs' => $scn === 'vide' ? [] : [['id' => 31, 'label' => 'CV Développeuse'], ['id' => 32, 'label' => 'Awa Koné — Comptable']],
    'langs' => ['fr' => 'Français', 'en' => 'English', 'es' => 'Español', 'de' => 'Deutsch', 'pt' => 'Português', 'it' => 'Italiano'],
];
?><!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Banc d'essai — Mes lettres</title>
<link rel="stylesheet" href="/css/ph-buttons.css"><link rel="stylesheet" href="/css/ph-toast.css"><link rel="stylesheet" href="/css/cv-list.css"><link rel="stylesheet" href="/css/letter-list.css">
<style>
:root{--sidebar-w:268px;--header-h:68px}
*{box-sizing:border-box}
body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#f3f2ef;color:#1a1a2e;min-height:100vh}
.side{position:fixed;left:0;top:0;bottom:0;width:var(--sidebar-w);background:#1c1c1f;color:#fff;padding:20px}
.main{margin-left:var(--sidebar-w);padding-top:var(--header-h);min-width:0}
.topbar{position:fixed;left:var(--sidebar-w);right:0;top:0;height:var(--header-h);background:#f3f2ef;border-bottom:1px solid #e3e5f0;display:flex;align-items:center;padding:0 28px;font-weight:800}
@media(max-width:1024px){.side{display:none}.main{margin-left:0}.topbar{left:0;padding:0 14px}}
</style></head>
<body class="cv-page lt-list-page">
<div class="side">Menu</div>
<div class="main"><header class="topbar">Lettres de motivation</header>
<main class="lt-content"><?= $list ?></main></div>
<?= $modal ?>
<div id="toast" role="status" aria-live="polite"><span id="toastMsg"></span></div>
<script>window.PH_LETTERS = <?= json_encode($boot, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="/js/ph-toast.js"></script><script src="/js/share-modal.js"></script><script src="/js/letter/letter-list.js"></script>
</body></html>
