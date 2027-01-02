/*
 * « Adapter mon CV » depuis une offre d'emploi (D-173).
 * La personne choisit un CV existant, un fichier ou une photo, puis « Continuer » ouvre le formulaire du CV :
 * l'offre y est déjà choisie, et le document choisi ici y est lu tout seul. Il ne reste qu'à appuyer sur « Adapter ».
 * Le fichier passe d'une page à l'autre par le navigateur (IndexedDB), sans être envoyé ailleurs, et il est effacé dès qu'il est lu.
 */
(function () {
  'use strict';
  if (window.PHAdapterCv) { return; }
  var BASE_BD = 'ph-adapter', MAX = 10, POIDS = 10 * 1024 * 1024, DUREE = 30 * 60 * 1000;
  var OK = /\.(pdf|docx|txt|md|jpe?g|png|webp)$/i;
  var TACTILE = !!((window.matchMedia && window.matchMedia('(pointer: coarse)').matches) || /Android|iPhone|iPad|iPod/i.test(navigator.userAgent || ''));

  function bd() {
    return new Promise(function (oui, non) {
      if (!window.indexedDB) { non(new Error('bd')); return; }
      var r = window.indexedDB.open(BASE_BD, 1);
      r.onupgradeneeded = function () { r.result.createObjectStore('f'); };
      r.onsuccess = function () { oui(r.result); };
      r.onerror = function () { non(r.error); };
    });
  }
  /** Met les fichiers de côté pour la page suivante. */
  function poser(offre, genre, fichiers) {
    return bd().then(function (d) {
      return new Promise(function (oui, non) {
        var t = d.transaction('f', 'readwrite');
        t.objectStore('f').put({ offre: offre, genre: genre, fichiers: fichiers, t: Date.now() }, 'cv');
        t.oncomplete = function () { d.close(); oui(); };
        t.onerror = t.onabort = function () { d.close(); non(t.error); };
      });
    });
  }
  /** Reprend les fichiers une seule fois ; trop vieux ou pour une autre offre : rien. */
  function prendre(offre) {
    return bd().then(function (d) {
      return new Promise(function (oui) {
        var t = d.transaction('f', 'readwrite'), s = t.objectStore('f'), r = s.get('cv');
        r.onsuccess = function () { s.delete('cv'); };
        t.oncomplete = function () {
          var v = r.result; d.close();
          oui(v && v.offre === offre && Date.now() - v.t < DUREE && v.fichiers && v.fichiers.length ? v : null);
        };
        t.onerror = t.onabort = function () { d.close(); oui(null); };
      });
    }).catch(function () { return null; });
  }

  var ICONE = {
    cv: '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/>',
    fichier: '<path d="M12 16V4M7 9l5-5 5 5M4 20h16"/>',
    photo: '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>'
  };
  function svg(n) { return '<svg viewBox="0 0 24 24" aria-hidden="true">' + ICONE[n] + '</svg>'; }
  function el(tag, attrs, enfants) {
    var e = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) { if (k === 'text') { e.textContent = attrs[k]; } else if (k === 'html') { e.innerHTML = attrs[k]; } else { e.setAttribute(k, attrs[k]); } });
    (enfants || []).forEach(function (x) { e.appendChild(x); });
    return e;
  }

  /** @param {{id:number,titre:string,employeur?:string}} offre  @param {string} base  @param {Promise=} pret  texte complet de l'offre en cours de lecture */
  function ouvrir(offre, base, pret) {
    var fichiers = [], genre = '', choisi = 0, occupe = false, avant = document.activeElement;
    var f = el('dialog', { class: 'acv acv-choix', 'aria-labelledby': 'acvT' });
    var liste = el('div', { class: 'acv-l', role: 'radiogroup', 'aria-label': 'Mes CV' }, [el('p', { class: 'acv-n', text: 'Chargement de vos CV…' })]);
    var choix = el('div', { class: 'acv-x' });
    var tarif = el('p', { class: 'acv-t', hidden: '' });
    var err = el('p', { class: 'acv-e', role: 'alert', hidden: '' });
    var ok = el('button', { type: 'button', class: 'acv-ok', text: 'Continuer', disabled: '' });
    var non = el('button', { type: 'button', class: 'acv-non', text: 'Annuler' });
    var pFichier = el('input', { type: 'file', multiple: '', accept: '.pdf,.docx,.txt,.md,.jpg,.jpeg,.png,.webp', hidden: '' });
    var pPhoto = el('input', { type: 'file', accept: 'image/*', capture: 'environment', hidden: '' });
    var bFichier = el('button', { type: 'button', class: 'acv-b', html: '<i>' + svg('fichier') + '</i><span>Importer mon CV</span>' });
    var bPhoto = el('button', { type: 'button', class: 'acv-b', html: '<i>' + svg('photo') + '</i><span>Prendre en photo</span>' });

    function dire(t) { err.textContent = t || ''; err.hidden = !t; }
    function peindre() {
      [].forEach.call(liste.querySelectorAll('[role=radio]'), function (b) { var oui = !genre && +b.getAttribute('data-id') === choisi; b.setAttribute('aria-checked', String(oui)); b.tabIndex = oui || !choisi ? 0 : -1; });
      bFichier.classList.toggle('on', genre === 'file'); bPhoto.classList.toggle('on', genre === 'camera');
      choix.textContent = '';
      fichiers.forEach(function (x, i) {
        var r = el('button', { type: 'button', 'aria-label': 'Retirer ' + x.name, text: '×' });
        r.addEventListener('click', function () { fichiers.splice(i, 1); if (!fichiers.length) { genre = ''; } peindre(); });
        choix.appendChild(el('span', { class: 'acv-f' }, [el('span', { text: genre === 'camera' ? 'Photo ' + (i + 1) : x.name }), r]));
      });
      if (genre === 'camera' && !TACTILE) { choix.appendChild(el('p', { class: 'acv-n', text: 'La caméra s’ouvrira à l’étape suivante.' })); }
      ok.disabled = occupe || !(choisi && !genre || fichiers.length || genre === 'camera' && !TACTILE);
    }
    function ajouter(l, g) {
      var mal = '';
      if (genre !== g) { fichiers = []; }
      l.forEach(function (x) {
        if (g === 'file' && !OK.test(x.name) || g === 'camera' && !/^image\//.test(x.type)) { mal = 'Ce format n’est pas pris en charge. Choisissez un PDF, un Word (.docx), un texte ou une photo.'; return; }
        if (!x.size) { mal = 'Ce fichier est vide.'; return; }
        if (x.size > POIDS && g === 'file') { mal = 'Ce fichier dépasse 10 Mo.'; return; }
        if (fichiers.length >= MAX) { mal = 'Dix fichiers ou photos au plus.'; return; }
        fichiers.push(x);
      });
      if (fichiers.length) { genre = g; choisi = 0; } else if (genre === g) { genre = ''; }
      dire(mal); peindre();
    }
    bFichier.addEventListener('click', function () { pFichier.click(); });
    bPhoto.addEventListener('click', function () {
      if (TACTILE) { pPhoto.click(); return; }
      genre = genre === 'camera' ? '' : 'camera'; fichiers = []; choisi = 0; dire(''); peindre();
    });
    pFichier.addEventListener('change', function () { ajouter([].slice.call(pFichier.files || []), 'file'); pFichier.value = ''; });
    pPhoto.addEventListener('change', function () { ajouter([].slice.call(pPhoto.files || []), 'camera'); pPhoto.value = ''; });

    function fermer() { if (occupe) { return; } try { f.close(); } catch (e) { /* déjà fermée */ } f.remove(); if (avant && avant.focus) { avant.focus(); } }
    non.addEventListener('click', fermer);
    f.addEventListener('cancel', function (e) { e.preventDefault(); fermer(); });
    f.addEventListener('click', function (e) { if (e.target === f) { fermer(); } });

    ok.addEventListener('click', function () {
      var suite = choisi && !genre ? '/utilisateur/cv/' + choisi + '/edit?offre=' + offre.id : '/utilisateur/cv?nouveau=1&offre=' + offre.id + '&lire=' + genre;
      occupe = true; ok.disabled = true; non.disabled = true; ok.textContent = 'Ouverture du formulaire…'; dire('');
      // l'annonce complète doit être lue avant d'adapter ; jamais plus de 6 secondes d'attente
      var attente = Promise.race([Promise.resolve(pret), new Promise(function (r) { setTimeout(r, 6000); })]).catch(function () {});
      Promise.all([attente, fichiers.length ? poser(offre.id, genre, fichiers) : null]).then(function () { window.PHAdapterCv.aller(base + suite); }).catch(function () {
        occupe = false; non.disabled = false; ok.textContent = 'Continuer'; peindre();
        dire('Votre navigateur n’a pas pu garder ce fichier. Réessayez, ou importez-le depuis le formulaire du CV.');
      });
    });

    f.appendChild(el('h2', { id: 'acvT', text: 'Adapter mon CV à cette offre' }));
    f.appendChild(el('p', { class: 'acv-o', dir: 'auto', text: offre.titre + (offre.employeur ? ', ' + offre.employeur : '') }));
    var prets = el('div', { class: 'acv-d', hidden: '' }), titre2 = el('h3', { text: 'Choisissez votre CV' });
    // au-delà de quelques CV : un champ retrouve le bon, par son nom ou son poste ; seule la liste défile
    var cherche = el('input', { type: 'search', class: 'acv-q', placeholder: 'Rechercher un CV (nom ou poste)', 'aria-label': 'Rechercher un CV', autocomplete: 'off', maxlength: '80', hidden: '' });
    var corps = el('div', { class: 'acv-m' }, [prets, titre2, cherche]); f.appendChild(corps);
    corps.appendChild(liste);
    corps.appendChild(el('div', { class: 'acv-g' }, [bFichier, bPhoto, pFichier, pPhoto]));
    corps.appendChild(choix); corps.appendChild(err); corps.appendChild(tarif);
    f.appendChild(el('div', { class: 'acv-p' }, [non, ok]));
    document.body.appendChild(f);
    if (f.showModal) { f.showModal(); } else { f.setAttribute('open', ''); }

    var tour = 0, minuteur = null;
    function charger(q) {
    var n = ++tour;
    fetch(base + '/api/utilisateur/cv/choix?offre=' + offre.id + (q ? '&q=' + encodeURIComponent(q) : ''), { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json(); }).then(function (d) {
        if (n !== tour) { return; }   // réponse d'une recherche dépassée
        if (!d || !d.success) { throw new Error((d && d.message) || ''); }
        liste.textContent = ''; prets.textContent = ''; prets.hidden = true; titre2.textContent = 'Choisissez votre CV';
        if (d.total > 5) { cherche.hidden = false; }
        // CV déjà adaptés à cette offre : montrés à part, un appui les ouvre (D-180)
        var faits = (d.cv || []).filter(function (c) { return c.adapte; });
        d.cv = (d.cv || []).filter(function (c) { return !c.adapte; });
        if (faits.length) {
          prets.hidden = false; prets.appendChild(el('h3', { text: faits.length > 1 ? 'Déjà adaptés à cette offre' : 'Déjà adapté à cette offre' }));
          faits.forEach(function (c) {
            var a = el('a', { class: 'acv-c acv-fait', href: base + '/utilisateur/cv/' + c.id + '/edit', html: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.8 2.8L16 9.5"/></svg>' });
            a.appendChild(el('span', {}, [el('b', { dir: 'auto', text: c.nom }), el('small', { dir: 'auto', text: [c.poste, c.date].filter(Boolean).join(', ') })]));
            a.appendChild(el('em', { text: 'Ouvrir' })); prets.appendChild(a);
          });
          titre2.textContent = 'Adapter un autre CV';
        }
        d.cv.forEach(function (c) {
          var b = el('button', { type: 'button', role: 'radio', class: 'acv-c', 'data-id': c.id, html: svg('cv') });
          b.appendChild(el('span', {}, [el('b', { dir: 'auto', text: c.nom }), el('small', { dir: 'auto', text: [c.poste, c.date].filter(Boolean).join(', ') })]));
          b.addEventListener('click', function () { choisi = c.id; genre = ''; fichiers = []; dire(''); peindre(); });
          liste.appendChild(b);
        });
        if (!(d.cv.length + faits.length) && q) { choisi = 0; liste.appendChild(el('p', { class: 'acv-n', text: 'Aucun CV ne correspond à « ' + q + ' ».' })); }
        else if (!d.cv.length && faits.length) { liste.appendChild(el('p', { class: 'acv-n', text: 'Tous vos CV sont déjà adaptés à cette offre.' })); }
        else if (!d.cv.length) { liste.appendChild(el('p', { class: 'acv-n', text: 'Vous n’avez pas encore de CV ici. Importez le vôtre ou prenez-le en photo.' })); }
        else if (!genre && !d.cv.some(function (c) { return c.id === choisi; })) { choisi = d.cv[0].id; }   // le dernier modifié, déjà choisi
        if (d.plein && !q && !bFichier.hidden) {   // plus de place pour un nouveau CV : dit ici, pas après avoir choisi un fichier
          genre = ''; fichiers = []; bFichier.hidden = bPhoto.hidden = true;
          var lien = el('a', { href: base + '/utilisateur/abonnement', text: 'Voir les abonnements' });
          var mot = el('p', { class: 'acv-n acv-plein', text: 'Vous avez atteint le nombre de CV de votre abonnement. Choisissez un CV ci-dessus. ' }); mot.appendChild(lien);
          bFichier.parentNode.insertBefore(mot, bFichier);
          if ((d.cv || []).length) { choisi = d.cv[0].id; }
        }
        if (d.tarif) { tarif.textContent = d.tarif; tarif.hidden = false; }
        peindre();
      }).catch(function (e) {
        if (n !== tour) { return; }
        liste.textContent = ''; liste.appendChild(el('p', { class: 'acv-n', text: 'Vos CV n’ont pas pu être affichés.' })); dire(e.message || 'Vérifiez votre connexion, puis réessayez.');
      });
    }
    charger('');
    cherche.addEventListener('input', function () { clearTimeout(minuteur); minuteur = setTimeout(function () { charger(cherche.value.trim()); }, 250); });
    liste.addEventListener('keydown', function (e) {
      var l = [].slice.call(liste.querySelectorAll('[role=radio]')), i = l.indexOf(document.activeElement), s = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[e.key];
      if (s && i >= 0) { e.preventDefault(); var n = l[(i + s + l.length) % l.length]; n.click(); n.focus(); }
    });
    return f;
  }

  window.PHAdapterCv = { ouvrir: ouvrir, poser: poser, prendre: prendre, aller: function (u) { window.location.href = u; } };
})();
