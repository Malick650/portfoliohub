<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Comme l'ancien site : injecte le moteur « PH_LIVE » (mise à jour des zones sans rechargement de page,
 * synchronisation entre onglets, portfolio/CV ouverts à jour) dans les pages HTML, et empêche leur mise en cache.
 */
class InjectLiveScript
{
    private static ?string $script = null;

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethod('GET') || $response->getStatusCode() >= 500) {
            return $response;
        }
        $type = (string) $response->headers->get('Content-Type');
        if (stripos($type, 'text/html') === false || ! method_exists($response, 'getContent')) {
            return $response;
        }

        // Pages toujours à jour : jamais servies depuis le cache du navigateur (retour arrière après enregistrement).
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');

        if (preg_match('#^/?(api|uploads|webhooks)/#', ltrim($request->path(), '/') . '/')) {
            return $response;
        }
        $body = (string) $response->getContent();
        $pos = strripos($body, '</body>');
        if (strlen($body) < 200 || $pos === false) {
            return $response;
        }

        self::$script ??= (string) file_get_contents(app_path('Support/Legacy/ph_live.js'));
        $snippet = '<script>window.__PH_AUTH=' . ($request->user() ? '1' : '0') . ';</script><script>' . self::$script . '</script>';

        // Couche React « temps réel » : pages de l'espace utilisateur (hors aperçus / impression).
        $p = ltrim($request->path(), '/');
        if ($request->user() && preg_match('#^utilisateur/#', $p) && ! preg_match('#^utilisateur/(cv/(\d+/(preview|print)|preview-template)|lettres/\d+/(preview|print))#', $p)) {
            $f = public_path('js/ph-react.js');
            if (is_file($f)) {
                $snippet .= '<script src="/js/ph-react.js?v=' . filemtime($f) . '" defer></script>';
            }
        }
        // Application installable (PWA) : description, icônes, bouton « Installer l'application ». Pas sur les pages publiques des
        // utilisateurs (portfolio, CV), ni sur les aperçus, impressions, vignettes et démonstrations (cadres).
        $tete = '';
        if (self::installable($p)) {
            $f = public_path('js/ph-installer.js');
            if (is_file($f)) {
                $snippet .= (self::editeur($p) ? '<script>document.body.setAttribute("data-ph-sans-installer","")</script>' : '')
                    . '<script src="/js/ph-installer.js?v=' . filemtime($f) . '" defer></script>';
            }
            if (stripos($body, 'rel="manifest"') === false) {
                $tete = '<link rel="manifest" href="/manifest.webmanifest"><meta name="theme-color" content="' . \App\Http\Controllers\ApplicationController::COULEUR . '">'
                    . (stripos($body, 'rel="icon"') === false ? '<link rel="icon" href="/img/app/favicon-32.png" type="image/png" sizes="32x32">' : '')
                    . '<link rel="apple-touch-icon" href="/img/app/apple-touch-icon.png"><meta name="mobile-web-app-capable" content="yes">'
                    . '<meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="PortfolioHub">';
            }
        }
        $body = substr($body, 0, $pos) . $snippet . substr($body, $pos);
        $h = $tete !== '' ? stripos($body, '</head>') : false;
        if ($h !== false) {
            $body = substr($body, 0, $h) . $tete . substr($body, $h);
        }
        $response->setContent($body);

        return $response;
    }

    /** Pages qui proposent l'application : le site et l'espace utilisateur ; jamais les pages publiques des utilisateurs ni les aperçus. */
    public static function installable(string $p): bool
    {
        $p = ltrim($p, '/');

        return ! preg_match('#^(portfolio|portfolio-preview|cv|template|modeles|accueil/demo|recruteur)(/|$)#', $p)
            && ! preg_match('#^utilisateur/(cv/(\d+/(preview|print)|preview-template)|lettres/(\d+/(preview|print)|modele/)|portfolios/\d+/preview)#', $p)
            && ! preg_match('#(^|/)(preview|print|apercu)(/|$)#', $p);
    }

    /** Éditeurs plein écran : application proposée par le lien du menu seulement (pas de pastille par-dessus les boutons du bas). */
    public static function editeur(string $p): bool
    {
        return preg_match('#^utilisateur/(cv|lettres|portfolios)/\d+/edit$#', ltrim($p, '/')) === 1;
    }
}
