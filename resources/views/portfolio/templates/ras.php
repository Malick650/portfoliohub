<?php
/**
 * Template : ras — "Obsidian Ultra" Edition v2
 * Portfolio premium dark — Full-width · Modal System · Active Nav · Ultra-Responsive
 */
if (!isset($portfolio)) { http_response_code(400); exit('Données portfolio manquantes.'); }

$fullName = htmlspecialchars(trim(($portfolio['nom'] ?? '') . ' ' . ($portfolio['prenom'] ?? '')));
$titre    = htmlspecialchars($portfolio['titre']    ?? '');
$bio      = htmlspecialchars($portfolio['bio']      ?? '');
$loc      = htmlspecialchars($portfolio['localisation'] ?? '');

foreach (['competences','langues','pourquoi_moi','formations','experiences','projets','services','formations_proposees','temoignages','faq'] as $f) {
    if (isset($portfolio[$f]) && is_string($portfolio[$f])) $portfolio[$f] = json_decode($portfolio[$f], true) ?: [];
    if (!isset($portfolio[$f]) || !is_array($portfolio[$f])) $portfolio[$f] = [];
}
require_once app_path('Support/Legacy/portfolio_clean.php');
pf_clean_blank_sections($portfolio); // retire les lignes vides : une section sans contenu ne s'affiche pas
$initials = strtoupper(substr($portfolio['nom'] ?? 'P', 0, 1) . substr($portfolio['prenom'] ?? '', 0, 1));
function _rn($l){ return is_array($l) ? ($l['nom'] ?? '') : (string)$l; }
function _rs($c){ return is_array($c) ? ($c['nom'] ?? '') : (string)$c; }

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
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600;9..40,700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
:root{
  --bg:#0a0a0f;--s1:#111118;--s2:#18181f;--s3:#1f1f28;
  --acc:#7c6af7;--acc2:#a78bfa;--acc3:#c4b5fd;
  --em:var(--acc2);--em2:var(--acc3);
  --gr:var(--acc);--gr2:var(--acc2);
  --txt:#f1f0f8;--txt2:#a09fc0;--txt3:#5a5870;
  --bd:rgba(124,106,247,.14);--bd2:rgba(124,106,247,.3);
  --r:10px;--r2:16px;--r3:24px;
  --ease:cubic-bezier(.16,1,.3,1);
  --ff:'DM Sans',sans-serif;
  --fd:'Instrument Serif',Georgia,serif;
  --fm:'JetBrains Mono',monospace;
}
html{scroll-behavior:smooth;-webkit-tap-highlight-color:transparent;}
body{font-family:var(--ff);background:var(--bg);color:var(--txt);overflow-x:hidden;line-height:1.6;font-weight:500}
a{color:inherit;text-decoration:none;}
img{max-width:100%;display:block;}
button{font-family:var(--ff);cursor:pointer;}
::selection{background:rgba(124,106,247,.35);}
::-webkit-scrollbar{width:3px;}
::-webkit-scrollbar-thumb{background:linear-gradient(var(--acc),var(--em));border-radius:3px;}

/* ── PROGRESS BAR ── */
#pbar{position:fixed;top:0;left:0;height:2px;background:linear-gradient(90deg,var(--acc),var(--em),var(--gr));z-index:9999;width:0;transition:width .08s linear;}

/* ══ NAV ══ */
.nav{
  position:fixed;top:14px;left:50%;transform:translateX(-50%);z-index:500;
  background:rgba(10,10,15,.82);backdrop-filter:blur(24px);-webkit-backdrop-filter:blur(24px);
  border:1px solid var(--bd);border-radius:60px;
  padding:8px 8px 8px 22px;
  display:flex;align-items:center;gap:4px;
  transition:all .4s var(--ease);max-width:calc(100vw - 24px);
  box-shadow:0 8px 40px rgba(0,0,0,.45);
}
.nav.scrolled{
  top:0;left:0;right:0;transform:none;border-radius:0;max-width:100%;
  border-left:none;border-right:none;border-top:none;padding:12px 24px;
  background:rgba(10,10,15,.97);
}
.nav-logo{font-family:var(--fd);font-size:.92rem;font-weight:700;color:var(--txt);white-space:nowrap;margin-right:4px;max-width:34vw;overflow:hidden;text-overflow:ellipsis;flex-shrink:1;min-width:0;}
.nav-logo span{color:var(--acc2);}
.nav-links{display:flex;gap:2px;align-items:center;margin-left:auto;}
.nav.nav-compact .nav-links{display:none;}
.nav.nav-compact .nav-burger{display:flex;margin-left:auto;}
.nav-links a{
  font-size:.7rem;font-weight:600;letter-spacing:.06em;text-transform:uppercase;
  color:var(--txt3);padding:7px 12px;border-radius:30px;transition:.2s;position:relative;
}
.nav-links a:hover{color:var(--txt2);background:rgba(124,106,247,.08);}
.nav-links a.active{color:var(--acc2);background:rgba(124,106,247,.12);}
.nav-links a.active::after{
  content:'';position:absolute;bottom:3px;left:50%;transform:translateX(-50%);
  width:14px;height:2px;background:var(--acc2);border-radius:2px;
}
.nav-cta{
  background:linear-gradient(135deg,var(--acc),var(--acc2))!important;
  color:#fff!important;font-weight:700!important;padding:9px 20px!important;
  border-radius:30px!important;letter-spacing:.04em!important;
  box-shadow:0 4px 16px rgba(124,106,247,.35);
  transition:all .25s var(--ease)!important;
}
.nav-cta:hover{transform:translateY(-1px)!important;box-shadow:0 8px 28px rgba(124,106,247,.5)!important;}
.nav-burger{
  display:none;flex-direction:column;gap:5px;cursor:pointer;
  padding:8px;border-radius:50%;background:rgba(124,106,247,.1);
  border:1px solid var(--bd);margin-left:8px;
}
.nav-burger span{width:18px;height:1.5px;background:var(--txt2);transition:.3s;display:block;border-radius:2px;}
.nav-burger.open span:nth-child(1){transform:rotate(45deg) translate(4.5px,4.5px);}
.nav-burger.open span:nth-child(2){opacity:0;}
.nav-burger.open span:nth-child(3){transform:rotate(-45deg) translate(4.5px,-4.5px);}

.mnav{
  display:none;position:fixed;inset:0;background:rgba(10,10,15,.97);
  backdrop-filter:blur(24px);z-index:490;
  flex-direction:column;align-items:center;justify-content:center;gap:6px;padding:80px 24px 48px;
}
.mnav.open{display:flex;animation:fadeIn .25s ease;}
.mnav a{font-family:var(--fd);font-size:clamp(2rem,9vw,3.2rem);color:var(--txt3);transition:.2s;padding:8px 0;}
.mnav a:hover,.mnav a.active{color:var(--acc2);}
.mnav-cta{
  margin-top:16px;background:linear-gradient(135deg,var(--acc),var(--acc2))!important;
  color:#fff!important;font-style:normal!important;font-family:var(--ff)!important;
  font-size:.9rem!important;font-weight:700!important;
  padding:14px 40px!important;border-radius:50px!important;letter-spacing:.08em;text-transform:uppercase;
}

/* ══ HERO — 2 colonnes : texte à gauche, photo encadrée à droite ══ */
.hero{
  width:100%;min-height:100svh;
  display:flex;flex-direction:column;align-items:center;justify-content:center;
  position:relative;overflow:hidden;
  isolation:isolate;
}
.hero-bg{position:absolute;inset:0;pointer-events:none;z-index:-1;}
.hero-bg-grid{
  position:absolute;inset:0;
  background-image:linear-gradient(rgba(255,255,255,.025) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.025) 1px,transparent 1px);
  background-size:64px 64px;
  -webkit-mask-image:radial-gradient(ellipse 75% 60% at 50% 0%,black 20%,transparent 80%);
  mask-image:radial-gradient(ellipse 75% 60% at 50% 0%,black 20%,transparent 80%);
}

.hero-inner{
  position:relative;z-index:3;width:100%;max-width:1280px;margin:0 auto;
  padding:clamp(120px,14vh,160px) clamp(24px,6vw,64px) clamp(40px,6vh,64px);
  display:grid;grid-template-columns:1.15fr .85fr;gap:clamp(40px,6vw,90px);align-items:center;
}

.hero-content-col{text-align:left;}
.hero-badge{
  display:inline-flex;align-items:center;gap:8px;
  background:rgba(124,106,247,.14);border:1px solid rgba(124,106,247,.35);
  backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);
  padding:6px 16px;border-radius:30px;margin-bottom:22px;
  font-size:.68rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--gr2);
  width:fit-content;opacity:0;animation:fadeUp .7s var(--ease) .1s forwards;
}
.hero-badge-dot{width:6px;height:6px;border-radius:50%;background:var(--gr2);flex-shrink:0;animation:blink 2.2s infinite;}
@keyframes blink{0%,100%{opacity:1;box-shadow:0 0 0 0 rgba(167,139,250,.4);}50%{opacity:.5;box-shadow:0 0 0 5px rgba(167,139,250,0);}}
.hero-label{
  font-size:.72rem;font-weight:700;letter-spacing:.2em;text-transform:uppercase;
  color:var(--acc2);margin-bottom:18px;
  display:flex;align-items:center;justify-content:flex-start;gap:12px;
  opacity:0;animation:fadeUp .7s var(--ease) .22s forwards;
}
.hero-label::before{content:'';width:30px;height:1px;background:var(--acc2);opacity:.5;}
.hero-name{
  font-family:var(--fd);font-size:clamp(2.6rem,5.4vw,4.4rem);
  font-weight:700;line-height:1.04;letter-spacing:-.04em;color:var(--txt);margin-bottom:18px;
  opacity:0;animation:fadeUp .8s var(--ease) .32s forwards;
}
.hero-name-last{color:var(--acc2);display:inline-block;margin-left:.32em;}
.hero-bio{
  font-size:clamp(.92rem,1.3vw,1.04rem);color:var(--txt2);
  line-height:1.9;max-width:520px;margin:0 0 26px;
  opacity:0;animation:fadeUp .8s var(--ease) .42s forwards;
}
.hero-loc{
  display:inline-flex;align-items:center;justify-content:flex-start;gap:7px;
  font-size:.78rem;color:rgba(196,181,253,.9);margin-bottom:28px;font-weight:600;
  opacity:0;animation:fadeIn .8s ease .48s forwards;
}
.hero-btns{
  display:flex;flex-wrap:wrap;justify-content:flex-start;align-items:center;gap:12px;width:100%;
  opacity:0;animation:fadeUp .8s var(--ease) .56s forwards;
}
.btn-primary{
  display:inline-flex;align-items:center;gap:9px;
  background:linear-gradient(135deg,var(--acc),var(--acc2));color:#fff;
  padding:14px 30px;border-radius:50px;
  font-size:.82rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;
  transition:all .3s var(--ease);box-shadow:0 8px 30px rgba(124,106,247,.45);border:none;
}
.btn-primary:hover{transform:translateY(-3px);box-shadow:0 16px 48px rgba(124,106,247,.6);}
.btn-ghost{
  display:inline-flex;align-items:center;gap:9px;
  border:1.5px solid var(--bd2);color:var(--txt);padding:13px 28px;border-radius:50px;
  font-size:.82rem;font-weight:600;letter-spacing:.06em;text-transform:uppercase;
  transition:all .3s var(--ease);background:rgba(255,255,255,.03);cursor:pointer;
}
.btn-ghost:hover{border-color:var(--acc2);background:rgba(124,106,247,.14);transform:translateY(-3px);}

/* ── Colonne photo : cadre + badges "bordures" (années / clients / projets) ── */
.hero-photo-col{
  position:relative;width:100%;max-width:400px;margin:0 auto;
  opacity:0;animation:fadeUp .9s var(--ease) .3s forwards;
}
.hero-photo-frame{
  position:relative;border-radius:var(--r3);overflow:hidden;aspect-ratio:4/5;
  background:linear-gradient(135deg,var(--s2),var(--s3));
  box-shadow:0 30px 70px rgba(0,0,0,.55),0 0 0 1px var(--bd);
}
.hero-photo-frame img{width:100%;height:100%;object-fit:cover;object-position:top;display:block;cursor:pointer;transition:transform .8s var(--ease);}
.hero-photo-frame:hover img{transform:scale(1.045);}
.hero-photo-grad{position:absolute;inset:0;pointer-events:none;background:linear-gradient(180deg,transparent 55%,rgba(10,10,15,.55) 100%);}
.hero-photo-ph{
  width:100%;aspect-ratio:4/5;border-radius:var(--r3);
  display:flex;align-items:center;justify-content:center;
  background:linear-gradient(135deg,var(--s2),var(--s3));border:1px solid var(--bd);
}
.hero-photo-ph svg{width:22%;height:22%;stroke:var(--acc2);}
.hero-pbadge{
  position:absolute;z-index:4;display:flex;align-items:center;gap:10px;
  background:rgba(10,10,15,.88);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);
  border:1px solid var(--bd2);border-radius:var(--r2);padding:12px 16px;
  box-shadow:0 14px 36px rgba(0,0,0,.4);animation:floatBob 4.5s ease-in-out infinite;
}
.hero-pbadge strong{font-family:var(--fd);font-size:1.5rem;font-weight:700;color:var(--em);line-height:1;display:block;}
.hero-pbadge span{font-size:.6rem;color:var(--txt2);letter-spacing:.05em;text-transform:uppercase;line-height:1.25;}
.hero-pbadge-exp{top:22px;left:-20px;animation-delay:0s;}
.hero-pbadge-clients{
  bottom:22px;left:-20px;animation-delay:.6s;
  background:linear-gradient(135deg,rgba(124,106,247,.94),rgba(167,139,250,.9));border-color:transparent;
}
.hero-pbadge-clients strong,.hero-pbadge-clients span{color:#fff;}
.hero-pbadge-projets{top:50%;right:-20px;transform:translateY(-50%);animation-delay:1.1s;}
.scroll-cue{
  position:relative;margin-top:clamp(28px,4vh,40px);margin-bottom:clamp(20px,3vh,32px);
  display:flex;flex-direction:column;align-items:center;gap:8px;z-index:3;
  opacity:0;animation:fadeIn 1s ease 1.6s forwards;
}
.scroll-cue-txt{font-size:.6rem;letter-spacing:.2em;text-transform:uppercase;color:rgba(255,255,255,.6);text-shadow:0 2px 8px rgba(0,0,0,.6);}
.scroll-cue-line{width:1px;height:44px;background:linear-gradient(to bottom,var(--acc2),transparent);}
@keyframes floatBob{0%,100%{transform:translateY(0);}50%{transform:translateY(-10px);}}

/* ══ SECTIONS ══ */
.section{padding:clamp(70px,10vw,110px) clamp(20px,5vw,64px);width:100%;}
.section-inner{max-width:1440px;margin:0 auto;}
.alt-bg{background:var(--s1);}
.section-label{display:flex;align-items:center;gap:14px;margin-bottom:40px;}
.section-tag{
  font-size:.64rem;font-weight:700;letter-spacing:.18em;text-transform:uppercase;
  color:var(--acc2);padding:5px 14px;border:1px solid var(--bd2);
  border-radius:20px;background:rgba(124,106,247,.07);white-space:nowrap;
}
.section-line{flex:1;height:1px;background:linear-gradient(to right,var(--bd2),transparent);}
.s-title{
  font-family:var(--fd);font-size:clamp(2.2rem,5vw,3.5rem);
  font-weight:700;color:var(--txt);line-height:1.05;letter-spacing:-.03em;margin-bottom:16px;
}
.s-title em{color:var(--acc2);}
.s-sub{font-size:.97rem;color:var(--txt2);line-height:1.8;max-width:620px;margin-bottom:40px;}
.reveal{opacity:0;transform:translateY(28px);transition:opacity .75s var(--ease),transform .75s var(--ease);}
.reveal.vis{opacity:1;transform:none;}
.rd1{transition-delay:.1s;}.rd2{transition-delay:.2s;}.rd3{transition-delay:.3s;}

/* ══ ABOUT ══ */
.about-grid{display:grid;grid-template-columns:280px 1fr;gap:clamp(40px,6vw,80px);align-items:start;}
.about-photo-sticky{position:sticky;top:100px;}
.about-photo-frame{
  border-radius:var(--r3);overflow:hidden;aspect-ratio:3/4;
  background:var(--s2);position:relative;
  box-shadow:0 24px 64px rgba(0,0,0,.5),0 0 0 1px var(--bd);
}
.about-photo-frame img{width:100%;height:100%;object-fit:cover;object-position:top;transition:transform .7s var(--ease);}
.about-photo-frame:hover img{transform:scale(1.05);}
.about-photo-grad{position:absolute;inset:0;background:linear-gradient(180deg,transparent 50%,rgba(10,10,15,.95) 100%);}
.about-exp-box{
  position:absolute;bottom:16px;left:16px;
  display:flex;align-items:center;gap:10px;
  background:rgba(10,10,15,.88);backdrop-filter:blur(12px);
  border:1px solid var(--bd2);border-radius:var(--r);padding:10px 14px;
}
.about-exp-box strong{font-family:var(--fd);font-size:1.6rem;font-weight:700;color:var(--em);line-height:1;}
.about-exp-box span{font-size:.66rem;color:var(--txt2);line-height:1.3;max-width:56px;}
.about-initials{
  aspect-ratio:3/4;border-radius:var(--r3);background:var(--s2);
  display:flex;align-items:center;justify-content:center;
  font-family:var(--fd);font-size:5rem;font-weight:700;color:var(--acc2);border:1px solid var(--bd);
}
.about-bio{font-size:1rem;color:var(--txt2);line-height:1.95;margin-bottom:24px;}
.about-actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:24px;}

