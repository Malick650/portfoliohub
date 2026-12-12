# Design system — typographie, boutons, pages

## Typographie
- Police unique : **Inter** (variable, auto-hébergée dans `public/fonts/inter/`, licence SIL OFL, aucun appel à un CDN).
- `public/css/ph-typography.css` déclare les `@font-face` et des **alias** pour les anciens noms `Nunito`, `DM Sans`, `Syne`, `Instrument Serif` : tout le CSS existant qui les cite résout vers Inter sans réécriture page par page.
- Les layouts `app.blade.php` et `auth.blade.php` et les pages legacy chargent ce fichier après leur CSS.
- Pour une nouvelle page : lier `ph-typography.css`, utiliser `font-family: Inter, system-ui, sans-serif`.
- Exclus : les modèles de CV/portfolio et leurs aperçus (ils gardent leurs polices).

## Graisses et tailles (lot A, 12/12/2026 — D-035)
- Référence : la barre latérale (13 à 15 px, graisses 500 à 650). **Aucune graisse au-delà de 650** dans l'éditeur de CV et « Mes CV » (`cv-studio.css`, `cv-list.css`, styles de `cv-editor.php`) :
  titres de page / de carte 650, titres de section et libellés de champs 600, texte courant 400-500. Un test PHP (« Lot A ») refuse le retour de 700 / 800.
- Téléphone (≤ 1024 px) : titres de section 1rem, libellés .85rem, champs 46 px de haut **à 16 px** (en dessous, l'iPhone zoome à la saisie), boutons d'icône 34 à 38 px.
- Couleurs : les pages CV gardent leur bleu (`#173dff`, voir Q-003) **sur les boutons et les accents seulement** ; jamais de grands fonds colorés (bandeaux, cartes).

## Boutons
- Règles communes (`button`, `.btn`, `[class*="btn-"]`) : police héritée, graisse 600, `font-feature-settings` d'Inter. Les couleurs restent celles de chaque page.

## Boutons communs `.phb` (`public/css/ph-buttons.css`)
Une seule forme pour tout le site : angles de 10 px, 40 px de haut (34 px en `--sm`), graisse 650. Variantes : `phb--primary` (dégradé #667eea → #764ba2, **une seule par zone**),
`phb--soft` (teinte de la marque), `phb--line` (contour neutre), `phb--glass` (sur fond sombre), `phb--danger` / `phb--danger-solid` (rouge, réservé aux actions destructives).
Modificateurs : `phb--sm`, `phb--lg`, `phb--block`, `phb--icon`. Zone tactile ≥ 40 px, focus visible, état désactivé explicite. Appliqué à : page publique du CV, abonnement, liste des CV et des lettres,
fenêtres de création / partage / aperçu. **À généraliser page par page** (les anciennes pages gardent leurs boutons tant qu'elles ne sont pas reprises).
Règle de couleur : une seule famille (#667eea → #764ba2 + neutres) ; le rouge ne sert qu'aux erreurs et à « Supprimer » ; pas de vert / orange décoratifs.

## Page publique du CV (`public/css/cv-public.css`)
En-tête `.cvp-top` (dégradé de la marque, filet lumineux), boutons « Télécharger » et « Créer mon CV » en `.phb`. Le **nom de la plateforme** vient toujours de la base
(`Setting::platformName()` / `$dynamicAppName`, réglage de l'administrateur) : ne jamais l'écrire en dur dans une vue.

## Page Abonnement (`public/css/user-abonnement.css`, vue `user/abonnement.php`)
Cartes de formules et jauge d'usage dans la même famille de couleurs ; le rouge n'apparaît que pour un abonnement expiré. Données calculées par le contrôleur (`is_active`, `expires_at`, `pct_used`) — la vue n'effectue aucun calcul métier.

## Panneau Suggestions IA
- Styles : `.cvai-*` dans `public/css/cv-studio.css` ; logique : `studio.ai.js` ; groupe de boutons : `studio.richtext.js` (`addAction` avec option `secondary`).
