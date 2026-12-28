<?php
/**
 * Template : Mack — Ultra Bold
 * Portfolio premium — Noir / Rouge / Blanc
 * Inspiration : motion avatar, influenceur IA, bold typographie
 */

if (!isset($portfolio)) { http_response_code(400); exit('Données portfolio manquantes.'); }

$fullName = htmlspecialchars(trim(($portfolio['nom'] ?? '') . ' ' . ($portfolio['prenom'] ?? '')));
$titre    = htmlspecialchars($portfolio['titre'] ?? '');
$bio      = htmlspecialchars($portfolio['bio']   ?? '');
$loc      = htmlspecialchars($portfolio['localisation'] ?? '');

foreach (['competences','langues','pourquoi_moi','formations','experiences','projets','services','formations_proposees','temoignages','faq'] as $f) {
    if (isset($portfolio[$f]) && is_string($portfolio[$f])) $portfolio[$f] = json_decode($portfolio[$f], true) ?: [];
    if (!isset($portfolio[$f]) || !is_array($portfolio[$f])) $portfolio[$f] = [];
}
require_once app_path('Support/Legacy/portfolio_clean.php');
pf_clean_blank_sections($portfolio); // retire les lignes vides : une section sans contenu ne s'affiche pas
// stat_custom is a plain string, not an array
if (isset($portfolio['stat_custom']) && is_array($portfolio['stat_custom'])) {
    $portfolio['stat_custom'] = '';
}

/**
 * Normalise une valeur de réseau social saisie par l'utilisateur en une URL
 * absolue cliquable, quelle que soit la façon dont elle a été saisie dans le
 * formulaire : URL complète ("https://facebook.com/moi"), domaine sans
 * protocole ("facebook.com/moi"), ou simple identifiant/pseudo ("@moi",
 * "moi"). Sans cette normalisation, un lien sans "http(s)://" est interprété
 * par le navigateur comme un chemin RELATIF au portfolio et ne redirige
 * jamais vers le bon réseau social.
 */
if (!function_exists('mk_social_url')) {
function mk_social_url($value, $platform = '')
{
    $value = trim((string)$value);
    if ($value === '' || $value === '#') return '';
    if (preg_match('#^https?://#i', $value)) return $value;
    if (strpos($value, '@') === 0) $value = substr($value, 1);
    // Domaine déjà présent mais sans protocole (ex: "facebook.com/moi", "wa.me/229...")
    if (preg_match('#^(www\.)?[a-z0-9.-]+\.[a-z]{2,}(/|$)#i', $value)) {
        return 'https://' . ltrim($value, '/');
    }
    $bases = [
        'facebook'  => 'https://facebook.com/',
        'instagram' => 'https://instagram.com/',
        'linkedin'  => 'https://linkedin.com/in/',
        'github'    => 'https://github.com/',
    ];
    $base = $bases[$platform] ?? 'https://';
    return $base . ltrim($value, '/');
}
}

$phone    = $portfolio['telephone'] ?? '';
$whatsapp = $portfolio['whatsapp']  ?? '';
$email    = $portfolio['email']     ?? '';
$facebook = mk_social_url($portfolio['facebook']  ?? '', 'facebook');
$instagram= mk_social_url($portfolio['instagram'] ?? '', 'instagram');
$linkedin = mk_social_url($portfolio['linkedin']  ?? '', 'linkedin');
$github   = mk_social_url($portfolio['github']    ?? '', 'github');
$slug     = $portfolio['slug']      ?? '';
$nbAns    = $portfolio['nb_annees'] ?? '';
$nbClients= $portfolio['nb_clients'] ?? '';
$nbProjets= $portfolio['nb_projets'] ?? '';

$nameParts = explode(' ', trim($fullName), 2);
$heroFirst = $nameParts[0] ?? $fullName;
$heroLast  = $nameParts[1] ?? '';
$initials  = mb_strtoupper(mb_substr((string) ($portfolio['nom'] ?? 'P'), 0, 1) . mb_substr((string) ($portfolio['prenom'] ?? ''), 0, 1));
$photoPath = !empty($portfolio['photo_path']) ? (defined('BASE_PATH') ? rtrim(BASE_PATH,'/').'/'.$portfolio['photo_path'] : '/'.$portfolio['photo_path']) : '';

$svgIcons = [
  '<path d="M20 14.66V20a2 2 0 01-2 2H4a2 2 0 01-2-2V6a2 2 0 012-2h5.34"/><polygon points="18 2 22 6 12 16 8 16 8 12 18 2"/>',
  '<rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/>',
  '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
  '<path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/>',
  '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
  '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
  '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 9l6 6M15 9l-6 6"/>',
  '<circle cx="12" cy="12" r="3"/><path d="M19.07 4.93a10 10 0 010 14.14M4.93 4.93a10 10 0 000 14.14"/>',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="base-path" content="<?= defined('BASE_PATH') ? htmlspecialchars(BASE_PATH) : '' ?>">
<title><?= $fullName ?><?= $titre ? ' — '.$titre : '' ?></title>
<meta name="description" content="<?= mb_substr(strip_tags($bio), 0, 160) ?>">
<link href="/css/polices.css?v=1" rel="stylesheet">
<style>
/* ═══════════════════════════════════════════════
   MACK — VARIABLES & RESET
═══════════════════════════════════════════════ */
:root{
  --red:    #ff0022;
  --red2:   #ff3347;
  --red3:   #c40016;
  --black:  #000000;
  --black2: #000000;
  --black3: #000000;
  --black4: #000000;
  --white:  #ffffff;
  --gray:   #888888;
  --gray2:  #555555;
  --gray3:  #333333;
  --bdr:    rgba(255,255,255,.08);
  --bdr2:   rgba(255,0,34,.35);
  --r:      8px;
  --r2:     14px;
  --r3:     20px;
  --rbtn:   16px; /* rayon commun a tous les boutons : arrondi marque, sans aller jusqu'a la pilule totale */
  --fh:     'Instrument Serif', Georgia, serif;
  --fb:     'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  --ease:   cubic-bezier(.22,1,.36,1);
  --sh:     0 8px 40px rgba(255,0,34,.18);
  --sh2:    0 24px 64px rgba(0,0,0,.7);
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth;font-size:16px}
body{background:var(--black);color:var(--white);font-family:var(--fb);line-height:1.6;overflow-x:hidden;font-weight:500}
a{color:inherit;text-decoration:none}
img{max-width:100%;display:block}
ul{list-style:none}
svg{display:block;stroke-width:2;stroke:currentColor;fill:none}

/* ═══════════════════════════════════════════════
   SCROLLBAR
═══════════════════════════════════════════════ */
::-webkit-scrollbar{width:4px}
::-webkit-scrollbar-track{background:var(--black)}
::-webkit-scrollbar-thumb{background:var(--red);border-radius:2px}

/* ═══════════════════════════════════════════════
   TYPOGRAPHY
═══════════════════════════════════════════════ */
.display{font-family:var(--fh);line-height:.92;letter-spacing:.01em}
.red{color:var(--white)}
.white{color:var(--white)}

/* ═══════════════════════════════════════════════
   REVEAL ANIMATION
═══════════════════════════════════════════════ */
.reveal{opacity:0;transform:translateY(32px);transition:opacity .7s var(--ease),transform .7s var(--ease)}
.reveal.vis{opacity:1;transform:none}
.reveal-l{opacity:0;transform:translateX(-40px);transition:opacity .7s var(--ease),transform .7s var(--ease)}
.reveal-l.vis{opacity:1;transform:none}
.reveal-r{opacity:0;transform:translateX(40px);transition:opacity .7s var(--ease),transform .7s var(--ease)}
.reveal-r.vis{opacity:1;transform:none}
@media(max-width:860px){
  .reveal-l,.reveal-r{transform:translateY(24px)}
}
.delay-1{transition-delay:.1s}.delay-2{transition-delay:.2s}.delay-3{transition-delay:.3s}
.delay-4{transition-delay:.4s}.delay-5{transition-delay:.5s}.delay-6{transition-delay:.6s}
/* Hero animations — triggered immediately, no observer */
@keyframes mkFadeUp{from{opacity:0;transform:translateY(28px)}to{opacity:1;transform:none}}
@keyframes mkFadeR{from{opacity:0;transform:translateX(40px)}to{opacity:1;transform:none}}
.mk-anim{opacity:0;animation:mkFadeUp .75s var(--ease) forwards}
.mk-anim-r{opacity:0;animation:mkFadeR .75s var(--ease) forwards}
.mk-anim.delay-1,.mk-anim-r.delay-1{animation-delay:.12s}
.mk-anim.delay-2,.mk-anim-r.delay-2{animation-delay:.24s}
.mk-anim.delay-3{animation-delay:.36s}
.mk-anim.delay-4{animation-delay:.5s}
.mk-anim.delay-5{animation-delay:.65s}
.mk-anim.delay-6{animation-delay:.8s}

/* ═══════════════════════════════════════════════
   BADGE / LABEL
═══════════════════════════════════════════════ */
.mk-badge{display:inline-flex;align-items:center;gap:8px;background:rgba(255,0,34,.12);border:1px solid var(--bdr2);border-radius:100px;padding:6px 16px 6px 10px;font-size:.7rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--white);margin-bottom:20px}
.mk-badge-dot{width:6px;height:6px;border-radius:50%;background:var(--red);animation:blink 1.4s ease-in-out infinite}
@keyframes blink{0%,100%{opacity:1}50%{opacity:.3}}

/* ═══════════════════════════════════════════════
   BUTTONS
═══════════════════════════════════════════════ */
.btn-red{display:inline-flex;align-items:center;justify-content:center;gap:10px;background:var(--red);color:var(--white);font-family:var(--fh);font-size:1rem;letter-spacing:.08em;padding:16px 36px;border-radius:var(--rbtn);border:none;cursor:pointer;transition:background .2s,transform .2s,box-shadow .2s;box-shadow:0 4px 24px rgba(255,0,34,.35);position:relative}
.btn-red:hover{background:var(--red2);transform:translateY(-2px);box-shadow:var(--sh)}
.btn-red svg{width:16px;height:16px;stroke:white;fill:none;flex-shrink:0}
.btn-red::after,.btn-outline::after{content:'';width:7px;height:7px;border-right:2px solid currentColor;border-top:2px solid currentColor;transform:rotate(45deg);transition:transform .25s ease;flex-shrink:0}
.btn-red:hover::after,.btn-outline:hover::after{transform:rotate(45deg) translate(3px,-3px)}
.btn-outline{display:inline-flex;align-items:center;justify-content:center;gap:10px;background:transparent;color:var(--white);font-family:var(--fh);font-size:1rem;letter-spacing:.08em;padding:15px 34px;border-radius:var(--rbtn);border:2px solid rgba(255,255,255,.25);cursor:pointer;transition:.2s;position:relative}
.btn-outline:hover{border-color:var(--red);color:var(--white)}
.btn-outline svg{width:16px;height:16px;stroke:currentColor;fill:none;flex-shrink:0}
@media(max-width:540px){.btn-red,.btn-outline{width:100%;justify-content:center}}

/* ═══════════════════════════════════════════════
   SECTION LAYOUT
═══════════════════════════════════════════════ */
.mk-section{padding:clamp(60px,10vw,120px) 0;position:relative}
.mk-inner{width:100%;margin:0 auto;padding:0 clamp(24px,4vw,72px)}
.mk-sec-label{font-family:var(--fh);font-size:.8rem;letter-spacing:.2em;color:var(--white);text-transform:uppercase;margin-bottom:14px}
.mk-sec-title{font-family:var(--fh);font-size:clamp(2.8rem,5vw,4.2rem);line-height:.9;color:var(--white);margin-bottom:clamp(16px,3vw,28px)}
.mk-sec-title span{color:var(--white)}
.mk-sec-sub{font-size:.95rem;color:var(--white);line-height:1.7;max-width:560px}
.mk-divider{width:48px;height:3px;background:var(--red);margin:20px 0;border-radius:2px}

/* ═══════════════════════════════════════════════
   NAVBAR
═══════════════════════════════════════════════ */
.mk-nav{position:fixed;top:0;left:0;right:0;z-index:1000;transition:background .3s,box-shadow .3s;padding:0}
.mk-nav.scrolled{background:rgba(10,10,10,.96);backdrop-filter:blur(16px);box-shadow:0 1px 0 rgba(255,255,255,.06)}
.mk-nav-inner{max-width:1440px;margin:0 auto;padding:0 clamp(18px,5vw,60px);display:flex;align-items:center;gap:16px;height:72px}
.mk-logo{font-family:var(--fh);font-size:1.6rem;letter-spacing:.04em;color:var(--white);white-space:nowrap}
.mk-logo span{color:var(--white)}
.mk-nav-inner .mk-logo{flex:0 1 auto;min-width:0;max-width:34%;overflow:hidden;text-overflow:ellipsis}
.mk-nav-links{display:flex;align-items:center;gap:clamp(10px,1.6vw,28px);flex:1 1 auto;min-width:0;justify-content:flex-end}
.mk-nav-links a{white-space:nowrap;flex-shrink:0}
.mk-nav-links a{font-size:.76rem;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:var(--white);transition:color .2s;position:relative}
.mk-nav-links a:hover{color:var(--white)}
.mk-nav-links a.active{color:var(--white)}
.mk-nav-links a.active::after{content:'';position:absolute;left:0;right:0;bottom:-8px;height:2px;background:var(--red)}
.mk-nav-links a.mk-nav-cta.active::after{display:none}
.mk-nav-cta{font-family:var(--fh);font-size:.85rem;letter-spacing:.08em;background:var(--red);color:var(--white);padding:10px 24px;border-radius:var(--rbtn);transition:.2s;flex-shrink:0;white-space:nowrap}
.mk-nav-cta:hover{background:var(--red2)}
.mk-hamburger{display:none;flex-direction:column;gap:5px;cursor:pointer;padding:6px;background:none;border:none;flex-shrink:0;margin-left:auto}
.mk-hamburger span{display:block;width:24px;height:2px;background:var(--white);border-radius:1px;transition:.3s}
.mk-hamburger.open span:nth-child(1){transform:translateY(7px) rotate(45deg)}
.mk-hamburger.open span:nth-child(2){opacity:0}
.mk-hamburger.open span:nth-child(3){transform:translateY(-7px) rotate(-45deg)}
.mk-mobile-menu{display:none;position:fixed;inset:0;top:72px;background:rgba(10,10,10,.98);backdrop-filter:blur(20px);z-index:999;padding:40px clamp(18px,5vw,60px);flex-direction:column;gap:0;overflow-y:auto}
.mk-mobile-menu.open{display:flex}
.mk-mobile-menu a{display:block;font-family:var(--fh);font-size:2rem;letter-spacing:.05em;color:var(--white);padding:18px 0;border-bottom:1px solid var(--bdr);transition:color .2s}
.mk-mobile-menu a:hover{color:var(--white)}
.mk-mobile-menu a.active:not(.mk-nav-cta){color:var(--red)}
.mk-mobile-menu a.active:not(.mk-nav-cta)::before{content:'';display:inline-block;width:9px;height:9px;border-radius:50%;background:var(--red);margin-right:14px;vertical-align:middle}
.mk-mobile-menu .mk-nav-cta{margin-top:28px;text-align:center;font-size:1.2rem;padding:16px;border-radius:var(--rbtn)}
/* Format téléphone : le menu passe systématiquement en hamburger */
@media(max-width:900px){.mk-nav-links{display:none}.mk-nav-cta{display:none}.mk-hamburger{display:flex}.mk-nav-inner .mk-logo{max-width:76%;font-size:clamp(1rem,4.2vw,1.4rem);text-overflow:clip}}
/* Format ordinateur : si jamais tous les liens ne tiennent pas sur une seule
   ligne, on bascule aussi sur le hamburger (calcul fait en JS) plutôt que de
   masquer une partie du menu derrière un scroll horizontal invisible */
.mk-nav.mk-nav-compact .mk-nav-links{display:none!important}
.mk-nav.mk-nav-compact .mk-nav-cta{display:none!important}
.mk-nav.mk-nav-compact .mk-hamburger{display:flex!important}

