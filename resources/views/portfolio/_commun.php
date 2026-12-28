<?php
/**
 * Socle PHP des modèles refaits (D-065) : marron, clair, lima, ras, solo.
 * Prépare les données et quelques morceaux de HTML ; la mise en page, les couleurs et les animations restent propres à chaque modèle.
 * Côté navigateur : public/js/portfolio-scene.js. Inclus par `require` en tête de modèle, dans la portée de $portfolio.
 */
if (!isset($portfolio)) { http_response_code(400); exit('Données portfolio manquantes.'); }
require_once app_path('Support/Legacy/video_inline.php');
require_once app_path('Support/Legacy/portfolio_clean.php');

foreach (['competences','langues','pourquoi_moi','formations','experiences','projets','services','formations_proposees','temoignages','faq'] as $f) {
    if (isset($portfolio[$f]) && is_string($portfolio[$f])) $portfolio[$f] = json_decode($portfolio[$f], true) ?: [];
    if (!isset($portfolio[$f])) $portfolio[$f] = [];
}
pf_clean_blank_sections($portfolio); // retire les lignes vides : une section sans contenu ne s'affiche pas

$e    = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES);
$has  = fn(string $k) => !empty($portfolio[$k]);
$src  = function ($p) { $p = trim((string) $p); return $p === '' ? '' : (preg_match('~^(https?:|data:image)~i', $p) ? $p : '/' . ltrim($p, '/')); };
$url  = fn($u, $base = 'https://') => preg_match('~^https?://~i', (string) $u) ? $u : $base . ltrim((string) $u, '@/');
$mot  = fn($x, $k = 'nom') => trim(is_array($x) ? (string) ($x[$k] ?? '') : (string) $x);
/** Longueur du mot le plus long : règle la taille des grands titres pour qu'aucun mot ne soit coupé */
// Place prise par un mot, en « lettres ordinaires » : une capitale compte pour 1,3 et un M ou un W pour 1,7, sinon un nom tout en capitales sort de l'écran.
$largeurMot = function ($m) {
    $n = mb_strlen($m); $l = preg_match_all('/[MWÆŒ]/u', $m); $c = preg_match_all('/\p{Lu}/u', $m) - $l;
    return (int) ceil($n + max(0, $c - 1) * .3 + $l * .7);
};
$longueur = fn($t, $min = 4) => max($min, max(array_map($largeurMot, preg_split('/\s+/u', trim(strip_tags((string) $t))) ?: [''])));
$lettre = fn($t, $defaut = 'P') => $e(mb_strtoupper(mb_substr(trim((string) $t) ?: $defaut, 0, 1)));

$prenom = trim((string) ($portfolio['prenom'] ?? ''));
$nom    = trim((string) ($portfolio['nom'] ?? ''));
$plein  = trim("$prenom $nom") ?: 'Portfolio';
$titre  = trim((string) ($portfolio['titre'] ?? ''));
$bio    = trim((string) ($portfolio['bio'] ?? ''));
$photo  = $src($portfolio['photo_path'] ?? '');
$long   = $longueur($plein);
$wa     = preg_replace('/\D/', '', (string) ($portfolio['whatsapp'] ?? ''));

$imgFormation = fn(array $fp) => $src(($fp['image_path'] ?? '') ?: ($fp['image_data'] ?? ''));

$menu = array_filter([
    'about' => $bio !== '' ? 'À propos' : null,
    'competences' => ($has('competences') || $has('langues')) ? 'Compétences' : null,
    'why' => $has('pourquoi_moi') ? 'Atouts' : null,
    'parcours' => ($has('formations') || $has('experiences')) ? 'Parcours' : null,
    'projects' => $has('projets') ? 'Projets' : null,
    'services' => $has('services') ? 'Services' : null,
    'formations' => $has('formations_proposees') ? 'Formations' : null,
    'temoignages' => $has('temoignages') ? 'Avis' : null,
    'faq' => $has('faq') ? 'FAQ' : null,
]);

/** Chiffres renseignés : [[9, "ans d'expérience"], …] */
$chiffres = [];
foreach ([['nb_annees', "ans d'expérience", "an d'expérience"], ['nb_projets', 'projets réalisés', 'projet réalisé'], ['nb_clients', 'clients accompagnés', 'client accompagné']] as [$k, $pl, $si]) {
    $v = (int) ($portfolio[$k] ?? 0);
    if ($v > 0) $chiffres[] = [$v, $v > 1 ? $pl : $si];
}

