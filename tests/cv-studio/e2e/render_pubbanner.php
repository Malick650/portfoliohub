<?php
/**
 * Banc d'essai « Votre CV est publié ! » : rend le VRAI composant resources/views/user/partials/cv-published-banner.php dans une page qui reprend
 * la mise en page de l'éditeur (zone .content), avec les VRAIES feuilles public/css/ph-buttons.css et public/css/cv-studio.css. Aucune base de données.
 *
 * Usage : php tests/cv-studio/e2e/render_pubbanner.php [scénario] [mode]
 *   scénario : normal (défaut) · long (adresse très longue) · xss (identifiant hostile)
 *   mode     : liste (défaut, page ordinaire) · editeur (body.cv-editor-mode : ordinateur ≥ 1025 px = barre d'état compacte)
 */
define('BASE_PATH', '');
$root = dirname(__DIR__, 3);
$scenario = $argv[1] ?? 'normal';
$editor = ($argv[2] ?? 'liste') === 'editeur';

$pfSlug = match ($scenario) {
    'long' => 'malick-ismael-adjovi-houngbadji-developpeur-web-et-specialiste-en-marketing-digital-2026',
    'xss' => "x');window.__xss=1;//\"><img src=x onerror=window.__xss=2>",
    default => 'awa-kone',
};
// Simule request()->getSchemeAndHttpHost() (ce script ne démarre pas Laravel)
if (! function_exists('request')) {
    function request(): object { return new class { public function getSchemeAndHttpHost(): string { return 'https://portfoliohub.example'; } }; }
}
ob_start();
include $root . '/resources/views/user/partials/cv-published-banner.php';
$banner = ob_get_clean();
?><!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Banc d'essai — bandeau « CV publié »</title>
<link rel="stylesheet" href="/css/ph-buttons.css"><link rel="stylesheet" href="/css/cv-studio.css">
<style>
:root{--sidebar-w:268px;--header-h:68px;--accent:#667eea;--grad:linear-gradient(135deg,#667eea,#764ba2);--text:#1a1a2e;--text-2:#6b7280;--border-card:#e3e5f0;--bg-card:#fff;--radius:14px}
*{box-sizing:border-box}
body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#f4f3ff;color:#1a1a2e;min-height:100vh}
.main{padding-top:var(--header-h);min-width:0}.topbar{position:fixed;left:0;right:0;top:0;height:var(--header-h);background:#1c1c1f;color:#fff;display:flex;align-items:center;padding:0 20px}
.content{padding:24px 28px}.cv-form-grid{display:block}.form-block{height:120px;border-radius:14px;background:#fff;border:1px solid #e3e5f0;margin-top:14px}
@media(max-width:1024px){.content{padding:16px}}@media(max-width:600px){:root{--header-h:56px}.content{padding:12px 10px}}
</style></head>
<body class="<?= $editor ? 'cv-editor-mode' : 'cv-list-mode' ?>">
<div class="main"><header class="topbar">barre du haut</header>
<div class="content"><?= $banner ?><div class="cv-form-grid"><div class="form-block">Formulaire…</div></div></div></div>
<script>window.openInlinePreview=function(u,t){window.__preview={url:u,title:t}};</script>
</body></html>
