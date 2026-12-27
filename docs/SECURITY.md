# Failles corrigées par rapport à l'ancien site

| # | Faille de l'ancien site | Correction |
|---|---|---|
| 1 | **Paiement** : le plan activé venait d'un paramètre du navigateur (`plan_id`) : payer le plan le moins cher puis valider avec l'identifiant du plan Premium | Le plan vient du paiement enregistré ; montant et devise comparés à Moneroo ; application atomique (une seule fois) |
| 2 | Aucun webhook de paiement : un paiement pouvait rester non pris en compte si le client fermait son navigateur | Webhook signé (HMAC-SHA256, `X-Moneroo-Signature`) qui re-vérifie auprès de Moneroo |
| 3 | **CSRF** : `GET /utilisateur/paiement?plan_id=…` changeait le plan vers un plan gratuit (lien piégé) ; `GET /logout` | Activation par formulaire POST protégé ; déconnexion en POST ; jeton CSRF sur toute écriture |
| 4 | **SSRF** : les liens vidéo des portfolios étaient ouverts par le serveur sans filtre ; imports de flux d'offres idem | Uniquement http/https, ports 80/443, IP publiques, redirections revalidées, IP épinglée |
| 5 | **Exécution de code** : le nom d'un modèle (admin) était écrit dans un fichier PHP généré | Nom nettoyé ; fichiers dans le dossier des vues uniquement |
| 6 | Proxy d'URL ouvert (`proxy_url.php`), SSL non vérifié | Supprimé |
| 7 | Formulaires publics (contact, newsletter) sans limite : inondation de la boîte du propriétaire | 5 requêtes / 10 min / IP, 30 / jour / portfolio, contenu échappé, seulement portfolios publiés |
| 8 | Envois de fichiers : type déterminé par le nom, chemins d'autres utilisateurs acceptés | Type vérifié par le contenu, noms aléatoires, chemins restreints au dossier de l'utilisateur, aucun script exécutable dans `public/uploads` |
| 9 | Détails d'erreur PHP (fichier, ligne) renvoyés au navigateur | Messages génériques, erreurs journalisées |
| 10 | Liens `javascript:` acceptés dans les réseaux sociaux | http(s) uniquement |
| 11 | IP des visiteurs lue dans un en-tête falsifiable ; géolocalisation HTTP sans chiffrement à chaque visite | IP fiable (proxys de confiance), géolocalisation désactivée par défaut, après envoi de la page |
| 12 | `CREATE TABLE` / `ALTER TABLE` à l'exécution, runtime DDL | Remplacés par des migrations idempotentes |
| 13 | Espace admin : permissions vérifiées seulement sur certaines pages, pas sur les API ; auto-blocage possible | Permission par rubrique appliquée à chaque route (page ET API) ; un admin ne peut pas se bloquer ; validations ajoutées |
| 14 | Mot de passe : politique faible, comparaisons non constantes | 10 caractères min., lettres + chiffres ; bcrypt remis à niveau à la connexion ; temps de réponse constant ; limitation par IP et par e-mail |
| 15 | Clés API stockées avec l'ancien APP_SECRET (fichier serveur) | Chiffrement Laravel (`lv1:`) ; anciennes valeurs relues via `LEGACY_APP_SECRET` ; jamais ré-affichées |
| 16 | « Marquer comme lu » (notifications) visait une table inexistante | Corrigé |

## À faire de votre côté
- Après la mise en production, **changer** les secrets qui ont circulé en dehors du serveur (clés Moneroo, OAuth Google/Facebook, clé OpenRouter, mots de passe SMTP et base).
- Garder `APP_DEBUG=false` et `APP_ENV=production`.
- La colonne `users.admin_temp_password` (mot de passe temporaire chiffré) est conservée : elle est remise à NULL dès que l'utilisateur change son mot de passe.

## Politique de sécurité du navigateur (CSP)
Les scripts, styles et polices viennent uniquement du site (D-067, D-073) : aucun service extérieur ne peut exécuter de code dans une page.
Restent autorisés : les vidéos intégrées (YouTube, Vimeo, TikTok, Dailymotion, Facebook, Instagram, Google Drive) et le paiement Moneroo.
Piste de durcissement ultérieur : remplacer les scripts inline des modèles par des scripts à « nonce » afin de retirer `unsafe-inline`.

## Complément (v57)
- `eval()` supprimé (fonctions de compatibilité définies explicitement).
- `Permissions-Policy` : caméra autorisée pour le site seulement (prise de photo du CV), micro/géolocalisation/paiement refusés.
- `upgrade-insecure-requests` ajouté à la CSP en https.
- Sondages de notifications : 10–15 s et seulement onglet visible (avant : 1 requête/seconde par onglet, risque de saturation).
- Traduction de l'interface (`CvI18n`) : code de langue validé contre une liste blanche, texte envoyé à l'IA = textes fixes de l'application uniquement, réponse filtrée (clés demandées, balises retirées, longueur bornée), verrou par langue, aucun appel IA au rendu d'un CV.
- Revue des requêtes SQL du code hérité : toutes préparées ; les rares fragments dynamiques (ORDER BY, LIMIT, IN) viennent d'une liste blanche ou d'entiers.

