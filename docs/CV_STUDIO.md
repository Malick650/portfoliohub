# CV Studio — éditeur de CV avec aperçu en direct

> Document d'architecture. Public visé : une équipe qui reprend le code. Tout ce qui est décrit ici est dans les
> dossiers `app/Support/Cv/`, `public/js/cv-studio/`, `public/css/`, `config/cv_studio*.php`, `tools/cv-studio/`.

## 1. Ce que fait le studio

Sur ordinateur, l'éditeur de CV est séparé en deux affichages :

* **Liste** (`/utilisateur/cv`) : barre latérale visible, grille des CV.
* **Éditeur** (`/utilisateur/cv/{id}/edit` ou `?nouveau=1`) : barre latérale masquée, barre du haut (retour « ← CV », titre, annuler/refaire,
  langue, menu ⋮, Prévisualiser, Enregistrer, Télécharger), formulaire à gauche, **aperçu à droite**.

L'aperçu est le **vrai rendu du modèle choisi**, avec les données saisies (même non enregistrées), mis à jour à chaque frappe sans recharger
la page. Un clic sur une section de l'aperçu ouvre la partie correspondante du formulaire. Sous l'aperçu : Modèles, Police, Espacement,
Mise en page, Couleurs. Les champs de texte long ont une barre de mise en forme (gras, italique, souligné, lien, listes, alignement).

Sur mobile et tablette (< 1025 px) l'affichage d'origine est conservé.

## 2. Principes (à respecter dans toute évolution)

1. **Sans réglage, rien ne change.** Un CV dont `cv.design_config` est `NULL` doit s'afficher *exactement* comme avant. C'est vérifié par
   comparaison de captures (voir §8). On ne stocke que les **écarts** par rapport au modèle.
2. **Une seule source de vérité.** Le serveur produit le CSS et le HTML ; le JavaScript n'en refait pas. L'aperçu demande un rendu au serveur.
3. **Aperçu = enregistrement.** L'aperçu et l'enregistrement utilisent les mêmes règles de nettoyage (`CvContent`) et le même modèle PHP.
4. **Rien de l'utilisateur n'atteint le CSS.** Les réglages passent par des listes blanches (`CvDesign::sanitize`). Le texte enrichi est assaini
   (`CvRichText`). L'iframe d'aperçu est isolée (`sandbox` sans `allow-same-origin`).
5. **La configuration est de la donnée.** Polices, motifs, langues, traductions, modèles : `config/cv_studio*.php`, pas du code.

## 3. Vue d'ensemble

```
Formulaire (cv-editor.php) ──► Studio.form.collect() ──► POST /api/utilisateur/cv/preview
        ▲                                                       │  CvPreviewService
        │  section:focus                                        │   ├─ CvContent::attributes()   (nettoyage des données)
   Studio.sections  ◄── clic ── iframe (srcdoc) ◄── HTML ◄──────┘   ├─ CvDesign::encode()        (réglages)
                                  │  preview-bridge.js              └─ view(modèle) en « mode studio »
                                  └─ postMessage {ready,height,click}
```

### Backend (`app/`)

| Fichier | Rôle |
|---|---|
| `Support/Cv/CvDesign.php` | Réglages de design : décodage, nettoyage (liste blanche), jetons CSS, CSS complet, `head()`. |
| `Support/Cv/CvColor.php` | Validation hexadécimale, éclaircir/assombrir, contraste. |
| `Support/Cv/CvContent.php` | Nettoyage des données du CV (partagé enregistrement + aperçu). |
| `Support/Cv/CvRichText.php` | Texte enrichi : `sanitize()` (liste blanche), `render()`, `toPlain()`. Texte brut ancien rendu comme avant. |
| `public/js/cv-studio/studio.list.js` | Bascule grille / liste de la page « Mes CV » (classe `cv-view-list`, mémorisée). |
| `Support/Cv/CvRender.php` + `helpers.php` | Aides pour les modèles : `cvSec`, `cvMark`, `cvHead`, `cvPhoto`, `cvRich`, `cvBegin`, `cvT`, `cvDate`, `cvBirthDate`. Mode studio. |
| `Support/Cv/CvLabels.php` | Traduction des libellés fixes et dates (`config/cv_studio_labels.php`). |
| `Support/Cv/CvBackgrounds.php`, `CvStudioConfig.php`, `CvStudioBoot.php` | Motifs de fond ; accès unique à la config ; données envoyées au JavaScript. |
| `Services/Portfolio/CvPreviewService.php` | Rend le modèle avec les données non enregistrées. |
| `Services/Portfolio/CvService.php` | Enregistrement + `rename()` + `duplicate()` ; persiste `design_config` et `doc_name`. |
| `Http/Controllers/User/CvApiController.php` | Routes `preview`, `rename`, `duplicate`. |
| `Http/Middleware/LimitRequestSize.php` | Refuse (413) un corps de requête trop gros avant décodage (aperçu, IA, renommer, dupliquer). |

### Frontend (`public/js/cv-studio/`, chargés par `resources/views/user/partials/cv-studio-assets.php`)

L'**ordre** de chargement compte (chaque module peut utiliser les précédents) :
`core → list → form → design → dialog → preview → secopts → sections → placement → target → sectionmenu → richtext → ai → extras → importer → photo → savedialog → history → toolbar → topbar → i18n`.
Chaque fichier commence par un en-tête qui décrit son rôle, ses données, son API et ses messages : **lire l'en-tête avant de modifier un module**.

