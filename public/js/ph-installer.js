/*
 * PortfolioHub — application installable (PWA, 20/12/2026).
 * Enregistre le programme d'arrière-plan (/sw.js) et propose « Installer l'application » :
 *  - Chrome, Edge, Android : vraie fenêtre d'installation du navigateur (événement beforeinstallprompt) ;
 *  - iPhone / iPad : Apple n'autorise pas l'installation directe → marche à suivre (Partager → Sur l'écran d'accueil) ;
 *  - Safari sur Mac, Firefox sur ordinateur, navigateur intégré à WhatsApp ou Facebook : marche à suivre propre à chacun ;
 *  - autres navigateurs : marche à suivre générale, seulement depuis le lien « Installer l'application » (href="#installer").
 * Suivi (26/12/2026) : après l'accord, une fenêtre montre les étapes (accord donné, installation en cours, application installée).
 * Le navigateur ne communique aucun pourcentage : seulement « accepté » (userChoice) puis « installé » (appinstalled). Aucun chiffre inventé.
 * Rien dans un cadre (démonstrations de l'accueil), rien une fois l'application installée. Texte inséré avec textContent.
 */
(function () {
  'use strict';
  // Nom et logo : ceux de l'administration, donnés par la page (App\Http\Middleware\InjectLiveScript).
  var marque = document.querySelector('meta[name="apple-mobile-web-app-title"]'), icone = document.querySelector('link[rel="apple-touch-icon"]');
  var NOM = (marque && marque.content) || 'l\'application', ICONE = (icone && icone.getAttribute('href')) || '/marque/icone-192.png';
  if (window.__phInstaller || window.top !== window.self) { return; }
  window.__phInstaller = true;

  var CLE_INSTALLEE = 'ph_app_installee';
  var fermee = false;   // croix : masque la pastille sur cette page seulement
  var evt = null;
  var pastille = null;
  var suivi = null;     // fenêtre de suivi de l'installation
  var dedans = window.navigator.standalone === true || !!window.matchMedia && ['standalone', 'fullscreen', 'minimal-ui', 'window-controls-overlay'].some(function (m) { return window.matchMedia('(display-mode: ' + m + ')').matches; });   // page affichée dans l'application
  var installee = dedans;
  var CLE_CROIX = 'ph_app_plus_tard';
  var ua = navigator.userAgent || '';
  var ios = /iPhone|iPad|iPod/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
  var interne = /FBAN|FBAV|FB_IAB|Instagram|WhatsApp|Snapchat|musical_ly|TikTok|LinkedInApp|; wv\)/.test(ua);   // navigateur intégré à une autre application

  if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === '127.0.0.1' || location.hostname === 'localhost')) {
    // Pas d'attente de « load » : sur l'accueil, les démonstrations chargent en continu et « load » peut ne jamais arriver.
    setTimeout(function () { navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {}); }, 800);
  }

  /* Application rouverte après un paiement (D-071) : reprise sur la page du paiement, qui vérifie auprès du serveur. */
  if (installee && /[?&]source=application/.test(location.search)) {
    try {
      var pay = JSON.parse(localStorage.getItem('ph-paiement-app') || 'null');
      localStorage.removeItem('ph-paiement-app');
      if (pay && /^[A-Za-z0-9_-]{1,191}$/.test(pay.ref) && /^\/utilisateur\/(paiement\/\d+|payer(_cv)?\/[^\/?#]+)$/.test(pay.page) && Date.now() - pay.t < 1800000) {
        location.replace(pay.page + '?payment_return=1&paymentId=' + pay.ref);
        return;
      }
    } catch (e) {}
  }

  /* Registre du site (D-096) : seulement ce que le navigateur confirme. Un numéro au hasard désigne l'appareil. */
  function signaler(etat) {
    try {
      var id = localStorage.getItem('ph_app_appareil');
      if (!id) { id = window.crypto && crypto.randomUUID ? crypto.randomUUID() : 'xxxxxxxx-xxxx-4xxx-8xxx-xxxxxxxxxxxx'.replace(/x/g, function () { return Math.floor(Math.random() * 16).toString(16); }); localStorage.setItem('ph_app_appareil', id); }
      return window.fetch('/api/application', { method: 'POST', credentials: 'same-origin', keepalive: true, headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ etat: etat, appareil: id, tactile: navigator.maxTouchPoints > 1 }) })
        .then(function (r) { return r.ok ? r.json() : {}; }).catch(function () { return {}; });
    } catch (e) { return Promise.resolve({}); }
  }
  function unefois(cle, ms) { try { var v = +localStorage.getItem(cle) || 0; if (Date.now() - v < ms) { return false; } localStorage.setItem(cle, Date.now()); } catch (e) {} return true; }
  if (dedans && unefois('ph_app_vue', 1800000)) { signaler('ouverte'); }

  /* Application déjà installée, même si le site est ouvert dans un onglet du navigateur. */
  function retenir(oui) { try { if (oui) { localStorage.setItem(CLE_INSTALLEE, '1'); } else { localStorage.removeItem(CLE_INSTALLEE); } } catch (e) {} }
  if (installee) { retenir(true); }
  else { try { installee = localStorage.getItem(CLE_INSTALLEE) === '1'; } catch (e) {} }

  /* La pastille se place au-dessus de la barre du bas (menu, outils de l'éditeur) pour ne rien cacher. */
  var defile = 0;   // page en mouvement : mesurer maintenant ferait sauter le défilement, on attend la pause
  window.addEventListener('scroll', function () { defile = Date.now(); }, { passive: true, capture: true });
  function placer(tic) {
    if (!pastille || (tic === true && Date.now() - defile < 700)) { return; }
    var bas = 0;
    if (document.elementsFromPoint) {
      [0.1, 0.5, 0.9].forEach(function (x) {
        document.elementsFromPoint(window.innerWidth * x, window.innerHeight - 3).forEach(function (n) {
          for (; n && n !== document.body && n !== document.documentElement; n = n.parentElement) {
            if (n === pastille) { return; }
            var pos = window.getComputedStyle(n).position;
            if (pos === 'fixed' || pos === 'sticky') {
              var r = n.getBoundingClientRect();
              if (r.height > 0 && r.height < window.innerHeight * 0.3) { bas = Math.max(bas, window.innerHeight - r.top); }
              return;
            }
          }
        });
      });
    }
    // Éditeurs sur téléphone : au-dessus des boutons « Modèles » et « Voir », jamais dessous.
    if (window.innerWidth < 900) {
      document.querySelectorAll('#cvMpModels,#cvMpFab,.pfs-view-btn,#leDock').forEach(function (n) {
        var r = n.getBoundingClientRect();
        if (r.height > 0 && r.height < 120 && r.top > window.innerHeight * 0.6) { bas = Math.max(bas, window.innerHeight - r.top); }
      });
    }
    var b = (bas ? bas + 10 : 16) + 'px'; if (pastille.style.bottom !== b) { pastille.style.bottom = b; }
    pastille.style.display = document.querySelector('.phs-scrim.is-open' + (window.innerWidth < 900 ? ',.phv-p,dialog[open],[role=region][aria-label=Notifications]' : '')) ? 'none' : '';   // téléphone : une seule proposition à la fois
  }
  function el(tag, cls, txt) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (txt) { e.textContent = txt; } return e; }

  function styles() {
    if (document.getElementById('phInstStyle')) { return; }
    var s = el('style'); s.id = 'phInstStyle';
    s.textContent =
      '.phi-pill{position:fixed;left:16px;bottom:16px;z-index:890;display:flex;align-items:center;gap:10px;padding:8px 8px 8px 10px;border-radius:14px;background:#fff;color:#1a1a2c;border:2px solid #1534d6;box-shadow:0 10px 30px rgba(21,52,214,.22);font:500 .875rem/1.3 Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;max-width:calc(100vw - 32px)}' +
      '.phi-pill img{width:30px;height:30px;border-radius:8px;flex:0 0 auto}' +
      '.phi-pill button{font:inherit;border:none;cursor:pointer}' +
      '.phi-tour{width:20px;height:20px;border-radius:50%;border:2px solid rgba(72,100,240,.3);border-top-color:#4864f0;animation:phiTour .9s linear infinite}' +
      '.phi-go{background:#1230d6;color:#fff;padding:8px 14px;border-radius:10px;font-weight:600}' +
      '.phi-x{background:transparent;color:#5b5d6b;width:30px;height:30px;border-radius:8px;font-size:1.125rem;line-height:1}' +
      '.phi-x:hover{background:#eef1ff;color:#1534d6}' +
      '.phi-ov{position:fixed;inset:0;z-index:2147483001;background:rgba(15,18,26,.55);display:flex;align-items:flex-end;justify-content:center;padding:16px}' +
      '.phi-box{background:#fff;color:#1f2430;border-radius:18px;max-width:420px;width:100%;padding:22px 22px 18px;font:400 .9375rem/1.55 Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;box-shadow:0 20px 60px rgba(0,0,0,.3)}' +
      '.phi-box h2{font-size:1.0625rem;margin:0 0 6px;display:flex;align-items:center;gap:10px}.phi-box h2 img{width:34px;height:34px;border-radius:9px}' +
      '.phi-box ol{margin:12px 0 16px;padding-left:20px}.phi-box li{margin:6px 0}' +
      '.phi-box button{width:100%;padding:12px;border:none;border-radius:12px;background:#1230d6;color:#fff;font:600 .9375rem Inter,system-ui,sans-serif;cursor:pointer}' +
      '.phi-et{list-style:none;margin:16px 0;padding:0}.phi-box .phi-et li{display:flex;align-items:center;gap:12px;margin:0;padding:8px 0;opacity:.45}.phi-box .phi-et li.fait,.phi-box .phi-et li.encours{opacity:1}' +
      '.phi-et li::before{content:"";flex:0 0 auto;box-sizing:border-box;width:22px;height:22px;border-radius:50%;border:2px solid currentColor;font:700 .8125rem/20px Inter,system-ui,sans-serif;text-align:center}' +
      '.phi-et li.encours::before{border-color:rgba(72,100,240,.3);border-top-color:#4864f0;animation:phiTour .9s linear infinite}' +
      '.phi-et li.fait::before{content:"✓";background:#1230d6;border-color:#1230d6;color:#fff;line-height:18px}' +
      '.phi-barre{height:6px;border-radius:6px;background:rgba(72,100,240,.18);overflow:hidden}.phi-barre i{display:block;height:100%;width:35%;border-radius:6px;background:#4864f0;animation:phiVa 1.5s ease-in-out infinite}' +
      '.phi-fini .phi-barre i{width:100%;animation:none}.phi-note{margin:12px 0 16px;min-height:3em}' +
      '@keyframes phiTour{to{transform:rotate(360deg)}}@keyframes phiVa{0%{transform:translateX(-100%)}100%{transform:translateX(290%)}}' +
      '@media (prefers-reduced-motion:reduce){.phi-barre i{animation-duration:4s}}' +
      '@media (min-width:640px){.phi-ov{align-items:center}}' +
      'html[data-theme="dark"] .phi-box,html[data-theme="dark"] .phi-pill{background:#101218;color:#eef0f5}html[data-theme="dark"] .phi-x{color:#c3c7d2}' +   // thème choisi sur le site, pas celui de l'appareil
      '@media print{.phi-pill,.phi-ov{display:none!important}}';
    document.head.appendChild(s);
  }

  function aide() {
    styles();
    var ov = el('div', 'phi-ov'); ov.setAttribute('role', 'dialog'); ov.setAttribute('aria-modal', 'true'); ov.setAttribute('aria-label', 'Installer l\'application');
    var b = el('div', 'phi-box');
    var h = el('h2'); var im = el('img'); im.src = ICONE; im.alt = ''; h.appendChild(im); h.appendChild(document.createTextNode('Installer ' + NOM));
    b.appendChild(h);
    var android = /Android/.test(ua), firefox = /Firefox\//.test(ua), safariMac = /Macintosh/.test(ua) && !ios && /Safari/.test(ua) && !/Chrome|Chromium|Edg|OPR/.test(ua);
    var etapes = interne
      ? ['Vous êtes dans le navigateur d\'une autre application (WhatsApp, Facebook, Instagram…), qui ne permet pas l\'installation.', 'Ouvrez son menu (⋮ ou …) puis « Ouvrir dans ' + (ios ? 'Safari' : 'Chrome') + ' » ou « Ouvrir dans le navigateur ».', 'Touchez de nouveau « Installer l\'application ».']
      : ios
        ? ['Touchez le bouton Partager (le carré avec une flèche vers le haut).', 'Choisissez « Sur l\'écran d\'accueil » (faites défiler la liste si besoin). Absent ? Ouvrez ce site dans Safari.', 'Touchez « Ajouter » : l\'icône ' + NOM + ' apparaît sur votre écran d\'accueil.']
        : safariMac
          ? ['Dans la barre de menus, ouvrez « Fichier ».', 'Choisissez « Ajouter au Dock », puis « Ajouter ». Absent ? Ouvrez ce site dans Chrome ou Edge.']
          : firefox && !android
            ? ['Firefox ne permet pas d\'installer une application sur ordinateur.', 'Ouvrez ce site dans Chrome ou Edge, puis cliquez sur « Installer l\'application ».']
            : ['Ouvrez le menu du navigateur (⋮ ou …).', 'Choisissez « Installer ' + NOM + ' », « Installer l\'application » ou « Ajouter à l\'écran d\'accueil ».', 'Validez : l\'application s\'ouvre ensuite depuis son icône, en plein écran.'];
    b.appendChild(el('p', '', 'L\'application s\'ouvre depuis une icône, en plein écran, toujours à jour.'));
    var ol = el('ol'); etapes.forEach(function (t) { ol.appendChild(el('li', '', t)); }); b.appendChild(ol);
    var ok = el('button', '', 'J\'ai compris'); ok.type = 'button'; b.appendChild(ok);
    ov.appendChild(b);
    function fermer() { ov.remove(); document.removeEventListener('keydown', echap); }
    function echap(e) { if (e.key === 'Escape') { fermer(); } }
    ok.addEventListener('click', fermer);
    ov.addEventListener('click', function (e) { if (e.target === ov) { fermer(); } });
    document.addEventListener('keydown', echap);
    document.body.appendChild(ov);
    ok.focus();
  }

  /* Fenêtre de suivi : ouverte dès l'accord, terminée par l'événement « appinstalled » du navigateur. */
  function suivre() {
    if (suivi) { return; }
    styles();
    var android = /Android/.test(ua), debut = Date.now(), mode = '';
    var ov = el('div', 'phi-ov'), b = el('div', 'phi-box');
    ov.setAttribute('role', 'dialog'); ov.setAttribute('aria-modal', 'true'); ov.setAttribute('aria-label', 'Installation de l\'application');
    var h = el('h2'), im = el('img'), titre = el('span', '', 'Installation en cours…'); im.src = ICONE; im.alt = ''; h.appendChild(im); h.appendChild(titre);
    var barre = el('div', 'phi-barre'); barre.setAttribute('role', 'progressbar'); barre.setAttribute('aria-label', 'Installation en cours'); barre.appendChild(el('i'));
    var ol = el('ol', 'phi-et'), e1 = el('li', 'fait', 'Installation acceptée'), e2 = el('li', 'encours', 'Installation sur votre appareil'), e3 = el('li', '', 'Application prête');
    ol.appendChild(e1); ol.appendChild(e2); ol.appendChild(e3);
    var note = el('p', 'phi-note'); note.setAttribute('role', 'status');
    var ok = el('button', '', 'Continuer sur le site'); ok.type = 'button'; ok.setAttribute('data-ph-libre', '');
    [h, barre, ol, note, ok].forEach(function (x) { b.appendChild(x); });
    ov.appendChild(b); document.body.appendChild(ov); ok.focus();

    function dire(m, texte) { if (mode !== m) { mode = m; note.textContent = texte; } }
    function etat() {
      var s = (Date.now() - debut) / 1000;
      if (s < 25) { dire('debut', 'Cela prend de quelques secondes à une minute selon votre connexion. Gardez cette page ouverte.'); }
      else { dire('long', android
        ? 'C\'est plus long que d\'habitude. Regardez les notifications de votre téléphone, puis la liste de vos applications : ' + NOM + ' y est peut-être déjà.'
        : 'C\'est plus long que d\'habitude. Cherchez ' + NOM + ' dans vos applications : elle y est peut-être déjà.'); }
    }
    var minuteur = setInterval(etat, 1000); etat();
    // Fenêtre fermée avant la fin : le chargement reste visible en bas de l'écran jusqu'à la confirmation du navigateur.
    var petit = null;
    function fermer() {
      ov.remove(); document.removeEventListener('keydown', echap);
      if (mode === 'fini') { clearInterval(minuteur); suivi = null; return; }
      petit = pastille = el('div', 'phi-pill'); petit.setAttribute('role', 'status'); petit.appendChild(el('span', 'phi-tour')); petit.appendChild(el('span', '', 'Installation en cours…'));
      document.body.appendChild(petit); placer();
    }
    function echap(e) { if (e.key === 'Escape') { fermer(); } }
    ok.addEventListener('click', fermer); document.addEventListener('keydown', echap);
    suivi = {
      terminer: function () {
        if (Date.now() - debut < 1200) { setTimeout(suivi.terminer, 1200 - (Date.now() - debut)); return; }   // le temps de lire l'étape en cours
        clearInterval(minuteur);
        if (petit) { mode = 'fini'; petit.textContent = 'Application installée'; setTimeout(function () { petit.remove(); if (pastille === petit) { pastille = null; } suivi = null; }, 5000); return; } b.classList.add('phi-fini'); titre.textContent = 'Application installée';
        e2.className = 'fait'; e3.className = 'fait'; barre.setAttribute('aria-valuenow', '100'); barre.setAttribute('aria-label', 'Installation terminée');
        dire('fini', android ? 'Ouvrez-la avec l\'icône ' + NOM + ', sur votre écran d\'accueil ou dans la liste de vos applications.'
          : 'Ouvrez-la avec l\'icône ' + NOM + ', dans vos applications ou sur le bureau.');
        ok.textContent = 'Terminé';
      }
    };
  }

  function installer() {
    if (evt) {
      var e = evt; evt = null;
      e.prompt();
      e.userChoice.then(function (c) {
        // « accepté » n'est pas « installé » : l'application n'est retenue comme installée qu'à l'événement « appinstalled ».
        if (c && c.outcome === 'accepted') { retirer(); fermee = true; if (!installee) { suivre(); } }
      }).catch(function () {});
      return;
    }
    if (suivi) { return; }
    aide();
  }

  function lireCle(c) { try { return localStorage.getItem(c); } catch (e) { return null; } }
  function retirer() { if (pastille) { pastille.remove(); pastille = null; } }

  function montrer() {
    if (pastille || installee || fermee || window.__phSansPastille) { return; }
    // Administration : pas de pastille. Le lien « Installer l'application » du menu reste disponible.
    if (/\/admin(\/|$)/.test(location.pathname)) { return; }
    styles();
    pastille = el('div', 'phi-pill'); pastille.setAttribute('role', 'region'); pastille.setAttribute('aria-label', 'Installer l\'application');
    var im = el('img'); im.src = ICONE; im.alt = '';
    var go = el('button', 'phi-go', 'Installer l\'application'); go.type = 'button'; go.setAttribute('data-ph-libre', '');
    var x = el('button', 'phi-x', '×'); x.type = 'button'; x.setAttribute('aria-label', 'Fermer'); x.setAttribute('data-ph-libre', '');
    go.addEventListener('click', installer);
    x.addEventListener('click', function () { fermee = true; retirer(); try { localStorage.setItem(CLE_CROIX, Date.now() + 7 * 86400000); } catch (e) {} });
    pastille.appendChild(im); pastille.appendChild(go); pastille.appendChild(x);
    document.body.appendChild(pastille);
    placer();
  }

  // Le navigateur propose l'installation : l'application n'est donc pas (ou plus) installée.
  function proposer(e) {
    e.preventDefault(); if (dedans) { return; }
    var avant = false; try { avant = localStorage.getItem(CLE_INSTALLEE) === '1'; } catch (x) {}
    if (avant) { signaler('retiree'); }
    evt = e; installee = false; retenir(false);
    if (Date.now() >= (+lireCle(CLE_CROIX) || 0)) { montrer(); }   // croix : une semaine de calme, le lien du menu reste
  }
  window.addEventListener('beforeinstallprompt', proposer);
  window.addEventListener('appinstalled', function () { installee = true; evt = null; retenir(true); signaler('installee'); if (!suivi) { retirer(); suivre(); } suivi.terminer(); });

  // Liens « Installer l'application » (pied de page) : fenêtre du navigateur si possible, sinon marche à suivre.
  document.addEventListener('click', function (e) {
    var a = e.target && e.target.closest ? e.target.closest('a[href="#installer"]') : null;
    if (!a) { return; }
    e.preventDefault();
    if (installee) { return; }
    installer();
  });

  function pret() {
    if (installee) { document.querySelectorAll('a[href="#installer"]').forEach(function (a) { var li = a.hasAttribute('data-ph-installer') ? null : a.closest('li'); (li || a).style.display = 'none'; }); return; }
    var verif = navigator.getInstalledRelatedApps ? navigator.getInstalledRelatedApps() : Promise.resolve([]);
    verif.catch(function () { return []; }).then(function (l) {
      setInterval(function () { placer(true); }, 1000);
      if (evt) { return; }
      if (l && l.length) { installee = true; retenir(true); retirer(); if (unefois('ph_app_trouvee', 86400000)) { signaler('installee'); } return; }
      // Chrome, Edge, Samsung… annoncent eux-mêmes quand l'installation est possible. Silence = déjà installée ou impossible : pas de pastille (D-096).
      if ('onbeforeinstallprompt' in window && !interne) { return; }
      // iPhone, Safari, Firefox : le navigateur ne dit rien. Le site répond si ce compte a déjà ouvert l'application sur ce type d'appareil.
      if (Date.now() < (+lireCle(CLE_CROIX) || 0)) { return; }
      signaler('question').then(function (r) { if (r && r.installee) { installee = true; } else { montrer(); } });
    });
  }
  if (window.__phBip) { proposer(window.__phBip); window.__phBip = null; }   // arrivé avant le chargement de ce script
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', pret); } else { pret(); }

  window.PHInstaller = { installer: installer, montrer: montrer };
})();
