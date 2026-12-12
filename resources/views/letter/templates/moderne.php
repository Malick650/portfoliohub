<?php
/** Modèle « Moderne » : barre de couleur à gauche, très grand nom, coordonnées sur une ligne séparées par des puces, photo ronde à droite. */
$tplCss = <<<'CSS'
.lt-moderne .sheet{padding:var(--my) var(--mx) var(--my) calc(var(--mx) + 10mm)}
.lt-moderne .sheet::before{content:"";position:absolute;left:0;top:0;bottom:0;width:8mm;background:var(--accent)}
.lt-moderne .lt-head{display:flex;align-items:center;justify-content:space-between;gap:8mm}
.lt-moderne .lt-who{min-width:0}
.lt-moderne .lt-name{font-size:26pt;line-height:1.05;font-weight:800;letter-spacing:-.02em}
.lt-moderne .lt-jobtitle{margin-top:1.5mm;color:var(--accent);font-size:11pt}
.lt-moderne .lt-contact{margin-top:3mm;font-size:9.2pt;color:#444b5c;display:flex;flex-wrap:wrap;gap:1mm 0}
.lt-moderne .lt-ci{margin-right:5mm}
.lt-moderne .lt-ci .lt-i{color:var(--accent)}
.lt-moderne .lt-photo{width:26mm;height:26mm;flex:0 0 auto}
.lt-moderne .lt-subject{padding-left:4mm;border-left:3px solid var(--accent)}
CSS;
ob_start(); ?>
<header class="lt-head">
 <div class="lt-who">
  <div class="lt-name"><?= $partName() ?></div>
  <?= $partTitle() ?>
  <div class="lt-contact"><?= $partContacts(false) ?></div>
 </div>
 <?= $partPhoto() ?>
</header>
<?= $partMain() ?>
<?php $tplBody = (string) ob_get_clean();
