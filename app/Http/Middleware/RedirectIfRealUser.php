<?php

namespace App\Http\Middleware;

use App\Support\Visiteur;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Remplace le middleware « guest » de Laravel sur les pages de connexion / inscription : un VRAI compte connecté est renvoyé vers son
 * espace, mais un compte visiteur (D-040) doit pouvoir s'inscrire ou se connecter (son travail est alors rattaché au compte).
 * « ?next=/chemin » (lien de la fenêtre « Créez votre compte ») devient l'adresse de retour après inscription / connexion.
 */
class RedirectIfRealUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $u = Auth::user();
        if ($u !== null && ! Visiteur::is($u)) {
            return redirect($u->isAdmin() ? route('admin.dashboard') : route('dashboard'));
        }
        if ($request->isMethod('GET') && ($to = Visiteur::safeNext($request->query('next')))) {
            $request->session()->put('url.intended', url($to));
        }

        return $next($request);
    }
}
