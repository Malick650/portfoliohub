<?php
/**
 * Modèle : marron — « Mur de lin » (D-065, 26/12/2026)
 * Fond lin, encre brune, une seule police fine, images flottantes. Une mise en scène propre à chaque section,
 * jouée par public/js/portfolio-marron.js. Sans JavaScript ou sans animation, tout le contenu reste visible.
 * Couleurs, police, marges : variables ci-dessous, reprises par App\Support\Portfolio\PortfolioDesign.
 */
require resource_path('views/portfolio/_commun.php');

// Images flottantes de l'ouverture et du contact : photos des projets, formations, portrait ; les compétences complètent
$tuiles = [];
foreach ($portfolio['projets'] as $p) foreach ((array) ($p['photos'] ?? []) as $ph) if (is_string($ph) && $ph !== '') $tuiles[] = ['i' => $src($ph)];
foreach ($portfolio['formations_proposees'] as $fp) if (is_array($fp) && $imgFormation($fp) !== '') $tuiles[] = ['i' => $imgFormation($fp)];
if ($photo !== '') $tuiles[] = ['i' => $photo];
$tuiles = array_slice(array_values(array_unique($tuiles, SORT_REGULAR)), 0, 24);
if (count($tuiles) < 8) {
    $mots = [];
    foreach ($portfolio['competences'] as $c) $mots[] = $mot($c);
    foreach ($portfolio['services'] as $s) $mots[] = $mot($s, 'titre');
    foreach (array_slice(array_filter($mots, fn($m) => $m !== '' && mb_strlen($m) <= 22), 0, 12) as $m) $tuiles[] = ['m' => $m];
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?= $entete('Host+Grotesk:wght@300;400;500;600') ?><style>
:root{
  --bg:#f7f5f3; --paper:#ffffff;
  --ink:#24150d; --stone:#6f625b;
  --ac:#4a2c1d; --ac2:#6b442f;
  --line:color-mix(in srgb,var(--ink) 14%,transparent);
  --r:16px; --r-sm:12px;
  --fd:'Host Grotesk',Arial,sans-serif;
  --fb:'Host Grotesk',Arial,sans-serif;
  --ease:cubic-bezier(.16,1,.3,1);
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth;-webkit-text-size-adjust:100%}
body{font-family:var(--fb);font-size:17px;line-height:1.55;font-weight:400;letter-spacing:-.011em;background:var(--bg);color:var(--ink);overflow-x:clip;-webkit-font-smoothing:antialiased}
img{display:block;max-width:100%}
a{color:inherit;text-decoration:none}
button{font:inherit;color:inherit;background:none;border:0;cursor:pointer}
ul,ol{list-style:none}
:focus-visible{outline:2px solid var(--ac);outline-offset:4px;border-radius:6px}
.sr{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%);white-space:nowrap}

.sec{position:relative;padding:clamp(76px,11vw,168px) clamp(20px,4vw,56px);scroll-margin-top:0}
.in{max-width:1280px;margin:0 auto}
.sec-title{font-family:var(--fd);font-size:clamp(36px,5.6vw,80px);font-weight:400;line-height:1.02;letter-spacing:-.05em;text-wrap:balance;overflow-wrap:break-word}
.sec>.in>.sec-title{margin-bottom:clamp(36px,5vw,80px)}

