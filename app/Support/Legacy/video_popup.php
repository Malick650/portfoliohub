<?php
/**
 * Lecteur vidéo commun des portfolios (modèles : mack, lima, ras, doree).
 *
 *  1) pf_video_preview($info, $opts)  -> HTML de la miniature cliquable à mettre dans la carte du projet.
 *       $info = pf_video_info($url). Le conteneur parent doit être en position:relative (la miniature le remplit).
 *       $opts : title (string), idx (int, index du projet), photos (array d'URL, pour le bouton "Photos" du popup),
 *               id (string, id HTML de la miniature : permet à un bouton "Vidéo" d'ouvrir le même popup)
 *     La miniature est préchargée :
 *       - image connue (YouTube, Vimeo, Dailymotion, Drive) ou récupérée (TikTok, Facebook, Instagram si disponible) ;
 *       - sinon aperçu léger de la vidéo elle-même (fichier envoyé -> 1re image ; Facebook/Instagram/TikTok -> iframe non cliquable) ;
 *       - sinon cadre sobre avec le nom de la plateforme.
 *     Le cadre s'adapte au format (portrait / paysage) : image entière + fond flouté, jamais déformée.
 *
 *  2) pf_video_popup($opts)           -> CSS + HTML + JS du popup (à appeler UNE fois, en bas de page).
 *       $opts : accent, accent2 (couleurs CSS, ex. 'var(--red)'), font, radius (px)
 *     Le popup s'adapte au format de la vidéo, gère YouTube, Facebook, Instagram, TikTok, Google Drive, Vimeo,
 *     Dailymotion et les fichiers vidéo, et affiche des boutons en bas : Ouvrir sur la plateforme, Plein écran,
 *     Copier le lien, Partager, Photos (si le projet en a), Fermer.
 *     Hook optionnel pour le bouton Photos : window.pfvOnPhotos = function(photos, title, idx){ ... }
 */
require_once __DIR__ . '/video_embed.php';

if (!function_exists('pf_video_preview')) {
function pf_video_preview($info, $opts = []) {
    if (!$info) return '';
    $e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES);
    $title  = (string)($opts['title'] ?? '');
    $idx    = isset($opts['idx']) ? (int)$opts['idx'] : -1;
    $photos = array_values(array_filter((array)($opts['photos'] ?? [])));
    $pf     = (string)($info['platform'] ?? 'autre');
    $label  = pf_video_platform_label($pf);
    $thumb  = pf_video_thumb($info);
    $isFile = ($info['type'] ?? '') === 'video';

    $cls = 'pfv-prev';
    $inner = '';
    if ($thumb !== '') {
        $cls .= ' has-thumb' . ($pf === 'youtube' ? ' is-yt' : '');
        $inner .= '<span class="pfv-bg" style="background-image:url(\'' . $e($thumb) . '\')"></span>'
                . '<img class="pfv-img" src="' . $e($thumb) . '" alt="" loading="lazy" referrerpolicy="no-referrer" draggable="false"'
                . ' onerror="this.style.display=\'none\';var p=this.parentNode;p.classList.remove(\'has-thumb\');p.classList.add(\'no-thumb\');var b=p.querySelector(\'.pfv-bg\');if(b)b.style.display=\'none\'">';
    } elseif ($isFile) {
        $cls .= ' has-file';
        $inner .= '<video class="pfv-vid" src="' . $e($info['src']) . '#t=0.1" muted playsinline preload="metadata" tabindex="-1" aria-hidden="true"></video>';
    } elseif (in_array($pf, ['facebook', 'instagram', 'tiktok'], true) && !empty($info['src'])) {
        /* Pas de miniature récupérable : aperçu léger de la vidéo elle-même, non cliquable (le clic ouvre le popup) */
        $cls .= ' has-embed';
        $inner .= '<iframe class="pfv-ifr" src="' . $e($info['src']) . '" loading="lazy" tabindex="-1" aria-hidden="true" scrolling="no" frameborder="0" referrerpolicy="no-referrer-when-downgrade"></iframe>';
    } else {
        $cls .= ' no-thumb';
    }

    $data = [
        'src'      => (string)($info['src'] ?? ''),
        'type'     => $isFile ? 'video' : 'iframe',
        'platform' => $pf,
        'vertical' => !empty($info['vertical']) ? '1' : '0',
        'url'      => (string)($info['url'] ?? ''),
        'thumb'    => $thumb,
        'label'    => $label,
        'title'    => $title,
        'idx'      => $idx,
        'photos'   => json_encode($photos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ];
    $attrs = '';
    foreach ($data as $k => $v) $attrs .= ' data-' . $k . '="' . $e($v) . '"';

    $play = '<span class="pfv-play"><svg viewBox="0 0 24 24" aria-hidden="true"><polygon points="8 5 19 12 8 19 8 5"/></svg></span>';
    $badge = '<span class="pfv-badge"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="5" width="14" height="14" rx="2"/><polygon points="22 7 16 12 22 17 22 7"/></svg>Vidéo' . ($label !== '' ? ' · ' . $e($label) : '') . '</span>';

    $idAttr = !empty($opts['id']) ? ' id="' . $e($opts['id']) . '"' : '';
    return '<div class="' . $cls . '"' . $idAttr . ' role="button" tabindex="0"' . $attrs
         . ' aria-label="' . $e('Lire la vidéo' . ($title !== '' ? ' : ' . $title : '')) . '"'
         . ' onclick="pfvOpen(this)" onkeydown="if(event.key===\'Enter\'||event.key===\' \'){event.preventDefault();pfvOpen(this)}">'
         . $inner . $play . $badge . '</div>';
}
}

