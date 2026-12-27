<?php
/**
 * Template : Lumière
 * Portfolio moderne — fond blanc, violet, compétences en constellation, carrousels swipe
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
    if (!isset($portfolio[$f]) || !is_array($portfolio[$f])) $portfolio[$f] = [];
}

require_once app_path('Support/Legacy/portfolio_clean.php');
pf_clean_blank_sections($portfolio); // retire les lignes vides : une section sans contenu ne s'affiche pas

$initials = mb_strtoupper(mb_substr((string) ($portfolio['nom'] ?? 'P'), 0, 1) . mb_substr((string) ($portfolio['prenom'] ?? ''), 0, 1));

require_once app_path('Support/Legacy/video_embed.php');
require_once app_path('Support/Legacy/video_inline.php');

// Découpe un texte déjà échappé (htmlspecialchars) en mots enveloppés d'un
// <span> individuel, pour l'effet "le texte s'écrit" au scroll (voir .rv-word).
// $class permet de réutiliser la mécanique avec un timing CSS différent (ex: hero).
// $startIndex permet d'enchaîner plusieurs blocs (ex: nom puis titre) sans que
// leurs mots ne s'affichent en même temps.
function sideRevealWords(string $escapedText, string $class = 'rv-word', int $startIndex = 0): string {
    $lines = preg_split('/\r\n|\r|\n/', $escapedText);
    $i = $startIndex;
    $outLines = [];
    foreach ($lines as $line) {
        $words = preg_split('/\s+/', trim($line));
        $wrapped = [];
        foreach ($words as $w) {
            if ($w === '') continue;
            $wrapped[] = '<span class="' . $class . '" style="--i:' . $i . '">' . $w . '</span>';
            $i++;
        }
        $outLines[] = implode(' ', $wrapped);
    }
    return implode('<br>', $outLines);
}
// Compte les mots (même découpage que sideRevealWords) pour enchaîner les délais.
function sideCountWords(string $escapedText): int {
    $lines = preg_split('/\r\n|\r|\n/', $escapedText);
    $n = 0;
    foreach ($lines as $line) {
        foreach (preg_split('/\s+/', trim($line)) as $w) { if ($w !== '') $n++; }
    }
    return $n;
}

// Vidéos (réutilisées par le modal vidéo commun) — déclarées ici pour être
// toujours disponibles, que les projets ou les témoignages soient vides.
$projectVideos = [];
foreach ($portfolio['projets'] as $pv) {
    $pvUrl = trim($pv['lien_video'] ?? '') ?: (!empty($pv['video_path']) ? '/'.ltrim($pv['video_path'],'/') : '');
    $projectVideos[] = ['titre' => $pv['titre'] ?? '', 'lienVideo' => $pvUrl];
}
$testimonialVideos = [];
foreach ($portfolio['temoignages'] as $tv) {
    $tvUrl = trim($tv['lien_video'] ?? '') ?: trim($tv['video_path'] ?? '');
    $testimonialVideos[] = ['titre' => $tv['nom'] ?? '', 'lienVideo' => $tvUrl];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $fullName ?> — Portfolio</title>
  <meta name="description" content="<?= htmlspecialchars(mb_substr($portfolio['bio'] ?? '', 0, 160)) ?>">
  <link href="/css/polices.css?v=1" rel="stylesheet">

  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    :root {
      --white:       #ffffff;
      --off-white:   #f7f5f2;
      --light-gray:  #ede9e4;
      --border:      #e2ddd8;
      --border-2:    #ccc7c0;
      --text:        #1a1612;
      --text-2:      #5c554d;
      --text-3:      #9c9088;

      --violet:      #6b3fa0;
      --violet-2:    #8b5cc8;
      --violet-3:    #a97de0;
      --violet-light:#f0e9f9;
      --violet-mid:  #ddd0f0;
      --violet-dark: #4a2b72;

      --accent:      #e07b3a;
      --accent-light:#fdf0e6;

      --shadow-sm:   0 2px 8px rgba(107,63,160,.08);
      --shadow-md:   0 8px 32px rgba(107,63,160,.14);
      --shadow-lg:   0 20px 60px rgba(107,63,160,.18);

      --r:     14px;
      --r-sm:  8px;
      --r-lg:  24px;
      --ease:  cubic-bezier(0.16, 1, 0.3, 1);

      --font-display: 'Instrument Serif', Georgia, serif;
      --font-ui:      'Syne', sans-serif;
      --font-mono:    'DM Mono', monospace;
    }

    html { scroll-behavior: smooth; font-size: 16px; overflow-x: hidden; width: 100%; }
    body {
      font-family: var(--font-ui);
      background: var(--white);
      color: var(--text);
      min-height: 100vh;
      overflow-x: hidden;
      width: 100%;
      position: relative;
    }
    a { color: inherit; text-decoration: none; }
    img { max-width: 100%; display: block; }
    em { font-style: normal; }

    /* ─── PROGRESS BAR ─── */
    #progress-bar {
      position: fixed; top: 0; left: 0; height: 3px;
      background: linear-gradient(90deg, var(--violet), var(--violet-3));
      z-index: 9999; transition: width .1s linear; border-radius: 0 3px 3px 0;
    }

    /* ─── NAV ─── */
    .nav {
      position: fixed; top: 0; left: 0; right: 0; z-index: 500;
      padding: 22px 6%;
      display: flex; align-items: center; justify-content: space-between;
      transition: background .4s, box-shadow .4s, padding .4s;
    }
    .nav.scrolled {
      background: rgba(255,255,255,.94);
      box-shadow: 0 1px 0 var(--border), var(--shadow-sm);
      padding: 16px 6%;
    }
    .nav-logo {
      font-family: var(--font-display);
      font-size: 1.3rem; 
      color: var(--violet-dark);
      max-width: 55%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
    }
    .nav-links { display: flex; gap: clamp(.7rem, 1.4vw, 2rem); align-items: center; white-space: nowrap; }
    .nav-links a { flex: none; }
    /* Menu mesuré : trop large (texte agrandi, beaucoup de rubriques), il passe en bouton */
    .nav.nav-serre .nav-links { display: none; }
    .nav.nav-serre .nav-mobile-btn { display: flex; }
    /* Toutes les rubriques remplies : le menu passe en bouton avant que le nom soit écrasé */
    @media (max-width: 1360px) { .nav-links:has(a:nth-of-type(9)) { display: none; } .nav-links:has(a:nth-of-type(9)) ~ .nav-mobile-btn { display: flex; } }
    .nav-links a {
      font-size: .75rem; font-weight: 600; letter-spacing: .14em;
      text-transform: uppercase; color: var(--text-2);
      transition: color .2s;
    }
    .nav-links a:hover { color: var(--violet); }
    .nav-links a.nav-active { color: var(--violet); }
    .nav-cta {
      padding: 9px 22px;
      background: var(--violet); color: var(--white) !important;
      border-radius: 50px; font-size: .73rem; font-weight: 700;
      letter-spacing: .1em; text-transform: uppercase;
      transition: background .2s, transform .2s, box-shadow .2s !important;
      box-shadow: var(--shadow-sm);
    }
    .nav-cta:hover {
      background: var(--violet-dark) !important; color: var(--white) !important;
      transform: translateY(-1px); box-shadow: var(--shadow-md) !important;
    }
    .nav-mobile-btn {
      display: none; flex-direction: column; gap: 5px;
      cursor: pointer; padding: 4px;
    }
    .nav-mobile-btn span { width: 24px; height: 1.5px; background: var(--text-2); transition: .3s; display: block; }
    .nav-mobile-btn.open span:nth-child(1) { transform: rotate(45deg) translate(5px, 5px); }
    .nav-mobile-btn.open span:nth-child(2) { opacity: 0; }
    .nav-mobile-btn.open span:nth-child(3) { transform: rotate(-45deg) translate(5px, -5px); }

    /* ─── MOBILE MENU ─── */
    .mobile-nav {
      display: none; position: fixed; inset: 0;
      background: var(--white); z-index: 490;
      flex-direction: column; align-items: center; justify-content: center;
      gap: 24px; padding: 80px 6% 40px;
    }
    .mobile-nav.open { display: flex; animation: fadeIn .25s ease; }
    .mobile-nav a {
      font-family: var(--font-display); 
      font-size: clamp(2rem, 8vw, 3rem); color: var(--text-2);
      transition: color .2s;
    }
    .mobile-nav a:hover { color: var(--violet); }

    /* ─── HERO ─── */
    .hero {
      min-height: 100vh;
      display: grid; grid-template-columns: 1fr 1fr;
      position: relative; overflow: hidden;
      background: var(--white);
    }
    /* Decorative blobs */
    .hero::before {
      content: '';
      position: absolute; top: -20%; right: -10%;
      width: 60%; padding-bottom: 60%;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(107,63,160,.07) 0%, transparent 70%);
      pointer-events: none;
    }
    .hero::after {
      content: '';
      position: absolute; bottom: -10%; left: -5%;
      width: 40%; padding-bottom: 40%;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(107,63,160,.05) 0%, transparent 70%);
      pointer-events: none;
    }
    .hero-left {
      display: flex; flex-direction: column; justify-content: center;
      padding: 120px 6% 80px; position: relative; z-index: 2;
    }
    .hero-eyebrow {
      display: inline-flex; align-items: center; gap: 10px;
      padding: 7px 16px; background: var(--violet-light);
      border-radius: 50px; margin-bottom: 32px;
      opacity: 0; animation: fadeUp .7s var(--ease) .2s forwards;
      align-self: flex-start;
    }
    .hero-eyebrow-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--violet); flex-shrink: 0; }
    .hero-eyebrow-text {
      font-size: .7rem; font-weight: 700; letter-spacing: .18em;
      text-transform: uppercase; color: var(--violet);
    }
    .hero-name {
      font-family: var(--font-display);
      font-size: clamp(2.8rem, 6vw, 5.8rem);
      font-weight:500; line-height: 1.05; letter-spacing: -.01em;
      margin-bottom: 20px;
    }
    .hero-name em { color: var(--violet); }
    .hero-title {
      font-size: clamp(.9rem, 1.4vw, 1.05rem);
      font-weight:500; color: var(--text-2); line-height: 1.7;
      margin-bottom: 44px; max-width: 440px;
    }
    .hero-rv-word {
      display: inline-block; opacity: 0; transform: translateY(.45em);
      animation: heroWordIn .8s var(--ease) forwards;
      animation-delay: calc(.55s + var(--i) * 80ms);
    }
    @keyframes heroWordIn { to { opacity: 1; transform: translateY(0); } }
    .hero-actions {
      display: flex; gap: 14px; flex-wrap: wrap;
      opacity: 0; animation: fadeUp .8s var(--ease) .65s forwards;
    }
    .btn-primary {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 14px 28px; background: var(--violet); color: var(--white);
      border-radius: 50px; font-family: var(--font-ui);
      font-size: .8rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase;
      transition: background .2s, transform .25s var(--ease), box-shadow .25s;
      cursor: pointer; border: none; box-shadow: var(--shadow-md);
    }
    .btn-primary:hover {
      background: var(--violet-dark); transform: translateY(-2px);
      box-shadow: 0 16px 44px rgba(107,63,160,.35);
    }
    .btn-outline {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 14px 28px; border: 2px solid var(--border-2);
      color: var(--text-2); border-radius: 50px;
      font-family: var(--font-ui); font-size: .8rem; font-weight: 600;
      letter-spacing: .08em; text-transform: uppercase;
      transition: border-color .2s, color .2s, transform .25s var(--ease);
      cursor: pointer; background: transparent;
    }
    .btn-outline:hover { border-color: var(--violet); color: var(--violet); transform: translateY(-2px); }

    .hero-stats {
      display: flex; gap: 36px; flex-wrap: wrap;
      margin-top: 56px; padding-top: 36px;
      border-top: 1px solid var(--border);
      opacity: 0; animation: fadeUp .8s var(--ease) .8s forwards;
    }
    .hero-stat-val {
      font-family: var(--font-display); font-size: 2.6rem;
      font-weight:500; color: var(--violet); line-height: 1.15; display: block;
      
    }
    .hero-stat-lbl {
      font-size: .68rem; color: var(--text-3); margin-top: 8px;
      letter-spacing: .1em; text-transform: uppercase; font-weight: 600;
    }
    .hero-stat-val-sm { font-size: 1.3rem; white-space: nowrap; }
    .hero-stat-custom { min-width: 0; }
    .hero-right {
      position: relative; overflow: hidden;
      background: var(--off-white);
    }
    .hero-photo-wrap {
      position: absolute; inset: 0;
      opacity: 0; animation: heroPhotoReveal 2.4s var(--ease) .5s forwards;
    }
    .hero-photo-wrap img { width: 100%; height: 100%; object-fit: cover; object-position: top center;  }
    
    @keyframes heroPhotoReveal { 0% { opacity: 0; transform: scale(1.09); } 100% { opacity: 1; transform: scale(1); } }
    .hero-photo-overlay {
      position: absolute; inset: 0;
      background: linear-gradient(90deg, var(--white) 0%, transparent 25%);
    }
    .hero-photo-placeholder {
      width: 100%; height: 100%;
      display: flex; align-items: center; justify-content: center;
      background: var(--violet-mid); font-family: var(--font-display);
      font-size: 8rem; font-weight:500; color: var(--violet); opacity: .4;
      
    }
    .hero-scroll-hint {
      position: absolute; bottom: 32px; left: 6%;
      display: flex; align-items: center; gap: 12px;
      font-size: .68rem; letter-spacing: .16em; text-transform: uppercase;
      color: var(--text-3); font-weight: 600;
      opacity: 0; animation: fadeIn 1s ease 1.2s forwards;
    }
    .scroll-line {
      width: 1px; height: 36px;
      background: linear-gradient(to bottom, var(--violet), transparent);
      animation: scrollPulse 2s ease-in-out infinite;
    }
    @keyframes scrollPulse { 0%,100% { opacity:.4; transform:scaleY(1); } 50% { opacity:1; transform:scaleY(.6); } }
