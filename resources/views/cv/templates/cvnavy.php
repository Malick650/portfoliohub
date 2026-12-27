<?php
// cvnavy.php — Reproduction fidèle du modèle "Teal Sidebar" fourni (capture d'écran)
if (!isset($cv)||empty($cv)){echo '<p style="color:red;text-align:center;padding:40px">Aucun CV fourni.</p>';return;}
cvBegin($cv);
function tnavy_f($cv,$k){return htmlspecialchars($cv[$k]??'',ENT_QUOTES,'UTF-8');}
function tnavy_url($u){$u=trim($u);if($u==='')return'';return htmlspecialchars(preg_match('#^https?://#i',$u)?$u:'https://'.$u,ENT_QUOTES,'UTF-8',false);}
function tnavy_a($cv,$k){$v=$cv[$k]??[];return is_array($v)?$v:(json_decode($v,true)??[]);}
function tnavy_d($d){return cvBirthDate($d);}
function tnavy_sm($v){return['celibataire'=>cvT('Célibataire'),'celibataire_sans_enfant'=>cvT('Célibataire sans enfant'),'celibataire_avec_enfant'=>cvT('Célibataire avec enfant'),'marie'=>cvT('Marié(e)'),'divorce'=>cvT('Divorcé(e)'),'veuf'=>cvT('Veuf/Veuve'),'concubinage'=>cvT('En concubinage'),'pacse'=>cvT('Pacsé(e)')][$v]??(is_string($v)?$v:'');}
function tnavy_gn($v){return['homme'=>cvT('Homme'),'femme'=>cvT('Femme'),'autre'=>cvT('Autre')][$v]??'';}
$prenom=tnavy_f($cv,'prenom');$nom=tnavy_f($cv,'nom');$titre=tnavy_f($cv,'titre_poste');
$email=tnavy_f($cv,'email');$tel=tnavy_f($cv,'telephone');$wa=tnavy_f($cv,'whatsapp');
$loc=tnavy_f($cv,'localisation');$nat=tnavy_f($cv,'nationalite');
$ddn=tnavy_d($cv['date_naissance']??'');$lieu=tnavy_f($cv,'lieu_naissance');
$genre=tnavy_gn(tnavy_f($cv,'genre'));$sm=tnavy_sm(tnavy_f($cv,'situation_matrimoniale'));
$linkedin=tnavy_f($cv,'linkedin');$github=tnavy_f($cv,'github');
$porturl=tnavy_f($cv,'portfolio_url');$siteweb=tnavy_f($cv,'site_web');
$profil=cvRich($cv['profil_resume']??'');$objectif=cvRich($cv['objectif_professionnel']??'');
$photo=cvPhoto($cv);
$init=strtoupper(mb_substr($nom,0,1).mb_substr($prenom,0,1));
$comp=tnavy_a($cv,'competences');$lang=tnavy_a($cv,'langues');$form=tnavy_a($cv,'formations');
$exp=tnavy_a($cv,'experiences');$proj=tnavy_a($cv,'projets');$cert=tnavy_a($cv,'certifications');
$int_=tnavy_a($cv,'centres_interet');$ref=tnavy_a($cv,'references_pro');
// Niveaux compétences -> nombre de segments remplis (sur 5) façon "pointillés" du modèle
$lvlBars=['1'=>1,'2'=>2,'3'=>3,'4'=>4,'5'=>5,'debutant'=>1,'intermediaire'=>3,'avance'=>4,'expert'=>5];
// Niveaux langues -> pourcentage pour le cercle de progression
$lvlLangCECR=['debutant'=>'A1-A2','intermediaire'=>'B1-B2','avance'=>'C1-C2','bilingue'=>cvT('Bilingue'),'natif'=>cvT('Natif')];
if(!function_exists('cvLoadSectionConfig')){$__h=__DIR__.'/../../../config/cv_custom.php';if(is_file($__h))require_once $__h;}
$cfg=function_exists('cvLoadSectionConfig')?cvLoadSectionConfig($cv):['titles'=>[],'order'=>[]];
$stt=function($k,$d) use($cfg){return htmlspecialchars($cfg['titles'][$k]??cvT($d),ENT_QUOTES,'UTF-8');};
$blk=[];
?>
<!DOCTYPE html>
<html lang="<?=cvLang()?>">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=$nom?> <?=$prenom?></title>
<style>
@import url('/css/polices.css?v=1');

