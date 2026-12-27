<?php

namespace App\Http\Middleware;

use App\Services\Commande\Trafic;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Trafic du site pour le centre de commandement (D-095) : écrit APRÈS l'envoi de la page, le visiteur n'attend pas. */
class SuiviTrafic
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        Trafic::noter($request, $response);
        \App\Services\Commande\Mesures::page($request, $response);
    }
}
