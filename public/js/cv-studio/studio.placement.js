/**
 * CV STUDIO — module « placement » : fenêtre « Emplacement de la section » (menu ⋮ › Options de mise en page › Emplacement…)
 * ──────────────────────────────────────────────────────────────────────────────────────────────────────────
 * Permet de choisir EXACTEMENT où une section s'affiche : la COLONNE (principale / barre latérale, quand le modèle en a deux)
 * et la POSITION dans cette colonne (« Tout en haut », « Après … », « Tout en bas »). Au-delà de l'interrupteur « Section dans la
 * barre latérale » (qui ne change que de colonne) et des flèches ▲▼ du panneau des sections (qui décalent d'un cran).
 *
 * Données (studio.secopts.js) : opts[clé].side  = la colonne ;   place[clé] = clé de la section qui PRÉCÈDE ('' = tout en haut).
 * Le serveur applique le tout (cvSectionsOfColumn → cvApplyPlacement) : une ancre absente de la colonne place la section en fin
 * de colonne, jamais d'erreur. Ce module ne fait que PRÉSENTER le résultat : columnLists() reproduit l'algorithme du serveur
 * (colonne d'origine + sections déplacées ici + sections ajoutées, puis emplacements) pour proposer les bonnes ancres ; l'aperçu
 * en direct reste la référence (il est rafraîchi à chaque choix).
 *
 * API (Studio.placement)
 *   available(clé)  → vrai si la section a un choix d'emplacement (modèle connu, ≥ 2 positions ou 2 colonnes)
 *   open(clé)       → ouvre la fenêtre
 *   model(clé)      → { key, title, canSide, cols:[{id,label,items:[{key,title}]}], current:{col, after} } ou null  (pur : sert aux tests)
 *   apply(clé, colonne, après)  → applique (colonne = identifiant de colonne ; après = clé ou '')
 */
