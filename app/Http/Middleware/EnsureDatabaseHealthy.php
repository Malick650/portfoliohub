<?php

namespace App\Http\Middleware;

use App\Services\DatabaseHealer;
use App\Support\LegacyBridge;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Recrée / met à jour les tables et données essentielles avant de traiter la requête. */
class EnsureDatabaseHealthy
{
    public function __construct(private DatabaseHealer $healer)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        try {
            $this->healer->ensureHealthy();
        } catch (Throwable $e) {
            if ($this->isConnectionProblem($e)) {
                // Page d'assistance claire (jamais de mot de passe ni de trace technique affichés).
                return response()->view('errors.setup', [
                    'host' => (string) config('database.connections.' . config('database.default') . '.host'),
                    'database' => (string) config('database.connections.' . config('database.default') . '.database'),
                    'hasUser' => (string) config('database.connections.' . config('database.default') . '.username') !== '' && config('database.connections.' . config('database.default') . '.username') !== 'root',
                    'hasPassword' => (string) config('database.connections.' . config('database.default') . '.password') !== '',
                    'legacyFound' => LegacyBridge::secretsFile() !== null,
                ], 503)->header('Retry-After', '60');
            }
            throw $e;
        }

        return $next($request);
    }

    private function isConnectionProblem(Throwable $e): bool
    {
        $m = $e->getMessage();

        return (bool) preg_match('/SQLSTATE\[(HY000|08006|28000|42000)\]|Access denied|Connection refused|Unknown database|getaddrinfo|php_network_getaddresses|Could not find driver/i', $m);
    }
}
