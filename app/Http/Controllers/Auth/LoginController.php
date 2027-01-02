<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Commande\EssaisConnexion;
use App\Support\Visiteur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:191'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $user = User::where('email', strtolower($data['email']))->where('is_active', 1)->first();

        // Hash::check même si l'utilisateur n'existe pas : temps de réponse constant (anti-énumération).
        $hash = $user?->getAuthPassword() ?: '$2y$12$2fU8mJnxGcKOo5woHC7S7uqxKzejwGOMccoIwdshZ6Yk6gwZgWnw6';
        $ok = Hash::check($data['password'], $hash) && $user !== null && ! empty($user->password);

        if (! $ok) {
            \App\Services\JournalSecurite::noter($user?->isAdmin() ? 'connexion_admin_echec' : 'connexion_echec', $user?->isAdmin() ? 3 : 1, ($user ? 'compte n° ' . $user->id : 'e-mail inconnu') . ', cible ' . EssaisConnexion::masquer($data['email']));
            EssaisConnexion::echec($request, $data['email'], $data['password']);
            throw ValidationException::withMessages(['email' => 'E-mail ou mot de passe incorrect. Compte créé avec Google ou Facebook ? Utilisez leur bouton, ou « Mot de passe oublié ? » pour créer un mot de passe.']);
        }

        if ($user->is_blocked) {
            return redirect()->route('blocked');
        }

        $visitor = Auth::user();   // compte visiteur en cours (D-040) : son travail passe sur le compte qui se connecte
        // « Se souvenir de moi » : connexion gardée deux jours sur cet appareil (D-095)
        Auth::guard('web')->setRememberDuration((int) config('portfoliohub.souvenir_minutes', 2880));
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate(); // anti « session fixation »
        EssaisConnexion::reconnaitre($request, (string) $user->email);   // ses essais restent à part si quelqu'un attaque son compte (D-187)

        if ($user->isAdmin()) {
            \App\Services\JournalSecurite::noter('connexion_admin', 1, 'compte n° ' . $user->id, $user->id);
            // Appareil jamais vu pour cet administrateur (D-096) : il est prévenu par e-mail. Le témoin est chiffré par Laravel et lié au compte.
            $temoin = substr(hash_hmac('sha256', 'appareil|' . $user->id, (string) config('app.key')), 0, 32);
            if (! hash_equals($temoin, (string) $request->cookie('ph_appareil_' . $user->id))) {
                \App\Services\Courriel::alerteCompte((string) $user->email, (string) $user->fullname, 'Nouvelle connexion à l’administration', mb_substr((string) $request->userAgent(), 0, 160) . ', adresse ' . $request->ip());
                \Illuminate\Support\Facades\Cookie::queue('ph_appareil_' . $user->id, $temoin, 60 * 24 * 180);
            }
        }

        Visiteur::adopt(Visiteur::is($visitor) ? $visitor : null, $user);

        if (Hash::needsRehash($user->getAuthPassword())) {
            $user->forceFill(['password' => $data['password']])->save();
        }

        return redirect(\App\Support\RedirectionApresConnexion::pour($request, $user));
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        \App\Services\DoubleAdmin::fermer();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
