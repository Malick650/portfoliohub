<?php
/**
 * Template : Prestige
 * Portfolio haute-gamme avec animations premium
 */

if (!isset($portfolio)) {
    http_response_code(400);
    exit('Données portfolio manquantes.');
}

$fullName = htmlspecialchars(trim(($portfolio['nom'] ?? '') . ' ' . ($portfolio['prenom'] ?? '')));
$titre    = htmlspecialchars($portfolio['titre']    ?? '');
$bio      = htmlspecialchars($portfolio['bio']      ?? '');
$loc      = htmlspecialchars($portfolio['localisation'] ?? '');

foreach (['competences','langues','pourquoi_moi','formations','experiences','projets','services','formations_proposees','temoignages','faq'] as $f) {
    if (isset($portfolio[$f]) && is_string($portfolio[$f])) {
        $portfolio[$f] = json_decode($portfolio[$f], true) ?: [];
    }
    if (!isset($portfolio[$f])) $portfolio[$f] = [];
}
require_once app_path('Support/Legacy/portfolio_clean.php');
pf_clean_blank_sections($portfolio); // retire les lignes vides : une section sans contenu ne s'affiche pas

$faqItems = array_values(array_filter($portfolio['faq'], function ($item) {
    return !empty($item['question']) && trim($item['question']) !== '';
}));

$initials = strtoupper(substr($portfolio['nom'] ?? 'P', 0, 1) . substr($portfolio['prenom'] ?? '', 0, 1));
require_once app_path('Support/Legacy/video_embed.php');
require_once app_path('Support/Legacy/video_inline.php');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $fullName ?> — Portfolio</title>
  <meta name="description" content="<?= htmlspecialchars(mb_substr($portfolio['bio'] ?? '', 0, 160)) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,300&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
  <style>
    /* CSS custom property for conic-gradient rotation (snake border) */
    @property --border-angle {
      syntax: '<angle>';
      initial-value: 0deg;
      inherits: false;
    }

    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    :root {
      --c-bg:        #0a0908;
      --c-surface:   #141210;
      --c-surface-2: #1c1a17;
      --c-border:    rgba(255,255,255,.07);
      --c-border-2:  rgba(255,255,255,.12);
      --c-gold:      #c9a84c;
      --c-gold-2:    #e8c97a;
      --c-gold-dim:  rgba(201,168,76,.12);
      --c-text:      #f0ebe2;
      --c-text-2:    #a89f8c;
      --c-text-3:    #5a5245;
      --c-accent:    #ff6b35;
      --grad-gold:   linear-gradient(135deg, #c9a84c 0%, #e8c97a 50%, #c9a84c 100%);
      --grad-dark:   linear-gradient(180deg, #0a0908 0%, #141210 100%);
      --r:           16px;
      --r-sm:        8px;
      --r-lg:        24px;
      --ease-out:    cubic-bezier(0.16, 1, 0.3, 1);
      --ease-in-out: cubic-bezier(0.4, 0, 0.2, 1);
      --font-display:'Instrument Serif', Georgia, serif;
      --font-body:   'DM Sans', sans-serif;
      --font-mono:   'DM Mono', monospace;
    }

    html { scroll-behavior: smooth; font-size: 16px; }
    body {
      font-family: var(--font-body);
      background: var(--c-bg);
      color: var(--c-text);
      min-height: 100vh;
      overflow-x: hidden;
      cursor: auto;
    }
    a { color: inherit; text-decoration: none; }
    img { max-width: 100%; display: block; }

    /* ─── CURSOR ─── */
    #cursor {
      width: 12px; height: 12px;
      background: var(--c-gold);
      border-radius: 50%;
      position: fixed; top: 0; left: 0;
      pointer-events: none; z-index: 9999;
      transform: translate(-50%, -50%);
      transition: width .2s, height .2s, background .2s;
      mix-blend-mode: screen;
    }
    #cursor-ring {
      width: 40px; height: 40px;
      border: 1.5px solid rgba(201,168,76,.4);
      border-radius: 50%;
      position: fixed; top: 0; left: 0;
      pointer-events: none; z-index: 9998;
      transform: translate(-50%, -50%);
      transition: width .4s var(--ease-out), height .4s var(--ease-out), border-color .3s;
    }
    body:has(a:hover) #cursor, body:has(button:hover) #cursor { width: 6px; height: 6px; }
    body:has(a:hover) #cursor-ring, body:has(button:hover) #cursor-ring {
      width: 60px; height: 60px; border-color: rgba(201,168,76,.7);
    }

    /* ─── NOISE ─── */
    body::before {
      content: '';
      position: fixed; inset: 0;
      background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='1'/%3E%3C/svg%3E");
      opacity: .03; pointer-events: none; z-index: 9997;
    }

    /* ─── NAV ─── */
    .nav {
      position: fixed; top: 0; left: 0; right: 0; z-index: 500;
      padding: 20px 5%;
      display: flex; align-items: center; justify-content: space-between;
      transition: background .4s, backdrop-filter .4s, padding .4s;
    }
    .nav.scrolled {
      background: rgba(10,9,8,.88);
      backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px);
      border-bottom: 1px solid var(--c-border);
      padding: 14px 5%;
    }
    .nav-logo {
      font-family: var(--font-display);
      font-size: 1.4rem; font-weight: 600; letter-spacing: .04em;
      color: var(--c-gold); cursor: pointer;
      max-width: 40%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
      flex-shrink: 0;
    }
    .nav-links-wrap { display: flex; align-items: center; gap: 1.7rem; min-width: 0; flex: 1; justify-content: flex-end; }
    .nav-links {
      display: flex; gap: 1.7rem; align-items: center;
      overflow-x: auto; scrollbar-width: none; -ms-overflow-style: none;
      min-width: 0;
    }
    .nav-links::-webkit-scrollbar { display: none; }
    .nav-links a {
      font-size: .78rem; font-weight: 500; letter-spacing: .12em;
      text-transform: uppercase; color: var(--c-text-2);
      transition: color .25s; position: relative; white-space: nowrap; flex-shrink: 0;
    }
    .nav-links a::after {
      content: ''; position: absolute; bottom: -4px; left: 0; right: 0;
      height: 1px; background: var(--c-gold);
      transform: scaleX(0); transition: transform .3s var(--ease-out);
    }
    .nav-links a:hover { color: var(--c-gold); }
    .nav-links a:hover::after { transform: scaleX(1); }
    .nav-links a.nav-active { color: var(--c-gold); }
    .nav-links a.nav-active::after { transform: scaleX(1); }
    .nav-cta {
      padding: 9px 20px; border: 1px solid var(--c-gold); border-radius: 50px;
      font-size: .75rem; font-weight: 600; letter-spacing: .1em;
      text-transform: uppercase; color: var(--c-gold) !important;
      transition: background .25s, color .25s !important;
    }
    .nav-cta::after { display: none !important; }
    .nav-cta:hover { background: var(--c-gold); color: var(--c-bg) !important; }
    .nav-mobile-btn {
      display: none; flex-direction: column; gap: 5px;
      cursor: pointer; padding: 4px; flex-shrink: 0;
    }
    .nav-mobile-btn span { width: 24px; height: 1.5px; background: var(--c-text-2); transition: .3s; }
    .nav-mobile-btn.open span:nth-child(1) { transform: rotate(45deg) translate(5px, 5px); }
    .nav-mobile-btn.open span:nth-child(2) { opacity: 0; }
    .nav-mobile-btn.open span:nth-child(3) { transform: rotate(-45deg) translate(5px, -5px); }

    /* ─── HERO ─── */
    .hero {
      min-height: 100vh;
      display: grid; grid-template-columns: 1fr 1fr;
      position: relative; overflow: hidden;
    }
    .hero-left {
      display: flex; flex-direction: column; justify-content: center;
      padding: 120px 6% 80px; position: relative; z-index: 2;
    }
    .hero-eyebrow {
      display: flex; align-items: center; gap: 12px;
      margin-bottom: 28px; opacity: 0;
      animation: fadeUp .8s var(--ease-out) .2s forwards;
    }
    .hero-line { width: 40px; height: 1px; background: var(--c-gold); flex-shrink: 0; }
    .hero-eyebrow-text {
      font-size: .72rem; font-weight: 500; letter-spacing: .2em;
      text-transform: uppercase; color: var(--c-gold);
    }
    .hero-name {
      font-family: var(--font-display);
      font-size: clamp(2.6rem, 6vw, 6rem);
      font-weight:500; line-height: 1.05; letter-spacing: -.02em;
      margin-bottom: 16px; opacity: 0;
      animation: fadeUp .9s var(--ease-out) .35s forwards;
    }
    .hero-name em { color: var(--c-gold); }
    .hero-title {
      font-size: clamp(.88rem, 1.5vw, 1.1rem);
      font-weight:500; color: var(--c-text-2); line-height: 1.6;
      margin-bottom: 40px; max-width: 420px; opacity: 0;
      animation: fadeUp .9s var(--ease-out) .5s forwards;
    }
    .hero-actions {
      display: flex; gap: 16px; flex-wrap: wrap;
      opacity: 0; animation: fadeUp .9s var(--ease-out) .65s forwards;
    }
    .hero-actions > .btn-primary, .hero-actions > .btn-outline { flex: 1 1 200px; justify-content: center; }
    .contact-btn-row { display: flex; flex-wrap: wrap; gap: 12px; }
    .contact-btn-row > .btn-primary, .contact-btn-row > .btn-outline { flex: 1 1 200px; justify-content: center; }
    .btn-primary {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 14px 28px; background: var(--c-gold); color: var(--c-bg);
      border-radius: 50px; font-size: .82rem; font-weight: 600;
      letter-spacing: .06em; text-transform: uppercase;
      transition: transform .25s var(--ease-out), box-shadow .25s;
      cursor: pointer; border: none;
    }
    .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 16px 40px rgba(201,168,76,.35); }
    .btn-outline {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 14px 28px; border: 1px solid var(--c-border-2);
      color: var(--c-text-2); border-radius: 50px;
      font-size: .82rem; font-weight: 500; letter-spacing: .06em;
      text-transform: uppercase; transition: border-color .25s, color .25s;
      cursor: pointer; background: transparent;
    }
    .btn-outline:hover { border-color: var(--c-gold); color: var(--c-gold); }
    .hero-stats {
      display: flex; gap: 40px; flex-wrap: wrap;
      margin-top: 60px; padding-top: 40px;
      border-top: 1px solid var(--c-border);
      opacity: 0; animation: fadeUp .9s var(--ease-out) .8s forwards;
    }
    .hero-stat-val {
      font-family: var(--font-display); font-size: 2.4rem;
      font-weight: 600; color: var(--c-gold); line-height: 1.15; display: block;
    }
    .hero-stat-lbl {
      font-size: .72rem; color: var(--c-text-3); margin-top: 8px;
      letter-spacing: .08em; text-transform: uppercase;
    }
    .hero-stat-val-sm { font-size: 1.3rem; white-space: nowrap; }
    .hero-stat-custom { min-width: 0; }
    .hero-right { position: relative; overflow: hidden; }
    .hero-photo-wrap {
      position: absolute; inset: 0;
      opacity: 0; animation: fadeIn .8s ease .6s forwards;
    }
    .hero-photo-wrap img { width: 100%; height: 100%; object-fit: cover; object-position: top center; }
    .hero-photo-overlay {
      position: absolute; inset: 0;
      background: linear-gradient(90deg, var(--c-bg) 0%, transparent 30%, transparent 70%, rgba(10,9,8,.4) 100%);
    }
    .hero-photo-placeholder {
      width: 100%; height: 100%;
      display: flex; align-items: center; justify-content: center;
      background: var(--c-surface); color: var(--c-gold); opacity: .4;
    }
    .hero-photo-placeholder svg { width: 30%; height: 30%; min-width: 64px; min-height: 64px; stroke: currentColor; }
    .hero-scroll-hint {
      position: absolute; bottom: 32px; left: 6%;
      display: flex; align-items: center; gap: 10px;
      font-size: .68rem; letter-spacing: .2em; text-transform: uppercase;
      color: var(--c-text-3); opacity: 0; animation: fadeIn 1s ease 1.2s forwards;
    }
    .scroll-line {
      width: 1px; height: 40px;
      background: linear-gradient(to bottom, var(--c-gold), transparent);
      animation: scrollPulse 2s ease-in-out infinite;
    }
    @keyframes scrollPulse {
      0%, 100% { opacity: .4; transform: scaleY(1); }
      50% { opacity: 1; transform: scaleY(.7); }
    }
