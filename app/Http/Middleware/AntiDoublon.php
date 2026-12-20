<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * D-060 — Verrou court contre les doublons : la même action de création (même compte ou même adresse IP, même adresse,
 * même contenu) envoyée deux fois en quelques secondes n'est exécutée qu'une fois (double clic, deux onglets, réseau
 * lent qui renvoie). La seconde reçoit 409 avec un message clair ; une action différente n'est jamais bloquée.
 * Utilisation : ->middleware('anti.doublon') (5 s) ou 'anti.doublon:10'.
 */
class AntiDoublon
{
    public function handle(Request $request, Closure $next, string $secondes = '5'): Response
    {
        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            return $next($request);
        }
        $qui = $request->user()?->getAuthIdentifier() ?? ('ip:' . $request->ip());
        $corps = $request->except(['_token', 'csrf_token', 'password', 'password_confirmation']);
        if ($corps === [] && $request->getContent() !== '') {
            $corps = ['brut' => hash('sha256', (string) $request->getContent())];
        }
        $cle = 'anti-doublon:' . hash('sha256', $qui . '|' . $request->path() . '|' . json_encode($corps));
        if (! Cache::add($cle, 1, max(1, min(60, (int) $secondes)))) {
            $message = 'Cette action vient déjà d\'être envoyée : patientez quelques secondes.';
            if ($request->expectsJson() || $request->ajax() || $request->isJson()) {
                return response()->json(['success' => false, 'doublon' => true, 'message' => $message], 409);
            }

            return back()->withInput($request->except(['password', 'password_confirmation']))->with('error', $message);
        }

        return $next($request);
    }
}
