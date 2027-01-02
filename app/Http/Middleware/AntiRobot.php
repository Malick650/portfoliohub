<?php

namespace App\Http\Middleware;

use App\Support\VerificationRobot;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Refuse l'envoi d'un formulaire public si la case « Je ne suis pas un robot » n'est pas validée (D-100, D-110). À placer après la limite d'essais. */
class AntiRobot
{
    private const ACTIONS = ['login.store' => ['connexion'], 'register.store' => ['inscription'], 'password.forgot.store' => ['mot-de-passe']];

    public function handle(Request $request, Closure $next)
    {
        // Lien Google ou Facebook ouvert directement, sans passer par la case (D-167). « oauth_attente » : case déjà validée, la personne change de compte.
        if ($request->isMethod('GET')) {
            if (! VerificationRobot::active() || session()->has('oauth_attente')) {
                return $next($request);
            }

            return redirect()->route($request->boolean('inscription') ? 'register' : 'login', array_filter(['plan' => (int) $request->query('plan', 0)]))
                ->withErrors(['email' => 'Confirmez d’abord que vous n’êtes pas un robot, puis choisissez Google ou Facebook.']);
        }
        $texte = static fn (string $k): string => is_string($v = $request->input($k)) ? $v : '';
        if (! VerificationRobot::accepte($request->input('cf-turnstile-response'), $request->ip(), $request->input(VerificationRobot::CHAMP),
            json_encode([$request->path(), $texte('email'), $texte('password')]) ?: '', self::ACTIONS[$request->route()?->getName() ?? ''] ?? [], $request->getHost())) {
            session()->flash('robot_secours', VerificationRobot::secoursPossible($request->ip()));   // la page suivante propose directement la case du site (D-110)
            throw ValidationException::withMessages(['email' => 'La vérification « Je ne suis pas un robot » a expiré. Cochez la case ci-dessous, puis réessayez.']);
        }

        return $next($request);
    }
}
