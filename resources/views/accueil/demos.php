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
$__b = rtrim((string) BASE_PATH, '/');
// [id, repère (titre de la démonstration), lien, bouton, second lien, second bouton, points]
$__sections = [
    ['offres', "Offres d'emploi", $demoLienOffres, 'Trouver mon emploi', $__b . '/publier-une-offre', 'Publier une offre',
        array_filter([$__total > 50 ? number_format($__total, 0, ',', ' ') . ' offres actives' : null, 'Recherche sans inscription', 'Candidature avec votre CV'])],
    ['cv', 'Créateur de CV', $demoLienCv, 'Créer mon CV', $__b . '/modeles#cv', 'Voir les modèles de CV', ['Modèles professionnels', 'Import automatique', '24 langues']],
    ['portfolio', 'Créateur de portfolio', $demoLienPf, 'Créer mon portfolio', $__b . '/modeles#portfolio', 'Voir les portfolios', ['Un lien personnel', 'Ordinateur et téléphone', 'Sans écrire une ligne de code']],
    ['lettre', 'Lettre de motivation', $demoLienLettre, 'Rédiger ma lettre', $__b . '/modeles#lettre', 'Voir les modèles de lettre', ['Adaptée à l\'offre choisie', 'Signature dessinée ou écrite', 'Export PDF']],
];
// Titre au-dessus de la démonstration, texte à côté : l'avantage pour le visiteur, avec les mots qu'il cherche (D-096, D-105)
$__tetes = [
    'offres' => ["Trouvez un emploi, un stage ou une bourse sans visiter dix sites", "Offres d'emploi, stages et bourses au Bénin, en Afrique et dans le monde : une seule recherche réunit les annonces des sites d'emploi, de LinkedIn et de Facebook. Filtrez par métier, ville ou pays, gardez les annonces qui vous intéressent, puis adaptez votre CV et votre lettre au poste choisi. Vous postulez dans la foulée, sans tout recommencer."],
    'cv' => ['Créez un CV professionnel qui donne envie de vous rencontrer', "Créez votre CV en ligne à partir de zéro ou de votre ancien CV en PDF, Word ou photo : vos informations se placent toutes seules. Choisissez un modèle de CV professionnel, changez les couleurs et la police, traduisez-le si le poste le demande, puis téléchargez un PDF que les recruteurs et leurs logiciels lisent sans erreur."],
    'portfolio' => ['Montrez votre travail sur un site à votre nom', "Créez votre portfolio en ligne sans savoir coder : projets, compétences, parcours et contacts réunis derrière un seul lien, à envoyer par WhatsApp ou à mettre sur votre CV. Choisissez un modèle, remplissez le formulaire, votre site se construit sous vos yeux. Vous voyez ensuite combien de personnes le consultent et d'où elles viennent."],
    'lettre' => ['Écrivez une lettre de motivation qui parle vraiment du poste', "Une lettre de motivation prête à envoyer, écrite pour le poste visé. Choisissez l'offre : l'entreprise, l'objet et le texte se préparent avec les informations de votre CV. Vous relisez, vous ajustez le ton, vous ajoutez votre signature. Prenez un modèle assorti à votre CV, puis téléchargez votre lettre en PDF."],
];
// Cartes du haut de page : [images, place (g = gauche, c = centre, d = droite), type, nom, détail, état]
$__cartes = [
    ['lettre', 'g', 'Lettre de motivation', 'Aïcha Dossou', 'Comptable', 'Enregistré'],
    ['cv', 'c', 'CV', 'Jean Dupont', 'Développeur Web Full Stack', 'Enregistré'],
    ['portfolio', 'd', 'Portfolio', 'Marie Kouassi', 'Designer UI/UX & Développeuse Front-End', 'Publié'],
];
$__compte = $isLoggedIn ? $dashUrl : $registerUrl;
?>
<section class="mq-hero">
    <p class="dm-kicker">CV · Portfolio · Lettre · Emploi</p>
    <h1>Créez votre CV, votre lettre <span>et votre portfolio.</span></h1>
    <p class="mq-intro"><?= htmlspecialchars(\App\Models\Setting::platformName()) ?> réunit tout pour votre carrière : un CV professionnel, une lettre de motivation, un site à votre nom et des offres d’emploi de votre pays.</p>
    <div class="mq-actions">
        <a class="btn btn-primary" href="<?= htmlspecialchars($__compte) ?>"><?= $isLoggedIn ? 'Ouvrir mon tableau de bord' : 'Créer mon compte gratuit' ?> →</a>
        <a class="btn mq-clair" href="#demo-offres">Voir la démonstration</a>
    </div>
    <small>Gratuit pour commencer · Sans carte bancaire</small>
    <?php /* Trois cartes en éventail, présentées comme dans la liste « Mes CV » affichée en « Grille » : la feuille, puis le nom, l'état et la date.
             Lettre et CV : les modèles eux-mêmes, en texte (public/js/ph-vrai.js) ; l'image n'est là qu'en attendant. Portfolio : image en haute définition. Mouvement au défilement : public/js/accueil-anim.js. */ ?>
    <div class="mq-scene"><div class="mq-fixe"><div class="mq-pile">
