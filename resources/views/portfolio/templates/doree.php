<?php
/**
 * Template : dorée — Édition Or & Prestige
 * Structure Mack · Couleurs gold/cream
 */
if (!isset($portfolio)) { http_response_code(400); exit('Données portfolio manquantes.'); }

$fullName = htmlspecialchars(trim(($portfolio['nom'] ?? '') . ' ' . ($portfolio['prenom'] ?? '')));
$titre    = htmlspecialchars($portfolio['titre'] ?? '');
$bio      = htmlspecialchars($portfolio['bio']   ?? '');
$loc      = htmlspecialchars($portfolio['localisation'] ?? '');

foreach (['competences','langues','pourquoi_moi','formations','experiences','projets','services','formations_proposees','temoignages','faq'] as $f) {
    if (isset($portfolio[$f]) && is_string($portfolio[$f])) $portfolio[$f] = json_decode($portfolio[$f], true) ?: [];
    if (!isset($portfolio[$f])) $portfolio[$f] = [];
}
require_once app_path('Support/Legacy/portfolio_clean.php');
pf_clean_blank_sections($portfolio); // retire les lignes vides : une section sans contenu ne s'affiche pas
$initials = mb_strtoupper(mb_substr((string) ($portfolio['nom'] ?? 'P'), 0, 1) . mb_substr((string) ($portfolio['prenom'] ?? ''), 0, 1));
$nameParts = explode(' ', trim($fullName), 2);
$heroFirst = $nameParts[0] ?? $fullName;
$heroLast  = $nameParts[1] ?? '';
$phone    = $portfolio['telephone'] ?? '';
$whatsapp = $portfolio['whatsapp']  ?? '';
$email    = $portfolio['email']     ?? '';
$facebook = $portfolio['facebook']  ?? '';
$instagram= $portfolio['instagram'] ?? '';
$linkedin = $portfolio['linkedin']  ?? '';
$github   = $portfolio['github']    ?? '';
$slug     = $portfolio['slug']      ?? '';
$nbAns    = $portfolio['nb_annees'] ?? '';
$nbClients= $portfolio['nb_clients'] ?? '';
$nbProjets= $portfolio['nb_projets'] ?? '';
$photoPath= !empty($portfolio['photo_path']) ? (defined('BASE_PATH') ? rtrim(BASE_PATH,'/').'/'.$portfolio['photo_path'] : '/'.$portfolio['photo_path']) : '';

require_once app_path('Support/Legacy/video_embed.php');
require_once app_path('Support/Legacy/video_popup.php');

function _lnd($l) { return is_array($l) ? ($l['nom'] ?? '') : (string)$l; }
function _lld($l) { return is_array($l) ? ($l['niveau'] ?? '') : ''; }
function _skd($c) { return is_array($c) ? ($c['nom'] ?? '') : (string)$c; }

/* Carte vidéo (miniature + bouton lecture centré). La lecture se fait directement dans la carte (dkPlay), sans popup. */
if (!function_exists('dk_video_card')) {
function dk_video_card($info, $o = []) {
    if (!$info) return '';
    $e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES);
    $pf     = (string)($info['platform'] ?? 'autre');
    $isFile = ($info['type'] ?? '') === 'video';
    $vert   = !empty($info['vertical']);
    $thumb  = (string)($o['thumb'] ?? '');
    $fromVideo = ($thumb === '');
    if ($thumb === '') $thumb = pf_video_thumb($info);
    $contain = array_key_exists('contain', $o) ? (bool)$o['contain'] : ($fromVideo && ($vert || $pf === 'drive'));
    $label  = pf_video_platform_label($pf);

    $cls = 'dk-vp'; $inner = '';
    if ($thumb !== '') {
        if ($contain) $cls .= ' is-contain';
        $inner .= '<span class="dk-vp-bg"></span>'
                . '<img class="dk-vp-img" src="' . $e($thumb) . '" alt="" loading="lazy" referrerpolicy="no-referrer" draggable="false"'
                . ' onerror="this.style.display=\'none\';var p=this.parentNode;p.classList.add(\'no-thumb\');var b=p.querySelector(\'.dk-vp-bg\');if(b)b.style.display=\'none\'">';
    } elseif ($isFile) {
        $inner .= '<video class="dk-vp-file" data-src="' . $e($info['src']) . '" muted playsinline preload="none" tabindex="-1" aria-hidden="true"></video>';
    } else {
        $cls .= ' no-thumb';
    }

    $data = [
        'src' => (string)($info['src'] ?? ''), 'type' => $isFile ? 'video' : 'iframe', 'platform' => $pf,
        'vertical' => $vert ? '1' : '0', 'url' => (string)($info['url'] ?? ''), 'label' => $label,
    ];
    $attrs = '';
    foreach ($data as $k => $v) $attrs .= ' data-' . $k . '="' . $e($v) . '"';
    $idAttr = !empty($o['id']) ? ' id="' . $e($o['id']) . '"' : '';
    $title  = (string)($o['title'] ?? '');

    $play  = '<span class="dk-vp-play"><svg viewBox="0 0 24 24" aria-hidden="true"><polygon points="7 4 20 12 7 20 7 4"/></svg></span>';
    $badge = !empty($o['badge'])
        ? '<span class="dk-vp-badge">Vidéo' . ($label !== '' ? ' · ' . $e($label) : '') . '</span>' : '';

    return '<div class="' . $cls . '"' . $idAttr . ' role="button" tabindex="0"' . $attrs
         . ' aria-label="' . $e('Lire la vidéo' . ($title !== '' ? ' : ' . $title : '')) . '"'
         . ' onclick="dkPlay(this)" onkeydown="if(event.target===this&&(event.key===\'Enter\'||event.key===\' \')){event.preventDefault();dkPlay(this)}">'
         . $inner . $play . $badge . '</div>';
}
}

$pvids = [];
foreach ($portfolio['projets'] as $pv) {
    $vurl = trim($pv['lien_video'] ?? '');
    if (empty($vurl) && !empty($pv['video_path'])) $vurl = '/' . ltrim($pv['video_path'], '/');
    $pvids[] = ['titre' => $pv['titre'] ?? '', 'url' => $vurl];
}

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
  <meta name="base-path" content="<?= defined('BASE_PATH') ? htmlspecialchars(BASE_PATH) : '' ?>">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $fullName ?> — Portfolio</title>
  <meta name="description" content="<?= htmlspecialchars(mb_substr($portfolio['bio'] ?? '', 0, 160)) ?>">
  <link href="/css/polices.css?v=1" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
:root{
  --cream:#f0efed;
  --cream2:#e6e4e0;
  --cream3:#dbd9d4;
  --cream4:#d0cec8;
  --gold:#b8902a;
  --gold2:#c9a543;
  --gold3:#d4b86a;
  --gold4:#e8d4a0;
  --gold-dim:rgba(184,144,42,.12);
  --gold-dim2:rgba(184,144,42,.22);
  --dark:#1a1209;
  --dark2:#3d2e1a;
  --mid:#5a4a38;
  --light:#a08a6a;
  --lighter:#b09878;
  --border:rgba(184,144,42,.40);
  --border2:rgba(184,144,42,.65);
  --shadow-xs:0 2px 8px rgba(80,60,20,.09);
  --shadow-sm:0 4px 16px rgba(80,60,20,.13);
  --shadow-md:0 10px 36px rgba(80,60,20,.16);
  --shadow-lg:0 22px 64px rgba(80,60,20,.20);
  --r:12px; --r-sm:7px; --r-lg:22px;
  --ease:cubic-bezier(.16,1,.3,1);
  --fd:'Instrument Serif',Georgia,serif;
  --fb:'Inter',-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;
}
html{scroll-behavior:smooth;}
body{font-family:var(--fb);background:var(--cream2);color:var(--dark);overflow-x:hidden;line-height:1.72;font-size:16px;font-weight:500}
a{color:inherit;text-decoration:none;}
img{max-width:100%;display:block;}
::-webkit-scrollbar{width:4px;}
::-webkit-scrollbar-thumb{background:linear-gradient(var(--gold),var(--gold3));border-radius:4px;}

/* ══ PROGRESS ══ */
#pbar{position:fixed;top:0;left:0;height:3px;background:linear-gradient(90deg,var(--gold),var(--gold3),var(--gold));z-index:9999;transition:width .1s linear;border-radius:0 3px 3px 0;}