/* ═══════════════════════════════════════════════
   HERO
═══════════════════════════════════════════════ */
.mk-hero{min-height:100vh;display:flex;align-items:center;padding-top:72px;position:relative;overflow:hidden;background:var(--black)}
.mk-hero-bg{position:absolute;inset:0;z-index:0}
.mk-hero-bg-photo{
  position:absolute;top:0;right:0;bottom:0;left:48%;
  background-position:center top;background-size:cover;background-repeat:no-repeat;
  filter:grayscale(.55) brightness(.5) contrast(1.15);
  transform:scale(1.06);
  -webkit-mask-image:linear-gradient(to right,transparent 0%,#000 18%);
  mask-image:linear-gradient(to right,transparent 0%,#000 18%);
}
.mk-hero-veil{
  position:absolute;top:0;right:0;bottom:0;left:48%;
  background:rgba(0,0,0,.5);
  -webkit-mask-image:linear-gradient(to right,transparent 0%,#000 18%);
  mask-image:linear-gradient(to right,transparent 0%,#000 18%);
}
@media(max-width:900px){
  .mk-hero-bg-photo,.mk-hero-veil{left:0;-webkit-mask-image:none;mask-image:none;}
}
.mk-hero-noise{position:absolute;inset:0;opacity:.025;background-image:url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");background-size:200px}
.mk-hero-glow{position:absolute;width:700px;height:700px;border-radius:50%;background:radial-gradient(circle,rgba(255,0,34,.14) 0%,transparent 65%);top:-200px;right:-200px;pointer-events:none}
.mk-hero-glow2{position:absolute;width:400px;height:400px;border-radius:50%;background:radial-gradient(circle,rgba(255,0,34,.08) 0%,transparent 65%);bottom:-100px;left:10%;pointer-events:none}
.mk-hero-grid{position:absolute;inset:0;background-image:linear-gradient(rgba(255,255,255,.025) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.025) 1px,transparent 1px);background-size:80px 80px;mask-image:radial-gradient(ellipse 80% 80% at 50% 50%,#000 30%,transparent 100%)}
.mk-hero-inner{position:relative;z-index:1;width:100%;margin:0 auto;padding:0 clamp(24px,4vw,72px);display:grid;grid-template-columns:minmax(0,1fr) auto;gap:60px;align-items:center}
.mk-hero-content{min-width:0}
.mk-hero-name{font-family:var(--fh);font-size:clamp(4.5rem,12vw,9rem);line-height:.88;color:var(--white);margin-bottom:12px;max-width:100%;overflow-wrap:break-word}
.mk-hero-name .line2{color:var(--white);-webkit-text-stroke:0px;display:block}
.mk-hero-title-tag{display:inline-block;font-size:.78rem;font-weight:700;letter-spacing:.15em;text-transform:uppercase;color:var(--white);border-left:3px solid var(--red);padding-left:14px;margin-bottom:28px}
.mk-hero-bio{font-size:1.05rem;color:var(--white);line-height:1.75;max-width:520px;margin-bottom:36px}
.mk-hero-actions{display:flex;align-items:center;gap:16px;flex-wrap:wrap}
.mk-hero-scroll{display:flex;align-items:center;gap:10px;margin-top:48px;font-size:.7rem;letter-spacing:.15em;text-transform:uppercase;color:var(--white)}
.mk-hero-scroll-line{width:40px;height:1px;background:var(--red)}
.mk-hero-img-wrap{position:relative;flex-shrink:0;display:flex;flex-direction:column;align-items:flex-end;gap:18px;width:clamp(240px,27vw,380px)}
.mk-hero-img-frame{width:clamp(240px,27vw,380px);aspect-ratio:3/4;border-radius:var(--r2);overflow:hidden;position:relative;border:3px solid rgba(255,255,255,.12);box-shadow:0 30px 80px rgba(0,0,0,.65),0 0 0 1px rgba(255,255,255,.04)}
.mk-hero-img-frame img{width:100%;height:100%;object-fit:cover;object-position:top}
.mk-hero-img-frame::after{content:'';position:absolute;inset:0;background:linear-gradient(to top,rgba(10,10,10,.6) 0%,transparent 60%)}
.mk-hero-img-placeholder{width:100%;height:100%;background:var(--black3);display:flex;align-items:center;justify-content:center;font-family:var(--fh);font-size:5rem;color:rgba(255,0,34,.3)}
.mk-hero-tag-badge{position:static;background:var(--red);color:var(--white);border-radius:var(--r);padding:10px 16px;font-family:var(--fb);font-weight:700;font-size:.8rem;letter-spacing:.08em;box-shadow:var(--sh);max-width:clamp(240px,27vw,380px);white-space:normal;line-height:1.5;text-align:right;box-sizing:border-box}
.mk-hero-stats{display:flex;gap:clamp(14px,4vw,28px);margin-top:40px;flex-wrap:nowrap}
.mk-hero-stat{text-align:left;min-width:0}
.mk-hero-stat-num{font-family:var(--fh);font-size:clamp(1.3rem,4.5vw,2.2rem);color:var(--white);line-height:1;white-space:nowrap}
.mk-hero-stat-num span{color:var(--white)}
.mk-hero-stat-label{font-size:clamp(.58rem,1.8vw,.68rem);color:var(--white);text-transform:uppercase;letter-spacing:.1em;margin-top:4px}
.mk-hero-socials{display:flex;gap:12px;margin-top:32px}
.mk-hero-social{width:38px;height:38px;border-radius:var(--r);background:var(--black3);border:1px solid var(--bdr);display:flex;align-items:center;justify-content:center;color:var(--white);transition:.2s}
.mk-hero-social:hover{border-color:var(--red);color:var(--white)}
.mk-hero-social svg{width:16px;height:16px}
@media(max-width:860px){
  .mk-hero-inner{grid-template-columns:minmax(0,1fr);gap:32px;text-align:center}
  .mk-hero-content{display:contents}
  .mk-hero-img-wrap{order:1;display:flex;flex-direction:column;align-items:center;gap:16px;margin:0 auto}
  .mk-hero-tag-badge{position:static;transform:none;white-space:normal;max-width:88vw;text-align:center;line-height:1.4}
  .mk-hero-img-frame{width:clamp(180px,55vw,260px)}
  .mk-hero-title-tag{order:2;align-self:center}
  .mk-hero-name{order:3;font-size:clamp(3.5rem,14vw,7rem);text-align:center}
  .mk-hero-bio{order:4;text-align:center;margin-left:auto;margin-right:auto}
  .mk-hero-actions{order:5;justify-content:center}
  .mk-hero-stats{order:6;justify-content:center;text-align:center}
  .mk-hero-stat{text-align:center}
  .mk-hero-socials{order:7;justify-content:center}
  .mk-hero-scroll{order:8;justify-content:center;margin-left:auto;margin-right:auto}
}
@media(max-width:640px){
  .mk-hero-img-wrap{width:100vw;position:relative;left:50%;right:50%;margin-left:-50vw;margin-right:-50vw;gap:0;align-items:stretch}
  .mk-hero-img-frame{width:100%;border-radius:0;border-left:none;border-right:none}
  .mk-hero-tag-badge{width:100%;max-width:100%;border-radius:0;text-align:center}
}

/* ═══════════════════════════════════════════════
   ABOUT
═══════════════════════════════════════════════ */
.mk-about{background:var(--black)}
.mk-about-inner{display:grid;grid-template-columns:1fr 1fr;gap:clamp(40px,8vw,100px);align-items:center}
.mk-about-img-side{position:relative}
.mk-about-photo{width:100%;aspect-ratio:4/5;border-radius:var(--r2);overflow:hidden;border:1px solid var(--bdr)}
.mk-about-photo img{width:100%;height:100%;object-fit:cover;object-position:top;transition:transform .6s}
.mk-about-photo:hover img{transform:scale(1.04)}
.mk-about-photo-placeholder{width:100%;height:100%;background:var(--black3);display:flex;align-items:center;justify-content:center;font-family:var(--fh);font-size:6rem;color:rgba(255,0,34,.25)}
.mk-about-accent{position:absolute;bottom:-20px;right:-20px;background:var(--red);border-radius:var(--r2);padding:20px 24px;min-width:140px;text-align:center;box-shadow:var(--sh);color:var(--white)}
.mk-about-accent-num{font-family:var(--fh);font-size:2.4rem;color:inherit;line-height:1}
.mk-about-accent-lbl{font-size:.65rem;text-transform:uppercase;letter-spacing:.1em;color:inherit;margin-top:4px}
.mk-about-body{}
.mk-about-bio{font-size:1.02rem;color:var(--white);line-height:1.85;margin-bottom:32px}
.mk-skills-wrap{margin-top:0}
.mk-skills-cols{display:grid;grid-template-columns:1.3fr 1fr;gap:clamp(40px,6vw,80px);align-items:start}
@media(max-width:768px){.mk-skills-cols{grid-template-columns:1fr;gap:40px}}
.mk-skills-title{font-family:var(--fh);font-size:.75rem;letter-spacing:.18em;text-transform:uppercase;color:var(--white);margin-bottom:20px;display:flex;align-items:center;gap:10px}
.mk-skills-title::after{content:'';flex:1;height:1px;background:var(--bdr)}
.mk-skills-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px 24px}
.mk-skill-item{display:flex;flex-direction:column;gap:6px}
.mk-skill-label{display:flex;justify-content:space-between;align-items:center}
.mk-skill-name{font-size:.78rem;font-weight:600;color:var(--white);letter-spacing:.03em;text-transform:uppercase}
.mk-skill-pct{font-size:.68rem;font-weight:700;color:var(--white);font-family:var(--fh)}
.mk-skill-bar{height:3px;background:rgba(255,255,255,.08);border-radius:2px;overflow:hidden}
.mk-skill-fill{height:100%;background:var(--red);border-radius:2px;width:0;transition:width 1.2s cubic-bezier(.4,0,.2,1)}
/* Langues parlées */
.mk-langs-wrap{margin-top:0}
.mk-langs-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:16px;max-width:900px;margin:0 auto}
.mk-lang-card{
  background:var(--black2);border:2px solid var(--red);border-radius:var(--r2);
  padding:22px 20px;display:flex;align-items:center;gap:16px;transition:.25s;
}
.mk-lang-card:hover{background:rgba(255,0,34,.05);transform:translateY(-3px);}
.mk-lang-avatar{
  width:52px;height:52px;border-radius:50%;flex-shrink:0;
  display:flex;align-items:center;justify-content:center;
  background:var(--red);color:var(--white);
  font-family:var(--fh);font-weight:700;font-size:1.05rem;letter-spacing:.02em;
}
.mk-lang-info{display:flex;flex-direction:column;gap:6px;min-width:0}
.mk-lang-name{font-size:.92rem;font-weight:700;color:var(--white);letter-spacing:.03em;text-transform:uppercase}
.mk-lang-dots{display:flex;gap:5px}
.mk-lang-dot{width:8px;height:8px;border-radius:50%;background:rgba(255,255,255,.12);flex-shrink:0}
.mk-lang-dot.filled{background:var(--red)}
.mk-lang-lvl{font-size:.68rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--white)}
@media(max-width:768px){.mk-about-inner{grid-template-columns:1fr}.mk-about-accent{bottom:-12px;right:12px}}

/* ═══════════════════════════════════════════════
   SERVICES
═══════════════════════════════════════════════ */
.mk-services{background:var(--black)}
.mk-services-header{display:flex;align-items:flex-end;justify-content:space-between;gap:24px;margin-bottom:clamp(36px,6vw,60px);flex-wrap:wrap}
.mk-svc-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:2px;background:var(--red);border:2px solid var(--red);border-radius:var(--r2);overflow:hidden}
.mk-svc-card{background:var(--black);padding:clamp(24px,4vw,40px) clamp(20px,3vw,32px);position:relative;overflow:hidden;cursor:default;transition:background .25s}
.mk-svc-card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:var(--red);transform:scaleX(0);transform-origin:left;transition:transform .35s var(--ease)}
.mk-svc-card:hover{background:var(--black2)}
.mk-svc-card:hover::before{transform:scaleX(1)}
.mk-svc-num{font-family:var(--fh);font-size:4rem;color:var(--red);line-height:1;position:absolute;top:16px;right:20px;transition:color .25s;opacity:.9}
.mk-svc-card:hover .mk-svc-num{color:var(--white);opacity:1}
.mk-svc-icon{width:44px;height:44px;border-radius:var(--r);background:rgba(255,0,34,.1);border:1px solid var(--bdr2);display:flex;align-items:center;justify-content:center;margin-bottom:20px}
.mk-svc-icon svg{width:20px;height:20px;stroke:var(--red)}
.mk-svc-img{width:100%;height:140px;border-radius:var(--r);overflow:hidden;margin-bottom:20px;border:1px solid var(--bdr2)}
.mk-svc-img img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .35s var(--ease)}
.mk-svc-card:hover .mk-svc-img img{transform:scale(1.06)}
.mk-svc-name{font-family:var(--fh);font-size:1.3rem;letter-spacing:.02em;color:var(--white);margin-bottom:10px;line-height:1.2}
.mk-svc-desc{font-size:.9rem;color:var(--white);line-height:1.7}
.mk-svc-price{display:inline-block;margin-top:16px;font-family:var(--fh);font-size:.85rem;letter-spacing:.06em;color:var(--white);border:1px solid var(--bdr2);border-radius:3px;padding:5px 12px}
@media(max-width:860px){.mk-svc-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:540px){.mk-svc-grid{grid-template-columns:1fr;background:transparent;border:none;gap:12px;}.mk-svc-card{border:2px solid var(--red);border-radius:var(--r2)}}

/* FORMATIONS PROPOSÉES */
.mk-fp-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}
.mk-fp-card{background:var(--black2);border:2px solid var(--red);border-radius:var(--r2);overflow:hidden;transition:.25s,transform .25s}
.mk-fp-card:hover{border-color:var(--red);transform:translateY(-4px)}
.mk-fp-img{aspect-ratio:16/10;overflow:hidden;position:relative;background:var(--black3);display:flex;align-items:center;justify-content:center}
.mk-fp-img img{width:100%;height:100%;object-fit:cover}
.mk-fp-badge{position:absolute;top:12px;right:12px;background:var(--white);color:var(--black);font-family:var(--fh);font-size:.8rem;letter-spacing:.04em;padding:4px 12px;border-radius:3px}
.mk-fp-body{padding:22px 24px}
.mk-fp-title{font-family:var(--fh);font-size:1.2rem;letter-spacing:.01em;color:var(--white);margin-bottom:8px}
.mk-fp-desc{font-size:.88rem;color:var(--white);line-height:1.55;margin-bottom:16px;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.mk-fp-footer{display:flex;align-items:center;justify-content:space-between;gap:10px}
.mk-fp-price{font-family:var(--fh);font-size:.95rem;color:var(--white)}
.mk-fp-btn{display:inline-flex;align-items:center;gap:6px;font-size:.68rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--red);border:1.5px solid var(--red);border-radius:var(--rbtn);padding:8px 16px;transition:.2s;white-space:nowrap}
.mk-fp-btn:hover{background:var(--red);color:var(--white);}
@media(max-width:860px){.mk-fp-grid{grid-template-columns:1fr 1fr}}
@media(max-width:540px){.mk-fp-grid{grid-template-columns:1fr}}

