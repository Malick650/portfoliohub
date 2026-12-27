<?php require __DIR__ . '/_haut.php'; $h = 'htmlspecialchars'; ?>
<link rel="stylesheet" href="<?= $b ?>/css/ph-vrai.css?v=<?= (int) @filemtime(public_path('css/ph-vrai.css')) ?>">
<script src="<?= $b ?>/js/ph-vrai.js?v=<?= (int) @filemtime(public_path('js/ph-vrai.js')) ?>" defer></script>
<main>
<div class="gd-t"><?php $fil = $g['menu']; $parent = \App\Support\Seo\Referencement::parent($cle, $g); require __DIR__ . '/_fil.php'; ?><div class="gd-in gd-tete<?= empty($g['images']) ? ' gd-seul' : '' ?>">
    <div>
        <h1><?= $h($g['titre']) ?></h1>
        <p><?= $h($g['intro']) ?></p>
        <a class="gd-b" href="<?= $b . $h($g['action'][1]) ?>"><?= $h($g['action'][0]) ?></a>
        <small>Sans inscription pour commencer</small>
    </div>
    <?php if (! empty($g['images'])): ?><div class="gd-vues"><?php foreach ($g['images'] as $i => $img): ?><span class="vrai" data-l="794" data-vrai="<?= $b . \App\Services\Seo\Galerie::vrai(...\App\Services\Seo\Galerie::ACCUEIL[basename($img, '.webp')]) ?>"><img src="<?= $b . $img ?>" alt="<?= $h($g['menu']) ?>, exemple <?= $i + 1 ?>"></span><?php endforeach; ?></div><?php endif; ?>
</div></div>

<?php if (! empty($g['reponse'])): ?>
<section class="gd-s gd-in gd-rep"><h2>En bref</h2><p><?= $h($g['reponse']) ?></p></section>
<?php endif; ?>

<?php if (! empty($g['services'])): ?>
<section class="gd-s gd-in">
    <h2>Les cinq services</h2>
    <ul class="gd-off"><?php foreach (\App\Services\Seo\GuidesMarque::services() as $c => [$nom, $dit]): ?><li><a href="<?= $b . '/' . $c ?>"><strong><?= $h($nom) ?></strong><span><?= $h($dit) ?></span></a></li><?php endforeach; ?></ul>
</section>
<?php endif; ?>

<?php if (! empty($g['offresPays'])): $d = \App\Services\Seo\PaysEmploi::offres($g['offresPays']); if (! empty($d['offres'])): ?>
<section class="gd-s gd-in">
    <h2><?= number_format($d['total'], 0, ',', ' ') ?> offres ouvertes, les plus récentes</h2>
    <ul class="gd-off"><?php foreach ($d['offres'] as $o): ?><li><a href="<?= $b ?>/utilisateur/offres-emploi" rel="nofollow"><strong><?= $h((string) $o['titre']) ?></strong><span><?= $h(implode(', ', array_filter([$o['employeur'], $o['lieu'], $o['contrat']]))) ?><?= $o['source'] !== '' ? ' (' . $h((string) $o['source']) . ')' : '' ?></span><em><?= $h((string) $o['quand']) ?></em></a></li><?php endforeach; ?></ul>
</section>
<?php endif; endif; ?>

<?php if (($g['galerie'] ?? '') !== ''):
    $cv = $g['galerie'] === 'cv'; $cartes = [];
    foreach (\App\Services\Seo\Galerie::sections() as $x) { if ($x['cle'] === $g['galerie']) { foreach ($x['gammes'] as $y) { $cartes = array_merge($cartes, $y['modeles']); } } } ?>
