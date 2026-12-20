/**
 * PORTFOLIOHUB — parcours de paiement commun (abonnement, portfolio, CV) — D-059
 * ─────────────────────────────────────────────────────────────────────────────
 * Une seule logique pour les trois pages de paiement :
 *   • LANCER : le serveur crée le paiement Moneroo… ou REPREND celui qui est encore ouvert (même lien, aucun doublon) ;
 *   • FENÊTRE : sur ordinateur, la page Moneroo s'ouvre dans une vraie fenêtre (3-D Secure des cartes), ouverte dès le clic
 *     pour ne pas être bloquée ; sur téléphone, dans le même onglet ;
 *   • CROIX : fermer la fenêtre n'est jamais un échec — le serveur est interrogé, le paiement reste conservé et peut être
 *     REPRIS (même lien) ; la surveillance continue en arrière-plan, la page se met à jour seule ;
 *   • FIN : la page légère /utilisateur/paiement/fin prévient cette page (message du même site uniquement, ou canal
 *     BroadcastChannel) ; le message ne décide de rien : il déclenche une vérification par le serveur (qui interroge Moneroo) ;
 *   • RETOUR : après la confirmation, le client revient à la page d'où il est parti (adresse interne validée par le serveur).
 * Aucun texte venant du serveur n'est inséré comme HTML (textContent seulement).
 */
