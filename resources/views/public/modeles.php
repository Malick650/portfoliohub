<?php
/** Page « Modèles » (D-104). Données : App\Services\Seo\Galerie. Mouvements : public/js/ph-modeles.js ; style : public/css/ph-modeles.css. */
require __DIR__ . '/_haut.php'; $h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$v = static fn (string $f) => $b . $f . '?v=' . (int) @filemtime(public_path(ltrim($f, '/')));
?>
<link rel="stylesheet" href="<?= $v('/css/ph-modeles.css') ?>">
<main class="mo">
<section class="mo-tete">
    <div class="gd-in">
        <h1>Trouvez le modèle qui vous ressemble</h1>
        <p><?= array_sum(array_column($sections, 'total')) ?> modèles de CV, de lettre et de portfolio, montrés tels que vous les obtiendrez. Remplissez une fois, changez de modèle quand vous voulez.</p>
        <nav aria-label="Rubriques de la page"><?php foreach ($sections as $s): ?><a href="#<?= $s['cle'] ?>"><?= ['cv' => 'CV', 'lettre' => 'Lettres', 'portfolio' => 'Portfolios'][$s['cle']] ?> <span><?= $s['total'] ?></span></a><?php endforeach; ?></nav>
    </div>
</section>
<?php foreach ($sections as $s): ?>
<section class="mo-s mo-<?= $s['cle'] ?>" id="<?= $s['cle'] ?>" aria-labelledby="mo-<?= $s['cle'] ?>">
    <div class="mo-pres">
        <div class="mo-dit">
            <h2 id="mo-<?= $s['cle'] ?>"><?= $h($s['titre']) ?></h2>
            <p><?= $h($s['texte']) ?></p>
            <ul><?php foreach ($s['points'] as $p): ?><li><?= $h($p) ?></li><?php endforeach; ?></ul>
            <div class="mo-act"><a class="gd-b" href="<?= $b . $s['action'][1] ?>"><?= $h($s['action'][0]) ?></a><a class="mo-lien" href="<?= $b . $s['guide'][1] ?>"><?= $h($s['guide'][0]) ?></a></div>
        </div>
        <div class="mo-video"><div class="dm-ecran" data-w="1440" data-h="800">
            <iframe src="<?= $b ?>/accueil/demo/<?= $s['cle'] ?>" title="Démonstration : <?= $h($s['titre']) ?>" loading="lazy" tabindex="-1" aria-hidden="true" scrolling="no"></iframe>
        </div></div>
    </div>
    <?php foreach ($s['gammes'] as $g): ?>
    <div class="mo-g" data-geste="<?= $g['geste'] ?>" style="--n:<?= count($g['modeles']) ?>">
        <div class="mo-fixe">
            <div class="mo-nom"><h3><?= $h($g['titre']) ?></h3><p><?= $h($g['texte']) ?></p></div>
            <ul class="mo-pile"><?php foreach ($g['modeles'] as $i => $m): ?><li style="--i:<?= $i ?>"><a href="<?= $b . $h($m['lien']) ?>"<?= $s['cle'] === 'lettre' ? '' : ' target="_blank" rel="noopener"' ?>>
                <img src="<?= $v($m['img']) ?>" alt="<?= $h(['cv' => '', 'lettre' => 'Lettre de motivation, modèle ', 'portfolio' => 'Portfolio, modèle '][$s['cle']] . $m['nom']) ?>" loading="lazy" decoding="async" width="<?= $s['cle'] === 'portfolio' ? 708 : 520 ?>" height="<?= $s['cle'] === 'portfolio' ? 450 : 735 ?>">
                <span><b><?= $h($m['nom']) ?></b><em><?= ['cv' => 'Voir en grand', 'lettre' => 'Utiliser', 'portfolio' => 'Visiter la démo'][$s['cle']] ?></em></span></a></li><?php endforeach; ?></ul>
        </div>
    </div>
    <?php endforeach; ?>
</section>
<?php endforeach; ?>
</main>
<script src="<?= $v('/js/accueil-demos.js') ?>" defer></script>
<script src="<?= $v('/js/ph-modeles.js') ?>" defer></script>
<?php require __DIR__ . '/_bas.php'; ?>
