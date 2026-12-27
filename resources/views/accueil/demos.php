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
// [id, repère, titre, 2e ligne en bleu, texte, lien, bouton, points]
$__sections = [
    ['offres', "Offres d'emploi", 'Toutes les offres,', 'au même endroit.', "Sites d'emploi, LinkedIn et Facebook réunis. Tapez un métier, choisissez un pays.", $demoLienOffres, 'Trouver mon emploi',
        array_filter([$__total > 50 ? number_format($__total, 0, ',', ' ') . ' offres actives' : null, 'Recherche sans inscription', 'Candidature avec votre CV'])],
    ['cv', 'Créateur de CV', 'Un CV qui décroche', 'des entretiens.', 'Importez votre ancien CV, choisissez un modèle, téléchargez en PDF.', $demoLienCv, 'Créer mon CV', ['Modèles professionnels', 'Import automatique', '24 langues']],
    ['portfolio', 'Créateur de portfolio', 'Votre site en ligne', "aujourd'hui.", 'Sans écrire une ligne de code.', $demoLienPf, 'Créer mon portfolio', ['Un lien personnel', 'Ordinateur et téléphone']],
    ['lettre', 'Lettre de motivation', 'Une lettre sur mesure', 'pour chaque offre.', 'Rédigée avec vous, sans page blanche.', $demoLienLettre, 'Rédiger ma lettre', ['Adaptée à l\'offre choisie', 'Export PDF']],
];
// Titre et texte sur toute la largeur, au-dessus de la démonstration (ordinateur) ou dessous (téléphone) : l'avantage pour le visiteur, avec les mots qu'il cherche (D-096)
$__tetes = [
    'offres' => ["Trouvez un emploi, un stage ou une bourse sans visiter dix sites", "Une seule recherche réunit les annonces des sites d'emploi, de LinkedIn et de Facebook, au Bénin, en Afrique et dans le monde. Choisissez une offre, adaptez votre CV et postulez dans la foulée."],
    'cv' => ['Créez un CV professionnel qui donne envie de vous rencontrer', "Partez de zéro ou de votre ancien CV en PDF, Word ou photo : vos informations se placent toutes seules. Choisissez un modèle et téléchargez un PDF que les recruteurs et leurs logiciels lisent sans erreur."],
    'portfolio' => ['Montrez votre travail sur un site à votre nom', "Projets, compétences et contacts réunis derrière un seul lien, à envoyer par WhatsApp ou à mettre sur votre CV. Vous voyez ensuite combien de personnes le consultent et d'où elles viennent."],
    'lettre' => ['Écrivez une lettre de motivation qui parle vraiment du poste', "Choisissez l'offre : l'entreprise, l'objet et le texte se préparent avec les informations de votre CV. Vous relisez, vous ajustez, vous envoyez en PDF."],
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
    <h1>Votre carrière mérite <span>une plus belle entrée.</span></h1>
    <p class="mq-intro">Créez votre CV, votre portfolio et vos lettres, puis partagez tout avec un seul lien.</p>
    <div class="mq-actions">
        <a class="btn btn-primary" href="<?= htmlspecialchars($__compte) ?>"><?= $isLoggedIn ? 'Ouvrir mon tableau de bord' : 'Créer mon compte gratuit' ?> →</a>
        <a class="btn mq-clair" href="#demo-offres">Voir la démonstration</a>
    </div>
    <small>Gratuit pour commencer · Sans carte bancaire</small>
    <?php /* Trois cartes en éventail, présentées comme dans la liste « Mes CV » affichée en « Grille » : la feuille, puis le nom, l'état et la date.
             Images : vrais rendus des modèles du site (public/img/accueil/). Mouvement au défilement : public/js/accueil-anim.js. */ ?>
    <div class="mq-scene"><div class="mq-fixe"><div class="mq-pile">
<?php foreach ($__cartes as [$__cle, $__pos, $__type, $__nom, $__detail, $__etat]): ?>
        <article class="mq-f mq-<?= $__pos ?>">
            <div class="mq-feuille">
<?php for ($__n = 1; $__n <= 3; $__n++): $__img = BASE_PATH . '/img/accueil/' . $__cle . '-' . $__n . '.webp?v=' . (int) @filemtime(public_path('img/accueil/' . $__cle . '-' . $__n . '.webp')); ?>
                <img class="mq-vue<?= $__n === 1 ? ' est-vue' : '' ?>" <?= $__n === 1 ? 'src' : 'data-src' ?>="<?= htmlspecialchars($__img) ?>" alt="<?= $__n === 1 ? htmlspecialchars('Exemple : ' . $__type . ' de ' . $__nom) : '' ?>" width="720" height="1018" decoding="async">
<?php endfor; ?>
                <span class="mq-plus" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><circle cx="12" cy="5" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="12" cy="19" r="1.7"/></svg></span>
            </div>
            <div class="mq-info">
                <span class="mq-tag"><?= htmlspecialchars($__type) ?></span>
                <b><?= htmlspecialchars($__nom) ?></b>
                <p><?= htmlspecialchars($__detail) ?></p>
                <p class="mq-meta"><span class="mq-etat"><?= $__etat ?></span> Modifié le <?= date('d/m/Y') ?></p>
            </div>
        </article>
<?php endforeach; ?>
    </div></div></div>
</section>
<?php foreach ($__sections as $__i => [$__id, $__kicker, $__titre, $__bleu, $__sous, $__lien, $__bouton, $__points]): ?>
<section class="dm mq-<?= $__id ?><?= $__i % 2 ? ' mq-inverse' : '' ?>" id="demo-<?= $__id ?>" aria-labelledby="dmH-<?= $__id ?>">
    <div class="container mq-tete">
        <h2 id="dmH-<?= $__id ?>"><?= htmlspecialchars($__tetes[$__id][0]) ?></h2>
        <p><?= htmlspecialchars($__tetes[$__id][1]) ?></p>
    </div>
    <div class="container mq-grille">
        <div class="mq-texte">
            <p class="dm-kicker"><?= htmlspecialchars($__kicker) ?></p>
            <h3 class="dm-title"><?= htmlspecialchars($__titre) ?> <span><?= htmlspecialchars($__bleu) ?></span></h3>
            <p class="dm-sub"><?= htmlspecialchars($__sous) ?></p>
            <ul><?php foreach ($__points as $__p): ?><li><?= htmlspecialchars($__p) ?></li><?php endforeach; ?></ul>
            <a href="<?= htmlspecialchars($__lien) ?>" class="btn btn-primary"><?= htmlspecialchars($__bouton) ?> →</a>
        </div>
        <div class="mq-ecran">
            <div class="mq-barre" aria-hidden="true">● ● ●</div>
            <div class="dm-ecran" data-w="1440" data-h="<?= 800 ?>">
                <iframe src="<?= BASE_PATH ?>/accueil/demo/<?= $__id ?>" title="Démonstration : <?= htmlspecialchars($__kicker) ?>" loading="lazy" tabindex="-1" aria-hidden="true" scrolling="no"></iframe>
            </div>
        </div>
    </div>
</section>
<?php endforeach; ?>
