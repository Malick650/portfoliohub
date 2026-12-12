<?php
/** Modèle « Minimal » : très épuré, nom discret en petites capitales, objet souligné, photo ronde discrète. */
$tplCss = <<<'CSS'
.lt-minimal .sheet{padding:calc(var(--my) + 6mm) var(--mx) var(--my)}
.lt-minimal .lt-head{display:flex;align-items:center;justify-content:space-between;gap:8mm}
.lt-minimal .lt-name{font-size:10pt;font-weight:700;letter-spacing:.16em;text-transform:uppercase}
.lt-minimal .lt-jobtitle{margin-top:.5mm;font-size:9pt;color:#6b7280}
.lt-minimal .lt-contact{margin-top:1.5mm;font-size:9pt;color:#6b7280;display:flex;flex-wrap:wrap;gap:.6mm 0}
.lt-minimal .lt-ci .lt-i{display:none}
.lt-minimal .lt-photo{width:17mm;height:17mm;flex:0 0 auto}
.lt-minimal .lt-recipient{margin-top:16mm;font-size:10pt}
.lt-minimal .lt-subject{font-weight:600;display:inline-block;border-bottom:2px solid var(--accent);padding-bottom:1mm}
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
