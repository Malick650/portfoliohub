/**
 * ÉDITEUR DE PORTFOLIO — disposition comme l'éditeur de CV (D-052)
 * ─────────────────────────────────────────────────────────────────────────────
 * Chargé par resources/views/user/portfolio-editor.php (mode éditeur seulement), APRÈS le script principal de la page.
 * Ne remplace aucune fonction existante : il s'appuie sur ce que la page a déjà construit.
 *
 * 1. Menu ⋮ par section (comme le CV) : « Renommer la section » (ouvre les champs de titre existants, pfInitSectionTitlesUI),
 *    « Monter » / « Descendre » / « Ordre d'origine » (pfMoveBlock, pfResetBlockOrder) ; bouton pour replier une section.
 *    Les anciens boutons (« ✏️ Personnaliser le titre… », « ▲ Monter ▼ Descendre ») restent dans le DOM, masqués.
 * 2. Aperçu en direct à droite du formulaire : le VRAI modèle choisi, rendu par POST /template/{modèle}/live
 *    (pub_template_preview.php, déjà utilisé par la fenêtre « Aperçu du modèle ») avec collectLivePreviewData().
 *    Envoi seulement si la saisie ou le modèle a changé ; les autres modèles sont préparés d'avance (D-119).
 *    Sur un écran étroit (< 1100 px), pas d'aperçu à côté : le bouton « Prévisualiser » reste.
 */
