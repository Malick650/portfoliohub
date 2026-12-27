<?php
// ============================================================
// pages/accueil.php — Page d'accueil PortfolioHub
// ============================================================


// ── Vérification utilisateur connecté ──────────────────────
$isLoggedIn = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
$isAdmin    = $isLoggedIn && (int)($_SESSION['user_role'] ?? 1) === 0;
$userName   = '';

if ($isLoggedIn) {
    if ($isAdmin) {
        ph_header('Location: ' . BASE_PATH . '/admin/dashboard');
        ph_exit();
    }
    try {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT is_blocked, fullname FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        $dbUser = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($dbUser && (int)$dbUser['is_blocked'] === 1) {
            ph_header('Location: ' . BASE_PATH . '/bloque');
            ph_exit();
        }
        $userName = htmlspecialchars($dbUser['fullname'] ?? $_SESSION['user_name'] ?? 'Utilisateur');
    } catch (Exception $e) {
        $userName = htmlspecialchars($_SESSION['user_name'] ?? 'Utilisateur');
    }
}

// ── Statistiques ────────────────────────────────────────────
$stats = [
    'portfolios'  => '12 000+',
    'users'       => '8 500+',
    'industries'  => '40+',
];

// ── Démonstrations en tête de page (D-057, D-058) : les vrais écrans, animés dans des iframes (resources/views/accueil/demos.php) ──
$demoOffres = \App\Services\Accueil\Demonstrations::offres();
// sans compte, ces pages ouvrent un compte visiteur (D-040) : les boutons mènent directement à l'outil
$demoLienOffres = BASE_PATH . '/utilisateur/offres-emploi';
$demoLienCv = BASE_PATH . '/utilisateur/cv';
$demoLienPf = BASE_PATH . '/utilisateur/portfolios?nouveau=1';
$demoLienLettre = BASE_PATH . '/utilisateur/lettres';

// ── Témoignages ─────────────────────────────────────────────
// Trois avis (26/12/2026), présentés comme sur les sites marchands : personne, étoiles, titre, texte.
// « note » = note réelle donnée par la personne, de 1 à 5 ; null = inconnue, les étoiles ne s'affichent pas. Ne jamais inventer une note.
$testimonials = [
    ['note' => 5, 'titre' => 'Propre, moderne et sans coder', 'text' => 'Enfin un outil qui ne nécessite aucune compétence en code. Mon portfolio est propre, moderne et les recruteurs adorent.',    'name' => 'Lucas Moreau',    'role' => 'Développeur Full-Stack',        'avatar' => 'LM', 'color' => '#2563EB'],
    ['note' => 5, 'titre' => 'Déjà 3 entretiens en une semaine', 'text' => (defined('APP_NAME') ? APP_NAME : 'PortfolioHub') . ' a transformé ma recherche d\'emploi. En une semaine j\'avais déjà 3 entretiens grâce à mon nouveau portfolio.', 'name' => 'Amara Diallo',    'role' => 'Designer UI/UX · Freelance',    'avatar' => 'AD', 'color' => '#173dff'],
    ['note' => 5, 'titre' => 'Mes 3 premiers clients dès le premier mois', 'text' => 'Mon portfolio ' . (defined('APP_NAME') ? APP_NAME : 'PortfolioHub') . ' m\'a permis de décrocher mes 3 premiers clients freelance dès le premier mois. Merci !',          'name' => 'Chloé Dubois',   'role' => 'Rédactrice Web & Content',      'avatar' => 'CD', 'color' => '#D97706'],
];

// ── Abonnements depuis la BDD ───────────────────────────────
$pricing = [];
try {
    $pdo  = getDB();
    $stmt = $pdo->query("SELECT *, prix_creation_cv, nb_tentatives_modification FROM abonnements ORDER BY prix ASC");
    $pricing = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $pricing = [];
}

