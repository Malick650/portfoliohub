<?php
/**
 * Template : marron — Luxury Crimson Edition
 * Dark red/black luxury portfolio with scroll animations & orbital skills
 */
if (!isset($portfolio)) { http_response_code(400); exit('Données portfolio manquantes.'); }
require_once app_path('Support/Legacy/video_inline.php');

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
$photoPath = !empty($portfolio['photo_path']) ? (defined('BASE_PATH') ? rtrim(BASE_PATH,'/').'/'.$portfolio['photo_path'] : '/'.$portfolio['photo_path']) : '';
function _ln($l) { return is_array($l) ? ($l['nom'] ?? '') : (string)$l; }
function _ll($l) { return is_array($l) ? ($l['niveau'] ?? '') : ''; }
function _sk($c) { return is_array($c) ? ($c['nom'] ?? '') : (string)$c; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $fullName ?> — Portfolio</title>
  <meta name="description" content="<?= htmlspecialchars(mb_substr($portfolio['bio'] ?? '', 0, 160)) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400;1,600&family=DM+Sans:wght@300;400;500;600&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
/* ══ RESET ══ */
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
:root{
  --bg:#070504; --surf:#100a06; --surf2:#190d08;
  --crim:#9b2226; --crim2:#c0392b; --crim3:#e74c3c;
  --or:#c9a96e; --or2:#e8d4a2; --or-dim:rgba(201,169,110,.14);
  --txt:#f2ede6; --txt2:#a89278; --txt3:#5a4a3a;
  --border:rgba(201,169,110,.13); --border2:rgba(201,169,110,.22);
  --r:8px; --r-sm:4px; --r-lg:16px;
  --ease:cubic-bezier(.16,1,.3,1);
  --fd:'Cormorant Garamond',Georgia,serif;
  --fb:'DM Sans',sans-serif;
  --fm:'DM Mono',monospace;
}
html{scroll-behavior:smooth;}
body{font-family:var(--fb);background:var(--bg);color:var(--txt);overflow-x:hidden;line-height:1.6;font-weight:500}
a{color:inherit;text-decoration:none;}
img{max-width:100%;display:block;}
::-webkit-scrollbar{width:3px;}
::-webkit-scrollbar-thumb{background:var(--crim2);}

/* ── PROGRESS ── */
#pbar{position:fixed;top:0;left:0;height:2px;background:linear-gradient(90deg,var(--crim2),var(--or));z-index:9999;transition:width .1s linear;border-radius:0 2px 2px 0;}

/* ── NAV ── */
.nav{
  position:fixed;top:0;left:0;right:0;z-index:500;
  padding:20px clamp(16px,5vw,56px);
  display:flex;align-items:center;justify-content:space-between;
  transition:background .4s,box-shadow .4s,padding .3s;
}
.nav.scrolled{
  background:rgba(7,5,4,.92);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);
  box-shadow:0 1px 0 var(--border);padding:14px clamp(16px,5vw,56px);
}
.nav-logo{
  font-family:var(--fd);font-size:1.15rem;font-weight:600;color:var(--txt);
  max-width:55%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;
}
.nav-logo span{color:var(--or);}
.nav-links{display:flex;gap:28px;align-items:center;}
.nav-links a{font-size:.72rem;font-weight:600;letter-spacing:.12em;text-transform:uppercase;color:var(--txt2);transition:color .2s;}
.nav-links a:hover{color:var(--or);}
.nav-cta{padding:8px 20px;background:var(--crim2);color:#fff !important;border-radius:50px;font-size:.7rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;transition:background .2s,transform .2s !important;}
.nav-cta:hover{background:var(--crim3) !important;transform:translateY(-1px) !important;}
.nav-burger{display:none;flex-direction:column;gap:5px;cursor:pointer;padding:4px;}
.nav-burger span{width:22px;height:1.5px;background:var(--txt2);transition:.3s;display:block;}
.nav-burger.open span:nth-child(1){transform:rotate(45deg) translate(5px,5px);}
.nav-burger.open span:nth-child(2){opacity:0;}
.nav-burger.open span:nth-child(3){transform:rotate(-45deg) translate(5px,-5px);}

/* ── MOBILE MENU ── */
.mnav{
  display:none;position:fixed;inset:0;background:var(--surf);z-index:490;
  flex-direction:column;align-items:center;justify-content:center;gap:28px;
  padding:80px 5% 40px;
}
.mnav.open{display:flex;animation:fadeIn .22s ease;}
.mnav a{font-family:var(--fd);font-style:italic;font-size:clamp(2rem,8vw,3rem);color:var(--txt2);transition:color .2s;}
.mnav a:hover{color:var(--or);}

/* ── HERO ── */
.hero{
  position:relative;min-height:100vh;display:flex;align-items:flex-end;
  overflow:hidden;background:var(--bg);
}
.hero-bg{
  position:absolute;inset:0;
  background:
    radial-gradient(ellipse 55% 70% at 68% 38%,rgba(155,34,38,.28) 0%,transparent 62%),
    radial-gradient(ellipse 35% 50% at 15% 75%,rgba(201,169,110,.08) 0%,transparent 55%),
    linear-gradient(155deg,var(--bg) 42%,#1a0508 100%);
}
.hero-grid{
  position:absolute;inset:0;pointer-events:none;
  background-image:linear-gradient(rgba(201,169,110,.035) 1px,transparent 1px),linear-gradient(90deg,rgba(201,169,110,.035) 1px,transparent 1px);
  background-size:52px 52px;
}
/* Photo côté droit style Elevare */
.hero-photo-panel{
  position:absolute;right:0;top:0;bottom:0;width:42%;
  overflow:hidden;
  clip-path:polygon(8% 0,100% 0,100% 100%,0 100%);
}
.hero-photo-panel img{width:100%;height:100%;object-fit:cover;object-position:center top;}
.hero-photo-gradient{
  position:absolute;inset:0;
  background:linear-gradient(270deg,transparent 40%,var(--bg) 90%);
}
/* Bloc rouge accent */
.hero-accent{
  position:absolute;right:0;bottom:15%;width:42%;height:64px;
  background:linear-gradient(135deg,var(--crim2),var(--crim));
  display:flex;align-items:center;justify-content:flex-end;padding-right:28px;gap:8px;
  clip-path:polygon(8% 0,100% 0,100% 100%,0 100%);
}
.hero-accent span{color:#fff;font-size:.72rem;font-weight:600;letter-spacing:.1em;text-transform:uppercase;}
.hero-accent svg{width:16px;height:16px;color:#fff;flex-shrink:0;}
.hero-content{
  position:relative;z-index:2;
  max-width:58%;
  padding:clamp(80px,12vh,140px) clamp(16px,5vw,56px) clamp(52px,8vw,88px);
}
.hero-eyebrow{
  display:inline-flex;align-items:center;gap:12px;
  font-size:.66rem;font-weight:700;letter-spacing:.18em;text-transform:uppercase;
  color:var(--or);margin-bottom:22px;
  opacity:0;animation:fadeUp .7s var(--ease) .2s forwards;
}
.hero-eyebrow::before{content:'';width:28px;height:1px;background:var(--or);}
.hero-avatar{
  width:64px;height:64px;border-radius:50%;border:2px solid var(--or);
  overflow:hidden;margin-bottom:18px;background:var(--surf2);
  display:flex;align-items:center;justify-content:center;
  font-family:var(--fd);font-size:1.3rem;font-weight:600;color:var(--or);
  opacity:0;animation:fadeUp .7s var(--ease) .3s forwards;
}
.hero-avatar img{width:100%;height:100%;object-fit:cover;}
/* Photo mobile — visible uniquement sur petit écran */
.hero-photo-mobile{
  display:none;
  width:110px;height:110px;border-radius:50%;
  border:3px solid var(--or);overflow:hidden;
  margin:0 auto 22px;background:var(--surf2);
  box-shadow:0 0 0 6px rgba(201,169,110,.12),0 8px 32px rgba(0,0,0,.5);
  opacity:0;animation:fadeUp .7s var(--ease) .3s forwards;
}
.hero-photo-mobile img{width:100%;height:100%;object-fit:cover;object-position:center top;}
.hero-photo-mobile-init{
  width:100%;height:100%;display:flex;align-items:center;justify-content:center;
  font-family:var(--fd);font-size:2.2rem;font-weight:600;color:var(--or);
}
.hero h1{
  font-family:var(--fd);font-size:clamp(2.8rem,7vw,5.8rem);
  font-weight:700;line-height:.97;letter-spacing:-.02em;
  color:var(--txt);margin-bottom:18px;
  opacity:0;animation:fadeUp .8s var(--ease) .38s forwards;
}
.hero h1 em{font-style:normal;-webkit-text-stroke:1px rgba(242,237,230,.3);color:transparent;}
.hero-sub{
  font-size:clamp(.88rem,2vw,1rem);color:var(--txt2);
  line-height:1.78;max-width:400px;margin-bottom:28px;
  opacity:0;animation:fadeUp .8s var(--ease) .52s forwards;
}
.hero-loc{
  font-size:.78rem;color:rgba(201,169,110,.65);
  display:flex;align-items:center;gap:6px;margin-top:8px;
  opacity:0;animation:fadeIn .8s ease .65s forwards;
}
.hero-btns{
  display:flex;gap:12px;flex-wrap:wrap;
  opacity:0;animation:fadeUp .8s var(--ease) .62s forwards;
}
.btn-crim{
  display:inline-flex;align-items:center;gap:7px;
  padding:12px 24px;background:var(--crim2);color:#fff;
  border-radius:50px;font-size:.78rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;
  transition:background .2s,transform .25s var(--ease),box-shadow .25s;border:none;cursor:pointer;
  box-shadow:0 8px 24px rgba(192,57,43,.3);
}
.btn-crim:hover{background:var(--crim3);transform:translateY(-2px);box-shadow:0 14px 36px rgba(192,57,43,.4);}
.btn-or{
  display:inline-flex;align-items:center;gap:7px;
  padding:11px 22px;border:1.5px solid rgba(201,169,110,.4);color:var(--or);
  border-radius:50px;font-size:.78rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;
  transition:border-color .2s,background .2s,transform .25s var(--ease);cursor:pointer;background:transparent;
}
.btn-or:hover{border-color:var(--or);background:var(--or-dim);transform:translateY(-2px);}

/* Stats */
.hero-stats{
  display:flex;gap:0;margin-top:44px;padding-top:32px;
  border-top:1px solid var(--border);flex-wrap:nowrap;overflow-x:auto;
  opacity:0;animation:fadeUp .8s var(--ease) .76s forwards;
}
.hero-stats::-webkit-scrollbar{height:0;}
.h-stat{padding:0 28px 0 0;min-width:80px;}
.h-stat:first-child{padding-left:0;}
.h-stat-val{font-family:var(--fd);font-size:2rem;font-weight:600;color:var(--or);font-style:italic;line-height:1;display:block;}
.h-stat-lbl{font-size:.62rem;color:var(--txt3);letter-spacing:.12em;text-transform:uppercase;margin-top:4px;}

/* scroll hint */
.scroll-hint{
  position:absolute;bottom:28px;left:clamp(16px,5vw,56px);
  display:flex;align-items:center;gap:10px;
  font-size:.62rem;letter-spacing:.16em;text-transform:uppercase;color:var(--txt3);font-weight:600;
  opacity:0;animation:fadeIn 1s ease 1.2s forwards;
}
.scroll-line{width:1px;height:32px;background:linear-gradient(to bottom,var(--or),transparent);animation:scrollPulse 2.2s ease-in-out infinite;}

/* ── SECTION STRUCTURE ── */
.section{padding:clamp(56px,8vw,100px) clamp(16px,5vw,56px);position:relative;}
.section-alt{background:var(--surf);}
.section-inner{max-width:1100px;margin:0 auto;}
.stag{display:inline-flex;align-items:center;gap:10px;margin-bottom:14px;}
.stag-line{width:28px;height:2px;background:var(--crim2);border-radius:2px;}
.stag-text{font-size:.64rem;font-weight:700;letter-spacing:.2em;text-transform:uppercase;color:var(--crim2);}
.stitle{
  font-family:var(--fd);font-size:clamp(1.9rem,4.5vw,3rem);
  font-weight:700;line-height:1.05;letter-spacing:-.01em;margin-bottom:clamp(32px,5vw,52px);
}
.stitle em{font-style:italic;color:var(--or);}
.faq-list{max-width:820px;display:flex;flex-direction:column;gap:12px;}
.faq-item{background:var(--surf);border:1px solid var(--border);border-radius:var(--r-lg);overflow:hidden;transition:border-color .2s;}
.faq-item[open]{border-color:var(--border2);}
.faq-q{cursor:pointer;list-style:none;padding:18px 22px;font-weight:700;font-size:.95rem;color:var(--txt);display:flex;align-items:center;justify-content:space-between;gap:16px;}
.faq-q::-webkit-details-marker{display:none;}
.faq-toggle{flex-shrink:0;width:26px;height:26px;border-radius:50%;background:var(--or-dim);color:var(--or);display:flex;align-items:center;justify-content:center;font-size:1.1rem;line-height:1;transition:transform .2s;}
.faq-item[open] .faq-toggle{transform:rotate(45deg);}
.faq-a{padding:0 22px 20px;font-size:.88rem;line-height:1.75;color:var(--txt2);}

/* ── REVEAL ── */
body.js-on .reveal{opacity:0;transform:translateY(32px);transition:opacity .75s var(--ease),transform .75s var(--ease);}
body.js-on .reveal.vis{opacity:1;transform:translateY(0);}
body.js-on .reveal-l{opacity:0;transform:translateX(-40px);transition:opacity .75s var(--ease),transform .75s var(--ease);}
body.js-on .reveal-l.vis{opacity:1;transform:translateX(0);}
body.js-on .reveal-r{opacity:0;transform:translateX(40px);transition:opacity .75s var(--ease),transform .75s var(--ease);}
body.js-on .reveal-r.vis{opacity:1;transform:translateX(0);}
body.js-on .reveal-clip{opacity:0;clip-path:inset(0 100% 0 0);transition:opacity .6s ease,clip-path .7s var(--ease);}
body.js-on .reveal-clip.vis{opacity:1;clip-path:inset(0 0% 0 0);}
body.js-on .d1{transition-delay:.1s;}
body.js-on .d2{transition-delay:.2s;}
body.js-on .d3{transition-delay:.3s;}
body.js-on .d4{transition-delay:.4s;}
body.js-on .d5{transition-delay:.5s;}

/* ── ABOUT ── */
.about-grid{display:grid;grid-template-columns:1fr 1.5fr;gap:clamp(32px,5vw,72px);align-items:center;}
.about-photo-wrap{
  aspect-ratio:3/4;border-radius:var(--r-lg);overflow:hidden;
  background:var(--surf2);position:relative;
  box-shadow:0 24px 64px rgba(0,0,0,.5);
}
.about-photo-wrap img{width:100%;height:100%;object-fit:cover;object-position:top;transition:transform .6s var(--ease);}
.about-photo-wrap:hover img{transform:scale(1.04);}
.about-photo-initials{
  width:100%;height:100%;display:flex;align-items:center;justify-content:center;
  font-family:var(--fd);font-style:italic;font-size:7rem;color:var(--crim);opacity:.4;
}
.about-badge{
  position:absolute;bottom:-12px;right:-12px;
  width:90px;height:90px;border-radius:50%;
  background:var(--crim2);color:#fff;
  display:flex;flex-direction:column;align-items:center;justify-content:center;
  box-shadow:0 8px 28px rgba(192,57,43,.4);
  animation:badgePulse 3s ease-in-out infinite;
}
.about-badge strong{font-family:var(--fd);font-size:1.7rem;line-height:1;font-style:italic;}
.about-badge span{font-size:.5rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;opacity:.8;margin-top:2px;}
.about-bio{font-size:.96rem;line-height:1.9;color:var(--txt2);margin-bottom:28px;}

/* ── ORBITAL SKILLS ── */
.skills-orbital-wrap{position:relative;width:100%;max-width:780px;margin:0 auto;user-select:none;}
#skillsCanvas{width:100%;display:block;}
.skills-center{
  position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);
  pointer-events:none;z-index:10;
}
.skills-avatar-node{
  width:100px;height:100px;border-radius:50%;
  border:2px solid var(--or);overflow:hidden;
  background:var(--surf2);
  box-shadow:0 0 0 8px rgba(201,169,110,.08),0 12px 36px rgba(0,0,0,.5);
}
.skills-avatar-node img{width:100%;height:100%;object-fit:cover;object-position:top;}
.skills-avatar-init{
  width:100%;height:100%;display:flex;align-items:center;justify-content:center;
  font-family:var(--fd);font-style:italic;font-size:2.2rem;color:var(--or);
}
.sk-node{
  position:absolute;transform:translate(-50%,-50%);
  background:var(--surf);border:1px solid var(--border2);
  border-radius:50px;padding:7px 16px;
  font-size:.75rem;font-weight:500;color:var(--txt2);
  white-space:nowrap;cursor:default;
  box-shadow:0 4px 14px rgba(0,0,0,.3);
  transition:background .25s,border-color .25s,color .25s,transform .25s var(--ease);
  max-width:160px;overflow:hidden;text-overflow:ellipsis;
}
.sk-node:hover{background:var(--crim2);color:#fff;border-color:var(--crim2);transform:translate(-50%,-50%) scale(1.12);}
/* Mobile fallback pills */
.skills-pills-mobile{display:none;flex-wrap:wrap;gap:8px;justify-content:center;padding:8px 0;}
.skill-pill-mob{
  display:inline-block;background:var(--surf);border:1px solid var(--border2);
  border-radius:50px;padding:7px 16px;font-size:.78rem;font-weight:500;color:var(--txt2);
  word-break:break-word;max-width:100%;
}
.langs-row{display:flex;flex-wrap:wrap;gap:10px;justify-content:center;margin-top:32px;}
.lang-chip{
  display:inline-flex;align-items:center;gap:7px;
  padding:7px 16px;background:var(--surf);border:1px solid var(--border2);
  border-radius:50px;font-size:.76rem;font-weight:500;color:var(--txt2);
  transition:background .2s,border-color .2s,transform .2s var(--ease);
}
.lang-chip:hover{background:var(--or-dim);border-color:var(--or);color:var(--or);transform:translateY(-2px);}
.lang-chip-dot{width:6px;height:6px;border-radius:50%;background:var(--crim2);flex-shrink:0;}
.lang-level{font-size:.64rem;color:var(--txt3);}

/* ── POURQUOI MOI ── */
.why-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:18px;}
.why-card{
  padding:32px 24px;border:1px solid var(--border);border-radius:var(--r);
  background:var(--surf);position:relative;overflow:hidden;
  transition:border-color .3s,transform .35s var(--ease),box-shadow .3s;
}
.why-card::before{
  content:'';position:absolute;top:0;left:0;right:0;height:2px;
  background:linear-gradient(90deg,var(--crim2),var(--or));
  transform:scaleX(0);transform-origin:left;transition:transform .4s var(--ease);
}
.why-card:hover{border-color:var(--border2);transform:translateY(-6px) scale(1.02);box-shadow:0 22px 60px rgba(0,0,0,.55),0 0 0 1px rgba(201,169,110,.15);}
.why-card:hover::before{transform:scaleX(1);}
@keyframes whyPop{0%{opacity:0;transform:translateY(26px) scale(.97)}to{opacity:1;transform:none}}
/* ========== WOW ANIMATIONS ========== */
@keyframes cardReveal { 0%{opacity:0;transform:translateY(40px) scale(.94)} 60%{transform:translateY(-5px) scale(1.01)} 100%{opacity:1;transform:none} }
@keyframes iconPop { 0%{transform:scale(0) rotate(-30deg)} 70%{transform:scale(1.15) rotate(5deg)} 100%{transform:scale(1) rotate(0)} }
@keyframes shimmerSlide { 0%{left:-100%} 100%{left:200%} }
@keyframes borderPulse { 0%,100%{border-color:rgba(var(--accent-rgb,109,40,217),.15)} 50%{border-color:rgba(var(--accent-rgb,109,40,217),.5)} }

.why-card.reveal.vis{animation:whyPop .55s cubic-bezier(.22,1,.36,1) both;}
.why-num{font-family:var(--fm);font-size:.62rem;color:var(--txt3);margin-bottom:18px;letter-spacing:.1em;}

.why-title{font-family:var(--fd);font-size:1.15rem;font-weight:700;color:var(--txt);margin-bottom:10px;font-style:italic;letter-spacing:-.02em;}
.why-desc{font-size:.82rem;color:var(--txt2);line-height:1.75;}

/* ── TIMELINE ── */
.timeline-grid{display:grid;grid-template-columns:1fr 1fr;gap:clamp(28px,5vw,64px);}
.tl-col-head{
  font-size:.66rem;font-weight:700;letter-spacing:.18em;text-transform:uppercase;
  color:var(--or);margin-bottom:28px;display:flex;align-items:center;gap:10px;
}
.tl-col-icon{
  width:34px;height:34px;border-radius:var(--r-sm);
  background:var(--or-dim);display:flex;align-items:center;justify-content:center;flex-shrink:0;
}
.tl-col-icon svg{stroke:var(--or);width:16px;height:16px;}
.tl{position:relative;padding-left:24px;}
.tl::before{
  content:'';position:absolute;left:0;top:0;bottom:0;width:1.5px;
  background:linear-gradient(to bottom,var(--crim2),var(--border),transparent);
}
.tl-item{position:relative;margin-bottom:28px;}
body.js-on .tl-item{opacity:0;transform:translateX(-14px);transition:opacity .55s var(--ease),transform .55s var(--ease);}
body.js-on .tl-item.tl-vis{opacity:1;transform:translateX(0);}
.tl-dot{
  position:absolute;left:-28px;top:5px;
  width:9px;height:9px;border-radius:50%;
  background:var(--crim2);border:2px solid var(--bg);
  box-shadow:0 0 0 3px rgba(192,57,43,.2);
  transition:box-shadow .3s;
}
.tl-item:hover .tl-dot{box-shadow:0 0 0 6px rgba(192,57,43,.15);}
.tl-period{font-family:var(--fm);font-size:.62rem;color:var(--or);letter-spacing:.1em;margin-bottom:5px;}
.tl-title{font-family:var(--fd);font-size:1.05rem;font-weight:700;color:var(--txt);margin-bottom:3px;}
.tl-sub{font-size:.8rem;color:var(--txt2);}
.tl-badge{
  display:inline-flex;margin-top:7px;padding:3px 11px;
  background:rgba(192,57,43,.15);border:1px solid rgba(192,57,43,.3);
  border-radius:50px;font-size:.65rem;color:var(--crim3);font-weight:600;
}

/* ── PROJETS CARROUSEL ── */
.car-outer{position:relative;}
.car-wrap{overflow:hidden;cursor:grab;}
.car-wrap:active{cursor:grabbing;}
.car-track{display:flex;gap:20px;transition:transform .45s var(--ease);will-change:transform;}
.proj-card{
  flex:0 0 calc(33.33% - 14px);min-width:280px;
  border-radius:var(--r-lg);overflow:hidden;
  border:1px solid var(--border);background:var(--surf);
  box-shadow:0 4px 18px rgba(0,0,0,.3);
  transition:border-color .35s,box-shadow .35s,transform .35s var(--ease);
}
.proj-card:hover{border-color:var(--border2);box-shadow:0 14px 40px rgba(0,0,0,.5);transform:translateY(-4px);}
@media(max-width:1024px){.proj-card{flex:0 0 calc(50% - 10px);}}
@media(max-width:640px){.proj-card{flex:0 0 88vw;min-width:0;}}
.car-nav{display:flex;justify-content:flex-end;gap:9px;margin-bottom:20px;}
.car-btn{
  width:42px;height:42px;border-radius:50%;
  border:1px solid var(--border2);background:var(--surf);color:var(--txt2);
  display:flex;align-items:center;justify-content:center;
  cursor:pointer;transition:border-color .2s,background .2s,color .2s;
}
.car-btn:hover{border-color:var(--or);color:var(--or);background:var(--or-dim);}
.car-btn:disabled{opacity:.3;pointer-events:none;}
.car-btn svg{width:17px;height:17px;stroke:currentColor;fill:none;stroke-width:2;}
.car-dots{display:flex;justify-content:center;gap:7px;margin-top:22px;}
.c-dot{width:7px;height:7px;border-radius:50%;background:var(--border2);cursor:pointer;transition:background .25s,width .25s;}
.c-dot.active{background:var(--or);width:22px;border-radius:4px;}
/* Galerie mini */
.proj-gallery{position:relative;aspect-ratio:16/9;overflow:hidden;background:var(--surf2);}
.proj-slides{position:absolute;inset:0;display:flex;transition:transform .4s var(--ease);}
.proj-slide{min-width:100%;flex-shrink:0;height:100%;}
.proj-slide img{width:100%;height:100%;object-fit:cover;}
.proj-ph{width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:2.5rem;opacity:.2;}
.proj-mbtn{
  position:absolute;top:50%;transform:translateY(-50%);
  width:28px;height:28px;border-radius:50%;
  background:rgba(10,8,6,.7);border:1px solid rgba(255,255,255,.1);
  display:flex;align-items:center;justify-content:center;cursor:pointer;z-index:4;
  transition:background .2s;
}
.proj-mbtn:hover{background:var(--crim2);}
.proj-mbtn svg{width:11px;height:11px;stroke:#fff;fill:none;stroke-width:2.5;}
.proj-mbtn.prev{left:7px;}.proj-mbtn.next{right:7px;}
.proj-mdots{position:absolute;bottom:7px;left:50%;transform:translateX(-50%);display:flex;gap:4px;}
.proj-mdot{width:4px;height:4px;border-radius:50%;background:rgba(255,255,255,.4);cursor:pointer;transition:background .2s;}
.proj-mdot.active{background:var(--or);}
.proj-overlay{position:absolute;inset:0;background:linear-gradient(to top,rgba(7,5,4,.4) 0%,transparent 50%);}
.proj-body{padding:20px 20px 18px;}
.proj-num{font-family:var(--fm);font-size:.6rem;color:var(--txt3);letter-spacing:.1em;margin-bottom:7px;}
.proj-title{font-family:var(--fd);font-size:1.2rem;font-style:italic;margin-bottom:7px;color:var(--txt);}
.proj-desc{font-size:.8rem;color:var(--txt2);line-height:1.65;margin-bottom:14px;}
.proj-links{display:flex;gap:7px;flex-wrap:wrap;}
.plk{
  display:inline-flex;align-items:center;gap:5px;padding:6px 14px;border-radius:50px;
  font-size:.7rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;
  cursor:pointer;border:none;transition:.2s;
}
.plk-p{background:var(--crim2);color:#fff;}
.plk-p:hover{background:var(--crim3);box-shadow:0 6px 18px rgba(192,57,43,.3);}
.plk-v{border:1px solid rgba(201,169,110,.35);color:var(--or);background:var(--or-dim);}
.plk-v:hover{background:rgba(201,169,110,.2);border-color:var(--or);}
.plk-s{border:1px solid var(--border2);color:var(--txt2);background:transparent;}
.plk-s:hover{border-color:var(--border2);color:var(--txt);}

/* ── SERVICES ── */
.svc-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:16px;}
.svc-card{
  padding:28px 22px;border:1px solid var(--border);border-radius:var(--r);
  background:var(--surf);position:relative;overflow:hidden;
  transition:border-color .3s,transform .35s var(--ease),box-shadow .3s;
}
.svc-card::after{
  content:'';position:absolute;bottom:0;left:0;right:0;height:2px;
  background:linear-gradient(90deg,var(--crim2),var(--or));
  transform:scaleX(0);transition:transform .4s var(--ease);transform-origin:left;
}
.svc-card:hover{border-color:var(--border2);transform:translateY(-4px);box-shadow:0 14px 38px rgba(0,0,0,.4);}
.svc-card:hover::after{transform:scaleX(1);}
.svc-num{font-size:.62rem;font-weight:700;letter-spacing:.15em;margin-bottom:16px;opacity:.7;}

.svc-title{font-family:var(--fd);font-size:1.05rem;font-weight:700;color:var(--txt);margin-bottom:9px;}
.svc-desc{font-size:.8rem;color:var(--txt2);line-height:1.72;}

/* ── FORMATIONS PROPOSÉES — Cartes style homepage ── */
.fp-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:22px;}
.fp-card{
  border:1px solid var(--border);border-radius:var(--r-lg);overflow:hidden;
  background:var(--surf);
  transition:border-color .3s,transform .35s var(--ease),box-shadow .3s;
}
.fp-card:hover{border-color:var(--border2);transform:translateY(-5px);box-shadow:0 18px 48px rgba(0,0,0,.5);}
.fp-card-img{width:100%;aspect-ratio:16/9;object-fit:cover;background:var(--surf2);}
.fp-card-ph{
  width:100%;aspect-ratio:16/9;
  background:linear-gradient(135deg,var(--surf2),#1a0508);
  display:flex;align-items:center;justify-content:center;
}
.fp-card-ph svg{width:32px;height:32px;color:rgba(201,169,110,.2);}
.fp-card-body{padding:22px;}
.fp-badge{font-size:.6rem;font-weight:600;letter-spacing:.14em;text-transform:uppercase;color:var(--crim2);margin-bottom:9px;}
.fp-title{font-family:var(--fd);font-size:1.2rem;font-weight:700;color:var(--txt);line-height:1.2;margin-bottom:9px;}
.fp-desc{font-size:.8rem;color:var(--txt2);line-height:1.65;}
.fp-foot{
  display:flex;align-items:center;justify-content:space-between;
  margin-top:16px;padding-top:14px;
  border-top:1px solid var(--border);
}
.fp-price{font-family:var(--fd);font-size:1.15rem;font-weight:600;color:var(--or);font-style:italic;}
.fp-btn{
  display:inline-flex;align-items:center;gap:5px;
  padding:7px 16px;background:var(--crim2);color:#fff;
  border-radius:50px;font-size:.7rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;
  transition:background .2s,box-shadow .2s;border:none;cursor:pointer;
}
.fp-btn:hover{background:var(--crim3);box-shadow:0 6px 18px rgba(192,57,43,.3);}

/* ── TÉMOIGNAGES ── */
.testi-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;}
.testi-card{background:var(--surf);border:1px solid var(--border);border-radius:var(--r-lg);padding:28px 26px;display:flex;flex-direction:column;transition:transform .25s var(--ease),border-color .25s;}
.testi-card:hover{transform:translateY(-4px);border-color:var(--border2);}
.testi-stars{display:flex;gap:3px;margin-bottom:14px;}
.testi-star{width:13px;height:13px;fill:var(--or);}
.testi-quote-mark{font-family:var(--fd);font-size:2.4rem;line-height:.7;color:var(--or-dim);margin-bottom:6px;}
.testi-text{font-size:.9rem;color:var(--txt2);line-height:1.75;font-style:italic;flex:1;margin-bottom:20px;}
.testi-author{display:flex;align-items:center;gap:12px;padding-top:16px;border-top:1px solid var(--border);}
.testi-avatar{width:42px;height:42px;border-radius:50%;overflow:hidden;flex-shrink:0;background:var(--or);display:flex;align-items:center;justify-content:center;font-family:var(--fd);font-size:.9rem;color:var(--bg);}
.testi-avatar img{width:100%;height:100%;object-fit:cover;}
.testi-name{font-size:.82rem;font-weight:700;color:var(--txt);}
.testi-role{font-size:.68rem;color:var(--txt3);margin-top:2px;}
@media(max-width:900px){.testi-grid{grid-template-columns:1fr 1fr;}}
@media(max-width:640px){.testi-grid{grid-template-columns:1fr;}}

/* ── CONTACT ── */
.ct-grid{display:grid;grid-template-columns:1fr 1.3fr;gap:clamp(28px,5vw,64px);align-items:start;}
.ct-head{font-family:var(--fd);font-size:clamp(1.7rem,3.5vw,2.4rem);font-weight:700;font-style:italic;line-height:1.2;margin-bottom:24px;}
.ct-head em{color:var(--or);font-style:normal;}
.ct-list{display:flex;flex-direction:column;gap:11px;}
.ct-item{
  display:flex;align-items:center;gap:14px;padding:12px 16px;
  border:1px solid var(--border);border-radius:var(--r-sm);background:var(--surf);
  transition:border-color .3s,background .3s,transform .3s var(--ease);
  position:relative;overflow:hidden;
}
.ct-item.is-link{cursor:pointer;}
.ct-item.is-link::after{content:'→';position:absolute;right:14px;top:50%;transform:translateY(-50%) translateX(8px);font-size:.8rem;color:var(--or);opacity:0;transition:opacity .25s,transform .25s var(--ease);}
.ct-item.is-link:hover::after{opacity:1;transform:translateY(-50%) translateX(0);}
.ct-item.is-link:hover{border-color:var(--border2);background:var(--or-dim);transform:translateX(4px);}
.ct-icon{width:34px;height:34px;border-radius:var(--r-sm);background:rgba(192,57,43,.14);display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:background .3s;}
.ct-item.is-link:hover .ct-icon{background:rgba(192,57,43,.25);}
.ct-icon svg{width:14px;height:14px;stroke:var(--crim2);fill:none;}
.ct-lbl{font-size:.62rem;color:var(--txt3);letter-spacing:.12em;text-transform:uppercase;margin-bottom:2px;font-weight:700;}
.ct-val{font-size:.88rem;font-weight:600;color:var(--txt);}
.ct-socials{display:flex;gap:9px;margin-top:20px;flex-wrap:wrap;}
.ct-soc{
  width:40px;height:40px;border-radius:50%;
  border:1px solid var(--border2);background:var(--surf);color:var(--txt2);
  display:flex;align-items:center;justify-content:center;
  transition:border-color .3s,background .3s,color .3s,transform .3s var(--ease);
}
.ct-soc:hover{border-color:var(--crim2);background:rgba(192,57,43,.15);color:var(--crim3);transform:translateY(-3px) scale(1.08);}
.ct-soc svg{width:15px;height:15px;stroke:currentColor;fill:none;}
.ct-box{
  background:var(--surf2);border:1px solid var(--border);border-radius:var(--r-lg);padding:32px;
}
.ct-quote{
  font-family:var(--fd);font-style:italic;font-size:1.4rem;font-weight:500;
  line-height:1.5;color:var(--txt2);margin-bottom:24px;
}
.ct-quote::before{content:'\201C';color:var(--or);}
.ct-quote::after{content:'\201D';color:var(--or);}
.ct-actions{display:flex;flex-direction:column;gap:10px;}

/* ── VIDEO MODAL ── */
.vmodal{display:none;position:fixed;inset:0;background:rgba(7,5,4,.97);z-index:9200;align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(20px);}
.vmodal.open{display:flex;animation:fadeIn .22s ease;}
.vmodal-inner{position:relative;width:100%;max-width:940px;}
.vmodal-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:11px;gap:10px;}
.vmodal-title{font-family:var(--fd);font-style:italic;font-size:1.05rem;color:rgba(255,255,255,.6);flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.vmodal-close{width:36px;height:36px;border-radius:50%;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.13);color:#fff;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:1rem;transition:background .2s;}
.vmodal-close:hover{background:var(--crim2);}
.vplayer{position:relative;aspect-ratio:16/9;border-radius:var(--r);overflow:hidden;background:#000;border:1px solid rgba(155,34,38,.3);box-shadow:0 0 60px rgba(155,34,38,.2);}
.vplayer iframe,.vplayer video{position:absolute;inset:0;width:100%;height:100%;border:none;}
.vplayer video{object-fit:contain;background:#000;}

/* ── LIGHTBOX ── */
.lbox{display:none;position:fixed;inset:0;background:rgba(7,5,4,.97);z-index:9000;align-items:center;justify-content:center;padding:20px;backdrop-filter:blur(20px);}
.lbox.open{display:flex;animation:fadeIn .22s ease;}
.lbox-in{position:relative;max-width:980px;width:100%;}
.lbox-img{border-radius:var(--r);overflow:hidden;max-height:80vh;display:flex;align-items:center;justify-content:center;background:#111;}
.lbox-img img{max-height:80vh;object-fit:contain;width:100%;}
.lbox-close{position:absolute;top:-42px;right:0;width:34px;height:34px;border-radius:50%;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.13);color:#fff;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:1rem;transition:background .2s;}
.lbox-close:hover{background:var(--crim2);}
.lbox-nav{position:absolute;top:50%;transform:translateY(-50%);width:40px;height:40px;border-radius:50%;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.13);color:#fff;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:background .2s;}
.lbox-nav:hover{background:var(--crim2);}
.lbox-nav.prev{left:-52px;}.lbox-nav.next{right:-52px;}
.lbox-ctr{text-align:center;margin-top:11px;font-size:.7rem;color:rgba(255,255,255,.3);font-family:var(--fm);}

/* ── FOOTER ── */
.footer{padding:28px clamp(16px,5vw,56px);border-top:1px solid var(--border);background:var(--surf);}
.footer-in{max-width:1100px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;}
.footer-brand{font-family:var(--fd);font-size:1.1rem;font-style:italic;color:var(--or);}
.footer-copy{font-size:.7rem;color:var(--txt3);font-weight:600;}
.footer-pow{font-size:.68rem;color:var(--txt3);}
.footer-pow a{color:var(--or);transition:color .2s;}

/* ── KEYFRAMES ── */
@keyframes fadeUp{from{opacity:0;transform:translateY(26px);}to{opacity:1;transform:translateY(0);}}
@keyframes fadeIn{from{opacity:0;}to{opacity:1;}}
@keyframes scrollPulse{0%,100%{opacity:.4;transform:scaleY(1);}50%{opacity:1;transform:scaleY(.6);}}
@keyframes badgePulse{0%,100%{box-shadow:0 0 0 0 rgba(192,57,43,.4);}50%{box-shadow:0 0 0 12px rgba(192,57,43,.0);}}

/* ── RESPONSIVE ── */
@media(max-width:1000px){
  .hero-photo-panel,.hero-accent{display:none;}
  .hero-photo-mobile{display:block;}
  .hero-content{max-width:100%;text-align:center;padding-top:clamp(90px,14vh,140px);}
  .hero-eyebrow{justify-content:center;}
  .hero-sub{margin-left:auto;margin-right:auto;}
  .hero-loc{justify-content:center;}
  .hero-btns{justify-content:center;}
  .hero-stats{justify-content:center;flex-wrap:wrap;}
  .about-grid{grid-template-columns:1fr;gap:36px;}
  .about-photo-wrap{max-width:320px;margin:0 auto;}
  .timeline-grid{grid-template-columns:1fr;gap:36px;}
  .ct-grid{grid-template-columns:1fr;gap:36px;}
}
@media(max-width:768px){
  .nav-links{display:none;}
  .nav-burger{display:flex;}
  .section{padding:48px clamp(12px,4vw,32px);}
  .why-grid,.svc-grid,.fp-grid{grid-template-columns:1fr;}
  .hero-stats{gap:0;flex-wrap:wrap;}
  .h-stat{padding:0 18px 0 0;flex:1;min-width:80px;}
  .lbox-nav.prev{left:-4px;}.lbox-nav.next{right:-4px;}
  .section-inner{padding:0 2px;}
  .skills-orbital-wrap{display:none!important;}
  .skills-pills-mobile{display:flex!important;}
}
@media(max-width:480px){
  .hero h1{font-size:2.1rem;}
  .stitle{font-size:1.6rem;}
  .footer-in{flex-direction:column;text-align:center;}
  .hero-btns{flex-direction:column;align-items:center;}
  .btn-crim,.btn-or{justify-content:center;width:100%;}
  .h-stat{flex:0 0 calc(50% - 9px);border-right:none;padding:8px 0;}
  .h-stat:nth-child(odd){padding-right:9px;border-right:1px solid rgba(255,255,255,.15);}
  .hero-photo-mobile-circle{width:100px;height:100px;}
}
@media(max-width:360px){
  .nav{padding:10px 12px;}
  .section{padding:36px 10px;}
  .hero h1{font-size:1.8rem;}
}
</style>
</head>
<body><script>document.body.classList.add('js-on');</script>

<div id="pbar" style="width:0"></div>

<!-- Mobile menu -->
<div class="mnav" id="mnav">
  <?php if ($bio): ?><a href="#about" onclick="closeMN()">À propos</a><?php endif; ?>
  <?php if (!empty($portfolio['competences']) || !empty($portfolio['langues'])): ?><a href="#competences" onclick="closeMN()">Compétences</a><?php endif; ?>
  <?php if (!empty($portfolio['pourquoi_moi'])): ?><a href="#why" onclick="closeMN()">Atouts</a><?php endif; ?>
  <?php if (!empty($portfolio['formations']) || !empty($portfolio['experiences'])): ?><a href="#parcours" onclick="closeMN()">Parcours</a><?php endif; ?>
  <?php if (!empty($portfolio['projets'])): ?><a href="#projects" onclick="closeMN()">Projets</a><?php endif; ?>
  <?php if (!empty($portfolio['services'])): ?><a href="#services" onclick="closeMN()">Services</a><?php endif; ?>
  <?php if (!empty($portfolio['formations_proposees'])): ?><a href="#formations" onclick="closeMN()">Formations</a><?php endif; ?>
  <?php if (!empty($portfolio['temoignages'])): ?><a href="#temoignages" onclick="closeMN()">Avis</a><?php endif; ?>
  <?php if (!empty($portfolio['faq'])): ?><a href="#faq" onclick="closeMN()">FAQ</a><?php endif; ?>
  <a href="#contact" onclick="closeMN()">Contact</a>
</div>

<!-- Nav -->
<nav class="nav" id="nav">
  <div class="nav-logo"><?= $fullName ?: 'Portfolio' ?><span>.</span></div>
  <div class="nav-links">
    <?php if ($bio): ?><a href="#about">À propos</a><?php endif; ?>
    <?php if (!empty($portfolio['competences']) || !empty($portfolio['langues'])): ?><a href="#competences">Compétences</a><?php endif; ?>
    <?php if (!empty($portfolio['pourquoi_moi'])): ?><a href="#why">Atouts</a><?php endif; ?>
    <?php if (!empty($portfolio['formations']) || !empty($portfolio['experiences'])): ?><a href="#parcours">Parcours</a><?php endif; ?>
    <?php if (!empty($portfolio['projets'])): ?><a href="#projects">Projets</a><?php endif; ?>
    <?php if (!empty($portfolio['services'])): ?><a href="#services">Services</a><?php endif; ?>
    <?php if (!empty($portfolio['formations_proposees'])): ?><a href="#formations">Formations</a><?php endif; ?>
    <?php if (!empty($portfolio['temoignages'])): ?><a href="#temoignages">Avis</a><?php endif; ?>
    <?php if (!empty($portfolio['faq'])): ?><a href="#faq">FAQ</a><?php endif; ?>
    <a href="#contact" class="nav-cta">Contact</a>
  </div>
  <div class="nav-burger" id="burger" onclick="toggleMN()"><span></span><span></span><span></span></div>
</nav>

<!-- HERO -->
<section class="hero" id="hero">
  <div class="hero-bg"></div>
  <div class="hero-grid"></div>
  <?php if (!empty($portfolio['photo_path'])): ?>
  <div class="hero-photo-panel">
    <img src="<?= htmlspecialchars($photoPath) ?>" alt="<?= $fullName ?>">
    <div class="hero-photo-gradient"></div>
  </div>
  <div class="hero-accent">
    <span>Explorer le profil</span>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
  </div>
  <?php endif; ?>
  <div class="hero-content">
    <div class="hero-eyebrow"><?= $titre ?: 'Portfolio Professionnel' ?></div>
    <?php /* Photo mobile — remplace le panneau latéral sur petit écran */ ?>
    <div class="hero-photo-mobile">
      <?php if ($photoPath): ?>
      <img src="<?= htmlspecialchars($photoPath) ?>" alt="<?= $fullName ?>">
      <?php else: ?><div class="hero-photo-mobile-init"><?= $initials ?></div><?php endif; ?>
    </div>
    <?php if (empty($portfolio['photo_path'])): ?>
    <div class="hero-avatar"><?= $initials ?></div>
    <?php endif; ?>
    <h1><?= htmlspecialchars($portfolio['nom'] ?? '') ?><br><em><?= htmlspecialchars($portfolio['prenom'] ?? '') ?></em></h1>
    <?php if ($bio): ?><p class="hero-sub"><?= htmlspecialchars(mb_substr($bio,0,170)) ?><?= mb_strlen($bio)>170?'…':'' ?></p><?php endif; ?>
    <?php if ($loc): ?><div class="hero-loc"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg><?= $loc ?></div><?php endif; ?>
    <div class="hero-btns" style="margin-top:26px">
      <a href="#contact" class="btn-crim"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>Me contacter</a>
      <?php if (!empty($portfolio['projets'])): ?><a href="#projects" class="btn-or">Voir mes projets <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg></a><?php endif; ?>
    </div>
    <?php
    $stats=array_filter([
      !empty($portfolio['nb_annees'])?['v'=>(int)$portfolio['nb_annees'].'+'  ,'l'=>"Ans d'exp."]:null,
      !empty($portfolio['nb_projets'])?['v'=>(int)$portfolio['nb_projets'].'+','l'=>'Projets']:null,
      !empty($portfolio['nb_clients'])?['v'=>(int)$portfolio['nb_clients'].'+','l'=>'Clients']:null,
    ]);
    if($stats):?>
    <div class="hero-stats">
      <?php foreach($stats as $s): ?><div class="h-stat"><span class="h-stat-val"><?= $s['v'] ?></span><div class="h-stat-lbl"><?= $s['l'] ?></div></div><?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <div class="scroll-hint"><div class="scroll-line"></div><span>Défiler</span></div>
</section>

<!-- À PROPOS -->
<?php if ($bio): ?>
<section class="section section-alt" id="about">
  <div class="section-inner">
    <?php if ($bio): ?>
    <div class="about-grid" style="margin-bottom:clamp(40px,6vw,72px)">
      <div class="reveal-l">
        <div class="about-photo-wrap">
          <?php if ($photoPath): ?>
          <img src="<?= htmlspecialchars($photoPath) ?>" alt="<?= $fullName ?>">
          <?php else: ?>
          <div class="about-photo-initials"><?= $initials ?></div>
          <?php endif; ?>
          <?php if (!empty($portfolio['nb_annees'])): ?>
          <div class="about-badge"><strong><?= (int)$portfolio['nb_annees'] ?></strong><span>ans exp.</span></div>
          <?php endif; ?>
        </div>
      </div>
      <div class="reveal-r">
        <div class="stag"><div class="stag-line"></div><div class="stag-text">À propos</div></div>
        <h2 class="stitle" style="font-size:clamp(1.7rem,3.5vw,2.5rem);margin-bottom:20px">Qui <em>suis-je</em>&nbsp;?</h2>
        <p class="about-bio"><?= nl2br($bio) ?></p>
      </div>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- COMPÉTENCES ORBITAL + LANGUES (section indépendante : suit l'ordre choisi dans le formulaire) -->
<?php if (!empty($portfolio['competences']) || !empty($portfolio['langues'])): ?>
<section class="section section-alt" id="competences">
  <div class="section-inner">
    <?php if (!empty($portfolio['competences'])): ?>
    <div class="reveal">
      <div class="stag" style="justify-content:center"><div class="stag-line"></div><div class="stag-text">Compétences</div><div class="stag-line"></div></div>
      <h2 class="stitle" style="text-align:center;margin-bottom:32px">Mon <em>expertise</em></h2>
    </div>
    <div class="skills-orbital-wrap reveal" id="orbWrap">
      <canvas id="skillsCanvas"></canvas>
      <div class="skills-center" id="skillsCtr">
        <div class="skills-avatar-node">
          <?php if ($photoPath): ?>
          <img src="<?= htmlspecialchars($photoPath) ?>" alt="<?= $fullName ?>">
          <?php else: ?><div class="skills-avatar-init"><?= $initials ?></div><?php endif; ?>
        </div>
      </div>
    </div>
    <!-- Mobile fallback pills (hidden on desktop, shown on mobile) -->
    <div class="skills-pills-mobile" id="skillsPillsMobile">
      <?php foreach($portfolio['competences'] as $_c): $_n=is_array($_c)?($_c['nom']??''):(string)$_c; if(!trim($_n))continue; ?>
      <span class="skill-pill-mob"><?= htmlspecialchars(trim($_n)) ?></span>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if (!empty($portfolio['langues'])): ?>
    <div class="reveal langs-row" style="margin-top:<?= !empty($portfolio['competences']) ? '40px' : '0' ?>">
      <?php foreach ($portfolio['langues'] as $l): $nom=_ln($l);$niv=_ll($l);if(!$nom)continue; ?>
      <div class="lang-chip"><div class="lang-chip-dot"></div><span><?= htmlspecialchars($nom) ?></span><?php if($niv): ?><span class="lang-level">(<?= htmlspecialchars($niv) ?>)</span><?php endif; ?></div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- POURQUOI MOI -->
<?php if (!empty($portfolio['pourquoi_moi'])): ?>
<section class="section" id="why">
  <div class="section-inner">
    <div class="reveal"><div class="stag"><div class="stag-line"></div><div class="stag-text">Atouts</div></div><h2 class="stitle">Pourquoi me <em>choisir</em>&nbsp;?</h2></div>
    <div class="why-grid">
      <?php foreach($portfolio['pourquoi_moi'] as $i=>$item): if(empty($item['titre']))continue; ?>
      <div class="why-card reveal d<?= min($i+1,5) ?>">
        <div class="why-num"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></div>
        <div class="why-title"><?= htmlspecialchars($item['titre']) ?></div>
        <?php if(!empty($item['description'])): ?><div class="why-desc"><?= nl2br(htmlspecialchars($item['description'])) ?></div><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- PARCOURS -->
<?php if (!empty($portfolio['formations']) || !empty($portfolio['experiences'])): ?>
<section class="section section-alt" id="parcours">
  <div class="section-inner">
    <div class="reveal"><div class="stag"><div class="stag-line"></div><div class="stag-text">Parcours</div></div><h2 class="stitle">Mon <em>parcours</em></h2></div>
    <div class="timeline-grid">
      <?php if (!empty($portfolio['formations'])): ?>
      <div class="reveal-l d1">
        <div class="tl-col-head">
          <div class="tl-col-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg></div>Formation
        </div>
        <div class="tl" id="tl-f">
          <?php foreach($portfolio['formations'] as $f): if(empty($f['filiere']))continue; ?>
          <div class="tl-item"><div class="tl-dot"></div>
            <?php if(!empty($f['annee'])): ?><div class="tl-period"><?= htmlspecialchars($f['annee']) ?></div><?php endif; ?>
            <div class="tl-title"><?= htmlspecialchars($f['filiere']) ?></div>
            <?php if(!empty($f['ecole'])): ?><div class="tl-sub"><?= htmlspecialchars($f['ecole']) ?></div><?php endif; ?>
            <?php if(!empty($f['diplome'])): ?><span class="tl-badge"><?= htmlspecialchars($f['diplome']) ?></span><?php endif; ?>
            <?php if(!empty($f['diplome_image'])): ?>
            <div class="tl-media"><a href="/<?= htmlspecialchars($f['diplome_image']) ?>" target="_blank" rel="noopener"><img src="/<?= htmlspecialchars($f['diplome_image']) ?>" alt="Diplôme" loading="lazy"></a></div>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
      <?php if (!empty($portfolio['experiences'])): ?>
      <div class="reveal-r d2">
        <div class="tl-col-head">
          <div class="tl-col-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/></svg></div>Expérience
        </div>
        <div class="tl" id="tl-e">
          <?php foreach($portfolio['experiences'] as $e): if(empty($e['lieu']))continue; ?>
          <div class="tl-item"><div class="tl-dot"></div>
            <?php if(!empty($e['duree'])): ?><div class="tl-period"><?= htmlspecialchars($e['duree']) ?></div><?php endif; ?>
            <div class="tl-title"><?= htmlspecialchars($e['lieu']) ?></div>
            <?php if(!empty($e['attestation'])): ?><span class="tl-badge">Attestation : <?= htmlspecialchars($e['attestation']) ?></span><?php endif; ?>
            <?php if(!empty($e['attestation_image'])): ?>
            <div class="tl-media"><a href="/<?= htmlspecialchars($e['attestation_image']) ?>" target="_blank" rel="noopener"><img src="/<?= htmlspecialchars($e['attestation_image']) ?>" alt="Attestation" loading="lazy"></a></div>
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

<!-- PROJETS -->
<?php if (!empty($portfolio['projets'])):
$pvids=[];foreach($portfolio['projets'] as $pi=>$pv) $pvids[]=['titre'=>$pv['titre']??'','url'=>trim($pv['lien_video']??'')?:(!empty($pv['video_path'])?'/'.ltrim($pv['video_path'],'/'):'')];
?>
<section class="section" id="projects">
  <div class="section-inner">
    <div class="reveal" style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:18px;margin-bottom:32px">
      <div><div class="stag"><div class="stag-line"></div><div class="stag-text">Réalisations</div></div><h2 class="stitle" style="margin-bottom:0">Projets <em>sélectionnés</em></h2></div>
      <div class="car-nav" style="align-self:flex-end">
        <button class="car-btn" id="cPrev" onclick="carMove(-1)" aria-label="Précédent"><svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg></button>
        <button class="car-btn" id="cNext" onclick="carMove(1)"  aria-label="Suivant"><svg viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg></button>
      </div>
    </div>
    <div class="car-outer"><div class="car-wrap" id="cWrap"><div class="car-track" id="cTrack">
      <?php foreach($portfolio['projets'] as $i=>$p): if(empty($p['titre'])&&empty($p['photos'])&&empty($p['lien_video'])&&empty($p['video_path'])&&empty($p['lien_projet']))continue;
        $p['titre']=$p['titre']??'';$photos=$p['photos']??[];$vid=trim($p['lien_video']??'')?:(!empty($p['video_path'])?'/'.ltrim($p['video_path'],'/'):'');$lien=trim($p['lien_projet']??'');$cid='pc-'.$i;$vInfo=$vid!==''?pf_video_info($vid):null; ?>
      <div class="proj-card">
        <div class="proj-gallery<?= !empty($vInfo['vertical']) ? ' is-vert' : '' ?>" id="<?= $cid ?>">
          <?php if($vInfo): /* PRIORITÉ À LA VIDÉO : lecture directe dans la carte, sans popup */ ?>
          <?= pf_video_inline_card($vInfo, ['title' => $p['titre'], 'id' => 'pfi-mr-'.$i, 'badge' => true]) ?>
          <?php elseif($photos): ?>
          <div class="proj-slides" id="<?= $cid ?>-s">
            <?php foreach($photos as $ph): ?><div class="proj-slide"><img src="/<?= htmlspecialchars($ph) ?>" alt="<?= htmlspecialchars($p['titre']) ?>" loading="lazy"></div><?php endforeach; ?>
          </div>
          <?php if(count($photos)>1): ?>
          <button class="proj-mbtn prev" onclick="mSlide('<?= $cid ?>',-1)"><svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg></button>
          <button class="proj-mbtn next" onclick="mSlide('<?= $cid ?>',1)"><svg viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg></button>
          <div class="proj-mdots" id="<?= $cid ?>-d"><?php foreach($photos as $di=>$ph): ?><div class="proj-mdot<?= $di===0?' active':'' ?>" onclick="mGoTo('<?= $cid ?>',<?= $di ?>)"></div><?php endforeach; ?></div>
          <?php endif; ?>
          <?php else: ?><div class="proj-ph"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="40" height="40"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div><?php endif; ?>
          <div class="proj-overlay"></div>
        </div>
        <div class="proj-body">
          <div class="proj-num"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></div>
          <?php if(!empty($p['titre'])): ?><div class="proj-title"><?= htmlspecialchars($p['titre']) ?></div><?php endif; ?>
          <?php if(!empty($p['description'])): ?><div class="proj-desc"><?= htmlspecialchars(mb_substr($p['description'],0,115)).(mb_strlen($p['description'])>115?'…':'') ?></div><?php endif; ?>
          <div class="proj-links">
            <?php if($lien): ?><a href="<?= htmlspecialchars($lien) ?>" target="_blank" rel="noopener" class="plk plk-p"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>Voir le projet</a><?php endif; ?>
            <?php if($vInfo): ?><button class="plk plk-v" onclick="pfiPopup(document.getElementById('pfi-mr-<?= $i ?>'))"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8" fill="currentColor" stroke="none"/></svg>Vidéo</button><?php endif; ?>
            <?php if($photos&&($vInfo||count($photos)>1)): ?><button class="plk plk-s" onclick="openLbox(<?= $i ?>,0)"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>Galerie</button><?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div></div></div>
    <div class="car-dots" id="cDots"></div>
  </div>
</section>
<?php endif; ?>

<!-- SERVICES -->
<?php if (!empty($portfolio['services'])): ?>
<section class="section section-alt" id="services">
  <div class="section-inner">
    <div class="reveal"><div class="stag"><div class="stag-line"></div><div class="stag-text">Services</div></div><h2 class="stitle">Ce que je <em>propose</em></h2></div>
    <div class="svc-grid">
      <?php foreach($portfolio['services'] as $i=>$s): if(empty($s['titre']))continue; ?>
      <div class="svc-card reveal d<?= min($i+1,5) ?>">
        <div class="svc-title"><?= htmlspecialchars($s['titre']) ?></div>
        <?php if(!empty($s['description'])): ?><div class="svc-desc"><?= nl2br(htmlspecialchars($s['description'])) ?></div><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- FORMATIONS PROPOSÉES -->
<?php if (!empty($portfolio['formations_proposees'])): ?>
<section class="section" id="formations">
  <div class="section-inner">
    <div class="reveal"><div class="stag"><div class="stag-line"></div><div class="stag-text">Enseignement</div></div><h2 class="stitle">Formations <em>disponibles</em></h2></div>
    <div class="fp-grid">
      <?php foreach($portfolio['formations_proposees'] as $i=>$fp): if(empty($fp['titre']))continue; ?>
      <?php
        $fpImg = !empty($fp['image_path']) ? '/'.ltrim($fp['image_path'],'/')
               : (!empty($fp['image_data']) ? (strpos($fp['image_data'],'uploads/')===0 ? '/'.ltrim($fp['image_data'],'/') : (str_starts_with($fp['image_data'],'data:')||str_starts_with($fp['image_data'],'http') ? $fp['image_data'] : '')) : '');
      ?>
      <div class="fp-card reveal d<?= min($i+1,5) ?>">
        <?php if($fpImg): ?><img class="fp-card-img" src="<?= htmlspecialchars($fpImg) ?>" alt="<?= htmlspecialchars($fp['titre']) ?>">
        <?php else: ?><div class="fp-card-ph"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/></svg></div><?php endif; ?>
        <div class="fp-card-body">
          <div class="fp-badge">Formation</div>
          <div class="fp-title"><?= htmlspecialchars($fp['titre']) ?></div>
          <?php if(!empty($fp['description'])): ?><div class="fp-desc"><?= nl2br(htmlspecialchars($fp['description'])) ?></div><?php endif; ?>
          <div class="fp-foot">
            <?php if(!empty($fp['prix'])): ?><div class="fp-price"><?= htmlspecialchars($fp['prix']) ?></div><?php else: ?><div></div><?php endif; ?>
            <?php $fpLien=$fp['lien_inscription']??$fp['lien']??''; if(!empty($fpLien)): ?><a href="<?= htmlspecialchars($fpLien) ?>" target="_blank" rel="noopener" class="fp-btn">S'inscrire <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></a><?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- TÉMOIGNAGES -->
<?php if (!empty($portfolio['temoignages'])): ?>
<section class="section section-alt" id="temoignages">
  <div class="section-inner">
    <div class="reveal"><div class="stag"><div class="stag-line"></div><div class="stag-text">Ce qu'ils disent</div></div><h2 class="stitle">Avis <em>clients</em></h2></div>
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
        $tvSrc  = !empty($t['video_path']) ? '/'.ltrim($t['video_path'],'/') : trim($t['lien_video'] ?? '');
        $tvInfo = $tvSrc !== '' ? pf_video_info($tvSrc) : null;
      ?>
      <div class="testi-card reveal d<?= min($i+1,5) ?>">
        <div class="testi-stars">
          <?php for($s=0;$s<5;$s++): ?><svg class="testi-star" viewBox="0 0 24 24"<?= $s>=$note?' style="opacity:.25"':'' ?>><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg><?php endfor; ?>
        </div>
        <div class="testi-quote-mark">&ldquo;</div>
        <div class="testi-text"><?= $texte ?></div>
        <?php if($tvInfo): ?>
        <div class="testi-media<?= !empty($tvInfo['vertical']) ? ' is-vert' : '' ?>">
          <?= pf_video_inline_card($tvInfo, array_merge(['title' => $t['nom'] ?? '', 'thumb' => $pho, 'size' => 'sm'], $pho ? ['contain' => false] : [])) ?>
        </div>
        <?php endif; ?>
        <div class="testi-author">
          <div class="testi-avatar"><?php if($pho): ?><img src="<?= $pho ?>" alt="<?= $nom ?>"><?php else: ?><?= $init ?><?php endif; ?></div>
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

<!-- FAQ -->
<?php if (!empty($portfolio['faq'])): ?>
<section class="section" id="faq">
  <div class="section-inner">
    <div class="reveal"><div class="stag"><div class="stag-line"></div><div class="stag-text">FAQ</div></div><h2 class="stitle">Questions <em>fréquentes</em></h2></div>
    <div class="faq-list">
      <?php foreach($portfolio['faq'] as $fq): if(empty($fq['question'])) continue; ?>
      <details class="faq-item reveal">
        <summary class="faq-q"><?= htmlspecialchars($fq['question']) ?><span class="faq-toggle">+</span></summary>
        <?php if(!empty($fq['reponse'])): ?><div class="faq-a"><?= nl2br(htmlspecialchars($fq['reponse'])) ?></div><?php endif; ?>
      </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- CONTACT -->
<section class="section section-alt" id="contact">
  <div class="section-inner">
    <div class="reveal"><div class="stag"><div class="stag-line"></div><div class="stag-text">Contact</div></div></div>
    <div class="ct-grid">
      <div class="reveal-l d1">
        <h2 class="ct-head">Travaillons <em>ensemble</em></h2>
        <div class="ct-list">
          <?php if(!empty($portfolio['email'])): ?><a class="ct-item is-link" href="mailto:<?= htmlspecialchars($portfolio['email']) ?>"><div class="ct-icon"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div><div><div class="ct-lbl">Email</div><div class="ct-val"><?= htmlspecialchars($portfolio['email']) ?></div></div></a><?php endif; ?>
          <?php if(!empty($portfolio['whatsapp'])): $wc=preg_replace('/\D/','',$portfolio['whatsapp']); ?><a class="ct-item is-link" href="https://wa.me/<?= $wc ?>" target="_blank" rel="noopener"><div class="ct-icon"><svg viewBox="0 0 24 24"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg></div><div><div class="ct-lbl">WhatsApp</div><div class="ct-val"><?= htmlspecialchars($portfolio['whatsapp']) ?></div></div></a><?php endif; ?>
          <?php if(!empty($portfolio['telephone'])): ?><a class="ct-item is-link" href="tel:<?= htmlspecialchars($portfolio['telephone']) ?>"><div class="ct-icon"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81 19.79 19.79 0 01.01 1.18 2 2 0 012 0h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 7.91a16 16 0 006.72 6.72l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg></div><div><div class="ct-lbl">Téléphone</div><div class="ct-val"><?= htmlspecialchars($portfolio['telephone']) ?></div></div></a><?php endif; ?>
          <?php if(!empty($portfolio['localisation'])): ?><div class="ct-item"><div class="ct-icon"><svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg></div><div><div class="ct-lbl">Localisation</div><div class="ct-val"><?= htmlspecialchars($portfolio['localisation']) ?></div></div></div><?php endif; ?>
        </div>
        <?php if (!empty($portfolio['facebook'])||!empty($portfolio['instagram'])||!empty($portfolio['linkedin'])): ?>
        <div class="ct-socials">
          <?php if(!empty($portfolio['facebook'])): $u=str_starts_with($portfolio['facebook'],'http')?$portfolio['facebook']:'https://'.$portfolio['facebook']; ?><a href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener" class="ct-soc"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg></a><?php endif; ?>
          <?php if(!empty($portfolio['instagram'])): $u=str_starts_with($portfolio['instagram'],'http')?$portfolio['instagram']:'https://instagram.com/'.ltrim($portfolio['instagram'],'@'); ?><a href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener" class="ct-soc"><svg viewBox="0 0 24 24" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a><?php endif; ?>
          <?php if(!empty($portfolio['linkedin'])): $u=str_starts_with($portfolio['linkedin'],'http')?$portfolio['linkedin']:'https://'.$portfolio['linkedin']; ?><a href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener" class="ct-soc"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg></a><?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
      <div class="reveal-r d3">
        <div class="ct-box">
          <p class="ct-quote">Je suis disponible pour de nouvelles collaborations. Contactez-moi directement pour discuter de votre projet.</p>
          <div class="ct-actions">
            <?php if(!empty($portfolio['email'])): ?><a href="mailto:<?= htmlspecialchars($portfolio['email']) ?>?subject=Contact depuis votre portfolio" class="btn-crim" style="align-self:flex-start"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>Envoyer un email</a><?php endif; ?>
            <?php if(!empty($portfolio['whatsapp'])): $wc2=preg_replace('/\D/','',$portfolio['whatsapp']); ?><a href="https://wa.me/<?= $wc2 ?>?text=Bonjour, j'ai vu votre portfolio." target="_blank" rel="noopener" class="btn-or" style="align-self:flex-start"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg>WhatsApp</a><?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<footer class="footer">
  <div class="footer-in">
    <div class="footer-brand"><?= $fullName ?></div>
    <div class="footer-copy">© <?= date('Y') ?> · Tous droits réservés</div>
    <div class="footer-pow">Propulsé par <a href="#" target="_blank"><?= htmlspecialchars(defined('APP_NAME') ? (string) APP_NAME : 'PortfolioHub') ?></a></div>
  </div>
</footer>

<!-- LIGHTBOX -->
<div class="lbox" id="lbox">
  <div class="lbox-in">
    <button class="lbox-close" onclick="closeLbox()">✕</button>
    <button class="lbox-nav prev" onclick="lboxNav(-1)"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg></button>
    <button class="lbox-nav next" onclick="lboxNav(1)"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg></button>
    <div class="lbox-img"><img id="lboxImg" src="" alt=""></div>
    <div class="lbox-ctr" id="lboxCtr"></div>
  </div>
</div>

<!-- VIDEO MODAL -->
<div class="vmodal" id="vmodal" onclick="vmBg(event)">
  <div class="vmodal-inner">
    <div class="vmodal-head"><div class="vmodal-title" id="vmT"></div><button class="vmodal-close" onclick="closeVM()">✕</button></div>
    <div class="vplayer" id="vplayer"></div>
  </div>
</div>

<script>
/* CONFIG */
const PV = <?php echo json_encode($pvids??[], JSON_UNESCAPED_UNICODE); ?>;
const SKILLS = <?php echo json_encode(array_map('_sk',$portfolio['competences']), JSON_UNESCAPED_UNICODE); ?>;
const PHOTO = <?php echo json_encode($photoPath, JSON_UNESCAPED_UNICODE); ?>;
const INIT  = <?php echo json_encode($initials, JSON_UNESCAPED_UNICODE); ?>;
const PALL  = <?php $pp=[];foreach($portfolio['projets'] as $p) $pp[]=array_map(fn($x)=>'/'.$x,$p['photos']??[]);echo json_encode($pp,JSON_UNESCAPED_UNICODE); ?>;

/* PROGRESS */
const pb=document.getElementById('pbar');
window.addEventListener('scroll',()=>{pb.style.width=Math.min((window.scrollY/(document.documentElement.scrollHeight-window.innerHeight))*100,100)+'%';},{passive:true});

/* NAV */
window.addEventListener('scroll',()=>document.getElementById('nav').classList.toggle('scrolled',window.scrollY>60),{passive:true});
function toggleMN(){const m=document.getElementById('mnav'),b=document.getElementById('burger');m.classList.toggle('open');b.classList.toggle('open');document.body.style.overflow=m.classList.contains('open')?'hidden':'';}
function closeMN(){document.getElementById('mnav').classList.remove('open');document.getElementById('burger').classList.remove('open');document.body.style.overflow='';}

/* REVEAL */
try{
  const ro=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add('vis');ro.unobserve(e.target);}}),{threshold:.06});
  document.querySelectorAll('.reveal,.reveal-l,.reveal-r,.reveal-clip').forEach(el=>ro.observe(el));
  requestAnimationFrame(()=>document.querySelectorAll('.reveal,.reveal-l,.reveal-r,.reveal-clip').forEach(el=>{const r=el.getBoundingClientRect();if(r.top<window.innerHeight&&r.bottom>0)el.classList.add('vis');}));
  setTimeout(()=>document.querySelectorAll('.reveal:not(.vis),.reveal-l:not(.vis),.reveal-r:not(.vis),.reveal-clip:not(.vis)').forEach(el=>el.classList.add('vis')),600);
}catch(e){document.querySelectorAll('.reveal,.reveal-l,.reveal-r,.reveal-clip').forEach(el=>el.classList.add('vis'));}

/* TIMELINE */
try{
  const tlo=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.querySelectorAll('.tl-item').forEach((it,i)=>setTimeout(()=>it.classList.add('tl-vis'),i*130));tlo.unobserve(e.target);}}),{threshold:.05});
  document.querySelectorAll('.tl').forEach(t=>tlo.observe(t));
  requestAnimationFrame(()=>document.querySelectorAll('.tl').forEach(t=>{const r=t.getBoundingClientRect();if(r.top<window.innerHeight)t.querySelectorAll('.tl-item').forEach((it,i)=>setTimeout(()=>it.classList.add('tl-vis'),i*100));}));
  setTimeout(()=>document.querySelectorAll('.tl-item:not(.tl-vis)').forEach(el=>el.classList.add('tl-vis')),900);
}catch(e){document.querySelectorAll('.tl-item').forEach(el=>el.classList.add('tl-vis'));}

