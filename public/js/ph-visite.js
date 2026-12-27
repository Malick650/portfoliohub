/*
 * Visites guidées selon la page (D-084).
 * Chaque page a SA visite : les étapes montrent les vrais boutons de l'écran, et le texte s'adapte au contenu du compte
 * (liste vide ou non, ordinateur ou téléphone). Une étape dont l'élément n'est pas affiché est sautée.
 * Lancement : tout élément [data-ph-visite] (menu « Aide »), ou la proposition faite à la première venue sur une page.
 * Ajouter une page : une entrée dans PAGES. Étape : { s: 'repères CSS, du plus précis au plus général', t: titre, x: texte ou fonction, si: condition }.
 */
(function () {
  'use strict';
  if (window.phVisite) { return; }

  var $ = function (s) { return document.querySelector(s); };
  function telephone() { return innerWidth < 900; }
  function nombre(s) { return document.querySelectorAll(s).length; }
  /** Vrai si une liste de documents (CV, portfolios, lettres) contient au moins un document. */
  function aDesDocuments() { return nombre('.cvl button[aria-label^="Plus d"]') > 0; }

  var MENU = { s: '.phs-bar, .phs nav, .phs', t: 'Votre menu',
    x: function () { return telephone() ? 'Passez d’un outil à l’autre avec cette barre. « Menu » ouvre le reste : statistiques, abonnement, paramètres, aide.' : 'Tous vos outils sont ici. Votre nom, en bas, ouvre les paramètres, le mode sombre et l’aide.'; } };
  var CLOCHE = { s: '#notifBtn, .topbar .ph-cl', t: 'Vos notifications', x: 'Messages du support, paiements, nouvelles offres : le nombre change tout seul, sans recharger la page.' };

  function liste(quoi, nouveau, menu) {
    return [
      { s: '.cvl .phb--primary[href], .cvl button.phb--primary, a.phb--primary, button.phb--primary', t: nouveau, x: function () { return aDesDocuments() ? 'Ajoutez-en un autre quand vous voulez, par exemple un par type de poste.' : 'Commencez ici : choisissez un modèle, puis remplissez-le. L’enregistrement est automatique.'; } },
      { s: '.cvl-search-input', t: 'Retrouver vite', x: 'Tapez quelques lettres du nom : la liste se réduit pendant que vous écrivez.', si: aDesDocuments },
      { s: '.cvl button[aria-label^="Plus d"]', t: 'Tout faire depuis la liste', x: menu, si: aDesDocuments },
      MENU
    ];
  }

  var PAGES = [
    { re: /^\/utilisateur\/dashboard\/?$/, nom: 'le tableau de bord', etapes: [
      { s: '#ph-react-dashboard, #statPortfolios', t: 'Vos documents en un coup d’œil', x: 'Le nombre de vos portfolios, CV et lettres. Il suit ce que vous faites, même depuis un autre appareil.' },
      { s: '.create-cta-card, #phsFab', t: 'Créer un document', x: function () { return telephone() ? 'Touchez « + » pour créer un CV, un portfolio ou une lettre.' : 'Lancez un nouveau portfolio en un clic.'; } },
      { s: '.dm-row', t: 'Reprendre où vous en étiez', x: 'Vos derniers documents modifiés : un clic rouvre l’éditeur.' },
      { s: 'a.btn-sm.outline[href*="abonnement"], a[href*="/utilisateur/abonnement"].btn-sm', t: 'Votre formule', x: 'Voyez ce que comprend votre abonnement et changez-en si besoin.' },
      CLOCHE, MENU
    ] },
    { re: /^\/utilisateur\/cv\/?$/, nom: 'vos CV', etapes: liste('CV', 'Créer un CV', 'Renommer, dupliquer, partager, télécharger ou supprimer. Un CV supprimé disparaît aussitôt, y compris de son lien public.') },
    { re: /^\/utilisateur\/portfolios\/?$/, nom: 'vos portfolios', etapes: liste('portfolio', 'Créer un portfolio', 'Modifier, partager le lien, publier ou supprimer. Un portfolio supprimé disparaît aussitôt de son lien public.') },
    { re: /^\/utilisateur\/lettres\/?$/, nom: 'vos lettres', etapes: liste('lettre', 'Écrire une lettre', 'Renommer, dupliquer, partager, télécharger ou supprimer votre lettre.') },
    { re: /^\/utilisateur\/cv\/\d+\/edit\/?$/, nom: 'l’éditeur de CV', etapes: [
      { s: '.cvi-pick', t: 'Gagner du temps', x: 'Vous avez déjà un CV ? Importez-le : ses informations remplissent le formulaire, vous n’avez plus qu’à vérifier.' },
      { s: '.cvo-btn', t: 'Une page ou plusieurs', x: '« Tenir sur 1 page » resserre le CV. Choisissez « Plusieurs pages » si votre parcours est long.' },
      { s: '.cvs-acc-btn', t: 'Remplir partie par partie', x: 'Repliez une partie terminée pour garder l’écran clair. Les trois points à côté donnent ses options.' },
      { s: '#cvLive, #cvMpFab', t: 'Voir le résultat', x: function () { return telephone() ? 'Touchez ici pour voir votre CV tel qu’il sera imprimé.' : 'Votre CV se construit ici pendant que vous écrivez.'; } },
      { s: '.cv-pt-btn, #cvMpModels', t: 'Changer l’apparence', x: 'Modèles, couleurs, police, espacement : le contenu reste, seul l’aspect change.' },
      { s: '#cvTbMenuBtn', t: 'Renommer et partager', x: 'Donnez un nom à ce CV, ou partagez-le par un lien.' },
      { s: '#btnDownloadTop', t: 'Télécharger en PDF', x: 'Quand tout est prêt, récupérez le PDF à envoyer aux recruteurs.' }
    ] },
    { re: /^\/utilisateur\/portfolios\/\d+\/edit\/?$/, nom: 'l’éditeur de portfolio', etapes: [
      { s: '.pfi-pick', t: 'Gagner du temps', x: 'Importez un CV ou un autre document : ses informations remplissent votre portfolio.' },
      { s: '#ringPct', t: 'Où vous en êtes', x: 'Plus ce cercle se remplit, plus votre portfolio est complet pour un visiteur.' },
      { s: '#inp-slug', t: 'L’adresse de votre site', x: 'C’est le lien à envoyer à vos clients et recruteurs. Choisissez-le court et facile à retenir.' },
      { s: '.pfs-fold', t: 'Remplir partie par partie', x: 'Repliez une partie terminée. Les trois points à côté donnent ses options.' },
      { s: '#pfsFrame, .pfs-full, .pfs-view-btn', t: 'Voir le résultat', x: function () { return telephone() ? 'Touchez ici pour voir votre portfolio comme un visiteur.' : 'Votre site tel qu’il sera vu, sur ordinateur ou sur téléphone.'; } },
      { s: '.pfs-models-btn', t: 'Changer de modèle', x: 'Essayez une autre présentation sans perdre vos textes ni vos photos.' },
      { s: '.pfs-lang-btn', t: 'Dans une autre langue', x: 'Traduisez votre portfolio pour des visiteurs d’un autre pays.' }
    ] },
    { re: /^\/utilisateur\/lettres\/\d+\/edit\/?$/, nom: 'l’éditeur de lettre', etapes: [
      { s: '#leCvBtn', t: 'Reprendre vos coordonnées', x: 'Prenez-les dans l’un de vos CV au lieu de les retaper.' },
      { s: '#leOfferBtn', t: 'Répondre à une offre', x: 'Choisissez l’offre visée : l’entreprise et le poste sont repris dans la lettre.' },
      { s: '#leH-perso', t: 'Remplir partie par partie', x: 'Vos informations, le destinataire, puis le texte. Chaque partie se replie.' },
      { s: '#leRte', t: 'Écrire avec un coup de main', x: 'L’assistant propose un texte à partir de vos informations. Relisez-le toujours avant l’envoi.' },
      { s: '#lePreview, #leDockPrev', t: 'Voir le résultat', x: function () { return telephone() ? 'Touchez ici pour voir la lettre telle qu’elle sera imprimée.' : 'La lettre se met en page ici pendant que vous écrivez.'; } },
      { s: '#lePrint', t: 'Télécharger', x: 'Ouvre la lettre prête à être enregistrée en PDF.' }
    ] },
    { re: /^\/utilisateur\/offres-emploi\/?$/, nom: 'les offres d’emploi', etapes: [
      { s: '#jsHead .on, #jsHead', t: 'Que cherchez-vous ?', x: 'Emploi, stage ou bourse : choisissez, la liste suit.' },
      { s: '#jsQ', t: 'Le métier', x: 'Écrivez un métier simple, comme « comptable » ou « chauffeur ».' },
      { s: '#jsPaysTxt', t: 'Le pays et la ville', x: 'Le pays d’abord, puis la ville si vous voulez rester près de chez vous.' },
      { s: '.js-go', t: 'Lancer la recherche', x: 'Les offres trouvées s’affichent aussitôt ; les nouvelles arrivent ensuite toutes seules.' },
      { s: '#jsTabReco', t: 'Choisies pour vous', x: 'Des offres proches des compétences de votre CV. Plus il est complet, meilleur est le choix.' },
      { s: '#jsSavedBtn', t: 'Vos offres gardées', x: 'Gardez une offre pour y répondre plus tard : vous la retrouvez ici.' }
    ] },
    { re: /^\/utilisateur\/stats\/?$/, nom: 'vos statistiques', etapes: [
      { s: '#tabBtnPortfolios', t: 'Portfolios ou CV', x: 'Choisissez ce que vous voulez suivre.' },
      { s: '#sortVues', t: 'Le plus vu d’abord', x: 'Classez par vues, par « J’aime » ou par date.' },
      { s: '#presetBtns', t: 'La période', x: '7 jours, 30 jours, ou vos propres dates.' },
      { s: '#chartStatsArea', t: 'L’évolution', x: 'Chaque point est un jour. Une hausse suit souvent un partage de votre lien.' }
    ] },
    { re: /^\/utilisateur\/social\/?$/, nom: 'les portfolios de la communauté', etapes: [
      { s: '#searchInput', t: 'Trouver quelqu’un', x: 'Cherchez par nom, métier ou ville.' },
      { s: '.sc-shot, .sc-open', t: 'Visiter un portfolio', x: 'Ouvrez-le pour vous en inspirer ou contacter son auteur.' },
      { s: '[id^="like-btn-"]', t: 'Encourager', x: 'Un « J’aime » prévient l’auteur. Le vôtre peut en recevoir aussi, dès qu’il est publié.' }
    ] },
    { re: /^\/utilisateur\/abonnement\/?$/, nom: 'votre abonnement', etapes: [
      { s: '.ab-current', t: 'Votre formule actuelle', x: 'Ce qu’elle comprend et sa date de fin.' },
      { s: '#plansTitle, #plans-section', t: 'Comparer les formules', x: 'Regardez surtout le nombre de documents et de recherches. Rien n’est débité avant votre accord sur la page de paiement ; chaque reçu est gardé dans « Transactions ».' }
    ] },
    { re: /^\/utilisateur\/transactions\/?$/, nom: 'vos transactions', etapes: [
      { s: '#tab-all', t: 'Trier par type', x: 'Portfolios, CV ou abonnements.' },
      { s: '#txStatutFilter, #txSearch', t: 'Retrouver un paiement', x: 'Par état, par référence ou par objet.' },
      { s: '#txTableBody, #txCount', t: 'Le détail', x: 'Touchez un paiement pour voir son reçu, ou le relancer s’il a été interrompu.' }
    ] },
    { re: /^\/utilisateur\/notifications\/?$/, nom: 'vos notifications', etapes: [
      { s: '.api-tab', t: 'Par sujet', x: 'Un onglet par type d’information.' },
      { s: '#panel-likes, #list-notifs', t: 'Ce qui vient d’arriver', x: 'Les nouveautés s’ajoutent ici sans recharger la page.' },
      { s: '#btnClearActive', t: 'Faire le ménage', x: 'Vide l’historique de l’onglet ouvert.' }
    ] },
    { re: /^\/utilisateur\/parametres\/?$/, nom: 'vos paramètres', etapes: [
      { s: '#avatarPreview', t: 'Votre photo', x: 'Même une photo lourde convient : elle est allégée avant l’envoi.' },
      { s: '#fullname, #profileForm', t: 'Vos informations', x: 'Nom, e-mail, téléphone, pays : ils servent aussi pour vos paiements.' },
      { s: '#saveProfileBtn', t: 'N’oubliez pas d’enregistrer', x: 'Ici, rien n’est changé tant que vous n’avez pas enregistré.' }
    ] },
    { re: /^\/utilisateur\/support\/?$/, nom: 'le support', etapes: [
      { s: '.sp-chip', t: 'Poser une question courante', x: 'Un clic prépare votre message.', si: function () { return !!$('.sp-chip'); } },
      { s: '#messageInput', t: 'Écrire à l’équipe', x: 'Dites ce que vous faisiez et ce qui s’est passé. La réponse arrive ici, en direct.' },
      { s: '#spAttach, #spPhoto', t: 'Joindre une capture', x: 'Une image de l’écran aide beaucoup à comprendre un problème.' },
      { s: '#spAside', t: 'Réponses toutes prêtes', x: 'Les questions les plus fréquentes et leurs réponses.' }
    ] }
  ];

  var page = PAGES.filter(function (p) { return p.re.test(location.pathname); })[0] || null;

  /* ── Repérage des éléments ── */
  function visible(e) {
    if (!e || !e.getClientRects().length) { return false; }
    var r = e.getBoundingClientRect(), c = getComputedStyle(e);
    return r.width > 8 && r.height > 8 && c.visibility !== 'hidden' && +c.opacity > 0.05;
  }
  function trouver(etape) {
    if (etape.si && !etape.si()) { return null; }
    var parts = etape.s.split(/,(?![^[]*\])/);
    for (var i = 0; i < parts.length; i++) {
      var l = document.querySelectorAll(parts[i].trim());
      for (var j = 0; j < l.length; j++) { if (visible(l[j])) { return l[j]; } }
    }
    return null;
  }

  /* ── Affichage ── */
  function style() {
    if ($('#phv-css')) { return; }
    var s = document.createElement('style'); s.id = 'phv-css';
    s.textContent = '.phv{position:fixed;inset:0;z-index:2147482500;font-family:Inter,system-ui,sans-serif}'
      + '.phv-trou{position:fixed;border-radius:12px;box-shadow:0 0 0 3px #5b78ff,0 0 0 200vmax rgba(8,11,24,.62);pointer-events:none;transition:left .22s,top .22s,width .22s,height .22s}'
      + '.phv-b,.phv-p{box-sizing:border-box;background:#fff;color:#14172a;border:1px solid #dfe3f2;border-radius:14px;box-shadow:0 18px 50px rgba(8,11,24,.32)}'
      + '.phv-b{position:fixed;width:330px;max-width:calc(100vw - 24px);padding:18px}'
      + '.phv h2{margin:0 0 6px;padding-right:34px;font:600 1.0625rem/1.35 Inter,system-ui,sans-serif;color:inherit;text-align:left}.phv p{margin:0;font:400 .9062rem/1.55 Inter,system-ui,sans-serif;color:#4a5068;text-align:left}'
      + '.phv-bas{display:flex;align-items:center;gap:8px;margin-top:16px}.phv-n{margin-right:auto;font:500 .8125rem Inter,system-ui,sans-serif;color:#5d6480}'
      + '.phv button,.phv-p button{min-height:44px;padding:0 16px;border-radius:10px;border:1px solid #cfd5ea;background:transparent;color:inherit;font:600 .875rem Inter,system-ui,sans-serif;cursor:pointer}'
      + '.phv button.phv-ok,.phv-p button.phv-ok{background:#173dff;border-color:#173dff;color:#fff}'
      + '.phv button.phv-x{position:absolute;top:6px;right:6px;width:44px;padding:0;border:0;font-size:1.375rem;font-weight:400}'
      + '.phv button:focus-visible,.phv-p button:focus-visible{outline:3px solid #8ea2ff;outline-offset:2px}'
      + '.phv-p{position:fixed;z-index:880;top:72px;right:16px;width:320px;max-width:calc(100vw - 24px);padding:16px}.phv-p b{display:block;font:600 .9375rem/1.4 Inter,system-ui,sans-serif}.phv-p div{display:flex;gap:8px;margin-top:12px}'
      + '@media (max-width:899px){.phv-p{left:12px;right:12px;width:auto;margin:auto}}'
      + 'html[data-theme="dark"] .phv-b,html[data-theme="dark"] .phv-p{background:#17171c;color:#f4f4f5;border-color:rgba(255,255,255,.16)}html[data-theme="dark"] .phv p,html[data-theme="dark"] .phv-n{color:#b9bccb}html[data-theme="dark"] .phv button:not(.phv-ok),html[data-theme="dark"] .phv-p button:not(.phv-ok){border-color:rgba(255,255,255,.22)}'
      + '.phv-aide{display:inline-flex;align-items:center;justify-content:center;gap:7px;height:38px;margin:0;vertical-align:top;padding:0 13px;border-radius:9px;border:1px solid rgba(23,61,255,.3);background:transparent;color:inherit;font:600 .8438rem Inter,system-ui,sans-serif;cursor:pointer;white-space:nowrap}@media (max-width:1099px){.phv-aide{display:none}}'
      + '@media (prefers-reduced-motion:reduce){.phv-trou{transition:none}}';
    document.head.appendChild(s);
  }
  function el(tag, cls, texte) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (texte) { e.textContent = texte; } if (tag === 'button') { e.type = 'button'; } return e; }

  var actif = null;

  function lancer() {
    if (!page || actif) { return; }
    var etapes = page.etapes.filter(trouver);
    if (!etapes.length) { return; }
    style(); retirerProposition(); retenir('vue');
    var avant = document.activeElement, i = 0, cible = null, fini = false;
    var fond = el('div', 'phv'), trou = el('div', 'phv-trou'), b = el('div', 'phv-b'), x = el('button', 'phv-x', '×'), h = el('h2'), p = el('p'),
      bas = el('div', 'phv-bas'), n = el('span', 'phv-n'), prec = el('button', '', 'Précédent'), suiv = el('button', 'phv-ok');
    b.setAttribute('role', 'dialog'); b.setAttribute('aria-modal', 'true'); b.setAttribute('aria-labelledby', 'phv-t'); b.setAttribute('aria-describedby', 'phv-d');
    h.id = 'phv-t'; p.id = 'phv-d'; x.setAttribute('aria-label', 'Quitter la visite'); n.setAttribute('aria-live', 'polite');
    bas.append(n, prec, suiv); b.append(h, p, bas, x); fond.append(trou, b); document.body.appendChild(fond);

    /* La bulle suit l'élément : la page peut bouger pendant la visite (mise à jour en direct, clavier, rotation). */
    function placer() {
      if (fini) { return; }
      if (cible && !visible(cible)) { cible = trouver(etapes[i]); if (!cible) { aller(1); return; } }
      var r = cible.getBoundingClientRect(), vw = document.documentElement.clientWidth, vh = innerHeight, m = 6;
      var g = Math.max(4, r.left - m), ht = Math.max(4, r.top - m), d = Math.min(vw - 4, r.right + m), f = Math.min(vh - 4, r.bottom + m);
      trou.style.left = g + 'px'; trou.style.top = ht + 'px'; trou.style.width = Math.max(0, d - g) + 'px'; trou.style.height = Math.max(0, f - ht) + 'px';
      var w = b.offsetWidth, bh = b.offsetHeight, e = 14, left, top;
      if (f + e + bh <= vh - 8) { top = f + e; left = g; }
      else if (ht - e - bh >= 8) { top = ht - e - bh; left = g; }
      else if (d + e + w <= vw - 8) { left = d + e; top = ht; }
      else if (g - e - w >= 8) { left = g - e - w; top = ht; }
      else { left = (vw - w) / 2; top = vh - bh - 16; }   // élément plus grand que l'écran : bulle par-dessus, en bas
      b.style.left = Math.min(Math.max(12, left), Math.max(12, vw - w - 12)) + 'px';
      b.style.top = Math.min(Math.max(8, top), Math.max(8, vh - bh - 8)) + 'px';
      requestAnimationFrame(placer);
    }
    function montrer() {
      var s = etapes[i];
      h.textContent = s.t; p.textContent = typeof s.x === 'function' ? s.x() : s.x;
      n.textContent = (i + 1) + ' sur ' + etapes.length;
      prec.hidden = i === 0; prec.style.display = i ? '' : 'none';
      suiv.textContent = i === etapes.length - 1 ? 'Terminer' : 'Suivant';
      var r = cible.getBoundingClientRect();
      if (r.top < 70 || r.bottom > innerHeight - 90) { cible.scrollIntoView({ block: r.height > innerHeight * 0.6 ? 'start' : 'center', inline: 'nearest' }); }
      suiv.focus({ preventScroll: true });
    }
    function aller(sens) {
      var k = i + sens;
      while (k >= 0 && k < etapes.length) {
        var c = trouver(etapes[k]);
        if (c) { i = k; cible = c; montrer(); return; }
        k += sens;
      }
      if (sens > 0) { quitter(); }
    }
    function quitter() {
      fini = true; actif = null; fond.remove(); document.removeEventListener('keydown', touches, true);
      if (avant && avant.isConnected && avant.focus) { avant.focus({ preventScroll: true }); }
    }
    function touches(e) {
      if (e.key === 'Escape') { quitter(); }
      else if (e.key === 'ArrowRight') { aller(1); }
      else if (e.key === 'ArrowLeft') { aller(-1); }
      else if (e.key === 'Tab') {
        var l = [prec, suiv, x].filter(visible), k = l.indexOf(document.activeElement);
        l[(k + (e.shiftKey ? -1 : 1) + l.length) % l.length].focus();
      } else { if (!(e.key === 'Enter' || e.key === ' ')) { return; } e.stopPropagation(); return; }
      e.preventDefault(); e.stopPropagation();
    }
    actif = { quitter: quitter };
    x.onclick = quitter; suiv.onclick = function () { aller(1); }; prec.onclick = function () { aller(-1); };
    document.addEventListener('keydown', touches, true);
    cible = trouver(etapes[0]); montrer(); placer();
  }

  /* ── Mémoire de l'appareil : une page visitée ou refusée n'est plus proposée ; deux refus arrêtent toutes les propositions. ── */
  function lire() { try { return JSON.parse(localStorage.getItem('ph_visites') || '{}') || {}; } catch (e) { return {}; } }
  function retenir(etat) { try { var m = lire(); m[page.nom] = etat; localStorage.setItem('ph_visites', JSON.stringify(m)); } catch (e) { /* mémoire refusée */ } }
  function retirerProposition() { var p = $('.phv-p'); if (p) { p.remove(); } }
  function occupe() {
    return [].some.call(document.querySelectorAll('dialog[open],[role="dialog"],[role="alertdialog"],[aria-modal="true"],#oja'), function (e) {
      return visible(e) && !(e.classList.contains('cv-preview-panel') && !telephone());   // l'aperçu du CV est toujours là sur ordinateur
    });
  }
  function proposer(essais) {
    var m = lire(), refus = Object.keys(m).filter(function (k) { return m[k] === 'non'; }).length;
    if (!page || m[page.nom] || refus >= 2 || actif || /[?&](nouveau|nouvelle|payment_return|paymentId)=/.test(location.search)) { return; }
    if (document.hidden || occupe()) { if (essais < 15) { setTimeout(function () { proposer(essais + 1); }, 4000); } return; }
    style();
    var c = el('div', 'phv-p'), t = el('b', '', 'Première fois ici ? Découvrez ' + page.nom + ' en une minute.'), d = el('div'), oui = el('button', 'phv-ok', 'Commencer'), non = el('button', '', 'Non merci');
    c.setAttribute('role', 'region'); c.setAttribute('aria-label', 'Visite guidée');
    oui.onclick = lancer; non.onclick = function () { retenir('non'); c.remove(); };
    d.append(oui, non); c.append(t, d); document.body.appendChild(c);
  }

  /* ── Boutons ── */
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-ph-visite]');
    if (!b) { return; }
    e.preventDefault();
    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));   // ferme le menu d'où vient le clic
    setTimeout(lancer, 260);
  });
  function preparer() {
    if (!page) { document.querySelectorAll('[data-ph-visite]').forEach(function (b) { b.remove(); }); return; }
    style();
    // Éditeurs sur ordinateur : pas de menu « Aide » dans leur barre ; un bouton y est ajouté. Sur téléphone : « Menu », puis « Aide ».
    var repere = $('#cvTbMenuBtn') || $('#leMore') || $('.pfs-lang-btn');
    if (/\/edit\/?$/.test(location.pathname) && repere) {
      var b = el('button', 'phv-aide', 'Visite guidée'); b.setAttribute('data-ph-visite', '');
      var hote = repere.parentElement;   // le bouton et son menu sont parfois dans un même cadre : on se place avant ce cadre
      if (hote.children.length < 4 && hote.parentElement && hote.parentElement.matches('.topbar-right,.le-top-r,[class*="right"]')) { hote.parentElement.insertBefore(b, hote); } else { hote.insertBefore(b, repere); }
    }
    setTimeout(function () { proposer(0); }, 2500);
  }
  window.phVisite = { lancer: lancer, page: page, etapes: function () { return page ? page.etapes.map(function (s) { return [s.t, !!trouver(s)]; }) : []; } };
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', preparer); } else { preparer(); }
})();
