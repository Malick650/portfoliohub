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
            --nav-h: 4rem;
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
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .5rem;
            padding: .5625rem 1.125rem;
            border-radius:.5rem;
            font-family: var(--font-body);
            font-weight: 500;
            font-size: .875rem;
            transition: var(--transition);
            white-space: nowrap;
            cursor: pointer;
            border: none;
        }
        .btn-primary { background: var(--accent); color: #fff; }
        .btn-primary:hover { background: var(--accent-2); transform:none; box-shadow: 0 8px 24px var(--accent-glow); }
        .btn-outline { background: transparent; color: var(--text); border: 1.5px solid var(--border); }
        .btn-outline:hover { background: var(--bg-card); border-color: var(--accent); color: var(--accent); }
        .btn-arrow::after { content: '→'; transition: transform .2s; margin-left: .125rem; }
        .btn-arrow:hover::after { transform: translateX(4px); }

        /* ============================================================
           LAYOUT PRINCIPAL — deux colonnes
        ============================================================ */
        .page-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 100vh;
            padding-top: calc(var(--nav-h) + .75rem);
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
            padding: 3rem 3rem 3rem;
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
            margin-top: 1.5rem;
        }
        .panel-tagline p {
            font-size: .875rem;
            font-weight: 600;
            letter-spacing:0;
            text-transform:none;
            color: #fff;
            margin-bottom: .625rem;
        }
        .panel-tagline h2 {
            font-family: var(--font-display);
            font-size: 2.2rem;
            line-height: 1.2;
            color: #fff;
        }
        .panel-tagline h2 em { color: #fff; font-style: normal; }

        /* Icône centrale illustrative */
        .panel-icon-area {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            flex: 1;
            gap: 1.5rem;
            padding: 2.5rem 0;
        }
        .panel-icon-circle {
            width: 6.25rem; height: 6.25rem;
            background: #fff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .panel-icon-circle svg { width: 2.75rem; height: 2.75rem; stroke: var(--accent); fill: none; stroke-width: 1.5; }
        .panel-steps {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            width: 100%;
            max-width: 27.5rem;
        }
        .step-item {
            display: flex;
            align-items: center;
            gap: .875rem;
        }
        .step-num {
            width: 2.375rem; height: 2.375rem;
            border-radius: 50%;
            background: #fff;
            color: var(--accent);
            font-size: 1rem;
            font-weight: 600;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .step-text { font-size: 1.05rem; color: #e4e9ff; line-height: 1.4; }
        .step-text strong { color: #fff; font-weight: 600; }

        .panel-quote {
            position: relative;
            z-index: 1;
            background: rgba(255,255,255,.05);
            border: 1px solid rgba(255,255,255,.09);
            border-radius: var(--radius);
            padding: 1.25rem 1.5rem;
        }
        .panel-quote blockquote {
            font-family: var(--font-display);
            font-size: 1rem;
            color: rgba(255,255,255,.75);
            
            line-height: 1.6;
            margin-bottom: .875rem;
        }
        .panel-quote-author { display: flex; align-items: center; gap: .625rem; }
        .quote-avatar {
            width: 2.125rem; height: 2.125rem;
            background: var(--accent);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: .875rem; font-weight: 600; color: #fff;
            flex-shrink: 0;
        }
        .quote-name { font-size: .875rem; font-weight: 600; color: rgba(255,255,255,.85); }
        .quote-role { font-size: .875rem; color: rgba(255,255,255,.38); }

        /* ============================================================
           RIGHT PANEL
        ============================================================ */
        .panel-right {
            background: var(--bg-card);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 3rem 2.5rem;
        }
        .form-container { width: 100%; max-width: 26.25rem; }

        .form-badge {
            display: inline-flex;
            align-items: center;
            gap: .375rem;
            background: rgba(23,61,255, .08);
            border: 1px solid rgba(23,61,255, .18);
            border-radius:.5rem;
            padding: .3125rem .75rem;
            font-size: .875rem;
            font-weight: 600;
            color: var(--accent);
            margin-bottom: 1.25rem;
        }
        .form-title {
            font-family: var(--font-display);
            font-size: 2rem;
            font-weight: 600;
            line-height: 1.15;
            margin-bottom: .5rem;
        }
        .form-subtitle { font-size: .9rem; color: var(--text-muted); line-height: 1.55; margin-bottom: 2rem; }

        .form-group { margin-bottom: 1.25rem; }
        .form-label {
            display: block;
            font-size: .875rem;
            font-weight: 600;
            color: var(--text-muted);
            letter-spacing:0;
            text-transform:none;
            margin-bottom: .4375rem;
        }
        .form-input {
            width: 100%;
            padding: .75rem 1rem;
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
            gap: .625rem;
            padding: .75rem 1rem;
            border-radius: var(--radius-sm);
            font-size: .875rem;
            margin-bottom: 1.375rem;
        }
        .alert-error { background: rgba(220,38,38,.06); border: 1px solid rgba(220,38,38,.2); color: #DC2626; }
        .alert-success { background: rgba(5,150,105,.06); border: 1px solid rgba(5,150,105,.2); color: #059669; }

        .btn-submit {
            width: 100%;
            padding: .875rem;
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
            gap: .5rem;
            margin-top: .25rem;
        }
        .btn-submit:hover { background: var(--accent-2); transform:none; box-shadow: 0 10px 32px var(--accent-glow); }
        .btn-submit:active { transform: translateY(0); }
        .btn-submit.loading { opacity: .7; pointer-events: none; }

        .back-link {
            display: flex;
            align-items: center;
            gap: .375rem;
            justify-content: center;
            margin-top: 1.5rem;
            font-size: .875rem;
            color: var(--text-muted);
            transition: var(--transition);
        }
        .back-link:hover { color: var(--accent); }
        .back-link svg { width: .9375rem; height: .9375rem; stroke: currentColor; fill: none; stroke-width: 2; }

        /* ============================================================
           SUCCESS STATE
        ============================================================ */
        .success-state { text-align: center; padding: 1.25rem 0; }
        .success-icon {
            width: 4.5rem; height: 4.5rem;
            background: rgba(5,150,105,.1);
            border: 1px solid rgba(5,150,105,.25);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 1.25rem;
        }
        .success-icon svg { width: 2rem; height: 2rem; stroke: #059669; fill: none; stroke-width: 2; }
        .success-state h3 { font-family: var(--font-display); font-size: 1.6rem; margin-bottom: .625rem; }
        .success-state p { font-size: .9rem; color: var(--text-muted); line-height: 1.6; margin-bottom: 1.75rem; }

        /* ============================================================
           RESPONSIVE
        ============================================================ */
        @media (max-width: 768px) {
            .page-layout { grid-template-columns: 1fr; }
            .panel-left { display: none; }
            .panel-right { padding: 2rem 1.5rem 3rem; align-items: flex-start; padding-top: 2rem; }
        }
        @media (max-width: 480px) {
            :root { --nav-h: 3.625rem; }
        }
    </style>
</head>
<body>

<?php require app_path('Legacy/pub__entete.php'); ?>

<!-- LAYOUT PRINCIPAL -->
<div class="page-layout">

    <!-- LEFT PANEL -->
    <div class="panel-left">
        <div class="dot-grid"></div>

        <div class="panel-tagline">
            <p>Récupération de compte</p>
            <h2>Retrouvez l’accès<br>à votre espace</h2>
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
                <a href="<?= BASE_PATH ?>/login" class="btn btn-primary" style="display:inline-flex;padding:.75rem 1.75rem;">
                    ← Retour à la connexion
                </a>
                <p style="margin-top:.875rem;font-size:.875rem;color:var(--text-light);">Vérifiez aussi vos spams si vous ne trouvez pas l'email.</p>
            </div>

            <?php elseif ($oauthMethod): ?>
            <?php $oauthLabel = $oauthMethod === 'google' ? 'Google' : 'Facebook'; ?>
            <!-- COMPTE SOCIAL : pas de mot de passe à réinitialiser -->
            <div class="success-state">
                <div class="success-icon" style="background:rgba(23,61,255,.08);border-color:rgba(23,61,255,.25);">
                    <svg viewBox="0 0 24 24" style="stroke:var(--accent);"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                </div>
                <h3>Compte <?= $oauthLabel ?></h3>
                <p style="margin-bottom:1rem;">
                    L'adresse <strong><?= htmlspecialchars($email) ?></strong> a été créée avec <strong><?= $oauthLabel ?></strong>.
                    Ce compte n'a donc pas de mot de passe : <strong>aucun email de réinitialisation n'a été envoyé</strong>.
                </p>
                <p style="margin-bottom:1.5rem;text-align:left;background:var(--bg);border:1px solid var(--border);border-radius:var(--radius-sm);padding:.875rem 1rem;">
                    <strong>Pour vous connecter :</strong><br>
                    1. Allez sur la page de connexion.<br>
                    2. Cliquez sur le bouton <strong>« <?= $oauthLabel ?> »</strong> (et non sur le formulaire email / mot de passe).<br>
                    3. Choisissez le compte <?= $oauthLabel ?> utilisant cette adresse email.
                </p>
                <a href="<?= BASE_PATH ?>/auth/<?= $oauthMethod ?>" class="btn btn-primary" style="display:flex;padding:.8125rem 1.75rem;margin-bottom:.625rem;">
                    Continuer avec <?= $oauthLabel ?>
                </a>
                <a href="<?= BASE_PATH ?>/login" class="btn btn-outline" style="display:flex;padding:.75rem 1.75rem;">
                    ← Retour à la connexion
                </a>
            </div>

            <?php else: ?>
            <!-- FORM STATE -->
            <div class="form-badge">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                Récupération de compte
            </div>

            <h1 class="form-title">Mot de passe oublié ?</h1>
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

                <?= \App\Support\VerificationRobot::case('mot-de-passe') ?>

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
