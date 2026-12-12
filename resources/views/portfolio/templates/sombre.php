<?php
/**
 * Template : sombre — "Nuit Digitale" Edition
 * Fond noir profond, accents cyan/teal néon, style tech épuré, lignes géométriques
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
function _sn($l){ return is_array($l) ? ($l['nom'] ?? '') : (string)$l; }
function _sl($l){ return is_array($l) ? ($l['niveau'] ?? '') : ''; }
function _ss($c){ return is_array($c) ? ($c['nom'] ?? '') : (string)$c; }
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= $fullName ?> — Portfolio</title>
<meta name="description" content="<?= htmlspecialchars(mb_substr($portfolio['bio'] ?? '',0,160)) ?>">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=IBM+Plex+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
:root{
  --cy:#06b6d4;--cy2:#22d3ee;--cy3:#67e8f9;--cy-dim:rgba(6,182,212,.14);
  --bg:#050810;--s1:#0a0d1a;--s2:#0f1420;--s3:#141926;
  --txt:#e2e8f0;--txt2:#8892a4;--txt3:#3d4a5c;
  --bd:rgba(6,182,212,.14);--bd2:rgba(6,182,212,.28);
  --r:6px;--r2:10px;--r3:16px;
  --ease:cubic-bezier(.16,1,.3,1);
  --ff:'IBM Plex Sans',sans-serif;--fm:'IBM Plex Mono',monospace;
}
html{scroll-behavior:smooth;-webkit-tap-highlight-color:transparent;}
body{font-family:var(--ff);background:var(--bg);color:var(--txt);overflow-x:hidden;line-height:1.6;font-weight:500}
a{color:inherit;text-decoration:none;}img{max-width:100%;display:block;}
::selection{background:rgba(6,182,212,.25);}
::-webkit-scrollbar{width:2px;}::-webkit-scrollbar-thumb{background:var(--cy);}

#pbar{position:fixed;top:0;left:0;height:1px;background:var(--cy);z-index:9999;transition:width .1s;box-shadow:0 0 8px var(--cy);}

/* Grid lines background */
body::before{content:'';position:fixed;inset:0;pointer-events:none;z-index:0;
  background-image:linear-gradient(rgba(6,182,212,.025) 1px,transparent 1px),
    linear-gradient(90deg,rgba(6,182,212,.025) 1px,transparent 1px);
  background-size:60px 60px;}

/* NAV */
.nav{position:fixed;top:0;left:0;right:0;z-index:500;
  background:rgba(5,8,16,.85);backdrop-filter:blur(16px);
  border-bottom:1px solid var(--bd);
  padding:14px clamp(16px,5vw,48px);display:flex;align-items:center;gap:20px;}
.nav-logo{font-family:var(--fm);font-size:.95rem;font-weight:600;color:var(--txt);letter-spacing:.02em;max-width:38%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex-shrink:1;}
.nav-logo span{color:var(--cy);text-shadow:0 0 8px rgba(6,182,212,.6);}
.nav-links{display:flex;gap:4px;margin-left:auto;align-items:center;flex-shrink:0;}
.nav-links a{font-family:var(--fm);font-size:.68rem;font-weight:500;letter-spacing:.06em;
  color:var(--txt2);padding:5px 10px;border-radius:var(--r);transition:.2s;}
.nav-links a:hover{color:var(--cy);background:var(--cy-dim);}
.nav-cta{border:1px solid var(--cy)!important;color:var(--cy)!important;background:transparent!important;}
.nav-cta:hover{background:var(--cy-dim)!important;}
.nav-burger{display:none;flex-direction:column;gap:5px;cursor:pointer;margin-left:auto;padding:4px;}
.nav-burger span{width:20px;height:1px;background:var(--txt2);transition:.3s;display:block;}
.nav-burger.open span:nth-child(1){transform:rotate(45deg) translate(4px,4px);}
.nav-burger.open span:nth-child(2){opacity:0;}
.nav-burger.open span:nth-child(3){transform:rotate(-45deg) translate(4px,-4px);}
.mnav{display:none;position:fixed;inset:0;background:rgba(5,8,16,.97);z-index:490;
  flex-direction:column;align-items:center;justify-content:center;gap:14px;padding:80px 24px 40px;}
.mnav.open{display:flex;animation:fadeIn .2s ease;}
.mnav a{font-family:var(--fm);font-size:clamp(1.3rem,5vw,1.8rem);color:var(--txt3);transition:.2s;letter-spacing:.04em;}
.mnav a:hover{color:var(--cy);text-shadow:0 0 12px rgba(6,182,212,.4);}
.mnav-cta{border:1px solid var(--cy)!important;color:var(--cy)!important;padding:12px 32px!important;border-radius:var(--r)!important;}

/* HERO */
.hero{position:relative;z-index:1;min-height:100svh;display:flex;flex-direction:column;
  align-items:center;justify-content:center;padding:100px 24px 60px;text-align:center;overflow:hidden;}
.hero-scan{position:absolute;top:0;left:0;right:0;height:2px;
  background:linear-gradient(90deg,transparent,var(--cy),transparent);
  animation:scan 4s linear infinite;opacity:.4;}
@keyframes scan{0%{top:-2px;}100%{top:100vh;}}
/* ========== WOW ANIMATIONS ========== */
@keyframes cardReveal { 0%{opacity:0;transform:translateY(40px) scale(.94)} 60%{transform:translateY(-5px) scale(1.01)} 100%{opacity:1;transform:none} }
@keyframes iconPop { 0%{transform:scale(0) rotate(-30deg)} 70%{transform:scale(1.15) rotate(5deg)} 100%{transform:scale(1) rotate(0)} }
@keyframes shimmerSlide { 0%{left:-100%} 100%{left:200%} }
@keyframes borderPulse { 0%,100%{border-color:rgba(var(--accent-rgb,109,40,217),.15)} 50%{border-color:rgba(var(--accent-rgb,109,40,217),.5)} }

.hero-glow{position:absolute;top:30%;left:50%;transform:translate(-50%,-50%);
  width:500px;height:500px;border-radius:50%;
  background:radial-gradient(circle,rgba(6,182,212,.08) 0%,transparent 65%);pointer-events:none;}

.hero-status{display:inline-flex;align-items:center;gap:8px;
  font-family:var(--fm);font-size:.65rem;color:var(--cy);letter-spacing:.12em;text-transform:uppercase;
  border:1px solid var(--bd);padding:5px 14px;border-radius:3px;margin-bottom:28px;
  opacity:0;animation:fadeUp .6s var(--ease) .1s forwards;}
.hero-status-dot{width:6px;height:6px;border-radius:50%;background:var(--cy);
  animation:pulse 2s infinite;box-shadow:0 0 6px var(--cy);}

/* Photo hexagonale via clip-path */
.hero-photo-hex{
  width:clamp(110px,20vw,150px);height:clamp(110px,20vw,150px);
  margin:0 auto 28px;position:relative;
  opacity:0;animation:fadeUp .7s var(--ease) .2s forwards;}
