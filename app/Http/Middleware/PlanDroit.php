<?php

namespace App\Http\Middleware;

use App\Services\Billing\PlanDroits;
use App\Services\Billing\Tarifs;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * « plan.droit:<droit> » : refuse l'action si le plan d'abonnement ne la permet pas (D-047), et compte les droits mensuels
 * (PlanDroits::DROITS_COMPTES) avant l'action, puis les rend si elle échoue : des demandes simultanées ne dépassent pas la limite. Réponse JSON neutre, sans détail technique.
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
            return response()->json(['success' => false, 'plan_limite' => true, 'message' => $v['message'], 'error' => $v['message']] + array_intersect_key($v, ['achat' => 1]), 403);
        }
        if (! isset(PlanDroits::DROITS_COMPTES[$droit])) {
            return $next($request);
        }
        $periode = date('Y-m');
        $usage = null;   // utilisation prise sur un achat à l'unité (D-144)
        if (isset($v['credit'])) {
            $usage = Tarifs::reserver((int) $user->id, $v['credit'], Tarifs::cle($user, $v['credit'], (array) $request->json()->all()));
            if ($usage === null) {
                $t = Tarifs::un($v['credit']);
                $m = 'Les modifications comprises dans votre achat sont utilisées pour ce document.';

                return response()->json(['success' => false, 'plan_limite' => true, 'message' => $m, 'error' => $m] + ($t['en_vente'] ? ['achat' => PlanDroits::achat($t)] : []), 403);
            }
        } elseif (! PlanDroits::reserver($user, $droit)) {
            $r = PlanDroits::verifier($user, $droit);
            $m = $r['message'] ?: 'Vous avez atteint la limite de ce mois.';

            return response()->json(['success' => false, 'plan_limite' => true, 'message' => $m, 'error' => $m] + array_intersect_key($r, ['achat' => 1]), 403);
        }
        $reussi = false;
        try {
            $reponse = $next($request);
            // réponse 200 mais « success: false » (document illisible), ou document rangé sans IA : rien n'est compté
            $debut = $reponse->getStatusCode() === 200 ? ltrim((string) $reponse->getContent()) : '';
            $reussi = $reponse->getStatusCode() === 200 && ! str_starts_with($debut, '{"success":false') && ! str_contains($debut, '"model_used":""');

            return $reponse;
        } finally {
            if (! $reussi && $usage !== null) {
                Tarifs::rendre($usage);
            } elseif (! $reussi) {
                PlanDroits::rendre((int) $user->id, $droit, $periode);
            }
        }
    }
}
