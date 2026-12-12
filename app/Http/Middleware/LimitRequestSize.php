<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuse (HTTP 413) une requête dont le corps dépasse une taille donnée, AVANT que le JSON soit décodé.
 *
 * Pourquoi : les points d'entrée de l'éditeur de CV (aperçu à chaque frappe, IA…) décodent un JSON fourni
 * par le navigateur ; sans borne, un client malveillant pourrait envoyer un corps énorme et saturer la mémoire.
 *
 * Usage (routes/web.php) :  ->middleware(LimitRequestSize::class.':512')   // 512 Ko
 */
final class LimitRequestSize
{
    public function handle(Request $request, Closure $next, string $maxKb = '1024'): Response
    {
        $max = max(1, (int) $maxKb) * 1024;
        $declared = (int) $request->headers->get('Content-Length', 0);

        // Content-Length est vérifié d'abord (sans lire le corps) ; la longueur réelle l'est aussi (en-tête absent ou menti).
        if ($declared > $max || strlen((string) $request->getContent()) > $max) {
            return response()->json(['success' => false, 'message' => 'Requête trop volumineuse.'], 413);
        }

        return $next($request);
    }
}