/* ========== WOW ANIMATIONS ========== */
@keyframes cardReveal { 0%{opacity:0;transform:translateY(40px) scale(.94)} 60%{transform:translateY(-5px) scale(1.01)} 100%{opacity:1;transform:none} }
@keyframes iconPop { 0%{transform:scale(0) rotate(-30deg)} 70%{transform:scale(1.15) rotate(5deg)} 100%{transform:scale(1) rotate(0)} }
@keyframes shimmerSlide { 0%{left:-100%} 100%{left:200%} }
@keyframes borderPulse { 0%,100%{border-color:rgba(var(--accent-rgb,109,40,217),.15)} 50%{border-color:rgba(var(--accent-rgb,109,40,217),.5)} }

    @keyframes fadeUp  { from { opacity:0; transform:translateY(28px); } to { opacity:1; transform:translateY(0); } }
    @keyframes fadeIn  { from { opacity:0; } to { opacity:1; } }

    /* ─── SECTIONS ─── */
    .section { padding: 100px 6%; position: relative; }
    .section-alt { background: var(--off-white); }
    .section-inner { max-width: 1200px; margin: 0 auto; }
    .section-tag { display: inline-flex; align-items: center; gap: 10px; margin-bottom: 18px; }
    .section-tag-line { width: 32px; height: 2px; background: var(--violet); border-radius: 2px; }
    .section-tag-text {
      font-size: .68rem; font-weight: 700; letter-spacing: .2em;
      text-transform: uppercase; color: var(--violet);
    }
    .section-title {
      font-family: var(--font-display);
      font-size: clamp(2rem, 5vw, 4rem);
      font-weight:500; line-height: 1.1; letter-spacing: -.01em; margin-bottom: 60px;
    }
    .section-title em { color: var(--violet); }

    /* ─── REVEAL (piloté par le scroll, pas par un chronomètre) ───
       --rp (reveal progress, 0→1) est recalculé en continu en JS selon la
       position réelle de l'élément à l'écran : le mouvement suit le scroll
       au pixel près. Impossible de le manquer, même en scrollant vite —
       plus on scrolle lentement, plus on voit le mouvement se dérouler. */
    body.js-on .reveal, body.js-on .reveal-left, body.js-on .reveal-right,
    body.js-on .reveal-scale, body.js-on .reveal-assemble {
      --rp: 0; opacity: var(--rp); will-change: transform, opacity;
    }
    body.js-on .reveal { transform: translateY(calc((1 - var(--rp)) * 42px)); }
    body.js-on .reveal-left  { transform: translateX(calc((1 - var(--rp)) * -54px)); }
    body.js-on .reveal-right { transform: translateX(calc((1 - var(--rp)) * 54px)); }
    body.js-on .reveal-scale { transform: scale(calc(.88 + var(--rp) * .12)); }
    /* reveal-delay-N : gardé comme marqueur pour décaler légèrement le
       déclenchement de chaque élément (lu par le JS de scroll ci-dessous). */

    /* Effet "assemblage" : chaque carte arrive d'un coin différent et converge
       vers sa place, au rythme exact du scroll — relief pour les grilles de cartes. */
    body.js-on .reveal-assemble.assemble-dir-1 { transform: translate(calc((1 - var(--rp)) * -62px), calc((1 - var(--rp)) * -42px)) rotate(calc((1 - var(--rp)) * -8deg)) scale(calc(.9 + var(--rp) * .1)); }
    body.js-on .reveal-assemble.assemble-dir-2 { transform: translate(calc((1 - var(--rp)) * 62px), calc((1 - var(--rp)) * -42px)) rotate(calc((1 - var(--rp)) * 8deg)) scale(calc(.9 + var(--rp) * .1)); }
    body.js-on .reveal-assemble.assemble-dir-3 { transform: translate(calc((1 - var(--rp)) * -52px), calc((1 - var(--rp)) * 52px)) rotate(calc((1 - var(--rp)) * 7deg)) scale(calc(.9 + var(--rp) * .1)); }
    body.js-on .reveal-assemble.assemble-dir-4 { transform: translate(calc((1 - var(--rp)) * 52px), calc((1 - var(--rp)) * 52px)) rotate(calc((1 - var(--rp)) * -7deg)) scale(calc(.9 + var(--rp) * .1)); }

    /* Photo "À propos" : sort du flou exactement au rythme du scroll (plus de durée fixe) */

    /* Texte "À propos" : cascade "machine à écrire" — déclenchée une fois le bloc engagé,
       garde un décalage entre les mots (effet toujours lisible, y compris en scroll rapide). */
    body.js-on .rv-text .rv-word {
      display: inline-block; opacity: 0; transform: translateY(.4em);
      transition: opacity .75s var(--ease), transform .75s var(--ease), filter .75s var(--ease);
      transition-delay: calc(var(--i) * 90ms);
    }
    body.js-on .reveal-right.visible .rv-word { opacity: 1; transform: translateY(0); }

    /* ─── CONSTELLATION COMPÉTENCES ─── */
    .skills-constellation-wrap {
      position: relative; width: 100%; max-width: 880px; margin: 0 auto;
    }
    #skillsCanvas {
      width: 100%; display: block;
      /* height défini en JS selon nb compétences */
    }
    .skills-center-node {
      position: absolute; top: 50%; left: 50%;
      transform: translate(-50%, -50%);
      pointer-events: none; z-index: 10;
    }
    .skills-center-node::before {
      content: ''; position: absolute; inset: -32px; border-radius: 50%;
      background: radial-gradient(circle, rgba(107,63,160,.22), rgba(107,63,160,0) 72%);
      animation: skillsAuraPulse 3.4s ease-in-out infinite; z-index: -1;
    }
    @keyframes skillsAuraPulse {
      0%, 100% { transform: scale(.82); opacity: .5; }
      50%      { transform: scale(1.18); opacity: 1; }
    }
    .skills-avatar {
      width: 160px; height: 160px; border-radius: 50%;
      border: 4px solid var(--violet); position: relative; z-index: 1;
      overflow: hidden; background: var(--violet-light);
      box-shadow: 0 0 0 10px rgba(107,63,160,.1), 0 0 0 22px rgba(107,63,160,.05), var(--shadow-lg);
    }
    .skills-avatar img { width: 100%; height: 100%; object-fit: cover; object-position: top; }
    .skills-avatar-initials {
      width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;
      font-family: var(--font-display); font-size: 3.4rem; color: var(--violet);
    }
    .skill-node {
      position: absolute; transform: translate(-50%,-50%);
      background: var(--white); border: 1.5px solid var(--violet-mid);
      border-radius: 24px; padding: 8px 18px;
      font-size: .78rem; font-weight: 600; color: var(--violet-dark);
      /* Texte toujours affiché en entier : retour à la ligne au lieu d'une coupure (…) */
      width: max-content; max-width: 190px;
      white-space: normal; text-align: center; line-height: 1.3;
      overflow-wrap: anywhere; cursor: default;
      box-shadow: var(--shadow-sm);
      transition: background .25s, border-color .25s, color .25s, transform .25s var(--ease), box-shadow .25s;
    }
    .skill-node:hover {
      background: var(--violet); color: var(--white);
      border-color: var(--violet); transform: translate(-50%,-50%) scale(1.1);
      box-shadow: var(--shadow-md);
    }
    /* Mobile fallback pills */
    .skills-pills-mobile { display: none; flex-wrap: wrap; gap: 8px; justify-content: center; padding: 8px 0; }
    .skill-pill-mob {
      display: inline-block; background: var(--white); border: 1.5px solid var(--violet-mid);
      border-radius: 50px; padding: 7px 16px; font-size: .78rem; font-weight: 600;
      color: var(--violet-dark); word-break: break-word; max-width: 100%;
    }
    /* Langues pills sous la constellation */
    .langs-row { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin-top: 32px; }
    .lang-chip {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 8px 18px; background: var(--violet-light);
      border: 1.5px solid var(--violet-mid); border-radius: 50px;
      font-size: .78rem; font-weight: 600; color: var(--violet);
      transition: background .2s, transform .2s var(--ease);
    }
    .lang-chip:hover { background: var(--violet-mid); transform: translateY(-2px); }
    .lang-chip-dot { width: 6px; height: 6px; border-radius: 50%; background: var(--violet-3); flex-shrink: 0; }

    /* ─── À PROPOS (bio) ─── */
    .about-grid { display: grid; grid-template-columns: 1fr 1.5fr; gap: 80px; align-items: center; }
    .about-photo { position: relative; }
    .about-photo-inner {
      aspect-ratio: 3/4; border-radius: var(--r-lg); overflow: hidden;
      background: var(--violet-light);
      box-shadow: var(--shadow-lg);
    }
    .about-photo-inner img { width: 100%; height: 100%; object-fit: cover; object-position: top; transition: transform .6s var(--ease); }
    .about-photo:hover .about-photo-inner img { transform: scale(1.04); }
    .about-photo-initials-wrap {
      width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;
      font-family: var(--font-display); font-size: 7rem; color: var(--violet); opacity: .35;
    }
    .about-badge {
      position: absolute; bottom: -16px; right: -16px;
      width: 100px; height: 100px; border-radius: 50%;
      background: var(--violet); color: var(--white);
      display: flex; flex-direction: column; align-items: center; justify-content: center;
      box-shadow: var(--shadow-md);
      animation: badgePulse 3s ease-in-out infinite;
    }
    @keyframes badgePulse { 0%,100% { box-shadow: 0 0 0 0 rgba(107,63,160,.4); } 50% { box-shadow: 0 0 0 12px rgba(107,63,160,.0); } }
    .about-badge strong { font-family: var(--font-display); font-size: 1.8rem; line-height: 1; }
    .about-badge span { font-size: .52rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; opacity: .8; margin-top: 3px; }
    .about-bio { font-size: 1.05rem; line-height: 1.9; color: var(--text-2); margin-bottom: 32px; }

    /* ─── POURQUOI MOI ─── */
    .why-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px; }
    .why-card {
      padding: 40px 32px; border: 1.5px solid var(--border); border-radius: var(--r-lg);
      background: var(--white); position: relative; overflow: hidden;
      box-shadow: var(--shadow-sm);
      transition: border-color .3s, transform .35s var(--ease), box-shadow .3s;
    }
    .why-card::before {
      content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px;
      background: linear-gradient(90deg, var(--violet), var(--violet-3));
      transform: scaleX(0); transform-origin: left; transition: transform .4s var(--ease);
    }
    .why-card:hover { border-color: var(--violet-mid); transform: translateY(-6px) scale(1.02); box-shadow: 0 20px 60px rgba(139,92,246,.2); }
    .why-card::after { content:''; position:absolute; top:0; left:-100%; width:60%; height:100%; background:linear-gradient(90deg,transparent,rgba(255,255,255,.12),transparent); transform:skewX(-20deg); pointer-events:none; }
    .why-card:hover::after { animation:shimmerSlide .7s ease forwards; }
    .why-card.reveal.visible { animation: cardReveal .7s cubic-bezier(.22,1,.36,1) both; }
    .why-card:hover::before { transform: scaleX(1); }
    @keyframes why-glow { 0%,100%{box-shadow:0 0 0 0 rgba(139,92,246,0)} 50%{box-shadow:0 0 24px 4px rgba(139,92,246,.15)} }
    .why-card.reveal.visible { animation: why-glow .7s ease .3s 1; }
    .why-num {
      width: 50px; height: 50px; border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      font-family: var(--font-mono); font-size: 1.05rem; font-weight: 700;
      color: var(--violet-dark); background: var(--violet-light);
      border: 1.5px solid var(--violet-mid); margin-bottom: 22px; letter-spacing: 0;
      transition: background .3s, transform .3s var(--ease);
    }
    .why-card:hover .why-num { background: var(--violet-mid); transform: rotate(-8deg) scale(1.08); }
    .why-icon {
      width: 46px; height: 46px; border-radius: var(--r-sm);
      background: var(--violet-light); display: flex; align-items: center;
      justify-content: center; margin-bottom: 18px;
      font-size: 1.3rem; transition: background .3s, transform .3s var(--ease);
    }
    .why-card:hover .why-icon { background: var(--violet-mid); transform: rotate(-8deg) scale(1.1); }
    .why-card-title { font-family: var(--font-display); font-size: 1.45rem; font-weight: 700; margin-bottom: 14px; letter-spacing: -.02em; line-height: 1.25; background: linear-gradient(135deg, var(--text), var(--violet)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
    .why-card-desc { font-size: 1rem; color: var(--text-2); line-height: 1.8; }

    /* ─── TIMELINE ─── */
    .timeline-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 60px; }
    .timeline-col-title {
      font-size: .72rem; font-weight: 700; letter-spacing: .18em;
      text-transform: uppercase; color: var(--violet);
      margin-bottom: 32px; display: flex; align-items: center; gap: 12px;
    }
    .timeline-col-icon {
      width: 36px; height: 36px; border-radius: var(--r-sm);
      background: var(--violet-light); display: flex; align-items: center; justify-content: center; flex-shrink: 0;
    }
    .timeline-col-icon svg { stroke: var(--violet); }
    .timeline { position: relative; padding-left: 26px; }
    .timeline::before {
      content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 2px;
      background: linear-gradient(to bottom, var(--violet), var(--violet-mid), transparent);
      border-radius: 2px;
    }
    .timeline-item { position: relative; margin-bottom: 32px; }
    body.js-on .timeline-item {
      opacity: 0; transform: translateX(-16px);
      transition: opacity .6s var(--ease), transform .6s var(--ease);
    }
    body.js-on .timeline-item.tl-visible { opacity: 1; transform: translateX(0); }
    .timeline-dot {
      position: absolute; left: -30px; top: 5px;
      width: 9px; height: 9px; border-radius: 50%;
      background: var(--violet); border: 2px solid var(--white);
      box-shadow: 0 0 0 3px rgba(107,63,160,.2);
      transition: box-shadow .3s;
    }
    .timeline-item:hover .timeline-dot { box-shadow: 0 0 0 6px rgba(107,63,160,.15); }
    .timeline-period { font-family: var(--font-mono); font-size: .65rem; color: var(--violet); letter-spacing: .1em; margin-bottom: 6px; }
    .timeline-title { font-size: 1rem; font-weight: 700; margin-bottom: 4px; }
    .timeline-sub { font-size: .82rem; color: var(--text-2); }
    .timeline-diplome {
      margin-top: 10px; border-radius: 6px; overflow: hidden;
      max-width: 160px; border: 1px solid var(--border);
      display: block;
    }
    .timeline-diplome img { width: 100%; display: block; }
    .timeline-diplome-ph {
      margin-top: 10px; width: 150px; height: 100px; border-radius: 6px;
      border: 1px dashed var(--border); background: var(--violet-light);
      display: flex; align-items: center; justify-content: center;
    }
    .timeline-diplome-ph svg { width: 26px; height: 26px; stroke: var(--violet); }
    .timeline-badge {
      display: inline-flex; margin-top: 8px; padding: 4px 12px;
      background: var(--violet-light); border: 1px solid var(--violet-mid);
      border-radius: 50px; font-size: .68rem; color: var(--violet); font-weight: 600;
    }

    /* ─── TRAVAUX — Chaque projet est une carte horizontale encadrée ─── */
    .proj-editorial { display: flex; flex-direction: column; gap: 32px; }
    .proj-ed-row {
      display: grid; grid-template-columns: 1.15fr 1fr; gap: 40px;
      align-items: stretch; padding: 32px; position: relative;
      border: 1.5px solid var(--violet-mid); border-radius: var(--r-lg);
      background: var(--white); box-shadow: var(--shadow-sm);
      transition: border-color .3s, box-shadow .3s;
    }
    .proj-ed-row:hover { border-color: var(--violet); box-shadow: var(--shadow-md); }
    .proj-ed-row.flip { grid-template-columns: 1fr 1.15fr; }
    .proj-ed-row.flip .proj-ed-media { order: 2; }
    .proj-ed-row.flip .proj-ed-content { order: 1; }
    .proj-ed-index {
      position: absolute; top: 14px; font-family: var(--font-display);
      font-size: 1.7rem; font-weight:700; color: var(--violet-mid);
      line-height: 1; z-index: 2; user-select: none; pointer-events: none;
    }
    .proj-ed-row:not(.flip) .proj-ed-index { left: 18px; }
    .proj-ed-row.flip .proj-ed-index { right: 18px; text-align: right; }
    .proj-ed-media {
      position: relative; z-index: 1; border-radius: var(--r); overflow: hidden;
      box-shadow: var(--shadow-sm); transition: box-shadow .35s;
    }
    .proj-ed-content { position: relative; z-index: 1; display: flex; flex-direction: column; }
    .proj-ed-eyebrow {
      font-family: var(--font-mono); font-size: .68rem; letter-spacing: .14em;
      text-transform: uppercase; color: var(--violet); font-weight: 700;
      margin-bottom: 16px; display: flex; align-items: center; gap: 10px;
    }
    .proj-ed-eyebrow::before { content: ''; width: 28px; height: 1.5px; background: var(--violet); }
    .proj-ed-title { font-family: var(--font-display); font-size: clamp(1.4rem,2.4vw,1.9rem); line-height: 1.25; margin-bottom: 16px; }
    /* Description complète, à hauteur fixe : on défile DEDANS au lieu d'agrandir la carte */
    .proj-ed-desc {
      font-size: .92rem; color: var(--text-2); line-height: 1.75; margin-bottom: 20px;
      max-height: 150px; overflow-y: auto; padding-right: 10px;
      scrollbar-width: thin; scrollbar-color: var(--violet-mid) transparent;
    }
    .proj-ed-desc::-webkit-scrollbar { width: 5px; }
    .proj-ed-desc::-webkit-scrollbar-track { background: transparent; }
    .proj-ed-desc::-webkit-scrollbar-thumb { background: var(--violet-mid); border-radius: 3px; }
    .proj-ed-desc::-webkit-scrollbar-thumb:hover { background: var(--violet); }
    .proj-ed-links { display: flex; gap: 10px; flex-wrap: wrap; margin-top: auto; }

    @media (max-width: 900px) {
      .proj-ed-row, .proj-ed-row.flip { grid-template-columns: 1fr; gap: 20px; padding: 24px; }
      .proj-ed-row.flip .proj-ed-media, .proj-ed-row .proj-ed-media { order: 0; }
      .proj-ed-row.flip .proj-ed-content, .proj-ed-row .proj-ed-content { order: 1; }
      .proj-ed-index { position: static; text-align: left !important; margin-bottom: 4px; }
    }

    /* Galerie interne (réutilisée dans la carte projet) */
    .proj-gallery { position: relative; aspect-ratio: 4/3; overflow: hidden; background: var(--off-white); }
    .proj-slides { position:absolute;inset:0; display: flex; transition: transform .4s var(--ease); }
    .proj-slide { min-width: 100%; flex-shrink: 0; height: 100%; }
    .proj-slide img { width: 100%; height: 100%; object-fit: cover; }
    .proj-placeholder { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; }
    .proj-placeholder-emoji { font-size: 3rem; opacity: .25; }
    .proj-mini-btn {
      position: absolute; top: 50%; transform: translateY(-50%);
      width: 30px; height: 30px; border-radius: 50%;
      background: rgba(255,255,255,.85); border: 1px solid var(--border);
      display: flex; align-items: center; justify-content: center;
      cursor: pointer; transition: background .2s; z-index: 4;
    }
    .proj-mini-btn:hover { background: var(--violet); color: var(--white); }
    .proj-mini-btn svg { width: 12px; height: 12px; stroke: currentColor; fill: none; stroke-width: 2.5; }
    .proj-mini-btn.prev { left: 8px; }
    .proj-mini-btn.next { right: 8px; }
    .proj-mini-dots { position: absolute; bottom: 8px; left: 50%; transform: translateX(-50%); display: flex; gap: 4px; }
    .proj-mini-dot { width: 5px; height: 5px; border-radius: 50%; background: rgba(255,255,255,.5); cursor: pointer; transition: background .2s; }
    .proj-mini-dot.active { background: var(--violet); }
    .proj-overlay { position: absolute; inset: 0; background: linear-gradient(to top, rgba(10,8,6,.4) 0%, transparent 50%); }

    .proj-links { display: flex; gap: 8px; flex-wrap: wrap; }
    .proj-link {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 7px 16px; border-radius: 50px; font-family: var(--font-ui);
      font-size: .73rem; font-weight: 700; letter-spacing: .06em;
      text-transform: uppercase; transition: .2s; cursor: pointer; border: none;
    }
    .proj-link-primary { background: var(--violet); color: var(--white); }
    .proj-link-primary:hover { background: var(--violet-dark); box-shadow: var(--shadow-sm); }
    .proj-link-secondary { border: 1.5px solid var(--border-2); color: var(--text-2); background: transparent; }
    .proj-link-secondary:hover { border-color: var(--violet); color: var(--violet); }
    .proj-link-video {
      border: 1.5px solid rgba(224,123,58,.4); color: var(--accent);
      background: var(--accent-light);
    }
    .proj-link-video:hover { background: rgba(224,123,58,.18); border-color: var(--accent); box-shadow: 0 6px 20px rgba(224,123,58,.2); }

    /* ─── SERVICES ─── */
    .services-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px; }
    .service-card {
      padding: 40px 32px; border: 1.5px solid var(--violet-mid); border-radius: var(--r-lg);
      background: linear-gradient(160deg, var(--white) 60%, var(--violet-light) 140%);
      position: relative; overflow: hidden;
      box-shadow: var(--shadow-sm);
      transition: border-color .3s, transform .35s var(--ease), box-shadow .3s;
    }
    .service-card::before {
      content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px;
      background: linear-gradient(90deg, var(--violet), var(--violet-3));
      transform: scaleX(0); transform-origin: left; transition: transform .4s var(--ease);
    }
    .service-card:hover { border-color: var(--violet); transform: translateY(-6px) scale(1.02); box-shadow: 0 20px 60px rgba(139,92,246,.2); }
    .service-card::after { content:''; position:absolute; top:0; left:-100%; width:60%; height:100%; background:linear-gradient(90deg,transparent,rgba(255,255,255,.12),transparent); transform:skewX(-20deg); pointer-events:none; }
    .service-card:hover::after { animation:shimmerSlide .7s ease forwards; }
    .service-card.reveal.visible { animation: cardReveal .7s cubic-bezier(.22,1,.36,1) both; }
    .service-card:hover::before { transform: scaleX(1); }
    .service-num {
      width: 50px; height: 50px; border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      font-family: var(--font-mono); font-size: 1.05rem; font-weight: 700;
      color: var(--violet-dark); background: var(--violet-light);
      border: 1.5px solid var(--violet-mid); margin-bottom: 22px; letter-spacing: 0;
      transition: background .3s, transform .3s var(--ease);
    }
    .service-card:hover .service-num { background: var(--violet-mid); transform: rotate(-8deg) scale(1.08); }
    .service-icon {
      width: 46px; height: 46px; border-radius: var(--r-sm);
      background: var(--violet-light); display: flex; align-items: center;
      justify-content: center; margin-bottom: 18px;
      font-size: 1.3rem; transition: background .3s, transform .3s var(--ease);
    }
    .service-card:hover .service-icon { background: var(--violet-mid); transform: rotate(-8deg) scale(1.1); }
    .service-title { font-family: var(--font-display); font-size: 1.45rem; font-weight: 700; margin-bottom: 14px; letter-spacing: -.02em; line-height: 1.25; background: linear-gradient(135deg, var(--text), var(--violet)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
    .service-desc { font-size: 1rem; color: var(--text-2); line-height: 1.8; }

    /* ─── FORMATIONS PROPOSÉES ─── */
    .courses-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 22px; }
    .course-card {
      border: 1.5px solid var(--violet-mid); border-radius: var(--r-lg); overflow: hidden;
      background: var(--white); transition: border-color .3s, transform .35s var(--ease), box-shadow .3s;
    }
    .course-card:hover { border-color: var(--violet); transform: translateY(-4px); box-shadow: var(--shadow-md); }
    .course-header {
      padding: 28px 24px 22px; border-bottom: 1px solid var(--border);
      background: linear-gradient(135deg, var(--violet-light), var(--white));
    }
    .course-title { font-family: var(--font-display); font-size: 1.25rem; margin-bottom: 8px; }
    .course-desc { font-size: .82rem; color: var(--text-2); line-height: 1.65; }
    .course-footer { padding: 20px 24px; display: flex; align-items: center; justify-content: space-between; }
    .course-price { font-family: var(--font-display); font-size: 1.6rem; color: var(--violet); }
    .course-btn {
      padding: 10px 22px; background: var(--violet); color: var(--white);
      border-radius: 50px; font-size: .75rem; font-weight: 700; font-family: var(--font-ui);
      letter-spacing: .08em; text-transform: uppercase; border: none; cursor: pointer;
      transition: background .2s, box-shadow .2s, transform .2s var(--ease);
    }
    .course-btn:hover { background: var(--violet-dark); box-shadow: var(--shadow-md); transform: translateY(-1px); }
    .course-img { width:100%; aspect-ratio:16/9; object-fit:cover; display:block; }
    .course-img-ph { width:100%; aspect-ratio:16/9; background:linear-gradient(135deg,var(--violet-light),var(--white)); display:flex; align-items:center; justify-content:center; }
    .course-img-ph svg { width:36px; height:36px; opacity:.25; }

    /* ─── TÉMOIGNAGES ─── */
    .testi-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 24px; margin-top: 8px; }
    .testi-card {
      background: var(--white); border: 1.5px solid var(--violet-mid); border-radius: var(--r);
      padding: 28px 26px; display: flex; flex-direction: column; gap: 14px;
      transition: transform .3s var(--ease), box-shadow .3s var(--ease), border-color .3s;
    }
    .testi-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-md); border-color: var(--violet); }
    .testi-stars { display: flex; gap: 3px; }
    .testi-star { width: 15px; height: 15px; fill: var(--accent); }
    .testi-text { font-size: .92rem; line-height: 1.7; color: var(--text); flex: 1; }
    .testi-video-btn {
      display: inline-flex; align-items: center; gap: 6px; align-self: flex-start;
      padding: 7px 14px; border-radius: 50px; font-family: var(--font-ui);
      font-size: .68rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase;
      border: 1.5px solid rgba(224,123,58,.4); color: var(--accent); background: var(--accent-light);
      cursor: pointer; transition: .2s; margin-top: -4px;
    }
    .testi-video-btn:hover { background: rgba(224,123,58,.18); border-color: var(--accent); box-shadow: 0 6px 20px rgba(224,123,58,.2); }
    .testi-media { position: relative; width: 100%; aspect-ratio: 16/10; border-radius: var(--r); overflow: hidden; cursor: pointer; background: var(--violet-light); border: none; padding: 0; display: block; }
    .testi-media img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .testi-media-ph { width: 100%; height: 100%; background: linear-gradient(135deg, var(--violet-light), var(--violet-mid)); display: flex; align-items: center; justify-content: center; font-family: var(--font-display); font-size: 1.4rem; color: var(--violet); }
    .testi-play { position: absolute; inset: 0; margin: auto; width: 44px; height: 44px; border-radius: 50%; background: rgba(0,0,0,.5); display: flex; align-items: center; justify-content: center; color: #fff; transition: .2s; }
    .testi-media:hover .testi-play { background: var(--accent); }
    .testi-author { display: flex; align-items: center; gap: 12px; margin-top: 4px; }
    .testi-avatar { width: 42px; height: 42px; border-radius: 50%; object-fit: cover; flex-shrink: 0; }
    .testi-avatar-ph {
      display: flex; align-items: center; justify-content: center;
      background: var(--violet-light); color: var(--violet); font-family: var(--font-display);
      font-size: 1.1rem;
    }
    body.js-on .testi-avatar, body.js-on .testi-avatar-ph { opacity: 0; }
    body.js-on .reveal.visible .testi-avatar,
    body.js-on .reveal.visible .testi-avatar-ph { animation: testiAvatarGlow 1s var(--ease) .35s forwards; }
    @keyframes testiAvatarGlow {
      0%   { opacity: 0; filter: brightness(.4) saturate(.6); transform: scale(.92); }
      60%  { opacity: 1; filter: brightness(1.15) saturate(1.05); }
      100% { opacity: 1; filter: brightness(1) saturate(1); transform: scale(1); }
    }
    .testi-name { font-size: .86rem; font-weight: 700; color: var(--text); }

    /* ─── FAQ ─── */
    .faq-list { max-width: 760px; margin-top: 8px; display: flex; flex-direction: column; gap: 12px; }
    .faq-item {
      background: var(--white); border: 1px solid var(--border); border-radius: var(--r-sm);
      padding: 0; overflow: hidden; transition: border-color .2s;
    }
    .faq-item[open] { border-color: var(--violet-mid); }
    .faq-q {
      cursor: pointer; list-style: none; padding: 18px 22px; font-size: .92rem; font-weight: 700;
      color: var(--text); display: flex; align-items: center; justify-content: space-between; gap: 16px;
    }
    .faq-q::-webkit-details-marker { display: none; }
    .faq-toggle {
      flex-shrink: 0; width: 24px; height: 24px; border-radius: 50%; background: var(--violet-light);
      color: var(--violet); display: flex; align-items: center; justify-content: center;
      transition: transform .25s var(--ease), background .2s;
    }
    .faq-item[open] .faq-toggle { transform: rotate(180deg); background: var(--violet); color: var(--white); }
    .faq-a { padding: 0 22px 20px; font-size: .87rem; line-height: 1.7; color: var(--text); opacity: .85; }

    /* ─── CONTACT ─── */
    .contact-grid { display: grid; grid-template-columns: 1fr 1.4fr; gap: 60px; align-items: start; }
    .contact-info-title {
      font-family: var(--font-display);
      font-size: 2.2rem; font-weight:500; 
      line-height: 1.2; margin-bottom: 28px; color: var(--text);
    }
    .contact-info-title em { color: var(--violet); }
    .contact-items { display: flex; flex-direction: column; gap: 12px; }
    .contact-item {
      display: flex; align-items: center; gap: 14px;
      padding: 14px 18px; border: 1.5px solid var(--border);
      border-radius: var(--r-sm); background: var(--white);
      transition: border-color .3s, background .3s, transform .3s var(--ease), box-shadow .3s;
      position: relative; overflow: hidden;
    }
    .contact-item.is-link { cursor: pointer; }
    .contact-item.is-link::after {
      content: '→'; position: absolute; right: 16px; top: 50%; transform: translateY(-50%) translateX(8px);
      font-size: .85rem; color: var(--violet); opacity: 0;
      transition: opacity .25s, transform .25s var(--ease);
    }
    .contact-item.is-link:hover::after { opacity: 1; transform: translateY(-50%) translateX(0); }
    .contact-item.is-link:hover {
      border-color: var(--violet-mid); background: var(--violet-light);
      transform: translateX(4px); box-shadow: var(--shadow-sm);
    }
    .contact-icon {
      width: 36px; height: 36px; border-radius: var(--r-sm);
      background: var(--violet-light); display: flex; align-items: center; justify-content: center;
      flex-shrink: 0; transition: background .3s;
    }
    .contact-item.is-link:hover .contact-icon { background: var(--violet-mid); }
    .contact-icon svg { width: 16px; height: 16px; stroke: var(--violet); fill: none; }
    .contact-label { font-size: .65rem; color: var(--text-3); letter-spacing: .12em; text-transform: uppercase; margin-bottom: 2px; font-weight: 700; }
    .contact-value { font-size: .9rem; font-weight: 600; }
    .contact-social { display: flex; gap: 10px; margin-top: 24px; flex-wrap: wrap; }
    .social-btn {
      width: 44px; height: 44px; border-radius: 50%;
      border: 1.5px solid var(--border-2); background: var(--white);
      color: var(--text-2); display: flex; align-items: center; justify-content: center;
      transition: border-color .3s, background .3s, color .3s, transform .3s var(--ease), box-shadow .3s;
    }
    .social-btn:hover {
      border-color: var(--violet); background: var(--violet); color: var(--white);
      transform: translateY(-3px) scale(1.08); box-shadow: var(--shadow-md);
    }
    .social-btn svg { width: 16px; height: 16px; stroke: currentColor; fill: none; }
    .contact-box {
      background: var(--off-white); border: 1.5px solid var(--border);
      border-radius: var(--r-lg); padding: 36px;
    }
    .contact-box-quote {
      font-family: var(--font-display); 
      font-size: 1.55rem; font-weight:500; line-height: 1.45;
      color: var(--text-2); margin-bottom: 28px;
    }
    .contact-box-quote::before { content: '\201C'; color: var(--violet); margin-right: 4px; }
    .contact-box-quote::after  { content: '\201D'; color: var(--violet); margin-left: 4px; }
    .contact-box-actions { display: flex; flex-direction: row; flex-wrap: wrap; gap: 12px; }
    .contact-box-actions .btn-primary,
    .contact-box-actions .btn-outline { align-self: flex-start; }
    .contact-box-col { margin-top: 66px; }

    /* ─── VIDEO MODAL ─── */
    .video-modal {
      display: none; position: fixed; inset: 0;
      background: rgba(10,8,6,.96);
      z-index: 9200; align-items: center; justify-content: center;
      padding: 16px;
    }
    .video-modal.open { display: flex; animation: fadeIn .25s ease; }
    .video-modal-inner { position: relative; width: 100%; max-width: 960px; }
    .video-modal-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; gap: 12px; }
    .video-modal-head-title { font-family: var(--font-display); font-size: 1.1rem; color: rgba(255,255,255,.7); flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .video-modal-close {
      width: 38px; height: 38px; border-radius: 50%;
      background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.15);
      color: #fff; display: flex; align-items: center; justify-content: center;
      cursor: pointer; font-size: 1rem; transition: background .2s, color .2s;
    }
    .video-modal-close:hover { background: var(--violet); color: #fff; }
    .video-player-wrap {
      position: relative; aspect-ratio: 16/9;
      border-radius: var(--r); overflow: hidden; background: #000;
      border: 1px solid rgba(107,63,160,.3);
      box-shadow: 0 0 60px rgba(107,63,160,.25);
    }
    .video-player-wrap iframe, .video-player-wrap video {
      position: absolute; inset: 0; width: 100%; height: 100%; border: none;
    }
    .video-player-wrap video { object-fit: contain; background: #000; }
    .vm-nav-btn {
      position: absolute; top: 50%; transform: translateY(-50%);
      width: 40px; height: 40px; border-radius: 50%;
      background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.15);
      color: #fff; display: flex; align-items: center; justify-content: center;
      cursor: pointer; transition: background .2s; z-index: 10;
    }
    .vm-nav-btn:hover { background: var(--violet); border-color: var(--violet); }
    .vm-nav-btn.vm-prev { left: -56px; }
    .vm-nav-btn.vm-next { right: -56px; }
    .vm-nav-btn svg { width: 17px; height: 17px; stroke: currentColor; fill: none; stroke-width: 2; }
    .vm-nav-btn:disabled { opacity: .3; pointer-events: none; }
    /* Contrôles vidéo directe */
    .video-controls { display: flex; align-items: center; gap: 10px; margin-top: 12px; padding: 10px 14px; background: rgba(255,255,255,.05); border: 1px solid rgba(255,255,255,.1); border-radius: var(--r-sm); }
    .video-controls.hidden { display: none; }
    .vc-btn { width: 32px; height: 32px; border-radius: 50%; background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.12); color: rgba(255,255,255,.8); display: flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0; transition: background .2s; }
    .vc-btn:hover { background: var(--violet); color: #fff; border-color: var(--violet); }
    .vc-btn svg { width: 13px; height: 13px; stroke: currentColor; fill: none; stroke-width: 2; pointer-events: none; }
    .vc-progress { flex: 1; height: 4px; background: rgba(255,255,255,.15); border-radius: 4px; cursor: pointer; min-width: 40px; }
    .vc-progress-fill { height: 100%; background: linear-gradient(90deg, var(--violet), var(--violet-3)); border-radius: 4px; width: 0%; transition: width .1s linear; }
    .vc-time { font-family: var(--font-mono); font-size: .65rem; color: rgba(255,255,255,.45); white-space: nowrap; }
    .vc-vol { display: flex; align-items: center; gap: 6px; }
    .vc-vol-slider { width: 64px; height: 3px; -webkit-appearance: none; appearance: none; background: rgba(255,255,255,.2); border-radius: 3px; cursor: pointer; outline: none; }
    .vc-vol-slider::-webkit-slider-thumb { -webkit-appearance: none; width: 12px; height: 12px; border-radius: 50%; background: var(--violet); cursor: pointer; }
    .vc-fullscreen { margin-left: auto; }

    /* ─── LIVE PREVIEW MODAL (site externe : projet / formation, en popup plein écran) ─── */
    .live-modal {
      display: none; position: fixed; inset: 0;
      background: rgba(10,8,6,.92);
      z-index: 9300; flex-direction: column;
    }
    .live-modal.open { display: flex; animation: fadeIn .25s ease; }
    .live-modal-head {
      display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
      padding: 12px 18px; background: var(--white); border-bottom: 1px solid var(--border);
      flex-shrink: 0;
    }
    .live-modal-title { font-family: var(--font-display); font-size: 1rem; color: var(--text); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 45%; }
    .live-modal-hint { font-size: .72rem; color: var(--text-3); margin-right: auto; }
    .live-modal-tab-btn {
      display: inline-flex; align-items: center; gap: 7px; height: 36px; padding: 0 18px;
      border-radius: 20px; border: none; background: var(--violet); color: #fff;
      font-size: .78rem; font-weight: 700; letter-spacing: .02em; cursor: pointer;
      transition: .2s; white-space: nowrap; box-shadow: var(--shadow-sm);
    }
    .live-modal-tab-btn:hover { background: var(--violet-dark); transform: translateY(-1px); box-shadow: var(--shadow-md); }
    .live-modal-tab-btn svg { width: 13px; height: 13px; flex-shrink: 0; }
    .live-modal-close {
      width: 36px; height: 36px; border-radius: 50%; border: 1px solid var(--border);
      background: var(--off-white); color: var(--text-2); display: flex; align-items: center;
      justify-content: center; cursor: pointer; transition: .2s; font-size: 1rem; flex-shrink: 0;
    }
    .live-modal-close:hover { background: var(--violet-light); color: var(--violet-dark); }
    .live-modal-frame-wrap { position: relative; flex: 1; background: #fff; min-height: 0; }
    .live-modal-frame-wrap iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: none; }
    .live-modal-loader {
      position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center;
      justify-content: center; gap: 14px; background: var(--off-white); z-index: 1; transition: opacity .3s;
    }
    .live-modal-loader span {
      width: 34px; height: 34px; border: 3px solid var(--violet-mid); border-top-color: var(--violet);
      border-radius: 50%; animation: lmSpin .8s linear infinite;
    }
    .live-modal-loader em { font-style: normal; font-size: .78rem; color: var(--text-3); }
    .live-modal-loader.hide { opacity: 0; pointer-events: none; }
    @keyframes lmSpin { to { transform: rotate(360deg); } }
    @media (max-width: 640px) {
      .live-modal-hint { display: none; }
      .live-modal-title { max-width: 100%; }
    }

    /* ─── LIGHTBOX ─── */
    .lightbox { display: none; position: fixed; inset: 0; background: rgba(10,8,6,.96); z-index: 9000; align-items: center; justify-content: center; padding: 20px; }
    .lightbox.open { display: flex; animation: fadeIn .25s ease; }
    .lightbox-content { position: relative; max-width: 1000px; width: 100%; }
    .lightbox-img-wrap { border-radius: var(--r); overflow: hidden; max-height: 80vh; display: flex; align-items: center; justify-content: center; background: #111; }
    .lightbox-img-wrap img { max-height: 80vh; object-fit: contain; width: 100%; }
    .lightbox-close { position: absolute; top: -44px; right: 0; width: 36px; height: 36px; border-radius: 50%; background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.15); color: #fff; display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 1.1rem; transition: background .2s; }
    .lightbox-close:hover { background: var(--violet); }
    .lightbox-nav { position: absolute; top: 50%; transform: translateY(-50%); width: 42px; height: 42px; border-radius: 50%; background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.15); color: #fff; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: background .2s; }
    .lightbox-nav:hover { background: var(--violet); }
    .lightbox-nav.prev { left: -54px; }
    .lightbox-nav.next { right: -54px; }
    .lightbox-counter { text-align: center; margin-top: 12px; font-size: .73rem; color: rgba(255,255,255,.35); font-family: var(--font-mono); }

    /* ─── FOOTER ─── */
    .footer { padding: 0; border-top: 1px solid var(--border); background: var(--off-white); }
    .footer-inner { max-width: 1200px; margin: 0 auto; padding: clamp(48px,7vw,72px) 6% 36px; }
    .footer-cta-row { display: flex; align-items: center; justify-content: space-between; gap: 20px; flex-wrap: wrap; padding-bottom: clamp(28px,4vw,40px); border-bottom: 1px solid var(--border); margin-bottom: clamp(28px,4vw,40px); }
    .footer-cta-title { font-family: var(--font-display); font-size: clamp(1.5rem,3.4vw,2.1rem); font-weight:500; color: var(--text); }
    .footer-cta-title em { color: var(--violet); font-style: normal; }
    .footer-grid { display: grid; grid-template-columns: 1.4fr 1fr 1fr; gap: clamp(28px,4vw,48px); margin-bottom: clamp(28px,4vw,40px); text-align: left; }
    .footer-logo { font-family: var(--font-display); font-size: 1.6rem; color: var(--text); margin-bottom: 14px; }
    .footer-logo em { color: var(--violet); font-style: normal; }
    .footer-about { font-size: .84rem; color: var(--text-3); line-height: 1.7; margin-bottom: 16px; max-width: 320px; }
    .footer-socials { display: flex; gap: 9px; }
    .footer-social { display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: var(--r-sm); background: var(--violet-light); border: 1px solid var(--violet-mid); color: var(--violet-dark); transition: .2s; }
    .footer-social svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 2; }
    .footer-social:hover { background: var(--violet); border-color: var(--violet); color: var(--white); }
    .footer-col-title { font-family: var(--font-ui); font-size: .7rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: var(--violet); margin-bottom: 16px; }
    .footer-links { display: flex; flex-direction: column; gap: 11px; }
    .footer-links a { font-size: .85rem; color: var(--text-2); transition: .2s; }
    .footer-links a:hover { color: var(--violet); }
    .footer-contact-item { display: flex; align-items: center; gap: 9px; font-size: .83rem; color: var(--text-2); margin-bottom: 13px; line-height: 1.4; }
    .footer-contact-item svg { width: 15px; height: 15px; flex-shrink: 0; fill: none; stroke: var(--violet); stroke-width: 2; }
    .footer-bottom { display: flex; align-items: center; justify-content: center; gap: 24px; flex-wrap: wrap; padding-top: 20px; border-top: 1px solid var(--border); }
    .footer-copy { font-size: .73rem; color: var(--text-3); font-weight: 600; }
    .footer-powered { font-size: .7rem; color: var(--text-3); }
    .footer-powered-link { font-family: var(--font-display); font-style: italic; font-size: .95rem; font-weight: 700; color: var(--violet); letter-spacing: .01em; text-decoration: none; transition: color .2s; }
    .footer-powered-link:hover { color: var(--violet-dark); text-decoration: underline; text-underline-offset: 3px; }
    @media (max-width: 900px) { .footer-grid { grid-template-columns: 1fr 1fr; } }
    @media (max-width: 600px) {
      .footer-grid { grid-template-columns: repeat(3,1fr); gap: 12px; text-align: left; margin-bottom: 24px; }
      .footer-cta-row { flex-direction: column; text-align: center; }
      .footer-logo { font-size: 1rem; margin-bottom: 8px; }
      .footer-about { font-size: .68rem; line-height: 1.5; margin-bottom: 10px; max-width: none; }
      .footer-socials { gap: 6px; }
      .footer-social { width: 26px; height: 26px; }
      .footer-social svg { width: 12px; height: 12px; }
      .footer-col-title { font-size: .6rem; margin-bottom: 10px; }
      .footer-links { gap: 8px; }
      .footer-links a { font-size: .72rem; }
      .footer-contact-item { font-size: .66rem; gap: 5px; margin-bottom: 8px; word-break: break-word; }
      .footer-contact-item svg { width: 12px; height: 12px; }
    }

    /* ─── RESPONSIVE ─── */
    @media (max-width: 1100px) {
      .vm-nav-btn.vm-prev, .vm-nav-btn.vm-next { display: none; }
    }
    @media (max-width: 1024px) {
      .hero { grid-template-columns: 1fr; min-height: auto; }
      .hero-right { height: 420px; order: -1; }
      .hero-photo-wrap img { object-fit: cover; object-position: top center; }
      .hero-left { padding: 80px 5% 60px; }
      .hero-photo-overlay { background: linear-gradient(to top, var(--white) 0%, transparent 40%); }
      .about-grid { grid-template-columns: 1fr; gap: 40px; }
      .about-photo { max-width: 340px; margin: 0 auto; }
      .timeline-grid { grid-template-columns: 1fr; gap: 40px; }
      .contact-grid { grid-template-columns: 1fr; gap: 40px; }
      .contact-box-col { margin-top: 0; }
    }
    /* Bascule vers le menu hamburger dès que les liens risquent de déborder
       sur le logo (jusqu'à 9 liens + bouton Contact ne tiennent pas sur un
       écran d'ordinateur portable étroit) */
    @media (max-width: 1400px) {
      .nav-links { gap: 1.3rem; }
    }
    @media (max-width: 1180px) {
      .nav-links { display: none; }
      .nav-mobile-btn { display: flex; }
    }
    @media (max-width: 768px) {
      .section { padding: 56px 4%; }
      .section-title { margin-bottom: 36px; }
      .hero-right { height: 340px; }
      .hero-left { padding: 76px 4% 48px; }
      .hero-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; row-gap: 24px; }
      .hero-stats > div:last-child:nth-child(4) { grid-column: 1 / -1; }
      .why-grid { grid-template-columns: 1fr; }
      .proj-ed-links { flex-wrap: nowrap; gap: 6px; }
      .proj-ed-links .proj-link {
        flex: 1 1 0; justify-content: center; padding: 9px 6px;
        font-size: .62rem; letter-spacing: .02em; white-space: nowrap;
      }
      .testi-grid {
        display: grid; grid-template-columns: 1fr; gap: 16px;
      }
      .testi-card { width: 100%; }
      .services-grid { grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); }
      .courses-grid { grid-template-columns: 1fr; }
      .lightbox-nav.prev { left: -6px; }
      .lightbox-nav.next { right: -6px; }
      .vc-vol { display: none; }
      .section-inner { padding: 0 2px; }
      /* ─── CONSTELLATION MOBILE : ON GARDE LA CONSTELLATION (comme sur desktop) ─── */
      .skills-avatar { width: 110px; height: 110px; border-width: 3px; }
      .skills-avatar-initials { font-size: 2.3rem; }
      .skill-node { font-size: .7rem; padding: 6px 14px; max-width: 150px; }
      .skills-pills-mobile { display: none !important; }
      /* ─── FIN CONSTELLATION MOBILE ─── */
      .hero-scroll-hint { display: none; }
    }
    @media (max-width: 480px) {
      .hero-name { font-size: 2rem; }
      .btn-primary, .btn-outline { padding: 11px 18px; font-size: .76rem; width: 100%; justify-content: center; }
      .hero-btns { flex-direction: column; align-items: flex-start; }
      .hero-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; row-gap: 22px; }
      .hero-stats > div:last-child:nth-child(4) { grid-column: 1 / -1; }
      .hero-stat-val-sm { font-size: 1.05rem; white-space: normal; line-height: 1.3; }
      .section-title { font-size: 1.8rem; }
      .hero-right { height: 220px; }
      .skills-avatar { width: 90px; height: 90px; }
      .skills-avatar-initials { font-size: 1.9rem; }
      .skill-node { font-size: .66rem; padding: 5px 12px; max-width: 128px; }
    }
    @media (max-width: 360px) {
      .nav { padding: 10px 12px; }
      .section { padding: 36px 10px; }
      .hero-left { padding: 70px 10px 40px; }
      .hero-name { font-size: 1.7rem; }
    }
  </style>