.hero-photo-hex::before{
  content:'';position:absolute;inset:-2px;
  background:linear-gradient(135deg,var(--cy),transparent,var(--cy));
  clip-path:polygon(50% 0%,93% 25%,93% 75%,50% 100%,7% 75%,7% 25%);
}
.hero-photo-hex-inner{
  position:relative;z-index:1;width:100%;height:100%;
  clip-path:polygon(50% 0%,93% 25%,93% 75%,50% 100%,7% 75%,7% 25%);
  overflow:hidden;background:var(--s2);
  display:flex;align-items:center;justify-content:center;
  font-family:var(--fm);font-size:2rem;font-weight:600;color:var(--cy);}
.hero-photo-hex-inner img{width:100%;height:100%;object-fit:cover;object-position:top;}

.hero-id{font-family:var(--fm);font-size:.65rem;color:var(--txt3);letter-spacing:.1em;
  margin-bottom:12px;opacity:0;animation:fadeUp .6s var(--ease) .32s forwards;}
.hero h1{font-family:var(--ff);font-size:clamp(2.4rem,8vw,5.5rem);font-weight:700;
  color:var(--txt);line-height:1.0;letter-spacing:-.03em;margin-bottom:16px;
  opacity:0;animation:fadeUp .8s var(--ease) .42s forwards;}
.hero h1 span{color:var(--cy);text-shadow:0 0 20px rgba(6,182,212,.4);}
.hero-bio{font-size:clamp(.88rem,1.8vw,.98rem);color:var(--txt2);max-width:500px;
  margin:0 auto 24px;line-height:1.8;
  opacity:0;animation:fadeUp .8s var(--ease) .54s forwards;}
.hero-loc{display:inline-flex;align-items:center;gap:6px;font-family:var(--fm);font-size:.68rem;
  color:rgba(6,182,212,.6);margin-bottom:28px;
  opacity:0;animation:fadeIn .8s ease .62s forwards;}
.hero-btns{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-bottom:40px;
  opacity:0;animation:fadeUp .8s var(--ease) .7s forwards;}
.btn-cy{display:inline-flex;align-items:center;gap:8px;padding:11px 24px;
  border:1px solid var(--cy);color:var(--cy);background:var(--cy-dim);
  border-radius:var(--r);font-family:var(--fm);font-size:.76rem;font-weight:500;letter-spacing:.08em;text-transform:uppercase;
  transition:all .25s var(--ease);box-shadow:0 0 16px rgba(6,182,212,.1);}
.btn-cy:hover{background:rgba(6,182,212,.22);box-shadow:0 0 28px rgba(6,182,212,.3);transform:translateY(-2px);}
.btn-cy-solid{background:var(--cy)!important;color:#050810!important;font-weight:600!important;
  box-shadow:0 4px 20px rgba(6,182,212,.35)!important;}
.btn-cy-solid:hover{background:var(--cy2)!important;box-shadow:0 8px 32px rgba(6,182,212,.5)!important;}

.hero-stats{display:flex;gap:0;justify-content:center;
  border:1px solid var(--bd);border-radius:var(--r2);overflow:hidden;max-width:420px;margin:0 auto;
  opacity:0;animation:fadeUp .8s var(--ease) .82s forwards;}
.h-stat{flex:1;padding:16px 14px;text-align:center;border-right:1px solid var(--bd);}
.h-stat:last-child{border-right:none;}
.h-stat-val{font-family:var(--fm);font-size:1.5rem;font-weight:600;color:var(--cy);line-height:1;
  text-shadow:0 0 12px rgba(6,182,212,.4);}
.h-stat-lbl{font-family:var(--fm);font-size:.56rem;color:var(--txt3);letter-spacing:.1em;text-transform:uppercase;margin-top:3px;}

/* SECTIONS */
.section{padding:clamp(56px,9vw,96px) clamp(16px,5vw,40px);position:relative;z-index:1;}
.section-inner{max-width:940px;margin:0 auto;}
.alt{background:var(--s1);}
.sec-label{display:flex;align-items:center;gap:12px;margin-bottom:32px;}
.sec-label-code{font-family:var(--fm);font-size:.62rem;color:var(--txt3);letter-spacing:.08em;}
.sec-label-tag{font-family:var(--fm);font-size:.65rem;font-weight:600;letter-spacing:.14em;
  text-transform:uppercase;color:var(--cy);padding:3px 10px;border:1px solid var(--bd);border-radius:3px;
  background:var(--cy-dim);}
.sec-label-line{flex:1;height:1px;background:linear-gradient(to right,var(--bd2),transparent);}
.sec-title{font-family:var(--ff);font-size:clamp(1.8rem,4vw,3rem);font-weight:700;
  letter-spacing:-.02em;color:var(--txt);margin-bottom:8px;line-height:1.1;}
.sec-title em{font-style:normal;color:var(--cy);}
.faq-list-s{max-width:820px;display:flex;flex-direction:column;gap:10px;}
.faq-item-s{background:var(--s2);border:1px solid var(--bd);border-radius:var(--r2);overflow:hidden;transition:border-color .2s;}
.faq-item-s[open]{border-color:var(--bd2);}
.faq-q-s{cursor:pointer;list-style:none;padding:16px 20px;font-family:var(--fm);font-weight:600;font-size:.85rem;color:var(--txt);display:flex;align-items:center;justify-content:space-between;gap:16px;}
.faq-q-s::-webkit-details-marker{display:none;}
.faq-toggle-s{flex-shrink:0;width:24px;height:24px;border-radius:50%;background:var(--cy-dim);color:var(--cy);display:flex;align-items:center;justify-content:center;font-size:1.05rem;line-height:1;transition:transform .2s;}
.faq-item-s[open] .faq-toggle-s{transform:rotate(45deg);}
.faq-a-s{padding:0 20px 18px;font-size:.85rem;line-height:1.75;color:var(--txt2);}
.sec-sub{font-size:.92rem;color:var(--txt2);line-height:1.75;max-width:540px;margin-bottom:28px;}

/* ABOUT */
.about-grid{display:grid;grid-template-columns:1fr 1.6fr;gap:48px;align-items:start;}
.about-photo-frame{border-radius:var(--r2);overflow:hidden;aspect-ratio:3/4;
  background:var(--s2);border:1px solid var(--bd);position:relative;}
.about-photo-frame img{width:100%;height:100%;object-fit:cover;object-position:top;}
.about-photo-frame::after{content:'';position:absolute;inset:0;
  background:linear-gradient(180deg,transparent 60%,rgba(5,8,16,.8) 100%);}
.about-init{width:100%;height:100%;display:flex;align-items:center;justify-content:center;
  font-family:var(--fm);font-size:4rem;font-weight:600;color:var(--cy);}
.about-p{font-size:.94rem;color:var(--txt2);line-height:1.9;margin-bottom:14px;}
.about-spec{border:1px solid var(--bd);border-radius:var(--r);padding:14px 16px;
  background:var(--s2);margin:16px 0;}
.about-spec-h{font-family:var(--fm);font-size:.62rem;font-weight:600;letter-spacing:.12em;
  text-transform:uppercase;color:var(--cy);margin-bottom:8px;}
