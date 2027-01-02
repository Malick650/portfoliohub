/**
 * CV STUDIO — script de liaison, exécuté DANS l'iframe de l'aperçu (voir studio.preview.js)
 * ─────────────────────────────────────────────────────────────────────────────
 * Chargé uniquement en mode studio (App\Support\Cv\CvRender::head). Il :
 *   • signale au parent que le rendu est prêt, avec la hauteur réelle du document ;
 *   • surligne la section survolée (repères data-cv-section posés par les modèles) ;
 *   • signale au parent la section cliquée, pour ouvrir la bonne partie du formulaire.
 * Il ne lit ni n'écrit rien d'autre : l'iframe est isolée (sandbox sans allow-same-origin).
 *
 * MISE À JOUR EN PLACE (aperçu en temps réel) : au lieu de recharger tout le document à chaque frappe (ce qui relance
 * les polices Google et le premier affichage : plusieurs secondes), le parent envoie le nouveau HTML ; ce script le
 * lit dans un document INERTE (DOMParser : aucun script exécuté, aucune image chargée), puis aligne le DOM visible
 * dessus nœud par nœud (« morph »). Seul ce qui a changé est touché : pas de clignotement, défilement et survol conservés.
 *   cv-studio:patch {id, html}   → mise à jour ; réponse cv-studio:patched {id, height}
 *   cv-studio:echo  {from, to}   → remplacement immédiat d'un texte tapé (le rendu serveur confirme ensuite)
 *   cv-studio:sizes {list: [[sélecteur, coefficient]]} → tailles du nom, du titre et des coordonnées, sans attendre le serveur (D-138)
 *   cv-studio:locate {rid, keys, text} → position de la zone d'un champ du formulaire ; réponse cv-studio:located {rid, how, top, height}
 * Sécurité : seuls les messages venant de la fenêtre PARENTE sont pris en compte ; <script>, attributs on*, liens
 * javascript: et nœuds du pont sont ignorés ; tailles bornées.
 */
