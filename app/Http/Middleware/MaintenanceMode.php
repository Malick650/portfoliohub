<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mode maintenance piloté par settings.maintenance_mode (Administration › Paramètres).
 * Restent ouverts : les administrateurs, la connexion et le mot de passe oublié (sinon un administrateur déconnecté serait enfermé dehors),
 * les notifications de Moneroo et le retour d'un paiement déjà lancé. Aucun nouveau paiement ne peut commencer.
 */
class MaintenanceMode
{
    private const OUVERTS = ['webhooks/*', 'paiement/retour-application', 'utilisateur/paiement/retour', 'utilisateur/paiement/fin/*',
        'utilisateur/paiement/verify', 'utilisateur/paiement/abandon', 'api/utilisateur/payer/verify', 'api/utilisateur/payer/abandon',
        'api/utilisateur/payer_cv/verify', 'api/utilisateur/payer_cv/abandon'];

    public function handle(Request $request, Closure $next): Response
    {
        $on = Setting::value('maintenance_mode') === '1';

        if ($on
            && ! ($request->user()?->isAdmin())
            && ! $request->routeIs('login', 'login.store', 'logout', 'password.*', 'blocked')
            && ! $request->is(...self::OUVERTS)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'maintenance' => true,
                    'message' => 'Le site est en maintenance. Gardez cette page ouverte et réessayez dans quelques minutes.'], 503)->header('Retry-After', '600');
            }
            try {
                return \App\Support\Legacy\Runtime::endpoint('pub_maintenance', $request, [], true)->setStatusCode(503)->header('Retry-After', '600');
            } catch (\Throwable) {
                return response()->view('errors.maintenance', [], 503)->header('Retry-After', '600');
            }
        }

        return $next($request);
    }
}
