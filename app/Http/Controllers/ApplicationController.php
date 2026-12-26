<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * Application installable (PWA, 20/12/2026) : description lue par le navigateur pour installer le site comme une application
 * (icône sur l'écran d'accueil ou le bureau, ouverture en plein écran). Le nom suit le réglage de l'administration.
 * Fichiers liés : public/sw.js (programme d'arrière-plan), public/hors-ligne.html, public/img/app/*, public/js/ph-installer.js.
 */
class ApplicationController extends Controller
{
    public const COULEUR = '#1230d6';

    public function manifeste(): JsonResponse
    {
        $nom = function_exists('getAppName') ? (string) getAppName() : 'PortfolioHub';
        $nom = trim($nom) !== '' ? $nom : 'PortfolioHub';
        $court = mb_strlen($nom) <= 12 ? $nom : 'PortfolioHub';

        return response()->json([
            'id' => '/',
            'name' => $nom,
            'short_name' => $court,
            'description' => "Offres d'emploi, CV, portfolio et lettre de motivation : tout pour décrocher votre prochain poste.",
            'lang' => 'fr',
            'dir' => 'ltr',
            'start_url' => '/utilisateur/dashboard?source=application',
            'scope' => '/',
            'display' => 'standalone',
            // Permet au navigateur de dire au site que l'application est déjà installée.
            'related_applications' => [['platform' => 'webapp', 'url' => url('/manifest.webmanifest')]],
            'display_override' => ['standalone', 'minimal-ui'],
            // Un lien du site touché ailleurs s'ouvre dans l'application installée (retour de paiement compris).
            'handle_links' => 'preferred',
            'orientation' => 'any',
            'background_color' => '#ffffff',
            'theme_color' => self::COULEUR,
            'categories' => ['business', 'productivity'],
            'icons' => [
                ['src' => '/img/app/icone-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/img/app/icone-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/img/app/icone-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
            'shortcuts' => [
                ['name' => "Offres d'emploi", 'url' => '/utilisateur/offres-emploi', 'icons' => [['src' => '/img/app/icone-192.png', 'sizes' => '192x192']]],
                ['name' => 'Mes CV', 'url' => '/utilisateur/cv', 'icons' => [['src' => '/img/app/icone-192.png', 'sizes' => '192x192']]],
                ['name' => 'Mes lettres', 'url' => '/utilisateur/lettres', 'icons' => [['src' => '/img/app/icone-192.png', 'sizes' => '192x192']]],
                ['name' => 'Mes portfolios', 'url' => '/utilisateur/portfolios', 'icons' => [['src' => '/img/app/icone-192.png', 'sizes' => '192x192']]],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json; charset=utf-8', 'Cache-Control' => 'public, max-age=3600'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
