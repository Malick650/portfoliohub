/* PortfolioHub : lecture automatique d'une annonce collée (D-089). Recruteurs (page « Publier une offre ») et administration.
   Un champ rempli à la main n'est jamais remplacé ; sans JavaScript, le serveur fait la même lecture à l'envoi. */
(function () {
  'use strict';

  /* o : { texte, champ(nom) → élément, lire(texte, connus) → Promise<réponse>, fini(réponse, noms remplis) } */
  function brancher(o) {
    var auto = {}, tour = 0, minuteur, dernier = '';
    var noms = ['poste', 'employeur', 'pays', 'ville', 'service', 'type_contrat', 'niveau_etudes', 'experience_min', 'competences', 'langues', 'salaire', 'contact_email', 'contact_tel', 'contact_whatsapp', 'lien', 'date_limite', 'teletravail'];
    function valeur(e) { return e.type === 'checkbox' ? (e.checked ? '1' : '') : e.value.trim(); }
    function manuel(n) { var e = o.champ(n); return e && e.dataset.main === '1'; }
    noms.forEach(function (n) {
      var e = o.champ(n);
      if (!e) return;
      if (e.type !== 'checkbox' && e.tagName !== 'SELECT' && e.value) e.dataset.main = '1';
      e.addEventListener('input', function (ev) { if (ev.isTrusted !== false) { e.dataset.main = '1'; e.classList.remove('lu'); prevoir(); } });
    });
    function connus() {
      var c = {};
      noms.forEach(function (n) { var e = o.champ(n); if (e && manuel(n) && valeur(e) !== '') c[n] = valeur(e); });
      return c;
    }
    function prevoir(ms) { clearTimeout(minuteur); minuteur = setTimeout(lancer, ms || 600); }
    function lancer() {
      var t = o.texte.value.trim(), c = connus(), cle = JSON.stringify([t, c]);
      if (cle === dernier || (t.length < 12 && !Object.keys(c).length)) return;
      dernier = cle;
      var moi = ++tour;
      o.lire(t, c).then(function (r) {
        if (moi !== tour || !r || !r.champs) return;
        var lus = [];
        noms.forEach(function (n) {
          var e = o.champ(n), v = r.champs[n];
          if (!e || manuel(n)) return;
          if (e.type === 'checkbox') { if (t) e.checked = !!v; return; }
          v = v === null || v === undefined ? '' : String(v);
          if (v === '' && !auto[n]) return;   // rien lu : la valeur par défaut reste
          e.value = v;
          if (e.tagName === 'SELECT' && e.selectedIndex < 0) e.value = '';
          auto[n] = v !== '';
          e.classList.toggle('lu', v !== '');
          if (v !== '' && n !== 'service') lus.push(n);
        });
        o.fini(r, lus);
      }).catch(function () { dernier = ''; });
    }
    o.texte.addEventListener('input', function () { prevoir(); });
    o.texte.addEventListener('paste', function () { prevoir(60); });
    if (o.texte.value.trim()) prevoir(60);
    return { relire: function () { dernier = ''; lancer(); }, oublier: function () { auto = {}; dernier = ''; tour++; noms.forEach(function (n) { var e = o.champ(n); if (e) { delete e.dataset.main; e.classList.remove('lu'); } }); } };
  }
  window.phAnnonce = brancher;

  /* Affiche photographiée, PDF ou Word (D-096) : le texte lu va dans l'annonce, puis la lecture habituelle remplit les champs. */
  function fichier(f, $) {
    var c = $('opFichier'), etat = $('opFichierEtat'), zone = $('opTexte');
    if (!c) return;
    function lecteur() {
      if (window.PHPhoto) return Promise.resolve();
      return new Promise(function (ok, non) { var s = document.createElement('script'); s.src = c.dataset.lecteur; s.onload = ok; s.onerror = function () { non(new Error('Lecture impossible. Vérifiez votre connexion puis réessayez.')); }; document.head.appendChild(s); });
    }
    c.addEventListener('change', function () {
      var doc = c.files[0];
      if (!doc) return;
      c.disabled = true; etat.className = ''; etat.textContent = 'Lecture en cours…';
      lecteur().then(function () { return window.PHPhoto.alleger([doc]); }).then(function (l) {
        var fd = new FormData(); fd.append('file', l[0], l[0].name);
        return fetch(c.dataset.envoi, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': f.elements._token.value }, body: fd });
      }).then(function (r) { return r.json(); }).then(function (r) {
        return window.PHPhoto.secours(r, null, function (x) { etat.textContent = 'Lecture en cours… ' + Math.round(x * 100) + ' %'; });
      }).then(function (r) {
        if (!r.success) throw new Error(r.error || r.message || 'Fichier illisible.');
        var avant = zone.value.trim();
        zone.value = ((avant ? avant + '\n\n' : '') + r.text).slice(0, 8000);
        zone.dispatchEvent(new Event('input', { bubbles: true }));
        etat.textContent = 'Texte ajouté à votre annonce. Relisez-le avant de publier.';
      }).catch(function (e) { etat.className = 'op-e'; etat.textContent = e instanceof TypeError ? 'Envoi interrompu. Vérifiez votre connexion puis réessayez.' : e.message; }).then(function () { c.disabled = false; c.value = ''; });
    });
  }

  function pret() {
    document.addEventListener('click', function (e) {
      var b = e.target.closest && e.target.closest('[data-copier]');
      if (!b) return;
      var t = document.getElementById(b.dataset.copier).textContent, dire = function () { b.textContent = 'Lien copié'; };
      if (navigator.clipboard) navigator.clipboard.writeText(t).then(dire, function () { prompt('Copiez ce lien :', t); }); else prompt('Copiez ce lien :', t);
    });
    var f = document.getElementById('opForm');
    if (!f) return;
    var $ = function (id) { return document.getElementById(id); }, champ = function (n) { return f.elements[n] || null; };
    brancher({
      texte: $('opTexte'), champ: champ,
      lire: function (t, c) {
        return fetch(f.dataset.analyse, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': f.elements._token.value }, body: JSON.stringify({ texte: t, connu: c }) })
          .then(function (r) { return r.ok ? r.json() : null; });
      },
      fini: function (r, lus) {
        var c = r.champs, d = document.createDocumentFragment();
        $('opLu').textContent = lus.length ? lus.length + (lus.length > 1 ? ' informations lues' : ' information lue') + ' dans votre annonce. Vérifiez-les ci-dessous.' : '';
        if (['niveau_etudes', 'experience_min', 'competences', 'salaire'].some(function (n) { return lus.indexOf(n) >= 0; })) f.querySelector('.op-plus').open = true;
        $('opCote').hidden = false;
        $('apPoste').textContent = c.poste || 'Intitulé du poste';
        var pays = champ('pays');
        $('apEmp').textContent = [c.employeur, [c.ville, pays.value ? pays.options[pays.selectedIndex].text : ''].filter(Boolean).join(', ')].filter(Boolean).join(', ');
        [c.type_contrat, c.salaire, c.teletravail ? 'Télétravail' : '', c.date_limite ? 'Avant le ' + c.date_limite.split('-').reverse().join('/') : ''].concat((c.competences || '').split(',').slice(0, 4)).forEach(function (x) {
          x = (x || '').trim(); if (!x) return;
          var s = document.createElement('span'); s.className = 'op-tag'; s.textContent = x; d.appendChild(s);
        });
        $('apTags').replaceChildren(d);
        $('apContact').textContent = [c.contact_email, c.contact_tel, c.lien].filter(Boolean).join('  ');
        var al = r.alerte || (r.doublon ? 'Cette offre est déjà publiée : l’envoyer de nouveau la mettra seulement à jour.' : '');
        $('opAlerte').textContent = al; $('opAlerte').hidden = !al;
        $('opManque').hidden = !r.manques.length;
        $('opListe').replaceChildren.apply($('opListe'), r.manques.map(function (m) {
          var li = document.createElement('li'), b = document.createElement('button');
          b.type = 'button'; b.textContent = m.texte;
          b.onclick = function () { var e = champ(m.champ); if (!e) return; var p = e.closest('details'); if (p) p.open = true; e.focus(); };
          li.appendChild(b); return li;
        }));
      }
    });
    fichier(f, $);
    f.addEventListener('submit', function (e) {   // case oubliée ou poste vide : dit tout de suite, sans perdre la page
      var manque = !champ('consentement').checked ? champ('consentement') : null;
      if (manque) { e.preventDefault(); manque.focus(); manque.closest('label').classList.add('op-e'); return; }
      var b = f.querySelector('[type=submit]'); b.disabled = true; b.textContent = 'Publication…';
      setTimeout(function () { b.disabled = false; b.textContent = 'Publier l\'offre'; }, 8000);
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', pret); else pret();
})();
