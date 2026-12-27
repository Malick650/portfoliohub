/* PortfolioHub : annonce de l'administration (maintenance prévue…) sur toutes les pages, mise à jour en direct par la cloche (D-094). */
(function () {
  'use strict';
  if (window.phAvis || window.top !== window) return;
  var barre = null, courant = '';
  function vu(t) { try { return sessionStorage.getItem('ph-avis') === t; } catch (e) { return false; } }
  window.phAvis = function (texte, forcer) {
    texte = String(texte || '').trim();
    if (texte === courant) return;
    courant = texte;
    if (barre) { barre.remove(); barre = null; }
    if (!texte || (!forcer && vu(texte))) return;
    barre = document.createElement('div');
    barre.id = 'phAvis'; barre.setAttribute('role', 'status');
    barre.style.cssText = 'position:fixed;z-index:903;left:12px;right:12px;bottom:calc(' + (innerWidth < 900 ? 84 : 20) + 'px + env(safe-area-inset-bottom,0px));max-width:560px;margin:auto;display:flex;align-items:center;gap:10px;'
      + 'padding:8px 8px 8px 16px;border-radius:12px;background:#171c2b;color:#fff;font:500 .9375rem/1.4 Inter,system-ui,-apple-system,"Segoe UI",sans-serif;box-shadow:0 8px 30px rgba(0,0,0,.28)';
    var s = document.createElement('span'), b = document.createElement('button');
    s.textContent = texte; s.style.cssText = 'flex:1;min-width:0;overflow-wrap:anywhere';
    b.type = 'button'; b.textContent = 'Compris';
    b.style.cssText = 'min-height:44px;padding:0 16px;border:0;border-radius:9px;background:#fff;color:#171c2b;font:600 .875rem Inter,system-ui,sans-serif;cursor:pointer;flex-shrink:0';
    b.onclick = function () { try { sessionStorage.setItem('ph-avis', texte); } catch (e) { /* navigation privée */ } barre.remove(); barre = null; };
    barre.appendChild(s); barre.appendChild(b); document.body.appendChild(barre);
  };
  window.phAvis(window.__PH_AVIS);
})();
