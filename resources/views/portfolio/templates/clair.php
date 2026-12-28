<?php
/**
 * Modèle : clair — « La fenêtre » (D-065, 26/12/2026)
 * Galerie blanche, encre noire, lettres larges. On entre dans la photo à travers les lettres du nom, les compétences tombent avec une
 * vraie gravité, les projets s'envolent comme des tirages qu'on retire d'une pile. Animations : public/js/portfolio-clair.js.
 */
require resource_path('views/portfolio/_commun.php');

// Le nom en lignes d'au plus 12 lettres : chaque ligne remplit la largeur
$lignes = [];
foreach (preg_split('/\s+/u', $plein) as $m) {
    $d = count($lignes) - 1;
    if ($d >= 0 && mb_strlen($lignes[$d] . ' ' . $m) <= 12) $lignes[$d] .= ' ' . $m; else $lignes[] = $m;
}
$fond = $photo ?: ($projets[0]['photos'][0] ?? '');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?= $entete('Archivo:wdth,wght@100..125,400..800') ?>
<style>
:root{
  --bg:#ffffff; --bg2:#f2f4f3;
  --ink:#0f1413; --stone:#5d6765;
  --ac:#0b6b5f; --ac2:#0f8a7b;
  --line:color-mix(in srgb,var(--ink) 15%,transparent);
  --fd:'Archivo',Arial,sans-serif;
  --fb:'Archivo',Arial,sans-serif;
  --ease:cubic-bezier(.16,1,.3,1);
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth;-webkit-text-size-adjust:100%}
body{font-family:var(--fb);font-size:17px;line-height:1.55;background:var(--bg);color:var(--ink);overflow-x:clip;-webkit-font-smoothing:antialiased}
img{display:block;max-width:100%}
a{color:inherit;text-decoration:none}
button{font:inherit;color:inherit;background:none;border:0;cursor:pointer}
ul{list-style:none}
:focus-visible{outline:2px solid var(--ac);outline-offset:4px}
.sec{position:relative;z-index:1;padding:clamp(76px,10vw,150px) clamp(20px,4.5vw,64px);background:var(--bg);overflow-x:clip}
.in{max-width:1240px;margin:0 auto}
.sec-title{font-family:var(--fd);font-stretch:118%;font-size:clamp(34px,5.4vw,78px);font-weight:700;line-height:1;letter-spacing:-.035em;text-wrap:balance;overflow-wrap:break-word}
.sec>.in>.sec-title{margin-bottom:clamp(34px,5vw,76px)}
/* les mots montent de derrière une ligne */
.w{display:inline-block;transition:transform .9s var(--ease),clip-path .9s var(--ease);transition-delay:calc(var(--i,0)*60ms)}
.js .sec-title .w:not(.on){transform:translateY(100%);clip-path:inset(-10% -5% 110% -5%)}
.w.on{clip-path:inset(-10% -5% -20% -5%)}
.js .rv:not(.vu){opacity:0;transform:translateY(40px)}
.rv{transition:opacity .8s,transform 1s var(--ease)}

