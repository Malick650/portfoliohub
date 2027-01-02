<?php
// cvtwocol.php — Two Columns Balanced · ATS/ERP-compatible
if (!isset($cv)||empty($cv)){echo '<p style="color:red;text-align:center;padding:40px">Aucun CV fourni.</p>';return;}
cvBegin($cv);
function tc_f($cv,$k){return htmlspecialchars($cv[$k]??'',ENT_QUOTES,'UTF-8');}
function tc_a($cv,$k){$v=$cv[$k]??[];return is_array($v)?$v:(json_decode($v,true)??[]);}
function tc_d($d){return cvBirthDate($d);}
function tc_sm($v){return['celibataire'=>cvT('Célibataire'),'celibataire_sans_enfant'=>cvT('Célibataire sans enfant'),'celibataire_avec_enfant'=>cvT('Célibataire avec enfant'),'marie'=>cvT('Marié(e)'),'divorce'=>cvT('Divorcé(e)'),'veuf'=>cvT('Veuf/Veuve'),'concubinage'=>cvT('En concubinage'),'pacse'=>cvT('Pacsé(e)')][$v]??(is_string($v)?$v:'');}
function tc_gn($v){return['homme'=>cvT('Homme'),'femme'=>cvT('Femme'),'autre'=>cvT('Autre')][$v]??'';}
function tc_url($u){$u=trim($u);if($u==='')return'';return htmlspecialchars(preg_match('#^https?://#i',$u)?$u:'https://'.$u,ENT_QUOTES,'UTF-8',false);}
$prenom=tc_f($cv,'prenom');$nom=tc_f($cv,'nom');$titre=tc_f($cv,'titre_poste');
$email=tc_f($cv,'email');$tel=tc_f($cv,'telephone');$wa=tc_f($cv,'whatsapp');
$loc=tc_f($cv,'localisation');$nat=tc_f($cv,'nationalite');
$ddn=tc_d($cv['date_naissance']??'');$lieu=tc_f($cv,'lieu_naissance');
$genre=tc_gn(tc_f($cv,'genre'));$sm=tc_sm(tc_f($cv,'situation_matrimoniale'));
$linkedin=tc_f($cv,'linkedin');$github=tc_f($cv,'github');
$porturl=tc_f($cv,'portfolio_url');$siteweb=tc_f($cv,'site_web');
$profil=cvRich($cv['profil_resume']??'');$objectif=cvRich($cv['objectif_professionnel']??'');
$photo=cvPhoto($cv);
$init=strtoupper(mb_substr($nom,0,1).mb_substr($prenom,0,1));
$comp=tc_a($cv,'competences');$lang=tc_a($cv,'langues');$form=tc_a($cv,'formations');
$exp=tc_a($cv,'experiences');$proj=tc_a($cv,'projets');$cert=tc_a($cv,'certifications');
$int_=tc_a($cv,'centres_interet');$ref=tc_a($cv,'references_pro');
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
:root{--c1:var(--cv-accent,#0f766e);--c2:var(--cv-accent-l10,#0d9488);--ac:var(--cv-accent-l25,#14b8a6);--grad:linear-gradient(135deg,var(--cv-accent,#0f766e),var(--cv-accent-l10,#0d9488));--lt:var(--cv-accent-l94,#f0fdfa);--ink:var(--cv-ink,#134e4a);--mu:var(--cv-accent-l50,#5eead4);--mu2:var(--cv-ink-l35,#64748b);--bd:var(--cv-accent-l88,#ccfbf1);--wh:var(--cv-paper,#fff)}
*{box-sizing:border-box;margin:0;padding:0}
body{overflow-wrap:break-word}.cv>*{min-width:0}
html{font-size:112%}
body{font-family:var(--cv-font,'Outfit',sans-serif);background:var(--cv-accent-l94,#f0fdfa);color:var(--ink);font-size:calc(15.5px*var(--cv-fs,1));line-height:calc(1.7*var(--cv-lh,1));font-weight:500}
.cv{max-width:960px;margin:0 auto;background:var(--wh);box-shadow:0 0 60px rgba(var(--cv-accent-rgb,15,118,110),.12);min-height:100vh;display:flex;flex-direction:column}
/* HEADER FULL WIDTH */
.hd{background:var(--grad);padding:calc(34px*var(--cv-gm,1)) calc(40px*var(--cv-gm,1));display:flex;align-items:center;gap:26px;position:relative;overflow:hidden}
.hd::after{content:'';position:absolute;top:-60px;right:-60px;width:220px;height:220px;border-radius:50%;background:rgba(255,255,255,.07)}
.hd-av{max-width:220px;max-height:220px;width:auto;height:auto;object-fit:contain;flex-shrink:0;align-self:center;position:relative;z-index:1;border-radius:12px;border:4px solid rgba(255,255,255,.35);background:rgba(255,255,255,.08);box-shadow:0 4px 14px rgba(0,0,0,.18)}
.hd-av-i{width:120px;height:120px;border-radius:50%;background:rgba(255,255,255,.14);border:4px solid rgba(255,255,255,.5);display:flex;align-items:center;justify-content:center;font-size:calc(2.4rem*var(--cv-fs,1));font-weight:700;color:#fff;flex-shrink:0;align-self:center;position:relative;z-index:1}
.hd-info{flex:1;position:relative;z-index:1;align-self:center}
.hd-tit{font-size:calc(1.7rem*var(--cv-fs,1));font-weight:700;color:#fff;line-height:calc(1.18*var(--cv-lh,1));margin-bottom:6px}
.hd-nm{font-size:calc(.82rem*var(--cv-fs,1));font-weight:500;color:rgba(255,255,255,.75);margin-bottom:10px;letter-spacing:.03em}
.hd-cs{display:flex;flex-wrap:wrap;gap:5px 18px}
.hd-c{font-size:calc(.82rem*var(--cv-fs,1));color:rgba(255,255,255,.85);display:flex;align-items:center;gap:4px}
.hd-c svg{width:10px;height:10px;stroke:rgba(255,255,255,.85);fill:none;stroke-width:2;flex-shrink:0}
.hd-c a{color:inherit}
/* CIVIL BAR */
.civil{background:var(--cv-accent-l88,#ccfbf1);padding:calc(8px*var(--cv-gm,1)) calc(40px*var(--cv-gm,1));display:flex;flex-wrap:wrap;gap:4px 24px;border-bottom:1px solid var(--cv-accent-l75,#99f6e4)}
.cv-item{font-size:calc(.82rem*var(--cv-fs,1));color:var(--c1);display:flex;align-items:center;gap:4px}
.cv-item strong{font-weight:700;color:var(--ink)}
/* 2-COL BODY */
.body{display:grid;grid-template-columns:1fr 260px;gap:0;padding:0;flex:1}
/* MAIN COL */
.mc{padding:calc(28px*var(--cv-gm,1)) calc(32px*var(--cv-gm,1)) calc(28px*var(--cv-gm,1)) calc(40px*var(--cv-gm,1));border-right:1px solid var(--bd)}
.sec-t{display:flex;align-items:center;gap:7px;font-size:calc(1rem*var(--cv-fs,1));font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:var(--c1);margin-bottom:calc(13px*var(--cv-gs,1));padding-bottom:6px;border-bottom:2px solid var(--bd);margin-top:24px}
.sec-t:first-child{margin-top:0}
.sec-t svg{width:13px;height:13px;stroke:var(--c1);fill:none;stroke-width:2;flex-shrink:0}
.pr{font-size:calc(.85rem*var(--cv-fs,1));color:var(--mu2);line-height:calc(1.7*var(--cv-lh,1));background:var(--lt);border-left:3px solid var(--ac);padding:10px 14px;border-radius:0 7px 7px 0;margin-bottom:0}
.tl{display:grid;grid-template-columns:10px 1fr;gap:0 11px;margin-bottom:calc(15px*var(--cv-gp,1))}
.tl-dw{display:flex;flex-direction:column;align-items:center;padding-top:3px}
.tl-dot{width:10px;height:10px;border-radius:50%;background:var(--grad);flex-shrink:0;box-shadow:0 0 0 3px var(--cv-accent-l88,#ccfbf1);z-index:1}
.tl-line{flex:1;width:2px;background:linear-gradient(var(--cv-accent-l75,#99f6e4),transparent);margin-top:3px}
.tl-h{display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:4px 8px;margin-bottom:1px}
.tl-ttl{font-size:calc(.93rem*var(--cv-fs,1));font-weight:700;color:var(--ink);flex:1 1 auto;min-width:0;word-break:break-word}
.tl-bge{font-size:calc(.76rem*var(--cv-fs,1));font-weight:600;color:var(--c1);background:var(--lt);padding:2px 7px;border-radius:50px;white-space:nowrap;flex:0 0 auto;margin-left:auto}
.tl-sub{font-size:calc(.82rem*var(--cv-fs,1));color:var(--mu2);margin-bottom:2px;font-weight:500}
.tl-loc{opacity:.7;font-weight:400}
.tl-desc{font-size:calc(.8rem*var(--cv-fs,1));color:var(--mu2);line-height:calc(1.6*var(--cv-lh,1));margin-top:calc(3px*var(--cv-gp,1))}
.tl-link{color:var(--c1);text-decoration:none;font-weight:600;word-break:break-all}
.tl-link:hover{text-decoration:underline}
.pj-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:8px}
.pj{border:1px solid var(--bd);border-radius:7px;padding:10px;background:var(--lt)}
.pj-nm{font-size:calc(.85rem*var(--cv-fs,1));font-weight:700;color:var(--ink);margin-bottom:3px}
.pj-ds{font-size:calc(.79rem*var(--cv-fs,1));color:var(--mu2);line-height:calc(1.5*var(--cv-lh,1));margin-bottom:5px}
.pj-ts{display:flex;flex-wrap:wrap;gap:3px}
.pj-t{font-size:calc(.7rem*var(--cv-fs,1));font-weight:600;background:var(--c1);color:#fff;padding:2px 6px;border-radius:50px}
.rf-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(185px,1fr));gap:8px}
.rf{border:1px solid var(--bd);border-radius:7px;padding:10px;background:var(--lt)}
.rf-nm{font-size:calc(.83rem*var(--cv-fs,1));font-weight:700;color:var(--ink)}
.rf-ps{font-size:calc(.76rem*var(--cv-fs,1));color:var(--c1);font-weight:600;margin-bottom:4px}
.rf-ct{font-size:calc(.76rem*var(--cv-fs,1));color:var(--mu2);margin-top:2px}
/* SIDE COL */
.sc{padding:calc(28px*var(--cv-gm,1)) calc(28px*var(--cv-gm,1)) calc(28px*var(--cv-gm,1)) calc(20px*var(--cv-gm,1));background:var(--cv-accent-l94,#f8fffd)}
.s-lbl{font-size:calc(.85rem*var(--cv-fs,1));font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:var(--c1);margin:calc(22px*var(--cv-gs,1)) 0 calc(10px*var(--cv-gs,1));padding-bottom:5px;border-bottom:1px solid var(--bd)}
.s-lbl:first-child{margin-top:0}
.sk-pills{display:flex;flex-direction:column;gap:6px}
.sk-pill{font-size:calc(.8rem*var(--cv-fs,1));color:var(--ink);font-weight:600;line-height:calc(1.5*var(--cv-lh,1))}
.lg-it{display:flex;justify-content:space-between;align-items:center;margin-bottom:calc(7px*var(--cv-gp,1));font-size:calc(.8rem*var(--cv-fs,1))}
.lg-nm{color:var(--ink);font-weight:600}
.lg-lv{font-size:calc(.72rem*var(--cv-fs,1));color:var(--c1);background:var(--lt);padding:2px 7px;border-radius:50px;border:1px solid var(--bd)}
.tags{display:flex;flex-wrap:wrap;gap:5px}
.tag{background:var(--lt);color:var(--c1);font-size:calc(.8rem*var(--cv-fs,1));font-weight:500;padding:3px 9px;border-radius:50px;border:1px solid var(--bd)}
.rfs{padding:8px;border:1px solid var(--bd);border-radius:6px;margin-bottom:calc(6px*var(--cv-gp,1));background:var(--wh)}
.rfs-nm{font-size:calc(.83rem*var(--cv-fs,1));font-weight:700;color:var(--ink)}
.rfs-ps{font-size:calc(.76rem*var(--cv-fs,1));color:var(--c1);font-weight:600;margin-top:1px}
.rfs-ct{font-size:calc(.76rem*var(--cv-fs,1));color:var(--mu2);margin-top:2px;display:flex;align-items:center;gap:4px}
.rfs-ct svg{width:9px;height:9px;stroke:var(--mu2);fill:none;stroke-width:2;flex-shrink:0}
@media print{body{background:#fff}.cv{box-shadow:none;max-width:100%}*{-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important}@page{size:A4;margin:8mm}}
@media (max-width:760px){.cv{min-width:760px}}

</style>
<?=cvHead($cv,'cvtwocol')?>
</head>
<body>
<div class="cv">
<header class="hd"<?=cvMark('identite')?>>
  <div class="hd-info">
    <?php if($titre):?><div class="hd-tit"><?=$titre?></div><?php endif;?>
    <div class="hd-nm"><?=$nom?> <?=$prenom?></div>
    <div class="hd-cs">
      <?php if($email):?><span class="hd-c"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg><a href="mailto:<?=$email?>" style="color:inherit;text-decoration:none"><?=$email?></a></span><?php endif;?>
      <?php if($tel):?><span class="hd-c"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2A19.79 19.79 0 013 5.18 2 2 0 015 3h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L9.09 10.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 17.92z"/></svg><a href="tel:<?=preg_replace('/\s+/','',$tel)?>" style="color:inherit;text-decoration:none"><?=$tel?></a></span><?php endif;?>
      <?php if($wa):?><span class="hd-c"><svg viewBox="0 0 24 24" style="fill:var(--c1);stroke:none"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.29-1.39a9.9 9.9 0 004.75 1.21h.005c5.46 0 9.91-4.45 9.91-9.91C21.98 6.45 17.53 2 12.04 2zm0 18.02h-.004a8.1 8.1 0 01-4.14-1.13l-.297-.176-3.14.82.84-3.06-.194-.314A8.08 8.08 0 013.9 11.91c0-4.48 3.65-8.13 8.14-8.13 4.48 0 8.13 3.65 8.13 8.13 0 4.49-3.65 8.11-8.13 8.11z"/><path d="M16.4 14.15c-.24-.12-1.4-.69-1.62-.77-.22-.08-.38-.12-.54.12-.16.24-.62.77-.76.93-.14.16-.28.18-.52.06-.24-.12-1.02-.38-1.94-1.2-.72-.64-1.2-1.43-1.34-1.67-.14-.24-.015-.37.105-.49.108-.108.24-.28.36-.42.12-.14.16-.24.24-.4.08-.16.04-.3-.02-.42-.06-.12-.54-1.3-.74-1.78-.195-.465-.393-.402-.54-.41-.14-.007-.3-.008-.46-.008-.16 0-.42.06-.64.3-.22.24-.84.82-.84 2 0 1.18.86 2.32.98 2.48.12.16 1.7 2.6 4.12 3.64.576.25 1.025.4 1.375.51.578.184 1.104.158 1.52.096.464-.07 1.428-.583 1.63-1.146.2-.563.2-1.045.14-1.146-.06-.1-.22-.16-.46-.28z"/></svg><a href="https://wa.me/<?=preg_replace('/[^0-9]+/','',$wa)?>" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none"><?=$wa?></a></span><?php endif;?>
      <?php if($loc):?><span class="hd-c"><svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg><?=$loc?></span><?php endif;?>
      <?php if($linkedin):?><span class="hd-c"><svg viewBox="0 0 24 24"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-4 0v7H8V9h4v1.5a4 4 0 014-1.5z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg><a href="<?=tc_url($linkedin)?>" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none"><?=$linkedin?></a></span><?php endif;?>
      <?php if($github):?><span class="hd-c"><svg viewBox="0 0 24 24"><path d="M9 19c-4.3 1.4-4.3-2.5-6-3m12 5v-3.5c0-1 .1-1.4-.5-2 2.8-.3 5.5-1.4 5.5-6a4.6 4.6 0 00-1.3-3.2 4.2 4.2 0 00-.1-3.2s-1.1-.3-3.5 1.3a12.3 12.3 0 00-6.2 0C6.5 1.6 5.4 1.9 5.4 1.9a4.2 4.2 0 00-.1 3.2A4.6 4.6 0 004 8.3c0 4.6 2.7 5.7 5.5 6-.6.6-.6 1.2-.5 2V19"/></svg><a href="<?=tc_url($github)?>" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none"><?=$github?></a></span><?php endif;?>
      <?php if($siteweb):?><span class="hd-c"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg><a href="<?=tc_url($siteweb)?>" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none"><?=$siteweb?></a></span><?php endif;?>
      <?php if($porturl):?><span class="hd-c"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg><a href="<?=tc_url($porturl)?>" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none"><?=$porturl?></a></span><?php endif;?>
    </div>
  </div>
  <?php if($photo):?><img src="<?=$photo?>" class="hd-av" alt="Photo"><?php endif;?>
</header>
<?php if($ddn||$lieu||$nat||$genre||$sm):?>
<div class="civil">
  <?php if($ddn):?><span class="cv-item"><strong><?=cvT('Naissance :')?></strong> <?=$ddn?></span><?php endif;?>
  <?php if($lieu):?><span class="cv-item"><strong><?=cvT('Lieu :')?></strong> <?=$lieu?></span><?php endif;?>
  <?php if($nat):?><span class="cv-item"><strong><?=cvT('Nationalité :')?></strong> <?=$nat?></span><?php endif;?>
  <?php if($genre):?><span class="cv-item"><strong><?=cvT('Genre :')?></strong> <?=$genre?></span><?php endif;?>
  <?php if($sm):?><span class="cv-item"><strong><?=cvT('Situation familiale :')?></strong> <?=$sm?></span><?php endif;?>
</div>
<?php endif;?>

<div class="body">
<main class="mc">
<?php ob_start();?>
  <?php if($profil||$objectif):?>
  <div class="sec-t"><svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg><?=$stt('profil','Profil professionnel')?></div>
  <div class="pr"><?=$profil?:$objectif?></div>
  <?php if($profil&&$objectif):?><div class="pr" style="margin-top:8px"><?=$objectif?></div><?php endif;?>
  <?php endif;?>
<?php $blk['profil']=cvSec('profil',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($exp)):?>
  <div class="sec-t"><svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2"/></svg><?=$stt('experiences','Expériences professionnelles')?></div>
  <?php foreach($exp as $i=>$e):?><div class="tl"><div class="tl-dw"><div class="tl-dot"></div><?php if($i<count($exp)-1):?><div class="tl-line"></div><?php endif;?></div><div><div class="tl-h"><span class="tl-ttl"><?=htmlspecialchars($e['poste']??'')?></span><span class="tl-bge"><?=htmlspecialchars(cvDate($e['date_debut']??''))?><?php if(!empty($e['date_fin'])):echo (empty($e['date_debut'])?'':' — ').htmlspecialchars(cvDate($e['date_fin']));elseif(!empty($e['en_cours'])):echo ' — '.cvT('Présent');endif;?></span></div><div class="tl-sub"><?=htmlspecialchars($e['entreprise']??'')?><?php $eLoc=array_filter([$e['ville']??'',$e['pays']??'']); if($eLoc):?><span class="tl-loc"> · <?=htmlspecialchars(implode(', ',$eLoc))?></span><?php endif;?></div><?php if(!empty($e['description'])):?><div class="tl-desc"><?=cvRich($e['description'])?></div><?php endif;?></div></div><?php endforeach;?>
  <?php endif;?>
<?php $blk['experiences']=cvSec('experiences',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($form)):?>
  <div class="sec-t"><svg viewBox="0 0 24 24"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg><?=$stt('formations','Formations académiques')?></div>
  <?php foreach($form as $i=>$f):
    $fFin=$f['annee_fin']??'';
    if(empty($fFin)&&!empty($f['en_cours'])){$fFin=cvT('En cours');}
  $fLoc=array_filter([$f['ville']??'',$f['pays']??'']);
  ?><div class="tl"><div class="tl-dw"><div class="tl-dot" style="background:var(--c2)"></div><?php if($i<count($form)-1):?><div class="tl-line"></div><?php endif;?></div><div><div class="tl-h"><span class="tl-ttl"><?=htmlspecialchars($f['diplome']??'')?><?=!empty($f['filiere'])?' — '.htmlspecialchars($f['filiere']):''?></span><span class="tl-bge"><?=htmlspecialchars(cvDate($f['annee_debut']??''))?><?=!empty($fFin)?(empty($f['annee_debut'])?'':'–').htmlspecialchars(cvDate($fFin)):''?></span></div><div class="tl-sub"><?=htmlspecialchars($f['etablissement']??'')?><?php if($fLoc):?><span class="tl-loc"> · <?=htmlspecialchars(implode(', ',$fLoc))?></span><?php endif;?></div><?php if(!empty($f['description'])):?><div class="tl-desc"><?=cvRich($f['description'])?></div><?php endif;?></div></div><?php endforeach;?>
  <?php endif;?>
<?php $blk['formations']=cvSec('formations',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($cert)):?>
  <div class="sec-t"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="6"/><path d="M8.21 13.89L7 23l5-3 5 3-1.21-9.12"/></svg><?=$stt('certifications','Certifications')?></div>
  <?php foreach($cert as $i=>$c):?><div class="tl"><div class="tl-dw"><div class="tl-dot" style="background:var(--c2)"></div><?php if($i<count($cert)-1):?><div class="tl-line"></div><?php endif;?></div><div><div class="tl-h"><span class="tl-ttl"><?=htmlspecialchars($c['nom']??'')?></span><?php if(!empty($c['date'])):?><span class="tl-bge"><?=htmlspecialchars(cvDate($c['date']))?></span><?php endif;?></div><?php if(!empty($c['organisme'])):?><div class="tl-sub"><?=htmlspecialchars($c['organisme'])?></div><?php endif;?><?php if(!empty($c['url'])):?><div class="tl-desc"><a href="<?=tc_url($c['url'])?>" target="_blank" rel="noopener noreferrer" class="tl-link"><?=htmlspecialchars($c['url'])?></a></div><?php endif;?></div></div><?php endforeach;?>
  <?php endif;?>
<?php $blk['certifications']=cvSec('certifications',ob_get_clean());?>
<?php foreach(cvSectionsOfColumn($cfg,'main',["profil", "experiences", "formations", "certifications"]) as $__k){echo $blk[$__k]??cvExtra($__k);}?>

</main>
<aside class="sc">
<?php ob_start();?>
  <?php if(!empty($comp)):?>
  <div class="s-lbl"><?=$stt('competences','Compétences')?></div>
  <div class="sk-pills"><?php foreach($comp as $c):?><span class="sk-pill"><?=htmlspecialchars($c['nom']??'')?></span><?php endforeach;?></div>
  <?php endif;?>
<?php $blk['competences']=cvSec('competences',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($proj)):?>
  <div class="s-lbl"><?=$stt('logiciels','Logiciels')?></div>
  <div class="sk-pills"><?php foreach($proj as $p):?><span class="sk-pill"><?=htmlspecialchars($p['nom']??'')?></span><?php endforeach;?></div>
  <?php endif;?>
<?php $blk['logiciels']=cvSec('logiciels',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($lang)):?>
  <div class="s-lbl"><?=$stt('langues','Langues')?></div>
  <?php foreach($lang as $l):?><div class="lg-it"><span class="lg-nm"><?=htmlspecialchars($l['langue']??'')?></span><span class="lg-lv"><?=$lvlLang[$l['niveau']??'']??htmlspecialchars($l['niveau']??'')?></span></div><?php endforeach;?>
  <?php endif;?>
<?php $blk['langues']=cvSec('langues',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($int_)):?>
  <div class="s-lbl"><?=$stt('interets','Centres d\'intérêt')?></div>
  <div class="tags"><?php foreach($int_ as $i):?><span class="tag"><?=htmlspecialchars(is_array($i)?($i['interet']??''):$i)?></span><?php endforeach;?></div>
  <?php endif;?>
<?php $blk['interets']=cvSec('interets',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($ref)):?>
  <div class="s-lbl"><?=$stt('references','Références')?></div>
  <?php foreach($ref as $r):?><div class="rfs"><div class="rfs-nm"><?=htmlspecialchars($r['nom']??'')?></div><?php if(!empty($r['poste'])||!empty($r['entreprise'])):?><div class="rfs-ps"><?=htmlspecialchars($r['poste']??'')?><?=!empty($r['entreprise'])?', '.htmlspecialchars($r['entreprise']):''?></div><?php endif;?><?php if(!empty($r['telephone'])):?><div class="rfs-ct"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2A19.79 19.79 0 013 5.18 2 2 0 015 3h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L9.09 10.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 17.92z"/></svg><?=htmlspecialchars($r['telephone'])?></div><?php endif;?><?php if(!empty($r['email'])):?><div class="rfs-ct"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg><?=htmlspecialchars($r['email'])?></div><?php endif;?></div><?php endforeach;?>
  <?php endif;?>
<?php $blk['references']=cvSec('references',ob_get_clean());?>
<?php foreach(cvSectionsOfColumn($cfg,'side',["competences", "logiciels", "langues", "interets", "references"]) as $__k){echo $blk[$__k]??cvExtra($__k);}?>
</aside>
</div>
</div>
</body>
</html>