</head>
<body><script>document.body.classList.add('js-on');</script>

<div id="progress-bar" style="width:0"></div>

<!-- MOBILE NAV -->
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
  <a href="#projects" onclick="closeMobileNav()">Travaux</a>
  <?php endif; ?>
  <?php if (!empty($portfolio['services'])): ?>
  <a href="#services" onclick="closeMobileNav()">Services</a>
  <?php endif; ?>
  <?php if (!empty($portfolio['formations_proposees'])): ?>
  <a href="#courses" onclick="closeMobileNav()">Offres</a>
  <?php endif; ?>
  <?php if (!empty($portfolio['temoignages'])): ?>
  <a href="#temoignages" onclick="closeMobileNav()">Témoignages</a>
  <?php endif; ?>
  <?php if (!empty($portfolio['faq'])): ?>
  <a href="#faq" onclick="closeMobileNav()">FAQ</a>
  <?php endif; ?>
  <a href="#contact" onclick="closeMobileNav()">Contact</a>
</div>

<!-- NAV -->
<nav class="nav" id="mainNav">
  <div class="nav-logo"><?= $fullName ?: 'Portfolio' ?></div>
  <div class="nav-links">
    <?php if ($bio): ?><a href="#about" data-section="about">À propos</a><?php endif; ?>
    <?php if (!empty($portfolio['competences'])): ?><a href="#competences" data-section="competences">Compétences</a><?php endif; ?>
    <?php if (!empty($portfolio['langues'])): ?><a href="#langues" data-section="langues">Langues</a><?php endif; ?>
    <?php if (!empty($portfolio['pourquoi_moi'])): ?><a href="#why" data-section="why">Atouts</a><?php endif; ?>
    <?php if (!empty($portfolio['formations']) || !empty($portfolio['experiences'])): ?><a href="#parcours" data-section="parcours">Parcours</a><?php endif; ?>
    <?php if (!empty($portfolio['projets'])): ?><a href="#projects" data-section="projects">Travaux</a><?php endif; ?>
    <?php if (!empty($portfolio['services'])): ?><a href="#services" data-section="services">Services</a><?php endif; ?>
    <?php if (!empty($portfolio['formations_proposees'])): ?><a href="#courses" data-section="courses">Offres</a><?php endif; ?>
    <?php if (!empty($portfolio['temoignages'])): ?><a href="#temoignages" data-section="temoignages">Témoignages</a><?php endif; ?>
    <?php if (!empty($portfolio['faq'])): ?><a href="#faq" data-section="faq">FAQ</a><?php endif; ?>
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
      <div class="hero-eyebrow-dot"></div>
      <div class="hero-eyebrow-text"><?= $loc ?: 'Portfolio Professionnel' ?></div>
    </div>
    <h1 class="hero-name">
      <?php
        $parts = explode(' ', trim($fullName), 2);
        $heroFirst = htmlspecialchars($parts[0] ?? '');
        $heroLast  = !empty($parts[1]) ? htmlspecialchars($parts[1]) : '';
        echo sideRevealWords($heroFirst, 'hero-rv-word');
        $heroWordCount = sideCountWords($heroFirst);
        if ($heroLast !== '') {
          echo ' <em>' . sideRevealWords($heroLast, 'hero-rv-word', $heroWordCount) . '</em>';
          $heroWordCount += sideCountWords($heroLast);
        }
      ?>
    </h1>
    <p class="hero-title"><?= sideRevealWords($titre ?: 'Professionnel passionné', 'hero-rv-word', $heroWordCount) ?></p>
    <div class="hero-actions">
      <a href="#contact" class="btn-primary">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
        Me contacter
      </a>
      <?php if (!empty($portfolio['projets'])): ?>
      <a href="#projects" class="btn-outline">
        Voir mes travaux
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
      </a>
      <?php endif; ?>
    </div>
    <?php $hasStats = !empty($portfolio['nb_projets']) || !empty($portfolio['nb_clients']) || !empty($portfolio['nb_annees']) || !empty($portfolio['stat_custom']); ?>
    <?php if ($hasStats): ?>
    <div class="hero-stats">
      <?php if (!empty($portfolio['nb_projets'])): ?><div><span class="hero-stat-val"><?= (int)$portfolio['nb_projets'] ?>+</span><div class="hero-stat-lbl">Travaux</div></div><?php endif; ?>
      <?php if (!empty($portfolio['nb_clients'])): ?><div><span class="hero-stat-val"><?= (int)$portfolio['nb_clients'] ?>+</span><div class="hero-stat-lbl">Clients</div></div><?php endif; ?>
      <?php if (!empty($portfolio['nb_annees'])): ?><div><span class="hero-stat-val"><?= (int)$portfolio['nb_annees'] ?>+</span><div class="hero-stat-lbl">Années exp.</div></div><?php endif; ?>
      <?php if (!empty($portfolio['stat_custom'])): ?><div class="hero-stat-custom"><span class="hero-stat-val hero-stat-val-sm"><?= htmlspecialchars($portfolio['stat_custom']) ?></span><div class="hero-stat-lbl">Bonus</div></div><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
  <div class="hero-right">
    <div class="hero-photo-wrap">
      <?php if (!empty($portfolio['photo_path'])): ?>
        <img src="/<?= htmlspecialchars($portfolio['photo_path']) ?>" alt="<?= $fullName ?>">
      <?php else: ?>
        <div class="hero-photo-placeholder"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" width="32%" height="32%"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg></div>
      <?php endif; ?>
      <div class="hero-photo-overlay"></div>
    </div>
  </div>
  <div class="hero-scroll-hint">
    <div class="scroll-line"></div>
    <span>Défiler</span>
  </div>