/* ORBITAL SKILLS */
(function(){
  const wrap=document.getElementById('orbWrap'),canvas=document.getElementById('skillsCanvas');
  if(!wrap||!canvas||!SKILLS||!SKILLS.length)return;
  const skills=SKILLS.filter(Boolean).slice(0,20);
  let nodes=[],af;
  function layout(){
    const w=wrap.offsetWidth;
    const r=Math.min(Math.max(w*.33,130),260);
    const cx=w/2,cy=r+70;
    canvas.width=w;canvas.height=cy*2+20;canvas.style.height=(cy*2+20)+'px';wrap.style.height=(cy*2+20)+'px';
    return{w,r,cx,cy};
  }
  function build(){
    wrap.querySelectorAll('.sk-node').forEach(n=>n.remove());nodes=[];
    const{w,r,cx,cy}=layout();
    const ctr=document.getElementById('skillsCtr');
    if(ctr){ctr.style.left=cx+'px';ctr.style.top=cy+'px';}
    skills.forEach((sk,i)=>{
      const a=(2*Math.PI*i/skills.length)-Math.PI/2;
      const rr=r*(0.9+0.1*Math.sin(i*2.3));
      const x=cx+rr*Math.cos(a),y=cy+rr*Math.sin(a);
      const el=document.createElement('div');el.className='sk-node';el.textContent=sk;
      el.style.left=x+'px';el.style.top=y+'px';
      wrap.appendChild(el);nodes.push({el,x,y,bx:x,by:y,a,ph:Math.random()*Math.PI*2});
    });
  }
  function draw(){
    const{w,cx,cy}=layout();
    const ctx=canvas.getContext('2d');ctx.clearRect(0,0,canvas.width,canvas.height);
    const t=performance.now()/1000;
    nodes.forEach(n=>{
      const d=2.8*Math.sin(t*.7+n.ph);
      const nx=n.bx+d*Math.cos(n.a+Math.PI/2);
      const ny=n.by+d*Math.sin(n.a+Math.PI/2);
      n.el.style.left=nx+'px';n.el.style.top=ny+'px';
      ctx.beginPath();ctx.moveTo(cx,cy);ctx.lineTo(nx,ny);
      const g=ctx.createLinearGradient(cx,cy,nx,ny);
      g.addColorStop(0,'rgba(192,57,43,.3)');g.addColorStop(1,'rgba(192,57,43,.05)');
      ctx.strokeStyle=g;ctx.lineWidth=1;ctx.stroke();
      ctx.beginPath();ctx.arc(nx,ny,2.5,0,Math.PI*2);ctx.fillStyle='rgba(201,169,110,.35)';ctx.fill();
    });
    af=requestAnimationFrame(draw);
  }
  function init(){build();cancelAnimationFrame(af);draw();}
  const obs=new IntersectionObserver(es=>{if(es[0].isIntersecting){init();obs.disconnect();}},{threshold:.1});
  obs.observe(wrap);
  window.addEventListener('resize',()=>{cancelAnimationFrame(af);init();});
})();

