<?php
/**
 * cvorange.php — Modèle CV "Executive Orange"
 * Design bicolore professionnel, propre et unique
 */
if (!isset($cv) || empty($cv)) {
    echo '<p style="color:red;text-align:center;padding:40px">Aucun CV fourni.</p>';
    return;
}
cvBegin($cv);

/* ── Helpers ── */
function eo_str($cv, $k) { return htmlspecialchars($cv[$k] ?? '', ENT_QUOTES, 'UTF-8'); }
function eo_arr($cv, $k) { $v = $cv[$k] ?? []; return is_array($v) ? $v : (json_decode($v, true) ?: []); }
function eo_date($d) { return cvBirthDate($d); }
function eo_url($u) { $u = trim($u); if ($u === '') return ''; return preg_match('#^https?://#i', $u) ? $u : 'https://' . $u; }

/* ── Données personnelles ── */
$prenom  = eo_str($cv, 'prenom');
$nom     = eo_str($cv, 'nom');
$titre   = eo_str($cv, 'titre_poste');
$email   = eo_str($cv, 'email');
$tel     = eo_str($cv, 'telephone');
$wa      = eo_str($cv, 'whatsapp');
$loc     = eo_str($cv, 'localisation');
$nat     = eo_str($cv, 'nationalite');
$ddn     = eo_date($cv['date_naissance'] ?? '');
$lieu_n  = eo_str($cv, 'lieu_naissance');
$linkedin = eo_str($cv, 'linkedin');
$github  = eo_str($cv, 'github');
$siteweb = eo_str($cv, 'site_web');
$porturl = eo_str($cv, 'portfolio_url');
$genre_raw = $cv['genre'] ?? '';
$genre   = ['homme' =>cvT('Homme'), 'femme' =>cvT('Femme'), 'autre' =>cvT('Autre')][$genre_raw] ?? '';
$sm_raw  = $cv['situation_matrimoniale'] ?? '';
$sm      = ['celibataire' =>cvT('Célibataire'), 'celibataire_sans_enfant' =>cvT('Célibataire sans enfant'), 'celibataire_avec_enfant' =>cvT('Célibataire avec enfant'), 'marie' =>cvT('Marié(e)'), 'divorce' =>cvT('Divorcé(e)'), 'veuf' =>cvT('Veuf/Veuve'), 'concubinage' =>cvT('En concubinage'), 'pacse' =>cvT('Pacsé(e)')][$sm_raw] ?? htmlspecialchars(is_string($sm_raw) ? $sm_raw : '', ENT_QUOTES, 'UTF-8');

/* ── Résumé / Objectif ── */
$profil_raw  = trim($cv['profil_resume'] ?? '');
$objectif_raw = trim($cv['objectif_professionnel'] ?? '');

/* ── Photo / Initiales ── */
$photo=cvPhoto($cv);
$init  = strtoupper(mb_substr($nom, 0, 1) . mb_substr($prenom, 0, 1));

/* ── Sections ── */
$comp  = eo_arr($cv, 'competences');
$lang  = eo_arr($cv, 'langues');
$form  = eo_arr($cv, 'formations');
$exp   = eo_arr($cv, 'experiences');
$proj  = eo_arr($cv, 'projets');
$cert  = eo_arr($cv, 'certifications');
$int_  = eo_arr($cv, 'centres_interet');
$ref   = eo_arr($cv, 'references_pro');