<?php foreach ($__cartes as [$__cle, $__pos, $__type, $__nom, $__detail, $__etat]): ?>
        <article class="mq-f mq-<?= $__pos ?>">
            <div class="mq-feuille">
<?php for ($__n = 1; $__n <= 3; $__n++): $__img = BASE_PATH . '/img/accueil/' . $__cle . '-' . $__n . '.webp?v=' . (int) @filemtime(public_path('img/accueil/' . $__cle . '-' . $__n . '.webp')); ?>
                <span class="mq-vue vrai<?= $__n === 1 ? ' est-vue' : '' ?>"<?php if ($__v = \App\Services\Seo\Galerie::ACCUEIL[$__cle . '-' . $__n] ?? null): ?> data-vrai<?= $__n === 1 ? '' : '-tard' ?>="<?= $__b . \App\Services\Seo\Galerie::vrai(...$__v) ?>" data-l="794"<?php endif; ?>><img <?= $__n === 1 ? 'src' : 'data-src' ?>="<?= htmlspecialchars($__img) ?>" alt="<?= $__n === 1 ? htmlspecialchars('Exemple : ' . $__type . ' de ' . $__nom) : '' ?>" decoding="async"></span>
<?php endfor; ?>
                <span class="mq-plus" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><circle cx="12" cy="5" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="12" cy="19" r="1.7"/></svg></span>
            </div>
            <div class="mq-info">
                <span class="mq-tag"><?= htmlspecialchars($__type) ?></span>
                <b><?= htmlspecialchars($__nom) ?></b>
                <p><?= htmlspecialchars($__detail) ?></p>
                <p class="mq-meta"><span class="mq-etat"><?= $__etat ?></span> Modifié le <?= \App\Support\Heure::date('d/m/Y') ?></p>
            </div>
        </article>
<?php endforeach; ?>
    </div></div></div>
</section>
<?php /* Les cinq services (D-116, cartes D-124) : chacun vers sa page. Ce sont eux que les moteurs peuvent afficher sous le nom du site. */ ?>
<nav class="mq-services" aria-label="Nos services">
    <?php /* Ordinateur : boutons d'action qui ouvrent l'outil, puis les cartes à la suite. */ ?>
    <p class="mq-boutons"><?php $__noms = \App\Services\Seo\GuidesMarque::services(); foreach (['creer-un-cv' => $demoLienCv, 'creer-un-portfolio' => $demoLienPf, 'creer-un-site-web' => $demoLienPf, 'lettre-de-motivation' => $demoLienLettre, 'offres-d-emploi' => $demoLienOffres] as $__c => $__l): ?><a href="<?= htmlspecialchars($__l) ?>"><?= htmlspecialchars($__noms[$__c][0]) ?></a><?php endforeach; ?></p>
    <?php require resource_path('views/public/_services.php'); ?></nav>
<?php foreach ($__sections as $__i => [$__id, $__repere, $__lien, $__bouton, $__lien2, $__bouton2, $__points]): ?>
<section class="dm mq-<?= $__id ?><?= $__i % 2 ? ' mq-inverse' : '' ?>" id="demo-<?= $__id ?>" aria-labelledby="dmH-<?= $__id ?>">
    <h2 class="dm-title mq-titre" id="dmH-<?= $__id ?>"><?= htmlspecialchars($__tetes[$__id][0]) ?></h2>
    <?php /* Ordinateur : texte à gauche ou à droite de la démonstration, en alternance ; boutons et points forts sous elle. Téléphone : dans l'ordre du code. */ ?>
    <div class="mq-rang">
    <div class="mq-ecran">
        <div class="mq-barre" aria-hidden="true">● ● ●</div>
        <div class="dm-ecran" data-w="1440" data-h="800"<?= \App\Services\Accueil\Ecrans::film($__id) ?>>
            <iframe src="<?= BASE_PATH ?>/accueil/demo/<?= $__id ?>" title="Démonstration : <?= htmlspecialchars($__repere) ?>" loading="lazy" tabindex="-1" aria-hidden="true" scrolling="no"></iframe>
        </div>
    </div>
        <p class="mq-appel"><a href="<?= htmlspecialchars($__lien) ?>" class="btn btn-primary"><?= htmlspecialchars($__bouton) ?></a><a href="<?= htmlspecialchars($__lien2) ?>" class="btn mq-clair"><?= htmlspecialchars($__bouton2) ?></a></p>
        <p class="mq-dit"><?= htmlspecialchars($__tetes[$__id][1]) ?></p>
        <ul class="mq-points-forts"><?php foreach ($__points as $__p): ?><li><?= htmlspecialchars($__p) ?></li><?php endforeach; ?></ul>
    </div>
</section>
<?php endforeach; ?>
