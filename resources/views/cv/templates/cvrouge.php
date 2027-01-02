<?php
// cvrouge.php — Professionnel Moderne · Inspiré Design Bicolore (Image 2)
if (!isset($cv)||empty($cv)){echo '<p style="color:red;text-align:center;padding:40px">Aucun CV fourni.</p>';return;}
cvBegin($cv);
function trouge_f($cv,$k){return htmlspecialchars($cv[$k]??'',ENT_QUOTES,'UTF-8');}
function trouge_url($u){$u=trim($u);if($u==='')return'';return htmlspecialchars(preg_match('#^https?://#i',$u)?$u:'https://'.$u,ENT_QUOTES,'UTF-8',false);}
function trouge_a($cv,$k){$v=$cv[$k]??[];return is_array($v)?$v:(json_decode($v,true)??[]);}
function trouge_d($d){return cvBirthDate($d);}
function trouge_sm($v){return['celibataire'=>cvT('Célibataire'),'celibataire_sans_enfant'=>cvT('Célibataire sans enfant'),'celibataire_avec_enfant'=>cvT('Célibataire avec enfant'),'marie'=>cvT('Marié(e)'),'divorce'=>cvT('Divorcé(e)'),'veuf'=>cvT('Veuf/Veuve'),'concubinage'=>cvT('En concubinage'),'pacse'=>cvT('Pacsé(e)')][$v]??(is_string($v)?$v:'');}
function trouge_gn($v){return['homme'=>cvT('Homme'),'femme'=>cvT('Femme'),'autre'=>cvT('Autre')][$v]??'';}
$prenom=trouge_f($cv,'prenom');$nom=trouge_f($cv,'nom');$titre=trouge_f($cv,'titre_poste');
$email=trouge_f($cv,'email');$tel=trouge_f($cv,'telephone');$wa=trouge_f($cv,'whatsapp');
$loc=trouge_f($cv,'localisation');$nat=trouge_f($cv,'nationalite');
$ddn=trouge_d($cv['date_naissance']??'');$lieu=trouge_f($cv,'lieu_naissance');
$genre=trouge_gn(trouge_f($cv,'genre'));$sm=trouge_sm(trouge_f($cv,'situation_matrimoniale'));
$linkedin=trouge_f($cv,'linkedin');$github=trouge_f($cv,'github');
$porturl=trouge_f($cv,'portfolio_url');$siteweb=trouge_f($cv,'site_web');
$profil=cvRich($cv['profil_resume']??'');$objectif=cvRich($cv['objectif_professionnel']??'');
$photo=cvPhoto($cv);
$init=strtoupper(mb_substr($nom,0,1).mb_substr($prenom,0,1));
$comp=trouge_a($cv,'competences');$lang=trouge_a($cv,'langues');$form=trouge_a($cv,'formations');
$exp=trouge_a($cv,'experiences');$proj=trouge_a($cv,'projets');$cert=trouge_a($cv,'certifications');
$int_=trouge_a($cv,'centres_interet');$ref=trouge_a($cv,'references_pro');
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
:root{--navy:var(--cv-accent,#2d3e54);--navy2:var(--cv-accent-d20,#1c2a3a);--acc:var(--cv-accent,#2d3e54);--light:var(--cv-accent-l94,#f4f6f8);--ink:var(--cv-ink,#1c2a3a);--mu:var(--cv-ink-l35,#5a6a7a);--bd:#dde2e8;--wh:var(--cv-paper,#ffffff);--dot:var(--cv-accent,#2d3e54)}
*{box-sizing:border-box;margin:0;padding:0}
body{overflow-wrap:break-word}.cv>*{min-width:0}
body{font-family:var(--cv-font,'Open Sans',sans-serif);background:var(--cv-accent-l88,#e8ecf0);color:var(--ink);font-size:calc(15.5px*var(--cv-fs,1));line-height:calc(1.7*var(--cv-lh,1));font-weight:500}
.cv{max-width:920px;margin:0 auto;background:var(--wh);box-shadow:0 8px 60px rgba(0,0,0,.14);min-height:100vh}
/* HEADER */
.cv-header{background:var(--navy);display:flex;align-items:center;gap:22px;padding:calc(26px*var(--cv-gm,1)) calc(32px*var(--cv-gm,1))}
.h-av{max-width:230px;max-height:230px;width:auto;height:auto;object-fit:contain;flex-shrink:0;border-radius:12px;border:4px solid rgba(255,255,255,.35);background:rgba(255,255,255,.08);box-shadow:0 4px 14px rgba(0,0,0,.18)}
.h-av-i{width:90px;height:90px;border-radius:50%;background:rgba(255,255,255,.12);border:3px solid rgba(255,255,255,.22);flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:calc(1.9rem*var(--cv-fs,1));font-weight:700;color:rgba(255,255,255,.85)}
.h-info{flex:1}
.h-title{font-size:calc(1.75rem*var(--cv-fs,1));font-weight:700;color:#fff;line-height:calc(1.15*var(--cv-lh,1));margin-bottom:5px;letter-spacing:.01em}
.h-name{font-size:calc(.8rem*var(--cv-fs,1));color:rgba(255,255,255,.65);font-weight:500;letter-spacing:.08em;}
/* BODY */
.cv-body{display:grid;grid-template-columns:220px 1fr}
/* LEFT SIDEBAR */
.sd{padding:calc(24px*var(--cv-gm,1)) calc(20px*var(--cv-gm,1));border-right:1px solid var(--bd);display:flex;flex-direction:column;gap:calc(20px*var(--cv-gs,1))}
.s-sec{margin-bottom:2px}
.s-lbl{font-size:calc(.95rem*var(--cv-fs,1));font-weight:700;letter-spacing:.2em;text-transform:uppercase;color:var(--navy);border-bottom:2px solid var(--navy);padding-bottom:6px;margin-bottom:12px}
.s-row{display:flex;align-items:flex-start;gap:8px;font-size:calc(.92rem*var(--cv-fs,1));color:var(--mu);margin-bottom:calc(8px*var(--cv-gp,1))}
.s-ico{width:18px;height:18px;min-width:18px;display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:1px}
.s-ico svg{width:11px;height:11px;stroke:var(--navy);fill:none;stroke-width:2}
.s-val{word-break:break-word;line-height:calc(1.4*var(--cv-lh,1))}
.s-val a{color:var(--mu);text-decoration:none}
/* Skills */
.sk-pills{display:flex;flex-direction:column;gap:6px}
.sk-pill{font-size:calc(.9rem*var(--cv-fs,1));color:var(--navy);font-weight:600;line-height:calc(1.5*var(--cv-lh,1))}
.int-it{display:flex;align-items:center;gap:7px;font-size:calc(.9rem*var(--cv-fs,1));color:var(--ink);margin-bottom:calc(7px*var(--cv-gp,1))}
.int-dot{width:6px;height:6px;border-radius:50%;background:var(--navy);flex-shrink:0}
/* Languages */
.lg-it{display:flex;align-items:center;gap:7px;font-size:calc(.9rem*var(--cv-fs,1));color:var(--ink);margin-bottom:calc(7px*var(--cv-gp,1))}
.lg-dot{width:6px;height:6px;border-radius:50%;background:var(--navy);flex-shrink:0}
.lg-nm{font-weight:600}
.lg-lv{font-size:calc(.8rem*var(--cv-fs,1));color:var(--mu);margin-left:auto}
/* References */
.ref-val{font-size:calc(.85rem*var(--cv-fs,1));color:var(--mu);line-height:calc(1.5*var(--cv-lh,1))}
/* Infos perso */
.info-it{font-size:calc(.88rem*var(--cv-fs,1));color:var(--mu);margin-bottom:calc(5px*var(--cv-gp,1))}
.info-lb{font-weight:700;color:var(--ink);font-size:calc(.88rem*var(--cv-fs,1))}
/* RIGHT MAIN */
.mn{padding:calc(24px*var(--cv-gm,1)) calc(28px*var(--cv-gm,1));display:flex;flex-direction:column;gap:calc(20px*var(--cv-gs,1))}
.sec-title{font-size:calc(1.12rem*var(--cv-fs,1));font-weight:700;letter-spacing:.2em;text-transform:uppercase;color:var(--navy);border-bottom:2px solid var(--navy);padding-bottom:6px;margin-bottom:14px;display:flex;align-items:center;gap:8px}
.sec-title svg{width:14px;height:14px;stroke:var(--navy);fill:none;stroke-width:2;flex-shrink:0;background:var(--navy);padding:2px;border-radius:3px;stroke:white}
/* Profile */
.profile-txt{font-size:calc(.95rem*var(--cv-fs,1));color:var(--mu);line-height:calc(1.75*var(--cv-lh,1));text-align:justify}
/* Timeline */
.tl-it{display:grid;grid-template-columns:14px 1fr;gap:0 12px;margin-bottom:calc(16px*var(--cv-gp,1))}
.tl-it:last-child{margin-bottom:0}
.tl-dw{display:flex;flex-direction:column;align-items:center;padding-top:4px}
.tl-dot{width:11px;height:11px;border-radius:50%;background:var(--dot);flex-shrink:0;z-index:1}
.tl-line{flex:1;width:2px;background:var(--bd);margin-top:3px}
.tl-body{}
.tl-hdr{display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:4px 10px;margin-bottom:2px}
.tl-ttl{font-size:calc(1.04rem*var(--cv-fs,1));font-weight:700;color:var(--ink);flex:1 1 auto;min-width:0;word-break:break-word;line-height:calc(1.35*var(--cv-lh,1))}
.tl-loc{font-weight:500;opacity:.65}
.tl-date{font-size:calc(.85rem*var(--cv-fs,1));font-weight:600;color:var(--mu);white-space:nowrap;flex-shrink:0;margin-left:auto}
.tl-sub{font-size:calc(.92rem*var(--cv-fs,1));color:var(--navy);font-weight:600;margin-bottom:5px}
.tl-desc{font-size:calc(.9rem*var(--cv-fs,1));color:var(--mu);line-height:calc(1.62*var(--cv-lh,1))}
.tl-desc ul{list-style:disc;padding-left:14px;margin-top:3px}
.tl-desc li{margin-bottom:2px}
/* Education */
.edu-it{display:grid;grid-template-columns:14px 1fr;gap:0 12px;margin-bottom:calc(14px*var(--cv-gp,1))}
.edu-it:last-child{margin-bottom:0}
.edu-dot{width:11px;height:11px;border-radius:50%;border:2px solid var(--navy);flex-shrink:0;margin-top:4px}
.edu-body{}
.edu-hdr{display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:2px 10px}
.edu-deg{font-size:calc(.94rem*var(--cv-fs,1));font-weight:700;color:var(--ink);flex:1 1 auto;min-width:0;word-break:break-word}
.edu-spec{font-size:calc(.9rem*var(--cv-fs,1));color:var(--mu);margin-bottom:1px}
.edu-yr{font-size:calc(.85rem*var(--cv-fs,1));color:var(--navy);font-weight:600;white-space:nowrap;flex-shrink:0;margin-left:auto}
/* Computer skills / certifications */
.comp-list{display:flex;flex-direction:column;gap:8px}
.comp-it-wrap{display:flex;flex-direction:column;gap:2px}
.comp-it{font-size:calc(.9rem*var(--cv-fs,1));display:flex;align-items:center;gap:7px;color:var(--ink)}
.comp-it span:first-of-type{flex:1 1 auto;min-width:0;word-break:break-word}
.comp-dot{width:5px;height:5px;border-radius:50%;background:var(--navy);flex-shrink:0}
.comp-dt{font-size:calc(.7rem*var(--cv-fs,1));color:#fff;background:var(--navy);padding:2px 9px;border-radius:50px;white-space:nowrap;flex-shrink:0;font-weight:700}
.comp-url{font-size:calc(.85rem*var(--cv-fs,1));margin-left:12px;word-break:break-all}
.comp-url a{color:var(--mu);text-decoration:none}
/* Projets */
.pj-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:8px}
.pj{border:1px solid var(--bd);border-radius:7px;padding:10px}
.pj-nm{font-size:calc(.95rem*var(--cv-fs,1));font-weight:700;color:var(--ink);margin-bottom:3px}
.pj-ds{font-size:calc(.88rem*var(--cv-fs,1));color:var(--mu);line-height:calc(1.5*var(--cv-lh,1));margin-bottom:5px}
.pj-ts{display:flex;flex-wrap:wrap;gap:3px}
.pj-t{font-size:calc(.7rem*var(--cv-fs,1));font-weight:600;background:var(--light);color:var(--navy);padding:2px 5px;border-radius:50px}
/* Profil : pleine largeur, au-dessus des deux colonnes */
.profile-full{padding:calc(24px*var(--cv-gm,1)) calc(50px*var(--cv-gm,1)) calc(26px*var(--cv-gm,1));border-bottom:1px solid var(--bd)}
.profile-full .sec-title{margin-bottom:14px}
@media print{body{background:#fff}.cv{box-shadow:none;max-width:100%}*{-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important}@page{size:A4;margin:6mm}.cv-header{background:var(--navy)!important}}
@media (max-width:760px){.cv{min-width:760px}}
</style>
<?=cvHead($cv,'cvrouge')?>
</head>
<body>
<div class="cv">
  <!-- HEADER -->
  <div class="cv-header"<?=cvMark('identite')?>>
    <?php if($photo):?><img src="<?=$photo?>" class="h-av" alt="Photo"><?php endif;?>
    <div class="h-info">
      <?php if($titre):?><div class="h-title"><?=$titre?></div><?php endif;?>
      <div class="h-name"><?=$nom?> <?=$prenom?></div>
    </div>
  </div>
  <!-- PROFIL (pleine largeur) -->
<?php ob_start();?>
  <?php if($profil||$objectif):?>
  <div class="profile-full">
    <div class="sec-title"><svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg><?=$stt('profil','Profil')?></div>
    <div class="profile-txt"><?=$profil?:$objectif?></div>
    <?php if($profil&&$objectif):?><div class="profile-txt" style="margin-top:8px"><?=$objectif?></div><?php endif;?>
  </div>
  <?php endif;?>
<?php $blk['profil']=cvSec('profil',ob_get_clean());?>
<?php foreach($__k0=cvSectionsOfColumn($cfg,'top',["profil"]) as $__k){echo $blk[$__k]??cvExtra($__k);}?>
  <!-- BODY -->
  <div class="cv-body">
    <!-- LEFT SIDEBAR -->
    <aside class="sd">
      <div class="s-sec"<?=cvMark('identite')?>>
        <div class="s-lbl"><?=cvT('Contact')?></div>
        <?php if($tel):?><div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2A19.79 19.79 0 013 5.18 2 2 0 015 3h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L9.09 10.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 17.92z"/></svg></div><span class="s-val"><a href="tel:<?=preg_replace('/\s+/','',$tel)?>" style="color:inherit;text-decoration:none"><?=$tel?></a></span></div><?php endif;?>
        <?php if($email):?><div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div><span class="s-val"><a href="mailto:<?=$email?>" style="color:inherit;text-decoration:none"><?=cvLigne($email)?></a></span></div><?php endif;?>
        <?php if($wa):?><div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24" style="fill:var(--navy);stroke:none"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.29-1.39a9.9 9.9 0 004.75 1.21h.005c5.46 0 9.91-4.45 9.91-9.91C21.98 6.45 17.53 2 12.04 2zm0 18.02h-.004a8.1 8.1 0 01-4.14-1.13l-.297-.176-3.14.82.84-3.06-.194-.314A8.08 8.08 0 013.9 11.91c0-4.48 3.65-8.13 8.14-8.13 4.48 0 8.13 3.65 8.13 8.13 0 4.49-3.65 8.11-8.13 8.11z"/><path d="M16.4 14.15c-.24-.12-1.4-.69-1.62-.77-.22-.08-.38-.12-.54.12-.16.24-.62.77-.76.93-.14.16-.28.18-.52.06-.24-.12-1.02-.38-1.94-1.2-.72-.64-1.2-1.43-1.34-1.67-.14-.24-.015-.37.105-.49.108-.108.24-.28.36-.42.12-.14.16-.24.24-.4.08-.16.04-.3-.02-.42-.06-.12-.54-1.3-.74-1.78-.195-.465-.393-.402-.54-.41-.14-.007-.3-.008-.46-.008-.16 0-.42.06-.64.3-.22.24-.84.82-.84 2 0 1.18.86 2.32.98 2.48.12.16 1.7 2.6 4.12 3.64.576.25 1.025.4 1.375.51.578.184 1.104.158 1.52.096.464-.07 1.428-.583 1.63-1.146.2-.563.2-1.045.14-1.146-.06-.1-.22-.16-.46-.28z"/></svg></div><span class="s-val"><a href="https://wa.me/<?=preg_replace('/[^0-9]+/','',$wa)?>" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none"><?=$wa?></a></span></div><?php endif;?>
        <?php if($loc):?><div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg></div><span class="s-val"><?=$loc?></span></div><?php endif;?>
        <?php if($nat):?><div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg></div><span class="s-val"><?=$nat?></span></div><?php endif;?>
        <?php if($linkedin):?><div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-4 0v7H8V9h4v1.5a4 4 0 014-1.5z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg></div><span class="s-val"><a href="<?=trouge_url($linkedin)?>"><?=cvLigne($linkedin)?></a></span></div><?php endif;?>
        <?php if($github):?><div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24"><path d="M9 19c-4.3 1.4-4.3-2.5-6-3m12 5v-3.5c0-1 .1-1.4-.5-2 2.8-.3 5.5-1.4 5.5-6a4.6 4.6 0 00-1.3-3.2 4.2 4.2 0 00-.1-3.2s-1.1-.3-3.5 1.3a12.3 12.3 0 00-6.2 0C6.5 1.6 5.4 1.9 5.4 1.9a4.2 4.2 0 00-.1 3.2A4.6 4.6 0 004 8.3c0 4.6 2.7 5.7 5.5 6-.6.6-.6 1.2-.5 2V19"/></svg></div><span class="s-val"><a href="<?=trouge_url($github)?>"><?=cvLigne($github)?></a></span></div><?php endif;?>
        <?php if($siteweb):?><div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg></div><span class="s-val"><a href="<?=trouge_url($siteweb)?>"><?=cvLigne($siteweb)?></a></span></div><?php endif;?>
        <?php if($porturl):?><div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg></div><span class="s-val"><a href="<?=trouge_url($porturl)?>"><?=cvLigne($porturl)?></a></span></div><?php endif;?>
      </div>
      <?php if($ddn||$genre||$sm||$lieu):?>
      <div class="s-sec"<?=cvMark('identite')?>>
        <div class="s-lbl"><?=cvT('Informations')?></div>
        <?php if($ddn):?><div class="info-it civ-it"><span class="info-lb"><?=cvT('Naissance :')?> </span><?=$ddn?></div><?php endif;?>
        <?php if($lieu):?><div class="info-it civ-it"><span class="info-lb"><?=cvT('Lieu de naissance :')?> </span><?=$lieu?></div><?php endif;?>
        <?php if($nat):?><div class="info-it civ-it"><span class="info-lb"><?=cvT('Nationalité :')?> </span><?=$nat?></div><?php endif;?>
        <?php if($genre):?><div class="info-it civ-it"><span class="info-lb"><?=cvT('Genre :')?> </span><?=$genre?></div><?php endif;?>
        <?php if($sm):?><div class="info-it civ-it"><span class="info-lb"><?=cvT('Situation :')?> </span><?=$sm?></div><?php endif;?>
      </div>
      <?php endif;?>
<?php ob_start();?>
      <?php if(!empty($comp)):?>
      <div class="s-sec">
        <div class="s-lbl"><?=$stt('competences','Compétences')?></div>
        <div class="sk-pills"><?php foreach($comp as $c):?><span class="sk-pill"><?=htmlspecialchars($c['nom']??'')?></span><?php endforeach;?></div>
      </div>
      <?php endif;?>
<?php $blk['competences']=cvSec('competences',ob_get_clean());?>
<?php ob_start();?>
      <?php if(!empty($proj)):?>
      <div class="s-sec">
        <div class="s-lbl"><?=$stt('logiciels','Logiciels')?></div>
        <div class="sk-pills"><?php foreach($proj as $p):?><span class="sk-pill"><?=htmlspecialchars($p['nom']??'')?></span><?php endforeach;?></div>
      </div>
      <?php endif;?>
<?php $blk['logiciels']=cvSec('logiciels',ob_get_clean());?>
<?php ob_start();?>
      <?php if(!empty($lang)):?>
      <div class="s-sec">
        <div class="s-lbl"><?=$stt('langues','Langues')?></div>
        <?php foreach($lang as $l):?><div class="lg-it"><div class="lg-dot"></div><span class="lg-nm"><?=htmlspecialchars($l['langue']??'')?></span><span class="lg-lv"><?=$lvlLang[$l['niveau']??'']??htmlspecialchars($l['niveau']??'')?></span></div><?php endforeach;?>
      </div>
      <?php endif;?>
<?php $blk['langues']=cvSec('langues',ob_get_clean());?>
<?php ob_start();?>
      <?php if(!empty($int_)):?>
      <div class="s-sec">
        <div class="s-lbl"><?=$stt('interets','Centres d\'intérêt')?></div>
        <?php foreach($int_ as $i):?><div class="int-it"><div class="int-dot"></div><?=htmlspecialchars(is_array($i)?($i['interet']??''):$i)?></div><?php endforeach;?>
      </div>
      <?php endif;?>
<?php $blk['interets']=cvSec('interets',ob_get_clean());?>
<?php ob_start();?>
      <?php if(!empty($ref)):?>
      <div class="s-sec">
        <div class="s-lbl"><?=$stt('references','Références')?></div>
        <?php foreach($ref as $r):?><div class="info-it" style="margin-top:6px"><div class="info-lb"><?=htmlspecialchars($r['nom']??'')?></div><div><?=htmlspecialchars($r['poste']??'')?><?=!empty($r['entreprise'])?', '.htmlspecialchars($r['entreprise']):''?></div><?php foreach(['telephone','email'] as $__c)if(!empty($r[$__c])):?><div style="overflow-wrap:anywhere"><?=htmlspecialchars($r[$__c])?></div><?php endif;?></div><?php endforeach;?>
      </div>
      <?php endif;?>
<?php $blk['references']=cvSec('references',ob_get_clean());?>
<?php foreach(cvSectionsOfColumn($cfg,'side',["competences", "logiciels", "langues", "interets", "references"]) as $__k){echo $blk[$__k]??cvExtra($__k);}?>
    </aside>
    <!-- MAIN -->
    <main class="mn">
<?php ob_start();?>
      <?php if(!empty($exp)):?>
      <section>
        <div class="sec-title"><svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2"/></svg><?=$stt('experiences','Expériences professionnelles')?></div>
        <?php foreach($exp as $i=>$e):?>
        <div class="tl-it">
          <div class="tl-dw"><div class="tl-dot"></div><?php if($i<count($exp)-1):?><div class="tl-line"></div><?php endif;?></div>
          <div class="tl-body">
            <div class="tl-hdr"><span class="tl-ttl"><?=htmlspecialchars($e['entreprise']??'')?><?php $eLoc=array_filter([$e['ville']??'',$e['pays']??'']); if($eLoc):?><span class="tl-loc"> · <?=htmlspecialchars(implode(', ',$eLoc))?></span><?php endif;?></span><span class="tl-date"><?=htmlspecialchars(cvDate($e['date_debut']??''))?><?php if(!empty($e['en_cours'])):echo ' — PRÉSENT';elseif(!empty($e['date_fin'])):echo (empty($e['date_debut'])?'':' — ').htmlspecialchars(cvDate($e['date_fin']));endif;?></span></div>
            <div class="tl-sub"><?=htmlspecialchars($e['poste']??'')?></div>
            <?php if(!empty($e['description'])):?><div class="tl-desc"><?=cvRich($e['description'])?></div><?php endif;?>
          </div>
        </div>
        <?php endforeach;?>
      </section>
      <?php endif;?>
<?php $blk['experiences']=cvSec('experiences',ob_get_clean());?>
<?php ob_start();?>
      <?php if(!empty($form)):?>
      <section>
        <div class="sec-title"><svg viewBox="0 0 24 24"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg><?=$stt('formations','Formation')?></div>
        <?php foreach($form as $f):
          $fFin=$f['annee_fin']??'';
          if(empty($fFin)&&!empty($f['en_cours'])){$fFin=cvT('En cours');}
        ?>
        <div class="edu-it">
          <div><div class="edu-dot"></div></div>
          <div class="edu-body">
            <div class="edu-hdr">
              <div class="edu-deg"><?=htmlspecialchars($f['diplome']??'')?><?=!empty($f['filiere'])?(' ('.htmlspecialchars($f['filiere']).')'):''?></div>
              <?php if(!empty($f['annee_debut'])||!empty($fFin)):?><div class="edu-yr"><?=htmlspecialchars(cvDate($f['annee_debut']??''))?><?=!empty($fFin)?(empty($f['annee_debut'])?'':'–').htmlspecialchars(cvDate($fFin)):''?></div><?php endif;?>
            </div>
            <div class="edu-spec"><?=htmlspecialchars($f['etablissement']??'')?><?php $fLoc=array_filter([$f['ville']??'',$f['pays']??'']); if($fLoc):?>, <?=htmlspecialchars(implode(', ',$fLoc))?><?php endif;?></div>
            <?php if(!empty($f['description'])):?><div class="tl-desc"><?=cvRich($f['description'])?></div><?php endif;?>
          </div>
        </div>
        <?php endforeach;?>
      </section>
      <?php endif;?>
<?php $blk['formations']=cvSec('formations',ob_get_clean());?>
<?php ob_start();?>
      <?php if(!empty($cert)):?>
      <section>
        <div class="sec-title"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg><?=$stt('certifications','Certification')?></div>
        <div class="comp-list">
          <?php foreach($cert as $c):?>
          <div class="comp-it-wrap">
            <div class="comp-it"><div class="comp-dot"></div><span><?=htmlspecialchars($c['nom']??'')?><?=!empty($c['organisme'])?(' — '.htmlspecialchars($c['organisme'])):''?></span><?php if(!empty($c['date'])):?><span class="comp-dt"><?=htmlspecialchars(cvDate($c['date']))?></span><?php endif;?></div>
            <?php if(!empty($c['url'])):?><div class="comp-url"><a href="<?=htmlspecialchars($c['url'])?>" target="_blank" rel="noopener noreferrer"><?=htmlspecialchars($c['url'])?></a></div><?php endif;?>
          </div>
          <?php endforeach;?>
        </div>
      </section>
      <?php endif;?>
<?php $blk['certifications']=cvSec('certifications',ob_get_clean());?>
<?php foreach(cvSectionsOfColumn($cfg,'main',["experiences", "formations", "certifications"]) as $__k){echo $blk[$__k]??cvExtra($__k);}?>
    </main>
  </div>
</div>
</body>
</html>