/* ══ COMPÉTENCES — Grille professionnelle ══ */
.skills-grid{
  display:grid;
  grid-template-columns:repeat(auto-fill,minmax(190px,1fr));
  gap:14px;width:100%;
}
.skill-card{
  display:flex;align-items:center;
  background:var(--s2);border:1px solid var(--bd);border-radius:var(--r);
  padding:16px 18px 16px 20px;position:relative;overflow:hidden;
  transition:all .3s var(--ease);
}
.skill-card::before{
  content:'';position:absolute;left:0;top:0;bottom:0;width:3px;
  opacity:.85;transition:opacity .3s;
}
.skill-card:hover{border-color:var(--bd2);background:var(--s3);transform:translateY(-3px);box-shadow:0 14px 32px rgba(0,0,0,.3);}
.skill-card:hover::before{opacity:1;}
.skill-card-name{font-size:.88rem;font-weight:600;color:var(--txt);letter-spacing:.01em;}
.skill-card.sk-c1::before{background:var(--acc);}
.skill-card.sk-c2::before{background:var(--acc2);}
.skill-card.sk-c3::before{background:var(--acc3);}
.skill-card.sk-c4::before{background:var(--acc);}
.skill-card.sk-c5::before{background:var(--acc2);}

/* ══ LANGUES — Liste professionnelle ══ */
.langs-grid{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(250px,1fr));
  gap:16px;width:100%;
}
.lang-card{
  background:var(--s2);border:1px solid var(--bd);border-radius:var(--r2);
  padding:20px 22px;transition:all .3s var(--ease);
}
.lang-card:hover{border-color:var(--bd2);background:var(--s3);transform:translateY(-3px);box-shadow:0 14px 32px rgba(0,0,0,.3);}
.lang-card-top{display:flex;align-items:baseline;justify-content:space-between;gap:10px;margin-bottom:14px;}
.lang-card-name{font-size:1rem;font-weight:700;color:var(--txt);}