</section>

<!-- ═══════════ À PROPOS + COMPÉTENCES CONSTELLATION ═══════════ -->
<?php if ($bio): ?>
<section class="section section-alt" id="about">
  <div class="section-inner">

    <?php if ($bio): ?>
    <div class="about-grid" style="margin-bottom:80px">
      <div class="reveal-left reveal-blur">
        <div class="about-photo">
          <div class="about-photo-inner">
            <?php if (!empty($portfolio['photo_path'])): ?>
              <img src="/<?= htmlspecialchars($portfolio['photo_path']) ?>" alt="<?= $fullName ?>">
            <?php else: ?>
              <div class="about-photo-initials-wrap"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" width="34%" height="34%"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg></div>
            <?php endif; ?>
          </div>
          <?php if (!empty($portfolio['nb_annees'])): ?>
          <div class="about-badge">
            <strong><?= (int)$portfolio['nb_annees'] ?></strong>
            <span>ans exp.</span>
          </div>
          <?php endif; ?>
        </div>
      </div>
      <div class="reveal-right">
        <div class="section-tag"><div class="section-tag-line"></div><div class="section-tag-text">À propos de moi</div></div>
        <h2 class="section-title rv-text" style="font-size:clamp(1.8rem,3.5vw,2.8rem);margin-bottom:24px"><?= sideRevealWords('Qui <em>suis-je</em>&nbsp;?') ?></h2>
        <p class="about-bio rv-text"><?= sideRevealWords($bio) ?></p>
      </div>
    </div>
    <?php endif; ?>

  </div>
