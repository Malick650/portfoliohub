<?php
/**
 * pages/maintenance.php
 * Page de maintenance — design calqué sur la page d'accueil (accueil.php)
 * Variables attendues : $dynamicAppName, APP_NAME, BASE_PATH
 */
$appName = htmlspecialchars($dynamicAppName ?? APP_NAME ?? 'PortfolioHub');
$basePath = defined('BASE_PATH') ? BASE_PATH : '';
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Maintenance — <?= $appName ?></title>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
    --bg:           #F2F1EF;
    --bg-card:      #FFFFFF;
    --text:         #1A1916;
    --text-muted:   #6B6860;
    --text-light:   #9E9C98;
    --accent:       #6D28D9;
    --accent-2:     #7C3AED;
    --accent-glow:  rgba(109, 40, 217, .25);
    --accent-soft:  rgba(109, 40, 217, .08);
    --border:       rgba(0, 0, 0, .08);
    --radius:       20px;
    --radius-sm:    12px;
    --shadow:       0 4px 24px rgba(0, 0, 0, .06);
    --shadow-lg:    0 24px 80px rgba(109, 40, 217, .15);
    --font-display: 'Instrument Serif', Georgia, serif;
    --font-body:    'DM Sans', system-ui, sans-serif;
}

html, body {
    height: 100%;
    background: var(--bg);
    font-family: var(--font-body);
    color: var(--text);
    overflow: hidden;
}

body {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    padding: 20px;
    position: relative;
}

/* ── Blobs décoratifs (identiques à l'accueil) ── */
.blob {
    position: fixed;
    border-radius: 50%;
    pointer-events: none;
    filter: blur(70px);
    z-index: 0;
    opacity: .55;
}
.blob-1 {
    width: 520px; height: 520px;
    background: radial-gradient(circle, rgba(109,40,217,.18), transparent 70%);
    top: -160px; left: -160px;
    animation: floatBlob 8s ease-in-out infinite;
}
.blob-2 {
    width: 420px; height: 420px;
    background: radial-gradient(circle, rgba(124,58,237,.14), transparent 70%);
    bottom: -120px; right: -100px;
    animation: floatBlob 10s ease-in-out infinite reverse;
}
.blob-3 {
    width: 280px; height: 280px;
    background: radial-gradient(circle, rgba(109,40,217,.10), transparent 70%);
    top: 50%; right: 12%;
    animation: floatBlob 12s ease-in-out infinite 2s;
}
@keyframes floatBlob {
    0%, 100% { transform: translate(0, 0) scale(1); }
    33%       { transform: translate(20px, -30px) scale(1.04); }
    66%       { transform: translate(-15px, 20px) scale(.97); }
}

/* ── Carte principale ── */
.card {
    position: relative;
    z-index: 1;
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 56px 52px 48px;
    max-width: 520px;
    width: 100%;
    text-align: center;
    box-shadow: var(--shadow-lg);
    animation: slideUp .6s cubic-bezier(.22,1,.36,1) both;
}
@keyframes slideUp {
    from { opacity: 0; transform: translateY(32px); }
    to   { opacity: 1; transform: translateY(0); }
}

/* ── Chip marque ── */
.brand-chip {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 16px 6px 8px;
    background: var(--accent-soft);
    border: 1px solid rgba(109,40,217,.15);
    border-radius: 50px;
    font-size: .78rem;
    font-weight: 600;
    color: var(--accent);
    letter-spacing: .04em;
    margin-bottom: 28px;
}
.brand-dot {
    width: 28px; height: 28px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--accent), var(--accent-2));
    display: flex; align-items: center; justify-content: center;
    box-shadow: 0 4px 12px var(--accent-glow);
}
.brand-dot svg {
    width: 14px; height: 14px;
    stroke: #fff; fill: none; stroke-width: 2.5;
    stroke-linecap: round; stroke-linejoin: round;
}

/* ── Icône centrale ── */
.icon-wrap {
    width: 88px; height: 88px;
    border-radius: 24px;
    background: linear-gradient(135deg, var(--accent), var(--accent-2));
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 32px;
    box-shadow: 0 16px 48px var(--accent-glow);
    animation: iconPulse 3.5s ease-in-out infinite;
}
@keyframes iconPulse {
    0%, 100% { transform: scale(1); box-shadow: 0 16px 48px var(--accent-glow); }
    50%       { transform: scale(1.06); box-shadow: 0 20px 56px rgba(109,40,217,.4); }
}
.icon-wrap svg {
    width: 40px; height: 40px;
    stroke: #fff; fill: none;
    stroke-width: 2; stroke-linecap: round; stroke-linejoin: round;
}

