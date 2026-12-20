<?php
/**
 * Démonstrations de la page d'accueil (D-057, D-058) : quatre sections « titre, vrai écran animé, bouton ».
 * Chaque écran est une page isolée (/accueil/demo/{écran}, App\Http\Controllers\AccueilDemoController) montrée dans une iframe
 * non cliquable : le visiteur regarde l'outil fonctionner, comme une vidéo. Mise à l'échelle : public/js/accueil-demos.js.
 *
 * @var array{total:int} $demoOffres
 * @var string $demoLienOffres
 * @var string $demoLienCv
 * @var string $demoLienPf
 * @var string $demoLienLettre
 */
$__total = (int) ($demoOffres['total'] ?? 0);
$__sections = [
    ['offres', "Offres d'emploi, stages et bourses", "Votre prochain emploi est déjà en ligne.<br>Nous le trouvons pour vous.",
        ($__total > 50 ? '<strong>' . number_format($__total, 0, ',', ' ') . ' offres actives</strong> en ce moment, rassemblées depuis les sites d\'emploi, LinkedIn et Facebook.' : 'Les offres des sites d\'emploi, de LinkedIn et de Facebook, rassemblées au même endroit.') . ' Tapez un métier, choisissez un pays : le reste, c\'est nous.',
        $demoLienOffres, 'Trouver mon emploi maintenant', 'Gratuit, sans inscription pour chercher. Postulez avec votre CV PortfolioHub.', 1440, 800],
    ['cv', 'Créateur de CV', 'Un CV qui décroche des entretiens,<br>prêt en 5 minutes.',
        'Vous remplissez à gauche, votre CV se met en page à droite, à chaque lettre. Changez de modèle en un clic, réglez l\'en-tête, la police et les couleurs, téléchargez en PDF.',
        $demoLienCv, 'Créer mon CV gratuitement', 'Des modèles professionnels. Importez votre ancien CV : nous remplissons tout.', 1440, 800],
    ['portfolio', 'Créateur de portfolio', 'Votre site professionnel en ligne aujourd\'hui,<br>sans écrire une ligne de code.',
        'Coach, consultant, artisan, freelance : présentez vos services, vos réalisations et vos avis clients. Un lien à partager sur WhatsApp, LinkedIn ou votre carte de visite.',
        $demoLienPf, 'Créer mon portfolio maintenant', 'Des modèles prêts à l\'emploi, un lien personnel, visible sur ordinateur comme sur téléphone.', 1440, 800],
    ['lettre', 'Lettre de motivation', 'Une lettre sur mesure pour chaque offre,<br>rédigée avec vous en 30 secondes.',
        'Choisissez votre CV et l\'offre visée : l\'assistant écrit une lettre qui parle de vous et du poste. Vous relisez, vous ajustez, vous signez.',
        $demoLienLettre, 'Rédiger ma lettre maintenant', 'Une lettre différente pour chaque candidature, sans page blanche.', 1440, 800],
];
foreach ($__sections as $__i => [$__id, $__kicker, $__titre, $__sous, $__lien, $__bouton, $__note, $__w, $__h]):
    $__centre = $__id === 'offres';
?>
<section class="dm<?= $__i === 0 ? ' dm--first' : '' ?>" id="demo-<?= $__id ?>" aria-labelledby="dmT-<?= $__id ?>">
    <div class="container dm-head<?= $__centre ? ' dm-head--center' : '' ?>">
        <p class="dm-kicker"><?= htmlspecialchars($__kicker) ?></p>
        <h2 class="dm-title" id="dmT-<?= $__id ?>"><?= $__titre ?></h2>
        <p class="dm-sub"><?= $__sous ?></p>
    </div>
    <div class="dm-wide">
        <div class="dm-ecran" data-w="<?= $__w ?>" data-h="<?= $__h ?>">
            <iframe src="<?= BASE_PATH ?>/accueil/demo/<?= $__id ?>" title="Démonstration : <?= htmlspecialchars($__kicker) ?>" loading="lazy" tabindex="-1" aria-hidden="true" inert></iframe>
        </div>
    </div>
    <div class="container dm-cta<?= $__centre ? ' dm-cta--center' : '' ?>">
        <a href="<?= htmlspecialchars($__lien) ?>" class="btn btn-primary dm-btn"><?= htmlspecialchars($__bouton) ?></a>
        <span><?= htmlspecialchars($__note) ?></span>
    </div>
</section>
<?php endforeach; ?>
