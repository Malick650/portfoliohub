<?php
/**
 * Modèle : ras — « Abysses » (D-065, 26/12/2026), d'après la fiche Auros choisie par le propriétaire du site.
 * Vert d'eau presque noir, points lumineux. Un seul nuage de points (WebGL) vit derrière toute la page et change de forme à chaque
 * section : sphère, portrait de la personne, anneau, hélice, tunnel, puis son nom. Animations : public/js/portfolio-ras.js.
 * data-p = forme · data-a = luminosité · data-suit = la forme se pose sur cet élément (sinon elle reste au centre de l'écran)
 */
require resource_path('views/portfolio/_commun.php');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?= $entete('Red+Hat+Display:wght@400;500;600') ?>
<style>
:root{
  --bg:#012624; --carte:#003734;
  --ink:#edfffe; --stone:#b5c6c4;
  --ac:#5eead4; --ac2:#b8f5ea; --rose:#fde9ff;
  --line:color-mix(in srgb,var(--ink) 16%,transparent);
  --rad:16px;
  --fd:'Red Hat Display',Arial,sans-serif;
  --fb:'Red Hat Display',Arial,sans-serif;
  --ease:cubic-bezier(.16,1,.3,1);
}
<?= $socle ?>
html,body{overflow-x:clip}
body{font-weight:500}
#nuee{position:fixed;inset:0;z-index:0;width:100%;height:100%;pointer-events:none}
.lueur{position:fixed;inset:0;z-index:0;pointer-events:none;background:radial-gradient(60vmax 50vmax at 82% 78%,color-mix(in srgb,var(--ac) 30%,transparent),transparent 70%),radial-gradient(50vmax 40vmax at 8% 12%,color-mix(in srgb,var(--ac) 13%,transparent),transparent 70%)}
.sec,.hero{z-index:1}
.sec-title{font-size:clamp(36px,5.6vw,84px);font-weight:500;line-height:1;letter-spacing:-.04em}
/* les mots émergent de la profondeur */
.w{transition:transform 1.1s var(--ease),opacity .9s,filter .9s;transition-delay:calc(var(--i,0)*70ms)}
.js .sec-title .w:not(.on){opacity:0;filter:blur(8px);transform:scale(1.5) translateY(30%)}
.bt,.nav-cta{border-radius:6px;font-weight:600}
.bt,.nav-cta{background:linear-gradient(100deg,var(--ac),var(--ac2) 45%,var(--rose));background-size:180% 100%;color:#012624;transition:background-position .7s var(--ease),transform .5s var(--ease)}
.bt:hover,.nav-cta:hover{background-position:100% 0}
.bt-2{background:color-mix(in srgb,var(--carte) 80%,transparent);color:var(--ink);box-shadow:inset 0 0 0 1px var(--line);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px)}
.bt-2:hover{background:var(--ink);color:var(--bg)}
.nav.descendu{background:color-mix(in srgb,var(--bg) 82%,transparent);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px)}
.nav-l a{color:var(--stone)}.nav-l a:hover{color:var(--ink)}
.volet{background:color-mix(in srgb,var(--bg) 94%,transparent)}

/* ── Ouverture ── */
.hero{height:200vh}
html:not(.m-full) .hero{height:auto}
.hero-s{position:sticky;top:0;display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:100vh;min-height:100svh;padding:100px 20px 30vh;text-align:center;overflow:hidden}
.hero-job{max-width:34ch;font-size:clamp(17px,1.6vw,23px);line-height:1.35;color:var(--stone)}
.hero h1{margin:20px 0 34px;font-family:var(--fd);font-weight:500;font-size:min(clamp(44px,9.2vw,142px),calc(150vw/var(--n)));line-height:.96;letter-spacing:-.05em}
.hero h1 span{display:block}
.hero-a{justify-content:center}

