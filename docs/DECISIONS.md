# Registre des décisions techniques et fonctionnelles

> Document permanent. Chaque décision est une **règle à respecter** pour ne pas casser l'existant.
> Avant toute intervention : relire les décisions de la zone touchée. Si une demande contredit une décision **active**,
> le signaler avant d'agir ; si la décision change, ne pas la supprimer : passer son statut à « Remplacée par D-xxx » et créer la nouvelle fiche.
>
> **Format d'une fiche** : statut · origine (date ou version) · source (où la règle est constatée) · décision · pourquoi · à respecter.
> **Statuts** : `Active` · `Remplacée par D-xxx` · `Abandonnée` · `À trancher`.
> **Ce qui entre ici** (D-032, règle 8) : seulement une décision **validée par le propriétaire** ou constatée dans l'existant. Une idée évoquée en discussion n'est pas
> une décision : elle reste dans la discussion ou, si elle mérite d'être gardée, dans la section « Questions à trancher » (Q-xxx) avec le statut `À trancher`.
> **Origine des fiches D-001 à D-029** : reconstituées le 12/12/2026 à partir du code et des documents existants. Elles décrivent des choix
> **déjà en place** ; la colonne « source » indique où chacun a été constaté (✅ vérifié dans le code, 📄 affirmé par un document du dossier `docs/`).

## Sommaire

