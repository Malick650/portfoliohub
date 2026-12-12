# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Projet

PortfolioHub : plateforme de portfolios, CV et lettres de motivation, reconstruite sous **Laravel 12 (PHP ≥ 8.2)** à partir d'un ancien site PHP.
Tout est **en français** (interface, commentaires, documentation, échanges) : écrire en français.

Livraison « sans commande » sur alwaysdata : `vendor/` et `public/js/ph-react.js` (compilé) sont livrés, la base se migre et se répare seule à la première requête.
Ne jamais introduire d'étape de compilation ou de commande obligatoire sur le serveur.

## Méthode de travail — règles permanentes (D-032), à appliquer sans qu'on le demande

1. **Consulter la documentation pertinente avant chaque nouvelle tâche** : `docs/README.md` (sommaire et « quel document pour quelle intervention »),
   le sommaire de `docs/DECISIONS.md` et les fiches de la zone, la section concernée d'`ARCHITECTURE.md` et d'`ETAT_ACTUEL.md`, le document du module
   (obligatoire : `CV_STUDIO.md` avant de toucher au CV), les dernières entrées de `JOURNAL.md`.
2. **Vérifier les fonctionnalités existantes avant de proposer une modification** : lire le code concerné, chercher ce qui existe déjà (service, route, composant, option),
   et le citer dans la proposition. Si la demande contredit une décision **active**, le dire et attendre la réponse.
3. **Discuter des besoins jusqu'à ce qu'ils soient clairement définis** : poser les questions qui changent la solution (périmètre, comportement attendu, cas limites,
   mobile / ordinateur, données touchées) ; reformuler le besoin avant de planifier.
4. **Préparer un plan avant toute modification importante du code** : fichiers touchés, étapes, impacts sur l'existant, opérations en production (D-031), tests prévus,
   documents à mettre à jour.
5. **Attendre la validation de l'utilisateur avant d'implémenter.** Une petite correction explicitement demandée (ex. « corrige P-13 ») vaut validation pour cette correction seulement.
6. **Après chaque modification réalisée et validée, mettre à jour automatiquement la documentation**, sans attendre qu'on le demande :
   - `docs/JOURNAL.md` : nouvelle entrée en tête (modèle en haut du fichier) ;
   - `docs/ETAT_ACTUEL.md` : si une fonctionnalité, un test, un problème ou l'état de la production change ;
   - `docs/ARCHITECTURE.md` ou le document du module : si la structure change.
