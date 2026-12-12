<?php
/** Modèle « Élégant » : empattements, bande verticale de couleur à gauche, encadré d'en-tête teinté, nom en capitales espacées. */
$tplCss = <<<'CSS'
.lt-elegant .sheet{padding:calc(var(--my) - 4mm) var(--mx) var(--my) calc(var(--mx) + 12mm)}
.lt-elegant .sheet::before{content:"";position:absolute;left:0;top:0;bottom:0;width:15mm;background:var(--dark)}
.lt-elegant .lt-head{display:flex;align-items:center;gap:7mm;padding:7mm 8mm;background:var(--tint);border-left:1.2mm solid var(--accent)}
.lt-elegant .lt-photo{width:25mm;height:25mm;flex:0 0 auto;border:1mm solid #fff}
.lt-elegant .lt-who{min-width:0}
.lt-elegant .lt-name{font-size:17pt;line-height:1.2;font-weight:600;text-transform:uppercase;letter-spacing:.14em;color:var(--dark)}
.lt-elegant .lt-jobtitle{margin-top:1.5mm;font-style:italic;color:#4a5060}
.lt-elegant .lt-contact{margin-top:3mm;display:flex;flex-direction:column;gap:1mm;font-size:9pt;color:#3f4554}
.lt-elegant .lt-ci .lt-i{color:var(--accent)}
.lt-elegant .lt-recipient{text-align:right}
.lt-elegant .lt-place{text-align:right}
.lt-elegant .lt-subject{text-align:center;color:var(--dark);font-weight:700}
CSS;
ob_start(); ?>
<header class="lt-head">
 <?= $partPhoto() ?>
 <div class="lt-who">
  <div class="lt-name"><?= $partName() ?></div>
  <?= $partTitle() ?>
  <div class="lt-contact"><?= $partContacts(false) ?></div>
 </div>
</header>
<?= $partMain() ?>
<?php $tplBody = (string) ob_get_clean();
