# Lettres de motivation

> **État d'avancement (12/12/2026).** Tout est livré : base de données, rendu des lettres (**13 modèles, une page de rendu par modèle**, 6 langues ; **5 proposés** : Chrono, Vertical, Horizontal, Informel, Metro), services, API JSON,
> assistant de rédaction, page liste `/utilisateur/lettres` (grille de vignettes des vraies lettres / liste), **éditeur plein écran** `/utilisateur/lettres/{id}/edit`
> (même disposition que l'éditeur de CV), aperçu et impression. L'entrée de menu « Lettre de motivation » et l'action « + » du téléphone
> sont **actives** (`config/ph_nav.php`). Le test PHP « Lettres de motivation » garde la règle : *le menu n'est actif que si la vue de l'éditeur existe*.
> Reste hors périmètre : l'interface des lettres est en français seulement (voir § 9).

## 1. Fichiers

| Rôle | Fichier |
|---|---|
| Table `lettres` + type `lettre` dans `collaborateurs` | `database/migrations/2026_12_07_000001_create_lettres_table.php` (rejouée aussi par `DatabaseHealer`) · modèle `app/Models/Lettre.php` |
| Contenu d'une lettre (structure, nettoyage, phrases fixes par langue, dates) | `app/Support/Letter/LetterContent.php` |
| Modèles + rendu HTML A4 | `app/Support/Letter/LetterTemplates.php` · `resources/views/letter/page.php` (cadre commun, mise à l'échelle) · **`resources/views/letter/templates/<clé>.php`** (une page par modèle) · polices de signature `public/fonts/signature/` |
| Droits, création, enregistrement, renommer, dupliquer, supprimer, CV et offres proposés | `app/Services/Letter/LetterService.php` |
| Assistant de rédaction (corps de la lettre) | `app/Services/Letter/LetterAiService.php` (via `AiTextService`) |
| Pages | `app/Http/Controllers/User/LetterController.php` (liste, éditeur, aperçu, impression) |
| Actions JSON | `app/Http/Controllers/User/LetterApiController.php` · routes dans `routes/web.php` (groupe authentifié) |
| Éditeur (plein écran, sans menu latéral : comme l'éditeur de CV) | `resources/views/user/lettre-editor.php` (page) · `partials/letter-editor.php` (composant) · `public/css/letter-editor.css` · `public/js/letter/letter-editor.js` (ES5, autonome : n'embarque pas le CV Studio) |
| Liste | `resources/views/user/lettres.php` · `partials/letter-list.php` · `public/css/letter-list.css` · `public/js/letter/letter-list.js` (les vignettes sont de vraies lettres : `…/preview?thumb=1`, plus de feuille de miniatures dessinées) |
| Fenêtre « Partager » (commune CV / lettres / portfolios) | `partials/share-modal.php` · `public/js/share-modal.js` · `CollaboratorController` (`TABLES`) |
| Notification passagère | `public/css/ph-toast.css` · `public/js/ph-toast.js` |

## 2. Données d'une lettre
`LetterContent` : `sender` (prénom, nom, poste, `poste_titre` « en faire le titre de la lettre », photo, adresse, code postal, ville, email, téléphone) · `recipient` (nom, fonction, entreprise, adresse, ville) · `lieu`, `date` (AAAA-MM-JJ) ·
`objet`, `salutation`, `body` (paragraphes séparés par une ligne vide, 6 000 caractères ; gras (`**mot**`), italique (`*mot*`), listes (`- ` puces, `1. ` numéros) et titres (`## `) admis, voir « Mise en forme du texte » ci-dessous) · `closing` · `signature` (`mode` texte|aucune, `text`, `font` dancing|vibes|kaushan) ·
`pj` (pièce jointe annoncée) · `ctx` (poste, entreprise, annonce — contexte de l'assistant, **jamais affiché dans la lettre** ; `offre` = intitulé de l'offre choisie, pour réafficher le bouton « Sélectionner une offre » au rechargement).
Modèle (`chrono` — **par défaut** —, `vertical, horizontal, informel, metro` — ajoutés le 20/12/2026 et proposés avec Chrono (`LetterTemplates::OFFERED`) —, `professionnel, elegant, circulaire, moderne, luxe, classique, minimal, bandeau` — gardés pour les lettres qui les utilisent) et mise en forme (`design` : couleur d'accent `#rrggbb`, police `sans|serif|humanist`,
interligne 1,2 à 1,9, marges `s|m|l`, alignement `left|justify`, page `a4|letter`) sont enregistrés à part ; chaque valeur vient d'une liste fermée ou d'une plage bornée (`LetterTemplates::design()`).
La **photo** est un chemin `uploads/…` (`LetterContent::photoPath()` n'accepte que cette forme) : soit celle du CV choisi, soit une photo **téléversée depuis la lettre** (`POST /api/utilisateur/lettres/photo`) ; à chaque enregistrement, `LetterService::allowedPhoto()` refuse le chemin d'une photo qui n'est pas à l'utilisateur (sa propre photo, celle d'un de ses CV / portfolios, ou celle déjà enregistrée dans la lettre).
**Mise en forme du texte** : le corps est du texte simple avec un balisage minimal, interprété **après** l'échappement HTML (seules les balises `p, br, ul, ol, li, h3, strong, em` peuvent sortir). `LetterContent::blocksHtml()` rend chaque paragraphe : lignes `- texte` ou `• texte` = liste à puces, `1. texte` ou `1) texte` = liste numérotée (démarre au numéro de la première ligne), `## texte` = titre, autres lignes = paragraphe (retours à la ligne conservés) ; `inlineHtml()` y applique `**gras**`, `*italique*` et `***les deux***` ligne par ligne (un astérisque isolé, `5*3*2`, `1.5 million` ou `#hashtag` restent du texte). `plain()` retire tout le balisage pour les extraits de la liste. L'éditeur propose les boutons **B**, *I*, **H** (titre), puces et numéros (et Ctrl/⌘ + B / I) : gras / italique entourent la sélection, titre / listes préfixent chaque ligne touchée ; un second appui retire la mise en forme ; **Entrée** au bout d'une puce ou d'un numéro crée l'élément suivant, **Entrée** sur un élément vide termine la liste.
**Ménage des photos** : une photo téléversée (`uploads/cv/{id}/photo_lettre_…`) est effacée quand elle est remplacée ou retirée, ou que sa lettre est supprimée, **sauf** si une autre lettre (copie, partage) la montre encore ; à chaque nouveau téléversement, les envois abandonnés depuis plus d'un jour et utilisés par aucune lettre sont aussi effacés. Les photos de CV (`photo_cv_…`) ne sont jamais touchées. Langues : `fr, en, es, de, pt, it`
(la langue de la **lettre**, indépendante de celle de l'interface) : formule d'appel, formule de politesse, « Objet : », date, « Pièce jointe : » suivent la langue.
Une lettre peut être rattachée à un de **ses** CV (`cv_id`) : il sert à préremplir et à nourrir l'assistant.

## 3. Droits
`LetterService::access()` → `owner` (propriétaire) · `edit` / `view` (collaborateur, table `collaborateurs`, `item_type = 'lettre'`) · `null`.
Le propriétaire peut tout ; un collaborateur en modification enregistre et renomme ; en lecture seule il voit, imprime. **Supprimer, dupliquer, partager = propriétaire seulement.**
Chaque action revérifie les droits côté serveur (le masquage des boutons n'est qu'un confort). Limite : **50 lettres par compte** (protection de la base).

## 4. API (toutes authentifiées, JSON, taille de requête bornée, limitées en fréquence)
| Méthode et adresse | Corps → réponse |
|---|---|
| `POST /api/utilisateur/lettres/create` | `{source: blank\|cv\|offre, cv_id?, offre_id?, lang?, template?}` → `{success, id, edit_url}` |
| `POST /api/utilisateur/lettres/{id}/save` | `{content, template, design, langue, cv_id?}` → `{success, updated_at}` (le contenu est **normalisé côté serveur**) |
| `POST /api/utilisateur/lettres/{id}/rename` · `/duplicate` · `/delete` | `{name}` · — · — |
| `POST /api/utilisateur/lettres/preview` | contenu **non enregistré** → HTML de la lettre (même rendu que l'impression), aucune écriture |
| `POST /api/utilisateur/lettres/ai/generate` | `{content, langue, tone, cv_id?}` → `{options:[texte, texte]}` (15 demandes / 10 min) |
| `POST /api/utilisateur/lettres/photo` | `{image: data-URI}` → `{success, path}` : l'image est décodée, recadrée au centre en carré (≤ 640 px) et **réencodée en JPEG** côté serveur (rien d'autre que des pixels n'est gardé), rangée dans `uploads/cv/{id}/` ; 20 envois / minute, 1 Mo au plus |
| `GET /api/utilisateur/lettres/offres?q=` · `/offres/{id}` | offres actives (titre, employeur, lieu) · détail pour préremplir |
| `GET /api/utilisateur/lettres/cv/{id}?langue=` | coordonnées et poste d'**un de ses CV** (jamais celui d'un autre) |

## 5. Sécurité
* **Deux protections indépendantes** : tout ce qui vient du navigateur passe par `LetterContent::normalize()` (texte brut, balises et scripts retirés, longueurs bornées, e-mail et date vérifiés) **puis** chaque valeur est échappée au rendu. Couleur et police viennent de listes blanches (jamais de CSS libre).
* Aperçu et impression : en-têtes `noindex`, `no-store`, `nosniff`. Pas de calque de réaction (`ph-react.js`) sur ces pages (`InjectLiveScript`).
* Assistant IA : seuls des faits de liste blanche partent chez le fournisseur (poste, entreprise, nom du candidat, titre / compétences / 4 expériences / 3 formations du CV **de l'utilisateur**) — jamais e-mail, téléphone, adresse. L'annonce collée est une donnée **non fiable** : encadrée par `<job_ad>`, avec l'ordre de ne suivre aucune instruction qu'elle contient. La réponse est validée (JSON, texte brut, ≥ 80 caractères, formule d'appel / de politesse retirées) ; rien n'est enregistré par l'assistant.

## 6. Télécharger = impression
« Télécharger » enregistre directement un PDF à vrai texte (`public/js/ph-pdf.js`, D-068) : ni nouvel onglet, ni fenêtre d'impression. La formule gratuite porte le filigrane « BROUILLON » (D-069).
L'aperçu (`/preview`) affiche la lettre ; sur écran étroit la feuille de 794 px est réduite pour tenir en largeur (pas de défilement horizontal).

## 7. Page liste
Page **grise** (`body.lt-list-page`), titre « Lettres de motivation » dans la barre du haut, **bascule à deux icônes** en haut à droite (grille active en bleu / liste), choix mémorisé (`localStorage.ph_letter_view` : `tiles` | `rows`).
* **Grille** : carte pointillée « Créer une nouvelle lettre de motivation + » en premier, puis une carte par lettre : **la vignette est la vraie lettre** (même rendu que l'impression, dans un cadre `sandbox="allow-same-origin"` sans script, réduit à la largeur de la carte par `fit()`), bouton ⋮ en bas à droite de la vignette, titre en gras (une ligne, points de suspension), « Modifié il y a … » (recalculé chaque minute depuis `<time datetime>`).
* **Liste** : ligne = petite vignette + titre + date + icônes Aperçu · Partager · Télécharger · ⋮ (toute la ligne ouvre l'éditeur).
* **Menu ⋮** (même ordre que cv.fr) : Modifier · Renommer · Aperçu │ Partager · Dupliquer · Télécharger │ Supprimer (propriétaire). Lettres partagées : Modifier (si droit d'édition) · Aperçu · Télécharger.
* Création : fenêtre « Nouvelle lettre de motivation » — *Partir de zéro* · *À partir d'un de mes CV* · *Pour une offre d'emploi* (recherche, CV joint facultatif) + langue. `?nouvelle=1` l'ouvre directement. Nouvelle lettre = modèle **Chrono**, bleu.
* Temps réel : la zone `[data-live="letterList"]` est rafraîchie par `ph_live.js` (événement `lettre`).

## 8. Éditeur (`/utilisateur/lettres/{id}/edit`)
Disposition de l'éditeur de CV (bleu `#173dff`, sans menu latéral) :
* **Barre du haut** : « ← Lettres » · nom de la lettre + état d'enregistrement (nuage) · annuler / rétablir **toute la lettre** · langue de la lettre (FR ▾) · ⋮ (Partager, Renommer, Ouvrir en grand, Retour) · Enregistrer · **Télécharger** (bleu).
* **Colonne de gauche** : « Sélectionner un CV | Sélectionner une offre » puis trois rubriques repliables, chacune avec ⋮ et chevron : *Informations personnelles* (photo du CV, prénom, nom, emploi recherché + interrupteur « titre de la lettre », e-mail, téléphone, adresse, code postal, ville), *Destinataire* (entreprise, nom, fonction, adresse, code postal, ville), *Contenu* (lieu, date, objet, formule d'appel, texte, assistant, formule de politesse, signature, pièce jointe). Sur téléphone : une seule rubrique ouverte à la fois.
* **Colonne de droite** : la feuille en direct + **barre flottante** : Modèle (bande des 5 vignettes proposées, rechargées avec la couleur courante) · Aa (police) · Interligne et marges · Mise en page (alignement, A4 / Lettre US) · Couleur (8 pastilles + couleur libre) · plein écran. Un modèle ne touche pas à une couleur / police / alignement personnalisés ; sans personnalisation ils suivent le modèle.
* **Téléphone** (≤ 1024 px) : formulaire pleine largeur ; boutons flottants **Modèles** (à gauche, bleu) et **Voir la lettre** ; la feuille s'ouvre en plein écran (bouton « Modifier » pour revenir) ; menus et réglages deviennent des feuilles du bas **avec une croix** ; choisir un modèle referme la fenêtre ; les modèles défilent à l'horizontale.
* **Aperçu en direct** : chaque frappe → `POST /api/utilisateur/lettres/preview` (anti-rebond 350 ms, requête annulable, réponses obsolètes ignorées) → HTML placé dans l'iframe d'**arrière-plan**, échangée avec celle d'avant quand elle est chargée : aucun clignotement, position de défilement conservée.
* **Le champ sélectionné → la zone de la lettre** : quand le curseur entre dans un champ, la zone correspondante de la feuille (`.lt-head`, `.lt-recipient`, `.lt-subject`, `.lt-body`, `.lt-sign`…) est amenée dans la partie visible **si elle ne l'est pas entièrement**. Liste fermée `ZONES` dans `letter-editor.js`.
* **La lettre → le champ** : un clic sur une information (téléphone, ville, date, nom du destinataire…) place le curseur dans son propre champ, même quand plusieurs informations sont sur la même ligne (`pvChamp`, D-093).
* **Enregistrement** : automatique 1,5 s après la dernière frappe, ou tout de suite (bouton, Ctrl/⌘ + S, départ de la page). Une demande à la fois ; si l'on tape pendant l'envoi, un nouvel enregistrement suit. En cas d'échec : message + nouvel essai automatique, le formulaire reste tel quel. *Dernière écriture gagnante* (pas de fusion entre deux onglets). « Télécharger » enregistre d'abord ce qui n'est pas encore enregistré.
* **Annuler / rétablir** (nouveau) : instantanés du contenu **et** de la mise en forme (60 au plus, pris 0,6 s après une modification) ; Ctrl/⌘ + Z et Ctrl/⌘ + Maj + Z hors des champs de saisie (dans un champ, l'annulation du navigateur reste active). « Vider cette section » demande d'abord une confirmation (fenêtre `#leOvConfirm`, focus sur « Annuler ») puis reste annulable.
* **CV et offre** : le CV choisi remplit coordonnées, photo (la photo du CV ; sans photo → retirée), poste ; ne remplace jamais lieu / objet / pièce jointe déjà remplis. L'offre remplit entreprise, ville (si vide), poste, annonce (contexte de l'assistant, jamais affichée) et l'objet s'il est vide ou était celui de l'offre précédente. **L'offre choisie est conservée** (`ctx.offre`) : après rechargement, le bouton affiche son intitulé.
* **Assistant de rédaction** : ton, deux propositions, « Remplacer » ou « Ajouter à la suite » avec bouton *Revenir au texte précédent* ; l'annonce collée est une donnée non fiable (§ 5).
* **Lecture seule** : un collaborateur en lecture voit la lettre, déplie les rubriques, ouvre l'aperçu en plein écran et imprime ; champs et barre flottante désactivés, rien n'est envoyé.
* **Versions des fichiers (cache)** : la page réelle (`resources/views/user/lettre-editor.php`) ajoute `?v=<date du fichier>` à chaque script et feuille de style. Elle utilise la variable `$__ver` (et **non** `$__v`, que le composant `partials/letter-editor.php` redéfinit pour lire un champ du formulaire : avec ce nom, les `?v=` des scripts sortaient vides, et un téléphone gardait un ancien `letter-editor.js` avec le nouveau HTML → rien n'était cliquable). Un test PHP contrôle que **tous** les fichiers de la page réelle ont un numéro de version.
* **Filet de sécurité** : un petit script de la page réelle surveille le démarrage de l'éditeur (`window.__leReady`, posé par `letter-editor.js` en fin d'initialisation ; `window.__leSecBound` quand les rubriques sont branchées). Si, 2,5 s après le chargement, l'éditeur n'a pas démarré, un bandeau jaune (`.le-boot-err`) apparaît en haut du formulaire avec la cause (première erreur JavaScript, ou « fichier introuvable ou ancien ») et les rubriques restent dépliables par un clic de secours.
* **Sécurité** : tout texte inséré dans le DOM l'est avec `textContent` / `createElement` (aucun `innerHTML` dans l'éditeur) ; le serveur normalise chaque valeur (§ 5).

## 9. À faire
0. Le texte n'a pas d'alignement par paragraphe ni de listes imbriquées. Le lien « Créer un nouveau CV » mène à `/utilisateur/cv` (route vérifiée par un test).
1. Traduire l'interface des lettres (aujourd'hui en français seulement) dans les 22 langues, comme `resources/cv-i18n/ui/`.
2. Un vrai PDF produit par le serveur (aujourd'hui : impression du navigateur, § 6).
3. Fusion des modifications de deux onglets ouverts sur la même lettre (aujourd'hui : dernière écriture gagnante).

## 10. Tests
* PHP : `php tests/cv-studio/run.php Lettres` — contenu, modèles (liste blanche, mise en forme bornée), échappement, assistant (réponses simulées), liste (rendu réel), éditeur (balisage réel), routes protégées, règle du menu.
* Navigateur — liste : `tests/cv-studio/e2e/browser/letterlist.cjs` (132 vérifications ; rendu réel via `render_letterlist.php` ; Chrome 1280 / 390 / 320 px : grille / liste, vignettes de vraies lettres, menu ⋮, aperçu, renommer, dupliquer, supprimer, partage, création depuis un CV ou une offre, texte hostile).
* Navigateur — éditeur : `tests/cv-studio/e2e/browser/letter-editor.cjs` (284 vérifications : mise en page 1280 / 390 / 320 px, rubriques, aperçu sans clignotement, enregistrement et échecs, barre flottante (modèle, police, espacement, mise en page, couleur), langue, CV, offre, assistant, annuler / rétablir, offre conservée, gras / italique / titres / listes (boutons, raccourcis, touche Entrée, aperçu, contenu hostile), photo téléversée (recadrage, refus du serveur, fichier non image), menus ⋮, renommer, lecture seule, contenu hostile, téléphone : feuilles du bas avec croix). Le balisage vient du vrai composant (`render_letter_editor.php`), l'aperçu du vrai moteur (`render_letter_post.php`).
* Page réelle de l'éditeur dans le navigateur : `/__lettereditor?s=<scénario>&real=1` sur le banc (rend le vrai fichier `lettre-editor.php` avec `ph_live.js` et `ph-react.js` injectés comme en production) ; scénarios : normal, vide, lecture, edition, xss, long, offre, sanscv (compte sans CV).
* Banc de rendu des lettres : `php tests/cv-studio/e2e/render_letter.php [modèle] [complet|vide|long|xss] [langue]`. Banc complet : `node tests/cv-studio/e2e/browser/server.cjs` (port 8791).

## 11. Modèles ajoutés le 20/12/2026
Mises en page inspirées de la gamme de cv.fr (Vertical, Horizontal, Informel, Metro : les quatre qui manquaient), dessin et code propres au site, aucun fichier recopié.
* **Vertical** : liseré de couleur sur toute la hauteur, colonne teintée (photo, nom, emploi, « Informations personnelles » avec icônes), lettre à droite. Couleur par défaut bordeaux `#9b2335`.
* **Horizontal** : bandes de couleur en haut et en bas, fiche à libellés à gauche (Nom, Adresse e-mail, Téléphone, Adresse), grand nom au-dessus de la lettre. Vert `#12946b`.
* **Informel** : colonne foncée pleine hauteur (bloc de couleur, photo, fiche à libellés en blanc), petit trait de couleur et grand nom au-dessus de la lettre. Bleu `#2b4a7a`.
* **Metro** : sans aplat ; grand nom en capitales espacées, filet épais, coordonnées sur une ligne, lettre pleine largeur. Noir `#111318`.
* Coquille commune (`letter/page.php`) : `$partInfos()` (fiche à libellés) et `$LBL` (libellés dans les 6 langues de la lettre) ; adresse e-mail coupable avant « @ » seulement (`<wbr>`), aussi dans les coordonnées à icônes.
* Tests : `php tests/cv-studio/run.php "nouveaux modèles"` (rendu, couleurs, photo, libellés traduits, texte hostile).
