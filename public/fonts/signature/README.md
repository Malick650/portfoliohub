# Polices de la fenêtre « Signature » (onglet Taper)

Trois polices manuscrites libres (licence SIL Open Font 1.1 — textes `OFL-*.txt` à conserver avec les fichiers),
sous-ensemble latin au format WOFF2, auto-hébergées (aucun appel à un CDN : la CSP `font-src 'self'` suffit).

| Fichier              | Police          | Auteur / source                                  |
|----------------------|-----------------|--------------------------------------------------|
| dancing-script.woff2 | Dancing Script (600) | Impallari Type — Google Fonts, via @fontsource |
| great-vibes.woff2    | Great Vibes     | Robert Leuschke — Google Fonts, via @fontsource  |
| kaushan-script.woff2 | Kaushan Script  | Impallari Type — Google Fonts, via @fontsource   |

Déclarées dans `public/css/cv-studio.css` (section 15, `@font-face`) et listées dans `FONTS` de `public/js/cv-studio/studio.extras.js`.
Pour changer de police : remplacer le fichier, le `@font-face` et l'entrée de `FONTS` (nom de famille + libellé).
Caractères hors latin (cyrillique, arabe…) : le navigateur retombe sur `cursive`.
