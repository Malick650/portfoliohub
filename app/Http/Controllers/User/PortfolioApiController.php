<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Portfolio;
use App\Services\MediaStore;
use App\Services\Portfolio\PortfolioService;
use Illuminate\Http\Request;

class PortfolioApiController extends Controller
{
    public function save(Request $request, PortfolioService $service)
    {
        $data = $request->json()->all();
        if (! $data) {
            return response()->json(['success' => false, 'message' => 'Données invalides']);
        }

        return response()->json($service->save($request->user(), $data));
    }

    public function checkSlug(Request $request)
    {
        $slug = strtolower(trim((string) $request->query('slug')));
        $portfolioId = (int) $request->query('portfolio_id', 0);

        if (! preg_match('/^[a-z0-9\-]{2,100}$/', $slug)) {
            return response()->json(['success' => true, 'available' => false, 'reason' => 'format']);
        }

        $existing = Portfolio::where('slug', $slug)->first(['id', 'user_id']);
        $available = ! $existing || (int) $existing->id === $portfolioId || (int) $existing->user_id === $request->user()->id;

        return response()->json(['success' => true, 'available' => $available, 'slug' => $slug]);
    }

    public function uploadMedia(Request $request, MediaStore $media)
    {
        $request->validate(['file' => ['required', 'file'], 'type' => ['nullable', 'string', 'max:40'], 'slug' => ['nullable', 'string', 'max:100'], 'prefix' => ['nullable', 'string', 'max:30']]);

        $userId = $request->user()->id;
        $slug = (string) $request->input('slug', '') ?: 'tmp_' . $userId;
        $result = $media->saveUpload(
            $request->file('file'),
            MediaStore::dir($userId, (string) $request->input('type', 'misc'), $slug),
            (string) $request->input('prefix', 'file')
        );

        if (isset($result['error'])) {
            return response()->json(['success' => false, 'message' => $result['error']]);
        }

        return response()->json(['success' => true, 'path' => $result['path'], 'type' => $result['type'], 'url' => '/' . $result['path']]);
    }
    /** « Renommer » (D-051). */
    public function rename(Request $request, PortfolioService $service)
    {
        $data = $request->json()->all();

        return response()->json($service->rename($request->user(), (int) ($data['portfolio_id'] ?? 0), (string) ($data['name'] ?? '')));
    }

    /** « Supprimer » (D-051) : voir PortfolioService::delete. */
    public function delete(Request $request, PortfolioService $service)
    {
        $data = $request->json()->all();

        return response()->json($service->delete($request->user(), (int) ($data['portfolio_id'] ?? 0)));
    }
}
