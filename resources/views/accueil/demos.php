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
    <div class="mq-pile">
        <article class="mq-f mq-g">
            <span class="mq-tag">Lettre de motivation</span>
            <b>Aïcha Dossou</b><small>Comptable · Akpakpa, Cotonou<br>aicha.dossou@email.com · +229 96 12 34 56</small>
            <p class="mq-droite">Cabinet Lumière Audit<br>Mme Grâce Houngbo<br>Porto-Novo</p>
            <p><strong>Objet : Candidature au poste de Comptable</strong></p>
            <p>Madame, Monsieur,</p>
            <p>Comptable rigoureuse, titulaire d'une licence en comptabilité, j'accompagne depuis trois ans les clients du Cabinet Alpha Conseil.</p>
            <p>Votre offre a retenu toute mon attention : paie, trésorerie et bilans correspondent à mon expérience.</p>
            <p>Je vous prie d'agréer l'expression de mes salutations distinguées.</p>
        </article>
        <article class="mq-f mq-c">
            <div class="mq-cote"><em>JD</em><h4>Contact</h4><p>Cotonou, Bénin<br>jean.dupont@email.com<br>+229 97 00 00 00<br>jeandupont.dev</p><h4>Compétences</h4><p>PHP<br>JavaScript<br>Laravel<br>MySQL</p><h4>Langues</h4><p>Français<br>Anglais</p></div>
            <div><span class="mq-tag">CV</span><b>Jean Dupont</b><strong>Développeur Web Full Stack</strong><h4>Profil</h4><p>Développeur passionné avec 5 ans d'expérience dans la création d'applications web modernes.</p><h4>Expérience</h4><p><strong>Développeur web</strong><br>Agence Numérique · 2022 – 2026<br>Applications en PHP et JavaScript.</p><p><strong>Développeur junior</strong><br>Studio Web · 2021 – 2022</p><h4>Formation</h4><p>Licence en informatique · 2021</p></div>
        </article>
        <article class="mq-f mq-d">
            <span class="mq-tag">Portfolio</span>
            <b>Marie Kouassi</b><small>Designer UI/UX &amp; Développeuse Front-End<br>Cotonou, Bénin</small>
            <h3>Des projets qui parlent pour moi.</h3>
            <div class="mq-projets"><div><u></u>Application de livraison</div><div><u></u>Site vitrine hôtel</div><div><u></u>Identité de marque</div><div><u></u>Tableau de bord</div></div>
            <span class="mq-cta">Me contacter</span>
        </article>
    </div>
</section>
<?php foreach ($__sections as $__i => [$__id, $__kicker, $__titre, $__bleu, $__sous, $__lien, $__bouton, $__points]): ?>
<section class="dm mq-<?= $__id ?><?= $__i % 2 ? ' mq-inverse' : '' ?>" id="demo-<?= $__id ?>" aria-labelledby="dmT-<?= $__id ?>">
    <div class="container mq-grille">
        <div class="mq-texte">
            <p class="dm-kicker"><?= htmlspecialchars($__kicker) ?></p>
            <h2 class="dm-title" id="dmT-<?= $__id ?>"><?= htmlspecialchars($__titre) ?> <span><?= htmlspecialchars($__bleu) ?></span></h2>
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
