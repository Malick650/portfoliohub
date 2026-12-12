<?php
/**
 * Template : orange — "Solar Momentum" Edition
 * Fond blanc/crème, accents orange vif, énergie créative, mobile-first
 */
if (!isset($portfolio)) { http_response_code(400); exit('Données portfolio manquantes.'); }
$fullName = htmlspecialchars(trim(($portfolio['nom'] ?? '') . ' ' . ($portfolio['prenom'] ?? '')));
$titre    = htmlspecialchars($portfolio['titre']    ?? '');
$bio      = htmlspecialchars($portfolio['bio']      ?? '');
$loc      = htmlspecialchars($portfolio['localisation'] ?? '');
foreach (['competences','langues','pourquoi_moi','formations','experiences','projets','services','formations_proposees','temoignages','faq'] as $ff) {
    if (isset($portfolio[$ff]) && is_string($portfolio[$ff])) $portfolio[$ff] = json_decode($portfolio[$ff], true) ?: [];
    if (!isset($portfolio[$ff])) $portfolio[$ff] = [];
}
require_once app_path('Support/Legacy/portfolio_clean.php');
pf_clean_blank_sections($portfolio); // retire les lignes vides : une section sans contenu ne s'affiche pas
$initials = strtoupper(substr($portfolio['nom'] ?? 'P', 0, 1) . substr($portfolio['prenom'] ?? '', 0, 1));
function _on($l){ return is_array($l) ? ($l['nom'] ?? '') : (string)$l; }
function _ol($l){ return is_array($l) ? ($l['niveau'] ?? '') : ''; }
function _os($c){ return is_array($c) ? ($c['nom'] ?? '') : (string)$c; }
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= $fullName ?> — Portfolio</title>
<meta name="description" content="<?= htmlspecialchars(mb_substr($portfolio['bio'] ?? '',0,160)) ?>">
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&family=Fraunces:ital,wght@0,700;0,900;1,700&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
:root{
  --or:#f97316;--or2:#fb923c;--or3:#fed7aa;
  --dk:#1c1009;--dk2:#3d2010;
  --bg:#fffbf7;--s1:#fff8f0;--s2:#fff;
  --txt:#1c1009;--txt2:#6b4c30;--txt3:#c4a882;
  --bd:rgba(249,115,22,.15);--bd2:rgba(249,115,22,.3);
  --r:10px;--r2:18px;--r3:28px;
  --ease:cubic-bezier(.16,1,.3,1);
  --ff:'Outfit',sans-serif;--fd:'Fraunces',Georgia,serif;
}
html{scroll-behavior:smooth;-webkit-tap-highlight-color:transparent;}
body{font-family:var(--ff);background:var(--bg);color:var(--txt);overflow-x:hidden;line-height:1.6;font-weight:500}
a{color:inherit;text-decoration:none;}img{max-width:100%;display:block;}
::selection{background:rgba(249,115,22,.2);}
::-webkit-scrollbar{width:3px;}::-webkit-scrollbar-thumb{background:var(--or);}

/* PROGRESS */
#pbar{position:fixed;top:0;left:0;height:3px;background:linear-gradient(90deg,var(--or),#fbbf24);z-index:9999;transition:width .1s;}

/* NAV */
.nav{position:fixed;top:0;left:0;right:0;z-index:500;padding:16px clamp(16px,5vw,48px);
  display:flex;align-items:center;gap:20px;transition:all .3s;}
