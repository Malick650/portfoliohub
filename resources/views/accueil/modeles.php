<?php
/**
 * Accueil, juste après les abonnements : « Tous les modèles » (D-105). Bande bleue pleine largeur, éventail de modèles et bouton vers /modeles.
 * Le nombre vient de Galerie::sections() ; les images sont celles de la galerie. Les portfolios défilent tout seuls (films « site-…-tel », public/js/ph-vrai.js, D-123).
 */
$tmS = \App\Services\Seo\Galerie::sections();
$tmN = array_sum(array_column($tmS, 'total'));
$tmB = rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/');
$tmV = static fn (string $f) => $tmB . "/img/galerie/$f.webp?v=" . (int) @filemtime(public_path("img/galerie/$f.webp"));
?>
<section id="tous-les-modeles" class="tm" aria-labelledby="tmTitre">
    <style>
    .tm{background:#1534d6;color:#fff;overflow:hidden;padding:clamp(3rem,min(6vw,8vh),6rem) 1.25rem;text-align:center;scroll-margin-top:4.375rem}
    html body .tm h2{color:#fff;font-size:clamp(1.9rem,3.6vw,3.6rem);font-weight:600;line-height:1.1;letter-spacing:-.03em;margin:0 auto .875rem;text-wrap:balance}
    html body .tm p{color:#e4e9ff;font-size:clamp(1.05rem,1.4vw,1.35rem);line-height:1.55;margin:0 auto;max-width:44ch}
    .tm-ev{--l:clamp(120px,min(17vw,24vh),320px);position:relative;display:flex;justify-content:center;margin:clamp(2.125rem,4vw,3.75rem) 0 clamp(1.875rem,3.4vw,3.25rem);padding-bottom:calc(var(--l)*.16)}
    .tm-c{--d:calc(var(--i) - 3);flex:none;width:var(--l);aspect-ratio:794/1123;margin:0 calc(var(--l)*-.11);border-radius:.625rem;overflow:hidden;background:#fff;box-shadow:0 22px 50px rgba(5,14,92,.42);transform:translateY(calc(var(--d)*var(--d)*var(--l)*.018)) rotate(calc(var(--d)*4deg));transition:transform .5s cubic-bezier(.22,1,.36,1);z-index:var(--z)}
    .tm-c img{display:block;width:100%;height:100%;object-fit:cover;object-position:top}
    html body .tm .btn{display:inline-flex;align-items:center;justify-content:center;min-height:3.875rem;padding:0 2.375rem;border-radius:.625rem;border:0;background:#fff;color:#1534d6;font-size:1.18rem;font-weight:600;text-decoration:none}
    html body .tm .btn:hover{background:#e8edff}
    html body .tm .btn:focus-visible,.tm-c:focus-visible{outline:3px solid #fff;outline-offset:3px}
    @media(hover:hover){.tm-c:hover{transform:translateY(-6%) scale(1.04);z-index:9}}
    @supports(animation-timeline:view()){@media(prefers-reduced-motion:no-preference){.tm-c{animation:tmOuvre both linear;animation-timeline:view();animation-range:entry 0% entry 90%}}}
    @keyframes tmOuvre{from{transform:translate(calc(var(--d)*-70%),30%) rotate(0)}}
    @media(max-width:600px){.tm-ev{--l:38vw}.tm-c:is(:first-child,:last-child){display:none}html body .tm .btn{width:100%}}
    .tm-tous svg{margin-left:.625rem;transition:transform .2s}.tm-tous:hover svg{transform:translateX(5px)}
    @media(prefers-reduced-motion:reduce){.tm-c,.tm-tous svg{transition:none}}
    </style>
    <h2 id="tmTitre"><?= (int) $tmN ?> modèles prêts à remplir</h2>
    <p>CV, lettres de motivation et portfolios : regardez-les tous, puis commencez avec celui qui vous plaît.</p>
    <div class="tm-ev"><?php foreach ([['lettre-moderne', 'lettre', 'Modèles de lettre'], ['portfolio-clair-tel', 'portfolio', 'Modèles de portfolio'], ['cv-orange', 'cv', 'Modèles de CV'], ['portfolio-mack-tel', 'portfolio', 'Modèles de portfolio'], ['cv-teal', 'cv', 'Modèles de CV'], ['portfolio-nova-tel', 'portfolio', 'Modèles de portfolio'], ['lettre-bandeau', 'lettre', 'Modèles de lettre']] as $tmI => [$tmF, $tmA, $tmT]): ?><a class="tm-c" href="<?= $tmB ?>/modeles#<?= $tmA ?>" style="--i:<?= $tmI ?>;--z:<?= 4 - abs($tmI - 3) ?>" aria-label="<?= $tmT ?>" tabindex="-1"><span class="vrai"<?= $tmA === 'portfolio' && ($tmX = \App\Services\Accueil\Ecrans::adresseFilm('site-' . substr($tmF, 10))) ? ' data-film="' . $tmX[0] . '" data-film-tel="' . $tmX[0] . '"' : '' ?>><img src="<?= $tmV($tmF) ?>" alt="" loading="lazy" decoding="async"></span></a><?php endforeach; ?></div>
    <a class="btn tm-tous" href="<?= $tmB ?>/modeles">Voir tous les modèles<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h16M13 5l7 7-7 7"/></svg></a>
</section>
