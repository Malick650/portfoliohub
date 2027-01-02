<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Abonnement;
use App\Models\User;
use App\Services\JournalSecurite;
use App\Support\Visiteur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Connexion et inscription Google / Facebook (OAuth 2.0 « authorization code », documentation officielle relue le 20/12/2026).
 *
 * Google (OpenID Connect) : state + nonce + PKCE ; à chaque fois (inscription ET connexion, D-070) choix du compte puis écran de Google
 * « Vous partagerez ces informations… » (`prompt=select_account consent` : sans « consent », Google ne le montre que la première fois). Identité lue dans
 * le jeton d'identité reçu directement de Google (iss, aud, exp, nonce vérifiés) ; `sub` est l'identifiant gardé, jamais l'e-mail.
 * Facebook : Graph API en version maintenue (`portfoliohub.oauth.facebook.version`, v19.0 a cessé de fonctionner le 21/05/2026),
 * jeton contrôlé par /debug_token (bonne application, bon utilisateur), `appsecret_proof` sur chaque appel ; e-mail refusé par
 * la personne → bouton pour le redemander (`auth_type=rerequest`).
 *
 * Un compte n'est JAMAIS créé ni relié sans confirmation : la page « Confirmer » montre ce que le fournisseur a transmis
 * (nom, e-mail, photo) et demande l'accord aux conditions d'utilisation. Une personne déjà reliée confirme UNE fois (D-070) :
 * sur l'écran de Google, toujours affiché ; avec Facebook, qui saute souvent le sien, sur la page « Confirmer la connexion » du site.
 */
class OAuthController extends Controller
{
    /** Durée de validité d'une confirmation en attente (secondes). */
    private const TTL = 900;

