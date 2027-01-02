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
      { s: '.cvl button[aria-pressed], .cvl [role="group"] button', t: 'Cartes, grille ou liste', x: 'Choisissez l’affichage qui vous convient : il est gardé pour la prochaine fois.', si: aDesDocuments },
      { s: '.cvl .phb--soft', t: 'Voir ou modifier', x: 'Ouvrez le document tel que vos lecteurs le voient, ou reprenez-le où vous en étiez.', si: aDesDocuments },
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
      { s: '.cvi-pick', t: 'Gagner du temps', x: 'Vous avez déjà un CV en PDF, en Word ou en photo ? Importez-le : ses informations remplissent le formulaire. Il reste à vérifier.' },
      { s: '.cvi-pick', n: 1, t: 'Viser une offre précise', x: 'Choisissez une offre d’emploi : le CV est retravaillé pour elle, sans inventer d’expérience.' },
      { s: '.cvo-btn', t: 'Une page ou plusieurs', x: '« Tenir sur 1 page » resserre le CV. Gardez « Plusieurs pages » si votre parcours est long.' },
      { s: '.cvs-acc-btn', t: 'Remplir partie par partie', x: 'Une flèche replie ou rouvre chaque partie. Repliez ce qui est terminé pour garder l’écran clair.' },
      { s: '.cvs-acc-more', t: 'Les options d’une partie', x: 'Renommer, déplacer, masquer : ces trois points existent sur chaque partie du CV.' },
      { s: '.photo-upload-area', t: 'Votre photo', x: 'Ajoutez-la, recadrez-la, changez sa forme. Un CV sans photo est aussi accepté partout.' },
      { s: '.cvopt-chip', t: 'Des champs en plus', x: 'Date de naissance, nationalité, LinkedIn… Ajoutez seulement ce que l’offre demande.' },
      { s: '.cvs-acc-col', t: 'À gauche ou à droite', x: 'Sur un modèle à deux colonnes, ce bouton envoie la partie dans l’autre colonne.' },
      { s: '.cv-rte-action', t: 'Suggestions de l’IA', x: 'Écrivez quelques mots, l’assistant propose une meilleure version. Rien n’est remplacé sans votre accord.' },
      { s: '.btn-add-dyn', t: 'Ajouter autant de lignes que nécessaire', x: 'Une expérience, un diplôme, une langue de plus : la ligne s’ajoute et le CV se met à jour.' },
      { s: '.phsug-b', t: 'Des idées selon votre métier', x: 'Touchez une proposition pour l’ajouter. Elles changent avec le titre de poste que vous écrivez.' },
      { s: '.dyn-drag-handle, .dyn-move-btn', t: 'Changer l’ordre', x: 'Glissez une ligne, ou utilisez les flèches, pour mettre le plus important en premier.' },
      { s: '.cvx-pill', t: 'D’autres rubriques', x: 'Qualités, réalisations, signature, ou une rubrique à votre nom : touchez pour l’ajouter.' },
      { s: '#cvLive, #cvMpFab', t: 'Voir et personnaliser', x: function () { return telephone() ? 'Touchez ici pour voir votre CV tel qu’il sera imprimé.' : 'Passez le curseur sur une partie de l’aperçu : des boutons apparaissent pour la modifier, la déplacer ou changer son style sur place.'; } },
      { s: '.cv-pt-btn, #cvMpModels', t: 'Changer de modèle', x: 'Essayez une autre présentation. Vos textes restent, seul l’aspect change.' },
      { s: '.cv-pt-btn:nth-of-type(2)', t: 'Police, espacement, couleurs', x: 'Ces boutons règlent la taille du texte, les marges, la mise en page et les couleurs.' },
      { s: '.cv-pt-full', t: 'Voir en grand', x: 'L’aperçu prend tout l’écran, pour relire tranquillement.' },
      { s: '.cv-tb-ico', t: 'Revenir en arrière', x: 'Une erreur ? Annulez, ou rétablissez. Tout est enregistré automatiquement.' },
      { s: '.cv-tb-lang', t: 'Dans une autre langue', x: 'Traduisez le CV entier, titres compris, pour postuler à l’étranger.' },
      { s: '#cvTbMenuBtn', t: 'Renommer et partager', x: 'Donnez un nom à ce CV, dupliquez-le, ou partagez-le par un lien.' },
      { s: '#btnDownloadTop', t: 'Télécharger en PDF', x: 'Quand tout est prêt, récupérez le PDF à envoyer aux recruteurs.' }
    ] },
    { re: /^\/utilisateur\/portfolios\/\d+\/edit\/?$/, nom: 'l’éditeur de portfolio', etapes: [
      { s: '.pfi-pick', t: 'Gagner du temps', x: 'Importez un CV ou un autre document : ses informations remplissent votre portfolio.' },
      { s: '#ringPct', t: 'Où vous en êtes', x: 'Plus ce cercle se remplit, plus votre portfolio est complet pour un visiteur.' },
      { s: '#inp-slug', t: 'L’adresse de votre site', x: 'C’est le lien à envoyer à vos clients et recruteurs. Choisissez-le court et facile à retenir.' },
      { s: '.pfs-fold', t: 'Remplir partie par partie', x: 'Cette flèche replie ou rouvre une partie. Une partie vide ne s’affiche pas sur votre site.' },
      { s: '.pfs-btn.pfs-dots', t: 'Les options d’une partie', x: 'Renommer, déplacer ou masquer : ces trois points existent sur chaque partie.' },
      { s: '.cv-rte-action', t: 'Suggestions de l’IA', x: 'L’assistant propose un texte à partir de ce que vous avez écrit. Vous acceptez ou non.' },
      { s: '.phsug-b', t: 'Des idées selon votre métier', x: 'Touchez une proposition pour l’ajouter à vos compétences.' },
      { s: '.btn-add-dyn', t: 'Ajouter du contenu', x: 'Compétences, réalisations, services, témoignages : ajoutez autant de lignes que nécessaire.' },
      { s: '.pf-order-reset', t: 'L’ordre des parties', x: 'Déplacez les parties pour montrer d’abord votre point fort. Ce bouton remet l’ordre de départ.' },
      { s: '#pfsFrame, .pfs-view-btn, .pfs-live iframe, .pfs-stage, iframe', t: 'Voir et personnaliser', x: function () { return telephone() ? 'Touchez ici pour voir votre portfolio comme un visiteur.' : 'Votre site en direct. Passez le curseur sur une partie : ses réglages apparaissent sur place.'; } },
      { s: '.pfs-full', t: 'Voir en grand', x: 'Ouvre l’aperçu sur tout l’écran, comme chez vos visiteurs.' },
      { s: '.pfs-models-btn', t: 'Changer de modèle', x: 'Essayez une autre présentation sans perdre vos textes ni vos photos.' },
      { s: '.pfd-btn', t: 'Police, couleurs, animations', x: 'Ces boutons règlent l’écriture, l’espacement, les couleurs, le style et les mouvements de la page.' },
      { s: '.pfs-undo', t: 'Revenir en arrière', x: 'Une erreur ? Annulez, ou rétablissez. Tout est enregistré automatiquement.' },
      { s: '.pfs-lang-btn', t: 'Dans une autre langue', x: 'Traduisez votre portfolio pour des visiteurs d’un autre pays.' },
      { s: '.pfs-pub', t: 'Publier et partager', x: 'Mettez votre site en ligne, puis envoyez son lien par WhatsApp, e-mail ou réseaux sociaux.' }
    ] },
    { re: /^\/utilisateur\/lettres\/\d+\/edit\/?$/, nom: 'l’éditeur de lettre', etapes: [
      { s: '#leCvBtn', t: 'Reprendre vos coordonnées', x: 'Prenez-les dans l’un de vos CV au lieu de les retaper.' },
      { s: '#leOfferBtn', t: 'Répondre à une offre', x: 'Choisissez l’offre visée : l’entreprise et le poste sont repris dans la lettre.' },
      { s: '#leH-perso', t: 'Vos informations', x: 'Nom, adresse, téléphone : elles forment l’en-tête de la lettre. Chaque partie se replie.' },
      { s: '#leH-dest', t: 'Le destinataire', x: 'La personne ou le service à qui vous écrivez. Sans nom connu, choisissez une proposition.' },
      { s: '.le-puce', t: 'Des réponses toutes prêtes', x: 'Touchez une proposition pour remplir le champ sans rien taper.' },
      { s: '#leRte', t: 'Écrire la lettre', x: 'Votre texte, paragraphe par paragraphe. Gras, titres et listes sont juste au-dessus.' },
      { s: '#leAiBtn', t: 'Un coup de main', x: 'L’assistant propose un texte à partir de l’offre et de votre CV. Relisez-le toujours avant l’envoi.' },
      { s: '#leSigBox', t: 'Votre signature', x: 'Dessinez-la au doigt ou à la souris, ou ajoutez une image.' },
      { s: '#lePreview, #leDockPrev', t: 'Voir le résultat', x: function () { return telephone() ? 'Touchez ici pour voir la lettre telle qu’elle sera imprimée.' : 'La lettre se met en page ici pendant que vous écrivez.'; } },
      { s: '.cv-pt-btn', t: 'Modèle, police, couleurs', x: 'Donnez à la lettre le même aspect que votre CV : les deux forment un dossier soigné.' },
      { s: '#leUndoAll', t: 'Revenir en arrière', x: 'Une erreur ? Annulez, ou rétablissez. Tout est enregistré automatiquement.' },
      { s: '#leLangBtn', t: 'Dans une autre langue', x: 'Traduisez la lettre entière pour postuler à l’étranger.' },
      { s: '#leMore', t: 'Renommer et partager', x: 'Donnez un nom à cette lettre, dupliquez-la, ou partagez-la par un lien.' },
      { s: '#lePrint', t: 'Télécharger', x: 'Récupérez la lettre en PDF, prête à être envoyée.' }
    ] },
    { re: /^\/utilisateur\/offres-emploi\/?$/, nom: 'les offres d’emploi', etapes: [
      { s: '#jsHead .on, #jsHead', t: 'Que cherchez-vous ?', x: 'Emploi, stage ou bourse : choisissez, la liste suit.' },
      { s: '#jsQ', t: 'Le métier ou l’entreprise', x: 'Écrivez un métier simple, comme « comptable » ou « chauffeur ». Les métiers proches sont cherchés aussi.' },
      { s: '#jsPaysTxt', t: 'Le pays', x: 'Écrivez les premières lettres, puis choisissez. Plusieurs pays sont possibles selon votre plan.' },
      { s: '#jsLieu', t: 'La ville', x: 'Laissez vide pour voir tout le pays.' },
      { s: '.js-go', t: 'Lancer la recherche', x: 'Les premières offres s’affichent vite, les autres arrivent toutes seules. Votre plan fixe le nombre de recherches par jour.' },
      { s: '#jsTabReco', t: 'Choisies pour vous', x: 'Des offres proches de votre CV. Plus il est complet, meilleur est le choix.' },
      { s: '#jsTabPr', t: 'Ce que je cherche', x: 'Dites le poste, les pays et le contrat voulus : le site cherche pour vous et vous prévient.' },
      { s: '#jsDate', t: 'Les plus récentes', x: 'Gardez seulement les annonces du jour, de la semaine ou du mois.' },
      { s: '.js-star', t: 'Garder une offre', x: 'L’étoile la met de côté. Ouvrez une offre pour adapter votre CV ou écrire la lettre en un clic.' },
      { s: '#jsSavedBtn', t: 'Vos offres gardées', x: 'Vous les retrouvez ici, même depuis un autre appareil.' },
      { s: '.js-recent-x', t: 'Vos dernières recherches', x: 'Relancez une recherche d’un clic, ou effacez la liste.' }
    ] },
    { re: /^\/utilisateur\/stats\/?$/, nom: 'vos statistiques', etapes: [
      { s: '.st-per', t: 'La période', x: 'De 7 jours à un an. Tous les chiffres de la page suivent ce choix.' },
      { s: '.st-doc', t: 'Un seul document', x: 'Suivez un CV ou un portfolio précis, ou tous ensemble.' },
      { s: '.st-gros', t: 'Vos visites', x: 'Chaque ouverture de votre lien public compte. Vos propres visites ne sont pas comptées.' },
      { s: '.st-courbe', t: 'Jour par jour', x: 'Une hausse suit souvent un partage de votre lien.' },
      { s: '.st-l', t: 'Ce que vous pouvez améliorer', x: 'Un conseil tiré de vos chiffres, avec le bouton pour agir.' },
      { s: '.st-liste', t: 'Document par document', x: 'Touchez un document pour voir ses visites et ses téléchargements.' },
      { s: '.st-duo', t: 'D’où viennent vos visiteurs', x: 'Lien direct, réseaux sociaux, pays : vous savez où partager la prochaine fois.' },
      { s: '.st-plus', t: 'Aller plus loin', x: 'Appareils, navigateurs et autres détails.' }
    ] },
    { re: /^\/utilisateur\/social\/?$/, nom: 'les portfolios de la communauté', etapes: [
      { s: '#searchInput', t: 'Trouver quelqu’un', x: 'Cherchez par nom, métier ou ville.' },
      { s: '#socTri', t: 'Changer l’ordre', x: 'Les plus aimés ou les plus récents d’abord.' },
      { s: '.sc-shot, .sc-open', t: 'Visiter un portfolio', x: 'Ouvrez-le pour vous en inspirer ou contacter son auteur.' },
      { s: '[id^="like-btn-"]', t: 'Encourager', x: 'Un « J’aime » prévient l’auteur. Le vôtre peut en recevoir aussi, dès qu’il est publié.' }
    ] },
    { re: /^\/utilisateur\/abonnement\/?$/, nom: 'votre abonnement', etapes: [
      { s: '.ab-current', t: 'Votre formule actuelle', x: 'Son nom, son prix et sa date de fin. La barre montre le temps déjà passé.' },
      { s: '.ab-conso', t: 'Ce qu’il vous reste', x: 'Recherches, lettres, suggestions : ce que vous avez utilisé et ce qui reste.' },
      { s: '#plansTitle, #plans-section', t: 'Comparer les formules', x: 'Chaque colonne dit ce que le plan permet. Regardez surtout le nombre de documents et de recherches.' },
      { s: '.ab-plan-action .phb--primary', t: 'Choisir un plan', x: 'Vous voyez le montant exact, puis le moyen de paiement. Rien n’est débité avant votre accord.' },
      { s: '.ab-unite', t: 'Payer un seul service', x: 'Un CV, une traduction, une lettre : achetez seulement ce dont vous avez besoin, sans changer de plan.' }
    ] },
    { re: /^\/utilisateur\/transactions\/?$/, nom: 'vos transactions', etapes: [
      { s: '#tab-all', t: 'Trier par type', x: 'Portfolios, CV, services ou abonnements.' },
      { s: '.stats-row', t: 'Le résumé', x: 'Combien de paiements, combien de réussis, et la somme payée.' },
      { s: '#txStatutFilter, #txSearch', t: 'Retrouver un paiement', x: 'Par état, par référence ou par objet.' },
      { s: '#txTableBody, #txCount', t: 'Le détail', x: 'Touchez un paiement pour voir son reçu, ou le relancer s’il a été interrompu.' }
    ] },
    { re: /^\/utilisateur\/notifications\/?$/, nom: 'vos notifications', etapes: [
      { s: '.api-tab', t: 'Par sujet', x: 'Un onglet par type d’information.' },
      { s: '#panel-likes, #list-notifs', t: 'Ce qui vient d’arriver', x: 'Les nouveautés s’ajoutent ici sans recharger la page.' },
      { s: '.api-tab', n: 1, t: 'Qui regarde vos portfolios', x: 'Chaque visite de votre lien public s’affiche ici.' },
      { s: '.api-tab', n: 2, t: 'Qui regarde vos CV', x: 'Une visite juste après une candidature est souvent celle du recruteur.' },
      { s: '#btnClearActive', t: 'Faire le ménage', x: 'Vide l’historique de l’onglet ouvert.' }
    ] },
    { re: /^\/utilisateur\/parametres\/?$/, nom: 'vos paramètres', etapes: [
      { s: '.tab-btn.active', t: 'Cinq onglets', x: 'Profil, sécurité, apparence, notifications et compte : tout se règle ici.' },
      { s: '#avatarPreview', t: 'Votre photo', x: 'Même une photo lourde convient : elle est allégée avant l’envoi.' },
      { s: '#fullname, #profileForm', t: 'Vos informations', x: 'Nom, e-mail, téléphone, pays : ils servent aussi pour vos paiements.' },
      { s: '#username', t: 'Votre nom d’utilisateur', x: 'Court et sans espace : lettres, chiffres, point, tiret.' },
      { s: '#phone', t: 'Votre téléphone', x: 'Il est repris sur la page de paiement : vous n’avez plus à le retaper.' },
      { s: '#saveProfileBtn', t: 'N’oubliez pas d’enregistrer', x: 'Ici, rien n’est changé tant que vous n’avez pas enregistré.' },
      { s: '.tab-btn', n: 1, t: 'Votre mot de passe', x: 'Changez-le dans « Sécurité ». Choisissez-en un que vous n’utilisez nulle part ailleurs.' },
      { s: '.tab-btn', n: 2, t: 'Clair ou sombre', x: '« Apparence » change les couleurs du site, ou suit celles de votre appareil.' },
      { s: '.tab-btn', n: 3, t: 'Ce que vous voulez recevoir', x: 'Choisissez les alertes par e-mail et sur votre appareil.' }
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
      for (var j = etape.n || 0; j < l.length; j++) { if (visible(l[j])) { return l[j]; } }
    }
    return null;
  }

  /* ── Affichage ── */
  function style() {
    if ($('#phv-css')) { return; }
    var s = document.createElement('style'); s.id = 'phv-css';
    s.textContent = '.phv{position:fixed;inset:0;z-index:2147482500;font-family:Inter,system-ui,sans-serif}'
      + '.phv-trou{position:fixed;border-radius:12px;box-shadow:0 0 0 200vmax rgba(8,11,24,.6);pointer-events:none;transition:left .22s,top .22s,width .22s,height .22s}'
      // Bulle toujours blanche : l'écran derrière est assombri, en mode clair comme en mode sombre.
      + '.phv-b,.phv-p{box-sizing:border-box;background:#fff;color:#0f1b3d;border-radius:1.125rem;box-shadow:0 18px 50px rgba(8,11,24,.32)}'
      + '.phv-b{position:fixed;width:23.75rem;max-width:calc(100vw - 24px);padding:1.5rem 1.25rem 1.25rem;text-align:center;animation:phvIn .2s ease-out}@keyframes phvIn{from{opacity:0;transform:scale(.97)}}'
      + '.phv-f{position:absolute;width:20px;height:20px;background:#fff;border-radius:3px;transform:rotate(45deg)}'
      + '.phv h2{margin:0;padding:0 1.75rem;font:700 1.25rem/1.3 Inter,system-ui,sans-serif}.phv #phv-t{color:#0f1b3d!important}.phv #phv-d{color:#4a5068!important}.phv-b p{margin:1rem .5rem 0;font:400 .9375rem/1.55 Inter,system-ui,sans-serif}'
      + '.phv-bas{display:flex;align-items:center;justify-content:flex-end;gap:.5rem;margin-top:1.5rem}.phv-n{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}'
      + '.phv button,.phv-p button{min-height:44px;padding:0 .75rem;border-radius:.75rem;border:0;background:transparent;color:#4a5068;font:500 .9375rem Inter,system-ui,sans-serif;white-space:nowrap;cursor:pointer}.phv button:hover,.phv-p button:hover{color:#0f1b3d}'
      + '.phv button.phv-ok,.phv-p button.phv-ok{padding:0 1.125rem;background:#173dff;color:#fff;font-weight:600}.phv button.phv-ok:hover,.phv-p button.phv-ok:hover{background:#1230d6;color:#fff}'
      + '.phv button.phv-x{position:absolute;top:.5rem;right:.5rem;width:44px;padding:0;display:grid;place-items:center}.phv-x svg{width:1.125rem;height:1.125rem;stroke:currentColor;stroke-width:1.75;stroke-linecap:round}'
      + '.phv button:focus-visible,.phv-p button:focus-visible{outline:3px solid #8ea2ff;outline-offset:2px}'
      + '.phv-p{position:fixed;z-index:880;top:72px;right:16px;width:320px;max-width:calc(100vw - 24px);padding:1rem 1.125rem;border:1px solid #dfe3f2}.phv-p b{display:block;font:600 .9375rem/1.4 Inter,system-ui,sans-serif}.phv-p div{display:flex;gap:.5rem;margin-top:.75rem}'
      + '@media (max-width:899px){.phv-p{left:12px;right:12px;width:auto;margin:auto}}@media (max-width:380px){.phv-b{padding:1.25rem .875rem .875rem}.phv button{padding:0 .5rem}}'
      + '.phv-aide{display:inline-flex;align-items:center;justify-content:center;gap:7px;height:38px;margin:0;vertical-align:top;padding:0 13px;border-radius:9px;border:1px solid rgba(23,61,255,.3);background:transparent;color:inherit;font:600 .875rem Inter,system-ui,sans-serif;cursor:pointer;white-space:nowrap}@media (max-width:1099px){.phv-aide{display:none}}'
      + '@media (prefers-reduced-motion:reduce){.phv-trou{transition:none}.phv-b{animation:none}}';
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
    var fond = el('div', 'phv'), trou = el('div', 'phv-trou'), b = el('div', 'phv-b'), x = el('button', 'phv-x'), fl = el('span', 'phv-f'), h = el('h2'), p = el('p'),
      bas = el('div', 'phv-bas'), n = el('span', 'phv-n'), prec = el('button', '', 'Précédent'), suiv = el('button', 'phv-ok');
    b.setAttribute('role', 'dialog'); b.setAttribute('aria-modal', 'true'); b.setAttribute('aria-labelledby', 'phv-t'); b.setAttribute('aria-describedby', 'phv-d');
    h.id = 'phv-t'; p.id = 'phv-d'; x.setAttribute('aria-label', 'Quitter la visite'); n.setAttribute('aria-live', 'polite');
    x.innerHTML = '<svg viewBox="0 0 18 18" fill="none" aria-hidden="true"><path d="M3 3l12 12M15 3L3 15"/></svg>';
    bas.append(prec, suiv); b.append(fl, h, p, n, bas, x); fond.append(trou, b); document.body.appendChild(fond);

    /* La bulle suit l'élément : la page peut bouger pendant la visite (mise à jour en direct, clavier, rotation). */
    function placer() {
      if (fini) { return; }
      if (cible && !visible(cible)) { cible = trouver(etapes[i]); if (!cible) { aller(1); return; } }
      var r = cible.getBoundingClientRect(), vw = document.documentElement.clientWidth, vh = innerHeight, m = 6;
      var g = Math.max(4, r.left - m), ht = Math.max(4, r.top - m), d = Math.min(vw - 4, r.right + m), f = Math.min(vh - 4, r.bottom + m);
      trou.style.left = g + 'px'; trou.style.top = ht + 'px'; trou.style.width = Math.max(0, d - g) + 'px'; trou.style.height = Math.max(0, f - ht) + 'px';
      var w = b.offsetWidth, bh = b.offsetHeight, e = 20, left, top, cx = (g + d) / 2, cy = (Math.max(ht, 0) + Math.min(f, vh)) / 2, cote = '';
      var bord = function (v, max) { return Math.min(Math.max(12, v), Math.max(12, max)); };
      var choix = { droite: d + e + w <= vw - 12, gauche: g - e - w >= 12, bas: f + e + bh <= vh - 8, haut: ht - e - bh >= 8 };
      // élément haut (menu, panneau) : bulle à côté ; sinon dessous ou dessus
      (f - ht > bh ? ['droite', 'gauche', 'bas', 'haut'] : ['bas', 'haut', 'droite', 'gauche']).some(function (k) { if (choix[k]) { cote = k; } return choix[k]; });
      if (cote === 'droite' || cote === 'gauche') { left = cote === 'droite' ? d + e : g - e - w; top = bord(cy - bh / 2, vh - bh - 12); }
      else if (cote) { top = cote === 'bas' ? f + e : ht - e - bh; left = bord(cx - w / 2, vw - w - 12); }
      else { left = (vw - w) / 2; top = Math.max(8, vh - bh - 16); }   // élément plus grand que l'écran : bulle par-dessus, en bas, sans pointe
      b.style.left = left + 'px'; b.style.top = top + 'px'; b.dataset.cote = cote; fl.hidden = !cote; fl.style.display = cote ? '' : 'none';
      if (cote === 'droite' || cote === 'gauche') { fl.style.top = Math.min(Math.max(18, cy - top - 10), bh - 38) + 'px'; fl.style.left = cote === 'droite' ? '-9px' : (w - 11) + 'px'; }
      else if (cote) { fl.style.left = Math.min(Math.max(18, cx - left - 10), w - 38) + 'px'; fl.style.top = cote === 'bas' ? '-9px' : (bh - 11) + 'px'; }
      requestAnimationFrame(placer);
    }
    function montrer() {
      var s = etapes[i];
      h.textContent = s.t; p.textContent = typeof s.x === 'function' ? s.x() : s.x;
      n.textContent = (i + 1) + ' sur ' + etapes.length;
      prec.hidden = i === 0; prec.style.display = i ? '' : 'none';
      suiv.textContent = i === etapes.length - 1 ? 'Terminer' : 'Suivant (' + (i + 1) + '/' + etapes.length + ')';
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