/* ========== WOW ANIMATIONS ========== */
@keyframes cardReveal { 0%{opacity:0;transform:translateY(40px) scale(.94)} 60%{transform:translateY(-5px) scale(1.01)} 100%{opacity:1;transform:none} }
@keyframes iconPop { 0%{transform:scale(0) rotate(-30deg)} 70%{transform:scale(1.15) rotate(5deg)} 100%{transform:scale(1) rotate(0)} }
@keyframes shimmerSlide { 0%{left:-100%} 100%{left:200%} }
@keyframes borderPulse { 0%,100%{border-color:rgba(var(--accent-rgb,109,40,217),.15)} 50%{border-color:rgba(var(--accent-rgb,109,40,217),.5)} }

    .hero-deco {
      position: absolute; top: 60px; right: 6%;
      width: 260px; height: 260px;
      border: 1px solid var(--c-border); border-radius: 50%;
      opacity: .3; animation: spinSlow 30s linear infinite;
    }
    .hero-deco::after {
      content: ''; position: absolute; top: 20px; left: 20px; right: 20px; bottom: 20px;
      border: 1px dashed var(--c-gold); border-radius: 50%; opacity: .4;
    }
    @keyframes spinSlow { to { transform: rotate(360deg); } }
    @keyframes fadeUp { from { opacity:0; transform:translateY(30px); } to { opacity:1; transform:translateY(0); } }
    @keyframes fadeIn  { from { opacity:0; } to { opacity:1; } }

    /* ─── SECTIONS ─── */
    .section { padding: 100px 5%; position: relative; }
    .section-alt { background: var(--c-surface); }
    .section-inner { max-width: 1200px; margin: 0 auto; }
    .section-tag { display: inline-flex; align-items: center; gap: 10px; margin-bottom: 20px; }
    .section-tag-dot { width: 6px; height: 6px; border-radius: 50%; background: var(--c-gold); }
    .section-tag-text {
      font-size: .68rem; font-weight: 600; letter-spacing: .2em;
      text-transform: uppercase; color: var(--c-gold);
    }
    .section-title {
      font-family: var(--font-display);
      font-size: clamp(2rem, 5vw, 4.5rem);
      font-weight:500; line-height: 1.1; letter-spacing: -.02em; margin-bottom: 60px;
    }
    .section-title em { color: var(--c-gold); }

    /* ─── REVEAL ANIMATIONS — masque uniquement si JS actif ─── */
    body.js-on .reveal {
      opacity: 0;
      transform: translateY(40px);
      transition: opacity .8s var(--ease-out), transform .8s var(--ease-out);
    }
    body.js-on .reveal.visible { opacity: 1; transform: translateY(0); }
    body.js-on .reveal-left  { opacity: 0; transform: translateX(-50px); transition: opacity .8s var(--ease-out), transform .8s var(--ease-out); }
    body.js-on .reveal-left.visible  { opacity: 1; transform: translateX(0); }
    body.js-on .reveal-right { opacity: 0; transform: translateX(50px);  transition: opacity .8s var(--ease-out), transform .8s var(--ease-out); }
    body.js-on .reveal-right.visible { opacity: 1; transform: translateX(0); }
    body.js-on .reveal-scale { opacity: 0; transform: scale(.88); transition: opacity .7s var(--ease-out), transform .7s var(--ease-out); }
    body.js-on .reveal-scale.visible { opacity: 1; transform: scale(1); }
    body.js-on .reveal-delay-1 { transition-delay: .1s; }
    body.js-on .reveal-delay-2 { transition-delay: .2s; }
    body.js-on .reveal-delay-3 { transition-delay: .3s; }
    body.js-on .reveal-delay-4 { transition-delay: .4s; }
    body.js-on .reveal-delay-5 { transition-delay: .5s; }
    body.js-on .reveal-delay-6 { transition-delay: .6s; }

    /* ─── À PROPOS ─── */
    .about-grid {
      display: grid; grid-template-columns: 1fr 1.4fr;
      gap: 80px; align-items: center;
    }
    .about-grid > * { min-width: 0; overflow: hidden; }
    .about-photo-wrap { position: relative; }
    .about-photo {
      width: 100%; aspect-ratio: 3/4;
      border-radius: var(--r); overflow: hidden; position: relative;
    }
    .about-photo img {
      width: 100%; height: 100%; object-fit: cover; object-position: top;
      transition: transform .6s var(--ease-out);
    }
    .about-photo:hover img { transform: scale(1.04); }
    .about-photo-badge {
      position: absolute; bottom: -20px; right: -20px;
      width: 110px; height: 110px; background: var(--c-gold);
      border-radius: 50%; display: flex; align-items: center;
      justify-content: center; flex-direction: column; text-align: center; padding: 12px;
      animation: badgePulse 3s ease-in-out infinite;
    }
    @keyframes badgePulse {
      0%, 100% { box-shadow: 0 0 0 0 rgba(201,168,76,.4); }
      50% { box-shadow: 0 0 0 14px rgba(201,168,76,.0); }
    }
    .about-photo-badge strong {
      font-family: var(--font-display); font-size: 1.8rem;
      font-weight: 700; color: var(--c-bg); line-height: 1;
    }
    .about-photo-badge span {
      font-size: .55rem; font-weight: 600; letter-spacing: .08em;
      text-transform: uppercase; color: rgba(10,9,8,.65); margin-top: 3px;
    }
    .about-photo-initials {
      width: 100%; height: 100%;
      display: flex; align-items: center; justify-content: center;
      background: var(--c-surface-2); color: var(--c-gold); opacity: .5;
    }
    .about-photo-initials svg { width: 34%; height: 34%; min-width: 56px; min-height: 56px; stroke: currentColor; }
    .about-bio { font-size: 1.05rem; line-height: 1.85; color: var(--c-text-2); margin-bottom: 40px; }
    .about-skills-title {
      font-size: .72rem; font-weight: 600; letter-spacing: .2em;
      text-transform: uppercase; color: var(--c-text-3); margin-bottom: 16px;
    }
    .skills-wrap { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 40px; max-width: 100%; overflow: hidden; }
    .skill-pill {
      padding: 7px 14px; background: var(--c-gold-dim);
      border: 1px solid rgba(201,168,76,.25); border-radius: 50px;
      font-size: .78rem; font-weight: 500; color: var(--c-gold-2);
      transition: border-color .25s, color .25s, background .25s, transform .25s;
      animation: pillIn .4s var(--ease-out) both;
      word-break: break-word; overflow-wrap: anywhere;
      max-width: min(260px, 100%);
    }
    .skill-pill:hover {
      border-color: var(--c-gold); color: var(--c-gold);
      background: var(--c-gold-dim); transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(201,168,76,.2);
    }
    @keyframes pillIn { from { opacity: 0; transform: scale(.8) translateY(8px); } to { opacity: 1; transform: scale(1) translateY(0); } }
    .langs-wrap { display: flex; flex-wrap: wrap; gap: 8px; }
    .lang-pill {
      padding: 6px 14px; background: var(--c-gold-dim);
      border: 1px solid rgba(201,168,76,.25); border-radius: 50px;
      font-size: .75rem; font-weight: 500; color: var(--c-gold-2);
      transition: transform .25s, box-shadow .25s;
    }
    .lang-pill:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(201,168,76,.2); }

    /* ─── POURQUOI MOI ─── */
    .why-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 20px; }
    .why-card {
      padding: 40px 32px; border: 2px solid var(--c-border); border-radius: var(--r);
      background: var(--c-surface); position: relative; overflow: hidden;
      transition: border-color .35s, transform .35s var(--ease-out), box-shadow .35s; cursor: default;
    }
    .why-card::before {
      content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px;
      background: var(--grad-gold); transform: scaleX(0); transition: transform .4s var(--ease-out);
    }
    .why-card:hover { border-color: rgba(201,168,76,.5); transform: translateY(-6px) scale(1.02); box-shadow: 0 24px 60px rgba(0,0,0,.5), 0 0 0 1px rgba(201,168,76,.15); }
    .why-card::after { content:''; position:absolute; top:0; left:-100%; width:60%; height:100%; background:linear-gradient(90deg,transparent,rgba(201,168,76,.12),transparent); transform:skewX(-20deg); pointer-events:none; }
    .why-card:hover::after { animation:shimmerSlide .7s ease forwards; }
    .why-card.reveal.visible { animation: cardReveal .7s cubic-bezier(.22,1,.36,1) both; }
    .why-card:hover::before { transform: scaleX(1); }
    @keyframes why-shimmer { 0%,100%{opacity:0} 50%{opacity:1} }
    .why-num { font-family: var(--font-mono); font-size: .72rem; color: var(--c-text-3); margin-bottom: 24px; letter-spacing: .1em; }
    .why-card-title { font-family: var(--font-display); font-size: 1.6rem; font-weight: 700; margin-bottom: 16px; letter-spacing: -.03em; background: linear-gradient(135deg, var(--c-text), rgba(201,168,76,1)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
    .why-card-desc { font-size: 1rem; color: var(--c-text-2); line-height: 1.8; }

    /* ─── TIMELINE ─── */
    .timeline-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 60px; }
    .timeline-col-title {
      font-family: var(--font-display); font-size: 1.6rem; font-weight:500;
      color: var(--c-gold); margin-bottom: 36px; display: flex; align-items: center; gap: 14px;
    }
    .timeline-col-title svg { opacity: .7; flex-shrink: 0; }
    .timeline { position: relative; padding-left: 32px; }
    .timeline::before {
      content: ''; position: absolute; left: 0; top: 6px; bottom: 6px;
      width: 3px; border-radius: 2px;
      background: linear-gradient(to bottom, var(--c-gold), rgba(201,168,76,.1));
    }
    .timeline-item { position: relative; margin-bottom: 36px; }
    body.js-on .timeline-item {
      opacity: 0; transform: translateX(-20px);
      transition: opacity .6s var(--ease-out), transform .6s var(--ease-out);
    }
    body.js-on .timeline-item.tl-visible { opacity: 1; transform: translateX(0); }
    .timeline-item:last-child { margin-bottom: 0; }
    .timeline-dot {
      display: block; flex-shrink: 0;
      fill: var(--c-gold);
      filter: drop-shadow(0 0 4px rgba(201,168,76,.4));
      transition: filter .3s, transform .3s;
    }
    .timeline-item:hover .timeline-dot { filter: drop-shadow(0 0 10px rgba(201,168,76,.7)); transform: translateX(2px); }
    .timeline-period-row {
      display: flex; align-items: center; gap: 8px; margin-bottom: 6px;
    }
    .timeline-period {
      font-family: var(--font-mono); font-size: .68rem; color: var(--c-gold);
      letter-spacing: .1em;
    }
    .timeline-title { font-size: 1rem; font-weight: 600; margin-bottom: 4px; }
    .timeline-sub { font-size: .82rem; color: var(--c-text-2); }
    .timeline-badge {
      display: inline-flex; margin-top: 8px; padding: 3px 10px;
      background: var(--c-gold-dim); border: 1px solid rgba(201,168,76,.2);
      border-radius: 50px; font-size: .68rem; color: var(--c-gold-2); font-weight: 500;
    }
    .timeline-diplome {
      margin-top: 10px; border-radius: var(--r-sm); overflow: hidden;
      max-width: 160px; border: 1px solid var(--c-border); cursor: pointer;
    }
    .timeline-diplome img { width: 100%; height: 100px; object-fit: cover; display: block; transition: transform .3s var(--ease-out); }
    .timeline-diplome:hover img { transform: scale(1.05); }

    /* ─── PROJECT CARDS — Snake border ─── */
    .projects-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
      gap: 28px;
    }

    @keyframes snakeBorder {
      to { --border-angle: 360deg; }
    }

    .project-card {
      border-radius: var(--r);
      overflow: hidden;
      background: var(--c-surface);
      position: relative;
      transition: transform .4s var(--ease-out), box-shadow .4s;
      /* Snake border via pseudo-element */
      isolation: isolate;
    }
    /* Outer glow wrapper */
    .project-card-wrap {
      position: relative;
      border-radius: calc(var(--r) + 2px);
      padding: 1px;
      background: conic-gradient(
        from var(--border-angle),
        transparent 0deg,
        transparent 200deg,
        var(--c-gold) 260deg,
        var(--c-gold-2) 285deg,
        var(--c-gold) 310deg,
        transparent 340deg,
        transparent 360deg
      );
      animation: snakeBorder 5s linear infinite;
      box-shadow: 0 0 30px rgba(201,168,76,.08);
      transition: box-shadow .4s;
    }
    .project-card-wrap:nth-child(1) { animation-delay:    0s; }
    .project-card-wrap:nth-child(2) { animation-delay: -1.25s; }
    .project-card-wrap:nth-child(3) { animation-delay: -2.5s; }
    .project-card-wrap:nth-child(4) { animation-delay: -3.75s; }
    .project-card-wrap:nth-child(5) { animation-delay: -1.0s; }
    .project-card-wrap:nth-child(6) { animation-delay: -2.0s; }
    .project-card-wrap:hover {
      box-shadow: 0 0 60px rgba(201,168,76,.3), 0 30px 60px rgba(0,0,0,.55);
      animation-duration: 2s;
    }
    .project-card-wrap:hover .project-card { transform: translateY(-4px); }

    /* Gallery */
    .project-gallery {
      position: relative; aspect-ratio: 16/9; overflow: hidden; background: var(--c-surface-2);
    }
    .project-gallery img {
      width: 100%; height: 100%; object-fit: cover;
      transition: transform .5s var(--ease-out);
    }
    .project-card-wrap:hover .project-gallery img { transform: scale(1.06); }
    .project-gallery-placeholder {
      width: 100%; height: 100%;
      display: flex; align-items: center; justify-content: center;
      background: linear-gradient(135deg, var(--c-surface-2), var(--c-surface));
    }
    .project-gallery-placeholder span { font-family: var(--font-display); font-size: 3rem; color: var(--c-gold); opacity: .25; }

    /* Carousel */
    .proj-carousel { position: relative; aspect-ratio: 16/9; overflow: hidden; background: var(--c-surface-2); }
    .proj-carousel-slides { display: flex; height: 100%; transition: transform .5s var(--ease-out); }
    .proj-carousel-slide { min-width: 100%; height: 100%; flex-shrink: 0; }
    .proj-carousel-slide img { width: 100%; height: 100%; object-fit: cover; }
    .proj-carousel-btn {
      position: absolute; top: 50%; transform: translateY(-50%);
      width: 34px; height: 34px; border-radius: 50%;
      background: rgba(10,9,8,.7); border: 1px solid rgba(255,255,255,.15);
      color: #fff; display: flex; align-items: center; justify-content: center;
      cursor: pointer; transition: background .2s; z-index: 5;
    }
    .proj-carousel-btn:hover { background: rgba(201,168,76,.8); }
    .proj-carousel-btn.prev { left: 10px; }
    .proj-carousel-btn.next { right: 10px; }
    .proj-carousel-dots { position: absolute; bottom: 8px; left: 50%; transform: translateX(-50%); display: flex; gap: 5px; }
    .proj-dot {
      width: 5px; height: 5px; border-radius: 50%;
      background: rgba(255,255,255,.35); cursor: pointer;
      transition: background .2s, transform .2s;
    }
    .proj-dot.active { background: var(--c-gold); transform: scale(1.3); }
    .proj-gallery-overlay { position: absolute; inset: 0; background: linear-gradient(to top, rgba(10,9,8,.7) 0%, transparent 60%); }

    .project-body { padding: 24px 24px 20px; }
    .project-number { font-family: var(--font-mono); font-size: .65rem; color: var(--c-text-3); letter-spacing: .1em; margin-bottom: 10px; }
    .project-title { font-family: var(--font-display); font-size: 1.35rem; font-weight: 600; margin-bottom: 10px; line-height: 1.3; }
    .project-desc { font-size: .85rem; color: var(--c-text-2); line-height: 1.7; margin-bottom: 18px; }
    .project-links {
      display: flex; gap: 10px; flex-wrap: nowrap;
      overflow-x: auto; overflow-y: hidden; -webkit-overflow-scrolling: touch;
      scrollbar-width: none; padding-bottom: 2px;
    }
    .project-links::-webkit-scrollbar { display: none; }
    .proj-link {
      display: inline-flex; align-items: center; gap: 6px; flex: 0 0 auto; white-space: nowrap;
      padding: 7px 16px; border-radius: 50px;
      font-size: .75rem; font-weight: 600; letter-spacing: .06em;
      text-transform: uppercase; transition: .25s; cursor: pointer; border: none;
    }
    .proj-link-primary { background: var(--c-gold); color: var(--c-bg); }
    .proj-link-primary:hover { box-shadow: 0 8px 24px rgba(201,168,76,.35); transform: translateY(-1px); }
    .proj-link-secondary { border: 1px solid var(--c-border-2); color: var(--c-text-2); background: transparent; }
    .proj-link-secondary:hover { border-color: var(--c-gold); color: var(--c-gold); }
    .proj-link-video {
      border: 1px solid rgba(255,90,50,.45);
      color: rgba(255,140,100,.95);
      background: rgba(255,90,50,.07);
      animation: videoPulse 2.5s ease-in-out infinite;
    }
    @keyframes videoPulse {
      0%, 100% { box-shadow: 0 0 0 0 rgba(255,90,50,.3); }
      50% { box-shadow: 0 0 0 6px rgba(255,90,50,.0); }
    }
    .proj-link-video:hover {
      border-color: rgba(255,90,50,.8); color: #ff7a50;
      background: rgba(255,90,50,.14); box-shadow: 0 0 14px rgba(255,90,50,.25);
      animation: none;
    }

    /* ─── VIDEO MODAL ─── */
    .video-modal {
      display: none; position: fixed; inset: 0;
      background: rgba(4,3,2,.97);
      z-index: 9200;
      align-items: center; justify-content: center;
      padding: 16px;
      backdrop-filter: blur(28px); -webkit-backdrop-filter: blur(28px);
    }
    .video-modal.open { display: flex; animation: fadeIn .25s ease; }
    .video-modal-inner { position: relative; width: 100%; max-width: 960px; }
    .video-modal-head {
      display: flex; align-items: center; justify-content: space-between;
      margin-bottom: 12px; gap: 12px;
    }
    .video-modal-head-title {
      font-family: var(--font-display); font-size: 1.15rem; font-weight:500;
      color: var(--c-text-2); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; flex: 1;
    }
    .video-modal-close {
      width: 38px; height: 38px; border-radius: 50%;
      background: var(--c-surface-2); border: 1px solid var(--c-border-2);
      color: var(--c-text); display: flex; align-items: center; justify-content: center;
      cursor: pointer; font-size: 1.1rem; transition: background .2s, color .2s; flex-shrink: 0;
    }
    .video-modal-close:hover { background: var(--c-gold-dim); color: var(--c-gold); }

    /* Player wrapper */
    .video-player-wrap {
      position: relative; aspect-ratio: 16/9;
      border-radius: var(--r); overflow: hidden; background: #000;
      border: 1px solid rgba(201,168,76,.2);
      box-shadow: 0 0 60px rgba(201,168,76,.12), 0 30px 80px rgba(0,0,0,.7);
    }
    .video-player-wrap iframe,
    .video-player-wrap video {
      position: absolute; inset: 0; width: 100%; height: 100%; border: none;
    }
    .video-player-wrap video { object-fit: contain; background: #000; }

    /* Boutons de navigation vidéo (prev/next projet) */
    .vm-nav-btn {
      position: absolute; top: 50%; transform: translateY(-50%);
      width: 42px; height: 42px; border-radius: 50%;
      background: rgba(10,9,8,.8); border: 1px solid rgba(255,255,255,.15);
      color: #fff; display: flex; align-items: center; justify-content: center;
      cursor: pointer; transition: background .2s, border-color .2s; z-index: 10;
    }
    .vm-nav-btn:hover { background: rgba(201,168,76,.8); border-color: var(--c-gold); }
    .vm-nav-btn.vm-prev { left: -58px; }
    .vm-nav-btn.vm-next { right: -58px; }
    .vm-nav-btn svg { width: 18px; height: 18px; stroke: currentColor; fill: none; stroke-width: 2; }
    .vm-nav-btn:disabled { opacity: .3; pointer-events: none; }

    /* Contrôles vidéo directe */
    .video-controls {
      display: flex; align-items: center; gap: 10px;
      margin-top: 12px; padding: 11px 16px;
      background: var(--c-surface); border: 1px solid var(--c-border);
      border-radius: var(--r-sm);
    }
    .video-controls.hidden { display: none; }
    .vc-btn {
      width: 34px; height: 34px; border-radius: 50%;
      background: var(--c-surface-2); border: 1px solid var(--c-border-2);
      color: var(--c-text-2); display: flex; align-items: center; justify-content: center;
      cursor: pointer; flex-shrink: 0; transition: background .2s, color .2s, border-color .2s;
    }
    .vc-btn:hover { background: var(--c-gold-dim); color: var(--c-gold); border-color: rgba(201,168,76,.35); }
    .vc-btn svg { width: 15px; height: 15px; stroke: currentColor; fill: none; stroke-width: 2; pointer-events: none; }
    .vc-progress {
      flex: 1; height: 4px; background: var(--c-border-2);
      border-radius: 4px; cursor: pointer; position: relative; min-width: 40px;
    }
    .vc-progress-fill { height: 100%; background: var(--grad-gold); border-radius: 4px; width: 0%; pointer-events: none; transition: width .1s linear; }
    .vc-time { font-family: var(--font-mono); font-size: .68rem; color: var(--c-text-3); white-space: nowrap; flex-shrink: 0; }
    .vc-vol { display: flex; align-items: center; gap: 6px; flex-shrink: 0; }
    .vc-vol-slider {
      width: 68px; height: 3px; -webkit-appearance: none; appearance: none;
      background: var(--c-border-2); border-radius: 3px; cursor: pointer; outline: none;
    }
    .vc-vol-slider::-webkit-slider-thumb {
      -webkit-appearance: none; width: 12px; height: 12px;
      border-radius: 50%; background: var(--c-gold); cursor: pointer;
    }
    .vc-fullscreen { margin-left: auto; }

    /* ─── SERVICES ─── */
    .services-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 20px; }
    .service-card {
      padding: 36px 28px; border: 2px solid var(--c-border); border-radius: var(--r);
      background: var(--c-surface-2);
      transition: transform .35s var(--ease-out), border-color .35s, box-shadow .35s;
      position: relative; overflow: hidden;
    }
    .service-card::after {
      content: ''; position: absolute; bottom: 0; left: 0; right: 0;
      height: 3px; background: var(--grad-gold); transform: scaleX(0);
      transition: transform .4s var(--ease-out); transform-origin: left;
    }
    .service-card:hover { transform: translateY(-6px) scale(1.02); border-color: rgba(201,168,76,.4); box-shadow: 0 24px 60px rgba(0,0,0,.5); }
    .service-card:hover::after { transform: scaleX(1); }
    @keyframes svcIn { from{opacity:0;transform:translateY(30px) scale(.97)} to{opacity:1;transform:translateY(0) scale(1)} }
    .service-card.reveal.visible { animation: svcIn .6s var(--ease-out) both; }
    .service-icon {
      width: 52px; height: 52px; border-radius: var(--r-sm);
      background: var(--c-gold-dim); display: flex; align-items: center;
      justify-content: center; margin-bottom: 22px; font-size: 1.55rem;
      transition: transform .35s var(--ease-out);
    }
    .service-card:hover .service-icon { transform: scale(1.1) rotate(-5deg); }
    .service-title { font-family: var(--font-display); font-size: 1.35rem; font-weight: 600; margin-bottom: 12px; }
    .service-desc { font-size: .98rem; color: var(--c-text-2); line-height: 1.8; }

    /* ─── FORMATIONS PROPOSÉES ─── */
    .courses-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 24px; }
    .course-card {
      border: 1px solid var(--c-border); border-radius: var(--r);
      overflow: hidden; background: var(--c-surface);
      transition: transform .35s var(--ease-out), border-color .35s, box-shadow .35s;
    }
    .course-card:hover { transform: translateY(-6px) scale(1.02); border-color: rgba(201,168,76,.5); box-shadow: 0 24px 60px rgba(0,0,0,.5); }
    .course-img { width:100%; aspect-ratio:16/9; object-fit:cover; display:block; }
    .course-img-ph { width:100%; aspect-ratio:16/9; background:linear-gradient(135deg,rgba(201,168,76,.08),var(--c-surface)); display:flex; align-items:center; justify-content:center; }
    .course-img-ph svg { width:36px; height:36px; opacity:.2; }
    .course-header {
      padding: 28px 24px 20px;
      background: linear-gradient(135deg, var(--c-surface-2), var(--c-surface));
      border-bottom: 1px solid var(--c-border);
    }
    .course-title { font-family: var(--font-display); font-size: 1.3rem; font-weight: 600; margin-bottom: 8px; }
    .course-desc { font-size: .82rem; color: var(--c-text-2); line-height: 1.6; }
    .course-footer { padding: 20px 24px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .course-price { font-family: var(--font-display); font-size: 1.3rem; font-weight: 600; color: var(--c-gold); line-height: 1.25; flex: 1 1 auto; min-width: 0; word-break: break-word; }
    .course-btn {
      padding: 10px 22px; background: var(--c-gold); color: var(--c-bg);
      border-radius: 50px; font-size: .75rem; font-weight: 700;
      letter-spacing: .08em; text-transform: uppercase; transition: .25s; border: none; cursor: pointer;
    }
    .course-btn:hover { box-shadow: 0 8px 24px rgba(201,168,76,.35); transform: translateY(-1px); }

    /* ─── TÉMOIGNAGES ─── */
    .testi-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
    .testi-card {
      background: var(--c-surface); border: 1px solid var(--c-border); border-radius: var(--r);
      padding: 28px 26px; display: flex; flex-direction: column;
      transition: transform .3s var(--ease-out), border-color .3s;
    }
    .testi-card:hover { transform: translateY(-4px); border-color: var(--c-border-2); }
    .testi-stars { display: flex; gap: 3px; margin-bottom: 14px; }
    .testi-star { width: 13px; height: 13px; fill: var(--c-gold); }
    .testi-quote-mark { font-family: var(--font-display); font-size: 2.4rem; line-height: .7; color: var(--c-gold-dim); margin-bottom: 6px; }
    .testi-text { font-size: .9rem; color: var(--c-text-2); line-height: 1.75; font-style: italic; flex: 1; margin-bottom: 20px; }
    .testi-media { position: relative; width: 100%; aspect-ratio: 16/10; border-radius: var(--r-sm); overflow: hidden; cursor: pointer; margin-bottom: 18px; background: var(--c-surface-2); }
    .testi-media img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .testi-media-ph { width: 100%; height: 100%; background: linear-gradient(135deg, var(--c-gold-dim), var(--c-surface-2)); }
    .testi-play { position: absolute; inset: 0; margin: auto; width: 44px; height: 44px; border-radius: 50%; background: rgba(0,0,0,.5); display: flex; align-items: center; justify-content: center; color: #fff; transition: .2s; }
    .testi-media:hover .testi-play { background: var(--c-gold); color: var(--c-surface); }
    .testi-author { display: flex; align-items: center; gap: 12px; padding-top: 16px; border-top: 1px solid var(--c-border); }
    .testi-avatar {
      width: 42px; height: 42px; border-radius: 50%; overflow: hidden; flex-shrink: 0;
      background: var(--grad-gold); display: flex; align-items: center; justify-content: center;
      font-family: var(--font-display); font-size: .9rem; color: var(--c-bg);
    }
    .testi-avatar img { width: 100%; height: 100%; object-fit: cover; }
    .testi-name { font-size: .82rem; font-weight: 700; color: var(--c-text); }
    .testi-role { font-size: .68rem; color: var(--c-text-3); margin-top: 2px; }
    @media (max-width: 900px) { .testi-grid { grid-template-columns: 1fr 1fr; } }
    @media (max-width: 640px) { .testi-grid { grid-template-columns: 1fr; } }

    /* ─── CONTACT ─── */
    .contact-grid { display: grid; grid-template-columns: 1fr 1.4fr; gap: 60px; align-items: start; }
    .contact-info-title {
      font-family: var(--font-display); font-size: 2.2rem; font-weight:500;
      line-height: 1.2; margin-bottom: 30px;
    }
    .contact-info-title em { color: var(--c-gold); }
    .contact-items { display: flex; flex-direction: column; gap: 14px; }
    .contact-box-col { margin-top: 68px; }

    /* Contact items — animation et indicateur cliquable */
    .contact-item {
      display: flex; align-items: center; gap: 14px;
      padding: 14px 18px; border: 1px solid var(--c-border);
      border-radius: var(--r-sm);
      transition: border-color .3s, background .3s, transform .3s var(--ease-out), box-shadow .3s;
      position: relative; overflow: hidden; cursor: pointer;
    }
    .contact-item.is-link { cursor: pointer; }
    /* Indicator arrow for clickable items */
    .contact-item.is-link::after {
      content: '→';
      position: absolute; right: 16px; top: 50%; transform: translateY(-50%) translateX(8px);
      font-size: .8rem; color: var(--c-gold); opacity: 0;
      transition: opacity .3s, transform .3s var(--ease-out);
    }
    .contact-item.is-link:hover::after { opacity: 1; transform: translateY(-50%) translateX(0); }
    /* Shimmer */
    .contact-item::before {
      content: '';
      position: absolute; top: 0; left: -100%; width: 60%; height: 100%;
      background: linear-gradient(90deg, transparent, rgba(201,168,76,.06), transparent);
      transition: left .5s ease;
    }
    .contact-item.is-link:hover::before { left: 150%; }
    .contact-item.is-link:hover {
      border-color: rgba(201,168,76,.4);
      background: rgba(201,168,76,.05);
      transform: translateX(4px);
      box-shadow: 0 8px 24px rgba(0,0,0,.2);
    }
    .contact-icon {
      width: 36px; height: 36px; border-radius: var(--r-sm);
      background: var(--c-gold-dim); display: flex; align-items: center;
      justify-content: center; flex-shrink: 0;
      transition: background .3s, transform .3s;
    }
    .contact-item.is-link:hover .contact-icon { background: rgba(201,168,76,.25); transform: scale(1.1); }
    .contact-icon svg { width: 16px; height: 16px; stroke: var(--c-gold); fill: none; }
    .contact-label { font-size: .68rem; color: var(--c-text-3); letter-spacing: .1em; text-transform: uppercase; margin-bottom: 2px; }
    .contact-value { font-size: .9rem; font-weight: 500; }

    /* Badge "Cliquez" pour email/whatsapp/tel */
    .contact-click-hint {
      position: absolute; right: 16px; top: 50%; transform: translateY(-50%);
      display: flex; align-items: center; gap: 4px;
      font-size: .62rem; color: var(--c-gold); opacity: .45;
      letter-spacing: .08em; text-transform: uppercase; font-weight: 600;
      transition: opacity .3s;
    }
    .contact-item.is-link:hover .contact-click-hint { opacity: 0; }
    .contact-click-hint svg { width: 10px; height: 10px; stroke: currentColor; fill: none; }

    .contact-social { display: flex; gap: 10px; margin-top: 28px; flex-wrap: wrap; }
    .social-btn {
      width: 44px; height: 44px; border-radius: 50%;
      border: 1px solid var(--c-border-2); display: flex; align-items: center;
      justify-content: center;
      transition: border-color .3s, background .3s, transform .3s var(--ease-out), box-shadow .3s;
      color: var(--c-text-2); position: relative; overflow: hidden;
    }
    .social-btn::before {
      content: '';
      position: absolute; inset: 0; border-radius: 50%;
      background: var(--grad-gold); opacity: 0;
      transition: opacity .3s;
    }
    .social-btn:hover {
      border-color: var(--c-gold);
      color: var(--c-bg);
      transform: translateY(-4px) scale(1.1);
      box-shadow: 0 12px 28px rgba(201,168,76,.3);
    }
    .social-btn:hover::before { opacity: 1; }
    .social-btn svg { width: 16px; height: 16px; stroke: currentColor; fill: none; position: relative; z-index: 1; }

    /* ─── FAQ ─── */
    .faq-list { display: flex; flex-direction: column; gap: 12px; max-width: 820px; }
    .faq-item {
      border: 1px solid var(--c-border); border-radius: var(--r-sm);
      background: var(--c-surface); overflow: hidden; cursor: pointer;
      transition: border-color .25s, background .25s;
    }
    .faq-item.open, .faq-item:hover { border-color: var(--c-gold); }
    .faq-q {
      display: flex; align-items: center; justify-content: space-between; gap: 16px;
      padding: 20px 24px; font-family: var(--font-display); font-size: 1.15rem;
      color: var(--c-text);
    }
    .faq-icon {
      width: 26px; height: 26px; border-radius: 50%; flex-shrink: 0;
      border: 1px solid var(--c-border-2); display: flex; align-items: center; justify-content: center;
      color: var(--c-text-2); transition: transform .3s, border-color .3s, color .3s, background .3s;
    }
    .faq-icon svg { width: 12px; height: 12px; stroke: currentColor; fill: none; }
    .faq-item.open .faq-icon { transform: rotate(45deg); background: var(--c-gold); border-color: var(--c-gold); color: var(--c-bg); }
    .faq-a {
      display: none; padding: 0 24px 22px; font-size: .92rem; line-height: 1.8; color: var(--c-text-2);
    }
    .faq-item.open .faq-a { display: block; }

    /* ─── FOOTER ─── */
    .footer {
      padding: 72px 5% 0; border-top: 1px solid var(--c-border);
      background: var(--c-surface);
    }
    .footer-inner { max-width: 1200px; margin: 0 auto; width: 100%; }
    .footer-grid {
      display: grid; grid-template-columns: 1.5fr 1fr 1fr; gap: 48px;
      padding-bottom: 48px;
    }
    .footer-brand { font-family: var(--font-display); font-size: 1.5rem; font-weight: 600; color: var(--c-gold); margin-bottom: 16px; }
    .footer-about { font-size: .88rem; line-height: 1.8; color: var(--c-text-2); margin-bottom: 22px; max-width: 380px; }
    .footer-socials { display: flex; gap: 10px; }
    .footer-social {
      width: 38px; height: 38px; border-radius: 50%;
      border: 1px solid var(--c-border-2); display: flex; align-items: center; justify-content: center;
      color: var(--c-text-2); transition: .25s;
    }
    .footer-social:hover { border-color: var(--c-gold); color: var(--c-gold); transform: translateY(-3px); }
    .footer-social svg { width: 15px; height: 15px; stroke: currentColor; fill: none; }
    .footer-col-title {
      font-family: var(--font-display); font-size: 1.05rem; color: var(--c-text);
      margin-bottom: 20px; font-weight: 600;
    }
    .footer-links { display: flex; flex-direction: column; gap: 12px; }
    .footer-links a { font-size: .85rem; color: var(--c-text-2); transition: color .2s; width: fit-content; }
    .footer-links a:hover { color: var(--c-gold); }
    .footer-contact-item {
      display: flex; align-items: center; gap: 10px;
      font-size: .85rem; color: var(--c-text-2); margin-bottom: 14px; line-height: 1.5;
    }
    .footer-contact-item svg { width: 15px; height: 15px; stroke: var(--c-gold); fill: none; flex-shrink: 0; }
    .footer-contact-item a { color: inherit; transition: color .2s; }
    .footer-contact-item a:hover { color: var(--c-gold); }
    .footer-bottom {
      border-top: 1px solid var(--c-border);
      padding: 22px 0; display: flex; align-items: center; justify-content: space-between;
      flex-wrap: wrap; gap: 12px;
    }
    .footer-copy { font-size: .75rem; color: var(--c-text-3); }
    .footer-powered { font-size: .72rem; color: var(--c-text-3); }
    .footer-powered a { font-family: var(--font-display); font-style: italic; font-weight: 700; font-size: .9rem; color: var(--c-gold-2); letter-spacing: .02em; text-decoration: none; transition: .2s; }
    .footer-powered a:hover { color: var(--c-gold); text-decoration: underline; text-underline-offset: 3px; }
    @media (max-width: 900px) {
      .footer-grid { grid-template-columns: 1fr 1fr 1fr; gap: 28px 20px; }
    }
    @media (max-width: 600px) {
      .footer { padding: 56px 6% 0; }
      .footer-grid { grid-template-columns: 1fr 1fr 1fr; gap: 24px 14px; }
      .footer-about { max-width: none; }
      .footer-brand, .footer-col-title { font-size: .92rem; }
    }

    /* ─── LIGHTBOX ─── */
    .lightbox {
      display: none; position: fixed; inset: 0;
      background: rgba(5,4,3,.96); z-index: 9000;
      align-items: center; justify-content: center;
      padding: 20px; backdrop-filter: blur(20px);
    }
    .lightbox.open { display: flex; animation: fadeIn .25s ease; }
    .lightbox-content { position: relative; max-width: 1000px; width: 100%; }
    .lightbox-img-wrap {
      border-radius: var(--r); overflow: hidden; background: var(--c-surface-2);
      max-height: 80vh; display: flex; align-items: center; justify-content: center;
    }
    .lightbox-img-wrap img { max-height: 80vh; object-fit: contain; width: 100%; }
    .lightbox-close {
      position: absolute; top: -44px; right: 0;
      width: 36px; height: 36px; border-radius: 50%;
      background: var(--c-surface-2); border: 1px solid var(--c-border-2);
      color: var(--c-text); display: flex; align-items: center; justify-content: center;
      cursor: pointer; font-size: 1.2rem; transition: background .2s;
    }
    .lightbox-close:hover { background: var(--c-gold-dim); color: var(--c-gold); }
    .lightbox-nav {
      position: absolute; top: 50%; transform: translateY(-50%);
      width: 44px; height: 44px; border-radius: 50%;
      background: rgba(10,9,8,.8); border: 1px solid var(--c-border-2);
      color: var(--c-text); display: flex; align-items: center; justify-content: center;
      cursor: pointer; transition: background .2s, border-color .2s;
    }
    .lightbox-nav:hover { background: var(--c-gold-dim); border-color: var(--c-gold); color: var(--c-gold); }
    .lightbox-nav.prev { left: -56px; }
    .lightbox-nav.next { right: -56px; }
    .lightbox-counter { text-align: center; margin-top: 14px; font-size: .75rem; color: var(--c-text-3); }

    /* ─── SITE POPUP (aperçu projet en iframe) ─── */
    .site-popup {
      display: none; position: fixed; inset: 0; z-index: 9500;
      background: rgba(5,4,3,.92); backdrop-filter: blur(10px);
      align-items: center; justify-content: center; padding: 16px;
    }
    .site-popup.open { display: flex; animation: fadeIn .25s ease; }
    .site-popup-inner {
      background: var(--c-surface); border: 1px solid var(--c-border-2);
      border-radius: var(--r); display: flex; flex-direction: column;
      overflow: hidden; box-shadow: 0 32px 80px rgba(0,0,0,.6);
      width: 100%; max-width: 1080px; height: calc(100svh - 64px);
    }
    .site-popup-topbar {
      display: flex; align-items: center; justify-content: space-between;
      padding: 14px 18px; border-bottom: 1px solid var(--c-border-2); flex-shrink: 0; gap: 10px;
    }
    .site-popup-title {
      font-family: var(--font-display); font-size: .95rem; font-weight: 700;
      color: var(--c-text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .site-popup-actions { display: flex; gap: 8px; align-items: center; flex-shrink: 0; }
    .site-popup-newtab, .site-popup-close {
      width: 34px; height: 34px; border-radius: 50%; cursor: pointer;
      display: flex; align-items: center; justify-content: center; transition: .2s; flex-shrink: 0;
    }
    .site-popup-newtab { background: var(--c-surface-2); border: 1px solid var(--c-border-2); color: var(--c-text-2); }
    .site-popup-newtab:hover { background: var(--c-gold-dim); border-color: var(--c-gold); color: var(--c-gold); }
    .site-popup-newtab svg { width: 14px; height: 14px; }
    .site-popup-close { background: var(--c-surface-2); border: 1px solid var(--c-border-2); color: var(--c-text); font-size: .9rem; }
    .site-popup-close:hover { background: rgba(220,38,38,.6); border-color: rgba(220,38,38,.6); color: #fff; }
    .site-popup-iframe { width: 100%; flex: 1; border: none; background: #fff; min-height: 0; }
    @media (max-width: 768px) {
      .site-popup-inner { height: calc(100svh - 32px); border-radius: var(--r-sm); }
    }

    /* ─── PROGRESS BAR ─── */
    #progress-bar {
      position: fixed; top: 0; left: 0; height: 2px;
      background: var(--grad-gold); z-index: 9999; transition: width .1s linear;
    }

    /* ─── MOBILE MENU ─── */
    .mobile-nav {
      display: none; position: fixed; inset: 0; background: var(--c-bg);
      z-index: 490; flex-direction: column; align-items: center;
      justify-content: center; gap: 28px;
      overflow-y: auto; padding: 80px 5% 40px;
    }
    .mobile-nav.open { display: flex; animation: fadeIn .3s ease; }
    .mobile-nav a {
      font-family: var(--font-display);
      font-size: clamp(1.8rem, 7vw, 2.5rem);
      font-weight:500; letter-spacing: .04em;
      color: var(--c-text-2); transition: color .25s;
    }
    .mobile-nav a:hover { color: var(--c-gold); }

    /* ─── RESPONSIVE ─── */
    @media (max-width: 1100px) {
      .projects-grid { grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); }
      .vm-nav-btn.vm-prev { left: -14px; top: auto; bottom: -54px; transform: none; }
      .vm-nav-btn.vm-next { right: -14px; top: auto; bottom: -54px; transform: none; }
    }
    @media (max-width: 1024px) {
      .hero { grid-template-columns: 1fr; min-height: auto; }
      .hero-right { height: 380px; order: -1; }
      .hero-left { padding: 80px 5% 60px; }
      .hero-photo-overlay { background: linear-gradient(to top, var(--c-bg) 0%, transparent 40%); }
      .about-grid { grid-template-columns: 1fr; gap: 40px; }
      .about-photo-wrap { max-width: 340px; margin: 0 auto; }
      .timeline-grid { grid-template-columns: 1fr; gap: 40px; }
      .contact-grid { grid-template-columns: 1fr; gap: 40px; }
      .contact-box-col { margin-top: 0; }
    }
    @media (max-width: 768px) {
      body { cursor: auto; }
      #cursor, #cursor-ring { display: none; }
      .nav-links-wrap { display: none; }
      .nav-mobile-btn { display: flex; }
      .nav-logo { max-width: calc(100% - 58px); font-size: 1.2rem; }
      .hero-right { height: 300px; }
      .hero-left { padding: 76px 5% 48px; }
      .hero-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; row-gap: 24px; }
      .hero-stats > div:last-child:nth-child(4) { grid-column: 1 / -1; }
      .hero-deco { display: none; }
      .section { padding: 60px 5%; }
      .section-title { margin-bottom: 36px; }
      .projects-grid { grid-template-columns: 1fr; gap: 20px; }
      .why-grid { grid-template-columns: 1fr; }
      .services-grid { grid-template-columns: 1fr; }
      .courses-grid { grid-template-columns: 1fr; }
      .lightbox-nav.prev { left: -6px; }
      .lightbox-nav.next { right: -6px; }
      .vc-vol { display: none; }
      .vm-nav-btn { display: none; }
    }
    @media (max-width: 480px) {
      .nav-logo { font-size: 1.05rem; }
      .hero-name { font-size: 2.2rem; }
      .btn-primary, .btn-outline { padding: 11px 18px; font-size: .78rem; }
      .hero-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; row-gap: 22px; }
      .hero-stats > div:last-child:nth-child(4) { grid-column: 1 / -1; }
      .hero-stat-val-sm { font-size: 1.05rem; white-space: normal; line-height: 1.3; }
      .section-title { font-size: 1.9rem; }
      .about-photo-wrap { max-width: 240px; }
      .video-controls { padding: 8px 10px; gap: 6px; }
      .skill-pill { padding: 6px 10px; font-size: .74rem; }
      .project-links { gap: 8px; }
      .proj-link { padding: 6px 12px; font-size: .68rem; gap: 5px; }
      .skills-wrap { gap: 6px; }
    }
  </style>
</head>
<body><script>document.body.classList.add('js-on');</script>

<div id="cursor"></div>
<div id="cursor-ring"></div>
<div id="progress-bar" style="width:0"></div>

<!-- Mobile nav -->
<div class="mobile-nav" id="mobileNav">
  <a href="#hero" onclick="closeMobileNav()">Accueil</a>
  <?php if ($bio): ?>
  <a href="#about" onclick="closeMobileNav()">À propos</a>
  <?php endif; ?>
  <?php if (!empty($portfolio['competences'])): ?>
  <a href="#competences" onclick="closeMobileNav()">Compétences</a>
  <?php endif; ?>
  <?php if (!empty($portfolio['langues'])): ?>
  <a href="#langues" onclick="closeMobileNav()">Langues</a>
  <?php endif; ?>
  <?php if (!empty($portfolio['pourquoi_moi'])): ?>
  <a href="#why" onclick="closeMobileNav()">Atouts</a>
  <?php endif; ?>
  <?php if (!empty($portfolio['formations']) || !empty($portfolio['experiences'])): ?>
  <a href="#parcours" onclick="closeMobileNav()">Parcours</a>
  <?php endif; ?>
  <?php if (!empty($portfolio['projets'])): ?>
  <a href="#projects" onclick="closeMobileNav()">Projets</a>
  <?php endif; ?>
  <?php if (!empty($portfolio['services'])): ?>
  <a href="#services" onclick="closeMobileNav()">Services</a>
  <?php endif; ?>
  <?php if (!empty($portfolio['formations_proposees'])): ?>
  <a href="#courses" onclick="closeMobileNav()">Formations</a>
  <?php endif; ?>
  <?php if (!empty($portfolio['temoignages'])): ?>
  <a href="#temoignages" onclick="closeMobileNav()">Avis</a>
  <?php endif; ?>
  <?php if (!empty($faqItems)): ?>
  <a href="#faq" onclick="closeMobileNav()">FAQ</a>
  <?php endif; ?>
  <a href="#contact" onclick="closeMobileNav()">Contact</a>
</div>

<!-- NAV -->
<nav class="nav" id="mainNav">
  <div class="nav-logo"><?= $fullName ?: 'Portfolio' ?></div>
  <div class="nav-links-wrap">
    <div class="nav-links">
      <?php if ($bio): ?><a href="#about" data-section="about">À propos</a><?php endif; ?>
      <?php if (!empty($portfolio['competences'])): ?><a href="#competences" data-section="competences">Compétences</a><?php endif; ?>
      <?php if (!empty($portfolio['langues'])): ?><a href="#langues" data-section="langues">Langues</a><?php endif; ?>
      <?php if (!empty($portfolio['pourquoi_moi'])): ?><a href="#why" data-section="why">Atouts</a><?php endif; ?>
      <?php if (!empty($portfolio['formations']) || !empty($portfolio['experiences'])): ?><a href="#parcours" data-section="parcours">Parcours</a><?php endif; ?>
      <?php if (!empty($portfolio['projets'])): ?><a href="#projects" data-section="projects">Projets</a><?php endif; ?>
      <?php if (!empty($portfolio['services'])): ?><a href="#services" data-section="services">Services</a><?php endif; ?>
      <?php if (!empty($portfolio['formations_proposees'])): ?><a href="#courses" data-section="courses">Formations</a><?php endif; ?>
      <?php if (!empty($portfolio['temoignages'])): ?><a href="#temoignages" data-section="temoignages">Avis</a><?php endif; ?>
      <?php if (!empty($faqItems)): ?><a href="#faq" data-section="faq">FAQ</a><?php endif; ?>
    </div>
    <a href="#contact" class="nav-cta" data-section="contact">Contact</a>
  </div>
  <div class="nav-mobile-btn" id="mobileBtn" onclick="toggleMobileNav()">
    <span></span><span></span><span></span>
  </div>
</nav>

<!-- ═══════════ HERO ═══════════ -->
<section class="hero" id="hero">
  <div class="hero-left">
    <div class="hero-eyebrow">
      <div class="hero-line"></div>
      <div class="hero-eyebrow-text">Portfolio &middot; <?= $loc ?: 'Professionnel' ?></div>
    </div>
    <h1 class="hero-name">
      <?php
        $parts = explode(' ', trim($fullName), 2);
        echo htmlspecialchars($parts[0] ?? '');
        if (!empty($parts[1])) echo ' <em>' . htmlspecialchars($parts[1]) . '</em>';
      ?>
    </h1>
    <p class="hero-title"><?= $titre ?: 'Professionnel passionné' ?></p>
    <div class="hero-actions">
      <a href="#contact" class="btn-primary">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
        Me contacter
      </a>
      <?php if (!empty($portfolio['projets'])): ?>
      <a href="#projects" class="btn-outline">
        Voir mes projets
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
      </a>
      <?php endif; ?>
    </div>
    <?php $hasStats = !empty($portfolio['nb_projets']) || !empty($portfolio['nb_clients']) || !empty($portfolio['nb_annees']) || !empty($portfolio['stat_custom']); ?>
    <?php if ($hasStats): ?>
    <div class="hero-stats">
      <?php if (!empty($portfolio['nb_projets'])): ?>
      <div><span class="hero-stat-val"><?= (int)$portfolio['nb_projets'] ?>+</span><div class="hero-stat-lbl">Projets</div></div>
      <?php endif; ?>
      <?php if (!empty($portfolio['nb_clients'])): ?>
      <div><span class="hero-stat-val"><?= (int)$portfolio['nb_clients'] ?>+</span><div class="hero-stat-lbl">Clients</div></div>
      <?php endif; ?>
      <?php if (!empty($portfolio['nb_annees'])): ?>
      <div><span class="hero-stat-val"><?= (int)$portfolio['nb_annees'] ?>+</span><div class="hero-stat-lbl">Années exp.</div></div>
      <?php endif; ?>
      <?php if (!empty($portfolio['stat_custom'])): ?>
      <div class="hero-stat-custom"><span class="hero-stat-val hero-stat-val-sm"><?= htmlspecialchars($portfolio['stat_custom']) ?></span><div class="hero-stat-lbl">Bonus</div></div>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
  <div class="hero-right">
    <div class="hero-photo-wrap">
      <?php if (!empty($portfolio['photo_path'])): ?>
        <img src="/<?= htmlspecialchars($portfolio['photo_path']) ?>" alt="<?= $fullName ?>">
      <?php else: ?>
        <div class="hero-photo-placeholder"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>
      <?php endif; ?>
      <div class="hero-photo-overlay"></div>
    </div>
    <div class="hero-deco"></div>
  </div>
  <div class="hero-scroll-hint">
    <div class="scroll-line"></div>
    <span>Défiler</span>
  </div>
</section>

<!-- ═══════════ À PROPOS ═══════════ -->
<?php if ($bio): ?>
<section class="section" id="about">
  <div class="section-inner">
    <div class="about-grid">
      <div class="reveal-left">
        <div class="about-photo-wrap">
          <div class="about-photo">
            <?php if (!empty($portfolio['photo_path'])): ?>
              <img src="/<?= htmlspecialchars($portfolio['photo_path']) ?>" alt="<?= $fullName ?>">
            <?php else: ?>
              <div class="about-photo-initials"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>
            <?php endif; ?>
          </div>
          <?php if (!empty($portfolio['nb_annees'])): ?>
          <div class="about-photo-badge">
            <strong><?= (int)$portfolio['nb_annees'] ?></strong>
            <span>ans d'exp.</span>
          </div>
          <?php endif; ?>
        </div>
      </div>
      <div class="reveal-right">
        <div class="section-tag"><div class="section-tag-dot"></div><div class="section-tag-text">À propos de moi</div></div>
        <h2 class="section-title" style="font-size:clamp(2rem,4vw,3.2rem);margin-bottom:28px">Qui <em>suis-je</em>&nbsp;?</h2>
        <?php if ($bio): ?><p class="about-bio"><?= nl2br($bio) ?></p><?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════════ COMPÉTENCES + LANGUES (section indépendante : suit l'ordre choisi) ═══════════ -->
<?php if (!empty($portfolio['competences']) || !empty($portfolio['langues'])): ?>
<section class="section section-alt" id="competences">
  <div class="section-inner">
    <div class="reveal">
      <div class="section-tag"><div class="section-tag-dot"></div><div class="section-tag-text">Compétences</div></div>
      <h2 class="section-title" style="margin-bottom:28px">Mon <em>expertise</em></h2>
    </div>
    <div>
        <?php if (!empty($portfolio['competences'])): ?>
        <div class="skills-wrap">
          <?php foreach ($portfolio['competences'] as $ci => $c): $cn = is_array($c) ? ($c['nom'] ?? '') : (string)$c; if (!trim($cn)) continue; ?>
          <span class="skill-pill" style="animation-delay:<?= $ci * 0.05 ?>s"><?= htmlspecialchars($cn) ?></span>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php if (!empty($portfolio['langues'])): ?>
        <div class="about-skills-title" id="langues" style="margin-bottom:12px">Langues</div>
        <div class="langs-wrap">
          <?php foreach ($portfolio['langues'] as $li => $l): $ln = is_array($l) ? ($l['nom'] ?? '') : (string)$l; if (!trim($ln)) continue; ?>
          <span class="lang-pill" style="animation-delay:<?= $li * 0.07 ?>s"><?= htmlspecialchars($ln) ?></span>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════════ POURQUOI MOI ═══════════ -->
<?php if (!empty($portfolio['pourquoi_moi'])): ?>
<section class="section section-alt" id="why">
  <div class="section-inner">
    <div class="reveal">
      <div class="section-tag"><div class="section-tag-dot"></div><div class="section-tag-text">Mes atouts</div></div>
      <h2 class="section-title">Pourquoi me <em>choisir</em>&nbsp;?</h2>
    </div>
    <div class="why-grid">
      <?php foreach ($portfolio['pourquoi_moi'] as $i => $item): if (empty($item['titre'])) continue; ?>
      <div class="why-card reveal reveal-delay-<?= min($i+1,5) ?>">
        <div class="why-num"><?= str_pad($i+1, 2, '0', STR_PAD_LEFT) ?></div>
        <div class="why-card-title"><?= htmlspecialchars($item['titre']) ?></div>
        <?php if (!empty($item['description'])): ?>
        <div class="why-card-desc"><?= nl2br(htmlspecialchars($item['description'])) ?></div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════════ PARCOURS ═══════════ -->
<?php if (!empty($portfolio['formations']) || !empty($portfolio['experiences'])): ?>
<section class="section" id="parcours">
  <div class="section-inner">
    <div class="reveal">
      <div class="section-tag"><div class="section-tag-dot"></div><div class="section-tag-text">Parcours</div></div>
      <h2 class="section-title">Mon <em>parcours</em></h2>
    </div>
    <div class="timeline-grid">
      <?php if (!empty($portfolio['formations'])): ?>
      <div class="reveal-left reveal-delay-1">
        <div class="timeline-col-title">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
          Formation
        </div>
        <div class="timeline" id="tl-formation">
          <?php foreach ($portfolio['formations'] as $f): if (empty($f['filiere'])) continue; ?>
          <div class="timeline-item">
            <div class="timeline-period-row"><svg class="timeline-dot" width="12" height="14" viewBox="0 0 12 14"><path d="M0 0L12 7L0 14Z"/></svg><div class="timeline-period"><?= htmlspecialchars($f['annee']) ?></div></div>
            <div class="timeline-title"><?= htmlspecialchars($f['filiere']) ?></div>
            <?php if (!empty($f['ecole'])): ?><div class="timeline-sub"><?= htmlspecialchars($f['ecole']) ?></div><?php endif; ?>
            <?php if (!empty($f['diplome'])): ?><span class="timeline-badge"><?= htmlspecialchars($f['diplome']) ?></span><?php endif; ?>
            <?php if (!empty($f['diplome_image'])): ?>
            <div class="timeline-diplome" onclick="openDocModal('/<?= htmlspecialchars($f['diplome_image']) ?>', <?= htmlspecialchars(json_encode('Diplôme' . (!empty($f['diplome']) ? ' — ' . $f['diplome'] : '')), ENT_QUOTES) ?>)" title="Voir le diplôme"><img src="/<?= htmlspecialchars($f['diplome_image']) ?>" alt="Diplôme" loading="lazy"></div>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
      <?php if (!empty($portfolio['experiences'])): ?>
      <div class="reveal-right reveal-delay-2">
        <div class="timeline-col-title">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/></svg>
          Expérience
        </div>
        <div class="timeline" id="tl-experience">
          <?php foreach ($portfolio['experiences'] as $e): if (empty($e['lieu'])) continue; ?>
          <div class="timeline-item">
            <div class="timeline-period-row"><svg class="timeline-dot" width="12" height="14" viewBox="0 0 12 14"><path d="M0 0L12 7L0 14Z"/></svg><div class="timeline-period"><?= htmlspecialchars($e['duree']) ?></div></div>
            <div class="timeline-title"><?= htmlspecialchars($e['lieu']) ?></div>
            <?php if (!empty($e['date_debut']) || !empty($e['date_fin'])): ?>
            <div class="timeline-sub"><?= htmlspecialchars(trim(($e['date_debut'] ?? '') . ($e['date_fin'] ? ' → ' . $e['date_fin'] : ''))) ?></div>
            <?php endif; ?>
            <?php if (!empty($e['attestation'])): ?><span class="timeline-badge">Attestation : <?= htmlspecialchars($e['attestation']) ?></span><?php endif; ?>
            <?php if (!empty($e['attestation_image'])): ?>
            <div class="timeline-diplome" onclick="openDocModal('/<?= htmlspecialchars($e['attestation_image']) ?>', <?= htmlspecialchars(json_encode('Attestation' . (!empty($e['attestation']) ? ' — ' . $e['attestation'] : '')), ENT_QUOTES) ?>)" title="Voir l'attestation"><img src="/<?= htmlspecialchars($e['attestation_image']) ?>" alt="Attestation" loading="lazy"></div>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════════ PROJETS ═══════════ -->
<?php if (!empty($portfolio['projets'])): ?>
<section class="section section-alt" id="projects">
  <div class="section-inner">
    <div class="reveal">
      <div class="section-tag"><div class="section-tag-dot"></div><div class="section-tag-text">Réalisations</div></div>
      <h2 class="section-title">Mes <em>projets</em></h2>
    </div>
    <!-- Collecte des vidéos pour navigation prev/next dans la modale -->
    <?php
      $projectVideos = [];
      foreach ($portfolio['projets'] as $pi => $pv) {
          $projectVideos[] = [
              'titre'      => $pv['titre']      ?? '',
              'lienVideo'  => $pv['lien_video']  ?? '',
              'videoPath'  => $pv['video_path']  ?? '',
          ];
      }
    ?>
    <div class="projects-grid" id="projectsGrid">
      <?php foreach ($portfolio['projets'] as $i => $p): if (empty($p['titre']) && empty($p['photos']) && empty($p['lien_video']) && empty($p['video_path']) && empty($p['lien_projet'])) continue; ?>
      <?php
        $p['titre'] = $p['titre'] ?? '';
        $photos     = $p['photos']      ?? [];
        $hasPhotos  = count($photos) > 0;
        $lienVideo  = trim($p['lien_video']  ?? '');
        $videoPath  = trim($p['video_path']  ?? '');
        $hasVideo   = $lienVideo !== '' || $videoPath !== '';
        $lienProjet = trim($p['lien_projet'] ?? '');
        $vidSrc     = $lienVideo !== '' ? $lienVideo : ($videoPath !== '' ? '/' . ltrim($videoPath, '/') : '');
        $vInfo      = $vidSrc !== '' ? pf_video_info($vidSrc) : null;
        $carouselId = 'carousel-' . $i;
        $videoModalUrl = $lienVideo !== '' ? $lienVideo : ($videoPath !== '' ? '/' . $videoPath : '');
        $titreJsAttr = htmlspecialchars(json_encode($p['titre'], JSON_UNESCAPED_UNICODE), ENT_QUOTES);
        $lienProjetJsAttr = htmlspecialchars(json_encode($lienProjet, JSON_UNESCAPED_UNICODE), ENT_QUOTES);
      ?>
      <!-- Wrapper snake border -->
      <div class="project-card-wrap reveal reveal-delay-<?= min($i+1,5) ?>">
        <div class="project-card">

          <?php if ($vInfo): /* PRIORITÉ À LA VIDÉO : lecture directe dans la carte, cadre adapté au format */ ?>
          <div class="project-gallery<?= !empty($vInfo['vertical']) ? ' is-vert' : '' ?>">
            <?= pf_video_inline_card($vInfo, ['title' => $p['titre'], 'id' => 'pfi-so-'.$i, 'badge' => true]) ?>
          </div>
          <?php elseif ($hasPhotos): ?>
          <div class="proj-carousel" id="<?= $carouselId ?>">
            <div class="proj-carousel-slides" id="<?= $carouselId ?>-slides">
              <?php foreach ($photos as $ph): ?>
              <div class="proj-carousel-slide">
                <img src="/<?= htmlspecialchars($ph) ?>" alt="<?= htmlspecialchars($p['titre']) ?>" loading="lazy"
                     onclick="openLightbox(<?= $i ?>, 0)" style="cursor:zoom-in">
              </div>
              <?php endforeach; ?>
            </div>
            <?php if (count($photos) > 1): ?>
            <button class="proj-carousel-btn prev" onclick="projSlide('<?= $carouselId ?>',-1)">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
            </button>
            <button class="proj-carousel-btn next" onclick="projSlide('<?= $carouselId ?>',1)">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
            </button>
            <div class="proj-carousel-dots" id="<?= $carouselId ?>-dots">
              <?php foreach ($photos as $di => $ph): ?>
              <div class="proj-dot<?= $di===0?' active':'' ?>" onclick="projGoTo('<?= $carouselId ?>',<?= $di ?>)"></div>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <div class="proj-gallery-overlay"></div>
          </div>
          <?php else: ?>
          <div class="project-gallery">
            <?php if($hasVideo): $__ytm=[]; $lienVideoThumb = $lienVideo && preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/shorts\/)([\w-]+)/', $lienVideo, $__ytm) ? 'https://img.youtube.com/vi/'.$__ytm[1].'/hqdefault.jpg' : ''; ?><button type="button" class="project-gallery-placeholder" style="cursor:pointer;border:none;background:#111<?= $lienVideoThumb ? ";background-image:url('".htmlspecialchars($lienVideoThumb,ENT_QUOTES)."');background-size:cover;background-position:center" : '' ?>;width:100%;height:100%;padding:0" onclick="openVideoModal(<?= $i ?>)" aria-label="Lire la vidéo"><svg width="44" height="44" viewBox="0 0 24 24" fill="#fff"><circle cx="12" cy="12" r="11" fill="rgba(0,0,0,.45)"/><polygon points="10 8 16 12 10 16 10 8"/></svg></button><?php else: ?><div class="project-gallery-placeholder"><svg viewBox="0 0 24 24" fill="none" stroke="var(--c-gold)" stroke-width="1.4" width="44" height="44" style="opacity:.35"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div><?php endif; ?>
          </div>
          <?php endif; ?>

          <div class="project-body">
            <div class="project-number"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></div>
            <?php if (!empty($p['titre'])): ?><div class="project-title"><?= htmlspecialchars($p['titre']) ?></div><?php endif; ?>
            <?php if (!empty($p['description'])): ?>
            <div class="project-desc"><?= htmlspecialchars(mb_substr($p['description'],0,120)).(mb_strlen($p['description'])>120?'…':'') ?></div>
            <?php endif; ?>
            <div class="project-links">
              <?php if ($lienProjet): ?>
              <button type="button" onclick='openSitePopup(<?= $lienProjetJsAttr ?>, <?= $titreJsAttr ?>)' class="proj-link proj-link-primary">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                Voir le projet
              </button>
              <?php endif; ?>
              <?php if ($hasVideo): ?>
              <button class="proj-link proj-link-video" onclick="<?= $vInfo ? "pfiPopup(document.getElementById('pfi-so-".$i."'))" : "openVideoModal(".$i.")" ?>">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                  <circle cx="12" cy="12" r="10"/>
                  <polygon points="10 8 16 12 10 16 10 8" fill="currentColor" stroke="none"/>
                </svg>
                Vidéo démo
              </button>
              <?php endif; ?>
              <?php if ($hasPhotos): ?>
              <button class="proj-link proj-link-secondary" onclick="openLightbox(<?= $i ?>,0)" style="border:1px solid rgba(255,255,255,.12)">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                Voir les images<?php if (count($photos) > 1): ?> (<?= count($photos) ?>)<?php endif; ?>
              </button>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════════ SERVICES ═══════════ -->
<?php if (!empty($portfolio['services'])): ?>
<section class="section" id="services">
  <div class="section-inner">
    <div class="reveal">
      <div class="section-tag"><div class="section-tag-dot"></div><div class="section-tag-text">Services</div></div>
      <h2 class="section-title">Ce que je <em>propose</em></h2>
    </div>
    <div class="services-grid">
      <?php foreach ($portfolio['services'] as $i => $s): if (empty($s['titre'])) continue; ?>
      <div class="service-card reveal reveal-delay-<?= min($i+1,5) ?>">
        <div class="service-num"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></div>
        <div class="service-title"><?= htmlspecialchars($s['titre']) ?></div>
        <?php if (!empty($s['description'])): ?>
        <div class="service-desc"><?= nl2br(htmlspecialchars($s['description'])) ?></div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════════ FORMATIONS PROPOSÉES ═══════════ -->
<?php if (!empty($portfolio['formations_proposees'])): ?>
<section class="section section-alt" id="courses">
  <div class="section-inner">
    <div class="reveal">
      <div class="section-tag"><div class="section-tag-dot"></div><div class="section-tag-text">Formations</div></div>
      <h2 class="section-title">Mes <em>formations</em></h2>
    </div>
    <div class="courses-grid">
      <?php foreach ($portfolio['formations_proposees'] as $i => $fp): if (empty($fp['titre'])) continue; ?>
      <?php
        $fpImg = !empty($fp['image_path']) ? '/'.ltrim($fp['image_path'],'/')
               : (!empty($fp['image_data']) ? (strpos($fp['image_data'],'uploads/')===0 ? '/'.ltrim($fp['image_data'],'/') : (str_starts_with($fp['image_data'],'data:')||str_starts_with($fp['image_data'],'http') ? $fp['image_data'] : '')) : '');
      ?>
      <div class="course-card reveal reveal-delay-<?= min($i+1,5) ?>">
        <?php if($fpImg): ?><img class="course-img" src="<?= htmlspecialchars($fpImg) ?>" alt="<?= htmlspecialchars($fp['titre']) ?>" loading="lazy">
        <?php else: ?><div class="course-img-ph"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div><?php endif; ?>
        <div class="course-header">
          <div class="course-title"><?= htmlspecialchars($fp['titre']) ?></div>
          <?php if (!empty($fp['description'])): ?><div class="course-desc"><?= nl2br(htmlspecialchars($fp['description'])) ?></div><?php endif; ?>
        </div>
        <div class="course-footer">
          <?php if (!empty($fp['prix'])): ?><div class="course-price"><?= htmlspecialchars($fp['prix']) ?></div><?php else: ?><div></div><?php endif; ?>
          <?php $lienFormation = $fp['lien_inscription'] ?? $fp['lien'] ?? ''; ?>
          <?php if (!empty($lienFormation)): ?>
          <button type="button" class="course-btn" onclick='openSitePopup(<?= htmlspecialchars(json_encode($lienFormation, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($fp['titre'], JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>)'>S'inscrire</button>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════════ TÉMOIGNAGES ═══════════ -->
<?php if (!empty($portfolio['temoignages'])): ?>
<section class="section" id="temoignages">
  <div class="section-inner">
    <div class="reveal">
      <div class="section-tag"><div class="section-tag-dot"></div><div class="section-tag-text">Avis</div></div>
      <h2 class="section-title">Ce qu'ils <em>disent</em></h2>
    </div>
    <?php
      $testimonialVideos = [];
      foreach ($portfolio['temoignages'] as $tv) {
          $tvUrl = !empty($tv['lien_video']) ? $tv['lien_video'] : (!empty($tv['video_path']) ? '/' . ltrim($tv['video_path'], '/') : '');
          $testimonialVideos[] = ['titre' => $tv['nom'] ?? '', 'lienVideo' => $tvUrl];
      }
    ?>
    <div class="testi-grid">
      <?php foreach($portfolio['temoignages'] as $i => $t):
        if(empty($t['nom']) && empty($t['texte'])) continue;
        $note  = (int)($t['note'] ?? 5);
        $nom   = htmlspecialchars($t['nom'] ?? '');
        $poste = htmlspecialchars($t['poste'] ?? '');
        $texte = htmlspecialchars($t['texte'] ?? '');
        $init  = $nom ? strtoupper($nom[0]) : 'C';
        $pho   = '';
        $tPhotoRaw = $t['photo'] ?? ($t['photo_path'] ?? ''); if($tPhotoRaw!=='') $pho = strpos($tPhotoRaw,'uploads/')===0 ? '/'.ltrim($tPhotoRaw,'/') : $tPhotoRaw;
        $tHasVideo = !empty($testimonialVideos[$i]['lienVideo']);
        $tvInfo    = $tHasVideo ? pf_video_info($testimonialVideos[$i]['lienVideo']) : null;
      ?>
      <div class="testi-card reveal reveal-delay-<?= min($i+1,5) ?>">
        <div class="testi-stars">
          <?php for($s=0;$s<5;$s++): ?><svg class="testi-star" viewBox="0 0 24 24"<?= $s>=$note?' style="opacity:.25"':'' ?>><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg><?php endfor; ?>
        </div>
        <div class="testi-quote-mark">&ldquo;</div>
        <div class="testi-text"><?= $texte ?></div>
        <?php if ($tvInfo): ?>
        <div class="testi-media<?= !empty($tvInfo['vertical']) ? ' is-vert' : '' ?>">
          <?= pf_video_inline_card($tvInfo, array_merge(['title' => $t['nom'] ?? '', 'thumb' => $pho, 'size' => 'sm'], $pho ? ['contain' => false] : [])) ?>
        </div>
        <?php endif; ?>
        <div class="testi-author">
          <?php if (!$tHasVideo): ?>
          <div class="testi-avatar"><?php if($pho): ?><img src="<?= $pho ?>" alt="<?= $nom ?>"><?php else: ?><?= $init ?><?php endif; ?></div>
          <?php endif; ?>
          <div>
            <div class="testi-name"><?= $nom ?></div>
            <?php if($poste): ?><div class="testi-role"><?= $poste ?></div><?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════════ FAQ ═══════════ -->
<?php if (!empty($faqItems)): ?>
<section class="section" id="faq">
  <div class="section-inner">
    <div class="reveal">
      <div class="section-tag"><div class="section-tag-dot"></div><div class="section-tag-text">FAQ</div></div>
      <h2 class="section-title">Questions <em>fréquentes</em></h2>
    </div>
    <div class="faq-list">
      <?php foreach ($faqItems as $i => $faqItem): ?>
      <div class="faq-item<?= $i === 0 ? ' open' : '' ?>" onclick="toggleFaq(this)">
        <div class="faq-q">
          <span><?= htmlspecialchars($faqItem['question']) ?></span>
          <div class="faq-icon"><svg viewBox="0 0 24 24" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></div>
        </div>
        <?php if (!empty($faqItem['reponse'])): ?>
        <div class="faq-a"><?= nl2br(htmlspecialchars($faqItem['reponse'])) ?></div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════════ CONTACT ═══════════ -->
<section class="section" id="contact">
  <div class="section-inner">
    <div class="reveal">
      <div class="section-tag"><div class="section-tag-dot"></div><div class="section-tag-text">Contact</div></div>
    </div>
    <div class="contact-grid">
      <div class="reveal-left reveal-delay-1">
        <h2 class="contact-info-title">Travaillons <em>ensemble</em></h2>
        <div class="contact-items">
          <?php if (!empty($portfolio['email'])): ?>
          <a class="contact-item is-link" href="mailto:<?= htmlspecialchars($portfolio['email']) ?>">
            <div class="contact-icon"><svg viewBox="0 0 24 24" stroke-width="1.8"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div>
            <div>
              <div class="contact-label">Email</div>
              <div class="contact-value"><?= htmlspecialchars($portfolio['email']) ?></div>
            </div>
            <div class="contact-click-hint">
              <svg viewBox="0 0 24 24" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/></svg>
              Écrire
            </div>
          </a>
          <?php endif; ?>
          <?php if (!empty($portfolio['whatsapp'])): $wc=preg_replace('/\D/','',$portfolio['whatsapp']); ?>
          <a class="contact-item is-link" href="https://wa.me/<?= $wc ?>" target="_blank" rel="noopener">
            <div class="contact-icon"><svg viewBox="0 0 24 24" stroke-width="1.8"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg></div>
            <div>
              <div class="contact-label">WhatsApp</div>
              <div class="contact-value"><?= htmlspecialchars($portfolio['whatsapp']) ?></div>
            </div>
            <div class="contact-click-hint">
              <svg viewBox="0 0 24 24" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg>
              Chatter
            </div>
          </a>
          <?php endif; ?>
          <?php if (!empty($portfolio['telephone'])): ?>
          <a class="contact-item is-link" href="tel:<?= htmlspecialchars($portfolio['telephone']) ?>">
            <div class="contact-icon"><svg viewBox="0 0 24 24" stroke-width="1.8"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81 19.79 19.79 0 01.01 1.18 2 2 0 012 0h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 7.91a16 16 0 006.72 6.72l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg></div>
            <div>
              <div class="contact-label">Téléphone</div>
              <div class="contact-value"><?= htmlspecialchars($portfolio['telephone']) ?></div>
            </div>
            <div class="contact-click-hint">
              <svg viewBox="0 0 24 24" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81"/></svg>
              Appeler
            </div>
          </a>
          <?php endif; ?>
          <?php if (!empty($portfolio['localisation'])): ?>
          <div class="contact-item">
            <div class="contact-icon"><svg viewBox="0 0 24 24" stroke-width="1.8"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg></div>
            <div><div class="contact-label">Localisation</div><div class="contact-value"><?= htmlspecialchars($portfolio['localisation']) ?></div></div>
          </div>
          <?php endif; ?>
        </div>
        <?php $hasSocials = !empty($portfolio['facebook'])||!empty($portfolio['instagram'])||!empty($portfolio['linkedin']); ?>
        <?php if ($hasSocials): ?>
        <div class="contact-social">
          <?php if (!empty($portfolio['facebook'])): $u=str_starts_with($portfolio['facebook'],'http')?$portfolio['facebook']:'https://'.$portfolio['facebook']; ?>
          <a href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener" class="social-btn" title="Facebook">
            <svg viewBox="0 0 24 24" stroke-width="2"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg>
          </a>
          <?php endif; ?>
          <?php if (!empty($portfolio['instagram'])): $u=str_starts_with($portfolio['instagram'],'http')?$portfolio['instagram']:'https://instagram.com/'.ltrim($portfolio['instagram'],'@'); ?>
          <a href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener" class="social-btn" title="Instagram">
            <svg viewBox="0 0 24 24" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
          </a>
          <?php endif; ?>
          <?php if (!empty($portfolio['linkedin'])): $u=str_starts_with($portfolio['linkedin'],'http')?$portfolio['linkedin']:'https://'.$portfolio['linkedin']; ?>
          <a href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener" class="social-btn" title="LinkedIn">
            <svg viewBox="0 0 24 24" stroke-width="2"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg>
          </a>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
      <div class="reveal-right reveal-delay-3 contact-box-col">
        <div style="background:var(--c-surface);border:1px solid var(--c-border);border-radius:var(--r);padding:36px">
          <p style="font-family:var(--font-display);font-size:1.6rem;font-weight:500;line-height:1.4;color:var(--c-text-2);margin-bottom:24px">
            « Je suis disponible pour discuter de votre projet, n'hésitez pas à me contacter directement. »
          </p>
          <?php if (!empty($portfolio['email']) || !empty($portfolio['whatsapp'])): ?>
          <div class="contact-btn-row">
          <?php endif; ?>
          <?php if (!empty($portfolio['email'])): ?>
          <a href="mailto:<?= htmlspecialchars($portfolio['email']) ?>?subject=Contact depuis votre portfolio" class="btn-primary" style="display:inline-flex">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            Envoyer un email
          </a>
          <?php endif; ?>
          <?php if (!empty($portfolio['whatsapp'])): $wc2=preg_replace('/\D/','',$portfolio['whatsapp']); ?>
          <a href="https://wa.me/<?= $wc2 ?>?text=Bonjour, j'ai vu votre portfolio et je souhaite vous contacter." target="_blank" rel="noopener" class="btn-outline" style="display:inline-flex">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg>
            WhatsApp
          </a>
          <?php endif; ?>
          <?php if (!empty($portfolio['email']) || !empty($portfolio['whatsapp'])): ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer class="footer">
  <div class="footer-inner">
    <div class="footer-grid">
      <div>
        <div class="footer-brand"><?= $fullName ?: 'Portfolio' ?></div>
        <?php if ($bio): $footerBio = mb_substr($portfolio['bio'] ?? '', 0, 140); ?>
        <p class="footer-about"><?= htmlspecialchars($footerBio) ?><?= mb_strlen($portfolio['bio'] ?? '') > 140 ? '…' : '' ?></p>
        <?php endif; ?>
        <?php $hasSocialsFooter = !empty($portfolio['facebook']) || !empty($portfolio['instagram']) || !empty($portfolio['linkedin']); ?>
        <?php if ($hasSocialsFooter): ?>
        <div class="footer-socials">
          <?php if (!empty($portfolio['facebook'])): $u = str_starts_with($portfolio['facebook'], 'http') ? $portfolio['facebook'] : 'https://' . $portfolio['facebook']; ?>
          <a href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener" class="footer-social" title="Facebook"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg></a>
          <?php endif; ?>
          <?php if (!empty($portfolio['instagram'])): $u = str_starts_with($portfolio['instagram'], 'http') ? $portfolio['instagram'] : 'https://instagram.com/' . ltrim($portfolio['instagram'], '@'); ?>
          <a href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener" class="footer-social" title="Instagram"><svg viewBox="0 0 24 24" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a>
          <?php endif; ?>
          <?php if (!empty($portfolio['linkedin'])): $u = str_starts_with($portfolio['linkedin'], 'http') ? $portfolio['linkedin'] : 'https://' . $portfolio['linkedin']; ?>
          <a href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener" class="footer-social" title="LinkedIn"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6zM2 9h4v12H2z"/><circle cx="4" cy="4" r="2"/></svg></a>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>

      <div>
        <div class="footer-col-title">Navigation</div>
        <div class="footer-links">
          <a href="#hero">Accueil</a>
          <?php if ($bio): ?><a href="#about">À propos</a><?php endif; ?>
          <?php if (!empty($portfolio['competences'])): ?><a href="#competences">Compétences</a><?php endif; ?>
          <?php if (!empty($portfolio['langues'])): ?><a href="#langues">Langues</a><?php endif; ?>
          <?php if (!empty($portfolio['pourquoi_moi'])): ?><a href="#why">Atouts</a><?php endif; ?>
          <?php if (!empty($portfolio['formations']) || !empty($portfolio['experiences'])): ?><a href="#parcours">Parcours</a><?php endif; ?>
          <?php if (!empty($portfolio['projets'])): ?><a href="#projects">Projets</a><?php endif; ?>
          <?php if (!empty($portfolio['services'])): ?><a href="#services">Services</a><?php endif; ?>
          <?php if (!empty($portfolio['formations_proposees'])): ?><a href="#courses">Formations</a><?php endif; ?>
          <?php if (!empty($portfolio['temoignages'])): ?><a href="#temoignages">Avis</a><?php endif; ?>
          <?php if (!empty($faqItems)): ?><a href="#faq">FAQ</a><?php endif; ?>
          <a href="#contact">Contact</a>
        </div>
      </div>

      <div>
        <div class="footer-col-title">Contact</div>
        <?php if (!empty($portfolio['telephone'])): ?>
        <div class="footer-contact-item">
          <svg viewBox="0 0 24 24" stroke-width="1.8"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81a19.79 19.79 0 01-3.07-8.68A2 2 0 012.18 1h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 7.91a16 16 0 006.72 6.72l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg>
          <a href="tel:<?= htmlspecialchars($portfolio['telephone']) ?>"><?= htmlspecialchars($portfolio['telephone']) ?></a>
        </div>
        <?php endif; ?>
        <?php if (!empty($portfolio['email'])): ?>
        <div class="footer-contact-item">
          <svg viewBox="0 0 24 24" stroke-width="1.8"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
          <a href="mailto:<?= htmlspecialchars($portfolio['email']) ?>"><?= htmlspecialchars($portfolio['email']) ?></a>
        </div>
        <?php endif; ?>
        <?php if ($loc): ?>
        <div class="footer-contact-item">
          <svg viewBox="0 0 24 24" stroke-width="1.8"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
          <span><?= $loc ?></span>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="footer-bottom">
      <div class="footer-copy">© <?= date('Y') ?> <?= $fullName ?> · Tous droits réservés</div>
      <div class="footer-powered">Propulsé par <a href="#" target="_blank"><?= htmlspecialchars(defined('APP_NAME') ? (string) APP_NAME : 'PortfolioHub') ?></a></div>
    </div>
  </div>
</footer>

<!-- LIGHTBOX -->
<div class="lightbox" id="lightbox">
  <div class="lightbox-content">
    <button class="lightbox-close" onclick="closeLightbox()">✕</button>
    <button class="lightbox-nav prev" onclick="lightboxNav(-1)">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
    </button>
    <button class="lightbox-nav next" onclick="lightboxNav(1)">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
    </button>
    <div class="lightbox-img-wrap"><img id="lightboxImg" src="" alt=""></div>
    <div class="lightbox-counter" id="lightboxCounter"></div>
  </div>
</div>

<!-- DOC MODAL (diplômes / attestations) -->
<div class="doc-modal-overlay" id="docModalOverlay" onclick="if(event.target===this) closeDocModal()">
  <div class="doc-modal-box">
    <button class="doc-modal-close" onclick="closeDocModal()">✕</button>
    <div class="doc-modal-title" id="docModalTitle"></div>
    <div class="doc-modal-body"><img id="docModalImg" src="" alt="Document"></div>
  </div>
</div>
<style>
.doc-modal-overlay{display:none;position:fixed;inset:0;z-index:9999;background:rgba(10,8,4,.8);backdrop-filter:blur(3px);align-items:center;justify-content:center;padding:24px}
.doc-modal-overlay.open{display:flex}
.doc-modal-box{background:var(--c-surface);border-radius:var(--r-sm);max-width:min(90vw,720px);max-height:90vh;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.5);position:relative;border:1px solid var(--c-border)}
.doc-modal-close{position:absolute;top:10px;right:12px;width:36px;height:36px;border-radius:50%;border:1px solid var(--c-border);background:var(--c-surface-2);color:var(--c-text);font-size:1.3rem;line-height:1;cursor:pointer;z-index:2}
.doc-modal-close:hover{background:var(--c-gold-dim);color:var(--c-gold)}
.doc-modal-title{padding:16px 50px 0 20px;font-weight:600;color:var(--c-text);font-size:.92rem}
.doc-modal-body{padding:14px 20px 20px;overflow:auto;display:flex;align-items:center;justify-content:center;font-weight:500}
.doc-modal-body img{max-width:100%;max-height:70vh;border-radius:8px;display:block}
</style>
<script>
function openDocModal(src, title){
  document.getElementById('docModalImg').src = src;
  document.getElementById('docModalTitle').textContent = title || '';
  document.getElementById('docModalOverlay').classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeDocModal(){
  document.getElementById('docModalOverlay').classList.remove('open');
  document.getElementById('docModalImg').src = '';
  document.body.style.overflow = '';
}
document.addEventListener('keydown', function(e){ if(e.key === 'Escape') closeDocModal(); });
</script>

<!-- VIDEO MODAL -->
<div class="video-modal" id="videoModal" onclick="vmBgClick(event)">
  <div class="video-modal-inner">
    <div class="video-modal-head">
      <div class="video-modal-head-title" id="vmTitle"></div>
      <button class="video-modal-close" onclick="closeVideoModal()" title="Fermer (Échap)">✕</button>
    </div>
    <div style="position:relative">
      <!-- Boutons prev/next projet -->
      <button class="vm-nav-btn vm-prev" id="vmPrevBtn" onclick="vmNavigate(-1)" title="Projet précédent">
        <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
      </button>
      <button class="vm-nav-btn vm-next" id="vmNextBtn" onclick="vmNavigate(1)" title="Projet suivant">
        <svg viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg>
      </button>
      <div class="video-player-wrap" id="vmPlayerWrap"></div>
    </div>
    <!-- Contrôles pour vidéos directes -->
    <div class="video-controls hidden" id="vmControls">
      <button class="vc-btn" id="vcPlayBtn" onclick="vcTogglePlay()" title="Lecture / Pause">
        <svg id="vcPlayIcon" viewBox="0 0 24 24">
          <polygon points="5 3 19 12 5 21 5 3" fill="currentColor" stroke="none"/>
        </svg>
      </button>
      <button class="vc-btn" onclick="vcSeekRel(-10)" title="-10s">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M2.5 2v6h6M2.66 15.57a10 10 0 1 0 .57-8.38"/>
          <text x="7" y="20" font-size="5.5" fill="currentColor" stroke="none" font-family="monospace">-10</text>
        </svg>
      </button>
      <button class="vc-btn" onclick="vcSeekRel(10)" title="+10s">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38"/>
          <text x="6" y="20" font-size="5.5" fill="currentColor" stroke="none" font-family="monospace">+10</text>
        </svg>
      </button>
      <div class="vc-progress" id="vcProgressBar" onclick="vcSeekClick(event)">
        <div class="vc-progress-fill" id="vcProgressFill"></div>
      </div>
      <div class="vc-time" id="vcTime">0:00 / 0:00</div>
      <div class="vc-vol">
        <button class="vc-btn" onclick="vcToggleMute()" title="Muet">
          <svg id="vcMuteIcon" viewBox="0 0 24 24">
            <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/>
            <path d="M19.07 4.93a10 10 0 0 1 0 14.14M15.54 8.46a5 5 0 0 1 0 7.07"/>
          </svg>
        </button>
        <input class="vc-vol-slider" id="vcVolSlider" type="range" min="0" max="1" step="0.05" value="1" oninput="vcSetVolume(this.value)">
      </div>
      <button class="vc-btn vc-fullscreen" onclick="vcFullscreen()" title="Plein écran">
        <svg viewBox="0 0 24 24"><path d="M8 3H5a2 2 0 00-2 2v3m18 0V5a2 2 0 00-2-2h-3m0 18h3a2 2 0 002-2v-3M3 16v3a2 2 0 002 2h3"/></svg>
      </button>
    </div>
  </div>
</div>

<!-- SITE POPUP (aperçu du projet) -->
<div class="site-popup" id="sitePopup" onclick="if(event.target===this)closeSitePopup()">
  <div class="site-popup-inner">
    <div class="site-popup-topbar">
      <span class="site-popup-title" id="sitePopupTitle"></span>
      <div class="site-popup-actions">
        <button class="site-popup-newtab" id="sitePopupNewTab" title="Ouvrir dans un nouvel onglet">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
        </button>
        <button class="site-popup-close" onclick="closeSitePopup()">✕</button>
      </div>
    </div>
    <iframe class="site-popup-iframe" id="siteIframe" src="" title="Aperçu du projet"></iframe>
  </div>
</div>

<script>
/* ═══════════ CONFIG ═══════════ */
const PROJECT_VIDEOS = <?php echo json_encode($projectVideos ?? [], JSON_UNESCAPED_UNICODE); ?>;
const TESTIMONIAL_VIDEOS = <?php echo json_encode($testimonialVideos ?? [], JSON_UNESCAPED_UNICODE); ?>;

/* ═══════════ CURSOR ═══════════ */
const cursor = document.getElementById('cursor');
const ring   = document.getElementById('cursor-ring');
let mx=0, my=0, rx=0, ry=0;
document.addEventListener('mousemove', e => {
  mx = e.clientX; my = e.clientY;
  cursor.style.left = mx + 'px'; cursor.style.top = my + 'px';
});
(function anim() {
  rx += (mx - rx) * .12; ry += (my - ry) * .12;
  ring.style.left = rx + 'px'; ring.style.top = ry + 'px';
  requestAnimationFrame(anim);
})();

/* ═══════════ PROGRESS BAR ═══════════ */
const pBar = document.getElementById('progress-bar');
window.addEventListener('scroll', () => {
  const pct = (window.scrollY / (document.documentElement.scrollHeight - window.innerHeight)) * 100;
  pBar.style.width = Math.min(pct, 100) + '%';
}, { passive: true });

/* ═══════════ NAV ═══════════ */
window.addEventListener('scroll', () =>
  document.getElementById('mainNav').classList.toggle('scrolled', window.scrollY > 60)
, { passive: true });

/* ── Active nav section detection (scrollspy) ── */
(function() {
  const navLinks = document.querySelectorAll('.nav-links-wrap a[data-section]');
  const sections = document.querySelectorAll('section[id]');
  if (!sections.length || !navLinks.length) return;
  const activeSections = new Set();
  const secObs = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (e.isIntersecting) activeSections.add(e.target.id);
      else activeSections.delete(e.target.id);
    });
    let bestId = null;
    let bestTop = Infinity;
    activeSections.forEach(id => {
      const el = document.getElementById(id);
      if (!el) return;
      const top = Math.abs(el.getBoundingClientRect().top);
      if (top < bestTop) { bestTop = top; bestId = id; }
    });
    if (bestId) {
      navLinks.forEach(l => l.classList.toggle('nav-active', l.dataset.section === bestId));
    }
  }, { threshold: [0, 0.05, 0.1, 0.2, 0.5], rootMargin: '-60px 0px -20% 0px' });
  sections.forEach(s => secObs.observe(s));
})();

