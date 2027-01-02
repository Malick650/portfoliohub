<?php
// cvgreen.php — v5 : « Canadien Standard » — une seule colonne, sobre (noir et gris) : nom centré en capitales, titre en capitales grises,
// coordonnées centrées avec icônes, titres de section soulignés d'un filet, profil dans un encadré gris, compétences sur deux colonnes,
// dates alignées à droite. Pas de photo (usage canadien). ATS-compatible.
if (!isset($cv)||empty($cv)){echo '<p style="color:red;text-align:center;padding:40px">Aucun CV fourni.</p>';return;}
cvBegin($cv);
function tgreen_f($cv,$k){return htmlspecialchars($cv[$k]??'',ENT_QUOTES,'UTF-8');}
function tgreen_url($u){$u=trim($u);if($u==='')return'';return htmlspecialchars(preg_match('#^https?://#i',$u)?$u:'https://'.$u,ENT_QUOTES,'UTF-8',false);}
function tgreen_a($cv,$k){$v=$cv[$k]??[];return is_array($v)?$v:(json_decode($v,true)??[]);}
function tgreen_d($d){return cvBirthDate($d);}
function tgreen_sm($v){return['celibataire'=>cvT('Célibataire'),'celibataire_sans_enfant'=>cvT('Célibataire sans enfant'),'celibataire_avec_enfant'=>cvT('Célibataire avec enfant'),'marie'=>cvT('Marié(e)'),'divorce'=>cvT('Divorcé(e)'),'veuf'=>cvT('Veuf/Veuve'),'concubinage'=>cvT('En concubinage'),'pacse'=>cvT('Pacsé(e)')][$v]??(is_string($v)?$v:'');}
function tgreen_gn($v){return['homme'=>cvT('Homme'),'femme'=>cvT('Femme'),'autre'=>cvT('Autre')][$v]??'';}
function tgreen_ico($k){$p=['tel'=>'<path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72c.13.96.36 1.9.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0122 16.92z"/>','mail'=>'<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>','loc'=>'<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/>','in'=>'<path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-4 0v7H8V9h4v1.5a4 4 0 014-1.5z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/>','gh'=>'<path d="M9 19c-4.3 1.4-4.3-2.5-6-3m12 5v-3.5c0-1 .1-1.4-.5-2 2.8-.3 5.5-1.4 5.5-6a4.6 4.6 0 00-1.3-3.2 4.2 4.2 0 00-.1-3.2s-1.1-.3-3.5 1.3a12.3 12.3 0 00-6.2 0C6.5 1.6 5.4 1.9 5.4 1.9a4.2 4.2 0 00-.1 3.2A4.6 4.6 0 004 8.3c0 4.6 2.7 5.7 5.5 6-.6.6-.6 1.2-.5 2V19"/>','web'=>'<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/>','wa'=>'<path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/>'];return '<svg viewBox="0 0 24 24">'.($p[$k]??'').'</svg>';}
$prenom=tgreen_f($cv,'prenom');$nom=tgreen_f($cv,'nom');$titre=tgreen_f($cv,'titre_poste');
$email=tgreen_f($cv,'email');$tel=tgreen_f($cv,'telephone');$wa=tgreen_f($cv,'whatsapp');
$loc=tgreen_f($cv,'localisation');$nat=tgreen_f($cv,'nationalite');
$ddn=tgreen_d($cv['date_naissance']??'');$lieu=tgreen_f($cv,'lieu_naissance');
$genre=tgreen_gn(tgreen_f($cv,'genre'));$sm=tgreen_sm(tgreen_f($cv,'situation_matrimoniale'));
$linkedin=tgreen_f($cv,'linkedin');$github=tgreen_f($cv,'github');
$porturl=tgreen_f($cv,'portfolio_url');$siteweb=tgreen_f($cv,'site_web');
$profil=cvRich($cv['profil_resume']??'');$objectif=cvRich($cv['objectif_professionnel']??'');
$comp=tgreen_a($cv,'competences');$lang=tgreen_a($cv,'langues');$form=tgreen_a($cv,'formations');
$exp=tgreen_a($cv,'experiences');$proj=tgreen_a($cv,'projets');$cert=tgreen_a($cv,'certifications');
$int_=tgreen_a($cv,'centres_interet');$ref=tgreen_a($cv,'references_pro');
$lvlLangCECR=['debutant'=>'A1-A2','intermediaire'=>'B1-B2','avance'=>'C1-C2','bilingue'=>cvT('Bilingue'),'natif'=>cvT('Natif')];
if(!function_exists('cvLoadSectionConfig')){$__h=__DIR__.'/../../../config/cv_custom.php';if(is_file($__h))require_once $__h;}
$cfg=function_exists('cvLoadSectionConfig')?cvLoadSectionConfig($cv):['titles'=>[],'order'=>[]];
$stt=function($k,$d) use($cfg){return isset($cfg['titles'][$k])?'<span style="text-transform:none">'.htmlspecialchars($cfg['titles'][$k],ENT_QUOTES,'UTF-8').'</span>':htmlspecialchars(cvT($d),ENT_QUOTES,'UTF-8');};
$blk=[];
$civ=array_filter([$ddn?cvT('Naissance :').' '.$ddn:'',$lieu?cvT('Lieu :').' '.$lieu:'',$nat?cvT('Nationalité :').' '.$nat:'',$genre?cvT('Genre :').' '.$genre:'',$sm?cvT('Situation :').' '.$sm:'']);
?>
<!DOCTYPE html>
<html lang="<?=cvLang()?>">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=$nom?> <?=$prenom?></title>
<style>
@import url('/css/polices.css?v=1');
:root{--accent:var(--cv-accent,#1f1f1f);--ink:var(--cv-ink,#1f1f1f);--mu:var(--cv-ink-l35,#555b63);--box:var(--cv-paper-d04,#f3f3f3);--paper:var(--cv-paper,#fff);--line:#cfcfcf}
*{box-sizing:border-box;margin:0;padding:0}
body{overflow-wrap:break-word}.cv>*{min-width:0}
body{font-family:var(--cv-font,'Inter',Arial,sans-serif);background:#eceef0;color:var(--ink);font-size:calc(13.5px*var(--cv-fs,1));line-height:calc(1.55*var(--cv-lh,1))}
.cv{max-width:960px;margin:0 auto;background:var(--paper);box-shadow:0 0 40px rgba(0,0,0,.08);min-height:1180px;padding:calc(44px*var(--cv-gm,1)) calc(52px*var(--cv-gm,1))}
.hd{text-align:center;margin-bottom:calc(22px*var(--cv-gs,1))}
.hd-n{font-size:calc(30px*var(--cv-fs,1));font-weight:800;letter-spacing:.06em;color:var(--ink);line-height:calc(1.15*var(--cv-lh,1))}
.hd-t{margin-top:6px;font-size:calc(17px*var(--cv-fs,1));font-weight:500;letter-spacing:.04em;color:var(--mu)}
.hd-c{display:flex;flex-wrap:wrap;justify-content:center;gap:4px 0;margin-top:12px;font-size:calc(12.5px*var(--cv-fs,1));color:var(--ink)}
.hd-c span{display:inline-flex;align-items:center;gap:6px;padding:0 12px;border-left:1px solid var(--line)}
.hd-c span:first-child{border-left:0}
.hd-c svg{width:13px;height:13px;stroke:var(--ink);fill:none;stroke-width:2}
.hd-c a{color:inherit;text-decoration:none}
.hd-i{margin-top:6px;font-size:calc(12px*var(--cv-fs,1));color:var(--mu)}
.mn{display:flex;flex-direction:column;gap:calc(20px*var(--cv-gs,1))}
.sh{font-size:calc(13px*var(--cv-fs,1));font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--accent);padding-bottom:6px;border-bottom:1.5px solid var(--accent);margin-bottom:12px}
.pr{background:var(--box);border-left:3px solid var(--accent);padding:12px 16px;font-size:calc(13px*var(--cv-fs,1));color:var(--ink);text-align:justify}
.g2{list-style:none;display:grid;grid-template-columns:1fr 1fr;gap:6px 30px}
.g2 li{position:relative;padding-left:14px;font-size:calc(13px*var(--cv-fs,1))}
.g2 li::before{content:'▪';position:absolute;left:0;top:0;font-size:calc(10px*var(--cv-fs,1));line-height:calc(1.9*var(--cv-lh,1))}
.ex{margin-bottom:calc(14px*var(--cv-gp,1))}.ex:last-child{margin-bottom:0}
.ex-h{display:flex;justify-content:space-between;align-items:baseline;gap:16px}
.ex-t{font-size:calc(13.5px*var(--cv-fs,1));font-weight:700;color:var(--ink)}
.ex-dt{font-size:calc(12.5px*var(--cv-fs,1));font-weight:600;color:var(--ink);white-space:nowrap}
.ex-s{font-size:calc(12.5px*var(--cv-fs,1));color:var(--mu);margin-top:1px}
.ex-d{font-size:calc(13px*var(--cv-fs,1));color:var(--ink);margin-top:4px}
.ex-d ul{padding-left:20px}.ex-d li{margin-bottom:2px}
.ex-d a{color:var(--ink);word-break:break-all}
.ln{font-size:calc(13px*var(--cv-fs,1))}
.ln b{font-weight:700}.ln i{font-style:normal;color:var(--mu)}
.ln .sep{color:var(--line);margin:0 10px}
@media print{
  body{background:#fff}
  .cv{box-shadow:none;max-width:100%}
  *{-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important}
  @page{size:A4;margin:0}
}
@media (max-width:760px){.cv{min-width:760px}}
</style>
<?=cvHead($cv,'cvgreen')?>
</head>
<body>
<div class="cv">
<header class="hd"<?=cvMark('identite')?>>
  <div class="hd-n"><?=$prenom?> <?=$nom?></div>
  <?php if($titre):?><div class="hd-t"><?=$titre?></div><?php endif;?>
  <?php if($email||$tel||$wa||$loc||$linkedin||$github||$siteweb||$porturl):?>
  <div class="hd-c">
    <?php if($email):?><span><?=tgreen_ico('mail')?><a href="mailto:<?=$email?>"><?=$email?></a></span><?php endif;?>
    <?php if($tel):?><span><?=tgreen_ico('tel')?><a href="tel:<?=preg_replace('/\s+/','',$tel)?>"><?=$tel?></a></span><?php endif;?>
    <?php if($wa):?><span><?=tgreen_ico('wa')?><a href="https://wa.me/<?=preg_replace('/[^0-9]+/','',$wa)?>" target="_blank" rel="noopener noreferrer"><?=$wa?></a></span><?php endif;?>
    <?php if($loc):?><span><?=tgreen_ico('loc')?><?=$loc?></span><?php endif;?>
    <?php if($linkedin):?><span><?=tgreen_ico('in')?><a href="<?=tgreen_url($linkedin)?>" target="_blank" rel="noopener noreferrer"><?=$linkedin?></a></span><?php endif;?>
    <?php if($github):?><span><?=tgreen_ico('gh')?><a href="<?=tgreen_url($github)?>" target="_blank" rel="noopener noreferrer"><?=$github?></a></span><?php endif;?>
    <?php if($siteweb):?><span><?=tgreen_ico('web')?><a href="<?=tgreen_url($siteweb)?>" target="_blank" rel="noopener noreferrer"><?=$siteweb?></a></span><?php endif;?>
    <?php if($porturl):?><span><?=tgreen_ico('web')?><a href="<?=tgreen_url($porturl)?>" target="_blank" rel="noopener noreferrer"><?=$porturl?></a></span><?php endif;?>
  </div>
  <?php endif;?>
  <?php if($civ):?><div class="hd-i"><?=implode(' · ',$civ)?></div><?php endif;?>
</header>

<main class="mn">
<?php ob_start();?>
  <?php if($profil||$objectif):?>
  <section>
    <div class="sh"><?=$stt('profil','Profil professionnel')?></div>
    <div class="pr"><?=$profil?:$objectif?><?php if($profil&&$objectif):?><div style="margin-top:6px"><?=$objectif?></div><?php endif;?></div>
  </section>
  <?php endif;?>
<?php $blk['profil']=cvSec('profil',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($comp)):?>
  <section>
    <div class="sh"><?=$stt('competences','Compétences')?></div>
    <ul class="g2"><?php foreach($comp as $c):?><li><?=htmlspecialchars($c['nom']??'')?></li><?php endforeach;?></ul>
  </section>
  <?php endif;?>
<?php $blk['competences']=cvSec('competences',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($exp)):?>
  <section>
    <div class="sh"><?=$stt('experiences','Expériences professionnelles')?></div>
    <?php foreach($exp as $e):?>
    <div class="ex">
      <div class="ex-h"><span class="ex-t"><?=htmlspecialchars($e['poste']??'')?></span><span class="ex-dt"><?=htmlspecialchars(cvDate($e['date_debut']??''))?><?php if(!empty($e['en_cours'])):echo ' – '.cvT('Présent');elseif(!empty($e['date_fin'])):echo (empty($e['date_debut'])?'':' – ').htmlspecialchars(cvDate($e['date_fin']));endif;?></span></div>
      <div class="ex-s"><?=htmlspecialchars($e['entreprise']??'')?><?php $eLoc=array_filter([$e['ville']??'',$e['pays']??'']); if($eLoc):?> · <?=htmlspecialchars(implode(', ',$eLoc))?><?php endif;?></div>
      <?php if(!empty($e['description'])):?><div class="ex-d"><?=cvRich($e['description'])?></div><?php endif;?>
    </div>
    <?php endforeach;?>
  </section>
  <?php endif;?>
<?php $blk['experiences']=cvSec('experiences',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($form)):?>
  <section>
    <div class="sh"><?=$stt('formations','Formation')?></div>
    <?php foreach($form as $f):?>
    <div class="ex">
      <div class="ex-h"><span class="ex-t"><?=htmlspecialchars($f['diplome']??'')?></span><span class="ex-dt"><?=htmlspecialchars(cvDate($f['annee_debut']??''))?><?=!empty($f['annee_fin'])?(empty($f['annee_debut'])?'':' – ').htmlspecialchars(cvDate($f['annee_fin'])):''?></span></div>
      <div class="ex-s"><?=htmlspecialchars($f['etablissement']??'')?><?php $fLoc=array_filter([$f['ville']??'',$f['pays']??'']); if($fLoc):?> · <?=htmlspecialchars(implode(', ',$fLoc))?><?php endif;?></div>
      <?php if(!empty($f['description'])):?><div class="ex-d"><?=cvRich($f['description'])?></div><?php endif;?>
    </div>
    <?php endforeach;?>
  </section>
  <?php endif;?>
<?php $blk['formations']=cvSec('formations',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($cert)):?>
  <section>
    <div class="sh"><?=$stt('certifications','Certifications')?></div>
    <?php foreach($cert as $c):?>
    <div class="ex">
      <div class="ex-h"><span class="ex-t"><?=htmlspecialchars($c['nom']??'')?></span><?php if(!empty($c['date'])):?><span class="ex-dt"><?=htmlspecialchars(cvDate($c['date']))?></span><?php endif;?></div>
      <?php if(!empty($c['organisme'])):?><div class="ex-s"><?=htmlspecialchars($c['organisme'])?></div><?php endif;?>
      <?php if(!empty($c['url'])):?><div class="ex-d"><a href="<?=htmlspecialchars($c['url'])?>" target="_blank" rel="noopener noreferrer"><?=htmlspecialchars($c['url'])?></a></div><?php endif;?>
    </div>
    <?php endforeach;?>
  </section>
  <?php endif;?>
<?php $blk['certifications']=cvSec('certifications',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($proj)):?>
  <section>
    <div class="sh"><?=$stt('logiciels','Logiciels')?></div>
    <ul class="g2"><?php foreach($proj as $p):?><li><?=htmlspecialchars($p['nom']??'')?></li><?php endforeach;?></ul>
  </section>
  <?php endif;?>
<?php $blk['logiciels']=cvSec('logiciels',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($lang)):?>
  <section>
    <div class="sh"><?=$stt('langues','Langues')?></div>
    <div class="ln"><?php $__i=0; foreach($lang as $l): if($__i++):?><span class="sep">|</span><?php endif;?><b><?=htmlspecialchars($l['langue']??'')?></b> : <i><?=$lvlLangCECR[$l['niveau']??'']??htmlspecialchars($l['niveau']??'')?></i><?php endforeach;?></div>
  </section>
  <?php endif;?>
<?php $blk['langues']=cvSec('langues',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($int_)):?>
  <section>
    <div class="sh"><?=$stt('interets','Centres d\'intérêt')?></div>
    <div class="ln"><?=implode('<span class="sep">|</span>',array_map(fn($i)=>'<span>'.htmlspecialchars(is_array($i)?($i['interet']??''):$i).'</span>',$int_))?></div>
  </section>
  <?php endif;?>
<?php $blk['interets']=cvSec('interets',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($ref)):?>
  <section>
    <div class="sh"><?=$stt('references','Références professionnelles')?></div>
    <?php foreach($ref as $r):?>
    <div class="ex">
      <div class="ex-t"><?=htmlspecialchars($r['nom']??'')?></div>
      <div class="ex-s"><?=htmlspecialchars($r['poste']??'')?><?=!empty($r['entreprise'])?', '.htmlspecialchars($r['entreprise']):''?><?=!empty($r['telephone'])?' · '.htmlspecialchars($r['telephone']):''?><?=!empty($r['email'])?' · '.htmlspecialchars($r['email']):''?></div>
    </div>
    <?php endforeach;?>
  </section>
  <?php endif;?>
<?php $blk['references']=cvSec('references',ob_get_clean());?>
<?php foreach(cvSectionsOfColumn($cfg,'main',["profil", "competences", "experiences", "formations", "certifications", "logiciels", "langues", "interets", "references"]) as $__k){echo $blk[$__k]??cvExtra($__k);}?>
</main>
</div>
</body>
</html>