/* ── Niveaux ── */
$lvlPct  = ['1'=>20,'2'=>40,'3'=>60,'4'=>80,'5'=>100];
$lvlLang = ['debutant'=>'A1–A2','intermediaire'=>'B1–B2','avance'=>'C1–C2','bilingue'=>cvT('Bilingue'),'natif'=>cvT('Natif')];
if(!function_exists('cvLoadSectionConfig')){$__h=__DIR__.'/../../../config/cv_custom.php';if(is_file($__h))require_once $__h;}
$cfg=function_exists('cvLoadSectionConfig')?cvLoadSectionConfig($cv):['titles'=>[],'order'=>[]];
$stt=function($k,$d) use($cfg){return htmlspecialchars($cfg['titles'][$k]??cvT($d),ENT_QUOTES,'UTF-8');};
$blk=[];
?>
<!DOCTYPE html>
<html lang="<?=cvLang()?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $nom ?> <?= $prenom ?> — CV</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">
<style>
/* ── Reset & base ── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
  --navy:   #1b2a3b;
  --navy2:  #243447;
  --accent: var(--cv-accent,#e07b2a);
  --aclt:   var(--cv-accent-l25,#f5a455);
  --acbg:   var(--cv-accent-l94,#fef3e8);
  --white:  var(--cv-paper,#ffffff);
  --bg:     var(--cv-paper-d04,#f5f6f8);
  --ink:    var(--cv-ink,#1b2a3b);
  --mu:     var(--cv-ink-l35,#5a6a7a);
  --mu2:    var(--cv-ink-l55,#8899aa);
  --bd:     #dde3ea;
  --lt:     #f0f3f6;
}
body { font-family: var(--cv-font,'Inter', sans-serif); background: var(--bg); color: var(--ink); font-size: calc(15.5px*var(--cv-fs,1)); line-height: calc(1.7*var(--cv-lh,1)); }

/* ── Mise en page ── */
.cv {
  display: grid;
  grid-template-columns: 230px 1fr;
  max-width: 960px;
  min-height: 100vh;
  margin: 0 auto;
  background: var(--white);
  box-shadow: 0 6px 48px rgba(0,0,0,.14);
}

/* ════════════════════════
   SIDEBAR
════════════════════════ */
.sd {
  background: var(--navy);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

/* Hero photo */
.sd-hero {
  background: var(--navy2);
  padding: calc(28px*var(--cv-gm,1)) calc(18px*var(--cv-gm,1)) calc(22px*var(--cv-gm,1));
  text-align: center;
  border-bottom: 3px solid var(--accent);
  position: relative;
}
.av {
  max-width: 175px; max-height: 200px;
  width: auto; height: auto;
  object-fit: contain;
  margin: 0 auto 12px;
  display: block;
  border-radius: 12px;
  border: 4px solid rgba(255,255,255,.35);
  background: rgba(255,255,255,.08);
  box-shadow: 0 4px 14px rgba(0,0,0,.18);
}
.av-i {
  width: 88px; height: 88px;
  border-radius: 6px;
  background: rgba(255,255,255,.07);
  border: 3px solid var(--accent);
  margin: 0 auto 12px;
  display: flex; align-items: center; justify-content: center;
  font-size: calc(1.9rem*var(--cv-fs,1)); font-weight:700; color: var(--accent);
}
.s-poste {
  font-size: calc(.92rem*var(--cv-fs,1)); font-weight: 700; color: #fff;
  line-height: calc(1.25*var(--cv-lh,1)); margin-bottom: 5px;
  word-break: break-word;
}
.s-nom {
  font-size: calc(.7rem*var(--cv-fs,1)); font-weight:500;
  color: rgba(255,255,255,.5);
  letter-spacing: .02em;
}

/* Corps sidebar */
.sd-body {
  padding: 0 0 20px;
  flex: 1;
  overflow: hidden;
}

/* Bloc sidebar */
.s-blk {
  padding: calc(14px*var(--cv-gm,1)) calc(18px*var(--cv-gm,1)) 0;
}
.s-blk + .s-blk {
  border-top: 1px solid rgba(255,255,255,.07);
  margin-top: calc(14px*var(--cv-gs,1));
}

/* Label de section sidebar */
.s-lbl {
  font-size: calc(.85rem*var(--cv-fs,1));
  font-weight: 700;
  letter-spacing: .2em;
  text-transform: uppercase;
  color: var(--accent);
  margin-bottom: 10px;
  display: flex;
  align-items: center;
  gap: 6px;
}
.s-lbl::after {
  content: '';
  flex: 1;
  height: 1px;
  background: rgba(255,255,255,.08);
}

/* Contact */
.ct-row {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  margin-bottom: calc(8px*var(--cv-gp,1));
  min-width: 0;
}
.ct-ico {
  width: 20px; height: 20px;
  min-width: 20px;
  background: rgba(var(--cv-accent-rgb,224,123,42),.15);
  border-radius: 4px;
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
}
.ct-ico svg { width: 10px; height: 10px; stroke: var(--accent); fill: none; stroke-width: 2; }
.ct-val {
  font-size: calc(.92rem*var(--cv-fs,1));
  color: rgba(255,255,255,.62);
  line-height: calc(1.45*var(--cv-lh,1));
  word-break: break-word;
  min-width: 0;
  flex: 1;
}

/* Compétences */
.sk-it { margin-bottom: calc(8px*var(--cv-gp,1)); }
.sk-nm { font-size: calc(.9rem*var(--cv-fs,1)); color: rgba(255,255,255,.75); font-weight: 600; margin-bottom: 3px; }
.sk-bar { display: flex; gap: 2px; }
.sk-seg { height: 3px; flex: 1; border-radius: 2px; background: rgba(255,255,255,.1); }
.sk-seg.on { background: var(--accent); }

/* Langues */
.lg-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 4px 0;
  border-bottom: 1px solid rgba(255,255,255,.05);
}
.lg-row:last-child { border-bottom: none; }
.lg-nm { font-size: calc(.9rem*var(--cv-fs,1)); color: rgba(255,255,255,.75); font-weight: 600; }
.lg-lv { font-size: calc(.8rem*var(--cv-fs,1)); color: var(--accent); font-weight: 600; }

