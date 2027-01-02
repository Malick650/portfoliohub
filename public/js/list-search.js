/**
 * Recherche par nom dans les listes « Mes CV », « Mes lettres » et « Mes portfolios ».
 *  - filtre les éléments .cvl-item[data-name] (accents et majuscules ignorés) ;
 *  - se ré-applique après chaque rafraîchissement en direct (événement « live:updated », la zone data-live est remplacée) ;
 *  - ombre sous la barre quand elle est collée sous la barre du haut (même principe que la page des offres d'emploi).
 */
(function () {
  'use strict';
  var bar = document.querySelector('[data-list-search]');
  if (!bar || bar.__ls) { return; }
  bar.__ls = true;
  var input = bar.querySelector('.cvl-search-input'), clear = bar.querySelector('.cvl-search-clear'), count = bar.querySelector('.cvl-search-count');
  var none = document.querySelector('.cvl-search-none');

  function norm(s) { return String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/\s+/g, ' ').trim(); }

  function apply() {
    var q = norm(input.value), words = q ? q.split(' ') : [], shown = 0, total = 0;
    clear.hidden = !input.value;
    var sections = document.querySelectorAll('.cvl');
    for (var s = 0; s < sections.length; s++) {
      var items = sections[s].querySelectorAll('.cvl-item'), secShown = 0, secTotal = 0;
      for (var i = 0; i < items.length; i++) {
        var it = items[i], nm = it.getAttribute('data-name'), hide;
        if (nm === null) { hide = !!q; }                       // carte « Créer un nouveau … » : masquée pendant une recherche
        else {
          secTotal++; total++;
          var hay = norm(nm); hide = false;
          for (var w = 0; w < words.length; w++) { if (hay.indexOf(words[w]) === -1) { hide = true; break; } }
          if (!hide) { secShown++; shown++; }
        }
        it.classList.toggle('is-filtered', hide);
      }
      var empty = sections[s].querySelector('.cvl-empty');
      if (empty) { empty.classList.toggle('is-filtered', !!q); }
      sections[s].classList.toggle('is-filtered-out', !!q && secTotal > 0 && secShown === 0);
    }
    count.textContent = q ? (shown + ' résultat' + (shown > 1 ? 's' : '')) : '';
    if (none) { none.hidden = !(q && total > 0 && shown === 0); }
  }

  input.addEventListener('input', apply);
  input.addEventListener('keydown', function (e) { if (e.key === 'Escape' && input.value) { input.value = ''; apply(); } });
  clear.addEventListener('click', function () { input.value = ''; apply(); input.focus(); });
  document.addEventListener('live:updated', apply);   // zone remplacée en direct : on refiltre
  document.addEventListener('ph:livepatched', apply);

  // Ombre quand la barre est collée sous la barre du haut
  if ('IntersectionObserver' in window) {
    var sentinel = document.createElement('div');
    sentinel.style.cssText = 'height:1px;margin-bottom:-1px;pointer-events:none';
    bar.parentNode.insertBefore(sentinel, bar);
    var hv = getComputedStyle(document.documentElement).getPropertyValue('--header-h').trim(), h = parseFloat(hv) || 68;
    if (/rem$/.test(hv)) { h = Math.round(h * parseFloat(getComputedStyle(document.documentElement).fontSize)); }   // D-147
    new IntersectionObserver(function (en) { bar.classList.toggle('is-stuck', !en[0].isIntersecting); }, { rootMargin: '-' + h + 'px 0px 0px 0px' }).observe(sentinel);
  }
  apply();
})();

/* Ordinateur : au défilement, les affichages (et « Nouveau … » s'il existe) se fixent à droite, sur la ligne de la recherche. */
(function () {
  'use strict';
  if (window.__phOutils) { return; }
  window.__phOutils = true;
  var bar = document.querySelector('[data-list-search]'), attente = false;
  if (!bar) { return; }
  var champ = bar.querySelector('.cvl-search-box');
  function liberer(t) {
    t.style.cssText = ''; t.removeAttribute('data-ph-colle');
    if (t._cale) { t._cale.remove(); t._cale = null; }
    champ.style.maxWidth = '';
  }
  function maj() {
    attente = false;
    var t = document.querySelector('.cvl .cvl-tools');
    document.querySelectorAll('.ph-cale-outils').forEach(function (c) { if (!t || c !== t._cale) { c.remove(); } });
    if (!t) { champ.style.maxWidth = ''; return; }
    if (t._cale && !t._cale.isConnected) { liberer(t); }
    var repere = t._cale || t, r = repere.getBoundingClientRect(), b = bar.getBoundingClientRect();
    /* Téléphone et tablette : les affichages et « Nouveau … » se fixent sous la recherche. */
    if (window.innerWidth < 900) {
      champ.style.maxWidth = '';
      if (!r.height || window.scrollY <= 0 || r.top > b.bottom + 4) { liberer(t); return; }
      if (!t._cale) {
        var m = document.createElement('div');
        m.className = 'ph-cale-outils';
        m.style.cssText = 'flex:0 0 100%;height:' + r.height + 'px';
        t.before(m); t._cale = m;
      }
      var vw = document.documentElement.clientWidth;
      t.setAttribute('data-ph-colle', '');
      t.style.cssText = 'position:fixed;margin:0;z-index:59;box-sizing:border-box;left:0;width:' + vw + 'px;top:' + (b.bottom - 1) + 'px;'
        + 'padding:1px ' + (vw - b.right) + 'px 8px ' + b.left + 'px;background:' + getComputedStyle(bar).backgroundColor
        + ';box-shadow:0 6px 12px -8px rgba(16,24,40,.25)';
      return;
    }
    var haut = b.top + (b.height - r.height) / 2;
    if (!r.width || window.scrollY <= 0 || r.top >= haut || b.width - r.width < 232) { liberer(t); return; }
    if (!t._cale) {
      var c = document.createElement('div');
      c.className = 'ph-cale-outils';
      c.style.cssText = 'flex:0 0 auto;margin-left:auto;width:' + r.width + 'px;height:' + r.height + 'px';
      t.before(c); t._cale = c;
    }
    t.setAttribute('data-ph-colle', '');
    t.style.cssText = 'position:fixed;margin:0;z-index:61;flex-wrap:nowrap;width:' + r.width + 'px;top:' + haut + 'px;left:' + (b.right - r.width) + 'px';
    champ.style.maxWidth = Math.min(560, b.width - r.width - 16) + 'px';
  }
  function demander() { if (!attente) { attente = true; requestAnimationFrame(maj); } }
  window.addEventListener('scroll', demander, { passive: true });
  window.addEventListener('resize', function () { var t = document.querySelector('.cvl .cvl-tools'); if (t) { liberer(t); } demander(); });
  ['ph:bandeau', 'live:updated', 'ph:livepatched', 'input'].forEach(function (e) { document.addEventListener(e, demander); });
  demander();
})();
