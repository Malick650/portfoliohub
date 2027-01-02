<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Billing\Tarifs;
use App\Services\JournalSecurite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Prix, quantité et modifications des services vendus à l'unité (D-144), réglés dans /admin/subscriptions. */
class TarifsController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $services = $request->json('services');
        if (! is_array($services)) {
            return response()->json(['success' => false, 'message' => 'Rien à enregistrer.'], 422);
        }
        if ($refus = Tarifs::enregistrer($services)) {
            return response()->json(['success' => false, 'message' => $refus], 422);
        }
        JournalSecurite::noter('reglage', 1, 'tarifs des services à l’unité', (int) $request->user()->id);

        return response()->json(['success' => true, 'message' => 'Tarifs enregistrés.']);
    }
}