/* ── À propos ── */
.ab{display:grid;grid-template-columns:minmax(0,6fr) minmax(0,5fr);gap:40px clamp(32px,6vw,100px);align-items:center;min-height:80vh}
.ab.sans{grid-template-columns:minmax(0,1fr);min-height:0}
.ab .sec-title{margin-bottom:34px}
.ab-bio{font-size:clamp(20px,2vw,30px);line-height:1.42;letter-spacing:-.015em}
.ab-bio.long{font-size:clamp(17px,1.4vw,20px);line-height:1.6;letter-spacing:0;font-weight:400}
.ab-p{position:relative;aspect-ratio:4/5;max-height:80vh;width:100%;margin:0 auto;overflow:hidden;border-radius:var(--rad)}
.ab-p img{width:100%;height:100%;object-fit:cover;object-position:50% 25%;opacity:var(--vis,1);-webkit-mask-image:radial-gradient(75% 75% at 50% 45%,#000 60%,transparent);mask-image:radial-gradient(75% 75% at 50% 45%,#000 60%,transparent)}
.ab-n{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:16px;margin-top:clamp(40px,6vw,90px)}
.ab-n div{padding:clamp(22px,2.6vw,38px);border-radius:var(--rad);background:color-mix(in srgb,var(--carte) 78%,transparent)}
.ab-n b{display:block;font-size:clamp(54px,7vw,104px);font-weight:500;line-height:1;letter-spacing:-.05em;color:var(--rose)}
.ab-n span{color:var(--stone)}

/* ── Compétences : globe de mots ── */
.sk-z{position:relative}
.sk-z ul{display:flex;flex-wrap:wrap;gap:12px 28px;font-size:clamp(24px,3vw,44px);letter-spacing:-.03em;line-height:1.15}
.sk-z.globe{height:var(--hz)}
.sk-z.globe ul{display:block}
.sk-z.globe li{position:absolute;left:50%;top:0;white-space:nowrap;font-size:var(--ft);will-change:transform}
.lg{display:flex;flex-wrap:wrap;justify-content:center;gap:10px 34px;margin-top:34px}
.lg span{color:var(--stone)}

/* ── Atouts : la lumière suit le pointeur ── */
.pi{display:grid;grid-template-columns:repeat(12,1fr);gap:16px}
.pi-c{position:relative;grid-column:span 5;display:flex;flex-direction:column;justify-content:space-between;gap:60px;min-height:300px;padding:clamp(24px,3vw,44px);border-radius:var(--rad);background:color-mix(in srgb,var(--carte) 84%,transparent);overflow:hidden;transition:transform 1.2s var(--ease),opacity .8s}
.pi-c:nth-child(4n+1),.pi-c:nth-child(4n){grid-column:span 7}
.pi-c:last-child:nth-child(odd){grid-column:1/-1}
.pi-c::before{content:"";position:absolute;inset:0;background:radial-gradient(340px circle at var(--mx,20%) var(--my,0%),color-mix(in srgb,var(--ac) 34%,transparent),transparent 70%);opacity:var(--lum,.4);transition:opacity .5s}
.pi-c:hover{--lum:1}
.pi-c>*{position:relative}
.js .pi-c:not(.vu){opacity:0;transform:translateY(80px) scale(.94)}
.pi-c h3{font-family:var(--fd);font-size:clamp(26px,3vw,46px);font-weight:500;line-height:1.05;letter-spacing:-.035em}
.pi-c p{max-width:46ch;color:var(--stone);font-size:18px}

/* ── Parcours autour de l'hélice ── */
.pc-g+.pc-g{margin-top:70px}
.pc-gt{margin-bottom:26px;text-align:center;color:var(--ac)}
.pc-i{width:min(42%,520px);padding:clamp(22px,2.4vw,36px);border-radius:var(--rad);background:color-mix(in srgb,var(--carte) 84%,transparent);transition:transform 1.2s var(--ease),opacity .8s}
.pc-i+.pc-i{margin-top:clamp(20px,4vw,50px)}
.pc-i:nth-of-type(even){margin-left:auto}
.js .pc-i:not(.vu){opacity:0;transform:translateX(-90px)}.js .pc-i:nth-of-type(even):not(.vu){transform:translateX(90px)}
.pc-d{color:var(--rose);font-size:20px}
.pc-i h3{margin-top:6px;font-family:var(--fd);font-size:clamp(22px,2.2vw,34px);font-weight:500;line-height:1.1;letter-spacing:-.03em}
.pc-i p:not(.pc-d){margin-top:8px;color:var(--stone)}

/* ── Projets : ils arrivent du fond ── */
.pj{display:grid;gap:56px}
.pj-c{display:grid;grid-template-columns:minmax(0,7fr) minmax(0,5fr);gap:22px clamp(24px,4vw,64px);align-items:center}
.pj-c h3{font-family:var(--fd);font-size:min(clamp(28px,3.6vw,56px),calc(56vw/var(--n,8)));font-weight:500;line-height:1.02;letter-spacing:-.04em}
.pj-c p{margin-top:14px;color:var(--stone)}
.pj-s.fixe{height:calc(var(--np)*95vh + 30vh)}
.pj-s.fixe .pj{position:sticky;top:0;display:block;height:100vh;height:100svh;margin:0 calc(50% - 50vw);overflow:hidden}
.pj-s.fixe .pj-c{position:absolute;inset:0;padding:70px max(clamp(20px,4.5vw,64px),calc(50vw - 640px)) 40px;will-change:transform,opacity;pointer-events:none}
.pj-s.fixe .pj-c.actif{pointer-events:auto}
.pj-s.fixe .proj-gallery{max-height:74vh}
.pj-s.fixe .pj-c p{display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:8;overflow:hidden}

/* ── Services ── */
.sv li{border-top:1px solid var(--line)}
.sv li:last-child{border-bottom:1px solid var(--line)}
.sv-h{padding:clamp(20px,2.4vw,36px) 0;font-family:var(--fd);font-size:clamp(28px,4vw,60px);font-weight:500;line-height:1.05;letter-spacing:-.04em;color:color-mix(in srgb,var(--ink) 60%,transparent);transition:color .4s,letter-spacing .8s var(--ease)}
.sv-h:hover,.ouvert>.sv-h{color:var(--ink);letter-spacing:-.025em}
.sv-d p{max-width:62ch;padding-bottom:36px;font-size:clamp(17px,1.4vw,21px);color:var(--stone)}

/* ── Formations ── */
.fo{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,330px),1fr));gap:18px}
.fo-c{padding:12px 12px 22px;border-radius:calc(var(--rad) + 8px);background:color-mix(in srgb,var(--carte) 84%,transparent);transition:transform 1.2s var(--ease),opacity .8s;transition-delay:calc(var(--k,0)*110ms)}
.js .fo-c:not(.vu){opacity:0;transform:translateY(100px) scale(.92)}
.fo-c>:not(.fo-i){margin-left:12px;margin-right:12px}

