/**
 * ÉDITEUR DE PORTFOLIO — personnalisation sous l'aperçu (D-065), comme le CV et la lettre.
 * Boutons : Police · Espacement · Couleurs · Style · Animations. Chargé APRÈS portfolio-editor-studio.js (qui crée la barre « Modèles »).
 *
 * L'état vit dans le champ texte masqué #pfDesign (JSON des seuls écarts au modèle) placé dans le formulaire :
 * l'aperçu en direct, l'enregistrement automatique et « Annuler / Rétablir » le suivent donc sans code de plus.
 * Le serveur revérifie tout (App\Support\Portfolio\PortfolioDesign). innerHTML : icônes fixes seulement.
 */
(function () {
  'use strict';
  var doc = document, O = window.PH_PF_DESIGN, champ = doc.getElementById('pfDesign');
  if (!O || !champ || !doc.body.classList.contains('pf-editor-mode')) { return; }

  function etat() { try { var v = JSON.parse(champ.value || '{}'); return v && typeof v === 'object' && !Array.isArray(v) ? v : {}; } catch (e) { return {}; } }
  function ecrire(s) {
    champ.value = Object.keys(s).length ? JSON.stringify(s) : '';
    champ.dispatchEvent(new Event('input', { bubbles: true }));
    champ.dispatchEvent(new Event('change', { bubbles: true }));
    maj();
  }
  /** valeur vide = celle du modèle (rien n'est stocké) */
  function regler(cle, v) { var s = etat(); if (v === null || v === '' || v === undefined) { delete s[cle]; } else { s[cle] = v; } ecrire(s); }
  function reglerCouleur(cle, v) {
    var s = etat(), c = s.colors || {};
    if (v) { c[cle] = v; } else { delete c[cle]; }
    if (Object.keys(c).length) { s.colors = c; } else { delete s.colors; }
    ecrire(s);
  }
  function modele() {
    var id = (doc.getElementById('selectedTemplateId') || {}).value, b = id && doc.getElementById('tpl-btn-' + id), slug = '';
    try { slug = b ? JSON.parse(b.dataset.tpl || '{}').slug : ''; } catch (e) { slug = ''; }
    return O.templates[String(slug || '').toLowerCase()] || O.templates.marron;
  }

  function el(tag, cls, txt) { var e = doc.createElement(tag); if (cls) { e.className = cls; } if (txt) { e.textContent = txt; } if (tag === 'button') { e.type = 'button'; } return e; }
  function titre(t) { return el('div', 'pfd-t', t); }
  function ligne(t, c) { var d = el('div', 'pfd-row'); d.appendChild(titre(t)); d.appendChild(c); return d; }

  /** Choix en boutons : [[valeur, libellé]] ; '' = d'origine */
  function choix(cle, options) {
    var g = el('div', 'pfd-seg'), bs = {};
    g.setAttribute('role', 'radiogroup');
    options.forEach(function (o) {
      var b = el('button', '', o[1]); b.setAttribute('role', 'radio');
      b.addEventListener('click', function () { regler(cle, o[0]); });
      bs[o[0]] = b; g.appendChild(b);
    });
    return { el: g, maj: function () { var v = etat()[cle] || ''; Object.keys(bs).forEach(function (k) { bs[k].setAttribute('aria-checked', k === v ? 'true' : 'false'); }); } };
  }

  var policesChargees = false;
  function chargerPolices() {
    if (policesChargees) { return; }
    policesChargees = true;
    var l = el('link'); l.rel = 'stylesheet';
    l.href = '/css/polices.css?v=1';
    doc.head.appendChild(l);
  }

  var partieVoulue = '';
  var PANNEAUX = {
    police: function () {
      chargerPolices();
      var d = el('div'), role = 'font_title', liste = el('div', 'pfd-fonts'), items = {}, onglets = el('div', 'pfd-seg'), ob = {};
      [['font_title', 'Titres'], ['font_body', 'Texte']].forEach(function (o) {
        var b = el('button', '', o[1]); b.setAttribute('role', 'tab'); b.addEventListener('click', function () { role = o[0]; majP(); }); ob[o[0]] = b; onglets.appendChild(b);
      });
      function ajouter(cle, label, pile) {
        var b = el('button', 'pfd-font', label); if (pile) { b.style.fontFamily = pile; }
        b.addEventListener('click', function () { regler(role, cle); });
        items[cle] = b; liste.appendChild(b);
      }
      ajouter('', 'Police du modèle', '');
      O.fonts.forEach(function (f) { ajouter(f.key, f.label, f.stack); });
      var taille = choix('font_size', [['xs', 'XS'], ['s', 'S'], ['', 'M'], ['l', 'L'], ['xl', 'XL']]);
      d.appendChild(ligne('Taille du texte', taille.el)); d.appendChild(titre('Police')); d.appendChild(onglets); d.appendChild(liste);
      function majP() {
        var v = etat()[role] || ''; taille.maj();
        Object.keys(ob).forEach(function (k) { ob[k].setAttribute('aria-checked', k === role ? 'true' : 'false'); });
        Object.keys(items).forEach(function (k) { items[k].setAttribute('aria-pressed', k === v ? 'true' : 'false'); });
      }
      return { el: d, maj: majP };
    },
    espacement: function () {
      var d = el('div'), r = el('input', 'pfd-range'), out = el('output', 'pfd-out'), w = el('div', 'pfd-line'), b = O.lineHeight;
      r.type = 'range'; r.min = b.min; r.max = b.max; r.step = b.step; r.setAttribute('aria-label', 'Interligne');
      r.addEventListener('input', function (e) { e.stopPropagation(); var v = Math.round(parseFloat(r.value) * 100) / 100; regler('line_height', v === 1 ? null : v); });
      w.appendChild(r); w.appendChild(out);
      var g = choix('gap', [['s', 'Serré'], ['', 'Normal'], ['l', 'Aéré']]), l = choix('width', [['s', 'Étroite'], ['', 'Normale'], ['l', 'Large']]);
      d.appendChild(ligne('Interligne', w)); d.appendChild(ligne('Espace entre les sections', g.el)); d.appendChild(ligne('Largeur de la page', l.el));
      return { el: d, maj: function () { var v = etat().line_height || 1; r.value = v; out.textContent = Math.round(v * 100) + ' %'; g.maj(); l.maj(); } };
    },
    couleurs: function () {
      var d = el('div'), cle = 'accent', onglets = el('div', 'pfd-seg'), ob = {}, nu = el('div', 'pfd-sw'), pick = el('input', 'pfd-pick'), hex = el('input', 'pfd-hex'), orig = el('button', 'pfd-link', 'Couleur du modèle'), note = el('p', 'pfd-note');
      [['accent', 'Principale'], ['paper', 'Fond'], ['ink', 'Texte']].forEach(function (o) {
        var b = el('button', '', o[1]); b.setAttribute('role', 'tab'); b.addEventListener('click', function () { cle = o[0]; majC(); }); ob[o[0]] = b; onglets.appendChild(b);
      });
      pick.type = 'color'; pick.setAttribute('aria-label', 'Choisir une couleur');
      hex.type = 'text'; hex.maxLength = 7; hex.setAttribute('aria-label', 'Code de la couleur');
      pick.addEventListener('input', function (e) { e.stopPropagation(); reglerCouleur(cle, pick.value); });
      hex.addEventListener('input', function (e) { e.stopPropagation(); if (/^#[0-9a-f]{6}$/i.test(hex.value.trim())) { reglerCouleur(cle, hex.value.trim().toLowerCase()); } });
      orig.addEventListener('click', function () { reglerCouleur(cle, null); });
      var lig = el('div', 'pfd-line'); lig.appendChild(pick); lig.appendChild(hex); lig.appendChild(orig);
      d.appendChild(onglets); d.appendChild(nu); d.appendChild(lig); d.appendChild(note);
      function nuances() {
        var m = modele();
        if (cle === 'accent') { return O.palettes; }
        if (cle === 'paper') { return m.dark ? ['#000000', '#0b1020', '#0d1b17', '#1a100b', '#170f1f', '#18181b'] : ['#ffffff', '#f7f5f3', '#f4f7fb', '#f1f7f3', '#fbf3ee', '#f5f2fb']; }
        return m.dark ? ['#ffffff', '#f2ede6', '#e2e8f0', '#d6e4dc'] : ['#0d0d0d', '#2b1a12', '#1f2937', '#0f2a44', '#12312a'];
      }
      function majC() {
        var m = modele(), v = (etat().colors || {})[cle] || m[cle];
        Object.keys(ob).forEach(function (k) { ob[k].setAttribute('aria-checked', k === cle ? 'true' : 'false'); });
        nu.textContent = '';
        nuances().forEach(function (c) { var b = el('button'); b.style.background = c; b.setAttribute('aria-label', c); b.setAttribute('aria-pressed', c === v ? 'true' : 'false'); b.addEventListener('click', function () { reglerCouleur(cle, c === m[cle] ? null : c); }); nu.appendChild(b); });
        pick.value = v; if (doc.activeElement !== hex) { hex.value = v; }
        orig.hidden = !(etat().colors || {})[cle];
        note.textContent = cle === 'paper' ? (m.dark ? 'Ce modèle est sombre : le fond garde votre teinte, en version foncée.' : 'Ce modèle est clair : le fond garde votre teinte, en version claire.')
          : cle === 'ink' ? 'Le texte est ajusté si besoin pour rester lisible sur le fond.' : '';
      }
      return { el: d, maj: majC };
    },
    style: function () {
      var d = el('div'), c = choix('corners', [['square', 'Droits'], ['', 'Du modèle'], ['round', 'Arrondis']]), b = choix('buttons', [['', 'Du modèle'], ['square', 'Carrés'], ['soft', 'Doux'], ['pill', 'Ronds']]);
      d.appendChild(ligne('Coins des images et des cartes', c.el)); d.appendChild(ligne('Forme des boutons', b.el));
      return { el: d, maj: function () { c.maj(); b.maj(); } };
    },
    animations: function () {
      var F = O.effets, d = el('div'), c = choix('motion', [['', 'Complètes'], ['soft', 'Douces'], ['none', 'Aucune']]), partie = partieVoulue || 'tout', carte = '';
      partieVoulue = '';
      var amb = el('div', 'pfd-chips'), sel = el('select', 'pfd-sel'), selC = el('select', 'pfd-sel'), lig = el('div', 'pfd-line'), ent = el('div', 'pfd-chips'), sur = el('div', 'pfd-chips');
      var ligE = ligne('Apparition', ent), ligS = ligne('Carte survolée ou au milieu de l’écran', sur);
      function puce(t, f) { var b = el('button', 'pfd-chip', t); b.addEventListener('click', f); return b; }
      function voir(p) { window.PHPfEffetVu = p; }
      function poser(s) { if (s.motion === 'none') { delete s.motion; } ecrire(s); }
      function tirer(l, sauf) { var k = Object.keys(l).filter(function (x) { return x !== sauf; }); return k[Math.floor(Math.random() * k.length)]; }
      function mixer() {
        var s = etat(), e = {}, v = {}, avant = '';
        Object.keys(F.parties).forEach(function (p) { e[p] = avant = tirer(F.entrees, avant); });
        ['tout', 'projets', 'services', 'temoignages'].forEach(function (p) { v[p] = avant = tirer(F.survols, avant); });
        s.effets = e; s.survol = v; voir('tout'); poser(s);
      }
      /** cle : effets | survol ; '' = comme le reste du site (ou le modèle) */
      function regle(cle, v) {
        var s = etat(), t = s[cle] || {}, k = partie + (carte ? ':' + carte : '');
        if (v) { t[k] = v; } else { delete t[k]; }
        if (Object.keys(t).length) { s[cle] = t; } else { delete s[cle]; }
        voir(partie); if (v) { poser(s); } else { ecrire(s); }
      }
      amb.appendChild(puce('Mélanger', mixer)); amb.firstChild.classList.add('fort');
      Object.keys(F.ambiances).forEach(function (n) { amb.appendChild(puce(n, function () { var s = etat(), a = JSON.parse(JSON.stringify(F.ambiances[n])); s.effets = a.effets; s.survol = a.survol; voir('tout'); poser(s); })); });
      amb.appendChild(puce('Ceux du modèle', function () { var s = etat(); delete s.effets; delete s.survol; ecrire(s); }));
      Object.keys(F.parties).forEach(function (p) { var o = el('option', '', F.parties[p]); o.value = p; sel.appendChild(o); });
      sel.value = partie; sel.setAttribute('aria-label', 'Partie du site'); selC.setAttribute('aria-label', 'Carte');
      function nombre() {
        var t = { why: 'whySect', projets: 'projetSect', services: 'serviceSect', offres: 'formationPropoSect', temoignages: 'temoignageSect', faq: 'faqSect' }[partie], b = t && doc.getElementById(t);
        return b ? Math.min(F.cartes, b.querySelectorAll(':scope > .dyn-item').length) : 0;
      }
      function cartes() {
        var n = nombre(); selC.textContent = ''; carte = ''; selC.hidden = n < 2;
        for (var i = 0; i <= n; i++) { var o = el('option', '', i ? 'Carte ' + i : 'Toutes les cartes'); o.value = i || ''; selC.appendChild(o); }
      }
      sel.addEventListener('change', function (e) { e.stopPropagation(); partie = sel.value; cartes(); majE(); });
      selC.addEventListener('change', function (e) { e.stopPropagation(); carte = selC.value; majE(); });
      [[ent, 'effets', F.entrees], [sur, 'survol', F.survols]].forEach(function (g) {
        var l = { '': '' }; Object.keys(g[2]).forEach(function (k) { l[k] = g[2][k]; });
        Object.keys(l).forEach(function (k) { var b = puce(l[k], function () { regle(g[1], k); }); b.dataset.v = k; g[0].appendChild(b); });
      });
      function majE() {
        var s = etat(), k = partie + (carte ? ':' + carte : '');
        [[ent, 'effets'], [sur, 'survol']].forEach(function (g) {
          var v = (s[g[1]] || {})[k] || '';
          g[0].firstChild.textContent = carte ? 'Comme les autres' : partie === 'tout' || partie === 'titres' || !(s[g[1]] || {}).tout ? 'Du modèle' : 'Comme le reste';
          [].forEach.call(g[0].children, function (b) { b.setAttribute('aria-pressed', b.dataset.v === v ? 'true' : 'false'); });
        });
        ligS.hidden = partie === 'titres'; c.maj();
      }
      lig.appendChild(sel); lig.appendChild(selC);
      d.appendChild(ligne('Proposer un mélange', amb)); d.appendChild(ligne('Partie à régler', lig)); d.appendChild(ligE); d.appendChild(ligS);
      d.appendChild(ligne('Animations du modèle', c.el));
      // ordinateur : la fenêtre reste ouverte, on compare plusieurs effets à côté de l'aperçu ; téléphone : elle se ferme et laisse voir le résultat
      d.addEventListener('click', function (e) { if (!doc.body.classList.contains('pfs-mob')) { e.stopPropagation(); } });
      cartes();
      return { el: d, maj: majE };
    }
  };
  var BOUTONS = [
    ['police', 'Police', '<path d="M4 20 11 4h2l7 16"/><path d="M7 14h10"/>'],
    ['espacement', 'Espacement', '<path d="M12 6h9M12 12h9M12 18h9M5 5v14M5 5 3 8M5 5l2 3M5 19l-2-3M5 19l2-3"/>'],
    ['couleurs', 'Couleurs', '<path d="M12 3a9 9 0 1 0 0 18c1.5 0 2-1 1.5-2.2-.6-1.5.3-2.8 2-2.8H18a3 3 0 0 0 3-3c0-5.5-4-10-9-10z"/><circle cx="8" cy="10" r="1"/><circle cx="12" cy="7.5" r="1"/><circle cx="16" cy="10" r="1"/>'],
    ['style', 'Style', '<path d="M4 20V10a6 6 0 0 1 6-6h10"/><rect x="10" y="10" width="10" height="10" rx="2"/>'],
    ['animations', 'Animations', '<path d="M4 12h9M4 7h5M4 17h5"/><path d="m14 7 6 5-6 5z"/>']
  ];

  var pane, pop, corps, pied, courant = null, ouvert = '';
  function maj() {
    if (courant) { courant.maj(); }
    if (pied) { pied.hidden = !champ.value; }
  }
  function fermer() {
    if (!ouvert) { return; }
    var b = pane.querySelector('[data-pfd="' + ouvert + '"]'); if (b) { b.setAttribute('aria-expanded', 'false'); }
    ouvert = ''; courant = null; pop.hidden = true; corps.textContent = '';
  }
  function ouvrir(nom, btn) {
    if (ouvert === nom) { fermer(); return; }
    fermer();
    [].forEach.call(pane.querySelectorAll('.pfs-models,.pfs-secs'), function (x) { x.hidden = true; });
    courant = PANNEAUX[nom](); ouvert = nom; corps.appendChild(courant.el); pop.hidden = false;
    pop.setAttribute('aria-label', btn.textContent); btn.setAttribute('aria-expanded', 'true'); maj();
    if (!doc.body.classList.contains('pfs-mob')) {
      var p = pane.getBoundingClientRect(), r = btn.getBoundingClientRect();
      pop.style.left = Math.max(12, Math.min(r.left - p.left + r.width / 2 - pop.offsetWidth / 2, p.width - pop.offsetWidth - 12)) + 'px';
    }
  }

  function monter() {
    pane = doc.querySelector('.pfs-pane');
    var bar = pane && pane.querySelector('.pfs-bar');
    if (!bar) { return; }
    var rang = el('div', 'pfd-bar'); rang.setAttribute('role', 'toolbar'); rang.setAttribute('aria-label', 'Personnaliser le portfolio');
    BOUTONS.forEach(function (o) {
      var b = el('button', 'pfd-btn'); b.dataset.pfd = o[0]; b.title = o[1]; b.setAttribute('aria-label', o[1]); b.setAttribute('aria-haspopup', 'dialog'); b.setAttribute('aria-expanded', 'false');
      b.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + o[2] + '</svg>';
      b.appendChild(el('span', '', { Espacement: 'Espaces', Animations: 'Effets' }[o[1]] || o[1]));
      b.addEventListener('click', function (e) { e.stopPropagation(); ouvrir(o[0], b); });
      rang.appendChild(b);
    });
    // une seule rangée, répartie sur toute la largeur comme la barre du CV (D-096)
    var der = bar.querySelectorAll('.pfs-models-btn'); der[der.length - 1].after(rang);
    pop = el('div', 'pfd-pop'); pop.hidden = true; pop.setAttribute('role', 'dialog');
    corps = el('div'); pied = el('button', 'pfd-link pfd-reset', 'Revenir à l’original');
    pied.addEventListener('click', function () { ecrire({}); });
    pop.appendChild(corps); pop.appendChild(pied); pane.appendChild(pop);
    if (window.phFermerAuChoix) { window.phFermerAuChoix(pop, fermer); }   // un choix fait ferme la fenêtre
    doc.addEventListener('pointerdown', function (e) { if (ouvert && !pop.contains(e.target) && !(e.target.closest && e.target.closest('[data-pfd]'))) { fermer(); } }, true);
    doc.addEventListener('keydown', function (e) { if (e.key === 'Escape') { fermer(); } });
    champ.addEventListener('change', maj);   // Annuler / Rétablir
    maj();
  }
  /** Menu ⋮ d'une rubrique du formulaire : ses effets (portfolio-editor-studio.js) */
  window.PHPfEffets = { parties: O.effets.parties, ouvrir: function (p) { var b = pane && pane.querySelector('[data-pfd="animations"]'); if (!b) { return; } fermer(); partieVoulue = p; ouvrir('animations', b); } };
  function pret(fn) { if (doc.readyState === 'complete') { setTimeout(fn, 0); } else { doc.addEventListener('DOMContentLoaded', fn); } }
  pret(monter);
})();
