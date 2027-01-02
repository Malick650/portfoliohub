<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes, viewport-fit=cover">
<title>Tableau de bord - <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-sidebar.css?v=<?= (int) @filemtime(public_path('css/ph-sidebar.css')) ?>">
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/user-dashboard-mobile.css?v=<?= (int) @filemtime(public_path('css/user-dashboard-mobile.css')) ?>">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
    --bg: #F4F3FF;
    --bg-card: #FFFFFF;
    --sidebar: #12112a;
    --sidebar-2: #1c1b38;
    --sidebar-border: rgba(255,255,255,.04);
    --text: #1a1a2c;
    --text-2: #4a5568;
    --text-3: #64708a;
    --accent: #173dff;
    --accent-2: #1230d6;
    --accent-glow: rgba(23,61,255,.22);
    --grad: #173dff;
    --grad-soft: rgba(23,61,255,.09);
    --grad-green: #11998e;
    --grad-orange: #173dff;
    --grad-blue: #4facfe;
    --green: #059669;
    --orange: #d97706;
    --border: rgba(23,61,255,.15);
    --border-card: rgba(0,0,0,.07);
    --shadow: 0 4px 24px rgba(23,61,255,.12);
    --shadow-lg: 0 20px 60px rgba(23,61,255,.2);
    --radius: 16px;
    --radius-sm: 10px;
    --radius-lg: 24px;
    --sidebar-w: 16.75rem;
    --header-h: 4.25rem;
    --font-display: 'Instrument Serif', Georgia, serif;
    --font-body: 'Nunito', sans-serif;
    --ease: cubic-bezier(.4,0,.2,1);
    --transition: all .25s var(--ease);
}

html { height: 100%; }
body {
    font-family: var(--font-body);
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
    display: flex;
    overflow-x: hidden;
    width: 100%;
}
a { text-decoration: none; color: inherit; }
button { cursor: pointer; border: none; background: none; font-family: var(--font-body); }
::-webkit-scrollbar { width: .25rem; }
::-webkit-scrollbar-thumb { background: rgba(23,61,255,.2); border-radius:10px; }

/* ═══════════════════════════════════════════
   SIDEBAR
═══════════════════════════════════════════ */












































/* ═══════════════════════════════════════════
   MAIN
═══════════════════════════════════════════ */
.main {
    margin-left: var(--sidebar-w);
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
    width: calc(100% - var(--sidebar-w));
    overflow-x: hidden;
 padding-top: var(--header-h);}

.topbar {
    height: var(--header-h);
    background: rgba(244,243,255,.94);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border-bottom: 1px solid rgba(23,61,255,.1);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 2rem;
    position: fixed; top: 0; left: var(--sidebar-w); right: 0;
    z-index: 100;
}
.topbar-left { display: flex; align-items: center; gap: .875rem; min-width: 0; }
.topbar-title { font-family: var(--font-display); font-size: 1.25rem; font-weight: 400; color: var(--text); line-height: 1; }
.topbar-breadcrumb { font-size: .875rem; color: var(--text-3); margin-top: .1875rem; }
.topbar-right { display: flex; align-items: center; gap: .5rem; flex-shrink: 0; }
.topbar-btn {
    width: 2.5rem; height: 2.5rem; border-radius:.6875rem;
    background: var(--bg-card); border: 1px solid rgba(23,61,255,.12);
    display: flex; align-items: center; justify-content: center;
    color: var(--text-2); transition: var(--transition);
    position: relative; text-decoration: none; cursor: pointer;
}
.topbar-btn:hover { background: var(--grad-soft); border-color: var(--border); color:var(--accent-texte, var(--accent)); }
.topbar-btn svg { width: 1.125rem; height: 1.125rem; }
.notif-badge{position:absolute;top:-.375rem;right:-.375rem;min-width:1.125rem;height:1.125rem;background:#ef4444;color:#fff;font-size:.875rem;font-weight:600;border-radius:.375rem;padding:0 .25rem;display:flex;align-items:center;justify-content:center;border:2px solid var(--bg);line-height:1;box-sizing:border-box;white-space:nowrap;pointer-events:none}
.btn-new-pf {
    display: inline-flex; align-items: center; gap: .4375rem;
    padding: .625rem 1.25rem; border-radius:.375rem;
    background: var(--grad); color: #fff;
    font-weight: 600; font-size: .875rem;
    transition: var(--transition); box-shadow:0 1px 2px rgba(16,24,40,.08);
    text-decoration: none; white-space: nowrap;
}
.btn-new-pf:hover { transform:none; box-shadow:0 1px 2px rgba(16,24,40,.08); }
.btn-new-pf svg { width: .875rem; height: .875rem; }


.content {
    padding: 1.75rem 2rem;
    flex: 1;
    width: 100%;
    max-width: 100%;
    overflow-x: hidden;
}

.dash-welcome {
    display: flex; align-items: center; justify-content: space-between;
    flex-wrap: wrap; gap: .875rem; margin-bottom: 1.625rem;
}
.dash-welcome-text h1 { font-family: var(--font-display); font-size: 2.1rem; font-weight: 400; color: var(--text); line-height: 1.1; }
.dash-welcome-text h1 span { color:var(--accent-texte, var(--accent)); }
.dash-welcome-text p { font-size: .9rem; color: var(--text-3); margin-top: .3125rem; }
.welcome-date {
    display: flex; align-items: center; gap: .4375rem;
    font-size: .875rem; color: var(--text-3);
    background: var(--bg-card); border: 1px solid var(--border-card);
    padding: .5rem 1rem; border-radius:.375rem; white-space: nowrap;
}
.welcome-date svg { width: .8125rem; height: .8125rem; flex-shrink: 0; }

@keyframes livePulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.4;transform:scale(1.5)} }
.live-dot { display: inline-block; width: .4375rem; height: .4375rem; border-radius:50%; background: #22c55e; animation: livePulse 2s infinite; margin-left: .3125rem; vertical-align: middle; }

.plan-alert {
    display: flex; align-items: center; gap: .75rem;
    background: rgba(245,158,11,.07); border: 1px solid rgba(245,158,11,.2);
    border-radius:var(--radius); padding: .875rem 1.125rem; margin-bottom: 1.375rem;
    font-size: .875rem; color: #92400e;
}
.plan-alert svg { width: 1.125rem; height: 1.125rem; flex-shrink: 0; color: var(--orange); }
.plan-alert a { color: var(--orange); font-weight: 600; text-decoration: underline; margin-left: .125rem; }

/* ═══════════════════════════════════════════
   STATS
═══════════════════════════════════════════ */
.stats-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr));
    gap: 1rem;
    margin-bottom: 1.375rem;
}
.stat-bar { height: .1875rem; background: var(--bg); border-radius:.125rem; margin-top: 1.125rem; overflow: hidden; }
.stat-bar-fill { height: 100%; border-radius:.125rem; transition: width 1.1s cubic-bezier(.4,0,.2,1); width: 0; }

