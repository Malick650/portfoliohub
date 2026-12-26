/* Statistiques : onglets « audience », parts en %, libellés des visites sur téléphone.
   Chargé APRÈS ph-stats-live.js et relancé à chaque remplacement du contenu. */
(function () {
  'use strict';
  var choisi = 0;
  function enhance() {
    document.querySelectorAll('.detail-grid:not(.is-tabbed)').forEach(function (grid) {
      var cards = [].slice.call(grid.querySelectorAll(':scope > .dcard'));
      if (!cards.length) { return; }
      var tabs = document.createElement('div');
      tabs.className = 'st-tabs'; tabs.setAttribute('role', 'tablist');
      function show(i) {
        choisi = i;
        cards.forEach(function (c, k) { c.classList.toggle('is-on', k === i); tabs.children[k].setAttribute('aria-selected', String(k === i)); });
      }
      cards.forEach(function (card, i) {
        var b = document.createElement('button');
        b.type = 'button'; b.setAttribute('role', 'tab');
        b.textContent = card.querySelector('.dcard-title').textContent.trim();
        b.addEventListener('click', function () { show(i); });
        tabs.appendChild(b);
        var counts = [].slice.call(card.querySelectorAll('.bar-count'));
        var nums = counts.map(function (c) { return parseInt(c.textContent.replace(/\D/g, ''), 10) || 0; });
        var total = nums.reduce(function (a, n) { return a + n; }, 0);
        counts.forEach(function (c, k) { if (total) { c.setAttribute('data-p', Math.round(nums[k] * 100 / total) + ' %'); } });
      });
      grid.insertBefore(tabs, grid.firstChild);
      grid.classList.add('is-tabbed');
      show(Math.min(choisi, cards.length - 1));
    });
    document.querySelectorAll('.vtable').forEach(function (t) {
      var heads = [].map.call(t.querySelectorAll('thead th'), function (h) { return h.textContent.trim(); });
      t.querySelectorAll('tbody tr').forEach(function (tr) {
        [].forEach.call(tr.children, function (td, i) { if (!td.hasAttribute('data-l')) { td.setAttribute('data-l', heads[i] || ''); } });
      });
    });
  }
  enhance();
  new MutationObserver(enhance).observe(document.body, { childList: true, subtree: true });
})();

/* Téléphone : sélecteur en panneau, actions du document, dates repliées, visites par 5. */
(function () {
  'use strict';
  function el(tag, cls, text) {
    var n = document.createElement(tag);
    n.className = cls; if (text) { n.textContent = text; }
    if (tag === 'button') { n.type = 'button'; }
    return n;
  }
  function enhance() {
    document.querySelectorAll('.stats-layout:not(.ph-ready)').forEach(function (layout) {
      var list = layout.querySelector('.pf-list');
      var card = list && (list.querySelector('.pf-list-card.selected') || list.querySelector('.pf-list-card'));
      if (!card) { return; }
      layout.classList.add('ph-ready');
      list.classList.add('ph-sheet');
      var pick = el('button', 'ph-pick'), back = el('button', 'ph-backdrop'), acts = el('div', 'ph-actions');
      var name = card.querySelector('.pf-list-name');
      pick.appendChild(el('b', '', name ? name.textContent.trim() : 'Choisir'));
      pick.appendChild(el('span', '', 'Changer ▾'));
      pick.setAttribute('aria-expanded', 'false');
      back.setAttribute('aria-label', 'Fermer la liste');
      function toggle(open) {
        list.classList.toggle('open', open); back.classList.toggle('open', open);
        pick.setAttribute('aria-expanded', String(open));
      }
      pick.addEventListener('click', function () { toggle(true); });
      back.addEventListener('click', function () { toggle(false); });
      list.addEventListener('click', function () { toggle(false); }, true);
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { toggle(false); } });
      [['edit', 'Modifier', ''], ['view', 'Voir', ''], ['delete', 'Supprimer', 'sup']].forEach(function (a) {
        var source = card.querySelector('.icon-btn.' + a[0]);
        if (!source) { return; }
        var b = el('button', a[2], a[1]);
        var ico = source.querySelector('svg');
        if (ico) { b.insertBefore(ico.cloneNode(true), b.firstChild); }
        b.addEventListener('click', function () { source.click(); });
        acts.appendChild(b);
      });
      [pick, acts, back].forEach(function (n) { layout.insertBefore(n, list); });
    });
    document.querySelectorAll('.date-filter-bar:not(.ph-ready)').forEach(function (bar) {
      var inputs = bar.querySelector('.date-inputs');
      if (!inputs) { return; }
      bar.classList.add('ph-ready');
      var b = el('button', 'ph-dates-btn', 'Choisir des dates');
      b.addEventListener('click', function () { bar.classList.toggle('ph-open'); });
      bar.insertBefore(b, inputs);
    });
    document.querySelectorAll('.vtable:not(.ph-ready)').forEach(function (table) {
      table.classList.add('ph-ready');
      var rows = [].slice.call(table.querySelectorAll('tbody tr'));
      if (rows.length <= 5) { return; }
      rows.slice(5).forEach(function (r) { r.classList.add('ph-more'); });
      var more = el('button', 'ph-voir-plus', 'Voir plus de visites');
      more.addEventListener('click', function () {
        rows.filter(function (r) { return r.classList.contains('ph-more'); }).slice(0, 10)
          .forEach(function (r) { r.classList.remove('ph-more'); });
        if (!table.querySelector('.ph-more')) { more.remove(); }
      });
      table.parentNode.appendChild(more);
    });
  }
  enhance();
  new MutationObserver(enhance).observe(document.body, { childList: true, subtree: true });
})();