/* ── Textes ── */
h1 {
    font-family: var(--font-display);
    font-size: clamp(1.7rem, 4vw, 2.4rem);
    line-height: 1.18;
    color: var(--text);
    margin-bottom: 14px;
    font-style: italic;
}
.subtitle {
    font-size: .97rem;
    line-height: 1.72;
    color: var(--text-muted);
    max-width: 380px;
    margin: 0 auto 36px;
}

/* ── Barre de progression ── */
.progress-wrap {
    background: var(--bg);
    border-radius: 50px;
    height: 5px;
    margin-bottom: 36px;
    overflow: hidden;
    border: 1px solid var(--border);
}
.progress-bar {
    height: 100%;
    border-radius: 50px;
    background: linear-gradient(90deg, var(--accent), var(--accent-2));
    animation: progAnim 3.2s ease-in-out infinite alternate;
    box-shadow: 0 0 12px var(--accent-glow);
}
@keyframes progAnim {
    from { width: 18%; }
    to   { width: 82%; }
}

/* ── Séparateur avec points de statut ── */
.status-row {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 24px;
    margin-bottom: 32px;
    flex-wrap: wrap;
}
.status-dot {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: .8rem;
    color: var(--text-muted);
}
.dot {
    width: 8px; height: 8px;
    border-radius: 50%;
}
.dot-ok  { background: #10b981; box-shadow: 0 0 8px rgba(16,185,129,.4); }
.dot-warn{ background: #f59e0b; box-shadow: 0 0 8px rgba(245,158,11,.4); }
.dot-sep { width: 1px; height: 20px; background: var(--border); }

/* ── Bouton Support ── */
.btn-support {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 14px 32px;
    background: linear-gradient(135deg, var(--accent), var(--accent-2));
    color: #fff;
    border: none;
    border-radius: 50px;
    font-family: var(--font-body);
    font-size: .93rem;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    transition: opacity .2s, transform .2s, box-shadow .2s;
    box-shadow: 0 10px 32px var(--accent-glow);
    letter-spacing: .01em;
    margin-bottom: 28px;
}
.btn-support:hover { opacity: .9; transform: translateY(-2px); box-shadow: 0 14px 40px var(--accent-glow); }
.btn-support svg { width: 17px; height: 17px; stroke: currentColor; fill: none; stroke-width: 2; }

/* ── Note de bas de page ── */
.footer-note {
    font-size: .76rem;
    color: var(--text-light);
    line-height: 1.6;
}
.footer-note strong {
    color: var(--text-muted);
    font-weight: 600;
}

/* ── Responsive ── */
@media (max-width: 560px) {
    .card { padding: 40px 28px 36px; }
    .status-row { gap: 14px; }
    .dot-sep { display: none; }
}
</style>
</head>
<body>

<div class="blob blob-1"></div>
<div class="blob blob-2"></div>
<div class="blob blob-3"></div>

<div class="card">

    <div class="brand-chip">
        <div class="brand-dot">
            <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
        </div>
        <?= $appName ?>
    </div>

    <div class="icon-wrap">
        <svg viewBox="0 0 24 24">
            <path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/>
        </svg>
    </div>

    <h1>Maintenance en cours</h1>

    <p class="subtitle">
        Nous améliorons la plateforme pour vous offrir une expérience encore meilleure.
        Nous serons de retour très bientôt !
    </p>

    <div class="progress-wrap">
        <div class="progress-bar"></div>
    </div>

    <div class="status-row">
        <div class="status-dot">
            <span class="dot dot-ok"></span>
            Base de données
        </div>
        <div class="dot-sep"></div>
        <div class="status-dot">
            <span class="dot dot-warn"></span>
            Interface en cours
        </div>
        <div class="dot-sep"></div>
        <div class="status-dot">
            <span class="dot dot-ok"></span>
            Données sécurisées
        </div>
    </div>

    <a href="<?= $basePath ?>/support" class="btn-support">
        <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
        Contacter le support
    </a>

    <p class="footer-note">
        Merci pour votre patience.<br>
        L'équipe <strong><?= $appName ?></strong> travaille pour vous.
    </p>

</div>
</body>
</html>
