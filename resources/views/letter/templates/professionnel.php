<?php
/** Modèle « Professionnel » : large bande de couleur pleine, photo ronde à gauche, nom en blanc, coordonnées à droite du nom. */
$tplCss = <<<'CSS'
.lt-professionnel .lt-head{display:flex;align-items:center;gap:8mm;padding:11mm var(--mx);background:var(--dark);color:#fff}
.lt-professionnel .lt-photo{width:27mm;height:27mm;flex:0 0 auto;border:1.2mm solid rgba(255,255,255,.9)}
.lt-professionnel .lt-who{min-width:0;flex:1 1 auto}
.lt-professionnel .lt-name{font-size:20pt;line-height:1.15;font-weight:800;letter-spacing:.02em;text-transform:uppercase}
.lt-professionnel .lt-jobtitle{margin-top:1mm;font-size:10.5pt;opacity:.92}
.lt-professionnel .lt-contact{margin-top:3mm;display:flex;flex-wrap:wrap;gap:1.2mm 0;font-size:8.8pt;color:rgba(255,255,255,.92)}
.lt-professionnel .lt-head .lt-ph{color:rgba(255,255,255,.65)}
.lt-professionnel .lt-main{padding:4mm var(--mx) var(--my)}
.lt-professionnel .lt-recipient{margin-left:auto;width:80mm;margin-top:10mm}
.lt-professionnel .lt-subject{padding-bottom:1.5mm;border-bottom:2px solid var(--accent)}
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
<div class="lt-main"><?= $partMain() ?></div>
<?php $tplBody = (string) ob_get_clean();
