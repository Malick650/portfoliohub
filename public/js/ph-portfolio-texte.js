/*
 * PortfolioHub — formulaire du portfolio : mise en forme (gras, italique…) et « Suggestions de l'IA », comme sur le CV.
 * Branché au serveur :
 *  - le <textarea> d'origine reste la source de vérité et reçoit du TEXTE SIMPLE : enregistrement et aperçu inchangés,
 *    la version mise en forme est envoyée à part (textes_riches) ;
 *  - les suggestions viennent de POST /api/utilisateur/portfolio/ai/suggest.
 */
(function () {
  'use strict';
  // Repérés par leur bloc (dyn-projet-1…), pas par un attribut : en retirer un avait fait disparaître ces boutons de six parties (D-161)
  var CHAMPS = '#inp-bio,.dyn-item[id^="dyn-"] textarea.form-textarea:not(.sep-texte)';
  var natif = Object.getOwnPropertyDescriptor(HTMLTextAreaElement.prototype, 'value');
  var SUGGESTIBLES = { bio: 1, why: 1, projet: 1, service: 1, formationPropo: 1, faq: 1 };
  var zones = [];
  function cle(t) { return String(t).replace(/\s+/g, ' ').trim(); }

  var LISTES = { why: 'pourquoi_moi', projet: 'projets', service: 'services', formationPropo: 'formations_proposees', temoignage: 'temoignages', faq: 'faq' };
  /* Quel champ est-ce ? k = liste, n = rang parmi les champs de cette liste qui ont le même texte. */
  function repere(ta) {
    var genre = type(ta), texteTa = cle(natif.get.call(ta));
    if (genre === 'bio') { return { k: 'bio', n: 0 }; }
    var memes = Array.prototype.filter.call(document.querySelectorAll(CHAMPS), function (x) { return type(x) === genre && cle(natif.get.call(x)) === texteTa; });
    return { k: LISTES[genre], n: Math.max(0, memes.indexOf(ta)) };
  }

  /* Textes mis en forme à enregistrer : [{t: texte simple, h: HTML, k, n}] — le serveur assainit. */
  window.phPfRiches = function () {
    return zones.filter(function (z) { return z.zone.isConnected && z.zone.querySelector('b,strong,i,em,u,a,ul,ol,[style*="text-align"],[align]'); })
      .map(function (z) { var r = repere(z.ta); return { t: natif.get.call(z.ta), h: z.zone.innerHTML.replace(/ align="(left|center|right|justify)"/g, ' style="text-align:$1"'), k: r.k, n: r.n }; });
  };

  /* Ce que l'on sait pour les suggestions : titre, compétences, et les autres champs du même bloc. */
  function faits(ta) {
    var out = [], v = function (id) { var e = document.getElementById(id); return e ? e.value.trim() : ''; };
    if (v('inp-title')) { out.push('Job title: ' + v('inp-title')); }
    if (v('inp-bio') && ta.id !== 'inp-bio') { out.push('About: ' + v('inp-bio')); }
    if (typeof window.collectDynSection === 'function') {
      try { var c = window.collectDynSection('competence'); if (c && c.length) { out.push('Skills: ' + c.map(function (x) { return typeof x === 'string' ? x : (x.nom || x.titre || ''); }).filter(Boolean).join(', ')); } } catch (e) { /* liste absente */ }
    }
    var bloc = ta.closest('.dyn-item');
    if (bloc) {
      bloc.querySelectorAll('input[type=text], input:not([type])').forEach(function (i) {
        if (i.value.trim()) { var g = i.closest('.form-group'), l = g && g.querySelector('.form-label'); out.push((l ? l.textContent.trim() : (i.placeholder || 'Item')) + ': ' + i.value.trim()); }
      });
    }
    if (ta.value.trim()) { out.push('Current draft: ' + ta.value.trim()); }
    return out;
  }
  var IC = {
    bold: '<path d="M6 4h8a4 4 0 010 8H6zM6 12h9a4 4 0 010 8H6z"/>',
    italic: '<path d="M19 4h-9M14 20H5M15 4L9 20"/>',
    underline: '<path d="M6 3v7a6 6 0 0012 0V3M4 21h16"/>',
    link: '<path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/>',
    ul: '<path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/>',
    ol: '<path d="M10 6h11M10 12h11M10 18h11M4 4h1.5v5M3.5 15.5c0-1 3-1 3 .3S3.5 18 3.5 20h3"/>',
    left: '<path d="M3 6h18M3 12h12M3 18h15"/>',
    center: '<path d="M3 6h18M6 12h12M4 18h16"/>',
    right: '<path d="M3 6h18M9 12h12M6 18h15"/>',
    ia: '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/><path d="M19 16l.7 2.3L22 19l-2.3.7L19 22l-.7-2.3L16 19l2.3-.7z"/>'
  };
  function svg(n) { return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + IC[n] + '</svg>'; }
  function el(tag, cls, txt) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (txt) { e.textContent = txt; } return e; }
  function bouton(cls, html, label, action) {
    var b = el('button', cls); b.type = 'button'; b.innerHTML = html; b.title = label; b.setAttribute('aria-label', label); b.setAttribute('data-ph-libre', '');
    b.addEventListener('mousedown', function (e) { e.preventDefault(); });   // garde la sélection dans la zone de texte
    b.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); action(b); });
    return b;
  }
  function type(ta) {
    if (ta.id === 'inp-bio') { return 'bio'; }
    var b = ta.closest('.dyn-item'), m = b && /^dyn-([a-zA-Z]+)-/.exec(b.id);
    return m ? m[1] : '';
  }

  /* HTML de la zone → texte simple (listes rendues par « • » ou « 1. »). */
  function texte(racine) {
    var s = '';
    function ligne() { if (s && s.slice(-1) !== '\n') { s += '\n'; } }
    (function lire(n) {
      Array.prototype.forEach.call(n.childNodes, function (c) {
        if (c.nodeType === 3) { s += c.nodeValue.replace(/\u00a0/g, ' '); return; }
        if (c.nodeType !== 1) { return; }
        var t = c.tagName;
        if (t === 'BR') { s += '\n'; return; }
        if (/^(DIV|P|UL|OL|LI)$/.test(t)) { ligne(); }
        if (t === 'LI') { s += c.parentNode.tagName === 'OL' ? (Array.prototype.indexOf.call(c.parentNode.children, c) + 1) + '. ' : '• '; }
        lire(c);
        if (t === 'A') { var h = c.getAttribute('href') || ''; if (h && h.indexOf(c.textContent) === -1) { s += ' (' + h + ')'; } }
        if (/^(DIV|P|UL|OL|LI)$/.test(t)) { ligne(); }
      });
    })(racine);
    return s.replace(/\n+$/, '');
  }

  function equiper(ta) {
    if (ta.__phRte || !ta.matches(CHAMPS)) { return; }
    ta.__phRte = true;
    var max = ta.maxLength > 0 ? ta.maxLength : 0;
    var zone = el('div', 'cv-rte'); zone.contentEditable = 'true'; zone.setAttribute('role', 'textbox'); zone.setAttribute('aria-multiline', 'true');
    var groupe = ta.closest('.form-group'), titre = groupe && groupe.querySelector('.form-label');
    zone.setAttribute('aria-label', titre ? titre.textContent.trim() : 'Texte');
    zone.setAttribute('data-placeholder', ta.getAttribute('placeholder') || '');
    var barre = el('div', 'cv-rte-toolbar'); barre.setAttribute('role', 'toolbar'); barre.setAttribute('aria-label', 'Mise en forme');
    var cadre = el('div', 'cv-rte-wrap ph-pf-rte'); cadre.appendChild(zone); cadre.appendChild(barre);
    // APRÈS le textarea : le code du formulaire repère certains champs par leur rang.
    ta.parentNode.insertBefore(cadre, ta.nextSibling);
    ta.classList.add('cv-rte-source'); ta.setAttribute('data-champ-fixe', ''); ta.tabIndex = -1;

    var envoi = false;
    function lire() {
      var v = natif.get.call(ta);
      if (texte(zone) !== v.replace(/\n+$/, '')) { zone.textContent = ''; v.split('\n').forEach(function (l, i) { if (i) { zone.appendChild(el('br')); } zone.appendChild(document.createTextNode(l)); }); }
    }
    function ecrire() {
      var v = texte(zone);
      if (!v.trim()) { v = ''; if (!zone.querySelector('li')) { zone.innerHTML = ''; } }
      if (max && v.length > max) { v = v.slice(0, max); }
      envoi = true; natif.set.call(ta, v); ta.dispatchEvent(new Event('input', { bubbles: true })); envoi = false;
    }
    Object.defineProperty(ta, 'value', { configurable: true,
      get: function () { return natif.get.call(this); },
      set: function (v) { natif.set.call(this, v); if (!envoi) { lire(); } } });
    lire();
    zones.push({ ta: ta, zone: zone });
    // Mise en forme enregistrée (déjà assainie par le serveur)
    var ici = repere(ta);
    var connu = (window.PH_PF_RICHES || []).filter(function (r) { return cle(r.t) === cle(natif.get.call(ta)) && (!r.k || (r.k === ici.k && r.n === ici.n)); })[0];
    if (connu) { zone.innerHTML = connu.h; }
    zone.addEventListener('input', function (e) { e.stopPropagation(); ecrire(); });
    function inserer(t) {
      if (max) { t = t.slice(0, Math.max(0, max - texte(zone).length + String(window.getSelection()).length)); }
      if (t) { document.execCommand('insertText', false, t); }
    }
    zone.addEventListener('beforeinput', function (e) {
      if (max && /^insert/.test(e.inputType) && texte(zone).length >= max && !String(window.getSelection())) { e.preventDefault(); }
    });
    zone.addEventListener('paste', function (e) { e.preventDefault(); inserer((e.clipboardData || window.clipboardData).getData('text/plain')); });
    zone.addEventListener('drop', function (e) { e.preventDefault(); inserer(e.dataTransfer.getData('text/plain')); });

    function commande(nom, arg) { zone.focus(); document.execCommand(nom, false, arg || null); ecrire(); }
    [['bold', 'bold', 'Gras'], ['italic', 'italic', 'Italique'], ['underline', 'underline', 'Souligné'], null,
      ['link', null, 'Insérer un lien'], null, ['ul', 'insertUnorderedList', 'Liste à puces'], ['ol', 'insertOrderedList', 'Liste numérotée'], null,
      ['left', 'justifyLeft', 'Aligné à gauche'], ['center', 'justifyCenter', 'Centré'], ['right', 'justifyRight', 'Aligné à droite']].forEach(function (d) {
      if (!d) { barre.appendChild(el('span', 'cv-rte-sep')); return; }
      barre.appendChild(bouton('cv-rte-btn', svg(d[0]), d[2], function () { if (d[1]) { commande(d[1]); } else { lien(); } }));
    });

    function lien() {
      var deja = barre.querySelector('.cv-rte-linkform'); if (deja) { deja.remove(); return; }
      var s = window.getSelection(), plage = s.rangeCount && zone.contains(s.anchorNode) ? s.getRangeAt(0).cloneRange() : null;
      var f = el('div', 'cv-rte-linkform'), champ = el('input', 'cv-rte-linkinput'), ok = el('button', 'cv-rte-linkok', 'Appliquer');
      champ.type = 'url'; champ.placeholder = 'https://exemple.com'; champ.setAttribute('aria-label', 'Adresse du lien'); ok.type = 'button';
      champ.addEventListener('input', function (e) { e.stopPropagation(); });
      champ.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); ok.click(); } });
      ok.addEventListener('click', function () {
        var u = champ.value.trim(); if (!u || /\s/.test(u)) { champ.classList.add('is-invalid'); return; }
        if (!/^(https?:\/\/|mailto:|tel:)/i.test(u)) { u = 'https://' + u; }
        f.remove(); zone.focus();
        if (plage) { var x = window.getSelection(); x.removeAllRanges(); x.addRange(plage); }
        if (window.getSelection().isCollapsed) { inserer(u); ecrire(); } else { commande('createLink', u); }
      });
      f.appendChild(champ); f.appendChild(ok); barre.appendChild(f); champ.focus();
    }

    var genre = type(ta);
    if (!SUGGESTIBLES[genre] || window.PH_PF_IA === false) { return; }   // témoignage : ce sont les mots du client, pas de suggestion
    var panneau = null;
    function fermer() { if (panneau) { panneau.remove(); panneau = null; } }
    function poser(t, ajouter) {
      var v = ajouter && ta.value.trim() ? ta.value + '\n' + t : t;
      ta.value = max ? v.slice(0, max) : v; ecrire(); fermer();
    }
    function demander() {
      return fetch((window.BASE_PATH || (typeof BASE_PATH !== 'undefined' ? BASE_PATH : '')) + '/api/utilisateur/portfolio/ai/suggest', {
        method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ field: genre, facts: faits(ta) })
      }).then(function (rep) {
        if (rep.status === 429) { throw new Error('Trop de demandes : patientez quelques minutes puis réessayez.'); }
        if (rep.status === 419) { throw new Error('Session expirée : rechargez la page puis réessayez.'); }
        return rep.json().catch(function () { throw new Error('Suggestions indisponibles pour le moment.'); });
      }).then(function (r) {
        if (!r || !r.success) { throw new Error((r && (r.error || r.message)) || 'Suggestions indisponibles.'); }
        return r.suggestions;
      });
    }
    function choisir(t) {
      if (!ta.value.trim()) { poser(t); return; }
      panneau.textContent = '';
      panneau.appendChild(el('div', 'cvai-note', 'Vous avez déjà un texte. Que faire ?'));
      var r = el('div', 'ph-pf-choix');
      var plein = max && ta.value.length + t.length + 1 > max;
      if (!plein) { r.appendChild(bouton('cv-rte-action', 'Ajouter à la suite', 'Ajouter à la suite', function () { poser(t, true); })); }
      r.appendChild(bouton('cv-rte-action', 'Remplacer', 'Remplacer le texte', function () { poser(t); }));
      r.appendChild(bouton('cv-rte-action', 'Annuler', 'Annuler', fermer));
      panneau.appendChild(r);
    }
    var ia = bouton('cv-rte-action', svg('ia') + '<span>Suggestions de l’IA</span>', 'Suggestions de l’IA', function () {
      if (panneau) { fermer(); return; }
      panneau = el('div', 'cvai-panel');
      var attente = el('div', 'ph-pf-note', 'L’IA rédige vos suggestions…'); attente.setAttribute('role', 'status');
      panneau.appendChild(attente); cadre.insertBefore(panneau, barre);
      var courant = panneau;
      demander().then(function (textes) {
        if (panneau !== courant) { return; }
        attente.remove();
        var liste = el('div', 'cvai-suggestions');
        textes.forEach(function (t) {
          var c = bouton('cvai-card', '', 'Ajouter cette suggestion', function () { choisir(t); });
          c.appendChild(el('span', 'cvai-text', t)); liste.appendChild(c);
        });
        courant.appendChild(liste);
      }).catch(function (e) { if (panneau === courant) { attente.textContent = e.message || 'Suggestions indisponibles.'; } });
    });
    var actions = el('div', 'cv-rte-extra'), g = el('div', 'cv-rte-actiongroup'); g.appendChild(ia); actions.appendChild(g); barre.appendChild(actions);
    if (window.PHEditeurs) { window.PHEditeurs.passage(actions, barre); }   // passé à la ligne : toute la largeur, comme le CV
  }

  function parcourir(r) {
    if (r.matches && r.matches('textarea')) { equiper(r); }
    if (r.querySelectorAll) { r.querySelectorAll('textarea').forEach(equiper); }
  }
  function demarrer() {
    parcourir(document);
    new MutationObserver(function (m) { m.forEach(function (x) { x.addedNodes.forEach(function (n) { if (n.nodeType === 1) { parcourir(n); } }); }); })
      .observe(document.body, { childList: true, subtree: true });
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', demarrer); } else { demarrer(); }
})();
