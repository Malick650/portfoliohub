<?php
/** Modèle « Luxe » : en-tête centré, photo ronde au centre, nom en capitales espacées entre deux doubles filets, empattements. */
$tplCss = <<<'CSS'
.lt-luxe .sheet{padding:var(--my) var(--mx)}
.lt-luxe .lt-head{display:flex;flex-direction:column;align-items:center;text-align:center;gap:3.5mm}
.lt-luxe .lt-photo{width:28mm;height:28mm;border:.8mm solid var(--accent);padding:1mm;background:#fff}
.lt-luxe .lt-photo img{border-radius:50%}
.lt-luxe .lt-name{width:100%;padding:3.5mm 0;border-top:3px double var(--accent);border-bottom:3px double var(--accent);font-size:17pt;line-height:1.2;font-weight:500;text-transform:uppercase;letter-spacing:.3em;color:#1f2430}
.lt-luxe .lt-jobtitle{font-style:italic;letter-spacing:.06em;color:var(--accent)}
.lt-luxe .lt-contact{display:flex;flex-wrap:wrap;justify-content:center;gap:1mm 0;font-size:9pt;color:#4a5060}
.lt-luxe .lt-ci{margin:0 2.5mm}
.lt-luxe .lt-ci .lt-i{color:var(--accent)}
.lt-luxe .lt-recipient{margin-left:auto;width:78mm;margin-top:10mm}
.lt-luxe .lt-subject{text-align:center;text-transform:uppercase;letter-spacing:.08em;font-size:10pt}
CSS;
ob_start(); ?>
<header class="lt-head">
 <?= $partPhoto() ?>
 <div class="lt-name"><?= $partName() ?></div>
 <?= $partTitle() ?>
 <div class="lt-contact"><?= $partContacts(false) ?></div>
</header>
<?= $partMain() ?>
<?php $tplBody = (string) ob_get_clean();
