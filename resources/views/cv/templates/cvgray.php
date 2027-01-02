<?php
// cvgray.php — v5 : « Révolutionnaire » — colonne gauche rose à bord oblique (photo carrée, nom serif, titre doré, compétences en étiquettes),
// colonne droite blanche : titres alignés à droite précédés d'un filet et suivis d'un point doré, dates dans une pastille rose. ATS-compatible.
if (!isset($cv)||empty($cv)){echo '<p style="color:red;text-align:center;padding:40px">Aucun CV fourni.</p>';return;}
cvBegin($cv);
function tgray_f($cv,$k){return htmlspecialchars($cv[$k]??'',ENT_QUOTES,'UTF-8');}
function tgray_url($u){$u=trim($u);if($u==='')return'';return htmlspecialchars(preg_match('#^https?://#i',$u)?$u:'https://'.$u,ENT_QUOTES,'UTF-8',false);}
function tgray_a($cv,$k){$v=$cv[$k]??[];return is_array($v)?$v:(json_decode($v,true)??[]);}
function tgray_d($d){return cvBirthDate($d);}
function tgray_sm($v){return['celibataire'=>cvT('Célibataire'),'celibataire_sans_enfant'=>cvT('Célibataire sans enfant'),'celibataire_avec_enfant'=>cvT('Célibataire avec enfant'),'marie'=>cvT('Marié(e)'),'divorce'=>cvT('Divorcé(e)'),'veuf'=>cvT('Veuf/Veuve'),'concubinage'=>cvT('En concubinage'),'pacse'=>cvT('Pacsé(e)')][$v]??(is_string($v)?$v:'');}
function tgray_gn($v){return['homme'=>cvT('Homme'),'femme'=>cvT('Femme'),'autre'=>cvT('Autre')][$v]??'';}
function tgray_ico($k){$p=['tel'=>'<path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72c.13.96.36 1.9.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0122 16.92z"/>','mail'=>'<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>','loc'=>'<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/>','in'=>'<path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-4 0v7H8V9h4v1.5a4 4 0 014-1.5z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/>','gh'=>'<path d="M9 19c-4.3 1.4-4.3-2.5-6-3m12 5v-3.5c0-1 .1-1.4-.5-2 2.8-.3 5.5-1.4 5.5-6a4.6 4.6 0 00-1.3-3.2 4.2 4.2 0 00-.1-3.2s-1.1-.3-3.5 1.3a12.3 12.3 0 00-6.2 0C6.5 1.6 5.4 1.9 5.4 1.9a4.2 4.2 0 00-.1 3.2A4.6 4.6 0 004 8.3c0 4.6 2.7 5.7 5.5 6-.6.6-.6 1.2-.5 2V19"/>','web'=>'<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/>','wa'=>'<path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/>'];return '<svg viewBox="0 0 24 24">'.($p[$k]??'').'</svg>';}
$prenom=tgray_f($cv,'prenom');$nom=tgray_f($cv,'nom');$titre=tgray_f($cv,'titre_poste');
$email=tgray_f($cv,'email');$tel=tgray_f($cv,'telephone');$wa=tgray_f($cv,'whatsapp');
$loc=tgray_f($cv,'localisation');$nat=tgray_f($cv,'nationalite');
$ddn=tgray_d($cv['date_naissance']??'');$lieu=tgray_f($cv,'lieu_naissance');
$genre=tgray_gn(tgray_f($cv,'genre'));$sm=tgray_sm(tgray_f($cv,'situation_matrimoniale'));
$linkedin=tgray_f($cv,'linkedin');$github=tgray_f($cv,'github');
$porturl=tgray_f($cv,'portfolio_url');$siteweb=tgray_f($cv,'site_web');
$profil=cvRich($cv['profil_resume']??'');$objectif=cvRich($cv['objectif_professionnel']??'');
$photo=cvPhoto($cv);
$comp=tgray_a($cv,'competences');$lang=tgray_a($cv,'langues');$form=tgray_a($cv,'formations');
$exp=tgray_a($cv,'experiences');$proj=tgray_a($cv,'projets');$cert=tgray_a($cv,'certifications');
$int_=tgray_a($cv,'centres_interet');$ref=tgray_a($cv,'references_pro');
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
:root{--rose:var(--cv-accent-l75,#f2dbde);--rose2:var(--cv-accent-l50,#e4b8be);--rose-ink:var(--cv-accent-d45,#a15a64);--ac:var(--cv-accent,#c9707d);--gold:#a8763e;--ink:var(--cv-ink,#1f2328);--mu:var(--cv-ink-l35,#5b6068);--bd:#e7e7ea;--wh:var(--cv-paper,#fff)}
*{box-sizing:border-box;margin:0;padding:0}
body{overflow-wrap:break-word}.cv>*{min-width:0}
body{font-family:var(--cv-font,'Poppins',sans-serif);background:var(--cv-paper-d04,#f1f1f3);color:var(--ink);font-size:calc(14.5px*var(--cv-fs,1));line-height:calc(1.6*var(--cv-lh,1))}
.cv{max-width:960px;margin:0 auto;background:var(--wh);box-shadow:0 0 50px rgba(0,0,0,.08);overflow:hidden}
.body{display:grid;grid-template-columns:300px 1fr;min-height:1180px}

/* ══════════ COLONNE ROSE (bord oblique) ══════════ */
.sd{position:relative;background:var(--rose);padding:calc(34px*var(--cv-gm,1)) calc(26px*var(--cv-gm,1)) calc(34px*var(--cv-gm,1));z-index:1}
.sd::after{content:'';position:absolute;top:0;bottom:0;left:100%;width:56px;background:var(--rose);clip-path:polygon(0 0,100% 0,0 100%);z-index:-1}
.id{margin-bottom:calc(22px*var(--cv-gs,1))}
.av{display:block;width:150px;height:170px;object-fit:cover;margin-bottom:18px;box-shadow:0 4px 14px rgba(0,0,0,.12)}
.nm{font-family:'Playfair Display',Georgia,serif;font-size:calc(31px*var(--cv-fs,1));font-weight:700;line-height:calc(1.15*var(--cv-lh,1));color:var(--ink);word-break:break-word}
.tt{margin-top:10px;font-size:calc(14px*var(--cv-fs,1));font-weight:700;letter-spacing:.08em;color:var(--gold);line-height:calc(1.35*var(--cv-lh,1))}
.s-h{display:flex;align-items:center;gap:8px;font-size:calc(12.5px*var(--cv-fs,1));font-weight:700;letter-spacing:.07em;text-transform:uppercase;color:var(--ink);margin:calc(22px*var(--cv-gs,1)) 0 10px}
.s-h::before{content:'';width:5px;height:5px;border-radius:50%;background:var(--ink);flex-shrink:0}
.s-row{display:flex;align-items:flex-start;gap:10px;font-size:calc(12.5px*var(--cv-fs,1));color:var(--mu);margin-bottom:calc(9px*var(--cv-gp,1));line-height:calc(1.4*var(--cv-lh,1))}
.s-row svg{width:15px;height:15px;flex-shrink:0;margin-top:1px;stroke:var(--gold);fill:none;stroke-width:2}
.s-row a{color:inherit;text-decoration:none;word-break:break-word}
.civ{font-size:calc(12.5px*var(--cv-fs,1));color:var(--mu);margin-bottom:4px}
.civ strong{color:var(--ink);font-weight:600}
.tags{display:flex;flex-direction:column;align-items:flex-start;gap:7px}
.tag{display:inline-block;background:var(--rose2);color:var(--ink);font-size:calc(12px*var(--cv-fs,1));font-weight:500;padding:4px 10px;border:1px solid rgba(0,0,0,.06);border-radius:2px}
.lg{display:flex;justify-content:space-between;gap:10px;font-size:calc(12.5px*var(--cv-fs,1));margin-bottom:calc(6px*var(--cv-gp,1))}
.lg-n{color:var(--ink)}.lg-l{color:var(--mu)}
.ints{font-size:calc(12.5px*var(--cv-fs,1));color:var(--mu)}

/* ══════════ COLONNE BLANCHE ══════════ */
.mn{background:var(--wh);padding:calc(36px*var(--cv-gm,1)) calc(36px*var(--cv-gm,1)) calc(36px*var(--cv-gm,1)) calc(76px*var(--cv-gm,1));display:flex;flex-direction:column;gap:calc(24px*var(--cv-gs,1))}
.m-h{display:flex;align-items:center;gap:10px;font-size:calc(13px*var(--cv-fs,1));font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:var(--ink);margin-bottom:12px}
.m-h::before{content:'';flex:1;height:1px;background:#c9c9cf}
.m-h::after{content:'';width:6px;height:6px;border-radius:50%;background:var(--gold);flex-shrink:0}
.txt{font-size:calc(13px*var(--cv-fs,1));color:var(--mu);text-align:justify;line-height:calc(1.6*var(--cv-lh,1))}
.it{display:grid;grid-template-columns:96px 1fr;gap:14px;margin-bottom:calc(16px*var(--cv-gp,1))}
.it:last-child{margin-bottom:0}
.dt{align-self:start;background:var(--rose);color:var(--rose-ink);font-size:calc(11px*var(--cv-fs,1));font-weight:700;text-align:center;padding:4px 6px;line-height:calc(1.3*var(--cv-lh,1))}
.it-t{font-size:calc(13.5px*var(--cv-fs,1));font-weight:700;color:var(--ink);line-height:calc(1.35*var(--cv-lh,1))}
.it-s{font-size:calc(12.5px*var(--cv-fs,1));font-weight:600;color:var(--gold);margin-top:1px}
.it-d{font-size:calc(12.5px*var(--cv-fs,1));color:var(--mu);margin-top:5px;line-height:calc(1.55*var(--cv-lh,1))}
.it-d ul{padding-left:16px}.it-d li{margin-bottom:2px}
.it-d a{color:var(--rose-ink);word-break:break-all}
.rf-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:14px}
.rf-n{font-size:calc(13px*var(--cv-fs,1));font-weight:700}
.rf-p{font-size:calc(12px*var(--cv-fs,1));color:var(--gold);font-weight:600}
.rf-c{font-size:calc(12px*var(--cv-fs,1));color:var(--mu)}

@media print{
  body{background:#fff}
  .cv{box-shadow:none;max-width:100%}
  *{-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important}
  @page{size:A4;margin:0}
}
@media (max-width:760px){.cv{min-width:760px}}
</style>
<?=cvHead($cv,'cvgray')?>
</head>
<body>
<div class="cv">
<div class="body">

  <!-- ── COLONNE ROSE ── -->
  <aside class="sd">
    <div class="id"<?=cvMark('identite')?>>
      <?php if($photo):?><img src="<?=$photo?>" class="av" alt="Photo"><?php endif;?>
      <div class="nm"><?=$prenom?> <?=$nom?></div>
      <?php if($titre):?><div class="tt"><?=$titre?></div><?php endif;?>
    </div>

    <?php if($tel||$wa||$email||$loc||$linkedin||$github||$porturl||$siteweb||$ddn||$lieu||$nat||$genre||$sm):?>
<div style="display:contents"<?=cvMark('identite')?>>
    <div class="s-h"><?=cvT('Informations personnelles')?></div>
    <?php if($email):?><div class="s-row"><?=tgray_ico('mail')?><a href="mailto:<?=$email?>"><?=cvLigne($email)?></a></div><?php endif;?>
    <?php if($tel):?><div class="s-row"><?=tgray_ico('tel')?><a href="tel:<?=preg_replace('/\s+/','',$tel)?>"><?=$tel?></a></div><?php endif;?>
    <?php if($wa):?><div class="s-row"><?=tgray_ico('wa')?><a href="https://wa.me/<?=preg_replace('/[^0-9]+/','',$wa)?>" target="_blank" rel="noopener noreferrer"><?=$wa?></a></div><?php endif;?>
    <?php if($loc):?><div class="s-row"><?=tgray_ico('loc')?><span><?=$loc?></span></div><?php endif;?>
    <?php if($linkedin):?><div class="s-row"><?=tgray_ico('in')?><a href="<?=tgray_url($linkedin)?>" target="_blank" rel="noopener noreferrer"><?=cvLigne($linkedin)?></a></div><?php endif;?>
    <?php if($github):?><div class="s-row"><?=tgray_ico('gh')?><a href="<?=tgray_url($github)?>" target="_blank" rel="noopener noreferrer"><?=cvLigne($github)?></a></div><?php endif;?>
    <?php if($siteweb):?><div class="s-row"><?=tgray_ico('web')?><a href="<?=tgray_url($siteweb)?>" target="_blank" rel="noopener noreferrer"><?=cvLigne($siteweb)?></a></div><?php endif;?>
    <?php if($porturl):?><div class="s-row"><?=tgray_ico('web')?><a href="<?=tgray_url($porturl)?>" target="_blank" rel="noopener noreferrer"><?=cvLigne($porturl)?></a></div><?php endif;?>
    <?php if($ddn):?><div class="civ"><strong><?=cvT('Naissance :')?></strong> <?=$ddn?></div><?php endif;?>
    <?php if($lieu):?><div class="civ"><strong><?=cvT('Lieu :')?></strong> <?=$lieu?></div><?php endif;?>
    <?php if($nat):?><div class="civ"><strong><?=cvT('Nationalité :')?></strong> <?=$nat?></div><?php endif;?>
    <?php if($genre):?><div class="civ"><strong><?=cvT('Genre :')?></strong> <?=$genre?></div><?php endif;?>
    <?php if($sm):?><div class="civ"><strong><?=cvT('Situation :')?></strong> <?=$sm?></div><?php endif;?>
</div>
    <?php endif;?>

<?php ob_start();?>
    <?php if(!empty($comp)):?>
    <div class="s-h"><?=$stt('competences','Compétences')?></div>
    <div class="tags"><?php foreach($comp as $c):?><span class="tag"><?=htmlspecialchars($c['nom']??'')?></span><?php endforeach;?></div>
    <?php endif;?>
<?php $blk['competences']=cvSec('competences',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($proj)):?>
    <div class="s-h"><?=$stt('logiciels','Logiciels')?></div>
    <div class="tags"><?php foreach($proj as $p):?><span class="tag"><?=htmlspecialchars($p['nom']??'')?></span><?php endforeach;?></div>
    <?php endif;?>
<?php $blk['logiciels']=cvSec('logiciels',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($lang)):?>
    <div class="s-h"><?=$stt('langues','Langues')?></div>
    <?php foreach($lang as $l):?><div class="lg"><span class="lg-n"><?=htmlspecialchars($l['langue']??'')?></span><span class="lg-l"><?=$lvlLang[$l['niveau']??'']??htmlspecialchars($l['niveau']??'')?></span></div><?php endforeach;?>
    <?php endif;?>
<?php $blk['langues']=cvSec('langues',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($int_)):?>
    <div class="s-h"><?=$stt('interets','Centres d\'intérêt')?></div>
    <div class="ints"><?=implode(' · ',array_map(fn($i)=>'<span>'.htmlspecialchars(is_array($i)?($i['interet']??''):$i).'</span>',$int_))?></div>
    <?php endif;?>
<?php $blk['interets']=cvSec('interets',ob_get_clean());?>
<?php foreach(cvSectionsOfColumn($cfg,'side',["competences", "logiciels", "langues", "interets"]) as $__k){echo $blk[$__k]??cvExtra($__k);}?>
  </aside>

  <!-- ── COLONNE BLANCHE ── -->
  <main class="mn">
<?php ob_start();?>
    <?php if($profil||$objectif):?>
    <section>
      <div class="m-h"><?=$stt('profil','Profil')?></div>
      <div class="txt"><?=$profil?:$objectif?></div>
      <?php if($profil&&$objectif):?><div class="txt" style="margin-top:8px"><?=$objectif?></div><?php endif;?>
    </section>
    <?php endif;?>
<?php $blk['profil']=cvSec('profil',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($exp)):?>
    <section>
      <div class="m-h"><?=$stt('experiences','Expériences professionnelles')?></div>
      <?php foreach($exp as $e):?>
      <div class="it">
        <div class="dt"><?=htmlspecialchars(cvDate($e['date_debut']??''))?><?php if(!empty($e['en_cours'])):echo '<br>– '.cvT('Présent');elseif(!empty($e['date_fin'])):echo (empty($e['date_debut'])?'':' – ').htmlspecialchars(cvDate($e['date_fin']));endif;?></div>
        <div>
          <div class="it-t"><?=htmlspecialchars($e['poste']??'')?></div>
          <div class="it-s"><?=htmlspecialchars($e['entreprise']??'')?><?php $eLoc=array_filter([$e['ville']??'',$e['pays']??'']); if($eLoc):?> · <?=htmlspecialchars(implode(', ',$eLoc))?><?php endif;?></div>
          <?php if(!empty($e['description'])):?><div class="it-d"><?=cvRich($e['description'])?></div><?php endif;?>
        </div>
      </div>
      <?php endforeach;?>
    </section>
    <?php endif;?>
<?php $blk['experiences']=cvSec('experiences',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($form)):?>
    <section>
      <div class="m-h"><?=$stt('formations','Formation')?></div>
      <?php foreach($form as $f):?>
      <div class="it">
        <div class="dt"><?=htmlspecialchars(cvDate($f['annee_debut']??''))?><?=!empty($f['annee_fin'])?(empty($f['annee_debut'])?'':' – ').htmlspecialchars(cvDate($f['annee_fin'])):''?></div>
        <div>
          <div class="it-t"><?=htmlspecialchars($f['diplome']??'')?></div>
          <div class="it-s"><?=htmlspecialchars($f['etablissement']??'')?><?php $fLoc=array_filter([$f['ville']??'',$f['pays']??'']); if($fLoc):?> · <?=htmlspecialchars(implode(', ',$fLoc))?><?php endif;?></div>
          <?php if(!empty($f['description'])):?><div class="it-d"><?=cvRich($f['description'])?></div><?php endif;?>
        </div>
      </div>
      <?php endforeach;?>
    </section>
    <?php endif;?>
<?php $blk['formations']=cvSec('formations',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($cert)):?>
    <section>
      <div class="m-h"><?=$stt('certifications','Certifications')?></div>
      <?php foreach($cert as $c):?>
      <div class="it">
        <div class="dt"><?=!empty($c['date'])?htmlspecialchars(cvDate($c['date'])):''?></div>
        <div>
          <div class="it-t"><?=htmlspecialchars($c['nom']??'')?></div>
          <?php if(!empty($c['organisme'])):?><div class="it-s"><?=htmlspecialchars($c['organisme'])?></div><?php endif;?>
          <?php if(!empty($c['url'])):?><div class="it-d"><a href="<?=htmlspecialchars($c['url'])?>" target="_blank" rel="noopener noreferrer"><?=htmlspecialchars($c['url'])?></a></div><?php endif;?>
        </div>
      </div>
      <?php endforeach;?>
    </section>
    <?php endif;?>
<?php $blk['certifications']=cvSec('certifications',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($ref)):?>
    <section>
      <div class="m-h"><?=$stt('references','Références')?></div>
      <div class="rf-g"><?php foreach($ref as $r):?><div><div class="rf-n"><?=htmlspecialchars($r['nom']??'')?></div><div class="rf-p"><?=htmlspecialchars($r['poste']??'')?><?=!empty($r['entreprise'])?', '.htmlspecialchars($r['entreprise']):''?></div><?php if(!empty($r['telephone'])):?><div class="rf-c"><?=htmlspecialchars($r['telephone'])?></div><?php endif;?><?php if(!empty($r['email'])):?><div class="rf-c"><?=htmlspecialchars($r['email'])?></div><?php endif;?></div><?php endforeach;?></div>
    </section>
    <?php endif;?>
<?php $blk['references']=cvSec('references',ob_get_clean());?>
<?php foreach(cvSectionsOfColumn($cfg,'main',["profil", "experiences", "formations", "certifications", "references"]) as $__k){echo $blk[$__k]??cvExtra($__k);}?>
  </main>
</div>
</div>
</body>
</html>
