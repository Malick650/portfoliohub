<?php

namespace App\Http\Middleware;

use App\Support\Visiteur;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pages « Créer un CV », « Créer un portfolio », « Lettres de motivation », « Offres d'emploi » : sans compte, on ouvre un compte
 * visiteur (D-040, App\Support\Visiteur) au lieu de renvoyer vers la connexion. Uniquement pour un navigateur ordinaire, en GET,
 * et au plus Visiteur::PER_IP_HOUR comptes par heure et par adresse IP ; sinon, le middleware « auth » qui suit fait son travail habituel.
 */
class StartVisitor
{
    public function handle(Request $request, Closure $next): Response
    {
        // Page sociale : lisible sans compte, à son adresse publique (D-121).
        if ($request->isMethod('GET') && $request->is('utilisateur/social') && (! Auth::check() || Visiteur::is(Auth::user()))) {
            return redirect('/portfolios' . (($q = $request->getQueryString()) ? '?' . $q : ''));
        }
        if (! Auth::check() && $request->isMethod('GET') && Visiteur::enabled()
            && preg_match(Visiteur::ENTRY, trim($request->path(), '/')) && Visiteur::looksHuman($request)) {
            $key = 'visiteur:' . $request->ip();
            if (! RateLimiter::tooManyAttempts($key, Visiteur::PER_IP_HOUR)) {
                RateLimiter::hit($key, 3600);
                Visiteur::start($request);
                if (random_int(1, 50) === 1) {   // ménage occasionnel des comptes visiteurs abandonnés (petits lots)
                    Visiteur::purge(20);
                }
            }
        }

        return $next($request);
    }
}
