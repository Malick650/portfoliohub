<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\OtpMail;
use App\Models\Abonnement;
use App\Models\User;
use App\Services\Billing\PlanService;
use App\Support\Otp;
use App\Support\OtpInput;
use App\Support\Visiteur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    private const TTL = 900;

    /** D'abord les plans, toujours ; ensuite le formulaire (D-143). « Non merci » prend le plan au plus petit prix : s'il est payant, il reste à payer. */
    public function create(Request $request)
    {
        $formules = Abonnement::orderBy('prix')->orderBy('id')->get();
        $choisie = $formules->contains('id', (int) $request->query('plan', 0));
        if ($choisie || $formules->isEmpty()) {
            return view('auth.register');
        }

        return view('auth.choisir-formule', ['formules' => $formules, 'suite' => $request->except('plan')]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'fullname' => ['nullable', 'string', 'max:100', 'not_regex:/[<>]/'],
            'email' => ['required', 'string', 'email:rfc', 'max:191', 'unique:users,email'],
            'password' => ['required', 'string', 'max:255', Password::defaults(), 'confirmed'],
        ], ['email.unique' => 'Cet email est déjà utilisé.']);

        $otp = Otp::generate();

        $planId = (int) $request->input('plan', 0);
        $planId = $planId > 0 && Abonnement::whereKey($planId)->exists() ? $planId : 0;
        if ($planId === 0 && PlanService::depart() === 0 && Abonnement::exists()) {
            return redirect()->route('register')->withErrors(['plan' => 'Choisissez d’abord un abonnement.']);
        }

        $request->session()->put('pending_register', [
            'plan' => $planId,
            'fullname' => trim($data['fullname'] ?? '') ?: Str::before($data['email'], '@'),
            'email' => strtolower($data['email']),
            'password' => Hash::make($data['password']),
            'otp' => Otp::hash($otp),
            'expires' => time() + self::TTL,
            'attempts' => 0,
        ]);

        if (! $this->mailOtp($data['email'], $otp)) {
            $request->session()->forget('pending_register');

            return back()->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['email' => 'Impossible d\'envoyer le code de vérification (service e-mail indisponible). Réessayez dans un instant ou contactez le support.']);
        }

        return redirect()->route('register.verify');
    }

    public function verifyForm(Request $request)
    {
        abort_unless($request->session()->has('pending_register'), 404);

        if ($request->query('resend')) {
            $this->throttleResend($request);
            $this->sendNewCode($request);

            return redirect()->route('register.verify')->with('status', 'Un nouveau code vous a été envoyé.');
        }

        $p = $request->session()->get('pending_register');

        return view('auth.verify-email', [
            'maskedEmail' => OtpInput::maskEmail($p['email']),
            'expiresIn' => max(0, $p['expires'] - time()),
        ]);
    }

    public function verify(Request $request)
    {
        $pending = $request->session()->get('pending_register');
        abort_unless($pending, 404);

        $code = OtpInput::code($request);
        if (strlen($code) !== 6) {
            return back()->withErrors(['code' => 'Saisissez les 6 chiffres du code.']);
        }

        if ($pending['attempts'] >= 5 || time() > $pending['expires']) {
            $request->session()->forget('pending_register');

            return redirect()->route('register')->withErrors(['email' => 'Code expiré ou trop de tentatives. Recommencez.']);
        }

        if (! Otp::check($code, $pending['otp'])) {
            $request->session()->put('pending_register.attempts', $pending['attempts'] + 1);

            return back()->withErrors(['code' => 'Code incorrect. Il vous reste ' . (4 - $pending['attempts']) . ' essai(s).']);
        }

        if (User::where('email', $pending['email'])->exists()) {
            $request->session()->forget('pending_register');

            return redirect()->route('login');
        }

        $planId = (int) ($pending['plan'] ?? 0);

        // Compte visiteur (D-040) : il DEVIENT le vrai compte (même identifiant) : CV, portfolios et lettres déjà créés restent en place.
        $visitor = $request->user();
        if (Visiteur::is($visitor)) {
            Visiteur::upgrade($visitor, [
                'fullname' => $pending['fullname'], 'email' => $pending['email'],
                'username' => $this->uniqueUsername($pending['email']), 'password_hash' => $pending['password'],
            ]);
            $request->session()->forget('pending_register');
            Auth::login($visitor, true);
            $request->session()->regenerate();
            if ($suite = PlanService::suiteInscription($planId)) {
                return redirect($suite);
            }

            return redirect(\App\Support\RedirectionApresConnexion::pour($request, Auth::user()));
        }

        $user = new User([
            'fullname' => $pending['fullname'],
            'email' => $pending['email'],
            'username' => $this->uniqueUsername($pending['email']),
            'auth_method' => 'form',
            'plan' => PlanService::depart(),
            'email_verified_at' => now(),
        ]);
        // Le mot de passe est déjà haché : on l'écrit sans repasser par le cast « hashed ».
        $user->setRawAttributes(array_merge($user->getAttributes(), ['password' => $pending['password']]));
        $user->role = User::ROLE_USER;
        $user->is_active = true;
        $user->is_blocked = false;
        $user->save();
        \App\Services\Payment\IntegritePaiements::scellerFormule((int) $user->id);

        $request->session()->forget('pending_register');
        Auth::login($user);
        $request->session()->regenerate();

        // Plan payant choisi à l'inscription : on enchaîne directement sur son paiement.
        if ($suite = PlanService::suiteInscription($planId)) {
            return redirect($suite);
        }

        return redirect(\App\Support\RedirectionApresConnexion::pour($request, Auth::user()));
    }

    public function resend(Request $request)
    {
        $this->sendNewCode($request);

        return back()->with('status', 'Un nouveau code vous a été envoyé.');
    }

    private function throttleResend(Request $request): void
    {
        $k = 'resend:' . $request->ip();
        abort_if(RateLimiter::tooManyAttempts($k, 5), 429);
        RateLimiter::hit($k, 3600);
    }

    private function sendNewCode(Request $request): void
    {
        $pending = $request->session()->get('pending_register');
        abort_unless($pending, 404);

        $otp = Otp::generate();
        $request->session()->put('pending_register.otp', Otp::hash($otp));
        $request->session()->put('pending_register.expires', time() + self::TTL);
        $request->session()->put('pending_register.attempts', 0);
        $this->mailOtp($pending['email'], $otp);
    }

    /** Envoi du code : une panne SMTP ne doit jamais produire une page d'erreur 500. */
    private function mailOtp(string $email, string $otp): bool
    {
        try {
            Mail::to($email)->send(new OtpMail($otp, 'verify', self::TTL / 60));

            return true;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Envoi du code de vérification impossible : ' . $e->getMessage());

            return false;
        }
    }

    private function uniqueUsername(string $email): string
    {
        $base = substr(preg_replace('/[^a-z0-9_\-]/i', '', strtolower(Str::before($email, '@'))), 0, 15) ?: 'user';
        $name = $base;
        $i = 1;
        while (User::where('username', $name)->exists()) {
            $name = $base . $i++;
        }

        return $name;
    }
}
