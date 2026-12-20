<?php
/** Modèle « Horizontal » : bandes de couleur en haut et en bas de la page, fiche « Informations personnelles » à gauche (libellés), lettre à droite. */
$tplCss = <<<'CSS'
.lt-horizontal .sheet{display:flex;flex-direction:column}
.lt-horizontal .lt-band{flex:0 0 7mm;background:var(--accent)}
.lt-horizontal .lt-band-bas{margin-top:auto}
.lt-horizontal .lt-cols{flex:1 0 auto;display:flex;align-items:stretch}
.lt-horizontal .lt-side{flex:0 0 64mm;padding:calc(var(--my) - 4mm) 6mm var(--my) 9mm;overflow-wrap:break-word;background:var(--tint);display:flex;flex-direction:column;gap:3.4mm}
.lt-horizontal .lt-photo{width:28mm;height:28mm;margin-bottom:1mm}
.lt-horizontal .lt-sidetitle{font-size:12pt;line-height:1.25;font-weight:700;color:var(--accent);padding-bottom:2.4mm;border-bottom:.5mm solid var(--accent)}
.lt-horizontal .lt-info-l{font-size:8.2pt;font-weight:700;color:#1f2430}
.lt-horizontal .lt-info-v{font-size:8.6pt;color:#3b4150}
.lt-horizontal .lt-main{flex:1 1 auto;min-width:0;padding:calc(var(--my) - 4mm) var(--mx) var(--my) 9mm}
.lt-horizontal .lt-name{font-size:20pt;line-height:1.15;font-weight:700;color:#1f2430}
.lt-horizontal .lt-jobtitle{margin-top:1mm;color:var(--accent)}
.lt-horizontal .lt-recipient{margin-top:calc(9mm * var(--sect))}
CSS;
ob_start(); ?>
<div class="lt-band" aria-hidden="true"></div>
<div class="lt-cols">
 <aside class="lt-side">
  <?= $partPhoto() ?>
  <div class="lt-sidetitle"><?= $e($LBL['infos']) ?></div>
  <?= $partInfos(true) ?>
 </aside>
 <div class="lt-main">
  <div class="lt-name"><?= $partName() ?></div>
  <?= $partTitle() ?>
  <?= $partMain() ?>
 </div>
</div>
<div class="lt-band lt-band-bas" aria-hidden="true"></div>
<?php $tplBody = (string) ob_get_clean();