PHCvStudio.define('placement', function (Studio) {
  'use strict';
  var U = Studio.util;
  var MAIN = ['main', 'right'], SIDE = ['side', 'left'];

  function SO() { return Studio.secopts; }
  function first(list, cols) { for (var i = 0; i < list.length; i++) { if (cols.indexOf(list[i]) >= 0) { return list[i]; } } return null; }

  /** Titre actuellement affiché pour une section (titre renommé, sinon titre du modèle, sinon libellé du catalogue). */
  function titleOf(key) {
    var api = window.cvsApi, i = api && api.info ? api.info(key) : null;
    if (i && i.title) { return i.title; }
    var ex = SO().extra(key);
    if (ex && ex.title) { return ex.title; }
    return SO().label(key) || key;
  }

  /** Clés natives du modèle dans l'ordre courant (panneau des sections de la vue), sinon ordre d'origine du modèle. */
  function nativeOrder(lay) {
    var api = window.cvsApi, o = api && typeof api.order === 'function' ? api.order() : null;
    var keys = lay.map(function (d) { return d.key; });
    if (!Array.isArray(o)) { return keys; }
    return o.filter(function (k) { return keys.indexOf(k) >= 0; }).concat(keys.filter(function (k) { return o.indexOf(k) < 0; }));
  }

  /** Équivalent JS de cvApplyPlacement() (app/Support/Legacy/cv_custom.php). */
  function applyPlacement(order, place) {
    var slot = function (list, k) { return list.indexOf(k) >= 0 ? k : (list.indexOf('mv:' + k) >= 0 ? 'mv:' + k : null); };
    Object.keys(place || {}).forEach(function (key) {
      var after = place[key], mine = slot(order, key);
      if (mine === null) { return; }
      order = order.filter(function (k) { return k !== mine; });
      if (after === '') { order.unshift(mine); return; }
      var anchor = slot(order, after);
      if (anchor === null) { order.push(mine); return; }
      order.splice(order.indexOf(anchor) + 1, 0, mine);
    });
    return order;
  }

  /**
   * Sections affichées dans chaque colonne, dans l'ordre. null si le modèle n'est pas connu.
   * @param {string=} without  clé à laisser de côté (pour proposer les positions des AUTRES sections)
   * @returns {{main:?string, side:?string, lists:Object<string,string[]>, eff:function(string):string}|null}
   */
  function columnLists(without) {
    var info = SO().layoutInfo(), lay = info.layout;
    if (!lay || !lay.length) { return null; }
    var mainCol = first(MAIN, info.cols), sideCol = first(SIDE, info.cols);
    var eff = function (k) {
      var nat = SO().nativeColOf(k);
      if (nat === null) { return SO().isSide(k) ? (sideCol || mainCol) : (mainCol || sideCol); }       // section ajoutée
      if (MAIN.indexOf(nat) >= 0 && sideCol && SO().isSide(k)) { return sideCol; }
      if (SIDE.indexOf(nat) >= 0 && mainCol && !SO().isSide(k)) { return mainCol; }
      if (MAIN.indexOf(nat) < 0 && SIDE.indexOf(nat) < 0) {            // bandeau en pleine largeur : déplaçable des deux côtés
        var c = SO().sideChoice(k);
        return (c === true && sideCol) || (c === false && mainCol) || nat;
      }
      return nat;
    };
    var lists = {};
    [mainCol, sideCol].forEach(function (c) { if (c) { lists[c] = []; } });
    nativeOrder(lay).forEach(function (k) { var c = SO().nativeColOf(k); if (lists[c]) { lists[c].push(k); } });
    lay.forEach(function (d) {                                       // sections natives déplacées dans une autre colonne
      var c = eff(d.key);
      if (c !== d.col && lists[c]) { lists[c].push('mv:' + d.key); }
    });
    var added = SO().added(), foot = [];
    added.forEach(function (k) {                                      // sections ajoutées : « Bas de page » toujours en dernier
      var c = eff(k);
      if (!lists[c]) { return; }
      if (k === 'pied') { foot.push([c, k]); } else { lists[c].push(k); }
    });
    foot.forEach(function (f) { lists[f[0]].push(f[1]); });

    var place = SO().toConfig().place || {};
    var out = {};
    Object.keys(lists).forEach(function (c) {
      out[c] = applyPlacement(lists[c], place).filter(function (e) {
        var k = e.indexOf('mv:') === 0 ? e.slice(3) : e;
        return k !== without && (e.indexOf('mv:') === 0 || eff(k) === c);        // une section native déplacée ailleurs ne compte plus ici
      }).map(function (e) { return e.indexOf('mv:') === 0 ? e.slice(3) : e; });
    });
    return { main: mainCol, side: sideCol, lists: out, eff: eff };
  }

  function colLabel(id, both) {
    if (!both) { return 'Colonne principale'; }
    return SIDE.indexOf(id) >= 0 ? 'Barre latérale' : 'Colonne principale';
  }

  function model(key) {
    if (!SO() || !SO().known(key) || key === 'identite') { return null; }
    var cl = columnLists();
    if (!cl) { return null; }
    var cur = cl.eff(key), list = cl.lists[cur];
    var both = !!(cl.main && cl.side), canSide = both && SO().canSide(key), nat = SO().nativeColOf(key);
    var band = nat !== null && MAIN.indexOf(nat) < 0 && SIDE.indexOf(nat) < 0;
    if (!list) { if (!band || !canSide) { return null; } list = [key]; }
    var others = columnLists(key);
    var cols = [];
    [cl.main, cl.side].forEach(function (c) {
      if (!c || (!canSide && c !== cur)) { return; }
      cols.push({ id: c, label: colLabel(c, both), items: (others.lists[c] || []).map(function (k) { return { key: k, title: titleOf(k) }; }) });
    });
    if (band && canSide) { cols.unshift({ id: nat, label: 'Pleine largeur', items: [] }); }      // place d'origine de la section
    var i = list.indexOf(key);
    return { key: key, title: titleOf(key), canSide: canSide, cols: cols, current: { col: cur, after: i > 0 ? list[i - 1] : '' } };
  }

  function available(key) {
    var m = model(key);
    return !!m && (m.canSide || m.cols.some(function (c) { return c.items.length > 0; }));
  }

  /** Applique colonne + position. Ne laisse dans la configuration que ce qui s'écarte de l'ordre naturel du modèle. */
  function apply(key, col, after) {
    var cl = columnLists();
    if (!cl || !SO().known(key)) { return false; }
    if (col === cl.side || col === cl.main) {
      if (SO().canSide(key) && cl.eff(key) !== col) { SO().set(key, { side: col === cl.side }); }
    }
    else if (col === SO().nativeColOf(key)) { SO().set(key, { side: null }); }
    SO().setPlace(key, null, true);
    var nat = columnLists(), list = nat && nat.lists[nat.eff(key)] || [], i = list.indexOf(key);
    var natural = i > 0 ? list[i - 1] : '';
    if (natural === after) { SO().setPlace(key, null); } else { SO().setPlace(key, after); }
    return true;
  }

  /* ─────────────────────────────────────────── fenêtre ─────────────────────────────────────────── */
  var open_ = null;

  function open(key) {
    var m = model(key);
    if (!m || !Studio.dialog) { return; }
    if (open_) { open_.close(); }
    var d = Studio.dialog.open({ title: 'Emplacement de la section', label: 'Emplacement de la section', cls: 'cvfr-dlg cvpl-dlg', onClose: function () { open_ = null; } });
    open_ = d;
    var chosenCol = m.current.col, chosenAfter = m.current.after;

    d.body.appendChild(U.el('p', { class: 'cvpl-sub', text: U.tr('Section « {0} »', [m.title]) }));
    var segHost = U.el('div', { class: 'cvpl-seg-host' });
    var listHost = U.el('div', { class: 'cvpl-list', role: 'radiogroup', 'aria-label': 'Position' });
    if (m.cols.length > 1) {
      d.body.appendChild(U.el('div', { class: 'cvpl-lbl', text: 'Colonne' }));
      d.body.appendChild(segHost);
    }
    d.body.appendChild(U.el('div', { class: 'cvpl-lbl', text: 'Position' }));
    d.body.appendChild(listHost);

    function colById(id) { for (var i = 0; i < m.cols.length; i++) { if (m.cols[i].id === id) { return m.cols[i]; } } return m.cols[0]; }

    function renderCols() {
      segHost.textContent = '';
      var seg = U.el('div', { class: 'cvd-seg', role: 'group', 'aria-label': 'Colonne' });
      m.cols.forEach(function (c) {
        var b = U.el('button', { type: 'button', class: 'cvd-seg-btn' + (c.id === chosenCol ? ' is-on' : ''), 'aria-pressed': c.id === chosenCol ? 'true' : 'false', text: c.label });
        b.addEventListener('click', function () {
          if (c.id === chosenCol) { return; }
          chosenCol = c.id;
          // Autre colonne : par défaut « tout en bas » ; retour à la colonne d'origine : la position actuelle.
          var items = colById(c.id).items;
          chosenAfter = c.id === m.current.col ? m.current.after : (items.length ? items[items.length - 1].key : '');
          renderCols(); renderList();
        });
        seg.appendChild(b);
      });
      segHost.appendChild(seg);
    }

    function renderList() {
      listHost.textContent = '';
      var items = colById(chosenCol).items;
      var opts = [{ after: '', label: 'Tout en haut' }];
      items.forEach(function (it, i) {
        opts.push(i === items.length - 1 ? { after: it.key, label: 'Tout en bas', hint: U.tr('après « {0} »', [it.title]) } : { after: it.key, label: U.tr('Après « {0} »', [it.title]) });
      });
      if (!items.length) { opts[0].label = 'Seule section de cette colonne'; }
      opts.forEach(function (o, i) {
        var id = 'cvpl-o' + i;
        var inp = U.el('input', { type: 'radio', name: 'cvpl-pos', id: id, value: o.after });
        inp.checked = o.after === chosenAfter;
        inp.addEventListener('change', function () { chosenAfter = o.after; });
        var row = U.el('label', { class: 'cvpl-opt', for: id }, [inp, U.el('span', { class: 'cvpl-dot', 'aria-hidden': 'true' }), U.el('span', { class: 'cvpl-t', text: o.label })]);
        if (o.hint) { row.appendChild(U.el('span', { class: 'cvpl-hint', text: o.hint })); }
        listHost.appendChild(row);
      });
      var on = listHost.querySelector('input:checked');
      if (!on) { var f = listHost.querySelector('input'); if (f) { f.checked = true; chosenAfter = f.value; } }
    }

    renderCols(); renderList();

    var cancel = U.el('button', { type: 'button', class: 'cvai-btn' }, [U.el('span', { text: 'Annuler' })]);
    var ok = U.el('button', { type: 'button', class: 'cvai-btn cvai-primary' }, [U.el('span', { text: 'Appliquer' })]);
    cancel.addEventListener('click', d.close);
    ok.addEventListener('click', function () { apply(key, chosenCol, chosenAfter); d.close(); });
    d.actions.appendChild(cancel); d.actions.appendChild(ok);
    setTimeout(function () { var c = listHost.querySelector('input:checked') || ok; c.focus(); }, 30);
  }

  return { available: available, open: open, model: model, apply: apply, _columnLists: columnLists, _applyPlacement: applyPlacement };
});
