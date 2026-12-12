# État actuel du projet

> Document permanent. Dernière mise à jour : **12/12/2026**.
> Repères : ✅ vérifié (code lu ou exécution, date indiquée) · 🔎 déduit · ❓ à vérifier · 📄 affirmé par un document existant, non revérifié.
> Règle : un test n'est marqué « réussi » que s'il a été **exécuté** ; sinon on indique « non exécuté » et le dernier résultat **annoncé** par la documentation.

---

## 1. Environnement de cette copie

| Point | Constat | Statut |
|---|---|---|
| Emplacement | copie de travail locale `D:\MACK` (Windows 11), **pas un dépôt git** | ✅ |
| PHP / Node | PHP 8.4.8 CLI, Node 24.13.1, npm 11.8.0 ; pas de `bash` | ✅ |
| Dépendances PHP | `vendor/` présent (Laravel 12.71.0) | ✅ |
| Dépendances JS | pas de `node_modules/` ; `jsdom`, `puppeteer-core`, `@sparticuz/chromium` absents (ni en local ni en global) | ✅ |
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
🔎 Une mise en production de cette copie ne déclenchera aucune migration (aucune en attente au 12/12/2026), tant qu'aucune nouvelle migration n'est ajoutée.

---

## 2. Fonctionnalités existantes

Statut « code présent » = ✅ fichiers, routes et services constatés. « Fonctionnement » = ce qui a été testé, et par qui.

| Domaine | Fonctionnalités | Code présent | Fonctionnement |
|---|---|---|---|
| Pages publiques | accueil, CGU, confidentialité, mentions légales, aperçus de modèles de portfolio et de CV, 404, maintenance | ✅ (scripts `pub_*`) | 📄 testé par requêtes HTTP (`MIGRATION_STATUS.md`) ; ❓ affichage navigateur non contrôlé |
| Authentification | connexion (anti-énumération, limites), inscription avec OTP par e-mail, mot de passe oublié par OTP, OAuth Google / Facebook, déconnexion POST | ✅ `Auth/*Controller` | 📄 testé hors services réels ; ❓ OAuth et SMTP jamais testés en réel |
| Portfolios | éditeur, enregistrement, médias, vérification du lien, 12 modèles, page publique en direct, formulaires contact / newsletter, likes, statistiques de visite | ✅ | 📄 |
| CV (CV Studio) | liste « Mes CV » (grille / liste), éditeur avec aperçu en direct, 9 modèles, design (police, espacement, couleurs, mise en page), sections et options, rubriques ajoutées, signature, photo, import de fichier par IA, suggestions IA, traduction, 24 langues, partage, duplication, publication, impression / téléchargement | ✅ | ✅ tests PHP exécutés le 12/12/2026 : nettoyage, design, texte enrichi, libellés, traductions, IA simulée, liste des CV réussis ; options de sections et alignement **non vérifiés** sur ce poste (P-16) ; 📄 scénarios navigateur annoncés réussis |
| Lettres de motivation | liste, éditeur avec aperçu, modèles, assistant IA, création depuis un CV ou une offre, partage, impression | ✅ | ✅ tests PHP « Lettres » exécutés le 12/12/2026, sauf le groupe « photo téléversée » interrompu par l'absence de GD (P-15) |
| Collaborateurs | partage d'un CV / portfolio / lettre avec niveau d'accès | ✅ `CollaboratorController` | 📄 |
| Abonnements et paiements | plans BASIC / STANDARD / PREMIUM, paiement abonnement / portfolio / CV par Moneroo, vérification au retour, webhook signé, transactions | ✅ `PaymentService`, `MonerooClient` | 📄 testé avec un faux serveur Moneroo ; ❓ jamais avec le vrai service |
| Offres d'emploi | import horaire de flux, consultation, actions utilisateur | ✅ `jobs.php`, `cron_job_import` | ❓ import réel des flux non testé |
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
| PHP CV Studio / lettres / support / menu | `php tests/cv-studio/run.php [filtre]` | `vendor/` ; **isoler la base** (D-028) ; aucune base réelle (SQLite en mémoire pour les cas qui en ont besoin) ; IA simulée par `Http::fake()` | **12/12/2026, Windows, base SQLite en mémoire (D-028) : 1075 réussis, 163 échoués, 161 s.** Échecs tous liés au poste (voir P-15, P-16) : 2 exceptions `imagecreatetruecolor()` (GD absent) ; 161 vérifications de rendu par sous-processus `render_cfg.php` dont la configuration JSON est abîmée par `escapeshellarg()` sous Windows. Les fonctions couvertes par ces 163 vérifications (options de sections, alignement des rubriques, photo des lettres) restent **non vérifiées** sur ce poste. | « PHP 345 » (v58) |
| jsdom (unitaires) | `node tests/cv-studio/js/<nom>.test.cjs` (10 fichiers) | `jsdom` sur `NODE_PATH` | **non exécuté** (jsdom absent) | 5 fichiers (v58) ; 10 fichiers présents aujourd'hui |
| Chrome réel (banc) | `node tests/cv-studio/e2e/browser/server.cjs` puis `node …/<scénario>.cjs` ; tout : `bash …/run-all.sh` | `puppeteer-core` + `@sparticuz/chromium` sur `NODE_PATH`, `bash` pour `run-all.sh` | **non exécuté** (dépendances et bash absents) | tous les scénarios réussis selon `tests/cv-studio/e2e/README.md` (ex. `cvlist` 142/142, `tabbar` 320/320, `letter-editor` 193/193) |
| Clic aperçu → champ (9 modèles) | `php tests/cv-studio/e2e/render.php <modèle>` puis `node tests/cv-studio/e2e/click-target.cjs` | idem Chrome ; écrit dans `/tmp/e2e` (chemin Unix) | **non exécuté** | 81 réussis, 0 échoué |
| Interface admin / stats (jsdom) | `BASE=… COOKIE=… node tests/ui/ui.js` | serveur lancé + cookies de session ; `jsdom@24` | **non exécuté** (exige un serveur et une base) | 15 scénarios |
| Vérification automatique GitHub (Linux) | `.github/workflows/tests.yml` (à chaque envoi sur `main` et chaque demande de fusion) : tests PHP (PHP 8.4, `gd`, SQLite en mémoire) + 10 tests jsdom (jsdom 24.1.3, Node 20) | dépôt GitHub | **12/12/2026, exécution n° 48970938148 (commit `a5f2c9e`) : ROUGE.** Tests PHP : **1301 réussis, 0 échoué** (Laravel 12.77.0 installé par Composer, voir P-18). Tests JavaScript : 8 fichiers sur 10 entièrement réussis ; `secopts.test.cjs` : 3 échecs puis arrêt sur erreur ; `situation.test.cjs` : 24 réussis, 6 échoués (voir P-20). | — |
| Tokenisation des modèles de CV | `node tools/cv-studio/tokenize-templates.mjs --check` | Node | **non exécuté** | « rendu identique pixel à pixel » (v54) |

