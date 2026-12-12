<?php
$error = $errors->first() ?: null; $success = session('status'); $dynamicAppName = getAppName(); $announceHtml = firstFreeAnnounceHtml(); $email = old('email', ''); $oauthMethod = null; $oauthLabel = '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mot de passe oublié – <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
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
            --accent: #6D28D9;
            --accent-2: #7C3AED;
            --accent-glow: rgba(109, 40, 217, .2);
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
           NAVBAR FIXE — identique à accueil.php / login.php
        ============================================================ */
        .nav {
            position: fixed;
            top: 12px;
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
        .nav-logo-icon svg { width: 18px; height: 18px; stroke: #fff; fill: none; stroke-width: 2.5; }
        .nav-actions { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 9px 18px;
            border-radius: 50px;
            font-family: var(--font-body);
            font-weight: 500;
            font-size: .85rem;
            transition: var(--transition);
            white-space: nowrap;
            cursor: pointer;
            border: none;
        }
        .btn-primary { background: var(--accent); color: #fff; }
        .btn-primary:hover { background: var(--accent-2); transform: translateY(-1px); box-shadow: 0 8px 24px var(--accent-glow); }
        .btn-outline { background: transparent; color: var(--text); border: 1.5px solid var(--border); }
        .btn-outline:hover { background: var(--bg-card); border-color: var(--accent); color: var(--accent); }
        .btn-arrow::after { content: '→'; transition: transform .2s; margin-left: 2px; }
        .btn-arrow:hover::after { transform: translateX(4px); }
        .hamburger { display: none; flex-direction: column; gap: 5px; width: 28px; cursor: pointer; padding: 4px; }
        .hamburger span { display: block; height: 2px; background: var(--text); border-radius: 2px; transition: var(--transition); }
        .mobile-menu {
            display: none;
            position: fixed;
            top: calc(var(--nav-h) + 20px);
            left: 16px; right: 16px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 16px;
            z-index: 999;
            box-shadow: var(--shadow-lg);
        }
        .mobile-menu.open { display: block; }
        .mobile-menu-actions { display: flex; flex-direction: column; gap: 8px; padding-top: 12px; border-top: 1px solid var(--border); }
        .mobile-menu-actions .btn { width: 100%; }

        /* ============================================================
           LAYOUT PRINCIPAL — deux colonnes
        ============================================================ */
        .page-layout {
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
            padding: 48px 48px 48px;
        }
        .dot-grid {
            position: absolute;
            inset: 0;
            background-image: radial-gradient(circle, rgba(255,255,255,.07) 1px, transparent 1px);
            background-size: 28px 28px;
            pointer-events: none;
        }
        .panel-tagline {
            position: relative;
            z-index: 1;
            margin-top: 24px;
        }
        .panel-tagline p {
            font-size: .8rem;
            font-weight: 600;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: var(--accent);
            margin-bottom: 10px;
        }
        .panel-tagline h2 {
            font-family: var(--font-display);
            font-size: 2.2rem;
            line-height: 1.2;
            color: #fff;
        }
        .panel-tagline h2 em { color: rgba(255,255,255,.45); font-style: italic; }

        /* Icône centrale illustrative */
        .panel-icon-area {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            flex: 1;
            gap: 24px;
            padding: 40px 0;
        }
        .panel-icon-circle {
            width: 100px; height: 100px;
            background: rgba(109, 40, 217, .18);
            border: 1px solid rgba(109, 40, 217, .35);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .panel-icon-circle svg { width: 44px; height: 44px; stroke: var(--accent); fill: none; stroke-width: 1.5; }
        .panel-steps {
            display: flex;
            flex-direction: column;
            gap: 16px;
            width: 100%;
            max-width: 320px;
        }
        .step-item {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .step-num {
            width: 28px; height: 28px;
            border-radius: 50%;
            background: rgba(109, 40, 217, .2);
            border: 1px solid rgba(109, 40, 217, .35);
            color: var(--accent);
            font-size: .75rem;
            font-weight: 700;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .step-text { font-size: .85rem; color: rgba(255,255,255,.55); line-height: 1.4; }
        .step-text strong { color: rgba(255,255,255,.85); font-weight: 500; }

        .panel-quote {
            position: relative;
            z-index: 1;
            background: rgba(255,255,255,.05);
            border: 1px solid rgba(255,255,255,.09);
            border-radius: var(--radius);
            padding: 20px 24px;
        }
        .panel-quote blockquote {
            font-family: var(--font-display);
            font-size: 1rem;
            color: rgba(255,255,255,.75);
            font-style: italic;
            line-height: 1.6;
            margin-bottom: 14px;
        }
        .panel-quote-author { display: flex; align-items: center; gap: 10px; }
        .quote-avatar {
            width: 34px; height: 34px;
            background: linear-gradient(135deg, var(--accent), #DB2777);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: .7rem; font-weight: 700; color: #fff;
            flex-shrink: 0;
        }
        .quote-name { font-size: .82rem; font-weight: 600; color: rgba(255,255,255,.85); }
        .quote-role { font-size: .75rem; color: rgba(255,255,255,.38); }

        /* ============================================================
           RIGHT PANEL
        ============================================================ */
        .panel-right {
            background: var(--bg-card);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px 40px;
        }
        .form-container { width: 100%; max-width: 420px; }

        .form-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(109, 40, 217, .08);
            border: 1px solid rgba(109, 40, 217, .18);
            border-radius: 50px;
            padding: 5px 12px;
            font-size: .75rem;
            font-weight: 600;
            color: var(--accent);
            margin-bottom: 20px;
        }
        .form-title {
            font-family: var(--font-display);
            font-size: 2rem;
            font-weight: 400;
            line-height: 1.15;
            margin-bottom: 8px;
        }
        .form-subtitle { font-size: .9rem; color: var(--text-muted); line-height: 1.55; margin-bottom: 32px; }

        .form-group { margin-bottom: 20px; }
        .form-label {
            display: block;
            font-size: .78rem;
            font-weight: 600;
            color: var(--text-muted);
            letter-spacing: .03em;
            text-transform: uppercase;
            margin-bottom: 7px;
        }
        .form-input {
            width: 100%;
            padding: 12px 16px;
            background: var(--bg);
            border: 1.5px solid var(--border);
            border-radius: var(--radius-sm);
            font-family: var(--font-body);
            font-size: .95rem;
            color: var(--text);
            transition: var(--transition);
            outline: none;
        }
        .form-input:focus { border-color: var(--accent); background: #fff; box-shadow: 0 0 0 3px var(--accent-glow); }
        .form-input::placeholder { color: var(--text-light); }
        .form-input.error { border-color: var(--error); background: rgba(220,38,38,.04); }

        .alert {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 16px;
            border-radius: var(--radius-sm);
            font-size: .875rem;
            margin-bottom: 22px;
        }
        .alert-error { background: rgba(220,38,38,.06); border: 1px solid rgba(220,38,38,.2); color: #DC2626; }
        .alert-success { background: rgba(5,150,105,.06); border: 1px solid rgba(5,150,105,.2); color: #059669; }

        .btn-submit {
            width: 100%;
            padding: 14px;
            background: var(--accent);
            color: #fff;
            border: none;
            border-radius: var(--radius);
            font-family: var(--font-body);
            font-size: .95rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 4px;
        }
        .btn-submit:hover { background: var(--accent-2); transform: translateY(-2px); box-shadow: 0 10px 32px var(--accent-glow); }
        .btn-submit:active { transform: translateY(0); }
        .btn-submit.loading { opacity: .7; pointer-events: none; }

        .back-link {
            display: flex;
            align-items: center;
            gap: 6px;
            justify-content: center;
            margin-top: 24px;
            font-size: .875rem;
            color: var(--text-muted);
            transition: var(--transition);
        }
        .back-link:hover { color: var(--accent); }
        .back-link svg { width: 15px; height: 15px; stroke: currentColor; fill: none; stroke-width: 2; }

        /* ============================================================
           SUCCESS STATE
        ============================================================ */
        .success-state { text-align: center; padding: 20px 0; }
        .success-icon {
            width: 72px; height: 72px;
            background: rgba(5,150,105,.1);
            border: 1px solid rgba(5,150,105,.25);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 20px;
        }
        .success-icon svg { width: 32px; height: 32px; stroke: #059669; fill: none; stroke-width: 2; }
        .success-state h3 { font-family: var(--font-display); font-size: 1.6rem; margin-bottom: 10px; }
        .success-state p { font-size: .9rem; color: var(--text-muted); line-height: 1.6; margin-bottom: 28px; }

        /* ============================================================
           RESPONSIVE
        ============================================================ */
        @media (max-width: 768px) {
            .page-layout { grid-template-columns: 1fr; }
            .panel-left { display: none; }
            .panel-right { padding: 32px 24px 48px; align-items: flex-start; padding-top: 32px; }
        }
        @media (max-width: 480px) {
            :root { --nav-h: 58px; }
            .nav { top: 8px; width: calc(100% - 24px); border-radius: 20px; }
            .nav-inner { padding: 0 14px; }
            .hamburger { display: flex; }
            .nav-actions .btn-outline { display: none; }
            .nav-actions .btn-primary { padding: 8px 14px; font-size: .8rem; }
        }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="nav" id="navbar">
    <div class="nav-inner">
        <a href="<?= BASE_PATH ?>/" class="nav-logo">
            <div class="nav-logo-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
                    <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
                </svg>
            </div>
            <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?>
        </a>
        <div class="nav-actions">
            <a href="<?= BASE_PATH ?>/" class="btn btn-primary btn-arrow">Accueil</a>
            <a href="<?= BASE_PATH ?>/login" class="btn btn-outline">Connexion</a>
        </div>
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

<!-- LAYOUT PRINCIPAL -->
<div class="page-layout">

    <!-- LEFT PANEL -->
    <div class="panel-left">
        <div class="dot-grid"></div>

        <div class="panel-tagline">
            <p>Récupération de compte</p>
            <h2>Retrouvez l'accès <em>à votre</em><br>espace en un clic</h2>
        </div>

        <div class="panel-icon-area">
            <div class="panel-icon-circle">
                <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
            </div>
            <div class="panel-steps">
                <div class="step-item">
                    <div class="step-num">1</div>
                    <div class="step-text"><strong>Saisissez votre email</strong> — celui avec lequel vous vous êtes inscrit.</div>
                </div>
                <div class="step-item">
                    <div class="step-num">2</div>
                    <div class="step-text"><strong>Consultez votre boîte mail</strong> — vous recevrez un code à 6 chiffres.</div>
                </div>
                <div class="step-item">
                    <div class="step-num">3</div>
                    <div class="step-text"><strong>Créez un nouveau mot de passe</strong> — et reconnectez-vous immédiatement.</div>
                </div>
            </div>
        </div>

        <div class="panel-quote">
            <blockquote>"En moins de 2 minutes j'avais retrouvé l'accès à mon compte. Le processus est vraiment simple et rapide."</blockquote>
            <div class="panel-quote-author">
                <div class="quote-avatar">FD</div>
                <div>
                    <div class="quote-name">Fatou Dieng</div>
                    <div class="quote-role">Graphiste · Dakar</div>
                </div>
            </div>
        </div>
    </div>

    <!-- RIGHT PANEL -->
    <div class="panel-right">
        <div class="form-container">

            <?php if ($success): ?>
            <!-- SUCCESS STATE -->
            <div class="success-state">
                <div class="success-icon">
                    <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                </div>
                <h3>Email envoyé !</h3>
                <p><?= htmlspecialchars($success) ?></p>
                <a href="<?= BASE_PATH ?>/login" class="btn btn-primary" style="display:inline-flex;padding:12px 28px;">
                    ← Retour à la connexion
                </a>
                <p style="margin-top:14px;font-size:.8rem;color:var(--text-light);">Vérifiez aussi vos spams si vous ne trouvez pas l'email.</p>
            </div>

            <?php elseif ($oauthMethod): ?>
            <?php $oauthLabel = $oauthMethod === 'google' ? 'Google' : 'Facebook'; ?>
            <!-- COMPTE SOCIAL : pas de mot de passe à réinitialiser -->
            <div class="success-state">
                <div class="success-icon" style="background:rgba(109,40,217,.08);border-color:rgba(109,40,217,.25);">
                    <svg viewBox="0 0 24 24" style="stroke:var(--accent);"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                </div>
                <h3>Compte <?= $oauthLabel ?></h3>
                <p style="margin-bottom:16px;">
                    L'adresse <strong><?= htmlspecialchars($email) ?></strong> a été créée avec <strong><?= $oauthLabel ?></strong>.
                    Ce compte n'a donc pas de mot de passe : <strong>aucun email de réinitialisation n'a été envoyé</strong>.
                </p>
                <p style="margin-bottom:24px;text-align:left;background:var(--bg);border:1px solid var(--border);border-radius:var(--radius-sm);padding:14px 16px;">
                    <strong>Pour vous connecter :</strong><br>
                    1. Allez sur la page de connexion.<br>
                    2. Cliquez sur le bouton <strong>« <?= $oauthLabel ?> »</strong> (et non sur le formulaire email / mot de passe).<br>
                    3. Choisissez le compte <?= $oauthLabel ?> utilisant cette adresse email.
                </p>
                <a href="<?= BASE_PATH ?>/auth/<?= $oauthMethod ?>" class="btn btn-primary" style="display:flex;padding:13px 28px;margin-bottom:10px;">
                    Continuer avec <?= $oauthLabel ?>
                </a>
                <a href="<?= BASE_PATH ?>/login" class="btn btn-outline" style="display:flex;padding:12px 28px;">
                    ← Retour à la connexion
                </a>
            </div>

            <?php else: ?>
            <!-- FORM STATE -->
            <div class="form-badge">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                Récupération de compte
            </div>

            <h1 class="form-title">Mot de passe<br><em style="color:var(--accent);font-style:italic;">oublié ?</em></h1>
            <p class="form-subtitle">Pas de souci. Entrez votre adresse email et nous vous enverrons un <strong>code de vérification à 6 chiffres</strong> pour réinitialiser votre mot de passe.</p>

            <?php if ($error): ?>
            <div class="alert alert-error">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16" style="flex-shrink:0;margin-top:1px;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="" id="forgotForm"><?= csrf_field() ?>
                <div class="form-group">
                    <label class="form-label" for="email">Adresse email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-input"
                        placeholder="votre@email.com"
                        autocomplete="email"
                        required
                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                    >
                </div>

                <button type="submit" class="btn-submit" id="submitBtn">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="17" height="17"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    Envoyer le code de vérification
                </button>
            </form>

            <a href="<?= BASE_PATH ?>/login" class="back-link">
                <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
                Retour à la connexion
            </a>
            <?php endif; ?>

        </div>
    </div>

</div><!-- /.page-layout -->

<?php require_once app_path('Legacy/pub__footer_public.php'); ?>

<script>
const navbar = document.getElementById('navbar');
window.addEventListener('scroll', () => {
    navbar.classList.toggle('scrolled', window.scrollY > 20);
}, { passive: true });

function toggleMenu() {
    document.getElementById('mobileMenu').classList.toggle('open');
}
document.addEventListener('click', (e) => {
    const menu      = document.getElementById('mobileMenu');
    const hamburger = document.getElementById('hamburger');
    if (menu && menu.classList.contains('open') && !menu.contains(e.target) && !hamburger.contains(e.target)) {
        menu.classList.remove('open');
    }
});

const form = document.getElementById('forgotForm');
if (form) {
    form.addEventListener('submit', function(e) {
        const email = document.getElementById('email').value.trim();
        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            document.getElementById('email').classList.add('error');
            e.preventDefault();
            return;
        }
        const btn = document.getElementById('submitBtn');
        btn.classList.add('loading');
        btn.disabled = true;
    });
}
</script>
</body>
</html>
