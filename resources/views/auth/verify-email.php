<?php
$error = $errors->first() ?: null; $success = session('status'); $dynamicAppName = getAppName(); $announceHtml = firstFreeAnnounceHtml(); $isPostPayment = false; $maskedEmail = $maskedEmail ?? ''; $expiresIn = $expiresIn ?? 900;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérification de l'email – <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --bg: #F2F1EF; --bg-card: #FFFFFF; --dark: #0D0C0A;
            --text: #1A1916; --text-muted: #6B6860; --text-light: #6B6860;
            --accent: #173dff; --accent-2: #1230d6; --accent-glow: rgba(23,61,255,.2);
            --border: rgba(0,0,0,.08); --error: #DC2626; --success: #059669;
            --radius: 16px; --radius-sm: 10px; --radius-lg: 28px;
            --font-display: 'Instrument Serif', Georgia, serif;
            --font-body: 'DM Sans', sans-serif;
            --transition: all .3s cubic-bezier(.4,0,.2,1);
            --nav-h: 64px;
        }
        html { height: 100%; scroll-behavior: smooth; }
        body { font-family: var(--font-body); background: var(--bg); color: var(--text); min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 100px 16px 40px; }
        a { text-decoration: none; color: inherit; }

        /* NAVBAR */
        .nav { position: fixed; top: 12px; left: 50%; transform: translateX(-50%); width: calc(100% - 32px); max-width: 1080px; background: rgba(242,241,239,.88); backdrop-filter: blur(20px); border: 1px solid var(--border); border-radius: var(--radius-lg); height: var(--nav-h); z-index: 1000; }
        .nav-inner { display: flex; align-items: center; justify-content: space-between; height: 100%; padding: 0 20px; }
        .nav-logo { display: flex; align-items: center; gap: 10px; font-weight: 600; font-size: 1.05rem; }
        .nav-logo-icon { width: 34px; height: 34px; background: var(--accent); border-radius: 10px; display: flex; align-items: center; justify-content: center; }
        .nav-logo-icon svg { width: 18px; height: 18px; stroke: #fff; fill: none; stroke-width: 2.5; }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 9px 18px; border-radius: 50px; font-family: var(--font-body); font-weight: 500; font-size: .85rem; transition: var(--transition); white-space: nowrap; cursor: pointer; border: none; }
        .btn-ghost { background: transparent; color: var(--text); }
        .btn-ghost:hover { background: rgba(0,0,0,.05); }
        .btn-primary { background: var(--accent); color: #fff; }
        .btn-primary:hover { background: var(--accent-2); }

        /* CARD */
        .card {
            background: var(--bg-card);
            border-radius: 24px;
            border: 1px solid var(--border);
            box-shadow: 0 16px 64px rgba(0,0,0,.08);
            padding: 48px 44px;
            width: 100%;
            max-width: 480px;
            text-align: center;
        }
        .card-icon {
            width: 64px; height: 64px;
            background: #F1F4FF;
            border-radius: 18px;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 24px;
            border: 1px solid #CFD8FF;
        }
        .card-icon svg { width: 28px; height: 28px; stroke: var(--accent); fill: none; stroke-width: 2; }
        .card h1 { font-size: 1.5rem; font-weight: 700; color: var(--text); margin-bottom: 10px; }
        .card p { color: var(--text-muted); font-size: .9rem; line-height: 1.6; margin-bottom: 32px; }
        .email-badge {
            display: inline-flex; align-items: center; gap: 6px;
            background: #F1F4FF; color: var(--accent);
            border: 1px solid #CFD8FF; border-radius: 50px;
            padding: 5px 14px; font-size: .82rem; font-weight: 600;
            margin-bottom: 32px;
        }

        /* OTP INPUTS */
        .otp-group {
            display: flex; gap: 10px; justify-content: center;
            margin-bottom: 28px;
        }
        .otp-input {
            width: 52px; height: 62px;
            border: 2px solid var(--border);
            border-radius: 12px;
            background: var(--bg);
            font-family: var(--font-body);
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--accent);
            text-align: center;
            transition: var(--transition);
            outline: none;
        }
        .otp-input:focus {
            border-color: var(--accent);
            background: #fff;
            box-shadow: 0 0 0 3px var(--accent-glow);
        }
        .otp-input.has-value { border-color: var(--accent); background: #F1F4FF; }
        .otp-input.error-field { border-color: var(--error); background: #FFF5F5; }

        /* TIMER */
        .timer-bar { margin-bottom: 24px; }
        .timer-text { font-size: .8rem; color: var(--text-light); margin-bottom: 8px; }
        .timer-text span { font-weight: 700; color: var(--text-muted); }
        .timer-progress { height: 4px; background: var(--border); border-radius: 2px; overflow: hidden; }
        .timer-fill { height: 100%; background: var(--accent); border-radius: 2px; transition: width .5s linear; }

        /* ALERT */
        .alert { display: flex; align-items: flex-start; gap: 10px; padding: 14px 16px; border-radius: var(--radius-sm); font-size: .875rem; margin-bottom: 20px; text-align: left; }
        .alert-error { background: #FEF2F2; border: 1px solid #FECACA; color: #B91C1C; }
        .alert-success { background: #F0FDF4; border: 1px solid #A7F3D0; color: #047857; }
        .alert svg { flex-shrink: 0; width: 16px; height: 16px; margin-top: 1px; }

        /* SUBMIT BTN */
        .btn-submit {
            width: 100%; padding: 14px; border-radius: 50px;
            background: var(--accent);
            color: #fff; font-size: 1rem; font-weight: 700;
            border: none; cursor: pointer; transition: var(--transition);
            box-shadow: 0 4px 20px rgba(23,61,255,.3);
            margin-bottom: 20px;
        }
        .btn-submit:hover { transform: translateY(-1px); box-shadow: 0 8px 28px rgba(23,61,255,.4); }
        .btn-submit:disabled { opacity: .6; cursor: not-allowed; transform: none; }

        .resend-link { font-size: .85rem; color: var(--text-muted); }
        .resend-link a { color: var(--accent); font-weight: 600; }
        .resend-link a:hover { text-decoration: underline; }

        .back-link { margin-top: 24px; display: block; font-size: .82rem; color: var(--text-light); }
        .back-link a { color: var(--text-muted); font-weight: 500; }
        .back-link a:hover { color: var(--accent); }

        @media (max-width: 520px) {
            .card { padding: 32px 20px; }
            .otp-input { width: 42px; height: 52px; font-size: 1.3rem; }
        }
    </style>
</head>
<body>

<!-- NAV -->
<nav class="nav" id="navbar">
    <div class="nav-inner">
        <a href="<?= BASE_PATH ?>/" class="nav-logo">
            <div class="nav-logo-icon">
                <?= \App\Support\Ui\Plateforme::symbole() ?>
            </div>
            <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?>
        </a>
        <div>
            <a href="<?= BASE_PATH ?>/register" class="btn btn-ghost">← Retour</a>
        </div>
    </div>
</nav>

<!-- CARD -->
<div class="card">
    <div class="card-icon">
        <svg viewBox="0 0 24 24"><path d="M22 13V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h9"/><path d="m2 6 10 7 10-7"/><circle cx="19" cy="19" r="3"/><path d="m21 21-1.5-1.5"/></svg>
    </div>

    <h1><?= $isPostPayment ? 'Plus qu\'une étape' : 'Vérifiez votre email' ?></h1>
    <p>Nous avons envoyé un code à 6 chiffres à</p>

    <div class="email-badge">
        <svg viewBox="0 0 24 24" width="13" height="13" stroke="currentColor" fill="none" stroke-width="2"><path d="M22 13V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h9"/><path d="m2 6 10 7 10-7"/></svg>
        <?= htmlspecialchars($maskedEmail) ?>
    </div>

    <?php if ($isPostPayment): ?>
    <div class="alert" style="background:rgba(5,150,105,.08);border:1px solid rgba(5,150,105,.25);color:#047857;display:flex;align-items:center;gap:10px;">
        <svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" fill="none" stroke-width="2" style="flex-shrink:0"><polyline points="20 6 9 17 4 12"/></svg>
        Votre paiement est confirmé ! Vérifiez votre email pour accéder à votre tableau de bord.
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="alert alert-error">
        <svg viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <?= $error ?>
    </div>
    <?php endif; ?>

    <?php if ($success): ?>
    <div class="alert alert-success">
        <svg viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        <?= htmlspecialchars($success) ?>
    </div>
    <?php endif; ?>

    <!-- Timer -->
    <div class="timer-bar">
        <div class="timer-text">Code expire dans <span id="timerText">--:--</span></div>
        <div class="timer-progress"><div class="timer-fill" id="timerFill" style="width:100%"></div></div>
    </div>

    <form method="POST" id="otpForm"><?= csrf_field() ?>
        <div class="otp-group">
            <?php for ($i = 1; $i <= 6; $i++): ?>
            <input type="text" name="d<?= $i ?>" id="d<?= $i ?>"
                   class="otp-input <?= $error ? 'error-field' : '' ?>"
                   <?= $i === 1 ? 'maxlength="6"' : 'maxlength="1"' ?> aria-label="Chiffre <?= $i ?> du code" inputmode="numeric" pattern="[0-9]"
                   autocomplete="<?= $i === 1 ? 'one-time-code' : 'off' ?>" required>
            <?php endfor; ?>
        </div>

        <button type="submit" class="btn-submit" id="submitBtn">
            Confirmer mon compte
        </button>
    </form>

    <div class="resend-link">
        Vous n'avez pas reçu le code ?
        <a href="<?= BASE_PATH ?>/verify-email?resend=1">Renvoyer →</a>
    </div>

    <div class="back-link">
        <?php if ($isPostPayment): ?>
        <a href="#" onclick="document.getElementById('ph-logout-form').submit();return false">← Se déconnecter</a>
        <?php else: ?>
        <a href="<?= BASE_PATH ?>/register">← Créer un autre compte</a>
        <?php endif; ?>
    </div>
</div>

<script>
// OTP input navigation
const inputs = document.querySelectorAll('.otp-input');

inputs.forEach((input, idx) => {
    input.addEventListener('input', (e) => {
        const val = e.target.value.replace(/\D/g, '');
        if (idx === 0 && val.length === 6) {   // code entier proposé par le clavier du téléphone
            val.split('').forEach((ch, i) => { inputs[i].value = ch; inputs[i].classList.add('has-value'); });
            inputs[5].focus(); return;
        }
        e.target.value = val.slice(-1);
        if (val && idx < inputs.length - 1) inputs[idx + 1].focus();
        e.target.classList.toggle('has-value', !!e.target.value);
        e.target.classList.remove('error-field');
    });

    input.addEventListener('keydown', (e) => {
        if (e.key === 'Backspace' && !input.value && idx > 0) inputs[idx - 1].focus();
        if (e.key === 'ArrowLeft' && idx > 0) inputs[idx - 1].focus();
        if (e.key === 'ArrowRight' && idx < inputs.length - 1) inputs[idx + 1].focus();
    });

    input.addEventListener('paste', (e) => {
        e.preventDefault();
        const text = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
        text.split('').forEach((ch, i) => {
            if (inputs[i]) { inputs[i].value = ch; inputs[i].classList.add('has-value'); }
        });
        const next = Math.min(text.length, inputs.length - 1);
        inputs[next].focus();
    });
});

inputs[0].focus();

document.getElementById('otpForm').addEventListener('submit', function(e) {
    let allFilled = true;
    inputs.forEach(inp => { if (!inp.value) { inp.classList.add('error-field'); allFilled = false; } });
    if (!allFilled) { e.preventDefault(); return; }
    const btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.textContent = 'Vérification…';
});

// Countdown timer
const TOTAL = <?= $expiresIn ?>;
const EXPIRES_AT = Date.now() + TOTAL * 1000;

function updateTimer() {
    const remaining = Math.max(0, Math.round((EXPIRES_AT - Date.now()) / 1000));
    const pct = (remaining / 900) * 100;
    const m = Math.floor(remaining / 60).toString().padStart(2, '0');
    const s = (remaining % 60).toString().padStart(2, '0');
    document.getElementById('timerText').textContent = m + ':' + s;
    document.getElementById('timerFill').style.width = pct + '%';
    if (remaining <= 60) document.getElementById('timerFill').style.background = '#EF4444';
    if (remaining > 0) setTimeout(updateTimer, 1000);
    else document.getElementById('timerText').textContent = 'Expiré';
}
updateTimer();
</script>

<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>
