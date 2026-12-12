<?php
/** Modèle « Chrono » : bandeau gris clair en haut, grand nom en couleur, coordonnées avec icônes, photo ronde à droite. (Page par défaut.) */
$tplCss = <<<'CSS'
.lt-chrono .lt-head{display:flex;align-items:center;justify-content:space-between;gap:8mm;padding:calc(var(--my) - 2mm) var(--mx) calc(var(--my) - 4mm);background:#f3f3f1;border-bottom:1px solid #eceae5}
.lt-chrono .lt-who{min-width:0}
.lt-chrono .lt-name{font-size:23pt;line-height:1.15;font-weight:700;letter-spacing:-.01em;color:var(--accent)}
.lt-chrono .lt-jobtitle{margin-top:1mm;font-size:11pt;color:#3b4150}
.lt-chrono .lt-contact{margin-top:3mm;font-size:8.5pt;color:#2d3340;display:flex;flex-wrap:wrap;gap:1.4mm 0}
.lt-chrono .lt-ci .lt-i{color:var(--accent)}
.lt-chrono .lt-photo{width:24mm;height:24mm;flex:0 0 auto}
.lt-chrono .lt-main{padding:6mm var(--mx) var(--my)}
.lt-chrono .lt-recipient{margin-top:4mm}
CSS;
ob_start(); ?>
<header class="lt-head">
 <div class="lt-who">
  <div class="lt-name"><?= $partName() ?></div>
  <?= $partTitle() ?>
  <div class="lt-contact"><?= $partContacts(true) ?></div>
 </div>
 <?= $partPhoto() ?>
</header>
<div class="lt-main"><?= $partMain() ?></div>
<?php $tplBody = (string) ob_get_clean();
