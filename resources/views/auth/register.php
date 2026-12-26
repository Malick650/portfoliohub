<?php
$error = $errors->first() ?: null; $success = session('status'); $dynamicAppName = getAppName(); $announceHtml = firstFreeAnnounceHtml(); $registerCarouselImages = findCarouselImages('inscription'); $fields = ['fullname' => old('fullname', ''), 'email' => old('email', '')]; $requestedPlanId = (int) request('plan', 0); $selectedPlan = $requestedPlanId ? (array) DB::table('abonnements')->where('id', $requestedPlanId)->first() : null; if (!$selectedPlan) { $selectedPlan = null; $requestedPlanId = 0; } $selectedPlanIsPaid = $selectedPlan && (float) $selectedPlan['prix'] > 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un compte – <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg: #F2F1EF;
            --bg-card: #FFFFFF;
            --dark: #0D0C0A;
            --text: #1A1916;
            --text-muted: #6B6860;
            --text-light: #9E9C98;
            --accent: #1230d6;
            --accent-2: #173dff;
            --accent-glow: rgba(23,61,255, .2);
            --border: rgba(0, 0, 0, .08);
            --error: #DC2626;
            --success: #059669;
            --radius: 16px;
            --radius-sm: 10px;
            --radius-lg: 28px;
            --font-display: 'Instrument Serif', Georgia, serif;
            --font-body: 'DM Sans', sans-serif;
            --transition: all .3s cubic-bezier(.4, 0, .2, 1);
            --nav-h: 64px;
            --announce-h: 44px;
            --shadow-lg: 0 16px 64px rgba(0, 0, 0, .12);
        }

        html { height: 100%; scroll-behavior: smooth; }

        body {
            font-family: var(--font-body);
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
        }

        a { text-decoration: none; color: inherit; }

        /* ============================================================
           BANNIÈRE D'ANNONCE — identique à accueil.php
        ============================================================ */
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
            display: flex; align-items: center; justify-content: center; gap: 12px;
            flex-wrap: wrap; width: 100%; max-width: 1080px; padding: 8px 16px; text-align: center;
        }
        .top-announce-text { font-size: .82rem; font-weight: 500; line-height: 1.3; }
        .top-announce-text strong { font-weight: 600; }
        @media (max-width: 480px) {
            .top-announce-text { font-size: .72rem; }
        }

        /* ============================================================
           NAVBAR FIXE — identique à accueil.php
        ============================================================ */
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
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .nav-logo-icon svg { width: 18px; height: 18px; stroke: #fff; fill: none; stroke-width: 2.5; }

        /* Boutons action nav */
        .nav-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        /* Boutons génériques */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 9px 18px;
            border-radius:8px;
            font-family: var(--font-body);
            font-weight: 500;
            font-size: .85rem;
            transition: var(--transition);
            white-space: nowrap;
            cursor: pointer;
            border: none;
        }
        .btn-primary {
            background: var(--accent);
            color: #fff;
        }
        .btn-primary:hover {
            background: var(--accent-2);
            transform:none;
            box-shadow: 0 8px 24px var(--accent-glow);
        }
        .btn-outline {
            background: transparent;
            color: var(--text);
            border: 1.5px solid var(--border);
        }
        .btn-outline:hover {
            background: var(--bg-card);
            border-color: var(--accent);
            color: var(--accent);
        }
        .btn-arrow::after { content: '→'; transition: transform .2s; margin-left: 2px; }
        .btn-arrow:hover::after { transform: translateX(4px); }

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

        /* Menu mobile */
        .mobile-menu {
            display: none;
            position: fixed;
            top: calc(var(--nav-h) + 20px);
            left: 16px;
            right: 16px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 16px;
            z-index: 1002;
            box-shadow: var(--shadow-lg);
        }
        .mobile-menu.open { display: block; }
        .mobile-menu-actions {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .mobile-menu-actions .btn { width: 100%; }
        .mobile-menu-actions .btn-outline {
            color: var(--text);
            border-color: var(--border);
        }
        .mobile-menu-actions .btn-outline:hover {
            background: var(--bg);
            border-color: var(--accent);
            color: var(--accent);
        }

        /* ============================================================
           LAYOUT PRINCIPAL — deux colonnes sous la nav
        ============================================================ */
        .register-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 100vh;
            padding-top: calc(var(--nav-h) + 12px);
        }

        /* ============================================================
           LEFT PANEL (desktop)
        ============================================================ */
        .panel-left {
            background: var(--dark);
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 40px 48px;
            animation: fadeInLeft .5s ease;
        }
        .panel-left::before {
            content: '';
            position: absolute;
            top: -80px; right: -80px;
            width: 500px; height: 500px;
            background: radial-gradient(circle, rgba(23,61,255, .3) 0%, transparent 65%);
            pointer-events: none;
        }
        .panel-left::after {
            content: '';
            position: absolute;
            bottom: -60px; left: -60px;
            width: 400px; height: 400px;
            background: radial-gradient(circle, rgba(79, 70, 229, .2) 0%, transparent 65%);
            pointer-events: none;
        }
        .dot-grid {
            position: absolute; inset: 0;
            background-image: radial-gradient(circle, rgba(255, 255, 255, .07) 1px, transparent 1px);
            background-size: 32px 32px;
            pointer-events: none;
        }

        /* Tagline dans le panel gauche */
        .panel-tagline {
            position: relative; z-index: 1;
            margin-bottom: 32px;
        }
        .panel-tagline p {
            font-size: .78rem; font-weight: 600;
            letter-spacing:0; text-transform:none;
            color: rgba(180, 147, 255, .7); margin-bottom: 12px;
        }
        .panel-tagline h2 {
            font-family: var(--font-display);
            font-size: 1.7rem; line-height: 1.2; color: #fff;
        }
        .panel-tagline h2 em { font-style: italic; color: rgba(180, 147, 255, 1); }

        /* Carrousel d'images (panel gauche) — occupe l'espace laissé par la suppression
           des "étapes" afin que l'image s'affiche toujours en entier */
        .panel-carousel {
            position: relative; z-index: 1;
            width: 100%; flex: 1; min-height: 0;
            border-radius: var(--radius-sm, 12px);
            overflow: hidden;
            margin-bottom: 28px;
            background: rgba(255, 255, 255, .04);
            border: 1px solid rgba(255, 255, 255, .08);
        }
        .panel-carousel-track { position: relative; width: 100%; height: 100%; }
        .panel-carousel-slide {
            position: absolute; inset: 0;
            opacity: 0; visibility: hidden;
            transition: opacity .45s ease;
        }
        .panel-carousel-slide.active { opacity: 1; visibility: visible; }
        /* object-fit: contain => l'image entière reste toujours visible, jamais rognée */
        .panel-carousel-slide img { width: 100%; height: 100%; object-fit: contain; display: block; }
        .panel-carousel-arrow {
            position: absolute; top: 50%; transform: translateY(-50%);
            width: 30px; height: 30px; border-radius: 50%;
            background: rgba(15, 15, 20, .55); border: 1px solid rgba(255, 255, 255, .18);
            color: #fff; display: flex; align-items: center; justify-content: center;
            cursor: pointer; transition: background .2s ease;
        }
        .panel-carousel-arrow:hover { background: rgba(23,61,255, .55); }
        .panel-carousel-arrow svg { width: 15px; height: 15px; }
        .panel-carousel-arrow.prev { left: 8px; }
        .panel-carousel-arrow.next { right: 8px; }
        .panel-carousel-dots {
            position: absolute; bottom: 10px; left: 0; right: 0;
            display: flex; align-items: center; justify-content: center; gap: 6px;
        }
        .panel-carousel-dot {
            width: 6px; height: 6px; border-radius: 50%;
            background: rgba(255, 255, 255, .35); cursor: pointer; transition: background .2s ease, width .2s ease;
        }
        .panel-carousel-dot.active { background: #fff; width: 16px; border-radius: 4px; }
        .panel-carousel-slide img { cursor: zoom-in; }

        /* ===== LIGHTBOX (agrandissement des images au clic) ===== */
        .img-lightbox {
            position: fixed; inset: 0; z-index: 3000;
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
            display: flex; align-items: center; justify-content: center; transition: background .2s ease;
        }
        .img-lightbox-close:hover { background: rgba(255,255,255,.2); }
        .img-lightbox-close svg { width: 18px; height: 18px; }
        .img-lightbox-arrow {
            position: absolute; top: 50%; transform: translateY(-50%);
            width: 48px; height: 48px; border-radius: 50%; border: none; cursor: pointer;
            background: #2563eb; color: #fff;
            box-shadow: 0 4px 14px rgba(37,99,235,.5);
            display: flex; align-items: center; justify-content: center; transition: background .2s ease;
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


        /* Stats (desktop) */
        .panel-stats { display: flex; gap: 16px; position: relative; z-index: 1; }
        .p-stat {
            flex: 1; background: rgba(255, 255, 255, .05);
            border: 1px solid rgba(255, 255, 255, .08); border-radius: var(--radius-sm);
            padding: 14px 10px; text-align: center;
        }
        .p-stat-value { font-family: var(--font-display); font-size: 1.5rem; color: #fff; margin-bottom: 4px; }
        .p-stat-label { font-size: .68rem; color: rgba(255, 255, 255, .35); }

        /* ============================================================
           RIGHT PANEL
        ============================================================ */
        .panel-right {
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            padding: 48px 40px; background: var(--bg); overflow-y: auto;
            animation: fadeInRight .5s ease;
        }
        .form-container { width: 100%; max-width: 440px; }

        .form-header { margin-bottom: 28px; }
        .form-eyebrow { font-size: .73rem; font-weight: 600; letter-spacing:0; text-transform:none; color: var(--accent); margin-bottom: 10px; }
        .form-title { font-family: var(--font-display); font-size: 2.1rem; line-height: 1.15; color: var(--text); margin-bottom: 10px; }
        .form-title em { font-style: italic; color: var(--accent); }
        .form-sub { font-size: .88rem; color: var(--text-muted); }
        .form-sub a { color: var(--accent); font-weight: 500; }
        .form-sub a:hover { text-decoration: underline; }

        /* Alert */
        .alert { padding: 12px 16px; border-radius: var(--radius-sm); font-size: .85rem; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .alert-error { background: rgba(220, 38, 38, .08); border: 1px solid rgba(220, 38, 38, .2); color: var(--error); }
        .alert svg { width: 16px; height: 16px; flex-shrink: 0; }

        /* Form grid */
        .form-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .form-group { margin-bottom: 0; }
        .form-group.full { grid-column: 1 / -1; }
        .form-label { display: block; font-size: .8rem; font-weight: 600; color: var(--text); margin-bottom: 6px; }
        .form-label span { font-weight: 400; color: var(--text-light); font-size: .73rem; }

        /* Inputs */
        .input-wrap { position: relative; }
        .input-icon { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: var(--text-light); pointer-events: none; }
        .form-input {
            width: 100%; padding: 11px 12px 11px 38px; background: var(--bg-card);
            border: 1.5px solid var(--border); border-radius: var(--radius-sm);
            font-family: var(--font-body); font-size: .87rem; color: var(--text);
            outline: none; transition: var(--transition);
        }
        .form-input::placeholder { color: var(--text-light); }
        .form-input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-glow); }
        .form-input.error   { border-color: var(--error); box-shadow: 0 0 0 3px rgba(220, 38, 38, .1); }
        .form-input.success { border-color: var(--success); }

        /* Username prefix */
        .input-prefix-wrap {
            display: flex; align-items: center; background: var(--bg-card);
            border: 1.5px solid var(--border); border-radius: var(--radius-sm);
            overflow: hidden; transition: var(--transition);
        }
        .input-prefix-wrap:focus-within { border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-glow); }
        .input-prefix {
            padding: 11px 10px 11px 36px; font-size: .75rem; color: var(--text-light);
            background: var(--bg); border-right: 1.5px solid var(--border);
            white-space: nowrap; position: relative; flex-shrink: 0;
        }
        .input-prefix svg { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); width: 15px; height: 15px; }
        .input-prefix-wrap .form-input { border: none; border-radius: 0; padding-left: 12px; box-shadow: none; min-width: 0; }
        .input-prefix-wrap .form-input:focus { box-shadow: none; }

        /* Password strength */
        .pw-strength { margin-top: 7px; }
        .pw-strength-bar { display: flex; gap: 4px; margin-bottom: 4px; }
        .pw-bar-seg { flex: 1; height: 3px; border-radius: 2px; background: var(--border); transition: background .3s; }
        .pw-bar-seg.weak   { background: #EF4444; }
        .pw-bar-seg.medium { background: #F59E0B; }
        .pw-bar-seg.strong { background: var(--success); }
        .pw-strength-label { font-size: .7rem; color: var(--text-light); }

        .pw-toggle {
            position: absolute; right: 11px; top: 50%; transform: translateY(-50%);
            background: none; border: none; cursor: pointer; color: var(--text-light);
            display: flex; align-items: center; transition: var(--transition); padding: 2px;
        }
        .pw-toggle:hover { color: var(--text); }
        .pw-toggle svg { width: 15px; height: 15px; }

        /* Terms */
        .terms-wrap { display: flex; align-items: flex-start; gap: 10px; margin: 16px 0 18px; }
        .terms-wrap input[type="checkbox"] { width: 16px; height: 16px; accent-color: var(--accent); margin-top: 2px; flex-shrink: 0; cursor: pointer; }
        .terms-label { font-size: .8rem; color: var(--text-muted); line-height: 1.5; }
        .terms-label a { color: var(--accent); font-weight: 500; }
        .terms-label a:hover { text-decoration: underline; }

        /* Submit */
        .btn-submit {
            width: 100%; padding: 13px; background: var(--accent); color: #fff;
            border: none; border-radius:8px; font-family: var(--font-body);
            font-size: .93rem; font-weight: 600; cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            transition: var(--transition); position: relative; overflow: hidden;
        }
        .btn-submit:hover { background: var(--accent-2); transform:none; box-shadow: 0 8px 24px var(--accent-glow); }
        .btn-submit:active { transform: translateY(0); }
        .btn-submit.loading .btn-text { opacity: 0; }
        .btn-submit .spinner { display: none; width: 18px; height: 18px; border: 2px solid rgba(255,255,255,.3); border-top-color: #fff; border-radius: 50%; animation: spin .7s linear infinite; position: absolute; }
        .btn-submit.loading .spinner { display: block; }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* Divider */
        .divider { display: flex; align-items: center; gap: 12px; margin: 18px 0; }
        .divider-line { flex: 1; height: 1px; background: var(--border); }
        .divider-text { font-size: .73rem; color: var(--text-light); white-space: nowrap; }

        /* Social logins */
        .social-logins { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .btn-social {
            display: flex; align-items: center; justify-content: center; gap: 8px;
            padding: 11px 14px; background: var(--bg-card); border: 1.5px solid var(--border);
            border-radius: var(--radius-sm); font-family: var(--font-body); font-size: .82rem;
            font-weight: 500; color: var(--text); cursor: pointer; transition: var(--transition);
        }
        .btn-social:hover { border-color: rgba(23,61,255,.3); background: #fff; transform:none; }

        .login-link { text-align: center; margin-top: 20px; font-size: .83rem; color: var(--text-muted); }
        .login-link a { color: var(--accent); font-weight: 600; }
        .login-link a:hover { text-decoration: underline; }

        /* Animations */
        @keyframes fadeInRight { from { opacity: 0; transform: translateX(20px);  } to { opacity: 1; transform: translateX(0); } }
        @keyframes fadeInLeft  { from { opacity: 0; transform: translateX(-20px); } to { opacity: 1; transform: translateX(0); } }

        /* Mobile dark panel */
        .mobile-dark-panel {
            display: none;
            background: var(--dark);
            border-radius: 20px;
            padding: 28px 24px;
            margin-bottom: 28px;
            position: relative;
            overflow: hidden;
        }
        .mobile-dark-panel::before {
            content: '';
            position: absolute; top: -70px; right: -70px;
            width: 300px; height: 300px;
            background: radial-gradient(circle, rgba(23,61,255, .35) 0%, transparent 65%);
            pointer-events: none;
        }
        .mobile-dark-panel::after {
            content: '';
            position: absolute; bottom: -50px; left: -50px;
            width: 240px; height: 240px;
            background: radial-gradient(circle, rgba(79, 70, 229, .22) 0%, transparent 65%);
            pointer-events: none;
        }
        .mdp-dots {
            position: absolute; inset: 0;
            background-image: radial-gradient(circle, rgba(255, 255, 255, .07) 1px, transparent 1px);
            background-size: 28px 28px;
            pointer-events: none;
        }
        .mdp-title {
            font-family: var(--font-display);
            font-size: 1.15rem; font-style: italic;
            color: #fff; line-height: 1.3;
            margin-bottom: 24px;
            position: relative; z-index: 1;
        }

        /* Carrousel d'images (panel sombre mobile) — l'image reste toujours entièrement visible */
        .mdp-carousel {
            position: relative; z-index: 1;
            width: 100%; aspect-ratio: 4 / 3;
            border-radius: var(--radius-sm, 12px);
            overflow: hidden;
            margin-bottom: 24px;
            background: rgba(255, 255, 255, .05);
            border: 1px solid rgba(255, 255, 255, .08);
        }

        .mdp-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; position: relative; z-index: 1; }
        .mdp-stat {
            background: rgba(255, 255, 255, .05);
            border: 1px solid rgba(255, 255, 255, .08);
            border-radius: var(--radius-sm);
            padding: 14px 8px; text-align: center;
        }
        .mdp-stat-value { font-family: var(--font-display); font-size: 1.4rem; color: #fff; margin-bottom: 4px; }
        .mdp-stat-label { font-size: .65rem; color: rgba(255, 255, 255, .38); line-height: 1.3; }

        /* ============================================================
           RESPONSIVE — TABLET (≤ 1024px)
        ============================================================ */
        @media (max-width: 1024px) {
            .panel-left { padding: 32px 32px; }
        }

        /* ============================================================
           RESPONSIVE — MOBILE (≤ 860px)
        ============================================================ */
        @media (max-width: 860px) {
            .register-layout { grid-template-columns: 1fr; }
            .panel-left { display: none; }

            .panel-right {
                min-height: calc(100vh - var(--nav-h) - 12px);
                padding: 32px 24px 48px;
                justify-content: flex-start;
            }
            .form-container { max-width: 100%; }

            .mobile-dark-panel { display: block; }

            .form-grid-2 { grid-template-columns: 1fr; }
            .form-group.full { grid-column: auto; }

            .form-title { font-size: 1.75rem; }
        }

        /* ============================================================
           RESPONSIVE — HAMBURGER visible ≤ 768px
        ============================================================ */
        @media (max-width: 768px) {
            .hamburger { display: flex; }
            .nav-actions .btn-outline { display: none; }
            .nav-actions .btn-primary { padding: 8px 14px; font-size: .8rem; }
            /* iOS zoome automatiquement la page si un champ de formulaire a une police
               de moins de 16px au focus, ce qui casse la mise en page — on l'empêche ici */
            .form-input { font-size: 16px; }
        }

        /* ============================================================
           RESPONSIVE — SMALL MOBILE (≤ 480px)
        ============================================================ */
        @media (max-width: 480px) {
            :root { --nav-h: 58px; }

            .nav { top: calc(var(--announce-h) + 8px); width: calc(100% - 24px); border-radius: 20px; }
            .nav-inner { padding: 0 14px; }

            .panel-right { padding: 24px 16px 40px; }
            .form-title { font-size: 1.5rem; }
            .input-prefix { font-size: .7rem; padding: 11px 8px 11px 30px; }
            .social-logins { grid-template-columns: 1fr; }

            .mobile-dark-panel { padding: 22px 18px; border-radius: 16px; }
            .mdp-title { font-size: 1.05rem; margin-bottom: 20px; }
            .mdp-stat-value { font-size: 1.25rem; }
            .mdp-stat-label { font-size: .62rem; }
        }

        /* ============================================================
           RESPONSIVE — VERY SMALL (≤ 360px)
        ============================================================ */
        @media (max-width: 360px) {
            .panel-right { padding: 16px 12px 32px; }
            .form-title { font-size: 1.35rem; }
            .btn-submit { font-size: .85rem; padding: 12px; }
            .mdp-stats { gap: 6px; }
            .mdp-stat { padding: 10px 6px; }
            .mdp-stat-value { font-size: 1.1rem; }
        }
    </style>
</head>
<body>

<!-- ============================================================
     BANNIÈRE D'ANNONCE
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
     NAVBAR FIXE — identique à accueil.php
============================================================ -->
<nav class="nav" id="navbar">
    <div class="nav-inner">

        <!-- Logo -->
        <a href="<?= BASE_PATH ?>/" class="nav-logo">
            <div class="nav-logo-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
                    <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
                </svg>
            </div>
            <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?>
        </a>

        <!-- Boutons d'action desktop -->
        <div class="nav-actions">
            <!-- Bouton "Accueil" : même style que "Commencer" (btn-primary + btn-arrow) -->
            <a href="<?= BASE_PATH ?>/" class="btn btn-primary btn-arrow">Accueil</a>
            <!-- Bouton "Se connecter" en outline -->
            <a href="<?= BASE_PATH ?>/login" class="btn btn-outline">Se connecter</a>
        </div>

        <!-- Hamburger (mobile) -->
        <div class="hamburger" id="hamburger" onclick="toggleMenu()" aria-label="Menu" role="button">
            <span></span><span></span><span></span>
        </div>
    </div>
</nav>

<!-- MENU MOBILE -->
<div class="mobile-menu" id="mobileMenu" role="dialog" aria-label="Menu navigation">
    <div class="mobile-menu-actions">
        <a href="<?= BASE_PATH ?>/" class="btn btn-primary">← Accueil</a>
        <a href="<?= BASE_PATH ?>/login" class="btn btn-outline">Se connecter</a>
    </div>
</div>

<!-- ============================================================
     LAYOUT PRINCIPAL
============================================================ -->
<div class="register-layout">

    <!-- LEFT PANEL (desktop uniquement) -->
    <div class="panel-left">
        <div class="dot-grid"></div>

        <!-- Tagline en haut à la place du logo (déjà dans la nav) -->
        <div class="panel-tagline">
            <p>Rejoignez la plateforme</p>
            <h2>CV, lettres et portfolio <em>professionnels,</em><br>en quelques minutes</h2>
        </div>

        <?php if (!empty($registerCarouselImages)): ?>
        <div class="panel-carousel" id="regCarousel">
            <div class="panel-carousel-track" id="regCarouselTrack">
                <?php foreach ($registerCarouselImages as $ci => $imgSrc): ?>
                <div class="panel-carousel-slide<?= $ci === 0 ? ' active' : '' ?>">
                    <img src="<?= BASE_PATH ?>/<?= htmlspecialchars($imgSrc) ?>" alt="Aperçu de la plateforme" loading="lazy" onclick="openLightbox(registerLightboxImages, <?= $ci ?>)">
                </div>
                <?php endforeach; ?>
            </div>
            <?php if (count($registerCarouselImages) > 1): ?>
            <button type="button" class="panel-carousel-arrow prev" onclick="regCarouselMove(-1)" aria-label="Image précédente">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
            </button>
            <button type="button" class="panel-carousel-arrow next" onclick="regCarouselMove(1)" aria-label="Image suivante">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
            </button>
            <div class="panel-carousel-dots">
                <?php foreach ($registerCarouselImages as $ci => $imgSrc): ?>
                <span class="panel-carousel-dot<?= $ci === 0 ? ' active' : '' ?>" onclick="regCarouselGoTo(<?= $ci ?>)"></span>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="panel-stats">
            <div class="p-stat"><div class="p-stat-value">12K+</div><div class="p-stat-label">Portfolios créés</div></div>
            <div class="p-stat"><div class="p-stat-value">5 min</div><div class="p-stat-label">Pour publier</div></div>
            <div class="p-stat"><div class="p-stat-value">100%</div><div class="p-stat-label">Gratuit au départ</div></div>
        </div>
    </div>

    <!-- RIGHT PANEL -->
    <div class="panel-right">
        <div class="form-container">

            <!-- MOBILE ONLY: panel sombre -->
            <div class="mobile-dark-panel">
                <div class="mdp-dots"></div>
                <p class="mdp-title">CV, lettres et portfolio professionnels<br>en quelques minutes</p>

                <?php if (!empty($registerCarouselImages)): ?>
                <div class="mdp-carousel panel-carousel" id="mdpCarousel">
                    <div class="panel-carousel-track" id="mdpCarouselTrack">
                        <?php foreach ($registerCarouselImages as $ci => $imgSrc): ?>
                        <div class="panel-carousel-slide<?= $ci === 0 ? ' active' : '' ?>">
                            <img src="<?= BASE_PATH ?>/<?= htmlspecialchars($imgSrc) ?>" alt="Aperçu de la plateforme" loading="lazy" onclick="openLightbox(registerLightboxImages, <?= $ci ?>)">
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (count($registerCarouselImages) > 1): ?>
                    <button type="button" class="panel-carousel-arrow prev" onclick="mdpCarouselMove(-1)" aria-label="Image précédente">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
                    </button>
                    <button type="button" class="panel-carousel-arrow next" onclick="mdpCarouselMove(1)" aria-label="Image suivante">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
                    </button>
                    <div class="panel-carousel-dots">
                        <?php foreach ($registerCarouselImages as $ci => $imgSrc): ?>
                        <span class="panel-carousel-dot<?= $ci === 0 ? ' active' : '' ?>" onclick="mdpCarouselGoTo(<?= $ci ?>)"></span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="mdp-stats">
                    <div class="mdp-stat"><div class="mdp-stat-value">12K+</div><div class="mdp-stat-label">Portfolios créés</div></div>
                    <div class="mdp-stat"><div class="mdp-stat-value">5 min</div><div class="mdp-stat-label">Pour publier</div></div>
                    <div class="mdp-stat"><div class="mdp-stat-value">100%</div><div class="mdp-stat-label">Gratuit au départ</div></div>
                </div>
            </div>

            <!-- FORM HEADER -->
            <div class="form-header">
                <p class="form-eyebrow"><?= $selectedPlanIsPaid ? 'Inscription — plan payant' : 'Inscription gratuite' ?></p>
                <h1 class="form-title">Créez votre<br><em>portfolio aujourd'hui</em></h1>
                <p class="form-sub">Déjà un compte ? <a href="<?= BASE_PATH ?>/login">Se connecter</a></p>
            </div>

            <?php if ($selectedPlan): ?>
            <div style="margin-bottom:20px;padding:14px 16px;background:rgba(23,61,255,.08);border:1px solid rgba(23,61,255,.2);border-radius:14px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
                <div>
                    <div style="font-size:.68rem;font-weight:600;color:var(--accent);text-transform:uppercase;letter-spacing:.06em;margin-bottom:2px">Plan sélectionné</div>
                    <div style="font-size:.95rem;font-weight:600;color:var(--text)"><?= htmlspecialchars($selectedPlan['nom']) ?></div>
                </div>
                <div style="text-align:right">
                    <?php if ($selectedPlanIsPaid): ?>
                        <div style="font-size:1.05rem;font-weight:600;color:var(--accent)"><?= number_format((float)$selectedPlan['prix'], 0, ',', ' ') ?> <?= htmlspecialchars($selectedPlan['devise']) ?></div>
                        <div style="font-size:.72rem;color:var(--text-muted)">Paiement après vérification de l'email</div>
                    <?php else: ?>
                        <div style="font-size:1.05rem;font-weight:600;color:var(--success)">Gratuit</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <?= htmlspecialchars($error) ?>
            </div>
            <?php if (session('oauth_redemander')): ?>
            <a href="<?= BASE_PATH ?>/auth/facebook?redemander=1<?= str_contains($_SERVER['REQUEST_URI'] ?? '', 'register') ? '&amp;inscription=1' : '' ?>" class="btn-social" style="margin:-6px 0 18px;width:100%;justify-content:center">Autoriser Facebook à transmettre mon e-mail</a>
            <?php endif; ?>
            <?php endif; ?>

            <form method="POST" action="" id="registerForm" novalidate><?= csrf_field() ?>
                <input type="hidden" name="plan" value="<?= (int)$requestedPlanId ?>">
                <div class="form-grid-2">

                    <div class="form-group full">
                        <label class="form-label" for="fullname">Nom complet</label>
                        <div class="input-wrap">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            <input class="form-input" type="text" id="fullname" name="fullname"
                                placeholder="Prénom Nom" value="<?= htmlspecialchars($fields['fullname'] ?? '') ?>"
                                autocomplete="name" required>
                        </div>
                    </div>

                    <div class="form-group full">
                        <label class="form-label" for="email">Adresse e-mail</label>
                        <div class="input-wrap">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                            <input class="form-input" type="email" id="email" name="email"
                                placeholder="vous@exemple.com" value="<?= htmlspecialchars($fields['email']) ?>"
                                autocomplete="email" required>
                        </div>
                    </div>

                    <div class="form-group full">
                        <label class="form-label" for="password">Mot de passe</label>
                        <div class="input-wrap">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                            <input class="form-input" type="password" id="password" name="password"
                                placeholder="8 caractères min." autocomplete="new-password"
                                oninput="checkStrength(this.value)" required>
                            <button type="button" class="pw-toggle" onclick="togglePassword('password',this)" aria-label="Afficher le mot de passe">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                        <div class="pw-strength">
                            <div class="pw-strength-bar">
                                <div class="pw-bar-seg" id="seg1"></div>
                                <div class="pw-bar-seg" id="seg2"></div>
                                <div class="pw-bar-seg" id="seg3"></div>
                                <div class="pw-bar-seg" id="seg4"></div>
                            </div>
                            <span class="pw-strength-label" id="pw-label">Entrez un mot de passe</span>
                        </div>
                    </div>

                    <div class="form-group full">
                        <label class="form-label" for="confirm">Confirmer le mot de passe</label>
                        <div class="input-wrap">
                            <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polyline points="20 6 9 17 4 12"/></svg>
                            <input class="form-input" type="password" id="confirm" name="password_confirmation"
                                placeholder="Répétez le mot de passe" autocomplete="new-password"
                                oninput="checkConfirm(this.value)" required>
                            <button type="button" class="pw-toggle" onclick="togglePassword('confirm',this)" aria-label="Afficher la confirmation">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>

                </div><!-- /.form-grid-2 -->

                <button type="submit" class="btn-submit" id="submitBtn">
                    <span class="btn-text"><?= $selectedPlanIsPaid ? 'Continuer vers le paiement' : 'Créer mon compte gratuitement' ?></span>
                    <div class="spinner"></div>
                </button>
            </form>

            <div class="divider">
                <div class="divider-line"></div>
                <span class="divider-text">ou s'inscrire avec</span>
                <div class="divider-line"></div>
            </div>

            <div class="social-logins">
                <a href="<?= BASE_PATH ?>/auth/google?inscription=1<?= $requestedPlanId > 0 ? '&amp;plan=' . (int)$requestedPlanId : '' ?>" class="btn-social">
                    <svg width="17" height="17" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                    </svg>
                    Google
                </a>
                <a href="<?= BASE_PATH ?>/auth/facebook?inscription=1<?= $requestedPlanId > 0 ? '&amp;plan=' . (int)$requestedPlanId : '' ?>" class="btn-social">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="#1877F2">
                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                    </svg>
                    Facebook
                </a>
            </div>

            <p class="login-link">Déjà un compte ? <a href="<?= BASE_PATH ?>/login">Se connecter →</a></p>

            <div style="margin-top:20px;padding:14px 16px;background:rgba(23,61,255,.07);border:1px solid rgba(23,61,255,.15);border-radius:14px;text-align:center">
              <div style="font-size:.72rem;font-weight:600;color:var(--accent);text-transform:uppercase;letter-spacing:.08em;margin-bottom:6px">🌐 Découvrir avant de créer un compte</div>
              <div style="font-size:.82rem;color:var(--text-muted);margin-bottom:10px;line-height:1.5">Des centaines de portfolios professionnels vous attendent. Explorez la communauté — c'est gratuit et sans inscription !</div>
              <a href="<?= BASE_PATH ?>/utilisateur/social" style="display:inline-flex;align-items:center;gap:7px;padding:9px 18px;border-radius:50px;background:#173dff;color:#fff;font-size:.8rem;font-weight:600;text-decoration:none;box-shadow:0 4px 14px rgba(23,61,255,.3)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
                Explorer le Réseau Social
              </a>
            </div>

        </div><!-- /.form-container -->
    </div><!-- /.panel-right -->

</div><!-- /.register-layout -->

<!-- ============================================================
     LIGHTBOX — agrandissement des images au clic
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
// Synchronise la vraie hauteur du bandeau d'annonce avec la position du menu
function syncAnnounceHeight() {
    const el = document.getElementById('topAnnounce');
    if (!el) return;
    document.documentElement.style.setProperty('--announce-h', el.offsetHeight + 'px');
}
syncAnnounceHeight();
window.addEventListener('resize', syncAnnounceHeight, { passive: true });
window.addEventListener('orientationchange', syncAnnounceHeight);
if (document.fonts && document.fonts.ready) { document.fonts.ready.then(syncAnnounceHeight); }

// Navbar scroll effect
const navbar = document.getElementById('navbar');
window.addEventListener('scroll', () => {
    navbar.classList.toggle('scrolled', window.scrollY > 20);
}, { passive: true });

// ============================================================
// Carrousel manuel (navigation uniquement via flèches/points —
// pas de défilement automatique)
// ============================================================
function initManualCarousel(containerId, trackId) {
    const container = document.getElementById(containerId);
    const track      = document.getElementById(trackId);
    if (!container || !track) return null;

    let idx = 0;

    function slides() { return track.querySelectorAll(':scope > .panel-carousel-slide'); }
    function dots()   { return container.querySelectorAll(':scope > .panel-carousel-dots > .panel-carousel-dot'); }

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

const regCarouselApi = initManualCarousel('regCarousel', 'regCarouselTrack');
function regCarouselGoTo(i) { if (regCarouselApi) regCarouselApi.goTo(i); }
function regCarouselMove(dir) { if (regCarouselApi) regCarouselApi.move(dir); }

const mdpCarouselApi = initManualCarousel('mdpCarousel', 'mdpCarouselTrack');
function mdpCarouselGoTo(i) { if (mdpCarouselApi) mdpCarouselApi.goTo(i); }
function mdpCarouselMove(dir) { if (mdpCarouselApi) mdpCarouselApi.move(dir); }

// ============================================================
// LIGHTBOX — agrandissement des images au clic
// ============================================================
const registerLightboxImages = <?= json_encode(array_map(fn($p) => BASE_PATH . '/' . $p, $registerCarouselImages)) ?>;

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
    img.src = lbImages[lbIndex];
    const counter = document.getElementById('lightboxCounter');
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

// Menu mobile toggle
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
window.addEventListener('scroll', () => {
    const menu = document.getElementById('mobileMenu');
    if (menu && menu.classList.contains('open')) positionMobileMenu();
}, { passive: true });
window.addEventListener('resize', () => {
    const menu = document.getElementById('mobileMenu');
    if (menu && menu.classList.contains('open')) positionMobileMenu();
}, { passive: true });
document.addEventListener('click', (e) => {
    const menu      = document.getElementById('mobileMenu');
    const hamburger = document.getElementById('hamburger');
    if (menu && menu.classList.contains('open') && !menu.contains(e.target) && !hamburger.contains(e.target)) {
        menu.classList.remove('open');
    }
});

function togglePassword(id, btn) {
    const input = document.getElementById(id);
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    btn.innerHTML = isHidden
        ? `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="15" height="15"><path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>`
        : `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="15" height="15"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>`;
}

function previewUsername(value) {
    const clean = value.toLowerCase().replace(/[^a-z0-9_\-]/g, '');
    document.getElementById('url-preview').textContent = 'portfoliohub.io/' + (clean || 'votre-nom');
}

function checkStrength(value) {
    const segs  = ['seg1','seg2','seg3','seg4'].map(id => document.getElementById(id));
    const label = document.getElementById('pw-label');
    segs.forEach(s => { s.className = 'pw-bar-seg'; });
    if (!value) { label.textContent = 'Entrez un mot de passe'; label.style.color = ''; return; }
    let score = 0;
    if (value.length >= 8)          score++;
    if (/[A-Z]/.test(value))        score++;
    if (/[0-9]/.test(value))        score++;
    if (/[^A-Za-z0-9]/.test(value)) score++;
    const cls    = ['weak','weak','medium','strong'];
    const labels = ['Très faible','Faible','Moyen','Fort'];
    const colors = ['#EF4444','#EF4444','#F59E0B','var(--success)'];
    for (let i = 0; i < score; i++) segs[i].classList.add(cls[score - 1]);
    label.textContent = labels[score - 1] || '';
    label.style.color = colors[score - 1] || '';
}

function checkConfirm(value) {
    const pw = document.getElementById('password').value;
    const el = document.getElementById('confirm');
    el.classList.remove('error', 'success');
    if (value.length > 0) el.classList.add(value === pw ? 'success' : 'error');
}

document.getElementById('registerForm').addEventListener('submit', function(e) {
    let valid = true;
    ['email','password','confirm'].forEach(id => {
        const el = document.getElementById(id);
        el.classList.remove('error');
        if (!el.value.trim()) { el.classList.add('error'); valid = false; }
    });
    const pw = document.getElementById('password').value;
    const cf = document.getElementById('confirm').value;
    if (pw && cf && pw !== cf) { document.getElementById('confirm').classList.add('error'); valid = false; }
    if (!valid) { e.preventDefault(); return; }
    const btn = document.getElementById('submitBtn');
    btn.classList.add('loading');
    btn.disabled = true;
});
</script>
<?php require_once app_path('Legacy/pub__footer_public.php'); ?>
</body>
</html>