<section class="gd-s gd-in">
    <h2><?= count($cartes) ?> modèles à essayer</h2>
    <ul class="gd-gal<?= $cv ? '' : ' gd-large' ?>"><?php foreach ($cartes as $m): $nom = ($cv ? 'CV, modèle ' : 'Portfolio, modèle ') . preg_replace('/^CV\s+/i', '', $m['nom']); ?><li><a href="<?= $b . $h($m['lien']) ?>" data-grand="<?= $cv ? 'feuille' : 'site' ?>" data-adresse="<?= $b . $h($m['vrai']) ?>" data-nom="<?= $h($nom) ?>" data-creer="<?= $h($g['action'][0]) ?>" data-creer-lien="<?= $b . $h($g['action'][1]) ?>"><span class="vrai"<?php if ($cv): ?> data-vrai="<?= $b . $h($m['vrai']) ?>" data-l="794"<?php endif; ?>><img src="<?= $b . $h($m['img']) ?>?v=<?= (int) @filemtime(public_path($m['img'])) ?>" alt="<?= $h($nom) ?>" loading="lazy"></span><strong><?= $h($m['nom']) ?></strong></a></li><?php endforeach; ?></ul>
    <p class="gd-act"><a class="gd-b" href="<?= $b . $h($g['action'][1]) ?>"><?= $h($g['action'][0]) ?></a><a class="gd-b gd-b2" href="<?= $b ?>/modeles">Voir tous les modèles</a></p>
</section>
<?php endif; ?>

<?php if (! empty($g['offres'])): $d = \App\Services\Accueil\Demonstrations::offres(); if (! empty($d['cas'])): ?>
<section class="gd-s gd-in">
    <h2><?= number_format($d['total'], 0, ',', ' ') ?> offres ouvertes en ce moment</h2>
    <ul class="gd-off"><?php foreach ($d['cas'] as $c): foreach (array_slice($c['offres'], 0, 4) as $o): ?><li><a href="<?= $b ?>/utilisateur/offres-emploi" rel="nofollow"><strong><?= $h((string) $o['titre']) ?></strong><span><?= $h(implode(', ', array_filter([$o['employeur'], $o['lieu'], $c['paysNom']]))) ?><?= $o['source'] !== '' ? ' (' . $h((string) $o['source']) . ')' : '' ?></span><em><?= $h((string) $o['quand']) ?></em></a></li><?php endforeach; endforeach; ?></ul>
</section>
<?php endif; endif; ?>

<?php foreach ($g['blocs'] as [$titre, $forme, $contenu]): ?>
<section class="gd-s gd-in gd-deux">
    <h2><?= $h($titre) ?></h2>
    <?php if ($forme === 'etapes'): ?><ol class="gd-et"><?php foreach ($contenu as $x): ?><li><?= $h($x) ?></li><?php endforeach; ?></ol>
    <?php elseif ($forme === 'liste'): ?><ul class="gd-li"><?php foreach ($contenu as $x): ?><li><?= $h($x) ?></li><?php endforeach; ?></ul>
    <?php elseif ($forme === 'tableau'): $entete = array_shift($contenu); ?><div class="gd-tab" tabindex="0" role="region" aria-label="<?= $h($titre) ?>"><table><thead><tr><?php foreach ($entete as $x): ?><th scope="col"><?= $h($x) ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach ($contenu as $l): ?><tr><?php foreach ($l as $i => $x): ?><?= $i === 0 ? '<th scope="row">' . $h($x) . '</th>' : '<td>' . $h($x) . '</td>' ?><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div>
    <?php elseif ($forme === 'lettre'): ?><div class="gd-feuille"><?php foreach (explode("\n\n", $contenu) as $x): ?><p><?= $h($x) ?></p><?php endforeach; ?></div>
    <?php else: ?><p><?= $h($contenu) ?></p><?php endif; ?>
</section>
<?php endforeach; ?>

<section class="gd-s gd-in gd-deux">
    <h2>Questions fréquentes</h2>
    <div class="gd-faq"><?php foreach ($g['faq'] as $i => [$q, $r]): ?><details<?= $i === 0 ? ' open' : '' ?>><summary><?= $h($q) ?></summary><p><?= $h($r) ?></p></details><?php endforeach; ?></div>
</section>

<?php require __DIR__ . '/_voisins.php'; ?>

<section class="gd-s gd-in">
    <p class="gd-act"><a class="gd-b" href="<?= $b . $h($g['action'][1]) ?>"><?= $h($g['action'][0]) ?></a><a class="gd-b gd-b2" href="<?= $b ?>/modeles">Voir tous les modèles</a></p>
</section>
</main>
<?php require __DIR__ . '/_bas.php'; ?>
