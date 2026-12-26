/* Applique le style commun aux barres de filtres et nomme les boutons d'action des tableaux. */
(function () {
  var BARS = '.toolbar:not(.ao-bar),.date-filter-bar:not(.st-dates)';
  var P = {
    place: "<path d='M12 21s-7-6-7-11a7 7 0 0114 0c0 5-7 11-7 11z'/><circle cx='12' cy='10' r='2.5'/>",
    date: "<circle cx='12' cy='12' r='9'/><path d='M12 7v5l3 2'/>",
    job: "<rect x='3' y='7' width='18' height='13' rx='2'/><path d='M9 7V4h6v3'/>",
    user: "<circle cx='12' cy='8' r='4'/><path d='M4 21c0-4 4-6 8-6s8 2 8 6'/>",
    search: "<circle cx='11' cy='11' r='7'/><path d='M21 21l-4.5-4.5'/>",
    list: "<path d='M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01'/>"
  };
  function icone(el) {
    var t = ((el.id || '') + ' ' + (el.name || '') + ' ' + (el.getAttribute('aria-label') || '') + ' ' + (el.options && el.options[0] ? el.options[0].text : el.placeholder || '')).toLowerCase();
    var k = /pays|ville|country|lieu/.test(t) ? 'place' : /date|période|mois|annee|année/.test(t) ? 'date' : /user|utilisateur|bloqu|admin/.test(t) ? 'user'
      : el.tagName === 'INPUT' ? 'search' : /poste|contrat|métier|emploi|domaine/.test(t) ? 'job' : 'list';
    return 'url("data:image/svg+xml,' + encodeURIComponent("<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='#8b93a1' stroke-width='1.8'>" + P[k] + '</svg>') + '")';
  }
  function barre(b) {
    if (!b.querySelector('select,input')) { return; }
    if (!b.classList.contains('phf')) {
      b.classList.add('phf');
      var h = document.createElement('div'); h.className = 'phf-head';
      h.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h18l-7 8v6l-4 2v-8z"/></svg>Filtres';
      var n = b.querySelector('.tx-count'); if (n) { n.classList.add('phf-n'); h.appendChild(n); }
      b.parentNode.insertBefore(h, b);
    }
    Array.prototype.forEach.call(b.querySelectorAll('select,input'), function (el) { if (!el.style.getPropertyValue('--phf-i')) { el.style.setProperty('--phf-i', icone(el)); } });
  }
  function tout() {
    Array.prototype.forEach.call(document.querySelectorAll(BARS), barre);
    // comme sur la page API : icône + texte sur les boutons des tableaux
    Array.prototype.forEach.call(document.querySelectorAll('td .abtn,td .action-btn'), function (b) {
      var t = (b.getAttribute('title') || '').trim();
      if (t && t.length <= 14 && !b.textContent.trim()) { var s = document.createElement('span'); s.textContent = t; b.appendChild(s); }
    });
  }
  function go() { tout(); var att = 0; new MutationObserver(function () { if (!att) { att = 1; requestAnimationFrame(function () { att = 0; tout(); }); } }).observe(document.body, { childList: true, subtree: true }); }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', go); } else { go(); }
})();

/*
 * Barres de recherche et de filtres : elles défilent avec la page puis restent fixées sous la barre du haut.
 * position:fixed (et non sticky) : fonctionne quel que soit le conteneur (overflow:hidden, carte, onglet…).
 * Les listes CV / lettres / portfolios, la communauté et les offres d'emploi ont déjà leur propre collage.
 * Sur téléphone, une barre haute se réduit à la recherche + un bouton « Filtres ».
 */
