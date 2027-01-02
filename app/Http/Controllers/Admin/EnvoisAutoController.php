<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\EnvoisAuto;
use App\Services\JournalSecurite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Cases « E-mails envoyés automatiquement » de /admin/subscriptions (D-145). */
class EnvoisAutoController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $code = $request->json('code');
        $actif = $request->json('actif');
        if (! is_string($code) || ! is_bool($actif) || ! EnvoisAuto::regler($code, $actif)) {
            return response()->json(['success' => false, 'message' => 'Ce réglage n’existe pas.'], 422);
        }
        JournalSecurite::noter('reglage', 1, 'e-mail automatique « ' . $code . ' » ' . ($actif ? 'activé' : 'arrêté'), (int) $request->user()->id);

        return response()->json(['success' => true, 'message' => $actif ? 'E-mail activé.' : 'E-mail arrêté : plus aucun envoi de cette sorte.']);
    }
}