.about-spec-item{font-size:.83rem;color:var(--txt2);padding:4px 0;display:flex;align-items:center;gap:8px;}
.about-spec-item::before{content:'›';color:var(--cy);font-weight:600;}

/* SKILLS — Terminal style */
.skills-terminal{background:var(--s2);border:1px solid var(--bd);border-radius:var(--r2);overflow:hidden;max-width:100%;}
.skills-terminal-bar{background:var(--s3);padding:10px 14px;display:flex;align-items:center;gap:8px;
  border-bottom:1px solid var(--bd);}
.t-dot{width:10px;height:10px;border-radius:50%;}
.t-dot-r{background:#ff5f57;}.t-dot-y{background:#febc2e;}.t-dot-g{background:#28c840;}
.skills-terminal-title{font-family:var(--fm);font-size:.68rem;color:var(--txt3);margin-left:auto;margin-right:auto;letter-spacing:.08em;}
.skills-terminal-body{padding:16px;display:flex;flex-direction:column;gap:8px;overflow-x:hidden;}
.skill-line{display:flex;align-items:center;gap:8px;font-family:var(--fm);font-size:.8rem;flex-wrap:wrap;}
.skill-prompt{color:var(--cy);flex-shrink:0;}
.skill-n{color:var(--txt);flex:1;word-break:break-word;overflow-wrap:anywhere;min-width:0;}
.skill-bar-t{width:clamp(60px,20%,100px);height:3px;background:var(--s3);border-radius:2px;overflow:hidden;flex-shrink:0;}
.skill-bar-t-fill{height:100%;background:var(--cy);border-radius:2px;width:75%;}

/* LANGUES */
.lang-grid-s{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:8px;}
.lang-card-s{background:var(--s2);border:1px solid var(--bd);border-radius:var(--r);
  padding:14px 16px;transition:.2s;display:flex;flex-direction:column;gap:8px;}
.lang-card-s:hover{border-color:var(--cy);box-shadow:0 0 16px rgba(6,182,212,.08);}
.lang-top-s{display:flex;align-items:center;gap:10px;}
.lang-flag-s{font-size:1.3rem;flex-shrink:0;}
.lang-name-s{font-family:var(--fm);font-weight:600;font-size:.85rem;color:var(--txt);flex:1;}
.lang-lv-s{font-family:var(--fm);font-size:.58rem;color:var(--cy);border:1px solid var(--bd);
  padding:2px 7px;border-radius:3px;letter-spacing:.08em;}
.lang-bar-s{height:2px;background:var(--s3);border-radius:2px;overflow:hidden;}
.lang-bar-s-fill{height:100%;background:var(--cy);border-radius:2px;width:0;transition:width 1.2s var(--ease);
  box-shadow:0 0 4px rgba(6,182,212,.4);}

/* WHY */
.why-grid-s{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:10px;}
.why-card-s{background:var(--s2);border:1px solid var(--bd);border-radius:var(--r);
  padding:20px;transition:.2s;position:relative;overflow:hidden;}
.why-card-s::before{content:attr(data-n);position:absolute;right:12px;top:8px;
  font-family:var(--fm);font-size:3rem;font-weight:600;color:rgba(6,182,212,.06);line-height:1;}
.why-card-s:hover{border-color:var(--cy);transform:translateY(-5px);box-shadow:0 0 40px rgba(6,182,212,.18),0 16px 40px rgba(0,0,0,.3);}
.why-card-s::after{content:'';position:absolute;top:0;left:-100%;width:60%;height:100%;background:linear-gradient(90deg,transparent,rgba(6,182,212,.08),transparent);transform:skewX(-20deg);pointer-events:none;}
.why-card-s:hover::after{animation:shimmerSlide .7s ease forwards;}
.why-card-s.reveal.visible{animation:cardReveal .65s cubic-bezier(.22,1,.36,1) both;}
@keyframes whyPop{0%{opacity:0;transform:translateY(24px) scale(.97)}to{opacity:1;transform:none}}
.why-card-s.reveal.visible{animation:whyPop .55s cubic-bezier(.22,1,.36,1) both;}
.why-n{font-family:var(--fm);font-size:.6rem;color:var(--cy);letter-spacing:.12em;margin-bottom:8px;}
.why-t{font-weight:600;font-size:.93rem;color:var(--txt);margin-bottom:6px;}
.why-d{font-size:.82rem;color:var(--txt2);line-height:1.7;}

/* PARCOURS */
.parc-grid-s{display:grid;grid-template-columns:1fr 1fr;gap:36px;}
.parc-h{font-family:var(--fm);font-size:.64rem;color:var(--cy);letter-spacing:.14em;text-transform:uppercase;
  margin-bottom:14px;display:flex;align-items:center;gap:8px;padding-bottom:8px;border-bottom:1px solid var(--bd);}
.tl-s{display:flex;flex-direction:column;gap:10px;}
.tl-media-s{margin-top:8px;border-radius:6px;overflow:hidden;max-width:150px;border:1px solid var(--bd);display:block;}
.tl-media-s img{width:100%;display:block;}
.tl-attest-s{font-size:.72rem;color:var(--cy);font-weight:600;margin-top:4px;font-family:var(--fm);}
.tl-item-s{background:var(--s2);border:1px solid var(--bd);border-radius:var(--r);
  padding:13px 15px;transition:.2s;border-left:2px solid var(--cy);}
.tl-item-s:hover{border-left-width:3px;background:var(--s3);}
.tl-period-s{font-family:var(--fm);font-size:.62rem;color:var(--cy);margin-bottom:4px;}
.tl-place-s{font-weight:600;font-size:.9rem;color:var(--txt);}
.tl-role-s{font-size:.8rem;color:var(--txt2);margin-top:4px;line-height:1.6;}

/* PROJETS */
.proj-grid-s{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px;}
.proj-card-s{background:var(--s2);border:1px solid var(--bd);border-radius:var(--r2);
  overflow:hidden;transition:all .25s var(--ease);}
.proj-card-s:hover{border-color:var(--cy);box-shadow:0 0 24px rgba(6,182,212,.1);transform:translateY(-4px);}
.proj-img-s{aspect-ratio:16/9;background:var(--s3);overflow:hidden;}
.proj-img-s img{width:100%;height:100%;object-fit:cover;transition:transform .5s;filter:brightness(.85);}
.proj-card-s:hover .proj-img-s img{transform:scale(1.06);filter:brightness(1);}
.proj-no-img-s{display:flex;align-items:center;justify-content:center;height:100%;
  font-family:var(--fm);font-size:1.2rem;color:var(--cy);}
.proj-body-s{padding:16px;}
.proj-title-s{font-weight:600;font-size:.9rem;color:var(--txt);margin-bottom:5px;}
.proj-desc-s{font-size:.78rem;color:var(--txt2);line-height:1.7;margin-bottom:10px;
  display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;}
.proj-link-s{display:inline-flex;align-items:center;gap:5px;font-family:var(--fm);font-size:.67rem;
  color:var(--cy);border:1px solid var(--bd);padding:4px 10px;border-radius:var(--r);transition:.2s;}
.proj-link-s:hover{background:var(--cy-dim);border-color:var(--cy);}

/* SERVICES */
.svc-grid-s{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:10px;}
.svc-card-s{background:var(--s2);border:1px solid var(--bd);border-radius:var(--r);
  padding:20px;transition:.2s;}
.svc-card-s:hover{border-color:var(--cy);transform:translateY(-6px);box-shadow:0 0 40px rgba(6,182,212,.18),0 16px 40px rgba(0,0,0,.3);}
@keyframes svcIn{from{opacity:0;transform:translateY(28px)}to{opacity:1;transform:none}}
.svc-card-s.reveal.visible{animation:svcIn .55s cubic-bezier(.22,1,.36,1) both;}

.testi-grid-s{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;}
.testi-card-s{background:var(--s2);border:1px solid var(--bd);border-radius:var(--r);padding:20px;display:flex;flex-direction:column;transition:.3s;}
.testi-card-s:hover{border-color:var(--cy);transform:translateY(-4px);box-shadow:0 0 30px rgba(6,182,212,.14);}
.testi-stars-s{display:flex;gap:3px;margin-bottom:12px;}
.testi-star-s{width:12px;height:12px;fill:var(--cy);}
.testi-quote-s{font-family:var(--fm);font-size:1.6rem;line-height:.7;color:var(--cy-dim);margin-bottom:8px;}
.testi-text-s{font-family:var(--ff);font-size:.86rem;color:var(--txt2);line-height:1.7;font-style:italic;flex:1;margin-bottom:16px;}
.testi-author-s{display:flex;align-items:center;gap:12px;padding-top:14px;border-top:1px solid var(--bd);}
.testi-avatar-s{width:38px;height:38px;border-radius:50%;overflow:hidden;flex-shrink:0;background:var(--cy);display:flex;align-items:center;justify-content:center;font-family:var(--fm);font-size:.82rem;color:var(--bg);}
.testi-avatar-s img{width:100%;height:100%;object-fit:cover;}
.testi-name-s{font-family:var(--fm);font-size:.78rem;font-weight:600;color:var(--txt);}
.testi-role-s{font-size:.66rem;color:var(--txt3);margin-top:2px;}
.svc-icon-s{font-family:var(--fm);font-size:.65rem;color:var(--cy);letter-spacing:.1em;margin-bottom:12px;}
.svc-title-s{font-weight:600;font-size:.92rem;color:var(--txt);margin-bottom:6px;}
.svc-desc-s{font-size:.82rem;color:var(--txt2);line-height:1.7;}

/* FP */
.fp-grid-s{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:10px;}
.fp-card-s{background:var(--s2);border:1px solid var(--bd);border-radius:var(--r2);overflow:hidden;transition:.2s;}
.fp-card-s:hover{border-color:var(--cy);}
.fp-img-s{width:100%;aspect-ratio:16/9;object-fit:cover;filter:brightness(.8);}
.fp-body-s{padding:15px;}
.fp-title-s{font-weight:600;font-size:.9rem;color:var(--txt);margin-bottom:5px;}
.fp-desc-s{font-size:.78rem;color:var(--txt2);line-height:1.65;margin-bottom:10px;}
.fp-price-s{font-family:var(--fm);font-size:.78rem;color:var(--cy);margin-bottom:10px;}

/* CONTACT */
.contact-wrap-s{border:1px solid var(--bd);border-radius:var(--r3);
  background:var(--s1);padding:clamp(36px,6vw,60px);text-align:center;
  position:relative;overflow:hidden;}
.contact-wrap-s::before{content:'';position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);
  width:400px;height:400px;border-radius:50%;
  background:radial-gradient(circle,rgba(6,182,212,.06) 0%,transparent 65%);pointer-events:none;}