/** « Statistique libre » du formulaire (ex. « 24 h / 7 j disponible »), sous les chiffres */
$mention = trim((string) ($portfolio['stat_custom'] ?? ''));
$mention = $mention === '' ? '' : '<p class="ab-mention" style="margin:18px 0 0;font-weight:600">' . $e($mention) . '</p>';

/** Parcours, dans l'ordre du formulaire : date, titre, lignes de texte, image */
$etapes = ['Expériences' => [], 'Formation' => []];
foreach ($portfolio['experiences'] as $x) if (!empty($x['lieu'])) {
    $at = trim((string) ($x['attestation'] ?? ''));
    $etapes['Expériences'][] = ['date' => (string) ($x['duree'] ?? ''), 'titre' => $x['lieu'], 'lignes' => array_filter([(string) ($x['description'] ?? ''),
        $at === '' || mb_strtolower($at) === 'non' ? '' : (mb_strtolower($at) === 'oui' ? 'Attestation obtenue' : 'Attestation : ' . $at)]), 'img' => $src($x['attestation_image'] ?? ''), 'alt' => 'Attestation, ' . $x['lieu']];
}
foreach ($portfolio['formations'] as $x) if (!empty($x['filiere'])) {
    $etapes['Formation'][] = ['date' => (string) ($x['annee'] ?? ''), 'titre' => $x['filiere'], 'lignes' => array_filter([(string) ($x['ecole'] ?? ''), (string) ($x['diplome'] ?? '')]),
        'img' => $src($x['diplome_image'] ?? ''), 'alt' => 'Diplôme, ' . $x['filiere']];
}
$etapes = array_filter($etapes);

/** Projets affichables, médias préparés */
$projets = [];
foreach ($portfolio['projets'] as $i => $p) {
    $ph   = array_values(array_filter((array) ($p['photos'] ?? []), fn($x) => is_string($x) && $x !== ''));
    $vid  = trim((string) ($p['lien_video'] ?? '')) ?: (!empty($p['video_path']) ? $src($p['video_path']) : '');
    $lien = trim((string) ($p['lien_projet'] ?? ''));
    $t    = trim((string) ($p['titre'] ?? ''));
    if ($t === '' && !$ph && $vid === '' && $lien === '') continue;
    $projets[] = ['id' => 'pfi-pj-' . $i, 'titre' => $t, 'description' => trim((string) ($p['description'] ?? '')), 'photos' => array_map($src, $ph), 'lien' => $lien, 'video' => $vid !== '' ? pf_video_info($vid) : null];
}
/** Cadre du projet : vidéo lue sur place, sinon photos superposées (la première porte la classe « vue »), sinon une initiale */
$cadreProjet = function (array $p) use ($e, $lettre) {
    $h = '<div class="proj-gallery' . (!empty($p['video']['vertical']) ? ' is-vert' : '') . '">';
    if ($p['video']) $h .= pf_video_inline_card($p['video'], ['title' => $p['titre'], 'id' => $p['id'], 'badge' => true]);
    elseif ($p['photos']) foreach ($p['photos'] as $j => $s) $h .= '<img' . ($j === 0 ? ' class="vue"' : '') . ' src="' . $e($s) . '" alt="' . ($j === 0 ? $e($p['titre']) : '') . '" loading="lazy">';
    else $h .= '<span class="pj-vide" aria-hidden="true">' . $lettre($p['titre']) . '</span>';
    return $h . '</div>';
};
$liensProjet = function (array $p, string $c1 = 'bt bt-s', string $c2 = 'bt bt-2 bt-s') use ($e) {
    $h = '';
    if ($p['lien'] !== '') $h .= '<a class="' . $c1 . '" href="' . $e($p['lien']) . '" target="_blank" rel="noopener">Voir le projet</a>';
    if ($p['video']) $h .= '<button type="button" class="' . $c2 . '" onclick="pfiPopup(document.getElementById(\'' . $p['id'] . '\'))">Voir la vidéo</button>';
    elseif (count($p['photos']) > 1) $h .= '<button type="button" class="' . $c2 . '" data-photos>Voir les ' . count($p['photos']) . ' photos</button>';
    return $h === '' ? '' : '<div class="pj-b">' . $h . '</div>';
};