(function () {
  'use strict';
  var LABELS = {
    identite: 'Informations personnelles', profil: 'Profil', experiences: 'Expériences professionnelles',
    formations: 'Formation', certifications: 'Certifications', competences: 'Compétences',
    competences_det: 'Compétences détaillées', logiciels: 'Logiciels', langues: 'Langues',
    interets: 'Centres d’intérêt', references: 'Références',
    cours: 'Cours', stages: 'Stages', activites: 'Activités extra-professionnelles', qualites: 'Qualités',
    realisations: 'Réalisations', signature: 'Signature', pied: 'Bas de page',
  };

  function post(msg) { try { parent.postMessage(msg, '*'); } catch (e) { /* hors iframe */ } }

  /**
   * Échelle d'affichage. L'aperçu est une page de largeur fixe (794 px) réduite par le parent pour tenir dans la colonne : tout ce que
   * ce pont dessine (cadres, poignée, ⋮) serait réduit dans la même proportion et deviendrait minuscule. Le parent envoie donc
   * K = 1 / échelle (cv-studio:scale) ; la feuille cv-studio-preview.css multiplie toutes les mesures des contrôles par la
   * variable --cvk, ce qui leur rend, À L'ÉCRAN, la taille de cv.fr (boutons de 34 px, cadre fin, étiquette lisible).
   */
  var K = 1;
  function setScale(k) {
    K = Math.max(1, Math.min(5, k));
    document.documentElement.style.setProperty('--cvk', String(K));
  }

  /** Hauteur naturelle du document (le parent a donné une hauteur minimale à l'iframe). */
  function height() {
    var d = document.documentElement, b = document.body;
    return Math.ceil(Math.max(d.scrollHeight, b ? b.scrollHeight : 0));
  }

  /**
   * Hauteur NATURELLE du contenu. Les modèles posent « min-height:100vh » : dans un iframe déjà haut, le document ne
   * rétrécirait jamais quand on supprime du contenu. On neutralise donc, le temps de la mesure (synchrone : aucun
   * affichage intermédiaire), les seuls min-height égaux à la hauteur de la fenêtre.
   */
  function natural() {
    var vh = window.innerHeight, saved = [], els = [document.documentElement, document.body], all = document.body.getElementsByTagName('*'), i;
    for (i = 0; i < all.length && i < 5000; i++) { if (all[i].offsetHeight >= vh - 1) { els.push(all[i]); } }
    els.forEach(function (e) {
      var mh = getComputedStyle(e).minHeight;
      if (/px$/.test(mh) && Math.abs(parseFloat(mh) - vh) <= 1) {
        saved.push([e, e.style.getPropertyValue('min-height'), e.style.getPropertyPriority('min-height')]);
        e.style.setProperty('min-height', '0', 'important');
      }
    });
    var b = document.body, h = Math.max(b.scrollHeight, Math.ceil(b.getBoundingClientRect().height));
    saved.forEach(function (s) { s[0].style.removeProperty('min-height'); if (s[1]) { s[0].style.setProperty('min-height', s[1], s[2]); } });
    return Math.ceil(h);
  }

  /* ───────── pages A4 dans l'aperçu (comme cv.fr) ─────────
     À l'impression, « .cvx-break » (saut de page) fait commencer la suite sur une nouvelle feuille (break-before:page).
     À l'écran, le document est continu : on donne donc à chaque saut la hauteur qui reste jusqu'au bas de la page en cours,
     et l'on sépare les pages comme deux feuilles posées l'une sous l'autre (bande de la couleur du fond, ombre des bords,
     numéro de page). Ce script n'existe que dans l'aperçu du studio : l'impression n'est pas touchée. */
  function pageH() { return Math.round((document.documentElement.clientWidth || 980) * 297 / 210); }
  function paginate() {
    var p = pageH(), list = document.querySelectorAll('.cvx-break'), i;
    var m = Math.round((document.documentElement.clientWidth || 980) * 10 / 210);   // 10 mm en haut de la page suivante, comme à l'impression
    for (i = 0; i < list.length; i++) { if (list[i].style.height) { list[i].style.height = ''; } }
    for (i = 0; i < list.length; i++) {                      // dans l'ordre : chaque saut décale les suivants
      var top = list[i].getBoundingClientRect().top + (window.pageYOffset || 0);
      var rest = Math.round((p - (top % p)) % p);
      list[i].style.height = (rest + m) + 'px';
    }
  }
  function paged(h) { var p = pageH(); return Math.max(p, Math.ceil((h - 2) / p) * p); }
  function drawPages(h) {
    var p = pageH(), n = Math.max(1, Math.round(h / p)), box = document.getElementById('cv-studio-pages');
    if (!box) { box = document.createElement('div'); box.id = 'cv-studio-pages'; box.setAttribute('aria-hidden', 'true'); document.body.appendChild(box); }
    while (box.firstChild) { box.removeChild(box.firstChild); }
    for (var k = 1; k < n; k++) {
      var line = document.createElement('div');
      line.className = 'cv-studio-pageline';
      line.style.top = (k * p) + 'px';
      line.setAttribute('data-page', 'Page ' + (k + 1));
      box.appendChild(line);
    }
  }
  /** Bloc racine du modèle (« .cv » ou « .page », premier enfant de <body>) : on lui donne la hauteur de toutes les pages pour que
      chaque feuille soit pleine (fond et colonne latérale jusqu'en bas, comme cv.fr) au lieu de laisser voir le fond du modèle. */
  function cvRoot() {
    for (var e = document.body.firstElementChild; e; e = e.nextElementSibling) {
      if (e.id !== 'cv-studio-pages' && !/^(SCRIPT|STYLE|LINK|TEMPLATE)$/.test(e.tagName)) { return e; }
    }
    return null;
  }
  /** Pagine, trace les limites et renvoie la hauteur totale (un nombre entier de pages). */
  var stretched = [];
  function layoutPages() {
    var root = cvRoot(), i;
    for (i = 0; i < stretched.length; i++) { stretched[i].style.removeProperty('min-height'); }   // mesure sans notre hauteur forcée, sinon l'aperçu ne rétrécirait plus
    stretched = [];
    if (window.cvFitOnePage && window.cvFitOnePage(root)) { drawPages(pageH()); return pageH(); }
    paginate();
    var t = paged(natural());
    if (root) {
      var rh = root.offsetHeight;   // hauteur naturelle, avant étirement
      root.style.setProperty('min-height', t + 'px'); stretched.push(root);
      // la grille principale du modèle (colonne latérale + contenu) descend elle aussi jusqu'en bas de la dernière page
      var big = null;
      for (var c = root.firstElementChild; c; c = c.nextElementSibling) { if (!big || c.offsetHeight > big.offsetHeight) { big = c; } }
      if (big && rh && big.offsetHeight > rh * 0.5) {
        var rest = t - (big.getBoundingClientRect().top - root.getBoundingClientRect().top);
        if (rest > big.offsetHeight) { big.style.setProperty('min-height', Math.floor(rest) + 'px'); stretched.push(big); }
      }
    }
    drawPages(t);
    return t;
  }

  function ready() { post({ type: 'cv-studio:ready', height: layoutPages() }); }

  var settled = false;
  function whenReady() {
    if (settled) { return; }
    settled = true;
    var fonts = document.fonts && document.fonts.ready ? Promise.race([document.fonts.ready, new Promise(function (r) { setTimeout(r, 150); })]) : Promise.resolve();
    fonts.then(function () { ready(); });
  }
  // Prêt dès que le document est lu : on n'attend ni les photos ni un service extérieur (une hauteur qui change ensuite est renvoyée ci-dessous).
  if (document.readyState !== 'loading') { whenReady(); } else { document.addEventListener('DOMContentLoaded', whenReady); }

  // Les polices ou images tardives changent la hauteur : on la renvoie quand elle varie.
  var lastH = 0;
  if (window.ResizeObserver) {
    new ResizeObserver(function () {
      if (!settled) { return; }
      var h = layoutPages();
      if (Math.abs(h - lastH) > 2) { lastH = h; post({ type: 'cv-studio:resize', height: h }); }
    }).observe(document.documentElement);
  }

  /* ─────────────────────── survol et clic sur une section ─────────────────────── */
  function sectionOf(node) {
    while (node && node.nodeType === 1) {
      if (node.getAttribute && node.getAttribute('data-cv-section')) { return node; }
      node = node.parentElement;
    }
    return null;
  }

  /** Rectangle d'une section ; un conteneur « display:contents » n'a pas de boîte : on réunit celles de ses enfants. */
  /** Coordonnées et état civil que certains modèles placent HORS de l'en-tête repéré : la ligne est rattachée à « identite ». */
  function contactOf(e) {
    var n = e.target && e.target.closest ? e.target.closest('.hd-c,.s-row,.ct-row,.civ') : null;
    if (!n) {
      var t = textAt(e.clientX, e.clientY, e.target);
      if (!t || t === document.body || !document.querySelector('[data-cv-section="identite"]')) { return null; }
      n = t;
    }
    n.setAttribute('data-cv-section', 'identite');
    n.setAttribute('data-cv-loose', '1');
    return n;
  }
  var lastTap = null;
  function rectOf(el) {
    var r = el.getBoundingClientRect();
    if (r.width || r.height) { return r; }
    var l = Infinity, t = Infinity, rr = -Infinity, b = -Infinity;
    for (var i = 0; i < el.children.length; i++) {
      var c = el.children[i].getBoundingClientRect();
      if (!c.width && !c.height) { continue; }
      l = Math.min(l, c.left); t = Math.min(t, c.top); rr = Math.max(rr, c.right); b = Math.max(b, c.bottom);
    }
    return l === Infinity ? null : { left: l, top: t, width: rr - l, height: b - t };
  }

  var box = document.createElement('div');
  box.id = 'cv-studio-hover';
  var tag = document.createElement('span');
  box.appendChild(tag);
  // Barre d'actions de la section survolée : ⠿ (glisser pour déplacer) et ⋮ (menu de la section).
  var bar = document.createElement('div');
  bar.className = 'cvh-bar';
  var grip = document.createElement('button');
  grip.type = 'button'; grip.className = 'cvh-btn cvh-grip'; grip.title = 'Déplacer la section'; grip.setAttribute('aria-label', 'Déplacer la section');
  grip.innerHTML = '<svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><circle cx="9" cy="5" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="9" cy="19" r="1.6"/><circle cx="15" cy="5" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="15" cy="19" r="1.6"/></svg>';
  var more = document.createElement('button');
  more.type = 'button'; more.className = 'cvh-btn cvh-more'; more.title = 'Options de la section'; more.setAttribute('aria-label', 'Options de la section');
  more.innerHTML = '<svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>';
  bar.appendChild(grip); bar.appendChild(more); box.appendChild(bar);
  box.style.display = 'none';
  document.addEventListener('DOMContentLoaded', function () { document.body.appendChild(box); });
  if (document.body) { document.body.appendChild(box); }

  var current = null;
  /** Prévient le parent (surbrillance de la ligne correspondante du formulaire) quand la section survolée change. */
  var hovered = '';
  function announce(key) { if (key !== hovered) { hovered = key; post({ type: 'cv-studio:hover', section: key, label: key ? (LABELS[key] || '') : '' }); } }
  function hide() { current = null; box.style.display = 'none'; announce(''); }

  /* ─────────── photo du CV : cadre au survol + ⋮ (Modifier / Supprimer) ───────────
     Les modèles affichent la photo dans <img alt="Photo"> ou <img alt="Photo de profil"> (seulement si une photo existe :
     le ⋮ n'apparaît donc que dans ce cas). Comme sur cv.fr : un cadre arrondi à 6 px autour de la photo, voile clair, et en haut à
     droite un ⋮ blanc de 34 px (bordure d'accent tant que son menu est ouvert). Le cadre ne capte pas la souris, seul le ⋮ le fait.
     Le menu lui-même est dessiné par la page parente (studio.photo.js) ; elle prévient ici quand il se ferme. */
  var PHOTO_SEL = 'img[alt="Photo"], img[alt="Photo de profil"]';
  var PHOTO_PAD = 6;                                         // marge entre la photo et le cadre, en px ÉCRAN (× K dans le document)
  var pbox = document.createElement('div');
  pbox.id = 'cv-studio-photo';
  var pmore = document.createElement('button');
  pmore.type = 'button'; pmore.className = 'cvh-btn cvh-more'; pmore.title = 'Options de la photo'; pmore.setAttribute('aria-label', 'Options de la photo');
  pmore.setAttribute('aria-haspopup', 'menu'); pmore.setAttribute('aria-expanded', 'false');
  pmore.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>';
  pbox.appendChild(pmore);
  pbox.style.display = 'none';
  document.addEventListener('DOMContentLoaded', function () { document.body.appendChild(pbox); });
  if (document.body) { document.body.appendChild(pbox); }
  var photoEl = null;
  function setPhotoMenuOpen(on) { pmore.classList.toggle('is-open', !!on); pmore.setAttribute('aria-expanded', on ? 'true' : 'false'); }
  function hidePhoto() { photoEl = null; pbox.style.display = 'none'; setPhotoMenuOpen(false); }
  function showPhoto(img) {
    var r = img.getBoundingClientRect();
    if (!r.width || !r.height) { hidePhoto(); return; }
    photoEl = img;
    var pad = PHOTO_PAD * K, w = r.width + 2 * pad;
    pbox.className = w < 84 * K ? 'is-small' : '';                // très petite photo : ⋮ réduit pour ne pas la masquer
    pbox.style.cssText = 'display:block;left:' + (r.left + window.pageXOffset - pad) + 'px;top:' + (r.top + window.pageYOffset - pad) + 'px;width:' + w + 'px;height:' + (r.height + 2 * pad) + 'px';
  }
  document.addEventListener('mouseover', function (e) {
    if (dragging || pbox.contains(e.target)) { return; }
    var img = e.target && e.target.closest ? e.target.closest(PHOTO_SEL) : null;
    if (img) { if (img !== photoEl) { showPhoto(img); } } else if (photoEl) { hidePhoto(); }
  });
  document.addEventListener('mouseleave', hidePhoto);
  pmore.addEventListener('click', function (e) {
    e.preventDefault(); e.stopPropagation();
    var r = pmore.getBoundingClientRect();
    setPhotoMenuOpen(true);
    post({ type: 'cv-studio:photo-menu', anchor: { left: r.left, top: r.top, right: r.right, bottom: r.bottom } });
  });

  /** Pose le cadre (avec ⠿ et ⋮) sur une section. Utilisé par le survol (ordinateur) et par l'appui (mobile). */
  function showSection(s) {
    if (s === current) { return; }
    var r = rectOf(s);
    if (!r) { hide(); return; }
    current = s; selKey = s.getAttribute('data-cv-section');
    var sx = window.pageXOffset, sy = window.pageYOffset;
    box.style.cssText = 'display:block;left:' + (r.left + sx - 6) + 'px;top:' + (r.top + sy - 6) + 'px;width:' + (r.width + 12) + 'px;height:' + (r.height + 12) + 'px';
    box.classList.toggle('is-haut', r.top + sy < 42 * K);      // section tout en haut de la page : ⠿ et ⋮ passent sous le cadre
    tag.textContent = (LABELS[s.getAttribute('data-cv-section')] || 'Modifier');
    announce(s.getAttribute('data-cv-section'));
  }
  document.addEventListener('mouseover', function (e) {
    if (dragging || box.contains(e.target) || pbox.contains(e.target)) { return; }     // sur la barre d'actions : on garde le cadre
    var s = sectionOf(e.target) || contactOf(e);
    if (!s) { if (!touch) { hide(); } return; }          // mobile : le cadre reste tant qu'on n'a pas touché ailleurs
    showSection(s);
  });
  document.addEventListener('mouseleave', function () { if (!dragging && !touch) { hide(); } });

  /* ─────────── mode « tactile » (aperçu plein écran du mobile) ───────────
     Pas de survol sur un téléphone : un appui SÉLECTIONNE la section (cadre + ⠿ déplacer + ⋮ options) au lieu d'ouvrir le formulaire.
     Le bouton « ✎ Modifier » est dessiné par la page parente, en bas de l'écran (studio.mobile.js) : dans le CV réduit il ne faisait que 26 px,
     passait sous ⋮ dans une colonne étroite et sortait de l'écran en haut de page. Il envoie « cv-studio:edit » ici. */
  var touch = false, selKey = '';
  /** Après une mise à jour du contenu (déplacement d'une section, frappe…), le cadre est reposé sur la section sélectionnée. */
  function refreshSelection() {
    if (!touch || !current || !selKey) { return; }
    var el = document.querySelector('[data-cv-section="' + selKey.replace(/[^\w-]/g, '') + '"]');
    current = null;
    if (el) { showSection(el); } else { hide(); }
  }
  function editTapped() {
    if (!touch || !current) { return; }
    // « Modifier » mène au champ de la ligne touchée (e-mail, téléphone…), pas au premier champ de la section.
    var key = current.getAttribute('data-cv-section');
    post(lastTap && lastTap.section === key ? lastTap : { type: 'cv-studio:click', section: key, text: '', itemIndex: -1, itemText: '', frac: 0 });
  }
  function setTouch(on) {
    touch = on === true;
    document.documentElement.classList.toggle('cvk-touch', touch);
    if (!touch) { hide(); hidePhoto(); }
  }

  /* ─────────────────────── ⋮ menu et ⠿ déplacement ─────────────────────── */
  more.addEventListener('click', function (e) {
    e.preventDefault(); e.stopPropagation();
    if (!current) { return; }
    var r = more.getBoundingClientRect();
    post({ type: 'cv-studio:menu', section: current.getAttribute('data-cv-section'),
           anchor: { left: r.left, top: r.top, right: r.right, bottom: r.bottom } });
  });

  var dragging = false;
  /** Sections sœurs (même parent) de la section en cours de déplacement, dans l'ordre du document. */
  function siblingSections(el) {
    return [].filter.call(el.parentElement ? el.parentElement.children : [], function (c) { return c.getAttribute && c.getAttribute('data-cv-section'); });
  }
  grip.addEventListener('pointerdown', function (e) {
    if (!current) { return; }
    e.preventDefault(); e.stopPropagation();
    var el = current, key = el.getAttribute('data-cv-section'), sent = false;
    // la poignée est hors du cadre : on suit le déplacement du doigt, compté depuis le haut de la section
    var depart = e.clientY, haut = (rectOf(el) || { top: e.clientY }).top + 10;
    dragging = true;
    document.documentElement.style.cursor = 'grabbing';
    try { grip.setPointerCapture(e.pointerId); } catch (x) { /* ignoré */ }
    function onMove(ev) {
      if (sent) { return; }
      var sibs = siblingSections(el), i = sibs.indexOf(el);
      var up = sibs[i - 1], down = sibs[i + 1], y = haut + ev.clientY - depart, dir = 0;
      var ru = up && rectOf(up), rd = down && rectOf(down);
      if (ru && y < ru.top + ru.height / 2) { dir = -1; }
      else if (rd && y > rd.top + rd.height / 2) { dir = 1; }
      if (dir) { sent = true; post({ type: 'cv-studio:move', section: key, dir: dir }); }
    }
    function end() {
      dragging = false; document.documentElement.style.cursor = '';
      grip.removeEventListener('pointermove', onMove); grip.removeEventListener('pointerup', end); grip.removeEventListener('pointercancel', end);
    }
    grip.addEventListener('pointermove', onMove); grip.addEventListener('pointerup', end); grip.addEventListener('pointercancel', end);
  });

  /* ─────────── « zone vide » : seul endroit où un clic bascule la vue « page entière » (loupe) ───────────
     Un clic sur du TEXTE ne doit jamais zoomer : il désigne un champ du formulaire. On teste donc si le point se trouve sur
     du texte (rectangle d'un nœud texte du clic ou de ses 6 ancêtres). Hors section, du texte appartient à l'identité du CV
     (bandeau « Naissance : … », « Nationalité : … » que certains modèles placent hors de l'en-tête). */
  function textAt(x, y, node) {
    for (var n = 0; node && node.nodeType === 1 && n < 7 && node !== document.documentElement; node = node.parentElement, n++) {
      for (var c = node.firstChild; c; c = c.nextSibling) {
        if (c.nodeType !== 3 || !/\S/.test(c.nodeValue)) { continue; }
        var rg = document.createRange(), rects;
        rg.selectNodeContents(c);
        if (typeof rg.getClientRects !== 'function') { return null; }          // environnement sans mise en page (tests unitaires)
        rects = rg.getClientRects();
        for (var i = 0; i < rects.length; i++) {
          var r = rects[i];
          if (x >= r.left - 2 && x <= r.right + 2 && y >= r.top - 2 && y <= r.bottom + 2) { return node; }
        }
      }
    }
    return null;
  }
  function identityEl() { return document.querySelector('[data-cv-section="identite"]'); }
  /** Le clic en (x, y) est-il dans une zone vide (ni section, ni texte, ni contrôle de ce pont) ? */
  function isBlank(e) {
    if (box.contains(e.target) || pbox.contains(e.target) || sectionOf(e.target)) { return false; }
    return !(textAt(e.clientX, e.clientY, e.target) && identityEl());
  }

  /* Indicateur : loupe + (zoom avant) / − (zoom arrière) sur les zones vides, comme cv.fr. L'état « page entière » vient du parent. */
  var fitOn = false, rootEl = document.documentElement;
  document.addEventListener('mousemove', function (e) {
    var blank = isBlank(e);
    rootEl.classList.toggle('cvk-zoom-in', blank && !fitOn);
    rootEl.classList.toggle('cvk-zoom-out', blank && fitOn);
  }, true);

  /* ─────────── détail du clic : texte cliqué + entrée (item) qui le contient ─────────── */
  var MAX = 600;                       // les textes envoyés au parent sont bornés
  function clip(t) { return String(t || '').replace(/\s+/g, ' ').trim().slice(0, MAX); }

  /** Texte de l'élément cliqué : on remonte jusqu'à un élément qui porte du texte lui-même (max 4 niveaux). */
  function clickedText(node, stop) {
    for (var n = 0; node && node !== stop && n < 5; node = node.parentElement, n++) {
      var own = '';
      for (var i = 0; i < node.childNodes.length; i++) { if (node.childNodes[i].nodeType === 3) { own += node.childNodes[i].nodeValue; } }
      if (clip(own).length >= 2) { return { el: node, text: clip(node.textContent) }; }
    }
    return { el: node || stop, text: clip((node || stop).textContent) };
  }

  function signature(el) { return el.tagName + '.' + (el.getAttribute('class') || ''); }

  /** L'entrée répétée la plus externe (sous la section) qui contient le clic : {el, index}. */
  function itemOf(node, section) {
    var found = null;
    for (var a = node; a && a !== section; a = a.parentElement) {
      var p = a.parentElement;
      if (!p) { break; }
      var sig = signature(a), same = [];
      for (var i = 0; i < p.children.length; i++) { if (signature(p.children[i]) === sig) { same.push(p.children[i]); } }
      if (same.length >= 2) { found = { el: a, index: same.indexOf(a) }; }
    }
    return found;
  }

  /** Détail envoyé au formulaire pour un clic ou un appui sur la section s. */
  function detailOf(e, s) {
    var loose = s.hasAttribute('data-cv-loose');
    var hit = clickedText(e.target, loose ? document.body : s);
    var item = loose ? null : itemOf(e.target, s);
    // Position du clic dans le TEXTE (pas dans la boîte de l'élément : un bloc plus large que son texte fausserait « début / fin »).
    var r = null;
    try {
      var rg = document.createRange(); rg.selectNodeContents(hit.el);
      r = rg.getBoundingClientRect();
      if (!r || !r.width) { r = hit.el.getBoundingClientRect(); }
    } catch (err) { r = hit.el && hit.el.getBoundingClientRect ? hit.el.getBoundingClientRect() : null; }
    return {
      type: 'cv-studio:click',
      section: s.getAttribute('data-cv-section'),
      text: hit.text,
      itemIndex: item ? item.index : -1,
      itemText: item ? clip(item.el.textContent) : '',
      frac: r && r.width ? Math.max(0, Math.min(1, (e.clientX - r.left) / r.width)) : 0,
      // clic sur un saut de page (l'espace laissé jusqu'au bas de la feuille) : son rang dans la section (D-055)
      breakIndex: (function () { var br = e.target && e.target.closest ? e.target.closest('.cvx-break') : null; return br && !loose ? Array.prototype.indexOf.call(s.querySelectorAll('.cvx-break'), br) : -1; })()
    };
  }

  document.addEventListener('click', function (e) {
    if (box.contains(e.target) || pbox.contains(e.target)) { return; }   // clics des barres d'actions : gérés par leurs propres écouteurs
    if (touch) {
      e.preventDefault(); e.stopPropagation();
      var picked = sectionOf(e.target) || contactOf(e), img = e.target && e.target.closest ? e.target.closest(PHOTO_SEL) : null;
      lastTap = picked ? detailOf(e, picked) : null;
      if (img) { showPhoto(img); } else { hidePhoto(); }
      if (picked) { showSection(picked); }
      else if (current) { hide(); }                                      // un appui dans le vide désélectionne…
      else { post({ type: 'cv-studio:blank' }); }                        // …et, sans sélection, bascule « page entière »
      return;
    }
    var s = sectionOf(e.target) || contactOf(e);
    if (!s) { post({ type: 'cv-studio:blank' }); return; }      // clic dans le vide : le parent bascule « page entière » / vue normale
    e.preventDefault();     // les liens du CV ne doivent pas s'ouvrir dans l'aperçu
    e.stopPropagation();
    post(detailOf(e, s));
  }, true);

  /* ─────────────── mise à jour « en place » : patch (rendu serveur) et écho (texte tapé) ─────────────── */
  var MAX_HTML = 4 * 1024 * 1024;

  function isBridgeNode(n) { return n.nodeType === 1 && n.id && n.id.indexOf('cv-studio-') === 0; }
  function comparable(n) { return (n.nodeType === 1 && n.tagName !== 'SCRIPT') || n.nodeType === 3; }
  function kids(parent, skipBridge) {
    var out = [];
    for (var c = parent.firstChild; c; c = c.nextSibling) { if (comparable(c) && !(skipBridge && isBridgeNode(c))) { out.push(c); } }
    return out;
  }
  function badAttr(name, value) {
    if (/^on/i.test(name)) { return true; }
    return /^(href|src|xlink:href|action|formaction)$/i.test(name) && /^\s*(javascript|vbscript):/i.test(value);
  }
  function syncAttrs(o, n) {
    var i, a;
    for (i = o.attributes.length - 1; i >= 0; i--) {
      a = o.attributes[i];
      if (!n.hasAttribute(a.name)) { o.removeAttribute(a.name); }
    }
    for (i = 0; i < n.attributes.length; i++) {
      a = n.attributes[i];
      if (badAttr(a.name, a.value)) { continue; }
      if (o.getAttribute(a.name) !== a.value) { try { o.setAttribute(a.name, a.value); } catch (e) { /* nom d'attribut invalide : ignoré */ } }
    }
  }
  /** Copie sûre d'un nœud de l'arbre inerte vers le document visible (sans script ni attribut dangereux). */
  function adopt(n) {
    if (n.nodeType === 3) { return document.createTextNode(n.nodeValue); }
    var c = document.importNode(n, false), i;
    for (i = c.attributes.length - 1; i >= 0; i--) { if (badAttr(c.attributes[i].name, c.attributes[i].value)) { c.removeAttribute(c.attributes[i].name); } }
    for (var k = n.firstChild; k; k = k.nextSibling) { if (comparable(k)) { c.appendChild(adopt(k)); } }
    return c;
  }
  function sameKind(o, n) { return o.nodeType === n.nodeType && (o.nodeType === 3 || o.tagName === n.tagName); }
  function morph(o, n) {
    if (o.nodeType === 3) { if (o.nodeValue !== n.nodeValue) { o.nodeValue = n.nodeValue; } return; }
    syncAttrs(o, n);
    morphKids(o, n);
  }
  function morphKids(op, np) {
    var oc = kids(op, true), nc = kids(np, false), i;
    var ref = null;                                           // les nœuds du pont restent en fin de <body>
    for (var c = op.firstChild; c; c = c.nextSibling) { if (isBridgeNode(c)) { ref = c; break; } }
    for (i = 0; i < nc.length; i++) {
      var o = oc[i], n = nc[i];
      if (!o) { op.insertBefore(adopt(n), ref); }
      else if (sameKind(o, n)) { morph(o, n); }
      else { op.replaceChild(adopt(n), o); }
    }
    for (i = nc.length; i < oc.length; i++) { op.removeChild(oc[i]); }
  }

  /* Toujours égal au dernier réglage choisi : le rendu du serveur, qui suit, donne le même résultat. Hors de <head> : applyPatch n'y touche pas. */
  var tailleEl = null;
  function tailles(list) {
    var css = '';
    list.slice(0, 3).forEach(function (x) {
      var sel = x && x[0], k = x && x[1];
      if (typeof sel !== 'string' || !/^[a-z0-9 .,>:_()-]{1,300}$/i.test(sel) || typeof k !== 'number' || !(k >= 0.3 && k <= 4)) { return; }
      css += sel + '{zoom:' + k + '!important}';
    });
    if (!tailleEl) { tailleEl = document.createElement('style'); document.documentElement.appendChild(tailleEl); }
    if (tailleEl.textContent !== css) { tailleEl.textContent = css; }
  }

  function applyPatch(d) {
    var doc;
    try { doc = new DOMParser().parseFromString(d.html, 'text/html'); } catch (e) { return false; }
    if (!doc || !doc.body) { return false; }
    // <style> de l'en-tête, dans l'ordre : on réécrit ceux qui changent, on ajoute / retire ceux qui apparaissent / disparaissent
    // (ex. le bloc des styles de section n'existe qu'une fois une option choisie). L'ordre est celui du rendu serveur.
    var liveStyles = [].slice.call(document.head.querySelectorAll('style')), newStyles = [].slice.call(doc.head.querySelectorAll('style'));
    for (var i = 0; i < newStyles.length; i++) {
      if (liveStyles[i]) {
        if (liveStyles[i].textContent !== newStyles[i].textContent) { liveStyles[i].textContent = newStyles[i].textContent; }
        var nid = newStyles[i].getAttribute('id');
        if (nid) { liveStyles[i].setAttribute('id', nid); } else { liveStyles[i].removeAttribute('id'); }
      } else {
        var st = document.createElement('style');
        if (newStyles[i].getAttribute('id')) { st.setAttribute('id', newStyles[i].getAttribute('id')); }
        st.textContent = newStyles[i].textContent;
        var last = liveStyles.length ? liveStyles[liveStyles.length - 1] : null;
        if (last && last.nextSibling) { document.head.insertBefore(st, last.nextSibling); } else { document.head.appendChild(st); }
        liveStyles.push(st);
      }
    }
    for (var j = liveStyles.length - 1; j >= newStyles.length; j--) { liveStyles[j].parentNode.removeChild(liveStyles[j]); }
    syncAttrs(document.body, doc.body);
    morphKids(document.body, doc.body);
    if (current && !document.body.contains(current)) { hide(); }
    if (photoEl) { hidePhoto(); }                              // la photo a pu changer ou disparaître
    return true;
  }

  /**
   * Remplace, dans les textes affichés, l'ancienne valeur d'un champ par la nouvelle (retour immédiat à la frappe).
   * La valeur doit apparaître comme un mot (ou groupe de mots) entier : « Awa » dans « Diallo Awa », pas dans « Awaleh ».
   * Au-delà de 3 occurrences le texte est trop courant : on laisse le rendu du serveur trancher. Le serveur a toujours le dernier mot.
   */
  var LETTER = /[\p{L}\p{N}]/u;
  function echo(from, to) {
    if (!from || from === to) { return; }
    var variants = [[from, to]];
    if (from !== from.toUpperCase()) { variants.push([from.toUpperCase(), to.toUpperCase()]); }
    var w = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, null), hits = [], n;
    while ((n = w.nextNode())) {
      var p = n.parentNode;
      if (!p || /^(SCRIPT|STYLE)$/.test(p.nodeName) || (p.closest && p.closest('[id^="cv-studio-"]'))) { continue; }
      var txt = n.nodeValue;
      for (var v = 0; v < variants.length; v++) {
        var f = variants[v][0], at = txt.indexOf(f);
        if (at < 0) { continue; }
        var before = at > 0 ? txt.charAt(at - 1) : '', after = txt.charAt(at + f.length);
        if ((before && LETTER.test(before)) || (after && LETTER.test(after))) { continue; }
        hits.push([n, at, variants[v]]);
        break;
      }
      if (hits.length > 3) { return; }
    }
    hits.forEach(function (h) {
      var t = h[0].nodeValue;
      h[0].nodeValue = t.slice(0, h[1]) + h[2][1] + t.slice(h[1] + h[2][0].length);
    });
  }

  /* Un appui n'importe où dans l'aperçu : les menus de la page (modèles, police, ⋮…) ne le voient pas, l'iframe est un autre document.
     On les prévient pour qu'ils se ferment, comme au clic dans le formulaire. */
  document.addEventListener('pointerdown', function (e) {
    if (e.target && e.target.closest && e.target.closest('#cv-studio-hover, #cv-studio-photo')) { return; }   // ⠿ / ⋮ : leur propre message suffit
    post({ type: 'cv-studio:pointer' });
  }, true);

  /* ───────── « où est ce champ dans la page ? » (le formulaire se place sur un champ → l'aperçu défile jusqu'à sa zone) ─────────
     Le parent envoie les clés de section possibles et le texte du champ (≤ 60 caractères) ; on cherche d'abord ce texte dans la section,
     puis dans toute la page (l'état civil est parfois hors de la section « identité »), sinon on renvoie la section elle-même.
     Réponse : cv-studio:located { rid, how: 'text' | 'section' | 'none', top, height } — en pixels du document (défilement du document compris). */
  function norm(v) { return String(v == null ? '' : v).replace(/\s+/g, ' ').trim().toLowerCase(); }
  function textRect(root, needle) {
    var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
      acceptNode: function (n) {
        var p = n.parentNode;
        if (!p || /^(SCRIPT|STYLE|NOSCRIPT)$/.test(p.nodeName) || (p.closest && p.closest('#cv-studio-hover'))) { return NodeFilter.FILTER_REJECT; }
        return NodeFilter.FILTER_ACCEPT;
      },
    });
    var n, seen = 0, rg = document.createRange();
    while ((n = walker.nextNode()) && seen++ < 4000) {
      if (norm(n.nodeValue).indexOf(needle) < 0) { continue; }
      rg.selectNodeContents(n);
      var r = rg.getBoundingClientRect();
      if (r.width || r.height) { return r; }
    }
    return null;
  }
  function locate(d) {
    var keys = Array.isArray(d.keys) ? d.keys.filter(function (k) { return typeof k === 'string' && /^[a-z0-9_:]{2,40}$/i.test(k); }).slice(0, 4) : [];
    var needle = typeof d.text === 'string' ? norm(d.text.slice(0, 60)) : '';
    var secs = keys.map(function (k) { return document.querySelector('[data-cv-section="' + k + '"]'); }).filter(Boolean);
    var r = null, how = 'none', i;
    if (needle.length >= 2) {
      for (i = 0; i < secs.length && !r; i++) { r = textRect(secs[i], needle); }
      if (!r) { r = textRect(document.body, needle); }
      if (r) { how = 'text'; }
    }
    if (!r) {
      for (i = 0; i < secs.length && !r; i++) { r = rectOf(secs[i]); }
      if (r) { how = 'section'; }
    }
    var y = window.pageYOffset || 0;
    post({ type: 'cv-studio:located', rid: typeof d.rid === 'number' ? d.rid : 0, how: how, top: r ? r.top + y : 0, height: r ? r.height : 0 });
  }

  window.addEventListener('message', function (ev) {
    if (ev.source !== window.parent) { return; }              // seul le parent peut nous parler
    var d = ev.data;
    if (!d || typeof d !== 'object') { return; }
    if (d.type === 'cv-studio:patch' && typeof d.html === 'string' && d.html.length <= MAX_HTML) {
      var ok = applyPatch(d);
      refreshSelection();
      post({ type: 'cv-studio:patched', id: d.id, ok: ok, height: layoutPages() });
    } else if (d.type === 'cv-studio:gap' && typeof d.color === 'string' && /^(#[0-9a-f]{3,8}|rgba?\([0-9., ]{5,40}\))$/i.test(d.color)) {
      document.documentElement.style.setProperty('--cvs-gap', d.color);
    } else if (d.type === 'cv-studio:fit') {
      fitOn = d.on === true;
      rootEl.classList.remove('cvk-zoom-in', 'cvk-zoom-out');
    } else if (d.type === 'cv-studio:touch') {
      setTouch(d.on === true);
    } else if (d.type === 'cv-studio:sizes' && Array.isArray(d.list)) {
      tailles(d.list);
    } else if (d.type === 'cv-studio:edit') {
      editTapped();
    } else if (d.type === 'cv-studio:scale' && typeof d.k === 'number' && isFinite(d.k)) {
      setScale(d.k); hidePhoto();
    } else if (d.type === 'cv-studio:photo-menu-closed') {
      setPhotoMenuOpen(false);
    } else if (d.type === 'cv-studio:locate') {
      locate(d);
    } else if (d.type === 'cv-studio:echo' && typeof d.from === 'string' && typeof d.to === 'string' && d.from.length <= 200 && d.to.length <= 200) {
      echo(d.from, d.to);
    }
  });
}());
