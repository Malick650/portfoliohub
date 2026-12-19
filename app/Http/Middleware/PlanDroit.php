<?php

namespace App\Http\Middleware;

use App\Services\Billing\PlanDroits;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * « plan.droit:<droit> » : refuse l'action si le plan d'abonnement ne la permet pas (D-047), et compte les droits mensuels
 * (traduction, lettre_ia) seulement quand l'action a réussi. Réponse JSON neutre, sans détail technique.
 */
class PlanDroit
{
    public function handle(Request $request, Closure $next, string $droit): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }
        $v = PlanDroits::verifier($user, $droit);
        if (! $v['ok']) {
            return response()->json(['success' => false, 'plan_limite' => true, 'message' => $v['message'], 'error' => $v['message']], 403);
        }
        $reponse = $next($request);
        if (isset(PlanDroits::DROITS_COMPTES[$droit]) && $reponse->getStatusCode() === 200) {
            PlanDroits::consommer((int) $user->id, $droit);
        }

        return $reponse;
    }
}
