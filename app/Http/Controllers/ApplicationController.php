<?php

namespace App\Http\Controllers;

use App\Services\Marque;
use Illuminate\Http\JsonResponse;

/**
 * Application installable (PWA, 20/12/2026) : description lue par le navigateur pour installer le site comme une application
 * (icône sur l'écran d'accueil ou le bureau, ouverture en plein écran). Le nom suit le réglage de l'administration.
 * Fichiers liés : public/sw.js (programme d'arrière-plan), public/hors-ligne.html, App\Services\Marque, public/js/ph-installer.js.
 */
class ApplicationController extends Controller
{
    public const COULEUR = '#1230d6';

    /** Icônes et image de partage au logo et au nom de l'administration (D-105). */
    public function marque(string $fichier)
    {
        $f = Marque::fichier($fichier);
        abort_if($f === null, 404);

        return response()->file($f, ['Content-Type' => str_ends_with($fichier, '.jpg') ? 'image/jpeg' : 'image/png', 'Cache-Control' => 'public, max-age=86400', 'X-Content-Type-Options' => 'nosniff']);
    }

    /** /favicon.ico : demandé directement par les navigateurs et par Google. Le logo, rangé dans un vrai fichier .ico. */
    public function favicon()
    {
        $png = (string) file_get_contents((string) Marque::fichier('icone-192.png'));
        $ico = pack('v3', 0, 1, 1) . pack('C4v2V2', 192, 192, 0, 0, 1, 32, strlen($png), 22) . $png;

        return response($ico, 200, ['Content-Type' => 'image/x-icon', 'Cache-Control' => 'public, max-age=86400', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function manifeste(): JsonResponse
    {
        $nom = function_exists('getAppName') ? (string) getAppName() : (string) config('app.name', 'JobEspace');
        $nom = trim($nom) !== '' ? $nom : (string) config('app.name', 'JobEspace');
        $court = mb_strlen($nom) <= 12 ? $nom : rtrim(mb_substr($nom, 0, 12));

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
                ['src' => Marque::url('icone-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => Marque::url('icone-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => Marque::url('adaptable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
            'shortcuts' => [
                ['name' => "Offres d'emploi", 'url' => '/utilisateur/offres-emploi', 'icons' => [['src' => Marque::url('icone-192.png'), 'sizes' => '192x192']]],
                ['name' => 'Mes CV', 'url' => '/utilisateur/cv', 'icons' => [['src' => Marque::url('icone-192.png'), 'sizes' => '192x192']]],
                ['name' => 'Mes lettres', 'url' => '/utilisateur/lettres', 'icons' => [['src' => Marque::url('icone-192.png'), 'sizes' => '192x192']]],
                ['name' => 'Mes portfolios', 'url' => '/utilisateur/portfolios', 'icons' => [['src' => Marque::url('icone-192.png'), 'sizes' => '192x192']]],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json; charset=utf-8', 'Cache-Control' => 'public, max-age=3600'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
