<?php

namespace App\Http\Middleware;

use App\Services\DoubleAdmin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Deuxième vérification des administrateurs (D-188) : sur toutes les pages réservées aux comptes, pas seulement l'administration
 * (les paramètres du compte permettraient sinon de changer l'e-mail qui reçoit le code).
 */
class DoubleVerification
{
    public function handle(Request $request, Closure $next): Response
    {
        $u = $request->user();
        if (! $u || ! $u->isAdmin() || $request->is('admin-verification', 'admin-verification/*', 'logout')) {
            return $next($request);
        }
        $reserve = $request->is('admin', 'admin/*', 'api/*', 'utilisateur', 'utilisateur/*') || in_array('auth', $request->route()?->gatherMiddleware() ?? [], true);
        if (! $reserve || $request->is('api/mesure')) {
            return $next($request);
        }
        $page = $request->isMethod('GET') && ! $request->expectsJson() && ! $request->is('api/*') && ! $request->ajax() && in_array($request->header('Sec-Fetch-Mode', 'navigate'), ['navigate', ''], true);
        $manque = DoubleAdmin::manque($request, $u);
        if ($manque !== '') {
            if ($page) {
                $request->session()->put('url.intended', $request->fullUrl());

                return redirect('/admin-verification');
            }

            return $request->isMethod('POST') && $request->header('Sec-Fetch-Mode') === 'navigate' ? redirect('/admin-verification')
                : response()->json(['success' => false, 'double' => $manque, 'message' => 'Confirmez que c’est bien vous, puis recommencez.'], 423);
        }
        // Pas encore activée : proposée une fois par connexion, jamais imposée tant que l'e-mail n'est pas prouvé.
        if ($page && $request->is('admin/*') && DoubleAdmin::table() && ! DoubleAdmin::active($u) && ! $request->session()->get('double_plus_tard')) {
            $request->session()->put('url.intended', $request->fullUrl());

            return redirect('/admin-verification');
        }

        return $next($request);
    }
}
