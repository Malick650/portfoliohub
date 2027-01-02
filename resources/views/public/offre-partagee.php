<?php $h = fn ($x) => htmlspecialchars((string) $x, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$titrePage = $o['titre'];
$base = \App\Support\Seo\Referencement::base();
$resume = implode(', ', array_filter([$o['employeur'], $o['lieu'], $o['contrat'], $o['limite'] ? 'avant le ' . $o['limite'] : ''])) . '. Voyez l’offre et adaptez votre CV en quelques minutes.';
// aperçu dans WhatsApp, Facebook et les autres réseaux
$enTete = '<meta name="description" content="' . $h($resume) . '"><meta property="og:type" content="website"><meta property="og:locale" content="fr_FR"><meta property="og:site_name" content="' . $h(APP_NAME) . '">'
    . '<meta property="og:title" content="' . $h($o['titre']) . '"><meta property="og:description" content="' . $h($resume) . '"><meta property="og:url" content="' . $h($base . '/' . $o['chemin']) . '">'
    . '<meta property="og:image" content="' . $h($base . \App\Services\Marque::url('partage.jpg')) . '"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta name="twitter:card" content="summary_large_image">';
require __DIR__ . '/_haut.php';
$ouvrir = $b . '/utilisateur/offres-emploi?offre=' . (int) $o['id'];
$faits = array_filter(['Employeur' => $o['employeur'], 'Lieu' => $o['lieu'] . ($o['teletravail'] ? ($o['lieu'] ? ', ' : '') . 'télétravail possible' : ''), 'Contrat' => $o['contrat'], 'Date limite' => $o['limite'], 'Publiée le' => $o['publiee'], 'Source' => $o['source']]); ?>
<link rel="stylesheet" href="<?= $b ?>/css/ph-adapter-cv.css?v=<?= (int) @filemtime(public_path('css/ph-adapter-cv.css')) ?>">
<main class="op">
<div class="gd-t"><div class="gd-in op-tete">
    <div><h1 dir="auto"><?= $h($o['titre']) ?></h1>
        <?php if ($o['employeur'] || $o['lieu']): ?><p class="op-ou" dir="auto"><?= $h(implode(', ', array_filter([$o['employeur'], $o['lieu']]))) ?></p><?php endif; ?>
        <div class="op-act"><a class="gd-b" href="<?= $h($ouvrir) ?>">Voir l’offre et postuler</a><a class="gd-b gd-b2" href="<?= $h($ouvrir . '&adapter=1') ?>">Adapter mon CV<span class="op-long">&nbsp;à l’offre d’emploi</span></a><button type="button" class="gd-b gd-b2" id="opPartager">Partager</button></div>
        <small>Vous pouvez commencer sans créer de compte.</small></div>
    <dl class="gd-recu op-carte"><?php foreach ($faits as $k => $x): ?><div><dt><?= $h($k) ?></dt><dd dir="auto"><?= $h($x) ?></dd></div><?php endforeach; ?></dl>
</div></div>
<article class="gd-s gd-in op-txt"><h2>Le poste</h2><?php if ($o['texte'] === ''): ?><p>Ouvrez l’offre pour lire sa description.</p><?php endif; foreach (preg_split('/\n{2,}/', $o['texte'], -1, PREG_SPLIT_NO_EMPTY) ?: [] as $p): ?><p class="gd-txt" dir="auto"><?= nl2br($h(trim($p)), false) ?></p><?php endforeach; ?>
    <?php if ($o['suite']): ?><p class="gd-txt"><a href="<?= $h($ouvrir) ?>">Lire toute l’offre</a></p><?php endif; ?></article>
<?php if ($voisines): ?><section class="gd-s gd-in"><h2>D’autres offres pour vous</h2>
    <ul class="op-l"><?php foreach ($voisines as $v): $va = $b . '/utilisateur/offres-emploi?offre=' . (int) $v['id']; ?><li>
        <h3 dir="auto"><a href="<?= $h($b . '/' . $v['chemin']) ?>"><?= $h($v['titre']) ?></a></h3>
        <p dir="auto"><?= $h(implode(', ', array_filter([$v['employeur'], $v['lieu']]))) ?></p><?php if ($v['contrat']): ?><p class="op-c"><?= $h($v['contrat']) ?></p><?php endif; ?>
        <div class="op-b"><a href="<?= $h($va . '&adapter=1') ?>">Adapter mon CV</a><a href="<?= $h($va) ?>">Voir l’offre</a></div></li><?php endforeach; ?></ul>
    <p class="gd-act"><a class="gd-b gd-b2" href="<?= $b ?>/utilisateur/offres-emploi">Chercher une offre de mon métier</a></p>
</section><?php endif; ?>
<section class="gd-s gd-in gd-deux">
    <h2>Restez prudent</h2>
    <ul class="gd-li"><li>Ne payez jamais pour un dossier, une formation, une tenue ou un visa.</li><li>Ne donnez ni mot de passe, ni code reçu par SMS, ni code secret Mobile Money.</li><li>Une demande étrange ? <a href="<?= $b ?>/contact">Signalez cette offre</a>, nous la retirerons.</li></ul>
</section>
</main>
<script src="<?= $b ?>/js/ph-partager-offre.js?v=<?= (int) @filemtime(public_path('js/ph-partager-offre.js')) ?>"></script>
<script>document.getElementById('opPartager').addEventListener('click', function () { PHPartagerOffre.ouvrir(<?= json_encode(['titre' => $o['titre'], 'employeur' => $o['employeur'], 'lieu' => $o['lieu'], 'partage' => $o['chemin']], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>, <?= json_encode($b) ?>); });</script>
<?php require __DIR__ . '/_bas.php'; ?>
