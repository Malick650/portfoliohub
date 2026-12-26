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
  prev.innerHTML = '<h3>Aperçu du message</h3><div class="df-mail"><header></header><img alt="" hidden><p></p></div><p class="df-to"></p>';
  grid.appendChild(prev);
  var models = {
    'Nouveauté': ['Nouveauté sur votre espace', 'Bonjour,\n\nUne nouvelle fonctionnalité est disponible : [à préciser].\n\nConnectez-vous pour la découvrir.\n\nÀ bientôt.'],
    'Maintenance': ['Maintenance programmée', 'Bonjour,\n\nLe site sera indisponible le [date] de [heure] à [heure].\n\nMerci pour votre compréhension.'],
    'Offre': ['Une offre pour vous', 'Bonjour,\n\nProfitez de [offre] jusqu’au [date].\n\nÀ bientôt.']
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
  function set(node, text) { if (node.textContent !== text) { node.textContent = text; } }
  function draw() {
    set(prev.querySelector('header'), title.value || 'Titre du message');
    set(prev.querySelector('.df-mail p'), body.value || 'Le contenu apparaîtra ici pendant la saisie.');
    var src = document.getElementById('imgPreviewEl'), img = prev.querySelector('img');
    var has = !!(src && src.getAttribute('src'));
    img.hidden = !has;
    if (has && img.getAttribute('src') !== src.getAttribute('src')) { img.src = src.getAttribute('src'); }
    var all = document.getElementById('btnAll').classList.contains('active');
    var n = document.querySelectorAll('#userList input:checked').length;
    set(prev.querySelector('.df-to'), all ? 'Destinataires : ' + document.getElementById('btnAll').textContent.trim() : 'Destinataires sélectionnés : ' + n);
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