/** Avis affichables */
$avis = [];
foreach ($portfolio['temoignages'] as $t) {
    if (empty($t['nom']) && empty($t['texte'])) continue;
    $tv = !empty($t['video_path']) ? $src($t['video_path']) : trim((string) ($t['lien_video'] ?? ''));
    $avis[] = ['nom' => (string) ($t['nom'] ?? ''), 'poste' => (string) ($t['poste'] ?? ''), 'texte' => (string) ($t['texte'] ?? ''), 'note' => max(0, min(5, (int) ($t['note'] ?? 0))),
        'photo' => $src(($t['photo'] ?? '') ?: ($t['photo_path'] ?? '')), 'video' => $tv !== '' ? pf_video_info($tv) : null];
}
$etoiles = function (int $n) {
    if ($n < 1) return '';
    $h = '<div class="et" role="img" aria-label="' . $n . ' sur 5">';
    for ($s = 0; $s < 5; $s++) $h .= '<svg viewBox="0 0 24 24" aria-hidden="true"' . ($s >= $n ? ' class="non"' : '') . '><path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8-6.2-3.2L5.8 21 7 14.2 2 9.3l6.9-1z"/></svg>';
    return $h . '</div>';
};
$videoAvis = fn(array $t) => $t['video'] ? '<div class="testi-media' . (!empty($t['video']['vertical']) ? ' is-vert' : '') . '">' . pf_video_inline_card($t['video'], array_merge(['title' => $t['nom'], 'thumb' => $t['photo'], 'size' => 'sm'], $t['photo'] !== '' ? ['contain' => false] : [])) . '</div>' : '';
$auteur = fn(array $t) => '<div class="av-p">' . ($t['photo'] !== '' ? '<img src="' . $e($t['photo']) . '" alt="' . $e($t['nom']) . '">' : '<i aria-hidden="true">' . $lettre($t['nom'], 'C') . '</i>')
    . '<div><b>' . $e($t['nom']) . '</b>' . ($t['poste'] !== '' ? '<span>' . $e($t['poste']) . '</span>' : '') . '</div></div>';

/** Boutons et liens de contact */
$boutonsContact = function (string $c1 = 'bt', string $c2 = 'bt bt-2') use ($portfolio, $wa, $e) {
    $m = trim((string) ($portfolio['email'] ?? ''));
    return ($m !== '' ? '<a class="' . $c1 . '" href="mailto:' . $e($m) . '?subject=' . rawurlencode('Contact depuis votre portfolio') . '">Envoyer un email</a>' : '')
        . ($wa !== '' ? '<a class="' . ($m !== '' ? $c2 : $c1) . '" href="https://wa.me/' . $wa . '?text=' . rawurlencode("Bonjour, j'ai vu votre portfolio.") . '" target="_blank" rel="noopener">Écrire sur WhatsApp</a>' : '');
};
$liensContact = function () use ($portfolio, $e, $url) {
    $g = fn($k) => trim((string) ($portfolio[$k] ?? '')); $h = '';
    if ($g('email') !== '') $h .= '<a href="mailto:' . $e($g('email')) . '">' . $e($g('email')) . '</a>';
    if ($g('telephone') !== '') $h .= '<a href="tel:' . $e(preg_replace('/[^\d+]/', '', $g('telephone'))) . '">' . $e($g('telephone')) . '</a>';
    foreach (['linkedin' => ['LinkedIn', 'https://'], 'instagram' => ['Instagram', str_contains($g('instagram'), 'instagram.com') ? 'https://' : 'https://instagram.com/'], 'facebook' => ['Facebook', 'https://']] as $k => [$lib, $base]) {
        if ($g($k) !== '') $h .= '<a href="' . $e($url($g($k), $base)) . '" target="_blank" rel="noopener">' . $lib . '</a>';
    }
    if ($g('localisation') !== '') $h .= '<span>' . $e($g('localisation')) . '</span>';
    return $h;
};
$credit = '<span>© ' . date('Y') . ' ' . $e($plein) . '</span><span>Propulsé par <a href="/" target="_blank" rel="noopener">' . $e(defined('APP_NAME') ? (string) APP_NAME : 'PortfolioHub') . '</a></span>';

