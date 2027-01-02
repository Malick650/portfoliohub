/* Statistiques de l'utilisateur (D-096) : dessine la page avec les chiffres du serveur, puis les relit toutes les 20 secondes, sans rechargement. */
(function () {
  'use strict';
  var st = document.getElementById('st'), src = document.getElementById('stData'); if (!st || !src) { return; }
  var d = JSON.parse(src.textContent), B = st.dataset.base || '', ouvert = false, demande = 0, echecs = 0, montre = -1, cherche = '', defile = 0;
  var NF = new Intl.NumberFormat('fr-FR'), n = function (x) { return NF.format(x).replace(/\u202f/g, '\u00a0'); };
  var mois = new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'short' }), jour = function (s) { return mois.format(new Date(s + 'T12:00:00')); };
  var pl = function (x, m) { return n(x) + ' ' + m + (x > 1 ? 's' : ''); };
  function el(t, c, txt) { var e = document.createElement(t); if (c) { e.className = c; } if (txt != null) { e.textContent = txt; } return e; }
  function mettre(p) { for (var i = 1; i < arguments.length; i++) { if (arguments[i]) { p.appendChild(arguments[i]); } } return p; }
  var ICO = { p: '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>', c: '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>' };
  function ico(t) { var s = el('span', 'st-ico'); s.setAttribute('aria-hidden', 'true'); s.innerHTML = '<svg viewBox="0 0 24 24">' + ICO[t] + '</svg>'; return s; }
  function ilYa(t) { var s = Math.max(0, Date.now() / 1000 - t); return !t ? '' : s < 60 ? 'à l’instant' : s < 3600 ? 'il y a ' + Math.floor(s / 60) + ' min' : s < 86400 ? 'il y a ' + Math.floor(s / 3600) + ' h' : s < 604800 ? 'il y a ' + Math.floor(s / 86400) + ' j' : 'le ' + new Date(t * 1000).toLocaleDateString('fr-FR'); }

  function haut() {
    var h = el('div', 'st-haut'), g = el('div', 'st-per'); g.setAttribute('role', 'group'); g.setAttribute('aria-label', 'Période');
    [[7, '7 jours'], [30, '30 jours'], [90, '3 mois'], [365, '1 an']].forEach(function (p) {
      var b = el('button', '', p[1]); b.type = 'button'; b.setAttribute('aria-pressed', String(d.jours === p[0])); b.onclick = function () { charger(p[0], d.doc); }; g.appendChild(b);
    });
    var l = el('label', 'st-doc'), s = el('select'); l.appendChild(el('span', '', 'Afficher')); s.setAttribute('aria-label', 'Document affiché'); s.add(new Option('Tous mes documents', ''));
    d.docs.forEach(function (x) { s.add(new Option((x.type === 'p' ? 'Portfolio : ' : 'CV : ') + x.nom, x.cle)); }); s.value = d.doc; s.onchange = function () { charger(d.jours, s.value); }; l.appendChild(s);
    return mettre(h, g, l);
  }
  function chiffre() {
    var b = el('section', 'st-bloc'), dir = el('span', 'st-direct' + (echecs > 1 ? ' non' : ''), echecs > 1 ? 'Connexion perdue' : 'En direct'), g = el('div', 'st-gros'), e = d.total - d.avant;
    g.setAttribute('aria-live', 'polite'); mettre(g, el('b', '', n(d.total)), el('span', '', (d.total > 1 ? 'visites' : 'visite') + ' sur ' + d.periode));
    var phrase = d.avant === 0 ? (d.total ? 'Aucune visite sur la période d’avant.' : 'Partagez votre lien pour recevoir vos premières visites.') : e === 0 ? 'Autant que sur la période d’avant.' : n(Math.abs(e)) + (e > 0 ? ' de plus' : ' de moins') + ' que sur la période d’avant.';
    return mettre(b, dir, g, el('p', 'st-evo', phrase), courbe());
  }
  function rond(m) { if (m <= 4) { return 4; } var p = Math.pow(10, Math.floor(Math.log10(m))), k = m / p; return (k <= 2 ? 2 : k <= 4 ? 4 : k <= 6 ? 6 : k <= 8 ? 8 : 10) * p; }
  function courbe() {
    var c = el('div', 'st-courbe'), S = d.serie, max = rond(Math.max.apply(null, S.map(function (x) { return x.n; }).concat(1)));
    c.tabIndex = 0; c.setAttribute('role', 'img'); c.setAttribute('aria-label', 'Visites sur ' + d.periode + ' : ' + n(d.total) + ' au total, plus haut ' + n(Math.max.apply(null, S.map(function (x) { return x.n; }))) + '. Flèches gauche et droite pour lire chaque point.');
    function dessiner() {
      var W = c.clientWidth || 600, H = c.clientHeight || 200, G = 34, Bz = H - 24, T = 8, X = function (i) { return S.length < 2 ? G : G + i * (W - G - 6) / (S.length - 1); }, Y = function (v) { return Bz - v / max * (Bz - T); };
      var h = ''; [0, max / 2, max].forEach(function (v) { h += '<line class="g" x1="' + G + '" x2="' + W + '" y1="' + Y(v) + '" y2="' + Y(v) + '"/><text x="' + (G - 8) + '" y="' + (Y(v) + 4) + '" text-anchor="end">' + n(v) + '</text>'; });
      var pas = Math.max(1, Math.ceil(S.length / Math.max(2, Math.floor((W - G) / 90)))); S.forEach(function (x, i) { if (i % pas === 0 && X(i) < W - 28 || (i === 0)) { h += '<text x="' + X(i) + '" y="' + (H - 4) + '" text-anchor="' + (i ? 'middle' : 'start') + '">' + jour(x.du) + '</text>'; } });
      var L = S.map(function (x, i) { return (i ? 'L' : 'M') + X(i).toFixed(1) + ' ' + Y(x.n).toFixed(1); }).join('');
      h += '<path class="a" d="' + L + 'L' + X(S.length - 1) + ' ' + Bz + 'L' + G + ' ' + Bz + 'Z"/><path class="l" d="' + L + '"/><g data-m></g>';
      c.innerHTML = '<svg aria-hidden="true">' + h + '</svg>';
      var bulle = null;
      function voir(i) {
        montre = i; var m = c.querySelector('[data-m]'); if (bulle) { bulle.remove(); bulle = null; } if (i < 0) { m.innerHTML = ''; return; }
        m.innerHTML = '<line class="v" x1="' + X(i) + '" x2="' + X(i) + '" y1="' + T + '" y2="' + Bz + '"/><circle class="p" cx="' + X(i) + '" cy="' + Y(S[i].n) + '" r="5"/>';
        bulle = el('div', 'st-bulle'); mettre(bulle, el('b', '', pl(S[i].n, 'visite')), el('span', '', S[i].du === S[i].au ? jour(S[i].du) : 'du ' + jour(S[i].du) + ' au ' + jour(S[i].au))); c.appendChild(bulle);
        var w = bulle.offsetWidth / 2; bulle.style.left = Math.min(W - w, Math.max(w, X(i))) + 'px';
      }
      c.onpointermove = c.onpointerdown = function (e) { var x = e.clientX - c.getBoundingClientRect().left; voir(Math.max(0, Math.min(S.length - 1, Math.round((x - G) / ((W - G - 6) / Math.max(1, S.length - 1)))))); };
      c.onpointerleave = c.onblur = function () { voir(-1); };
      c.onkeydown = function (e) { if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') { e.preventDefault(); voir(Math.max(0, Math.min(S.length - 1, montre < 0 ? S.length - 1 : montre + (e.key === 'ArrowRight' ? 1 : -1)))); } };
    }
    c.dessiner = dessiner; return c;
  }
  function partager(lien, b) {
    var u = location.origin + B + lien, fini = function (t) { var a = b.textContent; b.textContent = t; setTimeout(function () { b.textContent = a; }, 2200); };
    if (navigator.share && matchMedia('(pointer:coarse)').matches) { navigator.share({ url: u }).catch(function () {}); return; }
    if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(u).then(function () { fini('Lien copié'); }, function () { prompt('Copiez votre lien :', u); }); } else { prompt('Copiez votre lien :', u); }
  }
  function conseils() {
    if (!d.conseils.length) { return null; }
    var b = mettre(el('section', 'st-bloc'), el('h2', '', 'Ce que vous pouvez faire'));
    d.conseils.forEach(function (c) {
      var l = el('div', 'st-l'), t = mettre(el('div'), el('strong', '', c.titre), el('small', '', c.texte)), a = el(c.partage ? 'button' : 'a', 'st-btn', c.action);
      if (c.partage) { a.type = 'button'; a.onclick = function () { partager(c.partage, a); }; } else { a.href = B + c.lien; }
      b.appendChild(mettre(l, t, a));
    }); return b;
  }
  /* Champ de recherche fixe, liste qui défile dessous : 100 CV se retrouvent en deux lettres. */
  var plat = function (s) { return String(s).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase(); };
  function documents() {
    var b = mettre(el('section', 'st-bloc'), el('h2', '', 'Mes documents')), liste = el('div', 'st-liste'), rien = el('p', 'st-note', 'Aucun document ne correspond.');
    if (d.docs.length > 5) {
      var q = el('input', 'st-q'); q.type = 'search'; q.placeholder = 'Rechercher parmi ' + n(d.docs.length) + ' documents'; q.setAttribute('aria-label', 'Rechercher un document'); q.autocomplete = 'off'; q.value = cherche;
      q.oninput = function () { cherche = q.value; liste.scrollTop = 0; filtrer(); }; b.appendChild(q);
    }
    d.docs.forEach(function (x) {
      var l = el('button', 'st-l st-lienbtn'), s = [x.public ? 'En ligne' : 'Privé']; l.type = 'button'; l.setAttribute('aria-pressed', String(d.doc === x.cle));
      if (x.aime) { s.push(n(x.aime) + ' j’aime'); } if (x.telecharge) { s.push('déjà téléchargé'); }
      l.dataset.t = plat((x.type === 'p' ? 'portfolio ' : 'cv ') + x.nom + ' ' + s[0]);
      l.onclick = function () { charger(d.jours, d.doc === x.cle ? '' : x.cle); scrollTo({ top: 0, behavior: 'smooth' }); };
      liste.appendChild(mettre(l, ico(x.type), mettre(el('div'), el('strong', '', x.nom), el('small', '', (x.type === 'p' ? 'Portfolio' : 'CV') + ', ' + s.join(', ').toLowerCase())), el('b', '', d.doc && d.doc !== x.cle ? '' : pl(x.visites, 'visite'))));
    });
    function filtrer() { var m = plat(cherche).split(/\s+/).filter(Boolean), nb = 0; [].forEach.call(liste.querySelectorAll('button'), function (l) { var ok = m.every(function (k) { return l.dataset.t.indexOf(k) >= 0; }); l.hidden = !ok; nb += ok; }); rien.hidden = nb > 0; }
    liste.appendChild(rien); filtrer(); liste.onscroll = function () { defile = liste.scrollTop; };
    return mettre(b, liste);
  }
  function barres(titre, L) {
    var b = mettre(el('section', 'st-bloc'), el('h2', '', titre)), m = L.reduce(function (a, x) { return Math.max(a, x.n); }, 1);
    if (!L.length) { b.appendChild(el('p', 'st-note', 'Rien sur cette période.')); }
    L.forEach(function (x) { var i = el('i'); i.style.width = (100 * x.n / m) + '%'; b.appendChild(mettre(el('div', 'st-b'), mettre(el('p'), el('span', '', x.nom), el('span', '', n(x.n) + ' (' + Math.round(100 * x.n / Math.max(1, d.total)) + ' %)')), i)); });
    return b;
  }
  function details() {
    var z = el('div', 'st-details'); z.id = 'stDet'; z.hidden = !ouvert; if (!ouvert) { return z; }
    var r = mettre(el('section', 'st-bloc'), el('h2', '', 'Dernières visites'));
    if (!d.recentes.length) { r.appendChild(el('p', 'st-note', 'Aucune visite pour le moment.')); }
    d.recentes.forEach(function (v) { r.appendChild(mettre(el('div', 'st-l'), mettre(el('div'), el('strong', '', v.lieu), el('small', '', [v.doc, v.appareil, v.origine].filter(Boolean).join(', '))), el('small', '', ilYa(v.quand)))); });
    return mettre(z, mettre(el('div', 'st-duo'), barres('Appareils', d.appareils), barres('Navigateurs', d.navigateurs)), r);
  }
  function dessiner() {
    st.textContent = '';
    if (!d.docs.length) {
      var v = el('section', 'st-bloc st-vide'), a = el('a', '', 'Créer mon CV'); a.href = B + '/utilisateur/cv';
      st.appendChild(mettre(v, el('h2', '', 'Vos visites s’afficheront ici'), el('p', '', 'Créez un CV ou un portfolio, partagez son lien, et vous verrez qui le consulte, d’où et quand.'), a)); return;
    }
    var p = el('button', 'st-plus', ouvert ? 'Masquer les détails' : 'Plus de détails : appareils, navigateurs, dernières visites'); p.type = 'button'; p.setAttribute('aria-expanded', String(ouvert)); p.setAttribute('aria-controls', 'stDet');
    p.onclick = function () { ouvert = !ouvert; dessiner(); st.querySelector('.st-plus').focus({ preventScroll: true }); };
    mettre(st, haut(), chiffre(), conseils(), documents(), mettre(el('div', 'st-duo'), barres('D’où viennent les visites', d.origines), barres('Pays', d.pays)), p, details());
    var c = st.querySelector('.st-courbe'); if (c) { c.dessiner(); } var li = st.querySelector('.st-liste'), y = defile; if (li) { li.scrollTop = y; }
  }
  function empreinte(x) { return JSON.stringify([x.total, x.avant, x.docs, x.origines, x.recentes, x.conseils, x.serie]); }
  function charger(jours, doc, muet) {
    var moi = ++demande; if (!muet) { st.classList.add('attend'); }
    fetch(st.dataset.api + '?jours=' + jours + '&doc=' + encodeURIComponent(doc || ''), { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(function (r) { if (!r.ok) { throw r.status; } return r.json(); }).then(function (x) {
      if (moi !== demande) { return; } st.classList.remove('attend'); var change = echecs > 1 || !muet || empreinte(x) !== empreinte(d); echecs = 0; d = x;
      if (!change || (muet && (st.contains(document.activeElement) && /SELECT|INPUT/.test(document.activeElement.tagName) || montre >= 0))) { return; }
      dessiner(); if (!muet) { history.replaceState(null, '', location.pathname + '?jours=' + d.jours + (d.doc ? '&doc=' + d.doc : '')); }
    }).catch(function () { if (moi !== demande) { return; } st.classList.remove('attend'); if (++echecs === 2 || !muet) { echecs = Math.max(2, echecs); dessiner(); } });
  }
  var rt; addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(function () { var c = st.querySelector('.st-courbe'); if (c) { c.dessiner(); } }, 120); });
  setInterval(function () { if (!document.hidden) { charger(d.jours, d.doc, true); } }, 20000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) { charger(d.jours, d.doc, true); } });
  dessiner();
})();