/* ═══════════ MOBILE MENU ═══════════ */
const mobileNav = document.getElementById('mobileNav');
const mobileBtn = document.getElementById('mobileBtn');
function toggleFaq(el) {
  const wasOpen = el.classList.contains('open');
  el.parentElement.querySelectorAll('.faq-item.open').forEach(item => item.classList.remove('open'));
  if (!wasOpen) el.classList.add('open');
}

function toggleMobileNav() {
  mobileNav.classList.toggle('open'); mobileBtn.classList.toggle('open');
  document.body.style.overflow = mobileNav.classList.contains('open') ? 'hidden' : '';
}
function closeMobileNav() {
  mobileNav.classList.remove('open'); mobileBtn.classList.remove('open');
  document.body.style.overflow = '';
}

/* ═══════════ INTERSECTION OBSERVER — REVEAL ═══════════ */
try {
  const revealObs = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (e.isIntersecting) { e.target.classList.add('visible'); revealObs.unobserve(e.target); }
    });
  }, { threshold: 0.05 });
  document.querySelectorAll('.reveal, .reveal-left, .reveal-right, .reveal-scale').forEach(el => revealObs.observe(el));
  // Révéler immédiatement les éléments déjà dans le viewport au chargement
  requestAnimationFrame(() => {
    document.querySelectorAll('.reveal, .reveal-left, .reveal-right, .reveal-scale').forEach(el => {
      const r = el.getBoundingClientRect();
      if (r.top < window.innerHeight && r.bottom > 0) el.classList.add('visible');
    });
  });
  // Fallback: tout afficher après 1.5s
  setTimeout(() => { document.querySelectorAll('.reveal:not(.visible), .reveal-left:not(.visible), .reveal-right:not(.visible), .reveal-scale:not(.visible)').forEach(el => el.classList.add('visible')); }, 500);
} catch(e) {
  document.querySelectorAll('.reveal, .reveal-left, .reveal-right, .reveal-scale').forEach(el => el.classList.add('visible'));
}

