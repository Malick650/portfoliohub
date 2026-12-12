# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Projet

PortfolioHub : SaaS de portfolios, CV et lettres de motivation, **Laravel 12 (PHP ≥ 8.2)**, reconstruit à partir d'un ancien site PHP, en production sur alwaysdata.
Dépôt : `https://github.com/Malick650/portfoliohub`. Tout est **en français** (code, commentaires, documentation, échanges avec l'utilisateur).
Livraison « sans commande » : `vendor/` et `public/js/ph-react.js` (compilé) sont déposés sur le serveur, la base se migre seule au premier chargement.

## Démarrage de chaque session (sans qu'on le demande)

1. Lire `docs/README.md` (sommaire), le sommaire de `docs/DECISIONS.md`, les 2 dernières entrées de `docs/JOURNAL.md`, la section § 5 « Problèmes repérés » de `docs/ETAT_ACTUEL.md`.
2. `git status` et `git log --oneline -5` : savoir sur quelle branche on est et ce qui n'est pas publié. Pour une nouvelle tâche : `.\tools\dev\demarrer.ps1 -Branche <type>/<nom>`
   (revient sur `main` à jour, avec les fusions faites entre-temps par GitHub, puis crée la branche).
3. Pour la tâche : lire seulement les documents de la zone touchée (tableau « quel document » de `docs/README.md` ; `docs/CV_STUDIO.md` obligatoire avant de toucher au CV).

## Méthode de travail (règles permanentes D-032, D-033)

1. Consulter la documentation pertinente avant chaque tâche ; vérifier ce qui existe déjà dans le code avant de proposer.
2. Discuter des besoins jusqu'à ce qu'ils soient clairs ; préparer un plan avant toute modification importante ; **attendre la validation**.
   Une petite correction explicitement demandée vaut validation pour cette correction seulement.
3. Si une demande contredit une décision active de `DECISIONS.md`, le dire et attendre la réponse.
4. Après chaque modification réalisée et validée, **automatiquement** : tests pertinents, documentation, publication sur GitHub (cycle ci-dessous).
5. Seule une décision validée devient une fiche D-xxx ; une idée évoquée devient au plus une question Q-xxx « À trancher ».
6. Ne jamais déclarer un test réussi sans l'avoir exécuté. Terminer chaque intervention en listant les fichiers et documents modifiés, la branche, la demande de fusion et la version éventuelle.

## Cycle d'une correction (une commande par étape, résumés courts)

1. Branche : `.\tools\dev\demarrer.ps1 -Branche <type>/<nom-court>` (`feat`, `fix`, `docs`, `test`, `refactor`, `chore`).
2. Corriger. Tester : `.\tools\dev\tests.ps1` (ou `-Php` / `-Js` / `-Filtre <mot>`). Le poste donne les mêmes résultats que GitHub.
   Puis vérifier **de bout en bout sur le site local** (D-037) : `.\tools\dev\site-local.ps1` (http://127.0.0.1:8000, base locale, comptes de test dans `docs/prive/COMPTES_TEST.md`),
   navigateur intégré ; les modifications directes de données de test se font dans `portfoliohub_local` uniquement.
3. Documenter dans les mêmes commits : entrée en tête de `docs/JOURNAL.md` (modèle en haut du fichier) ; `docs/ETAT_ACTUEL.md` si un problème, un test ou une fonctionnalité change ;
   `docs/DECISIONS.md` si une décision est prise ; `docs/ARCHITECTURE.md` ou le document du module si la structure change.
4. Publier : écrire le message de commit dans un fichier (format « type: description » en français, terminé par la ligne `Co-Authored-By`), puis
   `.\tools\dev\publier.ps1 -Branche <branche> -Message <fichier> -Titre "<type>: …" [-Corps <fichier.md>]` (contrôle des fichiers interdits et des secrets inclus).
5. Fusion : **automatique**. `publier.ps1` active la fusion automatique ; `main` est protégée et GitHub fusionne seul dès que « Tests PHP » et « Tests JavaScript (jsdom) »
   sont verts. Ne pas surveiller la vérification en boucle. Si elle échoue, la demande reste ouverte : corriger sur la même branche et republier.
6. Mise en production : déposer le code (voir `docs/DEPLOIEMENT.md`), puis `.\tools\dev\version.ps1 -Version vX.Y.Z -Notes <fichier.md>` (correctif +0.0.1, fonctionnalité +0.1.0).
7. Revenir en arrière : `git revert <commit>` publié par le même cycle, ou redéploiement d'une étiquette précédente. Jamais de `push --force` sur `main`.

Détail des outils : `tools/dev/README.md`. Fichiers temporaires (messages de commit, notes) : dossier de travail de la session, jamais dans le dépôt.

## Ce qui ne doit jamais être publié

`.env` et toute valeur secrète, `vendor/`, `node_modules/`, journaux, ancien dossier `uploads/`, fichiers des utilisateurs de `public/uploads/` (avatars, photos), notes privées `docs/prive/`.
Aucun secret ni donnée personnelle de la production dans la documentation. `tools/dev/verifier.ps1` (appelé par `publier.ps1`) bloque ces cas.

## Base de production (D-031)

Le `.env` local est **celui de la production** (MariaDB alwaysdata, `PH_AUTO_HEAL=true`, vrais secrets) ; détails d'accès : `docs/prive/PRODUCTION.md` (local, non publié).
- Lecture : permise pour vérifier avant une mise en production, avec `PH_AUTO_HEAL=false` et une session SQL en lecture seule ; minimum de données personnelles.
- Écriture (migrations, `ph:heal`, `ph:keys --apply|--migrate`, données) : seulement si elle figure dans un **plan validé**, après `php artisan migrate --pretend` et sauvegarde des tables touchées ;
  opération destructive : confirmation juste avant. Consigner dans `JOURNAL.md`.
- Tests : toujours isolés (SQLite en mémoire, fait par `tools/dev/tests.ps1`). `php artisan serve` avec le `.env` tel quel : exclu hors plan validé (l'auto-réparation écrirait).

## Poste de développement (Windows, PowerShell 5.1)

- Fins de ligne LF partout (`.gitattributes`, `core.autocrlf=false`) : ne pas réintroduire de CRLF (les tests découpent le code entre des repères).
- Git et GitHub CLI installés ; compte GitHub `Malick650` connecté (`gh auth status`). Ne jamais demander ni manipuler les identifiants : `gh auth login` est lancé par l'utilisateur.
- Les scripts `tools/dev/*.ps1` rechargent le PATH eux-mêmes ; hors scripts, dans un nouvel appel PowerShell : `$env:Path = [Environment]::GetEnvironmentVariable('Path','Machine') + ';' + [Environment]::GetEnvironmentVariable('Path','User')`.
- Messages de commit : toujours par fichier (`git commit -F`), un here-string PowerShell n'est pas transmis à Git. `ConvertFrom-Json` : entourer de parenthèses pour itérer un tableau.
- PHP local : `gd` actif, certificats `C:\php\cacert.pem` (copie du paquet de certificats de Git, valable aussi pour `SSL_CERT_FILE`).

## Architecture en bref (détail : `docs/ARCHITECTURE.md`)

- **Deux chemins de code** : contrôleurs natifs (`app/Http/Controllers/{Auth,User}` → `app/Services/`) et **scripts hérités** `app/Legacy/*.php` (`pub_`, `user_`, `admin_`, `admin_api_`, `cron_`)
  appelés par `->defaults('script', '<nom>')` et exécutés par `app/Support/Legacy/Runtime.php`. Dans un script hérité : `ph_exit()` / `ph_header()` / `ph_status()`, jamais `exit` / `header()` ;
  un `catch (Exception)` relance les exceptions HTTP d'`abort()` (D-004). Toute l'administration est héritée (`routes/admin_legacy.php`, généré).
- **Vues** : surtout `.php` purs. Des tests découpent du code dans `resources/views/user/cv-editor.php` et `portfolio-editor.php` : y déplacer du code casse des tests.
- **Base** : migrations idempotentes appliquées automatiquement en production (D-005, D-006) ; ne jamais modifier ni supprimer de données sans décision.
- **Fichiers** : `public/uploads/` = fichiers des utilisateurs, jamais remplacés ; passer par `App\Services\MediaStore`.
- **Temps réel** : PH_LIVE, couche React, liens publics en direct : aucune action ne doit recharger la page (D-009).
- **CV Studio** : principes et ordre des modules : `docs/CV_STUDIO.md` § 2, § 3, § 21.
