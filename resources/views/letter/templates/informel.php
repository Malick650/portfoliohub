<?php
/** Modèle « Informel » : colonne foncée pleine hauteur (petit bloc de couleur, photo, fiche à libellés), nom en grand au-dessus de la lettre. */
$tplCss = <<<'CSS'
.lt-informel .sheet{display:flex;align-items:stretch}
.lt-informel .lt-side{flex:0 0 64mm;overflow-wrap:break-word;display:flex;flex-direction:column;gap:3.6mm;padding:0 7mm var(--my);background:var(--dark);color:#fff}
.lt-informel .lt-cap{height:14mm;margin:0 -7mm 4mm;background:var(--accent);opacity:.85}
.lt-informel .lt-photo{width:32mm;height:32mm;border:1mm solid rgba(255,255,255,.9);margin-bottom:1mm}
.lt-informel .lt-sidetitle{font-size:11.5pt;line-height:1.25;font-weight:600;color:#fff;opacity:.92;padding-bottom:2.2mm;border-bottom:1px solid rgba(255,255,255,.35)}
.lt-informel .lt-info-l{font-size:8.2pt;font-weight:700;color:#fff}
.lt-informel .lt-info-v{font-size:8.6pt;color:rgba(255,255,255,.82)}
.lt-informel .lt-side .lt-ph{color:rgba(255,255,255,.65)}
.lt-informel .lt-main{flex:1 1 auto;min-width:0;padding:0 var(--mx) var(--my) 10mm}
.lt-informel .lt-top{padding-top:calc(var(--my) - 6mm)}
.lt-informel .lt-top:before{content:"";display:block;width:16mm;height:1.6mm;margin-bottom:4mm;background:var(--accent)}
.lt-informel .lt-name{font-size:21pt;line-height:1.15;font-weight:800;color:var(--dark)}
.lt-informel .lt-jobtitle{margin-top:1mm;color:#3b4150}
.lt-informel .lt-recipient{margin-top:calc(10mm * var(--sect))}
CSS;
ob_start(); ?>
<aside class="lt-side">
 <div class="lt-cap" aria-hidden="true"></div>
 <?= $partPhoto() ?>
 <div class="lt-sidetitle"><?= $e($LBL['infos']) ?></div>
 <?= $partInfos(true) ?>
</aside>
<div class="lt-main">
 <div class="lt-top">
  <div class="lt-name"><?= $partName() ?></div>
  <?= $partTitle() ?>
 </div>
 <?= $partMain() ?>
</div>
<?php $tplBody = (string) ob_get_clean();
