<?php
/**
 * Gabarit unique des pages à message seul : page introuvable, compte suspendu, maintenance.
 *   $msgTitre, $msgTextes (liste), $msgBoutons ([[adresse, libellé], …], le premier est le principal), $msgPied (HTML, facultatif), $msgPiedDePage (pied de page du site).
 * Nom, logo et contacts : réglages de l'administration.
 */
$msgNom = e(\App\Models\Setting::platformName());
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#173dff">
<meta name="robots" content="noindex">
<title><?= e($msgOnglet ?? $msgTitre) ?> — <?= $msgNom ?></title>
<link rel="stylesheet" href="/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<style>
*{box-sizing:border-box;margin:0}
:root{color-scheme:light;--a:#173dff;--t:#101426;--d:#4d556b;--b:#e1e6f4}
body{min-height:100vh;min-height:100dvh;display:flex;flex-direction:column;background:#fff;color:var(--t);font:400 1rem/1.6 Inter,system-ui,sans-serif;border-top:5px solid var(--a)}
main{width:100%;max-width:528px;margin:auto;padding:48px 24px}
.m{display:inline-flex;align-items:center;gap:12px;font-size:1.25rem;font-weight:600;letter-spacing:-.01em;margin-bottom:40px;color:var(--t);text-decoration:none}
.m span{width:44px;height:44px;border-radius:12px;background:var(--a);display:grid;place-items:center;overflow:hidden}
.m svg{width:22px;height:22px;fill:none;stroke:#fff;stroke-width:2}
h1{font-size:clamp(1.625rem,6vw,2.125rem);line-height:1.2;font-weight:600;letter-spacing:-.02em;margin-bottom:12px}
p{color:var(--d)}p+p{margin-top:10px}
.b{display:flex;flex-wrap:wrap;gap:10px;margin-top:28px}
.b a,.b button{display:inline-flex;align-items:center;min-height:46px;padding:0 18px;border-radius:10px;border:1px solid var(--b);background:#fff;color:var(--t);font:inherit;font-weight:600;text-decoration:none;cursor:pointer}
.b>:first-child{background:var(--a);border-color:var(--a);color:#fff}
.b a:hover,.b button:hover{border-color:var(--a)}
a:focus-visible,button:focus-visible{outline:3px solid var(--a);outline-offset:3px}
.r{margin-top:32px;padding-top:16px;border-top:1px solid var(--b);font-size:.875rem;color:var(--d)}
</style>
</head>
<body>
<main>
    <a class="m" href="/"><span><?= \App\Support\Ui\Plateforme::symbole() ?></span><?= $msgNom ?></a>
    <h1><?= e($msgTitre) ?></h1>
    <?php foreach ($msgTextes as $x): ?><p><?= e($x) ?></p><?php endforeach; ?>
    <?php if (! empty($msgBoutons)): ?><div class="b"><?php foreach ($msgBoutons as [$u, $l]): ?><a href="<?= e($u) ?>"<?= str_starts_with($u, 'https://') ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= e($l) ?></a><?php endforeach; ?></div><?php endif; ?>
    <?= $msgPied ?? '' ?>
</main>
<?php if (! empty($msgPiedDePage)) { require_once app_path('Legacy/pub__footer_public.php'); } ?>
</body>
</html>