.bt{display:inline-flex;align-items:center;justify-content:center;min-height:54px;padding:14px 28px;border-radius:4px;background:var(--ink);color:var(--bg);font-weight:600;line-height:1.2;transition:background .3s,color .3s}
.bt:hover{background:var(--ac);color:#fff}
.bt-2{background:var(--bg2);color:var(--ink)}
.bt-s{min-height:44px;padding:10px 18px;font-size:15px}

.nav{position:fixed;z-index:60;top:0;left:0;right:0;display:flex;align-items:center;gap:26px;padding:20px clamp(20px,4.5vw,64px);transition:transform .6s var(--ease),background .4s}
.nav.descendu{background:color-mix(in srgb,var(--bg) 94%,transparent);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px)}
.nav.cache{transform:translateY(-100%)}
.nav:focus-within{transform:none}
.nav-nom{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:700}
.nav-l{display:flex;gap:22px}
.nav-l a{position:relative;font-size:15px;padding:6px 0}
.nav-l a::after{content:"";position:absolute;left:0;right:0;bottom:2px;height:2px;background:currentColor;transform:scaleX(0);transform-origin:0;transition:transform .5s var(--ease)}
.nav-l a:hover::after{transform:scaleX(1)}
.nav-cta{display:inline-flex;align-items:center;min-height:42px;padding:8px 20px;border-radius:4px;background:var(--ink);color:var(--bg);font-size:15px;font-weight:600}
.nav-m{display:none;min-height:42px;padding:8px 4px;font-weight:600}
.volet{position:fixed;inset:0;z-index:55;display:flex;flex-direction:column;justify-content:center;padding:90px 24px 40px;overflow-y:auto;background:var(--ac);color:#fff;clip-path:inset(0 0 100% 0);visibility:hidden;transition:clip-path .7s var(--ease),visibility 0s .7s}
.volet.ouvert{clip-path:inset(0);visibility:visible;transition:clip-path .7s var(--ease)}
.menu-ouvert .nav{color:#fff;background:none;backdrop-filter:none;-webkit-backdrop-filter:none}
.volet a{padding:7px 0;font-family:var(--fd);font-stretch:118%;font-size:clamp(28px,8.4vw,46px);font-weight:700;line-height:1.1;letter-spacing:-.03em}

/* ── Ouverture : les lettres du nom sont découpées dans le blanc (toile #trou), la photo est derrière ── */
.hero{position:relative;z-index:1;background:var(--bg)}
.hero-s{position:relative;display:flex;flex-direction:column;min-height:100vh;min-height:100svh;overflow:hidden}
.hero.fixe{height:300vh}
.hero.fixe .hero-s{position:sticky;top:0;height:100vh;height:100svh}
.hero-f{position:absolute;inset:0;background:var(--ac)}
.hero-f img{width:100%;height:100%;object-fit:cover;object-position:50% 28%}
.hero-f.sans{background:radial-gradient(circle at 20% 25%,color-mix(in srgb,var(--ac2) 60%,#fff),transparent 45%),radial-gradient(circle at 80% 70%,color-mix(in srgb,var(--ac) 50%,#000),transparent 55%),var(--ac)}
#trou{position:absolute;inset:0;width:100%;height:100%}
.hero h1{position:relative;flex:1;display:flex;flex-direction:column;justify-content:center;padding:84px clamp(16px,3vw,40px) 0;font-family:var(--fd);font-stretch:125%;font-weight:800;font-size:min(calc(124vw/var(--n)),calc(54vh/var(--nl)),30vw);line-height:.9;letter-spacing:-.045em;text-align:center;white-space:nowrap}
.hero h1 span{display:block}
.trou-pret h1{opacity:0}
.hero:not(.trou-pret) .hero-f{display:none}
.hero-b{position:relative;display:grid;grid-template-columns:1fr auto;align-items:end;gap:20px;padding:20px clamp(20px,4.5vw,64px) clamp(26px,4vh,48px)}
.hero-job{max-width:26ch;font-size:clamp(18px,1.9vw,26px);line-height:1.25;font-weight:500;letter-spacing:-.01em}
.hero-job span{display:block;margin-top:6px;color:var(--stone);font-size:16px;font-weight:400}
.hero-a{display:flex;flex-wrap:wrap;gap:10px}

/* ── À propos ── */
.ab{display:grid;grid-template-columns:minmax(0,4fr) minmax(0,8fr);gap:30px clamp(32px,6vw,96px);align-items:start}
.ab-bio{font-size:clamp(20px,2.3vw,33px);line-height:1.36;letter-spacing:-.015em;font-weight:500}
.ab-bio.long{font-size:clamp(17px,1.45vw,21px);line-height:1.55;letter-spacing:0;font-weight:400}
.ab-n{grid-column:1/-1;display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:24px;margin-top:clamp(20px,4vw,60px)}
.ab-n b{display:block;font-family:var(--fd);font-stretch:125%;font-size:clamp(64px,11vw,168px);font-weight:800;line-height:.95;letter-spacing:-.06em;font-variant-numeric:tabular-nums;color:var(--ac)}
.ab-n span{font-size:18px}

/* ── Compétences : pastilles qui tombent ── */
.sec.sk{background:var(--bg2);overflow:clip}
.sk-z{position:relative}
.sk-l{display:flex;flex-wrap:wrap;gap:10px}
.sk-l li{padding:.55em 1em;border-radius:999px;background:var(--bg);font-family:var(--fd);font-size:clamp(17px,2.3vw,32px);font-weight:600;line-height:1.15;letter-spacing:-.02em;max-width:100%}
.sk-l li:nth-child(4n+1){background:var(--ac);color:#fff}
.sk-l li:nth-child(4n+3){background:var(--ink);color:var(--bg)}
.sk-z.chute{height:var(--hz,460px);border-bottom:2px solid var(--ink)}
.sk-z.chute li{position:absolute;left:0;top:0;white-space:nowrap;will-change:transform;user-select:none;-webkit-user-select:none;cursor:grab}
.lg{display:flex;flex-wrap:wrap;gap:10px 34px;margin-top:30px}
.lg span{color:var(--stone)}

/* ── Atouts : panneaux qui s'ouvrent ── */
.pi{display:flex;gap:10px;height:min(66vh,520px)}
.pi-c{position:relative;flex:1 1 0;min-width:0;display:flex;flex-direction:column;justify-content:space-between;padding:clamp(20px,2.2vw,34px);border-radius:4px;background:var(--bg2);overflow:hidden;transition:flex-grow .8s var(--ease),background .5s,color .5s}
.pi-c.actif{flex-grow:3.4;background:var(--ac);color:#fff}
.pi-c h3{font-family:var(--fd);font-stretch:112%;font-size:clamp(20px,2.1vw,32px);font-weight:700;line-height:1.08;letter-spacing:-.03em;overflow-wrap:break-word}
.pi-c.actif h3{font-size:clamp(26px,3vw,46px)}
.pi-c p{width:min(440px,60vw);font-size:18px;opacity:0;transform:translateY(16px);transition:opacity .3s,transform .6s var(--ease)}
.pi-c.actif p{opacity:1;transform:none;transition-delay:.25s}
html:not(.js) .pi,.pi.liste{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));height:auto}
html:not(.js) .pi-c p,.pi.liste p{opacity:1;transform:none;width:auto;margin-top:40px}

/* ── Parcours : un trait se dessine d'étape en étape ── */
.pc{position:relative}
.pc svg{position:absolute;inset:0;width:100%;height:100%;overflow:visible;pointer-events:none}
.pc path{fill:none;stroke:var(--line);stroke-width:2}
.pc path+path{stroke:var(--ac);stroke-width:4;stroke-linecap:round}
.pc-gt{position:relative;margin:0 0 22px;font-weight:600;color:var(--ac)}
.pc-g+.pc-g{margin-top:70px}
.pc-i{position:relative;width:46%;padding-bottom:clamp(50px,7vw,100px)}
.pc-i:nth-of-type(even){margin-left:54%}
.pc-i::before{content:"";position:absolute;top:8px;left:-34px;width:18px;height:18px;border-radius:50%;background:var(--bg);border:3px solid var(--line);z-index:1;transition:border-color .4s,background .4s,transform .6s var(--ease)}
.pc-i:nth-of-type(odd){padding-left:0;margin-left:34px;width:calc(46% - 34px)}
.pc-i.on::before{border-color:var(--ac);background:var(--ac);transform:scale(1.25)}
.pc-d{font-size:16px;color:var(--stone)}
.pc-i h3{margin-top:4px;font-family:var(--fd);font-stretch:112%;font-size:clamp(23px,2.7vw,40px);font-weight:700;line-height:1.08;letter-spacing:-.03em;overflow-wrap:break-word}
.pc-i p:not(.pc-d){margin-top:8px;color:var(--stone)}
.pc-img{display:inline-block;margin-top:16px}
.pc-img img{max-height:150px;width:auto;border-radius:4px}

/* ── Projets : une pile de tirages ── */
.pj-s{position:relative}
.pj{display:grid;gap:clamp(40px,6vw,80px)}
.pj-c{display:grid;grid-template-columns:minmax(0,7fr) minmax(0,5fr);background:var(--bg2);border-radius:6px;overflow:hidden}
.pj-c>div:last-child{display:flex;flex-direction:column;justify-content:flex-end;padding:clamp(22px,3vw,48px)}
.pj-c h3{font-family:var(--fd);font-stretch:112%;font-size:min(clamp(26px,3.3vw,50px),calc(48vw/var(--n,8)));font-weight:700;line-height:1.02;letter-spacing:-.035em;overflow-wrap:break-word}
.pj-c p{margin-top:14px;color:var(--stone);white-space:pre-line}
.pj-b{display:flex;flex-wrap:wrap;gap:10px;margin-top:22px}
.pj-c .bt-2{background:var(--bg)}
.proj-gallery{position:relative;aspect-ratio:var(--ar,1.35);overflow:hidden;background:color-mix(in srgb,var(--ink) 8%,var(--bg))}
.proj-gallery.is-vert{aspect-ratio:9/14}
.proj-gallery>img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:0;transition:opacity .6s}
.proj-gallery>img.vue{opacity:1}
.pj-vide{position:absolute;inset:0;display:grid;place-items:center;background:var(--ac);color:#fff;font-family:var(--fd);font-stretch:125%;font-size:clamp(90px,16vw,240px);font-weight:800}
.pj-s.fixe{height:calc(var(--np)*85vh + 40vh)}
.pj-s.fixe .pj{position:sticky;top:0;display:block;height:100vh;height:100svh}
.pj-s.fixe .pj-c{position:absolute;left:0;right:0;top:50%;height:min(72vh,680px);margin-top:calc(min(72vh,680px)/-2 + 20px);transform-origin:50% 120%;will-change:transform;border:1px solid var(--line)}
.pj-s.fixe .proj-gallery{aspect-ratio:auto;height:100%}
.pj-s.fixe .proj-gallery :is(video,img){object-fit:cover!important}
.pj-s.fixe .pj-c p{display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:8;overflow:hidden}

/* ── Services : la couleur monte dans la ligne ── */
.sv li{position:relative;display:grid;grid-template-columns:minmax(0,6fr) minmax(0,5fr);gap:12px clamp(24px,5vw,80px);align-items:center;padding:clamp(24px,3.4vw,54px) clamp(0px,1.6vw,26px);border-top:2px solid var(--ink);overflow:hidden;transition:color .4s}
.sv li:last-child{border-bottom:2px solid var(--ink)}
.sv li::before{content:"";position:absolute;inset:0;background:var(--ac);transform:scaleY(0);transform-origin:50% 100%;transition:transform .7s var(--ease)}
.sv li.plein{color:#fff}.sv li.plein::before{transform:none}
.sv :is(h3,p){position:relative}
.sv h3{font-family:var(--fd);font-stretch:118%;font-size:clamp(27px,4.4vw,66px);font-weight:700;line-height:1;letter-spacing:-.04em;overflow-wrap:break-word}
.sv p{font-size:18px}

/* ── Formations : les fiches se relèvent ── */
.fo{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,340px),1fr));gap:40px 24px;perspective:1400px}
.fo-c{display:flex;flex-direction:column;transform-origin:50% 100%;transition:transform 1.2s var(--ease),opacity .7s;transition-delay:calc(var(--k,0)*90ms)}
.js .fo-c:not(.vu){transform:rotateX(-62deg) translateY(60px);opacity:0}
.fo-i{aspect-ratio:4/3;overflow:hidden;border-radius:4px;background:var(--ac);color:#fff;display:grid;place-items:center;font-family:var(--fd);font-stretch:125%;font-size:130px;font-weight:800}
.fo-i img{width:100%;height:100%;object-fit:cover;transition:transform 1.2s var(--ease)}
.fo-c:hover img{transform:scale(1.06)}
.fo-c h3{margin-top:18px;font-size:24px;font-weight:700;line-height:1.15;letter-spacing:-.02em;overflow-wrap:break-word}
.fo-c p{margin-top:6px;color:var(--stone)}
.fo-f{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-top:auto;padding-top:18px;font-weight:600}

/* ── Avis : une seule voix à la fois ── */
.sec.te{background:var(--bg2)}
.av-l{display:grid;gap:44px}
.testi-card{display:flex;flex-direction:column;gap:22px;max-width:1040px}
.testi-card blockquote{font-family:var(--fd);font-size:clamp(24px,3.7vw,54px);font-weight:600;line-height:1.14;letter-spacing:-.03em;text-wrap:pretty;overflow-wrap:break-word}
.testi-card blockquote.long{font-size:clamp(19px,2vw,28px);line-height:1.35;letter-spacing:-.015em}
.et{display:flex;gap:4px;color:var(--ac)}.et svg{width:22px;height:22px;fill:currentColor}.et .non{opacity:.2}
.av-p{display:flex;align-items:center;gap:14px}
.av-p img,.av-p i{width:56px;height:56px;border-radius:50%;object-fit:cover}
.av-p i{display:grid;place-items:center;background:var(--ac);color:#fff;font-style:normal;font-weight:700}
.av-p b{display:block;line-height:1.3}.av-p span{color:var(--stone)}
.testi-media{position:relative;width:min(100%,460px);aspect-ratio:16/10;overflow:hidden;border-radius:4px}
.testi-media.is-vert{aspect-ratio:9/16;width:min(100%,280px)}
.av.un .av-l{gap:0}.av.un .testi-card{grid-area:1/1;transition:visibility 0s .5s}
.av.un .testi-card:not(.actif){visibility:hidden}
.av.un .testi-card>*{transition:opacity .45s,transform .8s var(--ease)}
.av.un .testi-card:not(.actif)>*{opacity:0;transform:translateY(40px)}
.av.un .testi-card.actif{transition-delay:0s}
.av.un .testi-card.actif>*{transition-delay:.35s}
.av-b{display:none;gap:10px;margin-top:36px}
.av.un .av-b{display:flex;align-items:center}
.av-b button{width:54px;height:54px;border-radius:50%;background:var(--bg);font-size:0}
.av-b button:hover{background:var(--ink);color:var(--bg)}
.av-b svg{width:20px;height:20px;margin:auto;display:block;fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round}
.av-b span{margin-left:10px;color:var(--stone);font-variant-numeric:tabular-nums}

/* ── Questions ── */
.fq details{border-top:2px solid var(--ink);overflow:hidden}
.fq details:last-child{border-bottom:2px solid var(--ink)}
.fq summary{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:24px 0;font-size:clamp(20px,2.2vw,32px);font-weight:600;line-height:1.2;letter-spacing:-.025em;cursor:pointer;list-style:none}
.fq summary::-webkit-details-marker{display:none}
.plus{position:relative;flex:0 0 22px;height:22px}
.plus::before,.plus::after{content:"";position:absolute;left:0;top:9px;width:22px;height:3px;background:currentColor;transition:transform .6s var(--ease)}
.plus::after{transform:rotate(90deg)}details[open] .plus::after{transform:none}
.fq details p{max-width:64ch;padding-bottom:28px;font-size:18px;color:var(--stone)}

/* ── Contact : découvert sous la page qui se lève ── */
.sec.ct{z-index:0;background:var(--ac);color:#fff}.sec.ct>.in>.sec-title{margin-bottom:0}
.js .ct.dessous{position:sticky;bottom:0}
.ct .in{display:flex;flex-direction:column;justify-content:center;gap:clamp(30px,4vw,56px)}
.ct .sec-title{font-stretch:125%;font-weight:800;font-size:clamp(44px,10.4vw,168px);line-height:.9;letter-spacing:-.05em}
.ct .bt{background:#fff;color:#0f1413}.ct .bt:hover{background:#0f1413;color:#fff}
.ct .bt-2{background:transparent;color:#fff;box-shadow:inset 0 0 0 2px #fff}
.ct-l{display:flex;flex-wrap:wrap;gap:10px 28px;margin:auto 0 0;padding-top:50px;font-size:18px}
.ct-l>*{overflow-wrap:anywhere}.ct-l a{text-decoration:underline;text-underline-offset:5px;text-decoration-thickness:1px}
.pied-l{display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px 24px;margin-top:30px;padding-top:18px;border-top:1px solid rgba(255,255,255,.35);font-size:15px}

@media(max-width:1080px){.nav-l{display:none}.nav-m{display:block}.nav{gap:16px}}
@media(max-width:899px){
  .hero.fixe{height:250vh}
  .hero-b{grid-template-columns:1fr}
  .ab{grid-template-columns:minmax(0,1fr)}
  .pi{height:auto;display:flex;gap:12px;overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:none;margin:0 calc(clamp(20px,4.5vw,64px)*-1);padding:0 clamp(20px,4.5vw,64px)}
  .pi::-webkit-scrollbar{display:none}
  .pi-c,.pi-c.actif{flex:0 0 min(80vw,380px);min-height:340px;scroll-snap-align:center}
  .pi-c h3,.pi-c.actif h3{font-size:30px}.pi-c p{width:auto;opacity:1;transform:none;margin-top:30px}
  .pc-i,.pc-i:nth-of-type(even),.pc-i:nth-of-type(odd){width:auto;margin-left:36px;padding-bottom:46px}
  .pj-c{grid-template-columns:minmax(0,1fr)}
  .pj-c h3{font-size:min(30px,calc(112vw/var(--n,8)))}
  .pj-s.fixe .pj-c{grid-template-rows:minmax(0,1fr) auto;height:min(78vh,640px);margin-top:calc(min(78vh,640px)/-2 + 16px)}
  .pj-s.fixe .pj-c p{-webkit-line-clamp:4;font-size:16px}
  .pj-s.fixe .pj-b{margin-top:16px}
  .sv li{grid-template-columns:minmax(0,1fr);padding-left:14px;padding-right:14px}
}
@media(max-width:560px){body{font-size:16px}.hero-a{display:grid;grid-template-columns:1fr 1fr}.hero-a .bt{padding:14px 10px}.hero-a .bt:only-child{grid-column:1/-1}.pied-l{flex-direction:column}.ct .hero-a{grid-template-columns:1fr}}
@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}*,*::before,*::after{animation:none!important;transition-duration:.001s!important}}
<?= $piedCss ?>
.pp{--pp-f:var(--ink);--pp-t:var(--bg);--pp-d:color-mix(in srgb,var(--bg) 74%,var(--ink));--pp-l:color-mix(in srgb,var(--bg) 26%,transparent);--pp-a:color-mix(in srgb,var(--ac2) 45%,var(--bg));--pp-ra:4px}.pp-n{font-stretch:125%;font-weight:800}
.js .pp:not(.vu) .pp-c{clip-path:inset(0 0 100% 0);transform:translateY(50px)}
</style>
</head>
<body>
<?= $navigation() ?>

<section class="hero" id="hero"><div class="hero-s">
  <div class="hero-f<?= $fond === '' ? ' sans' : '' ?>"><?php if ($fond !== ''): ?><img src="<?= $e($fond) ?>" alt=""><?php endif; ?></div>
  <canvas id="trou" aria-hidden="true"></canvas>
  <h1 style="--n:<?= max(4, max(array_map($largeurMot, $lignes))) ?>;--nl:<?= max(1.6, count($lignes)) ?>"><?php foreach ($lignes as $l): ?><span><?= $e($l) ?></span> <?php endforeach; ?></h1>
  <div class="hero-b">
    <p class="hero-job"><?= $e($titre) ?><?php if (!empty($portfolio['localisation'])): ?><span><?= $e($portfolio['localisation']) ?></span><?php endif; ?></p>
    <div class="hero-a"><?php if ($projets): ?><a class="bt" href="#projects">Voir mes projets</a><a class="bt bt-2" href="#contact">Me contacter</a><?php else: ?><a class="bt" href="#contact">Me contacter</a><?php endif; ?></div>
  </div>
</div></section>

<?php if ($bio !== ''): ?>
<section class="sec" id="about"><div class="in ab">
  <h2 class="sec-title">Qui suis-je ?</h2>
  <p class="ab-bio rv<?= mb_strlen($bio) > 600 ? ' long' : '' ?>"><?= nl2br($e($bio)) ?></p>
  <?php if ($chiffres): ?><div class="ab-n"><?php foreach ($chiffres as [$v, $l]): ?><div><b data-compte="<?= $v ?>"><?= $v ?></b><span><?= $l ?></span></div><?php endforeach; ?></div><?php endif; ?><?= $mention ?>
</div></section>
<?php endif; ?>

<?php if ($has('competences') || $has('langues')): ?>
<section class="sec sk" id="competences"><div class="in">
  <h2 class="sec-title"><?= $has('competences') ? 'Ce que je maîtrise' : 'Langues' ?></h2>
  <?php if ($has('competences')): ?><div class="sk-z" id="skZ"><ul class="sk-l"><?php foreach ($portfolio['competences'] as $c): if ($mot($c) === '') continue; ?><li><?= $e($mot($c)) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <?php if ($has('langues')): ?><ul class="lg"><?php foreach ($portfolio['langues'] as $l): if ($mot($l) === '') continue; ?><li><b><?= $e($mot($l)) ?></b> <span><?= $e(is_array($l) ? ($l['niveau'] ?? '') : '') ?></span></li><?php endforeach; ?></ul><?php endif; ?>
</div></section>
<?php endif; ?>

<?php if ($has('pourquoi_moi')): ?>
<section class="sec" id="why"><div class="in">
  <h2 class="sec-title">Pourquoi me choisir ?</h2>
  <div class="pi" id="pi"><?php $k = 0; foreach ($portfolio['pourquoi_moi'] as $w): if (empty($w['titre'])) continue; ?>
    <article class="pi-c<?= $k++ === 0 ? ' actif' : '' ?>" tabindex="0"><h3><?= $e($w['titre']) ?></h3><?php if (!empty($w['description'])): ?><p><?= nl2br($e($w['description'])) ?></p><?php endif; ?></article>
  <?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<?php if ($etapes): ?>
<section class="sec" id="parcours"><div class="in">
  <h2 class="sec-title">Mon parcours</h2>
  <div class="pc" id="pc"><svg aria-hidden="true"><path/><path/></svg>
    <?php foreach ($etapes as $groupe => $liste): ?><div class="pc-g"><p class="pc-gt"><?= $groupe ?></p>
      <?php foreach ($liste as $x): ?><article class="pc-i"><?php if ($x['date'] !== ''): ?><p class="pc-d"><?= $e($x['date']) ?></p><?php endif; ?><h3><?= $e($x['titre']) ?></h3><?php foreach ($x['lignes'] as $l): ?><p><?= nl2br($e($l)) ?></p><?php endforeach; ?><?php if ($x['img'] !== ''): ?><a class="pc-img" href="<?= $e($x['img']) ?>" target="_blank" rel="noopener"><img src="<?= $e($x['img']) ?>" alt="<?= $e($x['alt']) ?>"></a><?php endif; ?></article>
      <?php endforeach; ?></div>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<?php if ($projets): ?>
<section class="sec" id="projects"><div class="in">
  <h2 class="sec-title">Projets sélectionnés</h2>
  <div class="pj-s" id="pjS"><div class="pj"><?php foreach ($projets as $p): ?>
    <article class="pj-c"><?= $cadreProjet($p) ?><div><h3 style="--n:<?= $longueur($p['titre'], 8) ?>"><?= $e($p['titre']) ?></h3><?php if ($p['description'] !== ''): ?><p><?= $e($p['description']) ?></p><?php endif; ?><?= $liensProjet($p) ?></div></article>
  <?php endforeach; ?></div></div>
</div></section>
<?php endif; ?>

<?php if ($has('services')): ?>
<section class="sec" id="services"><div class="in">
  <h2 class="sec-title">Ce que je propose</h2>
  <ul class="sv" id="sv"><?php foreach ($portfolio['services'] as $s): if (empty($s['titre'])) continue; ?><li><h3><?= $e($s['titre']) ?></h3><?php if (!empty($s['description'])): ?><p><?= nl2br($e($s['description'])) ?></p><?php endif; ?></li><?php endforeach; ?></ul>
</div></section>
<?php endif; ?>

<?php if ($has('formations_proposees')): ?>
<section class="sec" id="formations"><div class="in">
  <h2 class="sec-title">Mes formations</h2>
  <div class="fo"><?php foreach ($portfolio['formations_proposees'] as $fp): if (empty($fp['titre'])) continue; $im = $imgFormation($fp); $li = trim((string) (($fp['lien_inscription'] ?? '') ?: ($fp['lien'] ?? ''))); ?>
    <article class="fo-c"><div class="fo-i"><?php if ($im !== ''): ?><img src="<?= $e($im) ?>" alt="" loading="lazy"><?php else: ?><span aria-hidden="true"><?= $lettre($fp['titre']) ?></span><?php endif; ?></div><h3><?= $e($fp['titre']) ?></h3><?php if (!empty($fp['description'])): ?><p><?= nl2br($e($fp['description'])) ?></p><?php endif; ?><?php if (!empty($fp['prix']) || $li !== ''): ?><div class="fo-f"><span><?= $e($fp['prix'] ?? '') ?></span><?php if ($li !== ''): ?><a class="bt bt-s" href="<?= $e($li) ?>" target="_blank" rel="noopener">S'inscrire</a><?php endif; ?></div><?php endif; ?></article>
  <?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<?php if ($avis): ?>
<section class="sec te" id="temoignages"><div class="in">
  <h2 class="sec-title">Ce qu'ils disent</h2>
  <div class="av" id="av"><div class="av-l"><?php foreach ($avis as $t): ?>
    <article class="testi-card"><?= $etoiles($t['note']) ?><?php if ($t['texte'] !== ''): ?><blockquote<?= mb_strlen($t['texte']) > 220 ? ' class="long"' : '' ?>><?= nl2br($e($t['texte'])) ?></blockquote><?php endif; ?><?= $videoAvis($t) ?><?= $auteur($t) ?></article>
  <?php endforeach; ?></div>
  <div class="av-b"><button type="button" data-pas="-1">Avis précédent<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></button><button type="button" data-pas="1">Avis suivant<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></button><span id="avN" aria-live="polite"></span></div></div>
</div></section>
<?php endif; ?>

<?php if ($has('faq')): ?>
<section class="sec" id="faq"><div class="in">
  <h2 class="sec-title">Questions fréquentes</h2>
  <div class="fq"><?php foreach ($portfolio['faq'] as $q): if (empty($q['question'])) continue; ?><details><summary><span><?= $e($q['question']) ?></span><span class="plus" aria-hidden="true"></span></summary><?php if (!empty($q['reponse'])): ?><p><?= nl2br($e($q['reponse'])) ?></p><?php endif; ?></details>
  <?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<section class="sec ct" id="contact"><div class="in">
  <h2 class="sec-title">Travaillons ensemble</h2>
  <div class="hero-a"><?= $boutonsContact() ?></div>
  <?php if ($boutonsContact() === ""): ?><div class="ct-l"><?= $liensContact() ?></div><?php endif; ?>
</div></section>
<?= $pied() ?>
<?php $scripts('clair', ['lib/matter-0.20.0.min']); ?>
</body>
</html>
