<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\JournalSecurite;
use App\Support\Paiement\Devises;
use App\Support\Paiement\TauxChange;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Devise du site (D-157), choisie dans Administration › Paramètres : prix montrés à tous et montants de l'administration. Aucun solde ni paiement n'en dépend. */
class DeviseController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless(\App\Support\Admin\Droits::estSuper($request->user()), 403);   // vu par tous les visiteurs
        $d = $request->input('devise');
        if (! is_string($d) || ! isset(Devises::CHOIX[$d])) {
            return response()->json(['success' => false, 'message' => 'Choisissez une devise de la liste.'], 422);
        }
        if (in_array($d, TauxChange::DEVISES, true) && ! TauxChange::duJourLu() && ! TauxChange::actualiser() && ! TauxChange::pour($d)) {
            return response()->json(['success' => false, 'message' => 'Le taux officiel du jour n’a pas pu être lu. Réessayez dans quelques minutes.'], 503);
        }
        if (Setting::value('devise_site', '') !== $d) {
            Setting::put('devise_site', $d);
            JournalSecurite::noter('reglage', 1, 'devise du site : ' . $d);
        }
        Devises::oublier();

        return response()->json(['success' => true, 'devise' => Devises::pourJs()]);
    }
}
