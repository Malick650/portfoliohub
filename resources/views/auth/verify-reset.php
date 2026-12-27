<?php
$error = $errors->first() ?: null; $success = session('status'); $dynamicAppName = getAppName(); $announceHtml = firstFreeAnnounceHtml(); $phase = $phase ?? 'otp'; $maskedEmail = $maskedEmail ?? ''; $expiresIn = $expiresIn ?? 900;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérification – <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --bg: #F2F1EF; --bg-card: #FFFFFF;
            --text: #1A1916; --text-muted: #6B6860; --text-light: #6B6860;
            --accent: #1230d6; --accent-2: #173dff; --accent-glow: rgba(23,61,255,.2);
            --border: rgba(0,0,0,.08); --error: #DC2626; --success: #059669;
            --radius: 16px; --radius-sm: 10px; --radius-lg: 28px;
            --font-body: 'DM Sans', sans-serif;
            --transition: all .3s cubic-bezier(.4,0,.2,1);
            --nav-h: 64px;
        }
        html { height: 100%; }
        body { font-family: var(--font-body); background: var(--bg); color: var(--text); min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 100px 16px 40px; }
        a { text-decoration: none; color: inherit; }

        .nav { position: fixed; top: 12px; left: 50%; transform: translateX(-50%); width: calc(100% - 32px); max-width: 1080px; background: rgba(242,241,239,.88); backdrop-filter: blur(20px); border: 1px solid var(--border); border-radius: var(--radius-lg); height: var(--nav-h); z-index: 1000; }
        .nav-inner { display: flex; align-items: center; justify-content: space-between; height: 100%; padding: 0 20px; }
        .nav-logo { display: flex; align-items: center; gap: 10px; font-weight: 600; font-size: 1.05rem; }
        .nav-logo-icon { width: 34px; height: 34px; background: var(--accent); border-radius: 10px; display: flex; align-items: center; justify-content: center; }
        .nav-logo-icon svg { width: 18px; height: 18px; stroke: #fff; fill: none; stroke-width: 2.5; }
        .btn { display: inline-flex; align-items: center; gap: 8px; padding: 9px 18px; border-radius:8px; font-family: var(--font-body); font-weight: 500; font-size: .85rem; transition: var(--transition); border: none; cursor: pointer; }
        .btn-ghost { background: transparent; color: var(--text); }
        .btn-ghost:hover { background: rgba(0,0,0,.05); }

        /* STEP INDICATOR */
        .steps { display: flex; align-items: center; gap: 0; margin-bottom: 36px; }
        .step { display: flex; align-items: center; gap: 8px; }
        .step-num { width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: .78rem; font-weight: 600; }
        .step.done .step-num { background: var(--success); color: #fff; }
        .step.active .step-num { background: var(--accent); color: #fff; box-shadow: 0 0 0 4px var(--accent-glow); }
        .step.idle .step-num { background: var(--border); color: var(--text-muted); }
        .step-label { font-size: .8rem; font-weight: 600; }
        .step.done .step-label { color: var(--success); }
        .step.active .step-label { color: var(--accent); }
        .step.idle .step-label { color: var(--text-light); }
        .step-line { width: 40px; height: 2px; margin: 0 4px; border-radius: 1px; }
        .step-line.done { background: var(--success); }
        .step-line.idle { background: var(--border); }

        /* CARD */
        .card { background: var(--bg-card); border-radius: 24px; border: 1px solid var(--border); box-shadow: 0 16px 64px rgba(0,0,0,.08); padding: 44px; width: 100%; max-width: 480px; text-align: center; }
        .card-icon { width: 64px; height: 64px; border-radius: 18px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; }
        .card-icon-otp { background: #EEF1FF; border: 1px solid #CFD8FF; }
        .card-icon-otp svg { width: 28px; height: 28px; stroke: #173dff; fill: none; stroke-width: 2; }
        .card-icon-pw { background: #F0FDF4; border: 1px solid #A7F3D0; }
        .card-icon-pw svg { width: 28px; height: 28px; stroke: #047857; fill: none; stroke-width: 2; }
        .card h1 { font-size: 1.4rem; font-weight: 600; margin-bottom: 8px; }
        .card p.sub { color: var(--text-muted); font-size: .88rem; line-height: 1.6; margin-bottom: 28px; }
        .email-badge { display: inline-flex; align-items: center; gap: 6px; background: #EEF1FF; color: #173dff; border: 1px solid #CFD8FF; border-radius:8px; padding: 5px 14px; font-size: .82rem; font-weight: 600; margin-bottom: 28px; }

        .otp-group { display: flex; gap: 10px; justify-content: center; margin-bottom: 24px; }
        .otp-input { width: 52px; height: 62px; border: 2px solid var(--border); border-radius: 12px; background: var(--bg); font-family: var(--font-body); font-size: 1.6rem; font-weight: 600; color: #173dff; text-align: center; transition: var(--transition); outline: none; }
        .otp-input:focus { border-color: var(--accent); background: #fff; box-shadow: 0 0 0 3px rgba(23,61,255,.15); }
        .otp-input.has-value { border-color: var(--accent); background: #EEF1FF; }
        .otp-input.error-field { border-color: var(--error); background: #FFF5F5; }

        .timer-bar { margin-bottom: 20px; }
        .timer-text { font-size: .8rem; color: var(--text-light); margin-bottom: 6px; }
        .timer-text span { font-weight: 600; color: var(--text-muted); }
        .timer-progress { height: 4px; background: var(--border); border-radius: 2px; overflow: hidden; }
        .timer-fill { height: 100%; background: var(--accent); border-radius: 2px; transition: width .5s linear; }

        .alert { display: flex; align-items: flex-start; gap: 10px; padding: 14px 16px; border-radius: var(--radius-sm); font-size: .875rem; margin-bottom: 18px; text-align: left; }
        .alert-error { background: #FEF2F2; border: 1px solid #FECACA; color: #B91C1C; }
        .alert-success { background: #F0FDF4; border: 1px solid #A7F3D0; color: #047857; }
        .alert svg { flex-shrink: 0; width: 16px; height: 16px; margin-top: 1px; stroke: currentColor; fill: none; stroke-width: 2; }

        .btn-submit { width: 100%; padding: 14px; border-radius:8px; background: var(--accent); color: #fff; font-size: 1rem; font-weight: 600; border: none; cursor: pointer; transition: var(--transition); box-shadow:0 1px 2px rgba(16,24,40,.08); margin-bottom: 16px; }
        .btn-submit:hover { transform:none; box-shadow:0 1px 2px rgba(16,24,40,.08); }
        .btn-submit:disabled { opacity: .6; cursor: not-allowed; transform: none; }

        .form-group { text-align: left; margin-bottom: 18px; }
        .form-label { display: block; font-size: .85rem; font-weight: 600; color: var(--text-muted); margin-bottom: 8px; }
        .form-input { width: 100%; padding: 13px 16px; border: 1.5px solid var(--border); border-radius: var(--radius-sm); font-family: var(--font-body); font-size: .95rem; background: var(--bg); color: var(--text); transition: var(--transition); outline: none; }
        .form-input:focus { border-color: var(--accent); background: #fff; box-shadow: 0 0 0 3px var(--accent-glow); }
        .form-input.error { border-color: var(--error); }
        .form-input.success { border-color: var(--success); }

        .resend-link { font-size: .85rem; color: var(--text-muted); }
        .resend-link a { color: var(--accent); font-weight: 600; }
        .resend-link a:hover { text-decoration: underline; }
        .back-link { display: block; margin-top: 20px; font-size: .82rem; color: var(--text-light); }
        .back-link a { color: var(--text-muted); font-weight: 500; }
        .back-link a:hover { color: var(--accent); }

        .pw-strength { display: flex; gap: 4px; margin-top: 8px; }
        .pw-bar-seg { flex: 1; height: 3px; border-radius: 2px; background: var(--border); transition: background .3s; }
        .pw-bar-seg.weak   { background: #EF4444; }
        .pw-bar-seg.medium { background: #F59E0B; }
        .pw-bar-seg.strong { background: var(--success); }
        .pw-label { font-size: .75rem; color: var(--text-light); margin-top: 4px; text-align: right; }

        @media (max-width: 520px) {
            .card { padding: 28px 18px; }
            .otp-input { width: 42px; height: 52px; font-size: 1.3rem; }
            .steps { gap: 0; }
            .step-line { width: 24px; }
        }
    </style>
</head>
<body>

<nav class="nav">
    <div class="nav-inner">
        <a href="<?= BASE_PATH ?>/" class="nav-logo">
            <div class="nav-logo-icon">
                <?= \App\Support\Ui\Plateforme::symbole() ?>
            </div>
            <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?>
        </a>
        <a href="<?= BASE_PATH ?>/forgot-password" class="btn btn-ghost">← Retour</a>
    </div>
</nav>

<div class="card">

    <!-- Indicateur d'étapes -->
    <div class="steps" style="justify-content:center">
        <div class="step <?= $phase === 'otp' ? 'active' : 'done' ?>">
            <div class="step-num">
                <?php if ($phase === 'password'): ?>
                    <svg viewBox="0 0 24 24" width="14" height="14" stroke="#fff" fill="none" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                <?php else: ?>1<?php endif; ?>
            </div>
            <div class="step-label">Code</div>
        </div>
        <div class="step-line <?= $phase === 'password' ? 'done' : 'idle' ?>"></div>
        <div class="step <?= $phase === 'password' ? 'active' : 'idle' ?>">
            <div class="step-num">2</div>
            <div class="step-label">Nouveau mot de passe</div>
        </div>
    </div>

    <?php if ($phase === 'otp'): ?>

    <div class="card-icon card-icon-otp">
        <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
    </div>
    <h1>Vérifiez votre email</h1>
    <p class="sub">Nous avons envoyé un code de vérification à</p>

    <div class="email-badge">
        <svg viewBox="0 0 24 24" width="12" height="12" stroke="currentColor" fill="none" stroke-width="2"><path d="M22 13V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h9"/><path d="m2 6 10 7 10-7"/></svg>
        <?= htmlspecialchars($maskedEmail) ?>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-error">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <?= $error ?>
    </div>
    <?php endif; ?>
    <?php if ($success): ?>
    <div class="alert alert-success">
        <svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        <?= htmlspecialchars($success) ?>
    </div>
    <?php endif; ?>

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
            Vérifier le code
        </button>
    </form>

    <div class="resend-link">
        Vous n'avez pas reçu le code ?
        <a href="<?= BASE_PATH ?>/verify-reset?resend=1">Renvoyer →</a>
    </div>
    <div class="back-link">
        <a href="<?= BASE_PATH ?>/forgot-password">← Réessayer avec un autre email</a>
    </div>

    <?php elseif ($phase === 'password'): ?>

    <div class="card-icon card-icon-pw">
        <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
    </div>
    <h1>Nouveau mot de passe</h1>
    <p class="sub">Votre identité a été vérifiée. Choisissez un nouveau mot de passe sécurisé.</p>

    <?php if ($error): ?>
    <div class="alert alert-error">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" id="pwForm"><?= csrf_field() ?>
        <div class="form-group">
            <label class="form-label" for="password">Nouveau mot de passe</label>
            <input type="password" name="password" id="password" class="form-input"
                   placeholder="10 caractères, lettres et chiffres" minlength="10" autocomplete="new-password" oninput="checkStrength(this.value)" required>
            <div class="pw-strength">
                <div class="pw-bar-seg" id="seg1"></div>
                <div class="pw-bar-seg" id="seg2"></div>
                <div class="pw-bar-seg" id="seg3"></div>
                <div class="pw-bar-seg" id="seg4"></div>
            </div>
            <div class="pw-label" id="pw-label"></div>
        </div>
        <div class="form-group">
            <label class="form-label" for="confirm">Confirmer le mot de passe</label>
            <input type="password" name="password_confirmation" id="confirm" class="form-input"
                   placeholder="Répétez votre mot de passe" oninput="checkConfirm(this.value)" required>
        </div>
        <button type="submit" class="btn-submit" id="submitBtn2">
            Enregistrer le nouveau mot de passe
        </button>
    </form>

    <?php endif; ?>

</div>

<script>
<?php if ($phase === 'otp'): ?>
// OTP navigation
const inputs = document.querySelectorAll('.otp-input');
inputs.forEach((input, idx) => {
    input.addEventListener('input', e => {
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
    input.addEventListener('keydown', e => {
        if (e.key === 'Backspace' && !input.value && idx > 0) inputs[idx - 1].focus();
        if (e.key === 'ArrowLeft'  && idx > 0) inputs[idx - 1].focus();
        if (e.key === 'ArrowRight' && idx < inputs.length - 1) inputs[idx + 1].focus();
    });
    input.addEventListener('paste', e => {
        e.preventDefault();
        const text = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g,'').slice(0,6);
        text.split('').forEach((ch, i) => { if (inputs[i]) { inputs[i].value = ch; inputs[i].classList.add('has-value'); } });
        inputs[Math.min(text.length, inputs.length - 1)].focus();
    });
});
if (inputs[0]) inputs[0].focus();

document.getElementById('otpForm').addEventListener('submit', function(e) {
    let ok = true;
    inputs.forEach(inp => { if (!inp.value) { inp.classList.add('error-field'); ok = false; } });
    if (!ok) { e.preventDefault(); return; }
    const btn = document.getElementById('submitBtn');
    btn.disabled = true; btn.textContent = 'Vérification…';
});

// Timer
const EXPIRES_AT = Date.now() + <?= $expiresIn ?> * 1000;
function updateTimer() {
    const rem = Math.max(0, Math.round((EXPIRES_AT - Date.now()) / 1000));
    const pct = (rem / 900) * 100;
    const m = Math.floor(rem / 60).toString().padStart(2, '0');
    const s = (rem % 60).toString().padStart(2, '0');
    document.getElementById('timerText').textContent = m + ':' + s;
    document.getElementById('timerFill').style.width = pct + '%';
    if (rem <= 60) document.getElementById('timerFill').style.background = '#EF4444';
    if (rem > 0) setTimeout(updateTimer, 1000);
    else document.getElementById('timerText').textContent = 'Expiré';
}
updateTimer();
<?php endif; ?>

<?php if ($phase === 'password'): ?>
function checkStrength(value) {
    const segs  = ['seg1','seg2','seg3','seg4'].map(id => document.getElementById(id));
    const label = document.getElementById('pw-label');
    segs.forEach(s => { s.className = 'pw-bar-seg'; });
    if (!value) { label.textContent = ''; return; }
    let score = 0;
    if (value.length >= 10)          score++;
    if (/[A-Z]/.test(value))        score++;
    if (/[0-9]/.test(value))        score++;
    if (/[^A-Za-z0-9]/.test(value)) score++;
    const cls    = ['weak','weak','medium','strong'];
    const labels = ['Très faible','Faible','Moyen','Fort'];
    const colors = ['#EF4444','#EF4444','#F59E0B','#059669'];
    for (let i = 0; i < score; i++) segs[i].classList.add(cls[score - 1]);
    label.textContent = labels[score - 1] || '';
    label.style.color = colors[score - 1] || '';
}
function checkConfirm(value) {
    const pw = document.getElementById('password').value;
    const el = document.getElementById('confirm');
    el.classList.remove('error','success');
    if (value.length > 0) el.classList.add(value === pw ? 'success' : 'error');
}
document.getElementById('pwForm').addEventListener('submit', function(e) {
    const pw = document.getElementById('password').value;
    const cf = document.getElementById('confirm').value;
    if (!pw || !cf || pw !== cf) { e.preventDefault(); return; }
    const btn = document.getElementById('submitBtn2');
    btn.disabled = true; btn.textContent = 'Enregistrement…';
});
<?php endif; ?>
</script>

</body>
</html>
