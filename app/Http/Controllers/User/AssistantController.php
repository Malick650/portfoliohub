<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\Aide\Assistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Assistant de l'espace utilisateur (D-162). GET : questions proposées ; POST : réponse. Aucune question n'est enregistrée. */
class AssistantController extends Controller
{
    public function __invoke(Request $request, Assistant $a): JsonResponse
    {
        $texte = static fn (string $k): string => is_string($v = $request->input($k)) ? trim($v) : '';
        if ($request->isMethod('get')) {
            return response()->json(['success' => true, 'propositions' => Assistant::propositions($texte('page'))]);
        }
        if (mb_strlen($texte('question')) < 2) {
            return response()->json(['success' => false, 'message' => 'Écrivez votre question.'], 422);
        }
        $avant = $request->input('avant');

        return response()->json($a->repondre($request->user(), $texte('question'), is_array($avant) ? array_values($avant) : [], $texte('page')));
    }
}