/* ── Avis : deux colonnes qui montent et descendent ── */
.av{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
.av-k{display:grid;gap:18px;align-content:start}
.testi-card{padding:clamp(24px,2.8vw,42px);border-radius:var(--rad);background:color-mix(in srgb,var(--carte) 88%,transparent)}
.testi-card blockquote{font-size:clamp(20px,1.9vw,28px);line-height:1.32;letter-spacing:-.02em}
.testi-card blockquote.long{font-size:17px;line-height:1.55;letter-spacing:0;font-weight:400}
.et{color:var(--rose)}.testi-card .av-p{margin-top:auto}
.av.coule{height:min(78vh,720px);overflow:hidden;-webkit-mask-image:linear-gradient(transparent,#000 14%,#000 86%,transparent);mask-image:linear-gradient(transparent,#000 14%,#000 86%,transparent)}
.av.coule .av-k{align-self:start;animation:coule calc(var(--nk)*9s) linear infinite}
.av.coule .av-k+.av-k{animation-direction:reverse}
.av.coule:hover .av-k,.av.coule:focus-within .av-k{animation-play-state:paused}
@keyframes coule{to{transform:translateY(calc(var(--pas)*-1px))}}

.fq{max-width:900px;margin:0 auto;padding:8px clamp(20px,3vw,44px);border-radius:var(--rad);background:color-mix(in srgb,var(--carte) 84%,transparent)}
.fq details:first-child{border-top:0}.fq details:last-child{border-bottom:0}
#faq .sec-title,#competences .sec-title,.ct .sec-title{text-align:center;margin-left:auto;margin-right:auto}

/* ── Contact : le nuage écrit le nom ── */
.ct{padding-bottom:26px;text-align:center}
.ct .sec-title{max-width:14ch;margin-bottom:34px!important}
.ct .hero-a{margin-bottom:34px}
.ct-l{justify-content:center}
.nom-p{display:grid;place-items:center;align-content:center;line-height:1.05;height:clamp(150px,30vw,420px);margin:20px 0;font-family:var(--fd);font-weight:600;font-size:min(calc(150vw/var(--l)),20vw);letter-spacing:-.04em;white-space:nowrap}
.points .nom-p{color:transparent}

@media(max-width:899px){
  .hero{height:170vh}
  .ab{grid-template-columns:minmax(0,1fr)}.ab-p{order:-1;max-width:420px}
  .pi-c,.pi-c:nth-child(n){grid-column:1/-1;min-height:230px;gap:36px}
  .pc-i{width:86%}
  .pj-c{grid-template-columns:minmax(0,1fr);align-content:center}
  .pj-s.fixe .proj-gallery{max-height:50vh}
  .pj-c h3{font-size:min(32px,calc(150vw/var(--n,8)))}
  .pj-s.fixe .pj-c p{-webkit-line-clamp:4;margin-top:8px}.pj-s.fixe .pj-b{margin-top:14px}
  .av,.av.coule{grid-template-columns:minmax(0,1fr);height:auto;-webkit-mask-image:none;mask-image:none}
}
@media(max-width:560px){.hero .hero-a{width:100%}.hero .hero-a .bt{flex:1 1 auto}.ct .hero-a{flex-direction:column;align-items:stretch}}
<?= $piedCss ?>
.pp{--pp-f:var(--carte);--pp-a:var(--ac);--pp-ra:14px}
.js .pp:not(.vu) .pp-c{opacity:0;transform:translateX(-60px)}
</style>
</head>
<body>
<div class="lueur" aria-hidden="true"></div><canvas id="nuee" aria-hidden="true"></canvas>
<?= $navigation() ?>

<section class="hero" id="hero" data-p="sphere"><div class="hero-s">
  <?php if ($titre !== ''): ?><p class="hero-job"><?= $e($titre) ?></p><?php endif; ?>
  <h1 style="--n:<?= max(5, $long) ?>"><?php if ($prenom !== '' && $nom !== ''): ?><span><?= $e($prenom) ?></span> <span><?= $e($nom) ?></span><?php else: ?><?= $e($plein) ?><?php endif; ?></h1>
  <div class="hero-a"><?php if ($projets): ?><a class="bt" href="#projects">Voir mes projets</a><a class="bt bt-2" href="#contact">Me contacter</a><?php else: ?><a class="bt" href="#contact">Me contacter</a><?php endif; ?></div>
</div></section>

<?php if ($bio !== ''): ?>
<section class="sec" id="about"<?= $photo === '' ? ' data-p="noeud" data-a=".45"' : '' ?>><div class="in">
  <div class="ab<?= $photo === '' ? ' sans' : '' ?>"><div><h2 class="sec-title">Qui suis-je ?</h2><p class="ab-bio rv<?= mb_strlen($bio) > 500 ? ' long' : '' ?>"><?= nl2br($e($bio)) ?></p></div><?php if ($photo !== ''): ?><div class="ab-p" id="abP" data-p="portrait" data-suit><img src="<?= $e($photo) ?>" alt="<?= $e($plein) ?>"></div><?php endif; ?></div>
  <?php if ($chiffres): ?><div class="ab-n rv"><?php foreach ($chiffres as [$v, $l]): ?><div><b><?= $v ?></b><span><?= $l ?></span></div><?php endforeach; ?></div><?php endif; ?><?= $mention ?>
</div></section>
<?php endif; ?>

<?php if ($has('competences') || $has('langues')): ?>
<section class="sec" id="competences" style="overflow:clip"><div class="in">
  <h2 class="sec-title"><?= $has('competences') ? 'Ce que je maîtrise' : 'Langues' ?></h2>
  <?php if ($has('competences')): ?><div class="sk-z" id="skZ" data-p="anneau" data-suit data-a=".8"><ul><?php foreach ($portfolio['competences'] as $c): if ($mot($c) === '') continue; ?><li><?= $e($mot($c)) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <?php if ($has('langues')): ?><ul class="lg"><?php foreach ($portfolio['langues'] as $l): if ($mot($l) === '') continue; ?><li><b><?= $e($mot($l)) ?></b> <span><?= $e(is_array($l) ? ($l['niveau'] ?? '') : '') ?></span></li><?php endforeach; ?></ul><?php endif; ?>
</div></section>
<?php endif; ?>

<?php if ($has('pourquoi_moi')): ?>
<section class="sec" id="why" data-p="vague" data-a=".5"><div class="in">
  <h2 class="sec-title">Pourquoi me choisir ?</h2>
  <div class="pi"><?php foreach ($portfolio['pourquoi_moi'] as $w): if (empty($w['titre'])) continue; ?><article class="pi-c"><h3><?= $e($w['titre']) ?></h3><?php if (!empty($w['description'])): ?><p><?= nl2br($e($w['description'])) ?></p><?php endif; ?></article><?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<?php if ($etapes): ?>
<section class="sec" id="parcours" data-p="helice" data-a=".9" style="overflow:clip"><div class="in">
  <h2 class="sec-title">Mon parcours</h2>
  <?php foreach ($etapes as $groupe => $liste): ?><div class="pc-g"><p class="pc-gt"><?= $groupe ?></p>
    <?php foreach ($liste as $x): ?><article class="pc-i"><?php if ($x['date'] !== ''): ?><p class="pc-d"><?= $e($x['date']) ?></p><?php endif; ?><h3><?= $e($x['titre']) ?></h3><?php foreach ($x['lignes'] as $l): ?><p><?= nl2br($e($l)) ?></p><?php endforeach; ?><?php if ($x['img'] !== ''): ?><a class="pc-img" href="<?= $e($x['img']) ?>" target="_blank" rel="noopener"><img src="<?= $e($x['img']) ?>" alt="<?= $e($x['alt']) ?>"></a><?php endif; ?></article>
    <?php endforeach; ?></div>
  <?php endforeach; ?>
</div></section>
<?php endif; ?>

<?php if ($projets): ?>
<section class="sec" id="projects" data-p="tunnel" data-a=".65"><div class="in">
  <h2 class="sec-title">Projets sélectionnés</h2>
  <div class="pj-s" id="pjS"><div class="pj"><?php foreach ($projets as $p): ?>
    <article class="pj-c"><?= $cadreProjet($p) ?><div><h3 style="--n:<?= $longueur($p['titre'], 8) ?>"><?= $e($p['titre']) ?></h3><?php if ($p['description'] !== ''): ?><p><?= $e($p['description']) ?></p><?php endif; ?><?= $liensProjet($p) ?></div></article>
  <?php endforeach; ?></div></div>
</div></section>
<?php endif; ?>

<?php if ($has('services')): $k = 0; ?>
<section class="sec" id="services" data-p="vague" data-a=".45"><div class="in">
  <h2 class="sec-title">Ce que je propose</h2>
  <ul class="sv"><?php foreach ($portfolio['services'] as $s): if (empty($s['titre'])) continue; $d = trim((string) ($s['description'] ?? '')); $o = $k++ === 0; ?>
    <li<?= $o ? ' class="ouvert"' : '' ?>><button type="button" class="sv-h" aria-expanded="<?= $o ? 'true' : 'false' ?>"<?= $d === '' ? ' disabled' : '' ?>><span><?= $e($s['titre']) ?></span><?php if ($d !== ''): ?><span class="plus" aria-hidden="true"></span><?php endif; ?></button><?php if ($d !== ''): ?><div class="sv-d"><div><p><?= nl2br($e($d)) ?></p></div></div><?php endif; ?></li>
  <?php endforeach; ?></ul>
</div></section>
<?php endif; ?>

<?php if ($has('formations_proposees')): $k = 0; ?>
<section class="sec" id="formations" data-p="cube" data-a=".4"><div class="in">
  <h2 class="sec-title">Mes formations</h2>
  <div class="fo"><?php foreach ($portfolio['formations_proposees'] as $fp): if (empty($fp['titre'])) continue; $im = $imgFormation($fp); $li = trim((string) (($fp['lien_inscription'] ?? '') ?: ($fp['lien'] ?? ''))); ?>
    <article class="fo-c" style="--k:<?= $k++ % 3 ?>"><div class="fo-i"><?php if ($im !== ''): ?><img src="<?= $e($im) ?>" alt="" loading="lazy"><?php else: ?><span aria-hidden="true"><?= $lettre($fp['titre']) ?></span><?php endif; ?></div><h3><?= $e($fp['titre']) ?></h3><?php if (!empty($fp['description'])): ?><p><?= nl2br($e($fp['description'])) ?></p><?php endif; ?><?php if (!empty($fp['prix']) || $li !== ''): ?><div class="fo-f"><span><?= $e($fp['prix'] ?? '') ?></span><?php if ($li !== ''): ?><a class="bt bt-s" href="<?= $e($li) ?>" target="_blank" rel="noopener">S'inscrire</a><?php endif; ?></div><?php endif; ?></article>
  <?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<?php if ($avis): ?>
<section class="sec" id="temoignages" data-p="noeud" data-a=".4"><div class="in">
  <h2 class="sec-title">Ce qu'ils disent</h2>
  <div class="av" id="av"><?php foreach (count($avis) > 1 ? array_chunk($avis, (int) ceil(count($avis) / 2)) : [$avis] as $col): ?><div class="av-k"><?php foreach ($col as $t): ?>
    <article class="testi-card"><?= $etoiles($t['note']) ?><?php if ($t['texte'] !== ''): ?><blockquote<?= mb_strlen($t['texte']) > 260 ? ' class="long"' : '' ?>><?= nl2br($e($t['texte'])) ?></blockquote><?php endif; ?><?= $videoAvis($t) ?><?= $auteur($t) ?></article>
  <?php endforeach; ?></div><?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<?php if ($has('faq')): ?>
<section class="sec" id="faq" data-p="vague" data-a=".45"><div class="in">
  <h2 class="sec-title">Questions fréquentes</h2>
  <div class="fq"><?php foreach ($portfolio['faq'] as $q): if (empty($q['question'])) continue; ?><details><summary><span><?= $e($q['question']) ?></span><span class="plus" aria-hidden="true"></span></summary><?php if (!empty($q['reponse'])): ?><p><?= nl2br($e($q['reponse'])) ?></p><?php endif; ?></details>
  <?php endforeach; ?></div>
</div></section>
<?php endif; ?>

<?php $deux = $prenom !== '' && $nom !== '' && mb_strlen(strip_tags($plein)) > 18;   // nom long : deux lignes, sinon les points deviennent illisibles ?>
<section class="sec ct" id="contact"><div class="in">
  <h2 class="sec-title">Travaillons ensemble</h2>
  <div class="hero-a"><?= $boutonsContact() ?></div>
  <?php if ($boutonsContact() === ""): ?><div class="ct-l"><?= $liensContact() ?></div><?php endif; ?>
  <div class="nom-p" id="nomP" data-p="nom" data-suit style="--l:<?= $deux ? max(5, mb_strlen(strip_tags($prenom)), mb_strlen(strip_tags($nom))) : max(5, mb_strlen(strip_tags($plein))) ?>" aria-hidden="true"><?= $deux ? '<span>' . $e($prenom) . '</span><span>' . $e($nom) . '</span>' : $e($plein) ?></div>
</div></section>
<?= $pied() ?>
<?php $scripts('ras'); ?>
</body>
</html>
