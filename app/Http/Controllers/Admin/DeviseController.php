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

/** Devise des montants de l'administration (D-103), choisie sur l'historique ou la page Retrait. Aucun calcul ni solde n'en dépend. */
class DeviseController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $droits = $request->user()->permissions()->pluck('permission');
        abort_if($droits->isNotEmpty() && $droits->intersect(['retrait', 'payment-history', 'dashboard'])->isEmpty(), 403);
        $d = $request->input('devise');
        if (! is_string($d) || ! isset(Devises::CHOIX[$d])) {
            return response()->json(['success' => false, 'message' => 'Choisissez une devise de la liste.'], 422);
        }
        if (in_array($d, TauxChange::DEVISES, true) && ! TauxChange::duJourLu() && ! TauxChange::actualiser() && ! TauxChange::pour($d)) {
            return response()->json(['success' => false, 'message' => 'Le taux officiel du jour n’a pas pu être lu. Réessayez dans quelques minutes.'], 503);
        }
        if (Setting::value('devise_affichage', 'XOF') !== $d) {
            Setting::put('devise_affichage', $d);
            JournalSecurite::noter('reglage', 1, 'devise d’affichage : ' . $d);
        }
        Devises::oublier();

        return response()->json(['success' => true, 'devise' => Devises::pourJs()]);
    }
}
