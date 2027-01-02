# PortfolioHub — Architecture (Laravel 12)

> Document de référence permanent. Dernière revue complète : **12/12/2026** (lecture du code source).
> À mettre à jour dès qu'une intervention change la structure décrite ici (voir `docs/README.md`).
>
> Repères utilisés dans ce document :
> - ✅ **Vérifié** : constaté directement dans le code ou par exécution (date indiquée quand elle compte) ;
> - 🔎 **Déduit** : conclusion tirée de la lecture du code, non confirmée par exécution ;
> - ❓ **À vérifier** : point incertain ou contradictoire.
>
> Les modules ont leur propre documentation détaillée : `CV_STUDIO.md` (éditeur de CV), `LETTRES.md` (lettres de motivation),
> `SIDEBAR.md` (menu utilisateur), `SUPPORT_PAGE.md` (support), `DESIGN_SYSTEM.md` (typographie, boutons), `SECURITY.md` (failles corrigées).

---

## 1. Vue d'ensemble

PortfolioHub est une plateforme de portfolios, CV et lettres de motivation, **reconstruite sous Laravel 12** à partir d'un ancien site PHP
(versions v45 → v49 de l'ancien site, puis v50 → v59 sous Laravel ; historique dans `MIGRATION_STATUS.md` et `JOURNAL.md`).

| Élément | Valeur | Statut |
|---|---|---|
| Framework | Laravel `12.71.0` (`vendor/laravel/framework`) | ✅ |
| PHP exigé | `^8.2` (`composer.json`) ; PHP 8.4.8 installé sur le poste local | ✅ |
| Base de données | MariaDB / MySQL (`DB_CONNECTION=mariadb`), hébergée chez alwaysdata | ✅ (`.env`) |
| Sessions / cache / files d'attente | fichiers / fichiers / `sync` | ✅ (`.env`) |
| Hébergement | alwaysdata, racine web = `public/` (sinon `.htaccess` racine qui redirige vers `public/`) | ✅ (`LISEZMOI.txt`) |
| Langue | interface, commentaires et documentation en français | ✅ |
| Dépendances front | aucune chaîne de compilation en production ; seul le bundle React est compilé à l'avance (`public/js/ph-react.js`) | ✅ |

Chiffres au 12/12/2026 (✅) : 31 modèles Eloquent, 36 migrations, 91 scripts hérités dans `app/Legacy/`,
environ 116 déclarations de routes dans `routes/web.php` et 63 dans `routes/admin_legacy.php`, 9 modèles de CV, 13 fichiers de vues de portfolio.

### Arborescence utile

```
app/
  Console/Commands/      ph:heal, ph:keys, ph:cron-cv-relance, ph:cron-portfolio-relance, ph:cron-job-import
  Http/Controllers/
    Auth/                connexion, inscription (OTP), mot de passe oublié, OAuth Google / Facebook
    User/                espace utilisateur « natif » (CV, portfolio, lettres, paiements, stats, support, live…)
    Admin/               LegacyAdminController (toute l'administration) + SupportFileController
    Public*Controller    pages publiques, formulaires publics, portfolio / CV publics
    MonerooWebhookController
  Http/Middleware/       voir § 5
  Legacy/                91 scripts de l'ancien site (pages et API), exécutés par Runtime
  Mail/                  OtpMail, PortfolioVisitorMail, SupportMail
  Models/                31 modèles (un par table existante, noms de tables hérités en français)
  Services/              DatabaseHealer, KeyManager, MediaStore, UploadsMigrator, VisitTracker,
                         Accueil/ (démonstrations de la page d'accueil, D-057, D-058 : Demonstrations = offres réelles ; Ecrans = vrais écrans isolés
                         /accueil/demo/{offres,cv,portfolio,lettre} (AccueilDemoController) : balisage relevé resources/views/accueil/ecrans/*.html,
                         vraies feuilles, styles en ligne extraits des vraies vues, vrais rendus du CV et de la lettre ; enveloppe resources/views/accueil/ecran.php,
                         lecture public/js/accueil-ecran.js + css/accueil-ecran.css ; sections de l'accueil resources/views/accueil/demos.php (iframes),
                         public/css/accueil-demos.css, public/js/accueil-demos.js = taille des iframes), Ai/, Billing/, Letter/, Payment/ (Moneroo), Portfolio/ (CV, portfolio, rendu, modèles),
                         Jobs/ (moteur d'offres JobSearchEngine ; Categories/ = Emploi, Stage, Bourse : mots, sources et signal
                         de chaque catégorie ; Sites/ = sites mémorisés par région : Afrique, Europe, Monde, Bourses)
  Support/               LegacyBridge, SecretVault, Otp, Chat/, Cv/ (CV Studio), Letter/, Ui/ (menu), Legacy/ (Runtime, shims, aides globales)
bootstrap/app.php        routes, middlewares, gestion des exceptions
config/                  portfoliohub.php (métier), cv_studio*.php, ph_nav.php (menu), + configs Laravel
database/migrations/     36 migrations idempotentes
database/seeders/        EssentialDataSeeder (données indispensables, insérées seulement si absentes)
public/                  seule racine web : index.php, js/, css/, fonts/, img/, uploads/ (fichiers des utilisateurs)
resources/views/         vues .php (majorité) et .blade.php
resources/cv-i18n/       traductions livrées du CV Studio
resources/js/react/      sources du bundle React (compilé dans public/js/ph-react.js)
routes/                  web.php, admin_legacy.php (généré), console.php (tâches planifiées)
tests/                   cv-studio/ (PHP, jsdom, Chrome), ui/ (jsdom contre un serveur)
tools/cv-studio/         outils de « tokenisation » des modèles de CV et miniatures
uploads/                 copie de l'ancien dossier « uploads » de l'ancien site (source de la reprise des médias)
vendor/                  dépendances Composer livrées avec le paquet
```

---

## 2. Cycle d'une requête

```
navigateur ─► public/index.php ─► bootstrap/app.php
                 │
                 ├─ groupe « web » : ForceHttps → EnsureDatabaseHealthy → (session, CSRF…) → contrôleur
                 │                    → InjectLiveScript → SecurityHeaders → EnsureAccountActive → MaintenanceMode
                 │
                 └─ routes/web.php
                       ├─ contrôleur Laravel « natif » (Auth, User, Public…) ──► services ──► vue .php / .blade.php
                       └─ route « héritée » : ->defaults('script', 'nom')
                              └─ PublicPagesController / LegacyAdminController ──► Runtime ──► app/Legacy/nom.php
```

✅ Les middlewares d'entrée et de sortie sont déclarés dans `bootstrap/app.php` (`web(prepend: …)` et `web(append: …)`).
🔎 L'ordre réel d'exécution des middlewares « append » sur la réponse suit la pile Laravel (le dernier ajouté s'exécute au plus près du contrôleur
à l'aller, en dernier au retour) : ne pas supposer un ordre sans le vérifier si une évolution en dépend.

---

## 3. Routes

### 3.1 Fichiers

| Fichier | Contenu | Statut |
|---|---|---|
| `routes/web.php` | pages publiques, portfolio / CV publics, webhooks, invités (auth), espace utilisateur, API utilisateur ; inclut `admin_legacy.php` à la fin | ✅ |
| `routes/admin_legacy.php` | **généré** depuis la table de routes de l'ancien site ; toutes les pages et API d'administration | ✅ (commentaire en tête du fichier) |
| `routes/console.php` | tâches planifiées (3 tâches horaires) | ✅ |
| Route santé | `/up` (déclarée dans `bootstrap/app.php`) | ✅ |

✅ Toutes les URLs de l'ancien site (155 routes de l'ancien `index.php`) sont reprises avec les mêmes adresses (affirmation de `MIGRATION_STATUS.md`,
cohérente avec la structure des routes ; non recomptée une à une).

### 3.2 Groupes et protections

| Zone | Middlewares | Exemples |
|---|---|---|
| Pages publiques | `throttle:global` (240/min/IP) | `/`, `/cgu`, `/template/{template}`, `/portfolio/{slug}`, `/cv/{slug}` |
| Version « live » des liens publics | `throttle:240,1` (hors `global`) | `GET /api/live/version` |
| Formulaires publics des portfolios | `throttle:public-forms` (5 / 10 min / IP), `anti.doublon:10`, corps ≤ 64 Ko, **sans CSRF** | `POST /api/portfolio/contact`, `/newsletter` |
| Webhook Moneroo | `throttle:120,1`, corps ≤ 512 Ko, **sans CSRF** (signature HMAC) ; `payment.*` et `payout.*` (retrait relu chez Moneroo, D-060) | `POST /webhooks/moneroo` |
| Webhook FedaPay | `throttle:120,1`, corps ≤ 512 Ko, sans CSRF (signature HMAC horodatée, D-146) ; transaction relue chez FedaPay | `POST /webhooks/fedapay` |
| Invités | `guest` (= `RedirectIfRealUser` : un compte visiteur peut s'inscrire ou se connecter, D-040) + limiteurs `login`, `register`, `otp`, `forgot` | `/login`, `/register`, `/verify-email`, `/forgot-password`, `/auth/{google|facebook}` |
| Déconnexion | `POST /logout` (CSRF) ; `GET /logout` ne déconnecte pas, redirige | |
| Espace utilisateur | `visiteur` + `auth` + `visiteur.limites` + `throttle:api` (120/min) — sans compte, CV / portfolio / lettres / offres ouvrent un compte visiteur (D-040) ; certaines routes ajoutent un limiteur propre et `LimitRequestSize:<Ko>` | `/utilisateur/*`, `/api/utilisateur/*` |
| Paiements | `throttle:payments` (10/min) + `anti.doublon` (D-060) | lancements : `/utilisateur/paiement/init`, `/api/utilisateur/payer/init`, `/api/utilisateur/payer_cv/init` |
| Suivi des paiements | `throttle:payments-verify` (60/min) ; lecture Moneroo de moins de 3 s réutilisée pour le navigateur | `…/verify` (D-059) |
| Fin de paiement | `auth` ; référence filtrée, page du client seulement | `GET /utilisateur/paiement/fin/{fenetre|onglet}` (adresse de retour donnée à Moneroo) |
| Administration en direct des paiements | `auth`, `admin`, `can.admin:payment-history`, `throttle:120,1` ; empreinte seule | `GET /api/admin/paiements/version` |
| Administration | `auth` + `admin` + `throttle:api` + `can.admin:<rubrique>` sur chaque route | `/admin/*`, `/api/admin/*` |
| Créations (anti-doublon, D-060) | `anti.doublon[:secondes]` (`AntiDoublon`) : même compte ou IP, même adresse, même contenu → 409 pendant 5 s (10 s pour les formulaires publics) | inscription, dépôt d'offre, support, collaborateurs, création / duplication de CV et lettres, lancements de paiement |

✅ Les limiteurs nommés sont définis dans `AppServiceProvider::boot()` : `login` (20/min/IP + 5/15 min/e-mail), `register` (6/h), `otp` (10/15 min),
`forgot` (6/h), `api` (120/min), `uploads` (30/min), `payments` (10/min), `public-forms` (5/10 min), `global` (240/min).

✅ Exceptions au CSRF : `webhooks/*` et `api/portfolio/*` (`bootstrap/app.php`).

### 3.3 Deux styles de routes

1. **Route native** : `Route::get('/utilisateur/cv', [User\CvController::class, 'index'])`.
2. **Route héritée** : `Route::get('/cgu', [PublicPagesController::class, 'page'])->defaults('script', 'pub_cgu')`.
   - `page` → réponse HTML ; `api` → réponse JSON par défaut (si le script ne fixe pas `Content-Type`).
   - `PublicPagesController` transmet au script **les valeurs par défaut de la route (sauf `script`) + les paramètres d'URL** ;
     `LegacyAdminController` transmet **seulement les paramètres d'URL**. ✅

---

## 4. Scripts PHP historiques et `Runtime.php`

### 4.1 Les scripts (`app/Legacy/*.php`)

✅ 91 fichiers, nommés par préfixe :

| Préfixe | Rôle | Appelé par |
|---|---|---|
| `pub_*` | pages et petites API publiques (accueil, pages légales, aperçus de modèles, 404, maintenance, version live, import IA) | `PublicPagesController`, gestion des exceptions, `MaintenanceMode` |
| `user_*` | paramètres du compte, offres d'emploi, aperçus / impression de CV | `PublicPagesController` (sous `auth`) |
| `admin_*` | pages d'administration (HTML complet, pas de vue séparée : `resources/views/admin/` est vide) | `LegacyAdminController` |
| `admin_api_*` | API JSON de l'administration | `LegacyAdminController` |
| `cron_*` | tâches planifiées | commandes `ph:cron-*` via `Runtime::cli()` |
| autres (`stats*`, `social`, `dashboard_stats`, `portfolio_like`) | statistiques, page sociale | contrôleurs `User\StatsController`… 🔎 |

Ils utilisent **PDO avec requêtes préparées**, `$_GET`, `$_SESSION`, `header()`, `exit`, comme l'ancien site.

### 4.2 Le moteur `App\Support\Legacy\Runtime`

✅ Ce qu'il fait (lecture de `app/Support/Legacy/Runtime.php`) :

1. Remet à zéro son état statique (`$headers`, `$status`, `$exited`, `$output`).
2. Construit un `$_SESSION` minimal depuis l'utilisateur Laravel : `user_id`, `user_name`, `user_email`, `is_blocked`, `role`.
3. Récupère la connexion PDO **de Laravel**, active `ATTR_EMULATE_PREPARES` et retire `ONLY_FULL_GROUP_BY`, `STRICT_TRANS_TABLES`,
   `STRICT_ALL_TABLES` du `sql_mode` de la session SQL — **le temps du script seulement**, puis restaure les valeurs d'origine (y compris en cas d'erreur).
4. Copie les paramètres de route dans `$_GET` et les expose aussi comme variables locales (`extract(..., EXTR_SKIP)`).
5. Exécute le script dans une fonction anonyme statique, avec tampon de sortie (`ob_start`).
6. Interprète la fin du script :
   - `LegacyExit` (remplace `exit`) → la sortie tamponnée devient la réponse ;
   - `LegacyRedirect` (remplace `header('Location: …'); exit`) → relancée, transformée en `redirect()` par le contrôleur ;
   - toute autre exception → tampon vidé, état SQL restauré, exception relancée.
7. `endpoint()` construit la `Response` avec le statut et les en-têtes collectés ; `page()` renvoie les variables retournées par le script ;
   `cli()` exécute un script de tâche planifiée avec le même environnement SQL et une sortie directe.

✅ Les scripts n'appellent pas `header()` / `exit` natifs : ils ont été réécrits pour appeler les fonctions de `app/Support/Legacy/shims.php`
(chargé par Composer) — `ph_header('Location: …')` (lance `LegacyRedirect`), `ph_exit()` (lance `LegacyExit`), `ph_status($code)` —
environ 445 appels dans `app/Legacy/`. `shims.php` fournit aussi les anciennes aides : `getDB()` (renvoie le PDO de Laravel), `csrfToken()`, `requireCsrfToken()`,
`decryptSecret()` / `encryptSecret()`, `getClientIp()`, `requireAdmin()`, `requireLogin()`, `isAdmin()`, limitation de débit (`recordFailedAttempt`, `isRateLimited`…),
et neutralise les anciennes fonctions qui créaient des tables à l'exécution (`ensure…Table()` renvoient `true`).
✅ Depuis le 12/12/2026, plus aucun `exit()` / `die()` natif dans `app/Legacy/` (les 3 derniers ont été retirés, voir `ETAT_ACTUEL.md` P-13).
`LegacyExit` et `LegacyRedirect` héritent de `\Error` : un `catch (Exception $e)` d'un script ne les intercepte pas.
⚠️ En revanche `abort(404)` lance une `HttpException`, qui **est** une `Exception` : un `catch (Exception $e)` qui l'entoure doit la relancer
(`if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) throw $e;`), sinon le 404 devient une erreur 500.

### 4.3 Aides globales chargées par Composer

✅ `composer.json` → `autoload.files` : `portfolio_custom.php`, `editor_helpers.php`, `shims.php`, `jobs.php`, `PHPMailerShim.php`, `cv_custom.php`
(tous dans `app/Support/Legacy/`). Ce sont des **fonctions globales** disponibles partout.

Dates montrées à l'écran : toujours `App\Support\Heure::date()` (heure du Bénin, D-112), jamais `date()` seul ; `Heure::base()` pour une date écrite par la base (`NOW()`).

✅ `AppServiceProvider` définit aussi des **constantes globales** attendues par le code hérité : `BASE_PATH` (vide), `APP_ENV`, `APP_URL`,
`OPENROUTER_*`, `MAIL_*` (valeurs SMTP volontairement vides), puis au démarrage `APP_NAME` (réglage `app_name` en base), `APP_TAGLINE`, `MAIL_FROM_NAME`.

---

## 5. Middlewares

| Middleware | Où | Rôle | Statut |
|---|---|---|---|
| `ForceHttps` | web, en tête | en production, redirige http → https : **301** pour GET/HEAD, **308** pour les autres méthodes (conserve le POST) ; ignore `localhost`/`127.0.0.1` | ✅ |
| `EnsureDatabaseHealthy` | web, en tête | auto-réparation de la base (§ 7) ; en cas de problème de connexion, page `errors.setup` (503) sans secret affiché | ✅ |
| `InjectLiveScript` | web, en fin | sur les réponses HTML GET (hors `api/`, `uploads/`, `webhooks/`) : `Cache-Control: no-store`, injection de `window.__PH_AUTH` + `ph_live.js` avant `</body>` ; ajoute `ph-react.js` sur `/utilisateur/*` (hors aperçus et impressions) | ✅ |
| `AdresseCloudflare` | global, en tête | derrière Cloudflare, remet la vraie adresse du visiteur ; efface les en-têtes `CF-*` inventés (D-111) | ✅ |
| `SecurityHeaders` | web, en fin | CSP (liste blanche des CDN et services utilisés, `unsafe-inline` conservé), `nosniff`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy camera=(self)`, HSTS en https, `no-store, private` si connecté | ✅ |
| `EnsureAccountActive` | web, en fin + alias `active` | déconnecte un compte inactif ou bloqué (→ `/bloque` ou `/login`) | ✅ |
| `MaintenanceMode` | web, en fin | si `settings.maintenance_mode = '1'` : page `pub_maintenance` (503) sauf admins, connexion, déconnexion, webhooks | ✅ |
| `EnsureAdmin` | alias `admin` | réservé à `users.role = 0` ; **404** pour les autres ; expiration d'inactivité admin (`ADMIN_IDLE_SECONDS`, 7200 s) | ✅ |
| `DoubleVerification` | groupe `web` | deuxième vérification des administrateurs (D-188) : pages et API réservées fermées sans confirmation ; 423 en JSON, redirection vers `/admin-verification` pour une page ; table `cles_admin` | ✅ |
| `EnsureAdminPermission` | alias `can.admin:<rubrique>` | `App\Support\Admin\Droits` (D-108) : `users.super_admin` ouvre tout, sinon il faut la ligne de la rubrique dans `admin_permissions` ; aucune ligne = aucun accès, 403 | ✅ |
| `StartVisitor` | alias `visiteur`, espace utilisateur (priorité : juste avant `auth`) | sans compte, en GET sur CV / portfolios / lettres / offres, navigateur ordinaire, ≤ 20 / h / IP : ouvre un compte visiteur (D-040) | ✅ |
| `VisitorLimits` | alias `visiteur.limites`, espace utilisateur | compte visiteur : seules les actions de `Visiteur::ALLOWED` passent ; sinon 401 JSON `need_account` ou redirection vers l'inscription | ✅ |
| `RedirectIfRealUser` | alias `guest` (remplace celui de Laravel) | renvoie un vrai compte connecté vers son espace, laisse un compte visiteur s'inscrire / se connecter ; `?next=` = retour après | ✅ |
| `LimitRequestSize` | par route (`:<Ko>`) | 413 si `Content-Length` ou la taille réelle du corps dépasse la limite, avant décodage JSON | ✅ |

✅ Gestion des exceptions (`bootstrap/app.php`) : jeton CSRF expiré → JSON 419 pour les API, sinon retour au formulaire avec message (et déconnexion
forcée si c'était `/logout`) ; 404 HTML → rendu du script hérité `pub_404`.

---

Ajoutés le 26/12/2026 (D-067, D-072) : `EntreesPropres` (données illisibles ou fausses refusées avant tout contrôleur) et `RedirectionsSures` (aucune redirection hors du site ou de la liste fixe), pour toutes les requêtes.

## 6. Vues

✅ La majorité des vues sont des **fichiers `.php` purs, pas Blade** : `resources/views/user/*.php` (éditeurs de CV, de portfolio, de lettres, tableau de bord…),
`resources/views/auth/*.php`, `resources/views/cv/`, `resources/views/letter/`, `resources/views/portfolio/templates/`.
Les fichiers `.blade.php` se limitent aux layouts (`layouts/app`, `layouts/auth`), e-mails, pages d'erreur et quelques pages (`pages/home`, `pages/blocked`, `paiement-confirm`, `portfolio/unavailable`).

| Dossier | Contenu |
|---|---|
| `views/user/` | pages de l'espace utilisateur ; `partials/` : `sidebar.php`, `cv-list.php`, `cv-studio-assets.php` (ordre de chargement des modules JS du CV Studio), `letter-*.php`, `share-modal.php`, `cv-published-banner.php` |
| `views/cv/templates/` | 9 modèles de CV : `cvclassique`, `cvgray`, `cvgreen`, `cvmoderne`, `cvnavy`, `cvorange`, `cvrouge`, `cvteal`, `cvtwocol` |
| `views/portfolio/templates/` | modèles de portfolio (rendus par `PortfolioRenderer` / `TemplateResolver::portfolioView`) ; données communes des modèles Marron, Clair, Lima, Ras, Solo : `views/portfolio/_commun.php` ; réglages de l'utilisateur appliqués ensuite par `App\Support\Portfolio\PortfolioDesign` (`portfolios.design_config`, `config/portfolio_design.php`, D-065) |
| `public/js/ph-mack.js`, `ph-mack-phenix.js`, `public/css/ph-mack.css` | modèle Mack : animations liées au défilement, fond et phénix en WebGL (D-115) |
| `views/letter/` | `page.php` (coquille commune) + `templates/<clé>.php` |
| `views/admin/` | **vide** : l'administration est entièrement rendue par les scripts `app/Legacy/admin_*.php` |

⚠️ ✅ Des tests (jsdom et navigateur) **découpent des fonctions et du balisage directement dans** `resources/views/user/cv-editor.php`
et `portfolio-editor.php`, entre des repères textuels stables (ex. `tests/cv-studio/js/levels.test.cjs`). Déplacer ou renommer ce code peut casser ces tests.

🔎 `tests/cv-studio/e2e/README.md` signale que `cvgreen` et `cvteal` déclarent la même fonction PHP : on ne peut pas les inclure dans le même processus.

---

## 7. Base de données

### 7.1 Schéma

✅ Tables héritées de l'ancien site, noms en français (`users`, `abonnements`, `cv`, `cv_templates`, `templates`, `portfolios`, `portfolio_medias`,
`paiement`, `paiements`, `paiement_cv`, `moyens_paiements`, `retraits`, `collaborateurs`, `lettres`, `support_messages`, `settings`, `job_*`…).
Un modèle Eloquent par table dans `app/Models/`. Les réglages de l'application sont dans la table `settings` (lue via `Setting::value()`, cache 60 s).

### 7.2 Migrations idempotentes

✅ Chaque migration vérifie avant d'agir : `if (! Schema::hasTable(...))` pour créer, `if (! Schema::hasColumn(...))` pour ajouter ;
`down()` est vide. Exemples : `2026_11_07_000009_create_cv_table.php`, `2026_11_16_000001_add_section_config_to_cv.php`.
`2026_11_08_000001_harden_schema.php` ajoute ce qui est propre à Laravel (`remember_token`, tables `sessions`, `cache`, `cache_locks`…).

### 7.3 Auto-réparation (`EnsureDatabaseHealthy` → `App\Services\DatabaseHealer`)

✅ À chaque requête web (si `PH_AUTO_HEAL=true`, valeur actuelle du `.env`) :

1. Si le cache `ph.db.healthy` est vrai → rien (durée `PH_HEAL_CHECK_TTL`, 60 s).
2. Sinon, vérifie 12 tables critiques (`CORE_TABLES` : `users`, `settings`, `abonnements`, `moyens_paiements`, `templates`, `cv_templates`, `portfolios`,
   `cv`, `paiement`, `paiements`, `paiement_cv`, `security_rate_limit`) **et l'absence de migration en attente**.
3. Si quelque chose manque → `heal()` sous verrou (120 s) : `CREATE DATABASE IF NOT EXISTS` si la base n'existe plus (et si le compte le permet),
   `php artisan migrate --force`, puis `EssentialDataSeeder` (n'insère que l'absent : réglages, plans BASIC/STANDARD/PREMIUM, modèles de portfolio et de CV,
   moyen de paiement Moneroo avec clés du `.env` chiffrées, administrateur si aucun admin n'existe).
4. Puis reprise progressive des fichiers de l'ancien site (§ 8.3).

**Conséquence importante** : 🔎 toute nouvelle migration déposée sur le serveur est **appliquée automatiquement à la base de production** à la première requête.
Commande manuelle équivalente : `php artisan ph:heal` (ou `--check` pour vérifier sans modifier).

### 7.4 Connexion et secrets

✅ `config/database.php` prend chaque champ dans le `.env`, **à défaut** dans l'ancien `config/secrets.local.php` (via `App\Support\LegacyBridge::db()`),
à défaut une valeur par défaut. `LegacyBridge` cherche ce fichier dans `LEGACY_SECRETS_FILE`, `LEGACY_SITE_PATH`, le dossier du projet, ses parents,
les dossiers frères et des dossiers habituels du compte (`~/www`, `~/saas`, `~/portfoliohub`…). Même mécanisme pour `MAIL_PASSWORD`, `APP_SECRET`,
les secrets OAuth et la clé OpenRouter.

✅ Clés API en base (Moneroo, etc.) : chiffrées par `App\Support\SecretVault` au format `lv1:` (Laravel Crypt, dépend de `APP_KEY`) ;
les anciennes valeurs `enc:v1:` sont relues grâce à `LEGACY_APP_SECRET`. Commande de contrôle et de conversion : `php artisan ph:keys` (`--migrate`, `--apply`, `--force`).

---

## 8. Fichiers envoyés (uploads)

### 8.1 Emplacement

✅ Fichiers des utilisateurs dans `public/uploads/` (sous-dossiers `avatars/`, `cv/`, `demo/`…). Son `.htaccess` coupe le moteur PHP, retire les gestionnaires
`.php`/`.phtml`/`.phar`…, refuse `php|phtml|phar|pl|py|cgi|sh|htaccess`, désactive l'index et les CGI, et envoie `nosniff` + une CSP `sandbox` sur les fichiers servis.
La base enregistre des chemins de la forme `uploads/…`.
Pièces jointes du support : disque séparé, **hors de `public/`** (`App\Support\Chat\SupportAttachments`, servies par une route authentifiée). ✅ (test PHP qui le vérifie)

### 8.2 Règles de `App\Services\MediaStore`

✅ (lecture du code) :
- **type déterminé par le contenu** (jamais par le nom ni le type annoncé) ; images ≤ 10 Mo, vidéos ≤ 50 Mo ; noms aléatoires ;
- `normalize()` ramène toutes les formes d'un chemin (`/uploads/x.jpg`, `https://…/uploads/x.jpg?t=1`, `uploads/mon%20fichier.jpg`…) à `uploads/…` ; refuse `..`, caractères de contrôle, `data:` ;
- `isOwnedPath()` : un chemin appartient à l'utilisateur s'il est sous `uploads/{portfolios|cv}/{id}/…` ;
- `keepExisting()` : un chemin renvoyé par le navigateur est conservé s'il appartient à l'utilisateur **ou** s'il est déjà enregistré dans l'élément modifié (`knownPaths()`) —
  c'est le cas de tous les fichiers de l'ancien site, rangés sans dossier par utilisateur ;
- suppression (`deleteOwned`) **uniquement** dans le dossier de l'utilisateur ; les anciens fichiers ne sont jamais effacés.

### 8.3 Reprise des fichiers de l'ancien site (`App\Services\UploadsMigrator`)

✅ Lancée par `DatabaseHealer::ensureHealthy()` après la vérification de la base : copie par petites passes (8 par requête) depuis l'ancien dossier `uploads/`
(retrouvé via `LegacyBridge::legacyRoots()` ou `LEGACY_UPLOADS_PATH`) vers `public/uploads/`, **sans jamais écraser**, médias uniquement.
Si aucun ancien dossier n'est trouvé, nouvel essai dans 10 minutes. ✅ Un dossier `uploads/` existe à la racine du projet (avatars, cv, demo, diffusion, portfolios, images d'accueil…).

---

## 9. Mécanismes JavaScript

### 9.1 PH_LIVE — mises à jour sans rechargement (`app/Support/Legacy/ph_live.js`)

✅ Injecté dans toutes les pages HTML par `InjectLiveScript`. API décrite dans `MIGRATION_STATUS.md` : `PH_LIVE.swap` (rafraîchit des zones),
`PH_LIVE.softNav` (navigation douce, réexécution des graphiques), formulaires `data-ph-ajax`, `PH_LIVE.refresh()` (rejoue les demandes en attente),
synchronisation entre onglets. 🔎 Le code de `ph_live.js` n'a pas été relu en détail lors de cette revue.

### 9.2 Couche React « temps réel »

✅ Sources `resources/js/react/` (`index.jsx`, `live.js`, `build.mjs`), compilées par esbuild (`npm run build:react`) dans `public/js/ph-react.js`,
**fichier compilé livré** (aucune compilation sur le serveur). Chargé sur `/utilisateur/*` (hors aperçus / impressions).
Interroge `GET /api/utilisateur/live/summary` (`User\LiveController`) : tableau de bord, pastilles, nom / plan du menu, notifications, transactions, abonnement,
cartes portfolio / CV ; mise à jour après chaque POST réussi, sur signal d'un autre onglet, sinon toutes les 8 s (onglet visible) — d'après `MIGRATION_STATUS.md` (v50).
✅ Lot C (12/12/2026) : sur les éditeurs de CV et de portfolio, un changement d'**abonnement** (empreinte « plan », même fait dans un autre navigateur) déclenche aussi `PH_LIVE.refresh()` ; les bandeaux de limite sont des zones `data-live` (`cvLimitZone`, `pfLimitZone`) et disparaissent / changent sans rechargement ; les empreintes « cv » et « portfolios » incluent le compteur de modifications (et le modèle payé pour les CV) ; l'éditeur de portfolio recalcule son état de blocage à l'événement `live:updated`.

### 9.3 Liens publics en direct

✅ `/portfolio/{slug}` et `/cv/{slug}` interrogent `GET /api/live/version` (public, 240/min) qui renvoie une empreinte du contenu ;
rechargement automatique si la page devient indisponible ou redevient disponible ; rythme 3 s → 6 s → 15 s (d'après `MIGRATION_STATUS.md`, v52).

### 9.4 Scripts par page (`public/js/`)

✅ `cv-studio/studio.*.js` + `preview-bridge.js` (CV Studio, ordre de chargement fixé dans `views/user/partials/cv-studio-assets.php`, voir `CV_STUDIO.md` § 3),
`letter/letter-editor.js`, `letter/letter-list.js`, `ph-pdf.js` (PDF à vrai texte, D-068), `ph-choix.js` (fenêtres du bas des éditeurs), `ph-volets.js` (D-077), `ph-checkout.js` (tunnel de paiement), `ph-stats-live.js` (statistiques),
`portfolio-editor-{studio,design,formulaire}.js` (éditeur de portfolio : disposition, barre de personnalisation, présentation du formulaire, D-065),
`portfolio-projets.js` (projets de tous les modèles sauf Mack et Doree, D-129), `portfolio-scene.js` + `portfolio-{marron,clair,lima,ras,solo}.js` (animations des modèles publics), `lib/matter-0.20.0.min.js` (gravité, modèle Clair),
`portfolio-apercu-clic.js` (de l'aperçu du portfolio au champ, D-093), `ph-remplir.js` (garder / ajouter / remplacer à l'import, D-092), `ph-lire-photo.js` + `ocr/` (photos et scans lus dans le navigateur, D-091), `ph-annonce.js` (lecture d'une annonce, D-089),
`accueil-anim.js` (mouvements de l'accueil, D-064, D-066), `ph-sidebar.js` (menu), `ph-toast.js`, `share-modal.js`, `user-support.js`. Styles correspondants dans `public/css/`.

### 9.5 Application installable (PWA, D-062)

✅ `InjectLiveScript` ajoute aux pages du site et de l'espace utilisateur (`InjectLiveScript::installable()`) : `<link rel="manifest" href="/manifest.webmanifest">`
(`ApplicationController::manifeste`), couleur, icônes `public/img/app/`, et `public/js/ph-installer.js` (enregistre `public/sw.js`, bouton « Installer l'application »,
liens `href="#installer"`). `sw.js` ne met **rien** en cache sauf `hors-ligne.html` et deux icônes ; il ne répond qu'aux navigations, et seulement hors ligne.
Depuis D-063, aussi sur `/portfolio/…`, `/cv/…` et dans les éditeurs ; jamais dans les aperçus, impressions et démonstrations. Tests : `tests/cv-studio/application.php`, `tests/cv-studio/js/application.test.cjs`.

Suivi de l'installation (D-064) : `ph-installer.js` ouvre une fenêtre d'étapes après l'accord (`userChoice`) et la termine à l'événement `appinstalled`.

### 9.5 bis Identité de la plateforme (D-066)

✅ `App\Support\Ui\Plateforme` : logo (`settings.platform_logo`, fichier dans `public/uploads/plateforme/`), réseaux (`social_*`), e-mail de contact (`contact_email`, D-113), section « Suivez-nous » (`suivez_*`, vue `accueil/suivez.php`).
Formulaire : `app/Legacy/admin__identite.php`, inclus dans `admin_settings.php`. Tests : `tests/cv-studio/portfolio_design.php`.

### 9.6 Notifications, limites de recherche et services ajoutés (D-063)

✅ Notifications sur l'appareil : `App\Services\PushService` (clés VAPID et abonnements dans `settings` : `push_vapid`, `push_abo_<id>`), `public/js/ph-cloche.js`, `public/sw.js`,
routes `/api/push/*` ; préférences `App\Support\Ui\NotifPrefs`, notifications de paiement `App\Support\Paiement\PaiementNotifs`.
✅ Limites de recherche : `App\Services\Billing\QuotaRecherche`, `PlanDroits`. ✅ CV adapté à une offre : `CvAdaptService` ; une page : `cv-fit.js`.
✅ Portfolio : `PortfolioAiController` / `PortfolioAiService`, textes mis en forme `portfolio_riche.php`. ✅ Paiement fermé : routes `/abandon`, `PaymentService::abandonner()` et `solderAbandons()`.

---

## 10. Services externes

| Service | Usage | Configuration | Statut |
|---|---|---|---|
| Moneroo | paiements (abonnement, portfolio, CV), retraits ; webhook signé HMAC-SHA256 ; chaque paiement relu chez Moneroo (`verify`) avant activation et lu par `App\Services\Payment\MonerooPaiement` (montant débité, frais, moyen réel, numéro masqué), affiché par `App\Support\Paiement\PaiementAffichage` (volet de détail `public/js/ph-tx-volet.js`, D-060) ; numéro complet `payeur_numero` (D-060) ; soldes `App\Support\Paiement\Soldes` ; retraits `App\Services\Payment\MonerooRetraits` + `App\Support\Paiement\RetraitSuivi` (D-060) ; parcours navigateur commun `public/js/ph-paiement.js` ; relance `ph:paiements-relance` toutes les 5 min, rattrapage `ph:paiements-rattrapage` (D-059) | clés **chiffrées en base** (`moyens_paiements`), `MONEROO_*` dans `.env` | ✅ code ; ❓ jamais testé avec le vrai service |
| OpenRouter | IA : import de CV, suggestions, traductions, lettres | `OPENROUTER_API_KEY`, `OPENROUTER_MODEL` | ✅ code ; ❓ non testé réellement |
| Google / Facebook | connexion et inscription OAuth (D-061 : `state`, `nonce`, jeton d'identité vérifié, Graph API `FACEBOOK_GRAPH_VERSION`, `/debug_token`, `appsecret_proof`, page `/auth/confirmer`) | `GOOGLE_*`, `FACEBOOK_*` | ❓ non testé réellement |
| SMTP alwaysdata | OTP, support, notifications visiteurs, diffusion | `MAIL_*` | ❓ non testé réellement |
| CDN | Cloudflare gratuit devant le site (D-111) ; scripts, styles et polices restent hébergés par le site (`public/js/lib`, `public/fonts`, D-067, D-073) | vraie adresse du visiteur : `AdresseCloudflare` ; la CSP de `SecurityHeaders` refuse tout script extérieur | ✅ |
| SerpApi | chasses du détecteur d'opportunités (Google, Google Jobs) | clés **chiffrées en base** (`api_keys`, administration › API), repli `SERPAPI_API_KEY` ; budget dans `config/opportunites.php` | ✅ code et tests simulés ; appelé seulement depuis la file d'attente |
| ip-api.com | géolocalisation des visiteurs | `PH_GEOIP=false` (désactivée) | ✅ |

✅ Le webhook Moneroo répond **503 « Webhook non configuré »** tant que `MONEROO_WEBHOOK_SECRET` est vide (c'est le cas dans le `.env` actuel) ;
la confirmation des paiements repose alors sur la vérification au retour du client (routes `…/verify`). 🔎

---

## 11. Tâches planifiées

✅ `garde` toutes les 5 minutes (alertes de sécurité envoyées aux administrateurs, D-096).
✅ `routes/console.php` : `ph:cron-cv-relance`, `ph:cron-portfolio-relance`, `ph:cron-job-import`, chacune **toutes les heures**, `withoutOverlapping()->onOneServer()`.
✅ Détecteur d'opportunités (D-041) : `queue:work database --queue=opportunites --stop-when-empty --max-time=55` **chaque minute** (chasses en attente), `opportunites:apprendre` chaque heure, `opportunites:expirer` chaque nuit à 03:00. Aucune de ces tâches n'appelle de service externe de sa propre initiative : seules les chasses déclenchées par un utilisateur le font.
✅ Sans tâche planifiée, la page des offres fait avancer la file par une adresse signée (`opportunites.avancer`, 4 traitements au plus à la fois), avec l'entretien horaire et quotidien (D-086).
Une seule entrée cron sur le serveur : `php /chemin/artisan schedule:run` chaque minute (`LISEZMOI.txt`). ❓ Activation réelle de cette tâche sur alwaysdata non vérifiable depuis le code.

---

## 13. Détecteur d'opportunités (`app/Services/Opportunites/`, D-041)

```
Recherche (JobSearchController::collect) ─► Recherche\Lancement ─► Orchestration\Chasse::declencher (verrou en base, réutilisation 12 h)
        │ réponse immédiate : offres de la base + identifiants des chasses (ULID)
        ▼
File « opportunites » (base) ─► Jobs\TacheChasse : comprendre (synonymes), planifier (Thompson), une TacheChercheur par canal
                               ─► Jobs\TacheChercheur : formule → Clients\SerpApiClient (cache 24 h, budget atomique) → Chercheurs\*::interpreter
                                                         → Pipeline (pré-filtre, extraction, service, dédoublonnage, anti-arnaque, note) → job_offers
                                                         → Apprentissage (formules, rendement des chercheurs, sites découverts)
Page des offres ─► GET /api/utilisateur/opportunites/chasse/{ulid} toutes les 3 s (canaux en clair, compteurs) ; POST …/plus (palier suivant)
```

- **Dossiers** : `Noyau/` (contexte, réglages surchargeables par `site_config`, verrou, cache des réponses), `Budget/`, `Clients/`, `Services/` (Emploi, Stage, Bourse), `Chercheurs/`, `Orchestration/`, `Pipeline/`, `Apprentissage/` (dont `Historique`), `Recherche/`.
- **Tables** : `chasses`, `chasse_offres`, `formules`, `stats_chercheurs`, `cache_requetes`, `api_usage_cles_jour`, `usage_utilisateur_jour`, `opportunites_verrous`, `recherches_historique`, `profils_recherche`, `actions_journal`, `jobs`, `failed_jobs` ; colonnes ajoutées à `job_offers` (service, canal, note, empreinte de contenu, ulid…).
- **Plusieurs serveurs** : aucun état en mémoire ni en fichier ; tout passe par la base (file, verrous, cache des réponses, compteurs).
- **Lot 2 (D-042)** : `Jobs\TacheLectures` (lectures gratuites d'une chasse : `Chercheurs/SitesWeb/LectureDirecte` + `JsonLd`, `Ats`, `ReliefWeb`), `Jobs\TacheVerificationSources` (vérification gratuite des sites récoltés), `Sources/` (`Normaliseur`, `NoteCandidat`, `Recolte` → `sources_observees`, `Repertoire` → `sources`), `Noyau/LecteurWeb` (seule porte de lecture d'une page : anti-SSRF, robots.txt gardé 24 h en base, 2 Mo, 3 redirections). Tables `sources`, `sources_observees` ; colonnes `chasses.observations`, `chasses.verifications`. Commande `opportunites:phase0`.
- **Lot 3 (D-043)** : `FacebookChercheur` (F3 : groupes actifs de `sources`, en tête du plan par `Planificateur`), `Apprentissage/Declencheurs` (table `declencheurs_stats`, mots de `{declencheurs_or}` par pays × service), `Pipeline/ExtracteurIA` (appel d'IA par lot dans `TacheChercheur`, avant le pipeline), `Pipeline/AntiArnaque` (signaux complets, fiabilité de la source), `Dedoublonneur` (+5 à 3 canaux, meilleure version). `Requete::sources` : sources visées par une requête, pour noter leur passage.
- **Lot 4 (D-044)** : `Chercheurs/Telegram/LectureTelegram` (lecture gratuite de `t.me/s/<nom>` dans `TacheLectures`, avant les sites), `Eclaireur/Eclaireur` + `Jobs\TacheEclaireur` (poussée par `TacheChasse`, hors `taches_restantes`), `Chercheurs/ReseauSecondaire` (arrêt 30 jours par pays après 10 requêtes vides). Passages de l'éclaireur notés dans `cache_requetes` (7 et 30 jours).
- **Lot 5 (D-045)** : `Apprentissage/ProfilRecherche` (profil pondéré par utilisateur inscrit : CV, recherches, actions vue / clic / sauvegarde / candidature / masquée / signalée, décroissance hebdomadaire dans `opportunites:apprendre` ; « Ce que je cherche » par `GET/PUT/DELETE /api/utilisateur/opportunites/profil`), `Classement/ClassementPersonnel` (« Pour vous » classé pour la personne, diversité, raisons, table `impressions`) ; appelés par `JobSearchController::recommended`, le script hérité `user_api_offres` (actions) et `OpportunitesController::plus` (relance).
- **Recherche par pays et par ville (D-048)** : `Sources/PagesListe` (pages de liste des sites connus découvertes gratuitement, lancée par `TacheLectures` puis `TacheDecouverteListes`), `Noyau/Villes` (ville ↔ pays, utilisé par `Pipeline::traiter` pour le lieu et le pays de l'offre, par `JobSearchEngine::search` et `JobSearchController` pour la ville cherchée) ; réglages `liste_decouverte_max`, `liste_reessai_jours`.
- **Corrections et droits des plans (D-047)** : `JobSearchEngine::filtreActualite` (offres d'actualité), `WhatsApp/Medias` (images et PDF), pont Node `whatsapp-pont/` (QR, HMAC), `Administration/Sections` (sous-onglets du détecteur : actions `detSection` / `detAgir`), `Classement/Intitules` + `Classement/Tendances` (référentiel des métiers, `opportunites:apprendre`), `Billing/PlanDroits` + middleware `plan.droit` (droits par plan sur les routes IA, lettres et chasses ; `window.PH_PLAN` et classe `ph-sans-ia` posés par `sidebar.php`), menus « Mes outils » / « Aide » (`config/ph_nav.php` : `outils`, `desc`, `aide`).
- **Lot 6 (D-046)** : `Relation/Correspondance` + `Relation/Alertes` + `Jobs\TacheAlertes` (alertes à la fin de `Chasse::terminer`, après un dépôt ou un message WhatsApp ; regroupement dans `opportunites:apprendre`), `Relation/DepotOffre` + `DepotOffreController` (`/publier-une-offre`, `/recruteur/{jeton}`, vues Blade `resources/views/opportunites/`), `WhatsApp/WhatsApp` + `WhatsApp/DecoupeurOffres` + `WhatsApp/LectureMessage` + `Jobs\TacheMessageWhatsApp` + `WhatsAppController` (`/interne/whatsapp/*` hors CSRF, `/webhooks/whatsapp`), `Administration/Detecteur` (onglet « Détecteur » de `admin_offres_emploi`, actions dans `admin_api_admin_offres_emploi_api`).

---
- **Annonces déposées (D-089)** : `Relation/AnalyseAnnonce` (lecture sans IA, appelée par la page du recruteur, par l'administration et de nouveau à l'envoi) puis `Relation/DepotOffre`.

### 13 bis. Lecture des documents importés (D-091)

`/api/ai/extract` → `Support/Documents/TexteDocument` (PDF par `LecteurPdf`, Word, texte ; photo ou scan : texte déjà lu dans le navigateur) → `Support/Cv/OffreImportee` (offre d'emploi reconnue, D-131) ou `Support/Cv/CvTexteBrut` (rangement sans IA) → IA seulement si le résultat est incomplet et si `Services/Ai/LimiteIa` ne la dit pas épuisée (D-090). Limite d'appels : `Http/Middleware/LimiteParAction`, un compteur par action.

### 13 ter. Centre de commandement (D-095)

`/admin/commande` → `app/Legacy/admin_commande.php` + `public/js/ph-commande.js` + `public/css/ph-commande.css`, réservé à qui voit toute l'administration.
Calculs dans `App\Services\Commande` : `Chiffres` et `Ventes` (argent réel ou essais), `Trafic` (visites, middleware `SuiviTrafic`), `Mesures` (IA, pages, erreurs), `Securite` et `AdressesBloquees` (middleware `AdresseBloquee`),
`Controles` (anti-fraude), `Sante` (état du site), `Lecture` (explication écrite, avec ou sans IA). Tables : `visites_site`, `adresses_bloquees`, `mesures_ia`, `mesures_pages`, `erreurs_site`.
Temps d'affichage et erreurs du navigateur : `POST /api/mesure`, envoyé par `ph_live.js`.
Retraits : `ReseauxRetrait` (réseaux et numéros), `NumerosRetrait` (table `retrait_numeros`, lignes scellées), `public/js/ph-retrait.js`.
Soldes des passerelles (D-101) : `SoldesPasserelles` (lecture seule), `admin__soldes.php`, `admin_api_admin_soldes_{lire,cle}.php`, `public/js/ph-soldes.js`, `public/css/ph-soldes.css`, logos `public/img/passerelles/`.
Devises (D-103) : `Support/Paiement/{Devises,TauxChange,ErreursPasserelle}`, `Admin/DeviseController` (POST `/api/admin/devise`), `admin__choix_devise.php`, `public/js/ph-devise.js`, `public/css/ph-devise.css`, tâche `taux-change` (7 h et 17 h).
Blocs fixes (D-122) : `BlocsFixes` sort les gros scripts et styles des pages connectées dans `public/blocs/` (non publié, fabriqué sur place) ; entourer de `ph_val()` toute valeur PHP placée dans un gros script. Portfolios publics (D-121) : `SeoController::portfolios()`, vue `public/portfolios.php`, même source de données que `Legacy/social.php`.

Films (D-117, D-118, D-123) : `Ecrans::film()` et `Ecrans::adresseFilm()` donnent le film et son image (`public/img/demos/`) ; `accueil-demos.js` les montre à la place de l'iframe, `ph-vrai.js` dans les cartes de portfolio ; films refaits par `tools/dev/filmer-demos.mjs`. Pages préparées avant le clic : `InjectLiveScript::avance()`.

Page Modèles (D-104) : `/modeles` → `SeoController::modeles`, gammes dans `App\Services\Seo\Galerie` (cache de 10 minutes), vue `public/modeles.php`, `public/js/ph-modeles.js` (un mouvement par gamme), `public/css/ph-modeles.css`, images `public/img/galerie/`.

Pages publiques (D-105) : en-tête `app/Legacy/pub__entete.php` (`ph-entete-public.css` / `.js`), pied de page `app/Legacy/pub__footer_public.php`, liens `pub__liens_site.php`. Vrais modèles : `/modeles/vrai/{cv|lettre}/{modele}` → `SeoController::vrai` → `Galerie::feuille` (cache 1 h, sans script) ; carte `<span class="vrai" data-vrai data-l>` remplie par `public/js/ph-vrai.js` (style `ph-vrai.css`), qui ouvre aussi la fenêtre des liens `data-grand` et fait défiler les portfolios (`data-defile`). Marque : `App\Services\Marque` sert `/marque/{icone-32,icone-180,icone-192,icone-512,adaptable-512}.png` `/marque/partage.jpg` et `/favicon.ico` à partir du logo et du nom enregistrés (copies dans `storage/app/marque`).

### 13 quinquies. Plan conseillé avant un paiement à l'unité (D-098)

`PaymentPagesController::itemPage` → `Billing/ConseilAbonnement::pour()` (null = rien à proposer) → `CONSEIL` dans `payer.php` et `payer-cv.php` → `public/js/ph-conseil.js`, qui ouvre la fenêtre ou lance le paiement directement.
Réponses : `POST /api/utilisateur/conseil-abonnement`. Retour après l'abonnement : `GET /utilisateur/apres-abonnement/{type}/{id}`. Bilan : `ConseilAbonnement::bilan()` dans `admin_subscriptions_index.php`.

### 13 sexies. Plan d'un nouveau compte et relances (D-143)

`PlanService::depart()` (plan à 0, sinon aucun) et `suiteInscription()` servent à l'inscription par e-mail, à Google / Facebook et aux visiteurs. `/register` sans plan affiche `auth/choisir-formule.php`.
`RelancesAbonnement` est lancé chaque heure par `ph:abonnements-relance` ; mémoire des envois dans `settings`, clé `relances_abo_<id>` (aucune table).

### 13 octies. Durée des plans et e-mails automatiques (D-145)

`PlanService::demarrer()` pose la date de fin d'un plan à 0 limité ; `secours()` donne le plan qui prend la suite (à 0 et sans limite) ; `dejaUtilise()` lit `usage_plan` (`droit` = `plan_zero`, `periode` = numéro du plan).
`Services/EnvoisAuto` : une clé `envoi_<sorte>` dans `settings`, lue par `Relances` et `RelancesAbonnement` avant tout envoi ; réglage : `POST /api/admin/subscriptions/courriels`.

### 13 nonies. Passerelles de paiement (D-146)
`Services/Payment/Passerelles.php` dit qui encaisse (`moyens_paiements.passerelle`) et chez qui relire un paiement (préfixe de la référence). `MonerooClient` et `FedapayClient` ont les mêmes méthodes (`initialize`, `verify`) ; la réponse de FedaPay est traduite dans la forme lue par `MonerooPaiement`, et suit donc les mêmes contrôles de `PaymentService`. Les colonnes `moneroo_*` servent aux deux. Réglages : `MoyensAdmin.php`.

### 13 septies. Services à l'unité (D-144)

`Services/Billing/Tarifs` lit `tarifs_services` et tient le compte des achats. Un achat est une ligne de `paiement_cv` (`cv_id` 0, `service`, `quantite`, `modifications`), donc soldes, ventes et historiques le comptent déjà ; l'usage est dans `usage_service`, une ligne par document.
Le middleware `plan.droit` utilise d'abord le plan, puis un achat ; sinon il répond 403 avec `achat`, que `public/js/ph-achat.js` montre dans une fenêtre. Page : `/utilisateur/service/{code}` ; paiement : `POST /api/utilisateur/service/init` ; réglage : `POST /api/admin/subscriptions/services`.
Prix de création d'un CV ou d'un portfolio : toujours dans `abonnements.prix_creation_*`, écrits pour tous les plans à la fois.

### 13 quater. Revue du 27/12/2026 (D-096, D-097)

- **E-mails** : `Services/Courriel` (présentation, texte, désinscription) ← `Relances`, `Diffusion`, classes de `app/Mail`. Contrôle SPF/DKIM/DMARC : `ControleCourriel`.
- **Statistiques de l'utilisateur** : `StatsController` → `Services/Portfolio/Statistiques` → `resources/views/user/stats.php`, `public/js/ph-stats.js`.
- **Reçus** : `RecuController` → `Services/Payment/Recu` → `Support/Documents/PagePdf` (PDF sans bibliothèque).
- **Traductions** : `Services/Ai/Traducteur`. File d'attente des appels à l'IA : `Services/Ai/Places`.
- **Référencement** : middleware `Referencer` (301, en-têtes) et `SeoController` → `Support/Seo/Referencement`, textes dans `Services/Seo` (`Guides` réunit `GuidesPlus` et `GuidesMarque` ; `Metiers` ; `PaysEmploi` : offres réelles par pays), vues `resources/views/public` (`_fil.php` : où l'on est, `_voisins.php` : liens proches). Nouveau guide : une entrée dans un de ces fichiers et sa clé dans `Guides::CLES`. `IndexNow` : tâche de 05:00 (D-116).
- **Contenus et offres publiques** (D-125, D-126) : `MetiersDetail` et `GuidesDetail` complètent `Metiers` et `Guides` ; `ModeleWord` fabrique les .docx (`/telecharger/…`) ; `OffresVivantes` compte les annonces une fois par heure ; `OffrePublique` décide si une offre de recruteur a sa page.
- **Offre partagée** (D-174) : `OffrePartagee` donne l’extrait de `/emploi/{id}-{titre}` (jamais indexé) et les offres voisines (cache 15 min). **Adapter depuis une offre** (D-173) : `ph-adapter-cv.js` choisit le CV, passe un fichier par IndexedDB, et `studio.importer.js` (`arrivee`) le reprend.
- **Sécurité** : `une.a.la.fois` (`UneALaFois`), `Commande/{Garde,Relais}`, `Support/ImageSure`.
- **Installations** : `POST /api/application` → `Commande/Installations`.

## 12. Sécurité appliquée (rappel)

Voir `SECURITY.md` pour le détail des failles corrigées. Points structurants (✅ code lu) : CSRF sur toute écriture (sauf webhooks signés et formulaires publics limités),
déconnexion en POST, mots de passe 10 caractères + lettres + chiffres et bcrypt remis à niveau à la connexion, OTP hachés, sessions chiffrées et cookies `Secure`,
espace admin invisible (404) avec permissions par rubrique, envois de fichiers contrôlés par le contenu, en-têtes de sécurité, aucun `eval()` (affirmation de `SECURITY.md` v57).

❓ L'ancienne version de ce document affirmait « pas de SQL brut (Eloquent / Query Builder) » : c'est vrai pour le code natif, **pas pour les scripts hérités**,
qui utilisent des requêtes PDO préparées (`SECURITY.md` v57 : « toutes préparées ; fragments dynamiques en liste blanche ou entiers »).

### Base Mack des portfolios (D-129)

`views/portfolio/_mack.php` prépare les projets et rend les sections communes ; `_commun.php` (Marron, Clair, Lima, Ras, Solo), Nova et Side l'incluent. Le mouvement des projets est choisi par `data-effet`. Visuels des démonstrations : `public/img/demo-projets/`.

### Vidéos des portfolios (D-128)

`pf_video_thumb()` donne une adresse de notre site : `/miniature-video` (signée) la première fois, puis `/mini/video/<empreinte>.webp`, servie par le serveur web. `App\Services\MiniatureVideo` fabrique la copie ; `public/js/ph-video.js` prépare les cartes. Le pied de page commun (D-127) est dans `portfolio/_commun.php`.

Offres, tri et compréhension (D-132) : `JobSearchController` → `Opportunites/Recherche/Phrase` (métier, villes, pays, entreprise) → `JobSearchEngine::search` ; `Opportunites/Pipeline/Qualite` décide si une ligne est une vraie offre (enregistrement dans `Pipeline`, affichage par `JobSearchEngine::pasUneOffre`, alertes dans `Alertes`).

Suggestions par métier (D-133) : `public/js/ph-suggestions.js` (CV et portfolio) → `User\SuggestionController` (`GET` sans IA, `POST` avec IA et droit `texte_ia`) → `Services\Suggestions\SuggestionsMetier`. Fenêtre des éléments manquants : `PHRemplir.manques`. Mémoire du modèle gratuit : `AiModels::retenir`.

Effets de portfolio (D-135) : réglages `effets` et `survol` de `design_config` → `PortfolioDesign::apply` les pose sur `<html data-pf-effets>` et charge `portfolio-effets.js` et `.css`, seulement s'il y en a. Un nouveau modèle doit déclarer ses cartes dans `PARTIES` (`portfolio-effets.js`).

Taille des textes (D-106, D-137) : base dans `ph-typography.css` (chargée par toutes les pages), formulaires dans `ph-taille-formulaires.css`, jamais sous .875rem ; contrôlé par `tests/cv-studio/taille_textes_d137.php`.

Fidélité des textes de l'IA (D-136) : `CvAdaptService` et `LetterAiService` → `AiTextService::complete(…, $valide)` (réponse inutilisable : autre modèle) → `Services/Ai/Fidelite` (retire ce que le CV ne montre pas, calcule les durées). Envoi des documents : `PHPhoto.envoyer` (un second essai) et `PHPhoto.dabord` (lecture sur l'appareil).
