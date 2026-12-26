# Test de bout en bout : clic dans l'aperçu → champ du formulaire (vrai Chrome, 9 modèles réels)
1. Pour chaque modèle : `php tests/cv-studio/e2e/render.php cvclassique` (… cvgray, cvgreen, cvmoderne, cvnavy, cvorange, cvrouge, cvteal, cvtwocol) → écrit /tmp/e2e/<modèle>.html
   (un modèle par processus : cvgreen et cvteal déclarent la même fonction).
2. `node tests/cv-studio/e2e/click-target.cjs` (puppeteer-core + @sparticuz/chromium installés dans /tmp/pt) : clique de vrais textes (poste, employeur, années, puces) et vérifie le champ obtenu.
Dernier résultat : 81 réussis, 0 échoués.

## Scénario navigateur « rubriques » (menu ⋮, accordéon, rubriques ajoutées, signature, saut de page, page entière)
Banc d'essai : `tests/cv-studio/e2e/browser/` — `page.html` (formulaire minimal reprenant le balisage de l'éditeur) + `server.cjs`
(sert `public/` et rend l'aperçu avec les VRAIS modèles PHP via `render_cfg.php`). Aucune base de données requise.
1. `node tests/cv-studio/e2e/browser/server.cjs` (port 8791)
2. `cp tests/cv-studio/e2e/browser/sections.cjs /tmp/pt/ && cd /tmp/pt && node sections.cjs` (puppeteer-core + @sparticuz/chromium installés dans /tmp/pt ; `SHOT_DIR=…` pour choisir où écrire les captures cvs-t1..t6.png)
Vérifie : menu ⋮ du formulaire, déplacement de sections entre colonnes (rendu du serveur, D-076), rubrique « Stages » ajoutée, signature dessinée → PNG → aperçu,
saut de page rendu et envoyé au serveur, clic dans le vide = page entière puis retour. Dernier résultat : 12 réussis, 0 échoués.
Limite assumée : ce banc n'est PAS l'éditeur Laravel réel (pas de session, pas de base) ; il valide les scripts et les modèles, pas l'enregistrement en base.

## Autres scénarios navigateur (même banc, même serveur `server.cjs`)
Tous : `cp tests/cv-studio/e2e/browser/*.cjs tests/cv-studio/e2e/browser/page.html /tmp/pt/ && cd /tmp/pt && SHOT_DIR=/tmp/shots node <nom>.cjs`
| Script | Vérifie | Dernier résultat |
|---|---|---|
| `latency.cjs` | écho à la frappe, rendu serveur appliqué en place, aucune barre de chargement, comparaison avec le rechargement complet | 7 / 7 |
| `patch-fidelity.cjs` | pour les 9 modèles : la page mise à jour en place est identique (DOM, hauteur) à un rechargement complet ; sections déplacées conservées | 54 / 54 |
| `patch-security.cjs` | HTML hostile (scripts, `on*`, `javascript:`) neutralisé ; nœuds du pont conservés ; message d'une fenêtre non parente ignoré | 7 / 7 |
| `import-photo.cjs` | bloc d'accueil de l'import sur ordinateur (explication, 2 choix, « Bientôt »), fenêtre Importer (« Comment ça marche », texte, fichiers filtrés, noms piégés, photo = fichier image, portfolio, erreur API, abandon à la fermeture), fenêtre Photo (refus des mauvais fichiers, recadrage, export carré JPEG), ⋮ formulaire et aperçu, Supprimer, téléphone 390 px | 81 / 81 |
| `import-mobile.cjs` | import sur téléphone (390 et 320 px) : 3 choix empilés pleine largeur, « Prendre une photo » (capture) / galerie, réduction d'une photo de 3000 px, GIF refusé, envoi allégé, « Touchez ici », pas de défilement horizontal | 40 / 40 |
| `levels.cjs` | sélecteurs de niveau (jauge 1-5, pastilles de langue) extraits de la vraie vue : pleine largeur, zones de toucher, états visuels, vrais clics, à 320 / 390 / 1280 px | 36 / 36 |
| `cvlist.cjs` | page « Mes CV » : VRAI composant `cv-list.php` rendu par `render_cvlist.php` (`/__cvlist?s=normal|vide|limite|editeur|xss`) ; 3 présentations + mémorisation (et anciennes valeurs), menu ⋮ (contenu par type de CV, clavier, clic extérieur, feuille du bas), renommer, dupliquer, fenêtre Partager (ajout, erreur, droits, retrait, Échap, focus), texte hostile, temps réel, 1280 / 390 / 320 px | 142 / 142 |
| `pubbanner.cjs` | bandeau « Votre CV est publié ! » : VRAI composant `cv-published-banner.php` rendu par `render_pubbanner.php` (`/__pubbanner?s=normal|long|xss&m=liste|editeur`) ; 1 ligne / bouton dessous sur téléphone, pleine largeur, couleurs du site, adresse tronquée, clic → aperçu, texte hostile, mode éditeur compact | 31 / 31 |
| `letterlist.cjs` | page « Mes lettres » : VRAI composant `letter-list.php` rendu par `render_letterlist.php` (`/__letterlist?s=normal|vide|limite|xss`) + VRAIE fenêtre « Partager » ; 3 présentations + mémorisation, miniatures par modèle, menu ⋮ (propriétaire / collaborateur), aperçu (vrai rendu), renommer, dupliquer, supprimer, création vierge / depuis un CV / depuis une offre (recherche, texte hostile), temps réel simulé, 1280 / 390 / 320 px | 142 / 142 |
| `tabbar.cjs` | barre du bas du téléphone : VRAI composant `sidebar.php` rendu par `render_sidebar.php` (toute adresse `/utilisateur/…` du banc) ; bosse SVG arrondie centrée sur l'onglet actif (centres comparés : elle déborde de 0,2 onglet de chaque côté) (320 / 360 / 390 / 428 / 768 px, 6 pages dont « Plus » et « aucun onglet »), lignes raccordées aux pieds, glissement au toucher (en cours de vol), départ depuis la position de la page précédente sans image à la position finale, mémoire corrompue ignorée, feuille « Plus », retour arrière, Ctrl+clic, mouvement réduit, clavier, paysage, bouton « + », ordinateur | 320 / 320 |
Le mode `?imp=1` de `page.html` ajoute la zone photo, la liste de portfolios et les ponts simulés `CvEditorState`, `fillCvForm`, `prefillFromPortfolio`; `server.cjs` simule `POST /api/ai/extract`
(la vraie API demande une clé IA) et sert `/__avatar.png`. `png.cjs` fabrique les images d'essai. La caméra est simulée par Chrome (`--use-fake-device-for-media-stream`).

## Scénarios ajoutés (même banc, même serveur)
| Script | Vérifie | Dernier résultat |
|---|---|---|
| `hover-controls.cjs` | cadre, poignée ⠿ et ⋮ au survol (tailles des captures), loupe sur les zones vides, texte non sélectionnable, ordinateur et téléphone | 34 / 34 |
| `ai-suggest.cjs` | « Suggestions de l'IA » : panneau, chips, cartes, erreurs (502 / 500 non JSON / 429), champ clé vide, surlignage, fenêtre « remplacer / ajouter à la suite » (mode `?ai=1`) | 55 / 55 |
| `placement.cjs` | fenêtre « Emplacement… » : colonnes, positions, effet dans l'aperçu, saut de page avant | 28 / 28 |
| `save-dialog.cjs` | fenêtre Enregistrer / Publier : tailles, polices, boutons, copie du lien, sécurité des adresses, téléphone | 33 / 33 |
| `signature-dialog.cjs` | fenêtre Signature : 512 px, ✕ 34, onglets 46, zone 472 × 236, pastilles 24, police 213 × 36 (liste vers le haut, 3 aperçus), Valider 84 × 42, téléphone | 35 / 35 |
| `language-switch.cjs` | **24 langues** avec le VRAI dictionnaire (`/__ui/{lang}`, mode `?i18n=1`) : titres, libellés, `aria-label` composés, fenêtre « CV publié », saisies intactes, retour au français | 141 / 141 |
Nouveautés du banc : `server.cjs` sert `/__ui/{lang}` (appelle `tests/cv-studio/e2e/ui_dict.php`, qui lit les vraies traductions) ; `page.html` accepte `?i18n=1` (module `i18n` réel), et son formulaire prend toute la largeur
sous 700 px (comme `cv-editor.php`). Lancer : `NODE_PATH=/tmp/pt/node_modules SHOT_DIR=/tmp/shots node tests/cv-studio/e2e/browser/<nom>.cjs` (serveur : `node tests/cv-studio/e2e/browser/server.cjs`).

## Éditeur mobile (téléphone 390 / 320 px, tablette 820 px)
| Script | Vérifie | Dernier résultat |
|---|---|---|
| `mobile-preview.cjs` | barre du haut (8 icônes sur une ligne, nom masqué, nuage, menus ⋮ / langue / Renommer), bouton flottant + bulle, écran « Aperçu » plein écran, sélection tactile d'une section (cadre, ⠿, ⋮, « ✎ Modifier »), panneaux en feuille, retour (flèche, geste, Échap), Télécharger, repassage en largeur ordinateur | 61 / 61 |
Mode `page.html?mob=1` : le balisage de la barre du haut et de la barre d'outils est **extrait de `resources/views/user/cv-editor.php`** par `/__editor_chrome` (`tests/cv-studio/e2e/editor_chrome.php`) — on teste le vrai balisage. Écran tactile simulé (`isMobile`, `hasTouch`).

## Scénarios du lot #44 (même banc, même serveur `server.cjs`)
| Script | Vérifie | Dernier résultat |
|---|---|---|
| `letter-editor.cjs` | éditeur de lettre : VRAI composant (`render_letter_editor.php`) + VRAI moteur de rendu (`render_letter_post.php`) ; aperçu sans clignotement, enregistrement automatique, modèles / couleurs / polices / langues, CV, offres, assistant, lecture seule, contenu hostile, **suivi du champ sélectionné**, téléphone 390 / 320 px | 193 / 193 |
| `align.cjs` | alignement gauche / centré / droite des rubriques ajoutées : menu ⋮, boutons de la signature, effet dans l'aperçu, annuler / refaire, téléphone | 37 / 37 |
| `ai-wrap.cjs` | bouton « Suggestions IA » pleine largeur quand il passe à la ligne (320 / 360 / 390 / 1280 px), barre d'outils resserrée | 32 / 32 |
| `follow.cjs` | l'aperçu défile jusqu'à la zone du champ sélectionné s'il ne la voit pas (haut ET bas), reste immobile si elle est visible, ignore le clic dans l'aperçu, la vue « page entière » et les valeurs piégées ; téléphone : s'ouvre sur la zone du dernier champ | 26 / 26 |
| `delete-confirm.cjs` | confirmation de suppression du CV : VRAI écouteur et VRAI bouton extraits de `cv-editor.php` ; Annuler / Échap / fond / Supprimer, titre cité, nom piégé, double clic, « Effacer le contenu » sans fenêtre par élément, feuille pleine largeur au téléphone | 31 / 31 |
| `portfolio-delete.cjs` | même confirmation dans l'éditeur de portfolio (`removeDynItem`, `removeSepItem`) ; fonctions extraites de `portfolio-editor.php`, aucun serveur nécessaire | 13 / 13 |
Autres fichiers : `render_sm.php` (rend un modèle de CV avec une situation matrimoniale donnée) · `../js/situation.test.cjs` (jsdom, saisie libre de la situation matrimoniale).
Tout lancer : `bash tests/cv-studio/e2e/browser/run-all.sh` (démarre le banc, enchaîne tous les scénarios, code de sortie 1 si l'un échoue ; `NODE_PATH` = dossier `node_modules` de puppeteer-core et @sparticuz/chromium).
