<?php
// cvgreen.php — v4 : design "Éditorial crème" — header centré monogramme + nom serif, 2 colonnes (Résumé/Contact/Formation/Références à gauche, Expérience/Compétences à droite), accent terracotta.
if (!isset($cv)||empty($cv)){echo '<p style="color:red;text-align:center;padding:40px">Aucun CV fourni.</p>';return;}
cvBegin($cv);
function tgreen_f($cv,$k){return htmlspecialchars($cv[$k]??'',ENT_QUOTES,'UTF-8');}
function tgreen_url($u){$u=trim($u);if($u==='')return'';return preg_match('#^https?://#i',$u)?$u:'https://'.$u;}
function tgreen_a($cv,$k){$v=$cv[$k]??[];return is_array($v)?$v:(json_decode($v,true)??[]);}
function tgreen_d($d){return cvBirthDate($d);}
function tgreen_sm($v){return['celibataire'=>cvT('Célibataire'),'celibataire_sans_enfant'=>cvT('Célibataire sans enfant'),'celibataire_avec_enfant'=>cvT('Célibataire avec enfant'),'marie'=>cvT('Marié(e)'),'divorce'=>cvT('Divorcé(e)'),'veuf'=>cvT('Veuf/Veuve'),'concubinage'=>cvT('En concubinage'),'pacse'=>cvT('Pacsé(e)')][$v]??(is_string($v)?$v:'');}
function tgreen_gn($v){return['homme'=>cvT('Homme'),'femme'=>cvT('Femme'),'autre'=>cvT('Autre')][$v]??'';}
$prenom=tgreen_f($cv,'prenom');$nom=tgreen_f($cv,'nom');$titre=tgreen_f($cv,'titre_poste');
$email=tgreen_f($cv,'email');$tel=tgreen_f($cv,'telephone');$wa=tgreen_f($cv,'whatsapp');
$loc=tgreen_f($cv,'localisation');$nat=tgreen_f($cv,'nationalite');
$ddn=tgreen_d($cv['date_naissance']??'');$lieu=tgreen_f($cv,'lieu_naissance');
$genre=tgreen_gn(tgreen_f($cv,'genre'));$sm=tgreen_sm(tgreen_f($cv,'situation_matrimoniale'));
$linkedin=tgreen_f($cv,'linkedin');$github=tgreen_f($cv,'github');
$porturl=tgreen_f($cv,'portfolio_url');$siteweb=tgreen_f($cv,'site_web');
$profil=cvRich($cv['profil_resume']??'');
$objectif=cvRich($cv['objectif_professionnel']??'');
$photo=cvPhoto($cv);
$init=strtoupper(mb_substr($nom,0,1).mb_substr($prenom,0,1));
$comp=tgreen_a($cv,'competences');$lang=tgreen_a($cv,'langues');$form=tgreen_a($cv,'formations');
$exp=tgreen_a($cv,'experiences');$proj=tgreen_a($cv,'projets');$cert=tgreen_a($cv,'certifications');
$int_=tgreen_a($cv,'centres_interet');$ref=tgreen_a($cv,'references_pro');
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
@import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600&family=Lato:wght@400;500;600;700&display=swap');

