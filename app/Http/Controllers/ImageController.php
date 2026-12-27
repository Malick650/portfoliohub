<?php

namespace App\Http\Controllers;

use App\Services\ImageLegere;
use Illuminate\Http\Request;

/** Photos envoyées par les utilisateurs, en version légère (D-081). Les originaux ne sont jamais modifiés. */
class ImageController extends Controller
{
    public function afficher(Request $request, string $fichier)
    {
        abort_if(str_contains($fichier, '..') || str_contains($fichier, "\0") || preg_match('#(^|/)\.#', $fichier), 404);
        $original = public_path('uploads/' . $fichier);
        abort_unless(is_file($original), 404);
        $webp = str_contains((string) $request->header('Accept'), 'image/webp');
        $f = ($webp ? ImageLegere::chemin($fichier) : null) ?? $original;

        return response()->file($f, [
            'Content-Type' => $f === $original ? (preg_match('#\.png$#i', $f) ? 'image/png' : 'image/jpeg') : 'image/webp',
            'Cache-Control' => 'public, max-age=2592000, s-maxage=7200',   // copie de Cloudflare : 2 h au plus, pour qu'une photo supprimée disparaisse vite (D-111)
            'Vary' => 'Accept',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
