<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Réservé aux administrateurs (users.role = 0). Réponse 404 pour ne pas révéler l'existence de l'espace admin. */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isAdmin()) {
            \App\Services\JournalSecurite::noter('admin_interdit', 2, 'accès à l\'administration refusé');
            abort(404);
        }

        // Session admin plus courte : 2 h d'inactivité (réglable), sauf si « Se souvenir de moi » a été coché : deux jours (D-095).
        $souvenir = $request->cookies->has(auth()->guard('web')->getRecallerName());
        $last = (int) $request->session()->get('admin_last_activity', time());
        if (! $souvenir && time() - $last > (int) config('portfoliohub.admin.inactivite', 7200)) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Session administrateur expirée.']);
        }
        $request->session()->put('admin_last_activity', time());
        rescue(fn () => \App\Support\Seo\Referencement::retenirAdresse($request), null, false);
        rescue(fn () => \App\Services\Commande\Relais::siBesoin(), null, false);

        return $next($request);
    }
}
