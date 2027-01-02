<?php
// cvclassique.php — Classique Prestige · ATS/ERP premium
if (!isset($cv)||empty($cv)){echo '<p style="color:red;text-align:center;padding:40px">Aucun CV fourni.</p>';return;}
cvBegin($cv);
if(!function_exists('cvLoadSectionConfig')){$__h=__DIR__.'/../../../config/cv_custom.php';if(is_file($__h))require_once $__h;}
function cc_f($cv,$k){return htmlspecialchars($cv[$k]??'',ENT_QUOTES,'UTF-8');}
function cc_a($cv,$k){$v=$cv[$k]??[];return is_array($v)?$v:(json_decode($v,true)??[]);}
function cc_d($d){return cvBirthDate($d);}
function cc_sm($v){return['celibataire'=>cvT('Célibataire'),'celibataire_sans_enfant'=>cvT('Célibataire sans enfant'),'celibataire_avec_enfant'=>cvT('Célibataire avec enfant'),'marie'=>cvT('Marié(e)'),'divorce'=>cvT('Divorcé(e)'),'veuf'=>cvT('Veuf/Veuve'),'concubinage'=>cvT('En concubinage'),'pacse'=>cvT('Pacsé(e)')][$v]??(is_string($v)?$v:'');}
function cc_gn($v){return['homme'=>cvT('Homme'),'femme'=>cvT('Femme'),'autre'=>cvT('Autre')][$v]??'';}
function cc_url($u){$u=trim($u);if($u==='')return'';return htmlspecialchars(preg_match('#^https?://#i',$u)?$u:'https://'.$u,ENT_QUOTES,'UTF-8',false);}
$prenom=cc_f($cv,'prenom');$nom=cc_f($cv,'nom');$titre=cc_f($cv,'titre_poste');
$email=cc_f($cv,'email');$tel=cc_f($cv,'telephone');$wa=cc_f($cv,'whatsapp');
$loc=cc_f($cv,'localisation');$nat=cc_f($cv,'nationalite');
$ddn=cc_d($cv['date_naissance']??'');$lieu=cc_f($cv,'lieu_naissance');
$genre=cc_gn(cc_f($cv,'genre'));$sm=cc_sm(cc_f($cv,'situation_matrimoniale'));
$linkedin=cc_f($cv,'linkedin');$github=cc_f($cv,'github');
$porturl=cc_f($cv,'portfolio_url');$siteweb=cc_f($cv,'site_web');
$profil=cvRich($cv['profil_resume']??'');$objectif=cvRich($cv['objectif_professionnel']??'');
$photo=cvPhoto($cv);
$init=strtoupper(mb_substr($nom,0,1).mb_substr($prenom,0,1));
$comp=cc_a($cv,'competences');$lang=cc_a($cv,'langues');$form=cc_a($cv,'formations');
$exp=cc_a($cv,'experiences');$proj=cc_a($cv,'projets');$cert=cc_a($cv,'certifications');
$int_=cc_a($cv,'centres_interet');$ref=cc_a($cv,'references_pro');
$cfg=function_exists('cvLoadSectionConfig')?cvLoadSectionConfig($cv):['titles'=>[],'order'=>[]];
$stt=function($k,$d) use($cfg){return isset($cfg['titles'][$k])?'<span style="text-transform:none">'.htmlspecialchars($cfg['titles'][$k],ENT_QUOTES,'UTF-8').'</span>':htmlspecialchars(cvT($d),ENT_QUOTES,'UTF-8');};
$lvlPct=['1'=>20,'2'=>40,'3'=>60,'4'=>80,'5'=>100];
$lvlLang=['debutant'=>'A1-A2','intermediaire'=>'B1-B2','avance'=>'C1-C2','bilingue'=>cvT('Bilingue'),'natif'=>cvT('Langue maternelle')];
?>
<!DOCTYPE html>
<html lang="<?=cvLang()?>">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=$nom?> <?=$prenom?></title>
<style>
@import url('/css/polices.css?v=1');
:root{--ac:var(--cv-accent,#1a3a6c);--ac2:var(--cv-accent-l25,#2563eb);--ink:var(--cv-ink,#1a202c);--mu:var(--cv-ink-l35,#4a5568);--bd:#d1d5db;--lt:var(--cv-accent-l94,#eff6ff);--wh:var(--cv-paper,#fff)}
*{box-sizing:border-box;margin:0;padding:0}
body{overflow-wrap:break-word}.cv>*{min-width:0}
body{font-family:var(--cv-font,'Source Sans 3',sans-serif);background:var(--cv-paper-d04,#f0f4f8);color:var(--ink);font-size:calc(15.5px*var(--cv-fs,1));line-height:calc(1.7*var(--cv-lh,1));font-weight:500}
.page{max-width:920px;margin:0 auto;background:var(--wh);min-height:100vh;display:flex;flex-direction:column}
/* HEADER */
/* align-items:flex-start => le haut de la photo est toujours aligné avec le
   haut du titre de poste (même ligne), la photo ne dépasse jamais le titre.
   padding-right réduit => la photo reste très proche du bord droit (sans y
   être collée) afin de laisser un maximum de largeur au bloc texte, ce qui
   limite le retour à la ligne des informations de contact. */
.hd{background:var(--ac);color:#fff;padding:calc(32px*var(--cv-gm,1)) calc(20px*var(--cv-gm,1)) calc(28px*var(--cv-gm,1)) calc(48px*var(--cv-gm,1));display:flex;align-items:flex-start;gap:18px}
.hd-av{flex-shrink:0;display:block}
.hd-av img{display:block;height:225px;width:auto;max-width:240px;object-fit:contain;object-position:top center;border-radius:12px;border:4px solid rgba(255,255,255,.35);background:rgba(255,255,255,.08);box-shadow:0 4px 14px rgba(0,0,0,.18);image-rendering:-webkit-optimize-contrast;image-rendering:high-quality}
.hd-av-i{height:200px;width:200px;border-radius:50%;background:rgba(255,255,255,.12);border:3px solid rgba(255,255,255,.25);display:flex;align-items:center;justify-content:center;font-size:calc(4.4rem*var(--cv-fs,1));font-weight:700;color:#fff;flex-shrink:0}
.hd-info{flex:1;min-width:0;display:flex;flex-direction:column;justify-content:flex-start}
.hd-tit{font-family:var(--cv-font,'Merriweather',serif);font-size:calc(2rem*var(--cv-fs,1));font-weight:700;color:#fff;line-height:calc(1.15*var(--cv-lh,1));margin-bottom:6px}
.hd-name{font-size:calc(.85rem*var(--cv-fs,1));color:rgba(255,255,255,.78);font-weight:500;margin-bottom:14px;letter-spacing:.04em;}
.hd-contacts{display:flex;flex-wrap:wrap;gap:6px 20px}
.hd-c{font-size:calc(.85rem*var(--cv-fs,1));color:rgba(255,255,255,.7);display:flex;align-items:center;gap:5px}
.hd-c svg{width:11px;height:11px;stroke:rgba(255,255,255,.6);fill:none;stroke-width:2;flex-shrink:0}
/* CIVIL STRIP */
.civil-strip{background:var(--lt);border-bottom:1px solid var(--bd);padding:calc(10px*var(--cv-gm,1)) calc(48px*var(--cv-gm,1));display:flex;flex-wrap:wrap;gap:4px 28px}
.civil-item{font-size:calc(.88rem*var(--cv-fs,1));color:var(--mu);display:flex;align-items:center;gap:5px}
.civil-item strong{color:var(--ink);font-weight:600}
/* BODY */
.body{display:grid;grid-template-columns:1fr 270px;gap:0;flex:1}
.main-col{padding:calc(32px*var(--cv-gm,1)) calc(36px*var(--cv-gm,1)) calc(32px*var(--cv-gm,1)) calc(48px*var(--cv-gm,1));border-right:1px solid var(--bd)}
.side-col{padding:calc(28px*var(--cv-gm,1)) calc(28px*var(--cv-gm,1)) calc(28px*var(--cv-gm,1)) calc(24px*var(--cv-gm,1))}
/* Section titles */
.sec-t{font-family:var(--cv-font,'Merriweather',serif);font-size:calc(1.12rem*var(--cv-fs,1));font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:var(--ac);border-bottom:2px solid var(--ac2);padding-bottom:5px;margin-bottom:calc(16px*var(--cv-gs,1));margin-top:calc(28px*var(--cv-gs,1));display:flex;align-items:center;gap:8px}
.sec-t:first-child,.sec-t.first{margin-top:0}
.sec-t svg{width:13px;height:13px;stroke:var(--ac);fill:none;stroke-width:2}
/* Timeline */
.tl{margin-bottom:calc(18px*var(--cv-gp,1));padding-left:18px;border-left:2px solid var(--cv-accent-l88,#dbeafe);position:relative}
.tl::before{content:'';position:absolute;left:-5px;top:5px;width:8px;height:8px;border-radius:50%;background:var(--ac2);border:2px solid var(--wh);box-shadow:0 0 0 2px var(--cv-accent-l88,#dbeafe)}
.tl-head{display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:4px 10px;margin-bottom:2px}
.tl-ttl{font-size:calc(1.04rem*var(--cv-fs,1));font-weight:700;color:var(--ink);flex:1 1 auto;min-width:0;word-break:break-word;line-height:calc(1.35*var(--cv-lh,1))}
.tl-date{font-size:calc(.85rem*var(--cv-fs,1));color:var(--ac2);font-weight:600;background:var(--lt);padding:2px 8px;border-radius:50px;white-space:nowrap;flex-shrink:0;margin-left:auto}
.tl-sub{font-size:calc(.92rem*var(--cv-fs,1));color:var(--mu);margin-bottom:3px;font-weight:500;font-style:italic}
.tl-loc{font-style:normal;opacity:.7;font-weight:400}
.tl-desc{font-size:calc(.9rem*var(--cv-fs,1));color:var(--mu);line-height:calc(1.6*var(--cv-lh,1));margin-top:calc(4px*var(--cv-gp,1))}
/* Side — skills */
.s-sec-t{font-size:calc(1rem*var(--cv-fs,1));font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:var(--ac);margin:calc(24px*var(--cv-gs,1)) 0 calc(10px*var(--cv-gs,1));border-bottom:1px solid var(--bd);padding-bottom:5px}
.s-sec-t:first-child{margin-top:0}
.sk-pills{display:flex;flex-direction:column;gap:6px}
.sk-pill{font-size:calc(.9rem*var(--cv-fs,1));color:var(--ink);font-weight:600;line-height:calc(1.5*var(--cv-lh,1))}
.lg-item{display:flex;justify-content:space-between;align-items:center;margin-bottom:calc(8px*var(--cv-gp,1));font-size:calc(.9rem*var(--cv-fs,1))}
.lg-nm{color:var(--ink);font-weight:600}
.lg-lvl{font-size:calc(.8rem*var(--cv-fs,1));color:var(--mu);background:#f1f5f9;padding:2px 8px;border-radius:50px}
.tag-cloud{display:flex;flex-wrap:wrap;gap:5px}
.tag{background:var(--lt);color:var(--ac);border:1px solid var(--cv-accent-l75,#bfdbfe);font-size:calc(.9rem*var(--cv-fs,1));font-weight:500;padding:3px 9px;border-radius:50px}
/* Projets */
.proj{padding:10px 12px;border:1px solid var(--bd);border-radius:7px;margin-bottom:calc(9px*var(--cv-gp,1))}
.proj-nm{font-size:calc(.95rem*var(--cv-fs,1));font-weight:700;color:var(--ink);margin-bottom:3px}
.proj-ds{font-size:calc(.88rem*var(--cv-fs,1));color:var(--mu);line-height:calc(1.5*var(--cv-lh,1));margin-bottom:6px}
.proj-ts{display:flex;flex-wrap:wrap;gap:3px}
.proj-t{font-size:calc(.7rem*var(--cv-fs,1));background:var(--lt);color:var(--ac2);padding:2px 7px;border-radius:50px;border:1px solid var(--cv-accent-l75,#bfdbfe)}
/* Refs */
.ref{border:1px solid var(--bd);border-radius:8px;padding:12px;margin-bottom:calc(10px*var(--cv-gp,1));background:#fafbff}
.ref-nm{font-size:calc(.93rem*var(--cv-fs,1));font-weight:700;color:var(--ink)}
.ref-ps{font-size:calc(.85rem*var(--cv-fs,1));color:var(--ac2);margin-bottom:5px;font-weight:600}
.ref-ct{font-size:calc(.85rem*var(--cv-fs,1));color:var(--mu);margin-top:3px;display:flex;align-items:center;gap:4px}
.ref-ct svg{width:10px;height:10px;stroke:var(--mu);fill:none;stroke-width:2;flex-shrink:0}
@media print{body{background:#fff}.page{box-shadow:none;max-width:100%}*{-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important}@page{size:A4;margin:8mm}}
@media (max-width:760px){.page{min-width:760px}}

</style>
<?=cvHead($cv,'cvclassique')?>
</head>
<body>
<div class="page">
<header class="hd"<?=cvMark('identite')?>>
  <div class="hd-info">
    <?php if($titre):?><div class="hd-tit"><?=$titre?></div><?php endif;?>
    <div class="hd-name"><?=$nom?> <?=$prenom?></div>
    <div class="hd-contacts">
      <?php if($email):?><span class="hd-c"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg><a href="mailto:<?=$email?>" style="color:inherit;text-decoration:none"><?=$email?></a></span><?php endif;?>
      <?php if($tel):?><span class="hd-c"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2A19.79 19.79 0 013 5.18 2 2 0 015 3h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L9.09 10.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 17.92z"/></svg><a href="tel:<?=preg_replace('/\s+/','',$tel)?>" style="color:inherit;text-decoration:none"><?=$tel?></a></span><?php endif;?>
      <?php if($wa):?><span class="hd-c"><svg viewBox="0 0 24 24" style="fill:currentColor;stroke:none"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.29-1.39a9.9 9.9 0 004.75 1.21h.005c5.46 0 9.91-4.45 9.91-9.91C21.98 6.45 17.53 2 12.04 2zm0 18.02h-.004a8.1 8.1 0 01-4.14-1.13l-.297-.176-3.14.82.84-3.06-.194-.314A8.08 8.08 0 013.9 11.91c0-4.48 3.65-8.13 8.14-8.13 4.48 0 8.13 3.65 8.13 8.13 0 4.49-3.65 8.11-8.13 8.11z"/><path d="M16.4 14.15c-.24-.12-1.4-.69-1.62-.77-.22-.08-.38-.12-.54.12-.16.24-.62.77-.76.93-.14.16-.28.18-.52.06-.24-.12-1.02-.38-1.94-1.2-.72-.64-1.2-1.43-1.34-1.67-.14-.24-.015-.37.105-.49.108-.108.24-.28.36-.42.12-.14.16-.24.24-.4.08-.16.04-.3-.02-.42-.06-.12-.54-1.3-.74-1.78-.195-.465-.393-.402-.54-.41-.14-.007-.3-.008-.46-.008-.16 0-.42.06-.64.3-.22.24-.84.82-.84 2 0 1.18.86 2.32.98 2.48.12.16 1.7 2.6 4.12 3.64.576.25 1.025.4 1.375.51.578.184 1.104.158 1.52.096.464-.07 1.428-.583 1.63-1.146.2-.563.2-1.045.14-1.146-.06-.1-.22-.16-.46-.28z"/></svg><a href="https://wa.me/<?=preg_replace('/[^0-9]+/','',$wa)?>" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none"><?=$wa?></a></span><?php endif;?>
      <?php if($loc):?><span class="hd-c"><svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg><?=$loc?></span><?php endif;?>
      <?php if($linkedin):?><span class="hd-c"><svg viewBox="0 0 24 24"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-4 0v7H8V9h4v1.5a4 4 0 014-1.5z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg><a href="<?=cc_url($linkedin)?>" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none"><?=$linkedin?></a></span><?php endif;?>
      <?php if($github):?><span class="hd-c"><svg viewBox="0 0 24 24"><path d="M9 19c-4.3 1.4-4.3-2.5-6-3m12 5v-3.5c0-1 .1-1.4-.5-2 2.8-.3 5.5-1.4 5.5-6a4.6 4.6 0 00-1.3-3.2 4.2 4.2 0 00-.1-3.2s-1.1-.3-3.5 1.3a12.3 12.3 0 00-6.2 0C6.5 1.6 5.4 1.9 5.4 1.9a4.2 4.2 0 00-.1 3.2A4.6 4.6 0 004 8.3c0 4.6 2.7 5.7 5.5 6-.6.6-.6 1.2-.5 2V19"/></svg><a href="<?=cc_url($github)?>" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none"><?=$github?></a></span><?php endif;?>
      <?php if($siteweb):?><span class="hd-c"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg><a href="<?=cc_url($siteweb)?>" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none"><?=$siteweb?></a></span><?php endif;?>
      <?php if($porturl):?><span class="hd-c"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg><a href="<?=cc_url($porturl)?>" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none"><?=$porturl?></a></span><?php endif;?>
    </div>
  </div>
  <?php if($photo):?><div class="hd-av"><img src="<?=$photo?>" alt="Photo de profil" loading="eager" decoding="sync"></div><?php endif;?>
</header>

<?php if($ddn||$lieu||$nat||$genre||$sm):?>
<div class="civil-strip">
  <?php if($ddn):?><span class="civil-item"><strong><?=cvT('Naissance :')?></strong> <?=$ddn?></span><?php endif;?>
  <?php if($lieu):?><span class="civil-item"><strong><?=cvT('Lieu :')?></strong> <?=$lieu?></span><?php endif;?>
  <?php if($nat):?><span class="civil-item"><strong><?=cvT('Nationalité :')?></strong> <?=$nat?></span><?php endif;?>
  <?php if($genre):?><span class="civil-item"><strong><?=cvT('Genre :')?></strong> <?=$genre?></span><?php endif;?>
  <?php if($sm):?><span class="civil-item"><strong><?=cvT('Situation familiale :')?></strong> <?=$sm?></span><?php endif;?>
</div>
<?php endif;?>

<div class="body">
<?php $blk=[];?>
<?php ob_start();?>
  <?php if($profil||$objectif):?>
  <div class="sec-t"><svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg><?=$stt('profil','Profil professionnel')?></div>
  <div style="font-size:calc(.95rem*var(--cv-fs,1));color:#4a5568;line-height:calc(1.7*var(--cv-lh,1));background:#f8faff;border-left:3px solid var(--ac2);padding:10px 14px;border-radius:0 6px 6px 0"><?=$profil?:$objectif?></div>
  <?php if($profil&&$objectif):?>
  <div style="font-size:calc(.95rem*var(--cv-fs,1));color:#4a5568;line-height:calc(1.7*var(--cv-lh,1));background:#f8faff;border-left:3px solid var(--ac2);padding:10px 14px;border-radius:0 6px 6px 0;margin-top:8px"><?=$objectif?></div>
  <?php endif;?>
  <?php endif;?>
<?php $blk['profil']=cvSec('profil',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($exp)):?>
  <div class="sec-t"><svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2"/></svg><?=$stt('experiences','Expériences professionnelles')?></div>
  <?php foreach($exp as $e):?>
  <div class="tl">
    <div class="tl-head"><span class="tl-ttl"><?=htmlspecialchars($e['poste']??'')?></span><span class="tl-date"><?=htmlspecialchars(cvDate($e['date_debut']??''))?><?php if(!empty($e['en_cours'])):echo ' — '.cvT('Présent');elseif(!empty($e['date_fin'])):echo (empty($e['date_debut'])?'':' — ').htmlspecialchars(cvDate($e['date_fin']));endif;?></span></div>
    <div class="tl-sub"><?=htmlspecialchars($e['entreprise']??'')?><?php $eLoc=array_filter([$e['ville']??'',$e['pays']??'']); if($eLoc):?><span class="tl-loc"> · <?=htmlspecialchars(implode(', ',$eLoc))?></span><?php endif;?></div>
    <?php if(!empty($e['description'])):?><div class="tl-desc"><?=cvRich($e['description'])?></div><?php endif;?>
  </div>
  <?php endforeach;?>
  <?php endif;?>
<?php $blk['experiences']=cvSec('experiences',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($form)):?>
  <div class="sec-t"><svg viewBox="0 0 24 24"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg><?=$stt('formations','Formations académiques')?></div>
  <?php foreach($form as $f):?>
  <div class="tl">
    <div class="tl-head"><span class="tl-ttl"><?=htmlspecialchars($f['diplome']??'')?></span><span class="tl-date"><?=htmlspecialchars(cvDate($f['annee_debut']??''))?><?=!empty($f['annee_fin'])?(empty($f['annee_debut'])?'':'–').htmlspecialchars(cvDate($f['annee_fin'])):''?></span></div>
    <div class="tl-sub"><?=htmlspecialchars($f['etablissement']??'')?><?php $fLoc=array_filter([$f['ville']??'',$f['pays']??'']); if($fLoc):?>, <?=htmlspecialchars(implode(', ',$fLoc))?><?php endif;?></div>
    <?php if(!empty($f['description'])):?><div class="tl-desc"><?=cvRich($f['description'])?></div><?php endif;?>
  </div>
  <?php endforeach;?>
  <?php endif;?>
<?php $blk['formations']=cvSec('formations',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($cert)):?>
  <div class="sec-t"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg><?=$stt('certifications','Certifications')?></div>
  <?php foreach($cert as $c):?>
  <div class="tl">
    <div class="tl-head"><span class="tl-ttl"><?=htmlspecialchars($c['nom']??'')?></span><?php if(!empty($c['date'])):?><span class="tl-date"><?=htmlspecialchars(cvDate($c['date']))?></span><?php endif;?></div>
    <?php if(!empty($c['organisme'])):?><div class="tl-sub"><?=htmlspecialchars($c['organisme'])?></div><?php endif;?>
    <?php if(!empty($c['url'])):?><div class="tl-desc"><a href="<?=cc_url($c['url'])?>" target="_blank" rel="noopener noreferrer" style="color:var(--ac2);text-decoration:none;word-break:break-all"><?=htmlspecialchars($c['url'])?></a></div><?php endif;?>
  </div>
  <?php endforeach;?>
  <?php endif;?>
<?php $blk['certifications']=cvSec('certifications',ob_get_clean());?>
<div class="main-col">
<?php foreach(function_exists('cvSectionsOfColumn')?cvSectionsOfColumn($cfg,'main'):['profil','experiences','formations','certifications'] as $__k){echo $blk[$__k]??cvExtra($__k);}?>
</div>

<?php ob_start();?>
  <?php if(!empty($comp)):?>
  <div class="s-sec-t"><?=$stt('competences','Compétences')?></div>
  <div class="sk-pills"><?php foreach($comp as $c):?><span class="sk-pill"><?=htmlspecialchars($c['nom']??'')?></span><?php endforeach;?></div>
  <?php endif;?>
<?php $blk['competences']=cvSec('competences',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($proj)):?>
  <div class="s-sec-t"><?=$stt('logiciels','Logiciels')?></div>
  <div class="sk-pills"><?php foreach($proj as $p):?><span class="sk-pill"><?=htmlspecialchars($p['nom']??'')?></span><?php endforeach;?></div>
  <?php endif;?>
<?php $blk['logiciels']=cvSec('logiciels',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($lang)):?>
  <div class="s-sec-t"><?=$stt('langues','Langues')?></div>
  <?php foreach($lang as $l):?><div class="lg-item"><span class="lg-nm"><?=htmlspecialchars($l['langue']??'')?></span><span class="lg-lvl"><?=$lvlLang[$l['niveau']??'']??htmlspecialchars($l['niveau']??'')?></span></div><?php endforeach;?>
  <?php endif;?>
<?php $blk['langues']=cvSec('langues',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($int_)):?>
  <div class="s-sec-t"><?=$stt('interets','Centres d\'intérêt')?></div>
  <div class="tag-cloud"><?php foreach($int_ as $i):?><span class="tag"><?=htmlspecialchars(is_array($i)?($i['interet']??''):$i)?></span><?php endforeach;?></div>
  <?php endif;?>
<?php $blk['interets']=cvSec('interets',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($ref)):?>
  <div class="s-sec-t"><?=$stt('references','Références professionnelles')?></div>
  <?php foreach($ref as $r):?><div class="ref" style="margin-bottom:9px"><div class="ref-nm"><?=htmlspecialchars($r['nom']??'')?></div><div class="ref-ps"><?=htmlspecialchars($r['poste']??'')?><?=!empty($r['entreprise'])?', '.htmlspecialchars($r['entreprise']):''?></div><?php if(!empty($r['telephone'])):?><div class="ref-ct"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2A19.79 19.79 0 013 5.18 2 2 0 015 3h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L9.09 10.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 17.92z"/></svg><?=htmlspecialchars($r['telephone'])?></div><?php endif;?><?php if(!empty($r['email'])):?><div class="ref-ct"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg><?=htmlspecialchars($r['email'])?></div><?php endif;?></div><?php endforeach;?>
  <?php endif;?>
<?php $blk['references']=cvSec('references',ob_get_clean());?>
<div class="side-col">
<?php foreach(function_exists('cvSectionsOfColumn')?cvSectionsOfColumn($cfg,'side'):['competences','logiciels','langues','interets','references'] as $__k){echo $blk[$__k]??cvExtra($__k);}?>
</div>
</div>
</div>
</body>
</html>
