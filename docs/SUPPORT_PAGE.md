# Page Support (côté utilisateur)

Conversation en direct avec l'équipe, **façon Messenger** (bulles, photos, fichiers, emoji, 👍), + colonne d'aide (compte, FAQ, conseils).
Sur téléphone la colonne d'aide devient un panneau plein écran (bouton « ? » de l'en-tête de la conversation).

| Rôle | Fichier |
|---|---|
| Vue (HTML, données injectées dans `window.PH_SUPPORT`) | `resources/views/user/support.php` |
| Style (préfixe `sp-`, une seule famille de couleurs : celle de la marque) | `public/css/user-support.css` |
| Comportement | `public/js/user-support.js` |
| Contrôleur / API | `App\Http\Controllers\User\SupportController` |
| Pièces jointes (règles, stockage, service des fichiers) | `App\Support\Chat\SupportAttachments` |
| Pièces jointes côté administration | `App\Http\Controllers\Admin\SupportFileController` + `app/Legacy/admin_support.php` + `app/Legacy/admin_api_admin_support_messages.php` |
| Migration | `database/migrations/2026_12_06_000001_add_attachments_to_support_messages.php` (**à exécuter : `php artisan migrate`**) |

## Interfaces serveur

| Méthode | Adresse | Rôle |
|---|---|---|
| `POST` | `/api/utilisateur/support/send` | Envoi (multipart) : `message` (facultatif s'il y a des fichiers) + `files[]` (5 max, 10 Mo chacun) → `{success, message:{id,sender,message,created_at,attachments[]}, error?}` |
| `GET` | `/api/utilisateur/support/messages?after=ID` | Nouveaux messages (interrogation toutes les 2,5 s) |
| `GET` | `/utilisateur/support/fichier/{message}/{n}` | Pièce jointe n° *n* d'un message **de l'utilisateur connecté** (404 sinon) |
| `GET` | `/admin/support/fichier/{message}/{n}` | Même fichier côté administration (permission « support ») |

## Ce que fait la zone de saisie (comme Messenger)

`[ 📎 fichier ] [ 🖼 photo ]  ( Écrivez votre message… 😊 )  [ 👍 → ➤ ]`

- **👍 ⇄ envoyer** : champ vide → le bouton est un pouce levé (un clic envoie 👍) ; dès qu'il y a du texte **ou un fichier**, il devient la flèche d'envoi.
- **Entrée** envoie sur ordinateur, **Maj + Entrée** = nouvelle ligne ; sur téléphone Entrée = nouvelle ligne (bouton d'envoi). Ctrl/⌘ + Entrée envoie toujours.
- **Fichiers** : boutons 📎 (tous types autorisés) et 🖼 (photos : galerie ou appareil photo du téléphone), **glisser-déposer** sur la conversation, **coller** une capture d'écran dans le champ. Ils s'affichent dans un **plateau** au-dessus de la saisie (vignettes / cartes, croix pour retirer).
- **Envoi** : XHR avec **pourcentage réel** d'envoi (barre sous la bulle). En cas d'échec la bulle reste, avec « **Réessayer** » / « Supprimer » (aucun texte ni fichier n'est perdu).
- **Affichage** : images en vignettes sans bulle (grille 1 / 2 / 3 / 4+ ; « +N » au-delà), clic → **visionneuse** plein écran (flèches, Échap, glisser le doigt, téléchargement) ; autres fichiers en **cartes** (extension, nom, taille, téléchargement) ; 1 à 3 **emoji seuls** en grand sans bulle ; liens `http(s)` cliquables (`rel="noopener noreferrer nofollow"`).
- **Emoji** : sélecteur (4 familles), insertion à la position du curseur.
- Les dates `created_at` sont en UTC en base ; l'heure et les séparateurs de jour (« Aujourd'hui », « Hier », date) sont calculés dans le fuseau du navigateur.
- Nouveaux messages : interrogation toutes les 2,5 s, suspendue quand l'onglet est caché ; bouton « aller au dernier message » avec compteur ; la conversation reste collée en bas quand une image se charge, que le plateau apparaît ou que le clavier s'ouvre (`ResizeObserver`).
- Téléphone : la hauteur suit `visualViewport` (`--sp-vh`) pour que la saisie ne soit jamais cachée par le clavier ni par la barre du bas.

## Fichiers acceptés et sécurité (`SupportAttachments`)

- **Types** : images (jpg, jpeg, png, gif, webp), PDF, Word (doc, docx), Excel (xls, xlsx), PowerPoint (ppt, pptx), OpenDocument (odt, ods), texte (txt, csv). **Refusés** : SVG, HTML, scripts, exécutables, archives.
- **Limites** : 5 fichiers par message, 10 Mo par fichier, 2000 caractères de texte, 5 messages par minute et par utilisateur (limites déjà en place), 20 envois/min (`throttle`).
  Le **serveur PHP doit autoriser ≥ 10 Mo** : `upload_max_filesize` et `post_max_size` (≥ 50 Mo conseillé). Au-delà du réglage serveur, l'utilisateur voit « Les fichiers sont trop volumineux ».
- **Le contenu est vérifié, pas le nom** : type détecté par `finfo`, image relue par `getimagesize`, PDF reconnu ; un « .png » qui contient du code est refusé.
- **Stockage privé** : `storage/app/private/support/<id utilisateur>/<nom aléatoire de 40 caractères>.<ext>` — **jamais dans `public/`**. Aucun lien direct : tout passe par les routes authentifiées ci-dessus (propriétaire du message, ou administrateur ayant la permission « support »).
- **Service du fichier** : images affichées en `inline` avec leur type exact ; tout le reste en `attachment` (`application/octet-stream`) ; `X-Content-Type-Options: nosniff` et `Content-Security-Policy` restrictive dans tous les cas.
- Le navigateur ne reçoit jamais le chemin disque ni le nom stocké (`SupportAttachments::forClient`). Toute adresse affichée est filtrée (même origine ou `blob:`), tout texte passe par `textContent`.

## Format en base

`support_messages.attachments` (TEXT, NULL = texte seul) : `[{"n":"capture.png","s":48213,"t":"image/png","k":"<nom disque>","i":1}]`
(`n` nom affiché, `s` octets, `t` type MIME détecté, `k` nom sur le disque, `i` 1 = image). `message` reste `NOT NULL` : un message sans texte stocke `''`.

## Côté administration

- La conversation affiche les pièces jointes de l'utilisateur (vignettes ouvertes dans un nouvel onglet, cartes de téléchargement).
- Liste des conversations, notifications et courriels aux administrateurs : un message sans texte s'affiche « 📎 nom du fichier » / « 📎 N fichiers ».
- **Avant la migration** la page d'administration continue de fonctionner en texte seul (la colonne est détectée).
- *Pas encore fait* : l'**envoi** de fichiers par l'administrateur vers l'utilisateur (la zone de réponse admin reste en texte). Le stockage, le service et l'affichage côté utilisateur le gèrent déjà : il reste à ajouter le champ fichier dans `admin_support.php`.

## Tests

`php tests/cv-studio/run.php Support` (règles, sécurité, branchements) · `NODE_PATH=/tmp/jt/node_modules node tests/cv-studio/js/support-chat.test.cjs` (comportement de la conversation, XHR simulé) · `php tests/cv-studio/e2e/support_attachments.php` (contrôleurs + disque + base SQLite temporaire).