/* Tags intérêts */
.tags { display: flex; flex-wrap: wrap; gap: 4px; }
.tag {
  font-size: calc(.88rem*var(--cv-fs,1));
  color: rgba(255,255,255,.5);
  border: 1px solid rgba(255,255,255,.12);
  border-radius: 3px;
  padding: 2px 7px;
  line-height: calc(1.6*var(--cv-lh,1));
}

/* Infos civiles */
.ci-row { display: flex; flex-direction: column; margin-bottom: calc(6px*var(--cv-gp,1)); }
.ci-lb { font-size: calc(.72rem*var(--cv-fs,1)); text-transform: uppercase; letter-spacing: .1em; color: rgba(255,255,255,.3); }
.ci-vl { font-size: calc(.88rem*var(--cv-fs,1)); color: rgba(255,255,255,.62); font-weight: 500; }

/* ════════════════════════
   MAIN
════════════════════════ */
.mn {
  display: flex;
  flex-direction: column;
  background: var(--white);
  min-width: 0;
}

/* Header main */
.mn-hd {
  padding: calc(28px*var(--cv-gm,1)) calc(30px*var(--cv-gm,1)) 0;
  position: relative;
  overflow: hidden;
}
.mn-hd::after {
  content: '';
  position: absolute;
  top: 0; right: 0;
  border-style: solid;
  border-width: 0 56px 56px 0;
  border-color: transparent var(--accent) transparent transparent;
}
.mn-poste {
  font-family: var(--cv-font,'Playfair Display', serif);
  font-size: calc(1.7rem*var(--cv-fs,1));
  font-weight:700;
  color: var(--navy);
  line-height: calc(1.1*var(--cv-lh,1));
  margin-bottom: 4px;
  word-break: break-word;
}
.mn-nom {
  font-size: calc(.9rem*var(--cv-fs,1));
  font-weight:500;
  color: var(--mu);
  margin-bottom: 16px;
}

/* Barre contact main */
.mn-cbar {
  display: flex;
  flex-wrap: wrap;
  border: 1px solid var(--bd);
  border-radius: 6px;
  overflow: hidden;
  background: var(--lt);
  margin-bottom: 0;
}
.mn-ci {
  display: flex;
  align-items: center;
  gap: 5px;
  font-size: calc(.9rem*var(--cv-fs,1));
  color: var(--mu);
  padding: 6px 11px;
  border-right: 1px solid var(--bd);
}
.mn-ci:last-child { border-right: none; }
.mn-ci svg { width: 9px; height: 9px; stroke: var(--accent); fill: none; stroke-width: 2; flex-shrink: 0; }

/* Séparateur orange */
.mn-sep {
  height: 3px;
  background: linear-gradient(90deg, var(--accent) 0%, var(--aclt) 60%, transparent 100%);
  margin: 0;
}

/* Corps main */
.mn-body {
  padding: calc(18px*var(--cv-gm,1)) calc(30px*var(--cv-gm,1)) calc(26px*var(--cv-gm,1));
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: calc(16px*var(--cv-gs,1));
}

/* Titre de section main */
.sec-ttl {
  font-size: calc(1.12rem*var(--cv-fs,1));
  font-weight: 700;
  letter-spacing: .18em;
  text-transform: uppercase;
  color: var(--accent);
  margin-bottom: calc(10px*var(--cv-gs,1));
  display: flex;
  align-items: center;
  gap: 8px;
}
.sec-ttl::after { content: ''; flex: 1; height: 1px; background: var(--bd); }

