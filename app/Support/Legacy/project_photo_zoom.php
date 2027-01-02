<?php
/**
 * Photos de projets : un clic sur la photo ouvre un pop-up (galerie agrandie) — tous les modèles.
 * Autonome (CSS + HTML + JS), à inclure UNE fois avant </body>. Utilise $portfolio['projets'].
 * Ignorés (comportement d'origine conservé) : miniatures vidéo, boutons, liens, et toute photo
 * déjà placée dans un élément avec son propre onclick (ex. galerie/lightbox existante du modèle).
 */
$__pzmData = [];
foreach ((array)($portfolio['projets'] ?? []) as $__pzmP) {
    $__pzmL = [];
    foreach ((array)($__pzmP['photos'] ?? []) as $__pzmPh) {
        if (is_string($__pzmPh) && trim($__pzmPh) !== '') $__pzmL[] = '/' . ltrim($__pzmPh, '/');
    }
    $__pzmData[] = ['t' => (string)($__pzmP['titre'] ?? ''), 'p' => $__pzmL];
}
?>
<style>
.pzm-zoomable{cursor:zoom-in}
.pzm-overlay{position:fixed;inset:0;z-index:2147483100;display:none;align-items:center;justify-content:center;padding:24px;
  background:rgba(10,10,15,.92);-webkit-backdrop-filter:blur(6px);backdrop-filter:blur(6px);opacity:0;transition:opacity .22s ease}
.pzm-overlay.pzm-open{display:flex}.pzm-overlay.pzm-show{opacity:1}
.pzm-stage{position:relative;max-width:min(94vw,1100px);max-height:90vh;display:flex;flex-direction:column;align-items:center;gap:12px;
  transform:scale(.95);transition:transform .25s cubic-bezier(.2,.8,.2,1)}
