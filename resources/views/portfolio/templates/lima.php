<?php
/**
 * Template : lima — "IT Company Pro" Edition
 * Couleurs : Bleu électrique #3b5bdb, Marine foncé #0d1b3e, Blanc #ffffff
 * Inspiré des captures d'écran IT Company landing page
 * Sections : Nav · Hero · Ticker · About · [mise en page Mack :] Compétences · Langues · Parcours · Pourquoi moi · Projets · Services · Formations · Avis · FAQ · Newsletter · Contact · Footer
 */
if (!isset($portfolio)) { http_response_code(400); exit('Données portfolio manquantes.'); }

$fullName = htmlspecialchars(trim(($portfolio['nom'] ?? '') . ' ' . ($portfolio['prenom'] ?? '')));
$titre    = htmlspecialchars($portfolio['titre']    ?? '');
$bio      = htmlspecialchars($portfolio['bio']      ?? '');
$loc      = htmlspecialchars($portfolio['localisation'] ?? '');

foreach (['competences','langues','pourquoi_moi','formations','experiences','projets','services','formations_proposees','temoignages','faq'] as $ff) {
    if (isset($portfolio[$ff]) && is_string($portfolio[$ff])) $portfolio[$ff] = json_decode($portfolio[$ff], true) ?: [];
    if (!isset($portfolio[$ff])) $portfolio[$ff] = [];
}
require_once app_path('Support/Legacy/portfolio_clean.php');
pf_clean_blank_sections($portfolio); // retire les lignes vides : une section sans contenu ne s'affiche pas

require_once app_path('Support/Legacy/video_embed.php');
require_once app_path('Support/Legacy/video_inline.php');

$initials = mb_strtoupper(mb_substr($portfolio['nom'] ?? 'P', 0, 1) . mb_substr($portfolio['prenom'] ?? '', 0, 1));
$photoPath = !empty($portfolio['photo_path']) ? (defined('BASE_PATH') ? rtrim(BASE_PATH,'/').'/'.$portfolio['photo_path'] : '/'.$portfolio['photo_path']) : '';

// Pool de toutes les photos de projets (hors photo de profil) pour la rotation
// de la mosaïque "Parcours & Vision" — évite de se limiter aux 3 premières.
$aboutGalleryPool = [];
if (!empty($portfolio['projets']) && is_array($portfolio['projets'])) {
    foreach ($portfolio['projets'] as $__proj) {
        if (!empty($__proj['photos']) && is_array($__proj['photos'])) {
            foreach ($__proj['photos'] as $__ph) {
                if (!empty($__ph)) $aboutGalleryPool[] = '/' . ltrim($__ph, '/');
            }
        }
    }
}

function _lms_lima($c){ return is_array($c) ? ($c['nom'] ?? '') : (string)$c; }
function _lmn_lima($l){ return is_array($l) ? ($l['nom'] ?? '') : (string)$l; }

// Stats
$nbProjets  = (int)($portfolio['nb_projets']  ?? 0);
$nbClients  = (int)($portfolio['nb_clients']  ?? 0);
$nbAnnees   = (int)($portfolio['nb_annees']   ?? 0);
$statCustom = htmlspecialchars($portfolio['stat_custom'] ?? '');

// Social
$email    = $portfolio['email']    ?? '';
$whatsapp = $portfolio['whatsapp'] ?? '';
$phone    = $portfolio['telephone'] ?? '';
$facebook = $portfolio['facebook'] ?? '';
$instagram= $portfolio['instagram'] ?? '';
$linkedin = $portfolio['linkedin'] ?? '';

/* Réseaux sociaux : normalise une valeur saisie (URL, domaine nu, @pseudo) en lien absolu cliquable */
if (!function_exists('mk_social_url')) {
function mk_social_url($value, $platform = '')
{
    $value = trim((string)$value);
    if ($value === '' || $value === '#') return '';
    if (preg_match('#^https?://#i', $value)) return $value;
    if (strpos($value, '@') === 0) $value = substr($value, 1);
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
$facebook  = mk_social_url($facebook,  'facebook');
$instagram = mk_social_url($instagram, 'instagram');
$linkedin  = mk_social_url($linkedin,  'linkedin');
$github    = mk_social_url($portfolio['github'] ?? '', 'github');
$slug      = $portfolio['slug'] ?? '';
$_nameParts = explode(' ', trim($fullName), 2);
$heroFirst  = $_nameParts[0] ?? $fullName;
$heroLast   = $_nameParts[1] ?? '';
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

// Ticker items — compétences utilisateur ou valeurs par défaut en français
$_competencesForTicker = [];
if (!empty($portfolio['competences'])) {
    foreach ($portfolio['competences'] as $_c) {
        $_n = is_array($_c) ? ($_c['nom'] ?? '') : (string)$_c;
        if (trim($_n)) $_competencesForTicker[] = trim($_n);
    }
}
$tickerItems = !empty($_competencesForTicker) ? $_competencesForTicker : [
    'Développement Web', 'Design Mobile', 'UI/UX Design',
    'Design Graphique', 'Marketing Digital', 'Solutions Cloud',
    'Conseil IT', 'Branding', 'SEO & Automatisation',
];
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<meta name="base-path" content="<?= defined('BASE_PATH') ? htmlspecialchars(BASE_PATH) : '' ?>">
<title><?= $fullName ?> — <?= $titre ?: 'Portfolio' ?></title>
<meta name="description" content="<?= htmlspecialchars(mb_substr($portfolio['bio'] ?? '',0,160)) ?>">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600;9..40,700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<?php if($photoPath): ?><link rel="preload" as="image" href="<?= htmlspecialchars($photoPath) ?>"><?php endif; ?>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
:root{
  --blue:#3b5bdb;--blue2:#4c6ef5;--blue3:#1e40af;--blue-light:rgba(59,91,219,.1);--blue-mid:rgba(59,91,219,.18);
  --navy:#0d1b3e;--navy2:#091530;--navy3:#14265c;
  --white:#ffffff;--gray:#f8f9ff;--gray2:#eef0f9;--gray3:#dee2f0;
  --text:#0d1b3e;--text2:#4a5568;--text3:#94a3b8;
  --border:rgba(59,91,219,.12);--border2:rgba(59,91,219,.22);
  --r:8px;--r2:16px;--r3:24px;
  --ff:'DM Sans',sans-serif;--fh:'Nunito',sans-serif;
  --shadow:0 4px 24px rgba(59,91,219,.12);--shadow-lg:0 12px 48px rgba(59,91,219,.2);
  --ease:cubic-bezier(.4,0,.2,1);
}
html{scroll-behavior:smooth;-webkit-tap-highlight-color:transparent;overflow-x:hidden;width:100%;}
body{font-family:var(--ff);background:var(--white);color:var(--text);overflow-x:hidden;font-weight:500}
a{color:inherit;text-decoration:none;}
img{max-width:100%;display:block;}
::selection{background:var(--blue-light);}
::-webkit-scrollbar{width:4px;}::-webkit-scrollbar-thumb{background:var(--blue);border-radius:4px;}

/* ── PROGRESS BAR ── */
#pbar{position:fixed;top:0;left:0;height:3px;background:linear-gradient(90deg,var(--blue),var(--blue2));z-index:9999;width:0;transition:width .08s linear;}

/* ── NAV ── */
.nav{
  position:fixed;top:0;left:0;right:0;z-index:500;
  display:flex;align-items:center;gap:16px;
  padding:0 clamp(16px,5vw,56px);height:64px;
  background:rgba(255,255,255,.97);backdrop-filter:blur(16px);
  border-bottom:1px solid var(--border);
  transition:box-shadow .3s;
}
.nav.scrolled{box-shadow:var(--shadow);}
.nav-logo{
  display:flex;align-items:center;gap:10px;font-family:var(--fh);font-weight:700;font-size:1.15rem;
  color:var(--navy);flex-shrink:1;min-width:0;letter-spacing:-.01em;
}
.nav-logo-fullname{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:220px;display:inline-block;}
.nav-logo-icon{
  width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--blue),var(--blue2));
  display:flex;align-items:center;justify-content:center;flex-shrink:0;
  box-shadow:0 4px 12px rgba(59,91,219,.35);
  overflow:hidden;color:#fff;font-size:.82rem;font-weight:700;letter-spacing:0;
}
.nav-logo-icon img{width:100%;height:100%;object-fit:cover;object-position:top;}
.nav-links{display:flex;gap:4px;margin-left:auto;align-items:center;}
.nav-links a{
  font-size:.78rem;font-weight:600;letter-spacing:.01em;
  color:var(--text2);padding:7px 14px;border-radius:var(--r);transition:.2s;
}
.nav-links a:hover{color:var(--blue);background:var(--blue-light);}
.nav-links a.active{color:var(--blue);background:var(--blue-light);}
.nav-logo-lastname{display:none;}
@media(max-width:480px){.nav-logo-fullname{display:none;}.nav-logo-lastname{display:inline;}}
.nav-cta{
  background:linear-gradient(135deg,var(--blue),var(--blue2));color:var(--white)!important;
  padding:9px 22px!important;border-radius:50px!important;
  box-shadow:0 4px 14px rgba(59,91,219,.3);
}
.nav-cta:hover{transform:translateY(-1px);box-shadow:0 8px 22px rgba(59,91,219,.4)!important;background:var(--blue2)!important;}
.nav-burger{display:none;flex-direction:column;gap:5px;cursor:pointer;margin-left:auto;padding:6px;}
.nav-burger span{width:22px;height:2px;background:var(--navy);transition:.3s;display:block;border-radius:2px;}
.nav-burger.open span:nth-child(1){transform:rotate(45deg) translate(5px,5px);}
.nav-burger.open span:nth-child(2){opacity:0;}
.nav-burger.open span:nth-child(3){transform:rotate(-45deg) translate(5px,-5px);}
.mnav{display:none;position:fixed;inset:0;background:var(--white);z-index:490;flex-direction:column;align-items:flex-start;justify-content:center;gap:4px;padding:80px clamp(24px,8vw,60px) 40px;}
.mnav.open{display:flex;}
.mnav a{font-family:var(--fh);font-size:clamp(1.8rem,6vw,2.8rem);font-weight:700;color:rgba(13,27,62,.2);transition:.25s;line-height:1.2;}
.mnav a:hover{color:var(--blue);}
.mnav a.active{color:var(--blue);}
.mnav-sep{width:40px;height:3px;background:var(--blue);margin-bottom:20px;border-radius:2px;}

/* ── EYEBROW / LABELS ── */
.eyebrow{display:inline-flex;align-items:center;gap:8px;font-size:.68rem;font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:var(--blue);margin-bottom:14px;}
.eyebrow::before{content:'//';font-family:monospace;font-size:.8rem;opacity:.7;}
.sec-title{font-family:var(--fh);font-size:clamp(2.2rem,5vw,3.8rem);font-weight:700;letter-spacing:-.03em;color:var(--navy);line-height:1.05;margin-bottom:clamp(22px,3.2vw,38px);width:100%;display:block;white-space:nowrap;overflow:visible;}
.sec-title span{color:var(--blue);}
.sec-title.light{color:var(--white);}
.sec-title.light span{color:rgba(255,255,255,.75);}
.bg-tag{display:block;position:absolute;font-family:var(--fh);font-size:clamp(4rem,10vw,9rem);font-weight:700;color:rgba(59,91,219,.05);letter-spacing:-.02em;top:50%;transform:translateY(-50%);right:0;pointer-events:none;z-index:0;white-space:nowrap;user-select:none;}

/* ── SECTION BASES ── */
.section{padding:clamp(28px,4.5vw,52px) clamp(16px,5vw,48px);position:relative;overflow:hidden;}
.section-inner{max-width:1200px;margin:0 auto;position:relative;z-index:1;}
.section.alt{background:var(--gray);}
.section.dark{background:var(--navy);}
.section.dark2{background:var(--navy2);}
.section.blue-stripe{background:linear-gradient(135deg,var(--navy) 0%,var(--navy3) 100%);}

