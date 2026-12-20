<?php

/*
 |--------------------------------------------------------------------------
 | MENU DE L'ESPACE UTILISATEUR — source unique pour le bureau ET le mobile
 |--------------------------------------------------------------------------
 | Ce fichier décrit TOUT le menu : libellés, adresses, icônes, regroupements, et lesquels
 | des éléments vont dans la barre du bas sur téléphone. Aucune page n'a plus sa propre copie du menu.
 |
 | Rendu : resources/views/user/partials/sidebar.php     (inclus par chaque page de l'espace utilisateur)
 | Calcul : app/Support/Ui/UserNav.php                    (élément actif, valeurs par défaut, badges)
 | Style  : public/css/ph-sidebar.css · Comportement : public/js/ph-sidebar.js
 | Guide  : docs/SIDEBAR.md
 |
 | Ajouter une entrée de menu = ajouter UNE ligne dans « items » (+ une icône dans « icons » si besoin). Rien d'autre.
 |
 | Clés d'un élément :
 |   label    texte affiché (français ; pour traduire le menu plus tard, il suffira de passer par __() ici)
 |   href     adresse relative à BASE_PATH (null + 'soon' => bouton « bientôt disponible »)
 |   icon     nom d'une icône de « icons »
 |   group    clé d'un groupe de « groups » (sections du menu bureau)
 |   match    débuts de chemins qui rendent l'élément « actif » (ex. /utilisateur/cv/12/edit => cv)
 |   bar      rang (1, 2, 3…) dans la barre du bas sur téléphone ; absent => dans la feuille « Plus »
 |   barLabel libellé court de la barre du bas (les libellés du bureau sont trop longs pour 5 colonnes)
 |   badge    'support' (compteur de messages non lus, mis à jour en direct) | texte fixe | null
 |   soon     true => fonctionnalité annoncée mais pas encore livrée
 |   outils   true => sur ordinateur, rangé dans le menu « Mes outils » de la barre du haut au lieu de la barre latérale (19/12/2026)
 |   desc     courte description affichée dans « Mes outils »
 */
