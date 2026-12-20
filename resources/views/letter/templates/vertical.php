<?php
/** Modèle « Vertical » : liseré de couleur sur toute la hauteur, colonne teintée (photo, nom, coordonnées avec icônes), lettre dans la colonne de droite. */
$tplCss = <<<'CSS'
.lt-vertical .sheet{display:flex;align-items:stretch}
.lt-vertical .lt-edge{flex:0 0 4.5mm;background:var(--accent)}
.lt-vertical .lt-side{flex:0 0 64mm;display:flex;flex-direction:column;gap:4mm;padding:var(--my) 6mm var(--my) 7mm;background:var(--tint);overflow-wrap:break-word}
.lt-vertical .lt-photo{width:30mm;height:30mm;border:1mm solid #fff;box-shadow:0 0 0 .3mm var(--accent)}
.lt-vertical .lt-name{font-size:17pt;line-height:1.15;font-weight:700;color:var(--dark)}
.lt-vertical .lt-jobtitle{margin-top:-2mm;font-size:9.5pt;color:var(--accent)}
.lt-vertical .lt-sidetitle{margin-top:4mm;font-size:12pt;line-height:1.25;font-weight:600;color:var(--accent)}
.lt-vertical .lt-contact{display:flex;flex-direction:column;gap:2.6mm;font-size:8.6pt;color:#2d3340}
.lt-vertical .lt-ci{margin-right:0;white-space:normal;align-items:flex-start}
.lt-vertical .lt-ci .lt-i{margin-top:1px;color:var(--accent)}
.lt-vertical .lt-main{flex:1 1 auto;min-width:0;padding:var(--my) var(--mx) var(--my) 10mm}
.lt-vertical .lt-recipient{margin-top:0}
CSS;
ob_start(); ?>
<div class="lt-edge" aria-hidden="true"></div>
<aside class="lt-side">
 <?= $partPhoto() ?>
 <div class="lt-name"><?= $partName() ?></div>
 <?= $partTitle() ?>
 <div class="lt-sidetitle"><?= $e($LBL['infos']) ?></div>
 <div class="lt-contact"><?= $partContacts(false) ?></div>
</aside>
<div class="lt-main"><?= $partMain() ?></div>
<?php $tplBody = (string) ob_get_clean();
