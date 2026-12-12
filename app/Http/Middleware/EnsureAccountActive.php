<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Déconnecte immédiatement un compte supprimé, désactivé ou bloqué par l'admin. */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && (! $user->is_active || $user->is_blocked)) {
            $blocked = (bool) $user->is_blocked;
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $blocked ? redirect()->route('blocked') : redirect()->route('login');
        }

        return $next($request);
    }
}
