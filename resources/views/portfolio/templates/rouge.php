<?php
/**
 * Template : rouge — "Bold Impact" Edition
 * Fond blanc/gris très clair, rouge cardinal vif, layout magazine asymétrique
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
$photoPath = !empty($portfolio['photo_path']) ? (defined('BASE_PATH') ? rtrim(BASE_PATH,'/').'/'.$portfolio['photo_path'] : '/'.$portfolio['photo_path']) : '';
function _rdn($l){ return is_array($l) ? ($l['nom'] ?? '') : (string)$l; }
function _rdl($l){ return is_array($l) ? ($l['niveau'] ?? '') : ''; }
function _rds($c){ return is_array($c) ? ($c['nom'] ?? '') : (string)$c; }
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= $fullName ?> — Portfolio</title>
<meta name="description" content="<?= htmlspecialchars(mb_substr($portfolio['bio'] ?? '',0,160)) ?>">
<link href="https://fonts.googleapis.com/css2?family=Barlow:ital,wght@0,400;0,600;0,700;0,800;0,900;1,700;1,900&family=Barlow+Condensed:wght@600;700;800;900&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
:root{
  --rd:#dc2626;--rd2:#ef4444;--rd3:#fee2e2;
  --dk:#0f0a0a;
  --bg:#f9f9f9;--s1:#fff;--s2:#f3f3f3;
  --txt:#0f0a0a;--txt2:#4b3535;--txt3:#9e8888;
  --bd:rgba(220,38,38,.13);--bd2:rgba(220,38,38,.28);
  --r:8px;--r2:14px;--r3:22px;
  --ease:cubic-bezier(.16,1,.3,1);
  --ff:'Barlow',sans-serif;--fc:'Barlow Condensed',sans-serif;
}
html{scroll-behavior:smooth;-webkit-tap-highlight-color:transparent;}
body{font-family:var(--ff);background:var(--bg);color:var(--txt);overflow-x:hidden;font-weight:500}
a{color:inherit;text-decoration:none;}img{max-width:100%;display:block;}
::selection{background:rgba(220,38,38,.2);}
::-webkit-scrollbar{width:3px;}::-webkit-scrollbar-thumb{background:var(--rd);}

#pbar{position:fixed;top:0;left:0;height:3px;background:var(--rd);z-index:9999;transition:width .1s;}

/* NAV — bande noire style magazine */
.nav{position:fixed;top:0;left:0;right:0;z-index:500;
  background:#fff;border-bottom:2px solid var(--rd);
  padding:14px clamp(16px,5vw,48px);display:flex;align-items:center;gap:20px;}
.nav-logo{font-family:var(--fc);font-size:1.3rem;font-weight:700;letter-spacing:.02em;color:var(--txt);max-width:38%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex-shrink:1;min-width:0;}
.nav-logo span{color:var(--rd);}
.nav-links{display:flex;gap:4px;margin-left:auto;align-items:center;flex-shrink:0;}
.nav-links a{font-family:var(--fc);font-size:.78rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;
  color:var(--txt2);padding:5px 12px;border-radius:4px;transition:.2s;}