/* ═══════════ TIMELINE ANIMATIONS ═══════════ */
try {
  const tlObs = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (e.isIntersecting) {
        e.target.querySelectorAll('.timeline-item').forEach((item, i) => {
          setTimeout(() => item.classList.add('tl-visible'), i * 150);
        });
        tlObs.unobserve(e.target);
      }
    });
  }, { threshold: 0.05 });
  document.querySelectorAll('.timeline').forEach(tl => tlObs.observe(tl));
  // Révéler immédiatement si déjà dans le viewport
  requestAnimationFrame(() => {
    document.querySelectorAll('.timeline').forEach(tl => {
      const r = tl.getBoundingClientRect();
      if (r.top < window.innerHeight && r.bottom > 0) tl.querySelectorAll('.timeline-item').forEach((item, i) => setTimeout(() => item.classList.add('tl-visible'), i * 100));
    });
  });
  setTimeout(() => { document.querySelectorAll('.timeline-item:not(.tl-visible)').forEach(el => el.classList.add('tl-visible')); }, 800);
} catch(e) {
  document.querySelectorAll('.timeline-item').forEach(el => el.classList.add('tl-visible'));
}

/* ═══════════ CAROUSELS ═══════════ */
const carousels = {};
document.querySelectorAll('[id^="carousel-"]').forEach(el => {
  carousels[el.id] = { current: 0, total: el.querySelectorAll('.proj-carousel-slide').length };
});
function projSlide(id, dir) {
  const c = carousels[id]; if (!c) return;
  c.current = (c.current + dir + c.total) % c.total;
  updateCarousel(id, c.current);
}
function projGoTo(id, idx) {
  const c = carousels[id]; if (!c) return;
  c.current = idx; updateCarousel(id, idx);
}
function updateCarousel(id, idx) {
  const sl = document.getElementById(id + '-slides');
  if (sl) sl.style.transform = `translateX(-${idx * 100}%)`;
  document.querySelectorAll(`#${id}-dots .proj-dot`).forEach((d, i) => d.classList.toggle('active', i === idx));
}

