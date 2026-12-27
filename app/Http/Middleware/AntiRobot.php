<?php

namespace App\Http\Middleware;

use App\Support\VerificationRobot;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Refuse l'envoi d'un formulaire public si la case Cloudflare n'est pas validée (D-100). À placer après la limite d'essais. */
class AntiRobot
{
    public function handle(Request $request, Closure $next)
    {
        if (! VerificationRobot::accepte($request->input('cf-turnstile-response'), $request->ip())) {
            throw ValidationException::withMessages(['email' => 'La vérification « Je ne suis pas un robot » n’a pas abouti. Attendez la coche verte, puis réessayez. Si la case ne s’affiche pas, désactivez votre bloqueur de publicité.']);
        }

        return $next($request);
    }
}
