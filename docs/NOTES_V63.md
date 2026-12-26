# Notes de mise en ligne (A_LIRE.txt de la maquette v63, 25/12/2026)

> Archive du fichier fourni par Malick avec ses corrections du 21 au 25/12/2026. Ne pas modifier.

`	ext
PORTFOLIO, BRANCHEMENT (v48) : mise en forme enregistree et Suggestions de l IA reelles. OBLIGATOIRE : php artisan migrate, puis php artisan optimize:clear, et Ctrl + Maj + R.

PORTFOLIO, MISE EN FORME (25/12/2026) : gras, italique... et Suggestions de l'IA sur les zones de texte du formulaire. Interface seule :
la mise en forme n'est pas encore enregistree, les suggestions sont des exemples. Fichiers : public/js/ph-portfolio-texte.js,
public/css/ph-portfolio-texte.css, resources/views/user/portfolio-editor.php. Puis php artisan optimize:clear, et Ctrl + Maj + R.

BANNIERE, PHOTO, MESSAGES (25/12/2026) : plus de banniere d'installation dans l'administration (le lien du menu reste) ; fenetre Photo du CV
adaptee au telephone ; nouveaux messages verifies toutes les 2 s. Aucune migration. Puis php artisan optimize:clear, et Ctrl + Maj + R.

APERCU SUR TELEPHONE, FLECHE RETOUR (25/12/2026) : la fenetre d'apercu (CV, lettre, portfolio) reprend la meme fleche « Retour » que le formulaire du CV. Puis php artisan optimize:clear, et Ctrl + Maj + R.

BULLE DE SUPPORT, NOTIFICATION (25/12/2026) : pastille rouge sur la bulle en bas a droite quand le support a repondu.
Fichiers : public/js/ph-chat.js, resources/views/user/partials/sidebar.php. Puis php artisan optimize:clear, et Ctrl + Maj + R.

APERCU SUR TELEPHONE (25/12/2026) : « Retour » sous la fleche, « Apercu » a cote (CV, lettre, portfolio). Puis php artisan optimize:clear, et Ctrl + Maj + R.

CV, INFORMATIONS PERSONNELLES (25/12/2026) : les reglages des Coordonnees (taille, gras, italique) s appliquent aussi a la naissance, nationalite, genre et situation sur les 9 modeles ; le modele navy affiche desormais ces informations. Puis php artisan optimize:clear, et Ctrl + Maj + R.

POP-UP (25/12/2026) : nouveaux textes, plus engageants, et bouton principal qui annonce son action. Fichier : public/js/ph-explique.js. Puis Ctrl + Maj + R.

POP-UP (25/12/2026) : textes rediges comme une explication parlee. Fichier : public/js/ph-explique.js. Puis Ctrl + Maj + R.

RETOUCHES TELEPHONE (25/12/2026) : historique de paiement colle sous la barre du haut ; boutons « Traduire le CV » / « Traduire la lettre » ; barre du haut sans nuage ni trou, « Telecharger » ecrit ; « Non, merci » dans les pop-up ; « Modifier » sur toute la largeur des cartes. Puis php artisan optimize:clear, et Ctrl + Maj + R.

TRADUCTIONS (25/12/2026) : lettre, la formule de politesse et les pieces jointes modifiees sont aussi traduites ; CV, 4 textes manquants ajoutes. Puis php artisan optimize:clear, et Ctrl + Maj + R.

CV, CHARGEMENT (25/12/2026) : ancien apercu bleu masque, page affichee directement dans sa version finale. Puis php artisan optimize:clear, et Ctrl + Maj + R.

APERCU CV, COORDONNEES (25/12/2026) : le cadre entoure tout le bloc contact. Modeles : resources/views/cv/templates. Puis php artisan optimize:clear, et Ctrl + Maj + R.

EN-TETE SUR TELEPHONE (25/12/2026) : libelles sous les icones (Annuler, Retablir, Traduction). Puis php artisan optimize:clear, et Ctrl + Maj + R.

BARRE DU HAUT CV, LETTRE, PORTFOLIO (25/12/2026) : « Annuler », « Rétablir », « Traduction » sur ordinateur. Puis php artisan optimize:clear, et Ctrl + Maj + R.

PORTFOLIO (25/12/2026) : bouton « Voir le portfolio » retire sous l'apercu (ordinateur). Puis Ctrl + Maj + R.

LETTRE (25/12/2026) : bouton « Importer mes informations » ; onglet des CV de la plateforme affiche seulement s'il y en a. Puis php artisan optimize:clear, et Ctrl + Maj + R.

POP-UP (25/12/2026) : bouton « Je remplis manuellement », curseur sur le premier champ. Fichier : public/js/ph-explique.js. Puis Ctrl + Maj + R.

POP-UP CV, LETTRE, PORTFOLIO (25/12/2026) : textes en francais simple. Fichier : public/js/ph-explique.js. Puis Ctrl + Maj + R.

POP-UP EXPLICATIVES (25/12/2026) : un texte detaille et adapte pour chaque bouton. Fichier : public/js/ph-explique.js. Puis Ctrl + Maj + R.

PORTFOLIO (25/12/2026) : croix visible sur les boutons qui retirent une image ou une video. Puis php artisan optimize:clear, et Ctrl + Maj + R.

FORMULAIRES CV, LETTRE, PORTFOLIO (25/12/2026) : page immobile sur ordinateur. Puis php artisan optimize:clear, et Ctrl + Maj + R.

SUPPORT EN MODE SOMBRE (25/12/2026) : messages reçus lisibles. Fichier : public/css/user-support.css. Puis Ctrl + Maj + R.

FORMULAIRE PORTFOLIO (25/12/2026) : chargement d'un seul coup, seul le formulaire défile ; bulle de support retirée des formulaires CV, lettre et portfolio.
Aucune migration. Puis php artisan optimize:clear, et Ctrl + Maj + R.

APERÇU DU CV, COORDONNÉES (25/12/2026) : cliquer ou toucher une coordonnée mène à son champ. Fichier : public/js/cv-studio/preview-bridge.js.
Aucune migration. Puis php artisan optimize:clear, et Ctrl + Maj + R.

BOUTON DU FORMULAIRE CV (25/12/2026) : « Importer les informations du CV ». Aucune migration. Puis php artisan optimize:clear, et Ctrl + Maj + R.

POP-UP DE LIMITE EN ROUGE (25/12/2026) : explique ce qui est bloqué (recherche sur Internet, alertes) et ce qui reste (offres enregistrées).
Aucune migration. Fichier : resources/views/user/partials/popup-quota.php. Puis php artisan optimize:clear, et Ctrl + Maj + R.

LIMITE DE RECHERCHES (25/12/2026) : fenêtre à chaque arrivée sur « Offres d'emploi » en limite ; les recherches lisent la base ;
fenêtre de nouveau si rien ne correspond. Fichiers : app/Legacy/user_offres_emploi.php, resources/views/user/partials/popup-quota.php.
Puis php artisan optimize:clear, et Ctrl + Maj + R.

LISTES CV / LETTRES / PORTFOLIOS (24/12/2026) : croix sur les messages d'abonnement (réapparaissent à l'actualisation) ; sur ordinateur,
affichages et « Nouveau » fixes sur la ligne de la recherche. Aucune migration. Puis Ctrl + Maj + R.

PORTFOLIO / LETTRE (24/12/2026) : plus de bouton « Enregistrer » dans l'aperçu, photo comme la lettre, flèches comme le CV,
fenêtres explicatives, messages d'abonnement fixes sous la barre du haut. Aucune migration.
Lancer : php artisan optimize:clear, puis Ctrl + Maj + R.

POP-UPS CV, PORTFOLIO, LETTRE : titre, onglets et recherche fixes au défilement, fond opaque. Aucune migration.
Lancer : php artisan optimize:clear, puis Ctrl + Maj + R.

HISTORIQUE DE PAIEMENT (client et administration) : au défilement, la recherche se fixe sous la barre du haut et les onglets deviennent un filtre
« Tous types » (téléphone : à côté des statuts). STATISTIQUES : la barre du haut ne déborde plus à droite. Aucune migration.
Fichiers : resources/views/user/transactions.php, stats.php, app/Legacy/admin_payment_history.php, public/js/ph-filtres.js.
Puis php artisan optimize:clear, et Ctrl + Maj + R.

AFFICHAGES (Grille par défaut), AVIS en rouge, HISTORIQUE DE PAIEMENT (onglets fixes), SUPPORT (pouce admin, chat mobile).
Aucune migration. Lancer : php artisan optimize:clear, puis Ctrl + Maj + R.

STATISTIQUES : boutons Modifier / Voir / Supprimer sous les cartes, au style de la page Abonnements. Aucune migration.
Fichiers : resources/views/user/stats.php, public/css/ph-stats.css, public/js/ph-stats-ui.js. Puis php artisan optimize:clear, Ctrl + Maj + R.

SUPPORT (utilisateur et admin) : « À l'instant / Il y a N min » se met à jour tout seul. Aucune migration.
Fichiers : public/js/user-support.js, resources/views/user/support.php, app/Legacy/admin_support.php,
app/Legacy/admin_api_admin_support_messages.php. Puis php artisan optimize:clear, et Ctrl + Maj + R.

CORRECTIFS D'AFFICHAGE (Diffusion, Offres, Templates, Notifications, Statistiques). Aucune migration.
Fichiers : public/css/ph-onglets.css, ph-diffusion.css, ph-stats.css ; public/js/ph-filtres.js ;
app/Legacy/admin_offres_emploi.php, admin_templates_index.php ; resources/views/user/stats.php, notifications.php.
Puis php artisan optimize:clear, et Ctrl + Maj + R.

CARTE « LETTRES DE MOTIVATION » (tableau de bord) et CV & PORTFOLIOS (administration) : onglets instantanés et fixes sous la barre du haut.
Aucune migration. Fichiers : app/Http/Controllers/User/DashboardController.php, LiveController.php, resources/views/user/dashboard.php,
resources/js/react/index.jsx, public/js/ph-react.js, public/css/user-dashboard-mobile.css, app/Legacy/admin_ocean_portfolio.php,
public/js/ph-filtres.js. Puis php artisan optimize:clear, et Ctrl + Maj + R.

LIMITES D'APPELS PAR ABONNEMENT (23/12/2026). Une migration (2 colonnes, appliquée seule au premier chargement).
Déposer TOUS les fichiers de saas_limites_appels_v4.zip, puis : php artisan optimize:clear, et Ctrl + Maj + R.
Nouveaux : app/Services/Billing/QuotaRecherche.php (nouveau), PlanDroits.php, app/Console/Commands/OpportunitesVeille.php (nouveau),
database/migrations/2026_12_23_000001_abonnements_appels.php (nouveau), resources/views/user/partials/popup-quota.php (nouveau)
Ensuite : 1) Administration > API > SerpApi : remplir « Recherches / mois » et « Plafond / jour » de chaque clé ;
2) Administration > Abonnements : enregistrer les appels par jour et par mois de chaque plan.
La tâche planifiée (schedule:run, chaque minute) est nécessaire pour la recherche du soir (23 h).

NOTIFICATIONS (utilisateur et administration) : présentation de la page « API », croix sur les paiements, nom de l'abonnement.
Aucune migration. Lancer : php artisan route:clear, puis Ctrl + Maj + R.

TABLEAUX DE BORD : « Synthèse des comptes » retirée (admin) ; CV, lettres et portfolios visibles aussi sur ordinateur.
Aucune migration. Fichiers : app/Legacy/admin_dashboard.php, app/Http/Controllers/User/DashboardController.php,
resources/views/user/dashboard.php, public/css/user-dashboard-mobile.css. Puis Ctrl + Maj + R.

POPUP « CRÉEZ VOTRE CV » (Offres d'emploi, tant qu'aucun CV). Aucune migration. Fichiers : app/Legacy/user_offres_emploi.php,
resources/views/user/partials/popup-cv.php (nouveau). Puis Ctrl + Maj + R.

ESPACE UTILISATEUR : notifications plus lisibles, menu de même épaisseur avant et après sélection, titre de la barre du haut plus épais.
Aucune migration. Fichiers : public/css/ph-sidebar.css, ph-entete.css, resources/views/user/notifications.php. Puis Ctrl + Maj + R.

ADMINISTRATION SUR TÉLÉPHONE : « Retour à la liste » (CV & Portfolios) reste sous la barre du haut ; Abonnements : Modifier / Supprimer
avec icône et texte, fenêtre d'ajout et de modification en plein écran (titre et boutons fixes, un champ par ligne, interrupteurs).
Aucune migration. Fichiers : public/js/ph-filtres.js, app/Legacy/admin_ocean_portfolio.php, app/Legacy/admin_subscriptions_index.php.
Puis Ctrl + Maj + R.

RÉCAPITULATIF de paiement refait (3 pages), fenêtre « Paiement annulé » (Relancer / Fermer), icône + titre sur la même ligne
pour tous les statuts. Aucune migration. Puis Ctrl + Maj + R.

MENU d'origine (+ Abonnement actuel, comme « Mes outils »), fenêtre de lancement du paiement simplifiée, reçu et Fermer côte à côte,
onglets fixes (Notifications, Paramètres). Aucune migration. Puis Ctrl + Maj + R.

NOTIFICATIONS : bouton « Tester le son » retiré ; cases à cocher remplacées par des interrupteurs. Aucune migration. Fichiers :
public/js/ph-cloche.js, app/Legacy/user_parametres.php, app/Legacy/admin_diffusion.php. Puis Ctrl + Maj + R.

MENU SUR TÉLÉPHONE : « Plus » devient « Menu », liste comme sur PC (une option par ligne), en plein écran. Aucune migration. Fichiers :
resources/views/user/partials/sidebar.php, public/css/ph-sidebar.css (autres fichiers : commentaires). Puis Ctrl + Maj + R.

POPUP « PAIEMENT RÉUSSI » : seulement « Télécharger le reçu » et « Fermer ». Aucune migration. Fichiers : public/js/ph-resultat.js,
resources/views/user/payer.php, payer-cv.php, paiement.php. Puis Ctrl + Maj + R.

HISTORIQUE DES PAIEMENTS : ancien style des cartes supprimé (administration et client). Fichiers : app/Legacy/admin_payment_history.php,
resources/views/user/transactions.php. Puis Ctrl + Maj + R.

BOUTONS DES OFFRES (administration) : aucune migration. Fichiers : app/Legacy/admin_offres_emploi.php, public/css/ph-polices.css.
Puis Ctrl + Maj + R.

BOUTON « INSTALLER » PARTOUT : aucune migration. Fichiers : public/js/ph-installer.js, InjectLiveScript.php, ApplicationController.php.
Puis Ctrl + Maj + R (le manifeste reste en cache jusqu'à 1 h).

NOTIFICATIONS DE PAIEMENT (réussi / non abouti) : aucune migration. Fichiers : app/Support/Paiement/PaiementNotifs.php (nouveau), PaymentService.php,
PushService.php, NotifPrefs.php, NotificationController.php, LiveController.php, BuildsShell.php, admin_notifications.php,
admin_api_admin_notifications_api_count.php, ph-cloche.js, views/user/notifications.php. Puis Ctrl + Maj + R.

PAIEMENT SUR TÉLÉPHONE (page Moneroo bloquée) : aucune migration. Fichier : public/js/ph-paiement.js
Bouton débloqué, « Réessayer avec un nouveau lien », « Ouvrir dans Chrome » (Android). À tester sur un vrai téléphone.

FIABILITÉ DES NOTIFICATIONS : app/Services/PushService.php, routes/web.php, public/sw.js, public/js/ph-cloche.js. Puis php artisan route:clear.

NOTIFICATIONS SUR L’APPAREIL (PUSH) : aucune migration. Il faut le HTTPS et les extensions PHP openssl et curl.
Cron (chaque minute) : * * * * * php /chemin/vers/saas/artisan schedule:run
Puis php artisan route:clear, et Ctrl + Maj + R.

ONGLET « NOTIFICATIONS » (Paramètres) : aucune migration. Fichiers : app/Support/Ui/NotifPrefs.php (nouveau), app/Http/Controllers/User/NotificationController.php, routes/web.php, app/Legacy/user_parametres.php, public/js/ph-cloche.js
Si les routes sont en cache : php artisan route:clear. Puis Ctrl + Maj + R.

SON DES NOTIFICATIONS : bouton « Tester le son ». Fichier : public/js/ph-cloche.js
Puis Ctrl + Maj + R.

CARTES « MON ABONNEMENT » : aucune migration. Fichiers : resources/views/user/abonnement.php, public/css/user-abonnement.css
Puis Ctrl + Maj + R.

CLOCHE DE NOTIFICATION AVEC SON : aucune migration. Fichiers : public/js/ph-cloche.js (nouveau), app/Http/Middleware/InjectLiveScript.php
Puis Ctrl + Maj + R.

CORRECTIFS « TITRES EN DOUBLE + CARTES D'ABONNEMENT » (22/12/2026) : aucune migration.
- Titre et phrase répétés sous la barre du haut retirés (utilisateur et administration).
- Mon abonnement (utilisateur) : une carte par offre ; 1 colonne sur téléphone, 3 sur grand écran.
Après le dépôt : Ctrl + Maj + R.

CORRECTIFS « LETTRE DE MOTIVATION SUR TÉLÉPHONE + MENU DU BAS » (22/12/2026) : aucune migration, base inchangée.
- Rubriques Informations personnelles, Destinataire et Contenu dépliées par défaut.
- Champs à hauteur normale ; option « En faire le titre de la lettre » retirée.
- « Sélectionner une offre » : Offres enregistrées / Autres offres / Importer une offre.
- Menu du bas affiché aussi dans les éditeurs (CV, portfolio, lettre) ; il ne s'efface que lorsque le clavier est ouvert.
Après le dépôt : Ctrl + Maj + R ; sur téléphone, actualiser deux fois.

CORRECTIF « ANCIEN AFFICHAGE AU RECHARGEMENT » (22/12/2026) : app/Http/Middleware/InjectLiveScript.php

RETOUCHES ADMIN MOBILE (22/12/2026) : aucune migration. Fichiers : public/css/ph-polices.css, app/Legacy/admin_{ocean_portfolio,dashboard,payment_history,retrait,payment_methods,users_index,support}.php, resources/views/user/support.php
Puis Ctrl + Maj + R.

CORRECTIF « POP-UP COMME LA DÉCONNEXION » (22/12/2026) : public/css/ph-polices.css, resources/views/user/notifications.php
Puis Ctrl + Maj + R.

CORRECTIF « FENÊTRES (POP-UP) ET TITRES » (22/12/2026) : public/css/ph-polices.css
Puis Ctrl + Maj + R.

CORRECTIF « POLICE ET TAILLES UNIQUES » (22/12/2026) : public/css/ph-polices.css (nouveau), app/Support/Ui/Theme.php
Puis Ctrl + Maj + R.

CORRECTIF « FILTRE PAR TYPE DANS LA BARRE FIXE » (22/12/2026) : app/Legacy/admin_payment_history.php

CORRECTIFS « CARTES DE PAIEMENT » (22/12/2026) : aucune migration.
Fichiers : public/css/ph-mobile.css, resources/views/user/transactions.php, app/Legacy/admin_payment_history.php

CORRECTIFS « RESPONSIVITÉ TÉLÉPHONE » (22/12/2026) : aucune migration.
Fichiers : public/css/ph-mobile.css, app/Legacy/pub_{accueil,cgu,confidentialite,mentions_legales}.php
(à ajouter à ceux du bloc « ONGLETS SIMPLES »). Puis Ctrl + Maj + R.

CORRECTIFS « ONGLETS SIMPLES + MARGES TÉLÉPHONE » (22/12/2026) : aucune migration.
Fichiers : public/css/ph-mobile.css (nouveau), app/Support/Ui/Theme.php,
    app/Legacy/admin_{payment_history,templates_index,ocean_portfolio,notifications,settings,offres_emploi}.php,
    resources/views/user/{transactions,stats,notifications}.php
Après le dépôt : Ctrl + Maj + R.

CORRECTIFS « CHOIX DE L'OFFRE EN 3 ONGLETS + ADAPTATION RENFORCÉE » (22/12/2026) : aucune migration.
Fichiers à remplacer (avec ceux du bloc suivant) :
    app/Services/Portfolio/CvAdaptService.php
    app/Services/Ai/AiModels.php                   (nouveau service « Adaptation du CV à une offre »)
    app/Http/Controllers/User/CvAiController.php
    routes/web.php                                 (GET cv/offres, POST cv/offre-import)
    public/js/cv-studio/studio.importer.js
    public/css/cv-studio.css
Après le dépôt : php artisan route:clear, puis Ctrl + Maj + R.
Qualité : réglez la clé OpenRouter sur « Optimisé » (Administration › API).

CORRECTIFS « ADAPTER LE CV À UNE OFFRE + PHOTO » (22/12/2026) : aucune migration, base inchangée.
Fichiers à remplacer ou ajouter :
    app/Services/Portfolio/CvAdaptService.php      (NOUVEAU)
    app/Http/Controllers/User/CvAiController.php
    routes/web.php                                 (POST /api/utilisateur/cv/ai/adapt)
    public/js/cv-studio/studio.importer.js
    public/css/cv-studio.css
Après le dépôt : php artisan route:clear (si les routes sont en cache), puis Ctrl + Maj + R.

CORRECTIFS « ONGLETS IDENTIQUES PARTOUT + CLÉS OPENROUTER » (22/12/2026) : aucune migration, base inchangée.
Fichiers à remplacer ou ajouter :
    public/css/ph-onglets.css                  (NOUVEAU : présentation commune des onglets)
    app/Support/Ui/Theme.php
    app/Services/ApiKeyStore.php               (clé masquée : début et fin visibles)
    app/Legacy/admin_api.php                   (téléphone : Mode et État sur la même ligne)
    app/Legacy/user_parametres.php
    app/Legacy/admin_offres_emploi.php
    app/Legacy/admin_subscriptions_index.php
    resources/views/user/portfolio-editor.php
Après le dépôt : Ctrl + Maj + R ; sur téléphone, actualiser deux fois.

CORRECTIFS « TEMPLATES : TEXTES DES BOUTONS + ONGLET GARDÉ » (22/12/2026) : aucune migration, base inchangée.
Fichier à remplacer :
    app/Legacy/admin_templates_index.php   (téléphone : texte à côté des icônes ; après actualisation, même onglet et mêmes filtres)
Après le dépôt : Ctrl + Maj + R.

CORRECTIFS « ABONNEMENTS : BARRE FIXE + OFFRES ADMIN » (22/12/2026) : aucune migration, base inchangée.
Fichiers à remplacer :
    app/Legacy/admin_subscriptions_index.php   (offres fixées sous la barre du haut pendant le défilement)
    app/Legacy/admin_offres_emploi.php         (téléphone : Modifier, Masquer et Supprimer sur une ligne)
Après le dépôt : Ctrl + Maj + R ; sur téléphone, actualiser deux fois.

CORRECTIFS « STATISTIQUES (UTILISATEUR) » (22/12/2026) : aucune migration, base inchangée.
Fichiers à remplacer ou ajouter :
    resources/views/user/stats.php   (page en pleine largeur, classements en double retirés)
    public/css/ph-stats.css          (nouvelle présentation, ordinateur, tablette et téléphone)
    public/js/ph-stats-ui.js         (NOUVEAU : onglets d’audience, pourcentages, visites sur téléphone)
Après le dépôt : Ctrl + Maj + R ; sur téléphone, actualiser deux fois.

CORRECTIFS « STATISTIQUES (UTILISATEUR) » (22/12/2026) : aucune migration, base inchangée.
Fichiers à remplacer ou ajouter :
    resources/views/user/stats.php
    public/css/ph-stats.css
    public/js/ph-stats-ui.js   (nouveau)
Après le dépôt : Ctrl + Maj + R.

CORRECTIFS « PORTFOLIO : TÉLÉPHONE ET LISTE » (22/12/2026) : aucune migration, base inchangée.
Fichier à remplacer :
    resources/views/user/portfolio-editor.php   (boutons « Modèles » et « Voir le portfolio » sur téléphone ; aperçu qui s’ouvre ; liste sans bouton « Enregistrer »)
Après le dépôt : Ctrl + Maj + R ; sur téléphone, actualiser deux fois.

CORRECTIFS « ABONNEMENTS (ADMINISTRATION) : OFFRES EN PLEINE LARGEUR » (22/12/2026) : aucune migration, base inchangée.
Fichier à remplacer :
    app/Legacy/admin_subscriptions_index.php   (offres sorties du tableau, sur toute la largeur ; plus de vide à gauche)
Après le dépôt : Ctrl + Maj + R.

CORRECTIFS « TEMPLATES (ADMINISTRATION) : BARRE FIXE ET FILTRES » (22/12/2026) : aucune migration, base inchangée.
Fichiers à remplacer :
    app/Legacy/admin_templates_index.php       (recherche et filtres fixés sous la barre du haut ; statut, plan, tri)
    public/js/ph-filtres.js                    (la page Templates gère elle-même sa barre)
Après le dépôt : Ctrl + Maj + R.

CORRECTIFS « OFFRES D'EMPLOI, UTILISATEUR ET ADMINISTRATION » (22/12/2026) : aucune migration, base inchangée.
Mise à jour partielle, fichiers à remplacer :
    app/Legacy/user_offres_emploi.php          (filtre « Lieu de travail » retiré, champs à la même hauteur, barre sur une ligne, historique)
    app/Legacy/admin_offres_emploi.php         (affichage adapté au téléphone, à la tablette et à l'ordinateur)
    public/js/ph-filtres.js                    (titre « Filtres » retiré des pages d'offres)
    resources/views/accueil/ecrans/offres.html (maquette de la page d'accueil)
Après le dépôt : vider le cache du navigateur (Ctrl + Maj + R) ; sur téléphone, actualiser deux fois.

CORRECTIFS « TABLEAU DE BORD, TABLEAUX, POINTS COLORÉS » : aucune migration.
Fichiers à remplacer :
    app/Legacy/admin_dashboard.php
    app/Legacy/admin_users_index.php
    public/css/ph-cards.css
Après le dépôt : Ctrl + Maj + R.

CORRECTIFS « PAYS, CARTES, FACTURE, UTILISATEURS, POLICE » : aucune migration.
Fichiers à remplacer ou ajouter :
    app/Http/Controllers/User/BillingPagesController.php
    app/Legacy/admin_users_index.php
    app/Providers/AppServiceProvider.php
    app/Support/Ui/Theme.php
    public/css/ph-cards.css
    public/js/ph-tx-volet.js
    resources/views/user/transactions.php
    app/Support/PaysInscription.php
    public/js/ph-cartes.js
    public/js/ph-facture.js
Après le dépôt : php artisan optimize:clear (si disponible), puis Ctrl + Maj + R.

CORRECTIFS « LETTRE MOBILE, PARAMÈTRES, HISTORIQUE DE PAIEMENT » (22/12/2026) : aucune migration, base inchangée.
Mise à jour partielle, fichiers à remplacer :
    resources/views/user/partials/letter-editor.php      (bouton « Télécharger » sous le formulaire retiré)
    resources/views/user/lettre-editor.php               (boutons du bas masqués pendant la saisie sur téléphone)
    resources/views/accueil/ecrans/lettre.html           (maquette de la page d'accueil : même retrait)
    public/css/letter-editor.css                         (sélecteurs CV / offre en vrais boutons, champs en colonne, photo, boutons du bas)
    app/Legacy/user_parametres.php                       (page Paramètres : nouvelle disposition, sans icônes ni emojis, responsive)
    app/Support/Ui/Theme.php                             (sélecteur de thème : option sans icônes, utilisée par Paramètres)
    resources/views/user/transactions.php                (historique de paiement : refonte responsive)
Après le dépôt : vider le cache du navigateur (Ctrl + Maj + R) ; sur téléphone, actualiser deux fois.

CORRECTION « FERMETURE DU PAIEMENT » (21/12/2026) : aucune migration. Fermer le paiement libère le bouton et marque « Annulé ».
Mise à jour partielle, fichiers à remplacer :
    app/Services/Payment/PaymentService.php
    app/Support/Paiement/PaiementAffichage.php
    app/Http/Controllers/User/PaymentController.php
    app/Http/Controllers/User/LiveController.php
    app/Http/Controllers/Admin/PaiementsLiveController.php
    app/Legacy/admin_payment_history.php
    routes/web.php
    public/js/ph-paiement.js
    resources/views/user/paiement.php
    resources/views/user/payer.php
    resources/views/user/payer-cv.php
    resources/views/user/transactions.php

PORTFOLIOHUB : SITE COMPLET À METTRE EN LIGNE, VERSION v1.25.2 (20/12/2026)
==========================================================================

Ce dossier remplace TOUT le contenu du serveur. v1.25.2 = v1.25.1 (audit de sécurité) + correction des redirections après connexion / inscription.
Aucune migration, base inchangée. Le .env est celui de la v1.25.1.

0 quater. NOUVEAU DANS v1.25.2 : REDIRECTIONS APRÈS CONNEXION ET INSCRIPTION
---------------------------------------------------------------------------
  Symptôme : après connexion ou inscription, on arrivait parfois au mauvais endroit (un utilisateur vers l'administration, un administrateur vers
  une page utilisateur, ou une page technique).
  Cause : Laravel garde dans la session du navigateur « la dernière page protégée demandée » et y renvoie la PROCHAINE personne qui se connecte,
  sans regarder qui elle est. Ce souvenir se remplissait tout seul : visite de /admin sans être connecté, ou appel de fond (notifications,
  statistiques, /api/...) échoué parce que la session avait expiré.
  Correction : une seule règle (app/Support/RedirectionApresConnexion.php) pour la connexion, l'inscription et Google / Facebook :
    - une page n'est reprise que si c'est une vraie page de CE site (jamais une API, un appel de fond, un fichier, une page de connexion) ;
    - un administrateur n'est renvoyé que vers une page d'administration ; tout autre compte, jamais vers l'administration ;
    - sinon : tableau de bord de son rôle ; le souvenir est toujours effacé.
  Tests : PHP 2433 réussis / 0 échec (dont 47 sur les redirections), JavaScript 13 fichiers sur 13.

  MISE À JOUR PARTIELLE (serveur déjà en v1.25.1) : déposer, en remplaçant (même session FileZilla) :
        app/Support/RedirectionApresConnexion.php   (nouveau)
        app/Http/Controllers/Auth/LoginController.php
        app/Http/Controllers/Auth/RegisterController.php
        app/Http/Controllers/Auth/OAuthController.php
     Après le dépôt : se déconnecter, puis tester dans l'ordre : connexion utilisateur, connexion administrateur, inscription.


0 ter. NOUVEAU DANS v1.25.1 (audit de sécurité)
-----------------------------------------------
  1. LARAVEL 12.71.0 -> 12.77.0 (dossier vendor/laravel/framework). La 12.71.0 avait 17 avis de sécurité publiés, dont 2 de gravité ÉLEVÉE
     (déni de service par un corps JSON piégé ou une validation numérique) et plusieurs contournements de validation. Tous sont corrigés.
     Carbon (2 avis moyens) est laissé tel quel : ils ne concernent que isoFormat / translatedFormat / CarbonInterval::fromString avec du texte
     d'utilisateur, et le site n'appelle jamais ces fonctions ; la mise à jour exigerait un nouveau paquet absent ici.
  2. CODES À USAGE UNIQUE (inscription, mot de passe oublié) : en plus de la limite par adresse IP et session, une limite PAR ADRESSE E-MAIL VISÉE
     (5 demandes de code par heure, 10 essais de code par 30 minutes). Avant, les essais n'étaient comptés que dans la session de l'attaquant :
     un robot repartait d'une session neuve pour obtenir de nouveaux essais sur la même victime.
  3. POLITIQUE DE SÉCURITÉ DU NAVIGATEUR (CSP) : retrait de accounts.google.com et connect.facebook.net des scripts autorisés (jamais chargés par
     le site, et connus pour servir à contourner une CSP) ; Permissions-Policy étendue (USB, Bluetooth, capteurs, etc. refusés).
  4. APP_URL renseigné dans le .env (https://porfoliohub.alwaysdata.net). Il était vide : les e-mails de relance envoyés par les tâches
     planifiées contenaient des liens sans adresse de site, donc inutilisables. SI VOTRE SITE EST SUR UN AUTRE NOM DE DOMAINE, corrigez cette ligne.
  Vérifié : adresse IP des visiteurs (un « X-Forwarded-For » falsifié est déjà sans effet avec le réglage actuel, testé sur le noyau réel),
  injections SQL, XSS, redirections, envois de fichiers, signature du webhook, accès aux fichiers d'autrui, mass-assignment : rien à corriger.
  Tests : PHP 2386 réussis / 0 échec, JavaScript 13 fichiers sur 13.

  MISE À JOUR PARTIELLE (serveur déjà en v1.25.0) : supprimer le dossier vendor/laravel/framework/src du serveur, puis déposer, en remplaçant :
        vendor/laravel/framework/   (dossier entier)
        vendor/composer/installed.json
        vendor/composer/installed.php
        app/Http/Middleware/SecurityHeaders.php
        app/Providers/AppServiceProvider.php
        .env   (remplace celui du serveur ; il est identique sauf APP_URL)
     Tout dans la même session FileZilla, puis tester : connexion, mot de passe oublié, un paiement test, l'installation de l'application.


0. NOUVEAU DANS v1.25.0
-----------------------
  - Application installable (D-062) : bouton « Installer l'application » (fenêtre d'installation sur Chrome, Edge, Android ; marche à suivre
    sur iPhone), icônes, page « Pas de connexion ». Aucune page ni donnée n'est gardée hors ligne (paiements et offres toujours à jour).
    Il faut le HTTPS pour l'installer sur téléphone : le site en ligne l'a.
  - Connexion et inscription Google / Facebook refaites (D-061) : page « Confirmer » avant toute création ou liaison de compte ;
    jeton Google vérifié (émetteur, destinataire, expiration, nonce) ; Facebook en Graph API v25.0 avec jeton contrôlé et appsecret_proof.
    Sécurité : jamais de liaison automatique à un compte dont l'e-mail n'est pas vérifié ni à un compte administrateur ; Facebook ne relie
    jamais un compte existant ; limite de 20 essais par minute ; la réinitialisation du mot de passe confirme l'e-mail et retire un lien
    Facebook posé sur une adresse non confirmée.
  - Quatre nouveaux modèles de lettre de motivation ; pieds de page et en-tête de l'accueil harmonisés (une seule liste de liens) ;
    historique de paiement simplifié pour l'utilisateur (l'identifiant du fournisseur de paiement et l'adresse IP ne sont plus envoyés au navigateur).
  - Les adresses de retour Google / Facebook ne changent pas : rien à modifier dans leurs consoles.

  SI LE SERVEUR A DÉJÀ LA v1.24.0 : il suffit de déposer, en remplaçant, ces 33 fichiers de ce dossier (même chemin) :
        app/Http/Controllers/Auth/OAuthController.php
        app/Http/Controllers/Auth/PasswordResetController.php
        app/Http/Controllers/User/BillingPagesController.php
        app/Http/Middleware/InjectLiveScript.php
        app/Legacy/pub_404.php
        app/Legacy/pub__footer_public.php
        app/Legacy/pub_accueil.php
        app/Support/Letter/LetterTemplates.php
        app/Support/Paiement/PaiementAffichage.php
        config/ph_nav.php
        config/portfoliohub.php
        resources/views/auth/login.php
        resources/views/auth/register.php
        resources/views/letter/page.php
        resources/views/user/dashboard.php
        resources/views/user/partials/sidebar.php
        resources/views/user/transactions.php
        routes/web.php
        app/Http/Controllers/ApplicationController.php         (nouveau)
        app/Legacy/pub__liens_site.php                         (nouveau)
        public/hors-ligne.html                                 (nouveau)
        public/img/app/apple-touch-icon.png                    (nouveau)
        public/img/app/favicon-32.png                          (nouveau)
        public/img/app/icone-192.png                           (nouveau)
        public/img/app/icone-512.png                           (nouveau)
        public/img/app/icone-maskable-512.png                  (nouveau)
        public/js/ph-installer.js                              (nouveau)
        public/sw.js                                           (nouveau)
        resources/views/auth/oauth-confirm.php                 (nouveau)
        resources/views/letter/templates/horizontal.php        (nouveau)
        resources/views/letter/templates/informel.php          (nouveau)
        resources/views/letter/templates/metro.php             (nouveau)
        resources/views/letter/templates/vertical.php          (nouveau)
     Le .env du serveur ne change pas : ne le touchez pas.
     Déposez-les TOUS dans la même session FileZilla (un dépôt partiel mélange les versions : erreurs 500).
     Après le dépôt : ouvrez le site, puis testez (1) la connexion Google, (2) le lien « Installer l'application » du pied de page.
     Sinon (serveur plus ancien) : suivez la procédure complète du § 3.


0 bis. DÉJÀ DANS v1.24.0 (D-060)
--------------------------------
  - Historique des paiements (client et administration) : numéro COMPLET qui a payé, statut du site et statut Moneroo,
    montant payé frais compris. Cliquer sur une ligne ouvre une fenêtre de détail sobre, comme celle des offres d'emploi.
  - Tableau de bord et page Retraits : soldes vrais (payé par les clients, frais, reçu, RETIRABLE), calculés pareil partout.
  - Retraits Moneroo réparés (ils échouaient même quand Moneroo acceptait) ; erreurs techniques affichées en détail ;
    les retraits en attente se mettent à jour seuls (et par le webhook Moneroo « payout »).
  - Un bouton cliqué reste inactif jusqu'à la fin de son action : plus de double clic, double paiement ni double envoi.
  - Formulaires du CV, de la lettre et du portfolio : les champs d'une ligne s'agrandissent quand le texte est long.
  - Au premier chargement, la base reçoit de nouvelles colonnes (rien n'est modifié ni supprimé).

  SI LE SERVEUR A DÉJÀ LA v1.23.0 : il suffit de déposer, en remplaçant, ces 29 fichiers de ce dossier (même chemin) :
        app/Console/Commands/PaiementsRattrapage.php
        app/Http/Controllers/MonerooWebhookController.php
        app/Http/Controllers/User/BillingPagesController.php
        app/Http/Middleware/AntiDoublon.php                   (nouveau)
        app/Http/Middleware/SecurityHeaders.php
        app/Legacy/admin_api_admin_retraits_create.php
        app/Legacy/admin_api_admin_retraits_verify.php
        app/Legacy/admin_dashboard.php
        app/Legacy/admin_layout.php
        app/Legacy/admin_payment_history.php
        app/Legacy/admin_retrait.php
        app/Legacy/user_api_upload_avatar.php
        app/Services/Payment/MonerooPaiement.php
        app/Services/Payment/MonerooRetraits.php              (nouveau)
        app/Support/Legacy/ph_live.js
        app/Support/Paiement/PaiementAffichage.php
        app/Support/Paiement/RetraitSuivi.php                 (nouveau)
        app/Support/Paiement/Soldes.php                       (nouveau)
        bootstrap/app.php
        database/migrations/2026_12_21_000001_paiements_numero_payeur.php (nouveau)
        public/css/ph-champ-auto.css                          (nouveau)
        public/css/ph-tx-volet.css                            (nouveau)
        public/js/ph-champ-auto.js                            (nouveau)
        public/js/ph-tx-volet.js                              (nouveau)
        resources/views/user/cv-editor.php
        resources/views/user/lettre-editor.php
        resources/views/user/portfolio-editor.php
        resources/views/user/transactions.php
        routes/web.php
     ET le fichier .env de ce dossier (il contient le secret du webhook : sans lui, le webhook répond « 503 »).
     Déposez-les TOUS dans la même session FileZilla (un dépôt partiel mélange les versions : erreurs 500).
     Sinon (serveur plus ancien) : suivez la procédure complète du § 3.


1. CONTENU DU DOSSIER (environ 142 Mo, 6 584 fichiers)
------------------------------------------------------
  .htaccess        envoie tout vers public/ et interdit les dossiers internes (si la racine du site n'est pas public/)
  .env             réglages et clés du serveur, repris tels quels de D:\SAAS (identiques à ceux en ligne)
  artisan          nécessaire à la tâche planifiée (il MANQUAIT dans la copie du serveur, voir § 4)
  composer.json    description du projet (non accessible depuis le web)
  app/ bootstrap/ config/ database/ resources/ routes/   le code du site
  vendor/          les bibliothèques (Laravel), avec leur table de chargement refaite pour ce dossier
  public/          la partie visible : pages, styles, scripts, images, et public/uploads/ = fichiers des utilisateurs
  storage/         dossiers de fonctionnement, vides (le site les remplit seul) ; storage/app/.uploads_migrated indique
                   que les anciens fichiers des utilisateurs sont déjà recopiés


2. RETIRÉ PAR RAPPORT AU SERVEUR (inutile au site)
--------------------------------------------------
  node_modules/                 outils de test sur le poste (1 613 fichiers), jamais utilisés par le site
  docs/  tests/  tools/         documentation, tests et outils du poste de développement
  uploads/ (ancien dossier)     98 Mo : tout est déjà recopié dans public/uploads/ (136 fichiers sur 136 utiles)
  storage/app/images-originales/  originaux des images de connexion et d'accueil avant allègement (14 Mo, non utilisés)
  storage/logs/ et caches       journaux et caches anciens (le site recrée ce qu'il lui faut)
  A_LIRE.txt de la v1.8.0, .env.example, .gitignore, .gitattributes
  whatsapp-pont/                non déposé : programme facultatif à part (pont WhatsApp par code QR), il ne tourne pas
                                sur le serveur aujourd'hui ; le déposer seulement le jour où vous l'activez.


3. PROCÉDURE DE REMPLACEMENT (FileZilla)
----------------------------------------
  ⚠️ IMPORTANT : la copie D:\SAAS date du 18/12/2026. Les photos, avatars et pièces jointes envoyés par les
  utilisateurs DEPUIS cette date existent seulement sur le serveur. Pour ne rien perdre :

  a) Sur le serveur, supprimez tout SAUF ces deux dossiers :
        public/uploads/      (fichiers des utilisateurs)
        storage/app/         (pièces jointes du support, marqueurs)
     Vous pouvez donc supprimer : app, bootstrap, config, database, docs, node_modules, resources, routes, tests,
     tools, uploads (ancien), vendor, storage/framework, storage/logs, public/css, public/js, public/img,
     public/fonts, public/index.php, public/robots.txt, .htaccess, .env, A_LIRE.txt, .env.example, .gitignore,
     .gitattributes.

  b) Déposez TOUT le contenu de ce dossier à la racine du site (là où étaient app/, public/, vendor/…).
     Quand FileZilla signale qu'un fichier existe déjà dans public/uploads/ ou storage/app/ :
     choisissez « Ignorer » (cocher « Toujours utiliser cette action ») : on garde la version du serveur.

  c) Ouvrez le site. Au premier chargement il met la base à jour seul (nouvelles tables et colonnes depuis la
     v1.8.0), sans toucher aux données : rien à lancer. Ce premier chargement peut prendre quelques secondes.

  d) Les utilisateurs connectés devront se reconnecter une fois (les sessions sont repartues à zéro).

  Si vous préférez vraiment tout supprimer, public/uploads/ et storage/app/ compris : téléchargez d'abord ces
  deux dossiers depuis le serveur JUSTE AVANT, et remettez-les à la place de ceux de ce dossier.


4. À VÉRIFIER UNE FOIS EN LIGNE
-------------------------------
  - alwaysdata › Web › Sites : « Racine » = le sous-dossier public du site, PHP 8.2 ou plus
    (à défaut, le .htaccess de la racine fait le renvoi vers public/).
  - alwaysdata › Tâches planifiées, chaque minute :
        php /chemin/complet/du/site/artisan schedule:run
    La copie du serveur n'avait PAS le fichier artisan : si cette tâche existe, elle échouait (chasses d'offres,
    relances automatiques). Il est maintenant dans le dossier ; vérifiez que le chemin de la tâche est le bon.
  - Page d'accueil, connexion, création d'un CV, offres d'emploi : tout doit s'afficher normalement.

5. PAIEMENTS : À FAIRE UNE FOIS EN LIGNE (v1.23.0, complété en v1.24.0)
--------------------------------------------------
  a) Tâche planifiée chaque minute (§ 4) : INDISPENSABLE. Elle re-vérifie toutes les 5 minutes les paiements restés
     en attente (client parti avant la fin, réseau coupé). Sans elle, un paiement réussi dont le client a fermé la
     page n'est activé qu'à sa prochaine visite de la page de paiement.
  b) Webhook Moneroo : le secret que vous avez choisi est déjà dans le .env de ce dossier (MONEROO_WEBHOOK_SECRET) ;
     l'adresse déclarée chez Moneroo doit être  https://porfoliohub.alwaysdata.net/webhooks/moneroo  (même secret).
     Vérification : ouvrir cette adresse dans le navigateur doit répondre « 405 » (méthode refusée), pas « 503 ».
     Si vous changez le secret chez Moneroo, changez-le aussi dans le .env du serveur. Webhook Sandbox : seulement si
     vous testez en mode Sandbox, avec la même adresse et le même secret.
     Sans webhook, tout fonctionne quand même (retour du client, suivi, relance toutes les 5 minutes) ; avec, la
     confirmation arrive en quelques secondes même si le client a tout fermé.
  c) Essai réel conseillé : un petit paiement (votre propre compte), puis vérifier dans Historique : montant payé,
     frais, moyen (MTN, Moov…), numéro complet ; et dans l'administration › Historique des paiements.
  d) Anciens paiements (montant et moyen réels) : rien n'est fait automatiquement. La commande
     php artisan ph:paiements-rattrapage   montre ce qu'elle retrouverait, SANS RIEN ÉCRIRE ; l'écriture (--apply)
     ne se fera que sur votre décision.
  e) (v1.24.0) Numéros complets des anciens paiements : php artisan ph:paiements-rattrapage --numeros  montre ce
     qu'elle retrouverait SANS RIEN ÉCRIRE ; l'écriture (--numeros --apply) ne se fera que sur votre décision.
  f) (v1.24.0) Retraits : faites d'abord un PETIT retrait réel (ex. 100 F) vers votre propre numéro, au format
     international sans « + » (ex. 22997123456), méthode du bon pays (mtn_bj, moov_bj…). En cas de refus, le message
     affiché donne l'erreur exacte de Moneroo (code, champ en cause) : envoyez-la-moi telle quelle.
`
