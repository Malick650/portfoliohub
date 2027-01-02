<?php

namespace App\Http\Middleware;

use App\Support\Admin\Droits;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permissions par administrateur (D-108) : il faut la section demandée, ou être super administrateur.
 * Relu dans la base à chaque demande : un droit retiré l'est tout de suite, même si la personne est connectée.
 */
class EnsureAdminPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        // « a|b » : une seule des sections suffit (page des notifications, D-152)
        if (array_filter(explode('|', $permission), static fn (string $p): bool => Droits::peut($p, $request->user())) === []) {
            // Arrivée après la connexion : première page à laquelle la personne a droit
            if ($permission === 'dashboard' && $request->is('admin/dashboard') && ($vers = Droits::accueil($request->user())) !== null) {
                return redirect($vers);
            }
            \App\Services\JournalSecurite::noter('admin_interdit', 2, 'droit manquant : ' . $permission);
            abort(403);
        }

        return $next($request);
    }
}