</section>
<?php endif; ?>

<!-- COMPÉTENCES + LANGUES (section indépendante : suit l'ordre choisi dans le formulaire) -->
<?php if (!empty($portfolio['competences']) || !empty($portfolio['langues'])): ?>
<section class="section section-alt" id="competences">
  <div class="section-inner">

    <?php if (!empty($portfolio['competences'])): ?>
    <div class="reveal">
      <div class="section-tag" style="justify-content:center"><div class="section-tag-line"></div><div class="section-tag-text">Compétences</div><div class="section-tag-line"></div></div>
      <h2 class="section-title" style="text-align:center;margin-bottom:40px">Mon <em>univers</em></h2>
    </div>
    <div class="reveal-scale skills-constellation-wrap" id="constellationWrap">
      <canvas id="skillsCanvas"></canvas>
      <div class="skills-center-node" id="skillsCenterNode">
        <div class="skills-avatar">
          <?php if (!empty($portfolio['photo_path'])): ?>
            <img src="/<?= htmlspecialchars($portfolio['photo_path']) ?>" alt="<?= $fullName ?>">
          <?php else: ?>
            <div class="skills-avatar-initials"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" width="38%" height="38%"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg></div>
          <?php endif; ?>
        </div>
      </div>
      <!-- Les noeuds compétences sont injectés par JS -->
    </div>
    <!-- Mobile fallback pills -->
    <div class="skills-pills-mobile" id="skillsPillsMobile">
      <?php foreach($portfolio['competences'] as $_c): $_n=is_array($_c)?($_c['nom']??''):(string)$_c; if(!trim($_n))continue; ?>
      <span class="skill-pill-mob"><?= htmlspecialchars(trim($_n)) ?></span>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($portfolio['langues'])): ?>
    <div class="reveal" id="langues" style="margin-top:<?= !empty($portfolio['competences']) ? '48px' : '0' ?>">
      <div class="section-tag" style="justify-content:center"><div class="section-tag-line"></div><div class="section-tag-text">Langues</div><div class="section-tag-line"></div></div>
      <h2 class="section-title" style="text-align:center;margin-bottom:32px">Langues <em>parlées</em></h2>
    </div>
    <div class="reveal langs-row">
      <?php foreach ($portfolio['langues'] as $l):
        $lnom = is_array($l) ? ($l['nom'] ?? '') : (string)$l;
        if (!$lnom) continue; ?>
      <div class="lang-chip"><div class="lang-chip-dot"></div><?= htmlspecialchars($lnom) ?></div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

  </div>
</section>
<?php endif; ?>

<!-- ═══════════ POURQUOI MOI ═══════════ -->
<?php if (!empty($portfolio['pourquoi_moi'])): ?>
<section class="section" id="why">
  <div class="section-inner">
    <div class="reveal">
      <div class="section-tag"><div class="section-tag-line"></div><div class="section-tag-text">Mes atouts</div></div>
      <h2 class="section-title">Pourquoi me <em>choisir</em>&nbsp;?</h2>
    </div>
    
    <div class="why-grid">
      <?php foreach ($portfolio['pourquoi_moi'] as $i => $item): if (empty($item['titre'])) continue; ?>
      <div class="why-card reveal reveal-assemble assemble-dir-<?= ($i%4)+1 ?> reveal-delay-<?= min($i+1,5) ?>">
        <div class="why-num"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></div>
        
        <div class="why-card-title"><?= htmlspecialchars($item['titre']) ?></div>
        <?php if (!empty($item['description'])): ?><div class="why-card-desc"><?= nl2br(htmlspecialchars($item['description'])) ?></div><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════════ PARCOURS ═══════════ -->
<?php if (!empty($portfolio['formations']) || !empty($portfolio['experiences'])): ?>
<section class="section section-alt" id="parcours">
  <div class="section-inner">
    <div class="reveal">
      <div class="section-tag"><div class="section-tag-line"></div><div class="section-tag-text">Parcours</div></div>
      <h2 class="section-title">Mon <em>parcours</em></h2>
    </div>
    <div class="timeline-grid">
      <?php if (!empty($portfolio['formations'])): ?>
      <div class="reveal-left reveal-delay-1">
        <div class="timeline-col-title">
          <div class="timeline-col-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
          </div>
          Formation
        </div>
        <div class="timeline" id="tl-formation">
          <?php foreach ($portfolio['formations'] as $f): if (empty($f['filiere'])) continue; ?>
          <div class="timeline-item">
            <div class="timeline-dot"></div>
            <?php if (!empty($f['annee'])): ?><div class="timeline-period"><?= htmlspecialchars($f['annee']) ?></div><?php endif; ?>
            <div class="timeline-title"><?= htmlspecialchars($f['filiere']) ?></div>
            <?php if (!empty($f['ecole'])): ?><div class="timeline-sub"><?= htmlspecialchars($f['ecole']) ?></div><?php endif; ?>
            <?php if (!empty($f['diplome'])): ?><span class="timeline-badge"><?= htmlspecialchars($f['diplome']) ?></span><?php endif; ?>
            <?php if (!empty($f['diplome_image'])): ?>
            <div class="timeline-diplome"><a href="/<?= htmlspecialchars($f['diplome_image']) ?>" onclick="event.preventDefault(); openDocModal(this.href, 'Diplôme<?= !empty($f['diplome']) ? ' — '.htmlspecialchars($f['diplome'], ENT_QUOTES) : '' ?>')" title="Voir le diplôme"><img src="/<?= htmlspecialchars($f['diplome_image']) ?>" alt="Diplôme" loading="lazy"></a></div>
            <?php elseif (!empty($f['diplome'])): ?>
            <div class="timeline-diplome-ph"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
      <?php if (!empty($portfolio['experiences'])): ?>
      <div class="reveal-right reveal-delay-2">
        <div class="timeline-col-title">
          <div class="timeline-col-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke-width="1.8"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/></svg>
          </div>
          Expérience
        </div>
        <div class="timeline" id="tl-experience">
          <?php foreach ($portfolio['experiences'] as $e): if (empty($e['lieu'])) continue; ?>
          <div class="timeline-item">
            <div class="timeline-dot"></div>
            <?php if (!empty($e['duree'])): ?><div class="timeline-period"><?= htmlspecialchars($e['duree']) ?></div><?php endif; ?>
            <div class="timeline-title"><?= htmlspecialchars($e['lieu']) ?></div>
            <?php if (!empty($e['attestation'])): ?><span class="timeline-badge">Attestation : <?= htmlspecialchars($e['attestation']) ?></span><?php endif; ?>
            <?php if (!empty($e['attestation_image'])): ?>
            <div class="timeline-diplome"><a href="/<?= htmlspecialchars($e['attestation_image']) ?>" onclick="event.preventDefault(); openDocModal(this.href, 'Attestation<?= !empty($e['attestation']) ? ' — '.htmlspecialchars($e['attestation'], ENT_QUOTES) : '' ?>')" title="Voir l'attestation"><img src="/<?= htmlspecialchars($e['attestation_image']) ?>" alt="Attestation" loading="lazy"></a></div>
            <?php elseif (!empty($e['attestation'])): ?>
            <div class="timeline-diplome-ph"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>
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

<!-- ═══════════ TRAVAUX — Showcase éditorial alterné (d'origine) ═══════════ -->
<?php if (!empty($portfolio['projets'])): ?>
<section class="section" id="projects">
  <div class="section-inner">
    <div class="reveal" style="margin-bottom:36px">
      <div class="section-tag"><div class="section-tag-line"></div><div class="section-tag-text">Réalisations</div></div>
      <h2 class="section-title" style="margin-bottom:0">Mes <em>travaux</em></h2>
    </div>

    <div class="proj-editorial">
      <?php foreach ($portfolio['projets'] as $i => $p): if (empty($p['titre']) && empty($p['photos']) && empty($p['lien_video']) && empty($p['video_path']) && empty($p['lien_projet'])) continue;
        $p['titre'] = $p['titre'] ?? '';
        $photos     = $p['photos']      ?? [];
        $hasPhotos  = count($photos) > 0;
        $lienVideo  = trim($p['lien_video']  ?? '') ?: (!empty($p['video_path']) ? '/'.ltrim($p['video_path'],'/') : '');
        $vInfo      = $lienVideo !== '' ? pf_video_info($lienVideo) : null;
        $lienProjet = trim($p['lien_projet'] ?? '');
        $cid        = 'mc-' . $i;
        $isFlip     = ($i % 2) === 1;
        $descFull   = trim($p['description'] ?? '');
      ?>
      <div class="proj-ed-row reveal<?= $isFlip ? ' flip' : '' ?>">
        <div class="proj-ed-index"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></div>

        <!-- Média (galerie interne, bien cadrée en 4:3, réutilise le carrousel existant) -->
        <?php if ($vInfo): /* ── PRIORITÉ À LA VIDÉO : lecture directe dans la carte, sans popup ── */ ?>
        <div class="proj-gallery proj-ed-media<?= !empty($vInfo['vertical']) ? ' is-vert' : '' ?>">
          <?= pf_video_inline_card($vInfo, ['title' => $p['titre'], 'id' => 'pfi-sd-'.$i, 'badge' => true]) ?>
        </div>
        <?php elseif ($hasPhotos): ?>
        <div class="proj-gallery proj-ed-media" id="<?= $cid ?>">
          <div class="proj-slides" id="<?= $cid ?>-slides">
            <?php foreach ($photos as $ph): ?>
            <div class="proj-slide"><img src="/<?= htmlspecialchars($ph) ?>" alt="<?= htmlspecialchars($p['titre']) ?>" loading="lazy"></div>
            <?php endforeach; ?>
          </div>
          <?php if (count($photos) > 1): ?>
          <button class="proj-mini-btn prev" onclick="miniSlide('<?= $cid ?>',-1)"><svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg></button>
          <button class="proj-mini-btn next" onclick="miniSlide('<?= $cid ?>',1)"><svg viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg></button>
          <div class="proj-mini-dots" id="<?= $cid ?>-dots">
            <?php foreach ($photos as $di => $ph): ?><div class="proj-mini-dot<?= $di===0?' active':'' ?>" onclick="miniGoTo('<?= $cid ?>',<?= $di ?>)"></div><?php endforeach; ?>
          </div>
          <?php endif; ?>
          <div class="proj-overlay"></div>
        </div>
        <?php else: ?>
        <div class="proj-gallery proj-ed-media"><?php if($lienVideo): $__ytm=[]; $lienVideoThumb = preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/shorts\/)([\w-]+)/', $lienVideo, $__ytm) ? 'https://img.youtube.com/vi/'.$__ytm[1].'/hqdefault.jpg' : ''; ?><button type="button" class="proj-placeholder" style="cursor:pointer;border:none;background:#111<?= $lienVideoThumb ? ";background-image:url('".htmlspecialchars($lienVideoThumb,ENT_QUOTES)."');background-size:cover;background-position:center" : '' ?>;width:100%;height:100%;padding:0" onclick="openVideoModal(<?= $i ?>)" aria-label="Lire la vidéo"><svg width="46" height="46" viewBox="0 0 24 24" fill="#fff"><circle cx="12" cy="12" r="11" fill="rgba(0,0,0,.45)"/><polygon points="10 8 16 12 10 16 10 8"/></svg></button><?php else: ?><div class="proj-placeholder"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" width="46" height="46" style="opacity:.35"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div><?php endif; ?></div>
        <?php endif; ?>

        <!-- Contenu éditorial -->
        <div class="proj-ed-content">
          <div class="proj-ed-eyebrow">Projet <?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></div>
          <?php if(!empty($p['titre'])): ?><div class="proj-ed-title"><?= htmlspecialchars($p['titre']) ?></div><?php endif; ?>
          <?php if ($descFull): ?>
          <!-- Description complète : défile à l'intérieur si trop longue, la carte ne grandit pas -->
          <div class="proj-ed-desc"><?= nl2br(htmlspecialchars($descFull)) ?></div>
          <?php endif; ?>
          <div class="proj-ed-links">
            <?php if ($lienProjet): ?>
            <button type="button" class="proj-link proj-link-primary" onclick='openLiveModal(<?= htmlspecialchars(json_encode($lienProjet), ENT_QUOTES) ?>,<?= htmlspecialchars(json_encode($p['titre']), ENT_QUOTES) ?>)'>
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
              Voir
            </button>
            <?php endif; ?>
            <?php if ($vInfo && $hasPhotos): ?>
            <button type="button" class="proj-link proj-link-video" onclick="openLightbox(<?= $i ?>,0)">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
              Photos (<?= count($photos) ?>)
            </button>
            <?php endif; ?>
            <?php if ($vInfo): ?>
            <button type="button" class="proj-link proj-link-video" onclick="pfiPopup(document.getElementById('pfi-sd-<?= $i ?>'))">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8" fill="currentColor" stroke="none"/></svg>
              Vidéo
            </button>
            <?php endif; ?>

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
<section class="section section-alt" id="services">
  <div class="section-inner">
    <div class="reveal">
      <div class="section-tag"><div class="section-tag-line"></div><div class="section-tag-text">Services</div></div>
      <h2 class="section-title">Ce que je <em>propose</em></h2>
    </div>
    
    <div class="services-grid">
      <?php foreach ($portfolio['services'] as $i => $s): if (empty($s['titre'])) continue; ?>
      <div class="service-card reveal reveal-assemble assemble-dir-<?= ($i%4)+1 ?> reveal-delay-<?= min($i+1,5) ?>">
        <div class="service-num"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></div>
        <div class="service-title"><?= htmlspecialchars($s['titre']) ?></div>
        <?php if (!empty($s['description'])): ?><div class="service-desc"><?= nl2br(htmlspecialchars($s['description'])) ?></div><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════════ FORMATIONS PROPOSÉES ═══════════ -->