:root{
  --teal-dark:var(--cv-accent-d45,#0d3b3e);
  --teal:var(--cv-accent,#1d6f72);
  --teal-mid:var(--cv-accent-l10,#2a8588);
  --teal-light:var(--cv-accent-l25,#3fa6a3);
  --ink:var(--cv-ink,#1f2d2d);
  --mu:var(--cv-ink-l35,#6b7878);
  --bd:#e3e9e8;
  --paper:var(--cv-paper,#ffffff);
  --bg-page:var(--cv-paper-d04,#eef2f2);
}
*{box-sizing:border-box;margin:0;padding:0}
body{overflow-wrap:break-word}.cv>*{min-width:0}
body{font-family:var(--cv-font,'Poppins',sans-serif);background:var(--bg-page);color:var(--ink);font-size:calc(15.5px*var(--cv-fs,1));line-height:calc(1.7*var(--cv-lh,1));font-weight:500}

.cv{display:grid;grid-template-columns:255px 1fr;max-width:960px;margin:0 auto;background:var(--paper);min-height:100vh;box-shadow:0 12px 50px rgba(0,0,0,.12)}

/* ══════════ SIDEBAR TEAL ══════════ */
.sd{background:linear-gradient(170deg,var(--teal-dark) 0%,var(--teal) 100%);color:#fff;display:flex;flex-direction:column;position:relative}

.sd-top{padding:calc(36px*var(--cv-gm,1)) calc(26px*var(--cv-gm,1)) calc(24px*var(--cv-gm,1));text-align:center}
.av-wrap{max-width:200px;max-height:200px;margin:0 auto 16px;display:flex;align-items:center;justify-content:center}
.av{max-width:200px;max-height:200px;width:auto;height:auto;object-fit:contain;display:block;border-radius:12px;border:4px solid rgba(255,255,255,.35);background:rgba(255,255,255,.08);box-shadow:0 4px 14px rgba(0,0,0,.18)}
.av-i{width:104px;height:104px;border-radius:50%;background:rgba(255,255,255,.14);display:flex;align-items:center;justify-content:center;font-size:calc(1.9rem*var(--cv-fs,1));font-weight:700;color:#fff}
.s-poste{font-size:calc(1.1rem*var(--cv-fs,1));font-weight:700;letter-spacing:.03em;text-transform:uppercase;line-height:calc(1.3*var(--cv-lh,1));color:#fff}
.s-name{font-size:calc(.74rem*var(--cv-fs,1));font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:rgba(255,255,255,.78);margin-top:5px}

.sd-body{padding:0 calc(24px*var(--cv-gm,1)) calc(30px*var(--cv-gm,1));flex:1;display:flex;flex-direction:column;gap:calc(24px*var(--cv-gs,1))}

/* Bloc encadré (CONTACT / SKILLS / SOFTWARE / LANGUAGES) */
.box{background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.16);border-radius:8px;padding:16px 16px 18px}
.box-ttl{font-size:calc(.95rem*var(--cv-fs,1));font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:#fff;text-align:center;margin-bottom:14px;position:relative}

/* Contact */
.ct-row{display:flex;align-items:flex-start;gap:10px;margin-bottom:calc(11px*var(--cv-gp,1));font-size:calc(.92rem*var(--cv-fs,1))}
.ct-row:last-child{margin-bottom:0}
.ct-ico{width:22px;height:22px;min-width:22px;border-radius:50%;background:rgba(255,255,255,.18);display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:1px}
.ct-ico svg{width:11px;height:11px;stroke:#fff;fill:none;stroke-width:2}
.ct-val{color:rgba(255,255,255,.88);word-break:break-word;line-height:calc(1.4*var(--cv-lh,1));flex:1 1 auto;min-width:0}
.ct-val a{color:rgba(255,255,255,.88);text-decoration:none}

/* Skills / Software — pills, nom seul */
.sk-pills{display:flex;flex-direction:column;gap:6px}
.sk-pill{font-size:calc(.9rem*var(--cv-fs,1));color:rgba(255,255,255,.92);font-weight:600;line-height:calc(1.5*var(--cv-lh,1))}

/* Languages — barre continue */
.lang-row{margin-bottom:calc(10px*var(--cv-gp,1))}
.lang-row:last-child{margin-bottom:0}
.lang-top{display:flex;justify-content:space-between;align-items:baseline;margin-bottom:4px;font-size:calc(.9rem*var(--cv-fs,1))}
.lang-nm{font-size:calc(.9rem*var(--cv-fs,1));font-weight:500;color:rgba(255,255,255,.92);text-transform:none;letter-spacing:normal}
.lang-lv{font-size:calc(.62rem*var(--cv-fs,1));font-weight:600;color:rgba(255,255,255,.55);text-transform:uppercase;letter-spacing:.04em}
.lang-bar{height:5px;border-radius:3px;background:rgba(255,255,255,.22);overflow:hidden}
.lang-fill{height:100%;border-radius:3px;background:#fff}

/* Hobbies bandeau bas */
.hob-band{background:rgba(0,0,0,.18);padding:14px 24px;margin-top:auto}
.hob-ttl{font-size:calc(.85rem*var(--cv-fs,1));font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:rgba(255,255,255,.55);margin-bottom:8px}
.hob-tags{display:flex;flex-wrap:wrap;gap:6px}
.hob-tag{font-size:calc(.9rem*var(--cv-fs,1));color:#fff;background:rgba(255,255,255,.12);padding:4px 10px;border-radius:50px}

/* ══════════ COLONNE PRINCIPALE ══════════ */
.mn{background:var(--paper);padding:calc(38px*var(--cv-gm,1)) calc(38px*var(--cv-gm,1)) calc(42px*var(--cv-gm,1));display:flex;flex-direction:column;gap:calc(26px*var(--cv-gs,1))}

.mn-head{margin-bottom:4px}
.mn-poste{font-size:calc(1.7rem*var(--cv-fs,1));font-weight:700;letter-spacing:.03em;text-transform:uppercase;color:var(--teal-mid);line-height:calc(1.2*var(--cv-lh,1))}
.mn-name{font-size:calc(.95rem*var(--cv-fs,1));font-weight:600;letter-spacing:.08em;color:var(--ink);text-transform:uppercase;margin-top:5px}

/* ── Fil de timeline continu qui relie toutes les sections ── */
.tl-wrap{position:relative;padding-left:30px}
.tl-line{position:absolute;left:9px;top:10px;bottom:10px;width:2px;background:var(--teal-mid)}

.sec{position:relative;margin-bottom:calc(22px*var(--cv-gs,1))}
.sec:last-child{margin-bottom:0}
.sec-ttl{display:flex;align-items:center;font-size:calc(1.12rem*var(--cv-fs,1));font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--teal-dark);margin-bottom:14px;position:relative}
.sec-bullet{width:20px;height:20px;min-width:20px;border-radius:50%;background:var(--teal);display:flex;align-items:center;justify-content:center;margin-left:-30px;margin-right:10px;border:2px solid var(--paper);z-index:1}
.sec-bullet svg{width:10px;height:10px;stroke:#fff;fill:none;stroke-width:2.4}

.about-txt{font-size:calc(.95rem*var(--cv-fs,1));color:var(--mu);line-height:calc(1.85*var(--cv-lh,1))}

/* Education / Experience entries — point sur le fil de timeline */
.entry{margin-bottom:calc(16px*var(--cv-gp,1));padding-left:2px;position:relative}
.entry:last-child{margin-bottom:0}
.entry-meta{display:flex;align-items:baseline;justify-content:space-between;gap:10px;font-size:calc(.92rem*var(--cv-fs,1));font-weight:700;color:var(--ink);text-transform:uppercase;letter-spacing:.02em;margin-bottom:3px}
.entry-meta-org{flex:1;min-width:0}
.entry-date{flex-shrink:0;font-size:calc(.66rem*var(--cv-fs,1));font-weight:700;color:#fff;background:var(--teal-mid);padding:3px 10px;border-radius:50px;white-space:nowrap;letter-spacing:.03em}
.entry-role{font-size:calc(1.04rem*var(--cv-fs,1));font-weight:600;color:var(--teal-mid);margin-bottom:5px;position:relative}
.entry-loc{opacity:.7;font-weight:400}
.entry-role::before{content:'';position:absolute;left:-30px;top:50%;transform:translateY(-50%);width:9px;height:9px;border-radius:50%;background:var(--teal-mid);border:2px solid var(--paper)}
.entry-desc{font-size:calc(.9rem*var(--cv-fs,1));color:var(--mu);line-height:calc(1.75*var(--cv-lh,1))}

/* Reference grid */
.ref-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px 24px}
.ref-it{font-size:calc(.93rem*var(--cv-fs,1));line-height:calc(1.6*var(--cv-lh,1))}
.ref-nm{font-weight:700;color:var(--ink)}
.ref-ps{color:var(--teal-mid);font-weight:600;font-size:calc(.85rem*var(--cv-fs,1));margin-bottom:2px}
.ref-ct{color:var(--mu);font-size:calc(.85rem*var(--cv-fs,1))}

/* Projets / Certifications réutilisent .entry */
.pj-tags{display:flex;flex-wrap:wrap;gap:5px;margin-top:6px}
.pj-tag{font-size:calc(.62rem*var(--cv-fs,1));font-weight:600;color:var(--teal-dark);background:var(--cv-accent-l88,#e6f1f1);padding:3px 9px;border-radius:50px}

@media print{
  body{background:#fff}
  .cv{box-shadow:none;max-width:100%}
  *{-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important}
  @page{size:A4;margin:0}
  .sd{background:linear-gradient(170deg,var(--teal-dark) 0%,var(--teal) 100%)!important}
}
@media (max-width:760px){
  .cv{min-width:760px}
  .ref-grid{grid-template-columns:1fr}
}
</style>
<?=cvHead($cv,'cvnavy')?>
</head>
<body>
<div class="cv">

<!-- ══════════ SIDEBAR ══════════ -->
<aside class="sd">
  <div class="sd-top"<?=cvMark('identite')?>>
    <div class="av-wrap">
      <?php if($photo):?><img src="<?=$photo?>" class="av" alt="Photo"><?php endif;?>
    </div>
    <?php if($titre):?><div class="s-poste"><?=$titre?></div><?php endif;?>
    <div class="s-name"><?=$nom?> <?=$prenom?></div>
  </div>

  <div class="sd-body">

    <!-- CONTACT -->
    <?php if($tel||$wa||$email||$loc||$linkedin||$github||$porturl||$siteweb):?>
    <div class="box"<?=cvMark('identite')?>>
      <div class="box-ttl"><?=cvT('Contact')?></div>
      <?php if($tel):?><div class="ct-row"><div class="ct-ico"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72c.13.96.36 1.9.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0122 16.92z"/></svg></div><span class="ct-val"><a href="tel:<?=preg_replace('/\s+/','',$tel)?>" style="color:inherit;text-decoration:none"><?=$tel?></a></span></div><?php endif;?>
      <?php if($wa):?><div class="ct-row"><div class="ct-ico"><svg viewBox="0 0 24 24" style="fill:#fff;stroke:none"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.29-1.39a9.9 9.9 0 004.75 1.21h.005c5.46 0 9.91-4.45 9.91-9.91C21.98 6.45 17.53 2 12.04 2zm0 18.02h-.004a8.1 8.1 0 01-4.14-1.13l-.297-.176-3.14.82.84-3.06-.194-.314A8.08 8.08 0 013.9 11.91c0-4.48 3.65-8.13 8.14-8.13 4.48 0 8.13 3.65 8.13 8.13 0 4.49-3.65 8.11-8.13 8.11z"/><path d="M16.4 14.15c-.24-.12-1.4-.69-1.62-.77-.22-.08-.38-.12-.54.12-.16.24-.62.77-.76.93-.14.16-.28.18-.52.06-.24-.12-1.02-.38-1.94-1.2-.72-.64-1.2-1.43-1.34-1.67-.14-.24-.015-.37.105-.49.108-.108.24-.28.36-.42.12-.14.16-.24.24-.4.08-.16.04-.3-.02-.42-.06-.12-.54-1.3-.74-1.78-.195-.465-.393-.402-.54-.41-.14-.007-.3-.008-.46-.008-.16 0-.42.06-.64.3-.22.24-.84.82-.84 2 0 1.18.86 2.32.98 2.48.12.16 1.7 2.6 4.12 3.64.576.25 1.025.4 1.375.51.578.184 1.104.158 1.52.096.464-.07 1.428-.583 1.63-1.146.2-.563.2-1.045.14-1.146-.06-.1-.22-.16-.46-.28z"/></svg></div><span class="ct-val"><a href="https://wa.me/<?=preg_replace('/[^0-9]+/','',$wa)?>" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none"><?=$wa?></a></span></div><?php endif;?>
      <?php if($email):?><div class="ct-row"><div class="ct-ico"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div><span class="ct-val"><a href="mailto:<?=$email?>" style="color:inherit;text-decoration:none"><?=cvLigne($email)?></a></span></div><?php endif;?>
      <?php if($loc):?><div class="ct-row"><div class="ct-ico"><svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg></div><span class="ct-val"><?=$loc?></span></div><?php endif;?>
      <?php if($linkedin):?><div class="ct-row"><div class="ct-ico"><svg viewBox="0 0 24 24"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-4 0v7H8V9h4v1.5a4 4 0 014-1.5z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg></div><span class="ct-val"><a href="<?=tnavy_url($linkedin)?>" target="_blank" rel="noopener noreferrer"><?=cvLigne($linkedin)?></a></span></div><?php endif;?>
      <?php if($github):?><div class="ct-row"><div class="ct-ico"><svg viewBox="0 0 24 24"><path d="M9 19c-4.3 1.4-4.3-2.5-6-3m12 5v-3.5c0-1 .1-1.4-.5-2 2.8-.3 5.5-1.4 5.5-6a4.6 4.6 0 00-1.3-3.2 4.2 4.2 0 00-.1-3.2s-1.1-.3-3.5 1.3a12.3 12.3 0 00-6.2 0C6.5 1.6 5.4 1.9 5.4 1.9a4.2 4.2 0 00-.1 3.2A4.6 4.6 0 004 8.3c0 4.6 2.7 5.7 5.5 6-.6.6-.6 1.2-.5 2V19"/></svg></div><span class="ct-val"><a href="<?=tnavy_url($github)?>" target="_blank" rel="noopener noreferrer"><?=cvLigne($github)?></a></span></div><?php endif;?>
      <?php if($siteweb):?><div class="ct-row"><div class="ct-ico"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg></div><span class="ct-val"><a href="<?=tnavy_url($siteweb)?>" target="_blank" rel="noopener noreferrer"><?=cvLigne($siteweb)?></a></span></div><?php endif;?>
      <?php if($porturl):?><div class="ct-row"><div class="ct-ico"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg></div><span class="ct-val"><a href="<?=tnavy_url($porturl)?>" target="_blank" rel="noopener noreferrer"><?=cvLigne($porturl)?></a></span></div><?php endif;?>
    </div>
    <?php endif;?>

    <!-- INFORMATIONS PERSONNELLES -->
    <?php if($ddn||$lieu||$nat||$genre||$sm):?>
    <div class="box"<?=cvMark('identite')?>>
      <div class="box-ttl"><?=cvT('Informations')?></div>
      <?php if($ddn):?><div class="ct-row"><span class="ct-val"><strong><?=cvT('Naissance :')?></strong> <?=$ddn?></span></div><?php endif;?>
      <?php if($lieu):?><div class="ct-row"><span class="ct-val"><strong><?=cvT('Lieu de naissance :')?></strong> <?=$lieu?></span></div><?php endif;?>
      <?php if($nat):?><div class="ct-row"><span class="ct-val"><strong><?=cvT('Nationalité :')?></strong> <?=$nat?></span></div><?php endif;?>
      <?php if($genre):?><div class="ct-row"><span class="ct-val"><strong><?=cvT('Genre :')?></strong> <?=$genre?></span></div><?php endif;?>
      <?php if($sm):?><div class="ct-row"><span class="ct-val"><strong><?=cvT('Situation :')?></strong> <?=$sm?></span></div><?php endif;?>
    </div>
    <?php endif;?>

    <!-- SKILLS (compétences) -->
<?php ob_start();?>
    <?php if(!empty($comp)):?>
    <div class="box">
      <div class="box-ttl"><?=$stt('competences','Compétences')?></div>
      <div class="sk-pills"><?php foreach($comp as $c):?><span class="sk-pill"><?=htmlspecialchars($c['nom']??'')?></span><?php endforeach;?></div>
    </div>
    <?php endif;?>
<?php $blk['competences']=cvSec('competences',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($proj)):?>
    <div class="box">
      <div class="box-ttl"><?=$stt('logiciels','Logiciels')?></div>
      <div class="sk-pills"><?php foreach($proj as $p):?><span class="sk-pill"><?=htmlspecialchars($p['nom']??'')?></span><?php endforeach;?></div>
    </div>
    <?php endif;?>
<?php $blk['logiciels']=cvSec('logiciels',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($lang)):?>
    <div class="box">
      <div class="box-ttl"><?=$stt('langues','Langues')?></div>
      <?php foreach($lang as $l):
        $niv=strtolower($l['niveau']??'');
      ?>
      <div class="lang-row">
        <div class="lang-top">
          <span class="lang-nm"><?=htmlspecialchars($l['langue']??'')?></span>
          <span class="lang-lv"><?=$lvlLangCECR[$niv]??htmlspecialchars($l['niveau']??'')?></span>
        </div>
      </div>
      <?php endforeach;?>
    </div>
    <?php endif;?>
<?php $blk['langues']=cvSec('langues',ob_get_clean());?>
<?php foreach(cvSectionsOfColumn($cfg,'side',["competences", "logiciels", "langues"]) as $__k){echo $blk[$__k]??cvExtra($__k);}?>

  </div>

  <!-- HOBBIES -->
<?php ob_start();?>
  <?php if(!empty($int_)):?>
  <div class="hob-band">
    <div class="hob-ttl"><?=$stt('interets','Centres d\'intérêt')?></div>
    <div class="hob-tags">
      <?php foreach($int_ as $i):?>
      <span class="hob-tag"><?=htmlspecialchars(is_array($i)?($i['interet']??''):$i)?></span>
      <?php endforeach;?>
    </div>
  </div>
  <?php endif;?>
<?php $blk['interets']=cvSec('interets',ob_get_clean());?>
<?php foreach($__k0=cvSectionsOfColumn($cfg,'band',["interets"]) as $__k){echo $blk[$__k]??cvExtra($__k);}?>

</aside>

<!-- ══════════ COLONNE PRINCIPALE ══════════ -->
<main class="mn">

  <div class="mn-head">
    <?php if($titre):?><div class="mn-poste"><?=$titre?></div><?php endif;?>
    <div class="mn-name"><?=$nom?> <?=$prenom?></div>
  </div>

  <div class="tl-wrap">
  <div class="tl-line"></div>

  <!-- ABOUT ME -->
<?php ob_start();?>
  <?php if($profil||$objectif):?>
  <section class="sec">
    <div class="sec-ttl"><div class="sec-bullet"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg></div><?=$stt('profil','À propos de moi')?></div>
    <div class="about-txt"><?=$profil?:$objectif?></div>
    <?php if($profil&&$objectif):?><div class="about-txt" style="margin-top:8px"><?=$objectif?></div><?php endif;?>
  </section>
  <?php endif;?>
<?php $blk['profil']=cvSec('profil',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($form)):?>
  <section class="sec">
    <div class="sec-ttl"><div class="sec-bullet"><svg viewBox="0 0 24 24"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg></div><?=$stt('formations','Formation')?></div>
    <?php foreach($form as $f):
      $fFin=$f['annee_fin']??'';
      if(empty($fFin)&&!empty($f['en_cours'])){$fFin=cvT('En cours');}
    ?>
    <div class="entry">
      <div class="entry-meta">
        <span class="entry-meta-org"><?=htmlspecialchars($f['etablissement']??'')?></span>
        <?php if(!empty($f['annee_debut'])||!empty($fFin)):?><span class="entry-date"><?=htmlspecialchars(cvDate($f['annee_debut']??''))?><?=!empty($fFin)?(empty($f['annee_debut'])?'':'–').htmlspecialchars(cvDate($fFin)):''?></span><?php endif;?>
      </div>
      <?php if(!empty($f['diplome'])):?><div class="entry-role"><?=htmlspecialchars($f['diplome'])?><?=!empty($f['filiere'])?' — '.htmlspecialchars($f['filiere']):''?><?php $fLoc=array_filter([$f['ville']??'',$f['pays']??'']); if($fLoc):?><span class="entry-loc"> · <?=htmlspecialchars(implode(', ',$fLoc))?></span><?php endif;?></div><?php endif;?>
      <?php if(!empty($f['description'])):?><div class="entry-desc"><?=cvRich($f['description'])?></div><?php endif;?>
    </div>
    <?php endforeach;?>
  </section>
  <?php endif;?>
<?php $blk['formations']=cvSec('formations',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($exp)):?>
  <section class="sec">
    <div class="sec-ttl"><div class="sec-bullet"><svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2"/></svg></div><?=$stt('experiences','Expérience professionnelle')?></div>
    <?php foreach($exp as $e):
      $exFin=$e['date_fin']??'';
      $enCours=!empty($e['en_cours']);
      if($enCours){$exFin=cvT('Présent');}
    ?>
    <div class="entry">
      <div class="entry-meta">
        <span class="entry-meta-org"><?=htmlspecialchars($e['entreprise']??'')?></span>
        <?php if(!empty($e['date_debut'])||!empty($exFin)):?><span class="entry-date"><?=htmlspecialchars(cvDate($e['date_debut']??''))?><?=!empty($exFin)?(empty($e['date_debut'])?'':'–').htmlspecialchars(cvDate($exFin)):''?></span><?php endif;?>
      </div>
      <?php if(!empty($e['poste'])):?><div class="entry-role"><?=htmlspecialchars($e['poste'])?><?php $eLoc=array_filter([$e['ville']??'',$e['pays']??'']); if($eLoc):?><span class="entry-loc"> · <?=htmlspecialchars(implode(', ',$eLoc))?></span><?php endif;?></div><?php endif;?>
      <?php if(!empty($e['description'])):?><div class="entry-desc"><?=cvRich($e['description'])?></div><?php endif;?>
    </div>
    <?php endforeach;?>
  </section>
  <?php endif;?>
<?php $blk['experiences']=cvSec('experiences',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($cert)):?>
  <section class="sec">
    <div class="sec-ttl"><div class="sec-bullet"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg></div><?=$stt('certifications','Certifications')?></div>
    <?php foreach($cert as $c):?>
    <div class="entry">
      <div class="entry-meta">
        <span class="entry-meta-org"><?=htmlspecialchars($c['nom']??'')?></span>
        <?php if(!empty($c['date'])):?><span class="entry-date"><?=htmlspecialchars(cvDate($c['date']))?></span><?php endif;?>
      </div>
      <?php if(!empty($c['organisme'])):?><div class="entry-role"><?=htmlspecialchars($c['organisme'])?></div><?php endif;?>
      <?php if(!empty($c['url'])):?><div class="entry-desc" style="word-break:break-all"><a href="<?=htmlspecialchars($c['url'])?>" target="_blank" rel="noopener noreferrer" style="color:var(--teal-mid);text-decoration:none"><?=htmlspecialchars($c['url'])?></a></div><?php endif;?>
    </div>
    <?php endforeach;?>
  </section>
  <?php endif;?>
<?php $blk['certifications']=cvSec('certifications',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($ref)):?>
  <section class="sec">
    <div class="sec-ttl"><div class="sec-bullet"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg></div><?=$stt('references','Références')?></div>
    <div class="ref-grid">
      <?php foreach($ref as $r):?>
      <div class="ref-it">
        <div class="ref-nm"><?=htmlspecialchars($r['nom']??'')?></div>
        <?php if(!empty($r['poste'])||!empty($r['entreprise'])):?><div class="ref-ps"><?=htmlspecialchars($r['poste']??'')?><?=!empty($r['entreprise'])?' • '.htmlspecialchars($r['entreprise']):''?></div><?php endif;?>
        <?php if(!empty($r['telephone'])):?><div class="ref-ct">Tél: <?=htmlspecialchars($r['telephone'])?></div><?php endif;?>
        <?php if(!empty($r['email'])):?><div class="ref-ct">Email: <?=htmlspecialchars($r['email'])?></div><?php endif;?>
      </div>
      <?php endforeach;?>
    </div>
  </section>
  <?php endif;?>
<?php $blk['references']=cvSec('references',ob_get_clean());?>
<?php foreach(cvSectionsOfColumn($cfg,'main',["profil", "formations", "experiences", "certifications", "references"]) as $__k){echo $blk[$__k]??cvExtra($__k);}?>

  </div>

</main>
</div>
</body>
</html>