7. **Enregistrer les nouvelles décisions techniques et fonctionnelles** dans `docs/DECISIONS.md` (une décision remplacée n'est jamais supprimée : statut « Remplacée par D-xxx »).
8. **Ne pas enregistrer comme décision définitive une simple idée évoquée en discussion** : seule une décision validée par l'utilisateur devient une fiche D-xxx ;
   une idée à garder devient une question Q-xxx « À trancher ».
9. **Exécuter les tests pertinents et présenter les résultats réels** (commande, nombre de réussites / échecs, ce qui n'a pas pu être testé et pourquoi).
   Ne jamais déclarer un test réussi sans l'avoir exécuté.
10. **Terminer en indiquant les fichiers du projet et les documents modifiés.**
11. **Publier automatiquement sur GitHub** chaque modification validée (D-033) : branche, commits, envoi, demande de fusion, fusion dans `main` après tests ;
    indiquer à la fin la branche, les commits et l'adresse de la demande de fusion.

Une intervention de pure lecture (question, analyse) ne demande pas d'entrée au journal, sauf si elle établit un fait utile (problème repéré, test exécuté, état de la production) :
le reporter alors dans `ETAT_ACTUEL.md`.

## Documentation permanente (`docs/`)

| Document | Rôle |
|---|---|
| `docs/README.md` | sommaire, quel document lire selon la zone touchée |
| `docs/ARCHITECTURE.md` | fonctionnement d'ensemble (routes, scripts hérités, `Runtime`, vues, middlewares, base, fichiers, JavaScript) |
| `docs/DECISIONS.md` | règles à respecter (D-xxx) et questions à trancher (Q-xxx) |
| `docs/ETAT_ACTUEL.md` | fonctionnalités, zones sensibles, état de la production, tests et derniers résultats exécutés, problèmes repérés |
| `docs/JOURNAL.md` | suivi des évolutions, une entrée par intervention |
| `docs/CV_STUDIO.md`, `LETTRES.md`, `SIDEBAR.md`, `SUPPORT_PAGE.md`, `DESIGN_SYSTEM.md`, `SECURITY.md` | documentation par module |
| `docs/MIGRATION_STATUS.md` | archive gelée (v45 → v58) : ne plus la compléter |

Règles d'écriture : distinguer ✅ vérifié (avec date), 🔎 déduit, ❓ à vérifier, 📄 repris d'un document ; dates en entier (JJ/MM/AAAA) ;
aucun secret (valeur du `.env`, clé, mot de passe) ni donnée personnelle de la production dans la documentation.

## Git et GitHub (D-033)

- Dépôt public `portfoliohub` ; `main` = stable ; une branche par tâche (`feat/…`, `fix/…`, `docs/…`, `test/…`, `chore/…`) ; commits en français « type: description ».
- Avant chaque commit : `git status` ; vérifier qu'aucun fichier exclu (`.env`, `vendor/`, `uploads/`, photos de `public/uploads/`, `docs/prive/`, journaux) n'est ajouté,
  et qu'aucune valeur secrète du `.env` n'apparaît dans les fichiers ajoutés (comparaison sans affichage).
- La documentation mise à jour va dans les mêmes commits que le code. Fusion dans `main` seulement si la vérification automatique (`.github/workflows/tests.yml`) est verte.
- Étiquette `vX.Y.Z` à chaque mise en production. Retour arrière par `git revert` ou redéploiement d'une étiquette ; jamais de `push --force` sur `main` sans accord.
- Ne jamais demander ni manipuler les identifiants GitHub : la connexion se fait par `gh auth login`, lancée par l'utilisateur (compte `Malick650`, déjà connecté le 12/12/2026).
- Sur ce poste, avant toute commande `git` / `gh` : recharger le PATH et neutraliser `SSL_CERT_FILE` (variable invalide, P-19) :
  `$env:Path = [Environment]::GetEnvironmentVariable('Path','Machine') + ';' + [Environment]::GetEnvironmentVariable('Path','User'); $env:SSL_CERT_FILE = $null`.
  Messages de commit : passer par un fichier (`git commit -F <fichier>`), un here-string PowerShell n'est pas transmis.

## Base de production et poste local (D-031) — à lire avant de lancer une commande

Le `.env` de cette copie est **celui de la production** (MariaDB alwaysdata, `APP_ENV=production`, `PH_AUTO_HEAL=true`, vrais secrets).
Lecture **et** écriture sont possibles depuis ce poste. Détails d'accès sensibles (droits du compte, P-17) : `docs/prive/PRODUCTION.md`, note locale **non publiée** sur GitHub.

- **Lecture** : libre pour analyser et préparer, avec `PH_AUTO_HEAL=false` ; lire le minimum de données personnelles, n'en recopier aucune.
- **Écriture** (migrations, `ph:heal`, `ph:keys --apply` / `--migrate`, données) : seulement si l'opération figure dans un **plan validé** ; avant, contrôle en lecture
  (`php artisan migrate --pretend`) et sauvegarde des tables touchées si des données existantes changent. Opération destructive ou irréversible : confirmation juste avant.
  Chaque écriture est consignée dans `JOURNAL.md`.
- Repli si l'écriture devient impossible : travailler en local (tests isolés) et laisser l'auto-réparation migrer au déploiement.
- `php artisan serve` avec le `.env` tel quel : exclu hors plan validé (l'auto-réparation écrirait sans contrôle).

Pour les **tests** (et toute commande qui n'a pas besoin de la production), isoler la base (D-028) :

```powershell
$env:DB_CONNECTION='sqlite'; $env:DB_DATABASE=':memory:'; $env:DB_HOST='127.0.0.1'; $env:DB_PORT='1'; $env:DB_USERNAME='test'; $env:DB_PASSWORD='test'; $env:PH_AUTO_HEAL='false'; $env:CACHE_STORE='array'; $env:MAIL_MAILER='array'; $env:OPENROUTER_API_KEY='cle-factice-hors-ligne'
```

Ne pas isoler avec une base MariaDB factice : chaque connexion refusée coûte environ 3 s sur ce poste (démarrage de plus de 60 s).
L'extension PHP `gd` n'est pas chargée sur ce poste (un test l'utilise). Les variables `$env:` ne persistent pas d'un appel PowerShell à l'autre : les redéfinir à chaque commande.

## Commandes

Pas de PHPUnit, pas de linter, pas de Vite : lanceurs de tests maison (détail et derniers résultats : `docs/ETAT_ACTUEL.md` § 4).

```powershell
php tests/cv-studio/run.php           # tests PHP (CV Studio, lettres, support, menu) — base isolée, IA simulée ; environ 3 min
php tests/cv-studio/run.php Lettres   # seulement les groupes dont le nom contient « Lettres »
```

Sur ce poste Windows, 163 vérifications de `run.php` échouent pour des raisons d'environnement (GD absent, JSON abîmé par `escapeshellarg()`) : voir `ETAT_ACTUEL.md` P-15, P-16.

```powershell
# tests jsdom : un fichier = un test autonome ; NODE_PATH doit contenir jsdom (absent sur ce poste)
$env:NODE_PATH = "<chemin>\node_modules"; node tests/cv-studio/js/levels.test.cjs
```

Scénarios Chrome : `node tests/cv-studio/e2e/browser/server.cjs` (port 8791) puis `node tests/cv-studio/e2e/browser/<scénario>.cjs`, avec puppeteer-core + @sparticuz/chromium sur `NODE_PATH`
(voir `tests/cv-studio/e2e/README.md` ; écrits pour Linux : chemins `/tmp`, `bash run-all.sh`).

```powershell
npm install; npm run build:react                      # recompile public/js/ph-react.js depuis resources/js/react/ (fichier compilé livré)
node tools/cv-studio/tokenize-templates.mjs --check   # vérifie que les modèles de CV consomment les jetons --cv-*
```

Commandes qui écrivent en production (seulement dans un plan validé, D-031) : `php artisan migrate --force`, `php artisan ph:heal`, `php artisan ph:keys --migrate|--apply [--force]`, `php artisan schedule:run`.
Sans écriture : `php artisan migrate --pretend`, `php artisan migrate:status`, `php artisan ph:heal --check`, `php artisan ph:keys` (avec `PH_AUTO_HEAL=false`).

## Architecture en bref (détail : `docs/ARCHITECTURE.md`)

- **Deux chemins de code** : contrôleurs natifs (`app/Http/Controllers/{Auth,User}` → `app/Services/`) et **scripts hérités** `app/Legacy/*.php`
  (préfixes `pub_`, `user_`, `admin_`, `admin_api_`, `cron_`) appelés par `->defaults('script', '<nom>')` et exécutés par `app/Support/Legacy/Runtime.php`
  (session et PDO de Laravel, `ph_exit()` → `LegacyExit`, `ph_header('Location')` → `LegacyRedirect`, `sql_mode` assoupli le temps du script). Toute l'administration est héritée (`routes/admin_legacy.php`, généré).
  Dans un script hérité : jamais d'`exit` / `header()` natifs ; un `catch (Exception)` relance les exceptions HTTP d'`abort()` (D-004).
- **Vues** : surtout des `.php` purs, pas Blade. Des tests découpent du code dans `resources/views/user/cv-editor.php` et `portfolio-editor.php` : ne pas déplacer ce code à la légère.
- **Middlewares** (`bootstrap/app.php`) : `ForceHttps`, `EnsureDatabaseHealthy` en tête ; `InjectLiveScript`, `SecurityHeaders`, `EnsureAccountActive`, `MaintenanceMode` en fin ; alias `admin`, `can.admin:<rubrique>`.
- **Base** : migrations idempotentes appliquées automatiquement en production (déposer une migration = la lancer) ; jamais de modification ni de suppression de données sans décision.
- **Fichiers** : `public/uploads/` contient les fichiers des utilisateurs, à ne jamais remplacer ; passer par `App\Services\MediaStore`.
- **Temps réel** : PH_LIVE (`ph_live.js`), couche React (`/api/utilisateur/live/summary`), liens publics (`/api/live/version`) : aucune action ne doit recharger la page.
- **CV Studio** : principes et ordre des modules dans `docs/CV_STUDIO.md` § 2, § 3, § 21.
- Configuration métier : `config/portfoliohub.php` ; menu utilisateur : `config/ph_nav.php`.
