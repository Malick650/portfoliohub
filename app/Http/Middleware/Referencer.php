<?php

namespace App\Http\Middleware;

use App\Support\Seo\Referencement;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Référencement (D-097) : ancienne adresse du site envoyée vers le domaine principal (301), en-tête complet des pages publiques,
 * et « ne pas indexer » sur tout le reste.
 */
class Referencer
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($vers = self::versDomaine($request)) {
            return redirect()->away($vers, 301);
        }
        $reponse = $next($request);
        $chemin = trim($request->path(), '/');
        if (in_array($chemin, ['robots.txt', 'sitemap.xml', 'llms.txt'], true)) {
            return $reponse;
        }
        if ($reponse->getStatusCode() !== 200 || ! Referencement::visible($chemin) || str_contains((string) $reponse->headers->get('X-Robots-Tag'), 'noindex')) {
            if (! $reponse->isRedirection()) {
                $reponse->headers->set('X-Robots-Tag', (string) ($reponse->headers->get('X-Robots-Tag') ?: 'noindex'));
            }

            return $reponse;
        }
        if ($request->isMethod('GET') && stripos((string) $reponse->headers->get('Content-Type'), 'text/html') !== false && method_exists($reponse, 'setContent')) {
            try {
                $reponse->setContent(Referencement::entete((string) $reponse->getContent(), $chemin));
            } catch (\Throwable $e) {
                report($e);   // un défaut de référencement n'empêche jamais la page de s'afficher
            }
        }

        return $reponse;
    }

    /** Adresse correspondante sur le domaine principal, ou null. Les appels techniques (paiements, API, tâches) ne sont jamais déplacés. */
    private static function versDomaine(Request $request): ?string
    {
        $d = Referencement::domaine();
        $h = strtolower($request->getHost());
        if ($d === '' || $h === $d || config('portfoliohub.sans_redirection') || ! $request->isMethodSafe() || $request->expectsJson()
            || $h === 'localhost' || filter_var($h, FILTER_VALIDATE_IP) || $request->is('api/*', 'webhooks/*', 'interne/*', 'up')) {
            return null;
        }

        return 'https://' . $d . $request->getRequestUri();
    }
}