🔎 Les scénarios Chrome valident les scripts et les modèles **sans base ni session** : ils ne prouvent pas l'enregistrement réel en base (limite reconnue par `tests/cv-studio/e2e/README.md`).
🔎 Plusieurs scripts de test utilisent des chemins Unix (`/tmp/pt`, `/tmp/e2e`, `cp`) : ils ont été écrits pour Linux et devront être adaptés pour Windows.

---

## 5. Problèmes repérés

| # | Problème | Statut | Détail |
|---|---|---|---|
| P-01 | Le `.env` local est celui de la production | ✅ constaté | Connexion locale à la production autorisée en lecture et en écriture, écritures dans un plan validé (D-031). Risque restant : lancer par erreur une commande qui écrit (migrations via `php artisan serve` ou `ph:heal`). Tests : isolement D-028. |
| P-17 | Accès à la base de production à durcir | ✅ constaté le 12/12/2026 | Droits et ouverture réseau du compte de base plus larges que nécessaire ; détail et pistes dans la note privée `docs/prive/PRODUCTION.md` (non publiée). À décider par le propriétaire. |
| P-02 | De vrais secrets se trouvent dans la copie locale (et donc dans le paquet livré s'il est zippé avec le `.env`) | ✅ constaté | `SECURITY.md` recommande déjà de changer les secrets qui ont circulé hors du serveur. ❓ Vérifier si le paquet distribué contient ce `.env`. |
| P-03 | Webhook Moneroo désactivé | ✅ constaté | `MONEROO_WEBHOOK_SECRET` vide → le webhook répond 503 ; un paiement n'est pris en compte que si le client revient sur le site. |
| P-04 | Clés Moneroo absentes du `.env` | ✅ constaté | Normal si elles sont lisibles en base (chiffrées) ; ❓ état réel non vérifiable sans `php artisan ph:keys` contre la production (non lancé, D-028). |
| P-05 | `APP_URL` vide | ✅ constaté | 🔎 `APP_URL` (constante) est calculé depuis la requête en web ; en ligne de commande (tâches planifiées, e-mails de relance) il retombe sur la valeur par défaut de `config/app.php`. ❓ Vérifier les liens des e-mails envoyés par les tâches planifiées. |
| P-06 | Erreurs dans les journaux de production du 12/12/2026 | ✅ constaté (journaux) | `Call to undefined method LetterContent::fullName()` (3×, 08:47), `Undefined array key "page"` (LetterTemplates, 08:48), `Class "App\Support\Cv\CvDesign" not found` (09:17). 🔎 Le code actuel définit bien `LetterContent::fullName()` et lit `page` avec repli : ces erreurs correspondent probablement à un **dépôt partiel** de fichiers sur le serveur (versions mélangées). ❓ Vérifier que le serveur a la même version que cette copie. |
| P-07 | Erreurs plus anciennes dans les journaux | ✅ constaté (journaux) | 07/12 : `Invalid route action: MonerooWebhookController` (3×) — le code actuel a bien `__invoke` ; `array_merge()` dans `LoadConfiguration` (configuration en cache invalide ?) ; `Class "App\Support\Cv\CvColor" not found`. `laravel.log` : `No application encryption key has been specified` (26×), base SQLite introuvable, classes Symfony Finder introuvables. 🔎 Mêmes symptômes de dépôts incomplets ou d'une installation initiale sans `APP_KEY`. ❓ |
| P-08 | Contradiction documentaire : `SUPPORT_PAGE.md` demande `php artisan migrate` | 🔎 | Les migrations en attente sont appliquées automatiquement (D-006). Question Q-002. |
| P-09 | Contradiction documentaire corrigée | ✅ | L'ancienne version d'`ARCHITECTURE.md` affirmait « pas de SQL brut » ; faux pour les scripts hérités (PDO préparé). Corrigé le 12/12/2026. |
| P-10 | Tests non reproductibles sur ce poste | ✅ constaté | Tests JS et navigateur : dépendances absentes, chemins Unix, `bash` requis. |
| P-11 | Pas de gestion de versions | ✅ résolu le 12/12/2026 (dépôt encore privé) | Dépôt GitHub `Malick650/portfoliohub` créé **en privé**, premier commit `a5f2c9e` (575 fichiers) envoyé sur `main`. Passage en public et étiquette `v1.0.0` en attente : la vérification automatique est rouge (P-20). Organisation : D-033. |
| P-18 | Pas de `composer.lock` | ✅ constaté le 12/12/2026 | Les versions exactes des dépendances ne sont pas figées : `vendor/` local contient Laravel 12.71.0, alors que la vérification automatique sur GitHub a installé **Laravel 12.77.0** (constaté le 12/12/2026). Ce qui est testé n'est donc pas exactement ce qui est déployé. À décider : générer et versionner un `composer.lock` aligné sur `vendor/`. |
| P-19 | Variable `SSL_CERT_FILE` invalide sur le poste | ✅ constaté le 12/12/2026 | Variable utilisateur Windows `SSL_CERT_FILE=C:\php\cacert.pem`, fichier **inexistant** : GitHub CLI (et tout outil qui la lit) refuse alors tous les sites https (« certificate signed by unknown authority »). Contournement appliqué : la neutraliser pour la commande (`$env:SSL_CERT_FILE = $null`). Git n'est pas touché (il utilise le magasin Windows, `schannel`). 🔎 Elle peut aussi gêner PHP en local (appels https). Correction définitive (supprimer la variable ou créer le fichier) : décision du propriétaire, non faite. |
| P-20 | 2 fichiers de tests JavaScript en échec sur GitHub | ✅ constaté le 12/12/2026 | `tests/cv-studio/js/secopts.test.cjs` (partie 4 « sauts de page dans le formulaire » : la ligne de saut n'est pas insérée, puis erreur `Cannot read properties of null (reading 'dispatchEvent')` ligne 201) et `situation.test.cjs` (6 vérifications « écritures programmatiques » de la situation matrimoniale : `select.value = …` depuis le code). ❓ Cause non déterminée : test devenu périmé après une évolution du code, ou vrai défaut (sauts de page, import IA / annuler-refaire de la situation matrimoniale). Version jsdom identique à celle d'origine (24). Bloque le passage du dépôt en public (D-033). |
| P-16 | Tests de rendu non portables sous Windows | ✅ constaté le 12/12/2026 ; confirmé par la vérification GitHub (Linux : 0 échec PHP) | `tests/cv-studio/run.php` (ligne 614 et suivantes) passe la configuration au sous-processus `render_cfg.php` par `escapeshellarg(json_encode(...))`. Sous Windows, `escapeshellarg()` remplace les guillemets par des espaces (ligne de commande relevée : `"{ opts :{ competences :{ style : bar }}}"`) : le modèle est rendu sans configuration et 161 vérifications échouent. 🔎 Sur Linux (environnement d'origine des tests) ce problème n'existe pas. Correctif possible : passer le JSON encodé en base64 ou par un fichier temporaire (modification du test, non faite). |
| P-13 | `exit()` natif dans 3 scripts hérités | ✅ **corrigé le 12/12/2026** | `app/Legacy/user_cv_preview.php`, `user_cv_print.php`, `user_portfolio_preview.php` faisaient `exit('Erreur : ' . $e->getMessage())` dans leur `catch (Exception)` : arrêt du processus hors de Laravel et message technique affiché au visiteur. Second défaut découvert pendant la correction : leur `abort(404)` (CV / portfolio introuvable ou d'un autre utilisateur) était **dans** le `try`, donc attrapé et changé en erreur 500 « Erreur : ». Désormais : exception HTTP relancée (vraie page 404), autres erreurs journalisées (`Log::error`), statut 500 et message générique par `ph_exit()`. Vérifié par 24 contrôles (voir `JOURNAL.md`). Aucun autre script de `app/Legacy/` ne combine `abort()` et un `catch` qui l'entoure. |
| P-14 | Script hérité orphelin | ✅ constaté (code) | `app/Legacy/user_portfolio_preview.php` n'est appelé par aucune route ni aucun fichier de `app/`. 🔎 Probablement le reste de l'ancien `portfolio_preview.php` « non repris » (`MIGRATION_STATUS.md`). À supprimer ou à relier, sur décision. |
| P-12 | Démarrage de Laravel lent quand la base est injoignable | ✅ constaté et mesuré le 12/12/2026 | Avec une base MariaDB injoignable, un démarrage en ligne de commande a pris plus de 60 s : chaque connexion refusée coûte environ 3,1 s sur ce poste, et le code lit la base dès le démarrage (`AppServiceProvider::boot()` → `Setting::platformName()`, `app_tagline`) puis à chaque `Setting::value()` (l'échec n'est pas mis en cache). Avec SQLite en mémoire : 5,6 s. 🔎 En production, une panne de la base rendrait donc chaque page très lente avant d'afficher la page d'assistance. |
| P-15 | Extension PHP `gd` absente du poste local | ✅ constaté le 12/12/2026 | `php -m` ne liste pas `gd`. Le test « CvSections » (`run.php` ligne 541) appelle `imagecreatetruecolor()` juste après `ob_start()` : l'erreur est attrapée, mais le tampon de sortie reste ouvert et toute la suite de l'affichage n'apparaît qu'à la fin. ✅ Le code de production utilise GD dans `LetterApiController` (photo des lettres, lignes 114–134) ; sans GD, la route renvoie une erreur propre (`function_exists('imagecreatefromstring')` est testé). ❓ Vérifier que `gd` est actif sur alwaysdata. |

---

## 6. Points qui restent à vérifier (❓)

- Version des **fichiers** réellement déployés sur alwaysdata et cohérence avec cette copie (P-06, P-07) ; le schéma de la base, lui, correspond (contrôle du 12/12/2026).
- État des clés Moneroo en base (P-04) : vérifiable par `php artisan ph:keys` (lecture et déchiffrement, n'affiche jamais une clé entière), non lancé à ce jour.
- Activation de la tâche cron `schedule:run` sur l'hébergement.
- Fonctionnement réel de Moneroo (paiement, webhook, retraits), OAuth, SMTP, OpenRouter, import des flux d'offres.
- Affichage réel dans un navigateur des pages reprises telles quelles (« non contrôlé visuellement », `MIGRATION_STATUS.md`).
- Moteur PH_LIVE (`app/Support/Legacy/ph_live.js`) : non relu en détail lors de la revue du 12/12/2026.