/* ═══════════════════════════════════════════════
   POURQUOI / WHY
═══════════════════════════════════════════════ */
.mk-why{background:var(--black);overflow:hidden}
.mk-why::before{content:'WHY';position:absolute;font-family:var(--fh);font-size:18rem;color:rgba(255,255,255,.015);top:50%;left:50%;transform:translate(-50%,-50%);pointer-events:none;white-space:nowrap;letter-spacing:.05em}
.mk-why-header{text-align:center;margin-bottom:clamp(40px,6vw,64px)}
.mk-why-header .mk-sec-sub{margin:0 auto}
.mk-why-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:16px;position:relative;z-index:1}
.mk-why-card{background:var(--black);border:2px solid var(--red);border-radius:var(--r2);padding:clamp(22px,3vw,36px);display:flex;gap:20px;align-items:flex-start;transition:.25s}
.mk-why-card:hover{border-color:var(--red);background:rgba(255,0,34,.04)}
.mk-why-num{font-family:var(--fh);font-size:3rem;line-height:1;color:var(--red);flex-shrink:0;width:52px;transition:.25s}
.mk-why-card:hover .mk-why-num{color:var(--white);}
.mk-why-body{}
.mk-why-icon{width:38px;height:38px;border-radius:var(--r);background:rgba(255,0,34,.1);border:1px solid var(--bdr2);display:flex;align-items:center;justify-content:center;margin-bottom:14px}
.mk-why-icon svg{width:17px;height:17px;stroke:var(--red)}
.mk-why-title{font-family:var(--fh);font-size:1.15rem;letter-spacing:.02em;color:var(--white);margin-bottom:8px}
.mk-why-desc{font-size:.9rem;color:var(--white);line-height:1.7}
@media(max-width:640px){.mk-why-grid{grid-template-columns:1fr}}

/* ═══════════════════════════════════════════════
   PROJETS
═══════════════════════════════════════════════ */
.mk-projects{background:var(--black)}
.mk-proj-header{display:flex;align-items:flex-end;justify-content:space-between;gap:24px;margin-bottom:clamp(36px,6vw,60px);flex-wrap:wrap}

