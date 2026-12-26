<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permissions par administrateur (table admin_permissions) — même règle que l'ancien site :
 * un admin sans aucune ligne a tous les droits ; sinon il faut la permission demandée.
 */
class EnsureAdminPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $perms = $request->user()->permissions()->pluck('permission');

        if ($perms->isNotEmpty() && ! $perms->contains($permission)) {
            \App\Services\JournalSecurite::noter('admin_interdit', 2, 'droit manquant : ' . $permission);
            abort(403);
        }

        return $next($request);
    }
}
