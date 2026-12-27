<?php require __DIR__ . '/_haut.php'; $h = 'htmlspecialchars'; ?>
<main>
<div class="gd-t"><div class="gd-in gd-tete<?= empty($g['images']) ? ' gd-seul' : '' ?>">
    <div>
        <h1><?= $h($g['titre']) ?></h1>
        <p><?= $h($g['intro']) ?></p>
        <a class="gd-b" href="<?= $b . $h($g['action'][1]) ?>"><?= $h($g['action'][0]) ?></a>
        <small>Sans inscription pour commencer</small>
    </div>
    <?php if (! empty($g['images'])): ?><div class="gd-vues"><?php foreach ($g['images'] as $i => $img): ?><img src="<?= $b . $img ?>" width="720" height="1018" alt="<?= $h($g['menu']) ?>, exemple <?= $i + 1 ?>"><?php endforeach; ?></div><?php endif; ?>
</div></div>

<?php if (($g['galerie'] ?? '') !== ''):
    $cv = $g['galerie'] === 'cv';
    $cartes = $cv
        ? \Illuminate\Support\Facades\Cache::remember('seo.modeles.cv', 600, fn () => \Illuminate\Support\Facades\DB::table('cv_templates')->where('is_active', 1)->get(['nom', 'slug', 'description'])->map(fn ($t) => [$t->nom, '/img/cv-templates/' . $t->slug . '.jpg', $t->description])->all())
        : \Illuminate\Support\Facades\Cache::remember('seo.modeles.pf', 600, fn () => \Illuminate\Support\Facades\DB::table('templates')->where('is_active', 1)->get(['nom', 'file_path'])->map(fn ($t) => [ucfirst($t->nom), '/img/modeles/' . basename($t->file_path, '.php') . '.webp', ''])->all());
    $cartes = array_filter($cartes, fn ($c) => is_file(public_path($c[1]))); ?>
<section class="gd-s gd-in">
    <h2><?= count($cartes) ?> modèles à essayer</h2>
    <ul class="gd-gal<?= $cv ? '' : ' gd-large' ?>"><?php foreach ($cartes as [$nom, $img, $texte]): ?><li><a href="<?= $b . $h($g['action'][1]) ?>"><img src="<?= $b . $h($img) ?>" alt="Modèle <?= $h(($cv ? '' : 'de portfolio ') . $nom) ?>" loading="lazy" <?= $cv ? 'width="304" height="430"' : 'width="720" height="450"' ?>><strong><?= $h($nom) ?></strong><?php if ($texte): ?><span><?= $h($texte) ?></span><?php endif; ?></a></li><?php endforeach; ?></ul>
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
    <?php elseif ($forme === 'lettre'): ?><div class="gd-feuille"><?php foreach (explode("\n\n", $contenu) as $x): ?><p><?= $h($x) ?></p><?php endforeach; ?></div>
    <?php else: ?><p><?= $h($contenu) ?></p><?php endif; ?>
</section>
<?php endforeach; ?>

<section class="gd-s gd-in gd-deux">
    <h2>Questions fréquentes</h2>
    <div class="gd-faq"><?php foreach ($g['faq'] as $i => [$q, $r]): ?><details<?= $i === 0 ? ' open' : '' ?>><summary><?= $h($q) ?></summary><p><?= $h($r) ?></p></details><?php endforeach; ?></div>
</section>
</main>
<?php require __DIR__ . '/_bas.php'; ?>
