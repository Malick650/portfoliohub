<?php
// Texte de la page ; mise en page : pub__juridique.php. Modifier $jurDate quand le texte change.
$jurTitre = 'Politique de confidentialité';
$jurIntro = 'Les données que nous collectons, pourquoi, et comment les corriger ou les supprimer.';
$jurPage = 'confidentialite';
$jurDate = '26/12/2026';
ob_start();
?>
    <section>
        <h2>1. Responsable du traitement</h2>
        <p><?= APP_NAME ?> est le responsable du traitement de vos données personnelles collectées via la plateforme. Pour toute question, contactez-nous via la page <a href="<?= BASE_PATH ?>/support">Support</a><?= \App\Support\Ui\Plateforme::phraseEmail() ?>.</p>
    </section>

    <section>
        <h2>2. Données collectées</h2>
        <p>Nous collectons uniquement les données nécessaires au bon fonctionnement du service :</p>
        <ul>
            <li><strong>Données d'identification</strong> : nom complet, adresse email, nom d'utilisateur.</li>
            <li><strong>Données de profil</strong> : photo de profil, informations de portfolio et de CV.</li>
            <li><strong>Données de connexion</strong> : adresse IP, navigateur, système d'exploitation, date et heure de connexion.</li>
            <li><strong>Données de paiement</strong> : nous ne stockons jamais vos données bancaires. Les paiements sont traités par des prestataires sécurisés.</li>
        </ul>
    </section>

    <section>
        <h2>3. Utilisation des données</h2>
        <p>Vos données sont utilisées pour :</p>
        <ul>
            <li>Créer et gérer votre compte utilisateur.</li>
            <li>Vous permettre de créer, publier et partager vos portfolios et CV.</li>
            <li>Traiter vos paiements et abonnements.</li>
            <li>Vous envoyer des notifications importantes liées à votre compte.</li>
            <li>Améliorer nos services et détecter les fraudes.</li>
        </ul>
    </section>

    <section>
        <h2>4. Conservation des données</h2>
        <p>Vos données sont conservées pendant toute la durée de votre utilisation du service. En cas de suppression de votre compte, vos données sont effacées de nos serveurs dans un délai de <strong>30 jours</strong>, sauf obligation légale de conservation.</p>
    </section>

    <section>
        <h2>5. Partage des données</h2>
        <p>Nous ne vendons jamais vos données à des tiers. Elles peuvent être partagées uniquement avec :</p>
        <ul>
            <li>Nos prestataires techniques (hébergement, envoi d'emails) dans le cadre strict de la fourniture du service.</li>
<?php if (\App\Support\VerificationRobot::active()): ?>
            <li><strong>Cloudflare</strong> : sur les pages de connexion, d'inscription et de mot de passe oublié, la case « Je ne suis pas un robot » transmet à Cloudflare votre adresse IP et des informations techniques sur votre navigateur, pour écarter les robots. <a href="https://www.cloudflare.com/privacypolicy/" target="_blank" rel="noopener">Règles de confidentialité de Cloudflare</a>.</li>
<?php endif; ?>
            <li>Les autorités compétentes si la loi l'exige.</li>
        </ul>
        <p><strong>Offres d'emploi</strong> : les offres proposées sur la plateforme sont recherchées sur Internet à partir de sources publiques (sites d'emploi, pages et publications ouvertes à tous) ou déposées par des recruteurs. Les coordonnées éventuellement affichées dans une offre sont celles que le recruteur a lui-même rendues publiques. Toute personne concernée peut en demander le retrait via la page support. Vos recherches et les offres que vous consultez servent seulement à vous proposer des offres adaptées ; vous pouvez vider cet historique à tout moment depuis la page des offres.</p>
    </section>

    <section>
        <h2>6. Vos droits</h2>
        <p>Conformément à la réglementation applicable, vous disposez des droits suivants :</p>
        <ul>
            <li><strong>Droit d'accès</strong> : consulter les données que nous détenons sur vous.</li>
            <li><strong>Droit de rectification</strong> : corriger vos données si elles sont inexactes.</li>
            <li><strong>Droit à l'effacement</strong> : demander la suppression de votre compte et de vos données.</li>
            <li><strong>Droit à la portabilité</strong> : recevoir vos données dans un format lisible.</li>
        </ul>
        <p>Pour exercer ces droits, contactez-nous via <a href="<?= BASE_PATH ?>/support">notre page support</a><?= \App\Support\Ui\Plateforme::phraseEmail() ?>.</p>
    </section>

    <section>
        <h2>7. Cookies</h2>
        <p>Nous utilisons des cookies essentiels au fonctionnement du service (session utilisateur, sécurité). Aucun cookie publicitaire ou de tracking tiers n'est utilisé.</p>
    </section>

    <section>
        <h2>8. Sécurité</h2>
        <p>Vos données sont protégées par des mesures de sécurité techniques et organisationnelles : connexion HTTPS, mots de passe chiffrés (bcrypt), accès restreints aux données. En cas de violation, vous serez notifié dans les délais légaux.</p>
    </section>

    <section>
        <h2>9. Modifications</h2>
        <p>Cette politique peut être mise à jour. Vous serez informé de tout changement important par email ou notification sur la plateforme.</p>
    </section>
<?php require app_path('Legacy/pub__juridique.php');