/* CAROUSEL */
const cTrack=document.getElementById('cTrack'),cWrap=document.getElementById('cWrap'),cDots=document.getElementById('cDots');
let cCur=0,cDrag=false,cSX=0,cDX=0;
function cpv(){return window.innerWidth<=640?1:window.innerWidth<=1024?2:3;}
function ccnt(){return cTrack?cTrack.querySelectorAll('.proj-card').length:0;}
function buildDots(){if(!cDots)return;const p=Math.ceil(ccnt()/cpv());cDots.innerHTML='';for(let i=0;i<p;i++){const d=document.createElement('div');d.className='c-dot'+(i===0?' active':'');d.onclick=()=>goPage(i);cDots.appendChild(d);}}
function maxPage(){return Math.max(0,Math.ceil(ccnt()/cpv())-1);}
function goPage(p){cCur=Math.max(0,Math.min(p,maxPage()));const cs=cTrack.querySelectorAll('.proj-card');if(!cs.length)return;const g=20,cw=cs[0].offsetWidth,v=cpv();cTrack.style.transform=`translateX(-${cCur*(cw+g)*v}px)`;updateUI();}
function updateUI(){document.getElementById('cPrev').disabled=cCur<=0;document.getElementById('cNext').disabled=cCur>=maxPage();document.querySelectorAll('#cDots .c-dot').forEach((d,i)=>d.classList.toggle('active',i===cCur));}
function carMove(d){goPage(cCur+d);}
if(cTrack){
  cWrap.addEventListener('mousedown',e=>{if(e.target.closest&&e.target.closest('.pfi.playing'))return;cDrag=true;cSX=e.clientX;cTrack.style.transition='none';cDX=0;});
  window.addEventListener('mousemove',e=>{if(!cDrag)return;cDX=e.clientX-cSX;const cs=cTrack.querySelectorAll('.proj-card');if(!cs.length)return;const g=20,cw=cs[0].offsetWidth,v=cpv();cTrack.style.transform=`translateX(${-(cCur*(cw+g)*v)+cDX}px)`;});
  window.addEventListener('mouseup',()=>{if(!cDrag)return;cDrag=false;cTrack.style.transition='';if(cDX<-50)carMove(1);else if(cDX>50)carMove(-1);else goPage(cCur);});
  cWrap.addEventListener('touchstart',e=>{if(e.target.closest&&e.target.closest('.pfi.playing'))return;cDrag=true;cSX=e.touches[0].clientX;cTrack.style.transition='none';cDX=0;},{passive:true});
  cWrap.addEventListener('touchmove',e=>{if(!cDrag)return;cDX=e.touches[0].clientX-cSX;const cs=cTrack.querySelectorAll('.proj-card');if(!cs.length)return;const g=20,cw=cs[0].offsetWidth,v=cpv();cTrack.style.transform=`translateX(${-(cCur*(cw+g)*v)+cDX}px)`;},{passive:true});
  cWrap.addEventListener('touchend',()=>{if(!cDrag)return;cDrag=false;cTrack.style.transition='';if(cDX<-50)carMove(1);else if(cDX>50)carMove(-1);else goPage(cCur);});
  buildDots();updateUI();window.addEventListener('resize',()=>{buildDots();goPage(0);});
}