/* ══ POURQUOI MOI ══ */
.why-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;width:100%;}
.why-card{
  background:var(--s2);border:1px solid var(--bd);border-radius:var(--r2);
  padding:28px;position:relative;overflow:hidden;transition:all .3s var(--ease);
}
.why-card::before{content:'';position:absolute;inset:0;background:linear-gradient(135deg,rgba(124,106,247,.06),transparent 60%);opacity:0;transition:opacity .3s;}
.why-card:hover{border-color:var(--bd2);transform:translateY(-6px);box-shadow:0 20px 56px rgba(0,0,0,.4);}
.why-card:hover::before{opacity:1;}
.why-num{font-family:var(--fm);font-size:.68rem;color:var(--acc);letter-spacing:.1em;margin-bottom:16px;background:rgba(124,106,247,.1);display:inline-block;padding:3px 10px;border-radius:20px;}
.why-title{font-family:var(--fd);font-size:1.15rem;font-weight:700;color:var(--txt);margin-bottom:10px;}
.why-desc{font-size:.86rem;color:var(--txt2);line-height:1.8;}
.why-line{position:absolute;bottom:0;left:0;right:0;height:2px;background:linear-gradient(90deg,var(--acc),var(--em));transform:scaleX(0);transform-origin:left;transition:transform .35s var(--ease);}
.why-card:hover .why-line{transform:scaleX(1);}
.testi-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:20px;width:100%;}
.testi-media{position:relative;width:100%;aspect-ratio:var(--pfi-ar,16/10);border-radius:var(--r2);overflow:hidden;margin-bottom:14px;cursor:pointer;background:var(--s2);}
.testi-media img{width:100%;height:100%;object-fit:cover;display:block;}
.testi-media.is-vert{width:min(100%,calc(480px*var(--pfi-ar,.5625)));margin-left:auto;margin-right:auto;}
.testi-media-ph{width:100%;height:100%;background:linear-gradient(135deg,var(--acc),var(--acc2));display:flex;align-items:center;justify-content:center;font-family:var(--fd);font-weight:700;color:#fff;font-size:1.4rem;}
.testi-play{position:absolute;inset:0;margin:auto;width:46px;height:46px;border-radius:50%;background:rgba(0,0,0,.55);display:flex;align-items:center;justify-content:center;color:#fff;transition:.2s;}
.testi-media:hover .testi-play{background:var(--acc);}
.testi-card{
  background:var(--s2);border:1px solid var(--bd);border-radius:var(--r2);
  padding:28px;display:flex;flex-direction:column;gap:16px;transition:all .3s var(--ease);
}
.testi-card:hover{border-color:var(--bd2);transform:translateY(-4px);box-shadow:0 20px 56px rgba(0,0,0,.4);}
.testi-stars{display:flex;gap:3px;color:var(--em);}
.testi-text{font-size:.9rem;color:var(--txt2);line-height:1.75;flex:1;}
.testi-author{display:flex;align-items:center;gap:12px;}
.testi-avatar{width:44px;height:44px;border-radius:50%;object-fit:cover;flex-shrink:0;}
.testi-avatar-ph{background:linear-gradient(135deg,var(--acc),var(--acc2));display:flex;align-items:center;justify-content:center;font-family:var(--fd);font-weight:700;color:#fff;font-size:1rem;}
.testi-name{font-size:.92rem;font-weight:700;color:var(--txt);}
.testi-role{font-size:.76rem;color:var(--txt3);margin-top:2px;}
@media(max-width:640px){.testi-grid{grid-template-columns:1fr;}}

/* ══ FAQ ══ */
.faq-list{display:flex;flex-direction:column;gap:0;border:1px solid var(--bd);border-radius:var(--r2);overflow:hidden;max-width:820px;margin:0 auto;background:var(--s1);}
.faq-item{border-bottom:1px solid var(--bd);cursor:pointer;transition:background .2s;}
.faq-item:last-child{border-bottom:none;}
.faq-item:hover{background:rgba(124,106,247,.05);}
.faq-item.open{background:rgba(124,106,247,.07);}
.faq-q{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:20px 22px;font-size:.92rem;font-weight:700;color:var(--txt);line-height:1.4;}
.faq-icon{width:28px;height:28px;border-radius:50%;background:rgba(124,106,247,.12);border:1px solid var(--bd);display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:transform .3s var(--ease),background .2s,border-color .2s;color:var(--acc2);}
.faq-item.open .faq-icon{transform:rotate(45deg);background:var(--acc);border-color:var(--acc);color:#fff;}
.faq-a{font-size:.85rem;color:var(--txt2);line-height:1.8;padding:0 22px 20px;display:none;}
.faq-item.open .faq-a{display:block;}

/* ══ PARCOURS ══ */
.parcours-cols{display:grid;grid-template-columns:1fr 1fr;gap:clamp(32px,5vw,64px);width:100%;}
.parcours-col-hd{font-size:.72rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--acc2);margin-bottom:24px;display:flex;align-items:center;gap:10px;}
.timeline{position:relative;padding-left:32px;}
.timeline::before{content:'';position:absolute;left:8px;top:6px;bottom:0;width:1.5px;background:linear-gradient(to bottom,var(--bd2),transparent);}
.tl-item{position:relative;margin-bottom:22px;}
.tl-dot{position:absolute;left:-32px;top:5px;width:16px;height:16px;border-radius:50%;background:var(--acc);border:2.5px solid var(--bg);box-shadow:0 0 0 4px rgba(124,106,247,.2);transition:transform .2s;}
.tl-item:hover .tl-dot{transform:scale(1.3);}
.tl-dot.em{background:var(--em);box-shadow:0 0 0 4px rgba(124,106,247,.2);}
.tl-card{background:var(--s2);border:1px solid var(--bd);border-radius:var(--r2);padding:18px 20px;transition:border-color .25s,box-shadow .25s;}
.tl-card:hover{border-color:var(--bd2);box-shadow:0 8px 24px rgba(0,0,0,.3);}
.tl-top{display:flex;align-items:flex-start;gap:10px;flex-wrap:wrap;margin-bottom:8px;}
.tl-period{font-family:var(--fm);font-size:.68rem;color:var(--acc2);background:rgba(124,106,247,.1);padding:3px 10px;border-radius:20px;flex-shrink:0;}
.tl-place{font-weight:700;font-size:.97rem;color:var(--txt);}
.tl-role{font-size:.84rem;color:var(--txt2);line-height:1.7;}
.tl-diploma{display:inline-flex;align-items:center;gap:7px;margin-top:10px;font-size:.78rem;color:var(--em);font-weight:600;}
.tl-doc-btn{
  margin-top:12px;display:inline-flex;align-items:center;gap:7px;
  font-size:.74rem;font-weight:700;padding:7px 14px;border-radius:var(--r);
  background:rgba(124,106,247,.1);border:1px solid var(--bd);color:var(--acc2);
  transition:.2s;cursor:pointer;
}
.tl-doc-btn:hover{background:rgba(124,106,247,.2);border-color:var(--bd2);}
.tl-doc-ph{
  margin-top:12px;display:inline-flex;align-items:center;gap:7px;
  font-size:.74rem;font-weight:600;padding:7px 14px;border-radius:var(--r);
  background:var(--s2);border:1px dashed var(--bd2);color:var(--txt3);
}

/* ══ PROJETS ══ */
.proj-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:20px;width:100%;}
.proj-card{background:var(--s2);border:1px solid var(--bd);border-radius:var(--r2);overflow:hidden;transition:all .3s var(--ease);display:flex;flex-direction:column;}
.proj-card:hover{border-color:var(--bd2);transform:translateY(-6px);box-shadow:0 24px 60px rgba(0,0,0,.5);}
.proj-thumb{position:relative;aspect-ratio:16/9;background:var(--s3);overflow:hidden;}
.proj-thumb img{width:100%;height:100%;object-fit:cover;transition:transform .6s var(--ease);}
.proj-card:hover .proj-thumb img{transform:scale(1.08);}
.proj-no-img{width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:var(--acc2);background:linear-gradient(135deg,rgba(124,106,247,.1),rgba(124,106,247,.05));}
.proj-no-img svg{width:38px;height:38px;}
.proj-thumb-ovl{position:absolute;inset:0;background:rgba(10,10,15,.72);display:flex;align-items:center;justify-content:center;opacity:0;transition:opacity .3s;gap:10px;flex-wrap:wrap;padding:12px;}
.proj-card:hover .proj-thumb-ovl{opacity:1;}
@media(hover:none){
  .proj-thumb-ovl{opacity:1;background:rgba(10,10,15,.5);}
}
.proj-ovl-btn{display:inline-flex;align-items:center;gap:7px;padding:10px 20px;border-radius:30px;font-size:.78rem;font-weight:700;transition:.2s;letter-spacing:.04em;text-transform:uppercase;border:none;cursor:pointer;}
.proj-ovl-btn.p{background:linear-gradient(135deg,var(--acc),var(--acc2));color:#fff;}
.proj-ovl-btn.g{background:rgba(255,255,255,.1);color:#fff;border:1px solid rgba(255,255,255,.2);}
.proj-ovl-btn:hover{transform:scale(1.06);}
.proj-body{padding:20px 22px;flex:1;display:flex;flex-direction:column;}
.proj-title{font-weight:700;font-size:1rem;color:var(--txt);margin-bottom:8px;}
.proj-desc{font-size:.84rem;color:var(--txt2);line-height:1.75;flex:1;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;margin-bottom:14px;}
.proj-chips{display:flex;gap:8px;flex-wrap:wrap;}
.proj-chip{
  display:inline-flex;align-items:center;gap:6px;font-size:.74rem;font-weight:700;
  padding:9px 16px;border-radius:24px;
  background:rgba(124,106,247,.14);border:1.5px solid var(--bd2);color:var(--acc2);
  font-family:var(--ff);cursor:pointer;transition:all .2s var(--ease);text-decoration:none;
  box-shadow:0 2px 8px rgba(0,0,0,.18);
}
.proj-chip svg{width:13px;height:13px;flex-shrink:0;}
.proj-chip:hover{background:linear-gradient(135deg,var(--acc),var(--acc2));border-color:transparent;color:#fff;transform:translateY(-2px);box-shadow:0 8px 20px rgba(124,106,247,.35);}

/* ── Vidéo affichée directement dans la carte projet (priorité vidéo) ── */
.proj-thumb-video{background:#000;aspect-ratio:var(--pfi-ar,16/9);}
/* Cadre adapté au format de la vidéo : portrait (reels, shorts, TikTok, vidéo verticale), carré, paysage.
   --pfi-ar = largeur/hauteur de la vidéo (posé par le script en bas de page pour les fichiers uploadés). */
.proj-thumb-video.is-vert{width:min(100%,calc(520px*var(--pfi-ar,.5625)));margin:0 auto;}
.pv-facade.fit-contain{background-size:contain;background-color:#000;}
.pv-facade.no-thumb{background-image:linear-gradient(135deg,var(--s3),#000);}
.pv-plat{position:absolute;z-index:1;left:12px;bottom:12px;font-size:.7rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#fff;background:rgba(0,0,0,.5);padding:5px 12px;border-radius:50px;}
.vm-fallback{padding:40px 24px;text-align:center;color:var(--txt);display:flex;flex-direction:column;align-items:center;gap:16px;}
.vm-fallback p{margin:0;font-size:.9rem;color:var(--txt2);line-height:1.6;}
.vm-fallback a{display:inline-flex;padding:10px 20px;border-radius:50px;background:linear-gradient(135deg,var(--acc),var(--acc2));color:#fff;font-weight:700;font-size:.82rem;text-decoration:none;}
.testi-media img.testi-thumb-fit{object-fit:contain;background:#000;}
.pv-facade{position:absolute;inset:0;width:100%;height:100%;border:none;padding:0;cursor:pointer;background:#111 center/cover no-repeat;display:flex;align-items:center;justify-content:center;}
.pv-facade::after{content:'';position:absolute;inset:0;background:linear-gradient(180deg,rgba(0,0,0,.05),rgba(0,0,0,.35));transition:background .3s;}
.pv-facade:hover::after{background:linear-gradient(180deg,rgba(0,0,0,.0),rgba(0,0,0,.2));}
.pv-play{position:relative;z-index:1;width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,var(--acc),var(--acc2));display:flex;align-items:center;justify-content:center;box-shadow:0 8px 28px rgba(124,106,247,.55);transition:transform .25s var(--ease);}
.pv-play svg{margin-left:3px;}
.pv-facade:hover .pv-play{transform:scale(1.1);}
.pm-video{position:relative;width:100%;aspect-ratio:16/9;background:#000;}
.pm-video.is-vertical{aspect-ratio:auto;margin:0 auto;max-width:100%;}
.pm-video iframe,.pm-video video{position:absolute;inset:0;width:100%;height:100%;border:none;background:#000;}

/* ══ SERVICES ══ */
.svc-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px;width:100%;}
.svc-card{background:var(--s2);border:1px solid var(--bd);border-radius:var(--r2);padding:28px;transition:all .3s var(--ease);position:relative;overflow:hidden;}
.svc-card:hover{border-color:var(--bd2);transform:translateY(-6px);box-shadow:0 20px 56px rgba(0,0,0,.4);}
.svc-glow{position:absolute;top:-40px;right:-40px;width:120px;height:120px;background:radial-gradient(circle,rgba(124,106,247,.12),transparent 70%);pointer-events:none;}
.svc-num{font-family:var(--fm);font-size:.65rem;letter-spacing:.1em;color:var(--acc);margin-bottom:18px;background:rgba(124,106,247,.1);display:inline-block;padding:3px 10px;border-radius:20px;}
.svc-title{font-weight:700;font-size:1.02rem;color:var(--txt);margin-bottom:10px;}
.svc-desc{font-size:.85rem;color:var(--txt2);line-height:1.8;}
.svc-price{margin-top:14px;font-family:var(--fm);font-size:.85rem;font-weight:700;color:var(--em);padding-top:14px;border-top:1px solid var(--bd);}

/* ══ FORMATIONS PROPOSÉES ══ */
.fp-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:20px;width:100%;}
.fp-card{background:var(--s2);border:1px solid var(--bd);border-radius:var(--r2);overflow:hidden;transition:all .3s var(--ease);display:flex;flex-direction:column;}
.fp-card:hover{border-color:var(--bd2);transform:translateY(-6px);box-shadow:0 24px 60px rgba(0,0,0,.5);}
.fp-thumb{position:relative;aspect-ratio:16/9;background:var(--s3);overflow:hidden;}
.fp-thumb img{width:100%;height:100%;object-fit:cover;transition:transform .6s var(--ease);}
.fp-card:hover .fp-thumb img{transform:scale(1.06);}
.fp-thumb-ph{width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:2.6rem;background:linear-gradient(135deg,rgba(124,106,247,.12),rgba(124,106,247,.07));}
.fp-badge-top{position:absolute;top:12px;left:12px;background:rgba(124,106,247,.92);color:#fff;font-size:.62rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;padding:4px 12px;border-radius:20px;z-index:2;}
.fp-body{padding:22px;flex:1;display:flex;flex-direction:column;gap:10px;}
.fp-title{font-weight:700;font-size:1rem;color:var(--txt);line-height:1.4;}
.fp-desc{font-size:.84rem;color:var(--txt2);line-height:1.75;flex:1;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;}
.fp-footer{margin-top:auto;padding-top:16px;border-top:1px solid var(--bd);display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;}
.fp-price{font-family:var(--fm);font-size:.9rem;font-weight:700;color:var(--em);}
.fp-price-free{font-size:.8rem;color:var(--txt3);}
.fp-btn{
  display:inline-flex;align-items:center;gap:7px;
  background:linear-gradient(135deg,var(--acc),var(--acc2));color:#fff;
  padding:10px 20px;border-radius:30px;font-size:.76rem;font-weight:700;
  letter-spacing:.06em;text-transform:uppercase;
  transition:.25s var(--ease);border:none;cursor:pointer;flex-shrink:0;
}
.fp-btn:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(124,106,247,.4);}

/* ══ CONTACT ══ */
.contact-wrap{position:relative;overflow:hidden;}
.contact-inner{
  padding:clamp(70px,10vw,110px) clamp(20px,5vw,64px);
  background:linear-gradient(160deg,var(--bg) 0%,var(--s1) 50%,var(--s2) 100%);
  position:relative;
}
.contact-inner::before{content:'';position:absolute;top:-100px;right:-100px;width:600px;height:600px;border-radius:50%;background:radial-gradient(circle,rgba(124,106,247,.1),transparent 70%);pointer-events:none;}
.contact-inner::after{content:'';position:absolute;bottom:-80px;left:-60px;width:400px;height:400px;border-radius:50%;background:radial-gradient(circle,rgba(124,106,247,.06),transparent 70%);pointer-events:none;}
.contact-grid{
  max-width:1440px;margin:0 auto;position:relative;z-index:1;
  display:grid;grid-template-columns:1fr 1fr;gap:clamp(40px,7vw,100px);align-items:center;
}
.contact-eyebrow{display:inline-flex;align-items:center;gap:8px;font-size:.66rem;font-weight:700;letter-spacing:.18em;text-transform:uppercase;color:var(--acc2);padding:5px 14px;border:1px solid var(--bd2);border-radius:20px;background:rgba(124,106,247,.07);margin-bottom:24px;}
.contact-title{font-family:var(--fd);font-size:clamp(2.6rem,5.5vw,5rem);font-weight:700;line-height:1.0;letter-spacing:-.04em;color:var(--txt);margin-bottom:20px;}
.contact-title em{color:var(--acc2);}
.contact-sub{font-size:.97rem;color:var(--txt2);line-height:1.85;max-width:440px;margin-bottom:36px;}
.contact-ctas{display:flex;flex-direction:column;gap:14px;max-width:460px;}
.c-cta{display:flex;align-items:center;gap:16px;padding:18px 24px;border-radius:var(--r2);cursor:pointer;transition:all .3s var(--ease);text-decoration:none;border:none;width:100%;}
.c-cta-wa{background:linear-gradient(135deg,#25d366,#128C7E);color:#fff;box-shadow:0 8px 32px rgba(37,211,102,.22);}
.c-cta-wa:hover{transform:translateY(-3px);box-shadow:0 16px 48px rgba(37,211,102,.35);}
.c-cta-mail{background:var(--s2);border:1px solid var(--bd);color:var(--txt);}
.c-cta-mail:hover{border-color:var(--bd2);background:var(--s3);transform:translateY(-3px);}
.c-cta-icon{width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;background:rgba(255,255,255,.15);}
.c-cta-mail .c-cta-icon{background:rgba(124,106,247,.15);}
.c-cta-lbl{font-size:.64rem;font-weight:600;letter-spacing:.1em;text-transform:uppercase;opacity:.7;margin-bottom:2px;}
.c-cta-val{font-size:.95rem;font-weight:700;text-align:left;}
/* Infos contact */
.contact-right{}
.c-cards{display:flex;flex-direction:column;gap:10px;}
.c-card{display:flex;align-items:center;gap:16px;padding:16px 20px;background:rgba(17,17,24,.85);border:1px solid var(--bd);border-radius:var(--r2);transition:all .25s var(--ease);text-decoration:none;color:var(--txt);}
.c-card:hover{border-color:var(--bd2);background:var(--s2);transform:translateX(6px);}
.c-card-icon{width:42px;height:42px;border-radius:12px;background:rgba(124,106,247,.15);border:1px solid var(--bd);display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.c-card-icon.gr{background:rgba(124,106,247,.12);border-color:rgba(124,106,247,.2);}
.c-card-icon.am{background:rgba(124,106,247,.1);border-color:rgba(124,106,247,.2);}
.c-card-lbl{font-size:.62rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--txt3);margin-bottom:3px;}
.c-card-val{font-size:.9rem;font-weight:600;}
.c-arrow{margin-left:auto;color:var(--txt3);flex-shrink:0;}
.c-sep{height:1px;background:var(--bd);margin:6px 0;}
.c-soc-lbl{font-size:.66rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--txt3);margin-bottom:12px;padding-top:4px;}
.c-soc-row{display:flex;flex-wrap:wrap;gap:8px;}
.c-soc-btn{display:flex;align-items:center;gap:8px;padding:9px 16px;border-radius:var(--r);background:var(--s2);border:1px solid var(--bd);font-size:.78rem;font-weight:600;color:var(--txt2);transition:all .2s;}
.c-soc-btn:hover{border-color:var(--bd2);color:var(--acc2);background:rgba(124,106,247,.12);transform:translateY(-2px);}

/* ══ FOOTER ══ */
.footer{background:var(--bg);border-top:1px solid var(--bd);}
.footer-cta{padding:clamp(36px,6vw,60px) clamp(20px,5vw,64px);text-align:center;background:radial-gradient(ellipse 75% 120% at 50% 0%,rgba(124,106,247,.16),transparent 65%),var(--s1);border-bottom:1px solid var(--bd);}
.footer-cta-title{font-family:var(--fd);font-size:clamp(2rem,4.5vw,3.4rem);font-weight:700;line-height:1;letter-spacing:-.03em;color:var(--txt);margin-bottom:16px;}
.footer-cta-title em{color:var(--acc2);font-style:normal;}
.footer-cta-sub{font-size:.9rem;color:var(--txt2);margin-bottom:26px;max-width:480px;margin-left:auto;margin-right:auto;}
.footer-main{padding:clamp(40px,6vw,60px) clamp(20px,5vw,64px) 0;}
.footer-main-inner{max-width:1440px;margin:0 auto;}
.footer-grid{display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:40px;margin-bottom:40px;}
.footer-logo{font-family:var(--fd);font-size:1.7rem;font-weight:700;color:var(--txt);margin-bottom:8px;}
.footer-role{font-size:.68rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--acc2);margin-bottom:14px;}
.footer-bio{font-size:.85rem;color:var(--txt2);line-height:1.7;margin-bottom:20px;max-width:320px;}
.footer-socials{display:flex;gap:8px;}
.footer-social-btn{width:34px;height:34px;border-radius:var(--r);background:var(--s2);border:1px solid var(--bd);display:flex;align-items:center;justify-content:center;color:var(--txt2);transition:.2s;}
.footer-social-btn:hover{border-color:var(--bd2);color:var(--acc2);background:rgba(124,106,247,.12);}
.footer-col-title{font-family:var(--fd);font-size:.75rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--txt);margin-bottom:16px;padding-bottom:10px;border-bottom:1px solid var(--bd);}
.footer-links{display:flex;flex-direction:column;gap:10px;}
.footer-links a{font-size:.78rem;color:var(--txt2);transition:color .2s;}
.footer-links a:hover{color:var(--acc2);}
.footer-contact-item{display:flex;align-items:flex-start;gap:10px;margin-bottom:12px;font-size:.78rem;color:var(--txt2);}
.footer-contact-item svg{width:13px;height:13px;flex-shrink:0;margin-top:2px;color:var(--acc2);}
.footer-bottom{border-top:1px solid var(--bd);padding:20px 0;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;}
.footer-note{font-size:.72rem;color:var(--txt3);}
.footer-note span{color:var(--txt2);}
.footer-powered-link{font-family:var(--fd);font-style:italic;font-size:1rem;font-weight:700;color:var(--acc2);letter-spacing:.02em;text-decoration:none;transition:color .2s;}
.footer-powered-link:hover{color:var(--txt2);text-decoration:underline;text-underline-offset:3px;}
@media(max-width:1024px){.footer-grid{grid-template-columns:1fr 1fr;}}
@media(max-width:768px){
  .footer-grid{grid-template-columns:repeat(3,1fr);gap:22px 10px;margin-bottom:28px;}
  .footer-brand-col{grid-column:1/-1;text-align:center;}
  .footer-socials{justify-content:center;}
  .footer-nav-col,.footer-contact-col,.footer-svc-col{text-align:center;}
  .footer-col-title{border-bottom:none;padding-bottom:0;font-size:.66rem;letter-spacing:.06em;}
  .footer-links{align-items:center;gap:8px;}
  .footer-links a{font-size:.7rem;word-break:break-word;}
  .footer-contact-item{justify-content:center;text-align:center;font-size:.68rem;word-break:break-word;}
  .footer-contact-item svg{display:none;}
  .footer-bottom{flex-direction:column;text-align:center;justify-content:center;}
}
@media(max-width:480px){
  .footer-grid{gap:18px 6px;}
  .footer-col-title{font-size:.6rem;}
  .footer-links a,.footer-contact-item{font-size:.64rem;}
}

/* ══ MODALS ══ */
.u-modal{display:none;position:fixed;inset:0;z-index:9000;background:rgba(0,0,0,.88);backdrop-filter:blur(8px);align-items:center;justify-content:center;padding:24px;}
.u-modal.open{display:flex;animation:mFadeIn .25s ease;}
@keyframes mFadeIn{from{opacity:0}to{opacity:1}}
/* Video */
.vm-inner{position:relative;width:100%;max-width:1100px;background:var(--s1);border-radius:var(--r3);overflow:hidden;box-shadow:0 32px 96px rgba(0,0,0,.7);border:1px solid var(--bd);}
.vm-head{display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid var(--bd);}
.vm-title{font-size:.9rem;font-weight:600;color:var(--txt);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:85%;}
.vm-close{width:32px;height:32px;border-radius:50%;border:none;background:rgba(255,255,255,.08);color:var(--txt2);display:flex;align-items:center;justify-content:center;cursor:pointer;transition:.2s;font-size:1rem;flex-shrink:0;}
.vm-close:hover{background:rgba(255,255,255,.18);color:var(--txt);}
.vm-player{position:relative;width:100%;padding-top:56.25%;}
.vm-player iframe,.vm-player video{position:absolute;inset:0;width:100%;height:100%;border:none;background:#000;}
/* Project */
.pm-inner{position:relative;width:100%;max-width:960px;background:var(--s1);border-radius:var(--r3);overflow:hidden;box-shadow:0 32px 96px rgba(0,0,0,.7);border:1px solid var(--bd);max-height:92vh;overflow-y:auto;}
.pm-img{width:100%;aspect-ratio:16/9;object-fit:cover;background:var(--s3);}
.pm-img-ph{width:100%;aspect-ratio:16/9;display:flex;align-items:center;justify-content:center;color:var(--acc2);background:linear-gradient(135deg,rgba(124,106,247,.1),rgba(124,106,247,.06));}
.pm-img-ph svg{width:46px;height:46px;}
.pm-body{padding:clamp(24px,4vw,40px);}
.pm-title{font-family:var(--fd);font-size:clamp(1.6rem,4vw,2.2rem);font-weight:700;color:var(--txt);margin-bottom:14px;letter-spacing:-.02em;}
.pm-desc{font-size:.95rem;color:var(--txt2);line-height:1.9;margin-bottom:28px;}
.pm-actions{display:flex;gap:12px;flex-wrap:wrap;}
.modal-close-x{position:absolute;top:14px;right:14px;z-index:10;width:36px;height:36px;border-radius:50%;border:none;background:rgba(10,10,15,.88);color:var(--txt2);display:flex;align-items:center;justify-content:center;cursor:pointer;transition:.2s;font-size:1rem;}
.modal-close-x:hover{background:rgba(124,106,247,.3);color:var(--txt);}
/* Formation */
.fm-inner{position:relative;width:100%;max-width:840px;background:var(--s1);border-radius:var(--r3);overflow:hidden;box-shadow:0 32px 96px rgba(0,0,0,.7);border:1px solid var(--bd);max-height:92vh;overflow-y:auto;}
.fm-img{width:100%;aspect-ratio:16/9;object-fit:cover;background:var(--s3);}
.fm-img-ph{width:100%;aspect-ratio:16/9;display:flex;align-items:center;justify-content:center;color:var(--em2);background:linear-gradient(135deg,rgba(124,106,247,.12),rgba(124,106,247,.08));}
.fm-img-ph svg{width:52px;height:52px;}
.fm-body{padding:clamp(24px,4vw,36px);}
.fm-title{font-family:var(--fd);font-size:clamp(1.5rem,4vw,2rem);font-weight:700;color:var(--txt);margin-bottom:14px;}
.fm-desc{font-size:.95rem;color:var(--txt2);line-height:1.9;margin-bottom:20px;}
.fm-price-box{display:flex;align-items:center;gap:16px;padding:16px 20px;background:rgba(124,106,247,.06);border:1px solid rgba(124,106,247,.15);border-radius:var(--r);margin-bottom:24px;}
.fm-price-val{font-family:var(--fm);font-size:1.2rem;font-weight:700;color:var(--em);}
.fm-price-lbl{font-size:.78rem;color:var(--txt3);}
.fm-actions{display:flex;gap:12px;flex-wrap:wrap;}
/* Image */
.im-inner{position:relative;max-width:94vw;max-height:92vh;border-radius:var(--r2);overflow:hidden;box-shadow:0 32px 96px rgba(0,0,0,.8);}
.im-inner img{max-width:94vw;max-height:87vh;object-fit:contain;display:block;}
.im-close-x{position:absolute;top:10px;right:10px;width:36px;height:36px;border-radius:50%;border:none;background:rgba(10,10,15,.9);color:var(--txt);display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:1rem;z-index:5;}
.im-tab-btn{position:absolute;top:10px;right:56px;height:36px;padding:0 14px;border-radius:18px;border:none;background:rgba(10,10,15,.9);color:var(--txt);display:flex;align-items:center;gap:6px;cursor:pointer;font-size:.78rem;font-weight:600;z-index:5;transition:.2s;}
.im-tab-btn:hover{background:rgba(124,106,247,.3);}
.im-tab-btn svg{width:13px;height:13px;flex-shrink:0;}
.im-nav-btn{position:absolute;top:50%;transform:translateY(-50%);width:44px;height:44px;border-radius:50%;border:none;background:rgba(10,10,15,.85);color:var(--txt);display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:1.1rem;z-index:5;transition:.2s;}
.im-nav-btn:hover{background:rgba(124,106,247,.4);}
.im-nav-btn.prev{left:10px;}
.im-nav-btn.next{right:10px;}
.im-nav-btn:disabled{opacity:0;pointer-events:none;}
.im-counter{position:absolute;bottom:14px;left:50%;transform:translateX(-50%);padding:5px 14px;border-radius:14px;background:rgba(10,10,15,.85);color:var(--txt2);font-size:.75rem;font-weight:600;z-index:5;}
/* Project gallery */
.pm-img-wrap{position:relative;}
.pm-tab-btn{position:absolute;top:14px;right:14px;height:34px;padding:0 13px;border-radius:17px;border:none;background:rgba(10,10,15,.85);color:var(--txt);display:flex;align-items:center;gap:6px;cursor:pointer;font-size:.75rem;font-weight:600;z-index:5;transition:.2s;}
.pm-tab-btn:hover{background:rgba(124,106,247,.35);}
.pm-tab-btn svg{width:12px;height:12px;flex-shrink:0;}
.pm-nav-btn{position:absolute;top:50%;transform:translateY(-50%);width:38px;height:38px;border-radius:50%;border:none;background:rgba(10,10,15,.8);color:var(--txt);display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:1rem;z-index:5;transition:.2s;}
.pm-nav-btn:hover{background:rgba(124,106,247,.4);}
.pm-nav-btn.prev{left:10px;}
.pm-nav-btn.next{right:10px;}
.pm-nav-btn:disabled{display:none;}
.pm-counter{position:absolute;bottom:12px;left:50%;transform:translateX(-50%);padding:4px 12px;border-radius:12px;background:rgba(10,10,15,.8);color:var(--txt2);font-size:.72rem;font-weight:600;z-index:5;}
/* Live preview (aperçu "En ligne") — quasi plein écran */
.lm-inner{position:relative;width:100%;max-width:1440px;height:90vh;background:var(--s1);border-radius:var(--r3);overflow:hidden;box-shadow:0 32px 96px rgba(0,0,0,.75);border:1px solid var(--bd);display:flex;flex-direction:column;}
.lm-head{display:flex;align-items:center;gap:12px;flex-wrap:wrap;padding:12px 16px;border-bottom:1px solid var(--bd);flex-shrink:0;}
.lm-title{font-size:.88rem;font-weight:600;color:var(--txt);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:40%;}
.lm-hint{font-size:.72rem;color:var(--txt3);margin-right:auto;}
.lm-tab-btn{display:inline-flex;align-items:center;gap:7px;height:36px;padding:0 18px;border-radius:20px;border:none;background:linear-gradient(135deg,var(--acc),var(--acc2));color:#fff;font-size:.78rem;font-weight:700;letter-spacing:.02em;cursor:pointer;transition:.2s;white-space:nowrap;box-shadow:0 6px 20px rgba(124,106,247,.35);}
.lm-tab-btn:hover{transform:translateY(-1px);box-shadow:0 10px 28px rgba(124,106,247,.5);}
.lm-tab-btn svg{width:13px;height:13px;flex-shrink:0;}
.lm-close{width:34px;height:34px;border-radius:50%;border:none;background:rgba(255,255,255,.08);color:var(--txt2);display:flex;align-items:center;justify-content:center;cursor:pointer;transition:.2s;font-size:1rem;flex-shrink:0;}
.lm-close:hover{background:rgba(255,255,255,.18);color:var(--txt);}
.lm-frame-wrap{position:relative;flex:1;background:#fff;min-height:0;}
.lm-frame-wrap iframe{position:absolute;inset:0;width:100%;height:100%;border:none;}
.lm-loader{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;background:var(--s1);z-index:1;transition:opacity .3s;}
.lm-loader span{width:34px;height:34px;border:3px solid rgba(124,106,247,.25);border-top-color:var(--acc2);border-radius:50%;animation:lmSpin .8s linear infinite;}
.lm-loader em{font-style:normal;font-size:.78rem;color:var(--txt3);}
.lm-loader.hide{opacity:0;pointer-events:none;}
@keyframes lmSpin{to{transform:rotate(360deg);}}
/* "Découvrir" (programmes) réutilise cette popup : on la passe en plein écran total */
#liveModal{padding:0;}
#liveModal .lm-inner{width:100vw;max-width:100vw;height:100vh;max-height:100vh;border-radius:0;}


/* ══ ANIMATIONS ══ */
@keyframes fadeUp{from{opacity:0;transform:translateY(24px);}to{opacity:1;transform:none;}}
@keyframes fadeIn{from{opacity:0;}to{opacity:1;}}

/* ══ RESPONSIVE ══ */
@media(max-width:1024px){
  .hero-inner{grid-template-columns:1fr;text-align:center;}
  .hero-content-col{text-align:center;}
  .hero-badge{margin-left:auto;margin-right:auto;}
  .hero-label{justify-content:center;}
  .hero-label::before{display:none;}
  .hero-bio{margin-left:auto;margin-right:auto;}
  .hero-loc{justify-content:center;}
  .hero-btns{justify-content:center;}
  .hero-photo-col{order:-1;max-width:300px;}
  .about-grid{grid-template-columns:1fr;}
  .about-photo-sticky{position:static;max-width:240px;margin:0 auto;}
  .about-actions{justify-content:center;}
  .parcours-cols{grid-template-columns:1fr;}
}
@media(max-width:768px){
  .nav{padding:8px 12px 8px 18px;}
  .nav-links{display:none;}
  .nav-burger{display:flex;margin-left:auto;}
  .hero-photo-col{max-width:260px;margin-bottom:64px;}
  .hero-pbadge{padding:9px 13px;gap:7px;}
  .hero-pbadge strong{font-size:1.2rem;}
  .hero-pbadge-exp{top:16px;left:-14px;}
  .hero-pbadge-clients{bottom:16px;left:-14px;}
  .hero-pbadge-projets{right:-14px;}
  .why-grid{grid-template-columns:1fr;}
  .proj-grid{grid-template-columns:1fr;}
  .fp-grid{grid-template-columns:1fr;}
  .svc-grid{grid-template-columns:1fr;}
  .skills-grid{grid-template-columns:repeat(auto-fill,minmax(140px,1fr));}
  .contact-grid{grid-template-columns:1fr;}
  .contact-inner::before,.contact-inner::after{display:none;}
}
@media(max-width:480px){
  .nav{border-radius:0;top:0;left:0;right:0;transform:none;max-width:100%;border-left:none;border-right:none;border-top:none;}
  .hero-name{font-size:2.6rem;}
  .hero-btns{flex-direction:column;align-items:center;}
  .btn-primary,.btn-ghost{width:100%;justify-content:center;max-width:300px;}
  .hero-photo-col{max-width:230px;margin-bottom:60px;}
  .hero-pbadge{padding:8px 11px;gap:6px;}
  .hero-pbadge strong{font-size:1.05rem;}
  .hero-pbadge span{font-size:.52rem;}
  .hero-pbadge-exp{top:12px;left:-10px;}
  .hero-pbadge-clients{bottom:12px;left:-10px;}
  .hero-pbadge-projets{right:-10px;}
  .langs-grid{grid-template-columns:1fr;}
  .contact-title{font-size:2rem;}
  .proj-chips{flex-wrap:nowrap;gap:5px;}
  .proj-chips .proj-chip{flex:1 1 0;justify-content:center;padding:8px 4px;font-size:.62rem;gap:4px;white-space:nowrap;}
  .proj-chips .proj-chip svg{width:11px;height:11px;}
  .pm-actions,.fm-actions{flex-direction:column;}
  .u-modal{padding:0;}
  .vm-inner,.pm-inner,.fm-inner,.lm-inner{border-radius:0;max-height:100vh;height:100%;}
  .lm-inner{height:100vh;}
  .im-inner{max-width:100vw;max-height:100vh;border-radius:0;}
  .im-inner img{max-width:100vw;max-height:100vh;}
  .lm-title{max-width:100%;}
  .lm-hint{display:none;}
}
@media(max-width:360px){
  .hero-name{font-size:2.1rem;}
  .section{padding:50px 14px;}
  .contact-inner{padding:60px 14px;}
}
</style>
</head>
<body>
<div id="pbar"></div>

<!-- ══ MOBILE MENU ══ -->
<div class="mnav" id="mnav">
  <?php if ($bio): ?><a href="#about" data-sec="about" onclick="closeMN()">À propos</a><?php endif; ?>
  <?php if (!empty($portfolio['competences']) || !empty($portfolio['langues'])): ?><a href="#competences" data-sec="competences" onclick="closeMN()">Compétences</a><?php endif; ?>
  <?php if (!empty($portfolio['pourquoi_moi'])): ?><a href="#why" data-sec="why" onclick="closeMN()">Atouts</a><?php endif; ?>
  <?php if (!empty($portfolio['formations']) || !empty($portfolio['experiences'])): ?><a href="#parcours" data-sec="parcours" onclick="closeMN()">Parcours</a><?php endif; ?>
  <?php if (!empty($portfolio['projets'])): ?><a href="#projets" data-sec="projets" onclick="closeMN()">Projets</a><?php endif; ?>
  <?php if (!empty($portfolio['services'])): ?><a href="#services" data-sec="services" onclick="closeMN()">Services</a><?php endif; ?>
  <?php if (!empty($portfolio['formations_proposees'])): ?><a href="#formations" data-sec="formations" onclick="closeMN()">Formations</a><?php endif; ?>
  <?php if (!empty($portfolio['temoignages'])): ?><a href="#temoignages" data-sec="temoignages" onclick="closeMN()">Avis</a><?php endif; ?>
  <?php if (!empty($portfolio['faq'])): ?><a href="#faq" data-sec="faq" onclick="closeMN()">FAQ</a><?php endif; ?>
  <a href="#contact" data-sec="contact" class="mnav-cta" onclick="closeMN()">Me contacter</a>
</div>

<!-- ══ NAV ══ -->
<nav class="nav" id="mainNav">
  <div class="nav-logo"><?= $fullName ?: 'Portfolio' ?><span>.</span></div>
  <div class="nav-links" id="navLinks">
    <?php if ($bio): ?><a href="#about" data-sec="about">À propos</a><?php endif; ?>
    <?php if (!empty($portfolio['competences']) || !empty($portfolio['langues'])): ?><a href="#competences" data-sec="competences">Compétences</a><?php endif; ?>
    <?php if (!empty($portfolio['pourquoi_moi'])): ?><a href="#why" data-sec="why">Atouts</a><?php endif; ?>
    <?php if (!empty($portfolio['formations']) || !empty($portfolio['experiences'])): ?><a href="#parcours" data-sec="parcours">Parcours</a><?php endif; ?>
    <?php if (!empty($portfolio['projets'])): ?><a href="#projets" data-sec="projets">Projets</a><?php endif; ?>
    <?php if (!empty($portfolio['services'])): ?><a href="#services" data-sec="services">Services</a><?php endif; ?>
    <?php if (!empty($portfolio['formations_proposees'])): ?><a href="#formations" data-sec="formations">Formations</a><?php endif; ?>
    <?php if (!empty($portfolio['temoignages'])): ?><a href="#temoignages" data-sec="temoignages">Avis</a><?php endif; ?>
    <?php if (!empty($portfolio['faq'])): ?><a href="#faq" data-sec="faq">FAQ</a><?php endif; ?>
    <a href="#contact" data-sec="contact" class="nav-cta">Contact</a>
  </div>
  <div class="nav-burger" id="burger" onclick="toggleMN()"><span></span><span></span><span></span></div>
</nav>

<!-- ══════════════════════════════════
     HERO
     ══════════════════════════════════ -->
<section class="hero" id="hero">
  <div class="hero-bg" aria-hidden="true">
    <div class="hero-bg-grid"></div>
  </div>

  <div class="hero-inner">
    <div class="hero-content-col">
      <div class="hero-badge">
        <span class="hero-badge-dot"></span>
        Disponible pour de nouvelles opportunités
      </div>
      <div class="hero-label"><?= $titre ?: 'Expert Professionnel' ?></div>

      <h1 class="hero-name">
        <?= htmlspecialchars($portfolio['nom'] ?? '') ?>
        <strong class="hero-name-last"><?= htmlspecialchars($portfolio['prenom'] ?? '') ?></strong>
      </h1>
      <?php if ($bio): ?>
      <p class="hero-bio"><?= nl2br($bio) ?></p>
      <?php endif; ?>
      <?php if ($loc): ?>
      <div class="hero-loc">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
        <?= $loc ?>
      </div>
      <?php endif; ?>
      <div class="hero-btns">
        <a href="#contact" class="btn-primary">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
          Me contacter
        </a>
        <?php if (!empty($portfolio['projets'])): ?>
        <a href="#projets" class="btn-ghost">Voir mes projets <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg></a>
        <?php elseif (!empty($portfolio['services'])): ?>
        <a href="#services" class="btn-ghost">Mes services <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg></a>
        <?php endif; ?>
      </div>
    </div>

    <div class="hero-photo-col">
      <?php if (!empty($portfolio['photo_path'])): ?>
      <div class="hero-photo-frame">
        <img src="/<?= htmlspecialchars($portfolio['photo_path']) ?>" alt="<?= $fullName ?>" onclick='openImageModal(["/<?= htmlspecialchars($portfolio['photo_path'], ENT_QUOTES) ?>"])'>
        <div class="hero-photo-grad" aria-hidden="true"></div>
      </div>
      <?php else: ?>
      <div class="hero-photo-ph"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>
      <?php endif; ?>

      <?php if (!empty($portfolio['nb_annees'])): ?>
      <div class="hero-pbadge hero-pbadge-exp">
        <strong><?= (int)$portfolio['nb_annees'] ?>+</strong>
        <span>Ans<br>d'expérience</span>
      </div>
      <?php endif; ?>
      <?php if (!empty($portfolio['nb_clients'])): ?>
      <div class="hero-pbadge hero-pbadge-clients">
        <strong><?= (int)$portfolio['nb_clients'] ?>+</strong>
        <span>Clients<br>satisfaits</span>
      </div>
      <?php endif; ?>
      <?php if (!empty($portfolio['nb_projets'])): ?>
      <div class="hero-pbadge hero-pbadge-projets">
        <strong><?= (int)$portfolio['nb_projets'] ?>+</strong>
        <span>Projets<br>réalisés</span>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="scroll-cue">
    <div class="scroll-cue-txt">Défiler</div>
    <div class="scroll-cue-line"></div>
  </div>
</section>

<!-- ══════════════════════════════════
     À PROPOS + COMPÉTENCES + LANGUES
     ══════════════════════════════════ -->
<?php if ($bio): ?>
<section class="section alt-bg" id="about">
  <div class="section-inner">
    <?php if ($bio): ?>
    <div class="section-label reveal">
      <span class="section-tag">À propos</span>
      <div class="section-line"></div>
    </div>
    <div class="about-grid">
      <div class="about-photo-sticky reveal">
        <?php if (!empty($portfolio['photo_path'])): ?>
        <div class="about-photo-frame">
          <img src="/<?= htmlspecialchars($portfolio['photo_path']) ?>" alt="<?= $fullName ?>" onclick='openImageModal(["/<?= htmlspecialchars($portfolio['photo_path'], ENT_QUOTES) ?>"])' style="cursor:pointer;">
          <div class="about-photo-grad"></div>
          <?php if (!empty($portfolio['nb_annees'])): ?>
          <div class="about-exp-box">
            <strong><?= (int)$portfolio['nb_annees'] ?></strong>
            <span>ans d'expérience</span>
          </div>
          <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="about-initials"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" width="34%" height="34%"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg></div>
        <?php endif; ?>
      </div>
      <div class="reveal rd1">
        <h2 class="s-title">Qui <em>suis-je</em>&nbsp;?</h2>
        <p class="about-bio"><?= nl2br($bio) ?></p>
        <div class="about-actions">
          <a href="#contact" class="btn-primary" style="font-size:.8rem;padding:12px 24px;">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
            Travailler avec moi
          </a>
          <?php if (!empty($portfolio['experiences'])): ?>
          <a href="#parcours" class="btn-ghost" style="font-size:.8rem;padding:11px 22px;">Mon parcours</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- COMPÉTENCES + LANGUES (section indépendante : suit l'ordre choisi dans le formulaire) -->
<?php if (!empty($portfolio['competences']) || !empty($portfolio['langues'])): ?>
<section class="section alt-bg" id="competences">
  <div class="section-inner">
    <?php if (!empty($portfolio['competences'])): ?>
    <div>
      <div class="section-label reveal"><span class="section-tag">Compétences</span><div class="section-line"></div></div>
      <h2 class="s-title reveal">Mon <em>expertise</em></h2>
      <p class="s-sub reveal">Un arsenal soigneusement développé pour transformer chaque défi en résultat concret.</p>
      <?php
        $skColors = ['sk-c1','sk-c2','sk-c3','sk-c4','sk-c5'];
        $skAll = [];
        foreach ($portfolio['competences'] as $c){ $n=_rs($c); if($n) $skAll[]=$n; }
      ?>
      <div class="skills-grid reveal">
        <?php foreach($skAll as $gi=>$sk): $col=$skColors[$gi%5]; ?>
        <div class="skill-card <?= $col ?>">
          <span class="skill-card-name"><?= htmlspecialchars($sk) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($portfolio['langues'])): ?>
    <div style="margin-top:<?= !empty($portfolio['competences']) ? 'clamp(52px,7vw,80px)' : '0' ?>;">
      <div class="section-label reveal"><span class="section-tag">Langues</span><div class="section-line"></div></div>
      <h2 class="s-title reveal">Langue <em>parlée</em></h2>
      <p class="s-sub reveal">Les langues que je maîtrise pour échanger efficacement, où que soient mes interlocuteurs.</p>
      <?php
        $langItems=[];
        foreach($portfolio['langues'] as $l){
          $nom=_rn($l); if(!$nom) continue;
          $langItems[]=['nom'=>$nom];
        }
      ?>
      <div class="langs-grid reveal">
        <?php foreach($langItems as $li): ?>
        <div class="lang-card">
          <div class="lang-card-top">
            <span class="lang-card-name"><?= htmlspecialchars($li['nom']) ?></span>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- ══════════════════════════════════
     POURQUOI MOI
     ══════════════════════════════════ -->
<?php if (!empty($portfolio['pourquoi_moi'])): ?>
<section class="section" id="why">
  <div class="section-inner">
    <div class="section-label reveal"><span class="section-tag">Pourquoi me choisir</span><div class="section-line"></div></div>
    <h2 class="s-title reveal">Ma <em>valeur ajoutée</em></h2>
    <p class="s-sub reveal">Ce qui me distingue et fait de moi le partenaire idéal pour vos projets ambitieux.</p>
    <div class="why-grid">
      <?php $wi=1; foreach ($portfolio['pourquoi_moi'] as $item): if (empty($item['titre'])) continue; ?>
      <div class="why-card reveal">
        <div class="why-num">0<?= $wi ?></div>
        <div class="why-title"><?= htmlspecialchars($item['titre']) ?></div>
        <?php if (!empty($item['description'])): ?><div class="why-desc"><?= nl2br(htmlspecialchars($item['description'])) ?></div><?php endif; ?>
        <div class="why-line"></div>
      </div>
      <?php $wi++; endforeach; ?>
    </div>
    <div style="text-align:center;margin-top:48px;" class="reveal">
      <a href="#contact" class="btn-primary" style="display:inline-flex;">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        Démarrer une collaboration
      </a>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ══════════════════════════════════
     PARCOURS
     ══════════════════════════════════ -->
<?php if (!empty($portfolio['formations']) || !empty($portfolio['experiences'])): ?>
<section class="section alt-bg" id="parcours">
  <div class="section-inner">
    <div class="section-label reveal"><span class="section-tag">Parcours</span><div class="section-line"></div></div>
    <h2 class="s-title reveal">Mon <em>histoire</em></h2>
    <div class="parcours-cols" style="margin-top:40px;">
      <?php if (!empty($portfolio['experiences'])): ?>
      <div class="reveal">
        <div class="parcours-col-hd">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/></svg>
          Expériences professionnelles
        </div>
        <div class="timeline">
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
              <button class="tl-doc-btn" onclick='openImageModal(["/<?= htmlspecialchars($e['attestation_image'], ENT_QUOTES) ?>"])' type="button">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                Voir l'attestation
              </button>
              <?php elseif (!empty($e['attestation'])): ?>
              <div class="tl-doc-ph">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                Photo non fournie
              </div>
              <?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
      <?php if (!empty($portfolio['formations'])): ?>
      <div class="reveal rd1">
        <div class="parcours-col-hd">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
          Formation académique
        </div>
        <div class="timeline">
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
              <button class="tl-doc-btn" onclick='openImageModal(["/<?= htmlspecialchars($f['diplome_image'], ENT_QUOTES) ?>"])' type="button">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                Voir le diplôme
              </button>
              <?php elseif (!empty($f['diplome'])): ?>
              <div class="tl-doc-ph">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                Photo non fournie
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

<!-- ══════════════════════════════════
     PROJETS
     ══════════════════════════════════ -->
<?php if (!empty($portfolio['projets'])): ?>
<section class="section" id="projets">
  <div class="section-inner">
    <div class="section-label reveal"><span class="section-tag">Réalisations</span><div class="section-line"></div></div>
    <h2 class="s-title reveal">Mes <em>projets</em></h2>
    <p class="s-sub reveal">Des résultats concrets, des transformations réelles. Cliquez pour explorer chaque réalisation.</p>
    <div class="proj-grid">
      <?php foreach ($portfolio['projets'] as $p): if (empty($p['titre']) && empty($p['photos']) && empty($p['lien_video']) && empty($p['video_path']) && empty($p['lien_projet'])) continue;
        $p['titre'] = $p['titre'] ?? '';
        $pfvN = ($pfvN ?? -1) + 1;
        $pPhotos = !empty($p['photos']) ? array_map(fn($ph)=>'/'.$ph, $p['photos']) : [];
        $pImg    = !empty($pPhotos) ? $pPhotos[0] : '';
        $pLien   = $p['lien_projet'] ?? '';
        $pVideo  = trim($p['lien_video'] ?? '');
        $pVPath  = trim($p['video_path'] ?? '');
        $pVideoUrl = $pVideo !== '' ? $pVideo : ($pVPath !== '' ? '/'.$pVPath : '');
        $pVInfo  = $pVideoUrl !== '' ? pf_video_info($pVideoUrl) : null;
        if ($pVInfo && $pVInfo['type'] !== 'video') $pVideoUrl = $pVInfo['url'];   // Facebook : lien réel de la vidéo
        $pData = htmlspecialchars(json_encode([
          'titre'=>$p['titre'],'description'=>$p['description']??'',
          'lien'=>$pLien,'photos'=>$pPhotos,'video'=>$pVideoUrl
        ]));
        $pTitreJs = htmlspecialchars(json_encode($p['titre']));
        $pVideoJs = htmlspecialchars(json_encode($pVideoUrl));
        $svgPlay  = '<svg viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10" fill="none" stroke="currentColor" stroke-width="2"/><polygon points="10 8 16 12 10 16"/></svg>';
        $svgImg   = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>';
      ?>
      <div class="proj-card reveal">
        <?php if ($pVInfo): /* ── PRIORITÉ À LA VIDÉO : lecture directe dans la carte, sans popup ── */ ?>
        <div class="proj-thumb proj-thumb-video<?= !empty($pVInfo['vertical']) ? ' is-vert' : '' ?>">
          <?= pf_video_inline_card($pVInfo, ['title' => $p['titre'], 'id' => 'pfi-ras-'.$pfvN, 'badge' => true]) ?>
        </div>
        <?php else: ?>
        <div class="proj-thumb">
          <?php if ($pImg): ?><img src="<?= htmlspecialchars($pImg) ?>" alt="<?= htmlspecialchars($p['titre']) ?>" loading="lazy"><?php else: ?><div class="proj-no-img"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div><?php endif; ?>
          <div class="proj-thumb-ovl">
            <button class="proj-ovl-btn p" onclick='openProjectModal(<?= $pData ?>)' type="button">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
              Voir détails
            </button>
          </div>
        </div>
        <?php endif; ?>
        <div class="proj-body">
          <?php if (!empty($p['titre'])): ?><div class="proj-title"><?= htmlspecialchars($p['titre']) ?></div><?php endif; ?>
          <?php if (!empty($p['description'])): ?><div class="proj-desc"><?= htmlspecialchars($p['description']) ?></div><?php endif; ?>
          <div class="proj-chips">
            <?php if ($pVInfo && !empty($pPhotos)): ?><button type="button" class="proj-chip" onclick='openImageModal(<?= htmlspecialchars(json_encode($pPhotos)) ?>)'><?= $svgImg ?> Voir les photos (<?= count($pPhotos) ?>)</button><?php endif; ?>
            <?php if ($pVInfo): ?><button type="button" class="proj-chip" onclick='openProjectModal(<?= $pData ?>)'><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg> Détails</button><?php endif; ?>
            <?php if ($pVInfo): ?><button type="button" class="proj-chip" onclick="pfiPopup(document.getElementById('pfi-ras-<?= $pfvN ?>'))"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2"/></svg> Vidéo</button><?php endif; ?>
            <?php if ($pLien): ?><button type="button" class="proj-chip" onclick='openLiveModal(<?= htmlspecialchars(json_encode($pLien)) ?>,<?= $pTitreJs ?>)'><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M10 13a5 5 0 007.07 0l2.83-2.83a5 5 0 00-7.07-7.07l-1.41 1.41"/><path d="M14 11a5 5 0 00-7.07 0L4.1 13.83a5 5 0 007.07 7.07l1.41-1.41"/></svg> En ligne</button><?php endif; ?>
            <?php if (!$pVInfo && $pImg): ?><button type="button" class="proj-chip" onclick='openImageModal(<?= htmlspecialchars(json_encode($pPhotos)) ?>)'><?= $svgImg ?> Visuel</button><?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ══════════════════════════════════
     SERVICES
     ══════════════════════════════════ -->
<?php if (!empty($portfolio['services'])): ?>
<section class="section alt-bg" id="services">
  <div class="section-inner">
    <div class="section-label reveal"><span class="section-tag">Services</span><div class="section-line"></div></div>
    <h2 class="s-title reveal">Ce que je <em>propose</em></h2>
    <p class="s-sub reveal">Des solutions sur-mesure adaptées à vos besoins spécifiques.</p>
    <div class="svc-grid">
      <?php $si=0; foreach ($portfolio['services'] as $s): if (empty($s['titre'])) continue; ?>
      <div class="svc-card reveal">
        <div class="svc-glow"></div>
        <div class="svc-num"><?= str_pad($si+1,2,'0',STR_PAD_LEFT) ?></div>
        <div class="svc-title"><?= htmlspecialchars($s['titre']) ?></div>
        <?php if (!empty($s['description'])): ?><div class="svc-desc"><?= nl2br(htmlspecialchars($s['description'])) ?></div><?php endif; ?>
        <?php if (!empty($s['prix'])): ?><div class="svc-price">💰 <?= htmlspecialchars($s['prix']) ?></div><?php endif; ?>
      </div>
      <?php $si++; endforeach; ?>
    </div>
    <div style="text-align:center;margin-top:44px;" class="reveal">
      <a href="#contact" class="btn-primary" style="display:inline-flex;">Demander un devis</a>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ══════════════════════════════════
     FORMATIONS PROPOSÉES
     ══════════════════════════════════ -->
<?php if (!empty($portfolio['formations_proposees'])): ?>
<section class="section" id="formations">
  <div class="section-inner">
    <div class="section-label reveal"><span class="section-tag">Formations</span><div class="section-line"></div></div>
    <h2 class="s-title reveal">Mes <em>programmes</em></h2>
    <p class="s-sub reveal">Des formations pensées pour vous faire progresser. Cliquez sur <strong style="color:var(--acc2)">Découvrir</strong> pour en savoir plus.</p>
    <div class="fp-grid">
      <?php foreach ($portfolio['formations_proposees'] as $fp): if (empty($fp['titre'])) continue;
        $fpImg   = !empty($fp['image_path']) ? '/'.ltrim($fp['image_path'],'/')
                 : (!empty($fp['image_data']) ? (strpos($fp['image_data'],'uploads/')===0 ? '/'.ltrim($fp['image_data'],'/') : (str_starts_with($fp['image_data'],'data:')||str_starts_with($fp['image_data'],'http') ? $fp['image_data'] : '')) : '');
        $fpLien  = $fp['lien_inscription'] ?? $fp['lien'] ?? '';
        $fpWa    = !empty($portfolio['whatsapp']) ? preg_replace('/\D/','',$portfolio['whatsapp']) : '';
        $fpEmail = $portfolio['email'] ?? '';
        $fpData  = htmlspecialchars(json_encode([
          'titre'=>$fp['titre'],'description'=>$fp['description']??'',
          'prix'=>$fp['prix']??'','img'=>$fpImg,'lien'=>$fpLien,
          'wa'=>$fpWa,'email'=>$fpEmail,
          'wa_msg'=>urlencode('Bonjour, je suis intéressé(e) par votre formation : '.($fp['titre']??'')),
          'mail_subj'=>urlencode('Renseignement - '.($fp['titre']??'')),
        ]));
      ?>
      <div class="fp-card reveal">
        <div class="fp-thumb"<?php if ($fpImg): ?> onclick='openImageModal(["<?= $fpImg ?>"])' style="cursor:pointer"<?php endif; ?>>
          <?php if ($fpImg): ?><img src="<?= $fpImg ?>" alt="<?= htmlspecialchars($fp['titre']) ?>" loading="lazy"><?php else: ?><div class="fp-thumb-ph"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="42" height="42"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div><?php endif; ?>
          <div class="fp-badge-top">Disponible</div>
        </div>
        <div class="fp-body">
          <div class="fp-title"><?= htmlspecialchars($fp['titre']) ?></div>
          <?php if (!empty($fp['description'])): ?><div class="fp-desc"><?= nl2br(htmlspecialchars($fp['description'])) ?></div><?php endif; ?>
          <div class="fp-footer">
            <div>
              <?php if (!empty($fp['prix'])): ?><div class="fp-price">💰 <?= htmlspecialchars($fp['prix']) ?></div>
              <?php else: ?><div class="fp-price-free">Prix sur demande</div><?php endif; ?>
            </div>
            <button class="fp-btn" onclick='openFormationModal(<?= $fpData ?>)' type="button">
              Découvrir
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </button>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ══════════════════════════════════
     TÉMOIGNAGES
     ══════════════════════════════════ -->
<?php if (!empty($portfolio['temoignages'])): ?>
<section class="section alt-bg" id="temoignages">
  <div class="section-inner">
    <div class="section-label reveal"><span class="section-tag">Avis clients</span><div class="section-line"></div></div>
    <h2 class="s-title reveal">Ce que disent <em>mes clients</em></h2>
    <p class="s-sub reveal">Leurs retours sur notre collaboration.</p>
    <div class="testi-grid">
      <?php foreach ($portfolio['temoignages'] as $t):
        if (empty($t['nom']) && empty($t['texte'])) continue;
        $tNom   = htmlspecialchars($t['nom'] ?? '');
        $tPoste = htmlspecialchars($t['poste'] ?? '');
        $tTexte = htmlspecialchars($t['texte'] ?? '');
        $tNote  = max(1, min(5, (int)($t['note'] ?? 5)));
        $tInit  = $tNom ? mb_strtoupper(mb_substr($tNom, 0, 1)) : 'C';
        $tPhoto = !empty($t['photo']) ? (strpos($t['photo'], 'uploads/') === 0 ? '/'.ltrim($t['photo'], '/') : $t['photo']) : '';
        $tVid = '';
        if (!empty($t['video_path'])) $tVid = '/'.ltrim($t['video_path'], '/');
        elseif (!empty($t['lien_video'])) $tVid = pf_video_url($t['lien_video']);
        $tVInfo  = !$tVid ? null : pf_video_info(!empty($t['video_path']) ? $tVid : $t['lien_video']);
        $tVThumb = ($tVInfo && !$tPhoto) ? ($tVInfo['thumb'] ?? '') : '';
        $tVFit   = $tVThumb && (!empty($tVInfo['vertical']) || ($tVInfo['platform'] ?? '')==='drive' || preg_match('#youtube\.com/shorts/#i', (string)$t['lien_video']));
      ?>
      <div class="testi-card reveal">
        <?php if ($tVInfo): ?>
        <div class="testi-media<?= !empty($tVInfo['vertical']) ? ' is-vert' : '' ?>">
          <?= pf_video_inline_card($tVInfo, array_merge(['title' => $tNom ?: 'Témoignage', 'thumb' => $tPhoto, 'size' => 'sm'], $tPhoto ? ['contain' => false] : [])) ?>
        </div>
        <?php endif; ?>
        <div class="testi-stars">
          <?php for ($s = 1; $s <= 5; $s++): ?>
          <svg width="14" height="14" viewBox="0 0 24 24" fill="<?= $s <= $tNote ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="1.5"><polygon points="12 2 15 9 22 9 16.5 13.5 18.5 21 12 16.5 5.5 21 7.5 13.5 2 9 9 9"/></svg>
          <?php endfor; ?>
        </div>
        <?php if ($tTexte): ?><p class="testi-text">« <?= nl2br($tTexte) ?> »</p><?php endif; ?>
        <div class="testi-author">
          <?php if (!$tVid): ?>
          <?php if ($tPhoto): ?><img src="<?= htmlspecialchars($tPhoto) ?>" alt="<?= $tNom ?>" class="testi-avatar"><?php else: ?><div class="testi-avatar testi-avatar-ph"><?= $tInit ?></div><?php endif; ?>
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

<!-- ══════════════════════════════════
     FAQ
     ══════════════════════════════════ -->
<?php if (!empty($portfolio['faq'])): ?>
<section class="section alt-bg" id="faq">
  <div class="section-inner">
    <div class="section-label reveal"><span class="section-tag">Questions</span><div class="section-line"></div></div>
    <h2 class="s-title reveal">Questions <em>fréquentes</em></h2>
    <p class="s-sub reveal">Vous avez une question ? Voici les réponses aux plus fréquentes. Sinon, écrivez-moi directement.</p>
    <div class="faq-list">
      <?php foreach ($portfolio['faq'] as $i => $fq): if (empty($fq['question'])) continue; ?>
      <div class="faq-item reveal<?= $i === 0 ? ' open' : '' ?>" onclick="toggleFaqItem(this)">
        <div class="faq-q">
          <span><?= htmlspecialchars($fq['question']) ?></span>
          <div class="faq-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></div>
        </div>
        <?php if (!empty($fq['reponse'])): ?><div class="faq-a"><?= nl2br(htmlspecialchars($fq['reponse'])) ?></div><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ══════════════════════════════════
     CONTACT
     ══════════════════════════════════ -->
<section id="contact" class="contact-wrap">
  <div class="contact-inner">
    <div class="contact-grid">
      <div class="reveal">
        <div class="contact-eyebrow">
          <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
          Disponible maintenant
        </div>
        <h2 class="contact-title">Construisons<br>quelque chose<br><em>d'exceptionnel</em></h2>
        <p class="contact-sub">Chaque grand projet commence par une conversation. Partagez votre vision — je vous réponds en moins de 24h.</p>
        <div class="contact-ctas">
          <?php if (!empty($portfolio['whatsapp'])): $wc=preg_replace('/\D/','',$portfolio['whatsapp']); ?>
          <a href="https://wa.me/<?= $wc ?>?text=Bonjour, j'ai découvert votre portfolio !" target="_blank" rel="noopener" class="c-cta c-cta-wa">
            <div class="c-cta-icon">
              <svg viewBox="0 0 24 24" fill="currentColor" width="22" height="22"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M12.004 2C6.477 2 2 6.484 2 12.017c0 1.753.458 3.398 1.261 4.823L2 22l5.307-1.266C8.792 21.531 10.37 22 12.004 22 17.531 22 22 17.516 22 11.983 22 6.45 17.531 2 12.004 2zm0 18.333c-1.483 0-2.933-.41-4.178-1.178l-.302-.182-3.147.752.78-3.07-.196-.314C4.267 14.975 3.833 13.54 3.833 12.017c0-4.517 3.672-8.194 8.171-8.194 4.5 0 8.163 3.677 8.163 8.194 0 4.516-3.663 8.316-8.163 8.316z"/></svg>
            </div>
            <div><div class="c-cta-lbl">Message instantané</div><div class="c-cta-val">WhatsApp</div></div>
          </a>
          <?php endif; ?>
          <?php if (!empty($portfolio['email'])): ?>
          <a href="mailto:<?= htmlspecialchars($portfolio['email']) ?>?subject=Contact depuis votre portfolio" class="c-cta c-cta-mail">
            <div class="c-cta-icon">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="var(--acc2)" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            </div>
            <div><div class="c-cta-lbl">Écrire un email</div><div class="c-cta-val"><?= htmlspecialchars(mb_substr($portfolio['email'],0,28)) ?><?= mb_strlen($portfolio['email'])>28?'…':'' ?></div></div>
          </a>
          <?php endif; ?>
        </div>
      </div>

      <div class="contact-right reveal rd1">
        <div class="c-cards">
          <?php if (!empty($portfolio['telephone'])): ?>
          <a class="c-card" href="tel:<?= htmlspecialchars($portfolio['telephone']) ?>">
            <div class="c-card-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--acc2)" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81 19.79 19.79 0 01.01 1.18 2 2 0 012 0h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 7.91a16 16 0 006.72 6.72l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg></div>
            <div><div class="c-card-lbl">Téléphone</div><div class="c-card-val"><?= htmlspecialchars($portfolio['telephone']) ?></div></div>
            <svg class="c-arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
          </a>
          <?php endif; ?>
          <?php if (!empty($portfolio['email'])): ?>
          <a class="c-card" href="mailto:<?= htmlspecialchars($portfolio['email']) ?>">
            <div class="c-card-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--acc2)" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div>
            <div><div class="c-card-lbl">Email</div><div class="c-card-val"><?= htmlspecialchars($portfolio['email']) ?></div></div>
            <svg class="c-arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
          </a>
          <?php endif; ?>
          <?php if (!empty($portfolio['whatsapp'])): $wc2=preg_replace('/\D/','',$portfolio['whatsapp']); ?>
          <a class="c-card" href="https://wa.me/<?= $wc2 ?>" target="_blank" rel="noopener">
            <div class="c-card-icon gr"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#25d366" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg></div>
            <div><div class="c-card-lbl">WhatsApp</div><div class="c-card-val"><?= htmlspecialchars($portfolio['whatsapp']) ?></div></div>
            <svg class="c-arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
          </a>
          <?php endif; ?>
          <?php if (!empty($portfolio['localisation'])): ?>
          <div class="c-card" style="cursor:default;">
            <div class="c-card-icon am"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--em)" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg></div>
            <div><div class="c-card-lbl">Localisation</div><div class="c-card-val"><?= htmlspecialchars($portfolio['localisation']) ?></div></div>
          </div>
          <?php endif; ?>

          <?php if (!empty($portfolio['facebook'])||!empty($portfolio['instagram'])||!empty($portfolio['linkedin'])||!empty($portfolio['tiktok'])||!empty($portfolio['youtube'])): ?>
          <div class="c-sep"></div>
          <div class="c-soc-lbl">Retrouvez-moi sur les réseaux</div>
          <div class="c-soc-row">
            <?php if (!empty($portfolio['facebook'])): $u=str_starts_with($portfolio['facebook'],'http')?$portfolio['facebook']:'https://'.$portfolio['facebook']; ?>
            <a class="c-soc-btn" href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg>Facebook</a>
            <?php endif; ?>
            <?php if (!empty($portfolio['instagram'])): $u=str_starts_with($portfolio['instagram'],'http')?$portfolio['instagram']:'https://instagram.com/'.ltrim($portfolio['instagram'],'@'); ?>
            <a class="c-soc-btn" href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>Instagram</a>
            <?php endif; ?>
            <?php if (!empty($portfolio['linkedin'])): $u=str_starts_with($portfolio['linkedin'],'http')?$portfolio['linkedin']:'https://'.$portfolio['linkedin']; ?>
            <a class="c-soc-btn" href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg>LinkedIn</a>
            <?php endif; ?>
            <?php if (!empty($portfolio['tiktok'])): $u=str_starts_with($portfolio['tiktok'],'http')?$portfolio['tiktok']:'https://tiktok.com/@'.ltrim($portfolio['tiktok'],'@'); ?>
            <a class="c-soc-btn" href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"/></svg>TikTok</a>
            <?php endif; ?>
            <?php if (!empty($portfolio['youtube'])): $u=str_starts_with($portfolio['youtube'],'http')?$portfolio['youtube']:'https://'.$portfolio['youtube']; ?>
            <a class="c-soc-btn" href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22.54 6.42A2.78 2.78 0 0020.83 4.7C19.25 4.25 12 4.25 12 4.25S4.75 4.25 3.17 4.7A2.78 2.78 0 001.46 6.42 29 29 0 001 12a29 29 0 00.46 5.58A2.78 2.78 0 003.17 19.3C4.75 19.75 12 19.75 12 19.75s7.25 0 8.83-.45a2.78 2.78 0 001.71-1.72A29 29 0 0023 12a29 29 0 00-.46-5.58z"/><polygon points="9.75 15.02 15.5 12 9.75 8.98 9.75 15.02" fill="currentColor" stroke="none"/></svg>YouTube</a>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php
  $ftFacebook  = !empty($portfolio['facebook'])  ? (str_starts_with($portfolio['facebook'],'http') ? $portfolio['facebook'] : 'https://'.$portfolio['facebook']) : '';
  $ftInstagram = !empty($portfolio['instagram']) ? (str_starts_with($portfolio['instagram'],'http') ? $portfolio['instagram'] : 'https://instagram.com/'.ltrim($portfolio['instagram'],'@')) : '';
  $ftLinkedin  = !empty($portfolio['linkedin'])  ? (str_starts_with($portfolio['linkedin'],'http') ? $portfolio['linkedin'] : 'https://'.$portfolio['linkedin']) : '';
  $ftBioTxt    = strip_tags($portfolio['bio'] ?? '');
?>
<footer class="footer">
  <?php if (!empty($portfolio['telephone']) || !empty($portfolio['email']) || !empty($portfolio['whatsapp'])): ?>
  <div class="footer-cta">
    <div class="footer-cta-title">Prêt à démarrer<br>votre <em>projet</em> ?</div>
    <p class="footer-cta-sub">Contactez-moi dès aujourd'hui et transformons votre vision en réalité.</p>
    <a href="#contact" class="btn-primary" style="display:inline-flex;">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
      Me contacter
    </a>
  </div>
  <?php endif; ?>
  <div class="footer-main">
    <div class="footer-main-inner">
      <div class="footer-grid">
        <div class="footer-brand-col">
          <div class="footer-logo"><?= $fullName ?: 'Portfolio' ?></div>
          <?php if ($titre): ?><div class="footer-role"><?= $titre ?></div><?php endif; ?>
          <?php if ($ftBioTxt): ?><p class="footer-bio"><?= htmlspecialchars(mb_substr($ftBioTxt,0,120)) ?><?= mb_strlen($ftBioTxt)>120?'…':'' ?></p><?php endif; ?>
          <?php if ($ftFacebook || $ftInstagram || $ftLinkedin): ?>
          <div class="footer-socials">
            <?php if ($ftFacebook): ?><a href="<?= htmlspecialchars($ftFacebook) ?>" target="_blank" rel="noopener" class="footer-social-btn"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg></a><?php endif; ?>
            <?php if ($ftInstagram): ?><a href="<?= htmlspecialchars($ftInstagram) ?>" target="_blank" rel="noopener" class="footer-social-btn"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a><?php endif; ?>
            <?php if ($ftLinkedin): ?><a href="<?= htmlspecialchars($ftLinkedin) ?>" target="_blank" rel="noopener" class="footer-social-btn"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg></a><?php endif; ?>
          </div>
          <?php endif; ?>
        </div>
        <div class="footer-nav-col">
          <div class="footer-col-title">Navigation</div>
          <div class="footer-links">
            <?php if ($bio): ?><a href="#about">À propos</a><?php endif; ?>
            <?php if (!empty($portfolio['competences']) || !empty($portfolio['langues'])): ?><a href="#competences">Compétences</a><?php endif; ?>
            <?php if (!empty($portfolio['pourquoi_moi'])): ?><a href="#why">Atouts</a><?php endif; ?>
            <?php if (!empty($portfolio['formations']) || !empty($portfolio['experiences'])): ?><a href="#parcours">Parcours</a><?php endif; ?>
            <?php if (!empty($portfolio['projets'])): ?><a href="#projets">Projets</a><?php endif; ?>
            <?php if (!empty($portfolio['services'])): ?><a href="#services">Services</a><?php endif; ?>
            <?php if (!empty($portfolio['formations_proposees'])): ?><a href="#formations">Formations</a><?php endif; ?>
            <?php if (!empty($portfolio['temoignages'])): ?><a href="#temoignages">Avis</a><?php endif; ?>
            <?php if (!empty($portfolio['faq'])): ?><a href="#faq">FAQ</a><?php endif; ?>
          </div>
        </div>
        <div class="footer-contact-col">
          <div class="footer-col-title">Contact</div>
          <?php if (!empty($portfolio['telephone'])): ?><div class="footer-contact-item"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81a19.79 19.79 0 01-3.07-8.68A2 2 0 012.18 1h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 7.91a16 16 0 006.72 6.72l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg><?= htmlspecialchars($portfolio['telephone']) ?></div><?php endif; ?>
          <?php if (!empty($portfolio['email'])): ?><div class="footer-contact-item"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg><?= htmlspecialchars($portfolio['email']) ?></div><?php endif; ?>
          <?php if (!empty($portfolio['localisation'])): ?><div class="footer-contact-item"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg><?= htmlspecialchars($portfolio['localisation']) ?></div><?php endif; ?>
        </div>
        <?php if (!empty($portfolio['services'])): ?>
        <div class="footer-svc-col">
          <div class="footer-col-title">Services</div>
          <div class="footer-links">
            <?php foreach (array_slice($portfolio['services'],0,5) as $sv): $sn = is_array($sv)?($sv['titre']??$sv['nom']??''):(string)$sv; if(!$sn) continue; ?>
            <a href="#services"><?= htmlspecialchars($sn) ?></a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>
      <div class="footer-bottom">
        <div class="footer-note">© <?= date('Y') ?> <span><?= $fullName ?></span> — Tous droits réservés</div>
        <div class="footer-note">Propulsé par <a href="<?= htmlspecialchars((defined('BASE_PATH') ? BASE_PATH : '') . '/') ?>" class="footer-powered-link"><?= htmlspecialchars(defined('APP_NAME') ? (string) APP_NAME : 'PortfolioHub') ?></a></div>
      </div>
    </div>
  </div>
</footer>

<!-- ══ MODALS ══ -->
<div class="u-modal" id="videoModal" onclick="if(event.target===this)closeVideoModal()">
  <div class="vm-inner">
    <div class="vm-head"><div class="vm-title" id="vmTitle"></div><button class="vm-close" onclick="closeVideoModal()">✕</button></div>
    <div class="vm-player" id="vmPlayer"></div>
  </div>
</div>

<div class="u-modal" id="projectModal" onclick="if(event.target===this)closeProjectModal()">
  <div class="pm-inner">
    <button class="modal-close-x" onclick="closeProjectModal()">✕</button>
    <div class="pm-img-wrap" id="pmImgWrap">
      <div id="pmImg"></div>
      <button class="pm-tab-btn" id="pmTabBtn" onclick="openProjectImageInNewTab()" type="button" style="display:none;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6M15 3h6v6M10 14L21 3"/></svg>
        Nouvel onglet
      </button>
      <button class="pm-nav-btn prev" id="pmPrevBtn" onclick="pmGalleryNav(-1)" type="button">‹</button>
      <button class="pm-nav-btn next" id="pmNextBtn" onclick="pmGalleryNav(1)" type="button">›</button>
      <div class="pm-counter" id="pmCounter" style="display:none;"></div>
    </div>
    <div class="pm-body">
      <h3 class="pm-title" id="pmTitle"></h3>
      <p class="pm-desc" id="pmDesc"></p>
      <div class="pm-actions" id="pmActions"></div>
    </div>
  </div>
</div>

<div class="u-modal" id="formationModal" onclick="if(event.target===this)closeFormationModal()">
  <div class="fm-inner">
    <button class="modal-close-x" onclick="closeFormationModal()">✕</button>
    <div id="fmImg"></div>
    <div class="fm-body">
      <div style="margin-bottom:14px;"><span class="section-tag">Formation disponible</span></div>
      <h3 class="fm-title" id="fmTitle"></h3>
      <p class="fm-desc" id="fmDesc"></p>
      <div class="fm-price-box" id="fmPriceBox" style="display:none;">
        <div><div class="fm-price-lbl">Tarif</div><div class="fm-price-val" id="fmPrice"></div></div>
        <div style="margin-left:auto;font-size:.8rem;color:var(--txt3);">Formation complète</div>
      </div>
      <div class="fm-actions" id="fmActions"></div>
    </div>
  </div>
</div>

<div class="u-modal" id="imageModal" onclick="if(event.target===this)closeImageModal()">
  <div class="im-inner">
    <button class="im-tab-btn" id="imTabBtn" onclick="openImageInNewTab()" type="button">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6M15 3h6v6M10 14L21 3"/></svg>
      Nouvel onglet
    </button>
    <button class="im-close-x" onclick="closeImageModal()">✕</button>
    <button class="im-nav-btn prev" id="imPrevBtn" onclick="imGalleryNav(-1)" type="button">‹</button>
    <button class="im-nav-btn next" id="imNextBtn" onclick="imGalleryNav(1)" type="button">›</button>
    <img id="imImg" src="" alt="Document">
    <div class="im-counter" id="imCounter" style="display:none;"></div>
  </div>
</div>

<div class="u-modal" id="liveModal" onclick="if(event.target===this)closeLiveModal()">
  <div class="lm-inner">
    <div class="lm-head">
      <div class="lm-title" id="lmTitle"></div>
      <span class="lm-hint">Si l'aperçu ne s'affiche pas, ouvrez le site dans un nouvel onglet</span>
      <button class="lm-tab-btn" id="lmTabBtn" onclick="openLiveInNewTab()" type="button">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6M15 3h6v6M10 14L21 3"/></svg>
        Ouvrir dans un nouvel onglet
      </button>
      <button class="lm-close" onclick="closeLiveModal()" type="button">✕</button>
    </div>
    <div class="lm-frame-wrap">
      <div class="lm-loader" id="lmLoader"><span></span><em>Chargement de l'aperçu…</em></div>
      <iframe id="lmFrame" src="" title="Aperçu du projet" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
    </div>
  </div>
</div>

<script>
/* PROGRESS BAR */
const pbar=document.getElementById('pbar');
window.addEventListener('scroll',()=>{const h=document.documentElement.scrollHeight-window.innerHeight;pbar.style.width=(h>0?window.scrollY/h*100:0)+'%';},{passive:true});

/* NAV SCROLL */
const mainNav=document.getElementById('mainNav');
window.addEventListener('scroll',()=>mainNav.classList.toggle('scrolled',window.scrollY>80),{passive:true});

/* ACTIVE NAV */
const allNavLinks=document.querySelectorAll('[data-sec]');
const allSections=document.querySelectorAll('section[id]');
const secObs=new IntersectionObserver(entries=>{
  entries.forEach(e=>{
    if(e.isIntersecting){
      const id=e.target.id;
      allNavLinks.forEach(a=>a.classList.toggle('active',a.dataset.sec===id));
    }
  });
},{rootMargin:'-35% 0px -35% 0px',threshold:0});
allSections.forEach(s=>secObs.observe(s));

/* MOBILE MENU */
function toggleMN(){
  const m=document.getElementById('mnav'),b=document.getElementById('burger');
  m.classList.toggle('open');b.classList.toggle('open');
  document.body.style.overflow=m.classList.contains('open')?'hidden':'';
}
function closeMN(){
  document.getElementById('mnav').classList.remove('open');
  document.getElementById('burger').classList.remove('open');
  document.body.style.overflow='';
}

/* Auto-fit du pill-nav : bascule en hamburger dès qu'il risque de dépasser l'écran */
function rasCheckNavFit(){
  const nav=document.getElementById('mainNav');
  if(!nav) return;
  if(window.innerWidth<=768) return; // déjà géré par le CSS mobile
  nav.classList.remove('nav-compact');
  const safety=32;
  if(nav.scrollWidth+safety>window.innerWidth){ nav.classList.add('nav-compact'); }
}
rasCheckNavFit();
window.addEventListener('resize',rasCheckNavFit);
window.addEventListener('load',rasCheckNavFit);
if(document.fonts&&document.fonts.ready){ document.fonts.ready.then(rasCheckNavFit); }

/* REVEAL */
const ro=new IntersectionObserver(entries=>{entries.forEach(e=>{if(e.isIntersecting){e.target.classList.add('vis');ro.unobserve(e.target);}});},{threshold:.1,rootMargin:'0px 0px -40px 0px'});
document.querySelectorAll('.reveal').forEach(el=>ro.observe(el));

/* SMOOTH SCROLL */
document.querySelectorAll('a[href^="#"]').forEach(a=>{a.addEventListener('click',e=>{const t=document.querySelector(a.getAttribute('href'));if(t){e.preventDefault();t.scrollIntoView({behavior:'smooth',block:'start'});}});});

/* LOCK/UNLOCK */
function lockScroll(){document.body.style.overflow='hidden';}
function unlockScroll(){document.body.style.overflow='';}
document.addEventListener('keydown',e=>{
  if(e.key==='Escape'){closeVideoModal();closeProjectModal();closeFormationModal();closeImageModal();closeLiveModal();return;}
  if(e.key==='ArrowLeft'){
    if(document.getElementById('imageModal').classList.contains('open'))imGalleryNav(-1);
    else if(document.getElementById('projectModal').classList.contains('open'))pmGalleryNav(-1);
  }
  if(e.key==='ArrowRight'){
    if(document.getElementById('imageModal').classList.contains('open'))imGalleryNav(1);
    else if(document.getElementById('projectModal').classList.contains('open'))pmGalleryNav(1);
  }
});

/* VIDEO MODAL */
function getEmbed(url){
  if(!url)return null;
  url=String(url).trim();
  if(url.startsWith('//'))url='https:'+url;
  else if(url[0]!=='/'&&!/^https?:\/\//i.test(url))url='https://'+url;
  if(url[0]==='/'||/\.(mp4|webm|ogg|mov|m4v)(\?.*)?$/i.test(url))return{type:'video',src:url};
  let m;
  if((m=url.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?(?:[^#]*&)?v=|shorts\/|embed\/|live\/))([a-zA-Z0-9_-]{11})/)))
    return{type:'iframe',src:`https://www.youtube.com/embed/${m[1]}?autoplay=1&rel=0`,vertical:/youtube\.com\/shorts\//i.test(url)};
  if((m=url.match(/vimeo\.com\/(?:.*?\/)?(\d{5,})/)))
    return{type:'iframe',src:`https://player.vimeo.com/video/${m[1]}?autoplay=1`};
  if((m=url.match(/dailymotion\.com\/video\/([a-zA-Z0-9]+)/)))
    return{type:'iframe',src:`https://www.dailymotion.com/embed/video/${m[1]}?autoplay=1`};
  if((m=url.match(/instagram\.com\/(?:[^\/?#]+\/)?(p|reels?|tv)\/([A-Za-z0-9_-]+)/i))){
    const k=m[1].toLowerCase()==='reels'?'reel':m[1].toLowerCase();
    return{type:'iframe',src:`https://www.instagram.com/${k}/${m[2]}/embed/`,vertical:true,extra:130};
  }
  if((m=url.match(/tiktok\.com\/(?:@[^\/?#]*\/(?:video|photo)\/|embed\/v2\/|player\/v1\/|v\/)(\d{8,})/i)))
    return{type:'iframe',src:`https://www.tiktok.com/player/v1/${m[1]}?autoplay=1&rel=0&description=0`,vertical:true};
  if(/^https?:\/\/([a-z0-9-]+\.)*(facebook\.com|fb\.watch|fb\.com)\//i.test(url))
    return{type:'iframe',src:'https://www.facebook.com/plugins/video.php?href='+encodeURIComponent(url)+'&show_text=false&autoplay=true&t=0',vertical:/\/reels?\/|\/share\/r\//i.test(url)};
  if((m=url.match(/(?:drive\.google\.com\/(?:file\/d\/|open\?id=|uc\?(?:[^#]*&)?id=)|docs\.google\.com\/file\/d\/)([A-Za-z0-9_-]+)/)))
    return{type:'iframe',src:`https://drive.google.com/file/d/${m[1]}/preview`};
  return{type:'link',url:url};
}
/* Dimensions (px) d'un lecteur selon son format, pour que la vidéo tienne en entier à l'écran */
function fitVideoSize(e,maxW,availW,availH){
  if(e.vertical){const x=e.extra||0;const w=Math.min(maxW,480,availW,Math.max(180,(availH-x)*9/16));return{w:Math.round(w),h:Math.round(w*16/9+x)};}
  const w=Math.min(maxW,availW,availH*16/9);return{w:Math.round(w),h:Math.round(w*9/16)};
}
function linkFallbackHtml(url){
  const a=document.createElement('div');a.className='vm-fallback';
  const p=document.createElement('p');p.textContent='Cette vidéo ne peut pas être lue directement ici.';
  const l=document.createElement('a');l.target='_blank';l.rel='noopener';l.textContent='Ouvrir la vidéo';l.href=/^https?:\/\//i.test(url)?url:'#';
  a.appendChild(p);a.appendChild(l);return a;
}
const IFRAME_ALLOW='autoplay; clipboard-write; encrypted-media; picture-in-picture; fullscreen';
/* Lecture "sur place" : remplace la miniature d'une carte par le lecteur */
function playInlineVideo(btn){
  const src=btn.dataset.src;if(!src)return;
  const f=document.createElement('iframe');
  f.src=src+(src.indexOf('?')>-1?'&':'?')+'autoplay=1';
  f.title=btn.dataset.title||'Vidéo du projet';
  f.allowFullscreen=true;f.setAttribute('allow',IFRAME_ALLOW);f.setAttribute('frameborder','0');
  btn.parentNode.replaceChild(f,btn);
}
function toggleFaqItem(el){
  const wasOpen=el.classList.contains('open');
  document.querySelectorAll('.faq-item').forEach(i=>i.classList.remove('open'));
  if(!wasOpen)el.classList.add('open');
}
function openVideoModal(url,titre){
  const modal=document.getElementById('videoModal'),player=document.getElementById('vmPlayer');
  document.getElementById('vmTitle').textContent=titre||'';
  player.innerHTML='';
  const e=getEmbed(url);
  const vin=modal.querySelector('.vm-inner');
  vin.style.maxWidth='';player.style.paddingTop='';player.style.height='';
  if(!e){player.style.paddingTop='0';player.innerHTML='<div style="padding:40px;text-align:center;color:var(--txt3)">Vidéo non disponible</div>';}
  else if(e.type==='link'){player.style.paddingTop='0';player.appendChild(linkFallbackHtml(e.url));}
  else if(e.type==='iframe'){
    /* Taille adaptée au format (paysage / portrait) : la vidéo est visible en entier */
    const sz=fitVideoSize(e,1100,window.innerWidth-48,window.innerHeight-48-64);
    vin.style.maxWidth=(sz.w+2)+'px';player.style.paddingTop='0';player.style.height=sz.h+'px';
    const f=document.createElement('iframe');f.src=e.src;f.allowFullscreen=true;f.setAttribute('allow',IFRAME_ALLOW);player.appendChild(f);
  }
  else{
    player.style.paddingTop='0';
    const v=document.createElement('video');v.src=e.src;v.autoplay=true;v.controls=true;v.playsInline=true;
    v.style.cssText='position:static;display:block;width:100%;height:auto;max-height:'+Math.round(window.innerHeight-48-64)+'px;object-fit:contain;background:#000;';
    v.addEventListener('loadedmetadata',function(){
      if(!v.videoWidth||!v.videoHeight)return;
      const r=v.videoWidth/v.videoHeight,maxH=window.innerHeight-48-64;
      vin.style.maxWidth=(Math.round(Math.min(1100,window.innerWidth-48,maxH*r))+2)+'px';
    });
    player.appendChild(v);
  }
  modal.classList.add('open');lockScroll();
}
function closeVideoModal(){
  const modal=document.getElementById('videoModal'),player=document.getElementById('vmPlayer');
  modal.classList.remove('open');unlockScroll();
  const f=player.querySelector('iframe');if(f)f.src='';
  const v=player.querySelector('video');if(v){v.pause();v.src='';}
  player.innerHTML='';
  player.style.height='';player.style.paddingTop='';
  const vi=modal.querySelector('.vm-inner');if(vi)vi.style.maxWidth='';
}

/* PROJECT MODAL */
let pmGallery=[],pmGalleryIdx=0;
function pmRenderVideo(url){
  const imgEl=document.getElementById('pmImg');
  const e=getEmbed(url);if(!e){pmRenderImg();return;}
  const wrap=document.createElement('div');wrap.className='pm-video'+(e.vertical?' is-vertical':'');
  if(e.type==='link'){wrap.style.aspectRatio='auto';wrap.appendChild(linkFallbackHtml(e.url));imgEl.innerHTML='';imgEl.appendChild(wrap);
    ['pmTabBtn','pmPrevBtn','pmNextBtn','pmCounter'].forEach(id=>{document.getElementById(id).style.display='none';});return;}
  if(e.vertical){const sz=fitVideoSize(e,480,imgEl.clientWidth||window.innerWidth-48,window.innerHeight*0.62);wrap.style.width=sz.w+'px';wrap.style.height=sz.h+'px';}
  if(e.type==='iframe'){const f=document.createElement('iframe');f.src=e.src;f.allowFullscreen=true;f.setAttribute('allow',IFRAME_ALLOW);f.setAttribute('frameborder','0');wrap.appendChild(f);}
  else{const v=document.createElement('video');v.src=e.src;v.controls=true;v.playsInline=true;v.preload='metadata';
    v.addEventListener('loadedmetadata',function(){
      if(!v.videoWidth||!v.videoHeight)return;
      const r=Math.max(.5,Math.min(v.videoWidth/v.videoHeight,2.4));
      const availW=imgEl.clientWidth||window.innerWidth-48,maxH=window.innerHeight*0.62;
      const w=Math.min(availW,r*maxH,r<0.95?480:availW);
      wrap.classList.toggle('is-vertical',r<0.95);
      wrap.style.width=Math.round(w)+'px';wrap.style.height=Math.round(w/r)+'px';wrap.style.aspectRatio='auto';
    });
    wrap.appendChild(v);}
  imgEl.innerHTML='';imgEl.appendChild(wrap);
  ['pmTabBtn','pmPrevBtn','pmNextBtn','pmCounter'].forEach(id=>{document.getElementById(id).style.display='none';});
}
function pmClearVideo(){
  const imgEl=document.getElementById('pmImg');
  const f=imgEl.querySelector('iframe');if(f)f.src='';
  const v=imgEl.querySelector('video');if(v){v.pause();v.removeAttribute('src');v.load();}
  if(f||v)imgEl.innerHTML='';
}
function pmRenderImg(){
  ['pmPrevBtn','pmNextBtn'].forEach(id=>{document.getElementById(id).style.display='';});
  const imgEl=document.getElementById('pmImg');
  const tabBtn=document.getElementById('pmTabBtn');
  const prevBtn=document.getElementById('pmPrevBtn'),nextBtn=document.getElementById('pmNextBtn');
  const counter=document.getElementById('pmCounter');
  if(pmGallery.length){
    imgEl.innerHTML=`<img class="pm-img" src="${pmGallery[pmGalleryIdx]}" alt="">`;
    tabBtn.style.display='flex';
    const multi=pmGallery.length>1;
    prevBtn.disabled=!multi;nextBtn.disabled=!multi;
    counter.style.display=multi?'block':'none';
    if(multi)counter.textContent=(pmGalleryIdx+1)+' / '+pmGallery.length;
  }else{
    imgEl.innerHTML='<div class="pm-img-ph"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>';
    tabBtn.style.display='none';prevBtn.disabled=true;nextBtn.disabled=true;counter.style.display='none';
  }
}
function pmGalleryNav(dir){
  if(pmGallery.length<2)return;
  pmGalleryIdx=(pmGalleryIdx+dir+pmGallery.length)%pmGallery.length;
  pmRenderImg();
}
function openProjectImageInNewTab(){
  if(pmGallery.length)window.open(pmGallery[pmGalleryIdx],'_blank');
}
function openProjectModal(data){
  document.getElementById('pmTitle').textContent=data.titre||'';
  document.getElementById('pmDesc').textContent=data.description||'';
  pmGallery=Array.isArray(data.photos)?data.photos:[];
  pmGalleryIdx=0;
  /* Priorité vidéo : si une vidéo existe, on l'affiche d'abord, les photos passent derrière un bouton */
  if(data.video)pmRenderVideo(data.video);else pmRenderImg();
  const actEl=document.getElementById('pmActions');actEl.innerHTML='';
  if(data.video&&pmGallery.length){const ph=document.createElement('button');ph.type='button';ph.className='btn-ghost';ph.innerHTML='<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg> Voir les photos ('+pmGallery.length+')';ph.onclick=()=>{const g=pmGallery.slice();closeProjectModal();openImageModal(g);};actEl.appendChild(ph);}
  if(data.lien){const a=document.createElement('button');a.type='button';a.className='btn-primary';a.innerHTML='<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M10 13a5 5 0 007.07 0l2.83-2.83a5 5 0 00-7.07-7.07l-1.41 1.41"/><path d="M14 11a5 5 0 00-7.07 0L4.1 13.83a5 5 0 007.07 7.07l1.41-1.41"/></svg> Voir en ligne';a.onclick=()=>{closeProjectModal();openLiveModal(data.lien,data.titre);};actEl.appendChild(a);}
  if(!data.lien&&!data.video&&!pmGallery.length)actEl.innerHTML='<span style="font-size:.85rem;color:var(--txt3)">Aucun lien disponible.</span>';
  document.getElementById('projectModal').classList.add('open');lockScroll();
}
function closeProjectModal(){document.getElementById('projectModal').classList.remove('open');unlockScroll();pmClearVideo();}

/* FORMATION MODAL */
function openFormationModal(data){
  /* Si un lien (site) existe pour ce programme, on charge directement le site
     dans la popup plein écran au lieu d'afficher la fiche détaillée. */
  if(data.lien){openLiveModal(data.lien,data.titre);return;}
  document.getElementById('fmTitle').textContent=data.titre||'';
  document.getElementById('fmDesc').textContent=data.description||'Contactez-nous pour en savoir plus.';
  const imgEl=document.getElementById('fmImg');
  imgEl.innerHTML=data.img?`<img class="fm-img" src="${data.img}" alt="${data.titre}">`:'<div class="fm-img-ph"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg></div>';
  const pb=document.getElementById('fmPriceBox'),pv=document.getElementById('fmPrice');
  if(data.prix){pv.textContent=data.prix;pb.style.display='flex';}else{pb.style.display='none';}
  const actEl=document.getElementById('fmActions');actEl.innerHTML='';
  if(data.lien){const a=document.createElement('a');a.href=data.lien;a.target='_blank';a.rel='noopener';a.className='btn-primary';a.innerHTML='<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg> S\'inscrire maintenant';actEl.appendChild(a);}
  if(data.wa){const a=document.createElement('a');a.href=`https://wa.me/${data.wa}?text=${data.wa_msg}`;a.target='_blank';a.rel='noopener';a.className='btn-ghost';a.innerHTML='<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg> Nous contacter sur WhatsApp';actEl.appendChild(a);}
  else if(data.email&&!data.lien){const a=document.createElement('a');a.href=`mailto:${data.email}?subject=${data.mail_subj}`;a.className='btn-ghost';a.innerHTML='<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg> Par email';actEl.appendChild(a);}
  document.getElementById('formationModal').classList.add('open');lockScroll();
}
function closeFormationModal(){document.getElementById('formationModal').classList.remove('open');unlockScroll();}

/* IMAGE MODAL */
let imGallery=[],imGalleryIdx=0;
function imRenderImg(){
  document.getElementById('imImg').src=imGallery[imGalleryIdx]||'';
  const prevBtn=document.getElementById('imPrevBtn'),nextBtn=document.getElementById('imNextBtn');
  const counter=document.getElementById('imCounter');
  const multi=imGallery.length>1;
  prevBtn.disabled=!multi;nextBtn.disabled=!multi;
  counter.style.display=multi?'block':'none';
  if(multi)counter.textContent=(imGalleryIdx+1)+' / '+imGallery.length;
}
function imGalleryNav(dir){
  if(imGallery.length<2)return;
  imGalleryIdx=(imGalleryIdx+dir+imGallery.length)%imGallery.length;
  imRenderImg();
}
function openImageInNewTab(){
  if(imGallery.length)window.open(imGallery[imGalleryIdx],'_blank');
}
function openImageModal(src){
  imGallery=Array.isArray(src)?src:[src];
  imGalleryIdx=0;
  imRenderImg();
  document.getElementById('imageModal').classList.add('open');lockScroll();
}
function closeImageModal(){document.getElementById('imageModal').classList.remove('open');unlockScroll();setTimeout(()=>document.getElementById('imImg').src='',300);}

/* LIVE PREVIEW MODAL ("En ligne") */
let lmUrl='';
function openLiveModal(url,titre){
  if(!url)return;
  lmUrl=url;
  document.getElementById('lmTitle').textContent=titre||'Aperçu du projet';
  const frame=document.getElementById('lmFrame'),loader=document.getElementById('lmLoader');
  loader.classList.remove('hide');
  frame.onload=()=>loader.classList.add('hide');
  frame.src=url;
  document.getElementById('liveModal').classList.add('open');lockScroll();
}
function closeLiveModal(){
  const modal=document.getElementById('liveModal');
  if(!modal.classList.contains('open'))return;
  modal.classList.remove('open');unlockScroll();
  const frame=document.getElementById('lmFrame');
  document.getElementById('lmLoader').classList.remove('hide');
  setTimeout(()=>{frame.src='';},300);
}
function openLiveInNewTab(){
  if(lmUrl)window.open(lmUrl,'_blank','noopener');
}
</script>
<?php pf_video_inline_assets(['accent'=>'var(--acc)','accent2'=>'var(--acc2)','tall_css'=>'.proj-thumb .pfi-img{transform:none}.proj-card:hover .proj-thumb .pfi-img{transform:scale(1.03)}']); ?>
<script>
/* Cadres vidéo (projets + témoignages) : le cadre épouse le format réel de la vidéo — portrait, carré ou paysage. */
(function(){
  var SEL='.proj-thumb-video,.testi-media';
  function fit(v){
    var box=v.closest&&v.closest(SEL); if(!box||!v.videoWidth||!v.videoHeight) return;
    var r=Math.max(.5,Math.min(v.videoWidth/v.videoHeight,2.4));
    box.style.setProperty('--pfi-ar',r.toFixed(4));
    box.classList.toggle('is-vert',r<0.95);
  }
  document.addEventListener('loadedmetadata',function(e){ if(e.target&&e.target.tagName==='VIDEO') fit(e.target); },true);
  document.querySelectorAll('.pfi-file').forEach(function(v){ if(v.readyState>=1) fit(v); });
})();
</script>
<?php require app_path('Support/Legacy/testi_zoom.php'); ?>
<?php require app_path('Support/Legacy/project_photo_zoom.php'); ?>
</body>
</html>
