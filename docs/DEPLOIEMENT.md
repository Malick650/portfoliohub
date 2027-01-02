# Déploiement sur alwaysdata

> Mode d'emploi de la mise en ligne. Version courte pour le propriétaire : `LISEZMOI.txt` (à la racine).
> Règles liées : `DECISIONS.md` D-002 (livraison sans commande), D-006 (auto-réparation), D-031 (écritures en production), D-033 (GitHub et versions).

## 1. Ce qu'on dépose sur le serveur

Le serveur reçoit **le projet complet, avec `vendor/`** (aucune commande `composer` ni `npm` n'est lancée sur l'hébergement, D-002).

⚠️ Le dépôt GitHub, lui, **ne contient pas** `vendor/`, `.env`, ni les fichiers des utilisateurs (`uploads/`, avatars et photos de `public/uploads/`).
Il ne faut donc **pas** déployer une simple copie du dépôt : on dépose la copie de travail locale (qui contient `vendor/`), en excluant `.env` si celui du serveur est déjà en place,
et **sans jamais remplacer** `public/uploads/` du serveur (il contient les fichiers des utilisateurs, D-008).

Chaque mise en production correspond à une **étiquette de version** sur GitHub (`v1.0.0`, `v1.1.0`…) : en cas de problème, on redéploie l'étiquette précédente.

## 2. Première installation (reprise de l'ancien site)

1. Déposer le dossier sur l'hébergement, de préférence **à côté** de l'ancien site (ex. `~/portfoliohub-laravel` à côté de `~/www`).
2. Administration alwaysdata › Web › Sites : « Racine » = sous-dossier `public` du projet, PHP 8.2 ou plus
   (à défaut, le `.htaccess` de la racine redirige vers `public/`).
3. Ouvrir le site. Au premier chargement, il fait seul :
   - connexion à la base existante (identifiants du `.env`, à défaut de l'ancien `config/secrets.local.php` du même hébergement) ;
   - application des migrations en attente, sans toucher aux données ;
   - copie des fichiers des utilisateurs de l'ancien dossier `uploads/` vers `public/uploads/` (jamais d'écrasement, par petites passes) ;
   - relecture des clés Moneroo chiffrées en base grâce à l'ancien `APP_SECRET` ;
   - base vide ou supprimée : recréation des tables, plans, modèles, clés de paiement et de l'administrateur (`ADMIN_EMAIL` / `ADMIN_PASSWORD`).
4. Page « Configuration à finaliser » : compléter les lignes « À REMPLIR » du `.env` (souvent `DB_USERNAME`, `DB_PASSWORD`), recharger.
5. Clés (Moneroo, Google, Facebook, SMTP, IA) — contrôle sans jamais afficher une clé entière :
   - `php artisan ph:keys` : état de chaque clé (lecture seule) ;
   - `php artisan ph:keys --migrate` : clés de paiement de l'ancien format vers le format Laravel (exige `LEGACY_APP_SECRET`) ;
   - `php artisan ph:keys --apply [--force]` : écrit `MONEROO_LIVE_KEY` / `MONEROO_SANDBOX_KEY` du `.env` dans la base.
6. Tâche planifiée chaque minute (alwaysdata › Tâches planifiées) : `php /chemin/complet/portfoliohub-laravel/artisan schedule:run`.
7. Recommandé : webhook Moneroo vers `https://VOTRE-DOMAINE/webhooks/moneroo`, secret dans `MONEROO_WEBHOOK_SECRET`.

Valeurs reprises de l'ancien site : serveur et nom de la base, identifiants Google et Facebook, serveur / identifiant / adresse d'envoi SMTP, modèle OpenRouter.
Les secrets (mot de passe de la base, `APP_SECRET`, secrets Google / Facebook, mot de passe SMTP, clé OpenRouter) ne sont jamais dans les archives :
ils viennent de `config/secrets.local.php` de l'ancien site ou du `.env`. Les adresses de retour Google / Facebook sont identiques à l'ancien site.

## 2 bis. Site local de test (avant toute mise en ligne, D-037)

| Étape | Commande |
|---|---|
| Lancer le site local (démarre aussi la base MariaDB locale de WAMP sur 127.0.0.1:3307) | `.\tools\dev\site-local.ps1` → http://127.0.0.1:8000 |
| Rafraîchir la base locale depuis un export de la production (phpMyAdmin / alwaysdata) | `.\tools\dev\site-local-import.ps1 -Fichier "C:\…\export.sql"` |
| Recréer les comptes de test et neutraliser les clés de paiement | `php tools/dev/site-local-comptes.php` (lancé aussi par l'import) |

Comptes de test : `docs/prive/COMPTES_TEST.md` (local, non publié). E-mails : `storage/logs/` (aucun n'est envoyé). Arrêt : Ctrl+C dans l'onglet du site.
L'import rejoue les migrations en attente au premier chargement : si le site local démarre sans erreur, le déploiement de la même version se passera de la même façon.

## 3. Mise à jour (après des corrections)

1. Vérifier sur GitHub que la vérification automatique est verte pour la version à déployer.
2. Vérifier les migrations en attente (lecture seule) : `php artisan migrate:status` avec `PH_AUTO_HEAL=false` (D-031).
3. Déposer les fichiers modifiés (ou le projet complet, sans `.env` ni `public/uploads/`).
4. Au premier chargement, l'auto-réparation applique les migrations en attente (D-006).
5. Étiqueter la version déployée sur GitHub et la noter dans `JOURNAL.md`.

## 4. Nom de domaine (D-097)

1. Chez alwaysdata : ajouter le domaine au site (Web › Sites › adresses), puis activer le certificat HTTPS.
2. Chez le vendeur du domaine : diriger les DNS vers alwaysdata, avec les valeurs affichées par alwaysdata.
3. Ouvrir le site avec le nouveau domaine, Administration › Paramètres, et le définir comme domaine principal. L'ancienne adresse renvoie alors vers la nouvelle.
4. Google et Facebook : ajouter les adresses de retour `https://<domaine>/auth/google/callback` et `https://<domaine>/auth/facebook/callback`.
5. Google Search Console et Bing Webmaster : coller le code de vérification dans Paramètres, puis déclarer `/sitemap.xml`.

## 4 bis. Case « Je ne suis pas un robot » (D-100)

1. Compte Cloudflare gratuit › Turnstile › ajouter un widget, mode « Géré », avec les domaines du site (nouveau et ancien).
2. Dans le `.env` du serveur : `TURNSTILE_SITE_KEY` (clé du site) et `TURNSTILE_SECRET_KEY` (clé secrète).
3. Ouvrir `/login` : la case s'affiche. Pour la retirer, vider une des deux clés. Si Cloudflare ne peut pas servir, la case du site la remplace toute seule (D-110).

## 5. E-mails

Créer l'adresse d'envoi sur le nouveau domaine, publier SPF, DKIM et DMARC, puis Administration › Paramètres › « Envoyer un essai et vérifier ».

## Installer une version depuis GitHub

Dans le terminal du serveur, une seule ligne (commits sur 40 caractères) :

`curl -fsS https://raw.githubusercontent.com/Malick650/portfoliohub/<voulu>/tools/dev/installer.php | php -- <installé> <voulu> 1370`

Dernière ligne attendue : `INSTALLE 1370`. Les anciens fichiers sont dans `~/avant-1370`. « RATE » : rien n'a été installé, la raison est affichée (sauf « écriture impossible » : reprendre les fichiers de la sauvegarde).