<?php if (!empty($portfolio['formations_proposees'])): ?>
<section class="section" id="courses">
  <div class="section-inner">
    <div class="reveal">
      <div class="section-tag"><div class="section-tag-line"></div><div class="section-tag-text">Offres</div></div>
      <h2 class="section-title">Mes <em>offres</em></h2>
    </div>
    <div class="courses-grid">
      <?php foreach ($portfolio['formations_proposees'] as $i => $fp): if (empty($fp['titre'])) continue; ?>
      <?php
        $fpImg = !empty($fp['image_path']) ? '/'.ltrim($fp['image_path'],'/')
               : (!empty($fp['image_data']) ? (strpos($fp['image_data'],'uploads/')===0 ? '/'.ltrim($fp['image_data'],'/') : (str_starts_with($fp['image_data'],'data:')||str_starts_with($fp['image_data'],'http') ? $fp['image_data'] : '')) : '');
      ?>
      <div class="course-card reveal-assemble assemble-dir-<?= (($i+2)%4)+1 ?> reveal-delay-<?= min($i+1,5) ?>">
        <?php if($fpImg): ?><img class="course-img" src="<?= htmlspecialchars($fpImg) ?>" alt="<?= htmlspecialchars($fp['titre']) ?>" loading="lazy" style="cursor:pointer" onclick="event.preventDefault(); openDocModal(<?= htmlspecialchars(json_encode((string) $fpImg), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($fp['titre']), ENT_QUOTES) ?>)">
        <?php else: ?><div class="course-img-ph"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/><circle cx="12" cy="13" r="4"/></svg></div><?php endif; ?>
        <div class="course-header">
          <div class="course-title"><?= htmlspecialchars($fp['titre']) ?></div>
          <?php if (!empty($fp['description'])): ?><div class="course-desc"><?= nl2br(htmlspecialchars($fp['description'])) ?></div><?php endif; ?>
        </div>
        <div class="course-footer">
          <?php if (!empty($fp['prix'])): ?><div class="course-price"><?= htmlspecialchars($fp['prix']) ?></div><?php else: ?><div></div><?php endif; ?>
          <?php if (!empty($fp['lien_inscription'] ?? $fp['lien'] ?? '')): ?><button type="button" class="course-btn" onclick='openLiveModal(<?= htmlspecialchars(json_encode($fp['lien_inscription'] ?? $fp['lien'] ?? ''), ENT_QUOTES) ?>,<?= htmlspecialchars(json_encode($fp['titre']), ENT_QUOTES) ?>)'>S'inscrire</button><?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════════ TÉMOIGNAGES ═══════════ -->
<?php if (!empty($portfolio['temoignages'])): ?>
<section class="section section-alt" id="temoignages">
  <div class="section-inner">
    <div class="reveal" style="text-align:center">
      <div class="section-tag" style="justify-content:center"><div class="section-tag-line"></div><div class="section-tag-text">Témoignages</div></div>
      <h2 class="section-title" style="text-align:center">Ce qu'en disent <em>mes clients</em></h2>
    </div>
    <div class="testi-grid">
      <?php foreach ($portfolio['temoignages'] as $i => $t):
        if (empty($t['nom']) && empty($t['texte'])) continue;
        $tNote  = (int)($t['note'] ?? 5);
        $tNom   = htmlspecialchars($t['nom'] ?? '');
        $tTexte = htmlspecialchars($t['texte'] ?? '');
        $tInit  = $tNom ? mb_strtoupper(mb_substr($tNom, 0, 1)) : 'C';
        $tPhoto = '';
        $tPhotoRaw = $t['photo'] ?? ($t['photo_path'] ?? '');
        if (!empty($tPhotoRaw)) {
          $tPhoto = strpos($tPhotoRaw, 'uploads/') === 0 ? '/' . ltrim($tPhotoRaw, '/') : $tPhotoRaw;
        }
        $tHasVideo = !empty($testimonialVideos[$i]['lienVideo']);
        $tvInfo    = $tHasVideo ? pf_video_info($testimonialVideos[$i]['lienVideo']) : null;
      ?>
      <div class="testi-card reveal reveal-assemble assemble-dir-<?= (($i+1)%4)+1 ?> reveal-delay-<?= min($i+1,5) ?>">
        <div class="testi-stars">
          <?php for ($s = 1; $s <= 5; $s++): ?>
          <svg class="testi-star" viewBox="0 0 24 24" style="<?= $s > $tNote ? 'opacity:.2' : '' ?>"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87L18.18 21 12 17.77 5.82 21 7 14.14l-5-4.87 6.91-1.01L12 2z"/></svg>
          <?php endfor; ?>
        </div>
        <?php if ($tvInfo): ?>
        <div class="testi-media<?= !empty($tvInfo['vertical']) ? ' is-vert' : '' ?>">
          <?= pf_video_inline_card($tvInfo, array_merge(['title' => $t['nom'] ?? '', 'thumb' => $tPhoto, 'size' => 'sm'], $tPhoto ? ['contain' => false] : [])) ?>
        </div>
        <?php endif; ?>
        <?php if ($tTexte): ?><p class="testi-text">« <?= nl2br($tTexte) ?> »</p><?php endif; ?>
        <div class="testi-author">
          <?php if (!$tHasVideo): ?>
          <?php if ($tPhoto): ?><img class="testi-avatar" src="<?= htmlspecialchars($tPhoto) ?>" alt="<?= $tNom ?>">
          <?php else: ?><div class="testi-avatar testi-avatar-ph"><?= $tInit ?></div><?php endif; ?>
          <?php endif; ?>
          <div class="testi-name"><?= $tNom ?><?php if (!empty($t['poste'])): ?><div style="font-weight:400;opacity:.75;font-size:.92em"><?= htmlspecialchars($t['poste']) ?></div><?php endif; ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════════ FAQ ═══════════ -->
<?php if (!empty($portfolio['faq'])): ?>
<section class="section" id="faq">
  <div class="section-inner">
    <div class="reveal">
      <div class="section-tag"><div class="section-tag-line"></div><div class="section-tag-text">FAQ</div></div>
      <h2 class="section-title">Questions <em>fréquentes</em></h2>
    </div>
    <div class="faq-list">
      <?php foreach ($portfolio['faq'] as $i => $faqItem): if (empty($faqItem['question'])) continue; ?>
      <details class="faq-item <?= $i%2===0 ? "reveal-left" : "reveal-right" ?> reveal-delay-<?= min($i+1,5) ?>">
        <summary class="faq-q"><?= htmlspecialchars($faqItem['question']) ?><span class="faq-toggle"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg></span></summary>
        <?php if (!empty($faqItem['reponse'])): ?><div class="faq-a"><?= nl2br(htmlspecialchars($faqItem['reponse'])) ?></div><?php endif; ?>
      </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════════ CONTACT ═══════════ -->
<section class="section section-alt" id="contact">
  <div class="section-inner">
    <div class="reveal">
      <div class="section-tag"><div class="section-tag-line"></div><div class="section-tag-text">Contact</div></div>
    </div>
    <div class="contact-grid">
      <div class="reveal-left reveal-delay-1">
        <h2 class="contact-info-title">Travaillons <em>ensemble</em></h2>
        <div class="contact-items">
          <?php if (!empty($portfolio['email'])): ?>
          <a class="contact-item is-link" href="mailto:<?= htmlspecialchars($portfolio['email']) ?>">
            <div class="contact-icon"><svg viewBox="0 0 24 24" stroke-width="1.8"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div>
            <div><div class="contact-label">Email</div><div class="contact-value"><?= htmlspecialchars($portfolio['email']) ?></div></div>
          </a>
          <?php endif; ?>
          <?php if (!empty($portfolio['whatsapp'])): $wc=preg_replace('/\D/','',$portfolio['whatsapp']); ?>
          <a class="contact-item is-link" href="https://wa.me/<?= $wc ?>" target="_blank" rel="noopener">
            <div class="contact-icon"><svg viewBox="0 0 24 24" stroke-width="1.8"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg></div>
            <div><div class="contact-label">WhatsApp</div><div class="contact-value"><?= htmlspecialchars($portfolio['whatsapp']) ?></div></div>
          </a>
          <?php endif; ?>
          <?php if (!empty($portfolio['telephone'])): ?>
          <a class="contact-item is-link" href="tel:<?= htmlspecialchars($portfolio['telephone']) ?>">
            <div class="contact-icon"><svg viewBox="0 0 24 24" stroke-width="1.8"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81 19.79 19.79 0 01.01 1.18 2 2 0 012 0h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 7.91a16 16 0 006.72 6.72l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg></div>
            <div><div class="contact-label">Téléphone</div><div class="contact-value"><?= htmlspecialchars($portfolio['telephone']) ?></div></div>
          </a>
          <?php endif; ?>
          <?php if (!empty($portfolio['localisation'])): ?>
          <div class="contact-item">
            <div class="contact-icon"><svg viewBox="0 0 24 24" stroke-width="1.8"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg></div>
            <div><div class="contact-label">Localisation</div><div class="contact-value"><?= htmlspecialchars($portfolio['localisation']) ?></div></div>
          </div>
          <?php endif; ?>
        </div>
        <?php if (!empty($portfolio['facebook'])||!empty($portfolio['instagram'])||!empty($portfolio['linkedin'])): ?>
        <div class="contact-social">
          <?php if (!empty($portfolio['facebook'])): $u=str_starts_with($portfolio['facebook'],'http')?$portfolio['facebook']:'https://'.$portfolio['facebook']; ?>
          <a href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener" class="social-btn" title="Facebook"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg></a>
          <?php endif; ?>
          <?php if (!empty($portfolio['instagram'])): $u=str_starts_with($portfolio['instagram'],'http')?$portfolio['instagram']:'https://instagram.com/'.ltrim($portfolio['instagram'],'@'); ?>
          <a href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener" class="social-btn" title="Instagram"><svg viewBox="0 0 24 24" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a>
          <?php endif; ?>
          <?php if (!empty($portfolio['linkedin'])): $u=str_starts_with($portfolio['linkedin'],'http')?$portfolio['linkedin']:'https://'.$portfolio['linkedin']; ?>
          <a href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener" class="social-btn" title="LinkedIn"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg></a>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
      <div class="reveal-right reveal-delay-3 contact-box-col">
        <div class="contact-box">
          <p class="contact-box-quote">Je suis disponible pour discuter de votre projet, n'hésitez pas à me contacter directement.</p>
          <div class="contact-box-actions">
            <?php if (!empty($portfolio['email'])): ?>
            <a href="mailto:<?= htmlspecialchars($portfolio['email']) ?>?subject=Contact depuis votre portfolio" class="btn-primary" style="align-self:flex-start">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
              Envoyer un email
            </a>
            <?php endif; ?>
            <?php if (!empty($portfolio['whatsapp'])): $wc2=preg_replace('/\D/','',$portfolio['whatsapp']); ?>
            <a href="https://wa.me/<?= $wc2 ?>?text=Bonjour, j'ai vu votre portfolio et je souhaite vous contacter." target="_blank" rel="noopener" class="btn-outline" style="align-self:flex-start">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg>
              WhatsApp
            </a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer class="footer">
  <div class="footer-inner">
    <div class="footer-cta-row">
      <h3 class="footer-cta-title">Travaillons <em>ensemble</em></h3>
      <?php if (!empty($portfolio['email']) || !empty($portfolio['whatsapp']) || !empty($portfolio['telephone'])): ?>
      <a href="#contact" class="btn-primary">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
        Me contacter
      </a>
      <?php endif; ?>
    </div>
    <div class="footer-grid">
      <div>
        <div class="footer-logo">
          <?php
            $fParts = explode(' ', trim($fullName), 2);
            echo htmlspecialchars($fParts[0] ?? '');
            if (!empty($fParts[1])) echo ' <em>' . htmlspecialchars($fParts[1]) . '</em>';
          ?>
        </div>
        <?php if ($bio): $bioShort = mb_substr($portfolio['bio'] ?? '', 0, 140); ?>
        <p class="footer-about"><?= htmlspecialchars($bioShort) ?><?= mb_strlen($portfolio['bio'] ?? '') > 140 ? '…' : '' ?></p>
        <?php endif; ?>
        <?php if (!empty($portfolio['facebook'])||!empty($portfolio['instagram'])||!empty($portfolio['linkedin'])): ?>
        <div class="footer-socials">
          <?php if (!empty($portfolio['facebook'])): $u=str_starts_with($portfolio['facebook'],'http')?$portfolio['facebook']:'https://'.$portfolio['facebook']; ?>
          <a href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener" class="footer-social" title="Facebook"><svg viewBox="0 0 24 24"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg></a>
          <?php endif; ?>
          <?php if (!empty($portfolio['instagram'])): $u=str_starts_with($portfolio['instagram'],'http')?$portfolio['instagram']:'https://instagram.com/'.ltrim($portfolio['instagram'],'@'); ?>
          <a href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener" class="footer-social" title="Instagram"><svg viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a>
          <?php endif; ?>
          <?php if (!empty($portfolio['linkedin'])): $u=str_starts_with($portfolio['linkedin'],'http')?$portfolio['linkedin']:'https://'.$portfolio['linkedin']; ?>
          <a href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener" class="footer-social" title="LinkedIn"><svg viewBox="0 0 24 24"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg></a>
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
          <?php if (!empty($portfolio['projets'])): ?><a href="#projects">Travaux</a><?php endif; ?>
          <?php if (!empty($portfolio['services'])): ?><a href="#services">Services</a><?php endif; ?>
          <?php if (!empty($portfolio['temoignages'])): ?><a href="#temoignages">Témoignages</a><?php endif; ?>
          <?php if (!empty($portfolio['faq'])): ?><a href="#faq">FAQ</a><?php endif; ?>
        </div>
      </div>
      <div>
        <div class="footer-col-title">Contact</div>
        <?php if (!empty($portfolio['telephone'])): ?><div class="footer-contact-item"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81a19.79 19.79 0 01-3.07-8.68A2 2 0 012.18 1h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 7.91a16 16 0 006.72 6.72l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg><?= htmlspecialchars($portfolio['telephone']) ?></div><?php endif; ?>
        <?php if (!empty($portfolio['email'])): ?><div class="footer-contact-item"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg><?= htmlspecialchars($portfolio['email']) ?></div><?php endif; ?>
        <?php if ($loc): ?><div class="footer-contact-item"><svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg><?= htmlspecialchars($loc) ?></div><?php endif; ?>
      </div>
    </div>
    <div class="footer-bottom">
      <span class="footer-copy">© <?= date('Y') ?> <?= htmlspecialchars($fullName) ?>. Tous droits réservés.</span>
      <span class="footer-powered">Propulsé par <a href="<?= htmlspecialchars((defined('BASE_PATH') ? BASE_PATH : '') . '/') ?>" class="footer-powered-link"><?= htmlspecialchars(defined('APP_NAME') ? (string) APP_NAME : 'PortfolioHub') ?></a></span>
    </div>
  </div>
