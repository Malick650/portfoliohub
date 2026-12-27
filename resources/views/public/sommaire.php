<?php require __DIR__ . '/_haut.php'; $h = 'htmlspecialchars'; ?>
<main>
<div class="gd-t"><?php $fil = 'Guides'; $parent = null; require __DIR__ . '/_fil.php'; ?><div class="gd-in gd-tete gd-seul"><div>
    <h1>Guides et exemples</h1>
    <p>Des réponses courtes, des exemples à reprendre et les offres d’emploi de votre pays.</p>
</div></div></div>
<?php foreach (['cv' => 'Faire son CV', 'lettre' => 'Écrire une lettre', 'portfolio' => 'Portfolio et site personnel', 'emploi' => 'Trouver un emploi', 'marque' => 'Mieux nous connaître'] as $gr => $titre): ?>
<section class="gd-s gd-in gd-deux">
    <h2><?= $h($titre) ?></h2>
    <ul class="gd-li"><?php foreach ($guides as $c => $g): if (($g['groupe'] ?? '') === $gr): ?><li><a href="<?= $b . '/' . $c ?>"><strong><?= $h($g['menu']) ?></strong></a><br><?= $h($g['desc']) ?></li><?php endif; endforeach; ?></ul>
</section>
<?php endforeach; ?>
<?php $g = ['groupe' => 'metier']; require __DIR__ . '/_voisins.php'; $g = ['groupe' => 'pays']; require __DIR__ . '/_voisins.php'; ?>
</main>
<?php require __DIR__ . '/_bas.php'; ?>