## Complément (v58) — aperçu en place, import, photo
- **Mise à jour en place de l'aperçu** : le HTML reçu est analysé par `DOMParser` (document inerte) et fusionné nœud par nœud ; les `<script>`, commentaires, attributs `on*`,
  URL `javascript:` / `vbscript:` et les nœuds du pont (`id="cv-studio-*"`) sont ignorés. Seuls les messages venant de `window.parent` sont acceptés ; HTML ≤ 4 Mo ; l'iframe reste
  en `sandbox="allow-scripts"` sans `allow-same-origin`. Test : `tests/cv-studio/e2e/browser/patch-security.cjs` (HTML hostile neutralisé, message d'une autre fenêtre ignoré).
- Route d'aperçu : 600 requêtes / min / utilisateur (la frappe en envoie plusieurs par seconde) ; toujours `auth` + CSRF + `LimitRequestSize`.
- **Import** : extension et taille vérifiées dans le navigateur ET par le serveur (`/api/ai/extract` : 10 requêtes / 10 min, 20 Mo au total) ; CSRF ; aucun nom de fichier ni message du serveur
  n'est interprété comme HTML (`textContent`) ; flux caméra arrêtés à la fermeture (`Permissions-Policy: camera=(self)`).
- **Photo** : seuls JPEG / PNG / WebP ≤ 10 Mo et ≤ 60 millions de pixels sont décodés ; l'image est redessinée (canvas) en JPEG carré : un fichier piégé (SVG, métadonnées, polyglotte)
  n'atteint jamais le serveur. `setPhoto()` n'accepte qu'une URL `data:image/(jpeg|png|webp);base64,…`. Côté serveur, `MediaStore::saveDataUri` revérifie le type par le contenu
  (`getimagesize`) et la taille ; la suppression exige le drapeau explicite `remove_photo` (un champ vide n'efface jamais une photo) et ne touche qu'aux fichiers de l'utilisateur (`deleteOwned`).
- Texte enrichi du CV : les modèles ne ré-échappent plus une liste déjà assainie (`CvRichText`) — correction de « cvgreen », qui affichait `<ul>` en clair.

## Complément (v59) — langues livrées, emplacement des sections, fenêtres
- **Traductions livrées dans le code** (`resources/cv-i18n/`, lues par `CvI18nBundle`) : fichiers PHP appartenant au dépôt (non modifiables par un utilisateur) ; chaque valeur est nettoyée (balises retirées,
  300 caractères au plus) avant d'être servie, et le navigateur l'insère par `nodeValue` / `setAttribute` (texte brut, jamais en HTML). Le code de langue reste validé par liste blanche (`CvI18n::normalize`) :
  `../x` ou une langue inconnue donnent un dictionnaire vide. L'IA ne reçoit toujours que les textes fixes de l'application.
- **Textes composés** (`U.tr('… {0}', [valeur])`) : la valeur insérée (nom de section, nom de fichier, message du serveur) est placée par `String.replace` puis affichée en texte brut ; aucun HTML n'est construit.
- **Emplacement et options des sections** (`section_config` : `place`, `page_before`, `hide`, `keep`) : le navigateur n'est jamais de confiance ; `CvSections::sanitize` re-valide toutes les clés (liste blanche), les longueurs
  et les images de la signature (PNG redessiné, taille bornée). Une ancre d'emplacement inconnue ne produit pas d'erreur : la section va en fin de colonne.
- **Fenêtre « CV enregistré / publié »** : les adresses affichées ou copiées doivent être `http(s)` ou un chemin du site (`/…`) ; sinon elles sont ignorées. Aucun HTML n'est construit à partir d'elles.
- **Fenêtre « Signature »** : le tracé est un PNG calculé dans le navigateur ; une image importée est redessinée (canvas) avant envoi ; le serveur revérifie le type et la taille.

## Complément (27/12/2026, D-096)

- **Demandes simultanées** : verrou par compte et par action (`une.a.la.fois`), verrou unique pour les retraits, pris avant la lecture du solde.
- **Texte d'un utilisateur placé dans un script** : `json_encode` avec `JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT`. `addslashes` laissait passer une fermeture de balise.
- **Images** : contenu relu (`ImageSure`), code caché et images géantes refusés.
- **Adresse du visiteur** : l'en-tête du relais n'est cru que si le site a vérifié qu'il ne peut pas être falsifié (`Relais`).
- **Surveillance** : `Garde` prévient les administrateurs et bloque pour une heure une adresse très agressive.
