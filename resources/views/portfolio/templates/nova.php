<?php
/**
 * Template : Nova — VIP
 * Portfolio ultra-premium — Style Norali.fr
 * Thème clair, orbital 3D horizontal, sections entièrement créatives
 */

if (!isset($portfolio)) { http_response_code(400); exit('Données portfolio manquantes.'); }

$fullName = htmlspecialchars(trim(($portfolio['nom'] ?? '') . ' ' . ($portfolio['prenom'] ?? '')));
$titre    = htmlspecialchars($portfolio['titre'] ?? '');
$bio      = htmlspecialchars($portfolio['bio']   ?? '');
$loc      = htmlspecialchars($portfolio['localisation'] ?? '');

foreach (['competences','langues','pourquoi_moi','formations','experiences','projets','services','formations_proposees','temoignages','faq'] as $f) {
    if (isset($portfolio[$f]) && is_string($portfolio[$f])) $portfolio[$f] = json_decode($portfolio[$f], true) ?: [];
    if (!isset($portfolio[$f])) $portfolio[$f] = [];
}
require_once app_path('Support/Legacy/portfolio_clean.php');
pf_clean_blank_sections($portfolio); // retire les lignes vides : une section sans contenu ne s'affiche pas

$initials = strtoupper(substr($portfolio['nom'] ?? 'P', 0, 1) . substr($portfolio['prenom'] ?? '', 0, 1));
function _nv($c) { return is_array($c) ? ($c['nom'] ?? '') : (string)$c; }
function _nv_lang($l) { return is_array($l) ? ($l['nom'] ?? '') : (string)$l; }
function _nv_lvl($l) { return is_array($l) ? ($l['niveau'] ?? '') : ''; }
/* Miniature YouTube (pour affichage vidéo sans photo sur un projet) */
function nova_yt_thumb($url) {
    if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/shorts\/)([\w-]+)/', $url, $m)) {
        return 'https://img.youtube.com/vi/' . $m[1] . '/hqdefault.jpg';
    }
    return '';
}

require_once app_path('Support/Legacy/video_embed.php');
require_once app_path('Support/Legacy/video_inline.php');

