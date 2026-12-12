<?php
// cvgray.php — Thème "Vague Teal" · header anthracite avec vague décorative · ATS/ERP-compatible
if (!isset($cv)||empty($cv)){echo '<p style="color:red;text-align:center;padding:40px">Aucun CV fourni.</p>';return;}
cvBegin($cv);
function tgray_f($cv,$k){return htmlspecialchars($cv[$k]??'',ENT_QUOTES,'UTF-8');}
function tgray_url($u){$u=trim($u);if($u==='')return'';return preg_match('#^https?://#i',$u)?$u:'https://'.$u;}
function tgray_a($cv,$k){$v=$cv[$k]??[];return is_array($v)?$v:(json_decode($v,true)??[]);}
function tgray_d($d){return cvBirthDate($d);}
function tgray_sm($v){return['celibataire'=>cvT('Célibataire'),'celibataire_sans_enfant'=>cvT('Célibataire sans enfant'),'celibataire_avec_enfant'=>cvT('Célibataire avec enfant'),'marie'=>cvT('Marié(e)'),'divorce'=>cvT('Divorcé(e)'),'veuf'=>cvT('Veuf/Veuve'),'concubinage'=>cvT('En concubinage'),'pacse'=>cvT('Pacsé(e)')][$v]??(is_string($v)?$v:'');}
function tgray_gn($v){return['homme'=>cvT('Homme'),'femme'=>cvT('Femme'),'autre'=>cvT('Autre')][$v]??'';}
$prenom=tgray_f($cv,'prenom');$nom=tgray_f($cv,'nom');$titre=tgray_f($cv,'titre_poste');
$email=tgray_f($cv,'email');$tel=tgray_f($cv,'telephone');$wa=tgray_f($cv,'whatsapp');
$loc=tgray_f($cv,'localisation');$nat=tgray_f($cv,'nationalite');
$ddn=tgray_d($cv['date_naissance']??'');$lieu=tgray_f($cv,'lieu_naissance');
$genre=tgray_gn(tgray_f($cv,'genre'));$sm=tgray_sm(tgray_f($cv,'situation_matrimoniale'));
$linkedin=tgray_f($cv,'linkedin');$github=tgray_f($cv,'github');
$porturl=tgray_f($cv,'portfolio_url');$siteweb=tgray_f($cv,'site_web');
$profil=cvRich($cv['profil_resume']??'');$objectif=cvRich($cv['objectif_professionnel']??'');
$photo=cvPhoto($cv);
$init=strtoupper(mb_substr($nom,0,1).mb_substr($prenom,0,1));
$comp=tgray_a($cv,'competences');$lang=tgray_a($cv,'langues');$form=tgray_a($cv,'formations');
$exp=tgray_a($cv,'experiences');$proj=tgray_a($cv,'projets');$cert=tgray_a($cv,'certifications');
$int_=tgray_a($cv,'centres_interet');$ref=tgray_a($cv,'references_pro');
$lvlPct=['1'=>20,'2'=>40,'3'=>60,'4'=>80,'5'=>100];
$lvlLang=['debutant'=>'A1-A2','intermediaire'=>'B1-B2','avance'=>'C1-C2','bilingue'=>cvT('Bilingue'),'natif'=>cvT('Natif')];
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
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap');
:root{--navy:#2b3640;--navy2:#34424d;--teal:var(--cv-accent,#2ec4c6);--teal-dk:var(--cv-accent-d20,#0d6668);--teal-deep:var(--cv-accent-d32,#15686a);--ink:var(--cv-ink,#1a202c);--mu:var(--cv-ink-l35,#64748b);--bd:#e2e8f0;--lt:var(--cv-accent-l94,#eafbfb);--wh:var(--cv-paper,#fff)}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:var(--cv-font,'Poppins',sans-serif);background:var(--cv-paper-d04,#eef2f3);color:var(--ink);font-size:calc(15.5px*var(--cv-fs,1));line-height:calc(1.7*var(--cv-lh,1));font-weight:500}
.cv{max-width:960px;margin:0 auto;background:var(--wh);box-shadow:0 0 60px rgba(0,0,0,.1);overflow:hidden}

/* ══════════ HEADER PLEINE LARGEUR AVEC VAGUE ══════════ */
.hd{background:var(--navy);position:relative;padding:calc(34px*var(--cv-gm,1)) calc(42px*var(--cv-gm,1)) calc(54px*var(--cv-gm,1));display:flex;align-items:center;gap:26px;overflow:hidden}
.hd-wave{position:absolute;left:0;right:0;bottom:-2px;width:100%;height:48px;display:block}
.av-wrap{position:relative;max-width:260px;max-height:260px;flex-shrink:0;z-index:2;display:inline-flex;align-items:center;justify-content:center}
.av{max-width:260px;max-height:260px;width:auto;height:auto;object-fit:contain;display:block;border-radius:12px;border:4px solid rgba(255,255,255,.35);background:rgba(255,255,255,.08);box-shadow:0 4px 14px rgba(0,0,0,.18)}
.av-i{width:150px;height:150px;border-radius:16px;background:rgba(var(--cv-accent-rgb,46,196,198),.18);border:4px solid var(--teal);display:flex;align-items:center;justify-content:center;font-size:calc(2.8rem*var(--cv-fs,1));font-weight:700;color:#fff;box-shadow:0 8px 22px rgba(0,0,0,.22)}
.hd-info{position:relative;z-index:2;flex:1}
.hd-nm{font-size:calc(0.92rem*var(--cv-fs,1));font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:rgba(255,255,255,.7);margin-top:6px;margin-bottom:9px}
.hd-tit{font-size:calc(2.15rem*var(--cv-fs,1));font-weight:700;letter-spacing:.02em;color:#fff;line-height:calc(1.2*var(--cv-lh,1))}
.hd-pitch{font-size:calc(0.79rem*var(--cv-fs,1));color:rgba(255,255,255,.72);line-height:calc(1.65*var(--cv-lh,1));max-width:560px}

/* ══════════ BODY 2 COLONNES ══════════ */
.body{display:grid;grid-template-columns:250px 1fr;gap:0}
.sd{background:var(--wh);padding:calc(28px*var(--cv-gm,1)) calc(22px*var(--cv-gm,1)) calc(30px*var(--cv-gm,1));border-right:1px solid var(--bd)}

/* Contact */
.s-row{display:flex;align-items:center;gap:8px;font-size:calc(0.92rem*var(--cv-fs,1));color:var(--ink);margin-bottom:calc(11px*var(--cv-gp,1))}
.s-row:last-child{margin-bottom:0}
.s-ico{width:20px;height:20px;min-width:20px;display:flex;align-items:center;justify-content:center}
.s-ico svg{width:14px;height:14px;stroke:var(--teal-dk);fill:none;stroke-width:2.2}
.s-val{word-break:break-word;line-height:calc(1.4*var(--cv-lh,1))}
.s-val-nowrap{white-space:nowrap;font-size:calc(.7rem*var(--cv-fs,1));overflow:hidden;text-overflow:ellipsis;display:block;max-width:100%}
.s-val a{color:var(--ink);text-decoration:none}

/* Pilule de titre de section (sidebar) — contour teal, fond blanc */
.s-pill{display:inline-block;border:1.5px solid var(--teal);color:var(--navy);font-size:calc(0.95rem*var(--cv-fs,1));font-weight:700;letter-spacing:.04em;text-transform:uppercase;padding:6px 18px;border-radius:50px;margin:26px 0 14px}
.s-pill.first{margin-top:0}

/* Infos personnelles */
.civ-g{display:flex;flex-direction:column;gap:6px}
.civ-it{font-size:calc(0.88rem*var(--cv-fs,1));color:var(--mu)}
.civ-it strong{color:var(--ink);font-weight:700}

/* Compétences / listes à puces teal */
.s-list{list-style:none;display:flex;flex-direction:column;gap:7px}
.s-list li{font-size:calc(0.9rem*var(--cv-fs,1));color:var(--ink);padding-left:14px;position:relative;line-height:calc(1.4*var(--cv-lh,1))}
.s-list li::before{content:'';position:absolute;left:0;top:6px;width:5px;height:5px;border-radius:50%;background:var(--teal)}

/* Compétences avec barre (si niveau renseigné) */
.sk-it{margin-bottom:calc(10px*var(--cv-gp,1))}
.sk-top{display:flex;justify-content:space-between;font-size:calc(0.9rem*var(--cv-fs,1));color:var(--ink);margin-bottom:4px;font-weight:600}
.sk-pct{font-size:calc(0.67rem*var(--cv-fs,1));color:var(--mu);font-weight:400}
.sk-bar{height:4px;background:var(--bd);border-radius:4px;overflow:hidden}
.sk-fill{height:100%;background:var(--teal);border-radius:4px}

/* Langues */
.lg-it{display:flex;justify-content:space-between;align-items:center;margin-bottom:calc(8px*var(--cv-gp,1));font-size:calc(0.9rem*var(--cv-fs,1))}
.lg-it:last-child{margin-bottom:0}
.lg-nm{color:var(--ink);font-weight:600}
.lg-lv{font-size:calc(0.69rem*var(--cv-fs,1));color:var(--teal-dk);background:var(--lt);padding:2px 9px;border-radius:50px;font-weight:700}

/* Tags hobbies */
.tags{display:flex;flex-wrap:wrap;gap:6px}
.tag{background:var(--lt);color:var(--teal-dk);font-size:calc(0.9rem*var(--cv-fs,1));font-weight:600;padding:4px 11px;border-radius:50px;border:1px solid rgba(var(--cv-accent-rgb,46,196,198),.3)}

/* ══════════ COLONNE PRINCIPALE ══════════ */
.mn{background:var(--wh);padding:calc(30px*var(--cv-gm,1)) calc(36px*var(--cv-gm,1)) calc(36px*var(--cv-gm,1));display:flex;flex-direction:column;gap:calc(30px*var(--cv-gs,1))}

/* Pilule de titre de section (main) — fond teal plein, texte blanc, centrée */
.m-pill-wrap{text-align:center;margin-bottom:calc(18px*var(--cv-gs,1))}
.m-pill{display:inline-block;background:var(--teal-deep);color:#fff;font-size:calc(1.05rem*var(--cv-fs,1));font-weight:700;letter-spacing:.08em;text-transform:uppercase;padding:8px 30px;border-radius:50px;box-shadow:0 3px 10px rgba(21,104,106,.35)}

.pr-box{font-size:calc(0.95rem*var(--cv-fs,1));color:var(--mu);line-height:calc(1.75*var(--cv-lh,1))}

/* Timeline expériences / formations */
.tl{margin-bottom:calc(18px*var(--cv-gp,1))}
.tl:last-child{margin-bottom:0}
.tl-h{display:flex;justify-content:space-between;align-items:flex-start;gap:4px 10px;margin-bottom:2px}
.tl-ttl{font-size:calc(1.04rem*var(--cv-fs,1));font-weight:700;color:var(--teal-dk);font-style:normal;flex:1 1 auto;min-width:0;word-break:break-word;line-height:calc(1.35*var(--cv-lh,1))}
.tl-bge{font-size:calc(0.73rem*var(--cv-fs,1));font-weight:700;color:#fff;background:var(--teal-deep);padding:4px 13px;border-radius:50px;white-space:nowrap;flex-shrink:0;margin-left:auto}
.tl-sub{font-size:calc(0.92rem*var(--cv-fs,1));color:var(--ink);margin-bottom:6px;font-weight:500}
.tl-loc{opacity:.65;font-weight:400}
.tl-desc{font-size:calc(0.9rem*var(--cv-fs,1));color:var(--mu);line-height:calc(1.65*var(--cv-lh,1))}
.tl-desc ul{list-style:none;padding-left:0;margin-top:3px;display:flex;flex-direction:column;gap:3px}
.tl-desc li{padding-left:14px;position:relative}
.tl-desc li::before{content:'';position:absolute;left:0;top:7px;width:5px;height:5px;border-radius:50%;background:var(--teal)}

/* Compétences détaillées (grille main, si besoin) */
.ck-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:8px}
.ck{background:var(--lt);border:1px solid rgba(var(--cv-accent-rgb,46,196,198),.25);border-radius:8px;padding:9px 11px}
.ck-nm{font-size:calc(0.9rem*var(--cv-fs,1));font-weight:600;color:var(--ink);margin-bottom:4px}
.ck-bar{height:3px;background:var(--cv-accent-l88,#d6f3f3);border-radius:3px;overflow:hidden}
.ck-fill{height:100%;background:var(--teal);border-radius:3px}
.ck-p{font-size:calc(0.67rem*var(--cv-fs,1));color:var(--mu);margin-top:3px}

/* Projets */
.pj-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:10px}
.pj{border:1px solid var(--bd);border-radius:9px;padding:12px}
.pj-nm{font-size:calc(0.95rem*var(--cv-fs,1));font-weight:700;color:var(--ink);margin-bottom:4px}
.pj-ds{font-size:calc(0.88rem*var(--cv-fs,1));color:var(--mu);line-height:calc(1.52*var(--cv-lh,1));margin-bottom:7px}
.pj-ts{display:flex;flex-wrap:wrap;gap:4px}
.pj-t{font-size:calc(0.69rem*var(--cv-fs,1));font-weight:700;background:var(--lt);color:var(--teal-dk);padding:2px 8px;border-radius:50px}

/* Certifications */
.ct{display:flex;justify-content:space-between;align-items:flex-start;padding:9px 13px;border:1px solid var(--bd);border-radius:8px;margin-bottom:calc(8px*var(--cv-gp,1));background:#fafbfb}
.ct:last-child{margin-bottom:0}
.ct-nm{font-size:calc(0.95rem*var(--cv-fs,1));font-weight:700;color:var(--ink)}
.ct-og{font-size:calc(0.88rem*var(--cv-fs,1));color:var(--mu);margin-top:2px}
.ct-dt{font-size:calc(0.72rem*var(--cv-fs,1));color:#fff;background:var(--teal-deep);padding:3px 11px;border-radius:50px;white-space:nowrap;flex-shrink:0;margin-left:10px;font-weight:700}

/* Références */
.rf-g{display:grid;grid-template-columns:repeat(auto-fill,minmax(195px,1fr));gap:10px}
.rf{border:1px solid var(--bd);border-radius:9px;padding:12px;background:#fafbfb}
.rf-nm{font-size:calc(0.93rem*var(--cv-fs,1));font-weight:700;color:var(--ink);margin-bottom:2px}
.rf-ps{font-size:calc(0.85rem*var(--cv-fs,1));color:var(--teal-dk);font-weight:600;margin-bottom:5px}
.rf-ct{font-size:calc(0.85rem*var(--cv-fs,1));color:var(--mu);margin-top:3px;display:flex;align-items:center;gap:4px}
.rf-ct svg{width:10px;height:10px;stroke:var(--teal-dk);fill:none;stroke-width:2;flex-shrink:0}

@media print{
  body{background:#fff}
  .cv{box-shadow:none;max-width:100%}
  *{-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important}
  @page{size:A4;margin:8mm}
  .hd{background:var(--navy)!important}
  .m-pill,.tl-bge,.ct-dt{background:var(--teal-deep)!important}
}
@media (max-width:760px){
  .cv{min-width:760px}
}
</style>
<?=cvHead($cv,'cvgray')?>
</head>
<body>
<div class="cv">

<!-- ══════════ HEADER ══════════ -->
<header class="hd"<?=cvMark('identite')?>>
  <?php if($photo):?>
  <div class="av-wrap">
    <img src="<?=$photo?>" class="av" alt="Photo">
  </div>
  <?php endif;?>
  <div class="hd-info">
    <?php if($titre):?><div class="hd-tit"><?=$titre?></div><?php endif;?>
    <div class="hd-nm"><?=$nom?> <?=$prenom?></div>
  </div>
  <svg class="hd-wave" viewBox="0 0 960 48" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M0,20 C160,55 320,0 480,18 C640,36 800,8 960,28 L960,48 L0,48 Z" fill="var(--cv-accent-d10,#21a3a5)" opacity=".55"></path>
    <path d="M0,30 C180,5 360,45 540,22 C700,2 840,38 960,15 L960,48 L0,48 Z" fill="var(--cv-accent,#2ec4c6)"></path>
  </svg>
</header>

<!-- ══════════ BODY ══════════ -->
<div class="body">

  <!-- ── SIDEBAR ── -->
  <aside class="sd">
    <?php if($tel||$wa||$email||$loc||$linkedin||$github||$porturl||$siteweb):?>
    <?php if($tel):?><div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72c.13.96.36 1.9.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0122 16.92z"/></svg></div><span class="s-val"><a href="tel:<?=preg_replace('/\s+/','',$tel)?>" style="color:inherit;text-decoration:none"><?=$tel?></a></span></div><?php endif;?>
    <?php if($wa):?><div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24" style="fill:var(--teal-dk);stroke:none"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.29-1.39a9.9 9.9 0 004.75 1.21h.005c5.46 0 9.91-4.45 9.91-9.91C21.98 6.45 17.53 2 12.04 2zm0 18.02h-.004a8.1 8.1 0 01-4.14-1.13l-.297-.176-3.14.82.84-3.06-.194-.314A8.08 8.08 0 013.9 11.91c0-4.48 3.65-8.13 8.14-8.13 4.48 0 8.13 3.65 8.13 8.13 0 4.49-3.65 8.11-8.13 8.11z"/><path d="M16.4 14.15c-.24-.12-1.4-.69-1.62-.77-.22-.08-.38-.12-.54.12-.16.24-.62.77-.76.93-.14.16-.28.18-.52.06-.24-.12-1.02-.38-1.94-1.2-.72-.64-1.2-1.43-1.34-1.67-.14-.24-.015-.37.105-.49.108-.108.24-.28.36-.42.12-.14.16-.24.24-.4.08-.16.04-.3-.02-.42-.06-.12-.54-1.3-.74-1.78-.195-.465-.393-.402-.54-.41-.14-.007-.3-.008-.46-.008-.16 0-.42.06-.64.3-.22.24-.84.82-.84 2 0 1.18.86 2.32.98 2.48.12.16 1.7 2.6 4.12 3.64.576.25 1.025.4 1.375.51.578.184 1.104.158 1.52.096.464-.07 1.428-.583 1.63-1.146.2-.563.2-1.045.14-1.146-.06-.1-.22-.16-.46-.28z"/></svg></div><span class="s-val"><a href="https://wa.me/<?=preg_replace('/[^0-9]+/','',$wa)?>" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none"><?=$wa?></a></span></div><?php endif;?>
    <?php if($email):?><div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div><span class="s-val s-val-nowrap"><a href="mailto:<?=$email?>" style="color:inherit;text-decoration:none"><?=$email?></a></span></div><?php endif;?>
    <?php if($loc):?><div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg></div><span class="s-val"><?=$loc?></span></div><?php endif;?>
    <?php if($linkedin):?><div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-4 0v7H8V9h4v1.5a4 4 0 014-1.5z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg></div><span class="s-val"><a href="<?=tgray_url($linkedin)?>" target="_blank" rel="noopener noreferrer"><?=$linkedin?></a></span></div><?php endif;?>
    <?php if($github):?><div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24"><path d="M9 19c-4.3 1.4-4.3-2.5-6-3m12 5v-3.5c0-1 .1-1.4-.5-2 2.8-.3 5.5-1.4 5.5-6a4.6 4.6 0 00-1.3-3.2 4.2 4.2 0 00-.1-3.2s-1.1-.3-3.5 1.3a12.3 12.3 0 00-6.2 0C6.5 1.6 5.4 1.9 5.4 1.9a4.2 4.2 0 00-.1 3.2A4.6 4.6 0 004 8.3c0 4.6 2.7 5.7 5.5 6-.6.6-.6 1.2-.5 2V19"/></svg></div><span class="s-val"><a href="<?=tgray_url($github)?>" target="_blank" rel="noopener noreferrer"><?=$github?></a></span></div><?php endif;?>
    <?php if($siteweb):?><div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg></div><span class="s-val"><a href="<?=tgray_url($siteweb)?>" target="_blank" rel="noopener noreferrer"><?=$siteweb?></a></span></div><?php endif;?>
    <?php if($porturl):?><div class="s-row"><div class="s-ico"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg></div><span class="s-val"><a href="<?=tgray_url($porturl)?>" target="_blank" rel="noopener noreferrer"><?=$porturl?></a></span></div><?php endif;?>
    <?php endif;?>

    <?php if($ddn||$lieu||$nat||$genre||$sm):?>
    <div class="s-pill"><?=cvT('Informations')?></div>
    <div class="civ-g">
      <?php if($ddn):?><div class="civ-it"><strong><?=cvT('Naissance :')?></strong> <?=$ddn?></div><?php endif;?>
      <?php if($lieu):?><div class="civ-it"><strong><?=cvT('Lieu :')?></strong> <?=$lieu?></div><?php endif;?>
      <?php if($nat):?><div class="civ-it"><strong><?=cvT('Nationalité :')?></strong> <?=$nat?></div><?php endif;?>
      <?php if($genre):?><div class="civ-it"><strong><?=cvT('Genre :')?></strong> <?=$genre?></div><?php endif;?>
      <?php if($sm):?><div class="civ-it"><strong><?=cvT('Situation :')?></strong> <?=$sm?></div><?php endif;?>
    </div>
    <?php endif;?>

<?php ob_start();?>
    <?php if(!empty($comp)):?>
    <div class="s-pill<?=($tel||$email||$loc||$linkedin||$github||$porturl||$siteweb)?'':' first'?>"><?=$stt('competences','Compétences')?></div>
    <ul class="s-list"><?php foreach($comp as $c):?><li><?=htmlspecialchars($c['nom']??'')?></li><?php endforeach;?></ul>
    <?php endif;?>
<?php $blk['competences']=cvSec('competences',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($proj)):?>
    <div class="s-pill"><?=$stt('logiciels','Logiciels')?></div>
    <ul class="s-list"><?php foreach($proj as $p):?><li><?=htmlspecialchars($p['nom']??'')?></li><?php endforeach;?></ul>
    <?php endif;?>
<?php $blk['logiciels']=cvSec('logiciels',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($lang)):?>
    <div class="s-pill"><?=$stt('langues','Langues')?></div>
    <?php foreach($lang as $l):?><div class="lg-it"><span class="lg-nm"><?=htmlspecialchars($l['langue']??'')?></span><span class="lg-lv"><?=$lvlLang[$l['niveau']??'']??htmlspecialchars($l['niveau']??'')?></span></div><?php endforeach;?>
    <?php endif;?>
<?php $blk['langues']=cvSec('langues',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($int_)):?>
    <div class="s-pill"><?=$stt('interets','Centres d\'intérêt')?></div>
    <ul class="s-list"><?php foreach($int_ as $i):?><li><?=htmlspecialchars(is_array($i)?($i['interet']??''):$i)?></li><?php endforeach;?></ul>
    <?php endif;?>
<?php $blk['interets']=cvSec('interets',ob_get_clean());?>
<?php foreach(cvSectionsOfColumn($cfg,'side',["competences", "logiciels", "langues", "interets"]) as $__k){echo $blk[$__k]??cvExtra($__k);}?>
  </aside>

  <!-- ── MAIN ── -->
  <main class="mn">

<?php ob_start();?>
    <?php if($profil||$objectif):?>
    <section>
      <div class="m-pill-wrap"><span class="m-pill"><?=$stt('profil','Profil')?></span></div>
      <div class="tl-desc"><?=$profil?:$objectif?></div>
      <?php if($profil&&$objectif):?><div class="tl-desc" style="margin-top:8px"><?=$objectif?></div><?php endif;?>
    </section>
    <?php endif;?>
<?php $blk['profil']=cvSec('profil',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($exp)):?>
    <section>
      <div class="m-pill-wrap"><span class="m-pill"><?=$stt('experiences','Expériences')?></span></div>
      <?php foreach($exp as $e):?>
      <div class="tl">
        <div class="tl-h">
          <span class="tl-ttl"><?=htmlspecialchars($e['poste']??'')?></span>
          <span class="tl-bge"><?=htmlspecialchars(cvDate($e['date_debut']??''))?><?php if(!empty($e['en_cours'])):echo ' — '.cvT('Présent');elseif(!empty($e['date_fin'])):echo ' — '.htmlspecialchars(cvDate($e['date_fin']));endif;?></span>
        </div>
        <div class="tl-sub"><?=htmlspecialchars($e['entreprise']??'')?><?php $eLoc=array_filter([$e['ville']??'',$e['pays']??'']); if($eLoc):?><span class="tl-loc"> · <?=htmlspecialchars(implode(', ',$eLoc))?></span><?php endif;?></div>
        <?php if(!empty($e['description'])):?><div class="tl-desc"><?=cvRich($e['description'])?></div><?php endif;?>
      </div>
      <?php endforeach;?>
    </section>
    <?php endif;?>
<?php $blk['experiences']=cvSec('experiences',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($form)):?>
    <section>
      <div class="m-pill-wrap"><span class="m-pill"><?=$stt('formations','Formation')?></span></div>
      <?php foreach($form as $f):?>
      <div class="tl">
        <div class="tl-h">
          <span class="tl-ttl"><?=htmlspecialchars($f['diplome']??'')?></span>
          <span class="tl-bge"><?=htmlspecialchars(cvDate($f['annee_debut']??''))?><?=!empty($f['annee_fin'])?'–'.htmlspecialchars(cvDate($f['annee_fin'])):''?></span>
        </div>
        <div class="tl-sub"><?=htmlspecialchars($f['etablissement']??'')?><?php $fLoc=array_filter([$f['ville']??'',$f['pays']??'']); if($fLoc):?>, <?=htmlspecialchars(implode(', ',$fLoc))?><?php endif;?></div>
        <?php if(!empty($f['description'])):?><div class="tl-desc"><?=cvRich($f['description'])?></div><?php endif;?>
      </div>
      <?php endforeach;?>
    </section>
    <?php endif;?>
<?php $blk['formations']=cvSec('formations',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($cert)):?>
    <section>
      <div class="m-pill-wrap"><span class="m-pill"><?=$stt('certifications','Certification')?></span></div>
      <?php foreach($cert as $c):?><div class="ct"><div><div class="ct-nm"><?=htmlspecialchars($c['nom']??'')?></div><?php if(!empty($c['organisme'])):?><div class="ct-og"><?=htmlspecialchars($c['organisme'])?></div><?php endif;?><?php if(!empty($c['url'])):?><div class="tl-desc"><a href="<?=htmlspecialchars($c['url'])?>" target="_blank" rel="noopener noreferrer" style="color:var(--teal-dk);text-decoration:none;word-break:break-all"><?=htmlspecialchars($c['url'])?></a></div><?php endif;?></div><?php if(!empty($c['date'])):?><span class="ct-dt"><?=htmlspecialchars(cvDate($c['date']))?></span><?php endif;?></div><?php endforeach;?>
    </section>
    <?php endif;?>
<?php $blk['certifications']=cvSec('certifications',ob_get_clean());?>
<?php ob_start();?>
    <?php if(!empty($ref)):?>
    <section>
      <div class="m-pill-wrap"><span class="m-pill"><?=$stt('references','Référence professionnelle')?></span></div>
      <div class="rf-g"><?php foreach($ref as $r):?><div class="rf"><div class="rf-nm"><?=htmlspecialchars($r['nom']??'')?></div><div class="rf-ps"><?=htmlspecialchars($r['poste']??'')?><?=!empty($r['entreprise'])?', '.htmlspecialchars($r['entreprise']):''?></div><?php if(!empty($r['telephone'])):?><div class="rf-ct"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72c.13.96.36 1.9.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0122 16.92z"/></svg><?=htmlspecialchars($r['telephone'])?></div><?php endif;?><?php if(!empty($r['email'])):?><div class="rf-ct"><svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg><?=htmlspecialchars($r['email'])?></div><?php endif;?></div><?php endforeach;?></div>
    </section>
    <?php endif;?>
<?php $blk['references']=cvSec('references',ob_get_clean());?>
<?php foreach(cvSectionsOfColumn($cfg,'main',["profil", "experiences", "formations", "certifications", "references"]) as $__k){echo $blk[$__k]??cvExtra($__k);}?>

  </main>
</div>
</div>
</body>
</html>
