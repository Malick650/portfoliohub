<?php

/*
 | Aucun autre domaine ne peut lire nos API depuis un navigateur (le réglage d'usine de Laravel autorise tout le monde).
 | Le site n'en a pas besoin : ses pages et ses API ont le même domaine. Application mobile ou second domaine : CORS_ORIGINES
 | dans .env, adresses complètes séparées par des virgules (ex. https://app.exemple.com). D-067.
 */
return [
    'paths' => ['api/*'],
    'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE'],
    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env('CORS_ORIGINES', ''))))),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Content-Type', 'X-CSRF-TOKEN', 'X-Requested-With', 'Accept'],
    'exposed_headers' => [],
    'max_age' => 3600,
    'supports_credentials' => false,
];
