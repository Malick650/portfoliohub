<?php
// cvorange.php — v5 : « Émeraude Pro » — colonne gauche bleu nuit (photo ronde cerclée, coordonnées à pastilles, titres en ruban à pointe,
// compétences avec barre de niveau), colonne droite : nom en capitales espacées (prénom en couleur), titres de section en ruban centré. ATS-compatible.
if (!isset($cv)||empty($cv)){echo '<p style="color:red;text-align:center;padding:40px">Aucun CV fourni.</p>';return;}
cvBegin($cv);
function eo_str($cv,$k){return htmlspecialchars($cv[$k]??'',ENT_QUOTES,'UTF-8');}
function eo_arr($cv,$k){$v=$cv[$k]??[];return is_array($v)?$v:(json_decode($v,true)?:[]);}
function eo_date($d){return cvBirthDate($d);}
function eo_url($u){$u=trim($u);if($u==='')return'';return htmlspecialchars(preg_match('#^https?://#i',$u)?$u:'https://'.$u,ENT_QUOTES,'UTF-8',false);}
function eo_sm($v){return['celibataire'=>cvT('Célibataire'),'celibataire_sans_enfant'=>cvT('Célibataire sans enfant'),'celibataire_avec_enfant'=>cvT('Célibataire avec enfant'),'marie'=>cvT('Marié(e)'),'divorce'=>cvT('Divorcé(e)'),'veuf'=>cvT('Veuf/Veuve'),'concubinage'=>cvT('En concubinage'),'pacse'=>cvT('Pacsé(e)')][$v]??(is_string($v)?$v:'');}
function eo_gn($v){return['homme'=>cvT('Homme'),'femme'=>cvT('Femme'),'autre'=>cvT('Autre')][$v]??'';}
function eo_ico($k){$p=['tel'=>'<path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72c.13.96.36 1.9.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0122 16.92z"/>','mail'=>'<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>','loc'=>'<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/>','in'=>'<path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-4 0v7H8V9h4v1.5a4 4 0 014-1.5z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/>','gh'=>'<path d="M9 19c-4.3 1.4-4.3-2.5-6-3m12 5v-3.5c0-1 .1-1.4-.5-2 2.8-.3 5.5-1.4 5.5-6a4.6 4.6 0 00-1.3-3.2 4.2 4.2 0 00-.1-3.2s-1.1-.3-3.5 1.3a12.3 12.3 0 00-6.2 0C6.5 1.6 5.4 1.9 5.4 1.9a4.2 4.2 0 00-.1 3.2A4.6 4.6 0 004 8.3c0 4.6 2.7 5.7 5.5 6-.6.6-.6 1.2-.5 2V19"/>','web'=>'<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/>','wa'=>'<path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/>'];return '<span class="ci"><svg viewBox="0 0 24 24">'.($p[$k]??'').'</svg></span>';}
$prenom=eo_str($cv,'prenom');$nom=eo_str($cv,'nom');$titre=eo_str($cv,'titre_poste');
$email=eo_str($cv,'email');$tel=eo_str($cv,'telephone');$wa=eo_str($cv,'whatsapp');
$loc=eo_str($cv,'localisation');$nat=eo_str($cv,'nationalite');
$ddn=eo_date($cv['date_naissance']??'');$lieu=eo_str($cv,'lieu_naissance');
$genre=eo_gn(eo_str($cv,'genre'));$sm=eo_sm(eo_str($cv,'situation_matrimoniale'));
$linkedin=eo_str($cv,'linkedin');$github=eo_str($cv,'github');
$porturl=eo_str($cv,'portfolio_url');$siteweb=eo_str($cv,'site_web');
$profil=cvRich($cv['profil_resume']??'');$objectif=cvRich($cv['objectif_professionnel']??'');
$photo=cvPhoto($cv);
$init=strtoupper(mb_substr($prenom,0,1).mb_substr($nom,0,1));
$comp=eo_arr($cv,'competences');$lang=eo_arr($cv,'langues');$form=eo_arr($cv,'formations');
$exp=eo_arr($cv,'experiences');$proj=eo_arr($cv,'projets');$cert=eo_arr($cv,'certifications');
$int_=eo_arr($cv,'centres_interet');$ref=eo_arr($cv,'references_pro');
$lvlPct=['1'=>20,'2'=>40,'3'=>60,'4'=>80,'5'=>100];
$lvlLang=['debutant'=>'A1-A2','intermediaire'=>'B1-B2','avance'=>'C1-C2','bilingue'=>cvT('Bilingue'),'natif'=>cvT('Natif')];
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
:root{--accent:var(--cv-accent,#22b3a2);--acdk:var(--cv-accent-d20,#1b8f82);--aclt:var(--cv-accent-l88,#e1f5f3);--navy:#11233a;--navy2:#1b3150;--ink:var(--cv-ink,#1d2733);--mu:var(--cv-ink-l35,#5a6573);--white:var(--cv-paper,#fff)}
*{box-sizing:border-box;margin:0;padding:0}
body{overflow-wrap:break-word}.cv>*{min-width:0}
body{font-family:var(--cv-font,'Poppins',sans-serif);background:var(--cv-paper-d04,#eef1f4);color:var(--ink);font-size:calc(14px*var(--cv-fs,1));line-height:calc(1.55*var(--cv-lh,1))}
.cv{max-width:960px;margin:0 auto;background:var(--white);box-shadow:0 0 50px rgba(0,0,0,.1);display:grid;grid-template-columns:280px 1fr;min-height:1180px;position:relative;overflow:hidden}

/* ══════════ COLONNE BLEU NUIT ══════════ */
.sd{background:var(--navy);color:#fff;padding:calc(30px*var(--cv-gm,1)) calc(24px*var(--cv-gm,1)) calc(34px*var(--cv-gm,1))}
.ph{display:flex;flex-direction:column;align-items:center;margin-bottom:calc(20px*var(--cv-gs,1))}
.av,.av-i{width:150px;height:150px;border-radius:50%;border:4px solid var(--accent);object-fit:cover;display:block}
.av-i{display:flex;align-items:center;justify-content:center;background:var(--navy2);font-size:calc(42px*var(--cv-fs,1));font-weight:700;color:#fff}
.ph-line{width:70%;height:3px;background:var(--accent);margin-top:16px;border-radius:2px}
.ct-row{display:flex;align-items:center;gap:10px;font-size:calc(12px*var(--cv-fs,1));color:#e8eef5;margin-bottom:calc(10px*var(--cv-gp,1));line-height:calc(1.35*var(--cv-lh,1))}
.ct-row a{color:inherit;text-decoration:none;word-break:break-word}
.ci{width:26px;height:26px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;flex-shrink:0}
.ci svg{width:13px;height:13px;stroke:#fff;fill:none;stroke-width:2.2}
.civ{font-size:calc(12px*var(--cv-fs,1));color:#cfd8e3;margin-bottom:4px}.civ strong{color:#fff;font-weight:600}
.rb{position:relative;display:block;margin:calc(22px*var(--cv-gs,1)) -24px 12px -24px;padding:7px 24px;background:var(--accent);color:#fff;font-size:calc(12.5px*var(--cv-fs,1));font-weight:700;letter-spacing:.06em;text-transform:uppercase;clip-path:polygon(0 0,calc(100% - 16px) 0,100% 50%,calc(100% - 16px) 100%,0 100%);margin-right:-8px}
.sk-it{margin-bottom:calc(10px*var(--cv-gp,1))}
.sk-n{font-size:calc(12.5px*var(--cv-fs,1));color:#fff;margin-bottom:4px}
.sk-bar{height:3px;background:rgba(255,255,255,.18);border-radius:2px;overflow:hidden}
.sk-fill{height:100%;background:var(--accent)}
.lg{display:flex;justify-content:space-between;gap:10px;font-size:calc(12.5px*var(--cv-fs,1));color:#fff;margin-bottom:calc(7px*var(--cv-gp,1))}
.lg span:last-child{color:#cfd8e3}
.dl{list-style:none}.dl li{font-size:calc(12.5px*var(--cv-fs,1));color:#e8eef5;margin-bottom:calc(5px*var(--cv-gp,1));padding-left:14px;position:relative}
.dl li::before{content:'–';position:absolute;left:0;color:var(--accent)}

/* ══════════ COLONNE BLANCHE ══════════ */
.mn{position:relative;padding:calc(34px*var(--cv-gm,1)) calc(36px*var(--cv-gm,1)) calc(40px*var(--cv-gm,1));display:flex;flex-direction:column;gap:calc(20px*var(--cv-gs,1))}
.mn::before{content:'';position:absolute;top:0;right:28px;width:14px;height:110px;background:var(--accent)}
.mn::after{content:'';position:absolute;right:-50px;bottom:-50px;width:150px;height:150px;border-radius:50%;border:14px solid var(--aclt)}
.hd{padding-right:30px}
.hd-n{font-size:calc(34px*var(--cv-fs,1));font-weight:800;letter-spacing:.08em;line-height:calc(1.1*var(--cv-lh,1));color:var(--ink)}
.hd-n b{color:var(--accent);font-weight:800}
.hd-t{margin-top:8px;font-size:calc(20px*var(--cv-fs,1));font-weight:700;color:var(--ink);line-height:calc(1.3*var(--cv-lh,1))}
.ab-h{font-size:calc(13px*var(--cv-fs,1));font-weight:800;letter-spacing:.04em;text-transform:uppercase;color:var(--ink);margin-bottom:6px}
.txt{font-size:calc(12.5px*var(--cv-fs,1));color:var(--mu);line-height:calc(1.6*var(--cv-lh,1))}
.m-rb{display:block;width:84%;margin:0 auto 14px;padding:7px 20px;background:var(--accent);color:#fff;text-align:center;font-size:calc(13px*var(--cv-fs,1));font-weight:700;letter-spacing:.08em;text-transform:uppercase;clip-path:polygon(14px 0,calc(100% - 14px) 0,100% 50%,calc(100% - 14px) 100%,14px 100%,0 50%)}
.ex{margin-bottom:calc(14px*var(--cv-gp,1))}.ex:last-child{margin-bottom:0}
.ex-t{font-size:calc(12.5px*var(--cv-fs,1));font-weight:700;letter-spacing:.02em;color:var(--accent)}
.ex-s{font-size:calc(12.5px*var(--cv-fs,1));font-weight:700;color:var(--ink);margin-top:1px}
.ex-s span{font-weight:400;color:var(--mu)}
.ex-d{font-size:calc(12.5px*var(--cv-fs,1));color:var(--mu);margin-top:4px;line-height:calc(1.55*var(--cv-lh,1))}
.ex-d ul{padding-left:18px}.ex-d li{margin-bottom:2px}
.ex-d a{color:var(--acdk);word-break:break-all}
.rf-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:14px}

@media print{
  body{background:#fff}
  .cv{box-shadow:none;max-width:100%}
  *{-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important}
  @page{size:A4;margin:0}
}
@media (max-width:760px){.cv{min-width:760px}}
</style>
<?=cvHead($cv,'cvorange')?>
</head>
<body>
<div class="cv">

<!-- ── COLONNE BLEU NUIT ── -->
<aside class="sd">
  <div class="ph">
    <?php if($photo):?><img src="<?=$photo?>" class="av" alt="Photo"><?php else:?><div class="av-i"><?=$init?></div><?php endif;?>
    <div class="ph-line"></div>
  </div>
<div style="display:contents"<?=cvMark('identite')?>>
  <?php if($tel):?><div class="ct-row"><?=eo_ico('tel')?><a href="tel:<?=preg_replace('/\s+/','',$tel)?>"><?=$tel?></a></div><?php endif;?>
  <?php if($wa):?><div class="ct-row"><?=eo_ico('wa')?><a href="https://wa.me/<?=preg_replace('/[^0-9]+/','',$wa)?>" target="_blank" rel="noopener noreferrer"><?=$wa?></a></div><?php endif;?>
  <?php if($email):?><div class="ct-row"><?=eo_ico('mail')?><a href="mailto:<?=$email?>"><?=cvLigne($email)?></a></div><?php endif;?>
  <?php if($loc):?><div class="ct-row"><?=eo_ico('loc')?><span><?=$loc?></span></div><?php endif;?>
  <?php if($linkedin):?><div class="ct-row"><?=eo_ico('in')?><a href="<?=eo_url($linkedin)?>" target="_blank" rel="noopener noreferrer"><?=cvLigne($linkedin)?></a></div><?php endif;?>
  <?php if($github):?><div class="ct-row"><?=eo_ico('gh')?><a href="<?=eo_url($github)?>" target="_blank" rel="noopener noreferrer"><?=cvLigne($github)?></a></div><?php endif;?>
  <?php if($siteweb):?><div class="ct-row"><?=eo_ico('web')?><a href="<?=eo_url($siteweb)?>" target="_blank" rel="noopener noreferrer"><?=cvLigne($siteweb)?></a></div><?php endif;?>
  <?php if($porturl):?><div class="ct-row"><?=eo_ico('web')?><a href="<?=eo_url($porturl)?>" target="_blank" rel="noopener noreferrer"><?=cvLigne($porturl)?></a></div><?php endif;?>
  <?php if($ddn||$lieu||$nat||$genre||$sm):?>
  <div class="rb"><?=cvT('Informations')?></div>
  <?php if($ddn):?><div class="civ"><strong><?=cvT('Naissance :')?></strong> <?=$ddn?></div><?php endif;?>
  <?php if($lieu):?><div class="civ"><strong><?=cvT('Lieu :')?></strong> <?=$lieu?></div><?php endif;?>
  <?php if($nat):?><div class="civ"><strong><?=cvT('Nationalité :')?></strong> <?=$nat?></div><?php endif;?>
  <?php if($genre):?><div class="civ"><strong><?=cvT('Genre :')?></strong> <?=$genre?></div><?php endif;?>
  <?php if($sm):?><div class="civ"><strong><?=cvT('Situation :')?></strong> <?=$sm?></div><?php endif;?>
  <?php endif;?>
</div>

<?php ob_start();?>
  <?php if(!empty($comp)):?>
  <div class="rb"><?=$stt('competences','Compétences')?></div>
  <?php foreach($comp as $c): $pc=$lvlPct[(string)($c['niveau']??'')]??null;?>
  <div class="sk-it"><div class="sk-n"><?=htmlspecialchars($c['nom']??'')?></div><?php if($pc):?><div class="sk-bar"><div class="sk-fill" style="width:<?=$pc?>%"></div></div><?php endif;?></div>
  <?php endforeach;?>
  <?php endif;?>
<?php $blk['competences']=cvSec('competences',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($proj)):?>
  <div class="rb"><?=$stt('logiciels','Logiciels')?></div>
  <ul class="dl"><?php foreach($proj as $p):?><li><?=htmlspecialchars($p['nom']??'')?></li><?php endforeach;?></ul>
  <?php endif;?>
<?php $blk['logiciels']=cvSec('logiciels',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($lang)):?>
  <div class="rb"><?=$stt('langues','Langues')?></div>
  <?php foreach($lang as $l):?><div class="lg"><span><?=htmlspecialchars($l['langue']??'')?></span><span><?=$lvlLang[$l['niveau']??'']??htmlspecialchars($l['niveau']??'')?></span></div><?php endforeach;?>
  <?php endif;?>
<?php $blk['langues']=cvSec('langues',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($int_)):?>
  <div class="rb"><?=$stt('interets','Centres d\'intérêt')?></div>
  <ul class="dl"><?php foreach($int_ as $i):?><li><?=htmlspecialchars(is_array($i)?($i['interet']??''):$i)?></li><?php endforeach;?></ul>
  <?php endif;?>
<?php $blk['interets']=cvSec('interets',ob_get_clean());?>
<?php foreach(cvSectionsOfColumn($cfg,'side',["competences", "logiciels", "langues", "interets"]) as $__k){echo $blk[$__k]??cvExtra($__k);}?>
</aside>

<!-- ── COLONNE BLANCHE ── -->
<main class="mn">
  <header class="hd"<?=cvMark('identite')?>>
    <div class="hd-n"><b><?=$prenom?></b> <?=$nom?></div>
    <?php if($titre):?><div class="hd-t"><?=$titre?></div><?php endif;?>
  </header>
<?php ob_start();?>
  <?php if($profil||$objectif):?>
  <section>
    <div class="ab-h"><?=$stt('profil','À propos de moi')?></div>
    <div class="txt"><?=$profil?:$objectif?></div>
    <?php if($profil&&$objectif):?><div class="txt" style="margin-top:6px"><?=$objectif?></div><?php endif;?>
  </section>
  <?php endif;?>
<?php $blk['profil']=cvSec('profil',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($exp)):?>
  <section>
    <div class="m-rb"><?=$stt('experiences','Expériences professionnelles')?></div>
    <?php foreach($exp as $e):?>
    <div class="ex">
      <div class="ex-t"><?=htmlspecialchars($e['poste']??'')?></div>
      <div class="ex-s"><?=htmlspecialchars($e['entreprise']??'')?><?php $eLoc=array_filter([$e['ville']??'',$e['pays']??'']); if($eLoc):?> · <?=htmlspecialchars(implode(', ',$eLoc))?><?php endif;?> <span>| <?=htmlspecialchars(cvDate($e['date_debut']??''))?><?php if(!empty($e['en_cours'])):echo ' – '.cvT('Présent');elseif(!empty($e['date_fin'])):echo (empty($e['date_debut'])?'':' – ').htmlspecialchars(cvDate($e['date_fin']));endif;?></span></div>
      <?php if(!empty($e['description'])):?><div class="ex-d"><?=cvRich($e['description'])?></div><?php endif;?>
    </div>
    <?php endforeach;?>
  </section>
  <?php endif;?>
<?php $blk['experiences']=cvSec('experiences',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($form)):?>
  <section>
    <div class="m-rb"><?=$stt('formations','Formation')?></div>
    <?php foreach($form as $f):?>
    <div class="ex">
      <div class="ex-t"><?=htmlspecialchars($f['diplome']??'')?></div>
      <div class="ex-s"><?=htmlspecialchars($f['etablissement']??'')?><?php $fLoc=array_filter([$f['ville']??'',$f['pays']??'']); if($fLoc):?> · <?=htmlspecialchars(implode(', ',$fLoc))?><?php endif;?> <span>| <?=htmlspecialchars(cvDate($f['annee_debut']??''))?><?=!empty($f['annee_fin'])?(empty($f['annee_debut'])?'':' – ').htmlspecialchars(cvDate($f['annee_fin'])):''?></span></div>
      <?php if(!empty($f['description'])):?><div class="ex-d"><?=cvRich($f['description'])?></div><?php endif;?>
    </div>
    <?php endforeach;?>
  </section>
  <?php endif;?>
<?php $blk['formations']=cvSec('formations',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($cert)):?>
  <section>
    <div class="m-rb"><?=$stt('certifications','Certifications')?></div>
    <?php foreach($cert as $c):?>
    <div class="ex">
      <div class="ex-t"><?=htmlspecialchars($c['nom']??'')?></div>
      <div class="ex-s"><?=htmlspecialchars($c['organisme']??'')?><?php if(!empty($c['date'])):?> <span>| <?=htmlspecialchars(cvDate($c['date']))?></span><?php endif;?></div>
      <?php if(!empty($c['url'])):?><div class="ex-d"><a href="<?=htmlspecialchars($c['url'])?>" target="_blank" rel="noopener noreferrer"><?=htmlspecialchars($c['url'])?></a></div><?php endif;?>
    </div>
    <?php endforeach;?>
  </section>
  <?php endif;?>
<?php $blk['certifications']=cvSec('certifications',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($ref)):?>
  <section>
    <div class="m-rb"><?=$stt('references','Références')?></div>
    <div class="rf-g"><?php foreach($ref as $r):?><div class="ex"><div class="ex-t"><?=htmlspecialchars($r['nom']??'')?></div><div class="ex-s"><?=htmlspecialchars($r['poste']??'')?><?=!empty($r['entreprise'])?', '.htmlspecialchars($r['entreprise']):''?></div><div class="ex-d"><?php if(!empty($r['telephone'])):?><?=htmlspecialchars($r['telephone'])?><br><?php endif;?><?php if(!empty($r['email'])):?><?=htmlspecialchars($r['email'])?><?php endif;?></div></div><?php endforeach;?></div>
  </section>
  <?php endif;?>
<?php $blk['references']=cvSec('references',ob_get_clean());?>
<?php foreach(cvSectionsOfColumn($cfg,'main',["profil", "experiences", "formations", "certifications", "references"]) as $__k){echo $blk[$__k]??cvExtra($__k);}?>
</main>
</div>
</body>
</html>
