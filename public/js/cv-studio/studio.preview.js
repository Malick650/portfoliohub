/**
 * CV STUDIO — module « preview » : l'aperçu en direct
 * ─────────────────────────────────────────────────────────────────────────────
 * Affiche le VRAI rendu du modèle choisi, avec les données saisies (même pas encore enregistrées) :
 *   1. à chaque changement (frappe, liste, modèle, design) on envoie la charge utile au serveur
 *      (POST /api/utilisateur/cv/preview) qui renvoie le HTML exact du modèle ;
 *   2. ce HTML est écrit dans un iframe isolé (sandbox) mis à l'échelle de la largeur disponible ;
 *   3. deux iframes alternent (double tampon) : le nouveau rendu n'apparaît que quand il est prêt → aucun clignotement,
 *      la position de défilement est conservée ;
 *   4. un clic sur une section de l'aperçu prévient les autres modules (section:focus) qui ouvrent la bonne
 *      partie du formulaire.
 *
 * La photo choisie mais pas encore enregistrée n'est pas envoyée au serveur : le HTML contient un jeton
 * (__CV_PHOTO__) que ce module remplace localement par l'image.
 *
 * Clic dans le vide (autour de la page ou dans une zone sans section) : bascule entre la vue normale et la vue
 * « page entière » (tout le CV réduit pour être vu d'un coup) ; un second clic revient à la vue normale.
 *
 * Formulaire → aperçu : quand l'utilisateur place le curseur dans un champ, l'aperçu défile tout seul jusqu'à la zone correspondante
 * si elle n'est pas (entièrement) à l'écran (follow, plus bas) ; il ne bouge pas si la zone est déjà visible.
 *
 * API (Studio.preview) : refresh(mode)  0 = immédiat, 'design' = rapide, sinon après une pause de frappe ;
 *                        state()  'idle'|'loading'|'error'     fit(bool?)  vue « page entière » (sans argument : bascule)
 *                        touch(bool)  mode tactile de l'aperçu plein écran du mobile (voir studio.mobile.js)
 *                        reveal(cible)  fait défiler jusqu'à la zone d'une cible { keys, text }     revealLast()  idem pour le dernier champ sélectionné
 */