.create-cta-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: .875rem; margin: 1.125rem 0 1.625rem; }
.create-cta-card { display: flex; align-items: center; gap: .8125rem; padding: 1.125rem; border-radius:var(--radius); background: var(--bg-card); border: 1.5px solid var(--border-card); text-decoration: none; transition: var(--transition); box-shadow:0 1px 2px rgba(16,24,40,.08); }
.create-cta-card:hover { transform:none; box-shadow: var(--shadow); }
.create-cta-icon { width: 2.625rem; height: 2.625rem; border-radius:.5rem; display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: #fff; }
.create-cta-icon svg { width: 1.1875rem; height: 1.1875rem; }
.create-cta-card.purple .create-cta-icon { background: #1230d6; box-shadow:0 1px 2px rgba(16,24,40,.08); }
.create-cta-card.orange .create-cta-icon { background: #f59e0b; box-shadow:0 1px 2px rgba(16,24,40,.08); }
.create-cta-card.outline { background: var(--bg); }
.create-cta-card.outline .create-cta-icon { background: var(--grad-soft); color:var(--accent-texte, var(--accent)); }
.create-cta-text h4 { font-size: .875rem; font-weight: 600; color: var(--text); margin: 0 0 .125rem; }
.create-cta-text p { font-size: .875rem; color: var(--text-3); margin: 0; }
@media (max-width: 900px) { .create-cta-row { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 520px) { .create-cta-row { grid-template-columns: 1fr; } }

.plan-info-row {
    display: flex; align-items: center; flex-wrap: wrap; gap: .875rem;
    background: var(--bg-card); border: 1px solid var(--border-card);
    border-radius:var(--radius); padding: .875rem 1.125rem; margin-bottom: 1.625rem;
}
.plan-info-item { display: flex; align-items: center; gap: .4375rem; font-size: .875rem; color: var(--text-2); }
.plan-info-item svg { width: .875rem; height: .875rem; color:var(--accent-texte, var(--accent)); flex-shrink: 0; }
.plan-info-item strong { font-weight: 600; color: var(--text); }
.plan-info-sep { width: 1px; height: 1.125rem; background: var(--border-card); flex-shrink: 0; }

.section-header { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .625rem; margin-bottom: 1rem; }
.section-title { font-family: var(--font-display); font-size: 1.3rem; font-weight: 400; color: var(--text); }
.section-sub { font-size: .875rem; color: var(--text-3); margin-top: .1875rem; }

.btn-sm {
    display: inline-flex; align-items: center; gap: .375rem;
    padding: .5rem 1rem; border-radius:.375rem;
    font-size: .875rem; font-weight: 600;
    transition: var(--transition); text-decoration: none; cursor: pointer; border: none; white-space: nowrap;
}
.btn-sm.primary { background: var(--grad); color: #fff; box-shadow:0 1px 2px rgba(16,24,40,.08); }
.btn-sm.primary:hover { transform:none; box-shadow:0 1px 2px rgba(16,24,40,.08); }
.btn-sm.outline { background: var(--bg-card); border: 1.5px solid var(--border-card); color: var(--text-2); }
.btn-sm.outline:hover { border-color: rgba(23,61,255,.3); color:var(--accent-texte, var(--accent)); }
.btn-sm.danger  { background: #dc2626; color: #fff; }
.btn-sm.danger:hover { background: #b91c1c; transform:none; }
.btn-sm svg { width: .8125rem; height: .8125rem; }

/* ═══════════════════════════════════════════
   CARROUSELS
═══════════════════════════════════════════ */
.carousel-container {
    position: relative;
    margin-bottom: 1.625rem;
    width: 100%;
    overflow: hidden;
}

.carousel-wrapper {
    overflow-x: auto;
    scroll-snap-type: x mandatory;
    scroll-behavior: smooth;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: thin;
    border-radius:var(--radius-lg);
    cursor: grab;
    scrollbar-color: var(--accent) var(--border-card);
    width: 100%;
}

.carousel-wrapper:active {
    cursor: grabbing;
}

.carousel-wrapper::-webkit-scrollbar {
    height: .375rem;
}

.carousel-wrapper::-webkit-scrollbar-track {
    background: var(--border-card);
    border-radius:.625rem;
}

.carousel-wrapper::-webkit-scrollbar-thumb {
    background: var(--accent);
    border-radius:10px;
}

.carousel-track {
    display: flex;
    gap: 1rem;
    padding: .25rem 0 .5rem 0;
    width: 100%;
}

.carousel-slide {
    flex: 0 0 calc(50% - .5rem);
    scroll-snap-align: start;
    min-width: 0;
}

.carousel-controls {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: .5rem;
    margin-top: .75rem;
}

.carousel-btn {
    width: 2.125rem;
    height: 2.125rem;
    border-radius:50%;
    background: var(--bg-card);
    border: 1.5px solid var(--border-card);
    color: var(--text-2);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: var(--transition);
}

.carousel-btn:hover {
    border-color: rgba(23,61,255,.3);
    color:var(--accent-texte, var(--accent));
    background: var(--grad-soft);
}

.carousel-btn:disabled {
    opacity: .3;
    cursor: not-allowed;
}

.carousel-btn svg {
    width: .875rem;
    height: .875rem;
}

.carousel-dots {
    display: flex;
    gap: .375rem;
    align-items: center;
    margin-right: auto;
}

.carousel-dot {
    width: .5rem;
    height: .5rem;
    border-radius:50%;
    background: rgba(23,61,255,.2);
    cursor: pointer;
    transition: all .3s ease;
    padding: 0;
}

.carousel-dot.active {
    background: var(--accent);
    width: 1.5rem;
    border-radius:.25rem;
}

/* ═══════════════════════════════════════════
   CV CARDS
═══════════════════════════════════════════ */
.cv-card {
    background: var(--bg-card);
    border: 1px solid var(--border-card);
    border-radius:var(--radius-lg);
    padding: 1.25rem;
    transition: var(--transition);
    position: relative;
    overflow: hidden;
    height: 100%;
    display: flex;
    flex-direction: column;
}

.cv-card:hover {
    border-color: rgba(23,61,255,.2);
    box-shadow: var(--shadow);
    transform:none;
}

.cv-card::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: .25rem;
    border-radius:.25rem 0 0 .25rem;
}

.cv-card.publie::before {
    background: var(--grad-green);
}

.cv-card.brouillon::before {
    background: rgba(148,163,184,.3);
}

.cv-header {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1rem;
}

.cv-avatar {
    width: 3.5rem;
    height: 3.5rem;
    border-radius:.5rem;
    background: #4facfe;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 1rem;
    color: #fff;
    flex-shrink: 0;
    box-shadow:0 1px 2px rgba(16,24,40,.08);
}

.cv-info {
    flex: 1;
    min-width: 0;
}

.cv-name {
    font-family: var(--font-display);
    font-size: 1rem;
    font-weight: 600;
    color: var(--text);
    margin-bottom: .375rem;
    line-height: 1.3;
}

.cv-meta {
    display: flex;
    flex-wrap: wrap;
    gap: .625rem;
}

.cv-meta-item {
    display: inline-flex;
    align-items: center;
    gap: .25rem;
    font-size: .875rem;
    color: var(--text-3);
}

.cv-meta-item svg {
    width: .6875rem;
    height: .6875rem;
}

.cv-slug {
    display: inline-block;
    font-size: .875rem;
    color: #4facfe;
    font-weight: 600;
    background: rgba(79,172,254,.07);
    padding: .1875rem .5625rem;
    border-radius:.375rem;
    border: 1px solid rgba(79,172,254,.14);
    margin-top: .5rem;
    word-break: break-all;
}

.cv-body {
    flex: 1;
    margin-top: .75rem;
}

.cv-status {
    display: inline-flex;
    align-items: center;
    gap: .375rem;
    padding: .25rem .75rem;
    border-radius:.375rem;
    font-size: .875rem;
    font-weight: 600;
}

.cv-status.publie {
    background: rgba(5,150,105,.1);
    color: #059669;
    border: 1px solid rgba(5,150,105,.2);
}

.cv-status.brouillon {
    background: rgba(148,163,184,.1);
    color: #64748b;
    border: 1px solid rgba(148,163,184,.2);
}

.cv-status-dot {
    width: .4375rem;
    height: .4375rem;
    border-radius:50%;
}

.cv-status.publie .cv-status-dot {
    background: #10b981;
}

.cv-status.brouillon .cv-status-dot {
    background: #94a3b8;
}

/* Actions en ligne sur toutes les tailles d'écran */
.cv-actions {
    display: flex;
    gap: .5rem;
    margin-top: 1rem;
    flex-wrap: nowrap;
    align-items: center;
}

.cv-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: .375rem;
    padding: .5rem .875rem;
    border-radius:.375rem;
    font-size: .875rem;
    font-weight: 600;
    transition: var(--transition);
    cursor: pointer;
    text-decoration: none;
    white-space: nowrap;
}

.cv-btn.primary {
    background: #4facfe;
    color: #fff;
    box-shadow:0 1px 2px rgba(16,24,40,.08);
}

.cv-btn.primary:hover {
    transform:none;
    box-shadow:0 1px 2px rgba(16,24,40,.08);
}

.cv-btn.outline {
    background: var(--bg);
    border: 1.5px solid rgba(79,172,254,.18);
    color: #4facfe;
}

.cv-btn.outline:hover {
    background: rgba(79,172,254,.06);
}

.cv-btn svg {
    width: .75rem;
    height: .75rem;
}

/* ═══════════════════════════════════════════
   PORTFOLIO CARDS
═══════════════════════════════════════════ */
.pf-card {
    background: var(--bg-card);
    border: 1px solid var(--border-card);
    border-radius:var(--radius-lg);
    padding: 1.25rem;
    transition: var(--transition);
    position: relative;
    overflow: hidden;
    height: 100%;
    display: flex;
    flex-direction: column;
}

.pf-card:hover {
    border-color: rgba(23,61,255,.2);
    box-shadow: var(--shadow);
    transform:none;
}

.pf-card::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: .25rem;
    border-radius:.25rem 0 0 .25rem;
}

.pf-card.paid::before {
    background: var(--grad-green);
}

.pf-card.pending::before {
    background: var(--grad-orange);
}

.pf-card.draft::before {
    background: rgba(148,163,184,.3);
}

.pf-header {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1rem;
}

.pf-avatar {
    width: 3.5rem;
    height: 3.5rem;
    border-radius:.5rem;
    background: var(--grad);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 1rem;
    color: #fff;
    flex-shrink: 0;
    overflow: hidden;
    box-shadow:0 1px 2px rgba(16,24,40,.08);
}

.pf-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.pf-info {
    flex: 1;
    min-width: 0;
}

.pf-name {
    font-family: var(--font-display);
    font-size: 1rem;
    font-weight: 600;
    color: var(--text);
    margin-bottom: .375rem;
    line-height: 1.3;
}

.pf-meta {
    display: flex;
    flex-wrap: wrap;
    gap: .625rem;
}

.pf-meta-item {
    display: inline-flex;
    align-items: center;
    gap: .25rem;
    font-size: .875rem;
    color: var(--text-3);
}

.pf-meta-item svg {
    width: .6875rem;
    height: .6875rem;
}

.pf-slug {
    display: inline-block;
    font-size: .875rem;
    color:var(--accent-texte, var(--accent));
    font-weight: 600;
    background: rgba(23,61,255,.07);
    padding: .1875rem .5625rem;
    border-radius:.375rem;
    border: 1px solid rgba(23,61,255,.14);
    margin-top: .5rem;
    word-break: break-all;
}

.pf-stats {
    display: flex;
    gap: .75rem;
    margin: .75rem 0;
    flex-wrap: wrap;
}

.pf-views {
    display: inline-flex;
    align-items: center;
    gap: .3125rem;
    font-size: .875rem;
    font-weight: 600;
    color:var(--accent-texte, var(--accent));
    background: rgba(23,61,255,.07);
    padding: .3125rem .75rem;
    border-radius:.375rem;
}

.pf-views svg {
    width: .8125rem;
    height: .8125rem;
}

.pf-status {
    display: inline-flex;
    align-items: center;
    gap: .375rem;
    padding: .25rem .75rem;
    border-radius:.375rem;
    font-size: .875rem;
    font-weight: 600;
}

.pf-status.paid {
    background: rgba(5,150,105,.1);
    color: #059669;
    border: 1px solid rgba(5,150,105,.2);
}

.pf-status.pending {
    background: rgba(217,119,6,.1);
    color: #d97706;
    border: 1px solid rgba(217,119,6,.2);
}

.pf-status.draft {
    background: rgba(148,163,184,.1);
    color: #64748b;
    border: 1px solid rgba(148,163,184,.2);
}

.pf-status-dot {
    width: .4375rem;
    height: .4375rem;
    border-radius:50%;
}

.pf-status.paid .pf-status-dot {
    background: #10b981;
}

.pf-status.pending .pf-status-dot {
    background: #f59e0b;
    animation: pulseDot 1.5s ease infinite;
}

.pf-status.draft .pf-status-dot {
    background: #94a3b8;
}

@keyframes pulseDot {
    0%,100%{opacity:1}
    50%{opacity:.25}
}

/* Actions en ligne sur toutes les tailles d'écran */
.pf-actions {
    display: flex;
    gap: .5rem;
    margin-top: 1rem;
    flex-wrap: nowrap;
    align-items: center;
}

.pf-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: .375rem;
    padding: .5rem .875rem;
    border-radius:.375rem;
    font-size: .875rem;
    font-weight: 600;
    transition: var(--transition);
    cursor: pointer;
    text-decoration: none;
    white-space: nowrap;
}

.pf-btn.primary {
    background: var(--grad);
    color: #fff;
    box-shadow:0 1px 2px rgba(16,24,40,.08);
}

.pf-btn.primary:hover {
    transform:none;
    box-shadow:0 1px 2px rgba(16,24,40,.08);
}

.pf-btn.outline {
    background: var(--bg);
    border: 1.5px solid rgba(23,61,255,.18);
    color:var(--accent-texte, var(--accent));
}

.pf-btn.outline:hover {
    background: rgba(23,61,255,.06);
}

.pf-btn.success {
    background: rgba(5,150,105,.1);
    border: 1.5px solid rgba(5,150,105,.2);
    color: #059669;
}

.pf-btn.success:hover {
    background: rgba(5,150,105,.18);
}

.pf-btn svg {
    width: .75rem;
    height: .75rem;
}

.pf-empty {
    background: var(--bg-card);
    border: 2px dashed rgba(23,61,255,.18);
    border-radius:var(--radius-lg);
    padding: 3rem 1.75rem;
    text-align: center;
}

.pf-empty-icon {
    width: 4.25rem;
    height: 4.25rem;
    border-radius:.5rem;
    background: rgba(23,61,255,.07);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto .875rem;
}

.pf-empty-icon svg {
    width: 1.875rem;
    height: 1.875rem;
    stroke: var(--accent);
    fill: none;
}

.pf-empty h3 {
    font-family: var(--font-display);
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--text);
    margin-bottom: .375rem;
}

.pf-empty p {
    font-size: .88rem;
    color: var(--text-3);
    margin-bottom: 1.125rem;
    line-height: 1.65;
}

.activity-list { display: flex; flex-direction: column; gap: .5rem; overflow: hidden; }
.activity-item { display: flex; align-items: center; gap: .75rem; padding: .6875rem .8125rem; background: var(--bg); border-radius:var(--radius-sm); border: 1px solid var(--border-card); transition: var(--transition); min-width: 0; overflow: hidden; }
.activity-item:hover { border-color: rgba(23,61,255,.15); background: #fff; }
.activity-icon { width: 2.25rem; height: 2.25rem; border-radius:.625rem; background: rgba(23,61,255,.07); display: flex; align-items: center; justify-content: center; color:var(--accent-texte, var(--accent)); flex-shrink: 0; }
.activity-icon svg { width: .9375rem; height: .9375rem; }
.activity-content { flex: 1; min-width: 0; overflow: hidden; }
.activity-content h4 { font-size: .875rem; font-weight: 600; color: var(--text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.activity-content p  { font-size: .875rem; color: var(--text-3); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.activity-time { font-size: .875rem; color: var(--text-3); white-space: nowrap; background: var(--bg-card); padding: .1875rem .5rem; border-radius:.375rem; border: 1px solid var(--border-card); flex-shrink: 0; }
.activity-empty { text-align: center; padding: 1.5rem; color: var(--text-3); font-size: .875rem; }
.activity-empty svg { width: 1.875rem; height: 1.875rem; margin: 0 auto .5rem; display: block; opacity: .25; }



/* ═══════════════════════════════════════════
   LOGOUT MODAL
═══════════════════════════════════════════ */
.modal-overlay { display: none; position: fixed; inset: 0; background: rgba(18,17,42,.6); backdrop-filter: blur(5px); z-index: 9999; align-items: center; justify-content: center; }
.modal-overlay.open { display: flex; animation: fadeIn .2s ease; }
@keyframes fadeIn { from{opacity:0} to{opacity:1} }
.modal-box { background: var(--bg-card); border-radius:var(--radius-lg); padding: 2.25rem 2rem; max-width: 25rem; width: calc(100% - 2rem); text-align: center; box-shadow: var(--shadow-lg); animation: popUp .25s ease; }
@keyframes popUp { from{transform:translateY(16px);opacity:0} to{transform:translateY(0);opacity:1} }
.modal-icon { width: 3.75rem; height: 3.75rem; border-radius:.5rem; background: rgba(220,38,38,.08); display: flex; align-items: center; justify-content: center; margin: 0 auto 1.125rem; }
.modal-icon svg { width: 1.625rem; height: 1.625rem; stroke: #dc2626; fill: none; }
.modal-title { font-family: var(--font-display); font-size: 1.4rem; font-weight: 600; color: var(--text); margin-bottom: .5rem; }
.modal-sub { font-size: .88rem; color: var(--text-3); line-height: 1.65; margin-bottom: 1.5rem; }
.modal-actions { display: flex; gap: .625rem; }
.modal-actions .btn-sm { flex: 1; justify-content: center; }




/* ═══════════════════════════════════════════
   RESPONSIVE
═══════════════════════════════════════════ */
@media (max-width: 1200px) { 
}

@media (max-width: 1024px) {
    .topbar { left: 0; right: 0; }
    /* Sur mobile/tablette, la topbar est fixe et couvre toute la largeur de
       l'écran ; le flou d'arrière-plan (backdrop-filter) obligeait le
       navigateur à recalculer le flou en continu sur tout le contenu qui
       défile en dessous, ce qui provoque un tremblement/scintillement de
       tout l'écran sur de nombreux téléphones. On le désactive ici et on
       compense avec un fond quasi opaque pour un rendu visuel équivalent. */
    .topbar { backdrop-filter: none; -webkit-backdrop-filter: none; background: rgba(244,243,255,.985); }
    
    
    .main { 
        margin-left: 0; 
        width: 100%;
    }
    
    .content { padding: 1.375rem 1.125rem; }
    .topbar { padding: 0 1.125rem; }
}

@media (max-width: 768px) {
    .stats-row { grid-template-columns: repeat(2, 1fr); gap: .75rem; }
    .stat-bar { margin-top: .75rem; }
    .dash-welcome-text h1 { font-size: 1.65rem; }
    .plan-info-sep { display: none; }
    .plan-info-row { gap: .625rem; }
    
    .carousel-slide {
        flex: 0 0 calc(100% - 0px);
    }
    
    .cv-actions, .pf-actions {
        flex-wrap: wrap;
    }
    
    .cv-btn, .pf-btn {
        white-space: nowrap;
        padding: .5rem .75rem;
        font-size: .875rem;
    }
}

@media (max-width: 520px) {
    .content { padding: .875rem; }
    .topbar { padding: 0 .875rem; }
    .topbar-title { font-size: 1.1rem; }
    .stats-row { grid-template-columns: repeat(2, 1fr); gap: .625rem; }
    .stat-bar { margin-top: .625rem; }
    .pf-meta-item { font-size: .875rem; }
    .btn-new-pf span { display: none; }
    .dash-welcome-text h1 { font-size: 1.45rem; }
    .modal-box { padding: 1.75rem 1.25rem; }
    .section-title { font-size: 1.1rem; }
    
    .cv-actions, .pf-actions {
        gap: .3125rem;
    }
    
    .cv-btn, .pf-btn {
        padding: .375rem .625rem;
        font-size: .875rem;
    }
    
    .cv-btn svg, .pf-btn svg {
        width: .625rem;
        height: .625rem;
    }
}

@media (max-width: 380px) {
    .stats-row { gap: .5rem; }
}

/* ═══════════════════════════════════════════
   PREVIEW MODAL
═══════════════════════════════════════════ */
.preview-modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(18,17,42,.75);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    z-index: 10000;
    align-items: center;
    justify-content: center;
    padding: 16px;
}
.preview-modal-overlay.open {
    display: flex;
    animation: fadeIn .2s ease;
}
.preview-modal-box {
    background: var(--bg-card);
    border-radius:var(--radius-lg);
    width: 100%;
    max-width: 1100px;
    height: 90vh;
    max-height: 90vh;
    display: flex;
    flex-direction: column;
    box-shadow: 0 40px 100px rgba(0,0,0,.4);
    animation: popUp .25s ease;
    overflow: hidden;
}
.preview-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 18px;
    border-bottom: 1px solid var(--border-card);
    gap: 10px;
    flex-shrink: 0;
    position: sticky;
    top: 0;
    z-index: 10;
    background: var(--bg-card);
}
.preview-modal-title {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: .9rem;
    font-weight: 600;
    color: var(--text);
}
.preview-modal-title svg {
    width: 16px;
    height: 16px;
    color:var(--accent-texte, var(--accent));
}
.preview-modal-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
}
.preview-modal-newtab {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius:6px;
    background: var(--grad);
    color: #fff;
    font-size: .875rem;
    font-weight: 600;
    text-decoration: none;
    transition: var(--transition);
    box-shadow:0 1px 2px rgba(16,24,40,.08);
}
.preview-modal-newtab:hover {
    transform:none;
    box-shadow:0 1px 2px rgba(16,24,40,.08);
}
.preview-modal-newtab svg {
    width: 13px;
    height: 13px;
}
.preview-modal-printbtn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius:6px;
    background: rgba(34,197,94,.12);
    color: #16a34a;
    border: 1px solid rgba(34,197,94,.25);
    font-size: .875rem;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    transition: var(--transition);
}
.preview-modal-printbtn:hover {
    background: rgba(34,197,94,.22);
    transform:none;
}
.preview-modal-printbtn svg {
    width: 13px;
    height: 13px;
}
.preview-modal-printbtn.hidden { display: none; }
.preview-modal-close {
    width: 34px;
    height: 34px;
    border-radius:50%;
    background: rgba(239,68,68,.08);
    border: none;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: #ef4444;
    transition: var(--transition);
    flex-shrink: 0;
}
.preview-modal-close:hover {
    background: rgba(239,68,68,.15);
}
.preview-modal-close svg {
    width: 16px;
    height: 16px;
}
.preview-modal-urlbar {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    background: var(--bg);
    border-bottom: 1px solid var(--border-card);
    flex-shrink: 0;
}
.preview-modal-urlbar-dots {
    display: flex;
    gap: 5px;
    flex-shrink: 0;
}
.preview-modal-urlbar-dots span {
    width: 10px;
    height: 10px;
    border-radius:50%;
    background: rgba(100,116,139,.25);
    display: inline-block;
}
.preview-modal-url {
    flex: 1;
    background: var(--bg-card);
    border: 1px solid var(--border-card);
    border-radius:6px;
    padding: 5px 14px;
    font-size: .875rem;
    color: var(--text-2);
    display: flex;
    align-items: center;
    gap: 6px;
    overflow: hidden;
}
.preview-modal-url svg {
    width: 11px;
    height: 11px;
    color: #22c55e;
    flex-shrink: 0;
}
.preview-modal-url span {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.preview-modal-body {
    flex: 1;
    position: relative;
    min-height: 0;
}
.preview-modal-loading {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 14px;
    background: var(--bg-card);
    z-index: 2;
    transition: opacity .3s;
}
.preview-modal-loading.hidden {
    opacity: 0;
    pointer-events: none;
}
.preview-modal-spinner {
    width: 40px;
    height: 40px;
    border: 3px solid rgba(23,61,255,.15);
    border-top-color: var(--accent);
    border-radius:50%;
    animation: spin 0.8s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }
.preview-modal-loading p {
    font-size: .875rem;
    color: var(--text-3);
    font-weight: 600;
}
.preview-modal-iframe {
    width: 100%;
    height: 100%;
    border: none;
    display: block;
}
@media (max-width: 768px) {
    .preview-modal-overlay {
        padding: 0;
        align-items: stretch;
        justify-content: stretch;
    }
    .preview-modal-box {
        height: 100%;
        max-height: 100%;
        border-radius:0;
        width: 100%;
        max-width: 100%;
    }
    .preview-modal-header {
        padding: max(10px, env(safe-area-inset-top, 10px)) 12px 10px;
        flex-wrap: nowrap;
        gap: 6px;
        min-height: 54px;
    }
    .preview-modal-title {
        font-size: .875rem;
        flex: 1;
        min-width: 0;
        overflow: hidden;
    }
    .preview-modal-title span {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        display: block;
    }
    .preview-modal-actions {
        gap: 5px;
        flex-shrink: 0;
    }
    .preview-modal-urlbar { display: none; }
    .preview-modal-newtab span { display: none; }
    .preview-modal-newtab { padding: 7px 10px; font-size: .875rem; }
    .preview-modal-printbtn span { display: none; }
    .preview-modal-printbtn { padding: 7px 10px; }
    .preview-modal-close {
        width: 32px;
        height: 32px;
        flex-shrink: 0;
        background: rgba(239,68,68,.12);
        border-radius:50%;
        display: flex !important;
        align-items: center;
        justify-content: center;
        color: #ef4444;
    }
}






</style>
<style>body{--k-ok:#173dff}html[data-theme="dark"] body{--k-ok:#6f86ff}</style>
</head>
<body>

<!-- ═══════════ FONCTIONS JS CRITIQUES (définies tôt pour éviter les ReferenceError) ═══════════ -->
<!-- ═══════════ LOGOUT MODAL ═══════════ -->
<div class="modal-overlay" id="logoutModal">
    <div class="modal-box">
        <div class="modal-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" y1="12" x2="9" y2="12"/>
            </svg>
        </div>
        <div class="modal-title">Se déconnecter ?</div>
        <div class="modal-sub">Vous allez quitter votre espace. Toutes vos données sont sauvegardées automatiquement.</div>
        <div class="modal-actions">
            <button class="btn-sm outline" onclick="closeLogoutModal()">Annuler</button>
            <a href="#" onclick="document.getElementById('ph-logout-form').submit();return false" class="btn-sm danger">Se déconnecter</a>
        </div>
    </div>
</div>

<!-- ═══════════ PREVIEW MODAL ═══════════ -->
<div class="preview-modal-overlay" id="previewModal">
    <div class="preview-modal-box">
        <div class="preview-modal-header">
            <div class="preview-modal-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                <span id="previewModalTitle">Aperçu</span>
            </div>
            <div class="preview-modal-actions">
                <a href="#" id="previewModalNewTab" target="_blank" rel="noopener" class="preview-modal-newtab">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                    Ouvrir dans un onglet
                </a>
                <button class="preview-modal-close" onclick="closePreviewModal()" aria-label="Fermer">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
        </div>
        <div class="preview-modal-urlbar">
            <div class="preview-modal-urlbar-dots">
                <span></span><span></span><span></span>
            </div>
            <div class="preview-modal-url">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                <span id="previewModalUrl"></span>
            </div>
        </div>
        <div class="preview-modal-body">
            <div class="preview-modal-loading" id="previewModalLoading">
                <div class="preview-modal-spinner"></div>
                <p>Chargement de l'aperçu…</p>
            </div>
            <iframe class="preview-modal-iframe" id="previewModalIframe" src="" title="Aperçu" sandbox="allow-same-origin allow-scripts allow-forms allow-popups allow-popups-to-escape-sandbox allow-downloads"></iframe>
        </div>
    </div>
</div>


<!-- ═══════════ SIDEBAR ═══════════ -->
<?php $ph_nav_fab = true; include resource_path('views/user/partials/sidebar.php'); ?>

<!-- ═══════════ MAIN ═══════════ -->
<div class="main">
    <header class="topbar">
        <div class="topbar-left">
            <div>
                <div class="topbar-title">Tableau de bord</div>
                <div class="topbar-breadcrumb">Accueil &rsaquo; Tableau de bord</div>
            </div>
        </div>
        <div class="topbar-right">
            <a href="<?= BASE_PATH ?>/utilisateur/notifications" class="topbar-btn" id="notifBtn" title="Notifications">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                    <path d="M13.73 21a2 2 0 01-3.46 0"/>
                </svg>
                <?php $total_notif = ($nb_notifs_unread ?? 0) + ($nb_support_unread ?? 0); if ($total_notif > 0): ?>
                    <span class="notif-badge" id="notifBadge"><?= $total_notif > 99 ? '99+' : $total_notif ?></span>
                <?php else: ?>
                    <span class="notif-badge" id="notifBadge" style="display:none">0</span>
                <?php endif; ?>
            </a>
        </div>
    </header>

    <div class="content">

        <div class="dash-welcome">
            <div class="dash-welcome-text">
                <h1>Salut, <span><?= htmlspecialchars($user_prenom) ?></span></h1>
                <p>Votre espace pour créer vos CV, lettres de motivation et portfolios, et trouver des offres d'emploi</p>
            </div>
            <a class="dash-install" href="#installer" data-ph-installer><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M12 7v7M9 11l3 3 3-3M10 18h4"/></svg>Installer l'application</a>
            <style>.dash-install{display:inline-flex;align-items:center;gap:.5rem;min-height:2.75rem;padding:0 1.125rem;border:1px solid var(--border);border-radius:.5rem;background:var(--surface);color:var(--text);font-weight:600;font-size:.9375rem;text-decoration:none;white-space:nowrap}.dash-install:hover{border-color:var(--accent,#173DFF)}.dash-install:focus-visible{outline:2px solid var(--accent,#173DFF);outline-offset:2px}</style>
        </div>

<script type="application/json" id="ph-dash-init"><?= json_encode(['nb_portfolios'=>(int)$nb_portfolios,'nb_portfolios_total'=>(int)$nb_portfolios_total,'nb_cvs_total'=>(int)$nb_cvs_total,'nb_lettres_total'=>(int)($nb_lettres_total ?? 0),'nb_portfolios_max'=>(int)$nb_portfolios_max,'plan_name'=>(string)$user_plan_name,'jours_restants'=>$jours_restants,'expired'=>false], JSON_HEX_TAG|JSON_HEX_AMP|JSON_UNESCAPED_UNICODE) ?></script>
<div id="ph-react-dashboard">
        <?php if ($jours_restants !== null && $jours_restants <= 7 && $jours_restants > 0): ?>
        <div class="plan-alert">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
            </svg>
            Votre abonnement <strong><?= htmlspecialchars($user_plan_name) ?></strong> expire dans
            <strong><?= $jours_restants ?> jour<?= $jours_restants > 1 ? 's' : '' ?></strong>.
            <a href="<?= BASE_PATH ?>/utilisateur/abonnement">Renouveler maintenant &rarr;</a>
        </div>
        <?php endif; ?>

        <div class="stats-row">
            <div class="stat-card ph-kpi ph-ok purple">
                <div class="stat-card-inner">
                    <div class="stat-content">
                        <div class="stat-value ph-v" id="statPortfolios">
                            <?= $nb_portfolios_total ?><span class="unit"> portfolio<?= $nb_portfolios_total > 1 ? 's' : '' ?></span>
                        </div>
                        <div class="stat-label ph-l">Total portfolios</div>
                    </div>
                </div>
                <div class="stat-bar"><div class="stat-bar-fill" data-width="<?= min(100, $nb_portfolios_total * 20) ?>%"></div></div>
            </div>
            <div class="stat-card ph-kpi ph-ok orange">
                <div class="stat-card-inner">
                    <div class="stat-content">
                        <div class="stat-value ph-v" id="statCV">
                            <?= $nb_cvs_total ?><span class="unit"> CV</span>
                        </div>
                        <div class="stat-label ph-l">Total CV</div>
                    </div>
                </div>
                <div class="stat-bar"><div class="stat-bar-fill" data-width="<?= $nb_cvs_total > 0 ? min(100, $nb_cvs_total * 20) : 5 ?>%"></div></div>
            </div>
            <div class="stat-card ph-kpi ph-ok purple">
                <div class="stat-card-inner">
                    <div class="stat-content">
                        <div class="stat-value ph-v" id="statLettres">
                            <?= (int) ($nb_lettres_total ?? 0) ?><span class="unit"> lettre<?= ($nb_lettres_total ?? 0) > 1 ? 's' : '' ?></span>
                        </div>
                        <div class="stat-label ph-l">Lettres de motivation</div>
                    </div>
                </div>
                <div class="stat-bar"><div class="stat-bar-fill" data-width="<?= min(100, (int) ($nb_lettres_total ?? 0) * 20) ?>%"></div></div>
            </div>
        </div>

        <!-- CTA CREATION - bien visibles -->
        <div class="create-cta-row">
            <a href="<?= BASE_PATH ?>/utilisateur/portfolios" class="create-cta-card purple">
                <div class="create-cta-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                </div>
                <div class="create-cta-text">
                    <h4>Cr&eacute;er un portfolio</h4>
                    <p>D&eacute;marrez un nouveau portfolio professionnel</p>
                </div>
            </a>
            <a href="<?= BASE_PATH ?>/utilisateur/cv?nouveau=1" class="create-cta-card purple">
                <div class="create-cta-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                </div>
                <div class="create-cta-text">
                    <h4>Cr&eacute;er un CV</h4>
                    <p>D&eacute;marrez un nouveau CV professionnel</p>
                </div>
            </a>
            <a href="<?= BASE_PATH ?>/utilisateur/portfolios" class="create-cta-card outline">
                <div class="create-cta-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                </div>
                <div class="create-cta-text">
                    <h4>Voir mes portfolios</h4>
                    <p><?= $nb_portfolios_total ?> portfolio<?= $nb_portfolios_total > 1 ? 's' : '' ?> au total</p>
                </div>
            </a>
            <a href="<?= BASE_PATH ?>/utilisateur/cv" class="create-cta-card outline">
                <div class="create-cta-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                </div>
                <div class="create-cta-text">
                    <h4>Voir mes CV</h4>
                    <p><?= $nb_cvs_total ?> CV au total</p>
                </div>
            </a>
        </div>

        <div class="plan-info-row">
            <div class="plan-info-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                Plan : <strong><?= htmlspecialchars($user_plan_name) ?></strong>
            </div>
            <div class="plan-info-sep"></div>
            <div class="plan-info-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                <?php if ($nb_portfolios_max === 0 && \App\Services\Billing\Brouillons::compris(auth()->user(), 'portfolio') === 0): ?>
                    Portfolios : <strong>non compris</strong>
                <?php elseif ($nb_portfolios_max === 0): ?>
                    Portfolios : <strong>Illimités</strong>
                <?php else: ?>
                    Portfolios : <strong><?= $nb_portfolios ?> / <?= $nb_portfolios_max ?></strong>
                <?php endif; ?>
            </div>
            <?php if ($jours_restants !== null): ?>
            <div class="plan-info-sep"></div>
            <div class="plan-info-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                Expire dans : <strong><?= $jours_restants ?> jour<?= $jours_restants > 1 ? 's' : '' ?></strong>
            </div>
            <?php endif; ?>
            <div style="margin-left:auto">
                <a href="<?= BASE_PATH ?>/utilisateur/abonnement" class="btn-sm outline">Gerer mon plan &rarr;</a>
            </div>
        </div>

</div><!-- /#ph-react-dashboard (rendu React, mis à jour en direct) -->

        <!-- ═══ Mes documents en rangées (CV, lettres, portfolios) : téléphone et ordinateur ═══ -->
        <?php
        $__dmB = rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/');
        $__dmE = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $__dmPhoto = static function ($p) use ($__dmB): string {
            $n = \App\Services\MediaStore::normalize($p);
            return $n ? $__dmB.'/'.$n : '';
        };
        $__dmInit = static fn ($a, $b): string => mb_strtoupper(mb_substr(trim((string) $a), 0, 1).mb_substr(trim((string) $b), 0, 1)) ?: 'CV';
        ?>
        <div class="dm-rows">
            <section class="dm-row" aria-labelledby="dmCvTitle">
                <div class="dm-head"><h2 id="dmCvTitle">CV</h2><a class="dm-more" href="<?= $__dmB ?>/utilisateur/cv" aria-label="Voir tous mes CV"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></a></div>
                <div class="dm-scroll">
                    <a class="dm-new" href="<?= $__dmB ?>/utilisateur/cv?nouveau=1"><span>Créer un nouveau CV</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></a>
                    <?php foreach (array_slice($cvList ?? [], 0, 8) as $__cv): $__ph = $__dmPhoto($__cv['photo_path'] ?? ''); $__nm = trim(($__cv['doc_name'] ?? '') ?: trim(($__cv['prenom'] ?? '').' '.($__cv['nom'] ?? ''))) ?: 'CV sans nom'; ?>
                    <a class="dm-card" href="<?= $__dmB ?>/utilisateur/cv/<?= (int) $__cv['id'] ?>/edit">
                        <span class="dm-thumb"><?= $__ph !== '' ? '<img src="'.$__dmE($__ph).'" alt="" loading="lazy" onerror="this.remove()">' : '<b>'.$__dmE($__dmInit($__cv['prenom'] ?? '', $__cv['nom'] ?? '')).'</b>' ?><i class="dm-chip <?= ! empty($__cv['est_publie']) ? 'is-on' : '' ?>"><?= ! empty($__cv['est_publie']) ? 'Enregistré' : 'Brouillon' ?></i></span>
                        <span class="dm-name"><?= $__dmE($__nm) ?></span>
                        <span class="dm-sub">Modifié <time data-dm-ago="<?= $__dmE($__cv['updated_at'] ?? '') ?>"></time></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="dm-row" aria-labelledby="dmLmTitle">
                <div class="dm-head"><h2 id="dmLmTitle">Lettres de motivation</h2><a class="dm-more" href="<?= $__dmB ?>/utilisateur/lettres" aria-label="Voir toutes mes lettres"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></a></div>
                <div class="dm-scroll">
                    <a class="dm-new" href="<?= $__dmB ?>/utilisateur/lettres"><span>Créer une nouvelle lettre</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></a>
                    <?php foreach ($lettres ?? [] as $__lm): $__nm = trim((string) ($__lm['doc_name'] ?? '')) ?: 'Lettre sans nom'; ?>
                    <a class="dm-card" href="<?= $__dmB ?>/utilisateur/lettres/<?= (int) $__lm['id'] ?>/edit">
                        <span class="dm-thumb"><b>LM</b></span>
                        <span class="dm-name"><?= $__dmE($__nm) ?></span>
                        <span class="dm-sub">Modifié <time data-dm-ago="<?= $__dmE($__lm['updated_at'] ?? '') ?>"></time></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="dm-row" aria-labelledby="dmPfTitle">
                <div class="dm-head"><h2 id="dmPfTitle">Portfolios</h2><a class="dm-more" href="<?= $__dmB ?>/utilisateur/portfolios" aria-label="Voir tous mes portfolios"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></a></div>
                <div class="dm-scroll">
                    <a class="dm-new" href="<?= $__dmB ?>/utilisateur/portfolios"><span>Créer un nouveau portfolio</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></a>
                    <?php foreach (array_slice($portfolios ?? [], 0, 8) as $__pf): $__ph = $__dmPhoto($__pf['photo_path'] ?? ''); $__nm = trim(($__pf['prenom'] ?? '').' '.($__pf['nom'] ?? '')) ?: 'Portfolio'; ?>
                    <a class="dm-card" href="<?= $__dmB ?>/utilisateur/portfolios/<?= (int) $__pf['id'] ?>/edit">
                        <span class="dm-thumb"><?= $__ph !== '' ? '<img src="'.$__dmE($__ph).'" alt="" loading="lazy" onerror="this.remove()">' : '<b>'.$__dmE($__dmInit($__pf['prenom'] ?? '', $__pf['nom'] ?? '')).'</b>' ?><i class="dm-chip <?= ! empty($__pf['est_publie']) ? 'is-on' : '' ?>"><?= ! empty($__pf['est_publie']) ? 'Publié' : 'Brouillon' ?></i></span>
                        <span class="dm-name"><?= $__dmE($__nm) ?></span>
                        <span class="dm-sub"><?= $__dmE(($__pf['titre'] ?? '') !== '' ? $__pf['titre'] : 'Modifié') ?><?php if (($__pf['titre'] ?? '') === ''): ?> <time data-dm-ago="<?= $__dmE($__pf['updated_at'] ?? '') ?>"></time><?php endif; ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>

    </div><!-- /.content -->
</div><!-- /.main -->

<script>
// ── Date ─────────────────────────────────────────────────────
const DAYS   = ['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'];
const MONTHS = ['Janvier','Fevrier','Mars','Avril','Mai','Juin','Juillet','Aout','Septembre','Octobre','Novembre','Decembre'];


// ── Rangées mobiles : « Modifié il y a … » (dates en UTC en base, affichées dans le fuseau du navigateur) ──
(function () {
    var rtf = (window.Intl && Intl.RelativeTimeFormat) ? new Intl.RelativeTimeFormat('fr', { numeric: 'auto' }) : null;
    document.querySelectorAll('time[data-dm-ago]').forEach(function (t) {
        var raw = t.getAttribute('data-dm-ago'); if (!raw) return;
        var d = new Date(raw.replace(' ', 'T') + 'Z'); if (isNaN(d)) return;
        var s = Math.round((d.getTime() - Date.now()) / 1000), a = Math.abs(s), v, u;
        if (a < 60) { t.textContent = "à l'instant"; return; }
        if (a < 3600) { v = Math.round(s / 60); u = 'minute'; }
        else if (a < 86400) { v = Math.round(s / 3600); u = 'hour'; }
        else if (a < 2592000) { v = Math.round(s / 86400); u = 'day'; }
        else { t.textContent = d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }); return; }
        t.textContent = rtf ? rtf.format(v, u) : d.toLocaleDateString('fr-FR');
    });
})();

// ── Sidebar mobile ───────────────────────────────────────────


// ── Logout modal ─────────────────────────────────────────────
function openLogoutModal()  { document.getElementById('logoutModal').classList.add('open'); }
function closeLogoutModal() { document.getElementById('logoutModal').classList.remove('open'); }
document.getElementById('logoutModal').addEventListener('click', function(e) {
    if (e.target === this) closeLogoutModal();
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') { closeLogoutModal(); closePreviewModal(); }
});

// ── Preview modal ─────────────────────────────────────────────
function openPreviewModal(url, title, newTabUrl) {
    var overlay  = document.getElementById('previewModal');
    var iframe   = document.getElementById('previewModalIframe');
    var loading  = document.getElementById('previewModalLoading');
    var titleEl  = document.getElementById('previewModalTitle');
    var urlEl    = document.getElementById('previewModalUrl');
    var newTabEl = document.getElementById('previewModalNewTab');

    titleEl.textContent = title || 'Aperçu';
    urlEl.textContent   = (newTabUrl || url).replace(/^https?:\/\//, '');
    newTabEl.href       = newTabUrl || url;

    loading.classList.remove('hidden');
    iframe.src = '';
    iframe.onload = function() {
        loading.classList.add('hidden');
    };
    iframe.src = url;

    overlay.classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closePreviewModal() {
    var overlay = document.getElementById('previewModal');
    var iframe  = document.getElementById('previewModalIframe');
    overlay.classList.remove('open');
    iframe.src = '';
    document.body.style.overflow = '';
}
document.getElementById('previewModal').addEventListener('click', function(e) {
    if (e.target === this) closePreviewModal();
});

// ── Barres de progression ────────────────────────────────────
setTimeout(function() {
    document.querySelectorAll('.stat-bar-fill').forEach(function(bar) {
        bar.style.width = bar.dataset.width || '0%';
    });
}, 350);

// ── Helpers ───────────────────────────────────────────────────
function escapeHtml(text) {
    var div = document.createElement('div');
    div.textContent = String(text || '');
    return div.innerHTML;
}



</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
<?php if (is_string(session('status')) && session('status') !== ''): /* message après connexion Google / Facebook (« compte créé », « déjà un compte ») */ ?>
<div id="phFlash" role="status" style="position:fixed;left:50%;bottom:1.5rem;transform:translateX(-50%);z-index:9999;max-width:min(92vw,32.5rem);padding:.75rem 1.125rem;border-radius:.75rem;background:#1f2430;color:#fff;font-size:.9rem;line-height:1.45;box-shadow:0 10px 30px rgba(0,0,0,.25)"></div>
<script>(function(){var d=document.getElementById('phFlash');d.textContent=<?= json_encode((string) session('status'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;setTimeout(function(){d.remove();},7000);})();</script>
<?php endif; ?>
</body>
</html>