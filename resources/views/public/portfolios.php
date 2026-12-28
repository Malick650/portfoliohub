<?php
/** Portfolios publiés par les membres, lisibles sans compte (D-121). Données : app/Legacy/social.php, même liste que la page des membres. */
if ($search !== '') { $titrePage = 'Portfolios : ' . $search; }
require __DIR__ . '/_haut.php'; $h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$lien = static fn (array $x) => $b . '/portfolios' . (($q = http_build_query(array_filter($x + ['q' => $search, 'tri' => $tri === 'aimes' ? '' : $tri], fn ($v) => $v !== '' && $v !== 1))) ? '?' . $q : '');
?>
<link rel="stylesheet" href="<?= $b ?>/css/ph-portfolios.css?v=<?= (int) @filemtime(public_path('css/ph-portfolios.css')) ?>">
<main class="po">
<div class="gd-t"><?php $fil = 'Portfolios'; $parent = null; require __DIR__ . '/_fil.php'; ?><div class="gd-in po-tete">
    <h1>Portfolios publiés par nos membres</h1>
    <p>Regardez comment d’autres présentent leur parcours, leurs projets et leurs compétences. Aucun compte n’est demandé.</p>
    <form class="po-form" action="<?= $b ?>/portfolios" method="get" role="search">
        <label for="poQ" class="po-cache">Rechercher un portfolio</label>
        <input id="poQ" type="search" name="q" value="<?= $h($search) ?>" placeholder="Nom, métier ou ville" maxlength="80" autocomplete="off">
        <button type="submit">Rechercher</button>
    </form>
</div></div>
<section class="gd-in po-liste" id="poListe" aria-label="Portfolios">
    <div class="po-barre">
        <p aria-live="polite"><?= $total_count ?> portfolio<?= $total_count > 1 ? 's' : '' ?><?= $search !== '' ? ' pour « ' . $h($search) . ' »' : '' ?></p>
        <nav aria-label="Trier"><?php foreach (['aimes' => 'Les plus aimés', 'vues' => 'Les plus vus', 'recents' => 'Les plus récents'] as $k => $t): ?><a href="<?= $h($lien(['tri' => $k === 'aimes' ? '' : $k])) ?>"<?= $tri === $k ? ' aria-current="true"' : '' ?>><?= $t ?></a><?php endforeach; ?></nav>
    </div>
    <?php if (! $portfolios): ?>
    <p class="po-vide"><?= $search !== '' ? 'Aucun portfolio ne correspond. Essayez un autre nom, un métier ou une ville.' : 'Aucun portfolio publié pour le moment.' ?></p>
    <?php else: ?>
    <ul class="po-grille"><?php foreach ($portfolios as $i => $pf):
        $nom = trim($pf['prenom'] . ' ' . $pf['nom']) ?: 'Portfolio'; $photo = social_photo($pf);
        $init = mb_strtoupper(mb_substr((string) $pf['prenom'], 0, 1) . mb_substr((string) $pf['nom'], 0, 1)); ?>
        <li><a href="<?= $b ?>/portfolio/<?= $h($pf['slug']) ?>">
            <span class="po-photo"><b aria-hidden="true"><?= $h($init) ?></b><?php if ($photo !== ''): ?><img src="<?= $photo ?>" alt="<?= $h($nom) ?>"<?= $i > 3 ? ' loading="lazy"' : '' ?> decoding="async" onerror="this.remove()"><?php endif; ?></span>
            <strong><?= $h($nom) ?></strong>
            <span class="po-role"><?= $h($pf['titre'] ?: 'Portfolio professionnel') ?></span>
            <?php if (trim((string) $pf['localisation']) !== ''): ?><span class="po-lieu"><?= $h($pf['localisation']) ?></span><?php endif; ?>
        </a></li>
    <?php endforeach; ?></ul>
    <?php endif; ?>
    <?php if ($total_pages > 1): ?><nav class="po-pages" aria-label="Pages"><?php for ($i = 1; $i <= $total_pages; $i++): ?><a href="<?= $h($lien(['page' => $i])) ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a><?php endfor; ?></nav><?php endif; ?>
</section>
<section class="gd-s gd-in po-fin">
    <h2>À votre tour</h2>
    <p>Choisissez un modèle, remplissez vos informations et obtenez votre propre adresse à partager. Vous pouvez commencer sans compte.</p>
    <p class="gd-act"><a class="gd-b" href="<?= $b ?>/utilisateur/portfolios">Créer mon portfolio</a><a class="gd-b gd-b2" href="<?= $b ?>/creer-un-portfolio">Lire le guide</a></p>
</section>
</main>
<script>
/* Liste toujours à jour, sans recharger la page (D-009) : une demande toutes les 30 secondes, page visible seulement. */
document.addEventListener('DOMContentLoaded', function () {
  var occupe = false;
  function suivre() { if (occupe || document.hidden || !window.PH_LIVE || !PH_LIVE.swap) { return; } occupe = true; var fin = function () { occupe = false; }; PH_LIVE.swap(['#poListe']).then(fin, fin); }
  setInterval(suivre, 30000); document.addEventListener('visibilitychange', suivre);
});
</script>
<?php require __DIR__ . '/_bas.php'; ?>
