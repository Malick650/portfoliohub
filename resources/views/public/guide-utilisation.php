<?php /* Guide d'utilisation illustré (D-160). Textes : resources/guide/guide.json ; positions des cercles : positions.json, écrites par tools/dev/photographier-guide.mjs. */
require __DIR__ . '/_haut.php'; $h = 'htmlspecialchars';
['chapitres' => $chapitres, 'faq' => $faq] = \App\Services\Aide\GuideUtilisation::tout(); ?>
<link rel="stylesheet" href="<?= $b ?>/css/ph-guide-utilisation.css?v=<?= (int) @filemtime(public_path('css/ph-guide-utilisation.css')) ?>">
<main class="gu">
<div class="gd-t"><?php $fil = 'Guide d’utilisation'; $parent = null; require __DIR__ . '/_fil.php'; ?><div class="gd-in gd-tete gd-seul"><div>
    <h1>Guide d’utilisation</h1>
    <p>Chaque écran en photo, avec ses boutons encerclés et leur rôle. Suivez l’ordre, ou allez droit à ce qui vous bloque.</p>
    <form class="gu-ch" id="guCherche" role="search"><label for="guQ" class="gu-cache">Chercher dans le guide</label><input type="search" id="guQ" placeholder="Chercher : photo, PDF, paiement…" autocomplete="off"><p id="guNb" role="status" aria-live="polite"></p></form>
</div></div></div>

<div class="gd-in gu-corps">
<nav class="gu-nav" aria-label="Chapitres du guide"><ul><?php foreach ($chapitres as $c): ?><li><a href="#<?= $h($c['cle']) ?>"><?= $h($c['menu']) ?></a></li><?php endforeach; ?><li><a href="#problemes">En cas de problème</a></li></ul></nav>
<div class="gu-tout">
<?php $premiere = true; foreach ($chapitres as $c): ?>
<section class="gu-chap" id="<?= $h($c['cle']) ?>">
    <h2><?= $h($c['titre']) ?></h2>
    <p class="gu-intro"><?= $h($c['intro']) ?></p>
    <?php foreach ($c['ecrans'] as $e): ?>
    <article class="gu-ecran<?= isset($e['vues']['ordi']) ? '' : ' gu-tel' ?><?= isset($e['vues']['tel']) ? '' : ' gu-ordi' ?>" id="<?= $h($e['id']) ?>">
        <h3><?= $h($e['titre']) ?></h3>
        <?php foreach ($e['vues'] as $f => $v): ?>
        <div class="gu-vue gu-v-<?= $f ?><?= $v['l'] < $v['h'] * 1.15 ? ' gu-haut' : '' ?>">
            <figure style="aspect-ratio:<?= $v['l'] ?>/<?= $v['h'] ?>"><img src="<?= $b . $h($v['image']) ?>" width="<?= $v['l'] ?>" height="<?= $v['h'] ?>" alt="<?= $h($e['titre'] . ', vu sur ' . ($f === 'tel' ? 'téléphone' : 'ordinateur')) ?>" <?= $premiere ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async"><?php foreach ($v['points'] as $i => $p): [$x, $y, $l, $t] = $p['zone']; ?><a class="gu-z<?= $y < 6 ? ' gu-bas' : '' ?>" href="#<?= $h($e['id'] . '-' . $f . '-' . ($i + 1)) ?>" style="left:<?= $x ?>%;top:<?= $y ?>%;width:<?= $l ?>%;height:<?= $t ?>%" aria-label="<?= $h(($i + 1) . ', ' . $p['n']) ?>"><b><?= $i + 1 ?></b></a><?php endforeach; ?></figure>
            <ol><?php foreach ($v['points'] as $i => $p): ?><li id="<?= $h($e['id'] . '-' . $f . '-' . ($i + 1)) ?>"><strong><?= $h($p['n']) ?></strong><span><?= $h($p['x']) ?></span></li><?php endforeach; ?></ol>
        </div>
        <?php $premiere = false; endforeach; ?>
    </article>
    <?php endforeach; ?>
    <?php if (! empty($c['champs'])): ?>
    <article class="gu-ecran gu-champs"><h3>Quoi écrire dans chaque champ</h3>
        <dl><?php foreach ($c['champs'] as [$n, $x, $ex]): ?><div><dt><?= $h($n) ?></dt><dd><?= $h($x) ?><em>Exemple : <?= $h($ex) ?></em></dd></div><?php endforeach; ?></dl></article>
    <?php endif; ?>
</section>
<?php endforeach; ?>
<section class="gu-chap gd-faq" id="problemes">
    <h2>En cas de problème</h2>
    <?php foreach ($faq as [$q, $r]): ?><details><summary><?= $h($q) ?></summary><p><?= $h($r) ?></p></details><?php endforeach; ?>
    <p class="gu-intro">Toujours bloqué ? <a href="<?= $b ?>/utilisateur/support">Écrivez à l’équipe</a> : dites ce que vous faisiez et joignez une capture d’écran.</p>
</section>
</div>
</div>
</main>
<script src="<?= $b ?>/js/ph-guide-utilisation.js?v=<?= (int) @filemtime(public_path('js/ph-guide-utilisation.js')) ?>" defer></script>
<?php require __DIR__ . '/_bas.php'; ?>
