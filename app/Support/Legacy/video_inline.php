<?php
/**
 * Lecture vidéo DIRECTE des portfolios (sans popup) — projets réalisés et témoignages.
 *
 *  1) pf_video_inline_card($info, $opts) -> HTML de la miniature + bouton lecture centré.
 *       $info = pf_video_info($url). Le parent doit être en position:relative avec une taille (la carte le remplit).
 *       $opts : title, id (id HTML pour un bouton "Vidéo" externe), thumb (image imposée, ex. photo du client),
 *               contain (bool, force l'affichage de la miniature entière), badge (bool), size ('sm' = bouton plus petit)
 *  2) pf_video_inline_assets($opts)      -> CSS + JS (à appeler UNE fois, en bas de page).
 *       $opts : accent, accent2 (couleurs CSS), tall_parents (sélecteur du parent à agrandir pour les vidéos verticales)
 *  Au clic : la vidéo se lit à l'emplacement de la miniature (iframe / <video>), une seule à la fois.
 *  Fonction JS : pfiPlay(element)  — lecture sur place (clic sur la miniature)
 *               pfiPopup(element) — popup vidéo, réservé au bouton « Vidéo » : onclick="pfiPopup(document.getElementById('pfi-0'))"
 */
require_once __DIR__ . '/video_embed.php';
require_once __DIR__ . '/video_btn_popup.php';

if (!function_exists('pf_video_inline_card')) {
function pf_video_inline_card($info, $o = []) {
    if (!$info) return '';
    $e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES);
    $pf     = (string)($info['platform'] ?? 'autre');
    $isFile = ($info['type'] ?? '') === 'video';
    $vert   = !empty($info['vertical']);
    $thumb  = (string)($o['thumb'] ?? '');
    $fromVideo = ($thumb === '');
    if ($thumb === '') $thumb = pf_video_thumb($info);
    $contain = array_key_exists('contain', $o) ? (bool)$o['contain'] : ($fromVideo && ($vert || $pf === 'drive'));
    $label  = pf_video_platform_label($pf);

    $cls = 'pfi' . (($o['size'] ?? '') === 'sm' ? ' pfi-sm' : '');
    $inner = '';
    if ($thumb !== '') {
        if ($contain) $cls .= ' is-contain';
        $inner .= '<span class="pfi-bg"></span>'
                . '<img class="pfi-img" src="' . $e($thumb) . '" alt="" loading="lazy" referrerpolicy="no-referrer" draggable="false"'
                . ' onerror="this.style.display=\'none\';var p=this.parentNode;p.classList.add(\'no-thumb\');var b=p.querySelector(\'.pfi-bg\');if(b)b.style.display=\'none\'">';
    } elseif ($isFile) {
        $inner .= '<video class="pfi-file" data-src="' . $e($info['src']) . '" muted playsinline preload="none" tabindex="-1" aria-hidden="true"></video>';
    } else {
        $cls .= ' no-thumb';
    }

    $data = [
        'src' => (string)($info['src'] ?? ''), 'type' => $isFile ? 'video' : 'iframe', 'platform' => $pf,
        'vertical' => $vert ? '1' : '0', 'url' => (string)($info['url'] ?? ''), 'label' => $label,
    ];
    $attrs = '';
    foreach ($data as $k => $v) $attrs .= ' data-' . $k . '="' . $e($v) . '"';
    $idAttr = !empty($o['id']) ? ' id="' . $e($o['id']) . '"' : '';
    $title  = (string)($o['title'] ?? '');

    $play  = '<span class="pfi-play"><svg viewBox="0 0 24 24" aria-hidden="true"><polygon points="7 4 20 12 7 20 7 4"/></svg></span>';
    $badge = !empty($o['badge'])
        ? '<span class="pfi-badge">Vidéo' . ($label !== '' ? ' · ' . $e($label) : '') . '</span>' : '';

    return '<div class="' . $cls . '"' . $idAttr . ' role="button" tabindex="0"' . $attrs
         . ' aria-label="' . $e('Lire la vidéo' . ($title !== '' ? ' : ' . $title : '')) . '"'
         . ' onclick="pfiPlay(this)" onkeydown="if(event.target===this&&(event.key===\'Enter\'||event.key===\' \')){event.preventDefault();pfiPlay(this)}">'
         . $inner . $play . $badge . '</div>';
}
}

