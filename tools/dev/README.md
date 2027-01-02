# Outils de développement (`tools/dev/`)

Une commande par opération courante, avec un résumé court. Prérequis une fois par poste : Git, GitHub CLI connecté (`gh auth login`), PHP 8.2+ avec `gd`, Node.js, `npm install`.

| Commande | Rôle |
|---|---|
| `.\tools\dev\demarrer.ps1 [-Branche <type>/<nom>]` | revient sur `main` à jour (fusions faites par GitHub) et crée la branche de travail |
| `.\tools\dev\tests.ps1` | tests PHP + JavaScript, base isolée (SQLite en mémoire) ; `-Php`, `-Js`, `-Filtre <mot>`, `-Detail` |
| `npm run test:js [-- <mot>]` | tests JavaScript seuls (aussi utilisé par la vérification GitHub) |
| `.\tools\dev\verifier.ps1` | fichiers indexés : aucun fichier interdit, aucun secret (`scan-secrets.php`) |
| `.\tools\dev\publier.ps1 -Branche <type>/<nom> -Message <fichier> -Titre "<type>: …" [-Corps <fichier.md>] [-SansFusionAuto]` | contrôle, commit, envoi, demande de fusion, **fusion automatique** par GitHub dès que les tests sont verts |
| `.\tools\dev\fusionner.ps1 -Branche <type>/<nom>` | fusion manuelle immédiate, seulement si la vérification est déjà verte (cas d'une demande publiée avec `-SansFusionAuto`) |

`main` est protégée sur GitHub : fusion seulement par demande de fusion, avec les vérifications « Tests PHP » et « Tests JavaScript (jsdom) » vertes ;
ni réécriture d'historique ni suppression de `main`.
| `.\tools\dev\version.ps1 -Version vX.Y.Z -Notes <fichier.md> [-Commit <sha>]` | étiquette + publication de version sur GitHub |
| `tools/dev/installer.php` | installe une version **sur le serveur** depuis GitHub, en une ligne (mode d'emploi en tête du fichier) : empreintes vérifiées, sauvegarde, rien n'est écrit au moindre écart |
| `.\tools\dev\site-local.ps1 [-Port 8000]` | **vrai site local** (base MariaDB locale 127.0.0.1:3307, refuse de démarrer hors base locale) — D-037 |
| `.\tools\dev\site-local-import.ps1 -Fichier <export.sql>` | remplace la base locale par un export de la production, puis recrée les comptes de test |
| `tools/dev/repartiteur.mjs` | lancé par `site-local.ps1` : le site local sert plusieurs pages à la fois |
| `php tools/dev/site-local-comptes.php` | comptes de test (gratuit, premium, admin) + clés de paiement neutralisées dans la copie locale |

Règles : `docs/DECISIONS.md` D-033 (Git, GitHub, versions) et D-034 (outils et poste de développement).
