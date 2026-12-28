<?php
/**
 * Modèle : lima — « Tableau noir » (D-065, 26/12/2026), d'après la fiche GSAP choisie par le propriétaire du site.
 * Noir presque pur, craie crème, cinq couleurs, boutons au trait. Lettres qui rebondissent puis s'éparpillent, formes qui se transforment
 * d'un point au suivant, balle qui saute d'étape en étape, projets sur un manège en 3D. Animations : public/js/portfolio-lima.js.
 */
require resource_path('views/portfolio/_commun.php');
$mots = preg_split('/\s+/u', $plein);
$teintes = ['v', 'o', 'r', 'l', 'b'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?= $entete('Hanken+Grotesk:wght@400;500;600;700') ?>
<style>
:root{
  --bg:#0e100f; --carte:#191b1a;
  --ink:#fffce1; --stone:#a9a898;
  --ac:#0ae448; --ac2:#abff84;
  --o:#ff8709; --r:#fec5fb; --l:#9d95ff; --b:#00bae2;
  --line:color-mix(in srgb,var(--ink) 22%,transparent);
  --rad:8px;
  --fd:'Hanken Grotesk',Arial,sans-serif;
  --fb:'Hanken Grotesk',Arial,sans-serif;
  --ease:cubic-bezier(.16,1,.3,1);
  --ressort:linear(0,.009,.035 2.1%,.141,.281 6.7%,.723 12.9%,.938 16.7%,1.017,1.077,1.121,1.149 24.3%,1.159,1.163,1.161,1.154 29.9%,1.129 32.8%,1.051 39.6%,1.017 43.1%,.991,.977 51%,.974 53.8%,.975 57.1%,.997 69.8%,1.003 76.9%,1.004 83.8%,1);
}
<?= $socle ?>
.c-v{--c:var(--ac)}.c-o{--c:var(--o)}.c-r{--c:var(--r)}.c-l{--c:var(--l)}.c-b{--c:var(--b)}
.sec-title{font-size:clamp(42px,7.4vw,116px);font-weight:600;line-height:.95;letter-spacing:-.035em}
.l{transition:transform 1.1s var(--ressort),opacity .2s;transition-delay:calc(var(--i,0)*24ms)}
.js .sec-title .l:not(.on){transform:translateY(90%) rotate(28deg);opacity:0}
.bt,.nav-cta{border:1.5px solid var(--ink);border-radius:100px;font-weight:600}
.bt:hover,.nav-cta:hover{background:var(--ink);color:var(--bg)}
.bt-v{border-color:transparent;background:linear-gradient(var(--bg),var(--bg)) padding-box,linear-gradient(100deg,var(--ac),var(--ac2)) border-box}
.bt-v:hover{background:linear-gradient(100deg,var(--ac),var(--ac2));color:#0e100f}
.nav.descendu{background:color-mix(in srgb,var(--bg) 88%,transparent);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px)}
.nav-l a:hover{color:var(--ac)}
.volet a:nth-child(5n+1){color:var(--ac)}.volet a:nth-child(5n+2){color:var(--o)}.volet a:nth-child(5n+3){color:var(--r)}.volet a:nth-child(5n+4){color:var(--l)}.volet a:nth-child(5n){color:var(--b)}

/* ── Ouverture ── */
.hero.fixe{height:200vh}
.hero-s{position:relative;display:flex;flex-direction:column;justify-content:center;min-height:100vh;min-height:100svh;padding:96px clamp(20px,4.5vw,64px) 40px;overflow:hidden}
.hero.fixe .hero-s{position:sticky;top:0;height:100vh;height:100svh}
.hero h1{font-family:var(--fd);font-weight:600;font-size:min(calc(158vw/var(--n)),calc(62vh/var(--nl)),232px);line-height:.93;letter-spacing:-.045em}
.hero h1>span{display:block;width:max-content;max-width:100%;white-space:nowrap}
.hero h1>span:nth-child(even){margin-left:auto}
.hero h1 .l{will-change:transform;transition:none}
.fo-m{position:absolute;pointer-events:none;overflow:visible}
.hero h1,.hero-b{position:relative;z-index:1}
.hero .fo-m{z-index:0;width:clamp(84px,13vw,210px);height:clamp(84px,13vw,210px);will-change:transform}
.hero-b{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:26px 40px;margin-top:clamp(34px,6vh,70px)}
.hero-job{position:relative;max-width:32ch;padding:12px 26px;font-size:clamp(17px,1.5vw,21px);line-height:1.3}
.hero-job::before,.hero-job::after{content:"";position:absolute;top:0;bottom:0;width:12px;border:2px solid var(--ink)}
.hero-job::before{left:0;border-right:0;border-radius:8px 0 0 8px}.hero-job::after{right:0;border-left:0;border-radius:0 8px 8px 0}

/* ── À propos : la phrase se colore ── */
.ab-bio{font-size:clamp(24px,3.7vw,56px);line-height:1.16;letter-spacing:-.025em;font-weight:500}
.ab-bio.moyen{font-size:clamp(20px,2.4vw,36px);line-height:1.28}
.ab-bio.long{max-width:900px;font-size:clamp(18px,1.6vw,23px);line-height:1.5;letter-spacing:0;font-weight:400}
.ab-bio .w{display:inline;transition:color .35s}
.js.m-full .ab-bio .w:not(.on){color:color-mix(in srgb,var(--ink) 22%,transparent)}
.ab{display:grid;grid-template-columns:minmax(0,8fr) minmax(0,4fr);gap:40px clamp(32px,6vw,100px);align-items:start}
.ab.sans{grid-template-columns:minmax(0,1fr)}
.ab-p{overflow:hidden;clip-path:url(#clipPhoto);aspect-ratio:1}
.ab-p img{width:100%;height:100%;object-fit:cover;object-position:50% 25%}
.ab-n{display:flex;flex-wrap:wrap;gap:24px clamp(36px,7vw,110px);margin-top:clamp(40px,5vw,76px);padding-top:28px;border-top:1px solid var(--line)}
.ab-n b{display:block;font-size:clamp(52px,7vw,108px);font-weight:600;line-height:.95;letter-spacing:-.04em}
.ab-n div:nth-child(1) b{color:var(--ac)}.ab-n div:nth-child(2) b{color:var(--r)}.ab-n div:nth-child(3) b{color:var(--b)}

/* ── Compétences : rangées géantes entraînées par le défilement ── */
.sk-r{overflow:hidden;margin:0 calc(50% - 50vw);border-top:1px solid var(--line)}
.sk-r:last-of-type{border-bottom:1px solid var(--line)}
.sk-r ul{display:flex;align-items:center;width:max-content;padding:.1em 0;font-family:var(--fd);font-size:clamp(46px,9vw,140px);font-weight:600;line-height:1.18;letter-spacing:-.04em;white-space:nowrap;will-change:transform}
.sk-r li{display:flex;align-items:center;padding-right:.32em}
.sk-r li::after{content:"";width:.34em;height:.34em;margin-left:.32em;background:var(--c);border-radius:var(--f,50%)}
.sk-r li:nth-child(3n+2){--f:0}.sk-r li:nth-child(3n){--f:0 50% 50% 50%}
.js.m-soft .sk-r ul,.js.m-none .sk-r ul{flex-wrap:wrap;width:auto;padding:.1em clamp(20px,4.5vw,64px);font-size:clamp(30px,5vw,72px)}
.lg{display:flex;flex-wrap:wrap;gap:10px 36px;margin-top:34px;font-size:18px}
.lg span{color:var(--stone)}

/* ── Atouts : une forme se transforme à côté du texte ── */
.pi{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:30px clamp(32px,6vw,100px)}
.pi-f{position:sticky;top:calc(50vh - min(19vw,230px));align-self:start;width:min(36vw,440px);aspect-ratio:1}
.pi-f svg{position:absolute;inset:0;width:100%;height:100%;overflow:visible}
.pi-c{padding:clamp(40px,9vh,96px) 0;border-top:1px solid var(--line)}
.pi-c:last-child{border-bottom:1px solid var(--line)}
.pi-c h3{color:var(--c);font-family:var(--fd);font-size:clamp(30px,4.2vw,64px);font-weight:600;line-height:1;letter-spacing:-.035em}
.pi-c p{margin-top:18px;max-width:52ch;font-size:clamp(18px,1.6vw,23px);line-height:1.4}

/* ── Parcours : la balle saute d'étape en étape ── */
.pc{position:relative;padding-left:clamp(76px,16vw,240px)}
.balle{position:absolute;left:0;top:0;width:clamp(34px,4.6vw,68px);height:clamp(34px,4.6vw,68px);border-radius:50%;background:linear-gradient(135deg,var(--r),var(--b));will-change:transform}
.pc-gt{padding:0 0 18px;color:var(--stone)}
.pc-g+.pc-g{margin-top:64px}
.pc-i{position:relative;padding:clamp(24px,3.4vw,50px) 0;border-top:1px solid var(--line)}
.pc-d{color:var(--ac)}
.pc-i h3{margin-top:6px;font-family:var(--fd);font-size:clamp(26px,3.6vw,54px);font-weight:600;line-height:1.03;letter-spacing:-.03em}
.pc-i p:not(.pc-d){margin-top:10px;color:var(--stone)}

/* ── Projets : manège ── */
.pj{display:grid;gap:64px}
.pj-c{display:grid;gap:20px}
.pj-c h3{font-family:var(--fd);font-size:min(clamp(28px,3.6vw,54px),calc(150vw/var(--n,8)));font-weight:600;line-height:1;letter-spacing:-.03em}
.pj-c p{max-width:60ch;margin-top:10px;color:var(--stone)}
.pj-s:not(.fixe) .pj{grid-template-columns:repeat(auto-fit,minmax(min(100%,480px),1fr))}
.pj-s.fixe{height:calc(var(--np)*80vh + 60vh)}
.pj-s.fixe .pj{position:sticky;top:0;display:block;height:100vh;height:100svh;margin:0 calc(50% - 50vw);overflow:hidden;perspective:var(--per,1400px)}
.pj-s.fixe .pj-c{position:absolute;inset:0;display:block;transform-style:preserve-3d;pointer-events:none}
.pj-s.fixe .proj-gallery{position:absolute;left:50%;top:41%;width:var(--lc);height:var(--hc);aspect-ratio:auto;margin:calc(var(--hc)/-2) 0 0 calc(var(--lc)/-2);backface-visibility:hidden;will-change:transform}
.pj-s.fixe .proj-gallery::after{content:"";position:absolute;inset:0;background:var(--bg);opacity:var(--ombre,0);pointer-events:none}
.pj-s.fixe .proj-gallery :is(video,img){object-fit:cover!important}
.pj-s.fixe .pj-c>div:last-child{position:absolute;left:50%;top:calc(41% + var(--hc)/2 + 26px);width:min(var(--lt),calc(100vw - 40px));transform:translateX(-50%);display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:6px 36px;transition:opacity .4s,transform .7s var(--ease)}
.pj-s.fixe .pj-c p{margin-top:4px;display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:3;overflow:hidden}
.pj-s.fixe .pj-b{grid-column:2;margin-top:12px}
.pj-s.fixe .pj-c:not(.actif)>div:last-child{opacity:0;visibility:hidden;transform:translate(-50%,24px)}
.pj-s.fixe .pj-c.actif{z-index:3}.pj-s.fixe .pj-c.actif>*{pointer-events:auto}

/* ── Services ── */
.sv li{border-top:1px solid var(--line)}
.sv li:last-child{border-bottom:1px solid var(--line)}
.sv-h{padding:clamp(18px,2.2vw,34px) 0;font-family:var(--fd);font-size:clamp(30px,5.4vw,84px);font-weight:600;line-height:1.02;letter-spacing:-.04em;transition:color .3s}
.sv-h:hover,.ouvert>.sv-h{color:var(--c)}
.sv-d p{max-width:60ch;padding-bottom:34px;font-size:clamp(17px,1.5vw,22px)}

/* ── Formations ── */
.fo{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,320px),1fr));gap:44px 22px}
.fo-c{transition:transform 1.2s var(--ressort),opacity .3s;transition-delay:calc(var(--k,0)*110ms)}
.js .fo-c:not(.vu){transform:translateY(140px) rotate(calc((var(--k,0) - 1)*9deg));opacity:0}
.fo-i{color:var(--c)}

