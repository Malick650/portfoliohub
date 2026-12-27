<?php
// Texte de la page ; mise en page : pub__juridique.php. Modifier $jurDate quand le texte change.
$jurTitre = 'Mentions légales';
$jurIntro = 'Informations relatives à l\'éditeur et à l\'hébergement de ' . htmlspecialchars(APP_NAME) . '.';
$jurPage = 'mentions-legales';
$jurDate = '26/12/2026';
ob_start();
?>
    <section>
        <h2>1. Éditeur de la plateforme</h2>
        <p><strong>Nom de la plateforme :</strong> <?= APP_NAME ?></p>
        <p><strong>Directeur de publication :</strong> L'équipe <?= APP_NAME ?></p>
        <p><strong>Contact :</strong> <a href="<?= BASE_PATH ?>/support">Via notre page support</a><?= \App\Support\Ui\Plateforme::phraseEmail() ?></p>
    </section>

    <section>
        <h2>2. Hébergement</h2>
        <p>La plateforme <?= APP_NAME ?> est hébergée par un prestataire d'hébergement professionnel assurant la disponibilité et la sécurité des données.</p>
    </section>

    <section>
        <h2>3. Propriété intellectuelle</h2>
        <p>L'ensemble des contenus présents sur la plateforme <?= APP_NAME ?> (textes, images, logos, design, code source) est protégé par le droit d'auteur et reste la propriété exclusive de <?= APP_NAME ?> ou de ses ayants droit.</p>
        <p>Toute reproduction, représentation, modification ou adaptation, partielle ou totale, est strictement interdite sans autorisation préalable écrite.</p>
        <p><strong>Contenus utilisateurs :</strong> Les portfolios, CV et contenus publiés par les utilisateurs restent leur propriété exclusive. En les publiant sur la plateforme, ils accordent à <?= APP_NAME ?> une licence limitée d'affichage et de distribution.</p>
    </section>

    <section>
        <h2>4. Responsabilité</h2>
        <p><?= APP_NAME ?> s'efforce d'assurer l'exactitude et la mise à jour des informations diffusées, mais ne peut garantir l'exhaustivité ou l'absence d'erreur.</p>
        <p><?= APP_NAME ?> ne saurait être tenu responsable :</p>
        <ul>
            <li>Des interruptions de service pour raisons techniques.</li>
            <li>Du contenu publié par les utilisateurs sur leurs portfolios.</li>
            <li>Des liens vers des sites tiers accessibles depuis la plateforme.</li>
        </ul>
    </section>

    <section>
        <h2>5. Droit applicable</h2>
        <p>Les présentes mentions légales sont soumises au droit en vigueur dans le pays d'exploitation de la plateforme. Tout litige relatif à l'utilisation de la plateforme sera soumis à la juridiction compétente.</p>
    </section>

    <section>
        <h2>6. Contact</h2>
        <p>Pour toute question relative aux présentes mentions légales ou à l'utilisation de la plateforme, contactez-nous via <a href="<?= BASE_PATH ?>/support">notre page support</a><?= \App\Support\Ui\Plateforme::phraseEmail() ?>.</p>
    </section>
<?php require app_path('Legacy/pub__juridique.php');
