<?php
/**
 * Page isolée d'une démonstration de l'accueil (D-058), montrée dans une iframe de la page d'accueil.
 * Balisage et styles du VRAI écran (voir App\Services\Accueil\Ecrans) ; public/js/accueil-ecran.js joue la démonstration.
 *
 * @var string $ecran
 * @var array{titre:string, css:list<string>, vues:list<string>, body:string, html:string} $def
 * @var string $styles   blocs <style> de la vraie vue
 * @var string $balisage balisage relevé du vrai écran
 * @var array $donnees
 */
$__v = static fn (string $f): int => (int) @filemtime(public_path($f));
?><!DOCTYPE html>
<html lang="fr" data-theme="light"<?= $def['html'] !== '' ? ' style="' . htmlspecialchars($def['html']) . '"' : '' ?>>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= htmlspecialchars($def['titre']) ?> · démonstration</title>
<?php foreach ($def['css'] as $__css): ?>
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/<?= $__css ?>.css?v=<?= $__v('css/' . $__css . '.css') ?>">
<?php endforeach; ?>
<style><?= $styles ?></style>
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/accueil-ecran.css?v=<?= $__v('css/accueil-ecran.css') ?>">
</head>
<body class="<?= htmlspecialchars(trim($def['body'] . ' dm-ecran dm-' . $ecran)) ?>">
<?= $balisage ?>
<span class="dm-cursor" aria-hidden="true"></span>
<script type="application/json" id="dmDonnees"><?= json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= BASE_PATH ?>/js/accueil-ecran.js?v=<?= $__v('js/accueil-ecran.js') ?>" data-ecran="<?= htmlspecialchars($ecran) ?>" defer></script>
</body>
</html>
