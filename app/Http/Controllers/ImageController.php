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

    /** Miniature d'une vidéo (D-128) : adresse signée par le serveur ; la copie faite, le serveur web la sert directement. */
    public function video(Request $request)
    {
        $v = (string) $request->query('v');
        abort_unless($v !== '' && strlen($v) <= 900 && hash_equals(\App\Services\MiniatureVideo::signer($v), (string) $request->query('s')), 404);
        $echec = 'miniature:non:' . md5($v);
        $f = \Illuminate\Support\Facades\Cache::has($echec) ? null : rescue(fn () => \App\Services\MiniatureVideo::fabriquer($v), null);
        if ($f === null) {
            \Illuminate\Support\Facades\Cache::add($echec, 1, 600);

            return response('', 404, ['Cache-Control' => 'public, max-age=300']);
        }

        return response()->file(public_path('mini/video/' . $f), ['Content-Type' => 'image/webp', 'Cache-Control' => 'public, max-age=2592000', 'X-Content-Type-Options' => 'nosniff']);
    }
}