if (!function_exists('pf_video_popup')) {
function pf_video_popup($opts = []) {
    static $done = false;
    if ($done) return;
    $done = true;
    $accent  = $opts['accent']  ?? '#e11d48';
    $accent2 = $opts['accent2'] ?? $accent;
    $font    = $opts['font']    ?? "-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif";
    $radius  = (int)($opts['radius'] ?? 14);
    ?>
<style>
:root{--pfv-accent:<?= $accent ?>;--pfv-accent2:<?= $accent2 ?>;--pfv-font:<?= $font ?>;--pfv-r:<?= $radius ?>px;}
/* ── Miniature dans la carte projet ── */
.pfv-prev{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;overflow:hidden;cursor:pointer;background:#000;color:#fff;font-family:var(--pfv-font);-webkit-tap-highlight-color:transparent;outline:none;}
.pfv-prev:focus-visible{box-shadow:inset 0 0 0 3px var(--pfv-accent);}
.pfv-bg{position:absolute;inset:-24px;background:center/cover no-repeat;filter:blur(22px) brightness(.55) saturate(1.2);transform:scale(1.1);}
.pfv-img{position:relative;z-index:1;width:100%;height:100%;object-fit:contain;display:block;transition:transform .5s ease;}
.pfv-prev.is-yt .pfv-img{height:auto;aspect-ratio:16/9;object-fit:cover;}  /* miniature YouTube 4:3 : on retire les bandes noires */
.pfv-vid{position:absolute;inset:0;width:100%;height:100%;object-fit:contain;background:#000;pointer-events:none;}
.pfv-ifr{position:absolute;inset:0;width:100%;height:100%;border:0;background:#000;pointer-events:none;}
.pfv-prev.no-thumb{background:linear-gradient(135deg,#1b1b24,#050507);}
.pfv-prev::after{content:'';position:absolute;inset:0;z-index:2;background:linear-gradient(180deg,rgba(0,0,0,.06) 40%,rgba(0,0,0,.5));transition:background .3s;pointer-events:none;}
.pfv-prev:hover::after{background:linear-gradient(180deg,rgba(0,0,0,0) 40%,rgba(0,0,0,.3));}
.pfv-prev:hover .pfv-img{transform:scale(1.04);}
.pfv-play{position:relative;z-index:3;width:64px;height:64px;border-radius:50%;background:var(--pfv-accent);display:flex;align-items:center;justify-content:center;box-shadow:0 8px 28px rgba(0,0,0,.55),0 0 0 6px rgba(255,255,255,.14);transition:transform .25s;flex-shrink:0;}
.pfv-play svg{width:28px;height:28px;fill:#fff;margin-left:3px;}
.pfv-prev:hover .pfv-play{transform:scale(1.1);}
.pfv-badge{position:absolute;z-index:3;left:12px;bottom:12px;display:inline-flex;align-items:center;gap:6px;max-width:calc(100% - 24px);font-size:.68rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:#fff;background:rgba(0,0,0,.6);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);padding:5px 11px;border-radius:50px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.pfv-badge svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2;flex-shrink:0;}
@media(max-width:520px){.pfv-play{width:54px;height:54px}.pfv-play svg{width:24px;height:24px}.pfv-badge{left:8px;bottom:8px;font-size:.62rem;padding:4px 9px}}

/* ── Popup ── */
.pfv-ov{position:fixed;inset:0;z-index:100000;display:none;align-items:center;justify-content:center;padding:12px;background:rgba(4,4,8,.86);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);font-family:var(--pfv-font);}
.pfv-ov.open{display:flex;animation:pfvFade .2s ease;}
@keyframes pfvFade{from{opacity:0}to{opacity:1}}
@keyframes pfvPop{from{opacity:0;transform:translateY(14px) scale(.97)}to{opacity:1;transform:none}}
.pfv-box{display:flex;flex-direction:column;max-width:100%;max-height:100%;background:#0d0d12;border:1px solid rgba(255,255,255,.1);border-radius:var(--pfv-r);box-shadow:0 30px 90px rgba(0,0,0,.7);overflow:hidden;animation:pfvPop .25s ease;}
.pfv-head{display:flex;align-items:center;gap:12px;padding:12px 14px 12px 18px;flex-shrink:0;border-bottom:1px solid rgba(255,255,255,.08);}
.pfv-title{flex:1;min-width:0;font-size:.95rem;font-weight:700;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.pfv-x{width:36px;height:36px;flex-shrink:0;border-radius:50%;border:1px solid rgba(255,255,255,.18);background:rgba(255,255,255,.06);color:#fff;font-size:1rem;line-height:1;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:.2s;}
.pfv-x:hover{background:var(--pfv-accent);border-color:var(--pfv-accent);}
.pfv-stage{display:flex;align-items:center;justify-content:center;flex-shrink:0;background:#000;padding:0;}
.pfv-player{position:relative;background:#000;max-width:100%;overflow:hidden;}
.pfv-player iframe,.pfv-player video{position:absolute;inset:0;width:100%;height:100%;border:0;background:#000;display:block;}
.pfv-player video{object-fit:contain;}
.pfv-load{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:#000;z-index:2;transition:opacity .3s;}
.pfv-load.off{opacity:0;pointer-events:none;}
.pfv-spin{width:38px;height:38px;border-radius:50%;border:3px solid rgba(255,255,255,.18);border-top-color:var(--pfv-accent);animation:pfvSpin .8s linear infinite;}
@keyframes pfvSpin{to{transform:rotate(360deg)}}
.pfv-fallback{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;padding:24px;text-align:center;color:#fff;background:#08080c center/cover no-repeat;}
.pfv-fallback::before{content:'';position:absolute;inset:0;background:rgba(0,0,0,.62);}
.pfv-fallback>*{position:relative;}
.pfv-fallback p{margin:0;font-size:.92rem;line-height:1.6;opacity:.9;max-width:340px;}
.pfv-foot{display:flex;flex-wrap:wrap;gap:8px;padding:12px 14px calc(12px + env(safe-area-inset-bottom,0px));flex-shrink:0;border-top:1px solid rgba(255,255,255,.08);justify-content:center;}
.pfv-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:10px 16px;border-radius:var(--pfv-r);border:1px solid rgba(255,255,255,.18);background:rgba(255,255,255,.07);color:#fff;font:700 .8rem/1 var(--pfv-font);letter-spacing:.02em;cursor:pointer;text-decoration:none;transition:.2s;white-space:nowrap;}
.pfv-btn svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex-shrink:0;}
.pfv-btn:hover{background:rgba(255,255,255,.16);border-color:rgba(255,255,255,.35);transform:translateY(-1px);}
.pfv-btn.main{background:var(--pfv-accent);border-color:var(--pfv-accent);}
.pfv-btn.main:hover{background:var(--pfv-accent2);border-color:var(--pfv-accent2);}
.pfv-btn[hidden]{display:none;}
@media(max-width:560px){
  .pfv-ov{padding:8px}
  .pfv-foot{gap:6px;padding:10px 10px calc(10px + env(safe-area-inset-bottom,0px))}
  .pfv-btn{flex:1 1 calc(50% - 6px);padding:11px 10px;font-size:.74rem}
}
</style>

<div class="pfv-ov" id="pfvOv" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="pfvTitle">
  <div class="pfv-box" id="pfvBox">
    <div class="pfv-head">
      <div class="pfv-title" id="pfvTitle">Vidéo</div>
      <button type="button" class="pfv-x" id="pfvX" aria-label="Fermer">✕</button>
    </div>
    <div class="pfv-stage" id="pfvStage">
      <div class="pfv-player" id="pfvPlayer"></div>
    </div>
    <div class="pfv-foot" id="pfvFoot">
      <a class="pfv-btn" id="pfvExt" href="#" target="_blank" rel="noopener" hidden>
        <svg viewBox="0 0 24 24"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
        <span id="pfvExtTxt">Ouvrir</span>
      </a>
      <button type="button" class="pfv-btn" id="pfvFs" hidden>
        <svg viewBox="0 0 24 24"><path d="M8 3H5a2 2 0 00-2 2v3M21 8V5a2 2 0 00-2-2h-3M3 16v3a2 2 0 002 2h3M16 21h3a2 2 0 002-2v-3"/></svg>
        Plein écran
      </button>
      <button type="button" class="pfv-btn" id="pfvCopy" hidden>
        <svg viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
        <span id="pfvCopyTxt">Copier le lien</span>
      </button>
      <button type="button" class="pfv-btn" id="pfvShare" hidden>
        <svg viewBox="0 0 24 24"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.6" y1="13.5" x2="15.4" y2="17.5"/><line x1="15.4" y1="6.5" x2="8.6" y2="10.5"/></svg>
        Partager
      </button>
      <button type="button" class="pfv-btn" id="pfvPh" hidden>
        <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
        <span id="pfvPhTxt">Photos</span>
      </button>
      <button type="button" class="pfv-btn main" id="pfvClose">
        <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        Fermer
      </button>
    </div>
  </div>
</div>

<script>
(function(){
  if(window.pfvOpen) return;
  var $=function(id){return document.getElementById(id);};
  var ov=$('pfvOv'),box=$('pfvBox'),stage=$('pfvStage'),player=$('pfvPlayer'),head=ov.querySelector('.pfv-head'),foot=$('pfvFoot');
  var st={ratio:16/9,title:'',url:'',photos:[],idx:-1,lastFocus:null,prevHtml:'',prevBody:'',timer:null,fixedH:0,minRatio:.4,maxRatio:2.4};

  function withParam(u,k,v){return u+(u.indexOf('?')>-1?'&':'?')+k+'='+v;}
  function playSrc(d){
    var s=d.src||'';
    switch(d.platform){
      case 'youtube':     return withParam(s,'autoplay','1')+'&playsinline=1';
      case 'vimeo':
      case 'dailymotion':
      case 'tiktok':      return withParam(s,'autoplay','1');
      case 'facebook':    return withParam(s,'autoplay','true');
      default:            return s;
    }
  }
  /* Format de départ selon la plateforme ; affiné ensuite avec la vraie miniature / les métadonnées de la vidéo */
  function baseRatio(d,img){
    var p=d.platform, v=d.vertical==='1';
    if(p==='tiktok') return 9/16;
    if(p==='instagram') return v?9/16:4/5;
    if(p==='youtube') return v?9/16:16/9;
    if(p==='vimeo'||p==='dailymotion') return 16/9;
    /* Facebook, Drive, autres : on lit les dimensions de la miniature si elle est chargée */
    if(img && img.naturalWidth>50 && img.naturalHeight>50) return img.naturalWidth/img.naturalHeight;
    return v?9/16:16/9;
  }
  function clamp(r){return Math.max(st.minRatio,Math.min(st.maxRatio,r));}

  function fit(){
    if(!ov.classList.contains('open')) return;
    var vw=window.innerWidth, vh=window.innerHeight, pad=vw<=560?16:24;
    var maxBoxW=Math.min(vw-pad,1180);
    var chrome=head.offsetHeight+foot.offsetHeight+2;
    var maxH=Math.max(180,vh-pad-chrome);
    var w,h;
    if(st.fixedH){ h=Math.min(st.fixedH,maxH); w=Math.min(maxBoxW,Math.max(300,h*1.2)); }
    else{
      w=maxBoxW; h=w/st.ratio;
      if(h>maxH){h=maxH;w=h*st.ratio;}
      if(w<260){w=Math.min(260,maxBoxW);h=w/st.ratio; if(h>maxH)h=maxH;}
    }
    player.style.width=Math.round(w)+'px';
    player.style.height=Math.round(h)+'px';
    /* le cadre ne descend pas sous une largeur où les boutons restent lisibles */
    box.style.width=Math.round(Math.max(w,Math.min(maxBoxW,vw<=560?maxBoxW:460)))+'px';
    /* les boutons peuvent passer à la ligne : on recalcule une fois avec la vraie hauteur */
    var c2=head.offsetHeight+foot.offsetHeight+2;
    if(c2!==chrome && !st.fixedH){
      var mh=Math.max(180,vh-pad-c2);
      if(h>mh){h=mh;w=h*st.ratio;player.style.width=Math.round(w)+'px';player.style.height=Math.round(h)+'px';}
    }
  }

  function hideLoad(){var l=player.querySelector('.pfv-load');if(l)l.classList.add('off');if(st.timer){clearTimeout(st.timer);st.timer=null;}}

  function absUrl(u){try{return new URL(u,location.href).href;}catch(e){return u;}}
  function icon(path){return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'+path+'</svg>';}

  window.pfvOpen=function(el){
    var d=el.dataset||{};
    var img=el.querySelector('.pfv-img');
    st.title=d.title||'';
    st.idx=parseInt(d.idx,10); if(isNaN(st.idx)) st.idx=-1;
    try{st.photos=JSON.parse(d.photos||'[]')||[];}catch(e){st.photos=[];}
    var isFile=d.type==='video';
    st.url=isFile?absUrl(d.src):(d.url||'');
    st.fixedH=0;
    st.ratio=clamp(baseRatio(d,img));
    st.lastFocus=el;

    $('pfvTitle').textContent=st.title||'Vidéo';
    player.innerHTML='';
    var load=document.createElement('div');load.className='pfv-load';load.innerHTML='<span class="pfv-spin"></span>';

    var canEmbed=isFile||(d.src&&d.platform!=='autre');
    if(isFile){
      var v=document.createElement('video');
      v.src=d.src;v.controls=true;v.autoplay=true;v.playsInline=true;v.setAttribute('playsinline','');v.preload='auto';
      v.addEventListener('loadedmetadata',function(){
        if(v.videoWidth>0&&v.videoHeight>0){st.ratio=clamp(v.videoWidth/v.videoHeight);fit();}
      });
      v.addEventListener('loadeddata',hideLoad);
      v.addEventListener('error',function(){hideLoad();showFallback(d,'Cette vidéo ne peut pas être lue ici.');});
      player.appendChild(v);
      var pp=v.play(); if(pp&&pp.catch) pp.catch(function(){});
    }else if(canEmbed){
      var f=document.createElement('iframe');
      f.setAttribute('allow','autoplay; clipboard-write; encrypted-media; picture-in-picture; fullscreen');
      f.setAttribute('allowfullscreen','');
      f.setAttribute('referrerpolicy','no-referrer-when-downgrade');
      f.setAttribute('title',st.title||'Vidéo');
      if(d.platform==='instagram') f.setAttribute('scrolling','auto'); else f.setAttribute('scrolling','no');
      f.addEventListener('load',hideLoad);
      f.src=playSrc(d);
      player.appendChild(f);
    }else{
      showFallback(d,'Cette vidéo s\u2019ouvre directement sur son site d\u2019origine.');
    }
    if(player.firstChild&&canEmbed){player.appendChild(load);st.timer=setTimeout(hideLoad,9000);}

    /* Boutons du bas */
    var ext=$('pfvExt');
    if(st.url){
      ext.href=st.url;ext.hidden=false;
      $('pfvExtTxt').textContent=d.label?('Ouvrir sur '+d.label):'Ouvrir la vidéo';
    }else{ext.hidden=true;}
    $('pfvCopy').hidden=!st.url;
    $('pfvCopyTxt').textContent='Copier le lien';
    $('pfvShare').hidden=!(st.url&&navigator.share);
    $('pfvFs').hidden=!(canEmbed&&(document.fullscreenEnabled||document.webkitFullscreenEnabled));
    var ph=$('pfvPh');
    if(st.photos.length){ph.hidden=false;$('pfvPhTxt').textContent='Photos ('+st.photos.length+')';}else{ph.hidden=true;}

    st.prevHtml=document.documentElement.style.overflow;st.prevBody=document.body.style.overflow;
    document.documentElement.style.overflow='hidden';document.body.style.overflow='hidden';
    ov.classList.add('open');ov.setAttribute('aria-hidden','false');
    fit();
    setTimeout(function(){var c=$('pfvClose');if(c)c.focus({preventScroll:true});},30);
  };

  function showFallback(d,msg){
    player.innerHTML='';
    var fb=document.createElement('div');fb.className='pfv-fallback';
    if(d.thumb) fb.style.backgroundImage='url("'+d.thumb.replace(/"/g,'%22')+'")';
    var p=document.createElement('p');p.textContent=msg;fb.appendChild(p);
    if(st.url){
      var a=document.createElement('a');a.className='pfv-btn main';a.href=st.url;a.target='_blank';a.rel='noopener';
      a.innerHTML=icon('<path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>')+'<span></span>';
      a.querySelector('span').textContent=d.label?('Voir sur '+d.label):'Voir la vidéo';
      fb.appendChild(a);
    }
    player.appendChild(fb);
    st.ratio=16/9;fit();
  }

  window.pfvClose=function(){
    if(!ov.classList.contains('open')) return;
    if(document.fullscreenElement&&document.exitFullscreen){try{document.exitFullscreen();}catch(e){}}
    ov.classList.remove('open');ov.setAttribute('aria-hidden','true');
    if(st.timer){clearTimeout(st.timer);st.timer=null;}
    var v=player.querySelector('video');if(v){try{v.pause();}catch(e){} v.removeAttribute('src');v.load();}
    player.innerHTML='';   /* coupe aussi le son des lecteurs intégrés */
    document.documentElement.style.overflow=st.prevHtml||'';document.body.style.overflow=st.prevBody||'';
    if(st.lastFocus&&st.lastFocus.focus){try{st.lastFocus.focus({preventScroll:true});}catch(e){}}
  };

  $('pfvX').addEventListener('click',window.pfvClose);
  $('pfvClose').addEventListener('click',window.pfvClose);
  ov.addEventListener('click',function(e){if(e.target===ov)window.pfvClose();});
  document.addEventListener('keydown',function(e){
    if(!ov.classList.contains('open')) return;
    if(e.key==='Escape'){e.preventDefault();e.stopPropagation();window.pfvClose();}
  },true);
  window.addEventListener('resize',fit);
  window.addEventListener('orientationchange',function(){setTimeout(fit,200);});

  $('pfvCopy').addEventListener('click',function(){
    var done=function(){var t=$('pfvCopyTxt');t.textContent='Lien copié ✓';setTimeout(function(){t.textContent='Copier le lien';},1800);};
    if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(st.url).then(done,function(){legacyCopy(st.url);done();});}
    else{legacyCopy(st.url);done();}
  });
  function legacyCopy(t){
    var a=document.createElement('textarea');a.value=t;a.setAttribute('readonly','');a.style.cssText='position:fixed;left:-9999px;top:0;opacity:0';
    document.body.appendChild(a);a.select();try{document.execCommand('copy');}catch(e){} document.body.removeChild(a);
  }
  $('pfvShare').addEventListener('click',function(){
    if(navigator.share){navigator.share({title:st.title||document.title,url:st.url}).catch(function(){});}
  });
  $('pfvFs').addEventListener('click',function(){
    var t=player.querySelector('video')||player.querySelector('iframe')||player;
    var rq=t.requestFullscreen||t.webkitRequestFullscreen||t.webkitEnterFullscreen;
    if(rq){try{var r=rq.call(t);if(r&&r.catch)r.catch(function(){});}catch(e){}}
  });
  $('pfvPh').addEventListener('click',function(){
    var photos=st.photos.slice(),title=st.title,idx=st.idx;
    window.pfvClose();
    if(typeof window.pfvOnPhotos==='function') window.pfvOnPhotos(photos,title,idx);
  });
})();
</script>
<?php
}
}