/* ── HERO ── */
.hero{
  min-height:100svh;padding-top:64px;
  display:flex;align-items:center;
  position:relative;overflow:hidden;
  background:linear-gradient(155deg,var(--navy) 0%,var(--navy3) 55%,var(--navy2) 100%);
}
/* Photo en arrière-plan sur DESKTOP aussi */
.hero-desktop-bg{
  display:none;position:absolute;inset:0;z-index:1;
  background-size:cover;background-position:center top;
  filter:blur(10px) brightness(.55) saturate(1.15);
  transform:scale(1.1);
}
.hero-desktop-bg::after{content:'';position:absolute;inset:0;background:linear-gradient(155deg,rgba(13,27,62,.88) 0%,rgba(26,47,94,.72) 60%,rgba(13,27,62,.55) 100%);}
.has-photo .hero-desktop-bg{display:block;}
.hero-bg-dots{
  position:absolute;inset:0;z-index:0;
  background-image:radial-gradient(rgba(255,255,255,.06) 1.5px,transparent 1.5px);
  background-size:28px 28px;
}
.hero-glow{position:absolute;width:600px;height:600px;border-radius:50%;background:radial-gradient(circle,rgba(59,91,219,.35) 0%,transparent 70%);top:-100px;right:-100px;z-index:0;}
.hero-glow2{position:absolute;width:400px;height:400px;border-radius:50%;background:radial-gradient(circle,rgba(76,110,245,.2) 0%,transparent 70%);bottom:-60px;left:10%;z-index:0;}
.hero-inner{max-width:1080px;width:100%;margin:0 auto;padding:clamp(44px,6vw,76px) clamp(20px,5vw,48px);display:grid;grid-template-columns:1fr auto;gap:40px;align-items:center;position:relative;z-index:2;box-sizing:border-box;min-width:0;overflow:hidden;}
.hero-text-col{min-width:0;max-width:100%;}
@media(max-width:768px){.hero-inner{grid-template-columns:1fr;}.hero-photo-col{display:none!important;}}
/* Hero mobile: photo en arrière-plan */
@media(max-width:768px){
  .hero{position:relative;}
  .hero-mobile-bg{display:none;}
}
@media(max-width:768px){
  .hero-mobile-bg{
    display:block;position:absolute;inset:0;z-index:1;
    background-size:cover;background-position:center top;
  }
  .hero-mobile-bg::after{content:'';position:absolute;inset:0;background:linear-gradient(155deg,rgba(13,27,62,.82) 0%,rgba(26,47,94,.75) 100%);}
  .hero-bg-dots,.hero-glow,.hero-glow2{z-index:2;}
  .hero-inner{position:relative;z-index:3;}
}
/* Boutons hero mobile sur même ligne */
@media(max-width:480px){
  .hero-btns{flex-wrap:nowrap;gap:8px;overflow:hidden;}
  .hero-btns .btn-primary,.hero-btns .btn-outline-white{flex:1;min-width:0;padding:11px 10px;font-size:.72rem;justify-content:center;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
  .hero-btns .btn-primary svg{display:none;}
}
.hero-label{display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,var(--blue),var(--blue2));border:none;border-radius:50px;padding:8px 18px;font-size:.72rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#fff;margin-bottom:clamp(14px,2.4vw,22px);box-shadow:0 4px 14px rgba(59,91,219,.35);opacity:0;animation:heroFadeUp .7s var(--ease) .1s forwards;max-width:100%;box-sizing:border-box;flex-wrap:wrap;row-gap:4px;}
.hero-label-text{min-width:0;overflow-wrap:break-word;white-space:normal;}
.hero-label::before{content:'';width:6px;height:6px;border-radius:50%;background:#fff;animation:heroPulse 2s infinite;flex-shrink:0;}
@media(min-width:769px){.hero-label-text{white-space:nowrap;}}
@keyframes heroPulse{0%,100%{box-shadow:0 0 0 0 rgba(76,110,245,.6);}70%{box-shadow:0 0 0 8px rgba(76,110,245,0);}}
@keyframes heroFadeUp{from{opacity:0;transform:translateY(24px);}to{opacity:1;transform:translateY(0);}}
.hero-name{font-family:var(--fh);font-size:clamp(2.8rem,7vw,5.5rem);font-weight:700;color:var(--white);line-height:.96;letter-spacing:-.02em;margin-bottom:clamp(12px,1.6vw,18px);opacity:0;animation:heroFadeUp .8s var(--ease) .25s forwards;}
.hero-name .accent{color:var(--blue2);}
.hero-sub{font-size:clamp(.9rem,1.5vw,1.05rem);color:rgba(255,255,255,.65);line-height:1.75;margin-bottom:clamp(20px,3vw,34px);max-width:520px;font-weight:500;opacity:0;animation:heroFadeUp .8s var(--ease) .4s forwards;}
.hero-btns{display:flex;gap:14px;flex-wrap:wrap;align-items:center;margin-bottom:clamp(26px,3.8vw,42px);opacity:0;animation:heroFadeUp .8s var(--ease) .55s forwards;}
.btn-primary{display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,var(--blue),var(--blue2));color:#fff;font-family:var(--fh);font-size:.82rem;font-weight:700;padding:14px 28px;border-radius:50px;transition:.25s;box-shadow:0 6px 20px rgba(59,91,219,.4);}
.btn-primary:hover{transform:translateY(-2px);box-shadow:0 12px 30px rgba(59,91,219,.5);}
.btn-primary svg,.btn-ghost svg{width:15px;height:15px;stroke:currentColor;fill:none;}
.btn-outline-white{display:inline-flex;align-items:center;gap:8px;border:1.5px solid rgba(255,255,255,.3);color:rgba(255,255,255,.85);font-size:.82rem;font-weight:600;padding:13px 24px;border-radius:50px;transition:.25s;}
.btn-outline-white:hover{border-color:rgba(255,255,255,.7);color:#fff;background:rgba(255,255,255,.06);}

/* Pulsation douce sur les boutons d'action — signale qu'ils sont cliquables */
@keyframes btnPulseBlue{
  0%,100%{box-shadow:0 6px 20px rgba(59,91,219,.4),0 0 0 0 rgba(59,91,219,.55);}
  50%{box-shadow:0 6px 20px rgba(59,91,219,.4),0 0 0 9px rgba(59,91,219,0);}
}
@keyframes btnPulseRing{
  0%,100%{box-shadow:0 0 0 0 rgba(59,91,219,.45);}
  50%{box-shadow:0 0 0 8px rgba(59,91,219,0);}
}
@keyframes btnPulseRingWhite{
  0%,100%{box-shadow:0 0 0 0 rgba(255,255,255,.35);}
  50%{box-shadow:0 0 0 8px rgba(255,255,255,0);}
}
.btn-primary,.nav-cta{animation:btnPulseBlue 2.6s ease-in-out infinite;}
.why-card-cta,.proj-btn-site{animation:btnPulseRing 2.6s ease-in-out infinite;}
.btn-outline-white{animation:btnPulseRingWhite 2.6s ease-in-out infinite;}
.btn-primary:hover,.nav-cta:hover,.why-card-cta:hover,.btn-outline-white:hover{animation-play-state:paused;}
@media(prefers-reduced-motion:reduce){
  .btn-primary,.nav-cta,.why-card-cta,.proj-btn-site,.btn-outline-white{animation:none;}
}
.hero-photo-mobile{display:none;}
@media(max-width:768px){
  .hero-photo-mobile{
    display:block;width:100%;max-width:280px;
    aspect-ratio:4/5;border-radius:var(--r2);overflow:hidden;
    border:2px solid rgba(255,255,255,.18);
    box-shadow:0 20px 44px rgba(0,0,0,.4);
    margin:0 auto clamp(16px,4vw,26px);
    opacity:0;animation:heroFadeUp .8s var(--ease) .18s forwards;
  }
  .hero-photo-mobile img{width:100%;height:100%;object-fit:cover;object-position:top;display:block;}
}
.hero-stats-row{display:flex;justify-content:space-between;gap:clamp(12px,3vw,32px);padding-top:18px;border-top:1px solid rgba(255,255,255,.1);flex-wrap:wrap;width:100%;opacity:0;animation:heroFadeUp .8s var(--ease) .7s forwards;}
.hs-item{flex:1 1 0;min-width:100px;}
.hs-item .hs-val{font-family:var(--fh);font-size:clamp(1.8rem,4vw,2.6rem);font-weight:700;color:var(--blue2);line-height:1;}
.hs-item .hs-lbl{font-size:.65rem;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:rgba(255,255,255,.4);margin-top:4px;}
.hero-photo-col{display:flex;align-items:center;justify-content:center;opacity:0;animation:heroFadeUp .9s var(--ease) .3s forwards;min-width:0;max-width:100%;}
.hero-photo-frame{
  width:clamp(280px,32vw,420px);height:clamp(380px,46vw,560px);
  max-width:100%;min-width:0;flex-shrink:0;
  border-radius:var(--r2);overflow:hidden;
  border:2px solid rgba(255,255,255,.14);
  box-shadow:0 30px 70px rgba(0,0,0,.5);
  position:relative;
}
.hero-photo-frame img{width:100%;height:100%;object-fit:cover;object-position:top;display:block;min-width:0;}
.hero-photo-init{width:100%;height:100%;background:var(--navy3);display:flex;align-items:center;justify-content:center;color:var(--blue2);}
.hero-photo-init svg{width:28%;height:28%;min-width:56px;min-height:56px;stroke:currentColor;}
.hero-photo-badge{position:absolute;bottom:0;left:0;right:0;background:linear-gradient(135deg,var(--blue),var(--blue2));color:#fff;font-size:.72rem;font-weight:700;padding:12px 14px;border-radius:0 0 calc(var(--r2) - 2px) calc(var(--r2) - 2px);white-space:normal;box-shadow:0 -4px 14px rgba(59,91,219,.3);width:100%;line-height:1.4;text-align:center;box-sizing:border-box;}

/* ── TICKER ── */
.ticker{background:linear-gradient(135deg,var(--blue),var(--blue2));padding:14px 0;overflow:hidden;}
.ticker-track{display:flex;gap:0;white-space:nowrap;animation:tickerScroll 5s linear infinite;}
.ticker-track:hover{animation-play-state:paused;}
.ticker-item{display:inline-flex;align-items:center;gap:24px;padding:0 28px;font-size:.8rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:rgba(255,255,255,.9);}
.ticker-star{width:14px;height:14px;stroke:#fff;fill:none;flex-shrink:0;opacity:.7;}
@keyframes tickerScroll{0%{transform:translateX(0);}100%{transform:translateX(-50%);}}
@keyframes spin{to{transform:rotate(360deg);}}

/* ── ABOUT ── */
.about-grid{display:grid;grid-template-columns:1fr 1fr;gap:clamp(24px,4.5vw,54px);align-items:center;}
@media(max-width:680px){.about-grid{grid-template-columns:1fr;}}
.about-img-mosaic{position:relative;height:460px;}
.about-img-a{position:absolute;top:0;left:0;width:65%;height:72%;border-radius:var(--r2);overflow:hidden;box-shadow:var(--shadow-lg);}
.about-img-b{position:absolute;top:15%;right:0;width:48%;height:60%;border-radius:var(--r2);overflow:hidden;box-shadow:var(--shadow-lg);}
.about-img-c{position:absolute;bottom:0;left:8%;width:45%;height:45%;border-radius:var(--r2);overflow:hidden;box-shadow:var(--shadow-lg);}
.about-img-d{position:absolute;bottom:0;right:5%;width:38%;height:38%;border-radius:var(--r2);overflow:hidden;box-shadow:var(--shadow-lg);}
.about-img-placeholder{width:100%;height:100%;background:var(--gray2);display:flex;align-items:center;justify-content:center;font-family:var(--fh);font-size:2rem;font-weight:700;color:var(--blue);opacity:.3;}
.about-img-placeholder svg{width:34%;height:34%;min-width:48px;min-height:48px;stroke:currentColor;}
.about-img-a img,.about-img-b img,.about-img-c img,.about-img-d img{width:100%;height:100%;object-fit:cover;object-position:top center;}
.hire-badge{position:absolute;bottom:60px;left:42%;z-index:5;width:70px;height:70px;border-radius:50%;background:#fff;box-shadow:0 8px 24px rgba(59,91,219,.3);display:flex;align-items:center;justify-content:center;}
.hire-badge svg{width:30px;height:30px;stroke:var(--blue);fill:none;}
.about-stars{display:flex;gap:clamp(12px,2.4vw,20px);margin:clamp(12px,2.4vw,18px) 0;flex-wrap:wrap;}
.about-star-item .val{font-family:var(--fh);font-size:1.9rem;font-weight:700;color:var(--blue);line-height:1;}
.about-star-item .lbl{font-size:.65rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--text3);margin-top:3px;}
.about-bio{font-size:clamp(.88rem,1.4vw,.98rem);color:var(--text2);line-height:1.85;font-weight:500;margin-bottom:18px;}
.about-loc{display:inline-flex;align-items:center;gap:7px;font-size:.82rem;color:var(--blue);margin-bottom:24px;font-weight:700;}
.about-loc svg{color:var(--blue);}
.about-sig{font-family:'Brush Script MT',cursive;font-size:1.6rem;color:var(--navy);margin-bottom:4px;min-height:1.6em;}
.about-sig.typing-cursor::after{content:'|';display:inline-block;margin-left:2px;font-family:var(--ff);animation:sigBlink .8s step-end infinite;}
@keyframes sigBlink{50%{opacity:0;}}
.about-sig-title{font-size:.72rem;color:var(--blue);font-weight:700;display:inline-block;padding:8px 18px;border:1.5px solid rgba(59,91,219,.35);border-radius:50px;margin-top:8px;background:rgba(59,91,219,.05);}

/* ── SERVICES ── */
.svc-header{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;margin-bottom:clamp(20px,3vw,32px);flex-wrap:wrap;}
.svc-grid{display:flex;flex-direction:column;gap:clamp(14px,2vw,18px);}
.svc-cta-wrap{display:flex;justify-content:center;margin-top:clamp(24px,3.5vw,36px);}
.svc-card{
  position:relative;display:flex;align-items:center;gap:clamp(16px,2.4vw,24px);width:100%;
  background:#fff;border:1.5px solid var(--border);border-radius:var(--r2);
  padding:clamp(18px,2.4vw,26px);transition:.25s;overflow:hidden;cursor:default;
  box-shadow:var(--shadow);
}
.svc-card:hover{border-color:var(--blue);transform:translateY(-3px);box-shadow:var(--shadow-lg);}
.svc-card.active-card{border-color:var(--blue);box-shadow:0 0 0 2px rgba(59,91,219,.18),var(--shadow);}
.svc-card-num{position:absolute;top:14px;right:18px;font-family:var(--fh);font-size:2.2rem;font-weight:700;color:var(--blue);line-height:1;user-select:none;}
.svc-card-body{position:relative;z-index:1;flex:1;min-width:0;}
.svc-icon{
  width:56px;height:56px;border-radius:15px;background:linear-gradient(135deg,var(--blue),var(--blue2));
  display:flex;align-items:center;justify-content:center;flex-shrink:0;
  box-shadow:0 6px 18px rgba(59,91,219,.35);
}
.svc-icon svg{width:22px;height:22px;stroke:#fff;fill:none;stroke-width:2;}
.svc-title{font-family:var(--fh);font-size:1rem;font-weight:700;color:var(--navy);margin-bottom:8px;}
.svc-desc{font-size:.82rem;color:var(--text2);line-height:1.75;}
.svc-link{display:inline-flex;align-items:center;gap:5px;margin-top:14px;font-size:.75rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--blue);transition:.2s;}
.svc-link:hover{gap:9px;}
@media(max-width:680px){.svc-card{flex-direction:column;align-items:flex-start;text-align:left;}}
.svc-link svg{width:12px;height:12px;}

/* ── REVEAL ANIMATION ── */
.reveal{opacity:0;transform:translateY(20px);transition:opacity .55s var(--ease),transform .55s var(--ease);}
.reveal.visible{opacity:1;transform:translateY(0);}

/* ═══════════════════════════════════════════════════════════════════
   COMPÉTENCES → FOOTER : mise en page reprise du modèle MACK
   (couleurs et typographie de Lima conservées)
═══════════════════════════════════════════════════════════════════ */
:root{
  --mk-ac:var(--blue);--mk-ac2:var(--blue2);--mk-ac3:var(--blue3);
  --mk-bg:#ffffff;--mk-card:var(--gray);--mk-bg3:var(--gray2);
  --mk-tx:var(--navy);--mk-tx2:var(--text2);
  --mk-mut:var(--text3);--mk-mut2:#b5bdd6;
  --mk-bdr:var(--border);--mk-bdr2:var(--border2);
  --mk-r:8px;--mk-r2:14px;--mk-r3:20px;--mk-rbtn:16px;
  --mk-sh:0 8px 30px rgba(59,91,219,.22);--mk-sh2:0 18px 50px rgba(13,27,62,.16);
  --mk-ease:cubic-bezier(.22,1,.36,1);
}
.mk-section,.mk-footer,.mk-scroll-top,.mk-toast,.mk-media-modal,.mk-site-popup,.mk-lightbox{font-family:var(--ff);line-height:1.6;font-weight:500;}
.mk-section{background:var(--mk-bg);color:var(--mk-tx);}
:where(.mk-section,.mk-footer,.mk-scroll-top,.mk-media-modal,.mk-site-popup) svg{display:block;stroke-width:2;stroke:currentColor;fill:none;}
:where(.mk-section,.mk-footer) ul{list-style:none;}
.mk-alt{--mk-bg:var(--gray);--mk-card:#ffffff;--mk-bg3:var(--gray2);}
/* Révélation au défilement (gauche / droite, comme Mack) */
.reveal-l{opacity:0;transform:translateX(-40px);transition:opacity .7s var(--mk-ease),transform .7s var(--mk-ease);}
.reveal-r{opacity:0;transform:translateX(40px);transition:opacity .7s var(--mk-ease),transform .7s var(--mk-ease);}
.reveal-l.visible,.reveal-r.visible{opacity:1;transform:none;}
@media(max-width:860px){.reveal-l,.reveal-r{transform:translateY(24px);}}

.mk-btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;background:var(--mk-ac);color:var(--mk-tx);font-family:var(--fh);font-size:1rem;letter-spacing:.08em;padding:16px 36px;border-radius:var(--mk-rbtn);border:none;cursor:pointer;transition:background .2s,transform .2s,box-shadow .2s;box-shadow:0 4px 24px rgba(59,91,219,.35);position:relative}
.mk-btn:hover{background:var(--mk-ac2);transform:translateY(-2px);box-shadow:var(--mk-sh)}
.mk-btn svg{width:16px;height:16px;stroke:white;fill:none;flex-shrink:0}
.mk-btn::after,.btn-outline::after{content:'';width:7px;height:7px;border-right:2px solid currentColor;border-top:2px solid currentColor;transform:rotate(45deg);transition:transform .25s ease;flex-shrink:0}
.mk-btn:hover::after,.btn-outline:hover::after{transform:rotate(45deg) translate(3px,-3px)}
.btn-outline{display:inline-flex;align-items:center;justify-content:center;gap:10px;background:transparent;color:var(--mk-tx);font-family:var(--fh);font-size:1rem;letter-spacing:.08em;padding:15px 34px;border-radius:var(--mk-rbtn);border:2px solid rgba(255,255,255,.25);cursor:pointer;transition:.2s;position:relative}
.btn-outline:hover{border-color:var(--mk-ac);color:var(--mk-tx)}
.btn-outline svg{width:16px;height:16px;stroke:currentColor;fill:none;flex-shrink:0}
@media(max-width:540px){.mk-btn,.btn-outline{width:100%;justify-content:center}}
.mk-section{padding:clamp(60px,10vw,120px) 0;position:relative}
.mk-inner{width:100%;margin:0 auto;padding:0 clamp(24px,4vw,72px)}
.mk-sec-label{font-family:var(--fh);font-size:.8rem;letter-spacing:.2em;color:var(--mk-tx);text-transform:uppercase;margin-bottom:14px}
.mk-sec-title{font-family:var(--fh);font-size:clamp(2.8rem,5vw,4.2rem);line-height:.9;color:var(--mk-tx);margin-bottom:clamp(16px,3vw,28px)}
.mk-sec-title span{color:var(--mk-tx)}
.mk-sec-sub{font-size:.95rem;color:var(--mk-tx);line-height:1.7;max-width:560px}
.mk-divider{width:48px;height:3px;background:var(--mk-ac);margin:20px 0;border-radius:2px}
.mk-skills-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px 24px}
.mk-skill-item{display:flex;flex-direction:column;gap:6px}
.mk-skill-label{display:flex;justify-content:space-between;align-items:center}
.mk-skill-name{font-size:.78rem;font-weight:600;color:var(--mk-tx);letter-spacing:.03em;text-transform:uppercase}
.mk-skill-pct{font-size:.68rem;font-weight:700;color:var(--mk-tx);font-family:var(--fh)}
.mk-skill-bar{height:3px;background:rgba(255,255,255,.08);border-radius:2px;overflow:hidden}
.mk-skill-fill{height:100%;background:var(--mk-ac);border-radius:2px;width:0;transition:width 1.2s cubic-bezier(.4,0,.2,1)}
/* Langues parlées */
.mk-langs-wrap{margin-top:0}
.mk-langs-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:16px;max-width:900px;margin:0 auto}
.mk-lang-card{
  background:var(--mk-card);border:2px solid var(--mk-ac);border-radius:var(--mk-r2);
  padding:22px 20px;display:flex;align-items:center;gap:16px;transition:.25s;
}
.mk-lang-card:hover{background:rgba(59,91,219,.05);transform:translateY(-3px);}
.mk-lang-avatar{
  width:52px;height:52px;border-radius:50%;flex-shrink:0;
  display:flex;align-items:center;justify-content:center;
  background:var(--mk-ac);color:var(--mk-tx);
  font-family:var(--fh);font-weight:700;font-size:1.05rem;letter-spacing:.02em;
}
.mk-lang-info{display:flex;flex-direction:column;gap:6px;min-width:0}
.mk-lang-name{font-size:.92rem;font-weight:700;color:var(--mk-tx);letter-spacing:.03em;text-transform:uppercase}
.mk-lang-dots{display:flex;gap:5px}
.mk-lang-dot{width:8px;height:8px;border-radius:50%;background:rgba(255,255,255,.12);flex-shrink:0}
.mk-lang-dot.filled{background:var(--mk-ac)}
.mk-lang-lvl{font-size:.68rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--mk-tx)}
.mk-services{background:var(--mk-bg)}
.mk-services-header{display:flex;align-items:flex-end;justify-content:space-between;gap:24px;margin-bottom:clamp(36px,6vw,60px);flex-wrap:wrap}
.mk-svc-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:2px;background:var(--mk-ac);border:2px solid var(--mk-ac);border-radius:var(--mk-r2);overflow:hidden}
.mk-svc-card{background:var(--mk-bg);padding:clamp(24px,4vw,40px) clamp(20px,3vw,32px);position:relative;overflow:hidden;cursor:default;transition:background .25s}
.mk-svc-card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:var(--mk-ac);transform:scaleX(0);transform-origin:left;transition:transform .35s var(--mk-ease)}
.mk-svc-card:hover{background:var(--mk-card)}
.mk-svc-card:hover::before{transform:scaleX(1)}
.mk-svc-num{font-family:var(--fh);font-size:4rem;color:var(--mk-ac);line-height:1;position:absolute;top:16px;right:20px;transition:color .25s;opacity:.9}
.mk-svc-card:hover .mk-svc-num{color:var(--mk-tx);opacity:1}
.mk-svc-icon{width:44px;height:44px;border-radius:var(--mk-r);background:rgba(59,91,219,.1);border:1px solid var(--mk-bdr2);display:flex;align-items:center;justify-content:center;margin-bottom:20px}
.mk-svc-icon svg{width:20px;height:20px;stroke:var(--mk-ac)}
.mk-svc-img{width:100%;height:140px;border-radius:var(--mk-r);overflow:hidden;margin-bottom:20px;border:1px solid var(--mk-bdr2)}
.mk-svc-img img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .35s var(--mk-ease)}
.mk-svc-card:hover .mk-svc-img img{transform:scale(1.06)}
.mk-svc-name{font-family:var(--fh);font-size:1.3rem;letter-spacing:.02em;color:var(--mk-tx);margin-bottom:10px;line-height:1.2}
.mk-svc-desc{font-size:.9rem;color:var(--mk-tx);line-height:1.7}
.mk-svc-price{display:inline-block;margin-top:16px;font-family:var(--fh);font-size:.85rem;letter-spacing:.06em;color:var(--mk-tx);border:1px solid var(--mk-bdr2);border-radius:3px;padding:5px 12px}
@media(max-width:860px){.mk-svc-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:540px){.mk-svc-grid{grid-template-columns:1fr;background:transparent;border:none;gap:12px;}.mk-svc-card{border:2px solid var(--mk-ac);border-radius:var(--mk-r2)}}

