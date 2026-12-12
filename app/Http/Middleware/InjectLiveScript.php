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
        $response->setContent(substr($body, 0, $pos) . $snippet . substr($body, $pos));

        return $response;
    }
}
