/*
 * PortfolioHub — application installable (PWA, 20/12/2026).
 * Enregistre le programme d'arrière-plan (/sw.js) et propose « Installer l'application » :
 *  - Chrome, Edge, Android : vraie fenêtre d'installation du navigateur (événement beforeinstallprompt) ;
 *  - iPhone / iPad (Safari) : Apple n'autorise pas l'installation directe → marche à suivre (Partager → Sur l'écran d'accueil) ;
 *  - autres navigateurs : marche à suivre générale, seulement depuis le lien « Installer l'application » (href="#installer").
 * Rien dans un cadre (démonstrations de l'accueil), rien une fois l'application installée. Texte inséré avec textContent.
 */
(function () {
  'use strict';
  if (window.__phInstaller || window.top !== window.self) { return; }
  window.__phInstaller = true;

  var CLE_INSTALLEE = 'ph_app_installee';
  var fermee = false;   // croix : masque la pastille sur cette page seulement
  var evt = null;
  var pastille = null;
  var installee = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;
  var ua = navigator.userAgent || '';
  var ios = /iPhone|iPad|iPod/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
  var safariIos = ios && /Safari/.test(ua) && !/CriOS|FxiOS|EdgiOS|OPiOS/.test(ua);

  if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === '127.0.0.1' || location.hostname === 'localhost')) {
    // Pas d'attente de « load » : sur l'accueil, les démonstrations chargent en continu et « load » peut ne jamais arriver.
    setTimeout(function () { navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {}); }, 800);
  }

  /* Application déjà installée, même si le site est ouvert dans un onglet du navigateur. */
  function retenir(oui) { try { if (oui) { localStorage.setItem(CLE_INSTALLEE, '1'); } else { localStorage.removeItem(CLE_INSTALLEE); } } catch (e) {} }
  if (installee) { retenir(true); }
  else { try { installee = localStorage.getItem(CLE_INSTALLEE) === '1'; } catch (e) {} }

  /* La pastille se place au-dessus de la barre du bas (menu, outils de l'éditeur) pour ne rien cacher. */
  function placer() {
    if (!pastille) { return; }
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
    pastille.style.bottom = (bas ? bas + 10 : 16) + 'px';
    pastille.style.display = document.querySelector('.phs-scrim.is-open') ? 'none' : '';
  }
  function el(tag, cls, txt) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (txt) { e.textContent = txt; } return e; }

  function styles() {
    if (document.getElementById('phInstStyle')) { return; }
    var s = el('style'); s.id = 'phInstStyle';
    s.textContent =
      '.phi-pill{position:fixed;left:16px;bottom:16px;z-index:890;display:flex;align-items:center;gap:10px;padding:8px 8px 8px 10px;border-radius:14px;background:#1f2430;color:#fff;box-shadow:0 10px 30px rgba(0,0,0,.25);font:500 14px/1.3 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;max-width:calc(100vw - 32px)}' +
      '.phi-pill img{width:30px;height:30px;border-radius:8px;flex:0 0 auto}' +
      '.phi-pill button{font:inherit;border:none;cursor:pointer}' +
      '.phi-go{background:#1230d6;color:#fff;padding:8px 14px;border-radius:10px;font-weight:600}' +
      '.phi-x{background:transparent;color:rgba(255,255,255,.7);width:30px;height:30px;border-radius:8px;font-size:18px;line-height:1}' +
      '.phi-x:hover{background:rgba(255,255,255,.1);color:#fff}' +
      '.phi-ov{position:fixed;inset:0;z-index:2147483001;background:rgba(15,18,26,.55);display:flex;align-items:flex-end;justify-content:center;padding:16px}' +
      '.phi-box{background:#fff;color:#1f2430;border-radius:18px;max-width:420px;width:100%;padding:22px 22px 18px;font:400 15px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;box-shadow:0 20px 60px rgba(0,0,0,.3)}' +
      '.phi-box h2{font-size:17px;margin:0 0 6px;display:flex;align-items:center;gap:10px}.phi-box h2 img{width:34px;height:34px;border-radius:9px}' +
      '.phi-box ol{margin:12px 0 16px;padding-left:20px}.phi-box li{margin:6px 0}' +
      '.phi-box button{width:100%;padding:12px;border:none;border-radius:12px;background:#1230d6;color:#fff;font:600 15px system-ui,sans-serif;cursor:pointer}' +
      '@media (min-width:640px){.phi-ov{align-items:center}}' +
      '@media (prefers-color-scheme:dark){.phi-box{background:#1b1e26;color:#eef0f5}}' +
      '@media print{.phi-pill,.phi-ov{display:none!important}}';
    document.head.appendChild(s);
  }

  function aide() {
    styles();
    var ov = el('div', 'phi-ov'); ov.setAttribute('role', 'dialog'); ov.setAttribute('aria-modal', 'true'); ov.setAttribute('aria-label', 'Installer l\'application');
    var b = el('div', 'phi-box');
    var h = el('h2'); var im = el('img'); im.src = '/img/app/icone-192.png'; im.alt = ''; h.appendChild(im); h.appendChild(document.createTextNode('Installer PortfolioHub'));
    b.appendChild(h);
    var etapes = safariIos
      ? ['Touchez le bouton Partager (le carré avec une flèche vers le haut), en bas ou en haut de Safari.', 'Choisissez « Sur l\'écran d\'accueil ».', 'Touchez « Ajouter » : l\'icône PortfolioHub apparaît sur votre écran d\'accueil.']
      : ios
        ? ['Ouvrez ce site dans Safari (Apple n\'autorise l\'installation que depuis Safari).', 'Touchez Partager, puis « Sur l\'écran d\'accueil ».']
        : ['Ouvrez le menu du navigateur (⋮ ou …).', 'Choisissez « Installer PortfolioHub », « Installer l\'application » ou « Ajouter à l\'écran d\'accueil ».', 'Validez : l\'application s\'ouvre ensuite depuis son icône, en plein écran.'];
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

  function installer() {
    if (evt) {
      var e = evt; evt = null;
      e.prompt();
      e.userChoice.then(function (c) { if (c && c.outcome === 'accepted') { installee = true; retenir(true); retirer(); } }).catch(function () {});
      return;
    }
    aide();
  }

  function retirer() { if (pastille) { pastille.remove(); pastille = null; } }

  function montrer() {
    if (pastille || installee || fermee) { return; }
    // Administration : pas de pastille. Le lien « Installer l'application » du menu reste disponible.
    if (/\/admin(\/|$)/.test(location.pathname)) { return; }
    styles();
    pastille = el('div', 'phi-pill'); pastille.setAttribute('role', 'region'); pastille.setAttribute('aria-label', 'Installer l\'application');
    var im = el('img'); im.src = '/img/app/icone-192.png'; im.alt = '';
    var go = el('button', 'phi-go', 'Installer l\'application'); go.type = 'button'; go.setAttribute('data-ph-libre', '');
    var x = el('button', 'phi-x', '×'); x.type = 'button'; x.setAttribute('aria-label', 'Fermer'); x.setAttribute('data-ph-libre', '');
    go.addEventListener('click', installer);
    x.addEventListener('click', function () { fermee = true; retirer(); });
    pastille.appendChild(im); pastille.appendChild(go); pastille.appendChild(x);
    document.body.appendChild(pastille);
    placer();
  }

  // Le navigateur propose l'installation : l'application n'est donc pas (ou plus) installée.
  window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); evt = e; installee = false; retenir(false); montrer(); });
  window.addEventListener('appinstalled', function () { installee = true; evt = null; retenir(true); retirer(); });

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
      if (l && l.length) { installee = true; retenir(true); retirer(); return; }
      montrer();
      setInterval(placer, 1000);
    });
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', pret); } else { pret(); }

  window.PHInstaller = { installer: installer, montrer: montrer };
})();
