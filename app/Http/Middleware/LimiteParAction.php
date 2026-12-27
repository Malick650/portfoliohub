<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Routing\Middleware\ThrottleRequests;

/**
 * « throttle:10,1 » compté PAR ACTION (D-091). D'origine, Laravel n'a qu'un seul compteur par personne pour toutes les limites écrites
 * ainsi : l'enregistrement automatique (120 par minute) et le suivi de progression épuisaient la limite de l'import (10), refusé sans raison.
 * Les plafonds écrits dans les routes restent les mêmes ; les limites nommées (connexion, codes, paiements) ne changent pas.
 */
final class LimiteParAction extends ThrottleRequests
{
    protected function resolveRequestSignature($request)
    {
        $route = $request->route();

        return parent::resolveRequestSignature($request) . ($route ? ':' . sha1(implode('|', $route->methods()) . ' ' . $route->uri()) : '');
    }
}
