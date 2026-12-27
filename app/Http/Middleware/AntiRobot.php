<?php

namespace App\Http\Middleware;

use App\Support\VerificationRobot;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Refuse l'envoi d'un formulaire public si la case « Je ne suis pas un robot » n'est pas validée (D-100, D-110). À placer après la limite d'essais. */
class AntiRobot
{
    public function handle(Request $request, Closure $next)
    {
        if (! VerificationRobot::accepte($request->input('cf-turnstile-response'), $request->ip(), $request->input(VerificationRobot::CHAMP))) {
            session()->flash('robot_secours', true);   // la page suivante propose directement la case du site (D-110)
            throw ValidationException::withMessages(['email' => 'La vérification « Je ne suis pas un robot » a expiré. Cochez la case ci-dessous, puis réessayez.']);
        }

        return $next($request);
    }
}
