<?php
/**
 * BASE MACK (D-129) — sections, cartes et polices du modèle Mack, partagées par tous les modèles.
 * Chaque modèle garde ses couleurs (--ac --bg --ink --stone --mk-c) et son propre mouvement (data-effet, lu par public/js/portfolio-projets.js).
 *   $projetsMack($liste, 'envol')   projets : cartes empilées comme des dossiers, titres toujours visibles, mosaïque de photos
 *   $servicesMack($services)        services : grille encadrée, numérotée
 *   $mackProjetsCss, $mackCss       feuilles des projets, puis des titres et des autres cartes (à placer après celle du modèle)
 */
$mkIcone = fn(string $d) => '<svg viewBox="0 0 24 24" aria-hidden="true">' . $d . '</svg>';
/** Projets affichables, médias préparés */
$projetsListe = function (array $liste) {
    $src = fn($v) => ($v = trim((string) $v)) === '' ? '' : (preg_match('~^(https?:|data:image)~i', $v) ? $v : '/' . ltrim($v, '/')); $r = [];
    foreach ($liste as $i => $p) {
        if (!is_array($p)) continue;
        $ph  = array_values(array_filter((array) ($p['photos'] ?? []), fn($x) => is_string($x) && $x !== ''));
        $vid = trim((string) ($p['lien_video'] ?? '')) ?: (!empty($p['video_path']) ? $src($p['video_path']) : '');
        $g   = fn(string $k) => trim((string) ($p[$k] ?? ''));
        if ($g('titre') === '' && !$ph && $vid === '' && $g('lien_projet') === '') continue;
        $r[] = ['id' => 'pfi-pj-' . $i, 'titre' => $g('titre'), 'type' => $g('type') ?: $g('categorie'), 'description' => $g('description'), 'photos' => array_map($src, $ph), 'lien' => $g('lien_projet'), 'video' => $vid !== '' ? pf_video_info($vid) : null];
    }
    return $r;
};
$projetsMack = function (array $liste, string $effet) use ($mkIcone) {
    $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $h = '<div class="pm" id="pm" data-effet="' . $e($effet) . '" style="--n:' . count($liste) . '">';
    foreach (array_values($liste) as $i => $p) {
        $nb = count($p['photos']); $vert = !empty($p['video']['vertical']);
        if ($p['video']) $m = '<div class="proj-gallery' . ($vert ? ' is-vert' : '') . '">' . pf_video_inline_card($p['video'], ['title' => $p['titre'], 'id' => $p['id'], 'badge' => true] + ($nb && pf_video_thumb($p['video']) === '' ? ['thumb' => $p['photos'][0], 'contain' => false] : [])) . '</div>';   // sans miniature : la première photo sert d'image d'attente
        elseif ($nb) {
            $m = '<div class="pm-z z' . min(5, $nb) . '">';
            foreach (array_slice($p['photos'], 0, 5) as $j => $s) $m .= '<div style="--j:' . $j . '"><img src="' . $e($s) . '" alt="' . ($j === 0 ? $e($p['titre']) : '') . '" loading="lazy">' . ($j === 4 && $nb > 5 ? '<span class="pm-plus" aria-hidden="true">+' . ($nb - 5) . '</span>' : '') . '</div>';
            $m .= '</div>';
        } else $m = '<div class="pm-z z1"><div class="pm-vide" aria-hidden="true">' . $e(mb_strtoupper(mb_substr($p['titre'] !== '' ? $p['titre'] : 'P', 0, 1))) . '</div></div>';
        $b = ($nb ? '<button type="button" class="pm-b" data-photos>' . $mkIcone('<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/>') . 'Photos (' . $nb . ')</button>' : '')
            . ($p['video'] ? '<button type="button" class="pm-b" onclick="pfiPopup(document.getElementById(\'' . $e($p['id']) . '\'))">' . $mkIcone('<circle cx="12" cy="12" r="10"/><path d="m10 8 6 4-6 4z"/>') . 'Vidéo</button>' : '')
            . ($p['lien'] !== '' ? '<a class="pm-b" href="' . $e($p['lien']) . '" target="_blank" rel="noopener">' . $mkIcone('<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 0 20 15.3 15.3 0 0 1 0-20"/>') . 'Voir le projet</a>' : '');
        $h .= '<div class="pm-o" style="--i:' . $i . '"><article class="pj-c pm-c"><header class="pm-h"><span class="pm-n" aria-hidden="true">' . str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) . '</span><h3 class="pm-t">' . $e($p['titre'] !== '' ? $p['titre'] : 'Projet ' . ($i + 1)) . '</h3>'
            . (($p['type'] ?? '') !== '' ? '<span class="pm-g">' . $e($p['type']) . '</span>' : '') . '</header><div class="pm-k"><div class="pm-m">' . $m . '</div><div class="pm-x">' . ($b !== '' ? '<div class="pm-bs">' . $b . '</div>' : '')
            . ($p['description'] !== '' ? '<p class="pm-d' . (mb_strlen($p['description']) < 170 ? ' court' : '') . '">' . nl2br($e($p['description'])) . '</p>' : '')
            . ($p['video'] && $nb > 1 ? '<div class="pm-s" aria-hidden="true">' . implode('', array_map(fn($s) => '<img src="' . $e($s) . '" alt="" loading="lazy">', array_slice($p['photos'], 0, 3))) . '</div>' : '') . '</div></div></article></div>';
    }
    return $h . '</div>';
};
$servicesMack = function (array $services) {
    $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); $h = ''; $k = 0;
    foreach ($services as $s) {
        $t = trim((string) (is_array($s) ? (($s['titre'] ?? '') ?: ($s['nom'] ?? '')) : $s)); if ($t === '') continue;
        $g = fn($c) => is_array($s) ? trim((string) ($s[$c] ?? '')) : ''; $im = $g('photo') ?: $g('image');
        $h .= '<li style="--k:' . ($k % 3) . '"><span class="sv-n" aria-hidden="true">' . str_pad((string) ++$k, 2, '0', STR_PAD_LEFT) . '</span>' . ($im !== '' && !str_starts_with($im, 'data:') ? '<img src="' . $e('/' . ltrim($im, '/')) . '" alt="" loading="lazy">' : '')
            . '<h3>' . $e($t) . '</h3>' . ($g('description') !== '' ? '<p>' . nl2br($e($g('description'))) . '</p>' : '') . ($g('prix') !== '' ? '<span class="sv-p">À partir de ' . $e($g('prix')) . '</span>' : '') . '</li>';
    }
    return '<ul class="sv" id="sv">' . $h . '</ul>';
};
$mackProjetsCss = <<<'CSS'
#projects,#projets{overflow-x:clip}
.pm{--mk:var(--mk-c,var(--bg));--pas:52px;--tete:58px;display:flex;flex-direction:column;gap:28px;margin:0 auto}
.pm-c{position:relative;display:flex;flex-direction:column;background:var(--mk);color:var(--ink);border:2px solid var(--ac);border-radius:22px;overflow:hidden}
.pm-c::after{content:"";position:absolute;inset:0;z-index:4;background:var(--bg);opacity:var(--nuit,0);pointer-events:none}
.pm-h{position:relative;z-index:5;display:flex;align-items:center;gap:16px;min-height:var(--tete);padding:8px clamp(16px,2.4vw,32px);border-bottom:2px solid var(--ac);background:var(--mk)}
.pm-n{flex:none;font-family:var(--fd);font-size:1.5rem;line-height:1;color:var(--ac);font-variant-numeric:tabular-nums}
.pm-t{flex:1;min-width:0;font-family:var(--fd);font-weight:400;font-size:clamp(1.375rem,2.2vw,2rem);line-height:1.12;letter-spacing:-.01em;overflow-wrap:anywhere}
.pm-g{flex:none;max-width:45%;padding:4px 10px;border:1px solid color-mix(in srgb,var(--ac) 60%,transparent);border-radius:4px;font-size:.8125rem;font-weight:600;line-height:1.3}
.pm-k{flex:1;min-height:0;display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,1fr)}
.pm-m{min-width:0;min-height:0;padding:clamp(14px,1.6vw,24px);display:grid;place-items:center}
.pm-z{display:grid;gap:8px;width:100%;height:100%;min-height:clamp(300px,34vw,460px);padding:8px;border:2px solid var(--ac);border-radius:16px;grid-template:minmax(0,1fr)/minmax(0,1fr)}
.pm-z>div{position:relative;min-width:0;min-height:0;border-radius:10px;overflow:hidden;background:color-mix(in srgb,var(--ac) 14%,var(--mk))}
.pm-z img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;transition:scale .9s var(--ease)}
.pm-z>div:hover img{scale:1.06}
.pm-z.z2{grid-template:minmax(0,1fr)/repeat(2,minmax(0,1fr))}
.pm-z.z3{grid-template:repeat(2,minmax(0,1fr))/minmax(0,2fr) minmax(0,1fr)}.pm-z:is(.z3,.z5)>:first-child{grid-row:1/3}
.pm-z.z4{grid-template:repeat(2,minmax(0,1fr))/repeat(2,minmax(0,1fr))}
.pm-z.z5{grid-template:repeat(2,minmax(0,1fr))/minmax(0,2fr) repeat(2,minmax(0,1fr))}
.pm-plus{position:absolute;inset:0;display:grid;place-items:center;background:rgba(0,0,0,.5);color:#fff;font-family:var(--fd);font-size:2.25rem;pointer-events:none}
.pm-vide{display:grid;place-items:center;font-family:var(--fd);font-size:clamp(7rem,16vw,15rem);line-height:1;color:var(--ac)}
.pm .proj-gallery{position:relative;width:100%;height:100%;min-height:clamp(260px,30vw,420px);aspect-ratio:auto;border:2px solid var(--ac);border-radius:16px;overflow:hidden;clip-path:none}
.pm .proj-gallery.is-vert{width:auto;max-width:100%;aspect-ratio:9/16;min-height:440px;margin:0 auto}
.pm-x{min-width:0;min-height:0;display:flex;flex-direction:column;gap:18px;padding:clamp(18px,2.2vw,32px) clamp(16px,2.6vw,40px) clamp(18px,2.2vw,32px) clamp(4px,1vw,16px);overflow-y:auto;scrollbar-width:thin}
.pm-bs{display:flex;flex-wrap:wrap;gap:10px}
.pm-b{display:inline-flex;align-items:center;gap:8px;min-height:44px;padding:9px 18px;border:1.5px solid color-mix(in srgb,var(--ink) 30%,transparent);border-radius:50px;font:600 .9375rem/1.2 var(--fb);color:var(--ink);background:transparent;cursor:pointer;transition:border-color .25s,background .25s,color .25s}
.pm-b:hover,.pm-b:focus-visible{border-color:var(--ac);background:var(--ac);color:var(--mk-t,var(--bg))}
.pm-b svg{width:17px;height:17px;flex:none;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.pm-d{max-width:62ch;font-size:clamp(1rem,1.15vw,1.125rem);line-height:1.65;overflow-wrap:break-word;white-space:normal!important}
.pm-d.court{font-size:clamp(1.125rem,1.65vw,1.5rem);line-height:1.5}
.pm-s{display:grid;grid-template-columns:repeat(auto-fit,minmax(0,1fr));gap:8px;margin-top:auto;padding-top:8px}
.pm-s img{width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:10px}
/* pile : posée par le script quand l'écran s'y prête */
.pm.pile{gap:46vh;--haut:var(--mk-haut,clamp(18px,4vh,44px));padding-bottom:16vh}
.pm.pile .pm-o{position:sticky;top:calc(var(--haut) + var(--i)*var(--pas));height:calc(100vh - var(--haut) - clamp(18px,4vh,44px) - (var(--n) - 1)*var(--pas))}
.pm.pile .pm-c{height:100%;will-change:transform}
.pm.pile :is(.pm-z,.proj-gallery){min-height:0!important}
.pm.pile .pm-h{height:var(--tete);cursor:pointer}
.pm.pile .pm-t{display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:1;overflow:hidden}
.pm.bouge .pm-z>div{opacity:calc(var(--e,1)*2.2 - var(--j)*.22);transform:translate3d(calc((1 - var(--e,1))*(var(--j) - 1)*60px),calc((1 - var(--e,1))*(var(--j) + 1)*46px),0) scale(calc(.82 + var(--e,1)*.18))}
@media(max-width:900px){
  .pm-c{border-radius:18px}.pm-h{padding:10px 16px;gap:12px}.pm-t{font-size:1.5rem}
  .pm-k{display:block}.pm-m{padding:14px 14px 0;display:block}.pm-z{height:clamp(260px,74vw,460px);min-height:0}
  .pm .proj-gallery:not(.is-vert){height:auto;min-height:0;aspect-ratio:var(--ar,1.5)}.pm .proj-gallery.is-vert{height:auto;min-height:0;width:min(100%,300px)}
  .pm-x{padding:18px 16px 22px;overflow:visible}
}
@media(prefers-reduced-motion:reduce){.pm-z>div{opacity:1!important;transform:none!important}}
@media print{.pm{display:block!important;padding:0!important}.pm .pm-o{position:static!important;height:auto!important;margin-bottom:20px}.pm .pm-c{transform:none!important;clip-path:none!important;opacity:1!important;break-inside:avoid}.pm-c::after{display:none}.pm-z>div{opacity:1!important;transform:none!important}}

CSS;
$mackCss = <<<'CSS'
/* ── Base Mack (D-129) : polices, cartes, projets ── */
:is(.sec-title,.hero h1,.hero-name,.pi-c h3,.pc-i h3,.fo-c h3,.ab-n b,.pp-n,.pp h2,.volet a){font-family:var(--fd);font-weight:400;font-stretch:normal;letter-spacing:-.015em}
.sec:not(.ct)>.in>.sec-title{font-size:clamp(2.75rem,6vw,5.75rem);line-height:1}.nav-nom{font-family:var(--fd);font-weight:400;font-size:1.5rem;line-height:1.1}
.pc-i h3{line-height:1.12}.fo-c h3{font-size:clamp(1.5rem,1.9vw,1.75rem);line-height:1.15}.pp h2{font-size:1.375rem}
/* services : grille encadrée et numérotée */
.sv{display:flex;flex-wrap:wrap;gap:2px;padding:0;border:2px solid var(--ac);border-radius:18px;overflow:hidden;background:var(--ac);list-style:none}
.sv li{position:relative;flex:1 1 max(280px,30%);display:block;padding:clamp(24px,2.8vw,40px) clamp(20px,2.4vw,34px);border:0!important;border-radius:0;background:var(--mk-c,var(--bg));color:var(--ink);overflow:hidden;transition:color .4s}
.sv li>*{position:relative}
.sv li>img{width:100%;height:150px;margin-bottom:20px;border-radius:10px;object-fit:cover}
.sv .sv-n{display:block;margin-bottom:clamp(18px,2.4vw,34px);font-family:var(--fd);font-size:3.25rem;line-height:.9;color:var(--ac);transition:color .4s}
.sv h3{font-family:var(--fd);font-weight:400;font-stretch:normal;font-size:clamp(1.625rem,2.1vw,2.125rem);line-height:1.1;letter-spacing:-.01em;overflow-wrap:break-word}
.sv p{margin-top:12px;max-width:54ch;font-size:1.0625rem;line-height:1.6}
.sv .sv-p{display:inline-block;margin-top:18px;padding:6px 12px;border:1.5px solid currentColor;border-radius:5px;font-weight:600}
/* formations, avis, questions : mêmes cadres */
.fo-c{padding:0;border:2px solid var(--ac);border-radius:18px;background:var(--mk-c,var(--bg));overflow:hidden}
.fo-c .fo-i{aspect-ratio:16/10;border-radius:0;border-bottom:2px solid var(--ac)}
.fo-c>:not(.fo-i){margin-left:22px;margin-right:22px}.fo-c .fo-f{padding-bottom:22px}.fo-c>:last-child:not(.fo-f){padding-bottom:26px}
.testi-card{padding:clamp(22px,2.8vw,40px);border:2px solid var(--c,var(--ac));border-radius:18px;background:var(--mk-c,var(--bg));color:var(--ink)}
.testi-card blockquote{font-family:var(--fb);font-weight:400;font-size:clamp(1.125rem,1.6vw,1.5rem);line-height:1.5;letter-spacing:-.005em}.testi-card blockquote.long{font-size:1.0625rem;line-height:1.65}
.fq details{border:0!important;border-bottom:1px solid color-mix(in srgb,var(--ac) 45%,transparent)!important}.fq details:last-child{border-bottom:0!important}
.fq summary{padding:20px 22px;font-family:var(--fb);font-weight:600;font-size:clamp(1.0625rem,1.3vw,1.25rem);line-height:1.4;letter-spacing:0}
.fq details p{padding:0 22px 22px;font-size:1.0625rem;line-height:1.7}
.fq details[open]{background:color-mix(in srgb,var(--ac) 9%,transparent)}
:is(.fq:not(.in),.fq.in>div){border:2px solid var(--ac);border-radius:18px;background:var(--mk-c,var(--bg));overflow:hidden}

CSS;