// ── Formations proposées depuis les portfolios publiés ───────
$formationsProposees = [];
try {
    $pdo2 = getDB();
    $adminOffFp = adminDisabledSql($pdo2, 'portfolios', 'p');
    $stmtFP = $pdo2->query("
        SELECT p.prenom, p.nom, p.slug, p.photo_path, p.formations_proposees
        FROM portfolios p
        WHERE p.est_publie = 1 {$adminOffFp}
          AND p.formations_proposees IS NOT NULL
          AND p.formations_proposees != '[]'
          AND p.formations_proposees != 'null'
        ORDER BY p.updated_at DESC
        LIMIT 50
    ");
    $rows = $stmtFP->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $fps = json_decode($row['formations_proposees'], true);
        if (!is_array($fps)) continue;
        foreach ($fps as $fp) {
            if (pfIsSeparator($fp) || empty($fp['titre'])) continue; // ignore les titres de groupe
            $formationsProposees[] = [
                'titre'       => $fp['titre']       ?? '',
                'description' => $fp['description'] ?? '',
                'prix'        => $fp['prix']         ?? '',
                'lien'        => $fp['lien']         ?? '',
                'image_path'  => $fp['image_path']  ?? '',
                'auteur_prenom' => $row['prenom']    ?? '',
                'auteur_nom'    => $row['nom']       ?? '',
                'auteur_slug'   => $row['slug']      ?? '',
                'auteur_photo'  => $row['photo_path'] ?? '',
            ];
        }
    }
} catch (Exception $e) {
    $formationsProposees = [];
}

$popularIndex = -1;
if (!empty($pricing)) {
    $count = count($pricing);
    if ($count === 1)    $popularIndex = 0;
    elseif ($count >= 2) $popularIndex = (int)floor($count / 2);
}

