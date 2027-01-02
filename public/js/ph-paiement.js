/**
 * PORTFOLIOHUB — parcours de paiement commun (abonnement, portfolio, CV) — D-059
 * ─────────────────────────────────────────────────────────────────────────────
 * Une seule logique pour les trois pages de paiement :
 *   • LANCER : le serveur crée le paiement Moneroo… ou REPREND celui qui est encore ouvert (même lien, aucun doublon) ;
 *   • FENÊTRE : sur ordinateur, la page Moneroo s'ouvre dans une vraie fenêtre (3-D Secure des cartes), ouverte dès le clic
 *     pour ne pas être bloquée ; sur téléphone, dans le même onglet ;
 *   • CROIX / fenêtre fermée : le bouton redevient cliquable tout de suite, le serveur marque le paiement « Annulé »
 *     (sauf s'il a réussi) ; relancer reprend le même paiement ; une confirmation tardive est quand même prise en compte ;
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

  /** Application installée (D-071) : la référence est gardée au-delà de la page, le téléphone pouvant fermer l'application pendant le paiement. */
  var CLE_APP = 'ph-paiement-app';
  function estApplication() { return navigator.standalone === true || !!(window.matchMedia && window.matchMedia('(display-mode: standalone), (display-mode: minimal-ui)').matches); }
  function retenirApp(ref) {
    try {
      if (ref) { if (estApplication()) { localStorage.setItem(CLE_APP, JSON.stringify({ ref: ref, page: location.pathname, t: Date.now() })); } }
      else { localStorage.removeItem(CLE_APP); }
    } catch (e) {}
  }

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

  /** Page de paiement : uniquement chez Moneroo, en https (D-072). */
  function lienPaiement(a) {
    try { var u = new URL(a); return u.protocol === 'https:' && !u.username && /(^|\.)(moneroo\.io|fedapay\.com)$/.test(u.hostname) ? u.href : null; } catch (e) { return null; }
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
    var etat = { ref: null, lien: null, fenetre: null, veille: null, minuteur: null, debut: 0, fini: false, enVerif: false, derniereVerif: 0, occupe: false,
      etape: null, ouverteLe: 0, finRecue: false, abandonne: false, abandon: null };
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
    function afficherEtat(titre, texte) {   // texte seul : aucune action dans cette fenêtre
      var z = zone();
      if (!z) { return; }
      var t = z.querySelector('.pay-wait-title'), s = z.querySelector('.pay-wait-sub');
      if (t) { t.textContent = titre; }
      if (s) { s.textContent = texte; }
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
        (reprise ? 'Vous reprenez votre paiement là où vous l\'aviez laissé. ' : '') + 'Terminez-le (carte bancaire, Mobile Money…) dans la fenêtre Moneroo. Cette page se met à jour automatiquement. Fermer la fenêtre annule le paiement.');
    }
    // ── Téléphone : écran qui reste derrière la page Moneroo (application installée : elle s'ouvre par-dessus) ──
    function etatMobile() {
      afficherEtat('Paiement en attente',
        'Terminez votre paiement sur la page Moneroo ; la confirmation s\'affiche automatiquement. Si la page reste bloquée, fermez-la, fermez cette fenêtre puis relancez le paiement.');
    }

    // ── Fenêtre « paiement annulé » (même gabarit que la fenêtre de déconnexion) ──
    function avisAnnule(enCours) {
      retirerBandeau();
      var b = el('div', 'ph-pay-bandeau');
      var boite = el('div', 'ph-pay-dlg');
      boite.setAttribute('role', 'alertdialog');
      boite.setAttribute('aria-modal', 'true');
      boite.setAttribute('aria-label', 'Paiement annulé');
      var tete = el('div', 'ph-pay-dlg-tete');
      tete.appendChild(el('span', 'ph-pay-dlg-ic', '✕'));
      tete.appendChild(el('h2', '', 'Paiement annulé'));
      boite.appendChild(tete);
      boite.appendChild(el('p', 'ph-pay-bandeau-texte', enCours
        ? 'Paiement annulé sur le site. Si une demande de confirmation arrive sur votre téléphone, refusez-la : la valider débiterait votre compte.'
        : 'Votre paiement n\'a pas été terminé. Vous pouvez le relancer.'));
      var actions = el('div', 'ph-pay-dlg-actions');
      var relancer = bouton('Relancer', 'primary', function () { retirerBandeau(); lancer(); });
      actions.appendChild(relancer);
      actions.appendChild(bouton('Fermer', '', retirerBandeau));
      boite.appendChild(actions);
      b.appendChild(boite);
      b.addEventListener('keydown', function (e) { if (e.key === 'Escape') { retirerBandeau(); } });
      document.body.appendChild(b);
      relancer.focus({ preventScroll: true });
    }
    function retirerBandeau() { var b = document.querySelector('.ph-pay-bandeau'); if (b) { b.remove(); } }

    /**
     * Fermeture par le client : la page est libérée IMMÉDIATEMENT, puis le serveur met l'historique à jour.
     * seulementNonCommence : retour depuis Moneroo sans avoir rien lancé (ne touche pas un paiement en cours).
     */
    function annuler(seulementNonCommence) {
      if (!etat.ref || etat.fini) { return; }
      var ref = etat.ref;
      clearInterval(etat.veille);
      etat.veille = null;
      try { if (etat.fenetre && !etat.fenetre.closed) { etat.fenetre.close(); } } catch (e) {}
      etat.fenetre = null;
      etat.abandonne = true;
      retenirApp(null);
      memoriser();
      fermerModal();
      preparation(false);
      avisAnnule(etat.etape === 'pending');
      var corps = cfg.verifyBody(ref);
      corps.si_non_commence = !!seulementNonCommence;
      etat.abandon = postJson(cfg.abandonUrl || cfg.verifyUrl.replace(/verify$/, 'abandon'), corps).then(function (d) {
        if (!d || !d.success || etat.ref !== ref) { return; }
        if (d.payment_status === 'success' || d.payment_status === 'failed') { terminer(d.payment_status, d); }
        else if (d.payment_status === 'cancelled' && (d.en_cours || document.querySelector('.ph-pay-bandeau'))) { avisAnnule(!!d.en_cours); }   // ne rouvre pas une fenêtre déjà fermée
      }).catch(function () {}).then(function () { etat.abandon = null; });
    }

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
          // Fermée dès l'ouverture : certains navigateurs « perdent » la fenêtre, ce n'est pas un geste du client.
          if (Date.now() - etat.ouverteLe < 1500) { return; }
          // Fermée par la page de fin Moneroo : on laisse la vérification décider.
          if (etat.finRecue) { verifierMaintenant(true); return; }
          annuler(false);
        }
      }, 800);
    }
    function ouvrirFenetre(lien, dejaOuverte) {
      var w = dejaOuverte && !dejaOuverte.closed ? dejaOuverte : null;
      try {
        if (w) { w.location.href = lien; } else { w = window.open(lien, NOM_FENETRE, OPTIONS_FENETRE); }
      } catch (e) { w = null; }
      etat.fenetre = w;
      etat.ouverteLe = Date.now();
      etat.finRecue = false;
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
    function memoriser() {
      stocker(cleRef, JSON.stringify({ ref: etat.ref, lien: etat.lien, t: etat.debut, abandonne: etat.abandonne }));
    }
    function surveiller(ref, lien) {
      if (ref !== etat.ref) { etat.etape = null; etat.lien = null; }
      etat.ref = ref;
      if (lien) { etat.lien = lien; }
      etat.fini = false;
      etat.abandonne = false;
      etat.debut = Date.now();
      memoriser();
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
        if (d.etape) { etat.etape = d.etape; }
        if (d.retour_url) { etat.retourUrl = d.retour_url; }
        if (!etat.abandonne && d.etape && LIBELLES_ETAPE[d.etape]) { ligneEtape(LIBELLES_ETAPE[d.etape]); }
        if (d.payment_status === 'success' || d.payment_status === 'failed') { terminer(d.payment_status, d); }
        else if (parUtilisateur && !etat.abandonne) { ligneEtape('Paiement pas encore confirmé par Moneroo — terminez-le dans la fenêtre, la page se mettra à jour seule.'); }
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
      retenirApp(null);
      fermerModal();
      retirerBandeau();
      preparation(false);
      d = d || {};
      var message = d.message || 'Le paiement n\'a pas abouti. Vous pouvez réessayer.';
      // Retour à la page d'où le paiement a été lancé : la fenêtre de résultat s'affiche là-bas (ph-resultat.js).
      if (statut === 'success' && !d.recu) {   // confirmation arrivée par un autre chemin : on demande le reçu avant de partir
        postJson(cfg.verifyUrl, cfg.verifyBody(etat.ref)).then(function (x) { if (x) { d.recu = x.recu; d.retour_url = d.retour_url || x.retour_url; } })
          .catch(function () {}).then(function () { if (!retourner(statut, d, message)) { cfg.succes(d); } });
        return;
      }
      if (retourner(statut, d, message)) { return; }
      if (statut === 'success') { cfg.succes(d); ajouterRecu(d); }
      else { cfg.echec(message, d); }
    }

    // ── Reçu PDF dans la fenêtre « paiement réussi » (la page vient d'écrire son contenu dans #resultBox) ──
    function ajouterRecu(d) {
      var poser = function (recu) {
        var zone = document.querySelector('#resultBox .result-actions');
        if (!zone || !recu || !window.PHFacture || zone.querySelector('.ph-recu')) { return; }
        var b = el('button', 'btn-res primary ph-recu', 'Télécharger le reçu');
        b.type = 'button';
        b.addEventListener('click', function () { window.PHFacture(recu); });
        zone.insertBefore(b, zone.firstChild);
      };
      if (d.recu) { poser(d.recu); return; }
      if (!etat.ref) { return; }
      // Confirmation arrivée par un autre chemin (abandon tardif) : on demande le reçu au serveur.
      postJson(cfg.verifyUrl, cfg.verifyBody(etat.ref)).then(function (r) { if (r) { poser(r.recu); } }).catch(function () {});
    }

    /** Range le résultat puis ramène le client à sa page d'origine. false = impossible, on affiche sur place. */
    function retourner(statut, d, message) {
      var cible = adresseInterne(d.retour_url) || adresseInterne(etat.retourUrl) || retour;
      if (!cible || typeof cfg.resultat !== 'function') { return false; }
      var r = cfg.resultat(statut === 'success');
      if (statut !== 'success') {
        var annule = statut === 'cancelled';
        r = { titre: annule ? 'Paiement annulé' : 'Paiement échoué', texte: message, liens: [{ texte: annule ? 'Relancer' : 'Réessayer', href: location.pathname, fort: true }] };
      }
      r.statut = statut;
      r.recu = d.recu || null;
      r.t = Date.now();
      try { sessionStorage.setItem('ph-paiement-resultat', JSON.stringify(r)); } catch (e) { return false; }
      location.assign(cible);
      return true;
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
      retirerBandeau();
      var corps = cfg.initBody();
      corps.retour = retour;
      corps.fenetre = !mobile;
      corps.application = estApplication();
      // Attendre la fin d'une annulation en cours, pour qu'elle n'annule pas le paiement relancé.
      (etat.abandon || Promise.resolve()).then(function () { return postJson(cfg.initUrl, corps); }).then(function (d) {
        etat.occupe = false;
        if (!d || !d.success) {
          try { if (pre) { pre.close(); } } catch (e) {}
          preparation(false);
          cfg.echec((d && d.message) || 'Impossible de lancer le paiement.', { init: true });
          return;
        }
        if (d.redirect_url) { try { if (pre) { pre.close(); } } catch (e) {} location.href = adresseInterne((cfg.base || '') + d.redirect_url) || '/utilisateur/dashboard'; return; }
        if (d.payment_status === 'success') {
          try { if (pre) { pre.close(); } } catch (e) {}
          etat.ref = d.transaction_ref || etat.ref;
          etat.fini = false;
          terminer('success', d);
          return;
        }
        d.checkout_url = lienPaiement(d.checkout_url);
        if (!d.checkout_url) {
          try { if (pre) { pre.close(); } } catch (e) {}
          preparation(false);
          cfg.echec('Adresse de paiement refusée : elle ne vient pas de notre service de paiement.', { init: true });
          return;
        }
        surveiller(d.transaction_ref, d.checkout_url);
        if (mobile) {
          preparation(false);   // application installée : cette page reste ouverte, le bouton ne doit pas rester bloqué
          ouvrirModal();
          etatMobile();
          retenirApp(d.transaction_ref);
          location.href = d.checkout_url;
          return;
        }
        ouvrirModal();
        etatFenetreOuverte(!!d.reprise);
        ouvrirFenetre(d.checkout_url, pre);
        preparation(false);   // la fenêtre est ouverte : le bouton redevient cliquable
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
      if (estMobile()) { ouvrirModal(); etatMobile(); retenirApp(etat.ref); location.href = etat.lien; return; }
      ouvrirModal();
      etatFenetreOuverte(true);
      ouvrirFenetre(etat.lien, null);
      if (!etat.debut || Date.now() - etat.debut > DUREE_REPRISE) { etat.debut = Date.now(); }
      planifier();
    }

    /** Croix de la fenêtre « paiement en cours » : le paiement est annulé. */
    function masquer() {
      if (!etat.ref || etat.fini) { fermerModal(); preparation(false); return; }
      annuler(false);
    }

    /** Retour depuis Moneroo dans le même onglet (téléphone) ou sans page de départ ouverte. */
    function retourMoneroo(ref, cheminPropre) {
      if (cheminPropre) { try { history.replaceState(null, '', cheminPropre); } catch (e) {} }
      surveiller(ref, null);
      return verifierMaintenant(true).then(function (s) {
        if (s === 'cancelled' || (s === 'pending' && etat.etape === 'initiated')) {
          var enCours = etat.etape === 'pending';
          annuler(true);
          // Une demande encore en cours chez l'opérateur reste sur cette page (avertissement de ne pas la valider).
          if (!enCours) {
            (etat.abandon || Promise.resolve()).then(function () {
              if (!etat.fini) { retourner('cancelled', {}, 'Le paiement a été annulé ou n\'a pas été terminé.'); }
            });
          }
        }
        else if (s !== 'success' && s !== 'failed' && typeof cfg.attente === 'function') { cfg.attente({}); }
        return s;
      });
    }

    // ── Messages de la page de fin (même site uniquement) : ils déclenchent seulement une vérification serveur ──
    function surMessage(data) {
      if (!data || data.type !== 'ph-paiement-fin' || typeof data.ref !== 'string' || data.ref !== etat.ref) { return; }
      if (canal) { try { canal.postMessage({ type: 'ph-paiement-recu', ref: data.ref }); } catch (e) {} }
      etat.finRecue = true;
      verifierMaintenant(true).then(function (s) { if (s === 'pending' && etat.etape === 'initiated') { annuler(true); } });
    }
    window.addEventListener('message', function (e) { if (e.origin === location.origin) { surMessage(e.data); } });
    if (canal) { canal.onmessage = function (e) { if (e.data && e.data.type === 'ph-paiement-retour-app') { verifierMaintenant(false); return; } surMessage(e.data); }; }
    window.addEventListener('focus', function () { verifierMaintenant(false); });
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { verifierMaintenant(false); } });
    // Téléphone : retour arrière depuis Moneroo (page restaurée par le navigateur) = paiement abandonné.
    window.addEventListener('pageshow', function (e) { if (e.persisted) { etat.occupe = false; preparation(false); if (estMobile()) { if (estApplication() && etat.ref) { retourMoneroo(etat.ref); } else { annuler(false); } } } });

    // ── Rechargement de la page pendant un paiement : le suivi reprend tout seul ──
    (function reprendreSuivi() {
      var s = null, retourPaiement = /[?&](payment_return|paymentId)=/.test(location.search);
      try { s = JSON.parse(lire(cleRef) || 'null'); } catch (e) { s = null; }
      if (s && typeof s.ref === 'string' && /^[A-Za-z0-9_\-]{1,191}$/.test(s.ref) && Date.now() - (s.t || 0) < DUREE_REPRISE) {
        etat.ref = s.ref;
        etat.lien = lienPaiement(s.lien);
        etat.debut = s.t;
        etat.abandonne = !!s.abandonne;
        planifier();
        if (!retourPaiement && !etat.abandonne && estApplication()) { retourMoneroo(s.ref); }   // application rouverte : on vérifie d'abord, on n'annule que si rien n'a commencé
        else if (!retourPaiement && !etat.abandonne) { annuler(false); }   // page rouverte ou retour arrière sans avoir payé
      } else if (s) {
        stocker(cleRef, null);
      }
    })();

    return {
      lancer: lancer, reprendre: reprendre, masquer: masquer, annuler: annuler, verifierMaintenant: verifierMaintenant, retourMoneroo: retourMoneroo,
      retour: function () { return retour; }, ref: function () { return etat.ref; }, _etat: etat
    };
  }

  /**
   * Après la confirmation : bouton « Revenir où j'étais ». Aucun retour automatique : la fenêtre reste affichée
   * tant que la personne ne choisit pas (le temps de télécharger son reçu).
   * @param conteneur élément où ajouter le bloc ; url adresse interne renvoyée par le serveur
   */
  function proposerRetour(conteneur, url) {
    var cible = adresseInterne(url);
    if (!conteneur || !cible) { return; }
    var bloc = el('div', 'ph-pay-retour');
    var aller = el('a', 'btn-res secondary', 'Revenir où j\'étais');
    aller.href = cible;
    bloc.appendChild(aller);
    conteneur.appendChild(bloc);
  }

  window.PHPaiement = { creer: creer, proposerRetour: proposerRetour, retourOrigine: retourOrigine, _adresseInterne: adresseInterne, _estMobile: estMobile };
})();