/**
 * Pied de page (D-127), même présentation que Mack : identité et réseaux, navigation, services, contact, mentions.
 * Couleurs : --pp-f (fond) --pp-t (texte) --pp-d (texte discret) --pp-l (traits) --pp-a (survol) ; chaque modèle a aussi son mouvement (.pp-c).
 */
$pied = function () use ($portfolio, $e, $url, $wa, $menu, $plein, $titre, $bio, $mot, $credit) {
    $g = fn($k) => trim((string) ($portfolio[$k] ?? ''));
    $ic = ['facebook' => ['Facebook', '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>'], 'instagram' => ['Instagram', '<rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.4A4 4 0 1 1 12.6 8 4 4 0 0 1 16 11.4zM17.5 6.5h.01"/>'],
        'linkedin' => ['LinkedIn', '<path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-4 0v7h-4v-7a6 6 0 0 1 6-6zM2 9h4v12H2z"/><circle cx="4" cy="4" r="2"/>'],
        'github' => ['GitHub', '<path d="M9 19c-5 1.5-5-2.5-7-3m14 6v-3.9a3.4 3.4 0 0 0-.9-2.6c3.1-.4 6.4-1.5 6.4-7A5.4 5.4 0 0 0 20 4.8 5 5 0 0 0 19.9 1S18.7.7 16 2.5a13.4 13.4 0 0 0-7 0C6.3.7 5.1 1 5.1 1A5 5 0 0 0 5 4.8a5.4 5.4 0 0 0-1.5 3.7c0 5.5 3.3 6.6 6.4 7a3.4 3.4 0 0 0-.9 2.6V22"/>']];
    $res = '';
    foreach ($ic as $k => [$lib, $d]) if ($g($k) !== '') {
        $base = ($k === 'instagram' && !str_contains($g($k), 'instagram.com')) ? 'https://instagram.com/' : (($k === 'github' && !str_contains($g($k), 'github.com')) ? 'https://github.com/' : 'https://');
        $res .= '<a href="' . $e($url($g($k), $base)) . '" target="_blank" rel="noopener" aria-label="' . $lib . '"><svg viewBox="0 0 24 24" aria-hidden="true">' . $d . '</svg></a>';
    }
    $nav = ''; foreach ($menu as $id => $lib) $nav .= '<li><a href="#' . $id . '">' . $e($lib) . '</a></li>';
    $sv = ''; foreach (array_slice($portfolio['services'], 0, 5) as $s) { $n = $mot($s) ?: $mot($s, 'titre'); if ($n !== '') $sv .= '<li><a href="#services">' . $e($n) . '</a></li>'; }
    $co = ($g('telephone') !== '' ? '<li><a href="tel:' . $e(preg_replace('/[^\d+]/', '', $g('telephone'))) . '">' . $e($g('telephone')) . '</a></li>' : '')
        . ($g('email') !== '' ? '<li><a href="mailto:' . $e($g('email')) . '">' . $e($g('email')) . '</a></li>' : '')
        . ($wa !== '' ? '<li><a href="https://wa.me/' . $wa . '" target="_blank" rel="noopener">WhatsApp</a></li>' : '') . ($g('localisation') !== '' ? '<li>' . $e($g('localisation')) . '</li>' : '');
    $court = trim(preg_replace('/\s+/u', ' ', strip_tags($bio))); if (mb_strlen($court) > 130) $court = preg_replace('/\s+\S*$/u', '', mb_substr($court, 0, 130)) . '…';
    $col = fn($t, $l, $i) => $l === '' ? '' : '<div class="pp-c" style="--i:' . $i . '"><h2>' . $t . '</h2><ul>' . $l . '</ul></div>';
    return '<footer class="pp rv" id="pied"><div class="pp-in"><div class="pp-g">
  <div class="pp-c pp-m" style="--i:0"><a class="pp-n" href="#hero">' . $e($plein) . '</a>' . ($titre !== '' ? '<p class="pp-j">' . $e($titre) . '</p>' : '') . ($court !== '' ? '<p>' . $e($court) . '</p>' : '') . ($res !== '' ? '<div class="pp-r">' . $res . '</div>' : '') . '</div>
  ' . $col('Navigation', $nav, 1) . $col('Services', $sv, 2) . $col('Contact', $co, 3) . '
</div><div class="pied-l">' . $credit . '</div></div></footer>';
};
$piedCss = '.pp{position:relative;z-index:1;background:var(--pp-f,var(--bg));color:var(--pp-t,var(--ink));padding:clamp(56px,7vw,104px) clamp(20px,4.5vw,64px) 26px;overflow:hidden;--d:var(--pp-d,var(--stone));--t:var(--pp-l,var(--line))}
.js .pp.rv:not(.vu){opacity:1;transform:none}
.pp-in{max-width:1280px;margin:0 auto}
.pp-g{display:grid;grid-template-columns:minmax(0,1.7fr) repeat(auto-fit,minmax(150px,1fr));gap:44px clamp(28px,4vw,64px)}
.pp-n{display:inline-block;font-family:var(--fd);font-size:clamp(1.75rem,2.6vw,2.5rem);font-weight:700;line-height:1.05;letter-spacing:-.03em;overflow-wrap:anywhere}
.pp-j{margin-top:10px;font-weight:600}.pp-j+p,.pp-n+p:not(.pp-j){margin-top:12px;max-width:38ch;color:var(--d)}
.pp h2{font-family:var(--fd);font-size:1.0625rem;font-weight:700;line-height:1.3;letter-spacing:0}
.pp ul{list-style:none;margin-top:14px}.pp li{color:var(--d);overflow-wrap:anywhere}
.pp li a{display:inline-block;padding:5px 0;background:linear-gradient(currentColor,currentColor) 0 calc(100% - 3px)/0 1.5px no-repeat;transition:background-size .5s var(--ease),color .3s}
.pp li a:hover,.pp li a:focus-visible{color:var(--pp-a,var(--ac));background-size:100% 1.5px}
.pp-r{display:flex;flex-wrap:wrap;gap:10px;margin-top:24px}
.pp-r a{display:grid;place-items:center;width:44px;height:44px;border-radius:var(--pp-ra,50%);box-shadow:inset 0 0 0 1.5px var(--t);transition:background .3s,color .3s,transform .5s var(--ease)}
.pp-r a:hover{background:var(--pp-a,var(--ac));color:var(--pp-f,var(--bg));transform:translateY(-3px)}
.pp-r svg{width:19px;height:19px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.pp .pied-l{position:relative;margin-top:clamp(40px,5vw,72px);padding-top:18px;border:0;color:var(--d);font-size:.9375rem;display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px 24px}
.pp .pied-l::before{content:"";position:absolute;top:0;left:0;right:0;height:1px;background:var(--t);transform-origin:0;transition:transform 1.4s var(--ease) .3s}
.js .pp:not(.vu) .pied-l::before{transform:scaleX(0)}
.pp-c{transition:opacity .8s var(--ease),transform 1s var(--ease),clip-path 1s var(--ease),filter .9s;transition-delay:calc(var(--i)*90ms)}
@media(max-width:900px){.pp-g{grid-template-columns:1fr 1fr}.pp-m{grid-column:1/-1}.pp-g:has(>:nth-child(4))>:nth-child(2){grid-row:span 2}}
@media(max-width:560px){.pp-g{gap:34px 20px}.pp .pied-l{flex-direction:column}}
@media(prefers-reduced-motion:reduce){.pp-c,.pp .pied-l::before{transition:none!important;opacity:1!important;transform:none!important;clip-path:none!important;filter:none!important}}
@media print{.pp-c{opacity:1!important;transform:none!important;clip-path:none!important;filter:none!important}}';

/** Barre de navigation : mêmes repères partout (menus personnalisés, script commun), habillage propre au modèle */
$navigation = function () use ($menu, $plein, $e) {
    $l = '';
    foreach ($menu as $id => $lib) $l .= '<a href="#' . $id . '">' . $e($lib) . '</a>' . "\n    ";
    return '<nav class="nav" id="nav" aria-label="Navigation">
  <a class="nav-nom" href="#hero">' . $e($plein) . '</a>
  <div class="nav-l">
    ' . $l . '</div>
  <button type="button" class="nav-m" id="navM" aria-expanded="false" aria-controls="volet">Menu</button>
  <a class="nav-cta" href="#contact">Contact</a>
</nav>
<div class="volet" id="volet">
    ' . $l . '</div>
';
};
/** En-tête commun ; $police : famille(s) du modèle, servies par le site (D-073). */
$entete = fn(string $police) => '<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>' . $e($plein) . ' — Portfolio</title>
<meta name="description" content="' . $e(mb_substr($bio, 0, 160)) . '">
<script>document.documentElement.classList.add("js");</script>
<link href="/css/polices.css?v=1" rel="stylesheet">
';
/** Fin de page : lecteur vidéo, scripts, agrandissement des photos */
$scripts = function (string $modele, array $avant = []) {
    pf_video_inline_assets(['accent' => 'var(--ac)', 'accent2' => 'var(--ac2)']);
    foreach ([...$avant, 'portfolio-scene', 'portfolio-' . $modele] as $s) echo '<script src="/js/' . $s . '.js?v=' . @filemtime(public_path("js/$s.js")) . '" defer></script>' . "\n";
    require app_path('Support/Legacy/testi_zoom.php');
    require app_path('Support/Legacy/project_photo_zoom.php');
};

/**
 * CSS sans parti pris pour lima, ras et solo : remise à zéro, cadres, avis, accordéon, questions, menu plein écran.
 * Lit les variables du modèle : --bg --ink --stone --line --ac --rad (arrondi des images) --fd --fb --ease.
 */
$socle = <<<'CSS'
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth;-webkit-text-size-adjust:100%}
body{font-family:var(--fb);font-size:1.0625rem;line-height:1.55;background:var(--bg);color:var(--ink);overflow-x:clip;-webkit-font-smoothing:antialiased}
img{display:block;max-width:100%}
a{color:inherit;text-decoration:none}
button{font:inherit;color:inherit;background:none;border:0;cursor:pointer}
ul,ol{list-style:none}
:focus-visible{outline:2px solid var(--ac);outline-offset:4px;border-radius:6px}
.sec{position:relative;padding:clamp(76px,10vw,150px) clamp(20px,4.5vw,64px)}
.in{max-width:1280px;margin:0 auto}
.sec-title,h3{overflow-wrap:break-word}
.sec-title{font-family:var(--fd);text-wrap:balance}
.sec>.in>.sec-title{margin-bottom:clamp(34px,5vw,76px)}
.w,.l{display:inline-block}
.bt{display:inline-flex;align-items:center;justify-content:center;min-height:54px;padding:14px 28px;line-height:1.2;transition:background .3s,color .3s,border-color .3s,transform .5s var(--ease)}
.bt:active{transform:scale(.97)}
.bt-s{min-height:44px;padding:10px 20px;font-size:.9375rem}
.nav{position:fixed;z-index:60;top:0;left:0;right:0;display:flex;align-items:center;gap:24px;padding:18px clamp(20px,4.5vw,64px);transition:transform .6s var(--ease),background .4s}
.nav.cache{transform:translateY(-110%)}
.nav:focus-within{transform:none}
.nav-nom{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:600}
.nav-l{display:flex;gap:22px}
.nav-l a{padding:6px 0;font-size:.9375rem;transition:color .2s}
.nav-cta{display:inline-flex;align-items:center;min-height:42px;padding:8px 20px;font-size:.9375rem;font-weight:600;white-space:nowrap}
.nav-m{display:none;min-height:42px;padding:8px 6px;font-weight:600}
.volet{position:fixed;inset:0;z-index:55;display:flex;flex-direction:column;justify-content:center;padding:90px 24px 40px;overflow-y:auto;background:var(--bg);opacity:0;visibility:hidden;transition:opacity .35s,visibility .35s}
.volet.ouvert{opacity:1;visibility:visible}
.volet a{padding:7px 0;font-family:var(--fd);font-size:clamp(1.875rem,9vw,2.875rem);line-height:1.1;letter-spacing:-.03em}
.hero{position:relative}
.hero-a{display:flex;flex-wrap:wrap;gap:12px}
.pj-c h3{text-wrap:balance}
.pj-c p{white-space:pre-line}
.pj-b{display:flex;flex-wrap:wrap;gap:10px;margin-top:20px}
.proj-gallery{position:relative;width:100%;aspect-ratio:var(--ar,1.4);overflow:hidden;border-radius:var(--rad);background:var(--carte)}
.proj-gallery.is-vert{aspect-ratio:9/14}
.proj-gallery>img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:0;transition:opacity .7s}
.proj-gallery>img.vue{opacity:1}
.proj-gallery:not(.is-vert) :is(video,.pfi img){object-fit:cover!important}
.pj-vide{position:absolute;inset:0;display:grid;place-items:center;font-family:var(--fd);font-size:clamp(5.625rem,15vw,13.75rem);color:var(--ac)}
.pc-img{display:inline-block;margin-top:16px}
.pc-img img{max-height:150px;width:auto;border-radius:var(--rad)}
.sv-h{display:flex;align-items:center;justify-content:space-between;gap:20px;width:100%;text-align:left}
.sv-h span:first-child{min-width:0;overflow-wrap:break-word}
.sv-d{display:grid;grid-template-rows:1fr;transition:grid-template-rows .7s var(--ease)}
.js .sv-d{grid-template-rows:0fr}.js .ouvert>.sv-d{grid-template-rows:1fr}
.sv-d>div{overflow:hidden;min-height:0}
.plus{position:relative;flex:0 0 22px;height:22px}
.plus::before,.plus::after{content:"";position:absolute;left:0;top:10px;width:22px;height:2px;border-radius:2px;background:currentColor;transition:transform .6s var(--ease)}
.plus::after{transform:rotate(90deg)}
.ouvert>.sv-h .plus::after,details[open] .plus::after{transform:none}
.fo-i{aspect-ratio:4/3;overflow:hidden;border-radius:var(--rad);background:var(--carte);display:grid;place-items:center;font-family:var(--fd);font-size:7.5rem;color:var(--ac)}
.fo-i img{width:100%;height:100%;object-fit:cover}
.fo-c{display:flex;flex-direction:column}
.fo-c h3{margin-top:18px;font-size:1.4375rem;font-weight:600;line-height:1.2}
.fo-c p{margin-top:6px;color:var(--stone)}
.fo-f{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-top:auto;padding-top:18px;font-weight:600}
.et{display:flex;gap:4px;color:var(--ac)}
.et svg{width:20px;height:20px;fill:currentColor}
.et .non{opacity:.22}
.testi-card{display:flex;flex-direction:column;gap:20px}
.testi-card blockquote{overflow-wrap:break-word;text-wrap:pretty}
.av-p{display:flex;align-items:center;gap:14px}
.av-p img,.av-p i{flex:0 0 auto;width:50px;height:50px;border-radius:50%;object-fit:cover}
.av-p i{display:grid;place-items:center;background:var(--ac);color:var(--bg);font-style:normal;font-weight:700}
.av-p b{display:block;line-height:1.3;font-weight:600}
.av-p span{color:var(--stone);font-size:.9375rem}
.testi-media{position:relative;width:100%;aspect-ratio:16/10;overflow:hidden;border-radius:var(--rad)}
.testi-media.is-vert{aspect-ratio:9/16;max-height:480px}
.fq details{border-top:1px solid var(--line);overflow:hidden}
.fq details:last-child{border-bottom:1px solid var(--line)}
.fq summary{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:24px 0;font-size:clamp(1.1875rem,1.9vw,1.6875rem);line-height:1.25;cursor:pointer;list-style:none}
.fq summary::-webkit-details-marker{display:none}
.fq details p{max-width:64ch;padding-bottom:28px;color:var(--stone)}
.ct-l{display:flex;flex-wrap:wrap;gap:10px 26px}
.ct-l>*{overflow-wrap:anywhere}
.ct-l a{text-decoration:underline;text-decoration-color:var(--line);text-underline-offset:5px;transition:text-decoration-color .3s}
.ct-l a:hover{text-decoration-color:currentColor}
.pied-l{display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px 24px;padding-top:18px;border-top:1px solid var(--line);font-size:.9375rem;color:var(--stone)}
.js .rv:not(.vu){opacity:0;transform:translateY(36px)}
.rv{transition:opacity .9s var(--ease),transform 1.1s var(--ease)}
@media(max-width:1080px){.nav-l{display:none}.nav-m{display:block}.nav{gap:14px}}
@media(max-width:560px){body{font-size:1rem}.pied-l{flex-direction:column}}
@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}*,*::before,*::after{animation:none!important;transition-duration:.001s!important}}

CSS;
