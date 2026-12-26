/*
 * PORTFOLIOHUB — volet « Détail de la transaction » (D-060), commun à l'historique de l'utilisateur et à celui de
 * l'administration. Données : objet « volet » préparé par le serveur (App\Support\Paiement\PaiementAffichage::volet) :
 *   { titre, montant, sous_montant, statut, ton: ok|ko|attente, copier, sections: [{ titre, lignes: [[libellé, valeur, mono]] }] }
 * Tout est écrit en texte (textContent) : aucune donnée n'est interprétée comme du HTML.
 * Ouverture : clic (ou Entrée) sur un élément [data-tx-idx] → PHTxVolet.source(idx) donne le volet. Fermeture : ×, fond, Échap.
 * API : window.PHTxVolet = { ouvrir(volet), fermer(), brancher(sourceFn) }.
 */
(function () {
  'use strict';
  if (window.PHTxVolet) return;
  var ov, titreEl, corps, btnCopier, btnFacture, dernierFocus = null, courant = null, source = null;

  function el(tag, cls, texte) { var e = document.createElement(tag); if (cls) e.className = cls; if (texte != null) e.textContent = texte; return e; }

  function construire() {
    ov = el('div', 'txv-ov'); ov.hidden = true;
    var dr = el('aside', 'txv-dr'); dr.setAttribute('role', 'dialog'); dr.setAttribute('aria-modal', 'true'); dr.setAttribute('aria-labelledby', 'txvT');
    var h = el('div', 'txv-h'); titreEl = el('span'); titreEl.id = 'txvT';
    var x = el('button', 'txv-x', 'Fermer'); x.type = 'button'; x.addEventListener('click', fermer);
    h.appendChild(titreEl); h.appendChild(x);
    corps = el('div', 'txv-b');
    var f = el('div', 'txv-f');
    btnCopier = el('button', 'txv-btn', 'Copier la référence'); btnCopier.type = 'button';
    btnCopier.addEventListener('click', function () {
      if (!courant || !courant.copier) return;
      var fini = function () { btnCopier.textContent = 'Référence copiée'; setTimeout(function () { btnCopier.textContent = 'Copier la référence'; }, 1600); };
      if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(courant.copier).then(fini, function () {});
    });
    btnFacture = el('button', 'txv-btn primaire', 'Télécharger le reçu'); btnFacture.type = 'button';
    btnFacture.addEventListener('click', function () { if (courant && courant.facture && window.PHFacture) window.PHFacture(courant); });
    f.appendChild(btnCopier); f.appendChild(btnFacture); btnFacture.style.marginLeft = 'auto'; f.style.flexWrap = 'wrap';
    dr.appendChild(h); dr.appendChild(corps); dr.appendChild(f);
    ov.appendChild(dr);
    ov.addEventListener('click', function (e) { if (e.target === ov) fermer(); });
    document.body.appendChild(ov);
  }

  function ouvrir(v) {
    if (!v) return;
    if (!ov) construire();
    courant = v;
    dernierFocus = document.activeElement;
    titreEl.textContent = v.titre || 'Transaction';
    corps.textContent = '';
    var top = el('div', 'txv-top');
    var g = el('div');
    g.appendChild(el('p', 'txv-montant', v.montant || '—'));
    if (v.sous_montant) g.appendChild(el('p', 'txv-sous', v.sous_montant));
    top.appendChild(g);
    if (v.statut) top.appendChild(el('span', 'txv-statut ' + (v.ton || 'attente'), v.statut));
    corps.appendChild(top);
    (v.sections || []).forEach(function (s) {
      if (!s.lignes || !s.lignes.length) return;
      corps.appendChild(el('h3', 'txv-sub', s.titre));
      var dl = el('dl', 'txv-facts');
      s.lignes.forEach(function (l) {
        var d = el('div', 'txv-fact' + (String(l[1]).length > 38 ? ' long' : ''));
        d.appendChild(el('dt', null, l[0]));
        var dd = el('dd', l[2] ? 'mono' : null, l[3] === 'tel' ? null : l[1]);
        if (l[3] === 'tel') { var a = el('a', null, l[1]); a.href = 'tel:' + String(l[1]).replace(/[^+\d]/g, ''); a.style.color = 'inherit'; dd.appendChild(a); }
        d.appendChild(dd);
        dl.appendChild(d);
      });
      // Grille à 2 colonnes : une case courte seule sur sa ligne (suivie d'une case longue ou en dernier) prend toute la largeur.
      var col = 0, cases = dl.children;
      for (var i = 0; i < cases.length; i++) {
        if (cases[i].classList.contains('long')) { col = 0; continue; }
        if (col === 0 && (!cases[i + 1] || cases[i + 1].classList.contains('long'))) { cases[i].classList.add('long'); continue; }
        col = col === 0 ? 1 : 0;
      }
      corps.appendChild(dl);
    });
    btnCopier.hidden = !v.copier;
    btnFacture.hidden = !v.facture;
    ov.hidden = false; document.body.style.overflow = 'hidden';
    void ov.offsetWidth; ov.classList.add('open');
    corps.scrollTop = 0;
    ov.querySelector('.txv-x').focus();
  }

  function fermer() {
    if (!ov || ov.hidden) return;
    ov.classList.remove('open');
    document.body.style.overflow = '';
    setTimeout(function () { ov.hidden = true; }, 170);
    if (dernierFocus && dernierFocus.focus) { try { dernierFocus.focus(); } catch (e) { /* élément retiré */ } }
  }

  function brancher(fn) { source = fn; }

  document.addEventListener('click', function (e) {
    if (!source) return;
    var ligne = e.target.closest('[data-tx-idx]');
    if (!ligne || e.target.closest('a, button, input, select, textarea, label')) return;
    ouvrir(source(ligne.getAttribute('data-tx-idx')));
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && ov && !ov.hidden) { fermer(); return; }
    if (e.key === 'Tab' && ov && !ov.hidden) {
      var f = ov.querySelectorAll('button:not([hidden])'); if (!f.length) return;
      var a = f[0], z = f[f.length - 1];
      if (e.shiftKey && document.activeElement === a) { e.preventDefault(); z.focus(); } else if (!e.shiftKey && document.activeElement === z) { e.preventDefault(); a.focus(); }
      return;
    }
    if ((e.key === 'Enter' || e.key === ' ') && source && e.target.matches && e.target.matches('[data-tx-idx]')) { e.preventDefault(); ouvrir(source(e.target.getAttribute('data-tx-idx'))); }
  });

  window.PHTxVolet = { ouvrir: ouvrir, fermer: fermer, brancher: brancher };
})();
