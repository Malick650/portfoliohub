<?php
/** Modèle « Bandeau » : en-tête plein format en couleur, nom en blanc, coordonnées sur une ligne, photo ronde à bord blanc. */
$tplCss = <<<'CSS'
.lt-bandeau .lt-head{display:flex;align-items:center;justify-content:space-between;gap:8mm;padding:13mm var(--mx) 9mm;background:var(--accent);color:#fff}
.lt-bandeau .lt-who{min-width:0}
.lt-bandeau .lt-name{font-size:23pt;line-height:1.15;font-weight:800}
.lt-bandeau .lt-jobtitle{margin-top:1mm;opacity:.92}
.lt-bandeau .lt-contact{margin-top:2.5mm;font-size:9.4pt;color:rgba(255,255,255,.92);display:flex;flex-wrap:wrap;gap:1mm 0}
.lt-bandeau .lt-head .lt-ph{color:rgba(255,255,255,.7)}
.lt-bandeau .lt-photo{width:26mm;height:26mm;flex:0 0 auto;border:1.2mm solid #fff}
.lt-bandeau .lt-main{padding:2mm var(--mx) var(--my)}
.lt-bandeau .lt-recipient{margin-top:11mm}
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
<div class="lt-main"><?= $partMain() ?></div>
<?php $tplBody = (string) ob_get_clean();