:root{
  --ink:var(--cv-ink,#201d19);
  --mu:var(--cv-ink-l35,#4c473f);
  --mu-soft:var(--cv-ink-l55,#6e6a61);
  --accent:var(--cv-accent,#a6693c);
  --accent-dk:var(--cv-accent-d20,#8a5530);
  --line:#ded6c7;
  --paper:var(--cv-paper,#faf7f1);
  --mono:var(--cv-accent-l88,#efe8db);
}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:var(--cv-font,'Lato',sans-serif);background:var(--cv-paper-d08,#e9e4da);color:var(--ink);font-size:calc(15.5px*var(--cv-fs,1));line-height:calc(1.7*var(--cv-lh,1));font-weight:500}

.cv{max-width:920px;margin:0 auto;background:var(--paper);box-shadow:0 12px 60px rgba(0,0,0,.14);padding:calc(44px*var(--cv-gm,1)) calc(50px*var(--cv-gm,1)) calc(46px*var(--cv-gm,1))}

/* ══════════ HEADER ══════════ */
.hd{position:relative;text-align:center;padding-bottom:16px;margin-bottom:18px;border-bottom:2px solid var(--line)}
.hd-mono{font-family:var(--cv-font,'Playfair Display',serif);font-style:italic;font-weight:500;font-size:calc(4.6rem*var(--cv-fs,1));color:var(--mono);position:absolute;top:-18px;left:50%;transform:translateX(-50%);line-height:calc(1*var(--cv-lh,1));z-index:0;user-select:none;pointer-events:none}
.hd-name{position:relative;z-index:1;font-family:var(--cv-font,'Playfair Display',serif);font-weight:600;font-size:calc(2.6rem*var(--cv-fs,1));letter-spacing:.14em;color:var(--accent);text-transform:uppercase;padding-top:18px}
.hd-title{position:relative;z-index:1;font-family:var(--cv-font,'Lato',sans-serif);font-weight:600;font-size:calc(1.15rem*var(--cv-fs,1));color:var(--mu);letter-spacing:.03em;margin-top:9px}

/* Variante avec photo : photo à gauche, dimensions identiques au modèle Classique */
.hd-row{display:flex;align-items:flex-start;gap:26px;text-align:left}
.hd-av{flex-shrink:0;display:block}
.hd-av img{display:block;height:225px;width:auto;max-width:240px;object-fit:contain;object-position:top center;border-radius:12px;border:4px solid var(--accent);background:var(--mono);box-shadow:0 4px 14px rgba(0,0,0,.18);image-rendering:-webkit-optimize-contrast;image-rendering:high-quality}
.hd-txt{flex:1;min-width:0;padding-top:6px}
.hd-row .hd-name{padding-top:0;text-align:left}
.hd-row .hd-title{text-align:left}

/* Profil professionnel : pleine largeur, au-dessus des deux colonnes */
.sec-full{margin-bottom:calc(16px*var(--cv-gs,1));padding-bottom:calc(16px*var(--cv-gs,1));border-bottom:2px solid var(--line)}

/* ══════════ GRID ══════════ */
.bd{display:grid;grid-template-columns:250px 1fr;gap:0 24px}
.col-l,.col-r{display:flex;flex-direction:column}
.col-l{border-right:2px solid var(--line);padding-right:24px}

.sec{margin-bottom:calc(16px*var(--cv-gs,1))}
.sec:last-child{margin-bottom:0}
.sec-ttl{font-family:var(--cv-font,'Playfair Display',serif);font-weight:600;font-size:calc(1.12rem*var(--cv-fs,1));color:var(--accent);letter-spacing:.02em;margin-bottom:10px;padding-bottom:7px;border-bottom:2px solid var(--accent)}

/* Résumé */
.sum-txt{font-size:calc(.95rem*var(--cv-fs,1));color:var(--mu);line-height:calc(1.9*var(--cv-lh,1));text-align:left}

/* Contact */
.ct-row{display:flex;align-items:center;gap:10px;margin-bottom:calc(12px*var(--cv-gp,1));font-size:calc(.92rem*var(--cv-fs,1));color:var(--ink)}
.ct-row:last-child{margin-bottom:0}
.ct-ic{flex-shrink:0;width:17px;height:17px;color:var(--accent)}
.ct-ic svg{width:100%;height:100%;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.ct-v{word-break:break-word;font-weight:600}
.ct-v a{color:inherit;text-decoration:none}

/* Education */
.ed-it{margin-bottom:calc(12px*var(--cv-gp,1))}
.ed-it:last-child{margin-bottom:0}
.ed-it:not(:first-child){border-top:2px solid var(--line);padding-top:10px}
.ed-sch{font-size:calc(.94rem*var(--cv-fs,1));font-weight:700;color:var(--ink);margin-bottom:3px}
.ed-dg{font-size:calc(.9rem*var(--cv-fs,1));color:var(--mu);font-weight:500;margin-bottom:4px}
.ed-dt{font-family:var(--cv-font,'Lato',sans-serif);font-size:calc(.85rem*var(--cv-fs,1));font-weight:700;color:var(--accent-dk);letter-spacing:.02em}

/* References */
.rf-it{margin-bottom:calc(12px*var(--cv-gp,1))}
.rf-it:last-child{margin-bottom:0}
.rf-it:not(:first-child){border-top:2px solid var(--line);padding-top:10px}
.rf-nm{font-size:calc(.93rem*var(--cv-fs,1));font-weight:700;color:var(--ink)}
.rf-ps{font-size:calc(.85rem*var(--cv-fs,1));color:var(--mu);font-weight:500;margin-bottom:5px}
.rf-ln{font-size:calc(.85rem*var(--cv-fs,1));color:var(--mu);font-weight:500;line-height:calc(1.65*var(--cv-lh,1))}
.rf-ln b{color:var(--ink);font-weight:700}

/* Langues (colonne gauche, en bas) */
.lg-row{display:flex;justify-content:space-between;gap:8px;font-size:calc(.9rem*var(--cv-fs,1));font-weight:600;margin-bottom:calc(9px*var(--cv-gp,1));color:var(--ink)}
.lg-row:last-child{margin-bottom:0}
.lg-lv{color:var(--mu);font-weight:600;font-family:var(--cv-font,'Lato',sans-serif)}

/* Expérience */
.ex-it{display:flex;gap:14px;margin-bottom:calc(14px*var(--cv-gp,1))}
.ex-it:last-child{margin-bottom:0}
.ex-it:not(:first-child){border-top:2px solid var(--line);padding-top:12px}
.ex-dot{flex-shrink:0;width:9px;height:9px;border-radius:50%;background:var(--accent);margin-top:9px}
.ex-main{flex:1;min-width:0}
.ex-ttl{font-size:calc(1.04rem*var(--cv-fs,1));font-weight:700;color:var(--ink);margin-bottom:3px}
.ex-co{font-size:calc(.92rem*var(--cv-fs,1));font-weight:700;color:#28374f;margin-bottom:2px}
.ex-dt{font-family:var(--cv-font,'Lato',sans-serif);font-size:calc(.85rem*var(--cv-fs,1));font-weight:700;color:var(--mu);letter-spacing:.02em;margin-bottom:10px}
.ex-list{list-style:none;padding:0;margin:0}
.ex-list li{position:relative;padding-left:16px;font-size:calc(.9rem*var(--cv-fs,1));color:var(--mu);line-height:calc(1.75*var(--cv-lh,1));font-weight:500;margin-bottom:calc(5px*var(--cv-gp,1))}
.ex-list li::before{content:'';position:absolute;left:0;top:.68em;width:5px;height:5px;border-radius:50%;background:var(--accent)}
.ex-list li:last-child{margin-bottom:0}
.ex-rich{font-size:calc(.9rem*var(--cv-fs,1));color:var(--mu);line-height:calc(1.75*var(--cv-lh,1));font-weight:500}
.ex-rich .cv-rich ul,.ex-rich .cv-rich ol{list-style:none;padding:0;margin:0}
.ex-rich .cv-rich li{position:relative;padding-left:16px;margin:0 0 calc(5px*var(--cv-gp,1))}
.ex-rich .cv-rich ul>li::before{content:'';position:absolute;left:0;top:.68em;width:5px;height:5px;border-radius:50%;background:var(--accent)}
.ex-rich .cv-rich ol{counter-reset:exn}.ex-rich .cv-rich ol>li{counter-increment:exn}.ex-rich .cv-rich ol>li::before{content:counter(exn)'.';position:absolute;left:0;color:var(--accent);font-weight:700}
.ex-rich .cv-rich li:last-child{margin-bottom:0}

/* Compétences (colonne droite) */
.sk-list{list-style:none;padding:0;margin:0;column-count:2;column-gap:24px}
.sk-list li{position:relative;padding-left:16px;font-size:calc(.9rem*var(--cv-fs,1));color:var(--ink);font-weight:600;margin-bottom:calc(11px*var(--cv-gp,1));break-inside:avoid}
.sk-list li::before{content:'';position:absolute;left:0;top:.58em;width:5px;height:5px;border-radius:50%;background:var(--accent)}

/* Projets / Certifications (extra, colonne droite) */
.pj-it,.cert-it{margin-bottom:calc(10px*var(--cv-gp,1))}
.pj-it:last-child,.cert-it:last-child{margin-bottom:0}
.pj-it:not(:first-child),.cert-it:not(:first-child){border-top:2px solid var(--line);padding-top:9px}
.pj-nm,.cert-nm{font-size:calc(.95rem*var(--cv-fs,1));font-weight:700;color:var(--ink);margin-bottom:3px}
.pj-ds,.cert-og{font-size:calc(.88rem*var(--cv-fs,1));color:var(--mu);font-weight:500;line-height:calc(1.65*var(--cv-lh,1))}
.cert-dt{font-family:var(--cv-font,'Lato',sans-serif);font-size:calc(.82rem*var(--cv-fs,1));font-weight:700;color:var(--accent-dk);letter-spacing:.02em}

/* Centres d'intérêt (colonne gauche) */
.tag-list{display:flex;flex-direction:column;gap:8px}
.tag-item{font-size:calc(.9rem*var(--cv-fs,1));color:var(--ink);font-weight:500;padding-left:14px;position:relative}
.tag-item::before{content:'';position:absolute;left:0;top:.55em;width:5px;height:5px;background:var(--accent);border-radius:50%}

/* Infos perso */
.inf-row{display:flex;justify-content:space-between;gap:10px;font-size:calc(.88rem*var(--cv-fs,1));margin-bottom:9px}
.inf-row:last-child{margin-bottom:0}
.inf-k{color:var(--mu-soft);font-weight:500}
.inf-v{color:var(--ink);font-weight:700;text-align:right}

@media print{
  body{background:#fff}
  .cv{box-shadow:none;max-width:100%}
  *{-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important}
  @page{size:A4;margin:8mm}
}
@media (max-width:760px){
  .cv{min-width:760px}
}
</style>
<?=cvHead($cv,'cvgreen')?>
</head>
<body>
<div class="cv">

  <!-- ══════════ HEADER ══════════ -->
  <header class="hd"<?=cvMark('identite')?>>
    <?php if($photo):?>
    <div class="hd-row">
      <div class="hd-av"><img src="<?=$photo?>" alt="Photo de profil" loading="eager" decoding="sync"></div>
      <div class="hd-txt">
        <div class="hd-name"><?=$prenom?> <?=$nom?></div>
        <?php if($titre):?><div class="hd-title"><?=$titre?></div><?php endif;?>
      </div>
    </div>
    <?php else:?>
    <div class="hd-mono"><?=$init?></div>
    <div class="hd-name"><?=$prenom?> <?=$nom?></div>
    <?php if($titre):?><div class="hd-title"><?=$titre?></div><?php endif;?>
    <?php endif;?>
  </header>

  <!-- ══════════ PROFIL PROFESSIONNEL (pleine largeur) ══════════ -->
<?php ob_start();?>
  <?php if($profil||$objectif):?>
  <section class="sec sec-full">
    <div class="sec-ttl"><?=$stt('profil','Profil professionnel')?></div>
    <div class="sum-txt"><?=$profil?:$objectif?></div>
    <?php if($profil&&$objectif):?><div class="sum-txt" style="margin-top:8px"><?=$objectif?></div><?php endif;?>
  </section>
  <?php endif;?>
<?php $blk['profil']=cvSec('profil',ob_get_clean());?>
<?php foreach($__k0=cvSectionsOfColumn($cfg,'top',["profil"]) as $__k){echo $blk[$__k]??cvExtra($__k);}?>

  <div class="bd">

    <!-- ══════════ COLONNE GAUCHE ══════════ -->
    <div class="col-l">

      <!-- CONTACT -->
      <?php if($tel||$email||$loc||$wa||$linkedin||$github||$siteweb||$porturl):?>
      <section class="sec">
        <div class="sec-ttl"><?=cvT('Contact')?></div>
        <?php if($tel):?><div class="ct-row"><span class="ct-ic"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2A19.79 19.79 0 013 5.18 2 2 0 015 3h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L9.09 10.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 17.92z"/></svg></span><span class="ct-v"><a href="tel:<?=preg_replace('/\s+/','',$tel)?>" style="color:inherit;text-decoration:none"><?=$tel?></a></span></div><?php endif;?>
        <?php if($email):?><div class="ct-row"><span class="ct-ic"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></span><span class="ct-v"><a href="mailto:<?=$email?>" style="color:inherit;text-decoration:none"><?=$email?></a></span></div><?php endif;?>
        <?php if($loc):?><div class="ct-row"><span class="ct-ic"><svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg></span><span class="ct-v"><?=$loc?></span></div><?php endif;?>
        <?php if($wa):?><div class="ct-row"><span class="ct-ic"><svg viewBox="0 0 24 24" style="fill:currentColor;stroke:none"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.29-1.39a9.9 9.9 0 004.75 1.21h.005c5.46 0 9.91-4.45 9.91-9.91C21.98 6.45 17.53 2 12.04 2zm0 18.02h-.004a8.1 8.1 0 01-4.14-1.13l-.297-.176-3.14.82.84-3.06-.194-.314A8.08 8.08 0 013.9 11.91c0-4.48 3.65-8.13 8.14-8.13 4.48 0 8.13 3.65 8.13 8.13 0 4.49-3.65 8.11-8.13 8.11z"/></svg></span><span class="ct-v"><a href="https://wa.me/<?=preg_replace('/[^0-9]+/','',$wa)?>" target="_blank" rel="noopener noreferrer"><?=$wa?></a></span></div><?php endif;?>
        <?php if($linkedin):?><div class="ct-row"><span class="ct-ic"><svg viewBox="0 0 24 24"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-4 0v7H8V9h4v1.5a4 4 0 014-1.5z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg></span><span class="ct-v"><a href="<?=tgreen_url($linkedin)?>" target="_blank" rel="noopener noreferrer"><?=$linkedin?></a></span></div><?php endif;?>
        <?php if($github):?><div class="ct-row"><span class="ct-ic"><svg viewBox="0 0 24 24"><path d="M9 19c-4.3 1.4-4.3-2.5-6-3m12 5v-3.5c0-1 .1-1.4-.5-2 2.8-.3 5.5-1.4 5.5-6a4.6 4.6 0 00-1.3-3.2 4.2 4.2 0 00-.1-3.2s-1.1-.3-3.5 1.3a12.3 12.3 0 00-6.2 0C6.5 1.6 5.4 1.9 5.4 1.9a4.2 4.2 0 00-.1 3.2A4.6 4.6 0 004 8.3c0 4.6 2.7 5.7 5.5 6-.6.6-.6 1.2-.5 2V19"/></svg></span><span class="ct-v"><a href="<?=tgreen_url($github)?>" target="_blank" rel="noopener noreferrer"><?=$github?></a></span></div><?php endif;?>
        <?php if($siteweb):?><div class="ct-row"><span class="ct-ic"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg></span><span class="ct-v"><a href="<?=tgreen_url($siteweb)?>" target="_blank" rel="noopener noreferrer"><?=$siteweb?></a></span></div><?php endif;?>
        <?php if($porturl):?><div class="ct-row"><span class="ct-ic"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg></span><span class="ct-v"><a href="<?=tgreen_url($porturl)?>" target="_blank" rel="noopener noreferrer"><?=$porturl?></a></span></div><?php endif;?>
      </section>
      <?php endif;?>

      <!-- INFORMATIONS -->
      <?php if($genre||$sm||$lieu||$nat||$ddn):?>
      <section class="sec">
        <div class="sec-ttl"><?=cvT('Informations')?></div>
        <?php if($nat):?><div class="inf-row"><span class="inf-k"><?=cvT('Nationalité')?></span><span class="inf-v"><?=$nat?></span></div><?php endif;?>
        <?php if($ddn):?><div class="inf-row"><span class="inf-k"><?=cvT('Naissance')?></span><span class="inf-v"><?=$ddn?></span></div><?php endif;?>
        <?php if($lieu):?><div class="inf-row"><span class="inf-k"><?=cvT('Lieu de naissance')?></span><span class="inf-v"><?=$lieu?></span></div><?php endif;?>
        <?php if($genre):?><div class="inf-row"><span class="inf-k"><?=cvT('Genre')?></span><span class="inf-v"><?=$genre?></span></div><?php endif;?>
        <?php if($sm):?><div class="inf-row"><span class="inf-k"><?=cvT('Situation')?></span><span class="inf-v"><?=$sm?></span></div><?php endif;?>
      </section>
      <?php endif;?>

      <!-- EDUCATION -->
<?php ob_start();?>
      <?php if(!empty($form)):?>
      <section class="sec">
        <div class="sec-ttl"><?=$stt('formations','Formations académiques')?></div>
        <?php foreach($form as $f):
          $fFin=$f['annee_fin']??'';
          if(empty($fFin)&&!empty($f['en_cours'])){$fFin=date('Y');}
        ?>
        <div class="ed-it">
          <?php if(!empty($f['etablissement'])):?><div class="ed-sch"><?=htmlspecialchars($f['etablissement'])?></div><?php endif;?>
          <div class="ed-dg"><?=htmlspecialchars($f['diplome']??'')?><?=!empty($f['filiere'])?' — '.htmlspecialchars($f['filiere']):''?></div>
          <?php if(!empty($f['annee_debut'])||!empty($fFin)):?><div class="ed-dt"><?=htmlspecialchars(cvDate($f['annee_debut']??''))?><?=!empty($fFin)?' – '.htmlspecialchars($fFin):''?></div><?php endif;?>
        </div>
        <?php endforeach;?>
      </section>
      <?php endif;?>
<?php $blk['formations']=cvSec('formations',ob_get_clean());?>
<?php ob_start();?>
      <?php if(!empty($lang)):?>
      <section class="sec">
        <div class="sec-ttl"><?=$stt('langues','Langues')?></div>
        <?php foreach($lang as $l): $niv=strtolower($l['niveau']??'');?>
        <div class="lg-row"><span><?=htmlspecialchars($l['langue']??'')?></span><span class="lg-lv"><?=$lvlLangCECR[$niv]??htmlspecialchars($l['niveau']??'')?></span></div>
        <?php endforeach;?>
      </section>
      <?php endif;?>
<?php $blk['langues']=cvSec('langues',ob_get_clean());?>
<?php ob_start();?>
      <?php if(!empty($ref)):?>
      <section class="sec">
        <div class="sec-ttl"><?=$stt('references','Références professionnelles')?></div>
        <?php foreach($ref as $r):?>
        <div class="rf-it">
          <div class="rf-nm"><?=htmlspecialchars($r['nom']??'')?></div>
          <?php $rfPs=array_filter([$r['poste']??'',$r['entreprise']??'']);?>
          <?php if($rfPs):?><div class="rf-ps"><?=htmlspecialchars(implode(' · ',$rfPs))?></div><?php endif;?>
          <?php if(!empty($r['telephone'])):?><div class="rf-ln"><b><?=cvT('Tél :')?></b> <?=htmlspecialchars($r['telephone'])?></div><?php endif;?>
          <?php if(!empty($r['email'])):?><div class="rf-ln"><b><?=cvT('Email :')?></b> <?=htmlspecialchars($r['email'])?></div><?php endif;?>
        </div>
        <?php endforeach;?>
      </section>
      <?php endif;?>
<?php $blk['references']=cvSec('references',ob_get_clean());?>
<?php foreach(cvSectionsOfColumn($cfg,'left',["formations", "langues", "references"]) as $__k){echo $blk[$__k]??cvExtra($__k);}?>

    </div>

    <!-- ══════════ COLONNE DROITE ══════════ -->
    <div class="col-r">

      <!-- EXPERIENCE -->
<?php ob_start();?>
      <?php if(!empty($exp)):?>
      <section class="sec">
        <div class="sec-ttl"><?=$stt('experiences','Expériences professionnelles')?></div>
        <?php foreach($exp as $e):
          $exFin=$e['date_fin']??'';
          if(empty($exFin)&&!empty($e['en_cours'])){$exFin=cvT('Présent');}
          $descLines=array_values(array_filter(array_map('trim',explode("\n",$e['description']??''))));
        ?>
        <div class="ex-it">
          <span class="ex-dot"></span>
          <div class="ex-main">
            <div class="ex-ttl"><?=htmlspecialchars($e['poste']??'')?></div>
            <?php if(!empty($e['entreprise'])):?><div class="ex-co"><?=htmlspecialchars($e['entreprise'])?><?php $eLoc=array_filter([$e['ville']??'',$e['pays']??'']); if($eLoc):?> · <?=htmlspecialchars(implode(', ',$eLoc))?><?php endif;?></div><?php endif;?>
            <?php if(!empty($e['date_debut'])||!empty($exFin)):?><div class="ex-dt"><?=htmlspecialchars(cvDate($e['date_debut']??''))?><?=!empty($exFin)?' – '.htmlspecialchars($exFin):''?></div><?php endif;?>
            <?php if(\App\Support\Cv\CvRichText::isHtml($e['description']??'')):?>
            <?php /* texte produit par l'éditeur riche : affiché tel quel (balises assainies), puces du modèle appliquées par .ex-rich */ ?>
            <div class="ex-rich"><?=cvRich($e['description'])?></div>
            <?php elseif($descLines):?>
            <ul class="ex-list"><?php foreach($descLines as $dl):?><li><?=htmlspecialchars(ltrim($dl,"-•* \t"))?></li><?php endforeach;?></ul>
            <?php endif;?>
          </div>
        </div>
        <?php endforeach;?>
      </section>
      <?php endif;?>
<?php $blk['experiences']=cvSec('experiences',ob_get_clean());?>
<?php ob_start();?>
      <?php if(!empty($comp)):?>
      <section class="sec">
        <div class="sec-ttl"><?=$stt('competences','Compétences')?></div>
        <ul class="sk-list"><?php foreach($comp as $c):?><li><?=htmlspecialchars($c['nom']??'')?></li><?php endforeach;?></ul>
      </section>
      <?php endif;?>
<?php $blk['competences']=cvSec('competences',ob_get_clean());?>
<?php ob_start();?>
      <?php if(!empty($proj)):?>
      <section class="sec">
        <div class="sec-ttl"><?=$stt('logiciels','Logiciels')?></div>
        <?php foreach($proj as $p):?>
        <div class="pj-it">
          <div class="pj-nm"><?=htmlspecialchars($p['nom']??'')?></div>
          <?php if(!empty($p['description'])):?><div class="pj-ds"><?=cvRich($p['description'])?></div><?php endif;?>
        </div>
        <?php endforeach;?>
      </section>
      <?php endif;?>
<?php $blk['logiciels']=cvSec('logiciels',ob_get_clean());?>
<?php ob_start();?>
      <?php if(!empty($cert)):?>
      <section class="sec">
        <div class="sec-ttl"><?=$stt('certifications','Certifications')?></div>
        <?php foreach($cert as $c):?>
        <div class="cert-it">
          <div class="cert-nm"><?=htmlspecialchars($c['nom']??'')?></div>
          <?php if(!empty($c['organisme'])):?><div class="cert-og"><?=htmlspecialchars($c['organisme'])?></div><?php endif;?>
          <?php if(!empty($c['date'])):?><div class="cert-dt"><?=htmlspecialchars(cvDate($c['date']))?></div><?php endif;?>
        </div>
        <?php endforeach;?>
      </section>
      <?php endif;?>
<?php $blk['certifications']=cvSec('certifications',ob_get_clean());?>
<?php ob_start();?>
      <?php if(!empty($int_)):?>
      <section class="sec">
        <div class="sec-ttl"><?=$stt('interets','Centres d\'intérêt')?></div>
        <div class="tag-list">
          <?php foreach($int_ as $i):?>
          <div class="tag-item"><?=htmlspecialchars(is_array($i)?($i['interet']??''):$i)?></div>
          <?php endforeach;?>
        </div>
      </section>
      <?php endif;?>
<?php $blk['interets']=cvSec('interets',ob_get_clean());?>
<?php foreach(cvSectionsOfColumn($cfg,'right',["experiences", "competences", "logiciels", "certifications", "interets"]) as $__k){echo $blk[$__k]??cvExtra($__k);}?>

    </div>

  </div>

</div>
</body>
</html>
