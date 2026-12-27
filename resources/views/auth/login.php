<?php
$error = $errors->first() ?: null; $success = session('status'); $dynamicAppName = getAppName(); $announceHtml = firstFreeAnnounceHtml();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion – <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg: #F2F1EF;
            --bg-card: #FFFFFF;
            --dark: #0D0C0A;
            --text: #1A1916;
            --text-muted: #6B6860;
            --text-light: #6B6860;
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

        /* ============================================================
           NAVBAR FIXE — identique à accueil.php
        ============================================================ */

        /* Logo */

        /* Boutons action nav */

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

        /* Menu mobile */

        /* ============================================================
           LAYOUT PRINCIPAL — deux colonnes sous la nav
        ============================================================ */
        .login-layout {
            overflow-x: clip;
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 100vh;
            padding-top: calc(var(--nav-h) + 12px);
        }

        /* ============================================================
           LEFT PANEL (desktop)
        ============================================================ */
        .panel-left {
            background: #1534d6;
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
            top: -100px; left: -100px;
            width: 600px; height: 600px;
            background: radial-gradient(circle, rgba(23,61,255, .35) 0%, transparent 65%);
            pointer-events: none;
        }
        .panel-left::after {
            content: '';
            position: absolute;
            bottom: -80px; right: -80px;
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

        /* Titre dans le panel gauche */
        .panel-tagline {
            position: relative; z-index: 1;
            margin-bottom: 32px;
        }
        .panel-tagline p {
            font-size: .8125rem;
            font-weight: 600;
            letter-spacing:0;
            text-transform:none;
            color: #fff;
            margin-bottom: 12px;
        }
        .panel-tagline h2 {
            font-family: var(--font-display);
            font-size: 1.7rem;
            line-height: 1.2;
            color: #fff;
        }
        .panel-tagline h2 em {
            font-style: normal;
            color: #fff;
        }

        /* Quote */
        .panel-quote { position: relative; z-index: 1; }
        .panel-quote blockquote { font-family: var(--font-display); font-size: 1.05rem; color: rgba(255, 255, 255, .75); line-height: 1.6; margin-bottom: 14px; }
        .panel-quote-author { display: flex; align-items: center; gap: 10px; }
        .quote-avatar { width: 36px; height: 36px; border-radius: 50%; background: var(--accent); display: flex; align-items: center; justify-content: center; font-size: .8125rem; font-weight: 600; color: #fff; flex-shrink: 0; }
        .quote-name { font-size: .83rem; font-weight: 600; color: rgba(255, 255, 255, .8); }
        .quote-role { font-size: .8125rem; color: rgba(255, 255, 255, .35); }

        /* ============================================================
           RIGHT PANEL
        ============================================================ */
        .panel-right {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 48px 40px;
            background: var(--bg);
            overflow-y: auto;
            animation: fadeInRight .5s ease;
        }
        .form-container { width: 100%; max-width: 420px; }

        .form-header { margin-bottom: 32px; }
        .form-eyebrow { font-size: .8125rem; font-weight: 600; letter-spacing:0; text-transform:none; color: var(--accent); margin-bottom: 10px; }
        .form-title { font-family: var(--font-display); font-size: 2.2rem; line-height: 1.15; color: var(--text); margin-bottom: 10px; }
        .form-title em { color: var(--accent); }
        .form-sub { font-size: .88rem; color: var(--text-muted); line-height: 1.6; }
        .form-sub a { color: var(--accent); font-weight: 500; }
        .form-sub a:hover { text-decoration: underline; }

        /* Alerts */
        .alert { padding: 12px 16px; border-radius: var(--radius-sm); font-size: .85rem; margin-bottom: 22px; display: flex; align-items: center; gap: 10px; }
        .alert-error   { background: rgba(220, 38, 38, .08); border: 1px solid rgba(220, 38, 38, .2); color: var(--error); }
        .alert-success { background: rgba(5, 150, 105, .08); border: 1px solid rgba(5, 150, 105, .2); color: var(--success); }
        .alert svg { width: 16px; height: 16px; flex-shrink: 0; }

        /* Form fields */
        .form-group { margin-bottom: 18px; }
        .form-label { display: block; font-size: .82rem; font-weight: 600; color: var(--text); margin-bottom: 7px; }
        .input-wrap { position: relative; }
        .input-icon { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); width: 17px; height: 17px; color: var(--text-light); pointer-events: none; }
        .form-input {
            width: 100%;
            padding: 12px 14px 12px 40px;
            background: var(--bg-card);
            border: 1.5px solid var(--border);
            border-radius: var(--radius-sm);
            font-family: var(--font-body);
            font-size: .88rem;
            color: var(--text);
            outline: none;
            transition: var(--transition);
        }
        .form-input::placeholder { color: var(--text-light); }
        .form-input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-glow); }
        .form-input.error { border-color: var(--error); box-shadow: 0 0 0 3px rgba(220, 38, 38, .1); }

        .pw-toggle {
            position: absolute; right: 13px; top: 50%; transform: translateY(-50%);
            background: none; border: none; cursor: pointer;
            color: var(--text-light); padding: 4px;
            display: flex; align-items: center;
            transition: var(--transition);
        }
        .pw-toggle:hover { color: var(--text); }
        .pw-toggle svg { width: 16px; height: 16px; }

        /* Remember / Forgot row */
        .form-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 22px;
        }
        .checkbox-wrap { display: flex; align-items: center; gap: 8px; cursor: pointer; }
        .checkbox-wrap input[type="checkbox"] { width: 16px; height: 16px; accent-color: var(--accent); cursor: pointer; flex-shrink: 0; }
        .checkbox-label { font-size: .82rem; color: var(--text-muted); }
        .forgot-link { font-size: .82rem; color: var(--accent); font-weight: 500; white-space: nowrap; }
        .forgot-link:hover { text-decoration: underline; }

        /* Submit */
        .btn-submit {
            width: 100%;
            padding: 13px;
            background: var(--accent);
            color: #fff;
            border: none;
            border-radius:8px;
            font-family: var(--font-body);
            font-size: .95rem;
            font-weight: 600;
            cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            transition: var(--transition);
            position: relative; overflow: hidden;
        }
        .btn-submit:hover { background: var(--accent-2); transform:none; box-shadow: 0 8px 24px var(--accent-glow); }
        .btn-submit:active { transform: translateY(0); }
        .btn-submit.loading .btn-text { opacity: 0; }
        .btn-submit .spinner { display: none; width: 18px; height: 18px; border: 2px solid rgba(255,255,255,.3); border-top-color: #fff; border-radius: 50%; animation: spin .7s linear infinite; position: absolute; }
        .btn-submit.loading .spinner { display: block; }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* Divider */
        .divider { display: flex; align-items: center; gap: 12px; margin: 22px 0; }
        .divider-line { flex: 1; height: 1px; background: var(--border); }
        .divider-text { font-size: .8125rem; color: var(--text-light); white-space: nowrap; }

        /* Social logins */
        .social-logins { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .btn-social {
            display: flex; align-items: center; justify-content: center; gap: 8px;
            padding: 11px 14px;
            background: var(--bg-card);
            border: 1.5px solid var(--border);
            border-radius: var(--radius-sm);
            font-family: var(--font-body); font-size: .82rem; font-weight: 500;
            color: var(--text); cursor: pointer;
            transition: var(--transition);
        }
        .btn-social:hover { border-color: rgba(23,61,255,.3); background: #fff; transform:none; }

        .register-link { text-align: center; margin-top: 24px; font-size: .83rem; color: var(--text-muted); }
        .register-link a { color: var(--accent); font-weight: 600; }
        .register-link a:hover { text-decoration: underline; }

        /* Animations */
        @keyframes fadeInRight { from { opacity: 0; transform: translateX(20px);  } to { opacity: 1; transform: translateX(0); } }
        @keyframes fadeInLeft  { from { opacity: 0; transform: translateX(-20px); } to { opacity: 1; transform: translateX(0); } }

        /* Mobile preview banner */
        .mobile-preview-banner {
            display: none;
            background: #1534d6;
            border-radius: var(--radius-lg);
            padding: 20px;
            margin-bottom: 24px;
            position: relative;
            overflow: hidden;
        }
        .mobile-preview-banner::before {
            content: '';
            position: absolute; top: -40px; left: -40px;
            width: 200px; height: 200px;
            background: radial-gradient(circle, rgba(23,61,255,.4) 0%, transparent 70%);
            pointer-events: none;
        }
        .mpb-inner { position: relative; z-index: 1; display: flex; gap: 12px; align-items: center; }
        .mpb-cards { display: flex; gap: 6px; flex-shrink: 0; }
        .mpb-card {
            width: 48px; height: 62px;
            background: rgba(255,255,255,.08);
            border: 1px solid rgba(255,255,255,.14);
            border-radius: 10px;
            padding: 8px 6px;
            display: flex; flex-direction: column; gap: 4px;
        }
        .mpb-card:last-child { background: rgba(23,61,255,.3); border-color: rgba(23,61,255,.5); }
        .mpb-dot { width: 14px; height: 14px; border-radius: 50%; background: rgba(255,255,255,.2); }
        .mpb-line { height: 4px; border-radius: 2px; background: rgba(255,255,255,.15); }
        .mpb-line.a { background: rgba(23,61,255,.6); width: 70%; }
        .mpb-line.b { width: 90%; } .mpb-line.c { width: 60%; }
        .mpb-text { flex: 1; }
        .mpb-text blockquote { font-family: var(--font-display); font-size: 1.05rem; color: #fff; line-height: 1.5; margin: 0; }
        .mpb-author { display: flex; align-items: center; gap: 7px; }
        .mpb-avatar { width: 24px; height: 24px; border-radius: 50%; background: var(--accent); display: flex; align-items: center; justify-content: center; font-size: .8125rem; font-weight: 600; color: #fff; flex-shrink: 0; }
        .mpb-name { font-size: .8125rem; font-weight: 600; color: rgba(255,255,255,.7); }
        .mpb-role { font-size: .8125rem; color: rgba(255,255,255,.35); }

        /* ============================================================
           RESPONSIVE — TABLET (≤ 1024px)
        ============================================================ */
        @media (max-width: 1024px) {
            .panel-left { padding: 32px 32px; }
            .preview-stack { width: 260px; height: 300px; }
            .preview-card { width: 230px; }
        }

        /* ============================================================
           RESPONSIVE — MOBILE (≤ 860px)
           On masque le panel gauche et on affiche tout en une colonne
        ============================================================ */
        @media (max-width: 860px) {
            .login-layout { grid-template-columns: 1fr; }
            .panel-left { display: none; }

            .panel-right {
                min-height: calc(100vh - var(--nav-h) - 12px);
                padding: 32px 24px 48px;
                justify-content: flex-start;
            }

            .form-container { max-width: 100%; }

            /* Afficher le banner de preview */
            .mobile-preview-banner { display: block; margin-top: 20px; }

            .form-title { font-size: 1.85rem; }
        }

        /* ============================================================
           RESPONSIVE — HAMBURGER visible ≤ 768px
        ============================================================ */
        @media (max-width: 768px) {
            /* Sur mobile, on cache le bouton "S'inscrire" dans la nav pour garder l'espace */
            /* iOS zoome automatiquement la page si un champ de formulaire a une police
               de moins de 16px au focus, ce qui casse la mise en page — on l'empêche ici */
            .form-input { font-size: 1rem; }
        }

        /* ============================================================
           RESPONSIVE — SMALL MOBILE (≤ 480px)
        ============================================================ */
        @media (max-width: 480px) {
            :root { --nav-h: 58px; }


            .panel-right { padding: 24px 16px 40px; }

            .form-title { font-size: 1.55rem; }
            .form-row { flex-direction: column; align-items: flex-start; gap: 10px; }
            .social-logins { grid-template-columns: 1fr; }

            .mpb-inner { flex-direction: column; gap: 14px; }
            .mpb-cards { justify-content: center; }
            .mpb-text blockquote { font-size: 1.05rem; }
        }

        /* ============================================================
           RESPONSIVE — VERY SMALL (≤ 360px)
        ============================================================ */
        @media (max-width: 360px) {
            .panel-right { padding: 20px 12px 36px; }
            .form-title { font-size: 1.4rem; }
            .btn-submit { font-size: .87rem; padding: 12px; }
            .mobile-preview-banner { padding: 16px; }
        }
    </style>
</head>
<body>

<!-- ============================================================
     NAVBAR FIXE — identique à accueil.php
============================================================ -->
<!-- ============================================================
     BANNIÈRE D'ANNONCE
============================================================ -->
<?php require app_path('Legacy/pub__entete.php'); ?>

<!-- ============================================================
     LAYOUT PRINCIPAL
============================================================ -->
<div class="login-layout">

    <!-- LEFT PANEL (desktop uniquement) -->
    <div class="panel-left">
        <div class="dot-grid"></div>

        <!-- Tagline dans le panel gauche à la place du logo (déjà dans la nav) -->
        <div class="panel-tagline">
            <p>Rejoignez la plateforme</p>
            <h2>CV, lettres et portfolio <em>professionnels,</em><br>en quelques minutes</h2>
        </div>

        <?php require resource_path('views/auth/_eventail.php'); ?>

        <div class="panel-quote">
            <blockquote>Vos CV, vos lettres, votre portfolio et vos offres enregistrées vous attendent.</blockquote>
        </div>
    </div>

    <!-- RIGHT PANEL -->
    <div class="panel-right">
        <div class="form-container">

            <!-- FORM HEADER -->
            <div class="form-header">
                <p class="form-eyebrow">Connexion</p>
                <h1 class="form-title">Bon retour<br>parmi nous <em>✦</em></h1>
                <p class="form-sub">
                    Pas encore de compte ?
                    <a href="<?= BASE_PATH ?>/register">Créer un compte gratuit</a>
                </p>
            </div>

            <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <?= htmlspecialchars($error) ?>
            </div>
            <?php include resource_path('views/auth/_oauth-aide.php'); ?>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                <?= htmlspecialchars($success) ?>
            </div>
            <?php endif; ?>

            <!-- Téléphone et tablette : modèles sous le titre, avant le formulaire -->
            <?php $evTel = true; require resource_path('views/auth/_eventail.php'); ?>

            <form method="POST" action="" id="loginForm" novalidate><?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label" for="email">Adresse e-mail</label>
                    <div class="input-wrap">
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                        <input class="form-input <?= !empty($error) ? 'error' : '' ?>"
                            type="email" id="email" name="email"
                            placeholder="vous@exemple.com"
                            value="<?= htmlspecialchars(old('email', '')) ?>"
                            autocomplete="email" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Mot de passe</label>
                    <div class="input-wrap">
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                        <input class="form-input <?= !empty($error) ? 'error' : '' ?>"
                            type="password" id="password" name="password"
                            placeholder="Votre mot de passe"
                            autocomplete="current-password" required>
                        <button type="button" class="pw-toggle" onclick="togglePassword('password', this)" aria-label="Afficher le mot de passe">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <div class="form-row">
                    <label class="checkbox-wrap">
                        <input type="checkbox" name="remember" id="remember">
                        <span class="checkbox-label">Se souvenir de moi pendant 2 jours</span>
                    </label>
                    <a href="<?= BASE_PATH ?>/forgot-password" class="forgot-link">Mot de passe oublié ?</a>
                </div>

                <?= \App\Support\VerificationRobot::case('connexion') ?>

                <button type="submit" class="btn-submit" id="submitBtn">
                    <span class="btn-text">Se connecter</span>
                    <div class="spinner"></div>
                </button>
            </form>

            <div class="divider">
                <div class="divider-line"></div>
                <span class="divider-text">ou continuer avec</span>
                <div class="divider-line"></div>
            </div>

            <div class="social-logins">
                <a href="<?= BASE_PATH ?>/auth/google" class="btn-social">
                    <svg width="17" height="17" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                    </svg>
                    Google
                </a>
                <a href="<?= BASE_PATH ?>/auth/facebook" class="btn-social">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="#1877F2">
                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                    </svg>
                    Facebook
                </a>
            </div>

            <p class="register-link">
                Nouveau sur <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?> ?
                <a href="<?= BASE_PATH ?>/register">Créer un compte gratuit →</a>
            </p>

            <div style="margin-top:20px;padding:14px 16px;background:rgba(23,61,255,.07);border:1px solid rgba(23,61,255,.15);border-radius:14px;text-align:center">
              <div style="font-size:.8125rem;font-weight:600;color:var(--accent);margin-bottom:6px">Découvrir la communauté</div>
              <div style="font-size:.82rem;color:var(--text-muted);margin-bottom:10px;line-height:1.5">Regardez les portfolios publiés par les autres membres et inspirez-vous-en.</div>
              <a href="<?= BASE_PATH ?>/utilisateur/social" style="display:inline-flex;align-items:center;gap:7px;padding:9px 18px;border-radius:10px;background:#173dff;color:#fff;font-size:.8125rem;font-weight:600;text-decoration:none;box-shadow:0 4px 14px rgba(23,61,255,.3)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
                Voir les portfolios
              </a>
            </div>

            <!-- MOBILE ONLY: version compacte du panel gauche -->
            <div class="mobile-preview-banner">
                <div class="mpb-inner">
                    <div class="mpb-text">
                        <blockquote>Vos CV, vos lettres, votre portfolio et vos offres enregistrées vous attendent.</blockquote>
                    </div>
                </div>
            </div>

        </div><!-- /.form-container -->
    </div><!-- /.panel-right -->

</div><!-- /.login-layout -->

<script>
// Toggle password visibility
function togglePassword(id, btn) {
    const input = document.getElementById(id);
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    btn.innerHTML = isHidden
        ? `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="16" height="16"><path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>`
        : `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="16" height="16"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>`;
}

// Form validation + loading state
document.getElementById('loginForm').addEventListener('submit', function(e) {
    let valid = true;
    document.querySelectorAll('.form-input').forEach(i => i.classList.remove('error'));
    const email = document.getElementById('email').value.trim();
    const pass  = document.getElementById('password').value.trim();
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        document.getElementById('email').classList.add('error');
        valid = false;
    }
    if (!pass) {
        document.getElementById('password').classList.add('error');
        valid = false;
    }
    if (!valid) { e.preventDefault(); return; }
    const btn = document.getElementById('submitBtn');
    btn.classList.add('loading');
    btn.disabled = true;
});
</script>
<?php require_once app_path('Legacy/pub__footer_public.php'); ?>
</body>
</html>