<?php
/** Modèle « Classique » : nom et coordonnées à gauche, photo ronde à droite, filet de couleur, destinataire à droite. */
$tplCss = <<<'CSS'
.lt-classique .sheet{padding:var(--my) var(--mx)}
.lt-classique .lt-head{display:flex;align-items:center;justify-content:space-between;gap:8mm;padding-bottom:5mm;border-bottom:2px solid var(--accent)}
.lt-classique .lt-who{min-width:0}
.lt-classique .lt-name{font-size:19pt;font-weight:800;letter-spacing:-.01em;color:var(--accent)}
.lt-classique .lt-jobtitle{margin-top:.5mm;color:#3b4150}
.lt-classique .lt-contact{margin-top:2mm;font-size:9.4pt;color:#444b5c;display:flex;flex-direction:column;gap:.6mm}
.lt-classique .lt-ci{margin-right:0}
.lt-classique .lt-ci .lt-i{display:none}
.lt-classique .lt-photo{width:25mm;height:25mm;flex:0 0 auto}
.lt-classique .lt-recipient{margin-left:auto;width:78mm}
.lt-classique .lt-body{text-align:justify}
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
