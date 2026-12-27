<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * D-096 — Les actions comptées (création d'un document, téléchargement, code à 6 chiffres) d'un même compte passent l'une après l'autre.
 * Sans cela, dix demandes envoyées au même instant lisent toutes « il reste une place » avant qu'aucune ne l'ait prise.
 * Utilisation : ->middleware('une.a.la.fois:cv'), AVANT la limite de débit, pour que ses essais soient eux aussi comptés un par un.
 */
class UneALaFois
{
    public function handle(Request $request, Closure $next, string $nom = 'action'): Response
    {
        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            return $next($request);
        }
        $qui = $request->user()?->getAuthIdentifier();
        if ($qui === null && $request->hasSession()) {
            $qui = strtolower(trim((string) ($request->session()->get('pending_reset.email') ?? $request->session()->get('pending_register.email') ?? ''))) ?: null;
        }
        $verrou = Cache::lock('une:' . $nom . ':' . hash('sha256', (string) ($qui ?? 'ip:' . $request->ip())), 60);
        try {
            $verrou->block(12);
        } catch (LockTimeoutException) {
            $message = 'Une action est déjà en cours : patientez quelques secondes.';

            return $request->expectsJson() || $request->ajax() || $request->isJson()
                ? response()->json(['success' => false, 'message' => $message], 429)
                : back()->with('error', $message);
        }
        try {
            return $next($request);
        } finally {
            $verrou->release();
        }
    }
}