/* ═══════════ LIGHTBOX ═══════════ */
const allProjectPhotos = <?php
  $projPhotos = [];
  foreach ($portfolio['projets'] as $p) {
    $projPhotos[] = array_map(fn($ph) => '/' . $ph, $p['photos'] ?? []);
  }
  echo json_encode($projPhotos, JSON_UNESCAPED_UNICODE);
?>;
let lbProject = 0, lbIndex = 0;
function openLightbox(proj, idx) {
  if (!allProjectPhotos[proj] || !allProjectPhotos[proj].length) return;
  lbProject = proj; lbIndex = idx; updateLightbox();
  document.getElementById('lightbox').classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeLightbox() {
  document.getElementById('lightbox').classList.remove('open');
  document.body.style.overflow = '';
}
function openSitePopup(url, titre) {
  if (!url) return;
  document.getElementById('sitePopupTitle').textContent = titre || url;
  document.getElementById('siteIframe').src = url;
  document.getElementById('sitePopupNewTab').onclick = () => window.open(url, '_blank');
  document.getElementById('sitePopup').classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeSitePopup() {
  document.getElementById('sitePopup').classList.remove('open');
  document.getElementById('siteIframe').src = '';
  document.body.style.overflow = '';
}
function lightboxNav(dir) {
  const imgs = allProjectPhotos[lbProject]; if (!imgs || !imgs.length) return;
  lbIndex = (lbIndex + dir + imgs.length) % imgs.length;
  updateLightbox();
}
function updateLightbox() {
  const imgs = allProjectPhotos[lbProject]; if (!imgs) return;
  document.getElementById('lightboxImg').src = imgs[lbIndex];
  document.getElementById('lightboxCounter').textContent = (lbIndex + 1) + ' / ' + imgs.length;
  const p = document.querySelector('.lightbox-nav.prev'), n = document.querySelector('.lightbox-nav.next');
  p.style.display = imgs.length > 1 ? '' : 'none';
  n.style.display = imgs.length > 1 ? '' : 'none';
}
document.getElementById('lightbox').addEventListener('click', function(e) { if (e.target === this) closeLightbox(); });

/* ═══════════════════════════════════════════════════════
   VIDEO MODAL — Gestion complète
   Cas 1 : Lien YouTube / Vimeo / Dailymotion → iframe embed
   Cas 2 : Lien direct ou chemin fichier (.mp4 etc.) → <video> + contrôles
═══════════════════════════════════════════════════════ */
let _vmVideo   = null;
let _vmCurrent = -1;  // index du projet actuellement affiché
let _vmMode    = 'project';

/* Déterminer le type d'embed à partir d'une URL */
function _vmGetEmbed(url) {
  if (!url) return null;
  // YouTube
  let m = url.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|shorts\/|embed\/))([a-zA-Z0-9_-]{11})/);
  if (m) return { type: 'iframe', src: `https://www.youtube.com/embed/${m[1]}?autoplay=1&rel=0&modestbranding=1` };
  // Vimeo
  let v = url.match(/vimeo\.com\/(?:video\/)?(\d+)/);
  if (v) return { type: 'iframe', src: `https://player.vimeo.com/video/${v[1]}?autoplay=1` };
  // Dailymotion
  let d = url.match(/dailymotion\.com\/video\/([a-zA-Z0-9]+)/);
  if (d) return { type: 'iframe', src: `https://www.dailymotion.com/embed/video/${d[1]}?autoplay=1` };
  // Fichier vidéo ou chemin relatif (mp4, webm, mov, ogg)
  if (url.match(/\.(mp4|webm|ogg|mov|avi)(\?.*)?$/i) || url.startsWith('/') || url.startsWith('uploads/')) {
    const src = url.startsWith('/') ? url : '/' + url;
    return { type: 'video', src };
  }
  // Fallback iframe
  return { type: 'iframe', src: url };
}