.contact-title-s{font-family:var(--ff);font-size:clamp(1.8rem,4vw,3rem);font-weight:700;
  color:var(--txt);margin-bottom:8px;letter-spacing:-.02em;}
.contact-title-s em{font-style:normal;color:var(--cy);text-shadow:0 0 16px rgba(6,182,212,.35);}
.contact-sub-s{font-size:.92rem;color:var(--txt2);max-width:480px;margin:0 auto 28px;line-height:1.75;}
.contact-btns-s{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-bottom:24px;}
.contact-methods-s{display:flex;flex-direction:column;gap:8px;max-width:380px;margin:0 auto;}
.c-method-s{display:flex;align-items:center;gap:12px;padding:13px 16px;
  background:var(--s2);border:1px solid var(--bd);border-radius:var(--r);transition:.2s;text-align:left;}
.c-method-s:hover{border-color:var(--cy);box-shadow:0 0 16px rgba(6,182,212,.06);}
.c-icon-s{width:34px;height:34px;border-radius:var(--r);background:var(--cy-dim);border:1px solid var(--bd);
  display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.c-icon-s svg{width:14px;height:14px;color:var(--cy);}
.c-lbl-s{font-family:var(--fm);font-size:.58rem;color:var(--txt3);letter-spacing:.1em;text-transform:uppercase;}
.c-val-s{font-size:.86rem;font-weight:500;color:var(--txt);}
.socials-s{display:flex;gap:8px;justify-content:center;flex-wrap:wrap;margin-top:16px;}
.s-btn-s{width:40px;height:40px;border-radius:var(--r);background:var(--s2);border:1px solid var(--bd);
  display:flex;align-items:center;justify-content:center;transition:.2s;color:var(--txt2);}
.s-btn-s:hover{border-color:var(--cy);color:var(--cy);box-shadow:0 0 12px rgba(6,182,212,.2);transform:translateY(-2px);}
.s-btn-s svg{width:16px;height:16px;}
.footer{text-align:center;padding:16px;font-family:var(--fm);font-size:.65rem;color:var(--txt3);border-top:1px solid var(--bd);}

@keyframes fadeUp{from{opacity:0;transform:translateY(18px);}to{opacity:1;transform:translateY(0);}}
@keyframes fadeIn{from{opacity:0;}to{opacity:1;}}
@keyframes pulse{0%,100%{opacity:1;}50%{opacity:.3;}}
.reveal{opacity:0;transform:translateY(16px);transition:opacity .6s var(--ease),transform .6s var(--ease);}
.reveal.vis{opacity:1;transform:none;}

@media(max-width:900px){
  .about-grid{grid-template-columns:1fr;}
  .about-photo-frame{max-width:260px;margin:0 auto;}
  .parc-grid-s{grid-template-columns:1fr;}
  .contact-grid-s{grid-template-columns:1fr;}
}
@media(max-width:768px){
  .nav-links{display:none;}.nav-burger{display:flex;}
  .proj-grid-s,.svc-grid-s,.fp-grid-s,.testi-grid-s{grid-template-columns:1fr;}
  .section{padding:44px clamp(12px,4vw,24px);}
  .lang-grid-s{grid-template-columns:1fr 1fr;}
  .hero-stats{flex-wrap:wrap;justify-content:center;}
  .h-stat{flex:0 0 calc(50% - 1px);}
  .section-inner{padding:0 2px;}
}
@media(max-width:480px){
  .hero h1{font-size:2rem;}
  .skills-terminal-title{font-size:.65rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:200px;}
  .skill-bar-t{display:none;}
  .hero-btns{flex-direction:column;align-items:center;}
  .btn-cy{width:100%;max-width:300px;justify-content:center;}
  .hero-stats{flex-direction:row;flex-wrap:wrap;}
  .h-stat{flex:0 0 calc(50% - 1px);min-width:0;border-right:none;border-bottom:1px solid var(--bd);}
  .h-stat:nth-child(odd){border-right:1px solid var(--bd);}
  .lang-grid-s{grid-template-columns:1fr;}
  .footer-in{flex-direction:column;text-align:center;}
}
@media(max-width:360px){
  .nav{padding:10px 12px;}
  .section{padding:36px 12px;}
  .hero{padding:80px 12px 48px;}
}
</style>
</head>
<body>
<div id="pbar" style="width:0"></div>
<div class="mnav" id="mnav">
  <?php if ($bio): ?><a href="#about" onclick="closeMN()">// À propos</a><?php endif; ?>
  <?php if (!empty($portfolio['competences']) || !empty($portfolio['langues'])): ?><a href="#competences" onclick="closeMN()">// compétences</a><?php endif; ?>
  <?php if (!empty($portfolio['pourquoi_moi'])): ?><a href="#why" onclick="closeMN()">// Atouts</a><?php endif; ?>
  <?php if (!empty($portfolio['formations'])||!empty($portfolio['experiences'])): ?><a href="#parcours" onclick="closeMN()">// Parcours</a><?php endif; ?>
  <?php if (!empty($portfolio['projets'])): ?><a href="#projets" onclick="closeMN()">// Projets</a><?php endif; ?>
  <?php if (!empty($portfolio['services'])): ?><a href="#services" onclick="closeMN()">// Services</a><?php endif; ?>
  <?php if (!empty($portfolio['temoignages'])): ?><a href="#temoignages" onclick="closeMN()">// Avis</a><?php endif; ?>
  <?php if (!empty($portfolio['faq'])): ?><a href="#faq" onclick="closeMN()">// faq</a><?php endif; ?>
  <a href="#contact" class="mnav-cta" onclick="closeMN()">Contact</a>
</div>
<nav class="nav" id="nav">
  <div class="nav-logo"><?= $fullName ?: 'Portfolio' ?><span>_</span></div>
  <div class="nav-links">
    <?php if ($bio): ?><a href="#about">// propos</a><?php endif; ?>
    <?php if (!empty($portfolio['competences']) || !empty($portfolio['langues'])): ?><a href="#competences">// skills</a><?php endif; ?>
    <?php if (!empty($portfolio['pourquoi_moi'])): ?><a href="#why">// atouts</a><?php endif; ?>
    <?php if (!empty($portfolio['formations'])||!empty($portfolio['experiences'])): ?><a href="#parcours">// parcours</a><?php endif; ?>
    <?php if (!empty($portfolio['projets'])): ?><a href="#projets">// projets</a><?php endif; ?>
    <?php if (!empty($portfolio['services'])): ?><a href="#services">// services</a><?php endif; ?>
    <?php if (!empty($portfolio['temoignages'])): ?><a href="#temoignages">// avis</a><?php endif; ?>
    <?php if (!empty($portfolio['faq'])): ?><a href="#faq">// faq</a><?php endif; ?>
    <a href="#contact" class="nav-cta">contact()</a>
  </div>
  <div class="nav-burger" id="burger" onclick="toggleMN()"><span></span><span></span><span></span></div>
</nav>

<!-- HERO -->
<section class="hero" id="hero">
  <div class="hero-scan"></div>
  <div class="hero-glow"></div>
  <div class="hero-status"><span class="hero-status-dot"></span>Disponible · <?= $titre ?: 'Expert Professionnel' ?></div>
  <div class="hero-photo-hex">
    <div class="hero-photo-hex-inner">
      <?php if (!empty($portfolio['photo_path'])): ?><img src="/<?= htmlspecialchars($portfolio['photo_path']) ?>" alt="<?= $fullName ?>">
      <?php else: ?><?= $initials ?><?php endif; ?>
    </div>
  </div>
  <div class="hero-id">&lt;?php echo "<?= $fullName ?>"; ?&gt;</div>
  <h1><?= htmlspecialchars($portfolio['nom'] ?? '') ?> <span><?= htmlspecialchars($portfolio['prenom'] ?? '') ?></span></h1>
  <?php if ($bio): ?><p class="hero-bio"><?= htmlspecialchars(mb_substr($bio,0,200)) ?><?= mb_strlen($bio)>200?'…':'' ?></p><?php endif; ?>
  <?php if ($loc): ?><div class="hero-loc"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg><?= $loc ?></div><?php endif; ?>
  <div class="hero-btns">
    <a href="#contact" class="btn-cy btn-cy-solid">contact()</a>
    <?php if (!empty($portfolio['projets'])): ?><a href="#projets" class="btn-cy">projets.view()</a><?php elseif(!empty($portfolio['services'])): ?><a href="#services" class="btn-cy">services.list()</a><?php endif; ?>
  </div>
  <?php $stats=array_filter([!empty($portfolio['nb_annees'])?['v'=>(int)$portfolio['nb_annees'].'+','l'=>"Ans exp."]:null,!empty($portfolio['nb_projets'])?['v'=>(int)$portfolio['nb_projets'].'+','l'=>'Projets']:null,!empty($portfolio['nb_clients'])?['v'=>(int)$portfolio['nb_clients'].'+','l'=>'Clients']:null]);if($stats): ?>
  <div class="hero-stats"><?php foreach($stats as $s): ?><div class="h-stat"><div class="h-stat-val"><?= $s['v'] ?></div><div class="h-stat-lbl"><?= $s['l'] ?></div></div><?php endforeach; ?></div>
  <?php endif; ?>
</section>

<!-- ABOUT -->
<?php if ($bio): ?>
<section class="section alt" id="about"><div class="section-inner">
  <?php if ($bio): ?>
  <div class="sec-label reveal"><span class="sec-label-code">01.</span><span class="sec-label-tag">About</span><div class="sec-label-line"></div></div>
  <h2 class="sec-title" style="margin-bottom:24px">Qui <em>suis-je</em>&nbsp;?</h2>
  <div class="about-grid reveal">
    <div>
      <div class="about-photo-frame"><?php if(!empty($portfolio['photo_path'])): ?><img src="/<?= htmlspecialchars($portfolio['photo_path']) ?>" alt="<?= $fullName ?>"><?php else: ?><div class="about-init"><?= $initials ?></div><?php endif; ?></div>
    </div>
    <div>
      <?php foreach(array_slice(explode("\n",trim($bio)),0,4) as $p): if(trim($p)): ?><p class="about-p"><?= htmlspecialchars(trim($p)) ?></p><?php endif; endforeach; ?>
      <div class="about-spec">
        <div class="about-spec-h">/* Expertise clé */</div>
        <div class="about-spec-item">Techniques de closing & persuasion avancée</div>
        <div class="about-spec-item">Tunnel de conversion & gestion de prospects</div>
        <div class="about-spec-item">Négociation stratégique haute performance</div>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:16px;">
        <a href="#contact" class="btn-cy btn-cy-solid" style="font-size:.72rem;padding:9px 18px;">contact()</a>
        <?php if(!empty($portfolio['experiences'])): ?><a href="#parcours" class="btn-cy" style="font-size:.72rem;padding:8px 16px;">parcours.voir()</a><?php endif; ?>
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
    <div class="sec-label"><span class="sec-label-code">02.</span><span class="sec-label-tag">Skills</span><div class="sec-label-line"></div></div>
    <h2 class="sec-title" style="margin-bottom:20px">Stack & <em>expertise</em></h2>
    <div class="skills-terminal">
      <div class="skills-terminal-bar">
        <div class="t-dot t-dot-r"></div><div class="t-dot t-dot-y"></div><div class="t-dot t-dot-g"></div>
        <span class="skills-terminal-title">competences.php — skills[]</span>
      </div>
      <div class="skills-terminal-body">
        <?php foreach($portfolio['competences'] as $c): $n=_ss($c);if(!$n)continue; ?>
        <div class="skill-line"><span class="skill-prompt">$&gt;</span><span class="skill-n"><?= htmlspecialchars($n) ?></span><div class="skill-bar-t"><div class="skill-bar-t-fill"></div></div></div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <?php if (!empty($portfolio['langues'])): ?>
  <div style="margin-top:<?= !empty($portfolio['competences']) ? 'clamp(36px,5vw,56px)' : '0' ?>" class="reveal">
    <div class="sec-label"><span class="sec-label-code">03.</span><span class="sec-label-tag">Languages</span><div class="sec-label-line"></div></div>
    <h2 class="sec-title" style="margin-bottom:20px">Langues <em>parlées</em></h2>
    <div class="lang-grid-s" id="langGrid">
      <?php $le=['fr'=>'🇫🇷','en'=>'🇬🇧','es'=>'🇪🇸','ar'=>'🇸🇦','pt'=>'🇧🇷','de'=>'🇩🇪','it'=>'🇮🇹','zh'=>'🇨🇳','sw'=>'🌍','yo'=>'🌍','ha'=>'🌍','wo'=>'🌍'];$lf=['🌐','🗣️','💬','🌍'];$fi=0;
      $lvMap=['natif'=>100,'native'=>100,'langue maternelle'=>100,'bilingue'=>95,'courant'=>85,'fluent'=>85,'avancé'=>75,'advanced'=>75,'professionnel'=>75,'intermédiaire'=>55,'intermediate'=>55,'notions'=>30,'débutant'=>25];
      foreach($portfolio['langues'] as $l): $n=_sn($l);$nv=_sl($l);if(!$n)continue;$lk=strtolower(substr($n,0,2));$flag=$le[$lk]??$lf[$fi%count($lf)];
      $pct=0;foreach($lvMap as $k=>$v){if(str_contains(strtolower($nv),$k)){$pct=$v;break;}}if(!$pct&&$nv)$pct=70; ?>
      <div class="lang-card-s" data-pct="<?= $pct ?>">
        <div class="lang-top-s"><span class="lang-flag-s"><?= $flag ?></span><span class="lang-name-s"><?= htmlspecialchars($n) ?></span><?php if($nv): ?><span class="lang-lv-s"><?= htmlspecialchars($nv) ?></span><?php endif; ?></div>
        <?php if($pct): ?><div class="lang-bar-s"><div class="lang-bar-s-fill" data-w="<?= $pct ?>%"></div></div><?php endif; ?>
      </div>
      <?php $fi++;endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div></section>
<?php endif; ?>

<?php if (!empty($portfolio['pourquoi_moi'])): ?>
<section class="section" id="why"><div class="section-inner">
  <div class="sec-label reveal"><span class="sec-label-code">04.</span><span class="sec-label-tag">Why_me</span><div class="sec-label-line"></div></div>
  <h2 class="sec-title reveal" style="margin-bottom:8px">Ma <em>valeur</em></h2>
  <p class="sec-sub reveal">Les arguments concrets qui font la différence.</p>
  <div class="why-grid-s"><?php $wi=1;foreach($portfolio['pourquoi_moi'] as $item):if(empty($item['titre']))continue; ?>
  <div class="why-card-s reveal" data-n="<?= str_pad($wi,2,'0',STR_PAD_LEFT) ?>"><div class="why-n">/* <?= str_pad($wi,2,'0',STR_PAD_LEFT) ?> */</div><div class="why-t"><?= htmlspecialchars($item['titre']) ?></div><?php if(!empty($item['description'])): ?><div class="why-d"><?= nl2br(htmlspecialchars($item['description'])) ?></div><?php endif; ?></div>
  <?php $wi++;endforeach; ?></div>
  <div style="text-align:center;margin-top:28px" class="reveal"><a href="#contact" class="btn-cy btn-cy-solid">Collaborer.start()</a></div>
</div></section>
<?php endif; ?>

<?php if (!empty($portfolio['formations'])||!empty($portfolio['experiences'])): ?>
<section class="section alt" id="parcours"><div class="section-inner">
  <div class="sec-label reveal"><span class="sec-label-code">05.</span><span class="sec-label-tag">Background</span><div class="sec-label-line"></div></div>
  <h2 class="sec-title reveal" style="margin-bottom:24px">Mon <em>parcours</em></h2>
  <div class="parc-grid-s">
    <?php if (!empty($portfolio['experiences'])): ?><div class="reveal"><div class="parc-h">// experiences[]</div>
    <div class="tl-s"><?php foreach($portfolio['experiences'] as $e):if(empty($e['lieu']))continue; ?>
    <div class="tl-item-s"><?php if(!empty($e['duree'])): ?><div class="tl-period-s"><?= htmlspecialchars($e['duree']) ?></div><?php endif; ?><div class="tl-place-s"><?= htmlspecialchars($e['lieu']) ?></div><?php if(!empty($e['description'])): ?><div class="tl-role-s"><?= nl2br(htmlspecialchars($e['description'])) ?></div><?php endif; ?><?php if(!empty($e['attestation'])): ?><div class="tl-attest-s">Attestation : <?= htmlspecialchars($e['attestation']) ?></div><?php endif; ?><?php if(!empty($e['attestation_image'])): ?><div class="tl-media-s"><a href="/<?= htmlspecialchars($e['attestation_image']) ?>" target="_blank" rel="noopener"><img src="/<?= htmlspecialchars($e['attestation_image']) ?>" alt="Attestation" loading="lazy"></a></div><?php endif; ?></div>
    <?php endforeach; ?></div></div><?php endif; ?>
    <?php if (!empty($portfolio['formations'])): ?><div class="reveal"><div class="parc-h">// formations[]</div>
    <div class="tl-s"><?php foreach($portfolio['formations'] as $f):if(empty($f['filiere']))continue; ?>
    <div class="tl-item-s" style="border-left-color:rgba(6,182,212,.4)"><?php if(!empty($f['annee'])): ?><div class="tl-period-s"><?= htmlspecialchars($f['annee']) ?></div><?php endif; ?><div class="tl-place-s"><?= htmlspecialchars($f['filiere']) ?></div><?php if(!empty($f['ecole'])): ?><div class="tl-role-s"><?= htmlspecialchars($f['ecole']) ?><?php if(!empty($f['diplome'])): ?> → <?= htmlspecialchars($f['diplome']) ?><?php endif; ?></div><?php endif; ?><?php if(!empty($f['diplome_image'])): ?><div class="tl-media-s"><a href="/<?= htmlspecialchars($f['diplome_image']) ?>" target="_blank" rel="noopener"><img src="/<?= htmlspecialchars($f['diplome_image']) ?>" alt="Diplôme" loading="lazy"></a></div><?php endif; ?></div>
    <?php endforeach; ?></div></div><?php endif; ?>
  </div>
</div></section>
<?php endif; ?>

<?php if (!empty($portfolio['projets'])): ?>
<section class="section" id="projets"><div class="section-inner">
  <div class="sec-label reveal"><span class="sec-label-code">06.</span><span class="sec-label-tag">Projects</span><div class="sec-label-line"></div></div>
  <h2 class="sec-title reveal" style="margin-bottom:8px">Mes <em>réalisations</em></h2>
  <p class="sec-sub reveal">Des résultats concrets. Des impacts mesurables.</p>
  <div class="proj-grid-s"><?php foreach($portfolio['projets'] as $p):if(empty($p['titre'])&&empty($p['photos'])&&empty($p['lien_video'])&&empty($p['video_path'])&&empty($p['lien_projet']))continue;$p['titre']=$p['titre']??'';$pVidUrl=trim($p['lien_video']??'')?:(!empty($p['video_path'])?'/'.ltrim($p['video_path'],'/'):'');$__ytm=[];$pVidThumb=$pVidUrl&&preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/shorts\/)([\w-]+)/',$pVidUrl,$__ytm)?'https://img.youtube.com/vi/'.$__ytm[1].'/hqdefault.jpg':''; ?>
  <div class="proj-card-s reveal"><div class="proj-img-s"><?php if(!empty($p['photos'])): ?><img src="/<?= htmlspecialchars($p['photos'][0]) ?>" alt="<?= htmlspecialchars($p['titre']) ?>" loading="lazy"><?php elseif($pVidUrl): ?><a href="<?= htmlspecialchars($pVidUrl) ?>" target="_blank" rel="noopener" style="display:flex;align-items:center;justify-content:center;width:100%;height:100%;background:#111<?= $pVidThumb ? ";background-image:url('".htmlspecialchars($pVidThumb,ENT_QUOTES)."');background-size:cover;background-position:center" : '' ?>" aria-label="Lire la vidéo"><svg width="44" height="44" viewBox="0 0 24 24" fill="#fff"><circle cx="12" cy="12" r="11" fill="rgba(0,0,0,.45)"/><polygon points="10 8 16 12 10 16 10 8"/></svg></a><?php else: ?><div class="proj-no-img-s">[PROJECT]</div><?php endif; ?></div>
  <div class="proj-body-s"><?php if(!empty($p['titre'])): ?><div class="proj-title-s"><?= htmlspecialchars($p['titre']) ?></div><?php endif; ?><?php if(!empty($p['description'])): ?><div class="proj-desc-s"><?= htmlspecialchars($p['description']) ?></div><?php endif; ?>
  <div style="display:flex;gap:6px;flex-wrap:wrap;"><?php if(!empty($p['lien_projet'])): ?><a href="<?= htmlspecialchars($p['lien_projet']) ?>" target="_blank" rel="noopener" class="proj-link-s">view() →</a><?php endif; ?><?php if($pVidUrl): ?><a href="<?= htmlspecialchars($pVidUrl) ?>" target="_blank" rel="noopener" class="proj-link-s">▶ demo()</a><?php endif; ?></div></div></div>
  <?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<?php if (!empty($portfolio['services'])): ?>