/* MINI CAROUSEL */
const MC={};
document.querySelectorAll('[id^="pc-"]').forEach(el=>{MC[el.id]={cur:0,tot:el.querySelectorAll('.proj-slide').length};});
function mSlide(id,d){const c=MC[id];if(!c)return;c.cur=(c.cur+d+c.tot)%c.tot;updM(id,c.cur);}
function mGoTo(id,i){const c=MC[id];if(!c)return;c.cur=i;updM(id,i);}
function updM(id,i){const s=document.getElementById(id+'-s');if(s)s.style.transform=`translateX(-${i*100}%)`;document.querySelectorAll('#'+id+'-d .proj-mdot').forEach((d,j)=>d.classList.toggle('active',j===i));}

/* LIGHTBOX */
let lbP=0,lbI=0;
function openLbox(p,i){if(!PALL[p]?.length)return;lbP=p;lbI=i;updLbox();document.getElementById('lbox').classList.add('open');document.body.style.overflow='hidden';}
function closeLbox(){document.getElementById('lbox').classList.remove('open');document.body.style.overflow='';}
function lboxNav(d){const imgs=PALL[lbP];lbI=(lbI+d+imgs.length)%imgs.length;updLbox();}
function updLbox(){const imgs=PALL[lbP];if(!imgs)return;document.getElementById('lboxImg').src=imgs[lbI];document.getElementById('lboxCtr').textContent=(lbI+1)+' / '+imgs.length;const show=imgs.length>1;document.querySelector('.lbox-nav.prev').style.display=show?'':'none';document.querySelector('.lbox-nav.next').style.display=show?'':'none';}
document.getElementById('lbox').addEventListener('click',e=>{if(e.target===document.getElementById('lbox'))closeLbox();});

