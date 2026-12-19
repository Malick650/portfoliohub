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

// ── Images du carrousel héro (accueil1.jpeg, accueil2.jpg, ... dans /uploads) ──
$heroCarouselImages = findCarouselImages('accueil');
// Rétro-compatibilité : si aucune image "accueilN.*" n'existe mais que l'ancienne
// image unique "accueil.jpeg" est présente, on l'utilise comme unique slide.
if (empty($heroCarouselImages) && file_exists(public_path('uploads/accueil.jpeg'))) {
    $heroCarouselImages[] = 'uploads/accueil.jpeg';
}

// ── Modèles de CV réels (remplace l'ancien carrousel de captures d'écran) ──
// Affichés dans la section "Quel CV allez-vous créer ?" ; un clic ouvre une
// pop-up qui charge un aperçu en direct du modèle avec des données fictives.
$homeCvTemplates = [];
try {
    $pdoHomeCv = getDB();
    $stmtHomeCv = $pdoHomeCv->query("SELECT id, nom, slug FROM cv_templates WHERE is_active = 1 ORDER BY id ASC");
    $homeCvTemplates = $stmtHomeCv->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $homeCvTemplates = [];
}

// ── Modèles de portfolio réels ──────────────────────────────
// Même principe que pour les CV : cartes réelles + pop-up d'aperçu en direct
// (données fictives) via la route publique existante /template/{slug}/demo.
$homePfTemplates = [];
try {
    $pdoHomePf = getDB();
    $pfColCheckHome = $pdoHomePf->query("SHOW COLUMNS FROM templates LIKE 'is_active'")->fetchAll();
    $pfActiveWhereHome = !empty($pfColCheckHome) ? "WHERE is_active = 1" : "";
    $stmtHomePf = $pdoHomePf->query("SELECT id, nom, file_path FROM templates $pfActiveWhereHome ORDER BY nom ASC");
    $homePfTemplates = $stmtHomePf->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $homePfTemplates = [];
}

// Palette de couleurs pour les vignettes des modèles de CV (mêmes règles que
// pages/utilisateur/cv.php afin d'avoir un rendu identique).
function homeCvPalette(string $slug): array {
    $palettes = [
        'moderne'   => ['heroBg' => '#173dff', 'primary' => '#173dff'],
        'classique' => ['heroBg' => '#1a1f36', 'primary' => '#2563eb'],
        'creative'  => ['heroBg' => '#173dff', 'primary' => '#dc2626'],
        'minimal'   => ['heroBg' => '#0f2027', 'primary' => '#203a43'],
        'elegant'   => ['heroBg' => '#b79891', 'primary' => '#94716b'],
        'teal'      => ['heroBg' => '#0d9488', 'primary' => '#0d9488'],
        'navy'      => ['heroBg' => '#1e3a5f', 'primary' => '#1e3a5f'],
        'gray'      => ['heroBg' => '#374151', 'primary' => '#374151'],
        'orange'    => ['heroBg' => '#2c3e5a', 'primary' => '#2c3e5a'],
        'rouge'     => ['heroBg' => '#2d3e54', 'primary' => '#2d3e54'],
        'green'     => ['heroBg' => '#1a2744', 'primary' => '#1a2744'],
        'twocol'    => ['heroBg' => '#0f766e', 'primary' => '#0f766e'],
        'gris'      => ['heroBg' => '#374151', 'primary' => '#374151'],
        'vert'      => ['heroBg' => '#15803d', 'primary' => '#15803d'],
    ];
    foreach ($palettes as $key => $p) {
        if (stripos($slug, $key) !== false) return $p;
    }
    return ['heroBg' => '#173dff', 'primary' => '#173dff'];
}

// Palette de couleurs pour les vignettes des modèles de portfolio (mêmes
// règles codées en dur que pages/utilisateur/portfolios.php).
function homePfPalette(string $filePath): array {
    $slug = basename($filePath, '.php');
    $palettes = [
        'orange' => ['primary' => '#f97316', 'heroBg' => '#f97316'],
        'rouge'  => ['primary' => '#ef4444', 'heroBg' => '#ef4444'],
        'marron' => ['primary' => '#92400e', 'heroBg' => '#92400e'],
        'sombre' => ['primary' => '#a78bfa', 'heroBg' => '#1a1a2e'],
        'ras'    => ['primary' => '#0ea5e9', 'heroBg' => '#0ea5e9'],
        'side'   => ['primary' => '#6b3fa0', 'heroBg' => '#6b3fa0'],
        'solo'   => ['primary' => '#c9a84c', 'heroBg' => '#0a0908'],
        'clair'  => ['primary' => '#c9a84c', 'heroBg' => '#0a0908'],
        'doree'  => ['primary' => '#b8902a', 'heroBg' => '#1a1209'],
        'lima'   => ['primary' => '#16a34a', 'heroBg' => '#16a34a'],
        'nova'   => ['primary' => '#4338ca', 'heroBg' => '#4338ca'],
    ];
    return $palettes[$slug] ?? ['primary' => '#173dff', 'heroBg' => '#173dff'];
}