function openVideoModal(projectIndex) {
  const proj = PROJECT_VIDEOS[projectIndex];
  const videoUrl = (proj && proj.lienVideo) ? proj.lienVideo : (proj && proj.videoPath ? '/' + proj.videoPath : '');
  if (!proj || !videoUrl) return;

  _vmMode = 'project';
  _vmCurrent = projectIndex;
  _vmRenderVideo(videoUrl, proj.titre);
  _vmUpdateNavButtons();

  document.getElementById('videoModal').classList.add('open');
  document.body.style.overflow = 'hidden';
}

function openTestiVideoModal(idx) {
  const t = TESTIMONIAL_VIDEOS[idx];
  if (!t || !t.lienVideo) return;

  _vmMode = 'testimonial';
  _vmCurrent = idx;
  _vmRenderVideo(t.lienVideo, t.titre);
  const prevBtn = document.getElementById('vmPrevBtn');
  const nextBtn = document.getElementById('vmNextBtn');
  if (prevBtn) prevBtn.style.display = 'none';
  if (nextBtn) nextBtn.style.display = 'none';

  document.getElementById('videoModal').classList.add('open');
  document.body.style.overflow = 'hidden';
}

function _vmRenderVideo(url, titre) {
  const wrap     = document.getElementById('vmPlayerWrap');
  const controls = document.getElementById('vmControls');
  document.getElementById('vmTitle').textContent = titre || '';

  // Nettoyage ancien contenu
  _vmCleanup(wrap);
  wrap.innerHTML = '';

  const embed = _vmGetEmbed(url);
  if (!embed) { wrap.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:#a89f8c;font-size:.9rem">Vidéo non disponible</div>'; return; }

  if (embed.type === 'iframe') {
    const iframe = document.createElement('iframe');
    iframe.src = embed.src;
    iframe.setAttribute('allowfullscreen', '');
    iframe.setAttribute('allow', 'autoplay; encrypted-media; fullscreen; picture-in-picture');
    wrap.appendChild(iframe);
    controls.classList.add('hidden');
  } else {
    // Vidéo directe — afficher le lecteur natif + nos contrôles
    const video = document.createElement('video');
    video.src     = embed.src;
    video.autoplay = true;
    video.style.cssText = 'width:100%;height:100%;position:absolute;inset:0;object-fit:contain;background:#000;';
    wrap.appendChild(video);
    _vmVideo = video;

    controls.classList.remove('hidden');
    // Reset barre progression
    document.getElementById('vcProgressFill').style.width = '0%';
    document.getElementById('vcTime').textContent = '0:00 / 0:00';
    document.getElementById('vcVolSlider').value = 1;
    _vmSetPlayIcon(true);

    video.addEventListener('timeupdate', _vmUpdateUI);
    video.addEventListener('play',   () => _vmSetPlayIcon(true));
    video.addEventListener('pause',  () => _vmSetPlayIcon(false));
    video.addEventListener('ended',  () => _vmSetPlayIcon(false));
    video.volume = parseFloat(document.getElementById('vcVolSlider').value);
  }
}

function _vmCleanup(wrap) {
  if (!wrap) return;
  const iframe = wrap.querySelector('iframe');
  if (iframe) { iframe.src = ''; }
  const video = wrap.querySelector('video');
  if (video) { video.pause(); video.src = ''; }
  _vmVideo = null;
}

/* Navigation prev/next parmi les projets ayant une vidéo */
function _vmGetVideoProjects() {
  return PROJECT_VIDEOS.map((p, i) => ({ ...p, index: i })).filter(p => (p.lienVideo && p.lienVideo.trim()) || (p.videoPath && p.videoPath.trim()));
}

function _vmUpdateNavButtons() {
  const vp = _vmGetVideoProjects();
  const pos = vp.findIndex(p => p.index === _vmCurrent);
  const prevBtn = document.getElementById('vmPrevBtn');
  const nextBtn = document.getElementById('vmNextBtn');
  if (prevBtn) prevBtn.disabled = (pos <= 0);
  if (nextBtn) nextBtn.disabled = (pos >= vp.length - 1);
  // Cacher les boutons s'il n'y a qu'une vidéo
  const show = vp.length > 1;
  if (prevBtn) prevBtn.style.display = show ? '' : 'none';
  if (nextBtn) nextBtn.style.display = show ? '' : 'none';
}

function vmNavigate(dir) {
  if (_vmMode !== 'project') return;
  const vp  = _vmGetVideoProjects();
  const pos = vp.findIndex(p => p.index === _vmCurrent);
  const npos = pos + dir;
  if (npos < 0 || npos >= vp.length) return;
  _vmCurrent = vp[npos].index;
  const proj = vp[npos];
  const videoUrl = (proj.lienVideo && proj.lienVideo.trim()) ? proj.lienVideo : '/' + proj.videoPath;
  _vmRenderVideo(videoUrl, proj.titre);
  _vmUpdateNavButtons();
}

function closeVideoModal() {
  document.getElementById('videoModal').classList.remove('open');
  document.body.style.overflow = '';
  const wrap = document.getElementById('vmPlayerWrap');
  _vmCleanup(wrap);
  wrap.innerHTML = '';
  document.getElementById('vmControls').classList.add('hidden');
  _vmCurrent = -1;
  _vmMode = 'project';
}
function vmBgClick(e) { if (e.target === document.getElementById('videoModal')) closeVideoModal(); }

/* Contrôles lecteur vidéo direct */
function vcTogglePlay() {
  if (!_vmVideo) return;
  _vmVideo.paused ? _vmVideo.play() : _vmVideo.pause();
}
function vcSeekRel(sec) {
  if (!_vmVideo) return;
  _vmVideo.currentTime = Math.max(0, Math.min((_vmVideo.currentTime + sec), _vmVideo.duration || 0));
}
function vcSeekClick(e) {
  if (!_vmVideo) return;
  const bar  = document.getElementById('vcProgressBar');
  const rect = bar.getBoundingClientRect();
  _vmVideo.currentTime = ((e.clientX - rect.left) / rect.width) * (_vmVideo.duration || 0);
}
function vcToggleMute() {
  if (!_vmVideo) return;
  _vmVideo.muted = !_vmVideo.muted;
  const icon = document.getElementById('vcMuteIcon');
  icon.innerHTML = _vmVideo.muted
    ? '<polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><line x1="23" y1="9" x2="17" y2="15" stroke="currentColor"/><line x1="17" y1="9" x2="23" y2="15" stroke="currentColor"/>'
    : '<polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14M15.54 8.46a5 5 0 0 1 0 7.07"/>';
}
function vcSetVolume(v) {
  if (!_vmVideo) return;
  _vmVideo.volume = parseFloat(v);
  if (_vmVideo.muted && parseFloat(v) > 0) { _vmVideo.muted = false; }
}
function vcFullscreen() {
  const wrap = document.getElementById('vmPlayerWrap');
  if (document.fullscreenElement) document.exitFullscreen();
  else if (wrap.requestFullscreen) wrap.requestFullscreen();
}
function _vmUpdateUI() {
  if (!_vmVideo) return;
  const cur = _vmVideo.currentTime || 0, dur = _vmVideo.duration || 0;
  document.getElementById('vcProgressFill').style.width = (dur ? (cur / dur) * 100 : 0) + '%';
  document.getElementById('vcTime').textContent = _fmtTime(cur) + ' / ' + _fmtTime(dur);
}
function _fmtTime(s) {
  if (isNaN(s) || !isFinite(s)) return '0:00';
  const m = Math.floor(s / 60), sec = Math.floor(s % 60);
  return m + ':' + (sec < 10 ? '0' : '') + sec;
}
function _vmSetPlayIcon(playing) {
  document.getElementById('vcPlayIcon').innerHTML = playing
    ? '<rect x="6" y="4" width="4" height="16" fill="currentColor" stroke="none"/><rect x="14" y="4" width="4" height="16" fill="currentColor" stroke="none"/>'
    : '<polygon points="5 3 19 12 5 21 5 3" fill="currentColor" stroke="none"/>';
}

/* ═══════════ SMOOTH SCROLL ═══════════ */
document.querySelectorAll('a[href^="#"]').forEach(a => {
  a.addEventListener('click', e => {
    const t = document.querySelector(a.getAttribute('href'));
    if (t) {
      e.preventDefault(); closeMobileNav();
      setTimeout(() => t.scrollIntoView({ behavior: 'smooth', block: 'start' }), 50);
    }
  });
});

/* ═══════════ PARALLAX HERO ═══════════ */
const heroPhoto = document.querySelector('.hero-photo-wrap');
if (heroPhoto) {
  window.addEventListener('scroll', () => {
    if (window.innerWidth > 768) heroPhoto.style.transform = `translateY(${window.scrollY * .22}px)`;
  }, { passive: true });
}

/* ═══════════ KEYBOARD ═══════════ */
document.addEventListener('keydown', e => {
  // Lightbox
  if (document.getElementById('lightbox').classList.contains('open')) {
    if (e.key === 'ArrowLeft')  lightboxNav(-1);
    if (e.key === 'ArrowRight') lightboxNav(1);
    if (e.key === 'Escape')     closeLightbox();
  }
  // Video modal
  if (document.getElementById('videoModal').classList.contains('open')) {
    if (e.key === 'Escape')      closeVideoModal();
    if (e.key === ' ')           { e.preventDefault(); vcTogglePlay(); }
    if (e.key === 'ArrowRight')  vcSeekRel(10);
    if (e.key === 'ArrowLeft')   vcSeekRel(-10);
    if (e.key === 'ArrowUp')     vmNavigate(-1);
    if (e.key === 'ArrowDown')   vmNavigate(1);
  }
  // Site popup
  if (document.getElementById('sitePopup').classList.contains('open')) {
    if (e.key === 'Escape') closeSitePopup();
  }
});

/* ═══ SÉCURITÉ FINALE — TOUT RÉVÉLER AU CHARGEMENT COMPLET ═══ */
window.addEventListener('load', () => {
  document.querySelectorAll('.reveal:not(.visible), .reveal-left:not(.visible), .reveal-right:not(.visible), .reveal-scale:not(.visible)').forEach(el => el.classList.add('visible'));
  document.querySelectorAll('.timeline-item:not(.tl-visible)').forEach(el => el.classList.add('tl-visible'));
});
</script>
<?php pf_video_inline_assets(['accent'=>'var(--c-gold)','accent2'=>'var(--c-gold-2)','tall_css'=>'.testi-media.pfi-tall,.testi-media.is-vert{aspect-ratio:9/16;max-height:520px}.project-gallery.is-vert,.project-gallery.pfi-tall{aspect-ratio:9/16 !important;max-height:520px}']); ?>
<script>
/* Cadres vidéo (projets + témoignages) : le cadre épouse le format de la vidéo — portrait, carré, paysage. */
(function(){
  var SEL='.project-gallery,.testi-media';
  function fit(v){
    var box=v.closest&&v.closest(SEL); if(!box||!v.videoWidth||!v.videoHeight) return;
    var r=v.videoWidth/v.videoHeight;
    if(r<0.8){ box.style.aspectRatio=''; box.classList.add('is-vert'); }
    else{ box.classList.remove('is-vert'); box.style.aspectRatio=Math.min(r,2.4).toFixed(4); }
  }
  document.addEventListener('loadedmetadata',function(e){ if(e.target&&e.target.tagName==='VIDEO') fit(e.target); },true);
  document.querySelectorAll('.pfi-file').forEach(function(v){ if(v.readyState>=1) fit(v); });
})();
</script>
<?php require app_path('Support/Legacy/testi_zoom.php'); ?>
<?php require app_path('Support/Legacy/project_photo_zoom.php'); ?>
</body>
</html>