/* VIDEO MODAL */
function _embed(url){if(!url)return null;let m=url.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|shorts\/|embed\/))([a-zA-Z0-9_-]{11})/);if(m)return{t:'iframe',s:`https://www.youtube.com/embed/${m[1]}?autoplay=1&rel=0`};let v=url.match(/vimeo\.com\/(?:video\/)?(\d+)/);if(v)return{t:'iframe',s:`https://player.vimeo.com/video/${v[1]}?autoplay=1`};if(url.match(/\.(mp4|webm|ogg|mov)(\?.*)?$/i)||url.startsWith('/')||url.startsWith('uploads/'))return{t:'video',s:url.startsWith('/')?url:'/'+url};return{t:'iframe',s:url};}
function openVM(i){const pj=PV[i];if(!pj?.url)return;const pl=document.getElementById('vplayer');document.getElementById('vmT').textContent=pj.titre||'';pl.innerHTML='';const e=_embed(pj.url);if(!e)return;if(e.t==='iframe'){const f=document.createElement('iframe');f.src=e.s;f.setAttribute('allowfullscreen','');f.setAttribute('allow','autoplay;encrypted-media;fullscreen');pl.appendChild(f);}else{const v=document.createElement('video');v.src=e.s;v.autoplay=true;v.controls=true;v.style.cssText='width:100%;height:100%;position:absolute;inset:0;object-fit:contain;background:#000;';pl.appendChild(v);}document.getElementById('vmodal').classList.add('open');document.body.style.overflow='hidden';}
function closeVM(){document.getElementById('vmodal').classList.remove('open');document.body.style.overflow='';const pl=document.getElementById('vplayer');pl.querySelector('iframe')&&(pl.querySelector('iframe').src='');const vv=pl.querySelector('video');if(vv){vv.pause();vv.src='';}pl.innerHTML='';}
function vmBg(e){if(e.target===document.getElementById('vmodal'))closeVM();}

