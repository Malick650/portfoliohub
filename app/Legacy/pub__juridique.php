<?php
/**
 * Gabarit unique des pages juridiques (conditions, confidentialité, mentions légales) : même en-tête, mêmes couleurs et même police que le site,
 * sommaire construit à partir des titres. Chaque page ne contient que son texte.
 *   $jurTitre, $jurIntro, $jurPage (adresse), $jurDate (date réelle de la dernière modification du texte), puis le texte entre ob_start() et l'inclusion.
 */
$jurTexte = (string) ob_get_clean();
$jurLiens = [];
$jurTexte = (string) preg_replace_callback('#<section(?: id="([\w-]+)")?>\s*<h2>(.*?)</h2>#s', function ($m) use (&$jurLiens) {
    $id = $m[1] !== '' ? $m[1] : 'art-' . (count($jurLiens) + 1);
    $jurLiens[$id] = trim(strip_tags($m[2]));

    return '<section id="' . $id . '"><h2>' . $m[2] . '</h2>';
}, $jurTexte);
$jurNom = htmlspecialchars(APP_NAME);
$jurCo = isLoggedIn();
$jurPages = ['cgu' => 'Conditions d\'utilisation', 'confidentialite' => 'Confidentialité', 'mentions-legales' => 'Mentions légales'];
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= csrf_token() ?>">
<title><?= htmlspecialchars($jurTitre) ?> – <?= $jurNom ?></title>
<meta name="description" content="<?= htmlspecialchars(strip_tags($jurIntro)) ?>">
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--a:#173dff;--t:#101426;--d:#4d556b;--b:#e1e6f4;--f:#f5f7ff}
html{scroll-behavior:smooth;scroll-padding-top:84px}
body{background:#fff;color:var(--t);font:400 16px/1.65 Inter,system-ui,sans-serif}
a{color:var(--a)}a:focus-visible,summary:focus-visible{outline:3px solid var(--a);outline-offset:3px;border-radius:4px}
.jh{position:sticky;top:0;z-index:20;background:#fff;border-bottom:1px solid var(--b)}
.jh-in{max-width:1080px;margin:0 auto;padding:0 24px;height:64px;display:flex;align-items:center;justify-content:space-between;gap:12px}
.jh-m{display:flex;align-items:center;gap:10px;font-weight:600;font-size:17px;color:var(--t);text-decoration:none;min-width:0;white-space:nowrap}
.jh-m span{flex:0 0 34px;width:34px;height:34px;border-radius:9px;background:var(--a);display:grid;place-items:center;overflow:hidden}
.jh-m svg{width:18px;height:18px;fill:none;stroke:#fff;stroke-width:2}
.jh-b{padding:9px 16px;border-radius:9px;background:var(--a);color:#fff;font-weight:600;font-size:14px;text-decoration:none;white-space:nowrap}
.jt{background:var(--f);border-bottom:1px solid var(--b)}
.jt-in{max-width:1080px;margin:0 auto;padding:48px 24px 0}
.jt h1{font-size:clamp(28px,4.4vw,40px);line-height:1.15;font-weight:600;letter-spacing:-.02em;max-width:18em}
.jt p{margin-top:12px;color:var(--d);max-width:62ch}
.jo{display:flex;gap:24px;margin-top:32px;overflow-x:auto;scrollbar-width:none}
.jo a{padding:10px 0 12px;border-bottom:3px solid transparent;color:var(--d);font-weight:500;font-size:15px;text-decoration:none;white-space:nowrap}
.jo a[aria-current]{color:var(--a);border-color:var(--a)}
.jc{max-width:1080px;margin:0 auto;padding:40px 24px 16px;display:grid;grid-template-columns:250px minmax(0,1fr);gap:56px;align-items:start}
.js{position:sticky;top:96px;font-size:14px;max-height:calc(100vh - 120px);overflow:auto}
.js summary{font-weight:600;margin-bottom:8px;list-style:none}
.js a{display:block;padding:6px 0;color:var(--d);text-decoration:none;line-height:1.4}.js a:hover{color:var(--a)}
.jx{max-width:70ch}
.jx section{padding-bottom:28px}.jx section+section{padding-top:28px;border-top:1px solid var(--b)}
.jx h2{font-size:20px;line-height:1.3;font-weight:600;margin-bottom:10px}
.jx p,.jx li{color:var(--d)}.jx p+p,.jx ul+p,.jx p+ul{margin-top:10px}.jx ul{padding-left:20px}.jx li+li{margin-top:6px}.jx strong{color:var(--t);font-weight:600}
.jd{padding-top:20px;border-top:1px solid var(--b);font-size:14px;color:var(--d)}
@media(max-width:860px){.jc{grid-template-columns:minmax(0,1fr);gap:20px;padding:24px 16px 8px}.js{position:static;max-height:none;border:1px solid var(--b);border-radius:10px;padding:12px 14px}.js summary{cursor:pointer;margin:0}.js[open] summary{margin-bottom:8px}.js a{padding:9px 0}.jh-in{padding:0 16px}.jt-in{padding:32px 16px 0}}
@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}}
</style>
</head>
<body>
<header class="jh"><div class="jh-in">
    <a class="jh-m" href="<?= BASE_PATH ?>/"><span><?= \App\Support\Ui\Plateforme::symbole() ?></span><?= $jurNom ?></a>
    <a class="jh-b" href="<?= BASE_PATH ?>/<?= $jurCo ? 'utilisateur/dashboard' : 'login' ?>"><?= $jurCo ? 'Mon espace' : 'Se connecter' ?></a>
</div></header>
<div class="jt"><div class="jt-in">
    <h1><?= htmlspecialchars($jurTitre) ?></h1>
    <p><?= $jurIntro ?></p>
    <nav class="jo" aria-label="Pages juridiques"><?php foreach ($jurPages as $u => $n): ?><a href="<?= BASE_PATH ?>/<?= $u ?>"<?= $u === $jurPage ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($n) ?></a><?php endforeach; ?></nav>
</div></div>
<div class="jc">
    <details class="js" id="jurSommaire" open><summary>Sur cette page</summary><?php foreach ($jurLiens as $id => $n): ?><a href="#<?= $id ?>"><?= htmlspecialchars(html_entity_decode($n)) ?></a><?php endforeach; ?></details>
    <main class="jx"><?= $jurTexte ?>
        <p class="jd">Dernière mise à jour : <?= htmlspecialchars($jurDate) ?></p>
    </main>
</div>
<script>if(innerWidth<861)document.getElementById('jurSommaire').open=false;</script>
<?php require_once app_path('Legacy/pub__footer_public.php'); ?>
</body>
</html>
