<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\Ai\AiTextService;
use App\Services\Portfolio\CvAiService;
use App\Support\Cv\CvI18n;
use App\Support\Cv\CvStudioConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Assistant IA de l'éditeur de CV : traduction et suggestions de texte (voir CvAiService pour les garde-fous).
 * Aucune écriture en base : le résultat est appliqué au formulaire par le navigateur.
 */
class CvAiController extends Controller
{
    /** POST /api/utilisateur/cv/ai/translate  { lang, cv:{…charge utile de l'éditeur…} } */
    public function translate(Request $request, CvAiService $ai): JsonResponse
    {
        $data = $request->json()->all();
        $result = $ai->translate((array) ($data['cv'] ?? []), (string) ($data['lang'] ?? ''));

        return response()->json($result, $result['success'] ? 200 : (int) $result['status']);
    }

    /** POST /api/utilisateur/cv/ai/suggest  { field, lang, cv:{…}, item?:{…} } */
    public function suggest(Request $request, CvAiService $ai): JsonResponse
    {
        $data = $request->json()->all();
        $result = $ai->suggest((string) ($data['field'] ?? ''), (array) ($data['cv'] ?? []), (string) ($data['lang'] ?? 'fr'), (array) ($data['item'] ?? []));

        return response()->json($result, $result['success'] ? 200 : (int) $result['status']);
    }

    /**
     * GET /api/utilisateur/cv/ui/{lang} — textes de l'INTERFACE du formulaire dans la langue choisie.
     * Réponse : { success, lang, dict:{ français : traduction }, fallback? }.
     * Une langue jamais demandée est produite une fois par l'IA puis mise en cache (CvI18n) ; si cela échoue,
     * on renvoie l'anglais avec « fallback: "en" » (le formulaire n'est jamais vide ni cassé).
     */
    public function ui(Request $request, AiTextService $ai, string $lang): JsonResponse
    {
        $code = CvI18n::normalize($lang);
        if ($code === null) {
            return response()->json(['success' => false, 'error' => 'Langue inconnue.'], 422);
        }
        if ($code === CvStudioConfig::defaultLanguage()) {
            return response()->json(['success' => true, 'lang' => $code, 'dict' => new \stdClass()]);
        }
        $fallback = null;
        if (! CvI18n::isReady($code)) {
            @set_time_limit(240);
            $gen = CvI18n::generate($code, $ai);
            if (! $gen['success']) {
                $fallback = 'en';
            }
        }

        return response()->json(array_filter([
            'success' => true,
            'lang' => $code,
            'dict' => CvI18n::ui($fallback ?? $code) ?: new \stdClass(),
            'fallback' => $fallback,
        ], static fn ($v) => $v !== null));
    }
}
