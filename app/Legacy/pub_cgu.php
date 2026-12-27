<?php
// Texte de la page ; mise en page : pub__juridique.php. Modifier $jurDate quand le texte change.
$jurTitre = 'Conditions d\'utilisation';
$jurIntro = 'En utilisant ' . htmlspecialchars(APP_NAME) . ', vous acceptez les présentes conditions.';
$jurPage = 'cgu';
$jurDate = '26/12/2026';
ob_start();
?>
    <section>
        <h2>1. Objet</h2>
        <p>Les présentes Conditions Générales d'Utilisation (CGU) régissent l'utilisation de la plateforme <?= APP_NAME ?>, accessible à l'adresse <?= APP_URL ?>. En créant un compte, l'utilisateur accepte sans réserve les présentes CGU.</p>
    </section>

    <section>
        <h2>2. Inscription et compte utilisateur</h2>
        <p>L'accès à certaines fonctionnalités nécessite la création d'un compte. L'utilisateur s'engage à :</p>
        <ul>
            <li>Fournir des informations exactes et à jour lors de l'inscription.</li>
            <li>Maintenir la confidentialité de ses identifiants de connexion.</li>
            <li>Notifier immédiatement <?= APP_NAME ?> en cas d'utilisation non autorisée de son compte.</li>
        </ul>
        <p><?= APP_NAME ?> se réserve le droit de suspendre ou supprimer tout compte en cas de violation des présentes CGU.</p>
    </section>

    <section>
        <h2>3. Utilisation autorisée</h2>
        <p>La plateforme est destinée à la création et au partage de portfolios et CV professionnels. Il est interdit de :</p>
        <ul>
            <li>Publier du contenu illégal, diffamatoire, obscène ou portant atteinte à des droits tiers.</li>
            <li>Utiliser la plateforme à des fins de spam ou d'activités frauduleuses.</li>
            <li>Tenter de compromettre la sécurité ou le bon fonctionnement de la plateforme.</li>
            <li>Usurper l'identité d'une autre personne.</li>
        </ul>
    </section>

    <section>
        <h2>4. Abonnements et paiements</h2>
        <p>Certaines fonctionnalités sont soumises à abonnement payant. Les conditions tarifaires sont disponibles sur la <a href="<?= BASE_PATH ?>/#tarifs">page Tarifs</a>.</p>
        <ul>
            <li>Les abonnements sont payables à l'avance selon la périodicité choisie.</li>
            <li>Les paiements sont traités par des prestataires sécurisés.</li>
            <li>Aucun remboursement n'est accordé pour les périodes déjà entamées, sauf disposition légale contraire.</li>
        </ul>
    </section>

    <section>
        <h2>5. Contenu utilisateur</h2>
        <p>L'utilisateur reste propriétaire de tout contenu qu'il publie sur la plateforme. Il accorde à <?= APP_NAME ?> une licence non exclusive d'affichage et de distribution dans le cadre du service.</p>
        <p><?= APP_NAME ?> ne contrôle pas le contenu publié et ne peut être tenu responsable des publications des utilisateurs. Tout contenu signalé comme inapproprié pourra être supprimé.</p>
    </section>

    <section>
        <h2>6. Offres d'emploi, stages et bourses</h2>
        <p>Les offres affichées dans la rubrique « Offres d'emploi » sont, pour l'essentiel, <strong>recherchées et collectées automatiquement sur Internet</strong>, à partir de sources accessibles publiquement : sites d'emploi, flux publics, pages et publications ouvertes à tous, sites d'organismes. D'autres sont déposées directement par des recruteurs. Chaque offre indique, lorsqu'elle est connue, sa source et un lien vers l'annonce d'origine.</p>
        <p><?= APP_NAME ?> n'est ni l'employeur ni l'auteur de ces offres et n'intervient pas dans les recrutements. Les offres sont reprises à titre d'information : <?= APP_NAME ?> ne garantit ni leur exactitude, ni leur disponibilité, ni leur sérieux, et ne saurait être tenu responsable de leur contenu, des décisions prises sur leur fondement ou des échanges entre candidats et recruteurs. Vérifiez toujours l'offre auprès de sa source. <strong>Un recrutement sérieux ne demande jamais d'argent pour postuler</strong> : signalez-nous toute offre suspecte.</p>
        <p>Le titulaire des droits sur une annonce, ou toute personne citée dans une annonce, peut en demander la correction ou le retrait via <a href="<?= BASE_PATH ?>/support">notre page support</a> ; la demande est traitée dans les meilleurs délais.</p>
    </section>

    <section id="alerte">
        <h2>Avis très important : recrutement et arnaques</h2>
        <?php include resource_path('views/user/partials/alerte-texte.php'); ?>
    </section>

    <section>
        <h2>7. Disponibilité du service</h2>
        <p><?= APP_NAME ?> s'efforce d'assurer la disponibilité du service 24h/24, 7j/7, mais ne garantit pas une disponibilité ininterrompue. Des interruptions peuvent survenir pour maintenance ou raisons techniques.</p>
    </section>

    <section>
        <h2>8. Suspension et résiliation</h2>
        <p>L'utilisateur peut supprimer son compte à tout moment depuis ses paramètres. <?= APP_NAME ?> se réserve le droit de suspendre ou supprimer tout compte en cas de violation des présentes CGU, sans préavis ni remboursement.</p>
        <p>En cas de suspension, l'utilisateur peut contacter le support via <a href="<?= BASE_PATH ?>/support">notre page support</a><?= \App\Support\Ui\Plateforme::phraseEmail() ?>.</p>
    </section>

    <section>
        <h2>9. Limitation de responsabilité</h2>
        <p><?= APP_NAME ?> ne saurait être tenu responsable des dommages directs ou indirects résultant de l'utilisation ou de l'impossibilité d'utiliser la plateforme, ni de la perte de données.</p>
    </section>

    <section>
        <h2>10. Modification des CGU</h2>
        <p><?= APP_NAME ?> se réserve le droit de modifier les présentes CGU à tout moment. Les utilisateurs seront informés des modifications importantes. La poursuite de l'utilisation du service après notification vaut acceptation des nouvelles conditions.</p>
    </section>

    <section>
        <h2>11. Contact</h2>
        <p>Pour toute question relative aux présentes CGU, contactez-nous via <a href="<?= BASE_PATH ?>/support">notre page support</a><?= \App\Support\Ui\Plateforme::phraseEmail() ?>.</p>
    </section>
<?php require app_path('Legacy/pub__juridique.php');
