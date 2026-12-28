/* Suivi d'une extraction par l'IA, comme dans l'import du CV : barre, pourcentage, quatre étapes, temps écoulé.
   var s = PHProgression.ouvrir(zone, { titre, etapes, base }); fd.append('progress_id', s.id); s.suivre(); … s.fin('Rempli !') ou s.fermer(); */
(function () {
  'use strict';
  if (window.PHProgression) return;
  var RANG = { received: 1, reading: 1, analysing: 2, parsing: 3, done: 3 };
  function el(t, c, x) { var e = document.createElement(t); e.className = c || ''; if (x) e.textContent = x; return e; }
  function hasard() { var a = new Uint8Array(12); window.crypto.getRandomValues(a); return Array.prototype.map.call(a, function (n) { return ('0' + n.toString(16)).slice(-2); }).join(''); }
  function ouvrir(zone, o) {
    var ancien = zone.querySelector('.cvip'); if (ancien) ancien.remove();
    var racine = el('div', 'cvip'), tete = el('div', 'cvip-head'), pct = el('span', 'cvip-pct', '0 %'), piste = el('div', 'cvip-track'), plein = el('span', 'cvip-fill'),
      sous = el('div', 'cvip-sub'), msg = el('p', 'cvip-msg', 'Envoi en cours…'), temps = el('span', 'cvip-time', 'Temps écoulé : 0:00'), liste = el('ol', 'cvip-steps');
    msg.setAttribute('role', 'status'); piste.setAttribute('role', 'progressbar'); piste.setAttribute('aria-valuemin', '0'); piste.setAttribute('aria-valuemax', '100'); piste.setAttribute('aria-label', 'Progression de l’analyse');
    tete.append(el('p', 'cvip-title', o.titre), pct); piste.append(plein); sous.append(msg, temps);
    var pas = (o.etapes || ['Envoi', 'Lecture du document', 'Analyse par l’IA', 'Remplissage du formulaire']).map(function (t) { var l = el('li', 'cvip-step'); l.append(el('span', 'cvip-dot'), el('span', '', t)); liste.append(l); return l; });
    racine.append(tete, piste, sous, liste, el('p', 'cvip-note', 'L’analyse peut prendre jusqu’à une minute. Gardez cette page ouverte.'));
    zone.append(racine);
    var vu = 0, rang = 0, t0 = Date.now(), id = hasard(), sonde = 0, occupe = false;
    var horloge = setInterval(function () { var s = Math.round((Date.now() - t0) / 1000); temps.textContent = 'Temps écoulé : ' + Math.floor(s / 60) + ':' + ('0' + s % 60).slice(-2); }, 1000);
    function arret() { clearInterval(horloge); clearInterval(sonde); sonde = 0; }
    function avancer(p, texte, r) {
      vu = Math.max(vu, Math.min(100, Math.round(p))); rang = Math.max(rang, r || 0);
      plein.style.width = vu + '%'; pct.textContent = vu + ' %'; piste.setAttribute('aria-valuenow', vu); if (texte) msg.textContent = texte;
      pas.forEach(function (l, i) { l.setAttribute('data-state', vu === 100 || i < rang ? 'done' : i === rang ? 'now' : 'todo'); });
    }
    avancer(4);
    racine.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    return {
      id: id, avancer: avancer,
      /** Étapes réelles, lues chaque seconde sur le serveur. */
      suivre: function () {
        sonde = setInterval(function () {
          if (occupe) return; occupe = true;
          fetch((o.base || '') + '/api/ai/extract/progress?id=' + id, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (s) { if (sonde && s && s.stage && typeof s.pct === 'number') avancer(s.pct, String(s.label || ''), RANG[s.stage] == null ? 1 : RANG[s.stage]); })
            .catch(function () {}).then(function () { occupe = false; });
        }, 1000);
      },
      fin: function (t) { arret(); avancer(100, t, 3); setTimeout(function () { racine.remove(); }, 900); },
      fermer: function () { arret(); racine.remove(); }
    };
  }
  window.PHProgression = { ouvrir: ouvrir };
})();
