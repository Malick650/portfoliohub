<?php
/**
 * Agrandissement des photos de témoignages (tous les modèles).
 * Clic sur la photo d'un témoignage => pop-up avec la photo en grand.
 * Autonome (CSS + HTML + JS) : à inclure une fois, juste avant </body>.
 * Les images placées dans une carte vidéo (miniature de lecture) sont ignorées :
 * leur clic continue de lancer la vidéo.
 */
?>
<style>
.tzm-zoomable{cursor:zoom-in}
.tzm-overlay{position:fixed;inset:0;z-index:2147483000;display:none;align-items:center;justify-content:center;
  padding:24px;background:rgba(10,10,15,.88);-webkit-backdrop-filter:blur(6px);backdrop-filter:blur(6px);
  opacity:0;transition:opacity .22s ease}
.tzm-overlay.tzm-open{display:flex}
.tzm-overlay.tzm-show{opacity:1}
.tzm-box{position:relative;max-width:min(92vw,900px);max-height:90vh;display:flex;flex-direction:column;align-items:center;gap:12px;
  transform:scale(.94);transition:transform .25s cubic-bezier(.2,.8,.2,1)}
.tzm-overlay.tzm-show .tzm-box{transform:scale(1)}
.tzm-img{display:block;max-width:100%;max-height:80vh;width:auto;height:auto;object-fit:contain;border-radius:14px;
  background:#fff;box-shadow:0 20px 70px rgba(0,0,0,.55)}
.tzm-cap{color:#fff;font:600 .95rem/1.3 system-ui,-apple-system,Segoe UI,Roboto,sans-serif;text-align:center;
  text-shadow:0 1px 6px rgba(0,0,0,.6)}
.tzm-close{position:absolute;top:-14px;right:-14px;width:38px;height:38px;border-radius:50%;border:0;cursor:pointer;
  background:#fff;color:#111;font:700 22px/1 system-ui,sans-serif;display:flex;align-items:center;justify-content:center;
  box-shadow:0 4px 16px rgba(0,0,0,.4)}
.tzm-close:hover{background:#eee}
@media (max-width:600px){.tzm-overlay{padding:14px}.tzm-close{top:-10px;right:-6px}}
</style>
<div class="tzm-overlay" id="tzmOverlay" role="dialog" aria-modal="true" aria-label="Photo agrandie">
  <div class="tzm-box">
    <button type="button" class="tzm-close" id="tzmClose" aria-label="Fermer">&times;</button>
    <img class="tzm-img" id="tzmImg" src="" alt="">
    <div class="tzm-cap" id="tzmCap"></div>
  </div>
</div>
<script>
(function () {
  var ov = document.getElementById('tzmOverlay'), im = document.getElementById('tzmImg'),
      cap = document.getElementById('tzmCap'), prevOverflow = '';
  if (!ov) return;
  var SKIP = '[class*="media"],[class*="pfi"],video,button,a,iframe';

  function eligible(img) {
    return img && img.tagName === 'IMG' && img.closest('#temoignages') && !img.closest(SKIP) && img.getAttribute('src');
  }
  // Marque les photos cliquables (curseur loupe + accessibilité clavier)
  document.querySelectorAll('#temoignages img').forEach(function (img) {
    if (!eligible(img)) return;
    img.classList.add('tzm-zoomable');
    img.setAttribute('tabindex', '0');
    img.setAttribute('role', 'button');
    img.setAttribute('title', 'Agrandir la photo');
  });

  function openZoom(img) {
    im.src = img.currentSrc || img.src;
    im.alt = img.alt || '';
    cap.textContent = img.alt || '';
    prevOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    ov.classList.add('tzm-open');
    requestAnimationFrame(function () { ov.classList.add('tzm-show'); });
  }
  function closeZoom() {
    if (!ov.classList.contains('tzm-open')) return;
    ov.classList.remove('tzm-show');
    document.body.style.overflow = prevOverflow;
    setTimeout(function () { ov.classList.remove('tzm-open'); im.src = ''; }, 220);
  }

  document.addEventListener('click', function (e) {
    var img = e.target.closest && e.target.closest('img');
    if (img && eligible(img)) { e.preventDefault(); e.stopPropagation(); openZoom(img); }
  }, true);
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { closeZoom(); return; }
    if ((e.key === 'Enter' || e.key === ' ') && document.activeElement && document.activeElement.classList.contains('tzm-zoomable')) {
      e.preventDefault(); openZoom(document.activeElement);
    }
  });
  ov.addEventListener('click', function (e) { if (e.target !== im) closeZoom(); });
  document.getElementById('tzmClose').addEventListener('click', closeZoom);
})();
</script>