/* ── PROJETS : cartes empilées façon Lima, avec bordure rouge sur chaque bloc ── */
.mk-stack-wrap{position:relative;}
.mk-stack-outer{height:105vh;position:relative;}
.mk-stack-outer:last-child{height:100vh;}
.mk-stack-item{
  position:sticky;top:14px;height:calc(92vh - 14px);min-height:520px;
  background:var(--black2);
  display:flex;flex-direction:row;align-items:stretch;
  margin:0 clamp(10px,2.5vw,48px);
  border-radius:var(--r3);
  border:2px solid var(--red);
  box-shadow:var(--sh2);
  overflow:hidden;
}
.mk-stack-media-col{flex:0 0 44%;display:flex;align-items:stretch;padding:24px;}
.mk-stack-info-col{flex:1;min-width:0;display:flex;flex-direction:column;justify-content:flex-start;overflow:hidden;}
.mk-stack-title-bar{
  display:flex;align-items:center;gap:14px;flex-wrap:wrap;row-gap:4px;
  padding:16px clamp(16px,5vw,48px);flex-shrink:0;
  background:var(--black3);
  border:2px solid var(--red);
}
.mk-stack-num{font-family:var(--fh);font-weight:700;font-size:1.2rem;color:var(--red);flex-shrink:0;}
.mk-stack-title-text{font-family:var(--fh);font-weight:700;font-size:clamp(1.25rem,2.6vw,1.9rem);color:var(--white);letter-spacing:.01em;min-width:0;flex:1;overflow-wrap:break-word;word-break:break-word;}
.mk-stack-tag{margin-left:auto;font-size:.62rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--white);border:1px solid var(--bdr2);border-radius:2px;padding:3px 8px;flex-shrink:0;}
.mk-stack-body{padding:16px clamp(16px,5vw,48px) 20px;overflow-y:auto;flex:1;min-height:0;display:flex;flex-direction:column;}
.mk-stack-mosaic{
  display:grid;gap:8px;
  position:relative;width:100%;height:100%;
  border:2px solid var(--red);border-radius:var(--r2);padding:8px;box-sizing:border-box;
}
.mk-stack-mosaic-item{position:relative;border-radius:var(--r);overflow:hidden;background:var(--black3);}
.mk-stack-mosaic-item img{width:100%;height:100%;object-fit:cover;display:block;}
.mk-stack-mosaic-ph{display:flex;align-items:center;justify-content:center;}
.mk-stack-mosaic-ph svg{width:40px;height:40px;stroke:var(--gray2);}
/* Vidéo affichée directement dans la carte projet (priorité vidéo) */
.mk-stack-mosaic.mk-stack-vid{display:block;}
.mk-vid-box{position:relative;width:100%;height:100%;border-radius:var(--r);overflow:hidden;background:#000;}
.mk-vid-box iframe,.mk-vid-box video{position:absolute;inset:0;width:100%;height:100%;border:none;background:#000;display:block;}
.mk-vid-box video{object-fit:contain;}
.mk-vid-facade{position:absolute;inset:0;width:100%;height:100%;border:none;padding:0;cursor:pointer;background:#111 center/cover no-repeat;display:flex;align-items:center;justify-content:center;}
.mk-vid-facade::after{content:'';position:absolute;inset:0;background:linear-gradient(180deg,rgba(0,0,0,.05),rgba(0,0,0,.4));transition:background .3s;}
.mk-vid-facade:hover::after{background:linear-gradient(180deg,rgba(0,0,0,0),rgba(0,0,0,.2));}
.mk-vid-play{position:relative;z-index:1;width:66px;height:66px;border-radius:50%;background:var(--red);display:flex;align-items:center;justify-content:center;box-shadow:0 8px 28px rgba(0,0,0,.5);transition:transform .25s;}
.mk-vid-play svg{margin-left:3px;}
.mk-vid-facade.fit-contain{background-size:contain;background-color:#000;}
.mk-vid-facade.no-thumb{background-image:linear-gradient(135deg,var(--black3),#000);}
.mk-vid-plat{position:absolute;z-index:1;left:12px;bottom:12px;font-size:.7rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#fff;background:rgba(0,0,0,.5);padding:5px 12px;border-radius:50px;}
.mk-vid-fallback{padding:36px 28px;text-align:center;color:#fff;display:flex;flex-direction:column;align-items:center;gap:16px;background:#111;border-radius:8px;max-width:92vw;}
.mk-vid-fallback p{margin:0;font-size:.9rem;opacity:.8;line-height:1.6;}
.mk-vid-fallback a{display:inline-flex;padding:10px 20px;border-radius:50px;background:var(--red);color:#fff;font-weight:700;font-size:.82rem;text-decoration:none;}
.mk-testi-media img.mk-thumb-fit{object-fit:contain;background:#000;}
.mk-vid-facade:hover .mk-vid-play{transform:scale(1.1);}
@media(max-width:900px){.mk-stack-mosaic.mk-stack-vid.is-vertical{height:440px;}}
/* Aucune photo (placeholder) : occupe tout l'espace */
.mk-stack-mosaic.mk-mosaic-0{grid-template-columns:1fr;grid-template-rows:1fr;}
/* 1 photo : couvre toute la mosaïque */
.mk-stack-mosaic.mk-mosaic-1{grid-template-columns:1fr;grid-template-rows:1fr;}
/* 2 photos : côte à côte, moitié-moitié */
.mk-stack-mosaic.mk-mosaic-2{grid-template-columns:1fr 1fr;grid-template-rows:1fr;}
/* 3 photos : une grande à gauche, deux empilées à droite */
.mk-stack-mosaic.mk-mosaic-3{grid-template-columns:2fr 1fr;grid-template-rows:1fr 1fr;}
.mk-stack-mosaic.mk-mosaic-3 .mk-stack-mosaic-item:nth-child(1){grid-column:1;grid-row:1/3;}
.mk-stack-mosaic.mk-mosaic-3 .mk-stack-mosaic-item:nth-child(2){grid-column:2;grid-row:1;}
.mk-stack-mosaic.mk-mosaic-3 .mk-stack-mosaic-item:nth-child(3){grid-column:2;grid-row:2;}
/* 4 photos : grille 2x2 égale */
.mk-stack-mosaic.mk-mosaic-4{grid-template-columns:1fr 1fr;grid-template-rows:1fr 1fr;}
/* 5 photos (max affiché) : une grande à gauche + 4 en grille 2x2 à droite */
.mk-stack-mosaic.mk-mosaic-5{grid-template-columns:2fr 1fr 1fr;grid-template-rows:1fr 1fr;}
.mk-stack-mosaic.mk-mosaic-5 .mk-stack-mosaic-item:nth-child(1){grid-column:1;grid-row:1/3;}
.mk-stack-mosaic.mk-mosaic-5 .mk-stack-mosaic-item:nth-child(2){grid-column:2;grid-row:1;}
.mk-stack-mosaic.mk-mosaic-5 .mk-stack-mosaic-item:nth-child(3){grid-column:3;grid-row:1;}
.mk-stack-mosaic.mk-mosaic-5 .mk-stack-mosaic-item:nth-child(4){grid-column:2;grid-row:2;}
.mk-stack-mosaic.mk-mosaic-5 .mk-stack-mosaic-item:nth-child(5){grid-column:3;grid-row:2;}
.mk-stack-btns{display:flex;flex-wrap:nowrap;gap:10px;margin-bottom:14px;flex-shrink:0;overflow-x:auto;padding-bottom:2px;}
.mk-stack-btn{
  display:inline-flex;align-items:center;gap:7px;font-size:.72rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;
  color:var(--white);background:var(--black3);border:1px solid var(--bdr);border-radius:50px;
  padding:9px 16px;cursor:pointer;font-family:var(--fb);text-decoration:none;transition:.2s;flex-shrink:0;white-space:nowrap;
}
.mk-stack-btn:hover{border-color:var(--red);color:var(--red);}
.mk-stack-btn svg{width:14px;height:14px;flex-shrink:0;}
.mk-stack-desc{
  font-size:.85rem;color:var(--white);line-height:1.7;
  border:2px solid var(--red);border-radius:var(--r);padding:10px 12px;box-sizing:border-box;
  margin-top:6px;flex:1;min-height:60px;overflow-y:auto;
}

@media(max-width:900px){
  .mk-stack-item{flex-direction:column;}
  .mk-stack-info-col{display:contents;}
  .mk-stack-body{display:contents;}
  .mk-stack-title-bar{order:1;}
  .mk-stack-media-col{order:2;flex:none;padding:16px 16px 0;}
  .mk-stack-btns{order:3;padding:0 16px;margin-top:16px;}
  .mk-stack-desc{order:4;margin-left:16px;margin-right:16px;}
  .mk-stack-mosaic{height:240px;}
}
@media(max-width:680px){
  .mk-stack-item{height:auto;min-height:0;position:relative;top:0!important;}
  .mk-stack-outer{height:auto;margin-bottom:28px;}
  .mk-stack-outer:last-child{height:auto;}
  .mk-stack-mosaic{height:280px;}
  .mk-stack-title-bar{padding:14px 16px;gap:8px;}
  .mk-stack-title-text{font-size:1.05rem;line-height:1.3;}
  .mk-stack-body{overflow-y:visible;}
}

/* ── Visionneuse médias (galerie photos / vidéo des projets) ── */
.mk-media-modal{
  position:fixed;inset:0;background:rgba(5,5,8,.94);display:none;align-items:center;justify-content:center;
  z-index:9999;opacity:0;transition:opacity .25s ease;
}
.mk-media-modal.open{display:flex;opacity:1}
.mk-media-body{display:flex;align-items:center;justify-content:center;max-width:92vw;max-height:92vh}
.mk-media-close{
  position:absolute;top:20px;right:20px;width:42px;height:42px;border-radius:50%;
  background:rgba(255,255,255,.08);border:1px solid var(--bdr);color:var(--white);
  display:flex;align-items:center;justify-content:center;cursor:pointer;transition:.2s;
}
.mk-media-close:hover{background:var(--red);border-color:var(--red)}
.mk-media-nav{
  position:absolute;top:50%;transform:translateY(-50%);width:48px;height:48px;border-radius:50%;
  background:rgba(255,255,255,.08);border:1px solid var(--bdr);color:var(--white);
  display:flex;align-items:center;justify-content:center;cursor:pointer;transition:.2s;
}
.mk-media-nav:hover{background:var(--red);border-color:var(--red)}
.mk-media-nav.prev{left:24px}
.mk-media-nav.next{right:24px}
@media(max-width:640px){
  .mk-media-nav{width:38px;height:38px}
  .mk-media-nav.prev{left:8px}
  .mk-media-nav.next{right:8px}
  .mk-media-close{top:10px;right:10px}
}

/* ── Popup "Voir le site" (iframe) ── */
.mk-site-popup{
  position:fixed;inset:0;background:rgba(5,5,8,.94);display:none;align-items:center;justify-content:center;
  z-index:9999;opacity:0;transition:opacity .25s ease;padding:16px;
}
.mk-site-popup.open{display:flex;opacity:1}
.mk-site-popup-inner{
  background:var(--black2);border:1px solid var(--bdr);border-radius:var(--r2);
  display:flex;flex-direction:column;overflow:hidden;box-shadow:0 32px 80px rgba(0,0,0,.7);
  width:100%;max-width:1080px;height:calc(100svh - 80px);
}
.mk-site-popup-topbar{display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid var(--bdr);flex-shrink:0;gap:10px}
.mk-site-popup-title{font-family:var(--fh);font-size:.95rem;font-weight:700;color:var(--white);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mk-site-popup-actions{display:flex;gap:8px;align-items:center;flex-shrink:0}
.mk-site-popup-newtab,.mk-site-popup-close{
  width:32px;height:32px;border-radius:50%;background:rgba(255,255,255,.08);border:1px solid var(--bdr);
  color:var(--white);display:flex;align-items:center;justify-content:center;cursor:pointer;transition:.2s;
}
.mk-site-popup-newtab svg,.mk-site-popup-close svg{width:14px;height:14px}
.mk-site-popup-close{font-size:.85rem}
.mk-site-popup-close:hover,.mk-site-popup-newtab:hover{background:var(--red);border-color:var(--red)}
.mk-site-iframe{width:100%;flex:1;border:none;background:var(--white);min-height:0;display:block}

/* ═══════════════════════════════════════════════
   PARCOURS (FORMATIONS + EXPÉRIENCES)
═══════════════════════════════════════════════ */
.mk-parcours{background:var(--black)}
.mk-parcours-cols{display:grid;grid-template-columns:1fr 1fr;gap:56px}
.mk-parcours-col-title{font-family:var(--fh);font-size:1.3rem;letter-spacing:.03em;color:var(--white);margin-bottom:28px;padding-bottom:14px;border-bottom:1px solid var(--bdr);display:flex;align-items:center;gap:10px}
.mk-parcours-col-title::before{content:'';width:8px;height:8px;border-radius:50%;background:var(--red);flex-shrink:0}
@media(max-width:768px){.mk-parcours-cols{grid-template-columns:1fr;gap:44px}}
.mk-timeline{position:relative;padding-left:28px}
.mk-timeline::before{content:'';position:absolute;left:6px;top:0;bottom:0;width:1px;background:linear-gradient(to bottom,var(--red),transparent)}
.mk-tl-item{position:relative;margin-bottom:36px}
.mk-tl-dot{position:absolute;left:-28px;top:6px;width:13px;height:13px;border-radius:50%;background:var(--red);box-shadow:0 0 0 3px rgba(255,0,34,.15)}
.mk-tl-period{font-size:.68rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--white);margin-bottom:6px}
.mk-tl-title{font-family:var(--fh);font-size:1.3rem;letter-spacing:.02em;color:var(--white);margin-bottom:4px}
.mk-tl-org{font-size:.82rem;font-weight:600;color:var(--white);margin-bottom:10px}
.mk-tl-desc{font-size:.92rem;color:var(--white);line-height:1.7}
.mk-tl-media{margin-top:12px;display:inline-block;border-radius:10px;overflow:hidden;border:1px solid rgba(255,255,255,.15);box-shadow:0 6px 18px rgba(0,0,0,.25);cursor:pointer}
.mk-lightbox{position:fixed;inset:0;z-index:9999;background:rgba(10,10,10,.9);display:none;align-items:center;justify-content:center;padding:32px;backdrop-filter:blur(3px)}
.mk-lightbox.open{display:flex}
.mk-lightbox img{max-width:min(90vw,900px);max-height:88vh;border-radius:12px;box-shadow:0 30px 80px rgba(0,0,0,.5)}
.mk-lightbox-close{position:absolute;top:22px;right:28px;width:42px;height:42px;border-radius:50%;background:rgba(255,255,255,.1);border:1.5px solid rgba(255,255,255,.25);color:#fff;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:1.3rem;transition:.2s}
.mk-lightbox-close:hover{background:rgba(255,255,255,.2)}
.mk-tl-media img{display:block;width:150px;height:100px;object-fit:cover;transition:transform .35s ease}
.mk-tl-media:hover img{transform:scale(1.06)}
.mk-tl-media-ph{margin-top:12px;width:150px;height:100px;display:flex;align-items:center;justify-content:center;border-radius:10px;border:1px dashed var(--bdr2);background:var(--black2);}
.mk-tl-media-ph svg{width:28px;height:28px;stroke:var(--gray2);}

/* ═══════════════════════════════════════════════
   TÉMOIGNAGES
═══════════════════════════════════════════════ */
.mk-testi{background:var(--black);overflow:hidden}
.mk-testi::after{content:'';position:absolute;inset:0;background:repeating-linear-gradient(45deg,transparent,transparent 40px,rgba(255,0,34,.012) 40px,rgba(255,0,34,.012) 41px);pointer-events:none}
.mk-testi-header{text-align:center;margin-bottom:clamp(36px,6vw,60px)}
.mk-testi-header .mk-sec-sub{margin:0 auto}
.mk-testi-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;position:relative;z-index:1}
.mk-testi-card{background:var(--black2);border:2px solid var(--red);border-radius:var(--r2);padding:clamp(20px,3vw,32px);display:flex;flex-direction:column;transition:.25s;position:relative;overflow:hidden}
.mk-testi-card::before{content:'';position:absolute;top:0;left:0;width:100%;height:2px;background:linear-gradient(90deg,transparent,var(--red),transparent);transform:scaleX(0);transition:.35s var(--ease)}
.mk-testi-card:hover{border-color:rgba(255,0,34,.25);transform:translateY(-4px);box-shadow:0 16px 40px rgba(0,0,0,.5)}
.mk-testi-card:hover::before{transform:scaleX(1)}
.mk-testi-stars{display:flex;gap:3px;margin-bottom:16px}
.mk-testi-star{width:13px;height:13px;fill:#f59e0b}
.mk-testi-quote{font-family:Georgia,serif;font-size:2.8rem;line-height:.8;color:rgba(255,0,34,.25);margin-bottom:8px}
.mk-testi-media{position:relative;width:100%;aspect-ratio:16/10;border-radius:6px;overflow:hidden;margin-bottom:14px;cursor:pointer;background:var(--black3);}
.mk-testi-media img{width:100%;height:100%;object-fit:cover;display:block;}
.mk-testi-media-ph{width:100%;height:100%;background:linear-gradient(135deg,rgba(255,0,34,.15),var(--black3));}
.mk-testi-play{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.4);color:var(--white);transition:background .2s;}
.mk-testi-media:hover .mk-testi-play{background:rgba(255,0,34,.55);}
.mk-testi-text{font-size:.94rem;color:var(--white);line-height:1.8;font-style:italic;flex:1;margin-bottom:20px}
.mk-testi-author{display:flex;align-items:center;gap:12px;padding-top:16px;border-top:1px solid var(--bdr)}
.mk-testi-avatar{width:42px;height:42px;border-radius:50%;overflow:hidden;flex-shrink:0;background:var(--red);display:flex;align-items:center;justify-content:center;font-family:var(--fh);font-size:.95rem;color:var(--white)}
.mk-testi-avatar img{width:100%;height:100%;object-fit:cover}
.mk-testi-name{font-size:.85rem;font-weight:700;color:var(--white)}
.mk-testi-role{font-size:.68rem;color:var(--white);margin-top:2px}
@media(max-width:860px){.mk-testi-grid{grid-template-columns:1fr 1fr}}
@media(max-width:540px){.mk-testi-grid{grid-template-columns:1fr;gap:12px}}

/* ═══════════════════════════════════════════════
   FAQ
═══════════════════════════════════════════════ */
.mk-faq{background:var(--black)}
.mk-faq-inner{display:grid;grid-template-columns:1fr 1.6fr;gap:clamp(40px,8vw,100px);align-items:start}
.mk-faq-side{}
.mk-faq-side-title{font-family:var(--fh);font-size:clamp(2.8rem,5vw,4.5rem);line-height:.9;color:var(--white);margin-bottom:24px}
.mk-faq-side-title span{color:var(--white);display:block}
.mk-faq-side-sub{font-size:.88rem;color:var(--white);line-height:1.75;margin-bottom:32px}
.mk-faq-contact-pill{display:inline-flex;align-items:center;gap:10px;background:var(--red);border-radius:var(--rbtn);padding:14px 22px;font-family:var(--fh);font-size:.9rem;letter-spacing:.06em;color:var(--white);transition:.2s}
.mk-faq-contact-pill:hover{background:var(--red2)}
.mk-faq-contact-pill svg{width:16px;height:16px;stroke:white;fill:none}
.mk-faq-list{display:flex;flex-direction:column;gap:0;border:2px solid var(--red);border-radius:var(--r2);overflow:hidden}
.mk-faq-item{border-bottom:1px solid var(--bdr2);cursor:pointer;transition:background .2s}
.mk-faq-item:last-child{border-bottom:none}
.mk-faq-item:hover{background:rgba(255,0,34,.04)}
.mk-faq-item.open{background:rgba(255,0,34,.06)}
.mk-faq-q{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:20px 22px;font-size:.9rem;font-weight:700;color:var(--white);line-height:1.4}
.mk-faq-icon{width:30px;height:30px;border-radius:50%;background:rgba(255,255,255,.06);border:1px solid var(--bdr);display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:transform .3s var(--ease),background .2s,border-color .2s}
.mk-faq-icon svg{width:14px;height:14px;stroke:var(--white)}
.mk-faq-item.open .mk-faq-icon{transform:rotate(45deg);background:var(--red);border-color:var(--red)}
.mk-faq-a{font-size:.83rem;color:var(--white);line-height:1.75;padding:0 22px 20px;display:none}
.mk-faq-item.open .mk-faq-a{display:block}
@media(max-width:768px){.mk-faq-inner{grid-template-columns:1fr;gap:40px}}

/* ═══════════════════════════════════════════════
   CONTACT FORM
═══════════════════════════════════════════════ */
.mk-contact{background:var(--black);position:relative;overflow:hidden}
.mk-contact::before{content:'';position:absolute;top:-300px;right:-300px;width:700px;height:700px;border-radius:50%;background:radial-gradient(circle,rgba(255,0,34,.07) 0%,transparent 65%);pointer-events:none}
.mk-contact-inner{display:grid;grid-template-columns:1fr 1.3fr;gap:clamp(40px,8vw,100px);align-items:start;position:relative;z-index:1}
.mk-contact-info{}
.mk-contact-info-title{font-family:var(--fh);font-size:clamp(2.8rem,5vw,4.2rem);line-height:.9;color:var(--white);margin-bottom:24px}
.mk-contact-info-title span{color:var(--white);display:block}
.mk-contact-info-sub{font-size:.88rem;color:var(--white);line-height:1.75;margin-bottom:40px}
.mk-contact-items{display:flex;flex-direction:column;gap:0}
.mk-contact-item{display:flex;align-items:center;gap:14px;padding:16px 0;border-bottom:1px solid var(--bdr)}
.mk-contact-item:first-child{border-top:1px solid var(--bdr)}
.mk-contact-item-icon{width:40px;height:40px;border-radius:var(--r);background:rgba(255,0,34,.1);border:1px solid var(--bdr2);display:flex;align-items:center;justify-content:center;flex-shrink:0}
.mk-contact-item-icon svg{width:17px;height:17px;stroke:var(--red)}
.mk-contact-item-label{font-size:.65rem;text-transform:uppercase;letter-spacing:.1em;color:var(--white);margin-bottom:3px}
.mk-contact-item-val{font-size:.88rem;font-weight:600;color:var(--white)}
.mk-contact-socials{display:flex;gap:10px;margin-top:32px}
.mk-contact-social{width:40px;height:40px;border-radius:var(--r);background:var(--black2);border:1px solid var(--bdr);display:flex;align-items:center;justify-content:center;color:var(--white);transition:.2s}
.mk-contact-social:hover{border-color:var(--red);color:var(--white)}
.mk-contact-social svg{width:16px;height:16px}
/* Form */
.mk-form-wrap{background:var(--black2);border:2px solid var(--red);border-radius:var(--r2);padding:clamp(24px,4vw,44px)}
.mk-form-title{font-family:var(--fh);font-size:1.6rem;letter-spacing:.04em;color:var(--white);margin-bottom:8px}
.mk-form-sub{font-size:.8rem;color:var(--white);margin-bottom:28px}
.mk-field{margin-bottom:18px}
.mk-field label{display:block;font-size:.7rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--white);margin-bottom:8px}
.mk-field input,.mk-field textarea,.mk-field select{width:100%;background:var(--black);border:1px solid var(--bdr2);border-radius:var(--r);padding:13px 16px;font-family:var(--fb);font-size:.9rem;color:var(--white);outline:none;transition:.2s;-webkit-appearance:none}
.mk-field input:focus,.mk-field textarea:focus,.mk-field select:focus{border-color:var(--red);box-shadow:0 0 0 3px rgba(255,0,34,.12)}
.mk-field textarea{resize:vertical;min-height:120px}
.mk-field select option{background:var(--black2)}
.mk-form-row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.mk-form-alert{display:none;border-radius:var(--r);padding:12px 16px;font-size:.83rem;margin-bottom:18px}
.mk-form-submit{width:100%}
@media(max-width:860px){.mk-contact-inner{grid-template-columns:1fr;gap:40px}}
@media(max-width:480px){.mk-form-row{grid-template-columns:1fr}}

/* ═══════════════════════════════════════════════
   FOOTER
═══════════════════════════════════════════════ */
.mk-footer{background:var(--black);border-top:1px solid var(--bdr)}
.mk-footer-cta{background:radial-gradient(ellipse 75% 120% at 50% 0%, rgba(255,0,34,.22), transparent 65%), var(--black2);padding:clamp(36px,6vw,60px) 0;text-align:center;position:relative;overflow:hidden;border-top:1px solid var(--bdr2)}
.mk-footer-cta::before{content:'';position:absolute;inset:0;background-image:url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");opacity:.06;background-size:200px}
.mk-footer-cta-title{font-family:var(--fh);font-size:clamp(2.4rem,5vw,4rem);color:var(--white);line-height:.95;margin-bottom:20px;position:relative}
.mk-footer-cta-sub{font-size:.9rem;color:var(--white);margin-bottom:28px;position:relative}
.mk-footer-main{padding:clamp(40px,6vw,60px) 0 0}
.mk-footer-grid{display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:40px;margin-bottom:40px}
.mk-footer-grid>*{min-width:0;overflow-wrap:anywhere}
.mk-footer-brand .mk-logo{font-size:2rem;margin-bottom:14px;display:block;max-width:100%;white-space:normal;overflow-wrap:anywhere}
.mk-footer-brand-bio{font-size:.88rem;color:var(--white);line-height:1.7;margin-bottom:20px}
.mk-footer-brand-socials{display:flex;gap:8px}
.mk-footer-brand-social{width:44px;height:44px;border-radius:var(--r);background:var(--black3);border:1px solid var(--bdr);display:flex;align-items:center;justify-content:center;color:var(--white);transition:.2s}
.mk-footer-brand-social:hover{border-color:var(--red);color:var(--white)}
.mk-footer-brand-social svg{width:18px;height:18px}
.mk-footer-col-title{font-family:var(--fh);font-size:.75rem;letter-spacing:.16em;text-transform:uppercase;color:var(--white);margin-bottom:18px;padding-bottom:10px;border-bottom:1px solid var(--bdr)}
.mk-footer-links{display:flex;flex-direction:column;gap:10px}
.mk-footer-links a{font-size:.78rem;color:var(--white);transition:color .2s}
.mk-footer-links a:hover,.mk-footer-contact-item a:hover{color:var(--red);text-decoration:underline;text-underline-offset:4px}
.mk-footer-contact-item{display:flex;align-items:flex-start;gap:10px;margin-bottom:12px;font-size:.78rem;color:var(--white)}
.mk-footer-contact-item svg{width:13px;height:13px;flex-shrink:0;margin-top:2px;stroke:var(--red)}
.mk-footer-bottom{border-top:1px solid var(--bdr);padding:20px 0;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
.mk-footer-copy{font-size:.72rem;color:var(--white)}
.mk-footer-copy span{color:var(--white)}
.mk-footer-powered-link{font-family:var(--fh);font-style:italic;font-size:1rem;font-weight:700;color:var(--red);letter-spacing:.02em;text-decoration:none;transition:color .2s}
.mk-footer-powered-link:hover{color:var(--white);text-decoration:underline;text-underline-offset:3px}
@media(max-width:860px){.mk-footer-grid{grid-template-columns:1fr 1fr}}
@media(max-width:480px){
  .mk-footer-grid{grid-template-columns:repeat(3,1fr);gap:20px 14px}
  .mk-footer-brand{grid-column:1/-1;margin-bottom:8px}
  .mk-footer-nav-contact{display:grid;grid-template-columns:1fr 1fr;gap:20px}
  .mk-footer-bottom{flex-direction:column;text-align:center}
  .mk-footer-links a,.mk-footer-contact-item{font-size:.7rem}
  .mk-footer-col-title{font-size:.72rem}
}

/* ═══════════════════════════════════════════════
   STRIPE SEPARATOR
═══════════════════════════════════════════════ */
.mk-stripe{height:3px;background:linear-gradient(90deg,transparent,var(--red),transparent);opacity:.5}

/* ═══════════════════════════════════════════════
   SCROLL TO TOP
═══════════════════════════════════════════════ */
.mk-scroll-top{position:fixed;bottom:28px;right:28px;width:44px;height:44px;background:var(--red);border-radius:var(--r);display:flex;align-items:center;justify-content:center;cursor:pointer;opacity:0;transform:translateY(12px);transition:.3s;z-index:900;border:none}
.mk-scroll-top.visible{opacity:1;transform:none}
.mk-scroll-top svg{width:18px;height:18px;stroke:white;fill:none}

/* ═══════════════════════════════════════════════
   COOKIE / TOAST
═══════════════════════════════════════════════ */
.mk-toast{position:fixed;bottom:28px;left:50%;transform:translateX(-50%) translateY(20px);background:var(--black2);border:1px solid var(--bdr);border-radius:var(--r);padding:12px 20px;font-size:.82rem;color:var(--white);white-space:nowrap;opacity:0;transition:.4s;z-index:2000;pointer-events:none}
.mk-toast.show{opacity:1;transform:translateX(-50%) translateY(0)}
</style>
<link rel="stylesheet" href="/css/ph-mack.css?v=<?= @filemtime(public_path('css/ph-mack.css')) ?>">
<script>
/* Animations « cinéma » (D-115) : annoncées avant l'affichage, retirées si le script n'arrive pas. */
(function(r){if(r.hasAttribute('data-pf-motion')||!window.matchMedia||matchMedia('(prefers-reduced-motion:reduce)').matches)return;
r.classList.add('mk-cine');setTimeout(function(){if(!r.classList.contains('mk-pret'))r.classList.remove('mk-cine')},4000)})(document.documentElement);
</script>
</head>
<body>

<!-- ══════════ NAVBAR ══════════ -->
<nav class="mk-nav" id="mkNav">
  <div class="mk-nav-inner">
    <a href="#hero" class="mk-logo"><?= mb_strtoupper(trim($heroFirst . ' ' . $heroLast)) ?></a>
    <div class="mk-nav-links">
      <?php if($bio): ?><a href="#about">À propos</a><?php endif; ?>
      <?php if(!empty($portfolio['competences'])): ?><a href="#competences">Compétences</a><?php endif; ?>
      <?php if(!empty($portfolio['langues'])): ?><a href="#langues">Langues</a><?php endif; ?>
      <?php if(!empty($portfolio['formations'])||!empty($portfolio['experiences'])): ?><a href="#parcours">Parcours</a><?php endif; ?>
      <?php if(!empty($portfolio['pourquoi_moi'])): ?><a href="#why">Pourquoi moi</a><?php endif; ?>
      <?php require_once app_path('Support/Legacy/video_embed.php'); require_once app_path('Support/Legacy/video_inline.php'); ?>
<?php if(!empty($portfolio['projets'])): ?><a href="#projets">Projets</a><?php endif; ?>
      <?php if(!empty($portfolio['services'])): ?><a href="#services">Services</a><?php endif; ?>
      <?php if(!empty($portfolio['formations_proposees'])): ?><a href="#formations-proposees">Formations</a><?php endif; ?>
      <?php if(!empty($portfolio['temoignages'])): ?><a href="#temoignages">Avis</a><?php endif; ?>
      <?php if(!empty($portfolio['faq'])): ?><a href="#faq">FAQ</a><?php endif; ?>
    </div>
    <?php if($email||$phone||$whatsapp): ?><a href="#contact" class="mk-nav-cta">Contact</a><?php endif; ?>
    <button class="mk-hamburger" id="mkHamburger" aria-label="Menu">
      <span></span><span></span><span></span>
    </button>
  </div>
</nav>

<!-- Mobile Menu -->
<div class="mk-mobile-menu" id="mkMobileMenu">
  <?php if($bio): ?><a href="#about" class="mk-mm-link">À propos</a><?php endif; ?>
  <?php if(!empty($portfolio['competences'])): ?><a href="#competences" class="mk-mm-link">Compétences</a><?php endif; ?>
  <?php if(!empty($portfolio['langues'])): ?><a href="#langues" class="mk-mm-link">Langues</a><?php endif; ?>
  <?php if(!empty($portfolio['formations'])||!empty($portfolio['experiences'])): ?><a href="#parcours" class="mk-mm-link">Parcours</a><?php endif; ?>
  <?php if(!empty($portfolio['pourquoi_moi'])): ?><a href="#why" class="mk-mm-link">Pourquoi moi</a><?php endif; ?>
  <?php if(!empty($portfolio['projets'])): ?><a href="#projets" class="mk-mm-link">Projets</a><?php endif; ?>
  <?php if(!empty($portfolio['services'])): ?><a href="#services" class="mk-mm-link">Services</a><?php endif; ?>
  <?php if(!empty($portfolio['formations_proposees'])): ?><a href="#formations-proposees" class="mk-mm-link">Formations</a><?php endif; ?>
  <?php if(!empty($portfolio['temoignages'])): ?><a href="#temoignages" class="mk-mm-link">Avis clients</a><?php endif; ?>
  <?php if(!empty($portfolio['faq'])): ?><a href="#faq" class="mk-mm-link">FAQ</a><?php endif; ?>
  <?php if($email||$phone||$whatsapp): ?><a href="#contact" class="mk-nav-cta mk-mm-link">Nous contacter</a><?php endif; ?>
</div>

<!-- ══════════ HERO ══════════ -->
<div class="mk-hero-piste">
<section class="mk-hero" id="hero">
  <div class="mk-hero-bg">
    <?php if($photoPath): ?>
    <div class="mk-hero-bg-photo" style="background-image:url('<?= htmlspecialchars($photoPath) ?>')"></div>
    <div class="mk-hero-veil"></div>
    <?php endif; ?>
    <div class="mk-hero-noise"></div>
    <div class="mk-hero-glow"></div>
    <div class="mk-hero-glow2"></div>
    <div class="mk-hero-grid"></div>
  </div>
  <div class="mk-hero-inner">
    <div class="mk-hero-content">
      <h1 class="mk-hero-name display mk-anim delay-1">
        <?= mb_strtoupper($heroFirst) ?>
        <?php if($heroLast): ?><span class="line2"><?= mb_strtoupper($heroLast) ?></span><?php endif; ?>
      </h1>
      <?php if($bio): ?>
      <p class="mk-hero-bio mk-anim delay-2"><?= nl2br($bio) ?></p>
      <?php endif; ?>
      <div class="mk-hero-actions mk-anim delay-3">
        <?php if($email||$phone||$whatsapp): ?>
        <a href="#contact" class="btn-red">
          <svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
          Travailler Ensemble
        </a>
        <?php endif; ?>
        <?php if(!empty($portfolio['projets'])): ?>
        <a href="#projets" class="btn-outline">Voir mes projets</a>
        <?php endif; ?>
      </div>
      <?php $mkBonus = trim((string) ($portfolio['stat_custom'] ?? '')); if($nbAns || $nbClients || $nbProjets || $mkBonus !== ''): ?>
      <div class="mk-hero-stats mk-anim delay-4">
        <?php if($nbAns): ?><div class="mk-hero-stat"><div class="mk-hero-stat-num"><?= $nbAns ?><span>+</span></div><div class="mk-hero-stat-label">Années d'exp.</div></div><?php endif; ?>
        <?php if($nbClients): ?><div class="mk-hero-stat"><div class="mk-hero-stat-num"><?= $nbClients ?><span>+</span></div><div class="mk-hero-stat-label">Clients satisfaits</div></div><?php endif; ?>
        <?php if($nbProjets): ?><div class="mk-hero-stat"><div class="mk-hero-stat-num"><?= $nbProjets ?><span>+</span></div><div class="mk-hero-stat-label">Projets réalisés</div></div><?php endif; ?>
        <?php if($mkBonus !== ''): ?><div class="mk-hero-stat"><div class="mk-hero-stat-num" style="font-size:1rem;line-height:1.35;white-space:normal"><?= htmlspecialchars($mkBonus) ?></div><div class="mk-hero-stat-label">Bonus</div></div><?php endif; ?>
      </div>
      <?php endif; ?>
      <div class="mk-hero-socials mk-anim delay-5">
        <?php if($facebook): ?><a href="<?= htmlspecialchars($facebook) ?>" target="_blank" rel="noopener" class="mk-hero-social"><svg viewBox="0 0 24 24"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg></a><?php endif; ?>
        <?php if($instagram): ?><a href="<?= htmlspecialchars($instagram) ?>" target="_blank" rel="noopener" class="mk-hero-social"><svg viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a><?php endif; ?>
        <?php if($linkedin): ?><a href="<?= htmlspecialchars($linkedin) ?>" target="_blank" rel="noopener" class="mk-hero-social"><svg viewBox="0 0 24 24"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6zM2 9h4v12H2z"/><circle cx="4" cy="4" r="2"/></svg></a><?php endif; ?>
        <?php if($github): ?><a href="<?= htmlspecialchars($github) ?>" target="_blank" rel="noopener" class="mk-hero-social"><svg viewBox="0 0 24 24"><path d="M9 19c-5 1.5-5-2.5-7-3m14 6v-3.87a3.37 3.37 0 00-.94-2.61c3.14-.35 6.44-1.54 6.44-7A5.44 5.44 0 0020 4.77 5.07 5.07 0 0019.91 1S18.73.65 16 2.48a13.38 13.38 0 00-7 0C6.27.65 5.09 1 5.09 1A5.07 5.07 0 005 4.77a5.44 5.44 0 00-1.5 3.78c0 5.42 3.3 6.61 6.44 7A3.37 3.37 0 009 18.13V22"/></svg></a><?php endif; ?>
      </div>
      <div class="mk-hero-scroll mk-anim delay-6">
        <div class="mk-hero-scroll-line"></div>
        <span>Scroll</span>
      </div>
    </div>
    <!-- Photo -->
    <div class="mk-hero-img-wrap mk-anim-r delay-2">
      <div class="mk-hero-img-frame">
        <?php if($photoPath): ?>
        <img src="<?= htmlspecialchars($photoPath) ?>" alt="<?= $fullName ?>">
        <?php else: ?>
        <div class="mk-hero-img-placeholder"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" width="64" height="64"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>
        <?php endif; ?>
      </div>
      <?php if($titre): ?><div class="mk-hero-tag-badge"><?= mb_strtoupper($titre) ?></div><?php endif; ?>
    </div>
  </div>
</section>
</div>

<div class="mk-stripe"></div>

<!-- ══════════ ABOUT ══════════ -->
<?php if($bio): ?>
<section class="mk-section mk-about" id="about">
  <div class="mk-inner">
    <div class="mk-about-inner">
      <!-- Photo -->
      <div class="reveal-l mk-about-img-side">
        <div class="mk-about-photo">
          <?php if($photoPath): ?>
          <img src="<?= htmlspecialchars($photoPath) ?>" alt="<?= $fullName ?>">
          <?php else: ?>
          <div class="mk-about-photo-placeholder"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" width="72" height="72"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>
          <?php endif; ?>
        </div>
        <?php if($nbAns): ?>
        <div class="mk-about-accent">
          <div class="mk-about-accent-num"><?= $nbAns ?><span style="font-size:.6em">ans</span></div>
          <div class="mk-about-accent-lbl">d'expérience</div>
        </div>
        <?php endif; ?>
      </div>
      <!-- Body -->
      <div class="reveal-r">
        <div class="mk-sec-label">À propos</div>
        <h2 class="mk-sec-title">Qui <span>suis-je ?</span></h2>
        <div class="mk-divider"></div>
        <?php if($bio): ?>
        <p class="mk-about-bio"><?= nl2br($bio) ?></p>
        <?php endif; ?>
        <?php if($loc): ?>
        <p style="font-size:.82rem;color:var(--red);display:flex;align-items:center;gap:8px;margin-bottom:20px"><svg viewBox="0 0 24 24" style="width:14px;height:14px;flex-shrink:0;stroke:var(--red)"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg><?= $loc ?></p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<div class="mk-stripe"></div>

<!-- ══════════ COMPÉTENCES ══════════ -->
<?php if(!empty($portfolio['competences'])): ?>
<section class="mk-section mk-skills-section" id="competences">
  <div class="mk-inner">
    <div class="reveal" style="text-align:center;margin-bottom:clamp(32px,5vw,56px)">
      <div class="mk-sec-label" style="text-align:center">Mon savoir-faire</div>
      <h2 class="mk-sec-title">Mes <span>Compétences</span></h2>
    </div>
    <div class="mk-skills-wrap reveal" style="max-width:760px;margin:0 auto">
      <div class="mk-skills-grid">
        <?php foreach($portfolio['competences'] as $sk):
          $sn  = is_array($sk) ? ($sk['nom'] ?? '') : (string)$sk;
          if(!$sn) continue;
        ?>
        <div class="mk-skill-item">
          <div class="mk-skill-label">
            <span class="mk-skill-name"><?= htmlspecialchars($sn) ?></span>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<div class="mk-stripe"></div>

<!-- ══════════ LANGUES ══════════ -->
<?php if(!empty($portfolio['langues'])): ?>
<section class="mk-section mk-langs-section" id="langues">
  <div class="mk-inner">
    <div class="reveal" style="text-align:center;margin-bottom:clamp(32px,5vw,56px)">
      <div class="mk-sec-label" style="text-align:center">Communication</div>
      <h2 class="mk-sec-title">Langues <span>Parlées</span></h2>
    </div>
    <div class="mk-langs-wrap reveal">
      <div class="mk-langs-grid">
      <?php
        foreach($portfolio['langues'] as $lg):
          $ln=is_array($lg)?($lg['nom']??''):(string)$lg;
          if(!$ln) continue;
          $lgInit = mb_strtoupper(mb_substr($ln,0,2));
      ?>
      <div class="mk-lang-card">
        <div class="mk-lang-avatar"><?= htmlspecialchars($lgInit) ?></div>
        <div class="mk-lang-info">
          <span class="mk-lang-name"><?= htmlspecialchars($ln) ?></span>
        </div>
      </div>
      <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ══════════ PARCOURS ══════════ -->
<?php if(!empty($portfolio['formations']) || !empty($portfolio['experiences'])): ?>
<div class="mk-stripe"></div>
<section class="mk-section mk-parcours" id="parcours">
  <div class="mk-inner">
    <div class="reveal" style="margin-bottom:40px">
      <div class="mk-sec-label">Mon historique</div>
      <h2 class="mk-sec-title">Mon <span>Parcours</span></h2>
    </div>
    <div class="mk-parcours-cols">
    <!-- Expériences -->
    <?php if(!empty($portfolio['experiences'])): ?>
    <div class="reveal-l" id="mk-tab-exp">
      <div class="mk-parcours-col-title">Expériences</div>
      <div class="mk-timeline">
        <?php foreach($portfolio['experiences'] as $exp):
          $et = is_array($exp) ? ($exp['lieu'] ?? '') : (string)$exp;
          $ep = is_array($exp) ? ($exp['duree'] ?? trim(($exp['date_debut']??'').' – '.($exp['date_fin']??'Présent'),' –')) : '';
          $ed = is_array($exp) ? ($exp['description'] ?? '') : '';
          $eAttest = is_array($exp) ? ($exp['attestation'] ?? '') : '';
          $eAttestImg = is_array($exp) ? ($exp['attestation_image'] ?? '') : '';
          if($eAttestImg) $eAttestImg = strpos($eAttestImg,'uploads/')===0 ? '/'.ltrim($eAttestImg,'/') : $eAttestImg;
          if(!$et) continue;
        ?>
        <div class="mk-tl-item reveal">
          <div class="mk-tl-dot"></div>
          <?php if($ep): ?><div class="mk-tl-period"><?= htmlspecialchars($ep) ?></div><?php endif; ?>
          <div class="mk-tl-title"><?= htmlspecialchars($et) ?></div>
          <?php if($ed): ?><div class="mk-tl-desc"><?= nl2br(htmlspecialchars($ed)) ?></div><?php endif; ?>
          <?php if($eAttest): ?><div class="mk-tl-org">Attestation : <?= htmlspecialchars($eAttest) ?></div><?php endif; ?>
          <?php if($eAttestImg): ?><div class="mk-tl-media" onclick="mkOpenLightbox(<?= htmlspecialchars(json_encode((string) $eAttestImg), ENT_QUOTES) ?>)" role="button" tabindex="0"><img src="<?= htmlspecialchars($eAttestImg) ?>" alt="Attestation" loading="lazy"></div>
          <?php elseif($eAttest): ?><div class="mk-tl-media-ph"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
    <!-- Formations -->
    <?php if(!empty($portfolio['formations'])): ?>
    <div class="reveal-r" id="mk-tab-form">
      <div class="mk-parcours-col-title">Formations</div>
      <div class="mk-timeline">
        <?php foreach($portfolio['formations'] as $frm):
          $ft = is_array($frm) ? ($frm['filiere'] ?? '') : (string)$frm;
          $fi = is_array($frm) ? ($frm['ecole'] ?? '') : '';
          $fp = is_array($frm) ? ($frm['annee'] ?? '') : '';
          $fdip = is_array($frm) ? ($frm['diplome'] ?? '') : '';
          $fdipImg = is_array($frm) ? ($frm['diplome_image'] ?? '') : '';
          if($fdipImg) $fdipImg = strpos($fdipImg,'uploads/')===0 ? '/'.ltrim($fdipImg,'/') : $fdipImg;
          if(!$ft) continue;
        ?>
        <div class="mk-tl-item reveal">
          <div class="mk-tl-dot"></div>
          <?php if($fp): ?><div class="mk-tl-period"><?= htmlspecialchars($fp) ?></div><?php endif; ?>
          <div class="mk-tl-title"><?= htmlspecialchars($ft) ?></div>
          <?php if($fi): ?><div class="mk-tl-org"><?= htmlspecialchars($fi) ?></div><?php endif; ?>
          <?php if($fdip): ?><div class="mk-tl-desc">Diplôme : <?= htmlspecialchars($fdip) ?></div><?php endif; ?>
          <?php if($fdipImg): ?><div class="mk-tl-media" onclick="mkOpenLightbox(<?= htmlspecialchars(json_encode((string) $fdipImg), ENT_QUOTES) ?>)" role="button" tabindex="0"><img src="<?= htmlspecialchars($fdipImg) ?>" alt="Diplôme" loading="lazy"></div>
          <?php elseif($fdip): ?><div class="mk-tl-media-ph"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
    </div>
  </div>
</section>
<div class="mk-stripe"></div>
<?php endif; ?>

<!-- ══════════ POURQUOI MOI ══════════ -->
<?php if(!empty($portfolio['pourquoi_moi'])): ?>
<section class="mk-section mk-why" id="why">
  <div class="mk-inner">
    <div class="mk-why-header reveal">
      <div class="mk-sec-label">Mes engagements</div>
      <h2 class="mk-sec-title">Pourquoi me <span>faire confiance ?</span></h2>
      <div class="mk-divider" style="margin:16px auto"></div>
      <p class="mk-sec-sub">Des engagements concrets, une expertise prouvée et une relation fondée sur la confiance et les résultats.</p>
    </div>
    <div class="mk-why-grid">
      <?php foreach($portfolio['pourquoi_moi'] as $i => $r):
        $rt = is_array($r) ? ($r['titre'] ?? $r['texte'] ?? $r['raison'] ?? '') : (string)$r;
        $rd = is_array($r) ? ($r['description'] ?? '') : '';
        if(!$rt) continue;
      ?>
      <div class="mk-why-card reveal" style="transition-delay:<?= $i*0.1 ?>s">
        <div class="mk-why-num"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></div>
        <div class="mk-why-body">
          <div class="mk-why-icon"><svg viewBox="0 0 24 24"><?= $svgIcons[$i % count($svgIcons)] ?></svg></div>
          <div class="mk-why-title"><?= htmlspecialchars($rt) ?></div>
          <?php if($rd): ?><div class="mk-why-desc"><?= htmlspecialchars(mb_substr($rd,0,120)) ?></div><?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<div class="mk-stripe"></div>

<!-- ══════════ PROJETS ══════════ -->
<?php if(!empty($portfolio['projets'])): ?>
<section class="mk-section mk-projects" id="projets">
  <div class="mk-inner">
    <div class="mk-proj-header">
      <div class="reveal">
        <div class="mk-sec-label">Portfolio</div>
        <h2 class="mk-sec-title">Mes <span>Réalisations</span></h2>
      </div>
    </div>
  </div>
  <div class="mk-stack-wrap">
    <?php $mkProjectsData = []; ?>
    <?php foreach(array_slice($portfolio['projets'],0,9) as $i => $proj):
      $pn  = is_array($proj) ? ($proj['titre'] ?? $proj['nom'] ?? '') : (string)$proj;
      $pd  = is_array($proj) ? ($proj['description'] ?? '') : '';
      $pt  = is_array($proj) ? ($proj['type'] ?? $proj['categorie'] ?? '') : '';
      $pu  = is_array($proj) ? trim($proj['lien_projet'] ?? $proj['url'] ?? $proj['lien'] ?? '') : '';
      $pv  = is_array($proj) ? trim($proj['lien_video'] ?? '') : '';
      if (!$pv && is_array($proj) && !empty($proj['video_path'])) { $pv = '/'.ltrim($proj['video_path'],'/'); }
      $pvInfo = $pv !== '' ? pf_video_info($pv) : null;
      if ($pvInfo && $pvInfo['type'] !== 'video') $pv = $pvInfo['url'];   // Facebook : lien réel de la vidéo
      $photos = is_array($proj) && !empty($proj['photos']) && is_array($proj['photos']) ? $proj['photos'] : [];
      $mosaicPhotos = array_map(fn($ph) => '/'.ltrim($ph,'/'), array_slice($photos, 0, 5));
      $mosaicCount = count($mosaicPhotos);
      $mosaicClass = 'mk-mosaic-' . $mosaicCount;
      if(!$pn && !$photos && !$pv && !$pu) continue;
      $mkProjectsData[$i] = ['photos' => array_map(fn($ph) => '/'.ltrim($ph,'/'), $photos), 'video' => $pv, 'titre' => $pn];
      $mkTopOffset = min($i * 54, 5 * 54);
    ?>
    <div class="mk-stack-outer">
      <div class="mk-stack-item" style="top:<?= $mkTopOffset ?>px;z-index:<?= $i+1 ?>;">
        <div class="mk-stack-media-col">
          <?php if($pvInfo): /* ── PRIORITÉ À LA VIDÉO : lecture directe dans la carte, sans popup ── */ ?>
          <div class="mk-stack-mosaic mk-stack-vid<?= !empty($pvInfo['vertical']) ? ' is-vertical' : '' ?>">
            <div class="mk-vid-box">
              <?= pf_video_inline_card($pvInfo, ['title' => $pn, 'id' => 'pfi-mk-'.$i, 'badge' => true]) ?>
            </div>
          </div>
          <?php else: ?>
          <div class="mk-stack-mosaic <?= $mosaicClass ?>">
            <?php if(!empty($mosaicPhotos)): foreach($mosaicPhotos as $mph): ?>
            <div class="mk-stack-mosaic-item"><img src="<?= htmlspecialchars($mph) ?>" alt="<?= htmlspecialchars($pn) ?>" loading="lazy"></div>
            <?php endforeach; elseif($pv): $__ytm=[]; $pvThumb = preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/shorts\/)([\w-]+)/', $pv, $__ytm) ? 'https://img.youtube.com/vi/'.$__ytm[1].'/hqdefault.jpg' : ''; ?>
            <button type="button" class="mk-stack-mosaic-ph" style="cursor:pointer;border:none;background:#111<?= $pvThumb ? ";background-image:url('".htmlspecialchars($pvThumb,ENT_QUOTES)."');background-size:cover;background-position:center" : '' ?>" onclick="mkOpenVideo(<?= $i ?>)" aria-label="Lire la vidéo"><svg width="44" height="44" viewBox="0 0 24 24" fill="#fff"><circle cx="12" cy="12" r="11" fill="rgba(0,0,0,.45)"/><polygon points="10 8 16 12 10 16 10 8"/></svg></button>
            <?php else: ?>
            <div class="mk-stack-mosaic-ph"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        </div>
        <div class="mk-stack-info-col">
          <div class="mk-stack-title-bar">
            <span class="mk-stack-num"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></span>
            <?php if($pn): ?><span class="mk-stack-title-text"><?= htmlspecialchars($pn) ?></span><?php endif; ?>
            <?php if($pt): ?><span class="mk-stack-tag"><?= htmlspecialchars($pt) ?></span><?php endif; ?>
          </div>
          <div class="mk-stack-body">
            <div class="mk-stack-btns">
              <?php if(count($photos) > 0): ?>
              <button type="button" class="mk-stack-btn" onclick="mkOpenGallery(<?= $i ?>,0)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                Photos (<?= count($photos) ?>)
              </button>
              <?php endif; ?>
              <?php if($pvInfo): ?>
              <button type="button" class="mk-stack-btn" onclick="pfiPopup(document.getElementById('pfi-mk-<?= $i ?>'))">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8" fill="currentColor" stroke="none"/></svg>
                Vidéo
              </button>
              <?php endif; ?>
              <?php if($pu): ?>
              <button type="button" class="mk-stack-btn" onclick='openSitePopup(<?= htmlspecialchars(json_encode($pu), ENT_QUOTES) ?>,<?= htmlspecialchars(json_encode($pn), ENT_QUOTES) ?>)'>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 010 20"/></svg>
                Site
              </button>
              <?php endif; ?>
            </div>
            <?php if($pd): ?>
            <div class="mk-stack-desc"><?= nl2br(htmlspecialchars($pd)) ?></div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>
<script>window.mkProjectsData = <?= json_encode($mkProjectsData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<?php endif; ?>

<div class="mk-stripe"></div>

<!-- ══════════ SERVICES ══════════ -->
<?php if(!empty($portfolio['services'])): ?>
<section class="mk-section mk-services" id="services">
  <div class="mk-inner">
    <div class="mk-services-header">
      <div class="reveal">
        <div class="mk-sec-label">Ce que je propose</div>
        <h2 class="mk-sec-title">Mes <span>Services</span></h2>
      </div>
      <?php if($email||$phone||$whatsapp): ?>
      <a href="#contact" class="btn-red reveal">Demander un devis</a>
      <?php endif; ?>
    </div>
    <div class="mk-svc-grid">
      <?php foreach($portfolio['services'] as $i => $svc):
        $sn = is_array($svc) ? ($svc['nom'] ?? $svc['titre'] ?? '') : (string)$svc;
        $sd = is_array($svc) ? ($svc['description'] ?? '') : '';
        $sp = is_array($svc) ? ($svc['prix'] ?? '') : '';
        $si = is_array($svc) ? ($svc['photo'] ?? $svc['image'] ?? '') : '';
        if(!$sn) continue;
        $siSrc = $si ? '/'.ltrim($si,'/') : '';
      ?>
      <div class="mk-svc-card reveal" style="transition-delay:<?= $i*0.07 ?>s">
        <div class="mk-svc-num"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></div>
        <?php if($siSrc): ?>
        <div class="mk-svc-img"><img src="<?= htmlspecialchars($siSrc) ?>" alt="<?= htmlspecialchars($sn) ?>" loading="lazy"></div>
        <?php else: ?>
        <div class="mk-svc-icon"><svg viewBox="0 0 24 24"><?= $svgIcons[$i % count($svgIcons)] ?></svg></div>
        <?php endif; ?>
        <div class="mk-svc-name"><?= htmlspecialchars($sn) ?></div>
        <?php if($sd): ?><div class="mk-svc-desc"><?= htmlspecialchars(mb_substr($sd,0,120)) ?></div><?php endif; ?>
        <?php if($sp): ?><div class="mk-svc-price">À partir de <?= htmlspecialchars($sp) ?></div><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<div class="mk-stripe"></div>

<!-- ══════════ FORMATIONS PROPOSÉES ══════════ -->
<?php if(!empty($portfolio['formations_proposees'])): ?>
<section class="mk-section mk-fp" id="formations-proposees">
  <div class="mk-inner">
    <div class="reveal" style="margin-bottom:clamp(36px,6vw,60px)">
      <div class="mk-sec-label">Se former avec moi</div>
      <h2 class="mk-sec-title">Mes <span>Formations</span> & Offres</h2>
    </div>
    <div class="mk-fp-grid">
      <?php foreach($portfolio['formations_proposees'] as $i => $fp):
        if(empty($fp['titre'])) continue;
        $fpImg = !empty($fp['image_data'])
          ? (strpos($fp['image_data'],'uploads/')===0 ? '/'.ltrim($fp['image_data'],'/') : '')
          : (!empty($fp['image_path']) ? '/'.ltrim($fp['image_path'],'/') : '');
        $fpLien = $fp['lien'] ?? $fp['lien_site'] ?? $fp['lien_formation'] ?? '';
      ?>
      <div class="mk-fp-card reveal" style="transition-delay:<?= $i*0.08 ?>s">
        <div class="mk-fp-img">
          <?php if($fpImg): ?>
          <img src="<?= htmlspecialchars($fpImg) ?>" alt="<?= htmlspecialchars($fp['titre']) ?>" loading="lazy" onclick="mkOpenLightbox(<?= htmlspecialchars(json_encode((string) $fpImg), ENT_QUOTES) ?>)" style="cursor:pointer" role="button" tabindex="0">
          <?php else: ?>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" style="width:36px;height:36px;stroke:var(--gray2);margin:auto"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
          <?php endif; ?>
          <?php if(!empty($fp['prix'])): ?><div class="mk-fp-badge"><?= htmlspecialchars($fp['prix']) ?></div><?php endif; ?>
        </div>
        <div class="mk-fp-body">
          <div class="mk-fp-title"><?= htmlspecialchars($fp['titre']) ?></div>
          <?php if(!empty($fp['description'])): ?><div class="mk-fp-desc"><?= htmlspecialchars($fp['description']) ?></div><?php endif; ?>
          <div class="mk-fp-footer">
            <?php if(!empty($fp['prix'])): ?><span class="mk-fp-price"><?= htmlspecialchars($fp['prix']) ?></span><?php else: ?><span></span><?php endif; ?>
            <?php if($fpLien): ?><a href="<?= htmlspecialchars($fpLien) ?>" target="_blank" rel="noopener" class="mk-fp-btn">En savoir plus</a><?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<div class="mk-stripe"></div>

<!-- ══════════ TÉMOIGNAGES ══════════ -->
<?php if(!empty($portfolio['temoignages'])): ?>
<section class="mk-section mk-testi" id="temoignages">
  <div class="mk-inner">
    <div class="mk-testi-header reveal">
      <div class="mk-sec-label">Ce qu'ils disent</div>
      <h2 class="mk-sec-title">Avis <span>clients</span></h2>
      <div class="mk-divider" style="margin:16px auto"></div>
      <p class="mk-sec-sub">La satisfaction de mes clients est ma plus grande récompense.</p>
    </div>
    <div class="mk-testi-grid">
      <?php foreach($portfolio['temoignages'] as $i => $t):
        if(empty($t['nom']) && empty($t['texte'])) continue;
        $note  = (int)($t['note'] ?? 5);
        $nom   = htmlspecialchars($t['nom'] ?? '');
        $poste = htmlspecialchars($t['poste'] ?? '');
        $texte = htmlspecialchars($t['texte'] ?? '');
        $init  = $nom ? mb_strtoupper(mb_substr($nom, 0, 1)) : 'C';
        $pho   = '';
        $tPhotoRaw = $t['photo'] ?? ($t['photo_path'] ?? ''); if($tPhotoRaw!=='') $pho = strpos($tPhotoRaw,'uploads/')===0 ? '/'.ltrim($tPhotoRaw,'/') : $tPhotoRaw;
        $tvid = '';
        if(!empty($t['video_path'])) $tvid = '/'.ltrim($t['video_path'],'/');
        elseif(!empty($t['lien_video'])) $tvid = pf_video_url($t['lien_video']);
        $tvInfo = !$tvid ? null : pf_video_info(!empty($t['video_path']) ? $tvid : $t['lien_video']);
        $tvThumb = ($tvInfo && !$pho) ? ($tvInfo['thumb'] ?? '') : '';
        $tvFit = $tvThumb && (!empty($tvInfo['vertical']) || ($tvInfo['platform'] ?? '')==='drive' || preg_match('#youtube\.com/shorts/#i', (string)$t['lien_video']));
      ?>
      <div class="mk-testi-card reveal" style="transition-delay:<?= $i*0.1 ?>s">
        <div class="mk-testi-stars">
          <?php for($s=0;$s<5;$s++): ?>
          <svg class="mk-testi-star" viewBox="0 0 24 24"<?= $s>=$note?' style="opacity:.2"':'' ?>><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
          <?php endfor; ?>
        </div>
        <div class="mk-testi-quote">&ldquo;</div>
        <div class="mk-testi-text"><?= $texte ?></div>
        <?php if($tvInfo): ?>
        <div class="mk-testi-media">
          <?= pf_video_inline_card($tvInfo, array_merge(['title' => $nom, 'thumb' => $pho, 'size' => 'sm'], $pho ? ['contain' => false] : [])) ?>
        </div>
        <?php endif; ?>
        <div class="mk-testi-author">
          <?php if(!$tvid): ?><div class="mk-testi-avatar"><?php if($pho): ?><img src="<?= $pho ?>" alt="<?= $nom ?>"><?php else: ?><?= $init ?><?php endif; ?></div><?php endif; ?>
          <div>
            <div class="mk-testi-name"><?= $nom ?></div>
            <?php if($poste): ?><div class="mk-testi-role"><?= $poste ?></div><?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<div class="mk-stripe"></div>

<!-- ══════════ FAQ ══════════ -->
<?php if(!empty($portfolio['faq'])): ?>
<section class="mk-section mk-faq" id="faq">
  <div class="mk-inner">
    <div class="mk-faq-inner">
      <div class="mk-faq-side reveal-l">
        <div class="mk-sec-label">Questions</div>
        <div class="mk-faq-side-title">Questions <span>Fréquentes</span></div>
        <p class="mk-faq-side-sub">Vous avez une question ? Consultez les réponses ci-dessous ou contactez-moi directement.</p>
        <?php if($email||$phone||$whatsapp): ?>
        <a href="#contact" class="mk-faq-contact-pill">
          <svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
          Poser une question
        </a>
        <?php endif; ?>
      </div>
      <div class="mk-faq-list reveal-r">
        <?php foreach($portfolio['faq'] as $i => $fq):
          if(empty($fq['question'])) continue;
        ?>
        <div class="mk-faq-item<?= $i===0?' open':'' ?>" onclick="mkToggleFaq(this)">
          <div class="mk-faq-q">
            <?= htmlspecialchars($fq['question']) ?>
            <div class="mk-faq-icon"><svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></div>
          </div>
          <?php if(!empty($fq['reponse'])): ?>
          <div class="mk-faq-a"><?= nl2br(htmlspecialchars($fq['reponse'])) ?></div>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<div class="mk-stripe"></div>

<!-- ══════════ CONTACT FORM ══════════ -->
<?php if($email||$phone||$whatsapp): ?>
<section class="mk-section mk-contact" id="contact">
  <div class="mk-inner">
    <div class="mk-contact-inner">
      <!-- Infos -->
      <div class="reveal-l">
        <div class="mk-sec-label">Contact</div>
        <div class="mk-contact-info-title">Parlons de <span>votre projet</span></div>
        <p class="mk-contact-info-sub">Remplissez le formulaire et je vous répondrai dans les meilleurs délais. Votre vision mérite toute mon attention.</p>
        <div class="mk-contact-items">
          <?php if($phone): ?>
          <div class="mk-contact-item">
            <div class="mk-contact-item-icon"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81a19.79 19.79 0 01-3.07-8.68A2 2 0 012.18 1h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 7.91a16 16 0 006.72 6.72l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg></div>
            <div><div class="mk-contact-item-label">Téléphone</div><a href="tel:<?= htmlspecialchars(preg_replace('/\s+/','',$phone)) ?>" class="mk-contact-item-val"><?= htmlspecialchars($phone) ?></a></div>
          </div>
          <?php endif; ?>
          <?php if($whatsapp): ?>
          <div class="mk-contact-item">
            <div class="mk-contact-item-icon"><svg viewBox="0 0 24 24"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg></div>
            <div><div class="mk-contact-item-label">WhatsApp</div><a href="https://wa.me/<?= htmlspecialchars(preg_replace('/[^0-9]+/','',$whatsapp)) ?>" target="_blank" class="mk-contact-item-val"><?= htmlspecialchars($whatsapp) ?></a></div>
          </div>
          <?php endif; ?>
          <?php if($email): ?>
          <div class="mk-contact-item">
            <div class="mk-contact-item-icon"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div>
            <div><div class="mk-contact-item-label">Email</div><a href="mailto:<?= htmlspecialchars($email) ?>" class="mk-contact-item-val"><?= htmlspecialchars($email) ?></a></div>
          </div>
          <?php endif; ?>
          <?php if($loc): ?>
          <div class="mk-contact-item">
            <div class="mk-contact-item-icon"><svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg></div>
            <div><div class="mk-contact-item-label">Localisation</div><div class="mk-contact-item-val"><?= $loc ?></div></div>
          </div>
          <?php endif; ?>
        </div>
        <div class="mk-contact-socials">
          <?php if($facebook): ?><a href="<?= htmlspecialchars($facebook) ?>" target="_blank" rel="noopener" class="mk-contact-social"><svg viewBox="0 0 24 24"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg></a><?php endif; ?>
          <?php if($instagram): ?><a href="<?= htmlspecialchars($instagram) ?>" target="_blank" rel="noopener" class="mk-contact-social"><svg viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a><?php endif; ?>
          <?php if($linkedin): ?><a href="<?= htmlspecialchars($linkedin) ?>" target="_blank" rel="noopener" class="mk-contact-social"><svg viewBox="0 0 24 24"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6zM2 9h4v12H2z"/><circle cx="4" cy="4" r="2"/></svg></a><?php endif; ?>
          <?php if($github): ?><a href="<?= htmlspecialchars($github) ?>" target="_blank" rel="noopener" class="mk-contact-social"><svg viewBox="0 0 24 24"><path d="M9 19c-5 1.5-5-2.5-7-3m14 6v-3.87a3.37 3.37 0 00-.94-2.61c3.14-.35 6.44-1.54 6.44-7A5.44 5.44 0 0020 4.77 5.07 5.07 0 0019.91 1S18.73.65 16 2.48a13.38 13.38 0 00-7 0C6.27.65 5.09 1 5.09 1A5.07 5.07 0 005 4.77a5.44 5.44 0 00-1.5 3.78c0 5.42 3.3 6.61 6.44 7A3.37 3.37 0 009 18.13V22"/></svg></a><?php endif; ?>
        </div>
      </div>
      <!-- Form -->
      <div class="mk-form-wrap reveal-r">
        <div class="mk-form-title">Envoyer un message</div>
        <div class="mk-form-sub">Tous les champs marqués * sont obligatoires.</div>
        <div class="mk-form-alert" id="mkFormAlert"></div>
        <div class="mk-form-row">
          <div class="mk-field"><label>Nom complet *</label><input type="text" id="mkNom" placeholder="Jean Dupont"></div>
          <div class="mk-field"><label>Email *</label><input type="email" id="mkEmail" placeholder="jean@exemple.com"></div>
        </div>
        <div class="mk-field"><label>Téléphone</label><input type="tel" id="mkTel" placeholder="+229 00 00 00 00"></div>
        <div class="mk-field"><label>Message *</label><textarea id="mkMessage" rows="5" placeholder="Décrivez votre projet, vos besoins, vos questions…"></textarea></div>
        <button class="btn-red mk-form-submit" id="mkSubmitBtn" onclick="mkSendMessage(<?= htmlspecialchars(json_encode((string) $slug), ENT_QUOTES) ?>)">
          <svg viewBox="0 0 24 24"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
          Envoyer le message
        </button>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ══════════ FOOTER ══════════ -->
<footer class="mk-footer">
  <!-- CTA finale -->
  <div class="mk-footer-cta">
    <div class="mk-inner">
      <div class="mk-footer-cta-title">Prêt à démarrer<br>votre projet ?</div>
      <p class="mk-footer-cta-sub">Contactez-moi dès aujourd'hui et transformons votre vision en réalité.</p>
      <?php if($email||$phone||$whatsapp): ?>
      <a href="#contact" class="btn-red" style="box-shadow:0 8px 28px rgba(0,0,0,.3)">
        <svg viewBox="0 0 24 24"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
        Me contacter
      </a>
      <?php endif; ?>
    </div>
  </div>
  <!-- Footer main -->
  <div class="mk-footer-main">
    <div class="mk-inner">
      <div class="mk-footer-grid">
        <!-- Brand -->
        <div class="mk-footer-brand">
          <span class="mk-logo"><?= mb_strtoupper(trim($heroFirst . ' ' . $heroLast)) ?></span>
          <?php if($titre): ?><p style="font-size:.75rem;color:var(--white);font-weight:700;letter-spacing:.1em;text-transform:uppercase;margin-bottom:12px"><?= $titre ?></p><?php endif; ?>
          <p class="mk-footer-brand-bio"><?= mb_substr(strip_tags($bio),0,120) ?><?= mb_strlen($bio)>120?'…':'' ?></p>
          <div class="mk-footer-brand-socials">
            <?php if($facebook): ?><a href="<?= htmlspecialchars($facebook) ?>" target="_blank" rel="noopener" aria-label="Facebook" class="mk-footer-brand-social"><svg viewBox="0 0 24 24"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg></a><?php endif; ?>
            <?php if($instagram): ?><a href="<?= htmlspecialchars($instagram) ?>" target="_blank" rel="noopener" aria-label="Instagram" class="mk-footer-brand-social"><svg viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a><?php endif; ?>
            <?php if($linkedin): ?><a href="<?= htmlspecialchars($linkedin) ?>" target="_blank" rel="noopener" aria-label="LinkedIn" class="mk-footer-brand-social"><svg viewBox="0 0 24 24"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6zM2 9h4v12H2z"/><circle cx="4" cy="4" r="2"/></svg></a><?php endif; ?>
            <?php if($github): ?><a href="<?= htmlspecialchars($github) ?>" target="_blank" rel="noopener" aria-label="GitHub" class="mk-footer-brand-social"><svg viewBox="0 0 24 24"><path d="M9 19c-5 1.5-5-2.5-7-3m14 6v-3.87a3.37 3.37 0 00-.94-2.61c3.14-.35 6.44-1.54 6.44-7A5.44 5.44 0 0020 4.77 5.07 5.07 0 0019.91 1S18.73.65 16 2.48a13.38 13.38 0 00-7 0C6.27.65 5.09 1 5.09 1A5.07 5.07 0 005 4.77a5.44 5.44 0 00-1.5 3.78c0 5.42 3.3 6.61 6.44 7A3.37 3.37 0 009 18.13V22"/></svg></a><?php endif; ?>
          </div>
        </div>
        <!-- Nav -->
        <div>
          <div class="mk-footer-col-title">Navigation</div>
          <div class="mk-footer-links">
            <?php if($bio): ?><a href="#about">À propos</a><?php endif; ?>
            <?php if(!empty($portfolio['competences'])): ?><a href="#competences">Compétences</a><?php endif; ?>
            <?php if(!empty($portfolio['langues'])): ?><a href="#langues">Langues</a><?php endif; ?>
            <?php if(!empty($portfolio['projets'])): ?><a href="#projets">Projets</a><?php endif; ?>
            <?php if(!empty($portfolio['services'])): ?><a href="#services">Services</a><?php endif; ?>
            <?php if(!empty($portfolio['formations_proposees'])): ?><a href="#formations-proposees">Formations</a><?php endif; ?>
            <?php if(!empty($portfolio['formations'])||!empty($portfolio['experiences'])): ?><a href="#parcours">Parcours</a><?php endif; ?>
            <?php if(!empty($portfolio['temoignages'])): ?><a href="#temoignages">Avis</a><?php endif; ?>
            <?php if(!empty($portfolio['faq'])): ?><a href="#faq">FAQ</a><?php endif; ?>
          </div>
        </div>
        <!-- Contact -->
        <div>
          <div class="mk-footer-col-title">Contact</div>
          <?php if($phone): ?><div class="mk-footer-contact-item"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81a19.79 19.79 0 01-3.07-8.68A2 2 0 012.18 1h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 7.91a16 16 0 006.72 6.72l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg><a href="tel:<?= htmlspecialchars((string) preg_replace('/[^\d+]/', '', html_entity_decode((string) $phone))) ?>"><?= htmlspecialchars($phone) ?></a></div><?php endif; ?>
          <?php if($email): ?><div class="mk-footer-contact-item"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg><a href="mailto:<?= htmlspecialchars($email) ?>"><?= htmlspecialchars($email) ?></a></div><?php endif; ?>
          <?php $mkWa = preg_replace('/\D/', '', (string) $whatsapp); if($mkWa !== ''): ?><div class="mk-footer-contact-item"><svg viewBox="0 0 24 24"><path d="M21 11.5a8.5 8.5 0 01-12.6 7.4L3 21l2.1-5.4A8.5 8.5 0 1121 11.5z"/></svg><a href="https://wa.me/<?= $mkWa ?>" target="_blank" rel="noopener">WhatsApp</a></div><?php endif; ?>
          <?php if($loc): ?><div class="mk-footer-contact-item"><svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg><?= $loc ?></div><?php endif; ?>
        </div>
        <!-- Services -->
        <?php if(!empty($portfolio['services'])): ?>
        <div>
          <div class="mk-footer-col-title">Services</div>
          <div class="mk-footer-links">
            <?php foreach(array_slice($portfolio['services'],0,5) as $sv): $sn=is_array($sv)?($sv['nom']??$sv['titre']??''):(string)$sv; if(!$sn) continue; ?>
            <a href="#services"><?= htmlspecialchars($sn) ?></a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>
      <div class="mk-footer-bottom">
        <div class="mk-footer-copy">© <?= date('Y') ?> <span><?= $fullName ?></span>. Tous droits réservés.</div>
        <div class="mk-footer-copy">Propulsé par <a href="<?= htmlspecialchars((defined('BASE_PATH') ? BASE_PATH : '') . '/') ?>" class="mk-footer-powered-link"><?= htmlspecialchars(defined('APP_NAME') ? (string) APP_NAME : 'PortfolioHub') ?></a></div>
      </div>
    </div>
  </div>
</footer>

<!-- Scroll to top -->
<button class="mk-scroll-top" id="mkScrollTop" onclick="window.scrollTo({top:0,behavior:'smooth'})" aria-label="Haut de page">
  <svg viewBox="0 0 24 24"><polyline points="18 15 12 9 6 15"/></svg>
</button>

<!-- Toast copie -->
<div class="mk-toast" id="mkToast"></div>

<!-- Visionneuse médias (galerie photos / vidéo) -->
<div class="mk-media-modal" id="mkMediaModal" onclick="if(event.target===this)mkCloseMedia()">
  <button class="mk-media-close" onclick="mkCloseMedia()" aria-label="Fermer">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
  </button>
  <button class="mk-media-nav prev" id="mkMediaPrev" onclick="mkGalleryStep(-1)" aria-label="Précédent">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
  </button>
  <div class="mk-media-body" id="mkMediaBody"></div>
  <button class="mk-media-nav next" id="mkMediaNext" onclick="mkGalleryStep(1)" aria-label="Suivant">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
  </button>
</div>

<!-- ── Popup "Voir le site" ── -->
<div class="mk-site-popup" id="mkSitePopup" onclick="if(event.target===this)closeSitePopup()">
  <div class="mk-site-popup-inner">
    <div class="mk-site-popup-topbar">
      <span class="mk-site-popup-title" id="mkSitePopupTitle"></span>
      <div class="mk-site-popup-actions">
        <button class="mk-site-popup-newtab" id="mkSitePopupNewTab" title="Ouvrir dans un nouvel onglet">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
        </button>
        <button class="mk-site-popup-close" onclick="closeSitePopup()" aria-label="Fermer">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
      </div>
    </div>
    <iframe id="mkSiteIframe" class="mk-site-iframe" src="" title="Aperçu du site"></iframe>
  </div>
</div>

<!-- ── Lightbox : attestations / diplômes ── -->
<div class="mk-lightbox" id="mkLightbox" onclick="if(event.target===this)mkCloseLightbox()">
  <div class="mk-lightbox-close" onclick="mkCloseLightbox()">✕</div>
  <img id="mkLightboxImg" src="" alt="Document">
</div>

<script>
/* ── Lightbox attestations / diplômes ── */
window.mkOpenLightbox = function(src){
  const lb = document.getElementById('mkLightbox');
  const img = document.getElementById('mkLightboxImg');
  img.src = src;
  lb.classList.add('open');
  document.body.style.overflow = 'hidden';
};
window.mkCloseLightbox = function(){
  const lb = document.getElementById('mkLightbox');
  lb.classList.remove('open');
  document.body.style.overflow = '';
};
document.addEventListener('keydown', function(e){
  const lb = document.getElementById('mkLightbox');
  if(e.key === 'Escape' && lb && lb.classList.contains('open')) window.mkCloseLightbox();
  if((e.key === 'Enter' || e.key === ' ') && e.target && e.target.getAttribute && e.target.getAttribute('role') === 'button' && e.target.hasAttribute('tabindex')){
    e.preventDefault();
    e.target.click();
  }
});

/* ── Navbar scroll ── */
const mkNav = document.getElementById('mkNav');
window.addEventListener('scroll', () => {
  mkNav.classList.toggle('scrolled', window.scrollY > 40);
  document.getElementById('mkScrollTop').classList.toggle('visible', window.scrollY > 400);
}, {passive:true});

/* ── Hamburger ── */
const mkHam = document.getElementById('mkHamburger');
const mkMM  = document.getElementById('mkMobileMenu');
mkHam.addEventListener('click', () => {
  mkHam.classList.toggle('open');
  mkMM.classList.toggle('open');
  document.body.style.overflow = mkMM.classList.contains('open') ? 'hidden' : '';
});
document.querySelectorAll('.mk-mm-link').forEach(a => a.addEventListener('click', () => {
  mkHam.classList.remove('open');
  mkMM.classList.remove('open');
  document.body.style.overflow = '';
}));

/* ── Bascule auto entête : si les liens ne tiennent pas sur une ligne
   (peu importe la largeur d'écran), on affiche le hamburger plutôt que
   de laisser une partie du menu inaccessible ── */
const mkNavInner = document.querySelector('.mk-nav-inner');
const mkNavLinksEl = document.querySelector('.mk-nav-links');
const mkNavLogo = document.querySelector('.mk-logo');
const mkNavCtaEl = mkNavInner ? mkNavInner.querySelector('.mk-nav-cta') : null;

function mkCheckNavFit(){
  if (!mkNavInner || !mkNavLinksEl) return;
  if (window.innerWidth <= 900){ return; } // déjà géré en hamburger via le CSS mobile
  mkNav.classList.remove('mk-nav-compact');
  const available = mkNavInner.clientWidth;
  const logoW = mkNavLogo ? mkNavLogo.offsetWidth : 0;
  const ctaW  = mkNavCtaEl ? mkNavCtaEl.offsetWidth : 0;
  const linksW = mkNavLinksEl.scrollWidth;
  const gaps = 16 * 2; // gaps approximatifs entre logo / liens / cta
  const safety = 24; // marge de sécurité pour éviter tout chevauchement nom/menu
  const used = logoW + linksW + ctaW + gaps + safety;
  mkNav.classList.toggle('mk-nav-compact', used > available);
}
mkCheckNavFit();
window.addEventListener('resize', mkCheckNavFit);
window.addEventListener('load', mkCheckNavFit);
if (document.fonts && document.fonts.ready) { document.fonts.ready.then(mkCheckNavFit); }

/* ── FAQ toggle ── */
function mkToggleFaq(item) {
  const wasOpen = item.classList.contains('open');
  document.querySelectorAll('.mk-faq-item').forEach(i => i.classList.remove('open'));
  if(!wasOpen) item.classList.add('open');
}

/* ── Copy to clipboard ── */
function mkCopy(text, msg) {
  navigator.clipboard?.writeText(text).then(() => mkShowToast(msg)).catch(() => mkShowToast(msg));
}
function mkShowToast(msg) {
  const t = document.getElementById('mkToast');
  t.textContent = msg;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 2400);
}

/* ── Formulaire contact ── */
async function mkSendMessage(slug) {
  const btn = document.getElementById('mkSubmitBtn');
  const alertEl = document.getElementById('mkFormAlert');
  const nom     = (document.getElementById('mkNom')?.value     || '').trim();
  const email   = (document.getElementById('mkEmail')?.value   || '').trim();
  const tel     = (document.getElementById('mkTel')?.value     || '').trim();
  const message = (document.getElementById('mkMessage')?.value || '').trim();

  const showAlert = (msg, ok) => {
    alertEl.textContent = msg;
    alertEl.style.display = 'block';
    alertEl.style.background  = ok ? 'rgba(16,185,129,.1)'  : 'rgba(255,0,34,.1)';
    alertEl.style.color       = ok ? '#6ee7b7'               : '#fca5a5';
    alertEl.style.border      = ok ? '1px solid rgba(16,185,129,.3)' : '1px solid rgba(255,0,34,.3)';
    alertEl.scrollIntoView({behavior:'smooth',block:'nearest'});
  };

  if(!nom)     return showAlert('Veuillez saisir votre nom complet.', false);
  if(!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return showAlert('Veuillez saisir un email valide.', false);
  if(!message) return showAlert('Veuillez écrire un message.', false);

  btn.disabled = true;
  btn.innerHTML = '<svg viewBox="0 0 24 24" style="width:16px;height:16px;stroke:white;fill:none;animation:spin .8s linear infinite"><path d="M21 12a9 9 0 11-6.219-8.56"/></svg> Envoi en cours…';

  try {
    const basePath = (document.querySelector('meta[name="base-path"]')?.content || '').replace(/\/$/, '');
    const res = await fetch(basePath + '/api/portfolio/contact', {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify({slug, nom, email, telephone:tel, service: '', message})
    });
    const json = await res.json();
    if(json.success) {
      showAlert('Message envoyé avec succès. Je vous répondrai très vite.', true);
      ['mkNom','mkEmail','mkTel','mkMessage'].forEach(id => {const el=document.getElementById(id);if(el)el.value='';});
    } else {
      showAlert('' + (json.message || "Erreur lors de l'envoi. Réessayez."), false);
    }
  } catch(err) {
    showAlert('Connexion impossible. Vérifiez votre réseau.', false);
  }

  btn.disabled = false;
  btn.innerHTML = '<svg viewBox="0 0 24 24"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg> Envoyer le message';
}

/* ── Reveal au scroll ── */
function mkInitReveal() {
  const els = document.querySelectorAll('.reveal,.reveal-l,.reveal-r');
  if(!els.length) return;
  // Trigger immediately elements already in viewport
  els.forEach(el => {
    const r = el.getBoundingClientRect();
    if(r.top < window.innerHeight + 60) {
      el.classList.add('vis');
    }
  });
  // Observer for the rest
  const mkObs = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if(e.isIntersecting){ e.target.classList.add('vis'); mkObs.unobserve(e.target); }
    });
  }, {threshold: 0.05, rootMargin:'0px 0px 40px 0px'});
  els.forEach(el => { if(!el.classList.contains('vis')) mkObs.observe(el); });
  // Filet de sécurité : si un élément reste bloqué (jamais déclenché), on force l'affichage
  setTimeout(() => { els.forEach(el => el.classList.add('vis')); }, 4000);
}
// Skill bar animation
function mkInitSkillBars() {
  const bars = document.querySelectorAll('.mk-skill-fill');
  if(!bars.length) return;
  const barObs = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if(e.isIntersecting){
        e.target.style.width = (e.target.dataset.pct || 80) + '%';
        barObs.unobserve(e.target);
      }
    });
  }, {threshold: 0.2});
  bars.forEach(b => barObs.observe(b));
}
// Run on DOM ready and after a short delay (for slow connections)
if(document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => { mkInitReveal(); mkInitSkillBars(); });
} else {
  mkInitReveal(); mkInitSkillBars();
}
setTimeout(() => { mkInitReveal(); mkInitSkillBars(); }, 300);

/* ── Scrollspy : active le lien de nav de la section visible ── */
function mkInitScrollspy() {
  const sections = Array.from(document.querySelectorAll('section[id], header[id]'));
  const navLinks = Array.from(document.querySelectorAll('.mk-nav-inner a[href^="#"], .mk-mobile-menu a[href^="#"]'));
  if(!sections.length || !navLinks.length) return;

  function setActive(id) {
    navLinks.forEach(a => {
      a.classList.toggle('active', a.getAttribute('href') === '#' + id);
    });
  }

  const headerOffset = 96; // hauteur de l'entête fixe + marge de détection

  let ticking = false;
  function updateActive() {
    ticking = false;
    let currentId = sections[0].id;
    for (const sec of sections) {
      if (sec.getBoundingClientRect().top - headerOffset <= 0) {
        currentId = sec.id;
      } else {
        break;
      }
    }
    // Tout en bas de la page : force la dernière section (utile si elle est plus courte que la fenêtre)
    if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2) {
      currentId = sections[sections.length - 1].id;
    }
    setActive(currentId);
  }

  window.addEventListener('scroll', () => {
    if (!ticking) { ticking = true; requestAnimationFrame(updateActive); }
  }, { passive: true });
  window.addEventListener('resize', () => {
    if (!ticking) { ticking = true; requestAnimationFrame(updateActive); }
  });

  updateActive(); // état initial (au chargement, avant tout scroll)
}
if(document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', mkInitScrollspy);
} else {
  mkInitScrollspy();
}

/* ── Spin keyframe for loader ── */
const mkStyle = document.createElement('style');
mkStyle.textContent = '@keyframes spin{to{transform:rotate(360deg)}}';
document.head.appendChild(mkStyle);

/* ── Visionneuse médias des projets (galerie photos / vidéo) ── */
let mkGalleryState = null; /* {photos:[], idx:0} quand une galerie est ouverte */

function mkEmbedInfo(url) {
  if (!url) return null;
  url = String(url).trim();
  if (url[0] === '/' || /\.(mp4|webm|ogg|mov|m4v)(\?.*)?$/i.test(url)) return null;
  if (url.slice(0, 2) === '//') url = 'https:' + url;
  else if (!/^https?:\/\//i.test(url)) url = 'https://' + url;
  let m;
  if ((m = url.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?(?:[^#]*&)?v=|embed\/|shorts\/|live\/))([a-zA-Z0-9_-]{6,})/)))
    return { src: 'https://www.youtube.com/embed/' + m[1] + '?autoplay=1&rel=0', vertical: /youtube\.com\/shorts\//i.test(url) };
  if ((m = url.match(/vimeo\.com\/(?:.*?\/)?(\d{5,})/)))
    return { src: 'https://player.vimeo.com/video/' + m[1] + '?autoplay=1' };
  if ((m = url.match(/dailymotion\.com\/video\/([a-zA-Z0-9]+)/)))
    return { src: 'https://www.dailymotion.com/embed/video/' + m[1] + '?autoplay=1' };
  if ((m = url.match(/instagram\.com\/(?:[^\/?#]+\/)?(p|reels?|tv)\/([A-Za-z0-9_-]+)/i)))
    return { src: 'https://www.instagram.com/' + (m[1].toLowerCase() === 'reels' ? 'reel' : m[1].toLowerCase()) + '/' + m[2] + '/embed/', vertical: true, extra: 130 };
  if ((m = url.match(/tiktok\.com\/(?:@[^\/?#]*\/(?:video|photo)\/|embed\/v2\/|player\/v1\/|v\/)(\d{8,})/i)))
    return { src: 'https://www.tiktok.com/player/v1/' + m[1] + '?autoplay=1&rel=0&description=0', vertical: true };
  if (/^https?:\/\/([a-z0-9-]+\.)*(facebook\.com|fb\.watch|fb\.com)\//i.test(url))
    return { src: 'https://www.facebook.com/plugins/video.php?href=' + encodeURIComponent(url) + '&show_text=false&autoplay=true&t=0', vertical: /\/reels?\/|\/share\/r\//i.test(url) };
  if ((m = url.match(/(?:drive\.google\.com\/(?:file\/d\/|open\?id=|uc\?(?:[^#]*&)?id=)|docs\.google\.com\/file\/d\/)([A-Za-z0-9_-]+)/)))
    return { src: 'https://drive.google.com/file/d/' + m[1] + '/preview' };
  return { link: url };
}
function mkYoutubeEmbed(url) { const e = mkEmbedInfo(url); return e ? e.src : null; }
function mkVideoHtml(url) {
  const e = mkEmbedInfo(url);
  const vw = window.innerWidth, vh = window.innerHeight;
  if (e && e.link) {
    const safe = /^https?:\/\//i.test(e.link) ? e.link.replace(/"/g, '&quot;') : '#';
    return `<div class="mk-vid-fallback"><p>Cette vidéo ne peut pas être lue directement ici.</p><a href="${safe}" target="_blank" rel="noopener">Ouvrir la vidéo</a></div>`;
  }
  if (e) {
    /* Taille adaptée au format : la vidéo s'affiche en entier dans l'écran (paysage 16:9 / portrait 9:16) */
    const availW = Math.max(220, vw * 0.92), availH = Math.max(220, vh * 0.88);
    let w, h;
    if (e.vertical) { const extra = e.extra || 0; w = Math.min(480, availW, Math.max(180, (availH - extra) * 9 / 16)); h = w * 16 / 9 + extra; }
    else { w = Math.min(900, availW, availH * 16 / 9); h = w * 9 / 16; }
    return `<iframe src="${e.src}" style="width:${Math.round(w)}px;height:${Math.round(h)}px;border:none;border-radius:8px;background:#000" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>`;
  }
  return `<video src="${url}" controls autoplay playsinline style="max-width:92vw;max-height:85vh;border-radius:8px;background:#000"></video>`;
}
/* Lecture "sur place" : remplace la miniature de la carte par le lecteur */
function mkPlayInline(btn) {
  const src = btn.dataset.src; if (!src) return;
  const f = document.createElement('iframe');
  f.src = src + (src.indexOf('?') > -1 ? '&' : '?') + 'autoplay=1';
  f.title = btn.dataset.title || 'Vidéo du projet';
  f.allowFullscreen = true;
  f.setAttribute('allow', 'autoplay; clipboard-write; encrypted-media; picture-in-picture; fullscreen');
  f.setAttribute('frameborder', '0');
  btn.parentNode.replaceChild(f, btn);
}

function mkOpenGallery(projIdx, photoIdx) {
  const data = (window.mkProjectsData || {})[projIdx];
  if (!data || !data.photos || !data.photos.length) return;
  mkGalleryState = { photos: data.photos, idx: photoIdx || 0 };
  document.getElementById('mkMediaModal').classList.add('open');
  document.body.style.overflow = 'hidden';
  document.getElementById('mkMediaPrev').style.display = data.photos.length > 1 ? 'flex' : 'none';
  document.getElementById('mkMediaNext').style.display = data.photos.length > 1 ? 'flex' : 'none';
  mkRenderGallery();
}
function mkRenderGallery() {
  if (!mkGalleryState) return;
  const body = document.getElementById('mkMediaBody');
  body.innerHTML = `<img src="${mkGalleryState.photos[mkGalleryState.idx]}" alt="" style="max-width:100%;max-height:85vh;border-radius:8px;object-fit:contain">`;
}
function mkGalleryStep(dir) {
  if (!mkGalleryState) return;
  const n = mkGalleryState.photos.length;
  mkGalleryState.idx = (mkGalleryState.idx + dir + n) % n;
  mkRenderGallery();
}
function mkOpenVideo(projIdx) {
  const data = (window.mkProjectsData || {})[projIdx];
  if (!data || !data.video) return;
  mkGalleryState = null;
  document.getElementById('mkMediaPrev').style.display = 'none';
  document.getElementById('mkMediaNext').style.display = 'none';
  document.getElementById('mkMediaModal').classList.add('open');
  document.body.style.overflow = 'hidden';
  const body = document.getElementById('mkMediaBody');
  body.innerHTML = mkVideoHtml(data.video);
}
function mkOpenVideoUrl(url) {
  if (!url) return;
  mkGalleryState = null;
  document.getElementById('mkMediaPrev').style.display = 'none';
  document.getElementById('mkMediaNext').style.display = 'none';
  document.getElementById('mkMediaModal').classList.add('open');
  document.body.style.overflow = 'hidden';
  const body = document.getElementById('mkMediaBody');
  body.innerHTML = mkVideoHtml(url);
}
function mkCloseMedia() {
  document.getElementById('mkMediaModal').classList.remove('open');
  document.body.style.overflow = '';
  document.getElementById('mkMediaBody').innerHTML = '';
  mkGalleryState = null;
}

/* ── Popup "Voir le site" ── */
function openSitePopup(url, titre) {
  if (!url) return;
  document.getElementById('mkSitePopupTitle').textContent = titre || url;
  document.getElementById('mkSiteIframe').src = url;
  document.getElementById('mkSitePopupNewTab').onclick = () => window.open(url, '_blank');
  document.getElementById('mkSitePopup').classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeSitePopup() {
  document.getElementById('mkSitePopup').classList.remove('open');
  document.getElementById('mkSiteIframe').src = 'about:blank';
  document.body.style.overflow = '';
}
document.addEventListener('keydown', e => {
  if (document.getElementById('mkMediaModal').classList.contains('open')) {
    if (e.key === 'Escape') mkCloseMedia();
    if (e.key === 'ArrowLeft') mkGalleryStep(-1);
    if (e.key === 'ArrowRight') mkGalleryStep(1);
  }
  if (e.key === 'Escape' && document.getElementById('mkSitePopup').classList.contains('open')) {
    closeSitePopup();
  }
});
</script>
<?php pf_video_inline_assets(['accent'=>'var(--red)','accent2'=>'var(--red2)','tall_css'=>'.mk-testi-media.pfi-tall{aspect-ratio:9/16;max-height:520px}']); ?>
<?php require app_path('Support/Legacy/testi_zoom.php'); ?>
<?php require app_path('Support/Legacy/project_photo_zoom.php'); ?>
<script src="/js/ph-mack-phenix.js?v=<?= @filemtime(public_path('js/ph-mack-phenix.js')) ?>" defer></script>
<script src="/js/ph-mack.js?v=<?= @filemtime(public_path('js/ph-mack.js')) ?>" defer onerror="document.documentElement.classList.remove('mk-cine')"></script>
</body>
</html>
