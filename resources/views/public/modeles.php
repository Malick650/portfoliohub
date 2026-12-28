<?php
/** Page « Modèles » (D-104). Données : App\Services\Seo\Galerie. Mouvements : public/js/ph-modeles.js ; style : public/css/ph-modeles.css. */
require __DIR__ . '/_haut.php'; $h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$v = static fn (string $f) => $b . $f . '?v=' . (int) @filemtime(public_path(ltrim($f, '/')));
?>
<link rel="stylesheet" href="<?= $v('/css/ph-modeles.css') ?>">
<link rel="stylesheet" href="<?= $v('/css/ph-vrai.css') ?>">
<main class="mo">
<section class="mo-tete">
    <div class="gd-in">
        <div>
        <h1>Trouvez le modèle qui vous ressemble</h1>
        <p><?= array_sum(array_column($sections, 'total')) ?> modèles de CV, de lettre et de portfolio, montrés tels que vous les obtiendrez. Remplissez une fois, changez de modèle quand vous voulez.</p>
        <nav aria-label="Rubriques de la page"><?php foreach ($sections as $s): ?><a href="#<?= $s['cle'] ?>"><?= ['cv' => 'CV', 'lettre' => 'Lettres', 'portfolio' => 'Portfolios'][$s['cle']] ?> <span><?= $s['total'] ?></span></a><?php endforeach; ?></nav>
        </div>
        <div class="mo-even" aria-hidden="true"><?php foreach (['lettre-bandeau' => ['lettre', 'bandeau'], 'cv-classique' => ['cv', 'cvclassique'], 'cv-moderne' => ['cv', 'cvmoderne']] as $f => [$t, $m]): ?><span class="vrai" data-vrai="<?= $b . \App\Services\Seo\Galerie::vrai($t, $m) ?>" data-l="794"><img src="<?= $v("/img/galerie/$f.webp") ?>" alt=""></span><?php endforeach; ?></div>
    </div>
</section>
<?php foreach ($sections as $s): ?>
<section class="mo-s mo-<?= $s['cle'] ?>" id="<?= $s['cle'] ?>" aria-labelledby="mo-<?= $s['cle'] ?>">
    <div class="mo-pres">
        <h2 id="mo-<?= $s['cle'] ?>"><?= $h($s['titre']) ?></h2>
        <div class="mo-video"><div class="dm-ecran" data-w="1440" data-h="800"<?= \App\Services\Accueil\Ecrans::film($s['cle']) ?>>
            <iframe src="<?= $b ?>/accueil/demo/<?= $s['cle'] ?>" title="Démonstration : <?= $h($s['titre']) ?>" loading="lazy" tabindex="-1" aria-hidden="true" scrolling="no"></iframe>
        </div></div>
        <p class="mo-act"><a class="gd-b" href="<?= $b . $s['action'][1] ?>"><?= $h($s['action'][0]) ?></a><a class="gd-b gd-b2" href="<?= $b . $s['guide'][1] ?>"><?= $h($s['guide'][0]) ?></a></p>
        <p class="mo-dit"><?= $h($s['texte']) ?></p>
        <ul class="mo-forts"><?php foreach ($s['points'] as $p): ?><li><?= $h($p) ?></li><?php endforeach; ?></ul>
    </div>
    <?php foreach ($s['gammes'] as $g): ?>
    <div class="mo-g" data-geste="<?= $g['geste'] ?>" style="--n:<?= count($g['modeles']) ?>">
        <div class="mo-fixe">
            <div class="mo-nom"><h3><?= $h($g['titre']) ?></h3><p><?= $h($g['texte']) ?></p></div>
            <ul class="mo-pile"><?php $pf = $s['cle'] === 'portfolio'; foreach ($g['modeles'] as $i => $m):
                $nom = ['cv' => 'CV, modèle ', 'lettre' => 'Lettre de motivation, modèle ', 'portfolio' => 'Portfolio, modèle '][$s['cle']] . preg_replace('/^CV\s+/i', '', $m['nom']); ?><li style="--i:<?= $i ?>"><a href="<?= $b . $h($m['lien']) ?>" data-grand="<?= $pf ? 'site' : 'feuille' ?>" data-adresse="<?= $b . $h($m['vrai']) ?>" data-nom="<?= $h($nom) ?>" data-creer="<?= $h($s['action'][0]) ?>" data-creer-lien="<?= $b . $s['action'][1] ?>">
                <span class="vrai" data-vrai="<?= $b . $h($m['vrai']) ?>" <?= $pf ? 'data-l="1440" data-l-tel="390" data-defile' . (($f = \App\Services\Accueil\Ecrans::adresseFilm('site-' . $m['cle'])) ? ' data-film="' . $f[0] . '"' : '') . (($f = \App\Services\Accueil\Ecrans::adresseFilm('site-' . $m['cle'] . '-tel')) ? ' data-film-tel="' . $f[0] . '"' : '') : 'data-l="794"' ?>><picture><?php if ($pf): ?><source media="(max-width: 900px)" srcset="<?= $v(str_replace('.webp', '-tel.webp', $m['img'])) ?>"><?php endif; ?><img src="<?= $v($m['img']) ?>" alt="<?= $h($nom) ?>" loading="lazy" decoding="async"></picture></span>
                <span class="mo-nomme"><b><?= $h($m['nom']) ?></b><em><?= $pf ? 'Visiter la démo' : 'Voir en grand' ?></em></span></a></li><?php endforeach; ?></ul>
            <p class="mo-act mo-suite"><a class="gd-b" href="<?= $b . $s['action'][1] ?>"><?= $h($s['action'][0]) ?></a><a class="gd-b gd-b2" href="<?= $b . $s['guide'][1] ?>"><?= $h($s['guide'][0]) ?></a></p>
        </div>
    </div>
    <?php endforeach; ?>
</section>
<?php endforeach; ?>
</main>
<script src="<?= $v('/js/accueil-demos.js') ?>" defer></script>
<script src="<?= $v('/js/ph-vrai.js') ?>" defer></script>
<script src="<?= $v('/js/ph-modeles.js') ?>" defer></script>
<?php require __DIR__ . '/_bas.php'; ?>