/* Recherche par nom, filtre de statut, tri des CV. L'état est gardé ici : il survit aux mises à jour en direct de la page. */
(function () {
  'use strict';
  var etat = { tab: '', q: '', statut: '', tri: 'vues', ouvert: false }, prevu = false;
  function norm(t) { return String(t || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase(); }
  function classe(n, c, oui) { if (n.classList.contains(c) !== oui) { n.classList.toggle(c, oui); } }

  function appliquer() {
    prevu = false;
    var tools = document.querySelector('.st-tools');
    if (!tools) { return; }
    var tab = tools.getAttribute('data-tab');
    if (etat.tab !== tab) { etat.tab = tab; etat.q = ''; etat.statut = ''; etat.tri = 'vues'; }
    var champ = tools.querySelector('#stQ');
    if (champ.value !== etat.q && document.activeElement !== champ) { champ.value = etat.q; }
    tools.querySelectorAll('[data-statut]').forEach(function (b) { classe(b, 'active', b.getAttribute('data-statut') === etat.statut); });
    tools.querySelectorAll('[data-tri]').forEach(function (b) { classe(b, 'active', b.getAttribute('data-tri') === etat.tri); });
    classe(tools, 'open', etat.ouvert);
    var f = tools.querySelector('.st-fbtn');
    classe(f, 'on', !!etat.statut || etat.ouvert);
    f.setAttribute('aria-expanded', String(etat.ouvert));
    document.documentElement.style.setProperty('--st-h', tools.parentNode.offsetHeight + 'px');

    var layout = document.querySelector('.stats-layout');
    var list = layout && layout.querySelector('.pf-list');
    if (!list) { return; }
    var q = norm(etat.q).trim(), vus = 0;
    var cartes = [].slice.call(list.querySelectorAll('.pf-list-card'));
    cartes.forEach(function (c) {
      var ok = (!q || norm(c.getAttribute('data-q')).indexOf(q) !== -1) && (!etat.statut || c.getAttribute('data-statut') === etat.statut);
      classe(c, 'st-off', !ok);
      if (ok) { vus++; }
    });
    if (tab === 'cv') {
      cartes.slice().sort(function (a, b) { return (+b.getAttribute('data-' + etat.tri)) - (+a.getAttribute('data-' + etat.tri)); })
        .forEach(function (c, i) { if (c.style.order !== String(i)) { c.style.order = i; } });
    }
    classe(layout, 'st-actif', !!(q || etat.statut));
    var vide = list.querySelector('.st-vide');
    if (!vide) {
      vide = document.createElement('div'); vide.className = 'st-vide';
      vide.textContent = 'Aucun résultat. Modifiez la recherche ou les filtres.';
      list.appendChild(vide);
    }
    classe(vide, 'on', !vus);
  }
  /* téléphone : après une recherche faite en bas de page, on remonte jusqu'aux résultats */
  function montrer() {
    var liste = document.querySelector('.stats-layout.st-actif .pf-list'), barre = document.querySelector('.st-sticky');
    if (window.innerWidth > 640 || !liste || !barre) { return; }
    var ecart = liste.getBoundingClientRect().top - barre.getBoundingClientRect().bottom - 8;
    if (ecart < 0) { window.scrollBy(0, ecart); }
  }
  function planifier() { if (!prevu) { prevu = true; requestAnimationFrame(appliquer); } }

  document.addEventListener('input', function (e) { if (e.target.id === 'stQ') { etat.q = e.target.value; appliquer(); montrer(); } });
  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('.st-tools button') : null;
    if (b) {
      if (b.hasAttribute('data-statut')) { etat.statut = b.getAttribute('data-statut'); }
      else if (b.hasAttribute('data-tri')) { etat.tri = b.getAttribute('data-tri'); }
      else if (b.classList.contains('st-fbtn')) { etat.ouvert = !etat.ouvert; }
      appliquer(); montrer();
      return;
    }
    /* téléphone : choisir un résultat referme la recherche et montre ses statistiques */
    if (window.innerWidth <= 640 && e.target.closest && e.target.closest('.st-actif .pf-list-card') && !e.target.closest('.list-icon-row')) {
      etat.q = ''; etat.statut = ''; etat.ouvert = false;
      var champ = document.getElementById('stQ'); if (champ) { champ.value = ''; champ.blur(); }
      planifier(); window.scrollTo(0, 0);
    }
  }, true);
  window.addEventListener('resize', planifier);
  appliquer();
  new MutationObserver(planifier).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'data-q'] });
})();

