/* PortfolioHub : cloche de notification avec son (utilisateur et administration). */
(function () {
  'use strict';
  if (window.__phCloche || window.top !== window) return;
  window.__phCloche = 1;
  var admin = /^\/admin(\/|$)/.test(location.pathname);
  var page = admin ? '/admin/notifications' : '/utilisateur/notifications';
  var api = '/api' + page + '/count';
  var cle = 'ph-cloche-' + (admin ? 'admin' : 'user');
  /* Page de formulaire : pas d'icône (les messages et le son restent). */
  var formulaire = /\/edit$|\/(paiement|payer|payer_cv|service|parametres)(\/|$)/.test(location.pathname) || /[?&]nouveau=/.test(location.search);
  var relier = null;
  var ctx = null, enAttente = false, btn, pastille, prefs = {};

  function lire() { try { var v = localStorage.getItem(cle); return v === null ? null : +v; } catch (e) { return window[cle]; } }
  function ecrire(n) { window[cle] = n; try { localStorage.setItem(cle, n); } catch (e) {} }

  /* Carillon à deux notes, généré par le navigateur : aucun fichier audio. */
  function sonner() {
    if (prefs.son === false) { enAttente = false; vibrer(); return; }
    if (!ctx || ctx.state !== 'running') { enAttente = true; debloquer(); return; }
    enAttente = false;
    [[880, 0], [1318.5, 0.16]].forEach(function (note) {
      var o = ctx.createOscillator(), g = ctx.createGain(), t = ctx.currentTime + note[1];
      o.frequency.value = note[0];
      g.gain.setValueAtTime(0.0001, t);
      g.gain.exponentialRampToValueAtTime(0.35, t + 0.02);
      g.gain.exponentialRampToValueAtTime(0.0001, t + 0.5);
      o.connect(g); g.connect(ctx.destination);
      o.start(t); o.stop(t + 0.55);
    });
    vibrer();
  }
  function vibrer() { if (prefs.vibration !== false && navigator.vibrate) navigator.vibrate([120, 60, 120]); }

  function message(texte, url) {
    if (prefs.message === false) return;
    var a = document.createElement('a');
    a.className = 'ph-msg'; a.textContent = texte; a.href = url;
    a.style.cssText = 'position:fixed;z-index:902;left:12px;right:12px;top:calc(64px + env(safe-area-inset-top,0px));max-width:420px;margin:auto;padding:14px 16px;border-radius:12px;background:#171c2b;color:#fff;font:500 .875rem/1.4 Inter,system-ui,sans-serif;text-decoration:none;box-shadow:0 10px 30px rgba(0,0,0,.25)';
    document.body.appendChild(a);
    setTimeout(function () { a.remove(); }, 8000);
  }

  /* Paiements, offres, annonces : signale ce qui a augmenté ; rappels : une fois par jour. */
  function nouveautes(d) {
    var p = d.paiement || {};
    var textes = { paiements: [p.texte, p.url || page], offres: [(d.offre && d.offre.texte) || 'De nouvelles offres correspondent à votre profil.', '/utilisateur/offres-emploi'], annonces: ['Nouvelle annonce.', page] };
    try {
      var k = cle + '-' + d.uid, vu = JSON.parse(localStorage.getItem(k) || '{}'), sonne = false;
      Object.keys(d.ev || {}).forEach(function (t) {
        if (t in vu && d.ev[t] > vu[t]) { message(textes[t][0], textes[t][1]); sonne = true; }
        vu[t] = d.ev[t];
      });
      var jour = new Date().toDateString();
      if (d.rappels && d.rappels.length && vu.rappel !== jour) { message(d.rappels[0], '/utilisateur/dashboard'); vu.rappel = jour; sonne = true; }
      localStorage.setItem(k, JSON.stringify(vu));
      if (sonne) sonner();
      return sonne;
    } catch (e) {}
  }

  /* Administration : message à l'écran à chaque nouveau paiement réussi. */
  function paiementAdmin(d) {
    if (!d.dernier) return false;
    try {
      var k = cle + '-paiement', vu = localStorage.getItem(k);
      localStorage.setItem(k, d.dernier.id);
      if (vu === null || d.dernier.id <= +vu) return false;
      message(d.dernier.texte, page);
      sonner();
      return true;
    } catch (e) { return false; }
  }

  /* Les navigateurs n'autorisent le son qu'après un premier clic, toucher ou appui clavier. */
  function debloquer() {
    var A = window.AudioContext || window.webkitAudioContext;
    if (!A) return;
    ctx = ctx || new A();
    ctx.resume().then(function () { if (enAttente && ctx.state === 'running') sonner(); }).catch(function () {});
  }
  ['pointerdown', 'keydown', 'touchend'].forEach(function (e) { document.addEventListener(e, debloquer, { passive: true }); });

  function installer() {
    var css = document.createElement('style');
    css.textContent = '.ph-cl{position:relative}.ph-cl>*:not(svg):not(.ph-n){display:none!important}' +
      '.ph-n{position:absolute;top:-5px;right:-5px;min-width:18px;height:18px;padding:0 4px;border-radius:9px;background:#e5243b;color:#fff;font:700 .875rem/18px Inter,system-ui,sans-serif;text-align:center;box-sizing:border-box}' +
      '.ph-cl-f,.ph-cl-b{width:40px;height:40px;border-radius:12px;display:inline-flex;align-items:center;justify-content:center;background:#fff;color:#173dff;border:1px solid rgba(23,61,255,.18);flex:none}' +
      '.ph-cl-f{position:fixed;z-index:900;right:12px;top:calc(12px + env(safe-area-inset-top,0px));box-shadow:0 4px 14px rgba(0,0,0,.15)}' +
      'html[data-theme="dark"] .ph-cl-f,html[data-theme="dark"] .ph-cl-b{background:#0d0f14;color:#e5e7eb;border-color:rgba(255,255,255,.16)}';
    document.head.appendChild(css);
    if (formulaire && !admin) {
      btn = document.querySelector('#notifBtn') || document.createElement('a');
      btn.style.setProperty('display', 'none', 'important');
      pastille = document.createElement('span');
      return;
    }
    btn = document.querySelector('#notifBtn,#adminNotifBtn,a.topbar-btn[href$="' + page + '"]');
    if (!btn || !btn.getClientRects().length) {
      var zone = document.querySelector('.topbar-right');
      btn = document.createElement('a');
      btn.href = page; btn.title = 'Notifications'; btn.setAttribute('aria-label', 'Notifications');
      btn.innerHTML = '<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/></svg>';
      if (zone && zone.getClientRects().length) { btn.className = 'ph-cl-b'; zone.appendChild(btn); }
      else { btn.className = 'ph-cl-f'; document.body.appendChild(btn); }
    }
    btn.classList.add('ph-cl');
    pastille = document.createElement('span');
    pastille.className = 'ph-n'; pastille.hidden = true;
    btn.appendChild(pastille);
  }

  function verifier() {
    fetch(api, { cache: 'no-store', credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) {
        if (r.status === 503 && window.phAvis) window.phAvis('Le site est en maintenance. Gardez cette page ouverte : elle fonctionnera de nouveau dans quelques minutes.', true);
        return r.ok ? r.json() : null;
      })
      .then(function (d) {
        if (!d) return;
        if (window.phAvis) window.phAvis(d.avis);
        var n = +(admin ? d.total : d.count) || 0, avant = lire();
        pastille.textContent = n > 99 ? '99+' : n;
        pastille.hidden = !n;
        if (!btn.contains(pastille)) btn.appendChild(pastille);
        ecrire(n);
        prefs = d.prefs || {};
        veille(d);
        var deja = admin ? paiementAdmin(d) : nouveautes(d);
        if (!deja && avant !== null && avant !== undefined && n > avant) sonner();
      }).catch(function () {});
  }

  /* Notifications sur l'appareil : l'autorisation doit être demandée après un clic. */
  function push() {
    if (/iPhone|iPad|iPod/.test(navigator.userAgent) && !navigator.standalone && !window.PushManager) {
      message('Pour recevoir les notifications sur iPhone : Partager, puis « Sur l’écran d’accueil ».', page);
      return;
    }
    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !window.Notification || Notification.permission === 'denied') return;
    function abonner() {
      return Promise.all([navigator.serviceWorker.register('/sw.js').then(function () { return navigator.serviceWorker.ready; }),
        fetch('/api/push/cle', { credentials: 'same-origin' }).then(function (r) { return r.json(); })]).then(function (x) {
        var brut = atob(x[1].cle.replace(/-/g, '+').replace(/_/g, '/')), cleV = new Uint8Array(brut.length);
        for (var i = 0; i < brut.length; i++) cleV[i] = brut.charCodeAt(i);
        var opt = { userVisibleOnly: true, applicationServerKey: cleV };
        // abonnement laissé par une ancienne clé du site : le navigateur refuse le nouveau ; il est remplacé (D-169)
        return x[0].pushManager.subscribe(opt).catch(function () {
          return x[0].pushManager.getSubscription().then(function (v) { return v ? v.unsubscribe() : null; }).then(function () { return x[0].pushManager.subscribe(opt); });
        }).then(function (s) {
          return fetch('/api/push/abonner', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': x[1].csrf }, body: JSON.stringify({ url: s.endpoint }) }).then(function (r) { if (!r.ok) throw new Error('refus'); return s.endpoint; });
        });
      });
    }
    relier = abonner;
    if (Notification.permission === 'granted') { abonner().catch(function (e) { console.warn('push', e); }); return; }
    if (/\/edit$|[?&]nouveau=/.test(location.pathname + location.search)) return;   // jamais par-dessus les outils d'un éditeur : proposée sur les autres pages
    // Proposition discrète et refusable : « × » la masque 7 jours sur cet appareil.
    try { if (+localStorage.getItem('ph_push_non') > Date.now()) return; } catch (e) {}
    var b = document.createElement('div'), oui = document.createElement('button'), non = document.createElement('button');
    b.setAttribute('role', 'region'); b.setAttribute('aria-label', 'Notifications');
    b.style.cssText = 'position:fixed;z-index:880;left:12px;right:12px;margin:auto;width:fit-content;max-width:calc(100% - 24px);bottom:' + (innerWidth < 900 ? 'calc(140px + env(safe-area-inset-bottom,0px))' : '16px') + ';display:flex;align-items:center;border-radius:12px;background:#173dff;color:#fff;box-shadow:0 8px 24px rgba(0,0,0,.2)';
    oui.type = non.type = 'button'; oui.textContent = 'Activer les notifications sur cet appareil'; non.textContent = '×'; non.setAttribute('aria-label', 'Plus tard');
    oui.style.cssText = 'padding:11px 4px 11px 16px;border:0;background:none;color:#fff;font:600 .875rem Inter,system-ui,sans-serif;cursor:pointer';
    non.style.cssText = 'width:38px;height:38px;border:0;background:none;color:#fff;font:400 1.25rem/1 Inter,system-ui,sans-serif;cursor:pointer';
    oui.onclick = function () { b.remove(); Notification.requestPermission().then(function (r) { if (r === 'granted') abonner().catch(function () {}); }); };
    non.onclick = function () { b.remove(); try { localStorage.setItem('ph_push_non', Date.now() + 7 * 864e5); } catch (e) {} };
    b.appendChild(oui); b.appendChild(non);
    document.body.appendChild(b);
  }

  /* Abonné dont le plan cherche pour lui (D-087) : la recherche du soir ne sert que s'il est prévenu. Fenêtre claire, refusable, une fois tous les 3 jours. */
  var veilleVue = false;
  function veille(d) {
    if (veilleVue || admin || !d.veille || !('PushManager' in window) || !window.Notification || Notification.permission !== 'default') return;
    if (/\/edit$|[?&]nouveau=/.test(location.pathname + location.search)) return;
    try { if (+localStorage.getItem('ph_veille_non') > Date.now()) return; } catch (e) {}
    // une seule fenêtre à la fois : l'avis de sécurité, la visite guidée… d'abord ; celle-ci revient à la vérification suivante (D-095)
    if ([].some.call(document.querySelectorAll('dialog[open],[aria-modal=true]'), function (x) { return x.getClientRects().length && getComputedStyle(x).visibility !== 'hidden'; })) return;
    if (document.querySelector('.phv-p')) return;   // la visite guidée attend une réponse
    veilleVue = true;
    var bulle = document.querySelector('[role=region][aria-label=Notifications]'); if (bulle) bulle.remove();
    var f = document.createElement('dialog');
    f.setAttribute('aria-labelledby', 'phVeilleT');
    f.style.cssText = 'margin:auto;border:1px solid var(--border,transparent);border-radius:16px;padding:22px;max-width:380px;width:calc(100% - 32px);background:var(--surface,#fff);color:var(--text,#1f2430);font:400 .9375rem/1.5 Inter,system-ui,sans-serif;box-shadow:0 0 0 100vmax rgba(0,0,0,.6)';
    f.innerHTML = '<h2 id="phVeilleT" style="margin:0 0 8px;font-size:1.125rem;font-weight:600;color:inherit!important">On cherche pour vous, même la nuit</h2>' +
      '<p style="margin:0 0 16px">Votre abonnement utilise vos CV et vos recherches pour trouver de nouvelles offres. Activez les notifications pour être prévenu dès qu’une offre vous correspond.</p>' +
      '<button type="button" data-oui style="width:100%;min-height:46px;border:0;border-radius:10px;background:#173dff;color:#fff;font:600 .9375rem Inter,system-ui,sans-serif;cursor:pointer">Activer les notifications</button>' +
      '<button type="button" data-non style="width:100%;min-height:44px;margin-top:6px;border:0;background:none;color:var(--text-2,#5b6170);font:500 .875rem Inter,system-ui,sans-serif;cursor:pointer">Plus tard</button>';
    function fermer() { try { f.close(); } catch (e) {} f.remove(); }
    f.querySelector('[data-oui]').onclick = function () { fermer(); Notification.requestPermission().then(function (r) { if (r === 'granted') push(); }); };
    f.querySelector('[data-non]').onclick = function () { fermer(); try { localStorage.setItem('ph_veille_non', Date.now() + 3 * 864e5); } catch (e) {} };
    f.addEventListener('cancel', function () { f.querySelector('[data-non]').onclick(); });
    document.body.appendChild(f);
    if (f.showModal) f.showModal(); else fermer();
  }

  /* Paramètres, « Cet appareil » : l'état réel, et un essai reçu tout de suite (D-169). */
  window.phNotifs = {
    etat: function () {
      if (/iPhone|iPad|iPod/.test(navigator.userAgent) && !navigator.standalone && !window.PushManager) return 'iphone';
      if (!('serviceWorker' in navigator) || !('PushManager' in window) || !window.Notification) return 'impossible';
      return Notification.permission === 'denied' ? 'bloque' : Notification.permission === 'granted' ? 'actif' : 'inactif';
    },
    essai: function () {
      return Promise.resolve(Notification.permission === 'granted' ? 'granted' : Notification.requestPermission()).then(function (r) {
        if (r !== 'granted') throw new Error('refuse');
        if (!relier) push();
        return relier();
      }).then(function (url) {
        return fetch('/api/push/cle', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (c) {
          return fetch('/api/push/essai', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': c.csrf }, body: JSON.stringify({ url: url }) });
        });
      }).then(function (r) { return r.json(); }).then(function (d) { if (!d.success) throw new Error('envoi'); });
    }
  };

  function demarrer() { push(); debloquer(); installer(); verifier(); setInterval(function () { if (!document.hidden) { verifier(); } }, 5000); setInterval(function () { if (document.hidden) { verifier(); } }, 20000); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', demarrer); else demarrer();
})();
