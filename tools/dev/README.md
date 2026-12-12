# Outils de développement (`tools/dev/`)

Une commande par opération courante, avec un résumé court. Prérequis une fois par poste : Git, GitHub CLI connecté (`gh auth login`), PHP 8.2+ avec `gd`, Node.js, `npm install`.

| Commande | Rôle |
|---|---|
| `.\tools\dev\tests.ps1` | tests PHP + JavaScript, base isolée (SQLite en mémoire) ; `-Php`, `-Js`, `-Filtre <mot>`, `-Detail` |
| `npm run test:js [-- <mot>]` | tests JavaScript seuls (aussi utilisé par la vérification GitHub) |
| `.\tools\dev\verifier.ps1` | fichiers indexés : aucun fichier interdit, aucun secret (`scan-secrets.php`) |
| `.\tools\dev\publier.ps1 -Branche <type>/<nom> -Message <fichier> -Titre "<type>: …" [-Corps <fichier.md>]` | branche, contrôle, commit, envoi, demande de fusion |
| `.\tools\dev\fusionner.ps1 -Branche <type>/<nom>` | fusion dans `main` seulement si la vérification GitHub est verte |
| `.\tools\dev\version.ps1 -Version vX.Y.Z -Notes <fichier.md> [-Commit <sha>]` | étiquette + publication de version sur GitHub |

Règles : `docs/DECISIONS.md` D-033 (Git, GitHub, versions) et D-034 (outils et poste de développement).