PHCvStudio.define('preview', function (Studio) {
  'use strict';
  var U = Studio.util;
  var urls = Studio.boot.urls || {};
  var PHOTO_TOKEN = '__CV_PHOTO__';
  var PAGE_WIDTH = 980;            // largeur logique du modèle (px) : au-dessus des points de rupture responsive des modèles
  var MAX_SCALE = 1.25;

  var panel = U.$('.cv-preview-panel');
  var legacyBody = U.$('#cvPrevBody');
  if (!panel || !urls.preview) { return {}; }

  /* ───────────────────────────── construction du DOM ───────────────────────────── */
  var frames = [makeFrame(), makeFrame()];
  var stage = U.el('div', { class: 'cv-live-stage' }, frames);
  var scroller = U.el('div', { class: 'cv-live-scroll' }, [stage]);
  // Message d'erreur de l'aperçu : MASQUÉ au départ. (Créé sans « hidden », il restait affiché — pastille rose vide sur la page — tant qu'aucun
  // état « chargement » n'avait eu lieu, c'est-à-dire sur tout rendu rapide.) setState() l'affiche seulement en cas d'erreur.
  var status = U.el('div', { class: 'cv-live-status', role: 'status', 'aria-live': 'polite', hidden: true });
  var live = U.el('div', { class: 'cv-live', id: 'cvLive' }, [scroller, status]);
  if (legacyBody) {
    legacyBody.style.display = 'none';           // l'ancien aperçu générique reste dans le DOM (fonctions héritées) mais caché
    legacyBody.parentNode.insertBefore(live, legacyBody.nextSibling);
  } else { panel.appendChild(live); }
  panel.classList.add('has-live');

  function makeFrame() {
    return U.el('iframe', {
      class: 'cv-live-frame', title: 'Aperçu du CV', tabindex: '-1', 'aria-hidden': 'true',
      // allow-scripts : le script de liaison (clic → section). Pas d'allow-same-origin : le contenu est isolé de la page.
      sandbox: 'allow-scripts', scrolling: 'no',
    });
  }

  /* ─────────────────────────────────── état ─────────────────────────────────── */
  var front = 0;                    // indice de l'iframe visible
  var seq = 0;                      // numéro du rendu le plus récent (les réponses périmées sont ignorées)
  var state = 'idle';
  var contentHeight = 1400;         // hauteur du document, en px logiques
  var A4_H = Math.round(PAGE_WIDTH * 297 / 210);   // une page A4 entière au minimum (proportions 210 × 297), comme une feuille réelle, même si le CV est court
  var swapTimer = null;
  var curScale = 1;                 // échelle d'affichage courante de l'aperçu
  var fitMode = false;              // vrai : tout le document est visible d'un coup (clic dans le vide)
  var touchMode = false;            // vrai : aperçu plein écran du mobile (un appui sélectionne une section, voir studio.mobile.js)

  function setState(s, msg) {
    state = s;
    live.setAttribute('data-state', s);
    status.textContent = s === 'error' ? (msg || 'Aperçu indisponible') : '';
    status.hidden = s !== 'error';
  }

  /* ───────────────────────────────── mise à l'échelle ───────────────────────────────── */
  /** Marges du cadre, qui suivent la taille de l'écran (D-147). */
  function marges() {
    var c = scroller && window.getComputedStyle ? getComputedStyle(scroller) : null;
    return Math.max(24, Math.ceil(c ? (parseFloat(c.paddingLeft) || 0) + (parseFloat(c.paddingRight) || 0) : 0));
  }
  function layout() {
    var w = scroller.clientWidth || 600;
    var scale = Math.min(MAX_SCALE, Math.max(0.2, (w - marges()) / PAGE_WIDTH));
    if (fitMode) {
      // 14 px en haut + 120 px en bas (barre d'outils) sont déjà réservés par le défilement ; on garde un peu d'air
      var h = Math.max(200, (scroller.clientHeight || 700) - 14 - 120);
      scale = Math.max(0.2, Math.min(scale, h / contentHeight));
    }
    stage.style.width = Math.round(PAGE_WIDTH * scale) + 'px';
    stage.style.height = Math.round(contentHeight * scale) + 'px';
    curScale = scale;
    frames.forEach(function (f) {
      f.style.width = PAGE_WIDTH + 'px';
      f.style.height = contentHeight + 'px';
      f.style.transform = 'scale(' + scale + ')';
      sendScale(f);
    });
  }
  /** Couleur du fond sur lequel est posée la feuille (premier ancêtre non transparent, hors feuille) : l'espace entre deux pages la reprend. */
  function gapColor(f) {
    var e = f.parentElement, c;
    while (e && e !== document.documentElement) {
      if (!e.classList.contains('cv-live-stage')) {
        c = getComputedStyle(e).backgroundColor;
        if (c && c !== 'transparent' && !/rgba\([^)]*,\s*0\)$/.test(c)) { return c; }
      }
      e = e.parentElement;
    }
    return '#e9ebef';
  }
  /** Dit au pont de quel facteur l'aperçu est réduit (voir preview-bridge.js : K = 1 / échelle) pour qu'il grossisse ses contrôles d'autant. */
  function sendScale(f) {
    try {
      f.contentWindow.postMessage({ type: 'cv-studio:scale', k: 1 / curScale }, '*');
      f.contentWindow.postMessage({ type: 'cv-studio:fit', on: fitMode }, '*');          // sert au curseur loupe (zoom avant / arrière)
      f.contentWindow.postMessage({ type: 'cv-studio:touch', on: touchMode }, '*');      // mobile : appui = sélection de la section
      f.contentWindow.postMessage({ type: 'cv-studio:gap', color: gapColor(f) }, '*');   // fond de l'espace entre deux pages
    } catch (e) { /* iframe pas encore prête */ }
  }
  /** Bascule la vue « page entière ». */
  function fit(on) {
    fitMode = typeof on === 'boolean' ? on : !fitMode;
    live.classList.toggle('is-fit', fitMode);
    layout();
    if (fitMode) { scroller.scrollTop = 0; }
  }
  /** Active / désactive le mode tactile dans les deux documents (le suivant, rechargé, le reçoit au message « ready »). */
  function touch(on) {
    touchMode = on === true;
    frames.forEach(sendScale);
  }
  /** Téléphone : ouvre le champ du texte sélectionné dans l'aperçu (le pont répond par « cv-studio:click »). */
  function edit() { try { frames[front].contentWindow.postMessage({ type: 'cv-studio:edit' }, '*'); } catch (e) { /* iframe remplacée */ } }
  // Clic dans le gris autour de la page.
  scroller.addEventListener('click', function (e) { if (e.target === scroller) { fit(); } });

  function onResize() {
    layout();
    if (pendingWhileHidden && visible()) { refresh(0); }   // l'aperçu vient de devenir visible (changement de taille d'écran)
  }
  if (window.ResizeObserver) { new ResizeObserver(U.debounce(onResize, 40)).observe(panel); }
  else { window.addEventListener('resize', U.debounce(onResize, 80)); }

  /* ──────────────────────────────────── rendu ──────────────────────────────────── */
  function buildBody() {
    var p = Studio.form.collect({ photo: 'mode' });
    p.design = Studio.design.toPayload();
    return p;
  }

  /** L'aperçu est masqué sur mobile et sur la page « liste » : inutile (et coûteux) de le rendre dans ce cas. */
  function visible() { return !!(panel.offsetWidth && panel.offsetHeight); }
  var pendingWhileHidden = false;

  /* ───────────────── une requête à la fois, mise à jour en place, barre de chargement différée ───────────────── */
  var LOADING_DELAY = 1200;        // la barre n'apparaît que si le rendu est vraiment lent (jamais pour un rendu normal)
  var MIN_GAP = 100;               // écart minimal entre deux requêtes (ménage le serveur, qui limite le débit)
  var inflight = false, again = false, lastStart = 0, gapTimer = null, loadingTimer = null, patchSeq = 0;

  function loadingSoon() {
    if (loadingTimer || state === 'loading') { return; }
    loadingTimer = setTimeout(function () { loadingTimer = null; if (inflight || patching()) { setState('loading'); } }, LOADING_DELAY);
  }
  function loadingOff() { clearTimeout(loadingTimer); loadingTimer = null; if (state === 'loading') { setState('idle'); } }
  /** Un rendu vient d'être affiché : plus de barre, plus de message d'erreur. */
  function settled() { clearTimeout(loadingTimer); loadingTimer = null; if (state !== 'idle') { setState('idle'); } }
  function patching() { return frames.some(function (f) { return !!f._patchId; }); }

  /* ───────── modèles préparés d'avance (D-138) ─────────
   * Dès que la liste des modèles s'ouvre, chaque modèle est rendu avec le contenu du moment et ses polices sont chargées :
   * le choix s'affiche alors sans attendre le serveur. Une lettre tapée change la clé : un rendu périmé n'est jamais montré. */
  var prets = {}, ordre = [], demande = null, enPrepa = 0, file = [], prepaId = 0;
  function garder(cle, html) {
    if (!prets[cle]) { ordre.push(cle); }
    prets[cle] = html;
    while (ordre.length > 14) { delete prets[ordre.shift()]; }
  }
  function entetes() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    var h = { 'Content-Type': 'application/json', 'Accept': 'text/html,application/json', 'X-Requested-With': 'XMLHttpRequest' };
    if (meta) { h['X-CSRF-TOKEN'] = meta.getAttribute('content'); }
    return h;
  }
  function polices(html) {
    if (!document.fonts || !document.fonts.load) { return; }
    var vues = {}, re = /font-family:\s*(?:var\(--cv-font,\s*)?'([^']+)'/g, m;
    while ((m = re.exec(html))) { vues[m[1]] = 1; }
    if (!document.querySelector('link[href^="/css/polices.css"]')) { document.head.appendChild(U.el('link', { rel: 'stylesheet', href: '/css/polices.css?v=1' })); }
    Object.keys(vues).forEach(function (f) { [400, 600, 700].forEach(function (g) { document.fonts.load(g + ' 16px "' + f + '"').catch(function () { /* police absente : sans gravité */ }); }); });
  }
  function suivant(id) {
    if (id !== prepaId || !file.length || enPrepa >= 2) { return; }
    var cle = file.shift();
    if (prets[cle]) { suivant(id); return; }
    enPrepa++;
    fetch(urls.preview, { method: 'POST', headers: entetes(), credentials: 'same-origin', body: cle })
      .then(function (r) { if (!r.ok) { if (r.status === 429) { file = []; } throw new Error('HTTP ' + r.status); } return r.text(); })
      .then(function (html) { garder(cle, html); setTimeout(function () { polices(html); }, 0); })
      .catch(function () { /* le choix du modèle fera la demande lui-même */ })
      .then(function () { enPrepa--; suivant(id); });
    suivant(id);
  }
  /** Prépare tous les modèles que l'utilisateur peut choisir. */
  function prepare() {
    if (!Studio.form) { return; }
    var corps; try { corps = buildBody(); } catch (e) { return; }
    var id = ++prepaId, actuel = Studio.form.getTemplateId();
    file = (Studio.boot.templates || []).filter(function (t) { return !t.locked && t.id !== actuel; })
      .map(function (t) { corps.template_id = t.id; if (typeof window.collectCvSectionConfig === 'function') { corps.section_config = window.collectCvSectionConfig(t.id); } return JSON.stringify(corps); });
    suivant(id);
  }

  function render() {
    if (!visible()) { pendingWhileHidden = true; return; }
    pendingWhileHidden = false;
    if (inflight && demande && demande.tpl !== Studio.form.getTemplateId()) {      // autre modèle choisi : la demande en cours ne sert plus à rien
      demande.nul = true; inflight = false;
      if (demande.stop) { demande.stop.abort(); }
      lastStart = 0;
    }
    if (inflight) { again = true; return; }              // la dernière demande sera servie dès que la requête en cours est finie
    var wait = MIN_GAP - (Date.now() - lastStart);
    if (wait > 0) { clearTimeout(gapTimer); gapTimer = setTimeout(render, wait); return; }
    start();
  }

  function start() {
    inflight = true; again = false; lastStart = Date.now();
    var mine = ++seq;
    var tpl = Studio.form.getTemplateId();
    var cle = JSON.stringify(buildBody());
    if (prets[cle]) { inflight = false; montrer(prets[cle], mine, tpl); return; }
    loadingSoon();
    var moi = demande = { tpl: tpl, nul: false, stop: window.AbortController ? new AbortController() : null };
    var envoi = { method: 'POST', headers: entetes(), credentials: 'same-origin', body: cle };
    if (moi.stop) { envoi.signal = moi.stop.signal; }

    fetch(urls.preview, envoi)
      .then(function (res) {
        if (res.status === 429) {                           // trop de requêtes : on patiente puis on réessaie, sans message d'erreur
          var e = new Error('limit'); e.retryAfter = Math.min(10, Math.max(1, parseInt(res.headers.get('Retry-After'), 10) || 2)); throw e;
        }
        if (!res.ok) {
          return res.json().catch(function () { return {}; }).then(function (j) { throw new Error(j.message || ('HTTP ' + res.status)); });
        }
        return res.text();
      }).then(function (html) {
        if (moi.nul) { return; }
        inflight = false;
        garder(cle, html);
        var stale = again && tpl !== Studio.form.getTemplateId();      // le modèle a changé pendant la requête : ce rendu ne servirait qu'à clignoter
        if (!stale) { montrer(html, mine, tpl); }
        if (again) { render(); }
      }).catch(function (err) {
        if (moi.nul) { return; }
        inflight = false;
        if (err && err.message === 'limit') { loadingOff(); clearTimeout(gapTimer); gapTimer = setTimeout(render, err.retryAfter * 1000); return; }
        loadingOff();
        setState('error', err && err.message ? U.tr('Aperçu indisponible : {0}', [err.message]) : 'Aperçu indisponible');
        if (again) { setTimeout(render, 1000); }
      });
  }

  function montrer(html, mine, tpl) {
    var photo = Studio.form.photoDataUrl();
    if (photo) { html = html.split(PHOTO_TOKEN).join(photo); }
    show(html, mine, tpl);
  }

  /**
   * « Signature » de la partie fixe d'un rendu : feuilles de style externes et scripts (les blocs <style> sont, eux, mis à jour en place).
   * Tant qu'elle est identique, le document déjà affiché peut être mis à jour en place ; sinon (nouvelle police, autre
   * modèle, script de déplacement ajouté…) on recharge un document complet.
   */
  function signature(html) {
    var doc;
    try { doc = new DOMParser().parseFromString(html, 'text/html'); } catch (e) { return ''; }
    var parts = [];
    [].forEach.call(doc.head.children, function (el) {
      var t = el.tagName;
      if (t === 'LINK') { parts.push('L|' + el.getAttribute('rel') + '|' + el.getAttribute('href')); }
      else if (t === 'SCRIPT') { parts.push('J|' + (el.getAttribute('src') || '') + '|' + (el.getAttribute('src') ? '' : el.textContent)); }
    });
    [].forEach.call(doc.body.querySelectorAll('script'), function (el) { parts.push('B|' + (el.getAttribute('src') || '') + '|' + el.textContent); });
    return parts.join('\n');
  }

  /** Affiche un rendu : en place si possible (instantané), sinon par double tampon. */
  function show(html, mine, tpl) {
    var sig = signature(html) + '|T' + tpl, f = frames[front];       // autre modèle = autre document : rechargement complet (aucun mélange de styles)
    if (sig && f._ready && f._sig === sig && html.length < 3500000) { patch(f, html, mine, sig); return; }
    fullLoad(html, mine, sig);
  }

  function patch(f, html, mine, sig) {
    var id = ++patchSeq;
    f._patchId = id; f._patchHtml = html; f._patchMine = mine;
    clearTimeout(f._patchTimer);
    f._patchTimer = setTimeout(function () { if (f._patchId === id) { f._patchId = 0; fullLoad(html, mine, sig); } }, 1500);   // le document ne répond pas : rechargement complet
    loadingSoon();
    try { f.contentWindow.postMessage({ type: 'cv-studio:patch', id: id, html: html }, '*'); }
    catch (e) { f._patchId = 0; clearTimeout(f._patchTimer); fullLoad(html, mine, sig); }
  }

  function patched(idx, d) {
    var f = frames[idx];
    if (!f._patchId || d.id !== f._patchId) { return; }
    clearTimeout(f._patchTimer);
    var html = f._patchHtml, mine = f._patchMine, sig = f._sig;
    f._patchId = 0; f._patchHtml = null;
    if (!d.ok) { fullLoad(html, mine, sig); return; }            // mise à jour impossible (en-tête différent) : rechargement complet
    if (d.height) { contentHeight = Math.max(A4_H, +d.height); }
    layout();
    settled();
    Studio.bus.emit('preview:rendered', { height: contentHeight });
  }

  /** Charge un document complet dans l'iframe cachée, puis l'affiche quand elle est prête (double tampon). */
  function fullLoad(html, mine, sig) {
    var back = frames[1 - front];
    var done = false;
    function swap(height) {
      if (done) { return; }
      done = true;
      clearTimeout(swapTimer);
      if (height) { contentHeight = Math.max(A4_H, height); }
      layout();
      frames[front].classList.remove('is-front');
      back.classList.add('is-front');
      back.removeAttribute('aria-hidden');
      frames[front].setAttribute('aria-hidden', 'true');
      front = 1 - front;
      settled();
      Studio.bus.emit('preview:rendered', { height: contentHeight });
    }
    frames[1 - front]._patchId = 0;
    back._ready = false; back._sig = sig;
    back.style.height = '100px';                         // hauteur minimale : les modèles utilisent min-height:100vh, on mesure ainsi leur vraie hauteur
    back._onReady = swap;                                // appelé par le message « ready » du script de liaison
    back.onload = function () { setTimeout(function () { swap(0); }, 50); };    // filet de sécurité
    clearTimeout(swapTimer);
    swapTimer = setTimeout(function () { swap(0); }, 2500);
    loadingSoon();
    back.srcdoc = html;
  }

  var renderTyping = U.debounce(render, 40);              // frappe : une très courte pause suffit (le texte tapé est aussi répercuté tout de suite)
  var renderDesign = U.debounce(render, 0);              // réglage de design : quasi immédiat
  /** Demande un rendu : refresh() = après une pause de frappe ; refresh('design') = rapide ; refresh(0) = tout de suite. */
  function refresh(mode) {
    if (mode === 0) { renderTyping.cancel(); renderDesign.cancel(); render(); }
    else if (mode === 'design') { renderDesign(); }
    else { renderTyping(); }
  }

  /* ───────── écho immédiat : le texte tapé apparaît dans l'aperçu AVANT la réponse du serveur ─────────
   * Le rendu serveur arrive ensuite et fait foi (il corrige tout écart). Réservé aux champs d'une seule ligne. */
  var lastVal = new WeakMap();
  var formCol = U.$('.cv-form-col');
  function echoable(t) {
    return t && t.tagName === 'INPUT' && /^(text|email|tel|url|search)?$/i.test(t.getAttribute('type') || '') && !t.closest('.cv-rte, .cvx-sigdlg, .cvai-dialog');
  }
  if (formCol) {
    formCol.addEventListener('focusin', function (e) { if (echoable(e.target)) { lastVal.set(e.target, e.target.value); } });
    formCol.addEventListener('input', function (e) {
      var t = e.target;
      if (!echoable(t)) { return; }
      var from = lastVal.has(t) ? lastVal.get(t) : '', to = t.value;
      lastVal.set(t, to);
      var f = frames[front];
      if (from && from.trim() && f._ready && !f._patchId) {
        try { f.contentWindow.postMessage({ type: 'cv-studio:echo', from: from.trim().slice(0, 200), to: to.trim().slice(0, 200) }, '*'); } catch (x) { /* iframe indisponible */ }
      }
    }, true);
  }


  /* ───────── formulaire → aperçu : l'aperçu suit le champ sélectionné ─────────
   * La page de l'aperçu est dans un iframe isolé : on demande au pont (preview-bridge.js) OÙ se trouve la zone (cv-studio:locate), puis on
   * fait défiler le conteneur de l'aperçu seulement si elle n'est pas entièrement visible. Un clic DANS l'aperçu (qui ouvre le formulaire et
   * place le curseur dans un champ) ne doit évidemment pas faire bouger l'aperçu : voir `quiet`. */
  var locateId = 0, lastTarget = null, pendingTarget = null, quiet = 0;
  var TOP_MARGIN = 16, BOTTOM_MARGIN = 120;        // le bas de l'aperçu est recouvert par la barre d'outils flottante
  var REDUCED = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function clean(v) { return String(v == null ? '' : v).replace(/\s+/g, ' ').trim(); }
  /** Cible d'un champ du formulaire : clés de section + début de son texte (pour viser l'entrée exacte). Null si le champ n'est pas dans une section. */
  function targetOf(el) {
    var S = Studio.sections;
    if (!el || !S || !S.keysOf) { return null; }
    var keys = S.keysOf(el);
    if (!keys.length) { return null; }
    var text = '';
    var rte = el.closest ? el.closest('.cv-rte') : null;
    if (rte) { text = ((rte.innerText || rte.textContent || '').split(/\n+/).filter(clean)[0]) || ''; }
    else if (el.tagName === 'TEXTAREA' || (el.tagName === 'INPUT' && /^(text|email|tel|url|search)?$/i.test(el.getAttribute('type') || ''))) { text = el.value; }
    return { keys: keys, text: clean(text).slice(0, 60) };
  }

  /** Demande la position de la zone ; la réponse (cv-studio:located) déclenche le défilement. */
  function reveal(target) {
    if (!target || !target.keys || !target.keys.length) { return; }
    lastTarget = target;
    if (fitMode) { return; }                                     // page entière : tout est déjà visible
    var f = frames[front];
    if (!visible() || !f._ready || f._patchId) { pendingTarget = target; return; }   // rendu en cours ou aperçu masqué : on le fera juste après
    pendingTarget = null;
    try { f.contentWindow.postMessage({ type: 'cv-studio:locate', rid: ++locateId, keys: target.keys.slice(0, 4), text: target.text || '' }, '*'); }
    catch (e) { /* iframe indisponible */ }
  }

  /** Défile le conteneur pour amener la zone [top, top+height] (px du document) dans la partie visible — sans rien faire si elle l'est déjà. */
  function scrollToZone(top, height) {
    var st = scroller.scrollTop, ch = scroller.clientHeight;
    var sr = scroller.getBoundingClientRect(), tr = stage.getBoundingClientRect();
    var y0 = tr.top - sr.top + st + top * curScale, h = Math.max(1, height * curScale);
    var from = st + TOP_MARGIN, to = st + ch - BOTTOM_MARGIN;
    if (y0 >= from && y0 + h <= to) { return false; }             // déjà entièrement à l'écran
    var want = (h > (ch - TOP_MARGIN - BOTTOM_MARGIN) * 0.8) ? y0 - TOP_MARGIN - 8 : y0 - Math.round((ch - BOTTOM_MARGIN) * 0.3);
    want = Math.max(0, Math.min(want, scroller.scrollHeight - ch));
    if (Math.abs(want - st) < 4) { return false; }
    if (typeof scroller.scrollTo === 'function') { scroller.scrollTo({ top: want, behavior: REDUCED ? 'auto' : 'smooth' }); } else { scroller.scrollTop = want; }
    return true;
  }

  if (formCol) {
    formCol.addEventListener('focusin', function (e) {
      if (Date.now() < quiet) { return; }
      var t = targetOf(e.target);
      if (t) { reveal(t); }
    });
  }
  // (Clic dans l'aperçu → le formulaire s'ouvre et le curseur y est placé : voir `quiet` dans le gestionnaire de messages, l'aperçu reste où il est.)
  // Un rendu vient de finir : si un défilement attendait (iframe pas prête, aperçu qui vient d'apparaître sur téléphone), on le fait maintenant.
  Studio.bus.on('preview:rendered', function () { if (pendingTarget) { var t = pendingTarget; setTimeout(function () { reveal(t); }, 60); } });

  /* ──────────────────────── messages venant des iframes ──────────────────────── */
  window.addEventListener('message', function (ev) {
    var d = ev.data;
    if (!d || typeof d !== 'object' || String(d.type).indexOf('cv-studio:') !== 0) { return; }
    var idx = -1;
    for (var i = 0; i < frames.length; i++) { if (frames[i].contentWindow === ev.source) { idx = i; } }
    if (idx < 0) { return; }                               // message d'une autre fenêtre : ignoré
    if (d.type === 'cv-studio:ready') { sendScale(frames[idx]); frames[idx]._ready = true; if (frames[idx]._onReady) { frames[idx]._onReady(+d.height || 0); } }
    else if (d.type === 'cv-studio:patched') { patched(idx, d); }
    else if (d.type === 'cv-studio:pointer' && idx === front) { Studio.bus.emit('ui:dismiss', { from: 'preview' }); }   // appui dans l'aperçu : fermer menus et volets
    else if (d.type === 'cv-studio:click' && idx === front && typeof d.section === 'string') {
      // Détail borné et typé : ces valeurs viennent d'une iframe, elles ne servent qu'à des comparaisons de texte.
      quiet = Date.now() + 900; pendingTarget = null;                  // le curseur va être placé dans le formulaire par ce clic : l'aperçu ne bouge pas
      lastTarget = { keys: [d.section.slice(0, 40)], text: '' };
      Studio.bus.emit('section:focus', {
        section: d.section,
        text: typeof d.text === 'string' ? d.text.slice(0, 600) : '',
        itemText: typeof d.itemText === 'string' ? d.itemText.slice(0, 600) : '',
        itemIndex: typeof d.itemIndex === 'number' ? d.itemIndex | 0 : -1,
        frac: typeof d.frac === 'number' ? Math.max(0, Math.min(1, d.frac)) : 0,
        breakIndex: typeof d.breakIndex === 'number' ? d.breakIndex | 0 : -1
      });
    } else if (d.type === 'cv-studio:menu' && idx === front && typeof d.section === 'string' && d.anchor) {
      var an = d.anchor, num = function (v) { return typeof v === 'number' && isFinite(v) ? v : 0; };
      Studio.bus.emit('section:menu', { section: d.section.slice(0, 40),
        anchor: { left: num(an.left), top: num(an.top), right: num(an.right), bottom: num(an.bottom) } });
    } else if (d.type === 'cv-studio:photo-menu' && idx === front && d.anchor) {
      var pa = d.anchor, pn = function (v) { return typeof v === 'number' && isFinite(v) ? v : 0; };
      Studio.bus.emit('photo:menu', { anchor: { left: pn(pa.left), top: pn(pa.top), right: pn(pa.right), bottom: pn(pa.bottom) } });
    } else if (d.type === 'cv-studio:move' && idx === front && typeof d.section === 'string' && (d.dir === 1 || d.dir === -1)) {
      Studio.bus.emit('section:move', { section: d.section.slice(0, 40), dir: d.dir });
    } else if (d.type === 'cv-studio:hover' && idx === front) {
      if (touchMode && typeof d.section === 'string') { Studio.bus.emit('preview:selected', { section: d.section.slice(0, 40), label: String(d.label || '').slice(0, 40) }); }
      Studio.bus.emit('section:hover', { section: typeof d.section === 'string' ? d.section.slice(0, 40) : '' });
    } else if (d.type === 'cv-studio:located' && idx === front && d.rid === locateId && d.how !== 'none' && isFinite(+d.top) && isFinite(+d.height)) {
      scrollToZone(Math.max(0, +d.top), Math.max(0, +d.height));
    } else if (d.type === 'cv-studio:blank' && idx === front) {
      fit();
    } else if (d.type === 'cv-studio:resize' && idx === front && d.height) {
      contentHeight = Math.max(A4_H, +d.height); layout();
    }
  });

  /* ─────────────────────────── déclencheurs de rendu ─────────────────────────── */
  var immediate = U.debounce(function () { refresh(0); }, 0);
  Studio.bus.on('form:changed', function () { refresh(); });
  Studio.bus.on('template:changed', function () { immediate(); });
  function tailles() {
    var id = Studio.form.getTemplateId(), t = (Studio.boot.templates || []).filter(function (x) { return x.id === id; })[0], h = (t && t.header) || {};
    var list = [['name', 'size_name'], ['title', 'size_title'], ['contact', 'size_contact']].filter(function (x) { return h[x[0]]; })
      .map(function (x) { return [h[x[0]], +Studio.design.value(x[1]) || 1]; });
    try { frames[front].contentWindow.postMessage({ type: 'cv-studio:sizes', list: list }, '*'); } catch (e) { /* iframe remplacée */ }
  }
  Studio.bus.on('design:changed', function (d) { if (d && /^(size_|\*)/.test(d.key || '')) { tailles(); } refresh('design'); });

  layout();
  setTimeout(function () { refresh(0); }, 250);            // premier rendu une fois le formulaire initialisé

  return {
    refresh: refresh,
    fit: fit,
    touch: touch,
    edit: edit,
    prepare: prepare,
    state: function () { return state; },
    frameWindow: function () { return frames[front].contentWindow; },
    /** Fait défiler l'aperçu jusqu'à la zone d'une cible { keys: [clés de section], text } (voir « formulaire → aperçu » plus haut). */
    reveal: reveal,
    /** Idem pour le dernier champ sélectionné (téléphone : à l'ouverture de l'aperçu plein écran). */
    revealLast: function () { if (lastTarget) { reveal(lastTarget); } },
    /** Envoie un message au document visible (ex. « le menu de la photo est fermé »). Sans effet si l'iframe n'est pas prête. */
    postToFront: function (msg) { try { frames[front].contentWindow.postMessage(msg, '*'); } catch (e) { /* iframe indisponible */ } },
    /** Position de l'iframe visible dans la page et échelle appliquée : sert à placer des éléments sur l'aperçu. */
    frameBox: function () {
      var f = frames[front], r = f.getBoundingClientRect();
      return { left: r.left, top: r.top, scale: r.width / (f.offsetWidth || PAGE_WIDTH) };
    },
  };
});