| Module | Rôle |
|---|---|
| `studio.core.js` | Espace de noms `PHCvStudio`, `define(nom, fn)`, bus d'événements (`Studio.bus.on / emit`), utilitaires `Studio.util` (`U.el`, `U.toast`, `U.postJson`, `U.tr`…). |
| `studio.list.js` | Bascule grille / liste de la page « Mes CV » (préférence mémorisée). |
| `studio.form.js` | **Seul** module qui connaît l'éditeur existant : collecte, snapshot / restauration, détection des changements. |
| `studio.design.js` | État des réglages de design (écarts du modèle) et langue du CV (`design.value('lang')`). |
| `studio.dialog.js` | Fenêtre modale commune (✕, Échap, clic sur le fond, piège du focus, panneau du bas sur téléphone) et petit menu ⋮ (`Studio.dialog.open / menu / icon`). |
| `studio.preview.js` | Aperçu : double tampon d'iframes, mise à l'échelle, clic → section, survol, curseur loupe sur les zones vides, mise à jour en place (§ 13). |
| `studio.secopts.js` | **Source unique** des options de section (style, colonne, regroupement, masquer, garder ensemble, sauts de page, emplacement) et des sections ajoutées ; menu ⋮ des options. |
| `preview-bridge.js` (aperçu paginé, D-050) | Pages A4 de l'aperçu comme cv.fr : un saut de page fait commencer la suite sur une **nouvelle feuille** (hauteur jusqu'au bas de la page + 10 mm de marge), les feuilles sont séparées par une bande de la couleur du fond (`cv-studio:gap`) avec le numéro de page, et le bloc racine du modèle (et sa grille principale) prend la hauteur de toutes les pages pour que chaque feuille soit pleine. À l'impression : `.cvx-break` = `break-before:page` + 10 mm (`@media print`). |
| `studio.sections.js` | Accordéon du formulaire (⋮ seulement sur la section dépliée), ouverture d'une section, surlignage au survol de l'aperçu. |
| `studio.placement.js` | Fenêtre « Emplacement de la section » : colonne + position exacte (voir § 17). |
| `studio.target.js` | Clic dans l'aperçu → **entrée et champ exacts** du formulaire (voir § 9). |
| `studio.sectionmenu.js` | Menu ⋮ d'une section (titre, monter / descendre, effacer) et glisser ⠿. |
| `studio.richtext.js` | Éditeur de texte enrichi (le `<textarea>` reste la source de vérité). |
| `studio.ai.js` | Suggestions de l'IA (§ 12) et proposition de traduire le texte saisi quand la langue change. |
| `studio.extras.js` | Sections ajoutées (Cours, Stages, Activités, Qualités, Réalisations, Signature, Bas de page, rubriques personnalisées) et fenêtre « Signature » (§ 19). |
| `studio.importer.js` | Bloc d'accueil du formulaire (choix selon le terminal) et fenêtre « Importer mon CV » (§ 14). |
| `studio.photo.js` | Fenêtre « Photo » (importer / prendre une photo / profil, recadrage) et ⋮ Modifier / Supprimer (§ 15). |
| `studio.savedialog.js` | Fenêtre affichée après « Enregistrer » : CV enregistré / publié / paiement requis (§ 18). |
| `studio.history.js` | Annuler / refaire. |
| `studio.toolbar.js` | Barre d'outils sous l'aperçu (Modèles, Police, Espacement, Mise en page, Couleurs, plein écran) et ses panneaux. |
| `studio.topbar.js` | Barre du haut : renommer, dupliquer, langue, partager, télécharger. |
| `studio.mobile.js` | **Téléphone et tablette (≤ 1024 px)** : boutons flottants « Modèles » (feuille à défilement horizontal) et « Voir le CV » → écran « Aperçu » plein écran (flèche retour, Télécharger, barre d'outils en bas, panneaux en feuille). Voir § 23 ci-dessous. |
| `studio.i18n.js` | Titres des rubriques dans la langue du CV ; le reste de l'interface reste en français (§ 16, D-133). **Chargé en dernier.** |
| `preview-bridge.js` | Tourne **dans** l'iframe : hauteur, survol, clic, cadre + ⋮ de la photo, **mise à jour en place** (§ 13). |
| `App\Support\Cv\CvSectionRender` | Place des rubriques, écrite par le serveur (D-076, sans script dans l'aperçu). |

Événements du bus (`Studio.bus`) : `form:changed`, `template:changed`, `design:changed`, `preview:rendered`, `section:focus` (avec détail du clic), `section:hover`,
`section:menu`, `section:move`, `secopts:changed`, `secopts:restored`, `history:changed`, `photo:menu`, `richtext:enhanced`, `ui:dismiss` (un appui dans l'aperçu ferme les menus ouverts),
`i18n:changed { lang }` (la langue de l'interface vient de changer : à écouter pour recalculer un texte composé, par exemple un `aria-label`).
Messages entre l'iframe et la page (`postMessage`, expéditeur vérifié par `ev.source`) : iframe → page `cv-studio:ready / resize / click / blank / hover / pointer / menu / move / photo-menu / photo-menu-closed / patched` ; page → iframe `cv-studio:scale / fit / echo / patch`.

## 4. Contrat de design (jetons CSS)

Les modèles consomment des variables CSS `--cv-*` ; la valeur d'origine est le repli :

```css
margin-bottom: calc(18px * var(--cv-gp, 1));      /* espace entre entrées      : --cv-gp  */
margin-top:    calc(28px * var(--cv-gs, 1));      /* espace entre sections     : --cv-gs  */
padding:       calc(32px * var(--cv-gm, 1));      /* marges de page            : --cv-gm  */
font-size:     calc(.9rem * var(--cv-fs, 1));     /* taille de police          : --cv-fs  */
line-height:   calc(1.7 * var(--cv-lh, 1));       /* interligne                : --cv-lh  */
/* tailles de l'en-tête (D-049) : pas de jeton, CvDesign::css écrit « <sélecteur du modèle>{zoom:N} » (voir § 31) */
font-family:   var(--cv-font, 'Poppins', sans-serif);
--ac:          var(--cv-accent, #1a3a6c);         /* couleurs : accent, ink, paper et leurs dérivés */
```

Jetons de couleur émis par `CvDesign::tokens()` : `--cv-accent` (+ `-l10 -l25 -l50 -l75 -l88 -l94` éclaircis, `-d10 -d20 -d32 -d45` assombris,
`-rgb`), `--cv-ink` (+ `-l35 -l55`), `--cv-paper` (+ `-d04 -d08`). Un jeton non défini retombe sur la valeur d'origine du modèle.

## 5. Brancher un nouveau modèle de CV

1. Créer `resources/views/cv/templates/<cle>.php` en suivant un modèle existant : appeler `cvBegin($cv)` en haut, fabriquer chaque
   section avec `$blk['x'] = cvSec('x', ob_get_clean());`, repérer l'en-tête avec `<?=cvMark('identite')?>`, afficher les textes longs avec
   `cvRich(...)`, la photo avec `cvPhoto($cv)`, insérer `<?=cvHead($cv, '<cle>')?>` avant `</head>`.
2. Ajouter une entrée dans `tools/cv-studio/token-maps.json` (variables et couleurs du modèle → jetons, sélecteurs d'espacement).
3. Lancer `node tools/cv-studio/tokenize-templates.mjs --check` puis sans `--check` : le CSS du modèle consomme les jetons.
4. Ajouter l'entrée du modèle dans `config/cv_studio_templates.php` (couleurs d'origine, sélecteur du motif, CSS d'inversion des colonnes).
5. Régénérer les vignettes : `node tools/cv-studio/make-thumbnails.mjs` (voir l'en-tête du fichier).
6. Vérifier : sans réglage, le rendu doit être identique à l'original (§8).

Depuis le 13/12/2026, trois modèles ont un nouveau dessin :
- `cvgray` : « Révolutionnaire », colonnes side / main ;
- `cvorange` : « Émeraude Pro », colonnes side / main ;
- `cvgreen` : « Canadien Standard », **une seule colonne** `main`, sans photo ni inversion ; l'option « barre latérale » y laisse la section à sa place.

Vignettes sans puppeteer : rendre le CV de démonstration en HTML (même principe que `tests/cv-studio/e2e/render_sm.php`), le capturer avec Chrome en mode sans fenêtre à 980 × 1386, puis le réduire à 304 × 430.

## 6. Ajouter une police, un motif, une langue

* **Police** : `config/cv_studio.php` → `fonts` (clé, libellé, pile CSS, famille Google éventuelle). Ne jamais renommer une clé existante.
* **Motif de fond** : `backgrounds` (tuile SVG, jeton `%C%` = couleur d'accent).
* **Langue** : `languages` dans `cv_studio.php` (+ `language_english`), puis les traductions livrées dans `resources/cv-i18n/` — **procédure complète au § 16**.
  Un libellé sans traduction s'affiche en français.

## 7. Données

* `cv.design_config` (JSON, nullable) : écarts de design (voir l'en-tête de `CvDesign`). `NULL` = comme avant.
* `cv.doc_name` (string 120, nullable) : nom du document (« Renommer »).
* Les champs de texte long peuvent contenir du HTML assaini (balises `b i u ul ol li br p div span a`). Un texte brut ancien reste valide.

## 8. Vérification

* Aucune régression visuelle : capturer les 9 modèles avant/après et comparer pixel à pixel (tolérance : anti-aliasing ≤ 3/765).
* **PHP** : `php tests/cv-studio/run.php [filtre]` (rendu des 9 modèles, nettoyage, sections, IA simulée, **traductions livrées** : groupe « CvI18nBundle »).
* **JavaScript (jsdom)** : `NODE_PATH=<node_modules avec jsdom> node tests/cv-studio/js/<nom>.test.cjs` — `i18n`, `placement`, `secopts`, `target`, `translate-apply`, `statslive`, `checkout`.
* **Navigateur** (vrai Chrome, vrais modèles PHP, sans base) : `tests/cv-studio/e2e/README.md` — `sections`, `hover-controls`, `ai-suggest`, `import-photo`, `placement`, `save-dialog`,
  `signature-dialog`, `language-switch` (24 langues), `latency`, `patch-fidelity`, `patch-security`.
* Chaque jeton utilisé dans un modèle doit être émis par `CvDesign::tokens()` ; `tokenize-templates.mjs` valide la carte.
* Avant de livrer : **tout** relancer (PHP, jsdom, navigateur). Un test qui échoue après un changement voulu se met à jour dans le même commit (ex. le menu ⋮ a gagné « Emplacement… »).

## 9. Du clic dans l'aperçu au champ exact

1. `preview-bridge.js` (dans l'iframe) envoie `{ section, text, itemIndex, itemText, frac }` : le texte cliqué, l'entrée répétée
   qui le contient (rang + texte) et la position horizontale du clic.
2. `studio.preview.js` vérifie l'expéditeur (`ev.source` = une de ses iframes), borne et type les valeurs, puis émet `section:focus`.
3. `studio.sections.js` ouvre le groupe, puis demande à `studio.target.js` quel élément activer.
4. `studio.target.js` choisit **l'entrée** dont les valeurs saisies figurent le plus dans le texte de l'entrée cliquée (le rang ne sert
   qu'en dernier recours), puis **le champ** : dates (clic à gauche = début, à droite = fin, « ce jour » = fin), sinon égalité > inclusion.
   Repli : premier champ de la section.

Aucun modèle n'est modifié : la correspondance se fait sur le texte, donc elle marche aussi pour un futur modèle.
Niveau de langue ou de compétence : la liste est cachée, c'est le curseur visible qui est activé (D-093). Les boutons ⠿ et ⋮ sont posés hors du cadre de la section pour ne jamais couvrir une date.
Limite connue : un texte transformé par le modèle (« Citoyen de Côte d'Ivoire » pour « IVOIRIEN ») ne correspond à aucun champ → repli sur le premier champ.

## 10. Sécurité (règles à conserver)

* **Aucune donnée de l'iframe n'est injectée dans le DOM** : textes et clés servent à des comparaisons ; la clé de section est vérifiée
  dans une liste blanche (`studio.sectionmenu.js`) ; les textes du menu passent par `textContent` / `value`.
* L'iframe est en `sandbox="allow-scripts"` **sans** `allow-same-origin` : elle ne peut lire ni cookies, ni stockage, ni la page.
* Toutes les routes de l'éditeur : `auth`, jeton CSRF (`X-CSRF-TOKEN`), limitation de débit (`throttle`), taille de corps bornée (`LimitRequestSize`).
* Le HTML saisi est assaini par liste blanche (`CvRichText`), les réglages de design aussi (`CvDesign::sanitize`) : rien de l'utilisateur n'atteint le CSS.
* Réponse de l'aperçu : `Cache-Control: no-store`, `X-Content-Type-Options: nosniff`, `X-Robots-Tag: noindex`.

## 11. État d'avancement et reste à faire

Fait (voir les §§ 12 à 19) : menu ⋮ des sections (styles, colonne, regroupement, masquer, garder ensemble, sauts de page, emplacement exact), sections ajoutées (Cours, Stages,
Activités, Qualités, Réalisations, Signature, Bas de page, rubriques personnalisées), format de date (court / numérique), taille de page (A4 / Lettre), suggestions IA, import et photo,
fenêtre Enregistrer, 24 langues avec interface et libellés livrés dans le code.
Reste à faire : « Adapter mon CV à une offre d'emploi » (bouton seul), relecture des traductions par des locuteurs natifs, panneau d'administration du studio.
Toute nouvelle variante de rendu s'ajoute comme **jeton / option de `CvDesign` ou de `CvSections`** (voir § 4 et § 17), jamais en dupliquant un modèle.

## 12. Suggestions IA (panneau intégré)
`studio.ai.js` : `suggest(ta)` affiche un panneau dans le champ (`.cvai-panel`, flèche positionnée par `--caret-x`), cartes `.cvai-card` avec « + » qui insère le texte. Le bouton ⟳ (`secondary` de `addAction`) relance via `ta._aiReload`.

## 13. Aperçu en temps réel : mise à jour « en place »
Avant : chaque frappe rechargeait une iframe complète (document, polices, scripts) puis l'affichait quand elle était prête : 1 à 3 s, avec barre de chargement.
Maintenant (`studio.preview.js` + `preview-bridge.js`) :
1. **Écho immédiat** (`cv-studio:echo {from,to}`, ≈ 20 ms) : pour un champ d'une seule ligne (nom, titre, e-mail…), le texte tapé remplace tout de suite l'ancien
   dans l'aperçu (mot entier, ≤ 3 occurrences, variante MAJUSCULES comprise). Le rendu du serveur confirme ensuite : il a toujours le dernier mot.
2. **Rendu serveur appliqué en place** (`cv-studio:patch {id, html}`) : le HTML complet renvoyé par `POST /api/utilisateur/cv/preview` est analysé dans le pont
   par `DOMParser` (document inerte), puis **fusionné** dans la page déjà affichée (blocs `<style>` de l'en-tête par rang, attributs du `<body>`, enfants un à un).
   Aucun rechargement : ni police, ni feuille de style, ni image n'est retéléchargée. L'iframe répond `cv-studio:patched {id, ok, height}`.
3. **Repli automatique sur le chargement complet** (double tampon, comme avant) si : l'iframe n'est pas prête, la signature de la page change (autre modèle, autre police
   ou feuille externe, scripts), l'accusé n'arrive pas en 1,5 s, ou le pont répond `ok:false`.
4. File d'attente à un seul rendu à la fois (`MIN_GAP` 120 ms, frappe 70 ms, réglages de design 40 ms) ; la barre de chargement n'apparaît qu'après 1,2 s ;
   réponse 429 : nouvel essai après `Retry-After`. Limite de débit de la route d'aperçu : 600 / min. L'en-tête `Server-Timing: render;dur=…` donne le temps serveur réel.
5. Compression `mod_deflate` (HTML, CSS, JS, JSON) dans `.htaccess` et `public/.htaccess`.
6. **Message d'erreur de l'aperçu (`.cv-live-status`)** : l'élément est créé avec l'attribut `hidden` et n'est montré que pour l'état « erreur ». Sans cela, le style de la pastille
   (fond rose, bordure rouge claire, centrée en haut) la rendait visible **et vide** sur tous les modèles. Test PHP : groupe « Aperçu : plus de pastille rose vide » ; navigateur : `mobile-preview.cjs`.

Mesures sur le banc d'essai (9 modèles réels, polices Google simulées à 700 ms) : écho 17–29 ms ; rendu serveur appliqué en place ≈ 200–250 ms (dont le démarrage de PHP du banc) ;
rechargement complet ≈ 930 ms. **Le temps serveur en production n'est pas mesuré ici** : lire `Server-Timing` dans l'onglet Réseau du navigateur.

## 14. Import (bloc d'accueil du formulaire)
`studio.importer.js` ajoute en tête de `.cv-form-col` un **bloc qui explique** (« Gagnez du temps : ne retapez rien » + une phrase pour novices) puis **un seul bouton** — celui d'origine —
qui ouvre la fenêtre « Importer mon CV » : « **Importez votre ancien CV, prenez-le en photo ou collez ses informations** », avec dessous « Si vous avez les informations de votre CV, collez-les ici. »
(`.cvi-one`, pleine largeur sur téléphone). Les boutons séparés *Prendre une photo* / *Importer un fichier* / *Coller du texte* et l'étiquette « Adapter mon CV à une offre (Bientôt) » ont été **retirés
de la carte** : ils n'étaient pas demandés. Le choix se fait dans la fenêtre, par onglets. Sans onglet imposé, la fenêtre s'ouvre sur *Prendre une photo* si le terminal est tactile
(`pointer: coarse` ou user-agent mobile), sinon sur *Importer un fichier* (la photo d'un CV papier s'importe alors comme un fichier image).

La fenêtre **« Importer mon CV »** commence par « Comment ça marche ? » (et rassure : rien n'est enregistré avant « Enregistrer »), et chaque onglet
a sa phrase d'explication. Onglets : *Prendre une photo* (téléphone seulement), *Importer un fichier* (PDF, DOCX, TXT/MD, JPG/PNG/WebP ; 10 fichiers, 10 Mo chacun ; glisser-déposer sur ordinateur,
« Touchez ici » sur téléphone), *Coller du texte* (30 000 caractères max). Les photos de téléphone, souvent très lourdes, sont **réduites avant l'envoi** (2000 px, JPEG 86 %) : plus rapide, jamais « trop volumineux ».
Sur téléphone, aucun champ n'est mis en focus à l'ouverture (le clavier ne s'ouvre pas tout seul). Le flux vidéo `getUserMedia` (webcam) a été retiré : il n'avait pas de sens sur ordinateur et l'appareil photo natif est plus simple sur mobile.
Sous les onglets : « Ou partir d'un de vos portfolios » (si l'utilisateur en a) : la liste vient de `window.cvPortfolioChoices()` et le remplissage de `window.prefillFromPortfolio(id)`
(tous deux dans `cv-editor.php`).

> **C'est le seul endroit d'import de l'éditeur.** Les anciens blocs « Préremplir depuis un portfolio » (liste déroulante + « Vider ») et « Pré-remplissage automatique »
> (zone de dépôt, coller du texte, photo) ont été **supprimés de la page** avec tout leur code (`toggleAiPanel`, `switchAiTab`, `launchAiExtraction`, `clearPrefill`, styles `.pf-*`…).
> Ne pas les réintroduire : tout passe par la fenêtre du bouton du haut. Un test (`tests/cv-studio/run.php`, groupe « Import unique ») échoue si ces blocs reviennent.

« Analyser et remplir » envoie un `FormData` (`form_type=cv`, `progress_id` + `text_input` ou `files[]`) à `POST /api/ai/extract` avec le jeton CSRF, par **XMLHttpRequest** (pour mesurer l'envoi) ;
la réponse remplit le formulaire via `fillCvForm()` et compte pour **une** modification dans l'historique (annuler / refaire).
La requête est abandonnée (`xhr.abort()`) si la fenêtre est fermée ou si l'utilisateur clique « Annuler l'analyse » ; les flux caméra sont toujours arrêtés ; les noms de fichiers et messages passent par `textContent`.

**Formulaire déjà rempli (D-092)** : `PHRemplir.choisir()` demande garder / ajouter à la suite / remplacer avant toute modification ; « À recopier vous-même » montre ce qui n'a pas de champ. Lecture sans IA d'abord (D-091).

### Suivi de progression (réel)
Pendant l'analyse, la fenêtre affiche une barre, un pourcentage, un message, 4 étapes (Envoi · Lecture du document · Analyse par l'IA · Remplissage) et le temps écoulé.
* **Envoi (0 → 30 %)** : pourcentage réel de l'envoi (`xhr.upload.onprogress`).
* **Lecture / Analyse / Remplissage (30 → 100 %)** : étapes réellement atteintes par le serveur. Le navigateur génère un `progress_id` aléatoire, l'envoie avec la requête, puis interroge
  `GET /api/ai/extract/progress?id=…` (`User\AiProgressController`) chaque seconde. `app/Legacy/pub_api_ai_extract.php` appelle `aiProgress(étape, %, message)` à chaque étape
  (fichiers reçus, lecture du document *i* sur *n*, essai du modèle *k* sur *N*, lecture de la réponse, terminé) ; l'état est déposé dans le cache 5 minutes, clé `ph.aiprog.{userId}.{progress_id}`
  (un utilisateur ne lit que sa propre progression). Le pourcentage affiché ne recule jamais. Rien n'est simulé : pendant une longue étape, la barre reste en place et le chronomètre prouve que ça avance.
* Sans `progress_id` (autres appelants de l'API), `aiProgress()` ne fait rien : le comportement de l'API est inchangé.

## 15. Fenêtre « Photo » et menu ⋮
`studio.photo.js` remplace l'ouverture directe du sélecteur de fichier : un clic (ou Entrée) sur la zone photo ouvre la fenêtre **Photo**.
* Onglets **Importer** (glisser-déposer / sélection), **Prendre une photo** (caméra), **Profil** (photo du compte : `CV_STUDIO_BOOT.profilePhoto`, même origine seulement).
* **Recadrage carré** : cadre fixe avec tiers, glisser (souris / doigt) ou flèches du clavier pour cadrer, curseur **Zoom** (ou molette, `+` / `-`), bouton **Pivoter** (90°),
  « Importer l'image » (autre image), **Confirmer**. Export : carré JPEG redessiné par le navigateur (≤ 640 px, ≤ 700 Ko) : métadonnées et contenu étranger du fichier d'origine disparaissent.
* Le résultat passe par `CvEditorState.setPhoto(dataUrl | null)` (`cv-editor.php`) : même effet que l'ancien bouton (la photo n'est envoyée qu'à l'enregistrement, dans `photo_data`).
* **⋮ Modifier / Supprimer** : dans le formulaire (visible seulement si une photo existe) ET sur la photo de l'aperçu (cadre au survol + ⋮, message `cv-studio:photo-menu` → événement `photo:menu`).
  *Modifier* rouvre le recadrage de la photo actuelle ; *Supprimer* retire la photo de l'éditeur et arme `remove_photo` (envoyé à l'enregistrement ; `CvService` supprime alors le fichier).
  Tant que le CV n'est pas enregistré, rien n'est supprimé côté serveur.
Changement de comportement à connaître : la photo est désormais **recadrée en carré** (avant : conservée entière, sans recadrage).

## 16. Langues : libellés du CV livrés dans le code (`CvI18nBundle`)

**Principe (D-133)** : l'interface de l'éditeur reste toujours en français. Quand la langue du CV change, seuls changent le CV lui-même et, dans le formulaire, le **titre des rubriques**
(`.section-block-title .cvs-acc-title`), traduits par `studio.i18n.js` avec le dictionnaire (`GET urls.ui`). Un titre renommé par la personne n'est jamais traduit. `U.tr()` et `t()` rendent le français.
**Contenu écrit** : `studio.ai.js` le traduit sur demande et garde les textes d'origine (`localStorage`, `ph_cv_orig_<id>`) : rechoisir la langue d'origine remet les mots exacts, sans IA.
Langue et traduction forment une seule étape d'« Annuler » (`studio.history.js`).

**D'où viennent les traductions** (par priorité) :
1. `config/cv_studio_ui.php` (bloc `en`, écrit à la main ; `es`, `de`… si présents) et `config/cv_studio_labels.php` (`words`, `months` pour en, es, de, pt, it) ;
2. **`resources/cv-i18n/`** lu par `App\Support\Cv\CvI18nBundle` — 22 langues, aucune clé d'API, aucun réseau :
   `ui/NN.php` (interface), `labels/NN.php` (libellés fixes des modèles : « Naissance », « Célibataire »…), `months.php` (mois abrégés) ;
3. le cache de l'IA (`storage/app/cv-i18n/`, `CvI18n::generate`) : **complément seulement** pour un texte ajouté depuis ou une langue ajoutée à la liste sans traduction livrée.

**Format d'un fichier** (matrice : une ligne = un texte français, une valeur par colonne, séparées par `|`) :
```php
return [
    'columns' => ['es', 'de', 'pt', ...],
    'rows' => [ 'Ajouter' => 'Añadir|Hinzufügen|Adicionar|...' ],
];
```

**Textes composés** (une valeur insérée dans une phrase) : `U.tr('Déplier {0}', [titre])` — le gabarit français contient `{0}`, `{1}`…, il est dans le dictionnaire comme n'importe quel texte,
l'ordre des mots est donc libre dans chaque langue. Ne jamais écrire `'Déplier ' + titre` (la concaténation ne se traduit pas). Un texte composé affiché dans un attribut doit être recalculé sur
`i18n:changed` (voir `studio.sections.js › refreshButton`).

**Ajouter un texte à l'interface**
1. L'écrire en français dans le code (HTML, PHP ou JS) ; 2. ajouter `'Texte français' => 'English text'` dans le bloc `en` de `config/cv_studio_ui.php` (clé avec apostrophe droite, espaces simples) ;
3. ajouter la ligne dans le **dernier** fichier de `resources/cv-i18n/ui/` (ou un nouveau `NN.php`) avec les **22** valeurs ; 4. `php tests/cv-studio/run.php Bundle` : le test refuse une clé
sans traduction, un `{0}` perdu, une valeur vide ou > 300 caractères, une balise HTML.

**Ajouter une langue** : l'ajouter à `languages` et `language_english` (`config/cv_studio.php`), puis une **nouvelle colonne dans de NOUVEAUX fichiers** (ne jamais décaler ni réordonner les colonnes
existantes) pour `ui/`, `labels/` et `months.php`. Le test « toutes les langues proposées ont une traduction livrée » signale l'oubli.

**Sécurité** : les fichiers appartiennent au code ; chaque valeur est nettoyée (balises retirées, 300 caractères au plus) et insérée par `nodeValue` / `setAttribute`, jamais en HTML.
**Qualité** : les 22 traductions ont été rédigées sans relecture par des locuteurs natifs — à faire relire avant une mise en production grand public.

## 17. Emplacement et options des sections (`secopts`, `placement`, `CvSections`)

* **Données** (`cv.section_config`, JSON) : `titles, order, opts{clé:{style, side, group, logos, size, hide, keep}}, name_in, info_style, added, extras, breaks, page_before, place`.
  `studio.secopts.js` en est la source côté navigateur ; **`App\Support\Cv\CvSections::sanitize` la re-valide entièrement** (listes blanches, longueurs, images) — les deux listes doivent rester identiques.
* **Rendu serveur** : `CvSections` produit le HTML / CSS des styles ; `cvApplyPlacement` (`Support/Legacy/cv_custom.php`) applique colonne + position (`place[clé]` = clé de la section qui
  *précède*, `''` = tout en haut ; une ancre absente place la section en fin de colonne, jamais d'erreur).
* **Aperçu** : chaque section est enveloppée par `cvSec()` (`data-cv-section`) ; le serveur écrit directement chaque section dans sa colonne (D-076).
* **Fenêtre « Emplacement… »** (`studio.placement.js`, menu ⋮ › Options de mise en page) : colonne + « Tout en haut / Après … / Tout en bas ». Le module ne fait que présenter ; le rendu serveur reste la référence.
* **Ajouter une option de section** : (1) clé dans la liste blanche de `CvSections` + son rendu, (2) clé dans `secopts` (`get/set/toConfig/hydrate`) et son entrée dans le menu, (3) texte français → § 16,
  (4) test dans `tests/cv-studio/js/secopts.test.cjs` et `run.php` (groupe « CvSections »), (5) test navigateur si elle change l'aperçu.

## 18 bis. Enregistrement automatique et téléchargement (lot B, 12/12/2026, D-036)
* **Plus de bouton « Enregistrer »** (barre du haut, téléphone, bas du formulaire : masqués par le style) ni de fenêtre après l'enregistrement. `studio.autosave.js` appelle
  `saveCV(false, { silent: true })` 1,5 s après la dernière modification (bus `form:changed`, `template:changed`, `design:changed`, `secopts:changed`, `history:changed` + saisies du formulaire),
  un envoi à la fois, rien si rien n'a changé ; au départ de la page (`pagehide`, onglet masqué) envoi `keepalive` ; `beforeunload` prévient s'il reste des modifications.
  État à côté du nuage : « Enregistrement… », « Enregistré », « Ajoutez votre nom et prénom pour enregistrer », « E-mail à corriger », « Pas de connexion, nouvel essai… » (nouvel essai 8 s).
* **L'enregistrement ne contrôle plus l'abonnement** (`CvService::save`) : ni limite de modifications, ni modèle d'une formule supérieure, ni nombre de CV ; il ne compte plus rien
  et n'annule plus aucun paiement quand on change de modèle. Il garde les droits (collaborateur en lecture seule refusé), prénom + nom + e-mail valide, et la publication automatique des formules payantes.
  Le formulaire n'est plus jamais gelé par une limite ; « Mes CV » n'affiche plus de CV « bloqué ».
* **Télécharger** (`studio.download.js`, appelé par `studio.topbar.js`) : 1) recommandations si des éléments importants manquent (titre, coordonnées, profil, expérience, formation,
  compétences, langues) — « Compléter » ou « Télécharger quand même » (ignorées une fois par session et par CV) ; 2) `Studio.autosave.flush()` ; 3) `POST /api/utilisateur/cv/download`
  (`CvService::prepareDownload`) : droits → nombre de CV de la formule (seuls les N premiers) → modèle de la formule → publication (formule payante incluse ; sinon modèle actuel = modèle payé)
  → limite de versions (comptée seulement si le CV a changé depuis le dernier téléchargement ; premier téléchargement et re-téléchargement gratuits) ; 4) l'onglet, ouvert au clic, va vers
  `/cv/{slug}?print=1`. Blocage : fenêtre claire (raison `payment`, `template`, `cv_limit`, `limit`, `forbidden`) + bouton qui débloque (paiement du CV ou formules).
* **Modèle payé** : colonnes `cv.modele_paye_id` (modèle couvert par la publication / le paiement) et `cv.telecharge_le` (migration `2026_12_12_000001`). La page publique affiche
  `COALESCE(modele_paye_id, template_id)` : un modèle essayé n'apparaît en ligne qu'une fois payé (ou couvert par la formule). Paiement réussi (`PaymentService`) : `modele_paye_id = template_id` ;
  un CV publié dont le modèle a changé peut être payé à nouveau.
* Tests : groupe PHP « Lot B — téléchargement » (14 scénarios sur SQLite en mémoire + lecture du code).

## 18. Fenêtre « CV enregistré / publié » (`savedialog`)
> Lot B (12/12/2026) : n'est plus ouverte après l'enregistrement (automatique). Le module reste chargé (code d'origine) mais n'est plus appelé par `saveCV`.
`Studio.savedialog.show({ url, payUrl, published, templateChanged })` remplace l'ancienne grande fenêtre : même habillage que Photo et Signature (`.cvfr-dlg`, 560 px, titre 20 px, boutons 42 px à angles de 4 px,
panneau du bas sur téléphone). Trois états : publié (« Voir mon CV en ligne »), modèle changé en plan gratuit (« Payer pour republier »), enregistré non publié (« Payer pour publier »). Les adresses sont filtrées
(`http(s)` ou chemin du site) ; le bouton « Copier le lien » n'écrit que l'adresse publique. Test : `save-dialog.cjs`.

## 19. Signature et photo (formulaire + fenêtres)
* **Signature** (`studio.extras.js`) : champ du formulaire = Ville, Date, cadre gris **256 × 128** ; clic → fenêtre **512 px** (✕ 34 px, onglets Dessiner | Taper | Importer de 46 px, zone **472 × 236**,
  pastilles noir / bleu / rouge de 24 px, « Police de caractères » 213 × 36 dont la liste **s'ouvre vers le haut** avec 3 aperçus, « Valider » 84 × 42 désactivé tant que vide). Résultat : PNG (≤ 150 Ko) envoyé dans `extras.signature.image`
  et re-validé par le serveur. Téléphone : couleurs + police sur la 1re ligne, « Valider » pleine largeur dessous. Test : `signature-dialog.cjs`.
* **Photo** : voir § 15. Mêmes habillages (`.cvfr-dlg`), mêmes règles de téléphone (contenu sur toute la largeur, aucun vide sur les côtés).

## 20. Contrôles au survol de l'aperçu
Au survol d'une section : cadre bleu, poignée ⠿ et ⋮ en haut à droite (le ⋮ de l'aperçu n'a que « Style de section » et « Options de mise en page »). Les tailles reprennent les captures de référence
(le facteur d'échelle de l'aperçu est compensé : `cv-studio:scale` → les contrôles restent de taille constante). Dans une zone **sans texte**, le curseur est une **loupe** (zoom avant → page entière → zoom arrière) ;
un clic sur du texte ouvre le champ exact (§ 9). Test : `hover-controls.cjs`.

## 21. Où mettre quoi (ajouter une fonctionnalité sans casser le reste)

| Je veux… | Je touche… |
|---|---|
| un nouveau réglage de design (police, espacement, couleur) | `config/cv_studio.php` + `CvDesign` (liste blanche) + `studio.design.js` / `studio.toolbar.js` |
| une nouvelle option de section | § 17 |
| un nouveau type de section ajoutée | `CvSections` (rendu + liste blanche) + `studio.extras.js` (formulaire) + `config/cv_studio_ui.php` |
| une nouvelle fenêtre | `Studio.dialog.open` (jamais de fenêtre « à la main ») + un module `studio.<nom>.js` avec en-tête, déclaré dans `cv-studio-assets.php` **à sa place dans l'ordre**, test navigateur |
| un nouveau texte à l'écran | § 16 |
| un nouveau modèle de CV | § 5 |
| une nouvelle route de l'éditeur | `CvApiController` + `routes/web.php` (`auth`, `throttle`, `LimitRequestSize`) + § 10 |
Règles : un module = une responsabilité ; il ne lit pas le DOM d'un autre module (il passe par son API ou le bus) ; `studio.form.js` est le seul à connaître l'éditeur d'origine ; aucun module n'écrit de HTML venu de
l'utilisateur ; chaque module commence par un en-tête (rôle, données, API, messages) tenu à jour.

## 22. Pièges connus
* **`font:` raccourci invalide** : `font: 600 .9rem inherit` est ignoré en entier par le navigateur (le raccourci exige une famille explicite). Écrire `font-family:inherit;font-weight:…;font-size:…`.
* **`flex: 1 1 100%` dans une colonne** : le pourcentage porte sur la **hauteur** (bouton écrasé). Les barres d'actions des fenêtres sont en `column-reverse` sur téléphone (`.cvd-actions`) : la repasser en `row` quand
  plusieurs contrôles doivent partager une ligne (voir `.cvx-sigdlg .cvd-actions`).
* **Chevron** : `.cvx-chev` ne doit pas être tourné globalement (la pastille « Rubrique personnalisée ⌄ » l'utilise) ; seul le bouton de police ouvert le retourne.
* **Texte composé** : toujours `U.tr('… {0}', [valeur])` (§ 16) ; un attribut composé se recalcule sur `i18n:changed`.
* **Navigateur du banc** : le proxy bloque `fonts.googleapis.com` (inoffensif) ; la police de repli est plus large qu'Inter : prévoir `overflow:hidden; text-overflow:ellipsis` sur les libellés dans un bouton de largeur fixe.

## 23. Éditeur sur téléphone et tablette (≤ 1024 px)

Sur ordinateur : formulaire à gauche, aperçu à droite. Sur écran étroit il n'y a pas la place, donc **le formulaire garde tout l'écran** et l'aperçu s'ouvre **sur demande** :

| Élément | Où | Comportement |
|---|---|---|
| Barre du haut | `cv-editor.php` (`<header class="topbar">`) + `cv-studio.css` § 18 | Même barre sombre que sur ordinateur, avec **toutes** les icônes et **sans** le nom du document : ← · nuage (état d'enregistrement) · annuler · rétablir · langue · ⋮ · enregistrer · télécharger. Tient sur 320 px. « Renommer » (menu ⋮) fait passer le champ sur toute la barre le temps de la saisie. |
| Nuage | `studio.topbar.js` | Normal = tout est enregistré ; **orangé + point** = modifications non enregistrées (événements `form:changed` / `form:saved`, ce dernier émis par `Studio.form.markSaved()`). Vaut aussi sur ordinateur. |
| Bouton flottant « Voir le CV » (+ « Modèles » à sa gauche, voir § 30) | `studio.mobile.js` | (Lot A, 12/12/2026) « Modèles » **en bas à gauche** (fond blanc), « Voir le CV » **en bas à droite** (bleu), rectangulaires (angles 10 px, 44 px de haut), **sans icône** ; pulsation 3 fois ; bulle « Voyez votre CV se construire en direct » **une seule fois** (`localStorage` `ph_cv_mp_tip`, facultatif). Masqué pendant la saisie (`html.phs-typing`, clavier ouvert). |
| Écran « Aperçu » | `studio.mobile.js` + CSS | Le panneau d'aperçu devient une page plein écran (`body.cv-mob-prev`) : flèche retour · « Aperçu » · Télécharger (même action que la barre du haut) ; CV en direct ; barre du bas Modèles · Police · Espacement · Mise en page · Couleurs ; les panneaux s'ouvrent en feuille depuis le bas. Le geste « retour » du téléphone et Échap referment l'écran sans quitter l'éditeur (une entrée d'historique est ajoutée à l'ouverture). |
| Sélection tactile | `preview-bridge.js` (`cv-studio:touch`) + `studio.preview.js` (`touch(bool)`) | Pas de survol sur un téléphone : **un appui sélectionne** la section (cadre + ⠿ déplacer + ⋮ options). Un bouton fixe « ✎ Modifier · <section> » (46 px, `.cv-mp-edit`, `studio.mobile.js`) apparaît en bas ; il envoie `cv-studio:edit` au pont, referme l'aperçu et amène au champ du texte touché (D-093 ; avant : étiquette de 26 px dans le CV réduit, cachée par ⋮ ou hors écran). Un appui dans le vide désélectionne, puis (sans sélection) bascule « page entière ». Indication « Touchez une section… » une seule fois (`ph_cv_mp_hint`). |

Rien de tout cela n'existe sur ordinateur (tout est masqué par la feuille de style, le module n'écoute rien). Le bouton « Prévisualiser » de la barre du haut et la cloche de notifications ont été **retirés** de la page CV ; « Voir le CV » des cartes « Mes CV » et « Voir en ligne » du bandeau de publication restent.
Test : `tests/cv-studio/e2e/browser/mobile-preview.cjs` (61 contrôles : 390, 320 et 820 px, balisage RÉEL de la barre extrait de `cv-editor.php` par `/__editor_chrome`) + groupe PHP « Éditeur de CV — barre du haut et aperçu mobile (#40) ».

## 24. Lien public du CV : généré par le serveur (plus de champ « Slug »)
L'utilisateur ne saisit plus jamais le lien de son CV. `App\Support\Cv\CvSlug` le fabrique ; `CvService::save()` l'applique :
* **Création** : `prénom-nom` (accents retirés, minuscules, tirets ; `cv` si le nom ne contient aucun caractère exploitable). Déjà pris → `prénom-nom-2`, `-3`… (une seule requête `LIKE`, voir `CvService::newSlug`).
* **Modification** : le lien **ne change jamais** (une adresse partagée ou imprimée reste valable, même si l'on corrige son nom). Un champ `slug` envoyé par un ancien client est ignoré.
* **Unicité garantie deux fois** : choix d'un lien libre + index unique `uk_cv_slug`. Si deux créations simultanées choisissent le même lien, la base refuse la seconde (`UniqueConstraintViolationException`) et `save()` la rejoue (3 essais max) avec un suffixe aléatoire (`CvSlug::randomized`).
* Retirés : le champ, l'aperçu d'URL, la vérification de disponibilité (JS + route `GET /api/utilisateur/cv/check-slug` + `CvApiController::checkSlug`). Celle du **portfolio** est inchangée.
* Côté navigateur, le lien reçu après le premier enregistrement est exposé par `CvEditorState.slug` (utilisé par « Télécharger »).
Tests : groupe « Lien public du CV » de `tests/cv-studio/run.php` (génération, unicité sur SQLite en mémoire, absence du champ).

## 25. Sélecteurs de niveau (compétences, logiciels, langues)
* **Curseur à paliers nommés** (13/12/2026, à la place des boutons 1 à 5) : `<input type="range" class="lvl-range">` de 1 à 5, avec les noms des paliers dessous (`.lvl-tick`, cliquables).
* **Compétences et logiciels** : Notions · Débutant · Intermédiaire · Avancé · Expert (`phLevelHtml` / `phLevelPaint` / `phLevelSlide` dans `cv-editor.php`). Les 5 `.level-btn[data-val]` restent dans le DOM, masqués : c'est le contrat lu par la collecte des données. Le curseur clique le bouton du niveau choisi. Sur un écran de moins de 420 px, seul le palier actif est nommé.
* **Langues** : paliers normés sur le Cadre européen, A1-A2 · B1-B2 · C1-C2 · Bilingue · Natif, avec la légende « Intermédiaire (B1-B2) »… Les valeurs n'ont pas changé (`debutant` … `natif`) et les modèles de CV les affichent déjà ainsi. « Autre : je l'écris » reste une pastille : elle grise le curseur et affiche le texte libre. Le `<select data-key="niveau">` d'origine (masqué) porte la valeur (`phLangSlide` → `setLangLevel`).
* **Logiciels** : le champ « Nom du logiciel » prend toute la largeur de la section.* Tests : `tests/cv-studio/js/levels.test.cjs` (jsdom, vrai code extrait de la vue), `tests/cv-studio/e2e/browser/levels.cjs` (Chrome 320/390/1280 px), groupe PHP « Sélecteurs de niveau ».

## 26. Page « Mes CV » : liste en 3 présentations, menu ⋮, partage
**Portfolios (D-051)** : « Mes portfolios » réutilise les mêmes classes et la même feuille (`partials/portfolio-list.php`, `public/js/portfolio-list.js`) : toute modification de `cv-list.css` touche les deux listes. La taille de l'en-tête (D-049) se règle aussi dans le menu ⋮ de « Informations personnelles » (`studio.secopts.js`).

**Fichiers** — balisage : `resources/views/user/partials/cv-list.php` (inclus par `cv-editor.php`) · styles : `public/css/cv-list.css` · comportement : `public/js/cv-studio/studio.list.js` · fenêtre « Partager » : composant partagé avec les lettres de motivation — balisage `resources/views/user/partials/share-modal.php`, comportement `public/js/share-modal.js` (`openCollabModal(type, id, nom)`), styles `.shr-*` / `.collab-*` dans `cv-list.css` § 7.

* **Une seule structure HTML, trois présentations CSS.** La classe `cvl-mode-cards | tiles | rows` est posée sur `<body>` : *Cartes* (par défaut : bandeau neutre clair `#f4f5f9` + avatar — lot A, 12/12/2026 : plus de fond bleu, le bleu est réservé aux boutons), *Grille* (façon cv.fr : panneau gris `#eceef5`, feuille A4, carte pointillée « Créer un nouveau CV » en premier, Modifier / Voir au survol) et *Liste* (une ligne par CV). Le choix est mémorisé dans `localStorage` (`ph_cv_view`) ; les anciennes valeurs `grid` → cartes et `list` → lignes sont converties. Un petit script placé en tête du composant applique la classe avant l'affichage (pas de clignotement).
* **Données** : `$userCvList` / `$sharedCvList` fournies par `User\CvController` (dont `doc_name`, le nom donné par l'utilisateur ; à défaut « Prénom Nom », puis « CV sans nom »). Tout est échappé avec `htmlspecialchars` ; les vignettes sont des feuilles stylisées (pas des rendus réels : une miniature live par CV coûterait un rendu serveur chacun).
* **Boutons** : Modifier (`phb--primary`), Voir (`phb--soft`), Partager (icône à 3 nœuds), ⋮. Un CV bloqué par le quota affiche « Modifier » désactivé (`aria-disabled`, sans lien) et une bande « Payer pour continuer à modifier ». Sur téléphone en mode Liste, seul ⋮ reste visible : tout le reste est dans son menu.
* **Menu ⋮** : un seul élément `.cvl-menu` ajouté à `<body>`. Ordinateur : popover collé au bouton (retourné s'il manque de place, fermé par clic ailleurs, Échap ou défilement). ≤ 640 px : feuille du bas avec fond assombri. Clavier : flèches, Début, Fin, Échap, Tab. Contenu : Modifier (si autorisé) · Voir le CV / Aperçu · pour les CV personnels Partager · Renommer · Dupliquer (« Dupliquer » absent si la limite de CV est atteinte). Pas de « Supprimer » : il n'existe pas de route de suppression de CV.
* **Renommer** : `POST urls.rename {cv_id, name}` ; champ vide = retour à « Prénom Nom » (la liste est alors rafraîchie). **Dupliquer** : `POST urls.duplicate {cv_id}` puis `PH_LIVE.refresh()` (ou rechargement si le canal temps réel est absent).
* **Partager** : `window.openCollabModal('cv', id, nom)`. Adresses séparées par virgule, point-virgule ou espace ; droits « Lecture seule » / « Modification » (cartes radio) ; chaque personne a un `<select>` dont le changement est **enregistré aussitôt** (`/api/utilisateur/collaborateurs/update`) et un bouton Retirer (avec confirmation). API : `collaborateurs/{list,add,update,remove}`. Sur téléphone : feuille du bas, champ à 16 px (pas de zoom iOS), pas de focus automatique au toucher.
* **Temps réel** : `ph_live.js` remplace le contenu des zones `[data-live="cvCarousel"]` et `cvShared` ; les écouteurs sont donc **délégués sur `document`** et le menu / les fenêtres vivent dans `<body>`. À l'événement `live:updated`, le mode choisi est réappliqué et le menu fermé.
* **Pièges** : `[hidden]` est écrasé par `display:flex` → les règles `.cvl-scrim[hidden]`, `.cvl-menu[hidden]`, `.cvl-dlg-ov[hidden]` sont explicites ; un défilement ferme le popover (normal) ; les boutons carrés (`.cvl-act-share`, `.cvl-act-more`) ont `flex: 0 0 auto` sinon ils s'écrasent à 320 px.
* **Tests** : groupe PHP « Liste « Mes CV » » (rendu réel via `tests/cv-studio/e2e/render_cvlist.php`, échappement, absence de l'ancien code) · navigateur `tests/cv-studio/e2e/browser/cvlist.cjs` (Chrome à 1280 / 390 / 320 px : 3 modes, mémorisation, menu, renommer, dupliquer, partage, texte hostile, temps réel).

## 27. Suggestions de l'IA : remplacer ou ajouter à la suite
Quand l'utilisateur clique sur une suggestion (module `studio.ai.js`, fonction `suggest`) :
* **champ vide** (y compris un éditeur « vide » qui garde `<br>` ou `<p></p>` : voir `hasVisibleText`, analyse par `DOMParser`, rien n'est chargé) → la suggestion est insérée directement ;
* **champ déjà rempli** → fenêtre « Que faire du texte existant ? » (`askHowToInsert`) : **Ajouter à la suite** (focus par défaut : c'est le choix qui ne détruit rien ; le texte existant est conservé, séparé par une ligne vide), **Remplacer le texte**, **Annuler**. Annuler, Échap ou un clic sur le fond ne modifient rien et laissent les suggestions affichées pour en choisir une autre.
* Les deux choix passent par `insert(html, mode, message)` : une seule modification de formulaire, donc annulable d'un clic avec ↶ ; confirmation traduite (`U.tr`) ; le curseur revient dans le texte. Le panneau de suggestions ne se ferme qu'après un vrai choix.
* Les listes de mots (compétences, qualités…) ne sont pas concernées : un clic ajoute simplement la puce.
* Téléphone (≤ 520 px) : les deux choix sont empilés (≥ 56 px de haut), « Annuler » pleine largeur de 44 px, la fenêtre défile si l'écran est bas.
* Tests : `tests/cv-studio/e2e/browser/ai-suggest.cjs` (§ 2b) · groupe PHP « Suggestions de l'IA — remplacer ou ajouter à la suite ».

## 28. Bandeau « Votre CV est publié ! »
* Composant `resources/views/user/partials/cv-published-banner.php` (inclus par `cv-editor.php` si le CV existe et est publié) ; styles `public/css/cv-studio.css` § 19 (`.cvpub-*`). Le bandeau « lecture seule » garde l'ancienne classe `.pub-banner`.
* Contenu : pastille ✓ (dégradé du site) · « Votre CV est publié ! » · **le lien réel du CV** (sans `https://`, tronqué avec « … » s'il est long, adresse complète au survol) · bouton « Voir en ligne → » (ouvre le CV public dans la fenêtre d'aperçu, `openInlinePreview`). Les textes d'origine sont conservés : ils sont déjà traduits par l'interface.
* Ordinateur : une ligne ; dans l'éditeur (≥ 1025 px) version compacte (≤ 56 px) pour garder la place au formulaire. Téléphone (≤ 600 px) : le bouton passe dessous, pleine largeur, 44 px.
* Sécurité : l'identifiant du CV est passé par `rawurlencode`, puis `json_encode` (HEX_*), puis `htmlspecialchars` avant d'entrer dans l'attribut `onclick`.
* Tests : `tests/cv-studio/e2e/browser/pubbanner.cjs` (rendu réel via `render_pubbanner.php`, 1280 / 768 / 390 / 320 px, adresse très longue, identifiant hostile) · groupe PHP « Bandeau « Votre CV est publié ! » ».

## 29. Lot « retours du 07/12 » (#44)
Chaque point : où est le code, comment ça marche, quel test le garde.

### 29.1 Barre du haut de l'éditeur : blanche (ordinateur, téléphone, aperçu plein écran)
* Toutes les couleurs de la barre passent par des variables posées sur `body.cv-editor-mode` (`public/css/cv-studio.css`, début du fichier) : `--tb-bg` (#fff), `--tb-fg` (texte du site), `--tb-line` / `--tb-line-btn` (contours dans la teinte de l'accent #667eea), `--tb-hover`, `--tb-open`, `--tb-saved` (nuage « enregistré »), `--tb-dirty` (nuage « modifications non enregistrées »). **Changer la barre = changer ces variables, rien d'autre.**
* Même couleur pour la barre du haut (≥ 1025 px), celle du téléphone et l'en-tête de l'aperçu plein écran (`.cv-mp-head`) ; le bouton « Télécharger » garde le dégradé du site.
* Test : groupe PHP « Barre du haut blanche… » (plus de `#1c1c1f`, plus de contours « blanc sur noir »).

### 29.2 Rubriques ajoutées : alignement gauche / centré / droite
* Une option `align` par rubrique ajoutée (`cours, stages, activites, qualites, realisations, signature, pied, custom`) : menu ⋮ › « Alignement » pour toutes, et trois boutons visibles dans le panneau « Signature » du formulaire. `left` = rendu d'origine (rien n'est enregistré).
* La liste est **identique des deux côtés** : `CvSections::ALIGNS` / `ALIGNABLE` (serveur, `sanitize()` ne garde que `center` et `right` pour ces rubriques) et `studio.secopts.js` (`CAT[…].align`). Rendu : classes `cvx-al-center` / `cvx-al-right` sur `.cvx-sec` (`CvSectionRender::extra()`).
* Tests : `browser/align.cjs` (37) · groupe PHP « Alignement des rubriques ajoutées… » (72).

### 29.3 Situation matrimoniale : liste ou saisie libre
* Dernière option de la liste : « Autre (je précise) » → un champ apparaît (30 caractères max, comme la colonne `situation_matrimoniale`). `CvContent::situation()` nettoie (balises retirées, espaces réduits, 30 caractères) ; les 8 modèles qui affichent l'état civil (`cvnavy` ne l'affiche pas) montrent le texte libre **échappé**, et traduisent toujours les clés de la liste.
* Côté formulaire, la propriété `value` du `<select>` est surchargée : `collect()`, annuler / refaire, la traduction et l'import par l'IA fonctionnent sans changement (un texte non reconnu par l'IA devient une saisie libre au lieu d'être perdu).
* Tests : `js/situation.test.cjs` (30) · groupe PHP « Situation matrimoniale… » (36 ; `e2e/render_sm.php` rend un modèle avec une valeur donnée).

### 29.4 Bouton « Suggestions IA » sur téléphone
* S'il ne tient plus sur la première ligne de la barre d'outils, il passe dessous et occupe toute la largeur. CSS seul ne sait pas détecter le retour à la ligne : `U.watchWrap(el, conteneur)` (`studio.core.js`) pose `is-wrapped` (ResizeObserver) quand l'élément n'est plus sur la ligne du premier enfant. Barre resserrée à ≤ 360 px.
* Test : `browser/ai-wrap.cjs` (32 ; 320 / 360 / 390 / 1280 px).

### 29.5 Confirmation avant toute suppression d'un élément
* **CV** : la corbeille d'une compétence, expérience, formation… (`.btn-dyn-remove`, vraie icône de corbeille, 40 × 40 px au téléphone) ouvre `Studio.dialog.confirm` (titre « Supprimer « Photoshop » ? », texte, **Annuler** a le focus au départ, **Supprimer** en rouge — le rouge est réservé aux suppressions). Téléphone : feuille pleine largeur, boutons empilés. Même confirmation pour la corbeille des rubriques ajoutées (`cvx-del`).
* « Effacer le contenu » (menu ⋮) reste une action directe, annulable par Ctrl+Z : ses clics internes portent `data-confirmed` pour ne pas ouvrir une fenêtre par élément.
* **Portfolio** : `removeDynItem` et `removeSepItem` passent par la popup `customConfirm` de la page.
* Les textes sont posés avec `textContent` : un nom d'élément contenant du HTML s'affiche comme texte. Sans le Studio, repli sur `window.confirm`.
* Tests : `browser/delete-confirm.cjs` (31, vrai code extrait de `cv-editor.php`) · `browser/portfolio-delete.cjs` (13) · groupe PHP « Confirmation avant suppression… ».

### 29.6 Le champ sélectionné → la zone de l'aperçu
* Quand le curseur entre dans un champ du formulaire, l'aperçu défile jusqu'à la zone correspondante **si elle n'est pas entièrement visible** (marges haute 16 px et basse 120 px pour la barre d'outils flottante) ; si elle l'est déjà, il ne bouge pas. Champ rempli → on vise son texte dans l'aperçu ; champ vide → la rubrique.
* Chaîne : `studio.sections.keysOf(champ)` → `studio.preview` (`targetOf`, `reveal`) → message `cv-studio:locate` à l'iframe isolée → `preview-bridge.js` mesure (clés validées `/^[a-z0-9_:]{2,40}$/i`, texte ≤ 60 caractères, jamais de HTML) → `cv-studio:located` → `scrollToZone`. Sans effet en vue « page entière », si l'iframe n'est pas prête (la demande attend le prochain rendu) ou si l'aperçu est masqué.
* Un clic **dans** l'aperçu (qui place le curseur dans le formulaire) ne le fait pas bouger (période de calme 900 ms). `prefers-reduced-motion` : défilement instantané. Téléphone : l'aperçu plein écran s'ouvre sur la zone du dernier champ (`revealLast`).
* Même principe pour la lettre de motivation (`docs/LETTRES.md` § 8).
* Tests : `browser/follow.cjs` (26) · `browser/letter-editor.cjs` § « Suivi du champ » · groupe PHP « Aperçu qui suit le champ sélectionné ».

### 29.7 Retraits
* Pastille verte « en direct » de l'aperçu : retirée (elle donnait un air de démonstration). **Non touchés** : le point vert du tableau de bord (`dashboard.php`, `.live-dot`) et celui du sélecteur de modèles (`.tpl-live-dot`) — à retirer aussi si souhaité.
* Page « Mes CV » : le titre n'est plus répété en grand sous la barre du haut (`body.cv-list-mode .dash-welcome { display: none; }`).

## 30. Lot « CV sur téléphone » du 07/12 (#58–#60)

Objectif : le formulaire du CV se comporte sur téléphone **comme sur ordinateur**, en bleu (#173dff, comme cv.fr). Le menu du site et les autres pages restent violets.

* **Accordéon + ⋮ + chevron** sur chaque rubrique, à toutes les largeurs (`cv-studio.css` § 5). Les anciens blocs « Choisir un modèle » et « Sections du CV / renommer » du bas de page ne sont plus affichés (§ 10 ; ils restent dans le DOM, l'enregistrement les lit).
* **Titre de rubrique fixe** (`.cvs-acc-head.is-open{position:sticky;top:var(--header-h)}`) : tant qu'on parcourt les éléments d'une rubrique (formations, expériences…), son titre reste collé sous la barre du haut ; il part avec la carte après le dernier élément. Conditions techniques : aucun ancêtre en `overflow:hidden/auto` (`overflow-x:clip` sur `.content`, `overflow:clip` sur `.panel`, avec repli `@supports not`). « Informations personnelles » et « Profil » partagent une carte : le premier titre est poussé (`translateY`, `g.limit`) pour ne pas chevaucher le second. Ouvrir une rubrique l'amène sous la barre (`revealHeader`). Rubriques repliées : le sous-titre est masqué (`.cvs-sub-collapsed`). Ordinateur : rien ne change (chaque colonne défile seule).
* **Boutons du bas** (`studio.mobile.js`) : (lot A, 12/12/2026) « Modèles » (fond blanc, bord gris) **au bord gauche** et « Voir le CV » (ex-« Aperçu », bleu) **au bord droit**, rectangulaires et sans icône, dans `.cv-mp-dock` (`justify-content:space-between`). « Modèles » ouvre une feuille avec **une seule rangée qui défile à l'horizontale** (`.cv-mps-list`, pas de grille) ; **choisir un modèle l'applique et referme la feuille** (rétabli au lot A : la feuille restait ouverte) ; sur ordinateur, les panneaux « Modèles » et « Disposition » de la barre d'outils se referment aussi dès le choix (`studio.toolbar.js`) ; croix, fond et Échap referment sans rien changer ; le geste « retour » est géré (entrée d'historique `{cvMobModels:true}`). Si l'on préférait une grille : passer `.cv-mps-list` en `flex-wrap:wrap;overflow-y:auto` (une seule règle).
* **Notification (toast)** : sur téléphone elle se pose AU-DESSUS des boutons du bas et n'est jamais cliquable (elle recouvrait « Modèles » après un choix de modèle).
* **Croix de fermeture** (mobile uniquement) en haut à droite des fenêtres de la barre : langue/format de date et menu ⋮ (`studio.topbar.js` : `closeHead`, `.cv-tb-pophead`).
* **Fenêtre « Traduire ? »** : les deux boutons sur une ligne (`.cvai-actions--duo`) ; boutons « Ajouter une compétence / expérience… » en pleine largeur comme « Suggestions de l'IA » ; libellés ≥ 14 px, champs ≥ 16 px et 48 px de haut (pas de zoom iOS), icônes et boutons de déplacement 38–42 px, contenu sur toute la largeur.
* **Échec de l'IA** : phrases sobres, sans détail technique (« La suggestion IA n'a pas abouti. Veuillez réessayer dans un instant. » / « La traduction n'a pas abouti… ») ; `failureText()` ne montre le texte du serveur que pour une erreur de validation (422) ; traduites en 22 langues (`resources/cv-i18n/ui/10.php`).
* **Bleu** : éditeur, liste « Mes CV », aperçu, page publique. `ph-buttons.css` gagne un thème optionnel `[data-phb-theme="blue"]` (posé sur `<body>` de l'éditeur et de la page publique) ; le reste du site garde ses couleurs.
* **Page publique du CV** : en-tête blanc (trait fin + ombre légère, plus de dégradé), boutons bleus, bouton « Commencer gratuitement » du pied de page et « Créer avec <plateforme> » en bleu, pied de page bleu nuit.
* Tests : `browser/mobile-form.cjs` (108 contrôles : 390, 320 et 1365 px) · `browser/ai-suggest.cjs` (55) · `browser/pubbanner.cjs` · groupe PHP « CV sur téléphone : accordéon + ⋮… (#58–#60) ». Banc : routes `/__editor_real` (vrai `cv-editor.php`) et `/__cvpublic` (vrai `cv/public.php`).
* Limites connues : la bannière « CV non payé » de la page publique garde son texte à faible contraste (antérieur) ; pas d'essai sur appareil réel (zones de sécurité iOS/Android testées seulement par émulation).

## 31. Tailles de l'en-tête (19/12/2026, D-049)

* **Éditeur** : panneau « Police » (Aa) → bloc « Taille de l'en-tête » : Nom et prénom, Titre du poste, Coordonnées (curseurs continus, « Réinitialiser » par ligne).
* **Données** : `size_name`, `size_title`, `size_contact` dans `cv.design_config` ; bornes et pas dans `config/cv_studio.php › header_sizes` ; `CvDesign::HEADER_KEYS` ; valeur 1 jamais stockée.
* **Rendu** : `CvDesign::css()` ajoute `<sélecteur>{zoom:N}` avec les sélecteurs du modèle (`config/cv_studio_templates.php › header` : `name`, `title`, `contact`). `zoom` agrandit tout l'élément (texte, icônes, espacements) sans toucher au CSS du modèle.
* **Formulaire (21/12/2026, D-055)** : le même réglage est visible sous « Informations personnelles » (bloc `.cvs-headsize`, `studio.toolbar.js`), avec des boutons **B** (gras) et **I** (italique) par ligne : clés `bold_name|title|contact` et `italic_name|title|contact` (vraies ou absentes, `CvDesign::HEADER_STYLE_KEYS`), rendues par `<sélecteur>,<sélecteur> *{font-weight:700|font-style:italic!important}`. Le gras impose le gras ; il ne retire pas celui d’\origine.
* **Nouveau modèle** : déclarer `header` (classes présentes dans le fichier du modèle) ; le groupe de tests « CV : tailles de l'en-tête réglables » le vérifie.
* **Enregistrement** : `studio.form.js › stateForDirty()` inclut les réglages de design (`__design`) : un changement de design seul déclenche l'enregistrement automatique (avant le 19/12/2026, il était perdu au rechargement).

## 32. Couleurs lisibles (26/12/2026, D-093)

Le panneau « Couleurs » signale un texte illisible, un fond sombre ou une couleur principale trop claire ; « Rendre lisible » garde la teinte (fond éclairci, couleur foncée). Rien n'est changé sans ce clic.

## Sauts de page et rubriques repliées (21/12/2026, D-056)

* `studio.sections.js › decorateBreaks()` dessine les lignes « Saut de page » dans la liste ET une copie dans `.cvs-break-folded`, placé sous le titre de la rubrique (hors de `g.body`, donc jamais replié). La feuille de style masque ce bloc quand la rubrique est ouverte (`.cvs-acc-open>.cvs-break-folded`).
* Libellé : premier champ rempli de l'entrée qui suit le saut (`entryName`), sinon son numéro.
