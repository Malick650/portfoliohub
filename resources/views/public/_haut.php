<?php $b = defined('BASE_PATH') ? BASE_PATH : ''; $n = htmlspecialchars(APP_NAME); $co = isLoggedIn(); ?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= csrf_token() ?>">
<title><?= $n ?></title>
<link rel="stylesheet" href="<?= $b ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<link rel="stylesheet" href="<?= $b ?>/css/ph-guide.css?v=<?= (int) @filemtime(public_path('css/ph-guide.css')) ?>">
</head>
<body>
<header class="gd-h"><div class="gd-in">
    <a class="gd-m" href="<?= $b ?>/"><span><?= \App\Support\Ui\Plateforme::symbole() ?></span><?= $n ?></a>
    <nav class="gd-nav" aria-label="Menu principal"><?php require_once app_path('Legacy/pub__liens_site.php'); foreach (ph_liens_menu() as [$u, $l, $c]): ?><a href="<?= $u ?>"<?= $c === ($cle ?? '-') ? ' aria-current="page"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav>
    <a class="gd-se" href="<?= $b ?>/<?= $co ? 'utilisateur/dashboard' : 'login' ?>"><?= $co ? 'Mon espace' : 'Se connecter' ?></a>
</div></header>