// ── Portfolios réels publiés par des membres (carrousel "Ils ont déjà créé
// le leur") — mêmes critères de visibilité que la page communauté
// (pages/utilisateur/social.php) : publié + (paiement réussi OU plan payant).
// Pas d'action "like" ici : juste un aperçu et un bouton pour voir.
$homeRealPortfolios = [];
try {
    $pdoHomePfReal = getDB();
    // Exclut les portfolios désactivés par l'administrateur (modération)
    $adminOffHome = adminDisabledSql($pdoHomePfReal, 'portfolios', 'p');
    $stmtHomePfReal = $pdoHomePfReal->query("
        SELECT p.id, p.slug, p.prenom, p.nom, p.titre, p.localisation, p.photo_path,
               t.file_path AS template_file
        FROM portfolios p
        LEFT JOIN templates t ON t.id = p.template_id
        WHERE p.est_publie = 1 AND (
            (SELECT COUNT(*) FROM paiement pm2 WHERE pm2.portfolio_id = p.id AND pm2.statut = 'success') > 0
            OR EXISTS (SELECT 1 FROM users u JOIN abonnements a ON a.id = u.plan WHERE u.id = p.user_id AND COALESCE(a.prix, 0) > 0)
        ) {$adminOffHome}
        GROUP BY p.id
        ORDER BY p.created_at DESC
        LIMIT 14
    ");
    $homeRealPortfolios = $stmtHomePfReal->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $homeRealPortfolios = [];
}

// ── Dernières offres d'emploi (aperçu public ; postuler exige une connexion) ──
$homeJobs = [];
try {

    $pdoHomeJobs = getDB();
    jobsEnsureTables($pdoHomeJobs);
    // 13/12/2026 : on lit les 120 plus récentes et on n'en garde que 10 qui sont VRAIMENT des offres (intitulé clair, cf. JobSearchEngine::clearlyAnOffer),
    // au plus 2 par employeur, pour que la vitrine ne montre plus des pages ramassées par la recherche (« ville de seme »…).
    $stmtHomeJobs = $pdoHomeJobs->query("
        SELECT id, titre, employeur, lieu, type_contrat, teletravail, date_limite, date_publication, created_at, categorie, description, logo
        FROM job_offers
        WHERE statut = 'actif' AND (date_limite >= CURDATE() OR (date_limite IS NULL AND COALESCE(date_publication, DATE(created_at)) >= '" . \App\Services\Jobs\JobSearchEngine::limiteActualite() . "'))
        ORDER BY COALESCE(date_publication, DATE(created_at)) DESC, id DESC
        LIMIT 120
    ");
    $__perEmp = [];
    foreach ($stmtHomeJobs->fetchAll(PDO::FETCH_ASSOC) as $__j) {
        $__cat = (string) ($__j['categorie'] ?? '');
        if ($__cat === '') { $__cat = \App\Services\Jobs\Categories\Categories::classer((string) $__j['titre'], (string) ($__j['type_contrat'] ?? '')); }
        if (! \App\Services\Jobs\JobSearchEngine::clearlyAnOffer((string) $__j['titre'], (string) ($__j['type_contrat'] ?? ''), $__cat)) { continue; }
        $__emp = mb_strtolower(trim((string) $__j['employeur']));
        if ($__emp !== '' && ($__perEmp[$__emp] = ($__perEmp[$__emp] ?? 0) + 1) > 2) { continue; }
        $__j['categorie'] = $__cat;
        $homeJobs[] = $__j;
        if (count($homeJobs) === 10) { break; }
    }
} catch (Exception $e) {
    $homeJobs = [];
}

// ── Fonctionnalités ─────────────────────────────────────────
$features = [
    ['icon' => 'layout',      'title' => 'Templates professionnels prêts à l\'emploi', 'desc' => 'Pas besoin de savoir designer. Nos modèles gèrent les couleurs, les dégradés, la mise en page. Vous remplissez juste un formulaire avec vos textes et images — le reste est déjà là.', 'color' => 'purple'],
    ['icon' => 'briefcase',   'title' => 'Votre vitrine de services & formations',     'desc' => 'Proposez vos formations, listez vos services, affichez vos tarifs. Vos visiteurs trouvent tout en un coup d\'œil — sans parcourir des milliers de publications sur vos réseaux.', 'color' => 'blue'],
    ['icon' => 'bar-chart-2', 'title' => 'Tableau de bord & analytiques',             'desc' => 'Voyez combien de personnes visitent votre site, de quels pays elles viennent, quels projets elles regardent. Des données concrètes pour décider sur quels marchés vous lancer.', 'color' => 'green'],
    ['icon' => 'file-text',   'title' => 'CV professionnel téléchargeable en PDF',    'desc' => 'Créez un CV soigné en quelques minutes. Téléchargez-le en PDF et partagez votre lien unique — si vous perdez votre fichier, votre CV reste accessible depuis votre lien à tout moment.', 'color' => 'orange'],
    ['icon' => 'edit-2',      'title' => 'Modifiez quand vous voulez, sans dev',      'desc' => 'Vous avez une nouvelle expérience à ajouter ? Un nouveau projet à afficher ? Cliquez sur Modifier, faites vos changements, cliquez sur Enregistrer. Pas de développeur à contacter, pas de facture surprise.', 'color' => 'pink'],
    ['icon' => 'upload',      'title' => 'Importez votre CV existant automatiquement','desc' => 'Vous avez déjà un CV en PDF ou une photo de votre CV ? Téléversez-le et la plateforme extrait automatiquement vos informations. Plus besoin de tout retaper depuis zéro.', 'color' => 'teal'],
];

// ── Témoignages ─────────────────────────────────────────────
$testimonials = [
    ['text' => (defined('APP_NAME') ? APP_NAME : 'PortfolioHub') . ' a transformé ma recherche d\'emploi. En une semaine j\'avais déjà 3 entretiens grâce à mon nouveau portfolio.', 'name' => 'Amara Diallo',    'role' => 'Designer UI/UX · Freelance',    'avatar' => 'AD', 'color' => '#173dff'],
    ['text' => 'Enfin un outil qui ne nécessite aucune compétence en code. Mon portfolio est propre, moderne et les recruteurs adorent.',    'name' => 'Lucas Moreau',    'role' => 'Développeur Full-Stack',        'avatar' => 'LM', 'color' => '#2563EB'],
    ['text' => 'Les analytics sont incroyables. Je sais exactement quel projet intéresse le plus mes visiteurs. Un game-changer absolu.',    'name' => 'Sofia Reyes',     'role' => 'Photographe Professionnelle',   'avatar' => 'SR', 'color' => '#059669'],
    ['text' => 'J\'ai migré depuis un autre outil en 10 minutes. L\'éditeur est fluide, les templates sont magnifiques. Je recommande à 100%.', 'name' => 'Karim Ndiaye', 'role' => 'Motion Designer',               'avatar' => 'KN', 'color' => '#DC2626'],
    ['text' => 'Mon portfolio ' . (defined('APP_NAME') ? APP_NAME : 'PortfolioHub') . ' m\'a permis de décrocher mes 3 premiers clients freelance dès le premier mois. Merci !',          'name' => 'Chloé Dubois',   'role' => 'Rédactrice Web & Content',      'avatar' => 'CD', 'color' => '#D97706'],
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
    <meta name="description" content="Créez votre portfolio professionnel en quelques minutes avec <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?>. Modèles élégants, analytics, partage facile. Gratuit pour commencer.">
    <title><?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?> – <?= htmlspecialchars($dynamicAppTagline ?? APP_TAGLINE) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/feather-icons/4.29.0/feather.min.js"></script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,700;1,900&display=swap');
        @keyframes floatUp { 0%{opacity:0;transform:translateY(40px)} 100%{opacity:1;transform:none} }
        @keyframes pulseGlow { 0%,100%{box-shadow:0 0 0 0 rgba(109,40,217,0)} 50%{box-shadow:0 0 30px 8px rgba(109,40,217,.15)} }
        /* ===== RESET & BASE ===== */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg: #F2F1EF;
            --bg-card: #FFFFFF;
            --dark: #0D0C0A;
            --dark-2: #161410;
            --text: #1A1916;
            --text-muted: #6B6860;
            --text-light: #9E9C98;
            --accent: #1230d6;
            --accent-2: #173dff;
            --accent-glow: rgba(109, 40, 217, .25);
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
            font-size: .75rem;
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
            font-size: .78rem;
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
        .top-announce {
            position: sticky;
            top: 0; left: 0; right: 0;
            min-height: var(--announce-h);
            background: var(--accent);
            color: #fff;
            z-index: 1001;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .top-announce-inner {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
            width: 100%;
            max-width: 1080px;
            padding: 8px 16px;
            text-align: center;
        }
        .top-announce-text { font-size: .82rem; font-weight: 500; line-height: 1.3; }
        .top-announce-text strong { font-weight: 600; }

        .nav {
            position: fixed;
            top: calc(var(--announce-h) + 12px);
            left: 50%;
            transform: translateX(-50%);
            width: calc(100% - 32px);
            max-width: 1080px;
            background: rgba(242, 241, 239, .88);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            height: var(--nav-h);
            z-index: 1000;
            transition: var(--transition);
        }
        .nav.scrolled {
            background: rgba(242, 241, 239, .96);
            box-shadow: 0 8px 32px rgba(0, 0, 0, .08);
        }
        .nav-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 100%;
            padding: 0 20px;
        }

        /* Logo */
        .nav-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            font-size: 1.05rem;
            flex-shrink: 0;
        }
        .nav-logo-icon {
            width: 34px; height: 34px;
            background: var(--accent);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .nav-logo-icon svg { width: 18px; height: 18px; color: #fff; }

        /* Liens de navigation desktop */
        .nav-links {
            display: flex;
            align-items: center;
            gap: 4px;
            list-style: none;
        }
        .nav-links a {
            padding: 7px 12px;
            border-radius: 8px;
            font-size: .88rem;
            color: var(--text-muted);
            transition: var(--transition);
            white-space: nowrap;
        }
        .nav-links a:hover { color: var(--text); background: var(--bg-card); }
        .nav-links a.active { color: var(--accent); background: var(--bg-card); font-weight: 600; }

        /* Sections ciblées par les ancres du menu : ne pas les cacher sous la nav flottante + le bandeau */
        section[id] { scroll-margin-top: calc(var(--nav-h) + var(--announce-h) + 32px); }

        /* Boutons d'action desktop */
        .nav-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }
        .nav-actions .btn { padding: 9px 18px; font-size: .85rem; }

        /* Hamburger */
        .hamburger {
            display: none;
            flex-direction: column;
            gap: 5px;
            width: 28px;
            cursor: pointer;
            padding: 4px;
        }
        .hamburger span {
            display: block;
            height: 2px;
            background: var(--text);
            border-radius: 2px;
            transition: var(--transition);
        }

        /* ===== MENU MOBILE — fond blanc, textes sombres (= doc 2) ===== */
        .mobile-menu {
            display: none;
            position: fixed;
            top: calc(var(--nav-h) + var(--announce-h) + 20px);
            left: 16px;
            right: 16px;
            background: var(--bg-card);           /* fond blanc */
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 16px;
            z-index: 1002;
            box-shadow: var(--shadow-lg);
        }
        .mobile-menu.open { display: block; }

        .mobile-menu ul {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .mobile-menu a {
            display: block;
            padding: 10px 14px;
            border-radius: 10px;
            color: var(--text-muted);             /* texte gris foncé */
            transition: var(--transition);
            font-size: .95rem;
        }
        .mobile-menu a:hover { background: var(--bg); color: var(--text); }
        .mobile-menu a.active { background: rgba(109,40,217,.08); color: var(--accent); font-weight: 600; }

        /* Boutons CTA dans le menu mobile */
        .mobile-menu-actions {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid var(--border);  /* séparateur clair */
        }
        .mobile-menu-actions .btn {
            width: 100%;
            white-space: normal;
            text-align: center;
            line-height: 1.3;
            padding: 12px 16px;
        }
        /* btn-outline dans le menu mobile : texte sombre (identique doc 2) */
        .mobile-menu-actions .btn-outline {
            color: var(--text);
            border-color: var(--border);
        }
        .mobile-menu-actions .btn-outline:hover {
            background: var(--bg);
            border-color: var(--accent);
            color: var(--accent);
        }
        /* btn-primary dans le menu mobile : contraste garanti (blanc sur violet plein) */
        .mobile-menu-actions .btn-primary {
            background: var(--accent);
            color: #fff !important;
            font-weight: 600;
        }

        /* ============================================================
           HERO
        ============================================================ */
        .hero { padding-top: calc(var(--nav-h) + 12px + 48px); padding-bottom: 0; }
        .hero-content { text-align: center; max-width: 760px; margin: 0 auto; }
        .hero-badge { margin-bottom: 24px; }
        .hero-title {
            font-family: var(--font-display);
            font-size: clamp(2.2rem, 6vw, 5rem);
            line-height: 1.08;
            letter-spacing: -.02em;
            color: var(--text);
            margin-bottom: 20px;
        }
        .hero-title em { font-style: italic; color: var(--accent); }

        /* Carrousel d'images héro — navigation manuelle (flèches/points), image toujours entièrement visible */
        .hero-carousel {
            position: relative;
            /* Sort du conteneur .hero-content (limité à 760px et centré) pour couvrir
               toute la largeur de l'écran, au lieu de rester centré avec des marges */
            width: 100vw;
            max-width: 100vw;
            margin-left: 50%;
            transform: translateX(-50%);
            aspect-ratio: 16 / 10;
            border-radius: 0;
            overflow: hidden;
            margin-top: 20px;
            margin-bottom: 0;
            background: var(--bg-card, #f3f2f0);
            border: none;
            border-top: 1px solid var(--border, rgba(0,0,0,.08));
            border-bottom: 1px solid var(--border, rgba(0,0,0,.08));
        }
        .hero-carousel-track { position: relative; width: 100%; height: 100%; }
        .hero-carousel-slide {
            position: absolute; inset: 0;
            opacity: 0; visibility: hidden;
            transition: opacity .5s ease;
        }
        .hero-carousel-slide.active { opacity: 1; visibility: visible; }
        .hero-carousel-slide img {
            width: 100%; height: 100%;
            object-fit: contain; /* l'image entière reste toujours visible, jamais rognée */
            display: block;
        }
        .hero-carousel-arrow {
            position: absolute; top: 50%; transform: translateY(-50%);
            width: 34px; height: 34px; border-radius: 50%;
            background: rgba(15, 15, 20, .45); border: 1px solid rgba(255, 255, 255, .25);
            color: #fff; display: flex; align-items: center; justify-content: center;
            cursor: pointer; transition: background .2s ease; z-index: 2;
        }
        .hero-carousel-arrow:hover { background: rgba(109, 40, 217, .6); }
        .hero-carousel-arrow svg { width: 16px; height: 16px; }
        .hero-carousel-arrow.prev { left: 10px; }
        .hero-carousel-arrow.next { right: 10px; }
        .hero-carousel-dots {
            position: absolute; bottom: 10px; left: 0; right: 0; z-index: 2;
            display: flex; align-items: center; justify-content: center; gap: 6px;
        }
        .hero-carousel-dot {
            width: 6px; height: 6px; border-radius: 50%;
            background: rgba(0, 0, 0, .25); cursor: pointer; transition: background .2s ease, width .2s ease;
        }
        .hero-carousel-dot.active { background: var(--accent, #1230d6); width: 16px; border-radius: 4px; }
        @media (max-width: 480px) {
            .hero-carousel { aspect-ratio: 4 / 3; }
        }
        .hero-sub {
            font-size: 1.05rem;
            color: var(--text-muted);
            max-width: 520px;
            margin: 0 auto 32px;
            line-height: 1.75;
        }
        .hero-actions {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        /* ===== MODÈLES SHOWCASE (grille de vrais modèles CV / portfolio) ===== */
        .cv-showcase { width: 100%; max-width: 1100px; margin: 56px auto 72px; position: relative; }
        .cv-showcase-head { text-align: center; max-width: 620px; margin: 0 auto 32px; }
        .cv-showcase-eyebrow {
            display: inline-flex; align-items: center; gap: 7px;
            font-size: .72rem; font-weight: 600; text-transform:none; letter-spacing:0;
            color: var(--accent); background: rgba(109, 40, 217, .08);
            border: 1px solid rgba(109, 40, 217, .18); border-radius:8px;
            padding: 6px 14px; margin-bottom: 14px;
        }
        .cv-showcase-title { font-size: 1.7rem; font-weight: 600; letter-spacing: -.01em; margin-bottom: 10px; }
        .cv-showcase-sub { font-size: .92rem; color: var(--text-muted); line-height: 1.6; }

        /* Grille de cartes de modèles réels */
        .tpl-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 18px; padding: 6px 6px 14px;
        }
        .tpl-card {
            border-radius: var(--radius); overflow: hidden; position: relative;
            border: 1px solid var(--border); background: var(--bg-card);
            cursor: pointer; transition: var(--transition); text-align: left;
            box-shadow: 0 2px 10px rgba(0,0,0,.05);
        }
        .tpl-card:hover { transform:none; box-shadow: var(--shadow); border-color: var(--accent); }
        .tpl-thumb {
            aspect-ratio: 3 / 3.6; position: relative; overflow: hidden;
            display: flex; align-items: flex-end; padding: 10px;
        }
        .tpl-mock-header {
            position: absolute; top: 0; left: 0; right: 0; height: 46%;
            display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px;
            padding: 14px;
        }
        .tpl-mock-avatar { width: 34px; height: 34px; border-radius: 50%; background: rgba(255,255,255,.85); }
        .tpl-mock-line { height: 6px; border-radius: 4px; background: rgba(255,255,255,.75); }
        .tpl-mock-line.wide { width: 70%; }
        .tpl-mock-line.med { width: 46%; background: rgba(255,255,255,.5); }
        .tpl-mock-body {
            position: absolute; left: 10px; right: 10px; bottom: 10px; top: 50%;
            background: rgba(255,255,255,.94); border-radius: 10px; padding: 10px;
            display: flex; flex-direction: column; gap: 8px; justify-content: center;
        }
        .tpl-mock-section { display: flex; flex-direction: column; gap: 5px; }
        .tpl-mock-stitle { width: 34%; height: 5px; border-radius: 3px; }
        .tpl-mock-line.full { width: 100%; background: rgba(0,0,0,.08); height: 5px; }
        .tpl-mock-line.dark-med { width: 60%; background: rgba(0,0,0,.08); height: 5px; }
        .tpl-card-zoom {
            position: absolute; right: 10px; bottom: 10px; left: 10px;
            padding: 8px 10px; border-radius:8px;
            background: rgba(17, 12, 34, .72); backdrop-filter: blur(4px);
            display: flex; align-items: center; justify-content: center; gap: 6px;
            color: #fff; font-size: .72rem; font-weight: 600; white-space: nowrap;
            box-shadow: 0 2px 10px rgba(0,0,0,.2); transition: var(--transition); z-index: 2;
        }
        .tpl-card-zoom svg { width: 14px; height: 14px; flex-shrink: 0; }
        .tpl-card:hover .tpl-card-zoom { background: var(--accent); transform:none; }
        .tpl-card-footer {
            padding: 10px 14px; font-size: .78rem; font-weight: 600; color: var(--text);
            border-top: 1px solid var(--border); background: var(--bg-card);
        }
        @media (max-width: 768px) {
            .cv-showcase-title { font-size: 1.35rem; }
            /* Sur mobile, on passe en bande défilante horizontale (comme la page de création de CV)
               plutôt qu'une grille qui wrap et se déforme sur petit écran */
            .tpl-grid {
                display: flex; flex-wrap: nowrap; overflow-x: auto; gap: 12px;
                padding: 6px 4px 16px; scroll-snap-type: x mandatory;
                -webkit-overflow-scrolling: touch; scrollbar-width: thin;
            }
            .tpl-grid::-webkit-scrollbar { height: 4px; }
            .tpl-grid::-webkit-scrollbar-thumb { background: rgba(109,40,217,.25); border-radius: 4px; }
            .tpl-card { flex: 0 0 150px; width: 150px; min-width: 150px; scroll-snap-align: start; }
        }
        @media (max-width: 480px) {
            .tpl-card { flex: 0 0 130px; width: 130px; min-width: 130px; }
        }

        /* ── Pop-up d'aperçu (iframe) — CV & portfolio ── */
        .home-tpl-modal-overlay {
            display: none; position: fixed; inset: 0; z-index: 10000;
            background: rgba(10, 9, 15, .92); backdrop-filter: blur(6px);
            align-items: center; justify-content: center; padding: 0;
            height: 100vh; height: 100dvh;
        }
        .home-tpl-modal-overlay.open { display: flex; }
        .home-tpl-modal {
            width: 100%; max-width: 100%; height: 100vh; height: 100dvh; max-height: 100vh; max-height: 100dvh;
            background: var(--bg-card); border-radius: 0;
            overflow: hidden; display: flex; flex-direction: column;
            box-shadow: var(--shadow-lg);
        }
        .home-tpl-modal-head {
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            padding: 14px 18px; border-bottom: 1px solid var(--border); flex-shrink: 0;
        }
        .home-tpl-modal-title { font-size: .95rem; font-weight: 600; color: var(--text); }
        .home-tpl-modal-actions { display: flex; align-items: center; gap: 8px; }
        .home-tpl-modal-actions a, .home-tpl-modal-actions button {
            display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px;
            border-radius:8px; font-size: .78rem; font-weight: 600; cursor: pointer;
            border: 1px solid var(--border); background: transparent; color: var(--text);
            text-decoration: none; transition: var(--transition); font-family: inherit;
        }
        .home-tpl-modal-actions a:hover, .home-tpl-modal-actions button:hover { background: rgba(109,40,217,.08); border-color: var(--accent); }
        .home-tpl-modal-actions svg { width: 14px; height: 14px; }
        .home-tpl-modal-body { flex: 1; position: relative; background: #f2f1ef; overflow: hidden; }
        .home-tpl-modal-body iframe { width: 100%; height: 100%; border: none; display: block; }
        .home-tpl-modal-loading {
            position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center;
            justify-content: center; gap: 12px; color: var(--text-muted); font-size: .82rem; font-weight: 600;
        }
        .home-tpl-modal-loading .spin {
            width: 30px; height: 30px; border-radius: 50%;
            border: 3px solid rgba(109,40,217,.15); border-top-color: var(--accent);
            animation: homeTplSpin .8s linear infinite;
        }
        @keyframes homeTplSpin { to { transform: rotate(360deg); } }
        .home-tpl-modal-foot {
            padding: 14px 18px; border-top: 1px solid var(--border); flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
        }
        .home-tpl-modal-foot a {
            display: inline-flex; align-items: center; gap: 8px; padding: 11px 22px;
            border-radius:8px; background: var(--accent); color: #fff; font-weight: 600;
            font-size: .85rem; text-decoration: none; transition: var(--transition);
        }
        .home-tpl-modal-foot a:hover { opacity: .9; transform:none; }
        @media (max-width: 640px) {
            .home-tpl-modal-actions span { display: none; }
        }

        /* ===== CARROUSEL "Ils ont déjà créé le leur" (vrais portfolios publiés) ===== */
        .pf-real-carousel { position: relative; }
        .pf-real-track {
            display: flex; gap: 18px; overflow-x: auto; scroll-behavior: smooth;
            scroll-snap-type: x mandatory; -webkit-overflow-scrolling: touch;
            padding: 6px 6px 14px; scrollbar-width: none;
        }
        .pf-real-track::-webkit-scrollbar { display: none; }
        .pf-real-card {
            flex: 0 0 auto; width: 230px; scroll-snap-align: start;
            border-radius: var(--radius); overflow: hidden;
            border: 1px solid var(--border); background: var(--bg-card);
            cursor: pointer; transition: var(--transition);
            box-shadow: 0 2px 10px rgba(0,0,0,.05);
        }
        .pf-real-card:hover { transform:none; box-shadow: var(--shadow); border-color: var(--accent); }
        .pf-real-hero {
            height: 108px; display: flex; align-items: center; justify-content: center; position: relative;
        }
        .pf-real-avatar {
            width: 58px; height: 58px; border-radius: 50%; overflow: hidden;
            border: 3px solid rgba(255,255,255,.8);
            display: flex; align-items: center; justify-content: center;
            font-weight: 600; font-size: 1rem; color: #fff; background: rgba(255,255,255,.18);
        }
        .pf-real-avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .pf-real-body { padding: 14px 14px 16px; }
        .pf-real-name { font-size: .87rem; font-weight: 600; color: var(--text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .pf-real-titre { font-size: .74rem; color: var(--text-muted); margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .pf-real-loc { font-size: .68rem; color: var(--text-light); margin-top: 6px; display: flex; align-items: center; gap: 4px; }
        .pf-real-loc svg { width: 11px; height: 11px; flex-shrink: 0; }
        .pf-real-btn {
            margin-top: 12px; width: 100%; padding: 9px; border-radius:8px; border: 1px solid var(--border);
            background: transparent; color: var(--text); font-size: .74rem; font-weight: 600; cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 6px; transition: var(--transition);
            font-family: inherit;
        }
        .pf-real-btn:hover { background: rgba(109,40,217,.08); border-color: var(--accent); color: var(--accent); }
        .pf-real-btn svg { width: 13px; height: 13px; }
        .pf-real-arrow {
            position: absolute; top: 50%; transform: translateY(-50%); z-index: 5;
            width: 40px; height: 40px; border-radius: 50%; border: none; cursor: pointer;
            background: rgba(17, 12, 34, .55); color: #fff; backdrop-filter: blur(4px);
            display: flex; align-items: center; justify-content: center; transition: var(--transition);
        }
        .pf-real-arrow:hover { background: rgba(109, 40, 217, .75); }
        .pf-real-arrow svg { width: 17px; height: 17px; }
        .pf-real-arrow.prev { left: -6px; }
        .pf-real-arrow.next { right: -6px; }
        @media (max-width: 640px) {
            .pf-real-card { width: min(60vw, 210px); }
            .pf-real-arrow { width: 34px; height: 34px; }
            .pf-real-arrow.prev { left: -2px; }
            .pf-real-arrow.next { right: -2px; }
        }

        /* ===== LIGHTBOX (agrandissement des images au clic) ===== */
        .img-lightbox {
            position: fixed; inset: 0; z-index: 2000;
            background: rgba(10, 8, 20, .93);
            display: flex; align-items: center; justify-content: center;
            opacity: 0; visibility: hidden; transition: opacity .22s ease;
        }
        .img-lightbox.open { opacity: 1; visibility: visible; }
        .img-lightbox-img {
            max-width: 88vw; max-height: 84vh; object-fit: contain;
            border-radius: 10px; box-shadow: 0 20px 60px rgba(0,0,0,.5);
            user-select: none;
        }
        .img-lightbox-close {
            position: absolute; top: 18px; right: 20px;
            width: 42px; height: 42px; border-radius: 50%; border: none; cursor: pointer;
            background: rgba(255,255,255,.1); color: #fff;
            display: flex; align-items: center; justify-content: center; transition: var(--transition);
        }
        .img-lightbox-close:hover { background: rgba(255,255,255,.2); }
        .img-lightbox-close svg { width: 18px; height: 18px; }
        .img-lightbox-arrow {
            position: absolute; top: 50%; transform: translateY(-50%);
            width: 48px; height: 48px; border-radius: 50%; border: none; cursor: pointer;
            background: #2563eb; color: #fff;
            box-shadow: 0 4px 14px rgba(37,99,235,.5);
            display: flex; align-items: center; justify-content: center; transition: var(--transition);
        }
        .img-lightbox-arrow:hover { background: #1d4ed8; }
        .img-lightbox-arrow svg { width: 20px; height: 20px; }
        .img-lightbox-arrow.prev { left: 16px; }
        .img-lightbox-arrow.next { right: 16px; }
        .img-lightbox-counter {
            position: absolute; bottom: 22px; left: 50%; transform: translateX(-50%);
            font-size: .78rem; color: rgba(255,255,255,.75); letter-spacing: .02em;
        }
        @media (max-width: 640px) {
            .img-lightbox-arrow { width: 38px; height: 38px; }
            .img-lightbox-arrow.prev { left: 6px; }
            .img-lightbox-arrow.next { right: 6px; }
            .img-lightbox-close { top: 10px; right: 10px; }
        }

        /* ============================================================
           DARK STATEMENT
        ============================================================ */
        .section-dark-wrap { padding: 0 0 72px; }
        .section-dark { background: var(--dark); border-radius: 28px; margin: 0 16px; overflow: hidden; position: relative; padding: 64px 32px; }
        .section-dark::before { content: ''; position: absolute; top: -100px; left: 50%; transform: translateX(-50%); width: 600px; height: 600px; background: radial-gradient(circle, rgba(109, 40, 217, .2) 0%, transparent 70%); pointer-events: none; }
        .statement-text { font-family: var(--font-display); font-size: clamp(1.5rem, 4vw, 3.2rem); line-height: 1.2; color: #fff; text-align: center; max-width: 780px; margin: 0 auto 48px; position: relative; z-index: 1; }
        .statement-text .accent-word { color: var(--accent-2); font-style: italic; }
        .marquee-wrap { overflow: hidden; width: 100%; position: relative; }
        .marquee-label { text-align: center; color: rgba(255, 255, 255, .35); font-size: .75rem; letter-spacing:0; text-transform:none; margin-bottom: 20px; }
        .marquee-track { display: flex; gap: 40px; width: max-content; animation: marquee 28s linear infinite; }
        .marquee-item { display: flex; align-items: center; gap: 8px; white-space: nowrap; color: rgba(255, 255, 255, .45); font-size: .88rem; font-weight: 500; }
        .marquee-item svg { width: 18px; height: 18px; }
        @keyframes marquee { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }

        /* ============================================================
           HOW IT WORKS
        ============================================================ */
        .steps-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; margin-top: 56px; }
        .step-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 28px; position: relative; overflow: hidden; transition: var(--transition); }
        .step-card:hover { box-shadow:0 1px 2px rgba(16,24,40,.08); transform:none; }
        @keyframes stepIn { 0%{opacity:0;transform:translateX(-40px) scale(.95)} 70%{transform:translateX(4px)} 100%{opacity:1;transform:none} }
        .step-card.fade-up { animation: stepIn .75s cubic-bezier(.22,1,.36,1) both; }
        .step-card::before { content: ''; position: absolute; inset: 0; background: linear-gradient(135deg, rgba(109, 40, 217, .04) 0%, transparent 60%); pointer-events: none; }
        .step-number { font-family: var(--font-display); font-size: 3rem; line-height: 1; color: rgba(109, 40, 217, .12); margin-bottom: 14px; font-style: italic; }
        .step-icon { width: 46px; height: 46px; background: rgba(109, 40, 217, .1); border-radius: 12px; display: flex; align-items: center; justify-content: center; margin-bottom: 18px; color: var(--accent); }
        .step-icon svg { width: 20px; height: 20px; }
        .step-card h3 { font-size: 1rem; font-weight: 600; margin-bottom: 10px; }
        .step-card p  { font-size: .88rem; color: var(--text-muted); line-height: 1.65; }
        .step-visual { margin-top: 20px; background: var(--bg); border-radius: var(--radius-sm); padding: 14px; border: 1px solid var(--border); }
        .mock-bar { height: 8px; border-radius: 4px; background: var(--border); margin-bottom: 8px; }
        .mock-bar.accent { background: rgba(109, 40, 217, .25); width: 60%; }
        .mock-bar.w-80 { width: 80%; } .mock-bar.w-50 { width: 50%; } .mock-bar.w-70 { width: 70%; }
        .mock-row { display: flex; gap: 8px; margin-bottom: 8px; }
        .mock-dot { width: 28px; height: 28px; border-radius: 50%; background: rgba(109, 40, 217, .15); flex-shrink: 0; }
        .mock-lines { flex: 1; display: flex; flex-direction: column; gap: 4px; }

        /* ============================================================
           FEATURES
        ============================================================ */
        .features-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; margin-top: 56px; }
        .feature-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 24px; transition: var(--transition); }
        .feature-card:hover { box-shadow:0 1px 2px rgba(16,24,40,.08); transform:none; border-color: rgba(109,40,217,.4); }
        @keyframes featIn { 0%{opacity:0;transform:translateY(36px) scale(.95)} 60%{transform:translateY(-4px) scale(1.01)} 100%{opacity:1;transform:none} }
        .feature-card.fade-up { animation: featIn .7s cubic-bezier(.22,1,.36,1) both; }
        .feature-card { cursor:default; }
        .feature-card::after { content:''; position:absolute; inset:0; border-radius:var(--radius-lg); background:linear-gradient(135deg,rgba(109,40,217,.06),transparent); opacity:0; transition:opacity .35s; pointer-events:none; }
        .feature-card:hover::after { opacity:1; }
        .feature-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin-bottom: 18px; }
        .feature-icon svg { width: 20px; height: 20px; }
        .feature-icon.purple { background: rgba(109, 40, 217, .1); color: #1230d6; }
        .feature-icon.blue   { background: rgba(37, 99, 235, .1);  color: #2563EB; }
        .feature-icon.green  { background: rgba(5, 150, 105, .1);  color: #059669; }
        .feature-icon.orange { background: rgba(234, 88, 12, .1);  color: #EA580C; }
        .feature-icon.pink   { background: rgba(219, 39, 119, .1); color: #DB2777; }
        .feature-icon.teal   { background: rgba(20, 184, 166, .1); color: #14B8A6; }
        .feature-card h3 { font-size: .95rem; font-weight: 600; margin-bottom: 8px; }
        .feature-card p  { font-size: .85rem; color: var(--text-muted); line-height: 1.65; }

        /* ============================================================
           TESTIMONIALS
        ============================================================ */
        .testimonials-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 48px; }
        .testi-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 24px; display: flex; flex-direction: column; justify-content: space-between; transition: var(--transition); }
        .testi-card:hover { box-shadow: var(--shadow); transform:none; }
        .testi-quote { font-size: .9rem; line-height: 1.7; color: var(--text); margin-bottom: 20px; }
        .testi-author { display: flex; align-items: center; gap: 12px; }
        .testi-avatar { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: .72rem; font-weight: 600; color: #fff; flex-shrink: 0; }
        .testi-name { font-size: .85rem; font-weight: 600; }
        .testi-role { font-size: .75rem; color: var(--text-muted); }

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
        .formation-card-wow .price-name { font-family: 'Playfair Display', Georgia, serif !important; font-size: 1.12rem !important; font-style: italic; line-height: 1.4; margin-top:4px; }
        .fade-up.formation-card-wow { animation: cardIn .6s cubic-bezier(.22,1,.36,1) both; }
        .price-card.popular { border-color: var(--accent); background: rgba(109, 40, 217, .04); box-shadow: 0 0 0 4px rgba(109, 40, 217, .08); }
        .popular-badge { position: absolute; top: -12px; left: 50%; transform: translateX(-50%); background: var(--accent); color: #fff; font-size: .7rem; font-weight: 600; padding: 4px 14px; border-radius:8px; white-space: nowrap; letter-spacing: .04em; }
        .price-name { font-size: .85rem; font-weight: 600; color: var(--text-muted); margin-bottom: 14px; text-transform:none; letter-spacing:0; }
        .price-value { display: flex; align-items: baseline; gap: 4px; margin-bottom: 4px; }
        .price-currency { font-size: 1.1rem; font-weight: 500; }
        .price-amount { font-family: var(--font-display); font-size: 2.8rem; line-height: 1; }
        .price-period { font-size: .8rem; color: var(--text-muted); margin-bottom: 16px; }

        /* Badge prix de création du portfolio */
        .price-creation-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(109, 40, 217, .07);
            border: 1px solid rgba(109, 40, 217, .16);
            border-radius: 8px;
            padding: 7px 11px;
            margin-bottom: 16px;
            font-size: .78rem;
            color: var(--accent);
            font-weight: 500;
            width: 100%;
        }
        .price-creation-badge svg { width: 13px; height: 13px; flex-shrink: 0; }
        .price-creation-badge strong { font-weight: 600; }

        .price-divider { height: 1px; background: var(--border); margin-bottom: 20px; }
        .price-features { list-style: none; display: flex; flex-direction: column; gap: 10px; margin-bottom: 24px; }
        .price-features li { display: flex; align-items: flex-start; gap: 10px; font-size: .88rem; line-height: 1.5; }
        .price-features li::before { content: ''; width: 20px; height: 20px; min-width: 20px; background: url("data:image/svg+xml,%3Csvg viewBox='0 0 24 24' fill='none' stroke='%236D28D9' stroke-width='2.5' xmlns='http://www.w3.org/2000/svg'%3E%3Cpolyline points='20 6 9 17 4 12'/%3E%3C/svg%3E") center/12px no-repeat, rgba(109, 40, 217, .1); color: var(--accent); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: .65rem; font-weight: 600; flex-shrink: 0; line-height: 20px; text-align: center; margin-top: 2px; }
        .price-features li strong { font-weight: 600; color: var(--text); }
        .price-card .btn { width: 100%; }
        .pricing-empty { text-align: center; color: var(--text-muted); padding: 60px 0; font-size: .95rem; }

        /* ============================================================
           CTA
        ============================================================ */
        .cta-section { padding: 0 16px 72px; }
        .cta-inner { background: var(--dark); border-radius: 28px; padding: 72px 32px; text-align: center; position: relative; overflow: hidden; }
        .cta-inner::before { content: ''; position: absolute; top: -120px; left: 50%; transform: translateX(-50%); width: 700px; height: 700px; background: radial-gradient(circle, rgba(109, 40, 217, .35) 0%, transparent 65%); pointer-events: none; }
        .cta-title { font-family: var(--font-display); font-size: clamp(1.8rem, 4vw, 3.5rem); color: #fff; margin-bottom: 16px; position: relative; z-index: 1; }
        .cta-title em { font-style: italic; color: rgba(180, 147, 255, 1); }
        .cta-sub { color: rgba(255, 255, 255, .5); font-size: .95rem; max-width: 480px; margin: 0 auto 32px; position: relative; z-index: 1; }
        .cta-actions { display: flex; align-items: center; justify-content: center; gap: 12px; flex-wrap: wrap; position: relative; z-index: 1; }
        .cta-note { margin-top: 16px; font-size: .75rem; color: rgba(255, 255, 255, .3); position: relative; z-index: 1; }

        /* ============================================================
           FOOTER
        ============================================================ */
        footer { background: var(--dark-2); padding: 60px 0 0; }

        .footer-top {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 40px;
            padding-bottom: 48px;
            border-bottom: 1px solid rgba(255, 255, 255, .08);
        }

        .footer-brand-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            font-size: 1.05rem;
            color: #fff;
            margin-bottom: 14px;
        }
        .footer-brand-logo .nav-logo-icon { background: var(--accent); }
        .footer-brand p { font-size: .85rem; color: rgba(255, 255, 255, .4); line-height: 1.7; max-width: 280px; margin-bottom: 20px; }

        /* Réseaux sociaux */
        .footer-socials { display: flex; gap: 10px; flex-wrap: wrap; }
        .social-btn { width: 36px; height: 36px; background: rgba(255, 255, 255, .08); border-radius: 9px; display: flex; align-items: center; justify-content: center; color: rgba(255, 255, 255, .45); transition: var(--transition); flex-shrink: 0; }
        .social-btn:hover { background: rgba(255, 255, 255, .16); color: #fff; transform:none; }
        .social-btn svg { width: 16px; height: 16px; }

        .footer-col h4 { font-size: .72rem; font-weight: 600; letter-spacing:0; text-transform:none; color: rgba(255, 255, 255, .28); margin-bottom: 16px; }
        .footer-links { list-style: none; display: flex; flex-direction: column; gap: 11px; }
        .footer-links a { font-size: .85rem; color: rgba(255, 255, 255, .48); transition: var(--transition); }
        .footer-links a:hover { color: #fff; padding-left: 4px; }

        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, .06);
            padding: 20px 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .footer-legal { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        .footer-legal a { font-size: .75rem; color: rgba(255, 255, 255, .32); transition: var(--transition); }
        .footer-legal a:hover { color: rgba(255, 255, 255, .72); }
        .footer-legal-sep { width: 3px; height: 3px; border-radius: 50%; background: rgba(255, 255, 255, .2); flex-shrink: 0; }
        .footer-copy { font-size: .75rem; color: rgba(255, 255, 255, .25); }

        /* ============================================================
           RESPONSIVE — TABLET (≤ 1024px)
        ============================================================ */
        @media (max-width: 1024px) {
            .features-grid      { grid-template-columns: repeat(2, 1fr); }
            .testimonials-grid  { grid-template-columns: repeat(2, 1fr); }
            .footer-top         { grid-template-columns: 1fr 1fr; gap: 32px; }
            .footer-brand       { grid-column: 1 / -1; }
            .footer-brand p     { max-width: 100%; }
            .tunnel-grid        { grid-template-columns: 1fr; }
        }

        /* ============================================================
           RESPONSIVE — MOBILE ≤ 768px  (identique doc 2)
        ============================================================ */
        @media (max-width: 768px) {
            /* Masquer les liens nav et le btn outline desktop */
            .nav-links              { display: none; }
            .nav-actions .btn-outline { display: none; }
            /* Afficher le hamburger */
            .hamburger              { display: flex; }

            section { padding: 60px 0; }

            .hero { padding-top: calc(var(--nav-h) + 12px + 32px); }
            .hero-sub { font-size: .95rem; }
            .cv-showcase { margin: 40px auto 56px; }

            .steps-grid         { grid-template-columns: 1fr; gap: 16px; }
            .features-grid      { grid-template-columns: repeat(2, 1fr); gap: 14px; }
            .tunnel-grid        { grid-template-columns: 1fr !important; }

            .testimonials-grid  { grid-template-columns: 1fr; }
            .social-cta-row     { flex-direction: column; }
            .social-cta-btn     { width: 100%; }
            .pricing-grid       { grid-template-columns: 1fr; max-width: 420px; margin-left: auto; margin-right: auto; }

            .section-dark       { margin: 0 12px; padding: 48px 20px; }

            .cta-inner          { padding: 56px 24px; }
            .cta-actions        { flex-direction: column; align-items: stretch; }
            .cta-actions .btn   { width: 100%; }

            .footer-top         { grid-template-columns: 1fr 1fr; gap: 28px; }
            .footer-brand       { grid-column: 1 / -1; }
            .footer-bottom      { flex-direction: column; align-items: flex-start; gap: 12px; }
            .footer-copy        { text-align: left; }
        }

        /* ============================================================
           RESPONSIVE — MOBILE PORTRAIT ≤ 480px  (identique doc 2)
        ============================================================ */
        @media (max-width: 480px) {
            :root { --nav-h: 58px; --announce-h: 52px; }
            .container  { padding: 0 14px; }

            /* Nav */
            .nav        { top: calc(var(--announce-h) + 8px); width: calc(100% - 24px); border-radius: 20px; }
            .nav-inner  { padding: 0 14px; }
            /* Le bouton primaire reste visible et garde son style natif */
            .nav-actions .btn-primary { padding: 8px 14px; font-size: .8rem; }

            /* Bandeau d'annonce : texte plus compact, tient sur 2 lignes si besoin */
            .top-announce-text { font-size: .72rem; }

            /* Hero */
            .hero { padding-top: calc(var(--nav-h) + 12px + 24px); }
            .hero-title  { font-size: 1.9rem; letter-spacing: -.01em; }
            .hero-sub    { font-size: .9rem; }
            .hero-actions { flex-direction: column; align-items: stretch; }
            .hero-actions .btn { width: 100%; }

            /* Sections */
            .features-grid  { grid-template-columns: 1fr; }
            .section-title  { font-size: 1.6rem; }
            .section-dark   { margin: 0 8px; padding: 40px 16px; border-radius: 20px; }
            .statement-text { font-size: 1.3rem; }
            .step-card      { padding: 22px 18px; }
            .price-card     { padding: 22px; }

            /* CTA */
            .cta-section    { padding: 0 8px 56px; }
            .cta-inner      { border-radius: 20px; padding: 48px 20px; }
            .cta-title      { font-size: 1.6rem; }

            /* Footer */
            .footer-top         { grid-template-columns: 1fr; gap: 24px; }
            .footer-brand       { grid-column: auto; }
            .footer-legal       { gap: 10px; }
            .footer-legal-sep   { display: none; }
        }

        /* ============================================================
           RESPONSIVE — TRÈS PETIT ≤ 360px  (identique doc 2)
        ============================================================ */
        @media (max-width: 360px) {
            .hero-title { font-size: 1.65rem; }
            .btn        { padding: 11px 18px; font-size: .88rem; }
        }

        /* ===== OFFRES D'EMPLOI (accueil) ===== */
        .home-jobs { padding: 40px 0 24px; }
        .home-jobs-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 22px; }
        .home-jobs-head .section-title { margin-bottom: 6px; font-size: clamp(1.5rem, 3vw, 2.2rem); }
        .home-jobs-head p { color: var(--text-muted); font-size: .95rem; max-width: 560px; }
        /* Carrousel (13/12/2026) : cartes qui défilent ; chaque carte reprend la présentation de la page « Offres d'emploi » (logo, intitulé, employeur, extrait, lieu, contrat, date) */
        .home-jobs-car { position: relative; }
        .home-jobs-track { display: flex; gap: 16px; overflow-x: auto; scroll-snap-type: x mandatory; scroll-behavior: smooth; padding: 4px 2px 14px; scrollbar-width: thin; -webkit-overflow-scrolling: touch; }
        .home-jobs-track::-webkit-scrollbar { height: 6px; } .home-jobs-track::-webkit-scrollbar-thumb { background: rgba(26, 26, 46, .18); border-radius: 6px; }
        .home-job { position: relative; flex: 0 0 360px; scroll-snap-align: start; display: flex; gap: 14px; background: var(--bg-card); border: 1px solid var(--border); border-radius: 10px; padding: 18px 18px 16px; transition: border-color .15s, box-shadow .15s; }
        .home-job:hover { border-color: rgba(23, 61, 255, .45); box-shadow: 0 6px 18px rgba(26, 26, 46, .08); }
        .home-job-logo { flex: 0 0 44px; width: 44px; height: 44px; border-radius: 6px; display: grid; place-items: center; overflow: hidden; background: #fff; color: #fff; font-weight: 600; font-size: 1.15rem; }
        .home-job-logo img { max-width: 100%; max-height: 100%; object-fit: contain; }
        .home-job-c { flex: 1 1 auto; min-width: 0; display: flex; flex-direction: column; }
        .home-job-top { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; }
        .home-job-cat { display: inline-flex; padding: 2px 9px; border-radius: 6px; font-size: .72rem; font-weight: 600; background: rgba(26, 26, 46, .06); color: #374151; }
        .home-job-cat.is-stage { background: rgba(16, 185, 129, .12); color: #047857; }
        .home-job-cat.is-bourse { background: rgba(217, 119, 6, .12); color: #b45309; }
        .home-job h3 { margin: 0 0 4px; font-size: .98rem; font-weight: 600; line-height: 1.35; word-break: break-word; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .home-job h3 a { color: inherit; text-decoration: none; }
        .home-job h3 a::after { content: ""; position: absolute; inset: 0; border-radius: inherit; }
        .home-job-emp { margin: 0 0 8px; font-size: .88rem; color: var(--text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .home-job-res { margin: 0 0 10px; font-size: .86rem; line-height: 1.55; color: var(--text-muted); display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
        .home-job-meta { margin-top: auto; display: flex; flex-wrap: wrap; align-items: center; gap: 4px 16px; font-size: .82rem; color: var(--text-muted); }
        .home-job-meta span { display: inline-flex; align-items: center; gap: 5px; }
        .home-job-meta svg { width: 15px; height: 15px; fill: none; stroke: currentColor; stroke-width: 1.6; stroke-linecap: round; stroke-linejoin: round; }
        .home-jobs-nav { position: absolute; top: 50%; z-index: 2; width: 40px; height: 40px; margin-top: -27px; display: grid; place-items: center; border: 1px solid var(--border); border-radius: 50%; background: var(--bg-card); color: var(--text); box-shadow: 0 4px 14px rgba(26, 26, 46, .14); cursor: pointer; }
        .home-jobs-nav[hidden] { display: none; }
        .home-jobs-nav:hover { border-color: rgba(23, 61, 255, .5); color: #173dff; }
        .home-jobs-nav svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .home-jobs-nav--prev { left: -18px; } .home-jobs-nav--next { right: -18px; }
        html[data-theme="dark"] .home-job-cat { background: rgba(255, 255, 255, .08); color: #d1d5db; }
        @media (max-width: 600px) { .home-job { flex-basis: 86%; padding: 16px 14px 14px; } .home-jobs-nav { display: none; } .home-jobs-head .btn { width: 100%; justify-content: center; } }
        @media (prefers-reduced-motion: reduce) { .home-jobs-track { scroll-behavior: auto; } }
    </style>
</head>
<body>

<!-- ============================================================
     BANDEAU D'ANNONCE — tout en haut de la page
============================================================ -->
<?php $announceHtml = firstFreeAnnounceHtml(); ?>
<?php if ($announceHtml !== ''): ?>
<div class="top-announce" id="topAnnounce">
    <div class="top-announce-inner">
        <span class="top-announce-text"><?= $announceHtml ?></span>
    </div>
</div>
<?php else: ?>
<style>:root { --announce-h: 0px !important; }</style>
<?php endif; ?>

<!-- ============================================================
     NAVBAR  — responsivité identique au document 2
============================================================ -->
<nav class="nav" id="navbar">
    <div class="nav-inner">

        <!-- Logo -->
        <a href="<?= BASE_PATH ?>/" class="nav-logo">
            <div class="nav-logo-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
                    <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
                </svg>
            </div>
            <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?>
        </a>

        <!-- Liens de navigation desktop -->
        <ul class="nav-links">
            <li><a href="#fonctionnalites">Fonctionnalités</a></li>
            <li><a href="#comment">Comment ça marche</a></li>
            <li><a href="#tarifs">Tarifs</a></li>
            <li><a href="#temoignages">Témoignages</a></li>
            <li><a href="<?= BASE_PATH ?>/utilisateur/social" style="color:var(--accent);font-weight:600;display:flex;align-items:center;gap:5px">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
              Réseau Social</a></li>
        </ul>

        <!-- Boutons d'action desktop -->
        <div class="nav-actions">
            <?php if ($isLoggedIn): ?>
                <a href="<?= BASE_PATH ?>/utilisateur/dashboard" class="btn btn-outline">Mon Portfolio</a>
                <a href="<?= BASE_PATH ?>/utilisateur/dashboard" class="btn btn-primary btn-arrow">Tableau de bord</a>
            <?php else: ?>
                <a href="<?= $loginUrl ?>" class="btn btn-outline">Connexion</a>
                <a href="<?= $registerUrl ?>" class="btn btn-primary btn-arrow">Commencer</a>
            <?php endif; ?>
        </div>

        <!-- Hamburger (mobile) -->
        <div class="hamburger" id="hamburger" onclick="toggleMenu()" aria-label="Menu" role="button">
            <span></span><span></span><span></span>
        </div>
    </div>
</nav>

<!-- MENU MOBILE — fond blanc, textes sombres (= document 2) -->
<div class="mobile-menu" id="mobileMenu" role="dialog" aria-label="Menu navigation">
    <ul>
        <li><a href="#fonctionnalites" onclick="toggleMenu()">Fonctionnalités</a></li>
        <li><a href="#comment"         onclick="toggleMenu()">Comment ça marche</a></li>
        <li><a href="#tarifs"          onclick="toggleMenu()">Tarifs</a></li>
        <li><a href="#temoignages"     onclick="toggleMenu()">Témoignages</a></li>
        <li><a href="<?= BASE_PATH ?>/utilisateur/social" onclick="toggleMenu()" style="color:var(--accent);font-weight:600;display:flex;align-items:center;gap:6px">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
          Réseau Social</a></li>
    </ul>
    <div class="mobile-menu-actions">
        <?php if ($isLoggedIn): ?>
            <a href="<?= BASE_PATH ?>/utilisateur/dashboard" class="btn btn-outline">Mon Portfolio</a>
            <a href="<?= BASE_PATH ?>/utilisateur/dashboard" class="btn btn-primary">Tableau de bord</a>
        <?php else: ?>
            <a href="<?= $loginUrl ?>"    class="btn btn-outline">Connexion</a>
            <a href="<?= $registerUrl ?>" class="btn btn-primary">Commencer gratuitement</a>
        <?php endif; ?>
    </div>
</div>

<!-- Tout le contenu principal (hors bannière/nav/menu mobile) est clippé
     horizontalement ici, pour ne pas casser le sticky de la bannière -->
<div class="page-overflow-clip">

<!-- ============================================================
     HERO
============================================================ -->
<section class="hero">
    <div class="container">
        <div class="hero-content fade-up">
            <div class="hero-badge">
                <span class="badge">
                    <span class="dot"></span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13" style="flex-shrink:0"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                    Coach sportif, copywriter, e-commerçant, trader… Votre site pro vous attend
                </span>
            </div>
            <h1 class="hero-title">
                Votre vitrine pro <em>en ligne.</em><br>
                En moins de 5 minutes.
            </h1>
            <?php if (!empty($heroCarouselImages)): ?>
            <div class="hero-carousel" id="heroCarousel">
                <div class="hero-carousel-track" id="heroCarouselTrack">
                    <?php foreach ($heroCarouselImages as $hi => $imgSrc): ?>
                    <div class="hero-carousel-slide<?= $hi === 0 ? ' active' : '' ?>">
                        <img src="<?= BASE_PATH ?>/<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?>" loading="lazy" style="cursor:zoom-in" onclick="openLightbox(heroLightboxImages, <?= $hi ?>)" onerror="this.closest('.hero-carousel-slide').style.display='none'">
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php if (count($heroCarouselImages) > 1): ?>
                <button type="button" class="hero-carousel-arrow prev" onclick="heroCarouselMove(-1)" aria-label="Image précédente">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
                </button>
                <button type="button" class="hero-carousel-arrow next" onclick="heroCarouselMove(1)" aria-label="Image suivante">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
                </button>
                <div class="hero-carousel-dots">
                    <?php foreach ($heroCarouselImages as $hi => $imgSrc): ?>
                    <span class="hero-carousel-dot<?= $hi === 0 ? ' active' : '' ?>" onclick="heroCarouselGoTo(<?= $hi ?>)"></span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <p class="hero-sub">
                Coach sportif, copywriter, e-commerçant, trader… Vous méritez un site qui présente vos services,
                vos réalisations, vos formations et permet à vos clients de vous contacter ou réserver un appel.
                <strong>Zéro hébergement. Zéro code. Zéro designer.</strong> Juste vous — et votre talent mis en valeur.
            </p>

            <!-- Bloc mobile-first fort -->
            <div style="display:inline-flex;align-items:center;gap:10px;background:rgba(109,40,217,.08);border:1.5px solid rgba(109,40,217,.2);border-radius:14px;padding:13px 20px;margin-bottom:20px;text-align:left;">
                <div style="width:40px;height:40px;min-width:40px;background:rgba(109,40,217,.12);border-radius:10px;display:flex;align-items:center;justify-content:center;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="#1230d6" stroke-width="2" width="20" height="20"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                </div>
                <p style="font-size:.82rem;color:var(--text);line-height:1.55;margin:0;"><strong>Créez votre site et votre CV depuis votre téléphone.</strong> Plus d'excuse de ne pas avoir d'ordinateur — notre plateforme est pensée pour fonctionner parfaitement sur mobile, contrairement aux autres solutions.</p>
            </div>

            <div class="hero-actions">
                <a href="<?= $isLoggedIn ? $dashUrl : $registerUrl ?>" class="btn btn-primary btn-arrow">Créer mon site gratuitement →</a>
                <a href="#nos-modeles" class="btn btn-outline" style="display:inline-flex;align-items:center;gap:7px">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                  Voir les modèles
                </a>
                <a href="#tarifs" class="btn btn-outline" style="display:inline-flex;align-items:center;gap:7px;font-size:.85rem;">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                  Voir les tarifs
                </a>
            </div>
            <p style="font-size:.75rem;color:var(--text-muted,#9ca3af);margin-top:14px;opacity:.8;display:flex;align-items:center;justify-content:center;gap:6px;flex-wrap:wrap;">
              <span style="display:inline-flex;align-items:center;gap:4px;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="11" height="11"><polyline points="20 6 9 17 4 12"/></svg> Déjà en ligne dès la création</span>
              <span style="opacity:.4">·</span>
              <span style="display:inline-flex;align-items:center;gap:4px;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="11" height="11"><polyline points="20 6 9 17 4 12"/></svg> Sans hébergement à gérer</span>
              <span style="opacity:.4">·</span>
              <span style="display:inline-flex;align-items:center;gap:4px;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="11" height="11"><polyline points="20 6 9 17 4 12"/></svg> Modifiable à tout moment</span>
            </p>
        </div>

        <?php if (!empty($homeCvTemplates)): ?>
        <div class="cv-showcase fade-up" id="nos-modeles">
            <div class="cv-showcase-head">
                <div class="cv-showcase-eyebrow">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    Nos modèles de CV
                </div>
                <h2 class="cv-showcase-title">Quel CV allez-vous créer&nbsp;?</h2>
                <p class="cv-showcase-sub">Des dizaines de designs prêts à l'emploi, pensés pour décrocher des entretiens. Cliquez sur un modèle pour voir un aperçu en direct.</p>
            </div>

            <div class="tpl-grid">
                <?php foreach ($homeCvTemplates as $tpl):
                    $tplPalette = homeCvPalette($tpl['slug']);
                    $tplDataJson = htmlspecialchars(json_encode([
                        'name' => $tpl['nom'],
                        'url'  => BASE_PATH . '/modeles/cv/apercu/' . rawurlencode($tpl['slug']),
                    ], JSON_UNESCAPED_UNICODE), ENT_QUOTES);
                ?>
                <div class="tpl-card" data-tpl="<?= $tplDataJson ?>" onclick="openHomeCvPreview(this)">
                    <div class="tpl-thumb" style="background:<?= htmlspecialchars($tplPalette['heroBg']) ?>">
                        <div class="tpl-mock-header">
                            <div class="tpl-mock-avatar"></div>
                            <div class="tpl-mock-line wide"></div>
                            <div class="tpl-mock-line med"></div>
                        </div>
                        <div class="tpl-mock-body">
                            <div class="tpl-mock-section">
                                <div class="tpl-mock-stitle" style="background:<?= htmlspecialchars($tplPalette['primary']) ?>"></div>
                                <div class="tpl-mock-line full"></div>
                                <div class="tpl-mock-line dark-med"></div>
                            </div>
                            <div class="tpl-mock-section">
                                <div class="tpl-mock-stitle" style="background:<?= htmlspecialchars($tplPalette['primary']) ?>"></div>
                                <div class="tpl-mock-line full"></div>
                                <div class="tpl-mock-line dark-med"></div>
                            </div>
                        </div>
                        <div class="tpl-card-zoom">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/></svg>
                            <span>Voir le CV</span>
                        </div>
                    </div>
                    <div class="tpl-card-footer"><?= htmlspecialchars($tpl['nom']) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($homePfTemplates)): ?>
        <div class="cv-showcase fade-up" id="nos-modeles-portfolio">
            <div class="cv-showcase-head">
                <div class="cv-showcase-eyebrow">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/></svg>
                    Nos modèles de portfolio
                </div>
                <h2 class="cv-showcase-title">Quel portfolio allez-vous créer&nbsp;?</h2>
                <p class="cv-showcase-sub">Des designs élégants pour présenter vos projets et vos services. Cliquez sur un modèle pour voir un aperçu en direct.</p>
            </div>

            <div class="tpl-grid">
                <?php foreach ($homePfTemplates as $tpl):
                    $tplPalette = homePfPalette($tpl['file_path'] ?? '');
                    $tplSlug = basename($tpl['file_path'] ?? '', '.php') ?: 'marron';
                    $tplDataJson = htmlspecialchars(json_encode([
                        'name' => $tpl['nom'],
                        'url'  => BASE_PATH . '/template/' . rawurlencode($tplSlug) . '/demo',
                    ], JSON_UNESCAPED_UNICODE), ENT_QUOTES);
                ?>
                <div class="tpl-card" data-tpl="<?= $tplDataJson ?>" onclick="openHomePfPreview(this)">
                    <div class="tpl-thumb" style="background:<?= htmlspecialchars($tplPalette['heroBg']) ?>">
                        <div class="tpl-mock-header">
                            <div class="tpl-mock-avatar"></div>
                            <div class="tpl-mock-line wide"></div>
                            <div class="tpl-mock-line med"></div>
                        </div>
                        <div class="tpl-mock-body">
                            <div class="tpl-mock-section">
                                <div class="tpl-mock-stitle" style="background:<?= htmlspecialchars($tplPalette['primary']) ?>"></div>
                                <div class="tpl-mock-line full"></div>
                                <div class="tpl-mock-line dark-med"></div>
                            </div>
                            <div class="tpl-mock-section">
                                <div class="tpl-mock-stitle" style="background:<?= htmlspecialchars($tplPalette['primary']) ?>"></div>
                                <div class="tpl-mock-line full"></div>
                                <div class="tpl-mock-line dark-med"></div>
                            </div>
                        </div>
                        <div class="tpl-card-zoom">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/></svg>
                            <span>Voir le portfolio</span>
                        </div>
                    </div>
                    <div class="tpl-card-footer"><?= htmlspecialchars($tpl['nom']) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php if (!empty($homeJobs)): ?>
<!-- ═════════ OFFRES D'EMPLOI ═════════ -->
<section class="home-jobs" id="offres-emploi">
    <div class="container">
        <div class="home-jobs-head">
            <div>
                <div class="section-label">Offres d'emploi</div>
                <h2 class="section-title">Les dernières offres disponibles</h2>
                <p>Crée ton CV ou ton portfolio : les offres qui te correspondent te sont proposées automatiquement.</p>
            </div>
            <a href="<?= BASE_PATH ?>/utilisateur/offres-emploi" class="btn btn-outline">Voir toutes les offres →</a>
        </div>
        <?php
        // Présentation d'une carte : catégorie, date, intitulé, employeur (un nom de domaine devient « via … »), lieu, contrat.
        $__hjAgo = static function (array $j): string {
            $t = strtotime((string) ($j['date_publication'] ?: $j['created_at']));
            if (! $t) { return ''; }
            $d = (int) floor((time() - $t) / 86400);
            return $d <= 0 ? "Aujourd'hui" : ($d === 1 ? 'Hier' : ($d < 30 ? 'Il y a ' . $d . ' jours' : date('d/m/Y', $t)));
        };
        $__hjCat = ['emploi' => 'Emploi', 'stage' => 'Stage', 'bourse' => 'Bourse'];
        $__hjPin = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0114 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>';
        ?>
        <div class="home-jobs-car">
            <button type="button" class="home-jobs-nav home-jobs-nav--prev" aria-label="Offres précédentes" hidden><svg viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6"/></svg></button>
            <div class="home-jobs-track" id="homeJobsTrack" tabindex="0" aria-label="Dernières offres (faire défiler)">
            <?php
            $__hjColors = ['#8bc34a', '#f59e0b', '#173dff', '#ec4899', '#14b8a6', '#ef4444', '#0ea5e9'];
            $__hjDoc = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/></svg>';
            $__hjClock = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>';
            foreach ($homeJobs as $hj):
                $__emp = trim((string) $hj['employeur']);
                $__isDom = (bool) preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+$/i', $__emp);
                $__cat = $hj['categorie'] ?? 'emploi';
                $__href = BASE_PATH . '/utilisateur/offres-emploi#oj-' . (int) $hj['id'];
                $__ini = mb_strtoupper(mb_substr($__emp !== '' ? $__emp : (string) $hj['titre'], 0, 1));
                $__col = $__hjColors[(ord($__ini) ?: 0) % count($__hjColors)];
                $__res = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($hj['description'] ?? ''))) ?? '');
                $__res = mb_strlen($__res) > 220 ? rtrim(mb_substr($__res, 0, 220)) . '…' : $__res;
                $__logo = (string) ($hj['logo'] ?? '');
            ?>
            <article class="home-job">
                <?php if ($__logo !== '' && str_starts_with($__logo, 'https://')): ?>
                <span class="home-job-logo" data-l="<?= htmlspecialchars($__ini) ?>" data-c="<?= $__col ?>"><img src="<?= htmlspecialchars($__logo) ?>" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="var p=this.parentNode;p.style.background=p.getAttribute('data-c');p.textContent=p.getAttribute('data-l')"></span>
                <?php else: ?>
                <span class="home-job-logo" style="background:<?= $__col ?>" aria-hidden="true"><?= htmlspecialchars($__ini) ?></span>
                <?php endif; ?>
                <div class="home-job-c">
                    <div class="home-job-top"><span class="home-job-cat is-<?= htmlspecialchars($__cat) ?>"><?= htmlspecialchars($__hjCat[$__cat] ?? 'Emploi') ?></span></div>
                    <h3><a href="<?= htmlspecialchars($__href) ?>"><?= htmlspecialchars($hj['titre']) ?></a></h3>
                    <?php if ($__emp !== ''): ?><p class="home-job-emp"><?= $__isDom ? 'via ' : '' ?><?= htmlspecialchars($__emp) ?></p><?php endif; ?>
                    <?php if ($__res !== ''): ?><p class="home-job-res"><?= htmlspecialchars($__res) ?></p><?php endif; ?>
                    <div class="home-job-meta">
                        <?php if ($hj['lieu']): ?><span><?= $__hjPin ?><?= htmlspecialchars($hj['lieu']) ?></span><?php endif; ?>
                        <?php if ($hj['type_contrat']): ?><span><?= $__hjDoc ?><?= htmlspecialchars($hj['type_contrat']) ?></span><?php endif; ?>
                        <?php if ($hj['teletravail']): ?><span>Télétravail</span><?php endif; ?>
                        <span><?= $__hjClock ?><?= htmlspecialchars($__hjAgo($hj)) ?></span>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
            </div>
            <button type="button" class="home-jobs-nav home-jobs-nav--next" aria-label="Offres suivantes"><svg viewBox="0 0 24 24"><path d="M9 18l6-6-6-6"/></svg></button>
        </div>
    </div>
<script>
/* Carrousel des offres : flèches = une carte de plus ; elles se masquent aux extrémités. Le défilement au doigt et à la molette reste natif. */
(function () {
  var t = document.getElementById('homeJobsTrack'); if (!t) { return; }
  var car = t.parentNode, prev = car.querySelector('.home-jobs-nav--prev'), next = car.querySelector('.home-jobs-nav--next');
  function step() { var c = t.querySelector('.home-job'); return c ? c.getBoundingClientRect().width + 16 : 300; }
  function sync() { prev.hidden = t.scrollLeft < 8; next.hidden = t.scrollLeft + t.clientWidth >= t.scrollWidth - 8; }
  prev.addEventListener('click', function () { t.scrollBy({ left: -step(), behavior: 'smooth' }); });
  next.addEventListener('click', function () { t.scrollBy({ left: step(), behavior: 'smooth' }); });
  t.addEventListener('scroll', sync, { passive: true }); window.addEventListener('resize', sync); sync();
})();
</script></section>
<?php endif; ?>

<!-- Pop-up d'aperçu partagée (modèles CV & portfolio) -->
<div class="home-tpl-modal-overlay" id="homeTplModalOverlay">
    <div class="home-tpl-modal">
        <div class="home-tpl-modal-head">
            <div class="home-tpl-modal-title" id="homeTplModalTitle">Aperçu du modèle</div>
            <div class="home-tpl-modal-actions">
                <a href="#" target="_blank" id="homeTplModalNewTab">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                    <span>Nouvel onglet</span>
                </a>
                <button type="button" onclick="closeHomeTplPreview()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    <span>Fermer</span>
                </button>
            </div>
        </div>
        <div class="home-tpl-modal-body">
            <div class="home-tpl-modal-loading" id="homeTplModalLoading">
                <div class="spin"></div>
                Chargement de l'aperçu…
            </div>
            <iframe id="homeTplModalIframe" src="" onload="homeTplModalIframeLoaded(this)"></iframe>
        </div>
        <div class="home-tpl-modal-foot">
            <a href="<?= $registerUrl ?>" id="homeTplModalCta">Créer le mien gratuitement →</a>
        </div>
    </div>
</div>

<!-- ============================================================
     PORTFOLIOS RÉCENTS — vrais portfolios publiés par des membres
============================================================ -->
<?php if (!empty($homeRealPortfolios)): ?>
<section style="padding:16px 0 40px;">
  <div class="container">
    <div class="cv-showcase-head">
        <div class="cv-showcase-eyebrow">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg>
            Communauté
        </div>
        <h2 class="cv-showcase-title">Ils ont déjà créé le leur</h2>
        <p class="cv-showcase-sub">Un aperçu de vrais portfolios publiés par des membres de la plateforme.</p>
    </div>
    <div class="pf-real-carousel">
        <?php if (count($homeRealPortfolios) > 1): ?>
        <button type="button" class="pf-real-arrow prev" onclick="scrollHomeRealPortfolios(-1)" aria-label="Précédent">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
        </button>
        <button type="button" class="pf-real-arrow next" onclick="scrollHomeRealPortfolios(1)" aria-label="Suivant">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
        </button>
        <?php endif; ?>
        <div class="pf-real-track" id="pfRealTrack">
            <?php foreach ($homeRealPortfolios as $rp):
                $rpFullname = trim(($rp['prenom'] ?? '') . ' ' . ($rp['nom'] ?? ''));
                $rpInitials = strtoupper(mb_substr($rp['prenom'] ?? 'P', 0, 1) . mb_substr($rp['nom'] ?? 'H', 0, 1));
                $rpPalette  = homePfPalette($rp['template_file'] ?? '');
                $rpPhotoUrl = '';
                if (!empty($rp['photo_path']) && file_exists(ph_public_file($rp['photo_path']))) {
                    $rpPhotoUrl = BASE_PATH . '/' . $rp['photo_path'];
                }
                $rpDataJson = htmlspecialchars(json_encode([
                    'name' => $rpFullname ?: 'Portfolio',
                    'url'  => BASE_PATH . '/portfolio/' . rawurlencode($rp['slug']),
                ], JSON_UNESCAPED_UNICODE), ENT_QUOTES);
            ?>
            <div class="pf-real-card" data-pf="<?= $rpDataJson ?>" onclick="openHomeRealPortfolio(this)">
                <div class="pf-real-hero" style="background:<?= htmlspecialchars($rpPalette['heroBg']) ?>">
                    <div class="pf-real-avatar">
                        <?php if ($rpPhotoUrl): ?>
                        <img src="<?= htmlspecialchars($rpPhotoUrl) ?>" alt="" loading="lazy">
                        <?php else: ?>
                        <?= htmlspecialchars($rpInitials) ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="pf-real-body">
                    <div class="pf-real-name"><?= htmlspecialchars($rpFullname ?: 'Membre ' . (defined('APP_NAME') ? APP_NAME : 'PortfolioHub')) ?></div>
                    <div class="pf-real-titre"><?= htmlspecialchars($rp['titre'] ?: 'Portfolio professionnel') ?></div>
                    <?php if (!empty($rp['localisation'])): ?>
                    <div class="pf-real-loc">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        <?= htmlspecialchars($rp['localisation']) ?>
                    </div>
                    <?php endif; ?>
                    <button type="button" class="pf-real-btn" onclick="event.stopPropagation(); openHomeRealPortfolio(this.closest('.pf-real-card'))">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        Voir
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
  </div>
</section>
<?php endif; ?>

<section id="tarifs">
    <div class="container">
        <div class="text-center fade-up">
            <p class="section-label">Tarifs</p>
            <h2 class="section-title">Simple, transparent, sans surprise</h2>
            <p class="section-sub">Commencez gratuitement. Passez à un plan supérieur quand vous êtes prêt. Tous les prix sont en <strong>Franc CFA (FCFA)</strong>.</p>
        </div>

        <!-- Explication claire : comment fonctionne le paiement -->
        <div class="fade-up" style="max-width:900px;margin:36px auto 40px;">
          <div class="text-center" style="margin-bottom:24px;">
            <h3 style="font-family:'Instrument Serif',Georgia,serif;font-size:1.5rem;margin-bottom:8px;">Comment ça fonctionne, concrètement ?</h3>
            <p style="font-size:.9rem;color:var(--text-muted);max-width:640px;margin:0 auto;line-height:1.7;">Deux façons d'utiliser <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?> selon votre situation — à vous de choisir celle qui vous économise le plus.</p>
          </div>

          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;">

            <!-- Cas 1 : besoin ponctuel -->
            <div style="background:#fff;border:1.5px solid var(--border);border-radius:var(--radius-lg);padding:28px 26px;">
              <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(109,40,217,.08);color:var(--accent);border-radius:50px;padding:5px 14px;font-size:.72rem;font-weight:600;text-transform:uppercase;letter-spacing:.05em;margin-bottom:16px;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg>
                Besoin ponctuel
              </div>
              <h4 style="font-size:1.05rem;font-weight:600;margin-bottom:14px;">Vous voulez juste votre portfolio ou votre CV</h4>
              <p style="font-size:.85rem;color:var(--text-muted);line-height:1.7;margin-bottom:18px;">Vous venez une fois pour créer votre vitrine ou votre CV. Vous payez une seule fois les frais de création, et c'est à vous pour toujours :</p>
              <ol style="font-size:.85rem;color:var(--text);line-height:2;padding-left:20px;margin:0;">
                <li>Vous créez votre compte</li>
                <li>Vous remplissez le formulaire</li>
                <li>Vous choisissez un modèle</li>
                <li>Vous cliquez sur « Enregistrer »</li>
                <li>Vous payez (une seule fois)</li>
                <li>Vous recevez votre lien — modifiable et téléchargeable à tout moment</li>
              </ol>
            </div>

            <!-- Cas 2 : freelances / usage répété -->
            <div style="background:var(--dark);border-radius:var(--radius-lg);padding:28px 26px;position:relative;overflow:hidden;">
              <div style="position:absolute;top:-60px;right:-60px;width:220px;height:220px;background:radial-gradient(circle,rgba(109,40,217,.3) 0%,transparent 70%);pointer-events:none;"></div>
              <div style="position:relative;z-index:1;">
                <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(255,255,255,.1);color:#a78bfa;border-radius:50px;padding:5px 14px;font-size:.72rem;font-weight:600;text-transform:uppercase;letter-spacing:.05em;margin-bottom:16px;">
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
                  Vous êtes freelance
                </div>
                <h4 style="font-size:1.05rem;font-weight:600;color:#fff;margin-bottom:14px;">Vous créez des portfolios ou CV pour d'autres personnes</h4>
                <p style="font-size:.85rem;color:rgba(255,255,255,.6);line-height:1.7;margin-bottom:18px;">Si vous travaillez pour plusieurs clients, payer à chaque nouvelle création revient cher à la longue. C'est pour ça qu'on a créé <strong style="color:#fff;">5 formules d'abonnement</strong> :</p>
                <ul style="font-size:.85rem;color:rgba(255,255,255,.85);line-height:2;padding-left:20px;margin:0 0 16px;">
                  <li>Vous choisissez une formule et vous payez une seule fois, à la période choisie</li>
                  <li>Pendant toute la durée de l'abonnement, chaque nouveau portfolio se crée <strong style="color:#a78bfa;">sans repayer</strong></li>
                  <li>Vous cliquez simplement sur « Créer », vous remplissez, vous publiez — c'est tout</li>
                </ul>
                <p style="font-size:.8rem;color:#a78bfa;font-weight:600;margin:0;">→ Beaucoup plus économique si vous créez régulièrement pour vos clients.</p>
              </div>
            </div>

          </div>
        </div>

        <!-- Note CV PDF -->
        <div class="fade-up" style="background:rgba(251,191,36,.08);border:1px solid rgba(251,191,36,.25);border-radius:var(--radius);padding:16px 20px;display:flex;align-items:flex-start;gap:14px;margin-bottom:32px;margin-top:32px;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2" style="flex-shrink:0;margin-top:2px;"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="13" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
          <p style="font-size:.85rem;color:#92400e;line-height:1.6;margin:0;"><strong>CV téléchargeable en PDF + lien permanent :</strong> votre CV est accessible depuis un lien unique à tout moment. Si vous perdez votre fichier PDF, retéléchargez-le en un clic depuis votre lien. Vous pouvez aussi le modifier à tout moment sans recommencer depuis zéro.</p>
        </div>

        <?php if (empty($pricing)): ?>
            <div class="pricing-empty fade-up">
                <p>Les plans tarifaires seront bientôt disponibles. Revenez vite !</p>
            </div>
        <?php else: ?>
        <div class="pricing-grid count-<?= (int)$count ?>">
            <?php foreach ($pricing as $i => $plan):
                $isPopular    = ($i === $popularIndex);
                $isFree       = (float)$plan['prix'] === 0.0;
                $isPaid       = !$isFree;
                $durée        = (int)$plan['duree_jours'];
                $maxPortfolio = (int)$plan['nombre_portfolios_max'];
                $prixCreation = (float)$plan['prix_creation_portfolio'];
                $prixCv       = isset($plan['prix_creation_cv']) ? (float)$plan['prix_creation_cv'] : 500.0;
                $devise       = htmlspecialchars($plan['devise']);

                $feats = [];
                $rawDesc = trim($plan['description'] ?? '');
                if (!empty($rawDesc)) {
                    // Chaque ligne de la description = un point de la liste
                    foreach (explode("\n", $rawDesc) as $line) {
                        $line = trim($line);
                        if ($line !== '') $feats[] = $line;
                    }
                }
                // Fallback si description vide : infos issues des colonnes DB
                if (empty($feats)) {
                    if ($maxPortfolio === 0) $feats[] = 'Portfolios illimités';
                    else                     $feats[] = $maxPortfolio . ' portfolio' . ($maxPortfolio > 1 ? 's' : '');
                    if ($durée === 0)         $feats[] = 'Durée illimitée';
                    else                      $feats[] = $durée . ' jours d\'accès';
                }

                $ctaUrl   = $isLoggedIn
                    ? BASE_PATH . '/utilisateur/paiement/' . $plan['id']
                    : $registerUrl . '?plan=' . $plan['id'];
                $ctaLabel = $isFree ? 'Commencer gratuitement' : ($isPopular ? 'Essayer maintenant' : 'Choisir ce plan');
            ?>
            <div class="price-card <?= $isPopular ? 'popular' : '' ?> fade-up" style="transition-delay:<?= $i * 0.1 ?>s">
                <?php if ($isPopular): ?><div class="popular-badge" style="display:inline-flex;align-items:center;gap:5px;"><svg viewBox="0 0 24 24" fill="currentColor" width="10" height="10"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg> Le plus populaire</div><?php endif; ?>

                <div class="price-name"><?= htmlspecialchars($plan['nom']) ?></div>

                <div class="price-value">
                    <?php if ($isFree): ?>
                        <span class="price-amount" style="font-size:2rem;">Gratuit</span>
                    <?php else: ?>
                        <span class="price-currency"><?= $devise ?></span>
                        <span class="price-amount"><?= number_format((float)$plan['prix'], 0, ',', ' ') ?></span>
                    <?php endif; ?>
                </div>

                <div class="price-period">
                    <?php
                    if ($isFree)          echo 'pour toujours';
                    elseif ($durée === 0)  echo 'durée illimitée';
                    elseif ($durée === 30) echo 'par mois';
                    elseif ($durée === 365)echo 'par an';
                    else                   echo 'pour ' . $durée . ' jours';
                    ?>
                </div>

                <?php if (!empty($plan['description'])): ?>
                    <div style="font-size:.82rem;color:var(--text-muted);margin-bottom:16px;line-height:1.5;"><?= htmlspecialchars($plan['description']) ?></div>
                <?php endif; ?>

                <!-- Prix de création du portfolio -->
                <div class="price-creation-badge">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg>
                    <?php if ($isPaid || $prixCreation === 0.0): ?>
                        Création portfolio : <strong>Gratuite</strong>
                    <?php else: ?>
                        Création portfolio : <strong><?= number_format($prixCreation, 0, ',', ' ') ?> <?= $devise ?></strong>
                    <?php endif; ?>
                </div>

                <!-- Prix de création du CV -->
                <div class="price-creation-badge" style="margin-top:6px;background:rgba(251,191,36,.1);border-color:rgba(251,191,36,.3);color:#92400e;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/></svg>
                    <?php if ($isPaid): ?>
                        Création CV : <strong>Gratuite</strong>
                    <?php else: ?>
                        Création CV : <strong><?= number_format($prixCv, 0, ',', ' ') ?> <?= $devise ?></strong>
                    <?php endif; ?>
                </div>

                <div class="price-divider"></div>
                <ul class="price-features">
                    <?php foreach ($feats as $feat): ?>
                    <li><strong><?= htmlspecialchars($feat) ?></strong></li>
                    <?php endforeach; ?>
                </ul>
                <a href="<?= $ctaUrl ?>" class="btn <?= $isPopular ? 'btn-primary' : 'btn-outline' ?>"><?= $ctaLabel ?></a>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>



<!-- ============================================================
     AVANTAGES CLÉS — Mobile + Hébergement
============================================================ -->
<section style="padding:56px 0;background:var(--bg);">
  <div class="container">
    <div class="text-center fade-up" style="margin-bottom:40px;">
      <p class="section-label">Nos différences fondamentales</p>
      <h2 class="section-title">Conçu pour <em>vous</em>,<br>pas pour les experts</h2>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;">

      <!-- Mobile -->
      <div class="fade-up" style="background:#fff;border:1.5px solid rgba(109,40,217,.18);border-radius:var(--radius-lg);padding:28px;position:relative;overflow:hidden;">
        <div style="position:absolute;top:0;left:0;right:0;height:4px;background:#1230d6;"></div>
        <div style="width:48px;height:48px;background:rgba(109,40,217,.1);border-radius:14px;display:flex;align-items:center;justify-content:center;margin-bottom:16px;">
          <svg viewBox="0 0 24 24" fill="none" stroke="#1230d6" stroke-width="2" width="24" height="24"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
        </div>
        <h3 style="font-size:1.05rem;font-weight:600;margin-bottom:10px;">Créez depuis votre téléphone</h3>
        <p style="font-size:.87rem;color:var(--text-muted);line-height:1.7;margin-bottom:16px;">Pas d'ordinateur ? Pas de problème. Notre plateforme est entièrement optimisée pour mobile. Créez votre site professionnel et votre CV directement depuis votre smartphone — en quelques minutes, n'importe où.</p>
        <div style="background:rgba(109,40,217,.06);border-radius:10px;padding:12px 16px;border:1px solid rgba(109,40,217,.12);">
          <p style="font-size:.78rem;color:#1230d6;font-weight:600;margin:0;display:flex;align-items:center;gap:6px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="20 6 9 17 4 12"/></svg>
            Contrairement aux autres solutions — impossibles à vraiment utiliser sur téléphone.
          </p>
        </div>
      </div>

      <!-- Zéro hébergement -->
      <div class="fade-up" style="background:#fff;border:1.5px solid rgba(5,150,105,.18);border-radius:var(--radius-lg);padding:28px;position:relative;overflow:hidden;transition-delay:.1s;">
        <div style="position:absolute;top:0;left:0;right:0;height:4px;background:#059669;"></div>
        <div style="width:48px;height:48px;background:rgba(5,150,105,.1);border-radius:14px;display:flex;align-items:center;justify-content:center;margin-bottom:16px;">
          <svg viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2" width="24" height="24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        </div>
        <h3 style="font-size:1.05rem;font-weight:600;margin-bottom:10px;">Zéro abonnement d'hébergement</h3>
        <p style="font-size:.87rem;color:var(--text-muted);line-height:1.7;margin-bottom:16px;">Avec les autres outils, vous payez chaque année un abonnement d'hébergement — même quand votre site ne vous rapporte rien encore. C'est de l'argent perdu, surtout quand vous débutez. Chez nous : votre site est hébergé, sécurisé et en ligne sans frais cachés.</p>
        <div style="background:rgba(5,150,105,.06);border-radius:10px;padding:12px 16px;border:1px solid rgba(5,150,105,.12);">
          <p style="font-size:.78rem;color:#059669;font-weight:600;margin:0;display:flex;align-items:center;gap:6px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="20 6 9 17 4 12"/></svg>
            Pas d'abonnement annuel perdu. Vous payez uniquement quand vous souhaitez des fonctionnalités avancées.
          </p>
        </div>
      </div>

      <!-- Site + CV en un seul endroit -->
      <div class="fade-up" style="background:#fff;border:1.5px solid rgba(234,88,12,.18);border-radius:var(--radius-lg);padding:28px;position:relative;overflow:hidden;transition-delay:.2s;">
        <div style="position:absolute;top:0;left:0;right:0;height:4px;background:#EA580C;"></div>
        <div style="width:48px;height:48px;background:rgba(234,88,12,.1);border-radius:14px;display:flex;align-items:center;justify-content:center;margin-bottom:16px;">
          <svg viewBox="0 0 24 24" fill="none" stroke="#EA580C" stroke-width="2" width="24" height="24"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
        </div>
        <h3 style="font-size:1.05rem;font-weight:600;margin-bottom:10px;">Site pro + CV en un seul outil</h3>
        <p style="font-size:.87rem;color:var(--text-muted);line-height:1.7;margin-bottom:16px;">Créez votre site vitrine pour attirer des clients ET votre CV professionnel téléchargeable en PDF — depuis la même plateforme. Un lien unique à partager, une seule interface à maîtriser. Deux outils puissants, zéro complexité.</p>
        <div style="background:rgba(234,88,12,.06);border-radius:10px;padding:12px 16px;border:1px solid rgba(234,88,12,.12);">
          <p style="font-size:.78rem;color:#EA580C;font-weight:600;margin:0;display:flex;align-items:center;gap:6px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="20 6 9 17 4 12"/></svg>
            Si vous perdez votre CV PDF, votre lien permanent vous permet de le re-télécharger à tout moment.
          </p>
        </div>
      </div>

    </div>
  </div>
</section>

<!-- ============================================================
     TUNNEL DE VENTE — Problèmes concrets → Solution
============================================================ -->
<section style="padding:72px 0;background:var(--bg);">
  <div class="container">
    <div class="text-center fade-up" style="margin-bottom:56px;">
      <p class="section-label">Pourquoi vous en avez besoin</p>
      <h2 class="section-title">Vous perdez des clients<br><em>chaque jour sans le savoir</em></h2>
      <p class="section-sub">Sans site pro, chaque prospect qui vous découvre repart bredouille. Voici la réalité cruelle — et comment <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?> la règle en 5 minutes.</p>
    </div>

    <!-- Bloc problème immersif -->
    <div class="fade-up" style="background:#fff;border:1.5px solid rgba(239,68,68,.15);border-radius:var(--radius-lg);padding:40px;margin-bottom:48px;position:relative;overflow:hidden;">
      <div style="position:absolute;top:0;left:0;right:0;height:4px;background:#ef4444;"></div>
        <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(248,113,113,.1);border:1px solid rgba(248,113,113,.2);border-radius:50px;padding:5px 14px;margin-bottom:20px;">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <span style="font-size:.72rem;font-weight:600;color:#ef4444;letter-spacing:.05em;">LE PROBLÈME RÉEL</span>
      </div>
      <h3 style="font-size:1.3rem;font-weight:600;margin-bottom:20px;line-height:1.35;max-width:700px;">Vous êtes coach, copywriter, trader, e-commerçant…<br>Mais <span style="color:#ef4444;">vos prospects ne savent même pas ce que vous vendez</span></h3>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:20px;">
        <div style="background:rgba(254,242,242,.6);border-radius:12px;padding:20px;border:1px solid rgba(239,68,68,.1);">
          <div style="width:36px;height:36px;background:rgba(239,68,68,.1);border-radius:10px;display:flex;align-items:center;justify-content:center;margin-bottom:10px;"><svg viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2" width="18" height="18"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg></div>
          <p style="font-size:.88rem;color:#7f1d1d;line-height:1.7;"><strong>Vous envoyez votre catalogue à chaque nouveau contact.</strong> WhatsApp, DM, email… Vous répétez la même présentation des dizaines de fois par semaine. C'est épuisant et vous perdez un temps précieux.</p>
        </div>
        <div style="background:rgba(254,242,242,.6);border-radius:12px;padding:20px;border:1px solid rgba(239,68,68,.1);">
          <div style="width:36px;height:36px;background:rgba(239,68,68,.1);border-radius:10px;display:flex;align-items:center;justify-content:center;margin-bottom:10px;"><svg viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2" width="18" height="18"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg></div>
          <p style="font-size:.88rem;color:#7f1d1d;line-height:1.7;"><strong>Vos réseaux sociaux ne suffisent pas.</strong> Quelqu'un vous trouve sur Instagram ou TikTok — il doit parcourir des centaines de publications pour comprendre ce que vous faites. 90% abandonnent avant de vous contacter.</p>
        </div>
        <div style="background:rgba(254,242,242,.6);border-radius:12px;padding:20px;border:1px solid rgba(239,68,68,.1);">
          <div style="width:36px;height:36px;background:rgba(239,68,68,.1);border-radius:10px;display:flex;align-items:center;justify-content:center;margin-bottom:10px;"><svg viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2" width="18" height="18"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 100 7h5a3.5 3.5 0 110 7H6"/></svg></div>
          <p style="font-size:.88rem;color:#7f1d1d;line-height:1.7;"><strong>Les autres solutions sont trop compliquées.</strong> Il faut gérer l'hébergement, le design, les mises à jour, la sécurité… Des heures perdues, de l'argent gaspillé, pour un résultat souvent médiocre.</p>
        </div>
        <div style="background:rgba(254,242,242,.6);border-radius:12px;padding:20px;border:1px solid rgba(239,68,68,.1);">
          <div style="width:36px;height:36px;background:rgba(239,68,68,.1);border-radius:10px;display:flex;align-items:center;justify-content:center;margin-bottom:10px;"><svg viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2" width="18" height="18"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg></div>
          <p style="font-size:.88rem;color:#7f1d1d;line-height:1.7;"><strong>Des formulaires interminables à remplir.</strong> Même quand vous essayez un outil, vous abandonnez à mi-chemin. Trop de champs, trop de paramètres. Votre site n'est jamais terminé.</p>
        </div>
      </div>
      <div style="margin-top:24px;padding:18px 24px;background:rgba(239,68,68,.06);border-radius:12px;border-left:4px solid #ef4444;">
        <p style="font-size:.95rem;font-weight:600;color:#991b1b;line-height:1.6;display:flex;align-items:flex-start;gap:10px;">
          <svg viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2.5" width="18" height="18" style="flex-shrink:0;margin-top:2px;"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
          Sans vitrine professionnelle, chaque jour vous perdez des prospects qualifiés qui repartent chez vos concurrents — ceux qui ont eu la bonne idée de créer leur site.</p>
      </div>
    </div>

    <!-- La solution PortfolioHub -->
    <div class="fade-up tunnel-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:32px;align-items:start;margin-bottom:64px;">
      <div style="background:rgba(109,40,217,.06);border:1.5px solid rgba(109,40,217,.25);border-radius:var(--radius-lg);padding:32px;position:relative;overflow:hidden;">
        <div style="position:absolute;top:0;left:0;right:0;height:4px;background:#1230d6;"></div>
        <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(109,40,217,.12);border:1px solid rgba(109,40,217,.25);border-radius:50px;padding:5px 14px;margin-bottom:16px;">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#1230d6" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
          <span style="font-size:.72rem;font-weight:600;color:#1230d6;letter-spacing:.05em;">VOTRE SITE EN 5 MINUTES</span>
        </div>
        <h3 style="font-size:1.15rem;font-weight:600;margin-bottom:14px;line-height:1.35;">Mettez votre lien en description de vos réseaux. C'est tout.</h3>
        <p style="font-size:.88rem;color:var(--text-muted);line-height:1.7;margin-bottom:18px;">Créez votre site sur <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?> : services, formations, réalisations, témoignages, réservation d'appel, chat direct. <strong>Votre site est déjà en ligne dès la création</strong> — pas d'hébergement à configurer, jamais.</p>
        <ul style="list-style:none;display:flex;flex-direction:column;gap:10px;">
          <?php foreach(['Épinglez votre lien sur tous vos réseaux', 'Fini d\'envoyer votre catalogue à la main', 'Vos clients réservent un appel directement', 'Vous suivez les visites en temps réel', 'Modifiez votre contenu en 2 clics'] as $item): ?>
          <li style="display:flex;align-items:center;gap:10px;font-size:.88rem;"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#1230d6" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg><?= $item ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div style="background:rgba(109,40,217,.06);border:1.5px solid rgba(109,40,217,.25);border-radius:var(--radius-lg);padding:32px;position:relative;overflow:hidden;">
        <div style="position:absolute;top:0;left:0;right:0;height:4px;background:#1230d6;"></div>
        <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(109,40,217,.12);border:1px solid rgba(109,40,217,.25);border-radius:50px;padding:5px 14px;margin-bottom:16px;">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#1230d6" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
          <span style="font-size:.72rem;font-weight:600;color:#1230d6;letter-spacing:.05em;">IA INTÉGRÉE</span>
        </div>
        <h3 style="font-size:1.15rem;font-weight:600;margin-bottom:14px;line-height:1.35;">Importez votre CV ou portfolio en PDF — l'IA remplit tout à votre place</h3>
        <p style="font-size:.88rem;color:var(--text-muted);line-height:1.7;margin-bottom:18px;">Vous avez déjà un CV, un portfolio, des documents texte ou des images ? <strong>Uploadez-les.</strong> Notre système intelligent extrait automatiquement toutes vos informations et remplit le formulaire. Vous n'avez plus qu'à vérifier et publier.</p>
        <div style="background:rgba(109,40,217,.08);border-radius:12px;padding:16px;border:1px dashed rgba(109,40,217,.3);">
          <p style="font-size:.82rem;color:var(--accent);font-weight:600;margin-bottom:8px;display:flex;align-items:center;gap:6px;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><rect x="3" y="11" width="18" height="10" rx="2"/><circle cx="12" cy="5" r="2"/><path d="M12 7v4"/></svg> Formats acceptés par l'IA :</p>
          <div style="display:flex;flex-wrap:wrap;gap:8px;">
            <?php foreach(['PDF','Images','Docs texte','Copier-coller'] as $fmt): ?>
            <span style="background:rgba(109,40,217,.12);color:#1230d6;font-size:.75rem;font-weight:600;padding:4px 12px;border-radius:50px;"><?= $fmt ?></span>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

    <!-- Grand différenciateur — dark block -->
    <div class="fade-up" style="background:var(--dark);border-radius:var(--radius-lg);padding:48px 40px;text-align:center;position:relative;overflow:hidden;">
      <div style="position:absolute;top:-80px;left:50%;transform:translateX(-50%);width:500px;height:500px;background:radial-gradient(circle,rgba(109,40,217,.25) 0%,transparent 70%);pointer-events:none;"></div>
      <p style="font-size:.72rem;font-weight:600;color:rgba(167,139,250,.8);letter-spacing:.1em;text-transform:uppercase;margin-bottom:16px;position:relative;z-index:1;">Ce qui nous rend uniques</p>
      <h2 style="font-family:'Instrument Serif',Georgia,serif;font-size:clamp(1.5rem,3.5vw,2.6rem);color:#fff;line-height:1.2;margin-bottom:20px;position:relative;z-index:1;">D'autres solutions existent.<br><em style="color:#a78bfa;">Alors pourquoi choisir <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?> ?</em></h2>
      <p style="color:rgba(255,255,255,.55);max-width:680px;margin:0 auto 36px;font-size:.95rem;line-height:1.75;position:relative;z-index:1;">La majorité des outils existants demandent un vrai <strong style="color:#fff;">sens du design</strong> : choisir les couleurs, créer des dégradés, disposer les éléments pour que ça paraisse professionnel. Ce n'est pas donné à tout le monde. Avec <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?>, <strong style="color:#a78bfa;">les modèles de design sont déjà là</strong>. Vous remplissez un formulaire — ou vous importez votre contenu par IA — et le rendu professionnel, c'est nous qui nous en occupons. Vous êtes le roi, pas l'esclave de votre outil.</p>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;max-width:720px;margin:0 auto;position:relative;z-index:1;">
        <?php foreach(['Design professionnel garanti','Zéro sens artistique requis','Importation IA en 1 clic','Modèles optimisés par des pros'] as $av): ?>
        <div style="display:flex;align-items:center;gap:10px;background:rgba(255,255,255,.06);border-radius:12px;padding:14px 16px;border:1px solid rgba(255,255,255,.08);">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#a78bfa" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
          <span style="font-size:.83rem;color:rgba(255,255,255,.8);font-weight:500;"><?= $av ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- ============================================================
     DARK STATEMENT — Marquee
============================================================ -->
<div class="section-dark-wrap">
    <div class="section-dark">
        <p class="statement-text">
            Votre site ne dort jamais.<br>
            Pendant que vous dormez, <span class="accent-word">il présente</span> vos services,
            <span class="accent-word">réserve</span> des appels,
            et <span class="accent-word">convertit</span> vos visiteurs en clients.
        </p>
        <div class="marquee-wrap">
            <p class="marquee-label">Utilisé par des professionnels de tous secteurs</p>
            <div class="marquee-track" id="marquee">
                <?php
                $sectors = [
                    ['icon' => 'activity',    'label' => 'Coach Sportif'],
                    ['icon' => 'pen-tool',    'label' => 'Copywriter'],
                    ['icon' => 'shopping-bag','label' => 'E-commerçant'],
                    ['icon' => 'trending-up', 'label' => 'Trader'],
                    ['icon' => 'camera',      'label' => 'Photographe'],
                    ['icon' => 'music',       'label' => 'Musicien'],
                    ['icon' => 'briefcase',   'label' => 'Consultant'],
                    ['icon' => 'book-open',   'label' => 'Formateur'],
                    ['icon' => 'home',        'label' => 'Agent Immo'],
                    ['icon' => 'film',        'label' => 'Motion Designer'],
                ];
                for ($i = 0; $i < 2; $i++):
                    foreach ($sectors as $s): ?>
                        <span class="marquee-item">
                            <i data-feather="<?= $s['icon'] ?>"></i>
                            <?= $s['label'] ?>
                        </span>
                    <?php endforeach;
                endfor; ?>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================
     HOW IT WORKS
============================================================ -->
<section id="comment">
    <div class="container">
        <div class="text-center fade-up">
            <p class="section-label">Comment ça marche</p>
            <h2 class="section-title">De zéro à professionnel<br><em>en moins de 5 minutes</em></h2>
            <p class="section-sub">Pas besoin d'un développeur. Pas besoin d'un designer. Juste vous, votre histoire, et <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?> qui fait le reste.</p>
        </div>
        <div class="steps-grid">
            <div class="step-card fade-up">
                <div class="step-number">01</div>
                <div class="step-icon"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>
                <h3>Créez votre compte en 30 secondes</h3>
                <p>Inscrivez-vous gratuitement. Choisissez un template qui vous ressemble. Commencez à raconter votre histoire.</p>
                <div class="step-visual">
                    <div class="mock-row"><div class="mock-dot"></div><div class="mock-lines"><div class="mock-bar w-80"></div><div class="mock-bar w-50"></div></div></div>
                    <div class="mock-bar accent"></div>
                </div>
            </div>
            <div class="step-card fade-up" style="transition-delay:.1s">
                <div class="step-number">02</div>
                <div class="step-icon"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/></svg></div>
                <h3>Personnalisez votre vitrine</h3>
                <p>Ajoutez vos projets, vos services, vos photos. L'éditeur est si simple que vous vous demanderez pourquoi vous avez attendu.</p>
                <div class="step-visual">
                    <div class="mock-bar w-70"></div>
                    <div class="mock-bar w-80" style="height:44px;border-radius:8px;margin-top:8px;background:rgba(109,40,217,.12);"></div>
                    <div class="mock-bar w-50" style="margin-top:8px;"></div>
                </div>
            </div>
            <div class="step-card fade-up" style="transition-delay:.2s">
                <div class="step-number">03</div>
                <div class="step-icon"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M18 15l-6-6-6 6"/><path d="M12 9v12"/><rect x="3" y="3" width="18" height="4" rx="1"/></svg></div>
                <h3>Publiez &amp; Attirez des clients</h3>
                <p>Un clic pour publier. Votre URL personnalisée est prête. Partagez-la et regardez les opportunités arriver.</p>
                <div class="step-visual">
                    <div class="mock-bar w-80" style="background:rgba(34,197,94,.25);height:6px;"></div>
                    <div style="margin-top:8px;display:flex;gap:6px;">
                        <div class="mock-bar" style="flex:1;height:28px;border-radius:6px;background:rgba(109,40,217,.15);margin:0;"></div>
                        <div class="mock-bar" style="width:28px;height:28px;border-radius:6px;background:rgba(109,40,217,.3);margin:0;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================
     SOCIAL BANNER — Réseau social
============================================================ -->
<section style="padding:40px 0 10px">
  <div class="container">
    <div class="fade-up" style="background:#12112a;border-radius:24px;padding:36px 40px;display:flex;align-items:center;justify-content:space-between;gap:24px;flex-wrap:wrap;position:relative;overflow:hidden">
      <!-- Déco arrière-plan -->
      <div style="position:absolute;top:-60px;right:-60px;width:260px;height:260px;background:radial-gradient(circle,rgba(109,40,217,.35) 0%,transparent 70%);pointer-events:none"></div>
      <div style="position:absolute;bottom:-40px;left:20%;width:180px;height:180px;background:radial-gradient(circle,rgba(23,61,255,.2) 0%,transparent 70%);pointer-events:none"></div>
      <div style="position:relative;z-index:1;flex:1;min-width:220px">
        <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(167,139,250,.15);border:1px solid rgba(167,139,250,.3);border-radius:50px;padding:5px 14px;margin-bottom:14px">
          <span style="width:7px;height:7px;border-radius:50%;background:#a78bfa;box-shadow:0 0 8px rgba(167,139,250,.8);display:inline-block"></span>
          <span style="font-size:.7rem;font-weight:600;color:#a78bfa;letter-spacing:.05em">NOUVEAU — RÉSEAU SOCIAL</span>
        </div>
        <h2 style="font-family:'Instrument Serif',Georgia,serif;font-size:1.6rem;font-weight:400;color:#fff;margin-bottom:8px;line-height:1.25">Une communauté de professionnels <em>à découvrir et à contacter</em></h2>
        <p style="font-size:.88rem;color:rgba(255,255,255,.55);line-height:1.65;max-width:520px">Chaque portfolio créé sur la plateforme rejoint une communauté ouverte à tous. Vous cherchez un CV bien rédigé, un portfolio soigné, ou simplement quelqu'un d'actif et compétent dans un domaine précis ? Parcourez les profils, repérez la bonne personne et contactez-la directement — sans même créer de compte.</p>
        <div class="social-cta-row" style="display:flex;gap:12px;margin-top:20px;flex-wrap:wrap">
          <a href="<?= BASE_PATH ?>/utilisateur/social" class="social-cta-btn" style="display:inline-flex;align-items:center;justify-content:center;gap:8px;background:#1230d6;color:#fff;padding:12px 22px;border-radius:50px;font-size:.85rem;font-weight:600;text-decoration:none;box-shadow:0 6px 20px rgba(109,40,217,.4);transition:all .25s">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
            Explorer le réseau social
          </a>
          <?php if (!$isLoggedIn): ?>
          <a href="<?= BASE_PATH ?>/register" class="social-cta-btn" style="display:inline-flex;align-items:center;justify-content:center;gap:8px;background:rgba(255,255,255,.1);color:rgba(255,255,255,.85);padding:12px 22px;border-radius:50px;font-size:.85rem;font-weight:600;text-decoration:none;border:1px solid rgba(255,255,255,.2);transition:all .25s">
            Créer mon compte
          </a>
          <?php endif; ?>
        </div>
      </div>
      <!-- Stats visuelles -->
      <div style="display:flex;gap:24px;position:relative;z-index:1;flex-shrink:0;flex-wrap:wrap">
        <div style="text-align:center;">
          <div style="width:44px;height:44px;background:rgba(167,139,250,.15);border-radius:12px;display:flex;align-items:center;justify-content:center;margin:0 auto 6px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="#a78bfa" stroke-width="2" width="20" height="20"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          </div>
          <div style="font-size:.65rem;color:rgba(255,255,255,.38);font-weight:600;text-transform:uppercase;letter-spacing:.07em;">Rechercher un profil</div>
        </div>
        <div style="text-align:center;">
          <div style="width:44px;height:44px;background:rgba(167,139,250,.15);border-radius:12px;display:flex;align-items:center;justify-content:center;margin:0 auto 6px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="#a78bfa" stroke-width="2" width="20" height="20"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg>
          </div>
          <div style="font-size:.65rem;color:rgba(255,255,255,.38);font-weight:600;text-transform:uppercase;letter-spacing:.07em;">Contacter direct</div>
        </div>
        <div style="text-align:center;">
          <div style="width:44px;height:44px;background:rgba(167,139,250,.15);border-radius:12px;display:flex;align-items:center;justify-content:center;margin:0 auto 6px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="#a78bfa" stroke-width="2" width="20" height="20"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>
          </div>
          <div style="font-size:.65rem;color:rgba(255,255,255,.38);font-weight:600;text-transform:uppercase;letter-spacing:.07em;">S'inspirer</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============================================================
     FEATURES
============================================================ -->
<section id="fonctionnalites">
    <div class="container">
        <div class="text-center fade-up">
            <p class="section-label">Ce que vous pouvez faire</p>
            <h2 class="section-title">Tout ce qu'il vous faut<br>pour dominer votre marché</h2>
            <p class="section-sub">Des outils pensés pour faire de vous un professionnel crédible dès le premier regard — que vous cherchiez un emploi, des clients, ou de la visibilité.</p>
        </div>
        <div class="features-grid">
            <?php foreach ($features as $i => $f): ?>
            <div class="feature-card fade-up" style="transition-delay:<?= $i * 0.07 ?>s">
                <div class="feature-icon <?= $f['color'] ?>"><i data-feather="<?= $f['icon'] ?>"></i></div>
                <h3><?= $f['title'] ?></h3>
                <p><?= $f['desc'] ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============================================================
     TESTIMONIALS
============================================================ -->
<section id="temoignages">
    <div class="container">
        <div class="text-center fade-up">
            <p class="section-label">Témoignages</p>
            <h2 class="section-title">Ce qu'en disent nos utilisateurs</h2>
            <p class="section-sub">Des milliers de créatifs et professionnels ont déjà transformé leur carrière avec <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?>.</p>
        </div>
        <div class="testimonials-grid">
            <?php foreach ($testimonials as $i => $t): ?>
            <div class="testi-card fade-up" style="transition-delay:<?= $i * 0.08 ?>s">
                <p class="testi-quote">"<?= $t['text'] ?>"</p>
                <div class="testi-author">
                    <div class="testi-avatar" style="background:<?= $t['color'] ?>"><?= $t['avatar'] ?></div>
                    <div>
                        <div class="testi-name"><?= $t['name'] ?></div>
                        <div class="testi-role"><?= $t['role'] ?></div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============================================================
     PRICING — depuis la table abonnements
============================================================ -->

<!-- ============================================================
<!-- ============================================================
     CTA
============================================================ -->
<section class="cta-section" style="padding-top:0;">
    <div class="cta-inner fade-up">
        <h2 class="cta-title">Chaque jour sans site pro,<br>c'est une opportunité <em>perdue</em></h2>
        <p class="cta-sub">Coach, copywriter, trader, e-commerçant… Rejoignez <?= $stats['users'] ?> professionnels qui ont arrêté d'envoyer leur catalogue à la main. Votre site se crée en 5 minutes. Vos clients le trouvent en 30 secondes. Le regret de ne pas l'avoir fait avant, lui, dure bien plus longtemps.</p>
        <div class="cta-actions">
            <a href="<?= $isLoggedIn ? $dashUrl : $registerUrl ?>" class="btn btn-primary btn-arrow" style="font-size:1rem;padding:14px 28px;">Je me lance maintenant — c'est gratuit →</a>
            <a href="#nos-modeles" class="btn" style="color:rgba(255,255,255,.55);border:1.5px solid rgba(255,255,255,.18);padding:14px 28px;font-size:1rem;display:inline-flex;align-items:center;gap:8px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                Voir les modèles
            </a>
        </div>
        <p class="cta-note" style="display:flex;align-items:center;justify-content:center;gap:8px;flex-wrap:wrap;">
          <span style="display:inline-flex;align-items:center;gap:4px;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="11" height="11"><polyline points="20 6 9 17 4 12"/></svg> Gratuit pour commencer</span>
          <span style="opacity:.4">·</span>
          <span style="display:inline-flex;align-items:center;gap:4px;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="11" height="11"><polyline points="20 6 9 17 4 12"/></svg> Sans carte bancaire</span>
          <span style="opacity:.4">·</span>
          <span style="display:inline-flex;align-items:center;gap:4px;"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="11" height="11"><polyline points="20 6 9 17 4 12"/></svg> Publié en 5 minutes</span>
        </p>
    </div>
</section>

<!-- ============================================================
     FOOTER
============================================================ -->
<footer>
    <div class="container">

        <div class="footer-top">

            <!-- Marque + réseaux sociaux -->
            <div class="footer-brand">
                <div class="footer-brand-logo">
                    <div class="nav-logo-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
                            <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
                        </svg>
                    </div>
                    <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?>
                </div>
                <p><?= htmlspecialchars($dynamicAppTagline ?? APP_TAGLINE) ?></p>
                <div class="footer-socials">
                    <a href="#" class="social-btn" aria-label="Twitter / X">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 3a10.9 10.9 0 01-3.14 1.53 4.48 4.48 0 00-7.86 3v1A10.66 10.66 0 013 4s-4 9 5 13a11.64 11.64 0 01-7 2c9 5 20 0 20-11.5a4.5 4.5 0 00-.08-.83A7.72 7.72 0 0023 3z"/></svg>
                    </a>
                    <a href="#" class="social-btn" aria-label="LinkedIn">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6zM2 9h4v12H2z"/><circle cx="4" cy="4" r="2"/></svg>
                    </a>
                    <a href="#" class="social-btn" aria-label="Instagram">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
                    </a>
                    <a href="#" class="social-btn" aria-label="GitHub">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 19c-5 1.5-5-2.5-7-3m14 6v-3.87a3.37 3.37 0 00-.94-2.61c3.14-.35 6.44-1.54 6.44-7A5.44 5.44 0 0020 4.77 5.07 5.07 0 0019.91 1S18.73.65 16 2.48a13.38 13.38 0 00-7 0C6.27.65 5.09 1 5.09 1A5.07 5.07 0 005 4.77a5.44 5.44 0 00-1.5 3.78c0 5.42 3.3 6.61 6.44 7A3.37 3.37 0 009 18.13V22"/></svg>
                    </a>
                    <a href="#" class="social-btn" aria-label="YouTube">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22.54 6.42a2.78 2.78 0 00-1.95-1.96C18.88 4 12 4 12 4s-6.88 0-8.59.46a2.78 2.78 0 00-1.95 1.96A29 29 0 001 12a29 29 0 00.46 5.58 2.78 2.78 0 001.95 1.96C5.12 20 12 20 12 20s6.88 0 8.59-.46a2.78 2.78 0 001.95-1.96A29 29 0 0023 12a29 29 0 00-.46-5.58z"/><polygon points="9.75 15.02 15.5 12 9.75 8.98 9.75 15.02"/></svg>
                    </a>
                </div>
            </div>

            <!-- Produit (avec liens vers les sections) -->
            <div class="footer-col">
                <h4>Produit</h4>
                <ul class="footer-links">
                    <li><a href="#fonctionnalites">Fonctionnalités</a></li>
                    <li><a href="#comment">Comment ça marche</a></li>
                    <li><a href="#tarifs">Tarifs</a></li>
                    <li><a href="#temoignages">Témoignages</a></li>
                    <li><a href="<?= $registerUrl ?>">Inscription</a></li>
                    <li><a href="<?= $loginUrl ?>">Connexion</a></li>
                </ul>
            </div>


            <!-- Entreprise -->
            <div class="footer-col">
                <h4>Entreprise</h4>
                <ul class="footer-links">
                    <li><a href="#a-propos">À propos</a></li>
                    <li><a href="<?= BASE_PATH ?>/support">Support</a></li>
                </ul>
            </div>
        </div>

        <!-- Barre de bas de page : légal + copyright -->
        <div class="footer-bottom">
            <div class="footer-legal">
                <a href="<?= BASE_PATH ?>/confidentialite">Politique de confidentialité</a>
                <span class="footer-legal-sep"></span>
                <a href="<?= BASE_PATH ?>/mentions-legales">Mentions légales</a>
                <span class="footer-legal-sep"></span>
                <a href="<?= BASE_PATH ?>/cgu">Conditions d'utilisation</a>
            </div>
            <p class="footer-copy">© <?= date('Y') ?> <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?>. Tous droits réservés.</p>
        </div>

    </div>
</footer>

<!-- ============================================================
     LIGHTBOX — agrandissement des images au clic (héro + CV)
============================================================ -->
<div class="img-lightbox" id="imgLightbox" onclick="lightboxBgClick(event)">
    <button type="button" class="img-lightbox-close" onclick="closeLightbox()" aria-label="Fermer">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
    </button>
    <button type="button" class="img-lightbox-arrow prev" onclick="event.stopPropagation(); lightboxMove(-1)" aria-label="Image précédente">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
    </button>
    <img class="img-lightbox-img" id="lightboxImg" src="" alt="Aperçu agrandi" onclick="event.stopPropagation()">
    <button type="button" class="img-lightbox-arrow next" onclick="event.stopPropagation(); lightboxMove(1)" aria-label="Image suivante">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
    </button>
    <div class="img-lightbox-counter" id="lightboxCounter"></div>
</div>

<script>
feather.replace({ 'stroke-width': 1.8 });

// ============================================================
// Synchronise la vraie hauteur du bandeau d'annonce avec la
// position du menu, pour qu'ils restent toujours collés même
// si le texte du bandeau s'enroule sur 2 lignes (mobile étroit).
// ============================================================
function syncAnnounceHeight() {
    const el = document.getElementById('topAnnounce');
    if (!el) return;
    document.documentElement.style.setProperty('--announce-h', el.offsetHeight + 'px');
}
syncAnnounceHeight();
window.addEventListener('resize', syncAnnounceHeight, { passive: true });
window.addEventListener('orientationchange', syncAnnounceHeight);
if (document.fonts && document.fonts.ready) { document.fonts.ready.then(syncAnnounceHeight); }

// Navbar scroll
const navbar = document.getElementById('navbar');
window.addEventListener('scroll', () => {
    navbar.classList.toggle('scrolled', window.scrollY > 20);
}, { passive: true });

// ============================================================
// Scrollspy — active le lien du menu (desktop + mobile)
// correspondant à la section actuellement visible à l'écran
// ============================================================
const spySectionIds = ['fonctionnalites', 'comment', 'tarifs', 'temoignages'];
const spySections = spySectionIds
    .map(id => document.getElementById(id))
    .filter(Boolean);

function setActiveNavLink(id) {
    document.querySelectorAll('.nav-links a[href^="#"], .mobile-menu a[href^="#"]').forEach(a => {
        a.classList.toggle('active', a.getAttribute('href') === '#' + id);
    });
}

if (spySections.length) {
    const spyObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) setActiveNavLink(entry.target.id);
        });
    }, { threshold: 0, rootMargin: '-45% 0px -50% 0px' });
    spySections.forEach(sec => spyObserver.observe(sec));
}

// ============================================================
// Carrousel manuel (navigation uniquement via flèches/points —
// pas de défilement automatique)
// ============================================================
function initManualCarousel(containerId, trackId) {
    const container = document.getElementById(containerId);
    const track      = document.getElementById(trackId);
    if (!container || !track) return null;

    let idx = 0;

    function slides() { return track.querySelectorAll(':scope > .hero-carousel-slide'); }
    function dots()   { return container.querySelectorAll('.hero-carousel-dot'); }

    function goTo(i) {
        const s = slides();
        if (!s.length) return;
        idx = (i + s.length) % s.length;
        s.forEach((el, k) => el.classList.toggle('active', k === idx));
        dots().forEach((el, k) => el.classList.toggle('active', k === idx));
    }
    function move(dir) { goTo(idx + dir); }

    return { goTo, move };
}

const heroCarouselApi = initManualCarousel('heroCarousel', 'heroCarouselTrack');
function heroCarouselGoTo(i) { if (heroCarouselApi) heroCarouselApi.goTo(i); }
function heroCarouselMove(dir) { if (heroCarouselApi) heroCarouselApi.move(dir); }

// ============================================================
// Pop-up d'aperçu des vrais modèles (CV & portfolio) — charge un
// aperçu en direct (données fictives) dans une iframe.
// ============================================================
function openHomeTplPreview(name, url, ctaLabel) {
    const overlay  = document.getElementById('homeTplModalOverlay');
    const iframe   = document.getElementById('homeTplModalIframe');
    const loading  = document.getElementById('homeTplModalLoading');
    const title    = document.getElementById('homeTplModalTitle');
    const newTab   = document.getElementById('homeTplModalNewTab');
    const cta      = document.getElementById('homeTplModalCta');

    title.textContent = 'Aperçu — ' + name;
    if (cta) cta.textContent = ctaLabel;
    loading.style.display = 'flex';
    iframe.src = '';
    // Réinitialiser toute mise à l'échelle d'un aperçu précédent
    iframe.style.transform = 'none';
    iframe.style.position = '';
    iframe.style.top = '';
    iframe.style.left = '';
    iframe.style.width = '100%';
    iframe.style.height = '100%';
    overlay.classList.add('open');
    document.body.style.overflow = 'hidden';

    setTimeout(() => {
        iframe.src = url;
        if (newTab) newTab.href = url;
    }, 60);
}
window.openHomeTplPreview = openHomeTplPreview;

// Une fois l'aperçu chargé : si le modèle est plus large que la pop-up
// (donc obligerait à scroller à droite pour tout voir), on le réduit
// automatiquement (zoom arrière) pour qu'il tienne entièrement dans le cadre.
function homeTplModalIframeLoaded(iframe) {
    const loading = document.getElementById('homeTplModalLoading');
    if (loading) loading.style.display = 'none';
    if (!iframe.src) return;

    try {
        const doc = iframe.contentDocument || iframe.contentWindow.document;
        const body = doc.body;
        const html = doc.documentElement;
        if (!body || !html) return;

        const contentWidth = Math.max(body.scrollWidth, html.scrollWidth);
        const frameWidth   = iframe.parentElement.clientWidth;
        const frameHeight  = iframe.parentElement.clientHeight;

        if (contentWidth > frameWidth + 4) {
            const scale = frameWidth / contentWidth;
            iframe.style.width = contentWidth + 'px';
            iframe.style.height = (frameHeight / scale) + 'px';
            iframe.style.transform = 'scale(' + scale + ')';
            iframe.style.transformOrigin = 'top left';
            iframe.style.position = 'absolute';
            iframe.style.top = '0';
            iframe.style.left = '0';
        }
    } catch (e) {
        // Contenu cross-origin ou non lisible : on laisse l'iframe telle quelle
    }
}
window.homeTplModalIframeLoaded = homeTplModalIframeLoaded;

function openHomeCvPreview(el) {
    const data = JSON.parse(el.dataset.tpl);
    openHomeTplPreview(data.name, data.url, 'Créer mon CV gratuitement →');
}
window.openHomeCvPreview = openHomeCvPreview;

function openHomePfPreview(el) {
    const data = JSON.parse(el.dataset.tpl);
    openHomeTplPreview(data.name, data.url, 'Créer mon portfolio gratuitement →');
}
window.openHomePfPreview = openHomePfPreview;

function closeHomeTplPreview() {
    const overlay = document.getElementById('homeTplModalOverlay');
    const iframe  = document.getElementById('homeTplModalIframe');
    overlay.classList.remove('open');
    iframe.src = '';
    iframe.style.transform = 'none';
    iframe.style.position = '';
    iframe.style.width = '100%';
    iframe.style.height = '100%';
    document.body.style.overflow = '';
}
window.closeHomeTplPreview = closeHomeTplPreview;

// ============================================================
// Carrousel "Ils ont déjà créé le leur" (vrais portfolios publiés)
// ============================================================
function openHomeRealPortfolio(el) {
    const data = JSON.parse(el.dataset.pf);
    openHomeTplPreview(data.name, data.url, 'Créer le mien gratuitement →');
}
window.openHomeRealPortfolio = openHomeRealPortfolio;

function scrollHomeRealPortfolios(dir) {
    const track = document.getElementById('pfRealTrack');
    if (!track) return;
    const card = track.querySelector('.pf-real-card');
    const step = card ? (card.getBoundingClientRect().width + 18) : 250;
    track.scrollBy({ left: dir * step, behavior: 'smooth' });
}
window.scrollHomeRealPortfolios = scrollHomeRealPortfolios;

// ============================================================
// LIGHTBOX — agrandissement des images (carrousel héro)
// ============================================================
const heroLightboxImages = <?= json_encode(array_map(fn($p) => BASE_PATH . '/' . $p, $heroCarouselImages)) ?>;

let lbImages = [];
let lbIndex  = 0;

function openLightbox(images, index) {
    if (!images || !images.length) return;
    lbImages = images;
    lbIndex  = index;
    updateLightboxImage();
    document.getElementById('imgLightbox').classList.add('open');
    document.body.style.overflow = 'hidden';
}
function updateLightboxImage() {
    const img = document.getElementById('lightboxImg');
    const counter = document.getElementById('lightboxCounter');
    // Réinitialise les limites pendant le chargement pour éviter un flash agrandi
    img.style.maxWidth = '88vw';
    img.style.maxHeight = '84vh';
    img.onload = () => {
        // Ne jamais afficher l'image plus grande que sa résolution réelle : évite le flou de suragrandissement
        const capW = Math.min(img.naturalWidth  || 9999, Math.round(window.innerWidth  * 0.88));
        const capH = Math.min(img.naturalHeight || 9999, Math.round(window.innerHeight * 0.84));
        img.style.maxWidth  = capW + 'px';
        img.style.maxHeight = capH + 'px';
    };
    img.src = lbImages[lbIndex];
    if (counter) counter.textContent = lbImages.length > 1 ? (lbIndex + 1) + ' / ' + lbImages.length : '';
    document.querySelectorAll('.img-lightbox-arrow').forEach(a => a.style.display = lbImages.length > 1 ? 'flex' : 'none');
}
function lightboxMove(dir) {
    if (!lbImages.length) return;
    lbIndex = (lbIndex + dir + lbImages.length) % lbImages.length;
    updateLightboxImage();
}
function closeLightbox() {
    document.getElementById('imgLightbox').classList.remove('open');
    document.body.style.overflow = '';
}
function lightboxBgClick(e) {
    if (e.target === document.getElementById('imgLightbox')) closeLightbox();
}
document.addEventListener('keydown', (e) => {
    const lb = document.getElementById('imgLightbox');
    if (!lb || !lb.classList.contains('open')) return;
    if (e.key === 'Escape')      closeLightbox();
    if (e.key === 'ArrowLeft')   lightboxMove(-1);
    if (e.key === 'ArrowRight')  lightboxMove(1);
});

// Menu mobile
// Le menu mobile est positionné dynamiquement juste sous la nav (mesure réelle
// via getBoundingClientRect), plutôt que via un calc() figé — car la nav change
// de position (bandeau visible en haut de page / nav "pinned" une fois le
// bandeau défilé), et un simple calc() fixe se désynchronisait de la vraie
// position de la nav selon l'état de scroll.
function positionMobileMenu() {
    const menu = document.getElementById('mobileMenu');
    const nav  = document.getElementById('navbar');
    if (!menu || !nav) return;
    const navRect = nav.getBoundingClientRect();
    menu.style.top = (navRect.bottom + 12) + 'px';
}
function toggleMenu() {
    const menu = document.getElementById('mobileMenu');
    const willOpen = !menu.classList.contains('open');
    if (willOpen) positionMobileMenu();
    menu.classList.toggle('open', willOpen);
}
document.addEventListener('click', (e) => {
    const menu      = document.getElementById('mobileMenu');
    const hamburger = document.getElementById('hamburger');
    if (menu.classList.contains('open') && !menu.contains(e.target) && !hamburger.contains(e.target)) {
        menu.classList.remove('open');
    }
});
window.addEventListener('scroll', () => {
    const menu = document.getElementById('mobileMenu');
    if (menu && menu.classList.contains('open')) positionMobileMenu();
}, { passive: true });
window.addEventListener('resize', () => {
    const menu = document.getElementById('mobileMenu');
    if (menu && menu.classList.contains('open')) positionMobileMenu();
}, { passive: true });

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
</body>
</html>
