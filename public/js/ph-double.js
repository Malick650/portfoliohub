/* Deuxième vérification des administrateurs (D-188).
   1. Page /admin-verification : entrer, activer, gérer ses appareils (éléments .dv).
   2. Pages d'administration : une action refusée faute de confirmation récente ouvre la même page dans une fenêtre, puis repart seule. */
(function () {
  'use strict';
  if (window.phDouble) return;
  window.phDouble = true;

  var b64 = function (buf) { var s = ''; new Uint8Array(buf).forEach(function (o) { s += String.fromCharCode(o); }); return btoa(s).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, ''); };
  var oct = function (t) { return Uint8Array.from(atob(t.replace(/-/g, '+').replace(/_/g, '/')), function (c) { return c.charCodeAt(0); }); };
  var origFetch = window.fetch.bind(window);

  /* ── Fenêtre de confirmation, dans l'administration ── */
  var attente = null;
  function confirmer() {
    if (attente) return attente;
    attente = new Promise(function (fin) {
      var d = document.createElement('dialog');
      d.className = 'dv-fenetre';
      d.setAttribute('aria-label', 'Confirmez que c’est bien vous');
      d.style.cssText = 'width:min(28rem,calc(100vw - 1.5rem));height:min(36rem,calc(100dvh - 2rem));margin:auto;padding:0;border:0;border-radius:.75rem;overflow:hidden;background:var(--bg-card,#fff);box-shadow:0 24px 70px rgba(0,0,0,.35)';
      var f = document.createElement('iframe');
      f.src = '/admin-verification?cadre=1';
      f.title = 'Confirmation';
      f.allow = 'publickey-credentials-get';
      f.style.cssText = 'width:100%;height:100%;border:0;display:block';
      d.appendChild(f);
      document.body.appendChild(d);
      var ok = false;
      function message(e) {
        if (e.origin !== location.origin || e.source !== f.contentWindow || !e.data || !e.data.phDouble) return;
        if (e.data.phDouble === 'taille') { d.style.height = 'min(' + (+e.data.h || 400) + 'px, calc(100dvh - 2rem))'; return; }
        ok = e.data.phDouble === 'ok';
        finir();
      }
      var fini = false;
      function finir() {   // appelé aussi par la touche Échap ; n'attend pas l'événement « close », retardé quand l'onglet est en arrière-plan
        if (fini) return;
        fini = true;
        window.removeEventListener('message', message);
        if (d.open) d.close();
        d.remove(); attente = null; fin(ok);
      }
      window.addEventListener('message', message);
      d.addEventListener('close', finir);
      d.showModal();
    });
    return attente;
  }

  var page = document.querySelector('.dv');
  if (!page) {
    window.fetch = function (quoi, opts) {
      var copie = quoi instanceof Request ? quoi.clone() : quoi;
      return origFetch(quoi, opts).then(function (r) {
        if (r.status !== 423) return r;
        return r.clone().json().then(function (d) {
          if (!d || !d.double) return r;
          var m = String((opts && opts.method) || (quoi instanceof Request ? quoi.method : 'GET')).toUpperCase();
          if (m === 'GET') return r;   // lecture automatique en arrière-plan : aucune fenêtre surgie sans geste
          return confirmer().then(function (ok) { return ok ? origFetch(copie, opts) : r; });
        }, function () { return r; });
      });
    };
    return;
  }

  /* ── Page de vérification ── */
  var $ = function (s) { return page.querySelector(s); };
  var jeton = page.dataset.jeton, cadre = page.dataset.cadre === '1';
  function dire(t, bon) { var z = $('.dv-message'); z.textContent = t || ''; z.className = 'dv-message' + (t ? (bon ? ' bon' : ' non') : ''); }
  function poster(chemin, corps) {
    return origFetch('/admin-verification/' + chemin, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': jeton }, body: JSON.stringify(corps || {}) })
      .then(function (r) {
        if (r.status === 419 || r.status === 401) { location.reload(); return new Promise(function () {}); }
        return r.json().catch(function () { return {}; }).then(function (d) {
          if (!d.success) { var e = new Error(d.message || (r.status === 429 ? 'Trop d’essais. Attendez un peu, puis recommencez.' : 'Une erreur est survenue. Recommencez.')); e.double = d.double; throw e; }
          return d;
        });
      }, function () { throw new Error('Connexion Internet interrompue. Recommencez.'); });
  }
  function occuper(b, p) {
    b.disabled = true; b.setAttribute('aria-busy', 'true');
    return p.catch(function (e) { dire(e.message); }).finally(function () { b.disabled = false; b.removeAttribute('aria-busy'); });
  }
  function entre(d) { if (cadre) parent.postMessage({ phDouble: 'ok' }, location.origin); else location.replace(d.suite || '/admin/dashboard'); }
  function annule(e) { return new Error(e && e.name === 'InvalidStateError' ? 'Cet appareil est déjà ajouté.' : 'Rien n’a été confirmé sur l’appareil. Recommencez ou choisissez un autre moyen.'); }

  function parCle() {
    return poster('defi').then(function (d) {
      var o = d.options;
      o.challenge = oct(o.challenge);
      o.allowCredentials = o.allowCredentials.map(function (c) { return { type: c.type, id: oct(c.id) }; });
      return navigator.credentials.get({ publicKey: o }).catch(function (e) { throw annule(e); });
    }).then(function (c) {
      return poster('entrer', { moyen: 'cle', reponse: { id: c.id, client: b64(c.response.clientDataJSON), appareil: b64(c.response.authenticatorData), signature: b64(c.response.signature) } });
    }).then(entre);
  }
  function ajouter(nom) {
    return poster('defi', { ajouter: true }).then(function (d) {
      var o = d.options;
      o.challenge = oct(o.challenge); o.user.id = oct(o.user.id);
      o.excludeCredentials = o.excludeCredentials.map(function (c) { return { type: c.type, id: oct(c.id) }; });
      return navigator.credentials.create({ publicKey: o }).catch(function (e) { throw annule(e); });
    }).then(function (c) {
      var r = c.response;
      if (!r.getPublicKey || !r.getPublicKey()) throw new Error('Ce navigateur est trop ancien pour ajouter cet appareil.');
      return poster('ajouter', { nom: nom, reponse: { id: c.id, client: b64(r.clientDataJSON), appareil: b64(r.getAuthenticatorData()), cle: b64(r.getPublicKey()) } });
    });
  }
  function nomAppareil() {
    var u = navigator.userAgent, n = /Edg\//.test(u) ? 'Edge' : /OPR\//.test(u) ? 'Opera' : /Firefox\//.test(u) ? 'Firefox' : /Chrome\//.test(u) ? 'Chrome' : 'Safari';
    return (/iPhone/.test(u) ? 'iPhone' : /iPad/.test(u) ? 'iPad' : /Android/.test(u) ? 'Téléphone Android' : /Windows/.test(u) ? 'Ordinateur Windows' : /Mac/.test(u) ? 'Mac' : 'Appareil') + ', ' + n;
  }
  function encore(e) { if (e.double) { location.href = '/admin-verification?confirmer=1'; return new Promise(function () {}); } throw e; }

  if (cadre) {
    var taille = function () { parent.postMessage({ phDouble: 'taille', h: page.scrollHeight }, location.origin); };
    taille();
    if (window.ResizeObserver) new ResizeObserver(taille).observe(page);
  }
  if (!window.PublicKeyCredential) page.querySelectorAll('[data-cle]').forEach(function (b) { b.hidden = true; });

  page.addEventListener('click', function (e) {
    var b = e.target.closest('button[data-faire]');
    if (!b) return;
    dire('');
    var quoi = b.dataset.faire;
    if (quoi === 'cle') occuper(b, parCle());
    if (quoi === 'envoyer') occuper(b, poster('envoyer').then(function (d) { $('[data-code]').hidden = false; $('[data-code] input').focus(); b.textContent = 'Renvoyer le code'; b.classList.remove('fort'); dire(d.message, true); }));
    if (quoi === 'secours') { $('[data-secours]').hidden = false; b.hidden = true; $('[data-secours] input').focus(); }
    if (quoi === 'plus-tard') occuper(b, poster('plus-tard').then(entre));
    if (quoi === 'fermer') parent.postMessage({ phDouble: 'non' }, location.origin);
    if (quoi === 'ajouter') occuper(b, ajouter(nomAppareil()).then(function () { location.reload(); }).catch(encore));
    if (quoi === 'retirer') {
      if (b.dataset.sur !== '1') { b.dataset.sur = '1'; b.textContent = 'Confirmer'; setTimeout(function () { b.dataset.sur = ''; b.textContent = 'Retirer'; }, 4000); return; }
      occuper(b, poster('retirer', { id: +b.dataset.id }).then(function () { location.reload(); }).catch(encore));
    }
    if (quoi === 'codes') occuper(b, poster('secours').then(function (d) {
      var l = $('.dv-codes'); l.textContent = '';
      d.codes.forEach(function (c) { var li = document.createElement('li'); li.textContent = c; l.appendChild(li); });
      $('[data-codes]').hidden = false; b.textContent = 'Refaire des codes';
      dire('Notez ces codes maintenant : ils ne seront plus affichés.', true);
    }).catch(encore));
    if (quoi === 'copier') navigator.clipboard.writeText(Array.from(page.querySelectorAll('.dv-codes li')).map(function (l) { return l.textContent; }).join('\n')).then(function () { dire('Codes copiés. Gardez-les hors de votre boîte e-mail.', true); }, function () { dire('Copie impossible. Notez-les à la main.'); });
  });
  page.addEventListener('submit', function (e) {
    if (e.target.hasAttribute('data-quitter')) return;
    e.preventDefault();
    var f = e.target, b = f.querySelector('button');
    dire('');
    occuper(b, poster('entrer', { moyen: f.dataset.moyen, code: f.querySelector('input').value }).then(entre));
  });
})();