/* FORMATIONS PROPOSÉES */
.mk-fp-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}
.mk-fp-card{background:var(--mk-card);border:2px solid var(--mk-ac);border-radius:var(--mk-r2);overflow:hidden;transition:.25s,transform .25s}
.mk-fp-card:hover{border-color:var(--mk-ac);transform:translateY(-4px)}
.mk-fp-img{aspect-ratio:16/10;overflow:hidden;position:relative;background:var(--mk-bg3);display:flex;align-items:center;justify-content:center}
.mk-fp-img img{width:100%;height:100%;object-fit:cover}
.mk-fp-badge{position:absolute;top:12px;right:12px;background:var(--mk-tx);color:var(--mk-bg);font-family:var(--fh);font-size:.8rem;letter-spacing:.04em;padding:4px 12px;border-radius:3px}
.mk-fp-body{padding:22px 24px}
.mk-fp-title{font-family:var(--fh);font-size:1.2rem;letter-spacing:.01em;color:var(--mk-tx);margin-bottom:8px}
.mk-fp-desc{font-size:.88rem;color:var(--mk-tx);line-height:1.55;margin-bottom:16px;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.mk-fp-footer{display:flex;align-items:center;justify-content:space-between;gap:10px}
.mk-fp-price{font-family:var(--fh);font-size:.95rem;color:var(--mk-tx)}
.mk-fp-btn{display:inline-flex;align-items:center;gap:6px;font-size:.68rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--mk-ac);border:1.5px solid var(--mk-ac);border-radius:var(--mk-rbtn);padding:8px 16px;transition:.2s;white-space:nowrap}
.mk-fp-btn:hover{background:var(--mk-ac);color:var(--mk-tx);}
@media(max-width:860px){.mk-fp-grid{grid-template-columns:1fr 1fr}}
@media(max-width:540px){.mk-fp-grid{grid-template-columns:1fr}}
.mk-why{background:var(--mk-bg);overflow:hidden}
.mk-why::before{content:'WHY';position:absolute;font-family:var(--fh);font-size:18rem;color:rgba(255,255,255,.015);top:50%;left:50%;transform:translate(-50%,-50%);pointer-events:none;white-space:nowrap;letter-spacing:.05em}
.mk-why-header{text-align:center;margin-bottom:clamp(40px,6vw,64px)}
.mk-why-header .mk-sec-sub{margin:0 auto}
.mk-why-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:16px;position:relative;z-index:1}
.mk-why-card{background:var(--mk-bg);border:2px solid var(--mk-ac);border-radius:var(--mk-r2);padding:clamp(22px,3vw,36px);display:flex;gap:20px;align-items:flex-start;transition:.25s}
.mk-why-card:hover{border-color:var(--mk-ac);background:rgba(59,91,219,.04)}
.mk-why-num{font-family:var(--fh);font-size:3rem;line-height:1;color:var(--mk-ac);flex-shrink:0;width:52px;transition:.25s}
.mk-why-card:hover .mk-why-num{color:var(--mk-tx);}
.mk-why-body{}
.mk-why-icon{width:38px;height:38px;border-radius:var(--mk-r);background:rgba(59,91,219,.1);border:1px solid var(--mk-bdr2);display:flex;align-items:center;justify-content:center;margin-bottom:14px}
.mk-why-icon svg{width:17px;height:17px;stroke:var(--mk-ac)}
.mk-why-title{font-family:var(--fh);font-size:1.15rem;letter-spacing:.02em;color:var(--mk-tx);margin-bottom:8px}
.mk-why-desc{font-size:.9rem;color:var(--mk-tx);line-height:1.7}
@media(max-width:640px){.mk-why-grid{grid-template-columns:1fr}}
.mk-projects{background:var(--mk-bg)}
.mk-proj-header{display:flex;align-items:flex-end;justify-content:space-between;gap:24px;margin-bottom:clamp(36px,6vw,60px);flex-wrap:wrap}