| N° | Décision | Zone | Statut |
|---|---|---|---|
| D-001 | Tout est rédigé en français | général | Active |
| D-002 | Livraison « sans commande » sur le serveur | déploiement | Active |
| D-003 | Mêmes URLs que l'ancien site | routes | Active |
| D-004 | Scripts hérités exécutés par `Runtime`, réécriture progressive | architecture | Active |
| D-005 | Migrations idempotentes, aucune donnée modifiée ni supprimée | base de données | Active |
| D-006 | Auto-réparation de la base à l'exécution | base de données | Active |
| D-007 | Secrets : `.env` prioritaire, clés API chiffrées en base | sécurité | Active |
| D-008 | Règles des médias (`MediaStore`) et dossier `public/uploads` intouchable | fichiers | Active |
| D-009 | Mises à jour sans rechargement de page | interface | Active |
| D-010 | CSRF partout, déconnexion en POST, redirection https en 308 | sécurité | Active |
| D-011 | Administration invisible et permissions par rubrique | administration | Active |
| D-012 | CSP en liste blanche, `unsafe-inline` conservé pour l'instant | sécurité | Active |
| D-013 | Aucun `eval()`, aucun texte utilisateur inséré comme HTML | sécurité / JS | Active |
| D-014 | Limites de débit et de taille sur les points d'entrée coûteux | sécurité / IA | Active |
| D-015 | CV Studio : principes de rendu | CV Studio | Active |
| D-016 | CV Studio : architecture des modules JavaScript | CV Studio | Active |
| D-017 | Nouvelle variante de CV = jeton ou option, jamais un modèle dupliqué | CV Studio | Active |
| D-018 | Mobile / tablette (< 1025 px) : affichage d'origine conservé | interface | Active |
| D-019 | Traductions livrées dans le code, l'IA ne reçoit que des textes fixes | i18n / IA | Active |
| D-020 | Nom de la plateforme jamais écrit en dur | interface | Active |
| D-021 | Design system : Inter, une seule famille de couleurs, boutons `.phb` | design | Active |
| D-022 | Photo de CV : `null` = inchangé, suppression explicite | CV / fichiers | Active |
| D-023 | Lettres : téléchargement = impression du navigateur, dernière écriture gagnante | lettres | Remplacée par D-068 (téléchargement) |
| D-024 | Lien public du CV généré par le serveur | CV | Active |
| D-025 | Import LinkedIn abandonné | CV Studio | Abandonnée |
| D-026 | Géolocalisation des visiteurs désactivée par défaut | vie privée | Active |
| D-027 | Pas de PHPUnit : lanceurs de tests maison | tests | Active |
| D-028 | Aucune commande contre la base de production depuis la copie locale | méthode de travail | Remplacée par D-030 |
| D-029 | Organisation de la documentation permanente | documentation | Active |
| D-030 | Base de production accessible depuis le poste local : lecture seule par défaut, écriture sur accord explicite | méthode de travail | Remplacée par D-031 |
| D-031 | Base de production en lecture et en écriture depuis le poste local, écritures dans un plan validé | méthode de travail | Active |
| D-032 | Méthode de travail : 10 règles permanentes | méthode de travail | Active |
| D-033 | Gestion de versions avec Git et publication sur GitHub | méthode de travail | Active |
| D-034 | Outils de développement automatisés et poste aligné sur GitHub | méthode de travail | Active |
| D-035 | Typographie sobre et couleur réservée aux boutons (éditeur de CV, Mes CV) | design | Active |
| D-036 | Enregistrement automatique du CV ; contrôles d'abonnement au téléchargement | CV Studio | Active |
| D-037 | Site local de test (vrai site, base MariaDB locale, comptes de test) | méthode de travail | Active |
| D-038 | IA : mode « Gratuit » ou « Optimisé » choisi sur la clé OpenRouter ; paramètres du site dans le .env | IA / administration | Active |
| D-039 | Thème des panneaux : Système par défaut, Clair ou Sombre au choix dans Paramètres ; menu admin aligné sur le menu utilisateur | Interface | Active |
| D-040 | Utiliser le site sans compte : compte visiteur temporaire, compte demandé pour enregistrer pour de bon, télécharger, publier ou partager | Comptes / accès | Active |
| D-041 | Détecteur d'opportunités : chasses en file d'attente, budget par clé et par chasse, apprentissage, historique des recherches des comptes inscrits ; prêt pour plusieurs serveurs | Offres d'emploi | Active |
| D-042 | Détecteur d'opportunités, lot 2 : sites d'emploi lus gratuitement (robots.txt respecté, jamais contourné), sources découvertes et promues, Google Jobs page suivante | Offres d'emploi | Active |
| D-043 | Détecteur d'opportunités, lot 3 : groupes Facebook appris (F3 en priorité), mots déclencheurs appris par pays, entreprises LinkedIn, IA par lot pour les publications, anti-arnaque complet | Offres d'emploi | Active |
| D-044 | Détecteur d'opportunités, lot 4 : chaînes Telegram publiques lues gratuitement (t.me/s), X / Instagram / TikTok en exploration, éclaireur IA sans privilège | Offres d'emploi | Active |
| D-045 | Détecteur d'opportunités, lot 5 : profil de recherche appris et modifiable (« Ce que je cherche »), classement personnel de « Pour vous » avec raisons et diversité | Offres d'emploi | Active |
| D-046 | Détecteur d'opportunités, lot 6 : alertes groupées, dépôt d'offres sans compte, mise en relation anonyme, WhatsApp de l'administrateur (côté Laravel, passerelle Cloud), onglet « Détecteur » | Offres d'emploi | Active |
| D-047 | Offres encore d'actualité seulement ; médias et pont QR WhatsApp ; sous-onglets du détecteur ; référentiel des intitulés ; « Mes outils » / « Aide » ; droits des plans d'abonnement (IA, lettres, traductions, offres) | Offres d'emploi, menu, abonnements | Active |
| D-048 | Recherche par pays et par ville : pages de liste découvertes gratuitement, ville rattachée à son pays, offre rangée dans le pays de sa ville ; page des offres épurée (bleu) ; admin offres / support ; gratuités dans Abonnements ; portfolios en liste | Offres d'emploi, administration, portfolios | Active |
| D-049 | CV : tailles de l'en-tête (nom et prénom, titre du poste, coordonnées) réglables à part ; un changement de design seul s'enregistre automatiquement | CV Studio | Active |
| D-050 | Recherche d'offres : chaque « Rechercher » relance la plateforme un palier plus loin ; l'IA sans raisonnement ; aperçu du CV en feuilles séparées ; paiement sans nom de passerelle | Offres, IA, CV Studio, paiement | Active |
| D-051 | « Mes portfolios » comme « Mes CV » (Cartes / Grille / Liste, menu ⋮), éditeurs sans « Mes outils » ni « Aide », taille de l'en-tête dans le formulaire du CV, recherches récentes complètes | Portfolios / CV / Offres | Active |
| D-052 | Formulaire du portfolio comme le CV (menus ⋮ des sections, aperçu en direct à droite, sans barre latérale), boutons de l'admin des offres, mention légale des offres, recherches enregistrées seulement sur demande | Portfolios / Offres / Légal | Active |
| D-053 | Éditeur du portfolio : défilement et modèles comme le CV (formulaire seul à défiler, barre « Modèles » sous l'aperçu), plus de boutons en bas, vidéos par lien seulement | Portfolios | Active |
| D-054 | Titres fixes dans le formulaire du portfolio, éditeur du portfolio comme le CV en haut à gauche, admin des modèles et réseau social sobres, courriels du support après la réponse | Portfolios / CV / Admin / Social / Support | Active |
| D-055 | En-tête du CV réglable dans le formulaire (taille, gras, italique), barre du haut du portfolio comme le CV (annuler / rétablir, langue en liste seule), réseau social et notifications sobres | CV / Portfolios / Social / Notifications | Active |
| D-056 | Sauts de page du formulaire du CV visibles et gérables quand la rubrique est repliée | CV | Active |
| D-057 | Page d'accueil : démonstrations animées (offres réelles, vrais formulaires et vrais modèles du CV, du portfolio et de la lettre) à la place de l'en-tête et des vitrines | Accueil | Active (forme précisée par D-058) |
| D-058 | Démonstrations de l'accueil fidèles : les vrais écrans (balisage, feuilles, styles, rendus) isolés et joués dans des iframes ; tarifs suivis des témoignages, explication des tarifs retirée | Accueil | Active |
| D-059 | Paiements Moneroo : lecture réelle chez Moneroo à chaque étape (montant payé, frais, moyen réel, numéro masqué) enregistrée avant l'activation, contrôles avant activation, reprise après la croix, retour à la page d'origine, suivi en direct (utilisateur et administration) | Paiements / Sécurité | Active |
| D-060 | Transparence des paiements (numéro complet, statuts bruts, volet de détail façon offres d'emploi), retraits Moneroo réparés avec soldes communs et erreurs techniques détaillées, boutons verrouillés pendant leur action et verrou anti-doublon côté serveur, champs qui s'agrandissent, audit de sécurité | Paiements / Sécurité / Formulaires | Active |
| D-061 | Connexion et inscription Google / Facebook conformes à la documentation officielle (Graph API maintenue, jeton vérifié, écran de Google à l'inscription) et page « Confirmer » avant toute création ou tout rattachement de compte | Authentification | Active |
| D-062 | Application installable (PWA) : manifeste, icônes, programme d'arrière-plan sans cache des données (page « Pas de connexion » seulement), bouton « Installer l'application » ; jamais sur les pages publiques des utilisateurs ni les aperçus | Interface / Temps réel | Active |
| D-063 | Corrections v63 du propriétaire : limites de recherche par abonnement, paiement fermé = « Annulé » (réversible), bouton « Installer » aussi sur les pages publiques et les éditeurs, notifications sur l'appareil | Offres / Paiements / Interface | Active (modifie D-059, D-062) |
| D-064 | Accueil : cartes du haut présentées comme « Mes CV » en « Grille », animées au défilement ; suivi de l'installation en étapes, sans pourcentage inventé | Accueil / Interface | Active (précise D-058, D-063) |
| D-065 | Portfolio : barre de personnalisation sous l'aperçu, cinq modèles refaits (Marron, Clair, Lima, Ras, Solo), formulaire présenté comme celui du CV | Portfolio | Active |
| D-066 | Identité de la plateforme réglée par l'administration (logo, réseaux sociaux, « Suivez-nous »), paramètres en onglets, accueil sur téléphone sans noir | Accueil / administration | Active |
| D-067 | Sécurité : tout est revérifié par le serveur | Sécurité | Active |
| D-068 | CV et lettres : PDF à vrai texte, téléchargé directement ; 1 ou 2 pages | CV / lettres | Active |
| D-069 | Filigrane « BROUILLON » sur les CV et lettres non payés | CV / lettres | Active |
| D-070 | Google / Facebook : confirmation après le choix du compte | Comptes | Active |
| D-071 | Retour du paiement dans l'application installée | Paiement | Active |
| D-072 | Redirections : adresses du site ou liste fixe seulement | Sécurité | Active |
| D-073 | Une seule police d'interface, polices hébergées, aperçus immédiats | Interface | Active |
| D-074 | Formulaires ouverts à tous, brouillon privé au-delà de la formule | Abonnements | Active |
| D-075 | Paiements : montants relus chez Moneroo, falsification déjouée | Paiement | Active |
| D-076 | Rubriques du CV déplacées par le serveur | CV | Active |
| D-077 | Volets côte à côte : défilement indépendant | Interface | Active |
| D-078 | Maintenance | Administration | Active |
| D-079 | Pages communes et couleurs | Interface | Active |
| D-080 | IA : clé suivante quand une clé est refusée | IA | Active |
| D-081 | Images légères | Interface | Active |
| D-082 | Synchronisation entre appareils sans rechargement | Interface | Active |
| D-083 | Vitesse | Plateforme | Active |
| D-084 | Visites guidées | Interface | Active |
| D-085 | Apprentissage par pays et par métier | Détecteur | Active |
| D-086 | Recherche dans tous les pays | Détecteur | Active |
| D-087 | Lecture de Taf4all | Détecteur | Active |
| D-088 | Offres pour chaque personne et apprentissage livré | Détecteur | Active |
| D-089 | Lecture automatique d'une annonce (recruteurs, administration) | Détecteur | Active |
| D-090 | Limite du compte d'IA gratuit et secours sans IA | IA | Active |
| D-091 | Lecture des documents importés | Import | Active |
| D-092 | Import dans un formulaire déjà rempli | Import | Active |
| D-093 | De l'aperçu au champ dans les trois éditeurs | Éditeurs | Active |
| D-094 | Annonce aux utilisateurs avant une maintenance | Administration | Active |
| D-095 | Centre de commandement, retraits, direct partout, PDF lisibles | Administration, éditeurs | Active |
| D-096 | Revue complète : limites des plans, reçus, traductions, e-mails, sécurité, offres | Tout le site | Active |
| D-097 | Référencement et domaine principal | Pages publiques | Active |
| D-098 | Plan conseillé avant un paiement à l'unité | Paiements, abonnements | Active |
| D-099 | Carnet des services extérieurs | Administration › Paramètres | Active |
| D-100 | Case « Je ne suis pas un robot » (Cloudflare) | Sécurité | Active |
| D-101 | Vrais soldes lus chez chaque passerelle | Administration › Retrait | Active |
| D-102 | Accueil sur téléphone : cartes sous les boutons, glissées au doigt | Accueil | Active |
| D-103 | Argent : valeur réelle en francs CFA, devise choisie par l'administrateur, erreurs expliquées | Paiements | Active |
| D-104 | En-tête à trois boutons et page « Modèles » par gammes | Pages publiques | Active |
| D-105 | Pages publiques : un en-tête, un pied de page, vrais modèles en texte, animations dans les deux sens | Pages publiques | Active |
| D-106 | Taille des textes selon l'écran, pied de page à ouvrir sur téléphone | Interface | Active |
| D-107 | Paramètres de l'administration : un seul onglet envoyé à la fois | Sécurité | Active |
| D-108 | Droits des administrateurs : super administrateur écrit dans la base, aucune ligne = aucun accès | Sécurité | Active |
| D-109 | Ni emoji ni sticker dans l'interface : icônes au trait | Interface | Active |
| D-110 | « Je ne suis pas un robot » : case du site en relève de Cloudflare | Sécurité | Active |
| D-111 | Cloudflare devant le site (CDN gratuit) | Hébergement | Active |
| D-112 | Heures affichées à l'heure du Bénin | Interface | Active |
| D-113 | E-mail de contact du site, réglé dans l'administration | Interface | Active |
| D-114 | Signature du site en bas de chaque e-mail | Interface | Active |
| D-115 | Modèle Mack : un film noir et rouge, un phénix qui grandit | Interface | Active |
| D-116 | Référencement mondial, pages par service et par pays, défilement léger sur téléphone | Interface | Active |
| D-117 | Démonstrations : un film sur téléphone, l'outil vivant sur ordinateur | Interface | Active |
| D-118 | Vitesse : films partout, page suivante préparée avant le clic | Interface | Active |
| D-119 | Éditeur de portfolio : modèles préparés avant le clic | Interface | Active |
| D-120 | Liens publics : photo et modèle suivis en direct, sans rechargement | Interface | Active |
| D-121 | Portfolios des membres : page `/portfolios` ouverte à tous et référencée | Référencement | Active |
| D-122 | Pages connectées allégées : scripts et styles fixes en fichiers, pas de WebSocket | Performance | Active |
| D-123 | Modèles de portfolio : la page défile toute seule dans la carte | Interface | Active |
| D-124 | Les cinq services en cartes illustrées | Interface | Active |
| D-125 | Pages de référencement : exemples complets, modèles Word, signature | Référencement | Active |
| D-126 | Page publique des offres de recruteurs, après relecture | Référencement | Active |
| D-127 | Pied de page commun des portfolios | Portfolio | Active |
| D-128 | Miniatures des vidéos copiées sur le site | Portfolio | Active |
| D-129 | Mack, base de tous les modèles de portfolio | Portfolio | Active |
| D-130 | Modèles de lettre : même règle de formule que les CV | Lettres | Active |
| D-131 | Mise à jour en place, offre à la place d'un CV, IA arrêtée par l'administration | Général | Active |
| D-132 | Offres : un seul tri, phrase comprise sans IA, recherche par entreprise | Offres | Active |
| D-133 | Éditeurs en français, traduction réversible, suggestions par métier, IA du premier coup | CV / Lettre / Portfolio / IA | Active |
| D-134 | Portfolio : témoignages et FAQ ouverts à tous les plans | Portfolio / Abonnements | Active |
| D-135 | Portfolio : effets à combiner, par partie ou par carte | Portfolio | Active |
| D-136 | Lecture des documents et adaptation : réussir du premier clic, ne garder que le vrai | IA | Active |
| D-137 | Textes de l'interface : 14 points au moins, agrandis sur tablette, partout | Interface | Active |
| D-138 | Changer de modèle de CV : aperçus préparés d'avance | CV | Active |
| D-139 | Modèles de CV : le texte saisi garde sa casse | CV | Active |
| D-140 | Menu ⋮ du CV : options sans effet retirées, libellés clairs | CV Studio | Active |
| D-141 | Liens publics : contrôle toutes les 2 à 3 secondes | Interface | Active |
| D-142 | Téléchargement visible partout, PDF identique à l'écran | Interface | Active |
| D-143 | Inscription : plans montrés d'abord, nom du plan lu dans la base, relances d'abonnement | Abonnements | Active |
| D-144 | Services vendus à l'unité, réglés par l'administrateur et gardés en base | Abonnements | Active |
| D-145 | Durée des plans à 0, fin des accès jamais payés, cases des e-mails automatiques | Abonnements | Active |
| D-146 | FedaPay encaisse directement, l'administrateur choisit la passerelle | Paiements | Active |
| D-147 | Tout suit la taille de l'écran : textes, boutons, marges, menus, fenêtres | Interface | Active |
| D-148 | CV, lettre et portfolio : même présentation d'éditeur | Interface | Active |
| D-149 | Aperçus non payés : filigrane décidé par le serveur ; en-têtes des éditeurs | Sécurité / Interface | Active |
| D-150 | Modifications épuisées : téléchargement du CV toujours permis, blocage au choix de l'administrateur | Paiement | Active |
| D-151 | Clés reconnaissables à leur début et leur fin ; notifications de jobespace.com seulement | Administration | Active |
| D-152 | Alertes de chaque administrateur choisies une par une, respectées par le serveur | Administration | Active |
| D-153 | Retraits : numéro entier visible, montant relu avant l'envoi, tableau sans défilement horizontal | Administration | Active |
| D-154 | Numéros d'essai des retraits : ceux publiés par les passerelles, en mode essai seulement | Administration | Active |
| D-155 | Numéros d'essai des paiements : rangée qui défile, avec l'icône de la passerelle | Administration | Active |
| D-156 | Retrait : passerelle choisie et affichée en haut de la fenêtre | Administration | Active |
| D-157 | Devise du site : un seul réglage, pour tous les prix (remplace D-103 pour l'affichage chez le client) | Paiement | Active |
| D-158 | Retraits : la réponse de la passerelle est montrée telle quelle | Administration | Active |
| D-159 | Parcours des inscrits et paiements abandonnés au centre de commandement | Administration | Active |
| D-172 | Un texte déjà traduit ne repart plus à l'IA ; cache périmé retiré chaque nuit | IA, coûts | Active |
| D-173 | « Adapter mon CV » sur chaque offre : CV choisi sur place, offre déjà présélectionnée dans le formulaire | Offres, CV | Active |
| D-174 | Lien partagé d'une offre : page d'extrait, jamais indexée, avec d'autres offres | Offres, partage | Active |
| D-175 | Notifications : plus de bouton « Supprimer l'historique » | Notifications | Active |
| D-176 | Compatibilité d'une offre avec le profil, « Voir l'annonce » dans la liste | Offres | Active |
| D-177 | Robots ordinaires refusés : plus d'alerte « Attaque en cours » | Sécurité, administration | Active |
| D-178 | Pays du compte fixe ; offres proposées dans sa langue | Offres, paramètres | Active |
| D-179 | « Ce que je cherche » : lecture plus juste des CV | Offres | Active |
| D-180 | CV déjà adapté à une offre, marqué et ouvert en un appui | Offres, CV | Active |
| D-181 | Fenêtres : boutons du bas à parts égales sur toute la largeur | Interface | Active |
| D-182 | Montants : milliers bien séparés, écriture propre à chaque monnaie | Paiements, interface | Active |
| D-183 | E-mail au propriétaire quand son portfolio est aimé | E-mails, page sociale | Active |
| D-184 | Nom de chaque personne dans les messages de diffusion | Administration, e-mails | Active |
| D-185 | Offres des recruteurs : toujours validées par l'administrateur | Offres d'emploi, sécurité | Active |
| D-186 | Exemples des champs : personnes inventées, métiers variés | Interface | Active |
| D-187 | Essais de connexion : compteurs par adresse et par e-mail, attaques réparties | Sécurité | Active |
| D-188 | Deuxième vérification des administrateurs : appareil, code par e-mail, codes de secours | Sécurité | Active |
| D-171 | Recherche : façons de parler, quartiers et anglais simple compris | Offres | Active |
| D-170 | Une confirmation de paiement refusée n'est pas une attaque | Sécurité, paiements | Active |
| D-169 | Notifications : chaque appareil dit son état et peut être essayé | Notifications | Active |
| D-168 | Recherches retirables une par une, réglages retirés jamais remis | Offres | Active |
| D-167 | « Je ne suis pas un robot » aussi avant Google et Facebook, réponses non réutilisables | Sécurité, Connexion | Active |
| D-166 | Case « Je ne suis pas un robot » : jamais de passage sans contrôle | Sécurité, Connexion | Active |
| D-165 | Une clé API désactivée n'est plus jamais appelée | IA, offres, paiements | Active |
| D-164 | Peu d'offres trouvées : la recherche va plus loin toute seule | Offres | Active |
| D-163 | Suivre une personne, réussite par demande, bilan des recherches | Commande | Active |
| D-162 | Assistant du site, dans le menu Aide | Aide, IA | Active |
| D-161 | Suggestions dans tout le formulaire CV et portfolio, avis demandé au client et jamais écrit | IA | Active |
| D-160 | Guide d'utilisation illustré, visite guidée étendue, « Guide » dans le menu Aide | Aide | Active |
| Q-001 | Position du bouton ⟳ « Nouvelles suggestions » (gauche ou droite) | CV Studio | À trancher |
| Q-002 | Note « à exécuter : php artisan migrate » dans `SUPPORT_PAGE.md` | documentation | À trancher |
| Q-003 | Pages CV : garder le bleu `#173dff` (choix « comme cv.fr ») ou passer au violet du site ? | design | À trancher |

---

## Général et déploiement

### D-001 — Tout est rédigé en français
- **Statut** : Active · **Origine** : dès la reconstruction · **Source** : ✅ code, commentaires, vues, `docs/`.
- **Décision** : interface, messages, commentaires du code et documentation sont en français.
- **Pourquoi** : public et propriétaire francophones ; cohérence avec l'existant.
- **À respecter** : écrire tout nouveau texte, commentaire et document en français.

### D-002 — Livraison « sans commande » sur le serveur
- **Statut** : Active · **Origine** : paquet Laravel initial · **Source** : 📄 `LISEZMOI.txt`, `README.md` ; ✅ `vendor/` présent, `public/js/ph-react.js` livré compilé.
- **Décision** : le paquet se dépose tel quel sur alwaysdata ; aucune commande (`composer`, `npm`, `artisan migrate`) n'est exigée. Les dépendances Composer et le bundle React compilé sont livrés.
- **Pourquoi** : le propriétaire ne lance pas de commandes sur l'hébergement.
- **À respecter** : ne jamais introduire une étape de compilation ou une commande obligatoire côté serveur. Une modification de `resources/js/react/` impose de **recompiler et livrer** `public/js/ph-react.js`.
  Les seules commandes documentées pour le propriétaire sont facultatives (`ph:keys`) ou la tâche cron `schedule:run`.

### D-003 — Mêmes URLs que l'ancien site
- **Statut** : Active · **Origine** : reconstruction · **Source** : 📄 `MIGRATION_STATUS.md` ; ✅ `routes/web.php`, `routes/admin_legacy.php`.
- **Décision** : toutes les adresses de l'ancien site sont conservées (pages, API, retours OAuth).
- **Pourquoi** : liens publics partagés, retours OAuth Google / Facebook déjà déclarés, favoris des utilisateurs.
- **À respecter** : ne pas renommer une URL existante ; ajouter une redirection si un changement est indispensable.

## Architecture et base de données

### D-004 — Scripts hérités exécutés par `Runtime`, réécriture progressive
- **Statut** : Active · **Source** : ✅ `app/Support/Legacy/Runtime.php`, `PublicPagesController`, `LegacyAdminController` ; 📄 `MIGRATION_STATUS.md` (« réécriture progressive possible, page par page »).
- **Décision** : les scripts de l'ancien site (`app/Legacy/`) tournent sous le contrôle de Laravel (session, utilisateur, connexion, en-têtes de sécurité) au lieu d'être réécrits d'un coup.
- **Pourquoi** : reprendre 155 routes rapidement sans changer l'interface.
- **À respecter** : dans un script hérité, jamais de `exit` / `die` / `header()` natifs : utiliser `ph_exit()`, `ph_header()`, `ph_status()` (`LegacyExit` / `LegacyRedirect`) ;
  dans un `catch (Exception $e)`, relancer les exceptions HTTP (`HttpExceptionInterface`, lancées par `abort()`), journaliser l'erreur (`Log::error`) et n'afficher qu'un message générique
  (règle précisée le 12/12/2026 lors de la correction de P-13) ; ne pas y ouvrir une autre connexion PDO ;
  ne pas supposer `STRICT_TRANS_TABLES` ou `ONLY_FULL_GROUP_BY` (désactivés le temps du script). Une réécriture en contrôleur natif se fait **page par page, à interface identique**, et se consigne dans `JOURNAL.md`.

### D-005 — Migrations idempotentes, aucune donnée modifiée ni supprimée
- **Statut** : Active · **Source** : ✅ toutes les migrations lues (`hasTable` / `hasColumn`, `down()` vide) ; 📄 `ARCHITECTURE.md`.
- **Décision** : une migration crée une table seulement si elle manque, ajoute seulement les colonnes manquantes, ne renomme rien, ne supprime rien, ne transforme pas les données.
- **Pourquoi** : elles s'exécutent sur la base de production existante (D-006).
- **À respecter** : toute nouvelle migration suit ce modèle (`if (! Schema::hasColumn(...))`). Une transformation de données ou une suppression exige une décision explicite du propriétaire et une sauvegarde.

### D-006 — Auto-réparation de la base à l'exécution
- **Statut** : Active · **Source** : ✅ `EnsureDatabaseHealthy`, `DatabaseHealer`, `EssentialDataSeeder` ; `.env` : `PH_AUTO_HEAL=true`.
- **Décision** : à la première requête web, les migrations en attente sont appliquées (`migrate --force`) et les données essentielles absentes sont recréées.
- **Pourquoi** : livraison sans commande (D-002), résistance à une table supprimée.
- **À respecter** : **déposer une migration sur le serveur = la lancer en production**. La tester avant sur une copie de la base. Le seeder ne doit insérer que ce qui manque.

### D-007 — Secrets : `.env` prioritaire, clés API chiffrées en base
- **Statut** : Active · **Source** : ✅ `config/database.php`, `config/portfoliohub.php`, `config/mail.php`, `LegacyBridge`, `SecretVault`, `KeyManager`.
- **Décision** : chaque secret vient du `.env`, à défaut de l'ancien `config/secrets.local.php`. Les clés API stockées en base sont chiffrées (`lv1:`), les anciennes (`enc:v1:`) relues via `LEGACY_APP_SECRET`. Une clé n'est jamais réaffichée en entier.
- **À respecter** : aucun secret dans le code, la documentation, les journaux ou les réponses. Changer `APP_KEY` rend illisibles les clés `lv1:` (🔎 déduit du fonctionnement de Laravel Crypt).

### D-008 — Règles des médias et dossier `public/uploads` intouchable
- **Statut** : Active · **Source** : ✅ `App\Services\MediaStore` ; 📄 `ARCHITECTURE.md` (version précédente), `SECURITY.md` n° 8.
- **Décision** : type vérifié par le contenu, noms aléatoires, chemins normalisés en `uploads/…` ; un chemin est gardé s'il est dans le dossier de l'utilisateur ou déjà enregistré dans l'élément ; suppression uniquement dans le dossier de l'utilisateur.
- **Pourquoi** : les fichiers de l'ancien site n'ont pas de dossier par utilisateur ; une photo jugée « inconnue » disparaissait.
- **À respecter** : passer par `MediaStore` pour tout envoi ou conservation de fichier ; ne jamais remplacer ni vider `public/uploads` (il contient les fichiers des utilisateurs) ; pièces jointes du support hors de `public/`.

## Interface et sécurité

### D-009 — Mises à jour sans rechargement de page
- **Statut** : Active · **Source** : ✅ `InjectLiveScript`, `ph_live.js`, `LiveController`, `ph-react.js` ; 📄 `MIGRATION_STATUS.md` (v50, v52).
- **Décision** : ajout, modification, suppression se reflètent sur place (PH_LIVE, couche React, empreinte des liens publics). Restent volontairement de vraies navigations : liens de menu, connexion / déconnexion, retour de paiement Moneroo, suppression du compte.
- **À respecter** : une nouvelle action doit mettre la page à jour sans `location.reload()` ; utiliser `PH_LIVE.swap` / `data-ph-ajax` ou l'API live existante.

### D-010 — CSRF partout, déconnexion en POST, redirection https en 308
- **Statut** : Active · **Source** : ✅ `bootstrap/app.php`, `routes/web.php`, `ForceHttps` ; 📄 `SECURITY.md` n° 3.
- **Décision** : jeton CSRF sur toute écriture, sauf `webhooks/*` (signature HMAC) et `api/portfolio/*` (formulaires publics fortement limités). Déconnexion en POST. Redirection https en 308 pour ne pas transformer un POST en GET.
- **À respecter** : aucune action qui modifie des données en GET ; toute nouvelle exception CSRF doit avoir une autre protection (signature, limite stricte).

### D-011 — Administration invisible et permissions par rubrique
- **Statut** : Active · **Source** : ✅ `EnsureAdmin`, `EnsureAdminPermission`, `routes/admin_legacy.php`.
- **Décision** : l'espace admin répond 404 aux non-admins (`users.role = 0` = admin) ; chaque route (page **et** API) porte `can.admin:<rubrique>` ; un admin **sans aucune permission enregistrée a tous les droits** (règle héritée de l'ancien site) ; inactivité admin limitée à `ADMIN_IDLE_SECONDS`.
- **À respecter** : toute nouvelle route d'administration ajoute `admin` + `can.admin:<rubrique>`.

### D-012 — CSP en liste blanche, `unsafe-inline` conservé pour l'instant
- **Statut** : Active · **Source** : ✅ `SecurityHeaders` ; 📄 `SECURITY.md` (pistes de durcissement).
- **Décision** : seuls les services externes réellement utilisés sont autorisés ; `unsafe-inline` reste nécessaire tant que les modèles de portfolio / CV contiennent du JS / CSS en ligne.
- **À respecter** : un nouveau CDN ou service externe doit être ajouté à la CSP (sinon il est bloqué) ; préférer l'auto-hébergement.

### D-013 — Aucun `eval()`, aucun texte utilisateur inséré comme HTML
- **Statut** : Active · **Source** : 📄 `SECURITY.md` (v57, v58, v59), `CV_STUDIO.md` § 21 ; ✅ vérifié par des tests PHP qui recherchent `innerHTML` / `eval(` dans certains scripts.
- **Décision** : texte utilisateur, nom de fichier ou message serveur affichés en texte brut (`textContent`, `nodeValue`) ; textes composés via `U.tr('… {0}', [valeur])` ; texte enrichi assaini côté serveur (`CvRichText`) ; iframe d'aperçu en `sandbox` sans `allow-same-origin`.

### D-014 — Limites de débit et de taille sur les points d'entrée coûteux
- **Statut** : Active · **Source** : ✅ `AppServiceProvider` (limiteurs), `routes/web.php`, `LimitRequestSize`.
- **Décision** : chaque route d'écriture ou d'IA a un limiteur ; les routes qui décodent un gros JSON ont `LimitRequestSize:<Ko>` ; les appels IA (payants) ont des limites strictes (ex. 6 / 10 min pour la traduction).
- **À respecter** : toute nouvelle route d'API reprend ce modèle (`auth`, `throttle`, `LimitRequestSize` si corps JSON).

## CV Studio, lettres et contenus

### D-015 — CV Studio : principes de rendu
- **Statut** : Active · **Source** : 📄 `CV_STUDIO.md` § 2.
- **Décision** : (1) un CV sans réglage (`design_config = NULL`) s'affiche exactement comme avant ; on ne stocke que les écarts. (2) Le serveur produit HTML et CSS, le JavaScript ne refait pas le rendu. (3) Aperçu et enregistrement partagent le même nettoyage (`CvContent`) et le même modèle. (4) Rien de l'utilisateur n'atteint le CSS (listes blanches `CvDesign::sanitize`). (5) La configuration est de la donnée (`config/cv_studio*.php`).

### D-016 — CV Studio : architecture des modules JavaScript
- **Statut** : Active · **Source** : 📄 `CV_STUDIO.md` § 3 et § 21 ; ✅ `views/user/partials/cv-studio-assets.php`.
- **Décision** : ordre de chargement fixe (`core → … → i18n`, `i18n` en dernier) ; un module = une responsabilité ; communication par le bus ou l'API d'un module, jamais par le DOM d'un autre ; `studio.form.js` est le seul à connaître l'éditeur d'origine ; toute fenêtre passe par `Studio.dialog.open` ; chaque module commence par un en-tête à jour.

### D-017 — Nouvelle variante de CV = jeton ou option, jamais un modèle dupliqué
- **Statut** : Active · **Source** : 📄 `CV_STUDIO.md` § 4, § 5, § 11.
- **Décision** : une variante de rendu s'ajoute comme jeton CSS `--cv-*` / option de `CvDesign` ou de `CvSections` ; un nouveau modèle suit la procédure du § 5 (fichier, `token-maps.json`, tokeniseur, `config/cv_studio_templates.php`).

### D-018 — Mobile / tablette (< 1025 px) : affichage d'origine conservé
- **Statut** : Active · **Source** : 📄 `CV_STUDIO.md` § 1 et § 23, `MIGRATION_STATUS.md` (v53).
- **Décision** : les refontes ordinateur ne changent pas l'affichage mobile d'origine, sauf travail explicitement prévu pour le mobile (`studio.mobile.js`, barre du bas `SIDEBAR.md`).

### D-019 — Traductions livrées dans le code, l'IA ne reçoit que des textes fixes
- **Statut** : Active · **Source** : 📄 `CV_STUDIO.md` § 16, `SECURITY.md` (v57, v59) ; ✅ `resources/cv-i18n/`.
- **Décision** : 24 langues livrées dans `resources/cv-i18n/` ; génération IA seulement en secours, mise en cache dans `storage/app/cv-i18n` ; code de langue validé par liste blanche ; aucun appel IA au rendu d'un CV.

### D-020 — Nom de la plateforme jamais écrit en dur
- **Statut** : Active · **Source** : ✅ `AppServiceProvider` (`APP_NAME` = `Setting::platformName()`) ; 📄 `DESIGN_SYSTEM.md`.
- **Décision** : le nom affiché vient du réglage `app_name` (administration › Paramètres), à défaut `config('portfoliohub.name')`.

### D-021 — Design system : Inter, une seule famille de couleurs, boutons `.phb`
- **Statut** : Active · **Source** : 📄 `DESIGN_SYSTEM.md`.
- **Décision** : police Inter auto-hébergée (anciens noms en alias) ; couleurs de la marque #667eea → #764ba2 + neutres ; rouge réservé aux erreurs et à « Supprimer » ; boutons communs `.phb` à généraliser page par page. Les modèles de CV / portfolio gardent leurs polices.

### D-022 — Photo de CV : `null` = inchangé, suppression explicite
- **Statut** : Active · **Source** : 📄 `MIGRATION_STATUS.md` (v51, v52), `SECURITY.md` (v58).
- **Décision** : à l'enregistrement, `photo_data = null` ou vide ne touche pas la photo ; seule `remove_photo: true` la retire (Laravel convertit `''` en `null`).

### D-023 — Lettres : téléchargement = impression du navigateur, dernière écriture gagnante
- **Statut** : Active (provisoire) · **Source** : 📄 `LETTRES.md` § 6 et § 9.
- **Décision** : pas de PDF produit par le serveur ; deux onglets sur la même lettre : la dernière écriture l'emporte. Améliorations listées comme « à faire ».

### D-024 — Lien public du CV généré par le serveur
- **Statut** : Active · **Source** : 📄 `CV_STUDIO.md` § 24.
- **Décision** : plus de champ « Slug » saisi par l'utilisateur ; le serveur génère le lien (`CvSlug`).

### D-025 — Import LinkedIn abandonné
- **Statut** : Abandonnée · **Source** : 📄 `MIGRATION_STATUS.md` (v58), `CV_STUDIO.md` § 14.

### D-026 — Géolocalisation des visiteurs désactivée par défaut
- **Statut** : Active · **Source** : ✅ `config/portfoliohub.php` (`PH_GEOIP=false`) ; 📄 `SECURITY.md` n° 11.
- **Pourquoi** : service tiers en HTTP non chiffré ; vie privée.

## Méthode de travail

### D-027 — Pas de PHPUnit : lanceurs de tests maison
- **Statut** : Active · **Source** : ✅ `tests/cv-studio/run.php` (commentaire d'en-tête), `composer.json` (aucune dépendance de test).
- **Décision** : tests PHP par `php tests/cv-studio/run.php [filtre]`, tests jsdom autonomes (`*.test.cjs`), scénarios Chrome sur un banc sans base (`e2e/browser/`).
- **À respecter** : ajouter les nouveaux tests dans ces lanceurs ; ne déclarer un test réussi qu'après l'avoir exécuté (voir `ETAT_ACTUEL.md`).

### D-028 — Aucune commande contre la base de production depuis la copie locale
- **Statut** : **Remplacée par D-030** (12/12/2026) — la procédure d'isolement ci-dessous reste la règle pour les **tests** · **Origine** : 12/12/2026, consigne du propriétaire (« ne lance aucune commande susceptible de modifier la base de données ou les fichiers de production »).
- **Constat** : ✅ le `.env` de cette copie locale pointe vers la **base de production** alwaysdata, avec `APP_ENV=production` et `PH_AUTO_HEAL=true`.
  Toute commande qui démarre Laravel ici (`php artisan …`, `php artisan serve`, `run.php`) peut donc se connecter à la production, et une requête web peut y lancer des migrations.
- **Décision** : en local, toujours remplacer la base par une base SQLite **en mémoire** et couper l'auto-réparation, par variables d'environnement (elles sont prioritaires sur le `.env`) :
  ```powershell
  $env:DB_CONNECTION='sqlite'; $env:DB_DATABASE=':memory:'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='1'; $env:DB_USERNAME='test'; $env:DB_PASSWORD='test'; $env:PH_AUTO_HEAL='false'; $env:CACHE_STORE='array'; $env:MAIL_MAILER='array'; $env:OPENROUTER_API_KEY='cle-factice-hors-ligne'
  ```
  Vérifié le 12/12/2026 : la configuration chargée affiche `default=sqlite`, `database=:memory:`, `auto_heal=false` ; démarrage en 5,6 s.
  Les variables `DB_HOST`/`DB_PORT` factices restent en filet de sécurité si un code vise explicitement la connexion `mariadb`.
  Variante écartée : une base MariaDB factice (`127.0.0.1:1`) isole aussi, mais chaque tentative de connexion refusée coûte environ 3 s sur ce poste,
  ce qui rend le démarrage (plus de 60 s) et les tests extrêmement lents.
- **Interdit sans accord explicite** : `php artisan migrate`, `ph:heal` (sans `--check`), `ph:keys --apply` / `--migrate`, `schedule:run`, `php artisan serve` avec le `.env` tel quel.

### D-029 — Organisation de la documentation permanente
- **Statut** : Active · **Origine** : 12/12/2026, organisation validée par le propriétaire.
- **Décision** : `docs/README.md` (sommaire), `ARCHITECTURE.md`, `DECISIONS.md` (ce registre), `ETAT_ACTUEL.md`, `JOURNAL.md` (suivi des évolutions) ; documents par module conservés ;
  `MIGRATION_STATUS.md` gelé comme archive (v45 → v58, plus l'état de décembre 2026). Règles de consultation et de mise à jour dans `CLAUDE.md`.

### D-030 — Base de production accessible depuis le poste local : lecture seule par défaut, écriture sur accord explicite
- **Statut** : **Remplacée par D-031** (12/12/2026) · **Origine** : 12/12/2026, autorisation du propriétaire : utiliser les coordonnées alwaysdata du `.env` pour se connecter depuis le poste local
  à la base en ligne, en vue de mises en production après corrections. Remplace D-028.
- **Constat** : ✅ connexion depuis le poste local vérifiée le 12/12/2026 (MariaDB 11.4, session passée en lecture seule et confirmée par le serveur ; détails d'accès dans la note privée `docs/prive/PRODUCTION.md`, non publiée).
- **Décision** :
  1. **Lecture** autorisée pour vérifier le schéma, les migrations, la configuration et l'état avant une mise en production. Lire **le minimum** de données personnelles
     (préférer les comptages, la structure, les réglages) ; ne jamais en recopier dans la documentation, les journaux ou les réponses.
  2. Toute connexion de contrôle se fait avec `PH_AUTO_HEAL=false` (sinon une requête web pourrait lancer des migrations) et, quand c'est possible,
     une session SQL en lecture seule (`SET SESSION TRANSACTION READ ONLY`, vérifier `@@SESSION.tx_read_only = 1`).
  3. **Écriture** (migration, `ph:heal` sans `--check`, `ph:keys --apply` / `--migrate`, modification ou suppression de données, `schedule:run`) :
     **uniquement après accord explicite du propriétaire pour cette opération précise**, en annonçant avant ce qui sera modifié et si c'est réversible.
  4. Les **tests** ne visent jamais la production : ils gardent la base SQLite en mémoire de D-028.
  5. `php artisan serve` avec le `.env` tel quel reste exclu : l'auto-réparation tournerait contre la production.

### D-031 — Base de production en lecture et en écriture depuis le poste local, écritures dans un plan validé
- **Statut** : Active · **Origine** : 12/12/2026, demande du propriétaire : l'accès doit fonctionner « en écriture comme en lecture, par exemple pour appliquer des migrations ;
  si ce n'est pas possible, on travaille en local et à la fin on déploie en ligne ». Remplace D-030.
- **Constat** : ✅ 12/12/2026, `SHOW GRANTS` (sans écriture) : le compte de l'application peut écrire et modifier le schéma de la base → l'écriture et les migrations
  depuis le poste local sont **possibles** ; la solution de repli n'est pas nécessaire pour l'instant.
- **Décision** :
  1. **Lecture** : libre pour l'analyse et la préparation, avec le minimum de données personnelles, jamais recopiées (documentation, journaux, réponses).
  2. **Écriture** (migrations, `ph:heal`, `ph:keys --apply` / `--migrate`, ajout ou modification de données) : autorisée **lorsque l'opération figure dans un plan validé
     par le propriétaire** (D-032, règle 5). Le plan nomme chaque opération en production, son effet et sa réversibilité.
  3. Avant d'écrire : contrôle en lecture (migrations en attente, `php artisan migrate --pretend` pour montrer le SQL), et **sauvegarde des tables touchées**
     quand l'opération modifie ou supprime des données existantes.
  4. Opérations **destructives ou irréversibles** (suppression, transformation de données existantes, `DROP`, `TRUNCATE`, changement de `APP_KEY`) :
     en plus du plan, **confirmation juste avant l'exécution**.
  5. Ordre de mise en production : une migration **additive** et idempotente (D-005) peut être appliquée avant le dépôt du code ; une migration dont l'ancien code
     ne supporterait pas le résultat se fait au moment du dépôt. Rappel : au dépôt, l'auto-réparation applique de toute façon les migrations en attente (D-006).
  6. Repli : si l'écriture devient impossible (droits retirés, réseau, accès distant fermé), on travaille en local (tests isolés D-028) et la base est mise à jour
     au déploiement par l'auto-réparation.
  7. Les **tests** ne visent jamais la production (isolement D-028). `php artisan serve` avec le `.env` tel quel reste exclu hors plan validé
     (l'auto-réparation écrirait sans contrôle).
  8. Toute écriture en production est consignée dans `JOURNAL.md` (commande, effet constaté, sauvegarde éventuelle).

### D-032 — Méthode de travail : 10 règles permanentes
- **Statut** : Active · **Origine** : 12/12/2026, règles fixées par le propriétaire pour toutes les futures sessions (« je ne veux pas avoir à te demander manuellement
  de maintenir la documentation à jour »). Texte de référence : `CLAUDE.md`, section « Méthode de travail ».
- **Décision** : (1) consulter la documentation pertinente avant chaque tâche ; (2) vérifier les fonctionnalités existantes avant de proposer une modification ;
  (3) discuter des besoins jusqu'à ce qu'ils soient clairement définis ; (4) préparer un plan avant toute modification importante du code ; (5) attendre la validation
  avant d'implémenter ; (6) après chaque modification réalisée et validée, mettre à jour automatiquement les documents concernés ; (7) enregistrer les nouvelles décisions
  techniques et fonctionnelles ; (8) ne pas enregistrer comme décision définitive une simple idée évoquée en discussion ; (9) exécuter les tests pertinents et présenter
  les résultats ; (10) terminer en indiquant les fichiers du projet et les documents modifiés.

### D-033 — Gestion de versions avec Git et publication sur GitHub
- **Statut** : Active · **Origine** : 12/12/2026, plan validé par le propriétaire (« ta recommandation ») : pouvoir revenir à une version précédente et présenter
  le projet sur son portfolio de façon professionnelle, sans avoir à maîtriser GitHub.
- **Décision** :
  1. **Dépôt GitHub public** `portfoliohub`, présenté par un `README.md` vitrine ; licence **« Tous droits réservés »** (`LICENSE`, `composer.json` : `proprietary`) :
     le code est consultable, pas réutilisable.
  2. **Jamais publiés** (`.gitignore`) : `.env` et tout secret, `vendor/`, `node_modules/`, journaux, ancien dossier `uploads/`, fichiers des utilisateurs de `public/uploads/`
     (seuls `.htaccess`, `demo/` et les images de connexion du site sont versionnés), notes privées `docs/prive/`. Avant chaque envoi : contrôle qu'aucun secret
     (comparaison avec les valeurs du `.env`, sans les afficher) ni donnée d'utilisateur n'est inclus.
  3. **Branches** : `main` = version stable. Chaque tâche validée se fait sur une branche `feat/…`, `fix/…`, `docs/…`, `test/…` ou `chore/…`, avec des messages
     de commit en français au format « type: description » (`feat:`, `fix:`, `docs:`, `test:`, `refactor:`, `chore:`), puis demande de fusion (pull request) et fusion
     dans `main` une fois les tests passés. La documentation mise à jour fait partie des mêmes commits que le code.
  4. **Automatique** : après chaque modification réalisée et validée, Claude crée les commits, envoie la branche, ouvre et fusionne la demande de fusion,
     sans qu'on le lui demande (extension de D-032, règle 6).
  5. **Vérification automatique** (GitHub Actions, `.github/workflows/tests.yml`) : tests PHP et JavaScript sous Linux à chaque envoi ; badge dans le `README.md`.
     On ne fusionne pas et on ne déploie pas une version dont la vérification est rouge, sauf accord explicite.
  6. **Versions** : étiquette `vMAJEUR.MINEUR.CORRECTIF` à chaque mise en production (`v1.0.0` = état initial publié) ; correctif → +0.0.1, fonctionnalité → +0.1.0.
  7. **Retour arrière** : `git revert` (conserve l'historique) ou redéploiement d'une étiquette précédente ; jamais de réécriture de l'historique publié (`push --force`)
     sans accord explicite.
  8. **Identité et accès** : commits signés du nom GitHub du propriétaire avec son adresse **masquée** GitHub (`…@users.noreply.github.com`) ;
     la connexion se fait par `gh auth login`, lancée par le propriétaire lui-même : Claude ne manipule jamais ses identifiants.
  9. Le dépôt n'est pas le paquet de déploiement (pas de `vendor/`) : voir `DEPLOIEMENT.md`.
  10. Versions : `v1.0.0` = état initial (commit `a5f2c9e`, 12/12/2026), point de départ demandé par le propriétaire ; les suivantes accompagnent chaque mise en production.
  11. **`main` protégée** (12/12/2026) : fusion uniquement par demande de fusion, vérifications « Tests PHP » et « Tests JavaScript (jsdom) » obligatoires, historique linéaire
      (fusion « squash »), ni réécriture ni suppression de `main`, branches supprimées après fusion. **Fusion automatique** activée par `publier.ps1` : GitHub fusionne
      dès que les tests sont verts — aucune surveillance en boucle. Protections GitHub actives : détection de secrets à l'envoi, alertes de dépendances.

### D-034 — Outils de développement automatisés et poste aligné sur GitHub
- **Statut** : Active · **Origine** : 12/12/2026, demande du propriétaire : environnement prêt, « tout en automatique », corrections qui consomment peu de tokens,
  et une documentation qui permet à n'importe quelle session Claude (même un autre compte) de reprendre le travail.
- **Décision** :
  1. Une commande par opération, au résumé court : `tools/dev/tests.ps1`, `verifier.ps1`, `publier.ps1`, `fusionner.ps1`, `version.ps1`, `npm run test:js` (`tools/dev/README.md`).
     Les instructions de `CLAUDE.md` passent par ces scripts plutôt que par des commandes longues.
  2. Le poste donne **les mêmes résultats que la vérification GitHub** : fins de ligne LF partout (`.gitattributes` `eol=lf`, `core.autocrlf=false`),
     `jsdom` figé en dépendance de développement (`package.json` / `package-lock.json`), même commande de tests JavaScript en local et sur GitHub (`npm ci` + `npm run test:js`),
     `gd` actif, certificats valides (`C:\php\cacert.pem`).
  3. `CLAUDE.md` est le point d'entrée de toute session : démarrage (documents à lire), méthode, cycle d'une correction, publication, retour arrière. Il reste court ;
     le détail vit dans `docs/`.
  4. Les tests lancés par Claude passent par `tests.ps1` (base isolée automatiquement) ; les sorties longues ne sont lues qu'en cas d'échec (`-Detail`).

### D-035 — Typographie sobre et couleur réservée aux boutons (éditeur de CV, Mes CV)
- **Statut** : Active · **Origine** : 12/12/2026, demande du propriétaire (textes « trop gros », titres « trop gras », fonds bleus « vilains »), lot A validé.
- **Décision** : graisses plafonnées à 650 (titres 650, titres de section et libellés 600) ; tailles du téléphone ramenées à des proportions normales (champs à 16 px pour éviter le zoom iOS) ;
  la couleur de la page sert aux **boutons et accents**, jamais aux grands fonds (bandeaux de cartes, panneaux). Détail : `DESIGN_SYSTEM.md` § « Graisses et tailles ».

### D-036 — Enregistrement automatique du CV ; contrôles d'abonnement au téléchargement
- **Statut** : Active (en place depuis le lot B, 12/12/2026 ; détail : `CV_STUDIO.md` § 18 bis) · **Origine** : 12/12/2026, demande du propriétaire : « à chaque fois que l'utilisateur tape les choses, ça s'enregistre en temps réel » ;
  plus de bouton Enregistrer ni de fenêtre après téléchargement ; « les vérifications d'abonnement et tout, qui étaient derrière le bouton enregistrer, tu les mets sur le bouton télécharger ».
- **Décision** : le CV s'enregistre automatiquement (rien n'est envoyé si rien n'a changé) ; l'enregistrement ne consomme plus de modification ; les contrôles d'abonnement et de limites
  sont faits au **téléchargement** ; des recommandations (éléments importants manquants) sont proposées au téléchargement, et l'utilisateur peut les ignorer.

### D-037 — Site local de test (vrai site, base MariaDB locale, comptes de test)
- **Statut** : Active · **Origine** : 12/12/2026, demande du propriétaire (« comment tu peux voir le site pour tester ? » → « installe-le ») ; export de la base de production fourni par lui.
- **Décision** :
  1. Le vrai site tourne sur le poste : `.\tools\dev\site-local.ps1` → `http://127.0.0.1:8000`, avec la MariaDB 11.5 de WAMP lancée **sur 127.0.0.1:3307 uniquement**,
     base `portfoliohub_local`, utilisateur dédié `ph_local` (mot de passe aléatoire dans `docs/prive/`, jamais publié).
  2. La configuration locale passe par des variables d'environnement (le `.env` de production n'est pas modifié) ; **le site refuse de démarrer** si la configuration chargée
     n'est pas exactement la base locale (`tools/dev/site-local-check.php`). E-mails écrits dans le journal (`MAIL_MAILER=log`), IA factice, clés de paiement neutralisées.
  3. Données : copie de la production importée par `.\tools\dev\site-local-import.ps1 -Fichier <export.sql>` (base locale uniquement ; l'export n'entre jamais dans le projet) ;
     comptes de test séparés `gratuit@`, `premium@`, `admin@portfoliohub.test` (`tools/dev/site-local-comptes.php`, mots de passe dans `docs/prive/COMPTES_TEST.md`) —
     on ne se connecte pas aux comptes des vrais utilisateurs.
  4. Chaque correction qui touche une page est **vérifiée de bout en bout** sur ce site local (en plus des tests automatiques) avant publication.
     Chaque import rejoue aussi les migrations non encore appliquées : c'est une répétition du déploiement.

---

## Questions à trancher

### D-038 — IA : mode « Gratuit » ou « Optimisé » sur la clé OpenRouter ; paramètres du site dans le .env
- **Statut** : Active · **Origine** : demande du propriétaire (13/12/2026) · **Source** : ✅ `App\Services\Ai\AiModels`, `AiTextService::complete(…, $service)`, `ApiKeyStore::setMode()`, `app/Legacy/admin_api.php`.
- **Décision** : à l'enregistrement d'une clé OpenRouter (Administration › API), on choisit son mode, modifiable ensuite :
  - **Gratuit** : le modèle gratuit (`openrouter/free`) pour tous les services ;
  - **Optimisé** : pour chaque service (import du CV, rédaction du CV, lettre, offres d'emploi, traduction de l'interface), le modèle payant le moins cher parmi des candidats choisis pour ce travail. Les prix sont lus en direct sur OpenRouter. Si ce modèle ne répond pas, le suivant est essayé, puis le modèle gratuit. L'administrateur peut imposer un modèle pour un service (`site_config`).
- **Paramètres du site** : Google, Facebook, SMTP, webhook Moneroo et le reste restent dans le `.env`. La page API ne gère que OpenRouter, SerpApi et les moyens de paiement.
- **À respecter** : tout nouvel appel à l'IA passe par `AiTextService::complete()` avec le nom de son service (ou par `AiModels::forService()`), jamais avec un modèle écrit en dur.
### D-039 — Thème des panneaux : Système par défaut, Clair ou Sombre ; menu admin aligné sur le menu utilisateur
- **Statut** : Active · **Origine** : demande du propriétaire (13/12/2026) · **Source** : ✅ `App\Support\Ui\Theme`, `public/css/ph-theme.css`, `admin_layout.php` (`adminSidebar`).
- **Décision** : les panneaux utilisateur et administration suivent par défaut le réglage clair ou sombre de l'appareil (« Système »). Chaque page Paramètres propose Système / Clair / Sombre. Le choix est gardé dans le cookie `ph_theme`, vaut pour les deux panneaux et s'applique sans rechargement.
- **Sombre** : noir pur, sans aucun dégradé (fond `#000`, cartes `#0a0a0a` délimitées par une bordure, texte `#f4f4f5`). Survols et éléments actifs : léger voile (gris, bleu, vert ou rouge), jamais de fond blanc. Les aperçus de CV, de lettre et de portfolio restent blancs, comme le document final. Les pages publiques et les modèles ne sont pas concernés.
- **Menu de l'administration** : mêmes couleurs, police et tailles que le menu utilisateur (variables `--phs-*`), une seule copie (`adminSidebar`) pour toutes les pages, Tableau de bord compris.
- **À respecter** : une nouvelle page de panneau charge le thème (menu commun ou `Theme::head()`) ; un fond ou un texte en couleur fixe doit avoir son équivalent sombre dans `ph-theme.css`.
### D-040 — Utiliser le site sans compte (compte visiteur temporaire)
- **Statut** : Active · **Origine** : demande du propriétaire (13/12/2026) : « on n'a plus forcément besoin d'être authentifié d'abord… en voulant enregistrer, à ce moment-là on lui demande de s'authentifier » · **Source** : ✅ `App\Support\Visiteur`, middlewares `StartVisitor` (alias `visiteur`), `VisitorLimits` (`visiteur.limites`), `RedirectIfRealUser` (remplace `guest`), `public/js/ph-guest.js`, migration `2026_12_13_000006_users_visiteur`.
- **Décision** : sans compte, les pages CV, portfolio, lettres et offres s'ouvrent. Au premier passage, un **compte visiteur** est créé et ouvert en silence (`users.is_guest = 1`, adresse fictive `…@visiteur.invalid`, pas de mot de passe, « se souvenir de moi »). Les éditeurs enregistrent comme d'habitude : rien n'est perdu en quittant la page.
- **Compte demandé** pour tout ce qui sort de `Visiteur::ALLOWED` : télécharger, imprimer, partager, collaborateurs, IA (import, suggestions, traduction, rédaction), offres sauvegardées, paiement, paramètres, tableau de bord, statistiques, support. Réponse : API → 401 `need_account` (fenêtre « Créez votre compte ») ; page → inscription, avec retour à la page ensuite.
- **Rattachement** : inscription depuis un compte visiteur → le compte visiteur **devient** le vrai compte (même identifiant, tout reste en place) ; connexion (formulaire, Google, Facebook) → CV, portfolios, lettres et offres sauvegardées passent sur le compte, puis le compte visiteur est supprimé.
- **Protection** : jamais pour un robot, un aperçu de lien ou un outil en ligne de commande ; au plus 20 comptes visiteurs par heure et par adresse IP. Comptes visiteurs exclus de l'administration (liste, compteurs, diffusion) et des relances.
- **Ménage** : un compte visiteur inactif depuis 30 jours est supprimé avec son contenu en base (`Visiteur::purge`, par petits lots, au fil des visites). Les fichiers téléversés restent sur le disque (`public/uploads` n'est jamais vidé automatiquement).
- **À respecter** : une nouvelle route de l'espace utilisateur est réservée aux comptes par défaut ; pour l'ouvrir aux visiteurs, l'ajouter à `Visiteur::ALLOWED` (et, pour une page, à `OPEN` dans `ph-guest.js`).
### D-041 — Détecteur d'opportunités (lot 1 : socle)
- **Statut** : Active · **Origine** : demande du propriétaire (19/12/2026), spécification « Détecteur d'opportunités » (73 pages) et récapitulatif du 14/12/2026 · **Source** : ✅ `app/Services/Opportunites/`, `app/Jobs/Opportunites/`, `config/opportunites.php`, migrations `2026_12_15_*`.
- **Décision** : une recherche d'un compte inscrit répond avec la base, puis déclenche une **chasse** traitée en file d'attente. Jamais d'appel externe dans une requête web, ni de chasse programmée sans action d'un utilisateur (R1). Réseaux sociaux : uniquement par l'index de Google, jamais de connexion à Facebook, LinkedIn ou autre (R5).
- **Budget** : 6 requêtes payantes par chasse (+3 par palier suivant), plafond du jour par clé, quota du mois, plafond global et par utilisateur ; solde SerpApi relu au plus une fois par heure, depuis la file seulement. Réponses gardées 24 h en base (`cache_requetes`) : une même formule n'est payée qu'une fois.
- **Réutilisation** : même recherche = une seule chasse ; réutilisée 12 h si elle a trouvé des offres, relancée sinon.
- **Plusieurs serveurs** : aucun état local. File `database` (queue `opportunites`, choisie explicitement : la production est en `QUEUE_CONNECTION=sync`), verrous dans la table `opportunites_verrous` (plutôt que `Cache::lock`, le cache de production étant en fichiers), réservations du budget par des `UPDATE` atomiques, identifiants ULID exposés au navigateur.
- **Historique** : les recherches des comptes inscrits sont gardées (`recherches_historique`, 200 par compte, fusion à 30 min) pour les puces « Vos recherches », le palier de « Chercher plus loin » et les recommandations « Pour vous ». Jamais pour un compte visiteur. L'utilisateur peut l'effacer.
- **Écarts assumés par rapport à la spécification** : compteur par clé dans une table `api_usage_cles_jour` (la clé primaire d'`api_usage_daily` reste intacte) ; import RSS `ph:cron-job-import` gardé jusqu'au lot 2 (gratuit) ; l'ancien `JobSearchEngine` reste pour la recherche dans la base jusqu'au dernier lot.
- **À respecter** : aucun nom de fournisseur, de formule ni de clé ne part vers le navigateur (§ 13.0) ; une clé API n'est jamais réaffichée dans l'administration.
### D-042 — Détecteur d'opportunités (lot 2 : sites d'emploi, sources découvertes)
- **Statut** : Active · **Origine** : « Oui, lance le lot 2 » (19/12/2026), spécification § 7.5, § 7.6, § 7.9, § 11, § 14.2 · **Source** : ✅ `app/Services/Opportunites/{Sources,Chercheurs/SitesWeb}/`, `Noyau/LecteurWeb.php`, `app/Jobs/Opportunites/{TacheLectures,TacheVerificationSources}.php`, migration `2026_12_19_000001`.
- **Décision** : chaque chasse lit d'abord gratuitement les sites d'emploi du pays (pages de liste, ATS, ReliefWeb), dans la file seulement. Les sources du détecteur vivent dans `sources` (répertoire de travail) et `sources_observees` (vues dans des réponses déjà payées) ; `job_sites` n'est plus écrite par le détecteur (recopiée une fois).
- **Lecture des pages** : `LecteurWeb` seul (anti-SSRF, robots.txt, 2 Mo, 3 redirections, délai par site). Un site qui refuse notre robot (401/403/429) n'est jamais contourné (pas de faux navigateur) : il n'est plus lu directement, Google seul l'atteint.
- **Promotion** : groupes et chaînes promus dès qu'ils sont vus avec un signal ; sites web vérifiés gratuitement (10 par chasse) ; une offre valide inscrit la source ; active à 3 offres valides (2 pour Telegram) et 60 % de validité ; arnaque → rejet 90 jours.
- **Écarts assumés** : ReliefWeb n'est lu que si `opportunites.reliefweb_appname` est réglé (ReliefWeb exige un nom d'application approuvé) ; l'import RSS `ph:cron-job-import` est gardé (les flux n'ont pas de pays, ils ne peuvent pas devenir des sources pays × service) jusqu'aux écrans d'administration ; budget payant épuisé : la chasse continue ses lectures gratuites.
### D-043 — Détecteur d'opportunités (lot 3 : Facebook, LinkedIn, IA des publications, anti-arnaque complet)
- **Statut** : Active · **Origine** : « Lance le lot 3 » (19/12/2026), spécification § 7.1, § 7.2, § 10 · **Source** : ✅ `Chercheurs/FacebookChercheur.php`, `Apprentissage/Declencheurs.php`, `Pipeline/ExtracteurIA.php`, `Pipeline/AntiArnaque.php`, migration `2026_12_19_000002`.
- **Décision** : les groupes Facebook qui donnent des offres sont mémorisés par pays × service (actifs après 2 offres valides, pause après 4 passages vides) et revisités en priorité par F3 (3 groupes par requête). Les mots déclencheurs de `{declencheurs_or}` sont appris par pays × service. Toujours par l'index de Google seulement, jamais de connexion (R5).
- **IA** : uniquement pour les publications de réseaux sans poste ni employeur, par lots de 10, dans la file, dans la limite `ia_par_chasse` ; la réponse est validée champ par champ et rien n'est inventé.
- **Anti-arnaque** : signaux de la spécification au complet (argent, pyramide, Mobile Money, salaire trop beau sans qualification, majuscules et émojis, WhatsApp étranger seul, source peu fiable, employeur retrouvé ailleurs) ; seuils et mots dans `config/opportunites.php`.
- **Écarts assumés** : le bonus LinkedIn « niveau d'expérience du profil » attend le profil de recherche (lot 5) ; les entreprises LinkedIn sont gardées comme sources observées (canal linkedin) en attendant la recherche de leur site par la découverte Google.
### D-044 — Détecteur d'opportunités (lot 4 : Telegram, autres réseaux, éclaireur)
- **Statut** : Active · **Origine** : « Lance le lot 4 » (19/12/2026), spécification § 7.3, § 7.4, § 8.2, § 7.9.8 · **Source** : ✅ `Chercheurs/Telegram/LectureTelegram.php`, `Eclaireur/Eclaireur.php`, `Jobs/TacheEclaireur.php`, `Chercheurs/ReseauSecondaire.php`.
- **Décision** : les chaînes Telegram publiques sont lues gratuitement par leur page `t.me/s/<nom>` à chaque chasse (robots.txt respecté, aucune connexion, R5). X, Instagram et TikTok restent en exploration et s'arrêtent 30 jours dans un pays où ils ne donnent rien après 10 requêtes.
- **Éclaireur** : seulement dans une chasse (R1), en tâche séparée, sur le budget d'IA de la chasse ; si le pays × service a moins de 10 sources actives (une fois par semaine au plus) ou tous les 30 jours. Ses propositions n'ont aucun privilège : observées, puis relues gratuitement (sites, chaînes) ou confirmées par un vrai résultat Google (groupes, pages, comptes).
- **Écart assumé** : pas de requête Google payante pour vérifier les groupes et pages proposés (§ 8.2 étape 2) : ils attendent d'apparaître dans les résultats des chasses, sans coût.
### D-045 — Détecteur d'opportunités (lot 5 : profil de recherche, classement personnel)
- **Statut** : Active · **Origine** : « Lance le lot 5 » (19/12/2026), spécification § 9.4, § 9 bis, § 9 ter, § 10 quater, § 11 · **Source** : ✅ `Apprentissage/ProfilRecherche.php`, `Classement/ClassementPersonnel.php`, migration `2026_12_19_000003_opportunites_profil.php`.
- **Décision** : chaque utilisateur inscrit a un profil pondéré (métiers, compétences, villes, services, canaux, entreprises, sources) qui part de ses CV et apprend de ses recherches et de ses actions ; il le voit, le corrige et peut le vider dans « Ce que je cherche ». Les comptes visiteurs n'ont pas de profil.
- **Classement** : « Pour vous » est trié pour la personne sans aucun appel externe (poids `classement_poids` de `config/opportunites.php`), avec diversité de la première page et raisons en phrases fixes (aucune IA) ; les composantes du score des 30 premières offres sont gardées 90 jours dans `impressions` pour régler les poids sur les clics réels.
- **Interdits respectés** : pas de fausse urgence (moins de 2 jours avant la date limite ne donne pas la meilleure note d'échéance) ; une suggestion à la fois, masquable définitivement.
- **Écart assumé** : référentiel des intitulés et tendances (§ 10 ter) reportés ; en attendant, la composante tendance vaut 0 et le service remplace la famille dans l'affinité. La recherche tapée n'est pas encore reclassée pour la personne.

### D-046 — Détecteur d'opportunités (lot 6 : mise en relation et administration)
- **Statut** : Active · **Origine** : « Lance le lot 6 » (19/12/2026), spécification § 12, § 14.1 · **Source** : ✅ `Relation/`, `WhatsApp/`, `Administration/Detecteur.php`, `DepotOffreController.php`, `WhatsAppController.php`, migration `2026_12_19_000004_opportunites_relation.php`.
- **Alertes** : note recalculée avec le profil ≥ 65 et métier du profil dans le titre ; une alerte par utilisateur et par offre ; un message groupé toutes les 6 h au plus ; plateforme par défaut, e-mail au choix de l'utilisateur ; aucune API de recherche appelée.
- **Recruteurs** : dépôt sans compte, protégé (CSRF, champ piège, 5 par IP et par jour), soumis au pipeline et à l'anti-arnaque ; lien privé haché valable 30 jours ; fiches anonymes ; contacts échangés seulement après acceptation du candidat ; un candidat peut se rendre invisible.
- **WhatsApp** : le numéro de l'administrateur ne fait que recevoir (R9) : aucune réponse, aucun envoi ; expéditeurs autorisés stockés hachés ; signatures vérifiées (pont : HMAC + 127.0.0.1 ; Cloud : `X-Hub-Signature-256`) ; secrets chiffrés et jamais réaffichés.
- **Écarts assumés** : pont Node par code QR (Baileys, non officiel, contraire aux conditions de WhatsApp) non livré ; lecture des images et PDF reportée ; `JobSearchEngine` conservé (recherche locale) ; seuls les onglets Tableau de bord, À vérifier et WhatsApp de l'administration sont faits.

### D-047 — Corrections restantes du détecteur, menu « Mes outils », droits des plans
- **Statut** : Active · **Origine** : demandes du 19/12/2026 (« corriger ce qui restait », barre du haut, plans d'abonnement) · **Source** : ✅ `Billing/PlanDroits.php`, `Middleware/PlanDroit.php`, `Administration/Sections.php`, `Classement/{Intitules,Tendances}.php`, `WhatsApp/Medias.php`, `whatsapp-pont/`, migrations `2026_12_19_000005`, `2026_12_19_000006`.
- **Actualité** : une offre n'est montrée que si sa date limite n'est pas passée, ou, sans date limite, si elle a moins de `duree_vie_offre_jours` jours (60 par défaut, minimum 7) ; les anciennes passent à « expirée », rien n'est supprimé.
- **WhatsApp** : médias acceptés seulement des expéditeurs autorisés, type lu dans les octets, 10 Mo ; pont QR livré mais **à n'utiliser qu'avec un numéro dédié** (bibliothèque non officielle) ; il ne fait que recevoir (R9).
- **Intitulés** : référentiel semé, enrichi par apprentissage ; un métier nouveau ne devient actif qu'après validation de l'administrateur.
- **Menu** : sur ordinateur, la barre latérale garde l'espace de travail et Paramètres ; le reste est dans « Mes outils » (barre du haut) ; téléphone inchangé.
- **Plans** : droits par plan (null = illimité) : `ia_active`, `lettres_max`, `lettres_ia_mois`, `traductions_mois`, `prix_traduction`, `offres_temps_reel`, `offres_alertes` ; vérifiés côté serveur (`plan.droit`, avant la limite de débit), l'interface masque seulement ; une action mensuelle n'est comptée que si elle réussit ; plan échu = plan gratuit. À la migration, seuls les plans gratuits perdent la recherche en direct et les alertes ; tout le reste garde le comportement d'avant.

### D-048 — Recherche par pays et par ville, pages épurées, portfolios comme les CV
- **Statut** : Active · **Origine** : demande du 19/12/2026 (« hors du Bénin, plus rien ne marche ») · **Source** : ✅ `Sources/PagesListe.php`, `Noyau/Villes.php`, `Jobs/Opportunites/TacheDecouverteListes.php`, `JobSearchController.php`, `user_offres_emploi.php`, `admin_offres_emploi.php`, `admin_support.php`, `portfolio-editor.php`.
- **Tout pays** : chaque chasse découvre gratuitement la page de liste des sites connus du pays (robots.txt respecté, un site qui refuse n'est jamais forcé) ; les sites trouvés sont lus directement aux chasses suivantes, sans Google.
- **Ville ⇔ pays** : une ville reconnue appartient à un seul pays ; une offre est rangée dans le pays de sa ville ; une recherche « pays + ville d'un autre pays » ne mélange jamais : elle le dit et propose le bon pays. Les pays sont toujours affichés en nom complet.
- **Base vide** : une recherche sans résultat en base lance une chasse tout de suite (sauf visiteur et plan sans recherche en direct).
- **Couleurs** : la page des offres n'utilise qu'un accent (bleu) ; l'en-tête (catégories + formulaire) reste visible au défilement.
- **Administration** : offres affichées comme côté utilisateur, sans notion de « source » ; support administrateur avec les mêmes options que l'utilisateur (fichiers, photos, emoji, pouce levé). Les gratuités du premier CV / portfolio se règlent dans Abonnements.
- **Portfolios** : comme les CV, la liste d'abord puis le formulaire (`?nouveau=1` ou modification).

### D-049 — CV : tailles de l'en-tête réglables à part
- **Statut** : Active · **Origine** : demande du 19/12/2026 (retours d'utilisateurs : « agrandir… comme la taille des titres ») · **Source** : ✅ `CvDesign.php`, `config/cv_studio.php › header_sizes`, `config/cv_studio_templates.php › header`, `studio.toolbar.js`, `studio.form.js`.
- **Règle** : nom et prénom, titre du poste et coordonnées ont chacun leur taille (coefficient continu, 1 = taille du modèle ; bornes dans `header_sizes`), indépendante de la taille générale du texte. Un nouveau modèle de CV doit déclarer ses trois sélecteurs (`header`), sinon le test « chaque modèle désigne son nom… » échoue.
- **Enregistrement** : tout réglage de design compte comme une modification ; il est enregistré automatiquement comme une saisie du formulaire.

### D-050 — Recherche relancée à chaque demande, IA sans raisonnement, feuilles séparées, paiement sans passerelle
- **Statut** : Active · **Origine** : demande du 19/12/2026 (« rechercher, c'est tout la même chose », « La suggestion IA n'a pas abouti », saut de page « comme cv.fr », récapitulatif de paiement) · **Source** : ✅ `Lancement::palierSuivant`, `user_offres_emploi.php`, `AiTextService.php`, `preview-bridge.js`, `paiement.php`.
- **Recherche** : chaque recherche demandée (bouton, Entrée, recherche récente, suggestion, pays choisi avec un métier) relance la plateforme. Si la même recherche vient d'être faite (chasse finie depuis moins de `cache_heures`), elle repart **au palier suivant** (synonymes, pays entier, autres réseaux) jusqu'à `paliers_max` ; une chasse identique en cours est suivie, jamais doublée. La même demande envoyée deux fois en moins de 20 s ne part qu'une fois ; un refus du serveur (trop de demandes) est annoncé. Titres sans poste rejetés (« null », « Postulez ici + lien », rubriques de CVthèque).
- **IA** : chaque appel demande une réponse **sans raisonnement** (le routeur gratuit choisissait des modèles qui réfléchissaient et rendaient une réponse vide) ; une réponse vide coupée est retentée une fois avec un raisonnement léger. Le détecteur a ses propres services (`opp_extract`, `opp_scout`, `ocr`) : le moins cher adapté en mode Optimisé.
- **Saut de page** : dans l'aperçu, la page s'arrête et la suite commence sur une nouvelle feuille, séparées par un espace de la couleur du fond (comme cv.fr) ; chaque feuille est pleine ; 10 mm de marge en haut de la page qui suit un saut, à l'aperçu comme à l'impression.
- **Paiement** : aucune mention de la passerelle (nom, mode Live / Sandbox) côté utilisateur ; récapitulatif sobre (D-035).

### D-051 — « Mes portfolios » comme « Mes CV » ; éditeurs sans « Mes outils » ; recherches récentes complètes
- **Statut** : Active · **Origine** : demande du 19/12/2026 (« Quand on met en grille… applique ça pour les portfolios », « en haut… tu n'as pas besoin de mettre Mes outils et Aide », « tu enregistres… le poste, le pays ») · **Source** : ✅ `partials/portfolio-list.php`, `portfolio-list.js`, `PortfolioService::rename|delete`, `sidebar.php`, `studio.secopts.js`, `Historique.php`, `user_offres_emploi.php`.
- **Portfolios** : la liste reprend le composant de « Mes CV » (classes `cvl-*`, `cv-list.css`) : Cartes / Grille / Liste et menu ⋮ (Modifier, Voir, Partager, Renommer, Statistiques, Supprimer). Supprimer suit les règles de la page Statistiques. L'import du formulaire est une carte avec un bouton qui ouvre une fenêtre, comme pour le CV.
- **Éditeurs** : la barre du haut des éditeurs de CV et de portfolio n'a ni « Mes outils » ni « Aide ».
- **En-tête du CV** : les tailles de D-049 se règlent aussi dans le menu ⋮ de « Informations personnelles ».
- **Recherches récentes** : une recherche est la combinaison métier + ville + pays + type ; elle est gardée même sans métier (pays choisi) et affichée en entier ; un clic remet tous les critères.

### D-052 — Formulaire du portfolio comme le CV ; offres : admin, mention légale, recherches enregistrées

- **Date** : 20/12/2026. **Statut** : Active.
- **Décision** : l'éditeur du portfolio reprend la disposition du CV : sans barre latérale sur ordinateur, flèche « Portfolios » en haut, menu ⋮ par section (renommer, monter, descendre, ordre d'origine), sections repliables, et aperçu en direct du vrai modèle à droite (≥ 1100 px), rendu par la route existante `/template/{modèle}/live` (envoi espacé de 1,5 s, seulement si la saisie change). Les anciens contrôles restent dans la page, masqués : le format enregistré ne change pas.
- **Offres** : dans l'admin, actions en haut de la fenêtre de détail et sous chaque annonce. Les CGU (article 6) et la politique de confidentialité disent clairement que les offres sont recherchées sur Internet à partir de sources publiques, sans garantie, retirées sur demande ; mention sur la page des offres.
- **Recherches** : « Vos recherches » ne reçoit que les recherches lancées par la personne (paramètre `h=1`).
- **Pourquoi** : demande de l'utilisateur (même manière de travailler pour le CV et le portfolio ; éviter les problèmes juridiques ; historique propre).

### D-053 — Éditeur du portfolio : défilement et modèles comme le CV ; vidéos par lien seulement

- **Date** : 20/12/2026. **Statut** : Active.
- **Décision** : sur ordinateur (≥ 1100 px), la page de l'éditeur ne défile pas : seul le formulaire défile, l'aperçu reste fixe. Les modèles se choisissent dans une barre « Modèles » sous l'aperçu (vignettes des `.template-item` du formulaire). Aucun bouton en bas du formulaire : « Prévisualiser » et « Enregistrer » sont en haut. Le formulaire n'envoie plus de fichiers vidéo : réalisations et témoignages prennent un lien. Les vidéos envoyées autrefois sont conservées (affichées, retirables), rien n'est supprimé.
- **Pourquoi** : demande de l'utilisateur (même manière de travailler que le CV ; vidéos lourdes à stocker).

### D-054 — Formulaires, pages sobres et support sans attente

- **Date** : 20/12/2026. **Statut** : Active.
- **Décision** : dans le formulaire du portfolio, le titre de chaque section reste collé en haut jusqu'à la fin de la section (comme le CV) ; l'éditeur du portfolio a « ← Portfolio » et le nom au centre comme le CV. Les pages d'administration des modèles et « Réseau social » suivent une palette sobre : une seule couleur d'accent (#173dff), étiquettes neutres, pas de dégradés ni d'émojis décoratifs, actions discrètes ; la page sociale est une galerie de cartes (vignette, auteur, compteurs). Les courriels du support sont envoyés après la réponse HTTP (`Illuminate\Support\defer`).
- **Pourquoi** : demande de l'utilisateur (même manière de travailler que le CV, aspect professionnel plutôt que « généré », envoi instantané dans le chat).

### D-055 — En-tête du CV dans le formulaire, barre du portfolio, réseau social et notifications

- **Date** : 21/12/2026. **Statut** : Active.
- **Décision** : les réglages de l'en-tête du CV (taille du nom, du titre et des coordonnées, gras, italique) sont visibles dans le formulaire, sous « Informations personnelles », en plus du panneau « Police » et du menu ⋮ ; gras et italique sont des clés `bold_*` / `italic_*` du réglage, vraies ou absentes. L'éditeur du portfolio n'a plus de « Prévisualiser » (aperçu en direct) et reçoit Annuler / Rétablir et un bouton de langue qui, pour l'instant, liste les langues sans traduire. La page sociale garde la photo du portfolio (ou celle du compte), une ligne de compétences et une recherche collée en haut. Les pages de notifications et les icônes de statistiques de l'administration suivent la palette sobre de D-054 (une seule couleur). L'aperçu du portfolio se met à jour en double tampon, comme celui du CV : aucun rechargement visible. Un clic sur un saut de page de l'aperçu du CV amène sa ligne dans le formulaire.
- **Pourquoi** : demande de l'utilisateur (réglages introuvables, même barre que le CV, aspect professionnel).

### D-056 — Sauts de page visibles quand la rubrique est repliée

- **Date** : 21/12/2026. **Statut** : Active.
- **Décision** : une rubrique à entrées repliée montre sous son titre ses lignes « Saut de page » (mêmes flèches et même « Supprimer »), avec l'entrée devant laquelle se trouve chaque saut ; ouverte, les lignes restent dans la liste.
- **Pourquoi** : demande de l'utilisateur (ne plus devoir déplier les champs pour voir un saut de page).

### D-057 — Page d'accueil : démonstrations animées

- **Date** : 21/12/2026. **Statut** : Active.
- **Décision** : la page d'accueil commence par quatre démonstrations jouées comme une vidéo, sans fichier vidéo : recherche d'offres réelles (Bénin d'abord, un pays et un métier par recherche, fenêtre de détail), puis les répliques des éditeurs du CV, du portfolio et de la lettre, remplies avec des données fictives, avec les vrais modèles en aperçu. Chaque partie a un titre vendeur et un bouton d'action vers l'outil (sans compte : compte visiteur, D-040). Les répliques ne sont pas cliquables. L'ancien en-tête, les vitrines de modèles, le carrousel des offres et les portfolios publiés sont retirés ; les tarifs et la suite de la page restent. Données : `App\Services\Accueil\Demonstrations` ; vues `resources/views/accueil/demos/` ; style et lecture dans `public/css|js/accueil-demos.*`.
- **Pourquoi** : demande de l'utilisateur (montrer le produit en action pour convertir le maximum de visiteurs).

### D-058 — Démonstrations de l'accueil : les vrais écrans

- **Date** : 21/12/2026. **Statut** : Active (précise la forme de D-057).
- **Décision** : chaque démonstration de la page d'accueil est le vrai écran de l'outil, pas une réplique. Une page isolée par écran (`/accueil/demo/{offres,cv,portfolio,lettre}`, sans index, mise en cache 10 min) reprend le balisage relevé sur l'écran réel (nettoyé : ni script, ni action, ni lien, ni donnée de compte), les mêmes feuilles de style, les styles en ligne extraits à la volée des vraies vues (sauf les blocs calculés en PHP) et ceux que leurs scripts injectent. Les aperçus sont les vrais rendus : studio du CV (`CvRender`, données fictives, réglages de l'en-tête, police et couleurs par `CvDesign::css`), lettre (`LetterTemplates::render`), portfolio (aperçus publics des modèles). Le script `accueil-ecran.js` joue la démonstration dans ce vrai DOM (curseur, frappe, vrais panneaux Modèles, Police, Couleurs, vraies mises en page de téléphone), en pause hors écran. L'accueil montre chaque écran dans une iframe non cliquable : rendu à 1440 × 800 puis réduit sur ordinateur, largeur réelle sur téléphone.
- **Aussi** : sur l'accueil, la partie Tarifs (titre gardé, explication « Comment ça fonctionne » retirée) est suivie directement des témoignages ; liens du menu et du pied de page « Offres d'emploi » et « CV et portfolio ». Correction trouvée en relevant l'écran : dans l'éditeur de lettre, `letter-toolbar.js` était chargé avant `letter-editor.js`, les panneaux Police, Espacement, Mise en page et Couleurs ne s'ouvraient pas.
- **Pourquoi** : demande de l'utilisateur (« à l'image des formulaires », chaque option comme dans l'outil) ; une réplique dérive à chaque changement de l'outil, le vrai écran suit seul ses styles.

### D-059 — Paiements Moneroo exacts, vérifiés et repris

- **Date** : 20/12/2026. **Statut** : Active.
- **Décision** : un paiement n'est jamais cru sur parole. À chaque étape (retour du client, suivi du navigateur, webhook signé, relance planifiée toutes les 5 minutes), le serveur lit le paiement chez Moneroo (`GET /payments/{id}/verify`) et enregistre ce que Moneroo a réellement encaissé : montant débité frais compris, frais, montant reçu, devise, moyen réel (MTN, Moov, carte…), numéro masqué, passerelle, statuts et dates. Ces détails sont écrits avant l'activation du service, dans la même transaction que le statut. L'activation exige un montant et une devise identiques au prix enregistré, un environnement cohérent, le même compte et le même objet ; sinon le paiement est refusé avec motif et alerte. Effets appliqués une seule fois ; un paiement réussi n'est jamais rétrogradé. Aucune donnée en clair (téléphone, IP, e-mail) dans les métadonnées gardées.
- **Parcours** : un seul module (`ph-paiement.js`) pour l'abonnement, le CV et le portfolio. Fermer la fenêtre Moneroo n'est pas un échec : « Reprendre » rouvre le même lien (aucun second paiement, reprise aussi côté serveur pendant 30 min), verrou contre les doubles lancements. Moneroo revient sur une page de fin du site, qui prévient la page de départ (même origine seulement) ou y renvoie ; après confirmation, retour à la page où le paiement a été lancé (adresse interne validée par le serveur).
- **Affichage** : historiques utilisateur et administrateur avec montant payé, frais, prix enregistré, moyen réel, étape (Initié, En cours, Réussi, Échoué, Annulé) ; administration en direct par empreinte (`/api/admin/paiements/version`). Les paiements anciens non vérifiés sont signalés comme tels.
- **Données existantes** : migration qui ajoute des colonnes seulement ; `ph:paiements-rattrapage` est en lecture seule par défaut, `--apply` remplit seulement les colonnes vides et ne modifie jamais statut, montant ni métadonnées ; en production, seulement dans un plan validé.
- **Pourquoi** : demande de l'utilisateur (montant réel et moyen réel visibles, sécurité maximale, le client peut changer le montant chez la passerelle : toujours interroger la passerelle et enregistrer le montant avant d'activer).

### D-060 — Paiements transparents, retraits réels, actions uniques, champs qui s'agrandissent

- **Date** : 20/12/2026. **Statut** : Active. Complète D-059 (et remplace sa règle « numéro masqué, jamais en clair » à la demande de l'utilisateur : « Il ne faut pas masquer, affiche tout »).
- **Paiements** : le numéro complet qui a payé (`payeur_numero`, format « +229 97123480 », comme le tableau de bord Moneroo) est enregistré et affiché dans l'historique de l'utilisateur (ses propres paiements) et dans l'administration ; carte : aucun numéro. Le statut du site et le statut brut de Moneroo sont montrés tous les deux. Les anciens paiements se complètent par `ph:paiements-rattrapage --numeros` (lecture seule par défaut, `--apply` n'écrit que `payeur_numero` vide).
- **Détail d'une transaction** : clic (ou Entrée) sur la ligne → volet latéral identique au détail d'une offre d'emploi (barre de titre sombre, faits en grille, couleurs sobres), commun à l'utilisateur, à l'historique et aux retraits de l'administration (`public/js/ph-tx-volet.js`, contenu préparé par `PaiementAffichage::volet()`, écrit en texte seulement). L'administration voit en plus le client (nom, e-mail, IP).
- **Soldes** : un seul calcul (`App\Support\Paiement\Soldes`) pour le tableau de bord, la page Retraits et le contrôle avant un retrait : par environnement Moneroo (sandbox / live), payé par les clients (frais compris, vérifié), frais, reçu (achats), retirable = reçu − retraits réussis − retraits en cours. Moneroo n'a pas d'API de solde : c'est un solde calculé, à comparer au tableau de bord Moneroo. « Encaissé » de l'historique ne compte que les paiements réussis.
- **Retraits** : conformes à la documentation Moneroo (`POST /v1/payouts/initialize`, réussite pour tout code 2xx — l'ancien code n'acceptait que 201 ; `GET /v1/payouts/{id}/verify` — l'ancien code appelait une adresse sans `/verify`) ; adresse prise dans la configuration ; numéro en chiffres avec contrôle de l'indicatif du pays de la méthode ; montant entier ; verrou de 30 s contre le double envoi ; suivi automatique des retraits en attente (20 s) et webhook `payout.*` signé qui relit le retrait chez Moneroo ; seul Moneroo rend un retrait réussi ou échoué, jamais modifié ensuite.
- **Erreurs techniques** : l'administration voit le détail (code HTTP et son sens, message et champs en cause renvoyés par Moneroo, erreur réseau, classe, fichier et ligne d'une exception), gardé sur le retrait (`erreur_technique`) et affiché assez longtemps pour être lu. Jamais de clé dans ces messages (nettoyage `Bearer`, `sk_`, `pvk_`).
- **Actions uniques** : un bouton qui lance une écriture (POST, PUT, PATCH, DELETE par `fetch` ou XHR) reste verrouillé jusqu'à la réponse (60 s au plus) ; un formulaire classique ne part qu'une fois ; jamais de verrou sur les lectures, onglets, annuler/rétablir, zoom, +/− ; exclusion `data-ph-libre` (fin de `ph_live.js`, injecté partout). Côté serveur, `anti.doublon` refuse (409) la même création reçue deux fois en quelques secondes : inscription, formulaires publics des portfolios, dépôt d'offre, message au support, collaborateurs, création et duplication de CV / lettres, lancements de paiement.
- **Champs** : dans les formulaires du CV, de la lettre et du portfolio, un champ d'une ligne s'agrandit vers le bas quand le texte dépasse (comme LinkedIn) ; e-mail, téléphone, dates, liens, codes et `data-champ-fixe` restent sur une ligne (`public/js/ph-champ-auto.js`).
- **Sécurité** : avatar refusé s'il ne se décode pas réellement, réencodé par GD (contenu caché supprimé) ; corps limités (64 Ko formulaires publics et inscription, 512 Ko webhook) ; la version de PHP n'est plus annoncée.
- **Pourquoi** : demandes de l'utilisateur du 20/12/2026 (transparence totale à l'image du tableau de bord Moneroo, retraits qui ne fonctionnaient pas, montants retirables vrais, erreurs visibles pour savoir où corriger, fenêtre de détail sobre comme les offres d'emploi, pas de double clic, champs comme LinkedIn, attaquer le site de toutes les manières).

### D-061 — Connexion Google / Facebook : documentation officielle et confirmation

- **Date** : 20/12/2026. **Statut** : Active.
- **Google** (OpenID Connect) : `state` + `nonce` ; **inscription** : `prompt=select_account consent` (choix du compte puis écran de Google « Vous partagerez ces informations… », montré à chaque inscription — sans `consent`, Google ne le montre que la première fois et renvoie aussitôt sur le site) ; **connexion** : `prompt=select_account`. Identité lue dans le jeton d'identité reçu de Google (émetteur, destinataire, expiration et `nonce` vérifiés) ; identifiant gardé = `sub`, jamais l'e-mail ; e-mail non vérifié → refus.
- **Facebook** : Graph API `FACEBOOK_GRAPH_VERSION` (défaut `v25.0`, maintenue jusqu'au 29/07/2028 ; la v19.0 utilisée jusqu'ici ne fonctionne plus depuis le 21/05/2026), jeton contrôlé par `/debug_token` (bonne application, bon utilisateur), `appsecret_proof` sur chaque appel ; e-mail refusé par la personne → bouton qui le redemande (`auth_type=rerequest`) ; compte sans e-mail → inscription par e-mail ou Google.
- **Confirmation** : une personne déjà reliée se connecte directement (à l'inscription : message « vous aviez déjà un compte »). Sinon la page `/auth/confirmer` montre ce qui a été reçu (nom, e-mail, photo) : **Créer mon compte** (nom modifiable, accord aux conditions d'utilisation obligatoire) ou, si un compte existe avec le même e-mail vérifié par Google, **Relier et me connecter** ; **Annuler** ne crée ni ne modifie rien. Confirmation valable 15 min. Facebook n'est jamais relié automatiquement à un compte existant (e-mail non garanti vérifié). L'offre choisie à l'inscription est gardée : offre payante → page de paiement.
- **Pourquoi** : demande de l'utilisateur du 20/12/2026 (« il n'y a pas vraiment la logique » : à l'inscription Google, l'écran de confirmation de Google n'apparaissait pas et la personne arrivait directement au tableau de bord ; Facebook en panne), lecture de la documentation officielle Google et Meta.

### D-062 — Application installable (PWA)

- **Date** : 20/12/2026. **Statut** : Active.
- **Quoi** : le site s'installe comme une application (icône sur l'écran d'accueil ou le bureau, ouverture en plein écran sur le tableau de bord). Pas d'application de magasin (Play Store / App Store) : c'est le site lui-même, toujours à jour.
- **Comment** : `GET /manifest.webmanifest` (`ApplicationController`, nom repris du réglage de l'administration), icônes `public/img/app/` (192, 512, adaptable Android, iPhone, onglet), programme d'arrière-plan `public/sw.js`, page `public/hors-ligne.html`, bouton `public/js/ph-installer.js`. Tout est ajouté aux pages HTML par `InjectLiveScript` (`installable()`), sans toucher aux vues ni aux éditeurs.
- **Règles** :
  - le programme d'arrière-plan **ne garde aucune page ni donnée** : réseau toujours, page « Pas de connexion » seulement hors ligne (pas de version périmée, D-009) ; changer `VERSION` dans `sw.js` quand la page hors ligne ou les icônes changent ;
  - rien sur les portfolios et CV publics des utilisateurs (`/portfolio/…`, `/cv/…`), les aperçus, impressions et démonstrations (cadres) : ce sont leurs pages, pas l'application ;
  - bouton : Chrome / Edge / Android → fenêtre d'installation du navigateur ; iPhone (Safari) → marche à suivre Partager → « Sur l'écran d'accueil » (Apple n'autorise rien d'autre) ; ✕ → plus proposé pendant 14 jours ; rien une fois installée ; pas de bouton flottant dans les éditeurs plein écran (entrée du menu seulement). Entrées « Installer l'application » : pied de page public (colonne Compte), menu du compte et volet « Plus ».
- **Pourquoi** : demande de l'utilisateur du 20/12/2026 (« l'option installer comme application »).

### D-063 — Corrections v63 : limites de recherche, paiement annulé à la fermeture, installation partout, notifications

- **Date** : 26/12/2026 (corrections du 21 au 25/12/2026). **Statut** : Active. **Source** : code et notes du propriétaire (`docs/NOTES_V63.md`).
- **Recherche d'offres** : chaque abonnement a un nombre d'appels par jour et par mois (`abonnements.appels_jour`, `appels_mois`), jamais au-dessus de la capacité des clés actives de la page « API ». Compté en base sous condition (`QuotaRecherche`, `Budget::reserverSerp`) : deux recherches simultanées ne dépassent pas la limite. L'ancien moteur SerpApi (`JobSearchEngine`) ne fait plus d'appel payant.
- **Paiement (modifie D-059)** : fermer la fenêtre marque le paiement « Annulé » avec un bouton « Relancer », au lieu de le laisser « En attente » à reprendre. Le statut est d'abord relu chez Moneroo. L'annulation est **réversible** : si Moneroo confirme ensuite, l'achat est activé. Un paiement encore en cours chez l'opérateur est repris, jamais doublé. Les paiements ouverts depuis plus de 30 minutes sont soldés après une réponse, au plus une fois par minute, et jamais si Moneroo est illisible.
- **Installation (modifie D-062)** : bouton présent aussi sur les portfolios et CV publics et dans les éditeurs ; ✕ le masque sur la page courante seulement, sauf bannière réglée par l'administration. `sw.js` ne garde toujours aucune page ni donnée.
- **Notifications sur l'appareil** : Web Push sans bibliothèque (`PushService`) ; le message envoyé ne contient aucun texte, `sw.js` le lit ensuite sur le site. Services acceptés : Google, Mozilla, Apple, Microsoft seulement.
- **Google / Facebook (précise D-061)** : pas de rattachement si l'e-mail du compte existant n'est pas vérifié ou si c'est un administrateur ; l'e-mail donné par Facebook n'est pas considéré comme vérifié.

### D-064 — Accueil animé au défilement et suivi de l'installation

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demande du propriétaire, d'après sa vidéo.
- **Règles** : couleurs du site seulement ; l'éventail des trois cartes (angles, largeurs, chevauchement) est conservé ; tout reste visible sans JavaScript et avec « Réduire les animations » ; les cartes ne se fixent qu'à partir de 1081 px de large.
- **Images des cartes** : photographies des vrais modèles, pas des cadres : la première vue de la page reste légère.
- **Installation** : trois étapes (acceptée, en cours, prête) d'après les signaux du navigateur ; jamais de pourcentage, il n'existe pas.

### D-065 — Portfolio : personnalisation du modèle, cinq modèles refaits, formulaire comme le CV

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire (fond « lin clair » validé pour Marron, un univers différent par modèle).
- **Barre sous l'aperçu** : couleurs, polices, taille, interligne, espacements, largeur, coins, boutons, animations. Enregistrée dans `portfolios.design_config` (JSON) ; valeurs autorisées dans `config/portfolio_design.php`, nettoyées par `PortfolioDesign::sanitize()`. **Sans réglage, le modèle est rendu au caractère près** : les autres portfolios ne changent pas. Texte corrigé si le contraste avec le fond est trop faible.
- **Modèles Marron, Clair, Lima, Ras, Solo** : données préparées une seule fois (`portfolio/_commun.php`), socle d'animation `portfolio-scene.js`, une mise en scène par modèle (`portfolio-<modèle>.js`). Tout reste lisible sans JavaScript et avec « Réduire les animations ». Aucune bibliothèque extérieure, sauf Matter.js, livré avec le site.
- **Conséquence** : un portfolio en ligne avec l'un de ces cinq modèles change d'apparence au déploiement ; son contenu ne change pas.
- **Formulaire** : `portfolio-editor-formulaire.js` habille le formulaire existant (sections repliées avec leur nombre, monter / descendre / supprimer / replier, aides sous les champs) **sans changer les champs ni leur ordre**, sur lesquels l'enregistrement s'appuie. Bouton IA sur la ligne de la barre de mise en forme.

### D-066 — Logo, réseaux sociaux, « Suivez-nous », paramètres en onglets, accueil sur téléphone

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- **Administration › Paramètres › Logo et réseaux** : `App\Support\Ui\Plateforme` lit et enregistre (table `settings`). Chaque adresse doit mener au bon site en https. Rien n'est affiché tant que rien n'est renseigné : ni icônes au pied de page, ni section « Suivez-nous » en bas de l'accueil.
- **Logo** : remplace le symbole du site partout (menus, connexion, pages légales, onglet du navigateur) ; retiré, le symbole d'origine revient. Les icônes de l'application installée (D-062) ne changent pas.
- **Paramètres de l'utilisateur** : cinq onglets (profil, sécurité, apparence, notifications, compte) ; les anciens liens vers une partie de la page fonctionnent toujours.
- **Accueil sur téléphone (modifie D-064)** : la scène des trois cartes se fixe et les cartes glissent vers la gauche au défilement ; contours bleus ; plus de fond noir (pied de page bleu nuit `#0b1f4b`).

### D-067 — Sécurité : tout est revérifié par le serveur

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- **Entrées** : `App\Http\Middleware\EntreesPropres` passe avant tout contrôleur (texte illisible, champs démesurés, liste ou vrai / faux à la place d'un numéro ou d'un montant ; administration : numéros et prix strictement numériques) ; une liste envoyée à la place d'un texte donne une réponse 422, jamais une erreur interne. Chaque contrôleur garde ses propres règles.
- **Liens saisis** : `App\Support\LienSur` (http, https, mailto, tel seulement), à l'enregistrement et à l'affichage.
- **Scripts et styles** : hébergés par le site ; la politique de sécurité n'autorise plus aucun script extérieur. Ne pas ajouter de CDN. Seule exception : D-100, sur trois pages.
- **Administration** : un sous-administrateur n'agit pas sur un administrateur ; droits retirés ou illisibles = aucun droit ; mots de passe jamais relisibles, 10 caractères au moins ; aucun texte saisi n'est écrit tel quel dans un fichier PHP.
- **Comptes** : changer d'e-mail demande le mot de passe ; changer de mot de passe coupe les autres connexions ; un CV non publié n'est visible que de son auteur et des personnes invitées.
- **Trace** : `App\Services\JournalSecurite` (table `journal_securite`, une ligne par événement et par minute, sans paramètres d'adresse).
- **Bibliothèques** : versions verrouillées par `composer.lock`, contrôlées avec `composer audit`.

### D-068 — CV et lettres : PDF à vrai texte, téléchargé directement ; 1 ou 2 pages

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- **Remplace D-023.** `public/js/ph-pdf.js` : un clic enregistre le fichier, sans nouvel onglet ni impression. Chaque mot est du texte (copiable, convertible en Word, lu par les filtres ATS) ; seul le décor est une image.
- **Deux pages** : un bloc qui ne tient pas passe entier à la page suivante. **« Tenir sur 1 page »** : tout est réduit jusqu'à tenir, quelle que soit la quantité.
- Polices libres équivalentes dans `public/fonts/pdf/`.

### D-069 — Filigrane « BROUILLON » sur les CV et lettres non payés

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- `App\Support\Filigrane` : écrit par le serveur dans l'aperçu et le document, pas seulement affiché par le navigateur.

### D-070 — Google / Facebook : confirmation après le choix du compte

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- Précise D-061 : après le choix du compte, la page « Confirmer » permet de vérifier ou de changer l'adresse avant la création.
- Photo (27/12/2026) : reprise à la création, et au rattachement d'un compte existant qui n'en a pas. Jamais à la place d'une photo choisie, jamais remise après un retrait.

### D-071 — Retour du paiement dans l'application installée

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- `user/paiement-retour-app.php` : la page de retour ramène à l'application quand le paiement en est parti. Essai réel sur téléphone à faire par le propriétaire.

### D-072 — Redirections : adresses du site ou liste fixe seulement

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- `App\Http\Middleware\RedirectionsSures` : toute redirection vers un domaine non prévu est remplacée par une page du site.

### D-073 — Une seule police d'interface, polices hébergées, aperçus immédiats

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- Inter pour l'interface ; polices des documents dans `public/fonts/web/` (`public/css/polices.css`). Aucun appel à Google Fonts.
- Scripts secondaires chargés après l'affichage (`InjectLiveScript`) ; css, js, images et polices gardés un an par le navigateur quand leur adresse porte une version (`public/.htaccess`).

### D-074 — Formulaires ouverts à tous, brouillon privé au-delà de la formule

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- `App\Services\Billing\Brouillons` : règle unique. Un document non compris dans la formule se remplit et s'enregistre, mais seul son auteur le voit : ni page publique, ni téléchargement. Un document déjà en ligne le reste.
- `abonnements.portfolios_inclus` / `cv_inclus` (cases dans Administration › Abonnements). Formule échue = droits de la formule gratuite. Limites comptées sous verrou.

### D-075 — Paiements : montants relus chez Moneroo, falsification déjouée

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- `App\Services\Payment\IntegritePaiements` : montant, numéro et statut viennent de Moneroo et sont signés ; une ligne modifiée directement dans la base ne donne aucun droit et prévient l'administration.
- **Changer `APP_KEY` annule les signatures** : ne jamais la changer.
- Un paiement inférieur au prix n'ouvre aucun droit. Le changement manuel de statut est supprimé (P-22).

### D-076 — Rubriques du CV déplacées par le serveur

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- `App\Support\Cv\CvSections` / `CvSectionRender` écrivent la place des rubriques ; `cv-section-move.js` est supprimé : même résultat à l'écran, en PDF et en public, sans script.

### D-077 — Volets côte à côte : défilement indépendant

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- `public/js/ph-volets.js` : chaque volet de l'administration défile seul ; sur téléphone la page défile normalement.

### D-078 — Maintenance

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- `MaintenanceMode` : restent ouverts les administrateurs, la connexion, le mot de passe oublié, les notifications de Moneroo et le retour d'un paiement déjà lancé. Les appels d'API reçoivent une réponse 503 lisible.
- La page se rouvre seule ; un bandeau rappelle à l'administrateur que le site est fermé, avec « Réouvrir le site ».

### D-079 — Pages communes et couleurs

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- Pages juridiques : gabarit unique `app/Legacy/pub__juridique.php`, date réelle du texte (`$jurDate`, à changer avec le texte). Page introuvable, compte suspendu, maintenance : `app/Legacy/pub__message.php`.
- Plus de violet hors des modèles : bleu `#173dff`. En mode sombre, le texte bleu utilise `--accent-texte` (`#8fa3ff`), jamais `--accent`, trop foncé sur noir.

### D-080 — IA : clé suivante quand une clé est refusée

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- `ApiKeyStore::clesIa()` : clé en service, puis les autres clés actives (refus 401, 402, 403, 429). Durée totale bornée à 70 s. Le détail technique va au journal, jamais à l'utilisateur.

### D-081 — Images légères

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- `App\Services\ImageLegere` : version WebP réduite de chaque photo envoyée, fabriquée une fois dans `public/mini/`, servie directement par le serveur web (`public/.htaccess`). L'original n'est jamais modifié ; la taille des photos envoyées reste libre.

### D-082 — Synchronisation entre appareils sans rechargement

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- `User\LiveController` et `resources/js/react/live.js` : une création, modification ou suppression faite sur un appareil apparaît sur les autres ; page des offres (`phOffresMaj`), page sociale (`phSocialMaj`) et cloche comprises.

### D-083 — Vitesse

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- `App\Support\StructureEnMemoire` garde la structure des tables ; l'auto-réparation, les paiements en attente et les notifications ne retardent plus les pages (travail borné, après la réponse).

### D-084 — Visites guidées

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- `public/js/ph-visite.js` : une visite propre à chaque page de l'espace utilisateur (15 pages), relançable. Aucune visite dans l'administration.

### D-085 — Apprentissage par pays et par métier

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- Les formules et les chercheurs sont notés par pays et famille de métiers (`formules_stats`, `stats_chercheurs`) d'après les offres valides, les offres gardées et les offres signalées. Un succès dans un pays n'est qu'un indice pour les autres.

### D-086 — Recherche dans tous les pays

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- Langue du pays, métier traduit (`Noyau\Traduction`), villes sous toutes leurs écritures (`Noyau\Villes`), dates en plusieurs langues, position du pays quand Google Jobs refuse son code, offres à distance (`OffresMonde`), 185 sites d'emploi de 122 pays. `Pipeline\LectureReseaux` lit employeur, lieu et date dans ce que Google montre des réseaux : une valeur absente reste vide. La page des offres fait avancer la file (`Chasse::avancer`), même sans tâche planifiée. Ville demandée d'abord, reste du pays à part.

### D-087 — Lecture de Taf4all

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- `Chercheurs\SitesWeb\Taf4all` lit les pages publiques autorisées par le fichier robots du site (27 pays), avec un cache de 6 heures et un lien vers l'offre d'origine. Accord du créateur du site rapporté par le propriétaire le 26/12/2026 (aucune trace écrite dans le dépôt).

### D-088 — Offres pour chaque personne et apprentissage livré

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- Le profil suit les CV et les recherches ; deux intitulés du même métier correspondent. La recherche du soir (`opportunites:veille`) alterne les dernières recherches et les métiers des CV des abonnés, dans la limite de leur plan ; la notification cite les offres trouvées (`Alertes::dernier`, `PushService::pour`). L'abonné est invité à activer les notifications (refusable). Les données apprises pendant les essais sont dans `database/depart/apprentissage.json.gz`, livré dans le zip et jamais publié ; la migration `000008` les ajoute sans rien modifier de déjà utilisé.

### D-089 — Lecture automatique d'une annonce

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demande du propriétaire (« un truc très intelligent » pour les recruteurs et l'administrateur).
- Le recruteur ou l'administrateur colle son annonce : `AnalyseAnnonce` remplit poste, employeur, pays, ville, contrat, niveau, salaire, contact et date limite, sans IA. Une valeur saisie à la main n'est jamais remplacée ; ce qui n'est pas écrit reste vide et est signalé. Le serveur refait la même lecture à l'envoi.
- Les offres de l'administrateur sont rangées comme celles du moteur (migration `2026_12_27_000001`). Un recrutement n'est plus classé comme bourse ; la ville vient de l'annonce, pas d'un extrait mélangé ; les métiers proches sont resserrés ; les expériences du CV comptent dans le profil.

### D-090 — Limite du compte d'IA gratuit et secours sans IA

- **Date** : 26/12/2026. **Statut** : Active.
- Un compte OpenRouter sans crédit a 50 demandes par jour. La limite atteinte est retenue (`LimiteIa`) au lieu d'être redemandée ; le moteur d'offres n'en prend que 15. L'import, l'adaptation d'un CV et la lettre ont un résultat de secours sans IA. Un modèle en panne passe derrière les autres pendant 10 minutes.

### D-091 — Lecture des documents importés

- **Date** : 26/12/2026. **Statut** : Active. **Source** : « des optimisations pour éviter les échecs des imports, peu importe la catégorie de document ».
- `TexteDocument` et `LecteurPdf` lisent PDF, Word et texte sur le serveur : ordre d'après les positions, colonnes, lettres espacées. `CvTexteBrut` range le texte sans IA quand c'est clair ; l'IA ne sert qu'au reste.
- Photos et scans : lus dans le navigateur (`ph-lire-photo.js`, Tesseract livré dans `public/js/ocr/`, aucun appel extérieur).
- Titres synonymes ou voisins (français et anglais, avec ou sans accent) ramenés au même champ. Ce qui n'a pas de champ est montré à l'utilisateur, jamais jeté en silence.
- Un compteur de limite par action (`LimiteParAction`) : un import n'épuise plus la limite des autres boutons.

### D-092 — Import dans un formulaire déjà rempli

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demande du propriétaire.
- Si des champs remplis seraient touchés, une fenêtre demande : garder mes informations (seuls les champs vides sont complétés), ajouter à la suite (sans doublon) ou remplacer. Annuler ne change rien. Même en remplaçant, ce que le document ne dit pas reste. Code commun aux trois formulaires : `public/js/ph-remplir.js`.

### D-093 — De l'aperçu au champ dans les trois éditeurs

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demande du propriétaire.
- Un clic sur un texte de l'aperçu place le curseur dans son champ. Portfolio : nouveau (`portfolio-apercu-clic.js`), champ retrouvé par son contenu, sans modifier les modèles ; sur téléphone, un appui propose « Modifier ». Lettre : chaque information d'une ligne de coordonnées mène à son propre champ. CV : niveaux de langue compris, boutons ⠿ et ⋮ hors du texte.
- Un mot très long est coupé au lieu de dépasser. Une couleur illisible est signalée dans le CV et la lettre, avec « Rendre lisible » qui garde la teinte. Dans le portfolio, la correction est automatique (`PortfolioDesign`) : couleur principale assombrie ou éclaircie jusqu'à un contraste de 3 sur le fond, textes secondaires jusqu'à 4,5, et texte des boutons blanc ou foncé selon la couleur choisie.

### D-094 — Annonce aux utilisateurs avant une maintenance

- **Date** : 26/12/2026. **Statut** : Active. **Source** : demande du propriétaire.
- Administration › Paramètres : un texte (`settings.annonce_site`, 200 caractères) s'affiche sur les pages déjà ouvertes en quelques secondes, avec « Compris ». Vide = retiré. Jamais sur un portfolio ou un CV public. Pendant la maintenance, une page restée ouverte le signale au lieu d'échouer en silence (`public/js/ph-avis.js`, transmis par la cloche).

### D-095 — Centre de commandement, retraits, direct partout, PDF lisibles

- **Date** : 27/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- **Mes outils (administration)** : bouton de la barre du haut, sans répéter le menu de gauche. Il ouvre le centre de commandement (`/admin/commande`), en neuf onglets : ensemble, direct, ventes, visiteurs, performances, IA, sécurité, contrôles, état. L'argent réel et les essais ne sont jamais mélangés. Rien n'est corrigé tout seul : la page montre où aller.
- **Contrôle anti-fraude** (`App\Services\Commande\Controles`, lecture seule) : dix comparaisons entre ce que dit la base et ce qui a vraiment été payé. Un paiement écrit à la main, un retrait trop élevé, une formule changée ou un administrateur ajouté déclenchent une alerte.
- **Attaques** : adresses bloquées par l'administrateur pour 1 heure, 24 heures ou 7 jours, jamais la sienne. Adresses et visites gardées 90 jours.
- **Mesures** (`Mesures`) : chaque appel à l'IA (modèle, clé, durée, jetons, raison de l'échec), temps de chaque page côté serveur et côté visiteur, erreurs regroupées. Jamais le contenu écrit par un utilisateur.
- **Clés d'API** : consommation et solde lus chez OpenRouter et SerpApi, pas recalculés. Une clé épuisée laisse la place à la suivante.
- **Retrait** : on choisit un réseau (`App\Support\Paiement\ReseauxRetrait`), puis le numéro comme on le compose. L'indicatif et la devise viennent du serveur. Seuls les pays payés en francs CFA sont proposés : le solde est en XOF, et 100 USD auraient compté pour 100 XOF. Un nouveau numéro demande le mot de passe. Un numéro enregistré est scellé : modifié à la main dans la base, il n'est plus proposé.
- **Souvenir de connexion** : 48 heures.
- **Modèles de portfolio** : vraies vignettes, et aperçu à la vraie largeur d'un ordinateur ou d'un téléphone, depuis n'importe quel écran. Ouvrir l'aperçu ne change plus le modèle choisi.
- **PDF** : texte véritable, e-mail et liens sur une seule ligne, titre jamais seul en bas de page, marge entre deux feuilles, colonne de couleur jusqu'au bas de la dernière feuille.
- **Offres** : le métier demandé passe avant les métiers voisins, puis les plus récentes ; les synonymes d'un mot qui en attrapent d'autres (« maître », « intern ») ne servent que s'ils sont tapés. Une clé SerpApi refusée est mise de côté 30 minutes et la suivante répond à la même demande, sans compter deux fois la personne.
- **Import** : un texte dessiné en images dans un PDF (`DessinPdf`) est lu sans IA. La lettre reçoit aussi les coordonnées.

### D-096 — Revue complète : limites des plans, reçus, traductions, e-mails, sécurité, offres

- **Date** : 27/12/2026. **Statut** : Active. **Source** : demandes du propriétaire.
- **Limites des plans** (`PlanDroits`, `QuotaRecherche`) : toute limite vaut pour la page ET pour l'appel direct. Vide = illimité. Deux actions identiques du même compte ne passent jamais en même temps (`une.a.la.fois`, avant `plan.droit`), sinon la limite se contourne.
- **Paiements** : renouveler le même plan avant sa fin garde les jours restants. Reçu PDF pour chaque paiement réussi, côté utilisateur et côté administrateur.
- **Retraits** : un seul à la fois pour toute la plateforme. Sans réponse de Moneroo, le montant reste réservé et une personne tranche après avoir regardé son compte Moneroo. Jamais relancé tout seul.
- **Alertes** (`Garde`, toutes les 5 minutes) : les alertes graves partent par e-mail et par notification aux administrateurs sans restriction, une fois par 6 heures. Une adresse très agressive est bloquée 1 heure, sauf si un compte s'en est servi depuis 30 jours.
- **Adresse des visiteurs** (`Relais`) : le site vérifie une fois par jour si l'en-tête `X-Forwarded-For` peut être falsifié, et ne le croit que dans le cas contraire.
- **Images** (`ImageSure`) : code caché ou plus de 120 millions de points = refusé.
- **Texte d'un utilisateur dans un script** : toujours `json_encode` avec les drapeaux `JSON_HEX_*`, jamais `addslashes`.
- **E-mails** (`Courriel`) : une seule présentation, version texte, lien de désinscription en un clic pour les messages non indispensables. Les relances passent toutes par `Relances`.
- **Installations** : comptées seulement quand l'application est vraiment ouverte depuis l'écran d'accueil. Une désinstallation est repérable sur Chrome et Edge, pas sur iPhone.
- **Traductions** du CV et de la lettre : français et anglais, puis espagnol et allemand, puis les autres. L'original n'est pas remplacé.
- **Offres** : LinkedIn sans pays dans l'adresse n'est gardé que si la ville ou le pays est écrit. Une vidéo TikTok n'est gardée que si son titre est une offre. Un poste d'un autre métier ajouté par Google pour compléter n'est pas montré. Un titre daté de plus de deux mois est une offre terminée.

### D-097 — Référencement et domaine principal

- **Date** : 27/12/2026. **Statut** : Active. **Source** : demande du propriétaire.
- **Un seul domaine compte** : le domaine principal se choisit dans Administration › Paramètres. Toute autre adresse du site renvoie (301) vers la même page du domaine principal, sauf les appels techniques.
- **Visibles par les moteurs** : accueil, guides, exemples de CV par métier, inscription, pages légales, portfolios publiés. **Jamais** : espace privé, administration, CV publics (coordonnées personnelles), démonstrations.
- `/robots.txt`, `/sitemap.xml` et le fichier pour les IA sont calculés par le site (`App\Support\Seo\Referencement`) : ne pas remettre de `public/robots.txt`.
- Aucun texte trompeur, aucun avis inventé, aucune promesse de place.

### D-098 — Plan conseillé avant un paiement à l'unité

- **Date** : 27/12/2026. **Statut** : Active. **Source** : demande du propriétaire, plan validé (« Oui, construis-la »).
- **Quand** : une personne sans plan payant (ou plan terminé) clique sur « Payer » pour un CV ou un portfolio. Une fenêtre compare le prix à l'unité et le plan, et laisse choisir : prendre le plan, ignorer et payer, ou fermer sans payer. Les lettres ne se paient pas à l'unité : pas de fenêtre.
- **Plan proposé** (`Billing/ConseilAbonnement`) : le moins cher qui couvre vraiment le document (nombre, modèle, modifications déjà faites). Prix, durée et avantages viennent des plans réglés dans l'administration.
- **Phrases vraies** : « Payez … de moins » seulement si le plan coûte moins que le document, dans la même devise. Durée et retour aux limites gratuites toujours écrits. Seuls les avantages absents du plan gratuit sont listés.
- **Continuer reste facile** : « Ignorer et continuer à … » et « Prendre le plan » sont toujours visibles ensemble, sans défiler, quelle que soit la taille de l'écran.
- **Pas d'insistance** : après « Ignorer », rien pour ce document pendant 24 heures.
- **Après l'abonnement** : `/utilisateur/apres-abonnement/{cv|portfolio}/{id}` publie le document si le plan est payé et le comprend, puis ramène à l'éditeur.
- **Suivi** : table `conseils_abonnement` (une ligne par personne, document et jour), résultats dans Administration › Abonnements. Un abonnement compte s'il est payé dans les 7 jours, pour le plan accepté.

### D-099 — Carnet des services extérieurs

- **Date** : 27/12/2026. **Statut** : Active. **Source** : demande du propriétaire (« tout sera enregistré par l'administrateur, là je ne vais pas me perdre »).
- **Où** : Administration › Paramètres › Services extérieurs, super administrateur seulement. Une fiche par service : compte utilisé, adresse pour le gérer, date de renouvellement, notes.
- **Jamais de secret** : ni mot de passe ni clé. Un texte qui y ressemble est refusé (`ServicesExterieurs::ressembleAUnSecret`). La page dit seulement si la clé est en place, sans l'afficher.
- **Stockage** : un seul réglage JSON, `services_exterieurs` ; pas de nouvelle table. Les comptes réels sont écrits dans l'administration, jamais dans le code ni dans la documentation.
- **Dates** : signalées à partir de 30 jours avant.

### D-100 — Case « Je ne suis pas un robot » (Cloudflare Turnstile)

- **Date** : 27/12/2026. **Statut** : Active. **Source** : demande du propriétaire, exception à D-067 acceptée par lui.
- **Où** : connexion, inscription, mot de passe oublié (`VerificationRobot::PAGES`). Ces trois pages seulement autorisent `challenges.cloudflare.com` ; le reste du site n'accepte toujours aucun script extérieur.
- **Contrôle** : le serveur vérifie chaque réponse auprès de Cloudflare (`anti.robot`, placé après la limite d'essais). La clé secrète n'est jamais dans la page.
- **Personne n'est enfermé dehors** : Cloudflare injoignable, en panne ou clé secrète refusée → case du site demandée (D-166), les limites d'essais restent, et le défaut est noté dans les journaux.
- **Activation** : `TURNSTILE_SITE_KEY` et `TURNSTILE_SECRET_KEY` dans `.env`. Une clé vide = case absente et aucun contrôle.
- **Vie privée** : la page Confidentialité cite Cloudflare dès que la case est active.

### D-110 — Case du site en relève de Cloudflare

- **Date** : 27/12/2026. **Statut** : Active. Complète D-100. **Source** : demande du propriétaire (« ça va me faire perdre des utilisateurs… que ce ne soit pas à cause des erreurs techniques que ça bloque »).
- **Constat** : Cloudflare affichait « Échec de la vérification » (codes 300010 et 600010) sur certains navigateurs, et le formulaire restait bloqué.
- **Relève** : case de Cloudflare d'abord. Script bloqué, erreur, navigateur refusé ou attente trop longue (8 s au chargement, 12 s de vérification) → elle est retirée sans message d'erreur et la case du site la remplace.
- **La case du site vérifie vraiment** : défi signé et daté par le serveur, calcul fait par le navigateur (environ 8 000 essais), 2 secondes au moins, une seule utilisation, 24 heures au plus. Contrôlée par le serveur, sans service extérieur.
- **Envoi trop rapide** : le formulaire attend la vérification, puis part tout seul. Double clic : une réponse acceptée reste valable une minute pour la même adresse. Après un refus, la case du site est proposée tout de suite.
- **Limite connue** : un robot évolué qui exécute le calcul peut passer par la case du site ; les limites d'essais (connexion, 6 inscriptions par heure et par adresse, codes) restent la vraie barrière.

### D-111 — Cloudflare devant le site (CDN gratuit)

- **Date** : 27/12/2026. **Statut** : Active. **Source** : demande du propriétaire, plan validé. Pas de répartiteur de charge : un seul serveur.
- **Rôle** : Cloudflare (offre gratuite) garde une copie des images, scripts, styles et polices près des visiteurs. Le domaine reste chez LWS, le site chez alwaysdata.
- **Jamais copié** : pages, API, paiements, documents privés. Le site envoie `no-store` ou `private` sur ces réponses et Cloudflare suit ces en-têtes.
- **Photos envoyées** (`/uploads/`) : la même adresse donne une version WebP ou l'original selon le navigateur. Une règle Cloudflare écarte de la copie les demandes sans WebP. Copie gardée 2 heures au plus (`s-maxage`), pour qu'une photo supprimée disparaisse vite.
- **Réglages Cloudflare** : HTTPS « Full (strict) », durées données par le site, robots de recherche et d'IA autorisés, `robots.txt` du site inchangé, mode anti-robots agressif coupé, `/webhooks/` jamais filtré. `mail`, `imap`, `pop`, `smtp` et `ftp` en direct, sans relais.
- **En service depuis le 27/12/2026**.
- **Messages de paiement** : Moneroo écrit à `https://jobespace.com/webhooks/moneroo`. L'ancienne adresse alwaysdata est désactivée dans Moneroo ; la réactiver suffit en cas de panne de Cloudflare.
- **Vraie adresse** (`AdresseCloudflare`, premier traitement de chaque demande) : `CF-Connecting-IP` n'est cru que si la demande arrive d'un serveur de Cloudflare ; sinon il est effacé. Les limites d'essais et les adresses bloquées visent donc toujours la bonne personne. L'essai quotidien de `Relais` (D-096) tient compte de Cloudflare.
- **D-067 inchangée** : aucun script extérieur ajouté aux pages ; Cloudflare sert les fichiers du site, à la même adresse.
- **Retour arrière** : remettre chez LWS les serveurs `ns9` à `ns12.lwsdns.com`.
- **Limite connue** : Cloudflare coupe une demande restée sans réponse environ 100 secondes. Aucune action ne doit dépasser ce temps.

### D-112 — Heures affichées à l'heure du Bénin

- **Date** : 27/12/2026. **Statut** : Active. **Source** : défaut constaté en ligne (une heure de retard), plan validé par le propriétaire.
- **Règle** : les dates restent enregistrées en heure universelle (`app.timezone` = UTC, à ne pas changer : les anciennes dates seraient mal lues). Toute date montrée passe par `App\Support\Heure::date()`.
- **Pour tous** : heure du Bénin, quel que soit le pays, pour qu'un paiement n'ait qu'une seule heure. Exception : les messages du support côté utilisateur suivent l'appareil.
- **Jours et mois** : statistiques, visites et inscriptions du jour vont de minuit à minuit au Bénin (`Heure::temps()`). Les quotas et compteurs techniques gardent l'heure universelle.
- **Horloge de la base** : chez alwaysdata, `NOW()` et `CURRENT_TIMESTAMP` donnent l'heure de Paris. Les dates écrites par la base (retraits, diffusions, sources d'offres, notifications, moyens de paiement) sont lues avec `Heure::base()`.
- **Numéro de reçu** : inchangé, calculé comme avant.
- **Anciens paiements** (jusqu'au 15/11/2026) : enregistrés à l'heure de Paris par l'ancien site. L'écart avec `initie_le` est retiré à l'affichage (`PaiementAffichage::instant()`), sans toucher à la base. Les autres dates anciennes (inscriptions, visites) n'ont pas de repère : elles peuvent avoir une ou deux heures de trop.
- **Heure d'un paiement** : Moneroo donne l'heure de début (`initiated_at`, gardée dans `initie_le`), pas celle de la réussite dans sa documentation. `paye_le` est donc noté par le site quand Moneroo confirme.

### D-113 — E-mail de contact du site

- **Date** : 27/12/2026. **Statut** : Active. **Source** : demande du propriétaire.
- **Réglage** : Administration › Paramètres › Réseaux et contact, champ « E-mail de contact » (`settings.contact_email`), lu par `Plateforme::email()`. Vide ou mal écrit : rien ne s'affiche.
- **Où il apparaît** : pied de page, « Suivez-nous », pages légales, page support, compte suspendu, maintenance, fiche de l'organisation pour Google.
- **Adresse personnelle** : l'adresse de connexion d'un administrateur n'est plus montrée sur la page support.
- **Condition** : ne le remplir en ligne qu'avec une boîte qui reçoit vraiment les messages.

### D-114 — Signature du site en bas de chaque e-mail

- **Date** : 27/12/2026. **Statut** : Active. Complète D-096. **Source** : demande du propriétaire (reconnaître un vrai message d'une arnaque).
- **Contenu** : logo, « L'équipe <nom du site> », adresse du site, e-mail de contact (D-113), puis une phrase : jamais de mot de passe ni de code Mobile Money demandé, un seul site officiel.
- **Où** : `Courriel::contenu()` et les deux vues `emails.message*`, donc tous les e-mails (support, annonces, codes, reçus, alertes), en version mise en page et en version texte.

### D-101 — Vrais soldes lus chez chaque passerelle

- **Date** : 27/12/2026. **Statut** : Active. Complète D-060. **Source** : demande du propriétaire (« des soldes vraiment en temps réel, sans falsification »), plan validé.
- **Où** : Administration › Retrait, une carte par passerelle (logo, montant, monnaie, heure de lecture). Droit « retrait » pour voir ; super administrateur seulement pour les clés.
- **Lecture directe** (`App\Services\Payment\SoldesPasserelles`) : FedaPay `GET /v1/balances`, PawaPay `GET /v2/wallet-balances`. À l'ouverture, à la demande, et chaque minute quand la page est visible. Rien n'est gardé en mémoire ni en base.
- **Jamais de faux montant** : réponse refusée, illisible ou absente = message, jamais 0 ni l'ancien montant. Montants gardés en texte, sans arrondi. Monnaies jamais additionnées.
- **Sans lecture possible** : KKiaPay et Moneroo ne documentent aucune lecture de solde ; PayDunya n'a pas pu être vérifié. La carte renvoie vers leur site.
- **Clés** : chiffrées (`SecretVault`) dans `settings` (`solde_cle_<passerelle>_<mode>`), réel et essai séparés, enregistrées seulement après une lecture réussie, jamais renvoyées à la page. Elles donnent plus de droits que la lecture : le code ne s'en sert que pour lire.
- **Solde calculé** : inchangé, renommé « Calculé par le site ». Il reste la limite d'un retrait (D-060, D-096).

### Q-001 — Position du bouton ⟳ « Nouvelles suggestions »
- **Statut** : À trancher · **Source** : 📄 `MIGRATION_STATUS.md` (v58) : « captures = à DROITE du bouton, code actuel = à GAUCHE (à trancher) ».
- **Décision attendue** : du propriétaire.

### Q-002 — Note « à exécuter : php artisan migrate » dans `SUPPORT_PAGE.md`
- **Statut** : À trancher · **Source** : 📄 `SUPPORT_PAGE.md` ; ✅ `DatabaseHealer::hasPendingMigrations()` applique déjà les migrations en attente automatiquement.
- **Constat** : 🔎 la note semble périmée (contradiction avec D-002 / D-006). À confirmer puis corriger le document.

### Q-003 — Pages CV : bleu `#173dff` ou violet du site ?
- **Statut** : À trancher · **Source** : 📄 `CV_STUDIO.md` § 30 : « le formulaire du CV ... en bleu (#173dff, comme cv.fr). Le menu du site et les autres pages restent violets ». Le propriétaire souhaite être « fidèle aux couleurs du site » et accepte le bleu sur les boutons (12/12/2026).
- **En attendant** : le bleu est conservé sur les boutons et accents des pages CV ; les grands fonds bleus ont été retirés (D-035).

### D-102 — Accueil sur téléphone : cartes sous les boutons, glissées au doigt

- **Date** : 27/12/2026. **Statut** : Active. **Source** : demande du propriétaire. Complète D-064 et D-066.
- **Ordre** : titre, deux boutons, puis les cartes aussitôt, comme sur ordinateur. La scène reste centrée une fois fixée ; seul le vide du haut est repris.
- **Gestes** : le défilement vers le bas fait toujours passer les cartes ; un glissement du doigt de gauche à droite ou de droite à gauche passe aussi d'une carte à l'autre. Un geste vertical n'est jamais retenu.
- **Accord des deux gestes** : pendant la scène fixée, la page se cale sur la carte choisie, pour que le défilement reprenne d'ici.

### D-103 — Argent : valeur réelle en francs CFA, devise choisie par l'administrateur, erreurs expliquées

- **Date** : 27/12/2026. **Statut** : Active. **Source** : demandes du propriétaire. Complète D-060, D-096 et D-101.
- **Valeur réelle** (`Devises`) : chaque paiement est converti seul en francs CFA (XOF et XAF à égalité, euro à 655,957, autres monnaies au taux du paiement). Un montant impossible à convertir est mis à part et annoncé, jamais additionné. À l'écran : « FCFA », jamais « XOF ».
- **Devise affichée** : choisie sur l'historique des paiements ou la page Retrait, pour l'administration seulement. Par défaut, le franc CFA. Les clients voient toujours des francs CFA. Taux officiels de la Banque centrale européenne (`TauxChange`), relus deux fois par jour, refusés s'ils sont aberrants ou vieux de plus de dix jours : on revient alors au franc CFA.
- **Retrait** : le montant se tape dans la devise choisie ; le bouton écrit la somme exacte en francs CFA qui part. Le serveur refait la conversion et refuse un écart. Les soldes et les limites ne dépendent jamais de la devise affichée.
- **Retrait verrouillé** : la ligne est réservée en base avant l'envoi ; une réponse incertaine garde le montant réservé ; le retrait relu chez Moneroo doit avoir le même montant, la même monnaie et la même référence.
- **Cartes des passerelles** : une carte choisie affiche son montant ; un petit bouton ouvre son site. PawaPay et FedaPay : solde lu chez elles. KKiaPay, PayDunya, Moneroo : montant calculé d'après nos paiements vérifiés, et annoncé comme calculé.
- **Erreurs expliquées** (`ErreursPasserelle`) : cause et quoi faire, à côté du message d'origine, jamais à sa place. Un message inconnu n'est jamais deviné.
- **Prix à virgule** : arrondi à l'envoi, car Moneroo n'accepte que des entiers ; un client qui a payé n'est plus refusé pour cet écart.

### D-104 — En-tête à trois boutons et page « Modèles » par gammes

- **Date** : 27/12/2026. **Statut** : Active. **Source** : demande du propriétaire. Remplace le menu de rubriques de l'en-tête ; le pied de page garde ces rubriques.
- **En-tête** : Accueil, Modèles, Je suis un recruteur (vers `/publier-une-offre`), une seule liste : `ph_liens_menu()`.
- **Page `/modeles`** : trois rubriques (CV, lettres, portfolios), chacune avec sa démonstration, puis ses gammes. Une gamme réunit des modèles construits de la même façon ; un modèle désactivé par l'administrateur disparaît, une gamme vide aussi.
- **Mouvements** : un par gamme, jamais deux fois le même. Le défilement vertical n'est jamais retenu ; « Réduire les animations » donne une grille fixe.
- **À respecter** : tout nouveau modèle doit recevoir une image dans `public/img/galerie/` et une place dans `Galerie`, sinon un test échoue (lettres) ou il n'apparaît pas (CV, portfolios). Les adresses des guides ne changent pas.

### D-105 — Pages publiques : un en-tête, un pied de page, vrais modèles en texte
- **Date** : 27/12/2026. **Statut** : active. Complète D-104 et D-064 ; remplace la disposition des sections de D-096 (les titres restent).
- **Contexte** : l'en-tête changeait selon les pages, les modèles étaient des photos floues, la page recruteur passait en noir selon l'appareil, trop de vide et de petits textes.
- **Décision** :
  - Un seul en-tête (`app/Legacy/pub__entete.php`) et un seul pied de page (`pub__footer_public.php`) sur toutes les pages publiques, accueil compris. Couleurs : bleu `#1534d6` et blanc, claires quel que soit le réglage de l'appareil.
  - Un modèle de CV ou de lettre se montre avec le modèle lui-même (`/modeles/vrai/{type}/{modele}`, sans script), réduit à la taille de la carte. Une image ne sert que d'attente. Portfolio : image en haute définition, et le vrai site pour la seule carte regardée, qui défile seule ou à la molette.
  - Une démonstration s'ouvre dans une fenêtre par-dessus la page, jamais dans un nouvel onglet.
  - Sections de l'accueil et de la page Modèles : titre centré au-dessus ; sur ordinateur, texte à gauche ou à droite de la démonstration, en alternance, agrandi pour remplir la hauteur du cadre (`accueil-demos.js`) ; boutons d'action puis points forts juste sous la démonstration. Sur téléphone : titre, démonstration, boutons, texte, points forts.
  - Un appel à l'action accompagne chaque présentation : sous chaque démonstration, sous chaque gamme de modèles, sous la galerie et à la fin des guides.
  - Les animations de l'accueil se rejouent à chaque passage, avec un mouvement différent en remontant.
  - La liste « Exemples de CV par métier » n'est plus en bas des pages ; les pages par métier restent en ligne et dans le plan du site.
  - **Marque** : le logo et le nom viennent toujours de l'administration (Paramètres › Général). Images dérivées (icônes, partage) : `App\Services\Marque`, adresses `/marque/…`. Ne jamais écrire le nom ni dessiner le logo en dur. Modifie D-066 : les icônes de l'application installée suivent maintenant le logo.
  - **Police** : Inter partout, y compris les nombres et les fenêtres créées par script (`tests/cv-studio/police.php` le vérifie). Seuls les modèles de CV, de lettres et de portfolios ont leurs propres polices.
  - **Boutons** : rectangulaires (angles de 10 points) ; les formes arrondies restent réservées à l'en-tête public et aux étiquettes.
  - Connexion et Inscription montrent de vrais modèles (`auth/_eventail.php`), pas des photos.
  - Première inscription par Google ou Facebook : le nom vient du compte, il n'est demandé que s'il manque.
- **À respecter** : pas de capture d'écran floue d'un modèle ; tout nouveau portfolio reçoit deux images dans `public/img/galerie/` (`portfolio-x.webp` en 1440 px, `portfolio-x-tel.webp`).

### D-106 — Taille des textes selon l'écran

- **Date** : 27/12/2026. **Statut** : active. **Source** : demande du propriétaire (« la taille des écritures selon le format d'écran », sur tout le site).
- **Contexte** : beaucoup de textes à 11 ou 12 points, de la même taille sur un téléphone et sur un écran de 2560 points ; pied de page de 1203 points de haut sur téléphone.
- **Décision** :
  - Une seule taille de base (`ph-typography.css`) : 16 points jusqu'au portable, 17,6 à 1920, 19,7 à 2560. Toutes les tailles de l'interface sont en `rem` et la suivent.
  - Texte à lire : 13 points au minimum. 12 points seulement pour les étiquettes très courtes (barre du bas, heure). Champs de saisie : 16 points sur téléphone.
  - Documents (modèles de CV, lettres, portfolios, aperçus, PDF, e-mails) : taille fixe, ils ne suivent pas l'écran.
  - Pied de page sur téléphone : rubriques repliées, à ouvrir au doigt ; ouvertes sans script et sur écran large.
- **À respecter** : écrire les nouvelles tailles en `rem` (`tests/cv-studio/police.php` refuse tout ce qui passe sous 12 points).

### D-107 — Paramètres de l'administration : un seul onglet envoyé à la fois

- **Date** : 27/12/2026. **Statut** : active. **Source** : alerte « Site dangereux » de Chrome signalée par le propriétaire sur `/admin/settings`.
- **Contexte** : alerte sur cette seule page. Serveur contrôlé (code identique au dépôt, aucun fichier étranger), Search Console et état public de la navigation sécurisée : aucun problème. La page réunissait 7 champs de mot de passe et les noms de Google, Facebook, WhatsApp, Instagram… sur un domaine de trois jours : cause la plus probable d'une fausse alerte (non confirmée par Google).
- **Décision** : le serveur n'envoie que l'onglet ouvert (`?onglet=`) ; les autres sont demandés au clic, sans recharger la page.
- **À respecter** : ne pas réunir sur une même page des champs de mot de passe et des noms ou logos d'autres services, sauf les boutons de connexion Google et Facebook.

### D-108 — Droits des administrateurs : super administrateur écrit dans la base, aucune ligne = aucun accès
- **Date** : 27/12/2026. **Remplace** la règle « un administrateur sans aucune ligne dans `admin_permissions` a tous les droits », reprise de l'ancien site.
- **Pourquoi** : cette règle s'ouvrait en cas d'oubli ou d'échec (droits effacés, enregistrement interrompu, toutes les cases cochées) ; trois adresses (`/api/admin/direct`, `/api/admin/devise`, reçus) et l'aperçu des documents privés la répétaient chacun de leur côté.
- **Règle** : colonne `users.super_admin` ; `App\Support\Admin\Droits` est le seul endroit qui décide (`estSuper`, `peut`, `de`, `supers`, `enregistrer`). Les autres administrateurs n'ont que leurs lignes. Droits relus dans la base à chaque demande. Tout cocher ne donne pas le titre de super administrateur, et rien dans l'interface ne le donne.
- **Mise à jour de la base** : `2026_12_28_000002` donne la colonne aux administrateurs sans aucune ligne ce jour-là, une seule fois.
- **Sections ajoutées** : `commande` (Centre de commandement) et `api`. Un administrateur limité déjà en place ne les a pas : à cocher si besoin.
- **Contenu** : tableau de bord et notifications ne montrent ni argent, ni inscrits, ni messages sans la section correspondante. Après la connexion, première page autorisée.
- **À respecter** : toute nouvelle page d'administration porte `can.admin:<section>` et sa section est dans `Droits::SECTIONS`. Jamais `isAdmin()` seul pour montrer une donnée privée.

### D-109 — Ni emoji ni sticker dans l'interface : icônes au trait
- **Date** : 27/12/2026. Fonction `ico('lieu')` (`app/Support/Legacy/shims.php`). La messagerie du support garde le choix d'emojis de la personne qui écrit. Les signes ✓ et ✕ restent.

### D-115 — Modèle Mack : un film noir et rouge, un phénix qui grandit
- **Date** : 27/12/2026. **Source** : demande du propriétaire (animations haut de gamme, une par section, fond vivant, un être qui naît et grandit au fil de la page ; références : styles.refero.design).
- **Règle** : polices, couleurs, contenu et mise en page de Mack ne changent pas. `ph-mack.js` ajoute le mouvement, `ph-mack.css` son habillage (seulement sous `html.mk-cine`), `ph-mack-phenix.js` l'oiseau.
- **Sections** : accueil (lettres qui traversent la caméra), à propos (photo en lames, texte allumé mot à mot), compétences (mots venus de l'espace), langues (manège et médailles), parcours (laser et portes), pourquoi moi (cartes distribuées), réalisations (écrans qui se relèvent), services (blocs qui roulent), formations (vue éclatée), avis (balancement), questions (papier plié), contact (laser), fin (tunnel).
- **Fond** : soie rouge calculée en direct, puis le phénix : œuf à l'accueil, éclosion dans « À propos », adulte à la fin.
- **À respecter** : tout mouvement se termine avant la lecture et rend l'élément à sa place exacte ; rien ne démarre avec « réduire les animations », un réglage d'animations de l'éditeur, à l'impression ou sans script. Couleurs par `var(--red)` et `var(--black)`, jamais en dur. Appareil sans carte graphique : mode léger automatique.

### D-116 — Référencement mondial, pages par service et par pays, défilement léger sur téléphone
- **Date** : 27/12/2026. **Source** : demande du propriétaire (être trouvé dans Google et par les assistants IA, partout dans le monde, sur chaque service ; défilement fluide sur téléphone, fin des mouvements « grossiers »).
- **Pages** : cinq services mis en avant (CV, portfolio, site web personnel, lettre, offres), guides choisis d'après les recherches réelles, exemples par métier, offres par pays, « À propos », « Comment ça marche », « Contact », sommaire `/guides`. Chaque page donne sa réponse en tête, en une ou deux phrases.
- **Règles** : rien de faux ni d'inventé (complète D-097) ; ce qui se paie ou n'existe pas est dit ; un texte propre à chaque pays ; un pays sous `PaysEmploi::MINIMUM` offres n'est ni dans le plan du site ni proposé aux moteurs ; un portfolio presque vide n'est pas dans le plan du site.
- **Extérieur** : IndexNow (Bing, Copilot) ne reçoit que des adresses déjà publiques, une fois par jour, seulement depuis le site en ligne, vers une adresse fixe. Aucun script extérieur n'est ajouté aux pages.
- **Téléphone** : les cartes liées au défilement sont jouées par le navigateur (`ViewTimeline`, repli par script) ; jamais de vrai site chargé dans une carte ; écrans de démonstration chargés quand la page est immobile ; bascule de 6 degrés au plus ; titres mot par mot, joués une fois.

### D-117 — Démonstrations : un film sur téléphone, l'outil vivant sur ordinateur
- **Date** : 28/12/2026. **Source** : demande du propriétaire (« ça bug quand je scrolle », accueil et page Modèles, téléphone ; garder les animations).
- **Constat** : sur un téléphone simulé (processeur ralenti 4 fois), chaque démonstration de D-058 est un éditeur entier avec d'autres pages dedans : la page se figeait de 1,5 à 2,5 s pendant le défilement.
- **Règle** : sous 760 px, la démonstration est un film du même écran (`public/img/demos/`), muet, en boucle, chargé et joué seulement à l'écran ; l'image seule avec « économie de données » ou « réduire les animations ». Ordinateur : rien ne change.
- **À respecter** : quand un écran de l'outil change d'apparence, refaire son film : `REFAIRE=1 node tools/dev/filmer-demos.mjs <écran>`. Sans film, l'écran vivant revient tout seul.

### D-118 — Vitesse : films partout, page suivante préparée avant le clic
- **Date** : 28/12/2026. **Source** : demande du propriétaire (« le site est devenu très lent », boutons longs à répondre, animations des modèles en retard).
- **Constat** (mesuré en ligne) : le serveur répond en 0,02 à 0,05 s, même à 12 demandes ensemble. Le temps se perd ailleurs : l'accueil ouvrait sur ordinateur 4 éditeurs vivants en cachette (page finie en 13 s, clics en attente) ; une carte de portfolio ne chargeait son site qu'au passage de la souris ; chaque clic paie des allers-retours réseau de 0,13 s, avec des pics de 1 à 2 s, même vers Google.
- **Films** (complète D-117) : démonstrations sur ordinateur (`<écran>-ordi`) et cartes de portfolio (`site-<modèle>`), préparés à l'approche, lancés tout de suite. Le site vivant s'ouvre toujours en grand, au clic.
- **Avant le clic** : `InjectLiveScript::avance()` donne au navigateur une liste fermée de pages à chercher dès que la souris s'arrête sur un lien ou que le doigt se pose. Jamais une page qui modifie quelque chose, compte une visite de portfolio, ouvre un compte visiteur, paie ou déconnecte.
- **Réponse au clic** : un trait avance en haut de l'écran jusqu'à la page suivante. Le voile anti « ancien affichage » n'attend plus les scripts plus de 350 ms.
- **À respecter** : nouvelle page dans la liste seulement si l'ouvrir ne change rien. Un modèle de portfolio modifié : `REFAIRE=1 node tools/dev/filmer-demos.mjs site-<modèle>`.

### D-119 — Éditeur de portfolio : modèles préparés avant le clic
- **Date** : 28/12/2026. **Source** : demande du propriétaire (« l'aperçu en direct prend trop de temps à mettre à jour quand on change de modèle »).
- **Causes** : le site du nouveau modèle n'était demandé au serveur qu'après le clic ; il attendait la fin du rendu précédent ; l'ancien site continuait ses animations, même caché ; la mise en scène du nouveau bloquait son affichage.
- **Règle** : tous les modèles disponibles sont préparés avec la saisie du moment (page au calme, ouverture de la liste, passage de la souris), deux à la fois, gardés tant que la saisie ne change pas. Au clic : aucun aller-retour, site montré d'abord, mise en scène ensuite. L'ancien site est figé dès le clic. Économie de données, réseau très lent ou téléphone : préparation seulement à l'ouverture de la liste.
- **Photo pas encore enregistrée** : envoyée une fois, puis remplacée par son adresse provisoire (en-tête `X-PH-Photo`).
- **À respecter** : tout nouveau modèle démarre sa mise en scène par `PF.pret` (`portfolio-scene.js`).

### D-120 — Liens publics : photo et modèle suivis en direct, sans rechargement
- **Date** : 28/12/2026. **Source** : demande du propriétaire (« si l'auteur change l'image ou le modèle, ça se met à jour sans le moindre rechargement »).
- **Constat** : la photo et les textes suivaient déjà ; un changement de modèle mélangeait l'ancien et le nouveau (styles sans leurs scripts), une page republiée se rechargeait.
- **Règle** : même modèle, même construction : mise à jour sur place. Autre modèle ou page republiée : la nouvelle page complète se charge dans un cadre invisible, puis passe devant en fondu ; l'ancienne est arrêtée et retirée ; adresse inchangée. Vaut pour portfolio, CV et lettre partagée.
- **Technique** : `ph_live.js` (`relais()`), empreinte du modèle `m` dans `/api/live/version`, paramètre `direct=1` (visite non recomptée). Contrôle toutes les 2 s, puis 3 s au plus quand rien ne bouge (rythme revu par D-141).

### D-121 — Portfolios des membres : page `/portfolios` ouverte à tous et référencée
- **Date** : 28/12/2026. **Source** : demande du propriétaire (« la page sociale doit être référencée », « l'accès n'a pas besoin d'authentification »).
- **Règle** : `/portfolios` montre à tous les portfolios publiés. Regarder est libre ; aimer ou publier demande un compte. Un membre connecté garde `/utilisateur/social`. Sans compte, l'ancienne adresse mène à la page publique, jamais à la connexion.
- **Bouton « Voir les portfolios »** (connexion et inscription, demande du propriétaire) : ouvre la page sociale, en visiteur si la personne n'a pas de compte (`?voir=1`). `/portfolios` reste, pour Google et les liens.
- **Référencement** : titre, description, fil d'Ariane, plan du site, `llms.txt`. Une recherche (`?q=`) est en `noindex, follow` ; une page trop loin renvoie à la première.
- **Vie privée** : le réglage du membre (page Portfolios) retire ses portfolios de la liste.

### D-122 — Pages connectées allégées : scripts et styles fixes en fichiers, pas de WebSocket
- **Date** : 28/12/2026. **Source** : décision du propriétaire (« laisse le WebSocket et optimise le temps de chargement en améliorant l'architecture »).
- **Constat** : le serveur répond en moins de 0,1 s ; le reste est le poids des pages, dont les mêmes scripts et styles revenaient à chaque visite.
- **Règle** : tout bloc `<script>` ou `<style>` d'au moins 2 000 caractères des pages `utilisateur/` et `admin/` part dans `public/blocs/<empreinte>.js|css`, gardé par le navigateur. Fabriqué **depuis le seul code source**, jamais depuis une page affichée : aucune donnée de membre ne peut y entrer.
- **Valeurs propres à la page** : les entourer de `ph_val()` ; elles restent dans la page (`PHV_…`). Une valeur non déclarée garde tout le bloc dans la page. Fichier absent : le bloc reste dans la page, rien ne casse.
- **Technique** : `App\Support\Ui\BlocsFixes`, `InjectLiveScript`, `ph_live.js` (`runScripts()` : un script après l'autre). Index refait après la réponse quand une vue change.

### D-123 — Modèles de portfolio : la page défile toute seule dans la carte
- **Date** : 28/12/2026. **Source** : demande du propriétaire (« les modèles défileront leur contenu comme si quelqu'un scrollait »). Remplace le départ au survol de D-118.
- **Règle** : page Modèles et accueil. Ordinateur : toutes les cartes visibles défilent, en boucle. Téléphone : une seule à la fois, celle du milieu. Hors de l'écran, onglet caché ou fenêtre « en grand » ouverte : pause. Économie de données, connexion 2G ou animations réduites : l'image seule.
- **Films** : `site-<modèle>.mp4` (ordinateur) et `site-<modèle>-tel.mp4` (téléphone et accueil), à refaire quand un modèle change : `REFAIRE=1 node tools/dev/filmer-demos.mjs site-<modèle> site-<modèle>-tel`.

### D-124 — Les cinq services en cartes illustrées
- **Date** : 28/12/2026. **Source** : demande du propriétaire.
- **Règle** : chaque service a sa carte de couleur avec une vraie image du produit. « À propos » : cartes sur tous les écrans. Accueil, sous l'éventail de trois cartes : cartes (texte à gauche, image à droite) sur tous les écrans ; tablette et ordinateur, deux par ligne et la dernière sur toute la largeur. Sur ordinateur, cinq boutons d'action qui ouvrent l'outil précèdent les cartes, à sa demande. Sur téléphone, « Créer mon compte gratuit » et « Voir la démonstration » viennent juste après les trois cartes.
- **Technique** : vue commune `public/_services.php`, styles `ph-services.css`.

### D-125 — Pages de référencement : exemples complets, modèles Word, signature
- **Date** : 28/12/2026. **Source** : plan en sept points validé par le propriétaire.
- **Règle** : chaque page apporte un contenu propre (aucun paragraphe répété d'un métier à l'autre, contrôlé par un test), rien n'est copié d'un autre site, aucun chiffre présenté comme une étude. Les fichiers Word sont gratuits et sans compte. Les chiffres des pages de pays sont comptés sur les annonces ouvertes. Pages signées « Malick Ismael, fondateur », avec le lien de son profil public ; aucune autre information personnelle.
- **Technique** : `MetiersDetail`, `GuidesDetail`, `ModeleWord`, `OffresVivantes`, `Auteur` ; date par page dans `Referencement::maj()`, à changer seulement quand le texte change.

### D-126 — Page publique des offres de recruteurs, après relecture
- **Date** : 28/12/2026. **Source** : plan en sept points validé par le propriétaire.
- **Règle** : une offre n'a une page publique (`/offre/{id}-{titre}`, données `JobPosting`) que si elle a été déposée par un recruteur prévenu, puis ouverte par un administrateur. Jamais pour une annonce venue d'un autre site. Le lien « postuler » donné par le recruteur est affiché avec son nom de domaine, en `nofollow ugc`.
- **Fin** : date limite dépassée, 30 jours, retrait par le recruteur ou par l'administrateur : réponse 410 et sortie du plan du site.
- **Technique** : `OffrePublique` ; `depots_offres.statut = 'page'` ; aucune migration.

### D-127 — Pied de page commun des portfolios
- **Date** : 28/12/2026. **Source** : demande du propriétaire (présentation du modèle Mack).
- **Règle** : Clair, Lima, Marron, Ras et Solo reçoivent le même pied de page (identité et réseaux, navigation, services, contact), aux couleurs et avec l'animation de chaque modèle. Il suit les couleurs choisies par le membre.
- **Technique** : `$pied()` et `$piedCss` dans `portfolio/_commun.php`.

### D-128 — Miniatures des vidéos copiées sur le site
- **Date** : 28/12/2026. **Source** : demande du propriétaire (miniatures absentes, lecture lente).
- **Règle** : l'affichage d'un portfolio n'attend aucun autre site. La miniature d'une vidéo YouTube, Instagram, TikTok, Facebook, Vimeo, Dailymotion ou Drive est copiée une fois en WebP dans `public/mini/video/`, à la première demande du navigateur, puis servie directement.
- **Sécurité** : `/miniature-video` n'accepte qu'une adresse signée par le serveur ; plateformes connues seulement, protection contre les adresses internes (`pf_safe_fetch`), taille bornée, image refaite, limite de demandes, échec retenu 10 minutes.
- **Technique** : `MiniatureVideo`, `ImageController::video`, `public/js/ph-video.js` (connexion ouverte à l'approche, vidéo déposée chargée à l'approche, miniature visible pendant le chargement du lecteur).

### D-129 — Mack, base de tous les modèles de portfolio
- **Date** : 28/12/2026. **Source** : demande du propriétaire (« je n'ai pas vu mieux ailleurs que Mack »).
- **Règle** : tous les modèles reprennent les cartes encadrées de Mack, son affichage des projets (barre de titre numérotée, mosaïque de photos, boutons) et ses polices (Instrument Serif pour les titres, Inter pour les textes). Chaque modèle garde ses couleurs, son ouverture et ses animations ; le membre peut toujours changer polices et couleurs dans le formulaire.
- **Projets** : sur ordinateur, les cartes s'empilent comme des dossiers ; les titres déjà vus restent en haut et un clic y ramène. Chaque modèle fait arriver ses cartes à sa façon : Clair (tirages posés), Lima (manège), Marron (rideau), Ras (tunnel), Solo (fenêtre), Nova (bascule), Side (glissement). Sur téléphone, les cartes se suivent sans empilement. Mack et Doree gardent leurs propres piles.
- **Technique** : `portfolio/_mack.php` (`$projetsListe`, `$projetsMack`, `$servicesMack`, `$mackProjetsCss`, `$mackCss`), `public/js/portfolio-projets.js`. Couleurs lues dans `--ac`, `--bg`, `--ink`, `--mk-c`.

### D-130 — Modèles de lettre : même règle de formule que les CV
- **Date** : 28/12/2026 — **Statut** : Active
- **Décision** : l'administrateur règle le nom, la description, la formule et le statut de chaque modèle de lettre dans Templates. Un modèle est utilisable si son prix de formule ≤ prix de la formule du propriétaire de la lettre ; contrôle côté serveur.
- **Conséquences** : réglages dans `settings.lettre_templates_reglages` ; une lettre déjà faite garde son modèle ; au moins un modèle gratuit reste actif ; formule supprimée = modèle gratuit.

### D-131 — Mise à jour en place, offre à la place d'un CV, IA arrêtée par l'administration
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demandes du propriétaire du 02/01/2027.
- **Listes en direct** : un rafraîchissement ne touche que ce qui a changé. Un élément supprimé disparaît dès la confirmation ; il revient si le serveur refuse.
- **Clés désactivées** : si une clé d'un service est enregistrée dans l'administration et qu'aucune n'est active, le service est arrêté. La clé du `.env` ne sert que si aucune clé n'est enregistrée.
- **Offre importée** : reconnue sans IA ; la personne coche les compétences qu'elle possède. Les contacts du recruteur ne vont jamais dans ses coordonnées.
- **Photos** : un document imprimé net est lu sur l'appareil avant tout appel à l'IA.
- **Alertes** : « Attaque en cours » ne compte ni les paiements, ni les retraits, ni les demandes répétées.
- **Accueil et pages publiques** : ni pastille d'installation, ni cloche. L'installation est proposée dans l'espace utilisateur.

### D-132 — Offres : un seul tri, phrase comprise sans IA, recherche par entreprise
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demandes du propriétaire du 02/01/2027 (points 20, 22 à 24, 26, 28).
- **Tri** : CV de candidats, appels d'offres, pages de site, articles, publications sans métier ne sont ni enregistrés, ni affichés, ni envoyés en alerte. Les anciennes lignes restent en base, masquées : aucune donnée supprimée.
- **Phrase** : « comptabilité aux environs de Cotonou, Calavi » est découpée sans IA, et la page dit ce qu'elle a compris. Une ville ou un pays écrit dans la phrase passe avant le pays choisi.
- **Entreprise** : « chez SUNU » cherche l'employeur ; le nom est retenu 90 jours pour les recherches de tous, sans synonymes inventés.
- **Réseaux** : chaque recherche réserve une requête à Facebook (3 requêtes ou plus) et une à Instagram (5 ou plus).
- **Limite** : la fenêtre d'explication s'ouvre à chaque recherche demandée une fois la limite atteinte, même si des offres enregistrées sont affichées.

### D-133 — Éditeurs en français, traduction réversible, suggestions par métier, IA du premier coup
- **Date** : 02/01/2027 — **Statut** : Active ; remplace en partie D-019 (l'interface de l'éditeur ne change plus de langue). **Source** : demandes du propriétaire du 02/01/2027 (points 3, 13, 29, 31, 34, 35, 37).
- **Traduction** : elle ne touche que le contenu et les titres de rubriques. Annuler, ou rechoisir la langue d'origine, remet les mots exacts. Portfolios : français et anglais seulement (traduction à faire plus tard, à la demande du propriétaire).
- **Rubriques** : toutes dépliées à l'ouverture (CV, lettre, portfolio).
- **Suggestions par métier** : affichées dès que le titre est écrit, sans IA pour un métier connu du site ; sinon une seule demande à l'IA, gardée 90 jours pour tous. Elle ne contient que l'intitulé du métier. Rien n'est ajouté sans un appui.
- **Éléments manquants** : après une lecture automatique, une fenêtre propose de préparer le profil, les compétences, les logiciels et les centres d'intérêt, ou de le faire soi-même. Le téléphone, l'e-mail et la ville ne sont jamais inventés.
- **Lettre** : un CV choisi remplit aussi le texte, composé sans IA avec les faits du CV ; les autres textes sont proposés sous le champ. Un texte déjà écrit n'est jamais remplacé.
- **IA** : une réponse illisible fait partir un autre modèle sans nouveau clic ; en mode Gratuit, le modèle qui vient de réussir est essayé avant le routeur.

### D-134 — Portfolio : témoignages et FAQ ouverts à tous les plans
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire (« au niveau de certains du formulaire de portfolio où ça demande le plan premium, enlève ces barrières »).
- **Règle** : aucune rubrique du formulaire de portfolio ne dépend du plan. Les limites qui restent sont celles des plans : nombre de portfolios, nombre de modifications, modèles payants, rédaction par l'IA.

### D-135 — Portfolio : effets à combiner, par partie ou par carte
- **Date** : 02/01/2027 — **Statut** : Active ; complète D-065. **Source** : demande du propriétaire (point 2 du 02/01/2027).
- **Choix** : dix apparitions et six effets de carte, pour tous les modèles, sur tout le site, sur une partie ou sur une seule carte (repérée par sa position). « Mélanger » propose une combinaison au hasard ; trois mélanges sont tout prêts.
- **Accès** : bouton « Effets » sous l'aperçu, et menu ⋮ de chaque rubrique du formulaire (« Effets de cette section »).
- **Règles** : l'effet choisi s'ajoute à la mise en scène du modèle sans la remplacer (propriétés CSS `translate`, `rotate`, `scale`). Rien ne reste après l'apparition. Aucun effet avec « Aucune », « réduire les animations » ou à l'impression. Sans réglage, aucun fichier n'est chargé.
- **Stockage** : `portfolios.design_config` (`effets`, `survol`), sans changement de base ; liste fermée dans `config/portfolio_design.php`.

### D-136 — Lecture des documents et adaptation : réussir du premier clic, ne garder que le vrai
- **Date** : 02/01/2027 — **Statut** : Active ; complète D-090, D-131 et D-133. **Source** : demandes du propriétaire (points 8 et 10 du 02/01/2027).
- **Photo** : lue d'abord sur l'appareil dans les trois éditeurs. Si elle est difficile, `ph-lire-photo.js` la redresse, retire les ombres, la rend plus nette et la relit ; la meilleure lecture est gardée.
- **Pendant la lecture** : fichiers et texte ne peuvent être ni retirés ni changés.
- **Panne passagère** : un seul second envoi automatique (`PHPhoto.envoyer`), jamais après un vrai refus du serveur.
- **Titres de rubriques** : environ 250 formulations de plus dans `CvTexteBrut::RUBRIQUES`.
- **Réponse de l'IA inutilisable** : un autre modèle est essayé sans nouveau clic (`AiTextService::complete`, paramètre `$valide`).
- **Fidélité** (`Services/Ai/Fidelite`) : toute phrase avec un chiffre inconnu, une exigence absente du CV ou une responsabilité que le CV ne montre pas est retirée. Une description qui perd un fait d'origine n'est pas appliquée. Les durées sont calculées depuis les dates.
- **Lettre** : elle reçoit aussi le profil, les missions, les dates, les outils et les langues du CV ; jamais e-mail, téléphone ni adresse.

### D-137 — Textes de l'interface : 14 points au moins, agrandis sur tablette, partout
- **Date** : 02/01/2027 — **Statut** : Active ; complète D-106. **Source** : demande du propriétaire (taille des textes des formulaires, puis « corrige ça partout, popup, bouton… scanne tous les endroits du site »).
- **Base** (`ph-typography.css`) : 16 points sur téléphone, 17 à 19 sur tablette (600 à 1024 px), puis l'échelle de D-106 sur ordinateur.
- **Minimum** : .875rem (14 points) au lieu de .8125rem, côté utilisateur et administrateur : pages, fenêtres, boutons, menus, étiquettes. Un bouton ou un champ sans taille écrite prend aussi 14 points.
- **Formulaires CV, portfolio et lettre** (`ph-taille-formulaires.css`) : une seule échelle pour les libellés, les aides et les champs.
- **Modèles de CV** : aucun texte sous .7rem (8,4 points imprimés). L'e-mail et les liens restent sur une seule ligne (D-095), avec une largeur comptée lettre par lettre, donc écrits plus grand.
- **Exceptions** : dessins de l'accueil (maquettes en réduction) et aperçus de documents ; étiquettes très courtes des barres du bas (D-106).
- **Libellés** : jamais coupés par « … » dans une barre d'outils. Cartes de modèles de portfolio : bouton « Voir » sur téléphone, « Aperçu » sur ordinateur.

### D-138 — Changer de modèle de CV : aperçus préparés d'avance
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire (point 40 : « ça peut prendre 5 à 6 secondes »).
- **Choix** : à l'ouverture de la liste des modèles, chaque modèle accessible est rendu avec le contenu du moment et ses polices sont chargées, deux demandes à la fois (`Studio.preview.prepare`).
- **Au clic** : rendu préparé affiché tout de suite. Sinon, la demande en cours pour l'ancien modèle est abandonnée, on n'attend plus sa fin.
- **Exactitude** : la clé est le contenu complet envoyé au serveur ; une lettre, une couleur ou un ordre changé donne une autre clé, donc un rendu périmé n'est jamais montré. Quatorze rendus gardés au plus, dans la page seulement.
- **Limites** : modèles verrouillés jamais préparés ; serveur occupé (429) : la préparation s'arrête.
- **Tailles du nom, du titre et des coordonnées** : appliquées dans l'aperçu pendant que le curseur glisse (`cv-studio:sizes`), puis confirmées par le serveur (point 41).

### D-139 — Modèles de CV : le texte saisi garde sa casse
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire (point 41 : « si j'écris en minuscules, l'aperçu devrait afficher le texte comme il est écrit »).
- **Règle** : nom, prénom, titre, postes, langues et niveaux ne sont plus mis en majuscules par le modèle. Une rubrique renommée s'affiche comme elle est écrite.
- **Gardé** : les titres d'origine des rubriques restent en majuscules dans les modèles dessinés ainsi.
- **Effet** : les CV déjà créés avec ces modèles affichent aussi la casse saisie.

### D-140 — Menu ⋮ du CV : options sans effet retirées, libellés clairs
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire (point 41 : options du menu ⋮ incompréhensibles ou inutiles, à corriger ou à retirer).
- **Retiré** : « Afficher le nom dans » et « Style de section » des informations personnelles, qu'aucun modèle ne lisait. Une valeur déjà enregistrée est conservée, sans effet.
- **Doublon** : l'interrupteur de colonne n'est plus montré quand « Emplacement… », qui choisit déjà la colonne, est disponible.
- **Libellés** : « Commencer sur une nouvelle page », « Ne pas couper entre deux pages », « Masquer dans le CV », « Couper la page après une entrée », « Mettre dans la colonne de côté ».
- **Règle** : une option n'est proposée que si elle change le CV.

### D-141 — Liens publics : contrôle toutes les 2 à 3 secondes
- **Date** : 02/01/2027 — **Statut** : Active. Modifie le rythme de D-120. **Source** : demande du propriétaire (point 4 : « il y a toujours un laps de temps avant l'actualisation » chez la personne qui a le lien).
- **Règle** : une page publique ouverte vérifie toutes les 2 secondes pendant 10 minutes, puis toutes les 3 secondes (au lieu de 4 puis 6). Onglet caché : aucune demande ; vérification dès qu'il revient.
- **Limite** : 240 demandes par minute et par adresse, inchangée.

### D-142 — Téléchargement visible partout, PDF identique à l'écran
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire (points 11 et 25).
- **Téléchargement** : le mot « Télécharger » reste écrit sur téléphone ; une lettre ouverte seule porte le bouton, sauf un brouillon hors formule.
- **PDF** : un dessin du CV utilise des formes que le PDF sait reproduire (SVG, bordures, fonds) ; pas de dégradé conique ni de masque CSS.
- **Réglages** : un modèle ne fixe jamais en dur ce que l'utilisateur peut choisir (alignement du texte).
- **Fenêtres longues** : le bouton principal reste visible en bas de la fenêtre.

### D-143 — Inscription : plans montrés d'abord, nom du plan lu dans la base, relances d'abonnement
- **Date** : 02/01/2027 — **Statut** : Active. Complète D-131. **Source** : demandes du propriétaire (points 19, 32, 44, 45).
- **Inscription** : la liste des plans s'affiche toujours avant le formulaire. Bouton « Continuer avec le plan <nom> » ; lien « Non merci, continuer mon inscription » = plan au plus petit prix.
- **Plan à 0** : donné sans paiement. **Aucun plan à 0** : le plan choisi doit être payé ; un compte qui n'a pas payé n'a aucun plan, jamais un plan payant offert. Une formule échue sans plan à 0 ne garde aucun droit payant.
- **Mots** : jamais « gratuit » pour un plan ou un compte, car des services restent payants à l'unité ; le nom vient de la base. Le bandeau « premier CV / portfolio gratuit » reste : il dépend d'un réglage de l'administration et il est exact.
- **E-mails** : fin d'abonnement (3 jours avant et après), paiement réel abandonné (après 3 heures), proposition de plan (5 et 21 jours après l'inscription) ; de 8 h à 20 h, chacun une seule fois, 48 heures entre deux rappels, désinscription possible sauf pour la fin d'abonnement.

### D-144 — Services vendus à l'unité, réglés par l'administrateur et gardés en base
- **Date** : 02/01/2027 — **Statut** : Active. Complète D-047 et D-143. **Source** : accord du propriétaire (point 45).
- **Services** : création d'un CV (1 CV, 5 modifications), création d'un portfolio (10), traduction (499 F, 3), adaptation à une offre (300 F, 3), lettre de motivation (300 F, 3). Ce sont les valeurs de départ ; prix, quantité, modifications et mise en vente se changent dans Administration → Abonnements.
- **Jamais vendus** : suggestions et analyse de l'IA, lecture de documents. Une case par plan décide s'ils sont compris.
- **Achat** : possible sans abonnement, sans limite de durée. Le contenu acheté est copié et scellé au paiement : un changement de tarif ne touche pas un achat déjà fait. Échec de l'IA : rien n'est décompté.
- **Modifications d'un document** : celles du plan pour un abonné qui a payé, celles du tarif sinon.
- **Sécurité** : prix et contenu viennent de la base, jamais du navigateur ; ils sont comparés à ce que le prestataire a réellement encaissé ; une ligne ajoutée ou changée en base ne donne aucun droit ; un achat de service ne débloque aucun CV.
- **Formulaires** : une question simple par champ, case « Sans limite », jamais de valeur codée à connaître.

### D-145 — Durée des plans à 0, fin des accès jamais payés, cases des e-mails automatiques
- **Date** : 02/01/2027 — **Statut** : Active. Complète D-143. **Source** : demandes du propriétaire du 02/01/2027.
- **Plan à 0 avec une durée** : elle commence à la création du compte ; à la fin, ses droits s'arrêtent ; un compte ne le prend qu'une fois ; il n'est jamais redonné tout seul après un abonnement terminé. **Sans limite** : il prend la suite d'un abonnement terminé, comme avant. Un compte déjà ouvert sans date de fin la garde ainsi.
- **Comptes STANDARD jamais payés** : accès gardé 30 jours, un e-mail annonce la date, puis plus aucun droit payant. Jamais appliqué à un client qui a payé, à un visiteur ou à un administrateur.
- **E-mails automatiques** : une case par sorte dans Administration → Abonnements ; décochée, rien ne part. Les codes de connexion, les reçus et les réponses du support ne sont pas concernés.

### D-146 — FedaPay encaisse directement, l'administrateur choisit la passerelle
- **Date** : 02/01/2027 — **Statut** : Active. Complète D-059, D-075, D-101. **Source** : plan validé par le propriétaire.
- **Une seule passerelle encaisse** à la fois, Moneroo ou FedaPay, choisie dans Moyens de paiement ; impossible sans la clé du mode. Changer de passerelle ne touche pas un paiement déjà commencé : sa référence (`fpl_` réel, `fps_` essai) dit chez qui le relire.
- **Page FedaPay** : aucun moyen imposé par le site ; elle affiche tous ceux ouverts sur le compte, cartes comprises. Aucun numéro ni carte ne passe par le site. Prix en XOF seulement.
- **Confiance** : ni l'adresse de retour, ni le contenu d'un message FedaPay ne valident un paiement ; signature contrôlée (5 minutes au plus), puis transaction relue chez FedaPay : montant, monnaie, mode, compte et achat comparés. Un refus de l'opérateur suivi d'un paiement réussi sur la même page est accepté ; un refus décidé par le site ne l'est jamais.
- **Retraits** : toujours avec la clé de Moneroo ; l'argent encaissé par FedaPay n'entre pas dans le montant retirable par Moneroo.
- **Clés** : clé FedaPay essayée avant d'être gardée, chiffrée, jamais renvoyée à l'écran.
- **Désactiver** : la passerelle qui encaisse peut être désactivée, après confirmation. Aucune n'encaisse alors ; les clés sont gardées et les paiements déjà lancés sont quand même relus.

### D-147 — Tout suit la taille de l'écran
- **Date** : 02/01/2027 — **Statut** : Active ; complète D-106 et D-137. **Source** : demande du propriétaire (« la taille des choses doit être fortement proportionnelle au format d'écran »).
- **Base** (`ph-typography.css`) : téléphone 16 points à 390 px, 16,8 à 430, 18 dès 490 ; tablette 17 à 19 (D-137) ; ordinateur 17 à 1280, 17,5 à 1366, 21 à 1920, 25 à 2560, 32 au plus.
- **Dimensions** : boutons, marges, espaces, icônes, menus, barres, cartes et fenêtres de l'interface sont écrits en `rem`, plus en `px` : ils grandissent avec les textes. Restent en `px` : traits de 1 px, ombres, seuils `@media`, aperçus et documents (modèles de CV, lettres, portfolios, PDF).
- **En JavaScript** : une variable comme `--header-h` est en `rem` ; la multiplier par la taille de base.
- **À respecter** : nouvelle dimension de l'interface en `rem` (`tests/cv-studio/police.php`).

### D-148 — CV, lettre et portfolio : même présentation d'éditeur
- **Date** : 02/01/2027 — **Statut** : Active ; remplace la barre sur une ligne et la rangée glissante du portfolio (D-096, D-137). **Source** : demandes du propriétaire (l'éditeur du CV est la référence).
- **Un seul endroit** : `public/css/ph-editeurs.css` (chargé en dernier) et `public/js/ph-editeurs.js`.
- **« Suggestions de l'IA »** : à côté des icônes si la place suffit, sinon seul sur sa ligne et sur toute la largeur.
- **Modèles** : mêmes vignettes, flèches sur ordinateur, molette et glisser à la souris ; sur téléphone, même feuille qui monte du bas. Une flèche ne ferme jamais la fenêtre.
- **Barre de l'aperçu** : tous les boutons visibles à toutes les largeurs, sans rien faire glisser. Ordinateur : icônes comme le CV. Sous 360 px, les sept boutons du portfolio sont des icônes seules.
- **En-tête sur téléphone** : « Traduire » seulement ; texte entier sur ordinateur.
- **Titre « Modifier mon CV » et boutons de longueur** : écriture des autres pages, taille selon l'écran.

### D-149 — Aperçus non payés : filigrane décidé par le serveur ; en-têtes des éditeurs
- **Date** : 02/01/2027 — **Statut** : Active ; étend D-069 aux portfolios et à tous les aperçus. **Source** : demandes du propriétaire.
- **Une seule règle** : `App\Services\Billing\Deblocage` (même règle que le téléchargement). L'identifiant et le modèle reçus du navigateur sont recoupés avec la base : document d'un autre, autre modèle, plan sans sceau ou modifications épuisées = filigrane.
- **Filigrane** : posé dans la page par le serveur, lisible sur fond clair et sombre. Sa garde le remet s'il est retiré, bloque copie, clic droit, impression et enregistrement, et floute l'aperçu quand on quitte la fenêtre ou appuie sur une touche de capture. Un document payé n'est jamais touché.
- **Limite assumée** : un site ne peut pas empêcher totalement une capture d'écran ; l'image capturée porte « BROUILLON ».
- **Bouton « Traduire »** : ce mot seul sur téléphone ; sur un écran plus large, la langue actuelle sur une deuxième ligne, écrite en entier (« Langue : Portugais »), jamais un code.
- **En-tête du portfolio** : comme le CV, menu « ⋮ » et bouton « Publier », qui devient « Partager » une fois en ligne. Voir ou partager sans rien changer n'utilise pas de modification.
- **Cloche** : pas d'icône de notification sur les pages de formulaire (création, modification, paiement, paramètres) ; messages et son gardés.

### D-150 — Modifications épuisées : téléchargement du CV toujours permis, blocage au choix de l'administrateur
- **Date** : 02/01/2027 — **Statut** : Active ; remplace le refus « limite » de D-036 (lot B) par un réglage décoché par défaut. **Source** : demande du propriétaire.
- **Par défaut** : un CV payé, ou compris dans un plan, se télécharge sans barrière, même après toutes ses modifications. Aucun message ne demande de payer.
- **Réglage** : « Bloquer le téléchargement quand les modifications sont épuisées », dans chaque plan et pour le CV vendu à l'unité (`telechargement_bloque`). Caché quand les modifications sont sans limite.
- **Une seule règle** : `PlanService::forUser()->cvModificationLimit` vaut 0 tant que la case n'est pas cochée.
- **Case cochée** : le serveur garde la dernière version comptée (`cv.version_payee`, `VersionPayee`) et la page publique la montre, pour que le lien ne permette pas de télécharger sans limite. Un nouveau paiement couvre la version du moment.
- **Inchangé** : paiement du CV, modèle payé, nombre de CV du plan, limites des portfolios.

### D-151 — Clés reconnaissables à leur début et leur fin ; notifications de jobespace.com seulement
- **Date** : 02/01/2027 — **Statut** : Active ; précise D-146 (« jamais renvoyée à l'écran » : jamais **entière**). **Source** : demandes du propriétaire.
- **Clés** : nom entier, puis début et quatre derniers caractères, pour OpenRouter, SerpApi et les moyens de paiement. Une clé de moins de 20 caractères (paiement) n'est pas montrée.
- **Présentation** : une ligne par clé sur toute la largeur ; nom et clé à gauche, état et boutons à droite, chiffres dessous ; sur téléphone, tout s'empile.
- **Notifications** : sur l'ancien domaine, `sw.js` est remplacé par `sw-ancien.js`, qui désinscrit l'appareil et se retire. Pages et e-mails utilisent déjà le domaine principal (D-097).

### D-152 — Alertes de chaque administrateur choisies une par une, respectées par le serveur
- **Date** : 02/01/2027 — **Statut** : Active ; complète D-108. **Source** : demande du propriétaire.
- **Cinq alertes** (`Droits::ALERTES`) : support, support par e-mail, paiements, sécurité, sécurité par e-mail. Chacune dépend d'une section : section fermée = alerte jamais envoyée, même si la case est cochée ou le formulaire falsifié.
- **Une seule règle** : `Droits::alertes()` / `Droits::destinataires()`, utilisés par la cloche, le son, les notifications du téléphone et les e-mails. Un compte bloqué ne reçoit plus rien.
- **Sans choix enregistré** : un administrateur limité reçoit support et paiements de ses sections ; un super administrateur, tout (e-mails du support seulement si personne d'autre ne s'en charge).
- **Notifications** : la page et son compteur s'ouvrent avec l'une des sections Tableau de bord, Support ou Historique des paiements ; chacun n'y lit que les siennes.
- **Montants** : jamais écrits dans le tableau de bord d'un administrateur sans « Historique des paiements ».

### D-153 — Retraits : numéro entier visible, montant relu avant l'envoi
- **Date** : 02/01/2027 — **Statut** : Active ; complète D-095. **Source** : demandes du propriétaire.
- **Numéro** : un administrateur lit ses propres numéros en entier, dans la fenêtre et dans la liste. En base, ils restent chiffrés ; un autre administrateur ne voit pas les numéros enregistrés par son collègue.
- **Fenêtre** : plein écran sur téléphone, avec le montant, le numéro et le bouton toujours visibles en bas ; sur ordinateur, la saisie à gauche et « Ce qui va partir » à droite.
- **Devise** : celle choisie sur la page, sans la redemander ; plus de boutons 25 %, moitié, tout. Le solde et les montants restent en francs CFA en base ; taper le solde affiché retire exactement le solde. Taux officiels relus quatre fois par jour (D-103 : deux).
- **Mot de passe** : demandé dans une petite fenêtre après « Retirer », à chaque retrait, même vers un numéro enregistré (D-095 ne le demandait que pour un nouveau numéro). Vérifié par le serveur ; un refus est noté au journal de sécurité. Le nom du titulaire n'est plus demandé : celui du compte sert.
- **Liste** : nom du réseau et raison du refus en clair. Pas de colonne « Montant » ni de défilement horizontal : le montant est sous le numéro.
- **Carte bancaire** : aucun des réseaux proposés ne verse vers une carte ; rien n'est affiché qui le laisse croire.

### D-154 — Numéros d'essai des retraits
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire.
- **En mode Essai**, on choisit le résultat voulu (réussi, échoué, en attente) et le numéro se remplit. Trois numéros viennent de Moneroo (« Test Moneroo », en dollars d'essai), les autres du tableau « Payout » de PawaPay, qui doit être relié à Moneroo en mode essai.
- **Jamais inventés** : FedaPay et KKiaPay ne publient pas de numéros d'essai pour les retraits ; la documentation de PayDunya n'a pas pu être lue.
- **Mode réel** : ces numéros sont refusés par le serveur, et aucun numéro d'essai n'est enregistré dans la liste.

### D-155 — Numéros d'essai des paiements
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire.
- **Page Moyens de paiement** : numéros et cartes publiés par Moneroo, KKiaPay et PawaPay, plus les deux numéros FedaPay de D-146. Une carte par numéro (icône, réseau, résultat attendu, « Copier »), sur une rangée qui défile ; un bouton par passerelle.
- **Une seule source** : `App\Support\Paiement\NumerosEssai`. Rien d'inventé : PayDunya n'apparaît pas, sa documentation n'a pas pu être lue.
- **Toujours visibles**, même si tout est en mode réel, avec la mention qu'ils ne marchent qu'en mode Essai.

### D-156 — Passerelle du retrait, visible et choisie
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire.
- **Fenêtre de retrait** : en haut, la passerelle qui enverra l'argent (icône, nom, solde) ; un appui ouvre la liste. Elle est aussi écrite dans le récapitulatif et la demande de mot de passe.
- **Moneroo seulement pour l'instant** (`SoldesPasserelles::RETRAITS`) : les autres sont montrées, non sélectionnables, avec la raison. Le serveur refuse une passerelle hors de cette liste. En ajouter une demande son envoi programmé, essayé en mode Essai, et les clés collées par le propriétaire.

### D-157 — Devise du site
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire. Remplace la partie de D-103 qui laissait les clients en francs CFA.
- **Un réglage** : Administration › Paramètres › Général, administrateur principal seulement. Il vaut pour l'accueil, les plans, les services, les pages de paiement et l'administration. Tant qu'aucun choix n'y est fait, les clients voient des francs CFA.
- **Exactitude** : la base garde la somme à payer en francs CFA ; seul le montant écrit est converti. Enregistrer un plan sans toucher à son prix ne change rien, et revenir à une devise redonne le même chiffre.
- **Prix tapés en dollar, livre, dollar canadien ou franc suisse** : retenus (`PrixSaisis`). « 15 $ » reste « 15 $ », et la somme en francs CFA suit chaque nouveau taux officiel. L'euro est à parité fixe.
- **Paiement** : toujours en francs CFA ; la somme exacte est écrite avant de payer. Les paiements déjà faits et les reçus gardent leur monnaie. Sans taux officiel récent (10 jours), tout revient en francs CFA.

### D-188 — Deuxième vérification des administrateurs
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : accord du propriétaire (« Oui, ajoute-la »), table `cles_admin` comprise.
- **Règle** : un mot de passe d'administrateur ne suffit plus. Trois moyens : l'appareil (clé d'accès : empreinte, visage ou code, valable seulement sur la vraie adresse du site), un code par e-mail, huit codes de secours à usage unique. Vaut pour toutes les portes : mot de passe, Google, Facebook, « se souvenir de moi ».
- **Jamais enfermé dehors** : elle s'active quand l'administrateur a recopié un code reçu par e-mail. Avant, elle est proposée à chaque connexion avec « Plus tard ». Dernier recours, depuis le serveur : `php artisan ph:double-admin <e-mail>`.
- **Durée** : 12 heures par appareil. Retraits, clés de paiement, droits et comptes des administrateurs, mot de passe : confirmation de moins de 10 minutes, dans une petite fenêtre ; l'action repart ensuite seule.
- **Sécurité** : défi au hasard à usage unique (5 min), adresse, site, présence et signature contrôlés (`App\Support\Securite\CleAcces`, openssl, aucune bibliothèque) ; codes hachés ; 8 essais par 30 minutes, 6 e-mails par heure ; l'appareil du titulaire passe même quand un pirate a épuisé les essais. Changer de mot de passe ferme les autres appareils.
- **Limite connue** : qui possède à la fois la boîte e-mail et le mot de passe entre encore. La boîte doit avoir sa propre double vérification.

### D-187 — Essais de mots de passe et de codes
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire (force brute, limites par adresse IP et par e-mail visibles au centre de commandement).
- **Compteurs** (`EssaisConnexion`) : centre de commandement, Sécurité, 24 heures, par adresse IP et par e-mail visé, avec la limite touchée. L'e-mail est toujours masqué ; aucun mot de passe n'est noté.
- **Attaques réparties** : alerte si un compte est visé depuis cinq adresses en 30 minutes, ou si un même mot de passe est essayé sur dix comptes en une heure. Une adresse qui essaie dix comptes est bloquée une heure, sauf si un client s'en sert.
- **Le titulaire n'est jamais enfermé dehors** : un appareil déjà connecté à ce compte a son propre compteur. Son témoin chiffré n'ouvre rien : le mot de passe reste demandé.

### D-186 — Exemples écrits dans les champs
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire.
- **Règle** : jamais une vraie personne, jamais un exemple de développeur. Portfolio : une personne inventée différente à chaque ouverture (`Exemples`). CV : commerce et gestion, traduits dans toutes les langues du CV Studio.
- **CV montré en exemple** (aperçus de modèles, accueil, page Modèles) : un seul, `Ecrans::cvFictif`, responsable commercial. Après l'avoir modifié, refaire les images `cv-*` de `public/img/galerie` et `accueil`, et les films (`filmer-demos.mjs cv cv-ordi`).

### D-185 — Validation des offres des recruteurs
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire (liens pièges). Remplace la publication directe des offres sans signe d'arnaque.
- **Règle** : une offre déposée sur `/publier-une-offre` attend toujours l'accord d'un administrateur. Avant : invisible, aucun profil montré au recruteur, aucune alerte aux candidats.
- **Prévenir** : e-mail et notification aux administrateurs chargés des offres, cochables un par un (D-152) ; dix e-mails par heure au plus.
- **Liens** : `LiensSuspects` lit les adresses sans les ouvrir (raccourcis, noms imités, téléchargements, messageries). Ils sont écrits mais jamais cliquables dans l'e-mail et l'administration.
- **Même offre renvoyée** : aucun nouveau lien privé. Avant, renvoyer la même offre donnait le droit de la retirer et de contacter des candidats.

### D-184 — Diffusion personnalisée
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire.
- **Règle** : `{prénom}`, `{nom}` et `{nom complet}` dans le titre ou le message deviennent ceux de chaque destinataire (e-mail et notification). Le premier mot du nom du compte est le prénom. Sans nom (ou nom tiré de l'adresse e-mail) : « Salut {prénom}, » devient « Salut, ». Des boutons insèrent ces repères et l'aperçu montre le résultat.

### D-183 — E-mail « J'aime »
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire (« une manière de les faire revenir »).
- **Règle** : le propriétaire d'un portfolio aimé reçoit un e-mail signé, avec un bouton vers ses notifications. Dix minutes d'attente, un par jour au plus, entre 8 h et 20 h, rien si la notification est déjà lue. Le prénom n'est écrit que s'il ressemble à un prénom.
- **Anti-indésirables** : même modèle que les autres (version texte, désinscription en un clic, un seul bouton). Chacun peut le couper dans Paramètres, l'administrateur dans Abonnements › e-mails automatiques.
- **Signature** : un test refuse tout e-mail du site qui ne passerait pas par le modèle signé (D-114).

### D-182 — Écriture des montants
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire.
- **Règle** : francs CFA, euro et franc suisse « 12 500 000 FCFA », « 12 500,50 € » ; dollar, livre et dollar canadien « $12,500.50 », « £… », « CA$… ». Une seule écriture côté serveur (`Devises::ecrire`) et une côté page (`phMonnaie`). L'espace entre les milliers est l'espace insécable normale : la fine ne se voyait presque pas. Les sommes gardées en base et les calculs ne changent pas.

### D-181 — Boutons des fenêtres
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire.
- **Règle** : en bas d'une fenêtre, les boutons couvrent toute la largeur, à parts égales : deux, moitié-moitié ; trois, un tiers chacun. La règle est écrite une seule fois, dans `ph-polices.css` : une nouvelle fenêtre y ajoute son pied au lieu d'inventer ses tailles.

### D-180 — CV déjà adapté
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire.
- **Règle** : dans « Adapter mon CV », les CV déjà adaptés à cette offre sont montrés en haut, avec une coche ; un appui les ouvre. Les autres se choisissent en dessous. Dès six CV, un champ cherche dans tous les CV de la personne (nom, poste). Seule la liste défile : les boutons restent fixes en bas.
- **Mémoire** : liste `offres` dans `cv.section_config` (30 dernières), sans nouvelle colonne. Les adaptations faites avant cette version ne sont pas connues.

### D-179 — Informations tirées des CV
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire.
- **Règle** : un centre d'intérêt n'est pas une compétence, un pays n'est pas une ville, « domaine de » ou « stage en » ne font pas partie d'un métier. Les profils déjà enregistrés sont corrigés à la lecture, sans écriture. Le CV lui-même n'est jamais modifié (D-139).

### D-178 — Pays du compte et langue des offres
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire.
- **Pays** : rempli à l'inscription ou à la connexion, affiché dans Paramètres, jamais modifiable par la personne ; le serveur ignore un pays envoyé. L'administration peut le corriger.
- **« Pour vous »** : offres de son pays et des pays de même langue ; une offre à distance est jugée sur la langue de son texte. Un pays d'une autre langue n'apparaît que si la personne l'a cherché ou choisi (180 derniers jours). Pays inconnu : rien n'est retiré.
- **« Tous les pays »** : rien n'est caché ; les pays de sa langue passent d'abord.

### D-177 — Alertes de sécurité
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire.
- **Règle** : les robots qui cherchent au hasard des fichiers d'autres logiciels sont refusés et notés, sans alerte. Une alerte dit l'adresse, ce qui a été tenté, combien de fois, et s'il y a quelque chose à faire. Le blocage automatique ne change pas.

### D-176 — Compatibilité avec le profil
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire.
- **Règle** : la liste montre « Adapter mon CV » et « Voir l'annonce », à parts égales. La fenêtre de l'offre donne une note sur 100 et ses raisons : métier, compétences, expérience, niveau, langues, lieu. Ce que l'annonce ne dit pas compte comme un doute, et la note le précise. Sans CV, une invitation à en créer un remplace la note.
- **« Partager » (D-174)** se trouve dans cette fenêtre et sur la page publique. L'administration peut copier le lien de chaque offre.

### D-175 — Notifications : historique non supprimable
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire.
- **Règle** : le bouton, sa fenêtre et l'adresse serveur sont retirés (celle-ci effaçait aussi les visites qui servent aux statistiques). Les notifications partent seules après 30 jours.

### D-174 — Partager une offre
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire (« amener les gens à utiliser la plateforme »).
- **Règle** : bouton « Partager » sur chaque offre : copier le lien, WhatsApp, Facebook, LinkedIn, Telegram, X, e-mail, autres applications. Le lien ouvre `/emploi/{id}-{titre}` : résumé, « Voir l'offre et postuler », « Adapter mon CV », puis six autres offres proches avec les mêmes boutons.
- **Accord avec D-126** : la page n'est jamais proposée aux moteurs de recherche ; d'un autre site elle ne montre qu'un extrait et sa source ; e-mails et téléphones ne s'y lisent pas. Une offre déposée non relue s'ouvre sur la plateforme, sans page publique ; relue, elle garde sa page `/offre/…`.
- **Arrivée par un lien** : l'offre s'ouvre tout de suite, sans fenêtre d'invitation ni de limite par-dessus.

### D-173 — Adapter son CV depuis une offre
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande 76 du propriétaire.
- **Règle** : chaque offre a « Adapter mon CV ». La fenêtre propose les CV de la personne (le dernier déjà choisi), un fichier ou une photo, et dit ce que coûte l'adaptation. « Continuer » ouvre le formulaire avec l'offre choisie ; un fichier ou une photo y est lu sans nouveau clic.
- **Coût** : inchangé (D-144). Rien n'est compté avant l'appui sur « Adapter ».
- **Fichier** : gardé sur l'appareil entre les deux pages, effacé dès qu'il est repris, jamais après 30 minutes. Nombre de CV atteint : dit dans la fenêtre, sans proposer d'import.

### D-172 — Traductions gardées, cache nettoyé
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande 9 du propriétaire (coût le plus bas, meilleure performance).
- **Traductions** : ce qui a été traduit pour une personne est gardé 7 jours, chiffré, par langue, jamais partagé. Après une correction, seuls les textes changés partent à l'IA ; après une panne au milieu, seule la suite. Vaut pour les CV et les lettres.
- **Espace disque** : chaque nuit, `MenageCache` retire du cache en fichiers les entrées dont la date est dépassée, et rien d'autre.

### D-171 — Recherche écrite comme on parle, suite
- **Date** : 02/01/2027 — **Statut** : Active ; complète D-132. **Source** : demande 23 du propriétaire.
- **Règle** : les façons de parler (« quelque chose dans », « besoin de », « j'ai une licence en », « avec 2 ans d'expérience », « i am looking for ») sont retirées avant la recherche ; un quartier connu devient sa ville (Godomey : Abomey-Calavi ; Akpakpa : Cotonou). Sans IA, donc immédiat et sans coût. Un nom de métier court n'est jamais modifié.

### D-170 — Confirmation de paiement refusée
- **Date** : 02/01/2027 — **Statut** : Active ; complète D-131. **Source** : demande 23 (« attaque en cours » affiché pendant un paiement).
- **Constat** : une signature de paiement refusée comptait comme une attaque. Or elle vient le plus souvent de la vraie passerelle, quand la clé de signature n'est plus la bonne, et son adresse pouvait être bloquée automatiquement.
- **Règle** : ce n'est plus une attaque et l'adresse n'est jamais bloquée seule. La confirmation reste refusée, et une alerte demande de vérifier la clé de signature.

### D-169 — Notifications égales pour tous
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande 44 du propriétaire.
- **Constat** : huit comptes sur douze abonnés n'avaient plus aucun appareil relié. Un appareil ne sert qu'au dernier compte qui l'a activé (confidentialité), et un abonnement expiré ou fait avec une ancienne clé n'était pas remplacé.
- **Règle** : l'ancien abonnement est remplacé tout seul, l'adresse renouvelée par le navigateur est enregistrée aussitôt. Dans Paramètres, « Cet appareil » dit si les notifications arrivent, pourquoi sinon, et envoie un essai (vers un appareil du compte seulement).

### D-168 — « Ce que je cherche » et l'historique
- **Date** : 02/01/2027 — **Statut** : Active ; complète D-051. **Source** : demande 43 du propriétaire.
- **Historique** : chaque recherche a sa croix, dans la liste et dans « Ce que je cherche ». Retirée, elle ne sert plus à choisir les offres ; un métier venu d'un CV reste.
- **Réglages** : ce que la personne retire ne revient pas quand elle change un CV, sauf si elle l'écrit ou le cherche de nouveau. Les compétences de tous les CV comptent (40 au plus ; 30 CV lus), les 8 plus fréquentes lancent les recherches.
- **Invitation** : s'il manque le métier, la ville ou trois compétences, une fenêtre explique pourquoi, une fois tous les 4 jours au plus, jamais par-dessus une autre.

### D-167 — La case d'abord, partout, sans réponse recopiée

- **Date** : 02/01/2027 (demande n° 75). Complète D-100, D-110, D-166.
- **Google et Facebook** : la page envoie la réponse de la case, le serveur la contrôle, puis seulement la page de Google ou de Facebook s'ouvre. Un lien ouvert directement revient à la connexion ou à l'inscription.
- **Contre la fraude** : une réponse obtenue sur une autre page ou un autre site est refusée ; une réponse déjà utilisée ne passe qu'avec exactement le même envoi, pendant une minute (double clic) ; la case du site est limitée à 40 réponses par adresse en dix minutes. Chaque refus est noté dans le centre de commandement.
- **Limite connue** : aucun service n'arrête tous les robots. Les limites d'essais restent la deuxième barrière.

### D-166 — Case « Je ne suis pas un robot » : jamais de passage sans contrôle

- **Date** : 02/01/2027 (demande n° 75). Remplace « le formulaire passe » de D-100.
- **Décision** : Cloudflare en panne, réponse illisible ou clé secrète refusée : l'envoi est refusé une fois et la case du site (D-110) est affichée à la place. Personne n'est enfermé dehors, personne ne passe sans contrôle.
- **Portée** : administrateurs et utilisateurs se connectent par la même page, donc avec le même contrôle ; aussi l'inscription (étape 2) et le mot de passe oublié.

### D-165 — Clé désactivée, clé jamais appelée

- **Date** : 02/01/2027 (demande n° 74).
- **Décision** : les clés IA sont relues en base à chaque demande. Une clé désactivée est écartée aussitôt, même par une tâche déjà commencée ; la clé du `.env` ne prend pas le relais. Même règle pour la recherche d'offres et la lecture des soldes. Seul le bouton « Tester », appuyé par l'administrateur, interroge une clé désactivée.
- **Paiements** : un moyen désactivé n'encaisse plus rien. Comme prévu par D-146, sa clé sert encore à relire un paiement déjà commencé (le client a pu payer) et aux retraits demandés par l'administrateur.

### D-164 — La recherche d'offres continue seule

- **Date** : 02/01/2027 (demande n° 43).
- **Décision** : une recherche par métier qui finit avec moins de 5 offres passe une fois au niveau suivant sans clic (métiers proches, pays entier, autres réseaux). Les limites du plan s'appliquent. Cette suite n'est pas comptée comme une insatisfaction. La recherche du soir reprend d'abord, et plus souvent, les recherches mal servies.

### D-163 — Suivre une personne, mesurer ce qu'elle vit

- **Date** : 02/01/2027 (demande n° 17).
- **Décision** : dans le centre de commandement (droit « Centre de commandement »), chercher une personne montre ses pages, recherches, analyses, documents et paiements dans l'ordre. Le fil des pages est gardé 30 jours dans le cache (200 pages), jamais dans la base ; il ne contient que des adresses de page et des temps de réponse.
- **Réussite des analyses** : plusieurs modèles essayés à la suite pour une même demande comptent pour une seule demande. Le pourcentage est celui que la personne a vécu.
- **Onglet « Recherches d'offres »** : offres par recherche, recherches vides ou relancées, apport de chaque réseau, travail de la tâche planifiée. Rien n'y bloque qui que ce soit.

### D-162 — Assistant du site

- **Date** : 02/01/2027 (demande n° 18, confirmée par l'utilisateur : le support n'est pas remplacé).
- **Décision** : « Assistant » est une option du menu Aide, avec Visite guidée et Guide (choix de l'utilisateur). L'icône de support ne change pas, reste seule et ouvre le support. Sur téléphone : « Menu » › compte › « Aide » › « Assistant », en plein écran.
- **Coût** : une question du guide reçoit sa réponse écrite, sans IA ; une question déjà posée, la réponse gardée un jour ; sinon une seule demande courte avec les passages utiles du guide. 40 demandes à l'IA par personne et par jour. Sans IA : l'explication la plus proche du guide et un bouton vers l'équipe.
- **Sécurité** : ni nom, ni e-mail, ni document envoyés ; aucune question enregistrée ; les liens sont choisis par le site parmi ses pages ; la réponse est affichée comme du texte.

### D-161 — Suggestions dans tout le formulaire

- **Date** : 02/01/2027 (demande n° 3 de la liste).
- **Décision** : dès que le métier est écrit, des puces à toucher apparaissent aussi sous Langues, Diplômes et, pour un portfolio, Points forts, Services et Questions fréquentes. Rien n'est ajouté sans un appui. Services et diplômes : une seule demande à l'IA par métier, gardée 90 jours pour tout le monde ; le reste ne coûte rien.
- **Témoignages** : jamais de faux avis (D-097). Un message prêt permet d'en demander un vrai à un client (WhatsApp ou copie).
- **Repérage** : les zones avec « Suggestions de l'IA » sont reconnues par leur bloc (`dyn-projet-1`), plus par un attribut `oninput` : sa suppression les avait fait disparaître de cinq parties du portfolio.

### D-160 — Guide illustré et visite guidée
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demandes 5 et 7 du propriétaire.
- **Guide** : page publique `/guide` (pied de page, menu « Aide » à la place de « Aide et questions fréquentes »). Chaque écran en photo, version ordinateur et version téléphone, éléments encerclés et numérotés, explication par numéro, tableau « Quoi écrire dans chaque champ », recherche, questions fréquentes.
- **Photos** : compte entièrement fictif de la base locale, jamais celui d'une vraie personne. `tools/dev/photographier-guide.mjs` refait les photos et mesure la place des cercles ; textes dans `resources/guide/guide.json`. Un élément absent de la photo n'est pas expliqué dessous. À relancer quand un écran change.
- **Visite guidée** : bulle blanche à pointe, sans « Sauter le tour » (la croix ferme) ; une visite par page, et chaque étape doit trouver son élément.
- **Offres** : « Ce que je cherche » est un vrai onglet. Les centres d'intérêt du CV ne sont jamais repris comme compétences.

### D-159 — Parcours des inscrits
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande 18 du propriétaire.
- **Règle** : onglet « Parcours » du centre de commandement, paiements réels par défaut, essais à part. Étapes : inscrit, document commencé, terminé, paiement commencé, payé. Comptes sans inscription et administrateurs exclus.
- **Abandon** : un achat jamais abouti compte une fois, même après plusieurs essais. Payé ensuite, ou ouvert depuis moins de 30 minutes, n'est pas un abandon. La raison de la passerelle est montrée mot pour mot.
- **Document laissé** : ni téléchargé ni publié, plus touché depuis un jour, avec la part déjà remplie. Lecture seule.

### D-158 — Retraits : réponse de la passerelle, mot pour mot
- **Date** : 02/01/2027 — **Statut** : Active. **Source** : demande du propriétaire (« tout doit être le reflet de la passerelle »).
- **Constat** : Moneroo a répondu « success » avec, dans la même réponse, un message d'échec de la passerelle. Le site affichait « Réussi ». Le message vert d'envoi laissait aussi croire à un succès.
- **Règle** : « accepté par Moneroo » n'est jamais annoncé comme réussi. La fenêtre relit le retrait jusqu'à la réponse de la passerelle, puis montre le résultat et son message tel quel, suivi d'une explication simple.
- **Réponse contradictoire** : « Échoué » en mode Essai, « À vérifier » en réel (la somme reste sortie du solde tant que personne n'a contrôlé).
