<?php
/** Modèle « Circulaire » : colonne de couleur à gauche au bord arrondi (photo ronde, « Informations personnelles »), lettre dans la colonne de droite. */
$tplCss = <<<'CSS'
.lt-circulaire .sheet{display:flex;align-items:stretch}
.lt-circulaire .lt-side{flex:0 0 62mm;display:flex;flex-direction:column;align-items:center;gap:5mm;padding:12mm 7mm;background:var(--accent);color:#fff;border-radius:0 30mm 30mm 0 / 0 22mm 22mm 0}
.lt-circulaire .lt-photo{width:34mm;height:34mm;border:1.2mm solid #fff}
.lt-circulaire .lt-sidetitle{align-self:stretch;margin-top:3mm;padding-bottom:2mm;border-bottom:1px solid rgba(255,255,255,.55);font-size:11pt;font-weight:700}
.lt-circulaire .lt-contact{align-self:stretch;display:flex;flex-direction:column;gap:2.4mm;font-size:8.6pt}
.lt-circulaire .lt-ci{margin-right:0;white-space:normal;align-items:flex-start}
.lt-circulaire .lt-ci .lt-i{margin-top:1px}
.lt-circulaire .lt-side .lt-ph{color:rgba(255,255,255,.7)}
.lt-circulaire .lt-main{flex:1 1 auto;min-width:0;padding:var(--my) var(--mx) var(--my) 10mm}
.lt-circulaire .lt-name{font-size:21pt;line-height:1.15;font-weight:800;color:var(--accent)}
.lt-circulaire .lt-jobtitle{margin-top:1mm;color:#3b4150}
.lt-circulaire .lt-recipient{margin-top:9mm}
CSS;
ob_start(); ?>
<aside class="lt-side">
 <?= $partPhoto() ?>
 <div class="lt-sidetitle">Informations personnelles</div>
 <div class="lt-contact"><?= $partContacts(false) ?></div>
</aside>
<div class="lt-main">
 <div class="lt-name"><?= $partName() ?></div>
 <?= $partTitle() ?>
 <?= $partMain() ?>
</div>
<?php $tplBody = (string) ob_get_clean();