.nav-links a:hover{color:var(--rd);}
.nav-cta{background:var(--rd)!important;color:#fff!important;border-radius:4px!important;}
.nav-cta:hover{background:var(--rd2)!important;}
.nav-burger{display:none;flex-direction:column;gap:5px;cursor:pointer;margin-left:auto;padding:4px;}
.nav-burger span{width:22px;height:2px;background:var(--txt);transition:.3s;display:block;}
.nav-burger.open span:nth-child(1){transform:rotate(45deg) translate(5px,5px);}
.nav-burger.open span:nth-child(2){opacity:0;}
.nav-burger.open span:nth-child(3){transform:rotate(-45deg) translate(5px,-5px);}
.mnav{display:none;position:fixed;inset:0;background:#fff;z-index:490;
  flex-direction:column;align-items:flex-start;justify-content:center;gap:8px;padding:80px clamp(24px,8vw,60px) 40px;}
.mnav.open{display:flex;animation:fadeIn .2s ease;}
.mnav a{font-family:var(--fc);font-size:clamp(2.5rem,10vw,4rem);font-weight:700;letter-spacing:-.02em;
  text-transform:uppercase;color:rgba(15,10,10,.15);transition:.2s;line-height:1.1;}
.mnav a:hover{color:var(--rd);}
.mnav-cta{color:var(--rd)!important;}

/* HERO — magazine split */
.hero{min-height:100svh;padding-top:58px;display:grid;grid-template-columns:1fr 1fr;position:relative;overflow:hidden;}
.hero-left{background:var(--rd);display:flex;flex-direction:column;justify-content:flex-end;
  padding:clamp(40px,6vw,72px) clamp(24px,5vw,56px);position:relative;overflow:hidden;}
.hero-left::before{content:'';position:absolute;top:-40px;left:-40px;width:280px;height:280px;
  border-radius:50%;background:rgba(255,255,255,.06);}
.hero-left::after{content:'';position:absolute;bottom:-20px;right:-20px;width:160px;height:160px;
  border-radius:50%;background:rgba(0,0,0,.08);}
.hero-photo-box{position:relative;z-index:2;margin-bottom:32px;}
.hero-photo-circle{width:clamp(120px,18vw,180px);height:clamp(120px,18vw,180px);
  border-radius:50%;overflow:hidden;border:4px solid rgba(255,255,255,.3);
  background:rgba(255,255,255,.15);
  display:flex;align-items:center;justify-content:center;}
.hero-photo-circle img{width:100%;height:100%;object-fit:cover;object-position:top;}
.hero-photo-init{font-family:var(--fc);font-size:3rem;font-weight:700;color:#fff;}
.hero-left-text{position:relative;z-index:2;}
.hero-eyebrow{font-family:var(--fc);font-size:.72rem;font-weight:700;letter-spacing:.2em;
  text-transform:uppercase;color:rgba(255,255,255,.7);margin-bottom:10px;}
.hero-name{font-family:var(--fc);font-size:clamp(2.4rem,6vw,4.5rem);font-weight:700;
  letter-spacing:-.02em;text-transform:uppercase;color:#fff;line-height:.95;margin-bottom:16px;}
.hero-stats-left{display:flex;gap:20px;margin-top:24px;padding-top:20px;border-top:1px solid rgba(255,255,255,.2);}
.hs-val{font-family:var(--fc);font-size:1.6rem;font-weight:700;color:#fff;line-height:1;}
.hs-lbl{font-size:.6rem;color:rgba(255,255,255,.6);letter-spacing:.1em;text-transform:uppercase;margin-top:2px;}

.hero-right{background:var(--s1);display:flex;flex-direction:column;justify-content:center;
  padding:clamp(60px,8vw,100px) clamp(24px,5vw,56px);}
.hero-right-tag{display:inline-block;background:var(--rd3);color:var(--rd);
  font-family:var(--fc);font-size:.7rem;font-weight:700;letter-spacing:.15em;text-transform:uppercase;
  padding:5px 14px;border-radius:4px;margin-bottom:18px;}
.hero-right h2{font-family:var(--fc);font-size:clamp(1.4rem,3vw,2rem);font-weight:700;
  letter-spacing:-.01em;color:var(--txt);margin-bottom:16px;line-height:1.2;}
.hero-bio{font-size:.95rem;color:var(--txt2);line-height:1.8;margin-bottom:20px;}
.hero-loc-r{display:flex;align-items:center;gap:6px;font-size:.78rem;color:var(--txt3);margin-bottom:24px;}
.hero-btns{display:flex;gap:10px;flex-wrap:wrap;}
.btn-rd{display:inline-flex;align-items:center;gap:8px;padding:12px 24px;background:var(--rd);
  color:#fff;border-radius:4px;font-family:var(--fc);font-size:.85rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;
  transition:all .25s var(--ease);box-shadow:0 4px 16px rgba(220,38,38,.3);}
.btn-rd:hover{background:var(--rd2);transform:translateY(-2px);box-shadow:0 8px 28px rgba(220,38,38,.4);}
.btn-outline-rd{display:inline-flex;align-items:center;gap:8px;padding:11px 22px;
  border:2px solid var(--bd2);color:var(--rd);border-radius:4px;
  font-family:var(--fc);font-size:.85rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;transition:.25s;}
.btn-outline-rd:hover{border-color:var(--rd);background:rgba(220,38,38,.06);transform:translateY(-2px);}

/* SECTIONS */
.section{padding:clamp(56px,9vw,96px) clamp(16px,5vw,40px);}
.section-inner{max-width:1000px;margin:0 auto;}
.alt{background:var(--s2);}
.sec-header{display:flex;align-items:baseline;gap:16px;margin-bottom:32px;flex-wrap:wrap;}
.sec-num{font-family:var(--fc);font-size:5rem;font-weight:700;color:rgba(220,38,38,.08);line-height:1;flex-shrink:0;}
.sec-head-text{}
.sec-tag-r{font-family:var(--fc);font-size:.68rem;font-weight:700;letter-spacing:.2em;text-transform:uppercase;color:var(--rd);margin-bottom:4px;}
.sec-title-r{font-family:var(--fc);font-size:clamp(1.8rem,4vw,3rem);font-weight:700;letter-spacing:-.02em;text-transform:uppercase;color:var(--txt);line-height:1;}
.sec-sub-r{font-size:.93rem;color:var(--txt2);line-height:1.75;margin-top:8px;max-width:500px;}

/* ABOUT 2-col */
.about-split{display:grid;grid-template-columns:1fr 1fr;gap:48px;align-items:start;}
.about-p{font-size:.96rem;color:var(--txt2);line-height:1.9;margin-bottom:14px;}
.about-closing{border-left:3px solid var(--rd);padding:12px 16px;margin:16px 0;
  background:rgba(220,38,38,.04);border-radius:0 var(--r) var(--r) 0;}
.about-closing-title{font-family:var(--fc);font-size:.68rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--rd);margin-bottom:6px;}
.about-cl-item{display:flex;align-items:center;gap:8px;font-size:.84rem;color:var(--txt);padding:3px 0;}
.about-cl-item::before{content:'■';color:var(--rd);font-size:.5rem;}
.about-photo-r2{border-radius:var(--r2);overflow:hidden;aspect-ratio:3/4;}
.about-photo-r2 img{width:100%;height:100%;object-fit:cover;object-position:top;}
.about-photo-init2{width:100%;height:100%;background:var(--rd3);display:flex;align-items:center;justify-content:center;
  font-family:var(--fc);font-size:5rem;font-weight:700;color:var(--rd);}

/* SKILLS — grille avec barre horizontale */
.skills-grid-r{display:flex;flex-direction:column;gap:8px;}
.skill-row{display:flex;align-items:center;gap:10px;background:var(--s1);
  border:1px solid var(--bd);padding:12px 16px;border-radius:var(--r);transition:.2s;flex-wrap:wrap;}
.skill-row:hover{border-color:var(--bd2);background:rgba(220,38,38,.02);}
.skill-row-name{font-family:var(--fc);font-weight:700;font-size:.88rem;letter-spacing:.04em;
  text-transform:uppercase;color:var(--txt);min-width:80px;flex:1;word-break:break-word;overflow-wrap:anywhere;}
.skill-row-bar{flex:1;height:4px;background:var(--rd3);border-radius:2px;overflow:hidden;}
.skill-row-fill{height:100%;background:var(--rd);border-radius:2px;width:75%;}
.skill-row-tag{font-size:.65rem;font-weight:700;color:var(--rd);background:var(--rd3);
  padding:2px 8px;border-radius:2px;white-space:nowrap;}

/* LANGUES — tableau style */
.lang-table{display:flex;flex-direction:column;gap:1px;border:1px solid var(--bd);border-radius:var(--r);}
.lang-tr{display:flex;align-items:center;gap:16px;padding:14px 18px;background:var(--s1);
  transition:.2s;border-bottom:1px solid var(--bd);}
.lang-tr:last-child{border-bottom:none;}
.lang-tr:first-child{border-radius:var(--r) var(--r) 0 0;}
.lang-tr:last-child{border-radius:0 0 var(--r) var(--r);}
.lang-tr:hover{background:rgba(220,38,38,.03);}
.lang-flag-r{font-size:1.4rem;flex-shrink:0;width:32px;text-align:center;}
.lang-name-rr{font-family:var(--fc);font-weight:700;font-size:.95rem;letter-spacing:.04em;color:var(--txt);flex:1;}
.lang-badge-r{font-family:var(--fc);font-size:.65rem;font-weight:700;letter-spacing:.1em;
  text-transform:uppercase;padding:3px 10px;border:1px solid var(--bd2);
  color:var(--rd);border-radius:4px;}

/* WHY — colonnes 2 */
.why-cols{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
.why-card-r{background:var(--s1);border:1px solid var(--bd);border-radius:var(--r);
  padding:20px;position:relative;overflow:hidden;transition:.25s;}
.why-card-r::before{content:'';position:absolute;left:0;top:0;bottom:0;width:3px;background:var(--rd);
  transform:scaleY(0);transform-origin:top;transition:.35s;}
.why-card-r:hover{border-color:var(--bd2);transform:translateY(-6px) scale(1.02);box-shadow:0 18px 50px rgba(220,38,38,.12);}
.why-card-r::after{content:'';position:absolute;top:0;left:-100%;width:60%;height:100%;background:linear-gradient(90deg,transparent,rgba(220,38,38,.08),transparent);transform:skewX(-20deg);pointer-events:none;}
.why-card-r:hover::after{animation:shimmerSlide .7s ease forwards;}
.why-card-r.reveal.vis{animation:cardReveal .65s cubic-bezier(.22,1,.36,1) both;}
.why-card-r:hover::before{transform:scaleY(1);}
@keyframes whyPop{0%{opacity:0;transform:translateY(24px) scale(.97)}to{opacity:1;transform:none}}
/* ========== WOW ANIMATIONS ========== */
@keyframes cardReveal { 0%{opacity:0;transform:translateY(40px) scale(.94)} 60%{transform:translateY(-5px) scale(1.01)} 100%{opacity:1;transform:none} }
@keyframes iconPop { 0%{transform:scale(0) rotate(-30deg)} 70%{transform:scale(1.15) rotate(5deg)} 100%{transform:scale(1) rotate(0)} }
@keyframes shimmerSlide { 0%{left:-100%} 100%{left:200%} }
@keyframes borderPulse { 0%,100%{border-color:rgba(var(--accent-rgb,109,40,217),.15)} 50%{border-color:rgba(var(--accent-rgb,109,40,217),.5)} }


.why-card-n{font-family:var(--fc);font-size:.65rem;font-weight:700;letter-spacing:.15em;color:var(--rd);margin-bottom:8px;}
.why-card-t{font-family:var(--fc);font-size:1.05rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--txt);margin-bottom:6px;}
.why-card-d{font-size:.82rem;color:var(--txt2);line-height:1.7;}

/* PARCOURS */
.parc-cols{display:grid;grid-template-columns:1fr 1fr;gap:36px;}
.parc-head{font-family:var(--fc);font-size:.72rem;font-weight:700;letter-spacing:.18em;
  text-transform:uppercase;color:var(--rd);margin-bottom:16px;display:flex;align-items:center;gap:6px;}
.parc-item{border-left:2px solid var(--rd3);padding:0 0 20px 16px;position:relative;margin-bottom:0;}
.parc-item::before{content:'';position:absolute;left:-5px;top:4px;width:8px;height:8px;
  border-radius:50%;background:var(--rd);}
.parc-card{background:var(--s1);border:1px solid var(--bd);border-radius:var(--r);padding:13px 15px;transition:.2s;}
.parc-card:hover{border-color:var(--bd2);}
.parc-media{margin-top:8px;border-radius:6px;overflow:hidden;max-width:150px;border:1px solid var(--bd);display:block;}
.parc-media img{width:100%;display:block;}
.parc-attest{font-size:.72rem;color:var(--rd);font-weight:600;margin-top:4px;}
.parc-period{font-family:var(--fc);font-size:.65rem;font-weight:700;color:var(--rd);letter-spacing:.08em;margin-bottom:4px;}
.parc-place{font-family:var(--fc);font-size:.9rem;font-weight:700;letter-spacing:.02em;text-transform:uppercase;color:var(--txt);}
.parc-role{font-size:.8rem;color:var(--txt2);margin-top:4px;line-height:1.6;}

/* PROJETS */
.proj-grid-r{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:14px;}
.proj-card-r{background:var(--s1);border:1px solid var(--bd);border-radius:var(--r2);overflow:hidden;transition:.25s;}
.proj-card-r:hover{transform:translateY(-5px);border-color:var(--bd2);box-shadow:0 14px 40px rgba(220,38,38,.12);}
.proj-img-r{aspect-ratio:16/9;background:var(--rd3);overflow:hidden;}
.proj-img-r img{width:100%;height:100%;object-fit:cover;transition:transform .5s;}
.proj-card-r:hover .proj-img-r img{transform:scale(1.06);}
.proj-no-img-r{display:flex;align-items:center;justify-content:center;height:100%;font-size:2rem;}
.proj-body-r{padding:16px;}
.proj-title-r{font-family:var(--fc);font-size:1rem;font-weight:700;letter-spacing:.02em;text-transform:uppercase;color:var(--txt);margin-bottom:5px;}
.proj-desc-r{font-size:.8rem;color:var(--txt2);line-height:1.7;margin-bottom:10px;
  display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;}
.proj-link-r{display:inline-flex;align-items:center;gap:5px;font-family:var(--fc);font-size:.72rem;
  font-weight:700;letter-spacing:.08em;text-transform:uppercase;padding:4px 12px;
  border:1px solid var(--bd2);color:var(--rd);border-radius:4px;transition:.2s;}
.proj-link-r:hover{background:var(--rd);color:#fff;}

/* SERVICES */
.svc-grid-r{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px;}
.svc-card-r{background:var(--s1);border:1px solid var(--bd);border-radius:var(--r);
  padding:20px;transition:.25s;border-top:3px solid transparent;}
.svc-card-r:hover{border-top-color:var(--rd);transform:translateY(-6px) scale(1.02);box-shadow:0 18px 50px rgba(220,38,38,.12);}
@keyframes svcIn{from{opacity:0;transform:translateY(28px)}to{opacity:1;transform:none}}
.svc-card-r.reveal.vis{animation:svcIn .55s cubic-bezier(.22,1,.36,1) both;}
.svc-icon-r{font-size:1.5rem;margin-bottom:10px;}
.svc-title-r{font-family:var(--fc);font-size:.92rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:var(--txt);margin-bottom:6px;}
.svc-desc-r{font-size:.82rem;color:var(--txt2);line-height:1.7;}

/* FP */
.fp-grid-r{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:12px;}
.fp-card-r{background:var(--s1);border:1px solid var(--bd);border-radius:var(--r2);overflow:hidden;transition:.25s;}
.fp-card-r:hover{border-color:var(--bd2);transform:translateY(-4px);}
.fp-img-r{width:100%;aspect-ratio:16/9;object-fit:cover;}
.fp-body-r{padding:15px;}
.fp-title-r{font-family:var(--fc);font-size:.93rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--txt);margin-bottom:5px;}
.fp-desc-r{font-size:.8rem;color:var(--txt2);line-height:1.65;margin-bottom:10px;}
.fp-price-r{font-family:var(--fc);font-size:.82rem;font-weight:700;color:var(--rd);}

/* TÉMOIGNAGES */
.testi-grid-r{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;}
.testi-card-r{background:var(--s1);border:1px solid var(--bd);border-radius:var(--r2);
  padding:22px;transition:.25s;display:flex;flex-direction:column;gap:12px;}
.testi-card-r:hover{border-color:var(--bd2);transform:translateY(-4px);box-shadow:0 18px 44px rgba(220,38,38,.1);}
.testi-stars-r{display:flex;gap:2px;}
.testi-stars-r svg{width:13px;height:13px;fill:var(--rd);}
.testi-text-r{font-size:.88rem;color:var(--txt2);line-height:1.7;flex:1;}
.testi-media-r{position:relative;width:100%;aspect-ratio:16/10;border-radius:var(--r);overflow:hidden;cursor:default;background:var(--s2);}
.testi-media-r img{width:100%;height:100%;object-fit:cover;display:block;}
.testi-media-ph-r{width:100%;height:100%;background:linear-gradient(135deg,var(--rd3),var(--s2));}
.testi-play-r{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(15,10,10,.35);color:#fff;pointer-events:none;}
.testi-play-btn-r{pointer-events:auto;width:54px;height:54px;border-radius:50%;border:0;cursor:pointer;background:rgba(220,38,38,.92);color:#fff;display:flex;align-items:center;justify-content:center;box-shadow:0 6px 22px rgba(0,0,0,.45);transition:transform .2s,background .2s;}
.testi-play-btn-r:hover{transform:scale(1.1);background:#dc2626;}
.testi-author-r{display:flex;align-items:center;gap:10px;}
.testi-avatar-r{width:40px;height:40px;border-radius:50%;object-fit:cover;flex-shrink:0;}
.testi-avatar-ph-r{width:40px;height:40px;border-radius:50%;background:var(--rd);color:#fff;display:flex;align-items:center;justify-content:center;font-family:var(--fc);font-weight:700;font-size:.9rem;flex-shrink:0;}
.testi-name-r{font-size:.84rem;font-weight:700;color:var(--txt);}
.testi-role-r{font-size:.74rem;color:var(--txt3);}

/* FAQ */
.faq-list-r{max-width:760px;display:flex;flex-direction:column;gap:10px;}
.faq-item-r{background:var(--s1);border:1px solid var(--bd);border-radius:var(--r);overflow:hidden;transition:border-color .2s;}
.faq-item-r[open]{border-color:var(--bd2);}
.faq-q-r{cursor:pointer;list-style:none;padding:16px 20px;font-family:var(--fc);font-size:.9rem;font-weight:700;color:var(--txt);display:flex;align-items:center;justify-content:space-between;gap:14px;}
.faq-q-r::-webkit-details-marker{display:none;}
.faq-toggle-r{flex-shrink:0;width:22px;height:22px;border-radius:50%;background:var(--rd3);color:var(--rd);display:flex;align-items:center;justify-content:center;font-size:.95rem;transition:transform .25s var(--ease),background .2s,color .2s;}
.faq-item-r[open] .faq-toggle-r{transform:rotate(45deg);background:var(--rd);color:#fff;}
.faq-a-r{padding:0 20px 18px;font-size:.85rem;line-height:1.75;color:var(--txt2);}

/* MODAL VIDÉO */
.rd-video-modal{position:fixed;inset:0;z-index:3000;background:rgba(15,10,10,.94);
  display:flex;align-items:center;justify-content:center;opacity:0;visibility:hidden;transition:opacity .22s ease;}
.rd-video-modal.open{opacity:1;visibility:visible;}
.rd-video-body{width:min(90vw,900px);}
.rd-video-body iframe,.rd-video-body video{width:100%;aspect-ratio:16/9;border:none;border-radius:10px;display:block;box-shadow:0 20px 60px rgba(0,0,0,.5);}
.rd-video-close{position:absolute;top:18px;right:20px;width:42px;height:42px;border-radius:50%;border:none;cursor:pointer;
  background:rgba(255,255,255,.1);color:#fff;display:flex;align-items:center;justify-content:center;transition:background .2s;}
.rd-video-close:hover{background:rgba(220,38,38,.5);}

/* CONTACT */
.contact-band{background:var(--rd);padding:clamp(40px,7vw,72px) clamp(20px,5vw,48px);
  display:grid;grid-template-columns:1fr 1fr;gap:40px;align-items:center;}
.contact-band-left{}
.contact-band-title{font-family:var(--fc);font-size:clamp(2rem,5vw,3.5rem);font-weight:700;
  letter-spacing:-.02em;text-transform:uppercase;color:#fff;line-height:1;margin-bottom:12px;}
.contact-band-sub{font-size:.95rem;color:rgba(255,255,255,.8);line-height:1.7;max-width:400px;margin-bottom:20px;}
.btn-wh{display:inline-flex;align-items:center;gap:8px;padding:12px 24px;background:#fff;
  color:var(--rd);border-radius:4px;font-family:var(--fc);font-size:.85rem;font-weight:700;
  letter-spacing:.08em;text-transform:uppercase;transition:.25s;}
.btn-wh:hover{background:var(--rd3);transform:translateY(-2px);}
.contact-band-right{display:flex;flex-direction:column;gap:8px;}
.c-row{display:flex;align-items:center;gap:12px;background:rgba(255,255,255,.12);
  border-radius:var(--r);padding:13px 16px;transition:.2s;}
.c-row:hover{background:rgba(255,255,255,.2);}
.c-row svg{width:15px;height:15px;color:#fff;flex-shrink:0;}
.c-row-info{flex:1;}
.c-row-lbl{font-size:.6rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:rgba(255,255,255,.6);}
.c-row-val{font-size:.88rem;font-weight:600;color:#fff;}
.socials-r{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px;}
.s-btn-r{width:40px;height:40px;border-radius:var(--r);background:rgba(255,255,255,.15);
  display:flex;align-items:center;justify-content:center;transition:.2s;color:#fff;border:1px solid rgba(255,255,255,.2);}
.s-btn-r:hover{background:rgba(255,255,255,.3);transform:translateY(-2px);}
.s-btn-r svg{width:16px;height:16px;}
.footer{text-align:center;padding:16px;font-size:.7rem;color:var(--txt3);}

@keyframes fadeUp{from{opacity:0;transform:translateY(20px);}to{opacity:1;transform:translateY(0);}}
@keyframes fadeIn{from{opacity:0;}to{opacity:1;}}
.reveal{opacity:0;transform:translateY(18px);transition:opacity .65s var(--ease),transform .65s var(--ease);}
.reveal.vis{opacity:1;transform:none;}

@media(max-width:900px){
  .hero{grid-template-columns:1fr;}
  .hero-left{min-height:auto;padding-bottom:40px;}
  .hero-right{padding-top:48px;}
  .about-split{grid-template-columns:1fr;}
  .about-photo-r2{max-width:260px;margin:0 auto;}
  .why-cols{grid-template-columns:1fr;}
  .parc-cols{grid-template-columns:1fr;}
  .contact-band{grid-template-columns:1fr;}
  .section-inner{padding:0 4px;}
}
@media(max-width:768px){
  .nav-links{display:none;}.nav-burger{display:flex;}
  .proj-grid-r,.svc-grid-r,.fp-grid-r{grid-template-columns:1fr;}
  .section{padding:44px clamp(12px,4vw,24px);}
  .hero-stats-left{flex-wrap:wrap;gap:14px;}
  .lang-table{overflow-x:auto;}
}
@media(max-width:480px){
  .hero-btns{flex-direction:column;align-items:flex-start;}
  .btn-rd,.btn-outline-rd{justify-content:center;width:100%;}
  .skill-row-bar{flex-basis:100%;margin-top:4px;}
  .skills-grid-r{gap:6px;}
  .hero-name{font-size:2.2rem;}
  .sec-num{font-size:3.5rem;}
  .hero-stats-left{gap:12px;}
  .skill-row{flex-wrap:wrap;}
  .skill-row-bar{min-width:100px;}
  .footer-in{flex-direction:column;text-align:center;}
}
@media(max-width:360px){
  .nav{padding:10px 12px;}
  .section{padding:36px 12px;}
  .hero-left{padding:clamp(24px,5vw,40px) 12px 32px;}
  .hero-right{padding:36px 12px;}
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
  <a href="#contact" class="mnav-cta" onclick="closeMN()">Contact</a>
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
  <div class="hero-left">
    <div class="hero-photo-box">
      <div class="hero-photo-circle">
        <?php if ($photoPath): ?><img src="<?= htmlspecialchars($photoPath) ?>" alt="<?= $fullName ?>">
        <?php else: ?><div class="hero-photo-init"><?= $initials ?></div><?php endif; ?>
      </div>
    </div>
    <div class="hero-left-text">
      <div class="hero-eyebrow"><?= $titre ?: 'Expert Professionnel' ?></div>
      <div class="hero-name"><?= htmlspecialchars($portfolio['nom'] ?? '') ?><br><?= htmlspecialchars($portfolio['prenom'] ?? '') ?></div>
      <?php $stats=array_filter([!empty($portfolio['nb_annees'])?['v'=>(int)$portfolio['nb_annees'].'+','l'=>"Ans d'exp."]:null,!empty($portfolio['nb_projets'])?['v'=>(int)$portfolio['nb_projets'].'+','l'=>'Projets']:null,!empty($portfolio['nb_clients'])?['v'=>(int)$portfolio['nb_clients'].'+','l'=>'Clients']:null]);if($stats): ?>
      <div class="hero-stats-left"><?php foreach($stats as $s): ?><div><div class="hs-val"><?= $s['v'] ?></div><div class="hs-lbl"><?= $s['l'] ?></div></div><?php endforeach; ?></div>
      <?php endif; ?>
    </div>
  </div>
  <div class="hero-right">
    <div class="hero-right-tag"><?= $titre ?: 'Portfolio Professionnel' ?></div>
    <h2><?= $titre ? htmlspecialchars($titre) : 'Transformer chaque opportunité en résultat concret.' ?></h2>
    <?php if ($bio): ?><p class="hero-bio"><?= htmlspecialchars(mb_substr($bio,0,220)) ?><?= mb_strlen($bio)>220?'…':'' ?></p><?php endif; ?>
    <?php if ($loc): ?><div class="hero-loc-r"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg><?= $loc ?></div><?php endif; ?>
    <div class="hero-btns">
      <a href="#contact" class="btn-rd">Me contacter</a>
      <?php if (!empty($portfolio['projets'])): ?><a href="#projets" class="btn-outline-rd">Voir projets →</a><?php elseif(!empty($portfolio['services'])): ?><a href="#services" class="btn-outline-rd">Mes services →</a><?php endif; ?>
    </div>
  </div>
</section>

<!-- ABOUT -->
<?php if ($bio): ?>
<section class="section" id="about"><div class="section-inner">
  <?php if ($bio): ?>
  <div class="sec-header reveal"><div class="sec-num">01</div><div class="sec-head-text"><div class="sec-tag-r">À propos</div><div class="sec-title-r">Mon profil</div></div></div>
  <div class="about-split reveal">
    <div>
      <?php foreach(array_slice(explode("\n",trim($bio)),0,4) as $p): if(trim($p)): ?><p class="about-p"><?= htmlspecialchars(trim($p)) ?></p><?php endif; endforeach; ?>
      <div style="margin-top:18px;display:flex;gap:10px;flex-wrap:wrap;">
        <a href="#contact" class="btn-rd" style="font-size:.8rem;padding:10px 20px;">Travailler ensemble</a>
        <?php if(!empty($portfolio['experiences'])): ?><a href="#parcours" class="btn-outline-rd" style="font-size:.8rem;padding:9px 18px;">Mon parcours</a><?php endif; ?>
      </div>
    </div>
    <div class="about-photo-r2"><?php if($photoPath): ?><img src="<?= htmlspecialchars($photoPath) ?>" alt="<?= $fullName ?>"><?php else: ?><div class="about-photo-init2"><?= $initials ?></div><?php endif; ?></div>
  </div>
  <?php endif; ?>
</div></section>
<?php endif; ?>

<!-- COMPÉTENCES + LANGUES (section indépendante : suit l'ordre choisi dans le formulaire) -->
<?php if (!empty($portfolio['competences']) || !empty($portfolio['langues'])): ?>
<section class="section" id="competences"><div class="section-inner">
  <?php if (!empty($portfolio['competences'])): ?>
  <div class="reveal">
    <div class="sec-header"><div class="sec-num">02</div><div class="sec-head-text"><div class="sec-tag-r">Compétences</div><div class="sec-title-r">Mon expertise</div></div></div>
    <div class="skills-grid-r"><?php foreach($portfolio['competences'] as $c): $n=_rds($c); $nv=is_array($c) ? (int)($c['niveau'] ?? 0) : 0; if(!$n)continue; $nv = max(0,min(100,$nv)) ?: 70; ?>
    <div class="skill-row"><span class="skill-row-name"><?= htmlspecialchars($n) ?></span><div class="skill-row-bar"><div class="skill-row-fill" style="width:<?= $nv ?>%"></div></div><span class="skill-row-tag"><?= $nv ?>%</span></div>
    <?php endforeach; ?></div>
  </div>
  <?php endif; ?>

  <?php if (!empty($portfolio['langues'])): ?>
  <div style="margin-top:<?= !empty($portfolio['competences']) ? 'clamp(36px,5vw,56px)' : '0' ?>" class="reveal">
    <div class="sec-header"><div class="sec-num" style="font-size:3.5rem">03</div><div class="sec-head-text"><div class="sec-tag-r">Langues parlées</div><div class="sec-title-r">Rayonnement international</div></div></div>
    <div class="lang-table">
      <?php $le=['fr'=>'🇫🇷','en'=>'🇬🇧','es'=>'🇪🇸','ar'=>'🇸🇦','pt'=>'🇧🇷','de'=>'🇩🇪','it'=>'🇮🇹','zh'=>'🇨🇳','sw'=>'🌍','yo'=>'🌍','ha'=>'🌍','wo'=>'🌍'];$lf=['🌐','🗣️','💬','🌍'];$fi=0;
      foreach($portfolio['langues'] as $l): $n=_rdn($l);$nv=_rdl($l);if(!$n)continue;$lk=strtolower(substr($n,0,2));$flag=$le[$lk]??$lf[$fi%count($lf)]; ?>
      <div class="lang-tr"><span class="lang-flag-r"><?= $flag ?></span><span class="lang-name-rr"><?= htmlspecialchars($n) ?></span><?php if($nv): ?><span class="lang-badge-r"><?= htmlspecialchars($nv) ?></span><?php endif; ?></div>
      <?php $fi++;endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div></section>
<?php endif; ?>

<?php if (!empty($portfolio['pourquoi_moi'])): ?>
<section class="section alt" id="why"><div class="section-inner">
  <div class="sec-header reveal"><div class="sec-num">04</div><div class="sec-head-text"><div class="sec-tag-r">Pourquoi moi</div><div class="sec-title-r">Ma différence</div><p class="sec-sub-r">Les raisons concrètes de me choisir comme partenaire.</p></div></div>
  <div class="why-cols"><?php $wi=1;foreach($portfolio['pourquoi_moi'] as $item):if(empty($item['titre']))continue; ?>
  <div class="why-card-r reveal"><div class="why-card-n">0<?= $wi ?></div><div class="why-card-t"><?= htmlspecialchars($item['titre']) ?></div><?php if(!empty($item['description'])): ?><div class="why-card-d"><?= nl2br(htmlspecialchars($item['description'])) ?></div><?php endif; ?></div>
  <?php $wi++;endforeach; ?></div>
  <div style="text-align:center;margin-top:28px" class="reveal"><a href="#contact" class="btn-rd">Démarrons ensemble</a></div>
</div></section>
<?php endif; ?>

<?php if (!empty($portfolio['formations'])||!empty($portfolio['experiences'])): ?>
<section class="section" id="parcours"><div class="section-inner">
  <div class="sec-header reveal"><div class="sec-num">05</div><div class="sec-head-text"><div class="sec-tag-r">Parcours</div><div class="sec-title-r">Mon historique</div></div></div>
  <div class="parc-cols">
    <?php if (!empty($portfolio['experiences'])): ?><div class="reveal"><div class="parc-head"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/></svg>Expériences</div>
    <?php foreach($portfolio['experiences'] as $e):if(empty($e['lieu']))continue; ?>
    <div class="parc-item"><div class="parc-card"><?php if(!empty($e['duree'])): ?><div class="parc-period"><?= htmlspecialchars($e['duree']) ?></div><?php endif; ?><div class="parc-place"><?= htmlspecialchars($e['lieu']) ?></div><?php if(!empty($e['description'])): ?><div class="parc-role"><?= nl2br(htmlspecialchars($e['description'])) ?></div><?php endif; ?><?php if(!empty($e['attestation'])): ?><div class="parc-attest">Attestation : <?= htmlspecialchars($e['attestation']) ?></div><?php endif; ?><?php if(!empty($e['attestation_image'])): ?><div class="parc-media"><a href="/<?= htmlspecialchars($e['attestation_image']) ?>" target="_blank" rel="noopener"><img src="/<?= htmlspecialchars($e['attestation_image']) ?>" alt="Attestation" loading="lazy"></a></div><?php endif; ?></div></div>
    <?php endforeach; ?></div><?php endif; ?>
    <?php if (!empty($portfolio['formations'])): ?><div class="reveal"><div class="parc-head"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>Formations</div>
    <?php foreach($portfolio['formations'] as $f):if(empty($f['filiere']))continue; ?>
    <div class="parc-item" style="border-left-color:#fee2e2"><div class="parc-card"><?php if(!empty($f['annee'])): ?><div class="parc-period"><?= htmlspecialchars($f['annee']) ?></div><?php endif; ?><div class="parc-place"><?= htmlspecialchars($f['filiere']) ?></div><?php if(!empty($f['ecole'])): ?><div class="parc-role"><?= htmlspecialchars($f['ecole']) ?><?php if(!empty($f['diplome'])): ?> — <?= htmlspecialchars($f['diplome']) ?><?php endif; ?></div><?php endif; ?><?php if(!empty($f['diplome_image'])): ?><div class="parc-media"><a href="/<?= htmlspecialchars($f['diplome_image']) ?>" target="_blank" rel="noopener"><img src="/<?= htmlspecialchars($f['diplome_image']) ?>" alt="Diplôme" loading="lazy"></a></div><?php endif; ?></div></div>
    <?php endforeach; ?></div><?php endif; ?>
  </div>
</div></section>
<?php endif; ?>

<?php if (!empty($portfolio['projets'])): ?>
<section class="section alt" id="projets"><div class="section-inner">
  <div class="sec-header reveal"><div class="sec-num">06</div><div class="sec-head-text"><div class="sec-tag-r">Réalisations</div><div class="sec-title-r">Mes projets</div></div></div>
  <div class="proj-grid-r"><?php foreach($portfolio['projets'] as $p):if(empty($p['titre'])&&empty($p['photos'])&&empty($p['lien_video'])&&empty($p['video_path'])&&empty($p['lien_projet']))continue;$p['titre']=$p['titre']??'';$pVidUrl=trim($p['lien_video']??'')?:(!empty($p['video_path'])?'/'.ltrim($p['video_path'],'/'):''); ?>
  <?php $__ytm=[];$pVidThumb=$pVidUrl&&preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/shorts\/)([\w-]+)/',$pVidUrl,$__ytm)?'https://img.youtube.com/vi/'.$__ytm[1].'/hqdefault.jpg':''; ?>
  <div class="proj-card-r reveal"><div class="proj-img-r"><?php if(!empty($p['photos'])): ?><img src="/<?= htmlspecialchars($p['photos'][0]) ?>" alt="<?= htmlspecialchars($p['titre']) ?>" loading="lazy"><?php elseif($pVidUrl): ?><a href="<?= htmlspecialchars($pVidUrl) ?>" target="_blank" rel="noopener" style="display:flex;align-items:center;justify-content:center;width:100%;height:100%;background:#111<?= $pVidThumb ? ";background-image:url('".htmlspecialchars($pVidThumb,ENT_QUOTES)."');background-size:cover;background-position:center" : '' ?>" aria-label="Lire la vidéo"><svg width="44" height="44" viewBox="0 0 24 24" fill="#fff"><circle cx="12" cy="12" r="11" fill="rgba(0,0,0,.45)"/><polygon points="10 8 16 12 10 16 10 8"/></svg></a><?php else: ?><div class="proj-no-img-r">🔴</div><?php endif; ?></div>
  <div class="proj-body-r"><?php if(!empty($p['titre'])): ?><div class="proj-title-r"><?= htmlspecialchars($p['titre']) ?></div><?php endif; ?><?php if(!empty($p['description'])): ?><div class="proj-desc-r"><?= htmlspecialchars($p['description']) ?></div><?php endif; ?>
  <div style="display:flex;gap:6px;flex-wrap:wrap;"><?php if(!empty($p['lien_projet'])): ?><a href="<?= htmlspecialchars($p['lien_projet']) ?>" target="_blank" rel="noopener" class="proj-link-r">Voir →</a><?php endif; ?><?php if($pVidUrl): ?><a href="<?= htmlspecialchars($pVidUrl) ?>" target="_blank" rel="noopener" class="proj-link-r">▶ Vidéo</a><?php endif; ?></div></div></div>
  <?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<?php if (!empty($portfolio['services'])): ?>
<section class="section" id="services"><div class="section-inner">
  <div class="sec-header reveal"><div class="sec-num">07</div><div class="sec-head-text"><div class="sec-tag-r">Services</div><div class="sec-title-r">Ce que je fais</div></div></div>
  <div class="svc-grid-r"><?php $si=0;foreach($portfolio['services'] as $s):if(empty($s['titre']))continue; ?>
  <div class="svc-card-r reveal">
  <div class="svc-num-r"><?= str_pad($si+1,2,'0',STR_PAD_LEFT) ?></div><div class="svc-title-r"><?= htmlspecialchars($s['titre']) ?></div><?php if(!empty($s['description'])): ?><div class="svc-desc-r"><?= nl2br(htmlspecialchars($s['description'])) ?></div><?php endif; ?><?php if(!empty($s['prix'])): ?><div style="margin-top:8px;font-family:var(--fc);font-size:.78rem;font-weight:700;color:var(--rd)"><?= htmlspecialchars($s['prix']) ?></div><?php endif; ?></div>
  <?php $si++;endforeach; ?></div>
  <div style="text-align:center;margin-top:24px" class="reveal"><a href="#contact" class="btn-rd">Demander un devis</a></div>
</div></section>
<?php endif; ?>

<?php if (!empty($portfolio['formations_proposees'])): ?>
<section class="section alt" id="formations"><div class="section-inner">
  <div class="sec-header reveal"><div class="sec-num">08</div><div class="sec-head-text"><div class="sec-tag-r">Formations</div><div class="sec-title-r">Apprenez avec moi</div></div></div>
  <div class="fp-grid-r"><?php foreach($portfolio['formations_proposees'] as $fp):if(empty($fp['titre']))continue; ?>
  <?php
    $fpImg = !empty($fp['image_path']) ? '/'.ltrim($fp['image_path'],'/')
           : (!empty($fp['image_data']) ? (strpos($fp['image_data'],'uploads/')===0 ? '/'.ltrim($fp['image_data'],'/') : (str_starts_with($fp['image_data'],'data:')||str_starts_with($fp['image_data'],'http') ? $fp['image_data'] : '')) : '');
  ?>
  <div class="fp-card-r reveal"><?php if($fpImg): ?><img class="fp-img-r" src="<?= htmlspecialchars($fpImg) ?>" alt="<?= htmlspecialchars($fp['titre']) ?>"><?php endif; ?>
  <div class="fp-body-r"><div class="fp-title-r"><?= htmlspecialchars($fp['titre']) ?></div><?php if(!empty($fp['description'])): ?><div class="fp-desc-r"><?= nl2br(htmlspecialchars($fp['description'])) ?></div><?php endif; ?><?php if(!empty($fp['prix'])): ?><div class="fp-price-r">💰 <?= htmlspecialchars($fp['prix']) ?></div><?php endif; ?><?php if(!empty($fp['lien_inscription'])): ?><a href="<?= htmlspecialchars($fp['lien_inscription']) ?>" target="_blank" rel="noopener" class="btn-rd" style="font-size:.76rem;padding:8px 16px;display:inline-flex;margin-top:8px;">S'inscrire</a><?php endif; ?></div></div>
  <?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<?php if (!empty($portfolio['temoignages'])): ?>
<section class="section" id="temoignages"><div class="section-inner">
  <div class="sec-header reveal"><div class="sec-num">09</div><div class="sec-head-text"><div class="sec-tag-r">Avis clients</div><div class="sec-title-r">Ce qu'ils en disent</div></div></div>
  <div class="testi-grid-r">
    <?php foreach($portfolio['temoignages'] as $t):
      if(empty($t['nom']) && empty($t['texte'])) continue;
      $tNote  = (int)($t['note'] ?? 5);
      $tNom   = htmlspecialchars($t['nom'] ?? '');
      $tPoste = htmlspecialchars($t['poste'] ?? '');
      $tTexte = htmlspecialchars($t['texte'] ?? '');
      $tInit  = $tNom ? strtoupper($tNom[0]) : 'C';
      $tPhotoRaw = $t['photo'] ?? ($t['photo_path'] ?? '');
      $tPhoto = $tPhotoRaw !== '' ? (strpos($tPhotoRaw,'uploads/')===0 ? '/'.ltrim($tPhotoRaw,'/') : $tPhotoRaw) : '';
      $tVid = '';
      if(!empty($t['video_path'])) $tVid = '/'.ltrim($t['video_path'],'/');
      elseif(!empty($t['lien_video'])) $tVid = trim($t['lien_video']);
    ?>
    <div class="testi-card-r reveal">
      <div class="testi-stars-r"><?php for($s=0;$s<5;$s++): ?><svg viewBox="0 0 24 24" style="<?= $s>=$tNote?'opacity:.2':'' ?>"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87L18.18 21 12 17.77 5.82 21 7 14.14l-5-4.87 6.91-1.01L12 2z"/></svg><?php endfor; ?></div>
      <?php if($tTexte): ?><div class="testi-text-r">« <?= nl2br($tTexte) ?> »</div><?php endif; ?>
      <?php if($tVid): ?>
      <div class="testi-media-r">
        <?php if($tPhoto): ?><img src="<?= htmlspecialchars($tPhoto) ?>" alt="<?= $tNom ?>">
        <?php else: ?><div class="testi-media-ph-r"></div><?php endif; ?>
        <div class="testi-play-r"><button type="button" class="testi-play-btn-r" aria-label="Voir la vidéo" onclick="rougeOpenVideo('<?= htmlspecialchars($tVid, ENT_QUOTES) ?>')"><svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18"><polygon points="5 3 19 12 5 21 5 3"/></svg></button></div>
      </div>
      <?php endif; ?>
      <div class="testi-author-r">
        <?php if(!$tVid): ?>
          <?php if($tPhoto): ?><img class="testi-avatar-r" src="<?= htmlspecialchars($tPhoto) ?>" alt="<?= $tNom ?>">
          <?php else: ?><div class="testi-avatar-ph-r"><?= $tInit ?></div><?php endif; ?>
        <?php endif; ?>
        <div>
          <div class="testi-name-r"><?= $tNom ?></div>
          <?php if($tPoste): ?><div class="testi-role-r"><?= $tPoste ?></div><?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<?php if (!empty($portfolio['faq'])): ?>
<section class="section alt" id="faq"><div class="section-inner">
  <div class="sec-header reveal"><div class="sec-num">10</div><div class="sec-head-text"><div class="sec-tag-r">FAQ</div><div class="sec-title-r">Questions fréquentes</div></div></div>
  <div class="faq-list-r">
    <?php foreach($portfolio['faq'] as $fq): if(empty($fq['question'])) continue; ?>
    <details class="faq-item-r reveal">
      <summary class="faq-q-r"><?= htmlspecialchars($fq['question']) ?><span class="faq-toggle-r">+</span></summary>
      <?php if(!empty($fq['reponse'])): ?><div class="faq-a-r"><?= nl2br(htmlspecialchars($fq['reponse'])) ?></div><?php endif; ?>
    </details>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<div class="contact-band" id="contact">
  <div class="contact-band-left reveal">
    <div class="contact-band-title">Prêt à<br>collaborer ?</div>
    <p class="contact-band-sub">Chaque grand projet commence par un premier pas. Faites-le maintenant — je suis disponible.</p>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <?php if($portfolio['whatsapp']): $wc=preg_replace('/\D/','',$portfolio['whatsapp']); ?><a href="https://wa.me/<?= $wc ?>" target="_blank" rel="noopener" class="btn-wh">WhatsApp</a><?php endif; ?>
      <?php if($portfolio['email']): ?><a href="mailto:<?= htmlspecialchars($portfolio['email']) ?>" class="btn-wh">Email</a><?php endif; ?>
    </div>
  </div>
  <div class="contact-band-right reveal">
    <?php if($portfolio['telephone']): ?><a class="c-row" href="tel:<?= htmlspecialchars($portfolio['telephone']) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81 19.79 19.79 0 01.01 1.18 2 2 0 012 0h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 7.91a16 16 0 006.72 6.72l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg><div class="c-row-info"><div class="c-row-lbl">Téléphone</div><div class="c-row-val"><?= htmlspecialchars($portfolio['telephone']) ?></div></div></a><?php endif; ?>
    <?php if($portfolio['email']): ?><a class="c-row" href="mailto:<?= htmlspecialchars($portfolio['email']) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg><div class="c-row-info"><div class="c-row-lbl">Email</div><div class="c-row-val"><?= htmlspecialchars($portfolio['email']) ?></div></div></a><?php endif; ?>
    <?php if($portfolio['facebook']||$portfolio['instagram']||$portfolio['linkedin']): ?>
    <div class="socials-r">
      <?php if($portfolio['facebook']): $u=str_starts_with($portfolio['facebook'],'http')?$portfolio['facebook']:'https://'.$portfolio['facebook']; ?><a class="s-btn-r" href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg></a><?php endif; ?>
      <?php if($portfolio['instagram']): $u=str_starts_with($portfolio['instagram'],'http')?$portfolio['instagram']:'https://instagram.com/'.ltrim($portfolio['instagram'],'@'); ?><a class="s-btn-r" href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a><?php endif; ?>
      <?php if($portfolio['linkedin']): $u=str_starts_with($portfolio['linkedin'],'http')?$portfolio['linkedin']:'https://'.$portfolio['linkedin']; ?><a class="s-btn-r" href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg></a><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
<footer class="footer">Propulsé par <strong style="color:var(--rd)"><?= htmlspecialchars(defined('APP_NAME') ? (string) APP_NAME : 'PortfolioHub') ?></strong></footer>

<!-- MODAL VIDÉO (témoignages) -->
<div class="rd-video-modal" id="rdVideoModal" onclick="if(event.target===this)rougeCloseVideo()">
  <button type="button" class="rd-video-close" onclick="rougeCloseVideo()" aria-label="Fermer">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
  </button>
  <div class="rd-video-body" id="rdVideoBody"></div>
</div>

<script>
window.addEventListener('scroll',()=>{const p=document.getElementById('pbar');const h=document.documentElement.scrollHeight-window.innerHeight;p.style.width=(h>0?window.scrollY/h*100:0)+'%';});
function toggleMN(){document.getElementById('mnav').classList.toggle('open');document.getElementById('burger').classList.toggle('open');document.body.style.overflow=document.getElementById('mnav').classList.contains('open')?'hidden':'';}
function closeMN(){document.getElementById('mnav').classList.remove('open');document.getElementById('burger').classList.remove('open');document.body.style.overflow='';}
const ro=new IntersectionObserver(e=>{e.forEach(en=>{if(en.isIntersecting){en.target.classList.add('vis');ro.unobserve(en.target);}});},{threshold:.1,rootMargin:'0px 0px -30px 0px'});
document.querySelectorAll('.reveal').forEach(el=>ro.observe(el));
document.querySelectorAll('a[href^="#"]').forEach(a=>{a.addEventListener('click',e=>{const t=document.querySelector(a.getAttribute('href'));if(t){e.preventDefault();t.scrollIntoView({behavior:'smooth',block:'start'});}});});

/* Vidéo des témoignages (YouTube / Vimeo / fichier uploadé) */
function rougeToEmbed(u){
  const yt=u.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/shorts\/)([\w-]+)/);
  if(yt) return 'https://www.youtube.com/embed/'+yt[1]+'?autoplay=1&rel=0';
  const vm=u.match(/vimeo\.com\/(\d+)/);
  if(vm) return 'https://player.vimeo.com/video/'+vm[1]+'?autoplay=1';
  return null;
}
function rougeOpenVideo(url){
  if(!url) return;
  const body=document.getElementById('rdVideoBody');
  const embed=rougeToEmbed(url);
  body.innerHTML = embed
    ? `<iframe src="${embed}" allow="autoplay; fullscreen" allowfullscreen></iframe>`
    : `<video src="${url}" controls autoplay></video>`;
  document.getElementById('rdVideoModal').classList.add('open');
  document.body.style.overflow='hidden';
}
function rougeCloseVideo(){
  document.getElementById('rdVideoModal').classList.remove('open');
  document.getElementById('rdVideoBody').innerHTML='';
  document.body.style.overflow='';
}
document.addEventListener('keydown',e=>{if(e.key==='Escape')rougeCloseVideo();});
</script>
<?php require app_path('Support/Legacy/testi_zoom.php'); ?>
<?php require app_path('Support/Legacy/project_photo_zoom.php'); ?>
</body></html>
