/*
 * PORTFOLIOHUB — comportement du menu de l'espace utilisateur (public/js/ph-sidebar.js)
 * ─────────────────────────────────────────────────────────────────────────────────────
 * Rendu HTML : resources/views/user/partials/sidebar.php · style : public/css/ph-sidebar.css · guide : docs/SIDEBAR.md
 * Aucune dépendance. Fichier chargé (defer) par le gabarit lui-même : une page n'a rien d'autre à brancher.
 *
 * Ce que fait ce fichier :
 *   1. Menu du compte (bas de la barre latérale ordinateur) : ouverture/fermeture, clic extérieur, Échap.
 *   2. Feuilles du téléphone — « Menu » (menu) et « + » (création, si la page pose $ph_nav_fab) : ouverture, fermeture
 *      (croix, fond, Échap, glissement vers le bas), blocage du défilement.
 *   3. Fenêtre de confirmation de déconnexion (remplace les anciennes fenêtres copiées dans chaque page) +
 *      compatibilité : openLogoutModal() / closeLogoutModal() continuent d'exister pour le code historique des pages.
 *   4. Entrées « bientôt disponible » (config : soon => true, href null) : message court au toucher/clic (aujourd'hui : « Lettre de motivation », le temps de finir l'éditeur).
 *   5. Recopie en direct du badge « Support » : les pages mettent à jour #supportBadgeSidebar (compteur de messages non lus) ;
 *      la version téléphone (pastille sur « Menu » + badge de la feuille) est synchronisée automatiquement.
 *   5 bis. window.phsSetUser({name, email}) : met à jour le nom / l'e-mail affichés sans recharger la page.
 *   6. Clavier ouvert sur téléphone (saisie dans un champ) : la barre du bas s'efface pour ne pas masquer le champ.
 */
