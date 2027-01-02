<?php $b = defined('BASE_PATH') ? BASE_PATH : ''; $n = htmlspecialchars(APP_NAME); ?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= csrf_token() ?>">
<title><?= isset($titrePage) ? htmlspecialchars((string) $titrePage) . ' – ' : '' ?><?= $n ?></title>
<?= $enTete ?? '' ?><link rel="stylesheet" href="<?= $b ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<link rel="stylesheet" href="<?= $b ?>/css/ph-guide.css?v=<?= (int) @filemtime(public_path('css/ph-guide.css')) ?>">
</head>
<body>
<?php require app_path('Legacy/pub__entete.php'); ?>
