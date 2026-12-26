<?php

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Politique de confidentialité – <?= APP_NAME ?></title>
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
            --nav-h: 64px; --shadow-lg: 0 16px 64px rgba(0,0,0,.12);
        }
        body { font-family: var(--font-body); background: var(--bg); color: var(--text); min-height: 100vh; }
        a { text-decoration: none; color: inherit; }
        .nav {
            position: fixed; top: 12px; left: 50%; transform: translateX(-50%);
            width: calc(100% - 32px); max-width: 1080px;
            background: rgba(242,241,239,.88); backdrop-filter: blur(20px);
            border: 1px solid var(--border); border-radius: var(--radius-lg);
            height: var(--nav-h); z-index: 1000; transition: var(--transition);
        }
        .nav.scrolled { background: rgba(242,241,239,.96); box-shadow: 0 8px 32px rgba(0,0,0,.08); }
        .nav-inner { display: flex; align-items: center; justify-content: space-between; height: 100%; padding: 0 20px; }
        .nav-logo { display: flex; align-items: center; gap: 10px; font-weight: 600; font-size: 1.05rem; }
        .nav-logo-icon { width: 34px; height: 34px; background: var(--accent); border-radius: 10px; display: flex; align-items: center; justify-content: center; }
        .nav-logo-icon svg { width: 18px; height: 18px; stroke: #fff; fill: none; stroke-width: 2.5; }
        .nav-actions { display: flex; align-items: center; gap: 8px; }
        .btn { display: inline-flex; align-items: center; gap: 8px; padding: 9px 18px; border-radius: 50px; font-family: var(--font-body); font-weight: 500; font-size: .85rem; transition: var(--transition); white-space: nowrap; cursor: pointer; border: none; }
        .btn-primary { background: var(--accent); color: #fff; }
        .btn-primary:hover { background: var(--accent-2); transform: translateY(-1px); box-shadow: 0 8px 24px var(--accent-glow); }
        .btn-outline { background: transparent; color: var(--text); border: 1.5px solid var(--border); }
        .btn-outline:hover { background: var(--bg-card); border-color: var(--accent); color: var(--accent); }
        /* Content */
        .page-wrapper { max-width: 760px; margin: 0 auto; padding: calc(var(--nav-h) + 52px) 24px 0; }
        .page-hero { text-align: center; margin-bottom: 48px; }
        .page-badge { display: inline-flex; align-items: center; gap: 6px; background: rgba(109,40,217,.08); border: 1px solid rgba(109,40,217,.18); border-radius: 50px; padding: 5px 14px; font-size: .75rem; font-weight: 600; color: var(--accent); margin-bottom: 18px; }
        .page-hero h1 { font-family: var(--font-display); font-size: 2.6rem; line-height: 1.15; margin-bottom: 14px; }
        .page-hero p { font-size: .95rem; color: var(--text-muted); line-height: 1.65; }
        .legal-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); padding: 36px 40px; margin-bottom: 20px; }
        .legal-card h2 { font-family: var(--font-display); font-size: 1.25rem; margin-bottom: 14px; color: var(--text); }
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
        <div class="page-badge">🔒 Confidentialité</div>
        <h1>Politique de confidentialité</h1>
        <p>Nous respectons votre vie privée et nous engageons à protéger vos données personnelles.<br>Voici comment nous les collectons, utilisons et protégeons.</p>
    </div>

    <div class="legal-card">
        <h2>1. Responsable du traitement</h2>
        <p><?= APP_NAME ?> est le responsable du traitement de vos données personnelles collectées via la plateforme. Pour toute question, contactez-nous via la page <a href="<?= BASE_PATH ?>/support" style="color:var(--accent);">Support</a>.</p>
    </div>

    <div class="legal-card">
        <h2>2. Données collectées</h2>
        <p>Nous collectons uniquement les données nécessaires au bon fonctionnement du service :</p>
        <ul>
            <li><strong>Données d'identification</strong> : nom complet, adresse email, nom d'utilisateur.</li>
            <li><strong>Données de profil</strong> : photo de profil, informations de portfolio et de CV.</li>
            <li><strong>Données de connexion</strong> : adresse IP, navigateur, système d'exploitation, date et heure de connexion.</li>
            <li><strong>Données de paiement</strong> : nous ne stockons jamais vos données bancaires. Les paiements sont traités par des prestataires sécurisés.</li>
        </ul>
    </div>

    <div class="legal-card">
        <h2>3. Utilisation des données</h2>
        <p>Vos données sont utilisées pour :</p>
        <ul>
            <li>Créer et gérer votre compte utilisateur.</li>
            <li>Vous permettre de créer, publier et partager vos portfolios et CV.</li>
            <li>Traiter vos paiements et abonnements.</li>
            <li>Vous envoyer des notifications importantes liées à votre compte.</li>
            <li>Améliorer nos services et détecter les fraudes.</li>
        </ul>
    </div>

    <div class="legal-card">
        <h2>4. Conservation des données</h2>
        <p>Vos données sont conservées pendant toute la durée de votre utilisation du service. En cas de suppression de votre compte, vos données sont effacées de nos serveurs dans un délai de <strong>30 jours</strong>, sauf obligation légale de conservation.</p>
    </div>

    <div class="legal-card">
        <h2>5. Partage des données</h2>
        <p>Nous ne vendons jamais vos données à des tiers. Elles peuvent être partagées uniquement avec :</p>
        <ul>
            <li>Nos prestataires techniques (hébergement, envoi d'emails) dans le cadre strict de la fourniture du service.</li>
            <li>Les autorités compétentes si la loi l'exige.</li>
        </ul>
        <p><strong>Offres d'emploi</strong> : les offres proposées sur la plateforme sont recherchées sur Internet à partir de sources publiques (sites d'emploi, pages et publications ouvertes à tous) ou déposées par des recruteurs. Les coordonnées éventuellement affichées dans une offre sont celles que le recruteur a lui-même rendues publiques. Toute personne concernée peut en demander le retrait via la page support. Vos recherches et les offres que vous consultez servent seulement à vous proposer des offres adaptées ; vous pouvez vider cet historique à tout moment depuis la page des offres.</p>
    </div>

    <div class="legal-card">
        <h2>6. Vos droits</h2>
        <p>Conformément à la réglementation applicable, vous disposez des droits suivants :</p>
        <ul>
            <li><strong>Droit d'accès</strong> : consulter les données que nous détenons sur vous.</li>
            <li><strong>Droit de rectification</strong> : corriger vos données si elles sont inexactes.</li>
            <li><strong>Droit à l'effacement</strong> : demander la suppression de votre compte et de vos données.</li>
            <li><strong>Droit à la portabilité</strong> : recevoir vos données dans un format lisible.</li>
        </ul>
        <p>Pour exercer ces droits, contactez-nous via <a href="<?= BASE_PATH ?>/support" style="color:var(--accent);">notre page support</a>.</p>
    </div>

    <div class="legal-card">
        <h2>7. Cookies</h2>
        <p>Nous utilisons des cookies essentiels au fonctionnement du service (session utilisateur, sécurité). Aucun cookie publicitaire ou de tracking tiers n'est utilisé.</p>
    </div>

    <div class="legal-card">
        <h2>8. Sécurité</h2>
        <p>Vos données sont protégées par des mesures de sécurité techniques et organisationnelles : connexion HTTPS, mots de passe chiffrés (bcrypt), accès restreints aux données. En cas de violation, vous serez notifié dans les délais légaux.</p>
    </div>

    <div class="legal-card">
        <h2>9. Modifications</h2>
        <p>Cette politique peut être mise à jour. Vous serez informé de tout changement important par email ou notification sur la plateforme.</p>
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
