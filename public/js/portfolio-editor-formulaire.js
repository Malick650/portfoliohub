/**
 * ÉDITEUR DE PORTFOLIO : présentation du formulaire, comme celui du CV (D-065)
 * Chargé après portfolio-editor-studio.js. Ne change ni les champs, ni leur ordre, ni ce qui est enregistré :
 * 1. photo à côté du prénom, du nom et du titre ; chaque section dans sa carte ; sections de listes repliées, avec le nombre d'éléments ;
 * 2. éléments répétables : à gauche la poignée et le nom, à droite monter, descendre, supprimer, replier ;
 * 3. aides : une courte mention « facultatif » à côté du nom du champ, les explications sous le champ.
 */
(function () {
  'use strict';
  var doc = document;
  if (!doc.body.classList.contains('pf-editor-mode')) { return; }
  var CORBEILLE = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6M10 11v6M14 11v6M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg>';
  var CHEVRON = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 15l-6-6-6 6"/></svg>';

  function el(tag, cls) { var e = doc.createElement(tag); e.className = cls; return e; }

  /* ── aides ── */
  /** Mention d'un libellé : { court: 'facultatif' } reste à côté du nom, { long: '…' } passe sous le champ. */
  function mention(texte) {
    var t = String(texte).replace(/^[\s—(]+|[\s)]+$/g, '').replace(/\s+/g, ' ');
    if (/^(facultatif|optionnel)/i.test(t)) { return { court: 'facultatif' }; }
    if (/^auto$/i.test(t)) { return { court: 'calculée automatiquement' }; }
    if (/^max/i.test(t)) { return { court: t.replace(/car\.$/, 'caractères') }; }
    return { long: t.charAt(0).toUpperCase() + t.slice(1) };
  }
  function aides(racine) {
    racine.querySelectorAll('.form-label>span[style]').forEach(function (s) {
      var m = mention(s.textContent), label = s.parentNode, groupe = label.parentNode;
      s.removeAttribute('style');
      if (m.court) { s.className = 'pff-mention'; s.textContent = m.court; return; }
      var a = el('div', 'pff-aide'); a.textContent = m.long; s.remove();
      // sous le champ ; une liste d'éléments a son explication au-dessus, juste sous le libellé
      if (groupe.querySelector('.dynamic-section') || !groupe.classList.contains('form-group')) { label.after(a); a.classList.add('en-haut'); } else { groupe.appendChild(a); }
    });
  }

  /* ── éléments répétables ── */
  function nomDe(item) {
    var c = item.querySelector('input[type=text],input:not([type])');
    return c ? c.value.trim() : '';
  }
  function equiper(item) {
    var tete = item.querySelector('.dyn-item-header'), titre = tete && tete.querySelector('.dyn-item-title');
    if (!titre || tete.querySelector('.pff-id')) { return; }
    var id = el('div', 'pff-id'), nom = el('span', 'pff-nom'), outils = el('div', 'pff-outils');
    titre.before(id); id.appendChild(titre); id.appendChild(nom);
    tete.querySelectorAll('.dyn-move-btn').forEach(function (b) { b.setAttribute('aria-label', b.title); outils.appendChild(b); });
    var c = tete.querySelector('.btn-dyn-remove');
    if (c) { c.title = 'Supprimer'; c.setAttribute('aria-label', 'Supprimer'); c.innerHTML = CORBEILLE; outils.appendChild(c); }
    var pli = el('button', 'pff-pli'); pli.type = 'button'; pli.innerHTML = CHEVRON;
    function etat(replie) {
      item.classList.toggle('pff-replie', replie);
      pli.setAttribute('aria-expanded', replie ? 'false' : 'true');
      pli.title = replie ? 'Déplier' : 'Replier'; pli.setAttribute('aria-label', pli.title);
    }
    pli.addEventListener('click', function () { etat(!item.classList.contains('pff-replie')); });
    id.addEventListener('click', function () { etat(!item.classList.contains('pff-replie')); });
    etat(false); outils.appendChild(pli); tete.appendChild(outils);
    var vide = tete.querySelector('.dyn-item-actions'); if (vide && !vide.children.length) { vide.remove(); }
    item.addEventListener('input', function () { nommer(item); });
    aides(item); nommer(item);
  }
  function nommer(item) { var n = item.querySelector('.pff-nom'); if (n) { var v = nomDe(item); if (n.textContent !== v) { n.textContent = v; } } }

  function rafraichir(liste) {
    var it = Array.prototype.filter.call(liste.children, function (e) { return e.classList.contains('dyn-item'); });
    it.forEach(function (e, i) {
      equiper(e); nommer(e);
      var b = e.querySelectorAll('.pff-outils .dyn-move-btn');
      if (b.length === 2) { b[0].disabled = i === 0; b[1].disabled = i === it.length - 1; }
    });
  }

  /* ── sections ── */
  function corps(titre) {
    var out = [], n = titre.nextElementSibling;
    while (n && !n.classList.contains('panel-divider') && !n.classList.contains('section-block-title')) { out.push(n); n = n.nextElementSibling; }
    return out;
  }
  function compter(titre) {
    var n = 0, outils = titre.querySelector('.pfs-tools'); if (!outils) { return; }
    corps(titre).forEach(function (e) { n += e.querySelectorAll('.dyn-item:not(.dyn-sep)').length + (e.classList.contains('dyn-item') ? 1 : 0); });
    if (n) { outils.setAttribute('data-n', n); } else { outils.removeAttribute('data-n'); }
  }
  function sections() {
    doc.querySelectorAll('.section-block-title.pfs-title').forEach(function (titre) {
      var pli = titre.querySelector('.pfs-fold'), liste = corps(titre).some(function (e) { return e.matches('.dynamic-section') || e.querySelector('.dynamic-section'); });
      if (!pli) { return; }
      titre.addEventListener('click', function (e) { if (!e.target.closest('.pfs-tools,.pf-mv,button,a,input')) { pli.click(); } });
      if (liste) { titre.classList.add('pff-liste'); compter(titre); if (pli.getAttribute('aria-expanded') === 'true') { pli.click(); } }
    });
  }
  function identite() {
    var photo = doc.querySelector('.pfp'), prenom = doc.getElementById('inp-firstname'), titre = doc.getElementById('inp-title');
    if (!photo || !prenom || !titre) { return; }
    var rang = prenom.closest('.form-row'), poste = titre.closest('.form-group'), grille = el('div', 'pff-identite'), droite = el('div', 'pff-noms');
    if (!rang || !poste || rang.parentNode !== poste.parentNode) { return; }
    rang.before(grille); droite.appendChild(rang); droite.appendChild(poste); grille.appendChild(photo); grille.appendChild(droite);
  }

  function demarrer() {
    var premier = doc.querySelector('.section-block-title.pfs-title'), panneau = premier && premier.closest('.panel');
    if (!panneau) { return; }
    panneau.classList.add('pff-panneau');
    identite(); aides(panneau); sections();
    panneau.querySelectorAll('.dynamic-section').forEach(function (liste) {
      rafraichir(liste);
      var attente = false;
      new MutationObserver(function () {
        if (attente) { return; } attente = true;
        requestAnimationFrame(function () { attente = false; rafraichir(liste); panneau.querySelectorAll('.pff-liste').forEach(compter); });
      }).observe(liste, { childList: true });
    });
  }
  window.PHPortfolioFormulaire = { mention: mention };
  if (doc.readyState === 'complete') { setTimeout(demarrer, 0); } else { doc.addEventListener('DOMContentLoaded', demarrer); }
})();