$registerUrl = BASE_PATH . '/register';
$loginUrl    = BASE_PATH . '/login';
$dashUrl     = BASE_PATH . '/utilisateur/dashboard';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Créez vos CV, lettres de motivation et portfolios et trouvez des offres d'emploi avec <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?>. Modèles élégants, analytics, partage facile. Gratuit pour commencer.">
    <title><?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?> – <?= htmlspecialchars($dynamicAppTagline ?? APP_TAGLINE) ?></title>

    <link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
    <link rel="stylesheet" href="<?= BASE_PATH ?>/css/accueil-demos.css?v=<?= (int) @filemtime(public_path('css/accueil-demos.css')) ?>">

    <style>
        @import url('/css/polices.css?v=1');
        @keyframes floatUp { 0%{opacity:0;transform:translateY(40px)} 100%{opacity:1;transform:none} }
        @keyframes pulseGlow { 0%,100%{box-shadow:0 0 0 0 rgba(23, 61, 255,0)} 50%{box-shadow:0 0 30px 8px rgba(23, 61, 255,.15)} }
        /* ===== RESET & BASE ===== */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg: #F2F1EF;
            --bg-card: #FFFFFF;
            --dark: #0D0C0A;
            --dark-2: #161410;
            --text: #1A1916;
            --text-muted: #6B6860;
            --text-light: #6B6860;
            --accent: #1230d6;
            --accent-2: #173dff;
            --accent-glow: rgba(23, 61, 255, .25);
            --border: rgba(0, 0, 0, .08);
            --radius: 16px;
            --radius-sm: 10px;
            --radius-lg: 28px;
            --shadow: 0 4px 24px rgba(0, 0, 0, .06);
            --shadow-lg: 0 16px 64px rgba(0, 0, 0, .12);
            --font-display: 'Instrument Serif', Georgia, serif;
            --font-body: 'DM Sans', sans-serif;
            --nav-h: 64px;
            --announce-h: 44px;
            --transition: all .3s cubic-bezier(.4, 0, .2, 1);
        }

        html { scroll-behavior: smooth; }

        body {
            font-family: var(--font-body);
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
        }

        a { text-decoration: none; color: inherit; }
        img { max-width: 100%; display: block; }
        button { cursor: pointer; border: none; background: none; font-family: inherit; }

        /* Le clipping horizontal (contre le débordement des éléments décoratifs :
           marquee, formes flottantes, halos radiaux...) vit ICI, sur un wrapper
           dédié au contenu principal — PAS sur html/body. Le mettre sur html/body
           cassait le "position: sticky" de la bannière d'annonce tout en haut. */
        .page-overflow-clip { overflow-x: hidden; width: 100%; }

        /* ===== LAYOUT ===== */
        .container {
            width: 100%;
            max-width: 1160px;
            margin: 0 auto;
            padding: 0 20px;
        }

        section { padding: 80px 0; }

        /* ===== TYPOGRAPHY ===== */
        .section-label {
            font-size: .8125rem;
            font-weight: 600;
            letter-spacing:0;
            text-transform:none;
            color: var(--accent);
            margin-bottom: 12px;
        }
        .section-title {
            font-family: var(--font-display);
            font-size: clamp(1.8rem, 4vw, 3.2rem);
            line-height: 1.15;
            color: var(--text);
            margin-bottom: 16px;
        }
        .section-sub {
            font-size: 1rem;
            color: var(--text-muted);
            max-width: 540px;
            margin: 0 auto;
            line-height: 1.7;
        }
        .text-center { text-align: center; }

        /* ===== BUTTONS ===== */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 24px;
            border-radius:8px;
            font-weight: 500;
            font-size: .95rem;
            transition: var(--transition);
            white-space: nowrap;
        }
        .btn-primary { background: var(--accent); color: #fff; }
        .btn-primary:hover { background: var(--accent-2); transform:none; box-shadow: 0 8px 24px var(--accent-glow); }
        .btn-outline { background: transparent; color: var(--text); border: 1.5px solid var(--border); }
        .btn-outline:hover { background: var(--bg-card); border-color: var(--accent); color: var(--accent); }
        .btn-arrow::after { content: '→'; transition: transform .2s; margin-left: 2px; }
        .btn-arrow:hover::after { transform: translateX(4px); }

        /* ===== BADGE ===== */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 14px;
            border-radius:8px;
            font-size: .8125rem;
            font-weight: 500;
            background: var(--bg-card);
            border: 1px solid var(--border);
            color: var(--text-muted);
        }
        .badge .dot {
            width: 6px; height: 6px;
            border-radius: 50%;
            background: #22C55E;
            animation: pulse 2s infinite;
            flex-shrink: 0;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50%       { opacity: .6; transform: scale(1.4); }
        }

        /* ===== SCROLL ANIMATIONS ===== */
        .fade-up {
            opacity: 0;
            transform: translateY(30px);
            transition: opacity .6s ease, transform .6s ease;
        }
        .fade-up.visible { opacity: 1; transform: translateY(0); }

        /* ============================================================
           NAVBAR  — identique au document 2
        ============================================================ */
        /* ===== BANDEAU D'ANNONCE (tout en haut, au-dessus de la nav) ===== */


        /* Logo */

        /* Liens de navigation desktop */
        /* « Je suis un recruteur » : un vrai bouton (D-104) */

        /* Sections ciblées par les ancres du menu : ne pas les cacher sous la nav flottante + le bandeau */
        section[id] { scroll-margin-top: calc(var(--nav-h) + var(--announce-h) + 32px); }

        /* Boutons d'action desktop */

        /* Hamburger */

        /* ===== MENU MOBILE — fond blanc, textes sombres (= doc 2) ===== */


        /* Boutons CTA dans le menu mobile */
        /* btn-outline dans le menu mobile : texte sombre (identique doc 2) */
        /* btn-primary dans le menu mobile : contraste garanti (blanc sur violet plein) */

        /* ============================================================
           TESTIMONIALS
        ============================================================ */
        .testimonials-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 48px; }
        .testi-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 24px; display: flex; flex-direction: column; justify-content: space-between; transition: var(--transition); }
        .testi-card:hover { box-shadow: var(--shadow); transform:none; }
        .testi-quote { font-size: .9rem; line-height: 1.7; color: var(--text); margin-bottom: 20px; }
        .testi-author { display: flex; align-items: center; gap: 12px; }
        .testi-avatar { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: .8125rem; font-weight: 600; color: #fff; flex-shrink: 0; }
        .testi-name { font-size: .85rem; font-weight: 600; }
        .testi-role { font-size: .8125rem; color: var(--text-muted); }

        /* ============================================================
           PRICING
        ============================================================ */
        .pricing-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 20px; margin-top: 56px; align-items: start; }
        /* Disposition desktop : toujours 3 plans par ligne, quel que soit le
           nombre total de formules (au lieu du wrap automatique qui pouvait
           donner des lignes déséquilibrées, ex. 4 puis 1). */
        @media (min-width: 769px) {
            .pricing-grid { grid-template-columns: repeat(3, 1fr); }
        }
        .price-card { background: var(--bg-card); border: 1.5px solid var(--border); border-radius: var(--radius-lg); padding: 28px; position: relative; transition: var(--transition); }
        .price-card:hover { transform:none; box-shadow:0 1px 2px rgba(16,24,40,.08); }
        @keyframes cardFloat { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-4px)} }
        @keyframes cardIn { from{opacity:0;transform:translateY(32px) scale(.96)} to{opacity:1;transform:none} }
        .formation-card-wow { overflow:hidden; padding:0; }
        .formation-card-wow > *:not(img):not(div:first-child) { padding:0 28px; }
        .formation-card-wow > div:not(:first-child) { padding-left:28px; padding-right:28px; }
        .formation-card-wow .price-name { padding:0 28px; }
        .formation-card-wow .price-value { padding:0 28px; }
        .formation-card-wow .price-divider { margin:16px 28px; }
        .formation-card-wow .price-features { padding:0 28px; }
        .formation-card-wow .btn { margin:0 28px 28px; display:block; text-align:center; }
        .formation-card-wow .price-name { font-family: var(--ph-font) !important; font-size: 1.12rem !important; font-style: italic; line-height: 1.4; margin-top:4px; }
        .fade-up.formation-card-wow { animation: cardIn .6s cubic-bezier(.22,1,.36,1) both; }
        .price-card.popular { border-color: var(--accent); background: rgba(23, 61, 255, .04); box-shadow: 0 0 0 4px rgba(23, 61, 255, .08); }
        .popular-badge { position: absolute; top: -12px; left: 50%; transform: translateX(-50%); background: var(--accent); color: #fff; font-size: .8125rem; font-weight: 600; padding: 4px 14px; border-radius:8px; white-space: nowrap; letter-spacing: .04em; }
        .price-name { font-size: .85rem; font-weight: 600; color: var(--text-muted); margin-bottom: 14px; text-transform:none; letter-spacing:0; }
        .price-value { display: flex; align-items: baseline; gap: 4px; margin-bottom: 4px; }
        .price-currency { font-size: 1.1rem; font-weight: 500; }
        .price-amount { font-family: var(--font-display); font-size: 2.8rem; line-height: 1; }
        .price-period { font-size: .8125rem; color: var(--text-muted); margin-bottom: 16px; }

        /* Badge prix de création du portfolio */
        .price-creation-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(23, 61, 255, .07);
            border: 1px solid rgba(23, 61, 255, .16);
            border-radius: 8px;
            padding: 7px 11px;
            margin-bottom: 16px;
            font-size: .8125rem;
            color: var(--accent);
            font-weight: 500;
            width: 100%;
        }
        .price-creation-badge svg { width: 13px; height: 13px; flex-shrink: 0; }
        .price-creation-badge strong { font-weight: 600; }

        .price-divider { height: 1px; background: var(--border); margin-bottom: 20px; }
        .price-features { list-style: none; display: flex; flex-direction: column; gap: 10px; margin-bottom: 24px; }
        .price-features li { display: flex; align-items: flex-start; gap: 10px; font-size: .88rem; line-height: 1.5; }
        .price-features li::before { content: ''; width: 20px; height: 20px; min-width: 20px; background: url("data:image/svg+xml,%3Csvg viewBox='0 0 24 24' fill='none' stroke='%236D28D9' stroke-width='2.5' xmlns='http://www.w3.org/2000/svg'%3E%3Cpolyline points='20 6 9 17 4 12'/%3E%3C/svg%3E") center/12px no-repeat, rgba(23, 61, 255, .1); color: var(--accent); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: .8125rem; font-weight: 600; flex-shrink: 0; line-height: 20px; text-align: center; margin-top: 2px; }
        .price-features li strong { font-weight: 600; color: var(--text); }
        .price-card .btn { width: 100%; }
        .pricing-empty { text-align: center; color: var(--text-muted); padding: 60px 0; font-size: .95rem; }

        /* ============================================================
           CTA
        ============================================================ */
        .cta-section { padding: 0 16px 72px; }
        .cta-inner { background: var(--dark); border-radius: 28px; padding: 72px 32px; text-align: center; position: relative; overflow: hidden; }
        .cta-inner::before { content: ''; position: absolute; top: -120px; left: 50%; transform: translateX(-50%); width: 700px; height: 700px; background: radial-gradient(circle, rgba(23, 61, 255, .35) 0%, transparent 65%); pointer-events: none; }
        .cta-title { font-family: var(--font-display); font-size: clamp(1.8rem, 4vw, 3.5rem); color: #fff; margin-bottom: 16px; position: relative; z-index: 1; }
        .cta-title em { font-style: italic; color: rgba(180, 147, 255, 1); }
        .cta-sub { color: rgba(255, 255, 255, .5); font-size: .95rem; max-width: 480px; margin: 0 auto 32px; position: relative; z-index: 1; }
        .cta-actions { display: flex; align-items: center; justify-content: center; gap: 12px; flex-wrap: wrap; position: relative; z-index: 1; }
        .cta-note { margin-top: 16px; font-size: .8125rem; color: rgba(255, 255, 255, .3); position: relative; z-index: 1; }

        /* ============================================================
           RESPONSIVE — TABLET (≤ 1024px)
        ============================================================ */
        @media (max-width: 1024px) {
            .testimonials-grid  { grid-template-columns: repeat(2, 1fr); }
        }

        /* ============================================================
           RESPONSIVE — MOBILE ≤ 768px  (identique doc 2)
        ============================================================ */
        @media (max-width: 768px) {
            section { padding: 60px 0; }
            .testimonials-grid  { grid-template-columns: 1fr; }
            .pricing-grid       { grid-template-columns: 1fr; max-width: 420px; margin-left: auto; margin-right: auto; }
            .cta-inner          { padding: 56px 24px; }
            .cta-actions        { flex-direction: column; align-items: stretch; }
            .cta-actions .btn   { width: 100%; }

        }

        /* ============================================================
           RESPONSIVE — MOBILE PORTRAIT ≤ 480px  (identique doc 2)
        ============================================================ */
        @media (max-width: 480px) {
            :root { --nav-h: 58px; --announce-h: 52px; }
            .container  { padding: 0 14px; }

            /* Nav */
            /* Le bouton primaire reste visible et garde son style natif */

            /* Bandeau d'annonce : texte plus compact, tient sur 2 lignes si besoin */

            /* Hero */
            /* Sections */
            .section-title  { font-size: 1.6rem; }
            .price-card     { padding: 22px; }

            /* CTA */
            .cta-section    { padding: 0 8px 56px; }
            .cta-inner      { border-radius: 20px; padding: 48px 20px; }
            .cta-title      { font-size: 1.6rem; }

        }

        /* ============================================================
           RESPONSIVE — TRÈS PETIT ≤ 360px  (identique doc 2)
        ============================================================ */
        @media (max-width: 360px) {
            .btn        { padding: 11px 18px; font-size: .88rem; }
        }

    </style>
<style>@media(max-width:600px){html body .container,html body .nav-inner,html body .page-wrapper,html body .cta-section{padding-left:6px!important;padding-right:6px!important}html body .nav-inner{gap:6px}html body .nav-actions{gap:4px!important;min-width:0}html body .nav-actions .btn{padding:8px 9px!important;font-size:.8125rem!important;white-space:nowrap}html body .cta-inner{padding-left:14px!important;padding-right:14px!important}}</style>
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/ph-buttons.css?v=<?= (int) @filemtime(public_path('css/ph-buttons.css')) ?>">
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/user-abonnement.css?v=<?= (int) @filemtime(public_path('css/user-abonnement.css')) ?>">
<style>
/* Police du site sur tout l'accueil */
:root{--font-display:'Inter',system-ui,sans-serif;--font-body:'Inter',system-ui,sans-serif}
html body, html body *:not(svg):not(path){font-family:'Inter',system-ui,-apple-system,'Segoe UI',sans-serif!important;font-style:normal!important}
html body :is(h1,h2,h3){font-weight:600;letter-spacing:-.02em}
#tarifs{--bg:#f4f3ff;--surface:#fff;--border-card:#e5e7eb;--text:#1a1a2c;--text-2:#4a5568;--text-3:#64748b;--accent:#173dff}
#tarifs .ab-plans{margin-top:40px;text-align:left}
</style>
<link rel="stylesheet" href="/css/polices.css?v=1">
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/ph-vrai.css?v=<?= (int) @filemtime(public_path('css/ph-vrai.css')) ?>">
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/accueil-maquette.css?v=<?= (int) @filemtime(public_path('css/accueil-maquette.css')) ?>">
</head>
<body>

<?php require app_path('Legacy/pub__entete.php'); ?>

<!-- Tout le contenu principal (hors bannière/nav/menu mobile) est clippé
     horizontalement ici, pour ne pas casser le sticky de la bannière -->
<div class="page-overflow-clip">

<!-- ============================================================
     DÉMONSTRATIONS (D-057, D-058) : offres d'emploi, CV, portfolio, lettre de motivation
     Vue : resources/views/accueil/demos.php ; écrans : /accueil/demo/{écran} (public/js/accueil-ecran.js) ; style : public/css/accueil-demos.css
============================================================ -->
<?php include resource_path('views/accueil/demos.php'); ?>

<section id="tarifs">
    <div class="container">
        <div class="text-center">
            <h2 class="section-title">Commencez gratuitement, <span>évoluez quand vous voulez.</span></h2>
            <p class="section-sub">Vous pouvez commencer sans payer, puis changer de plan quand vos besoins évoluent.</p>
        </div>
<?php
    $allPlans = $pricing; $currentSub = null;
    $__base = rtrim((string) BASE_PATH, '/');
    $__e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $__fmt = static fn ($n): string => number_format((float) $n, 0, ',', "\u{202F}");
    $__lien = static fn (array $p): string => $isLoggedIn ? $__base . '/utilisateur/paiement/' . (int) $p['id'] : $registerUrl . '?plan=' . (int) $p['id'];
    include resource_path('views/user/partials/plans-grille.php');
?>
    </div>
</section>

<?php include resource_path('views/accueil/modeles.php'); ?>



<!-- ============================================================
     TESTIMONIALS
============================================================ -->
<section id="temoignages">
    <div class="container">
        <div class="text-center fade-up">
            <p class="section-label">Témoignages</p>
            <h2 class="section-title">Avis d’utilisateurs</h2>
            <p class="section-sub">Ils ont créé leur CV et leur portfolio ici. Voici ce que cela leur a apporté.</p>
        </div>
        <div class="testimonials-grid">
            <?php foreach ($testimonials as $i => $t): ?>
            <div class="testi-card fade-up" style="transition-delay:<?= $i * 0.08 ?>s">
                <div class="testi-author">
                    <div class="testi-avatar" style="background:<?= $t['color'] ?>"><?= $t['avatar'] ?></div>
                    <div>
                        <div class="testi-name"><?= $t['name'] ?></div>
                        <div class="testi-role"><?= $t['role'] ?></div>
                    </div>
                </div>
<?php $n = (int) ($t['note'] ?? 0); if ($n >= 1 && $n <= 5): ?>
                <div class="testi-note" role="img" aria-label="Note : <?= $n ?> sur 5"><?php for ($k = 1; $k <= 5; $k++): ?><svg viewBox="0 0 24 24" class="<?= $k <= $n ? 'plein' : '' ?>" aria-hidden="true"><path d="M12 2.2l3 6.3 6.8.9-5 4.8 1.3 6.8L12 17.7 5.9 21l1.3-6.8-5-4.8 6.8-.9z"/></svg><?php endfor; ?></div>
<?php endif; ?>
                <h3 class="testi-titre"><?= $t['titre'] ?></h3>
                <p class="testi-quote">“<?= $t['text'] ?>”</p>
            </div>
            <?php endforeach; ?>
        </div>
        <p class="mq-appel" style="margin-top:36px"><a href="<?= $isLoggedIn ? $dashUrl : $registerUrl ?>" class="btn btn-primary"><?= $isLoggedIn ? 'Ouvrir mon tableau de bord' : 'Créer mon compte gratuit' ?></a></p>
    </div>
</section>

<!-- ============================================================
     CTA
============================================================ -->
<section class="cta-section">
    <div class="cta-inner">
        <h2 class="cta-title">Présentez votre travail <span>avec un seul lien.</span></h2>
        <a href="<?= $isLoggedIn ? $dashUrl : $registerUrl ?>" class="btn btn-primary"><?= $isLoggedIn ? 'Ouvrir mon tableau de bord' : 'Créer mon compte gratuit' ?> →</a>
    </div>
</section>

<?php include resource_path('views/accueil/suivez.php'); ?>

<!-- ============================================================
     FOOTER
============================================================ -->
<?php $phPiedAccueil = true; require_once app_path('Legacy/pub__footer_public.php'); ?>


<script>

// Scroll animations
const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) { entry.target.classList.add('visible'); observer.unobserve(entry.target); }
    });
}, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });
document.querySelectorAll('.fade-up').forEach(el => observer.observe(el));

// Smooth scroll pour les ancres
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', (e) => {
        const target = document.querySelector(anchor.getAttribute('href'));
        if (target) {
            e.preventDefault();
            const navH = parseInt(getComputedStyle(document.documentElement).getPropertyValue('--nav-h')) + 20;
            window.scrollTo({ top: target.getBoundingClientRect().top + window.scrollY - navH, behavior: 'smooth' });
        }
    });
});

</script>
</div>
<script src="<?= BASE_PATH ?>/js/accueil-demos.js?v=<?= (int) @filemtime(public_path('js/accueil-demos.js')) ?>" defer></script>
<script src="<?= BASE_PATH ?>/js/ph-vrai.js?v=<?= (int) @filemtime(public_path('js/ph-vrai.js')) ?>" defer></script>
<script src="<?= BASE_PATH ?>/js/accueil-anim.js?v=<?= (int) @filemtime(public_path('js/accueil-anim.js')) ?>" defer></script>
</body>
</html>
