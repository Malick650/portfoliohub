/*
 * COMPTE VISITEUR (D-040) — chargé seulement pour un compte visiteur (resources/views/user/partials/sidebar.php).
 * ────────────────────────────────────────────────────────────────────────────────────────────────
 *  • Bandeau discret « Vous travaillez sans compte » en haut de la page (masquable pour la session).
 *  • Fenêtre « Créez votre compte » :
 *      – quand le serveur répond 401 + X-PH-Need-Account (action réservée aux comptes : télécharger, partager, IA, paiement…),
 *        que l'appel passe par fetch ou XMLHttpRequest ;
 *      – quand on clique un lien vers une page réservée (impression, paramètres, statistiques…) ;
 *      – après un clic sur « Enregistrer » / « Publier » : l'enregistrement a bien lieu (sur le compte visiteur, rien n'est perdu),
 *        puis on propose de créer le compte pour le garder pour de bon.
 *  • « Créer un compte » / « Se connecter » ramènent ensuite sur la page en cours (?next=…) ; le travail est rattaché au compte.
 * Liste des pages ouvertes aux visiteurs : la même que App\Support\Visiteur::ALLOWED (partie « pages »).
 */
(function () {
  'use strict';
  var CFG = window.PH_GUEST || {}, BASE = CFG.base || '', doc = document;
  var OPEN = [/^\/utilisateur\/cv\/?$/, /^\/utilisateur\/cv\/\d+\/(edit|preview)$/, /^\/utilisateur\/cv\/preview-template\/[^/]+$/,
    /^\/utilisateur\/portfolios\/?$/, /^\/utilisateur\/portfolios\/\d+\/edit$/,
    /^\/utilisateur\/lettres\/?$/, /^\/utilisateur\/lettres\/\d+\/(edit|preview)$/, /^\/utilisateur\/lettres\/modele\/[a-z]+$/,
    /^\/utilisateur\/offres-emploi\/?$/, /^\/utilisateur\/social\/?$/, /^\/template\//];
  var SAVE = '#btnSaveTop, .btn-save-topbar, .btn-save-topbar-icon, #btnSaveMain, .btn-save, .btn-publish, .btn-publish-icon';

  function here() { return location.pathname.replace(BASE, '') + location.search; }
  function to(page) { return BASE + page + '?next=' + encodeURIComponent(here()); }
  function el(tag, cls, html) { var n = doc.createElement(tag); if (cls) { n.className = cls; } if (html != null) { n.innerHTML = html; } return n; }

  /* ── fenêtre ── */
  var ov = null, last = 0;
  var TXT = {
    need: ['Créez votre compte pour continuer', 'Cette action demande un compte. Il est gratuit et se crée en une minute : tout ce que vous avez déjà rempli y sera rattaché.'],
    save: ['Gardez votre travail pour de bon', 'Votre travail est gardé provisoirement sur cet appareil. Créez votre compte gratuit pour l’enregistrer définitivement, le retrouver partout et le télécharger.']
  };
  function open(kind, msg) {
    if (Date.now() - last < 1500 && ov && !ov.hidden) { return; }
    /* « Continuer sans compte » déjà choisi sur cet appareil : plus de rappel à chaque enregistrement. */
    if (kind === 'save') { try { if (localStorage.getItem('phg.non') === '1') { return; } } catch (e) { /* ignoré */ } }
    last = Date.now();
    var t = TXT[kind] || TXT.need;
    if (!ov) {
      ov = el('div', 'phg-ov'); ov.hidden = true;
      ov.innerHTML = '<div class="phg-dlg" role="dialog" aria-modal="true" aria-labelledby="phgTtl">'
        + '<span class="phg-ic" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/></svg></span>'
        + '<h2 id="phgTtl"></h2><p class="phg-txt"></p>'
        + '<div class="phg-acts"><a class="phg-btn phg-btn--primary" data-phg="signup">Créer mon compte gratuit</a><a class="phg-btn" data-phg="login">J’ai déjà un compte</a></div>'
        + '<button type="button" class="phg-later" data-phg="close">Continuer sans compte</button></div>';
      doc.body.appendChild(ov);
      ov.addEventListener('mousedown', function (e) { if (e.target === ov) { close(); } });
      ov.querySelector('[data-phg="close"]').addEventListener('click', function () { try { localStorage.setItem('phg.non', '1'); } catch (e) { /* ignoré */ } close(); });
    }
    ov.querySelector('#phgTtl').textContent = t[0];
    ov.querySelector('.phg-txt').textContent = kind === 'need' && msg ? msg : t[1];
    ov.querySelector('[data-phg="signup"]').href = to('/register');
    ov.querySelector('[data-phg="login"]').href = to('/login');
    ov.hidden = false;
    try { ov.querySelector('[data-phg="signup"]').focus({ preventScroll: true }); } catch (e) { /* ignoré */ }
  }
  function close() { if (ov) { ov.hidden = true; } }
  doc.addEventListener('keydown', function (e) { if (e.key === 'Escape') { close(); } });

  /* ── réponses du serveur « compte nécessaire » ── */
  /* Seulement après un geste de la personne : une demande faite toute seule par la page (rafraîchissement, compteur) n'ouvre jamais la fenêtre. */
  var geste = 0;
  ['click', 'keydown', 'submit'].forEach(function (n) { doc.addEventListener(n, function (e) { if (!(ov && ov.contains(e.target))) { geste = Date.now(); } }, true); });
  function voulu() { return Date.now() - geste < 1500; }
  function need(res) {
    if (!res || res.status !== 401 || !res.headers || res.headers.get('X-PH-Need-Account') !== '1') { return; }
    res.clone().json().then(function (d) { open('need', d && d.message); }, function () { open('need'); });
  }
  if (window.fetch) {
    var f0 = window.fetch;
    window.fetch = function () { var v = voulu(), p = f0.apply(this, arguments); if (v) { p.then(need, function () {}); } return p; };
  }
  if (window.XMLHttpRequest) {
    var send0 = XMLHttpRequest.prototype.send;
    XMLHttpRequest.prototype.send = function () {
      var x = this;
      if (voulu()) x.addEventListener('load', function () { try { if (x.status === 401 && x.getResponseHeader('X-PH-Need-Account') === '1') { open('need'); } } catch (e) { /* ignoré */ } });
      return send0.apply(x, arguments);
    };
  }

  /* ── clics : pages réservées, liens « créer un compte / se connecter », enregistrer ── */
  doc.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href]');
    if (a && (a.hasAttribute('data-ph-guest-signup') || a.hasAttribute('data-ph-guest-login'))) {
      a.href = to(a.hasAttribute('data-ph-guest-login') ? '/login' : '/register');
      return;
    }
    if (a && !e.ctrlKey && !e.metaKey && !e.shiftKey) {
      var u; try { u = new URL(a.getAttribute('href'), location.href); } catch (err) { u = null; }
      if (u && u.origin === location.origin) {
        var p = u.pathname.replace(BASE, '');
        if ((/^\/utilisateur\//.test(p) || /^\/template\//.test(p)) && !OPEN.some(function (r) { return r.test(p); })) {
          e.preventDefault(); e.stopPropagation(); open('need');
          return;
        }
      }
    }
    var s = e.target.closest && e.target.closest(SAVE);
    if (s) { setTimeout(function () { open('save'); }, 900); }
  }, true);

  /* ── bandeau ── */
  function banner() {
    try { if (sessionStorage.getItem('phg.banner') === '0') { return; } } catch (e) { /* ignoré */ }
    var host = doc.querySelector('.main') || doc.querySelector('main');
    if (!host || doc.querySelector('.le-app, .le-top')) { return; }   // éditeur de lettre plein écran : pas de bandeau (la fenêtre reste active)
    var b = el('div', 'phg-banner');
    b.setAttribute('role', 'note');
    b.innerHTML = '<span class="phg-banner-t"><b>Vous travaillez sans compte.</b> Votre travail est gardé sur cet appareil ; créez un compte gratuit pour l’enregistrer pour de bon.</span>'
      + '<a class="phg-btn phg-btn--primary phg-btn--sm" data-ph-guest-signup href="' + to('/register') + '">Créer un compte</a>'
      + '<a class="phg-btn phg-btn--sm" data-ph-guest-login href="' + to('/login') + '">Se connecter</a>'
      + '<button type="button" class="phg-x" aria-label="Masquer ce message">×</button>';
    b.querySelector('.phg-x').addEventListener('click', function () { b.remove(); try { sessionStorage.setItem('phg.banner', '0'); } catch (e) { /* ignoré */ } });
    host.insertBefore(b, host.firstChild);
  }
  if (doc.readyState === 'loading') { doc.addEventListener('DOMContentLoaded', banner); } else { banner(); }

  window.PHGuest = { open: open, close: close };
})();
