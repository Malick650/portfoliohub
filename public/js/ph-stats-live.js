/**
 * PORTFOLIOHUB — page « Statistiques » en direct
 * ─────────────────────────────────────────────────
 * Rafraîchit la zone `.content` toute seule (sans recharger la page, sans perdre la sélection ni la période) :
 *   • toutes les 10 s tant que l'onglet est visible, 60 s s'il est masqué (et dès qu'on y revient) ;
 *   • seulement si la page a réellement changé (comparaison d'une empreinte du contenu) ;
 *   • jamais pendant qu'une fenêtre est ouverte ou qu'un champ de date a le focus ;
 *   • les chiffres qui changent s'animent (compteur + petit « rebond »).
 * Aucune nouvelle route : on relit la même page (même contrôle d'accès côté serveur que la navigation normale).
 * Dépend de PH_LIVE.applyDoc (app/Support/Legacy/ph_live.js) et de buildUrl() défini par la page.
 */
(function () {
  'use strict';
  if (!window.fetch || !document.querySelector('.content')) { return; }

  var VISIBLE_MS = 10000, HIDDEN_MS = 60000;
  var timer = null, busy = false, lastHash = null, lastOk = Date.now(), failures = 0;

  /* Pastille « En direct » */
  var badge = document.createElement('span');
  badge.className = 'ph-live';
  badge.setAttribute('role', 'status');
  var dot = document.createElement('i'), label = document.createElement('span');
  badge.appendChild(dot); badge.appendChild(label);
  function mount() {
    if (badge.isConnected) { return; }
    var host = document.querySelector('.content');
    if (!host) { return; }
    var row = document.createElement('div'); row.className = 'ph-live-row'; row.appendChild(badge);
    host.insertBefore(row, host.firstChild);
  }
  function setState(cls, text) { badge.className = 'ph-live ' + cls; label.textContent = text; }
  function ago() {
    var s = Math.max(0, Math.round((Date.now() - lastOk) / 1000));
    return s < 5 ? 'à l’instant' : (s < 60 ? 'il y a ' + s + ' s' : 'il y a ' + Math.round(s / 60) + ' min');
  }
  function tick() {
    mount();
    if (failures >= 3) { setState('is-error', 'Connexion perdue — nouvelle tentative…'); }
    else if (document.hidden) { setState('is-paused', 'En pause'); }
    else { setState('', 'En direct · ' + ago()); }
  }

  function url() {
    try { if (typeof buildUrl === 'function') { return buildUrl(); } } catch (e) { /* page sans état */ }
    return location.search || '?';
  }
  function blocked() {
    if (document.querySelector('.modal-overlay.open, .modal-bg.open, .preview-overlay.open, #previewModal.open, #deleteModal.open, .ph-sheet.open')) { return true; }
    var a = document.activeElement;
    return !!(a && (a.tagName === 'INPUT' || a.tagName === 'SELECT' || a.tagName === 'TEXTAREA'));
  }
  /** Texte comparé : les durées relatives (« il y a 5 min ») changent seules et ne comptent pas comme une nouveauté. */
  function norm(t) {
    return String(t).replace(/\s+/g, ' ').replace(/(?:il y a \d+\s*(?:s|sec|min|h|j)\b|à l['’]instant)/gi, '~');
  }
  function hash(str) { var h = 5381; for (var i = 0; i < str.length; i++) { h = ((h << 5) + h + str.charCodeAt(i)) | 0; } return h; }

  /* Chiffres : on mémorise l'ancien, on anime vers le nouveau. */
  function readNumbers() {
    var out = {};
    document.querySelectorAll('.stat-pill-val, .pf-stat').forEach(function (el, i) {
      var n = parseInt(String(el.textContent).replace(/[^\d]/g, ''), 10);
      if (!isNaN(n)) { out[i + ':' + el.className] = n; }
    });
    return out;
  }
  function animate(before) {
    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('.stat-pill-val, .pf-stat').forEach(function (el, i) {
      var key = i + ':' + el.className, from = before[key];
      var to = parseInt(String(el.textContent).replace(/[^\d]/g, ''), 10);
      if (from === undefined || isNaN(to) || from === to || reduce) { return; }
      var node = null;
      for (var c = el.firstChild; c; c = c.nextSibling) { if (c.nodeType === 3 && /\d/.test(c.nodeValue)) { node = c; } }
      if (!node) { return; }
      var t0 = performance.now(), dur = 700;
      (function step(now) {
        var p = Math.min(1, (now - t0) / dur), v = Math.round(from + (to - from) * (1 - Math.pow(1 - p, 3)));
        node.nodeValue = ' ' + v.toLocaleString('fr-FR') + ' ';
        if (p < 1) { requestAnimationFrame(step); } else { node.nodeValue = ' ' + to.toLocaleString('fr-FR') + ' '; }
      })(t0);
      if (el.classList.contains('stat-pill-val')) { el.classList.add('is-bump'); }
    });
  }

  function refresh() {
    if (busy || blocked() || !window.PH_LIVE || !PH_LIVE.applyDoc) { schedule(); return; }
    busy = true;
    fetch(url(), { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-PH-Live': '1', 'Accept': 'text/html' } })
      .then(function (r) { if (!r.ok) { throw new Error('http ' + r.status); } return r.text(); })
      .then(function (html) {
        failures = 0; lastOk = Date.now();
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var region = doc.querySelector('.content');
        if (!region) { return; }
        // Les éléments qui varient à chaque requête (jeton, pastille) sont ignorés pour l'empreinte.
        var h = hash(norm(region.textContent));
        if (lastHash !== null && h !== lastHash && !blocked()) {
          var before = readNumbers();
          PH_LIVE.applyDoc(doc, ['.content'], true);
          mount(); animate(before);
        }
        lastHash = h;
      })
      .catch(function () { failures++; })
      .then(function () { busy = false; tick(); schedule(); });
  }
  function schedule() { clearTimeout(timer); timer = setTimeout(refresh, document.hidden ? HIDDEN_MS : VISIBLE_MS); }

  document.addEventListener('visibilitychange', function () { if (!document.hidden) { clearTimeout(timer); refresh(); } tick(); });
  window.addEventListener('online', function () { failures = 0; clearTimeout(timer); refresh(); });
  setInterval(tick, 1000);
  // Empreinte initiale = contenu déjà affiché.
  lastHash = hash(norm(document.querySelector('.content').textContent));
  mount(); tick(); schedule();
})();
