<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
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
            throw ValidationException::withMessages(['email' => 'Identifiants incorrects.']);
        }

        if ($user->is_blocked) {
            return redirect()->route('blocked');
        }

        $visitor = Auth::user();   // compte visiteur en cours (D-040) : son travail passe sur le compte qui se connecte
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate(); // anti « session fixation »

        Visiteur::adopt(Visiteur::is($visitor) ? $visitor : null, $user);

        if (Hash::needsRehash($user->getAuthPassword())) {
            $user->forceFill(['password' => $data['password']])->save();
        }

        return redirect()->intended($user->isAdmin() ? route('admin.dashboard') : route('dashboard'));
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