<section class="section alt" id="services"><div class="section-inner">
  <div class="sec-label reveal"><span class="sec-label-code">07.</span><span class="sec-label-tag">Services</span><div class="sec-label-line"></div></div>
  <h2 class="sec-title reveal" style="margin-bottom:8px">Ce que je <em>déploie</em></h2>
  <p class="sec-sub reveal">Solutions sur-mesure pour vos défis.</p>
  <div class="svc-grid-s"><?php $si=0;$labels=['[01]','[02]','[03]','[04]','[05]','[06]','[07]','[08]'];foreach($portfolio['services'] as $s):if(empty($s['titre']))continue; ?>
  <div class="svc-card-s reveal"><div class="svc-icon-s"><?= $labels[$si%count($labels)] ?> service</div><div class="svc-title-s"><?= htmlspecialchars($s['titre']) ?></div><?php if(!empty($s['description'])): ?><div class="svc-desc-s"><?= nl2br(htmlspecialchars($s['description'])) ?></div><?php endif; ?><?php if(!empty($s['prix'])): ?><div style="margin-top:8px;font-family:var(--fm);font-size:.72rem;color:var(--cy)"><?= htmlspecialchars($s['prix']) ?></div><?php endif; ?></div>
  <?php $si++;endforeach; ?></div>
  <div style="text-align:center;margin-top:24px" class="reveal"><a href="#contact" class="btn-cy">devis.request()</a></div>
