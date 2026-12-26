<?php

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conditions d'utilisation – <?= APP_NAME ?></title>
    <link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --bg: #F2F1EF; --bg-card: #FFFFFF; --dark: #0D0C0A; --text: #1A1916;
            --text-muted: #6B6860; --accent: #6D28D9; --accent-2: #7C3AED;
            --accent-glow: rgba(109,40,217,.2); --border: rgba(0,0,0,.08);
            --radius: 16px; --radius-lg: 28px;
            --font-display: 'Instrument Serif', Georgia, serif;
            --font-body: 'DM Sans', sans-serif;
            --transition: all .3s cubic-bezier(.4,0,.2,1);
            --nav-h: 64px;
        }
        body { font-family: var(--font-body); background: var(--bg); color: var(--text); min-height: 100vh; }
        a { text-decoration: none; color: inherit; }
        .nav { position: fixed; top: 12px; left: 50%; transform: translateX(-50%); width: calc(100% - 32px); max-width: 1080px; background: rgba(242,241,239,.88); backdrop-filter: blur(20px); border: 1px solid var(--border); border-radius: var(--radius-lg); height: var(--nav-h); z-index: 1000; transition: var(--transition); }
        .nav.scrolled { background: rgba(242,241,239,.96); box-shadow: 0 8px 32px rgba(0,0,0,.08); }
        .nav-inner { display: flex; align-items: center; justify-content: space-between; height: 100%; padding: 0 20px; }
        .nav-logo { display: flex; align-items: center; gap: 10px; font-weight: 600; font-size: 1.05rem; }
        .nav-logo-icon { width: 34px; height: 34px; background: var(--accent); border-radius: 10px; display: flex; align-items: center; justify-content: center; }
        .nav-logo-icon svg { width: 18px; height: 18px; stroke: #fff; fill: none; stroke-width: 2.5; }
        .nav-actions { display: flex; align-items: center; gap: 8px; }
        .btn { display: inline-flex; align-items: center; gap: 8px; padding: 9px 18px; border-radius: 50px; font-family: var(--font-body); font-weight: 500; font-size: .85rem; transition: var(--transition); white-space: nowrap; cursor: pointer; border: none; }
        .btn-primary { background: var(--accent); color: #fff; }
        .btn-primary:hover { background: var(--accent-2); transform: translateY(-1px); }
        .btn-outline { background: transparent; color: var(--text); border: 1.5px solid var(--border); }
        .btn-outline:hover { background: var(--bg-card); border-color: var(--accent); color: var(--accent); }
        .page-wrapper { max-width: 760px; margin: 0 auto; padding: calc(var(--nav-h) + 52px) 24px 0; }
        .page-hero { text-align: center; margin-bottom: 48px; }
        .page-badge { display: inline-flex; align-items: center; gap: 6px; background: rgba(109,40,217,.08); border: 1px solid rgba(109,40,217,.18); border-radius: 50px; padding: 5px 14px; font-size: .75rem; font-weight: 600; color: var(--accent); margin-bottom: 18px; }
        .page-hero h1 { font-family: var(--font-display); font-size: 2.6rem; line-height: 1.15; margin-bottom: 14px; }
        .page-hero p { font-size: .95rem; color: var(--text-muted); line-height: 1.65; }
        .legal-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); padding: 36px 40px; margin-bottom: 20px; }
        .legal-card h2 { font-family: var(--font-display); font-size: 1.25rem; margin-bottom: 14px; }
        .legal-card p, .legal-card li { font-size: .92rem; color: var(--text-muted); line-height: 1.75; margin-bottom: 10px; }
        .legal-card ul { padding-left: 20px; margin-bottom: 10px; }
        .legal-card li { margin-bottom: 6px; }
        .legal-card strong { color: var(--text); font-weight: 600; }
        .update-date { text-align: center; font-size: .8rem; color: var(--text-muted); margin: 32px 0 16px; }
        @media (max-width: 600px) { .page-hero h1 { font-size: 1.9rem; } .legal-card { padding: 24px 20px; } }
    </style>