.bt{display:inline-flex;align-items:center;justify-content:center;gap:10px;min-height:54px;padding:14px 26px;border:1px solid var(--ac);border-radius:16px;background:var(--ac);color:#fff;font-weight:500;line-height:1.2;transition:background .3s,color .3s,transform .5s var(--ease)}
.bt:hover{background:var(--ac2);border-color:var(--ac2)}
.bt:active{transform:scale(.97)}
.bt-2{background:var(--paper);color:var(--ink);border-color:var(--line)}
.bt-2:hover{background:var(--ink);color:var(--bg);border-color:var(--ink)}
.bt-s{min-height:44px;padding:10px 18px;font-size:15px}

/* ── Navigation : une pastille flottante ── */
.nav{position:fixed;z-index:60;top:16px;left:50%;transform:translateX(-50%);display:flex;align-items:center;gap:6px;width:max-content;max-width:calc(100vw - 24px);padding:6px 6px 6px 20px;border:1px solid var(--line);border-radius:999px;background:color-mix(in srgb,var(--paper) 88%,transparent);backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);transition:transform .6s var(--ease)}
.nav.cache{transform:translate(-50%,-160%)}
.nav:focus-within{transform:translateX(-50%)}
.nav-nom{max-width:200px;margin-right:10px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:500}
.nav-l{display:flex}
.nav-l a{padding:9px 11px;border-radius:999px;color:var(--stone);font-size:15px;white-space:nowrap;transition:color .2s}
.nav-l a:hover{color:var(--ink)}
.nav-cta{display:inline-flex;align-items:center;min-height:42px;padding:8px 20px;border-radius:999px;background:var(--ac);color:#fff;font-size:15px;font-weight:500;white-space:nowrap}
.nav-m{display:none;min-height:42px;padding:8px 14px;border-radius:999px;font-size:15px;font-weight:500}
.volet{position:fixed;inset:0;z-index:55;display:flex;flex-direction:column;justify-content:center;gap:2px;padding:90px 24px 40px;overflow-y:auto;background:var(--bg);opacity:0;visibility:hidden;transition:opacity .35s,visibility .35s}
.volet.ouvert{opacity:1;visibility:visible}
.volet a{padding:7px 0;font-family:var(--fd);font-size:clamp(30px,9vw,46px);line-height:1.1;letter-spacing:-.045em}

/* ── Ouverture et contact : images en cercle ── */
/* fixe : la section est plus haute que l'écran, le défilement avance dans le nuage */
.hero{position:relative}
.hero-s{position:relative;display:grid;place-items:center;min-height:100vh;min-height:100svh;padding:110px 20px 90px;overflow:hidden;text-align:center}
.hero.fixe{height:270vh}
.hero.fixe .hero-s{position:sticky;top:0;height:100vh;height:100svh}
.hero.fixe+.sec{margin-top:-46vh;z-index:3}
.cercle{position:absolute;inset:0;overflow:hidden;-webkit-mask-image:linear-gradient(#000 62%,transparent 98%);mask-image:linear-gradient(#000 62%,transparent 98%)}
.tu{position:absolute;left:50%;top:50%;width:var(--t);height:var(--t);margin:calc(var(--t)/-2) 0 0 calc(var(--t)/-2);border-radius:12px;overflow:hidden;background:var(--ac);will-change:transform}
.tu img{width:100%;height:100%;object-fit:cover}
.tu.mot{display:grid;place-items:center;width:max-content;max-width:190px;height:auto;margin:-20px 0 0 -60px;padding:10px 16px;background:var(--paper);border:1px solid var(--line);font-size:15px;line-height:1.25;color:var(--ink)}
.tu.mot.b{background:var(--ac);border-color:var(--ac);color:#fff}
.hero-t{position:relative;z-index:2;width:100%;pointer-events:none}
.hero-t a{pointer-events:auto}
.hero-job{margin-bottom:22px;font-size:clamp(17px,1.5vw,21px);line-height:1.35;color:var(--stone)}
.hero h1{font-family:var(--fd);font-size:clamp(46px,min(12vw,calc(150vw / var(--n))),172px);font-weight:400;line-height:.88;letter-spacing:-.06em}
.hero h1 span{display:block}
.hero-b{display:flex;flex-wrap:wrap;justify-content:center;gap:12px;margin-top:clamp(30px,4vw,48px)}
.hero-lieu{margin-top:22px;font-size:15px;color:var(--stone)}

/* ── À propos ── */
.ab-m{position:relative;width:min(100%,var(--mw,100%));aspect-ratio:var(--ar,1.7);max-height:86vh;margin:0 auto clamp(48px,7vw,110px);overflow:hidden;border-radius:16px}
.js .ab-m{clip-path:inset(calc((1 - var(--p,1))*14%) calc((1 - var(--p,1))*28%) round 16px)}
.ab-m img{width:100%;height:100%;object-fit:cover;object-position:50% 24%;transform:scale(calc(1.16 - var(--p,1)*.16))}
.ab-bio{max-width:1060px;font-size:clamp(22px,2.9vw,42px);line-height:1.28;letter-spacing:-.032em}
.ab-bio.moyen{font-size:clamp(20px,2.2vw,31px);line-height:1.36}
.ab-bio.long{max-width:860px;font-size:clamp(18px,1.6vw,23px);line-height:1.5;letter-spacing:-.018em}
.ab-t{margin-bottom:clamp(24px,3vw,44px)}
.ab-n{display:flex;flex-wrap:wrap;gap:20px clamp(36px,7vw,110px);margin-top:clamp(40px,5vw,72px)}
.ab-n b{display:block;font-family:var(--fd);font-size:clamp(44px,5.4vw,78px);font-weight:400;line-height:1;letter-spacing:-.05em}
.ab-n span{color:var(--stone)}

/* mots qui passent du flou au net */
.w{display:inline-block;transition:opacity .7s var(--ease),filter .7s var(--ease),transform .7s var(--ease);transition-delay:calc(var(--i,0)*45ms)}
.js .w:not(.on){opacity:.12;filter:blur(7px)}
.js .sec-title .w:not(.on){opacity:0;filter:blur(12px);transform:translateY(.18em)}

/* ── Compétences ── */
.sk{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:40px clamp(32px,6vw,96px);align-items:start}
.sk-g{position:sticky;top:120px}
.sk-l li{font-family:var(--fd);font-size:clamp(32px,4.7vw,68px);line-height:1.16;letter-spacing:-.05em;overflow-wrap:break-word;transition:opacity .45s,transform .7s var(--ease);transform-origin:0 50%}
.js .sk-l li:not(.on){opacity:.2}
.lg{display:flex;flex-direction:column;margin-top:34px;max-width:340px}
.lg li{display:flex;justify-content:space-between;gap:16px;padding:11px 0;border-bottom:1px solid var(--line)}
.lg li span:last-child{color:var(--stone);text-align:right}

/* ── Atouts : cartes qui s'empilent ── */
.pi{display:grid;gap:20px}
.pi-c{position:sticky;top:calc(96px + var(--k)*14px);display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:20px clamp(28px,5vw,80px);align-items:end;min-height:min(46vh,430px);padding:clamp(26px,3.4vw,52px);border:1px solid var(--line);border-radius:16px;background:var(--paper);transform:scale(var(--s,1));transform-origin:50% 0}
.pi-c.haut{position:relative;top:0}
.pi-c h3{align-self:start;font-family:var(--fd);font-size:clamp(28px,3.9vw,56px);font-weight:400;line-height:1.04;letter-spacing:-.045em;overflow-wrap:break-word}
.pi-c p{color:var(--stone);font-size:clamp(17px,1.4vw,20px)}
.pi-c.seul{grid-template-columns:1fr}

/* ── Parcours ── */
.pc{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:40px clamp(32px,6vw,96px);align-items:start}
.pc-a{position:sticky;top:34vh;font-family:var(--fd);font-size:clamp(38px,var(--fs,6vw),92px);line-height:1;letter-spacing:-.055em;font-variant-numeric:tabular-nums}
.pc-a span{display:block;transition:opacity .4s,filter .4s,transform .6s var(--ease)}
.pc-a.change span{opacity:0;filter:blur(10px);transform:translateY(-.2em)}
.pc-g+.pc-g{margin-top:clamp(56px,7vw,104px)}
.pc-gt{margin-bottom:6px;color:var(--stone)}
.pc-i{padding:clamp(24px,3vw,44px) 0;border-bottom:1px solid var(--line);transition:opacity .5s}
.pc-i h3{font-family:var(--fd);font-size:clamp(25px,2.9vw,42px);font-weight:400;line-height:1.1;letter-spacing:-.04em;overflow-wrap:break-word}
.pc-i p{margin-top:8px;color:var(--stone)}
.pc-d{display:none;margin-bottom:8px;color:var(--stone)}
.pc-img{display:inline-block;margin-top:18px;border-radius:12px;overflow:hidden;border:1px solid var(--line)}
.pc-img img{width:auto;max-height:150px;object-fit:cover}

/* ── Projets ── */
.pj{display:grid;gap:clamp(56px,8vw,110px)}
.pj-c{display:grid;grid-template-columns:minmax(0,7fr) minmax(0,5fr);gap:26px clamp(28px,5vw,80px);align-items:center}
.pj-c h3{font-family:var(--fd);font-size:clamp(28px,3.8vw,56px);font-weight:400;line-height:1.03;letter-spacing:-.048em;overflow-wrap:break-word;text-wrap:balance}
.pj-x p{color:var(--stone);white-space:pre-line}
.pj-b{display:flex;flex-wrap:wrap;gap:10px;margin-top:22px}
.pj-c .proj-gallery{grid-row:1/3}
.pj-c h3{align-self:end}.pj-x{align-self:start}
.proj-gallery{position:relative;width:100%;aspect-ratio:var(--ar,1.35);overflow:hidden;border-radius:16px;background:color-mix(in srgb,var(--ink) 7%,var(--bg))}
.proj-gallery.is-vert,.proj-gallery.pfi-tall{aspect-ratio:9/16;max-height:78vh}
.proj-gallery>img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:0;transition:opacity .8s}
.proj-gallery>img.vue{opacity:1}
.js .pj-s:not(.fixe) .proj-gallery{clip-path:inset(calc((1 - var(--p,1))*16%) calc((1 - var(--p,1))*11%) round 16px)}
.js .pj-s:not(.fixe) .proj-gallery>img{transform:scale(calc(1.18 - var(--p,1)*.18))}
.proj-gallery:has(.pj-vide){aspect-ratio:2}
.pj-vide{position:absolute;inset:0;display:grid;place-items:center;padding:20px;font-family:var(--fd);font-size:clamp(60px,9vw,130px);letter-spacing:-.05em;color:var(--stone);opacity:.35}
/* scène fixe (ordinateur) : l'image reste au centre, titre d'un côté, texte de l'autre */
.pj-s{position:relative}
.pj-s.fixe{height:calc(var(--np)*88vh + 40vh)}
.pj-s.fixe .pj{position:sticky;top:0;display:block;height:100vh}
.pj-s.fixe .pj-c{position:absolute;inset:0;grid-template-columns:minmax(0,1fr) auto minmax(0,1fr);gap:0 clamp(24px,3.4vw,56px);align-items:center;pointer-events:none}
.pj-s.fixe .pj-c.actif{pointer-events:auto;z-index:2}
.pj-s.fixe .pj-c h3{grid-column:1;grid-row:1;align-self:center;text-align:right;font-size:min(clamp(26px,3.3vw,50px),calc(38vw/var(--n,10)))}
.pj-s.fixe .proj-gallery{grid-column:2;grid-row:1;width:min(44vw,calc(68vh*var(--ar,1.35)));transition:clip-path 1s var(--ease),transform 1s var(--ease),opacity .5s}
.pj-s.fixe .proj-gallery:is(.is-vert,.pfi-tall){width:min(44vw,calc(78vh*.5625))}
.pj-s.fixe .pj-x{grid-column:3;grid-row:1;align-self:center;max-width:330px}
.pj-s.fixe .pj-x p{display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:9;overflow:hidden}
.pj-s.fixe :is(h3,.pj-x){transition:opacity .55s,filter .55s,transform .8s var(--ease)}
.pj-s.fixe .pj-c:not(.actif) :is(h3,.pj-x){opacity:0;filter:blur(12px);transform:translateY(26px);visibility:hidden;transition:opacity .35s,filter .35s,transform .35s,visibility 0s .35s}
.pj-s.fixe .pj-c.avant :is(h3,.pj-x){transform:translateY(-26px)}
.pj-s.fixe .pj-c.apres .proj-gallery{clip-path:inset(100% 0 0 0 round 16px);transform:translateY(8vh)}
.pj-s.fixe .pj-c.actif .proj-gallery{clip-path:inset(0 0 0 0 round 16px)}
.pj-s.fixe .pj-c.avant .proj-gallery{opacity:0;transform:scale(.9);transition-delay:.25s}
.pj-no{position:absolute;z-index:3;bottom:26px;left:50%;transform:translateX(-50%);color:var(--stone);font-size:15px;font-variant-numeric:tabular-nums}
.pj-s:not(.fixe) .pj-no{display:none}

/* ── Services : grandes lignes qui s'ouvrent ── */
.sv li{border-top:1px solid var(--line)}
.sv li:last-child{border-bottom:1px solid var(--line)}
.sv-h{display:flex;align-items:center;justify-content:space-between;gap:20px;width:100%;padding:clamp(20px,2.3vw,34px) 0;text-align:left;font-family:var(--fd);font-size:clamp(27px,4.3vw,62px);line-height:1.06;letter-spacing:-.048em;transition:padding .7s var(--ease)}
.sv-h span:first-child{min-width:0;overflow-wrap:break-word}
.plus{position:relative;flex:0 0 auto;width:22px;height:22px}
.plus::before,.plus::after{content:"";position:absolute;left:0;top:10px;width:22px;height:2px;border-radius:2px;background:currentColor;transition:transform .6s var(--ease)}
.plus::after{transform:rotate(90deg)}
.ouvert>.sv-h .plus::after,details[open] .plus::after{transform:rotate(0)}
.sv-d{display:grid;grid-template-rows:1fr;transition:grid-template-rows .7s var(--ease)}
.js .sv-d{grid-template-rows:0fr}
.js .ouvert>.sv-d{grid-template-rows:1fr}
.sv-d>div{overflow:hidden;min-height:0}
.sv-d p{max-width:62ch;padding:0 0 clamp(26px,3vw,44px);font-size:clamp(17px,1.4vw,20px);color:var(--stone)}
@media(hover:hover){.sv-h:not(:disabled):hover{padding-left:clamp(8px,1.6vw,26px)}}

/* ── Formations : défilement horizontal ── */
.fo-s.fixe{height:calc(100vh + var(--dx)*1px)}
.fo-s.fixe .fo-v{position:sticky;top:0;display:flex;flex-direction:column;justify-content:center;height:100vh;overflow:hidden;margin:0 calc(50% - 50vw)}
.fo-s.fixe .fo{padding:0 max(clamp(20px,4vw,56px),calc(50vw - 640px));overflow:visible;transform:translate3d(calc(var(--x,0)*-1px),0,0)}
.fo{display:flex;gap:24px}
.fo-s:not(.fixe) .fo{overflow-x:auto;scroll-snap-type:x proximity;scrollbar-width:none;margin:0 calc(clamp(20px,4vw,56px)*-1);padding:0 clamp(20px,4vw,56px)}
.fo::-webkit-scrollbar{display:none}
.fo-c{flex:0 0 min(420px,82vw);scroll-snap-align:center;display:flex;flex-direction:column}
.fo-i{aspect-ratio:4/3.4;overflow:hidden;border-radius:16px;background:color-mix(in srgb,var(--ink) 7%,var(--bg))}
.fo-i img{width:100%;height:100%;object-fit:cover}
.fo-i.vide{display:grid;place-items:end start;padding:22px;background:var(--ac);color:#fff;font-family:var(--fd);font-size:120px;line-height:.8;letter-spacing:-.045em}
.fo-c h3{margin-top:18px;font-size:23px;font-weight:500;line-height:1.2;letter-spacing:-.025em;overflow-wrap:break-word}
.fo-c p{margin-top:6px;color:var(--stone)}
.fo-f{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-top:auto;padding-top:18px;font-weight:500}

/* ── Avis : bande lente ── */
.av{margin:0 calc(50% - 50vw);overflow:hidden}
.av-r{display:flex;gap:24px;width:max-content;max-width:none;padding:0 clamp(20px,4vw,56px)}
.av.bande .av-r{animation:defile calc(var(--na)*11s) linear infinite}
.av.bande:hover .av-r,.av.bande:focus-within .av-r{animation-play-state:paused}
@keyframes defile{to{transform:translateX(calc(var(--pas)*-1px))}}
.av:not(.bande){overflow-x:auto;scroll-snap-type:x proximity;scrollbar-width:none}
.av:not(.bande)::-webkit-scrollbar{display:none}
.av:not(.bande) .av-r{min-width:100%;justify-content:safe center}
.testi-card{flex:0 0 auto;width:min(430px,84vw);display:flex;flex-direction:column;gap:20px;scroll-snap-align:center;padding:28px;border:1px solid var(--line);border-radius:16px;background:var(--paper)}
.et{display:flex;gap:3px;color:var(--ac)}
.et svg{width:18px;height:18px;fill:currentColor}
.et .non{opacity:.2}
.testi-card blockquote{font-size:clamp(18px,1.5vw,21px);line-height:1.42;letter-spacing:-.02em;overflow-wrap:break-word}
.av-p{display:flex;align-items:center;gap:12px;margin-top:auto}
.av-p img,.av-p i{width:46px;height:46px;border-radius:50%;object-fit:cover}
.av-p i{display:grid;place-items:center;background:var(--ac);color:#fff;font-style:normal;font-weight:500}
.av-p b{display:block;font-weight:500;line-height:1.3}
.av-p span{color:var(--stone);font-size:15px}
.testi-media{position:relative;width:100%;aspect-ratio:16/10;overflow:hidden;border-radius:12px}
.testi-media:is(.is-vert,.pfi-tall){aspect-ratio:9/16;max-height:520px}

/* ── FAQ ── */
.fq{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:36px clamp(32px,6vw,96px);align-items:start}
.fq .sec-title{position:sticky;top:120px}
.fq details{border-top:1px solid var(--line);overflow:hidden}
.fq details:last-child{border-bottom:1px solid var(--line)}
.fq summary{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:24px 0;font-size:clamp(19px,1.7vw,24px);line-height:1.3;letter-spacing:-.025em;cursor:pointer;list-style:none}
.fq summary::-webkit-details-marker{display:none}
.fq details p{max-width:62ch;padding-bottom:26px;color:var(--stone)}

/* ── Contact et pied de page ── */
.ct{padding-left:20px;padding-right:20px;overflow:hidden;text-align:center}
.ct .cercle{-webkit-mask-image:linear-gradient(transparent 1%,#000 30%,#000 78%,transparent);mask-image:linear-gradient(transparent 1%,#000 30%,#000 78%,transparent)}
.ct .in{position:relative;z-index:2;display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:min(74vh,760px)}
.ct .sec-title{max-width:12ch;margin:0 auto 30px!important;font-size:clamp(44px,7.6vw,112px);line-height:.95}
.ct-l{display:flex;flex-wrap:wrap;justify-content:center;gap:10px 26px;max-width:760px;margin-top:34px}
.ct-l a,.ct-l span{padding:4px 0;overflow-wrap:anywhere}
.ct-l a{text-decoration:underline;text-decoration-color:var(--line);text-underline-offset:5px;transition:text-decoration-color .3s}
.ct-l a:hover{text-decoration-color:currentColor}
.pied{padding:0 clamp(20px,4vw,56px) 26px;overflow:hidden}
.pied-n{font-family:var(--fd);font-size:min(calc(168vw / var(--l)),30vw);font-weight:500;line-height:.86;letter-spacing:-.065em;text-align:center;white-space:nowrap}
.pied-l{display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px 24px;margin-top:clamp(20px,3vw,44px);padding-top:18px;border-top:1px solid var(--line);font-size:15px;color:var(--stone)}

/* entrée douce des blocs sans mise en scène propre */
.js .rv:not(.vu){opacity:0;transform:translateY(34px)}
.rv{transition:opacity .9s var(--ease),transform 1.1s var(--ease)}

@media(max-width:1180px){.nav{width:calc(100vw - 24px);max-width:680px}.nav-l{display:none}.nav-m{display:block}.nav-nom{flex:1;max-width:none}}
@media(max-width:899px){
  .hero.fixe{height:220vh}
  .sk,.fq{grid-template-columns:minmax(0,1fr)}
  .sk-g,.fq .sec-title{position:static}
  .sk{display:flex;flex-direction:column;align-items:stretch}
  .sk-g{display:contents}.lg{order:3;max-width:none;margin-top:0}
  .pi-c{grid-template-columns:minmax(0,1fr);align-content:space-between;min-height:300px;top:calc(82px + var(--k)*10px)}
  .pc{grid-template-columns:minmax(0,1fr)}.pc-a{display:none}.pc-d{display:block}
  .pj-c{display:flex;flex-direction:column;align-items:stretch;gap:16px}
  .pj-c .proj-gallery{order:-1}
  .pj-c h3{align-self:auto}.pj-x{align-self:auto}
  .js .ab-m{clip-path:inset(calc((1 - var(--p,1))*8%) calc((1 - var(--p,1))*16%) round 16px)}
  .ab-m{--ar:1!important;max-height:none}
}
@media(max-width:560px){
  body{font-size:16px}
  .hero-b .bt{flex:1 1 100%;max-width:320px}.hero-b{flex-direction:column;align-items:center}
  .hero-b .bt{flex:0 0 auto;width:100%}
  .nav-cta{padding:8px 16px}
  .testi-card{padding:22px}
  .pied-l{flex-direction:column}
}
@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}*,*::before,*::after{animation:none!important;transition-duration:.001s!important}}
<?= $piedCss ?>
.pp{--pp-f:var(--ink);--pp-t:var(--bg);--pp-d:color-mix(in srgb,var(--bg) 78%,var(--ink));--pp-l:color-mix(in srgb,var(--bg) 26%,transparent);--pp-a:color-mix(in srgb,var(--ac) 25%,var(--bg));--pp-ra:var(--r-sm)}
.js .pp:not(.vu) .pp-c{opacity:0;filter:blur(14px);transform:scale(.96)}
</style>
</head>
<body>
<?= $navigation() ?>
<section class="hero" id="hero"><div class="hero-s">
  <div class="cercle" data-cercle data-ouverture aria-hidden="true"></div>
  <div class="hero-t">
    <?php if ($titre !== ''): ?><p class="hero-job"><?= $e($titre) ?></p><?php endif; ?>
    <h1 style="--n:<?= $long ?>"><?php if ($prenom !== '' && $nom !== ''): ?><span><?= $e($prenom) ?></span> <span><?= $e($nom) ?></span><?php else: ?><span><?= $e($plein) ?></span><?php endif; ?></h1>
    <div class="hero-b">
      <?php if ($has('projets')): ?><a class="bt" href="#projects">Voir mes projets</a><a class="bt bt-2" href="#contact">Me contacter</a>
      <?php else: ?><a class="bt" href="#contact">Me contacter</a><?php endif; ?>
    </div>
    <?php if (!empty($portfolio['localisation'])): ?><p class="hero-lieu"><?= $e($portfolio['localisation']) ?></p><?php endif; ?>
  </div>
</div></section>

<?php if ($bio !== ''): $lb = mb_strlen($bio); ?>
<section class="sec" id="about">
  <div class="in">
    <?php if ($photo !== ''): ?><div class="ab-m" id="abM"><img src="<?= $e($photo) ?>" alt="<?= $e($plein) ?>"></div><?php endif; ?>
    <h2 class="sec-title ab-t">Qui suis-je ?</h2>
    <p class="ab-bio<?= $lb > 900 ? ' long' : ($lb > 320 ? ' moyen' : '') ?>" id="abBio"><?= nl2br($e($bio)) ?></p>
    <?php if ($chiffres): ?>
    <div class="ab-n rv"><?php foreach ($chiffres as [$v, $l]): ?><div><b><?= $v ?></b><span><?= $l ?></span></div><?php endforeach; ?></div>
    <?php endif; ?><?= $mention ?>
  </div>
</section>
<?php endif; ?>

<?php if ($has('competences') || $has('langues')): ?>
<section class="sec" id="competences">
  <div class="in sk">
    <div class="sk-g">
      <h2 class="sec-title"><?= $has('competences') ? 'Ce que je maîtrise' : 'Langues' ?></h2>
      <?php if ($has('langues')): ?>
      <ul class="lg"><?php foreach ($portfolio['langues'] as $l): if ($mot($l) === '') continue; ?><li><span><?= $e($mot($l)) ?></span><span><?= $e(is_array($l) ? ($l['niveau'] ?? '') : '') ?></span></li><?php endforeach; ?></ul>
      <?php endif; ?>
    </div>
    <?php if ($has('competences')): ?>
    <ul class="sk-l" id="skL"><?php foreach ($portfolio['competences'] as $c): if ($mot($c) === '') continue; ?><li><?= $e($mot($c)) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($has('pourquoi_moi')): ?>
<section class="sec" id="why">
  <div class="in">
    <h2 class="sec-title">Pourquoi me choisir ?</h2>
    <div class="pi" id="pi">
      <?php $k = 0; foreach ($portfolio['pourquoi_moi'] as $w): if (empty($w['titre'])) continue; ?>
      <article class="pi-c<?= empty($w['description']) ? ' seul' : '' ?>" style="--k:<?= min($k++, 7) ?>"><h3><?= $e($w['titre']) ?></h3><?php if (!empty($w['description'])): ?><p><?= nl2br($e($w['description'])) ?></p><?php endif; ?></article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($has('formations') || $has('experiences')): ?>
<section class="sec" id="parcours">
  <div class="in">
    <h2 class="sec-title">Mon parcours</h2>
    <div class="pc" id="pc">
      <div class="pc-a" id="pcA" aria-hidden="true"><span></span></div>
      <div>
        <?php foreach ($etapes as $groupe => $liste): ?>
        <div class="pc-g"><p class="pc-gt"><?= $groupe ?></p>
          <?php foreach ($liste as $x): ?>
          <article class="pc-i" data-an="<?= $e($x['date']) ?>">
            <?php if ($x['date'] !== ''): ?><p class="pc-d"><?= $e($x['date']) ?></p><?php endif; ?>
            <h3><?= $e($x['titre']) ?></h3>
            <?php foreach ($x['lignes'] as $l): ?><p><?= nl2br($e($l)) ?></p><?php endforeach; ?>
            <?php if ($x['img'] !== ''): ?><a class="pc-img" href="<?= $e($x['img']) ?>" target="_blank" rel="noopener"><img src="<?= $e($x['img']) ?>" alt="<?= $e($x['alt']) ?>" loading="lazy"></a><?php endif; ?>
          </article>
          <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($projets): ?>
<section class="sec" id="projects">
  <div class="in">
    <h2 class="sec-title">Projets sélectionnés</h2>
    <div class="pj-s" id="pjS">
      <div class="pj">
        <?php foreach ($projets as $p): ?>
        <article class="pj-c">
          <h3 style="--n:<?= $longueur($p['titre'], 6) ?>"><?= $e($p['titre']) ?></h3>
          <?= $cadreProjet($p) ?>
          <div class="pj-x"><?php if ($p['description'] !== ''): ?><p><?= $e($p['description']) ?></p><?php endif; ?><?= $liensProjet($p) ?></div>
        </article>
        <?php endforeach; ?>
        <p class="pj-no" id="pjNo" aria-hidden="true"></p>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($has('services')): ?>
<section class="sec" id="services">
  <div class="in">
    <h2 class="sec-title">Ce que je propose</h2>
    <ul class="sv" id="sv">
      <?php $premier = true; foreach ($portfolio['services'] as $i => $s): if (empty($s['titre'])) continue; $desc = trim((string) ($s['description'] ?? '')); ?>
      <li<?= $premier ? ' class="ouvert"' : '' ?>>
        <button type="button" class="sv-h" aria-expanded="<?= $premier ? 'true' : 'false' ?>"<?= $desc === '' ? ' disabled' : '' ?>><span><?= $e($s['titre']) ?></span><?php if ($desc !== ''): ?><span class="plus" aria-hidden="true"></span><?php endif; ?></button>
        <?php if ($desc !== ''): ?><div class="sv-d"><div><p><?= nl2br($e($desc)) ?></p></div></div><?php endif; ?>
      </li>
      <?php $premier = false; endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<?php if ($has('formations_proposees')): ?>
<section class="sec" id="formations">
  <div class="in">
    <h2 class="sec-title">Mes formations</h2>
    <div class="fo-s" id="foS"><div class="fo-v"><div class="fo">
      <?php foreach ($portfolio['formations_proposees'] as $fp): if (empty($fp['titre'])) continue; $im = $imgFormation($fp); $li = trim((string) (($fp['lien_inscription'] ?? '') ?: ($fp['lien'] ?? ''))); ?>
      <article class="fo-c">
        <?php if ($im !== ''): ?><div class="fo-i"><img src="<?= $e($im) ?>" alt="" loading="lazy"></div><?php else: ?><div class="fo-i vide" aria-hidden="true"><?= $e(mb_strtoupper(mb_substr(trim((string) $fp['titre']), 0, 1))) ?></div><?php endif; ?>
        <h3><?= $e($fp['titre']) ?></h3>
        <?php if (!empty($fp['description'])): ?><p><?= nl2br($e($fp['description'])) ?></p><?php endif; ?>
        <?php if (!empty($fp['prix']) || $li !== ''): ?><div class="fo-f"><span><?= $e($fp['prix'] ?? '') ?></span><?php if ($li !== ''): ?><a class="bt bt-2 bt-s" href="<?= $e($li) ?>" target="_blank" rel="noopener">S'inscrire</a><?php endif; ?></div><?php endif; ?>
      </article>
      <?php endforeach; ?>
    </div></div></div>
  </div>
</section>
<?php endif; ?>

<?php if ($avis): ?>
<section class="sec" id="temoignages">
  <div class="in">
    <h2 class="sec-title">Ce qu'ils disent</h2>
    <div class="av" id="av"><div class="av-r">
      <?php foreach ($avis as $t): ?>
      <article class="testi-card"><?= $etoiles($t['note']) ?><?php if ($t['texte'] !== ''): ?><blockquote><?= nl2br($e($t['texte'])) ?></blockquote><?php endif; ?><?= $videoAvis($t) ?><?= $auteur($t) ?></article>
      <?php endforeach; ?>
    </div></div>
  </div>
</section>
<?php endif; ?>

<?php if ($has('faq')): ?>
<section class="sec" id="faq">
  <div class="in fq">
    <h2 class="sec-title">Questions fréquentes</h2>
    <div><?php foreach ($portfolio['faq'] as $q): if (empty($q['question'])) continue; ?>
      <details><summary><span><?= $e($q['question']) ?></span><span class="plus" aria-hidden="true"></span></summary><?php if (!empty($q['reponse'])): ?><p><?= nl2br($e($q['reponse'])) ?></p><?php endif; ?></details>
      <?php endforeach; ?></div>
  </div>
</section>
<?php endif; ?>

<section class="sec ct" id="contact">
  <div class="cercle" data-cercle aria-hidden="true"></div>
  <div class="in">
    <h2 class="sec-title">Travaillons ensemble</h2>
    <div class="hero-b" style="margin-top:0"><?= $boutonsContact() ?></div>
    <?php if ($boutonsContact() === ""): ?><div class="ct-l"><?= $liensContact() ?></div><?php endif; ?>
  </div>
</section>

<div class="pied">
  <div class="pied-n" style="--l:<?= max(5, mb_strlen(strip_tags($plein))) ?>" aria-hidden="true"><?= $e($plein) ?></div>
</div>
<?= $pied() ?>

<script type="application/json" id="mrTuiles"><?= json_encode($tuiles, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php $scripts('marron'); ?>
</body>
</html>
