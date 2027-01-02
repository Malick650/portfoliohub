<?php
// cvmoderne.php — Moderne Premium · ATS/ERP-compatible · v3
if (!isset($cv)||empty($cv)){echo '<p style="color:red;text-align:center;padding:40px">Aucun CV fourni.</p>';return;}
cvBegin($cv);
function cm_f($cv,$k){return htmlspecialchars($cv[$k]??'',ENT_QUOTES,'UTF-8');}
function cm_a($cv,$k){$v=$cv[$k]??[];return is_array($v)?$v:(json_decode($v,true)??[]);}
function cm_d($d){return cvBirthDate($d);}
function cm_sm($v){return['celibataire'=>cvT('Célibataire'),'celibataire_sans_enfant'=>cvT('Célibataire sans enfant'),'celibataire_avec_enfant'=>cvT('Célibataire avec enfant'),'marie'=>cvT('Marié(e)'),'divorce'=>cvT('Divorcé(e)'),'veuf'=>cvT('Veuf/Veuve'),'concubinage'=>cvT('En concubinage'),'pacse'=>cvT('Pacsé(e)')][$v]??(is_string($v)?$v:'');}
function cm_gn($v){return['homme'=>cvT('Homme'),'femme'=>cvT('Femme'),'autre'=>cvT('Autre')][$v]??'';}
function cm_url($u){$u=trim($u);if($u==='')return'';return htmlspecialchars(preg_match('#^https?://#i',$u)?$u:'https://'.$u,ENT_QUOTES,'UTF-8',false);}
$prenom=cm_f($cv,'prenom');$nom=cm_f($cv,'nom');$titre=cm_f($cv,'titre_poste');
$email=cm_f($cv,'email');$tel=cm_f($cv,'telephone');$wa=cm_f($cv,'whatsapp');
$loc=cm_f($cv,'localisation');$nat=cm_f($cv,'nationalite');
$ddn=cm_d($cv['date_naissance']??'');$lieu=cm_f($cv,'lieu_naissance');
$genre=cm_gn(cm_f($cv,'genre'));$sm=cm_sm(cm_f($cv,'situation_matrimoniale'));
$linkedin=cm_f($cv,'linkedin');$github=cm_f($cv,'github');
$porturl=cm_f($cv,'portfolio_url');$siteweb=cm_f($cv,'site_web');
$profil=cvRich($cv['profil_resume']??'');$objectif=cvRich($cv['objectif_professionnel']??'');
$photo=cvPhoto($cv);
$init=strtoupper(mb_substr($nom,0,1).mb_substr($prenom,0,1));
$comp=cm_a($cv,'competences');$lang=cm_a($cv,'langues');$form=cm_a($cv,'formations');
$exp=cm_a($cv,'experiences');$proj=cm_a($cv,'projets');$cert=cm_a($cv,'certifications');
$int_=cm_a($cv,'centres_interet');$ref=cm_a($cv,'references_pro');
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
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=$nom?> <?=$prenom?></title>
<style>
@import url('/css/polices.css?v=1');
:root{
  --p:var(--cv-accent,#2563eb);--p2:var(--cv-accent-d10,#1d4ed8);--grad:linear-gradient(135deg,#1e3a5f,var(--cv-accent,#2563eb));
  --navy:#1e3a5f;--ink:var(--cv-ink,#0f172a);--mu:var(--cv-ink-l35,#64748b);--faint:var(--cv-accent-l94,#eff6ff);--bd:#e2e8f0;--wh:var(--cv-paper,#fff)
}
*{box-sizing:border-box;margin:0;padding:0}
body{overflow-wrap:break-word}.cv>*{min-width:0}
body{font-family:var(--cv-font,'Inter',sans-serif);background:var(--cv-paper-d04,#e8edf5);color:var(--ink);font-size:calc(15.5px*var(--cv-fs,1));line-height:calc(1.7*var(--cv-lh,1));font-weight:500}
.cv{display:grid;grid-template-columns:270px 1fr;min-height:100vh;max-width:960px;margin:0 auto;background:var(--wh);box-shadow:0 4px 40px rgba(0,0,0,.12)}

/* ── SIDEBAR ── */
.sd{background:var(--navy);display:flex;flex-direction:column}
.sd-hero{background:var(--navy);padding:calc(36px*var(--cv-gm,1)) calc(22px*var(--cv-gm,1)) calc(28px*var(--cv-gm,1));text-align:center;position:relative;overflow:hidden}
.sd-hero::before{content:'';position:absolute;top:-50px;right:-50px;width:140px;height:140px;border-radius:50%;background:rgba(255,255,255,.04)}
.sd-hero::after{content:'';position:absolute;bottom:-30px;left:-30px;width:100px;height:100px;border-radius:50%;background:rgba(255,255,255,.03)}
.av{max-width:200px;max-height:200px;width:auto;height:auto;object-fit:contain;margin:0 auto 14px;display:block;position:relative;z-index:1;border-radius:12px;border:4px solid rgba(255,255,255,.35);background:rgba(255,255,255,.08);box-shadow:0 4px 14px rgba(0,0,0,.18)}
.av-i{width:100px;height:100px;border-radius:50%;border:3px solid rgba(255,255,255,.25);margin:0 auto 14px;display:flex;align-items:center;justify-content:center;font-size:calc(2rem*var(--cv-fs,1));font-weight:700;color:#fff;background:rgba(255,255,255,.1);position:relative;z-index:1}

/* TITRE DU POSTE EN GRAS, NOM EN SIMPLE — comme les autres modèles */
.s-tit{font-size:calc(1.05rem*var(--cv-fs,1));font-weight:700;color:#fff;line-height:calc(1.25*var(--cv-lh,1));margin-bottom:5px;position:relative;z-index:1}
.s-name{font-size:calc(.76rem*var(--cv-fs,1));font-weight:500;color:rgba(255,255,255,.68);letter-spacing:.02em;position:relative;z-index:1}

.sd-body{padding:calc(20px*var(--cv-gm,1)) calc(20px*var(--cv-gm,1)) calc(28px*var(--cv-gm,1));flex:1}
.s-lbl{font-size:calc(.85rem*var(--cv-fs,1));font-weight:700;letter-spacing:.18em;text-transform:uppercase;color:rgba(255,255,255,.3);margin:calc(22px*var(--cv-gs,1)) 0 calc(10px*var(--cv-gs,1));display:flex;align-items:center;gap:7px}
.s-lbl::after{content:'';flex:1;height:1px;background:rgba(255,255,255,.08)}
.s-row{display:flex;align-items:flex-start;gap:8px;font-size:calc(.92rem*var(--cv-fs,1));color:rgba(255,255,255,.62);margin-bottom:calc(9px*var(--cv-gp,1))}
.s-ico{width:24px;height:24px;min-width:24px;border-radius:6px;background:rgba(255,255,255,.07);display:flex;align-items:center;justify-content:center}
.s-ico svg{width:11px;height:11px;stroke:rgba(255,255,255,.52);fill:none;stroke-width:2}
.s-val{padding-top:3px;word-break:break-word;line-height:calc(1.45*var(--cv-lh,1))}
.s-val a{color:rgba(255,255,255,.62);text-decoration:none}

/* Infos personnelles */
.civ-g{display:grid;grid-template-columns:1fr 1fr;gap:6px 8px}
.civ-item{background:rgba(255,255,255,.05);border-radius:6px;padding:6px 8px}
.civ-lbl{font-size:calc(.72rem*var(--cv-fs,1));font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:rgba(255,255,255,.28);margin-bottom:2px}
.civ-val{font-size:calc(.88rem*var(--cv-fs,1));color:rgba(255,255,255,.72);font-weight:500;line-height:calc(1.3*var(--cv-lh,1))}

/* Compétences sidebar */
.sk-pills{display:flex;flex-direction:column;gap:6px}
.sk-pill{font-size:calc(.9rem*var(--cv-fs,1));color:rgba(255,255,255,.92);font-weight:600;line-height:calc(1.5*var(--cv-lh,1))}
.sk-pct{font-size:calc(.7rem*var(--cv-fs,1));color:rgba(255,255,255,.3);font-weight:400}
.sk-bar{height:4px;background:rgba(255,255,255,.3);border-radius:4px;overflow:hidden}
.sk-fill{height:100%;background:linear-gradient(90deg,rgba(255,255,255,.4),rgba(255,255,255,.75));border-radius:4px}

/* Langues */
.lg-item{display:flex;justify-content:space-between;align-items:center;padding:5px 0;border-bottom:1px solid rgba(255,255,255,.05);font-size:calc(.9rem*var(--cv-fs,1))}
.lg-name{color:rgba(255,255,255,.78);font-weight:600}
.lg-lvl{font-size:calc(.7rem*var(--cv-fs,1));color:rgba(255,255,255,.4);background:rgba(255,255,255,.07);padding:2px 7px;border-radius:50px}

/* Tags intérêts */
.tags{display:flex;flex-wrap:wrap;gap:5px}
.tag{background:rgba(255,255,255,.07);color:rgba(255,255,255,.58);font-size:calc(.9rem*var(--cv-fs,1));padding:3px 8px;border-radius:50px;border:1px solid rgba(255,255,255,.09)}

/* ── MAIN ── */
.mn{background:var(--wh);padding:calc(36px*var(--cv-gm,1)) calc(32px*var(--cv-gm,1));display:flex;flex-direction:column;gap:calc(28px*var(--cv-gs,1))}
.m-t{display:flex;align-items:center;gap:8px;font-size:calc(.95rem*var(--cv-fs,1));font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:var(--p);margin-bottom:calc(16px*var(--cv-gs,1));padding-bottom:8px;border-bottom:2px solid var(--faint)}
.m-t svg{width:13px;height:13px;stroke:var(--p);fill:none;stroke-width:2;flex-shrink:0}

/* Profil */
.pr-box{font-size:calc(.95rem*var(--cv-fs,1));color:var(--mu);line-height:calc(1.75*var(--cv-lh,1));background:var(--faint);border-left:3px solid var(--p);padding:12px 16px;border-radius:0 8px 8px 0}

/* ── TIMELINE ── */
.tl{display:grid;grid-template-columns:12px 1fr;gap:0 13px;margin-bottom:calc(20px*var(--cv-gp,1))}
.tl-dw{display:flex;flex-direction:column;align-items:center;padding-top:4px}
.tl-dot{width:10px;height:10px;border-radius:50%;background:var(--grad);flex-shrink:0;box-shadow:0 0 0 3px var(--cv-accent-l88,#dbeafe);z-index:1}
.tl-line{flex:1;width:2px;background:linear-gradient(var(--bd),transparent);margin-top:4px}
/* En-tête de l'entrée timeline : titre à gauche, badge dates collé tout à droite */
/* flex-wrap:wrap garantit que si le titre est long, le badge passe en dessous proprement */
.tl-h{display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:4px 10px;margin-bottom:3px}
.tl-ttl{font-size:calc(1.04rem*var(--cv-fs,1));font-weight:700;color:var(--ink);flex:1 1 auto;min-width:0;word-break:break-word;line-height:calc(1.35*var(--cv-lh,1));order:1}
.tl-bge{font-size:calc(.7rem*var(--cv-fs,1));font-weight:600;color:var(--p);background:var(--faint);padding:3px 9px;border-radius:50px;white-space:nowrap;flex-shrink:0;align-self:flex-start;margin-top:1px;margin-left:auto;order:2}
.tl-sub{font-size:calc(.92rem*var(--cv-fs,1));color:var(--mu);margin-bottom:3px;font-weight:500}
.tl-loc{opacity:.7;font-weight:400}
.tl-desc{font-size:calc(.9rem*var(--cv-fs,1));color:var(--mu);line-height:calc(1.62*var(--cv-lh,1));margin-top:calc(4px*var(--cv-gp,1))}

/* Compétences grille (main) */
.ck-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(155px,1fr));gap:8px}
.ck{background:var(--faint);border:1px solid var(--cv-accent-l88,#dbeafe);border-radius:8px;padding:9px 12px}
.ck-nm{font-size:calc(.9rem*var(--cv-fs,1));font-weight:600;color:var(--ink)}
.ck-p{font-size:calc(.7rem*var(--cv-fs,1));color:var(--mu);margin-top:3px}

/* Projets */
.pj-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(205px,1fr));gap:10px}
.pj{border:1px solid var(--bd);border-radius:9px;padding:12px;background:var(--cv-accent-l94,#fafbff)}
.pj-nm{font-size:calc(.95rem*var(--cv-fs,1));font-weight:700;color:var(--ink);margin-bottom:4px}
.pj-ds{font-size:calc(.88rem*var(--cv-fs,1));color:var(--mu);line-height:calc(1.52*var(--cv-lh,1));margin-bottom:7px}
.pj-ts{display:flex;flex-wrap:wrap;gap:3px}
.pj-t{font-size:calc(.7rem*var(--cv-fs,1));font-weight:600;background:var(--faint);color:var(--p);padding:2px 6px;border-radius:50px}
.pj-lk{font-size:calc(.7rem*var(--cv-fs,1));color:#0ea5e9;text-decoration:none;display:flex;align-items:center;gap:3px;margin-top:6px}

/* Certifications */
.ct-list{display:flex;flex-direction:column;gap:7px}
.ct{display:flex;justify-content:space-between;align-items:flex-start;padding:10px 13px;border:1px solid var(--bd);border-radius:8px;background:var(--cv-accent-l94,#fafbff)}
.ct-nm{font-size:calc(.95rem*var(--cv-fs,1));font-weight:700;color:var(--ink)}
.ct-og{font-size:calc(.88rem*var(--cv-fs,1));color:var(--mu);margin-top:2px}
.ct-dt{font-size:calc(.7rem*var(--cv-fs,1));color:var(--p);background:var(--faint);padding:3px 9px;border-radius:50px;white-space:nowrap;flex-shrink:0;margin-left:10px;margin-top:2px}
.ct-url{font-size:calc(.7rem*var(--cv-fs,1));color:var(--p);margin-top:3px;text-decoration:none;display:inline-flex;align-items:center;gap:3px;word-break:break-all}
.ct-url:hover{text-decoration:underline}
.ct-url svg{width:9px;height:9px;stroke:var(--p);fill:none;stroke-width:2.5;flex-shrink:0}

/* Références */
.rf-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:10px}
.rf{border:1px solid var(--bd);border-radius:9px;padding:12px;background:var(--cv-accent-l94,#fafbff)}
.rf-nm{font-size:calc(.93rem*var(--cv-fs,1));font-weight:700;color:var(--ink);margin-bottom:2px}
.rf-ps{font-size:calc(.85rem*var(--cv-fs,1));color:var(--p);font-weight:600;margin-bottom:5px}
.rf-ct{font-size:calc(.85rem*var(--cv-fs,1));color:var(--mu);margin-top:3px;display:flex;align-items:center;gap:4px}
.rf-ct svg{width:9px;height:9px;stroke:var(--mu);fill:none;stroke-width:2;flex-shrink:0}

@media print{
  body{background:#fff}
  .cv{box-shadow:none;max-width:100%}
  *{-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important}
  @page{size:A4;margin:8mm}
  .sd-hero{background:var(--navy)!important}
  .tl-dot{background:var(--grad)!important}
}
@media (max-width:760px){
  .cv{min-width:760px}
  .civ-g{grid-template-columns:1fr}
}
</style>
<?=cvHead($cv,'cvmoderne')?>
</head>
<body>
<div class="cv">

<!-- ── SIDEBAR ── -->
<aside class="sd">
  <div class="sd-hero"<?=cvMark('identite')?>>
    <?php if($photo):?><img src="<?=$photo?>" class="av" alt="Photo"><?php endif;?>
    <?php if($titre):?><div class="s-tit"><?=$titre?></div><?php endif;?>
    <div class="s-name"><?=$nom?> <?=$prenom?></div>
  </div>

  <div class="sd-body">
    <!-- Contact -->
<div style="display:contents"<?=cvMark('identite')?>>
    <div class="s-lbl"><?=cvT('Contact')?></div>
    <?php if($email):?>
    <div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div><span class="s-val"><a href="mailto:<?=$email?>" style="color:inherit;text-decoration:none"><?=cvLigne($email)?></a></span></div>
    <?php endif;?>
    <?php if($tel):?>
    <div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 8.81 19.79 19.79 0 012 2.18 2 2 0 014 0h3a2 2 0 012 1.72c.13.96.36 1.9.7 2.81a2 2 0 01-.45 2.11L8.09 7.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45 12.84 12.84 0 002.81.7A2 2 0 0122 16.92z"/></svg></div><span class="s-val"><a href="tel:<?=preg_replace('/\s+/','',$tel)?>" style="color:inherit;text-decoration:none"><?=$tel?></a></span></div>
    <?php endif;?>
    <?php if($wa):?>
    <div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24" style="fill:rgba(255,255,255,.72);stroke:none"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.29-1.39a9.9 9.9 0 004.75 1.21h.005c5.46 0 9.91-4.45 9.91-9.91C21.98 6.45 17.53 2 12.04 2zm0 18.02h-.004a8.1 8.1 0 01-4.14-1.13l-.297-.176-3.14.82.84-3.06-.194-.314A8.08 8.08 0 013.9 11.91c0-4.48 3.65-8.13 8.14-8.13 4.48 0 8.13 3.65 8.13 8.13 0 4.49-3.65 8.11-8.13 8.11z"/><path d="M16.4 14.15c-.24-.12-1.4-.69-1.62-.77-.22-.08-.38-.12-.54.12-.16.24-.62.77-.76.93-.14.16-.28.18-.52.06-.24-.12-1.02-.38-1.94-1.2-.72-.64-1.2-1.43-1.34-1.67-.14-.24-.015-.37.105-.49.108-.108.24-.28.36-.42.12-.14.16-.24.24-.4.08-.16.04-.3-.02-.42-.06-.12-.54-1.3-.74-1.78-.195-.465-.393-.402-.54-.41-.14-.007-.3-.008-.46-.008-.16 0-.42.06-.64.3-.22.24-.84.82-.84 2 0 1.18.86 2.32.98 2.48.12.16 1.7 2.6 4.12 3.64.576.25 1.025.4 1.375.51.578.184 1.104.158 1.52.096.464-.07 1.428-.583 1.63-1.146.2-.563.2-1.045.14-1.146-.06-.1-.22-.16-.46-.28z"/></svg></div><span class="s-val"><a href="https://wa.me/<?=preg_replace('/[^0-9]+/','',$wa)?>" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none"><?=$wa?></a></span></div>
    <?php endif;?>
    <?php if($loc):?>
    <div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg></div><span class="s-val"><?=$loc?></span></div>
    <?php endif;?>
    <?php if($linkedin):?>
    <div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-4 0v7H8V9h4v1.5a4 4 0 014-1.5z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg></div><span class="s-val"><a href="<?=cm_url($linkedin)?>" target="_blank" rel="noopener noreferrer"><?=cvLigne($linkedin)?></a></span></div>
    <?php endif;?>
    <?php if($github):?>
    <div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24"><path d="M9 19c-5 1.5-5-2.5-7-3m14 6v-3.87a3.37 3.37 0 00-.94-2.61c3.14-.35 6.44-1.54 6.44-7A5.44 5.44 0 0020 4.77 5.07 5.07 0 0019.91 1S18.73.65 16 2.48a13.38 13.38 0 00-7 0C6.27.65 5.09 1 5.09 1A5.07 5.07 0 005 4.77a5.44 5.44 0 00-1.5 3.78c0 5.42 3.3 6.61 6.44 7A3.37 3.37 0 009 18.13V22"/></svg></div><span class="s-val"><a href="<?=cm_url($github)?>" target="_blank" rel="noopener noreferrer"><?=cvLigne($github)?></a></span></div>
    <?php endif;?>
    <?php if($siteweb):?>
    <div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg></div><span class="s-val"><a href="<?=cm_url($siteweb)?>" target="_blank" rel="noopener noreferrer"><?=cvLigne($siteweb)?></a></span></div>
    <?php endif;?>
    <?php if($porturl):?>
    <div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg></div><span class="s-val"><a href="<?=cm_url($porturl)?>" target="_blank" rel="noopener noreferrer"><?=cvLigne($porturl)?></a></span></div>
    <?php endif;?>

    <!-- Infos personnelles -->
    <?php if($ddn||$lieu||$nat||$genre||$sm):?>
    <div class="s-lbl"><?=cvT('Informations personnelles')?></div>
    <div class="civ-g">
      <?php if($ddn):?><div class="civ-item"><div class="civ-lbl"><?=cvT('Naissance')?></div><div class="civ-val"><?=$ddn?></div></div><?php endif;?>
      <?php if($lieu):?><div class="civ-item"><div class="civ-lbl"><?=cvT('Lieu naiss.')?></div><div class="civ-val"><?=$lieu?></div></div><?php endif;?>
      <?php if($nat):?><div class="civ-item"><div class="civ-lbl"><?=cvT('Nationalité')?></div><div class="civ-val"><?=$nat?></div></div><?php endif;?>
      <?php if($genre):?><div class="civ-item"><div class="civ-lbl"><?=cvT('Genre')?></div><div class="civ-val"><?=$genre?></div></div><?php endif;?>
      <?php if($sm):?><div class="civ-item" style="grid-column:1/-1"><div class="civ-lbl"><?=cvT('Situation familiale')?></div><div class="civ-val"><?=$sm?></div></div><?php endif;?>
    </div>
    <?php endif;?>
</div>

    <!-- Compétences -->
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
    <?php foreach($lang as $l):?>
    <div class="lg-item"><span class="lg-name"><?=htmlspecialchars($l['langue']??'')?></span><?php $lgLvl=(($l['niveau_mode']??'')==='custom')?htmlspecialchars(trim((string)($l['niveau']??''))):($lvlLang[$l['niveau']??'']??htmlspecialchars($l['niveau']??''));?><?php if($lgLvl!==''):?><span class="lg-lvl"><?=$lgLvl?></span><?php endif;?></div>
    <?php endforeach;?>
    <?php endif;?>
<?php $blk['langues']=cvSec('langues',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($int_)):?>
    <div class="s-lbl"><?=$stt('interets','Centres d\'intérêt')?></div>
    <div class="tags"><?php foreach($int_ as $i):?><span class="tag"><?=htmlspecialchars(is_array($i)?($i['interet']??''):$i)?></span><?php endforeach;?></div>
    <?php endif;?>
<?php $blk['interets']=cvSec('interets',ob_get_clean());?>
<?php foreach(cvSectionsOfColumn($cfg,'side',["competences", "logiciels", "langues", "interets"]) as $__k){echo $blk[$__k]??cvExtra($__k);}?>
  </div>
</aside>

<!-- ── MAIN ── -->
<main class="mn">

  <!-- Profil -->
<?php ob_start();?>
  <?php if($profil||$objectif):?>
  <section>
    <div class="m-t">
      <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg><?=$stt('profil','Profil professionnel')?></div>
    <div class="pr-box"><?=$profil?:$objectif?></div>
    <?php if($profil&&$objectif):?><div class="pr-box" style="margin-top:8px"><?=$objectif?></div><?php endif;?>
  </section>
  <?php endif;?>
<?php $blk['profil']=cvSec('profil',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($exp)):?>
  <section>
    <div class="m-t">
      <svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2"/></svg><?=$stt('experiences','Expériences professionnelles')?></div>
    <?php foreach($exp as $i=>$e):?>
    <div class="tl">
      <div class="tl-dw">
        <div class="tl-dot"></div>
        <?php if($i<count($exp)-1):?><div class="tl-line"></div><?php endif;?>
      </div>
      <div>
        <div class="tl-h">
          <span class="tl-ttl"><?=htmlspecialchars($e['poste']??'')?></span>
          <span class="tl-bge"><?=htmlspecialchars(cvDate($e['date_debut']??''))?><?php if(!empty($e['en_cours'])):echo ' — '.cvT('Présent');elseif(!empty($e['date_fin'])):echo (empty($e['date_debut'])?'':' — ').htmlspecialchars(cvDate($e['date_fin']));endif;?></span>
        </div>
        <div class="tl-sub"><?=htmlspecialchars($e['entreprise']??'')?><?php $eLoc=array_filter([$e['ville']??'',$e['pays']??'']); if($eLoc):?><span class="tl-loc"> · <?=htmlspecialchars(implode(', ',$eLoc))?></span><?php endif;?></div>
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
    <div class="m-t">
      <svg viewBox="0 0 24 24"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg><?=$stt('formations','Formations académiques')?></div>
    <?php foreach($form as $i=>$f):?>
    <div class="tl">
      <div class="tl-dw">
        <div class="tl-dot" style="background:linear-gradient(135deg,#1d4ed8,#6366f1)"></div>
        <?php if($i<count($form)-1):?><div class="tl-line"></div><?php endif;?>
      </div>
      <div>
        <div class="tl-h">
          <span class="tl-ttl"><?=htmlspecialchars($f['diplome']??'')?></span>
          <span class="tl-bge" style="background:#eef2ff;color:#4338ca"><?=htmlspecialchars(cvDate($f['annee_debut']??''))?><?=!empty($f['annee_fin'])?(empty($f['annee_debut'])?'':'–').htmlspecialchars(cvDate($f['annee_fin'])):''?></span>
        </div>
        <div class="tl-sub"><?=htmlspecialchars($f['etablissement']??'')?><?php $fLoc=array_filter([$f['ville']??'',$f['pays']??'']); if($fLoc):?>, <?=htmlspecialchars(implode(', ',$fLoc))?><?php endif;?></div>
        <?php if(!empty($f['description'])):?><div class="tl-desc"><?=cvRich($f['description'])?></div><?php endif;?>
      </div>
    </div>
    <?php endforeach;?>
  </section>
  <?php endif;?>
<?php $blk['formations']=cvSec('formations',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($comp)):?>
  <section>
    <div class="m-t">
      <svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg><?=$stt('competences_det','Compétences détaillées')?></div>
    <div class="ck-g">
      <?php foreach($comp as $c):?>
      <div class="ck">
        <div class="ck-nm"><?=htmlspecialchars($c['nom']??'')?><?=!empty($c['categorie'])?'<span style="font-size:.7rem;color:#94a3b8;font-weight:500;margin-left:5px">'.htmlspecialchars($c['categorie']).'</span>':''?></div>
      </div>
      <?php endforeach;?>
    </div>
  </section>
  <?php endif;?>
<?php $blk['competences_det']=cvSec('competences_det',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($cert)):?>
  <section>
    <div class="m-t">
      <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg><?=$stt('certifications','Certifications')?></div>
    <div class="ct-list">
      <?php foreach($cert as $c):?>
      <div class="ct">
        <div>
          <div class="ct-nm"><?=htmlspecialchars($c['nom']??'')?></div>
          <?php if(!empty($c['organisme'])):?><div class="ct-og"><?=htmlspecialchars($c['organisme'])?></div><?php endif;?>
          <?php if(!empty($c['url'])):?><a class="ct-url" href="<?=cm_url($c['url'])?>" target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 24 24"><path d="M10 13a5 5 0 007.07 0l1.93-1.93a5 5 0 00-7.07-7.07L10.5 5.43M14 11a5 5 0 00-7.07 0L5 12.93a5 5 0 007.07 7.07L13.5 18.57"/></svg><?=htmlspecialchars($c['url'])?></a><?php endif;?>
        </div>
        <?php if(!empty($c['date'])):?><span class="ct-dt"><?=htmlspecialchars(cvDate($c['date']))?></span><?php endif;?>
      </div>
      <?php endforeach;?>
    </div>
  </section>
  <?php endif;?>
<?php $blk['certifications']=cvSec('certifications',ob_get_clean());?>
<?php ob_start();?>
  <?php if(!empty($ref)):?>
  <section>
    <div class="m-t">
      <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg><?=$stt('references','Références professionnelles')?></div>
    <div class="rf-g">
      <?php foreach($ref as $r):?>
      <div class="rf">
        <div class="rf-nm"><?=htmlspecialchars($r['nom']??'')?></div>
        <div class="rf-ps"><?=htmlspecialchars($r['poste']??'')?><?=!empty($r['entreprise'])?', '.htmlspecialchars($r['entreprise']):''?></div>
        <?php if(!empty($r['telephone'])):?><div class="rf-ct"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72c.13.96.36 1.9.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0122 16.92z"/></svg><?=htmlspecialchars($r['telephone'])?></div><?php endif;?>
        <?php if(!empty($r['email'])):?><div class="rf-ct"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg><?=htmlspecialchars($r['email'])?></div><?php endif;?>
      </div>
      <?php endforeach;?>
    </div>
  </section>
  <?php endif;?>
<?php $blk['references']=cvSec('references',ob_get_clean());?>
<?php foreach(cvSectionsOfColumn($cfg,'main',["profil", "experiences", "formations", "competences_det", "certifications", "references"]) as $__k){echo $blk[$__k]??cvExtra($__k);}?>

</main>
</div>
</body>
</html>