</footer>


<!-- LIVE PREVIEW MODAL (site externe : projet / formation, en plein écran) -->
<div class="live-modal" id="liveModal" onclick="lmBgClick(event)">
  <div class="live-modal-head">
    <div class="live-modal-title" id="lmTitle"></div>
    <span class="live-modal-hint">Si l'aperçu ne s'affiche pas, ouvrez le site dans un nouvel onglet</span>
    <button class="live-modal-tab-btn" onclick="openLiveInNewTab()" type="button">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6M15 3h6v6M10 14L21 3"/></svg>
      Ouvrir dans un nouvel onglet
    </button>
    <button class="live-modal-close" onclick="closeLiveModal()" type="button">✕</button>
  </div>
  <div class="live-modal-frame-wrap">
    <div class="live-modal-loader" id="lmLoader"><span></span><em>Chargement de l'aperçu…</em></div>
    <iframe id="lmFrame" src="" title="Aperçu" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
  </div>
</div>

<!-- LIGHTBOX -->
<div class="lightbox" id="lightbox">
  <div class="lightbox-content">
    <button class="lightbox-close" onclick="closeLightbox()">✕</button>
    <button class="lightbox-nav prev" onclick="lightboxNav(-1)"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg></button>
    <button class="lightbox-nav next" onclick="lightboxNav(1)"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg></button>
    <div class="lightbox-img-wrap"><img id="lightboxImg" src="" alt=""></div>
    <div class="lightbox-counter" id="lightboxCounter"></div>
  </div>
</div>

<!-- VIDEO MODAL -->
<div class="video-modal" id="videoModal" onclick="vmBgClick(event)">
  <div class="video-modal-inner">
    <div class="video-modal-head">
      <div class="video-modal-head-title" id="vmTitle"></div>
      <button class="video-modal-close" onclick="closeVideoModal()">✕</button>
    </div>
    <div style="position:relative">
      <button class="vm-nav-btn vm-prev" id="vmPrevBtn" onclick="vmNavigate(-1)"><svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg></button>
      <button class="vm-nav-btn vm-next" id="vmNextBtn" onclick="vmNavigate(1)"><svg viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg></button>
      <div class="video-player-wrap" id="vmPlayerWrap"></div>
    </div>
    <div class="video-controls hidden" id="vmControls">
      <button class="vc-btn" id="vcPlayBtn" onclick="vcTogglePlay()"><svg id="vcPlayIcon" viewBox="0 0 24 24"><polygon points="5 3 19 12 5 21 5 3" fill="currentColor" stroke="none"/></svg></button>
      <button class="vc-btn" onclick="vcSeekRel(-10)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2.5 2v6h6M2.66 15.57a10 10 0 1 0 .57-8.38"/></svg></button>
      <button class="vc-btn" onclick="vcSeekRel(10)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38"/></svg></button>
      <div class="vc-progress" id="vcProgressBar" onclick="vcSeekClick(event)"><div class="vc-progress-fill" id="vcProgressFill"></div></div>
      <div class="vc-time" id="vcTime">0:00 / 0:00</div>
      <div class="vc-vol">
        <button class="vc-btn" onclick="vcToggleMute()"><svg id="vcMuteIcon" viewBox="0 0 24 24"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14M15.54 8.46a5 5 0 0 1 0 7.07"/></svg></button>
        <input class="vc-vol-slider" id="vcVolSlider" type="range" min="0" max="1" step="0.05" value="1" oninput="vcSetVolume(this.value)">
      </div>
      <button class="vc-btn vc-fullscreen" onclick="vcFullscreen()"><svg viewBox="0 0 24 24"><path d="M8 3H5a2 2 0 00-2 2v3m18 0V5a2 2 0 00-2-2h-3m0 18h3a2 2 0 002-2v-3M3 16v3a2 2 0 002 2h3"/></svg></button>
    </div>
  </div>
</div>

<!-- Modal de visualisation des attestations / diplômes -->
<div class="doc-modal-overlay" id="docModalOverlay" onclick="if(event.target===this) closeDocModal()">
  <div class="doc-modal-box">
    <button class="doc-modal-close" onclick="closeDocModal()" aria-label="Fermer">&times;</button>
    <div class="doc-modal-title" id="docModalTitle"></div>
    <div class="doc-modal-body"><img id="docModalImg" src="" alt="Document"></div>
  </div>
</div>
<style>
.doc-modal-overlay{display:none;position:fixed;inset:0;z-index:9999;background:rgba(26,22,18,.75);align-items:center;justify-content:center;padding:24px}
.doc-modal-overlay.open{display:flex}
.doc-modal-box{background:var(--white);border-radius:14px;max-width:min(90vw,720px);max-height:90vh;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.4);position:relative}
.doc-modal-close{position:absolute;top:10px;right:12px;width:36px;height:36px;border-radius:50%;border:none;background:var(--off-white);color:var(--text);font-size:1.4rem;line-height:1;cursor:pointer;z-index:2}
.doc-modal-close:hover{background:var(--light-gray)}
.doc-modal-title{padding:16px 50px 0 20px;font-weight:700;color:var(--text);font-size:.95rem}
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

<script>
/* ═══ CONFIG ═══ */
const PROJECT_VIDEOS = <?php echo json_encode($projectVideos ?? [], JSON_UNESCAPED_UNICODE); ?>;
const TESTIMONIAL_VIDEOS = <?php echo json_encode($testimonialVideos ?? [], JSON_UNESCAPED_UNICODE); ?>;
const SKILLS = <?php echo json_encode(array_map(fn($c)=>is_array($c)?($c['nom']??''):(string)$c,$portfolio['competences']), JSON_UNESCAPED_UNICODE); ?>;
const PHOTO_PATH = <?php echo json_encode(!empty($portfolio['photo_path']) ? '/' . $portfolio['photo_path'] : '', JSON_UNESCAPED_UNICODE); ?>;
const INITIALS = <?php echo json_encode($initials, JSON_UNESCAPED_UNICODE); ?>;

/* ═══ PROGRESS BAR ═══ */
const pBar = document.getElementById('progress-bar');
window.addEventListener('scroll', () => {
  const pct = (window.scrollY / (document.documentElement.scrollHeight - window.innerHeight)) * 100;
  pBar.style.width = Math.min(pct, 100) + '%';
}, { passive: true });

/* ═══ NAV ═══ */
window.addEventListener('scroll', () =>
  document.getElementById('mainNav').classList.toggle('scrolled', window.scrollY > 60)
, { passive: true });

/* ── Menu trop large pour l'écran : bouton au lieu d'une ligne coupée ── */
(function() {
  const nav = document.getElementById('mainNav'), liens = nav && nav.querySelector('.nav-links'), nom = nav && nav.querySelector('.nav-logo');
  if (!liens) return;
  function mesurer() {
    nav.classList.remove('nav-serre');
    const s = getComputedStyle(nav), place = nav.clientWidth - parseFloat(s.paddingLeft) - parseFloat(s.paddingRight);
    if (liens.offsetWidth && liens.scrollWidth + Math.min(nom ? nom.scrollWidth : 0, 150) + 20 > place) nav.classList.add('nav-serre');
  }
  mesurer(); addEventListener('resize', mesurer);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(mesurer);
})();

/* ── Active nav section detection (scrollspy) ── */
(function() {
  const navLinks = document.querySelectorAll('.nav-links a[data-section]');
  const sections = document.querySelectorAll('section[id]');
  if (!sections.length || !navLinks.length) return;
  // Scrollspy robuste : fonctionne pour les petites ET grandes sections
  // On garde la section "la plus visible" dans la fenêtre active
  const activeSections = new Set();
  const secObs = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (e.isIntersecting) activeSections.add(e.target.id);
      else activeSections.delete(e.target.id);
    });
    // Priorité : la section la plus haute dans le viewport parmi celles visibles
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

/* ═══ MOBILE MENU ═══ */
function toggleMobileNav() {
  const mn = document.getElementById('mobileNav'), mb = document.getElementById('mobileBtn');
  mn.classList.toggle('open'); mb.classList.toggle('open');
  document.body.style.overflow = mn.classList.contains('open') ? 'hidden' : '';
}
function closeMobileNav() {
  document.getElementById('mobileNav').classList.remove('open');
  document.getElementById('mobileBtn').classList.remove('open');
  document.body.style.overflow = '';
}

/* ═══ REVEAL — piloté par la position de scroll ═══
   Le mouvement (translation/rotation/échelle) de chaque élément .reveal* est
   recalculé à chaque scroll en fonction de sa position réelle à l'écran
   (--rp, de 0 à 1). Résultat : la révélation est TOUJOURS synchronisée avec
   le geste de scroll — plus on scrolle lentement, plus on voit le mouvement,
   et impossible qu'elle "disparaisse" en une fraction de seconde. */
try {
  const revealEls = Array.from(document.querySelectorAll('.reveal, .reveal-left, .reveal-right, .reveal-scale, .reveal-assemble'));

  // Décalage additionnel (en fraction de la hauteur d'écran) pour étaler dans
  // le temps les éléments d'une même rangée (ex: cartes côte à côte).
  const DELAY_STEP = 0.055;
  function delayFrac(el) {
    for (let n = 1; n <= 5; n++) if (el.classList.contains('reveal-delay-' + n)) return n * DELAY_STEP;
    return 0;
  }
  const delays = new WeakMap();
  revealEls.forEach(el => delays.set(el, delayFrac(el)));

  const START_FRAC = 0.92; // la révélation démarre quand le haut de l'élément atteint 92% de la hauteur d'écran
  const END_FRAC   = 0.12; // et se termine seulement quand il approche le haut de l'écran (~12%) —
                            // aligné sur la position réelle d'arrivée (scroll-behavior:smooth + scrollIntoView
                            // "block:start" amènent chaque section en haut de l'écran, pas au centre).

  let ticking = false;
  function updateReveal() {
    const vh = window.innerHeight;
    const startY = vh * START_FRAC;
    const endY = vh * END_FRAC;
    revealEls.forEach(el => {
      const r = el.getBoundingClientRect();
      if (r.bottom < -200 || r.top > vh + 200) return; // loin de l'écran : inutile de calculer
      const d = delays.get(el) || 0;
      const s = startY + vh * d;
      const e = endY + vh * d;
      let p = (s - r.top) / (s - e);
      if (p < 0) p = 0; else if (p > 1) p = 1;
      el.style.setProperty('--rp', p.toFixed(3));
    });
    ticking = false;
  }
  function onRevealScroll() {
    if (!ticking) { ticking = true; requestAnimationFrame(updateReveal); }
  }
  window.addEventListener('scroll', onRevealScroll, { passive: true });
  window.addEventListener('resize', onRevealScroll);
  updateReveal();
} catch(e) {
  document.querySelectorAll('.reveal, .reveal-left, .reveal-right, .reveal-scale, .reveal-assemble').forEach(el => el.style.setProperty('--rp', '1'));
}

/* ═══ REVEAL OBSERVER (déclenche la cascade de mots et l'effet avatar) ═══ */
try {
  const revObs = new IntersectionObserver(entries => {
    entries.forEach(e => {
      // On rejoue l'effet à chaque entrée/sortie du viewport (pas seulement
      // la première fois) : on quitte une section puis on y revient -> même effet.
      e.target.classList.toggle('visible', e.isIntersecting);
    });
  }, { threshold: 0.08, rootMargin: '0px 0px -8% 0px' });
  document.querySelectorAll('.reveal, .reveal-left, .reveal-right, .reveal-scale, .reveal-assemble').forEach(el => revObs.observe(el));
  // Révéler immédiatement les éléments déjà dans le viewport au chargement
  requestAnimationFrame(() => {
    document.querySelectorAll('.reveal, .reveal-left, .reveal-right, .reveal-scale, .reveal-assemble').forEach(el => {
      const r = el.getBoundingClientRect();
      if (r.top < window.innerHeight && r.bottom > 0) el.classList.add('visible');
    });
  });
} catch(e) {
  document.querySelectorAll('.reveal, .reveal-left, .reveal-right, .reveal-scale, .reveal-assemble').forEach(el => el.classList.add('visible'));
}

