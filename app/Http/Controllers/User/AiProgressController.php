<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Progression d'une analyse IA en cours (import de CV) : GET /api/ai/extract/progress?id=…
 *
 * Le navigateur génère un identifiant aléatoire (« progress_id »), l'envoie avec POST /api/ai/extract, puis interroge
 * cette adresse chaque seconde. Le script d'analyse (app/Legacy/pub_api_ai_extract.php, fonction aiProgress()) dépose
 * dans le cache l'étape réellement atteinte : fichiers reçus → lecture des documents → analyse par l'IA → lecture de la
 * réponse → terminé. La clé contient l'identifiant de l'utilisateur connecté : personne ne peut lire la progression d'un autre.
 */
class AiProgressController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $id = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $request->query('id', ''));
        $state = (strlen($id) >= 8 && strlen($id) <= 64) ? Cache::get('ph.aiprog.' . $request->user()->id . '.' . $id) : null;

        return response()->json(is_array($state) ? $state : ['stage' => '', 'pct' => 0, 'label' => ''])
            ->header('Cache-Control', 'no-store');
    }
}