    public function redirect(Request $request, string $provider)
    {
        $this->config($provider);
        $state = Str::random(40);
        $nonce = Str::random(40);
        $verif = Str::random(64);   // PKCE : un code de retour volé est inutilisable sans cette valeur, gardée dans la session
        $inscription = $request->boolean('inscription') || (int) $request->query('plan', 0) > 0;
        $plan = (int) $request->query('plan', 0);
        $request->session()->put("oauth_$provider", [
            'state' => $state, 'nonce' => $nonce, 'verif' => $verif, 'inscription' => $inscription,
            'plan' => $plan > 0 && Abonnement::whereKey($plan)->exists() ? $plan : 0,
        ]);
        $id = config("portfoliohub.oauth.$provider.client_id");
        $retour = route('oauth.callback', $provider);

        if ($provider === 'google') {
            return redirect('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
                'client_id' => $id,
                'redirect_uri' => $retour,
                'response_type' => 'code',
                'scope' => 'openid email profile',
                'state' => $state,
                'nonce' => $nonce,
                'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verif, true)), '+/', '-_'), '='),
                'code_challenge_method' => 'S256',
                // Choix du compte PUIS écran de Google « Vous partagerez ces informations… » (nom, photo, e-mail), même si
                // l'accès a déjà été donné (sans « consent », Google ne le montre que la toute première fois et renvoie aussitôt sur le site).
                // La personne peut alors confirmer ou revenir changer d'adresse, à l'inscription comme à la connexion (D-070).
                'prompt' => 'select_account consent',
            ]));
        }

        return redirect('https://www.facebook.com/' . $this->fbVersion() . '/dialog/oauth?' . http_build_query(array_filter([
            'client_id' => $id,
            'redirect_uri' => $retour,
            'response_type' => 'code',
            'scope' => 'email,public_profile',
            'state' => $state,
            // « autre » : Facebook redemande l'identification, seul moyen de changer de compte chez lui.
            'auth_type' => $request->boolean('autre') ? 'reauthenticate' : ($request->boolean('redemander') ? 'rerequest' : null),
        ])));
    }

    public function callback(Request $request, string $provider)
    {
        $this->config($provider);
        $ctx = $request->session()->pull("oauth_$provider");
        $nom = ucfirst($provider);
        $retour = is_array($ctx) && ! empty($ctx['inscription']) ? 'register' : 'login';

        foreach (['state', 'code', 'error'] as $k) {
            if ($request->query->has($k) && ! is_string($request->query($k))) {
                JournalSecurite::noter('connexion_falsifiee', JournalSecurite::SUSPECT, "$nom : paramètre « $k » falsifié");

                return redirect()->route($retour)->withErrors(['email' => "La connexion avec $nom a expiré (page restée ouverte trop longtemps, ou bouton « Retour »). Rien n'a été créé. Cliquez de nouveau sur le bouton $nom."]);
            }
        }
        if ($request->query('error')) {
            // access_denied : la personne a fermé la fenêtre ou refusé (documentation Google et Facebook). Autre valeur : panne ou réglage chez le fournisseur.
            if ($request->query('error') !== 'access_denied') {
                Log::error("OAuth $provider : retour en erreur (" . Str::limit((string) $request->query('error'), 60) . ')');

                return redirect()->route($retour)->withErrors(['email' => $this->panne($nom)]);
            }

            return redirect()->route($retour)->withErrors(['email' => "Connexion $nom annulée : vous n'avez pas donné votre accord. Rien n'a été créé ni modifié. "
                . "Pour continuer, cliquez de nouveau sur $nom et acceptez, ou utilisez votre adresse e-mail."]);
        }
        if (! is_array($ctx) || ! hash_equals((string) $ctx['state'], (string) $request->query('state')) || ! $request->query('code')) {
            // Session sans demande en cours : le plus souvent une page restée ouverte. Demande en cours mais autre jeton : retour fabriqué.
            if (is_array($ctx)) {
                JournalSecurite::noter('connexion_falsifiee', JournalSecurite::SUSPECT, "$nom : retour qui ne correspond pas à la demande");
            }

            return redirect()->route($retour)->withErrors(['email' => "La connexion avec $nom a expiré (page restée ouverte trop longtemps, ou bouton « Retour »). Rien n'a été créé. Cliquez de nouveau sur le bouton $nom."]);
        }
        if (! config("portfoliohub.oauth.$provider.client_secret")) {
            Log::error("OAuth $provider : clé secrète absente (renseignez " . ($provider === 'google' ? 'GOOGLE_CLIENT_SECRET' : 'FACEBOOK_APP_SECRET') . ' dans .env).');

            return redirect()->route($retour)->withErrors(['email' => $this->panne($nom)]);
        }

        try {
            $profil = $provider === 'google' ? $this->profilGoogle($request, $ctx) : $this->profilFacebook($request);
        } catch (\Throwable $e) {
            Log::error("OAuth $provider : " . $e->getMessage(), ['redirect_uri' => route('oauth.callback', $provider)]);
            if ($e->getCode() === 403) {
                JournalSecurite::noter('connexion_falsifiee', JournalSecurite::GRAVE, "$nom : " . $e->getMessage());
            }
            $profil = ['erreur' => $this->panne($nom)];
        }
        if (isset($profil['erreur'])) {
            return redirect()->route($retour)->withErrors(['email' => $profil['erreur']])->with('oauth_redemander', $profil['redemander'] ?? null)->with('oauth_sans_email', $profil['sans_email'] ?? null);
        }

        $col = $provider . '_id';
        $user = User::where($col, $profil['id'])->first();
        if ($user) {
            if ($user->is_blocked || ! $user->is_active) {
                return redirect()->route('blocked');
            }
            if ($provider === 'google') {   // déjà confirmé sur l'écran de Google : pas de deuxième confirmation
                return $this->connecter($request, $user, 0, ! empty($ctx['inscription']) ? 'Vous aviez déjà un compte avec ce compte Google : vous êtes connecté.' : null);
            }
            // Facebook n'affiche pas toujours son écran : la personne voit quel compte va s'ouvrir et confirme (D-070).
            $request->session()->put('oauth_attente', $profil + ['provider' => $provider, 'lier' => null, 'connexion' => $user->id, 'plan' => 0,
                'inscription' => ! empty($ctx['inscription']), 'expire' => time() + self::TTL]);

            return redirect()->route('oauth.confirmer');
        }

        $existant = User::where('email', $profil['email'])->first();
        if ($existant && $provider !== 'google') {
            // Facebook ne garantit pas que l'e-mail a été vérifié : pas de rattachement, même confirmé (prise de contrôle impossible).
            return redirect()->route('login')->withErrors(['email' => 'Un compte existe déjà avec l\'e-mail ' . $profil['email'] . ' : connectez-vous avec votre mot de passe (ou avec Google).']);
        }

        if ($existant && ($existant->email_verified_at === null || $existant->isAdmin())) {
            // Pas de rattachement automatique (audit du 20/12/2026) :
            //  - e-mail du compte jamais vérifié : quelqu'un a pu créer ce compte avec l'adresse d'un autre et garder son mot de passe ;
            //  - compte administrateur : connexion par mot de passe uniquement.
            return redirect()->route('login')->withErrors(['email' => $existant->isAdmin()
                ? 'Ce compte se connecte uniquement avec son mot de passe.'
                : 'Un compte existe déjà avec cet e-mail : connectez-vous avec votre mot de passe (ou « Mot de passe oublié » pour le confirmer), puis Google pourra y être relié.']);
        }

        $request->session()->put('oauth_attente', $profil + [
            'provider' => $provider,
            'lier' => $existant?->id,
            'plan' => (int) ($ctx['plan'] ?? 0),
            'expire' => time() + self::TTL,
        ]);

        return redirect()->route('oauth.confirmer');
    }

    /** Page « Confirmer » : création du compte ou rattachement à un compte existant (même e-mail vérifié par Google). */
    public function confirmer(Request $request)
    {
        $p = $this->attente($request);
        if (! $p) {
            return redirect()->route('login')->withErrors(['email' => 'Vous avez attendu plus de 15 minutes : par sécurité, la confirmation a expiré. Rien n\'a été créé. Recommencez la connexion.']);
        }
        $connexion = ! empty($p['connexion']);
        $lie = $connexion ? User::find($p['connexion']) : ($p['lier'] ? User::find($p['lier']) : null);

        return response()->view('auth.oauth-confirm', [
            'p' => $p,
            'fournisseur' => ucfirst($p['provider']),
            'connexion' => $connexion && $lie,
            'compteLie' => $lie ? (string) ($lie->fullname ?: $lie->username) : null,
        ])->header('Cache-Control', 'no-store');
    }

    public function valider(Request $request)
    {
        $p = $this->attente($request);
        if (! $p) {
            return redirect()->route('login')->withErrors(['email' => 'Vous avez attendu plus de 15 minutes : par sécurité, la confirmation a expiré. Rien n\'a été créé. Recommencez la connexion.']);
        }
        if ($request->input('action') === 'annuler') {
            $request->session()->forget('oauth_attente');

            return redirect()->route($p['lier'] || ! empty($p['connexion']) ? 'login' : 'register')->with('status', ! empty($p['connexion']) ? 'Connexion annulée.' : 'Rien n\'a été créé ni modifié.');
        }
        $col = $p['provider'] . '_id';

        if (! empty($p['connexion'])) {
            $request->session()->forget('oauth_attente');
            $user = User::whereKey($p['connexion'])->where($col, $p['id'])->first();   // lien retiré entre-temps → refus
            if (! $user) {
                return redirect()->route('login')->withErrors(['email' => 'Vous avez attendu plus de 15 minutes : par sécurité, la confirmation a expiré. Rien n\'a été créé. Recommencez la connexion.']);
            }

            return $this->connecter($request, $user, 0, ! empty($p['inscription']) ? 'Vous aviez déjà un compte avec ce compte ' . ucfirst($p['provider']) . ' : vous êtes connecté.' : null);
        }

        if ($p['lier']) {
            $user = User::find($p['lier']);
            if (! $user || strtolower((string) $user->email) !== $p['email'] || ($user->$col && $user->$col !== $p['id'])
                || $user->email_verified_at === null || $user->isAdmin() || $p['provider'] !== 'google') {
                $request->session()->forget('oauth_attente');

                return redirect()->route('login')->withErrors(['email' => 'Rattachement impossible : connectez-vous avec votre mot de passe.']);
            }
            $ajout = [$col => $p['id']];
            if (trim((string) $user->avatar_url) === '' && $p['photo']) {   // photo montrée sur la page « Confirmer » ; jamais à la place d'une photo choisie
                $ajout['avatar_url'] = $p['photo'];
            }
            $user->forceFill($ajout)->save();
            $request->session()->forget('oauth_attente');

            return $this->connecter($request, $user, 0, 'Votre compte ' . ucfirst($p['provider']) . ' est maintenant relié : vous pourrez vous connecter en un clic.');
        }

        // Le nom reçu de Google ou Facebook suffit : il n'est demandé que s'il manque. Il se change ensuite dans les paramètres.
        $nom = trim(strip_tags((string) ($p['nom'] ?? '')));
        $data = $request->validate((mb_strlen($nom) >= 2 ? [] : ['fullname' => ['required', 'string', 'min:2', 'max:100']]) + [
            'cgu' => ['accepted'],
        ], [
            'fullname.required' => 'Indiquez votre nom.',
            'fullname.min' => 'Indiquez votre nom.',
            'cgu.accepted' => 'Acceptez les conditions d\'utilisation pour créer votre compte.',
        ]);
        if (User::where('email', $p['email'])->orWhere($col, $p['id'])->exists()) {
            $request->session()->forget('oauth_attente');

            return redirect()->route('login')->withErrors(['email' => 'Un compte existe déjà avec cet e-mail : connectez-vous.']);
        }

        $user = new User([
            'fullname' => Str::limit($data['fullname'] ?? null ? trim(strip_tags($data['fullname'])) : $nom, 100, ''),
            'email' => $p['email'],
            'username' => $this->pseudo($p['email']),
            'auth_method' => $p['provider'],
            $col => $p['id'],
            'avatar_url' => $p['photo'] ?: null,
            'plan' => \App\Services\Billing\PlanService::depart(),
            // Google garantit l'e-mail (email_verified) ; Facebook non : l'adresse sera confirmée par « Mot de passe oublié » (code par e-mail).
            'email_verified_at' => $p['provider'] === 'google' ? now() : null,
        ]);
        $user->role = User::ROLE_USER;
        $user->is_active = true;
        $user->is_blocked = false;
        $user->save();
        \App\Services\Payment\IntegritePaiements::scellerFormule((int) $user->id);
        $request->session()->forget('oauth_attente');

        return $this->connecter($request, $user, (int) $p['plan'], 'Bienvenue ! Votre compte est créé.');
    }

    /** Identité Google lue dans le jeton d'identité (reçu directement de Google en HTTPS avec la clé secrète). */
    private function profilGoogle(Request $request, array $ctx): array
    {
        $resp = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
            'client_id' => config('portfoliohub.oauth.google.client_id'),
            'client_secret' => config('portfoliohub.oauth.google.client_secret'),
            'code' => $request->query('code'),
            'redirect_uri' => route('oauth.callback', 'google'),
            'grant_type' => 'authorization_code',
            'code_verifier' => (string) ($ctx['verif'] ?? ''),
        ]);
        $jeton = (string) $resp->json('id_token', '');
        if (! $resp->successful() || $jeton === '') {
            throw new \RuntimeException('échange du code refusé (HTTP ' . $resp->status() . ' · ' . ($resp->json('error') ?? '') . ' ' . ($resp->json('error_description') ?? '') . ')');
        }
        $c = self::charge($jeton);
        $ok = in_array($c['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true)
            && ($c['aud'] ?? '') === config('portfoliohub.oauth.google.client_id')
            && (int) ($c['exp'] ?? 0) > time() - 60
            && hash_equals((string) $ctx['nonce'], (string) ($c['nonce'] ?? ''));
        if (! $ok) {
            throw new \RuntimeException('jeton d\'identité refusé (émetteur, destinataire, expiration ou nonce)', 403);
        }
        $email = strtolower((string) ($c['email'] ?? ''));
        $verifie = ($c['email_verified'] ?? false) === true || ($c['email_verified'] ?? '') === 'true';
        if (($c['sub'] ?? '') === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ! $verifie) {
            return ['erreur' => 'L\'adresse e-mail de ce compte Google n\'est pas encore vérifiée. Ouvrez l\'e-mail de confirmation envoyé par Google, ou inscrivez-vous avec votre adresse e-mail.'];
        }

        return ['id' => (string) $c['sub'], 'email' => $email, 'nom' => self::propre((string) ($c['name'] ?? '')) ?: Str::before($email, '@'), 'photo' => self::photo($c['picture'] ?? '')];
    }

    /** Identité Facebook : jeton vérifié par /debug_token, appels signés par appsecret_proof. */
    private function profilFacebook(Request $request): array
    {
        $v = $this->fbVersion();
        $id = (string) config('portfoliohub.oauth.facebook.client_id');
        $secret = (string) config('portfoliohub.oauth.facebook.client_secret');
        $resp = Http::timeout(10)->get("https://graph.facebook.com/$v/oauth/access_token", [
            'client_id' => $id, 'client_secret' => $secret,
            'redirect_uri' => route('oauth.callback', 'facebook'), 'code' => $request->query('code'),
        ]);
        $jeton = (string) $resp->json('access_token', '');
        if (! $resp->successful() || $jeton === '') {
            throw new \RuntimeException('échange du code refusé (HTTP ' . $resp->status() . ' · ' . ($resp->json('error.message') ?? '') . ')');
        }
        $dbg = Http::timeout(10)->get("https://graph.facebook.com/$v/debug_token", ['input_token' => $jeton, 'access_token' => $id . '|' . $secret])->json('data') ?? [];
        if (empty($dbg['is_valid']) || (string) ($dbg['app_id'] ?? '') !== $id || (string) ($dbg['user_id'] ?? '') === '') {
            throw new \RuntimeException('jeton Facebook non valide pour cette application', 403);
        }
        $preuve = hash_hmac('sha256', $jeton, $secret);
        $me = Http::timeout(10)->get("https://graph.facebook.com/$v/me", [
            'fields' => 'id,name,email,picture.type(large)', 'access_token' => $jeton, 'appsecret_proof' => $preuve,
        ])->json() ?? [];
        if ((string) ($me['id'] ?? '') !== (string) $dbg['user_id']) {
            throw new \RuntimeException('identifiant Facebook différent de celui du jeton', 403);
        }
        $email = strtolower((string) ($me['email'] ?? ''));
        // Personne déjà reliée : son identifiant Facebook suffit, même si elle ne partage plus son e-mail.
        $deja = ! filter_var($email, FILTER_VALIDATE_EMAIL) ? User::where('facebook_id', (string) $me['id'])->first() : null;
        if ($deja) {
            $email = strtolower((string) $deja->email);
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $perms = Http::timeout(10)->get("https://graph.facebook.com/$v/me/permissions", ['access_token' => $jeton, 'appsecret_proof' => $preuve])->json('data') ?? [];
            $refuse = collect($perms)->contains(fn ($p) => ($p['permission'] ?? '') === 'email' && ($p['status'] ?? '') === 'declined');

            return $refuse
                ? ['erreur' => 'Vous n\'avez pas autorisé Facebook à transmettre votre adresse e-mail. Elle est nécessaire : c\'est là que vous recevez vos codes et les réponses à vos candidatures. Rien n\'a été créé.', 'redemander' => true]
                : ['erreur' => 'Votre compte Facebook n\'a pas d\'adresse e-mail confirmée (il a sans doute été ouvert avec un numéro de téléphone). Elle est nécessaire pour créer votre compte ici. '
                    . 'Ajoutez une adresse à Facebook puis réessayez, ou inscrivez-vous avec votre e-mail ou avec Google. Rien n\'a été créé.', 'sans_email' => true];
        }

        return ['id' => (string) $me['id'], 'email' => $email, 'nom' => self::propre((string) ($me['name'] ?? '')) ?: Str::before($email, '@'), 'photo' => self::photo($me['picture']['data']['url'] ?? '')];
    }

    /** Connexion ; le travail d'un compte visiteur en cours (D-040) passe sur ce compte ; offre payante choisie à l'inscription → paiement. */
    private function connecter(Request $request, User $user, int $plan, ?string $message = null)
    {
        if ($user->is_blocked || ! $user->is_active) {
            return redirect()->route('blocked');
        }
        $visiteur = Auth::user();
        Auth::login($user, true);
        $request->session()->regenerate();
        if (Visiteur::is($visiteur) && $visiteur->id !== $user->id) {
            Visiteur::adopt($visiteur, $user);
        }
        if ($user->wasRecentlyCreated ? $suite = \App\Services\Billing\PlanService::suiteInscription($plan)
            : ($plan > 0 && (float) Abonnement::whereKey($plan)->value('prix') > 0 ? $suite = '/utilisateur/paiement/' . $plan : null)) {
            return redirect($suite)->with('status', $message);
        }

        return redirect(\App\Support\RedirectionApresConnexion::pour($request, $user))->with('status', $message);
    }

    /** Message pour la personne quand la panne vient du service ou de notre réglage ; le détail technique va dans le journal. */
    private function panne(string $nom): string
    {
        return "La connexion avec $nom a été refusée ou ne répond pas en ce moment. Ce n'est pas votre faute et rien n'a été créé. "
            . 'Réessayez dans quelques minutes, ou utilisez votre adresse e-mail. Si cela continue, écrivez au support.';
    }

    private function attente(Request $request): ?array
    {
        $p = $request->session()->get('oauth_attente');
        if (! is_array($p) || ($p['expire'] ?? 0) < time()) {
            $request->session()->forget('oauth_attente');

            return null;
        }

        return $p;
    }

    /** Charge utile d'un JWT (sans vérifier la signature : jeton reçu directement de Google, en HTTPS, avec la clé secrète). */
    public static function charge(string $jwt): array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return [];
        }
        $json = base64_decode(strtr($parts[1], '-_', '+/') . str_repeat('=', (4 - strlen($parts[1]) % 4) % 4), true);

        return is_string($json) ? (json_decode($json, true) ?: []) : [];
    }

    private static function propre(string $s): string
    {
        return Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($s)) ?? ''), 100, '');
    }

    /** Photo de profil : adresse https seulement (jamais javascript: ni http). */
    private static function photo(mixed $url): string
    {
        $url = is_string($url) ? trim($url) : '';

        return str_starts_with($url, 'https://') && strlen($url) <= 500 && filter_var($url, FILTER_VALIDATE_URL) ? $url : '';
    }

    private function pseudo(string $email): string
    {
        $base = substr(preg_replace('/[^a-z0-9_\-]/i', '', strtolower(Str::before($email, '@'))), 0, 15) ?: 'user';
        $nom = $base;
        $i = 1;
        while (User::where('username', $nom)->exists()) {
            $nom = $base . $i++;
        }

        return $nom;
    }

    private function fbVersion(): string
    {
        $v = (string) config('portfoliohub.oauth.facebook.version', 'v25.0');

        return preg_match('/^v\d{2}\.0$/', $v) === 1 ? $v : 'v25.0';
    }

    private function config(string $provider): void
    {
        abort_unless(in_array($provider, ['google', 'facebook'], true), 404);
        abort_unless(config("portfoliohub.oauth.$provider.client_id"), 404);
    }
}
