<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\OtpMail;
use App\Models\User;
use App\Support\Otp;
use App\Support\OtpInput;
use App\Support\Visiteur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;

/**
 * Réinitialisation par code à 6 chiffres. Un compte ouvert avec Google ou Facebook n'a pas de mot de passe : le même code lui permet d'en créer
 * un (la connexion Google reste possible). Avant, la page annonçait un code qui n'était jamais envoyé.
 */
class PasswordResetController extends Controller
{
    private const TTL = 900;

    public function forgotForm()
    {
        return view('auth.forgot');
    }

    public function forgot(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:191']]);
        $email = strtolower($data['email']);
        $user = User::where('email', $email)->where('is_active', 1)->first();

        if ($user && ! Visiteur::is($user)) {
            $otp = Otp::generate();
            $user->forceFill([
                'reset_token' => Otp::hash($otp),
                'reset_token_expires_at' => now()->addSeconds(self::TTL),
            ])->save();
            $this->envoyerCode($user->email, $otp);
        }

        // Même réponse que le compte existe ou non (aucune énumération d'emails).
        $request->session()->put('pending_reset', ['email' => $email, 'attempts' => 0, 'verified' => false]);

        return redirect()->route('password.verify');
    }

    public function verifyForm(Request $request)
    {
        $p = $request->session()->get('pending_reset');
        abort_unless($p, 404);

        if ($request->query('resend')) {
            $k = 'resend:' . $request->ip();
            abort_if(RateLimiter::tooManyAttempts($k, 5), 429);
            RateLimiter::hit($k, 3600);
            $user = User::where('email', $p['email'])->where('is_active', 1)->first();
            if ($user && ! Visiteur::is($user)) {
                $otp = Otp::generate();
                $user->forceFill(['reset_token' => Otp::hash($otp), 'reset_token_expires_at' => now()->addSeconds(self::TTL)])->save();
                $this->envoyerCode($user->email, $otp);
            }
            $request->session()->put('pending_reset.attempts', 0);

            return redirect()->route('password.verify')->with('status', 'Un nouveau code vous a été envoyé.');
        }

        return view('auth.verify-reset', ['phase' => 'otp', 'maskedEmail' => OtpInput::maskEmail($p['email']), 'expiresIn' => self::TTL]);
    }

    public function verify(Request $request)
    {
        $pending = $request->session()->get('pending_reset');
        abort_unless($pending, 404);
        $code = OtpInput::code($request);
        if (strlen($code) !== 6) {
            return back()->withErrors(['code' => 'Saisissez les 6 chiffres du code.']);
        }

        $user = User::where('email', $pending['email'])->first();
        $valid = $user && $pending['attempts'] < 5
            && $user->reset_token_expires_at?->isFuture()
            && Otp::check($code, $user->reset_token);

        if (! $valid) {
            $request->session()->put('pending_reset.attempts', $pending['attempts'] + 1);

            return back()->withErrors(['code' => 'Code invalide ou expiré.']);
        }

        $request->session()->put('pending_reset.verified', true);

        return redirect()->route('password.reset');
    }

    public function resetForm(Request $request)
    {
        abort_unless($request->session()->get('pending_reset.verified') === true, 404);

        return view('auth.verify-reset', ['phase' => 'password', 'maskedEmail' => OtpInput::maskEmail((string) $request->session()->get('pending_reset.email')), 'expiresIn' => self::TTL]);
    }

    public function reset(Request $request)
    {
        abort_unless($request->session()->get('pending_reset.verified') === true, 404);
        $data = $request->validate(['password' => ['required', 'string', 'max:255', Password::defaults(), 'confirmed']]);

        $user = User::where('email', $request->session()->get('pending_reset.email'))->firstOrFail();
        // Le code vérifié n'ouvre le changement que pendant sa durée de vie, et une seule fois (D-067).
        if (! $user->reset_token || ! $user->reset_token_expires_at?->isFuture()) {
            $request->session()->forget('pending_reset');

            return redirect()->route('password.forgot')->withErrors(['email' => 'Ce code a expiré : demandez-en un nouveau.']);
        }
        // Le code reçu par e-mail prouve que la personne possède l'adresse : e-mail confirmé. Si l'adresse n'avait jamais été confirmée,
        // les liens Facebook et Google posés avant sont retirés : seul le vrai propriétaire de l'adresse garde l'accès. Google aussi (27/12/2026) :
        // un compte relié à Google pouvait ensuite prendre l'e-mail d'une autre personne, et le premier Google ouvrait encore le compte récupéré.
        $nonVerifie = $user->email_verified_at === null;
        $user->forceFill(array_merge([
            'password' => $data['password'],
            'remember_token' => \Illuminate\Support\Str::random(60),   // les connexions « se souvenir de moi » sont coupées
            'reset_token' => null,
            'reset_token_expires_at' => null,
            'admin_temp_password' => null,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ], $nonVerifie ? ['facebook_id' => null, 'google_id' => null] : []))->save();

        $request->session()->forget('pending_reset');
        \App\Services\JournalSecurite::noter('mot_de_passe_change', 1, 'compte n° ' . $user->id . ' (mot de passe oublié)', $user->id);
        \App\Services\Courriel::alerteCompte((string) $user->email, (string) $user->fullname, 'Votre mot de passe a été changé');

        return redirect()->route('login')->with('status', 'Mot de passe modifié. Connectez-vous.');
    }

    /** Après la réponse : la durée de l'envoi ne dit plus à un curieux si l'adresse a un compte (D-096). */
    private function envoyerCode(string $email, string $otp): void
    {
        \Illuminate\Support\defer(function () use ($email, $otp): void {
            try {
                Mail::to($email)->send(new OtpMail($otp, 'reset', self::TTL / 60));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Envoi du code de réinitialisation impossible : ' . $e->getMessage());
            }
        });
    }
}
