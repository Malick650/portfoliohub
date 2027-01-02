# Journal des évolutions

> Document permanent : une entrée par intervention qui modifie au moins un fichier, **la plus récente en haut**.
> L'historique antérieur au 12/12/2026 (reconstruction v45 → v58) est dans `MIGRATION_STATUS.md` (archive gelée).
> Ne jamais réécrire une entrée passée : ajouter une correction dans une nouvelle entrée si nécessaire.

## Modèle d'entrée

```markdown
## JJ/MM/AAAA — Titre court

- **Demande** : ce que l'utilisateur a demandé (une ou deux phrases).
- **Changements** : ce qui a été fait, et pourquoi.
- **Fichiers** : fichiers créés / modifiés / supprimés.
- **Décisions** : fiches D-xxx créées ou modifiées (ou « aucune »).
- **Tests lancés** : commande exacte et résultat réel ; « aucun » si rien n'a été exécuté (dire pourquoi).
- **Documentation mise à jour** : ARCHITECTURE / DECISIONS / ETAT_ACTUEL / document de module.
- **Reste à faire / points d'attention** : ce qui n'est pas terminé ou pas vérifié.
```

---
## 02/01/2027 — Deuxième vérification des administrateurs

- **Demande** : protéger l'entrée de l'administration ; table en production acceptée par le propriétaire.
- **Changements** : page `/admin-verification` (entrer, activer, gérer appareils et codes), contrôle sur toutes les pages réservées d'un compte administrateur, fenêtre de confirmation avant les actions sensibles, alerte au centre de commandement quand un mot de passe juste est suivi de trois refus.
- **Fichiers** : `DoubleAdmin`, `CleAcces`, `RefusCle`, `DoubleVerification`, `DoubleAdminController`, `DoubleAdminZero`, `double-admin.php`, `ph-double.js`, migration `2027_01_02_000004_cles_admin` (créés) ; `LoginController`, `RedirectionApresConnexion`, `Securite`, `shims.php`, `admin_layout.php`, `admin_settings.php`, `bootstrap/app.php`, `routes/web.php`.
- **Décisions** : D-188.
- **Tests lancés** : séries PHP et JavaScript complètes, sans échec (49 contrôles nouveaux). Site local : activation, codes, appareil imité, confirmation puis reprise de l'action ; attaque avec un mot de passe volé : pages et API refusées, neuvième essai bloqué.
- **Reste à faire / points d'attention** : pas essayé avec l'empreinte d'un vrai téléphone. Étapes 2, 5, 6 et 7 du plan de sécurité.

## 02/01/2027 — Essais de connexion : compteurs et attaques réparties

- **Demande** : force brute traitée avec rigueur ; limites par adresse IP et par e-mail visibles au centre de commandement.
- **Changements** : deux tableaux (par adresse, par e-mail visé masqué), limite touchée écrite en clair, alertes pour les attaques réparties, blocage automatique d'une adresse qui essaie dix comptes, compteur à part pour les appareils connus.
- **Fichiers** : `EssaisConnexion` (créé), `LoginController`, `AppServiceProvider`, `bootstrap/app.php`, `Securite`, `Garde`, `admin_commande.php`, `ph-commande.js`.
- **Décisions** : D-187. Aucune migration.
- **Tests lancés** : séries PHP et JavaScript complètes ; essai sur le site local : sixième mot de passe refusé.
- **Reste à faire / points d'attention** : étapes 1, 2, 5, 6 et 7 du plan de sécurité.

## 02/01/2027 — CV d'exemple des modèles : plus un développeur

- **Demande** : éviter les exemples de développeur (suite de D-186).
- **Changements** : un seul CV d'exemple (responsable commercial) pour l'accueil, la page Modèles et les trois aperçus ; images et films refaits.
- **Aussi** : les films montraient l'adresse du site local (`127.0.0.1`), l'outil écrit maintenant jobespace.com ; l'heure des relances d'abonnement suit l'horloge de l'application, sinon les tests échouaient après 20 h.
- **Fichiers** : `Ecrans`, `Galerie`, trois aperçus hérités, `accueil/demos.php`, `accueil/ecrans/cv.html`, `public/img/{galerie,accueil,demos}`.
- **Tests lancés** : séries PHP et JavaScript complètes ; images comparées aux anciennes.
- **Reste à faire / points d'attention** : le portfolio d'exemple (« Designer UI/UX & Développeuse Front-End ») et ses films ne sont pas encore changés ; les films `portfolio-ordi` et `lettre-ordi` sont à refaire aussi pour l'adresse.

## 02/01/2027 — Offres validées avant publication, exemples des champs

- **Demande** : chaque offre de recruteur validée par l'administrateur, prévenu par e-mail même déconnecté ; plus ses informations ni de métiers de développeur dans les exemples des champs.
- **Changements** : aucune offre déposée n'est publiée seule ; liens examinés et signalés ; faille corrigée (renvoyer l'offre d'un autre donnait des droits dessus) ; exemples refaits.
- **Fichiers** : `LiensSuspects`, `Exemples` (créés), `DepotOffre`, `Pipeline`, `Detecteur`, `Droits`, `PushService`, `admin-detecteur.js`, éditeurs de CV et de portfolio, traductions du CV Studio.
- **Décisions** : D-185, D-186.
- **Tests lancés** : séries PHP et JavaScript complètes ; écrans regardés sur le site local.
- **Reste à faire / points d'attention** : le CV montré dans l'aperçu des modèles et les vidéos de l'accueil gardent un exemple de développeur.

## 02/01/2027 — Diffusion avec le nom de chaque personne

- **Demande** : écrire « Salut » suivi du prénom ou du nom de chaque destinataire.
- **Changements** : trois boutons sous « Contenu du message », aperçu en direct, modèles de message avec le prénom ; la mention du HTML, qui n'était plus vraie, est retirée.
- **Fichiers** : `Diffusion`, `PushService`, `admin_diffusion.php`, `ph-diffusion.js`, `ph-diffusion.css`.
- **Décisions** : D-184.
- **Tests lancés** : séries PHP et JavaScript complètes ; page regardée sur ordinateur et téléphone.
- **Reste à faire / points d'attention** : rien.

## 02/01/2027 — E-mail quand un portfolio est aimé

- **Demande** : prévenir par un e-mail bien fait la personne dont le portfolio est aimé, pour la faire revenir ; signature propre sur tous les e-mails.
- **Changements** : e-mail groupé, un par jour au plus ; case dans Paramètres › Notifications et dans les e-mails automatiques de l'administration. Tous les e-mails du site passaient déjà par le modèle signé : un test le garantit maintenant.
- **Fichiers** : `CourrielJaime` (créé), `Courriel`, `EnvoisAuto`, `NotifPrefs`, `routes/console.php`.
- **Décisions** : D-183.
- **Tests lancés** : séries PHP et JavaScript complètes ; rendu de l'e-mail regardé.
- **Reste à faire / points d'attention** : l'arrivée en boîte de réception dépend aussi de Gmail et Yahoo ; à vérifier avec un vrai « j'aime » en ligne.

## 02/01/2027 — Grands montants faciles à lire

- **Demande** : espaces ou virgules dans les chiffres d'affaires de huit chiffres, selon la devise.
- **Changements** : les milliers étaient séparés par une espace fine presque invisible ; espace normale partout, écriture anglaise pour dollar, livre et dollar canadien. Nombre de vues du réseau social : le séparateur s'écrivait en toutes lettres à partir de 1 000 vues, corrigé.
- **Fichiers** : `Devises`, `Chiffres`, `Outils`, `SoldesPasserelles`, `Statistiques`, `ph-devise.js`, `ph-commande.js`, `ph-retrait.js`, `ph-stats.js`, pages de paiement, tableau de bord, `social.php`.
- **Décisions** : D-182.
- **Tests lancés** : séries PHP et JavaScript complètes ; écrans regardés sur le site local.
- **Reste à faire / points d'attention** : rien.

## 02/01/2027 — Fenêtre « Adapter mon CV » en mode sombre

- **Demande** : suite de l'essai en ligne de la v1.48.0.
- **Changements** : noms des CV et bouton « Annuler » illisibles en mode sombre ; fenêtre d'une offre un peu plus large, « Adapter mon CV à l'offre d'emploi » y respire ; « Tes compétences » devient « Vos compétences » ; bouton « Importer mon CV ».
- **Fichiers** : `ph-adapter-cv.css`, `ph-adapter-cv.js`, `user_offres_emploi.php`, `ClassementPersonnel`.
- **Décisions** : aucune.
- **Tests lancés** : série PHP complète, `offres.test.cjs`, écran regardé en sombre et en clair à 390 et 1366 px.
- **Reste à faire / points d'attention** : rien.

## 02/01/2027 — Offres : compatibilité, langue du pays, CV déjà adaptés ; fenêtres et alertes

- **Demande** : voir l'annonce et la compatibilité ; copier le lien en administration ; « Attaque en cours » incompréhensible ; pays du compte fixe et offres dans sa langue ; « Ce que je cherche » resté coché et mal rempli ; CV déjà adapté repéré, recherche parmi les CV, boutons fixes ; boutons de fenêtres à parts égales ; offres d'emploi en dernier dans la barre latérale ; boutons des offres de l'administration à parts égales ; onglet « Services » des paiements contrôlé.
- **Changements** : voir D-176 à D-181. L'onglet restait coché quand on rappuyait sur une catégorie déjà choisie. L'alerte venait d'un robot cherchant des fichiers WordPress, absents du site : tout avait été refusé.
- **Fichiers** : `Compatibilite`, `LangueOffres` (créés) ; `JobSearchEngine`, `ProfilRecherche`, `AnalyseAnnonce`, `JobSearchController`, `CvAiController`, `CvService`, `Securite`, `Garde`, `user_offres_emploi.php`, `user_parametres.php`, `user_api_update_profile.php`, `admin_offres_emploi.php`, `admin_payment_methods.php`, `admin_payment_history.php`, `ph_nav.php`, `ph-adapter-cv.js/css`, `ph-polices.css`, `studio.form.js`, `studio.importer.js`.
- **Décisions** : D-176 à D-181.
- **Tests lancés** : séries PHP et JavaScript complètes ; nouveaux groupes dans `offres_d173.php` ; écrans regardés à 390 et 1366 px.
- **Reste à faire / points d'attention** : installé en ligne le même jour (v1.48.0).

## 02/01/2027 — Adapter son CV et partager depuis chaque offre

- **Demande** : bouton pour adapter son CV à une offre, avec l'offre et le CV déjà choisis à l'arrivée ; lien de chaque offre à copier ou partager, vers une page soignée avec d'autres offres en bas ; retirer « Supprimer l'historique » des notifications.
- **Changements** : boutons « Adapter mon CV » et « Partager » sur chaque offre et dans sa fiche ; fenêtre de choix du CV (existant, fichier, photo) ; formulaire ouvert avec l'offre, document lu tout seul ; page publique `/emploi/{id}-{titre}` ; offres voisines ; fenêtres d'invitation retenues quand on vient pour une offre précise ; bouton, fenêtre et adresse de suppression des notifications retirés.
- **Fichiers** : `OffrePartagee`, `offre-partagee.php`, `ph-adapter-cv.js/css`, `ph-partager-offre.js` (créés) ; `user_offres_emploi.php`, `studio.importer.js`, `CvStudioBoot`, `CvAiController`, `SeoController`, `JobSearchEngine`, `NotificationController`, `notifications.php`, `popup-quota.php`, `_haut.php`, `ph-guide.css`, `cv-studio.css`, `routes/web.php`.
- **Décisions** : D-173, D-174, D-175.
- **Tests lancés** : séries PHP et JavaScript complètes ; `offres_d173.php` et `offres.test.cjs` (nouveaux) ; parcours essayé sur le site local avec un CV existant et avec un fichier, à 390 et 1366 px.
- **Reste à faire / points d'attention** : pas encore installé en ligne. La prise de photo se vérifie sur un vrai téléphone ; l'aperçu dans WhatsApp et Facebook se vérifie en ligne.

## 02/01/2027 — Recherches retirables, notifications par appareil, phrases comprises

- **Demande** : historique des recherches visible et retirable, toutes les compétences des CV, invitation à compléter ses réglages ; notifications égales selon les comptes ; langage naturel ; « attaque en cours » affiché pour un paiement ; administration sans rechargement.
- **Changements** : croix sur chaque recherche ; un réglage retiré ne revient plus ; fenêtre d'invitation ; état et essai des notifications dans Paramètres ; abonnement ancien remplacé ; signature de paiement refusée sortie des attaques et du blocage automatique ; façons de parler, quartiers et anglais simple compris ; un texte déjà traduit ne repart plus à l'IA ; cache périmé retiré chaque nuit.
- **Contrôle de l'administration** : 18 pages ouvertes une par une sur le site local, sans erreur ; aucune action ne recharge la page.
- **Fichiers** : `Historique`, `ProfilRecherche`, `JobSearchEngine`, `Phrase`, `OpportunitesController`, `user_offres_emploi.php`, `PushService`, `ph-cloche.js`, `sw.js`, `user_parametres.php`, `Garde`, `Securite`, `Traducteur`, `MenageCache` (créé), `routes/web.php`, `routes/console.php`.
- **Décisions** : D-168 à D-172.
- **Tests lancés** : séries PHP et JavaScript complètes ; `recherches_d168.php` (nouveau) ; écrans regardés à 390 px.
- **Reste à faire / points d'attention** : pas encore installé en ligne. L'arrivée d'une vraie notification se vérifie en ligne (impossible sur le site local, P-26).

## 02/01/2027 — Assistant du site, suivi d'une personne, recherche qui continue seule

- **Demande** : chat IA « un peu comme l'icône de support », placé dans le menu Aide ; dans « Mes outils », réussite des extractions, résultats des recherches réseau par réseau, parcours d'une personne, suivi de la tâche planifiée ; chercher plus et mieux sans attendre.
- **Changements** : assistant (guide, réponse gardée, puis IA) ; recherche d'une personne et son pas à pas ; onglet « Recherches d'offres » ; réussite comptée par demande et non par modèle essayé ; suite automatique sous 5 offres ; recherche du soir tournée vers les recherches mal servies ; clé API désactivée plus jamais appelée (une tâche en cours gardait la clé IA en mémoire, et la lecture de CV la reprenait en secours) ; case « Je ne suis pas un robot » exigée même quand Cloudflare est en panne, et avant Google et Facebook.
- **Fichiers** : `ApiKeyStore`, `AiTextService`, `pub_api_ai_extract.php` ; `Assistant`, `AssistantController`, `Suivi`, `Recherches` (créés) ; `ph-chat.js/css`, `ph-commande.js/css`, `admin_commande.php`, `Mesures`, `Trafic`, `Parcours`, `AiModels`, `OpportunitesVeille`, `OpportunitesController`, `user_offres_emploi.php`, `sidebar.php`.
- **Décisions** : D-162 à D-167.
- **Tests lancés** : séries PHP et JavaScript complètes ; 32 contrôles nouveaux ; écrans regardés à 390 px et sur ordinateur.
- **Reste à faire / points d'attention** : v1.47.0 installée et essayée en ligne le même jour. Ce lot-ci n'est pas encore installé. La qualité des réponses de l'assistant avec la vraie IA se vérifie en ligne.

## 02/01/2027 — Suggestions dans tout le formulaire, vidéos plus rapides

- **Demande** : des suggestions aux bons endroits (projets, formation, « Pourquoi me choisir », témoignages…), à accepter ou non ; démarrage rapide des vidéos.
- **Changements** : puces par métier sous Langues, Diplômes, Points forts, Services, Questions ; boutons « Suggestions de l'IA » et mise en forme revenus dans cinq descriptions du portfolio ; message prêt pour demander un avis ; puces mieux visibles ; connexion au lecteur vidéo ouverte avant l'appui dans les modèles à fenêtre.
- **Fichiers** : `SuggestionsMetier`, `SuggestionController`, `ph-suggestions.js`, `ph-portfolio-texte.js`, `ph-video.js`.
- **Décisions** : D-161.
- **Tests lancés** : séries PHP et JavaScript complètes ; 6 contrôles nouveaux ; formulaires regardés à 390 px.
- **Reste à faire / points d'attention** : le temps de démarrage réel d'une vidéo dépend aussi de YouTube et de la connexion du visiteur ; il n'a pas été mesuré.

## 02/01/2027 — Guide illustré, visite guidée, parcours des inscrits

- **Demande** : un vrai cours en images sur chaque écran ; « Guide » à la place de la deuxième option du menu Aide ; visite guidée avec beaucoup plus d'étapes et sans « Sauter le tour » ; savoir où les inscrits s'arrêtent.
- **Changements** : page `/guide` ; menu Aide de gauche avec icônes et descriptions ; visites étendues à toutes les pages (celle des statistiques ne trouvait plus ses éléments) ; onglet « Parcours ». Corrigé en passant : quitter « Ce que je cherche » ne changeait pas la page ; des loisirs étaient pris pour des compétences ; trois pages affichaient le plan écrit dans la base même sans paiement ; page des offres passée au vouvoiement.
- **Fichiers** : `GuideUtilisation`, `Parcours`, `guide-utilisation.php`, `ph-guide-utilisation.css/js`, `resources/guide/`, `public/img/guide/`, `photographier-guide.mjs` (créés) ; `ph-visite.js`, `sidebar.php`, `ph_nav.php`, `user_offres_emploi.php`, `JobSearchEngine`, `ProfilRecherche`, `PlanService`, `Referencement`.
- **Décisions** : D-159, D-160.
- **Tests lancés** : séries PHP et JavaScript complètes ; 17 contrôles nouveaux ; présence des étapes de visite contrôlée sur 14 pages à 390 et 1280 px.
- **Reste à faire / points d'attention** : sur téléphone, quelques étapes n'ont pas d'élément à montrer et sont sautées. Essai en ligne groupé à la fin.

## 02/01/2027 — Devise du site, et réponse exacte de la passerelle

- **Demande** : un retrait affichait « succès » alors que la passerelle montrait une erreur ; tout doit refléter la passerelle. Une seule devise, réglée dans les Paramètres, pour tous les prix.
- **Changements** : la fenêtre de retrait attend la réponse de la passerelle et montre son message mot pour mot ; une réponse « success » contredite par la passerelle n'est plus « Réussi », même pour les anciens retraits. Compte d'essai envoyé comme un nombre (documentation Moneroo). Devise du site dans Paramètres › Général : accueil, plans, services, paiement, administration ; somme en francs CFA écrite avant de payer.
- **Fichiers** : `RetraitSuivi`, `ErreursPasserelle`, `PrixSaisis` (créé), `Devises`, `TauxChange`, `DeviseController`, `admin__devise_site.php` (créé), `admin_retrait.php`, `ph-retrait.js`, `admin_subscriptions_index.php`, `Tarifs`, pages de prix et de paiement.
- **Décisions** : D-157, D-158.
- **Tests lancés** : séries PHP complètes et tests JavaScript ; six devises en aller-retour ; pages regardées à 375 et 1291 px.
- **Reste à faire / points d'attention** : essai en ligne groupé, à la fin du lot. La passerelle KKiaPay reliée à Moneroo refuse les retraits réels (code 401) : à reconnecter par le propriétaire.

## 02/01/2027 — Numéros d'essai des paiements

- **Demande** : mettre tous les numéros d'essai, sur une rangée qui défile, avec l'icône de chaque passerelle.
- **Changements** : voir D-155. L'ancien encadré (deux numéros) est remplacé.
- **Fichiers** : `NumerosEssai.php`, `admin__numeros_essai.php`, `admin_payment_methods.php`.
- **Décisions** : D-155.
- **Tests lancés** : série PHP complète ; page regardée à 375 et 1291 px.
- **Documentation mise à jour** : DECISIONS.
- **Reste à faire / points d'attention** : numéros recopiés des documentations, pas essayés un par un chez les passerelles. Alerte GitHub sur `esbuild` 0.21.5 (outil de construction sur le poste, pas sur le site) : passer à 0.25.

## 02/01/2027 — Retraits lisibles

- **Demande** : numéro visible, fenêtre de retrait soignée et adaptée au téléphone, colonne des montants retirée du tableau pour supprimer le défilement horizontal.
- **Changements** : voir D-153. « mtn_bj » devient « MTN MoMo, Bénin » ; un refus n'affiche plus « initiated successfully ». Mot de passe administrateur demandé après « Retirer », à chaque envoi ; nom du titulaire retiré. Numéros d'essai officiels en mode Essai (D-154). Choix de la devise et pourcentages retirés de la fenêtre ; taux relus à 7, 12, 17 et 21 h (ceux de la production comparés à la Banque centrale européenne : identiques). Passerelle du retrait affichée et choisie en haut de la fenêtre (D-156). Bouton « Retirer » toujours bleu et visible, ce qui manque écrit au-dessus : une règle de style mal fermée l'effaçait sur ordinateur.
- **Fichiers** : `admin_retrait.php`, `ph-retrait.js`, `ReseauxRetrait.php`, `NumerosRetrait.php`, `admin_api_admin_retraits_create.php`.
- **Décisions** : D-153, D-154.
- **Tests lancés** : série PHP complète ; page et fenêtre regardées à 375, 820 et 1291 px, clair et sombre ; tableau mesuré à 910, 1024 et 1291 px. Aucun retrait envoyé.
- **Documentation mise à jour** : DECISIONS.
- **Reste à faire / points d'attention** : rien.

## 02/01/2027 — Alertes de chaque administrateur, une par une

- **Demande** : en ajoutant un administrateur, choisir aussi les notifications qu'il reçoit ; respect strict, essais de contournement.
- **Constat** : tout administrateur était averti des messages du support et des paiements, même sans ces sections. Le compteur de la cloche donnait le nom et le montant du dernier paiement à qui n'avait que le tableau de bord, et la page contenait les revenus. Un administrateur limité au support n'avait pas accès à ses notifications.
- **Changements** : voir D-152. Cases « Alertes reçues » à la création et sur chaque compte ; le super administrateur règle aussi les siennes.
- **Fichiers** : `Droits.php`, `EnsureAdminPermission.php`, `PushService.php`, `Garde.php`, `SupportController.php`, `admin_legacy.php`, `admin_settings.php`, `admin__admins.php`, `admin_layout.php`, `admin_dashboard.php`, `admin_notifications.php`, `admin_api_admin_notifications_api_count.php`, `admin_api_admin_support_messages.php`.
- **Décisions** : D-152.
- **Tests lancés** : série PHP complète (nouveau : `alertes_d152.php`) ; compte d'essai « support » : 11 adresses interdites essayées, toutes refusées (403) ; page regardée à 375 et 1291 px. Un test d'offres dépendait d'un repère laissé par le site local : corrigé.
- **Documentation mise à jour** : DECISIONS.
- **Reste à faire / points d'attention** : rien.

## 02/01/2027 — Clés d'API lisibles, notifications de l'ancienne adresse arrêtées

- **Demande** : dans la page API, clés et moyens de paiement, montrer le nom entier, le début puis la fin de la clé, bien rangés sur tous les écrans ; plus aucune notification au nom de l'ancien domaine.
- **Constat** : la première colonne, trop étroite, coupait le nom. Pages et e-mails étaient déjà sur jobespace.com, mais l'ancienne adresse servait encore `sw.js` : les appareils inscrits avant le changement y restaient.
- **Changements** : chaque clé occupe toute la largeur (nom et clé à gauche, état et boutons à droite, chiffres en dessous) ; `sw-ancien.js` désinscrit les appareils de l'ancienne adresse (D-151).
- **Aussi** : nom des passerelles trop gros (une règle générale des titres l'agrandissait), « openrouter/free » coupé en fin de ligne, cloche et trois boutons de l'accueil blancs en mode sombre, bande du menu visible sur tablette (retrait de 260 px pour un menu en `rem`).
- **Fichiers** : `ph-cloche.js`, `ph-theme.css`, `user-dashboard-mobile.css`, `admin_layout.php`, `admin_dashboard.php`, `admin_subscriptions_index.php`, `admin_api.php`, `admin_payment_methods.php`, `MoyensAdmin.php`, `.htaccess`, `public/sw-ancien.js` (créé), `tests/cv-studio/domaine_d151.php` (créé).
- **Décisions** : D-151.
- **Tests lancés** : série PHP complète ; page API regardée à 320, 375, 820 et 1291 px.
- **Documentation mise à jour** : DECISIONS.
- **Reste à faire / points d'attention** : sur un appareil inscrit à l'ancienne adresse, les notifications s'activent une fois sur jobespace.com.

## 02/01/2027 — Téléchargement libre après les modifications, moyens de paiement à la bonne taille

- **Demande** : un client qui a utilisé toutes ses modifications télécharge toujours son CV ; une case dans les plans pour bloquer plus tard ; dans la page API, les « Moyens de paiement » sont trop gros à côté du retrait.
- **Constat** : la limite refusait le téléchargement de la version suivante, mais la page publique la donnait quand même. Les moyens de paiement s'affichent dans un cadre plus étroit que la page : il prenait les tailles d'une tablette.
- **Changements** : voir D-150. Le cadre reprend la taille de texte de la page ; nom, logo et boutons aux mesures du retrait.
- **Base** : migration `2027_01_02_000003_telechargement_bloque` (`abonnements.telechargement_bloque`, `tarifs_services.telechargement_bloque`, `cv.version_payee` ; aucune donnée modifiée).
- **Fichiers** : `VersionPayee.php` (créé), `PlanService.php`, `Tarifs.php`, `PlanDroits.php`, `CvService.php`, `PaymentService.php`, `PublicCvController.php`, `CvController.php`, `user_cv_preview.php`, `admin_subscriptions_index.php`, `admin__services_unite.php`, `admin_payment_methods.php`.
- **Décisions** : D-150.
- **Tests lancés** : série PHP complète et tests JavaScript (nouveau : `telechargement_d150.php`) ; pages Abonnements et API regardées à 375 et 1291 px.
- **Documentation mise à jour** : DECISIONS.
- **Reste à faire / points d'attention** : pour les portfolios, la limite de modifications garde son effet d'avant.

## 02/01/2027 — Aperçus non payés protégés, en-tête du portfolio, formulaires sans cloche

- **Demande** : aucun contournement du paiement, captures d'écran découragées ; « que veut dire PT ? » ; pas de cloche sur les formulaires ; il manque des choses dans l'en-tête du portfolio.
- **Constat** : l'aperçu en direct du CV et du portfolio n'avait aucun filigrane, même jamais payé ; un CV publié passé à un modèle non payé s'affichait sans filigrane. La cloche flottait sur les pages « nouveau CV », « nouveau portfolio », paiement et paramètres. Sur ordinateur, le nom du portfolio passait sous « Rétablir ». « Voir » et l'enregistrement sans changement pouvaient utiliser une modification.
- **Changements** : voir D-149.
- **Fichiers** : `Deblocage.php`, `ph-apercu-garde.js` (créés) ; `Filigrane.php`, `CvPreviewService.php`, `PublicPortfolioController.php`, `pub_template_preview.php`, `user_cv_preview.php`, `cv/public.php`, `letter/page.php`, pages des trois éditeurs, `portfolio-editor-studio.js`, `studio.topbar.js`, `letter-editor.js`, `ph-editeurs.js/.css`, `ph-cloche.js`, pages de paiement et paramètres.
- **Décisions** : D-149.
- **Tests lancés** : série PHP complète et tests JavaScript (nouveaux : `apercus_d149.php`, `apercus-proteges`) ; trois éditeurs regardés sans plan valide, à 320, 375, 800 et 1366 px.
- **Documentation mise à jour** : DECISIONS.
- **Reste à faire / points d'attention** : la page publique d'un CV payé à l'unité montre et télécharge toujours le contenu actuel, même quand les modifications comprises sont épuisées (demande une colonne en base : à valider). Un site ne peut pas interdire totalement les captures d'écran.

## 02/01/2027 — Lettre et portfolio présentés comme le CV

- **Demande** : suggestion IA sur toute la largeur, boutons qui ne se collent plus, modèles et icônes comme le CV, flèches qui marchent, « Traduire » seul sur téléphone, titre « Modifier mon CV » et boutons de longueur à la bonne écriture, toutes les icônes de l'aperçu visibles partout.
- **Constat** : un clic sur une flèche des modèles du CV fermait la fenêtre (elle était prise pour un choix) ; sur téléphone, deux boutons du portfolio étaient hors de l'écran ; la barre de la lettre était restée en pixels.
- **Changements** : voir D-148.
- **Fichiers** : `ph-editeurs.css`, `ph-editeurs.js`, `studio.toolbar.js`, `letter-editor.js`, `letter-toolbar.css`, `ph-portfolio-texte.js`, `portfolio-editor-studio.js`, `portfolio-editor-design.js`, pages des trois éditeurs.
- **Décisions** : D-148.
- **Tests lancés** : série PHP complète, 35 tests JavaScript (nouveau : `editeurs-communs`) ; barre de l'aperçu mesurée de 320 à 1920 px dans les éditeurs ; écrans regardés à 320, 340, 375 et 1366 px.
- **Documentation mise à jour** : DECISIONS.
- **Reste à faire / points d'attention** : à regarder sur un vrai téléphone.

## 02/01/2027 — Tout suit la taille de l'écran

- **Demande** : la taille des choses doit être fortement proportionnelle au format d'écran.
- **Constat** : seuls les textes suivaient l'écran ; environ 11 600 dimensions (boutons, marges, menus, fenêtres) étaient fixes en pixels.
- **Changements** : voir D-147. Champs qui s'agrandissent et aperçu du CV recalculés quand l'écran change ; barre de la lettre sans débordement à 320 px.
- **Fichiers** : `ph-typography.css`, les feuilles de l'interface, les pages `app/Legacy` et `resources/views` (styles seulement), `list-search.js`, `ph-champ-auto.js`, `studio.preview.js`, tests.
- **Décisions** : D-147.
- **Tests lancés** : série PHP complète, 34 tests JavaScript ; débordements mesurés sur 24 pages à 320, 430, 768 et 1366 px ; écrans regardés à 430, 1366, 1920 et 2560 px.
- **Documentation mise à jour** : DECISIONS.
- **Reste à faire / points d'attention** : à regarder sur un vrai téléphone.

## 02/01/2027 — Moyens de paiement : désactiver, fenêtre sur tout l'écran

- **Demande** : plus d'option pour désactiver un moyen de paiement ; la fenêtre doit couvrir tout l'écran.
- **Changements** : bouton « Désactiver » sur la passerelle qui encaisse (et case décochable dans « Modifier »), avec confirmation ; noté au journal de sécurité. L'écran envoie l'état voulu : deux clics simultanés ne s'annulent pas. Dans la page API, le cadre des moyens de paiement s'étend à tout l'écran pendant qu'une fenêtre est ouverte ; sur téléphone, la fenêtre prend tout l'écran.
- **Fichiers** : `admin_payment_methods.php`, `admin_api.php`, `admin_api_admin_payment_methods_toggle.php`, `fedapay_d146.php`.
- **Décisions** : D-146 précisée.
- **Tests lancés** : groupe D-146 (50 réussis) ; désactivation puis réactivation sur le site local, 431 et 1280 px. Série complète : GitHub.
- **Documentation mise à jour** : DECISIONS.
- **Reste à faire / points d'attention** : aucun.

## 02/01/2027 — FedaPay encaisse directement, page des moyens de paiement refaite

- **Demande** : plan FedaPay validé (« Oui, commence ») ; tous les moyens de paiement visibles chez FedaPay, carte bancaire comprise ; logo de chaque passerelle et fenêtre soignée dans l'administration.
- **Constat** : l'ancien formulaire rangeait la « clé publique » à la place de la clé réelle et la « clé secrète » à la place de la clé d'essai ; les retraits prenaient la clé de la passerelle active, quelle qu'elle soit.
- **Changements** : voir D-146.
- **Base** : migration `2027_01_02_000002_passerelle_des_moyens` (trois colonnes ajoutées à `moyens_paiements`, aucune donnée modifiée).
- **Fichiers** : `Passerelles.php`, `FedapayClient.php`, `MoyensAdmin.php`, `FedapayWebhookController.php`, `fedapay_d146.php` (créés) ; `PaymentService`, `Soldes`, `RetraitSuivi`, `PaiementAffichage`, `PaymentPagesController`, `admin_payment_methods.php` et ses quatre API, `ph-paiement.js`, `SecurityHeaders`.
- **Décisions** : D-146.
- **Tests lancés** : groupe D-146 (FedaPay simulé), série PHP complète, tests JavaScript ; écrans de l'administration sur le site local.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE, ETAT_ACTUEL.
- **Reste à faire / points d'attention** : jamais essayé avec une vraie clé FedaPay (collée par le propriétaire). Retraits directs FedaPay, PayPal et Google Pay : lots suivants.

## 02/01/2027 — Durée d'un plan à 0, comptes jamais payés, cases des e-mails, boutons sur une ligne

- **Demande** : donner 30 jours aux comptes STANDARD jamais payés et les prévenir (« Oui, 30 jours ») ; durée d'un plan à 0 réglable ou illimitée ; cases pour autoriser chaque e-mail automatique ; bouton « Modifier » sur la même ligne que les autres (CV, portfolios, lettres).
- **Constat** : la durée d'un plan à 0 n'était ni posée à l'inscription, ni respectée à la fin ; 80 vrais comptes STANDARD sans paiement ni date de fin (les 80 autres lignes sont des visiteurs sans compte, laissés tels quels).
- **Changements** : voir D-145. Commande `ph:fin-non-payes` (compte seulement sans `--appliquer`). « Aucun plan » au lieu de « Plan Sans formule ».
- **Fichiers** : `EnvoisAuto.php`, `EnvoisAutoController.php`, `admin__envois_auto.php`, `FinComptesNonPayes.php`, `durees_d145.php` (créés) ; `PlanService`, `PlanDroits`, `RelancesAbonnement`, `Relances`, inscription, abonnement, `cv-list.css`.
- **Décisions** : D-145.
- **Base de production** : plan validé par le propriétaire ; `users.plan_end_date` et `plan_sceau` des comptes concernés, après sauvegarde. Aucune migration.
- **Tests lancés** : groupe D-145, série PHP complète, 34 tests JavaScript ; écrans 320, 360, 768 et 1366 px sur le site local.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE, ETAT_ACTUEL.
- **Reste à faire / points d'attention** : les notifications de chaque administrateur (autre demande) viennent à l'étape « E-mails et notifications ».

## 02/01/2027 — Tarifs à l'unité réglables, formulaires d'abonnement compréhensibles

- **Demande** : point 45 (services payables un par un, nombres de modifications réglables par l'administrateur et gardés en base, champs de formulaire compréhensibles).
- **Changements** : voir D-144. Section « Services vendus à l'unité » dans Abonnements ; formulaire d'un plan en phrases simples, case « Sans limite » au lieu d'un 0 ou d'un champ vide ; fenêtre « Payer » quand un service n'est pas compris ou épuisé ; page d'achat ; liste des services sur l'accueil, l'abonnement et le choix du plan ; historique, reçu et notifications des services. Message d'erreur de l'administration visible au-dessus de la fenêtre ouverte.
- **Base** : table `tarifs_services`, table `usage_service`, colonnes `paiement_cv.service/quantite/modifications`, colonne `abonnements.extraction_active`. Pour un plan dont l'IA était décochée, les traductions, adaptations et lettres vides deviennent 0 : mêmes accès, écrits en clair.
- **Fichiers** : `Services/Billing/Tarifs.php`, `Admin/TarifsController.php`, `admin__services_unite.php`, `ph-achat.js`, migration `2027_01_02_000001_tarifs_unite.php`, `tarifs_d144.php` (créés) ; `PlanDroits`, `PlanService`, `PaymentService`, `IntegritePaiements`, `Recu`, pages d'abonnement, de paiement et d'administration.
- **Décisions** : D-144.
- **Tests lancés** : groupe D-144, série PHP complète, 34 tests JavaScript ; réglage administrateur, refus et page d'achat de bout en bout sur le site local, écrans 360, 768 et 1366 px.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE, ETAT_ACTUEL.
- **Reste à faire / points d'attention** : premier achat réel d'un service à faire par le propriétaire (le prestataire n'est pas joignable depuis le site local, il est simulé dans les tests) ; comptes déjà inscrits avec un plan payant non payé (à décider).

## 02/01/2027 — Abonnements : plans montrés d'abord, noms de la base, e-mails de relance

- **Demande** : points 19, 32, 44 et 45 (plan demandé à l'inscription, aucun nom figé, essai avec tous les plans payants, relances sans spam).
- **Constat** : sans plan à 0, un nouveau compte recevait le plan payant le moins cher, sans payer et sans date de fin.
- **Changements** : voir D-143. Page « Choisissez votre abonnement » avant le formulaire ; mots « gratuit » et « plan payant » remplacés par le nom du plan ; e-mails de fin d'abonnement, de paiement abandonné et de proposition ; rappels « CV pas encore créé » à partir du lendemain de l'inscription.
- **Fichiers** : `RelancesAbonnement.php`, `AbonnementsRelance.php`, `auth/choisir-formule.php` (créés) ; `PlanService.php`, `PlanDroits.php`, `RegisterController.php`, `OAuthController.php`, `Visiteur.php`, `Relances.php`, `NotifPrefs.php`, `ConseilAbonnement.php`, `routes/console.php`, accueil, inscription, abonnement, éditeurs, libellés.
- **Décisions** : D-143.
- **Tests lancés** : `relances_d143.php`, série PHP complète, tests JavaScript ; deux inscriptions de bout en bout sur le site local (tous les plans payants, puis un plan à 0), écrans 360, 768 et 1366 px.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE, ETAT_ACTUEL.
- **Reste à faire / points d'attention** : tarifs à l'unité de la traduction et de l'adaptation (à valider) ; comptes déjà inscrits avec un plan payant non payé (à décider).

## 02/01/2027 — Téléchargements, PDF et réglages des lettres contrôlés

- **Demande** : points 11 et 25 (PDF fidèles, bouton « Télécharger » partout, options essayées une à une, « Analyser » toujours visible, tailles sur téléphone).
- **Contrôle** : 36 CV (9 modèles × 4 dispositions), 13 modèles de lettre et un reçu, en PDF : aucun texte perdu, rien hors de la page. Lettre : chaque texte de l'aperçu cliqué sur les 13 modèles ouvre le bon champ ; chaque réglage essayé sur les 13 modèles.
- **Changements** : anneaux de compétences dessinés en SVG (ils disparaissaient du PDF), mots entiers en « Anneau » et « Dix points » ; mot « Télécharger » visible sur téléphone (lien public du CV) ; bouton « Télécharger » sur une lettre ouverte seule ; bouton « Retour » de l'aperçu du CV ; alignement à gauche du modèle de lettre Classique ; zone modifiée entourée dans l'aperçu de la lettre ; import d'un portfolio : bouton d'analyse toujours visible, noms de fichiers lisibles en mode sombre.
- **Fichiers** : `CvSectionRender.php`, `LetterController.php`, `user_cv_preview.php`, `cv/public.php`, `letter/templates/classique.php`, `portfolio-editor.php`, `cv-public.css`, `ph-popups.css`, `letter-editor.js`, `taille_textes_d137.php`.
- **Décisions** : D-142.
- **Tests lancés** : groupe D-142, série PHP complète, tests JavaScript ; écrans 360, 1280 et 1366 px sur le site local.
- **Documentation mise à jour** : DECISIONS.
- **Reste à faire / points d'attention** : un portfolio est un site, il n'a pas de PDF ; statistiques de téléchargement à revoir avec le suivi des parcours.

## 02/01/2027 — Liens publics mis à jour plus vite

- **Demande** : point 4, délai d'actualisation chez la personne qui a le lien.
- **Constat** : changement de modèle de portfolio de 0,4 à 0,7 s en local sur les neuf modèles ; photos des membres contrôlées déjà servies en version légère. Le contrôle des liens publics ralentissait jusqu'à 6 s.
- **Changements** : voir D-141.
- **Fichiers** : `app/Support/Legacy/ph_live.js`, `tests/cv-studio/taille_textes_d137.php`.
- **Décisions** : D-141.
- **Tests lancés** : groupe D-141, série PHP complète, tests JavaScript ; lien ouvert sur le site local.
- **Documentation mise à jour** : DECISIONS (D-120, D-141).

## 02/01/2027 — Menu ⋮ du CV trié

- **Demande** : point 41, options incompréhensibles ou inutiles.
- **Changements** : voir D-140. Chaque option a été essayée avec un CV rempli sur les modèles Classique et Vert, et en partie sur Gris, Rouge et Teal.
- **Mise en production** : v1.38.0 (D-139) installée le 02/01/2027.
- **Fichiers** : `public/js/cv-studio/studio.secopts.js`, `config/cv_studio_ui.php`, `resources/cv-i18n/ui/`, tests du menu.
- **Décisions** : D-140.
- **Tests lancés** : série PHP complète, tests JavaScript ; menu ouvert sur le site local, trois modèles.
- **Documentation mise à jour** : DECISIONS.
- **Reste à faire / points d'attention** : tests `e2e/browser` adaptés aux nouveaux libellés, non lancés.

## 02/01/2027 — Casse du texte dans les modèles de CV

- **Demande** : point 41, un texte écrit en minuscules doit rester en minuscules dans l'aperçu.
- **Changements** : voir D-139.
- **Mise en production** : changement de modèle rapide (D-138) installé le 02/01/2027.
- **Fichiers** : `resources/views/cv/templates/*.php`, `app/Services/Seo/Galerie.php` (cache renommé), `tests/cv-studio/taille_textes_d137.php`.
- **Décisions** : D-139.
- **Tests lancés** : groupe D-139, série PHP complète, tests JavaScript ; site local, modèles Navy et Gris.
- **Documentation mise à jour** : DECISIONS.
- **Reste à faire / points d'attention** : point 41, tri des options du menu ⋮ encore à faire.

## 02/01/2027 — Changer de modèle de CV sans attendre

- **Demande** : point 40, le changement de modèle de CV pouvait prendre 5 à 6 secondes ; point 41, la taille des coordonnées s'appliquait lentement. « Voir » au lieu de « Aperçu » sur téléphone pour les modèles de portfolio (fait dans la demande de fusion 140).
- **Changements** : voir D-138.
- **Mise en production** : v1.37.0 (D-136, D-137) et bouton « Voir » installés le 02/01/2027 avec `tools/dev/installer.php`.
- **Fichiers** : `public/js/cv-studio/{preview-bridge,studio.preview,studio.mobile,studio.toolbar}.js`, `app/Support/Cv/CvStudioBoot.php`, `resources/views/user/cv-editor.php`, `tests/cv-studio/js/modeles-prepares.test.cjs`.
- **Décisions** : D-138.
- **Tests lancés** : série PHP, tests JavaScript. Site local : première ouverture d'un modèle 2,7 à 3,3 s avant, 0,14 à 0,24 s après pour sept modèles sur neuf ; deux modèles encore à 1,2 et 1,7 s pendant un enregistrement (serveur local).
- **Documentation mise à jour** : DECISIONS.
- **Reste à faire / points d'attention** : mesurer en ligne sur un vrai téléphone.

## 02/01/2027 — Textes adaptés à l'écran sur tout le site

- **Demande** : la taille des textes du formulaire de CV ne suit pas l'écran ; vérifier les autres formulaires, la police, puis tout le site (popups, boutons, administration).
- **Changements** : voir D-137. Cache des feuilles d'exemple renommé (`galerie.feuille.v2`) pour que les modèles corrigés s'affichent tout de suite.
- **Fichiers** : `public/css/ph-typography.css`, `public/css/ph-taille-formulaires.css`, une centaine de feuilles et de pages (.8125 à .87rem → .875rem), `app/Support/Cv/helpers.php`, `app/Support/Ui/Theme.php`, `app/Services/Seo/Galerie.php`, `resources/views/cv/templates/*.php`, `tests/cv-studio/taille_textes_d137.php`.
- **Décisions** : D-137.
- **Tests lancés** : groupe D-137, série PHP complète, tests JavaScript. Navigateur : 14 pages d'administration et 18 pages utilisateur ou publiques, à 360, 820 et 1366 px ; aucun débordement de page, aucun bouton coupé. Les polices des neuf modèles de CV se chargent toutes.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE.
- **Reste à faire / points d'attention** : essai sur de vrais appareils.

## 02/01/2027 — Lecture des documents et adaptation à une offre

- **Demande** : tirer le maximum des documents, même flous, et réussir l'adaptation du premier coup (points 8 et 10).
- **Changements** : voir D-136.
- **Mise en production** : la version v1.36.0 (D-133 à D-135) a été installée le 02/01/2027 avec `tools/dev/installer.php` et vérifiée en ligne.
- **Fichiers** : `public/js/ph-lire-photo.js`, `public/js/cv-studio/studio.importer.js`, `public/js/letter/letter-editor.js`, `resources/views/user/portfolio-editor.php`, `app/Support/Cv/CvTexteBrut.php`, `app/Services/Ai/{AiTextService,Fidelite}.php`, `app/Services/Portfolio/CvAdaptService.php`, `app/Services/Letter/LetterAiService.php`, `tests/cv-studio/extraction_adaptation_d136.php`, `tests/cv-studio/js/lire-photo.test.cjs`.
- **Décisions** : D-136.
- **Tests lancés** : groupe D-136, série PHP complète, tests JavaScript. Dans le navigateur, CV fabriqué puis abîmé, mots retrouvés : ombre 49 % → 100 %, penché 19 % → 100 %, à l'envers 0 % → 100 %, flou moyen 93 %. Vraies demandes à l'IA avec un CV fictif : profil et lettres justes. Photo d'une offre d'emploi essayée dans le portfolio et la lettre.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE.
- **Reste à faire / points d'attention** : une photo très floue, illisible à l'œil, n'est pas lue sur l'appareil ; elle part alors vers l'IA. Les modèles gratuits répondent en 4 à 20 secondes.

## 02/01/2027 — Portfolio : effets à combiner

- **Demande** : pouvoir changer, mélanger et proposer les effets d'un portfolio, y compris pour une carte donnée.
- **Changements** : voir D-135. L'aperçu va à la partie réglée et y joue l'effet choisi.
- **Installation** : `tools/dev/installer.php` installe une version sur le serveur en une ligne courte (le terminal coupait les longues commandes) ; essayé sur une copie du site.
- **Fichiers** : `public/js/portfolio-effets.js`, `public/css/portfolio-effets.css`, `public/js/portfolio-editor-{design,studio}.js`, `public/css/portfolio-editor-design.css`, `config/portfolio_design.php`, `app/Support/Portfolio/PortfolioDesign.php`, `tests/cv-studio/portfolio_effets_d135.php`.
- **Décisions** : D-135.
- **Tests lancés** : groupe D-135, série PHP complète, tests JavaScript. Site local : cartes reconnues dans les neuf modèles, effets joués dans l'aperçu.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE.
- **Reste à faire / points d'attention** : essai sur un vrai téléphone.

## 02/01/2027 — Portfolio : témoignages et FAQ ouverts à tous les plans

- **Demande** : enlever les blocages « plan Premium » du formulaire de portfolio.
- **Changements** : les rubriques « Témoignages clients » et « Questions fréquentes » sont ouvertes à tous ; le cadre « Passer au Premium » est retiré. C'étaient les deux seules rubriques bloquées. L'enregistrement et les modèles n'avaient pas d'autre blocage.
- **Fichiers** : `resources/views/user/portfolio-editor.php`, `tests/cv-studio/portfolio_ouvert_d134.php`.
- **Décisions** : D-134.
- **Tests lancés** : groupes PHP des portfolios, tests JavaScript de l'éditeur. Site local, compte au plan gratuit : témoignage et question ajoutés, enregistrés, relus à la réouverture et affichés sur le portfolio public.
- **Documentation mise à jour** : DECISIONS.
- **Reste à faire / points d'attention** : aucun.

## 02/01/2027 — Traduction réversible, suggestions par métier, lettre remplie depuis le CV, page blanche corrigée

- **Demande** : ne traduire que le contenu et pouvoir revenir au français ; lettre remplie depuis un CV ; suggestions à accepter ; fenêtre quand il manque des éléments ; formulaires dépliés ; clic dans l'aperçu de la lettre ; IA qui réussit du premier coup.
- **Changements** : voir D-133. Cause de la page blanche sur téléphone : les champs cachés de `ph-champ-auto.js` sortaient du cadre qui défile, et la page glissait dans le vide. Deux aperçus rapprochés ne se doublent plus. L'adresse provisoire d'un essai sans compte n'est plus écrite dans les documents. « Annuler » et « Rétablir » ne se chevauchent plus sur téléphone étroit.
- **Fichiers** : `public/js/cv-studio/studio.{i18n,ai,history,topbar,sections,importer}.js`, `public/js/letter/letter-editor.js` (`letter-i18n.js` supprimé), `public/js/ph-{suggestions,remplir,champ-auto}.js`, `public/js/portfolio-editor-{studio,formulaire}.js`, `app/Services/Suggestions/SuggestionsMetier.php`, `app/Http/Controllers/User/SuggestionController.php`, `app/Services/Letter/*`, `app/Services/Ai/{AiModels,AiTextService}.php`, `app/Legacy/pub_api_ai_extract.php`, `app/Support/Visiteur.php`, `routes/web.php`, tests.
- **Décisions** : D-133.
- **Tests lancés** : série PHP complète en trois parties, tous les fichiers JavaScript, groupes D-133. Site local : traduction d'un CV en 4 s puis annulation ; clic sur chaque texte des treize modèles de lettre, tous au bon champ ; aperçu rafraîchi 12 fois de suite sans page blanche ; cinq zones essayées à 375 px ; suggestions et fenêtre vues sur le CV, puces vues sur le portfolio.
- **Documentation mise à jour** : DECISIONS, CV_STUDIO § 16, ARCHITECTURE.
- **Reste à faire / points d'attention** : traduction des portfolios (à la fin, à la demande du propriétaire) ; documents flous et mémoire des synonymes de l'extraction.

## 02/01/2027 — Fenêtre « Créez votre CV » avec le modèle Classique, message d'abonnement devant la recherche

- **Demande** : sur ordinateur, montrer le modèle de CV Classique dans la fenêtre qui invite à créer un CV ; sur les listes, le bloc d'abonnement passait sous la barre de recherche avant de se fixer.
- **Changements** : les vrais modèles de CV se succèdent toutes les 2,6 s, le Classique d'abord (chaque image chargée juste avant son tour, rien sur téléphone où le dessin est caché, image fixe si les animations sont réduites) ; le message passe devant la barre de recherche au moment où ils se croisent ; un rang seul (« Manager ») n'est plus pris pour le métier de la personne.
- **Fichiers** : `resources/views/user/partials/popup-cv.php`, `public/js/ph-bandeau-fixe.js`, `app/Services/Opportunites/Apprentissage/ProfilRecherche.php`, `tests/cv-studio/lot2_d132.php`.
- **Décisions** : aucune (suite de D-132).
- **Tests lancés** : série PHP complète en trois parties (`PH_GROUPES`) et groupes D-132. Site local à 1366 px : fenêtre vue, les neuf modèles passent dans l'ordre ; croisement du message et de la recherche mesuré avec un message d'essai dans la liste des CV.
- **Documentation mise à jour** : ce journal. Versions v1.35.0 puis v1.35.1 mises en ligne le même jour (sauvegardes `avant-1350`, `avant-1351`).

## 02/01/2027 — Offres d'emploi : vraies offres, recherche en phrase et par entreprise

- **Demande** : ne plus afficher d'articles ni de CV à la place des offres, comprendre une recherche écrite comme on parle, chercher par entreprise, montrer qu'on peut écrire son pays, expliquer la limite de recherche, premiers résultats rapides.
- **Changements** : un même tri (`Qualite`) à l'enregistrement, à l'affichage et avant les alertes, écrit d'après les 2 075 offres actives lues en production (lecture seule) : environ 95 fausses offres masquées, et les annonces « Offre d'emploi : … » qui étaient cachées à tort reviennent.
  Titres et faux employeurs nettoyés. Phrase comprise sans IA (`Phrase`) : métiers, villes, pays, type d'offre, entreprise ; la page dit ce qu'elle a compris. Facebook puis Instagram ont une requête réservée dans chaque recherche.
  Les synonymes de l'IA sont demandés après les premières offres, et la page lit l'avancement toutes les 1,5 s au début. La fenêtre de limite s'ouvre aussi quand des offres enregistrées sont affichées.
- **Fichiers** : `app/Services/Opportunites/Pipeline/Qualite.php`, `app/Services/Opportunites/Recherche/Phrase.php`, `tests/cv-studio/lot2_d132.php` (créés) ; `Pipeline.php`, `Villes.php`, `Contexte.php`, `Comprehension.php`, `Planificateur.php`, `Alertes.php`, `TacheLectures.php`, `JobSearchEngine.php`, `JobSearchController.php`, `user_offres_emploi.php`, `routes/web.php`, `tests/cv-studio/run.php`, `tests/cv-studio/opportunites_pays.php`.
- **Décisions** : D-132.
- **Tests lancés** : `php tests/cv-studio/run.php` : 3777 réussis, 1 échec (contrôle du texte d'un fichier, mis à jour puis réussi) ; tests jsdom. Site local à 427 px : phrase avec deux villes comprise, liste des pays ouverte.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE, ce journal. Version v1.34.0 mise en ligne le même jour (sauvegarde `avant-1340`).
- **Points d'attention** : Facebook, Instagram et LinkedIn passent par le service de recherche payant : sans crédit, seuls les sites lus directement répondent. `PH_GROUPES` permet de lancer la série en parties sur le poste ; GitHub lance toujours la série entière.

## 02/01/2027 — Listes sans clignotement, offre envoyée à la place d'un CV, contrôle de l'IA

- **Demande** : premières corrections de la liste du 02/01/2027 : suppression instantanée, IA vraiment arrêtée quand elle est désactivée, photo d'une offre refusée à l'import, fausse « attaque en cours », « Gratuit » à la place du nom du plan, installation et cloche hors de l'accueil.
- **Changements** : une zone en direct ne remplace plus tout son contenu, seul ce qui change est touché (`fondre` dans `ph_live.js`) ; dans l'administration, l'élément supprimé disparaît à la confirmation et revient si le serveur refuse (`phOter`).
  Toutes les clés OpenRouter désactivées = IA arrêtée, la clé du `.env` ne prend plus le relais (même règle pour SerpApi).
  Import d'une offre d'emploi dans le CV, le portfolio ou la lettre : poste, compétences et logiciels proposés à cocher, rien du recruteur dans les coordonnées. Photo imprimée nette lue d'abord sur l'appareil ; deux colonnes séparées ; photo pâle relue après renforcement.
  « Attaque en cours » réservé aux gestes qui visent le site. Nom du plan de l'administration et « 0 FCFA ». Bouton d'installation dans le tableau de bord. Langues et centres d'intérêt présents dans l'aperçu des modèles de CV.
- **Fichiers** : `app/Support/Legacy/ph_live.js`, `app/Support/Cv/OffreImportee.php` (créé), `app/Legacy/pub_api_ai_extract.php`, `app/Legacy/admin_*.php`, `app/Providers/AppServiceProvider.php`, `app/Services/Commande/Securite.php`, `app/Services/Billing/PlanService.php`,
  `app/Http/Middleware/InjectLiveScript.php`, `public/js/ph-lire-photo.js`, `public/js/ph-remplir.js`, `public/js/cv-studio/studio.importer.js`, `public/js/letter/letter-editor.js`, `resources/views/user/`, `tests/cv-studio/lot1_d131.php`, `tests/cv-studio/js/mise-a-jour-en-place.test.cjs` (créés).
- **Décisions** : D-131.
- **Tests lancés** : `php tests/cv-studio/run.php` : 3729 réussis, 1 échec de délai dû à la charge du poste, réussi en relançant son groupe (63 sur 63) ; tous les tests jsdom réussis. Sur le site local à 375 px : import réel de la photo d'une offre en 7 secondes, clic sur « Aperçu » d'un modèle de CV.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE, ce journal.
- **Points d'attention** : l'icône du site est servie correctement (`/favicon.ico`, 192 px) ; son affichage dans Google dépend du prochain passage de ses robots.

## 28/12/2026 — Marron : cartes animées pour le Parcours, les Formations et les Avis

- **Demande** : ne plus faire défiler de côté les Formations et « Ce qu'ils disent » du modèle Marron ; reprendre les animations des modèles de l'accueil, à partir du Parcours.
- **Changements** : la section reste fixée et les cartes passent une à une au défilement normal (pile pour le Parcours, arc pour les Formations, page qui tourne pour les Avis). Sur téléphone, un glissement du doigt ou un appui change aussi de carte.
  Carte plus haute que l'écran ou animations réduites : simple liste, sans défilement de côté. `PF.cartes(boite, geste, surRang)` peut servir aux autres modèles.
- **Fichiers** : `public/js/portfolio-scene.js`, `public/js/portfolio-marron.js`, `resources/views/portfolio/templates/marron.php`, `tests/cv-studio/portfolio_design.php`.
- **Décisions** : aucune.
- **Tests lancés** : groupes portfolio de `php tests/cv-studio/run.php` ; vérification à l'écran à 375 px et 1366 px sur la démonstration ; série complète par GitHub avant fusion.
- **Documentation mise à jour** : ce journal.

## 28/12/2026 — Modèles de lettre réglables, aperçu des CV sur téléphone, menu à trois traits

- **Demande** : compléter l'onglet « Lettres de motivation » de Templates comme celui des CV, avec des utilisations bien comptées ; aperçu d'un modèle de CV lisible sur téléphone ; icône à trois traits à la place de « Menu » dans les portfolios.
- **Changements** : chaque modèle de lettre a un nom, une description, une formule et un statut modifiables (réglage `lettre_templates_reglages`, aucune migration) ; filtre Plan, compteurs Payants et Utilisations.
  La formule est vérifiée côté serveur à la création et à l'enregistrement ; une lettre garde son modèle ; un modèle d'une formule supérieure est montré et mène aux formules ; un modèle gratuit reste toujours actif.
  Les utilisations comptent chaque lettre avec le modèle qui l'affiche. L'aperçu d'un modèle de CV est réduit à la largeur de l'écran. Le bouton du menu des portfolios est une icône (trois traits, puis croix).
- **Fichiers** : `app/Support/Letter/LetterTemplates.php`, `app/Services/Letter/LetterService.php`, `app/Http/Controllers/User/LetterController.php`, `app/Legacy/admin_templates_index.php`, `app/Legacy/admin_cv_templates_preview.php`,
  `resources/views/user/partials/letter-editor.php`, `public/css/letter-editor.css`, `resources/views/portfolio/_commun.php`, `public/js/portfolio-scene.js`, `tests/cv-studio/lettres_modeles.php`.
- **Décisions** : D-130.
- **Tests lancés** : `php tests/cv-studio/run.php` (3714 réussis, 0 échoué) ; vérification à l'écran sur le site local à 375 px (9 modèles de CV, réglage d'un modèle de lettre, refus d'un modèle payant).
- **Documentation mise à jour** : DECISIONS, ce journal.
- **À noter** : v1.33.2 installée en production le 28/12/2026 (sauvegarde `~/avant-1332`).

## 28/12/2026 — Films des démonstrations refaits pour Solo, Nova, Side et Marron

- **Demande** : suite des modèles sur la base de Mack (D-129).
- **Changements** : les films des cartes de la page Modèles montrent les modèles actuels, sur ordinateur et téléphone.
- **Fichiers** : `public/img/demos/`.
- **Décisions** : aucune.
- **Tests lancés** : films lus dans le navigateur (durée, taille, image) ; série complète par GitHub avant fusion.
- **Documentation mise à jour** : ce journal.
- **À noter** : v1.33.1 installée en production le 28/12/2026 (sauvegarde `~/avant-1331`).

---
## 28/12/2026 — Administration : bouton Live / Sandbox, croix des aperçus, défilement sur téléphone

- **Demande** : le bouton Live / Sandbox seulement sur le tableau de bord, l'historique des paiements et les retraits ; la croix des fenêtres d'aperçu bien à droite ; la page CV & Portfolios doit défiler sur téléphone.
- **Changements** : bouton retiré des autres pages. Page Templates sur téléphone : « Ouvrir dans un onglet » poussait la croix à la ligne, à gauche ; il devient une icône et la croix reste à droite. CV & Portfolios : un réglage des volets (`overscroll-behavior: contain`) bloquait le défilement quand le doigt était sur la liste ; il ne s'applique plus au téléphone. Modèle Marron sur téléphone : les images flottantes ne passent plus devant le métier. Films des démonstrations refaits pour Doree, Clair, Lima, Marron et Ras ; les autres suivent.
- **Fichiers** : `admin_layout.php`, `admin_templates_index.php`, `admin_ocean_portfolio.php`, `ph-volets.js`, `marron.php`, `portfolio-marron.js`, `public/img/demos/`, test `corrections_pro.php`.
- **Décisions** : aucune.
- **Tests lancés** : groupe concerné et contrôle à l'écran en local (ordinateur et téléphone) ; série complète par GitHub avant fusion.
- **Documentation mise à jour** : ce journal.
- **À noter** : v1.33.0 installée en production le 28/12/2026 (sauvegarde `~/avant-1330`).

---
## 28/12/2026 — Tous les modèles de portfolio sur la base de Mack

- **Demande** : prendre Mack comme base de tous les modèles (cartes, projets, polices), chacun avec ses couleurs et ses animations.
- **Changements** : projets, services, formations, avis et questions encadrés comme dans Mack ; projets empilés avec titres toujours visibles sur ordinateur ; polices de Mack partout ; noms et titres agrandis. L'agrandissement des photos ne marchait pas dans Marron, Clair, Lima, Ras et Solo (projets non transmis au script) : réparé. Démonstrations : projets avec plusieurs visuels dessinés pour le site, faux liens vidéo retirés ; films refaits à la suite, modèle par modèle.
- **Fichiers** : `portfolio/_mack.php` et `portfolio-projets.js` (nouveaux), `_commun.php`, modèles Clair, Lima, Marron, Ras, Solo, Nova, Side et leurs scripts, `config/portfolio_design.php`, `pub_template_preview.php`, `public/img/demo-projets/`, `public/img/demos/`, `public/media/`.
- **Décisions** : D-129.
- **Tests lancés** : série complète par GitHub avant fusion ; contrôle à l'écran en local, ordinateur et téléphone (défilement vu par captures fixes).
- **Documentation mise à jour** : ARCHITECTURE, DECISIONS, ce journal.
- **À noter** : v1.32.0 installée en production le 28/12/2026 (sauvegarde `~/avant-1320`).

---
## 28/12/2026 — Page Emploi sans compte : fin de la fenêtre en boucle, menu du téléphone accessible

- **Demande** : « Continuer sans compte » revenait en boucle sur la page Emploi ; sur téléphone, la fenêtre cachait le menu du bas.
- **Changements** : l'accord d'un visiteur à l'avis de vigilance est enregistré (le serveur le refusait) et gardé un an dans un cookie sur l'appareil ; « Continuer sans compte » est retenu, plus de rappel à chaque enregistrement ; « Plus tard » sur la fenêtre « Créez votre CV » est retenu un jour sans compte. Personne connectée : rien ne change, l'accord reste enregistré dans son compte ; la fenêtre « Créez votre compte » ne s'ouvre qu'après un geste de la personne ; sur téléphone, le menu du bas reste visible et utilisable sous les deux fenêtres.
- **Fichiers** : `Visiteur.php`, `JobSearchController.php`, `popup-alerte.php`, `popup-cv.php`, `ph-guest.js`, `ph-guest.css`, tests `pages_legeres.php`, `courriels_d096.php`, `portfolio_design.php`.
- **Décisions** : aucune.
- **Tests lancés** : série complète et contrôle à l'écran en local, sans compte.
- **Documentation mise à jour** : ce journal.

---
## 28/12/2026 — Connexion et inscription : bloc du téléphone retiré, bouton vers la page sociale

- **Demande** : sur téléphone, retirer ce qui se trouve entre « Voir les portfolios » et le pied de page ; ce bouton ouvre la page sociale, sans supprimer `/portfolios`.
- **Changements** : blocs bleus du téléphone retirés (et leur style) ; bouton vers la page sociale, ouverte en visiteur sans compte.
- **Fichiers** : `auth/login.php`, `auth/register.php`, `StartVisitor.php`, `Visiteur.php`, test `pages_legeres.php`.
- **Décisions** : D-121 complétée.
- **Tests lancés** : groupes concernés et contrôle à l'écran en local ; série complète par GitHub avant fusion.
- **Documentation mise à jour** : DECISIONS, ce journal.

---
## 28/12/2026 — Extraction du portfolio : documents longs lus en entier

- **Demande** : vérifier que l'extraction est aussi bonne ailleurs que pour le CV.
- **Changements** : CV, portfolio et lettre utilisent déjà le même moteur (photos allégées, relève entre modèles, document déjà lu gardé 15 minutes, lecture sans IA en secours). Seul écart : la réponse de l'IA pour le portfolio était limitée à 4 096 jetons contre 8 000 pour le CV ; même limite partout.
- **Fichiers** : `pub_api_ai_extract.php`, test dans `portfolio_design.php`.
- **Décisions** : aucune.
- **Tests lancés** : groupe Portfolio ; série complète par GitHub.
- **Documentation mise à jour** : ce journal.

---
## 28/12/2026 — Suivi de l'extraction dans le portfolio et la lettre

- **Demande** : le suivi affiché pendant l'extraction du CV, aussi dans les autres formulaires ; relire la logique du bandeau « premier gratuit ».
- **Changements** : barre, pourcentage, quatre étapes réelles et temps écoulé pendant l'extraction du portfolio (fichier, photo, texte) et la lecture du CV en photo dans la lettre. Bandeau relu : accueil et pages de connexion suivent déjà « Premier CV gratuit » et « Premier portfolio gratuit » (administration, Abonnements), rien à changer.
- **Fichiers** : `ph-progression.js`, `ph-progression.css`, `portfolio-editor.php`, `lettre-editor.php`, `letter-editor.js`, test `js/progression.test.cjs`.
- **Décisions** : aucune.
- **Tests lancés** : série PHP et JavaScript complètes.
- **Documentation mise à jour** : ce journal.
- **Aussi** : v1.31.0 installée (sauvegarde `~/avant-1310`), 18 miniatures sur 18 servies en ligne.

---
## 28/12/2026 — Portfolios : vidéos et images rapides, pied de page, anti-robot

- **Demande** : miniatures absentes et lecture lente des vidéos, images rapides, vérification anti-robot sans erreur, publier les pieds de page prêts.
- **Changements** : miniatures copiées sur le site au lieu d'être demandées aux autres sites pendant l'affichage ; lecteur préparé avant le clic ; première image prioritaire ; calcul de la case du site fait d'avance et page rechargée au retour arrière (une réponse ne sert qu'une fois) ; pied de page commun à cinq modèles, celui de Mack complété.
- **Fichiers** : `MiniatureVideo.php`, `ImageController.php`, `VerificationRobot.php`, `InjectLiveScript.php`, `video_embed.php`, `video_inline.php`, `ph-video.js`, `routes/web.php`, `portfolio/_commun.php` et sept modèles, `portfolio_design.php` (tests).
- **Décisions** : D-127, D-128.
- **Tests lancés** : `php tests/cv-studio/run.php` complet et `js/*.test.cjs` ; contrôle à l'écran en local d'un portfolio de 18 vidéos.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE, ce journal.
- **Reste à faire / points d'attention** : une vidéo privée ou supprimée n'a pas de miniature (cadre sombre et bouton lecture) ; modèles sur la base de Mack à faire.

---
## 28/12/2026 — Référencement : fichiers Word hors des robots, portfolios des membres reliés

- **Demande** : suite du plan de référencement (liens entre pages).
- **Changements** : `/telecharger/` interdit aux robots (112 fichiers déjà hors index, qui prenaient la place des vraies pages) ; les guides Portfolio mènent aux portfolios des membres et à tous les modèles.
- **Fichiers** : `Referencement.php`, `public/_voisins.php`, tests `contenus_d125.php` et `referencement_d097.php` (ne lit plus les offres gardées en mémoire par le site local).
- **Décisions** : D-125, inchangée.
- **Tests lancés** : `run.php 'Contenus'` et `run.php 'Référencement'`, 0 échec ; série complète par GitHub.
- **Documentation mise à jour** : ce journal.
- **Aussi** : v1.30.0 installée le 28/12/2026 (28 fichiers, sauvegarde `~/avant-1300`), 82 pages contrôlées en ligne. Alerte Google « Pages trompeuses » toujours affichée, examen en attente.

---
## 28/12/2026 — Référencement : exemples complets, modèles Word, offres de recruteurs, guides complétés

- **Demande** : plan de référencement en sept points, validé par le propriétaire ; il a donné son profil public de fondateur pour la signature.
- **Changements** :
  - 28 exemples de CV complets (CV entier, versions débutant et confirmé, phrases avant et après, mots de l'annonce, erreurs, entretien, questions, annonces récentes) ;
  - modèles Word fabriqués par le site : vierges et par métier, trois styles, lettre assortie ;
  - offres par pays : annonces d'un autre pays, titres coupés et fausses mentions d'employeur écartés ; domaines, villes et métiers comptés sur les vraies annonces ;
  - page publique pour une offre déposée par un recruteur, ouverte une par une par l'administrateur, avec les données de Google Emploi ; bouton « Poste pourvu, retirer l'offre » pour le recruteur ; case de consentement complétée ;
  - guides CV, modèles, lettre, portfolio, site web et offres complétés, avec film de l'outil ;
  - date de vraie mise à jour et signature du fondateur ; connexion et inscription retirées du plan du site.
- **Fichiers** : `Services/Seo/` (`MetiersDetail`, `ModeleWord`, `OffresVivantes`, `OffrePublique`, `GuidesDetail`, `Auteur`, `Guides`, `GuidesPlus`, `GuidesMarque`, `PaysEmploi`), `Referencement`, `Demonstrations`, `Detecteur`, `SeoController`, `DepotOffreController`, `routes/web.php`, vues `public/` et `opportunites/`, `ph-guide.css`, `ph-vrai.js`, `admin-detecteur.js`.
- **Décisions** : D-125, D-126.
- **Tests lancés** : `php tests/cv-studio/run.php` : 3667 réussis, 0 échec ; 30 fichiers JavaScript : tous réussis ; contrôle à l'écran en local, ordinateur et téléphone, dont l'ouverture d'une page d'offre depuis l'administration.
- **Documentation mise à jour** : ce journal, `DECISIONS.md`, `ARCHITECTURE.md`, `ETAT_ACTUEL.md`.
- **Reste à faire / points d'attention** : fichiers Word contrôlés en structure, pas ouverts dans Word (absent du poste). Aucune page d'offre n'existe tant que l'administrateur n'en ouvre pas ; les dépôts antérieurs au 28/12/2026 12 h en sont exclus, leurs auteurs n'étant pas prévenus.
- **Aussi** : v1.29.2 installée le 28/12/2026 (2 fichiers, sauvegarde `~/avant-1292`, 84 pages contrôlées) ; demande d'examen de l'alerte Google « Pages trompeuses » envoyée le 28/12/2026, réponse attendue.

---
## 28/12/2026 — Accueil sur ordinateur : cartes des services à la suite des boutons

- **Demande** : sur ordinateur, sous les trois cartes en arc, les boutons d'action, puis à leur suite la présentation en cartes montrée par le propriétaire (image jointe).
- **Changements** : deux cartes par ligne, « Trouver des offres d'emploi » sur toute la largeur, comme sur tablette ; les boutons ouvrent directement l'outil ; téléphone inchangé.
- **Fichiers** : `accueil/demos.php`, `ph-services.css`, test `pages_legeres.php`.
- **Décisions** : D-124 modifiée.
- **Tests lancés** : série PHP complète 3637 réussis, 0 échec ; contrôle à l'écran à 1366 et 1920 px.
- **Documentation mise à jour** : ce journal, `DECISIONS.md`.
- **Aussi** : v1.29.1 installée le 28/12/2026 (4 fichiers), sauvegarde `~/avant-1291`.

---
## 28/12/2026 — Accueil sur téléphone : boutons sous les trois cartes

- **Demande** : sur téléphone, « Créer mon compte gratuit » et « Voir la démonstration » juste après les trois cartes (choix confirmé par le propriétaire).
- **Changements** : ordre titre, texte, cartes, boutons, sur téléphone seulement ; ordinateur inchangé.
- **Fichiers** : `accueil-maquette.css`, test `pages_legeres.php`.
- **Décisions** : D-124 complétée.
- **Tests lancés** : série PHP complète 3636 réussis, 0 échec ; contrôle à l'écran à 375 × 812 et 360 × 640.
- **Documentation mise à jour** : ce journal, `DECISIONS.md`.

---
## 28/12/2026 — Accueil : services en boutons d'action sur ordinateur

- **Demande** : sous l'éventail de trois cartes, sur ordinateur, des boutons d'action ; les cartes restent pour le téléphone.
- **Changements** : la bande de liens de l'ordinateur devient cinq boutons d'action ; tablette, cartes au format du téléphone ; titre clair pour une recherche de portfolio.
- **Fichiers** : `ph-services.css`, `public/_haut.php`, `public/portfolios.php`, test `pages_legeres.php`.
- **Décisions** : D-124 précisée.
- **Tests lancés** : série PHP complète 3635 réussis, 0 échec ; contrôle à l'écran à 768, 1080 et 1366 px.
- **Documentation mise à jour** : ce journal, `DECISIONS.md`.
- **Aussi** : v1.29.0 installée le 28/12/2026 (45 fichiers), sauvegarde `~/avant-1290`, 84 pages contrôlées, aucun lien cassé.

---
## 28/12/2026 — Page des portfolios ouverte à tous, pages plus légères, modèles qui défilent

- **Demande** : page sociale référencée et lisible sans compte ; temps de chargement amélioré par l'architecture, sans WebSocket ; modèles de portfolio qui défilent tout seuls sur l'accueil et la page Modèles ; cinq services en cartes, sur téléphone seulement pour l'accueil.
- **Changements** : page `/portfolios` (D-121) ; scripts et styles fixes servis en fichiers (D-122) ; films joués dès que la carte est à l'écran, versions téléphone, accueil compris (D-123) ; cartes des services (D-124).
- **Mesures** (site local, poids compressé d'une page) : éditeur de CV 79 → 26 Ko, tableau de bord 24 → 10 Ko, offres 53 → 16 Ko, lettres 21 → 11 Ko.
- **Fichiers** : `BlocsFixes.php`, `public/portfolios.php`, `ph-portfolios.css`, `public/_services.php`, `ph-services.css`, `site-*-tel.mp4|webp` (nouveaux) ; `SeoController.php`, `InjectLiveScript.php`, `StartVisitor.php`, `Referencement.php`, `NotifPrefs.php`, `shims.php`, `ph_live.js`, `ph-vrai.js`, `cv-editor.php`, `portfolio-editor.php`, `admin_users_index.php`, `accueil/modeles.php`, `accueil/demos.php`, `accueil-maquette.css`, `pub_accueil.php`, `public/guide.php`, `public/modeles.php`, `login.php`, `register.php`, `pub__liens_site.php`, `.htaccess`, `web.php`, `filmer-demos.mjs`, tests `pages_legeres.php` (nouveau), `vrai.test.cjs`.
- **Décisions** : D-121, D-122, D-123, D-124.
- **Tests lancés** : PHP complet 3 635 réussis, 0 échec ; JavaScript 30 fichiers réussis ; vingt pages de l'espace membre et de l'administration ouvertes dans le navigateur, sans erreur de script.
- **Documentation mise à jour** : ce journal, `DECISIONS.md`, `ARCHITECTURE.md`.
- **Aussi** : v1.28.2 installée le 28/12/2026 (7 fichiers), sauvegarde `~/avant-1282`, 83 pages contrôlées, aucun lien cassé.

---
## 28/12/2026 — Liens publics : le modèle change chez le visiteur sans rechargement

- **Demande** : quand l'auteur change sa photo ou son modèle, les personnes qui ont le lien ouvert doivent le voir sans rechargement ; pareil pour CV et lettres.
- **Changements** : page complète du nouveau modèle préparée derrière, puis montrée en fondu (D-120) ; contrôle au pire toutes les 6 s (10 s avant).
- **Fichiers** : `ph_live.js`, `pub_api_live_version.php`, `PublicPortfolioController.php`, `PublicCvController.php`, tests `lien-public-direct.test.cjs` (nouveau), `images_direct.php`, `corrections_pro.php`.
- **Décisions** : D-120.
- **Tests lancés** : séries PHP et JavaScript ; page ouverte pendant que la base locale change : photo, trois modèles, dépublication, republication (portfolio), modèle et photo (CV), modèle (lettre). La page d'origine n'a jamais été rechargée.
- **Documentation mise à jour** : ce journal, `DECISIONS.md`.

---
## 28/12/2026 — Portfolio : changement de modèle immédiat dans l'aperçu

- **Demande** : l'aperçu en direct trop lent quand on change de modèle.
- **Changements** : modèles préparés avant le clic, ancien site figé, mise en scène après l'affichage, photo envoyée une seule fois (D-119).
- **Mesures** (site local, même ordinateur, 9 modèles, 2 passages) : avant 0,27 à 4 s ; après 0,08 à 0,46 s, une seule fois 1,2 s (Mack, premier affichage). Aucune demande au serveur au moment du clic ; en ligne, elle coûtait à elle seule 0,6 à 2 s.
- **Fichiers** : `portfolio-editor-studio.js`, `portfolio-scene.js`, `pub_template_preview.php`, tests `portfolio-apercu-direct.test.cjs` (nouveau), `portfolio_formulaire.php`.
- **Décisions** : D-119.
- **Tests lancés** : série PHP complète et JavaScript, sans échec ; saisie, clics rapides et neuf modèles essayés dans le navigateur.
- **Documentation mise à jour** : ce journal, `DECISIONS.md`.
- **Aussi** : v1.28.1 (témoignages retirés) installée le 28/12/2026, sauvegarde `~/avant-1281`, 83 pages contrôlées.

---
## 28/12/2026 — Témoignages de l'accueil retirés

- **Demande** : le propriétaire confirme que les trois témoignages ne sont pas réels et demande de les retirer (P-35, règle D-097 : aucun avis inventé).
- **Changements** : section, styles, animation et lien « Témoignages » du pied de page supprimés ; chiffres « 12 000+ », « 8 500+ », « 40+ » (jamais affichés) supprimés du code.
- **Fichiers** : `pub_accueil.php`, `pub__liens_site.php`, `accueil-maquette.css`, `accueil-anim.js`, tests `run.php`, `pieds_de_page.php`, `portfolio_design.php`.
- **Tests lancés** : série PHP complète et 28 fichiers JavaScript, sans échec ; accueil vérifié dans le navigateur.
- **Documentation mise à jour** : ce journal, `ETAT_ACTUEL.md`.
- **Reste à faire / points d'attention** : un avis ne revient que s'il vient d'une vraie personne d'accord pour être citée.

---
## 28/12/2026 — Mise en ligne de la v1.28.0

- **Installé** : #112, #113, #114, #115 (code `cac50c3`), 78 fichiers ; empreintes identiques avant et après. Aucune migration.
- **Sauvegarde** : `~/avant-1280` sur le serveur (37 fichiers remplacés).
- **Contrôle en ligne** : 83 pages lues, aucun lien cassé, aucune nouvelle erreur dans le journal du serveur.
- **Vitesse en ligne** : page Modèles affichée 0,24 à 0,44 s après le clic (application installée, page préparée) ; première visite, une fois 3,3 s pour recevoir la page, réseau du poste irrégulier. Accueil sur ordinateur fini en 6,6 s contre 13,3 s, une mesure chacun.
- **Reste à faire / points d'attention** : les réponses du site ne portent pas la marque de Cloudflare alors que D-111 le place devant : à vérifier dans son tableau de bord.

---
## 28/12/2026 — Vitesse : clics immédiats, modèles animés tout de suite

- **Demande** : site lent, boutons longs à répondre, animations des modèles en retard.
- **Mesuré en ligne** : serveur 0,02 à 0,05 s par page, stable à 12 demandes ensemble ; accueil sur ordinateur fini en 13,3 s à cause des 4 démonstrations vivantes ; pics réseau de 1 à 2 s, aussi vers d'autres sites.
- **Changements** : films des démonstrations sur ordinateur et des 9 modèles de portfolio ; page suivante préparée avant le clic ; trait d'avancement au clic ; page montrée sans attendre tous les scripts (D-118).
- **Mesures après** : animation d'un modèle de portfolio : départ en 1 à 5 ms (194 ms au pire), contre environ 3 s ; accueil sur ordinateur : plus aucune démonstration vivante chargée en cachette (site local, à remesurer en ligne) ; page préparée avant le clic confirmée dans Chrome 159.
- **Fichiers** : `InjectLiveScript.php`, `ph_live.js`, `Ecrans.php`, `Galerie.php`, `public/modeles.php`, `ph-vrai.js`, `accueil-demos.js`, `accueil-demos.css`, `ph-modeles.css`, `ph-vrai.css`, `filmer-demos.mjs`, `public/img/demos/`, `Mesures.php`, `Trafic.php`, tests `vitesse_visites.php`, `centre_d095.php`, `modeles_d104.php`, `accueil-demos.test.cjs`, `vrai.test.cjs`.
- **Décisions** : D-118.
- **Tests lancés** : PHP complet 3 598 réussis, 0 échec ; JavaScript 28 fichiers réussis ; contrôle dans le navigateur (accueil, page Modèles, passage d'une page à l'autre).
- **Documentation mise à jour** : ce journal, `DECISIONS.md`, `ARCHITECTURE.md`.
- **Statistiques** : une page préparée est comptée quand elle s'affiche vraiment, pas avant (`Trafic::preparee`).
- **Reste à faire / points d'attention** : à confirmer en ligne, sur ordinateur et téléphone.

---
## 28/12/2026 — Défilement sur téléphone : la vraie cause trouvée et corrigée

- **Demande** : l'accueil et la page Modèles « buguent » quand on fait défiler sur téléphone ; garder les animations.
- **Cause** : chaque démonstration chargeait un éditeur entier dans la page, qui se figeait pendant ce temps. Mesuré dans un Chrome en format téléphone, processeur ralenti 4 fois, gestes du doigt.
- **Changements** : sur téléphone, un film du même écran remplace l'outil vivant (D-117) ; la pastille « Installer l'application » ne mesure plus la page pendant le défilement.
- **Mesures (pire attente entre deux images)** : haut de l'accueil 1 533 → 49 ms ; bas de l'accueil 434 → 55 ms ; page Modèles 2 457 → environ 100 à 290 ms (une page vide donne 75 à 130 ms sur ce poste).
- **Fichiers** : `tools/dev/filmer-demos.mjs` (nouveau), `public/img/demos/`, `accueil-demos.js`, `accueil-demos.css`, `ph-modeles.css`, `ph-installer.js`, `Ecrans.php`, `accueil/demos.php`, `public/modeles.php`, `tests/cv-studio/js/accueil-demos.test.cjs`.
- **Décisions** : D-117.
- **Tests lancés** : PHP : 3 591 réussis, 0 échec. JavaScript : tous les fichiers réussis. Films, cadrage et retour à l'écran vivant sur ordinateur contrôlés dans le navigateur.
- **Documentation mise à jour** : ce journal, `DECISIONS.md`, `ARCHITECTURE.md`.
- **Reste à faire / points d'attention** : à confirmer sur un vrai téléphone après la mise en ligne. Un blocage de plusieurs secondes est encore apparu dans 3 mesures sur une vingtaine, sans activité de la page dans le relevé : origine non établie (outil de ralentissement probable).

---
## 27/12/2026 — Administration et connexion : corrections rapides

- **Demande** : interrupteur Sandbox / Live en haut de l'administration ; tableau de bord utilisateur ouvert pour un administrateur ; mot de passe oublié d'un compte Google ; flèche sur « Voir tous les modèles ».
- **Changements** : un seul interrupteur sur toutes les pages de l'administration, qui écrit « Live » ou « Sandbox » et garde le choix (il change l'affichage, jamais le mode des paiements des clients) ; un administrateur est renvoyé vers son tableau de bord ; un compte Google ou Facebook reçoit bien le code et peut créer un mot de passe (avant, aucun e-mail ne partait) ; messages de connexion plus clairs, sans dire si un compte existe ; flèche ajoutée.
- **Fichiers** : `admin_layout.php`, `admin_dashboard.php`, `admin_payment_history.php`, `admin_retrait.php`, `PasswordResetController.php`, `LoginController.php`, `DashboardController.php`, `auth/verify-reset.php`, `accueil/modeles.php`, `tests/cv-studio/oauth.php`.
- **Décisions** : aucune.
- **Tests lancés** : PHP : 3 591 réussis, 0 échec. Interrupteur, renvoi de l’administrateur et flèche essayés dans le navigateur (format téléphone). JavaScript : aucun script touché, contrôlé par GitHub.
- **Documentation mise à jour** : ce journal.
- **Reste à faire / points d'attention** : le code envoyé à un vrai compte Google est à essayer en ligne.

---
## 27/12/2026 — Référencement mondial et défilement fluide sur téléphone

- **Demande** : référencer chaque service partout dans le monde, dans Google et dans les assistants IA ; améliorer les textes ; supprimer la lenteur du défilement sur téléphone et les mouvements trop forts des cartes de portfolio.
- **Changements** : 19 guides, 16 métiers et 22 pays ajoutés, sommaire, fil de navigation, liens entre pages voisines (les exemples par métier n'étaient liés nulle part), titres de l'accueil, bande des cinq services, données structurées des portfolios, des modèles et des services, `llms.txt` et `robots.txt` complétés, IndexNow. Téléphone : cartes jouées par le navigateur, plus de portfolio vivant dans les cartes, démonstrations chargées à l'arrêt, images prêtes d'avance, titre des gammes dégagé de la barre du haut (D-116).
- **Fichiers** : `Services/Seo/{Guides,GuidesPlus,GuidesMarque,PaysEmploi,Metiers,IndexNow}.php`, `Referencement.php`, `SeoController.php`, `Demonstrations.php`, `routes/{web,console}.php`, `pub__liens_site.php`, `accueil/demos.php`, `public/{guide,metier,sommaire,_fil,_voisins}.php`, `ph-guide.css`, `ph-modeles.css`, `accueil-maquette.css`, `ph-modeles.js`, `ph-vrai.js`, `accueil-anim.js`, `accueil-demos.js`, tests `referencement_d097.php`, `modeles.test.cjs`, `vrai.test.cjs`.
- **Décisions** : D-116 créée.
- **Tests lancés** : PHP (`php tests/cv-studio/run.php`) : 3 589 réussis, 0 échec ; JavaScript : 28 fichiers réussis. Site local : 85 pages du plan du site contrôlées (titre, description, liens, pages isolées), aucun lien cassé, captures sur ordinateur (1440) et téléphone (375).
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE, ce journal.
- **Reste à faire / points d'attention** : fluidité à confirmer sur un vrai téléphone. Examen de sécurité Google à demander. Trois témoignages de l'accueil à confirmer par le propriétaire.

---
## 27/12/2026 — Les e-mails du site partent de contact@jobespace.com

- **Demande** : plan validé (e-mail de contact du site), une fois les deux essais arrivés en boîte de réception.
- **Changements** : `MAIL_FROM_ADDRESS` du serveur changé (une seule ligne) ; ancien réglage gardé dans la sauvegarde du serveur. Aucun code modifié.
- **Tests lancés** : e-mail d'essai signé accepté par le serveur d'envoi, site 200. Arrivée en boîte de réception : à confirmer par le propriétaire.
- **Documentation mise à jour** : ce journal.
- **Reste à faire / points d'attention** : aucun autre.

---
## 27/12/2026 — Modèle Mack animé : film de fond et phénix qui grandit

- **Demande** : animations de grande qualité sur le modèle Mack, une différente par section, sans changer polices ni couleurs ; puis un fond vivant comme une vidéo, des animations plus fortes, et un animal qui naît et grandit quand on descend.
- **Changements** : moteur d'animation lié au défilement, fond de soie rouge, phénix dessiné plume par plume (D-115). Dans l'éditeur, cliquer sur un mot animé de l'aperçu mène toujours au bon champ.
- **Fichiers** : `public/js/ph-mack.js`, `public/js/ph-mack-phenix.js`, `public/css/ph-mack.css` (créés), `mack.php`, `public/js/portfolio-apercu-clic.js`, `tests/cv-studio/js/mack.test.cjs` (créé).
- **Décisions** : D-115 créée.
- **Tests lancés** : PHP (`php tests/cv-studio/run.php`) : 3 529 réussis, 0 échec ; JavaScript : 28 fichiers réussis, dont `mack.test.cjs` (nouveau, 8 contrôles). Site local : captures sur ordinateur (1360) et téléphone (390), sans débordement ni erreur.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE, ce journal.
- **Mise en ligne** : v1.27.0 installée le 27/12/2026 (Mack et signature des e-mails, 10 fichiers, empreintes contrôlées avant et après) ; sauvegarde `~/avant-1270` sur le serveur ; aucune migration.
- **Reste à faire / points d'attention** : fluidité mesurée seulement sur un poste sans carte graphique (pilote en panne) : environ 15 images par seconde en défilement rapide, 35 sans animations. À regarder sur un vrai téléphone.

---
## 27/12/2026 — Signature des e-mails, adresse contact@ ouverte

- **Demande** : une signature sur les e-mails envoyés depuis l'administration, pour qu'on ne les prenne pas pour une arnaque ; finir l'adresse `contact@jobespace.com`.
- **Changements** : signature commune à tous les e-mails (D-114). La réponse du support ne dit plus que « cette boîte ne reçoit pas de messages ».
- **En ligne** : v1.26.0 installée (empreintes contrôlées), e-mail de contact affiché. Redirection `contact@jobespace.com` créée chez LWS vers la boîte du site, essayée avec succès (message transmis et accepté par Gmail).
- **Fichiers** : `Courriel.php`, `SupportMail.php`, `admin_support.php`, `emails/message.blade.php`, `emails/message_texte.blade.php`, `tests/cv-studio/courriels_d096.php`.
- **Décisions** : D-114 créée.
- **Tests lancés** : PHP (`php tests/cv-studio/run.php`) : 3 529 réussis, 0 échec. Aperçu de l'e-mail contrôlé dans le navigateur. JavaScript : non relancé ici (aucun script touché), contrôlé par GitHub.
- **Documentation mise à jour** : DECISIONS, ce journal.
- **Reste à faire / points d'attention** : l'expéditeur du serveur reste `@alwaysdata.net` jusqu'à ce que le propriétaire confirme que l'essai est dans la boîte de réception, et pas dans les indésirables.

---
## 27/12/2026 — E-mail de contact du site

- **Demande** : e-mails envoyés au nom du site (`@jobespace.com`), et e-mail de contact affiché sur le site.
- **Changements** : champ « E-mail de contact » dans Paramètres › Réseaux et contact ; affiché dans le pied de page, « Suivez-nous », les pages légales, le support, le compte suspendu et la maintenance. La page support ne montre plus l'adresse personnelle de l'administrateur.
- **DNS (Cloudflare)** : SPF de jobespace.com complété par `include:_spf.alwaysdata.com` ; les autorisations LWS sont gardées. Ancienne valeur : la même ligne sans cet ajout.
- **Fichiers** : `Plateforme.php`, `Referencement.php`, `SupportController.php`, `admin__identite.php`, `pub__footer_public.php`, `pub_bloque.php`, `pub_maintenance.php`, `pub_cgu.php`, `pub_confidentialite.php`, `pub_mentions_legales.php`, `accueil/suivez.php`, `tests/cv-studio/portfolio_design.php`.
- **Décisions** : D-113 créée.
- **Tests lancés** : PHP (`php tests/cv-studio/run.php`) : 3 527 réussis, 0 échec ; JavaScript : 27 fichiers réussis. Site local : champ enregistré, adresse visible dans le pied de page et les pages légales.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE, ce journal.
- **Reste à faire / points d'attention** : créer la boîte `contact@jobespace.com` chez LWS (mot de passe choisi par le propriétaire), essayer l'envoi, puis changer l'expéditeur du serveur et remplir le champ en ligne. Le domaine n'est pas déclaré chez alwaysdata : pas de signature DKIM à recopier pour l'instant.

---
## 27/12/2026 — Référencement Google lancé, vitesse mesurée

- **Demande** : référencement Google, vitesse des pages, contrôle de l'administration.
- **Constats** : Google avait lu l'accueil le 25/12/2026, quand le domaine montrait encore la page d'attente de LWS (« noindex »). Il ne pouvait donc pas l'afficher.
- **Actions** (Search Console, propriété du domaine) : plan du site envoyé et lu avec succès (31 adresses) ; indexation demandée pour `/`, `/creer-un-cv` et `/offres-d-emploi`.
- **Vitesse** : l'essentiel du premier octet vient du réseau (connexion et chiffrement : 0,22 à 0,35 s par Cloudflare). Sur une connexion ouverte, une page répond en 0,15 à 0,18 s. Un fichier gardé par Cloudflare : environ 0,35 s, connexion comprise.
- **Administration en ligne** : 13 pages ouvertes sans erreur, heures du Bénin exactes.
- **Fichiers** : aucun fichier de code.
- **Décisions** : aucune.
- **Tests lancés** : aucun (documentation seule).
- **Documentation mise à jour** : ce journal.
- **Reste à faire / points d'attention** : regarder la Search Console dans quelques jours. Relier PawaPay et FedaPay à la page Retrait (clés collées par le propriétaire).

---
## 27/12/2026 — Pages sur téléphone : nom du site entier dans l'en-tête

- **Demande** : boutons et pages sur téléphone.
- **Changements** : sous 400 px, l'en-tête est resserré pour que « JobEspace » ne soit plus coupé à côté du bouton. Sous 350 px, le bouton reste dans le menu.
- **Fichiers** : `public/css/ph-entete-public.css`.
- **Décisions** : aucune.
- **Tests lancés** : site local : en-tête mesuré à 6 largeurs (320 à 430 px), connecté et visiteur ; une trentaine de pages publiques, client et administration sans débordement à 360 ou 375 px. En ligne : les 110 liens des 9 pages publiques répondent.
- **Documentation mise à jour** : ce journal.
- **Reste à faire / points d'attention** : premier octet de l'accueil en ligne : environ 0,5 s, à améliorer.

---
## 27/12/2026 — Heures des anciens paiements

- **Demande** : utiliser les heures des passerelles.
- **Changements** : les paiements d'avant le 16/11/2026 étaient enregistrés à l'heure de Paris. Leur heure est maintenant corrigée à l'affichage grâce à l'heure donnée par Moneroo (administration, historique du client, reçu).
- **Constat** : 0 FCFA au centre de commandement est normal. Il montre les 30 derniers jours ; les 3 paiements réels sont du 08/08, du 29/08 et du 08/10/2026.
- **Fichiers** : `PaiementAffichage.php`, `Recu.php`, `BillingPagesController.php`, `admin_payment_history.php`, `admin_dashboard.php`, `tests/cv-studio/heure_d112.php`.
- **Décisions** : D-112 complétée.
- **Tests lancés** : PHP : 3 522 réussis, 0 échec ; site local : historique, tableau de bord et espace client sans erreur.
- **Documentation mise à jour** : DECISIONS, ce journal.
- **Reste à faire / points d'attention** : les heures de l'administration en ligne restent à regarder avec une session administrateur (v1.25.3 installée, pages publiques et espace client vérifiés).

---
## 27/12/2026 — Heures du site à l'heure du Bénin

- **Demande** : les heures affichées avaient une heure de retard ; plan validé.
- **Changements** : toutes les dates montrées passent à l'heure du Bénin, sans toucher aux dates enregistrées. Journées des statistiques comptées de minuit à minuit au Bénin. Dates écrites par l'horloge de la base (heure de Paris) lues correctement. L'historique de l'administration montre l'heure de réussite d'un paiement.
- **Fichiers** : `app/Support/Heure.php` (créé), `tests/cv-studio/heure_d112.php` (créé), une quarantaine de pages et services d'affichage.
- **Décisions** : D-112 créée.
- **Tests lancés** : PHP : 3 518 réussis, 0 échec (dont 18 pour D-112) ; JavaScript : 27 fichiers réussis. Site local : 13 pages d'administration et 8 pages utilisateur sans erreur, heure affichée identique à celle du poste.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE, ETAT_ACTUEL (P-38), ce journal.
- **Reste à faire / points d'attention** : contrôle en ligne en lecture seule de l'horloge de la base : heure de Paris. Aucune donnée de production modifiée. Connexions Google et Facebook essayées en ligne par le propriétaire : réussies.

---
## 27/12/2026 — Paiements contrôlés à travers Cloudflare, adresse Moneroo corrigée

- **Demande** : payer en mode essai pour finir le contrôle du CDN, puis corriger l'adresse des messages dans Moneroo (accords donnés).
- **Changements** : aucun dans le code. Moneroo envoyait ses messages à l'ancienne adresse `porfoliohub.alwaysdata.net` : `https://jobespace.com/webhooks/moneroo` ajoutée avec la même clé de signature, collée par le propriétaire ; ancienne adresse désactivée, pas supprimée. Moneroo passé en mode essai deux fois, une minute au plus, puis remis en mode réel.
- **Fichiers** : documentation seulement.
- **Décisions** : D-111 précisée.
- **Tests lancés** : en ligne, 2 paiements d'essai de 10 000 FCFA réussis, abonnement activé tout seul. Le second message est arrivé par `jobespace.com` et par l'ancienne adresse : accepté deux fois (200), abonnement compté une seule fois. Aucun autre paiement ouvert pendant les essais. Aucun test automatique lancé : le code n'a pas changé.
- **Documentation mise à jour** : DECISIONS, ce journal.
- **Mise en ligne** : la correction des photos (#101) est en ligne, version v1.25.2. E-mail d'essai parti ; réception à confirmer par le propriétaire.
- **Reste à faire / points d'attention** : fermer les abonnements ouverts par paiement d'essai avant l'ouverture au public (accord à demander). Aucun paiement n'a encore été fait depuis que l'ancienne adresse est désactivée.

---
## 27/12/2026 — Cloudflare en service devant jobespace.com (CDN, étapes 4 et 5 sur 5)

- **Demande** : remplacer les serveurs de noms chez LWS (accord donné), puis contrôler.
- **Changements** : `ns9` à `ns12.lwsdns.com` remplacés par `coleman` et `isabel.ns.cloudflare.com`. La limite de 2 heures (#100) ne s'appliquait pas aux photos servies directement par le serveur web : ajoutée dans les deux `.htaccess`. Copies de Cloudflare vidées.
- **Fichiers** : `public/mini/.htaccess`, `public/uploads/.htaccess`, `tests/cv-studio/cloudflare_d111.php`.
- **Décisions** : D-111 précisée (retour arrière).
- **Tests lancés** : groupe D-111 : 18 réussis ; images : 36 réussis ; suite complète : voir la demande de fusion. En ligne, par Cloudflare : pages publiques, redirections, HTTPS, refus d'un faux message Moneroo, fichiers identiques à l'original, vraie adresse du visiteur notée. Médianes sur 4 essais depuis le poste : accueil 0,98 s puis 0,64 s ; connexion 0,80 s puis 0,52 s.
- **Documentation mise à jour** : DECISIONS, ce journal.
- **Reste à faire / points d'attention** : juste après la bascule, HTTPS a échoué un court moment par Cloudflare, le temps que son certificat soit prêt. Paiement en mode test et e-mail à contrôler.

---
## 27/12/2026 — Domaine ajouté et réglé dans Cloudflare (CDN, étapes 2 et 3 sur 5)

- **Demande** : suite du plan CDN validé.
- **Changements** : jobespace.com ajouté à l'offre gratuite ; 13 réglages du domaine repris et comparés à ceux de LWS ; messagerie laissée en direct ; HTTPS strict ; règle pour les photos. Dans le site : copie des photos limitée à 2 heures.
- **Fichiers** : `app/Http/Controllers/ImageController.php`, `tests/cv-studio/cloudflare_d111.php`.
- **Décisions** : D-111 précisée.
- **Tests lancés** : suite complète : 3498 réussis, 0 échoué ; groupe D-111 : 16 réussis. Étape 1 installée en ligne (3 fichiers) : accueil, connexion, inscription et dépôt d'offre répondent 200.
- **Documentation mise à jour** : DECISIONS, ce journal.
- **Reste à faire / points d'attention** : aucun visiteur ne passe encore par Cloudflare. Il faut remplacer les serveurs de noms chez LWS (accord redemandé juste avant).

---
## 27/12/2026 — Préparer le site pour Cloudflare (CDN, étape 1 sur 5)

- **Demande** : images et pages plus rapides, architecture CDN sans répartiteur ; plan en 5 étapes validé.
- **Changements** : derrière Cloudflare, le site retrouve la vraie adresse de chaque visiteur ; les en-têtes Cloudflare inventés sont effacés. Sans effet tant que Cloudflare n'est pas devant le site.
- **Fichiers** : `app/Http/Middleware/AdresseCloudflare.php` (créé), `app/Services/Commande/Relais.php`, `bootstrap/app.php`, `tests/cv-studio/cloudflare_d111.php` (créé), `tests/cv-studio/run.php`.
- **Décisions** : D-111 créée.
- **Tests lancés** : groupe D-111 : 15 réussis ; groupe D-096 : 124 réussis ; suite complète : voir la demande de fusion.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE, ce journal.
- **Reste à faire / points d'attention** : ajouter le domaine dans Cloudflare, régler, puis changer les serveurs de noms chez LWS (accord redemandé juste avant).

---
## 27/12/2026 — « Je ne suis pas un robot » : plus aucun vrai visiteur bloqué

- **Demande** : la case, activée en ligne ce jour, affichait « Échec de la vérification » ; elle doit vérifier vraiment sans bloquer les gens.
- **Changements** : case propre au site qui prend le relais de Cloudflare à la moindre panne ; envoi automatique dès la vérification finie ; double clic accepté ; plus de message rouge.
- **Fichiers** : `app/Support/VerificationRobot.php`, `app/Http/Middleware/AntiRobot.php`, `tests/cv-studio/robot_d100.php`, `tests/cv-studio/js/robot.test.cjs`.
- **Décisions** : D-110 créée, D-100 complétée.
- **Tests lancés** : groupe D-110 : 17 réussis ; `robot.test.cjs` : 14 réussis ; suites complètes : voir la demande de fusion. Site local avec les clés d'essai de Cloudflare (échec forcé, réussite forcée) : connexion traitée dans les deux cas, case affichée sur l'inscription et le mot de passe oublié.
- **Documentation mise à jour** : DECISIONS, DEPLOIEMENT, ce journal.
- **Mise en ligne** : v1.25.1, le jour même (2 fichiers, sans changement de base). Envoi sans vérification refusé, case du site proposée aussitôt.

---
## 27/12/2026 — Mise en ligne de la version v1.25.0, logo et adresse unique

- **Demande** : installer la version sur jobespace.com, mettre le logo, renvoyer les anciennes adresses.
- **Changements** : 77 fichiers installés (empreinte contrôlée). Base de production : migration `2026_12_28_000002` appliquée après accord du propriétaire, aperçu (`migrate --pretend`) et sauvegarde de `users` et `admin_permissions` sur le serveur (`~/avant-1250`). Les 2 administrateurs, sans restriction, sont devenus super administrateurs. Logo enregistré et domaine principal `jobespace.com` activé depuis l'administration (D-097).
- **Fichiers** : documentation seulement.
- **Décisions** : aucune.
- **Tests lancés** : en ligne, 9 pages d'administration et 5 pages publiques sans erreur ; `www.jobespace.com` et `porfoliohub.alwaysdata.net` renvoient en 301 vers la même page de `jobespace.com` ; page Paramètres ouverte normalement dans Chrome à l'adresse de l'onglet Général.
- **Documentation mise à jour** : ce journal.
- **Reste à faire / points d'attention** : l'accueil a répondu 503 pendant quelques secondes, le temps de la mise à jour de la base.

---
## 27/12/2026 — Droits des administrateurs, onglets fixes, icônes à la place des emojis

- **Demande** : droits des administrateurs impossibles à contourner et interface refaite ; onglets fixes sous la barre du haut partout ; boutons pleine largeur sur téléphone ; plus d'emoji.
- **Changements** : D-108 et D-109. Onglets : `.main` et `.content` passent de `overflow-x:hidden` à `clip`, ce qui empêchait tout élément de rester fixe. Corrigé en passant : un administrateur inscrit par e-mail ne pouvait pas changer son mot de passe, et la création d'un administrateur utilisait une valeur refusée par la base.
- **Fichiers** : `app/Support/Admin/Droits.php`, `app/Legacy/admin__admins.php`, migration `2026_12_28_000002` (créés) ; middleware, `routes/admin_legacy.php`, scripts d'administration, `ph-onglets.css`, `shims.php`, vues et modèles (emojis).
- **Décisions** : D-108, D-109 créées.
- **Tests lancés** : suite PHP complète (`php tests/cv-studio/run.php`) : 3465 réussis, 0 échoué ; 26 fichiers JavaScript réussis ; 160 boutons cliqués sur 19 pages à 1366 points, aucune erreur. Site local : 67 adresses rejouées avec 6 profils, aucune fuite ; 4 administrateurs limités connectés pour de vrai, 28 envois interdits tentés (droits ajoutés à soi-même, administrateur créé, réglages, blocage), aucun effet. Onglets mesurés à 1366 et 375 points.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE, ce journal.
- **Reste à faire / points d'attention** : cocher « Centre de commandement » et « API » pour les administrateurs limités qui doivent les ouvrir.

---
## 27/12/2026 — Alerte « Site dangereux » de Chrome sur les paramètres

- **Demande** : capture du propriétaire, page rouge de Chrome sur `jobespace.com/admin/settings`.
- **Constat** : version v1.24.1 installée (103 fichiers), code du serveur identique au dépôt, aucun fichier étranger ; aucun problème dans la Search Console. Une seule page touchée.
- **Changements** : voir D-107.
- **Fichiers** : `app/Legacy/admin_settings.php`, `tests/cv-studio/securite.php`.
- **Décisions** : D-107 créée.
- **Tests lancés** : suite PHP complète (`php tests/cv-studio/run.php`) : 3465 réussis, 0 échoué ; 26 fichiers JavaScript réussis ; 160 boutons cliqués sur 19 pages à 1366 points, aucune erreur.
- **Documentation mise à jour** : DECISIONS, ce journal.
- **Reste à faire / points d'attention** : signaler la fausse alerte à Google si elle revient ; activer le domaine principal, car l'ancienne adresse montre encore une copie du site.

---
## 27/12/2026 — Taille des textes selon l'écran, pied de page sur téléphone

- **Demande** : adapter la taille des écritures à chaque format d'écran, sur tout le site ; pieds de page.
- **Changements** : voir D-106. 1650 lignes de tailles passées en `rem`, minimum 13 points, taille de base qui grandit avec l'écran. Pied de page sur téléphone : de 1203 à 592 points de haut (1623 à 683 sur petit téléphone).
- **Fichiers** : `ph-typography.css`, `pub__footer_public.php`, `ph-entete-public.css`, `accueil-maquette.css`, et toutes les pages et feuilles de l'interface (tailles seulement) ; tests `run.php`, `police.php`.
- **Décisions** : D-106 créée.
- **Tests lancés** : suite PHP complète : 3448 réussis, 0 échoué ; 26 fichiers JavaScript réussis ; site local : 28 pages connectées à 320, 375, 1366, 1920 et 2560 points et 6 pages publiques à 320, 375, 768, 1366, 1920 et 2560, aucun débordement.
- **Documentation mise à jour** : DECISIONS, ce journal.
- **Reste à faire / points d'attention** : en ligne, clé Google posée et acceptée le même jour ; l'aller-retour complet avec un vrai compte reste à faire.

---
## 27/12/2026 — Mise en ligne de la version v1.24.0

- **Demande** : tout mettre en ligne sur alwaysdata ; section « tous les modèles » après les abonnements.
- **Changements** :
  - 193 fichiers installés sur jobespace.com après contrôle d'empreinte (commit `113056a`), copie de ce qui a changé gardée sur le serveur (`~/avant-124`) ; anciennes images de connexion et d'inscription retirées de `public/uploads/` (gardées dans la même copie) ; aucune migration ;
  - accueil : la section « tous les modèles » passe juste après les plans d'abonnement.
- **Fichiers** : `pub_accueil`, `accueil/modeles.php`, `tests/cv-studio/portfolio_design.php`.
- **Décisions** : aucune.
- **Tests lancés** : groupe D-066 : 25 réussis, 0 échoué. En ligne : 25 adresses contrôlées, toutes conformes (pages publiques, icône, manifeste, plan du site, modèles) ; journal du serveur sans erreur nouvelle.
- **Documentation mise à jour** : ce journal.
- **Reste à faire / points d'attention** : clé Google à poser, logo à enregistrer en ligne, essais des connexions et des paiements en ligne, puis CDN.

---
## 27/12/2026 — Accueil : section « tous les modèles », icône du site

- **Demande** : au milieu de l'accueil, une section bien visible avec un bouton pour voir tous les modèles ; icône du site absente sur le nouveau domaine.
- **Changements** :
  - bande bleue après les démonstrations : éventail de sept modèles qui s'ouvre au défilement, nombre de modèles lu dans la galerie, bouton « Voir tous les modèles » ; chaque carte mène à sa rubrique ;
  - `/favicon.ico` répondait 404 : il est maintenant servi, tiré du logo de l'administration (un vrai fichier .ico).
- **Fichiers** : créé `resources/views/accueil/modeles.php` ; modifiés `pub_accueil`, `ApplicationController`, `routes/web.php`, `tests/cv-studio/portfolio_design.php`.
- **Décisions** : aucune (complète D-105).
- **Tests lancés** : ensemble PHP d'un seul tenant : 3444 réussis, 0 échoué ; quatre fichiers JavaScript concernés réussis. Section mesurée de 320 à 2560 points : aucun débordement.
- **Documentation mise à jour** : ce journal, ARCHITECTURE.
- **Reste à faire / points d'attention** : Google peut mettre plusieurs jours à montrer la nouvelle icône dans ses résultats.

---
## 27/12/2026 — Vrais modèles nets, en-tête et pied de page uniques, sections recomposées

- **Demande** : même en-tête partout ; vrai bleu du site ; modèles nets et non des captures ; cartes et textes plus grands ; démonstration en fenêtre ; animations rejouées, différentes en remontant ; portfolios qui défilent ; page recruteur en bleu et non en noir ; appel à l'action dans chaque section ; pied de page adapté à tous les écrans, sans la liste des métiers ; ne plus redemander le nom après Google ou Facebook.
- **Changements** : voir D-105. En plus :
  - cartes du haut de la page Modèles animées (chacune passe devant à son tour) ; panneaux de gauche de Connexion, Inscription et Mot de passe oublié en bleu ;
  - vignettes des modèles dans l'éditeur de CV, l'éditeur de portfolio et l'administration : mêmes images que la page Modèles, plus nettes ;
  - Connexion et Inscription : les anciennes images (ancien nom et ancienne adresse dessinés dedans) sont supprimées ; trois vrais modèles du site en éventail les remplacent, sur ordinateur et, sur téléphone, sous le titre avant le formulaire ;
  - **marque** : logo et nom réglés au même endroit (Administration › Paramètres › Général) et lus partout : en-tête, pieds de page, connexion, tableaux de bord, onglet du navigateur, application installée, notifications, e-mails, reçus et image de partage, qui portait encore « PORFOLIOHUB ». Sans logo enregistré : logo d'origine, jamais un dessin recoloré ;
  - boutons rectangulaires (angles de 10 points) partout hors de l'en-tête ; boutons d'action centrés sous chaque démonstration, chaque gamme de modèles et dans les guides ;
  - démonstrations : elles pivotent de l'arrière vers l'avant, dans les deux sens ; chargées d'avance sur ordinateur ;
  - formulaire recruteur refait au style du formulaire de CV : cartes, étiquettes, champs, bouton d'import, aperçu de l'offre toujours visible ;
  - **une seule police (Inter)** : 40 coins utilisaient encore la police de l'appareil ou une police à chasse fixe (cloche, installation, avis, messagerie, numéros de transaction, aperçus de CV) ;
  - textes des démonstrations enrichis (accueil et Modèles) avec les mots recherchés : CV en ligne, modèle de CV, lettre de motivation, portfolio en ligne, offres d'emploi au Bénin ; ils remplissent la hauteur du cadre ;
  - téléphone, page Modèles : CV, Lettres et Portfolios sur une seule ligne, en texte, sans pilule ;
  - démonstration des offres : le nom de la plateforme vient des réglages (« PortfolioHub » y était écrit en dur).
- **Sécurité** : les feuilles affichées dans les cartes n'exécutent aucun script ; un nom de modèle inventé est refusé avant toute mise en cache ; limite de demandes propre à ces adresses. Elles ne reçoivent plus les scripts ajoutés aux autres pages (`InjectLiveScript`) et sont gardées un jour par le navigateur du visiteur seulement (`private` : la réponse porte un cookie de session, un relais ne doit pas la partager).
- **Corrigé en cours de route** : l'en-tête commun ne fait plus tomber une page quand les réglages sont illisibles : le bandeau d'annonce est simplement absent (`firstFreeAnnounceHtml`). La règle qui accorde la gratuité est inchangée. Un visiteur qui essaie un outil sans compte voit « Connexion » et « Commencer » dans l'en-tête, et non « Tableau de bord ».
- **Fichiers** : créés `app/Legacy/{pub__entete,admin__logo}.php`, `app/Services/Marque.php`, `resources/views/auth/_eventail.php`, `tests/cv-studio/police.php`, `tests/cv-studio/js/accueil-demos.test.cjs`, `public/css/{ph-entete-public,ph-vrai}.css`, `public/js/{ph-entete-public,ph-vrai}.js`, `public/img/galerie/portfolio-*-tel.webp`, `tests/cv-studio/js/vrai.test.cjs` ; modifiés `pub_accueil`, `pub__footer_public`, `pub__juridique`, `admin_templates_index`, `Galerie`, `Ecrans`, `CvStudioBoot`, `SeoController`, `OAuthController`, `InjectLiveScript`, `Support/Legacy/shims`, `routes/web.php`, vues `accueil/demos`, `public/*`, `opportunites/*`, `auth/*`, `user/portfolio-editor`, `ph-modeles`, `ph-guide`, `accueil-maquette`, `accueil-anim`, images de `galerie` et `accueil`.
  Supprimés : `public/uploads/connexion1.png`, `inscription1` à `3.jpeg`. Modifiés aussi : `Plateforme`, `ApplicationController`, `Referencement`, `Recu`, `opportunites/{style,publier}.blade.php`, `ph-annonce.js`, `accueil-demos.js`, `accueil-anim.js`, `ph-installer.js`, `sw.js`, et les feuilles et pages où la police a été corrigée.
- **Décisions** : D-105 créée.
- **Tests lancés** : ensemble PHP d'un seul tenant : 3442 réussis, 0 échoué ; ensemble JavaScript : 26 fichiers réussis. Police mesurée sur 46 pages (publiques, utilisateur, administration) : Inter seule. Logo changé puis remis par le formulaire de l'administration : suivi en-tête, pied de page, onglet, icônes de téléphone et d'application. Site local : ordinateur et 375 points, pages accueil, Modèles, recruteur, guides et connexion ; débordement mesuré sur 7 pages et 8 largeurs (280 à 2560 points) : aucun.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE, ce journal.
- **Reste à faire / points d'attention** : en ligne, aucun logo n'est enregistré : le poser dans Administration › Paramètres › Général après la mise en ligne, et supprimer les anciennes images de `public/uploads/`.

---
## 27/12/2026 — Page Modèles, en-tête à trois boutons, alertes de fausse connexion

- **Demande** : en-tête réduit à Accueil, Modèles, Je suis un recruteur ; page Modèles rangée par gammes avec démonstrations et cartes animées ; photo tout en bas des pages Connexion et Inscription sur téléphone ; être averti de toute tentative de fausse connexion Google ou Facebook.
- **Changements** :
  - `/modeles` : 31 modèles (9 CV, 13 lettres, 9 portfolios) en neuf gammes. Chaque rubrique s'ouvre sur l'outil en marche, puis ses gammes. Sur téléphone la gamme reste fixée et les cartes tournent au défilement, au doigt ou à l'appui ; sur ordinateur elle se déploie et la carte survolée passe devant. Neuf mouvements différents ; simple grille si les animations sont réduites.
  - Images des modèles refaites en 520 px de large avec des personnes fictives (800 Ko pour les 31, chargées au fur et à mesure).
  - En-tête à trois boutons sur l'accueil et les pages publiques ; les rubriques de l'accueil restent dans le pied de page.
  - Fausse connexion (paramètre falsifié, retour qui ne correspond pas, jeton refusé) : notée dans la sécurité ; un jeton refusé déclenche une alerte grave au centre de commandement.
  - Corrigé : la page Inscription débordait de 20 points sur le côté pendant son animation d'entrée.
  - Images du site servies sans consigne de cache (constaté en ligne) : gardées un jour par le navigateur (`public/.htaccess`).
- **Fichiers** : créés `app/Services/Seo/Galerie.php`, `resources/views/public/modeles.php`, `public/js/ph-modeles.js`, `public/css/ph-modeles.css`, `public/img/galerie/`, `tests/cv-studio/modeles_d104.php`, `tests/cv-studio/js/modeles.test.cjs` ; modifiés `SeoController`, `OAuthController`, `Commande/Securite`, `Referencement`, `pub_accueil`, `pub__liens_site`, `resources/views/auth/{login,register}.php`, `resources/views/public/_haut.php`, `public/css/ph-guide.css`, `routes/web.php`, tests `oauth`, `pieds_de_page`, `run`.
- **Décisions** : D-104 créée.
- **Tests lancés** : ensemble PHP d’un seul tenant : 3404 réussis, 0 échec ; ensemble JavaScript : 24 fichiers réussis. Site local, ordinateur et 375 points : page Modèles, accueil, connexion, inscription ; 55 adresses de la page et du pied de page ouvertes, aucune en erreur.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE, ce journal.
- **Reste à faire / points d'attention** : les photos des pages Connexion et Inscription portent encore l'ancien nom « PortfolioHub » dans l'image ; les remplacer.

---
## 27/12/2026 — Google et Facebook : chaque échec expliqué à la personne

- **Demande** : la personne donne toujours son accord, et comprend pourquoi une inscription ou une connexion échoue (exemple : compte Facebook sans adresse e-mail).
- **Constat** : l'accord est déjà demandé partout (écran de Google, page « Confirmer », case des conditions, D-070). Les messages d'échec étaient trop courts ou techniques.
- **Panne trouvée en ligne** : jobespace.com envoie encore l'ancien identifiant Google, qui ne connaît pas ce domaine (`redirect_uri_mismatch`). À régler sur le serveur : identifiant et clé secrète du nouveau projet.
- **Changements** : message propre à chaque cas (accord refusé, délai dépassé, e-mail absent, e-mail non vérifié, panne du service), qui dit toujours si quelque chose a été créé et quoi faire. Facebook sans e-mail : bouton pour ajouter une adresse chez Facebook, puis bouton pour réessayer. Une panne n'est plus annoncée comme une annulation ; le détail technique va dans le journal du serveur.
- **Fichiers** : `app/Http/Controllers/Auth/OAuthController.php`, `resources/views/auth/{_oauth-aide,login,register}.php`, `tests/cv-studio/oauth.php`.
- **Décisions** : aucune (D-070 inchangée).
- **Tests lancés** : groupe « Connexion Google / Facebook » : 54 réussis, 0 échoué. Site local à 375 points : message d'annulation et boutons d'aide affichés.
- **Documentation mise à jour** : ce journal.
- **Reste à faire / points d'attention** : poser le nouvel identifiant Google sur le serveur, puis essayer une connexion complète avec un vrai compte.

---
## 27/12/2026 — Argent exact dans toutes les devises, retraits verrouillés, erreurs expliquées

- **Demande** : montants vrais quelle que soit la monnaie, « franc CFA » à la place de « XOF », devise au choix de l'administrateur (historique et retrait), une carte par passerelle qui montre son montant, erreurs des passerelles comprises et corrigées à la source.
- **Erreurs réelles relues** (base de production en lecture seule, puis Moneroo) :
  - Dix retraits réels, tous échoués chez Moneroo aussi : aucun argent n'est parti. Trois causes : retraits Bénin non activés chez PawaPay ; compte KKiaPay sans droit de retrait ; clé KKiaPay devenue invalide.
  - Avant D-060, le site écrivait « échec » dès l'envoi, alors que Moneroo avait accepté la demande. Déjà corrigé, vérifié de nouveau.
  - **Erreur du site, corrigée** : un prix à virgule (1 999,90) partait coupé à 1 999, puis le paiement réussi était refusé pour « montant différent ». Trois paiements d'essai touchés, aucun réel.
- **Changements** : conversion paiement par paiement, montants impossibles à convertir mis à part ; choix de la devise ; saisie du retrait dans cette devise, somme en FCFA écrite avant l'envoi et recalculée par le serveur ; ligne réservée avant l'appel à Moneroo ; contrôle du montant, de la monnaie et de la référence au retour ; cartes sélectionnables ; explication à côté du message d'origine ; quatre passerelles et la boîte e-mail ajoutées aux services extérieurs ; fiches remplies en ligne à la demande du propriétaire.
- **Fichiers** : `app/Support/Paiement/{Devises,TauxChange,ErreursPasserelle,Soldes,RetraitSuivi,PaiementAffichage,PaiementNotifs}.php`, `app/Services/Payment/{PaymentService,MonerooPaiement,MonerooRetraits,Recu}.php`, `app/Services/Commande/*`, `app/Services/Billing/*`, `app/Http/Controllers/Admin/DeviseController.php`, `app/Legacy/{admin__choix_devise,admin__soldes,admin_retrait,admin_payment_history,admin_api_admin_retraits_create,admin_api_admin_retraits_verify}.php` et les pages qui montrent un prix, `public/js/{ph-devise,ph-retrait,ph-soldes,ph-commande,ph-conseil}.js`, `public/css/{ph-devise,ph-soldes}.css`, `routes/{web,console}.php`, tests (`devises_d103.php` ; `run.php` n'est plus coupé par une limite de 240 s posée par le code testé).
- **Décisions** : D-103 créée.
- **Tests lancés** : ensemble PHP d'un seul tenant : 3380 réussis, 1 échec (un test cherchait l'ancien nom du champ affiché) ; test aligné puis groupes concernés relancés, tous verts ; ensemble JavaScript : 23 fichiers réussis. Site local, ordinateur et 375 points : carte Moneroo à 4,88 €, retour en francs CFA à 3 200 FCFA exactement, « La moitié » et « Tout » annoncent la somme exacte, historique en euros avec la somme payée à côté.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE, ce journal.
- **Reste à faire / points d'attention** : activer les retraits Bénin chez PawaPay, ouvrir les retraits et reconnecter KKiaPay ; aucun vrai retrait n'a été essayé.

---
## 27/12/2026 — Accueil sur téléphone : cartes sous les boutons et au doigt ; contrôle de sécurité

- **Demande** : sur téléphone, les cartes juste après les deux boutons, et un défilement au doigt de gauche à droite ; vérifier Google, Facebook, Cloudflare, les paiements et les redirections, avec des essais de piratage.
- **Changements** : le vide entre les boutons et les cartes est supprimé ; glissement au doigt dans les deux sens. Contrôle de sécurité : aucune faille trouvée, aucun code modifié pour cela.
- **Fichiers** : `public/js/accueil-anim.js`, `public/css/accueil-maquette.css`, `tests/cv-studio/js/accueil-anim.test.cjs`.
- **Décisions** : D-102 créée.
- **Tests lancés** : test de l'accueil : 18 réussis ; ensemble JavaScript : 23 fichiers réussis ; ensemble PHP : 3324 réussis, 0 échoué. Site local à 375 points : cartes sous les boutons, glissement dans les deux sens en haut de page et scène fixée, aucun débordement. Essais d'attaque sur le site local : retours Google et Facebook falsifiés, état d'une autre session, rejeu ; redirections vers un autre site ; webhook sans signature, faux, signé avec un secret vide, trop gros ; prix falsifié, plan inexistant, faux retour de paiement ; pages d'administration et documents d'une autre personne depuis un compte simple. Tous refusés.
- **Documentation mise à jour** : DECISIONS, ce journal.
- **Reste à faire / points d'attention** : une connexion Google complète et un vrai paiement n'ont pas été essayés (clés secrètes à poser par le propriétaire).

---
## 27/12/2026 — Vrais soldes de chaque passerelle dans l'administration

- **Demande** : voir le solde réel de chaque passerelle, en temps réel, sans falsification, avec une interface propre (logos, téléphone et ordinateur).
- **Changements** : page Retrait, une carte par passerelle. PawaPay et FedaPay sont lus directement chez eux ; KKiaPay, PayDunya et Moneroo renvoient vers leur site. Clés chiffrées, enregistrées par le super administrateur. L'ancien solde s'appelle maintenant « Calculé par le site ».
- **Fichiers** : `app/Services/Payment/SoldesPasserelles.php`, `app/Legacy/{admin__soldes,admin_api_admin_soldes_lire,admin_api_admin_soldes_cle,admin_retrait}.php`, `routes/admin_legacy.php`, `public/css/ph-soldes.css`, `public/js/ph-soldes.js`, `public/img/passerelles/*.png` (icônes des sites officiels), `tests/cv-studio/soldes_d101.php`, `tests/cv-studio/js/soldes.test.cjs`, `tests/cv-studio/run.php`.
- **Décisions** : D-101 créée.
- **Tests lancés** : groupe D-101 : 42 réussis ; ensemble PHP : 3324 réussis, 0 échoué ; ensemble JavaScript : 23 fichiers réussis. Site local : ordinateur et 375 points, thèmes clair et sombre (montants d'exemple) ; fausse clé refusée par les vraies adresses PawaPay et FedaPay (401), rien d'enregistré ; accès refusé sans le droit « retrait » (403) ; avec ce droit mais sans être super administrateur : soldes visibles, clés refusées (403) ; sans jeton de formulaire : 419.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE, ETAT_ACTUEL, ce journal.
- **Reste à faire / points d'attention** : jamais essayé avec une vraie clé ; le format exact des réponses est celui des documentations et du code officiel FedaPay. Retraits directs par passerelle à préparer. Mise en ligne à faire.

---
## 27/12/2026 — Case « Je ne suis pas un robot » (Cloudflare)

- **Demande** : ajouter la case Cloudflare vue sur un autre site. Exception à la règle « aucun script extérieur » acceptée par le propriétaire.
- **Changements** : case Cloudflare Turnstile sur la connexion, l'inscription et le mot de passe oublié, vérifiée par le serveur. Inactive tant que les deux clés manquent. Fiche « Cloudflare Turnstile » dans Services extérieurs, mention dans la page Confidentialité.
- **Fichiers** : `app/Support/VerificationRobot.php`, `app/Http/Middleware/AntiRobot.php`, `app/Http/Middleware/SecurityHeaders.php`, `app/Support/Ui/ServicesExterieurs.php`, `app/Legacy/pub_confidentialite.php`, `bootstrap/app.php`, `routes/web.php`, `config/portfoliohub.php`, `.env.example`, `resources/views/auth/{login,register,forgot}.php`, `tests/cv-studio/robot_d100.php`, `tests/cv-studio/run.php`.
- **Décisions** : D-100 créée, D-067 précisée.
- **Tests lancés** : groupe D-100 : 26 réussis ; ensemble PHP : 3282 réussis, 0 échoué ; ensemble JavaScript : 22 fichiers réussis. Essai réel sur le site local avec les clés d'essai de Cloudflare : connexion refusée sans la case, acceptée avec ; affichage vérifié sur ordinateur (connexion) et à 375 points (inscription, mot de passe oublié) ; envoi trop rapide retenu.
- **Documentation mise à jour** : DECISIONS, DEPLOIEMENT, ce journal.
- **Reste à faire / points d'attention** : créer le widget Cloudflare et poser les deux clés sur le serveur.

---
## 27/12/2026 — Connexion Google et Facebook : contrôle de sécurité, vol de compte fermé

- **Demande** : tout configurer côté Facebook et Google, sans faille ; sécuriser les redirections ; essayer le piratage et le détournement.
- **Faille trouvée et corrigée** : un compte relié à Google pouvait prendre l'e-mail (non confirmé) d'une autre personne. Quand celle-ci récupérait le compte par « Mot de passe oublié », le lien Facebook d'avant était coupé, mais pas le lien Google : le premier Google ouvrait encore le compte. Les deux liens sont maintenant coupés quand l'adresse n'avait jamais été confirmée ; ils sont gardés si elle l'était.
- **Essais sur le site local, tous refusés** : retour falsifié (jeton d'état faux, absent, en tableau), envoi sans jeton de formulaire, fournisseur inconnu, en-tête `X-Forwarded-Host` falsifié, connexion réelle avec `?next=` vers un autre site ou vers l'administration.
- **Observé** : un en-tête `Host` inventé est repris dans l'adresse de retour envoyée à Google et Facebook (site local). Sans effet attendu : ces services refusent toute adresse de retour non déclarée. Non essayé en production.
- **Application Facebook (hors code)** : l'ancienne application déjà publiée est devenue « JobEspace » (nom, logo, domaine, pages légales, catégorie). Adresses de retour : ancien domaine et `jobespace.com`. « Clé requise » activée ; mode strict des adresses de retour actif. Le site garde la même clé. L'application neuve créée le même jour ne sert pas.
- **Fichiers** : `app/Http/Controllers/Auth/PasswordResetController.php`, `tests/cv-studio/oauth.php`.
- **Décisions** : aucune.
- **Tests lancés** : l'essai de vol de compte échouait avant la correction. Après : `php tests/cv-studio/run.php Google` : 49 réussis, 0 échoué ; ensemble PHP : 3256 réussis, 0 échoué ; ensemble JavaScript : 22 fichiers réussis.
- **Documentation mise à jour** : ce journal.
- **Mise en ligne** : la photo Google et le carnet « Services extérieurs » (demandes n° 83 et 84) ont été déposés en production ce jour.
- **Reste à faire / points d'attention** : code secret Google et secret de confirmation Moneroo à enregistrer sur le serveur ; connexion complète à essayer sur `jobespace.com` ; deux formulaires Meta à remplir avant le 16/02/2027.

---
## 27/12/2026 — Carnet des services extérieurs dans l'administration

- **Demande** : tout noter dans l'administration (Google, Facebook, paiements, domaine…) pour ne pas se perdre ; recréer l'application Facebook.
- **Changements** : nouvel onglet « Services extérieurs » dans Administration › Paramètres. Dix services, chacun avec son compte, son adresse de gestion, sa date de renouvellement, ses notes et l'état de sa clé. Les textes qui ressemblent à une clé ou à un mot de passe sont refusés.
- **Application Facebook (hors code)** : application « JobEspace » créée avec le logo, les deux domaines, les adresses de retour, les liens légaux et l'autorisation e-mail. Pas encore publiée : Meta demande une confirmation d'identité pour la relier à l'entreprise vérifiée. L'ancienne application sert toujours.
- **Fichiers** : `app/Support/Ui/ServicesExterieurs.php`, `app/Legacy/admin__services.php`, `app/Legacy/admin_settings.php`, `tests/cv-studio/services_d099.php`, `tests/cv-studio/run.php`.
- **Décisions** : D-099 créée.
- **Test corrigé** : « envoi répété » échouait après cinq lancements dans la même journée sur le poste (compteur du jour conservé) ; il est remis à zéro avant l'essai.
- **Tests lancés** : ensemble PHP : 3253 réussis, 0 échoué ; ensemble JavaScript : 22 fichiers réussis ; groupe D-099 : 17 réussis. Essayé sur le site local, ordinateur et téléphone (375 points) : enregistrement sans rechargement, refus d'une clé.
- **Documentation mise à jour** : DECISIONS, ce journal.
- **Reste à faire / points d'attention** : pas encore déposé en production ; fiches à remplir une fois en ligne.

---
## 27/12/2026 — Photo Google aussi pour les comptes déjà inscrits

- **Demande** : récupérer la photo du compte Google ; recréer l'application Google au nom de JobEspace.
- **Changements** : la photo était déjà reprise à la création d'un compte. Une personne déjà inscrite qui accepte de relier son compte Google la reçoit maintenant aussi, seulement si elle n'a pas de photo. Une photo choisie n'est jamais remplacée ; une photo retirée n'est jamais remise à la connexion.
- **Application Google (hors code)** : projet « JobEspace » créé, ouvert à tous ; domaine `jobespace.com` prouvé par une ligne TXT (à ne pas supprimer) ; nom et logo validés par Google.
- **Fichiers** : `app/Http/Controllers/Auth/OAuthController.php`, `tests/cv-studio/oauth.php`.
- **Décisions** : D-070 précisée.
- **Tests lancés** : `php tests/cv-studio/run.php Google` : 46 réussis, 0 échoué (réponses de Google simulées).
- **Documentation mise à jour** : DECISIONS, ce journal.
- **Reste à faire / points d'attention** : nouvelle clé à enregistrer sur le serveur, puis vraie connexion Google à essayer ; amélioration pas encore déposée en production.

---
## 27/12/2026 — Mise en ligne de la version v1.23.0

- **Demande** : mettre en ligne toutes les corrections, à côté de l'ancien site, puis basculer.
- **Changements** : nouveau site installé dans `~/portfoliohub`, racine alwaysdata passée de `www/public/` à `portfoliohub/public/`. Fichiers récents des utilisateurs recopiés sans écraser. Même `.env` que l'ancien site.
- **Base de production** : 15 migrations appliquées au premier chargement, après simulation (`migrate --pretend`), accord du propriétaire et sauvegarde du jour.
- **Tests lancés** : zip démarré sur la base de test ; en ligne, accueil, pages publiques et cinq portfolios ouverts, 98 fichiers sur 104 chargés, fichiers privés refusés, tableau de bord ouvert avec un compte réel.
- **Reste à faire / points d'attention** : six images du portfolio 26 sont introuvables dans tous les dossiers du serveur (perdues avant cette mise en ligne). Offre gratuite : limite de processeur atteinte plusieurs fois en 30 jours. Paiement réel et envoi d'e-mails non essayés.
- **Après la bascule** : anciens dossiers `~/www` et `~/uploads_sauvegarde` supprimés avec l'accord du propriétaire, après avoir refait les contrôles sans eux. Tâche planifiée créée sur alwaysdata, chaque minute : `php /home/porfoliohub/portfoliohub/artisan schedule:run` ; premiers passages terminés sans erreur.
- **Retour en arrière** : redéployer l'étiquette précédente. L'export de la base du 27/12/2026 à 9 h 10 est gardé par le propriétaire.

---
## 27/12/2026 — Fenêtre du plan conseillé : continuer se voit tout de suite sur téléphone

- **Demande** : sur téléphone, la personne qui veut payer le plus petit prix doit voir tout de suite « ignorer et continuer ».
- **Changements** : fenêtre posée en bas de l'écran sur téléphone, les deux boutons toujours visibles, bouton « Ignorer et continuer à … XOF » bien encadré. Toucher la case de son propre prix lance aussi le paiement à ce prix.
- **Fichiers** : `public/js/ph-conseil.js`, `public/css/ph-conseil.css`, `app/Services/Billing/ConseilAbonnement.php`, `app/Legacy/admin_subscriptions_index.php`, tests de la fenêtre.
- **Décisions** : D-098 précisée.
- **Tests lancés** : `php tests/cv-studio/run.php D-098` : 20 réussis ; `node tools/dev/js-tests.mjs conseil` : 12 réussis. Dix tailles d'écran mesurées sur le site local, de 280 × 653 à 1366 × 650 : les deux boutons visibles sans défiler sur toutes.
- **Documentation mise à jour** : DECISIONS, ce journal.
- **Aussi** : le contrôle « ph-react.js recompilé » échouait parfois sur GitHub (dates de fichiers à une seconde près) ; une minute de tolérance.
- **Reste à faire / points d'attention** : paiement réel chez Moneroo non essayé.

---
## 27/12/2026 — Plan conseillé avant de payer à l'unité

- **Demande** : quand une personne sans abonnement veut payer un CV ou un portfolio, lui conseiller un plan avec ses avantages ; elle accepte, ou ignore et continue.
- **Changements** : fiche D-098. Corrigé en passant (P-37) : un CV dont le modèle avait changé après paiement ne pouvait plus être payé.
- **Fichiers** : créés : `app/Services/Billing/ConseilAbonnement.php`, `public/js/ph-conseil.js`, `public/css/ph-conseil.css`, `database/migrations/2026_12_28_000001_conseils_abonnement.php`, `tests/cv-studio/conseil_d098.php`, `tests/cv-studio/js/conseil.test.cjs`. Modifiés : `PaymentPagesController.php`, `routes/web.php`, `payer.php`, `payer-cv.php`, `paiement.php`, `admin_subscriptions_index.php`, suppression de compte (utilisateur et administrateur), `tests/cv-studio/run.php`.
- **Décisions** : D-098.
- **Tests lancés** : `php tests/cv-studio/run.php` : 3 232 réussis, 0 échec ; `node tools/dev/js-tests.mjs` : 22 fichiers réussis, 0 en échec. Sur le site local : fenêtre mesurée sur neuf tailles, de 280 × 653 à 1920 × 1080, téléphone à l’horizontale et tablette compris, clair et sombre ; croix, ignorer, accepter, publication après un abonnement simulé.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE (§ 13 quinquies), ETAT_ACTUEL (P-37), ce journal.
- **Reste à faire / points d'attention** : paiement réel chez Moneroo non essayé.

---
## 27/12/2026 — Revue complète de nuit

- **Demande** : revoir tout le site (téléphone, statistiques, traductions, référencement, extraction, abonnements, reçus, e-mails, connexion), l'attaquer route par route, corriger les failles trouvées, améliorer les offres, retirer les fichiers inutiles.
- **Changements** : fiches D-096 et D-097. Failles corrigées : dépassement du solde par des retraits simultanés ; limites d'un plan contournables par des demandes simultanées ; script exécutable sur la page publique d'un CV et au clic dans le modèle de portfolio Dorée ; image contenant du code ou géante ; adresse de visiteur falsifiable ; jours payés perdus au renouvellement ; alertes que personne ne recevait. Un abonné Premium ne lit plus « Passer au Premium » ; une seule fenêtre d'invitation à la fois. Première ouverture d'un site déposé : une page d'attente (`resources/demarrage.html`) répond aussitôt, car un hébergeur peut couper une page muette après 40 s.
- **Fichiers** : créés : `app/Services/{Courriel,ControleCourriel,Diffusion,Relances}.php`, `app/Services/Commande/{Garde,Installations,Relais}.php`, `app/Services/Ai/{Places,Traducteur}.php`, `app/Services/Payment/Recu.php`, `app/Services/Portfolio/Statistiques.php`, `app/Services/Seo/`, `app/Support/Seo/`, `app/Support/{ImageSure,Documents/PagePdf}.php`, `app/Http/Middleware/{UneALaFois,Referencer}.php`, migrations `2026_12_27_000006` et `000007`, tests `*_d096.php` et `referencement_d097.php`. Supprimés, car remplacés : `app/Legacy/{stats,stats_ajax,stats_chart_data,cron_cv_relance,cron_portfolio_relance}.php`, `public/js/{ph-stats-live,ph-stats-ui}.js`, `public/js/lib/chart-4.4.9.umd.js`, `public/robots.txt`, trois anciennes vues d'e-mail.
- **Décisions** : D-096, D-097.
- **Tests lancés** : `php tests/cv-studio/run.php` : 3 208 réussis, 0 échec, puis le groupe « Première ouverture » ajouté ensuite (3 réussis) ; `node tools/dev/js-tests.mjs` : 21 fichiers réussis, 0 en échec. Attaques sur le site local seulement : accès aux documents d'autrui (2 430 demandes), injections, codes devinés en rafale, fichiers piégés, en-têtes falsifiés. Vraies recherches d'offres dans douze cas et huit pays.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE (§ 11, 13 quater), ETAT_ACTUEL (P-33 à P-36), DEPLOIEMENT (§ 4, 5), SECURITY, ce journal.
- **Reste à faire / points d'attention** : non essayés en réel : Moneroo, Google, Facebook, envoi d'e-mails, notifications et installation sur un vrai téléphone.

---
## 27/12/2026 — Première ouverture : plus de temps dès la première ligne

- **Demande** : zip complet qui marche dès la mise en ligne.
- **Changements** : sur un site déballé à neuf, PHP s'arrêtait à 30 s avant d'atteindre la vérification de la base (erreur 500). `public/index.php` demande 300 s tant que `storage/framework/demarre` n'existe pas ; ce fichier est créé au premier démarrage réussi.
- **Fichiers** : `public/index.php`, `storage/framework/.gitignore`, `tests/cv-studio/centre_d095.php`.
- **Décisions** : aucune.
- **Tests lancés** : `php tests/cv-studio/run.php D-095` : 0 échec ; zip déballé à neuf, servi par Apache sur une copie de la base d'avant : « Mise à jour en cours » en 28 s, puis 200 en 0,3 à 2,4 s ; cinq mises à jour de la base appliquées.
- **Documentation mise à jour** : ce journal.
- **Reste à faire / points d'attention** : aucun.

---
## 27/12/2026 — Centre de commandement, retraits, direct partout, PDF lisibles, offres mieux classées

- **Demande** : bouton « Mes outils » puissant pour l'administrateur ; page API exacte et en direct ; retrait simple avec numéros enregistrés ; aperçu des modèles sur téléphone et ordinateur ; PDF identiques à l'aperçu et lisibles par les logiciels de tri ; chat, connexion et site plus rapides ; offres d'emploi, limites des formules et falsifications retestées.
- **Changements** : voir la fiche D-095. Aussi : description d'un élément de portfolio remplacée par son titre (P-31), corrigée ; noms longs qui débordaient sur téléphone dans trois modèles.
- **Fichiers** : `app/Services/Commande/`, `app/Support/{Chat,Paiement}/`, `app/Services/Payment/NumerosRetrait.php`, `app/Legacy/admin_{commande,retrait,support,diffusion,templates_index}.php`, `app/Services/Jobs/JobSearchEngine.php`, `app/Services/Opportunites/{Clients/SerpApiClient,Budget/ComptesCles}.php`, `app/Support/Documents/DessinPdf.php`, `public/js/{ph-commande,ph-retrait,ph-pdf}.js`, `public/img/modeles/`, modèles de CV et de portfolio, migrations `2026_12_27_000002` à `000005`, `tests/cv-studio/centre_d095.php`, `tests/cv-studio/js/retrait.test.cjs`.
- **Décisions** : D-095.
- **Tests lancés** : `php tests/cv-studio/run.php` : 2 783 réussis, 0 échec ; `node tools/dev/js-tests.mjs` : 22 fichiers réussis, 0 en échec. Sur le site local : 9 modèles de CV et 16 de lettres téléchargés et relus ; retrait complet avec un faux service de paiement ; attaques avec un compte gratuit (documents d'un autre, modèle payant forcé, rôle, paiement, limites en rafale) toutes refusées ; vraies recherches d'offres dans douze pays.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE (§ 13 ter), ETAT_ACTUEL (P-31, P-32), `tools/dev/README.md`, ce journal.
- **Reste à faire / points d'attention** : non essayés en réel : Moneroo, Google, Facebook, e-mails, notifications et installation sur un vrai téléphone. Bourses peu nombreuses hors du Bénin. Tâche planifiée à ajouter chez l'hébergeur (P-32).

---
## 27/12/2026 — Première ouverture d'un site tout juste déposé

- **Demande** : zip complet qui marche dès la mise en ligne.
- **Changements** : la première page d'un site déballé à neuf dépassait 30 s (lecture à froid des fichiers) et finissait en erreur 500 ; la vérification de la base, faite une fois de temps en temps, porte maintenant la limite à 180 s. La mise à jour de la base est découpée (10 s par visite, arrêt entre deux migrations) et la page « Mise à jour en cours » se recharge seule, pour ne jamais dépasser la limite du serveur web (40 s dans l'essai Apache).
- **Fichiers** : `app/Services/DatabaseHealer.php`, `tests/cv-studio/application.php`.
- **Décisions** : aucune.
- **Tests lancés** : `php tests/cv-studio/run.php` : 2 735 réussis, 0 échec ; JavaScript : 21 fichiers réussis ; zip déballé dans un dossier neuf, servi par Apache sur une copie de la base d'avant les mises à jour : « Mise à jour en cours » en 5,8 s, puis accueil en 0,7 s, 71 migrations passées, 19 portfolios intacts.
- **Documentation mise à jour** : ce journal.
- **Reste à faire / points d'attention** : la première page reste lente ; attendre qu'elle s'affiche, sans recharger.

---
## 27/12/2026 — Annonces intelligentes, import de documents, aperçu cliquable, annonce de maintenance

- **Demande** : formulaire des recruteurs et de l'administrateur « très intelligent » ; import de documents sans échec, avec le choix remplacer / ajouter / ne pas toucher ; IA la plus rapide et la moins chère ; essayer tous les modèles, tous les réglages et tous les clics dans l'aperçu sur ordinateur, tablette et téléphone, pour les trois formulaires ; administration utilisable au doigt.
- **Changements** : fiches D-089 à D-094. Aussi : initiale d'un nom accentué (« Élise ») illisible dans 20 pages et capable de vider une réponse, corrigée ; « OUéDRAOGO » dans les portfolios Mack, Dorée, Nova et Side ; mots très longs qui débordaient ; couleurs illisibles corrigées dans les trois éditeurs ; bouton « Modifier » de l'aperçu du CV sur téléphone (26 px, parfois caché ou hors écran) remplacé par un grand bouton fixe ; pied de page de Mack et menu de Side qui débordaient ; page affichée même si l'annonce ne peut pas être lue ; dépôt d'offre envoyé deux fois : le même lien privé est redonné au lieu d'une page vide ; boutons de l'administration à 40 px au doigt ; fenêtre « On cherche pour vous » recentrée ; « — » seul du modèle Gray retiré.
- **Fichiers** : `app/Services/Opportunites/Relation/AnalyseAnnonce.php`, `app/Services/Ai/LimiteIa.php`, `app/Support/Documents/`, `app/Support/Cv/CvTexteBrut.php`, `app/Http/Middleware/LimiteParAction.php`, `public/js/{ph-annonce,ph-lire-photo,ph-remplir,ph-avis,portfolio-apercu-clic}.js`, `public/js/ocr/` (nouveaux) ; migration `2026_12_27_000001_offres_administrateur_rangees.php` ; liste complète dans la demande de fusion.
- **Décisions** : D-089 à D-094.
- **Tests lancés** : `php tests/cv-studio/run.php` : 2 733 réussis, 0 échec ; `node tools/dev/js-tests.mjs` : 21 fichiers réussis, 0 en échec. Au navigateur sur le site local : chaque texte cliqué dans l'aperçu (9 CV, 13 lettres, 9 portfolios, ordinateur, tablette, téléphone) ; chaque réglage de chaque modèle (environ 149 par CV, 49 par lettre, 38 par portfolio) ; page des recruteurs (arnaque, formulaire vide, code injecté refusés, envoi répété).
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE, CV_STUDIO, LETTRES, ETAT_ACTUEL, ce journal.
- **Reste à faire / points d'attention** : une migration au premier chargement. Non essayés en réel : photo prise avec un vrai téléphone, écriture manuscrite, IA payante, notifications, Moneroo, Google, Facebook. Le compte d'IA gratuit s'arrête à 50 demandes par jour.

---
## 26/12/2026 — Vitesse, synchronisation, offres dans tous les pays, zip complet

- **Demande** : site rapide partout, modifications visibles sans rechargement, visites guidées par page, moteur d'offres efficace dans tous les pays et sur tous les réseaux, offres choisies selon les CV et les recherches, notifications pour les abonnés, puis un premier zip complet à mettre en ligne.
- **Changements** : voir les fiches D-081 à D-088.
- **Fichiers** : `app/Services/Opportunites/` (dont `Pipeline/LectureReseaux.php`, `Noyau/Traduction.php`, `Chercheurs/SitesWeb/Taf4all.php`, `Chercheurs/SitesWeb/OffresMonde.php`, nouveaux), `app/Services/Jobs/JobSearchEngine.php`, `app/Services/PushService.php`, `app/Support/StructureEnMemoire.php`, `app/Support/Ui/NotifPrefs.php`, `public/js/ph-visite.js`, `public/js/ph-cloche.js`, `public/sw.js`, migrations `2026_12_26_000005` à `000008`, tests `opportunites_apprentissage.php`, `opportunites_monde.php`, `vitesse_visites.php`, `visite.test.cjs`, `application.test.cjs`.
- **Décisions** : D-081 à D-088.
- **Tests lancés** : `php tests/cv-studio/run.php` : 2637 réussis, 0 échec (puis groupes « Vitesse » et « Détecteur » relancés après la correction de la première ouverture : 331 réussis, 0 échec) ; `node tools/dev/js-tests.mjs` : 17 fichiers réussis sur 17. Vraies recherches sur la base locale dans plus de 35 pays.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE (§ 11), ETAT_ACTUEL (P-22), ce journal.
- **Reste à faire / points d'attention** : `connexion1.png`, retirée lors de l'intervention précédente, est remise. Offres faibles constatées : Japon, stages en Inde ; publications Facebook souvent sans employeur ni lieu écrits. Notifications, Moneroo, Google, Facebook, e-mails et IA non essayés en conditions réelles. À faire : formulaire des recruteurs et saisie de l'administrateur, essais poussés des CV, lettres, portfolios, imports et adaptation à une offre, page Statistiques, administration sur téléphone.

---
## 26/12/2026 — Audit complet : sécurité, paiements, PDF à vrai texte, brouillons privés, mode sombre, maintenance

- **Demande** : contrôler tout le site avant l'ouverture (sécurité, paiements, formulaires sans navigateur, boutons, mode sombre, ancien affichage), PDF à vrai texte téléchargé directement, filigrane « BROUILLON », brouillon privé hors formule, aperçus immédiats, une seule police, page de maintenance aux couleurs du site.
- **Changements** : voir les fiches D-067 à D-080. Aussi : bibliothèques PHP mises à jour ; administration des offres d'emploi deux fois plus légère ; profil de recherche d'emploi de nouveau lu ; fenêtre « Portfolio enregistré » qui débordait ; barre « Activer les notifications » retirée des éditeurs, où elle couvrait les outils ; confirmation avant de bloquer un compte ; icônes animées extérieures du modèle Nova remplacées par des dessins hébergés.
- **Fichiers supprimés** : `cv-section-move.js`, `user_cv_print.php`, `admin_api_admin_transactions_update_status.php`, `user_portfolio_preview.php`, `paiement-confirm.blade.php`, `letter-thumb.css`, `ph-offres.css`, `connexion1.png`, neuf modèles Eloquent jamais utilisés. Liste complète des fichiers dans la demande de fusion.
- **Décisions** : D-067 à D-080 ; D-023 remplacée pour le téléchargement.
- **Tests lancés** : `php tests/cv-studio/run.php` : 2528 réussis, 0 échec ; `node tools/dev/js-tests.mjs` : 16 fichiers réussis sur 16 ; `composer audit` : aucune faille connue. Site local : données fausses envoyées sans navigateur à toutes les adresses, en visiteur, utilisateur et administrateur : aucune erreur interne ; déplacement des rubriques sur les 9 modèles de CV ; contraste contrôlé en sombre.
- **Documentation mise à jour** : DECISIONS, ARCHITECTURE, ETAT_ACTUEL (P-22, P-27, P-28, P-29), CV_STUDIO, LETTRES, SECURITY, ce journal.
- **Reste à faire / points d'attention** : `vendor/` à remplacer sur le serveur ; trois migrations au premier chargement ; ne jamais changer `APP_KEY` ; supprimer du serveur `public/verif-7f3k9q.php` et `public/js/cv-section-move.js`. Non essayé en réel : paiement Moneroo, connexion Google / Facebook, installation sur téléphone. `npm audit` : une alerte modérée sur esbuild, outil de compilation du poste, jamais livré.

---
## 26/12/2026 — Portfolio : cinq modèles refaits, personnalisation, formulaire ; logo, réseaux et accueil sur téléphone

- **Demande** : barre de personnalisation sous l'aperçu du portfolio comme pour le CV ; modèles Marron, Clair, Lima, Ras et Solo « ultra premium » et différents l'un de l'autre ; formulaire travaillé comme celui du CV ; logo et réseaux réglables par l'administration, section « Suivez-nous » en bas de l'accueil ; paramètres en onglets ; accueil sur téléphone sans noir, cartes qui glissent vers la gauche.
- **Fait (D-065)** : barre de réglages avec aperçu en direct, enregistrement automatique, Annuler / Rétablir ; cinq modèles refaits, chacun avec sa mise en scène au défilement ; formulaire en sections repliables, aides sous les champs, bouton IA sur la ligne de mise en forme.
- **Fait (D-066)** : formulaire « Logo et réseaux », icônes au pied de page, section « Suivez-nous », logo repris partout, cinq onglets de paramètres, accueil sur téléphone.
- **Aussi** : les cinq modèles s'affichent sans attendre Google Fonts (constaté : page blanche quand Google ne répond pas) ; la démonstration de l'accueil ne reste plus bloquée dans ce cas ; images portfolio de l'accueil refaites avec les nouveaux modèles.
- **Fichiers** : `config/portfolio_design.php`, `app/Support/Portfolio/PortfolioDesign.php`, `app/Support/Ui/Plateforme.php`, `app/Legacy/admin__identite.php`, `resources/views/portfolio/`, `resources/views/accueil/suivez.php`, `public/js/portfolio-*.js`, `public/css/portfolio-editor-*.css`, `public/js/lib/matter-0.20.0.min.js`, migration `2026_12_26_000001_portfolios_design_config.php` ; liste complète dans la demande de fusion.
- **Décisions** : D-065, D-066 (modifie D-064).
- **Tests lancés** : `.\tools\dev\tests.ps1 -Js` : 15 fichiers réussis sur 15. `-Php` : 2403 réussis, 1 échec (test de vitesse « moins de 500 ms », machine occupée par d'autres programmes) ; son groupe relancé seul : 60 réussis, 0 échec. Chrome sans fenêtre sur le site local en 1366 et 390 px : modèles, éditeur, accueil, administration, paramètres, sans débordement.
- **Documentation mise à jour** : DECISIONS (D-065, D-066), ARCHITECTURE (§ 9.4, § 9.5 bis), ETAT_ACTUEL, ce journal.
- **Reste à faire / points d'attention** : au déploiement, les portfolios en ligne qui utilisent l'un des cinq modèles changent d'apparence (contenu inchangé) ; la migration ajoute une colonne à `portfolios` au premier chargement ; logo et réseaux à renseigner dans Administration › Paramètres. Non essayé sur un vrai téléphone.

---
## 26/12/2026 — Accueil : cartes animées au défilement, écrans plus grands, suivi de l'installation

- **Demande** : garder l'éventail des trois cartes du haut de page mais leur donner la présentation de la liste « Mes CV » (« Grille ») ; sur ordinateur, reprendre le mouvement montré en vidéo (téléphones qui se fixent, s'inclinent et partent vers le haut) et les animations des sections, aux couleurs du site ; une animation à l'ouverture ; soigner téléphone et tablette ; trois avis convaincants ; écrans animés plus grands sur ordinateur ; montrer à l'utilisateur où en est l'installation de l'application.
- **Fait (D-064)** :
  - cartes : feuille A4, bouton ⋮, nom, état, date ; images = vrais rendus des modèles du site (`public/img/accueil/`, 9 images) ;
  - ouverture : cartes empilées au centre puis éventail ; ordinateur (à partir de 1081 px) : cartes fixées au centre, documents qui changent en fondu, inclinaison, départ vers le haut ; tablette : éventail simple ; téléphone : les cartes s'empilent en défilant ;
  - grands titres écrits lettre par lettre de droite à gauche, entrée des écrans, des offres et des avis ;
  - sections Offres, CV, Portfolio, Lettre : écran animé agrandi (cadre de 969 px de large à 1366, 1218 px à 1920) et posé sur un cadre bleu du site, le même pour les quatre sections (le fond noir de la section CV est retiré) pour ressortir du fond clair ; une bande de mots défilante, essayée avant les tarifs, a été retirée à la demande du propriétaire ;
  - avis : trois des cinq avis déjà présents, textes inchangés, présentés comme sur les sites marchands (personne, étoiles, titre, texte entre guillemets) ; le propriétaire confirme que ces trois personnes sont de vrais utilisateurs et ont donné 5/5 chacune ; sans note renseignée (`note`), les étoiles ne s'affichent pas ;
  - installation : fenêtre de suivi en trois étapes. Le navigateur ne donne aucun pourcentage : seulement « accepté » puis « installé ». L'application n'est retenue comme installée qu'à ce second signal (avant : dès l'accord).
- **Fichiers** : `resources/views/accueil/demos.php`, `app/Legacy/pub_accueil.php`, `public/css/accueil-maquette.css`, `public/js/accueil-anim.js` (nouveau), `public/js/ph-installer.js`, `public/img/accueil/*` (nouveaux), `tests/cv-studio/js/accueil-anim.test.cjs` (nouveau).
- **Décisions** : D-064.
- **Tests lancés** : suite complète `.\tools\dev\tests.ps1` : PHP 2366 / 0, JS 14/14 ; nouveau fichier `accueil-anim.test.cjs` 12/0. Chrome sans fenêtre sur le site local : 1366, 1920, 1024, 820 et 375 px, sans erreur JavaScript ; sans débordement là où il a été mesuré (1366, 1920, 1024, 375).
- **Documentation mise à jour** : DECISIONS (D-064), ARCHITECTURE (§ 9.4, § 9.5), ce journal.
- **Reste à faire / points d'attention** : suivi de l'installation à essayer sur un vrai téléphone en ligne (HTTPS). Images des cartes à refaire si l'un de ces neuf modèles change d'aspect.

---
## 26/12/2026 — Corrections du 21 au 25/12/2026 (maquette v63, écrites par le propriétaire)

- **Demande** : publier sur GitHub toutes les corrections faites par le propriétaire (`saas_maquette_v63.zip`) et mettre le dépôt à jour, sans rien oublier.
- **Fait** : comparaison fichier par fichier avec `main` (165 fichiers modifiés, une soixantaine de nouveaux), copie sur la branche en fins de ligne LF. Détail de chaque correction, écrit par le propriétaire : `docs/NOTES_V63.md`. En résumé :
  - recherche d'offres : limites d'appels par jour et par mois selon l'abonnement, ancien moteur payant fermé ;
  - CV : adapter le CV à une offre, tenir sur une page ; lettres : traduction, tous les modèles activables par l'administration ;
  - portfolio : mise en forme des textes, suggestions de l'IA, aperçu ;
  - notifications sur l'appareil (push), son, préférences ; notifications de paiement ;
  - paiement : fenêtre fermée = « Annulé » avec « Relancer », reçu PDF ;
  - connexion Google / Facebook : aucun rattachement à un compte administrateur ni à un e-mail non vérifié ;
  - bouton « Installer l'application » étendu, accueil refait, nombreuses corrections d'affichage sur téléphone.
- **Non repris du paquet, volontairement** : `.env`, fichiers des utilisateurs (`uploads/`, `public/uploads/`), `storage/`, `bootstrap/cache/` ; `public/verif-7f3k9q.php` (diagnostic public marqué « à supprimer après usage ») ; `public/uploads/connexion2.png` et `connexion3.png` (images tronquées, référencées nulle part). `resources/views/user/paiement-confirm.blade.php`, absent du paquet mais encore appelé par `PaymentPagesController`, est conservé.
- **Ajusté** : 11 attributs `on…=` sans effet retirés de `resources/views/accueil/ecrans/cv.html` (écran de démonstration) ; tests adaptés au nouveau comportement, contrôles ajoutés (refus de rattachement Google / Facebook, ancien moteur sans appel payant), contrôles de collecte de l'ancien moteur retirés.
- **Fichiers** : voir la demande de fusion n° 69 ; tests `tests/cv-studio/{run,application,corrections_pro,cv_entete,lettres_modeles,oauth,opportunites,opportunites_pays,portfolio_formulaire,portfolios_liste,recherche_paliers}.php`, `tests/cv-studio/e2e/render_{cvlist,letterlist,letter_editor}.php`, `tests/cv-studio/js/{application,checkout,paiement}.test.cjs`.
- **Décisions** : D-063 (modifie D-059 et D-062).
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP 2366 / 0, JS 13/13 (le contrôle des traductions accepte le retard connu P-25). Site local : 77 pages et adresses en lecture sans erreur (comptes premium et administrateur), sauf `/api/push/cle` (P-26, propre au poste Windows) ; Chrome sans fenêtre : programme d'arrière-plan actif, 8 pages utilisateur sans erreur JavaScript, 7 d'entre elles sans débordement à 375 px.
- **Documentation mise à jour** : DECISIONS (D-063), ARCHITECTURE (§ 9.5, § 9.6), ETAT_ACTUEL, README, `NOTES_V63.md` (nouveau), ce journal.
- **Reste à faire / points d'attention** : pas essayé avec de vraies données : éditeurs ouverts sur un CV / une lettre / un portfolio existant, paiement réel, notification reçue sur un téléphone, connexion Google / Facebook réelle. Mise en production non faite : quatre migrations (`2026_12_23_000001` à `2026_12_25_000001`) s'appliqueront seules ; `2026_12_24_000001` supprime le réglage `lettre_templates_actifs`. Supprimer `verif-7f3k9q.php` du serveur s'il y est.

---
## 20/12/2026 — Application installable (PWA)

- **Demande** : proposer d'installer le site comme une application quand on le visite.
- **Fait (D-062)** :
  - description de l'application `GET /manifest.webmanifest` (nom de l'administration, ouverture en plein écran sur le tableau de bord, raccourcis Offres / CV / Lettres / Portfolios) ;
  - icônes dessinées à partir du logo (quatre carrés, blanc sur bleu `#1230d6`) : 192, 512, adaptable Android, iPhone, onglet (le site n'avait aucune icône d'onglet) ;
  - programme d'arrière-plan `public/sw.js` : aucune page ni donnée gardée (toujours le réseau), page « Pas de connexion » seulement hors ligne ;
  - bouton `public/js/ph-installer.js` : fenêtre d'installation du navigateur (Chrome, Edge, Android), marche à suivre sur iPhone, ✕ = plus proposé pendant 14 jours, rien une fois installée ni dans les cadres ; entrées « Installer l'application » dans le pied de page public, le menu du compte et le volet « Plus » ;
  - ajout automatique dans les pages par `InjectLiveScript`, jamais sur les portfolios / CV publics, aperçus, impressions, démonstrations ; pas de bouton flottant dans les éditeurs.
- **Fichiers** : `app/Http/Controllers/ApplicationController.php`, `app/Http/Middleware/InjectLiveScript.php`, `routes/web.php`, `public/sw.js`, `public/hors-ligne.html`, `public/js/ph-installer.js`, `public/img/app/*` (nouveaux), `app/Legacy/pub__liens_site.php`, `resources/views/user/partials/sidebar.php`, `config/ph_nav.php`, `tests/cv-studio/application.php`, `tests/cv-studio/js/application.test.cjs` (nouveaux), `tests/cv-studio/run.php`.
- **Décisions** : D-062.
- **Tests lancés** : `application.php` 42/0, `application.test.cjs` 19/0 ; Chrome sans fenêtre sur le site local : aucune erreur d'installabilité, programme d'arrière-plan actif, page hors ligne affichée sans réseau ; navigateur intégré : entrée du volet « Plus » → marche à suivre. Suite complète `.\\tools\\dev\\tests.ps1` : PHP 2365 / 1 (contrôle de durée du détecteur, 610 ms au lieu de < 500 ms, machine chargée ; groupe relancé seul : 60/0), JS 13/13.
- **Documentation mise à jour** : DECISIONS (D-062), ARCHITECTURE (§ 9.5), ETAT_ACTUEL, ce journal.
- **Reste à faire / points d'attention** : essai d'installation sur un vrai téléphone une fois en ligne (HTTPS obligatoire, le site local en http ne le permet pas sur téléphone).

---
## 20/12/2026 — Lettres : quatre nouveaux modèles ; connexion Google / Facebook selon la documentation officielle, avec confirmation

- **Demande** : ajouter 4 modèles de lettre de motivation en s'inspirant de cv.fr (travail soigné) ; revoir l'inscription Google / Facebook : l'écran de confirmation de Google n'apparaît jamais à l'inscription et la personne arrive directement au tableau de bord ; Facebook aussi a des problèmes ; lire les documentations officielles.
- **Lettres** :
  - cv.fr propose 12 modèles ; il en manquait 4 chez nous : **Vertical, Horizontal, Informel, Metro**. Mises en page inspirées de cv.fr, dessin et code propres au site, aucun fichier recopié (`resources/views/letter/templates/{vertical,horizontal,informel,metro}.php`).
  - Sélecteur : Chrono + ces 4 (`LetterTemplates::OFFERED`) ; les 8 anciens restent pour les lettres qui les utilisent.
  - Coquille commune : fiche « Informations personnelles » à libellés traduits dans les 6 langues (`$partInfos`, `$LBL`) ; adresse e-mail coupée avant « @ » seulement (avant : coupée au milieu d'un mot dans les colonnes étroites).
  - Le connecteur Canva n'est pas autorisé dans cette session (`/mcp` pour l'autoriser) : rien n'a été pris dans Canva.
- **Google / Facebook (D-061)** :
  - Facebook appelait la Graph API **v19.0, fermée le 21/05/2026** : la connexion Facebook ne pouvait plus fonctionner. Passage à `FACEBOOK_GRAPH_VERSION` (défaut v25.0, maintenue jusqu'au 29/07/2028), jeton vérifié par `/debug_token`, `appsecret_proof`, e-mail refusé → bouton « Autoriser Facebook à transmettre mon e-mail » (`auth_type=rerequest`).
  - Google : `nonce` + jeton d'identité vérifié (émetteur, destinataire, expiration, nonce), identifiant `sub` ; inscription : `prompt=select_account consent` (écran « Vous partagerez ces informations… » de Google à chaque inscription) ; connexion : choix du compte seulement.
  - Plus aucune création ni aucun rattachement silencieux : page `/auth/confirmer` (Créer mon compte avec accord aux conditions d'utilisation, ou Relier et me connecter, ou Annuler). L'offre choisie sur la page d'inscription est gardée (avant : perdue avec Google / Facebook). Pseudonyme unique comme l'inscription par e-mail (avant : risque de doublon). Personne déjà inscrite qui repasse par « S'inscrire » → connectée avec le message « vous aviez déjà un compte » (affiché sur le tableau de bord).
  - Messages d'erreur de la page de connexion désormais échappés.
- **Fichiers** : `app/Http/Controllers/Auth/OAuthController.php`, `resources/views/auth/oauth-confirm.php` (nouveau), `resources/views/auth/{login,register}.php`, `resources/views/user/dashboard.php`, `routes/web.php`, `config/portfoliohub.php`, `app/Support/Letter/LetterTemplates.php`, `resources/views/letter/page.php`, `resources/views/letter/templates/{vertical,horizontal,informel,metro}.php` (nouveaux), `tests/cv-studio/{oauth,lettres_modeles}.php` (nouveaux), `tests/cv-studio/run.php`.
- **Décisions** : D-061.
- **Tests lancés** : `run.php` complet → 2322 réussis / 1 échoué (ancien contrôle « un seul modèle proposé », mis à jour) puis `.\\tools\\dev\\tests.ps1` → PHP 2323 / 0, JS 12/12 ; nouveaux groupes « nouveaux modèles » 46/0 et « Google / Facebook » 32/0 (fournisseurs simulés) ; « Lettres » 278/0. Site local : les 4 modèles (vignettes, éditeur, changement de modèle, couleur propre au modèle), pages « Créer votre compte » et « Relier votre compte » affichées, `/auth/confirmer` sans attente → retour à la connexion.
- **Documentation mise à jour** : DECISIONS (D-061), ETAT_ACTUEL, ARCHITECTURE, LETTRES (§ 11), ce journal.
- **Reste à faire / points d'attention** : Google et Facebook jamais essayés en réel (adresse de retour du site local non déclarée chez eux) : essai à faire en production. Console Google (écran de consentement / Marque) : nom, logo, liens vers `/confidentialite` et `/cgu` à renseigner pour qu'ils apparaissent sur l'écran de Google. Facebook : vérifier que l'application est « En ligne » et que `https://votre-site.alwaysdata.net/auth/facebook/callback` figure dans les adresses de redirection valides.

---
## 20/12/2026 — Historique de paiement : volet simplifié côté utilisateur ; en-tête de l'accueil et pieds de page mis à jour

- **Demande** : côté utilisateur, le détail d'un paiement ne montre que la date, le montant payé, le moyen de paiement et la référence (les détails Moneroo restent dans l'administration) ; mettre à jour l'en-tête de l'accueil et tous les pieds de page selon ce que propose la plateforme.
- **Changements** :
  - `PaiementAffichage::volet($tx, false)` → `voletClient()` : une seule section « Détail du paiement » (date du paiement, montant payé, moyen, référence) ; plus de statut Moneroo, environnement, numéro, frais ni identifiants techniques. Le tableau de l'historique utilisateur montre le moyen seul (`moyen_client`) ; le JSON de la page ne contient plus l'IP ni l'identifiant de passerelle. L'administration est inchangée.
  - Frais : vérifié que le site envoie le prix de l'offre à Moneroo, qui ajoute ses frais au client (ex. 3 000 → 3 125 payés, 3 000 reçus) ; aucun calcul de frais côté site, rien à retirer.
  - Liens publics en une seule liste (`app/Legacy/pub__liens_site.php`) : en-tête et menu mobile de l'accueil (Offres d'emploi, CV, Portfolio, Lettre, Tarifs, Témoignages, Réseau social), pieds de page de l'accueil, de la connexion, de l'inscription, du mot de passe oublié, des pages légales et de la page introuvable (Produit · Recruteurs et réseau · Compte · barre légale).
  - Retirés : lien « À propos » sans section, cinq icônes de réseaux sociaux sans adresse, colonnes « Guide débutant / Blog / Inspiration » de la page introuvable (liens « # »). Ajoutés : Portfolio, Lettre de motivation, Publier une offre, Réseau social, Mot de passe oublié. Menu resserré entre 1060 et 1200 px pour que « Commencer » reste visible ; surlignage de la rubrique visible branché sur les vraies sections.
- **Fichiers** : `app/Support/Paiement/PaiementAffichage.php`, `app/Http/Controllers/User/BillingPagesController.php`, `resources/views/user/transactions.php`, `app/Legacy/pub__liens_site.php` (nouveau), `app/Legacy/pub__footer_public.php`, `app/Legacy/pub_accueil.php`, `app/Legacy/pub_404.php`, `tests/cv-studio/{paiements_d060,pieds_de_page,run}.php`.
- **Décisions** : aucune (précise D-060 pour l'utilisateur).
- **Tests lancés** : `.\tools\dev\tests.ps1` → JS 12/12 ; PHP 2177/2 (les deux contrôles de l'ancien volet utilisateur, réécrits) ; puis `run.php D-060` 55/0 et `run.php "Pieds de page"` 39/0. Site local : volet utilisateur (4 lignes), accueil à 1024 px (en-tête sans débordement, ancres toutes présentes, aucun lien « # »), connexion et page introuvable avec le pied de page commun.
- **Documentation mise à jour** : ce journal.
- **Reste à faire / points d'attention** : adresses des réseaux sociaux à fournir si on veut remettre les icônes.

---
## 20/12/2026 — Paiements transparents (numéros complets, volet de détail), retraits Moneroo réparés, boutons à action unique, champs qui s'agrandissent, audit de sécurité

- **Demande** : tout le site à l'image du tableau de bord Moneroo (montants, statuts, numéros complets « affiche tout »), retraits qui ne fonctionnaient pas, montants retirables et soldes vrais, erreurs techniques visibles pour savoir où corriger ; détail d'une transaction dans une fenêtre sobre comme celle des offres d'emploi (utilisateur et administrateur) ; boutons inactifs pendant leur action, sans double clic ; champs qui s'agrandissent comme sur LinkedIn dans les formulaires du CV, de la lettre et du portfolio ; attaquer le site de toutes les manières et corriger.
- **Production (plan validé par l'utilisateur, D-031)** : sauvegarde des trois tables de paiement (fichier local non publié, `docs/prive/sauvegardes/`), puis `ph:paiements-rattrapage --apply` (18 anciens paiements complétés, colonnes vides seulement) et `ph:paiements-relance --heures=6000 --max=100` (25 paiements en attente relus chez Moneroo : tous échoués ou annulés). Restent 2 essais Sandbox d'août, payés chez Moneroo et déjà publiés, laissés tels quels (dont un statut vide dû à P-22).
- **Changements** :
  - Numéro complet du payeur (`payeur_numero`, migration idempotente, `MonerooPaiement::payeurNumero()`), affiché à la place du numéro masqué quand il est connu ; `ph:paiements-rattrapage --numeros` pour les anciens paiements (lecture seule par défaut).
  - Volet « Détail de la transaction » (`public/js/ph-tx-volet.js` / `.css`, contenu `PaiementAffichage::volet()`) : même structure que le détail d'une offre d'emploi ; ouvert au clic ou à Entrée sur la ligne ; historique utilisateur, historique et retraits de l'administration ; anciennes fenêtres retirées. Statut du site et statut brut de Moneroo ; « Montant demandé » tant que le paiement n'a pas abouti.
  - Soldes communs (`App\Support\Paiement\Soldes`) : tableau de bord (« Revenus reçus », retirable, frais, non vérifiés), page Retraits et contrôle avant retrait ; « Encaissé » de l'historique ne comptait pas que les paiements réussis (corrigé).
  - Retraits : `MonerooRetraits` (initialisation acceptée pour tout code 2xx, vérification `GET /payouts/{id}/verify`, erreurs détaillées sans clé), `RetraitSuivi` (mise à jour commune au bouton, au suivi automatique de 20 s et au webhook `payout.*`), contrôles (montant entier, numéro en chiffres et indicatif du pays, e-mail), verrou de 30 s ; colonnes `moneroo_statut`, `erreur_technique`, `verifie_le` ; messages d'erreur de l'administration affichés assez longtemps pour être lus.
  - Boutons verrouillés pendant une écriture et formulaires envoyés une seule fois (fin de `app/Support/Legacy/ph_live.js`) ; verrou serveur `anti.doublon` (`AntiDoublon`) sur les créations.
  - Champs qui s'agrandissent (`public/js/ph-champ-auto.js` / `.css`) chargés dans les trois éditeurs.
  - Sécurité : avatar décodé puis réencodé par GD, corps limités (formulaires publics, inscription, webhook), version de PHP retirée des en-têtes.
- **Fichiers** : nouveaux : `database/migrations/2026_12_21_000001_paiements_numero_payeur.php`, `app/Services/Payment/MonerooRetraits.php`, `app/Support/Paiement/Soldes.php`, `app/Support/Paiement/RetraitSuivi.php`, `app/Http/Middleware/AntiDoublon.php`, `public/js/ph-tx-volet.js`, `public/css/ph-tx-volet.css`, `public/js/ph-champ-auto.js`, `public/css/ph-champ-auto.css`, `tests/cv-studio/paiements_d060.php`, `tests/cv-studio/js/d060.test.cjs` ; modifiés : `app/Services/Payment/MonerooPaiement.php`, `app/Support/Paiement/PaiementAffichage.php`, `app/Console/Commands/PaiementsRattrapage.php`, `app/Http/Controllers/MonerooWebhookController.php`, `app/Http/Controllers/User/BillingPagesController.php`, `app/Http/Middleware/SecurityHeaders.php`, `app/Legacy/{admin_payment_history,admin_retrait,admin_dashboard,admin_layout,admin_api_admin_retraits_create,admin_api_admin_retraits_verify,user_api_upload_avatar}.php`, `app/Support/Legacy/ph_live.js`, `resources/views/user/{transactions,cv-editor,portfolio-editor,lettre-editor}.php`, `routes/web.php`, `bootstrap/app.php`, `tests/cv-studio/{run,paiements_moneroo}.php`.
- **Décisions** : D-060 (complète D-059 ; le numéro n'est plus masqué).
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP 2178 réussis / 1 échoué (test de durée du détecteur, dépassé pendant une rafale d'attaques simultanée ; relancé seul : 60/60), JS 12/12 (dont 24 contrôles jsdom D-060) ; `-Php -Filtre Paiements` : 149/0. Site local relié au faux Moneroo (paiements et retraits) : retrait réussi avec HTTP 200, refus détaillés (numéro, méthode), solde insuffisant, montant décimal, mauvais indicatif ; vérification réussie, webhook `payout.failed` signé (motif de l'opérateur), signature fausse refusée ; volets utilisateur et admin ; trois clics rapides = une action. Attaques locales : 52 contrôles (60 routes d'administration × sans compte / utilisateur / sous-administrateur sans permission, IDOR sur CV et lettres, sessions, CSRF, redirections ouvertes, XSS réfléchie et stockée, SQL, fichiers internes, envois piégés, droits à l'inscription, en-têtes, force brute, rafale de 300 requêtes, gros corps) : tous réussis après corrections ; 35 attaques du parcours de paiement : 35/35.
- **Documentation mise à jour** : DECISIONS (D-060), ETAT_ACTUEL (P-23), ARCHITECTURE, JOURNAL.
- **Reste à faire / points d'attention** : retraits jamais essayés avec le vrai service (premier retrait réel à faire avec un petit montant) ; le webhook de production répond 503 tant que `MONEROO_WEBHOOK_SECRET` n'est pas dans le `.env` du serveur ; après la mise en ligne, `ph:paiements-rattrapage --numeros` (lecture seule puis `--apply` dans un plan validé) pour les numéros des anciens paiements ; P-22 toujours ouvert.

---
## 20/12/2026 — Paiements Moneroo exacts et transparents, reprise après la croix, retour à la page d'origine, suivi en direct

- **Demande** : l'historique montrait le prix de l'abonnement au lieu du montant réellement payé et toujours le nom configuré (« Mon numéro / mobile money ») au lieu de MTN, Moov ou carte ; le site ne vérifiait pas le paiement réel auprès de Moneroo. Puis : revenir après le paiement là où on l'a lancé ; fermer la fenêtre Moneroo (croix) ne doit plus créer de désordre, on doit pouvoir reprendre ; tout en direct, y compris l'administration (paiements initiés, en cours) ; toujours interroger la passerelle et enregistrer le montant avant d'activer le service, le plus vite possible ; sécurité maximale ; à la fin, tous les tests d'attaque possibles et le dossier à mettre en ligne.
- **Changements** :
  - Lecture réelle chez Moneroo (`GET /payments/{id}/verify`) au retour du client, à chaque vérification du suivi, au webhook et par une relance toutes les 5 minutes ; jamais de confiance dans le navigateur ni dans le corps du webhook. Formats vérifiés sur la documentation, le SDK officiel et les réponses réelles conservées en base.
  - Enregistré dans `paiements`, `paiement`, `paiement_cv` (migration idempotente, colonnes ajoutées seulement) : montant débité frais compris, frais, montant reçu, devise, taux, moyen réel (code, libellé, type), numéro masqué (`+229 ••••••80`, jamais en clair), passerelle et sa référence, identifiant, statut et environnement Moneroo, motif d'échec, dates (initié, payé, vérifié), page d'origine, lien de paiement. Métadonnées réduites (sans téléphone, IP, e-mail).
  - Avant toute activation : montant et devise identiques au prix enregistré, environnement cohérent, compte et objet (formule, CV, portfolio) identiques ; sinon paiement refusé avec motif « Refusé par le site » et alerte critique. Détails écrits dans la même transaction que le statut, avant l'activation ; une seule application (verrou de ligne), jamais de rétrogradation d'un paiement réussi.
  - Webhook : signature HMAC comparée en temps constant, événements autres que `payment.*` ignorés, identifiant contrôlé.
  - Parcours commun `public/js/ph-paiement.js` (abonnement, CV, portfolio) : fenêtre ouverte dans le clic, croix = « Paiement non terminé » avec « Reprendre » (même lien, aucun second paiement), « J'ai payé, vérifier » ; fermer la fenêtre du site laisse un bandeau « Reprendre » ; suivi 3 s puis 5 s puis 15 s ; suivi repris après rechargement. Côté serveur : reprise du même paiement (moins de 30 min, même montant), verrou contre les doubles lancements, page de fin `/utilisateur/paiement/fin/{fenetre|onglet}` qui prévient la page de départ (même site seulement) puis se ferme.
  - Retour à la page d'origine (adresse interne validée par le serveur : ni autre site, ni page de paiement ou de déconnexion) avec « Revenir où j'étais » et compte à rebours.
  - Historiques : utilisateur et administrateur montrent le montant payé, les frais, le prix enregistré, le moyen réel, le numéro masqué, la passerelle, l'étape (Initié, En cours, Réussi, Échoué, Annulé) ; administration (historique et tableau de bord) rafraîchie en direct par `GET /api/admin/paiements/version` (empreinte seule, droit « historique des paiements »).
  - Limiteurs : lancements 10 par minute, vérifications 60 par minute (le suivi seul dépassait l'ancien plafond commun de 10) ; une lecture Moneroo de moins de 3 s sert le suivi du navigateur, le webhook et la relance interrogent toujours Moneroo.
  - Commandes : `ph:paiements-relance` (planifiée toutes les 5 minutes), `ph:paiements-rattrapage` (anciens paiements, lecture seule par défaut ; `--apply` remplit seulement les colonnes vides, ne change jamais statut, montant ni métadonnées ; écarts signalés, jamais appliqués).
- **Fichiers** : nouveaux : `database/migrations/2026_12_20_000001_paiements_details_moneroo.php`, `app/Services/Payment/MonerooPaiement.php`, `app/Support/Paiement/PaiementAffichage.php`, `app/Support/Paiement/RetourPaiement.php`, `app/Console/Commands/PaiementsRelance.php`, `app/Console/Commands/PaiementsRattrapage.php`, `app/Http/Controllers/Admin/PaiementsLiveController.php`, `resources/views/user/paiement-fin.php`, `public/js/ph-paiement.js`, `public/css/ph-paiement.css`, `tests/cv-studio/paiements_moneroo.php`, `tests/cv-studio/js/paiement.test.cjs` ; modifiés : `app/Services/Payment/PaymentService.php`, `MonerooClient.php`, `app/Http/Controllers/MonerooWebhookController.php`, `User/PaymentController.php`, `User/PaymentPagesController.php`, `User/BillingPagesController.php`, `User/LiveController.php`, `app/Providers/AppServiceProvider.php`, `app/Legacy/admin_payment_history.php`, `admin_dashboard.php`, `resources/views/user/paiement.php`, `payer.php`, `payer-cv.php`, `transactions.php`, `routes/web.php`, `routes/console.php`, `tests/cv-studio/run.php`.
- **Décisions** : D-059.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP 2127 réussis / 0 échoué, JS 11/11 (dont 113 contrôles « Paiements Moneroo » et 25 contrôles jsdom du parcours). Site local (port 8001) relié à un faux serveur Moneroo au format réel : abonnement lancé depuis l'éditeur du CV, croix puis « Reprendre » (même lien), étape « en cours » enregistrée, paiement réussi → page de fin dans un second onglet, accusé, retour automatique à l'éditeur du CV ; en base : 3120 XOF dont 120 de frais, MTN MoMo Benin, `+229 ••••••80`, Fedapay, formule activée, aucune fuite du numéro ni de l'IP ; historique utilisateur et administrateur corrects, administration passée à « En cours » sans rechargement. 35 tests d'attaque contre le site local (sans compte, CSRF, page d'origine piégée ×6, montant modifié chez la passerelle, webhook sans signature, faux, signé pour un autre corps ou un autre secret, signé mais menteur, 12 webhooks et vérifications simultanés, rejeu, paiement d'un autre compte, injections ×6, retour « success » forgé, page de fin piégée, limiteurs) : 35/35. Certificats : `api.moneroo.io` accepté, serveur à certificat auto-signé (autre nom, autorité inconnue) refusé (erreur cURL 60).
- **Documentation mise à jour** : DECISIONS (D-059), ETAT_ACTUEL, ARCHITECTURE, JOURNAL.
- **Reste à faire / points d'attention** : jamais testé avec le vrai service Moneroo (aucun paiement réel sur le poste) ; rattrapage des anciens paiements en production : `ph:paiements-rattrapage` en lecture seule d'abord, `--apply` seulement dans un plan validé ; la tâche planifiée `schedule:run` doit tourner chaque minute sur alwaysdata pour la relance ; constaté et non corrigé : le changement manuel de statut dans l'administration (`admin_api_admin_transactions_update_status.php`) peut marquer un paiement réussi sans appliquer ses effets et écrit `invalidated`, absent de l'énumération de `paiement`.

---
## 21/12/2026 — Page d'accueil : démonstrations fidèles (les vrais écrans), tarifs puis témoignages

- **Demande** : les démonstrations ne ressemblaient pas aux vrais formulaires (modèles, options) : les repasser une à une pour qu'elles soient à l'image des écrans réels ; garder les tarifs (avec un titre, sans l'explication) et retirer tout ce qui suit jusqu'aux témoignages.
- **Changements** :
  - Écrans isolés `/accueil/demo/{écran}` (`AccueilDemoController`, `App\Services\Accueil\Ecrans`, enveloppe `resources/views/accueil/ecran.php`) : balisage relevé sur les vrais écrans (`resources/views/accueil/ecrans/*.html`, nettoyé), vraies feuilles, styles en ligne extraits des vraies vues et styles injectés par leurs scripts.
  - Vrais rendus : CV (studio, données fictives, taille et gras de l'en-tête, police, couleurs), lettre (étapes 0 à 3, couleur, police), portfolio (modèles Lima et Marron, sans scripts extérieurs). Les valeurs tapées remplacent les valeurs fictives dans l'aperçu.
  - `public/js/accueil-ecran.js` : lecture dans le vrai DOM (curseur, frappe, survol et focus réels recopiés, vrais panneaux posés dans le cadre de l'aperçu, mises en page de téléphone réelles) ; pause hors écran mesurée en pixels (la page d'un outil dépasse la fenêtre).
  - Accueil : `resources/views/accueil/demos.php` (quatre sections, iframes non cliquables) remplace les quatre répliques ; `accueil-demos.js/css` réduits à la taille des iframes. Offres : celles qui ont un texte d'abord (volet de détail rempli).
  - Tarifs : titre gardé, explication et note PDF retirées ; sections suivantes retirées jusqu'aux témoignages ; liens du menu, du pied de page et de la page 404 mis à jour.
  - Correction : éditeur de lettre, `letter-toolbar.js` chargé après `letter-editor.js` (les panneaux Police, Espacement, Mise en page, Couleurs ne s'ouvraient pas).
- **Fichiers** : `app/Http/Controllers/AccueilDemoController.php`, `app/Services/Accueil/Ecrans.php`, `resources/views/accueil/ecran.php`, `resources/views/accueil/demos.php`, `resources/views/accueil/ecrans/{offres,cv,portfolio,lettre}.html`, `public/js/accueil-ecran.js`, `public/css/accueil-ecran.css` (nouveaux) ; `app/Legacy/pub_accueil.php`, `pub_404.php`, `pub__footer_public.php`, `app/Services/Accueil/Demonstrations.php`, `public/js/accueil-demos.js`, `public/css/accueil-demos.css`, `resources/views/user/lettre-editor.php`, `routes/web.php`, `tests/cv-studio/run.php` (modifiés) ; `resources/views/accueil/demos/*.php` (supprimés).
- **Décisions** : D-058 (précise D-057).
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP 2014 réussis / 0 échoué, JS 10/10. Site local 1440×900 : les quatre écrans joués de bout en bout (panneaux Modèles, Police, Couleurs, modèles du portfolio, lettre étapes 0 à 3) ; téléphone 390×844 : vraies mises en page mobiles, aucun débordement horizontal ; éditeur de lettre réel : les quatre panneaux s'ouvrent.
- **Documentation mise à jour** : DECISIONS (D-058), ETAT_ACTUEL, ARCHITECTURE, JOURNAL.
- **Reste à faire / points d'attention** : le balisage relevé (`resources/views/accueil/ecrans/*.html`) est à relever de nouveau si la structure d'un éditeur change beaucoup (les styles, eux, suivent seuls) ; sur téléphone, l'éditeur du portfolio n'a pas d'aperçu côte à côte, la démonstration montre le formulaire.

---
## 21/12/2026 — Page d'accueil : démonstrations animées des offres, du CV, du portfolio et de la lettre

- **Demande** : supprimer tout le haut de la page d'accueil (de « Coach sportif, copywriter… » jusqu'aux tarifs) et le remplacer par des démonstrations qui ressemblent à une vidéo, comme la page d'accueil de SerpAPI : recherche d'offres réelles (Bénin d'abord, trois pays), puis les vrais formulaires du CV, du portfolio et de la lettre de motivation remplis tout seuls, avec aperçu en direct ; titres vendeurs et bouton d'action à la fin de chaque partie ; aucun fichier vidéo ; code bien rangé.
- **Changements** :
  - Retirés : en-tête avec carrousel, vitrines des modèles de CV et de portfolio (et leur fenêtre d'aperçu), carrousel des offres, portfolios publiés, visionneuse d'images, avec leur PHP, leur CSS et leur JavaScript (`pub_accueil.php` passe de 3 212 à 1 577 lignes). Le bouton « Voir les modèles » de l'appel final devient « Voir la démonstration ».
  - Données : `App\Services\Accueil\Demonstrations` (offres actives réelles, seules les vraies offres, un métier et un pays différents par recherche, Bénin d'abord ; trois modèles de CV et de portfolio actifs), en cache 30 minutes.
  - Vues : `resources/views/accueil/demos/{offres,cv,portfolio,lettre}.php`, répliques des vrais écrans (onglets, champs, filtres, métiers qui recrutent, cartes, fenêtre de détail ; barre du haut, cartes du formulaire, curseurs de l'en-tête, barre d'outils de l'aperçu). Rien n'est cliquable (`inert`) : c'est une démonstration.
  - Lecture : `public/js/accueil-demos.js` (lecteur qui se met en pause hors écran ou onglet caché, curseur animé, frappe lettre par lettre). Le CV et le portfolio utilisent les VRAIS modèles (aperçus publics, même origine) mis à jour à chaque lettre ; taille et gras de l'en-tête, police, changement de modèle, vue téléphone, téléchargement. Lettre : choix du CV et de l'offre, texte de l'assistant écrit mot à mot, couleurs, modèle, signature. Les modèles ne se chargent qu'à l'approche de la section. « Animations réduites » : état final sans mouvement.
  - Style : `public/css/accueil-demos.css` (une seule couleur d'accent, graisse au plus 600) ; téléphone : aperçu au-dessus, formulaire qui défile seul jusqu'au champ en cours.
- **Fichiers** : `app/Legacy/pub_accueil.php`, `app/Services/Accueil/Demonstrations.php` (nouveau), `resources/views/accueil/demos/*.php` (nouveaux), `public/css/accueil-demos.css` (nouveau), `public/js/accueil-demos.js` (nouveau), `tests/cv-studio/run.php`.
- **Décisions** : D-057.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP 2007 réussis / 0 échoué, JS 10/10. Site local (1440×900 et téléphone 375×812) : recherche « Vendeuse en boutique » · Bénin puis « Comptable » · France, curseur, fenêtre de détail qui défile ; CV Moderne mis à jour lettre par lettre ; portfolio « clair » avec nom, titre, ville ; lettre remplie ; aucune erreur dans la console, aucun débordement horizontal.
- **Documentation mise à jour** : DECISIONS (D-057), ETAT_ACTUEL, ARCHITECTURE, JOURNAL.
- **Reste à faire / points d'attention** : le nombre de pays dépend des offres actives (au moins deux offres d'un même métier par pays) ; sans offre, la section garde le formulaire sans résultats.

---
## 21/12/2026 — CV : sauts de page visibles sans déplier la rubrique

- **Demande** : ne plus devoir déplier une rubrique du formulaire du CV pour voir (et gérer) ses sauts de page.
- **Changements** : chaque rubrique à entrées reçoit, sous son titre et hors du contenu replié, un bloc `.cvs-break-folded` avec les mêmes lignes « Saut de page » (flèches, Supprimer), libellées « Saut de page avant « intitulé de l'entrée » » ou « après la dernière entrée ». Le bloc n'apparaît que lorsque la rubrique est repliée ; ouverte, les lignes restent à leur place dans la liste. Redessiné avec les lignes existantes (`decorateBreaks`).
- **Fichiers** : `public/js/cv-studio/studio.sections.js`, `public/css/cv-studio.css`, `tests/cv-studio/corrections_pro.php`.
- **Décisions** : D-056.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP 2007 réussis / 0 échoué, JS 10/10. Site local : saut ajouté dans « Expériences professionnelles » repliée, ligne visible sous le titre, « Supprimer » efficace sans déplier (CV de test remis comme avant).
- **Documentation mise à jour** : DECISIONS (D-056), CV_STUDIO, JOURNAL.
- **Reste à faire / points d'attention** : les sauts placés avant une rubrique (menu ⋮ « Saut de page avant ») ne sont pas concernés.

---
## 21/12/2026 — En-tête du CV (taille, gras, italique) dans le formulaire, barre du haut du portfolio comme le CV, réseau social, notifications sobres, thème sombre

- **Demande** : réglages de l'en-tête du CV introuvables, et ajouter gras / italique ; fenêtre « CV enregistré » illisible en sombre ; zone blanche de la page des offres en sombre ; éditeur du portfolio : plus de « Prévisualiser », flèches annuler / rétablir, bouton de traduction qui liste les langues sans traduire, liste des modèles qui se ferme après choix ; réseau social : photos absentes, compétences mal présentées, recherche fixe au défilement ; notifications (utilisateur et administrateur) sobres.
- **Changements** :
  - CV : bloc « Taille et style de l'en-tête » directement sous « Informations personnelles » (curseurs nom / titre / coordonnées, boutons B et I, « Taille d'origine »). Nouvelles clés de réglage `bold_*` / `italic_*` (vraies ou absentes), nettoyées par `CvDesign::sanitize` et appliquées aux éléments de l'en-tête de chaque modèle (`font-weight:700` / `font-style:italic`).
  - Fenêtre « CV enregistré » : texte, lien et bouton « Copier le lien » suivent les couleurs du thème.
  - Offres : la liste et le message « Recherche des offres sur Internet… » sont noirs en thème sombre.
  - Éditeur du portfolio : « Prévisualiser » et la cloche retirés de la barre ; Annuler / Rétablir (valeurs des champs, 80 étapes) ; bouton de langue « FR » qui liste sept langues avec la mention « Traduction automatique bientôt disponible » ; la liste des modèles se ferme après un choix.
  - Réseau social : photo des cartes réparée (un chemin enregistré avec « / » en tête donnait « //uploads/… », image cassée ; repli sur la photo du compte) ; compétences sur une ligne « A · B · C » sans précisions entre parenthèses ; barre de recherche collée en haut au défilement (comme les offres), ombre quand elle est collée.
  - Notifications : icônes et avatars neutres, bandeau de conservation discret, onglets et compteurs sobres ; côté administrateur, plus d'émojis dans les onglets ni de coche devant la date.
  - CV, sauts de page : un clic sur l'espace d'un saut de page dans l'aperçu ouvre la section, amène sa ligne « Saut de page » du formulaire (mise en évidence) et place le curseur sur sa corbeille (`preview-bridge.js` envoie `breakIndex`).
  - Aperçu du portfolio sans rechargement visible : le rendu est demandé par `fetch` et écrit dans une seconde iframe cachée (`srcdoc`), qui reprend la position de défilement puis prend la place de la première ; après le premier rendu, les animations d'apparition sont coupées dans l'aperçu.
  - Administration : une seule couleur pour toutes les icônes de statistiques (`admin_layout.php`) ; la carte d'offre survolée ne devient plus blanche en thème sombre.
  - Réseau social, photos : le chemin enregistré est utilisé comme sur la page publique du portfolio (`MediaStore::normalize`), sans exiger le fichier sur ce serveur ; si l'image ne se charge pas, les initiales restent visibles.
- **Fichiers** : `public/js/cv-studio/studio.toolbar.js`, `public/css/cv-studio.css`, `app/Support/Cv/CvDesign.php`, `app/Legacy/user_offres_emploi.php`, `public/js/portfolio-editor-studio.js`, `resources/views/user/portfolio-editor.php`, `app/Legacy/social.php`, `resources/views/user/social.php`, `resources/views/user/notifications.php`, `app/Legacy/admin_notifications.php`, `public/js/cv-studio/preview-bridge.js`, `public/js/cv-studio/studio.preview.js`, `public/js/cv-studio/studio.sections.js`, `app/Legacy/admin_layout.php`, `app/Legacy/admin_offres_emploi.php`, `app/Legacy/admin_subscriptions_index.php`, `tests/cv-studio/corrections_pro.php`.
- **Décisions** : D-055.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP 2004 réussis / 0 échoué, JS 10/10. Site local : bloc de l'en-tête (curseur à 130 %, italique du nom présent dans la réponse de l'aperçu, puis CV de test remis comme avant), offres en sombre, éditeur du portfolio (Annuler / Rétablir sur le prénom, liste des langues, modèle choisi puis liste fermée), réseau social (photos, compétences, recherche collée à 60 px), notifications utilisateur et administrateur, saut de page désigné (ligne amenée, corbeille active, CV de test remis), aperçu du portfolio (bascule sans blanc, défilement conservé à 471 px), administration des offres (survol sombre, icônes d'une seule couleur).
- **Documentation mise à jour** : DECISIONS (D-055), ETAT_ACTUEL, CV_STUDIO, JOURNAL.
- **Reste à faire / points d'attention** : la traduction du portfolio n'est pas branchée (liste seulement). Le gras ne peut qu'imposer le gras : il ne retire pas celui d'un modèle dont le nom est déjà gras. Page d'accueil : grandes corrections à préparer avec l'utilisateur.

---
## 20/12/2026 — Titres fixes dans le formulaire du portfolio, admin des modèles et réseau social sobres, support plus rapide

- **Demande** : titres de section fixes au défilement dans le formulaire du portfolio (comme le CV) ; flèches des centres d'intérêt du CV au-dessus du champ ; « Mes outils » et « Aide » inutilisables sur la page des portfolios ; haut à gauche de l'éditeur du portfolio comme le CV ; admin des modèles trop colorée ; page « Réseau social » à rendre professionnelle (aspect « fait par une IA ») ; envoi trop lent dans le chat.
- **Changements** :
  - Portfolio : chaque section est regroupée (`.pfs-sec`) et son titre reste collé en haut de la colonne jusqu'à la fin de la section, avec une ombre quand il est collé (`.panel` en `overflow:clip`, qui ne casse pas `position:sticky`).
  - Éditeur du portfolio : « ← Portfolio » à gauche et nom du portfolio au centre (mis à jour pendant la saisie), titre « Modifier Portfolio » retiré, comme l'éditeur de CV.
  - Page « Mes portfolios » : la barre du haut était en `overflow:hidden` et coupait les menus « Mes outils » et « Aide » ; retiré sur ordinateur.
  - CV, centres d'intérêt : poignée, flèches et corbeille sur une ligne au-dessus du champ, qui prend toute la largeur.
  - Admin des modèles : une seule couleur d'accent (bleu du site), étiquettes neutres avec un point de statut, vignettes sans dégradé, « Désactiver » et « Supprimer » en boutons discrets.
  - Réseau social : en-tête simple « Réseau social », cartes façon galerie (vignette 4:3, nom, métier · ville, j'aime et vues discrets, deux compétences sans émoji) ; même balisage côté serveur (`renderCard`) et côté navigateur (`buildCard`) ; messages sans émoji.
  - Support : les courriels (aux administrateurs à l'envoi d'un message, à la personne quand l'équipe répond, rappels pendant l'actualisation) partent **après** la réponse (`Illuminate\Support\defer`) ; l'envoi n'attend plus le serveur SMTP.
- **Fichiers** : `public/js/portfolio-editor-studio.js`, `resources/views/user/portfolio-editor.php`, `resources/views/user/cv-editor.php`, `app/Legacy/admin_templates_index.php`, `resources/views/user/social.php`, `app/Legacy/social.php`, `app/Http/Controllers/User/SupportController.php`, `app/Legacy/admin_support.php`, `app/Legacy/admin_api_admin_support_messages.php`, `tests/cv-studio/corrections_pro.php` (nouveau), `tests/cv-studio/run.php`.
- **Décisions** : D-054.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP 1985 réussis / 0 échoué, JS 10/10. Site local : titre « Coordonnées de contact » collé en haut pendant le défilement, flèches des centres d'intérêt au-dessus du champ, menu « Mes outils » entier, nom du portfolio au centre, admin des modèles (portfolios et CV), réseau social (recherche, j'aime ajouté puis retiré), envoi d'un message au support.
- **Documentation mise à jour** : DECISIONS (D-054), ETAT_ACTUEL, JOURNAL.
- **Reste à faire / points d'attention** : le gain du support ne se mesure pas sur le poste (le serveur PHP intégré ne libère pas la réponse avant les tâches différées) ; en production (PHP-FPM) la réponse part avant le courriel. Les vignettes du réseau social affichent la photo du portfolio, sinon les initiales.

---
## 20/12/2026 — Éditeur du portfolio : défilement et modèles comme le CV, vidéos par lien seulement

- **Demande** : que l'éditeur du portfolio se comporte comme celui du CV au défilement ; afficher les modèles comme pour le CV ; plus de bouton « Enregistrer » en bas du formulaire (boutons en haut) ; retirer partout l'envoi de fichiers vidéo, ne garder que les liens.
- **Changements** :
  - Défilement : la page ne défile plus ; la barre du haut et l'aperçu restent fixes, seul le formulaire défile dans sa colonne, aperçu bord à bord sur toute la hauteur (mêmes règles que `cv-studio.css`).
  - Modèles : barre sous l'aperçu avec « Modèles » (vignettes à défilement horizontal, modèle choisi coché) et le nom du modèle ; un modèle de l'abonnement s'applique tout de suite et l'aperçu change ; un modèle verrouillé passe par l'ancienne fenêtre. La partie « Choisir un modèle » du formulaire est masquée quand l'aperçu est à côté. Pastille verte « en direct » retirée (comme le CV).
  - Bas du formulaire : « Enregistrer les modifications » et « Annuler » retirés ; « Prévisualiser » et « Enregistrer » restent en haut.
  - Vidéos : réalisations et témoignages n'ont plus de zone d'envoi de fichier vidéo, seulement le lien (YouTube, Vimeo, Facebook, Instagram, Google Drive). Une vidéo envoyée autrefois reste affichée et peut être retirée ; le lien vidéo n'est plus grisé dans ce cas.
  - Modèle « Dorée » : erreur « Undefined variable $PALL » quand le portfolio n'a aucune réalisation (aperçu et page publique) ; corrigée.
- **Fichiers** : `public/js/portfolio-editor-studio.js`, `resources/views/user/portfolio-editor.php`, `resources/views/portfolio/templates/doree.php`, `tests/cv-studio/portfolio_formulaire.php`.
- **Décisions** : D-053.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP 1973 réussis / 0 échoué, JS 10/10 ; site local : défilement de la colonne seule (page fixe), choix d'un modèle dans « Modèles » (aperçu relancé, coche déplacée), bas du formulaire vide, plus aucun champ fichier vidéo, les 9 modèles rendus sans erreur par `/template/{modèle}/live`.
- **Documentation mise à jour** : DECISIONS (D-053), ETAT_ACTUEL, JOURNAL.
- **Reste à faire / points d'attention** : la route d'envoi de médias accepte encore les vidéos côté serveur (plus rien ne l'appelle depuis le formulaire). Sur écran étroit, la partie « Choisir un modèle » reste dans le formulaire.

---
## 20/12/2026 — Formulaire du portfolio comme le CV, admin des offres, mention légale, recherches enregistrées

- **Demande** : disposer le formulaire du portfolio comme celui du CV (menus ⋮ des sections, formulaire à côté de l'aperçu en direct, sans barre latérale, flèche de retour en haut) ; boutons d'action en haut de la fenêtre et sous chaque annonce dans l'admin des offres ; préciser dans les textes légaux que les offres sont recherchées sur Internet ; ne plus enregistrer automatiquement toutes les recherches.
- **Changements** :
  - Éditeur du portfolio (module `public/js/portfolio-editor-studio.js`, chargé en mode éditeur) : menu ⋮ par section (« Renommer la section » ouvre les champs de titre existants, « Monter / Descendre la section », « Rétablir l'ordre d'origine ») et bouton pour replier une section ; les anciens boutons « ✏️ Personnaliser le titre… » et « ▲ Monter ▼ Descendre » sont masqués (toujours dans la page, l'enregistrement ne change pas).
  - Aperçu en direct à droite (écran ≥ 1100 px) : le vrai modèle choisi, rendu par `POST /template/{modèle}/live` avec la saisie non enregistrée (`collectLivePreviewData()`), envoyé au plus toutes les 1,5 s et seulement si la saisie change ; Ordinateur / Téléphone (mémorisé), bouton « ouvrir en grand ».
  - Éditeur du portfolio sans barre latérale sur ordinateur, flèche « Portfolios » en haut à gauche, comme l'éditeur de CV.
  - Admin des offres : boutons d'action en haut de la fenêtre de détail et juste sous chaque annonce.
  - CGU : nouvel article 6 « Offres d'emploi, stages et bourses » (offres collectées automatiquement sur Internet à partir de sources publiques ou déposées par des recruteurs, aucune garantie, jamais d'argent pour postuler, retrait sur demande) ; articles suivants renumérotés. Confidentialité : paragraphe « Offres d'emploi ». Page des offres : mention renvoyant aux CGU.
  - Recherches : seules celles lancées par la personne (« Rechercher », `h=1`) vont dans « Vos recherches » ; « Pour vous », l'ouverture de la page et les collectes d'arrière-plan n'y écrivent plus.
- **Fichiers** : `public/js/portfolio-editor-studio.js` (nouveau), `resources/views/user/portfolio-editor.php`, `app/Legacy/admin_offres_emploi.php`, `app/Legacy/pub_cgu.php`, `app/Legacy/pub_confidentialite.php`, `app/Legacy/user_offres_emploi.php`, `app/Http/Controllers/User/JobSearchController.php`, `tests/cv-studio/portfolio_formulaire.php` (nouveau), `tests/cv-studio/run.php`.
- **Décisions** : D-052.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP 1966 réussis / 0 échoué, JS 10/10. Site local : menu ⋮ (renommer, descendre), aperçu en direct mis à jour à la saisie (localisation, biographie, titre renommé), mode Téléphone, barre latérale absente et flèche « Portfolios », admin des offres.
- **Documentation mise à jour** : DECISIONS (D-052), ETAT_ACTUEL, JOURNAL.
- **Reste à faire / points d'attention** : sur écran étroit (< 1100 px), pas d'aperçu à côté (le bouton « Prévisualiser » reste). L'aperçu utilise la route `/template/{modèle}/live` limitée à 60 demandes par minute.

---

## 19/12/2026 — « Mes portfolios » comme « Mes CV », taille de l'en-tête dans le formulaire du CV, recherches récentes complètes, « Ce que je cherche »

- **Demande** : appliquer enfin aux portfolios la page « Mes CV » (Cartes / Grille / Liste, menu ⋮) et la carte d'import avec un bouton qui ouvre une fenêtre (textes propres au portfolio) ; ne plus afficher « Mes outils » et « Aide » dans la barre du haut des éditeurs ; la taille de l'en-tête du CV introuvable ; recherches récentes enregistrées avec le métier, le pays et le type ; formulaire « Ce que je cherche » compréhensible et stylé.
- **Changements** :
  - **portfolios** : nouveau composant `partials/portfolio-list.php`, même structure et mêmes classes que `cv-list.php` (même feuille `cv-list.css`), trois présentations mémorisées (`ph_pf_view`), menu ⋮ Modifier / Voir / Partager / Renommer / Statistiques / Supprimer (`public/js/portfolio-list.js`, sans recharger la page). Renommer = nouveau champ `portfolios.doc_name` (migration idempotente) ; Supprimer = mêmes règles que la page Statistiques (formule payante, portfolio à soi, plus partagé). Vérifié sur le site local : grille, liste, renommer, supprimer (portfolios de test créés puis supprimés dans `portfoliohub_local`).
  - **import du portfolio** : le grand bloc « Pré-remplissage automatique par IA » devient une carte « Gagnez du temps » avec un bouton « Importer mes documents » ; le formulaire d'import d'origine (mêmes identifiants, mêmes fonctions) s'ouvre dans une fenêtre et se referme après un pré-remplissage réussi.
  - **éditeurs** : « Mes outils » et « Aide » ne sont plus posés dans la barre du haut des éditeurs de CV et de portfolio.
  - **taille de l'en-tête (D-049)** : les curseurs étaient seulement dans le menu « Aa » de l'aperçu ; ils sont aussi dans le menu ⋮ de la section « Informations personnelles » du formulaire (même réglage, enregistré automatiquement). Vérifié : l'aperçu change, le menu reste ouvert.
  - **recherches récentes** : chaque recherche demandée est gardée avec le métier, la ville, le pays et le type, même sans métier (pays seul) ; affichées en entier (« comptable · Lomé · Togo · Emploi ») ; un clic remet tous les critères ; la rangée passe à la ligne au lieu d'être coupée.
  - **« Ce que je cherche »** : une ligne par réglage avec une explication, puces, types d'offres en pastilles, interrupteurs, boutons alignés à droite ; plus de bloc blanc pendant le chargement ; fenêtres de dialogue lisibles en thème sombre.
- **Fichiers** : `resources/views/user/partials/portfolio-list.php` (nouveau), `public/js/portfolio-list.js` (nouveau), `database/migrations/2026_12_19_000007_portfolios_doc_name.php` (nouveau), `resources/views/user/portfolio-editor.php`, `resources/views/user/partials/sidebar.php`, `app/Services/Portfolio/PortfolioService.php`, `app/Http/Controllers/User/PortfolioApiController.php`, `app/Http/Controllers/User/PortfolioController.php`, `routes/web.php`, `public/js/cv-studio/studio.secopts.js`, `public/css/cv-studio.css`, `public/css/cv-list.css`, `app/Legacy/user_offres_emploi.php`, `app/Services/Opportunites/Apprentissage/Historique.php`, `app/Http/Controllers/User/JobSearchController.php`, `tests/cv-studio/portfolios_liste.php` (nouveau), `tests/cv-studio/opportunites_pays.php`, `tests/cv-studio/run.php`.
- **Décisions** : D-051.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP 1947 réussis / 0 échoué, JS 10 / 10 ; vérification de bout en bout sur le site local (navigateur intégré).
- **Documentation mise à jour** : JOURNAL, DECISIONS (D-051), ETAT_ACTUEL, CV_STUDIO.
- **Reste à faire / points d'attention** : « Dupliquer » n'existe pas encore pour les portfolios (copie des médias à décider) ; la recherche « Pour vous » lancée à l'ouverture avec le métier du profil s'ajoute aussi aux recherches récentes (comportement antérieur).
---

## 19/12/2026 — Recherche relancée à chaque demande, IA réparée, administration des offres et du détecteur, saut de page, paiement

- **Demande** : relancer une recherche donnait toujours la même chose ; optimiser aussi le mode payant de l'IA ; « La suggestion IA n'a pas abouti » ; administration des offres comme le panneau utilisateur (logos, fenêtre au clic) ; vérifier tous les formulaires de l'onglet Détecteur ; saut de page aussi bien fait que cv.fr ; récapitulatif de paiement sobre, sans afficher Moneroo.
- **Changements** :
  - **recherche** (vérifiée de bout en bout sur le site local) : une recherche ne partait que si la base n'avait rien, et une chasse finie était réutilisée 12 h. Désormais chaque recherche demandée relance la plateforme, **un palier plus loin** si elle vient d'être faite (`Lancement::palierSuivant`) ; messages « Je cherche plus loin que la dernière fois » et « déjà faite à fond ». **Cause principale trouvée en testant** : une seule recherche envoyait jusqu'à 3 demandes (pays tapé, puis bouton) et le serveur refusait les suivantes (429) **sans rien afficher** : la vraie recherche ne partait jamais. Corrigé : même demande envoyée une seule fois (20 s), pays choisi sans métier = simple affichage, refus annoncé, limite portée à 12 / min. Titres sans poste rejetés par le pipeline (« null », « 🔥 Postulez ici 👉 lien », « Recrutement Togo : CV santé ») ;
  - **IA** : le routeur gratuit choisissait des modèles qui « réfléchissent » ; la réflexion mangeait les jetons et la réponse revenait vide (3 essais sur 4). Chaque appel demande maintenant une réponse sans raisonnement, avec un 2e essai si la réponse est coupée vide (3/3 réussis au lieu de 1/3). Mode Optimisé : services propres au détecteur (`opp_extract`, `opp_scout`, `ocr`), du moins cher au plus sûr ;
  - **administration des offres** : cartes comme le panneau utilisateur (logo de l'entreprise, initiale sinon), clic ou Entrée = fenêtre de détail (faits, description complète, Voir / Modifier / Masquer / Supprimer), posée sur `<body>` (une transformation de la mise en page la rendait invisible) ;
  - **onglet Détecteur** : filtres et formulaires d'ajout étiquetés (listes de choix seulement pour les valeurs fermées), valeurs et réglages en français avec aide, colonne d'actions fixe, tableau de bord WhatsApp refait (état, passerelle en deux choix, secrets alignés, expéditeurs, messages) ; **« Section inconnue »** quand la page était rouverte sur `#detecteur` corrigé ;
  - **saut de page** (étudié sur cv.fr) : l'aperçu montre deux feuilles séparées par un espace de la couleur du fond, avec le numéro de page, au lieu d'un trait pointillé ; chaque feuille est pleine (fond et colonne latérale jusqu'en bas) ; marge de 10 mm en haut de la page qui suit un saut, à l'aperçu et à l'impression ;
  - **paiement** : encadré « Passerelle : MONEROO · Mode : Live », « sécurisé via MONEROO » et « Moyen de paiement » retirés (abonnement, portfolio, CV) ; récapitulatif sobre (formule en minuscules, avantages en liste, total à payer), plus de majuscules forcées.
- **Fichiers** : créé : `tests/cv-studio/recherche_paliers.php` ; modifiés : `app/Services/Opportunites/Recherche/Lancement.php`, `app/Http/Controllers/User/JobSearchController.php`, `app/Legacy/user_offres_emploi.php`, `app/Legacy/admin_offres_emploi.php`, `app/Services/Jobs/JobSearchEngine.php`, `app/Services/Ai/AiTextService.php`, `app/Services/Ai/AiModels.php`, `app/Services/Opportunites/Pipeline/{Pipeline,ExtracteurIA}.php`, `app/Services/Opportunites/Eclaireur/Eclaireur.php`, `app/Services/Opportunites/WhatsApp/{DecoupeurOffres,Medias}.php`, `app/Support/Cv/CvSectionRender.php`, `public/js/cv-studio/{preview-bridge,studio.preview}.js`, `public/css/cv-studio-preview.css`, `resources/views/user/{paiement,payer,payer-cv}.php`, `routes/web.php`, `tests/cv-studio/run.php`.
- **Décisions** : D-050 créée.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP **1919 / 0** (45 nouveaux, `recherche_paliers.php`), JS 10/10. Site local (base `portfoliohub_local`, plafonds d'appels payants posés puis retirés) : « infirmier » au Togo → 1 seule demande, chasse lancée (4 appels Google, 22 résultats) ; 2e « Rechercher » → chasse au **palier 2** et message « Je cherche plus loin » (cette chasse n'a fait aucun appel : plafond local atteint par une autre chasse ; le palier 2 lui-même est vérifié par les tests) ; IA : 3/3 réponses ; administration : fenêtre de l'offre 464 et « Modifier » ; Détecteur : tous les sous-onglets parcourus ; saut de page : CV de test du compte administrateur (contenu ajouté puis restauré) ; paiement : page de la formule Premium.
- **Documentation mise à jour** : DECISIONS (D-050), ETAT_ACTUEL, CV_STUDIO (saut de page).
- **Reste à faire / points d'attention** : les offres sans poste déjà enregistrées (« null », « Postulez ici… ») restent en base tant qu'aucune décision de nettoyage n'est prise ; une chasse demandée attend parfois une minute que la file soit libre (traitement chaque minute) ; le paiement lui-même (back-end) est à reprendre plus tard.

---

## 19/12/2026 — CV : taille de l'en-tête réglable (nom et prénom, titre du poste, coordonnées)

- **Demande** : des utilisateurs veulent agrandir le nom, le prénom, le titre du poste et les coordonnées de l'en-tête du CV, par exemple jusqu'à la taille des titres de rubrique, et les personnaliser autant que possible.
- **Changements** :
  - panneau « Police » (Aa) de l'aperçu : nouveau bloc **« Taille de l'en-tête »** avec trois curseurs indépendants, **Nom et prénom** (70 à 200 %), **Titre du poste** (70 à 200 %), **Coordonnées** (70 à 160 %), chacun avec « Réinitialiser » ; la taille générale du texte reste réglable à part ;
  - côté serveur : clés `size_name`, `size_title`, `size_contact` de `cv.design_config`, nettoyées par `CvDesign::sanitize` (bornes et pas de 5 %, aucune chaîne utilisateur dans le CSS), appliquées en `zoom` aux éléments que chaque modèle désigne (`config/cv_studio_templates.php › header`) ; les 9 modèles sont couverts ; sans réglage, rendu strictement d'origine ;
  - **correction trouvée en vérifiant** : un changement de design seul (police, couleurs, espacements, tailles) n'était **jamais enregistré automatiquement** : l'enregistrement automatique ne regardait que le formulaire, et le réglage disparaissait au rechargement. `studio.form.js` compte maintenant les réglages de design dans « modifié ».
- **Fichiers** : créés : `resources/cv-i18n/ui/11.php`, `tests/cv-studio/cv_entete.php` ; modifiés : `config/cv_studio.php`, `config/cv_studio_templates.php`, `config/cv_studio_ui.php`, `app/Support/Cv/CvDesign.php`, `app/Support/Cv/CvStudioConfig.php`, `app/Support/Cv/CvStudioBoot.php`, `public/js/cv-studio/studio.toolbar.js`, `public/js/cv-studio/studio.design.js`, `public/js/cv-studio/studio.form.js`, `tests/cv-studio/run.php`.
- **Décisions** : D-049 créée.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP **1874 / 0** (10 nouveaux), JS 10/10. Site local (base `portfoliohub_local`) : curseurs 180 / 150 / 130 % → l'aperçu reçoit `.hd-name{zoom:1.8}` `.hd-tit{zoom:1.5}` `.hd-c{zoom:1.3}` et s'agrandit ; enregistrement automatique (`cv/save` 200) puis rechargement : valeurs conservées, état « Enregistré » ; modèle « Gris » : nom et titre agrandis restent dans la colonne. Rendu serveur des 9 modèles avec les trois tailles : règle présente pour chacun.
- **Documentation mise à jour** : CV_STUDIO (§ 4, § 31), DECISIONS (D-049), ETAT_ACTUEL.
- **Reste à faire / points d'attention** : page d'impression non ouverte dans le navigateur (compte visiteur), même rendu serveur que l'aperçu ; le `zoom` CSS est pris en charge par Chrome, Edge, Safari et Firefox ≥ 126.

---

## 19/12/2026 — Recherche par pays et par ville, page des offres épurée, administration des offres et du support, portfolios comme les CV

- **Demande** : la recherche ne donnait rien hors du Bénin (Togo + « comptable » → « Aucune offre ») ; une ville doit appartenir au pays choisi ; pays en noms complets dans une liste déroulante où l'on peut aussi taper ; haut de la page des offres épuré, en bleu seulement ; administration des offres présentée comme côté utilisateur (sans « Source », barre de recherche fixe, responsive) ; support administrateur avec les options du formulaire utilisateur ; réglages d'abonnement sortis de Paramètres ; « Mes portfolios » comme « Mes CV ».
- **Changements** :
  - **causes trouvées** : le site local ne traitait pas la file des chasses (aucun travailleur) ; les 16 sites d'emploi du Togo n'avaient jamais d'adresse de page de liste, donc aucune lecture gratuite ; sans budget Google une chasse finissait à 0.
  - **pages de liste découvertes gratuitement** (`Sources/PagesListe`) : pour les sites connus du pays sans page de liste, lecture de l'accueil (robots.txt respecté, 401/403/429 = lecture bloquée, jamais forcée), suivi du lien du pays (site multi-pays) ou remplacement du segment de pays (`/sn/fr` → `/tg/fr`), puis lien « Offres / Emplois », accueil s'il porte des offres, chemins habituels ; nouvel essai après `liste_reessai_jours` (14). Lancée par chaque chasse (`TacheLectures`, la moitié du temps de lecture au plus) et poursuivie à part (`TacheDecouverteListes`, 40 s) sans retarder la chasse.
  - **villes** (`Noyau/Villes`, ~40 pays) : ville ↔ pays, villes d'un pays, ville lue dans un titre ; noms ambigus exclus. Le pipeline complète le lieu depuis le titre (« … - Lomé ») et range l'offre dans le pays de sa ville (« … - Cotonou » trouvée en cherchant au Togo → Bénin) ; un numéro de groupe Facebook n'est plus pris pour l'employeur.
  - **recherche** : ville cherchée dans le lieu **ou** le titre ; offres déjà mal rangées écartées à l'affichage ; ville d'un autre pays → réponse `lieu_hors_pays` (« Cotonou se trouve au Bénin, pas au Togo » + bouton « Chercher au Bénin ») ; base vide pour la recherche → chasse lancée tout de suite ; villes du pays renvoyées et proposées dans le champ « Ville ».
  - **page des offres** : un seul en-tête collant (catégories + formulaire « Que recherchez-vous ? · Ville · Pays · Rechercher ») ; pays = liste déroulante visible, filtrée en tapant (français ou anglais, flèches + Entrée), pays proches d'abord puis tous les pays du monde ; onglets et filtres sur une ligne, « Vos recherches » et « Métiers qui recrutent » sur une ligne discrète ; logos en teintes de bleu ; téléphone : formulaire sur 3 lignes, onglets défilants.
  - **administration des offres** : cartes comme côté utilisateur (logo, titre, employeur, extrait, ville · pays en nom complet, date) avec Voir / Modifier / Masquer / Supprimer ; onglet et compteur « Sources » retirés (le répertoire est dans Détecteur › Sources), compteur « Pays couverts » ; barre de recherche collante avec filtre pays ; mise en page téléphone.
  - **support administrateur** : fichier, photo, emoji, pouce levé quand rien n'est écrit, réponses rapides, Entrée pour envoyer ; pièces jointes enregistrées avec les mêmes règles que côté utilisateur (`SupportAttachments`) ; actualisation toutes les 4 s au lieu de chaque seconde (l'ancienne cadence déclenchait des 429 et l'écran restait sur « Chargement… »).
  - **Paramètres → Abonnements** : « Premier CV gratuit » et « Premier portfolio gratuit » se règlent dans Abonnements (enregistrés au clic) ; Paramètres ne les écrase plus.
  - **portfolios** : la page affiche d'abord la liste (grille de cartes + « Nouveau portfolio »), le formulaire s'ouvre avec `?nouveau=1` ou « Modifier », l'import reste en tête du formulaire. **Correction importante** : depuis le 13/12 (PR #39) une ligne du glisser-déposer (`].join(';')` effacé) cassait tout le script principal de l'éditeur de portfolio ; rétablie.
  - **site local** : `site-local.ps1` lance aussi `schedule:work` (chasses traitées comme en ligne), `-SansChasses` pour s'en passer.
- **Fichiers** : créés : `app/Services/Opportunites/Sources/PagesListe.php`, `app/Services/Opportunites/Noyau/Villes.php`, `app/Jobs/Opportunites/TacheDecouverteListes.php`, `tests/cv-studio/opportunites_pays.php` ; modifiés : `JobSearchController.php`, `TacheLectures.php`, `Pipeline.php`, `JobSearchEngine.php`, `config/opportunites.php`, `user_offres_emploi.php`, `admin_offres_emploi.php`, `admin_support.php`, `admin_settings.php`, `admin_subscriptions_index.php`, `admin_api_admin_subscriptions_update_cv_price.php`, `portfolio-editor.php`, `tests/cv-studio/run.php`, `tools/dev/site-local.ps1`.
- **Décisions** : D-048 créée.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP **1864 / 0** (27 nouveaux), JS 10/10. Site local (base `portfoliohub_local`) : chasse réelle « comptable · Togo » plafonnée à 12 appels SerpApi / 20 IA → 7 appels, 29 offres (Lomé) ; Togo tapé « tog » + Entrée → villes du Togo proposées ; « Cotonou » refusé avec proposition « Chercher au Bénin » ; « Lomé » → offres de Lomé ; en-tête collant vérifié ; admin : filtre « Togo (58) », barre collante ; support : photo et pouce levé envoyés puis messages de test supprimés ; Abonnements : réglage basculé puis rétabli ; portfolio créé depuis la liste puis supprimé.
- **Documentation mise à jour** : DECISIONS (D-048), ARCHITECTURE (§ 13), ETAT_ACTUEL.
- **Reste à faire / points d'attention** : la base pointée par le `.env` local (base du poste) n'a que 43 migrations (dernière du 13/12) : le site en ligne utilise une autre base ; vérifier sur alwaysdata la tâche `* * * * * php artisan schedule:run` (sans elle, aucune chasse n'est traitée). Plusieurs sites d'emploi du Togo refusent les robots (emploi.tg : 403) : lus seulement par Google. Liste des villes à compléter au fil des pays.

---

## 19/12/2026 — Corrections restantes du détecteur, « Mes outils » / « Aide », droits des plans d'abonnement

- **Demande** : corriger tout ce qui restait du lot 6 (pont WhatsApp par code QR, lecture des images et PDF, onglets manquants de l'administration, métiers qui recrutent / référentiel des intitulés / recherche tapée classée pour la personne), n'afficher que des offres encore d'actualité ; puis : mode sombre de la vue « Grille » des CV, boutons « Mes outils » et « Aide » dans la barre du haut (ordinateur), barre latérale réduite à l'espace de travail et Paramètres, droits par plan d'abonnement (IA activable, limites de lettres et de traductions, prix d'une traduction, offres d'emploi limitées sur les plans gratuits) ; voir le site local sur le téléphone.
- **Changements** :
  - **actualité des offres** : `JobSearchEngine::filtreActualite` (date limite non dépassée, ou publiée depuis moins de `duree_vie_offre_jours`, 60 j par défaut, jamais moins de 7) appliqué à la recherche et à l'accueil ; `opportunites:expirer` et `jobsExpireOld` expirent aussi les offres sans date limite trop anciennes (statut seulement, rien n'est supprimé).
  - **médias WhatsApp** (`WhatsApp/Medias`) : images et PDF des expéditeurs autorisés rangés sous `storage/app/whatsapp/AAAAMM/<empreinte>` (type lu dans les octets, 10 Mo au plus) ; texte du PDF, ou lecture de l'image par l'IA (transcription stricte, budget IA) ajouté au message avant l'analyse ; Cloud : téléchargement par l'API Graph (jeton chiffré, hôtes Meta seulement).
  - **pont QR** (`whatsapp-pont/`, Node + Baileys) : messages privés seulement, n'envoie jamais rien, appels signés HMAC, QR transmis en image PNG (seul contenu accepté), commande « déconnecter » depuis l'administration ; IP du pont réglable (`whatsapp_pont_ips`). Numéro dédié obligatoire (README).
  - **administration** (`Administration/Sections`) : sous-onglets Clés API, Réglages, Sources, Formules, Chercheurs (coupure partout ou par pays), Chasses, Éclaireur, Catalogue (domaines, employeurs, nouveaux métiers à valider / rejeter / fusionner, métiers en hausse, demandes non servies).
  - **classement** : référentiel des intitulés (`Classement/Intitules`, ~77 métiers semés, variantes, métiers nouveaux appris → candidats validés par l'administrateur), tendances hebdomadaires (`Classement/Tendances`) ; « Métiers qui recrutent le plus en ce moment » sur la page des offres ; recherche tapée classée par le classement personnel ; petit poids « métier qui recrute beaucoup ».
  - **CV, vue Grille** : parties blanches passées en sombre.
  - **menu** : sur ordinateur, « Mes outils » (outils groupés avec description) et « Aide » (aide et support, chaîne WhatsApp si `PH_WHATSAPP_CHAINE` est réglée) dans la barre du haut de chaque page ; barre latérale = Portfolio, CV, Offres, Lettre + Paramètres ; téléphone inchangé.
  - **droits des plans** (`Billing/PlanDroits`, middleware `plan.droit`, migration `2026_12_19_000006`) : par plan, IA oui / non (boutons IA masqués partout et appels refusés), nombre de lettres, lettres IA par mois, traductions par mois et prix d'une traduction en plus, recherche en direct, alertes ; plans gratuits existants : base seulement, sans alertes ; réglage dans le formulaire de `/admin/subscriptions`.
  - **téléphone** : `site-local.ps1 -Reseau` sert le site local sur l'adresse Wi-Fi du PC.
- **Fichiers** : créés : `app/Services/Billing/PlanDroits.php`, `app/Http/Middleware/PlanDroit.php`, `app/Services/Opportunites/Administration/Sections.php`, `app/Services/Opportunites/Classement/{Intitules,Tendances}.php`, `app/Services/Opportunites/WhatsApp/Medias.php`, migrations `2026_12_19_000005_opportunites_intitules.php` et `2026_12_19_000006_abonnements_droits.php`, `whatsapp-pont/`, `tests/cv-studio/opportunites_plans.php` ; modifiés : `JobSearchEngine`, `JobSearchController`, `WhatsAppController`, `WhatsApp`, `LectureMessage`, `Pipeline`, `Planificateur`, `ClassementPersonnel`, `Alertes`, `AiTextService`, `CvFileText`, `CvStudioBoot`, `UserNav`, `config/ph_nav.php`, `config/opportunites.php`, `bootstrap/app.php`, `routes/web.php`, `sidebar.php`, `ph-sidebar.css`, `ph-theme.css`, scripts hérités des offres, de l'accueil et des abonnements, `tools/dev/site-local.ps1`.
- **Décisions** : D-047 créée.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP **1837 / 0** (64 nouveaux), JS 10/10. Site local : 8 sous-onglets chargés, chercheur coupé puis rétabli, réglage modifié puis remis ; 77 intitulés, 227 offres classées ; menu « Mes outils » / « Aide » en clair et en sombre ; compte de test passé au plan gratuit sans IA : boutons IA absents de l'éditeur de CV, assistant refusé (403), recherche limitée à la base avec invitation, chasses refusées (403) ; droits enregistrés depuis le formulaire d'administration ; données de test remises.
- **Documentation mise à jour** : DECISIONS (D-047), ARCHITECTURE (§ 13), ETAT_ACTUEL, SIDEBAR.
- **Reste à faire / points d'attention** : le pont QR (Baileys, non officiel) doit tourner sur un serveur Node avec un numéro dédié (risque de blocage) ; « Refaire la visite guidée » et « Voir les nouveautés » n'existent pas encore sur le site (non ajoutés au menu Aide) ; lien de la chaîne WhatsApp à régler (`PH_WHATSAPP_CHAINE`) ; achat d'une traduction à l'unité : prix affiché, paiement pas encore branché.

## 19/12/2026 — Détecteur d'opportunités, lot 6 : alertes, dépôt d'offres par les recruteurs, WhatsApp de l'administrateur, administration

- **Demande** : « Lance le lot 6 » (étape 6 du plan § 15.2 de la spécification : mise en relation et administration ; terminée quand les tests d'acceptation 15 et 18 passent).
- **Changements** :
  - **alertes** (§ 12.1, `Relation/Correspondance`, `Relation/Alertes`, `Jobs/TacheAlertes`) : à la fin d'une chasse, après un dépôt ou un message WhatsApp, les profils du même pays (ou ouverts à ce pays) dont un métier figure dans le titre sont alertés si la note recalculée avec leur profil atteint 65 ; une seule alerte par utilisateur et par offre, un message groupé toutes les 6 heures au plus (le reste part avec `opportunites:apprendre`) ; dans la plateforme (bandeau « N nouvelles offres correspondent à ton profil » sur la page des offres) et par e-mail si l'utilisateur le choisit ;
  - **dépôt d'offres** (§ 12.2, `Relation/DepotOffre`, `DepotOffreController`, vues `opportunites/publier` et `opportunites/recruteur`) : page publique `/publier-une-offre` sans compte (jeton CSRF, champ piège, 5 dépôts par IP et par jour) ; le dépôt passe par le pipeline complet (canal « depot ») : publié, « à vérifier » ou refusé selon l'anti-arnaque ;
  - **mise en relation** (§ 12.4) : lien privé du recruteur (jeton de 32 caractères stocké haché, 30 jours) avec le nombre de profils correspondants et des fiches anonymes ; « Proposer un échange » → le candidat accepte ou refuse dans la page des offres ; les contacts ne sont échangés qu'après acceptation ; réglages « alertes », « aussi par e-mail » et « visible des recruteurs » dans « Ce que je cherche » ;
  - **WhatsApp de l'administrateur, côté Laravel** (§ 12.3, `WhatsApp/WhatsApp`, `WhatsApp/DecoupeurOffres`, `WhatsApp/LectureMessage`, `Jobs/TacheMessageWhatsApp`, `WhatsAppController`) : routes du pont `/interne/whatsapp/message` et `/etat` (signature HMAC, 127.0.0.1 seulement, hors CSRF), webhook officiel WhatsApp Cloud `/webhooks/whatsapp` (vérification du jeton, signature `X-Hub-Signature-256`) ; un message n'est traité qu'une fois (wa_id unique), un expéditeur non autorisé est ignoré sans réponse ; découpage gratuit d'un message en plusieurs offres (séparateurs, numérotation), par l'IA si besoin (réponse validée) ; pipeline complet (une offre déjà vue ailleurs est fusionnée) ; pays absent du texte → « à vérifier » ; numéros stockés hachés, secrets chiffrés dans `site_config` ;
  - **administration** : onglet « Détecteur » de `/admin/offres-emploi` (`Administration/Detecteur`) : tableau de bord du jour, offres à vérifier (publier / rejeter), WhatsApp (passerelle QR ou Cloud, état, secrets en écriture seule, expéditeurs autorisés, journal des messages) ;
  - pipeline : une offre sans adresse publique (dépôt, WhatsApp) n'est plus prise pour une page de liste à cause de l'adresse vide.
- **Fichiers** : créés : `app/Services/Opportunites/Relation/{Correspondance,Alertes,DepotOffre}.php`, `app/Services/Opportunites/WhatsApp/{WhatsApp,DecoupeurOffres,LectureMessage}.php`, `app/Services/Opportunites/Administration/Detecteur.php`, `app/Jobs/Opportunites/{TacheAlertes,TacheMessageWhatsApp}.php`, `app/Http/Controllers/{DepotOffreController,WhatsAppController}.php`, `resources/views/opportunites/{publier,recruteur,style}.blade.php`, `database/migrations/2026_12_19_000004_opportunites_relation.php`, `tests/cv-studio/opportunites_relation.php` ; modifiés : `app/Services/Opportunites/Orchestration/Chasse.php`, `app/Services/Opportunites/Pipeline/Pipeline.php`, `app/Services/Opportunites/Apprentissage/ProfilRecherche.php`, `app/Http/Controllers/User/OpportunitesController.php`, `app/Legacy/user_offres_emploi.php`, `app/Legacy/admin_offres_emploi.php`, `app/Legacy/admin_api_admin_offres_emploi_api.php`, `app/Console/Commands/OpportunitesApprendre.php`, `routes/web.php`, `bootstrap/app.php`, `tests/cv-studio/run.php`.
- **Décisions** : D-046 créée.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP **1773 / 0** (43 nouveaux tests du lot 6, dont les tests d'acceptation 15, 18, 19 et 20), JS 10/10. Site local (base `portfoliohub_local`) : offre déposée sur `/publier-une-offre` et publiée, lien privé du recruteur avec 1 fiche anonyme, « Proposer un échange » puis acceptation par le candidat (contact du recruteur affiché), onglet « Détecteur » chargé et expéditeur ajouté (numéro masqué).
- **Documentation mise à jour** : DECISIONS (D-046), ARCHITECTURE (§ 13), ETAT_ACTUEL (fonctionnalités, tests).
- **Reste à faire / points d'attention** : le pont Node de la liaison par code QR (`whatsapp-pont/`, bibliothèque non officielle Baileys) n'est pas livré : il est contraire aux conditions de WhatsApp (risque de blocage du numéro) et demande un service permanent sur alwaysdata ; la passerelle officielle Cloud et les routes du pont sont prêtes. Images et PDF reçus sans texte ne sont pas encore lus (« media_non_lu »). Alertes WhatsApp aux candidats non proposées. `JobSearchEngine` est gardé : il sert encore à la recherche locale. Écrans d'administration Clés API, Réglages, Formules, Chercheurs, Chasses, Éclaireur et Catalogue non refaits.

## 19/12/2026 — Détecteur d'opportunités, lot 5 : profil de recherche, classement personnel, « Ce que je cherche »

- **Demande** : « Lance le lot 5 » (étape 5 du plan § 15.2 de la spécification : apprentissage et profil, classement personnel, nouvelle interface ; terminée quand les tests d'acceptation 14 et 17 passent).
- **Changements** :
  - **profil de recherche** (§ 11, `Apprentissage/ProfilRecherche`) : part des CV et portfolios (poids 1, recalculé quand un CV change sans effacer ce qui a été appris) ; chaque action sur une offre ajuste les poids de son métier, de ses compétences, de sa ville, de son service, de son canal, de son entreprise et de sa source (vue +0,05, clic +0,1, sauvegarde +0,3, candidature +0,5, masquée −0,3, signalée −0,5 ; bornés de 0 à 3 ; × 0,98 chaque semaine dans `opportunites:apprendre`) ; une recherche tapée ajoute son métier au poids 0,5 ; « Chercher plus loin » baisse de 0,1 les canaux des offres montrées sans clic. Jamais pour un compte visiteur ;
  - les clics, sauvegardes et candidatures augmentent le rendement de la source de l'offre (+0,02 / +0,05 / +0,1), un signalement retire 10 points de fiabilité ;
  - **classement personnel** (§ 10 quater, `Classement/ClassementPersonnel`) appliqué à « Pour vous » : note recalculée avec le profil, affinité apprise, popularité corrigée (rang centile), nouveauté pour l'utilisateur, échéance, pénalités (à vérifier, entreprise d'une offre masquée, déjà montrée dans une série de relances) ; diversité des 30 premières places (3 offres au plus par entreprise et 5 par source dans les 20 premières), une place sur dix pour un canal jamais vu ; raisons affichées en phrases fixes (« Correspond à ton métier : … », « À … », « Date limite dans … jours »…) ; les 30 premières offres montrées sont enregistrées dans la nouvelle table `impressions` avec les composantes du score ;
  - **page des offres** : bouton « Ce que je cherche » (métiers, villes, compétences, services modifiables ; « Vider mon profil »), bandeau « Nouveau depuis ta dernière visite : N offres », une suggestion à la fois pour compléter le profil, masquable définitivement ; « Pour vous » s'ouvre aussi quand le profil a un métier sans CV ; tout sans rechargement (D-009) ;
  - routes `GET/PUT/DELETE /api/utilisateur/opportunites/profil`, `POST /api/utilisateur/opportunites/suggestion/masquer`.
- **Fichiers** : créés : `app/Services/Opportunites/Apprentissage/ProfilRecherche.php`, `app/Services/Opportunites/Classement/ClassementPersonnel.php`, `database/migrations/2026_12_19_000003_opportunites_profil.php`, `tests/cv-studio/opportunites_profil.php` ; modifiés : `app/Http/Controllers/User/JobSearchController.php`, `app/Http/Controllers/User/OpportunitesController.php`, `app/Services/Jobs/JobSearchEngine.php`, `app/Legacy/user_api_offres.php`, `app/Legacy/user_offres_emploi.php`, `app/Console/Commands/OpportunitesApprendre.php`, `routes/web.php`, `tests/cv-studio/run.php`.
- **Décisions** : D-045 créée.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP **1730 / 0** (33 nouveaux tests du lot 5, dont les tests d'acceptation 14 et 17), JS 10/10. Site local (base `portfoliohub_local`) : profil enregistré depuis « Ce que je cherche » (métier, ville), « Pour vous » classé avec raisons et suggestion, sauvegarde d'une offre → poids de la ville +0,3 ; aucun appel externe.
- **Documentation mise à jour** : DECISIONS (D-045), ARCHITECTURE (§ 13), ETAT_ACTUEL (fonctionnalités, tests).
- **Reste à faire / points d'attention** : le référentiel des intitulés et les tendances (§ 10 ter : tables `intitules`, `tendances`, « Métiers qui recrutent ») ne sont pas faits : la composante tendance du classement vaut 0 et l'affinité utilise le service à la place de la famille. Pas encore d'onglets « Mes recherches » (recherches sauvegardées) ni d'étapes de candidature : ils viennent avec les alertes (étape 6). La recherche tapée garde son ordre actuel (seul « Pour vous » est classé pour la personne).

## 19/12/2026 — Détecteur d'opportunités, lot 4 : Telegram lu gratuitement, X / Instagram / TikTok, éclaireur IA

- **Demande** : « Lance le lot 4 » (étape 4 du plan § 15.2 de la spécification : Telegram, autres réseaux, éclaireur ; terminée quand le test d'acceptation 10 passe).
- **Changements** :
  - **chaînes Telegram lues gratuitement** (§ 7.3, `Chercheurs/Telegram/LectureTelegram`) : à chaque chasse, la page publique `t.me/s/<nom>` des chaînes du pays × service (6 au plus, les actives d'abord), lue par `LecteurWeb` (robots.txt respecté, aucune connexion) ; texte, date et lien de chaque message ; seuls les messages des 14 derniers jours (30 au palier 3 et plus) ; une chaîne candidate passe active après une lecture qui donne 2 offres valides ; les sites cités dans les messages sont récoltés. Vérifié sur la vraie page publique de Telegram : robots.txt l'autorise, les 20 messages sont lus avec leur date et leur lien ;
  - **X, Instagram, TikTok** (§ 7.4) : rendement de départ 0,2 (essayés en exploration seulement) ; après 10 requêtes sans offre valide dans un pays × service, plus essayés dans ce pays pendant 30 jours ;
  - **éclaireur** (§ 8.2, § 7.9.8, `Eclaireur/Eclaireur`, `Jobs/TacheEclaireur`) : tâche à part que la chasse n'attend pas ; un appel d'IA pris sur le budget d'IA de la chasse, seulement si le pays × service a moins de 10 sources actives (au plus une fois par semaine) ou tous les 30 jours ; les sources déjà confirmées servent d'exemples ; réponse validée (canal connu, adresse http(s) qui correspond au canal, pas d'agrégateur) ; propositions enregistrées comme observées, sans privilège : sites et chaînes relus gratuitement avant usage, groupes et pages en attente d'un vrai résultat Google ; une proposition rejetée n'est plus reproposée ; mots locaux proposés → formules Facebook (origine « ia ») ;
  - pipeline : un titre « Offre d'emploi : comptable » (une annonce) n'est plus pris pour une page de liste (« Offres d'emploi comptable »).
- **Fichiers** : créés : `app/Services/Opportunites/Chercheurs/Telegram/LectureTelegram.php`, `app/Services/Opportunites/Eclaireur/Eclaireur.php`, `app/Jobs/Opportunites/TacheEclaireur.php`, `tests/cv-studio/opportunites_telegram.php` ; modifiés : `config/opportunites.php`, `app/Jobs/Opportunites/{TacheLectures,TacheChasse}.php`, `app/Services/Opportunites/{Sources/Repertoire,Sources/Recolte,Chercheurs/ReseauSecondaire,Pipeline/Pipeline}.php`, `tests/cv-studio/run.php`.
- **Décisions** : D-044 créée.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP **1697 / 0** (24 nouveaux tests du lot 4, dont le test d'acceptation 10 : une page `t.me/s` simulée donne des offres sans appel payant), JS 10/10. Site local (base `portfoliohub_local`, budgets payant et IA mis à 0) : recherche « logisticien » au Sénégal, chasse traitée sur tous les canaux, éclaireur lancé à part et arrêté sans appel faute de budget ; lecture réelle de la page publique `t.me/s/telegram`.
- **Documentation mise à jour** : DECISIONS (D-044), ARCHITECTURE (§ 13), ETAT_ACTUEL (fonctionnalités, tests).
- **Reste à faire / points d'attention** : la vérification payante des groupes et pages proposés par l'éclaireur (requête `site:` au plus 5 par passage, § 8.2 étape 2) n'est pas faite : ils attendent d'apparaître dans un vrai résultat Google (aucun coût). Lot suivant : apprentissage et profil de recherche (« Ce que je cherche », paliers, classement personnel).
## 19/12/2026 — Détecteur d'opportunités, lot 3 : Facebook et LinkedIn, IA des publications, anti-arnaque complet

- **Demande** : « Lance le lot 3 » (étape 3 du plan § 15.2 de la spécification : Facebook et LinkedIn, extraction par IA, anti-arnaque complet ; terminée quand le test d'acceptation 9 passe).
- **Changements** :
  - **groupes Facebook appris** (§ 7.1) : un groupe passe actif après 2 offres valides ; nouvelle formule **F3** qui interroge jusqu'à 3 groupes actifs du pays × service dans une seule requête, placée en tête du plan de la chasse (« y retourner en priorité ») ; rendement de chaque groupe appris à chaque passage, pause après 4 passages vides, réexamen à 30 jours ;
  - **mots déclencheurs appris par pays** (§ 7.1, table `declencheurs_stats`) : chaque publication d'un réseau compte un essai pour les mots déclencheurs qu'elle contient, et une réussite si elle donne une offre valide ; `{declencheurs_or}` prend les 3 meilleurs mots du pays (sans données : l'ordre habituel, rien ne change) ;
  - **LinkedIn** (§ 7.2) : formule d'exploration **L4** (pages d'entreprises qui recrutent dans le pays) ; les entreprises trouvées entrent dans les sources observées, jamais comme offres ;
  - **extraction par IA** (§ 10 étape 2, `Pipeline/ExtracteurIA`) : pour les publications de réseaux sans poste ni employeur, un seul appel pour 10 textes au plus, JSON strict, seulement si le budget d'IA de la chasse le permet ; valeurs validées (pas d'URL, pas de balise, date réelle) ; publication qui n'est pas une offre (demandeur d'emploi, publicité) rejetée ;
  - **anti-arnaque complet** (§ 10 étape 5) : salaire très au-dessus de l'usage local sans qualification demandée (+20, montant par jour ramené au mois, seuils par monnaie dans `config/opportunites.php`), source peu fiable (+15), employeur retrouvé sur un autre canal (−20) ; la fiabilité de la source sert aussi à la note ;
  - **dédoublonnage** : même offre vue sur 3 canaux : +5 une seule fois ; la meilleure version garde le contact et la date limite.
- **Fichiers** : créés : `app/Services/Opportunites/Apprentissage/Declencheurs.php`, `app/Services/Opportunites/Pipeline/ExtracteurIA.php`, `database/migrations/2026_12_19_000002_opportunites_declencheurs.php`, `tests/cv-studio/opportunites_reseaux.php` ; modifiés : `config/opportunites.php`, `app/Services/Opportunites/{Chercheurs/FacebookChercheur,Chercheurs/Formules,Noyau/Requete,Orchestration/Planificateur,Pipeline/AntiArnaque,Pipeline/Dedoublonneur,Pipeline/Pipeline,Sources/Repertoire}.php`, `app/Jobs/Opportunites/TacheChercheur.php`, `tests/cv-studio/run.php`.
- **Décisions** : D-043 créée.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP **1673 / 0** (27 nouveaux tests du lot 3, dont le test d'acceptation 9 ; tests 12, 13 et 17 repris avec les nouvelles règles), JS 10/10. Site local (base `portfoliohub_local`, budget payant mis à 0) : recherche « assistant administratif » au Bénin, chasse traitée sur tous les canaux sans erreur ni appel facturé ; table `declencheurs_stats` et formules F3, L4 créées seules.
- **Documentation mise à jour** : DECISIONS (D-043), ARCHITECTURE (§ 13), ETAT_ACTUEL (fonctionnalités, tests).
- **Reste à faire / points d'attention** : l'extraction par IA utilise la clé OpenRouter du site et le budget `ia_par_chasse` (3 appels par chasse). Bonus LinkedIn « niveau d'expérience du profil » : avec le profil de recherche (lot 5). Hashtags LinkedIn gardés comme formules : avec les écrans d'administration. Lot suivant : Telegram (`t.me/s`), X, Instagram, TikTok, éclaireur.
## 19/12/2026 — Détecteur d'opportunités, lot 2 : sites d'emploi lus gratuitement, sources découvertes, Google Jobs page suivante

- **Demande** : « Oui, lance le lot 2 » (étape 2 du plan § 15.2 de la spécification : sites web et Google Jobs).
- **Changements** :
  - **lecture sûre des pages** (`Noyau/LecteurWeb`, § 14.2) : seulement http/https sur les ports 80/443, toutes les adresses résolues doivent être publiques (adresse épinglée pour la connexion), 3 redirections revérifiées une à une, 2 Mo au plus, robots.txt respecté et gardé 24 h en base, une seconde entre deux lectures d'un même site, robot annoncé « PortfolioHubBot/1.0 » ;
  - **lectures gratuites d'une chasse** (`Jobs/TacheLectures`) : pages de liste des sites d'emploi du pays (JSON-LD JobPosting d'abord, sinon liens d'offres filtrés sur le métier, relecture conditionnelle ETag/304, motif des liens appris sans IA), API publiques des ATS (Greenhouse, Lever, SmartRecruiters, Workable ; offres du pays seulement), ReliefWeb (ONG et ONU ; lu seulement quand un nom d'application est réglé) ; aucune requête payante ;
  - un site qui refuse notre robot (401, 403, 429) n'est **jamais contourné** : plus de lecture directe, il reste interrogé par Google (constaté sur le site local : emploibenin.com, emploisenegal.com, rekrute.com… répondent 403 ; mediacongo.net, tanitjobs.com, emploitic.com se lisent) ;
  - **répertoire des sources** (`sources`) et **sources observées** (`sources_observees`, § 7.9) : chaque réponse Google ou Google Jobs déjà payée est récoltée (domaine, groupe Facebook, chaîne Telegram, page LinkedIn d'entreprise…), sans agrégateur, encyclopédie, lien raccourci ni adresse IP ; note de candidate ; groupes et chaînes promus directement, sites vérifiés gratuitement (10 par chasse au plus, 200 nouvelles observations par chasse au plus) ; une offre valide inscrit la source, active après 3 offres valides ; arnaque → rejet 90 jours ; 3 passages vides → pause et réexamen à 30 jours ;
  - requêtes Google des sites : sites actifs (S1), candidates de la récolte (S1C, nouvelle formule d'exploration pour emploi, stage, bourse), découverte (S2) en excluant les sources connues et 4 agrégateurs ;
  - Google Jobs : « Chercher plus loin » reprend à la page suivante (`next_page_token` gardé 12 h) au lieu de repayer la première ;
  - pipeline : dates JSON-LD au format ISO préférées, offre structurée située dans un autre pays refusée (`autre_pays`), page atteinte par un lien d'offre d'un site connu acceptée sans mot déclencheur ;
  - budget payant épuisé : seul le chercheur payant s'arrête ; la chasse finit après ses lectures gratuites, motif « budget » gardé ;
  - migration : `sources` remplie une fois depuis `job_sites`, les sites de départ et les pages de liste connues ; `job_sites` n'est plus écrite par le détecteur ;
  - commande `opportunites:phase0 --pays= --metiers= [--confirmer]` : sans `--confirmer`, n'affiche que le plan et le nombre d'appels au plus.
- **Fichiers** : créés : `app/Services/Opportunites/Noyau/LecteurWeb.php`, `app/Services/Opportunites/Sources/{Normaliseur,NoteCandidat,Repertoire,Recolte}.php`, `app/Services/Opportunites/Chercheurs/SitesWeb/{JsonLd,Ats,ReliefWeb,LectureDirecte}.php`, `app/Jobs/Opportunites/{TacheLectures,TacheVerificationSources}.php`, `app/Console/Commands/OpportunitesPhase0.php`, `database/migrations/2026_12_19_000001_opportunites_sources.php`, `tests/cv-studio/opportunites_sites.php` ; modifiés : `config/opportunites.php`, `app/Services/Opportunites/{Noyau/Pays,Noyau/CacheRequetes,Orchestration/Chasse,Chercheurs/Registre,Chercheurs/Formules,Chercheurs/SitesWebChercheur,Chercheurs/GoogleJobsChercheur,Pipeline/Extracteur,Pipeline/Pipeline,Apprentissage/Apprentissage}.php`, `app/Jobs/Opportunites/{TacheChasse,TacheChercheur}.php`, `tests/cv-studio/{opportunites,run}.php`.
- **Décisions** : D-042 créée.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP **1646 / 0** (48 nouveaux tests du lot 2, dont le test d'acceptation 11 : JSON-LD → titre, employeur, lieu, dates sans IA), JS 10/10. Site local (base `portfoliohub_local`, budget payant mis à 0) : recherche « comptable » au Bénin → chasses lancées, lectures gratuites exécutées, aucun appel facturé ; lecture réelle des 9 pages de liste connues (robots.txt respecté).
- **Documentation mise à jour** : DECISIONS (D-042), ARCHITECTURE (§ 13), ETAT_ACTUEL (fonctionnalités, tests).
- **Reste à faire / points d'attention** : la migration crée `sources` et `sources_observees` en production au premier chargement (auto-réparation). ReliefWeb reste éteint tant que `opportunites.reliefweb_appname` n'est pas réglé (nom d'application à demander à ReliefWeb). Lots suivants : groupes Facebook appris, lecture `t.me/s`, profil de recherche, alertes, écrans d'administration des sources (réactiver une page de liste bloquée).
## 19/12/2026 — Détecteur d'opportunités, lot 1 : socle, corrections de sécurité, historique des recherches

- **Demande** : mettre en œuvre la spécification « Détecteur d'opportunités » (et les documents « mon projet expliqué de A à Z », « récapitulatif du 14 décembre 2026 ») ; code prêt pour plusieurs serveurs derrière un répartiteur de charge ; enregistrer l'historique des recherches des comptes inscrits (jamais des visiteurs) pour améliorer la recherche et recommander des offres.
- **Changements** (étape 1 du plan § 15.2 de la spécification, plus l'historique) :
  - nouveau module `app/Services/Opportunites/` : noyau (contexte, réglages, texte, pays, verrou partagé, cache des réponses), budget (plafond par clé, quota du mois, solde SerpApi lu au plus une fois par heure), client SerpApi, services Emploi / Stage / Bourse, chercheurs Google (Facebook, LinkedIn, Telegram, X, Instagram, TikTok, réseaux secondaires, sites d'emploi, Google Jobs) et formules de base, planificateur (échantillonnage de Thompson, exploration garantie), chasse, pipeline (pré-filtre, extraction, classement du service, dédoublonnage par empreinte et par contenu, anti-arnaque, note), apprentissage ;
  - une recherche d'un compte inscrit répond tout de suite avec la base, puis lance une **chasse** en file d'attente (base de données, file `opportunites`) : aucun appel externe dans la requête web ; la page suit la chasse toutes les 3 s (« Je cherche pour toi… »), puis propose « Chercher plus loin » (palier suivant) ;
  - même recherche (pays, service, requête, ville, palier) : une seule chasse, réutilisée 12 h si elle a trouvé quelque chose ; « Tout » = trois chasses liées (60 / 20 / 20 du budget) ;
  - **historique des recherches** (`recherches_historique`) : enregistré pour les comptes inscrits seulement, fusion d'une même recherche dans les 30 min, 200 lignes par compte au plus ; puces « Vos recherches » sous le formulaire, bouton « Effacer » ; « Pour vous » utilise les métiers les plus cherchés (pondérés par la récence et les clics) : « D'après vos recherches : … » ;
  - corrections de la spécification : 1–2 (compteur par clé et par jour, quota du mois, solde), 3 (pas de réutilisation après une chasse vide), 4 (agrégateurs jamais inscrits comme sites), 5 (offre sans pays plus rangée au Bénin), 6 (échappement HTML complet, logos https seulement), 7 (plus de « révéler la clé » dans l'administration : la clé n'est jamais réaffichée, champ vide = inchangée), 8 (visiteur : base seulement, limite par IP et par jour, pas de chasse ni de recommandations), 9 (aucun appel externe dans une requête web), 10 (offre expirée qui réapparaît : réactivée), 11 (index) ;
  - tâches planifiées : file des chasses chaque minute (`queue:work database --queue=opportunites --stop-when-empty`), `opportunites:apprendre` chaque heure, `opportunites:expirer` chaque nuit (aucun appel externe) ; si le serveur le permet (`fastcgi_finish_request`), la file est aussi traitée juste après la réponse.
- **Fichiers** : créés : `app/Services/Opportunites/**` (noyau, budget, clients, services, chercheurs, orchestration, pipeline, apprentissage, recherche), `app/Jobs/Opportunites/{TacheChasse,TacheChercheur}.php`, `app/Console/Commands/{OpportunitesExpirer,OpportunitesApprendre}.php`, `app/Http/Controllers/User/OpportunitesController.php`, `config/opportunites.php`, `database/migrations/2026_12_15_00000{1..6}_*.php`, `tests/cv-studio/opportunites.php` ; modifiés : `app/Http/Controllers/User/JobSearchController.php`, `app/Services/Jobs/JobSearchEngine.php`, `app/Legacy/user_offres_emploi.php`, `app/Legacy/admin_api.php`, `app/Services/ApiKeyStore.php`, `app/Support/Visiteur.php`, `routes/web.php`, `routes/console.php`, `tests/cv-studio/run.php`.
- **Décisions** : D-041 créée.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP **1598 / 0** (dont 60 nouveaux tests du détecteur : tests d'acceptation 1 à 8, 12, 13, 14, 16, 17, 23, 24 de la spécification et historique), JS 10/10. Site local (base `portfoliohub_local`) : visiteur → recherche dans la base seulement, bandeau d'invitation, aucun appel de chasse ; compte inscrit → puces « Vos recherches », trois chasses lancées et suivies (« Je cherche pour toi… »), file traitée par `queue:work` avec un budget local mis à 0 (aucun appel facturé), fin de chasse affichée.
- **Documentation mise à jour** : DECISIONS (D-041), ARCHITECTURE (§ 10, § 11, § 13 nouveau), ETAT_ACTUEL (fonctionnalités, tests, P-22).
- **Reste à faire / points d'attention** : la tâche cron `schedule:run` d'alwaysdata doit être active, sinon les chasses restent en attente puis s'arrêtent après 5 minutes. Lots suivants : modules de lecture des sites (JSON-LD, ATS, ReliefWeb), groupes Facebook appris, lecture `t.me/s`, profil de recherche et tendances, alertes, dépôt recruteur, WhatsApp, écrans d'administration ; suppression de l'ancien moteur ensuite. L'import RSS horaire (`ph:cron-job-import`, gratuit) est gardé jusqu'au lot 2.
## 13/12/2026 — Utiliser le site sans compte (compte visiteur)

- **Demande** : ne plus exiger la connexion d'abord. On ouvre « Créer un CV », un portfolio, une lettre ou les offres, on remplit ; la connexion n'est demandée qu'au moment d'enregistrer pour de bon, télécharger, publier ou partager.
- **Changements** :
  - au premier passage sans compte sur CV / portfolios / lettres / offres, un **compte visiteur** est créé et ouvert en silence (`users.is_guest = 1`) : les éditeurs enregistrent normalement, rien n'est perdu ;
  - tout ce qui sort de la liste `Visiteur::ALLOWED` (téléchargement, impression, partage, IA, offres sauvegardées, paiement, paramètres…) répond « créez votre compte » : fenêtre « Créer mon compte gratuit / J'ai déjà un compte / Continuer sans compte » ;
  - bandeau « Vous travaillez sans compte » ; menu : « Visiteur · Sans compte », « Créer un compte », « Se connecter » à la place de « Déconnexion » ; après un clic sur Enregistrer / Publier, la fenêtre propose de garder le travail pour de bon ;
  - inscription : le compte visiteur devient le vrai compte (tout reste en place) et l'on revient sur la page en cours ; connexion (formulaire, Google, Facebook) : le travail passe sur le compte, le compte visiteur est supprimé ;
  - robots exclus, 20 comptes visiteurs / h / IP au plus ; comptes visiteurs exclus de l'administration et des relances ; purge à 30 jours d'inactivité (base seulement, fichiers conservés) ;
  - correction en route : Laravel plaçait `auth` avant le nouveau middleware (liste de priorité) ; `visiteur` est inscrit juste avant `auth`.
- **Fichiers** : `app/Support/Visiteur.php` ; `app/Http/Middleware/{StartVisitor,VisitorLimits,RedirectIfRealUser}.php` ; `database/migrations/2026_12_13_000006_users_visiteur.php` ; `bootstrap/app.php` ; `routes/web.php` ; `app/Http/Controllers/Auth/{Login,Register,OAuth}Controller.php` ; `app/Support/Ui/UserNav.php` ; `resources/views/user/partials/sidebar.php` ; `resources/views/user/lettre-editor.php` ; `public/js/ph-guest.js` ; `public/css/ph-guest.css` ; `app/Legacy/{admin_users_index,admin_dashboard,admin_diffusion,admin_api_admin_portfolios_api_search_users,admin_api_admin_users_get,cron_cv_relance,cron_portfolio_relance}.php` ; `tests/cv-studio/run.php`.
- **Décisions** : D-040 créée.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP 1538 / 0, JS 10/10. Site local : CV créé et enregistré sans compte, téléchargement → fenêtre « Créez votre compte », inscription → retour sur le CV, rempli ; lettre créée sans compte puis connexion → lettre sur le compte ; pages réservées → inscription ; robot → connexion.
- **Documentation mise à jour** : DECISIONS (D-040), ARCHITECTURE (routes, middlewares), ETAT_ACTUEL (fonctionnalités).
- **Reste à faire / points d'attention** : la migration ajoute `users.is_guest` en production au premier chargement (auto-réparation). Éditeur de portfolio ouvert en visiteur dans le navigateur (bandeau affiché) ; son enregistrement en visiteur n'a pas été essayé à la main (même API que pour un compte, autorisée).
## 13/12/2026 — Lien « Accueil » dans le menu ; offres de la page d'accueil en carrousel, vraies offres seulement

- **Demande** :
  - pouvoir revenir à l'accueil depuis l'espace utilisateur ;
  - n'afficher que de vraies offres sur la page d'accueil. Avant, on y voyait « ville de seme », « Rendez-vous avec le Porte »… ;
  - les présenter en cartes qui défilent (carrousel), comme sur la page Offres, avec un extrait de la description.
- **Fait** :
  - `config/ph_nav.php` : entrée « Accueil » (`/`, icône maison) en tête de « Vue d'ensemble », dans la feuille « Plus » sur téléphone.
  - `JobSearchEngine::clearlyAnOffer()` : un intitulé doit contenir un mot de recrutement, un métier, un contrat, un stage ou une bourse. La catégorie seule ne suffit pas.
  - `pub_accueil.php` :
    - lecture des 120 offres les plus récentes, dont on garde 10 vraies offres, au plus 2 par employeur ;
    - carrousel à défilement horizontal (aimanté), avec des flèches sur ordinateur et la carte suivante visible sur téléphone ;
    - chaque carte reprend la page Offres : logo ou initiale, type (Emploi / Stage / Bourse), intitulé, employeur (« via domaine » si c'est un site), extrait de description, lieu, contrat, date ;
    - toute la carte ouvre l'offre ;
    - la fenêtre « Connecte-toi pour postuler » est retirée (les offres s'ouvriront sans compte, lot suivant).
- **Tests** :
  - PHP 1522 / 0, JS 10/10 ;
  - nouveaux contrôles : menu, `clearlyAnOffer`, carrousel.
  - Sur le site local, à 1346 px et 375 px : 10 cartes, pas de débordement de page.
- **Reste à faire** : utilisation sans compte (lot 1, en cours).
---

## 13/12/2026 — Liste des lettres de motivation alignée sur celle des CV

- **Demande** : afficher les lettres comme les CV, avec les mêmes options aux mêmes endroits. Avant :
  - deux présentations seulement, avec des icônes sans libellé ;
  - « Modifier la lettre » sous la date, et les autres icônes sur une autre ligne.
- **Fait** :
  - `letter-list.php` reprend la structure et les classes de `cv-list.php` (`cvl-*`) :
    - en-tête avec nombre, sous-titre et bouton « Nouvelle lettre » ;
    - trois présentations libellées : Cartes (par défaut), Grille, Liste ;
    - les mêmes boutons au même endroit : Modifier · Voir · Partager · ⋮ ;
    - en Grille, ⋮ est sur la feuille, Modifier et Voir apparaissent au survol ;
    - sur téléphone en Liste, il reste Modifier et ⋮ ;
    - sous le nom, le poste visé et l'entreprise.
  - La vignette reste la vraie lettre, réduite à la zone image de chaque présentation (haut de la lettre en Cartes, feuille entière en Grille, petite feuille en Liste).
  - `letter-list.css` ne garde que la vignette et les fenêtres propres aux lettres ; le reste vient de `cv-list.css`.
  - `letter-list.js` gère trois présentations (`cvl-mode-*`). Le choix est mémorisé dans `ph_letter_view` ; les anciennes valeurs restent valables.
- **Tests** :
  - PHP 1519 / 0, JS 10/10 (tests de la liste adaptés).
  - Sur le site local, à 1346 px et 375 px, en clair et en sombre : les trois présentations, le menu ⋮ (7 entrées) et l'aperçu fonctionnent.
- **Reste à faire** : rien.
---

## 13/12/2026 — Textes moins gras dans toute l'interface (600 au plus, comme le nom de la plateforme)

- **Demande** : les titres en gras sont trop appuyés, surtout dans les listes de CV et de lettres de motivation. Référence : le nom de la plateforme en haut de la barre latérale.
- **Constat** : nom de la plateforme en 600 à 14 px ; noms des lettres et des CV en 800.
- **Fait** :
  - toutes les graisses 650 à 900 (et `bold`) de l'interface passent à 600 : 663 occurrences dans 47 fichiers (pages utilisateur, connexion, pages héritées utilisateur, administration et accueil, CSS communes, éditeurs) ;
  - `<b>` et `<strong>` sont plafonnés à 600 dans `ph-typography.css` ;
  - les modèles de CV, lettres et portfolios, leurs aperçus, les impressions et les e-mails sont exclus : leur typographie appartient au document.
- **Tests** :
  - PHP 1519 réussis / 0 ; JS 10/10 ;
  - nouveau contrôle : aucune graisse au-delà de 600 dans les listes, les éditeurs, les pages utilisateur et l'administration.
  - Sur le site local, aucun texte au-delà de 600 sur Lettres, Mes CV, Tableau de bord, Offres, Paramètres et Abonnement.
- **Reste à faire** : rien.
---

## 13/12/2026 — Formulaire du CV : champs repérables au survol, zone « Importez votre ancien CV » visiblement cliquable

- **Demande** :
  - au passage du curseur, les champs (surtout Localisation) ne montrent pas qu'ils se modifient ;
  - la zone « Importez votre ancien CV » ne paraît pas cliquable : il faut un appel à l'action et un léger effet d'onde.
- **Constat** : en mode sombre, les bordures des champs étaient à 14 % d'opacité et rien ne changeait au survol. L'exemple « Cotonou, Bénin » de Localisation passait pour une valeur déjà saisie.
- **Fait** :
  - **Champs** :
    - bordure lisible au repos (clair et sombre) ;
    - bordure bleue et curseur texte au survol, anneau bleu à la saisie ;
    - exemples (placeholder) en italique, plus pâles.
  - **Zone d'import** :
    - l'état « survol » est affiché en permanence (pointillés bleus, fond bleu pâle, icône bleue) ;
    - vrai bouton « Importer mon CV » (pleine largeur sur téléphone) ;
    - onde légère autour de la zone pendant les premières secondes, coupée si l'utilisateur réduit les animations.
- **Modèles de lettres** : il y en a déjà autant que de modèles de CV (9 et 9). Les modèles d'un autre site ne sont pas recopiés (droits sur leurs créations). Le connecteur Canva n'est pas encore autorisé dans cette session.
- **Fichiers** : `public/css/cv-studio.css`, `public/css/ph-theme.css`, `public/js/cv-studio/studio.importer.js`, `tests/cv-studio/run.php`.
- **Tests** : PHP 1518 réussis / 0 ; JS 10/10. Vérifié sur le site local en 1440 px et en 375 px, en mode sombre.
- **Reste à faire** : rien pour cette demande.
---

## 13/12/2026 — Offres : catégories Emploi / Stage / Bourse, sites mémorisés par région, formulaire collé en haut ; « Moyens de paiement » retiré de la barre d'administration

- **Demande** :
  - le formulaire de recherche doit rester collé sous la barre du haut pendant le défilement ;
  - filtres Emploi, Stage, Bourse (et « Tout » par défaut), chacun optimisé dans ses propres fichiers ;
  - mémoriser les sites partout (surtout en Afrique) ;
  - chercher d'abord de nouveaux sites, puis les sites déjà connus, et ajouter les nouveaux au répertoire ;
  - retirer « Moyens de paiement » de la barre latérale de l'administration (géré dans API).
- **Fait** :
  - **Catégories** : `app/Services/Jobs/Categories/` (`Categorie` abstraite, `Emploi`, `Stage`, `Bourse`, registre `Categories` avec `classer()`). Chaque catégorie fixe :
    - les mots des requêtes dans la langue du pays ;
    - les sources :
      - emploi : listes directes, Google Jobs, sites, réseaux ;
      - stage : Google Jobs avec « stage / internship », sites de stages et d'emploi, organisations internationales, réseaux ;
      - bourse : sites de bourses du pays et du monde (`XX`), découverte, réseaux, sans Google Jobs ;
    - le signal qui reconnaît une annonce.
    - « Tout » = emploi en entier, plus stages et bourses en passage léger (sites connus, découverte une fois sur trois).
  - **Sites mémorisés** : `app/Services/Jobs/Sites/` (`Afrique` : une quarantaine de pays et des agrégateurs francophones et anglophones ; `Europe` ; `Monde` ; `Bourses` ; `Repertoire::depart()`). Ils entrent au répertoire `job_sites` avec leur catégorie.
  - **Ordre de recherche** : chaque collecte cherche d'abord de NOUVEAUX sites (sites connus exclus), puis interroge les sites connus qui rapportent le plus. Tout site où une offre est trouvée est mémorisé pour tous les utilisateurs.
  - **Base** : migration `2026_12_13_000005_job_categories`, additive et idempotente, ajoute `job_offers.categorie` et `job_sites.categorie`. Les anciennes offres ne sont pas réécrites : la recherche les range d'après leur intitulé. Le cache des recherches distingue les catégories (préfixe `stage:` / `bourse:`).
  - **Tri** :
    - listes de bénéficiaires, communiqués et procédures ne sont plus pris pour des offres ;
    - un « appel à candidatures » pour un recrutement reste un emploi.
  - **Page** :
    - sélecteur Tout / Emploi / Stage / Bourse (libellé et exemple du champ adaptés, choix mémorisé) ;
    - formulaire collé sous la barre du haut (`overflow-x:clip` au lieu de `hidden`, qui empêchait le collage), ombre quand il est collé ;
    - sur téléphone : mot-clé sur une ligne, ville et bouton sur la suivante.
  - **Administration** : entrée « Moyens de paiement » retirée de la barre latérale ; « API » reste en surbrillance sur cette page.
- **Fichiers** :
  - `app/Services/Jobs/Categories/*`, `app/Services/Jobs/Sites/*`, `app/Services/Jobs/JobSearchEngine.php` ;
  - `app/Http/Controllers/User/JobSearchController.php` ;
  - `app/Legacy/user_offres_emploi.php`, `app/Legacy/admin_layout.php` ;
  - `database/migrations/2026_12_13_000005_job_categories.php` ;
  - `tests/cv-studio/run.php`, `docs/ARCHITECTURE.md`.
- **Tests** :
  - PHP 1516 réussis / 0 ; JS 10/10 ;
  - nouveaux contrôles : classement des catégories, sites mémorisés, filtre de recherche, page, barre d'administration.
  - Sur le site local (base locale), en 375 px : « Stage » au Bénin donne 18 stages ; « Bourse » donne les bourses de l'enseignement supérieur béninois ; le formulaire reste collé à 68 px du haut.
- **Reste à faire** : en production, la migration s'applique seule au premier chargement.
---

## 13/12/2026 — Allure sobre (bleu dosé) sur les paiements, popups, Paramètres et administration ; offres des réseaux enrichies ; boutons du téléphone

- **Demande** :
  - retirer les signes « faits par une IA » (paiements, popups, Paramètres, administration), avec le bleu comme couleur de marque, dosé ;
  - « correspond au métier de… » au lieu de « correspond à votre métier » ;
  - fenêtre des offres LinkedIn/Facebook plus riche ;
  - sur téléphone : « Modèles » en bleu et « Modifier » bien visible (CV et lettres).
- **Fait** :
  - **Allure sobre** : passage outillé sur 46 fichiers (vues utilisateur, connexion, pages héritées utilisateur et administration, feuilles CSS communes ; modèles de CV, aperçus et e-mails exclus) :
    - rayons « pilule » ramenés à 8 px (sauf ronds et interrupteurs) ;
    - plus de soulèvement au survol ;
    - ombres colorées remplacées par une ombre neutre (anneaux de focus gardés) ;
    - majuscules forcées retirées ;
    - violet, rose et ancien bleu `#4361ee` passés au bleu `#173dff` / `#1230d6`.
  - **Offres** :
    - `JobSearchEngine::socialFields()` lit les titres « X hiring Y in Z », « Auteur on LinkedIn: … », « Titre - Entreprise - Lieu », l'auteur dans l'adresse, et ajoute les extraits complémentaires ;
    - `facts()` repère contrat, date limite, salaire, e-mails et téléphones ;
    - la fenêtre affiche une fiche (source, publié par, lieu, contrat, dates, salaire, contacts cliquables) et une note pour les publications des réseaux ;
    - libellés « Correspond au métier de … ».
  - **Téléphone** :
    - « Modèles » du formulaire du CV en bleu comme « Voir le CV » ;
    - « Modifier » des CV en bleu pâle bordé de bleu, visible aussi en grille et en liste ;
    - les lettres ont un bouton « Modifier la lettre » (« Lire la lettre » si partagée en lecture).
- **Fichiers** :
  - les 46 fichiers du passage sobre ;
  - `app/Services/Jobs/JobSearchEngine.php`, `app/Legacy/user_offres_emploi.php` ;
  - `public/css/cv-studio.css`, `cv-list.css`, `letter-list.css`, `ph-theme.css` ;
  - `resources/views/user/partials/letter-list.php` ;
  - `tests/cv-studio/run.php`.
- **Tests** :
  - PHP 1504 réussis / 0 ; JS 10/10 ;
  - nouveaux contrôles : socialFields, facts, fiche de l'offre, boutons du téléphone ;
  - attentes de couleur mises à jour.
  - Vérifié sur le site local en 375 px (CV, lettres, formulaire du CV) et en mode sombre.
- **Reste à faire** : contrôle visuel page par page de l'administration en clair et en sombre.

---

## 13/12/2026 — INCIDENT : tests lancés sur la base de production, puis nettoyage

- **Cause** : `php tests/cv-studio/run.php` lancé directement (sans `tools/dev/tests.ps1`) : la connexion du `.env`, celle de la production, a été utilisée 3 fois (13:32, 13:40, 13:46). Les groupes « Moteur d'offres » et « IA Gratuit / Optimisé » écrivent dans la base par défaut.
- **Effets constatés** (inspection en lecture seule) :
  - **Clés API** : la clé OpenRouter (copie du .env) a été supprimée et remplacée par une fausse clé « Payante » ; 3 fausses clés SerpApi ont été ajoutées.
  - **Données de test** :
    - 17 offres (id 19 à 35) ;
    - 3 CV de test (id 73 à 75) dans les comptes 77 et 79 ;
    - 14 sites, 3 recherches en cache, 3 synonymes ;
    - 9 appels comptés ;
    - réglage `ai_model.letter`.
- **Réparation** :
  - sauvegarde préalable des lignes : `docs/prive/sauvegardes/prod_incident_tests_20261213_135015.json`, non publiée ;
  - avec l'accord de l'utilisateur, suppression de ces 46 lignes seulement (identifiants ET horodatages du 13/12 entre 13:30 et 13:50), en une transaction ;
  - vérification en lecture : plus aucune donnée de test.
  - La clé OpenRouter du `.env` est de nouveau utilisée ; elle est recopiée en base à la prochaine ouverture d'Administration › API.
- **Prévention** : `tests/cv-studio/run.php` impose lui-même SQLite en mémoire avant de démarrer l'application, et s'arrête (code 2) si ce n'est pas le cas. Vérifié par un lancement direct.
- **Autre correction** : ce journal avait été réencodé par erreur dans la publication précédente (« Ã© » au lieu de « é ») ; il est rétabli à partir de la version d'avant.
- **Reste à faire** : si une clé SerpApi avait été saisie à la main dans l'administration, la saisir de nouveau (le `.env` n'en contient pas).

## 13/12/2026 — Offres pour tous les pays (LinkedIn + Facebook partout), fenêtre d'offre immédiate, clés API modifiables, boutons des popups alignés

- **Demandes** :
  - Ne privilégier aucun pays ; chaque pays doit avoir au moins des offres LinkedIn et Facebook.
  - La fenêtre d'une offre tarde à s'afficher ; sur LinkedIn elle montrait « page introuvable » en 20 langues.
  - Administration › API : icônes de suppression bien rouges en mode sombre ; bouton « Modifier » qui remplit le formulaire, clé affichable / masquable.
  - Tout le site, format ordinateur : boutons des popups sur une même ligne.
- **Changements** :
  - **Moteur, monde entier** :
    - LinkedIn / Facebook interrogés à CHAQUE collecte (avant : seulement si moins de 8 offres) ;
    - un réseau absent de la requête commune est cherché seul ;
    - mots de recrutement dans la langue du pays (fr, en, es, pt, ar : `lang()`, `RECRUIT_WORDS`), `hl` et requêtes de découverte de sites adaptés.
  - **« Tous les pays »** :
    - rotation horaire sur 42 pays de tous les continents (`WORLD_ROTATION`, `mix()`) au lieu de Bénin, Côte d'Ivoire et Sénégal ;
    - 1re page : 4 offres les plus récentes de CHAQUE pays présent, en alternance.
  - **Fenêtre d'offre** :
    - ouverture immédiate avec l'extrait ;
    - texte complet préchargé au survol / toucher et pour les 3 premières offres ;
    - lecture de la page d'origine limitée à 6 s (au lieu de 25 s) ;
    - LinkedIn / Facebook jamais lus (connexion exigée) ;
    - pages d'erreur reconnues (`isErrorPage`, plusieurs langues et écritures) : jamais enregistrées, celles déjà en base effacées ;
    - limite de la route détail portée à 120 / min (préchargement).
  - **Administration › API** :
    - bouton « Modifier » : action `reveal` (clé déchiffrée pour le formulaire, réponse `no-store`, permission settings + CSRF) et `update` (clé rechiffrée seulement si changée) ;
    - suppression rouge (claire et sombre).
  - **Popups, format ordinateur** :
    - balayage automatique des 15 pages d'administration, 14 pages utilisateur et de l'accueil, popups masqués et confirmations créées à la demande compris ;
    - 3 popups avaient des boutons empilés, désormais centrés (560 px) avec les boutons sur une ligne : « Modèle non disponible » (CV, portfolio), « Portfolio enregistré », offre de l'accueil.
- **Fichiers** : `app/Services/Jobs/JobSearchEngine.php`, `app/Services/ApiKeyStore.php`, `app/Legacy/admin_api.php`, `app/Legacy/user_offres_emploi.php`, `app/Support/Legacy/jobs.php`, `app/Legacy/pub_accueil.php`, `resources/views/user/cv-editor.php`, `resources/views/user/portfolio-editor.php`, `routes/web.php`, `tests/cv-studio/run.php`, `docs/JOURNAL.md`.
- **Décisions** : aucune.
- **Tests lancés** :
  - `.\tools\dev\tests.ps1` : PHP 1495 réussis / 0 échoué avant les derniers tests ajoutés ; JS 10/10.
  - Dernière série PHP : voir la demande de fusion.
  - Site local :
    - « Modifier » remplit le formulaire et l'œil affiche la clé ; enregistrement puis retour à « Ajouter » vérifiés ;
    - suppression rouge (#f87171) en sombre ;
    - fenêtre d'offre LinkedIn ouverte en 13 ms avec son texte ;
    - popups alignés (CV, portfolio).
- **Reste à faire** :
  - en production, vérifier une collecte réelle LinkedIn / Facebook sur un pays hors Afrique ;
  - chaque collecte peut coûter jusqu'à 2 recherches SerpApi de plus (réseau absent).

## 13/12/2026 — Offres : profil CV/portfolio à l'arrivée, pays du visiteur, suggestions, listes des sites locaux lues directement

- **Demandes** :
  - Analyser cv.fr (compte de l'utilisateur dans Chrome) et d'autres sites, y compris les sources locales.
  - Recherche sans résultat : suggérer d'autres mots, des synonymes.
  - Champ vide à l'arrivée : offres d'après les mots-clés de TOUS les CV et portfolios (postes, compétences).
  - Pays par défaut : celui d'où l'utilisateur visite le site.
  - Sans profil : offres générales.
- **Analyse** :
  - **cv.fr** (`/app/jobs`, API `/api/jobs?countryCode=…&jobsPosition=…&jobsLocation=…&jobsRadius=100`) :
    - il s'appuie aussi sur SerpApi / Google Jobs ;
    - poste et ville sont pré-remplis depuis le profil ;
    - le choix du pays se fait dans une liste avec recherche ;
    - les résultats ont un `score` de correspondance et un salaire ;
    - les offres sont verrouillées sans abonnement ;
    - Niger sans mot-clé : 0 offre (le nôtre en trouvait 16).
  - **Sources locales**, lues avec NOS extracteurs : emploibenin 25, emploisenegal 25, tanitjobs 20, emploiguinee 19, emploiburkina 19, mediacongo 19, minajobs 24, emploitic 10, rekrute 7.
  - **Bogue trouvé** : sur les sites Drupal, le `<body>` porte la classe « one-sidebar sidebar-second ». Elle faisait passer tous les liens de la page pour une barre latérale, donc 0 offre.
- **Changements** :
  - `jobs.php` : l'analyse des zones s'arrête à `body`.
  - `crawlListing()` :
    - un lien d'offre est aussi reconnu à son numéro d'annonce ;
    - « appel d'offres », « candidature spontanée » et autres textes de ce genre sont écartés.
  - `LISTING_URLS` + `crawlDirect()` : listes des sites locaux lues directement au début de chaque collecte (12 s au plus). C'est gratuit et fonctionne même sans clé SerpApi. Pendant les tests, aucun appel réseau n'est fait (`JOBS_NO_NETWORK`).
  - `profile()` : postes visés, compétences les plus citées, villes et pays, tirés de tous les CV et portfolios.
  - `recommended()` utilise les postes puis les compétences et ajoute un `score` (ville, mots du profil retrouvés). La page s'ouvre sur l'onglet « Pour vous » quand un profil existe ; sinon, elle montre toutes les offres du pays.
  - `suggestions()` : quand une recherche ne donne rien, la page propose des recherches cliquables (mot principal, synonymes).
  - Pays par défaut, dans l'ordre :
    1. pays du profil ;
    2. pays du visiteur, avec `visitorCountry()` : en-tête CDN, sinon géolocalisation IP via `VisitTracker::geo(…, true)`, avec cache de 24 h ;
    3. région de la langue du navigateur ;
    4. « Tous les pays ».
  - Affichage : les anciennes pages de listes ou de catégories ne sont plus montrées (`listingTitle()`), et les doublons sont réunis.
- **Fichiers** : `app/Services/Jobs/JobSearchEngine.php`, `app/Support/Legacy/jobs.php`, `app/Services/VisitTracker.php`, `app/Legacy/user_offres_emploi.php`, `tests/cv-studio/run.php`.
- **Décisions** : aucune.
- **Tests lancés** :
  - `.\tools\dev\tests.ps1` : PHP 1486 réussis, 0 échoué ; JS 10/10.
  - Site local :
    - arrivée → onglet « Pour vous » ouvert, avec des scores ;
    - « souffleur de verre artisanal » → aucune offre, avec la suggestion « souffleur » ;
    - collecte au Bénin → 23 offres lues directement sur emploibenin.com.
- **Reste à faire / points d'attention** :
  - La géolocalisation IP envoie l'adresse IP du visiteur à ip-api.com, comme le suivi des visites quand `PH_GEOIP=true`, mais ici sans ce réglage. Une seule fois par adresse et par 24 h.
  - La liste `LISTING_URLS` est à surveiller : un site qui change sa page renvoie simplement 0 offre, et les autres sources prennent le relais.

## 13/12/2026 — Offres : pays tapé librement, « Recommandées pour vous », domaines (modèle simoon-cv) ; studio de CV en mode sombre complet

- **Demandes** :
  - Mode sombre : le panneau des traductions du CV (langue, date, format de page) restait blanc ; « il faut bien faire les choses ».
  - Offres : « l'utilisateur, s'il ne voit pas son pays, peut taper son pays ».
  - Analyser les sites d'emploi ouverts dans Chrome (compte simoon-cv de l'utilisateur) et implémenter ce modèle.
- **Ce qu'on a vu chez simoon-cv** (compte fictif de l'utilisateur, `/account/job-offers`) :
  - deux onglets : « Recommandées pour vous » et « Toutes les offres » ;
  - chaque recommandation dit pourquoi elle est proposée (« Correspond à votre métier : … · À Cotonou ») ;
  - un filtre « Tous les domaines » ;
  - des fourchettes de salaire (non reprises : nos sources ne donnent pas de salaire fiable).
- **Changements** :
  - **Mode sombre, studio de CV** (`public/css/ph-theme.css`) : toutes les surfaces blanches de `cv-studio.css` passent en sombre. Cela couvre :
    - le panneau Langue/Date/Format, la fenêtre « Traduire en … ? » et son bouton « Conserver mon texte », jusque-là blanc et illisible ;
    - les menus, les onglets, les cartes, les champs et la barre d'aperçu ;
    - les variables de la barre du haut (`--tb-*`) et l'en-tête de l'aperçu sur mobile.
    Les règles passent par `:where()` : les états actifs gardent leur couleur. La feuille du CV reste blanche. Vérifié à l'écran, sur ordinateur et en 375 px.
  - **Pays libre** :
    - `config/pays_monde.php` : 196 pays, avec leur nom français et le nom attendu par Google ;
    - `JobSearchEngine::world()`, `countryName()`, `locationName()` ;
    - `resolveCountry()` : nom français ou anglais, avec ou sans accents, code à 2 lettres, alias (rdc, usa, uk…), ou début de nom sans ambiguïté ;
    - `country()` accepte n'importe quel pays ;
    - page : champ texte avec liste de suggestions (`#jsPaysTxt` + `datalist`), contrôlé à Entrée et quand on quitte le champ ; un pays inconnu est signalé en rouge. Pour un pays sans site de départ, le moteur part en mode découverte.
  - **Modèle simoon-cv** :
    - `recommended()` cherche les offres d'après le titre du poste des CV (et du portfolio). Les offres de la ville du CV passent en premier ; chacune porte sa raison dans `match`. Si un métier n'a pas été cherché récemment, la collecte se lance en arrière-plan.
    - `domainOf()` et `DOMAINS` (13 domaines) remplissent le filtre « Tous les domaines », qui ne montre que les domaines présents.
    - `sameOffer()` écarte les doublons : même intitulé, même employeur, même pays, moins de 60 jours. Ce cas a été vu sur le Nigeria, avec deux annonces LinkedIn identiques.
    - Route : `GET /api/utilisateur/offres/recommandees`.
- **Fichiers** : `config/pays_monde.php` (nouveau), `app/Services/Jobs/JobSearchEngine.php`, `app/Http/Controllers/User/JobSearchController.php`, `routes/web.php`, `app/Legacy/user_offres_emploi.php`, `public/css/ph-theme.css`, `tests/cv-studio/run.php`.
- **Décisions** : aucune.
- **Tests lancés** :
  - `.\tools\dev\tests.ps1` : PHP 1475 réussis, 0 échoué ; JS 10/10.
  - Site local, mode sombre : panneau de langue, fenêtre de traduction, 9 panneaux de la barre d'outils, import, photo, signature, enregistrement et mobile, sans aucune surface claire restante.
  - Pays « Atlantide » refusé ; « nigeria » donne 10 offres réelles (SerpApi).
  - Onglet « Recommandées » : 15 offres « Correspond à votre métier : Comptable » (titre de poste mis sur le CV de test de la base locale).
- **Reste à faire** :
  - En local, la clé IA est factice : pour un pays anglophone, le mot-clé reste en français. En production, les synonymes IA (`job_synonyms`) donnent les intitulés locaux.
  - Pas de salaire affiché : les sources n'en donnent pas de façon fiable.

## 13/12/2026 — Moteur d'offres : des résultats pour tous les pays ; recommandations du CV à chaque téléchargement

- **Demandes** :
  - France (et d'autres pays) : « aucun résultat » alors que SerpApi doit chercher sur Google ; le moteur doit fouiller lui-même les sites, garder les sites trouvés par pays, en chercher de nouveaux, et aller aussi sur LinkedIn et Facebook. S'inspirer des sources de simoon-cv.
  - CV : la fenêtre « Avant de télécharger » ne vient pas toujours quand des informations manquent, et ne revient plus après « Télécharger quand même ».
- **Causes trouvées** :
  - Google Jobs était interrogé sans le paramètre `location` : SerpApi cherche alors depuis ses serveurs, hors du pays, et Google répond « aucun résultat ». Vérifié : « comptable » en France donne 0 offre sans `location`, 10 avec `location=France`.
  - Cette réponse arrive en HTTP 200 avec un champ `error`, et elle était prise pour une clé refusée. La collecte s'arrêtait là : la recherche sur les sites du pays n'était jamais lancée, et rien n'était trouvé.
  - Les résultats Google sur les sites étaient souvent des pages de LISTES (« Offres d'emploi Comptable »), enregistrées comme si c'étaient des offres.
  - CV : un repère de session cachait la fenêtre après « Télécharger quand même » (et ce repère était commun à tous les CV pas encore enregistrés) ; un bloc ajouté mais vide comptait comme rempli ; la fenêtre gardait un fond blanc en mode sombre.
- **Changements** (`app/Services/Jobs/JobSearchEngine.php`) :
  - `LOCATIONS` : Google Jobs cherche dans le pays choisi. Si Google ne connaît pas le lieu, la recherche est refaite sans lui.
  - `serp()` : « aucun résultat » n'est plus une erreur de clé. Le vrai message de SerpApi est rapporté.
  - `isListingPage()` + `crawlListing()` : les pages de listes trouvées (3 au plus, 10 s au plus) sont fouillées par le moteur. Il prend d'abord les offres JobPosting, sinon les liens d'offres du site. Il garde le mot-clé et ses synonymes et écarte les offres expirées.
  - `searchSocial()` : si la récolte reste maigre (moins de 8 offres), une requête Google sur `linkedin.com/jobs/view`, `linkedin.com/posts` et `facebook.com`. Seules les publications de recrutement sont gardées, pas les noms de pages ou de groupes.
  - `notAnOffer()` : fiches métier, guides et articles « salaire » écartés.
  - `SEED_SITES` : chaque pays d'Afrique a maintenant au moins un site de départ (alertejob.org, agrégateur repéré chez simoon-cv, ainsi que emploibenin.com, emploi.ci, jobkonect.ai, emploidakar.com, emploi.cm…). France : hellowork.com, taf4all.fr.
  - `set_time_limit(90)` pendant une collecte.
  - Page : « Recherche des offres sur Internet… » au lieu de « aucune offre » pendant la collecte.
  - CV (`studio.download.js`) : recommandations à chaque téléchargement tant qu'un élément manque ; seuls les blocs remplis comptent. `ph-theme.css` : fenêtres du studio sombres et lisibles.
- **Fonctionnement du moteur** (rappel) :
  1. Une recherche affiche tout de suite les offres déjà en base pour le pays.
  2. En arrière-plan, la collecte appelle d'abord Google Jobs (localisé).
  3. Puis Google Search sur les sites du répertoire du pays. Une fois sur cinq, des sites nouveaux sont cherchés en excluant ceux déjà connus.
  4. Les pages de listes trouvées sont fouillées.
  5. Si la récolte est maigre, la collecte cherche sur LinkedIn et Facebook.
  6. Chaque site qui rapporte des offres entre au répertoire du pays. Il devient actif à 2 offres et passe en pause s'il reste absent des résultats 3 fois de suite. La même recherche n'est pas refaite avant 12 h ; refaite ensuite, elle demande la page suivante de Google Jobs.
- **Vérification sur le site local** (vraies requêtes SerpApi, Free Plan, environ 15 recherches utilisées) :
  - France « infirmier » : 11 offres (Hôpital Cochin, Hays…) ;
  - Bénin « comptable » : 15 offres (emploibenin.com fouillé) ;
  - Togo « commercial » : 15 offres (TotalEnergies, JAXE…) ;
  - Gabon « chauffeur » : 2 offres ;
  - Niger sans mot-clé : 16 offres (alertejob.org).
  - CV : la fenêtre revient au 2e téléchargement ; une formation vide reste signalée.
- **Tests lancés** : `.\tools\dev\tests.ps1`. La collecte simulée enchaîne Google Jobs sans résultat, la page de liste fouillée, puis LinkedIn et Facebook. S'y ajoutent les tests des filtres et de la fenêtre du CV.
- **Limite** : le Free Plan SerpApi donne 250 recherches par mois, et une collecte en utilise 2 ou 3. Au-delà, il faut une formule payante ou des clés supplémentaires (Administration › API).

---

## 13/12/2026 — Offres d'emploi : description complète dans la fenêtre de l'offre

- **Demande** : à l'ouverture d'une offre, le texte de la fenêtre est toujours tronqué.
- **Cause** : la fenêtre affichait bien tout le texte enregistré, mais l'enregistrement est déjà coupé. Les offres trouvées par Google ne gardent que l'extrait de recherche (deux lignes), et l'import RSS ne garde que 280 caractères.
- **Changements** :
  - `JobSearchEngine::detail()` + route `GET /api/utilisateur/offres/detail/{id}` (30/min) : si la description fait moins de 700 caractères, la page d'origine est lue une fois (`jobsHttpGet` → `pf_safe_fetch`, adresses publiques uniquement ; repère en cache 7 jours). Le texte complet est enregistré dans `job_offers.description` pour les visiteurs suivants.
  - `extractDescription()` cherche le texte dans cet ordre : JobPosting en JSON-LD, puis bloc « description / offre / annonce / entry-content » de la page (sans menu ni pied), puis `article` / `main`, puis méta-description. `toText()` garde les paragraphes et les puces.
  - `user_offres_emploi.php` : la fenêtre affiche « Chargement de la description complète… » puis le texte complet, en paragraphes. Les titres longs passent à la ligne.
- **Vérification** : site local, 6 offres réelles (emploisenegal, emploibenin, Mon Job…). Texte complet en 0,3 à 3 s, mise en page contrôlée à l'écran.
- **Tests lancés** : `.\tools\dev\tests.ps1` (PHP 1453 réussis / 0 échec, dont 6 nouveaux ; JS 10/10).
- **À noter** : plusieurs offres collectées par Google sont marquées « Annonce expirée » sur leur site (parfois depuis 2021) ; elles restent affichées comme actives.

---

## 13/12/2026 — Modèles Gris / Orange / Vert refaits, liste des CV sans excès de bleu, police unique

- **Demandes** :
  - remplacer les modèles « CV Gris », « CV Orange » et « CV Vert » par les trois modèles des captures fournies par le propriétaire ;
  - la page « Mes CV » met du bleu partout ;
  - une seule police, celle des Offres d'emploi, dans les deux panneaux, du haut en bas.
- **Changements** :
  - `resources/views/cv/templates/cvgray.php` → « Révolutionnaire » : colonne rose à bord oblique, nom en serif, titre doré, compétences en étiquettes, titres de section alignés à droite avec filet et point doré, dates en pastille.
  - `cvorange.php` → « Émeraude Pro » : colonne bleu nuit, photo ronde cerclée, coordonnées à pastilles, titres en ruban à pointe, compétences avec barre de niveau, nom en capitales (prénom en couleur).
  - `cvgreen.php` → « Canadien Standard » : une seule colonne noir et gris, sans photo, profil encadré, compétences sur deux colonnes, dates à droite.
  - Même mécanique du studio : sections, ordre, sections ajoutées, couleurs, jetons, inversion des colonnes (sauf « Vert », une seule colonne).
  - `app/Support/Legacy/cv_custom.php` : colonnes d'origine (Orange : compétences et logiciels dans la colonne latérale ; Vert : tout en colonne principale). `config/cv_studio_templates.php` : couleurs d'origine, motif, inversion. `tools/cv-studio/token-maps.json` mis à jour. Vignettes `public/img/cv-templates/{cvgray,cvorange,cvgreen}.jpg` régénérées avec le CV de démonstration.
  - `public/css/cv-list.css` § 8 : le bleu ne reste que sur « Nouveau CV ». Le compteur, le sélecteur de présentation, les initiales, « Modifier » (contour) et « Voir » (discret) passent en neutre ; « Publié » passe en vert.
  - `public/css/ph-theme.css` : police unique Inter sur tous les éléments des deux panneaux (titres en police de titre, textes à chasse fixe, éditeur de lettre compris). Exceptions : aperçus de documents et échantillons de police ou de signature.
- **Vérification** :
  - aperçu des trois modèles sur le site local, comparé aux captures ;
  - relevé de la police calculée de chaque texte sur 7 pages utilisateur et 15 pages admin : Inter seule, hors panneau de débogage caché ;
  - liste des CV contrôlée en clair et en sombre.
- **Tests lancés** : `.\tools\dev\tests.ps1` (PHP 1447 réussis / 0 échec, JS 10/10). Le test « barre latérale » tient compte des modèles à une seule colonne.

---

## 13/12/2026 — Thème sombre : tout en noir pur (cartes, Lettres, éditeur de lettre, téléphone)

- **Demande** : sur certaines pages (Offres d'emploi), le menu et la barre du haut étaient bien noirs mais pas le reste de la page.
- **Cause** :
  - les cartes, qui couvrent presque toute la zone de contenu, étaient en `#0a0a0a` et non en noir ;
  - la page Lettres redéfinit `--bg` sur `body` (`letter-list.css`), ce qui annulait le noir posé sur `html` ;
  - l'éditeur de lettre ne chargeait pas du tout le thème ;
  - sur téléphone, la barre du bas et la feuille « Plus » restaient blanches.
- **Changements** :
  - `public/css/ph-theme.css` : cartes et surfaces en `#000` (délimitées par une bordure fine), `--bg` reposé sur `body`, barre du bas et feuille « Plus » noires ;
  - règles sombres complètes de l'éditeur de lettre ; en-tête du réseau social, en-têtes de l'éditeur de CV et rangée d'actions des modèles admin en noir.
  - `resources/views/user/lettre-editor.php` : chargement du thème.
- **Vérification** : relevé automatique du fond calculé de chaque zone sur 15 pages utilisateur (dont les éditeurs de CV et de lettre) et 15 pages admin, sur ordinateur et téléphone, en mode « Système » avec un appareil réglé en sombre. Plus aucun fond gris, clair ou teinté, hors aperçus de documents et vignettes de modèles.
- **Fichiers** : `public/css/ph-theme.css`, `resources/views/user/lettre-editor.php`, `tests/cv-studio/run.php`.
- **Tests lancés** : `.\tools\dev\tests.ps1` (PHP 1444 réussis / 0 échec, JS 10/10).

---

## 13/12/2026 — Thème sombre : noir pur, survols sans fond blanc, aucun dégradé

- **Demande** : en sombre, les cartes des Offres d'emploi devenaient blanches au survol. Le propriétaire veut aussi un noir pur, sans dégradé, et que rien ne reste à corriger sur les autres pages.
- **Changements** (`public/css/ph-theme.css`) :
  - Noir pur : fond `#000`, cartes `#0a0a0a` avec bordure, champs `#000`.
  - Toutes les règles de survol, de saisie et d'état actif à fond clair (relevées dans les feuilles de style de toutes les pages des deux panneaux) deviennent un léger voile gris, bleu, vert ou rouge.
  - Menus, fenêtres et panneaux qui n'apparaissent qu'à l'usage passés en sombre : détail d'une offre, partage, modèles, émojis, menus de l'éditeur de CV…
  - Textes foncés fixes rendus lisibles, et bleu foncé éclairci.
  - Boutons communs (`ph-buttons.css`) en version sombre.
  - Dégradés décoratifs remplacés par une couleur pleine. Restent seulement l'anneau de score des offres, qui est un indicateur, et les vignettes de modèles, qui montrent leur rendu.
- **Fichiers** : `public/css/ph-theme.css`, `tests/cv-studio/run.php`, `docs/DECISIONS.md` (D-039 précisée).
- **Décisions** : D-039 mise à jour (noir pur, aucun dégradé).
- **Tests lancés** :
  - `.\tools\dev\tests.ps1` → PHP 1442 / 0, JS 10/10.
  - Contrôle automatique des 13 pages utilisateur et des 14 pages admin : règles de survol et d'état, blocs clairs y compris cachés, textes foncés, dégradés.
  - À l'écran : survol d'une carte et détail d'une offre, menu de l'éditeur de CV, liste des lettres.
- **Documentation mise à jour** : ce journal, `DECISIONS.md`.
- **Reste à faire / points d'attention** : une nouvelle page qui écrit un fond clair au survol doit avoir sa ligne dans `ph-theme.css`.
## 13/12/2026 — Thème Système / Clair / Sombre, menu admin comme celui de l'utilisateur, notifications de la page API

- **Demande** :
  - notifications sur la page API comme sur Moyens de paiement ;
  - sur le Tableau de bord, « API » n'apparaissait pas dans le menu ;
  - menu de l'administration avec les couleurs, le style et la police du menu utilisateur ;
  - thème Système par défaut sur les deux panneaux, réglable dans Paramètres, avec un noir bien foncé.
- **Changements** :
  - `Theme` et `ph-theme.css` (nouveaux) : thème posé sur `<html>` dès le chargement, cookie `ph_theme`, suit l'appareil en direct.
  - Le choix Système / Clair / Sombre est dans Paramètres (utilisateur : onglet Profil ; administration : onglet « Mon compte », anciennement « Mot de passe »), avec une notification.
  - Le Tableau de bord admin utilise le menu commun : sa copie à part n'avait pas « API ». Le menu admin reprend les variables `--phs-*` du menu utilisateur.
  - Page API : notifications pour l'ajout, le test, le mode, l'activation, la suppression et le modèle, plus la fenêtre de confirmation du site pour la suppression. Le menu mobile y fonctionne aussi (`adminFooterScripts`).
- **Fichiers** : `app/Support/Ui/Theme.php`, `public/css/ph-theme.css`, `app/Legacy/admin_layout.php`, `admin_dashboard.php`, `admin_settings.php`, `admin_api.php`, `user_parametres.php`, `resources/views/user/partials/sidebar.php`, `tests/cv-studio/run.php`.
- **Décisions** : D-039.
- **Tests lancés** :
  - `.\tools\dev\tests.ps1` → PHP 1441 / 0, JS 10/10.
  - Site local : les 14 pages admin et les 12 pages utilisateur ont été contrôlées automatiquement en sombre (aucun bloc blanc ni texte foncé restant, sauf les aperçus de documents, voulus). Éditeur de CV vérifié. Choix du thème et notification vérifiés.
- **Documentation mise à jour** : ce journal, `DECISIONS.md`.
- **Reste à faire / points d'attention** : une page qui écrit ses couleurs en dur peut demander un ajout dans `ph-theme.css`.
## 13/12/2026 — Administration › API : présentation de la page Moyens de paiement, œil afficher / masquer sur les clés

- **Demande** : donner aux onglets OpenRouter et SerpApi la présentation de la page Moyens de paiement, en respectant les règles anti-IA, et ajouter un bouton pour afficher ou masquer les clés dans le formulaire.
- **Changements** :
  - `admin_api.php` : cartes à en-tête et icône, nombre de clés, tableau Nom / Mode ou Quota / Active / Actions, interrupteur « Active », boutons Tester et Supprimer, formulaire d'ajout avec aide sous chaque champ. Le tableau « Modèle utilisé par chaque service » reprend la même présentation, et les onglets sont soulignés.
  - Version sobre : pas de majuscules forcées, pas de pastilles arrondies, pas d'ombre colorée ni de soulèvement.
  - Œil afficher / masquer sur le champ de clé (OpenRouter, SerpApi) et sur les champs « Clé publique » et « Clé secrète » de la page Moyens de paiement, fenêtre de modification comprise. Le reste de cette page est inchangé.
- **Fichiers** : `app/Legacy/admin_api.php`, `app/Legacy/admin_payment_methods.php`, `tests/cv-studio/run.php`.
- **Décisions** : aucune.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP 1434 / 0, JS 10/10. Site local à 1280 px et 375 px : œil, interrupteur (désactiver puis réactiver), onglet SerpApi, 4 yeux dans l'onglet paiement, aucun défilement horizontal.
- **Documentation mise à jour** : ce journal.
- **Reste à faire / points d'attention** : aucun.
## 13/12/2026 — CV : curseur de niveau à paliers nommés, nom du logiciel sur toute la largeur

- **Demande** : remplacer les boutons 1 à 5 par un curseur dont chaque palier est nommé (pour les langues, normé : B1, intermédiaire…), et donner au champ du nom du logiciel la largeur de la section.
- **Changements** :
  - Compétences et logiciels : curseur de 5 paliers, de Notions à Expert.
  - Langues : curseur A1-A2 · B1-B2 · C1-C2 · Bilingue · Natif, avec la légende « Intermédiaire (B1-B2) » ; « Autre : je l'écris » est conservé.
  - Les données et les modèles de CV ne changent pas : les boutons et pastilles d'origine restent dans la page, masqués, et portent la valeur.
  - Le champ « Nom du logiciel » n'est plus dans une grille à 2 colonnes.
- **Fichiers** : `resources/views/user/cv-editor.php`, `tests/cv-studio/js/levels.test.cjs`, `tests/cv-studio/run.php`, `docs/CV_STUDIO.md` § 25.
- **Décisions** : aucune.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP 1431 / 0, JS 10/10 (9 nouveaux cas dans `levels.test.cjs`). Site local à 1280 px et 375 px : curseur, clic sur un palier, langue C1-C2, « Autre » puis retour sur un palier ; entrées de test retirées ensuite.
- **Documentation mise à jour** : ce journal, `CV_STUDIO.md` § 25.
- **Reste à faire / points d'attention** : aucun.
## 13/12/2026 — IA « Gratuit / Optimisé » par service ; « /admin » mène au tableau de bord

- **Demande** : sur la clé OpenRouter, choisir « Gratuit » (`openrouter/free` pour tout) ou « Optimisé » (pour chaque service, le modèle le moins cher qui fait bien le travail). Accès admin impossible en local. Les paramètres du site restent dans le `.env`.
- **Changements** :
  - `AiModels` (nouveau) : 5 services avec leurs modèles candidats ; le moins cher est retenu d'après les prix en direct d'OpenRouter (liste publique, gardée 12 h en cache). Relève jusqu'au modèle gratuit ; modèle imposable par service.
  - `AiTextService::complete()` : nom du service et relève d'un modèle à l'autre. Lettre, CV, offres, traduction et import du CV (`pub_api_ai_extract.php`) passent tous par ce choix.
  - Administration › API › OpenRouter : mode à l'ajout et sur chaque clé, tableau « Modèle utilisé par chaque service » avec le coût pour 1 000 appels.
  - Migration `2026_12_13_000004_ai_modes_site_config` : colonne `api_keys.mode` et table `site_config` (modèle imposé), idempotente.
  - `/admin` : tableau de bord pour un administrateur, page de connexion pour un visiteur.
  - Local : l'accès admin fonctionnait déjà avec le compte de test. C'est `/admin` seul qui affichait 404, tout comme une session ouverte avec un compte normal.
- **Fichiers** : `app/Services/Ai/AiModels.php`, `app/Services/Ai/AiTextService.php`, `app/Services/SiteConfig.php`, `app/Services/ApiKeyStore.php`, `app/Providers/AppServiceProvider.php`, `app/Legacy/admin_api.php`, `app/Legacy/pub_api_ai_extract.php`, `app/Services/Letter/LetterAiService.php`, `app/Services/Portfolio/CvAiService.php`, `app/Services/Jobs/JobSearchEngine.php`, `app/Support/Cv/CvI18n.php`, `routes/web.php`, `database/migrations/2026_12_13_000004_ai_modes_site_config.php`, `tests/cv-studio/run.php`.
- **Décisions** : D-038.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP 1429 / 0, JS 10/10. Site local : `/admin` → tableau de bord ; passage d'une clé en « Optimisé » → modèles et coûts réels affichés (import CV : mistral-small-3.2, offres : mistral-nemo…).
- **Documentation mise à jour** : ce journal, `DECISIONS.md` (D-038).
- **Reste à faire / points d'attention** : un vrai appel payant n'a pas été fait (la clé locale est factice) ; à essayer en ligne avec la clé payante.
## 13/12/2026 — CV : bouton « Supprimer » du saut de page visible (comme cv.fr)

- **Demande** : après « Insérer un saut de page », pouvoir le supprimer dans le formulaire, comme sur cv.fr.
- **Changements** : la ligne « Saut de page » et sa corbeille existaient déjà, mais une règle de la liste des entrées remettait la ligne en `display:block`. Le trait n'avait donc plus de largeur, et la corbeille, grise et minuscule, ne se voyait pas. La ligne s'affiche maintenant ainsi : « Saut de page », un trait pointillé sur toute la largeur, les flèches ↑ ↓, puis un bouton rouge « 🗑 Supprimer ».
- **Fichiers** : `public/css/cv-studio.css`, `tests/cv-studio/run.php`.
- **Décisions** : aucune.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP 1415 / 0, JS 10/10. Site local : ⋮ › « Insérer un saut de page » → ligne visible, clic sur « Supprimer » → saut retiré (données de test remises en l'état).
- **Documentation mise à jour** : ce journal.
- **Reste à faire / points d'attention** : aucun.
## 13/12/2026 — Fenêtre de téléchargement : 3 boutons sur une ligne, onde sur « Télécharger en PDF », « CV enregistré ! »

- **Demande** : boutons « Fermer et continuer à éditer », « Voir mon CV » et « Télécharger en PDF » sur une ligne sur ordinateur ; effet d'onde léger sur le bouton à cliquer ; titre « CV enregistré ! » au lieu de « CV publié ! ».
- **Changements** :
  - `studio.savedialog.js` : libellé « Voir mon CV » dans la fenêtre de téléchargement ; titre « CV enregistré ! » et texte « Votre CV est enregistré. Partagez votre lien… » (traduits dans les 23 langues livrées).
  - `cv-studio.css` : les boutons restent sur une ligne au-delà de 640 px, et une onde (`phPulse`) entoure le bouton principal ; elle est coupée si l'utilisateur demande moins d'animations.
  - Lettre : même onde et même disposition dans « Votre lettre est prête ».
- **Fichiers** : `public/js/cv-studio/studio.savedialog.js`, `public/css/cv-studio.css`, `public/js/letter/letter-editor.js`, `public/css/letter-editor.css`, `config/cv_studio_ui.php`, `resources/cv-i18n/ui/04.php`, `tests/cv-studio/run.php`, `tests/cv-studio/e2e/browser/{save-dialog,language-switch}.cjs`.
- **Décisions** : aucune.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP 1410 / 0, JS 10/10. Site local (1280 px) : 3 boutons sur une ligne, animation `phPulse` active.
- **Documentation mise à jour** : ce journal.
- **Reste à faire / points d'attention** : aucun.
## 13/12/2026 — Sobriété (liste des CV, lettre, tableau de bord) ; Télécharger sans nouvel onglet ; Supprimer un CV

- **Demande** : retirer les signes d'IA de la liste des CV, du formulaire de lettre et du tableau de bord ; enlever « Ouvrir en grand », le nom du modèle au-dessus des aperçus et le bandeau « Votre CV est publié ! » ; « Télécharger » sans nouvel onglet, avec la fenêtre « CV publié ! » et son lien ; « Supprimer » dans le menu ⋮ de « Mes CV ».
- **Changements** :
  - Sobriété, sur 13 feuilles et vues : gélules → 6 px, grands arrondis → 8 px, halos colorés → ombre neutre, plus de soulèvement au survol, plus de lettres serrées ni de majuscules ; encadré « Limite de CV atteinte » sur fond blanc. Les anneaux de focus sont gardés (accessibilité).
  - Aperçus : nom du modèle (lettre et CV) et « Ouvrir en grand » masqués. Les éléments restent, cachés, car les scripts et les tests les lisent. Le bandeau « Votre CV est publié ! » n'est plus affiché (composant gardé).
  - CV › Télécharger : plus de `window.open`. Après les contrôles serveur, la fenêtre « CV publié ! » s'affiche avec le lien public, « Copier le lien », « Voir mon CV en ligne » et « Télécharger en PDF ». Ce dernier bouton charge `/cv/<slug>?print=1` dans un cadre caché, qui ouvre la fenêtre d'impression.
  - Lettre › Télécharger : enregistrement, puis fenêtre « Votre lettre est prête » avec « Télécharger en PDF », imprimé dans la page de la même façon.
  - Supprimer un CV :
    - nouvelle route `POST /api/utilisateur/cv/delete` (`CvService::delete`), avec les mêmes règles que la page Statistiques : formule payante, CV à soi, plus aucun collaborateur actif (les collaborateurs « fantômes » sont nettoyés) ;
    - l'élément « Supprimer » (rouge, avec confirmation) n'apparaît que si la formule est payante (`data-can-del`).
- **Fichiers** : feuilles `cv-list`, `letter-*`, `ph-sidebar`, `user-dashboard-mobile` ; vues `cv-editor`, `dashboard`, `lettres`, `partials/cv-list`, `partials/letter-editor` ; `studio.download.js`, `studio.savedialog.js`, `studio.list.js`, `letter-editor.js` ; `CvService`, `CvApiController`, `CvStudioBoot`, `routes/web.php` ; `tests/cv-studio/run.php`.
- **Décisions** : aucune.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP 1409 réussis / 0 échoué, JS 10/10. Nouveaux tests : suppression (formule gratuite, CV d'un autre, CV partagé, collaborateur fantôme, suppression réussie), téléchargement sans onglet. Site local : liste des CV, tableau de bord, lettres, fenêtre « Votre lettre est prête » sans onglet ouvert.
- **Documentation mise à jour** : ce journal.
- **Reste à faire / points d'attention** :
  - impression réelle du PDF (cadre caché) non déclenchée dans le navigateur intégré : à essayer sur un vrai navigateur ;
  - « Supprimer » non essayé à l'écran (le compte de test est en formule gratuite) ; règles couvertes par les tests.
## 13/12/2026 — Formulaire CV comme cv.fr ; interface plus sobre (« signes d'IA » retirés)

- **Demande** : corriger les signes qui trahissent un site fait par une IA ; formulaire CV aligné sur cv.fr.
- **Changements** :
  - Formulaire CV : « Prénom » avant « Nom de famille » ; plus de badges « Obligatoire » ni de « (facultatif) » ; date et lieu de naissance, nationalité, genre, situation matrimoniale, WhatsApp, LinkedIn, GitHub, site internet repliés en boutons « + Libellé » tant qu'ils sont vides (`public/js/cv-optional-fields.js`). Un champ rempli reste affiché, y compris s'il est rempli par un import. Les identifiants des champs sont inchangés.
  - Dégradés : 284 fonds `linear-gradient` remplacés par leur couleur principale et 3 halos radiaux supprimés, dans l'interface (vues utilisateur, connexion, administration, accueil public, feuilles communes). 31 fondus utiles (avec `transparent`) sont gardés. Exclus : modèles de CV et de portfolio, e-mails, aperçus de modèles.
  - `ph-typography.css` § 4 :
    - titres sans lettres serrées ni italique ;
    - petites étiquettes au-dessus des titres et sous-titres sans majuscules espacées ;
    - badges, pastilles et puces à coins de 6 px.
  - Instrument Serif était déjà remplacée par Inter dans l'interface (alias).
- **Fichiers** : `resources/views/user/cv-editor.php`, `public/js/cv-optional-fields.js` (nouveau), `public/css/ph-typography.css`, 38 vues ou feuilles (dégradés), `tests/cv-studio/run.php`.
- **Décisions** : aucune.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP 0 échec, JS 10/10 ; groupe « sobriété » 6/0. Site local : formulaire CV (pastilles « + », clic → champ affiché), tableau de bord et accueil vérifiés.
- **Documentation mise à jour** : ce journal.
- **Reste à faire / points d'attention** :
  - pages peu visitées non revues une par une ;
  - dégradés dessinés en JavaScript non traités ;
  - les modèles de portfolio gardent leurs effets (choix de l'utilisateur).
## 13/12/2026 — CV : aperçu en direct réparé (barre latérale, survol), pages A4 et saut de page comme cv.fr

- **Demande** : vérifier dans l'éditeur de CV, comme sur cv.fr, les options au survol de l'aperçu, les options des sections, le saut de page (formulaire, aperçu, impression) et la police.
- **Changements** :
  - Cause principale : l'aperçu est un iframe isolé (origine « opaque ») ; la CSP `'self'` y bloquait `preview-bridge.js`, `cv-studio-preview.css` et `cv-section-move.js`. Le script de liaison et sa feuille sont maintenant intégrés à la page d'aperçu. Effet : le survol (cadre, poignée, ⋮) refonctionne, et « Section dans la barre latérale » déplace bien la section, au chargement et à chaque modification (déplacement fait par la liaison elle-même).
  - Aperçu en pages A4 : au moins une feuille entière (au lieu d'une feuille réduite au contenu), un trait « Page N » à chaque limite, et un saut de page fait commencer la suite sur la page suivante (l'impression le faisait déjà par `break-before:page`).
  - « Insérer un saut de page » : placé après la dernière entrée par défaut, comme cv.fr (les flèches le déplacent ensuite).
  - Vérifié sans changement : les 13 polices sont celles de cv.fr ; le menu ⋮ a les mêmes styles et options que cv.fr, avec quelques options en plus.
- **Fichiers** : `app/Support/Cv/CvRender.php`, `public/js/cv-studio/preview-bridge.js`, `public/js/cv-studio/studio.preview.js`, `public/js/cv-studio/studio.secopts.js`, `public/css/cv-studio-preview.css`, `tests/cv-studio/run.php`.
- **Décisions** : aucune.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP 1386 réussis / 0 échoué, JS 10/10 ; nouveau groupe « Aperçu du CV » 7/0. Site local (CV de test) : barre latérale activée puis désactivée en direct, survol avec ⋮, saut de page → 2 pages avec la limite « Page 2 », puis données remises en l'état.
- **Documentation mise à jour** : ce journal.
- **Reste à faire / points d'attention** : formulaire à rapprocher de cv.fr (Prénom avant Nom, champs facultatifs en pastilles « + », plus de badges « OBLIGATOIRE ») ; avec le correctif « signes d'IA », à valider.

## 13/12/2026 — Administration › API : clés du .env enregistrées en base, onglet « Moyens de paiement » complet

- **Demande** : enregistrer en base les clés du fichier .env ; dans l'onglet « Moyens de paiement » de la page API, le formulaire complet de la page Moyens de paiement.
- **Changements** : `ApiKeyStore::importEnv()` (appelé à l'ouverture de la page API) copie, chiffrée, la clé du .env de chaque service qui n'a encore aucune clé (`OPENROUTER_API_KEY` ; `SERPAPI_API_KEY`, `SERPAPI_KEY` ou `SERP_API_KEY`) ; plus de ligne « .env » en double ensuite. L'onglet paiement affiche la page Moyens de paiement elle-même (`?embed=1` : sans menu ni barre du haut) : ajout, modification, mode live / sandbox, activation, suppression, numéros de test.
- **Fichiers** : `app/Services/ApiKeyStore.php`, `app/Legacy/admin_api.php`, `app/Legacy/admin_payment_methods.php`, `tests/cv-studio/run.php`.
- **Décisions** : aucune.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP 0 échec, JS 10/10 (après reprise sur main) ; site local (compte administrateur de test) : onglet paiement avec numéros sandbox, liste des moyens et formulaire « Ajouter un moyen » ; clé .env copiée en base (une seule ligne).
- **Documentation mise à jour** : ce journal.
- **Reste à faire / points d'attention** : le .env actuel ne contient AUCUNE clé SerpApi : rien à copier tant qu'elle n'y est pas ajoutée (ou saisie dans l'onglet SerpApi).
## 13/12/2026 — Offres d'emploi : synonymes par l'IA, sites par pays, « Tous les pays » ; lettre enregistrée plus vite

- **Demande** : moteur d'offres selon 3 scénarios (mot-clé + pays, pays seul, rien du tout) ; filtres affichés seulement quand l'information existe (comme cv.fr) ; enregistrement de la lettre sans attente.
- **Changements** :
  - Synonymes : à la première collecte d'un intitulé dans un pays, l'IA (OpenRouter) propose 6 à 8 intitulés équivalents, gardés dans `job_synonyms` pour tout le monde (aucun nouvel appel ensuite ; IA indisponible → rien de gardé, nouvel essai plus tard). Ils élargissent la recherche en base et les requêtes SerpApi (Google Jobs : mot + 2 synonymes ; Google Search : mot + 3 synonymes).
  - Sites : la rubrique d'offres de chaque site est retenue (`job_sites.jobs_path`, ex. `/offres-emploi`) et interrogée directement (`site:domaine/rubrique`) ; liste de départ de sites connus pour 11 pays (`SEED_SITES`), mise en pause automatique au 3e passage vide.
  - Pays seul (sans mot-clé) : offres du pays affichées tout de suite, collecte « emploi <pays> » en arrière-plan (Google Jobs + sites du pays).
  - « Tous les pays » (choix par défaut) : 1re page alternée entre les pays ; collecte pour Bénin, Côte d'Ivoire, Sénégal ; pays affiché sur chaque carte.
  - Filtres « Type de poste » / « Lieu de travail » masqués quand aucune offre affichée ne porte l'information ; champ de recherche vide par défaut (intitulé du CV en exemple).
  - Lettre : enregistrement 0,4 s après la dernière frappe et au plus tard 1,2 s après la première modification (au lieu de 1,5 s de silence) ; aperçu 180 ms.
- **Fichiers** : `app/Services/Jobs/JobSearchEngine.php`, `app/Http/Controllers/User/JobSearchController.php`, `app/Legacy/user_offres_emploi.php`, `database/migrations/2026_12_13_000003_job_engine_synonyms.php` (nouveau), `public/js/letter/letter-editor.js`, `tests/cv-studio/run.php`.
- **Décisions** : aucune fiche (plan validé par l'utilisateur dans la conversation).
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP 1382 réussis / 0 échoué ; JS 10/10. Site local : page sans recherche → offres affichées ; « Tous les pays » → Bénin et Côte d'Ivoire mélangés, pays sur les cartes ; « Lieu de travail » masqué (aucune offre en télétravail).
- **Documentation mise à jour** : ce journal.
- **Reste à faire / points d'attention** : collecte réelle impossible sans clé SerpApi (à saisir dans Administration › API › SerpApi) ; domaines de la liste de départ à confirmer à l'usage (ceux qui ne rapportent rien passent en pause seuls) ; éditeur de CV en attente à la demande de l'utilisateur.
## 12/12/2026 — Lettre de motivation : aperçu lié au formulaire et menu « Personnaliser avec l'IA » (repris de cv.fr)

- **Demande** : reprendre le fonctionnement de l'éditeur de lettre de cv.fr (inspecté dans le navigateur intégré) : un seul modèle d'abord, effets dans l'aperçu quand le curseur est dans un champ ou qu'un texte est sélectionné, même police.
- **Changements** :
  - Aperçu lié au formulaire : le champ qui a le curseur encadre en bleu le morceau correspondant de la lettre (paragraphe exact pour le texte, suivi du curseur) ; survol d'un morceau → cadre léger ; clic → le champ reçoit le curseur, rubrique dépliée, curseur au début du paragraphe cliqué (`PV_MAP`, `pvDecorate`, `pvHighlight` dans `letter-editor.js`).
  - Sélection d'au moins une phrase dans le texte → menu « Personnaliser avec l'IA » : Définir le ton (5), Améliorer le contenu (4), Ajuster la longueur (2). Seul le passage choisi est réécrit (`LetterAiService::rewrite`, route `POST /api/utilisateur/lettres/ai/rewrite`, 30 / 10 min) ; « Revenir au texte précédent » annule. Conseil au-dessus du texte, masquable.
  - Police : interface de l'éditeur de lettre en police système (`ui-sans-serif, system-ui`, comme cv.fr) ; lettre du modèle Chrono en Arial (cv.fr utilise Liberation Sans, mêmes dimensions qu'Arial).
  - `el()` sait maintenant poser une icône SVG constante (analyse XML, sans insertion de HTML) : les icônes des suggestions IA et de la signature s'affichent.
- **Fichiers** : `public/js/letter/letter-editor.js`, `public/css/letter-editor.css`, `resources/views/user/partials/letter-editor.php`, `resources/views/user/lettre-editor.php`, `app/Services/Letter/LetterAiService.php`, `app/Http/Controllers/User/LetterApiController.php`, `app/Support/Letter/LetterTemplates.php`, `routes/web.php`, `tests/cv-studio/run.php`.
- **Décisions** : aucune.
- **Tests lancés** : `.\tools\dev\tests.ps1` → PHP 1371 réussis / 0 échoué ; JS 10/10. Site local (navigateur intégré, 1280 px) : focus Prénom → nom encadré ; clic sur l'objet dans l'aperçu → champ Objet actif ; sélection d'un paragraphe → paragraphe encadré + menu IA et sous-menus ; appel de réécriture → 503 propre (pas de clé IA sur le site local), action inconnue → 422.
- **Documentation mise à jour** : ce journal.
- **Reste à faire / points d'attention** : réécriture réelle non essayée en local (pas de clé IA) : à vérifier en production ; les autres modèles restent proposés tels quels.
## 13/12/2026 — Offres d'emploi : moteur de recherche (base locale + SerpApi) et nouvelle page utilisateur

- Page `/utilisateur/offres-emploi` refaite sur le modèle des moteurs d'offres (cv.fr/app/jobs inspecté) : « Emploi recherché », « Lieu », pays, filtres Publié / Type de poste / Lieu de travail, cartes (logo ou initiale, résumé, lieu, contrat, ancienneté, étoile), panneau de détail avec « Sauvegarder » et « Voir l'offre » (site d'origine), « Offres sauvegardées ».
- `App\Services\Jobs\JobSearchEngine` (spécification du moteur d'offres, phase 1) : la base locale répond tout de suite (mots + métiers de la même famille), puis la collecte SerpApi tourne en arrière-plan et complète la liste sans recharger.
  Google Jobs (`gl` = pays) puis Google Search sur le répertoire de sites du pays : 4 passages sur 5 `site:` sur les sites actifs, 1 sur 5 en découverte (`-site:` des sites connus). Domaine avec 2 offres → actif ; 3 passages vides → pause.
  Cache de 12 h par recherche (mots + pays + lieu) ; une recherche refaite repart de la page suivante (`next_page_token`) ; plafond par jour de chaque clé ; clé refusée → suivante ; sans clé saisie : `SERPAPI_API_KEY` du `.env`.
- Migration `2026_12_13_000002` : `job_offers` (pays, logo, origine, external_id), `job_searches`, `job_sites`, `api_usage_daily`. Routes `GET /api/utilisateur/offres/recherche`, `POST …/collecte` (6/min), `GET …/enregistrees`.
- Page API : la clé du `.env` (OpenRouter ; SerpApi si `SERPAPI_API_KEY`) s'affiche et se teste, utilisée tant qu'aucune clé n'est saisie.
- Vérifié sur le site local (offres de test, base locale) : recherche, Bénin → Côte d'Ivoire, panneau de détail, étoile, offres sauvegardées, téléphone. Collecte SerpApi réelle non testée (aucune clé SerpApi en local) ; couverte par des tests avec réponses simulées. Tests : voir publication.
- Pas encore fait : variantes de métiers par l'IA (OpenRouter), collecte planifiée (cron), WhatsApp Business.

---

## 13/12/2026 — Administration : page « API » (OpenRouter, SerpApi, moyens de paiement)

- Nouvelle page `/admin/api` (super-admin, `app/Legacy/admin_api.php`), entrée « API » dans le menu. Onglets : OpenRouter (IA), SerpApi (offres d'emploi), Moyens de paiement (état des clés, gestion dans la page dédiée).
- Table `api_keys` (schéma de la spécification du moteur d'offres) : clé chiffrée (`SecretVault`), 4 derniers caractères affichés, quota mensuel et plafond par jour. Service `App\Services\ApiKeyStore` (ajout, activer / désactiver, suppression, test sans consommer de recherche : SerpApi `account.json`, OpenRouter `/api/v1/key`).
- La clé OpenRouter active saisie dans l'administration passe avant celle du `.env` (`AppServiceProvider::boot`).
- Non vérifié sur le site local.

---

## 12/12/2026 — Lettres : 3 onglets dans « Sélectionner un CV » (Mes CV, Importer, Prendre en photo) ; demandes bloquées débloquées

- Les demandes #15 à #18 ne fusionnaient pas (conflit avec `main` après la fusion de #14) : `main` fusionnée dans la dernière branche, qui contient tout le travail.
- Onglets écrasés en un trait (corps de fenêtre en colonne flexible) : `flex: 0 0 auto` sur les onglets et les volets.
- Onglet « Prendre en photo » : photos du CV papier (appareil photo, 4 pages) envoyées à `/api/ai/extract` ; le texte lu va dans `ctx.cv_text`, images non conservées.
- Tests : PHP 1347 / 0, JS 10 / 10.

---

## 12/12/2026 — Téléphone : barre du bas sans courbe, moins haute

- `ph-sidebar.css` : la courbe lumineuse au-dessus de l'onglet actif et la ligne du bas sont retirées ; barre de 66 à 58 px (espace réservé 72 → 64 px). Décalages du CV Studio alignés (`cv-studio.css`).

---

## 12/12/2026 — Lettres : onglet « Importer un CV » ; la formule de politesse termine le texte proposé par l'IA

- Fenêtre du CV : onglets « Mes CV » / « Importer un CV » (PDF, DOCX, TXT, 5 Mo). `POST /api/utilisateur/lettres/cv-import` → `App\Support\Letter\CvFileText` : texte lu, fichier NON conservé.
  Texte rangé dans `ctx.cv_text` (6 000 car.) + `ctx.cv_name`, transmis à l'IA dans `<cv_text>` comme donnée non fiable. La croix du sélecteur retire aussi le CV importé.
- IA : chaque proposition se termine par une formule de politesse (le champ dédié a été retiré) ; `cleanBody` ne la supprime plus.
- Tests : PHP 1347 / 0. Non vérifié sur le site local.

---

## 12/12/2026 — Éditeurs de CV et de lettre : une seule police, gras léger, plus d'italique ; cases CV / offre et photo refaites

- `public/css/ph-uniform.css` (chargé en dernier sur les deux éditeurs) : police de la barre latérale (Inter, `--ph-font`) partout, sauf aperçus de police / signature et texte saisi ;
  plus d'italique dans l'interface ; titres et `b` / `strong` en 600. Graisses 700–900 ramenées à 600 et italiques retirés dans `letter-editor.css`, `signature-pad.css`, `cv-editor.php`.
- Lettre : « Sélectionner un CV | une offre » en deux cases grises comme le formulaire du CV (icône, choix, croix) ; case photo identique à celle du CV.
- Tests : PHP 1347 / 0, JS 10 / 10. Non vérifié sur le site local.

---

## 12/12/2026 — Lettres : barre de l'aperçu copiée du CV, champ de texte et IA comme le CV, croix offre / CV, champs inutiles retirés

- **Barre sous l'aperçu** : copie de celle du CV (`public/js/letter/letter-toolbar.js`, `public/css/letter-toolbar.css` généré depuis `cv-studio.css`) : Police (taille + liste, « Police d'origine du modèle »),
  Espacement (hauteur de ligne en %, paragraphes, sections, marges, « Tout réinitialiser »), Mise en page (disposition, **motif de fond**, alignement, format), Couleurs (principale / texte / fond, code, contraste), plein écran.
  Seuls les modèles restent ceux des lettres. Design : clés `fs`, `gp`, `gs` (niveaux du CV), `bg` (motif, `CvBackgrounds`), `ink`, `paper` ; hauteur de ligne jusqu'à 2,1.
- **Texte de la lettre** : même champ que le CV (zone grise, barre intégrée, « Suggestions de l'IA » à droite avec ⟳, panneau de cartes collé au champ, « Ajouter à la suite / Remplacer »).
- **Offre et CV choisis** : une croix pour les retirer. **Retirés** : bouton « Enregistrer » (enregistrement automatique), champs « Formule de politesse » et « Pièce jointe » (plus affichés sur la lettre).
- Tests : PHP 1347 / 0. Non vérifié sur le site local (l'utilisateur teste lui-même).

---

## 12/12/2026 — Lettres : un seul modèle proposé, barre d'aperçu complétée comme celle du CV

- **Modèle** : le sélecteur ne propose plus que « chrono » (`LetterTemplates::OFFERED` / `offered()`) ; les 8 autres fichiers restent pour les lettres qui les utilisent déjà (le modèle de la lettre ouverte reste affiché).
- **Barre de l'aperçu** : ajout de la taille de police (Police), des espacements entre paragraphes et entre blocs (Espacement), des couleurs du texte et du fond (Couleur).
  Nouvelles clés de design `size`, `para`, `sect`, `ink`, `paper`, bornées par `LetterTemplates::design()` et appliquées dans `letter/page.php`. Les fonds d'image des CV ne sont pas repris.
- Tests : PHP 1349 / 0. Non vérifié sur le site local (l'utilisateur teste lui-même).

---

## 12/12/2026 — Lettres : création directe, polices des CV, signature comme le CV, bouton « Suggestions de l'IA »

- **Créer** (liste des lettres) ouvre directement le formulaire d'une lettre vide : plus de fenêtre de choix (`public/js/letter/letter-list.js`).
- **Polices** : `LetterTemplates::fonts()` = les 3 polices d'origine + la liste des CV (`config/cv_studio.php`) ; la page de la lettre charge la police Google si besoin.
- **Signature** : même fenêtre que le CV (Dessiner / Taper / Importer, 3 couleurs, 3 polices) dans un module autonome `public/js/signature-pad.js` + `public/css/signature-pad.css` ;
  cadre gris 256 × 128 + ⋮ (Modifier / Supprimer). Donnée `signature {mode:image, image}` validée par `CvSections::cleanSignature` ; les anciennes signatures « texte » restent lues.
  Nouvelles lettres : aucune signature par défaut. Taille max. des requêtes enregistrer / aperçu portée à 384 Ko.
- **IA** : le bloc « Assistant de rédaction » est retiré ; un bouton « Suggestions de l'IA » à droite de la barre de mise en forme utilise l'offre et / ou le CV choisis en haut (2 propositions, remplacer ou ajouter, retour arrière).
- Tests : PHP 1349 / 0, JS 10 / 10. Non vérifié sur le site local (l'utilisateur teste lui-même).

---

## 12/12/2026 — Lot E : type d'expérience (Stage…) et changement de colonne visible

- **Demande** : fusionner « Stages » dans « Expériences » avec un champ Type ; rendre visible le déplacement d'une section vers l'autre colonne.
- **Changements** :
  - champ « Type » dans chaque expérience (Emploi par défaut, Stage, Alternance, Freelance, Bénévolat), enregistré dans `experiences[].type` ;
    affiché « Poste · Stage » par tous les modèles via `cvBegin(&$cv)` → `CvRender::typedExperiences()` (aucun modèle modifié) ;
  - « Stages » retiré du menu « + » des rubriques ; une rubrique Stages déjà créée reste affichée et modifiable ;
  - **bug corrigé** : `cvsLayout` n'était pas accessible au module secopts (`window.cvsLayout` absent) → l'option « Section dans la barre latérale » du menu ⋮ n'apparaissait jamais ;
  - bouton visible « Changer de colonne » dans l'en-tête des sections ouvertes (modèles à deux colonnes).
- **Fichiers** : `app/Support/Cv/CvRender.php`, `app/Support/Cv/helpers.php`, `resources/views/user/cv-editor.php`, `public/js/cv-studio/studio.extras.js`, `studio.sections.js`, `public/css/cv-studio.css`, `tests/cv-studio/run.php`, `tests/cv-studio/js/secopts.test.cjs`.
- **Décisions** : aucune.
- **Tests lancés** : `tools/dev/tests.ps1` ; site local : type enregistré et affiché « Développeur web · Stage », section déplacée dans la barre latérale sur la page publique.
- **Reste à faire / points d'attention** : dans l'**aperçu de l'éditeur** (iframe isolé), les scripts externes du modèle ne s'exécutent pas : la section déplacée n'y apparaît qu'après enregistrement, sur la page publique / le PDF.
  Cause probable : politique de sécurité héritée par l'iframe à origine opaque ; un essai d'ajout de l'origine dans la CSP n'a pas suffi (annulé). À reprendre.

## 12/12/2026 — Nettoyage : fichiers morts supprimés, images allégées

- **Demande** : supprimer les fichiers inutilisés et alléger le site.
- **Changements** :
  - supprimés : modèles de portfolio `orange`, `rouge`, `sombre` (absents de la table `templates`, utilisés par aucun portfolio) ; script orphelin `app/Legacy/user_portfolio_preview.php` (P-14) ;
  - `connexion2.png` et `connexion3.png` supprimés : fichiers **tronqués** (1536 Ko pile, illisibles, aussi dans l'ancien dossier `uploads/`) qui s'affichaient à moitié dans le carrousel de connexion ;
  - allégés (même nom, même format, 1600 px de large) : `accueil1.jpeg`, `inscription1..3.jpeg` (≈ 2,3 Mo → 250 Ko chacune), `connexion1.png` (1,8 Mo → 400 Ko) ; originaux dans `storage/app/images-originales/` (poste local).
  - Inventaire : les autres fichiers « non cités » sont appelés par leur nom construit (vignettes `img/cv-templates/<clé>.jpg`, carrousels `findCarouselImages`, modules du CV Studio) et restent.
- **Fichiers** : supprimés `resources/views/portfolio/templates/{orange,rouge,sombre}.php`, `app/Legacy/user_portfolio_preview.php`, `public/uploads/connexion2.png`, `connexion3.png` ; modifié `public/uploads/connexion1.png`.
  Hors Git (à déposer à la main) : `public/uploads/accueil1.jpeg`, `inscription1.jpeg`, `inscription2.jpeg`, `inscription3.jpeg`.
- **Décisions** : aucune.
- **Tests lancés** : `tools/dev/tests.ps1` ; image de connexion vérifiée dans le navigateur du site local.
- **Documentation mise à jour** : ETAT_ACTUEL (P-14 résolu), ce journal.
- **Reste à faire / points d'attention** : sur le serveur, supprimer aussi `public/uploads/connexion2.png`, `connexion3.png` et les 3 modèles ; fournir de nouvelles images de connexion si souhaité.
  Fichiers orphelins des utilisateurs sur le serveur : non traités (outil de liste à faire, sur accord).

## 12/12/2026 — Site local : les e-mails apparaissent enfin dans le journal ; inscription vérifiée

- **Demande** : vérifier sur le site local que l'inscription fonctionne et envoie son e-mail, avant la mise en ligne.
- **Changements** : le site local reprenait le `LOG_LEVEL=warning` de la production ; les e-mails « envoyés » par le transport `log` sont écrits au niveau debug et disparaissaient.
  `site-local.ps1` impose `LOG_LEVEL=debug` (site local seulement).
- **Fichiers** : modifié `tools/dev/site-local.ps1`.
- **Décisions** : aucune.
- **Tests lancés (site local)** : inscription d'un compte de test → page « Vérifiez votre email » ; e-mail « Votre code de vérification » trouvé dans `storage/logs` ; code saisi → tableau de bord, formule Basic.
  Constat : un code saisi d'un seul coup (outil d'automatisation) ne remplit que la première case ; avec un vrai clavier chaque chiffre passe à la case suivante (non vérifié à la main).
- **Documentation mise à jour** : ce journal.
- **Reste à faire / points d'attention** : la connexion Google / Facebook et l'envoi réel des e-mails ne se vérifient qu'en ligne.

## 12/12/2026 — Site local de test (vrai site, copie de la base) et vérification des lots A, B, C

- **Demande** : pouvoir voir et tester le site pour vérifier les corrections ; le propriétaire a fourni un export de la base de production.
- **Changements** :
  - MariaDB 11.5.2 de WAMP (déjà présente ; service non démarrable sans droits administrateur) lancée comme programme, **sur 127.0.0.1:3307 uniquement** ; base `portfoliohub_local` + utilisateur dédié `ph_local` ;
  - outils : `tools/dev/site-local.ps1` (site sur http://127.0.0.1:8000, contrôle bloquant de la configuration via `site-local-check.php`, e-mails en journal, IA factice, délai 120 s),
    `site-local-import.ps1` (remplace la base locale par un export), `site-local-comptes.php` (comptes de test + clés de paiement neutralisées) ;
  - import de l'export fourni dans la base locale (37 tables, 88 utilisateurs, 47 CV) ; clés Moneroo de la copie neutralisées ; 3 comptes de test créés ;
  - constat : la reprise automatique des anciens fichiers (`UploadsMigrator`) a reconnu `D:\KALA` comme un ancien site et copié des médias dans `public/uploads` (local, exclu de Git).
- **Fichiers** : créés `tools/dev/site-local.ps1`, `tools/dev/site-local-check.php`, `tools/dev/site-local-import.ps1`, `tools/dev/site-local-comptes.php` ; modifiés `tools/dev/README.md`, `CLAUDE.md`,
  `docs/DECISIONS.md` (D-037), `docs/DEPLOIEMENT.md` (§ 2 bis), `docs/ETAT_ACTUEL.md`, `docs/JOURNAL.md`. Locaux, non publiés : `docs/prive/.site-local-db`, `.site-local-admin`, `COMPTES_TEST.md`.
- **Décisions** : D-037.
- **Tests lancés (site local, navigateur intégré)** : migration du lot B appliquée automatiquement (37 migrations, aucune donnée modifiée) ; enregistrement automatique (CV créé, « Enregistré ») ;
  téléchargement en formule gratuite → recommandations puis « Débloquer le téléchargement » ; bandeau de limite disparu sans rechargement après passage en Premium ;
  téléchargement en Premium autorisé (`est_publie=1`, `modele_paye_id`, `telecharge_le`, rien compté) ; page publique OK. Le blocage de l'onglet par le navigateur intégré (clic automatisé)
  a confirmé la fenêtre de secours « Votre CV est prêt ».
- **Reste à faire / points d'attention** : l'export de la base (données personnelles) est dans le dossier Téléchargements du propriétaire — à supprimer s'il n'est plus utile ;
  MariaDB locale et site local s'arrêtent en fermant leurs onglets du terminal.

## 12/12/2026 — Lot C : abonnement et limites en temps réel dans les éditeurs

- **Demande** : quand un abonnement change (par exemple dans un autre navigateur), le badge de limite doit disparaître tout seul, sans actualiser la page.
- **Constat** : la boucle temps réel (`ph-react.js`, résumé toutes les 8 s) ne réagissait au changement d'abonnement que sur la page Abonnement ; dans les éditeurs, les bandeaux
  de limite étaient écrits une seule fois au chargement ; l'éditeur de portfolio bloquait l'enregistrement d'après une variable figée au chargement.
- **Changements** : zones `data-live` `cvLimitZone` et `pfLimitZone` autour des bandeaux ; `index.jsx` : les éditeurs rafraîchissent leurs zones au changement d'abonnement ;
  `LiveController` : empreintes « cv » (+ `nb_modifications`, `modele_paye_id`) et « portfolios » (+ `nb_modifications`) ; portfolio : `MODIF_LIMIT_REACHED` recalculé à `live:updated` ;
  bundle `public/js/ph-react.js` recompilé (`npm run build:react`).
- **Fichiers** : `resources/js/react/index.jsx`, `public/js/ph-react.js`, `app/Http/Controllers/User/LiveController.php`, `resources/views/user/cv-editor.php`, `resources/views/user/portfolio-editor.php`,
  `tests/cv-studio/run.php` (groupe « Lot C ») ; documentation : `docs/ARCHITECTURE.md` (§ 9.2), `docs/JOURNAL.md`.
- **Décisions** : aucune nouvelle (D-009 : aucune action ne recharge la page).
- **Tests lancés** : `.\tools\dev\tests.ps1` : PHP **1340 réussis / 0 échoué** (groupe « Lot C » : 5 contrôles), JavaScript **10 / 10**.
  Non testé de bout en bout (exige un vrai compte et deux navigateurs) : changement d'abonnement réel — à vérifier sur un site de test ou après mise en ligne.
- **Reste à faire** : mettre en place un site local complet (base de test, comptes de test) pour tester ces scénarios de bout en bout.

## 12/12/2026 — Lot B : enregistrement automatique, contrôles et recommandations au téléchargement

- **Demande** : le CV s'enregistre en temps réel, sans bouton Enregistrer ni fenêtre après téléchargement ; les vérifications d'abonnement passent sur « Télécharger » ;
  recommandations des éléments manquants (ignorables). Règles validées par le propriétaire (5 règles, D-036).
- **Changements** :
  - serveur : `CvService::save` ne compte plus de modification, ne bloque plus (limite, modèle, nombre de CV), n'annule plus de paiement au changement de modèle ; mémorise le modèle payé ;
    nouveau `CvService::prepareDownload` + route `POST /api/utilisateur/cv/download` (30/min, 16 Ko) ; limite de l'enregistrement portée à 120/min ;
  - migration additive `2026_12_12_000001_add_download_tracking_to_cv` (`cv.telecharge_le`, `cv.modele_paye_id`) ;
  - page publique : modèle payé (`COALESCE(modele_paye_id, template_id)`) ; paiement d'un CV : mémorise le modèle, autorisé à nouveau si le modèle a changé ;
  - éditeur : formulaire jamais gelé par une limite ; bandeaux de limite réécrits (« versions modifiées à télécharger ») ; `saveCV` silencieuse, sans contrôle d'abonnement ni fenêtre ;
    boutons Enregistrer masqués ; nouveaux modules `studio.autosave.js` et `studio.download.js` ; « Dupliquer » enregistre d'abord ; « Mes CV » : plus de CV bloqué.
- **Fichiers** : `app/Services/Portfolio/CvService.php`, `app/Http/Controllers/User/CvApiController.php`, `app/Http/Controllers/User/CvController.php`, `app/Http/Controllers/PublicCvController.php`,
  `app/Services/Payment/PaymentService.php`, `app/Support/Cv/CvStudioBoot.php`, `routes/web.php`, `database/migrations/2026_12_12_000001_add_download_tracking_to_cv.php`,
  `resources/views/user/cv-editor.php`, `resources/views/user/partials/cv-list.php`, `resources/views/user/partials/cv-studio-assets.php`, `public/js/cv-studio/studio.autosave.js` (nouveau),
  `public/js/cv-studio/studio.download.js` (nouveau), `public/js/cv-studio/studio.topbar.js`, `public/css/cv-studio.css`, `tests/cv-studio/run.php` ;
  documentation : `docs/CV_STUDIO.md` (§ 18 bis, § 18), `docs/DECISIONS.md` (D-036 en place), `docs/ETAT_ACTUEL.md` (migration à venir en production), `docs/JOURNAL.md`.
- **Décisions** : D-036 (validée et en place).
- **Tests lancés** : `php -l` / `node --check` sur les fichiers modifiés ; `.\tools\dev\tests.ps1` : PHP **1335 réussis / 0 échoué** (dont groupe « Lot B » : 14 scénarios d'abonnement sur SQLite
  + 7 contrôles de code), JavaScript **10 / 10** ; banc navigateur : modules chargés, état « Enregistré », bouton Enregistrer masqué, fenêtre de recommandations affichée.
  Non testés ici (exigent une vraie base et un vrai compte) : enregistrement réel par l'API, paiement Moneroo, impression de la page publique.
- **Reste à faire / points d'attention** : la migration sera appliquée en production au premier chargement après le déploiement ; à vérifier en production après déploiement :
  saisie → « Enregistré », téléchargement (formule gratuite payée / non payée, formule payante).

## 12/12/2026 — Lot A : lisibilité et finitions (éditeur de CV, Mes CV, menu du téléphone)

- **Demande** : corrections d'expérience utilisateur validées par le propriétaire (lot A de la liste du 12/12/2026) : textes et titres moins gros et moins gras (ordinateur et téléphone),
  fonds bleus des cartes retirés, compteur en double sur les entrées, boutons « Modèles » / « Voir le CV » rectangulaires sans icône aux deux bords, menu du téléphone qui couvre bien,
  panneaux de modèles et de disposition qui se referment au choix.
- **Constat préalable** (pages réelles affichées par le banc `tests/cv-studio/e2e/browser/server.cjs`, base isolée, navigateur intégré) : libellés en graisse 700, titres et boutons en 800 ;
  bloc « Lisibilité » du téléphone qui grossissait titres (1,12 rem), libellés (0,92 rem) et icônes ; barre du bas translucide à 10 px du bord ; feuille Modèles du téléphone qui restait ouverte
  (contrairement à `CV_STUDIO.md`) ; pages CV en bleu `#173dff` par choix documenté (« comme cv.fr ») — conservé sur les boutons (Q-003).
- **Changements** :
  - graisses : 800 → 650 et 700 → 600 dans `cv-studio.css` (46), `cv-list.css` (18), styles de `cv-editor.php` (53) ;
  - téléphone : tailles normalisées (titres de section 1 rem, libellés 0,85 rem, champs 46 px à 16 px, icônes 16-18 px, boutons d'icône 34-38 px) ; grand titre 1,6 rem (ordinateur) / 1,3 rem (téléphone) ;
  - boutons du bas : « Modèles » (blanc) à gauche, « Voir le CV » (bleu) à droite, rectangulaires, sans icône, sans débordement ;
  - pastille numérotée des entrées masquée (« Expérience 2 » suffit) ;
  - Mes CV : bandeau des cartes en fond neutre `#f4f5f9` ;
  - panneaux « Modèles » et « Disposition » (ordinateur) et feuille « Modèles » (téléphone) refermés dès le choix ;
  - barre du bas du téléphone collée au bord, pleine largeur, opaque ; voile de la feuille « Plus » renforcé.
- **Fichiers** : `public/css/cv-studio.css`, `public/css/cv-list.css`, `public/css/ph-sidebar.css`, `resources/views/user/cv-editor.php` (styles seulement), `public/js/cv-studio/studio.toolbar.js`,
  `public/js/cv-studio/studio.mobile.js`, `tests/cv-studio/run.php` (3 contrôles mis à jour, groupe « Lot A » ajouté) ; documentation : `docs/CV_STUDIO.md` (§ 23, 26, 30), `docs/SIDEBAR.md`,
  `docs/DESIGN_SYSTEM.md`, `docs/DECISIONS.md` (D-035, D-036, Q-003), `docs/JOURNAL.md`.
- **Décisions** : D-035 (typographie sobre, couleur réservée aux boutons) ; D-036 enregistrée pour le lot B (enregistrement automatique, contrôles au téléchargement) ; Q-003 ouverte.
- **Tests lancés** : `.\tools\dev\tests.ps1` : PHP **1314 réussis / 0 échoué** (dont 13 contrôles « Lot A ») ; JavaScript **10 / 10** ; contrôle visuel sur le banc à 375 px et 1280 px.
  Scénarios Chrome `tabbar.cjs` et `mobile-form.cjs` (positions de la barre, pastille numérotée) non relancés (puppeteer absent) : ils décrivent l'ancien rendu et seront à adapter.
- **Reste à faire / points d'attention** : titre lu « Modifier mon Mes CV » par les lecteurs d'écran (les deux variantes sont dans le titre, une seule est affichée) — à corriger avec le lot H ;
  Q-003 (bleu ou violet pour les pages CV).

## 12/12/2026 — Dépôt rendu public

- **Demande** : fin du plan validé (fusion dans `main` après vérification verte, puis dépôt public).
- **Changements** : demande de fusion n° 1 fusionnée dans `main` (`6bd4287`, fusion « squash », branche supprimée) après vérification verte (`fusionner.ps1`) ;
  contrôle complet avant publication (`scan-secrets.php --all` : 584 fichiers, 0 alerte ; aucun fichier interdit suivi) ; dépôt passé **public** ;
  mots-clés : laravel, php, saas, portfolio, cv-builder, react, mariadb, francais ; détection de secrets à l'envoi et alertes de dépendances activées ;
  **`main` protégée** (vérifications PHP et JavaScript obligatoires, historique linéaire, ni réécriture ni suppression) et **fusion automatique** activée sur le dépôt ;
  `publier.ps1` active la fusion automatique de chaque demande ; nouveau `demarrer.ps1` (retour sur `main` à jour + création de la branche).
- **Fichiers** : `docs/ETAT_ACTUEL.md` (P-11, vérification automatique), `docs/DECISIONS.md` (D-033 point 11), `CLAUDE.md` (démarrage, cycle : fusion automatique),
  `tools/dev/publier.ps1`, `tools/dev/demarrer.ps1`, `tools/dev/README.md`, `docs/JOURNAL.md`.
- **Décisions** : D-033 complétée (point 11 : protection de `main`, fusion automatique).
- **Tests lancés** : vérification GitHub sur `main` `6bd4287` : **verte** (PHP 1301 / 0, JavaScript 10 / 10) — badge du README au vert.
- **Reste à faire / points d'attention** : P-21 (retirer `delete_repo`), P-17, P-18 à décider. Pas de nouvelle version : le code du site n'a pas changé depuis `v1.0.0`.

## 12/12/2026 — Correction P-20 : tests JavaScript au vert (jsdom 31)

- **Demande** : enquêter sur les 2 fichiers de tests JavaScript en échec, puis appliquer le plan validé (jsdom 31, Node à jour, fusion, dépôt public).
- **Enquête** : essais isolés hors projet avec jsdom 24.1.3, 26.1.0, 29.1.1 et 31.2.0 (préchargement qui redirige `require('jsdom')`) :
  `situation.test.cjs` échoue jusqu'à 26 (le *setter* redéfini sur un `<select>` n'est jamais appelé — démontré par un script minimal), passe dès 29 ;
  `secopts.test.cjs` échoue jusqu'à 29, passe avec 31 ; avec 31.2.0 les 10 fichiers passent. Conclusion : limites de jsdom, aucun défaut du site.
- **Changements** : `jsdom` 24.1.3 → **31.2.0** (`package.json`, `package-lock.json`) ; Node.js du poste 24.13.1 → **24.22.3** (`winget`, jsdom 31 exige 24.15+) ;
  vérification GitHub sur Node 24 (`.github/workflows/tests.yml`).
- **Fichiers** : `package.json`, `package-lock.json`, `.github/workflows/tests.yml`, `docs/ETAT_ACTUEL.md` (P-20 résolu, environnement), `docs/JOURNAL.md`. Aucun fichier du site modifié.
- **Décisions** : aucune nouvelle (application de D-033, D-034).
- **Tests lancés** : `.\tools\dev\tests.ps1` : **PHP 1301 réussis / 0 échoué ; JavaScript 10 fichiers sur 10 réussis**. `esbuild` vérifié fonctionnel malgré son script
  d'installation bloqué par npm 11.
- **Reste à faire / points d'attention** : fusion dans `main` et passage du dépôt en public après vérification GitHub verte ; P-21 (retirer `delete_repo`), P-17, P-18 à décider.

## 12/12/2026 — Suppression des anciens dépôts GitHub

- **Demande** : supprimer tous les anciens dépôts du compte GitHub (confirmé par le propriétaire après avoir été prévenu que 3 d'entre eux hébergeaient des sites en ligne).
- **Changements** : droit `delete_repo` ajouté à la connexion GitHub CLI (autorisation donnée par le propriétaire sur github.com) ; suppression **définitive** de
  `Check-Malick` (public, site GitHub Pages), `portfolio-malick` (public, site GitHub Pages), `Malick_Porfolio` (public, site GitHub Pages) et `agri` (privé).
  Les trois sites `malick650.github.io/…` correspondants ne sont plus en ligne.
- **Fichiers** : `docs/JOURNAL.md`, `docs/ETAT_ACTUEL.md`.
- **Décisions** : aucune.
- **Tests lancés** : liste des dépôts après suppression : seul `portfoliohub` (privé) reste.
- **Reste à faire / points d'attention** : la connexion GitHub CLI garde le droit `delete_repo` tant qu'il n'est pas retiré (`gh auth refresh -h github.com --remove-scopes delete_repo`,
  nouvelle autorisation par code) — recommandé.

## 12/12/2026 — Environnement de développement et automatismes en place

- **Demande** : vérifier le compte GitHub, rendre l'environnement entièrement opérationnel (certificat, PHP…), mettre en place des automatismes économes en tokens,
  et une documentation qui permette à toute session Claude (même un autre compte) de lire la documentation, corriger, documenter et publier seule ; versions à partir de v1.0.0 ;
  supprimer les anciens dépôts GitHub (en attente de confirmation : 3 d'entre eux hébergent des sites en ligne).
- **Changements** :
  - **Certificats (P-19)** : `C:\php\cacert.pem` créé (copie du paquet de certificats de Git) — la variable `SSL_CERT_FILE` devient valide ; `php.ini` : `openssl.cafile` et `curl.cainfo`
    pointent dessus, la ligne d'exemple `openssl.cafile="C:\chemin\vers\cacert.pem"` est neutralisée (sauvegarde `C:\php\php.ini.bak-20261212`) ;
  - **PHP (P-15)** : `extension=gd` activée ;
  - **Fins de ligne** : LF partout (`.gitattributes` `eol=lf`, `core.autocrlf=false`), 471 fichiers du poste convertis (contenu inchangé pour Git) — `levels.test.cjs` échouait en local à cause des CRLF ;
  - **Tests (P-10, P-16)** : `jsdom` 24.1.3 en dépendance de développement ; `npm run test:js` (`tools/dev/js-tests.mjs`) ; `run.php` passe la configuration à `render_cfg.php` en base64 ;
    vérification GitHub alignée (`npm ci` + `npm run test:js`) ;
  - **Automatismes** : `tools/dev/` (`tests.ps1`, `verifier.ps1`, `scan-secrets.php`, `publier.ps1`, `fusionner.ps1`, `version.ps1`, `README.md`) ;
  - **`CLAUDE.md`** réécrit, plus court : démarrage de session, méthode, cycle d'une correction, publication, retour arrière, poste ;
  - compte GitHub vérifié (lecture seule) : `Malick650`, nom « CHECK Malick », connexion `gh` active avec les droits `repo`, `workflow` ; 4 anciens dépôts listés.
- **Fichiers** : créés `tools/dev/*` ; modifiés `.gitattributes`, `.github/workflows/tests.yml`, `package.json`, `package-lock.json`, `tests/cv-studio/run.php`, `tests/cv-studio/e2e/render_cfg.php`,
  `CLAUDE.md`, `docs/DECISIONS.md` (D-033 point 10, D-034), `docs/ETAT_ACTUEL.md`, `docs/README.md`, `docs/JOURNAL.md`. Hors dépôt : `C:\php\php.ini`, `C:\php\cacert.pem`.
- **Décisions** : D-034 créée ; D-033 complétée (v1.0.0 = commit `a5f2c9e`).
- **Tests lancés** : `.\tools\dev\tests.ps1` sur le poste : **PHP 1301 réussis / 0 échoué** (126 s, identique à GitHub) ; **JavaScript 8 fichiers sur 10** (échecs P-20 inchangés) ;
  https vérifié sans contournement (PHP flux, PHP curl, GitHub CLI) ; syntaxe des scripts PowerShell vérifiée.
- **Documentation mise à jour** : voir Fichiers.
- **Reste à faire / points d'attention** : P-20 (enquête validée, à mener) ; suppression des anciens dépôts (confirmation demandée) ; passage du dépôt en public après P-20 ; P-17, P-18 à décider.

## 12/12/2026 — Dépôt GitHub créé (privé) et première vérification automatique

- **Demande** : prendre en charge la publication ; le propriétaire se connecte quand c'est nécessaire.
- **Changements** :
  - connexion GitHub : `gh auth login` (flux par code) lancé dans le terminal du propriétaire, autorisation donnée par lui sur github.com (compte `Malick650`) ;
    premier essai bloqué par P-19 (`SSL_CERT_FILE` pointe vers un fichier absent), contourné en neutralisant la variable pour la commande seulement ;
  - Git configuré globalement : nom « CHECK Malick », adresse masquée `173900586+Malick650@users.noreply.github.com`, `gh auth setup-git` ;
  - `README.md` : liens du badge complétés avec `Malick650` ;
  - premier commit `a5f2c9e` « chore: première version publiée de PortfolioHub (Laravel 12) » (575 fichiers) ; dépôt **privé** `Malick650/portfoliohub` créé et `main` envoyée.
- **Fichiers** : `README.md` ; documentation : `docs/ETAT_ACTUEL.md` (P-11, P-16, P-18, P-19, P-20, vérification automatique), `CLAUDE.md` (commandes git/gh sur ce poste), `docs/JOURNAL.md`.
- **Décisions** : aucune nouvelle (application de D-033).
- **Tests lancés** : avant le commit, contrôle des fichiers indexés (575, aucun fichier interdit) et des secrets (0 alerte). Vérification automatique GitHub n° 48970938148 :
  **rouge** — tests PHP 1301 réussis / 0 échoué ; tests JavaScript : 8 fichiers sur 10 réussis, échecs dans `secopts.test.cjs` et `situation.test.cjs` (P-20).
- **Documentation mise à jour** : voir Fichiers.
- **Reste à faire / points d'attention** : le dépôt reste privé et sans étiquette `v1.0.0` tant que la vérification n'est pas verte (D-033) — décision du propriétaire demandée
  (enquêter et corriger P-20, ou publier quand même) ; P-18 et P-19 à décider.

## 12/12/2026 — Préparation de la publication sur GitHub

- **Demande** : publier automatiquement le projet sur GitHub, de façon professionnelle, pour pouvoir revenir à une version précédente et le présenter sur le portfolio
  du propriétaire. Plan proposé puis validé (« ta recommandation » : dépôt public, licence « Tous droits réservés », nom `portfoliohub`, branches + fusion, adresse e-mail masquée).
- **Changements** :
  - installation de Git 2.56.1 et GitHub CLI 2.106.1 (`winget`, sources officielles, empreintes vérifiées par l'installateur) ;
  - `.gitignore` complété : ancien dossier `uploads/`, fichiers des utilisateurs de `public/uploads/` (seuls `.htaccess`, `demo/`, `connexion*.png` gardés), `docs/prive/`,
    `.claude/settings.local.json`, sauvegardes ; ajout de `.gitattributes` (fins de ligne, fichiers binaires) ;
  - documentation rendue publiable : nom de base, de compte et chemins du serveur retirés de `DECISIONS.md`, `ETAT_ACTUEL.md`, `JOURNAL.md` (deux passages d'entrées
    précédentes rendus génériques, pour la sécurité) et `CLAUDE.md` ; détails déplacés dans la note locale non publiée `docs/prive/PRODUCTION.md` ;
  - vitrine : nouveau `README.md` (présentation, fonctionnalités, aperçus, technologies, architecture, sécurité, tests, installation, licence) ; l'ancien contenu
    orienté déploiement est repris et complété dans `docs/DEPLOIEMENT.md` ; `LICENSE` « Tous droits réservés » ; `composer.json` : licence `proprietary` ;
    `LISEZMOI.txt` : renvoi vers `docs/DEPLOIEMENT.md` ;
  - vérification automatique : `.github/workflows/tests.yml` (tests PHP et JavaScript sous Linux) ;
  - dépôt Git local initialisé (branche `main`, `core.quotepath=off`), aucun commit encore (identité de commit = adresse masquée GitHub, connue après connexion).
- **Fichiers** : créés `.gitattributes`, `.github/workflows/tests.yml`, `LICENSE`, `docs/DEPLOIEMENT.md`, `docs/prive/PRODUCTION.md` (non publié) ;
  modifiés `.gitignore`, `README.md`, `composer.json` (licence), `LISEZMOI.txt`, `CLAUDE.md`, `docs/DECISIONS.md`, `docs/ETAT_ACTUEL.md`, `docs/README.md`, `docs/JOURNAL.md`.
- **Décisions** : D-033 créée ; `CLAUDE.md` : règle 11 (publication automatique) et section « Git et GitHub ».
- **Tests lancés** :
  - liste des fichiers à publier (`git ls-files --others --exclude-standard`) : 575 fichiers, aucun fichier interdit (`.env`, `vendor/`, `uploads/`, photos d'utilisateurs, `docs/prive/`, journaux) ;
  - contrôle des secrets (script temporaire hors projet `scan_secrets.php`, valeurs jamais affichées) : 8 valeurs secrètes du `.env` + 5 motifs de clés recherchés
    dans les 575 fichiers : **0 alerte** ;
  - images `public/uploads/connexion*.png` regardées : visuels promotionnels du site, sans donnée personnelle ;
  - vérification automatique GitHub : pas encore exécutée (dépôt non publié).
- **Documentation mise à jour** : voir Fichiers.
- **Reste à faire / points d'attention** : connexion GitHub par le propriétaire, premier commit, création du dépôt (d'abord privé le temps de vérifier la vérification
  automatique, puis public), étiquette `v1.0.0` ; P-18 (`composer.lock` absent) à décider.

## 12/12/2026 — Règles de travail permanentes et écriture en production depuis le poste local

- **Demande** : intégrer les 10 règles de travail du propriétaire pour toutes les futures sessions (documentation tenue à jour sans demande manuelle) ;
  l'accès à la base de production doit fonctionner en écriture comme en lecture (par exemple pour appliquer des migrations), sinon travailler en local et déployer à la fin.
- **Changements** :
  - vérification sans écriture des droits du compte (`SHOW GRANTS`) : `ALL PRIVILEGES` sur la base → écriture et migrations possibles depuis le poste local, repli inutile ;
  - D-031 (lecture libre ; écriture lorsque l'opération figure dans un plan validé, avec contrôle préalable, sauvegarde des tables touchées si des données changent,
    confirmation juste avant toute opération destructive) remplace D-030 ; D-032 enregistre les 10 règles de travail ;
  - `CLAUDE.md` réorganisé : section « Méthode de travail — règles permanentes », documentation, base de production, commandes avec / sans écriture ;
  - en-tête de `DECISIONS.md` : seules les décisions validées y entrent, les idées deviennent des questions « À trancher » (règle 8) ;
  - nouveau problème P-17 : compte de base accessible depuis n'importe quelle adresse avec tous les droits.
- **Fichiers** : modifiés `CLAUDE.md`, `docs/DECISIONS.md`, `docs/ETAT_ACTUEL.md`, `docs/README.md`, `docs/JOURNAL.md`. Aucun fichier du code source modifié.
- **Décisions** : D-031 et D-032 créées ; D-030 passe à « Remplacée par D-031 ».
- **Tests lancés** : `SHOW GRANTS FOR CURRENT_USER()` en session lecture seule (script temporaire hors projet `prod_grants_check.php`) : droits d'écriture et de modification du schéma confirmés (détail dans `docs/prive/PRODUCTION.md`). *[Passage rendu générique le 12/12/2026 avant publication sur GitHub.]*
  Relecture du code de `ph:keys` : sans option, la commande ne fait que lire (écritures seulement avec `--migrate` / `--apply`). Aucune écriture en production.
- **Documentation mise à jour** : voir Fichiers.
- **Reste à faire / points d'attention** : P-17 à décider (mot de passe, restriction d'accès).

## 12/12/2026 — Accès local à la base de production (lecture seule par défaut)

- **Demande** : le propriétaire autorise l'utilisation des coordonnées alwaysdata pour se connecter depuis le poste local à la base en ligne, en vue de mises en production après corrections.
- **Changements** : nouvelle décision D-030 (lecture autorisée avec `PH_AUTO_HEAL=false` et session SQL en lecture seule ; écriture uniquement sur accord explicite par opération ;
  tests toujours isolés) qui remplace D-028 ; contrôle en lecture seule de la base de production.
- **Fichiers** : modifiés `docs/DECISIONS.md` (D-028 remplacée, D-030 créée), `CLAUDE.md` (section sécurité du poste local), `docs/ETAT_ACTUEL.md` (§ 1 « Base de production », P-01, § 6), `docs/JOURNAL.md`. Aucun fichier du code source modifié.
- **Décisions** : D-030 créée ; D-028 passe à « Remplacée par D-030 » (sa procédure d'isolement reste celle des tests).
- **Tests lancés** : script temporaire hors du projet (`prod_readonly_check.php`), `PH_AUTO_HEAL=false`, session `READ ONLY` confirmée par le serveur ; aucune donnée personnelle lue
  (version, liste des tables, table `migrations`, présence de colonnes). Résultat : connexion OK, MariaDB 11.4.14, 37 tables, 36 migrations exécutées = 36 fichiers locaux, aucune en attente.
- **Documentation mise à jour** : voir Fichiers.
- **Reste à faire / points d'attention** : cohérence des fichiers déployés non vérifiable depuis la base (P-06, P-07) ; état des clés Moneroo (P-04) vérifiable par `php artisan ph:keys`, non lancé.

## 12/12/2026 — Correction P-13 : plus d'`exit()` natif dans les scripts hérités

- **Demande** : corriger le problème P-13 repéré lors de la mise en place de la documentation.
- **Changements** : dans les 3 scripts concernés, le bloc `catch (Exception $e)` qui faisait `exit('Erreur : ' . $e->getMessage())` :
  - relance désormais les exceptions HTTP (`HttpExceptionInterface`) : le `abort(404)` placé dans le `try` (CV ou portfolio introuvable / d'un autre utilisateur)
    donne de nouveau une **vraie page 404** au lieu d'une erreur 500 « Erreur : » — **changement de comportement visible**, conforme à l'intention du code ;
  - pour toute autre erreur : `Log::error('[nom_du_script] …')` avec l'exception, statut 500, message générique en français, fin par `ph_exit()` (la réponse repasse par Laravel :
    en-têtes de sécurité, session).
- **Fichiers** : modifiés `app/Legacy/user_cv_preview.php`, `app/Legacy/user_cv_print.php`, `app/Legacy/user_portfolio_preview.php` (bloc `catch` final uniquement) ;
  `docs/ETAT_ACTUEL.md`, `docs/ARCHITECTURE.md` (§ 4.2), `docs/DECISIONS.md` (D-004 précisée), `docs/JOURNAL.md`.
- **Décisions** : D-004 précisée (règles `ph_exit` / relance des exceptions HTTP / journalisation dans les `catch`). Aucune nouvelle décision.
- **Tests lancés** :
  - `php -l` sur les 3 fichiers : aucune erreur de syntaxe ;
  - script de vérification temporaire **hors du projet** (`verif_p13.php`, dossier de travail de la session), base SQLite en mémoire (D-028), journal redirigé vers un fichier temporaire :
    il exécute chaque script comme `Runtime` (session, `$_GET`, tampon, `LegacyExit`). Cas 1, tables absentes (erreur SQL) : fin par `ph_exit()`, statut 500, message générique,
    aucun `SQLSTATE` affiché, détail écrit dans le journal. Cas 2, tables vides : `NotFoundHttpException` 404 relancée, rien affiché, rien journalisé.
    **Résultat : 24 réussis, 0 échoué.**
  - Limite : `Runtime::endpoint()` lui-même n'a pas été exécuté (il lance `SELECT @@SESSION.sql_mode`, propre à MySQL, impossible sur SQLite) ; le passage par une vraie requête HTTP n'a pas été testé.
  - `tests/cv-studio/run.php` non relancé : aucun de ses tests ne vise ces 3 scripts (vérifié par recherche dans `tests/`).
- **Documentation mise à jour** : voir Fichiers.
- **Reste à faire / points d'attention** : `user_portfolio_preview.php` reste orphelin (P-14), corrigé par cohérence. Les fichiers modifiés doivent être déposés sur le serveur pour prendre effet.

## 12/12/2026 — Mise en place de la documentation permanente

- **Demande** : créer une documentation de référence (architecture, décisions, état actuel, suivi des évolutions) et des règles dans `CLAUDE.md`
  pour la consulter et la tenir à jour, sans modifier le code source ni toucher à la base de production. Organisation proposée puis validée par le propriétaire.
- **Changements** :
  - analyse du code source (routes, `Runtime`, middlewares, auto-réparation, `LegacyBridge`, `MediaStore`, migrations, vues, JavaScript), des documents existants,
    du `.env` (valeurs secrètes masquées) et des journaux `storage/logs/` ;
  - `ARCHITECTURE.md` réécrit et complété en conservant le contenu de l'ancienne version (auto-réparation, sécurité, règle des médias) ;
    correction de l'affirmation « pas de SQL brut » (fausse pour les scripts hérités) ;
  - création du registre des décisions (29 décisions reconstituées depuis l'existant + 2 questions à trancher), de l'état actuel, de ce journal et du sommaire ;
  - `MIGRATION_STATUS.md` gelé (note d'archive en tête, contenu inchangé) ;
  - `CLAUDE.md` réécrit en français, avec les règles de consultation / mise à jour de la documentation et la procédure d'isolement de la base.
- **Fichiers** : créés `docs/README.md`, `docs/DECISIONS.md`, `docs/ETAT_ACTUEL.md`, `docs/JOURNAL.md` ; modifiés `docs/ARCHITECTURE.md`, `docs/MIGRATION_STATUS.md` (en-tête seulement), `CLAUDE.md`.
  Aucun fichier du code source modifié.
- **Décisions** : D-001 à D-029, Q-001, Q-002 (D-028 et D-029 sont nouvelles ; les autres décrivent l'existant).
- **Tests lancés** :
  - vérification de l'isolement de la base (script temporaire hors du projet qui affiche la configuration chargée) : d'abord MariaDB factice `127.0.0.1:1`
    (isolé mais démarrage de plus de 60 s, chaque connexion refusée coûtant environ 3,1 s), puis SQLite en mémoire (`default=sqlite`, `auto_heal=false`, démarrage en 5,6 s) — retenu dans D-028 ;
  - premier lancement de `php tests/cv-studio/run.php` avec la base MariaDB factice : arrêté par moi après blocage (processus en attente des connexions refusées) ; aucun résultat retenu ;
  - `php tests/cv-studio/run.php` avec SQLite en mémoire : **1075 réussis, 163 échoués**, 161 s. Les 163 échecs ont deux causes liées au poste :
    extension `gd` absente (2 exceptions) et configuration JSON abîmée par `escapeshellarg()` sous Windows pour les rendus `render_cfg.php` (161 vérifications) — voir `ETAT_ACTUEL.md` P-15, P-16 ;
  - tests jsdom, scénarios Chrome, `tests/ui/ui.js`, tokeniseur : **non lancés** (jsdom / puppeteer absents du poste, `bash` absent, `ui.js` exige un serveur et une base).
- **Documentation mise à jour** : toutes (voir Fichiers).
- **Reste à faire / points d'attention** : voir `ETAT_ACTUEL.md` § 5 (problèmes P-01 à P-16) et `DECISIONS.md` Q-001, Q-002.
  Fichiers temporaires de vérification créés **hors du projet** (dossier de travail de la session) : `check_env.php`, `pdo_time.php`. Aucun fichier du projet créé par les tests n'a été laissé (le lanceur nettoie ses fichiers temporaires).