</div></section>
<?php endif; ?>

<?php if (!empty($portfolio['formations_proposees'])): ?>
<section class="section" id="formations"><div class="section-inner">
  <div class="sec-label reveal"><span class="sec-label-code">08.</span><span class="sec-label-tag">Training</span><div class="sec-label-line"></div></div>
  <h2 class="sec-title reveal" style="margin-bottom:20px">Mes <em>formations</em></h2>
  <div class="fp-grid-s"><?php foreach($portfolio['formations_proposees'] as $fp):if(empty($fp['titre']))continue; ?>
  <?php
    $fpImg = !empty($fp['image_path']) ? '/'.ltrim($fp['image_path'],'/')
           : (!empty($fp['image_data']) ? (strpos($fp['image_data'],'uploads/')===0 ? '/'.ltrim($fp['image_data'],'/') : (str_starts_with($fp['image_data'],'data:')||str_starts_with($fp['image_data'],'http') ? $fp['image_data'] : '')) : '');
  ?>
  <div class="fp-card-s reveal"><?php if($fpImg): ?><img class="fp-img-s" src="<?= htmlspecialchars($fpImg) ?>" alt="<?= htmlspecialchars($fp['titre']) ?>"><?php endif; ?>
  <div class="fp-body-s"><div class="fp-title-s"><?= htmlspecialchars($fp['titre']) ?></div><?php if(!empty($fp['description'])): ?><div class="fp-desc-s"><?= nl2br(htmlspecialchars($fp['description'])) ?></div><?php endif; ?><?php if(!empty($fp['prix'])): ?><div class="fp-price-s">/* <?= htmlspecialchars($fp['prix']) ?> */</div><?php endif; ?><?php if(!empty($fp['lien_inscription'])): ?><a href="<?= htmlspecialchars($fp['lien_inscription']) ?>" target="_blank" rel="noopener" class="btn-cy" style="font-size:.7rem;padding:7px 14px;display:inline-flex;margin-top:6px;">enroll()</a><?php endif; ?></div></div>
  <?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<?php if (!empty($portfolio['temoignages'])): ?>
