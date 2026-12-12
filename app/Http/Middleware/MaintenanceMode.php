<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Mode maintenance piloté par settings.maintenance_mode (les admins et la connexion restent accessibles). */
class MaintenanceMode
{
    public function handle(Request $request, Closure $next): Response
    {
        $on = Setting::value('maintenance_mode') === '1';

        if ($on
            && ! ($request->user()?->isAdmin())
            && ! $request->routeIs('login', 'login.store', 'logout')
            && ! $request->is('webhooks/*')) {
            try {
                return \App\Support\Legacy\Runtime::endpoint('pub_maintenance', $request, [], true)->setStatusCode(503)->header('Retry-After', '600');
            } catch (\Throwable) {
                return response()->view('errors.maintenance', [], 503)->header('Retry-After', '600');
            }
        }

        return $next($request);
    }
}
