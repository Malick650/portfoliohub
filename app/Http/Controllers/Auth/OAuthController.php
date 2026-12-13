<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Abonnement;
use App\Models\User;
use App\Support\Visiteur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Connexion Google / Facebook (OAuth 2.0 « authorization code » avec paramètre state anti-CSRF). */
class OAuthController extends Controller
{
    private const PROVIDERS = [
        'google' => [
            'auth' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'token' => 'https://oauth2.googleapis.com/token',
            'profile' => 'https://openidconnect.googleapis.com/v1/userinfo',
            'scope' => 'openid email profile',
            'column' => 'google_id',
        ],
        'facebook' => [
            'auth' => 'https://www.facebook.com/v19.0/dialog/oauth',
            'token' => 'https://graph.facebook.com/v19.0/oauth/access_token',
            'profile' => 'https://graph.facebook.com/me?fields=id,name,email,picture.type(large)',
            'scope' => 'email,public_profile',
            'column' => 'facebook_id',
        ],
    ];

    public function redirect(Request $request, string $provider)
    {
        $cfg = $this->config($provider);
        $state = Str::random(40);
        $request->session()->put("oauth_state_$provider", $state);

        return redirect($cfg['auth'] . '?' . http_build_query([
            'client_id' => config("portfoliohub.oauth.$provider.client_id"),
            'redirect_uri' => route('oauth.callback', $provider),
            'response_type' => 'code',
            'scope' => $cfg['scope'],
            'state' => $state,
        ]));
    }

    public function callback(Request $request, string $provider)
    {
        $cfg = $this->config($provider);
        $expected = $request->session()->pull("oauth_state_$provider");

        if ($request->query('error')) {
            return redirect()->route('login')->withErrors(['email' => 'Connexion ' . ucfirst($provider) . ' annulée.']);
        }
        if (! config("portfoliohub.oauth.$provider.client_secret")) {
            Log::error("OAuth $provider : clé secrète absente (renseignez " . ($provider === 'google' ? 'GOOGLE_CLIENT_SECRET' : 'FACEBOOK_APP_SECRET') . ' dans .env).');

            return redirect()->route('login')->withErrors(['email' => 'Connexion ' . ucfirst($provider) . ' non configurée sur le serveur (clé secrète manquante).']);
        }

        if (! $expected || ! hash_equals($expected, (string) $request->query('state')) || ! $request->query('code')) {
            return redirect()->route('login')->withErrors(['email' => 'Connexion annulée ou invalide.']);
        }

        $resp = Http::asForm()->timeout(10)->post($cfg['token'], [
            'client_id' => config("portfoliohub.oauth.$provider.client_id"),
            'client_secret' => config("portfoliohub.oauth.$provider.client_secret"),
            'code' => $request->query('code'),
            'redirect_uri' => route('oauth.callback', $provider),
            'grant_type' => 'authorization_code',
        ]);
        $token = $resp->json('access_token');
        if (! $token) {
            Log::error("OAuth $provider : échange du code refusé", ['status' => $resp->status(), 'body' => $resp->json(), 'redirect_uri' => route('oauth.callback', $provider)]);

            return redirect()->route('login')->withErrors(['email' => 'Connexion ' . ucfirst($provider) . ' refusée par le fournisseur (vérifiez la clé secrète et l\'adresse de retour).']);
        }

        $profile = $token ? Http::withToken($token)->timeout(10)->get($cfg['profile'])->json() : null;
        $email = strtolower((string) ($profile['email'] ?? ''));
        $pid = (string) ($profile['sub'] ?? $profile['id'] ?? '');

        if (! $pid || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || ($provider === 'google' && ! ($profile['email_verified'] ?? false))) {
            return redirect()->route('login')->withErrors(['email' => 'Impossible de récupérer un email vérifié.']);
        }

        $col = $cfg['column'];
        $user = User::where($col, $pid)->first();

        if (! $user) {
            $existing = User::where('email', $email)->first();
            // Rattachement automatique par email uniquement si le fournisseur garantit l'email (Google).
            // Facebook ne garantit pas la vérification : on refuse pour empêcher la prise de contrôle d'un compte.
            if ($existing && $provider !== 'google') {
                return redirect()->route('login')->withErrors(['email' => 'Un compte existe déjà avec cet email : connectez-vous avec votre mot de passe.']);
            }
            $user = $existing;
        }

        if (! $user) {
            $user = new User([
                'fullname' => Str::limit($profile['name'] ?? Str::before($email, '@'), 100, ''),
                'email' => $email,
                'username' => Str::limit(Str::before($email, '@'), 12, '') . '_' . random_int(100, 999),
                'auth_method' => $provider,
                $col => $pid,
                'avatar_url' => $profile['picture']['data']['url'] ?? ($profile['picture'] ?? null),
                'plan' => Abonnement::orderBy('prix')->value('id') ?? 0,
                'email_verified_at' => now(),
            ]);
            $user->role = User::ROLE_USER;
            $user->is_active = true;
            $user->is_blocked = false;
            $user->save();
        } elseif (! $user->$col) {
            $user->forceFill([$col => $pid])->save();
        }

        if ($user->is_blocked || ! $user->is_active) {
            return redirect()->route('blocked');
        }

        $visitor = Auth::user();   // compte visiteur en cours (D-040) : son travail passe sur ce compte
        Auth::login($user);
        $request->session()->regenerate();
        Visiteur::adopt(Visiteur::is($visitor) ? $visitor : null, $user);

        return redirect()->intended($user->isAdmin() ? route('admin.dashboard') : route('dashboard'));
    }

    private function config(string $provider): array
    {
        abort_unless(isset(self::PROVIDERS[$provider]), 404);
        abort_unless(config("portfoliohub.oauth.$provider.client_id"), 404);

        return self::PROVIDERS[$provider];
    }
}