/* Résumé */
.resume-txt {
  font-size: calc(.95rem*var(--cv-fs,1));
  color: var(--mu);
  line-height: calc(1.8*var(--cv-lh,1));
  text-align: justify;
  background: var(--acbg);
  border-left: 3px solid var(--accent);
  padding: 10px 14px;
  border-radius: 0 5px 5px 0;
}
.resume-txt + .resume-txt { margin-top: 8px; }
.resume-sub-lbl {
  font-size: calc(.8rem*var(--cv-fs,1));
  font-weight: 700;
  letter-spacing: .12em;
  text-transform: uppercase;
  color: var(--accent);
  margin-bottom: 5px;
}

/* Expériences — timeline carrée */
.exp-item {
  display: grid;
  grid-template-columns: 10px 1fr;
  gap: 0 12px;
  margin-bottom: calc(12px*var(--cv-gp,1));
}
.exp-item:last-child { margin-bottom: 0; }
.exp-tl { display: flex; flex-direction: column; align-items: center; }
.exp-sq {
  width: 9px; height: 9px;
  background: var(--accent);
  border-radius: 2px;
  flex-shrink: 0;
  margin-top: 3px;
}
.exp-line { flex: 1; width: 1px; background: var(--bd); margin-top: 4px; }
.exp-body {}
.exp-hdr {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  flex-wrap: wrap;
  gap: 2px 8px;
  margin-bottom: 1px;
}
.exp-poste {
  font-size: calc(1.04rem*var(--cv-fs,1));
  font-weight: 700;
  color: var(--navy);
  flex: 1 1 auto;
  min-width: 0;
  word-break: break-word;
}
.exp-date {
  font-size: calc(.85rem*var(--cv-fs,1));
  font-weight: 600;
  color: var(--accent);
  background: var(--acbg);
  padding: 2px 7px;
  border-radius: 3px;
  white-space: nowrap;
  flex: 0 0 auto;
}
.exp-co {
  font-size: calc(.92rem*var(--cv-fs,1));
  color: var(--mu);
  font-weight: 500;
  margin-bottom: 4px;
}
.exp-loc {
  opacity: .7;
  font-weight:500;
}
.exp-desc {
  font-size: calc(.9rem*var(--cv-fs,1));
  color: var(--mu);
  line-height: calc(1.65*var(--cv-lh,1));
}

/* Formations — une formation par ligne */
.form-g { display: grid; grid-template-columns: 1fr; gap: 7px; }
.form-it {
  background: var(--lt);
  border-left: 3px solid var(--accent);
  padding: 8px 10px;
  border-radius: 0 5px 5px 0;
}
.form-head { display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 2px 10px; }
.form-dip { font-size: calc(.94rem*var(--cv-fs,1)); font-weight: 700; color: var(--navy); margin-bottom: 2px; word-break: break-word; flex: 1 1 auto; min-width: 0; line-height: calc(1.35*var(--cv-lh,1)); }
.form-etab { font-size: calc(.9rem*var(--cv-fs,1)); color: var(--mu); margin-bottom: 2px; }
.form-yr { font-size: calc(.85rem*var(--cv-fs,1)); color: var(--accent); font-weight: 600; white-space: nowrap; flex-shrink: 0; margin-left: auto; }

/* Projets */
.proj-g { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px,1fr)); gap: 7px; }
.proj-it {
  border: 1px solid var(--bd);
  border-radius: 6px;
  padding: 10px;
  background: var(--lt);
}
.proj-nm { font-size: calc(.95rem*var(--cv-fs,1)); font-weight: 700; color: var(--navy); margin-bottom: 3px; }
.proj-ds { font-size: calc(.88rem*var(--cv-fs,1)); color: var(--mu); line-height: calc(1.5*var(--cv-lh,1)); margin-bottom: 6px; }
.proj-ts { display: flex; flex-wrap: wrap; gap: 3px; }
.proj-t { font-size: calc(.58rem*var(--cv-fs,1)); font-weight: 600; background: var(--acbg); color: var(--navy); padding: 2px 6px; border-radius: 3px; }
.proj-links { display: flex; gap: 10px; margin-top: 6px; }
.proj-link {
  font-size: calc(.62rem*var(--cv-fs,1));
  font-weight: 600;
  color: var(--accent);
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  gap: 3px;
}
.proj-link svg { width: 9px; height: 9px; stroke: var(--accent); fill: none; stroke-width: 2; }