(function () {
  'use strict';

  var doc = document;
  var root = doc.documentElement;
  var $ = function (id) { return doc.getElementById(id); };
  var qsa = function (sel, ctx) { return Array.prototype.slice.call((ctx || doc).querySelectorAll(sel)); };

  var userBtn = $('phsUserBtn');
  var userMenu = $('phsUserMenu');
  var moreBtn = $('phsMoreBtn');
  var sheet = $('phsSheet');
  // La fenêtre du menu et son fond sont rattachés à <body> : aucun conteneur de la page ne peut passer devant.
  ['phsScrim', 'phsSheet', 'phsCreate'].forEach(function (id) { var el = document.getElementById(id); if (el) { document.body.appendChild(el); } });
  var scrim = $('phsScrim');
  var logout = $('phsLogout');
  var toast = $('phsToast');
  var lastFocus = null;

  /* ── 1b. Barre du bas (téléphone) : l'arche glisse vers l'onglet choisi ───
   *   Le <nav id="phsBar"> porte --n (nombre d'onglets) et --i (rang de l'onglet sous l'arche) ; le CSS déplace l'arche et étire la ligne
   *   en fonction de --i. Ici on ne fait que changer --i et la classe « is-on » (onglet sous l'arche), et on mémorise où l'arche se
   *   trouvait en quittant la page (sessionStorage) : la page suivante, qui démarre l'arche à cet endroit (petit script dans sidebar.php),
   *   la fait glisser jusqu'à son onglet. Navigation = vrais changements de page, donc ce relais est ce qui donne la continuité. */
  var BAR_KEY = 'phs.bar.i';
  var BAR_NAV_DELAY = 150;                                   // ms laissées au glissement avant de quitter la page
  var bar = $('phsBar');
  var barTabs = bar ? qsa('.phs-tab', bar) : [];
  var barN = barTabs.length;
  var pageIdx = bar ? parseInt(bar.getAttribute('data-active'), 10) : -1;   // onglet de CETTE page (-1 = aucun)
  if (isNaN(pageIdx)) pageIdx = -1;
  var barIdx = pageIdx;                                      // où se trouve l'arche à l'écran
  var leavingIdx = null;                                     // onglet choisi par la personne, le temps que la page change
  var reduceMotion = function () { return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches); };

  function showTab(i) {
    if (!bar) return;
    barIdx = i;
    bar.classList.toggle('is-none', i < 0);
    if (i >= 0) bar.style.setProperty('--i', i);
    barTabs.forEach(function (t) { t.classList.toggle('is-on', parseInt(t.getAttribute('data-i'), 10) === i); });
  }
  // Un clic « normal » (pas de nouvel onglet / téléchargement / touche modificatrice) qui va quitter la page.
  function isPlainNav(e, a) {
    return !e.defaultPrevented && !e.button && !e.metaKey && !e.ctrlKey && !e.shiftKey && !e.altKey && a.target !== '_blank' && !a.hasAttribute('download');
  }
  if (bar) {
    barTabs.forEach(function (t) {
      if (t.tagName !== 'A') return;
      t.addEventListener('click', function (e) {
        var i = parseInt(t.getAttribute('data-i'), 10);
        if (!isPlainNav(e, t) || i === barIdx) return;
        showTab(i);
        leavingIdx = i;
        if (reduceMotion()) return;
        // On laisse l'arche partir avant de quitter la page (sinon le navigateur la fige à mi-chemin).
        e.preventDefault();
        var href = t.href;
        setTimeout(function () { window.location.assign(href); }, BAR_NAV_DELAY);
        // Si la page est restée (ex. « quitter sans enregistrer ? » refusé), l'arche revient à sa place.
        setTimeout(function () { leavingIdx = null; showTab(pageIdx); }, 8000);
      });
    });
    // Mémorise la position de l'arche pour la page suivante ; au retour par « Précédent » (cache du navigateur) on la remet à sa place.
    window.addEventListener('pagehide', function () {
      try { window.sessionStorage.setItem(BAR_KEY, String(leavingIdx !== null ? leavingIdx : barIdx)); } catch (e) { /* stockage indisponible */ }
    });
    window.addEventListener('pageshow', function (e) {
      if (!e.persisted) return;
      leavingIdx = null;
      showTab(pageIdx);
    });
  }

  /* ── 1. Menu du compte (ordinateur) ─────────────────────────────────── */
  function setUserMenu(open) {
    if (!userBtn || !userMenu) return;
    userMenu.classList.toggle('is-open', open);
    userBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  // Sous-menus « Langue » et « Aide » : se déplient dans la pop-up
  if (userMenu && window.phFly) window.phFly(userMenu, 'data-phs-sub');
  if (userMenu) userMenu.addEventListener('ph:choix', function () { setUserMenu(false); });
  if (userBtn) {
    userBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      setUserMenu(!userMenu.classList.contains('is-open'));
    });
    doc.addEventListener('click', function (e) {
      if (userMenu && userMenu.classList.contains('is-open') && !userMenu.contains(e.target)) setUserMenu(false);
    });
  }

  // Même menu du compte dans la page « Menu » (téléphone) : il s'ouvre au toucher de l'e-mail.
  var sheetUserBtn = $('phsSheetUserBtn');
  var sheetMenu = $('phsSheetMenu');
  function setSheetMenu(open) {
    if (!sheetUserBtn || !sheetMenu) return;
    sheetMenu.classList.toggle('is-open', open);
    sheetUserBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  if (sheetMenu && window.phFly) window.phFly(sheetMenu, 'data-phs-sub');
  if (sheetMenu) sheetMenu.addEventListener('ph:choix', function () { setSheetMenu(false); });
  if (sheetUserBtn && sheet) {
    sheetUserBtn.addEventListener('click', function () { setSheetMenu(!sheetMenu.classList.contains('is-open')); });
    sheet.addEventListener('click', function (e) {
      if (!sheetMenu.contains(e.target) && !sheetUserBtn.contains(e.target)) setSheetMenu(false);
    });
  }

  /* ── 2. Feuilles du téléphone : « Menu » (menu) et « + » (création) ─────
   *   Chaque feuille = un bouton déclencheur + un panneau ; une seule ouverte à la fois, fond commun (#phsScrim). */
  var sheets = [];
  function registerSheet(btn, panel, closeBtn) {
    if (!btn || !panel) return;
    var rec = { btn: btn, panel: panel };
    sheets.push(rec);
    btn.addEventListener('click', function () { setSheet(rec, !panel.classList.contains('is-open')); });
    if (closeBtn) closeBtn.addEventListener('click', function () { setSheet(rec, false); });
    // Un lien de la feuille mène à une autre page : on referme tout de suite (retour arrière propre, pas de feuille « fantôme »).
    if (btn === moreBtn) qsa('a', panel).forEach(function (a) { a.addEventListener('click', function (e) { if (isPlainNav(e, a)) leavingIdx = barN - 1; }, true); });   // avant la fermeture ci-dessous
    qsa('a', panel).forEach(function (a) { a.addEventListener('click', function () { setSheet(rec, false); }); });
    qsa('[data-phs-soon]', panel).forEach(function (b) { b.addEventListener('click', function () { setSheet(rec, false); }); });

    // Page « Menu » plein écran : pas de glissement (il gênerait le défilement de la liste).
    if (btn === moreBtn) return;
    // Glisser l'en-tête vers le bas ferme la feuille.
    var startY = null;
    panel.addEventListener('touchstart', function (e) {
      startY = (panel.scrollTop <= 0 && e.touches.length === 1) ? e.touches[0].clientY : null;
    }, { passive: true });
    panel.addEventListener('touchmove', function (e) {
      if (startY === null) return;
      var dy = e.touches[0].clientY - startY;
      if (dy > 0) panel.style.transform = 'translateY(' + dy + 'px)';
    }, { passive: true });
    panel.addEventListener('touchend', function (e) {
      if (startY === null) return;
      var dy = (e.changedTouches[0].clientY - startY);
      panel.style.transform = '';
      startY = null;
      if (dy > 90) setSheet(rec, false);
    });
  }
  function anySheetOpen() { return sheets.some(function (r) { return r.panel.classList.contains('is-open'); }); }
  function closeSheets() { sheets.forEach(function (r) { if (r.panel.classList.contains('is-open')) setSheet(r, false); }); }
  function setSheet(rec, open) {
    if (!rec || !scrim) return;
    if (open) { closeSheets(); lastFocus = doc.activeElement; }
    rec.panel.classList.toggle('is-open', open);
    if (rec.btn === moreBtn && !open) setSheetMenu(false);
    rec.panel.setAttribute('aria-hidden', open ? 'false' : 'true');
    rec.btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    // « Menu » ouvert : l'arche file vers lui ; refermé : elle revient à l'onglet de la page (sauf si on quitte la page par un lien de la feuille).
    if (bar && rec.btn === moreBtn) showTab(open ? barN - 1 : (leavingIdx !== null ? leavingIdx : pageIdx));
    var any = anySheetOpen();
    scrim.classList.toggle('is-open', any);
    root.classList.toggle('phs-lock', any);
    if (open) {
      var first = rec.panel.querySelector('.phs-close, .phs-row, .phs-btn');
      if (first) first.focus({ preventScroll: true });
    } else if (!any && lastFocus && lastFocus.focus) {
      lastFocus.focus({ preventScroll: true });
    }
  }
  registerSheet(moreBtn, sheet, $('phsSheetClose'));
  registerSheet($('phsFab'), $('phsCreate'), $('phsCreateClose'));
  if (scrim) scrim.addEventListener('click', closeSheets);
  // Repassage au bureau (rotation, redimensionnement) : on ne laisse pas la page bloquée.
  var mq = window.matchMedia ? window.matchMedia('(min-width: 1025px)') : null;
  if (mq && mq.addEventListener) mq.addEventListener('change', function (ev) { if (ev.matches) closeSheets(); });

  /* ── 3. Déconnexion ─────────────────────────────────────────────────── */
  function openLogout() {
    if (!logout) return;
    setUserMenu(false);
    closeSheets();
    lastFocus = doc.activeElement;
    logout.classList.add('is-open');
    logout.setAttribute('aria-hidden', 'false');
    var cancel = logout.querySelector('[data-phs-logout-cancel]');
    if (cancel) cancel.focus({ preventScroll: true });
  }
  function closeLogout() {
    if (!logout) return;
    logout.classList.remove('is-open');
    logout.setAttribute('aria-hidden', 'true');
    if (lastFocus && lastFocus.focus) lastFocus.focus({ preventScroll: true });
  }
  qsa('[data-phs-logout]').forEach(function (b) { b.addEventListener('click', openLogout); });
  if (logout) {
    logout.addEventListener('click', function (e) { if (e.target === logout) closeLogout(); });
    var cancelBtn = logout.querySelector('[data-phs-logout-cancel]');
    if (cancelBtn) cancelBtn.addEventListener('click', closeLogout);
  }
  // Compatibilité avec le code historique des pages (anciens boutons / anciennes fenêtres).
  window.openLogoutModal = openLogout;
  window.closeLogoutModal = closeLogout;

  /* ── 4. Fonction annoncée mais pas encore livrée ────────────────────── */
  var toastTimer = null;
  function say(msg) {
    if (!toast) return;
    toast.textContent = msg;
    toast.classList.add('is-show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toast.classList.remove('is-show'); }, 2200);
  }
  qsa('[data-phs-soon]').forEach(function (b) { b.addEventListener('click', function () { say('Bientôt disponible'); }); });

  /* ── 5. Badge « Support » en direct ─────────────────────────────────── */
  var src = $('supportBadgeSidebar');
  function syncSupport() {
    if (!src) return;
    var visible = src.style.display !== 'none' && (parseInt(src.textContent, 10) > 0 || /\+$/.test(src.textContent.trim()));
    qsa('.js-phs-support').forEach(function (b) { b.textContent = src.textContent; b.style.display = visible ? '' : 'none'; });
    qsa('.js-phs-support-dot').forEach(function (d) { d.hidden = !visible; });
  }
  if (src) {
    syncSupport();
    if (window.MutationObserver) {
      new MutationObserver(syncSupport).observe(src, { attributes: true, attributeFilter: ['style'], childList: true, characterData: true, subtree: true });
    }
  }

  /* ── 5 bis. Mise à jour du compte affiché (ex. après l'enregistrement du profil dans « Paramètres ») ──
   *   window.phsSetUser({ name: 'Awa Diop', email: 'awa@exemple.com' })   — champs facultatifs, texte brut (jamais du HTML). */
  window.phsSetUser = function (u) {
    u = u || {};
    if (typeof u.name === 'string' && u.name.trim() !== '') {
      qsa('.js-phs-name').forEach(function (n) { n.textContent = u.name; });
      var ini = u.name.trim().split(/\s+/).map(function (w) { return w.charAt(0).toUpperCase(); }).join('').slice(0, 2);
      qsa('.js-phs-initials').forEach(function (n) { n.textContent = ini || 'U'; });
    }
    if (typeof u.email === 'string') qsa('.js-phs-email').forEach(function (n) { n.textContent = u.email; });
  };

  /* ── 6. Clavier ouvert : la barre du bas s'efface ───────────────────── */
  /* La barre ne s'efface que si le clavier est RÉELLEMENT ouvert : un champ qui garde le focus (liste déroulante, date,
     clavier refermé avec « Retour », champ retiré de la page) ne doit plus la faire disparaître. */
  var vv = window.visualViewport, fullH = 0, fullW = 0;
  function isField(el) {
    if (!el || !el.tagName || el.readOnly || el.disabled) return false;
    var t = el.tagName;
    if (t === 'TEXTAREA') return true;
    if (t === 'INPUT') return !/^(button|submit|checkbox|radio|range|color|file|image|reset|date|time|month|week|datetime-local|hidden)$/i.test(el.type || 'text');
    return el.isContentEditable === true;
  }
  function syncTyping() {
    var h = vv ? vv.height * vv.scale : window.innerHeight;
    if (window.innerWidth !== fullW) { fullW = window.innerWidth; fullH = 0; }   // rotation de l'écran
    fullH = Math.max(fullH, h, isField(doc.activeElement) ? 0 : window.innerHeight);
    root.classList.toggle('phs-typing', isField(doc.activeElement) && fullH - h > 150);
  }
  syncTyping();
  doc.addEventListener('focusin', function () { setTimeout(syncTyping, 300); });
  doc.addEventListener('focusout', function () { setTimeout(syncTyping, 120); });
  doc.addEventListener('click', function () { setTimeout(syncTyping, 200); });
  window.addEventListener('resize', syncTyping);
  window.addEventListener('pageshow', syncTyping);
  if (vv) vv.addEventListener('resize', syncTyping);

  /* ── Échap : ferme ce qui est ouvert, dans l'ordre (déconnexion > feuille > menu du compte) ── */
  doc.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    if (logout && logout.classList.contains('is-open')) return closeLogout();
    if (sheetMenu && sheetMenu.classList.contains('is-open')) { setSheetMenu(false); if (sheetUserBtn) sheetUserBtn.focus(); return; }
    if (anySheetOpen()) return closeSheets();
    if (userMenu && userMenu.classList.contains('is-open')) { setUserMenu(false); if (userBtn) userBtn.focus(); }
  });
})();
