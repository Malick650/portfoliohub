<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\Portfolio\PortfolioAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortfolioAiController extends Controller
{
    /** POST /api/utilisateur/portfolio/ai/suggest  { field, facts:[…] } */
    public function suggest(Request $request, PortfolioAiService $ai): JsonResponse
    {
        $data = $request->json()->all();
        $result = $ai->suggest((string) ($data['field'] ?? ''), (array) ($data['facts'] ?? []));

        return response()->json($result, $result['success'] ? 200 : (int) $result['status']);
    }
}