/* ── Avis ── */
.av{margin:0 calc(50% - 50vw);overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:none;padding:30px 0}
.av::-webkit-scrollbar{display:none}
.av-r{display:flex;gap:22px;width:max-content;padding:0 max(20px,calc(50vw - min(43vw,290px)))}
.testi-card{width:min(86vw,580px);scroll-snap-align:center;padding:clamp(24px,3vw,44px);border-radius:var(--rad);background:var(--c);color:#0e100f;will-change:transform}
.testi-card blockquote{font-size:clamp(21px,2.4vw,34px);font-weight:600;line-height:1.16;letter-spacing:-.025em}
.testi-card blockquote.long{font-size:clamp(17px,1.5vw,21px);line-height:1.4;font-weight:500;letter-spacing:0}
.testi-card .et,.testi-card .av-p span{color:inherit}.testi-card .av-p{margin-top:auto}
.testi-card .av-p i{background:#0e100f;color:var(--c)}

.fq{max-width:980px;margin-left:auto}
.fq summary{font-weight:500}
.fq details[open] summary{color:var(--ac)}

/* ── Contact ── */
.ct{overflow:hidden;padding-bottom:24px}
.ct .in{position:relative;z-index:1}
.ct .sec-title{font-size:clamp(56px,14.4vw,250px);line-height:.86;letter-spacing:-.05em}
.ct .fo-m{right:-4vw;top:10%;width:34vw;height:34vw;opacity:.95}
.ct-l{margin:44px 0 clamp(60px,10vw,130px);font-size:18px}

@media(max-width:899px){
  .hero.fixe{height:170vh}
  .hero h1{font-size:min(calc(172vw/var(--n)),calc(58vh/var(--nl)))}
  .hero-b{align-items:flex-start;flex-direction:column}
  .ab{grid-template-columns:minmax(0,1fr)}.ab-p{width:min(74vw,360px);order:-1}
  .pi{grid-template-columns:minmax(0,1fr)}
  .pi-f{position:sticky;top:84px;width:min(25vw,150px);margin-left:auto;z-index:0;height:0;aspect-ratio:auto}
  .pi-f svg{height:min(25vw,150px)}
  .pi-c{position:relative;z-index:1;padding-right:min(30vw,180px)}
  .pj-s.fixe .pj-c>div:last-child{display:block}
  .pj-s.fixe .pj-b{margin-top:14px}
}
@media(max-width:560px){.hero-a{width:100%}.hero-a .bt{flex:1 1 auto}}
<?= $piedCss ?>
.pp{border-top:1px solid var(--line)}
.pp-c{transition-timing-function:var(--ressort);transition-duration:1.3s}.js .pp:not(.vu) .pp-c{opacity:0;transform:translateY(70px) rotate(4deg) scale(.9)}
.pp-g>:nth-child(2){--pp-a:var(--o)}.pp-g>:nth-child(3){--pp-a:var(--r)}.pp-g>:nth-child(4){--pp-a:var(--b)}
</style>
</head>
<body>
<?= $navigation() ?>
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
  <?php foreach (['v' => ['--ac', '--ac2'], 'o' => ['--o', '--r'], 'r' => ['--r', '--l'], 'l' => ['--l', '--b'], 'b' => ['--b', '--ac2']] as $k => [$a, $b]): ?><linearGradient id="g-<?= $k ?>" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="var(<?= $a ?>)"/><stop offset="1" stop-color="var(<?= $b ?>)"/></linearGradient>
  <?php endforeach; ?><clipPath id="clipPhoto" clipPathUnits="objectBoundingBox"><path id="clipForme" d="M0 0H1V1H0Z"/></clipPath>
</defs></svg>

<section class="hero" id="hero"><div class="hero-s">
  <svg class="fo-m" data-forme="0" data-teinte="o" viewBox="-100 -100 200 200" aria-hidden="true"><path fill="url(#g-o)"/></svg>
  <svg class="fo-m" data-forme="3" data-teinte="l" viewBox="-100 -100 200 200" aria-hidden="true"><path fill="url(#g-l)"/></svg>
  <h1 style="--n:<?= max(5, $long) ?>;--nl:<?= max(2, count($mots)) ?>"><?php foreach ($mots as $m): ?><span><?= $e($m) ?></span> <?php endforeach; ?></h1>
  <div class="hero-b">
    <?php if ($titre !== ''): ?><p class="hero-job"><?= $e($titre) ?></p><?php endif; ?>
    <div class="hero-a"><?php if ($projets): ?><a class="bt bt-v" href="#projects">Voir mes projets</a><a class="bt" href="#contact">Me contacter</a><?php else: ?><a class="bt bt-v" href="#contact">Me contacter</a><?php endif; ?></div>
  </div>
</div></section>

<?php if ($bio !== ''): $lb = mb_strlen($bio); ?>
<section class="sec" id="about"><div class="in">
  <h2 class="sec-title">Qui suis-je ?</h2>
  <div class="ab<?= $photo === '' ? ' sans' : '' ?>"><p class="ab-bio<?= $lb > 800 ? ' long' : ($lb > 340 ? ' moyen' : '') ?>" id="abBio"><?= nl2br($e($bio)) ?></p><?php if ($photo !== ''): ?><div class="ab-p" id="abP"><img src="<?= $e($photo) ?>" alt="<?= $e($plein) ?>"></div><?php endif; ?></div>
  <?php if ($chiffres): ?><div class="ab-n rv"><?php foreach ($chiffres as [$v, $l]): ?><div><b><?= $v ?></b><span><?= $l ?></span></div><?php endforeach; ?></div><?php endif; ?><?= $mention ?>
</div></section>
<?php endif; ?>

<?php if ($has('competences') || $has('langues')): $sk = array_values(array_filter(array_map($mot, $portfolio['competences']))); $rang = array_chunk($sk, max(3, (int) ceil(count($sk) / (count($sk) > 9 ? 3 : 2)))); $k = 0; ?>
<section class="sec" id="competences" style="overflow:clip"><div class="in">
  <h2 class="sec-title"><?= $sk ? 'Ce que je maîtrise' : 'Langues' ?></h2>
  <?php foreach ($rang as $r): ?><div class="sk-r"><ul><?php foreach ($r as $m): ?><li class="c-<?= $teintes[$k++ % 5] ?>"><?= $e($m) ?></li><?php endforeach; ?></ul></div>
  <?php endforeach; ?>
  <?php if ($has('langues')): ?><ul class="lg"><?php foreach ($portfolio['langues'] as $l): if ($mot($l) === '') continue; ?><li><b><?= $e($mot($l)) ?></b> <span><?= $e(is_array($l) ? ($l['niveau'] ?? '') : '') ?></span></li><?php endforeach; ?></ul><?php endif; ?>
</div></section>
<?php endif; ?>

<?php if ($has('pourquoi_moi')): $k = 0; ?>
<section class="sec" id="why"><div class="in">
  <h2 class="sec-title">Pourquoi me choisir ?</h2>
  <div class="pi" id="pi"><div class="pi-f" aria-hidden="true"><svg viewBox="-100 -100 200 200" id="piF"><path fill="url(#g-v)"/></svg></div><div><?php foreach ($portfolio['pourquoi_moi'] as $w): if (empty($w['titre'])) continue; ?>
    <article class="pi-c c-<?= $teintes[$k++ % 5] ?>"><h3><?= $e($w['titre']) ?></h3><?php if (!empty($w['description'])): ?><p><?= nl2br($e($w['description'])) ?></p><?php endif; ?></article>
  <?php endforeach; ?></div></div>
</div></section>
<?php endif; ?>

<?php if ($etapes): ?>
<section class="sec" id="parcours"><div class="in">
  <h2 class="sec-title">Mon parcours</h2>
  <div class="pc" id="pc"><div class="balle" id="balle" aria-hidden="true"></div>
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
    <article class="pj-c"><?= $cadreProjet($p) ?><div><h3 style="--n:<?= $longueur($p['titre'], 8) ?>"><?= $e($p['titre']) ?></h3><?php if ($p['description'] !== ''): ?><p><?= $e($p['description']) ?></p><?php endif; ?><?= $liensProjet($p, 'bt bt-v bt-s', 'bt bt-s') ?></div></article>
  <?php endforeach; ?></div></div>
</div></section>
<?php endif; ?>

<?php if ($has('services')): $k = 0; ?>
<section class="sec" id="services"><div class="in">
  <h2 class="sec-title">Ce que je propose</h2>
  <ul class="sv"><?php foreach ($portfolio['services'] as $s): if (empty($s['titre'])) continue; $d = trim((string) ($s['description'] ?? '')); ?>
    <li class="c-<?= $teintes[$k % 5] ?><?= $k++ === 0 ? ' ouvert' : '' ?>"><button type="button" class="sv-h" aria-expanded="<?= $k === 1 ? 'true' : 'false' ?>"<?= $d === '' ? ' disabled' : '' ?>><span><?= $e($s['titre']) ?></span><?php if ($d !== ''): ?><span class="plus" aria-hidden="true"></span><?php endif; ?></button><?php if ($d !== ''): ?><div class="sv-d"><div><p><?= nl2br($e($d)) ?></p></div></div><?php endif; ?></li>
  <?php endforeach; ?></ul>
</div></section>
<?php endif; ?>

<?php if ($has('formations_proposees')): $k = 0; ?>
<section class="sec" id="formations" style="overflow:clip"><div class="in">
  <h2 class="sec-title">Mes formations</h2>
  <div class="fo"><?php foreach ($portfolio['formations_proposees'] as $fp): if (empty($fp['titre'])) continue; $im = $imgFormation($fp); $li = trim((string) (($fp['lien_inscription'] ?? '') ?: ($fp['lien'] ?? ''))); ?>
    <article class="fo-c c-<?= $teintes[$k % 5] ?>" style="--k:<?= $k++ % 3 ?>"><div class="fo-i"><?php if ($im !== ''): ?><img src="<?= $e($im) ?>" alt="" loading="lazy"><?php else: ?><span aria-hidden="true"><?= $lettre($fp['titre']) ?></span><?php endif; ?></div><h3><?= $e($fp['titre']) ?></h3><?php if (!empty($fp['description'])): ?><p><?= nl2br($e($fp['description'])) ?></p><?php endif; ?><?php if (!empty($fp['prix']) || $li !== ''): ?><div class="fo-f"><span><?= $e($fp['prix'] ?? '') ?></span><?php if ($li !== ''): ?><a class="bt bt-s" href="<?= $e($li) ?>" target="_blank" rel="noopener">S'inscrire</a><?php endif; ?></div><?php endif; ?></article>
  <?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<?php if ($avis): $k = 0; ?>
<section class="sec" id="temoignages" style="overflow:clip"><div class="in">
  <h2 class="sec-title">Ce qu'ils disent</h2>
  <div class="av" id="av" tabindex="0" role="group" aria-label="Avis"><div class="av-r"><?php foreach ($avis as $t): ?>
    <article class="testi-card c-<?= $teintes[$k++ % 5] ?>"><?= $etoiles($t['note']) ?><?php if ($t['texte'] !== ''): ?><blockquote<?= mb_strlen($t['texte']) > 220 ? ' class="long"' : '' ?>><?= nl2br($e($t['texte'])) ?></blockquote><?php endif; ?><?= $videoAvis($t) ?><?= $auteur($t) ?></article>
  <?php endforeach; ?></div></div>
</div></section>
<?php endif; ?>

<?php if ($has('faq')): ?>
<section class="sec" id="faq"><div class="in">
  <h2 class="sec-title">Questions fréquentes</h2>
  <div class="fq"><?php foreach ($portfolio['faq'] as $q): if (empty($q['question'])) continue; ?><details><summary><span><?= $e($q['question']) ?></span><span class="plus" aria-hidden="true"></span></summary><?php if (!empty($q['reponse'])): ?><p><?= nl2br($e($q['reponse'])) ?></p><?php endif; ?></details>
  <?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<section class="sec ct" id="contact">
  <svg class="fo-m" data-forme="1" data-teinte="r" viewBox="-100 -100 200 200" aria-hidden="true"><path fill="url(#g-r)"/></svg>
  <div class="in">
    <h2 class="sec-title">Travaillons ensemble</h2>
    <div class="hero-a" style="margin-top:44px"><?= $boutonsContact('bt bt-v', 'bt') ?></div>
    <?php if ($boutonsContact() === ""): ?><div class="ct-l"><?= $liensContact() ?></div><?php endif; ?>
  </div>
</section>
<?= $pied() ?>
<?php $scripts('lima'); ?>
</body>
</html>
