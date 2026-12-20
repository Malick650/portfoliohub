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
 *    Envoi au plus toutes les 1,5 s et seulement si la saisie a changé (la route est limitée à 60 demandes / minute).
 *    Sur un écran étroit (< 1100 px), pas d'aperçu à côté : le bouton « Prévisualiser » reste.
 */
(function () {
  'use strict';
  var doc = document, BASE = ((window.PH_PFS || {}).base || '');   // BASE_PATH de la page est une constante (pas sur window)
  if (!doc.body.classList.contains('pf-editor-mode')) { return; }

  function ready(fn) { if (doc.readyState === 'complete') { setTimeout(fn, 0); } else { window.addEventListener('load', function () { setTimeout(fn, 0); }); } }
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
              stBox.classList.add('open', 'pfs-open');
              var inp = stBox.querySelector('input'); if (inp) { inp.focus(); inp.select(); }
              try { stBox.scrollIntoView({ behavior: 'smooth', block: 'center' }); } catch (x) { /* ancien navigateur */ }
            }]);
          }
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
    var col = doc.body.classList.contains('pfs-split') ? doc.querySelector('.dash-grid>:first-child') : null;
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
    frame.style.width = W + 'px';
    frame.style.height = Math.ceil((holder.clientHeight - (DEVICE === 'mobile' ? 24 : 0)) / k) + 'px';
    frame.style.left = DEVICE === 'mobile' ? Math.max(0, (holder.clientWidth - W * k) / 2) + 'px' : '0';
    frame.style.top = DEVICE === 'mobile' ? '12px' : '0';
    frame.style.transform = 'scale(' + k + ')';
    holder.classList.toggle('is-mobile', DEVICE === 'mobile');
    if (pane) { pane.querySelectorAll('[data-pfs-dev]').forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-pfs-dev') === DEVICE ? 'true' : 'false'); }); }
  }
  function envoyer() {
    timer = null;
    if (!frame || typeof window.collectLivePreviewData !== 'function') { return; }
    var slug = slugDuModele(), vide = doc.getElementById('pfsEmpty');
    if (!slug) { if (vide) { vide.hidden = false; } frame.hidden = true; return; }
    if (vide) { vide.hidden = true; } frame.hidden = false;
    var data; try { data = window.collectLivePreviewData(); } catch (e) { return; }
    var json = JSON.stringify(data), cle = slug + '|' + json;
    if (cle === lastSent) { return; }
    if (busy) { again = true; return; }
    busy = true; lastSent = cle;
    var f = doc.getElementById('pfsForm');
    if (f) { f.remove(); }
    f = doc.createElement('form'); f.id = 'pfsForm'; f.method = 'POST'; f.target = 'pfsFrame'; f.hidden = true;
    f.action = BASE + '/template/' + encodeURIComponent(slug) + '/live';
    var a = doc.createElement('input'); a.type = 'hidden'; a.name = 'form_data'; a.value = json; f.appendChild(a);
    var t = doc.createElement('input'); t.type = 'hidden'; t.name = '_token'; t.value = (doc.querySelector('meta[name=csrf-token]') || {}).content || ''; f.appendChild(t);
    doc.body.appendChild(f);
    holder.classList.add('is-loading');
    f.submit();
  }
  function planifier(delai) { if (timer) { clearTimeout(timer); } timer = setTimeout(envoyer, delai == null ? 1500 : delai); }

  function buildPreview() {
    var grid = doc.querySelector('.dash-grid'), old = grid && grid.querySelector('.preview-panel');
    if (!grid || !old) { return; }
    var url = old.querySelector('.preview-url-bar');
    pane = doc.createElement('aside'); pane.className = 'pfs-pane'; pane.setAttribute('aria-label', 'Aperçu en direct du portfolio');
    pane.innerHTML = '<div class="pfs-pane-h"><b>Aperçu en direct</b><span class="pfs-pane-s">le site tel qu’il sera publié</span>'
      + '<span class="pfs-dev" role="group" aria-label="Taille de l’écran"><button type="button" data-pfs-dev="desktop" aria-pressed="true">Ordinateur</button><button type="button" data-pfs-dev="mobile" aria-pressed="false">Téléphone</button></span>'
      + '<button type="button" class="pfs-btn pfs-full" aria-label="Ouvrir l’aperçu en grand" title="Ouvrir en grand"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg></button></div>'
      + '<div class="pfs-stage"><div class="pfs-empty" id="pfsEmpty" hidden><p>Choisissez un modèle dans le formulaire pour voir votre site ici, en direct.</p></div>'
      + '<iframe name="pfsFrame" id="pfsFrame" title="Aperçu du portfolio" sandbox="allow-scripts allow-same-origin allow-forms"></iframe></div>';
    if (url) { url.classList.add('pfs-url'); }
    buildModels(pane);
    old.replaceWith(pane);
    frame = pane.querySelector('iframe'); holder = pane.querySelector('.pfs-stage');
    frame.addEventListener('load', function () {
      busy = false; holder.classList.remove('is-loading');
      try { var d = frame.contentDocument; if (d) { d.querySelectorAll('a[href]').forEach(function (a) { a.setAttribute('target', '_blank'); a.setAttribute('rel', 'noopener'); }); } } catch (e) { /* autre origine */ }
      if (again) { again = false; planifier(300); }
    });
    pane.querySelectorAll('[data-pfs-dev]').forEach(function (b) {
      b.addEventListener('click', function () { DEVICE = b.getAttribute('data-pfs-dev'); try { localStorage.setItem('ph_pf_preview_device', DEVICE); } catch (e) { /* stockage indisponible */ } fit(); });
    });
    pane.querySelector('.pfs-full').addEventListener('click', function () {
      var b = doc.getElementById('btnPreviewTop') || doc.querySelector('.btn-preview-page');
      if (b) { b.click(); }
    });
    doc.body.classList.add('pfs-split');
    fit();
    window.addEventListener('resize', fit);
    if (window.ResizeObserver) { new ResizeObserver(fit).observe(holder); }
    // toute saisie, tout ajout / retrait d'élément, tout changement de modèle relance l'aperçu
    var form = grid.firstElementChild;
    form.addEventListener('input', function () { planifier(); });
    form.addEventListener('change', function () { planifier(600); });
    form.addEventListener('click', function (e) { if (e.target.closest('button')) { planifier(800); } });
    new MutationObserver(function () { planifier(); }).observe(form, { childList: true, subtree: true });
    var sel = doc.getElementById('selectedTemplateId');
    if (sel) { new MutationObserver(function () { planifier(200); }).observe(sel, { attributes: true, attributeFilter: ['value'] }); }
    setInterval(function () { if (slugDuModele() && (lastSent.split('|')[0] !== slugDuModele())) { planifier(200); } }, 1500);
    planifier(300);
  }

  /* ───────────── 3. modèles sous l'aperçu, comme le CV (studio.toolbar.js) ───────────── */
  // Les vignettes viennent des .template-item du formulaire (même rendu, mêmes données) ; la partie « Choisir un modèle »
  // du formulaire est masquée quand l'aperçu est à côté. Un modèle de l'abonnement s'applique tout de suite (aperçu relancé) ;
  // un modèle verrouillé passe par l'ancienne action (fenêtre d'aperçu du modèle / abonnement supérieur).
  function buildModels(pane) {
    var grid = doc.getElementById('templateGrid');
    if (!grid) { return; }
    var bar = doc.createElement('div'); bar.className = 'pfs-bar';
    var btn = doc.createElement('button'); btn.type = 'button'; btn.className = 'pfs-models-btn'; btn.setAttribute('aria-expanded', 'false');
    btn.innerHTML = '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg><span>Modèles</span>';
    var nom = doc.createElement('span'); nom.className = 'pfs-models-cur';
    var pop = doc.createElement('div'); pop.className = 'pfs-models'; pop.hidden = true;
    pop.innerHTML = '<div class="pfs-models-h"><b>Modèles</b><span>Choisissez un modèle : l’aperçu change tout de suite.</span></div>';
    var alerte = doc.getElementById('templateChangeAlert');
    if (alerte) { pop.appendChild(alerte); }
    var list = doc.createElement('div'); list.className = 'pfs-models-list'; list.setAttribute('role', 'listbox'); list.setAttribute('aria-label', 'Modèles de portfolio');
    pop.appendChild(list);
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
        if (orig.classList.contains('locked')) { pop.hidden = true; btn.setAttribute('aria-expanded', 'false'); orig.click(); return; }
        var d; try { d = JSON.parse(orig.dataset.tpl || '{}'); } catch (e) { return; }
        grid.querySelectorAll('.template-item').forEach(function (t) { t.classList.remove('selected'); });
        orig.classList.add('selected');
        doc.getElementById('selectedTemplateId').value = d.id;
        if (typeof window.pfUpdateSelectedSummary === 'function') { window.pfUpdateSelectedSummary(d.name); }
        if (typeof window.applyTemplateStyles === 'function') { try { window.applyTemplateStyles(d); } catch (e) { /* aperçu interne seulement */ } }
        courant(); planifier(100);
      }
      c.addEventListener('click', choisir);
      c.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); choisir(); } });
      list.appendChild(c);
    });
    btn.addEventListener('click', function () { pop.hidden = !pop.hidden; btn.setAttribute('aria-expanded', pop.hidden ? 'false' : 'true'); if (!pop.hidden) { courant(); var s = list.querySelector('.selected'); if (s) { s.scrollIntoView({ block: 'nearest', inline: 'center' }); } } });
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

  ready(function () {
    // nom du portfolio au centre de la barre du haut, mis à jour pendant la saisie (comme le nom du CV)
    var nomTb = doc.getElementById('pfTbName');
    if (nomTb) {
      var majNom = function () { var p = (doc.getElementById('inp-firstname') || {}).value || '', n = (doc.getElementById('inp-lastname') || {}).value || ''; nomTb.textContent = (p + ' ' + n).trim() || 'Portfolio sans titre'; };
      ['inp-firstname', 'inp-lastname'].forEach(function (id) { var el = doc.getElementById(id); if (el) { el.addEventListener('input', majNom); } });
    }
    try { decorate(); } catch (e) { if (window.console) { console.warn('menus des sections :', e); } }
    if (window.matchMedia && window.matchMedia('(min-width:1100px)').matches) {
      try { buildPreview(); } catch (e) { if (window.console) { console.warn('aperçu en direct :', e); } }
    }
    try { ombres(); } catch (e) { /* décoratif */ }
  });
})();
