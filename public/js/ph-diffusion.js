/* Aperçu en direct et modèles de messages. L'envoi existant n'est pas modifié. */
(function () {
  'use strict';
  var title = document.getElementById('msgTitle'), body = document.getElementById('msgBody');
  if (!title || !body) { return; }
  var card = title.closest('.card'), grid = document.createElement('div');
  grid.className = 'df-grid';
  card.parentNode.insertBefore(grid, card);
  grid.appendChild(card);
  var prev = document.createElement('aside');
  prev.className = 'df-prev';
  prev.innerHTML = '<h3>Aperçu du message</h3><div class="df-mail"><header></header><img alt="" hidden><p></p></div><p class="df-to"></p><p class="df-ex"></p>';
  grid.appendChild(prev);
  var models = {
    'Nouveauté': ['Nouveauté sur votre espace', 'Bonjour {prénom},\n\nUne nouvelle fonctionnalité est disponible : [à préciser].\n\nConnectez-vous pour la découvrir.\n\nÀ bientôt.'],
    'Maintenance': ['Maintenance programmée', 'Bonjour {prénom},\n\nLe site sera indisponible le [date] de [heure] à [heure].\n\nMerci pour votre compréhension.'],
    'Offre': ['Une offre pour vous', 'Bonjour {prénom},\n\nProfitez de [offre] jusqu’au [date].\n\nÀ bientôt.']
  };
  var chips = document.createElement('div'), note = document.createElement('p'), last = ['', ''];
  chips.className = 'df-chips'; note.className = 'df-note';
  Object.keys(models).forEach(function (name) {
    var b = document.createElement('button');
    b.type = 'button'; b.textContent = name;
    b.addEventListener('click', function () {
      var free = (!title.value || title.value === last[0]) && (!body.value || body.value === last[1]);
      note.textContent = free ? '' : 'Videz le titre et le message pour utiliser un modèle.';
      if (free) { last = models[name]; title.value = last[0]; body.value = last[1]; draw(); }
    });
    chips.appendChild(b);
  });
  var first = title.closest('.form-group');
  first.parentNode.insertBefore(chips, first);
  first.parentNode.insertBefore(note, first);
  /* Nom de chaque personne (D-184) : un bouton place le repère à l'endroit du curseur, l'aperçu montre le résultat. */
  var champ = body, place = {}, noms = document.createElement('div');
  noms.className = 'df-noms';
  noms.innerHTML = '<span>Ajouter pour chaque personne :</span>';
  [title, body].forEach(function (c) {
    ['focus', 'keyup', 'click', 'input'].forEach(function (e) { c.addEventListener(e, function () { champ = c; place[c.id] = [c.selectionStart, c.selectionEnd]; }); });
  });
  [['Prénom', '{prénom}'], ['Nom', '{nom}'], ['Nom complet', '{nom complet}']].forEach(function (x) {
    var b = document.createElement('button');
    b.type = 'button'; b.textContent = x[0];
    b.addEventListener('click', function () {
      var v = champ.value, p = place[champ.id] || [v.length, v.length], avant = v.slice(0, p[0]), m = (avant && !/\s$/.test(avant) ? ' ' : '') + x[1];
      champ.value = avant + m + v.slice(p[1]);
      champ.focus(); champ.setSelectionRange(avant.length + m.length, avant.length + m.length);
      champ.dispatchEvent(new Event('input', { bubbles: true }));
    });
    noms.appendChild(b);
  });
  body.parentNode.insertBefore(noms, body);
  function beau(m) { return m === m.toUpperCase() || m === m.toLowerCase() ? m.toLowerCase().replace(/(^|[-'’])(\S)/g, function (t) { return t.toUpperCase(); }) : m; }
  function pour(t, nom) {
    var l = nom.trim().split(/\s+/).map(beau);
    if (!/^[^\s\d.@_<>{}]+\.?$/.test(l[0])) { l = []; }
    var v = { prenom: l[0] || '', nom: l.slice(1).join(' ') || l[0] || '', 'nom complet': l.join(' ') };
    return t.replace(/([ \t\u00a0]*)\{\s*(pr[ée]nom|nom(?:\s+complet)?)\s*\}/gi, function (_, e, c) { c = v[c.toLowerCase().replace('é', 'e').replace(/\s+/g, ' ')]; return c ? e + c : ''; });
  }
  function exemple() {
    var c = document.getElementById('btnAll').classList.contains('active') ? null : document.querySelector('#userList input:checked'), n = c && c.closest('.user-item').querySelector('.ui-name');
    return n ? n.textContent.trim().replace(/^—$/, '') : 'Awa Koffi';
  }
  function set(node, text) { if (node.textContent !== text) { node.textContent = text; } }
  function draw() {
    var qui = exemple(), perso = /\{\s*(pr[ée]nom|nom)/i.test(title.value + body.value);
    set(prev.querySelector('header'), pour(title.value, qui) || 'Titre du message');
    set(prev.querySelector('.df-mail p'), pour(body.value, qui) || 'Le contenu apparaîtra ici pendant la saisie.');
    var src = document.getElementById('imgPreviewEl'), img = prev.querySelector('img');
    var has = !!(src && src.getAttribute('src'));
    img.hidden = !has;
    if (has && img.getAttribute('src') !== src.getAttribute('src')) { img.src = src.getAttribute('src'); }
    var all = document.getElementById('btnAll').classList.contains('active');
    var n = document.querySelectorAll('#userList input:checked').length;
    set(prev.querySelector('.df-to'), all ? 'Destinataires : ' + document.getElementById('btnAll').textContent.trim() : 'Destinataires sélectionnés : ' + n);
    set(prev.querySelector('.df-ex'), perso ? 'Exemple pour ' + (qui || 'une personne sans nom') + '. Chacun reçoit le message avec son propre nom.' : '');
  }
  ['input', 'change', 'click'].forEach(function (e) { document.addEventListener(e, function () { setTimeout(draw, 0); }); });
  var src = document.getElementById('imgPreviewEl');
  if (src) { new MutationObserver(draw).observe(src, { attributes: true }); }
  draw();
})();

/* Onglets « Nouveau message / Historique » et recherche dans l'historique. */
(function () {
  'use strict';
  var grid = document.querySelector('.df-grid'), hist = document.getElementById('bcHistory');
  if (!grid || !hist) { return; }
  var tabs = document.createElement('div');
  tabs.className = 'df-tabs'; tabs.setAttribute('role', 'tablist');
  var panes = [grid, hist], buttons = ['Nouveau message', 'Historique (' + hist.querySelectorAll('.broadcast-item').length + ')'].map(function (label, i) {
    var b = document.createElement('button');
    b.type = 'button'; b.textContent = label; b.setAttribute('role', 'tab');
    b.addEventListener('click', function () { show(i); });
    tabs.appendChild(b);
    return b;
  });
  function show(i) {
    panes.forEach(function (p, k) { p.classList.toggle('df-off', k !== i); buttons[k].setAttribute('aria-selected', String(k === i)); });
    try { sessionStorage.setItem('df-tab', i); } catch (e) {}
  }
  grid.parentNode.insertBefore(tabs, grid);
  var saved = 0;
  try { saved = sessionStorage.getItem('df-tab') === '1' ? 1 : 0; } catch (e) {}
  show(saved);
  var list = document.getElementById('broadcastList');
  if (list) {
    var search = document.createElement('input');
    search.type = 'search'; search.className = 'df-search'; search.placeholder = 'Rechercher une diffusion…';
    search.addEventListener('input', function () {
      var q = search.value.toLowerCase();
      list.querySelectorAll('.broadcast-item').forEach(function (item) {
        item.classList.toggle('df-off', item.textContent.toLowerCase().indexOf(q) === -1);
      });
    });
    list.parentNode.insertBefore(search, list);
  }
})();
