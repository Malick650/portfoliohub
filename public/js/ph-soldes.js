/* D-101 — Soldes des passerelles : chaque carte lit son prestataire, seule. Un ancien montant n'est jamais laissé après un échec. */
(function () {
  'use strict';
  var C = window.PH_SOLDES, zone = document.getElementById('phSoldes'); if (!C || !zone) return;
  var $ = function (i) { return document.getElementById(i); }, mode = 'live', tour = 0, derniere = 0, ouverte = '';
  var cartes = Array.prototype.slice.call(zone.querySelectorAll('[data-passerelle]')), relie = {};

  function el(nom, classe, texte) { var e = document.createElement(nom); if (classe) e.className = classe; if (texte != null) e.textContent = texte; return e; }
  function montant(affiche, devise, lieu) {
    var b = el('div', 'sd-bloc'), m = el('span', 'sd-montant', affiche);
    m.appendChild(document.createTextNode(' ')); m.appendChild(el('small', '', devise || 'monnaie non précisée')); b.appendChild(m);
    if (lieu) b.appendChild(el('span', 'sd-lieu', lieu));
    return b;
  }
  function liste(l) {
    var u = el('ul', 'sd-lignes');
    l.forEach(function (x) { var i = el('li'); i.appendChild(el('span', '', x.nom)); i.appendChild(el('b', '', x.affiche + (x.devise ? ' ' + x.devise : ''))); u.appendChild(i); });
    return u;
  }
  function dire(corps, texte, non) { var p = el('p', 'sd-dit' + (non ? ' non' : ''), texte); corps.appendChild(p); return p; }

  function dessiner(carte, s) {
    var p = carte.dataset.passerelle, corps = carte.querySelector('.sd-corps'), b = carte.querySelector('[data-cle]');
    var deplie = corps.querySelector('details[open]');
    corps.textContent = ''; carte.setAttribute('aria-busy', 'false');
    relie[p] = s.etat !== 'cle';
    if (b) { b.hidden = !relie[p]; b.textContent = 'Changer la clé'; }
    carte.querySelector('.sd-heure').textContent = s.etat === 'ok' ? 'Lu à ' + new Date(s.lu_le).toLocaleTimeString('fr-FR') : s.etat === 'cle' ? 'Non relié' : 'Lecture impossible';
    if (s.etat === 'cle') {
      dire(corps, s.message);
      if (C.chef) { var r = el('button', '', 'Relier ' + C.passerelles[p].nom); r.type = 'button'; r.onclick = function () { fenetre(p); }; corps.appendChild(r); }
      return;
    }
    if (s.etat !== 'ok') { dire(corps, s.message, true); return; }
    var pleins = s.lignes.filter(function (l) { return !l.nul; }), vides = s.lignes.filter(function (l) { return l.nul; });
    if (s.total !== null) { corps.appendChild(montant(s.total, s.lignes[0].devise)); corps.appendChild(liste(s.lignes)); }
    else {
      pleins.forEach(function (l) { corps.appendChild(montant(l.affiche, l.devise, l.nom)); });
      if (!pleins.length) corps.appendChild(montant('0', s.lignes[0].devise, vides.length > 1 ? 'Tous les portefeuilles sont vides' : vides[0].nom));
      if (vides.length > (pleins.length ? 0 : 1)) {
        var d = el('details'); d.open = !!deplie;
        d.appendChild(el('summary', '', vides.length > 1 ? 'Voir les ' + vides.length + ' portefeuilles à 0' : 'Voir le portefeuille à 0')); d.appendChild(liste(vides)); corps.appendChild(d);
      }
    }
    if (C.passerelles[p].note) corps.appendChild(el('p', 'sd-note', C.passerelles[p].note));
  }

  function lire(carte, t) {
    carte.setAttribute('aria-busy', 'true');
    return fetch(C.base + '/api/admin/soldes?passerelle=' + carte.dataset.passerelle + '&mode=' + mode, { headers: { Accept: 'application/json' }, cache: 'no-store' })
      .then(function (r) { if (!r.ok) throw r.status; return r.json(); })
      .then(function (d) { return d.solde; })
      .catch(function (e) { return { etat: 'erreur', lignes: [], total: null, message: e === 429 ? 'Trop de lectures. Réessayez dans une minute.' : 'Le site ne répond pas. Vérifiez votre connexion.' }; })
      .then(function (s) { if (t === tour) dessiner(carte, s); });
  }
  function tout() {
    var t = ++tour, b = $('sdActualiser'); derniere = Date.now(); b.setAttribute('aria-busy', 'true');
    return Promise.all(cartes.map(function (c) { return lire(c, t); })).then(function () { if (t === tour) b.setAttribute('aria-busy', 'false'); });
  }
  $('sdActualiser').addEventListener('click', tout);
  window.phSoldesMode = function (m) {
    m = m === 'sandbox' ? 'sandbox' : 'live'; if (m === mode && derniere) return;
    mode = m;
    cartes.forEach(function (c) { var k = c.querySelector('.sd-corps'); k.textContent = ''; k.appendChild(el('span', 'sd-attente')); c.querySelector('.sd-heure').textContent = 'Lecture en cours…'; });
    tout();
  };
  // En direct : relu chaque minute quand la page est sous les yeux, et au retour sur la page.
  function suivre() { if (!document.hidden && Date.now() - derniere >= 60000) tout(); }
  setInterval(suivre, 15000); document.addEventListener('visibilitychange', suivre);

  // ── Clé (super administrateur) ──
  var f = $('sdFenetre');
  function fenetre(p) {
    var c = C.passerelles[p], a = el('a', '', c.nom); ouverte = p;
    a.href = c.page[mode]; a.target = '_blank'; a.rel = 'noopener noreferrer';
    $('sdFenT').textContent = 'Relier ' + c.nom + (mode === 'sandbox' ? ' (essai)' : '');
    var h = $('sdFenAide'); h.textContent = 'Copiez la clé ' + (mode === 'sandbox' ? 'd’essai' : 'réelle') + ' depuis votre compte '; h.appendChild(a);
    h.appendChild(document.createTextNode('. Elle est chiffrée, et ce site s’en sert seulement pour lire le solde.'));
    $('sdFenL').textContent = c.cle; $('sdCle').value = ''; $('sdErr').hidden = true; $('sdRetirer').hidden = !relie[p]; f.showModal(); $('sdCle').focus();
  }
  function envoyer(action) {
    var p = ouverte, m = mode, err = $('sdErr'), ok = $('sdOk'); if (ok.disabled) return;
    err.hidden = true;
    if (action === 'enregistrer' && !$('sdCle').value.trim()) { err.textContent = 'Collez d’abord la clé.'; err.hidden = false; $('sdCle').focus(); return; }
    ok.disabled = true; ok.textContent = 'Vérification…';
    fetch(C.base + '/api/admin/soldes/cle', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': C.jeton },
      body: JSON.stringify({ action: action, passerelle: p, mode: m, cle: action === 'enregistrer' ? $('sdCle').value : '' }) })
      .then(function (r) { return r.json(); }).catch(function () { return { success: false, message: 'Le site ne répond pas. Réessayez.' }; })
      .then(function (d) {
        ok.disabled = false; ok.textContent = 'Vérifier et enregistrer';
        if (!d.success) { err.textContent = d.message || 'La clé n’a pas été enregistrée.'; err.hidden = false; return; }
        f.close(); if (window.showToast) showToast(d.message, 'success'); tout();
      });
  }
  if (f) {
    f.addEventListener('close', function () { $('sdCle').value = ''; });
    $('sdForme').addEventListener('submit', function (e) { e.preventDefault(); envoyer('enregistrer'); });
    $('sdFermer').addEventListener('click', function () { f.close(); });
    $('sdRetirer').addEventListener('click', function () { envoyer('retirer'); });
    zone.addEventListener('click', function (e) { var b = e.target.closest('[data-cle]'); if (b) fenetre(b.closest('[data-passerelle]').dataset.passerelle); });
  }
  window.phSoldesMode(window.PH_SOLDES_MODE || 'live');
})();