return [

    'groups' => [
        'workspace' => 'Espace de travail',
        'overview' => "Vue d'ensemble",
        'account' => 'Compte',
    ],

    'items' => [
        'portfolios' => [
            'label' => 'Créer un portfolio', 'barLabel' => 'Portfolio', 'desc' => 'Votre site professionnel en ligne', 'href' => '/utilisateur/portfolios', 'icon' => 'monitor',
            'group' => 'workspace', 'bar' => 2, 'match' => ['/utilisateur/portfolios', '/utilisateur/payer/'],
        ],
        'cv' => [
            'label' => 'Créer un CV', 'barLabel' => 'CV', 'desc' => 'Créer, importer ou modifier vos CV', 'href' => '/utilisateur/cv', 'icon' => 'file-text',
            'group' => 'workspace', 'bar' => 1, 'match' => ['/utilisateur/cv', '/utilisateur/payer_cv/'],
        ],
        'offres' => [
            'label' => "Offres d'emploi", 'desc' => 'Offres trouvées pour vous, alertes', 'barLabel' => 'Offres', 'href' => '/utilisateur/offres-emploi', 'icon' => 'briefcase',
            'group' => 'workspace', 'bar' => 3, 'match' => ['/utilisateur/offres-emploi'],
        ],
        'lettre' => [
            // Liste « Mes lettres » (/utilisateur/lettres) et éditeur (/utilisateur/lettres/{id}/edit) : voir docs/LETTRES.md.
            'label' => 'Lettre de motivation', 'desc' => 'Lettres générées et personnalisées', 'barLabel' => 'Lettre', 'href' => '/utilisateur/lettres', 'icon' => 'mail',
            'group' => 'workspace', 'bar' => 4, 'match' => ['/utilisateur/lettres'],
        ],

        // Retour à la page d'accueil du site (13/12/2026) : bureau = en tête de « Vue d'ensemble » ; téléphone = feuille « Plus ».
        'accueil' => [
            'label' => 'Accueil', 'outils' => true, 'desc' => 'Page d’accueil du site', 'href' => '/', 'icon' => 'home',
            'group' => 'overview', 'match' => [],
        ],
        'dashboard' => [
            'label' => 'Tableau de bord', 'outils' => true, 'desc' => 'Vue d’ensemble de votre activité', 'href' => '/utilisateur/dashboard', 'icon' => 'layout-grid',
            'group' => 'overview', 'match' => ['/utilisateur/dashboard'],
        ],
        'social' => [
            'label' => 'Réseau social', 'outils' => true, 'desc' => 'Portfolios de la communauté', 'href' => '/utilisateur/social', 'icon' => 'users',
            'group' => 'overview', 'badge' => 'Social', 'match' => ['/utilisateur/social'],
        ],
        'stats' => [
            'label' => 'Statistiques', 'outils' => true, 'desc' => 'Visites et téléchargements', 'href' => '/utilisateur/stats', 'icon' => 'bar-chart',
            'group' => 'overview', 'match' => ['/utilisateur/stats'],
        ],

        'abonnement' => [
            'label' => 'Abonnement actuel', 'outils' => true, 'desc' => 'Votre plan et ses limites', 'href' => '/utilisateur/abonnement', 'icon' => 'shield',
            'group' => 'account', 'match' => ['/utilisateur/abonnement', '/utilisateur/paiement'],
        ],
        'transactions' => [
            'label' => 'Historique de paiement', 'outils' => true, 'desc' => 'Vos paiements et reçus', 'href' => '/utilisateur/transactions', 'icon' => 'credit-card',
            'group' => 'account', 'match' => ['/utilisateur/transactions'],
        ],
        'support' => [
            'label' => 'Support', 'outils' => true, 'desc' => 'Écrire à l’équipe', 'href' => '/utilisateur/support', 'icon' => 'life-buoy',
            'group' => 'account', 'badge' => 'support', 'match' => ['/utilisateur/support'],
        ],
        'parametres' => [
            'label' => 'Paramètres', 'href' => '/utilisateur/parametres', 'icon' => 'settings',
            'group' => 'account', 'match' => ['/utilisateur/parametres'],
        ],
    ],

    /*
     | Menu « Aide » de la barre du haut (ordinateur). 'href' vide => entrée masquée (ex. chaîne WhatsApp non réglée).
     */
    'aide' => [
        ['label' => 'Aide et questions fréquentes', 'desc' => 'Réponses et contact de l’équipe', 'href' => '/utilisateur/support', 'icon' => 'life-buoy'],
        ['label' => 'Rejoindre la chaîne WhatsApp', 'desc' => 'Offres, conseils et nouveautés', 'href' => (string) env('PH_WHATSAPP_CHAINE', ''), 'icon' => 'whatsapp', 'externe' => true],
    ],

    /*
     | Bouton flottant « + » du téléphone (affiché seulement par les pages qui posent $ph_nav_fab = true, ex. le tableau de bord) :
     | il ouvre une feuille avec ces actions de création, dans cet ordre. Même clés que « items » ; 'href' null + 'soon' => « bientôt ».
     */
    'create' => [
        ['label' => 'Créer un CV', 'href' => '/utilisateur/cv?nouveau=1', 'icon' => 'file-text'],
        ['label' => 'Créer un portfolio', 'href' => '/utilisateur/portfolios', 'icon' => 'monitor'],
        ['label' => "Voir les offres d'emploi", 'href' => '/utilisateur/offres-emploi', 'icon' => 'briefcase'],
        ['label' => 'Créer une lettre de motivation', 'href' => '/utilisateur/lettres?nouvelle=1', 'icon' => 'mail'],   // ouvre la liste avec la fenêtre « Nouvelle lettre »
    ],

    /*
     | Icônes : contenu intérieur d'un <svg viewBox="0 0 24 24"> (style « trait » 1,75 px, arrondi, comme la référence).
     | Elles sont écrites ici une seule fois ; le gabarit les insère telles quelles (contenu de confiance, jamais saisi par un utilisateur).
     */
    'icons' => [
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'home' => '<path d="M3 10.5L12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 001 1h4v-6h4v6h4a1 1 0 001-1V9.5"/>',
        'monitor' => '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>',
        'file-text' => '<path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/>',
        'briefcase' => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/>',
        'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 7l-10 6L2 7"/>',
        'layout-grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
        'users' => '<path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>',
        'bar-chart' => '<path d="M3 3v18h18"/><path d="M8 17v-5M13 17V8M18 17v-9"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/>',
        'credit-card' => '<rect x="1" y="4" width="22" height="16" rx="2"/><path d="M1 10h22"/>',
        'life-buoy' => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="4"/><path d="M4.93 4.93l4.24 4.24M14.83 14.83l4.24 4.24M14.83 9.17l4.24-4.24M4.93 19.07l4.24-4.24"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/>',
        'sparkles' => '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/><path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9z"/>',
        'grid-dots' => '<circle cx="5" cy="12" r="1.4"/><circle cx="12" cy="12" r="1.4"/><circle cx="19" cy="12" r="1.4"/>',
        'chevrons' => '<path d="M7 15l5 5 5-5M7 9l5-5 5 5"/>',
        'chevron-right' => '<path d="M9 18l6-6-6-6"/>',
        'install' => '<rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M12 7v7M9 11l3 3 3-3M10 18h4"/>',
        'log-out' => '<path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/>',
        'x' => '<path d="M18 6L6 18M6 6l12 12"/>',
        'help' => '<circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 015.8 1c0 2-3 3-3 3M12 17h.01"/>',
        'chevron-down' => '<path d="M6 9l6 6 6-6"/>',
        'whatsapp' => '<path d="M21 11.5a8.4 8.4 0 01-12.4 7.4L3 21l2.1-5.4A8.4 8.4 0 1121 11.5z"/>',
    ],
];