(function () {
  'use strict';
  var SEL = '.toolbar:not(.ao-bar):not(.ph-libre),.date-filter-bar:not(.st-dates),.up-search,.conv-search-wrap';
  var etats = [], prevu = false;

  function liberer(e) {
    var b = e.el;
    b.classList.remove('ph-fixe', 'ph-compact', 'ph-ouvert', 'ph-colle');
    b.style.top = b.style.left = b.style.width = '';
    if (e.cale) { e.cale.remove(); e.cale = null; }
  }

  function fixer(e, haut) {
    var b = e.el, r = b.getBoundingClientRect(), s = getComputedStyle(b);
    e.cale = document.createElement('div');
    e.cale.style.cssText = 'height:' + r.height + 'px;margin:' + s.marginTop + ' 0 ' + s.marginBottom;
    b.parentNode.insertBefore(e.cale, b);
    b.classList.add('ph-fixe');
    if (window.innerWidth <= 700 && r.height > 120 && !b.classList.contains('ph-tous') && b.querySelector('input[type=text],input[type=search],input:not([type])')) {
      b.classList.add('ph-compact');
      if (!b.querySelector(':scope > .ph-plus')) {
        var p = document.createElement('button');
        p.type = 'button'; p.className = 'ph-plus'; p.textContent = 'Filtres';
        p.addEventListener('click', function () { b.classList.toggle('ph-ouvert'); });
        b.appendChild(p);
      }
    }
    placer(e, haut);
  }

  function placer(e, haut) {
    var b = e.el, c = e.cale.getBoundingClientRect();
    b.style.width = c.width + 'px';
    b.style.left = c.left + 'px';
    var colle = !!b.querySelector('#txTypeFilter'), t = colle && document.querySelector('.topbar');
    if (t) { var tr = t.getBoundingClientRect(); c = { left: tr.left, width: tr.width }; haut = tr.bottom + (window.PH_BANDEAU_H || 0); b.classList.add('ph-colle'); b.style.width = c.width + 'px'; b.style.left = c.left + 'px'; }
    b.style.top = haut + 'px';
    // un parent animé (transform) décale position:fixed : on corrige l'écart mesuré
    var r = b.getBoundingClientRect();
    if (Math.abs(r.left - c.left) > 1) { b.style.left = (2 * c.left - r.left) + 'px'; }
    if (Math.abs(r.top - haut) > 1) { b.style.top = (2 * haut - r.top) + 'px'; }
  }

  function majeur() {
    prevu = false;
    var t = document.querySelector('.topbar');
    var haut = (t ? Math.max(0, t.getBoundingClientRect().bottom) : 0) + (window.PH_BANDEAU_H || 0) + 8;
    etats.forEach(function (e) {
      if (!e.el.isConnected) { if (e.cale) { e.cale.remove(); e.cale = null; } return; }
      var repere = e.cale || e.el;
      var visible = repere.getClientRects().length > 0;
      var doit = visible && window.scrollY > 0 && repere.getBoundingClientRect().top < haut;
      if (!doit) { if (e.cale) { liberer(e); } return; }
      if (e.cale) { placer(e, haut); } else { fixer(e, haut); }
    });
  }

  function demander() { if (!prevu) { prevu = true; requestAnimationFrame(majeur); } }

  function chercher() {
    etats = etats.filter(function (e) { if (e.el.isConnected) { return true; } if (e.cale) { e.cale.remove(); } return false; });
    document.querySelectorAll(SEL).forEach(function (el) {
      if (el.closest('.modal,.modal-overlay,[role=dialog]') || !el.querySelector('input,select')) { return; }
      if (!etats.some(function (e) { return e.el === el; })) { etats.push({ el: el, cale: null }); }
    });
    demander();
  }

  function demarrer() {
    chercher();
    if (!document.querySelector(SEL)) { return; }
    var attente;
    new MutationObserver(function () { clearTimeout(attente); attente = setTimeout(chercher, 120); }).observe(document.body, { childList: true, subtree: true });
    window.addEventListener('scroll', demander, { passive: true });
    window.addEventListener('resize', function () { etats.forEach(function (e) { if (e.cale) { liberer(e); } }); demander(); });
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', demarrer); } else { demarrer(); }
})();
