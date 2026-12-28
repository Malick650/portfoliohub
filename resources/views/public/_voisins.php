<?php
/* Liens vers les pages proches : le visiteur continue, et aucune page n'est isolée pour les moteurs. Attend $g['groupe'], $cle, $metiers. */
$gr = $g['groupe'] ?? '';
$tousGuides = \App\Services\Seo\Guides::tous();
$listes = [];
$du = static fn (string $x) => array_map(fn ($y) => $y['menu'], array_filter($tousGuides, fn ($y, $k) => ($y['groupe'] ?? '') === $x && $k !== $cle, ARRAY_FILTER_USE_BOTH));
if (in_array($gr, ['cv', 'lettre', 'portfolio'], true)) {
    $listes['À lire aussi'] = $du($gr) + ($gr === 'portfolio' ? ['portfolios' => 'Portfolios de nos membres', 'modeles' => 'Tous les modèles'] : []);
}
if ($gr === 'cv' || $gr === 'metier') {
    $l = [];
    foreach ($metiers as $c => $x) { if ($c !== $cle) { $l['exemple-cv/' . $c] = $x['nom']; } }
    $listes['Exemples de CV par métier'] = $l;
}
if ($gr === 'emploi' || $gr === 'pays') {
    $l = [];
    foreach (\App\Services\Seo\PaysEmploi::cles() as $c) { if ('offres-d-emploi/' . $c !== $cle && \App\Services\Seo\PaysEmploi::annoncee($c)) { $l['offres-d-emploi/' . $c] = \App\Services\Seo\PaysEmploi::guide($c)['menu']; } }
    $listes['Offres d’emploi par pays'] = $l;
}
if ($gr !== 'marque') {
    $services = array_map(fn ($x) => $x[0], \App\Services\Seo\GuidesMarque::services());
    unset($services[$cle]);
    $listes['Nos services'] = $services;
}
foreach (array_filter($listes) as $nomListe => $l): ?>
<section class="gd-s gd-in gd-deux">
    <h2><?= $h($nomListe) ?></h2>
    <ul class="gd-puces"><?php foreach ($l as $c => $x): ?><li><a href="<?= $b . '/' . $h($c) ?>"><?= $h($x) ?></a></li><?php endforeach; ?></ul>
</section>
<?php endforeach; ?>