/* SMOOTH SCROLL */
document.querySelectorAll('a[href^="#"]').forEach(a=>a.addEventListener('click',e=>{const t=document.querySelector(a.getAttribute('href'));if(t){e.preventDefault();closeMN();setTimeout(()=>t.scrollIntoView({behavior:'smooth',block:'start'}),50);}}));

/* KEYBOARD */
document.addEventListener('keydown',e=>{
  if(document.getElementById('lbox').classList.contains('open')){if(e.key==='ArrowLeft')lboxNav(-1);if(e.key==='ArrowRight')lboxNav(1);if(e.key==='Escape')closeLbox();}
  if(document.getElementById('vmodal').classList.contains('open')){if(e.key==='Escape')closeVM();}
});

window.addEventListener('load',()=>{
  document.querySelectorAll('.reveal:not(.vis),.reveal-l:not(.vis),.reveal-r:not(.vis),.reveal-clip:not(.vis)').forEach(el=>el.classList.add('vis'));
  document.querySelectorAll('.tl-item:not(.tl-vis)').forEach(el=>el.classList.add('tl-vis'));
});
</script>
<?php pf_video_inline_assets(['accent'=>'var(--crim2)','accent2'=>'var(--crim3)','tall_css'=>'.testi-media{position:relative;width:100%;aspect-ratio:16/10;border-radius:12px;overflow:hidden;margin-bottom:18px;background:var(--surf2)}.testi-media.pfi-tall,.testi-media.is-vert{aspect-ratio:9/16;max-height:520px}.proj-gallery.is-vert,.proj-gallery.pfi-tall{aspect-ratio:9/16 !important;max-height:520px}']); ?>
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
