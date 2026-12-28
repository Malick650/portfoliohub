<?php
/**
 * Modèle : solo — « L'heure bleue » (D-065, 26/12/2026), d'après la fiche Mercury choisie par le propriétaire du site.
 * Un paysage de montagnes dessiné en direct vit derrière la page : le soir tombe, la brume passe, les étoiles s'allument, l'aube revient au
 * contact. Le contenu s'avance par-dessus sur de grands panneaux sombres. Un seul accent, le cobalt. Animations : public/js/portfolio-solo.js.
 */
require resource_path('views/portfolio/_commun.php');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?= $entete('Figtree:wght@400;500;600') ?>
<style>
:root{
  --bg:#171721; --carte:#1e1e2a; --haut:#272735;
  --ink:#ededf3; --stone:#b9b9c6;
  --ac:#5266eb; --ac2:#7b8bf5;
  --line:color-mix(in srgb,var(--ink) 14%,transparent);
  --rad:18px;
  --fd:'Figtree',Arial,sans-serif;
  --fb:'Figtree',Arial,sans-serif;
  --ease:cubic-bezier(.16,1,.3,1);
}
<?= $socle ?>
#ciel{position:fixed;inset:0;z-index:0;width:100%;height:100vh;height:100lvh;pointer-events:none}
.sec{z-index:1;background:var(--bg)}
.sec.vue-ciel{background:transparent}
.sec-title{font-size:clamp(36px,5vw,76px);font-weight:500;line-height:1.03;letter-spacing:-.03em}
/* chaque mot monte derrière une ligne, comme un relief */
.w{overflow:clip;overflow-clip-margin:.12em;vertical-align:top}
.js.m-full .sec-title .w{clip-path:inset(-.1em -.1em -.16em);transition:clip-path 1.1s var(--ease),transform 1.1s var(--ease);transition-delay:calc(var(--i,0)*80ms)}
.js.m-full .sec-title .w:not(.on){clip-path:inset(-.1em -.1em 105%);transform:translateY(.7em)}
.bt,.nav-cta{border-radius:100px;font-weight:500;background:var(--ac);color:#fff}
.bt:hover,.nav-cta:hover{background:var(--ac2)}
.bt-2{background:color-mix(in srgb,var(--ink) 13%,transparent);color:var(--ink);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px)}
.bt-2:hover{background:var(--ink);color:var(--bg)}
.nav.descendu{background:color-mix(in srgb,var(--bg) 78%,transparent);backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px)}
.nav-l a:hover{color:var(--ac2)}

/* ── Ouverture ── */
.hero{height:200vh;z-index:1}
html:not(.m-full) .hero{height:auto}
.hero-s{position:sticky;top:0;display:flex;flex-direction:column;align-items:center;min-height:100vh;min-height:100svh;padding:clamp(120px,19vh,210px) 20px 40px;text-align:center;overflow:hidden}
.hero h1{font-family:var(--fd);font-weight:500;font-size:min(clamp(46px,8.4vw,128px),calc(150vw/var(--n)));line-height:1;letter-spacing:-.04em;text-wrap:balance;will-change:transform}
.hero-job{margin:18px 0 30px;max-width:36ch;font-size:clamp(18px,1.7vw,25px);line-height:1.35}
.hero .hero-a{justify-content:center}

/* ── Panneaux qui recouvrent le paysage ── */
.nappe{border-radius:clamp(26px,3.4vw,52px) clamp(26px,3.4vw,52px) 0 0}
.nappe-f{border-radius:0 0 clamp(26px,3.4vw,52px) clamp(26px,3.4vw,52px)}

/* ── À propos : dans la nuit, sur le paysage ── */
.ab{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);gap:36px clamp(32px,6vw,96px);align-items:center}
.ab.sans{grid-template-columns:minmax(0,1fr)}
.ab .sec-title{margin-bottom:28px}
.ab-p{aspect-ratio:4/5;max-height:76vh;overflow:hidden;border-radius:var(--rad)}
.ab-p img{width:100%;height:112%;object-fit:cover;object-position:50% 25%;will-change:transform}
.js.m-full .ab-p{clip-path:inset(var(--cp,0%) round var(--rad))}
.ab-bio{font-size:clamp(20px,2vw,29px);line-height:1.42;letter-spacing:-.012em}
.ab-bio.long{font-size:clamp(17px,1.35vw,20px);line-height:1.62;letter-spacing:0}
.ab-n{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:22px 30px;margin-top:44px;padding-top:26px;border-top:1px solid var(--line)}
.ab-n b{display:block;font-size:clamp(44px,5vw,78px);font-weight:500;line-height:1;letter-spacing:-.04em}
.ab-n span{color:var(--stone)}

