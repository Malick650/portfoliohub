<?php

namespace App\Http\Middleware;

use App\Services\Billing\PlanDroits;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * « plan.droit:<droit> » : refuse l'action si le plan d'abonnement ne la permet pas (D-047), et compte les droits mensuels
 * (traduction, lettre_ia) avant l'action, puis les rend si elle échoue : des demandes simultanées ne dépassent pas la limite. Réponse JSON neutre, sans détail technique.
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
        if (! isset(PlanDroits::DROITS_COMPTES[$droit])) {
            return $next($request);
        }
        $periode = date('Y-m');
        if (! PlanDroits::reserver($user, $droit)) {
            $m = PlanDroits::verifier($user, $droit)['message'] ?: 'Vous avez atteint la limite de ce mois.';

            return response()->json(['success' => false, 'plan_limite' => true, 'message' => $m, 'error' => $m], 403);
        }
        $reussi = false;
        try {
            $reponse = $next($request);
            $reussi = $reponse->getStatusCode() === 200;

            return $reponse;
        } finally {
            if (! $reussi) {
                PlanDroits::rendre((int) $user->id, $droit, $periode);
            }
        }
    }
}
