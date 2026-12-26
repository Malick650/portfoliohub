# Documentation de PortfolioHub — sommaire

> Point d'entrée de toute intervention. Lire ce sommaire, puis les documents indiqués pour la zone touchée.
> Règles de consultation et de mise à jour : `CLAUDE.md` (racine du projet), section « Documentation permanente ».

## Documents permanents (à tenir à jour)

| Document | Contenu | Quand le lire | Quand le mettre à jour |
|---|---|---|---|
| [`ARCHITECTURE.md`](ARCHITECTURE.md) | fonctionnement d'ensemble : routes, scripts hérités et `Runtime`, vues, middlewares, base de données, fichiers envoyés, JavaScript, services externes | avant toute intervention qui touche plus d'une page | quand la structure change (nouveau mécanisme, middleware, dossier, service) |
| [`DECISIONS.md`](DECISIONS.md) | registre numéroté des règles à respecter (D-xxx) et des questions à trancher (Q-xxx) | **avant chaque intervention** (au moins le sommaire et les fiches de la zone) | quand une décision est prise, remplacée ou abandonnée |
| [`ETAT_ACTUEL.md`](ETAT_ACTUEL.md) | fonctionnalités, zones sensibles, tests disponibles et leur dernier résultat **réellement exécuté**, problèmes repérés | avant de corriger ou de faire évoluer une fonctionnalité | quand une fonctionnalité, un test ou un problème change |
| [`JOURNAL.md`](JOURNAL.md) | suivi des évolutions : une entrée datée par intervention | pour savoir ce qui a été fait récemment | **après chaque intervention** qui modifie un fichier |

## Documentation par module (détaillée)

| Document | Module | Fichiers principaux |
|---|---|---|
| [`CV_STUDIO.md`](CV_STUDIO.md) | éditeur de CV avec aperçu en direct (à lire **avant** toute modification du CV) | `app/Support/Cv/`, `public/js/cv-studio/`, `config/cv_studio*.php`, `resources/views/cv/templates/` |
| [`LETTRES.md`](LETTRES.md) | lettres de motivation | `app/Services/Letter/`, `app/Support/Letter/`, `resources/views/letter/`, `public/js/letter/` |
| [`SIDEBAR.md`](SIDEBAR.md) | menu de l'espace utilisateur (barre latérale + barre du bas mobile) | `config/ph_nav.php`, `app/Support/Ui/UserNav.php`, `resources/views/user/partials/sidebar.php` |
| [`SUPPORT_PAGE.md`](SUPPORT_PAGE.md) | page Support (conversation, pièces jointes) | `resources/views/user/support.php`, `public/js/user-support.js`, `SupportController` |
| [`DESIGN_SYSTEM.md`](DESIGN_SYSTEM.md) | typographie, boutons, couleurs | `public/css/ph-typography.css`, `public/css/ph-buttons.css` |
| [`SECURITY.md`](SECURITY.md) | failles de l'ancien site corrigées, CSP, compléments de sécurité par version | `app/Http/Middleware/`, `MediaStore`, `SecretVault` |
| [`DEPLOIEMENT.md`](DEPLOIEMENT.md) | mise en ligne sur alwaysdata (première installation, mises à jour, versions) | `LISEZMOI.txt`, `.htaccess`, `public/` |

## Archive

| Document | Contenu |
|---|---|
| [`MIGRATION_STATUS.md`](MIGRATION_STATUS.md) | historique de la reconstruction Laravel, v45 → v58 et état de décembre 2026. **Gelé** : les nouvelles évolutions vont dans `JOURNAL.md`. |
| [`NOTES_V63.md`](NOTES_V63.md) | notes du propriétaire sur ses corrections du 21 au 25/12/2026 (maquette v63). **Archive** : résumé dans `JOURNAL.md`, choix dans D-063. |

## Quel document pour quelle intervention ?

| Je touche… | Je lis d'abord |
|---|---|
| une route, un contrôleur, un middleware | `ARCHITECTURE.md` § 2, 3, 5 · `DECISIONS.md` D-003, D-010, D-014 |
| un script de `app/Legacy/` ou l'administration | `ARCHITECTURE.md` § 4 · `DECISIONS.md` D-004, D-011 |
| une migration, un modèle, le seeder, une opération sur la base de production | `ARCHITECTURE.md` § 7 · `ETAT_ACTUEL.md` § 1 · `DECISIONS.md` D-005, D-006, **D-031** |
| un envoi de fichier, une photo, `public/uploads` | `ARCHITECTURE.md` § 8 · `DECISIONS.md` D-008, D-022 |
| une page qui doit se mettre à jour seule | `ARCHITECTURE.md` § 9 · `DECISIONS.md` D-009 |
| l'éditeur de CV ou un modèle de CV | `CV_STUDIO.md` · `DECISIONS.md` D-015 à D-019 |
| les lettres de motivation | `LETTRES.md` · `DECISIONS.md` D-023 |
| le menu utilisateur | `SIDEBAR.md` |
| le support | `SUPPORT_PAGE.md` |
| le style d'une page | `DESIGN_SYSTEM.md` · `DECISIONS.md` D-020, D-021 |
| les paiements, les clés, les secrets | `ARCHITECTURE.md` § 7.4, 10 · `SECURITY.md` · `DECISIONS.md` D-007 |
| les tests, les outils de développement | `ETAT_ACTUEL.md` § 4 · `tools/dev/README.md` · `DECISIONS.md` D-027, D-028, D-034 |
| la façon de travailler (besoins, plan, validation, documentation) | `CLAUDE.md` « Méthode de travail » · `DECISIONS.md` D-032 |
| Git, GitHub, versions, retour arrière, mise en ligne | `CLAUDE.md` « Git et GitHub » · `DECISIONS.md` D-033 · `DEPLOIEMENT.md` |

## Repères utilisés dans la documentation

- ✅ **Vérifié** : constaté dans le code ou par exécution (avec la date quand elle compte).
- 🔎 **Déduit** : conclusion tirée de la lecture du code, non confirmée par exécution.
- ❓ **À vérifier** : point incertain, contradictoire ou dépendant de l'hébergement.
- 📄 **Affirmé par un document** : repris d'un document existant sans nouvelle vérification.
