# État actuel du projet

> Document permanent. Dernière mise à jour : **12/12/2026**.
> Repères : ✅ vérifié (code lu ou exécution, date indiquée) · 🔎 déduit · ❓ à vérifier · 📄 affirmé par un document existant, non revérifié.
> Règle : un test n'est marqué « réussi » que s'il a été **exécuté** ; sinon on indique « non exécuté » et le dernier résultat **annoncé** par la documentation.

---

## 1. Environnement de cette copie

| Point | Constat | Statut |
|---|---|---|
| Emplacement | copie de travail locale `D:\MACK` (Windows 11), dépôt Git relié à `github.com/Malick650/portfoliohub` ; fins de ligne LF (`core.autocrlf=false`) | ✅ (12/12/2026) |
| PHP / Node | PHP 8.4.8 CLI (`gd` activé le 12/12/2026 ; certificats `C:\php\cacert.pem`), Node 24.22.3 (mis à jour le 12/12/2026), npm 11.19.1 ; Git 2.56.1, GitHub CLI 2.106.1 ; pas de `bash` | ✅ |
| Dépendances PHP | `vendor/` présent (Laravel 12.71.0) | ✅ |
| Dépendances JS | `node_modules/` installé (`npm install`) dont `jsdom` **31.2.0** (dépendance de développement figée ; exige Node 22.22+ ou 24.15+) ; le script d'installation d'`esbuild` est bloqué par npm 11 mais `esbuild` fonctionne ; `puppeteer-core`, `@sparticuz/chromium` absents (scénarios Chrome non lançables) | ✅ (12/12/2026) |
| `.env` | configuration **de production** : `APP_ENV=production`, `APP_DEBUG=false`, base MariaDB sur alwaysdata, `PH_AUTO_HEAL=true`, `APP_KEY`, mot de passe base, `LEGACY_APP_SECRET`, secrets Google / Facebook, clé OpenRouter et mot de passe SMTP **remplis** | ✅ (lu le 12/12/2026, valeurs secrètes masquées) |
| `.env` — valeurs vides | `APP_URL`, `MONEROO_LIVE_KEY`, `MONEROO_SANDBOX_KEY`, `MONEROO_WEBHOOK_SECRET`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`, `LEGACY_SITE_PATH`, `LEGACY_SECRETS_FILE`, `LEGACY_UPLOADS_PATH` | ✅ |
| Journaux | `storage/logs/` contient des journaux **venant du serveur de production** (chemins du compte d'hébergement), du 24/11 au 12/12/2026 ; exclus de GitHub | ✅ |

⚠️ Conséquence : démarrer Laravel ici avec le `.env` tel quel se connecte à la base de production. Lecture libre, écriture dans un plan validé (`DECISIONS.md` D-031) ; tests isolés (D-028).

### Base de production (contrôle en lecture seule du 12/12/2026)

| Point | Constat | Statut |
|---|---|---|
| Accès depuis le poste local | fonctionne avec les coordonnées du `.env` | ✅ |
| Droits du compte | lecture, écriture et migrations possibles depuis le poste local (D-031) ; détail des droits dans la note privée `docs/prive/PRODUCTION.md` | ✅ (`SHOW GRANTS`, sans écriture) |
| Serveur | MariaDB 11.4 ; `sql_mode` strict (`ONLY_FULL_GROUP_BY`, `STRICT_TRANS_TABLES`…) — d'où l'assouplissement temporaire fait par `Runtime` pour les scripts hérités | ✅ |
| Tables | 37 tables, dont les 12 tables critiques de `DatabaseHealer`, `lettres`, `sessions`, `cache`, `cv_relance_log`, `portfolio_relance_log` | ✅ |
| Migrations | 36 exécutées (dernier lot n° 4) = les 36 fichiers de `database/migrations/` ; aucune en attente, aucune inconnue | ✅ |
| Colonnes récentes | `cv.section_config`, `cv.design_config`, `cv.doc_name`, `support_messages.attachments`, `users.remember_token` présentes | ✅ |

🔎 Le **schéma** de production correspond à cette copie ; cela ne prouve pas que les **fichiers PHP** déployés sont identiques (P-06, P-07).
⚠️ Depuis le lot B (12/12/2026), une 37e migration existe : `2026_12_12_000001_add_download_tracking_to_cv` (colonnes `cv.telecharge_le` et `cv.modele_paye_id`, additives, NULL par défaut). Elle sera appliquée **automatiquement en production au premier chargement après le déploiement** (D-006). Vérification possible avant : `php artisan migrate --pretend` (D-031).

---

## 2. Fonctionnalités existantes

Statut « code présent » = ✅ fichiers, routes et services constatés. « Fonctionnement » = ce qui a été testé, et par qui.

| Domaine | Fonctionnalités | Code présent | Fonctionnement |
|---|---|---|---|
| Pages publiques | accueil (démonstrations animées des offres, du CV, du portfolio et de la lettre : les vrais écrans dans des iframes, D-057, D-058 ; tarifs), CGU, confidentialité, mentions légales, aperçus de modèles de portfolio et de CV, 404, maintenance | ✅ (scripts `pub_*`) | 📄 testé par requêtes HTTP (`MIGRATION_STATUS.md`) ; accueil vérifié au navigateur (ordinateur et téléphone, 21/12/2026) |
| Authentification | connexion (anti-énumération, limites), inscription avec OTP par e-mail, mot de passe oublié par OTP, Google / Facebook selon la documentation officielle avec page « Confirmer » (D-061), déconnexion POST | ✅ `Auth/*Controller` | 📄 testé hors services réels (`tests/cv-studio/oauth.php`, fournisseurs simulés) ; ❓ Google, Facebook et SMTP jamais testés en réel |
| Corrections v63 (D-063) | limites de recherche par abonnement, CV adapté à une offre et sur une page, traduction des lettres, mise en forme et IA du portfolio, notifications sur l'appareil, paiement « Annulé » / « Relancer », reçu PDF ; détail : `NOTES_V63.md` | ✅ | ✅ tests 26/12/2026 (PHP 2366/0, JS 13/13), pages ouvertes sur le site local ; ❓ paiement réel, notification sur téléphone, éditeurs sur de vraies données |
| Application installable | installation du site comme une application (Android, ordinateur, iPhone par « Sur l'écran d'accueil »), page « Pas de connexion », bouton et entrées de menu « Installer l'application » (D-062) | ✅ `ApplicationController`, `public/sw.js`, `public/js/ph-installer.js` | 📄 testé (`application.php`, `application.test.cjs`, Chrome sans fenêtre : installable, programme d'arrière-plan actif, page hors ligne) ; ❓ installation réelle sur téléphone à faire en production (HTTPS) |
| Personnalisation du portfolio, identité de la plateforme | barre de réglages sous l'aperçu, cinq modèles refaits (D-065) ; logo, réseaux sociaux, « Suivez-nous », paramètres en onglets (D-066) | ✅ `PortfolioDesign`, `Plateforme` | 📄 testé (`portfolio_design.php`, `portfolio-formulaire.test.cjs`, Chrome sans fenêtre sur le site local) ; ❓ vrai téléphone |
| Portfolios | liste comme « Mes CV » (Cartes / Grille / Liste, menu ⋮ : renommer, supprimer, D-051), éditeur disposé comme le CV (menus ⋮ des sections, aperçu en direct du vrai modèle à droite, sans barre latérale, D-052 ; formulaire seul à défiler, barre « Modèles » sous l'aperçu, vidéos par lien seulement, D-053 ; titres de section fixes, « ← Portfolio » et nom au centre, D-054 ; annuler / rétablir, langue en liste seule, plus de « Prévisualiser », D-055), enregistrement, médias, vérification du lien, 12 modèles, page publique en direct, formulaires contact / newsletter, likes, statistiques de visite | ✅ | 📄 |
| CV (CV Studio) | liste « Mes CV » (grille / liste), éditeur avec aperçu en direct, 9 modèles, design (police, espacement, couleurs, mise en page, tailles de l'en-tête : nom, titre, coordonnées, D-049), sections et options, rubriques ajoutées, signature, photo, import de fichier par IA, suggestions IA, traduction, 24 langues, partage, duplication, publication, impression / téléchargement | ✅ | ✅ tests PHP exécutés le 12/12/2026 : nettoyage, design, texte enrichi, libellés, traductions, IA simulée, liste des CV réussis ; options de sections et alignement **non vérifiés** sur ce poste (P-16) ; 📄 scénarios navigateur annoncés réussis |
| Lettres de motivation | liste, éditeur avec aperçu, modèles, assistant IA, création depuis un CV ou une offre, partage, impression | ✅ | ✅ tests PHP « Lettres » exécutés le 12/12/2026, sauf le groupe « photo téléversée » interrompu par l'absence de GD (P-15) |
| Utilisation sans compte | compte visiteur temporaire : CV, portfolio, lettres et offres sans inscription ; compte demandé pour télécharger, partager, IA, paiement ; travail rattaché à l'inscription ou à la connexion ; purge à 30 jours (D-040) | ✅ `App\Support\Visiteur`, `StartVisitor`, `VisitorLimits`, `ph-guest.js` | ✅ 13/12/2026 : tests PHP « Comptes visiteurs » ; site local : CV et lettre créés sans compte, téléchargement → fenêtre, inscription (CV conservé) et connexion (lettre rattachée) |
| Collaborateurs | partage d'un CV / portfolio / lettre avec niveau d'accès | ✅ `CollaboratorController` | 📄 |
| Abonnements et paiements | paiement par Moneroo ou directement par FedaPay, au choix de l'administrateur (D-146, pas encore essayé avec une vraie clé) ; services vendus à l'unité, réglables dans Abonnements (D-144) ; durée d'un plan à 0 respectée, cases des e-mails automatiques (D-145) ; plans montrés avant l'inscription, noms et prix lus dans la base, relances par e-mail (D-143) ; plans BASIC / STANDARD / PREMIUM, paiement abonnement / portfolio / CV par Moneroo ; lecture réelle chez Moneroo à chaque étape (retour, suivi, webhook signé, relance toutes les 5 min) : montant payé frais compris, frais, moyen réel, numéro masqué, enregistrés avant l'activation ; contrôles avant activation ; reprise après la croix, retour à la page d'origine ; historiques utilisateur et administrateur détaillés et en direct ; rattrapage des anciens paiements en lecture seule (D-059) ; numéro complet, statut brut Moneroo, volet de détail sobre, soldes communs, retraits Moneroo réparés (2xx, `/verify`, webhook `payout.*`, erreurs techniques détaillées), boutons verrouillés et anti-doublon (D-060) | ✅ `PaymentService`, `MonerooClient`, `MonerooPaiement`, `MonerooRetraits`, `Soldes`, `RetraitSuivi`, `ph-paiement.js`, `ph-tx-volet.js` | ✅ 20/12/2026 : 149 tests PHP, 49 jsdom, site local avec faux Moneroo (paiements et retraits) au format réel, 35 + 52 tests d'attaque ; ❓ jamais avec le vrai service (retraits jamais essayés en réel) |
| Plan conseillé avant de payer à l'unité | fenêtre qui compare le prix d'un CV ou d'un portfolio au plan le moins cher qui le couvre, bilan dans Administration › Abonnements (D-098) | ✅ `Billing/ConseilAbonnement.php` | ✅ local |
| Assistant du site | menu Aide, guide puis IA (D-162) | ✅ `Services/Aide/Assistant`, `ph-chat.js` | ✅ 02/01/2027, local sans IA |
| Suivi d'une personne, bilan des recherches | centre de commandement (D-163) | ✅ `Commande/Suivi`, `Commande/Recherches` | ✅ 02/01/2027, local |
| Guide et visite guidée | page publique `/guide` en images, visite guidée par page (D-160) | ✅ `Services/Aide/GuideUtilisation`, `ph-visite.js` | ✅ 02/01/2027, local |
| Référencement | 28 exemples de CV complets, modèles Word à télécharger, guides avec films, offres par pays comptées, page publique d'une offre de recruteur après relecture (D-125, D-126) | ✅ `Services/Seo` | ✅ local ; rendu des fichiers dans Word non vérifié |
| Offres : adapter et partager | « Adapter mon CV » et « Partager » sur chaque offre, page partagée avec offres voisines (D-173, D-174) | ✅ `OffrePartagee`, `ph-adapter-cv.js` | ✅ local ; photo sur vrai téléphone et aperçu des réseaux non vérifiés |
| Offres : compatibilité, langue du pays, CV déjà adaptés | note sur 100 dans la fenêtre, offres dans la langue du pays du compte, CV déjà adaptés marqués et recherche parmi les CV (D-176 à D-180) | ✅ `Classement/Compatibilite`, `Classement/LangueOffres` | ✅ 02/01/2027, local |
| Offres d'emploi | mention légale « offres recherchées sur Internet » (CGU art. 6, D-052), « Vos recherches » seulement sur demande ; import horaire de flux, consultation, actions utilisateur ; **détecteur d'opportunités** (lots 1 à 6 et corrections, D-041 à D-048, D-050, D-051 : recherches récentes complètes (métier, ville, pays, type), « Ce que je cherche » revu : chaque « Rechercher » va un palier plus loin) : chasses en file d'attente, suivi en direct, « Chercher plus loin », historique des recherches et recommandations « D'après vos recherches » ; lectures gratuites des sites d'emploi du pays (JSON-LD, ATS, ReliefWeb), sources découvertes et promues ; groupes Facebook appris (F3), mots déclencheurs appris par pays, IA des publications, anti-arnaque complet ; chaînes Telegram lues gratuitement (t.me/s), éclaireur IA ; profil de recherche appris et modifiable (« Ce que je cherche »), « Pour vous » classé pour la personne avec raisons, « Nouveau depuis ta dernière visite » ; alertes groupées, dépôt d'offres sans compte (`/publier-une-offre`) et mise en relation anonyme, réception WhatsApp de l'administrateur (passerelle Cloud), onglet « Détecteur » de l'administration avec ses sous-onglets, référentiel des intitulés et « métiers qui recrutent », offres d'actualité seulement, images et PDF WhatsApp, pont QR ; droits par plan (IA, lettres, traductions, recherche en direct, alertes) | ✅ `jobs.php`, `cron_job_import`, `app/Services/Opportunites/` | ✅ 326 tests PHP du détecteur, des droits des plans et de la recherche par pays / ville (19/12/2026) ; chasse réelle « comptable · Togo » en local : 29 offres ; lecture réelle des pages de liste connues en local (plusieurs sites répondent 403 au robot : lus par Google seulement) ; site local : chasses lancées et suivies, file traitée sans appel facturé ; ❓ chasse réelle avec SerpApi non lancée en local |
| Notifications, support, statistiques, page sociale, paramètres du compte | | ✅ | 📄 |
| Relances | relances CV et portfolio (tâches horaires) | ✅ | ❓ cron serveur non vérifiable |
| Administration | tableau de bord, utilisateurs, portfolios / CV, modèles, abonnements, moyens de paiement, retraits, diffusion d'e-mails, support, notifications, offres, paramètres, historique des paiements | ✅ 63 routes héritées | 📄 test de fumée (42 API) ; ❓ refonte annoncée « pas encore faite » |
| Temps réel | PH_LIVE, couche React, liens publics en direct | ✅ | 📄 15 scénarios jsdom (`tests/ui/ui.js`) annoncés |
| Auto-réparation | base, migrations, données essentielles, reprise des fichiers de l'ancien site | ✅ | 📄 |

### Fonctionnalités annoncées comme non terminées (📄)
- CV Studio : « Adapter mon CV à une offre d'emploi » (bouton seul), panneau d'administration du studio, relecture des traductions par des locuteurs natifs (`CV_STUDIO.md` § 11).
- Lettres : interface traduite, PDF produit par le serveur, fusion de deux onglets, alignement par paragraphe (`LETTRES.md` § 9).
- Administration : refonte (temps réel, sécurité) (`MIGRATION_STATUS.md` v57–v58).
- Design system : boutons `.phb` à généraliser page par page (`DESIGN_SYSTEM.md`).
- Question ouverte Q-001 (bouton ⟳), voir `DECISIONS.md`.

---

## 3. Éléments sensibles (à manipuler avec précaution)

| Élément | Pourquoi | Référence |
|---|---|---|
| `.env` et copie locale | pointe vers la base de production ; contient de vrais secrets | D-007, D-028 |
| `database/migrations/` | toute migration déposée est appliquée automatiquement en production | D-005, D-006 |
| `public/uploads/` et `uploads/` | fichiers des utilisateurs ; jamais remplacés ni vidés | D-008 |
| `app/Support/Legacy/Runtime.php` et `shims.php` | font tourner 91 scripts hérités ; une erreur casse une grande partie du site | D-004 |
| `bootstrap/app.php` | ordre des middlewares, exceptions CSRF, pages 404 / 419 | D-010 |
| `routes/admin_legacy.php` | généré ; chaque route doit garder `can.admin:<rubrique>` | D-011 |
| `resources/views/user/cv-editor.php`, `portfolio-editor.php` | tests qui découpent leur code entre des repères | `ARCHITECTURE.md` § 6 |
| `public/js/cv-studio/` | ordre de chargement fixe, bus d'événements | D-016 |
| `public/js/ph-react.js` | fichier compilé livré ; le recompiler après toute modification des sources React | D-002 |
| `moyens_paiements` (clés chiffrées), `APP_KEY`, `LEGACY_APP_SECRET` | changer la clé rend les clés de paiement illisibles | D-007 |
| `SecurityHeaders` (CSP) | un service externe non listé est bloqué | D-012 |

---

## 4. Tests disponibles

| Suite | Commande | Prérequis | Dernier résultat **exécuté** | Dernier résultat **annoncé** (📄) |
|---|---|---|---|---|
| PHP CV Studio / lettres / support / menu | `.\tools\dev\tests.ps1 -Php` (ou `php tests/cv-studio/run.php [filtre]` avec la base isolée) | `vendor/` ; base isolée (fait par le script) ; IA simulée | **12/12/2026, poste Windows : 1301 réussis, 0 échoué** (126 s) — identique à la vérification GitHub sous Linux | « PHP 345 » (v58) |
| jsdom (unitaires) | `npm run test:js [-- <mot>]` ou `.\tools\dev\tests.ps1 -Js` (12 fichiers ; 20/12/2026 : 12/12) | `npm install` | **12/12/2026, poste (jsdom 31.2.0) : 10 fichiers réussis, 0 en échec** | 5 fichiers (v58) |
| Chrome réel (banc) | `node tests/cv-studio/e2e/browser/server.cjs` puis `node …/<scénario>.cjs` ; tout : `bash …/run-all.sh` | `puppeteer-core` + `@sparticuz/chromium` sur `NODE_PATH`, `bash` pour `run-all.sh` | **non exécuté** (dépendances et bash absents) | tous les scénarios réussis selon `tests/cv-studio/e2e/README.md` (ex. `cvlist` 142/142, `tabbar` 320/320, `letter-editor` 193/193) |
| Clic aperçu → champ (9 modèles) | `php tests/cv-studio/e2e/render.php <modèle>` puis `node tests/cv-studio/e2e/click-target.cjs` | idem Chrome ; écrit dans `/tmp/e2e` (chemin Unix) | **non exécuté** | 81 réussis, 0 échoué |
| Interface admin / stats (jsdom) | `BASE=… COOKIE=… node tests/ui/ui.js` | serveur lancé + cookies de session ; `jsdom@24` | **non exécuté** (exige un serveur et une base) | 15 scénarios |
| Vérification automatique GitHub (Linux) | `.github/workflows/tests.yml` (à chaque envoi sur `main` et chaque demande de fusion) : tests PHP (PHP 8.4, `gd`, SQLite en mémoire) + `npm ci` / `npm run test:js` (Node 24, jsdom 31.2.0) | dépôt GitHub | **12/12/2026, `main` `6bd4287` : VERTE** (PHP 1301 / 0, JavaScript 10 / 10). Exécution précédente sur `a5f2c9e` rouge (P-20, résolu). | — |
| Site local, bout en bout (D-037) | `.\tools\dev\site-local.ps1` puis navigateur intégré, comptes de test | base locale importée de la production | **12/12/2026 (copie de la production, 88 utilisateurs, 47 CV)** : migration du lot B appliquée automatiquement sans toucher aux données ; connexion compte gratuit ; création d'un CV par enregistrement automatique (« Enregistré », adresse mise à jour) ; Télécharger → recommandations exactes → « Débloquer le téléchargement » (formule gratuite, CV non payé) ; bandeau de limite affiché puis **disparu sans rechargement** après passage en Premium (lot C) ; Télécharger en Premium → autorisé, CV publié avec modèle payé, premier téléchargement non compté ; page publique OK. Non testés : paiement Moneroo réel, Google, e-mails réels. | — |
| Tokenisation des modèles de CV | `node tools/cv-studio/tokenize-templates.mjs --check` | Node | **non exécuté** | « rendu identique pixel à pixel » (v54) |

🔎 Les scénarios Chrome valident les scripts et les modèles **sans base ni session** : ils ne prouvent pas l'enregistrement réel en base (limite reconnue par `tests/cv-studio/e2e/README.md`).
🔎 Plusieurs scripts de test utilisent des chemins Unix (`/tmp/pt`, `/tmp/e2e`, `cp`) : ils ont été écrits pour Linux et devront être adaptés pour Windows.

---

## 5. Problèmes repérés

| # | Problème | Statut | Détail |
|---|---|---|---|
| P-01 | Le `.env` local est celui de la production | ✅ constaté | Connexion locale à la production autorisée en lecture et en écriture, écritures dans un plan validé (D-031). Risque restant : lancer par erreur une commande qui écrit (migrations via `php artisan serve` ou `ph:heal`). Tests : isolement D-028. |
| P-22 | Les chasses du détecteur dépendent de la tâche cron | 🔎 19/12/2026 | Sur alwaysdata, la file `opportunites` est traitée par `schedule:run` (chaque minute) ou juste après la réponse si `fastcgi_finish_request` existe. Sans tâche cron active, une chasse reste « en attente » puis s'arrête après 5 minutes (motif `delai`). À vérifier après la mise en ligne. **26/12/2026 (D-086)** : la page des offres fait avancer la file elle-même ; la tâche planifiée reste nécessaire pour la recherche du soir quand personne ne visite le site. |
| P-23 | La base du `.env` local n'est pas celle du site en ligne | 🔎 19/12/2026 | base du poste n'a que 43 migrations (dernière du 13/12/2026) et aucune table du détecteur : le site en ligne utilise une autre base (son propre `.env`). Vérifier aussi la tâche cron `schedule:run` sur alwaysdata. Depuis D-101 (27/12/2026), les vrais soldes FedaPay et PawaPay s'affichent à côté. |
| P-24 | Offres sans poste déjà en base | 🔎 19/12/2026 | Avant D-050, le pipeline gardait des titres sans poste (« null », « 🔥 Postulez ici 👉 lien », « Recrutement Togo : CV santé ») : ils ne sont plus acceptés, mais ceux déjà enregistrés restent visibles tant qu'aucun nettoyage n'est décidé. |
| P-25 | Textes non traduits dans 18 langues | ✅ constaté le 26/12/2026 (tests) | 2448 textes, soit environ 136 par langue : `resources/cv-i18n/ui/12.php` et `13.php` n'ont que l'espagnol, l'allemand, le portugais et l'italien (l'anglais est complet aussi). Le test fixe ce nombre comme maximum (`RETARD_I18N` dans `tests/cv-studio/run.php`) : le baisser à chaque traduction ajoutée. |
| P-26 | Notifications sur l'appareil impossibles sur le site local Windows | ✅ constaté le 26/12/2026 | `/api/push/cle` répond 500 : PHP pour Windows ne trouve pas `openssl.cnf`. La création de clé réussit avec `OPENSSL_CONF=C:/php/extras/ssl/openssl.cnf`. À vérifier en ligne (Linux) après la mise en production. |
| P-27 | Version de Laravel | ✅ **corrigé le 26/12/2026** | `vendor/` mis à jour (12.78.0), versions verrouillées par `composer.lock`. `vendor/` est à remplacer sur le serveur à cette livraison. |
| P-28 | Suppression d'un compte et paiements | 🔎 26/12/2026 | Supprimer un compte efface aussi ses paiements : l'historique comptable est perdu. À décider par le propriétaire. |
| P-29 | Composer sans vérification TLS sur le poste | ✅ constaté le 26/12/2026 | Réglage global `disable-tls` du poste. Les bibliothèques installées ont été comparées à un téléchargement vérifié : identiques. À remettre à la normale : `composer config -g disable-tls false`. |
| P-30 | Compte d'IA gratuit | 🔎 27/12/2026 (D-090) | 50 demandes par jour pour tout le site. Au-delà, les imports, l'adaptation et la lettre utilisent la lecture sans IA. Un crédit OpenRouter de 10 $ porte la limite à 1000. |
| P-31 | Portfolio : description remplacée par le titre | ✅ **corrigé le 27/12/2026** (D-095) | L'agrandissement des champs longs trompait l'enregistrement. En production, lecture seule : un seul élément touché, à réécrire par son auteur. |
| P-32 | Tâche planifiée absente en production | ✅ constaté le 27/12/2026 (lecture seule) | 193 tâches en attente depuis le 20/12. À ajouter chez l'hébergeur : `* * * * * php /chemin/artisan schedule:run`. |
| P-33 | Outil de construction `esbuild` signalé par GitHub | 🔎 27/12/2026 | Développement seulement, absent du site en ligne. |
| P-34 | Images de connexion et d'inscription | ✅ constaté le 27/12/2026 | Elles montrent l'ancienne adresse alwaysdata : à refaire après le changement de domaine. |
| P-35 | Témoignages de l'accueil | ✅ 28/12/2026 | Les trois avis n'étaient pas réels : retirés de l'accueil et du pied de page. |
| P-36 | Alertes et relances sans tâche planifiée | ✅ constaté le 27/12/2026 | Même cause que P-32 : sans elle, aucune alerte de sécurité ne part. |
| P-37 | CV dont le modèle a changé après paiement : impossible de payer | ✅ corrigé le 27/12/2026 | Le téléchargement renvoyait vers la page de paiement, qui affichait « Déjà enregistré ». La page suit maintenant la même règle que le service de paiement (D-036). |
| P-17 | Accès à la base de production à durcir | ✅ constaté le 12/12/2026 | Droits et ouverture réseau du compte de base plus larges que nécessaire ; détail et pistes dans la note privée `docs/prive/PRODUCTION.md` (non publiée). À décider par le propriétaire. |
| P-02 | De vrais secrets se trouvent dans la copie locale (et donc dans le paquet livré s'il est zippé avec le `.env`) | ✅ constaté | `SECURITY.md` recommande déjà de changer les secrets qui ont circulé hors du serveur. ❓ Vérifier si le paquet distribué contient ce `.env`. |
| P-03 | Webhook Moneroo désactivé | ✅ constaté | `MONEROO_WEBHOOK_SECRET` vide → le webhook répond 503 ; un paiement n'est pris en compte que si le client revient sur le site. |
| P-22 | Changement manuel du statut d'un paiement dans l'administration | ✅ **corrigé le 26/12/2026** (D-075) | Script et adresse supprimés : seul Moneroo fait foi. |
| P-23 | Solde retirable calculé, pas lu chez Moneroo | 🔎 20/12/2026 (D-060) | Moneroo ne publie pas d'API de solde : le retirable est calculé (achats reçus vérifiés − retraits). Les frais de retrait éventuels de Moneroo ne sont pas connus d'avance ; un retrait refusé pour solde insuffisant affiche l'erreur exacte de Moneroo. Comparer de temps en temps avec le tableau de bord Moneroo. |
| P-04 | Clés Moneroo absentes du `.env` | ✅ constaté | Normal si elles sont lisibles en base (chiffrées) ; ❓ état réel non vérifiable sans `php artisan ph:keys` contre la production (non lancé, D-028). |
| P-05 | `APP_URL` vide | ✅ constaté | 🔎 `APP_URL` (constante) est calculé depuis la requête en web ; en ligne de commande (tâches planifiées, e-mails de relance) il retombe sur la valeur par défaut de `config/app.php`. ❓ Vérifier les liens des e-mails envoyés par les tâches planifiées. |
| P-06 | Erreurs dans les journaux de production du 12/12/2026 | ✅ constaté (journaux) | `Call to undefined method LetterContent::fullName()` (3×, 08:47), `Undefined array key "page"` (LetterTemplates, 08:48), `Class "App\Support\Cv\CvDesign" not found` (09:17). 🔎 Le code actuel définit bien `LetterContent::fullName()` et lit `page` avec repli : ces erreurs correspondent probablement à un **dépôt partiel** de fichiers sur le serveur (versions mélangées). ❓ Vérifier que le serveur a la même version que cette copie. |
| P-07 | Erreurs plus anciennes dans les journaux | ✅ constaté (journaux) | 07/12 : `Invalid route action: MonerooWebhookController` (3×) — le code actuel a bien `__invoke` ; `array_merge()` dans `LoadConfiguration` (configuration en cache invalide ?) ; `Class "App\Support\Cv\CvColor" not found`. `laravel.log` : `No application encryption key has been specified` (26×), base SQLite introuvable, classes Symfony Finder introuvables. 🔎 Mêmes symptômes de dépôts incomplets ou d'une installation initiale sans `APP_KEY`. ❓ |
| P-08 | Contradiction documentaire : `SUPPORT_PAGE.md` demande `php artisan migrate` | 🔎 | Les migrations en attente sont appliquées automatiquement (D-006). Question Q-002. |
| P-09 | Contradiction documentaire corrigée | ✅ | L'ancienne version d'`ARCHITECTURE.md` affirmait « pas de SQL brut » ; faux pour les scripts hérités (PDO préparé). Corrigé le 12/12/2026. |
| P-10 | Tests non reproductibles sur ce poste | ✅ résolu le 12/12/2026 (sauf Chrome) | Tests PHP et JavaScript désormais lançables en local avec les mêmes résultats que GitHub (`tools/dev/tests.ps1`). Restent non lançables : scénarios Chrome (puppeteer, chemins Unix, `bash`). |
| P-21 | Droit de suppression de dépôts encore accordé à GitHub CLI | ✅ constaté le 12/12/2026 | Ajouté pour supprimer les 4 anciens dépôts. À retirer (moindre privilège) : `gh auth refresh -h github.com --remove-scopes delete_repo` (autorisation par code par le propriétaire). |
| P-11 | Pas de gestion de versions | ✅ résolu le 12/12/2026 | Dépôt **public** `github.com/Malick650/portfoliohub`, version `v1.0.0` (commit `a5f2c9e`), `main` = `6bd4287` après fusion de la demande n° 1 ; vérification automatique verte ; protections GitHub actives (détection de secrets à l'envoi, alertes de dépendances). Organisation : D-033, D-034. |
| P-18 | Pas de `composer.lock` | ✅ constaté le 12/12/2026 | Les versions exactes des dépendances ne sont pas figées : `vendor/` local contient Laravel 12.71.0, alors que la vérification automatique sur GitHub a installé **Laravel 12.77.0** (constaté le 12/12/2026). Ce qui est testé n'est donc pas exactement ce qui est déployé. À décider : générer et versionner un `composer.lock` aligné sur `vendor/`. |
| P-19 | Certificats https invalides sur le poste | ✅ résolu le 12/12/2026 | `SSL_CERT_FILE=C:\php\cacert.pem` pointait vers un fichier absent et `php.ini` contenait `openssl.cafile="C:\chemin\vers\cacert.pem"` (exemple jamais remplacé). Correctif : `C:\php\cacert.pem` = copie du paquet de certificats de Git ; `openssl.cafile` et `curl.cainfo` pointent dessus ; ligne d'exemple neutralisée. Vérifié : PHP (flux et curl) et GitHub CLI en https sans contournement. À refaire si le fichier devient trop ancien (copier à nouveau `C:\Program Files\Git\ucrt64\etc\ssl\certs\ca-bundle.crt`). |
| P-20 | 2 fichiers de tests JavaScript en échec | ✅ résolu le 12/12/2026 | Cause : limites de **jsdom 24**, pas un défaut du site. (1) `situation.test.cjs` : dans jsdom 24 à 26, le *setter* redéfini par `Object.defineProperty` sur un `<select>` n'est jamais appelé (prouvé par un essai isolé ; corrigé à partir de jsdom 29). (2) `secopts.test.cjs` (sauts de page) : passe avec jsdom 31 et échoue avec 24 à 29, code identique → 🔎 autre limite de jsdom, corrigée entre 29 et 31 ; le scénario Chrome réel `sections.cjs` couvre la fonction (📄 12/12 réussis). Correctif : `jsdom` 31.2.0, Node 24 en local et sur GitHub. |
| P-16 | Tests de rendu non portables sous Windows | ✅ résolu le 12/12/2026 | La configuration JSON passée à `render_cfg.php` est maintenant encodée en base64 (préfixe `b64:`) par `tests/cv-studio/run.php` ; `escapeshellarg()` sous Windows ne l'abîme plus. Le JSON brut reste accepté (banc navigateur). |
| P-13 | `exit()` natif dans 3 scripts hérités | ✅ **corrigé le 12/12/2026** | `app/Legacy/user_cv_preview.php`, `user_cv_print.php`, `user_portfolio_preview.php` faisaient `exit('Erreur : ' . $e->getMessage())` dans leur `catch (Exception)` : arrêt du processus hors de Laravel et message technique affiché au visiteur. Second défaut découvert pendant la correction : leur `abort(404)` (CV / portfolio introuvable ou d'un autre utilisateur) était **dans** le `try`, donc attrapé et changé en erreur 500 « Erreur : ». Désormais : exception HTTP relancée (vraie page 404), autres erreurs journalisées (`Log::error`), statut 500 et message générique par `ph_exit()`. Vérifié par 24 contrôles (voir `JOURNAL.md`). Aucun autre script de `app/Legacy/` ne combine `abort()` et un `catch` qui l'entoure. |
| P-14 | Script hérité orphelin — **résolu le 12/12/2026 : fichier supprimé** | ✅ constaté (code) | `app/Legacy/user_portfolio_preview.php` n'est appelé par aucune route ni aucun fichier de `app/`. 🔎 Probablement le reste de l'ancien `portfolio_preview.php` « non repris » (`MIGRATION_STATUS.md`). À supprimer ou à relier, sur décision. |
| P-12 | Démarrage de Laravel lent quand la base est injoignable | ✅ constaté et mesuré le 12/12/2026 | Avec une base MariaDB injoignable, un démarrage en ligne de commande a pris plus de 60 s : chaque connexion refusée coûte environ 3,1 s sur ce poste, et le code lit la base dès le démarrage (`AppServiceProvider::boot()` → `Setting::platformName()`, `app_tagline`) puis à chaque `Setting::value()` (l'échec n'est pas mis en cache). Avec SQLite en mémoire : 5,6 s. 🔎 En production, une panne de la base rendrait donc chaque page très lente avant d'afficher la page d'assistance. |
| P-15 | Extension PHP `gd` absente du poste local | ✅ résolu le 12/12/2026 | `extension=gd` activée dans `C:\php\php.ini` (sauvegarde : `php.ini.bak-20261212`). Le code de production utilise GD (`LetterApiController`, photo des lettres) : ❓ vérifier que `gd` est actif sur alwaysdata. |
| P-38 | Passage à l'heure d'été et base de production | 🔎 27/12/2026 (D-112) | La base est à l'heure de Paris et le site écrit en heure universelle. Dans les colonnes `timestamp` (CV, lettres, messages du support…), une date du 28/03/2027 entre 2 h et 3 h n'existe pas à Paris : enregistrement peut-être refusé pendant cette heure. À essayer en local avant mars. |

---

## 6. Points qui restent à vérifier (❓)

- Version des **fichiers** réellement déployés sur alwaysdata et cohérence avec cette copie (P-06, P-07) ; le schéma de la base, lui, correspond (contrôle du 12/12/2026).
- État des clés Moneroo en base (P-04) : vérifiable par `php artisan ph:keys` (lecture et déchiffrement, n'affiche jamais une clé entière), non lancé à ce jour.
- Activation de la tâche cron `schedule:run` sur l'hébergement.
- Fonctionnement réel de Moneroo (paiement, webhook, retraits), OAuth, SMTP, OpenRouter, import des flux d'offres.
- Affichage réel dans un navigateur des pages reprises telles quelles (« non contrôlé visuellement », `MIGRATION_STATUS.md`).
- Moteur PH_LIVE (`app/Support/Legacy/ph_live.js`) : non relu en détail lors de la revue du 12/12/2026.
