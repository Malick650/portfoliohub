# Menu de l'espace utilisateur (barre latérale + barre du bas mobile)

Un seul menu pour toutes les pages de `/utilisateur/*`. Sur ordinateur : barre latérale grise de 256 px, toujours entièrement visible
(aucun défilement de 540 px de hauteur et plus). Sur écran ≤ 1024 px : **pas de hamburger**, une barre fixe en bas
(CV · Portfolio · Offres · Lettre · Plus) ; « Plus » ouvre une feuille avec toutes les autres entrées.

## Répartition verticale (plus de vide en bas)
Les entrées se **répartissent sur toute la hauteur** disponible : `.phs-nav` est une colonne flex, chaque groupe (`.phs-group`) et chaque entrée (`.phs-item`) grandit
(`flex: 1 0 var(--phs-item-h)`) jusqu'à un maximum (`--phs-item-max`, 44 px par défaut, 48 px dès 860 px de haut, 52 px dès 960 px). Sur écran bas, les marges et la hauteur
de ligne se resserrent par paliers (`@media (max-height: 760 / 700 / 620 / 540px)`) pour que tout reste visible sans défilement. Vérifié à 680 / 800 / 1000 / 1300 px de haut
(test PHP « Menu latéral »). Ne pas ajouter de hauteur fixe sur la colonne : on retrouverait le vide en bas.

## Fichiers

| Rôle | Fichier |
|---|---|
| **Définition du menu** (libellés, adresses, icônes, groupes, rang dans la barre du bas) | `config/ph_nav.php` |
| Calcul (élément actif, plan, initiales, avatar, badges) | `app/Support/Ui/UserNav.php` |
| Rendu HTML (inclus par chaque page) | `resources/views/user/partials/sidebar.php` |
| Style (préfixe `phs-`, aucune collision avec les pages) | `public/css/ph-sidebar.css` |
| Comportement (feuille « Plus », menu du profil, déconnexion, toasts) | `public/js/ph-sidebar.js` |
| Tests | `php tests/cv-studio/run.php Menu` |

## Utiliser le menu dans une page

```php
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/ph-sidebar.css?v=<?= (int) @filemtime(public_path('css/ph-sidebar.css')) ?>">
…
<?php include resource_path('views/user/partials/sidebar.php'); ?>
<div class="main"> … </div>
```

Le composant lit les variables déjà présentes dans la page (`$user_name`, `$user_email`, `$user_initials`, `$user_avatar_url`, `$user_plan_name`,
`$user_plan_id`, `$premium_plan_id`, `$nb_support_unread`…). Les noms alternatifs (`$fullName`, `$initials`, `$currentPlan`…) sont reconnus
par `UserNav::context()`.

Variables facultatives :

- `$ph_nav_active = 'cv';` force l'élément actif (sinon : déduit de l'adresse par plus long préfixe `match`).
- `$ph_nav_hide_mobile = true;` masque la barre du bas (éditeurs plein écran). Un `body.cv-editor-mode` la masque aussi.
- `$ph_nav_fab = true;` affiche sur téléphone le bouton flottant « + » (tableau de bord) qui ouvre la feuille de création : Créer un CV, Créer un portfolio, Voir les offres d'emploi, Créer une lettre de motivation. Les actions sont dans `config/ph_nav.php` › `create`.

## Barre du bas du téléphone (≤ 1024 px) — barre opaque et arche qui glisse

(Lot A, 12/12/2026) Barre **collée au bas de l'écran, pleine largeur, fond blanc opaque** (filet supérieur dans la teinte `#667eea`, coins hauts arrondis, zone de sécurité iPhone incluse) : le texte de la page ne se voit plus dessous ni autour. Hauteur réservée en bas de page : `--phs-bar-h: 72px`. Voile de la feuille « Plus » renforcé (`rgba(15,23,42,.62)` + léger flou). Auparavant : pilule de verre translucide à 10 px des bords. Une **bosse lumineuse**
(dégradé `#667eea → #764ba2`, inspirée de la maquette « Glassy Navigation Tabs ») coiffe l'onglet actif : la ligne du bas monte en **courbe en S**, passe par un sommet doux
au-dessus de l'icône, puis redescend en courbe et reprend sa route. Quand on change d'onglet, la bosse **glisse** jusqu'à lui, la ligne s'allongeant d'un côté et se
raccourcissant de l'autre.