.nav.scrolled{background:rgba(255,251,247,.94);backdrop-filter:blur(16px);box-shadow:0 1px 0 var(--bd);padding:12px clamp(16px,5vw,48px);}
.nav-logo{font-family:var(--fd);font-size:1.1rem;font-weight:700;color:var(--txt);max-width:38%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex-shrink:1;}
.nav-logo span{color:var(--or);}
.nav-links{display:flex;gap:6px;margin-left:auto;align-items:center;flex-shrink:0;}
.nav-links a{font-size:.7rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--txt2);padding:5px 12px;border-radius:20px;transition:.2s;}
.nav-links a:hover{color:var(--or);background:rgba(249,115,22,.08);}
.nav-cta{background:var(--or)!important;color:#fff!important;border-radius:20px!important;}
.nav-cta:hover{background:var(--or2)!important;}
.nav-burger{display:none;flex-direction:column;gap:5px;cursor:pointer;margin-left:auto;padding:4px;}
.nav-burger span{width:22px;height:2px;background:var(--txt);transition:.3s;display:block;border-radius:2px;}
.nav-burger.open span:nth-child(1){transform:rotate(45deg) translate(5px,5px);}
.nav-burger.open span:nth-child(2){opacity:0;}
.nav-burger.open span:nth-child(3){transform:rotate(-45deg) translate(5px,-5px);}
.mnav{display:none;position:fixed;inset:0;background:rgba(255,251,247,.97);z-index:490;
  flex-direction:column;align-items:center;justify-content:center;gap:22px;padding:80px 24px 40px;}
.mnav.open{display:flex;animation:fadeIn .2s ease;}
.mnav a{font-family:var(--fd);font-style:italic;font-size:clamp(2rem,8vw,3rem);color:var(--txt2);transition:.2s;}
.mnav a:hover{color:var(--or);}
.mnav-cta{font-style:normal!important;font-family:var(--ff)!important;font-size:1rem!important;font-weight:700!important;
  background:var(--or)!important;color:#fff!important;padding:13px 36px!important;border-radius:50px!important;text-transform:uppercase;letter-spacing:.06em;}

/* HERO — layout diagonal */
.hero{min-height:100svh;position:relative;overflow:hidden;display:flex;align-items:center;}
.hero-bg{position:absolute;inset:0;background:linear-gradient(135deg,var(--bg) 55%,#fff4e6 100%);}
.hero-shape{position:absolute;top:-10%;right:-5%;width:55%;height:120%;
  background:linear-gradient(160deg,#fff7ed,#fed7aa);
  clip-path:polygon(15% 0,100% 0,100% 100%,0 100%);z-index:0;}
.hero-dots{position:absolute;top:10%;left:5%;width:200px;height:200px;pointer-events:none;
  background-image:radial-gradient(circle,rgba(249,115,22,.2) 1px,transparent 1px);
  background-size:22px 22px;}
.hero-inner{position:relative;z-index:2;display:grid;grid-template-columns:1fr 1fr;
  gap:40px;align-items:center;max-width:1100px;margin:0 auto;
  padding:clamp(90px,14vh,140px) clamp(20px,5vw,60px) clamp(60px,8vw,100px);}
.hero-text{}
.hero-tag{display:inline-flex;align-items:center;gap:8px;background:rgba(249,115,22,.1);
  border:1px solid var(--bd2);border-radius:30px;padding:6px 14px;margin-bottom:20px;
  font-size:.7rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--or);
  opacity:0;animation:fadeUp .6s var(--ease) .1s forwards;}
.hero h1{font-family:var(--fd);font-size:clamp(2.8rem,6vw,5rem);font-weight:700;
  line-height:1.0;color:var(--txt);margin-bottom:18px;
  opacity:0;animation:fadeUp .8s var(--ease) .25s forwards;}
.hero h1 em{font-style:italic;color:var(--or);}
.hero-sub{font-size:clamp(.9rem,1.8vw,1rem);color:var(--txt2);line-height:1.8;
  max-width:440px;margin-bottom:28px;
  opacity:0;animation:fadeUp .8s var(--ease) .4s forwards;}
.hero-loc{display:flex;align-items:center;gap:6px;font-size:.78rem;color:var(--txt3);
  margin-bottom:28px;opacity:0;animation:fadeIn .8s ease .5s forwards;}
.hero-btns{display:flex;gap:12px;flex-wrap:wrap;opacity:0;animation:fadeUp .8s var(--ease) .52s forwards;}
.btn-ora{display:inline-flex;align-items:center;gap:8px;padding:13px 28px;background:var(--or);
  color:#fff;border-radius:50px;font-size:.82rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;
  box-shadow:0 6px 24px rgba(249,115,22,.35);transition:all .25s var(--ease);}
.btn-ora:hover{background:var(--or2);transform:translateY(-2px);box-shadow:0 12px 36px rgba(249,115,22,.5);}
.btn-out{display:inline-flex;align-items:center;gap:8px;padding:12px 26px;
  border:2px solid var(--bd2);color:var(--or);border-radius:50px;
  font-size:.82rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;transition:all .25s var(--ease);}
.btn-out:hover{border-color:var(--or);background:rgba(249,115,22,.08);transform:translateY(-2px);}
.hero-stats{display:flex;gap:28px;margin-top:36px;padding-top:28px;border-top:1px solid var(--bd);
  opacity:0;animation:fadeUp .8s var(--ease) .66s forwards;}
.h-stat-val{font-family:var(--fd);font-size:2rem;font-weight:700;color:var(--or);font-style:italic;line-height:1;}
.h-stat-lbl{font-size:.62rem;color:var(--txt3);letter-spacing:.1em;text-transform:uppercase;margin-top:3px;}

/* Hero photo side */
.hero-photo-side{display:flex;align-items:center;justify-content:center;
  opacity:0;animation:fadeUp .9s var(--ease) .35s forwards;}
.hero-photo-frame{position:relative;width:clamp(260px,30vw,380px);}
.hero-photo-main{border-radius:var(--r3);overflow:hidden;aspect-ratio:3/4;
  background:linear-gradient(135deg,#fed7aa,#fdba74);
  border:4px solid #fff;box-shadow:0 20px 60px rgba(249,115,22,.2);}
.hero-photo-main img{width:100%;height:100%;object-fit:cover;object-position:top;}
.hero-photo-initials{width:100%;height:100%;display:flex;align-items:center;justify-content:center;
  font-family:var(--fd);font-size:6rem;font-weight:700;color:var(--or);font-style:italic;}
.hero-photo-badge{position:absolute;bottom:-16px;left:-16px;
  background:#fff;border-radius:var(--r2);padding:14px 18px;
  box-shadow:0 8px 28px rgba(0,0,0,.12);border:1px solid rgba(249,115,22,.1);}
.hero-photo-badge strong{font-family:var(--fd);font-size:1.5rem;color:var(--or);font-style:italic;display:block;line-height:1;}
.hero-photo-badge span{font-size:.65rem;color:var(--txt2);font-weight:600;}
.hero-deco{position:absolute;top:-20px;right:-20px;width:80px;height:80px;border-radius:50%;
  background:var(--or);opacity:.12;}

/* SECTIONS */
.section{padding:clamp(56px,9vw,96px) clamp(16px,5vw,40px);}
.section-inner{max-width:960px;margin:0 auto;}
.alt{background:var(--s1);}
.sec-head{margin-bottom:36px;}
.sec-tag{display:inline-flex;align-items:center;gap:8px;font-size:.64rem;font-weight:700;
  letter-spacing:.16em;text-transform:uppercase;color:var(--or);margin-bottom:10px;}
.sec-tag::before{content:'';width:20px;height:2px;background:var(--or);border-radius:2px;}
.sec-title{font-family:var(--fd);font-size:clamp(1.9rem,4vw,3rem);font-weight:700;color:var(--txt);line-height:1.1;}
.sec-title em{font-style:italic;color:var(--or);}
.faq-list{max-width:820px;display:flex;flex-direction:column;gap:12px;}
.faq-item{background:var(--s2);border:1px solid var(--bd);border-radius:var(--r2);overflow:hidden;transition:border-color .2s;}
.faq-item[open]{border-color:var(--bd2);}
.faq-q{cursor:pointer;list-style:none;padding:18px 22px;font-weight:700;font-size:.95rem;color:var(--txt);display:flex;align-items:center;justify-content:space-between;gap:16px;}
.faq-q::-webkit-details-marker{display:none;}
.faq-toggle{flex-shrink:0;width:26px;height:26px;border-radius:50%;background:var(--or3);color:var(--or);display:flex;align-items:center;justify-content:center;font-size:1.1rem;line-height:1;transition:transform .2s;}
.faq-item[open] .faq-toggle{transform:rotate(45deg);}
.faq-a{padding:0 22px 20px;font-size:.88rem;line-height:1.75;color:var(--txt2);}
.sec-sub{font-size:.95rem;color:var(--txt2);line-height:1.8;max-width:560px;margin-top:10px;}

/* ABOUT */
.about-grid{display:grid;grid-template-columns:1.4fr 1fr;gap:48px;align-items:start;}
.about-text p{font-size:.97rem;color:var(--txt2);line-height:1.9;margin-bottom:16px;}
.about-feat{background:linear-gradient(135deg,rgba(249,115,22,.08),rgba(251,191,36,.06));
  border:1px solid var(--bd);border-radius:var(--r2);padding:18px 20px;margin-top:16px;}
.about-feat-title{font-size:.68rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;
  color:var(--or);margin-bottom:10px;}
.about-feat-item{display:flex;align-items:center;gap:8px;font-size:.84rem;color:var(--txt);
  padding:4px 0;font-weight:500;}
.about-feat-item::before{content:'→';color:var(--or);font-weight:700;}
.about-photo-r{border-radius:var(--r2);overflow:hidden;aspect-ratio:4/5;background:linear-gradient(135deg,#fed7aa,#fdba74);}
.about-photo-r img{width:100%;height:100%;object-fit:cover;object-position:top;}
.about-photo-init{width:100%;height:100%;display:flex;align-items:center;justify-content:center;
  font-family:var(--fd);font-size:5rem;font-weight:700;color:var(--or);font-style:italic;}

/* SKILLS */
.skills-mosaic{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:10px;}
.skill-tile{background:var(--s2);border:1px solid var(--bd);border-radius:var(--r2);
  padding:14px 16px;transition:all .25s var(--ease);cursor:default;overflow:hidden;}
.skill-tile:hover{border-color:var(--or);background:rgba(249,115,22,.06);transform:translateY(-3px);
  box-shadow:0 8px 24px rgba(249,115,22,.15);}
.skill-tile-name{font-weight:700;font-size:.88rem;color:var(--txt);margin-bottom:4px;word-break:break-word;overflow-wrap:anywhere;}
.skill-tile-bar{height:3px;background:rgba(249,115,22,.15);border-radius:2px;}
.skill-tile-fill{height:100%;background:linear-gradient(90deg,var(--or),#fbbf24);border-radius:2px;width:75%;}

/* LANGUES */
.lang-list{display:flex;flex-direction:column;gap:10px;}
.lang-row{display:flex;align-items:center;gap:16px;background:var(--s2);
  border:1px solid var(--bd);border-radius:var(--r2);padding:14px 18px;transition:.2s;}
.lang-row:hover{border-color:var(--bd2);box-shadow:0 4px 16px rgba(249,115,22,.1);}
.lang-emoji{font-size:1.4rem;flex-shrink:0;width:36px;text-align:center;}
.lang-info{flex:1;}
.lang-name-r{font-weight:700;font-size:.92rem;color:var(--txt);}
.lang-lv{font-size:.72rem;color:var(--txt3);}
.lang-pill{font-size:.65rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;
  padding:4px 10px;border-radius:20px;background:rgba(249,115,22,.12);color:var(--or);}

/* WHY */
.why-list{display:flex;flex-direction:column;gap:12px;}
.why-item{display:flex;gap:18px;align-items:start;background:var(--s2);
  border:1px solid var(--bd);border-radius:var(--r2);padding:20px;transition:all .25s var(--ease);position:relative;overflow:hidden;}
.why-item:hover{border-color:var(--or);transform:translateX(6px) scale(1.01);box-shadow:0 12px 40px rgba(249,115,22,.15);}
.why-item::after{content:'';position:absolute;top:0;left:-100%;width:60%;height:100%;background:linear-gradient(90deg,transparent,rgba(249,115,22,.1),transparent);transform:skewX(-20deg);pointer-events:none;}
.why-item:hover::after{animation:shimmerSlide .7s ease forwards;}
.why-item.reveal.visible{animation:whySlide .55s cubic-bezier(.22,1,.36,1) both;}
@keyframes whySlide{from{opacity:0;transform:translateX(-24px)}to{opacity:1;transform:none}}
/* ========== WOW ANIMATIONS ========== */
@keyframes cardReveal { 0%{opacity:0;transform:translateY(40px) scale(.94)} 60%{transform:translateY(-5px) scale(1.01)} 100%{opacity:1;transform:none} }
@keyframes iconPop { 0%{transform:scale(0) rotate(-30deg)} 70%{transform:scale(1.15) rotate(5deg)} 100%{transform:scale(1) rotate(0)} }
@keyframes shimmerSlide { 0%{left:-100%} 100%{left:200%} }
@keyframes borderPulse { 0%,100%{border-color:rgba(var(--accent-rgb,109,40,217),.15)} 50%{border-color:rgba(var(--accent-rgb,109,40,217),.5)} }

.why-item.reveal.visible{animation:whySlide .5s cubic-bezier(.22,1,.36,1) both;}
.why-num-badge{width:40px;height:40px;border-radius:10px;background:var(--or);color:#fff;
  display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.85rem;flex-shrink:0;}
.why-body-title{font-weight:700;font-size:1rem;color:var(--txt);margin-bottom:5px;letter-spacing:-.01em;}
.why-body-desc{font-size:.82rem;color:var(--txt2);line-height:1.7;}

/* TIMELINE */
.tl-media{margin-top:8px;border-radius:6px;overflow:hidden;max-width:150px;border:1px solid var(--bd);display:block;}
.tl-media img{width:100%;display:block;}
.tl-attest{font-size:.72rem;color:var(--or);font-weight:600;margin-top:4px;}
.tl-cols{display:grid;grid-template-columns:1fr 1fr;gap:36px;}
.tl-head{font-size:.68rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;
  color:var(--or);margin-bottom:16px;display:flex;align-items:center;gap:8px;}
.tl{position:relative;padding-left:24px;}
.tl::before{content:'';position:absolute;left:5px;top:0;bottom:0;width:2px;
  background:linear-gradient(to bottom,var(--or),rgba(249,115,22,.1));}
.tl-item{position:relative;margin-bottom:22px;}
.tl-dot{position:absolute;left:-24px;top:6px;width:12px;height:12px;
  border-radius:50%;background:var(--or);border:2px solid #fff;box-shadow:0 0 0 3px rgba(249,115,22,.2);}
.tl-card{background:var(--s2);border:1px solid var(--bd);border-radius:var(--r);padding:14px 16px;transition:.2s;}
.tl-card:hover{border-color:var(--bd2);}
.tl-period{font-size:.65rem;font-weight:700;color:var(--or);background:rgba(249,115,22,.1);
  padding:2px 8px;border-radius:20px;display:inline-block;margin-bottom:5px;}
.tl-place{font-weight:700;font-size:.9rem;color:var(--txt);}
.tl-role{font-size:.8rem;color:var(--txt2);line-height:1.6;margin-top:4px;}

/* PROJETS */
.proj-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;}
.proj-card{background:var(--s2);border:1px solid var(--bd);border-radius:var(--r2);
  overflow:hidden;transition:all .25s var(--ease);}
.proj-card:hover{transform:translateY(-5px);box-shadow:0 16px 48px rgba(249,115,22,.15);border-color:var(--bd2);}
.proj-img{aspect-ratio:16/9;background:linear-gradient(135deg,#fed7aa,#fef3c7);overflow:hidden;}
.proj-img img{width:100%;height:100%;object-fit:cover;transition:transform .5s;}
.proj-card:hover .proj-img img{transform:scale(1.06);}
.proj-no-img{display:flex;align-items:center;justify-content:center;font-size:2rem;height:100%;}
.proj-body{padding:18px;}
.proj-title{font-weight:700;font-size:.95rem;color:var(--txt);margin-bottom:6px;}
.proj-desc{font-size:.8rem;color:var(--txt2);line-height:1.7;margin-bottom:12px;
  display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;}
.proj-link{display:inline-flex;align-items:center;gap:5px;font-size:.72rem;font-weight:700;
  color:var(--or);background:rgba(249,115,22,.1);padding:5px 12px;border-radius:20px;
  border:1px solid var(--bd);transition:.2s;}
.proj-link:hover{background:rgba(249,115,22,.2);}

/* SERVICES */
.svc-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:14px;}
.svc-card{background:var(--s2);border:1px solid var(--bd);border-radius:var(--r2);
  padding:22px;transition:all .25s var(--ease);position:relative;overflow:hidden;}
.svc-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;
  background:linear-gradient(90deg,var(--or),#fbbf24);transform:scaleX(0);transform-origin:left;transition:.35s;}
.svc-card:hover::before{transform:scaleX(1);}
.svc-card:hover{border-color:var(--bd2);transform:translateY(-6px) scale(1.02);box-shadow:0 18px 50px rgba(249,115,22,.15);}
@keyframes svcIn{from{opacity:0;transform:translateY(28px)}to{opacity:1;transform:none}}
.svc-card.reveal.visible{animation:svcIn .55s cubic-bezier(.22,1,.36,1) both;}

.testi-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;}
.testi-card{background:var(--s2);border:1px solid var(--bd);border-radius:var(--r2);padding:22px;display:flex;flex-direction:column;transition:.25s var(--ease);}
.testi-card:hover{border-color:var(--bd2);transform:translateY(-4px);}
.testi-stars{display:flex;gap:3px;margin-bottom:12px;}
.testi-star{width:13px;height:13px;fill:var(--or);}
.testi-quote-mark{font-family:var(--fd);font-size:2.2rem;line-height:.7;color:var(--or3);margin-bottom:6px;}
.testi-text{font-size:.88rem;color:var(--txt2);line-height:1.7;font-style:italic;flex:1;margin-bottom:18px;}
.testi-author{display:flex;align-items:center;gap:12px;padding-top:14px;border-top:1px solid var(--bd);}
.testi-avatar{width:40px;height:40px;border-radius:50%;overflow:hidden;flex-shrink:0;background:var(--or);display:flex;align-items:center;justify-content:center;font-family:var(--fd);font-size:.9rem;color:#fff;}
.testi-avatar img{width:100%;height:100%;object-fit:cover;}
.testi-name{font-size:.8rem;font-weight:700;color:var(--txt);}
.testi-role{font-size:.66rem;color:var(--txt3);margin-top:2px;}
.svc-icon{font-size:1.6rem;margin-bottom:12px;}
.svc-title{font-weight:700;font-size:.95rem;color:var(--txt);margin-bottom:6px;}
.svc-desc{font-size:.82rem;color:var(--txt2);line-height:1.7;}

/* FORMATIONS */
.fp-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px;}
.fp-card{background:var(--s2);border:1px solid var(--bd);border-radius:var(--r2);overflow:hidden;transition:all .25s var(--ease);}
.fp-card:hover{border-color:var(--bd2);transform:translateY(-4px);box-shadow:0 12px 36px rgba(249,115,22,.12);}
.fp-img{width:100%;aspect-ratio:16/9;object-fit:cover;}
.fp-body{padding:16px;}
.fp-title{font-weight:700;font-size:.93rem;color:var(--txt);margin-bottom:5px;}
.fp-desc{font-size:.8rem;color:var(--txt2);line-height:1.65;margin-bottom:10px;}
.fp-price{font-size:.82rem;font-weight:700;color:var(--or);margin-bottom:10px;}

/* CONTACT */
.contact-wrap{background:linear-gradient(135deg,#fff7ed,#fffbf7);border:1px solid var(--bd);
  border-radius:var(--r3);padding:clamp(36px,6vw,60px);text-align:center;position:relative;overflow:hidden;}
.contact-wrap::before{content:'';position:absolute;top:-80px;right:-80px;width:240px;height:240px;
  border-radius:50%;background:radial-gradient(circle,rgba(249,115,22,.1) 0%,transparent 70%);}
.contact-title{font-family:var(--fd);font-size:clamp(1.8rem,4vw,2.8rem);font-weight:700;color:var(--txt);margin-bottom:10px;}
.contact-title em{font-style:italic;color:var(--or);}
.contact-sub{font-size:.95rem;color:var(--txt2);max-width:480px;margin:0 auto 28px;line-height:1.75;}
.contact-btns{display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-bottom:28px;}
.contact-list{display:flex;flex-direction:column;gap:9px;max-width:400px;margin:0 auto;}
.c-item{display:flex;align-items:center;gap:12px;padding:13px 16px;
  background:#fff;border:1px solid var(--bd);border-radius:var(--r2);transition:.2s;text-align:left;}
.c-item:hover{border-color:var(--bd2);transform:translateX(4px);}
.c-icon{width:36px;height:36px;border-radius:8px;background:rgba(249,115,22,.1);
  display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.c-icon svg{width:15px;height:15px;color:var(--or);}
.c-label{font-size:.63rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--txt3);}
.c-val{font-size:.87rem;font-weight:600;color:var(--txt);}
.socials{display:flex;gap:8px;justify-content:center;flex-wrap:wrap;margin-top:20px;}
.s-btn{width:42px;height:42px;border-radius:10px;background:#fff;border:1px solid var(--bd);
  display:flex;align-items:center;justify-content:center;transition:.2s;color:var(--txt2);}
.s-btn:hover{border-color:var(--or);background:rgba(249,115,22,.08);color:var(--or);transform:translateY(-2px);}
.s-btn svg{width:17px;height:17px;}
.footer{text-align:center;padding:20px;font-size:.7rem;color:var(--txt3);border-top:1px solid var(--bd);}

/* ANIMATIONS */
@keyframes fadeUp{from{opacity:0;transform:translateY(20px);}to{opacity:1;transform:translateY(0);}}
@keyframes fadeIn{from{opacity:0;}to{opacity:1;}}
.reveal{opacity:0;transform:translateY(20px);transition:opacity .65s var(--ease),transform .65s var(--ease);}
.reveal.vis{opacity:1;transform:none;}

/* RESPONSIVE */
@media(max-width:1000px){
  .hero-inner{grid-template-columns:1fr;}
  .hero-photo-side{display:none;}
  .hero-text{text-align:center;}
  .hero-loc,.hero-btns,.hero-stats{justify-content:center;}
  .about-grid{grid-template-columns:1fr;}
  .about-photo-r{max-width:280px;margin:0 auto;}
  .about-text{order:-1;}
  .contact-inner{grid-template-columns:1fr;}
}
@media(max-width:768px){
  .nav-links{display:none;}.nav-burger{display:flex;}
  .tl-cols{grid-template-columns:1fr;}
  .proj-grid,.svc-grid,.fp-grid,.testi-grid{grid-template-columns:1fr;}
  .section{padding:48px clamp(12px,4vw,24px);}
  .hero-stats{flex-wrap:wrap;gap:12px;justify-content:center;}
  .section-inner{padding:0 2px;}
}
@media(max-width:480px){
  .hero h1{font-size:2.2rem;}
  .hero-btns{flex-direction:column;align-items:center;}
  .btn-ora,.btn-out{width:100%;max-width:300px;justify-content:center;}
  .hero-stats{gap:14px;}
  .footer-in{flex-direction:column;text-align:center;}
}
@media(max-width:360px){
  .nav{padding:10px 12px;}
  .section{padding:36px 12px;}
  .hero{padding:80px 12px 48px;}
  .hero h1{font-size:1.9rem;}
}
</style>
</head>
<body>
<div id="pbar" style="width:0"></div>
<div class="mnav" id="mnav">
  <?php if ($bio): ?><a href="#about" onclick="closeMN()">À propos</a><?php endif; ?>
  <?php if (!empty($portfolio['competences']) || !empty($portfolio['langues'])): ?><a href="#competences" onclick="closeMN()">Compétences</a><?php endif; ?>
  <?php if (!empty($portfolio['pourquoi_moi'])): ?><a href="#why" onclick="closeMN()">Atouts</a><?php endif; ?>
  <?php if (!empty($portfolio['formations'])||!empty($portfolio['experiences'])): ?><a href="#parcours" onclick="closeMN()">Parcours</a><?php endif; ?>
  <?php if (!empty($portfolio['projets'])): ?><a href="#projets" onclick="closeMN()">Projets</a><?php endif; ?>
  <?php if (!empty($portfolio['services'])): ?><a href="#services" onclick="closeMN()">Services</a><?php endif; ?>
  <?php if (!empty($portfolio['temoignages'])): ?><a href="#temoignages" onclick="closeMN()">Avis</a><?php endif; ?>
  <?php if (!empty($portfolio['faq'])): ?><a href="#faq" onclick="closeMN()">FAQ</a><?php endif; ?>
  <a href="#contact" class="mnav-cta" onclick="closeMN()">Me contacter</a>
</div>
<nav class="nav" id="nav">
  <div class="nav-logo"><?= $fullName ?: 'Portfolio' ?><span>.</span></div>
  <div class="nav-links">
    <?php if ($bio): ?><a href="#about">À propos</a><?php endif; ?>
    <?php if (!empty($portfolio['competences']) || !empty($portfolio['langues'])): ?><a href="#competences">Compétences</a><?php endif; ?>
    <?php if (!empty($portfolio['pourquoi_moi'])): ?><a href="#why">Atouts</a><?php endif; ?>
    <?php if (!empty($portfolio['formations'])||!empty($portfolio['experiences'])): ?><a href="#parcours">Parcours</a><?php endif; ?>
    <?php if (!empty($portfolio['projets'])): ?><a href="#projets">Projets</a><?php endif; ?>
    <?php if (!empty($portfolio['services'])): ?><a href="#services">Services</a><?php endif; ?>
    <?php if (!empty($portfolio['temoignages'])): ?><a href="#temoignages">Avis</a><?php endif; ?>
    <?php if (!empty($portfolio['faq'])): ?><a href="#faq">FAQ</a><?php endif; ?>
    <a href="#contact" class="nav-cta">Contact</a>
  </div>
  <div class="nav-burger" id="burger" onclick="toggleMN()"><span></span><span></span><span></span></div>
</nav>

<!-- HERO -->
<section class="hero" id="hero">
  <div class="hero-bg"></div>
  <div class="hero-shape"></div>
  <div class="hero-dots"></div>
  <div class="hero-inner">
    <div class="hero-text">
      <div class="hero-tag"><?= $titre ?: 'Expert Professionnel' ?></div>
      <h1><?= htmlspecialchars($portfolio['nom'] ?? '') ?><br><em><?= htmlspecialchars($portfolio['prenom'] ?? '') ?></em></h1>
      <?php if ($bio): ?><p class="hero-sub"><?= htmlspecialchars(mb_substr($bio,0,200)) ?><?= mb_strlen($bio)>200?'…':'' ?></p><?php endif; ?>
      <?php if ($loc): ?><div class="hero-loc"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg><?= $loc ?></div><?php endif; ?>
      <div class="hero-btns">
        <a href="#contact" class="btn-ora"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>Me contacter</a>
        <?php if (!empty($portfolio['projets'])): ?><a href="#projets" class="btn-out">Voir mes projets →</a><?php elseif(!empty($portfolio['services'])): ?><a href="#services" class="btn-out">Mes services →</a><?php endif; ?>
      </div>
      <?php $stats=array_filter([!empty($portfolio['nb_annees'])?['v'=>(int)$portfolio['nb_annees'].'+','l'=>"Ans d'exp."]:null,!empty($portfolio['nb_projets'])?['v'=>(int)$portfolio['nb_projets'].'+','l'=>'Projets']:null,!empty($portfolio['nb_clients'])?['v'=>(int)$portfolio['nb_clients'].'+','l'=>'Clients']:null]);if($stats): ?>
      <div class="hero-stats"><?php foreach($stats as $s): ?><div><div class="h-stat-val"><?= $s['v'] ?></div><div class="h-stat-lbl"><?= $s['l'] ?></div></div><?php endforeach; ?></div>
      <?php endif; ?>
    </div>
    <div class="hero-photo-side">
      <div class="hero-photo-frame">
        <div class="hero-deco"></div>
        <div class="hero-photo-main">
          <?php if (!empty($portfolio['photo_path'])): ?><img src="/<?= htmlspecialchars($portfolio['photo_path']) ?>" alt="<?= $fullName ?>">
          <?php else: ?><div class="hero-photo-initials"><?= $initials ?></div><?php endif; ?>
        </div>
        <?php if (!empty($portfolio['nb_annees'])): ?>
        <div class="hero-photo-badge"><strong><?= (int)$portfolio['nb_annees'] ?>+</strong><span>ans d'expérience</span></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- ABOUT -->
<?php if ($bio): ?>
<section class="section alt" id="about"><div class="section-inner">
  <?php if ($bio): ?>
  <div class="about-grid reveal">
    <div class="about-text">
      <div class="sec-head"><div class="sec-tag">À propos</div><h2 class="sec-title">Mon <em>histoire</em></h2></div>
      <?php foreach(explode("\n",trim($bio)) as $p): if(trim($p)): ?><p><?= htmlspecialchars(trim($p)) ?></p><?php endif; endforeach; ?>
      <div class="about-feat">
        <div class="about-feat-title">✦ Forces & spécialités</div>
        <div class="about-feat-item">Expertise en closing & techniques de vente avancées</div>
        <div class="about-feat-item">Conversion de prospects en clients fidèles</div>
        <div class="about-feat-item">Communication impactante à fort pouvoir de persuasion</div>
      </div>
      <div style="margin-top:20px;display:flex;gap:10px;flex-wrap:wrap;">
        <a href="#contact" class="btn-ora" style="font-size:.76rem;padding:11px 22px;">Travailler avec moi</a>
        <?php if(!empty($portfolio['experiences'])): ?><a href="#parcours" class="btn-out" style="font-size:.76rem;padding:10px 20px;">Mon parcours</a><?php endif; ?>
      </div>
    </div>
    <div>
      <div class="about-photo-r">
        <?php if (!empty($portfolio['photo_path'])): ?><img src="/<?= htmlspecialchars($portfolio['photo_path']) ?>" alt="<?= $fullName ?>">
        <?php else: ?><div class="about-photo-init"><?= $initials ?></div><?php endif; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div></section>
<?php endif; ?>

<!-- COMPÉTENCES + LANGUES (section indépendante : suit l'ordre choisi dans le formulaire) -->
<?php if (!empty($portfolio['competences']) || !empty($portfolio['langues'])): ?>
<section class="section alt" id="competences"><div class="section-inner">
  <?php if (!empty($portfolio['competences'])): ?>
  <div class="reveal">
    <div class="sec-head"><div class="sec-tag">Compétences</div><h2 class="sec-title">Mon <em>arsenal</em></h2></div>
    <div class="skills-mosaic">
      <?php foreach($portfolio['competences'] as $c): $n=_os($c);if(!$n)continue; ?>
      <div class="skill-tile"><div class="skill-tile-name"><?= htmlspecialchars($n) ?></div><div class="skill-tile-bar"><div class="skill-tile-fill"></div></div></div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if (!empty($portfolio['langues'])): ?>
  <div style="margin-top:<?= !empty($portfolio['competences']) ? 'clamp(36px,5vw,56px)' : '0' ?>" class="reveal">
    <div class="sec-head"><div class="sec-tag">Langues parlées</div><h2 class="sec-title">Ma <em>portée</em></h2></div>
    <div class="lang-list">
      <?php $le=['fr'=>'🇫🇷','en'=>'🇬🇧','es'=>'🇪🇸','ar'=>'🇸🇦','pt'=>'🇧🇷','de'=>'🇩🇪','it'=>'🇮🇹','zh'=>'🇨🇳','sw'=>'🌍','yo'=>'🌍','ha'=>'🌍','wo'=>'🌍'];$lf=['🌐','🗣️','💬','🌍'];$fi=0;
      foreach($portfolio['langues'] as $l): $n=_on($l);$nv=_ol($l);if(!$n)continue;
      $lk=strtolower(substr($n,0,2));$flag=$le[$lk]??$lf[$fi%count($lf)]; ?>
      <div class="lang-row"><span class="lang-emoji"><?= $flag ?></span><div class="lang-info"><div class="lang-name-r"><?= htmlspecialchars($n) ?></div><?php if($nv): ?><div class="lang-lv"><?= htmlspecialchars($nv) ?></div><?php endif; ?></div><?php if($nv): ?><span class="lang-pill"><?= htmlspecialchars($nv) ?></span><?php endif; ?></div>
      <?php $fi++;endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div></section>
<?php endif; ?>

<?php if (!empty($portfolio['pourquoi_moi'])): ?>
<section class="section" id="why"><div class="section-inner">
  <div class="sec-head reveal"><div class="sec-tag">Pourquoi moi</div><h2 class="sec-title">Ma <em>valeur ajoutée</em></h2><p class="sec-sub">Ce qui me distingue et vous donnera un avantage décisif.</p></div>
  <div class="why-list"><?php $wi=1;foreach($portfolio['pourquoi_moi'] as $item):if(empty($item['titre']))continue; ?>
  <div class="why-item reveal"><div class="why-num-badge"><?= str_pad($wi,2,'0',STR_PAD_LEFT) ?></div><div><div class="why-body-title"><?= htmlspecialchars($item['titre']) ?></div><?php if(!empty($item['description'])): ?><div class="why-body-desc"><?= nl2br(htmlspecialchars($item['description'])) ?></div><?php endif; ?></div></div>
  <?php $wi++;endforeach; ?></div>
  <div style="text-align:center;margin-top:32px" class="reveal"><a href="#contact" class="btn-ora">Démarrer une collaboration</a></div>
</div></section>
<?php endif; ?>

<?php if (!empty($portfolio['formations'])||!empty($portfolio['experiences'])): ?>
<section class="section alt" id="parcours"><div class="section-inner">
  <div class="sec-head reveal"><div class="sec-tag">Parcours</div><h2 class="sec-title">Mon <em>chemin</em></h2></div>
  <div class="tl-cols">
    <?php if (!empty($portfolio['experiences'])): ?><div class="reveal"><div class="tl-head"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/></svg>Expériences</div>
    <div class="tl"><?php foreach($portfolio['experiences'] as $e):if(empty($e['lieu']))continue; ?>
    <div class="tl-item"><div class="tl-dot"></div><div class="tl-card"><?php if(!empty($e['duree'])): ?><span class="tl-period"><?= htmlspecialchars($e['duree']) ?></span><?php endif; ?><div class="tl-place"><?= htmlspecialchars($e['lieu']) ?></div><?php if(!empty($e['description'])): ?><div class="tl-role"><?= nl2br(htmlspecialchars($e['description'])) ?></div><?php endif; ?><?php if(!empty($e['attestation'])): ?><div class="tl-attest">Attestation : <?= htmlspecialchars($e['attestation']) ?></div><?php endif; ?><?php if(!empty($e['attestation_image'])): ?><div class="tl-media"><a href="/<?= htmlspecialchars($e['attestation_image']) ?>" target="_blank" rel="noopener"><img src="/<?= htmlspecialchars($e['attestation_image']) ?>" alt="Attestation" loading="lazy"></a></div><?php endif; ?></div></div>
    <?php endforeach; ?></div></div><?php endif; ?>
    <?php if (!empty($portfolio['formations'])): ?><div class="reveal"><div class="tl-head"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>Formations</div>
    <div class="tl"><?php foreach($portfolio['formations'] as $f):if(empty($f['filiere']))continue; ?>
    <div class="tl-item"><div class="tl-dot" style="background:#fbbf24"></div><div class="tl-card"><?php if(!empty($f['annee'])): ?><span class="tl-period"><?= htmlspecialchars($f['annee']) ?></span><?php endif; ?><div class="tl-place"><?= htmlspecialchars($f['filiere']) ?></div><?php if(!empty($f['ecole'])): ?><div class="tl-role"><?= htmlspecialchars($f['ecole']) ?><?php if(!empty($f['diplome'])): ?> — <?= htmlspecialchars($f['diplome']) ?><?php endif; ?></div><?php endif; ?><?php if(!empty($f['diplome_image'])): ?><div class="tl-media"><a href="/<?= htmlspecialchars($f['diplome_image']) ?>" target="_blank" rel="noopener"><img src="/<?= htmlspecialchars($f['diplome_image']) ?>" alt="Diplôme" loading="lazy"></a></div><?php endif; ?></div></div>
    <?php endforeach; ?></div></div><?php endif; ?>
  </div>
</div></section>
<?php endif; ?>

<?php if (!empty($portfolio['projets'])): ?>
<section class="section" id="projets"><div class="section-inner">
  <div class="sec-head reveal"><div class="sec-tag">Réalisations</div><h2 class="sec-title">Mes <em>projets</em></h2></div>
  <div class="proj-grid"><?php foreach($portfolio['projets'] as $p):if(empty($p['titre'])&&empty($p['photos'])&&empty($p['lien_video'])&&empty($p['video_path'])&&empty($p['lien_projet']))continue;$p['titre']=$p['titre']??'';$pVidUrl=trim($p['lien_video']??'')?:(!empty($p['video_path'])?'/'.ltrim($p['video_path'],'/'):'');$__ytm=[];$pVidThumb=$pVidUrl&&preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/shorts\/)([\w-]+)/',$pVidUrl,$__ytm)?'https://img.youtube.com/vi/'.$__ytm[1].'/hqdefault.jpg':''; ?>
  <div class="proj-card reveal"><div class="proj-img"><?php if(!empty($p['photos'])): ?><img src="/<?= htmlspecialchars($p['photos'][0]) ?>" alt="<?= htmlspecialchars($p['titre']) ?>" loading="lazy"><?php elseif($pVidUrl): ?><a href="<?= htmlspecialchars($pVidUrl) ?>" target="_blank" rel="noopener" style="display:flex;align-items:center;justify-content:center;width:100%;height:100%;background:#111<?= $pVidThumb ? ";background-image:url('".htmlspecialchars($pVidThumb,ENT_QUOTES)."');background-size:cover;background-position:center" : '' ?>" aria-label="Lire la vidéo"><svg width="44" height="44" viewBox="0 0 24 24" fill="#fff"><circle cx="12" cy="12" r="11" fill="rgba(0,0,0,.45)"/><polygon points="10 8 16 12 10 16 10 8"/></svg></a><?php else: ?><div class="proj-no-img"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="40" height="40"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div><?php endif; ?></div>
  <div class="proj-body"><?php if(!empty($p['titre'])): ?><div class="proj-title"><?= htmlspecialchars($p['titre']) ?></div><?php endif; ?><?php if(!empty($p['description'])): ?><div class="proj-desc"><?= htmlspecialchars($p['description']) ?></div><?php endif; ?>
  <div style="display:flex;gap:6px;flex-wrap:wrap;"><?php if(!empty($p['lien_projet'])): ?><a href="<?= htmlspecialchars($p['lien_projet']) ?>" target="_blank" rel="noopener" class="proj-link">Voir →</a><?php endif; ?><?php if($pVidUrl): ?><a href="<?= htmlspecialchars($pVidUrl) ?>" target="_blank" rel="noopener" class="proj-link">▶ Vidéo</a><?php endif; ?></div>
  </div></div>
  <?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<?php if (!empty($portfolio['services'])): ?>
<section class="section alt" id="services"><div class="section-inner">
  <div class="sec-head reveal"><div class="sec-tag">Services</div><h2 class="sec-title">Ce que je <em>propose</em></h2></div>
  <div class="svc-grid"><?php $si=0;foreach($portfolio['services'] as $s):if(empty($s['titre']))continue; ?>
  <div class="svc-card reveal">
  <div class="svc-num"><?= str_pad($si+1,2,'0',STR_PAD_LEFT) ?></div><div class="svc-title"><?= htmlspecialchars($s['titre']) ?></div><?php if(!empty($s['description'])): ?><div class="svc-desc"><?= nl2br(htmlspecialchars($s['description'])) ?></div><?php endif; ?><?php if(!empty($s['prix'])): ?><div style="margin-top:10px;font-size:.8rem;font-weight:700;color:var(--or)"><?= htmlspecialchars($s['prix']) ?></div><?php endif; ?></div>
  <?php $si++;endforeach; ?></div>
  <div style="text-align:center;margin-top:28px" class="reveal"><a href="#contact" class="btn-ora">Demander un devis</a></div>
</div></section>
<?php endif; ?>

<?php if (!empty($portfolio['formations_proposees'])): ?>
<section class="section" id="formations"><div class="section-inner">
  <div class="sec-head reveal"><div class="sec-tag">Formations</div><h2 class="sec-title">Mes <em>formations</em></h2></div>
  <div class="fp-grid"><?php foreach($portfolio['formations_proposees'] as $fp):if(empty($fp['titre']))continue; ?>
  <?php
    $fpImg = !empty($fp['image_path']) ? '/'.ltrim($fp['image_path'],'/')
           : (!empty($fp['image_data']) ? (strpos($fp['image_data'],'uploads/')===0 ? '/'.ltrim($fp['image_data'],'/') : (str_starts_with($fp['image_data'],'data:')||str_starts_with($fp['image_data'],'http') ? $fp['image_data'] : '')) : '');
  ?>
  <div class="fp-card reveal"><?php if($fpImg): ?><img class="fp-img" src="<?= htmlspecialchars($fpImg) ?>" alt="<?= htmlspecialchars($fp['titre']) ?>"><?php endif; ?>
  <div class="fp-body"><div class="fp-title"><?= htmlspecialchars($fp['titre']) ?></div><?php if(!empty($fp['description'])): ?><div class="fp-desc"><?= nl2br(htmlspecialchars($fp['description'])) ?></div><?php endif; ?><?php if(!empty($fp['prix'])): ?><div class="fp-price">💰 <?= htmlspecialchars($fp['prix']) ?></div><?php endif; ?><?php if(!empty($fp['lien_inscription'])): ?><a href="<?= htmlspecialchars($fp['lien_inscription']) ?>" target="_blank" rel="noopener" class="btn-ora" style="font-size:.76rem;padding:9px 18px;display:inline-flex;">S'inscrire</a><?php endif; ?></div></div>
  <?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<?php if (!empty($portfolio['temoignages'])): ?>
<section class="section" id="temoignages"><div class="section-inner">
  <div class="sec-head reveal"><div class="sec-tag">Avis</div><h2 class="sec-title">Ce qu'ils <em>disent</em></h2></div>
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
    ?>
    <div class="testi-card reveal">
      <div class="testi-stars"><?php for($s=0;$s<5;$s++): ?><svg class="testi-star" viewBox="0 0 24 24"<?= $s>=$note?' style="opacity:.25"':'' ?>><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg><?php endfor; ?></div>
      <div class="testi-quote-mark">&ldquo;</div>
      <div class="testi-text"><?= $texte ?></div>
      <div class="testi-author">
        <div class="testi-avatar"><?php if($pho): ?><img src="<?= $pho ?>" alt="<?= $nom ?>"><?php else: ?><?= $init ?><?php endif; ?></div>
        <div><div class="testi-name"><?= $nom ?></div><?php if($poste): ?><div class="testi-role"><?= $poste ?></div><?php endif; ?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<!-- FAQ -->
<?php if (!empty($portfolio['faq'])): ?>
<section class="section" id="faq"><div class="section-inner">
  <div class="sec-head reveal"><div class="sec-tag">FAQ</div><h2 class="sec-title">Questions <em>fréquentes</em></h2></div>
  <div class="faq-list">
    <?php foreach($portfolio['faq'] as $fq): if(empty($fq['question'])) continue; ?>
    <details class="faq-item reveal">
      <summary class="faq-q"><?= htmlspecialchars($fq['question']) ?><span class="faq-toggle">+</span></summary>
      <?php if(!empty($fq['reponse'])): ?><div class="faq-a"><?= nl2br(htmlspecialchars($fq['reponse'])) ?></div><?php endif; ?>
    </details>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<section class="section alt" id="contact"><div class="section-inner">
  <div class="contact-wrap reveal">
    <h2 class="contact-title">Passons à <em>l'action</em>&nbsp;!</h2>
    <p class="contact-sub">Une idée, un projet, une opportunité ? Je suis là. Prenons contact dès maintenant.</p>
    <div class="contact-btns">
      <?php if($portfolio['whatsapp']): $wc=preg_replace('/\D/','',$portfolio['whatsapp']); ?><a href="https://wa.me/<?= $wc ?>" target="_blank" rel="noopener" class="btn-ora"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg>WhatsApp</a><?php endif; ?>
      <?php if($portfolio['email']): ?><a href="mailto:<?= htmlspecialchars($portfolio['email']) ?>" class="btn-out">Email</a><?php endif; ?>
    </div>
    <div class="contact-list">
      <?php if($portfolio['telephone']): ?><a class="c-item" href="tel:<?= htmlspecialchars($portfolio['telephone']) ?>"><div class="c-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81 19.79 19.79 0 01.01 1.18 2 2 0 012 0h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 7.91a16 16 0 006.72 6.72l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg></div><div><div class="c-label">Téléphone</div><div class="c-val"><?= htmlspecialchars($portfolio['telephone']) ?></div></div></a><?php endif; ?>
      <?php if($portfolio['email']): ?><a class="c-item" href="mailto:<?= htmlspecialchars($portfolio['email']) ?>"><div class="c-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div><div><div class="c-label">Email</div><div class="c-val"><?= htmlspecialchars($portfolio['email']) ?></div></div></a><?php endif; ?>
    </div>
    <?php if($portfolio['facebook']||$portfolio['instagram']||$portfolio['linkedin']): ?>
    <div class="socials">
      <?php if($portfolio['facebook']): $u=str_starts_with($portfolio['facebook'],'http')?$portfolio['facebook']:'https://'.$portfolio['facebook']; ?><a class="s-btn" href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg></a><?php endif; ?>
      <?php if($portfolio['instagram']): $u=str_starts_with($portfolio['instagram'],'http')?$portfolio['instagram']:'https://instagram.com/'.ltrim($portfolio['instagram'],'@'); ?><a class="s-btn" href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a><?php endif; ?>
      <?php if($portfolio['linkedin']): $u=str_starts_with($portfolio['linkedin'],'http')?$portfolio['linkedin']:'https://'.$portfolio['linkedin']; ?><a class="s-btn" href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg></a><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div></section>
<footer class="footer"><div style="color:var(--txt3)">Propulsé par <strong style="color:var(--or)"><?= htmlspecialchars(defined('APP_NAME') ? (string) APP_NAME : 'PortfolioHub') ?></strong></div></footer>
<script>
window.addEventListener('scroll',()=>{const p=document.getElementById('pbar');const h=document.documentElement.scrollHeight-window.innerHeight;p.style.width=(h>0?window.scrollY/h*100:0)+'%';const nav=document.getElementById('nav');nav.classList.toggle('scrolled',window.scrollY>60);});
function toggleMN(){document.getElementById('mnav').classList.toggle('open');document.getElementById('burger').classList.toggle('open');document.body.style.overflow=document.getElementById('mnav').classList.contains('open')?'hidden':'';}
function closeMN(){document.getElementById('mnav').classList.remove('open');document.getElementById('burger').classList.remove('open');document.body.style.overflow='';}
const ro=new IntersectionObserver(e=>{e.forEach(en=>{if(en.isIntersecting){en.target.classList.add('vis');ro.unobserve(en.target);}});},{threshold:.12,rootMargin:'0px 0px -30px 0px'});
document.querySelectorAll('.reveal').forEach(el=>ro.observe(el));
document.querySelectorAll('a[href^="#"]').forEach(a=>{a.addEventListener('click',e=>{const t=document.querySelector(a.getAttribute('href'));if(t){e.preventDefault();t.scrollIntoView({behavior:'smooth',block:'start'});}});});
</script>
<?php require app_path('Support/Legacy/testi_zoom.php'); ?>
<?php require app_path('Support/Legacy/project_photo_zoom.php'); ?>
</body></html>