/* ── Compétences : constellation ── */
.sk-z ul{display:flex;flex-wrap:wrap;gap:12px 30px;font-size:clamp(22px,2.6vw,38px);line-height:1.2;letter-spacing:-.02em}
.sk-z.etoiles{position:relative;height:var(--hz)}
.sk-z canvas{display:none}
.sk-z.etoiles canvas{display:block;position:absolute;inset:0;width:100%;height:100%}
.sk-z.etoiles ul{display:block}
.sk-z.etoiles li{position:absolute;left:0;top:0;max-width:46vw;font-size:clamp(17px,1.9vw,27px);opacity:0;transition:opacity .9s;will-change:transform}
.sk-z.etoiles li.on{opacity:1}
.lg{display:flex;flex-wrap:wrap;gap:10px 34px;margin-top:34px;padding-top:24px;border-top:1px solid var(--line)}
.lg span{color:var(--stone)}

/* ── Atouts : les reliefs se superposent ── */
.pi-c{position:sticky;top:calc(84px + var(--k)*18px);display:grid;grid-template-columns:minmax(0,6fr) minmax(0,5fr);gap:20px clamp(28px,5vw,80px);align-items:end;min-height:min(56vh,440px);padding:clamp(26px,3.6vw,56px);border-radius:var(--rad);background:color-mix(in srgb,var(--haut),var(--ac) calc(var(--k)*13%));overflow:hidden;transform-origin:50% 0;will-change:transform}
.pi-c+.pi-c{margin-top:22px}
.pi-c svg{position:absolute;inset:0;width:100%;height:100%;color:color-mix(in srgb,var(--ink) 9%,transparent)}
.pi-c>*:not(svg){position:relative}
.pi-c h3{align-self:start;font-family:var(--fd);font-size:clamp(28px,3.6vw,56px);font-weight:500;line-height:1.04;letter-spacing:-.03em}
.pi-c p{font-size:clamp(17px,1.4vw,21px)}

/* ── Parcours : la ligne de crête ── */
.pc{position:relative;padding-left:clamp(56px,20vw,290px)}
.pc>svg{position:absolute;left:0;top:0;width:clamp(56px,20vw,290px);height:100%;overflow:visible}
.pc>svg path{fill:none;stroke-width:2;stroke-linejoin:round}
.pc>svg .fond{stroke:var(--line)}.pc>svg .trace{stroke:var(--ac2)}.pc>svg circle{fill:var(--ink);transition:fill .5s}
.pc>svg .marcheur{fill:var(--ac2);transition:none}
.pc-gt{padding-bottom:10px;color:var(--ac2)}
.pc-g+.pc-g{margin-top:50px}
.pc-i{padding:clamp(20px,2.6vw,40px) 0 clamp(20px,2.6vw,40px) clamp(10px,3vw,50px);transition:opacity .6s}
.js.m-full .pc-i:not(.on){opacity:.32}
.pc-d{color:var(--stone)}
.pc-i h3{margin-top:4px;font-family:var(--fd);font-size:clamp(24px,2.8vw,42px);font-weight:500;line-height:1.1;letter-spacing:-.025em}
.pc-i p:not(.pc-d){margin-top:8px;color:var(--stone)}

/* ── Projets : la fenêtre s'ouvre sur chacun ── */
.pj{display:grid;gap:clamp(60px,8vw,120px)}
.pj-o{border-radius:var(--rad);overflow:hidden}
.pj-c .proj-gallery{will-change:clip-path}
.pj-c .proj-gallery{--ar:1.9;max-height:86vh}
.pj-t{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,6fr);gap:12px clamp(28px,5vw,80px);padding-top:26px}
.pj-c h3{font-family:var(--fd);font-size:min(clamp(28px,3.4vw,52px),calc(140vw/var(--n,8)));font-weight:500;line-height:1.06;letter-spacing:-.03em}
.pj-c p{color:var(--stone)}
.pj-t>div:only-child{grid-column:2}