.pzm-overlay.pzm-show .pzm-stage{transform:scale(1)}
.pzm-img{display:block;max-width:100%;max-height:80vh;width:auto;height:auto;object-fit:contain;border-radius:12px;box-shadow:0 20px 70px rgba(0,0,0,.6);background:#111;user-select:none;-webkit-user-drag:none}
.pzm-cap{color:#fff;font:600 .92rem/1.3 system-ui,-apple-system,Segoe UI,Roboto,sans-serif;text-align:center;text-shadow:0 1px 6px rgba(0,0,0,.6)}
.pzm-btn{position:fixed;width:44px;height:44px;border-radius:50%;border:0;cursor:pointer;background:rgba(255,255,255,.95);color:#111;
  display:flex;align-items:center;justify-content:center;font:700 22px/1 system-ui,sans-serif;box-shadow:0 4px 16px rgba(0,0,0,.4);z-index:2}
.pzm-btn:hover{background:#fff;transform:scale(1.07)}
.pzm-close{top:16px;right:16px}.pzm-prev{left:16px;top:50%;margin-top:-22px}.pzm-next{right:16px;top:50%;margin-top:-22px}
.pzm-overlay.pzm-single .pzm-prev,.pzm-overlay.pzm-single .pzm-next,.pzm-overlay.pzm-single .pzm-count{display:none}
.pzm-count{position:fixed;bottom:18px;left:50%;transform:translateX(-50%);color:#fff;font:600 .875rem system-ui,sans-serif;background:rgba(0,0,0,.55);padding:5px 14px;border-radius:50px}
@media (max-width:600px){.pzm-overlay{padding:10px}.pzm-prev{left:8px}.pzm-next{right:8px}.pzm-btn{width:40px;height:40px}}
</style>
<div class="pzm-overlay" id="pzmOverlay" role="dialog" aria-modal="true" aria-label="Photos du projet">
  <button type="button" class="pzm-btn pzm-close" id="pzmClose" aria-label="Fermer">&times;</button>
  <button type="button" class="pzm-btn pzm-prev" id="pzmPrev" aria-label="Photo précédente">&#8249;</button>
  <button type="button" class="pzm-btn pzm-next" id="pzmNext" aria-label="Photo suivante">&#8250;</button>
  <div class="pzm-stage"><img class="pzm-img" id="pzmImg" src="" alt="" draggable="false"><div class="pzm-cap" id="pzmCap"></div></div>
  <div class="pzm-count" id="pzmCount"></div>
</div>
<script>
(function () {
  var PROJ = <?= json_encode($__pzmData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  var ov = document.getElementById('pzmOverlay'); if (!ov) return;
  var im = document.getElementById('pzmImg'), cap = document.getElementById('pzmCap'), cnt = document.getElementById('pzmCount');
  var cur = null, idx = 0, prevOverflow = '';
  var SKIP = '[class*="pfi"],video,iframe,button,a,[class*="modal"],[class*="lightbox"],[class*="lbox"],[id*="lightbox"],[id*="lbox"],[class*="popup"],.pzm-overlay,.tzm-overlay,[onclick]';

  function path(u) { try { return decodeURIComponent(new URL(u, location.href).pathname); } catch (e) { return String(u || ''); } }
  function find(img) {
    var src = path(img.currentSrc || img.src); if (!src) return null;
    for (var i = 0; i < PROJ.length; i++) {
      var list = PROJ[i].p;
      for (var j = 0; j < list.length; j++) {
        var pp = path(list[j]);
        if (src === pp || src.slice(-pp.length) === pp) return { proj: PROJ[i], idx: j };
      }
    }
    return null;
  }
  function eligible(img) { return img && img.tagName === 'IMG' && !img.closest(SKIP) && find(img); }

  function show() {
    var list = cur.p; im.src = list[idx]; im.alt = cur.t || '';
    cap.textContent = cur.t || ''; cnt.textContent = (idx + 1) + ' / ' + list.length;
    ov.classList.toggle('pzm-single', list.length < 2);
  }
  function openZoom(found) {
    cur = found.proj; idx = found.idx; show();
    prevOverflow = document.body.style.overflow; document.body.style.overflow = 'hidden';
    ov.classList.add('pzm-open'); requestAnimationFrame(function () { ov.classList.add('pzm-show'); });
  }
  function closeZoom() {
    if (!ov.classList.contains('pzm-open')) return;
    ov.classList.remove('pzm-show'); document.body.style.overflow = prevOverflow;
    setTimeout(function () { ov.classList.remove('pzm-open'); im.src = ''; }, 220);
  }
  function step(d) { if (!cur) return; idx = (idx + d + cur.p.length) % cur.p.length; show(); }

  // Curseur loupe sur les photos concernées
  document.querySelectorAll('img').forEach(function (img) { if (eligible(img)) img.classList.add('pzm-zoomable'); });

  document.addEventListener('click', function (e) {
    var img = e.target.closest && e.target.closest('img');
    if (!img || !eligible(img)) return;
    var f = find(img); if (!f) return;
    e.preventDefault(); e.stopPropagation(); openZoom(f);
  }, true);
  // Calque décoratif posé par-dessus la photo (dégradé, overlay…) : on retrouve la photo juste dessous
  document.addEventListener('click', function (e) {
    var t = e.target;
    if (!t || t.tagName === 'IMG' || e.defaultPrevented || typeof t.className !== 'string') return;
    if (t.closest('.pzm-overlay,.tzm-overlay,button,a,[onclick]')) return;
    if (!/overlay|ovl|mosaic|slide|gallery|thumb/i.test(t.className)) return;
    var els = document.elementsFromPoint(e.clientX, e.clientY);
    for (var i = 0; i < els.length; i++) {
      if (els[i].tagName === 'IMG' && eligible(els[i])) { var f = find(els[i]); if (f) { e.preventDefault(); openZoom(f); } return; }
    }
  });
  document.getElementById('pzmClose').addEventListener('click', closeZoom);
  document.getElementById('pzmPrev').addEventListener('click', function () { step(-1); });
  document.getElementById('pzmNext').addEventListener('click', function () { step(1); });
  ov.addEventListener('click', function (e) { if (e.target === ov) closeZoom(); });
  document.addEventListener('keydown', function (e) {
    if (!ov.classList.contains('pzm-open')) return;
    if (e.key === 'Escape') closeZoom(); else if (e.key === 'ArrowLeft') step(-1); else if (e.key === 'ArrowRight') step(1);
  });
  var sx = null;
  ov.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
  ov.addEventListener('touchend', function (e) {
    if (sx === null) return; var dx = e.changedTouches[0].clientX - sx; sx = null;
    if (Math.abs(dx) > 50) step(dx < 0 ? 1 : -1);
  });
})();
</script>
<?php unset($__pzmData, $__pzmP, $__pzmL, $__pzmPh); ?>