/* ── PROJETS : cartes empilées façon Lima, avec bordure rouge sur chaque bloc ── */
.mk-stack-wrap{position:relative;}
.mk-stack-outer{height:105vh;position:relative;}
.mk-stack-outer:last-child{height:100vh;}
.mk-stack-item{
  position:sticky;top:14px;height:calc(92vh - 14px);min-height:520px;
  background:var(--mk-card);
  display:flex;flex-direction:row;align-items:stretch;
  margin:0 clamp(10px,2.5vw,48px);
  border-radius:var(--mk-r3);
  border:2px solid var(--mk-ac);
  box-shadow:var(--mk-sh2);
  overflow:hidden;
}
.mk-stack-media-col{flex:0 0 44%;display:flex;align-items:stretch;padding:24px;}
.mk-stack-info-col{flex:1;min-width:0;display:flex;flex-direction:column;justify-content:flex-start;overflow:hidden;}
.mk-stack-title-bar{
  display:flex;align-items:center;gap:14px;flex-wrap:wrap;row-gap:4px;
  padding:16px clamp(16px,5vw,48px);flex-shrink:0;
  background:var(--mk-bg3);
  border:2px solid var(--mk-ac);
}
.mk-stack-num{font-family:var(--fh);font-weight:700;font-size:1.2rem;color:var(--mk-ac);flex-shrink:0;}
.mk-stack-title-text{font-family:var(--fh);font-weight:700;font-size:clamp(1.25rem,2.6vw,1.9rem);color:var(--mk-tx);letter-spacing:.01em;min-width:0;flex:1;overflow-wrap:break-word;word-break:break-word;}
.mk-stack-tag{margin-left:auto;font-size:.62rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--mk-tx);border:1px solid var(--mk-bdr2);border-radius:2px;padding:3px 8px;flex-shrink:0;}
.mk-stack-body{padding:16px clamp(16px,5vw,48px) 20px;overflow-y:auto;flex:1;min-height:0;display:flex;flex-direction:column;}
.mk-stack-mosaic{
  display:grid;gap:8px;
  position:relative;width:100%;height:100%;
  border:2px solid var(--mk-ac);border-radius:var(--mk-r2);padding:8px;box-sizing:border-box;
}
.mk-stack-mosaic-item{position:relative;border-radius:var(--mk-r);overflow:hidden;background:var(--mk-bg3);}
.mk-stack-mosaic-item img{width:100%;height:100%;object-fit:cover;display:block;}
.mk-stack-mosaic-ph{display:flex;align-items:center;justify-content:center;}
.mk-stack-mosaic-ph svg{width:40px;height:40px;stroke:var(--mk-mut2);}
/* Vidéo affichée directement dans la carte projet (priorité vidéo) */
.mk-stack-mosaic.mk-stack-vid{display:block;}
.mk-vid-box{position:relative;width:100%;height:100%;border-radius:var(--mk-r);overflow:hidden;background:#000;}
.mk-vid-box iframe,.mk-vid-box video{position:absolute;inset:0;width:100%;height:100%;border:none;background:#000;display:block;}
.mk-vid-box video{object-fit:contain;}
.mk-vid-facade{position:absolute;inset:0;width:100%;height:100%;border:none;padding:0;cursor:pointer;background:#111 center/cover no-repeat;display:flex;align-items:center;justify-content:center;}
.mk-vid-facade::after{content:'';position:absolute;inset:0;background:linear-gradient(180deg,rgba(0,0,0,.05),rgba(0,0,0,.4));transition:background .3s;}
.mk-vid-facade:hover::after{background:linear-gradient(180deg,rgba(0,0,0,0),rgba(0,0,0,.2));}
.mk-vid-play{position:relative;z-index:1;width:66px;height:66px;border-radius:50%;background:var(--mk-ac);display:flex;align-items:center;justify-content:center;box-shadow:0 8px 28px rgba(0,0,0,.5);transition:transform .25s;}
.mk-vid-play svg{margin-left:3px;}
.mk-vid-facade.fit-contain{background-size:contain;background-color:#000;}
.mk-vid-facade.no-thumb{background-image:linear-gradient(135deg,var(--mk-bg3),#000);}
.mk-vid-plat{position:absolute;z-index:1;left:12px;bottom:12px;font-size:.7rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#fff;background:rgba(0,0,0,.5);padding:5px 12px;border-radius:50px;}
.mk-vid-fallback{padding:36px 28px;text-align:center;color:#fff;display:flex;flex-direction:column;align-items:center;gap:16px;background:#111;border-radius:8px;max-width:92vw;}
.mk-vid-fallback p{margin:0;font-size:.9rem;opacity:.8;line-height:1.6;}
.mk-vid-fallback a{display:inline-flex;padding:10px 20px;border-radius:50px;background:var(--mk-ac);color:#fff;font-weight:700;font-size:.82rem;text-decoration:none;}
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
  color:var(--mk-tx);background:var(--mk-bg3);border:1px solid var(--mk-bdr);border-radius:50px;
  padding:9px 16px;cursor:pointer;font-family:var(--ff);text-decoration:none;transition:.2s;flex-shrink:0;white-space:nowrap;
}
.mk-stack-btn:hover{border-color:var(--mk-ac);color:var(--mk-ac);}
.mk-stack-btn svg{width:14px;height:14px;flex-shrink:0;}
.mk-stack-desc{
  font-size:.85rem;color:var(--mk-tx);line-height:1.7;
  border:2px solid var(--mk-ac);border-radius:var(--mk-r);padding:10px 12px;box-sizing:border-box;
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
  background:rgba(255,255,255,.08);border:1px solid var(--mk-bdr);color:var(--mk-tx);
  display:flex;align-items:center;justify-content:center;cursor:pointer;transition:.2s;
}
.mk-media-close:hover{background:var(--mk-ac);border-color:var(--mk-ac)}
.mk-media-nav{
  position:absolute;top:50%;transform:translateY(-50%);width:48px;height:48px;border-radius:50%;
  background:rgba(255,255,255,.08);border:1px solid var(--mk-bdr);color:var(--mk-tx);
  display:flex;align-items:center;justify-content:center;cursor:pointer;transition:.2s;
}
.mk-media-nav:hover{background:var(--mk-ac);border-color:var(--mk-ac)}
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
  background:var(--mk-card);border:1px solid var(--mk-bdr);border-radius:var(--mk-r2);
  display:flex;flex-direction:column;overflow:hidden;box-shadow:0 32px 80px rgba(0,0,0,.7);
  width:100%;max-width:1080px;height:calc(100svh - 80px);
}
.mk-site-popup-topbar{display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid var(--mk-bdr);flex-shrink:0;gap:10px}
.mk-site-popup-title{font-family:var(--fh);font-size:.95rem;font-weight:700;color:var(--mk-tx);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mk-site-popup-actions{display:flex;gap:8px;align-items:center;flex-shrink:0}
.mk-site-popup-newtab,.mk-site-popup-close{
  width:32px;height:32px;border-radius:50%;background:rgba(255,255,255,.08);border:1px solid var(--mk-bdr);
  color:var(--mk-tx);display:flex;align-items:center;justify-content:center;cursor:pointer;transition:.2s;
}
.mk-site-popup-newtab svg,.mk-site-popup-close svg{width:14px;height:14px}
.mk-site-popup-close{font-size:.85rem}
.mk-site-popup-close:hover,.mk-site-popup-newtab:hover{background:var(--mk-ac);border-color:var(--mk-ac)}
.mk-site-iframe{width:100%;flex:1;border:none;background:var(--mk-tx);min-height:0;display:block}
.mk-parcours{background:var(--mk-bg)}
.mk-parcours-cols{display:grid;grid-template-columns:1fr 1fr;gap:56px}
.mk-parcours-col-title{font-family:var(--fh);font-size:1.3rem;letter-spacing:.03em;color:var(--mk-tx);margin-bottom:28px;padding-bottom:14px;border-bottom:1px solid var(--mk-bdr);display:flex;align-items:center;gap:10px}
.mk-parcours-col-title::before{content:'';width:8px;height:8px;border-radius:50%;background:var(--mk-ac);flex-shrink:0}
@media(max-width:768px){.mk-parcours-cols{grid-template-columns:1fr;gap:44px}}
.mk-timeline{position:relative;padding-left:28px}
.mk-timeline::before{content:'';position:absolute;left:6px;top:0;bottom:0;width:1px;background:linear-gradient(to bottom,var(--mk-ac),transparent)}
.mk-tl-item{position:relative;margin-bottom:36px}
.mk-tl-dot{position:absolute;left:-28px;top:6px;width:13px;height:13px;border-radius:50%;background:var(--mk-ac);box-shadow:0 0 0 3px rgba(59,91,219,.15)}
.mk-tl-period{font-size:.68rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--mk-tx);margin-bottom:6px}
.mk-tl-title{font-family:var(--fh);font-size:1.3rem;letter-spacing:.02em;color:var(--mk-tx);margin-bottom:4px}
.mk-tl-org{font-size:.82rem;font-weight:600;color:var(--mk-tx);margin-bottom:10px}
.mk-tl-desc{font-size:.92rem;color:var(--mk-tx);line-height:1.7}
.mk-tl-media{margin-top:12px;display:inline-block;border-radius:10px;overflow:hidden;border:1px solid rgba(255,255,255,.15);box-shadow:0 6px 18px rgba(0,0,0,.25);cursor:pointer}
.mk-lightbox{position:fixed;inset:0;z-index:9999;background:rgba(10,10,10,.9);display:none;align-items:center;justify-content:center;padding:32px;backdrop-filter:blur(3px)}
.mk-lightbox.open{display:flex}
.mk-lightbox img{max-width:min(90vw,900px);max-height:88vh;border-radius:12px;box-shadow:0 30px 80px rgba(0,0,0,.5)}
.mk-lightbox-close{position:absolute;top:22px;right:28px;width:42px;height:42px;border-radius:50%;background:rgba(255,255,255,.1);border:1.5px solid rgba(255,255,255,.25);color:#fff;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:1.3rem;transition:.2s}
.mk-lightbox-close:hover{background:rgba(255,255,255,.2)}
.mk-tl-media img{display:block;width:150px;height:100px;object-fit:cover;transition:transform .35s ease}
.mk-tl-media:hover img{transform:scale(1.06)}
.mk-tl-media-ph{margin-top:12px;width:150px;height:100px;display:flex;align-items:center;justify-content:center;border-radius:10px;border:1px dashed var(--mk-bdr2);background:var(--mk-card);}
.mk-tl-media-ph svg{width:28px;height:28px;stroke:var(--mk-mut2);}
.mk-testi{background:var(--mk-bg);overflow:hidden}
.mk-testi::after{content:'';position:absolute;inset:0;background:repeating-linear-gradient(45deg,transparent,transparent 40px,rgba(59,91,219,.012) 40px,rgba(59,91,219,.012) 41px);pointer-events:none}
.mk-testi-header{text-align:center;margin-bottom:clamp(36px,6vw,60px)}
.mk-testi-header .mk-sec-sub{margin:0 auto}
.mk-testi-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;position:relative;z-index:1}
.mk-testi-card{background:var(--mk-card);border:2px solid var(--mk-ac);border-radius:var(--mk-r2);padding:clamp(20px,3vw,32px);display:flex;flex-direction:column;transition:.25s;position:relative;overflow:hidden}
.mk-testi-card::before{content:'';position:absolute;top:0;left:0;width:100%;height:2px;background:linear-gradient(90deg,transparent,var(--mk-ac),transparent);transform:scaleX(0);transition:.35s var(--mk-ease)}
.mk-testi-card:hover{border-color:rgba(59,91,219,.25);transform:translateY(-4px);box-shadow:0 16px 40px rgba(0,0,0,.5)}
.mk-testi-card:hover::before{transform:scaleX(1)}
.mk-testi-stars{display:flex;gap:3px;margin-bottom:16px}
.mk-testi-star{width:13px;height:13px;fill:#f59e0b}
.mk-testi-quote{font-family:Georgia,serif;font-size:2.8rem;line-height:.8;color:rgba(59,91,219,.25);margin-bottom:8px}
.mk-testi-media{position:relative;width:100%;aspect-ratio:16/10;border-radius:6px;overflow:hidden;margin-bottom:14px;cursor:pointer;background:var(--mk-bg3);}
.mk-testi-media img{width:100%;height:100%;object-fit:cover;display:block;}
.mk-testi-media-ph{width:100%;height:100%;background:linear-gradient(135deg,rgba(59,91,219,.15),var(--mk-bg3));}
.mk-testi-play{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.4);color:var(--mk-tx);transition:background .2s;}
.mk-testi-media:hover .mk-testi-play{background:rgba(59,91,219,.55);}
.mk-testi-text{font-size:.94rem;color:var(--mk-tx);line-height:1.8;font-style:italic;flex:1;margin-bottom:20px}
.mk-testi-author{display:flex;align-items:center;gap:12px;padding-top:16px;border-top:1px solid var(--mk-bdr)}
.mk-testi-avatar{width:42px;height:42px;border-radius:50%;overflow:hidden;flex-shrink:0;background:var(--mk-ac);display:flex;align-items:center;justify-content:center;font-family:var(--fh);font-size:.95rem;color:var(--mk-tx)}
.mk-testi-avatar img{width:100%;height:100%;object-fit:cover}
.mk-testi-name{font-size:.85rem;font-weight:700;color:var(--mk-tx)}
.mk-testi-role{font-size:.68rem;color:var(--mk-tx);margin-top:2px}
@media(max-width:860px){.mk-testi-grid{grid-template-columns:1fr 1fr}}
@media(max-width:540px){.mk-testi-grid{grid-template-columns:1fr;gap:12px}}
.mk-faq{background:var(--mk-bg)}
.mk-faq-inner{display:grid;grid-template-columns:1fr 1.6fr;gap:clamp(40px,8vw,100px);align-items:start}
.mk-faq-side{}
.mk-faq-side-title{font-family:var(--fh);font-size:clamp(2.8rem,5vw,4.5rem);line-height:.9;color:var(--mk-tx);margin-bottom:24px}
.mk-faq-side-title span{color:var(--mk-tx);display:block}
.mk-faq-side-sub{font-size:.88rem;color:var(--mk-tx);line-height:1.75;margin-bottom:32px}
.mk-faq-contact-pill{display:inline-flex;align-items:center;gap:10px;background:var(--mk-ac);border-radius:var(--mk-rbtn);padding:14px 22px;font-family:var(--fh);font-size:.9rem;letter-spacing:.06em;color:var(--mk-tx);transition:.2s}
.mk-faq-contact-pill:hover{background:var(--mk-ac2)}
.mk-faq-contact-pill svg{width:16px;height:16px;stroke:white;fill:none}
.mk-faq-list{display:flex;flex-direction:column;gap:0;border:2px solid var(--mk-ac);border-radius:var(--mk-r2);overflow:hidden}
.mk-faq-item{border-bottom:1px solid var(--mk-bdr2);cursor:pointer;transition:background .2s}
.mk-faq-item:last-child{border-bottom:none}
.mk-faq-item:hover{background:rgba(59,91,219,.04)}
.mk-faq-item.open{background:rgba(59,91,219,.06)}
.mk-faq-q{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:20px 22px;font-size:.9rem;font-weight:700;color:var(--mk-tx);line-height:1.4}
.mk-faq-icon{width:30px;height:30px;border-radius:50%;background:rgba(255,255,255,.06);border:1px solid var(--mk-bdr);display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:transform .3s var(--mk-ease),background .2s,border-color .2s}
.mk-faq-icon svg{width:14px;height:14px;stroke:var(--mk-tx)}
.mk-faq-item.open .mk-faq-icon{transform:rotate(45deg);background:var(--mk-ac);border-color:var(--mk-ac)}
.mk-faq-a{font-size:.83rem;color:var(--mk-tx);line-height:1.75;padding:0 22px 20px;display:none}
.mk-faq-item.open .mk-faq-a{display:block}
@media(max-width:768px){.mk-faq-inner{grid-template-columns:1fr;gap:40px}}
.mk-contact{background:var(--mk-bg);position:relative;overflow:hidden}
.mk-contact::before{content:'';position:absolute;top:-300px;right:-300px;width:700px;height:700px;border-radius:50%;background:radial-gradient(circle,rgba(59,91,219,.07) 0%,transparent 65%);pointer-events:none}
.mk-contact-inner{display:grid;grid-template-columns:1fr 1.3fr;gap:clamp(40px,8vw,100px);align-items:start;position:relative;z-index:1}
.mk-contact-info{}
.mk-contact-info-title{font-family:var(--fh);font-size:clamp(2.8rem,5vw,4.2rem);line-height:.9;color:var(--mk-tx);margin-bottom:24px}
.mk-contact-info-title span{color:var(--mk-tx);display:block}
.mk-contact-info-sub{font-size:.88rem;color:var(--mk-tx);line-height:1.75;margin-bottom:40px}
.mk-contact-items{display:flex;flex-direction:column;gap:0}
.mk-contact-item{display:flex;align-items:center;gap:14px;padding:16px 0;border-bottom:1px solid var(--mk-bdr)}
.mk-contact-item:first-child{border-top:1px solid var(--mk-bdr)}
.mk-contact-item-icon{width:40px;height:40px;border-radius:var(--mk-r);background:rgba(59,91,219,.1);border:1px solid var(--mk-bdr2);display:flex;align-items:center;justify-content:center;flex-shrink:0}
.mk-contact-item-icon svg{width:17px;height:17px;stroke:var(--mk-ac)}
.mk-contact-item-label{font-size:.65rem;text-transform:uppercase;letter-spacing:.1em;color:var(--mk-tx);margin-bottom:3px}
.mk-contact-item-val{font-size:.88rem;font-weight:600;color:var(--mk-tx)}
.mk-contact-socials{display:flex;gap:10px;margin-top:32px}
.mk-contact-social{width:40px;height:40px;border-radius:var(--mk-r);background:var(--mk-card);border:1px solid var(--mk-bdr);display:flex;align-items:center;justify-content:center;color:var(--mk-tx);transition:.2s}
.mk-contact-social:hover{border-color:var(--mk-ac);color:var(--mk-tx)}
.mk-contact-social svg{width:16px;height:16px}
/* Form */
.mk-form-wrap{background:var(--mk-card);border:2px solid var(--mk-ac);border-radius:var(--mk-r2);padding:clamp(24px,4vw,44px)}
.mk-form-title{font-family:var(--fh);font-size:1.6rem;letter-spacing:.04em;color:var(--mk-tx);margin-bottom:8px}
.mk-form-sub{font-size:.8rem;color:var(--mk-tx);margin-bottom:28px}
.mk-field{margin-bottom:18px}
.mk-field label{display:block;font-size:.7rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--mk-tx);margin-bottom:8px}
.mk-field input,.mk-field textarea,.mk-field select{width:100%;background:var(--mk-bg);border:1px solid var(--mk-bdr2);border-radius:var(--mk-r);padding:13px 16px;font-family:var(--ff);font-size:.9rem;color:var(--mk-tx);outline:none;transition:.2s;-webkit-appearance:none}
.mk-field input:focus,.mk-field textarea:focus,.mk-field select:focus{border-color:var(--mk-ac);box-shadow:0 0 0 3px rgba(59,91,219,.12)}
.mk-field textarea{resize:vertical;min-height:120px}
.mk-field select option{background:var(--mk-card)}
.mk-form-row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.mk-form-alert{display:none;border-radius:var(--mk-r);padding:12px 16px;font-size:.83rem;margin-bottom:18px}
.mk-form-submit{width:100%}
@media(max-width:860px){.mk-contact-inner{grid-template-columns:1fr;gap:40px}}
@media(max-width:480px){.mk-form-row{grid-template-columns:1fr}}
.mk-footer{background:var(--mk-bg);border-top:1px solid var(--mk-bdr)}
.mk-footer-cta{background:radial-gradient(ellipse 75% 120% at 50% 0%, rgba(59,91,219,.22), transparent 65%), var(--mk-card);padding:clamp(36px,6vw,60px) 0;text-align:center;position:relative;overflow:hidden;border-top:1px solid var(--mk-bdr2)}
.mk-footer-cta::before{content:'';position:absolute;inset:0;background-image:url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");opacity:.06;background-size:200px}
.mk-footer-cta-title{font-family:var(--fh);font-size:clamp(2.4rem,5vw,4rem);color:var(--mk-tx);line-height:.95;margin-bottom:20px;position:relative}
.mk-footer-cta-sub{font-size:.9rem;color:var(--mk-tx);margin-bottom:28px;position:relative}
.mk-footer-main{padding:clamp(40px,6vw,60px) 0 0}
.mk-footer-grid{display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:40px;margin-bottom:40px}
.mk-footer-brand .mk-logo{font-size:2rem;margin-bottom:14px;display:block}
.mk-footer-brand-bio{font-size:.88rem;color:var(--mk-tx);line-height:1.7;margin-bottom:20px}
.mk-footer-brand-socials{display:flex;gap:8px}
.mk-footer-brand-social{width:34px;height:34px;border-radius:var(--mk-r);background:var(--mk-bg3);border:1px solid var(--mk-bdr);display:flex;align-items:center;justify-content:center;color:var(--mk-tx);transition:.2s}
.mk-footer-brand-social:hover{border-color:var(--mk-ac);color:var(--mk-tx)}
.mk-footer-brand-social svg{width:14px;height:14px}
.mk-footer-col-title{font-family:var(--fh);font-size:.75rem;letter-spacing:.16em;text-transform:uppercase;color:var(--mk-tx);margin-bottom:18px;padding-bottom:10px;border-bottom:1px solid var(--mk-bdr)}
.mk-footer-links{display:flex;flex-direction:column;gap:10px}
.mk-footer-links a{font-size:.78rem;color:var(--mk-tx);transition:color .2s}
.mk-footer-links a:hover{color:var(--mk-tx)}
.mk-footer-contact-item{display:flex;align-items:flex-start;gap:10px;margin-bottom:12px;font-size:.78rem;color:var(--mk-tx)}
.mk-footer-contact-item svg{width:13px;height:13px;flex-shrink:0;margin-top:2px;stroke:var(--mk-ac)}
.mk-footer-bottom{border-top:1px solid var(--mk-bdr);padding:20px 0;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
.mk-footer-copy{font-size:.72rem;color:var(--mk-tx)}
.mk-footer-copy span{color:var(--mk-tx)}
.mk-footer-powered-link{font-family:var(--fh);font-style:italic;font-size:1rem;font-weight:700;color:var(--mk-ac);letter-spacing:.02em;text-decoration:none;transition:color .2s}
.mk-footer-powered-link:hover{color:var(--mk-tx);text-decoration:underline;text-underline-offset:3px}
@media(max-width:860px){.mk-footer-grid{grid-template-columns:1fr 1fr}}
@media(max-width:480px){
  .mk-footer-grid{grid-template-columns:repeat(3,1fr);gap:20px 14px}
  .mk-footer-brand{grid-column:1/-1;margin-bottom:8px}
  .mk-footer-nav-contact{display:grid;grid-template-columns:1fr 1fr;gap:20px}
  .mk-footer-bottom{flex-direction:column;text-align:center}
  .mk-footer-links a,.mk-footer-contact-item{font-size:.7rem}
  .mk-footer-col-title{font-size:.72rem}
}
.mk-stripe{height:3px;background:linear-gradient(90deg,transparent,var(--mk-ac),transparent);opacity:.5}

/* ═══════════════════════════════════════════════
   SCROLL TO TOP
═══════════════════════════════════════════════ */
.mk-scroll-top{position:fixed;bottom:28px;right:28px;width:44px;height:44px;background:var(--mk-ac);border-radius:var(--mk-r);display:flex;align-items:center;justify-content:center;cursor:pointer;opacity:0;transform:translateY(12px);transition:.3s;z-index:900;border:none}
.mk-scroll-top.visible{opacity:1;transform:none}
.mk-scroll-top svg{width:18px;height:18px;stroke:white;fill:none}

/* ═══════════════════════════════════════════════
   COOKIE / TOAST
═══════════════════════════════════════════════ */
.mk-toast{position:fixed;bottom:28px;left:50%;transform:translateX(-50%) translateY(20px);background:var(--mk-card);border:1px solid var(--mk-bdr);border-radius:var(--mk-r);padding:12px 20px;font-size:.82rem;color:var(--mk-tx);white-space:nowrap;opacity:0;transition:.4s;z-index:2000;pointer-events:none}
.mk-toast.show{opacity:1;transform:translateX(-50%) translateY(0)}

/* ── Ajustements couleurs Lima (le reste est identique à Mack) ── */
.mk-btn{color:#fff;}
.mk-faq-contact-pill,.mk-testi-avatar{color:#fff;}
.mk-why-title,.mk-svc-name,.mk-fp-title,.mk-tl-title,.mk-parcours-col-title,.mk-form-title,.mk-footer-col-title{font-weight:700;}
.mk-footer-brand .mk-logo{text-transform:uppercase;}
.mk-sec-title{font-weight:700;letter-spacing:-.02em;line-height:1.02;}
.mk-sec-title span{color:var(--mk-ac);}
.mk-sec-label{font-weight:700;color:var(--mk-ac);}
.mk-faq-side-title,.mk-contact-info-title,.mk-footer-cta-title{font-weight:700;letter-spacing:-.02em;line-height:1.02;}
.mk-faq-side-title span,.mk-contact-info-title span{color:var(--mk-ac);}
.mk-sec-sub,.mk-svc-desc,.mk-why-desc,.mk-fp-desc,.mk-tl-desc,.mk-tl-org,.mk-stack-desc,.mk-testi-text,.mk-testi-role,
.mk-faq-a,.mk-faq-side-sub,.mk-contact-info-sub,.mk-form-sub,.mk-contact-item-label,.mk-footer-copy,.mk-tl-period{color:var(--mk-tx2);}
.mk-tl-period{color:var(--mk-ac);}
.mk-lang-avatar{color:#fff;}
.mk-fp-badge{background:var(--navy);color:#fff;}
.mk-faq-item.open .mk-faq-icon svg{stroke:#fff;}
.mk-stack-num{color:var(--mk-ac);}
.mk-stack-title-bar{background:var(--mk-bg3);}
.mk-stack-mosaic-item{background:var(--mk-bg3);}
.mk-stack-mosaic-ph svg{stroke:var(--mk-mut2);}
.mk-stack-item{box-shadow:var(--mk-sh2);}
/* La barre de navigation Lima est fixe (64px) : les cartes projets s'empilent juste dessous */
.mk-testi-play{color:#fff;}
.mk-field input,.mk-field textarea{background:#fff;color:var(--mk-tx);}
.mk-field input::placeholder,.mk-field textarea::placeholder{color:var(--mk-mut);}
.mk-field input:focus,.mk-field textarea:focus{box-shadow:0 0 0 3px rgba(59,91,219,.14);}
.mk-testi::after{display:none;}
.mk-why::before{color:rgba(59,91,219,.04);}
.mk-fp-btn{color:var(--mk-ac);}
.mk-fp-btn:hover{color:#fff;}
.mk-form-sub{margin-bottom:24px;}
.mk-logo{font-family:var(--fh);font-weight:700;font-size:1.6rem;letter-spacing:.02em;color:var(--mk-tx);white-space:nowrap;}
.mk-section[id]{scroll-margin-top:0;}
/* Fenêtres (galerie / site) : fond sombre, boutons clairs */
.mk-media-close,.mk-media-nav{color:#fff;background:rgba(255,255,255,.12);border-color:rgba(255,255,255,.25);}
.mk-media-close:hover,.mk-media-nav:hover{background:var(--blue);border-color:var(--blue);}
.mk-site-popup-newtab,.mk-site-popup-close{color:var(--mk-tx);background:rgba(13,27,62,.06);border-color:var(--mk-bdr);}
.mk-site-popup-close:hover,.mk-site-popup-newtab:hover{background:var(--blue);border-color:var(--blue);color:#fff;}
.mk-site-popup-inner{background:#fff;}
.mk-vid-play svg{stroke:#fff;}
/* Newsletter (fonction Lima conservée, habillage Mack) */
.mk-news{padding:clamp(44px,7vw,80px) 0;}
.mk-news-inner{max-width:760px;margin:0 auto;text-align:center;}
.mk-news-title{font-family:var(--fh);font-size:clamp(1.7rem,3.6vw,2.6rem);font-weight:700;letter-spacing:-.02em;line-height:1.1;color:var(--mk-tx);margin-bottom:22px;}
.mk-news-title span{color:var(--mk-ac);}
.mk-news-form{display:flex;gap:10px;align-items:stretch;background:var(--mk-card);border:2px solid var(--mk-ac);border-radius:var(--mk-r2);padding:10px;}
.mk-news-form input{flex:1;min-width:0;border:none;outline:none;background:transparent;padding:12px 14px;font-family:var(--ff);font-size:.92rem;color:var(--mk-tx);}
.mk-news-form button{flex-shrink:0;border:none;cursor:pointer;background:var(--mk-ac);color:#fff;font-family:var(--fh);font-weight:700;font-size:.9rem;letter-spacing:.04em;padding:12px 26px;border-radius:var(--mk-rbtn);transition:.2s;}
.mk-news-form button:hover{background:var(--mk-ac2);}
.mk-news-form button:disabled{opacity:.6;cursor:default;}
@media(max-width:540px){.mk-news-form{flex-direction:column;}.mk-news-form button{width:100%;}}
/* Pied de page : bloc sombre (marine Lima) */
.mk-footer{--mk-bg:var(--navy);--mk-card:var(--navy2);--mk-bg3:var(--navy3);--mk-tx:#fff;--mk-tx2:rgba(255,255,255,.72);--mk-ac:var(--blue2);--mk-ac2:#6b86ff;--mk-bdr:rgba(255,255,255,.12);--mk-bdr2:rgba(255,255,255,.22);color:#fff;}
.mk-footer-cta{background:radial-gradient(ellipse 75% 120% at 50% 0%,rgba(76,110,245,.38),transparent 65%),var(--navy2);}
.mk-footer-cta-sub,.mk-footer-brand-bio,.mk-footer-links a,.mk-footer-contact-item,.mk-footer-copy{color:rgba(255,255,255,.72);}
.mk-footer-copy span{color:#fff;}
.mk-footer-links a:hover{color:#fff;}
.mk-footer-powered-link{color:#8aa0ff;}
.mk-footer-powered-link:hover{color:#fff;}
.mk-footer .mk-btn{box-shadow:0 8px 28px rgba(0,0,0,.3);}
.mk-footer .mk-logo{color:#fff;}
/* Barre de navigation Lima : bascule en hamburger si les liens ne tiennent pas */
.nav.nav-compact .nav-links{display:none!important;}
.nav.nav-compact .nav-burger{display:flex!important;}
.mnav{overflow-y:auto;}
.mnav a{font-size:clamp(1.5rem,5.2vw,2.4rem);}
@media(max-width:768px){.nav-links{display:none;}.nav-burger{display:flex;}.about-img-mosaic{height:280px;}}
@media(max-width:480px){.hero-stats-row{gap:20px;}.about-stars{gap:14px;}}
/* Projets : sur téléphone les cartes ne s'empilent plus (comme Mack) */
@media(max-width:680px){.mk-stack-item{top:0!important;}}

/* Compétences : cartes, comme les langues parlées */
.mk-skills-wrap{max-width:1000px!important;}
.mk-skills-grid{grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;}
.mk-skill-item{background:var(--mk-card);border:2px solid var(--mk-ac);border-radius:var(--mk-r2);padding:20px 22px;display:flex;align-items:center;transition:.25s;}
.mk-skill-item:hover{background:rgba(59,91,219,.05);transform:translateY(-3px);}
.mk-skill-label{width:100%;}
.mk-skill-name{font-size:.84rem;font-weight:700;line-height:1.5;}
</style>
</head>
<body>
<div id="pbar"></div>

<!-- ═══ NAV ═══ -->
<nav class="nav" id="mainNav">
  <div class="nav-logo">
    <div class="nav-logo-icon">
      <?php if($photoPath): ?><img src="<?= htmlspecialchars($photoPath) ?>" alt="<?= $fullName ?>">
      <?php else: ?><?= $initials ?>
      <?php endif; ?>
    </div>
    <span class="nav-logo-fullname"><?= $fullName ?: htmlspecialchars($portfolio['prenom'] ?? 'Portfolio') ?><span style="color:var(--blue)">.</span></span>
    <span class="nav-logo-lastname"><?= htmlspecialchars($portfolio['nom'] ?? ($portfolio['prenom'] ?? 'Portfolio')) ?><span style="color:var(--blue)">.</span></span>
  </div>
  <div class="nav-links">
    <?php if($bio||!empty($portfolio['competences'])||!empty($portfolio['langues'])): ?><a href="#about">À propos</a><?php endif; ?>
    <?php if(!empty($portfolio['competences'])): ?><a href="#competences">Compétences</a><?php endif; ?>
    <?php if(!empty($portfolio['langues'])): ?><a href="#langues">Langues</a><?php endif; ?>
    <?php if(!empty($portfolio['formations'])||!empty($portfolio['experiences'])): ?><a href="#parcours">Parcours</a><?php endif; ?>
    <?php if(!empty($portfolio['projets'])): ?><a href="#projets">Projets</a><?php endif; ?>
    <?php if(!empty($portfolio['services'])): ?><a href="#services">Services</a><?php endif; ?>
    <?php if(!empty($portfolio['formations_proposees'])): ?><a href="#formations-proposees">Formations</a><?php endif; ?>
    <?php if(!empty($portfolio['temoignages'])): ?><a href="#temoignages">Avis</a><?php endif; ?>
    <?php if(!empty($portfolio['faq'])): ?><a href="#faq">FAQ</a><?php endif; ?>
    <?php if($email||$whatsapp||$phone): ?><a href="#contact" class="nav-cta">Contact</a><?php endif; ?>
  </div>
  <div class="nav-burger" id="burger" onclick="toggleMN()"><span></span><span></span><span></span></div>
</nav>

<!-- ═══ MOBILE NAV ═══ -->
<div class="mnav" id="mnav">
  <div class="mnav-sep"></div>
  <?php if($bio||!empty($portfolio['competences'])||!empty($portfolio['langues'])): ?><a href="#about" onclick="closeMN()">À propos</a><?php endif; ?>
  <?php if(!empty($portfolio['competences'])): ?><a href="#competences" onclick="closeMN()">Compétences</a><?php endif; ?>
  <?php if(!empty($portfolio['langues'])): ?><a href="#langues" onclick="closeMN()">Langues</a><?php endif; ?>
  <?php if(!empty($portfolio['formations'])||!empty($portfolio['experiences'])): ?><a href="#parcours" onclick="closeMN()">Parcours</a><?php endif; ?>
  <?php if(!empty($portfolio['projets'])): ?><a href="#projets" onclick="closeMN()">Projets</a><?php endif; ?>
  <?php if(!empty($portfolio['services'])): ?><a href="#services" onclick="closeMN()">Services</a><?php endif; ?>
  <?php if(!empty($portfolio['formations_proposees'])): ?><a href="#formations-proposees" onclick="closeMN()">Formations</a><?php endif; ?>
  <?php if(!empty($portfolio['temoignages'])): ?><a href="#temoignages" onclick="closeMN()">Avis</a><?php endif; ?>
  <?php if(!empty($portfolio['faq'])): ?><a href="#faq" onclick="closeMN()">FAQ</a><?php endif; ?>
  <?php if($email||$whatsapp||$phone): ?><a href="#contact" onclick="closeMN()">Contact</a><?php endif; ?>
</div>

<!-- ═══════════════════ HERO ═══════════════════ -->
<section class="hero<?= $photoPath ? ' has-photo' : '' ?>" id="hero">
  <?php if($photoPath): ?><div class="hero-desktop-bg" style="background-image:url('<?= htmlspecialchars($photoPath) ?>');"></div><?php endif; ?>
  <?php if($photoPath): ?><div class="hero-mobile-bg" style="background-image:url('<?= htmlspecialchars($photoPath) ?>');"></div><?php endif; ?>
  <div class="hero-bg-dots"></div>
  <div class="hero-glow"></div>
  <div class="hero-glow2"></div>
  <div class="hero-inner">
    <div class="hero-text-col">
      <?php if($titre): ?>
      <div class="hero-label"><span class="hero-label-text"><?= $titre ?></span></div>
      <?php endif; ?>
      <div class="hero-photo-mobile">
        <?php if($photoPath): ?>
        <img src="<?= htmlspecialchars($photoPath) ?>" alt="<?= $fullName ?>">
        <?php else: ?>
        <div class="hero-photo-init"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>
        <?php endif; ?>
      </div>
      <h1 class="hero-name">
        <?= htmlspecialchars($portfolio['nom'] ?? '') ?><br>
        <span class="accent"><?= htmlspecialchars($portfolio['prenom'] ?? '') ?></span>
      </h1>
      <?php if($bio): ?>
      <p class="hero-sub"><?= $bio ?></p>
      <?php endif; ?>
      <div class="hero-btns">
        <?php if(!empty($portfolio['projets'])): ?>
        <a href="#projets" class="btn-primary">Explorer mes projets <svg viewBox="0 0 24 24"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12,5 19,12 12,19"/></svg></a>
        <?php endif; ?>
        <?php if($bio||!empty($portfolio['services'])): ?>
        <a href="#<?= !empty($portfolio['services']) ? 'services' : 'about' ?>" class="btn-outline-white">Voir mes services</a>
        <?php endif; ?>
      </div>
      <?php
      $stats = [];
      if($nbAnnees) $stats[] = ['v'=>'+'.$nbAnnees,'l'=>"Ans d'exp."];
      if($nbClients) $stats[] = ['v'=>'+'.$nbClients,'l'=>'Clients satisfaits'];
      if($nbProjets) $stats[] = ['v'=>'+'.$nbProjets,'l'=>'Projets'];
      if($statCustom) $stats[] = ['v'=>'✓','l'=>$statCustom];
      if($stats): ?>
      <div class="hero-stats-row">
        <?php foreach($stats as $s): ?>
        <div class="hs-item"><div class="hs-val"><?= $s['v'] ?></div><div class="hs-lbl"><?= $s['l'] ?></div></div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
    <div class="hero-photo-col">
      <div class="hero-photo-frame">
        <?php if($photoPath): ?>
        <img src="<?= htmlspecialchars($photoPath) ?>" alt="<?= $fullName ?>">
        <?php else: ?>
        <div class="hero-photo-init"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- ═══════════════════ ABOUT ═══════════════════ -->
<?php if($bio||!empty($portfolio['competences'])||!empty($portfolio['langues'])): ?>
 <section class="section" id="about">
  <span class="bg-tag">ABOUT</span>
  <div class="section-inner">
    <div style="text-align:center;margin-bottom:clamp(20px,3.2vw,38px);">
      <h2 class="sec-title reveal" style="text-align:center;">Découvrez mon <span>Parcours</span> & ma Vision</h2>
    </div>
    <div class="about-grid">
      <!-- Image mosaic -->
      <div class="about-img-mosaic reveal" id="aboutImgMosaic" data-gallery='<?= htmlspecialchars(json_encode($aboutGalleryPool), ENT_QUOTES) ?>'>
        <div class="about-img-a">
          <?php if($photoPath): ?><img src="<?= htmlspecialchars($photoPath) ?>" alt="<?= $fullName ?>">
          <?php else: ?><div class="about-img-placeholder"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div><?php endif; ?>
        </div>
        <div class="about-img-b" id="aboutImgB">
          <?php if(!empty($aboutGalleryPool[0])): ?>
          <img src="<?= htmlspecialchars($aboutGalleryPool[0]) ?>" alt="">
          <?php else: ?><div class="about-img-placeholder" style="font-size:1.5rem;opacity:.15;">✦</div><?php endif; ?>
        </div>
        <div class="about-img-c" id="aboutImgC">
          <?php if(!empty($aboutGalleryPool[1])): ?>
          <img src="<?= htmlspecialchars($aboutGalleryPool[1]) ?>" alt="">
          <?php else: ?><div class="about-img-placeholder" style="font-size:1.5rem;opacity:.15;">✦</div><?php endif; ?>
        </div>
        <div class="about-img-d" id="aboutImgD">
          <?php if(!empty($aboutGalleryPool[2])): ?>
          <img src="<?= htmlspecialchars($aboutGalleryPool[2]) ?>" alt="">
          <?php else: ?><div class="about-img-placeholder" style="font-size:1.5rem;opacity:.15;">✦</div><?php endif; ?>
        </div>
        <div class="hire-badge">
          <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        </div>
      </div>
      <!-- Text -->
      <div class="reveal">
        <?php if($bio): ?><p class="about-bio"><?= nl2br($bio) ?></p><?php endif; ?>
        <?php if($loc): ?><div class="about-loc"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg><?= $loc ?></div><?php endif; ?>
        <?php if($stats): ?>
        <div class="about-stars">
          <?php foreach(array_slice($stats,0,3) as $s): ?>
          <div class="about-star-item"><div class="val"><?= $s['v'] ?></div><div class="lbl"><?= $s['l'] ?></div></div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php if($fullName): ?>
        <div class="about-sig" id="aboutSigTypewriter" data-items="<?= htmlspecialchars(json_encode([strip_tags($fullName)])) ?>"></div>
        <div class="about-sig-title"><?= $titre ?></div>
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
<section class="mk-section mk-langs-section mk-alt" id="langues">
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
          $epo = is_array($exp) ? trim((string)($exp['poste'] ?? '')) : '';
          if(!$et) continue;
        ?>
        <div class="mk-tl-item reveal">
          <div class="mk-tl-dot"></div>
          <?php if($ep): ?><div class="mk-tl-period"><?= htmlspecialchars($ep) ?></div><?php endif; ?>
          <div class="mk-tl-title"><?= htmlspecialchars($et) ?></div>
          <?php if($epo && $epo !== $et): ?><div class="mk-tl-org"><?= htmlspecialchars($epo) ?></div><?php endif; ?>
          <?php if($ed): ?><div class="mk-tl-desc"><?= nl2br(htmlspecialchars($ed)) ?></div><?php endif; ?>
          <?php if($eAttest): ?><div class="mk-tl-org">Attestation : <?= htmlspecialchars($eAttest) ?></div><?php endif; ?>
          <?php if($eAttestImg): ?><div class="mk-tl-media" onclick="mkOpenLightbox('<?= htmlspecialchars($eAttestImg, ENT_QUOTES) ?>')" role="button" tabindex="0"><img src="<?= htmlspecialchars($eAttestImg) ?>" alt="Attestation" loading="lazy"></div>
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
          <?php if($fdipImg): ?><div class="mk-tl-media" onclick="mkOpenLightbox('<?= htmlspecialchars($fdipImg, ENT_QUOTES) ?>')" role="button" tabindex="0"><img src="<?= htmlspecialchars($fdipImg) ?>" alt="Diplôme" loading="lazy"></div>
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
<section class="mk-section mk-why mk-alt" id="why">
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
      $mkTopOffset = 70 + min($i * 54, 5 * 54);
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
<section class="mk-section mk-services mk-alt" id="services">
  <div class="mk-inner">
    <div class="mk-services-header">
      <div class="reveal">
        <div class="mk-sec-label">Ce que je propose</div>
        <h2 class="mk-sec-title">Mes <span>Services</span></h2>
      </div>
      <?php if($email||$phone||$whatsapp): ?>
      <a href="#contact" class="mk-btn reveal">Demander un devis</a>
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
          <img src="<?= htmlspecialchars($fpImg) ?>" alt="<?= htmlspecialchars($fp['titre']) ?>" loading="lazy" onclick="mkOpenLightbox('<?= htmlspecialchars($fpImg, ENT_QUOTES) ?>')" style="cursor:pointer" role="button" tabindex="0">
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
<section class="mk-section mk-testi mk-alt" id="temoignages">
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
        $init  = $nom ? strtoupper($nom[0]) : 'C';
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

<!-- ══════════ NEWSLETTER (fonction Lima conservée) ══════════ -->
<?php if($email||$whatsapp): ?>
<section class="mk-section mk-news mk-alt" id="newsletter">
  <div class="mk-inner">
    <div class="mk-news-inner reveal">
      <div class="mk-sec-label">Newsletter</div>
      <h2 class="mk-news-title">Abonnez-vous pour recevoir <span>mes conseils &amp; offres exclusives</span></h2>
      <div id="newsletterAlert" style="display:none;padding:10px 16px;border-radius:10px;font-size:.83rem;font-weight:600;margin-bottom:14px;text-align:center;"></div>
      <div class="mk-news-form">
        <input type="email" id="newsletterEmailInput" placeholder="Votre adresse e-mail">
        <button type="button" id="newsletterBtn" onclick="subscribeNewsletter('<?= htmlspecialchars($portfolio['slug'] ?? '') ?>')">S'abonner</button>
      </div>
    </div>
  </div>
</section>
<div class="mk-stripe"></div>
<?php endif; ?>

<!-- ══════════ CONTACT FORM ══════════ -->
<?php if($email||$whatsapp||$phone||$facebook||$instagram||$linkedin): ?>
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
        <button class="mk-btn mk-form-submit" id="mkSubmitBtn" onclick="mkSendMessage('<?= htmlspecialchars($slug) ?>')">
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
      <a href="#contact" class="mk-btn" style="box-shadow:0 8px 28px rgba(0,0,0,.3)">
        <svg viewBox="0 0 24 24"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
        Nous Contacter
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
          <span class="mk-logo"><?= trim($heroFirst . ' ' . $heroLast) ?></span>
          <?php if($titre): ?><p style="font-size:.75rem;color:var(--white);font-weight:700;letter-spacing:.1em;text-transform:uppercase;margin-bottom:12px"><?= $titre ?></p><?php endif; ?>
          <p class="mk-footer-brand-bio"><?= mb_substr(strip_tags($bio),0,120) ?><?= mb_strlen($bio)>120?'…':'' ?></p>
          <div class="mk-footer-brand-socials">
            <?php if($facebook): ?><a href="<?= htmlspecialchars($facebook) ?>" target="_blank" class="mk-footer-brand-social"><svg viewBox="0 0 24 24"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg></a><?php endif; ?>
            <?php if($instagram): ?><a href="<?= htmlspecialchars($instagram) ?>" target="_blank" class="mk-footer-brand-social"><svg viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a><?php endif; ?>
            <?php if($linkedin): ?><a href="<?= htmlspecialchars($linkedin) ?>" target="_blank" class="mk-footer-brand-social"><svg viewBox="0 0 24 24"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6zM2 9h4v12H2z"/><circle cx="4" cy="4" r="2"/></svg></a><?php endif; ?>
          </div>
        </div>
        <!-- Nav -->
        <div>
          <div class="mk-footer-col-title">Navigation</div>
          <div class="mk-footer-links">
            <?php if($bio||!empty($portfolio['competences'])||!empty($portfolio['langues'])): ?><a href="#about">À propos</a><?php endif; ?>
            <?php if(!empty($portfolio['competences'])): ?><a href="#competences">Compétences</a><?php endif; ?>
            <?php if(!empty($portfolio['langues'])): ?><a href="#langues">Langues</a><?php endif; ?>
            <?php if(!empty($portfolio['projets'])): ?><a href="#projets">Projets</a><?php endif; ?>
            <?php if(!empty($portfolio['services'])): ?><a href="#services">Services</a><?php endif; ?>
            <?php if(!empty($portfolio['formations_proposees'])): ?><a href="#formations-proposees">Formations</a><?php endif; ?>
            <?php if(!empty($portfolio['formations'])||!empty($portfolio['experiences'])): ?><a href="#parcours">Parcours</a><?php endif; ?>
            <?php if(!empty($portfolio['pourquoi_moi'])): ?><a href="#why">Pourquoi moi</a><?php endif; ?>
            <?php if(!empty($portfolio['temoignages'])): ?><a href="#temoignages">Avis</a><?php endif; ?>
            <?php if(!empty($portfolio['faq'])): ?><a href="#faq">FAQ</a><?php endif; ?>
          </div>
        </div>
        <!-- Contact -->
        <div>
          <div class="mk-footer-col-title">Contact</div>
          <?php if($phone): ?><div class="mk-footer-contact-item"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81a19.79 19.79 0 01-3.07-8.68A2 2 0 012.18 1h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 7.91a16 16 0 006.72 6.72l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg><?= htmlspecialchars($phone) ?></div><?php endif; ?>
          <?php if($email): ?><div class="mk-footer-contact-item"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg><?= htmlspecialchars($email) ?></div><?php endif; ?>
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
/* ── TITRES DE SECTION : toujours sur une seule ligne, largeur pleine ── */
(function(){
  function fitOne(el){
    if (!el.dataset.baseFontSize) {
      el.dataset.baseFontSize = getComputedStyle(el).fontSize;
    }
    el.style.whiteSpace = 'nowrap';
    el.style.fontSize = el.dataset.baseFontSize;
    let fontSize = parseFloat(el.dataset.baseFontSize);
    const minFontSize = 11; // px — plancher de lisibilité
    let guard = 0;
    while (el.scrollWidth > el.clientWidth + 1 && fontSize > minFontSize && guard < 80) {
      fontSize -= 0.5;
      el.style.fontSize = fontSize + 'px';
      guard++;
    }
  }
  function fitAll(){
    document.querySelectorAll('.sec-title, .newsletter-title').forEach(fitOne);
  }
  window.addEventListener('load', fitAll);
  window.addEventListener('resize', fitAll);
  document.addEventListener('DOMContentLoaded', fitAll);
})();

/* ── NAV ── */
function toggleMN(){document.getElementById('burger').classList.toggle('open');document.getElementById('mnav').classList.toggle('open');document.body.style.overflow=document.getElementById('mnav').classList.contains('open')?'hidden':'';}
function closeMN(){document.getElementById('burger').classList.remove('open');document.getElementById('mnav').classList.remove('open');document.body.style.overflow='';}
window.addEventListener('scroll',()=>{document.getElementById('mainNav').classList.toggle('scrolled',window.scrollY>50);const el=document.getElementById('pbar');const pct=(window.scrollY/(document.documentElement.scrollHeight-window.innerHeight))*100;el.style.width=Math.min(pct,100)+'%';});

/* ── NAV ACTIVE LINK ──
   Reconstruit dynamiquement à partir des liens réellement présents dans les menus
   (bureau + mobile), dans l'ordre RÉEL des sections dans la page — pour ne jamais
   se désynchroniser si une section est absente, ajoutée, ou réordonnée plus tard. */
(function(){
  const navLinks = document.querySelectorAll('.nav-links a[href^="#"], .mnav a[href^="#"]');
  if(!navLinks.length) return;

  /* Liste unique des ids ciblés par un lien de menu, triée selon leur position réelle
     dans le DOM (et non l'ordre d'apparition des liens dans le menu). */
  const idsSet = new Set();
  navLinks.forEach(a => idsSet.add(a.getAttribute('href').replace('#','')));
  const sectionIds = Array.from(idsSet)
    .map(id => document.getElementById(id))
    .filter(Boolean)
    .sort((a,b) => a.offsetTop - b.offsetTop)
    .map(el => el.id);

  function setActive(){
    let current = '';
    for(const id of sectionIds){
      const el = document.getElementById(id);
      if(el && window.scrollY >= el.offsetTop - 140) current = id;
    }
    /* Tout en bas de page : la dernière section (souvent Contact) devient active,
       même si sa hauteur réelle est plus courte que le seuil ci-dessus. */
    if(window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4){
      current = sectionIds[sectionIds.length - 1] || current;
    }
    navLinks.forEach(a=>{
      const href = a.getAttribute('href').replace('#','');
      a.classList.toggle('active', href === current);
    });
  }
  window.addEventListener('scroll', setActive, {passive:true});
  window.addEventListener('resize', setActive);
  setActive();
})();

/* ── MOSAÏQUE "À PROPOS" : rotation des 3 photos secondaires toutes les 5s ── */
(function(){
  const mosaic = document.getElementById('aboutImgMosaic');
  if (!mosaic) return;
  let pool = [];
  try { pool = JSON.parse(mosaic.dataset.gallery || '[]'); } catch(e) { pool = []; }
  if (!Array.isArray(pool) || pool.length <= 3) return; // rien à faire tourner

  const slots = [
    document.getElementById('aboutImgB'),
    document.getElementById('aboutImgC'),
    document.getElementById('aboutImgD')
  ].filter(Boolean);
  if (!slots.length) return;

  let cursor = 3; // les index 0,1,2 sont déjà affichés au chargement

  function swap(slot){
    const src = pool[cursor % pool.length];
    cursor++;
    let img = slot.querySelector('img');
    if (!img) {
      slot.innerHTML = '';
      img = document.createElement('img');
      img.alt = '';
      slot.appendChild(img);
    }
    img.style.transition = 'opacity .5s ease';
    img.style.opacity = '0';
    setTimeout(() => {
      img.src = src;
      img.style.opacity = '1';
    }, 500);
  }

  setInterval(() => {
    slots.forEach(swap);
  }, 5000);
})();

/* ── SCROLL REVEAL ── */
const io=new IntersectionObserver(entries=>{entries.forEach((e,i)=>{if(e.isIntersecting){setTimeout(()=>e.target.classList.add('visible'),i*60);io.unobserve(e.target);}});},{threshold:0.1});

/* ── SIGNATURE : boucle d'écriture avec plusieurs textes et animations variées ── */
(function(){
  const sigEl = document.getElementById('aboutSigTypewriter');
  if (!sigEl) return;
  let items = [];
  try { items = JSON.parse(sigEl.dataset.items || '[]'); } catch(e) { items = []; }
  items = items.filter(t => t && t.trim());
  if (!items.length) return;

  let idx = 0;
  let cycle = 0;
  let running = false;

  function typeIn(text, cb){
    sigEl.style.opacity = '1';
    sigEl.classList.add('typing-cursor');
    let i = 0;
    sigEl.textContent = '';
    const timer = setInterval(()=>{
      i++;
      sigEl.textContent = text.slice(0, i);
      if (i >= text.length){ clearInterval(timer); cb(); }
    }, 55);
  }
  function eraseOut(text, cb){
    let i = text.length;
    const timer = setInterval(()=>{
      i--;
      sigEl.textContent = text.slice(0, Math.max(i,0));
      if (i <= 0){ clearInterval(timer); cb(); }
    }, 30);
  }
  function fadeOut(cb){
    sigEl.classList.remove('typing-cursor');
    sigEl.style.transition = 'opacity .5s ease';
    sigEl.style.opacity = '0';
    setTimeout(cb, 520);
  }
  function fadeIn(text, cb){
    sigEl.textContent = text;
    sigEl.style.transition = 'opacity .6s ease';
    requestAnimationFrame(()=>{ sigEl.style.opacity = '1'; });
    setTimeout(cb, 650);
  }

  function playNext(){
    if (running) return;
    running = true;
    const text = items[idx];
    const useTyping = (cycle % 2 === 0);
    const holdTime = 1900;

    if (useTyping) {
      typeIn(text, ()=>{
        sigEl.classList.remove('typing-cursor');
        setTimeout(()=>{
          eraseOut(text, ()=>{
            idx = (idx + 1) % items.length;
            cycle++;
            running = false;
            setTimeout(playNext, 250);
          });
        }, holdTime);
      });
    } else {
      fadeIn(text, ()=>{
        setTimeout(()=>{
          fadeOut(()=>{
            idx = (idx + 1) % items.length;
            cycle++;
            running = false;
            setTimeout(playNext, 250);
          });
        }, holdTime);
      });
    }
  }

  let started = false;
  const sigObs = new IntersectionObserver(entries=>{
    entries.forEach(entry=>{
      if (entry.isIntersecting && !started) {
        started = true;
        playNext();
      }
    });
  }, {threshold:0.5});
  sigObs.observe(sigEl);
})();

(function initReveal(){
  const revealEls = document.querySelectorAll('.reveal,.reveal-l,.reveal-r');
  const isMob = window.innerWidth <= 768;
  if(!isMob){
    // Desktop : observer immédiatement
    revealEls.forEach(el=>io.observe(el));
  } else {
    // Mobile : ne démarrer qu'après le premier scroll pour éviter l'auto-start
    let scrollStarted = false;
    const startMobileReveal = ()=>{
      if(scrollStarted) return;
      scrollStarted = true;
      revealEls.forEach(el=>io.observe(el));
    };
    window.addEventListener('scroll', startMobileReveal, {once:true, passive:true});
    // Fallback : si l'utilisateur n'a pas encore scrollé après 1.5s, démarrer quand même
    setTimeout(()=>{ if(!scrollStarted) startMobileReveal(); }, 1500);
  }
})();
/* Filet de sécurité : si un élément reste bloqué (jamais déclenché), on force l'affichage */
setTimeout(()=>{ document.querySelectorAll('.reveal,.reveal-l,.reveal-r').forEach(el=>el.classList.add('visible')); }, 5000);

/* ── SMOOTH CLOSE MOBILE NAV ── */
document.querySelectorAll('.mnav a').forEach(a=>a.addEventListener('click',closeMN));

/* ══════════════════════════════════════════
   NEWSLETTER — ABONNEMENT RÉEL
══════════════════════════════════════════ */
async function subscribeNewsletter(slug){
  const btn   = document.getElementById('newsletterBtn');
  const input = document.getElementById('newsletterEmailInput');
  const alert = document.getElementById('newsletterAlert');
  const email = (input?.value || '').trim();

  const showNAlert = (msg, ok) => {
    if(!alert) return;
    alert.textContent = msg;
    alert.style.display = 'block';
    alert.style.background = ok ? 'rgba(16,185,129,.12)' : 'rgba(239,68,68,.10)';
    alert.style.color = ok ? '#065f46' : '#b91c1c';
    alert.style.border = ok ? '1px solid rgba(16,185,129,.3)' : '1px solid rgba(239,68,68,.25)';
  };

  if(!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email))
    return showNAlert('⚠️ Veuillez saisir une adresse e-mail valide.', false);

  if(btn){ btn.disabled = true; btn.textContent = '⏳ Envoi…'; }

  try {
    const basePath = (document.querySelector('meta[name="base-path"]')?.content || '').replace(/\/$/,'');
    const res  = await fetch(basePath + '/api/portfolio/newsletter', {
      method : 'POST',
      headers: { 'Content-Type': 'application/json' },
      body   : JSON.stringify({ slug, subscriber_email: email })
    });
    const json = await res.json();

    if(json.success){
      showNAlert('✅ Merci pour votre abonnement ! Vous recevrez bientôt nos actualités.', true);
      if(input) input.value = '';
    } else {
      showNAlert('❌ ' + (json.message || 'Erreur lors de l\'abonnement. Réessayez.'), false);
    }
  } catch(err){
    showNAlert('❌ Connexion impossible. Vérifiez votre réseau et réessayez.', false);
  }

  if(btn){ btn.disabled = false; btn.textContent = "S'abonner"; }
}

/* ══════════════════════════════════════════════════════════════
   COMPÉTENCES → FOOTER (comportements repris de Mack)
══════════════════════════════════════════════════════════════ */
/* ── Barre de navigation : hamburger si les liens ne tiennent pas sur une ligne ── */
(function(){
  const nav = document.getElementById('mainNav');
  if(!nav) return;
  const links = nav.querySelector('.nav-links');
  const logo  = nav.querySelector('.nav-logo');
  function check(){
    nav.classList.remove('nav-compact');
    if(window.innerWidth <= 768 || !links) return;
    const cs = getComputedStyle(nav);
    const avail = nav.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight);
    const used = (logo ? logo.offsetWidth : 0) + links.scrollWidth + 16 + 24;
    nav.classList.toggle('nav-compact', used > avail);
  }
  check();
  window.addEventListener('resize', check);
  window.addEventListener('load', check);
  if(document.fonts && document.fonts.ready) document.fonts.ready.then(check);
})();

/* ── Bouton « haut de page » ── */
window.addEventListener('scroll', () => {
  const b = document.getElementById('mkScrollTop');
  if(b) b.classList.toggle('visible', window.scrollY > 400);
}, {passive:true});

/* ── Lightbox attestations / diplômes ── */
window.mkOpenLightbox = function(src){
  const lb = document.getElementById('mkLightbox');
  const img = document.getElementById('mkLightboxImg');
  if(!lb || !img) return;
  img.src = src;
  lb.classList.add('open');
  document.body.style.overflow = 'hidden';
};
window.mkCloseLightbox = function(){
  const lb = document.getElementById('mkLightbox');
  if(!lb) return;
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

/* ── FAQ ── */
function mkToggleFaq(item) {
  const wasOpen = item.classList.contains('open');
  document.querySelectorAll('.mk-faq-item').forEach(i => i.classList.remove('open'));
  if(!wasOpen) item.classList.add('open');
}

/* ── Copie / message flottant ── */
function mkShowToast(msg) {
  const t = document.getElementById('mkToast');
  if(!t) return;
  t.textContent = msg;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 2400);
}
function mkCopy(text, msg) {
  navigator.clipboard?.writeText(text).then(() => mkShowToast(msg)).catch(() => mkShowToast(msg));
}

/* ── Formulaire de contact (envoi réel) ── */
async function mkSendMessage(slug) {
  const btn = document.getElementById('mkSubmitBtn');
  const alertEl = document.getElementById('mkFormAlert');
  const nom     = (document.getElementById('mkNom')?.value     || '').trim();
  const email   = (document.getElementById('mkEmail')?.value   || '').trim();
  const tel     = (document.getElementById('mkTel')?.value     || '').trim();
  const message = (document.getElementById('mkMessage')?.value || '').trim();

  const showAlert = (msg, ok) => {
    if(!alertEl) return;
    alertEl.textContent = msg;
    alertEl.style.display = 'block';
    alertEl.style.background = ok ? 'rgba(16,185,129,.12)' : 'rgba(239,68,68,.10)';
    alertEl.style.color      = ok ? '#065f46' : '#b91c1c';
    alertEl.style.border     = ok ? '1px solid rgba(16,185,129,.3)' : '1px solid rgba(239,68,68,.25)';
    alertEl.scrollIntoView({behavior:'smooth',block:'nearest'});
  };

  if(!nom)     return showAlert('⚠️ Veuillez saisir votre nom complet.', false);
  if(!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return showAlert('⚠️ Veuillez saisir un email valide.', false);
  if(!message) return showAlert('⚠️ Veuillez écrire un message.', false);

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
      showAlert('✅ Message envoyé avec succès ! Vous recevrez une réponse bientôt.', true);
      ['mkNom','mkEmail','mkTel','mkMessage'].forEach(id => {const el=document.getElementById(id);if(el)el.value='';});
    } else {
      showAlert('❌ ' + (json.message || "Erreur lors de l'envoi. Réessayez."), false);
    }
  } catch(err) {
    showAlert('❌ Connexion impossible. Vérifiez votre réseau et réessayez.', false);
  }

  btn.disabled = false;
  btn.innerHTML = '<svg viewBox="0 0 24 24"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg> Envoyer le message';
}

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
  document.getElementById('mkMediaBody').innerHTML = mkVideoHtml(data.video);
}
function mkCloseMedia() {
  document.getElementById('mkMediaModal').classList.remove('open');
  document.body.style.overflow = '';
  document.getElementById('mkMediaBody').innerHTML = '';
  mkGalleryState = null;
}

/* ── Popup « Voir le site » ── */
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
  const mm = document.getElementById('mkMediaModal');
  if (mm && mm.classList.contains('open')) {
    if (e.key === 'Escape') mkCloseMedia();
    if (e.key === 'ArrowLeft') mkGalleryStep(-1);
    if (e.key === 'ArrowRight') mkGalleryStep(1);
  }
  const sp = document.getElementById('mkSitePopup');
  if (e.key === 'Escape' && sp && sp.classList.contains('open')) closeSitePopup();
});

</script>

<?php pf_video_inline_assets(['accent'=>'var(--blue)','accent2'=>'var(--blue2)','tall_css'=>'.mk-testi-media.pfi-tall{aspect-ratio:9/16;max-height:520px}']); ?>
<?php require app_path('Support/Legacy/testi_zoom.php'); ?>
<?php require app_path('Support/Legacy/project_photo_zoom.php'); ?>
