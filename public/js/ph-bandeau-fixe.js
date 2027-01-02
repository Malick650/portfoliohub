/* Messages d'abonnement : fixés sous la barre du haut dès qu'ils l'atteignent ; les éléments déjà collants passent dessous. */
(function () {
  if (window.__phBandeau) return; window.__phBandeau = true;
  var BANDEAUX = '.plan-alert,.limit-hero,.cv-modiflimit-banner,[data-ph-bandeau]';
  var COLLANTS = '.section-block-title.pfs-title,.cvs-acc-head.is-open,.cvl-search,.search-wrap,.nt-barre,.notif-tabs,.tabs-bar,.st-sticky,.df-tabs,.api-tabs';
  var CSS = document.createElement('style');
  CSS.textContent = '.ph-fixe{position:fixed!important;margin:0!important;z-index:95!important;box-sizing:border-box!important;box-shadow:0 8px 18px -10px rgba(15,23,42,.45)!important;max-height:45vh;overflow:auto}'
    + '@media(max-width:768px){.limit-hero.ph-fixe{padding:10px 12px!important}.limit-hero.ph-fixe .limit-hero-text,.limit-hero.ph-fixe .limit-hero-icon{display:none!important}.limit-hero.ph-fixe .limit-hero-title{font-size:.9rem!important;margin:0 0 6px!important}}';
  CSS.textContent += '.ph-a-croix{padding-right:52px!important}.ph-a-croix:not(.ph-fixe){position:relative!important}[data-ph-ferme]{display:none!important}'
    + '.ph-croix{position:absolute;top:8px;right:8px;width:32px;height:32px;display:flex;align-items:center;justify-content:center;padding:0;border:0;border-radius:8px;background:transparent;color:inherit;font-size:1.375rem;line-height:1;cursor:pointer}.ph-croix:hover{background:rgba(127,127,127,.18)}';
  /* en montant, le message passe devant la barre de recherche, jamais dessous ; seulement au moment où ils se croisent, sinon il couvrirait les listes ouvertes */
  CSS.textContent += '.ph-devant:not(.ph-fixe){position:relative!important;z-index:94!important}';
  document.head.appendChild(CSS);

  var fermes = {};   /* en mémoire seulement : tout réapparaît à l'actualisation */
  function cle(b) { return b.textContent.replace(/[×\s]+/g, ''); }
  function croix(b) {
    if (fermes[cle(b)]) { liberer(b); b.setAttribute('data-ph-ferme', ''); return; }
    b.removeAttribute('data-ph-ferme');
    if (b.querySelector(':scope > .ph-croix')) return;
    var x = document.createElement('button');
    x.type = 'button'; x.className = 'ph-croix'; x.textContent = '×'; x.title = 'Fermer'; x.setAttribute('aria-label', 'Fermer ce message');
    x.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); fermes[cle(b)] = true; maj(); });
    b.classList.add('ph-a-croix'); b.appendChild(x);
  }

  function defileur(e) {
    for (var p = e.parentElement; p && p !== document.body && p !== document.documentElement; p = p.parentElement) {
      if (/(auto|scroll)/.test(getComputedStyle(p).overflowY) && p.scrollHeight > p.clientHeight) return p;
    }
    return null;
  }
  function liberer(b) {
    b.classList.remove('ph-fixe'); b.style.top = b.style.left = b.style.width = b.style.background = '';
    if (b._cale) { b._cale.remove(); b._cale = null; }
  }
  function maj() {
    var t = document.querySelector('.topbar,.le-top'), haut = t ? Math.max(0, t.getBoundingClientRect().bottom) : 0, pile = 0;
    var colles = [].filter.call(document.querySelectorAll(COLLANTS + ',.js-head,.js-form'), function (e) { return e.offsetHeight && getComputedStyle(e).position === 'sticky'; }).map(function (e) { return e.getBoundingClientRect(); });
    document.querySelectorAll('.ph-cale').forEach(function (c) { if (!c._b || !c._b.isConnected) c.remove(); });
    document.querySelectorAll(BANDEAUX).forEach(function (b) {
      croix(b);
      var repere = b._cale && b._cale.isConnected ? b._cale : b;
      if (!repere.getClientRects().length) { liberer(b); return; }
      var d = defileur(repere), limite = Math.max(haut, d ? d.getBoundingClientRect().top : 0) + pile;
      var r = repere.getBoundingClientRect(), defile = (d ? d.scrollTop : window.scrollY) > 0;
      var croise = defile && colles.some(function (c) { return r.top < c.bottom && r.bottom > c.top; });
      b.classList.toggle('ph-devant', croise);
      if (!defile || r.top >= limite) { liberer(b); return; }
      if (repere === b) {
        var s = getComputedStyle(b), c = document.createElement('div');
        c.className = 'ph-cale'; c._b = b; b._cale = c;
        c.style.cssText = 'height:' + r.height + 'px;margin:' + s.margin + ';flex:0 0 auto';
        var page = getComputedStyle(document.body).backgroundColor, teinte = s.backgroundImage !== 'none' ? s.backgroundImage : 'linear-gradient(' + s.backgroundColor + ',' + s.backgroundColor + ')';
        b.before(c); b.classList.add('ph-fixe'); b.style.background = teinte + ',' + page; r = c.getBoundingClientRect();
      }
      b.style.top = limite + 'px'; b.style.left = r.left + 'px'; b.style.width = r.width + 'px';
      var vrai = b.getBoundingClientRect().top;           /* parent animé (transform) : on corrige l'écart */
      if (Math.abs(vrai - limite) > 1) b.style.top = (2 * limite - vrai) + 'px';
      pile += b.offsetHeight;
    });
    window.PH_BANDEAU_H = pile;
    document.querySelectorAll(COLLANTS).forEach(function (e) {
      if (e._ph) { e.style.removeProperty('top'); e._ph = false; }
      if (!pile) return;
      var s = getComputedStyle(e), base = parseFloat(s.top);
      if (s.position === 'sticky' && !isNaN(base)) { e.style.setProperty('top', (base + pile) + 'px', 'important'); e._ph = true; }
    });
    document.dispatchEvent(new Event('ph:bandeau'));
  }
  var attente = false;
  function demander() { if (!attente) { attente = true; requestAnimationFrame(function () { attente = false; maj(); }); } }
  document.addEventListener('scroll', demander, { passive: true, capture: true });
  window.addEventListener('resize', function () { document.querySelectorAll('.ph-fixe').forEach(liberer); demander(); });
  new MutationObserver(function (m) {
    if (m.some(function (x) { return [].some.call(x.addedNodes, function (n) { return n.nodeType === 1 && !n.classList.contains('ph-cale'); }); })) demander();
  }).observe(document.documentElement, { childList: true, subtree: true });
  document.addEventListener('ph:livepatched', demander);
  document.addEventListener('live:updated', demander);
  demander();
})();
