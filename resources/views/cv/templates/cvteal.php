<?php
// cvgreen.php — v2 pro : poste avant nom, dates à droite (éducation/expérience), sidebar restructurée, badges niveaux
if (!isset($cv)||empty($cv)){echo '<p style="color:red;text-align:center;padding:40px">Aucun CV fourni.</p>';return;}
cvBegin($cv);
function tteal_f($cv,$k){return htmlspecialchars($cv[$k]??'',ENT_QUOTES,'UTF-8');}
function tteal_url($u){$u=trim($u);if($u==='')return'';return htmlspecialchars(preg_match('#^https?://#i',$u)?$u:'https://'.$u,ENT_QUOTES,'UTF-8',false);}
function tteal_a($cv,$k){$v=$cv[$k]??[];return is_array($v)?$v:(json_decode($v,true)??[]);}
function tteal_d($d){return cvBirthDate($d);}
function tteal_sm($v){return['celibataire'=>cvT('Célibataire'),'celibataire_sans_enfant'=>cvT('Célibataire sans enfant'),'celibataire_avec_enfant'=>cvT('Célibataire avec enfant'),'marie'=>cvT('Marié(e)'),'divorce'=>cvT('Divorcé(e)'),'veuf'=>cvT('Veuf/Veuve'),'concubinage'=>cvT('En concubinage'),'pacse'=>cvT('Pacsé(e)')][$v]??(is_string($v)?$v:'');}
function tteal_gn($v){return['homme'=>cvT('Homme'),'femme'=>cvT('Femme'),'autre'=>cvT('Autre')][$v]??'';}
$prenom=tteal_f($cv,'prenom');$nom=tteal_f($cv,'nom');$titre=tteal_f($cv,'titre_poste');
$email=tteal_f($cv,'email');$tel=tteal_f($cv,'telephone');$wa=tteal_f($cv,'whatsapp');
$loc=tteal_f($cv,'localisation');$nat=tteal_f($cv,'nationalite');
$ddn=tteal_d($cv['date_naissance']??'');$lieu=tteal_f($cv,'lieu_naissance');
$genre=tteal_gn(tteal_f($cv,'genre'));$sm=tteal_sm(tteal_f($cv,'situation_matrimoniale'));
$linkedin=tteal_f($cv,'linkedin');$github=tteal_f($cv,'github');
$porturl=tteal_f($cv,'portfolio_url');$siteweb=tteal_f($cv,'site_web');
$profil=cvRich($cv['profil_resume']??'');
$objectif=cvRich($cv['objectif_professionnel']??'');
$photo=cvPhoto($cv);
$init=strtoupper(mb_substr($nom,0,1).mb_substr($prenom,0,1));
$comp=tteal_a($cv,'competences');$lang=tteal_a($cv,'langues');$form=tteal_a($cv,'formations');
$exp=tteal_a($cv,'experiences');$proj=tteal_a($cv,'projets');$cert=tteal_a($cv,'certifications');
$int_=tteal_a($cv,'centres_interet');$ref=tteal_a($cv,'references_pro');
$lvlDots=['1'=>1,'2'=>2,'3'=>3,'4'=>4,'5'=>5];
$lvlLang=['debutant'=>1,'intermediaire'=>2,'avance'=>3,'bilingue'=>4,'natif'=>5];
if(!function_exists('cvLoadSectionConfig')){$__h=__DIR__.'/../../../config/cv_custom.php';if(is_file($__h))require_once $__h;}
$cfg=function_exists('cvLoadSectionConfig')?cvLoadSectionConfig($cv):['titles'=>[],'order'=>[]];
$stt=function($k,$d) use($cfg){return isset($cfg['titles'][$k])?'<span style="text-transform:none">'.htmlspecialchars($cfg['titles'][$k],ENT_QUOTES,'UTF-8').'</span>':htmlspecialchars(cvT($d),ENT_QUOTES,'UTF-8');};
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
  --teal:var(--cv-accent,#4a8fa3);--teal-mid:var(--cv-accent-d10,#3d7d92);--teal-dark:var(--cv-accent-d20,#2f6478);--teal-deep:var(--cv-accent-d32,#1f4a5c);--teal-night:var(--cv-accent-d45,#163845);
  --ink:var(--cv-ink,#1e2c39);--mu:var(--cv-ink-l35,#5a6a7e);--light:var(--cv-accent-l94,#eef6f8);--bd:#dde7ec;--wh:var(--cv-paper,#fff)
}
*{box-sizing:border-box;margin:0;padding:0}
body{overflow-wrap:break-word}.cv>*{min-width:0}
body{font-family:var(--cv-font,'Poppins',sans-serif);background:#c7d3d8;color:var(--ink);font-size:calc(15.5px*var(--cv-fs,1));line-height:calc(1.7*var(--cv-lh,1));font-weight:500}
.cv{display:grid;grid-template-columns:255px 1fr;align-items:stretch;max-width:980px;margin:0 auto;background:var(--wh);box-shadow:0 8px 50px rgba(0,0,0,.18);min-height:100vh;position:relative;overflow:hidden}
.cv-foot-wave{position:absolute;left:0;bottom:0;width:100%;height:130px;z-index:0;pointer-events:none}

/* ══ SIDEBAR ══ */
.sd{align-self:stretch;height:100%;background:linear-gradient(180deg,var(--teal-deep) 0%,var(--teal-night) 100%);display:flex;flex-direction:column;position:relative;overflow:hidden;z-index:2}
.sd::before{content:'';position:absolute;top:-60px;right:-70px;width:220px;height:220px;border-radius:50%;background:rgba(255,255,255,.04)}
.sd::after{content:'';position:absolute;bottom:-90px;left:-60px;width:260px;height:260px;border-radius:50%;background:rgba(255,255,255,.035)}

/* 1. PHOTO — cercle blanc en haut à gauche, qui chevauche le bord */
.sd-photo{padding:calc(34px*var(--cv-gm,1)) 0 calc(22px*var(--cv-gm,1)) calc(26px*var(--cv-gm,1));position:relative;z-index:2}
.av-ring{max-width:200px;max-height:200px;background:transparent;box-shadow:none;display:flex;align-items:center;justify-content:center}
.av-ring img{max-width:200px;max-height:200px;width:auto;height:auto;object-fit:contain;display:block;border-radius:12px;border:4px solid rgba(255,255,255,.35);background:rgba(255,255,255,.08);box-shadow:0 4px 14px rgba(0,0,0,.18)}
.av-ring .av-i{width:108px;height:108px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:calc(2rem*var(--cv-fs,1));font-weight:600;letter-spacing:.05em;color:#fff;background:linear-gradient(135deg,var(--teal) 0%,var(--teal-deep) 100%);box-shadow:0 6px 18px rgba(0,0,0,.25)}

/* 2. Sections sidebar */
.sd-secs{padding-top:10px;flex:1;display:flex;flex-direction:column;position:relative;z-index:2}
.sd-sec{padding:0 0 calc(22px*var(--cv-gs,1));margin-bottom:4px;border-bottom:1px solid rgba(255,255,255,.07)}
.sd-sec:last-child{border-bottom:none;padding-bottom:0}

/* Titre de section : pilule teal alignée à gauche, plus structurée et lisible */
.sd-sec-title{
  background:linear-gradient(135deg,var(--teal) 0%,var(--teal-mid) 100%);
  color:#fff;
  font-size:calc(.95rem*var(--cv-fs,1));
  font-weight:700;
  letter-spacing:.12em;
  text-transform:uppercase;
  padding:8px 18px;
  margin:0 22px 16px 22px;
  border-radius:50px;
  box-shadow:0 3px 10px rgba(0,0,0,.15);
  display:inline-block
}

/* Lignes contact — labels texte, sans icônes */
.c-row{padding:0 22px;margin-bottom:calc(13px*var(--cv-gp,1))}
.c-row:last-child{margin-bottom:0}
.c-lbl{display:block;font-size:calc(.78rem*var(--cv-fs,1));font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:rgba(255,255,255,.42);margin-bottom:3px}
.c-val{font-size:calc(.92rem*var(--cv-fs,1));color:rgba(255,255,255,.92);word-break:break-word;line-height:calc(1.4*var(--cv-lh,1));font-weight:500}
.c-val a{color:rgba(255,255,255,.92);text-decoration:none}

/* Langues */
.lg-row{padding:0 22px;margin-bottom:calc(12px*var(--cv-gp,1))}
.lg-row:last-child{margin-bottom:0}
.lg-top{display:flex;justify-content:space-between;align-items:baseline;margin-bottom:6px}
.lg-nm{font-size:calc(.9rem*var(--cv-fs,1));font-weight:600;color:rgba(255,255,255,.92);letter-spacing:.04em}
.lg-lv{font-size:calc(.8rem*var(--cv-fs,1));font-weight:600;color:rgba(255,255,255,.5);letter-spacing:.04em}
.lg-bar{height:5px;border-radius:3px;background:rgba(255,255,255,.3);overflow:hidden}
.lg-fill{height:100%;border-radius:3px;background:#fff}

/* Skills */
.sk-pills{padding:0 22px;display:flex;flex-direction:column;gap:6px}
.sk-pill{font-size:calc(.9rem*var(--cv-fs,1));font-weight:600;line-height:calc(1.5*var(--cv-lh,1));color:rgba(255,255,255,.92)}

/* Hobbies — badges plutôt que liste à puces */
.hb-list{padding:0 22px;display:flex;flex-wrap:wrap;gap:7px}
.hb-item{font-size:calc(.9rem*var(--cv-fs,1));font-weight:600;color:rgba(255,255,255,.9);background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.18);padding:5px 13px;border-radius:50px}

/* Infos perso */
.inf-list{padding:0 22px;display:flex;flex-direction:column;gap:11px}
.inf-lb{font-size:calc(.78rem*var(--cv-fs,1));font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:rgba(255,255,255,.42);display:block;margin-bottom:3px}
.inf-val{font-size:calc(.88rem*var(--cv-fs,1));color:rgba(255,255,255,.88);font-weight:500}

/* ══ MAIN ══ */
.mn{align-self:stretch;display:flex;flex-direction:column;position:relative;z-index:2;background:#fff}

/* Header droit : dégradé teal avec vague montante, NOM en grand blanc, poste dessous */
.mn-head{
  background:linear-gradient(120deg,var(--teal-deep) 0%,var(--teal) 65%,var(--teal-mid) 100%);
  padding:calc(34px*var(--cv-gm,1)) calc(40px*var(--cv-gm,1)) 0 calc(36px*var(--cv-gm,1));
  height:172px;
  display:flex;
  flex-direction:column;
  justify-content:center;
  position:relative;
  overflow:hidden;
  box-sizing:border-box
}
.mn-head::before{content:'';position:absolute;top:-40px;right:60px;width:160px;height:160px;border-radius:50%;background:rgba(255,255,255,.06)}
.mn-head::after{content:'';position:absolute;bottom:-50px;right:-30px;width:140px;height:140px;border-radius:50%;background:rgba(255,255,255,.07)}
.mn-head-wave{position:absolute;left:0;bottom:0;width:100%;height:70%;z-index:1;opacity:.5}
.mn-poste{font-size:calc(1.9rem*var(--cv-fs,1));font-weight:700;color:#fff;letter-spacing:.01em;text-transform:none;position:relative;z-index:2;margin-bottom:7px;line-height:calc(1.1*var(--cv-lh,1))}
.mn-name{font-size:calc(.85rem*var(--cv-fs,1));font-weight:500;color:rgba(255,255,255,.8);letter-spacing:.1em;position:relative;z-index:2}

.mn-body{padding:calc(10px*var(--cv-gm,1)) calc(40px*var(--cv-gm,1)) calc(36px*var(--cv-gm,1)) calc(36px*var(--cv-gm,1));flex:1;display:flex;flex-direction:column;gap:calc(26px*var(--cv-gs,1))}

/* Titre de section droite — pilule teal complète avec icône, posée sur un ruban SVG courbe qui ondule vers la droite */
.sec-wrap{position:relative;margin:calc(18px*var(--cv-gs,1)) 0 calc(8px*var(--cv-gs,1)) calc(-36px*var(--cv-gs,1));height:54px;display:flex;align-items:center}
section:first-of-type .sec-wrap{margin-top:0}
.sec-wave-svg{position:absolute;left:0;top:0;height:100%;width:100%;z-index:1;overflow:visible}
.sec-hd{
  display:inline-flex;
  align-items:center;
  gap:10px;
  background:linear-gradient(135deg,var(--teal) 0%,var(--teal-mid) 100%);
  color:#fff;
  font-size:calc(1.05rem*var(--cv-fs,1));
  font-weight:700;
  letter-spacing:.12em;
  text-transform:uppercase;
  padding:9px 26px 9px 12px;
  border-radius:50px;
  box-shadow:0 3px 10px rgba(47,100,120,.25);
  position:relative;
  z-index:2
}
.sec-hd-ico{width:26px;height:26px;min-width:26px;border-radius:50%;background:rgba(255,255,255,.22);display:flex;align-items:center;justify-content:center}
.sec-hd-ico svg{width:13px;height:13px;stroke:#fff;fill:none;stroke-width:2}

/* Profil */
.profil-txt{font-size:calc(.95rem*var(--cv-fs,1));color:var(--mu);line-height:calc(1.85*var(--cv-lh,1))}

/* Education — layout pro : titre/école à gauche, badge date à droite */
.ed-entry{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;margin-bottom:calc(16px*var(--cv-gp,1));padding-bottom:calc(16px*var(--cv-gp,1));border-bottom:1px solid var(--bd)}
.ed-entry:last-child{margin-bottom:0;padding-bottom:0;border-bottom:none}
.ed-main{flex:1;min-width:0}
.ed-ttl{font-size:calc(.94rem*var(--cv-fs,1));font-weight:700;color:var(--ink);margin-bottom:3px;word-break:break-word}
.ed-school{font-size:calc(.9rem*var(--cv-fs,1));color:var(--teal-deep);font-weight:600;margin-bottom:5px}
.ed-desc{font-size:calc(.9rem*var(--cv-fs,1));color:var(--mu);line-height:calc(1.65*var(--cv-lh,1))}
.ed-dates{flex-shrink:0;font-size:calc(.85rem*var(--cv-fs,1));font-weight:700;color:var(--teal-deep);background:var(--light);border:1px solid var(--bd);padding:5px 12px;border-radius:50px;white-space:nowrap;text-align:center}

/* Experience — layout pro : poste/entreprise à gauche, badge date à droite */
.ex-entry{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;margin-bottom:calc(18px*var(--cv-gp,1));padding-bottom:calc(18px*var(--cv-gp,1));border-bottom:1px solid var(--bd)}
.ex-entry:last-child{margin-bottom:0;padding-bottom:0;border-bottom:none}
.ex-main{flex:1;min-width:0}
.ex-ttl{font-size:calc(1.04rem*var(--cv-fs,1));font-weight:700;color:var(--ink);margin-bottom:3px;word-break:break-word;line-height:calc(1.3*var(--cv-lh,1))}
.ex-sub{font-size:calc(.92rem*var(--cv-fs,1));color:var(--teal-deep);font-weight:600;margin-bottom:6px}
.ex-loc{opacity:.7;font-weight:500}
.ex-desc{font-size:calc(.9rem*var(--cv-fs,1));color:var(--mu);line-height:calc(1.65*var(--cv-lh,1))}
.ex-dates{flex-shrink:0;font-size:calc(.85rem*var(--cv-fs,1));font-weight:700;color:#fff;background:linear-gradient(135deg,var(--teal) 0%,var(--teal-mid) 100%);padding:5px 12px;border-radius:50px;white-space:nowrap;text-align:center;box-shadow:0 2px 6px rgba(47,100,120,.2)}

/* Projets */
.pj-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(195px,1fr));gap:10px}
.pj{border:1px solid var(--bd);border-radius:9px;padding:11px 13px;background:var(--light)}
.pj-nm{font-size:calc(.95rem*var(--cv-fs,1));font-weight:700;color:var(--ink);margin-bottom:3px}
.pj-ds{font-size:calc(.88rem*var(--cv-fs,1));color:var(--mu);line-height:calc(1.5*var(--cv-lh,1));margin-bottom:6px}
.pj-ts{display:flex;flex-wrap:wrap;gap:4px}
.pj-t{font-size:calc(.7rem*var(--cv-fs,1));font-weight:700;background:var(--cv-accent-l88,#d8eef4);color:var(--teal-deep);padding:2px 8px;border-radius:50px}

/* Certifications */
.cert-it{display:flex;justify-content:space-between;align-items:flex-start;padding:9px 13px;border:1px solid var(--bd);border-radius:8px;margin-bottom:calc(7px*var(--cv-gp,1));background:var(--light)}
.cert-nm{font-size:calc(.95rem*var(--cv-fs,1));font-weight:700;color:var(--ink)}
.cert-og{font-size:calc(.88rem*var(--cv-fs,1));color:var(--mu);margin-top:1px}
.cert-dt{font-size:calc(.82rem*var(--cv-fs,1));font-weight:700;color:var(--teal-deep);white-space:nowrap;flex-shrink:0;margin-left:10px;margin-top:2px}

/* Références */
.ref-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(195px,1fr));gap:10px}
.ref-it{border:1px solid var(--bd);border-radius:9px;padding:11px 13px;background:var(--light)}
.ref-nm{font-size:calc(.93rem*var(--cv-fs,1));font-weight:700;color:var(--ink);margin-bottom:2px}
.ref-ps{font-size:calc(.85rem*var(--cv-fs,1));color:var(--teal-deep);font-weight:600;margin-bottom:3px}
.ref-co{font-size:calc(.85rem*var(--cv-fs,1));color:var(--mu)}
.ref-ct{font-size:calc(.85rem*var(--cv-fs,1));color:var(--mu);margin-top:4px;display:flex;align-items:center;gap:5px}
.ref-ct svg{width:9px;height:9px;stroke:var(--mu);fill:none;stroke-width:2}

@media print{
  body{background:#fff}
  .cv{box-shadow:none;max-width:100%}
  *{-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important}
  @page{size:A4;margin:6mm}
}
@media (max-width:760px){
  .cv{min-width:760px}
}
</style>
<?=cvHead($cv,'cvteal')?>
</head>
<body>
<div class="cv">

<svg class="cv-foot-wave" viewBox="0 0 980 130" preserveAspectRatio="none"><path d="M0,40 C300,40 350,130 700,130 C850,130 920,90 980,70 L980,130 L0,130 Z" fill="var(--teal)" opacity=".18"/><circle cx="930" cy="100" r="34" fill="var(--teal)" opacity=".15"/><circle cx="890" cy="60" r="16" fill="var(--teal)" opacity=".18"/></svg>

<!-- ══════════ COLONNE GAUCHE ══════════ -->
<aside class="sd">

  <!-- 1. PHOTO EN HAUT -->
  <?php if($photo):?>
  <div class="sd-photo"<?=cvMark('identite')?>>
    <div class="av-ring">
      <img src="<?=$photo?>" alt="Photo">
    </div>
  </div>
  <?php else:?>
  <div style="height:26px"></div>
  <?php endif;?>

  <div class="sd-secs">

    <!-- 2. CONTACT -->
    <div class="sd-sec"<?=cvMark('identite')?>>
      <div class="sd-sec-title"><?=cvT('Contact')?></div>
      <?php if($tel):?>
      <div class="c-row"><span class="c-lbl"><?=cvT('Téléphone')?></span><span class="c-val"><a href="tel:<?=preg_replace('/\s+/','',$tel)?>" style="color:inherit;text-decoration:none"><?=$tel?></a></span></div>
      <?php endif;?>
      <?php if($email):?>
      <div class="c-row"><span class="c-lbl"><?=cvT('Email')?></span><span class="c-val"><a href="mailto:<?=$email?>" style="color:inherit;text-decoration:none"><?=cvLigne($email)?></a></span></div>
      <?php endif;?>
      <?php if($wa):?>
      <div class="c-row"><span class="c-lbl">WhatsApp</span><span class="c-val"><a href="https://wa.me/<?=preg_replace('/[^0-9]+/','',$wa)?>" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none"><?=$wa?></a></span></div>
      <?php endif;?>
      <?php if($loc):?>
      <div class="c-row"><span class="c-lbl"><?=cvT('Adresse')?></span><span class="c-val"><?=$loc?></span></div>
      <?php endif;?>
      <?php if($nat):?>
      <div class="c-row"><span class="c-lbl"><?=cvT('Nationalité')?></span><span class="c-val"><?=$nat?></span></div>
      <?php endif;?>
      <?php if($ddn):?>
      <div class="c-row"><span class="c-lbl"><?=cvT('Date de naissance')?></span><span class="c-val"><?=$ddn?></span></div>
      <?php endif;?>
      <?php if($linkedin):?>
      <div class="c-row"><span class="c-lbl">LinkedIn</span><span class="c-val"><a href="<?=tteal_url($linkedin)?>"><?=cvLigne($linkedin)?></a></span></div>
      <?php endif;?>
      <?php if($github):?>
      <div class="c-row"><span class="c-lbl">GitHub</span><span class="c-val"><a href="<?=tteal_url($github)?>"><?=cvLigne($github)?></a></span></div>
      <?php endif;?>
      <?php if($siteweb):?>
      <div class="c-row"><span class="c-lbl"><?=cvT('Site web')?></span><span class="c-val"><a href="<?=tteal_url($siteweb)?>"><?=cvLigne($siteweb)?></a></span></div>
      <?php endif;?>
      <?php if($porturl):?>
      <div class="c-row"><span class="c-lbl">Portfolio</span><span class="c-val"><a href="<?=tteal_url($porturl)?>"><?=cvLigne($porturl)?></a></span></div>
      <?php endif;?>
    </div>

    <!-- 3. INFOS PERSO (remontées juste après contact, comme demandé) -->
    <?php if($genre||$sm||$lieu):?>
    <div class="sd-sec">
      <div class="sd-sec-title"><?=cvT('Informations')?></div>
      <div class="inf-list">
        <?php if($genre):?><div class="inf-item"><span class="inf-lb"><?=cvT('Genre')?></span><span class="inf-val"><?=$genre?></span></div><?php endif;?>
        <?php if($sm):?><div class="inf-item"><span class="inf-lb"><?=cvT('Situation familiale')?></span><span class="inf-val"><?=$sm?></span></div><?php endif;?>
        <?php if($lieu):?><div class="inf-item"><span class="inf-lb"><?=cvT('Lieu de naissance')?></span><span class="inf-val"><?=$lieu?></span></div><?php endif;?>
      </div>
    </div>
    <?php endif;?>

    <!-- 4. SKILLS -->
<?php ob_start();?>
    <?php if(!empty($comp)):?>
    <div class="sd-sec">
      <div class="sd-sec-title"><?=$stt('competences','Compétences')?></div>
      <div class="sk-pills"><?php foreach($comp as $c):?><span class="sk-pill"><?=htmlspecialchars($c['nom']??'')?></span><?php endforeach;?></div>
    </div>
    <?php endif;?>
<?php $blk['competences']=cvSec('competences',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($proj)):?>
    <div class="sd-sec">
      <div class="sd-sec-title"><?=$stt('logiciels','Logiciels')?></div>
      <div class="sk-pills"><?php foreach($proj as $p):?><span class="sk-pill"><?=htmlspecialchars($p['nom']??'')?></span><?php endforeach;?></div>
    </div>
    <?php endif;?>
<?php $blk['logiciels']=cvSec('logiciels',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($lang)):?>
    <div class="sd-sec">
      <div class="sd-sec-title"><?=$stt('langues','Langues')?></div>
      <?php
      $lvlLangCECR=['debutant'=>'A1-A2','intermediaire'=>'B1-B2','avance'=>'C1-C2','bilingue'=>cvT('Bilingue'),'natif'=>cvT('Natif')];
      foreach($lang as $l):
        $niv=strtolower($l['niveau']??'');
      ?>
      <div class="lg-row">
        <div class="lg-top">
          <span class="lg-nm"><?=htmlspecialchars($l['langue']??'')?></span>
          <span class="lg-lv"><?=$lvlLangCECR[$niv]??htmlspecialchars($l['niveau']??'')?></span>
        </div>
      </div>
      <?php endforeach;?>
    </div>
    <?php endif;?>
<?php $blk['langues']=cvSec('langues',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($int_)):?>
    <div class="sd-sec">
      <div class="sd-sec-title"><?=$stt('interets','Centres d\'intérêt')?></div>
      <div class="hb-list">
        <?php foreach($int_ as $i):?>
        <div class="hb-item"><?=htmlspecialchars(is_array($i)?($i['interet']??''):$i)?></div>
        <?php endforeach;?>
      </div>
    </div>
    <?php endif;?>
<?php $blk['interets']=cvSec('interets',ob_get_clean());?>
<?php foreach(cvSectionsOfColumn($cfg,'side',["competences", "logiciels", "langues", "interets"]) as $__k){echo $blk[$__k]??cvExtra($__k);}?>

  </div>
</aside>

<!-- ══════════ COLONNE DROITE ══════════ -->
<main class="mn">

  <!-- HEADER : dégradé teal avec NOM grand blanc, poste dessous -->
  <div class="mn-head">
    <svg class="mn-head-wave" viewBox="0 0 600 160" preserveAspectRatio="none"><path d="M0,160 C120,160 160,60 320,60 C460,60 520,160 600,160 Z" fill="var(--teal-mid)"/></svg>
    <?php if($titre):?><div class="mn-poste"><?=$titre?></div><?php endif;?>
    <div class="mn-name"><?=$nom?> <?=$prenom?></div>
  </div>

  <div class="mn-body">

    <!-- PROFILE -->
<?php ob_start();?>
    <?php if($profil||$objectif):?>
    <section>
      <div class="sec-wrap">
      <div class="sec-hd">
        <div class="sec-hd-ico"><svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div><?=$stt('profil','Profil')?></div>
      <svg class="sec-wave-svg" viewBox="0 0 520 54" preserveAspectRatio="none"><path d="M0,38 C90,38 110,8 200,8 C320,8 380,46 520,46 L520,54 C380,54 320,16 200,16 C110,16 90,46 0,46 Z" fill="var(--teal)" opacity="0.5"/></svg>
      </div>
      <div class="profil-txt"><?=$profil?:$objectif?></div>
      <?php if($profil&&$objectif):?><div class="profil-txt" style="margin-top:8px"><?=$objectif?></div><?php endif;?>
    </section>
    <?php endif;?>
<?php $blk['profil']=cvSec('profil',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($form)):?>
    <section>
      <div class="sec-wrap">
      <div class="sec-hd">
        <div class="sec-hd-ico"><svg viewBox="0 0 24 24"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg></div><?=$stt('formations','Éducation')?></div>
      <svg class="sec-wave-svg" viewBox="0 0 520 54" preserveAspectRatio="none"><path d="M0,38 C90,38 110,8 200,8 C320,8 380,46 520,46 L520,54 C380,54 320,16 200,16 C110,16 90,46 0,46 Z" fill="var(--teal)" opacity="0.5"/></svg>
      </div>
      <?php foreach($form as $f):
        $fFin=$f['annee_fin']??'';
        if(empty($fFin)&&!empty($f['en_cours'])){$fFin=date('Y');}
      ?>
      <div class="ed-entry">
        <div class="ed-main">
          <div class="ed-ttl"><?=htmlspecialchars($f['diplome']??'')?><?=!empty($f['filiere'])?' — '.htmlspecialchars($f['filiere']):''?></div>
          <?php if(!empty($f['etablissement'])):?><div class="ed-school"><?=htmlspecialchars($f['etablissement'])?><?php $fLoc=array_filter([$f['ville']??'',$f['pays']??'']); if($fLoc):?>, <?=htmlspecialchars(implode(', ',$fLoc))?><?php endif;?></div><?php endif;?>
          <?php if(!empty($f['description'])):?><div class="ed-desc"><?=cvRich($f['description'])?></div><?php endif;?>
        </div>
        <?php if(!empty($f['annee_debut'])||!empty($fFin)):?>
        <div class="ed-dates"><?=htmlspecialchars(cvDate($f['annee_debut']??''))?><?=!empty($fFin)?(empty($f['annee_debut'])?'':' – ').htmlspecialchars(cvDate($fFin)):''?></div>
        <?php endif;?>
      </div>
      <?php endforeach;?>
    </section>
    <?php endif;?>
<?php $blk['formations']=cvSec('formations',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($exp)):?>
    <section>
      <div class="sec-wrap">
      <div class="sec-hd">
        <div class="sec-hd-ico"><svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2"/></svg></div><?=$stt('experiences','Expérience')?></div>
      <svg class="sec-wave-svg" viewBox="0 0 520 54" preserveAspectRatio="none"><path d="M0,38 C90,38 110,8 200,8 C320,8 380,46 520,46 L520,54 C380,54 320,16 200,16 C110,16 90,46 0,46 Z" fill="var(--teal)" opacity="0.5"/></svg>
      </div>
      <?php foreach($exp as $e):
        $exFin=$e['date_fin']??'';
        if(empty($exFin)&&!empty($e['en_cours'])){$exFin=date('Y');}
      ?>
      <div class="ex-entry">
        <div class="ex-main">
          <div class="ex-ttl"><?=htmlspecialchars($e['poste']??'')?></div>
          <?php if(!empty($e['entreprise'])):?><div class="ex-sub"><?=htmlspecialchars($e['entreprise'])?><?php $eLoc=array_filter([$e['ville']??'',$e['pays']??'']); if($eLoc):?><span class="ex-loc"> · <?=htmlspecialchars(implode(', ',$eLoc))?></span><?php endif;?></div><?php endif;?>
          <?php if(!empty($e['description'])):?><div class="ex-desc"><?=cvRich($e['description'])?></div><?php endif;?>
        </div>
        <div class="ex-dates">
          <?=htmlspecialchars(cvDate($e['date_debut']??''))?><?=!empty($exFin)?(empty($e['date_debut'])?'':' – ').htmlspecialchars(cvDate($exFin)):''?>
        </div>
      </div>
      <?php endforeach;?>
    </section>
    <?php endif;?>
<?php $blk['experiences']=cvSec('experiences',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($cert)):?>
    <section>
      <div class="sec-wrap">
      <div class="sec-hd">
        <div class="sec-hd-ico"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg></div><?=$stt('certifications','Certifications')?></div>
      <svg class="sec-wave-svg" viewBox="0 0 520 54" preserveAspectRatio="none"><path d="M0,38 C90,38 110,8 200,8 C320,8 380,46 520,46 L520,54 C380,54 320,16 200,16 C110,16 90,46 0,46 Z" fill="var(--teal)" opacity="0.5"/></svg>
      </div>
      <?php foreach($cert as $c):?>
      <div class="cert-it">
        <div>
          <div class="cert-nm"><?=htmlspecialchars($c['nom']??'')?></div>
          <?php if(!empty($c['organisme'])):?><div class="cert-og"><?=htmlspecialchars($c['organisme'])?></div><?php endif;?>
        </div>
        <?php if(!empty($c['date'])):?><span class="cert-dt"><?=htmlspecialchars(cvDate($c['date']))?></span><?php endif;?>
      </div>
      <?php endforeach;?>
    </section>
    <?php endif;?>
<?php $blk['certifications']=cvSec('certifications',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($ref)):?>
    <section>
      <div class="sec-wrap">
      <div class="sec-hd">
        <div class="sec-hd-ico"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg></div><?=$stt('references','Références')?></div>
      <svg class="sec-wave-svg" viewBox="0 0 520 54" preserveAspectRatio="none"><path d="M0,38 C90,38 110,8 200,8 C320,8 380,46 520,46 L520,54 C380,54 320,16 200,16 C110,16 90,46 0,46 Z" fill="var(--teal)" opacity="0.5"/></svg>
      </div>
      <div class="ref-g">
        <?php foreach($ref as $r):?>
        <div class="ref-it">
          <div class="ref-nm"><?=htmlspecialchars($r['nom']??'')?></div>
          <div class="ref-ps"><?=htmlspecialchars($r['poste']??'')?></div>
          <?php if(!empty($r['entreprise'])):?><div class="ref-co"><?=htmlspecialchars($r['entreprise'])?></div><?php endif;?>
          <?php if(!empty($r['telephone'])):?><div class="ref-ct"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2A19.79 19.79 0 013 5.18 2 2 0 015 3h3"/></svg><?=htmlspecialchars($r['telephone'])?></div><?php endif;?>
          <?php if(!empty($r['email'])):?><div class="ref-ct"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg><?=htmlspecialchars($r['email'])?></div><?php endif;?>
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