/* ══ NAV ══ */
.nav{position:sticky;top:0;z-index:500;padding:16px clamp(16px,5vw,64px);background:rgba(240,239,237,.96);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border-bottom:1.5px solid var(--border);display:flex;align-items:center;justify-content:space-between;transition:box-shadow .3s;}
.nav.scrolled{box-shadow:0 2px 18px rgba(100,70,20,.10);}
.nav-logo{font-family:var(--fd);font-size:1.12rem;font-weight:700;color:var(--dark);letter-spacing:.01em;max-width:55%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex-shrink:1;}
.nav-logo em{font-style:italic;color:var(--gold);}
.nav-links{display:flex;gap:clamp(11px,1.5vw,28px);align-items:center;white-space:nowrap;}
.nav-links a{flex:none;}
@media(max-width:1360px){.nav-links:has(a:nth-of-type(9)){display:none;}.nav-links:has(a:nth-of-type(9)) ~ .nav-burger{display:flex;}}  /* toutes les rubriques remplies : menu en bouton */
.nav-links a{font-size:.78rem;font-weight:500;letter-spacing:.1em;text-transform:uppercase;color:var(--mid);transition:color .2s;}
.nav-links a:hover,.nav-links a.nav-active{color:var(--gold);}
.nav-cta{padding:9px 24px;background:linear-gradient(135deg,var(--gold) 0%,var(--gold2) 100%);color:#fff !important;border-radius:50px;font-size:.76rem;font-weight:600;letter-spacing:.1em;text-transform:uppercase;box-shadow:0 4px 16px rgba(184,144,42,.3);transition:transform .2s,box-shadow .2s !important;}
.nav-cta:hover{transform:translateY(-2px) !important;box-shadow:0 8px 24px rgba(184,144,42,.4) !important;}
.nav-burger{display:none;flex-direction:column;gap:5px;cursor:pointer;padding:4px;}
.nav-burger span{width:22px;height:1.5px;background:var(--mid);transition:.3s;display:block;}
.nav-burger.open span:nth-child(1){transform:rotate(45deg) translate(5px,5px);}
.nav-burger.open span:nth-child(2){opacity:0;}
.nav-burger.open span:nth-child(3){transform:rotate(-45deg) translate(5px,-5px);}
.mnav{display:none;position:fixed;inset:0;background:var(--cream2);z-index:490;flex-direction:column;align-items:center;justify-content:center;gap:28px;padding:80px 5% 40px;}
.mnav.open{display:flex;}
.mnav a{font-family:var(--fd);font-style:italic;font-size:clamp(2rem,8vw,3rem);color:var(--mid);transition:color .2s;}
.mnav a:hover{color:var(--gold);}

/* ══ BUTTONS ══ */
.btn-gold{display:inline-flex;align-items:center;gap:8px;padding:16px 36px;background:linear-gradient(135deg,var(--gold) 0%,var(--gold2) 100%);color:#fff;border-radius:50px;font-size:.86rem;font-weight:600;letter-spacing:.1em;text-transform:uppercase;box-shadow:0 8px 28px rgba(184,144,42,.35);transition:transform .25s var(--ease),box-shadow .25s;border:none;cursor:pointer;}
.btn-gold:hover{transform:translateY(-3px);box-shadow:0 16px 42px rgba(184,144,42,.45);}
.btn-gold svg{width:14px;height:14px;stroke:#fff;fill:none;flex-shrink:0;}
.btn-outline-gold{display:inline-flex;align-items:center;gap:8px;padding:15px 34px;border:1.5px solid rgba(184,144,42,.5);color:rgba(255,255,255,.8);border-radius:50px;font-size:.86rem;font-weight:500;letter-spacing:.1em;text-transform:uppercase;transition:border-color .2s,color .2s,background .2s,transform .25s var(--ease);cursor:pointer;background:transparent;}
.btn-outline-gold:hover{border-color:var(--gold);color:var(--gold);background:var(--gold-dim);transform:translateY(-3px);}
.btn-outline-gold svg{width:13px;height:13px;stroke:currentColor;fill:none;}

/* ══ SECTIONS ══ */
.dk-section{padding:clamp(60px,8vw,110px) 0;position:relative;}
.dk-inner{width:100%;max-width:1200px;margin:0 auto;padding:0 clamp(24px,4vw,72px);}
.dk-stripe{width:100%;height:3px;background:linear-gradient(90deg,transparent,var(--gold),var(--gold3),var(--gold),transparent);}

/* Section label/title */
.s-label{display:inline-flex;align-items:center;gap:10px;font-size:.72rem;font-weight:600;letter-spacing:.18em;text-transform:uppercase;color:var(--gold);margin-bottom:14px;}
.s-label-line{width:30px;height:2px;background:var(--gold2);}
.s-title{font-family:var(--fd);font-size:clamp(2.4rem,5vw,3.8rem);font-weight:700;line-height:1.06;color:var(--dark);margin-bottom:clamp(36px,5vw,58px);}
.s-title em{font-style:italic;color:var(--gold);}
.s-divider{width:56px;height:3px;background:var(--gold2);margin:16px 0 24px;border-radius:2px;}

/* ══ REVEAL ══ */
body.js-on .reveal{opacity:0;transform:translateY(30px);transition:opacity .75s var(--ease),transform .75s var(--ease);}
body.js-on .reveal.vis{opacity:1;transform:none;}
body.js-on .reveal-l{opacity:0;transform:translateX(-40px);transition:opacity .75s var(--ease),transform .75s var(--ease);}
body.js-on .reveal-l.vis{opacity:1;transform:none;}
body.js-on .reveal-r{opacity:0;transform:translateX(40px);transition:opacity .75s var(--ease),transform .75s var(--ease);}
body.js-on .reveal-r.vis{opacity:1;transform:none;}
body.js-on .d1{transition-delay:.08s;}body.js-on .d2{transition-delay:.18s;}body.js-on .d3{transition-delay:.28s;}body.js-on .d4{transition-delay:.38s;}body.js-on .d5{transition-delay:.48s;}

/* ══ ANIMATIONS ══ */
@keyframes fadeUp{from{opacity:0;transform:translateY(24px)}to{opacity:1;transform:none}}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
@keyframes scrollPulse{0%,100%{opacity:.3;transform:scaleY(.8)}50%{opacity:1;transform:scaleY(1)}}
@keyframes badgePulse{0%,100%{box-shadow:0 8px 28px rgba(184,144,42,.45)}50%{box-shadow:0 12px 36px rgba(184,144,42,.65)}}
.dk-anim{opacity:0;animation:fadeUp .75s var(--ease) forwards;}
.dk-anim.d1{animation-delay:.12s;}.dk-anim.d2{animation-delay:.24s;}.dk-anim.d3{animation-delay:.36s;}.dk-anim.d4{animation-delay:.5s;}.dk-anim.d5{animation-delay:.65s;}.dk-anim.d6{animation-delay:.8s;}

/* ══ HERO ══ */
.dk-hero{
  min-height:95vh;display:flex;align-items:center;
  background:linear-gradient(160deg,#1a1209 0%,#2e1f0a 45%,#3d2c10 70%,#1f1508 100%);
  position:relative;overflow:hidden;
  padding:100px 0 80px;
}
.dk-hero::before{content:'';position:absolute;inset:0;background:url("data:image/svg+xml,%3Csvg width='80' height='80' viewBox='0 0 80 80' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none'%3E%3Cg fill='%23b8902a' fill-opacity='0.04'%3E%3Cpath d='M40 0L50 30H80L57 48L66 78L40 60L14 78L23 48L0 30H30z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E") repeat;pointer-events:none;}
.dk-hero::after{content:'';position:absolute;inset:0;background:radial-gradient(ellipse 70% 70% at 50% 50%,transparent 30%,rgba(10,7,2,.5) 100%);pointer-events:none;}
.dk-hero-inner{width:100%;max-width:1200px;margin:0 auto;padding:0 clamp(24px,4vw,72px);display:grid;grid-template-columns:1fr auto;gap:60px;align-items:center;position:relative;z-index:2;}
.dk-hero-content{}
.dk-hero-badge{display:inline-flex;align-items:center;gap:10px;padding:6px 20px;margin-bottom:28px;border:1px solid rgba(184,144,42,.45);border-radius:50px;background:rgba(184,144,42,.08);}
.dk-hero-badge-dot{width:6px;height:6px;border-radius:50%;background:var(--gold2);flex-shrink:0;}
.dk-hero-badge-text{font-size:.76rem;font-weight:500;letter-spacing:.18em;text-transform:uppercase;color:var(--gold3);}
.dk-hero-ornament{display:flex;align-items:center;gap:14px;margin-bottom:16px;}
.dk-hero-ornament-line{width:55px;height:1px;background:linear-gradient(90deg,transparent,var(--gold));opacity:.5;}
.dk-hero-ornament-line.r{background:linear-gradient(90deg,var(--gold),transparent);}
.dk-hero-ornament-gem{width:8px;height:8px;background:var(--gold);transform:rotate(45deg);}
.dk-hero-name{font-family:var(--fd);font-size:clamp(3rem,6vw,6rem);font-weight:700;line-height:1;color:#fff;letter-spacing:-.02em;margin-bottom:14px;}
.dk-hero-name em{font-style:italic;background:linear-gradient(135deg,var(--gold) 0%,var(--gold3) 50%,var(--gold2) 100%);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;}
.dk-hero-script{font-family:var(--fd);font-style:italic;font-size:clamp(1.4rem,2.5vw,2rem);color:var(--gold3);margin-bottom:28px;letter-spacing:.02em;font-weight:500;line-height:1.5;}
.dk-hero-bio{font-size:clamp(1rem,1.4vw,1.08rem);color:rgba(255,255,255,.7);line-height:1.9;max-width:560px;margin-bottom:36px;font-weight:500;}
.dk-hero-actions{display:flex;gap:14px;flex-wrap:wrap;margin-bottom:32px;}
.dk-hero-stats{display:flex;gap:36px;flex-wrap:wrap;margin-bottom:28px;padding-top:28px;border-top:1px solid rgba(184,144,42,.2);}
.dk-hero-stat-num{font-family:var(--fd);font-size:2.4rem;font-weight:700;font-style:italic;color:var(--gold2);line-height:1;}
.dk-hero-stat-num span{font-size:1.2rem;color:var(--gold3);}
.dk-hero-stat-lbl{font-size:.6rem;letter-spacing:.16em;text-transform:uppercase;color:rgba(255,255,255,.4);margin-top:4px;}
.dk-hero-socials{display:flex;gap:10px;flex-wrap:wrap;}
.dk-hero-social{width:40px;height:40px;border-radius:50%;border:1px solid rgba(184,144,42,.3);display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.5);transition:border-color .2s,color .2s,background .2s;}
.dk-hero-social:hover{border-color:var(--gold);color:var(--gold);background:rgba(184,144,42,.1);}
.dk-hero-social svg{width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2;}
.dk-hero-scroll{display:flex;flex-direction:column;align-items:flex-start;gap:8px;margin-top:36px;font-size:.58rem;letter-spacing:.2em;text-transform:uppercase;color:rgba(255,255,255,.35);}
.dk-scroll-line{width:1px;height:32px;background:linear-gradient(to bottom,var(--gold3),transparent);animation:scrollPulse 2.4s ease-in-out infinite;}
/* Hero photo */
.dk-hero-img-wrap{position:relative;flex-shrink:0;}
.dk-hero-img-frame{width:clamp(260px,26vw,380px);aspect-ratio:3/4;border-radius:var(--r-lg);overflow:hidden;border:3px solid var(--gold2);box-shadow:0 0 0 1px rgba(184,144,42,.2),var(--shadow-lg);}
.dk-hero-img-frame img{width:100%;height:100%;object-fit:cover;object-position:top;}
.dk-hero-img-ph{width:100%;height:100%;background:rgba(184,144,42,.07);display:flex;align-items:center;justify-content:center;position:relative;}
/* Icône indiquant qu'une photo peut être ajoutée ici (remplace les initiales) */
.dk-photo-ph-icon{width:clamp(70px,16vw,110px);height:clamp(70px,16vw,110px);border-radius:50%;background:rgba(184,144,42,.12);border:1.5px solid var(--border);display:flex;align-items:center;justify-content:center;}
.dk-photo-ph-icon svg{width:44%;height:44%;stroke:var(--gold);fill:none;stroke-width:1.4;}
.dk-hero-tag{margin:16px auto 0;width:fit-content;max-width:min(92vw,440px);text-align:center;line-height:1.5;padding:9px 22px;background:#1a1209;border:2px solid var(--gold2);border-radius:var(--r-lg);font-size:.68rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--gold3);}
@media(max-width:860px){
  .dk-hero-inner{grid-template-columns:1fr;text-align:center;}
  .dk-hero-badge,.dk-hero-ornament{justify-content:center;}
  .dk-hero-bio{margin-left:auto;margin-right:auto;}
  .dk-hero-actions,.dk-hero-stats,.dk-hero-socials{justify-content:center;}
  .dk-hero-img-wrap{display:flex;flex-direction:column;align-items:center;justify-content:center;}
  .dk-hero-img-frame{width:clamp(180px,55vw,280px);}
  .dk-hero-scroll{align-items:center;}
  /* Nom d'abord, puis la photo juste après (le reste du contenu suit dans son ordre habituel) */
  .dk-hero-inner{display:flex;flex-direction:column;align-items:center;}
  .dk-hero-content{display:contents;}
  .dk-hero-badge{order:1;}
  .dk-hero-ornament{order:2;}
  .dk-hero-name{order:3;margin-top:4px;}
  .dk-hero-img-wrap{order:4;}
  .dk-hero-script{order:5;}
  .dk-hero-bio{order:6;}
  .dk-hero-actions{order:7;}
  .dk-hero-stats{order:8;}
  .dk-hero-socials{order:9;}
  .dk-hero-scroll{order:10;}
}
@media(max-width:540px){
  .dk-hero-actions{flex-direction:column;align-items:center;}
  .btn-gold,.btn-outline-gold{width:100%;max-width:300px;justify-content:center;}
}

/* ══ ABOUT ══ */
.dk-about-grid{display:grid;grid-template-columns:1fr 1.7fr;gap:clamp(36px,5vw,80px);align-items:center;}
.dk-about-photo-wrap{aspect-ratio:3/4;border-radius:var(--r-lg);overflow:hidden;background:var(--cream3);position:relative;box-shadow:var(--shadow-lg);border:2px solid var(--border2);}
.dk-about-photo-wrap img{width:100%;height:100%;object-fit:cover;object-position:top;transition:transform .6s var(--ease);}
.dk-about-photo-wrap:hover img{transform:scale(1.04);}
.dk-about-photo-ph{width:100%;height:100%;display:flex;align-items:center;justify-content:center;position:relative;}
.dk-about-accent{position:absolute;bottom:20px;right:-16px;background:linear-gradient(135deg,var(--gold),var(--gold2));border-radius:var(--r-sm);padding:12px 18px;box-shadow:0 8px 28px rgba(184,144,42,.4);text-align:center;animation:badgePulse 3s ease-in-out infinite;}
.dk-about-accent strong{font-family:var(--fd);font-size:2rem;font-weight:700;color:#fff;display:block;line-height:1;}
.dk-about-accent span{font-size:.65rem;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:rgba(255,255,255,.75);}
.dk-about-ornament{display:flex;align-items:center;gap:12px;margin-bottom:20px;}
.dk-about-ornament-line{flex:1;height:2px;background:linear-gradient(90deg,var(--gold2),transparent);}
.dk-about-ornament-gem{width:7px;height:7px;background:var(--gold);transform:rotate(45deg);}
.dk-about-bio{font-size:1.05rem;color:var(--mid);line-height:1.9;margin-bottom:20px;}
.dk-about-loc{font-size:.82rem;color:var(--gold);display:flex;align-items:center;gap:8px;}
.dk-about-loc svg{width:14px;height:14px;stroke:var(--gold);fill:none;flex-shrink:0;}
@media(max-width:768px){.dk-about-grid{grid-template-columns:1fr;}.dk-about-accent{right:16px;}}

/* ══ COMPÉTENCES ══ */

.dk-skills-grid{display:flex;flex-wrap:wrap;gap:10px;max-width:860px;}
.dk-pill{display:inline-flex;align-items:center;gap:8px;padding:9px 18px;border:2px solid var(--border);border-radius:50px;background:var(--cream);font-size:.82rem;font-weight:500;color:var(--dark);transition:border-color .25s,background .25s,color .25s,transform .2s;}
.dk-pill:hover{border-color:var(--gold2);background:var(--gold-dim2);color:var(--gold);transform:translateY(-2px);}
.dk-pill-gem{width:5px;height:5px;background:var(--gold);transform:rotate(45deg);flex-shrink:0;}

/* ── Compétences en orbite tournante autour de la photo (palette dorée) ──
   Le cercle tourne en continu (comme les Langues) plutôt que de figer toutes
   les compétences en même temps : utile quand certains intitulés sont longs,
   puisque chacun repasse devant l'œil au fil de la rotation au lieu d'avoir
   à tenir, tout en même temps, dans la largeur de l'écran. Le rayon est
   toujours recalculé à partir de la taille RÉELLE du conteneur et des
   pastilles mesurées : il ne peut donc plus jamais pousser une compétence
   hors de la zone d'affichage, quel que soit le nombre ou la longueur des
   compétences. */
.dk-sko-wrap{position:relative;display:flex;align-items:center;justify-content:center;min-height:clamp(300px,42vw,460px);max-width:640px;margin:clamp(20px,4vw,36px) auto 0;overflow:hidden}
.dk-sko-photo{
  width:clamp(110px,15vw,180px);height:clamp(110px,15vw,180px);border-radius:50%;overflow:hidden;flex-shrink:0;
  border:5px solid var(--cream);box-shadow:var(--shadow-lg),0 0 0 1px var(--border);
  position:relative;z-index:3;background:var(--cream3);
}
.dk-sko-photo img{width:100%;height:100%;object-fit:cover;object-position:top}
.dk-sko-init{width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:rgba(184,144,42,.10);}
.dk-photo-ph-icon-fill{width:44%;height:44%;display:flex;align-items:center;justify-content:center;}
.dk-photo-ph-icon-fill svg{width:100%;height:100%;stroke:var(--gold);fill:none;stroke-width:1.4;}
.dk-sko-arc{position:absolute;inset:0;pointer-events:none}
.dk-sko-card{
  position:absolute;left:0;top:0;z-index:2;
  transform:translate(-50%,-50%) scale(.7);opacity:0;
  background:linear-gradient(165deg,#ffffff 0%,var(--cream2) 100%);
  border:1.5px solid var(--border);border-radius:var(--r);
  padding:10px 16px 10px 14px;box-shadow:var(--shadow-sm),inset 0 1px 0 rgba(255,255,255,.6);
  display:flex;align-items:center;gap:9px;
  min-width:92px;text-align:left;pointer-events:auto;
  transition:border-color .2s,box-shadow .2s;
}
.dk-sko-card:hover{border-color:var(--gold2);box-shadow:var(--shadow-md)}
.dk-sko-dot{
  width:9px;height:9px;border-radius:2px;flex-shrink:0;transform:rotate(45deg);
  background:linear-gradient(135deg,var(--gold2),var(--gold));
  box-shadow:0 0 0 4px var(--gold-dim),0 0 8px rgba(184,144,42,.5);
}
.dk-sko-card.alt .dk-sko-dot{
  background:linear-gradient(135deg,var(--gold4),var(--gold3));
  box-shadow:0 0 0 4px rgba(212,184,106,.16),0 0 8px rgba(212,184,106,.45);
}
.dk-sko-body{display:flex;flex-direction:column;gap:3px;min-width:0}
.dk-sko-name{font-family:var(--fd);font-size:.86rem;font-weight:700;color:var(--dark);white-space:nowrap;letter-spacing:.01em}
.dk-sko-compact .dk-sko-card{padding:7px 12px 7px 10px;min-width:0;gap:7px}
.dk-sko-compact .dk-sko-dot{width:7px;height:7px}
.dk-sko-compact .dk-sko-name{font-size:.72rem}
@media(max-width:640px){
  .dk-sko-wrap{min-height:300px;margin-top:8px;}
  .dk-sko-card{padding:7px 13px 7px 10px;}
  .dk-sko-body{gap:0}
  .dk-sko-name{white-space:nowrap;font-size:.68rem;}
}
@media(max-width:440px){.dk-sko-wrap{min-height:260px;}}

/* ══ LANGUES ══ */
.dk-langs-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:14px;}
.dk-lang-card{display:flex;align-items:center;gap:14px;padding:16px 18px;border:2px solid var(--border);border-radius:var(--r);background:var(--cream3);transition:border-color .25s,transform .25s,box-shadow .25s;}
.dk-lang-card:hover{border-color:var(--gold2);transform:translateY(-4px);box-shadow:var(--shadow-sm);}
.dk-lang-avatar{width:46px;height:46px;border-radius:50%;background:var(--gold-dim2);border:2px solid var(--border2);display:flex;align-items:center;justify-content:center;font-family:var(--fd);font-size:1rem;font-weight:700;font-style:italic;color:var(--gold);flex-shrink:0;}
.dk-lang-name{font-weight:700;font-size:.88rem;color:var(--dark);}
.dk-lang-lvl{font-size:.68rem;color:var(--lighter);margin-top:2px;}

/* ══ PARCOURS TIMELINE ══ */
.dk-parcours-cols{display:grid;grid-template-columns:1fr 1fr;gap:56px;}
.dk-parcours-col-title{font-family:var(--fd);font-size:1.2rem;letter-spacing:.03em;color:var(--dark);margin-bottom:28px;padding-bottom:14px;border-bottom:2px solid var(--border);display:flex;align-items:center;gap:10px;}
.dk-parcours-col-title::before{content:'';width:8px;height:8px;border-radius:50%;background:var(--gold);flex-shrink:0;}
.dk-timeline{position:relative;padding-left:28px;}
.dk-timeline::before{content:'';position:absolute;left:0;top:6px;bottom:0;width:2px;background:linear-gradient(to bottom,var(--gold2),transparent);}
.dk-tl-item{position:relative;padding-bottom:28px;}
.dk-tl-item:last-child{padding-bottom:0;}
.dk-tl-dot{position:absolute;left:-34px;top:4px;width:12px;height:12px;border-radius:50%;background:linear-gradient(135deg,var(--gold),var(--gold3));border:2.5px solid var(--cream);box-shadow:0 0 0 3px var(--border);}
.dk-tl-period{font-size:.76rem;font-weight:600;letter-spacing:.1em;color:var(--gold);text-transform:uppercase;margin-bottom:5px;}
.dk-tl-title{font-family:var(--fd);font-size:1rem;font-weight:700;color:var(--dark);margin-bottom:4px;}
.dk-tl-org{font-size:.88rem;color:var(--mid);}
.dk-tl-desc{font-size:.88rem;color:var(--mid);margin-top:5px;line-height:1.7;}
.dk-tl-badge{display:inline-block;margin-top:8px;padding:3px 12px;background:var(--gold-dim);border:1px solid var(--border);border-radius:50px;font-size:.66rem;font-weight:500;color:var(--gold);}
.dk-tl-media{margin-top:10px;border-radius:var(--r-sm);overflow:hidden;border:1px solid var(--border);cursor:pointer;}
.dk-tl-media img{max-height:130px;object-fit:cover;width:100%;transition:transform .35s;}
.dk-tl-media:hover img{transform:scale(1.04);}
.dk-tl-media-ph{margin-top:10px;width:150px;height:100px;display:flex;align-items:center;justify-content:center;border-radius:var(--r-sm);border:1px dashed var(--border);background:var(--cream2);}
.dk-tl-media-ph svg{width:26px;height:26px;stroke:var(--gold3);}
@media(max-width:768px){.dk-parcours-cols{grid-template-columns:1fr;gap:40px;}}

/* ══ POURQUOI MOI ══ */

.dk-why-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:22px;}
.dk-why-card{padding:36px 28px;border:2px solid var(--border);border-radius:var(--r);background:var(--cream2);position:relative;overflow:hidden;transition:border-color .3s,transform .35s var(--ease),box-shadow .3s;}
.dk-why-card::before{content:'';position:absolute;top:0;left:0;width:0;height:3px;background:linear-gradient(90deg,var(--gold),var(--gold3));transition:width .4s var(--ease);}
.dk-why-card:hover{border-color:var(--gold2);transform:translateY(-7px);box-shadow:var(--shadow-md);}
.dk-why-card:hover::before{width:100%;}
.dk-why-num{font-family:var(--fd);font-size:2.8rem;font-style:italic;color:var(--cream3);line-height:1;margin-bottom:14px;font-weight:700;background:linear-gradient(135deg,var(--cream3),var(--cream4));-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;}
.dk-why-icon{width:40px;height:40px;border-radius:var(--r-sm);background:var(--gold-dim);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;margin-bottom:14px;}
.dk-why-icon svg{width:18px;height:18px;stroke:var(--gold);fill:none;stroke-width:2;}
.dk-why-title{font-family:var(--fd);font-size:1.1rem;font-weight:700;color:var(--dark);margin-bottom:10px;}
.dk-why-desc{font-size:.96rem;color:var(--mid);line-height:1.8;}
@media(max-width:640px){
  /* Format mobile uniquement : le numéro et l'icône sont sur la même ligne */
  .dk-why-top{display:flex;align-items:center;gap:14px;margin-bottom:14px;}
  .dk-why-num{margin-bottom:0;font-size:2.2rem;}
  .dk-why-icon{margin-bottom:0;}
}

/* ══ PROJETS STACK ══ */
.dk-stack-wrap{padding:0 clamp(24px,4vw,72px);}
.dk-stack-outer{margin-bottom:24px;}
.dk-stack-item{
  min-height:400px;
  border:3px solid var(--border2);
  border-radius:var(--r-lg);
  overflow:hidden;
  background:var(--cream2);
  display:flex;
  transition:border-color .3s,box-shadow .3s;
}
.dk-stack-item:hover{border-color:var(--gold2);box-shadow:0 16px 48px rgba(100,70,20,.22);}
.dk-stack-media-col{flex:0 0 44%;overflow:hidden;background:var(--cream3);position:relative;}
.dk-stack-info-col{flex:1;min-width:0;display:flex;flex-direction:column;}
.dk-stack-title-bar{display:flex;align-items:center;gap:14px;flex-wrap:wrap;row-gap:4px;padding:18px clamp(18px,3vw,36px);background:var(--cream3);border-bottom:2px solid var(--border);}
.dk-stack-num{font-family:var(--fd);font-size:1.2rem;font-style:italic;font-weight:700;color:var(--gold);flex-shrink:0;}
.dk-stack-title-text{font-family:var(--fd);font-size:clamp(1.15rem,2vw,1.7rem);font-weight:700;color:var(--dark);flex:1;min-width:0;overflow-wrap:break-word;word-break:break-word;}
.dk-stack-tag{margin-left:auto;font-size:.62rem;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:var(--gold);border:1px solid var(--border2);border-radius:2px;padding:3px 8px;flex-shrink:0;}
.dk-stack-body{padding:16px clamp(18px,3vw,36px) 20px;flex:1;display:flex;flex-direction:column;}
.dk-stack-btns{display:flex;flex-wrap:nowrap;gap:10px;margin-bottom:14px;overflow-x:auto;padding-bottom:2px;}
.dk-stack-btn{display:inline-flex;align-items:center;gap:7px;font-size:.72rem;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:var(--mid);background:var(--cream2);border:2px solid var(--border);border-radius:50px;padding:8px 16px;cursor:pointer;transition:border-color .2s,color .2s,background .2s;flex-shrink:0;white-space:nowrap;font-family:var(--fb);}
.dk-stack-btn:hover{border-color:var(--gold);color:var(--gold);background:var(--gold-dim);}
.dk-stack-btn svg{width:14px;height:14px;flex-shrink:0;stroke:currentColor;fill:none;stroke-width:2;}
.dk-stack-desc{font-size:.88rem;color:var(--mid);line-height:1.7;border:2px solid var(--border);border-radius:var(--r-sm);padding:12px 14px;flex:1;min-height:60px;overflow-y:auto;margin-top:6px;}
/* Mosaic */
.dk-mosaic{width:100%;height:100%;display:grid;gap:3px;}
.dk-mosaic-ph{display:flex;align-items:center;justify-content:center;}
.dk-mosaic-ph svg{width:48px;height:48px;stroke:var(--lighter);stroke-width:1.2;fill:none;}
/* ══ LECTEUR VIDÉO DIRECT (projets + témoignages) : la vidéo se lit sur place, sans popup ══ */
.dk-vp{position:absolute;inset:0;overflow:hidden;cursor:pointer;background:#000;outline:none;-webkit-tap-highlight-color:transparent;}
.dk-vp:focus-visible{box-shadow:inset 0 0 0 3px var(--gold2);}
.dk-vp.no-thumb{background:linear-gradient(135deg,#1a1108,#3d2c10);}
.dk-vp-bg{position:absolute;inset:-24px;background:center/cover no-repeat;filter:blur(22px) brightness(.55) saturate(1.2);transform:scale(1.1);}
.dk-vp-img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;display:block;transition:transform .5s ease;}
.dk-vp.is-contain .dk-vp-img{object-fit:contain;}
.dk-vp-file{position:absolute;inset:0;width:100%;height:100%;object-fit:contain;background:#000;pointer-events:none;}
.dk-vp::after{content:'';position:absolute;inset:0;z-index:2;background:linear-gradient(180deg,rgba(0,0,0,.05) 40%,rgba(0,0,0,.45));transition:background .3s;pointer-events:none;}
.dk-vp:hover::after{background:linear-gradient(180deg,rgba(0,0,0,0) 40%,rgba(0,0,0,.25));}
.dk-vp:hover .dk-vp-img{transform:scale(1.04);}
/* Bouton lecture : centré pile au milieu du cadre (positionnement absolu, indépendant de l'image) */
.dk-vp-play{position:absolute;z-index:3;top:50%;left:50%;width:64px;height:64px;margin:-32px 0 0 -32px;border-radius:50%;background:linear-gradient(135deg,var(--gold),var(--gold2));display:flex;align-items:center;justify-content:center;box-shadow:0 8px 28px rgba(0,0,0,.5),0 0 0 6px rgba(255,255,255,.14);transition:transform .25s;}
.dk-vp-play svg{width:26px;height:26px;fill:#fff;margin-left:3px;display:block;}
.dk-vp:hover .dk-vp-play{transform:scale(1.1);}
.dk-vp-badge{position:absolute;z-index:3;left:12px;bottom:12px;max-width:calc(100% - 24px);font-size:.68rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#fff;background:rgba(0,0,0,.55);padding:5px 12px;border-radius:50px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.dk-vp.playing{cursor:default;background:#000;}
.dk-vp.playing::after{display:none;}
.dk-vp-stage{position:absolute;inset:0;z-index:4;display:flex;align-items:center;justify-content:center;background:#000;}
.dk-vp-stage::before{content:'';position:absolute;top:50%;left:50%;width:34px;height:34px;margin:-17px 0 0 -17px;border-radius:50%;border:3px solid rgba(255,255,255,.2);border-top-color:var(--gold2);animation:dkSpin .8s linear infinite;}
.dk-vp-stage iframe,.dk-vp-stage video{position:relative;z-index:1;width:100%;height:100%;border:0;background:transparent;display:block;}
.dk-vp-stage video{object-fit:contain;background:#000;}
.dk-vp-stage.is-vert iframe{width:auto;max-width:100%;aspect-ratio:9/16;}
.dk-vp-stage.is-insta iframe{width:min(100%,420px);aspect-ratio:auto;}
.dk-testi-media.dk-tall{aspect-ratio:9/16;max-height:520px;}
@media(max-width:900px){.dk-stack-media-col.dk-tall{height:min(78vh,540px);}}
@media(max-width:520px){.dk-vp-play{width:54px;height:54px;margin:-27px 0 0 -27px;}.dk-vp-play svg{width:22px;height:22px;}.dk-vp-badge{left:8px;bottom:8px;font-size:.62rem;padding:4px 9px;}}
.dk-testi-media img.dk-thumb-fit{object-fit:contain;background:#000;}
.dk-mosaic-item{overflow:hidden;}
.dk-mosaic-item img{width:100%;height:100%;object-fit:cover;transition:transform .4s var(--ease);}
.dk-stack-item:hover .dk-mosaic-item img{transform:scale(1.04);}
.dk-m0{grid-template-columns:1fr;grid-template-rows:1fr;}
.dk-m1{grid-template-columns:1fr;grid-template-rows:1fr;}
.dk-m2{grid-template-columns:1fr 1fr;grid-template-rows:1fr;}
.dk-m3{grid-template-columns:2fr 1fr;grid-template-rows:1fr 1fr;}
.dk-m3 .dk-mosaic-item:nth-child(1){grid-column:1;grid-row:1/3;}
.dk-m4{grid-template-columns:1fr 1fr;grid-template-rows:1fr 1fr;}
.dk-m5{grid-template-columns:2fr 1fr 1fr;grid-template-rows:1fr 1fr;}
.dk-m5 .dk-mosaic-item:nth-child(1){grid-column:1;grid-row:1/3;}
@media(max-width:900px){
  .dk-stack-item{flex-direction:column;min-height:unset;}
  .dk-stack-media-col{flex:none;height:220px;}
}
@media(max-width:600px){.dk-stack-wrap{padding:0 clamp(12px,3vw,24px);}}

/* ══ SERVICES ══ */
.dk-svc-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:20px;}
.dk-svc-card{padding:36px 28px;border:2px solid var(--border);border-radius:var(--r);background:var(--cream2);position:relative;overflow:hidden;transition:transform .35s var(--ease),box-shadow .3s,border-color .3s;}
.dk-svc-card::after{content:'';position:absolute;bottom:0;right:0;width:0;height:0;border-style:solid;border-width:0 0 50px 50px;border-color:transparent transparent var(--gold-dim) transparent;transition:border-width .3s;}
.dk-svc-card:hover{transform:translateY(-6px);box-shadow:var(--shadow-md);border-color:var(--gold2);}
.dk-svc-card:hover::after{border-width:0 0 70px 70px;}
.dk-svc-num{font-family:var(--fd);font-size:1.6rem;font-style:italic;color:var(--gold);font-weight:700;margin-bottom:18px;display:flex;align-items:center;gap:14px;}
.dk-svc-num::after{content:'';flex:1;height:2px;background:var(--border2);}
.dk-svc-img{width:100%;aspect-ratio:16/9;object-fit:cover;border-radius:var(--r-sm);margin-bottom:16px;overflow:hidden;}
.dk-svc-img img{width:100%;height:100%;object-fit:cover;}
.dk-svc-icon{width:48px;height:48px;border-radius:var(--r-sm);background:var(--gold-dim);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;margin-bottom:16px;}
.dk-svc-icon svg{width:20px;height:20px;stroke:var(--gold);fill:none;stroke-width:2;}
.dk-svc-name{font-family:var(--fd);font-size:1.06rem;font-weight:700;color:var(--dark);margin-bottom:10px;}
.dk-svc-desc{font-size:.96rem;color:var(--mid);line-height:1.8;margin-bottom:14px;}
.dk-svc-price{font-family:var(--fd);font-size:1.1rem;font-style:italic;color:var(--gold);font-weight:700;}

/* ══ FORMATIONS PROPOSÉES ══ */
.dk-fp-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:24px;}
@media(max-width:900px){.dk-fp-grid{grid-template-columns:repeat(2,1fr);}}
@media(max-width:640px){.dk-fp-grid{grid-template-columns:1fr;}}
.dk-fp-card{border-radius:var(--r-lg);overflow:hidden;background:var(--cream2);border:2px solid var(--border);position:relative;transition:transform .4s var(--ease),box-shadow .4s,border-color .3s;display:flex;flex-direction:column;}
.dk-fp-card:hover{transform:translateY(-10px);box-shadow:var(--shadow-lg);border-color:var(--gold2);}
.dk-fp-card::before{content:'';position:absolute;top:0;left:0;right:0;height:4px;background:linear-gradient(90deg,var(--gold),var(--gold3),var(--gold));z-index:2;}
.dk-fp-img{position:relative;overflow:hidden;aspect-ratio:16/9;flex-shrink:0;background:var(--cream3);display:flex;align-items:center;justify-content:center;}
.dk-fp-img img{width:100%;height:100%;object-fit:cover;transition:transform .6s var(--ease);}
.dk-fp-card:hover .dk-fp-img img{transform:scale(1.07);}
.dk-fp-img svg{width:40px;height:40px;stroke:var(--lighter);stroke-width:1.2;fill:none;}
.dk-fp-badge{position:absolute;top:12px;left:12px;padding:4px 14px;background:rgba(26,18,9,.8);backdrop-filter:blur(6px);border:1px solid rgba(184,144,42,.4);border-radius:50px;font-size:.64rem;font-weight:600;letter-spacing:.14em;text-transform:uppercase;color:var(--gold3);z-index:3;}
.dk-fp-body{padding:24px 26px 22px;flex:1;display:flex;flex-direction:column;}
.dk-fp-title{font-family:var(--fd);font-size:1.2rem;font-weight:700;color:var(--dark);margin-bottom:10px;line-height:1.3;}
.dk-fp-desc{font-size:.96rem;color:var(--mid);line-height:1.8;flex:1;margin-bottom:20px;}
.dk-fp-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;padding-top:16px;border-top:1px solid var(--border);flex-wrap:nowrap;}
.dk-fp-price{font-family:var(--fb);font-size:1.3rem;font-weight:700;font-style:normal;color:var(--gold);white-space:nowrap;}
.dk-fp-btn{display:inline-flex;align-items:center;gap:8px;padding:10px 20px;background:linear-gradient(135deg,var(--gold),var(--gold2));color:#fff;border-radius:50px;font-size:.74rem;font-weight:600;letter-spacing:.06em;text-transform:uppercase;box-shadow:0 6px 20px rgba(184,144,42,.3);transition:transform .2s,box-shadow .2s;border:none;cursor:pointer;white-space:nowrap;flex-shrink:0;}
.dk-fp-btn:hover{transform:translateY(-2px);box-shadow:0 10px 28px rgba(184,144,42,.4);}
@media(max-width:360px){.dk-fp-price{font-size:1.05rem;}.dk-fp-btn{padding:9px 14px;font-size:.66rem;}}


/* ══ TÉMOIGNAGES ══ */
.dk-testi-header{text-align:center;margin-bottom:clamp(36px,5vw,56px);}
.dk-testi-header p{font-size:.96rem;color:var(--mid);max-width:500px;margin:0 auto;}
.dk-testi-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:24px;}
.dk-testi-card{padding:32px 28px;border:2px solid var(--border);border-radius:var(--r);background:var(--cream2);position:relative;display:flex;flex-direction:column;gap:14px;transition:border-color .3s,transform .35s var(--ease),box-shadow .3s;}
.dk-testi-card:hover{border-color:var(--gold2);transform:translateY(-6px);box-shadow:var(--shadow-md);}
.dk-testi-stars{display:flex;gap:3px;}
.dk-testi-star{width:15px;height:15px;fill:var(--gold);}
.dk-testi-quote{font-family:var(--fd);font-size:3rem;font-style:italic;color:var(--gold-dim2);line-height:1;margin-bottom:-16px;}
.dk-testi-media{position:relative;width:100%;aspect-ratio:16/10;border-radius:var(--r);overflow:hidden;margin:14px 0;cursor:pointer;background:var(--cream3);}
.dk-testi-media img{width:100%;height:100%;object-fit:cover;display:block;}
.dk-testi-media-ph{width:100%;height:100%;background:linear-gradient(135deg,var(--gold-dim),var(--cream3));}
.dk-testi-text{font-family:var(--fd);font-size:1.05rem;font-style:italic;color:var(--dark2);line-height:1.7;flex:1;}
.dk-testi-author{display:flex;align-items:center;gap:12px;margin-top:4px;}
.dk-testi-avatar{width:44px;height:44px;border-radius:50%;object-fit:cover;flex-shrink:0;border:2px solid var(--border2);}
.dk-testi-avatar-ph{display:flex;align-items:center;justify-content:center;background:var(--gold-dim2);color:var(--gold);font-family:var(--fd);font-style:italic;font-size:1.2rem;}
.dk-testi-name{font-size:.88rem;font-weight:700;color:var(--dark);}
.dk-testi-role{font-size:.76rem;color:var(--lighter);}

/* ══ FAQ 2-COL ══ */
.dk-faq-inner{display:grid;grid-template-columns:1fr 1.5fr;gap:56px;align-items:start;}
.dk-faq-side-title{font-family:var(--fd);font-size:clamp(2rem,4vw,2.8rem);font-weight:700;line-height:1.1;color:var(--dark);margin-bottom:14px;}
.dk-faq-side-title em{font-style:italic;color:var(--gold);}
.dk-faq-side-sub{font-size:.96rem;color:var(--mid);line-height:1.8;margin-bottom:28px;}
.dk-faq-contact-pill{display:inline-flex;align-items:center;gap:8px;padding:10px 24px;border-radius:50px;background:var(--gold-dim);border:1.5px solid var(--border2);color:var(--gold);font-size:.78rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;transition:background .2s,transform .2s;}
.dk-faq-contact-pill:hover{background:var(--gold-dim2);transform:translateY(-2px);}
.dk-faq-contact-pill svg{width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2;}
.dk-faq-list{display:flex;flex-direction:column;gap:10px;}
.dk-faq-item{border:2px solid var(--border);border-radius:var(--r-sm);overflow:hidden;transition:border-color .25s;}
.dk-faq-item.open{border-color:var(--gold2);}
.dk-faq-q{cursor:pointer;padding:18px 22px;font-family:var(--fd);font-size:1rem;font-weight:700;color:var(--dark);display:flex;align-items:center;justify-content:space-between;gap:14px;background:var(--cream2);user-select:none;}
.dk-faq-icon{flex-shrink:0;width:26px;height:26px;border-radius:50%;background:var(--gold-dim);color:var(--gold);display:flex;align-items:center;justify-content:center;transition:transform .25s,background .2s,color .2s;}
.dk-faq-item.open .dk-faq-icon{transform:rotate(45deg);background:var(--gold);color:var(--cream);}
.dk-faq-icon svg{width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2.5;}
.dk-faq-a{padding:0 22px 18px;font-size:.92rem;line-height:1.8;color:var(--mid);display:none;background:var(--cream2);}
.dk-faq-item.open .dk-faq-a{display:block;}
@media(max-width:768px){.dk-faq-inner{grid-template-columns:1fr;gap:32px;}}

/* ══ CONTACT ══ */
.dk-contact-inner{display:grid;grid-template-columns:.78fr 1.22fr;gap:clamp(32px,5vw,64px);align-items:start;}
.dk-contact-info-title{font-family:var(--fd);font-size:clamp(1.8rem,3.5vw,2.6rem);font-weight:700;line-height:1.1;color:var(--dark);margin-bottom:12px;}
.dk-contact-info-title em{font-style:italic;color:var(--gold);}
.dk-contact-info-sub{font-size:.96rem;color:var(--mid);line-height:1.8;margin-bottom:28px;}
.dk-ct-items{display:flex;flex-direction:column;gap:12px;margin-bottom:24px;}
.dk-ct-item{display:flex;align-items:center;gap:16px;padding:16px 18px;border:2px solid var(--border);border-radius:var(--r);background:var(--cream3);transition:border-color .25s,transform .3s,box-shadow .25s;}
.dk-ct-item.is-link:hover{border-color:var(--gold2);transform:translateX(6px);box-shadow:var(--shadow-sm);}
.dk-ct-icon{width:44px;height:44px;border-radius:var(--r-sm);flex-shrink:0;background:var(--gold-dim);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;}
.dk-ct-icon svg{width:18px;height:18px;stroke:var(--gold);stroke-width:1.8;fill:none;}
.dk-ct-lbl{font-size:.68rem;letter-spacing:.1em;text-transform:uppercase;color:var(--lighter);margin-bottom:2px;}
.dk-ct-val{font-size:.96rem;font-weight:500;color:var(--dark);}
.dk-ct-socials{display:flex;gap:10px;flex-wrap:wrap;}
.dk-ct-soc{width:46px;height:46px;border-radius:50%;border:1.5px solid var(--border);display:flex;align-items:center;justify-content:center;transition:border-color .25s,background .25s,transform .25s;color:var(--mid);background:var(--cream);}
.dk-ct-soc:hover{border-color:var(--gold);background:var(--gold-dim);color:var(--gold);transform:translateY(-4px);}
.dk-ct-soc svg{width:18px;height:18px;stroke:currentColor;stroke-width:1.8;fill:none;}
/* Form */
.dk-form-wrap{padding:36px 32px;border:2px solid var(--border2);border-radius:var(--r-lg);background:var(--cream3);}
.dk-form-title{font-family:var(--fd);font-size:1.4rem;font-weight:700;color:var(--dark);margin-bottom:6px;}
.dk-form-sub{font-size:.82rem;color:var(--lighter);margin-bottom:24px;}
.dk-form-alert{padding:12px 16px;border-radius:var(--r-sm);margin-bottom:16px;font-size:.88rem;display:none;}
.dk-form-alert.success{background:rgba(34,197,94,.1);border:1px solid rgba(34,197,94,.3);color:#15803d;display:block;}
.dk-form-alert.error{background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.25);color:#dc2626;display:block;}
.dk-form-row{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px;}
.dk-field{margin-bottom:14px;}
.dk-field label{display:block;font-size:.7rem;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:var(--gold);margin-bottom:6px;}
.dk-field input,.dk-field textarea{width:100%;background:var(--cream2);border:2px solid var(--border);border-radius:var(--r-sm);padding:12px 14px;font-family:var(--fb);font-size:.9rem;color:var(--dark);outline:none;transition:border-color .2s;}
.dk-field input:focus,.dk-field textarea:focus{border-color:var(--gold);}
.dk-field textarea{resize:vertical;min-height:110px;}
.dk-form-submit{width:100%;margin-top:6px;}
@media(max-width:900px){.dk-contact-inner{grid-template-columns:1fr;}}
@media(max-width:640px){.dk-form-row{grid-template-columns:1fr;}}

/* ══ FOOTER ══ */
.dk-footer-cta{background:linear-gradient(160deg,#1a1209 0%,#2e1f0a 50%,#1f1508 100%);padding:clamp(56px,8vw,96px) clamp(20px,5vw,72px);text-align:center;position:relative;overflow:hidden;}
.dk-footer-cta::before{content:'';position:absolute;inset:0;background:url("data:image/svg+xml,%3Csvg width='80' height='80' viewBox='0 0 80 80' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none'%3E%3Cg fill='%23b8902a' fill-opacity='0.04'%3E%3Cpath d='M40 0L50 30H80L57 48L66 78L40 60L14 78L23 48L0 30H30z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E") repeat;pointer-events:none;}
.dk-footer-cta-inner{position:relative;z-index:2;}
.dk-footer-cta-title{font-family:var(--fd);font-size:clamp(2rem,5vw,3.5rem);font-weight:700;line-height:1.05;color:#fff;margin-bottom:14px;}
.dk-footer-cta-title em{font-style:italic;background:linear-gradient(135deg,var(--gold),var(--gold3));-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;}
.dk-footer-cta-sub{font-size:.96rem;color:rgba(255,255,255,.55);margin-bottom:32px;max-width:480px;margin-left:auto;margin-right:auto;line-height:1.75;}
.dk-footer-main{background:#0e0a04;padding:clamp(40px,5vw,64px) clamp(20px,5vw,72px) 28px;}
.dk-footer-grid{max-width:1100px;margin:0 auto;display:grid;grid-template-columns:1.6fr 1fr 1fr 1fr;gap:40px;margin-bottom:40px;}
.dk-footer-col-title{font-size:.6rem;font-weight:700;letter-spacing:.2em;text-transform:uppercase;color:rgba(184,144,42,.5);margin-bottom:18px;}
.dk-footer-brand-name{font-family:var(--fd);font-size:1.25rem;font-weight:700;color:rgba(255,255,255,.8);margin-bottom:4px;}
.dk-footer-brand-name em{font-style:italic;color:var(--gold);}
.dk-footer-brand-titre{font-size:.68rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:rgba(184,144,42,.55);margin-bottom:14px;}
.dk-footer-brand-bio{font-size:.82rem;color:rgba(255,255,255,.32);line-height:1.7;margin-bottom:16px;}
.dk-footer-socials{display:flex;gap:8px;flex-wrap:wrap;}
.dk-footer-social{width:34px;height:34px;border-radius:50%;border:1px solid rgba(184,144,42,.2);display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.35);transition:.2s;}
.dk-footer-social:hover{border-color:var(--gold);color:var(--gold);}
.dk-footer-social svg{width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2;}
.dk-footer-links{display:flex;flex-direction:column;gap:10px;}
.dk-footer-links a{font-size:.83rem;color:rgba(255,255,255,.38);transition:color .2s;}
.dk-footer-links a:hover{color:var(--gold);}
.dk-footer-ct-item{display:flex;align-items:center;gap:8px;font-size:.82rem;color:rgba(255,255,255,.38);margin-bottom:10px;text-decoration:none;transition:color .2s;}
a.dk-footer-ct-item:hover{color:var(--gold);}
.dk-footer-ct-item svg{width:14px;height:14px;stroke:var(--gold3);fill:none;flex-shrink:0;}
.dk-footer-bottom{max-width:1100px;margin:0 auto;display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;padding-top:24px;border-top:1px solid rgba(184,144,42,.1);}
.dk-footer-copy{font-size:.7rem;color:rgba(255,255,255,.25);letter-spacing:.06em;}
.dk-footer-copy span{color:rgba(184,144,42,.5);}
.dk-footer-powered-link{font-family:var(--fd);font-style:italic;font-size:.92rem;font-weight:700;color:var(--gold3);letter-spacing:.02em;transition:color .2s;}
.dk-footer-powered-link:hover{color:var(--gold);text-decoration:underline;text-underline-offset:3px;}
@media(max-width:900px){.dk-footer-grid{grid-template-columns:1fr 1fr;gap:28px;}}
@media(max-width:540px){
  .dk-footer-grid{grid-template-columns:repeat(3,1fr);gap:20px 14px;}
  .dk-footer-brand{grid-column:1/-1;margin-bottom:8px;}
  .dk-footer-bottom{flex-direction:column;align-items:center;text-align:center;}
  .dk-footer-links a,.dk-footer-ct-item{font-size:.7rem;}
  .dk-footer-col-title{font-size:.56rem;}
}

/* ══ SCROLL TO TOP ══ */
.dk-scroll-top{position:fixed;bottom:28px;right:28px;width:46px;height:46px;border-radius:50%;background:linear-gradient(135deg,var(--gold),var(--gold2));border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;box-shadow:0 6px 20px rgba(184,144,42,.4);opacity:0;transform:translateY(16px);transition:opacity .3s,transform .3s;z-index:400;}
.dk-scroll-top.vis{opacity:1;transform:none;}
.dk-scroll-top svg{width:18px;height:18px;stroke:#fff;fill:none;stroke-width:2.5;}

/* ══ TOAST ══ */
.dk-toast{position:fixed;bottom:80px;right:28px;background:var(--dark);color:var(--gold3);font-size:.82rem;font-weight:500;padding:10px 20px;border-radius:50px;border:1px solid var(--gold);opacity:0;pointer-events:none;transition:opacity .3s,transform .3s;transform:translateY(8px);z-index:9990;}
.dk-toast.show{opacity:1;transform:none;}

/* ══ GOLD POPUP OVERLAY ══ */
#dk-popup-overlay{display:none;position:fixed;inset:0;z-index:99999;background:rgba(15,10,2,.97);flex-direction:column;align-items:stretch;}
#dk-popup-bar{display:flex;align-items:center;justify-content:space-between;padding:12px 18px;background:rgba(184,144,42,.07);border-bottom:1px solid rgba(184,144,42,.22);flex-shrink:0;gap:10px;}
#dk-popup-title{font-family:var(--fd);font-size:.95rem;font-weight:700;font-style:italic;color:rgba(255,255,255,.9);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;flex:1;}
#dk-popup-newwin{display:inline-flex;align-items:center;gap:6px;padding:7px 14px;border-radius:8px;background:rgba(184,144,42,.15);color:var(--gold3);font-size:.78rem;font-weight:600;text-decoration:none;border:1px solid rgba(184,144,42,.3);transition:.2s;}
#dk-popup-newwin:hover{background:rgba(184,144,42,.28);}
#dk-popup-close{display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:8px;background:rgba(239,68,68,.15);border:1px solid rgba(239,68,68,.3);color:#f87171;cursor:pointer;font-size:1.1rem;transition:.2s;}
#dk-popup-close:hover{background:rgba(239,68,68,.3);}
#dk-popup-body{flex:1;overflow:hidden;position:relative;min-height:0;display:flex;align-items:center;justify-content:center;}
#dk-popup-iframe{display:none;width:100%;height:100%;border:none;background:#000;}
#dk-popup-video{display:none;max-width:100%;max-height:100%;background:#000;}
#dk-popup-image{display:none;max-width:100%;max-height:100%;object-fit:contain;border-radius:10px;box-shadow:0 20px 60px rgba(0,0,0,.5);}
#dk-popup-card{display:none;flex-direction:column;align-items:center;gap:0;width:100%;max-width:520px;border-radius:20px;overflow:hidden;box-shadow:0 32px 80px rgba(0,0,0,.7);}
#dk-popup-thumb{width:100%;height:260px;background:linear-gradient(135deg,#1a1108,#3d2c10);position:relative;overflow:hidden;flex-shrink:0;}
#dk-popup-thumb-iframe{width:200%;height:200%;transform:scale(.5);transform-origin:top left;border:none;pointer-events:none;position:absolute;top:0;left:0;}
#dk-popup-thumb-overlay{position:absolute;inset:0;background:linear-gradient(to bottom,rgba(0,0,0,0) 50%,rgba(15,10,2,1) 100%);}
#dk-popup-card-info{width:100%;background:#1a1108;border:1px solid rgba(184,144,42,.2);border-top:none;padding:26px 30px 30px;display:flex;flex-direction:column;gap:14px;}
#dk-popup-card-title{font-family:var(--fd);font-size:1.25rem;font-weight:700;font-style:italic;color:#fff;line-height:1.3;}
#dk-popup-card-url{font-size:.76rem;color:rgba(255,255,255,.3);font-family:monospace;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
#dk-popup-card-btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;padding:13px 26px;border-radius:50px;background:linear-gradient(135deg,var(--gold),var(--gold2));color:#fff;font-size:.85rem;font-weight:700;text-decoration:none;border:none;cursor:pointer;box-shadow:0 8px 24px rgba(184,144,42,.4);transition:.2s;}
#dk-popup-card-btn:hover{opacity:.88;transform:translateY(-2px);}
#dk-popup-loading{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:16px;background:rgba(15,10,2,.92);pointer-events:none;transition:opacity .3s;}
#dk-popup-spinner{width:40px;height:40px;border-radius:50%;border:3px solid rgba(184,144,42,.18);border-top-color:var(--gold2);animation:dkSpin .9s linear infinite;}
@keyframes dkSpin{to{transform:rotate(360deg)}}
@keyframes dkFadeIn{from{opacity:0;transform:scale(.97)}to{opacity:1;transform:scale(1)}}
#dk-popup-card.visible{animation:dkCardIn .35s var(--ease) both;}
@keyframes dkCardIn{from{opacity:0;transform:translateY(28px)}to{opacity:1;transform:none}}

/* ══ LIGHTBOX ══ */
.lbox{display:none;position:fixed;inset:0;z-index:900;background:rgba(10,7,2,.94);align-items:center;justify-content:center;}
.lbox.open{display:flex;}
.lbox-in{position:relative;max-width:90vw;max-height:90vh;display:flex;align-items:center;justify-content:center;}
.lbox-close{position:fixed;top:16px;right:20px;background:none;border:none;cursor:pointer;color:rgba(255,255,255,.6);font-size:1.5rem;transition:color .2s;}
.lbox-close:hover{color:#fff;}
.lbox-nav{position:fixed;top:50%;transform:translateY(-50%);background:rgba(184,144,42,.2);border:1.5px solid rgba(184,144,42,.3);border-radius:50%;width:42px;height:42px;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#fff;transition:background .2s;}
.lbox-nav.prev{left:12px;}.lbox-nav.next{right:12px;}
.lbox-nav:hover{background:rgba(184,144,42,.5);}
.lbox-img img{max-width:90vw;max-height:85vh;object-fit:contain;border-radius:var(--r-sm);}
.lbox-ctr{position:fixed;bottom:20px;left:50%;transform:translateX(-50%);font-size:.75rem;color:rgba(255,255,255,.5);letter-spacing:.12em;}

/* ══ RESPONSIVE NAV ══ */
@media(max-width:768px){.nav-links{display:none;}.nav-burger{display:flex;}}

/* ══ LANGUES — ORBITE DORÉE ══ */
.dk-lang-orbit-section{
  background:linear-gradient(135deg,#1a1006 0%,#2a1a08 30%,#3a2410 60%,#1f1508 100%);
  position:relative;overflow:hidden;
  padding:clamp(80px,10vw,120px) clamp(20px,6vw,80px);
}
.dk-orbit-watermark{
  position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);
  font-size:clamp(60px,14vw,180px);font-weight:700;letter-spacing:-.06em;
  text-transform:uppercase;white-space:nowrap;pointer-events:none;user-select:none;
  line-height:1;z-index:1;font-family:var(--fd);
  background:linear-gradient(105deg,rgba(255,255,255,.03) 0%,rgba(255,255,255,.03) 38%,rgba(184,144,42,.60) 46%,rgba(220,190,100,.90) 50%,rgba(184,144,42,.60) 54%,rgba(255,255,255,.03) 62%,rgba(255,255,255,.03) 100%);
  background-size:250% 100%;
  -webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;
  animation:dkWmShimmer 5s linear infinite;
}
@keyframes dkWmShimmer{0%{background-position:140% 0}100%{background-position:-40% 0}}
.dk-orbit-inner{position:relative;z-index:2;max-width:1100px;margin:0 auto;}
.dk-orbit-head{text-align:center;margin-bottom:clamp(32px,5vw,52px);}
.dk-orbit-badge{
  display:inline-flex;align-items:center;gap:7px;
  background:rgba(184,144,42,.14);border:1px solid rgba(184,144,42,.35);
  border-radius:100px;padding:6px 18px;font-size:.7rem;font-weight:700;
  letter-spacing:.12em;text-transform:uppercase;color:var(--gold3);margin-bottom:18px;
}
.dk-orbit-badge-dot{width:5px;height:5px;border-radius:50%;background:var(--gold2);animation:dkBlink 1.6s ease-in-out infinite;}
@keyframes dkBlink{0%,100%{opacity:1}50%{opacity:.25}}
.dk-orbit-title{font-family:var(--fd);font-size:clamp(2rem,5vw,3.5rem);font-weight:700;line-height:1.05;color:#fff;margin-bottom:12px;}
.dk-orbit-title em{font-style:italic;background:linear-gradient(135deg,var(--gold),var(--gold3));-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;}
.dk-orbit-sub{font-size:.96rem;color:rgba(255,255,255,.42);line-height:1.75;max-width:420px;margin:0 auto;}
/* Container orbital */
.dk-orbit-container{position:relative;width:100%;max-width:680px;height:420px;margin:0 auto;}
/* Soleil */
.dk-orbit-sun{
  position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);
  width:88px;height:88px;border-radius:50%;overflow:hidden;
  background:radial-gradient(circle,rgba(184,144,42,.95) 0%,rgba(120,80,10,.6) 65%,transparent 100%);
  box-shadow:0 0 0 16px rgba(184,144,42,.07),0 0 60px rgba(184,144,42,.50),0 0 110px rgba(184,144,42,.18);
  border:2px solid rgba(184,144,42,.50);z-index:10;
  animation:dkSunPulse 3.5s ease-in-out infinite;
}
@keyframes dkSunPulse{0%,100%{box-shadow:0 0 0 16px rgba(184,144,42,.07),0 0 60px rgba(184,144,42,.5),0 0 110px rgba(184,144,42,.18)}50%{box-shadow:0 0 0 22px rgba(184,144,42,.10),0 0 80px rgba(184,144,42,.65),0 0 140px rgba(184,144,42,.22)}}
.dk-orbit-sun img{width:100%;height:100%;object-fit:cover;object-position:top;}
.dk-orbit-sun-init{width:100%;height:100%;display:flex;align-items:center;justify-content:center;}
.dk-orbit-sun-init .dk-photo-ph-icon-fill svg{stroke:rgba(255,255,255,.9);}

/* ══ PHOTOS DÉFILANTES (après Langues) ══ */
.dk-scroll-bands{overflow:hidden;position:relative;padding:40px 0;background:var(--cream2);}
.dk-scroll-bands::before,.dk-scroll-bands::after{content:'';position:absolute;top:0;bottom:0;width:120px;z-index:2;pointer-events:none;}
.dk-scroll-bands::before{left:0;background:linear-gradient(90deg,var(--cream2),transparent);}
.dk-scroll-bands::after{right:0;background:linear-gradient(-90deg,var(--cream2),transparent);}
.dk-scroll-band{display:flex;gap:14px;margin-bottom:14px;width:max-content;}
.dk-scroll-band.fwd{animation:dkScrollRight 28s linear infinite;}
.dk-scroll-band.rev{animation:dkScrollLeft 32s linear infinite;}
.dk-scroll-band-img{width:250px;height:145px;border-radius:var(--r);background:var(--cream3);border:1px solid var(--border);overflow:hidden;flex-shrink:0;position:relative;}
.dk-scroll-band-ph{width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:var(--cream3);}
.dk-scroll-band-ph svg{width:34px;height:34px;stroke:rgba(184,144,42,.4);}
.dk-scroll-band-img img{width:100%;height:100%;object-fit:cover;transition:transform .6s var(--ease);}
.dk-scroll-band-img:hover img{transform:scale(1.05);}
.dk-scroll-band-label{position:absolute;bottom:0;left:0;right:0;padding:10px 12px;background:linear-gradient(to top,rgba(26,18,9,.75),transparent);font-size:.74rem;font-weight:700;color:#fff;}
@keyframes dkScrollRight{from{transform:translateX(0)}to{transform:translateX(-50%)}}
@keyframes dkScrollLeft{from{transform:translateX(-50%)}to{transform:translateX(0)}}
@media(max-width:640px){.dk-scroll-band-img{width:180px;height:110px;}}
/* Squelette */
.dk-orbit-skeleton{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;z-index:0;pointer-events:none;transition:opacity .45s ease;}
.dk-orbit-skel-ring{position:absolute;width:62%;aspect-ratio:1;border-radius:50%;border:1.5px dashed rgba(184,144,42,.28);animation:dkSkelPulse 1.8s ease-in-out infinite;}
.dk-orbit-skel-ring-2{width:38%;animation-delay:.3s;border-color:rgba(212,184,106,.20);}
@keyframes dkSkelPulse{0%,100%{opacity:.3;transform:scale(.94)}50%{opacity:.75;transform:scale(1)}}
/* Nœuds orbit — style pilule crème/or, volontairement différent des cartes sombres de Nova */
.dk-orbit-node{
  position:absolute;
  background:linear-gradient(135deg,var(--cream) 0%,var(--cream3) 100%);
  border:1.5px solid var(--gold3);border-radius:100px;
  padding:9px 18px 9px 14px;font-size:.75rem;font-weight:700;
  color:var(--dark);white-space:nowrap;
  box-shadow:0 6px 20px rgba(80,60,20,.18),inset 0 1px 0 rgba(255,255,255,.7);
  pointer-events:none;display:flex;align-items:center;gap:8px;
  font-family:var(--fb);
}
.dk-orbit-node::before{
  content:'';width:6px;height:6px;border-radius:50%;background:linear-gradient(135deg,var(--gold),var(--gold3));
  flex-shrink:0;box-shadow:0 0 6px var(--gold2);
}
.dk-orbit-ring-svg{position:absolute;top:0;left:0;width:100%;height:100%;pointer-events:none;z-index:1;overflow:visible;}
@media(max-width:640px){
  .dk-orbit-container{height:300px;}
  .dk-orbit-sun{width:60px;height:60px;}
}
@media(max-width:440px){.dk-orbit-container{height:250px;}}
</style>
</head>
<body><script>document.body.classList.add('js-on');</script>

<div id="pbar" style="width:0"></div>

<!-- Mobile menu -->
<div class="mnav" id="mnav">
  <?php if ($bio): ?><a href="#about" onclick="closeMN()">À propos</a><?php endif; ?>
  <?php if (!empty($portfolio['competences'])): ?><a href="#competences" onclick="closeMN()">Compétences</a><?php endif; ?>
  <?php if (!empty($portfolio['langues'])): ?><a href="#langues" onclick="closeMN()">Langues</a><?php endif; ?>
  <?php if (!empty($portfolio['formations']) || !empty($portfolio['experiences'])): ?><a href="#parcours" onclick="closeMN()">Parcours</a><?php endif; ?>
  <?php if (!empty($portfolio['pourquoi_moi'])): ?><a href="#why" onclick="closeMN()">Atouts</a><?php endif; ?>
  <?php if (!empty($portfolio['projets'])): ?><a href="#projets" onclick="closeMN()">Projets</a><?php endif; ?>
  <?php if (!empty($portfolio['services'])): ?><a href="#services" onclick="closeMN()">Services</a><?php endif; ?>
  <?php if (!empty($portfolio['formations_proposees'])): ?><a href="#formations" onclick="closeMN()">Formations</a><?php endif; ?>
  <?php if (!empty($portfolio['temoignages'])): ?><a href="#temoignages" onclick="closeMN()">Témoignages</a><?php endif; ?>
  <?php if (!empty($portfolio['faq'])): ?><a href="#faq" onclick="closeMN()">FAQ</a><?php endif; ?>
  <a href="#contact" onclick="closeMN()">Contact</a>
</div>

<nav class="nav" id="nav">
  <div class="nav-logo"><?php $p=explode(' ',trim($fullName),2);echo htmlspecialchars($p[0]??'');if(!empty($p[1]))echo ' <em>'.htmlspecialchars($p[1]).'</em>'; ?></div>
  <div class="nav-links">
    <?php if ($bio): ?><a href="#about" data-section="about">À propos</a><?php endif; ?>
    <?php if (!empty($portfolio['competences'])): ?><a href="#competences" data-section="competences">Compétences</a><?php endif; ?>
    <?php if (!empty($portfolio['langues'])): ?><a href="#langues" data-section="langues">Langues</a><?php endif; ?>
    <?php if (!empty($portfolio['formations']) || !empty($portfolio['experiences'])): ?><a href="#parcours" data-section="parcours">Parcours</a><?php endif; ?>
    <?php if (!empty($portfolio['pourquoi_moi'])): ?><a href="#why" data-section="why">Atouts</a><?php endif; ?>
    <?php if (!empty($portfolio['projets'])): ?><a href="#projets" data-section="projets">Projets</a><?php endif; ?>
    <?php if (!empty($portfolio['services'])): ?><a href="#services" data-section="services">Services</a><?php endif; ?>
    <?php if (!empty($portfolio['formations_proposees'])): ?><a href="#formations" data-section="formations">Formations</a><?php endif; ?>
    <?php if (!empty($portfolio['temoignages'])): ?><a href="#temoignages" data-section="temoignages">Avis</a><?php endif; ?>
    <?php if (!empty($portfolio['faq'])): ?><a href="#faq" data-section="faq">FAQ</a><?php endif; ?>
    <a href="#contact" class="nav-cta" data-section="contact">Contact</a>
  </div>
  <div class="nav-burger" id="burger" onclick="toggleMN()"><span></span><span></span><span></span></div>
</nav>

<!-- ═══════════ HERO ═══════════ -->
<section class="dk-hero" id="hero">
  <div class="dk-hero-inner">
    <!-- Content -->
    <div class="dk-hero-content">
      <div class="dk-hero-badge dk-anim"><div class="dk-hero-badge-dot"></div><div class="dk-hero-badge-text"><?= $loc ?: 'Portfolio Professionnel' ?></div></div>
      <div class="dk-hero-ornament dk-anim d1"><div class="dk-hero-ornament-line"></div><div class="dk-hero-ornament-gem"></div><div class="dk-hero-ornament-line r"></div></div>
      <h1 class="dk-hero-name dk-anim d2">
        <?php $p=explode(' ',trim($fullName),2);echo htmlspecialchars($p[0]??'');if(!empty($p[1]))echo '<br><em>'.htmlspecialchars($p[1]).'</em>'; ?>
      </h1>
      <?php if ($titre): ?><div class="dk-hero-script dk-anim d3"><?= $titre ?></div><?php endif; ?>
      <?php if ($bio): ?><p class="dk-hero-bio dk-anim d3"><?= nl2br($bio) ?></p><?php endif; ?>
      <div class="dk-hero-actions dk-anim d4">
        <?php if($email||$phone||$whatsapp): ?>
        <a href="#contact" class="btn-gold">
          <svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
          Travailler ensemble
        </a>
        <?php endif; ?>
        <?php if(!empty($portfolio['projets'])): ?>
        <a href="#projets" class="btn-outline-gold">Voir mes projets <svg viewBox="0 0 24 24"><path d="M5 12h14M12 5l7 7-7 7"/></svg></a>
        <?php endif; ?>
      </div>
      <?php $stats=array_filter([!empty($nbAns)?['n'=>(int)$nbAns.'+','l'=>"Ans d'exp."]:null,!empty($nbProjets)?['n'=>(int)$nbProjets.'+','l'=>'Projets']:null,!empty($nbClients)?['n'=>(int)$nbClients.'+','l'=>'Clients']:null,trim((string)($portfolio['stat_custom']??''))!==''?['n'=>'<span style="font-size:.55em;line-height:1.3;display:inline-block">'.htmlspecialchars($portfolio['stat_custom']).'</span>','l'=>'Bonus']:null]); if($stats): ?>
      <div class="dk-hero-stats dk-anim d5">
        <?php foreach($stats as $s): ?><div><div class="dk-hero-stat-num"><?= $s['n'] ?></div><div class="dk-hero-stat-lbl"><?= $s['l'] ?></div></div><?php endforeach; ?>
      </div>
      <?php endif; ?>
      <?php if($facebook||$instagram||$linkedin||$github): ?>
      <div class="dk-hero-socials dk-anim d5">
        <?php if($facebook): ?><a href="<?= htmlspecialchars($facebook) ?>" target="_blank" rel="noopener" class="dk-hero-social"><svg viewBox="0 0 24 24"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg></a><?php endif; ?>
        <?php if($instagram): ?><a href="<?= htmlspecialchars($instagram) ?>" target="_blank" rel="noopener" class="dk-hero-social"><svg viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a><?php endif; ?>
        <?php if($linkedin): ?><a href="<?= htmlspecialchars($linkedin) ?>" target="_blank" rel="noopener" class="dk-hero-social"><svg viewBox="0 0 24 24"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6zM2 9h4v12H2z"/><circle cx="4" cy="4" r="2"/></svg></a><?php endif; ?>
        <?php if($github): ?><a href="<?= htmlspecialchars($github) ?>" target="_blank" rel="noopener" class="dk-hero-social"><svg viewBox="0 0 24 24"><path d="M9 19c-5 1.5-5-2.5-7-3m14 6v-3.87a3.37 3.37 0 00-.94-2.61c3.14-.35 6.44-1.54 6.44-7A5.44 5.44 0 0020 4.77 5.07 5.07 0 0019.91 1S18.73.65 16 2.48a13.38 13.38 0 00-7 0C6.27.65 5.09 1 5.09 1A5.07 5.07 0 005 4.77a5.44 5.44 0 00-1.5 3.78c0 5.42 3.3 6.61 6.44 7A3.37 3.37 0 009 18.13V22"/></svg></a><?php endif; ?>
      </div>
      <?php endif; ?>
      <div class="dk-hero-scroll dk-anim d6"><div class="dk-scroll-line"></div><span>Défiler</span></div>
    </div>
    <!-- Photo -->
    <div class="dk-hero-img-wrap dk-anim d2">
      <div class="dk-hero-img-frame">
        <?php if($photoPath): ?><img src="<?= htmlspecialchars($photoPath) ?>" alt="<?= $fullName ?>"><?php else: ?><div class="dk-hero-img-ph"><span class="dk-photo-ph-icon" title="Une photo peut être ajoutée ici"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></span></div><?php endif; ?>
      </div>
      <?php if($titre): ?><div class="dk-hero-tag"><?= mb_strtoupper($titre) ?></div><?php endif; ?>
    </div>
  </div>
</section>

<div class="dk-stripe"></div>

<!-- ═══════════ À PROPOS ═══════════ -->
<?php if ($bio): ?>
<section class="dk-section" style="background:var(--cream3)" id="about">
  <div class="dk-inner">
    <div class="dk-about-grid">
      <div class="reveal-l">
        <div class="dk-about-photo-wrap">
          <?php if(!empty($portfolio['photo_path'])): ?><img src="/<?= htmlspecialchars($portfolio['photo_path']) ?>" alt="<?= $fullName ?>">
          <?php else: ?><div class="dk-about-photo-ph"><span class="dk-photo-ph-icon" title="Une photo peut être ajoutée ici"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></span></div><?php endif; ?>
          <?php if($nbAns): ?><div class="dk-about-accent"><strong><?= (int)$nbAns ?></strong><span>ans exp.</span></div><?php endif; ?>
        </div>
      </div>
      <div class="reveal-r">
        <div class="s-label"><div class="s-label-line"></div>À propos</div>
        <h2 class="s-title" style="margin-bottom:18px;font-size:clamp(2rem,4.5vw,3.4rem)">Qui <em>suis-je</em>&nbsp;?</h2>
        <div class="dk-about-ornament"><div class="dk-about-ornament-line"></div><div class="dk-about-ornament-gem"></div></div>
        <p class="dk-about-bio"><?= nl2br($bio) ?></p>
        <?php if($loc): ?><p class="dk-about-loc"><svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg><?= $loc ?></p><?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<div class="dk-stripe"></div>

<!-- ═══════════ COMPÉTENCES ═══════════ -->
<?php if (!empty($portfolio['competences'])): ?>
<section class="dk-section" style="background:var(--cream2)" id="competences">
  <div class="dk-inner">
    <div class="reveal" style="margin-bottom:clamp(32px,5vw,52px)">
      <div class="s-label"><div class="s-label-line"></div>Mon savoir-faire</div>
      <h2 class="s-title" style="margin-bottom:0">Mes <em>Compétences</em></h2>
    </div>
    <?php
    $_dkSko = [];
    foreach($portfolio['competences'] as $_c3){
      $_sn3 = _skd($_c3); if(!$_sn3) continue;
      $_niv3 = is_array($_c3) ? ($_c3['niveau'] ?? '') : '';
      $_pct3 = match(strtolower((string)$_niv3)){
        'débutant','beginner'=>30,
        'intermédiaire','intermediate'=>60,
        'avancé','advanced','confirmé'=>80,
        'expert'=>95,
        default=>72
      };
      $_dkSko[] = ['name'=>$_sn3,'pct'=>$_pct3];
    }
    ?>
    <div class="dk-sko-wrap reveal" id="dkSkoWrap">
      <div class="dk-sko-photo">
        <?php if($photoPath): ?>
        <img src="<?= htmlspecialchars($photoPath) ?>" alt="<?= $fullName ?>" loading="lazy">
        <?php else: ?><div class="dk-sko-init"><span class="dk-photo-ph-icon-fill" title="Une photo peut être ajoutée ici"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></span></div><?php endif; ?>
      </div>
      <div class="dk-sko-arc" id="dkSkoArc">
        <?php foreach($_dkSko as $_idx3 => $_sk3): ?>
        <div class="dk-sko-card<?= $_idx3 % 2 ? ' alt' : '' ?>" data-idx="<?= $_idx3 ?>">
          <span class="dk-sko-dot"></span>
          <div class="dk-sko-body">
            <div class="dk-sko-name"><?= htmlspecialchars($_sk3['name']) ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<div class="dk-stripe"></div>

<!-- ═══════════ LANGUES — ORBITE DORÉE ═══════════ -->
<?php if (!empty($portfolio['langues'])): ?>
<section class="dk-lang-orbit-section" id="langues">
  <!-- Filigrane fond -->
  <div class="dk-orbit-watermark"><?= mb_strtoupper($heroFirst) ?></div>
  <div class="dk-orbit-inner">
    <!-- En-tête -->
    <div class="dk-orbit-head reveal">
      <div class="dk-orbit-badge"><div class="dk-orbit-badge-dot"></div>Communication</div>
      <h2 class="dk-orbit-title">Langues <em>Parlées</em></h2>
      <p class="dk-orbit-sub">Des ponts linguistiques pour collaborer sans frontières.</p>
    </div>
    <!-- Container orbite -->
    <div class="dk-orbit-container reveal" id="dkOrbitWrap">
      <div class="dk-orbit-skeleton" id="dkOrbitSkeleton">
        <div class="dk-orbit-skel-ring"></div>
        <div class="dk-orbit-skel-ring dk-orbit-skel-ring-2"></div>
      </div>
      <!-- Soleil central : initiales ou photo -->
      <div class="dk-orbit-sun" id="dkOrbitSun">
        <?php if($photoPath): ?>
        <img src="<?= htmlspecialchars($photoPath) ?>" alt="<?= $fullName ?>">
        <?php else: ?><div class="dk-orbit-sun-init"><span class="dk-photo-ph-icon-fill" title="Une photo peut être ajoutée ici"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></span></div><?php endif; ?>
      </div>
    </div>
  </div>
  <!-- Data langues pour JS -->
  <script>
  const DK_LANGS = <?php
    $ldata = [];
    foreach($portfolio['langues'] as $l) {
      $ln = _lnd($l);
      if($ln) $ldata[] = $ln;
    }
    echo json_encode($ldata, JSON_UNESCAPED_UNICODE);
  ?>;
  </script>
</section>
<?php endif; ?>

<?php if (!empty($portfolio['projets'])): ?>
<!-- ══════════ PHOTOS DÉFILANTES ══════════ -->
<div class="dk-scroll-bands">
  <?php
  $projsDk = array_values(array_filter($portfolio['projets'], fn($p) => !empty($p['titre']) || !empty($p['photos']) || !empty($p['lien_video']) || !empty($p['video_path']) || !empty($p['lien_projet'])));
  $dkImgs1 = []; $dkImgs2 = [];
  foreach ($projsDk as $i => $p) {
    $img = !empty($p['photos']) ? $p['photos'][0] : null;
    if ($i % 2 === 0) $dkImgs1[] = ['img'=>$img,'titre'=>$p['titre'] ?? ''];
    else $dkImgs2[] = ['img'=>$img,'titre'=>$p['titre'] ?? ''];
  }
  while (count($dkImgs1) < 5) $dkImgs1 = array_merge($dkImgs1, $dkImgs1 ?: [['img'=>null,'titre'=>$fullName]]);
  while (count($dkImgs2) < 5) $dkImgs2 = array_merge($dkImgs2, $dkImgs2 ?: [['img'=>null,'titre'=>$fullName]]);
  $dkD1 = array_merge($dkImgs1,$dkImgs1); $dkD2 = array_merge($dkImgs2,$dkImgs2);
  ?>
  <div class="dk-scroll-band fwd">
    <?php foreach($dkD1 as $it): ?>
    <div class="dk-scroll-band-img">
      <?php if($it['img']): ?><img src="/<?= htmlspecialchars($it['img']) ?>" alt="" loading="lazy"><?php else: ?><div class="dk-scroll-band-ph" title="Une photo peut être ajoutée ici"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div><?php endif; ?>
      <div class="dk-scroll-band-label"><?= htmlspecialchars($it['titre'] ?: 'Réalisation') ?></div>
    </div>
    <?php endforeach; ?>
  </div>
  <div class="dk-scroll-band rev">
    <?php foreach($dkD2 as $it): ?>
    <div class="dk-scroll-band-img">
      <?php if($it['img']): ?><img src="/<?= htmlspecialchars($it['img']) ?>" alt="" loading="lazy"><?php else: ?><div class="dk-scroll-band-ph" title="Une photo peut être ajoutée ici"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div><?php endif; ?>
      <div class="dk-scroll-band-label"><?= htmlspecialchars($it['titre'] ?: 'Réalisation') ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<div class="dk-stripe"></div>

<!-- ═══════════ PARCOURS ═══════════ -->
<?php if (!empty($portfolio['formations']) || !empty($portfolio['experiences'])): ?>
<section class="dk-section" style="background:var(--cream2)" id="parcours">
  <div class="dk-inner">
    <div class="reveal" style="margin-bottom:40px">
      <div class="s-label"><div class="s-label-line"></div>Mon historique</div>
      <h2 class="s-title" style="margin-bottom:0">Mon <em>Parcours</em></h2>
    </div>
    <div class="dk-parcours-cols">
      <!-- Expériences -->
      <?php if(!empty($portfolio['experiences'])): ?>
      <div class="reveal-l">
        <div class="dk-parcours-col-title">Expériences</div>
        <div class="dk-timeline" id="tl-e">
          <?php foreach($portfolio['experiences'] as $e): if(empty($e['lieu']))continue; ?>
          <div class="dk-tl-item">
            <div class="dk-tl-dot"></div>
            <?php if(!empty($e['duree'])): ?><div class="dk-tl-period"><?= htmlspecialchars($e['duree']) ?></div><?php endif; ?>
            <div class="dk-tl-title"><?= htmlspecialchars($e['lieu']) ?></div>
            <?php if(!empty($e['description'])): ?><div class="dk-tl-desc"><?= nl2br(htmlspecialchars($e['description'])) ?></div><?php endif; ?>
            <?php if(!empty($e['attestation'])): ?><span class="dk-tl-badge">Attestation : <?= htmlspecialchars($e['attestation']) ?></span><?php endif; ?>
            <?php if(!empty($e['attestation_image'])): ?><div class="dk-tl-media" onclick="dkOpenPopup(<?= htmlspecialchars(json_encode('/' . (string) $e['attestation_image']), ENT_QUOTES) ?>,'Attestation','image')"><img src="/<?= htmlspecialchars($e['attestation_image']) ?>" alt="Attestation" loading="lazy"></div>
            <?php elseif(!empty($e['attestation'])): ?><div class="dk-tl-media-ph"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div><?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
      <!-- Formations -->
      <?php if(!empty($portfolio['formations'])): ?>
      <div class="reveal-r">
        <div class="dk-parcours-col-title">Formations</div>
        <div class="dk-timeline" id="tl-f">
          <?php foreach($portfolio['formations'] as $f): if(empty($f['filiere']))continue; ?>
          <div class="dk-tl-item">
            <div class="dk-tl-dot"></div>
            <?php if(!empty($f['annee'])): ?><div class="dk-tl-period"><?= htmlspecialchars($f['annee']) ?></div><?php endif; ?>
            <div class="dk-tl-title"><?= htmlspecialchars($f['filiere']) ?></div>
            <?php if(!empty($f['ecole'])): ?><div class="dk-tl-org"><?= htmlspecialchars($f['ecole']) ?></div><?php endif; ?>
            <?php if(!empty($f['diplome'])): ?><span class="dk-tl-badge"><?= htmlspecialchars($f['diplome']) ?></span><?php endif; ?>
            <?php if(!empty($f['diplome_image'])): ?><div class="dk-tl-media" onclick="dkOpenPopup(<?= htmlspecialchars(json_encode('/' . (string) $f['diplome_image']), ENT_QUOTES) ?>,'Diplôme','image')"><img src="/<?= htmlspecialchars($f['diplome_image']) ?>" alt="Diplôme" loading="lazy"></div>
            <?php elseif(!empty($f['diplome'])): ?><div class="dk-tl-media-ph"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div><?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<div class="dk-stripe"></div>

<!-- ═══════════ POURQUOI MOI ═══════════ -->
<?php if (!empty($portfolio['pourquoi_moi'])): ?>
<section class="dk-section" style="background:var(--cream3)" id="why">
  <div class="dk-inner">
    <div class="reveal" style="margin-bottom:clamp(32px,5vw,52px)">
      <div class="s-label"><div class="s-label-line"></div>Mes engagements</div>
      <h2 class="s-title" style="margin-bottom:10px">Pourquoi me <em>choisir</em>&nbsp;?</h2>
      <div class="s-divider"></div>
      <p style="font-size:.95rem;color:var(--mid);max-width:520px;line-height:1.75">Des engagements concrets et une relation fondée sur la confiance et les résultats.</p>
    </div>
    <div class="dk-why-grid">
      <?php foreach($portfolio['pourquoi_moi'] as $i=>$item):
        $wt=is_array($item)?($item['titre']??$item['texte']??$item['raison']??''):(string)$item;
        $wd=is_array($item)?($item['description']??''):'';
        if(!$wt)continue;
      ?>
      <div class="dk-why-card reveal d<?= min($i+1,5) ?>">
        <div class="dk-why-top">
          <div class="dk-why-num"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></div>
          <div class="dk-why-icon"><svg viewBox="0 0 24 24"><?= $svgIcons[$i%count($svgIcons)] ?></svg></div>
        </div>
        <div class="dk-why-title"><?= htmlspecialchars($wt) ?></div>
        <?php if($wd): ?><div class="dk-why-desc"><?= htmlspecialchars(mb_substr($wd,0,140)) ?></div><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<div class="dk-stripe"></div>

<!-- ═══════════ PROJETS ═══════════ -->
<?php if (!empty($portfolio['projets'])): ?>
<section class="dk-section" style="background:var(--cream2)" id="projets">
  <div class="dk-inner" style="margin-bottom:clamp(28px,4vw,48px)">
    <div class="reveal">
      <div class="s-label"><div class="s-label-line"></div>Portfolio</div>
      <h2 class="s-title" style="margin-bottom:0">Mes <em>Réalisations</em></h2>
    </div>
  </div>
  <div class="dk-stack-wrap">
    <?php $PALL=[]; $PV2=$pvids; ?>
    <?php foreach(array_slice($portfolio['projets'],0,9) as $i=>$proj):
      $pn=is_array($proj)?($proj['titre']??$proj['nom']??''):(string)$proj;
      $pd=is_array($proj)?($proj['description']??''):'';
      $pt=is_array($proj)?($proj['type']??$proj['categorie']??''):'';
      $pu=is_array($proj)?trim($proj['lien_projet']??$proj['url']??$proj['lien']??''):'';
      $pv=is_array($proj)?trim($proj['lien_video']??''):'';
      if(empty($pv)&&!empty($proj['video_path']))$pv='/'.ltrim($proj['video_path'],'/');
      $photos=is_array($proj)&&!empty($proj['photos'])&&is_array($proj['photos'])?$proj['photos']:[];
      /* Vidéo : YouTube, Vimeo, Facebook, Instagram, TikTok, Drive... ou fichier envoyé */
      $pvInfo=$pv!==''?pf_video_info($pv):null;
      $pvUrl=$pv!==''?pf_video_url($pv):'';
      $pvVert=$pvInfo&&(!empty($pvInfo['vertical'])||preg_match('#youtube\.com/shorts/#i',$pv));
      $PALL[]=array_map(fn($x)=>'/'.$x,$photos);
      $mosaicPhotos=array_map(fn($ph)=>'/'.$ph,array_slice($photos,0,5));
      $mc=count($mosaicPhotos);
      if(!$pn && !$photos && !$pv && !$pu)continue;
      $topOff=min($i*48,5*48);
    ?>
    <div class="dk-stack-outer">
      <div class="dk-stack-item" style="top:<?= $topOff ?>px;z-index:<?= $i+1 ?>">
        <!-- Media -->
        <div class="dk-stack-media-col">
          <?php if($pvInfo): /* ── PRIORITÉ À LA VIDÉO (même avec des images) : lecture directe dans la carte, sans popup ── */ ?>
          <?= dk_video_card($pvInfo, ['title' => $pn, 'id' => 'dk-vp-'.$i, 'badge' => true]) ?>
          <?php else: ?>
          <div class="dk-mosaic dk-m<?= $mc ?>" style="width:100%;height:100%">
            <?php if($mc>0): foreach($mosaicPhotos as $mph): ?>
            <div class="dk-mosaic-item"><img src="<?= htmlspecialchars($mph) ?>" alt="<?= htmlspecialchars($pn) ?>" loading="lazy"></div>
            <?php endforeach; else: ?>
            <div class="dk-mosaic-ph" style="width:100%;height:100%"><svg viewBox="0 0 24 24" fill="none"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg></div>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        </div>
        <!-- Info -->
        <div class="dk-stack-info-col">
          <div class="dk-stack-title-bar">
            <span class="dk-stack-num"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></span>
            <?php if($pn): ?><span class="dk-stack-title-text"><?= htmlspecialchars($pn) ?></span><?php endif; ?>
            <?php if($pt): ?><span class="dk-stack-tag"><?= htmlspecialchars($pt) ?></span><?php endif; ?>
          </div>
          <div class="dk-stack-body">
            <div class="dk-stack-btns">
              <?php if(count($photos)>0): ?>
              <button type="button" class="dk-stack-btn" onclick="openLbox(<?= $i ?>,0)">
                <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>Photos
              </button>
              <?php endif; ?>
              <?php if($pvInfo): ?>
              <button type="button" class="dk-stack-btn" onclick="pfiPopup(document.getElementById('dk-vp-<?= $i ?>'))">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8" fill="currentColor" stroke="none"/></svg>Vidéo
              </button>
              <?php endif; ?>
              <?php if($pu): ?>
              <button type="button" class="dk-stack-btn" onclick="dkOpenPopup(<?= htmlspecialchars(json_encode($pu),ENT_QUOTES) ?>,<?= htmlspecialchars(json_encode($pn),ENT_QUOTES) ?>,'link')">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 010 20"/></svg>Site
              </button>
              <?php endif; ?>
            </div>
            <?php if($pd): ?><div class="dk-stack-desc"><?= nl2br(htmlspecialchars($pd)) ?></div><?php endif; ?>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<div class="dk-stripe"></div>

<!-- ═══════════ SERVICES ═══════════ -->
<?php if (!empty($portfolio['services'])): ?>
<section class="dk-section" style="background:var(--cream3)" id="services">
  <div class="dk-inner">
    <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:16px;margin-bottom:clamp(32px,5vw,52px)">
      <div class="reveal">
        <div class="s-label"><div class="s-label-line"></div>Ce que je propose</div>
        <h2 class="s-title" style="margin-bottom:0">Mes <em>Services</em></h2>
      </div>
      <?php if($email||$phone||$whatsapp): ?><a href="#contact" class="btn-gold reveal" style="align-self:flex-end">Demander un devis</a><?php endif; ?>
    </div>
    <div class="dk-svc-grid">
      <?php foreach($portfolio['services'] as $i=>$svc):
        $sn=is_array($svc)?($svc['nom']??$svc['titre']??''):(string)$svc;
        $sd=is_array($svc)?($svc['description']??''):'';
        $sp=is_array($svc)?($svc['prix']??''):'';
        $si=is_array($svc)?($svc['photo']??$svc['image']??''):'';
        if(!$sn)continue;
      ?>
      <div class="dk-svc-card reveal d<?= min($i+1,5) ?>">
        <div class="dk-svc-num"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></div>
        <?php if($si): ?><div class="dk-svc-img"><img src="/<?= htmlspecialchars(ltrim($si,'/')) ?>" alt="<?= htmlspecialchars($sn) ?>" loading="lazy"></div>
        <?php else: ?><div class="dk-svc-icon"><svg viewBox="0 0 24 24" stroke-width="2"><?= $svgIcons[$i%count($svgIcons)] ?></svg></div><?php endif; ?>
        <div class="dk-svc-name"><?= htmlspecialchars($sn) ?></div>
        <?php if($sd): ?><div class="dk-svc-desc"><?= htmlspecialchars(mb_substr($sd,0,120)) ?></div><?php endif; ?>
        <?php if($sp): ?><div class="dk-svc-price">À partir de <?= htmlspecialchars($sp) ?></div><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<div class="dk-stripe"></div>

<!-- ═══════════ FORMATIONS PROPOSÉES ═══════════ -->
<?php if (!empty($portfolio['formations_proposees'])): ?>
<section class="dk-section" style="background:var(--cream2)" id="formations">
  <div class="dk-inner">
    <div class="reveal" style="margin-bottom:clamp(32px,5vw,52px)">
      <div class="s-label"><div class="s-label-line"></div>Se former avec moi</div>
      <h2 class="s-title" style="margin-bottom:0">Mes <em>Formations</em> & Offres</h2>
    </div>
    <div class="dk-fp-grid">
      <?php foreach($portfolio['formations_proposees'] as $i=>$fp):
        if(empty($fp['titre']))continue;
        $fpImg=!empty($fp['image_data'])?(strpos($fp['image_data'],'uploads/')===0?'/'.ltrim($fp['image_data'],'/'):''):(!empty($fp['image_path'])?'/'.ltrim($fp['image_path'],'/'):'');
        $fpLien=$fp['lien']??$fp['lien_site']??$fp['lien_formation']??'';
      ?>
      <div class="dk-fp-card reveal d<?= min($i+1,5) ?>">
        <div class="dk-fp-img"<?php if($fpImg): ?> onclick="dkOpenPopup(<?= htmlspecialchars(json_encode((string) $fpImg), ENT_QUOTES) ?>,<?= htmlspecialchars(json_encode((string) $fp['titre']), ENT_QUOTES) ?>,'image')" style="cursor:pointer" role="button" tabindex="0" aria-label="Agrandir la photo"<?php endif; ?>>
          <?php if($fpImg): ?><img src="<?= htmlspecialchars($fpImg) ?>" alt="<?= htmlspecialchars($fp['titre']) ?>" loading="lazy">
          <?php else: ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg><?php endif; ?>
          <?php if(!empty($fp['prix'])): ?><div class="dk-fp-badge"><?= htmlspecialchars($fp['prix']) ?></div><?php endif; ?>
        </div>
        <div class="dk-fp-body">
          <div class="dk-fp-title"><?= htmlspecialchars($fp['titre']) ?></div>
          <?php if(!empty($fp['description'])): ?><div class="dk-fp-desc"><?= htmlspecialchars($fp['description']) ?></div><?php endif; ?>
          <div class="dk-fp-footer">
            <?php if(!empty($fp['prix'])): ?><span class="dk-fp-price"><?= htmlspecialchars($fp['prix']) ?></span><?php else: ?><span></span><?php endif; ?>
            <?php if($fpLien): ?><a href="<?= htmlspecialchars($fpLien) ?>" target="_blank" rel="noopener" class="dk-fp-btn">En savoir plus <svg viewBox="0 0 24 24" width="13" height="13" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg></a><?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<div class="dk-stripe"></div>

<!-- ═══════════ TÉMOIGNAGES ═══════════ -->
<?php if (!empty($portfolio['temoignages'])): ?>
<section class="dk-section" style="background:var(--cream3)" id="temoignages">
  <div class="dk-inner">
    <div class="dk-testi-header reveal">
      <div class="s-label" style="justify-content:center"><div class="s-label-line"></div>Ce qu'ils disent<div class="s-label-line" style="background:linear-gradient(90deg,var(--gold3),transparent)"></div></div>
      <h2 class="s-title" style="text-align:center;margin-bottom:10px">Avis <em>clients</em></h2>
      <div class="s-divider" style="margin:14px auto 18px"></div>
      <p>La satisfaction de mes clients est ma plus grande récompense.</p>
    </div>
    <div class="dk-testi-grid">
      <?php foreach($portfolio['temoignages'] as $i=>$t):
        if(empty($t['nom'])&&empty($t['texte']))continue;
        $tn=(int)($t['note']??5);$tnom=htmlspecialchars($t['nom']??'');$tposte=htmlspecialchars($t['poste']??'');$ttexte=htmlspecialchars($t['texte']??'');
        $tinit=$tnom?mb_strtoupper(mb_substr($t['nom']??'',0,1)):'C';
        $tpho='';$tpr=$t['photo']??($t['photo_path']??'');if(!empty($tpr))$tpho=strpos($tpr,'uploads/')===0?'/'.ltrim($tpr,'/'):$tpr;
        $tvid='';
        if(!empty($t['video_path']))$tvid='/'.ltrim($t['video_path'],'/');
        elseif(!empty($t['lien_video']))$tvid=pf_video_url($t['lien_video']);
        $tvInfo=$tvid?pf_video_info(!empty($t['video_path'])?$tvid:$t['lien_video']):null;
      ?>
      <div class="dk-testi-card reveal d<?= min($i+1,5) ?>">
        <div class="dk-testi-stars">
          <?php for($s=0;$s<5;$s++): ?><svg class="dk-testi-star" viewBox="0 0 24 24" style="<?= $s>=$tn?'opacity:.18':'' ?>"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87L18.18 21 12 17.77 5.82 21 7 14.14l-5-4.87 6.91-1.01L12 2z"/></svg><?php endfor; ?>
        </div>
        <div class="dk-testi-quote">&ldquo;</div>
        <?php if($ttexte): ?><div class="dk-testi-text"><?= nl2br($ttexte) ?></div><?php endif; ?>
        <?php if($tvInfo): ?>
        <div class="dk-testi-media">
          <?= dk_video_card($tvInfo, array_merge(['title' => $t['nom']??'', 'thumb' => $tpho], $tpho ? ['contain' => false] : [])) ?>
        </div>
        <?php endif; ?>
        <div class="dk-testi-author">
          <?php if($tpho && !$tvid): ?><img class="dk-testi-avatar" src="<?= htmlspecialchars($tpho) ?>" alt="<?= $tnom ?>">
          <?php elseif(!$tvid): ?><div class="dk-testi-avatar dk-testi-avatar-ph"><?= $tinit ?></div><?php endif; ?>
          <div><div class="dk-testi-name"><?= $tnom ?></div><?php if($tposte): ?><div class="dk-testi-role"><?= $tposte ?></div><?php endif; ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<div class="dk-stripe"></div>

<!-- ═══════════ FAQ ═══════════ -->
<?php if (!empty($portfolio['faq'])): ?>
<section class="dk-section" style="background:var(--cream2)" id="faq">
  <div class="dk-inner">
    <div class="dk-faq-inner">
      <!-- Côté gauche -->
      <div class="reveal-l">
        <div class="s-label"><div class="s-label-line"></div>Questions</div>
        <div class="dk-faq-side-title">Questions <em>Fréquentes</em></div>
        <p class="dk-faq-side-sub">Vous avez une question ? Consultez les réponses ci-dessous ou contactez-moi directement.</p>
        <?php if($email||$phone||$whatsapp): ?>
        <a href="#contact" class="dk-faq-contact-pill">
          <svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
          Poser une question
        </a>
        <?php endif; ?>
      </div>
      <!-- Accordéon -->
      <div class="dk-faq-list reveal-r">
        <?php foreach($portfolio['faq'] as $i=>$fq):
          if(empty($fq['question']))continue;
        ?>
        <div class="dk-faq-item<?= $i===0?' open':'' ?>" onclick="dkToggleFaq(this)">
          <div class="dk-faq-q">
            <?= htmlspecialchars($fq['question']) ?>
            <div class="dk-faq-icon"><svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></div>
          </div>
          <?php if(!empty($fq['reponse'])): ?>
          <div class="dk-faq-a"><?= nl2br(htmlspecialchars($fq['reponse'])) ?></div>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<div class="dk-stripe"></div>

<!-- ═══════════ CONTACT ═══════════ -->
<section class="dk-section" style="background:var(--cream3)" id="contact">
  <div class="dk-inner">
    <div class="dk-contact-inner">
      <!-- Infos -->
      <div class="reveal-l">
        <div class="s-label"><div class="s-label-line"></div>Contact</div>
        <div class="dk-contact-info-title">Parlons de <em>votre projet</em></div>
        <p class="dk-contact-info-sub">Remplissez le formulaire et je vous répondrai dans les meilleurs délais. Votre vision mérite toute mon attention.</p>
        <div class="dk-ct-items">
          <?php if($phone): ?>
          <a class="dk-ct-item is-link" href="tel:<?= htmlspecialchars(preg_replace('/\s+/','',$phone)) ?>">
            <div class="dk-ct-icon"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81 19.79 19.79 0 01.01 1.18 2 2 0 012 0h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 7.91a16 16 0 006.72 6.72l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg></div>
            <div><div class="dk-ct-lbl">Téléphone</div><div class="dk-ct-val"><?= htmlspecialchars($phone) ?></div></div>
          </a>
          <?php endif; ?>
          <?php if($whatsapp): ?>
          <a class="dk-ct-item is-link" href="https://wa.me/<?= htmlspecialchars(preg_replace('/[^0-9]+/','',$whatsapp)) ?>" target="_blank" rel="noopener">
            <div class="dk-ct-icon"><svg viewBox="0 0 24 24"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg></div>
            <div><div class="dk-ct-lbl">WhatsApp</div><div class="dk-ct-val"><?= htmlspecialchars($whatsapp) ?></div></div>
          </a>
          <?php endif; ?>
          <?php if($email): ?>
          <a class="dk-ct-item is-link" href="mailto:<?= htmlspecialchars($email) ?>">
            <div class="dk-ct-icon"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div>
            <div><div class="dk-ct-lbl">Email</div><div class="dk-ct-val"><?= htmlspecialchars($email) ?></div></div>
          </a>
          <?php endif; ?>
          <?php if($loc): ?>
          <div class="dk-ct-item">
            <div class="dk-ct-icon"><svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg></div>
            <div><div class="dk-ct-lbl">Localisation</div><div class="dk-ct-val"><?= $loc ?></div></div>
          </div>
          <?php endif; ?>
        </div>
        <?php if($facebook||$instagram||$linkedin||$github): ?>
        <div class="dk-ct-socials">
          <?php if($facebook): ?><a href="<?= htmlspecialchars($facebook) ?>" target="_blank" rel="noopener" class="dk-ct-soc"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg></a><?php endif; ?>
          <?php if($instagram): ?><a href="<?= htmlspecialchars($instagram) ?>" target="_blank" rel="noopener" class="dk-ct-soc"><svg viewBox="0 0 24 24" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a><?php endif; ?>
          <?php if($linkedin): ?><a href="<?= htmlspecialchars($linkedin) ?>" target="_blank" rel="noopener" class="dk-ct-soc"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg></a><?php endif; ?>
          <?php if($github): ?><a href="<?= htmlspecialchars($github) ?>" target="_blank" rel="noopener" class="dk-ct-soc"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M9 19c-5 1.5-5-2.5-7-3m14 6v-3.87a3.37 3.37 0 00-.94-2.61c3.14-.35 6.44-1.54 6.44-7A5.44 5.44 0 0020 4.77 5.07 5.07 0 0019.91 1S18.73.65 16 2.48a13.38 13.38 0 00-7 0C6.27.65 5.09 1 5.09 1A5.07 5.07 0 005 4.77a5.44 5.44 0 00-1.5 3.78c0 5.42 3.3 6.61 6.44 7A3.37 3.37 0 009 18.13V22"/></svg></a><?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
      <!-- Formulaire -->
      <div class="dk-form-wrap reveal-r">
        <div class="dk-form-title">Envoyer un message</div>
        <div class="dk-form-sub">Tous les champs marqués * sont obligatoires.</div>
        <div class="dk-form-alert" id="dkFormAlert"></div>
        <div class="dk-form-row">
          <div class="dk-field"><label>Nom complet *</label><input type="text" id="dkNom" placeholder="Jean Dupont"></div>
          <div class="dk-field"><label>Email *</label><input type="email" id="dkEmail" placeholder="jean@exemple.com"></div>
        </div>
        <div class="dk-field"><label>Téléphone</label><input type="tel" id="dkTel" placeholder="+229 00 00 00 00"></div>
        <div class="dk-field"><label>Message *</label><textarea id="dkMessage" rows="5" placeholder="Décrivez votre projet, vos besoins, vos questions…"></textarea></div>
        <button class="btn-gold dk-form-submit" id="dkSubmitBtn" onclick="dkSendMessage(<?= htmlspecialchars(json_encode((string) $slug), ENT_QUOTES) ?>)">
          <svg viewBox="0 0 24 24" width="15" height="15"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
          Envoyer le message
        </button>
      </div>
    </div>
  </div>
</section>

<!-- ═══════════ FOOTER ═══════════ -->
<div class="dk-footer-cta">
  <div class="dk-footer-cta-inner">
    <h2 class="dk-footer-cta-title">Prêt à démarrer<br>votre <em>projet</em>&nbsp;?</h2>
    <p class="dk-footer-cta-sub">Contactez-moi dès aujourd'hui et transformons votre vision en réalité.</p>
    <?php if($email||$phone||$whatsapp): ?>
    <a href="#contact" class="btn-gold">
      <svg viewBox="0 0 24 24" width="15" height="15"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>Nous contacter
    </a>
    <?php endif; ?>
  </div>
</div>

<footer>
  <div class="dk-footer-main">
    <div class="dk-footer-grid">
      <!-- Brand -->
      <div class="dk-footer-brand">
        <div class="dk-footer-col-title">Portfolio</div>
        <div class="dk-footer-brand-name"><?php $p=explode(' ',trim($fullName),2);echo htmlspecialchars($p[0]??'');if(!empty($p[1]))echo ' <em>'.htmlspecialchars($p[1]).'</em>'; ?></div>
        <?php if($titre): ?><div class="dk-footer-brand-titre"><?= $titre ?></div><?php endif; ?>
        <?php if($bio): ?><div class="dk-footer-brand-bio"><?= mb_substr(strip_tags($bio),0,120) ?><?= mb_strlen(strip_tags($bio))>120?'…':'' ?></div><?php endif; ?>
        <div class="dk-footer-socials">
          <?php if($facebook): ?><a href="<?= htmlspecialchars($facebook) ?>" target="_blank" class="dk-footer-social"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg></a><?php endif; ?>
          <?php if($instagram): ?><a href="<?= htmlspecialchars($instagram) ?>" target="_blank" class="dk-footer-social"><svg viewBox="0 0 24 24" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a><?php endif; ?>
          <?php if($linkedin): ?><a href="<?= htmlspecialchars($linkedin) ?>" target="_blank" class="dk-footer-social"><svg viewBox="0 0 24 24" stroke-width="2"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg></a><?php endif; ?>
        </div>
      </div>
      <!-- Navigation -->
      <div>
        <div class="dk-footer-col-title">Navigation</div>
        <div class="dk-footer-links">
          <?php if($bio): ?><a href="#about">À propos</a><?php endif; ?>
          <?php if(!empty($portfolio['competences'])): ?><a href="#competences">Compétences</a><?php endif; ?>
          <?php if(!empty($portfolio['langues'])): ?><a href="#langues">Langues</a><?php endif; ?>
          <?php if(!empty($portfolio['formations'])||!empty($portfolio['experiences'])): ?><a href="#parcours">Parcours</a><?php endif; ?>
          <?php if(!empty($portfolio['projets'])): ?><a href="#projets">Projets</a><?php endif; ?>
          <?php if(!empty($portfolio['services'])): ?><a href="#services">Services</a><?php endif; ?>
          <?php if(!empty($portfolio['temoignages'])): ?><a href="#temoignages">Avis</a><?php endif; ?>
          <?php if(!empty($portfolio['faq'])): ?><a href="#faq">FAQ</a><?php endif; ?>
        </div>
      </div>
      <!-- Contact -->
      <div>
        <div class="dk-footer-col-title">Contact</div>
        <?php if($phone): ?><a class="dk-footer-ct-item" href="tel:<?= htmlspecialchars(preg_replace('/\s+/','',$phone)) ?>"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81 19.79 19.79 0 01.01 1.18 2 2 0 012 0h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 7.91a16 16 0 006.72 6.72l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg><?= htmlspecialchars($phone) ?></a><?php endif; ?>
        <?php if($email): ?><a class="dk-footer-ct-item" href="mailto:<?= htmlspecialchars($email) ?>"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg><?= htmlspecialchars($email) ?></a><?php endif; ?>
        <?php if($loc): ?><div class="dk-footer-ct-item"><svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg><?= $loc ?></div><?php endif; ?>
      </div>
      <!-- Services -->
      <?php if(!empty($portfolio['services'])): ?>
      <div>
        <div class="dk-footer-col-title">Services</div>
        <div class="dk-footer-links">
          <?php foreach(array_slice($portfolio['services'],0,5) as $sv): $sn=is_array($sv)?($sv['nom']??$sv['titre']??''):(string)$sv;if(!$sn)continue; ?>
          <a href="#services"><?= htmlspecialchars($sn) ?></a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
    <div class="dk-footer-bottom">
      <div class="dk-footer-copy">© <?= date('Y') ?> <span><?= $fullName ?></span> · Tous droits réservés</div>
      <div class="dk-footer-copy">Propulsé par <a href="<?= htmlspecialchars((defined('BASE_PATH') ? BASE_PATH : '') . '/') ?>" class="dk-footer-powered-link"><?= htmlspecialchars(defined('APP_NAME') ? (string) APP_NAME : 'PortfolioHub') ?></a></div>
    </div>
  </div>
</footer>

<!-- Scroll to top -->
<button class="dk-scroll-top" id="dkScrollTop" onclick="window.scrollTo({top:0,behavior:'smooth'})" aria-label="Haut de page">
  <svg viewBox="0 0 24 24"><polyline points="18 15 12 9 6 15"/></svg>
</button>

<!-- Toast -->
<div class="dk-toast" id="dkToast"></div>

<!-- Lightbox -->
<div class="lbox" id="lbox">
  <div class="lbox-in">
    <button class="lbox-close" onclick="closeLbox()">✕</button>
    <button class="lbox-nav prev" onclick="lboxNav(-1)"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg></button>
    <button class="lbox-nav next" onclick="lboxNav(1)"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg></button>
    <div class="lbox-img"><img id="lboxImg" src="" alt=""></div>
    <div class="lbox-ctr" id="lboxCtr"></div>
  </div>
</div>

<!-- Gold Popup Overlay -->
<div id="dk-popup-overlay">
  <div id="dk-popup-bar">
    <div id="dk-popup-title"></div>
    <div style="display:flex;align-items:center;gap:8px;flex-shrink:0">
      <a id="dk-popup-newwin" href="#" target="_blank" rel="noopener">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
        Ouvrir dans un onglet
      </a>
      <button id="dk-popup-close">✕</button>
    </div>
  </div>
  <div id="dk-popup-body">
    <iframe id="dk-popup-iframe" src="" allowfullscreen allow="autoplay; fullscreen"></iframe>
    <video id="dk-popup-video" controls playsinline></video>
    <img id="dk-popup-image" src="" alt="">
    <div id="dk-popup-card">
      <div id="dk-popup-thumb">
        <iframe id="dk-popup-thumb-iframe" src="about:blank" scrolling="no" tabindex="-1"></iframe>
        <div id="dk-popup-thumb-overlay"></div>
      </div>
      <div id="dk-popup-card-info">
        <div id="dk-popup-card-title"></div>
        <div id="dk-popup-card-url"></div>
        <a id="dk-popup-card-btn" href="#" target="_blank" rel="noopener">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="15" height="15"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg><span id="dk-popup-card-btn-txt">Visiter le projet</span>
        </a>
      </div>
    </div>
    <div id="dk-popup-loading"><div id="dk-popup-spinner"></div><div style="color:rgba(255,255,255,.4);font-size:.82rem">Chargement…</div></div>
  </div>
</div>

<script>
const PV=<?php echo json_encode($pvids,JSON_UNESCAPED_UNICODE); ?>;
const PALL=<?php echo json_encode($PALL ?? [],JSON_UNESCAPED_UNICODE); ?>;

/* ── Progress bar ── */
document.getElementById('pbar')&&window.addEventListener('scroll',()=>{const pb=document.getElementById('pbar');pb.style.width=Math.min((window.scrollY/(document.documentElement.scrollHeight-window.innerHeight))*100,100)+'%';},{passive:true});

/* ── Nav scroll ── */
window.addEventListener('scroll',()=>{document.getElementById('nav').classList.toggle('scrolled',window.scrollY>40);},{passive:true});

/* ── Mobile menu ── */
function toggleMN(){const m=document.getElementById('mnav'),b=document.getElementById('burger');m.classList.toggle('open');b.classList.toggle('open');document.body.style.overflow=m.classList.contains('open')?'hidden':'';}
function closeMN(){document.getElementById('mnav').classList.remove('open');document.getElementById('burger').classList.remove('open');document.body.style.overflow='';}

/* ── Reveal ── */
try{const ro=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add('vis');ro.unobserve(e.target);}}),{threshold:.06});document.querySelectorAll('.reveal,.reveal-l,.reveal-r').forEach(el=>ro.observe(el));requestAnimationFrame(()=>document.querySelectorAll('.reveal,.reveal-l,.reveal-r').forEach(el=>{const r=el.getBoundingClientRect();if(r.top<window.innerHeight&&r.bottom>0)el.classList.add('vis');}));setTimeout(()=>document.querySelectorAll('.reveal:not(.vis),.reveal-l:not(.vis),.reveal-r:not(.vis)').forEach(el=>el.classList.add('vis')),800);}catch(e){document.querySelectorAll('.reveal,.reveal-l,.reveal-r').forEach(el=>el.classList.add('vis'));}

/* ── Timeline entrance ── */
try{const tlo=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.querySelectorAll('.dk-tl-item').forEach((it,i)=>setTimeout(()=>it.classList.add('vis'),i*120));tlo.unobserve(e.target);}}),{threshold:.05});document.querySelectorAll('.dk-timeline').forEach(t=>tlo.observe(t));setTimeout(()=>document.querySelectorAll('.dk-tl-item:not(.vis)').forEach(el=>el.classList.add('vis')),1000);}catch(e){}

/* ── Scroll to top ── */
const dkST=document.getElementById('dkScrollTop');
window.addEventListener('scroll',()=>{if(dkST)dkST.classList.toggle('vis',window.scrollY>400);},{passive:true});

/* ── Toast ── */
function dkCopy(text,msg){navigator.clipboard&&navigator.clipboard.writeText(text).then(()=>showDkToast(msg)).catch(()=>showDkToast(msg));}
function showDkToast(msg){const t=document.getElementById('dkToast');if(!t)return;t.textContent=msg;t.classList.add('show');setTimeout(()=>t.classList.remove('show'),2200);}

/* ── FAQ toggle ── */
function dkToggleFaq(el){const isOpen=el.classList.contains('open');document.querySelectorAll('.dk-faq-item.open').forEach(i=>{i.classList.remove('open');});if(!isOpen)el.classList.add('open');}

/* ── Contact form ── */
async function dkSendMessage(slug){
  const nom=document.getElementById('dkNom').value.trim();
  const email=document.getElementById('dkEmail').value.trim();
  const tel=document.getElementById('dkTel').value.trim();
  const msg=document.getElementById('dkMessage').value.trim();
  const alert=document.getElementById('dkFormAlert');
  const btn=document.getElementById('dkSubmitBtn');
  alert.className='dk-form-alert';
  if(!nom||!email||!msg){alert.textContent='Merci de remplir les champs obligatoires.';alert.classList.add('error');return;}
  btn.disabled=true;btn.textContent='Envoi en cours…';
  try{
    const basePath=(document.querySelector('meta[name="base-path"]')?.content||'').replace(/\/$/,'');
    const res=await fetch(basePath+'/api/portfolio/contact',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({slug,nom,email,telephone:tel,service:'',message:msg})});
    const data=await res.json().catch(()=>({}));
    if(res.ok&&data.success){alert.textContent='✓ Message envoyé ! Je vous répondrai rapidement.';alert.classList.add('success');document.getElementById('dkNom').value='';document.getElementById('dkEmail').value='';document.getElementById('dkTel').value='';document.getElementById('dkMessage').value='';}
    else{alert.textContent=data.error||'Une erreur est survenue. Essayez par email directement.';alert.classList.add('error');}
  }catch{alert.textContent='Erreur réseau. Contactez-moi directement par email.';alert.classList.add('error');}
  btn.disabled=false;btn.innerHTML='<svg viewBox="0 0 24 24" width="15" height="15"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg> Envoyer le message';
}

/* ── Lightbox ── */
let lbP=0,lbI=0;
function openLbox(p,i){if(!PALL[p]?.length)return;lbP=p;lbI=i;updLbox();document.getElementById('lbox').classList.add('open');document.body.style.overflow='hidden';}
function closeLbox(){document.getElementById('lbox').classList.remove('open');document.body.style.overflow='';}
function lboxNav(d){const imgs=PALL[lbP];lbI=(lbI+d+imgs.length)%imgs.length;updLbox();}
function updLbox(){const imgs=PALL[lbP];if(!imgs)return;document.getElementById('lboxImg').src=imgs[lbI];document.getElementById('lboxCtr').textContent=(lbI+1)+' / '+imgs.length;const show=imgs.length>1;document.querySelector('.lbox-nav.prev').style.display=show?'':'none';document.querySelector('.lbox-nav.next').style.display=show?'':'none';}
document.getElementById('lbox').addEventListener('click',e=>{if(e.target===document.getElementById('lbox'))closeLbox();});

/* ── Scrollspy ── */
(function(){
  var navLinks=document.querySelectorAll('.nav-links a[data-section]');
  var sections=document.querySelectorAll('section[id]');
  if(!sections.length||!navLinks.length)return;
  var active=new Set();
  var obs=new IntersectionObserver(function(entries){
    entries.forEach(function(e){if(e.isIntersecting)active.add(e.target.id);else active.delete(e.target.id);});
    var bestId=null,bestTop=Infinity;
    active.forEach(function(id){var el=document.getElementById(id);if(!el)return;var top=Math.abs(el.getBoundingClientRect().top);if(top<bestTop){bestTop=top;bestId=id;}});
    if(bestId)navLinks.forEach(function(l){l.classList.toggle('nav-active',l.dataset.section===bestId);});
  },{threshold:[0,.05,.1,.25],rootMargin:'-80px 0px -28% 0px'});
  sections.forEach(function(s){obs.observe(s);});
})();

/* ── Smooth scroll ── */
document.querySelectorAll('a[href^="#"]').forEach(a=>a.addEventListener('click',e=>{const t=document.querySelector(a.getAttribute('href'));if(t){e.preventDefault();closeMN();setTimeout(()=>t.scrollIntoView({behavior:'smooth',block:'start'}),50);}}));

/* ── Keyboard ── */
document.addEventListener('keydown',e=>{if(document.getElementById('lbox').classList.contains('open')){if(e.key==='ArrowLeft')lboxNav(-1);if(e.key==='ArrowRight')lboxNav(1);if(e.key==='Escape')closeLbox();}if(document.getElementById('dk-popup-overlay').style.display!=='none'&&e.key==='Escape')window.dkClosePopup&&window.dkClosePopup();});

/* ── Fallback reveal on load ── */
window.addEventListener('load',()=>{document.querySelectorAll('.reveal:not(.vis),.reveal-l:not(.vis),.reveal-r:not(.vis)').forEach(el=>el.classList.add('vis'));});
</script>

<!-- ORBITE COMPÉTENCES — ROTATION CONTINUE JS -->
<script>
(function(){
  var wrap = document.getElementById('dkSkoWrap');
  if(!wrap) return;
  var arc = document.getElementById('dkSkoArc');
  var photo = wrap.querySelector('.dk-sko-photo');
  var cards = Array.prototype.slice.call(arc.querySelectorAll('.dk-sko-card'));
  if(!cards.length) return;

  var n = cards.length;
  wrap.classList.toggle('dk-sko-compact', n > 14);

  var rot = 0, raf, running = false;
  var maxCW = 0, maxCH = 0;

  function measureCards(){
    maxCW = 0; maxCH = 0;
    cards.forEach(function(c){
      maxCW = Math.max(maxCW, c.offsetWidth  || 100);
      maxCH = Math.max(maxCH, c.offsetHeight || 34);
    });
  }

  /* Le rayon (horizontal ET vertical) est toujours recalculé à partir de la
     taille RÉELLE du conteneur et des cartes mesurées : il ne peut donc
     jamais pousser une compétence hors de la zone d'affichage, même avec
     beaucoup de compétences ou des intitulés très longs. */
  function geom(){
    var wr = wrap.getBoundingClientRect();
    var pr = photo.getBoundingClientRect();
    var cx = pr.left - wr.left + pr.width/2;
    var cy = pr.top  - wr.top  + pr.height/2;
    var margin = 12;
    var Rx = Math.max(pr.width/2 + 30, wr.width/2  - maxCW/2 - margin);
    var Ry = Math.max(pr.width/2 + 30, wr.height/2 - maxCH/2 - margin);
    return { cx: cx, cy: cy, Rx: Rx, Ry: Ry };
  }

  function frame(ts){
    if(!frame._t) frame._t = ts;
    var dt = Math.min(ts - frame._t, 80);
    frame._t = ts;
    rot += (4 * Math.PI/180) * (dt/1000); // ~90s par tour

    var g = geom();
    cards.forEach(function(c, i){
      var a = rot + (2*Math.PI*i/n);
      var x = g.cx + g.Rx*Math.cos(a);
      var y = g.cy + g.Ry*Math.sin(a);
      var depth = (Math.sin(a)+1)/2;
      var scale = 0.72 + 0.3*depth;
      var opacity = 0.5 + 0.5*depth;
      c.style.left = x + 'px';
      c.style.top  = y + 'px';
      c.style.transform = 'translate(-50%,-50%) scale(' + scale.toFixed(3) + ')';
      c.style.opacity = opacity.toFixed(3);
      c.style.zIndex = Math.round(depth*20) + 2;
    });
    raf = requestAnimationFrame(frame);
  }

  function start(){
    if(running) return;
    running = true;
    measureCards();
    frame._t = null;
    raf = requestAnimationFrame(frame);
  }
  function stop(){
    running = false;
    cancelAnimationFrame(raf);
  }

  var vis = new IntersectionObserver(function(entries){
    entries.forEach(function(e){
      if(e.isIntersecting) start(); else stop();
    });
  }, { threshold: .05 });
  vis.observe(wrap);

  var rTimer;
  window.addEventListener('resize', function(){
    clearTimeout(rTimer);
    rTimer = setTimeout(measureCards, 160);
  });
  if (document.fonts && document.fonts.ready) {
    document.fonts.ready.then(measureCards);
  }
})();
</script>

<!-- ORBIT LANGUES JS -->
<script>
(function(){
  var wrap = document.getElementById('dkOrbitWrap');
  if (!wrap || !DK_LANGS || !DK_LANGS.length) return;

  var langs = DK_LANGS.filter(Boolean).slice(0, 16);
  var nodes = [];
  var raf;
  var rot = 0;
  var maxNodeW = 0, maxNodeH = 0;

  /* Le rayon ne doit JAMAIS dépasser ce que la largeur/hauteur réelle du
     conteneur permet compte tenu de la taille réelle (mesurée) des pastilles :
     sinon, avec des libellés longs, les pastilles finissent hors de la zone
     d'affichage (coupées par l'overflow:hidden de la section) au lieu de
     rester visibles pendant la rotation. */
  function getSize() {
    var W = wrap.offsetWidth;
    var H = wrap.offsetHeight;
    var isMob = W < 580;
    var desiredR = isMob ? Math.min(W * 0.36, H * 1.3) : Math.min(W * 0.41, H * 1.8);
    var TILT = isMob ? 0.32 : 0.22;
    var margin = 14;
    var maxRx = Math.max(30, W/2 - maxNodeW/2 - margin);
    var R = Math.min(desiredR, maxRx);
    var maxRy = Math.max(20, H/2 - maxNodeH/2 - margin);
    if (R * TILT > maxRy) R = maxRy / TILT;
    return { cx: W/2, cy: H/2, R: R, TILT: TILT, W: W, H: H };
  }

  function drawRing() {
    wrap.querySelectorAll('.dk-orbit-ring-svg').forEach(function(n){ n.remove(); });
    var s = getSize();
    var svgNS = 'http://www.w3.org/2000/svg';
    var svg = document.createElementNS(svgNS, 'svg');
    svg.classList.add('dk-orbit-ring-svg');
    svg.setAttribute('width', s.W);
    svg.setAttribute('height', s.H);
    svg.style.cssText = 'position:absolute;top:0;left:0;pointer-events:none;z-index:1;';

    // Halo extérieur
    var halo = document.createElementNS(svgNS, 'ellipse');
    halo.setAttribute('cx', s.cx); halo.setAttribute('cy', s.cy);
    halo.setAttribute('rx', s.R + 3); halo.setAttribute('ry', s.R * s.TILT + 0.7);
    halo.setAttribute('stroke', 'rgba(184,144,42,.08)');
    halo.setAttribute('stroke-width', '5'); halo.setAttribute('fill', 'none');
    svg.appendChild(halo);

    // Anneau pointillé or
    var ring = document.createElementNS(svgNS, 'ellipse');
    ring.setAttribute('cx', s.cx); ring.setAttribute('cy', s.cy);
    ring.setAttribute('rx', s.R); ring.setAttribute('ry', s.R * s.TILT);
    ring.setAttribute('stroke', 'rgba(184,144,42,.35)');
    ring.setAttribute('stroke-width', '1.5');
    ring.setAttribute('stroke-dasharray', '5 7'); ring.setAttribute('fill', 'none');
    svg.appendChild(ring);

    // Anneau intérieur
    var inner = document.createElementNS(svgNS, 'ellipse');
    inner.setAttribute('cx', s.cx); inner.setAttribute('cy', s.cy);
    inner.setAttribute('rx', s.R * 0.6); inner.setAttribute('ry', s.R * s.TILT * 0.6);
    inner.setAttribute('stroke', 'rgba(184,144,42,.08)');
    inner.setAttribute('stroke-width', '1'); inner.setAttribute('fill', 'none');
    svg.appendChild(inner);

    wrap.insertBefore(svg, wrap.firstChild);
  }

  function createNodes() {
    wrap.querySelectorAll('.dk-orbit-node').forEach(function(n){ n.remove(); });
    nodes = [];
    maxNodeW = 0; maxNodeH = 0;
    langs.forEach(function(lk, i) {
      var el = document.createElement('div');
      el.className = 'dk-orbit-node';
      el.textContent = lk;
      el.style.cssText = 'position:absolute;pointer-events:none;opacity:0;';
      wrap.appendChild(el);
      nodes.push({ el: el, idx: i });
    });
    /* Mesure APRÈS insertion (les pastilles ont leur largeur réelle même à opacity:0) */
    nodes.forEach(function(node) {
      maxNodeW = Math.max(maxNodeW, node.el.offsetWidth || 0);
      maxNodeH = Math.max(maxNodeH, node.el.offsetHeight || 0);
    });
  }

  function frame(ts) {
    if (!frame._ts) frame._ts = ts;
    var dt = Math.min(ts - frame._ts, 80);
    frame._ts = ts;
    rot += (4.5 * Math.PI / 180) * (dt / 1000); // ~72s par tour

    var s = getSize();
    var n = nodes.length;
    nodes.forEach(function(node, i) {
      var a = rot + (2 * Math.PI * i / n);
      var x = s.cx + s.R * Math.cos(a);
      var y = s.cy + s.R * s.TILT * Math.sin(a);
      var depth = (Math.sin(a) + 1) / 2;
      var scale = 0.55 + 0.45 * depth;
      var opacity = 0.25 + 0.75 * depth;
      var z = Math.round(depth * 20) + 2;
      node.el.style.left = x + 'px';
      node.el.style.top  = y + 'px';
      node.el.style.transform = 'translate(-50%,-50%) scale(' + scale.toFixed(3) + ')';
      node.el.style.opacity = opacity.toFixed(3);
      node.el.style.zIndex = z;
    });
    raf = requestAnimationFrame(frame);
  }

  var obs = new IntersectionObserver(function(entries) {
    if (entries[0].isIntersecting) {
      createNodes();
      drawRing();
      cancelAnimationFrame(raf);
      frame._ts = null;
      raf = requestAnimationFrame(frame);
      obs.disconnect();
      var skel = document.getElementById('dkOrbitSkeleton');
      if (skel) {
        requestAnimationFrame(function(){ skel.style.opacity = '0'; });
        setTimeout(function(){ skel.remove(); }, 500);
      }
    }
  }, { threshold: 0.05 });
  obs.observe(wrap);

  var rTimer;
  window.addEventListener('resize', function() {
    clearTimeout(rTimer);
    rTimer = setTimeout(function() {
      cancelAnimationFrame(raf);
      createNodes(); drawRing();
      frame._ts = null;
      raf = requestAnimationFrame(frame);
    }, 160);
  });
})();
</script>

<!-- GOLD POPUP JS -->
<script>
(function(){
  var ov=document.getElementById('dk-popup-overlay');
  var titleEl=document.getElementById('dk-popup-title');
  var newwin=document.getElementById('dk-popup-newwin');
  var closeBtn=document.getElementById('dk-popup-close');
  var iframe=document.getElementById('dk-popup-iframe');
  var video=document.getElementById('dk-popup-video');
  var image=document.getElementById('dk-popup-image');
  var card=document.getElementById('dk-popup-card');
  var cardTitle=document.getElementById('dk-popup-card-title');
  var cardUrl=document.getElementById('dk-popup-card-url');
  var cardBtn=document.getElementById('dk-popup-card-btn');
  var thumbIframe=document.getElementById('dk-popup-thumb-iframe');
  var loading=document.getElementById('dk-popup-loading');
  var _t=null;
  function isYT(u){return /youtube\.com|youtu\.be/.test(u);}
  function isVimeo(u){return /vimeo\.com/.test(u);}
  /* Liste blanche stricte d'extensions vidéo connues (on ne se fie plus à "/uploads/"
     qui matchait n'importe quel fichier, y compris des photos) */
  function isDirectVideo(u){ if(!u) return false; var clean = u.split(/[?#]/)[0]; return /\.(mp4|mov|webm|avi|mkv|m4v)$/i.test(clean); }
  /* Liste blanche stricte d'extensions d'IMAGE connues : seul un fichier dont
     l'extension correspond est affiché comme une image. Toute extension inconnue
     (potentiellement un fichier malveillant) tombe dans la vue "lien" par défaut,
     sans jamais être rendue comme une image de confiance. */
  function isImageUrl(u){ if(!u) return false; var clean = u.split(/[?#]/)[0]; return /\.(jpe?g|png|gif|webp|bmp)$/i.test(clean); }
  /* Lecteurs intégrables : YouTube, Vimeo, Dailymotion, Facebook, Instagram, TikTok, Google Drive.
     Retourne null si le lien n'est pas une vidéo reconnue. */
  function embedInfo(u){
    u=String(u||'').trim(); if(!u) return null;
    if(u.slice(0,2)==='//') u='https:'+u; else if(!/^https?:\/\//i.test(u)) u='https://'+u;
    var m;
    if((m=u.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?(?:[^#]*&)?v=|embed\/|shorts\/|live\/))([A-Za-z0-9_-]{6,})/))) return {src:'https://www.youtube.com/embed/'+m[1]+'?autoplay=1&rel=0',vertical:/youtube\.com\/shorts\//i.test(u)};
    if((m=u.match(/vimeo\.com\/(?:.*?\/)?(\d{5,})/))) return {src:'https://player.vimeo.com/video/'+m[1]+'?autoplay=1'};
    if((m=u.match(/dailymotion\.com\/video\/([a-zA-Z0-9]+)/))) return {src:'https://www.dailymotion.com/embed/video/'+m[1]+'?autoplay=1'};
    if((m=u.match(/instagram\.com\/(?:[^\/?#]+\/)?(p|reels?|tv)\/([A-Za-z0-9_-]+)/i))) return {src:'https://www.instagram.com/'+(m[1].toLowerCase()==='reels'?'reel':m[1].toLowerCase())+'/'+m[2]+'/embed/',vertical:true,extra:130};
    if((m=u.match(/tiktok\.com\/(?:@[^\/?#]*\/(?:video|photo)\/|embed\/v2\/|player\/v1\/|v\/)(\d{8,})/i))) return {src:'https://www.tiktok.com/player/v1/'+m[1]+'?autoplay=1&rel=0&description=0',vertical:true};
    if(/^https?:\/\/([a-z0-9-]+\.)*(facebook\.com|fb\.watch|fb\.com)\//i.test(u)) return {src:'https://www.facebook.com/plugins/video.php?href='+encodeURIComponent(u)+'&show_text=false&autoplay=true&t=0',vertical:/\/reels?\/|\/share\/r\//i.test(u)};
    if((m=u.match(/(?:drive\.google\.com\/(?:file\/d\/|open\?id=|uc\?(?:[^#]*&)?id=)|docs\.google\.com\/file\/d\/)([A-Za-z0-9_-]+)/))) return {src:'https://drive.google.com/file/d/'+m[1]+'/preview'};
    return null;
  }
  /* Taille du lecteur selon le format (paysage 16:9 / portrait 9:16) : la vidéo tient en entier dans la zone */
  var curEmbed=null;
  function fitIframe(){
    if(!curEmbed) return;
    var body=document.getElementById('dk-popup-body');
    var aw=Math.max(200,body.clientWidth-16), ah=Math.max(200,body.clientHeight-16), w,h;
    if(curEmbed.vertical){var x=curEmbed.extra||0; w=Math.min(520,aw,Math.max(180,(ah-x)*9/16)); h=w*16/9+x;}
    else{w=Math.min(1280,aw,ah*16/9); h=w*9/16;}
    iframe.style.width=Math.round(w)+'px'; iframe.style.height=Math.round(h)+'px';
  }
  window.addEventListener('resize',function(){if(ov.style.display==='flex')fitIframe();});
  function hideLoading(){loading.style.opacity='0';setTimeout(function(){loading.style.display='none';loading.style.opacity='1';},300);if(_t){clearTimeout(_t);_t=null;}}
  function resetAll(){if(_t){clearTimeout(_t);_t=null;}iframe.onload=null;iframe.src='';iframe.style.display='none';iframe.style.width='';iframe.style.height='';curEmbed=null;video.pause();video.src='';video.style.display='none';image.onload=null;image.onerror=null;image.src='';image.style.display='none';card.style.display='none';card.classList.remove('visible');thumbIframe.src='about:blank';loading.style.display='flex';loading.style.opacity='1';}
  window.dkOpenPopup=function(url,title,type){resetAll();titleEl.textContent=title||'';newwin.href=url;ov.style.display='flex';ov.style.animation='dkFadeIn .2s ease both';document.body.style.overflow='hidden';
    if(isImageUrl(url)){image.style.display='block';image.alt=title||'';image.onload=function(){hideLoading();};image.onerror=function(){hideLoading();};_t=setTimeout(hideLoading,6000);image.src=url;}
    else if(isDirectVideo(url)||type==='localvideo'){video.style.display='block';video.src=url;video.load();video.addEventListener('canplay',function h(){hideLoading();video.removeEventListener('canplay',h);});_t=setTimeout(hideLoading,6000);video.play().catch(function(){});}
    else if(type==='video'&&embedInfo(url)){curEmbed=embedInfo(url);iframe.style.display='block';fitIframe();iframe.onload=function(){if(!iframe.src||iframe.src==='about:blank')return;hideLoading();};_t=setTimeout(hideLoading,6000);iframe.src=curEmbed.src;}
    else if(type==='video'){/* lien vidéo non reconnu : on propose de l'ouvrir plutôt que d'afficher une page vide */card.style.display='flex';cardTitle.textContent=title||url;cardUrl.textContent=url;cardBtn.href=url;newwin.href=url;document.getElementById('dk-popup-card-btn-txt').textContent='Ouvrir la vidéo';hideLoading();setTimeout(function(){card.classList.add('visible');},50);}
    else if(embedInfo(url)&&(isYT(url)||isVimeo(url))){curEmbed=embedInfo(url);iframe.style.display='block';fitIframe();iframe.onload=function(){if(!iframe.src||iframe.src==='about:blank')return;hideLoading();};_t=setTimeout(hideLoading,6000);iframe.src=curEmbed.src;}
    else{document.getElementById('dk-popup-card-btn-txt').textContent='Visiter le projet';card.style.display='flex';cardTitle.textContent=title||url;cardUrl.textContent=url;cardBtn.href=url;newwin.href=url;thumbIframe.src=url;thumbIframe.onload=function(){hideLoading();setTimeout(function(){card.classList.add('visible');},50);};_t=setTimeout(function(){hideLoading();card.classList.add('visible');},3500);}
  };
  window.dkClosePopup=function(){resetAll();ov.style.animation='';ov.style.display='none';document.body.style.overflow='';};
  closeBtn.addEventListener('click',window.dkClosePopup);
  ov.addEventListener('click',function(e){if(e.target===ov)window.dkClosePopup();});
})();
</script>
<script>
/* Lecture vidéo directe : au clic, la vidéo se lit à l'emplacement de la miniature (plus de popup). */
(function(){
  function withParam(u,k,v){return u+(u.indexOf('?')>-1?'&':'?')+k+'='+v;}
  function playSrc(d){
    var s=d.src||'';
    switch(d.platform){
      case 'youtube':  return withParam(s,'autoplay','1')+'&playsinline=1';
      case 'vimeo': case 'dailymotion': case 'tiktok': return withParam(s,'autoplay','1');
      case 'facebook': return withParam(s,'autoplay','true');
      default: return s;
    }
  }
  function stop(el){
    if(!el||!el.classList.contains('playing')) return;
    var v=el.querySelector('video'); if(v){try{v.pause();}catch(e){}}
    el.innerHTML=el._dkHtml||''; el.classList.remove('playing');
    el.setAttribute('role','button'); el.setAttribute('tabindex','0');
    var par=el.parentNode; if(par&&par.classList) par.classList.remove('dk-tall');
  }
  window.dkStopAll=function(){ document.querySelectorAll('.dk-vp.playing').forEach(stop); };
  window.dkPlay=function(el){
    if(!el||el.classList.contains('playing')) return;
    var d=el.dataset||{}, isFile=d.type==='video', vert=d.vertical==='1';
    /* lien non intégrable (plateforme inconnue, lien court non résolu) : on l'ouvre sur son site */
    if(!isFile&&(!d.src||d.platform==='autre')){ if(d.url) window.open(d.url,'_blank','noopener'); return; }
    /* une seule vidéo à la fois */
    document.querySelectorAll('.dk-vp.playing').forEach(stop);
    el._dkHtml=el.innerHTML;
    var stage=document.createElement('div');
    stage.className='dk-vp-stage'+(vert?' is-vert':'')+(d.platform==='instagram'?' is-insta':'');
    if(isFile){
      var v=document.createElement('video');
      v.src=d.src; v.controls=true; v.autoplay=true; v.playsInline=true; v.setAttribute('playsinline','');
      stage.appendChild(v);
    }else{
      var f=document.createElement('iframe');
      f.setAttribute('allow','autoplay; clipboard-write; encrypted-media; picture-in-picture; fullscreen');
      f.setAttribute('allowfullscreen','');
      f.setAttribute('referrerpolicy','no-referrer-when-downgrade');
      f.setAttribute('title','Vidéo');
      f.setAttribute('scrolling',d.platform==='instagram'?'auto':'no');
      f.src=playSrc(d);
      stage.appendChild(f);
    }
    el.innerHTML=''; el.appendChild(stage);
    el.classList.add('playing'); el.removeAttribute('role'); el.removeAttribute('tabindex');
    var par=el.parentNode; if(par&&par.classList&&vert) par.classList.add('dk-tall');
    if(isFile){var pp=stage.firstChild.play(); if(pp&&pp.catch) pp.catch(function(){});}
  };
})();
</script>
<?php require_once app_path('Support/Legacy/video_btn_popup.php'); pf_video_btn_popup_assets(); ?>
<?php require app_path('Support/Legacy/testi_zoom.php'); ?>
<?php require app_path('Support/Legacy/project_photo_zoom.php'); ?>
<script src="/js/ph-video.js?v=<?= (int) @filemtime(public_path('js/ph-video.js')) ?>" defer></script>
</body>
</html>
