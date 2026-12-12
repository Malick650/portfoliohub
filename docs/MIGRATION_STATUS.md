# État de la reconstruction

> **Archive gelée le 12/12/2026.** Ce document retrace la reconstruction Laravel jusqu'à la v58 et l'état de décembre 2026.
> Il n'est plus complété : les nouvelles évolutions sont consignées dans `JOURNAL.md`, l'état courant dans `ETAT_ACTUEL.md`
> et les règles à respecter dans `DECISIONS.md` (voir `docs/README.md`).

Toutes les routes de l'ancien site (index.php, 155 routes) sont reprises sous Laravel avec les mêmes URLs.

## Testé (requêtes HTTP réelles sur une copie de votre base de production, faux serveur Moneroo)
Socle, base auto-réparante, authentification, pages publiques (12 modèles de portfolio, 9 modèles de CV), éditeurs portfolio/CV et leur
enregistrement, collaborateurs, tableau de bord, abonnement, transactions, paiements (abonnement/portfolio/CV + webhook), notifications,
support, statistiques, page sociale, paramètres, offres d'emploi, aperçus et impression de CV, accueil, pages légales, 14 pages d'administration
et leurs API (utilisateurs, moyens de paiement, abonnements, modèles…), tâches planifiées.

## Version v49 de l'ancien site (portée)
Comparaison complète v45 → v49 : 20 fichiers modifiés, 1 nouveau (`config/cv_custom.php`), tous repris :
- **Personnalisation des sections du CV** : titre de chaque section modifiable et ordre réorganisable (selon les zones de chaque modèle),
  enregistré dans la nouvelle colonne `cv.section_config` (migration automatique, idempotente). Les 9 modèles de CV mis à jour s'affichent
  dans l'ordre et avec les titres choisis (testé : ordre par défaut Expérience < Formation < Certification, personnalisé Certification < Formation < « Mon Parcours Pro »).
- **Niveau de langue personnalisé** (texte libre) pris en charge par l'éditeur et les modèles.
- **Enregistrement du CV assoupli** : seuls le prénom et le nom sont obligatoires (l'e-mail, s'il est saisi, doit être valide) ;
  les cartes laissées vides (compétence, langue, formation, expérience…) sont supprimées automatiquement à l'enregistrement.
- **Pages de paiement** (abonnement, portfolio, CV) mises à jour (redirection sur mobile).
- **Règles `.htaccess`** : fichiers cachés (sauf `.well-known`) et extensions sensibles (.sql, .log, .bak, .old, .zip, .md, .lock) jamais servis
  (ajoutées à `public/.htaccess` et au `.htaccess` de secours à la racine).

