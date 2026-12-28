<?php
/**
 * Les cinq services en cartes (D-124) : accueil et page « À propos ». Chaque carte montre une vraie image du produit et mène à sa page.
 * Textes : GuidesMarque::services() (ce sont eux que les moteurs peuvent afficher sous le nom du site). Styles : public/css/ph-services.css.
 */
$svB = rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/');
$svV = [   // images : [fichier, largeur, hauteur, forme]
    'creer-un-cv' => [['accueil/cv-2', 720, 1018, 'feuille'], ['accueil/cv-1', 720, 1018, 'feuille']],
    'creer-un-portfolio' => [['demos/site-nova', 960, 610, 'ecran']],
    'creer-un-site-web' => [['demos/site-lima-tel', 390, 650, 'tel'], ['demos/site-marron-tel', 390, 650, 'tel']],
    'lettre-de-motivation' => [['accueil/lettre-1', 720, 1018, 'feuille']],
    'offres-d-emploi' => [['demos/offres', 340, 680, 'tel']],
];
?>
<ul class="sv5"><?php foreach (\App\Services\Seo\GuidesMarque::services() as $svC => [$svN, $svD]): ?>
    <li><a class="sv5-c sv5-<?= $svC ?>" href="<?= $svB . '/' . $svC ?>">
        <span class="sv5-t"><b><?= htmlspecialchars($svN) ?></b><span><?= htmlspecialchars($svD) ?></span></span>
        <span class="sv5-v" aria-hidden="true"><?php foreach ($svV[$svC] ?? [] as [$svF, $svL, $svH, $svG]): ?><img class="sv5-<?= $svG ?>" src="<?= $svB ?>/img/<?= $svF ?>.webp?v=<?= (int) @filemtime(public_path("img/$svF.webp")) ?>" width="<?= $svL ?>" height="<?= $svH ?>" alt="" loading="lazy" decoding="async"><?php endforeach; ?></span>
    </a></li><?php endforeach; ?>
</ul>
