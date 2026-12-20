<?php
/** Modèle « Metro » : sans aplat de couleur ; grand nom en capitales, filet épais, coordonnées sur une ligne ; lettre en pleine largeur. */
$tplCss = <<<'CSS'
.lt-metro .lt-head{padding:var(--my) var(--mx) 0;display:flex;align-items:flex-end;justify-content:space-between;gap:8mm}
.lt-metro .lt-who{min-width:0;flex:1 1 auto}
.lt-metro .lt-name{font-size:22pt;line-height:1.1;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:#111318}
.lt-metro .lt-jobtitle{margin-top:1.4mm;font-size:9.5pt;font-weight:600;text-transform:uppercase;letter-spacing:.12em;color:var(--accent)}
.lt-metro .lt-photo{width:22mm;height:22mm;flex:0 0 auto;border-radius:1.5mm}
.lt-metro .lt-rule{margin:3.6mm var(--mx) 0;height:1.3mm;background:var(--accent)}
.lt-metro .lt-contact{margin:2.8mm var(--mx) 0;font-size:8.5pt;color:#2d3340;display:flex;flex-wrap:wrap;gap:1.4mm 0}
.lt-metro .lt-ci .lt-i{color:var(--accent)}
.lt-metro .lt-main{padding:0 var(--mx) var(--my)}
.lt-metro .lt-recipient{margin-top:calc(10mm * var(--sect))}
.lt-metro .lt-subject{text-transform:none}
CSS;
ob_start(); ?>
<header class="lt-head">
 <div class="lt-who">
  <div class="lt-name"><?= $partName() ?></div>
  <?= $partTitle() ?>
 </div>
 <?= $partPhoto() ?>
</header>
<div class="lt-rule" aria-hidden="true"></div>
<div class="lt-contact"><?= $partContacts(false) ?></div>
<div class="lt-main"><?= $partMain() ?></div>
<?php $tplBody = (string) ob_get_clean();
