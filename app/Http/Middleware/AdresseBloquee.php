<?php

namespace App\Http\Middleware;

use App\Services\Commande\AdressesBloquees;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Adresse bloquée depuis le centre de commandement (D-095) : arrêtée avant tout traitement. */
class AdresseBloquee
{
    public function handle(Request $request, Closure $next): Response
    {
        if (AdressesBloquees::estBloquee((string) $request->ip())) {
            return response('Accès suspendu depuis votre connexion. Si c’est une erreur, réessayez plus tard ou depuis un autre réseau.', 403)
                ->header('Content-Type', 'text/plain; charset=utf-8')->header('Cache-Control', 'no-store');
        }

        return $next($request);
    }
}