## Mises à jour sans rechargement de page (ajout, modification, suppression…)
Le moteur « PH_LIVE » de l'ancien site (injecté dans toutes les pages) est repris et étendu (`app/Support/Legacy/ph_live.js`) :
`PH_LIVE.swap` (rafraîchit des zones), `PH_LIVE.softNav` (navigation douce avec ré-exécution des graphiques), formulaires `data-ph-ajax`.
Les 19 rechargements de l'administration sont remplacés : utilisateurs (suppression + compteurs), abonnements, moyens de paiement
(liste + données de la fenêtre de modification), modèles, CV & portfolios (sélection d'un utilisateur, activation, assignation),
retraits (tableau + soldes), diffusion (historique), réglages (formulaires envoyés sur place, onglet conservé) et, côté utilisateur,
statistiques (période, onglet, suppression). 15 scénarios JavaScript réels (`tests/ui/ui.js`, dont la création/modification dans les éditeurs de portfolio et de CV) vérifient l'absence de navigation.
Reste une vraie navigation (volontaire) : liens de menu, connexion/déconnexion, retour après paiement Moneroo, redirection après suppression du compte.

## Contrôle d'ensemble des pages
Parcours automatique de toutes les pages (administration, utilisateur, publiques) : toutes répondent 200 (ou la redirection prévue), sans code PHP
affiché, sans avertissement, sans balise de sécurité en double, avec le moteur de mise à jour en direct injecté une seule fois.

## Limites connues (à vérifier lors de la recette)
- Les tests vérifient le serveur (codes HTTP, absence d'erreurs PHP, règles métier). **L'affichage dans un navigateur n'a pas été contrôlé visuellement** :
  les interfaces d'origine (HTML/CSS/JS) sont reprises telles quelles.
- Non testé avec les vrais services : Google/Facebook OAuth, SMTP, Moneroo, OpenRouter, import réel des flux d'offres.
- Test de fumée sur les 42 API d'administration et les 42 routes utilisateur : aucune erreur serveur. Les actions à effet externe (retrait Moneroo réel, envoi d'e-mails de diffusion, import réel des flux) n'ont pas été exécutées avec les vrais services.
- Les pages 404 et maintenance reprennent la mise en page d'origine. `portfolio_preview.php` n'était relié à aucune route : non repris.
- Les scripts hérités tournent via `app/Support/Legacy/Runtime.php` (requêtes préparées PDO de l'ancien site, sous le contrôle de Laravel).
  Une réécriture progressive en contrôleurs Eloquent reste possible, page par page, sans changer l'interface.

## Couche React « temps réel » (v50)
Cause du « il faut actualiser la page » : seules les zones `data-live` des éditeurs se rafraîchissaient ; tableau de bord, pastilles (notifications / support),
notifications, transactions et abonnement n'étaient lus qu'au chargement ; de plus `PH_LIVE.refresh()` ignorait un appel arrivé pendant un autre.
Correctifs : `PH_LIVE.refresh()` rejoue les demandes en attente ; `GET /api/utilisateur/live/summary` (LiveController) + bundle React `public/js/ph-react.js`
(sources : `resources/js/react/`, reconstruction : `npm install && npm run build:react`, inutile pour la mise en ligne — le fichier compilé est fourni).
React : tableau de bord rendu en composant, pastilles/nom/plan du menu, synchronisation des notifications, transactions, abonnement et cartes portfolio/CV.
Toute action réussie (POST) et tout changement venant d'un autre onglet ou du serveur déclenche une mise à jour (sinon toutes les 8 s, onglet visible).

## Correctifs connexion (v50)
- Redirection HTTPS : un POST (connexion, inscription, déconnexion) redirigé en 301 devenait un GET → « 405 Method Not Allowed ». Désormais 308 (méthode conservée) ; `GET /logout` ne renvoie plus d'erreur.
- Session/jeton expiré (419) : retour au formulaire avec un message clair ; la déconnexion fonctionne même avec un jeton expiré.
- Google / Facebook : erreurs explicites (clé secrète absente, échange refusé, annulation) et journalisées dans storage/logs. `.env` doit contenir GOOGLE_CLIENT_SECRET et FACEBOOK_APP_SECRET.
- Inscription / mot de passe oublié : une panne SMTP (MAIL_PASSWORD vide…) affichait une erreur 500 ; message clair + journal à la place.

## Correctifs temps réel / photos de CV (v51)
- **Admin › Moyens de paiement** : la boîte « Numéros de test Sandbox » n'était recalculée qu'au changement du select d'ajout ; après modification d'un moyen
  en Sandbox (ou création/suppression) elle restait masquée jusqu'au rechargement. Désormais la liste, le compteur ET la boîte sont rafraîchis sur place
  (`phRefreshMethods` → `updateSandboxBox`), y compris quand la liste était vide. Données relues via un bloc JSON dédié (plus de regex sur le HTML),
  valeurs du formulaire d'édition échappées, comparaison du mode insensible à la casse.
- **CV : photos disparues** : (1) `public/uploads/demo/` (photo de démo CV/portfolio, projets, clients, diplômes…) était absent du zip → aperçus de modèles sans image ;
  les 12 fichiers sont recréés. (2) À l'enregistrement, `photo_data = null` effaçait `photo_path` en base : `null` signifie maintenant « inchangé »,
  seule une chaîne vide retire la photo. (3) Les 9 modèles construisent l'URL de la photo sans `//` ni caractères non encodés. (4) `TemplateResolver::cvView`
  accepte les variantes de slug (gris/gray, vert/green, 2 colonnes…) pour ne plus retomber sur l'aperçu générique sans photo.

## Liens publics en temps réel (v52)
- **Visiteurs inclus** : `/portfolio/{slug}` et `/cv/{slug}` se mettent à jour sans rechargement chez tout le monde (avant : utilisateurs connectés seulement).
  `GET /api/live/version` est maintenant public (limite 240/min, hors du `throttle:global`), l'aperçu par identifiant (`i=`) reste réservé aux connectés.
- **Empreinte complète** : contenu, modèle, nom/e-mail/photo/plan du propriétaire, nom de l'application, visibilité (publié / désactivé par l'administration).
  Une page non visible ne renvoie qu'une empreinte fixe (aucun contenu deviné).
- **Page qui devient indisponible ou redevient disponible** (blocage admin, dépublication, réactivation) : rechargement automatique une seule fois.
- **Rythme** : 3 s après un changement, puis 6 s, puis 15 s si rien ne bouge ; reprise immédiate au retour sur l'onglet / au signal d'un autre onglet.
- Correction : l'ancienne API pouvait renvoyer deux JSON collés (`ph_exit()` dans un `try`) ; une seule réponse est émise maintenant.
- **CV** : `remove_photo: true` retire la photo ; `null`/vide ne l'efface plus (Laravel convertit `''` en `null`).

## Affichage « liste / éditeur » du CV, ordinateur (v53)
- **Barre latérale** (14 pages) : bouton « Lettre de motivation » avant « Offres d'emploi » — **actif** : la base, le rendu, l'API, la page liste et l'éditeur existent (`docs/LETTRES.md`).
- **Page « CV » (`/utilisateur/cv`)** = liste : barre latérale visible, grille des CV avec la tuile « Créer un nouveau CV » en premier (+ boutons de vue grille/liste, la vue liste n'est qu'un emplacement).
- **CV ouvert** (`/utilisateur/cv/{id}/edit`, ou `/utilisateur/cv?nouveau=1` pour un CV vide) : barre latérale masquée, barre du haut **blanche** (voir `docs/CV_STUDIO.md` § 29.1) avec « ← CV » (retour à la liste),
  titre au centre (suit prénom/nom), annuler/refaire, langue, menu ⋮ (Renommer, Partager, Dupliquer), notifications, Prévisualiser, Enregistrer, Télécharger ;
  formulaire à gauche, aperçu à droite avec barre d'outils flottante (Modèles, Police, Espacement, Mise en page, Couleurs, plein écran).
- **Logique existante conservée** : Enregistrer, Prévisualiser, Partager (modale existante), Modèles (amène à la grille de modèles), Télécharger (flux `?print=1` de la page publique, version enregistrée), aperçu en direct.
  **Emplacements seulement (sans fonction)** : annuler/refaire, langue, renommer, dupliquer, police, espacement, mise en page, couleurs, vue en liste, lettre de motivation.
- Mobile / tablette (< 1025 px) : affichage d'origine inchangé. Les boutons « Créer un CV » du tableau de bord, des statistiques et des offres d'emploi ouvrent directement un CV vide.
- Correction : erreur JS `onCvTplIframeLoad is not defined` au chargement (iframe vide qui se chargeait avant la définition de la fonction).

## CV Studio (v54) — éditeur de CV avec aperçu en direct
Architecture complète et guides d'extension : **docs/CV_STUDIO.md**.
- Aperçu = vrai rendu du modèle (`POST /api/utilisateur/cv/preview`), mis à jour à chaque frappe, clic sur une section → ouverture de la partie du formulaire.
- Texte enrichi (gras, italique, souligné, lien, listes, alignement) dans les champs longs ; texte brut ancien rendu comme avant.
- Panneau « Modèles » (superposé à l'aperçu), Police, Espacement, Mise en page (inversion des colonnes, motif), Couleurs ; annuler/refaire ; renommer ; dupliquer.
- 9 modèles « tokenisés » (`tools/cv-studio/`) : rendu identique à l'original tant qu'aucun réglage n'est choisi (vérifié pixel à pixel).
- Migration `2026_11_26_000001` : `cv.design_config`, `cv.doc_name`.
- (v54, suite) Langue du CV : libellés fixes des 9 modèles traduits (FR/EN/ES/DE/PT/IT, `config/cv_studio_labels.php`), format des dates, format de page.
  IA : `POST /api/utilisateur/cv/ai/translate` et `/ai/suggest` (OpenRouter via `AiTextService`, champs de texte seulement).
  Tests PHP : `php tests/cv-studio/run.php`.
- (v54, fin) Page « Mes CV » : bascule grille / liste fonctionnelle (`public/js/cv-studio/studio.list.js`, préférence mémorisée dans `localStorage` clé `ph_cv_view`, styles = section 9 de `public/css/cv-studio.css`). Mobile / tablette inchangés.
- (v55) Clic dans l'aperçu → **entrée et champ exacts** du formulaire (`studio.target.js`, test `tests/cv-studio/js/target.test.cjs`).
  Formulaire (ordinateur) : blocs « Sections du CV » et « Choisir un modèle » masqués (remplacés par le panneau Modèles et le menu des sections) ;
  mobile / tablette inchangés. Aperçu : barre ⠿ / ⋮ sur la section survolée → menu (titre, monter / descendre, effacer), glisser pour déplacer.
  Sécurité : middleware `LimitRequestSize` (413) sur aperçu / IA / renommer / dupliquer, `nosniff` sur l'aperçu. Reste à faire : docs/CV_STUDIO.md § 11.

- (v56) Suggestions IA : bouton ⟳ « Nouvelles suggestions » accolé au bouton principal ; panneau collé dans le champ (flèche vers le bouton), cartes « + » insérées en un clic.
  Typographie : Inter auto-hébergée (`public/fonts/inter`, licence OFL), `public/css/ph-typography.css` lié sur toutes les pages applicatives ; les anciens noms (Nunito, DM Sans, Syne, Instrument Serif) sont des alias vers Inter. Détails : docs/DESIGN_SYSTEM.md.
  Non couverts volontairement : modèles de CV / portfolio et leurs aperçus (polices propres).
- (v57) Formulaire du CV traduit selon la langue choisie (`studio.i18n.js`, route `GET /api/utilisateur/cv/ui/{lang}`, `App\Support\Cv\CvI18n` ; 24 langues, anglais écrit à la main, autres produites par l'IA puis mises en cache dans storage/app/cv-i18n). Libellés fixes des modèles : même cache.
  Tunnel de paiement : `ph-checkout.css/js` (étapes, récapitulatif, bouton, fenêtres). Statistiques : `ph-stats.css` + `ph-stats-live.js` (rafraîchissement automatique sans rechargement, pastille « En direct »).
  Sécurité : plus aucun `eval()`, `Permissions-Policy camera=(self)` (prise de photo), `upgrade-insecure-requests` en https, sondages « notifications » passés de 1 s à 10–15 s (onglet visible seulement).
  Aperçu : position du clic mesurée dans le texte (et non la boîte) → début/fin de date fiables ; test e2e Chrome sur les 9 modèles : tests/cv-studio/e2e. Suggestions IA : bouton rond ⟳ à GAUCHE du bouton.
  PAS ENCORE FAIT : sections du bas du formulaire (Signature, Cours, Qualités, Réalisations, rubriques personnalisées), options du menu ⋮ par entrée (taille, style…), refonte de l'administration.
- (v58) **Aperçu en temps réel** : mise à jour « en place » (écho immédiat à la frappe + fusion du rendu serveur sans recharger l'iframe), barre de chargement seulement après 1,2 s,
  `Server-Timing`, compression `mod_deflate`, route d'aperçu à 600 / min (docs/CV_STUDIO.md § 13).
  **Barre d'import** (formulaire) : « Importer un fichier » (coller / photo / fichier / portfolio, fonctionnel) et « Adapter mon CV à une offre d'emploi » (bouton seul) ; l'import LinkedIn est abandonné (§ 14).
  **Fenêtre Photo** (importer / caméra / profil, recadrage carré, zoom, pivoter) + ⋮ Modifier / Supprimer dans le formulaire et sur l'aperçu (§ 15). `cvgreen` : listes du texte enrichi corrigées.
  Tests : PHP 345, JS (jsdom) 5 fichiers, navigateur 5 scénarios (voir tests/cv-studio/e2e/README.md).
  PAS ENCORE FAIT : cartes d'entrées natives (repliées / dépliées), ⋮ au niveau des champs, bascule « En faire le titre du CV », avertissements / pastilles des suggestions IA, 29 langues (24 aujourd'hui),
  format mobile du CV, refonte de l'administration (temps réel, sécurité). Côté ⟳ : captures = à DROITE du bouton, code actuel = à GAUCHE (à trancher).

## CV Studio — état (décembre 2026)
Seule la page de **création / modification de CV** est reprise à l'identique des captures de référence ; le reste de l'application garde son comportement. Détail et mode d'emploi : `docs/CV_STUDIO.md`.
- Fait : formulaire en accordéon (⋮ sur la section dépliée), aperçu en direct (mise à jour en place, écho à la frappe), contrôles au survol aux tailles des captures, loupe sur les zones vides, clic sur le texte → champ exact,
  menu ⋮ complet (styles, colonne, emplacement exact, masquer, garder ensemble, sauts de page), rubriques ajoutées, signature (dessiner / taper / importer), photo (importer / caméra / profil / recadrage),
  suggestions IA, import de fichier, fenêtre Enregistrer / Publier, annuler / refaire, **24 langues** (interface, libellés des modèles, mois) livrées dans le code.
- Tests : `php tests/cv-studio/run.php` (PHP), `tests/cv-studio/js/*.test.cjs` (jsdom), `tests/cv-studio/e2e/browser/*.cjs` (Chrome réel) — voir `tests/cv-studio/e2e/README.md`.
- Limites assumées : le banc navigateur n'est pas l'éditeur Laravel réel (pas de base ni de session) ; l'IA est simulée ; la caméra est simulée ; les traductions des 22 langues sont à faire relire par des locuteurs natifs.
- À faire : « Adapter mon CV à une offre d'emploi », panneau d'administration du studio, relecture des traductions.

