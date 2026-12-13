<?php

namespace App\Http\Middleware;

use App\Support\Visiteur;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Compte visiteur (D-040) : seules les actions de Visiteur::ALLOWED passent. Pour le reste :
 *   • appel d'API (fetch) → 401 JSON { success:false, need_account:true, message } + en-tête X-PH-Need-Account
 *     (public/js/ph-guest.js ouvre alors la fenêtre « Créez votre compte ») ;
 *   • page → page d'inscription, avec retour à cette page ensuite.
 * Garde aussi la trace de l'activité du visiteur (users.updated_at, au plus une fois par heure) pour la purge des comptes abandonnés.
 */
class VisitorLimits
{
    public function handle(Request $request, Closure $next): Response
    {
        $u = $request->user();
        if (! Visiteur::is($u)) {
            return $next($request);
        }

        if ($u->updated_at === null || $u->updated_at->lt(now()->subHour())) {
            DB::table('users')->where('id', $u->id)->update(['updated_at' => now()]);
        }

        if (Visiteur::allowed($request->path())) {
            return $next($request);
        }

        $msg = 'Créez votre compte gratuit (ou connectez-vous) pour continuer : votre travail en cours y sera rattaché.';
        if ($request->expectsJson() || $request->isMethod('POST') || str_starts_with(trim($request->path(), '/'), 'api/')) {
            return response()->json(['success' => false, 'need_account' => true, 'message' => $msg], 401)->header('X-PH-Need-Account', '1');
        }
        $request->session()->put('url.intended', $request->fullUrl());

        return redirect()->route('register', ['visiteur' => 1]);
    }
}