**Dessin de la bosse** : un `<svg viewBox="0 0 140 60" preserveAspectRatio="none">` étiré sur `--phs-bump` (1,4) onglet de large, donc 0,2 onglet de débord de chaque côté.
Le tracé `M0 59C24 59 25 2 50 2H90C115 2 116 59 140 59` a une **tangente horizontale au pied et au sommet** (c'est ce qui donne les épaules bien rondes, sans angle) ;
`vector-effect="non-scaling-stroke"` garde un trait de 2 px malgré l'étirement. Pour la rendre plus ronde / plus pointue, ne modifier que ce tracé (deux fois : remplissage
puis trait, `sidebar.php`) — le test PHP « bosse arrondie » le vérifie.

**Principe : tout est piloté par deux variables CSS posées sur `<nav id="phsBar">`** — `--n` (nombre d'onglets, « Plus » compris) et `--i` (rang de l'onglet
sous l'arche, dès 0). Le serveur les écrit (`style="--n:5;--i:2"`), donc la page arrive déjà juste, sans JavaScript ni clignotement. Le CSS en déduit :
`.phs-arch { transform: translateX(calc(var(--i) * 100% / var(--phs-bump))) }` (la colonne de la bosse fait `--cell × --phs-bump` ; `--cell` = largeur d'un onglet) et la longueur
des deux tronçons `.phs-line--l / --r` (dans `.phs-lines`, qui porte la lueur : un masque couperait l'ombre portée si elle était sur chaque pièce).
Un seul `transition` (durée `--phs-slide`, courbe `--phs-slide-ease`, léger rebond) pour les trois pièces : elles restent raccordées à chaque image.

| Élément | Rôle |
|---|---|
| `data-n`, `data-active` sur le `<nav>` | nombre d'onglets · rang de l'onglet de la page (-1 = aucun : classe `is-none`, pas d'arche, ligne continue) |
| `data-i` sur chaque onglet | son rang ; l'onglet « Plus » est toujours le dernier |
| `is-active` / `aria-current="page"` | l'onglet de la **page** (sens, lecteurs d'écran) — posé par le serveur |
| `is-on` | l'onglet **sous l'arche** (apparence) — peut différer de `is-active` le temps d'un glissement ou quand la feuille « Plus » est ouverte |
| `is-pending` | barre masquée tant que le petit script de `sidebar.php` n'a pas posé la position de départ (le CSS la révèle seul après 0,5 s si JavaScript est coupé) |
| `is-boot` | coupe les transitions le temps de poser la position de départ |

**Continuité d'une page à l'autre** (le menu change de vraie page, pas de routeur) : en quittant la page, `ph-sidebar.js` note où se trouvait l'arche
(`sessionStorage['phs.bar.i']`, événement `pagehide`). La page suivante, avant son premier affichage, y repose l'arche (petit script autonome juste après le
`<nav>` dans `sidebar.php`), puis la fait glisser jusqu'à son propre onglet. Valeur absente, illisible ou hors limites : ignorée, l'arche est déjà en place.

**Au toucher** (`ph-sidebar.js`, `showTab(i)`) : l'arche part immédiatement ; la navigation est retardée de 150 ms (`BAR_NAV_DELAY`) pour que le glissement se voie avant
le changement de page. Pas de retard (ni de détournement) avec Ctrl / Cmd / Maj / Alt, clic du milieu, `target="_blank"`, `download`, ni en « mouvement réduit »
(`prefers-reduced-motion`). Si la page est restée (ex. « quitter sans enregistrer ? » refusé), l'arche revient à sa place au bout de 8 s.
**Feuille « Plus »** : à l'ouverture l'arche file vers « Plus », à la fermeture elle revient à l'onglet de la page ; un lien de la feuille quitte la page *depuis* « Plus ».
**Retour arrière** (cache du navigateur, `pageshow` + `persisted`) : l'arche est remise sur l'onglet de la page.

Hauteurs : `--phs-bar-h` (86 px, 64 px en paysage) = hauteur réservée en bas de page (pilule + marge + respiration) ; elle sert au `padding-bottom` du `<body>`, aux
notifications (`#toast`, `.phs-toast`), au bouton « + » et à la page Support. Clavier ouvert (`html.phs-typing`), la pilule sort entièrement de l'écran.
**Changer le nombre d'onglets** : modifier les rangs `bar` dans `config/ph_nav.php` — rien à toucher dans le CSS ni le JS (`--n` suit).
**Retoucher le look** : le dessin de la bosse est le tracé SVG (voir plus haut), sa largeur `--phs-bump`, la marge des côtés `--phs-pad`, la hauteur de la pilule `--phs-pill-h`, la vitesse `--phs-slide`.
Test : `tests/cv-studio/e2e/browser/tabbar.cjs` (banc : `render_sidebar.php`, route `/utilisateur/…` de `server.cjs`) + groupe PHP « Barre du bas du téléphone ».

## « Mes outils » et « Aide » (ordinateur, 19/12/2026, D-047)

- Une entrée marquée `'outils' => true` dans `config/ph_nav.php` quitte la barre latérale sur ordinateur et apparaît dans le menu « Mes outils » de la barre du haut (avec sa `desc`) ; sur téléphone, rien ne change (barre du bas et feuille « Plus »).
- Le menu « Aide » vient de la clé `aide` (liens internes, ou externes en https seulement ; `href` vide = entrée masquée, ex. `PH_WHATSAPP_CHAINE` non réglée).
- Les deux menus sont rendus dans un `<template id="phtModele">` par `sidebar.php`, puis posés au début de `.topbar-right` de la page ; affichés au-delà de 1024 px seulement.

## Ajouter une entrée

1. Ajouter une ligne dans `items` de `config/ph_nav.php` (`label`, `href`, `icon`, `group`, `match`, éventuellement `bar` et `badge`).
2. Si l'icône n'existe pas : ajouter son dessin (contenu du `<svg>`, trait 1,75) dans `icons`.
3. C'est tout : bureau et mobile sont mis à jour. `bar` = rang (1-4) dans la barre du bas ; absent = feuille « Plus ».

## Comportements à connaître

- **Badge Support** : `#supportBadgeSidebar` (bureau) est mis à jour par les pages (`/api/utilisateur/notifications/count`) ;
  `ph-sidebar.js` en recopie la valeur dans la barre du bas et la feuille (`.js-phs-support`).
- **Nom/e-mail/avatar** modifiés dans Paramètres : appeler `window.phsSetUser({name, email, initials, avatar})`.
- **Clavier mobile ouvert** : la classe `phs-typing` sur `<html>` fait glisser la barre du bas hors de l'écran.
- **Déconnexion** : entrée du menu du profil + boîte de confirmation (`#phsLogout`, POST `/logout` avec CSRF).
- **Toasts de page** (`#toast`, `.toast`) : relevés au-dessus de la barre du bas sur téléphone.
- **Hauteurs** : 4 paliers dans `ph-sidebar.css` (≥ 860 / ≤ 760 / ≤ 700 / ≤ 620 / ≤ 540 px) réduisent l'espacement puis masquent le bloc plan
  et les titres de section, afin que les 11 entrées restent visibles sans défilement.
- « Lettre de motivation » : **active** — l'entrée du menu (`href => '/utilisateur/lettres'`) et l'action « + » du téléphone (`'/utilisateur/lettres?nouvelle=1'`, ouvre la fenêtre « Nouvelle lettre ») ne sont plus en `soon` ; voir docs/LETTRES.md. Règle gardée par le test PHP « Lettres de motivation » : le menu n'est actif que si la vue de l'éditeur existe.
