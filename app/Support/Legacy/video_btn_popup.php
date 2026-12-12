<?php
/**
 * Popup vidéo des portfolios — réservé au bouton « Vidéo ».
 *   onclick="pfiPopup(document.getElementById('ID-DE-LA-CARTE-VIDEO'))"
 * La carte vidéo (data-src / data-type / data-platform / data-vertical / data-url) reste lisible sur place
 * quand on clique dessus : seul le bouton « Vidéo » ouvre ce popup.
 * À appeler UNE fois (déjà fait par pf_video_inline_assets) : pf_video_btn_popup_assets();
 */
if (!function_exists('pf_video_btn_popup_assets')) {
function pf_video_btn_popup_assets() {
    static $done = false;
    if ($done) return;
    $done = true;
    ?>
<style>
/* Popup vidéo : s'ouvre UNIQUEMENT depuis le bouton « Vidéo » (pfiPopup) */
.pfim{position:fixed;inset:0;z-index:2147483200;display:none;align-items:center;justify-content:center;padding:20px;background:rgba(6,6,10,.92);-webkit-backdrop-filter:blur(6px);backdrop-filter:blur(6px);opacity:0;transition:opacity .22s ease;}
.pfim.open{display:flex;}.pfim.show{opacity:1;}
.pfim-box{position:relative;width:min(94vw,1000px);aspect-ratio:16/9;max-height:86vh;background:#000;border-radius:14px;overflow:hidden;box-shadow:0 24px 80px rgba(0,0,0,.65);transform:scale(.95);transition:transform .25s cubic-bezier(.2,.8,.2,1);}
.pfim.show .pfim-box{transform:scale(1);}
.pfim-box.is-vert{aspect-ratio:9/16;width:auto;height:min(86vh,760px);max-width:94vw;}
.pfim-box.is-insta{aspect-ratio:auto;width:min(94vw,460px);height:min(86vh,720px);}
.pfim-box iframe,.pfim-box video{position:absolute;inset:0;width:100%;height:100%;border:0;background:#000;display:block;}
.pfim-box video{object-fit:contain;}
.pfim-x{position:fixed;top:14px;right:14px;z-index:2;width:42px;height:42px;border-radius:50%;border:0;cursor:pointer;background:rgba(255,255,255,.95);color:#111;font:700 22px/1 system-ui,sans-serif;display:flex;align-items:center;justify-content:center;box-shadow:0 4px 16px rgba(0,0,0,.45);}
.pfim-x:hover{background:#fff;transform:scale(1.07);}
</style>
<script>
(function(){
  if(window.pfiPopup) return;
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

  /* ── Popup : uniquement via le bouton « Vidéo ». Un clic sur la miniature, lui, lit la vidéo sur place. ── */
  var pop=null, popBox=null, popPrevOverflow='';
  function buildPop(){
    if(pop) return;
    pop=document.createElement('div'); pop.className='pfim'; pop.setAttribute('role','dialog'); pop.setAttribute('aria-modal','true'); pop.setAttribute('aria-label','Vidéo');
    var x=document.createElement('button'); x.type='button'; x.className='pfim-x'; x.setAttribute('aria-label','Fermer'); x.innerHTML='&times;';
    popBox=document.createElement('div'); popBox.className='pfim-box';
    pop.appendChild(x); pop.appendChild(popBox); document.body.appendChild(pop);
    x.addEventListener('click',closePop);
    pop.addEventListener('click',function(e){ if(e.target===pop) closePop(); });
    document.addEventListener('keydown',function(e){ if(e.key==='Escape') closePop(); });
  }
  function closePop(){
    if(!pop||!pop.classList.contains('open')) return;
    pop.classList.remove('show'); document.body.style.overflow=popPrevOverflow;
    setTimeout(function(){ pop.classList.remove('open'); if(popBox){ var v=popBox.querySelector('video'); if(v){try{v.pause();}catch(e){}} popBox.innerHTML=''; } },220);
  }
  window.pfiPopup=function(el){
    if(!el) return;
    var d=el.dataset||{}, isFile=d.type==='video', vert=d.vertical==='1';
    if(!isFile&&(!d.src||d.platform==='autre')){ if(d.url) window.open(d.url,'_blank','noopener'); return; }
    if(window.pfiStopAll) window.pfiStopAll(); if(window.dkStopAll) window.dkStopAll();   /* coupe une lecture éventuelle sur la page */
    buildPop(); popBox.innerHTML='';
    popBox.className='pfim-box'+(vert?' is-vert':'')+(d.platform==='instagram'?' is-insta':'');
    if(isFile){
      var v=document.createElement('video'); v.src=d.src; v.controls=true; v.autoplay=true; v.playsInline=true; v.setAttribute('playsinline','');
      popBox.appendChild(v); var pp=v.play(); if(pp&&pp.catch) pp.catch(function(){});
    }else{
      var f=document.createElement('iframe');
      f.setAttribute('allow','autoplay; clipboard-write; encrypted-media; picture-in-picture; fullscreen');
      f.setAttribute('allowfullscreen',''); f.setAttribute('referrerpolicy','no-referrer-when-downgrade'); f.setAttribute('title','Vidéo');
      f.src=playSrc(d); popBox.appendChild(f);
    }
    popPrevOverflow=document.body.style.overflow; document.body.style.overflow='hidden';
    pop.classList.add('open'); requestAnimationFrame(function(){ pop.classList.add('show'); });
  };
})();
</script>
<?php
}
}