<style>@media(max-width:600px){html body .container,html body .nav-inner,html body .page-wrapper,html body .cta-section{padding-left:6px!important;padding-right:6px!important}html body .nav-inner{gap:6px}html body .nav-actions{gap:4px!important;min-width:0}html body .nav-actions .btn{padding:8px 9px!important;font-size:12.5px!important;white-space:nowrap}html body .cta-inner{padding-left:14px!important;padding-right:14px!important}}</style>
</head>
<body>

<nav class="nav" id="navbar">
    <div class="nav-inner">
        <a href="<?= BASE_PATH ?>/" class="nav-logo">
            <div class="nav-logo-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg></div>
            <?= APP_NAME ?>
        </a>
        <div class="nav-actions">
            <a href="<?= BASE_PATH ?>/" class="btn btn-outline">Accueil</a>
            <a href="<?= BASE_PATH ?>/<?= isLoggedIn() ? 'utilisateur/dashboard' : 'register' ?>" class="btn btn-primary"><?= isLoggedIn() ? 'Mon espace' : 'Commencer' ?></a>
        </div>
    </div>
</nav>

<div class="page-wrapper">
    <div class="page-hero">
        <div class="page-badge">📄 CGU</div>
        <h1>Conditions d'utilisation</h1>
        <p>En utilisant <?= APP_NAME ?>, vous acceptez les présentes conditions. Lisez-les attentivement.</p>
    </div>

    <div class="legal-card">
        <h2>1. Objet</h2>
        <p>Les présentes Conditions Générales d'Utilisation (CGU) régissent l'utilisation de la plateforme <?= APP_NAME ?>, accessible à l'adresse <?= APP_URL ?>. En créant un compte, l'utilisateur accepte sans réserve les présentes CGU.</p>
    </div>

    <div class="legal-card">
        <h2>2. Inscription et compte utilisateur</h2>
        <p>L'accès à certaines fonctionnalités nécessite la création d'un compte. L'utilisateur s'engage à :</p>
        <ul>
            <li>Fournir des informations exactes et à jour lors de l'inscription.</li>
            <li>Maintenir la confidentialité de ses identifiants de connexion.</li>
            <li>Notifier immédiatement <?= APP_NAME ?> en cas d'utilisation non autorisée de son compte.</li>
        </ul>
        <p><?= APP_NAME ?> se réserve le droit de suspendre ou supprimer tout compte en cas de violation des présentes CGU.</p>
    </div>

    <div class="legal-card">
        <h2>3. Utilisation autorisée</h2>
        <p>La plateforme est destinée à la création et au partage de portfolios et CV professionnels. Il est interdit de :</p>
        <ul>
            <li>Publier du contenu illégal, diffamatoire, obscène ou portant atteinte à des droits tiers.</li>
            <li>Utiliser la plateforme à des fins de spam ou d'activités frauduleuses.</li>
            <li>Tenter de compromettre la sécurité ou le bon fonctionnement de la plateforme.</li>
            <li>Usurper l'identité d'une autre personne.</li>
        </ul>
    </div>

    <div class="legal-card">
        <h2>4. Abonnements et paiements</h2>
        <p>Certaines fonctionnalités sont soumises à abonnement payant. Les conditions tarifaires sont disponibles sur la <a href="<?= BASE_PATH ?>/#tarifs" style="color:var(--accent);">page Tarifs</a>.</p>
        <ul>
            <li>Les abonnements sont payables à l'avance selon la périodicité choisie.</li>
            <li>Les paiements sont traités par des prestataires sécurisés.</li>
            <li>Aucun remboursement n'est accordé pour les périodes déjà entamées, sauf disposition légale contraire.</li>
        </ul>
    </div>

    <div class="legal-card">
        <h2>5. Contenu utilisateur</h2>
        <p>L'utilisateur reste propriétaire de tout contenu qu'il publie sur la plateforme. Il accorde à <?= APP_NAME ?> une licence non exclusive d'affichage et de distribution dans le cadre du service.</p>
        <p><?= APP_NAME ?> ne contrôle pas le contenu publié et ne peut être tenu responsable des publications des utilisateurs. Tout contenu signalé comme inapproprié pourra être supprimé.</p>
    </div>

    <div class="legal-card">
        <h2>6. Offres d'emploi, stages et bourses</h2>
        <p>Les offres affichées dans la rubrique « Offres d'emploi » sont, pour l'essentiel, <strong>recherchées et collectées automatiquement sur Internet</strong>, à partir de sources accessibles publiquement : sites d'emploi, flux publics, pages et publications ouvertes à tous, sites d'organismes. D'autres sont déposées directement par des recruteurs. Chaque offre indique, lorsqu'elle est connue, sa source et un lien vers l'annonce d'origine.</p>
        <p><?= APP_NAME ?> n'est ni l'employeur ni l'auteur de ces offres et n'intervient pas dans les recrutements. Les offres sont reprises à titre d'information : <?= APP_NAME ?> ne garantit ni leur exactitude, ni leur disponibilité, ni leur sérieux, et ne saurait être tenu responsable de leur contenu, des décisions prises sur leur fondement ou des échanges entre candidats et recruteurs. Vérifiez toujours l'offre auprès de sa source. <strong>Un recrutement sérieux ne demande jamais d'argent pour postuler</strong> : signalez-nous toute offre suspecte.</p>
        <p>Le titulaire des droits sur une annonce, ou toute personne citée dans une annonce, peut en demander la correction ou le retrait via <a href="<?= BASE_PATH ?>/support" style="color:var(--accent);">notre page support</a> ; la demande est traitée dans les meilleurs délais.</p>
    </div>

    <div class="legal-card" id="alerte">
        <h2>Avis très important : recrutement et arnaques</h2>
        <?php include resource_path('views/user/partials/alerte-texte.php'); ?>
    </div>

    <div class="legal-card">
        <h2>7. Disponibilité du service</h2>
        <p><?= APP_NAME ?> s'efforce d'assurer la disponibilité du service 24h/24, 7j/7, mais ne garantit pas une disponibilité ininterrompue. Des interruptions peuvent survenir pour maintenance ou raisons techniques.</p>
    </div>

    <div class="legal-card">
        <h2>8. Suspension et résiliation</h2>
        <p>L'utilisateur peut supprimer son compte à tout moment depuis ses paramètres. <?= APP_NAME ?> se réserve le droit de suspendre ou supprimer tout compte en cas de violation des présentes CGU, sans préavis ni remboursement.</p>
        <p>En cas de suspension, l'utilisateur peut contacter le support via <a href="<?= BASE_PATH ?>/support" style="color:var(--accent);">notre page support</a>.</p>
    </div>

    <div class="legal-card">
        <h2>9. Limitation de responsabilité</h2>
        <p><?= APP_NAME ?> ne saurait être tenu responsable des dommages directs ou indirects résultant de l'utilisation ou de l'impossibilité d'utiliser la plateforme, ni de la perte de données.</p>
    </div>

    <div class="legal-card">
        <h2>10. Modification des CGU</h2>
        <p><?= APP_NAME ?> se réserve le droit de modifier les présentes CGU à tout moment. Les utilisateurs seront informés des modifications importantes. La poursuite de l'utilisation du service après notification vaut acceptation des nouvelles conditions.</p>
    </div>

    <div class="legal-card">
        <h2>11. Contact</h2>
        <p>Pour toute question relative aux présentes CGU, contactez-nous via <a href="<?= BASE_PATH ?>/support" style="color:var(--accent);">notre page support</a>.</p>
    </div>

    <p class="update-date">Dernière mise à jour : <?= date('d/m/Y') ?></p>
</div>

<?php require_once app_path('Legacy/pub__footer_public.php'); ?>

<script>
const nav = document.getElementById('navbar');
window.addEventListener('scroll', () => nav.classList.toggle('scrolled', window.scrollY > 20), { passive: true });
</script>
</body>
</html>
