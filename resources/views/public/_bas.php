<?php $b = defined('BASE_PATH') ? BASE_PATH : ''; ?>
<section class="gd-s gd-in gd-plus">
    <h2>Exemples de CV par métier</h2>
    <ul class="gd-met"><?php foreach ($metiers as $c => $x): if ($c === ($cle ?? '')) { continue; } ?><li><a href="<?= $b ?>/exemple-cv/<?= $c ?>"><?= htmlspecialchars($x['nom']) ?></a></li><?php endforeach; ?></ul>
</section>
<?php require_once app_path('Legacy/pub__footer_public.php'); ?>
</body>
</html>