<section class="section" id="temoignages"><div class="section-inner">
  <div class="sec-label reveal"><span class="sec-label-code">09.</span><span class="sec-label-tag">Feedback</span><div class="sec-label-line"></div></div>
  <h2 class="sec-title reveal" style="margin-bottom:20px">Ce qu'ils <em>disent</em></h2>
  <div class="testi-grid-s">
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
    <div class="testi-card-s reveal">
      <div class="testi-stars-s"><?php for($s=0;$s<5;$s++): ?><svg class="testi-star-s" viewBox="0 0 24 24"<?= $s>=$note?' style="opacity:.25"':'' ?>><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg><?php endfor; ?></div>
      <div class="testi-quote-s">&ldquo;</div>
      <div class="testi-text-s"><?= $texte ?></div>
      <div class="testi-author-s">
        <div class="testi-avatar-s"><?php if($pho): ?><img src="<?= $pho ?>" alt="<?= $nom ?>"><?php else: ?><?= $init ?><?php endif; ?></div>
        <div><div class="testi-name-s"><?= $nom ?></div><?php if($poste): ?><div class="testi-role-s"><?= $poste ?></div><?php endif; ?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<!-- FAQ -->
<?php if (!empty($portfolio['faq'])): ?>
<section class="section" id="faq"><div class="section-inner">
  <div class="sec-label reveal"><span class="sec-label-code">10.</span><span class="sec-label-tag">FAQ</span><div class="sec-label-line"></div></div>
  <h2 class="sec-title reveal" style="margin-bottom:20px">Questions <em>fréquentes</em></h2>
  <div class="faq-list-s">
    <?php foreach($portfolio['faq'] as $fq): if(empty($fq['question'])) continue; ?>
    <details class="faq-item-s reveal">
      <summary class="faq-q-s"><?= htmlspecialchars($fq['question']) ?><span class="faq-toggle-s">+</span></summary>
      <?php if(!empty($fq['reponse'])): ?><div class="faq-a-s"><?= nl2br(htmlspecialchars($fq['reponse'])) ?></div><?php endif; ?>
    </details>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<section class="section alt" id="contact"><div class="section-inner">
  <div class="contact-wrap-s reveal">
    <div class="sec-label" style="justify-content:center;margin-bottom:20px;"><span class="sec-label-tag">Contact</span></div>
    <h2 class="contact-title-s">Initiez la <em>connexion</em></h2>
    <p class="contact-sub-s">Chaque collaboration commence par un signal. Envoyez le vôtre maintenant.</p>
    <div class="contact-btns-s">
      <?php if($portfolio['whatsapp']): $wc=preg_replace('/\D/','',$portfolio['whatsapp']); ?><a href="https://wa.me/<?= $wc ?>" target="_blank" rel="noopener" class="btn-cy btn-cy-solid">whatsapp.send()</a><?php endif; ?>
      <?php if($portfolio['email']): ?><a href="mailto:<?= htmlspecialchars($portfolio['email']) ?>" class="btn-cy">email.write()</a><?php endif; ?>
    </div>
    <div class="contact-methods-s">
      <?php if($portfolio['telephone']): ?><a class="c-method-s" href="tel:<?= htmlspecialchars($portfolio['telephone']) ?>"><div class="c-icon-s"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81 19.79 19.79 0 01.01 1.18 2 2 0 012 0h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 7.91a16 16 0 006.72 6.72l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg></div><div><div class="c-lbl-s">phone</div><div class="c-val-s"><?= htmlspecialchars($portfolio['telephone']) ?></div></div></a><?php endif; ?>
      <?php if($portfolio['email']): ?><a class="c-method-s" href="mailto:<?= htmlspecialchars($portfolio['email']) ?>"><div class="c-icon-s"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div><div><div class="c-lbl-s">email</div><div class="c-val-s"><?= htmlspecialchars($portfolio['email']) ?></div></div></a><?php endif; ?>
    </div>
    <?php if($portfolio['facebook']||$portfolio['instagram']||$portfolio['linkedin']): ?>
    <div class="socials-s">
      <?php if($portfolio['facebook']): $u=str_starts_with($portfolio['facebook'],'http')?$portfolio['facebook']:'https://'.$portfolio['facebook']; ?><a class="s-btn-s" href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg></a><?php endif; ?>
      <?php if($portfolio['instagram']): $u=str_starts_with($portfolio['instagram'],'http')?$portfolio['instagram']:'https://instagram.com/'.ltrim($portfolio['instagram'],'@'); ?><a class="s-btn-s" href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a><?php endif; ?>
      <?php if($portfolio['linkedin']): $u=str_starts_with($portfolio['linkedin'],'http')?$portfolio['linkedin']:'https://'.$portfolio['linkedin']; ?><a class="s-btn-s" href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg></a><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div></section>