(function () {
  'use strict';
  var doc = document, BASE = ((window.PH_PFS || {}).base || '');   // BASE_PATH de la page est une constante (pas sur window)
  if (!doc.body.classList.contains('pf-editor-mode')) { return; }

  // Dès que le HTML est prêt (sans attendre les images) ; enregistré après les scripts de la page, donc exécuté après eux.
  function ready(fn) { if (doc.readyState === 'complete') { setTimeout(fn, 0); } else { doc.addEventListener('DOMContentLoaded', fn); } }
  function txt(el) { return (el && el.textContent || '').replace(/\s+/g, ' ').trim(); }

  /* ───────────── 1. menus ⋮ des sections ───────────── */
  var DOTS = '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>';
  var CHEV = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="18 15 12 9 6 15"/></svg>';
  var menu = null, menuFor = null;

  function closeMenu() { if (menu) { menu.hidden = true; } if (menuFor) { menuFor.setAttribute('aria-expanded', 'false'); } menuFor = null; }
  function openMenu(btn, items) {
    if (!menu) {
      menu = doc.createElement('div'); menu.className = 'pfs-menu'; menu.setAttribute('role', 'menu'); menu.hidden = true;
      doc.body.appendChild(menu);
      doc.addEventListener('click', function (e) { if (!menu.hidden && !menu.contains(e.target) && !e.target.closest('.pfs-dots')) { closeMenu(); } });
      doc.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeMenu(); } });
      window.addEventListener('scroll', closeMenu, true);
    }
    if (menuFor === btn) { closeMenu(); return; }
    closeMenu();
    menu.textContent = '';
    items.forEach(function (it) {
      if (it === '-') { var s = doc.createElement('div'); s.className = 'pfs-sep'; menu.appendChild(s); return; }
      var b = doc.createElement('button'); b.type = 'button'; b.className = 'pfs-mi'; b.setAttribute('role', 'menuitem'); b.textContent = it[0];
      if (it[2]) { b.disabled = true; }
      b.addEventListener('click', function () { closeMenu(); it[1](); });
      menu.appendChild(b);
    });
    menu.hidden = false; menuFor = btn; btn.setAttribute('aria-expanded', 'true');
    var r = btn.getBoundingClientRect(), w = menu.offsetWidth, h = menu.offsetHeight;
    var left = Math.min(Math.max(8, r.right - w), window.innerWidth - w - 8), top = r.bottom + 6;
    if (top + h > window.innerHeight - 8) { top = Math.max(8, r.top - h - 6); }
    menu.style.left = left + 'px'; menu.style.top = top + 'px';
    var f = menu.querySelector('.pfs-mi:not([disabled])'); if (f) { f.focus(); }
  }

  /** Les éléments d'une section qui suivent son titre (jusqu'au séparateur suivant) : ce qui se replie. */
  function sectionBody(title) {
    var out = [], n = title.nextElementSibling;
    while (n && !(n.classList.contains('panel-divider') || n.classList.contains('section-block-title') || n.classList.contains('pf-block'))) { out.push(n); n = n.nextElementSibling; }
    return out;
  }

  /** Rubrique du formulaire → partie du site dont on règle les effets (portfolio-editor-design.js) */
  function partieEffets(nom) {
    var l = [['Pourquoi', 'why'], ['Votre parcours', 'parcours'], ['Vos exp', 'parcours'], ['Vos réal', 'projets'], ['Ce que vous prop', 'services'], ['Offres', 'offres'], ['Témoignages', 'temoignages'], ['Questions', 'faq'], ['Coordonnées', 'contact']];
    for (var i = 0; i < l.length; i++) { if (nom.indexOf(l[i][0]) === 0) { return l[i][1]; } }
    return '';
  }
  function decorate() {
    doc.querySelectorAll('.section-block-title').forEach(function (title) {
      if (title.dataset.pfsDone) { return; }
      title.dataset.pfsDone = '1';
      var stBox = null, n = title.nextElementSibling;
      for (var i = 0; i < 3 && n; i++, n = n.nextElementSibling) { if (n.classList.contains('st-box')) { stBox = n; break; } }
      var wrap = title.closest('.pf-block[data-movable="1"]');
      var name = txt(title.firstChild && title.firstChild.nodeType === 3 ? title : title).replace(/(Section \d+ \/ \d+|▲ Monter|▼ Descendre)/g, '').trim();
      var tools = doc.createElement('span'); tools.className = 'pfs-tools';
      if (stBox || wrap) {
        var dots = doc.createElement('button'); dots.type = 'button'; dots.className = 'pfs-btn pfs-dots';
        dots.setAttribute('aria-label', 'Options de ' + name); dots.setAttribute('aria-haspopup', 'menu'); dots.setAttribute('aria-expanded', 'false'); dots.innerHTML = DOTS;
        dots.addEventListener('click', function (e) {
          e.preventDefault();
          var items = [];
          if (stBox) {
            items.push(['Renommer la section', function () {
              var pli = title.querySelector('.pfs-fold[aria-expanded="false"]'); if (pli) { pli.click(); }
              stBox.classList.add('open', 'pfs-open');
              var inp = stBox.querySelector('input'); if (inp) { inp.focus(); inp.select(); }
              try { stBox.scrollIntoView({ behavior: 'smooth', block: 'center' }); } catch (x) { /* ancien navigateur */ }
            }]);
          }
          var fx = partieEffets(name);
          if (fx && window.PHPfEffets) { items.push(['Effets de cette section', function () { if (doc.body.classList.contains('pfs-mob')) { ouvrirApercu(); } window.PHPfEffets.ouvrir(fx); }]); }
          if (wrap && typeof window.pfMoveBlock === 'function') {
            var up = wrap.querySelector('.pf-mv-up'), dn = wrap.querySelector('.pf-mv-down');
            if (items.length) { items.push('-'); }
            items.push(['Monter la section', function () { window.pfMoveBlock(wrap, -1); }, up && up.disabled]);
            items.push(['Descendre la section', function () { window.pfMoveBlock(wrap, 1); }, dn && dn.disabled]);
            if (typeof window.pfResetBlockOrder === 'function') { items.push(['Rétablir l’ordre d’origine', window.pfResetBlockOrder]); }
          }
          openMenu(dots, items);
        });
        tools.appendChild(dots);
      }
      var body = sectionBody(title);
      if (body.length) {
        var fold = doc.createElement('button'); fold.type = 'button'; fold.className = 'pfs-btn pfs-fold';
        fold.setAttribute('aria-label', 'Replier ' + name); fold.setAttribute('aria-expanded', 'true'); fold.innerHTML = CHEV;
        fold.addEventListener('click', function () {
          var open = fold.getAttribute('aria-expanded') === 'true';
          sectionBody(title).forEach(function (el) { el.classList.toggle('pfs-hidden', open); });
          fold.setAttribute('aria-expanded', open ? 'false' : 'true');
          fold.setAttribute('aria-label', (open ? 'Déplier ' : 'Replier ') + name);
          title.classList.toggle('pfs-closed', open);
        });
        tools.appendChild(fold);
      }
      if (tools.childNodes.length) { title.appendChild(tools); title.classList.add('pfs-title'); }
    });
    // Titre FIXE en haut tant qu'on est dans la section (comme les rubriques du CV) : position:sticky reste dans son parent,
    // donc chaque section hors .pf-block (Informations personnelles, Coordonnées…) est regroupée dans un bloc .pfs-sec.
    doc.querySelectorAll('.section-block-title').forEach(function (title) {
      if (title.closest('.pf-block') || title.closest('.pfs-sec')) { return; }
      var body = sectionBody(title);
      var sec = doc.createElement('div'); sec.className = 'pfs-sec';
      title.before(sec); sec.appendChild(title);
      body.forEach(function (el) { sec.appendChild(el); });
    });
  }

  // ombre sous le titre quand il est collé en haut (après buildPreview : la zone qui défile n'est pas la même)
  function ombres() {
    var col = doc.body.classList.contains('pfs-split') && !doc.body.classList.contains('pfs-mob') ? doc.querySelector('.dash-grid>:first-child') : null;
    var titres = [].slice.call(doc.querySelectorAll('.section-block-title.pfs-title'));
    titres.forEach(function (t) { var s = doc.createElement('span'); s.className = 'pfs-sentinel'; s.setAttribute('aria-hidden', 'true'); t.before(s); });
    var attente = false;
    function maj() {
      attente = false;
      var haut = col ? col.getBoundingClientRect().top : 64;
      titres.forEach(function (t) { var s = t.previousElementSibling; t.classList.toggle('is-stuck', !!s && s.getBoundingClientRect().top < haut - 1 && t.offsetParent !== null); });
    }
    (col || window).addEventListener('scroll', function () { if (!attente) { attente = true; requestAnimationFrame(maj); } }, { passive: true });
    maj();
  }
  /* ───────────── 2. aperçu en direct ───────────── */
  var pane = null, frame = null, holder = null, lastSent = '', timer = null, busy = false, again = false;
  var frames = [], first = true;   // double tampon (21/12/2026, D-055) : le rendu se prépare dans l'iframe cachée, puis on bascule sans effet visible
  var DEVICE = 'desktop';   // « Ordinateur » : rendu à 1024 px réduit à la largeur du panneau ; « Téléphone » : 390 px, taille réelle
  try { DEVICE = localStorage.getItem('ph_pf_preview_device') === 'mobile' ? 'mobile' : 'desktop'; } catch (e) { /* stockage indisponible */ }

  function slugDuModele() {
    var id = (doc.getElementById('selectedTemplateId') || {}).value;
    var b = id ? doc.getElementById('tpl-btn-' + id) : null;
    if (!b) { return ''; }
    try { return (JSON.parse(b.dataset.tpl || '{}').slug) || ''; } catch (e) { return ''; }
  }
  function fit() {
    if (!frame || !holder) { return; }
    var W = DEVICE === 'mobile' ? 390 : 1024;
    var k = Math.min(1, (holder.clientWidth - (DEVICE === 'mobile' ? 24 : 0)) / W);
    (frames.length ? frames : [frame]).forEach(function (fr) {
      fr.style.width = W + 'px';
      fr.style.height = Math.ceil((holder.clientHeight - (DEVICE === 'mobile' ? 24 : 0)) / k) + 'px';
      fr.style.left = DEVICE === 'mobile' ? Math.max(0, (holder.clientWidth - W * k) / 2) + 'px' : '0';
      fr.style.top = DEVICE === 'mobile' ? '12px' : '0';
      fr.style.transform = 'scale(' + k + ')';
    });
    holder.classList.toggle('is-mobile', DEVICE === 'mobile');
    if (pane) { pane.querySelectorAll('[data-pfs-dev]').forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-pfs-dev') === DEVICE ? 'true' : 'false'); }); }
  }
  /* Rendus gardés (D-119) : le site de chaque modèle, avec la saisie du moment, est préparé avant le clic ; changer de modèle n'attend plus le serveur. */
  var rendus = {}, saisie = '', jeton = 0, enCours = '', montre = '', vus = {}, photo = ['', ''], attend = null;
  function rendu(slug, json) {
    if (json !== saisie) { saisie = json; rendus = {}; }
    if (rendus[slug]) { return rendus[slug]; }
    var token = (doc.querySelector('meta[name=csrf-token]') || {}).content || '', envoi = json, d;
    // photo pas encore enregistrée : envoyée une seule fois au serveur, qui rend son adresse provisoire
    if (photo[0] && json.indexOf(photo[0]) !== -1) { d = JSON.parse(json); d.photo_data = photo[1]; envoi = JSON.stringify(d); }
    var body = new URLSearchParams(); body.append('form_data', envoi); body.append('_token', token); body.append('portfolio_id', typeof PORTFOLIO_ID === 'undefined' ? 0 : PORTFOLIO_ID || 0);
    var p = fetch(BASE + '/template/' + encodeURIComponent(slug) + '/live', { method: 'POST', body: body, credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': token } })
      .then(function (r) {
        if (!r.ok) { throw new Error('HTTP ' + r.status); }
        var ici = r.headers && r.headers.get('X-PH-Photo');
        if (ici && envoi === json) { d = JSON.parse(json); if (/^data:image/.test(d.photo_data || '')) { photo = [d.photo_data, ici]; } }
        return r.text();
      }).then(function (html) { html = String(html); fichiers(html); return html; });
    p.catch(function () { if (rendus[slug] === p) { delete rendus[slug]; } });
    return (rendus[slug] = p);
  }
  /** Feuilles et scripts du modèle demandés d'avance : l'iframe les trouve dans le navigateur. */
  function fichiers(html) {
    (html.match(/(?:href|src)="\/[^"]+\.(?:css|js)\?v=[^"]+"/g) || []).forEach(function (x) {
      var u = x.slice(x.indexOf('"') + 1, -1).replace(/&amp;/g, '&'); if (vus[u]) { return; } vus[u] = true;
      var l = doc.createElement('link'); l.rel = 'prefetch'; l.href = u; doc.head.appendChild(l);
    });
  }
  function slugs() {
    return [].slice.call(doc.querySelectorAll('#templateGrid .template-item:not(.locked)')).map(function (b) { try { return JSON.parse(b.dataset.tpl || '{}').slug || ''; } catch (e) { return ''; } }).filter(Boolean);
  }
  /** Les autres modèles, deux par deux ; s'arrête dès que la saisie change. */
  function preparer(d_abord) {
    if (typeof window.collectLivePreviewData !== 'function') { return; }
    var json; try { json = JSON.stringify(window.collectLivePreviewData()); } catch (e) { return; }
    if (d_abord) { rendu(d_abord, json); return; }
    var l = slugs();
    function suivant() { var x = l.shift(); if (!x || (saisie && saisie !== json)) { return; } rendu(x, json).then(suivant, function () { /* serveur occupé : on n'insiste pas */ }); }
    suivant(); suivant();
  }
  function envoyer() {
    timer = null;
    if (!frame || typeof window.collectLivePreviewData !== 'function' || (doc.body.classList.contains('pfs-mob') && !ouvert)) { return; }
    var slug = slugDuModele(), vide = doc.getElementById('pfsEmpty');
    if (!slug) { if (vide) { vide.hidden = false; } holder.classList.add('is-empty'); return; }
    if (vide) { vide.hidden = true; } holder.classList.remove('is-empty');
    var data; try { data = window.collectLivePreviewData(); } catch (e) { return; }
    var json = JSON.stringify(data), cle = slug + '|' + json;
    if (cle === lastSent) { return; }
    // saisie : une demande à la fois ; autre modèle choisi : le rendu précédent est abandonné, on n'attend pas sa fin
    if (busy && enCours === slug) { again = true; return; }
    busy = true; lastSent = cle; enCours = slug;
    var moi = ++jeton;
    if (montre && slug !== montre) { geler(frame); }
    clearTimeout(attend); attend = setTimeout(function () { if (moi === jeton && busy) { holder.classList.add('is-loading'); } }, 150);
    rendu(slug, json)
      .then(function (html) { if (moi === jeton) { afficher(html, moi, slug); } })
      .catch(function () { if (moi !== jeton) { return; } fini(); geler(frame, true); lastSent = ''; if (again) { again = false; planifier(1000); } });
  }
  /** Site qui s'en va : ses animations s'arrêtent (elles occupaient l'appareil pendant l'arrivée du suivant). geler(f, true) les fait repartir. */
  function geler(f, reprendre) {
    try {
      var w = f.contentWindow, d = f.contentDocument; if (!w) { return; }
      if (reprendre) { if (d && d.__phGel) { var l = d.__phGel; d.__phGel = null; w.requestAnimationFrame = w.__phRaf; l.forEach(function (x) { w.__phRaf(x); }); } return; }
      if (!d || d.__phGel) { return; }
      d.__phGel = []; w.__phRaf = w.requestAnimationFrame; w.requestAnimationFrame = function (x) { if (d.__phGel) { d.__phGel.push(x); } return 0; };
      [].forEach.call(d.querySelectorAll('video'), function (v) { v.pause(); });
    } catch (e) { /* autre origine */ }
  }
  function fini() { busy = false; clearTimeout(attend); holder.classList.remove('is-loading'); }
  /** Écrit le rendu dans l'iframe cachée ; à son chargement, même position de défilement que l'iframe visible, puis bascule. */
  function afficher(html, moi, slug) {
    var back = frames[0] === frame ? frames[1] : frames[0];
    // Après le premier rendu : pas d'animations d'apparition (sinon chaque frappe referait l'entrée du site)
    var calme = first ? '' : '<style id="pfs-calme">*,*::before,*::after{animation-duration:0s!important;animation-delay:0s!important;transition:none!important}</style>';
    var change = !!montre && slug !== montre;
    if (change) { calme += '<script>window.phApres=[];setTimeout(window.phSuite=function(){var l=window.phApres;window.phApres=null;(l||[]).forEach(function(f){f();});},1500)</scr' + 'ipt>'; }
    html = String(html);
    html = /<\/head>/i.test(html) ? html.replace(/<\/head>/i, calme + '</head>') : calme + html;
    var fait = false, avant = back.contentDocument;
    function pret() {
      if (fait) { return; }
      fait = true; back.onload = null;
      if (moi !== jeton) { return; }      // un autre modèle a été choisi entre-temps
      var y = 0;
      try { y = frame.contentWindow ? (frame.contentWindow.scrollY || 0) : 0; } catch (e) { y = 0; }
      try {
        var d = back.contentDocument;
        if (d) {
          d.querySelectorAll('a[href]').forEach(function (a) { a.setAttribute('target', '_blank'); a.setAttribute('rel', 'noopener'); });
          // clic sur un texte de l'aperçu → son champ dans le formulaire (portfolio-apercu-clic.js)
          if (window.PHPfClic) { window.PHPfClic.lier(d, { mobile: function () { return doc.body.classList.contains('pfs-mob'); }, fermer: function () { fermerApercu(); } }); }
          d.querySelectorAll('.reveal,.reveal-l,.reveal-r,[data-aos],.fade-up,.animate').forEach(function (el) { el.classList.add('vis', 'visible', 'aos-animate'); });
        }
        if (y && slug === montre && back.contentWindow) { back.contentWindow.scrollTo(0, y); }      // autre modèle : on part du haut
      } catch (e) { /* autre origine */ }
      // saisie : la bascule attend une image affichée, aucun blanc entre les deux rendus ; autre modèle : montré tout de suite
      function basculer() {
        if (moi !== jeton) { return; }
        back.classList.add('is-front'); frame.classList.remove('is-front');
        geler(frame);
        frame = back; first = false; montre = slug; fini();
        if (change) { var w = back.contentWindow; requestAnimationFrame(function () { setTimeout(function () { try { if (w.phSuite) { w.phSuite(); } } catch (e) { /* page déjà remplacée */ } }, 0); }); }
        if (again) { again = false; planifier(0); }
      }
      if (change) { basculer(); } else { requestAnimationFrame(function () { requestAnimationFrame(basculer); }); }
    }
    // Bascule dès que la page est lue et ses photos visibles prêtes (250 ms au plus) : on n'attend ni les vidéos ni les images du bas de page.
    back.onload = pret;
    back.srcdoc = html;
    (function guetter(n) {
      if (fait || moi !== jeton) { return; }
      var d = null;
      try { d = back.contentDocument; } catch (e) { d = null; }
      if (d && d !== avant && d.readyState !== 'loading' && d.body) {
        var img = [].slice.call(d.images, 0, 6).filter(function (i) { return !i.complete && i.loading !== 'lazy'; });
        if (!img.length || n >= 25) { pret(); return; }
        n++;
      }
      setTimeout(function () { guetter(n); }, 10);
    })(0);
  }
  function planifier(delai) { if (timer) { clearTimeout(timer); } timer = setTimeout(envoyer, delai == null ? 90 : delai); }

  function buildPreview() {
    var grid = doc.querySelector('.dash-grid'), old = grid && grid.querySelector('.preview-panel');
    if (!grid || !old) { return; }
    var url = old.querySelector('.preview-url-bar');
    pane = doc.createElement('aside'); pane.className = 'pfs-pane'; pane.setAttribute('aria-label', 'Aperçu en direct du portfolio');
    pane.innerHTML = '<div class="pfs-pane-h"><b>Aperçu en direct</b><span class="pfs-pane-s">le site tel qu’il sera publié</span>'
      + '<span class="pfs-dev" role="group" aria-label="Taille de l’écran"><button type="button" data-pfs-dev="desktop" aria-pressed="true">Ordinateur</button><button type="button" data-pfs-dev="mobile" aria-pressed="false">Téléphone</button></span>'
      + '<button type="button" class="pfs-btn pfs-full" aria-label="Ouvrir l’aperçu en grand" title="Ouvrir en grand"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg></button></div>'
      + '<div class="pfs-stage"><div class="pfs-empty" id="pfsEmpty" hidden><p>Choisissez un modèle dans le formulaire pour voir votre site ici, en direct.</p></div>'
      + '<iframe name="pfsFrame" id="pfsFrame" class="is-front" title="Aperçu du portfolio" sandbox="allow-scripts allow-same-origin allow-forms"></iframe>'
      + '<iframe name="pfsFrame2" title="Aperçu du portfolio (préparation)" aria-hidden="true" tabindex="-1" sandbox="allow-scripts allow-same-origin allow-forms"></iframe></div>';
    if (url) { url.classList.add('pfs-url'); }
    buildModels(pane);
    old.replaceWith(pane);
    frames = Array.prototype.slice.call(pane.querySelectorAll('.pfs-stage iframe')); frame = frames[0]; holder = pane.querySelector('.pfs-stage');
    pane.querySelectorAll('[data-pfs-dev]').forEach(function (b) {
      b.addEventListener('click', function () { DEVICE = b.getAttribute('data-pfs-dev'); try { localStorage.setItem('ph_pf_preview_device', DEVICE); } catch (e) { /* stockage indisponible */ } fit(); });
    });
    pane.querySelector('.pfs-full').addEventListener('click', function () {
      window.voirLePortfolio();
    });
    doc.body.classList.add('pfs-split');
    fit();
    window.addEventListener('resize', fit);
    if (window.ResizeObserver) { new ResizeObserver(fit).observe(holder); }
    // toute saisie, tout ajout / retrait d'élément, tout changement de modèle relance l'aperçu
    var form = grid.firstElementChild;
    form.addEventListener('input', function () { planifier(); });
    form.addEventListener('change', function () { planifier(0); });
    form.addEventListener('click', function (e) { if (e.target.closest('button')) { planifier(60); } });
    new MutationObserver(function () { planifier(); }).observe(form, { childList: true, subtree: true });
    var sel = doc.getElementById('selectedTemplateId');
    if (sel) { new MutationObserver(function () { planifier(0); }).observe(sel, { attributes: true, attributeFilter: ['value'] }); }
    setInterval(function () { if (slugDuModele() && (lastSent.split('|')[0] !== slugDuModele())) { planifier(0); } }, 1000);
    planifier(300);
    // une fois la page au calme : les autres modèles se préparent, sauf en économie de données
    var c = navigator.connection;
    if (!(c && (c.saveData || /2g/.test(c.effectiveType || '')))) { setTimeout(function () { if (!busy && !doc.body.classList.contains('pfs-mob')) { preparer(); } }, 4000); }
  }

  /* ───────────── 3. modèles sous l'aperçu, comme le CV (studio.toolbar.js) ───────────── */
  // Les vignettes viennent des .template-item du formulaire (même rendu, mêmes données) ; la partie « Choisir un modèle »
  // du formulaire est masquée quand l'aperçu est à côté. Un modèle de l'abonnement s'applique tout de suite (aperçu relancé) ;
  // un modèle verrouillé passe par l'ancienne action (fenêtre d'aperçu du modèle / abonnement supérieur).
  function buildModels(pane) {
    var grid = doc.getElementById('templateGrid');
    if (!grid) { return; }
    var bar = doc.createElement('div'); bar.className = 'pfs-bar';
    var btn = doc.createElement('button'); btn.type = 'button'; btn.className = 'pfs-models-btn'; btn.title = 'Modèles'; btn.setAttribute('aria-label', 'Modèles'); btn.setAttribute('aria-expanded', 'false');
    btn.innerHTML = '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg><span>Modèles</span>';
    var nom = doc.createElement('span'); nom.className = 'pfs-models-cur';
    var pop = doc.createElement('div'); pop.className = 'pfs-models'; pop.hidden = true;
    pop.innerHTML = '<div class="pfs-models-h"><b>Modèles</b><span>Touchez un modèle pour l’essayer, ou « <i class="pfs-l-ord">Aperçu</i><i class="pfs-l-tel">Voir</i> » pour le voir en grand.</span><button type="button" class="pfs-models-x" aria-label="Fermer"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg></button></div>';
    pop.querySelector('.pfs-models-x').addEventListener('click', function () { pop.hidden = true; btn.setAttribute('aria-expanded', 'false'); });
    var alerte = doc.getElementById('templateChangeAlert');
    if (alerte) { pop.appendChild(alerte); }
    var list = doc.createElement('div'); list.className = 'pfs-models-list'; list.setAttribute('role', 'listbox'); list.setAttribute('aria-label', 'Modèles de portfolio');
    pop.appendChild(list);
    if (window.PHEditeurs) { window.PHEditeurs.defiler(list); }
    function courant() {
      var sel = grid.querySelector('.template-item.selected'), d = {};
      try { d = sel ? JSON.parse(sel.dataset.tpl || '{}') : {}; } catch (e) { d = {}; }
      nom.textContent = d.name ? 'Modèle : ' + d.name : 'Aucun modèle choisi';
      // coche et étiquette « Sél. » : sur le modèle choisi seulement (mêmes éléments que la page, voir confirmTemplateChoice)
      [grid, list].forEach(function (zone) {
        zone.querySelectorAll('.template-item').forEach(function (c) {
          var on = zone === grid ? c === sel : c.dataset.for === (sel && sel.id);
          c.classList.toggle('selected', on);
          if (zone === list) { c.setAttribute('aria-selected', on ? 'true' : 'false'); }
          c.querySelectorAll('.tpl-selected-mark,.tpl-chosen-tag').forEach(function (m) { if (!on) { m.remove(); } });
          if (on) {
            var foot = c.querySelector('.tpl-item-footer');
            if (foot && !foot.querySelector('.tpl-chosen-tag')) { var tg = doc.createElement('span'); tg.className = 'tpl-chosen-tag'; tg.textContent = 'Sél.'; foot.appendChild(tg); }
            if (!c.querySelector('.tpl-selected-mark')) { var mk = doc.createElement('div'); mk.className = 'tpl-selected-mark'; mk.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>'; c.appendChild(mk); }
          }
        });
      });
    }
    grid.querySelectorAll('.template-item').forEach(function (orig) {
      var c = orig.cloneNode(true);
      c.removeAttribute('id'); c.removeAttribute('onclick'); c.dataset.for = orig.id; c.setAttribute('role', 'option'); c.tabIndex = 0;
      function choisir() {
        if (orig.classList.contains('locked')) { doc.dispatchEvent(new Event('pfs:fermer')); pop.hidden = true; btn.setAttribute('aria-expanded', 'false'); orig.click(); return; }
        var d; try { d = JSON.parse(orig.dataset.tpl || '{}'); } catch (e) { return; }
        grid.querySelectorAll('.template-item').forEach(function (t) { t.classList.remove('selected'); });
        orig.classList.add('selected');
        doc.getElementById('selectedTemplateId').value = d.id;
        if (typeof window.pfUpdateSelectedSummary === 'function') { window.pfUpdateSelectedSummary(d.name); }
        if (typeof window.applyTemplateStyles === 'function') { try { window.applyTemplateStyles(d); } catch (e) { /* aperçu interne seulement */ } }
        courant(); planifier(0);
        pop.hidden = true; btn.setAttribute('aria-expanded', 'false');   // la liste se ferme après le choix (21/12/2026)
      }
      c.addEventListener('click', choisir);
      c.addEventListener('pointerenter', function () { if (orig.classList.contains('locked')) { return; } try { preparer(JSON.parse(orig.dataset.tpl || '{}').slug); } catch (e) { /* modèle sans fiche */ } });
      // « Aperçu » : le modèle en grand, sur ordinateur ou téléphone, sans le choisir (D-095).
      var pied = c.querySelector('.tpl-item-footer');
      if (pied) {
        var oeil = doc.createElement('button'); oeil.type = 'button'; oeil.className = 'pfs-oeil'; oeil.innerHTML = '<i class="pfs-l-ord">Aperçu</i><i class="pfs-l-tel">Voir</i>';
        oeil.setAttribute('aria-label', 'Voir le modèle ' + (c.querySelector('.tpl-item-name') || {}).textContent + ' en grand');
        oeil.addEventListener('click', function (e) { e.stopPropagation(); if (typeof window.previewTemplate === 'function') { window.previewTemplate(orig); } });
        oeil.addEventListener('keydown', function (e) { e.stopPropagation(); });
        pied.appendChild(oeil);
      }
      c.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); choisir(); } });
      list.appendChild(c);
    });
    doc.addEventListener('pfs:modele', function () { courant(); planifier(0); pop.hidden = true; btn.setAttribute('aria-expanded', 'false'); });
    btn.addEventListener('click', function () { pop.hidden = !pop.hidden; btn.setAttribute('aria-expanded', pop.hidden ? 'false' : 'true'); if (!pop.hidden) { courant(); preparer(); var s = list.querySelector('.selected'); if (s) { s.scrollIntoView({ block: 'nearest', inline: 'center' }); } } });
    doc.addEventListener('click', function (e) { if (!pop.hidden && !pop.contains(e.target) && !btn.contains(e.target)) { pop.hidden = true; btn.setAttribute('aria-expanded', 'false'); } });
    doc.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !pop.hidden) { pop.hidden = true; btn.setAttribute('aria-expanded', 'false'); btn.focus(); } });
    bar.appendChild(btn); bar.appendChild(nom);
    var url = pane.querySelector('.pfs-url'); if (url) { bar.appendChild(url); }
    pane.appendChild(pop); pane.appendChild(bar);
    // la partie « Choisir un modèle » du formulaire : masquée (elle reste dans la page, l'enregistrement la lit)
    var t = grid.previousElementSibling;
    while (t && !t.classList.contains('section-block-title')) { t = t.previousElementSibling; }
    var bloc = grid.closest('.pfs-sec');
    if (bloc) {   // section regroupée (decorate) : on masque le bloc, sauf les boutons du bas (déjà masqués par la feuille de style)
      var fa = bloc.querySelector('.form-actions'); if (fa) { bloc.after(fa); }
      bloc.classList.add('pfs-off');
      var dv = bloc.previousElementSibling; if (dv && dv.classList.contains('panel-divider')) { dv.classList.add('pfs-off'); }
      t = null;
    }
    if (t) {
      var n = t.previousElementSibling; if (n && n.classList.contains('panel-divider')) { n.classList.add('pfs-off'); }
      for (var e = t; e && !e.classList.contains('form-actions'); e = e.nextElementSibling) { if (e.tagName !== 'INPUT') { e.classList.add('pfs-off'); } }
    }
    courant();
  }

  /* Même en-tête que le CV (D-149) : menu « ⋮ » et bouton principal. Ils n'appellent que les fonctions de la page. */
  function enLigne() { return typeof PF_EST_PUBLIE_JS !== 'undefined' && !!PF_EST_PUBLIE_JS && !!PF_SLUG_JS; }
  function dire(t, erreur) { if (typeof window.showToast === 'function') { window.showToast(t, erreur ? 'error' : undefined); } }
  function copierLien() {
    var u = window.location.origin + BASE + '/portfolio/' + encodeURIComponent(PF_SLUG_JS);
    if (!navigator.clipboard) { window.prompt('Lien de votre portfolio', u); return; }
    navigator.clipboard.writeText(u).then(function () { dire('Lien copié.'); }, function () { window.prompt('Lien de votre portfolio', u); });
  }
  function plus() {
    var b = doc.createElement('button'); b.type = 'button'; b.className = 'pfs-tb-btn pfs-dots pfs-plus'; b.title = 'Plus d’actions'; b.innerHTML = DOTS;
    b.setAttribute('aria-label', 'Plus d’actions'); b.setAttribute('aria-haspopup', 'menu'); b.setAttribute('aria-expanded', 'false');
    b.addEventListener('click', function (e) {
      e.stopPropagation();
      var id = typeof PORTFOLIO_ID === 'undefined' ? 0 : +PORTFOLIO_ID, l = [['Voir le portfolio', function () { window.voirLePortfolio(); }]];
      if (enLigne()) { l.push(['Copier le lien', copierLien]); }
      l.push(['Inviter quelqu’un à le modifier', function () { window.openCollabModal('portfolio', id, txt(doc.getElementById('pfTbName')) || 'Portfolio'); }, !id]);
      l.push(['Statistiques', function () { window.location.href = BASE + '/utilisateur/stats?tab=portfolios&pf=' + id; }, !id]);
      l.push(['Mes portfolios', function () { window.location.href = BASE + '/utilisateur/portfolios'; }]);
      openMenu(b, l);
    });
    return b;
  }
  /** « Publier » (puis « Partager ») : enregistre, puis la fenêtre de la page propose la suite : payer, voir, copier le lien. */
  function publier() {
    var b = doc.createElement('button'), s = doc.createElement('span'); b.type = 'button'; b.className = 'pfs-pub';
    b.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12v7a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-7"/><polyline points="16 6 12 2 8 6"/><line x1="12" y1="2" x2="12" y2="15"/></svg>';
    b.appendChild(s);
    function mot() { var t = enLigne() ? 'Partager' : 'Publier'; if (s.textContent !== t) { s.textContent = t; b.title = t + ' mon portfolio'; } }
    b.addEventListener('click', function () {
      if (enLigne() && typeof MODIF_LIMIT_REACHED !== 'undefined' && MODIF_LIMIT_REACHED) { window.showSaveModal(PF_SLUG_JS, PORTFOLIO_ID, true, false); return; }
      if (b.disabled) { return; }
      b.disabled = true;
      Promise.resolve(window.saveProfile(false)).catch(function () { /* motif déjà affiché par la page */ }).then(function () { b.disabled = false; mot(); });
    });
    mot(); setInterval(mot, 1500);      // l'enregistrement automatique peut publier (plan qui le comprend) ou non (modèle changé)
    return b;
  }

  /* Barre du haut comme le CV (21/12/2026, D-055) : Annuler / Rétablir (valeurs des champs) et bouton de langue.
     La langue ne fait que LISTER les langues pour l'instant : aucune traduction n'est lancée. */
  function outils() {
    var right = doc.querySelector('.topbar-right'), zone = doc.querySelector('.content');
    if (!right || !zone) { return; }
    var SEL = 'input:not([type=file]):not([type=hidden]):not([type=button]):not([type=submit]),textarea,select';
    var pile = [], pos = -1, restaure = false, tmr = null;
    function cliche() { return Array.prototype.map.call(zone.querySelectorAll(SEL), function (el) { return [el, (el.type === 'checkbox' || el.type === 'radio') ? el.checked : el.value]; }); }
    function pareil(a, b) { if (!a || a.length !== b.length) { return false; } for (var i = 0; i < a.length; i++) { if (a[i][0] !== b[i][0] || a[i][1] !== b[i][1]) { return false; } } return true; }
    function noter() { var s = cliche(); if (pareil(pile[pos], s)) { return; } pile = pile.slice(0, pos + 1); pile.push(s); if (pile.length > 80) { pile.shift(); } pos = pile.length - 1; etat(); }
    function appliquer(s) {
      restaure = true;
      s.forEach(function (p) {
        var el = p[0]; if (!el.isConnected) { return; }
        var cur = (el.type === 'checkbox' || el.type === 'radio') ? el.checked : el.value;
        if (cur === p[1]) { return; }
        if (el.type === 'checkbox' || el.type === 'radio') { el.checked = p[1]; } else { el.value = p[1]; }
        el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true }));
      });
      restaure = false; etat();
    }
    function bouton(cls, titre, svg) { var b = doc.createElement('button'); b.type = 'button'; b.className = 'pfs-tb-btn ' + cls; b.title = titre; b.setAttribute('aria-label', titre); b.innerHTML = svg; return b; }
    var undo = bouton('pfs-undo', 'Annuler', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 14 4 9 9 4"/><path d="M20 20v-7a4 4 0 00-4-4H4"/></svg>');
    var redo = bouton('pfs-redo', 'Rétablir', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 14 20 9 15 4"/><path d="M4 20v-7a4 4 0 014-4h12"/></svg>');
    function etat() { undo.disabled = pos <= 0; redo.disabled = pos >= pile.length - 1; }
    undo.addEventListener('click', function () { if (pos > 0) { pos--; appliquer(pile[pos]); } });
    redo.addEventListener('click', function () { if (pos < pile.length - 1) { pos++; appliquer(pile[pos]); } });
    ['input', 'change'].forEach(function (ev) { zone.addEventListener(ev, function () { if (restaure) { return; } clearTimeout(tmr); tmr = setTimeout(noter, 700); }, true); });

    // Langue : liste seulement (la traduction viendra plus tard)
    var LANGS = [['fr', 'Français'], ['en', 'English']];   // français et anglais seulement (D-133)
    var wrap = doc.createElement('div'); wrap.className = 'pfs-lang';
    var lb = bouton('pfs-lang-btn', 'Langue du portfolio', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 8l6 6"/><path d="M4 14l6-6 2-3"/><path d="M2 5h12"/><path d="M7 2h1"/><path d="M22 22l-5-10-5 10"/><path d="M14 18h6"/></svg><span>Français</span>');
    lb.setAttribute('aria-haspopup', 'listbox'); lb.setAttribute('aria-expanded', 'false');
    var menu = doc.createElement('div'); menu.className = 'pfs-lang-menu'; menu.hidden = true; menu.setAttribute('role', 'listbox'); menu.setAttribute('aria-label', 'Langues');
    menu.innerHTML = '<div class="pfs-lang-note">Traduction automatique bientôt disponible.</div>' + LANGS.map(function (l) {
      return '<div class="pfs-lang-item' + (l[0] === 'fr' ? ' is-on' : '') + '" role="option" aria-selected="' + (l[0] === 'fr') + '" aria-disabled="' + (l[0] !== 'fr') + '"><b>' + l[0].toUpperCase() + '</b><span>' + l[1] + '</span></div>';
    }).join('');
    function fermer() { menu.hidden = true; lb.setAttribute('aria-expanded', 'false'); }
    lb.addEventListener('click', function (e) { e.stopPropagation(); menu.hidden = !menu.hidden; lb.setAttribute('aria-expanded', menu.hidden ? 'false' : 'true'); });
    doc.addEventListener('click', function (e) { if (!wrap.contains(e.target)) { fermer(); } });
    doc.addEventListener('keydown', function (e) { if (e.key === 'Escape') { fermer(); } });
    wrap.appendChild(lb); wrap.appendChild(menu);

    var grp = doc.createElement('div'); grp.className = 'pfs-tb-group';
    grp.appendChild(undo); grp.appendChild(redo);
    var ancre = right.querySelector('.btn-publish') || null;
    right.insertBefore(grp, ancre); right.insertBefore(wrap, ancre);
    right.insertBefore(plus(), ancre); right.insertBefore(publier(), ancre);
    noter();
  }

  /* ───────────── 4. téléphone et tablette : écran « Aperçu » plein écran, comme le CV ───────────── */
  var ouvert = false, pousse = false;
  function panneauSections(corps) {
    corps.textContent = '';
    var blocs = [].slice.call(doc.querySelectorAll('.pf-block[data-movable="1"]'));
    blocs.forEach(function (w) {
      var t = w.querySelector('.section-block-title');
      var nom = txt(t).replace(/(Section \d+ \/ \d+|▲ Monter|▼ Descendre)/g, '').trim();
      var ligne = doc.createElement('div'); ligne.className = 'pfs-sl';
      var n = doc.createElement('span'); n.textContent = nom; ligne.appendChild(n);
      function b(label, titre, action, off) {
        var x = doc.createElement('button'); x.type = 'button'; x.textContent = label; x.setAttribute('aria-label', titre + ' : ' + nom); x.disabled = !!off;
        x.addEventListener('click', function (e) { e.stopPropagation(); action(); }); ligne.appendChild(x);
      }
      var up = w.querySelector('.pf-mv-up'), dn = w.querySelector('.pf-mv-down'), st = w.querySelector('.st-box');
      if (st) {
        b('✎', 'Renommer', function () {
          fermerApercu(); st.classList.add('open', 'pfs-open'); st.scrollIntoView({ block: 'center' });
          var i = st.querySelector('input'); if (i) { i.focus(); }
        });
      }
      function deplacer(sens) { window.pfMoveBlock(w, sens); panneauSections(corps); planifier(0); }
      b('↑', 'Monter', function () { deplacer(-1); }, !up || up.disabled);
      b('↓', 'Descendre', function () { deplacer(1); }, !dn || dn.disabled);
      corps.appendChild(ligne);
    });
    if (!blocs.length) { corps.textContent = 'Aucune section à réorganiser.'; }
  }
  function fermerPanneaux() { [].forEach.call(pane.querySelectorAll('.pfs-models,.pfs-secs'), function (x) { x.hidden = true; }); }
  function fermerApercu(depuisRetour) {
    if (!ouvert) { return; }
    ouvert = false; fermerPanneaux(); doc.body.classList.remove('pfs-mob-open');
    if (pousse && depuisRetour !== true) { pousse = false; window.history.back(); }
    pousse = false;
  }
  function ouvrirApercu() {
    if (ouvert) { return; }
    ouvert = true; doc.body.classList.add('pfs-mob-open');
    try { window.history.pushState({ pfsApercu: 1 }, ''); pousse = true; } catch (e) { pousse = false; }
    fit(); planifier(50);
  }
  function ecranMobile() {
    try { if (!localStorage.getItem('ph_pf_preview_device')) { DEVICE = 'mobile'; } } catch (e) { DEVICE = 'mobile'; }
    doc.body.classList.add('pfs-mob');
    buildPreview();
    if (!pane) { return; }
    doc.body.appendChild(pane);
    pane.setAttribute('role', 'dialog');
    var tete = doc.createElement('div'); tete.className = 'pfs-mhead';
    tete.innerHTML = '<button type="button" class="pfs-mback" aria-label="Retour au formulaire"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg></button><b>Aperçu</b>';
    pane.insertBefore(tete, pane.firstChild);
    tete.querySelector('.pfs-mback').addEventListener('click', function () { fermerApercu(); });
    var secs = doc.createElement('div'); secs.className = 'pfs-secs'; secs.hidden = true;
    secs.innerHTML = '<b>Sections du portfolio</b><div></div>';
    pane.appendChild(secs);
    var bar = pane.querySelector('.pfs-bar'), bs = doc.createElement('button');
    bs.type = 'button'; bs.className = 'pfs-models-btn'; bs.title = 'Sections'; bs.setAttribute('aria-label', 'Sections'); bs.innerHTML = '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="3" y="4" width="18" height="6" rx="1"/><path d="M4 15h16M4 20h16"/></svg><span>Sections</span>';
    if (bar) {
      var modeles = bar.querySelector('.pfs-models-btn');
      bar.insertBefore(bs, modeles ? modeles.nextSibling : null);
      if (modeles) { modeles.addEventListener('click', function () { secs.hidden = true; }); }
    }
    bs.addEventListener('click', function (e) {
      e.stopPropagation();
      var voirSecs = secs.hidden; fermerPanneaux(); secs.hidden = !voirSecs;
      if (voirSecs) { panneauSections(secs.lastChild); }
    });

    var dock = doc.createElement('div'); dock.className = 'pfs-dock';
    dock.innerHTML = '<div class="pfs-bar"><button type="button" class="pfs-models-btn">Modèles</button><button type="button" class="pfs-view-btn">Voir le portfolio</button></div>';
    doc.body.appendChild(dock);
    dock.querySelector('.pfs-view-btn').addEventListener('click', ouvrirApercu);
    dock.querySelector('.pfs-models-btn').addEventListener('click', function (e) {
      e.stopPropagation(); ouvrirApercu();
      var m = pane.querySelector('.pfs-bar .pfs-models-btn'); if (m) { m.click(); }
    });
    window.addEventListener('popstate', function () { fermerApercu(true); });
    doc.addEventListener('keydown', function (e) { if (e.key === 'Escape') { fermerApercu(); } });
    doc.addEventListener('pfs:fermer', function () { fermerApercu(); });
  }

  ready(function () {
    try { outils(); } catch (e) { if (window.console) { console.warn('barre du haut :', e); } }
    // nom du portfolio au centre de la barre du haut, mis à jour pendant la saisie (comme le nom du CV)
    var nomTb = doc.getElementById('pfTbName');
    if (nomTb) {
      var majNom = function () { var p = (doc.getElementById('inp-firstname') || {}).value || '', n = (doc.getElementById('inp-lastname') || {}).value || ''; nomTb.textContent = (p + ' ' + n).trim() || 'Portfolio sans titre'; };
      ['inp-firstname', 'inp-lastname'].forEach(function (id) { var el = doc.getElementById(id); if (el) { el.addEventListener('input', majNom); } });
    }
    try { decorate(); } catch (e) { if (window.console) { console.warn('menus des sections :', e); } }
    if (window.matchMedia && window.matchMedia('(min-width:1100px)').matches) {
      try { buildPreview(); if (pane) {} } catch (e) { if (window.console) { console.warn('aperçu en direct :', e); } }
    } else {
      try { ecranMobile(); } catch (e) { if (window.console) { console.warn('écran mobile :', e); } }
    }
    try { ombres(); } catch (e) { /* décoratif */ }
    doc.body.classList.add('pfs-ready');
  });
})();