$nameParts = explode(' ', trim($fullName), 2);
$heroFirst = $nameParts[0] ?? $fullName;
$heroLast  = $nameParts[1] ?? '';
// ── Alias contact (cohérence avec les autres thèmes) ──
$phone     = $portfolio['telephone'] ?? '';
$whatsapp  = $portfolio['whatsapp']  ?? '';
$email     = $portfolio['email']     ?? '';
$facebook  = $portfolio['facebook']  ?? '';
$instagram = $portfolio['instagram'] ?? '';
$linkedin  = $portfolio['linkedin']  ?? '';
// ── Gradient name split for nav logo ──
$_nameRaw = preg_replace('/\s+/', ' ', trim($fullName));
$_nLen = mb_strlen($_nameRaw);
$_navFirst = $_nLen > 0 ? mb_substr($_nameRaw, 0, 1) : '';
$_navMid   = $_nLen > 2 ? mb_substr($_nameRaw, 1, $_nLen - 2) : '';
$_navLast  = $_nLen > 1 ? mb_substr($_nameRaw, -1) : '';
// LordIcon icon pool for atouts
$_whyIcons = [
  'https://cdn.lordicon.com/kkvxgpti.json',
  'https://cdn.lordicon.com/lupuorrc.json',
  'https://cdn.lordicon.com/gjjvytyq.json',
  'https://cdn.lordicon.com/hpivxauj.json',
  'https://cdn.lordicon.com/fhtaaxkp.json',
  'https://cdn.lordicon.com/dwoxxgps.json',
  'https://cdn.lordicon.com/oqdgtaxg.json',
  'https://cdn.lordicon.com/msoeawqm.json',
];
// Gradient palettes for cards
$_cardGrads = [
  'linear-gradient(145deg,#7c3aed,#4f46e5)',
  'linear-gradient(145deg,#c026d3,#7c3aed)',
  'linear-gradient(145deg,#2563eb,#7c3aed)',
  'linear-gradient(145deg,#0891b2,#2563eb)',
  'linear-gradient(145deg,#d946ef,#db2777)',
  'linear-gradient(145deg,#4f46e5,#1d4ed8)',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta name="base-path" content="<?= defined('BASE_PATH') ? htmlspecialchars(BASE_PATH) : '' ?>">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $fullName ?> — Portfolio</title>
  <meta name="description" content="<?= htmlspecialchars(mb_substr($portfolio['bio'] ?? '', 0, 160)) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800;900&family=Instrument+Serif:ital@0;1&display=swap" rel="stylesheet">
  <!-- LordIcon animated icons -->
  <script src="https://cdn.lordicon.com/lordicon.js"></script>
  <!-- Lottie Player (LottieFiles) -->
  <script src="https://unpkg.com/@lottiefiles/lottie-player@2.0.8/dist/lottie-player.js"></script>
<style>
/* ══════════════════════════════════════════
   NOVA VIP — Norali.fr Style
   ══════════════════════════════════════════ */
:root {
  --bg:   #ffffff;
  --bg2:  #f7f6ff;
  --bg3:  #eeecfd;
  --surf: #f2f1fb;
  --bdr:  rgba(8,8,20,.09);
  --bdr2: rgba(8,8,20,.15);
  --txt:  #08080f;
  --txt2: #5a5a72;
  --txt3: #9494a8;
  --ac:   #8b29f0;
  --ac2:  #b06dff;
  --acl:  rgba(139,41,240,.09);
  --acb:  rgba(139,41,240,.22);
  --dk:   #09090f;
  --dk2:  #0f0f1a;
  --dkb:  rgba(255,255,255,.07);
  --dkb2: rgba(255,255,255,.14);
  --ff:   'Manrope', sans-serif;
  --r:    12px;
  --r2:   20px;
  --r3:   28px;
  --ease: cubic-bezier(.16,1,.3,1);
}
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
html{scroll-behavior:smooth;overflow-anchor:none}
body{font-family:var(--ff);background:var(--bg);color:var(--txt);overflow-x:hidden;line-height:1.6;overflow-anchor:none;font-weight:500}
a{color:inherit;text-decoration:none}
img{max-width:100%;display:block}
::-webkit-scrollbar{width:3px}
::-webkit-scrollbar-thumb{background:var(--ac);border-radius:2px}

/* ── LOTTIE hero overlay ── */
.lottie-hero-bg{
  position:absolute;top:0;left:0;width:100%;height:100%;
  pointer-events:none;z-index:1;opacity:.55;overflow:hidden;
}
.lottie-hero-bg lottie-player{width:100%;height:100%;object-fit:cover}

/* ── Texte hero animé ── */
.hero-name-wrap{position:relative;display:inline-block}
.hero-name-lord{
  position:absolute;top:-18px;right:-28px;
  pointer-events:none;z-index:10;
}

/* PROGRESS BAR */
#pbar{position:fixed;top:0;left:0;height:2.5px;background:linear-gradient(90deg,var(--ac),var(--ac2));z-index:9999;width:0;transition:width .1s}

/* ══ NAV — fidèle norali.fr ══ */
.nav{
  position:fixed;top:20px;left:50%;transform:translateX(-50%);
  z-index:500;display:flex;align-items:center;gap:4px;
  background:#fff;border:1px solid var(--bdr2);border-radius:100px;
  padding:8px 8px 8px 24px;
  box-shadow:0 2px 16px rgba(0,0,0,.07);
  transition:box-shadow .3s var(--ease);white-space:nowrap;
}
.nav.scrolled{box-shadow:0 6px 40px rgba(0,0,0,.12)}
.nav-logo{font-size:1.1rem;font-weight:700;letter-spacing:-.03em;margin-right:6px;display:flex;align-items:baseline;gap:0;max-width:40%;overflow:hidden;white-space:nowrap;flex-shrink:1;min-width:0}
.nav-logo-first,.nav-logo-mid,.nav-logo-last{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:inline-block;max-width:100%}
.nav-logo-first{color:var(--txt)}
.nav-logo-mid{
  background:linear-gradient(90deg,var(--txt) 0%,var(--ac) 40%,var(--ac2) 70%,var(--txt) 100%);
  -webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;
  background-size:200% auto;animation:logoGrad 4s linear infinite;
}
/* Gradient animé appliqué à tous les noms dans la page */
.name-grad{
  background:linear-gradient(90deg,var(--txt) 0%,var(--ac) 40%,var(--ac2) 70%,var(--txt) 100%);
  -webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;
  background-size:200% auto;animation:logoGrad 4s linear infinite;display:inline;
}
/* Variante footer (fond sombre) */
.name-grad-footer{
  background:linear-gradient(90deg,var(--ac) 0%,var(--ac2) 45%,#d4a0ff 70%,var(--ac) 100%);
  -webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;
  background-size:200% auto;animation:logoGrad 5s linear infinite;
}
.nav-logo-last{color:var(--txt)}
.nav-logo-dot{color:var(--ac);-webkit-text-fill-color:var(--ac)}
.nav-links a.nav-active{color:var(--ac)!important;background:var(--acl)!important}
.nav-links a.nav-active:not(.nav-cta){position:relative}
@keyframes logoGrad{0%{background-position:0% 50%}100%{background-position:200% 50%}}
.nav-links{display:flex;gap:2px;align-items:center}
.nav-links a{font-size:.79rem;font-weight:600;color:var(--txt2);padding:8px 14px;border-radius:100px;transition:.2s}
.nav-links a:hover{color:var(--txt);background:var(--surf)}
.nav-cta{background:var(--txt)!important;color:#fff!important;font-weight:700!important;padding:10px 22px!important;border-radius:100px!important;font-size:.79rem!important;transition:all .25s!important}
.nav-cta:hover{background:var(--ac)!important}
.nav-burger{display:none;flex-direction:column;gap:5px;cursor:pointer;padding:9px;border-radius:50%;background:var(--surf);margin-left:4px;border:none}
.nav-burger span{width:18px;height:1.5px;background:var(--txt);display:block;transition:.3s;border-radius:2px}
.nav-burger.open span:nth-child(1){transform:rotate(45deg) translate(4.5px,4.5px)}
.nav-burger.open span:nth-child(2){opacity:0}
.nav-burger.open span:nth-child(3){transform:rotate(-45deg) translate(4.5px,-4.5px)}

/* MOBILE NAV */
.mnav{display:none;position:fixed;inset:0;background:rgba(255,255,255,.97);backdrop-filter:blur(20px);z-index:490;flex-direction:column;align-items:center;justify-content:center;gap:6px}
.mnav.open{display:flex;animation:fadeIn .25s ease}
.mnav a{font-size:clamp(2rem,8vw,3.5rem);font-weight:700;color:var(--txt2);letter-spacing:-.04em;transition:.2s}
.mnav a:hover{color:var(--ac)}
.mnav-close{position:absolute;top:24px;right:24px;width:42px;height:42px;display:flex;align-items:center;justify-content:center;border-radius:50%;border:1.5px solid var(--bdr2);cursor:pointer;color:var(--txt2);font-size:1rem;background:none}
.nav.nav-compact .nav-links{display:none}
.nav.nav-compact .nav-burger{display:flex;margin-left:4px}

/* SECTION BASE */
.section{padding:clamp(80px,10vw,120px) clamp(20px,6vw,80px);position:relative}
.section-inner{max-width:1200px;margin:0 auto}
.section-alt{background:var(--bg2)}
.sec-badge{
  display:inline-flex;align-items:center;gap:7px;
  background:var(--acl);border:1px solid var(--acb);
  border-radius:100px;padding:6px 18px;
  font-size:.7rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--ac);margin-bottom:20px
}
.sec-badge-dot{width:5px;height:5px;border-radius:50%;background:var(--ac)}
.sec-title{font-size:clamp(2rem,5vw,3.8rem);font-weight:700;letter-spacing:-.04em;line-height:1.05;margin-bottom:20px}
.sec-title em{font-style:normal;color:var(--ac)}
.sec-sub{font-size:1rem;color:var(--txt2);line-height:1.8;max-width:520px}

/* ══ HERO ══ */
.hero{
  min-height:100svh;display:flex;align-items:center;
  padding:100px 5% 60px;position:relative;overflow:hidden;
}
.hero::before{
  content:'';position:absolute;inset:0;z-index:0;
  background:radial-gradient(ellipse 80% 60% at 50% -5%,rgba(139,41,240,.08) 0%,transparent 60%);
  pointer-events:none;
}
.hero::after{
  content:'';position:absolute;inset:0;z-index:0;
  background-image:radial-gradient(circle,rgba(139,41,240,.055) 1px,transparent 1px);
  background-size:26px 26px;pointer-events:none;
}
.hero-layout{
  position:relative;z-index:2;
  display:grid;grid-template-columns:1.05fr .95fr;
  align-items:stretch;gap:clamp(30px,5vw,70px);max-width:1280px;margin:0 auto;width:100%;
}
.hero-side{display:flex;align-items:flex-end;justify-content:flex-end}
.hero-side.right{justify-content:flex-start}
.hero-text{text-align:left;order:1;display:flex;flex-direction:column;min-width:0}

/* Colonne photo (droite) */
.hero-photo-col{display:flex;flex-direction:column;align-items:center;text-align:center;order:2}
.hero-photo-wrap{
  position:relative;width:100%;max-width:360px;aspect-ratio:4/5;border-radius:var(--r3);overflow:hidden;
  background:var(--bg3);border:1.5px solid var(--bdr);
  box-shadow:0 28px 80px rgba(0,0,0,.14);
  opacity:0;animation:fadeUp .9s var(--ease) .2s forwards
}
.hero-photo-wrap img{width:100%;height:100%;object-fit:cover;object-position:top}
.hero-photo-init{width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:5rem;font-weight:700;color:rgba(139,41,240,.16)}
.hero-photo-col .hero-btns{justify-content:center;margin-bottom:0;margin-top:auto;padding-top:24px;flex-wrap:nowrap;white-space:nowrap}

/* Badge */
.hero-badge{
  display:inline-flex;align-items:center;gap:8px;
  background:#fff;border:1px solid var(--bdr2);border-radius:100px;
  padding:8px 20px;font-size:.78rem;font-weight:600;color:var(--txt);
  margin-bottom:28px;box-shadow:0 2px 14px rgba(0,0,0,.06);
  opacity:0;animation:fadeUp .8s var(--ease) .2s forwards
}
.hero-badge-tag{background:var(--ac);color:#fff;font-size:.62rem;font-weight:700;letter-spacing:.08em;padding:3px 9px;border-radius:100px}

/* Headings */
.hero-h1{
  font-size:clamp(2.2rem,6vw,5.2rem);font-weight:700;
  letter-spacing:-.05em;line-height:1;color:var(--txt);
  white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%;
  opacity:0;animation:fadeUp .9s var(--ease) .32s forwards;margin-bottom:6px
}
.hero-h1 em{font-style:normal;color:var(--ac);display:inline;margin-left:.28em}
.hero-role{
  font-size:clamp(1rem,2.2vw,1.5rem);font-weight:700;
  letter-spacing:-.02em;color:var(--txt2);
  opacity:0;animation:fadeUp .9s var(--ease) .42s forwards;margin-bottom:18px
}
.hero-sub{
  font-size:clamp(.9rem,1.8vw,1.05rem);color:var(--txt2);line-height:1.8;
  max-width:520px;margin:0 0 36px;
  opacity:0;animation:fadeUp .9s var(--ease) .52s forwards
}
.hero-btns{
  display:flex;gap:12px;justify-content:center;flex-wrap:wrap;
  opacity:0;animation:fadeUp .9s var(--ease) .62s forwards;margin-bottom:24px
}
.btn-dark{
  display:inline-flex;align-items:center;gap:8px;
  background:linear-gradient(135deg,#1a0533 0%,#3b1074 50%,#7c3aed 100%);
  color:#fff;border-radius:100px;padding:15px 32px;
  font-size:.9rem;font-weight:700;transition:all .35s var(--ease);
  box-shadow:0 4px 24px rgba(139,41,240,.35),0 2px 8px rgba(0,0,0,.2);
  position:relative;overflow:hidden;
}
.btn-dark::after{
  content:'';position:absolute;inset:0;
  background:linear-gradient(135deg,#8b29f0 0%,#b06dff 100%);
  opacity:0;transition:opacity .35s;border-radius:100px;
}
.btn-dark:hover::after{opacity:1}
.btn-dark>*{position:relative;z-index:1}
.btn-dark:hover{transform:translateY(-2px);box-shadow:0 12px 40px rgba(139,41,240,.5)}
.btn-outline{
  display:inline-flex;align-items:center;gap:8px;background:transparent;color:var(--txt);
  border:1.5px solid var(--bdr2);border-radius:100px;padding:14px 28px;
  font-size:.88rem;font-weight:600;transition:all .35s var(--ease);
  position:relative;overflow:hidden;
}
.btn-outline::before{
  content:'';position:absolute;inset:0;border-radius:100px;
  background:linear-gradient(135deg,rgba(139,41,240,.08),rgba(176,109,255,.08));
  opacity:0;transition:opacity .35s;
}
.btn-outline:hover::before{opacity:1}
.btn-outline:hover{border-color:var(--ac);color:var(--ac);transform:translateY(-2px)}
.hero-bullets{
  display:flex;gap:20px;justify-content:flex-start;flex-wrap:wrap;
  margin-top:auto;padding-top:24px;
  opacity:0;animation:fadeUp .9s var(--ease) .72s forwards
}
.hero-bullet{display:inline-flex;align-items:center;gap:8px;font-size:.88rem;color:var(--txt);font-weight:700}
.hb-dot{width:18px;height:18px;background:var(--ac);border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.hb-dot::after{content:'✓';font-size:.55rem;color:#fff;font-weight:900}

/* Laptop device */
.laptop{width:clamp(150px,20vw,270px);animation:devFloat 6s ease-in-out infinite}
.laptop-screen{
  width:100%;aspect-ratio:16/10;border-radius:7px 7px 2px 2px;
  background:linear-gradient(135deg,#e4e3f2,#ccc9e8);
  border:1.5px solid rgba(0,0,0,.1);overflow:hidden;
  box-shadow:0 20px 60px rgba(0,0,0,.12),inset 0 1px 0 rgba(255,255,255,.5)
}
.laptop-screen img{width:100%;height:100%;object-fit:cover;object-position:top}
.laptop-screen-init{width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:3rem;font-weight:700;color:rgba(139,41,240,.18)}
.laptop-hinge{width:calc(100% + 20px);height:8px;background:linear-gradient(rgba(0,0,0,.05),rgba(0,0,0,.1));margin:-1px -10px 0}
.laptop-base{width:calc(100% + 40px);height:12px;background:linear-gradient(#d4d3e6,#c0bfd4);border-radius:0 0 6px 6px;margin:0 -20px}

/* Phone device */
.phone{width:clamp(65px,8vw,105px);animation:phoneFloat 5s ease-in-out 1s infinite}
.phone-body{
  width:100%;aspect-ratio:9/19;border-radius:20px;
  background:linear-gradient(145deg,#1a1a2e,#0d0d20);
  border:2px solid rgba(0,0,0,.2);overflow:hidden;position:relative;
  box-shadow:0 20px 60px rgba(0,0,0,.2)
}
.phone-notch{position:absolute;top:8px;left:50%;transform:translateX(-50%);width:36%;height:5px;background:rgba(0,0,0,.5);border-radius:3px;z-index:2}
.phone-body img{width:100%;height:100%;object-fit:cover;object-position:top}
.phone-body-init{width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:1.4rem;font-weight:700;color:rgba(139,41,240,.5)}

/* ══ SCROLL BANDS ══ */
.scroll-bands{overflow:hidden;position:relative;padding:40px 0;background:var(--bg2)}
.scroll-bands::before,.scroll-bands::after{content:'';position:absolute;top:0;bottom:0;width:120px;z-index:2;pointer-events:none}
.scroll-bands::before{left:0;background:linear-gradient(90deg,var(--bg2),transparent)}
.scroll-bands::after{right:0;background:linear-gradient(-90deg,var(--bg2),transparent)}
.scroll-band{display:flex;gap:14px;margin-bottom:14px;width:max-content}
.scroll-band.fwd{animation:scrollRight 28s linear infinite}
.scroll-band.rev{animation:scrollLeft 32s linear infinite}
.scroll-band-img{width:250px;height:145px;border-radius:var(--r2);background:var(--surf);border:1px solid var(--bdr);overflow:hidden;flex-shrink:0;position:relative}
.scroll-band-img img{width:100%;height:100%;object-fit:cover;transition:transform .6s var(--ease)}
.scroll-band-img:hover img{transform:scale(1.05)}
.scroll-band-label{position:absolute;bottom:0;left:0;right:0;padding:10px 12px;background:linear-gradient(to top,rgba(0,0,0,.65),transparent);font-size:.74rem;font-weight:700;color:#fff}

/* ══ ABOUT ══ */
.about-grid{display:grid;grid-template-columns:1fr 1.6fr;gap:clamp(40px,6vw,80px);align-items:center}
.about-photo-wrap{
  position:relative;aspect-ratio:4/5;border-radius:var(--r3);overflow:hidden;
  background:var(--bg3);border:1.5px solid var(--bdr);
  box-shadow:0 28px 80px rgba(0,0,0,.1)
}
.about-photo-wrap img{width:100%;height:100%;object-fit:cover;object-position:top}
.about-photo-init{width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:6rem;font-weight:700;color:rgba(139,41,240,.12)}
.about-photo-badge{
  position:absolute;bottom:20px;left:50%;transform:translateX(-50%);
  background:rgba(255,255,255,.94);backdrop-filter:blur(14px);
  border:1px solid var(--bdr);border-radius:var(--r);
  padding:10px 20px;white-space:nowrap;text-align:center;
  box-shadow:0 8px 32px rgba(0,0,0,.1)
}
.about-photo-badge strong{font-size:1.7rem;font-weight:700;color:var(--ac);letter-spacing:-.03em}
.about-photo-badge span{display:block;font-size:.64rem;color:var(--txt2);letter-spacing:.1em;text-transform:uppercase;margin-top:2px}
.about-stats{display:flex;gap:0;border:1.5px solid var(--bdr);border-radius:var(--r);overflow:hidden;margin-bottom:28px}
.astat{flex:1;padding:16px 10px;text-align:center;border-right:1.5px solid var(--bdr)}
.astat:last-child{border-right:none}
.astat-val{font-size:1.8rem;font-weight:700;color:var(--ac);letter-spacing:-.04em}
.astat-lbl{font-size:.62rem;color:var(--txt3);letter-spacing:.1em;text-transform:uppercase;margin-top:2px}
.about-bio{font-size:.98rem;color:var(--txt2);line-height:1.85;margin-bottom:28px}

/* ══ SKILLS — DARK ORBITAL (plan horizontal) ══ */
.orbit-section{
  background:linear-gradient(135deg,#07030f 0%,#0f0520 25%,#1a0835 50%,#120630 75%,#08040f 100%);
  position:relative;overflow:hidden;
  padding:clamp(80px,10vw,120px) clamp(20px,6vw,80px);
}
/* Nom de l'utilisateur en filigrane */
.orbit-watermark{
  position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);
  font-size:clamp(70px,16vw,210px);font-weight:700;letter-spacing:-.06em;
  text-transform:uppercase;white-space:nowrap;pointer-events:none;user-select:none;
  line-height:1;z-index:1;
  /* Dégradé de base : lettres semi-visibles sur fond sombre */
  background:linear-gradient(
    105deg,
    rgba(255,255,255,.06)  0%,
    rgba(255,255,255,.06)  38%,
    rgba(176,109,255,.70)  46%,
    rgba(220,180,255,.95)  50%,
    rgba(176,109,255,.70)  54%,
    rgba(255,255,255,.06)  62%,
    rgba(255,255,255,.06)  100%
  );
  background-size:250% 100%;
  -webkit-background-clip:text;
  background-clip:text;
  -webkit-text-fill-color:transparent;
  animation:wmShimmer 5s linear infinite;
}
@keyframes wmShimmer{
  0%   { background-position: 140% 0 }
  100% { background-position: -40% 0 }
}
.orbit-inner{position:relative;z-index:2;max-width:1200px;margin:0 auto}
.orbit-head{text-align:center;margin-bottom:clamp(40px,6vw,60px)}
.orbit-badge{
  display:inline-flex;align-items:center;gap:7px;
  background:rgba(139,41,240,.14);border:1px solid rgba(139,41,240,.3);
  border-radius:100px;padding:6px 18px;font-size:.7rem;font-weight:700;
  letter-spacing:.12em;text-transform:uppercase;color:var(--ac2);margin-bottom:20px
}
.orbit-badge-dot{width:5px;height:5px;border-radius:50%;background:var(--ac2);animation:pulse 2s infinite}
.orbit-title{font-size:clamp(2rem,5vw,3.5rem);font-weight:700;letter-spacing:-.04em;line-height:1.05;color:#fff;margin-bottom:12px}
.orbit-title em{font-style:normal;color:var(--ac2)}
.orbit-sub{font-size:1rem;color:rgba(255,255,255,.45);line-height:1.75;max-width:460px;margin:0 auto}

/* Container orbital */
.orbit-container{
  position:relative;width:100%;max-width:700px;height:440px;margin:0 auto
}
/* Soleil central */
.orbit-sun{
  position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);
  width:84px;height:84px;border-radius:50%;overflow:hidden;
  background:radial-gradient(circle,rgba(139,41,240,.95) 0%,rgba(70,10,160,.6) 65%,transparent 100%);
  box-shadow:0 0 0 14px rgba(139,41,240,.07),0 0 60px rgba(139,41,240,.45),0 0 110px rgba(139,41,240,.18);
  border:2px solid rgba(139,41,240,.45);z-index:10;
  animation:sunPulse 3.5s ease-in-out infinite
}
.orbit-sun img{width:100%;height:100%;object-fit:cover;object-position:top}
.orbit-sun-init{width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:1.9rem;font-weight:700;color:rgba(255,255,255,.85)}
/* Orbit ring SVG */
.orbit-ring-svg{position:absolute;top:0;left:0;width:100%;height:100%;pointer-events:none;z-index:1;overflow:visible}

/* Squelette de chargement (affiché tant que l'orbite n'est pas prête) */
.orbit-skeleton{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;z-index:0;pointer-events:none;transition:opacity .45s ease}
.orbit-skel-ring{position:absolute;width:60%;aspect-ratio:1;border-radius:50%;border:1.5px dashed rgba(139,41,240,.28);animation:orbitSkelPulse 1.7s ease-in-out infinite}
.orbit-skel-ring-2{width:38%;animation-delay:.3s;border-color:rgba(176,109,255,.22)}
@keyframes orbitSkelPulse{0%,100%{opacity:.35;transform:scale(.94)}50%{opacity:.8;transform:scale(1)}}

.orbit-node{transition:opacity .35s linear}
/* Cartes compétences (positionnées par JS) */
.orbit-node{
  position:absolute;
  background:linear-gradient(135deg,rgba(28,18,52,.94),rgba(10,8,26,.96));
  border:1px solid rgba(139,41,240,.3);border-radius:14px;
  padding:10px 16px 10px 12px;font-size:.73rem;font-weight:700;
  color:rgba(255,255,255,.9);white-space:nowrap;
  backdrop-filter:blur(16px);
  box-shadow:0 4px 24px rgba(0,0,0,.5),0 0 0 1px rgba(139,41,240,.1),inset 0 1px 0 rgba(255,255,255,.06);
  pointer-events:none;display:flex;align-items:center;gap:7px;
}
.orbit-node::before{
  content:'';width:5px;height:5px;border-radius:50%;background:var(--ac2);
  flex-shrink:0;box-shadow:0 0 7px var(--ac2),0 0 14px rgba(176,109,255,.4)
}
/* Mobile : cartes compétences animées */
.orbit-pills-mob{display:none;flex-wrap:wrap;gap:10px;justify-content:center;margin-top:28px;padding:0 8px}
.orbit-pill-mob{
  display:inline-flex;align-items:center;gap:8px;
  background:linear-gradient(135deg,rgba(28,18,52,.94),rgba(10,8,26,.96));
  border:1px solid rgba(139,41,240,.3);border-radius:14px;
  padding:11px 18px;font-size:.8rem;font-weight:700;
  color:rgba(255,255,255,.88);
  box-shadow:0 4px 20px rgba(0,0,0,.4),0 0 0 1px rgba(139,41,240,.08);
  animation:mobSkillFloat 3.5s ease-in-out infinite;
}
.orbit-pill-mob:nth-child(2n){animation-delay:-1.2s}
.orbit-pill-mob:nth-child(3n){animation-delay:-2.4s}
.orbit-pill-mob:nth-child(4n){animation-delay:-.6s}
.orbit-pill-mob:nth-child(5n){animation-delay:-1.8s}
.orbit-pill-mob::before{
  content:'';width:5px;height:5px;border-radius:50%;background:var(--ac2);
  flex-shrink:0;box-shadow:0 0 6px var(--ac2)
}

/* Langues dans section sombre */
.lang-row-dk{display:flex;flex-wrap:wrap;gap:8px;justify-content:center;margin-top:36px}
.lang-pill-dk{display:inline-flex;align-items:center;gap:6px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.08);border-radius:8px;padding:8px 16px;font-size:.82rem;color:rgba(255,255,255,.55)}
.lang-pill-dk strong{color:rgba(255,255,255,.82);font-weight:700}

/* ══ SECTION LANGUES — Défilement automatique horizontal ══ */
.lang-section{
  padding:clamp(70px,9vw,110px) 0;
  background:linear-gradient(180deg,#f7f6ff 0%,#eeecfd 50%,#f7f6ff 100%);
  overflow:hidden;position:relative;
}
.lang-section::before{
  content:'';position:absolute;inset:0;
  background-image:radial-gradient(circle,rgba(139,41,240,.04) 1px,transparent 1px);
  background-size:22px 22px;pointer-events:none;
}
.lang-section-head{
  text-align:center;padding:0 clamp(20px,5vw,60px);
  margin-bottom:clamp(32px,5vw,52px);position:relative;z-index:2;
}
/* Bandes de défilement langues */
.lang-scroll-wrap{
  position:relative;width:100%;overflow:hidden;
}
.lang-scroll-wrap::before,.lang-scroll-wrap::after{
  content:'';position:absolute;top:0;bottom:0;width:clamp(60px,12vw,180px);z-index:3;pointer-events:none;
}
.lang-scroll-wrap::before{left:0;background:linear-gradient(90deg,#f3f1fd,transparent)}
.lang-scroll-wrap::after{right:0;background:linear-gradient(-90deg,#f3f1fd,transparent)}
.lang-track{
  display:flex;gap:16px;width:max-content;
  /* Défilement vers la gauche (comme une euro-bande) */
  animation:langScroll 20s linear infinite;
}
.lang-track.track2{
  animation:langScroll 26s linear infinite reverse;
  margin-top:16px;
}
/* Pause au hover pour l'accessibilité */
.lang-scroll-wrap:hover .lang-track{animation-play-state:paused}

@keyframes langScroll{
  0%{transform:translateX(0)}
  100%{transform:translateX(-50%)}
}

/* Carte langue individuelle */
.lang-card{
  flex-shrink:0;
  display:flex;align-items:center;gap:14px;
  background:#fff;
  border:1.5px solid rgba(139,41,240,.12);
  border-radius:20px;
  padding:16px 24px;
  box-shadow:0 4px 20px rgba(139,41,240,.06),0 1px 4px rgba(0,0,0,.04);
  position:relative;overflow:hidden;
  transition:border-color .3s,box-shadow .3s,transform .3s;
  min-width:200px;
  cursor:default;
}
.lang-card:hover{
  border-color:rgba(139,41,240,.35);
  box-shadow:0 12px 40px rgba(139,41,240,.14);
  transform:translateY(-4px);
}
.lang-card::before{
  content:'';position:absolute;top:-30px;right:-30px;width:80px;height:80px;
  border-radius:50%;background:radial-gradient(circle,rgba(139,41,240,.07),transparent);
  pointer-events:none;
}
.lang-flag{
  font-size:2.2rem;line-height:1;flex-shrink:0;
  filter:drop-shadow(0 2px 6px rgba(0,0,0,.12));
}
.lang-info{display:flex;flex-direction:column;gap:3px;justify-content:center}
.lang-name{font-size:1rem;font-weight:700;color:var(--txt);letter-spacing:-.02em}

/* Animation d'entrée section */
.lang-section.in-view .lang-track{
  animation-play-state:running;
}

@media(max-width:768px){
  .lang-card{min-width:160px;padding:12px 18px}
  .lang-flag{font-size:1.8rem}
  .lang-name{font-size:.9rem}
}

/* ══ POURQUOI MOI — Gradient Cards Norali Style ══ */
.why-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:20px;margin-top:48px}
.why-card{
  border-radius:28px;
  padding:0 0 28px;
  position:relative;overflow:hidden;
  color:#fff;
  min-height:260px;
  display:flex;flex-direction:column;justify-content:flex-end;
  transition:transform .45s var(--ease),box-shadow .45s,filter .3s;
  cursor:default;
}
.why-card:hover{
  transform:translateY(-14px) scale(1.025);
  box-shadow:0 32px 80px rgba(0,0,0,.28);
  filter:brightness(1.06);
}
.why-card::before{
  content:'';position:absolute;inset:0;
  background:linear-gradient(to top,rgba(0,0,0,.4) 0%,rgba(0,0,0,.08) 50%,transparent 100%);
  z-index:1;border-radius:28px;
}
.why-card-icon{
  position:absolute;top:24px;left:24px;z-index:3;
  width:64px;height:64px;
  background:rgba(255,255,255,.18);
  border-radius:18px;
  display:flex;align-items:center;justify-content:center;
  backdrop-filter:blur(8px);
  border:1px solid rgba(255,255,255,.28);
  transition:transform .4s var(--ease),background .3s;
}
.why-card:hover .why-card-icon{transform:scale(1.1) rotate(-5deg);background:rgba(255,255,255,.28)}
.why-card-glow{
  position:absolute;top:0;left:0;right:0;height:180px;z-index:0;
  background:radial-gradient(ellipse at 20% 0%,rgba(255,255,255,.18) 0%,transparent 65%);
  pointer-events:none;
}
.why-card-content{position:relative;z-index:2;padding:100px 24px 28px}
.why-num{
  font-size:4.5rem;font-weight:700;
  color:rgba(255,255,255,.08);
  line-height:1;
  position:absolute;right:14px;bottom:16px;z-index:0;
  pointer-events:none;user-select:none;
  transition:color .4s;
}
.why-card:hover .why-num{color:rgba(255,255,255,.14)}
.why-title{font-size:1.08rem;font-weight:700;color:#fff;margin-bottom:8px;text-shadow:0 1px 8px rgba(0,0,0,.2)}
.why-desc{font-size:.83rem;color:rgba(255,255,255,.82);line-height:1.72}

/* ══ PARCOURS — CREATIVE: Chronicle Card Grid ══ */
/* Remplace la timeline classique par des cartes en mosaïque */
.chron-tabs{display:flex;gap:8px;margin-top:40px;margin-bottom:28px;flex-wrap:wrap}
.chron-tab{
  padding:9px 22px;border-radius:100px;font-size:.8rem;font-weight:700;
  cursor:pointer;border:1.5px solid var(--bdr);color:var(--txt2);
  transition:.2s;background:transparent;font-family:var(--ff)
}
.chron-tab:hover{border-color:var(--ac);color:var(--ac)}
.chron-tab.active{background:var(--ac);color:#fff;border-color:var(--ac)}
.chron-panel{display:none}
.chron-panel.active{display:grid;grid-template-columns:repeat(2,1fr);gap:16px}
.chron-card{
  background:#fff;border:1.5px solid var(--bdr);border-radius:var(--r2);
  padding:26px;position:relative;overflow:hidden;
  transition:border-color .3s,box-shadow .3s,transform .3s var(--ease)
}
.chron-card:hover{border-color:var(--ac);box-shadow:0 12px 40px rgba(139,41,240,.08);transform:translateY(-4px)}
/* Grand chiffre en filigrane */
.chron-card-year{
  position:absolute;right:14px;top:50%;transform:translateY(-50%);
  font-size:5.5rem;font-weight:700;color:rgba(139,41,240,.04);
  letter-spacing:-.04em;pointer-events:none;user-select:none;line-height:1
}
.chron-type{display:inline-flex;align-items:center;gap:5px;font-size:.64rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;padding:4px 12px;border-radius:100px;margin-bottom:12px}
.chron-type.form{background:var(--acl);color:var(--ac)}
.chron-type.exp{background:rgba(0,0,0,.04);color:var(--txt2)}
.chron-period{font-size:.7rem;font-weight:700;color:var(--ac);margin-bottom:5px;letter-spacing:.08em}
.chron-title{font-size:1.02rem;font-weight:700;color:var(--txt);margin-bottom:5px}
.chron-org{font-size:.83rem;color:var(--txt2);margin-bottom:8px}
.chron-desc{font-size:.81rem;color:var(--txt3);line-height:1.7}
.chron-badge{display:inline-block;background:var(--acl);border:1px solid var(--acb);color:var(--ac);font-size:.64rem;font-weight:700;padding:3px 10px;border-radius:4px;margin-top:8px}
.chron-media{margin-top:12px;border-radius:8px;overflow:hidden;max-width:130px;border:1px solid var(--bdr)}
.chron-media img{width:100%;display:block}

/* ── Parcours year connectors ── */
.chron-connector{
  display:flex;align-items:center;justify-content:center;
  padding:6px 0;position:relative;height:52px;
}
.chron-connector-wire{
  position:absolute;left:50%;top:0;bottom:0;
  width:2px;background:linear-gradient(var(--ac),var(--ac2));
  transform:translateX(-50%);border-radius:2px;
  animation:wireGlow 2s ease-in-out infinite;
}
@keyframes wireGlow{
  0%,100%{box-shadow:0 0 4px var(--ac),0 0 8px rgba(139,41,240,.3)}
  50%{box-shadow:0 0 8px var(--ac2),0 0 20px rgba(139,41,240,.6)}
}
.chron-connector-year-badge{
  position:relative;z-index:2;
  display:inline-flex;align-items:center;gap:6px;
  background:#fff;border:1.5px solid var(--acb);
  border-radius:100px;padding:4px 14px 4px 12px;
  box-shadow:0 4px 16px rgba(139,41,240,.12);
}
.chron-conn-y1,.chron-conn-y2{
  font-size:.66rem;font-weight:700;color:var(--ac);letter-spacing:.08em;
}
/* chron card entrance animation */
.chron-card-anim.vis{
  animation:chronIn .6s var(--ease) both;
}
@keyframes chronIn{
  0%{opacity:0;transform:translateY(20px) scale(.97)}
  100%{opacity:1;transform:none}
}

/* ── WhatsApp contact icon animation ── */
@keyframes waIconPulse{
  0%,100%{transform:scale(1)}
  50%{transform:scale(1.08)}
}
.c-wa-illus{
  display:flex;align-items:center;justify-content:center;
  background:rgba(37,211,102,.12);border-radius:50%;
  width:64px;height:64px;flex-shrink:0;
}

/* ══ PROJETS — CREATIVE: Feature Hero + Grid mosaïque ══ */
/* Premier projet = bannière hero pleine largeur, reste = grille */
.proj-hero{
  position:relative;border-radius:var(--r3);overflow:hidden;
  margin-bottom:20px;aspect-ratio:21/8;min-height:200px;
  background:linear-gradient(135deg,var(--dk),var(--dk2));
  border:1px solid var(--bdr);cursor:default;
  transition:box-shadow .4s
}
.proj-hero:hover{box-shadow:0 24px 80px rgba(0,0,0,.14)}
.proj-hero-img{position:absolute;inset:0}
.proj-hero-img img{width:100%;height:100%;object-fit:cover;transition:transform .8s var(--ease)}
.proj-hero-img .pfv-img,.proj-img .pfv-img{object-fit:contain;transform:none}
.proj-hero-img .pfv-prev.is-yt .pfv-img,.proj-img .pfv-prev.is-yt .pfv-img{height:auto;object-fit:cover}
.proj-hero:hover .proj-hero-img .pfv-img,.proj-card:hover .proj-img .pfv-img{transform:scale(1.03)}
.proj-hero:hover .proj-hero-img img{transform:scale(1.04)}
.proj-hero-overlay{
  position:absolute;inset:0;
  background:linear-gradient(to right,rgba(9,9,15,.82) 0%,rgba(9,9,15,.22) 55%,transparent 100%);
  display:flex;align-items:flex-end;padding:36px
}
.proj-hero-body{max-width:420px}
.proj-hero-tag{display:inline-block;background:rgba(139,41,240,.85);color:#fff;font-size:.66rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;padding:4px 14px;border-radius:100px;margin-bottom:12px}
.proj-hero-title{font-size:clamp(1.4rem,3vw,2.2rem);font-weight:700;color:#fff;letter-spacing:-.03em;margin-bottom:10px}
.proj-hero-desc{font-size:.88rem;color:rgba(255,255,255,.62);line-height:1.65;margin-bottom:16px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.proj-hero-links{display:flex;gap:8px;flex-wrap:wrap}
.proj-hero-link{display:inline-flex;align-items:center;gap:5px;font-size:.78rem;font-weight:700;color:#fff;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.2);padding:7px 16px;border-radius:100px;transition:.2s;cursor:pointer;text-decoration:none}
.proj-hero-link:hover{background:var(--ac);border-color:var(--ac)}

.proj-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}
.proj-card{background:#fff;border-radius:18px;overflow:hidden;box-shadow:0 2px 20px rgba(0,0,0,.06);transition:transform .35s var(--ease),box-shadow .35s var(--ease);display:flex;flex-direction:column}
.proj-card:hover{transform:translateY(-10px);box-shadow:0 24px 64px rgba(139,41,240,.14)}
.proj-img{aspect-ratio:16/10;overflow:hidden;background:linear-gradient(135deg,#f0eeff,#e8e0ff);position:relative}
.proj-img img{width:100%;height:100%;object-fit:cover;transition:transform .5s var(--ease)}
.proj-card:hover .proj-img img{transform:scale(1.07)}
.proj-img-ph{width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:var(--ac);opacity:.4;background:linear-gradient(135deg,#ede9fe,#ddd6fe)}

/* ── Projet sans photo mais avec vidéo (YouTube/Vimeo ou upload) : lecture directe ── */
.proj-video-embed{position:absolute;inset:0;background:#0b0b14;overflow:hidden}
.proj-video-thumb{position:absolute;inset:0;background:#0b0b14 center/cover no-repeat;display:flex;align-items:center;justify-content:center;cursor:pointer;border:none;padding:0;width:100%;height:100%}
.proj-video-thumb::after{content:'';position:absolute;inset:0;background:rgba(10,8,25,.4);transition:.25s}
.proj-video-thumb:hover::after{background:rgba(10,8,25,.55)}
.proj-video-overlay{position:absolute;inset:0;z-index:2;background:transparent;display:flex;align-items:center;justify-content:center;cursor:pointer;border:none;padding:0;width:100%;height:100%}
.proj-video-overlay::after{content:'';position:absolute;inset:0;background:rgba(10,8,25,.28);transition:.25s}
.proj-video-overlay:hover::after{background:rgba(10,8,25,.42)}
.proj-video-play{position:relative;z-index:2;width:52px;height:52px;border-radius:50%;background:rgba(255,255,255,.95);display:flex;align-items:center;justify-content:center;color:var(--ac);box-shadow:0 8px 26px rgba(0,0,0,.35);transition:.25s}
.proj-video-thumb:hover .proj-video-play,.proj-video-overlay:hover .proj-video-play{transform:scale(1.1);background:#fff}
.proj-video-play svg{margin-left:3px}
.proj-hero-img .proj-video-play{width:72px;height:72px}
.proj-hero-img .proj-video-play svg{width:26px;height:26px}
.proj-video-el{width:100%;height:100%;object-fit:cover;background:#0b0b14;display:block}
.proj-video-iframe{position:absolute;inset:0;width:100%;height:100%;border:none;z-index:2}
.proj-video-loading{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(9,9,15,.55);z-index:4;transition:opacity .3s;pointer-events:none}
.proj-video-loading.hidden{opacity:0}
.proj-video-loading .proj-video-spin{width:30px;height:30px;border-radius:50%;border:3px solid rgba(255,255,255,.22);border-top-color:#fff;animation:novaSpin .8s linear infinite}
.proj-video-badge{position:absolute;top:8px;right:8px;z-index:3;background:rgba(0,0,0,.5);color:#fff;font-size:.62rem;font-weight:700;padding:3px 9px;border-radius:100px;backdrop-filter:blur(4px);letter-spacing:.03em}
.proj-video-iframe{background:#000}
.proj-img.is-vertical{aspect-ratio:4/5}
.proj-hero.proj-hero--video{aspect-ratio:auto;min-height:0;display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr);background:linear-gradient(135deg,var(--dk),var(--dk2))}
.proj-hero--video .proj-hero-img{position:relative;inset:auto;aspect-ratio:16/9;min-height:260px;background:#000}
.proj-hero--video.is-vertical .proj-hero-img{aspect-ratio:4/5;max-height:640px}
.proj-hero--video .proj-hero-overlay{position:relative;inset:auto;background:none;align-items:center;padding:32px}
.proj-hero--video .proj-hero-body{max-width:none}
@media(max-width:820px){.proj-hero.proj-hero--video{grid-template-columns:1fr}.proj-hero--video .proj-hero-img{min-height:0}.proj-hero--video .proj-hero-overlay{padding:22px 20px 26px;background:none}}

/* ── Diaporama images projet ── */
.proj-slideshow{position:absolute;inset:0;display:flex;overflow:hidden}
.proj-slide{position:absolute;inset:0;opacity:0;transition:opacity .6s ease}
.proj-slide.active{opacity:1}
.proj-slide img{width:100%;height:100%;object-fit:cover}
.proj-slide-dots{position:absolute;bottom:8px;left:50%;transform:translateX(-50%);display:flex;gap:5px;z-index:4}
.proj-slide-dot{width:6px;height:6px;border-radius:50%;background:rgba(255,255,255,.5);cursor:pointer;transition:.2s;border:none;padding:0}
.proj-slide-dot.active{background:#fff;width:18px;border-radius:3px}
.proj-slide-arrow{position:absolute;top:50%;transform:translateY(-50%);z-index:4;background:rgba(0,0,0,.35);border:none;color:#fff;width:28px;height:28px;border-radius:50%;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:.2s;backdrop-filter:blur(4px)}
.proj-slide-arrow:hover{background:rgba(0,0,0,.6)}
.proj-slide-arrow.prev{left:8px}
.proj-slide-arrow.next{right:8px}
.proj-slide-count{position:absolute;top:8px;right:8px;background:rgba(0,0,0,.45);color:#fff;font-size:.62rem;font-weight:700;padding:3px 8px;border-radius:100px;z-index:4;backdrop-filter:blur(4px)}
.proj-body{padding:22px 24px 20px;display:flex;flex-direction:column;gap:10px;flex:1}
.proj-cat{font-size:.65rem;font-weight:700;color:var(--ac);letter-spacing:.12em;text-transform:uppercase;opacity:.85}
.proj-title{font-size:1.05rem;font-weight:700;color:var(--txt);line-height:1.25;letter-spacing:-.02em}
.proj-desc{font-size:.8rem;color:var(--txt2);line-height:1.55;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;flex:1}
.proj-links{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:4px}
.proj-link-see{display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:100px;background:var(--ac);color:#fff;font-size:.75rem;font-weight:700;border:none;cursor:pointer;transition:.2s;letter-spacing:.02em;box-shadow:0 4px 16px rgba(139,41,240,.3)}
.proj-link-see:hover{background:var(--ac2);transform:translateY(-2px);box-shadow:0 8px 24px rgba(139,41,240,.4)}
.proj-link-video{display:inline-flex;align-items:center;gap:6px;padding:9px 16px;border-radius:100px;background:transparent;color:var(--ac);font-size:.75rem;font-weight:700;border:1.5px solid var(--acb);cursor:pointer;transition:.2s;letter-spacing:.02em}
.proj-link-video:hover{background:var(--acl);transform:translateY(-2px)}
.proj-hero-link-see{display:inline-flex;align-items:center;gap:7px;padding:11px 24px;border-radius:100px;background:#fff;color:var(--ac);font-size:.82rem;font-weight:700;border:none;cursor:pointer;transition:.2s;box-shadow:0 4px 20px rgba(0,0,0,.15)}
.proj-hero-link-see:hover{background:rgba(255,255,255,.9);transform:translateY(-2px);box-shadow:0 8px 30px rgba(0,0,0,.2)}
.proj-hero-link-video{display:inline-flex;align-items:center;gap:7px;padding:11px 22px;border-radius:100px;background:rgba(255,255,255,.12);color:#fff;font-size:.82rem;font-weight:700;border:1.5px solid rgba(255,255,255,.3);cursor:pointer;backdrop-filter:blur(6px);transition:.2s}
.proj-hero-link-video:hover{background:rgba(255,255,255,.22);transform:translateY(-2px)}

.fp-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;margin-top:48px}
.fp-card{background:#fff;border-radius:18px;overflow:hidden;box-shadow:0 2px 20px rgba(0,0,0,.06);transition:transform .35s var(--ease),box-shadow .35s var(--ease),border-color .3s;display:flex;flex-direction:column;position:relative;border:2px solid var(--bdr)}
.fp-card::before{content:'';position:absolute;top:0;left:0;right:0;height:4px;background:linear-gradient(90deg,var(--ac),var(--ac2),var(--ac));z-index:2}
.fp-card:hover{transform:translateY(-10px);box-shadow:0 24px 64px rgba(139,41,240,.14);border-color:var(--ac2)}
.fp-img{aspect-ratio:16/9;overflow:hidden;background:linear-gradient(135deg,#f0eeff,#e8e0ff);position:relative}
.fp-img img{width:100%;height:100%;object-fit:cover;transition:transform .5s var(--ease)}
.fp-card:hover .fp-img img{transform:scale(1.07)}
.fp-img-ph{width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:var(--ac);opacity:.4;background:linear-gradient(135deg,#ede9fe,#ddd6fe)}
.fp-body{padding:22px 24px 20px;display:flex;flex-direction:column;gap:10px;flex:1}
.fp-badge{display:inline-flex;align-items:center;gap:5px;font-size:.62rem;font-weight:700;color:var(--ac);letter-spacing:.12em;text-transform:uppercase;background:var(--acl);padding:4px 10px;border-radius:100px;width:fit-content}
.fp-title{font-size:1.05rem;font-weight:700;color:var(--txt);line-height:1.25;letter-spacing:-.02em}
.fp-desc{font-size:.8rem;color:var(--txt2);line-height:1.55;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;flex:1}
.fp-foot{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:4px;padding-top:14px;border-top:1px solid var(--bdr)}
.fp-prix{font-size:1rem;font-weight:700;color:var(--ac);letter-spacing:-.02em}
.fp-link{display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:100px;background:var(--ac);color:#fff;font-family:var(--ff);font-size:.75rem;font-weight:700;text-transform:uppercase;border:none;cursor:pointer;transition:.2s;letter-spacing:.06em;box-shadow:0 4px 16px rgba(139,41,240,.25);text-decoration:none}
.fp-link:hover{background:var(--ac2);transform:translateY(-2px);box-shadow:0 8px 24px rgba(139,41,240,.4)}
/* ══ PARCOURS DUAL — formations + expériences visibles en même temps ══ */
.parcours-dual{display:grid;grid-template-columns:1fr 2px 1fr;gap:0;margin-top:40px;align-items:start}

/* ── Parcours façon "ras" : timeline verticale simple ── */
.parcours-cols{display:grid;grid-template-columns:1fr 1fr;gap:clamp(32px,5vw,64px);width:100%;margin-top:40px}
.parcours-col-hd{font-size:.72rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--ac2);margin-bottom:24px;display:flex;align-items:center;gap:10px}
.timeline{position:relative;padding-left:32px}
.timeline::before{content:'';position:absolute;left:8px;top:6px;bottom:0;width:2px;background:linear-gradient(to bottom,var(--ac) 0%,var(--acb) 60%,transparent 100%)}
.timeline-glow{position:absolute;left:8px;top:0;transform:translate(-50%,-50%);width:9px;height:9px;border-radius:50%;background:radial-gradient(circle,#fff 0%,var(--ac2) 45%,var(--ac) 75%,transparent 100%);box-shadow:0 0 10px 3px var(--ac),0 0 22px 8px var(--acb);pointer-events:none;z-index:2;animation:tlGlowMove 3.2s ease-in-out infinite}
@keyframes tlGlowMove{0%{top:0%;opacity:0}8%{opacity:1}92%{opacity:1}100%{top:100%;opacity:0}}
.tl-item{position:relative;margin-bottom:22px}
.tl-dot{position:absolute;left:-32px;top:5px;width:16px;height:16px;border-radius:50%;background:var(--ac);border:2.5px solid var(--bg);box-shadow:0 0 0 4px var(--acb),0 0 14px 2px rgba(139,41,240,.55);transition:transform .2s;animation:tlDotPulse 2.6s ease-in-out infinite}
.tl-item:hover .tl-dot{transform:scale(1.3)}
.tl-dot.em{background:var(--ac2);box-shadow:0 0 0 4px rgba(176,109,255,.35),0 0 14px 2px rgba(176,109,255,.55)}
@keyframes tlDotPulse{0%,100%{box-shadow:0 0 0 4px var(--acb),0 0 14px 2px rgba(139,41,240,.55)}50%{box-shadow:0 0 0 6px var(--acb),0 0 20px 6px rgba(139,41,240,.75)}}
.tl-card{background:var(--surf);border:1px solid var(--bdr);border-radius:var(--r2);padding:18px 20px;transition:border-color .25s,box-shadow .25s}
.tl-card:hover{border-color:var(--bdr2);box-shadow:0 8px 24px rgba(0,0,0,.08)}
.tl-top{display:flex;align-items:flex-start;gap:10px;flex-wrap:wrap;margin-bottom:8px}
.tl-period{font-size:.68rem;font-weight:700;color:var(--ac2);background:var(--acl);padding:3px 10px;border-radius:20px;flex-shrink:0}
.tl-place{font-weight:700;font-size:.97rem;color:var(--txt)}
.tl-role{font-size:.84rem;color:var(--txt2);line-height:1.7}
.tl-diploma{display:inline-flex;align-items:center;gap:7px;margin-top:10px;font-size:.78rem;color:var(--ac);font-weight:600}
.tl-doc-btn{
  margin-top:12px;display:inline-flex;align-items:center;gap:7px;
  font-size:.74rem;font-weight:700;padding:7px 14px;border-radius:var(--r);
  background:var(--acl);border:1px solid var(--bdr);color:var(--ac2);
  transition:.2s;cursor:pointer;text-decoration:none;
}
.tl-doc-btn:hover{background:var(--acb);border-color:var(--bdr2)}
.tl-doc-thumb{margin-top:12px;position:relative;border-radius:var(--r);overflow:hidden;cursor:pointer;border:1px solid var(--bdr);max-width:220px;transition:.25s}
.tl-doc-thumb img{display:block;width:100%;height:110px;object-fit:cover}
.tl-doc-thumb-ph{height:110px;display:flex;align-items:center;justify-content:center;color:var(--ac);opacity:.4;background:linear-gradient(135deg,#ede9fe,#ddd6fe);cursor:default}
.tl-doc-thumb-zoom{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;gap:6px;background:rgba(20,10,35,.0);color:#fff;font-size:.72rem;font-weight:700;opacity:0;transition:.25s}
.tl-doc-thumb:hover{transform:translateY(-2px);box-shadow:0 10px 26px rgba(0,0,0,.18)}
.tl-doc-thumb:hover .tl-doc-thumb-zoom{opacity:1;background:rgba(20,10,35,.55)}
.tl-lightbox{position:fixed;inset:0;z-index:9999;background:rgba(10,6,20,.88);display:none;align-items:center;justify-content:center;padding:32px;backdrop-filter:blur(3px)}
.tl-lightbox.open{display:flex}
.tl-lightbox img{max-width:min(90vw,900px);max-height:88vh;border-radius:12px;box-shadow:0 30px 80px rgba(0,0,0,.5)}
.tl-lightbox-close{position:absolute;top:22px;right:28px;width:42px;height:42px;border-radius:50%;background:rgba(255,255,255,.1);border:1.5px solid rgba(255,255,255,.25);color:#fff;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:1.3rem;transition:.2s}
.tl-lightbox-close:hover{background:rgba(255,255,255,.2)}
.parcours-divider{background:linear-gradient(to bottom,transparent 0%,var(--acb) 15%,var(--ac) 50%,var(--acb) 85%,transparent 100%);margin:0 clamp(16px,3vw,36px);position:relative;border-radius:2px;min-height:300px}
.parcours-divider-dot{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:14px;height:14px;border-radius:50%;background:var(--ac);box-shadow:0 0 0 4px var(--acl),0 0 20px rgba(139,41,240,.5)}
.parcours-col-head{display:flex;align-items:center;gap:14px;margin-bottom:22px;padding-bottom:18px;border-bottom:1.5px solid var(--bdr)}
.parcours-col-icon{width:44px;height:44px;border-radius:12px;background:var(--acl);border:1.5px solid var(--acb);display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0}
.parcours-col-label{font-size:.65rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--ac);margin-bottom:3px}
.parcours-col-name{font-size:1.05rem;font-weight:700;color:var(--txt);letter-spacing:-.02em}
.parcours-col-items{display:flex;flex-direction:column;gap:14px}
.parcours-link-badge{display:inline-flex;align-items:center;gap:5px;font-size:.64rem;font-weight:700;color:var(--ac);margin-top:6px}

/* ══ SERVICES — Gradient Cards ══ */
.svc-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:20px;margin-top:48px}
.svc-card{
  border-radius:28px;
  padding:32px 28px 28px;
  position:relative;overflow:hidden;
  color:#fff;
  min-height:260px;
  display:flex;flex-direction:column;justify-content:flex-end;
  transition:transform .45s var(--ease),box-shadow .45s,filter .3s;
  cursor:default;
}
.svc-card:hover{
  transform:translateY(-14px) scale(1.025);
  box-shadow:0 32px 80px rgba(0,0,0,.28);
  filter:brightness(1.06);
}
.svc-card::before{
  content:'';position:absolute;inset:0;
  background:linear-gradient(to top,rgba(0,0,0,.38) 0%,rgba(0,0,0,.06) 50%,transparent 100%);
  z-index:1;border-radius:28px;
}
.svc-card-icon{
  position:absolute;top:24px;left:24px;z-index:3;
  width:64px;height:64px;
  background:rgba(255,255,255,.18);
  border-radius:18px;
  display:flex;align-items:center;justify-content:center;
  backdrop-filter:blur(8px);
  border:1px solid rgba(255,255,255,.28);
  transition:transform .4s var(--ease),background .3s;
}
.svc-card:hover .svc-card-icon{transform:scale(1.1) rotate(-5deg);background:rgba(255,255,255,.28)}
.svc-card-glow{
  position:absolute;top:0;left:0;right:0;height:180px;z-index:0;
  background:radial-gradient(ellipse at 20% 0%,rgba(255,255,255,.18) 0%,transparent 65%);
  pointer-events:none;
}
.svc-card-num{
  font-size:5.5rem;font-weight:700;
  color:rgba(255,255,255,.1);
  line-height:1;
  position:absolute;right:16px;bottom:52px;z-index:2;
  pointer-events:none;user-select:none;
  transition:color .4s;
}
.svc-card:hover .svc-card-num{color:rgba(255,255,255,.2)}
.svc-card-content{position:relative;z-index:2;padding-top:80px}
.svc-card-title{font-size:1.08rem;font-weight:700;color:#fff;margin-bottom:8px;text-shadow:0 1px 8px rgba(0,0,0,.2)}
.svc-card-desc{font-size:.83rem;color:rgba(255,255,255,.82);line-height:1.72;margin-bottom:8px}
.svc-card-price{font-size:.78rem;font-weight:700;color:rgba(255,255,255,.9);background:rgba(255,255,255,.15);border-radius:100px;display:inline-block;padding:4px 12px;margin-top:6px;border:1px solid rgba(255,255,255,.2)}

/* ══ CONTACT CARD ══ */
.contact-card{
  background:linear-gradient(135deg,var(--dk) 0%,#1a0a3c 50%,#0d0024 100%);
  border-radius:var(--r3);
  padding:clamp(36px,6vw,64px) clamp(24px,6vw,80px);
  text-align:center;
  border:1px solid rgba(139,41,240,.2);
  box-shadow:0 24px 80px rgba(139,41,240,.18),0 0 0 1px rgba(139,41,240,.08);
  position:relative;overflow:hidden;
}
.contact-card::before{
  content:'';position:absolute;top:-120px;left:50%;transform:translateX(-50%);
  width:500px;height:500px;border-radius:50%;
  background:radial-gradient(circle,rgba(139,41,240,.2) 0%,transparent 65%);
  pointer-events:none;
}
.contact-card-inner{position:relative;z-index:1}
.contact-title{font-size:clamp(1.8rem,4vw,2.6rem);font-weight:700;color:#fff;letter-spacing:-.04em;margin-bottom:10px}
.contact-title em{font-style:italic;background:linear-gradient(90deg,var(--ac),var(--ac2));-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent}
.contact-sub{font-size:1rem;color:rgba(255,255,255,.5);margin-bottom:32px;max-width:480px;margin-left:auto;margin-right:auto;line-height:1.7}

/* SOCIALS ROW */
.socials-row{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:24px}
.s-btn{
  display:inline-flex;align-items:center;justify-content:center;
  width:42px;height:42px;border-radius:12px;
  background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.12);
  color:rgba(255,255,255,.6);
  transition:background .2s,border-color .2s,color .2s,transform .2s;
}
.s-btn svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:2}
.s-btn:hover{background:rgba(139,41,240,.25);border-color:rgba(139,41,240,.5);color:#fff;transform:translateY(-3px)}

/* ══ CONTACT HORIZONTAL ══ */
.contact-methods-h{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;max-width:740px;margin:0 auto 28px}
.c-card{
  display:flex;flex-direction:column;align-items:center;text-align:center;
  background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);
  border-radius:var(--r2);padding:24px 16px 18px;
  transition:background .25s,border-color .25s,transform .3s var(--ease);
  text-decoration:none;gap:12px;
}
.c-card:hover{background:rgba(255,255,255,.1);border-color:rgba(139,41,240,.4);transform:translateY(-4px)}
.c-card-illus{width:64px;height:64px;flex-shrink:0}
.c-card-lbl{font-size:.62rem;color:rgba(255,255,255,.38);text-transform:uppercase;letter-spacing:.1em;margin-bottom:2px}
.c-card-val{font-size:.82rem;font-weight:700;color:rgba(255,255,255,.85);word-break:break-all}

/* WHATSAPP */
.wa-float{position:fixed;bottom:28px;right:28px;z-index:600;width:56px;height:56px;border-radius:50%;background:linear-gradient(135deg,#25d366,#128c7e);display:flex;align-items:center;justify-content:center;box-shadow:0 8px 32px rgba(37,211,102,.4);transition:transform .3s var(--ease);animation:waPulse 3s infinite}
.wa-float:hover{transform:scale(1.1) translateY(-2px)}
.wa-float svg{fill:#fff;width:28px;height:28px}

/* ══ FOOTER — Gradient violet norali.fr ══ */
.footer{
  background:linear-gradient(180deg,var(--bg2) 0%,rgba(139,41,240,.12) 40%,rgba(100,20,200,.35) 100%);
  padding:0;border-top:1px solid var(--bdr)
}
.footer-inner{max-width:1200px;margin:0 auto;padding:clamp(48px,7vw,72px) clamp(20px,5vw,80px) 36px}
.footer-cta-row{display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap;padding-bottom:clamp(28px,4vw,44px);border-bottom:1px solid var(--bdr);margin-bottom:clamp(28px,4vw,40px)}
.footer-cta-title{font-size:clamp(1.6rem,3.6vw,2.4rem);font-weight:700;letter-spacing:-.03em;color:var(--txt)}
.footer-cta-title em{font-style:normal;background:linear-gradient(90deg,var(--ac),var(--ac2));-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent}
.footer-grid{display:grid;grid-template-columns:1.4fr 1fr 1fr;gap:clamp(28px,4vw,48px);margin-bottom:clamp(28px,4vw,44px);text-align:left}
.footer-logo{font-size:2rem;font-weight:700;letter-spacing:-.05em;margin-bottom:14px;display:flex;align-items:baseline;justify-content:flex-start;gap:0}
.footer-logo-first{color:var(--txt2)}
.footer-logo-mid{background:linear-gradient(90deg,var(--ac) 0%,var(--ac2) 45%,#d4a0ff 70%,var(--ac) 100%);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;background-size:200% auto;animation:logoGrad 5s linear infinite}
.footer-logo-last{color:var(--txt2)}
.footer-logo-dot{color:var(--ac);-webkit-text-fill-color:var(--ac)}
.footer-about{font-size:.84rem;color:var(--txt3);line-height:1.7;margin-bottom:16px;max-width:320px}
.footer-socials{display:flex;gap:9px}
.footer-social{display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:10px;background:rgba(139,41,240,.08);border:1px solid var(--bdr2);color:var(--txt2);transition:.2s}
.footer-social svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2}
.footer-social:hover{background:var(--ac);border-color:var(--ac);color:#fff}
.footer-col-title{font-size:.72rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--ac);margin-bottom:16px}
.footer-links{display:flex;flex-direction:column;gap:11px}
.footer-links a{font-size:.85rem;color:var(--txt2);transition:.2s}
.footer-links a:hover{color:var(--ac)}
.footer-contact-item{display:flex;align-items:center;gap:9px;font-size:.83rem;color:var(--txt2);margin-bottom:13px;line-height:1.4}
.footer-contact-item svg{width:15px;height:15px;flex-shrink:0;fill:none;stroke:var(--ac);stroke-width:2}
.footer-bottom{display:flex;align-items:center;justify-content:center;gap:24px;flex-wrap:wrap;padding-top:20px;border-top:1px solid var(--bdr);font-size:.76rem;color:var(--txt3)}
.footer-powered-link{font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-size:1rem;font-weight:700;color:var(--ac);letter-spacing:.02em;text-decoration:none;transition:color .2s}
.footer-powered-link:hover{color:var(--txt2);text-decoration:underline;text-underline-offset:3px}
@media(max-width:900px){.footer-grid{grid-template-columns:1fr 1fr 1fr;gap:20px;text-align:left}}
@media(max-width:640px){
  .footer-inner{padding:36px 5% 28px}
  .footer-cta-row{flex-direction:column;text-align:center;gap:16px}
  .footer-cta-title{font-size:1.5rem}
  .footer-grid{grid-template-columns:repeat(3,1fr);gap:14px;text-align:left}
  .footer-logo{font-size:1.05rem;margin-bottom:8px;justify-content:flex-start}
  .footer-about{font-size:.68rem;line-height:1.5;max-width:none;margin:0 0 10px;display:-webkit-box;-webkit-line-clamp:5;-webkit-box-orient:vertical;overflow:hidden}
  .footer-socials{justify-content:flex-start;gap:6px;flex-wrap:wrap}
  .footer-social{width:28px;height:28px;border-radius:8px}
  .footer-social svg{width:13px;height:13px}
  .footer-col-title{font-size:.6rem;letter-spacing:.06em;margin-bottom:10px}
  .footer-links{align-items:flex-start;gap:8px}
  .footer-links a{font-size:.7rem;line-height:1.3}
  .footer-contact-item{flex-direction:column;align-items:flex-start;font-size:.66rem;gap:4px;margin-bottom:10px;line-height:1.3;word-break:break-word}
  .footer-contact-item svg{width:13px;height:13px}
  .footer-bottom{font-size:.72rem;padding-top:20px}
}

/* ══ SECTION DARK (témoignages) ══ */
.section-dark{background:linear-gradient(180deg,var(--dk) 0%,var(--dk2) 100%)}

/* ══ TÉMOIGNAGES ══ */
.testi-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:24px;margin-top:48px;position:relative;z-index:1}
.testi-card{background:linear-gradient(160deg,rgba(255,255,255,.055) 0%,rgba(255,255,255,.02) 100%);border:1px solid rgba(139,41,240,.22);border-radius:var(--r3);padding:28px 30px;display:flex;flex-direction:column;box-shadow:0 24px 60px rgba(0,0,0,.4),inset 0 1px 0 rgba(255,255,255,.04);position:relative;overflow:hidden;transition:.25s}
.testi-card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,transparent,var(--ac),var(--ac2),transparent)}
.testi-card:hover{transform:translateY(-4px);border-color:rgba(139,41,240,.4)}
.testi-media{position:relative;width:100%;aspect-ratio:16/10;border-radius:14px;overflow:hidden;margin-bottom:16px;cursor:pointer;background:rgba(255,255,255,.05)}
.testi-media img{width:100%;height:100%;object-fit:cover;display:block}
.testi-media-ph{width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,var(--ac),var(--ac2))}
.testi-media-ph-initials{font-size:1.6rem;font-weight:700;color:#fff}
.testi-play{position:absolute;inset:0;margin:auto;width:46px;height:46px;border-radius:50%;background:rgba(0,0,0,.5);display:flex;align-items:center;justify-content:center;color:#fff;transition:.2s}
.testi-media:hover .testi-play{background:var(--ac)}
.testi-top{display:flex;align-items:center;justify-content:space-between;margin-bottom:10px}
.testi-stars{display:flex;align-items:center;gap:3px}
.testi-star{width:14px;height:14px;fill:var(--ac2)}
.testi-score{font-size:.74rem;font-weight:700;color:rgba(255,255,255,.5);margin-left:6px}
.testi-quote-icon{width:40px;height:40px;opacity:.4;flex-shrink:0}
.testi-text{font-size:.95rem;color:rgba(255,255,255,.85);line-height:1.75;margin-bottom:18px;position:relative;z-index:1;font-style:italic;flex:1}
.testi-author{display:flex;align-items:center;gap:12px;padding-top:16px;border-top:1px solid rgba(255,255,255,.09);margin-top:auto}
.testi-avatar-sm{width:40px;height:40px;border-radius:50%;overflow:hidden;flex-shrink:0;background:linear-gradient(135deg,var(--ac),var(--ac2));display:flex;align-items:center;justify-content:center}
.testi-avatar-sm img{width:100%;height:100%;object-fit:cover}
.testi-avatar-sm-ph{font-size:.85rem;font-weight:700;color:#fff}
.testi-name{font-size:.85rem;font-weight:700;color:#fff}
.testi-role{font-size:.74rem;color:rgba(255,255,255,.45)}
@media(max-width:860px){.testi-grid{grid-template-columns:repeat(auto-fill,minmax(260px,1fr))}}
@media(max-width:540px){.testi-grid{grid-template-columns:1fr;gap:16px}}

/* ══ FAQ ══ */
.faq-intro{max-width:560px;margin-bottom:40px}
.faq-intro p{font-size:.9rem;color:var(--txt2);line-height:1.7;margin-top:10px}
.faq-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:20px;margin-top:8px}
.faq-card{background:#fff;border:1px solid var(--bdr);border-radius:var(--r2);padding:24px 24px 22px;position:relative;overflow:hidden;transition:box-shadow .2s,border-color .2s}
.faq-card:hover{border-color:var(--acb);box-shadow:0 6px 24px rgba(0,0,0,.06)}
.faq-card::before{content:'';position:absolute;top:0;left:0;width:3px;height:100%;background:linear-gradient(180deg,var(--ac),var(--ac2))}
.faq-card-num{font-size:.72rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--ac);margin-bottom:10px;opacity:.7}
.faq-card-q{font-size:.95rem;font-weight:700;color:var(--txt);line-height:1.4;margin-bottom:12px}
.faq-card-a{font-size:.84rem;color:var(--txt2);line-height:1.7}
.faq-cta-row{display:flex;align-items:center;gap:16px;margin-top:36px;flex-wrap:wrap}
.faq-cta-text{font-size:1rem;font-weight:700;color:var(--txt);letter-spacing:-.01em;position:relative;padding-left:16px}
.faq-cta-text::before{content:'';position:absolute;left:0;top:2px;bottom:2px;width:3px;border-radius:2px;background:linear-gradient(180deg,var(--ac),var(--ac2))}
.btn-faq-contact{display:inline-flex;align-items:center;gap:8px;font-size:.84rem;font-weight:700;color:#fff;background:linear-gradient(135deg,var(--ac),var(--ac2));padding:11px 20px;border-radius:100px;transition:opacity .2s}
.btn-faq-contact:hover{opacity:.85}
.btn-faq-contact svg{width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}
@media(max-width:640px){.faq-grid{grid-template-columns:1fr}}

/* ══ CONTACT FORM ══ */
.contact-form-grid{display:grid;grid-template-columns:.8fr 1.2fr;gap:48px;align-items:start}
.cf-info-block{margin-bottom:28px}
.cf-info-label{font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:var(--ac);margin-bottom:12px}
.cf-info-val{display:flex;align-items:flex-start;gap:10px;font-size:.9rem;color:var(--txt);line-height:1.5}
.cf-info-val svg{width:17px;height:17px;flex-shrink:0;margin-top:2px;color:var(--ac)}

.cf-form-wrap{background:#fff;border-radius:var(--r3);padding:clamp(28px,4vw,40px);box-shadow:0 4px 30px rgba(0,0,0,.05);border:1px solid var(--bdr)}
.cf-group{margin-bottom:18px}
.cf-row{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:18px}
.cf-label{display:block;font-size:.78rem;font-weight:700;color:var(--txt2);margin-bottom:7px}
.cf-label span{color:var(--ac)}
.cf-input,.cf-textarea{width:100%;background:var(--surf);border:1.5px solid var(--bdr);border-radius:10px;padding:12px 14px;font-family:var(--ff);font-size:.88rem;color:var(--txt);transition:border-color .2s}
.cf-input:focus,.cf-textarea:focus{outline:none;border-color:var(--ac)}
.cf-textarea{resize:vertical;min-height:110px}
.btn-submit{width:100%;display:flex;align-items:center;justify-content:center;gap:9px;background:linear-gradient(135deg,var(--ac),var(--ac2));color:#fff;border:none;padding:15px;border-radius:12px;font-size:.92rem;font-weight:700;cursor:pointer;transition:transform .2s,box-shadow .2s}
.btn-submit:hover{transform:translateY(-2px);box-shadow:0 10px 30px rgba(139,41,240,.3)}
.btn-submit:disabled{opacity:.6;cursor:default;transform:none}
.btn-submit svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2.4}
@media(max-width:860px){.contact-form-grid{grid-template-columns:1fr}.cf-row{grid-template-columns:1fr}}

/* REVEALS */
.reveal{opacity:0;transform:translateY(28px);transition:opacity .7s var(--ease),transform .7s var(--ease)}
.reveal.vis{opacity:1;transform:none}
.reveal-l{opacity:0;transform:translateX(-36px);transition:opacity .7s var(--ease),transform .7s var(--ease)}
.reveal-l.vis{opacity:1;transform:none}
.reveal-r{opacity:0;transform:translateX(36px);transition:opacity .7s var(--ease),transform .7s var(--ease)}
.reveal-r.vis{opacity:1;transform:none}
.d1{transition-delay:.1s}.d2{transition-delay:.2s}.d3{transition-delay:.3s}.d4{transition-delay:.4s}.d5{transition-delay:.5s}

/* KEYFRAMES */
@keyframes mobSkillFloat{0%,100%{transform:translateY(0) scale(1)}50%{transform:translateY(-5px) scale(1.02)}}
@keyframes fadeUp{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:none}}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
@keyframes pulse{0%,100%{transform:scale(1);opacity:1}50%{transform:scale(1.5);opacity:.5}}
@keyframes devFloat{0%,100%{transform:rotateX(0deg) rotateY(-4deg) translateY(0)}50%{transform:rotateX(2deg) rotateY(-6deg) translateY(-14px)}}
@keyframes phoneFloat{0%,100%{transform:rotateZ(-2deg) translateY(0)}50%{transform:rotateZ(2deg) translateY(-18px)}}
@keyframes sunPulse{
  0%,100%{box-shadow:0 0 0 14px rgba(139,41,240,.07),0 0 60px rgba(139,41,240,.45),0 0 110px rgba(139,41,240,.18)}
  50%{box-shadow:0 0 0 22px rgba(139,41,240,.04),0 0 80px rgba(139,41,240,.55),0 0 150px rgba(139,41,240,.22)}
}
@keyframes scrollRight{from{transform:translateX(0)}to{transform:translateX(-50%)}}
@keyframes scrollLeft{from{transform:translateX(-50%)}to{transform:translateX(0)}}
@keyframes waPulse{0%,100%{box-shadow:0 8px 32px rgba(37,211,102,.4),0 0 0 0 rgba(37,211,102,.3)}50%{box-shadow:0 8px 32px rgba(37,211,102,.4),0 0 0 10px rgba(37,211,102,0)}}

/* ══ RESPONSIVE ══ */
@media(max-width:1024px){
  .hero-h1{white-space:normal;overflow:visible;text-overflow:clip;text-align:center}
  .about-grid{grid-template-columns:1fr;gap:40px}
  .about-photo-wrap{max-width:290px;margin:0 auto}
  .svc-cards,.why-grid{grid-template-columns:repeat(2,1fr);gap:14px}
  .hero-layout{grid-template-columns:1fr;gap:24px}
  .hero-photo-col,.hero-text{display:contents}
  .hero-photo-wrap{order:1;margin:0 auto}
  .hero-badge{order:2;margin-left:auto;margin-right:auto}
  .hero-h1{order:3}
  .hero-sub{order:4}
  .hero-btns{order:5;margin-top:24px;margin-bottom:0}
  .hero-bullets{order:6}
  .hero-text{text-align:center}
  .hero-sub{margin:0 auto 36px}
  .hero-bullets{justify-content:center;margin-top:0;padding-top:0}
  .hero-photo-wrap{max-width:240px}
  .hero-photo-col .hero-btns{flex-wrap:wrap;white-space:normal;margin-top:24px;padding-top:0}
  .parcours-dual{grid-template-columns:1fr}
  .parcours-cols{grid-template-columns:1fr;gap:40px}
  .parcours-divider{display:none}
  .parcours-col{margin-bottom:32px}
  /* Sur tablette garde 3 colonnes pour les cartes contact */
  .contact-methods-h{grid-template-columns:repeat(3,1fr);gap:10px}
  .proj-grid{grid-template-columns:repeat(2,1fr)}
  .fp-grid{grid-template-columns:repeat(2,1fr)}
}
@media(max-width:768px){
  .nav{top:12px;padding:8px 8px 8px 16px;width:calc(100% - 24px);justify-content:space-between}
  .nav-logo{max-width:calc(100% - 52px);flex-shrink:1}
  .nav-links{display:none}
  .nav-burger{display:flex;margin-left:auto;flex-shrink:0}
  .why-grid,.svc-cards{grid-template-columns:1fr}
  .proj-grid{grid-template-columns:1fr}
  .fp-grid{grid-template-columns:1fr}
  .section{padding:60px clamp(16px,4vw,32px)}
  /* ─── ORBITAL MOBILE : ON GARDE L'ORBITE ─── */
  .orbit-container{
    display:block!important;
    height:290px!important;
    max-width:100%!important;
  }
  .orbit-sun{width:58px!important;height:58px!important}
  .orbit-node{font-size:.64rem!important;padding:7px 11px 7px 9px!important}
  .orbit-pills-mob{display:none!important}
  /* ─── FIN ORBITAL MOBILE ─── */
  .proj-hero{aspect-ratio:4/3}
  .proj-hero-overlay{background:linear-gradient(to top,rgba(9,9,15,.88) 0%,rgba(9,9,15,.4) 55%,transparent 100%);align-items:flex-end}
  .why-card,.svc-card{min-height:200px}
  .scroll-band-img{width:200px;height:115px}
  /* Contact 3 colonnes forçé sur mobile */
  .contact-methods-h{grid-template-columns:repeat(3,1fr)!important;max-width:100%!important;gap:8px!important}
  .c-card{padding:14px 8px 12px!important;gap:8px!important}
  .c-card-illus{width:48px!important;height:48px!important}
  .c-card-val{font-size:.68rem!important;word-break:break-all}
  /* Parcours mobile — connexion visuelle */
  .parcours-mobile-connector{display:flex!important}
}
@media(max-width:640px){
  .contact-methods-h{grid-template-columns:repeat(3,1fr)!important;max-width:100%!important;gap:6px!important}
  .c-card-illus{width:40px!important;height:40px!important}
  .c-card-val{font-size:.6rem!important}
  .c-card-lbl{font-size:.55rem!important}
  .c-card{padding:12px 6px 10px!important}
}
@media(max-width:480px){
  .hero-h1{font-size:2.6rem}
  .hero-btns{flex-direction:column;align-items:stretch;width:100%}
  .btn-dark,.btn-outline{width:100%;justify-content:center}
  .about-stats{flex-wrap:wrap}
  .astat{flex:0 0 50%}
  .parcours-dual{grid-template-columns:1fr}
  .orbit-container{height:250px!important}
  .faq-cta-row{flex-direction:column;align-items:center;text-align:center}
  .faq-cta-text{padding-left:0;text-align:center}
  .faq-cta-text::before{display:none}
  .btn-faq-contact{width:100%;justify-content:center}
  .proj-links{flex-wrap:nowrap;gap:5px}
  .proj-links .proj-link-see,.proj-links .proj-link-video{flex:1 1 0;justify-content:center;padding:8px 4px;font-size:.62rem;gap:4px;white-space:nowrap}
  .proj-links .proj-link-see svg,.proj-links .proj-link-video svg{width:11px;height:11px}
}
@media(max-width:360px){
  .section{padding:48px 12px}
  .hero{padding:100px 12px 60px}
  .orbit-container{height:220px!important}
  .contact-methods-h{gap:4px!important}
  .c-card-val{font-size:.56rem!important}
  .footer-grid{gap:10px}
  .footer-about{-webkit-line-clamp:3}
  .footer-col-title{font-size:.56rem}
  .footer-links a,.footer-contact-item{font-size:.62rem}
}

/* Parcours mobile connector (masqué par défaut, affiché sur mobile) */
.parcours-mobile-connector{
  display:none;
  align-items:center;justify-content:center;
  padding:16px 0;margin:4px 0;
  flex-direction:column;gap:4px;
}
.parcours-mobile-connector-line{
  width:2px;height:32px;
  background:linear-gradient(var(--ac),var(--ac2));
  border-radius:2px;
}
.parcours-mobile-connector-label{
  display:inline-flex;align-items:center;gap:6px;
  background:var(--acl);border:1px solid var(--acb);
  border-radius:100px;padding:4px 14px;
  font-size:.65rem;font-weight:700;color:var(--ac);
  letter-spacing:.1em;text-transform:uppercase;
}

</style>
</head>
<body>

<div id="pbar"></div>

<?php if (!empty($portfolio['whatsapp']) || !empty($portfolio['telephone'])): ?>
<a class="wa-float" href="https://wa.me/<?= preg_replace('/\D/','',$portfolio['whatsapp']??$portfolio['telephone']??'') ?>" target="_blank" rel="noopener" title="WhatsApp">
  <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
</a>
<?php endif; ?>

<!-- ─── MOBILE NAV ─── -->
<div class="mnav" id="mnav">
  <?php if ($bio || !empty($portfolio['competences'])): ?><a href="#about" onclick="closeMN()">À propos</a><?php endif; ?>
  <?php if (!empty($portfolio['langues'])): ?><a href="#langues" onclick="closeMN()">Langues</a><?php endif; ?>
  <?php if (!empty($portfolio['pourquoi_moi'])): ?><a href="#why" onclick="closeMN()">Atouts</a><?php endif; ?>
  <?php if (!empty($portfolio['formations']) || !empty($portfolio['experiences'])): ?><a href="#parcours" onclick="closeMN()">Parcours</a><?php endif; ?>
  <?php if (!empty($portfolio['projets'])): ?><a href="#projets" onclick="closeMN()">Réalisations</a><?php endif; ?>
  <?php if (!empty($portfolio['services'])): ?><a href="#services" onclick="closeMN()">Services</a><?php endif; ?>
  <?php if (!empty($portfolio['formations_proposees'])): ?><a href="#formations" onclick="closeMN()">Offres & Formations</a><?php endif; ?>
  <?php if (!empty($portfolio['temoignages'])): ?><a href="#temoignages" onclick="closeMN()">Témoignages</a><?php endif; ?>
  <?php if (!empty($portfolio['faq'])): ?><a href="#faq" onclick="closeMN()">FAQ</a><?php endif; ?>
  <a href="#contact" onclick="closeMN()" style="color:var(--ac)">Contact</a>
  <button class="mnav-close" onclick="closeMN()">✕</button>
</div>

<!-- ─── NAV — fidèle norali.fr ─── -->
<nav class="nav" id="mainNav">
  <div class="nav-logo">
    <span class="nav-logo-first"><?= htmlspecialchars($_navFirst) ?></span><span class="nav-logo-mid"><?= htmlspecialchars($_navMid) ?></span><span class="nav-logo-last"><?= htmlspecialchars($_navLast) ?></span><span class="nav-logo-dot">.</span>
  </div>
  <div class="nav-links">
    <?php if ($bio || !empty($portfolio['competences'])): ?><a href="#about" data-section="about">À propos</a><?php endif; ?>
    <?php if (!empty($portfolio['langues'])): ?><a href="#langues" data-section="langues">Langues</a><?php endif; ?>
    <?php if (!empty($portfolio['pourquoi_moi'])): ?><a href="#why" data-section="why">Atouts</a><?php endif; ?>
    <?php if (!empty($portfolio['formations']) || !empty($portfolio['experiences'])): ?><a href="#parcours" data-section="parcours">Parcours</a><?php endif; ?>
    <?php if (!empty($portfolio['projets'])): ?><a href="#projets" data-section="projets">Réalisations</a><?php endif; ?>
    <?php if (!empty($portfolio['services'])): ?><a href="#services" data-section="services">Services</a><?php endif; ?>
    <?php if (!empty($portfolio['formations_proposees'])): ?><a href="#formations" data-section="formations">Offres & Formations</a><?php endif; ?>
    <?php if (!empty($portfolio['temoignages'])): ?><a href="#temoignages" data-section="temoignages">Témoignages</a><?php endif; ?>
    <?php if (!empty($portfolio['faq'])): ?><a href="#faq" data-section="faq">FAQ</a><?php endif; ?>
    <a href="#contact" class="nav-cta" data-section="contact">Prendre contact</a>
  </div>
  <button class="nav-burger" id="burger" onclick="toggleMN()"><span></span><span></span><span></span></button>
</nav>

<!-- ══════════ HERO ══════════ -->
<section class="hero" id="hero">
  <!-- Lottie particules/étoiles en fond -->
  <div class="lottie-hero-bg">
    <lottie-player
      src="https://assets2.lottiefiles.com/packages/lf20_u4yrau84.json"
      background="transparent"
      speed="0.7"
      loop autoplay
      style="width:100%;height:100%;position:absolute;top:0;left:0;opacity:.6">
    </lottie-player>
  </div>
  <div class="hero-layout">
    <!-- Colonne photo (affichée en premier sur mobile) -->
    <div class="hero-photo-col">
      <div class="hero-photo-wrap">
        <?php if (!empty($portfolio['photo_path'])): ?>
        <img src="/<?= htmlspecialchars($portfolio['photo_path']) ?>" alt="<?= $fullName ?>">
        <?php else: ?><div class="hero-photo-init"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" width="30%" height="30%"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg></div><?php endif; ?>
      </div>
      <div class="hero-btns">
        <?php if (!empty($portfolio['projets'])): ?>
        <a href="#projets" class="btn-dark">Voir mes projets →</a>
        <?php endif; ?>
        <a href="#contact" class="btn-outline">Me contacter</a>
      </div>
    </div>

    <!-- Colonne texte : nom + description -->
    <div class="hero-text">
      <div class="hero-badge">
        <span class="hero-badge-tag">PRO</span>
        <?= $titre ?: 'Professionnel passionné' ?>
      </div>
      <h1 class="hero-h1">
        <span class="hero-name-wrap">
          <span class="name-grad"><?= $heroFirst ?></span>
        </span>
        <?php if ($heroLast): ?><em class="name-grad" style="-webkit-text-fill-color:transparent"><?= $heroLast ?></em><?php endif; ?>
      </h1>
      <p class="hero-sub"><?= $bio ? nl2br($bio) : 'Portfolio professionnel — Prêt à collaborer sur de nouveaux projets ambitieux.' ?></p>
      <div class="hero-bullets">
        <div class="hero-bullet"><span class="hb-dot"></span>Disponible</div>
        <div class="hero-bullet"><span class="hb-dot"></span>Sur-mesure</div>
        <div class="hero-bullet"><span class="hb-dot"></span>Professionnel</div>
      </div>
    </div>
  </div>
</section>

<?php if (!empty($portfolio['projets'])): ?>
<!-- ══════════ SCROLL BANDS ══════════ -->
<div class="scroll-bands">
  <?php
  $projs = array_values(array_filter($portfolio['projets'], fn($p) => !empty($p['titre']) || !empty($p['photos']) || !empty($p['lien_video']) || !empty($p['video_path']) || !empty($p['lien_projet'])));
  $imgs1 = []; $imgs2 = [];
  foreach ($projs as $i => $p) {
    $img = !empty($p['photos']) ? $p['photos'][0] : null;
    if ($i % 2 === 0) $imgs1[] = ['img'=>$img,'titre'=>$p['titre'] ?? ''];
    else $imgs2[] = ['img'=>$img,'titre'=>$p['titre'] ?? ''];
  }
  while (count($imgs1) < 5) $imgs1 = array_merge($imgs1, $imgs1 ?: [['img'=>null,'titre'=>$fullName]]);
  while (count($imgs2) < 5) $imgs2 = array_merge($imgs2, $imgs2 ?: [['img'=>null,'titre'=>$fullName]]);
  $d1 = array_merge($imgs1,$imgs1); $d2 = array_merge($imgs2,$imgs2);
  ?>
  <div class="scroll-band fwd">
    <?php foreach($d1 as $it): ?>
    <div class="scroll-band-img">
      <?php if($it['img']): ?><img src="/<?= htmlspecialchars($it['img']) ?>" alt="" loading="lazy"><?php else: ?><div style="width:100%;height:100%;background:var(--surf);display:flex;align-items:center;justify-content:center;color:var(--ac);opacity:.45"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="34" height="34"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg></div><?php endif; ?>
      <div class="scroll-band-label"><?= htmlspecialchars($it['titre'] ?: 'Réalisation') ?></div>
    </div>
    <?php endforeach; ?>
  </div>
  <div class="scroll-band rev">
    <?php foreach($d2 as $it): ?>
    <div class="scroll-band-img">
      <?php if($it['img']): ?><img src="/<?= htmlspecialchars($it['img']) ?>" alt="" loading="lazy"><?php else: ?><div style="width:100%;height:100%;background:var(--surf);display:flex;align-items:center;justify-content:center;color:var(--ac);opacity:.45"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="34" height="34"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg></div><?php endif; ?>
      <div class="scroll-band-label"><?= htmlspecialchars($it['titre'] ?: 'Réalisation') ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<!-- ══════════ ABOUT ══════════ -->
<?php if ($bio || !empty($portfolio['competences']) || !empty($portfolio['langues'])): ?>
<section class="section" id="about">
  <div class="section-inner">
    <div class="about-grid">
      <div class="reveal-l">
        <div class="about-photo-wrap">
          <?php if (!empty($portfolio['photo_path'])): ?>
          <img src="/<?= htmlspecialchars($portfolio['photo_path']) ?>" alt="<?= $fullName ?>">
          <?php else: ?><div class="about-photo-init"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" width="72" height="72"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg></div><?php endif; ?>
          <?php if (!empty($portfolio['nb_annees'])): ?>
          <div class="about-photo-badge">
            <strong><?= (int)$portfolio['nb_annees'] ?></strong>
            <span>ans d'expérience</span>
          </div>
          <?php endif; ?>
        </div>
      </div>
      <div class="reveal-r">
        <div class="sec-badge"><span class="sec-badge-dot"></span>À propos</div>
        <h2 class="sec-title">Qui <em>suis-je</em>&nbsp;?</h2>
        <?php $hasStats = !empty($portfolio['nb_projets'])||!empty($portfolio['nb_clients'])||!empty($portfolio['nb_annees']); ?>
        <?php if ($hasStats): ?>
        <div class="about-stats" style="margin-bottom:24px">
          <?php if(!empty($portfolio['nb_projets'])): ?><div class="astat"><div class="astat-val"><?= (int)$portfolio['nb_projets'] ?>+</div><div class="astat-lbl">Réalisations</div></div><?php endif; ?>
          <?php if(!empty($portfolio['nb_clients'])): ?><div class="astat"><div class="astat-val"><?= (int)$portfolio['nb_clients'] ?>+</div><div class="astat-lbl">Clients</div></div><?php endif; ?>
          <?php if(!empty($portfolio['nb_annees'])): ?><div class="astat"><div class="astat-val"><?= (int)$portfolio['nb_annees'] ?>+</div><div class="astat-lbl">Années</div></div><?php endif; ?>
          <?php if(!empty($portfolio['stat_custom'])): ?><div class="astat"><div class="astat-val" style="font-size:1.2rem"><?= htmlspecialchars($portfolio['stat_custom']) ?></div><div class="astat-lbl">Bonus</div></div><?php endif; ?>
        </div>
        <?php endif; ?>
        <?php if ($bio): ?><p class="about-bio"><?= nl2br($bio) ?></p><?php endif; ?>
        <a href="#contact" class="btn-dark" style="display:inline-flex">Me contacter →</a>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ══════════ SKILLS — DARK / ORBITAL 3D HORIZONTAL ══════════ -->
<?php if (!empty($portfolio['competences'])): ?>
<section class="orbit-section" id="skills">
  <!-- Filigrane nom en arrière-plan -->
  <div class="orbit-watermark"><?= strtoupper($fullName) ?></div>

  <div class="orbit-inner">
    <div class="orbit-head reveal">
      <div class="orbit-badge"><span class="orbit-badge-dot"></span>Compétences</div>
      <h2 class="orbit-title">Mon <em>expertise</em></h2>
      <p class="orbit-sub">Des compétences au cœur de chaque projet, tournant autour d'une passion commune.</p>
    </div>

    <!-- Orbital desktop + mobile — plan horizontal (ellipse 3D) -->
    <div class="orbit-container reveal" id="orbitWrap">
      <div class="orbit-skeleton" id="orbitSkeleton">
        <div class="orbit-skel-ring"></div>
        <div class="orbit-skel-ring orbit-skel-ring-2"></div>
      </div>
      <div class="orbit-sun" id="orbitSun">
        <?php if (!empty($portfolio['photo_path'])): ?>
        <img src="/<?= htmlspecialchars($portfolio['photo_path']) ?>" alt="<?= $fullName ?>">
        <?php else: ?><div class="orbit-sun-init"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" width="34" height="34"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg></div><?php endif; ?>
      </div>
    </div>

    <!-- Mobile pills : MASQUÉ (l'orbite fonctionne aussi sur mobile) -->
    <div class="orbit-pills-mob" style="display:none!important">
    </div>

  </div>
</section>
<?php endif; ?>

<!-- ══════════ LANGUES — Défilement automatique ══════════ -->
<?php if (!empty($portfolio['langues'])): ?>
<?php
/* Prépare les drapeaux selon le nom de la langue */
$_langFlags = [
  'français'   => '🇫🇷', 'french'   => '🇫🇷', 'france'    => '🇫🇷',
  'anglais'    => '🇬🇧', 'english'  => '🇬🇧', 'britain'   => '🇬🇧',
  'espagnol'   => '🇪🇸', 'spanish'  => '🇪🇸', 'español'   => '🇪🇸',
  'allemand'   => '🇩🇪', 'german'   => '🇩🇪', 'deutsch'   => '🇩🇪',
  'arabe'      => '🇸🇦', 'arabic'   => '🇸🇦', 'عربي'      => '🇸🇦',
  'portugais'  => '🇵🇹', 'portuguese'=> '🇵🇹',
  'italien'    => '🇮🇹', 'italian'  => '🇮🇹',
  'chinois'    => '🇨🇳', 'chinese'  => '🇨🇳', 'mandarin'  => '🇨🇳',
  'japonais'   => '🇯🇵', 'japanese' => '🇯🇵',
  'russe'      => '🇷🇺', 'russian'  => '🇷🇺',
  'coréen'     => '🇰🇷', 'korean'   => '🇰🇷',
  'turc'       => '🇹🇷', 'turkish'  => '🇹🇷',
  'néerlandais'=> '🇳🇱', 'dutch'    => '🇳🇱',
  'polonais'   => '🇵🇱', 'polish'   => '🇵🇱',
  'suédois'    => '🇸🇪', 'swedish'  => '🇸🇪',
  'danois'     => '🇩🇰', 'danish'   => '🇩🇰',
  'norvégien'  => '🇳🇴', 'norwegian'=> '🇳🇴',
  'finnois'    => '🇫🇮', 'finnish'  => '🇫🇮',
  'grec'       => '🇬🇷', 'greek'    => '🇬🇷',
  'hébreu'     => '🇮🇱', 'hebrew'   => '🇮🇱',
  'persan'     => '🇮🇷', 'persian'  => '🇮🇷',
  'hindi'      => '🇮🇳', 'indien'   => '🇮🇳',
  'bengali'    => '🇧🇩',
  'wolof'      => '🇸🇳', 'dioula'   => '🇨🇮',
  'haoussa'    => '🇳🇬', 'yoruba'   => '🇳🇬', 'igbo' => '🇳🇬',
  'swahili'    => '🇰🇪',
  'amharique'  => '🇪🇹',
  'fon'        => '🇧🇯', 'yorouba'  => '🇧🇯', 'goun' => '🇧🇯',
];
function _nv_flag($langName, $flagMap) {
  $k = mb_strtolower(trim($langName));
  foreach ($flagMap as $kw => $flag) {
    if (str_contains($k, $kw)) return $flag;
  }
  return '🌐';
}
function _nv_lvl_dots($niveau) {
  $lvl = mb_strtolower(trim($niveau));
  if (str_contains($lvl,'natif') || str_contains($lvl,'native') || str_contains($lvl,'maternel')) return 5;
  if (str_contains($lvl,'courant') || str_contains($lvl,'fluent') || str_contains($lvl,'c2') || str_contains($lvl,'c1')) return 4;
  if (str_contains($lvl,'avancé') || str_contains($lvl,'advanced') || str_contains($lvl,'b2')) return 3;
  if (str_contains($lvl,'intermédiaire') || str_contains($lvl,'intermediate') || str_contains($lvl,'b1')) return 2;
  if (str_contains($lvl,'notions') || str_contains($lvl,'débutant') || str_contains($lvl,'beginner') || str_contains($lvl,'a')) return 1;
  return 3; /* défaut */
}
$_langsList = array_values(array_filter($portfolio['langues'], fn($l)=>!empty(_nv_lang($l))));
/* Duplique pour le défilement infini */
$_langsDouble = array_merge($_langsList, $_langsList, $_langsList, $_langsList);
/* Sépare en 2 tracks pour l'effet visuel */
$_track1 = array_merge($_langsList, $_langsList, $_langsList);
$_track2 = array_merge(array_reverse($_langsList), array_reverse($_langsList), array_reverse($_langsList));
?>
<section class="lang-section" id="langues">
  <div class="lang-section-head reveal">
    <div class="sec-badge" style="display:inline-flex;margin-bottom:16px">
      <span class="sec-badge-dot"></span>Langues
    </div>
    <h2 class="sec-title">Langues <em>parlées</em></h2>
    <p class="sec-sub" style="margin:0 auto;text-align:center">
      Des ponts linguistiques pour collaborer sans frontières.
    </p>
  </div>

  <!-- Track 1 : défilement vers la gauche -->
  <div class="lang-scroll-wrap">
    <div class="lang-track" id="langTrack1">
      <?php foreach($_track1 as $l):
        $ln  = _nv_lang($l); $lv = _nv_lvl($l);
        if(!$ln) continue;
        $flag = _nv_flag($ln, $_langFlags);
        $dots = _nv_lvl_dots($lv);
      ?>
      <div class="lang-card">
        <div class="lang-flag"><?= $flag ?></div>
        <div class="lang-info">
          <div class="lang-name"><?= htmlspecialchars($ln) ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Track 2 : défilement vers la droite -->
  <?php if(count($_langsList) >= 2): ?>
  <div class="lang-scroll-wrap" style="margin-top:16px">
    <div class="lang-track track2" id="langTrack2">
      <?php foreach($_track2 as $l):
        $ln  = _nv_lang($l); $lv = _nv_lvl($l);
        if(!$ln) continue;
        $flag = _nv_flag($ln, $_langFlags);
        $dots = _nv_lvl_dots($lv);
      ?>
      <div class="lang-card">
        <div class="lang-flag"><?= $flag ?></div>
        <div class="lang-info">
          <div class="lang-name"><?= htmlspecialchars($ln) ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</section>
<?php endif; ?>

<!-- ══════════ POURQUOI MOI ══════════ -->
<?php if (!empty($portfolio['pourquoi_moi'])): ?>
<section class="section section-alt" id="why">
  <div class="section-inner">
    <div class="reveal" style="text-align:center;margin-bottom:0">
      <div class="sec-badge" style="display:inline-flex;margin-bottom:16px"><span class="sec-badge-dot"></span>Pourquoi me choisir</div>
      <h2 class="sec-title" style="text-align:center">Mes <em>atouts</em></h2>
    </div>
    <div class="why-grid">
      <?php foreach($portfolio['pourquoi_moi'] as $i => $item): if(empty($item['titre']))continue;
        $wGrad = $_cardGrads[$i % count($_cardGrads)];
        $wIcon = $_whyIcons[$i % count($_whyIcons)];
        $delay = ($i % 5) * 100;
      ?>
      <div class="why-card reveal d<?= min($i+1,5) ?>" style="background:<?= $wGrad ?>;animation-delay:<?= $delay ?>ms">
        <div class="why-card-icon">
          <lord-icon
            src="<?= $wIcon ?>"
            trigger="loop"
            delay="<?= 600 + $i * 200 ?>"
            colors="primary:#ffffff,secondary:rgba(255,255,255,.65)"
            style="width:44px;height:44px">
          </lord-icon>
        </div>
        <div class="why-card-glow"></div>
        <div class="why-card-content">
          <div class="why-num"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></div>
          <div class="why-title"><?= htmlspecialchars($item['titre']) ?></div>
          <?php if(!empty($item['description'])): ?><div class="why-desc"><?= nl2br(htmlspecialchars($item['description'])) ?></div><?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ══════════ PARCOURS — Formations & Expériences visibles ensemble ══════════ -->
<?php if (!empty($portfolio['formations']) || !empty($portfolio['experiences'])): ?>
<section class="section" id="parcours">
  <div class="section-inner">
    <div class="reveal">
      <div class="sec-badge"><span class="sec-badge-dot"></span>Parcours</div>
      <h2 class="sec-title">Mon <em>chemin</em></h2>
      <p class="sec-sub">Chaque étape a façonné qui je suis aujourd'hui.</p>
    </div>

    <div class="parcours-cols">
      <?php if (!empty($portfolio['experiences'])): ?>
      <div class="reveal-l">
        <div class="parcours-col-hd">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/></svg>
          Expériences professionnelles
        </div>
        <div class="timeline">
          <div class="timeline-glow"></div>
          <?php foreach ($portfolio['experiences'] as $e): if (empty($e['lieu'])) continue; ?>
          <div class="tl-item">
            <div class="tl-dot"></div>
            <div class="tl-card">
              <div class="tl-top">
                <?php if (!empty($e['duree'])): ?><span class="tl-period"><?= htmlspecialchars($e['duree']) ?></span><?php endif; ?>
                <span class="tl-place"><?= htmlspecialchars($e['lieu']) ?></span>
              </div>
              <?php if (!empty($e['description'])): ?><div class="tl-role"><?= nl2br(htmlspecialchars($e['description'])) ?></div><?php endif; ?>
              <?php if (!empty($e['attestation'])): ?><div class="tl-diploma"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg><?= htmlspecialchars($e['attestation']) ?></div><?php endif; ?>
              <?php if (!empty($e['attestation_image'])): ?>
              <div class="tl-doc-thumb" onclick="openTlLightbox('/<?= htmlspecialchars($e['attestation_image']) ?>')">
                <img src="/<?= htmlspecialchars($e['attestation_image']) ?>" alt="Attestation" loading="lazy">
                <span class="tl-doc-thumb-zoom"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/><line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/></svg> Voir l'attestation</span>
              </div>
              <?php elseif (!empty($isDemo)): ?>
              <div class="tl-doc-thumb tl-doc-thumb-ph" title="Aperçu : emplacement de l'attestation">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" width="26" height="26"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>
              </div>
              <?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
      <?php if (!empty($portfolio['formations'])): ?>
      <div class="reveal-r">
        <div class="parcours-col-hd">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
          Formation académique
        </div>
        <div class="timeline">
          <div class="timeline-glow"></div>
          <?php foreach ($portfolio['formations'] as $f): if (empty($f['filiere'])) continue; ?>
          <div class="tl-item">
            <div class="tl-dot em"></div>
            <div class="tl-card">
              <div class="tl-top">
                <?php if (!empty($f['annee'])): ?><span class="tl-period"><?= htmlspecialchars($f['annee']) ?></span><?php endif; ?>
                <span class="tl-place"><?= htmlspecialchars($f['filiere']) ?></span>
              </div>
              <?php if (!empty($f['ecole']) || !empty($f['diplome'])): ?>
              <div class="tl-role">
                <?php if (!empty($f['ecole'])): ?><?= htmlspecialchars($f['ecole']) ?><?php endif; ?>
                <?php if (!empty($f['diplome'])): ?><div class="tl-diploma"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/></svg><?= htmlspecialchars($f['diplome']) ?></div><?php endif; ?>
              </div>
              <?php endif; ?>
              <?php if (!empty($f['diplome_image'])): ?>
              <div class="tl-doc-thumb" onclick="openTlLightbox('/<?= htmlspecialchars($f['diplome_image']) ?>')">
                <img src="/<?= htmlspecialchars($f['diplome_image']) ?>" alt="Diplôme" loading="lazy">
                <span class="tl-doc-thumb-zoom"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/><line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/></svg> Voir le diplôme</span>
              </div>
              <?php elseif (!empty($isDemo)): ?>
              <div class="tl-doc-thumb tl-doc-thumb-ph" title="Aperçu : emplacement du diplôme">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" width="26" height="26"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>
              </div>
              <?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ══════════ PROJETS — Hero feature + Grille mosaïque ══════════ -->
<?php if (!empty($portfolio['projets'])): ?>
<section class="section section-alt" id="projets">
  <div class="section-inner">
    <div class="reveal">
      <div class="sec-badge"><span class="sec-badge-dot"></span>Réalisations</div>
      <h2 class="sec-title">Mes <em>réalisations</em></h2>
    </div>

    <?php
    $allProjs = array_values(array_filter($portfolio['projets'], fn($p)=>!empty($p['titre']) || !empty($p['photos']) || !empty($p['lien_video']) || !empty($p['video_path']) || !empty($p['lien_projet'])));
    $heroProj = $allProjs[0] ?? null;
    $restProjs = array_slice($allProjs, 1);
    ?>

    <?php if ($heroProj):
      $heroProj['titre'] = $heroProj['titre'] ?? '';
      $heroPhotos = array_values(array_filter($heroProj['photos'] ?? [], fn($x)=>!empty($x)));
      $heroVid = !empty($heroProj['lien_video']) ? $heroProj['lien_video'] : (!empty($heroProj['video_path']) ? '/'.$heroProj['video_path'] : '');
      $heroVidType = !empty($heroProj['lien_video']) ? 'video' : (!empty($heroProj['video_path']) ? 'localvideo' : '');
      $heroVInfo = $heroVid !== '' ? pf_video_info($heroVid) : null;
      if ($heroVInfo && $heroVInfo['type'] === 'video') $heroVidType = 'localvideo';
      elseif ($heroVInfo) $heroVid = $heroVInfo['url'];
    ?>
    <!-- Projet hero pleine largeur -->
    <div class="proj-hero reveal<?= $heroVInfo ? ' proj-hero--video' . (!empty($heroVInfo['vertical']) ? ' is-vertical' : '') : '' ?>">
      <div class="proj-hero-img">
        <?php if($heroVInfo): /* lecture directe dans la carte, sans popup */ ?>
        <?= pf_video_inline_card($heroVInfo, ['title' => $heroProj['titre'], 'id' => 'pfi-nv-hero', 'badge' => true]) ?>
        <?php elseif(count($heroPhotos) > 1): ?>
        <div class="proj-slideshow" id="hero-ss" style="position:absolute;inset:0">
          <?php foreach($heroPhotos as $si=>$ph): ?>
          <div class="proj-slide<?= $si===0?' active':'' ?>">
            <img src="/<?= htmlspecialchars($ph) ?>" alt="<?= htmlspecialchars($heroProj['titre']) ?>" loading="lazy">
          </div>
          <?php endforeach; ?>
          <button class="proj-slide-arrow prev" onclick="novaSlide('hero-ss',-1)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="12" height="12"><polyline points="15 18 9 12 15 6"/></svg>
          </button>
          <button class="proj-slide-arrow next" onclick="novaSlide('hero-ss',1)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="12" height="12"><polyline points="9 18 15 12 9 6"/></svg>
          </button>
          <div class="proj-slide-dots" id="hero-ss-dots">
            <?php foreach($heroPhotos as $si=>$ph): ?><button class="proj-slide-dot<?= $si===0?' active':'' ?>" onclick="novaGoSlide('hero-ss',<?= $si ?>)"></button><?php endforeach; ?>
          </div>
          <div class="proj-slide-count"><span id="hero-ss-cur">1</span>/<?= count($heroPhotos) ?></div>
        </div>
        <?php elseif(!empty($heroPhotos)): ?>
        <img src="/<?= htmlspecialchars($heroPhotos[0]) ?>" alt="<?= htmlspecialchars($heroProj['titre']) ?>" loading="lazy">
        <?php else: ?>
        <div style="width:100%;height:100%;background:linear-gradient(135deg,#1a1a2e,#2a1a4e);display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.35)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" width="72" height="72"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg></div>
        <?php endif; ?>
      </div>
      <div class="proj-hero-overlay">
        <div class="proj-hero-body">
          <div class="proj-hero-tag">✦ Réalisation phare</div>
          <?php if(!empty($heroProj['titre'])): ?><div class="proj-hero-title"><?= htmlspecialchars($heroProj['titre']) ?></div><?php endif; ?>
          <?php if(!empty($heroProj['description'])): ?><div class="proj-hero-desc"><?= htmlspecialchars($heroProj['description']) ?></div><?php endif; ?>
          <div class="proj-hero-links">
            <?php if(!empty($heroProj['lien_projet'])): ?>
            <button type="button" class="proj-hero-link-see" onclick="novaOpenPopup(<?= htmlspecialchars(json_encode($heroProj['lien_projet'])) ?>, <?= htmlspecialchars(json_encode($heroProj['titre'])) ?>, 'project')">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
              Voir la réalisation
            </button>
            <?php endif; ?>
            <?php if(!empty($heroPhotos)): ?>
            <button type="button" class="proj-hero-link-video" onclick="novaOpenGallery(<?= htmlspecialchars(json_encode(array_map(fn($ph)=>'/'.$ph, $heroPhotos))) ?>, <?= htmlspecialchars(json_encode($heroProj['titre'])) ?>)">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="14" height="14"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
              Photos (<?= count($heroPhotos) ?>)
            </button>
            <?php endif; ?>
            <?php if($heroVInfo): ?>
            <button type="button" class="proj-hero-link-video" onclick="pfiPopup(document.getElementById('pfi-nv-hero'))">
              <svg viewBox="0 0 24 24" fill="currentColor" width="14" height="14"><polygon points="5 3 19 12 5 21 5 3"/></svg>
              Vidéo
            </button>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($restProjs)): ?>
    <div class="proj-grid">
      <?php foreach($restProjs as $i=>$p):
        $p['titre'] = $p['titre'] ?? '';
        $pPhotos = array_values(array_filter($p['photos'] ?? [], fn($x)=>!empty($x)));
        $pVid = !empty($p['lien_video']) ? $p['lien_video'] : (!empty($p['video_path']) ? '/'.$p['video_path'] : '');
        $pVidType = !empty($p['lien_video']) ? 'video' : (!empty($p['video_path']) ? 'localvideo' : '');
        $pVInfo = $pVid !== '' ? pf_video_info($pVid) : null;
        if ($pVInfo && $pVInfo['type'] === 'video') $pVidType = 'localvideo';
        elseif ($pVInfo) $pVid = $pVInfo['url'];
        $slideshowId = 'ss-'.($i+2).'-'.uniqid();
      ?>
      <div class="proj-card reveal d<?= min(($i%3)+1,5) ?>">
        <div class="proj-img<?= $pVInfo ? ' is-video' . (!empty($pVInfo['vertical']) ? ' is-vertical' : '') : '' ?>">
          <?php if($pVInfo): /* lecture directe dans la carte, sans popup */ ?>
          <?= pf_video_inline_card($pVInfo, ['title' => $p['titre'], 'id' => 'pfi-nv-'.$i, 'badge' => true]) ?>
          <?php elseif(count($pPhotos) > 1): ?>
          <!-- Diaporama -->
          <div class="proj-slideshow" id="<?= $slideshowId ?>">
            <?php foreach($pPhotos as $si=>$ph): ?>
            <div class="proj-slide<?= $si===0?' active':'' ?>">
              <img src="/<?= htmlspecialchars($ph) ?>" alt="<?= htmlspecialchars($p['titre']) ?> <?= $si+1 ?>" loading="lazy">
            </div>
            <?php endforeach; ?>
            <button class="proj-slide-arrow prev" onclick="novaSlide('<?= $slideshowId ?>',-1)" title="Précédent">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="12" height="12"><polyline points="15 18 9 12 15 6"/></svg>
            </button>
            <button class="proj-slide-arrow next" onclick="novaSlide('<?= $slideshowId ?>',1)" title="Suivant">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="12" height="12"><polyline points="9 18 15 12 9 6"/></svg>
            </button>
            <div class="proj-slide-dots" id="<?= $slideshowId ?>-dots">
              <?php foreach($pPhotos as $si=>$ph): ?><button class="proj-slide-dot<?= $si===0?' active':'' ?>" onclick="novaGoSlide('<?= $slideshowId ?>',<?= $si ?>)"></button><?php endforeach; ?>
            </div>
            <div class="proj-slide-count"><span id="<?= $slideshowId ?>-cur">1</span>/<?= count($pPhotos) ?></div>
          </div>
          <?php elseif(!empty($pPhotos)): ?>
          <img src="/<?= htmlspecialchars($pPhotos[0]) ?>" alt="<?= htmlspecialchars($p['titre']) ?>" loading="lazy">
          <?php else: ?>
          <div class="proj-img-ph"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="46" height="46"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg></div>
          <?php endif; ?>
        </div>
        <div class="proj-body">
          <div class="proj-cat">Réalisation <?= $i+2 ?></div>
          <?php if(!empty($p['titre'])): ?><div class="proj-title"><?= htmlspecialchars($p['titre']) ?></div><?php endif; ?>
          <?php if(!empty($p['description'])): ?><div class="proj-desc"><?= htmlspecialchars($p['description']) ?></div><?php endif; ?>
          <div class="proj-links">
            <?php if(!empty($p['lien_projet'])): ?>
            <button type="button" class="proj-link-see" onclick="novaOpenPopup(<?= htmlspecialchars(json_encode($p['lien_projet'])) ?>, <?= htmlspecialchars(json_encode($p['titre'])) ?>, 'project')">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="12" height="12"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
              Découvrir
            </button>
            <?php endif; ?>
            <?php if(!empty($pPhotos)): ?>
            <button type="button" class="proj-link-video" onclick="novaOpenGallery(<?= htmlspecialchars(json_encode(array_map(fn($ph)=>'/'.$ph, $pPhotos))) ?>, <?= htmlspecialchars(json_encode($p['titre'])) ?>)">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="12" height="12"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
              Photos (<?= count($pPhotos) ?>)
            </button>
            <?php endif; ?>
            <?php if($pVInfo): ?>
            <button type="button" class="proj-link-video" onclick="pfiPopup(document.getElementById('pfi-nv-<?= $i ?>'))">
              <svg viewBox="0 0 24 24" fill="currentColor" width="12" height="12"><polygon points="5 3 19 12 5 21 5 3"/></svg>
              Vidéo
            </button>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- ══════════ SERVICES — Rangées numérotées interactives ══════════ -->
<?php if (!empty($portfolio['services'])): ?>
<section class="section" id="services">
  <div class="section-inner">
    <div class="reveal">
      <div class="sec-badge"><span class="sec-badge-dot"></span>Services</div>
      <h2 class="sec-title">Ce que je <em>propose</em></h2>
    </div>
    <div class="svc-cards">
      <?php $si=0; foreach($portfolio['services'] as $s): if(empty($s['titre']))continue;
        $sGrad = $_cardGrads[$si % count($_cardGrads)];
        $sIcon = $_whyIcons[$si % count($_whyIcons)];
      ?>
      <div class="svc-card reveal d<?= min($si+1,5) ?>" style="background:<?= $sGrad ?>">
        <div class="svc-card-icon">
          <lord-icon
            src="<?= $sIcon ?>"
            trigger="loop"
            delay="<?= 800 + $si * 250 ?>"
            colors="primary:#ffffff,secondary:rgba(255,255,255,.65)"
            style="width:40px;height:40px">
          </lord-icon>
        </div>
        <div class="svc-card-glow"></div>
        <div class="svc-card-num"><?= str_pad($si+1,2,'0',STR_PAD_LEFT) ?></div>
        <div class="svc-card-content">
          <div class="svc-card-title"><?= htmlspecialchars($s['titre']) ?></div>
          <?php if(!empty($s['description'])): ?><div class="svc-card-desc"><?= nl2br(htmlspecialchars($s['description'])) ?></div><?php endif; ?>
          <?php if(!empty($s['prix'])): ?><div class="svc-card-price">À partir de <?= htmlspecialchars($s['prix']) ?></div><?php endif; ?>
        </div>
      </div>
      <?php $si++; endforeach; ?>
    </div>
    <div style="text-align:center;margin-top:36px" class="reveal">
      <a href="#contact" class="btn-dark">Demander un devis →</a>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ══════════ FORMATIONS PROPOSÉES ══════════ -->
<?php if (!empty($portfolio['formations_proposees'])): ?>
<section class="section section-alt" id="formations">
  <div class="section-inner">
    <div class="reveal">
      <div class="sec-badge"><span class="sec-badge-dot"></span>Offres & Formations</div>
      <h2 class="sec-title">Mes <em>offres & programmes</em></h2>
    </div>
    <div class="fp-grid">
      <?php foreach($portfolio['formations_proposees'] as $i=>$fp): if(empty($fp['titre']))continue; ?>
      <div class="fp-card reveal d<?= min(($i%3)+1,5) ?>">
        <?php
          $fpImgSrc = '';
          if (!empty($fp['image_path'])) {
            $fpImgSrc = '/' . htmlspecialchars($fp['image_path']);
          } elseif (!empty($fp['image_data'])) {
            $id = $fp['image_data'];
            $fpImgSrc = (str_starts_with($id,'data:') || str_starts_with($id,'http')) ? htmlspecialchars($id) : '/' . htmlspecialchars($id);
          }
        ?>
        <?php if($fpImgSrc): ?>
        <div class="fp-img" onclick="openTlLightbox('<?= $fpImgSrc ?>')" style="cursor:pointer"><img src="<?= $fpImgSrc ?>" alt="<?= htmlspecialchars($fp['titre']) ?>" loading="lazy"></div>
        <?php else: ?>
        <div class="fp-img"><div class="fp-img-ph"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="42" height="42"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg></div></div>
        <?php endif; ?>
        <div class="fp-body">
          <div class="fp-badge">
            <svg viewBox="0 0 24 24" fill="currentColor" width="10" height="10"><path d="M12 3L1 9l11 6 9-4.91V17h2V9L12 3z"/><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z"/></svg>
            Offre
          </div>
          <div class="fp-title"><?= htmlspecialchars($fp['titre']) ?></div>
          <?php if(!empty($fp['description'])): ?><div class="fp-desc"><?= htmlspecialchars($fp['description']) ?></div><?php endif; ?>
          <div class="fp-foot">
            <?php if(!empty($fp['prix'])): ?><span class="fp-prix"><?= htmlspecialchars($fp['prix']) ?></span><?php endif; ?>
            <?php $fpL=$fp['lien']??$fp['lien_inscription']??''; if($fpL): ?>
            <button type="button" class="fp-link" onclick="novaOpenPopup(<?= htmlspecialchars(json_encode($fpL)) ?>, <?= htmlspecialchars(json_encode($fp['titre'])) ?>, 'project')">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="12" height="12"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
              Commander / S'inscrire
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

<!-- ══════════ TÉMOIGNAGES ══════════ -->
<?php if (!empty($portfolio['temoignages'])): ?>
<section class="section section-dark" id="temoignages">
  <div class="section-inner">
    <div class="reveal" style="text-align:center">
      <div class="sec-badge" style="justify-content:center;background:rgba(255,255,255,.06);border-color:rgba(255,255,255,.12);color:var(--ac2)"><span class="sec-badge-dot"></span>Témoignages</div>
      <h2 class="sec-title" style="color:#fff">Ce que disent <em>mes clients</em></h2>
    </div>

    <div class="testi-grid">
      <?php
      foreach ($portfolio['temoignages'] as $i => $t):
        if (empty($t['nom']) && empty($t['texte'])) continue;
        $tNote  = (int)($t['note'] ?? 5);
        $tNom   = htmlspecialchars($t['nom'] ?? '');
        $tPoste = htmlspecialchars($t['poste'] ?? '');
        $tTexte = htmlspecialchars($t['texte'] ?? '');
        $tInit  = $tNom ? strtoupper($tNom[0]) : 'C';
        $tPhoto = '';
        $tPhotoRaw = $t['photo'] ?? ($t['photo_path'] ?? '');
        if (!empty($tPhotoRaw)) {
          $tPhoto = strpos($tPhotoRaw, 'uploads/') === 0 ? '/' . ltrim($tPhotoRaw, '/') : $tPhotoRaw;
        }
        $tVid     = !empty($t['lien_video']) ? pf_video_url($t['lien_video']) : (!empty($t['video_path']) ? '/' . ltrim($t['video_path'], '/') : '');
        $tVidType = !empty($t['lien_video']) ? 'video' : (!empty($t['video_path']) ? 'localvideo' : '');
        $tVInfo   = !empty($t['lien_video']) ? pf_video_info($t['lien_video']) : (!empty($t['video_path']) ? pf_video_info('/' . ltrim($t['video_path'], '/')) : null);
      ?>
      <div class="testi-card reveal" style="transition-delay:<?= $i * 0.08 ?>s">
        <div class="testi-top">
          <div class="testi-stars">
            <?php for ($s = 1; $s <= 5; $s++): ?>
            <svg class="testi-star" viewBox="0 0 24 24" style="<?= $s > $tNote ? 'opacity:.18' : '' ?>"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87L18.18 21 12 17.77 5.82 21 7 14.14l-5-4.87 6.91-1.01L12 2z"/></svg>
            <?php endfor; ?>
            <span class="testi-score"><?= $tNote ?>.0</span>
          </div>
          <svg class="testi-quote-icon" viewBox="0 0 24 24" fill="rgba(139,41,240,.35)"><path d="M14.017 21v-7.391c0-5.704 3.731-9.57 8.983-10.609l.995 2.151c-2.432.917-3.995 3.638-3.995 5.849h4v10h-9.983zm-14.017 0v-7.391c0-5.704 3.748-9.57 9-10.609l.996 2.151c-2.433.917-3.996 3.638-3.996 5.849h3.983v10h-9.983z"/></svg>
        </div>
        <?php if ($tTexte): ?><p class="testi-text">« <?= nl2br($tTexte) ?> »</p><?php endif; ?>
        <?php if ($tVInfo): ?>
        <div class="testi-media">
          <?= pf_video_inline_card($tVInfo, array_merge(['title' => $tNom ?: 'Témoignage vidéo', 'thumb' => $tPhoto, 'size' => 'sm'], $tPhoto ? ['contain' => false] : [])) ?>
        </div>
        <?php endif; ?>
        <div class="testi-author">
          <?php if (!$tVid): ?>
          <div class="testi-avatar-sm">
            <?php if ($tPhoto): ?><img src="<?= htmlspecialchars($tPhoto) ?>" alt="<?= $tNom ?>">
            <?php else: ?><span class="testi-avatar-sm-ph"><?= $tInit ?></span><?php endif; ?>
          </div>
          <?php endif; ?>
          <div>
            <div class="testi-name"><?= $tNom ?></div>
            <?php if ($tPoste): ?><div class="testi-role"><?= $tPoste ?></div><?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ══════════ FAQ ══════════ -->
<?php if (!empty($portfolio['faq'])): ?>
<section class="section" id="faq">
  <div class="section-inner">
    <div class="reveal">
      <div class="sec-badge"><span class="sec-badge-dot"></span>FAQ</div>
      <h2 class="sec-title">Questions <em>fréquentes</em></h2>
    </div>
    <div class="faq-grid">
      <?php foreach ($portfolio['faq'] as $i => $faqItem):
        if (empty($faqItem['question'])) continue;
      ?>
      <div class="faq-card reveal">
        <div class="faq-card-num"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></div>
        <div class="faq-card-q"><?= htmlspecialchars($faqItem['question']) ?></div>
        <?php if (!empty($faqItem['reponse'])): ?>
        <div class="faq-card-a"><?= nl2br(htmlspecialchars($faqItem['reponse'])) ?></div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
    <?php if ($email || $phone || $whatsapp): ?>
    <div class="faq-cta-row reveal">
      <span class="faq-cta-text">Vous avez une autre question ?</span>
      <a href="#contact" class="btn-faq-contact">
        <svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
        Envoyer un message
      </a>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- ══════════ CONTACT ══════════ -->
<section class="section" id="contact">

  <div class="section-inner">
    <div class="contact-card reveal">
      <div class="contact-card-inner">
        <div class="sec-badge" style="justify-content:center"><span class="sec-badge-dot"></span>Contact</div>
        <h2 class="contact-title">Travaillons <em>ensemble</em></h2>
        <p class="contact-sub">Une question, une commande, une demande de rendez-vous ? Contactez-moi directement, je réponds rapidement.</p>
        <?php if($loc): ?><div style="font-size:.84rem;color:rgba(255,255,255,.4);margin-bottom:20px">📍 <?= $loc ?></div><?php endif; ?>

        <!-- Méthodes de contact horizontales avec illustrations -->
        <div class="contact-methods-h">
          <?php if(!empty($portfolio['telephone'])): ?>
          <a class="c-card" href="tel:<?= htmlspecialchars($portfolio['telephone']) ?>">
            <!-- LordIcon : jeune homme qui passe un appel -->
            <lord-icon
              src="https://cdn.lordicon.com/tftaqjwp.json"
              trigger="loop"
              delay="500"
              colors="primary:#8b29f0,secondary:#b06dff"
              class="c-card-illus"
              style="width:64px;height:64px">
            </lord-icon>
            <div>
              <div class="c-card-lbl">Téléphone</div>
              <div class="c-card-val"><?= htmlspecialchars($portfolio['telephone']) ?></div>
            </div>
          </a>
          <?php endif; ?>

          <?php if(!empty($portfolio['email'])): ?>
          <a class="c-card" href="mailto:<?= htmlspecialchars($portfolio['email']) ?>">
            <!-- LordIcon : jeune homme qui écrit un email -->
            <lord-icon
              src="https://cdn.lordicon.com/diihvcfp.json"
              trigger="loop"
              delay="800"
              colors="primary:#8b29f0,secondary:#b06dff"
              class="c-card-illus"
              style="width:64px;height:64px">
            </lord-icon>
            <div>
              <div class="c-card-lbl">Email</div>
              <div class="c-card-val"><?= htmlspecialchars($portfolio['email']) ?></div>
            </div>
          </a>
          <?php endif; ?>

          <?php if(!empty($portfolio['whatsapp'])): ?>
          <a class="c-card" href="https://wa.me/<?= preg_replace('/\D/','',$portfolio['whatsapp']) ?>" target="_blank" rel="noopener">
            <div class="c-card-illus c-wa-illus">
              <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" style="width:42px;height:42px;animation:waIconPulse 2.5s ease-in-out infinite"><path fill="#25d366" d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
            </div>
            <div>
              <div class="c-card-lbl">WhatsApp</div>
              <div class="c-card-val"><?= htmlspecialchars($portfolio['whatsapp']) ?></div>
            </div>
          </a>
          <?php endif; ?>

          <?php if(!empty($portfolio['instagram'])): $instU=str_starts_with($portfolio['instagram'],'http')?$portfolio['instagram']:'https://'.$portfolio['instagram']; ?>
          <a class="c-card" href="<?= htmlspecialchars($instU) ?>" target="_blank" rel="noopener">
            <!-- LordIcon : jeune homme sur Instagram -->
            <lord-icon
              src="https://cdn.lordicon.com/iifryyua.json"
              trigger="loop"
              delay="1600"
              colors="primary:#e1306c,secondary:#833ab4"
              class="c-card-illus"
              style="width:64px;height:64px">
            </lord-icon>
            <div>
              <div class="c-card-lbl">Instagram</div>
              <div class="c-card-val"><?= htmlspecialchars($portfolio['instagram']) ?></div>
            </div>
          </a>
          <?php endif; ?>
        </div>

        <div class="socials-row">
          <?php if(!empty($portfolio['linkedin'])): $u=str_starts_with($portfolio['linkedin'],'http')?$portfolio['linkedin']:'https://'.$portfolio['linkedin']; ?><a class="s-btn" href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener" title="LinkedIn"><svg viewBox="0 0 24 24"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg></a><?php endif; ?>
          <?php if(!empty($portfolio['github'])): $u=str_starts_with($portfolio['github'],'http')?$portfolio['github']:'https://'.$portfolio['github']; ?><a class="s-btn" href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener" title="GitHub"><svg viewBox="0 0 24 24"><path d="M9 19c-5 1.5-5-2.5-7-3m14 6v-3.87a3.37 3.37 0 00-.94-2.61c3.14-.35 6.44-1.54 6.44-7A5.44 5.44 0 0020 4.77 5.07 5.07 0 0019.91 1S18.73.65 16 2.48a13.38 13.38 0 00-7 0C6.27.65 5.09 1 5.09 1A5.07 5.07 0 005 4.77a5.44 5.44 0 00-1.5 3.78c0 5.42 3.3 6.61 6.44 7A3.37 3.37 0 009 18.13V22"/></svg></a><?php endif; ?>
          <?php if(!empty($portfolio['facebook'])): $u=str_starts_with($portfolio['facebook'],'http')?$portfolio['facebook']:'https://'.$portfolio['facebook']; ?><a class="s-btn" href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener" title="Facebook"><svg viewBox="0 0 24 24"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg></a><?php endif; ?>
          <?php if(!empty($portfolio['instagram'])): $u=str_starts_with($portfolio['instagram'],'http')?$portfolio['instagram']:'https://'.$portfolio['instagram']; ?><a class="s-btn" href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener" title="Instagram"><svg viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a><?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ══════════ FORMULAIRE DE CONTACT ══════════ -->
<?php if ($email || $whatsapp || $phone): ?>
<section class="section section-alt" id="contact-form">
  <div class="section-inner contact-form-grid">
    <div class="cf-info reveal">
      <?php if ($loc): ?>
      <div class="cf-info-block">
        <div class="cf-info-label">Adresse</div>
        <div class="cf-info-val"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg><span><?= htmlspecialchars($loc) ?></span></div>
      </div>
      <?php endif; ?>

    </div>
    <div class="cf-form-wrap reveal">
      <div class="sec-badge"><span class="sec-badge-dot"></span>Contactez-moi</div>
      <h2 class="sec-title" style="font-size:clamp(1.8rem,4vw,2.6rem)">Démarrons votre <em>projet</em></h2>
      <div id="cfAlert" style="display:none;padding:12px 16px;border-radius:10px;font-size:.85rem;font-weight:600;margin-bottom:18px"></div>
      <div class="cf-group"><label class="cf-label">Nom complet <span>*</span></label><input type="text" id="cfNom" class="cf-input" placeholder="Ex. Jean Dupont"></div>
      <div class="cf-row">
        <div><label class="cf-label">E-mail <span>*</span></label><input type="email" id="cfEmail" class="cf-input" placeholder="exemple@gmail.com"></div>
        <div><label class="cf-label">Téléphone</label><input type="tel" id="cfTel" class="cf-input" placeholder="Entrez votre numéro"></div>
      </div>
      <div class="cf-group"><label class="cf-label">Votre message <span>*</span></label><textarea id="cfMessage" class="cf-textarea" rows="5" placeholder="Écrivez votre message ici..."></textarea></div>
      <button class="btn-submit" id="cfSubmitBtn" onclick="sendContactMessage('<?= htmlspecialchars($portfolio['slug'] ?? '') ?>')">
        Envoyer le message
        <svg viewBox="0 0 24 24"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
      </button>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ══════════ FOOTER ══════════ -->
<footer class="footer">
  <div class="footer-inner">
    <div class="footer-cta-row">
      <h3 class="footer-cta-title">Travaillons <em>ensemble</em></h3>
      <?php if ($email || $whatsapp || $phone): ?><a href="#contact-form" class="btn-dark">Nous contacter</a><?php endif; ?>
    </div>
    <div class="footer-grid">
      <div>
        <div class="footer-logo">
          <span class="footer-logo-first"><?= htmlspecialchars($_navFirst) ?></span><span class="footer-logo-mid"><?= htmlspecialchars($_navMid) ?></span><span class="footer-logo-last"><?= htmlspecialchars($_navLast) ?></span><span class="footer-logo-dot">.</span>
        </div>
        <?php if ($bio): ?><p class="footer-about"><?= htmlspecialchars(mb_substr($portfolio['bio'] ?? '', 0, 140)) ?></p><?php endif; ?>
        <div class="footer-socials">
          <?php if ($facebook): $u = str_starts_with($facebook,'http') ? $facebook : 'https://'.$facebook; ?><a href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener" class="footer-social"><svg viewBox="0 0 24 24"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg></a><?php endif; ?>
          <?php if ($instagram): $u = str_starts_with($instagram,'http') ? $instagram : 'https://'.$instagram; ?><a href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener" class="footer-social"><svg viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a><?php endif; ?>
          <?php if ($linkedin): $u = str_starts_with($linkedin,'http') ? $linkedin : 'https://'.$linkedin; ?><a href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener" class="footer-social"><svg viewBox="0 0 24 24"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6zM2 9h4v12H2z"/><circle cx="4" cy="4" r="2"/></svg></a><?php endif; ?>
        </div>
      </div>
      <div>
        <div class="footer-col-title">Navigation</div>
        <div class="footer-links">
          <a href="#hero">Accueil</a>
          <?php if ($bio || !empty($portfolio['competences'])): ?><a href="#about">À propos</a><?php endif; ?>
          <?php if (!empty($portfolio['services'])): ?><a href="#services">Services</a><?php endif; ?>
          <?php if (!empty($portfolio['projets'])): ?><a href="#projets">Réalisations</a><?php endif; ?>
          <?php if (!empty($portfolio['temoignages'])): ?><a href="#temoignages">Témoignages</a><?php endif; ?>
          <?php if (!empty($portfolio['faq'])): ?><a href="#faq">FAQ</a><?php endif; ?>
        </div>
      </div>
      <div>
        <div class="footer-col-title">Contact</div>
        <?php if ($phone): ?><div class="footer-contact-item"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81a19.79 19.79 0 01-3.07-8.68A2 2 0 012.18 1h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 7.91a16 16 0 006.72 6.72l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg><?= htmlspecialchars($phone) ?></div><?php endif; ?>
        <?php if ($email): ?><div class="footer-contact-item"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg><?= htmlspecialchars($email) ?></div><?php endif; ?>
        <?php if ($loc): ?><div class="footer-contact-item"><svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg><?= htmlspecialchars($loc) ?></div><?php endif; ?>
      </div>
    </div>
    <div class="footer-bottom">
      <span class="footer-copy">© <?= date('Y') ?> <?= $fullName ?>. Tous droits réservés.</span>
      <span class="footer-copy">Propulsé par <a href="<?= htmlspecialchars((defined('BASE_PATH') ? BASE_PATH : '') . '/') ?>" class="footer-powered-link"><?= htmlspecialchars(defined('APP_NAME') ? (string) APP_NAME : 'PortfolioHub') ?></a></span>
    </div>
  </div>
</footer>


<script>
/* ── Variables PHP → JS ── */
const SKILLS = <?php echo json_encode(array_values(array_filter(array_map('_nv', $portfolio['competences']), 'strlen')), JSON_UNESCAPED_UNICODE); ?>;

/* ── Barre de progression ── */
window.addEventListener('scroll', () => {
  const h = document.documentElement.scrollHeight - window.innerHeight;
  document.getElementById('pbar').style.width = (h > 0 ? window.scrollY / h * 100 : 0) + '%';
});

/* ── Nav scroll ── */
const mainNav = document.getElementById('mainNav');
window.addEventListener('scroll', () => mainNav.classList.toggle('scrolled', window.scrollY > 80));

/* ── Active nav section detection ── */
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

/* ── Mobile nav ── */
function toggleMN() {
  document.getElementById('mnav').classList.toggle('open');
  document.getElementById('burger').classList.toggle('open');
  document.body.style.overflow = document.getElementById('mnav').classList.contains('open') ? 'hidden' : '';
}
function closeMN() {
  document.getElementById('mnav').classList.remove('open');
  document.getElementById('burger').classList.remove('open');
  document.body.style.overflow = '';
}

/* ── Auto-fit du pill-nav : bascule en hamburger dès qu'il risque de dépasser l'écran ── */
function novaCheckNavFit() {
  var nav = document.getElementById('mainNav');
  if (!nav) return;
  if (window.innerWidth <= 768) return; // déjà géré par le CSS mobile
  nav.classList.remove('nav-compact');
  var safety = 32;
  if (nav.scrollWidth + safety > window.innerWidth) {
    nav.classList.add('nav-compact');
  }
}
novaCheckNavFit();
window.addEventListener('resize', novaCheckNavFit);
window.addEventListener('load', novaCheckNavFit);
if (document.fonts && document.fonts.ready) { document.fonts.ready.then(novaCheckNavFit); }

/* ── FAQ ── */

/* ── Toast ── */
let _novaToastT = null;
function showNovaToast(msg) {
  let t = document.getElementById('nova-toast');
  if (!t) {
    t = document.createElement('div');
    t.id = 'nova-toast';
    t.style.cssText = 'position:fixed;bottom:24px;left:50%;transform:translateX(-50%) translateY(80px);background:var(--dk);color:#fff;padding:11px 22px;border-radius:50px;font-size:.82rem;font-weight:600;box-shadow:0 8px 28px rgba(0,0,0,.3);z-index:9999;min-width:200px;text-align:center;transition:transform .35s var(--ease),opacity .35s;pointer-events:none;opacity:0';
    document.body.appendChild(t);
  }
  t.textContent = msg;
  t.style.opacity = '1';
  t.style.transform = 'translateX(-50%) translateY(0)';
  clearTimeout(_novaToastT);
  _novaToastT = setTimeout(() => { t.style.opacity = '0'; t.style.transform = 'translateX(-50%) translateY(80px)'; }, 2600);
}

/* ── Copier dans le presse-papier ── */
function copyToClipboard(text, msg) {
  if (navigator.clipboard) {
    navigator.clipboard.writeText(text).then(() => showNovaToast(msg || 'Copié !'));
  }
}

/* ── Formulaire de contact — envoi réel ── */
async function sendContactMessage(slug) {
  const btn = document.getElementById('cfSubmitBtn');
  const alertEl = document.getElementById('cfAlert');
  const nom = (document.getElementById('cfNom')?.value || '').trim();
  const email = (document.getElementById('cfEmail')?.value || '').trim();
  const tel = (document.getElementById('cfTel')?.value || '').trim();
  const message = (document.getElementById('cfMessage')?.value || '').trim();

  const showAlert = (msg, ok) => {
    if (!alertEl) return;
    alertEl.textContent = msg;
    alertEl.style.display = 'block';
    alertEl.style.background = ok ? 'rgba(16,185,129,.12)' : 'rgba(239,68,68,.10)';
    alertEl.style.color = ok ? '#065f46' : '#b91c1c';
    alertEl.style.border = ok ? '1px solid rgba(16,185,129,.3)' : '1px solid rgba(239,68,68,.25)';
    alertEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  };

  if (!nom) return showAlert('⚠️ Veuillez saisir votre nom complet.', false);
  if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return showAlert('⚠️ Veuillez saisir un email valide.', false);
  if (!message) return showAlert('⚠️ Veuillez écrire un message.', false);

  if (btn) { btn.disabled = true; btn.innerHTML = 'Envoi en cours…'; }

  try {
    const basePath = (document.querySelector('meta[name="base-path"]')?.content || '').replace(/\/$/, '');
    const res = await fetch(basePath + '/api/portfolio/contact', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ slug, nom, email, telephone: tel, service: '', message })
    });
    const json = await res.json();
    if (json.success) {
      showAlert('✅ Message envoyé avec succès ! Vous recevrez une réponse bientôt.', true);
      ['cfNom', 'cfEmail', 'cfTel', 'cfMessage'].forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
    } else {
      showAlert('❌ ' + (json.message || "Erreur lors de l'envoi. Réessayez."), false);
    }
  } catch (err) {
    showAlert('❌ Connexion impossible. Vérifiez votre réseau et réessayez.', false);
  }

  if (btn) { btn.disabled = false; btn.innerHTML = 'Envoyer le message <svg viewBox="0 0 24 24"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>'; }
}

/* ── Reveal au scroll ── */
const ro = new IntersectionObserver(entries => {
  entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('vis'); ro.unobserve(e.target); } });
}, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });
document.querySelectorAll('.reveal, .reveal-l, .reveal-r').forEach(el => ro.observe(el));

/* ── Gradient Card 3D Tilt on hover ── */
(function() {
  function addTilt(card) {
    card.addEventListener('mousemove', function(e) {
      const r = card.getBoundingClientRect();
      const x = (e.clientX - r.left) / r.width  - 0.5;
      const y = (e.clientY - r.top)  / r.height - 0.5;
      card.style.transform = `translateY(-14px) scale(1.025) rotateX(${-y*12}deg) rotateY(${x*12}deg)`;
    });
    card.addEventListener('mouseleave', function() {
      card.style.transform = '';
    });
  }
  document.querySelectorAll('.why-card, .svc-card').forEach(addTilt);
})();

/* ── Parcours patron particles on section visible ── */
(function(){
  const parcSection = document.getElementById('parcours');
  if (!parcSection) return;
  let fired = false;
  const pObs = new IntersectionObserver(entries => {
    if (!fired && entries[0].isIntersecting) {
      fired = true;
      const cards = parcSection.querySelectorAll('.chron-card-anim');
      cards.forEach((c, i) => {
        setTimeout(() => {
          c.style.animationDelay = (i * 80) + 'ms';
        }, 10);
      });
    }
  }, { threshold: 0.1 });
  pObs.observe(parcSection);
})();

/* ── Tabs Parcours ── */
function chronTab(btn, panelId) {
  document.querySelectorAll('.chron-tab').forEach(t => t.classList.remove('active'));
  document.querySelectorAll('.chron-panel').forEach(p => p.classList.remove('active'));
  btn.classList.add('active');
  const panel = document.getElementById(panelId);
  if (panel) panel.classList.add('active');
}

/* ══════════════════════════════════════════
   ORBITAL 3D HORIZONTAL — Plan horizontal
   Orbite en ellipse (vue légèrement de dessus)
   Anneau orbital visible + cartes flottantes
   Responsive mobile inclus
   ══════════════════════════════════════════ */
(function() {
  const wrap = document.getElementById('orbitWrap');
  if (!wrap || !SKILLS || !SKILLS.length) return;

  const skills = SKILLS.filter(Boolean).slice(0, 20);
  const nodes = [];
  let raf;
  let rot = 0;

  const SPEED = 0.0038;

  function getSize() {
    const W = wrap.offsetWidth;
    const H = wrap.offsetHeight;
    const isMob = W < 640;
    /* Sur mobile, rayon plus petit et ellipse plus ronde pour rester visible */
    const R    = isMob ? Math.min(W * 0.36, H * 1.3) : Math.min(W * 0.42, H * 1.8);
    const TILT = isMob ? 0.32 : 0.22;
    return { cx: W/2, cy: H/2, R, TILT, W, H };
  }

  /* Dessine l'anneau orbital SVG */
  function drawOrbitRing() {
    wrap.querySelectorAll('.orbit-ring-svg').forEach(n => n.remove());
    const { cx, cy, R, TILT, W, H } = getSize();
    const svgNS = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(svgNS, 'svg');
    svg.classList.add('orbit-ring-svg');
    svg.setAttribute('width', W);
    svg.setAttribute('height', H);
    svg.style.position = 'absolute';
    svg.style.top = '0';
    svg.style.left = '0';
    svg.style.pointerEvents = 'none';
    svg.style.zIndex = '1';

    /* Anneau extérieur (halo) */
    const halo = document.createElementNS(svgNS, 'ellipse');
    halo.setAttribute('cx', cx);
    halo.setAttribute('cy', cy);
    halo.setAttribute('rx', R + 3);
    halo.setAttribute('ry', R * TILT + 0.7);
    halo.setAttribute('stroke', 'rgba(139,41,240,.06)');
    halo.setAttribute('stroke-width', '5');
    halo.setAttribute('fill', 'none');
    svg.appendChild(halo);

    /* Anneau principal pointillé */
    const ring = document.createElementNS(svgNS, 'ellipse');
    ring.setAttribute('cx', cx);
    ring.setAttribute('cy', cy);
    ring.setAttribute('rx', R);
    ring.setAttribute('ry', R * TILT);
    ring.setAttribute('stroke', 'rgba(139,41,240,.22)');
    ring.setAttribute('stroke-width', '1.2');
    ring.setAttribute('stroke-dasharray', '5 7');
    ring.setAttribute('fill', 'none');
    svg.appendChild(ring);

    /* Anneau intérieur (reflet) */
    const inner = document.createElementNS(svgNS, 'ellipse');
    inner.setAttribute('cx', cx);
    inner.setAttribute('cy', cy);
    inner.setAttribute('rx', R * 0.6);
    inner.setAttribute('ry', R * TILT * 0.6);
    inner.setAttribute('stroke', 'rgba(176,109,255,.07)');
    inner.setAttribute('stroke-width', '1');
    inner.setAttribute('fill', 'none');
    svg.appendChild(inner);

    wrap.insertBefore(svg, wrap.firstChild);
  }

  function createNodes() {
    wrap.querySelectorAll('.orbit-node').forEach(n => n.remove());
    nodes.length = 0;
    skills.forEach((sk, i) => {
      const el = document.createElement('div');
      el.className = 'orbit-node';
      el.textContent = sk;
      el.style.position = 'absolute';
      el.style.pointerEvents = 'none';
      el.style.opacity = '0';
      wrap.appendChild(el);
      nodes.push({ el, idx: i });
    });
  }

  function frame(ts) {
    /* Vitesse constante basée sur le temps réel (indépendant du frame rate) */
    if (!frame._lastTs) frame._lastTs = ts;
    const dt = Math.min(ts - frame._lastTs, 80); /* cap 80ms pour éviter les sauts si tab en arrière-plan */
    frame._lastTs = ts;
    rot += (5 * Math.PI / 180) * (dt / 1000); /* 5°/sec = 1 tour complet en 72 secondes — très lent et élégant */

    const { cx, cy, R, TILT } = getSize();
    const n = nodes.length;

    nodes.forEach((node, i) => {
      const a = rot + (2 * Math.PI * i / n);

      /* Position sur l'ellipse */
      const x = cx + R * Math.cos(a);
      const y = cy + R * TILT * Math.sin(a);

      /* Profondeur */
      const depth = (Math.sin(a) + 1) / 2;
      const scale = 0.58 + 0.42 * depth;
      const opacity = 0.28 + 0.72 * depth;
      const zIndex = Math.round(depth * 20) + 2;

      const el = node.el;
      el.style.left   = x + 'px';
      el.style.top    = y + 'px';
      el.style.transform = `translate(-50%, -50%) scale(${scale.toFixed(3)})`;
      el.style.opacity   = opacity.toFixed(3);
      el.style.zIndex    = zIndex;
    });

    raf = requestAnimationFrame(frame);
  }

  /* Observer pour démarrer uniquement quand visible */
  const obs = new IntersectionObserver(entries => {
    if (entries[0].isIntersecting) {
      drawOrbitRing();
      createNodes();
      cancelAnimationFrame(raf);
      frame._lastTs = null; /* reset pour départ propre */
      raf = requestAnimationFrame(frame);
      obs.disconnect();
      /* Masque le squelette de chargement en fondu, une fois l'orbite prête */
      const skel = document.getElementById('orbitSkeleton');
      if (skel) {
        requestAnimationFrame(() => { skel.style.opacity = '0'; });
        setTimeout(() => skel.remove(), 500);
      }
    }
  }, { threshold: 0.05 });
  obs.observe(wrap);

  /* Resize */
  let resizeTimer;
  let orbitVisible = false;
  const visObs = new IntersectionObserver(entries => { orbitVisible = entries[0].isIntersecting; }, { threshold: 0.05 });
  visObs.observe(wrap);
  window.addEventListener('resize', () => {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(() => {
      if (!orbitVisible) return; /* éviter de recréer les noeuds DOM si la section n'est pas visible (ex: utilisateur en bas de page) */
      cancelAnimationFrame(raf);
      drawOrbitRing();
      createNodes();
      frame._lastTs = null;
      raf = requestAnimationFrame(frame);
    }, 180);
  });
})();

/* ── Hero mobile photo : montrer uniquement sur mobile ── */
(function(){
  const mob = document.querySelector('.hero-mob-photo');
  if (!mob) return;
  function checkMob() {
    mob.style.display = window.innerWidth <= 1024 ? 'flex' : 'none';
  }
  checkMob();
  window.addEventListener('resize', checkMob);
})();

/* ── Section Langues — déclenchement de l'animation au scroll ── */
(function(){
  const langSec = document.getElementById('langues');
  if (!langSec) return;

  /* Démarre les animations CSS quand la section entre dans le viewport */
  const langObs = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (e.isIntersecting) {
        langSec.classList.add('in-view');
        /* Animation d'entrée : les cartes glissent depuis la droite */
        langSec.querySelectorAll('.lang-card').forEach((card, i) => {
          card.style.opacity = '0';
          card.style.transform = 'translateX(40px) scale(0.95)';
          card.style.transition = `opacity .5s ease ${i * 18}ms, transform .5s ease ${i * 18}ms`;
          requestAnimationFrame(() => {
            requestAnimationFrame(() => {
              card.style.opacity = '1';
              card.style.transform = '';
            });
          });
        });
        langObs.disconnect();
      }
    });
  }, { threshold: 0.1 });
  langObs.observe(langSec);
})();
</script>

<!-- ══════════ NOVA FULLSCREEN POPUP ══════════ -->
<div id="nova-popup-overlay" style="display:none;position:fixed;inset:0;z-index:99999;background:rgba(5,4,20,.97);flex-direction:column;align-items:stretch;">
  <!-- Barre titre -->
  <div id="nova-popup-bar" style="display:flex;align-items:center;justify-content:space-between;padding:12px 16px;background:rgba(255,255,255,.04);border-bottom:1px solid rgba(255,255,255,.1);flex-shrink:0;gap:10px;">
    <div id="nova-popup-title" style="font-size:.95rem;font-weight:700;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;flex:1;"></div>
    <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
      <a id="nova-popup-newwin" href="#" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;gap:6px;padding:7px 14px;border-radius:8px;background:rgba(255,255,255,.1);color:#fff;font-size:.8rem;font-weight:600;text-decoration:none;border:1px solid rgba(255,255,255,.15);transition:.2s;" onmouseover="this.style.background='rgba(255,255,255,.2)'" onmouseout="this.style.background='rgba(255,255,255,.1)'">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
        Ouvrir dans un onglet
      </a>
      <button id="nova-popup-close" style="display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:8px;background:rgba(239,68,68,.15);border:1px solid rgba(239,68,68,.3);color:#f87171;cursor:pointer;font-size:1.1rem;transition:.2s;" onmouseover="this.style.background='rgba(239,68,68,.3)'" onmouseout="this.style.background='rgba(239,68,68,.15)'">✕</button>
    </div>
  </div>
  <!-- Corps -->
  <div id="nova-popup-body" style="flex:1;overflow:hidden;position:relative;min-height:0;display:flex;align-items:center;justify-content:center;">
    <!-- iframe : YouTube / Vimeo embeds -->
    <iframe id="nova-popup-iframe" src="" style="display:none;width:100%;height:100%;border:none;background:#000;" allowfullscreen allow="autoplay; fullscreen"></iframe>
    <!-- Vidéo directe mp4/webm -->
    <video id="nova-popup-video" controls playsinline style="display:none;max-width:100%;max-height:100%;background:#000;"></video>
    <!-- Carte projet (lien externe) -->
    <div id="nova-popup-card" style="display:none;flex-direction:column;align-items:center;gap:0;width:100%;max-width:520px;border-radius:20px;overflow:hidden;box-shadow:0 32px 80px rgba(0,0,0,.6);">
      <!-- Thumbnail via screenshot service -->
      <div id="nova-popup-thumb" style="width:100%;height:280px;background:linear-gradient(135deg,#1a1a3e,#2d1b69);position:relative;overflow:hidden;flex-shrink:0;">
        <iframe id="nova-popup-thumb-iframe" style="width:200%;height:200%;transform:scale(.5);transform-origin:top left;border:none;pointer-events:none;position:absolute;top:0;left:0;" src="about:blank" scrolling="no" tabindex="-1"></iframe>
        <div id="nova-popup-thumb-overlay" style="position:absolute;inset:0;background:linear-gradient(to bottom, rgba(0,0,0,0) 50%, rgba(5,4,20,1) 100%);"></div>
      </div>
      <!-- Infos -->
      <div style="width:100%;background:#0e0c24;padding:28px 32px 32px;display:flex;flex-direction:column;gap:16px;">
        <div id="nova-popup-card-title" style="font-size:1.3rem;font-weight:700;color:#fff;line-height:1.3;"></div>
        <div id="nova-popup-card-url" style="font-size:.78rem;color:rgba(255,255,255,.35);font-family:monospace;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"></div>
        <a id="nova-popup-card-btn" href="#" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;justify-content:center;gap:10px;padding:14px 28px;border-radius:12px;background:var(--ac,#7c3aed);color:#fff;font-size:.9rem;font-weight:700;text-decoration:none;transition:.2s;border:none;cursor:pointer;" onmouseover="this.style.opacity='.85'" onmouseout="this.style.opacity='1'">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="16" height="16"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
          Visiter le projet
        </a>
      </div>
    </div>
    <!-- Galerie photos -->
    <div id="nova-popup-gallery" style="display:none;position:relative;width:100%;height:100%;align-items:center;justify-content:center;">
      <img id="nova-popup-gallery-img" src="" alt="" style="max-width:88%;max-height:88%;object-fit:contain;border-radius:12px;box-shadow:0 20px 60px rgba(0,0,0,.5);">
      <button type="button" id="nova-popup-gallery-prev" style="display:none;position:absolute;left:16px;top:50%;transform:translateY(-50%);width:44px;height:44px;border-radius:50%;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.2);color:#fff;align-items:center;justify-content:center;cursor:pointer;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="18" height="18"><polyline points="15 18 9 12 15 6"/></svg>
      </button>
      <button type="button" id="nova-popup-gallery-next" style="display:none;position:absolute;right:16px;top:50%;transform:translateY(-50%);width:44px;height:44px;border-radius:50%;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.2);color:#fff;align-items:center;justify-content:center;cursor:pointer;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="18" height="18"><polyline points="9 18 15 12 9 6"/></svg>
      </button>
      <div id="nova-popup-gallery-count" style="position:absolute;bottom:18px;left:50%;transform:translateX(-50%);background:rgba(0,0,0,.5);color:#fff;font-size:.78rem;padding:5px 14px;border-radius:20px;"></div>
    </div>
    <!-- Spinner -->
    <div id="nova-popup-loading" style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:16px;background:rgba(5,4,20,.9);pointer-events:none;transition:opacity .3s;">
      <div style="width:40px;height:40px;border-radius:50%;border:3px solid rgba(255,255,255,.12);border-top-color:var(--ac,#a78bfa);animation:novaSpin .8s linear infinite;"></div>
      <div style="color:rgba(255,255,255,.4);font-size:.85rem;">Chargement…</div>
    </div>
  </div>
</div>
<style>
@keyframes novaSpin{to{transform:rotate(360deg)}}
@keyframes novaFadeIn{from{opacity:0;transform:scale(.97)}to{opacity:1;transform:scale(1)}}
@keyframes novaCardIn{from{opacity:0;transform:translateY(30px)}to{opacity:1;transform:translateY(0)}}
#nova-popup-card.visible{animation:novaCardIn .35s cubic-bezier(.22,1,.36,1) both}
</style>
<script>
(function(){
  var ov       = document.getElementById('nova-popup-overlay');
  var titleEl  = document.getElementById('nova-popup-title');
  var newwin   = document.getElementById('nova-popup-newwin');
  var closeBtn = document.getElementById('nova-popup-close');
  var iframe   = document.getElementById('nova-popup-iframe');
  var video    = document.getElementById('nova-popup-video');
  var card     = document.getElementById('nova-popup-card');
  var cardTitle= document.getElementById('nova-popup-card-title');
  var cardUrl  = document.getElementById('nova-popup-card-url');
  var cardBtn  = document.getElementById('nova-popup-card-btn');
  var thumbIframe = document.getElementById('nova-popup-thumb-iframe');
  var loading  = document.getElementById('nova-popup-loading');
  var gallery  = document.getElementById('nova-popup-gallery');
  var galleryImg = document.getElementById('nova-popup-gallery-img');
  var galleryPrev = document.getElementById('nova-popup-gallery-prev');
  var galleryNext = document.getElementById('nova-popup-gallery-next');
  var galleryCount = document.getElementById('nova-popup-gallery-count');
  var _timer   = null;
  var _galleryPhotos = [];
  var _galleryIdx = 0;

  function renderGallery(){
    if(!_galleryPhotos.length) return;
    galleryImg.src = _galleryPhotos[_galleryIdx];
    galleryCount.textContent = (_galleryIdx+1)+'/'+_galleryPhotos.length;
    var multi = _galleryPhotos.length > 1;
    galleryPrev.style.display = multi ? 'flex' : 'none';
    galleryNext.style.display = multi ? 'flex' : 'none';
  }
  galleryPrev.addEventListener('click', function(){ _galleryIdx = (_galleryIdx-1+_galleryPhotos.length)%_galleryPhotos.length; renderGallery(); });
  galleryNext.addEventListener('click', function(){ _galleryIdx = (_galleryIdx+1)%_galleryPhotos.length; renderGallery(); });

  window.novaOpenGallery=function(photosJson, title){
    resetAll();
    var photos = typeof photosJson === 'string' ? JSON.parse(photosJson) : (photosJson||[]);
    if(!photos.length) return;
    titleEl.textContent=title||'';
    newwin.href=photos[0];
    ov.style.display='flex';
    ov.style.animation='novaFadeIn .2s ease both';
    document.body.style.overflow='hidden';
    _galleryPhotos = photos; _galleryIdx = 0;
    gallery.style.display='flex';
    renderGallery();
    hideLoading();
  };

  function isYT(u){ return /youtube\.com|youtu\.be/.test(u); }
  function isVimeo(u){ return /vimeo\.com/.test(u); }
  function isDirectVideo(u){ return /\.(mp4|mov|webm|avi)(\?|$)/i.test(u) || /\/uploads\//i.test(u); }
  function isEmbedHost(u){ return /facebook\.com|fb\.watch|instagram\.com|drive\.google\.com|dailymotion\.com/i.test(u); }
  function toEmbed(u){
    var m;
    if((m=u.match(/(?:youtube\.com\/watch\?(?:[^#]*&)?v=|youtu\.be\/|youtube\.com\/(?:shorts|live|embed)\/)([\w-]{11})/))) return 'https://www.youtube.com/embed/'+m[1]+'?autoplay=1&rel=0';
    if((m=u.match(/vimeo\.com\/(?:.*?\/)?(\d{5,})/))) return 'https://player.vimeo.com/video/'+m[1]+'?autoplay=1';
    if((m=u.match(/dailymotion\.com\/video\/([a-zA-Z0-9]+)/))) return 'https://www.dailymotion.com/embed/video/'+m[1]+'?autoplay=1';
    if((m=u.match(/instagram\.com\/(?:[^\/?#]+\/)?(p|reels?|tv)\/([A-Za-z0-9_-]+)/i))) return 'https://www.instagram.com/'+(m[1].toLowerCase()==='reels'?'reel':m[1].toLowerCase())+'/'+m[2]+'/embed/';
    if(/^https?:\/\/([a-z0-9-]+\.)*(facebook\.com|fb\.watch|fb\.com)\//i.test(u)) return 'https://www.facebook.com/plugins/video.php?href='+encodeURIComponent(u)+'&show_text=false&autoplay=true&t=0';
    if((m=u.match(/(?:drive\.google\.com\/(?:file\/d\/|open\?id=|uc\?(?:[^#]*&)?id=)|docs\.google\.com\/file\/d\/)([A-Za-z0-9_-]+)/))) return 'https://drive.google.com/file/d/'+m[1]+'/preview';
    return u;
  }

  function hideLoading(){
    loading.style.opacity='0';
    setTimeout(function(){loading.style.display='none';loading.style.opacity='1';},300);
    if(_timer){clearTimeout(_timer);_timer=null;}
  }

  function resetAll(){
    if(_timer){clearTimeout(_timer);_timer=null;}
    iframe.onload=null; iframe.src=''; iframe.style.display='none';
    video.pause(); video.src=''; video.style.display='none';
    card.style.display='none'; card.classList.remove('visible');
    thumbIframe.src='about:blank';
    if (typeof gallery !== 'undefined' && gallery) gallery.style.display='none';
    loading.style.display='flex'; loading.style.opacity='1';
  }

  window.novaOpenPopup=function(url, title, type){
    resetAll();
    titleEl.textContent=title||'';
    newwin.href=url;
    ov.style.display='flex';
    ov.style.animation='novaFadeIn .2s ease both';
    document.body.style.overflow='hidden';

    if(isDirectVideo(url) || type==='localvideo'){
      // ── Vidéo fichier direct ──
      video.style.display='block';
      video.src=url; video.load();
      video.addEventListener('canplay',function h(){hideLoading();video.removeEventListener('canplay',h);});
      video.addEventListener('error',  function h(){hideLoading();video.removeEventListener('error',h);});
      _timer=setTimeout(hideLoading,5000);
      video.play().catch(function(){});

    } else if(type!=='project' && (isYT(url)||isVimeo(url)||type==='video'||isEmbedHost(url))){
      // ── Embed YouTube / Vimeo ──
      iframe.style.display='block';
      iframe.onload=function(){
        if(!iframe.src||iframe.src==='about:blank') return;
        hideLoading();
      };
      _timer=setTimeout(hideLoading,5000);
      iframe.setAttribute('allow','autoplay; clipboard-write; encrypted-media; picture-in-picture; fullscreen');
      iframe.setAttribute('allowfullscreen','');
      iframe.src=toEmbed(url);

    } else {
      // ── Lien projet externe : belle carte + miniature ──
      card.style.display='flex';
      cardTitle.textContent=title||url;
      cardUrl.textContent=url;
      cardBtn.href=url;
      newwin.href=url;
      // Charger la miniature via l'iframe réduite (sans pointer-events)
      thumbIframe.src=url;
      thumbIframe.onload=function(){ hideLoading(); setTimeout(function(){card.classList.add('visible');},50); };
      _timer=setTimeout(function(){
        hideLoading();
        card.classList.add('visible');
      },3500);
    }
  };

  window.novaClosePopup=function(){
    resetAll();
    ov.style.animation='';
    ov.style.display='none';
    document.body.style.overflow='';
  };

  closeBtn.addEventListener('click',window.novaClosePopup);
  ov.addEventListener('click',function(e){ if(e.target===ov) window.novaClosePopup(); });
  document.addEventListener('keydown',function(e){ if(e.key==='Escape'&&ov.style.display!=='none') window.novaClosePopup(); });
})();
</script>
<script>
/* ── Projets sans photo mais avec vidéo : lecture directe dans la carte ── */
(function(){
  function toEmbedUrl(u){
    var yt=u.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/shorts\/)([\w-]+)/);
    if(yt) return 'https://www.youtube.com/embed/'+yt[1]+'?autoplay=1&rel=0&playsinline=1';
    var vm=u.match(/vimeo\.com\/(\d+)/);
    if(vm) return 'https://player.vimeo.com/video/'+vm[1]+'?autoplay=1';
    return u;
  }

  document.querySelectorAll('.proj-video-embed').forEach(function(box){
    var url     = box.getAttribute('data-url');
    var type    = box.getAttribute('data-type');
    var loading = box.querySelector('.proj-video-loading');
    var badge   = box.querySelector('.proj-video-badge');
    if(!url) return;

    function hideLoading(){ if(loading) loading.classList.add('hidden'); }
    function showLoading(){ if(loading) loading.classList.remove('hidden'); }
    hideLoading();

    if(type === 'localvideo'){
      var video = box.querySelector('.proj-video-el');
      if(!video) return;
      video.src = url.indexOf('#')>-1 ? url : url + '#t=0.1';

      var overlay = document.createElement('button');
      overlay.type = 'button';
      overlay.className = 'proj-video-overlay';
      overlay.setAttribute('aria-label','Lire la vidéo');
      overlay.innerHTML = '<span class="proj-video-play"><svg viewBox="0 0 24 24" fill="currentColor" width="16" height="16"><polygon points="5 3 19 12 5 21 5 3"/></svg></span>';
      box.appendChild(overlay);

      overlay.addEventListener('click', function(e){
        e.stopPropagation();
        showLoading();
        overlay.style.display = 'none';
        video.controls = true;
        video.muted = false;
        video.play().catch(function(){ hideLoading(); });
      });
      video.addEventListener('canplay', hideLoading);
      video.addEventListener('playing', hideLoading);
      video.addEventListener('waiting', showLoading);
      video.addEventListener('error', hideLoading);
    } else {
      var thumbBtn = box.querySelector('.proj-video-thumb');
      if(!thumbBtn) return;
      thumbBtn.addEventListener('click', function(){
        showLoading();
        var iframe = document.createElement('iframe');
        iframe.className = 'proj-video-iframe';
        iframe.setAttribute('allow','autoplay; clipboard-write; encrypted-media; picture-in-picture; fullscreen');
        iframe.setAttribute('allowfullscreen','');
        iframe.onload = hideLoading;
        var emb = box.getAttribute('data-embed');
        iframe.src = emb ? emb + (emb.indexOf('?')>-1 ? '&' : '?') + 'autoplay=1' : toEmbedUrl(url);
        thumbBtn.replaceWith(iframe);
        if(badge) badge.style.display = 'none';
        setTimeout(hideLoading, 4000);
      });
    }
  });
})();
</script>
<script>
/* ── Diaporama images projet ── */
window.novaSlide = function(id, dir) {
  var ss = document.getElementById(id);
  if (!ss) return;
  var slides = ss.querySelectorAll('.proj-slide');
  var dots   = ss.querySelectorAll('.proj-slide-dot');
  var curEl  = document.getElementById(id + '-cur');
  var n = slides.length;
  if (!n) return;
  var cur = 0;
  slides.forEach(function(s, i){ if(s.classList.contains('active')) cur = i; });
  var next = (cur + dir + n) % n;
  slides[cur].classList.remove('active');
  slides[next].classList.add('active');
  dots.forEach(function(d, i){ d.classList.toggle('active', i === next); });
  if (curEl) curEl.textContent = next + 1;
};
window.novaGoSlide = function(id, idx) {
  var ss = document.getElementById(id);
  if (!ss) return;
  var slides = ss.querySelectorAll('.proj-slide');
  var dots   = ss.querySelectorAll('.proj-slide-dot');
  var curEl  = document.getElementById(id + '-cur');
  slides.forEach(function(s, i){ s.classList.toggle('active', i === idx); });
  dots.forEach(function(d, i){ d.classList.toggle('active', i === idx); });
  if (curEl) curEl.textContent = idx + 1;
};
/* Auto-play les diaporamas visibles */
(function(){
  document.querySelectorAll('.proj-slideshow').forEach(function(ss){
    var n = ss.querySelectorAll('.proj-slide').length;
    if (n < 2) return;
    setInterval(function(){ window.novaSlide(ss.id, 1); }, 3500);
  });
})();
</script>

<!-- Lightbox pour attestations / diplômes -->
<div id="tl-lightbox" class="tl-lightbox">
  <div class="tl-lightbox-close" onclick="closeTlLightbox()">✕</div>
  <img id="tl-lightbox-img" src="" alt="Document">
</div>
<script>
window.openTlLightbox = function(src){
  var lb = document.getElementById('tl-lightbox');
  var img = document.getElementById('tl-lightbox-img');
  img.src = src;
  lb.classList.add('open');
  document.body.style.overflow = 'hidden';
};
window.closeTlLightbox = function(){
  var lb = document.getElementById('tl-lightbox');
  lb.classList.remove('open');
  document.body.style.overflow = '';
};
(function(){
  var lb = document.getElementById('tl-lightbox');
  lb.addEventListener('click', function(e){ if(e.target===lb) window.closeTlLightbox(); });
  document.addEventListener('keydown', function(e){ if(e.key==='Escape' && lb.classList.contains('open')) window.closeTlLightbox(); });
})();
</script>
<?php pf_video_inline_assets(['accent'=>'var(--ac)','accent2'=>'var(--ac2)','tall_css'=>'.proj-hero-img .pfi-img,.proj-img .pfi-img{transform:none}.proj-card:hover .proj-img .pfi-img,.proj-hero:hover .proj-hero-img .pfi-img{transform:scale(1.03)}.testi-media.pfi-tall{aspect-ratio:9/16;max-height:520px}']); ?>
<?php require app_path('Support/Legacy/testi_zoom.php'); ?>
<?php require app_path('Support/Legacy/project_photo_zoom.php'); ?>
</body>
</html>