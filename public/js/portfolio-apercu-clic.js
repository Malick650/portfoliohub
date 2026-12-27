/**
 * ÉDITEUR DE PORTFOLIO : de l'aperçu au champ (D-093), comme dans l'éditeur de CV et celui de la lettre.
 * Un clic sur un texte de l'aperçu place le curseur dans le champ du formulaire qui l'a produit ; la section et l'élément repliés s'ouvrent.
 * Sur téléphone et tablette, l'aperçu occupe tout l'écran : un appui propose « Modifier », puis on revient au formulaire sur le bon champ.
 *
 * Aucun modèle n'est modifié : le champ est retrouvé par son contenu (égalité, puis inclusion), départagé par la section et par les autres
 * textes de la même carte (deux services peuvent porter le même nom). Un titre de section mène au premier champ de cette section.
 * Le menu du site (#ancre), les accordéons et les boutons de l'aperçu continuent de fonctionner.
 * API : PHPfClic.lier(documentDeLAperçu, { mobile: function(), fermer: function() })
 */
(function () {
  'use strict';
  if (window.PHPfClic) { return; }
  var doc = document;
  // id d'une section dans les modèles → clé de la section dans le formulaire (champ « st-t-… »)
  var SECTIONS = { hero: 'about', about: 'about', competences: 'competences', skills: 'competences', langues: 'langues', why: 'why', parcours: 'parcours', experiences: 'parcours',
    projects: 'projets', projets: 'projets', services: 'services', formations: 'offres', 'formations-proposees': 'offres', courses: 'offres', temoignages: 'temoignages', faq: 'faq',
    contact: 'contact', 'contact-form': 'contact' };
  // liste du formulaire → clé de section
  var LISTES = { competenceSect: 'competences', langueSect: 'langues', formationSect: 'parcours', experienceSect: 'parcours', projetSect: 'projets' };

  function plat(s) {
    s = String(s == null ? '' : s).slice(0, 4000).replace(/<[^>]*>/g, ' ');
    try { s = s.normalize('NFD').replace(/[\u0300-\u036f]/g, ''); } catch (e) { /* navigateur ancien */ }
    return s.toLowerCase().replace(/[’]/g, "'").replace(/\s+/g, ' ').trim();
  }
  function formulaire() { var g = doc.querySelector('.dash-grid'); return g && g.firstElementChild; }
  function cleDe(champ) {
    var item = champ.closest('.dyn-item'), liste = item && item.parentElement;
    if (liste && LISTES[liste.id]) { return LISTES[liste.id]; }
    var bloc = champ.closest('.pf-block,.pfs-sec'), st = bloc && bloc.querySelector('[id^="st-t-"]');
    return st ? st.id.slice(5) : '';
  }
  /** Champs de contenu (ni titres de section, ni réglages d'apparence, ni fichiers). */
  function champs() {
    var f = formulaire(); if (!f) { return []; }
    return [].filter.call(f.querySelectorAll('input,textarea,select'), function (c) {
      return !/^(hidden|file|checkbox|radio|color|range)$/.test(c.type) && !c.classList.contains('ph-champ-auto') && !/^(st-|ai-|pfDesign|inp-slug)/.test(c.id || '') && !c.closest('.st-box,.pfs-pane');
    });
  }
  function valeur(c) { return c.tagName === 'SELECT' ? (c.selectedOptions[0] ? c.selectedOptions[0].text : '') : c.value; }
  /** L'élément que l'utilisateur voit pour ce champ (éditeur riche, champ qui s'agrandit). */
  function visible(c) {
    var n = c.nextElementSibling;
    if (n && n.classList.contains('ph-champ-auto')) { return n; }
    if (!c.offsetWidth || c.style.display === 'none') {
      var r = c.parentElement && c.parentElement.querySelector('.cv-rte'); if (r) { return r; }
    }
    return c;
  }

  function sectionDe(n) {
    for (; n && n.nodeType === 1; n = n.parentElement) { if (n.id && SECTIONS[n.id]) { return n.id === 'hero' ? 'hero' : SECTIONS[n.id]; } }
    return '';
  }
  /** Texte propre de l'élément touché, puis de ses parents proches (un nom découpé lettre par lettre par une animation, par exemple). */
  function textes(n) {
    var out = [];
    for (var i = 0; n && n.nodeType === 1 && i < 5 && !/^(BODY|SECTION|MAIN|HEADER|FOOTER)$/.test(n.tagName); n = n.parentElement, i++) {
      var t = plat(n.textContent);
      if (t.length > 1200) { break; }
      if (t && out.indexOf(t) < 0) { out.push(t); }
    }
    return out;
  }
  function carte(n) { return n.closest('article,li,details,[class*="card"],[class*="item"],[class*="crd"]') || n.parentElement; }

  /** @returns {Element|null} champ d'origine du formulaire pour l'élément touché */
  function trouver(n) {
    var ts = textes(n), sec = sectionDe(n), liste = champs(), autour = plat((carte(n) || n).textContent).slice(0, 4000), mieux = null, note = 0;
    ts.forEach(function (t, rang) {
      if (t.length < 2 && !/^\d$/.test(t)) { return; }
      liste.forEach(function (c) {
        var v = plat(valeur(c)), s = 0;
        if (!v || (v.length < 2 && !/^\d$/.test(v))) { return; }
        if (c.type === 'number' ? new RegExp('^\\+?' + v + '\\+?( |$)').test(t) : v === t) { s = 1000; }
        else if (c.type === 'number') { return; }
        else if (c.type === 'date') { if (t.length < 40 && t.indexOf(v.slice(0, 4)) >= 0) { s = 350; } }
        else if (t.length >= 4 && v.indexOf(t) >= 0) { s = 600 + Math.min(200, Math.round(200 * t.length / v.length)); }
        else if (v.length >= 3 && t.indexOf(v) >= 0) { s = 300 + Math.min(250, Math.round(250 * v.length / t.length)); }
        if (!s) { return; }
        s -= rang * 120;                                              // plus on remonte, moins c'est précis
        var cle = cleDe(c);
        if (sec && (cle === sec || (sec === 'hero' && cle === 'about'))) { s += 90; }
        var item = c.closest('.dyn-item');
        if (item) {
          [].forEach.call(item.querySelectorAll('input,textarea'), function (x) {
            var w = plat(x.value); if (x !== c && !x.classList.contains('ph-champ-auto') && w.length > 3 && autour.indexOf(w.slice(0, 80)) >= 0) { s += 25; }
          });
        }
        if (s > note) { note = s; mieux = c; }
      });
    });
    if (mieux && note >= (n.closest('footer') ? 900 : 120)) { return mieux; }      // pied de page : seulement une valeur exacte
    if (n.closest('footer')) { return null; }
    // titre ou intitulé de section : premier champ de la section correspondante
    var h = n.closest('h1,h2,h3,h4,.section-tag,[class*="title"],[class*="titre"]');
    if (!h || !sec) { return null; }
    if (sec === 'hero' || sec === 'about') { return doc.getElementById(sec === 'hero' ? 'inp-firstname' : 'inp-bio'); }
    var cle2 = sec;
    return liste.filter(function (c) { return cleDe(c) === cle2; })[0] || doc.getElementById('st-t-' + cle2);
  }

  function ouvrir(c) {
    var bloc = c.closest('.pf-block,.pfs-sec'), pli = bloc && bloc.querySelector('.pfs-fold[aria-expanded="false"]');
    if (pli) { pli.click(); }
    var item = c.closest('.dyn-item'), pli2 = item && item.querySelector('.pff-pli[aria-expanded="false"]');
    if (pli2) { pli2.click(); }
    if (/^st-t-/.test(c.id || '')) { var box = c.closest('.st-box'); if (box) { box.classList.add('open', 'pfs-open'); } }
    var v = visible(c);
    try { v.scrollIntoView({ block: 'center', behavior: 'smooth' }); } catch (e) { v.scrollIntoView(); }
    try { v.focus({ preventScroll: true }); } catch (e) { v.focus(); }
    var g = v.closest('.form-group') || v;
    g.classList.remove('pfs-vise'); void g.offsetWidth; g.classList.add('pfs-vise');
    setTimeout(function () { g.classList.remove('pfs-vise'); }, 1600);
  }

  function lier(d, opt) {
    if (!d || !d.body || d.__phClic) { return; }
    d.__phClic = true;
    opt = opt || {};
    var st = d.createElement('style');
    st.textContent = '.ph-vise{outline:2px solid #173dff!important;outline-offset:3px;cursor:pointer!important}'
      + '#phVise{position:fixed;left:50%;bottom:18px;transform:translateX(-50%);z-index:2147483600;min-height:46px;padding:0 22px;border:0;border-radius:23px;background:#173dff;color:#fff;'
      + 'font:600 .9375rem/46px Inter,system-ui,-apple-system,"Segoe UI",sans-serif;box-shadow:0 6px 24px rgba(0,0,0,.35);cursor:pointer}';
    d.head.appendChild(st);
    var cadre = null, bouton = null, cible = null, cache = new WeakMap();
    function champDe(n) { if (!cache.has(n)) { cache.set(n, trouver(n)); } return cache.get(n); }
    function cadrer(n) { if (cadre === n) { return; } if (cadre) { cadre.classList.remove('ph-vise'); } cadre = n; if (n) { n.classList.add('ph-vise'); } }
    /** L'élément dont le TEXTE est sous le curseur, même si un calque décoratif du modèle (halo, images flottantes) est posé dessus. */
    function elt(e) {
      var n = brut(e), l = n && n.closest && n.closest('.mkw,.mkm');   // modèle Mack : lettres et mots animés un par un, on remonte au texte entier (D-115)
      return l ? l.parentElement : n;
    }
    function brut(e) {
      var x = e.clientX, y = e.clientY, pile = d.elementsFromPoint ? d.elementsFromPoint(x, y) : [e.target];
      function touche(c) {
        if (c.nodeType !== 3 || !/\S/.test(c.data)) { return false; }
        var g = d.createRange(), rs; g.selectNodeContents(c); rs = g.getClientRects();
        for (var k = 0; k < rs.length; k++) { if (x >= rs[k].left - 3 && x <= rs[k].right + 3 && y >= rs[k].top - 3 && y <= rs[k].bottom + 3) { return true; } }
        return false;
      }
      var i, c, zone = null;
      for (i = 0; i < pile.length && i < 14; i++) {
        var n = pile[i];
        if (n.id === 'phVise' || /^(INPUT|TEXTAREA|SELECT|VIDEO|IFRAME)$/.test(n.tagName)) { return null; }
        for (c = n.firstChild; c; c = c.nextSibling) { if (touche(c)) { return n; } }
        if (/^(BUTTON|A|SUMMARY)$/.test(n.tagName)) {                    // bouton d'un accordéon : le texte est dans un enfant
          var ib = d.createTreeWalker(n, 4);
          while ((c = ib.nextNode())) { if (touche(c)) { return c.parentElement; } }
        }
        if (!zone && /^(SECTION|HEADER)$/.test(n.tagName)) { zone = n; }
      }
      // Grand titre qui laisse passer la souris (« pointer-events:none ») : il n'est pas dans la pile, on le cherche par sa place dans la section.
      if (zone) {
        var it = d.createTreeWalker(zone, 4), vus = 0;
        while ((c = it.nextNode()) && vus++ < 600) {
          var p = c.parentElement;
          if (p && !/^(SCRIPT|STYLE)$/.test(p.tagName) && touche(c) && d.defaultView.getComputedStyle(p).pointerEvents === 'none' && d.defaultView.getComputedStyle(p).visibility !== 'hidden'
            && !p.closest('[aria-hidden="true"]')) { return p; }
        }
      }
      return null;
    }
    var image = 0;
    d.addEventListener('mousemove', function (e) {
      if (image || (opt.mobile && opt.mobile())) { return; }
      image = d.defaultView.requestAnimationFrame(function () { image = 0; var n = elt(e); cadrer(n && champDe(n) ? n : null); });
    }, { passive: true });
    d.addEventListener('mouseleave', function () { if (!(opt.mobile && opt.mobile())) { cadrer(null); } });
    d.addEventListener('click', function (e) {
      if (e.target.id === 'phVise') { e.preventDefault(); e.stopPropagation(); var c = cible; if (opt.fermer) { opt.fermer(); } setTimeout(function () { if (c) { ouvrir(c); } }, 320); return; }
      var n = elt(e), ch = n ? trouver(n) : null, a = e.target.closest && e.target.closest('a[href]');
      var ancre = a && (a.getAttribute('href') || '').charAt(0) === '#';
      if (!ch || ancre) { if (bouton) { bouton.remove(); bouton = null; } if (opt.mobile && opt.mobile()) { cadrer(null); } return; }
      if (a) { e.preventDefault(); }                                    // un lien de contact mène à son champ, il ne quitte pas l'éditeur
      if (opt.mobile && opt.mobile()) {
        cadrer(n); cible = ch;
        if (!bouton) { bouton = d.createElement('button'); bouton.id = 'phVise'; bouton.type = 'button'; bouton.textContent = 'Modifier'; }
        d.body.appendChild(bouton);
        return;
      }
      ouvrir(ch);
    }, true);
  }

  window.PHPfClic = { lier: lier, trouver: trouver };
})();