if (!function_exists('pf_video_inline_assets')) {
function pf_video_inline_assets($opts = []) {
    static $done = false;
    if ($done) return;
    $done = true;
    $accent  = $opts['accent']  ?? '#e11d48';
    $accent2 = $opts['accent2'] ?? $accent;
    $tall    = $opts['tall_css'] ?? '';   // CSS supplémentaire pour agrandir le cadre d'une vidéo verticale (classe .pfi-tall sur le parent)
    ?>
<style>
:root{--pfi-accent:<?= $accent ?>;--pfi-accent2:<?= $accent2 ?>;}
.pfi{position:absolute;inset:0;overflow:hidden;cursor:pointer;background:#000;outline:none;-webkit-tap-highlight-color:transparent;}
.pfi:focus-visible{box-shadow:inset 0 0 0 3px var(--pfi-accent);}
.pfi.no-thumb{background:linear-gradient(135deg,#1b1b24,#050507);}
.pfi-bg{position:absolute;inset:-24px;background:center/cover no-repeat;filter:blur(22px) brightness(.55) saturate(1.2);transform:scale(1.1);}
.pfi-img{position:absolute;inset:0;width:100%;height:100%;max-width:none;object-fit:cover;display:block;transition:transform .5s ease;}
.pfi.is-contain .pfi-img{object-fit:contain;}
.pfi-file{position:absolute;inset:0;width:100%;height:100%;object-fit:contain;background:#000;pointer-events:none;}
.pfi::after{content:'';position:absolute;inset:0;z-index:2;background:linear-gradient(180deg,rgba(0,0,0,.05) 40%,rgba(0,0,0,.45));transition:background .3s;pointer-events:none;}
.pfi:hover::after{background:linear-gradient(180deg,rgba(0,0,0,0) 40%,rgba(0,0,0,.25));}
.pfi:hover .pfi-img{transform:scale(1.04);}
/* Bouton lecture : centré pile au milieu du cadre, indépendamment de l'image */
.pfi-play{position:absolute;z-index:3;top:50%;left:50%;width:64px;height:64px;margin:-32px 0 0 -32px;border-radius:50%;background:var(--pfi-accent);display:flex;align-items:center;justify-content:center;box-shadow:0 8px 28px rgba(0,0,0,.5),0 0 0 6px rgba(255,255,255,.14);transition:transform .25s,background .2s;}
.pfi-play svg{width:26px;height:26px;fill:#fff;margin-left:3px;display:block;}
.pfi:hover .pfi-play{transform:scale(1.1);background:var(--pfi-accent2);}
.pfi-sm .pfi-play{width:48px;height:48px;margin:-24px 0 0 -24px;box-shadow:0 6px 20px rgba(0,0,0,.45),0 0 0 4px rgba(255,255,255,.14);}
.pfi-sm .pfi-play svg{width:20px;height:20px;}
.pfi-badge{position:absolute;z-index:3;left:12px;bottom:12px;max-width:calc(100% - 24px);font-size:.68rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#fff;background:rgba(0,0,0,.55);padding:5px 12px;border-radius:50px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.pfi.playing{cursor:default;background:#000;}
.pfi.playing::after{display:none;}
.pfi-stage{position:absolute;inset:0;z-index:4;display:flex;align-items:center;justify-content:center;background:#000;}
.pfi-stage::before{content:'';position:absolute;top:50%;left:50%;width:34px;height:34px;margin:-17px 0 0 -17px;border-radius:50%;border:3px solid rgba(255,255,255,.2);border-top-color:var(--pfi-accent);animation:pfiSpin .8s linear infinite;}
@keyframes pfiSpin{to{transform:rotate(360deg)}}
.pfi-stage iframe,.pfi-stage video{position:relative;z-index:1;width:100%;height:100%;max-width:none;border:0;background:transparent;display:block;}
.pfi-stage video{object-fit:contain;background:#000;}
.pfi-stage.is-vert iframe{width:auto;max-width:100%;aspect-ratio:9/16;}
.pfi-stage.is-insta iframe{width:min(100%,420px);aspect-ratio:auto;}
@media(max-width:520px){.pfi-play{width:54px;height:54px;margin:-27px 0 0 -27px;}.pfi-play svg{width:22px;height:22px;}.pfi-badge{left:8px;bottom:8px;font-size:.62rem;padding:4px 9px;}}
<?= $tall ?>
</style>
<script>
/* Lecture directe : au clic, la vidéo se lit à l'emplacement de la miniature (pas de popup). */
(function(){
  if(window.pfiPlay) return;
  function withParam(u,k,v){return u+(u.indexOf('?')>-1?'&':'?')+k+'='+v;}
  function playSrc(d){
    var s=d.src||'';
    switch(d.platform){
      case 'youtube':  return withParam(s,'autoplay','1')+'&playsinline=1';
      case 'vimeo': case 'dailymotion': case 'tiktok': return withParam(s,'autoplay','1');
      case 'facebook': return withParam(s,'autoplay','true');
      default: return s;
    }
  }
  function stop(el){
    if(!el||!el.classList.contains('playing')) return;
    var v=el.querySelector('video'); if(v){try{v.pause();}catch(e){}}
    el.innerHTML=el._pfiHtml||''; el.classList.remove('playing');
    el.setAttribute('role','button'); el.setAttribute('tabindex','0');
    var par=el.parentNode; if(par&&par.classList) par.classList.remove('pfi-tall');
  }
  window.pfiPlay=function(el){
    if(!el||el.classList.contains('playing')) return;
    var d=el.dataset||{}, isFile=d.type==='video', vert=d.vertical==='1';
    /* lien non intégrable (plateforme inconnue, lien court non résolu) : on l'ouvre sur son site */
    if(!isFile&&(!d.src||d.platform==='autre')){ if(d.url) window.open(d.url,'_blank','noopener'); return; }
    document.querySelectorAll('.pfi.playing').forEach(stop);   /* une seule vidéo à la fois */
    if(window.phVideo) phVideo.preparer(el);
    var mini=el.querySelector('.pfi-img'), pret=el.querySelector('.pfi-file');
    el._pfiHtml=el.innerHTML;
    var stage=document.createElement('div');
    stage.className='pfi-stage'+(vert?' is-vert':'')+(d.platform==='instagram'?' is-insta':'');
    if(isFile){
      var v=pret||document.createElement('video');   /* le fichier déjà entamé pour l'aperçu continue, sans repartir de zéro */
      if(!pret) v.src=d.src; else {v.className='';v.muted=false;v.removeAttribute('aria-hidden');v.removeAttribute('tabindex');try{v.currentTime=0;}catch(e){}}
      v.controls=true; v.autoplay=true; v.playsInline=true; v.setAttribute('playsinline','');
      stage.appendChild(v);
    }else{
      var f=document.createElement('iframe');
      f.setAttribute('allow','autoplay; clipboard-write; encrypted-media; picture-in-picture; fullscreen');
      f.setAttribute('allowfullscreen','');
      f.setAttribute('referrerpolicy','no-referrer-when-downgrade');
      f.setAttribute('title','Vidéo');
      f.setAttribute('scrolling',d.platform==='instagram'?'auto':'no');
      f.src=playSrc(d);
      stage.appendChild(f);
    }
    if(mini&&mini.naturalWidth){stage.style.background='#000 url("'+mini.currentSrc+'") center/'+(vert?'contain':'cover')+' no-repeat';}   /* la miniature reste visible pendant le chargement */
    el.innerHTML=''; el.appendChild(stage);
    el.classList.add('playing'); el.removeAttribute('role'); el.removeAttribute('tabindex');
    var par=el.parentNode; if(par&&par.classList&&vert) par.classList.add('pfi-tall');
    if(isFile){var pp=stage.firstChild.play(); if(pp&&pp.catch) pp.catch(function(){});}
  };

  window.pfiStopAll=function(){ document.querySelectorAll('.pfi.playing').forEach(stop); };
})();
</script>
<script src="<?= defined('BASE_PATH') ? BASE_PATH : '' ?>/js/ph-video.js?v=<?= (int) @filemtime(public_path('js/ph-video.js')) ?>" defer></script>
<?php
    pf_video_btn_popup_assets();
}
}
