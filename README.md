<div align="center">

# PortfolioHub

**Plateforme SaaS pour créer son portfolio, son CV et ses lettres de motivation — en quelques minutes, avec aperçu en direct et assistance IA.**

[![Tests](https://github.com/Malick650/portfoliohub/actions/workflows/tests.yml/badge.svg)](https://github.com/Malick650/portfoliohub/actions/workflows/tests.yml)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-11-003545?logo=mariadb&logoColor=white)
![React](https://img.shields.io/badge/React-18-61DAFB?logo=react&logoColor=black)
![Licence](https://img.shields.io/badge/licence-tous%20droits%20r%C3%A9serv%C3%A9s-lightgrey)

</div>

---

## Présentation

PortfolioHub permet à chacun de publier un **portfolio professionnel**, de rédiger un **CV** et des **lettres de motivation** soignés, puis de les partager par un lien public.
Le projet est en production : il a été **reconstruit sous Laravel 12** à partir d'une application PHP existante, en conservant
les mêmes adresses, la même base de données et les fichiers des utilisateurs (reprise automatique).

## Fonctionnalités

| Domaine | Ce que l'utilisateur peut faire |
|---|---|
| **Portfolios** | choisir parmi 12 modèles, ajouter projets, médias, vidéos, témoignages ; page publique mise à jour en direct ; formulaire de contact, statistiques de visites |
| **CV Studio** | éditeur avec **aperçu en direct** du vrai rendu, 9 modèles, polices, couleurs, espacements, mise en page, sections déplaçables, signature, photo recadrée, **24 langues** |
| **Assistance IA** | import d'un CV existant (fichier ou photo), suggestions de rédaction, traduction du contenu, génération de lettres de motivation |
| **Lettres de motivation** | modèles, création depuis un CV ou une offre d'emploi, aperçu en direct, impression |
| **Offres d'emploi** | import automatique de flux, suivi des candidatures |
| **Abonnements** | formules gratuite et payantes, paiement mobile money / carte via **Moneroo**, webhook signé |
| **Collaboration** | partage d'un CV, d'un portfolio ou d'une lettre avec des droits de lecture ou d'édition |
| **Administration** | utilisateurs, modèles, abonnements, moyens de paiement, retraits, diffusion d'e-mails, support, paramètres, permissions par rubrique |
| **Temps réel** | aucune page à recharger : tableaux de bord, notifications, liens publics et listes se mettent à jour seuls |

## Aperçu des modèles de CV

<p align="center">
  <img src="public/img/cv-templates/cvclassique.jpg" width="150" alt="Modèle de CV classique">
  <img src="public/img/cv-templates/cvmoderne.jpg" width="150" alt="Modèle de CV moderne">
  <img src="public/img/cv-templates/cvnavy.jpg" width="150" alt="Modèle de CV marine">
  <img src="public/img/cv-templates/cvteal.jpg" width="150" alt="Modèle de CV turquoise">
  <img src="public/img/cv-templates/cvtwocol.jpg" width="150" alt="Modèle de CV deux colonnes">
</p>

## Technologies

- **Back-end** : PHP 8.2+, Laravel 12, MariaDB / MySQL
- **Front-end** : JavaScript modulaire (CV Studio en ~20 modules), couche temps réel en React 18 (compilée avec esbuild), CSS sur mesure, police Inter auto-hébergée
- **Services** : Moneroo (paiements), OpenRouter (IA), OAuth Google et Facebook, SMTP
- **Hébergement** : alwaysdata (livraison sans commande : la base se met à jour et se répare seule au premier chargement)

## Architecture en bref

- **Migration progressive** : les pages de l'ancienne application tournent sous le contrôle de Laravel (session, sécurité, base) grâce à un moteur dédié,
  pendant que les nouvelles fonctionnalités sont écrites en contrôleurs et services Laravel classiques.
- **Base auto-réparée** : migrations idempotentes appliquées automatiquement, données essentielles recréées si elles manquent, sans jamais modifier les données existantes.
- **Rendu côté serveur** : l'aperçu du CV est le vrai rendu du modèle, recalculé à chaque frappe et fusionné en place dans la page.

Documentation complète : [`docs/README.md`](docs/README.md) — architecture, décisions techniques, état du projet, journal des évolutions.

## Sécurité

Protection CSRF sur toute écriture, en-têtes de sécurité stricts (CSP, HSTS…), limitation de débit sur chaque point d'entrée sensible,
mots de passe renforcés et codes à usage unique hachés, clés d'API chiffrées en base, contrôle du type réel des fichiers envoyés,
espace d'administration invisible et permissions par rubrique, contenu riche assaini côté serveur.
Détail des failles corrigées par rapport à l'ancienne version : [`docs/SECURITY.md`](docs/SECURITY.md).

## Qualité et tests

Chaque envoi sur GitHub déclenche une **vérification automatique** (GitHub Actions) qui exécute les tests sur un serveur Linux.

```bash
php tests/cv-studio/run.php            # tests PHP (sans base réelle, IA simulée)
node tests/cv-studio/js/<nom>.test.cjs # tests JavaScript (jsdom)
```

Les scénarios navigateur (Chrome réel) sont décrits dans [`tests/cv-studio/e2e/README.md`](tests/cv-studio/e2e/README.md).

## Installation pour le développement

Prérequis : PHP 8.2+ (extensions `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `curl`, `gd`, `zip`), Composer, MariaDB ou MySQL, Node.js (facultatif).

```bash
composer install
cp .env.example .env          # puis renseigner la base de données
php artisan key:generate
php artisan serve             # au premier chargement, les tables et données essentielles sont créées
```

Mise en production : [`docs/DEPLOIEMENT.md`](docs/DEPLOIEMENT.md).

## Licence

© 2026 — Tous droits réservés. Le code est publié pour consultation uniquement ; voir [`LICENSE`](LICENSE).
