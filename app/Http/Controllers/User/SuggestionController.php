<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\Suggestions\SuggestionsMetier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Propositions par métier des formulaires CV et portfolio (D-133). GET : immédiat, sans IA. POST : métier inconnu, demandé une fois à l'IA. */
class SuggestionController extends Controller
{
    public function __invoke(Request $request, SuggestionsMetier $s): JsonResponse
    {
        $poste = $request->input('poste');

        return response()->json(['success' => true] + $s->pour(is_string($poste) ? $poste : '', $request->isMethod('post')));
    }
}