<footer class="footer">/* Propulsé par <strong style="color:var(--cy)"><?= htmlspecialchars(defined('APP_NAME') ? (string) APP_NAME : 'PortfolioHub') ?></strong> */</footer>
<script>
window.addEventListener('scroll',()=>{const p=document.getElementById('pbar');const h=document.documentElement.scrollHeight-window.innerHeight;p.style.width=(h>0?window.scrollY/h*100:0)+'%';});
function toggleMN(){document.getElementById('mnav').classList.toggle('open');document.getElementById('burger').classList.toggle('open');document.body.style.overflow=document.getElementById('mnav').classList.contains('open')?'hidden':'';}
function closeMN(){document.getElementById('mnav').classList.remove('open');document.getElementById('burger').classList.remove('open');document.body.style.overflow='';}
const ro=new IntersectionObserver(e=>{e.forEach(en=>{if(en.isIntersecting){en.target.classList.add('vis');ro.unobserve(en.target);}});},{threshold:.1,rootMargin:'0px 0px -30px 0px'});
document.querySelectorAll('.reveal').forEach(el=>ro.observe(el));
const lo=new IntersectionObserver(e=>{e.forEach(en=>{if(en.isIntersecting){en.target.querySelectorAll('.lang-bar-s-fill[data-w]').forEach(b=>{setTimeout(()=>{b.style.width=b.dataset.w;},80);});lo.unobserve(en.target);}});},{threshold:.2});
document.querySelectorAll('.lang-card-s').forEach(c=>lo.observe(c));
document.querySelectorAll('a[href^="#"]').forEach(a=>{a.addEventListener('click',e=>{const t=document.querySelector(a.getAttribute('href'));if(t){e.preventDefault();t.scrollIntoView({behavior:'smooth',block:'start'});}});});
</script>
<?php require app_path('Support/Legacy/testi_zoom.php'); ?>
<?php require app_path('Support/Legacy/project_photo_zoom.php'); ?>
</body></html>