/* Certifications */
.cert-it {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 8px;
  padding: 7px 10px;
  border-left: 3px solid var(--accent);
  background: var(--lt);
  border-radius: 0 5px 5px 0;
  margin-bottom: 5px;
}
.cert-nm { font-size: calc(.95rem*var(--cv-fs,1)); font-weight: 700; color: var(--ink); }
.cert-org { font-size: calc(.88rem*var(--cv-fs,1)); color: var(--mu); margin-top: 1px; }
.cert-lk { font-size: calc(.62rem*var(--cv-fs,1)); font-weight: 600; color: var(--accent); text-decoration: none; margin-top: 2px; display: inline-block; }
.cert-dt { font-size: calc(.82rem*var(--cv-fs,1)); font-weight: 600; color: var(--accent); white-space: nowrap; flex-shrink: 0; }

/* Références */
.ref-g { display: grid; grid-template-columns: 1fr 1fr; gap: 7px; }
.ref-it {
  padding: 9px 11px;
  border: 1px solid var(--bd);
  border-top: 3px solid var(--accent);
  border-radius: 0 0 6px 6px;
}
.ref-nm { font-size: calc(.93rem*var(--cv-fs,1)); font-weight: 700; color: var(--navy); }
.ref-ps { font-size: calc(.85rem*var(--cv-fs,1)); color: var(--accent); font-weight: 600; margin-top: 1px; }
.ref-co { font-size: calc(.85rem*var(--cv-fs,1)); color: var(--mu); }
.ref-ct { font-size: calc(.85rem*var(--cv-fs,1)); color: var(--mu); margin-top: 3px; display: flex; align-items: center; gap: 4px; }
.ref-ct svg { width: 10px; height: 10px; stroke: var(--mu); fill: none; stroke-width: 2; flex-shrink: 0; }

/* Compétences (main) */
.sk-g { display: grid; grid-template-columns: 1fr 1fr; gap: 9px 16px; }
.sk-pills { display: flex; flex-direction: column; gap: 6px; }
.sk-pill { font-size: calc(.9rem*var(--cv-fs,1)); font-weight: 700; color: var(--navy); }

