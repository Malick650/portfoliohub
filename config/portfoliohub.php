<?php

/*
 |--------------------------------------------------------------------------
 | Configuration propre à PortfolioHub
 |--------------------------------------------------------------------------
 | Aucun secret n'est écrit ici : tout vient du fichier .env (jamais versionné).
 */
return [
    // Secours (D-097) : PH_SANS_REDIRECTION=true dans .env arrête la redirection vers le domaine principal.
    'sans_redirection' => (bool) env('PH_SANS_REDIRECTION', false),
    'name' => env('PH_NAME', 'PortfolioHub'),
    'tagline' => env('PH_TAGLINE', 'Votre portfolio professionnel en quelques minutes'),

    // Ancien APP_SECRET du site PHP : sert UNIQUEMENT à relire les valeurs « enc:v1: »
    // déjà présentes en base (clés Moneroo, etc.). Les nouvelles valeurs utilisent la clé Laravel.
    'legacy_app_secret' => env('LEGACY_APP_SECRET') ?: \App\Support\LegacyBridge::get('APP_SECRET'),

    // Compte administrateur créé automatiquement si AUCUN admin n'existe (base vide / recréée).
    'admin' => [
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
        'fullname' => env('ADMIN_FULLNAME', 'Administrateur'),
        'inactivite' => (int) env('ADMIN_IDLE_SECONDS', 7200),   // déconnexion automatique d'un administrateur inactif (secondes)
    ],

    // Clés API de paiement injectées (chiffrées) dans moyens_paiements si la table est vide.
    'moneroo' => [
        'base_url' => env('MONEROO_BASE_URL', 'https://api.moneroo.io/v1'),
        'mode' => env('MONEROO_MODE', 'Live'),
        'live_key' => env('MONEROO_LIVE_KEY'),
        'sandbox_key' => env('MONEROO_SANDBOX_KEY'),
        'webhook_secret' => env('MONEROO_WEBHOOK_SECRET'),
    ],

    'oauth' => [
        'google' => [
            'client_id' => env('GOOGLE_CLIENT_ID'),
            'client_secret' => env('GOOGLE_CLIENT_SECRET') ?: \App\Support\LegacyBridge::get('GOOGLE_CLIENT_SECRET'),
        ],
        'facebook' => [
            'client_id' => env('FACEBOOK_APP_ID'),
            'client_secret' => env('FACEBOOK_APP_SECRET') ?: \App\Support\LegacyBridge::get('FACEBOOK_APP_SECRET'),
            // Version de la Graph API (v19.0 a cessé de fonctionner le 21/05/2026 ; v25.0 est maintenue jusqu'au 29/07/2028).
            'version' => env('FACEBOOK_GRAPH_VERSION', 'v25.0'),
        ],
    ],

    // Case « Je ne suis pas un robot » de Cloudflare (D-100) : inactive tant que les deux clés ne sont pas remplies.
    'turnstile' => ['site_key' => env('TURNSTILE_SITE_KEY'), 'secret_key' => env('TURNSTILE_SECRET_KEY')],

    // Sceaux des paiements et des formules (D-075) : toujours actifs, seuls les tests les coupent.
    'integrite' => true,

    // Seuls autres sites où le navigateur peut être envoyé par une redirection (D-072) ; le paiement s'ouvre à part, chez moneroo.io.
    'redirections' => ['accounts.google.com', 'www.facebook.com'],

    'openrouter' => [
        'key' => env('OPENROUTER_API_KEY') ?: \App\Support\LegacyBridge::get('OPENROUTER_API_KEY'),
        'url' => 'https://openrouter.ai/api/v1/chat/completions',
        'model' => env('OPENROUTER_MODEL', 'openrouter/free'),
    ],

    // Géolocalisation des visiteurs (service tiers ip-api.com, en HTTP) : désactivée par défaut (vie privée).
    'geoip' => (bool) env('PH_GEOIP', false),

    // Vérification automatique du schéma à l'exécution (voir App\Services\DatabaseHealer).
    'auto_heal' => (bool) env('PH_AUTO_HEAL', true),
    'heal_check_ttl' => (int) env('PH_HEAL_CHECK_TTL', 60),
];
