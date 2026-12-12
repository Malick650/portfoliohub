<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** En production : toute requête http:// est redirigée vers https:// (cookies de session « Secure », HSTS). */
class ForceHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        $secure = $request->isSecure() || strtolower((string) $request->headers->get('X-Forwarded-Proto')) === 'https'
            || strtolower((string) $request->headers->get('X-Forwarded-Ssl')) === 'on';

        if (app()->environment('production') && ! $secure && ! in_array($request->getHost(), ['localhost', '127.0.0.1'], true)) {
            // 301 transformerait un POST (connexion, inscription, déconnexion) en GET => « 405 Method Not Allowed ».
            // 308 conserve la méthode et le corps de la requête.
            return redirect()->secure($request->getRequestUri(), $request->isMethod('GET') || $request->isMethod('HEAD') ? 301 : 308);
        }

        return $next($request);
    }
}