/* ── Services ── */
.sv{display:grid;gap:10px}
.sv li{border-radius:var(--rad);background:var(--carte);transition:background .6s}
.sv li.ouvert{background:var(--ac);color:#fff}
.sv-h{padding:clamp(20px,2.2vw,32px) clamp(20px,2.6vw,40px);font-family:var(--fd);font-size:clamp(23px,2.7vw,40px);font-weight:500;line-height:1.1;letter-spacing:-.025em}
.sv-d p{max-width:62ch;padding:0 clamp(20px,2.6vw,40px) 32px;font-size:clamp(17px,1.35vw,20px)}

/* ── Formations ── */
.fo{display:flex;gap:18px;margin:0 calc(50% - 50vw);padding:0 max(clamp(20px,4.5vw,64px),calc(50vw - 640px));overflow-x:auto;scroll-snap-type:x mandatory;scroll-padding:0 max(clamp(20px,4.5vw,64px),calc(50vw - 640px));scrollbar-width:none}
.fo::-webkit-scrollbar{display:none}
.fo-c{flex:0 0 min(80vw,390px);scroll-snap-align:start}
.fo-i img{will-change:transform;scale:1.16}
.fo.grille{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,320px),1fr));margin:0;padding:0;overflow:visible}

/* ── Avis : la nuit revient ── */
.av{position:relative}
.testi-card{align-items:center;text-align:center;max-width:920px;margin:0 auto}
.testi-card+.testi-card{margin-top:90px}
.testi-card blockquote{font-size:clamp(25px,3.6vw,54px);font-weight:500;line-height:1.16;letter-spacing:-.03em}
.testi-card blockquote.long{font-size:clamp(18px,1.8vw,26px);line-height:1.45;letter-spacing:-.01em}
.testi-card .et{color:var(--ink)}.testi-card .av-p{text-align:left}
.testi-card .av-p i{background:var(--ac);color:#fff}
.av.fixe{height:calc(var(--na)*75vh + 40vh)}
.av.fixe .av-s{position:sticky;top:0;height:100vh;height:100svh}
.av.fixe .testi-card{position:absolute;left:0;right:0;top:50%;margin:0 auto;transform:translateY(-50%);will-change:transform,opacity,filter}

.fq{max-width:900px;margin-left:auto}
.fq details[open] summary{color:var(--ac2)}

/* ── Contact : l'aube ── */
.ct{display:flex;flex-direction:column;justify-content:space-between;gap:60px;min-height:118vh;padding-bottom:24px;text-align:center}
.ct .in{width:100%}
.ct .sec-title{font-size:clamp(46px,8.4vw,128px);line-height:1;letter-spacing:-.04em;margin-bottom:36px!important}
.ct .hero-a,.ct-l{justify-content:center}
.ct-l{margin-top:34px}
.ct-l a{text-decoration-color:currentColor}
.ct .bt-2{background:var(--bg);color:var(--ink)}.ct .bt-2:hover{background:var(--ink);color:var(--bg)}
.ct .pied-l{color:var(--ink)}

@media(max-width:899px){
  .hero{height:180vh}
  .ab{grid-template-columns:minmax(0,1fr)}.ab-p{max-width:420px}
  .pi-c{grid-template-columns:minmax(0,1fr);align-content:space-between;min-height:300px;top:calc(76px + var(--k)*12px)}
  .pj-c .proj-gallery{--ar:1.05}
  .pj-t{grid-template-columns:minmax(0,1fr)}.pj-t>div:only-child{grid-column:1}
  .ct{min-height:100vh}
}
@media(max-width:560px){.hero .hero-a{width:100%}.hero .hero-a .bt{flex:1 1 auto}.ct .hero-a{flex-direction:column;align-items:stretch}}
<?= $piedCss ?>
.pp{--pp-f:color-mix(in srgb,var(--bg) 88%,#000);--pp-a:var(--ac2)}
.js .pp:not(.vu) .pp-c{opacity:0;transform:translateY(60px)}
</style>
</head>
<body>
<canvas id="ciel" aria-hidden="true"></canvas>
<?= $navigation() ?>

<section class="hero" id="hero"><div class="hero-s">
  <h1 style="--n:<?= max(5, $long) ?>"><?= $e($plein) ?></h1>
  <?php if ($titre !== ''): ?><p class="hero-job"><?= $e($titre) ?></p><?php else: ?><p class="hero-job"></p><?php endif; ?>
  <div class="hero-a"><?php if ($projets): ?><a class="bt" href="#projects">Voir mes projets</a><a class="bt bt-2" href="#contact">Me contacter</a><?php else: ?><a class="bt" href="#contact">Me contacter</a><?php endif; ?></div>
</div></section>

<?php if ($bio !== ''): ?>
<section class="sec vue-ciel" id="about"><div class="in">
  <div class="ab<?= $photo === '' ? ' sans' : '' ?>"><?php if ($photo !== ''): ?><div class="ab-p" id="abP"><img src="<?= $e($photo) ?>" alt="<?= $e($plein) ?>"></div><?php endif; ?><div><h2 class="sec-title">Qui suis-je ?</h2><p class="ab-bio rv<?= mb_strlen($bio) > 500 ? ' long' : '' ?>"><?= nl2br($e($bio)) ?></p><?php if ($chiffres): ?><div class="ab-n rv"><?php foreach ($chiffres as [$v, $l]): ?><div><b><?= $v ?></b><span><?= $l ?></span></div><?php endforeach; ?></div><?php endif; ?><?= $mention ?></div></div>
</div></section>
<?php endif; ?>

<?php if ($has('competences') || $has('langues')): ?>
<section class="sec vue-ciel" id="competences"><div class="in">
  <h2 class="sec-title"><?= $has('competences') ? 'Ce que je maîtrise' : 'Langues' ?></h2>
  <?php if ($has('competences')): ?><div class="sk-z" id="skZ"><canvas aria-hidden="true"></canvas><ul><?php foreach ($portfolio['competences'] as $c): if ($mot($c) === '') continue; ?><li><?= $e($mot($c)) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <?php if ($has('langues')): ?><ul class="lg"><?php foreach ($portfolio['langues'] as $l): if ($mot($l) === '') continue; ?><li><b><?= $e($mot($l)) ?></b> <span><?= $e(is_array($l) ? ($l['niveau'] ?? '') : '') ?></span></li><?php endforeach; ?></ul><?php endif; ?>
</div></section>
<?php endif; ?>

<?php if ($has('pourquoi_moi')): $k = 0; ?>
<section class="sec" id="why"><div class="in">
  <h2 class="sec-title">Pourquoi me choisir ?</h2>
  <div id="pi"><?php foreach ($portfolio['pourquoi_moi'] as $w): if (empty($w['titre'])) continue; $g = $k * 37; ?><article class="pi-c" style="--k:<?= min(5, $k++) ?>"><svg viewBox="0 0 1200 400" preserveAspectRatio="xMidYMax slice" aria-hidden="true"><path fill="currentColor" d="M0 400V<?= 300 - $g % 60 ?>L<?= 170 + $g ?> 210L<?= 300 + $g ?> 268L<?= 520 + $g ?> <?= 120 + $g % 50 ?>L<?= 640 + $g ?> 214L<?= 730 + $g ?> 176L<?= 930 + $g % 90 ?> 300L1060 236L1200 320V400Z"/></svg><h3><?= $e($w['titre']) ?></h3><?php if (!empty($w['description'])): ?><p><?= nl2br($e($w['description'])) ?></p><?php endif; ?></article><?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<?php if ($etapes): ?>
<section class="sec" id="parcours"><div class="in">
  <h2 class="sec-title">Mon parcours</h2>
  <div class="pc" id="pc"><svg aria-hidden="true"><path class="fond"/><path class="trace"/><g></g><circle class="marcheur" r="7"/></svg>
  <?php foreach ($etapes as $groupe => $liste): ?><div class="pc-g"><p class="pc-gt"><?= $groupe ?></p>
    <?php foreach ($liste as $x): ?><article class="pc-i"><?php if ($x['date'] !== ''): ?><p class="pc-d"><?= $e($x['date']) ?></p><?php endif; ?><h3><?= $e($x['titre']) ?></h3><?php foreach ($x['lignes'] as $l): ?><p><?= nl2br($e($l)) ?></p><?php endforeach; ?><?php if ($x['img'] !== ''): ?><a class="pc-img" href="<?= $e($x['img']) ?>" target="_blank" rel="noopener"><img src="<?= $e($x['img']) ?>" alt="<?= $e($x['alt']) ?>"></a><?php endif; ?></article>
    <?php endforeach; ?></div>
  <?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<?php if ($projets): ?>
<section class="sec" id="projects"><div class="in">
  <h2 class="sec-title">Projets sélectionnés</h2>
  <div class="pj"><?php foreach ($projets as $p): $li = $liensProjet($p); ?>
    <article class="pj-c"><?= $cadreProjet($p) ?><div class="pj-t"><h3 style="--n:<?= $longueur($p['titre'], 8) ?>"><?= $e($p['titre']) ?></h3><div><?php if ($p['description'] !== ''): ?><p><?= $e($p['description']) ?></p><?php endif; ?><?= $li ?></div></div></article>
  <?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<?php if ($has('services')): $k = 0; ?>
<section class="sec" id="services"><div class="in">
  <h2 class="sec-title">Ce que je propose</h2>
  <ul class="sv"><?php foreach ($portfolio['services'] as $s): if (empty($s['titre'])) continue; $d = trim((string) ($s['description'] ?? '')); $o = $k++ === 0; ?>
    <li<?= $o ? ' class="ouvert"' : '' ?>><button type="button" class="sv-h" aria-expanded="<?= $o ? 'true' : 'false' ?>"<?= $d === '' ? ' disabled' : '' ?>><span><?= $e($s['titre']) ?></span><?php if ($d !== ''): ?><span class="plus" aria-hidden="true"></span><?php endif; ?></button><?php if ($d !== ''): ?><div class="sv-d"><div><p><?= nl2br($e($d)) ?></p></div></div><?php endif; ?></li>
  <?php endforeach; ?></ul>
</div></section>
<?php endif; ?>

<?php if ($has('formations_proposees')): $nf = count(array_filter($portfolio['formations_proposees'], fn ($f) => !empty($f['titre']))); ?>
<section class="sec" id="formations" style="overflow-x:clip"><div class="in">
  <h2 class="sec-title">Mes formations</h2>
  <div class="fo<?= $nf < 4 ? ' grille' : '' ?>" id="fo"<?= $nf < 4 ? '' : ' tabindex="0" role="group" aria-label="Formations"' ?>><?php foreach ($portfolio['formations_proposees'] as $fp): if (empty($fp['titre'])) continue; $im = $imgFormation($fp); $li = trim((string) (($fp['lien_inscription'] ?? '') ?: ($fp['lien'] ?? ''))); ?>
    <article class="fo-c"><div class="fo-i"><?php if ($im !== ''): ?><img src="<?= $e($im) ?>" alt="" loading="lazy"><?php else: ?><span aria-hidden="true"><?= $lettre($fp['titre']) ?></span><?php endif; ?></div><h3><?= $e($fp['titre']) ?></h3><?php if (!empty($fp['description'])): ?><p><?= nl2br($e($fp['description'])) ?></p><?php endif; ?><?php if (!empty($fp['prix']) || $li !== ''): ?><div class="fo-f"><span><?= $e($fp['prix'] ?? '') ?></span><?php if ($li !== ''): ?><a class="bt bt-s" href="<?= $e($li) ?>" target="_blank" rel="noopener">S'inscrire</a><?php endif; ?></div><?php endif; ?></article>
  <?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<?php if ($avis): ?>
<section class="sec vue-ciel" id="temoignages"><div class="in">
  <h2 class="sec-title">Ce qu'ils disent</h2>
  <div class="av" id="av"><div class="av-s"><?php foreach ($avis as $t): ?>
    <article class="testi-card"><?= $etoiles($t['note']) ?><?php if ($t['texte'] !== ''): ?><blockquote<?= mb_strlen($t['texte']) > 220 ? ' class="long"' : '' ?>><?= nl2br($e($t['texte'])) ?></blockquote><?php endif; ?><?= $videoAvis($t) ?><?= $auteur($t) ?></article>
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

<section class="sec ct vue-ciel" id="contact"><div class="in">
  <h2 class="sec-title">Travaillons ensemble</h2>
  <div class="hero-a"><?= $boutonsContact() ?></div>
  <?php if ($boutonsContact() === ""): ?><div class="ct-l"><?= $liensContact() ?></div><?php endif; ?>
</div></section>
<?= $pied() ?>
<?php $scripts('solo'); ?>
</body>
</html>