/* Print */
@media print {
  body { background: #fff; }
  .cv { box-shadow: none; max-width: 100%; }
  * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
  @page { size: A4; margin: 6mm; }
}
@media (max-width:760px) {
  .cv { min-width: 760px; }
  .ref-g { grid-template-columns: 1fr; }
  .sk-g { grid-template-columns: 1fr; }
}
</style>
<?=cvHead($cv,'cvorange')?>
</head>
<body>
<div class="cv">

<!-- ════════ SIDEBAR ════════ -->
<aside class="sd">
  <div class="sd-hero"<?=cvMark('identite')?>>
    <?php if ($photo): ?>
      <img src="<?= $photo ?>" class="av" alt="Photo">
    <?php endif; ?>
    <div class="s-nom"><?= $nom ?> <?= $prenom ?></div>
  </div>

  <div class="sd-body">

    <!-- Contact -->
    <?php if ($tel || $email || $wa || $loc || $linkedin || $github || $siteweb || $porturl): ?>
    <div class="s-blk">
      <div class="s-lbl"><?=cvT('Contact')?></div>
      <?php if ($tel): ?><div class="ct-row"><div class="ct-ico"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2A19.79 19.79 0 013 5.18 2 2 0 015 3h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L9.09 10.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 17.92z"/></svg></div><div class="ct-val"><a href="tel:<?= preg_replace('/\s+/','',$tel) ?>" style="color:inherit;text-decoration:none"><?= $tel ?></a></div></div><?php endif; ?>
      <?php if ($wa && $wa !== $tel): ?><div class="ct-row"><div class="ct-ico"><svg viewBox="0 0 24 24" style="fill:var(--accent);stroke:none"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.29-1.39a9.9 9.9 0 004.75 1.21h.005c5.46 0 9.91-4.45 9.91-9.91C21.98 6.45 17.53 2 12.04 2zm0 18.02h-.004a8.1 8.1 0 01-4.14-1.13l-.297-.176-3.14.82.84-3.06-.194-.314A8.08 8.08 0 013.9 11.91c0-4.48 3.65-8.13 8.14-8.13 4.48 0 8.13 3.65 8.13 8.13 0 4.49-3.65 8.11-8.13 8.11z"/><path d="M16.4 14.15c-.24-.12-1.4-.69-1.62-.77-.22-.08-.38-.12-.54.12-.16.24-.62.77-.76.93-.14.16-.28.18-.52.06-.24-.12-1.02-.38-1.94-1.2-.72-.64-1.2-1.43-1.34-1.67-.14-.24-.015-.37.105-.49.108-.108.24-.28.36-.42.12-.14.16-.24.24-.4.08-.16.04-.3-.02-.42-.06-.12-.54-1.3-.74-1.78-.195-.465-.393-.402-.54-.41-.14-.007-.3-.008-.46-.008-.16 0-.42.06-.64.3-.22.24-.84.82-.84 2 0 1.18.86 2.32.98 2.48.12.16 1.7 2.6 4.12 3.64.576.25 1.025.4 1.375.51.578.184 1.104.158 1.52.096.464-.07 1.428-.583 1.63-1.146.2-.563.2-1.045.14-1.146-.06-.1-.22-.16-.46-.28z"/></svg></div><div class="ct-val"><a href="https://wa.me/<?= preg_replace('/[^0-9]+/','',$wa) ?>" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none"><?= $wa ?></a></div></div><?php endif; ?>
      <?php if ($email): ?><div class="ct-row"><div class="ct-ico"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div><div class="ct-val"><a href="mailto:<?= $email ?>" style="color:inherit;text-decoration:none"><?= $email ?></a></div></div><?php endif; ?>
      <?php if ($loc): ?><div class="ct-row"><div class="ct-ico"><svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg></div><div class="ct-val"><?= $loc ?></div></div><?php endif; ?>
      <?php if ($linkedin): ?><div class="ct-row"><div class="ct-ico"><svg viewBox="0 0 24 24"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg></div><div class="ct-val"><a href="<?= eo_url($linkedin) ?>" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none"><?= $linkedin ?></a></div></div><?php endif; ?>
      <?php if ($github): ?><div class="ct-row"><div class="ct-ico"><svg viewBox="0 0 24 24"><path d="M9 19c-5 1.5-5-2.5-7-3m14 6v-3.87a3.37 3.37 0 00-.94-2.61c3.14-.35 6.44-1.54 6.44-7A5.44 5.44 0 0020 4.77 5.07 5.07 0 0019.91 1S18.73.65 16 2.48a13.38 13.38 0 00-7 0C6.27.65 5.09 1 5.09 1A5.07 5.07 0 005 4.77a5.44 5.44 0 00-1.5 3.78c0 5.42 3.3 6.61 6.44 7A3.37 3.37 0 009 18.13V22"/></svg></div><div class="ct-val"><a href="<?= eo_url($github) ?>" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none"><?= $github ?></a></div></div><?php endif; ?>
      <?php if ($siteweb): ?><div class="ct-row"><div class="ct-ico"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg></div><div class="ct-val"><a href="<?= eo_url($siteweb) ?>" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none"><?= $siteweb ?></a></div></div><?php endif; ?>
      <?php if ($porturl): ?><div class="ct-row"><div class="ct-ico"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg></div><div class="ct-val"><a href="<?= eo_url($porturl) ?>" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none"><?= $porturl ?></a></div></div><?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Informations personnelles -->
    <?php if ($ddn || $nat || $genre || $sm || $lieu_n): ?>
    <div class="s-blk">
      <div class="s-lbl"><?=cvT('Informations')?></div>
      <?php if ($ddn):    ?><div class="ci-row"><span class="ci-lb"><?=cvT('Naissance')?></span><span class="ci-vl"><?= $ddn ?><?= $lieu_n ? ', ' . $lieu_n : '' ?></span></div><?php endif; ?>
      <?php if ($nat):    ?><div class="ci-row"><span class="ci-lb"><?=cvT('Nationalité')?></span><span class="ci-vl"><?= $nat ?></span></div><?php endif; ?>
      <?php if ($genre):  ?><div class="ci-row"><span class="ci-lb"><?=cvT('Genre')?></span><span class="ci-vl"><?= $genre ?></span></div><?php endif; ?>
      <?php if ($sm):     ?><div class="ci-row"><span class="ci-lb"><?=cvT('Situation')?></span><span class="ci-vl"><?= $sm ?></span></div><?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Langues -->
<?php ob_start();?>
    <?php if (!empty($lang)): ?>
    <div class="s-blk">
      <div class="s-lbl"><?=$stt('langues','Langues')?></div>
      <?php foreach ($lang as $l): ?>
      <div class="lg-row">
        <span class="lg-nm"><?= htmlspecialchars($l['langue'] ?? '') ?></span>
        <span class="lg-lv"><?= $lvlLang[$l['niveau'] ?? ''] ?? htmlspecialchars($l['niveau'] ?? '') ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
<?php $blk['langues']=cvSec('langues',ob_get_clean());?>
<?php ob_start();?>
    <?php if (!empty($int_)): ?>
    <div class="s-blk">
      <div class="s-lbl"><?=$stt('interets','Intérêts')?></div>
      <div class="tags">
        <?php foreach ($int_ as $i): ?>
          <span class="tag"><?= htmlspecialchars(is_array($i) ? ($i['interet'] ?? '') : $i) ?></span>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
<?php $blk['interets']=cvSec('interets',ob_get_clean());?>
<?php foreach(cvSectionsOfColumn($cfg,'side',["langues", "interets"]) as $__k){echo $blk[$__k]??cvExtra($__k);}?>

  </div><!-- /.sd-body -->
</aside>

<!-- ════════ MAIN ════════ -->
<main class="mn">
  <div class="mn-hd">
    <?php if ($titre): ?><div class="mn-poste"><?= $titre ?></div><?php endif; ?>
    <div class="mn-nom"><?= $nom ?> <?= $prenom ?></div>
  </div>
  <div class="mn-sep"></div>

  <div class="mn-body">

    <!-- Profil professionnel -->
<?php ob_start();?>
    <?php if ($profil_raw || $objectif_raw): ?>
    <section>
      <div class="sec-ttl"><?=$stt('profil','Profil professionnel')?></div>
      <?php if ($profil_raw): ?><div class="resume-txt"><?= cvRich($profil_raw) ?></div><?php endif; ?>
      <?php if ($objectif_raw): ?><div class="resume-txt"<?= $profil_raw ? ' style="margin-top:10px"' : '' ?>><?= cvRich($objectif_raw) ?></div><?php endif; ?>
    </section>
    <?php endif; ?>
<?php $blk['profil']=cvSec('profil',ob_get_clean());?>
<?php ob_start();?>
    <?php if (!empty($exp)): ?>
    <section>
      <div class="sec-ttl"><?=$stt('experiences','Expériences professionnelles')?></div>
      <?php foreach ($exp as $i => $e): ?>
      <div class="exp-item">
        <div class="exp-tl">
          <div class="exp-sq"></div>
          <?php if ($i < count($exp) - 1): ?><div class="exp-line"></div><?php endif; ?>
        </div>
        <div class="exp-body">
          <div class="exp-hdr">
            <span class="exp-poste"><?= htmlspecialchars($e['poste'] ?? '') ?></span>
            <span class="exp-date">
              <?= htmlspecialchars(cvDate($e['date_debut'] ?? '')) ?>
              <?php if (!empty($e['date_fin'])): echo ' — ' . htmlspecialchars(cvDate($e['date_fin'])); elseif (!empty($e['en_cours'])): echo ' — '.cvT('Présent'); endif; ?>
            </span>
          </div>
          <div class="exp-co">
            <?= htmlspecialchars($e['entreprise'] ?? '') ?>
            <?php
              $exp_loc = array_filter([$e['ville'] ?? '', $e['pays'] ?? '']);
              if ($exp_loc) echo '<span class="exp-loc"> · ' . htmlspecialchars(implode(', ', $exp_loc)) . '</span>';
            ?>
          </div>
          <?php if (!empty($e['description'])): ?>
            <div class="exp-desc"><?= cvRich($e['description']) ?></div>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </section>
    <?php endif; ?>
<?php $blk['experiences']=cvSec('experiences',ob_get_clean());?>
<?php ob_start();?>
    <?php if (!empty($form)): ?>
    <section>
      <div class="sec-ttl"><?=$stt('formations','Formation')?></div>
      <div class="form-g">
        <?php foreach ($form as $f): ?>
        <div class="form-it">
          <div class="form-head">
            <div class="form-dip"><?= htmlspecialchars($f['diplome'] ?? '') ?></div>
            <?php if (!empty($f['annee_debut']) || !empty($f['annee_fin'])): ?>
              <div class="form-yr">
                <?= htmlspecialchars(cvDate($f['annee_debut'] ?? '')) ?>
                <?= !empty($f['annee_fin']) ? '–' . htmlspecialchars(cvDate($f['annee_fin'])) : '' ?>
              </div>
            <?php endif; ?>
          </div>
          <div class="form-etab">
            <?= htmlspecialchars($f['etablissement'] ?? '') ?>
            <?php
              $form_loc = array_filter([$f['ville'] ?? '', $f['pays'] ?? '']);
              if ($form_loc) echo ', ' . htmlspecialchars(implode(', ', $form_loc));
            ?>
          </div>
          <?php if (!empty($f['description'])): ?>
            <div class="exp-desc" style="margin-top:4px"><?= cvRich($f['description']) ?></div>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>
<?php $blk['formations']=cvSec('formations',ob_get_clean());?>
<?php ob_start();?>
    <?php if (!empty($comp)): ?>
    <section>
      <div class="sec-ttl"><?=$stt('competences','Compétences')?></div>
      <div class="sk-pills">
        <?php foreach ($comp as $c): ?>
        <span class="sk-pill"><?= htmlspecialchars($c['nom'] ?? '') ?></span>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>
<?php $blk['competences']=cvSec('competences',ob_get_clean());?>
<?php ob_start();?>
    <?php if (!empty($proj)): ?>
    <section>
      <div class="sec-ttl"><?=$stt('logiciels','Logiciels')?></div>
      <div class="sk-pills">
        <?php foreach ($proj as $p): ?>
        <span class="sk-pill"><?= htmlspecialchars($p['nom'] ?? '') ?></span>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>
<?php $blk['logiciels']=cvSec('logiciels',ob_get_clean());?>
<?php ob_start();?>
    <?php if (!empty($cert)): ?>
    <section>
      <div class="sec-ttl"><?=$stt('certifications','Certifications')?></div>
      <?php foreach ($cert as $c): ?>
      <div class="cert-it">
        <div>
          <div class="cert-nm"><?= htmlspecialchars($c['nom'] ?? '') ?></div>
          <?php if (!empty($c['organisme'])): ?><div class="cert-org"><?= htmlspecialchars($c['organisme']) ?></div><?php endif; ?>
          <?php if (!empty($c['url'])): ?><a class="cert-lk" href="<?= htmlspecialchars($c['url']) ?>" target="_blank" rel="noopener"><?=cvT('Voir le certificat →')?></a><?php endif; ?>
        </div>
        <?php if (!empty($c['date'])): ?><span class="cert-dt"><?= htmlspecialchars(cvDate($c['date'])) ?></span><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </section>
    <?php endif; ?>
<?php $blk['certifications']=cvSec('certifications',ob_get_clean());?>
<?php ob_start();?>
    <?php if (!empty($ref)): ?>
    <section>
      <div class="sec-ttl"><?=$stt('references','Références')?></div>
      <div class="ref-g">
        <?php foreach ($ref as $r): ?>
        <div class="ref-it">
          <div class="ref-nm"><?= htmlspecialchars($r['nom'] ?? '') ?></div>
          <div class="ref-ps"><?= htmlspecialchars($r['poste'] ?? '') ?></div>
          <div class="ref-co"><?= htmlspecialchars($r['entreprise'] ?? '') ?></div>
          <?php if (!empty($r['telephone'])): ?><div class="ref-ct"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2A19.79 19.79 0 013 5.18 2 2 0 015 3h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L9.09 10.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 17.92z"/></svg><?= htmlspecialchars($r['telephone']) ?></div><?php endif; ?>
          <?php if (!empty($r['email'])): ?><div class="ref-ct"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg><?= htmlspecialchars($r['email']) ?></div><?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>
<?php $blk['references']=cvSec('references',ob_get_clean());?>
<?php foreach(cvSectionsOfColumn($cfg,'main',["profil", "experiences", "formations", "competences", "logiciels", "certifications", "references"]) as $__k){echo $blk[$__k]??cvExtra($__k);}?>

  </div><!-- /.mn-body -->
</main>

</div><!-- /.cv -->
</body>
</html>
