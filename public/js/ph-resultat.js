/**
 * Fenêtre « paiement réussi / échoué » affichée sur la page d'où le paiement a été lancé.
 * ph-paiement.js range le résultat dans sessionStorage puis ramène le client à cette page ; ce script (ajouté par
 * InjectLiveScript à toutes les pages d'un compte connecté) l'affiche une seule fois. Aucun HTML venant des données.
 */
(function () {
  'use strict';
  var CLE = 'ph-paiement-resultat';
  if (window.top !== window || /^\/utilisateur\/(paiement|payer|payer_cv)(\/|$)/.test(location.pathname)) { return; }
  var r = null;
  try { r = JSON.parse(sessionStorage.getItem(CLE) || 'null'); sessionStorage.removeItem(CLE); } catch (e) { r = null; }
  if (!r || Date.now() - r.t > 10 * 60 * 1000) { return; }

  function el(tag, cls, texte) {
    var e = document.createElement(tag);
    if (cls) { e.className = cls; }
    if (texte) { e.textContent = texte; }
    return e;
  }
  // Seules les adresses de ce site sont suivies.
  function interne(a) {
    try { var u = new URL(a, location.origin); return u.origin === location.origin ? u.href : null; } catch (e) { return null; }
  }

  function afficher() {
    var ok = r.statut === 'success';
    var css = el('style', '', '.ph-res{position:fixed;inset:0;z-index:9800;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(15,23,42,.6);font-family:Inter,system-ui,sans-serif}' +
      '.ph-res-boite{width:100%;max-width:400px;max-height:100%;overflow-y:auto;box-sizing:border-box;padding:26px 22px;border-radius:8px;background:#fff;color:#101828;text-align:center}' +
      '.ph-res-ic{width:60px;height:60px;margin:0 auto 14px;border-radius:50%;display:grid;place-items:center;font-size:1.875rem;background:rgba(6,214,160,.14);color:#059669}' +
      '.ph-res.is-ko .ph-res-ic{background:rgba(220,38,38,.1);color:#dc2626}' +
      '.ph-res h2{margin:0 0 8px;font-size:1.15rem;font-weight:600;color:inherit}.ph-res p{margin:0 0 18px;font-size:.9rem;line-height:1.55;color:#475467}' +
      '.ph-res .ph-res-b{display:block;width:100%;box-sizing:border-box;margin-top:8px;padding:12px;border-radius:10px;border:1px solid #e4e7ec;background:#f9fafb;color:#344054;font-family:inherit;font-size:.88rem;font-weight:600;line-height:1.2;text-align:center;text-decoration:none;cursor:pointer}' +
      '.ph-res-tete{display:flex;align-items:center;justify-content:center;gap:10px;margin-bottom:12px}.ph-res .ph-res-tete .ph-res-ic{flex:none;width:34px;height:34px;margin:0;font-size:1.125rem}.ph-res .ph-res-tete h2{margin:0}' +
      '.ph-res-duo{display:flex;gap:8px;margin-top:8px}.ph-res .ph-res-duo .ph-res-b{flex:1;width:auto;min-width:0;margin:0;padding:12px 8px;font-size:.875rem}.ph-res .ph-res-duo .ph-res-b.is-fort{flex:1.7}' +
      '.ph-res .ph-res-b.is-fort{background:#173dff;border-color:#173dff;color:#fff}' +
      'html[data-theme="dark"] .ph-res-boite{background:#111;color:#f4f4f5}html[data-theme="dark"] .ph-res p{color:#a1a1aa}html[data-theme="dark"] .ph-res .ph-res-b:not(.is-fort){background:#000;border-color:#333;color:#e4e4e7}');
    var fond = el('div', 'ph-res' + (ok ? '' : ' is-ko'));
    var boite = el('div', 'ph-res-boite');
    boite.setAttribute('role', 'dialog');
    boite.setAttribute('aria-modal', 'true');
    var titre = el('h2', '', r.titre);
    titre.id = 'ph-res-titre';
    boite.setAttribute('aria-labelledby', titre.id);
    var icone = el('div', 'ph-res-ic', ok ? '✓' : '✕');
    var tete = el('div', 'ph-res-tete');   // icône et titre sur la même ligne, quel que soit le statut
    tete.appendChild(icone);
    tete.appendChild(titre);
    boite.appendChild(tete);
    boite.appendChild(el('p', '', r.texte));

    function bouton(texte, fort, action) {
      var b = el('button', 'ph-res-b' + (fort ? ' is-fort' : ''), texte);
      b.type = 'button';
      b.addEventListener('click', function () { action(b); });
      boite.appendChild(b);
      return b;
    }
    if (ok && r.recu) {
      bouton('Télécharger le reçu', true, function () {
        if (window.PHFacture) { window.PHFacture(r.recu); return; }
        var s = el('script');
        s.src = '/js/ph-facture.js';
        s.onload = function () { window.PHFacture(r.recu); };
        document.head.appendChild(s);
      });
    }
    // Paiement réussi : seuls « Télécharger le reçu » et « Fermer ». Les liens ne servent qu'en cas d'échec (« Réessayer »).
    (ok ? [] : r.liens || []).forEach(function (l) {
      var href = interne(l.href);
      if (!href) { return; }
      var a = el('a', 'ph-res-b' + (l.fort ? ' is-fort' : ''), l.texte);
      a.href = href;
      if (l.onglet) { a.target = '_blank'; a.rel = 'noopener'; }
      boite.appendChild(a);
    });
    function fermer() { fond.remove(); css.remove(); }
    var f = bouton('Fermer', false, fermer);
    var principal = boite.querySelector('.ph-res-b.is-fort');   // « Télécharger le reçu », « Relancer » ou « Réessayer »
    if (principal) {   // côte à côte avec « Fermer »
      var duo = el('div', 'ph-res-duo');
      boite.insertBefore(duo, principal);
      duo.appendChild(principal);
      duo.appendChild(f);
    }
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { fermer(); } });
    fond.appendChild(boite);
    document.head.appendChild(css);
    document.body.appendChild(fond);
    f.focus({ preventScroll: true });
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', afficher); } else { afficher(); }
})();