(function () {
  'use strict';

  var CANAL = 'ph-paiement';
  var NOM_FENETRE = 'monerooCheckout';
  var OPTIONS_FENETRE = 'width=480,height=760';
  var CLE_REF = 'ph-paiement-ref:';
  var CLE_RETOUR = 'ph-retour:';
  var DUREE_REPRISE = 30 * 60 * 1000;
  var INTERDITS = ['/utilisateur/paiement', '/utilisateur/payer', '/api/', '/webhooks/', '/logout', '/login', '/register', '/verify-email'];

  function estMobile() {
    var ua = navigator.userAgent || '';
    if (/Android|iPhone|iPad|iPod|Mobile|Opera Mini|IEMobile/i.test(ua)) { return true; }
    if (navigator.maxTouchPoints > 1 && /Macintosh/.test(ua)) { return true; }
    return !!(window.matchMedia && window.matchMedia('(max-width: 768px)').matches && window.matchMedia('(pointer: coarse)').matches);
  }

  /** Adresse interne acceptable (contrôle du navigateur ; le serveur refait le contrôle complet). */
  function adresseInterne(a) {
    if (typeof a !== 'string' || a.length === 0 || a.length > 500) { return null; }
    try {
      var u = new URL(a, location.origin);
      if (u.origin !== location.origin) { return null; }
      var p = u.pathname.toLowerCase();
      for (var i = 0; i < INTERDITS.length; i++) { if (p.indexOf(INTERDITS[i]) === 0) { return null; } }
      return u.pathname + u.search;
    } catch (e) { return null; }
  }

  function stocker(cle, val) { try { if (val === null) { sessionStorage.removeItem(cle); } else { sessionStorage.setItem(cle, val); } } catch (e) {} }
  function lire(cle) { try { return sessionStorage.getItem(cle); } catch (e) { return null; } }

  /**
   * Page d'origine du client, retenue dès son arrivée sur la page de paiement :
   * ?retour=… donné par la page qui y mène, sinon la page précédente du même site.
   */
  function retourOrigine() {
    var cle = CLE_RETOUR + location.pathname;
    var q = null;
    try { q = new URLSearchParams(location.search).get('retour'); } catch (e) { q = null; }
    var v = adresseInterne(q);
    if (v) { stocker(cle, v); return v; }
    var deja = lire(cle);
    if (deja) { return deja; }
    if (document.referrer) {
      v = adresseInterne(document.referrer);
      if (v) { stocker(cle, v); return v; }
    }
    return null;
  }

  function el(tag, cls, texte) {
    var e = document.createElement(tag);
    if (cls) { e.className = cls; }
    if (texte !== undefined && texte !== null) { e.textContent = texte; }
    return e;
  }

  function bouton(texte, cls, action) {
    var b = el('button', 'btn-sm' + (cls ? ' ' + cls : ''), texte);
    b.type = 'button';
    b.addEventListener('click', action);
    return b;
  }

  var LIBELLES_ETAPE = {
    initiated: 'Paiement initié — choisissez votre moyen de paiement dans la fenêtre Moneroo.',
    pending: 'Paiement en cours — validez-le sur votre téléphone ou dans la fenêtre si on vous le demande.'
  };

  /**
   * @param cfg {
   *   base, initUrl, verifyUrl, initBody(): objet, verifyBody(ref): objet,
   *   succes(data), echec(message, data), attente(data)   ← affichages propres à la page,
   *   bouton: '#btnPay', modal: '#payModal', boutonPreparation(actif)
   * }
   */
  function creer(cfg) {
    var etat = { ref: null, lien: null, fenetre: null, veille: null, minuteur: null, debut: 0, fini: false, enVerif: false, derniereVerif: 0, occupe: false };
    var cleRef = CLE_REF + location.pathname;
    var retour = retourOrigine();
    var modal = document.querySelector(cfg.modal || '#payModal');
    var canal = null;
    try { canal = new BroadcastChannel(CANAL); } catch (e) { canal = null; }

    function url(chemin) { return (cfg.base || '') + chemin; }

    function postJson(chemin, corps) {
      return fetch(url(chemin), { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(corps) })
        .then(function (r) { return r.json(); });
    }

    // ── Fenêtre « paiement en cours » (états affichés sans HTML venant du serveur) ──
    function zone() { return modal ? modal.querySelector('.pay-wait') : null; }
    function afficherEtat(titre, texte, actions) {
      var z = zone();
      if (!z) { return; }
      var t = z.querySelector('.pay-wait-title'), s = z.querySelector('.pay-wait-sub'), a = z.querySelector('.pay-wait-actions');
      if (t) { t.textContent = titre; }
      if (s) { s.textContent = texte; }
      if (a) { a.textContent = ''; actions.forEach(function (b) { a.appendChild(b); }); }
      var sp = z.querySelector('.pay-wait-spinner');
      if (sp) { sp.style.display = titre.indexOf('non terminé') > -1 ? 'none' : ''; }
    }
    function ligneEtape(texte) {
      var z = zone();
      if (!z) { return; }
      var l = z.querySelector('.ph-pay-etape');
      if (!l) { l = el('div', 'ph-pay-etape'); l.setAttribute('aria-live', 'polite'); z.appendChild(l); }
      l.textContent = texte || '';
      var b = document.querySelector('.ph-pay-bandeau-texte');
      if (b && texte) { b.textContent = texte; }
    }
    function ouvrirModal() { if (modal) { modal.classList.add('open'); } retirerBandeau(); }
    function fermerModal() { if (modal) { modal.classList.remove('open'); } }

    function etatFenetreOuverte(reprise) {
      afficherEtat(reprise ? 'Paiement repris' : 'Fenêtre de paiement ouverte',
        (reprise ? 'Vous reprenez votre paiement là où vous l\'aviez laissé. ' : '') + 'Terminez-le (carte bancaire, Mobile Money…) dans la fenêtre Moneroo. Cette page se met à jour automatiquement.',
        [bouton('Rouvrir la fenêtre', '', function () { reprendre(); }), bouton('J\'ai terminé mon paiement', 'primary', function () { verifierMaintenant(true); })]);
    }
    function etatInterrompu() {
      afficherEtat('Paiement non terminé',
        'La fenêtre de paiement a été fermée avant la fin. Votre paiement est conservé : reprenez-le là où vous en étiez. Si vous avez déjà payé, la confirmation arrivera ici automatiquement.',
        [bouton('Reprendre le paiement', 'primary', function () { reprendre(); }), bouton('J\'ai payé, vérifier', '', function () { verifierMaintenant(true); }), bouton('Fermer', '', function () { masquer(); })]);
    }

    // ── Bandeau discret quand la fenêtre est masquée mais le paiement toujours ouvert ──
    function bandeau() {
      if (etat.fini || !etat.ref || document.querySelector('.ph-pay-bandeau')) { return; }
      var b = el('div', 'ph-pay-bandeau');
      b.setAttribute('role', 'status');
      b.appendChild(el('span', 'ph-pay-bandeau-texte', 'Paiement non terminé — il reste conservé.'));
      b.appendChild(bouton('Reprendre', 'primary', function () { reprendre(); }));
      b.appendChild(bouton('Vérifier', '', function () { verifierMaintenant(true); }));
      document.body.appendChild(b);
    }
    function retirerBandeau() { var b = document.querySelector('.ph-pay-bandeau'); if (b) { b.remove(); } }

    function preparation(actif) { if (typeof cfg.boutonPreparation === 'function') { cfg.boutonPreparation(actif); } }

    // ── Fenêtre Moneroo ──
    function surveillerFenetre() {
      clearInterval(etat.veille);
      etat.veille = setInterval(function () {
        var w = etat.fenetre;
        if (w && w.closed) {
          clearInterval(etat.veille);
          etat.veille = null;
          etat.fenetre = null;
          verifierMaintenant(false).then(function (s) { if (s !== 'success' && s !== 'failed' && !etat.fini) { ouvrirModal(); etatInterrompu(); } });
        }
      }, 800);
    }
    function ouvrirFenetre(lien, dejaOuverte) {
      var w = dejaOuverte && !dejaOuverte.closed ? dejaOuverte : null;
      try {
        if (w) { w.location.href = lien; } else { w = window.open(lien, NOM_FENETRE, OPTIONS_FENETRE); }
      } catch (e) { w = null; }
      etat.fenetre = w;
      var fb = modal ? modal.querySelector('#payWaitFallback') : null;
      if (!w) {
        if (fb) {
          fb.textContent = 'Votre navigateur a bloqué la fenêtre de paiement. Autorisez les fenêtres surgissantes pour ce site, ou ';
          var a = el('a', '', 'ouvrez le paiement ici');
          a.href = lien; a.target = '_blank'; a.rel = 'opener';
          fb.appendChild(a); fb.appendChild(document.createTextNode('.'));
          fb.style.display = '';
        }
        return false;
      }
      if (fb) { fb.style.display = 'none'; }
      try { w.focus(); } catch (e) {}
      surveillerFenetre();
      return true;
    }

    // ── Vérification par le serveur, de plus en plus espacée (3 s la 1re minute, 5 s jusqu'à 5 min, 15 s jusqu'à 30 min) ──
    function prochainDelai() {
      var t = Date.now() - etat.debut;
      if (t < 60000) { return 3000; }
      if (t < 300000) { return 5000; }
      if (t < DUREE_REPRISE) { return 15000; }
      return 0;
    }
    function planifier() {
      clearTimeout(etat.minuteur);
      if (etat.fini || !etat.ref) { return; }
      var d = prochainDelai();
      if (!d) { return; }
      etat.minuteur = setTimeout(function () { verifierMaintenant(false).then(planifier); }, d);
    }
    function surveiller(ref, lien) {
      etat.ref = ref;
      if (lien) { etat.lien = lien; }
      etat.fini = false;
      if (!etat.debut) { etat.debut = Date.now(); }
      stocker(cleRef, JSON.stringify({ ref: ref, lien: etat.lien, t: Date.now() }));
      planifier();
    }

    function verifierMaintenant(parUtilisateur) {
      if (!etat.ref || etat.fini) { return Promise.resolve(null); }
      if (etat.enVerif || (!parUtilisateur && Date.now() - etat.derniereVerif < 1500)) { return Promise.resolve(null); }
      etat.enVerif = true;
      etat.derniereVerif = Date.now();
      return postJson(cfg.verifyUrl, cfg.verifyBody(etat.ref)).then(function (d) {
        etat.enVerif = false;
        if (!d || !d.success) { return null; }
        if (d.etape && LIBELLES_ETAPE[d.etape]) { ligneEtape(LIBELLES_ETAPE[d.etape]); }
        if (d.payment_status === 'success' || d.payment_status === 'failed') { terminer(d.payment_status, d); }
        else if (parUtilisateur) { ligneEtape('Paiement pas encore confirmé par Moneroo — terminez-le dans la fenêtre, la page se mettra à jour seule.'); }
        return d.payment_status || null;
      }).catch(function () { etat.enVerif = false; return null; });
    }

    function terminer(statut, d) {
      if (etat.fini) { return; }
      etat.fini = true;
      clearTimeout(etat.minuteur);
      clearInterval(etat.veille);
      try { if (etat.fenetre && !etat.fenetre.closed) { etat.fenetre.close(); } } catch (e) {}
      etat.fenetre = null;
      stocker(cleRef, null);
      fermerModal();
      retirerBandeau();
      preparation(false);
      if (statut === 'success') { cfg.succes(d || {}); }
      else { cfg.echec((d && d.message) || 'Le paiement n\'a pas abouti. Vous pouvez réessayer.', d || {}); }
    }

    // ── Actions ──
    function lancer() {
      if (etat.occupe) { return; }
      etat.occupe = true;
      var mobile = estMobile();
      // Fenêtre ouverte DANS le clic (sinon bloquée par le navigateur), remplie dès que le serveur répond.
      var pre = null;
      if (!mobile) {
        try { pre = window.open('', NOM_FENETRE, OPTIONS_FENETRE); } catch (e) { pre = null; }
        try { if (pre && pre.document && pre.document.body && !pre.document.body.childNodes.length) { pre.document.title = 'Paiement sécurisé'; pre.document.body.textContent = 'Préparation de votre paiement sécurisé…'; } } catch (e) {}
      }
      preparation(true);
      var corps = cfg.initBody();
      corps.retour = retour;
      corps.fenetre = !mobile;
      postJson(cfg.initUrl, corps).then(function (d) {
        etat.occupe = false;
        if (!d || !d.success) {
          try { if (pre) { pre.close(); } } catch (e) {}
          preparation(false);
          cfg.echec((d && d.message) || 'Impossible de lancer le paiement.', { init: true });
          return;
        }
        if (d.redirect_url) { try { if (pre) { pre.close(); } } catch (e) {} location.href = (cfg.base || '') + d.redirect_url; return; }
        if (d.payment_status === 'success') {
          try { if (pre) { pre.close(); } } catch (e) {}
          etat.ref = d.transaction_ref || etat.ref;
          terminer('success', d);
          return;
        }
        surveiller(d.transaction_ref, d.checkout_url);
        if (mobile) { location.href = d.checkout_url; return; }
        ouvrirModal();
        etatFenetreOuverte(!!d.reprise);
        ouvrirFenetre(d.checkout_url, pre);
      }).catch(function () {
        etat.occupe = false;
        try { if (pre) { pre.close(); } } catch (e) {}
        preparation(false);
        cfg.echec('Erreur réseau. Veuillez réessayer.', { init: true });
      });
    }

    /** Reprendre : même lien si on le connaît (fenêtre rouverte dans le clic), sinon le serveur retrouve le paiement ouvert. */
    function reprendre() {
      if (etat.fini) { return; }
      if (!etat.lien) { lancer(); return; }
      if (estMobile()) { location.href = etat.lien; return; }
      ouvrirModal();
      etatFenetreOuverte(true);
      ouvrirFenetre(etat.lien, null);
      if (!etat.debut || Date.now() - etat.debut > DUREE_REPRISE) { etat.debut = Date.now(); }
      planifier();
    }

    /** Croix de la fenêtre « paiement en cours » : on masque, le paiement reste suivi (bandeau « Reprendre »). */
    function masquer() {
      fermerModal();
      if (!etat.ref || etat.fini) { return; }
      verifierMaintenant(true).then(function (s) { if (s !== 'success' && s !== 'failed') { bandeau(); } });
    }

    /** Retour depuis Moneroo dans le même onglet (téléphone) ou sans page de départ ouverte. */
    function retourMoneroo(ref, cheminPropre) {
      if (cheminPropre) { try { history.replaceState(null, '', cheminPropre); } catch (e) {} }
      etat.debut = Date.now();
      surveiller(ref, null);
      return verifierMaintenant(true).then(function (s) {
        if (s !== 'success' && s !== 'failed' && typeof cfg.attente === 'function') { cfg.attente({}); }
        return s;
      });
    }

    // ── Messages de la page de fin (même site uniquement) : ils déclenchent seulement une vérification serveur ──
    function surMessage(data) {
      if (!data || data.type !== 'ph-paiement-fin' || typeof data.ref !== 'string' || data.ref !== etat.ref) { return; }
      if (canal) { try { canal.postMessage({ type: 'ph-paiement-recu', ref: data.ref }); } catch (e) {} }
      verifierMaintenant(true);
    }
    window.addEventListener('message', function (e) { if (e.origin === location.origin) { surMessage(e.data); } });
    if (canal) { canal.onmessage = function (e) { surMessage(e.data); }; }
    window.addEventListener('focus', function () { verifierMaintenant(false); });
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { verifierMaintenant(false); } });
    window.addEventListener('pageshow', function (e) { if (e.persisted) { etat.occupe = false; preparation(false); } });

    // ── Rechargement de la page pendant un paiement : le suivi reprend tout seul ──
    (function reprendreSuivi() {
      var s = null;
      try { s = JSON.parse(lire(cleRef) || 'null'); } catch (e) { s = null; }
      if (s && typeof s.ref === 'string' && /^[A-Za-z0-9_\-]{1,191}$/.test(s.ref) && Date.now() - (s.t || 0) < DUREE_REPRISE) {
        etat.lien = typeof s.lien === 'string' && s.lien.indexOf('https://') === 0 ? s.lien : null;
        etat.debut = s.t;
        surveiller(s.ref, etat.lien);
        verifierMaintenant(false).then(function (st) { if (st !== 'success' && st !== 'failed') { bandeau(); } });
      } else if (s) {
        stocker(cleRef, null);
      }
    })();

    return {
      lancer: lancer, reprendre: reprendre, masquer: masquer, verifierMaintenant: verifierMaintenant, retourMoneroo: retourMoneroo,
      retour: function () { return retour; }, ref: function () { return etat.ref; }, _etat: etat
    };
  }

  /**
   * Après la confirmation : bouton « Revenir … » et retour automatique après quelques secondes (annulable).
   * @param conteneur élément où ajouter le bloc ; url adresse interne renvoyée par le serveur
   */
  function proposerRetour(conteneur, url, base, secondes) {
    var cible = adresseInterne(url);
    if (!conteneur || !cible) { return; }
    var n = secondes || 5;
    var bloc = el('div', 'ph-pay-retour');
    var texte = el('p', 'ph-pay-retour-texte', 'Retour à votre page dans ' + n + ' s…');
    var aller = el('a', 'btn-res primary', 'Revenir où j\'étais');
    aller.href = cible;
    var rester = el('button', 'btn-res secondary', 'Rester sur cette page');
    rester.type = 'button';
    var minuteur = setInterval(function () {
      n--;
      if (n <= 0) { clearInterval(minuteur); location.href = cible; return; }
      texte.textContent = 'Retour à votre page dans ' + n + ' s…';
    }, 1000);
    rester.addEventListener('click', function () { clearInterval(minuteur); texte.textContent = 'Vous restez sur cette page.'; rester.remove(); });
    bloc.appendChild(texte); bloc.appendChild(aller); bloc.appendChild(rester);
    conteneur.appendChild(bloc);
  }

  window.PHPaiement = { creer: creer, proposerRetour: proposerRetour, retourOrigine: retourOrigine, _adresseInterne: adresseInterne, _estMobile: estMobile };
})();