/* ═══ TIMELINE ═══ */
try {
  const tlObs = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (e.isIntersecting) {
        e.target.querySelectorAll('.timeline-item').forEach((item, i) => setTimeout(() => item.classList.add('tl-visible'), i * 150));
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

/* ═══ CONSTELLATION DES COMPÉTENCES ═══ */
(function initConstellation() {
  const wrap = document.getElementById('constellationWrap');
  const canvas = document.getElementById('skillsCanvas');
  if (!wrap || !canvas || !SKILLS || !SKILLS.length) return;

  const skills = SKILLS.slice(0, 18); // max 18 pour lisibilité
  const COUNT  = skills.length;

  // Dimensions responsives
  function getSize() {
    const w = wrap.offsetWidth;
    const maxR = 300;
    // Marge nécessaire pour qu'une pastille de compétence ne déborde jamais du conteneur
    const nodeHalfWidth = w <= 480 ? 62 : (w <= 768 ? 72 : 88);
    const safeMax = Math.max(85, (w / 2) - nodeHalfWidth);
    const radius = Math.min(maxR, safeMax, w * 0.42);
    const cx = w / 2, cy = radius + 100;
    const totalH = cy * 2 + 20;
    return { w, radius, cx, cy, totalH };
  }

  let nodes = [];
  let animFrame;

  function buildNodes() {
    const { w, radius, cx, cy } = getSize();
    nodes = [];
    // Supprimer anciens nœuds
    wrap.querySelectorAll('.skill-node').forEach(n => n.remove());

    skills.forEach((skill, i) => {
      const angle = (2 * Math.PI * i / COUNT) - Math.PI / 2;
      // Variation de rayon pour effet organique
      const r = radius * (0.88 + 0.12 * Math.sin(i * 2.4));
      const x = cx + r * Math.cos(angle);
      const y = cy + r * Math.sin(angle);

      const el = document.createElement('div');
      el.className = 'skill-node';
      el.textContent = skill;
      el.style.left = x + 'px';
      el.style.top  = y + 'px';
      wrap.appendChild(el);
      nodes.push({ el, x, y, baseX: x, baseY: y, angle, phase: Math.random() * Math.PI * 2, hw: 0, hh: 0 });
    });
    measureNodes();

    // Centrer nœud avatar
    const centerNode = document.getElementById('skillsCenterNode');
    if (centerNode) {
      const { cy: _cy, cx: _cx } = getSize();
      centerNode.style.left = _cx + 'px';
      centerNode.style.top  = _cy + 'px';
    }
  }

  // Mesure la taille réelle de chaque pastille (texte complet) pour qu'elle
  // ne soit jamais coupée par les bords du cadre, quel que soit son angle.
  function measureNodes() {
    nodes.forEach(n => { n.hw = n.el.offsetWidth / 2; n.hh = n.el.offsetHeight / 2; });
  }
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(measureNodes);

  function drawLines() {
    const { w, cx, cy, totalH } = getSize();
    canvas.width  = w;
    canvas.height = totalH;
    canvas.style.height = totalH + 'px';
    wrap.style.height = totalH + 'px';

    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, w, totalH);

    const t = performance.now() / 1000;

    nodes.forEach(n => {
      // Légère flottaison
      const drift = 3 * Math.sin(t * 0.8 + n.phase);
      const pad = 4;
      const nx = Math.min(Math.max(n.baseX + drift * Math.cos(n.angle + Math.PI / 2), n.hw + pad), w - n.hw - pad);
      const ny = Math.min(Math.max(n.baseY + drift * Math.sin(n.angle + Math.PI / 2), n.hh + pad), totalH - n.hh - pad);

      n.el.style.left = nx + 'px';
      n.el.style.top  = ny + 'px';

      // Ligne vers centre — délicate, plus lumineuse près de la photo (comme un rayon reçu)
      ctx.beginPath();
      ctx.moveTo(cx, cy);
      ctx.lineTo(nx, ny);
      const grad = ctx.createLinearGradient(cx, cy, nx, ny);
      grad.addColorStop(0, 'rgba(107,63,160,.45)');
      grad.addColorStop(1, 'rgba(107,63,160,.04)');
      ctx.strokeStyle = grad;
      ctx.lineWidth = 1.1;
      ctx.stroke();

      // Petit cercle au bout
      ctx.beginPath();
      ctx.arc(nx, ny, 2.5, 0, Math.PI * 2);
      ctx.fillStyle = 'rgba(107,63,160,.25)';
      ctx.fill();
    });

    animFrame = requestAnimationFrame(drawLines);
  }

  function init() {
    buildNodes();
    cancelAnimationFrame(animFrame);
    drawLines();
  }

  // Lancer quand la section est visible
  const obs = new IntersectionObserver(entries => {
    if (entries[0].isIntersecting) { init(); obs.disconnect(); }
  }, { threshold: 0.1 });
  obs.observe(wrap);

  // Redimensionnement
  window.addEventListener('resize', () => {
    cancelAnimationFrame(animFrame);
    init();
  });
})();

/* ═══ LIVE PREVIEW MODAL (projet / formation : site externe en popup plein écran) ═══ */
let lmUrl = '';
function openLiveModal(url, titre) {
  if (!url) return;
  lmUrl = url;
  document.getElementById('lmTitle').textContent = titre || 'Aperçu';
  const frame = document.getElementById('lmFrame'), loader = document.getElementById('lmLoader');
  loader.classList.remove('hide');
  frame.onload = () => loader.classList.add('hide');
  frame.src = url;
  document.getElementById('liveModal').classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeLiveModal() {
  const modal = document.getElementById('liveModal');
  if (!modal.classList.contains('open')) return;
  modal.classList.remove('open');
  document.body.style.overflow = '';
  const frame = document.getElementById('lmFrame');
  document.getElementById('lmLoader').classList.remove('hide');
  setTimeout(() => { frame.src = ''; }, 300);
}
function openLiveInNewTab() { if (lmUrl) window.open(lmUrl, '_blank', 'noopener'); }
function lmBgClick(e) { if (e.target === document.getElementById('liveModal')) closeLiveModal(); }

/* ═══ MINI CARROUSELS (galeries projets) ═══ */
const miniCarousels = {};
document.querySelectorAll('[id^="mc-"]').forEach(el => {
  miniCarousels[el.id] = { current: 0, total: el.querySelectorAll('.proj-slide').length };
});
function miniSlide(id, dir) {
  const c = miniCarousels[id]; if (!c) return;
  c.current = (c.current + dir + c.total) % c.total;
  updateMini(id, c.current);
}
function miniGoTo(id, idx) {
  const c = miniCarousels[id]; if (!c) return;
  c.current = idx; updateMini(id, idx);
}
function updateMini(id, idx) {
  const sl = document.getElementById(id + '-slides');
  if (sl) sl.style.transform = `translateX(-${idx * 100}%)`;
  document.querySelectorAll('#' + id + '-dots .proj-mini-dot').forEach((d, i) => d.classList.toggle('active', i === idx));
}

/* ═══ LIGHTBOX ═══ */
const allProjectPhotos = <?php
  $pp = [];
  foreach ($portfolio['projets'] as $p) {
    $pp[] = array_map(fn($ph) => '/' . $ph, $p['photos'] ?? []);
  }
  echo json_encode($pp, JSON_UNESCAPED_UNICODE);
?>;
let lbProject = 0, lbIndex = 0;
function openLightbox(proj, idx) {
  if (!allProjectPhotos[proj]?.length) return;
  lbProject = proj; lbIndex = idx; updateLightbox();
  document.getElementById('lightbox').classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeLightbox() { document.getElementById('lightbox').classList.remove('open'); document.body.style.overflow = ''; }
function lightboxNav(dir) { const imgs = allProjectPhotos[lbProject]; lbIndex = (lbIndex + dir + imgs.length) % imgs.length; updateLightbox(); }
function updateLightbox() {
  const imgs = allProjectPhotos[lbProject]; if (!imgs) return;
  document.getElementById('lightboxImg').src = imgs[lbIndex];
  document.getElementById('lightboxCounter').textContent = (lbIndex + 1) + ' / ' + imgs.length;
  const show = imgs.length > 1;
  document.querySelector('.lightbox-nav.prev').style.display = show ? '' : 'none';
  document.querySelector('.lightbox-nav.next').style.display = show ? '' : 'none';
}
document.getElementById('lightbox').addEventListener('click', e => { if (e.target === document.getElementById('lightbox')) closeLightbox(); });

/* ═══ VIDEO MODAL ═══ */
let _vmVideo = null, _vmCurrent = -1, _vmMode = 'project';
function _vmGetEmbed(url) {
  if (!url) return null;
  let m = url.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|shorts\/|embed\/))([a-zA-Z0-9_-]{11})/);
  if (m) return { type: 'iframe', src: `https://www.youtube.com/embed/${m[1]}?autoplay=1&rel=0` };
  let v = url.match(/vimeo\.com\/(?:video\/)?(\d+)/);
  if (v) return { type: 'iframe', src: `https://player.vimeo.com/video/${v[1]}?autoplay=1` };
  let d = url.match(/dailymotion\.com\/video\/([a-zA-Z0-9]+)/);
  if (d) return { type: 'iframe', src: `https://www.dailymotion.com/embed/video/${d[1]}?autoplay=1` };
  if (url.match(/\.(mp4|webm|ogg|mov)(\?.*)?$/i) || url.startsWith('/') || url.startsWith('uploads/'))
    return { type: 'video', src: url.startsWith('/') ? url : '/' + url };
  return { type: 'iframe', src: url };
}
function openVideoModal(idx) {
  const proj = PROJECT_VIDEOS[idx]; if (!proj?.lienVideo) return;
  _vmMode = 'project'; _vmCurrent = idx; _vmRenderVideo(proj.lienVideo, proj.titre); _vmUpdateNavButtons();
  document.getElementById('videoModal').classList.add('open'); document.body.style.overflow = 'hidden';
}
function openTestiVideoModal(idx) {
  const t = TESTIMONIAL_VIDEOS[idx]; if (!t?.lienVideo) return;
  _vmMode = 'testimonial'; _vmCurrent = idx; _vmRenderVideo(t.lienVideo, t.titre);
  const p = document.getElementById('vmPrevBtn'), n = document.getElementById('vmNextBtn');
  if (p) p.style.display = 'none'; if (n) n.style.display = 'none';
  document.getElementById('videoModal').classList.add('open'); document.body.style.overflow = 'hidden';
}
function _vmRenderVideo(url, titre) {
  const wrap = document.getElementById('vmPlayerWrap'), ctrl = document.getElementById('vmControls');
  document.getElementById('vmTitle').textContent = titre || '';
  _vmCleanup(wrap); wrap.innerHTML = '';
  const embed = _vmGetEmbed(url); if (!embed) return;
  if (embed.type === 'iframe') {
    const iframe = document.createElement('iframe');
    iframe.src = embed.src; iframe.setAttribute('allowfullscreen',''); iframe.setAttribute('allow','autoplay;encrypted-media;fullscreen');
    wrap.appendChild(iframe); ctrl.classList.add('hidden');
  } else {
    const video = document.createElement('video');
    video.src = embed.src; video.autoplay = true;
    video.style.cssText = 'width:100%;height:100%;position:absolute;inset:0;object-fit:contain;background:#000;';
    wrap.appendChild(video); _vmVideo = video; ctrl.classList.remove('hidden');
    document.getElementById('vcProgressFill').style.width = '0%';
    document.getElementById('vcTime').textContent = '0:00 / 0:00';
    _vmSetPlayIcon(true);
    video.addEventListener('timeupdate', _vmUpdateUI);
    video.addEventListener('play', () => _vmSetPlayIcon(true));
    video.addEventListener('pause', () => _vmSetPlayIcon(false));
  }
}
function _vmCleanup(wrap) {
  wrap?.querySelector('iframe') && (wrap.querySelector('iframe').src = '');
  const vid = wrap?.querySelector('video'); if (vid) { vid.pause(); vid.src = ''; }
  _vmVideo = null;
}
function _vmGetVideoProjects() { return PROJECT_VIDEOS.map((p, i) => ({ ...p, index: i })).filter(p => p.lienVideo?.trim()); }
function _vmUpdateNavButtons() {
  const vp = _vmGetVideoProjects(), pos = vp.findIndex(p => p.index === _vmCurrent);
  const p = document.getElementById('vmPrevBtn'), n = document.getElementById('vmNextBtn');
  if (p) p.disabled = pos <= 0; if (n) n.disabled = pos >= vp.length - 1;
  const show = vp.length > 1; if (p) p.style.display = show ? '' : 'none'; if (n) n.style.display = show ? '' : 'none';
}
function vmNavigate(dir) {
  if (_vmMode !== 'project') return;
  const vp = _vmGetVideoProjects(), pos = vp.findIndex(p => p.index === _vmCurrent), npos = pos + dir;
  if (npos < 0 || npos >= vp.length) return;
  _vmCurrent = vp[npos].index; _vmRenderVideo(vp[npos].lienVideo, vp[npos].titre); _vmUpdateNavButtons();
}
function closeVideoModal() {
  document.getElementById('videoModal').classList.remove('open'); document.body.style.overflow = '';
  const wrap = document.getElementById('vmPlayerWrap'); _vmCleanup(wrap); wrap.innerHTML = '';
  document.getElementById('vmControls').classList.add('hidden'); _vmCurrent = -1; _vmMode = 'project';
}
function vmBgClick(e) { if (e.target === document.getElementById('videoModal')) closeVideoModal(); }
function vcTogglePlay() { if (!_vmVideo) return; _vmVideo.paused ? _vmVideo.play() : _vmVideo.pause(); }
function vcSeekRel(s) { if (!_vmVideo) return; _vmVideo.currentTime = Math.max(0, Math.min(_vmVideo.currentTime + s, _vmVideo.duration || 0)); }
function vcSeekClick(e) { if (!_vmVideo) return; const b = document.getElementById('vcProgressBar'), r = b.getBoundingClientRect(); _vmVideo.currentTime = ((e.clientX - r.left) / r.width) * (_vmVideo.duration || 0); }
function vcToggleMute() { if (!_vmVideo) return; _vmVideo.muted = !_vmVideo.muted; }
function vcSetVolume(v) { if (!_vmVideo) return; _vmVideo.volume = parseFloat(v); if (_vmVideo.muted && parseFloat(v) > 0) _vmVideo.muted = false; }
function vcFullscreen() { const w = document.getElementById('vmPlayerWrap'); document.fullscreenElement ? document.exitFullscreen() : w?.requestFullscreen(); }
function _vmUpdateUI() {
  if (!_vmVideo) return;
  const cur = _vmVideo.currentTime || 0, dur = _vmVideo.duration || 0;
  document.getElementById('vcProgressFill').style.width = (dur ? cur / dur * 100 : 0) + '%';
  document.getElementById('vcTime').textContent = _ft(cur) + ' / ' + _ft(dur);
}
function _ft(s) { if (!isFinite(s)) return '0:00'; const m = Math.floor(s/60), sc = Math.floor(s%60); return m + ':' + (sc<10?'0':'') + sc; }
function _vmSetPlayIcon(p) { document.getElementById('vcPlayIcon').innerHTML = p ? '<rect x="6" y="4" width="4" height="16" fill="currentColor" stroke="none"/><rect x="14" y="4" width="4" height="16" fill="currentColor" stroke="none"/>' : '<polygon points="5 3 19 12 5 21 5 3" fill="currentColor" stroke="none"/>'; }

/* ═══ SMOOTH SCROLL ═══ */
document.querySelectorAll('a[href^="#"]').forEach(a => {
  a.addEventListener('click', e => {
    const t = document.querySelector(a.getAttribute('href'));
    if (t) { e.preventDefault(); closeMobileNav(); setTimeout(() => t.scrollIntoView({ behavior: 'smooth', block: 'start' }), 50); }
  });
});

/* ═══ KEYBOARD ═══ */
document.addEventListener('keydown', e => {
  if (document.getElementById('lightbox').classList.contains('open')) {
    if (e.key === 'ArrowLeft')  lightboxNav(-1);
    if (e.key === 'ArrowRight') lightboxNav(1);
    if (e.key === 'Escape')     closeLightbox();
  }
  if (document.getElementById('liveModal').classList.contains('open')) {
    if (e.key === 'Escape')     closeLiveModal();
  }
  if (document.getElementById('videoModal').classList.contains('open')) {
    if (e.key === 'Escape')     closeVideoModal();
    if (e.key === ' ')          { e.preventDefault(); vcTogglePlay(); }
    if (e.key === 'ArrowRight') vcSeekRel(10);
    if (e.key === 'ArrowLeft')  vcSeekRel(-10);
    if (e.key === 'ArrowUp')    vmNavigate(-1);
    if (e.key === 'ArrowDown')  vmNavigate(1);
  }
});

/* ═══ SÉCURITÉ FINALE — révéler uniquement ce qui est déjà à l'écran ═══ */
window.addEventListener('load', () => {
  document.querySelectorAll('.reveal:not(.visible), .reveal-left:not(.visible), .reveal-right:not(.visible), .reveal-scale:not(.visible), .reveal-assemble:not(.visible)').forEach(el => {
    const r = el.getBoundingClientRect();
    if (r.top < window.innerHeight && r.bottom > 0) el.classList.add('visible');
  });
  document.querySelectorAll('.timeline-item:not(.tl-visible)').forEach(el => {
    const r = el.getBoundingClientRect();
    if (r.top < window.innerHeight && r.bottom > 0) el.classList.add('tl-visible');
  });
});
</script>
<?php pf_video_inline_assets(['accent'=>'var(--violet)','accent2'=>'var(--violet-2)','tall_css'=>'.proj-gallery.pfi-tall{aspect-ratio:auto;height:min(78vh,560px);}.testi-media.pfi-tall,.testi-media.is-vert{aspect-ratio:9/16;max-height:520px;}.proj-gallery.is-vert{aspect-ratio:9/16 !important;height:min(78vh,560px);width:auto;max-width:100%;justify-self:center;align-self:center;}']); ?>
<script>
/* Cadres vidéo (projets + témoignages) : le cadre épouse le format de la vidéo — portrait, carré, paysage. */
(function(){
  var SEL='.proj-gallery,.testi-media';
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