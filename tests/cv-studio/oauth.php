<?php
/**
 * Connexion / inscription Google et Facebook (20/12/2026, documentation officielle) : state, nonce, prompt, jeton d'identité vérifié,
 * Graph API maintenue, /debug_token, appsecret_proof, e-mail refusé, confirmation avant toute création ou rattachement.
 * Base SQLite en mémoire dédiée, fournisseurs simulés par Http::fake() : aucun appel réseau. Chargé par tests/cv-studio/run.php.
 */

use App\Http\Controllers\Auth\OAuthController;
use App\Models\User;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

group('Connexion Google / Facebook — documentation officielle et confirmation', function () {
    $root = dirname(__DIR__, 2);
    $oldDb = config('database.default');
    $oldOauth = config('portfoliohub.oauth');
    config(['database.connections.oauth' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false], 'database.default' => 'oauth']);
    DB::purge('oauth');
    config(['portfoliohub.oauth' => [
        'google' => ['client_id' => 'gid.apps.test', 'client_secret' => 'gsecret'],
        'facebook' => ['client_id' => '4242', 'client_secret' => 'fbsecret', 'version' => 'v25.0'],
    ]]);
    $reset = function () {
        app()->forgetInstance(Factory::class);
        Http::clearResolvedInstance(Factory::class);
    };
    // Requête avec session réelle (tableau), comme après les middlewares web.
    $session = app('session')->driver('array');
    $req = function (string $uri, array $q = [], string $method = 'GET', array $post = []) use ($session) {
        $r = Request::create($uri . ($q ? '?' . http_build_query($q) : ''), $method, $post);
        $r->setLaravelSession($session);
        app()->instance('request', $r);

        return $r;
    };
    $jwt = static fn (array $c) => 'x.' . rtrim(strtr(base64_encode(json_encode($c)), '+/', '-_'), '=') . '.s';
    $ctl = new OAuthController();
    try {
        (require $root . '/database/migrations/2026_11_07_000001_create_abonnements_table.php')->up();
        (require $root . '/database/migrations/2026_11_07_000030_create_users_table.php')->up();
        (require $root . '/database/migrations/2026_12_13_000006_users_visiteur.php')->up();
        (require $root . '/database/migrations/2026_12_26_000002_journal_securite.php')->up();
        \Illuminate\Support\Facades\Schema::table('users', fn ($t) => $t->string('remember_token', 100)->nullable());   // ajoutée en production par harden_schema
        DB::table('abonnements')->insert([['id' => 1, 'nom' => 'Gratuit', 'prix' => 0, 'duree_jours' => 30, 'nombre_portfolios_max' => 1], ['id' => 2, 'nom' => 'Pro', 'prix' => 3000, 'duree_jours' => 30, 'nombre_portfolios_max' => 1]]);

        // — Départ vers Google : state, nonce, choix du compte ; consentement redemandé à l'inscription
        $u = $ctl->redirect($req('/auth/google'), 'google')->getTargetUrl();
        parse_str((string) parse_url($u, PHP_URL_QUERY), $q);
        ok(str_starts_with($u, 'https://accounts.google.com/o/oauth2/v2/auth?') && $q['response_type'] === 'code' && $q['scope'] === 'openid email profile'
            && strlen($q['state']) === 40 && strlen($q['nonce']) === 40 && $q['prompt'] === 'select_account consent' && $q['code_challenge_method'] === 'S256' && strlen($q['code_challenge']) === 43, 'Google (connexion) : code, openid, state, nonce, PKCE, choix du compte puis écran de confirmation de Google');
        $u = $ctl->redirect($req('/auth/google', ['inscription' => 1, 'plan' => 2]), 'google')->getTargetUrl();
        parse_str((string) parse_url($u, PHP_URL_QUERY), $q);
        eq($q['prompt'], 'select_account consent', 'Google (inscription) : écran « Vous partagerez ces informations » de Google à chaque fois');
        $ctx = $session->get('oauth_google');
        eq([$ctx['inscription'], $ctx['plan']], [true, 2], 'inscription et offre choisie gardées pendant l\'aller-retour');

        // — Retour : refus, state faux
        $r = $ctl->callback($req('/auth/google/callback', ['error' => 'access_denied', 'state' => $q['state']]), 'google');
        ok(str_contains($r->getTargetUrl(), '/register') && str_contains((string) session('errors')?->first(), 'annulée'), 'refus chez Google → retour à l\'inscription, message « annulée »');
        $ctl->redirect($req('/auth/google'), 'google');
        $r = $ctl->callback($req('/auth/google/callback', ['state' => 'faux', 'code' => 'c']), 'google');
        ok(str_contains($r->getTargetUrl(), '/login') && User::count() === 0, 'state falsifié → refus, aucun compte');
        ok(DB::table('journal_securite')->where('type', 'connexion_falsifiee')->where('gravite', 2)->exists(), 'state falsifié → noté pour l\'administrateur');

        // — Jeton d'identité : nonce, audience, émetteur contrôlés
        $google = function (array $claims) use ($ctl, $req, $session, $reset, $jwt) {
            $reset();
            $u = $ctl->redirect($req('/auth/google', ['inscription' => 1, 'plan' => 2]), 'google')->getTargetUrl();
            parse_str((string) parse_url($u, PHP_URL_QUERY), $q);
            $claims += ['iss' => 'https://accounts.google.com', 'aud' => 'gid.apps.test', 'exp' => time() + 600, 'nonce' => $q['nonce'], 'sub' => '1100', 'email' => 'Awa@Exemple.com', 'email_verified' => true, 'name' => 'Awa Koné', 'picture' => 'https://lh3.googleusercontent.com/a/x'];
            Http::fake(['oauth2.googleapis.com/token' => Http::response(['access_token' => 't', 'id_token' => $jwt(array_filter($claims, fn ($v) => $v !== null))])]);

            return $ctl->callback($req('/auth/google/callback', ['state' => $q['state'], 'code' => 'code']), 'google');
        };
        foreach ([['nonce' => 'rejoue'], ['aud' => 'autre-appli'], ['iss' => 'https://pirate.example'], ['exp' => time() - 3600]] as $piege) {
            $r = $google($piege);
            ok(str_contains($r->getTargetUrl(), '/register') && ! $session->has('oauth_attente'), 'jeton d\'identité refusé : ' . array_key_first($piege) . ' incorrect');
        }
        $r = $google(['email_verified' => false]);
        ok(! $session->has('oauth_attente') && str_contains((string) session('errors')?->first(), 'vérifiée'), 'e-mail non vérifié par Google → refus');

        // — Nouveau compte : page de confirmation, rien n'est créé avant
        $r = $google([]);
        ok(str_ends_with($r->getTargetUrl(), '/auth/confirmer') && User::count() === 0, 'Google : nouvelle personne → page « Confirmer », aucun compte créé avant l\'accord');
        $p = $session->get('oauth_attente');
        eq([$p['id'], $p['email'], $p['nom'], $p['plan'], $p['lier']], ['1100', 'awa@exemple.com', 'Awa Koné', 2, null], 'profil en attente : sub (pas l\'e-mail) comme identifiant, e-mail en minuscules, offre');
        $page = $ctl->confirmer($req('/auth/confirmer'))->getContent();
        ok(str_contains($page, 'Créer votre compte') && str_contains($page, 'awa@exemple.com') && str_contains($page, 'name="cgu"') && str_contains($page, 'value="annuler"'), 'page Confirmer : e-mail, conditions d\'utilisation, Annuler');
        ok(str_contains($page, 'Awa Koné') && ! str_contains($page, 'name="fullname"'), 'nom reçu de Google : montré, jamais redemandé');
        $vide = view('auth.oauth-confirm', ['p' => ['provider' => 'facebook', 'nom' => '', 'email' => 'x@exemple.com', 'photo' => ''], 'fournisseur' => 'Facebook', 'connexion' => false, 'compteLie' => null])->render();
        ok(str_contains($vide, 'name="fullname"'), 'nom absent : seul cas où il est demandé');
        try {
            $ctl->valider($req('/auth/confirmer', [], 'POST', ['action' => 'confirmer', 'fullname' => 'Awa Koné']));
            ok(false, 'sans accord aux conditions : refus');
        } catch (\Illuminate\Validation\ValidationException $e) {
            ok(isset($e->errors()['cgu']) && User::count() === 0, 'sans accord aux conditions d\'utilisation : refus, aucun compte');
        }
        $r = $ctl->valider($req('/auth/confirmer', [], 'POST', ['action' => 'confirmer', 'fullname' => 'Nom Inventé', 'cgu' => '1']));
        $awa = User::where('email', 'awa@exemple.com')->first();
        ok($awa && $awa->google_id === '1100' && $awa->auth_method === 'google' && $awa->fullname === 'Awa Koné' && $awa->email_verified_at !== null && (int) $awa->role === User::ROLE_USER,
            'compte créé après confirmation : identifiant Google, nom de Google (jamais celui du formulaire), e-mail vérifié, rôle utilisateur');
        eq($awa->avatar_url, 'https://lh3.googleusercontent.com/a/x', 'compte créé avec Google : photo Google reprise');
        ok(str_ends_with($r->getTargetUrl(), '/utilisateur/paiement/2') && Auth::id() === $awa->id && ! $session->has('oauth_attente'), 'offre payante choisie → paiement, personne connectée');
        Auth::logout();

        // — Déjà reliée : confirmée sur l'écran de Google → connexion, sans deuxième confirmation (D-070)
        $r = $google([]);
        ok(! str_contains($r->getTargetUrl(), '/auth/confirmer') && Auth::id() === $awa->id && User::count() === 1, 'personne déjà reliée, confirmée chez Google → connectée');
        ok(str_contains((string) session('status'), 'déjà un compte'), 'inscription avec un compte Google déjà inscrit → message « vous aviez déjà un compte »');
        Auth::logout();
        DB::table('users')->where('id', $awa->id)->update(['is_blocked' => 1]);
        $r = $google([]);
        ok(Auth::guest() && ! $session->has('oauth_attente') && ! str_contains($r->getTargetUrl(), 'confirmer'), 'compte bloqué → jamais connecté par Google');
        DB::table('users')->where('id', $awa->id)->update(['is_blocked' => 0]);
        $envoi = collect(Http::recorded())->map(fn ($x) => $x[0]->data())->last();
        ok(strlen((string) ($envoi['code_verifier'] ?? '')) === 64, 'PKCE : code de retour lié à la session');

        // — Compte existant (inscription par e-mail) : rattachement seulement après confirmation
        DB::table('users')->insert(['fullname' => 'Moussa', 'email' => 'moussa@exemple.com', 'username' => 'moussa', 'password' => 'x', 'auth_method' => 'form', 'email_verified_at' => null, 'role' => 0, 'is_active' => 1, 'is_blocked' => 0, 'plan' => 1]);
        // Audit du 20/12/2026 : jamais de rattachement à un e-mail non vérifié ni à un compte administrateur
        $r = $google(['sub' => '2200', 'email' => 'moussa@exemple.com']);
        ok(str_ends_with($r->getTargetUrl(), '/login') && ! $session->has('oauth_attente') && User::where('email', 'moussa@exemple.com')->value('google_id') === null, 'e-mail du compte jamais vérifié → rattachement refusé');
        DB::table('users')->where('email', 'moussa@exemple.com')->update(['email_verified_at' => now(), 'role' => User::ROLE_ADMIN]);
        $r = $google(['sub' => '2200', 'email' => 'moussa@exemple.com']);
        ok(str_ends_with($r->getTargetUrl(), '/login') && ! $session->has('oauth_attente'), 'compte administrateur → rattachement refusé');
        DB::table('users')->where('email', 'moussa@exemple.com')->update(['role' => User::ROLE_USER]);
        $r = $google(['sub' => '2200', 'email' => 'moussa@exemple.com']);
        $page = $ctl->confirmer($req('/auth/confirmer'))->getContent();
        ok(str_ends_with($r->getTargetUrl(), '/auth/confirmer') && str_contains($page, 'Relier votre compte Google') && User::where('email', 'moussa@exemple.com')->value('google_id') === null,
            'même e-mail qu\'un compte existant → « Relier votre compte », rien de modifié avant l\'accord');
        $r = $ctl->valider($req('/auth/confirmer', [], 'POST', ['action' => 'annuler']));
        ok(User::where('email', 'moussa@exemple.com')->value('google_id') === null && ! $session->has('oauth_attente'), 'Annuler → rien de relié');
        $google(['sub' => '2200', 'email' => 'moussa@exemple.com']);
        $ctl->valider($req('/auth/confirmer', [], 'POST', ['action' => 'confirmer']));
        ok(User::where('email', 'moussa@exemple.com')->value('google_id') === '2200' && User::count() === 2, 'Relier → compte existant relié, aucun doublon');
        eq(User::where('email', 'moussa@exemple.com')->value('avatar_url'), 'https://lh3.googleusercontent.com/a/x', 'Relier → un compte sans photo reçoit la photo Google');
        Auth::logout();
        DB::table('users')->where('email', 'moussa@exemple.com')->update(['avatar_url' => null]);
        $google(['sub' => '2200', 'email' => 'moussa@exemple.com']);
        eq(User::where('email', 'moussa@exemple.com')->value('avatar_url'), null, 'photo retirée ensuite par la personne → jamais remise à la connexion');
        Auth::logout();
        DB::table('users')->where('email', 'moussa@exemple.com')->update(['google_id' => null, 'avatar_url' => '/uploads/avatars/moi.jpg']);
        $google(['sub' => '2200', 'email' => 'moussa@exemple.com']);
        $ctl->valider($req('/auth/confirmer', [], 'POST', ['action' => 'confirmer']));
        eq(User::where('email', 'moussa@exemple.com')->value('avatar_url'), '/uploads/avatars/moi.jpg', 'Relier → une photo choisie par la personne n\'est jamais remplacée');
        Auth::logout();
        // — Vol de compte préparé à l'avance : le pirate relie SES comptes Google et Facebook, inscrit l'e-mail d'une victime (« non confirmé »), puis attend
        $recuperer = function (?string $confirme) use ($req, $session) {
            DB::table('users')->where('email', 'moussa@exemple.com')->update(['google_id' => '6660', 'facebook_id' => '6661', 'email_verified_at' => $confirme,
                'reset_token' => 'x', 'reset_token_expires_at' => now()->addMinutes(5)]);
            $session->put('pending_reset', ['email' => 'moussa@exemple.com', 'verified' => true]);
            $mdp = 'Nouveau-Secret-2026';
            (new \App\Http\Controllers\Auth\PasswordResetController())->reset($req('/reset-password', [], 'POST', ['password' => $mdp, 'password_confirmation' => $mdp]));

            return User::where('email', 'moussa@exemple.com')->first(['google_id', 'facebook_id'])->only(['google_id', 'facebook_id']);
        };
        eq($recuperer(null), ['google_id' => null, 'facebook_id' => null], 'mot de passe oublié sur une adresse jamais confirmée → liens Google et Facebook du pirate coupés');
        $google(['sub' => '6660', 'email' => 'pirate@exemple.com']);
        ok(Auth::guest(), 'le Google du pirate n\'ouvre plus le compte récupéré');
        $session->forget('oauth_attente');
        eq($recuperer((string) now()), ['google_id' => '6660', 'facebook_id' => '6661'], 'mot de passe oublié sur une adresse confirmée → liens de la personne gardés');
        DB::table('users')->where('email', 'moussa@exemple.com')->update(['google_id' => '2200', 'facebook_id' => null]);
        $session->put('oauth_attente', ['provider' => 'google', 'id' => '9', 'email' => 'x@exemple.com', 'nom' => 'X', 'photo' => '', 'lier' => null, 'plan' => 0, 'expire' => time() - 1]);
        ok(str_contains($ctl->confirmer($req('/auth/confirmer'))->getTargetUrl(), '/login'), 'confirmation expirée → retour à la connexion');

        // — Mot de passe oublié : un compte Google n'a pas de mot de passe, il reçoit quand même le code (27/12/2026)
        DB::table('users')->where('email', 'moussa@exemple.com')->update(['password' => null, 'reset_token' => null, 'reset_token_expires_at' => null]);
        $oubli = fn (string $e) => (new \App\Http\Controllers\Auth\PasswordResetController())->forgot($req('/forgot-password', [], 'POST', ['email' => $e]))->getTargetUrl();
        $a = $oubli('moussa@exemple.com');
        ok(User::where('email', 'moussa@exemple.com')->value('reset_token') !== null, 'mot de passe oublié sur un compte Google → un code est créé');
        eq($oubli('personne@exemple.com'), $a, 'adresse sans compte → même réponse, rien ne dit si le compte existe');
        $session->forget('pending_reset');

        // — Facebook : version maintenue, debug_token, appsecret_proof, e-mail refusé
        $reset();
        $u = $ctl->redirect($req('/auth/facebook', ['redemander' => 1]), 'facebook')->getTargetUrl();
        parse_str((string) parse_url($u, PHP_URL_QUERY), $q);
        ok(str_starts_with($u, 'https://www.facebook.com/v25.0/dialog/oauth?') && ! str_contains($u, 'v19.0') && $q['auth_type'] === 'rerequest' && $q['scope'] === 'email,public_profile',
            'Facebook : Graph API v25.0 (v19.0 fermée le 21/05/2026), e-mail redemandé avec auth_type=rerequest');
        $facebook = function (array $me, array $dbg = [], array $perms = []) use ($ctl, $req, $reset) {
            $reset();
            $u = $ctl->redirect($req('/auth/facebook'), 'facebook')->getTargetUrl();
            parse_str((string) parse_url($u, PHP_URL_QUERY), $q);
            Http::fake([
                'graph.facebook.com/v25.0/oauth/access_token*' => Http::response(['access_token' => 'fbtok', 'token_type' => 'bearer']),
                'graph.facebook.com/v25.0/debug_token*' => Http::response(['data' => $dbg + ['is_valid' => true, 'app_id' => '4242', 'user_id' => '77']]),
                'graph.facebook.com/v25.0/me/permissions*' => Http::response(['data' => $perms]),
                'graph.facebook.com/v25.0/me*' => Http::response($me + ['id' => '77', 'name' => 'Fatou Diop']),
            ]);

            return $ctl->callback($req('/auth/facebook/callback', ['state' => $q['state'], 'code' => 'c']), 'facebook');
        };
        $facebook(['email' => 'fatou@exemple.com'], ['app_id' => '9999']);
        ok(! $session->has('oauth_attente') && str_contains((string) session('errors')?->first(), 'refusée'), 'jeton Facebook d\'une autre application → refus');
        $facebook([], [], [['permission' => 'email', 'status' => 'declined']]);
        ok(session('oauth_redemander') === true && str_contains((string) session('errors')?->first(), 'adresse e-mail'), 'e-mail refusé sur Facebook → message et bouton pour le redemander');
        $facebook([], [], [['permission' => 'email', 'status' => 'granted']]);
        ok(str_contains((string) session('errors')?->first(), 'pas d\'adresse e-mail') && ! session('oauth_redemander') && session('oauth_sans_email') === true, 'compte Facebook sans e-mail → raison expliquée, et comment en ajouter une');
        ok(! $session->has('oauth_attente') && User::where('facebook_id', '77')->doesntExist(), 'compte Facebook sans e-mail → rien n\'est créé');
        foreach (['login', 'register'] as $page) {
            $session->flash('oauth_sans_email', true);
            ok(str_contains((string) file_get_contents(dirname(__DIR__, 2) . "/resources/views/auth/$page.php"), '_oauth-aide.php'), "page $page : aide affichée sous le message");
        }
        ob_start(); include dirname(__DIR__, 2) . '/resources/views/auth/_oauth-aide.php'; $aide = (string) ob_get_clean();
        ok(str_contains($aide, 'accountscenter.facebook.com') && str_contains($aide, '/auth/facebook?redemander=1'), 'aide : ajouter une adresse à Facebook, puis réessayer');
        $session->forget('oauth_sans_email');
        $session->put('oauth_facebook', ['state' => 'z', 'inscription' => true]);
        $ctl->callback($req('/auth/facebook/callback', ['state' => 'z', 'error' => 'server_error']), 'facebook');
        ok(str_contains((string) session('errors')?->first(), 'pas votre faute') && ! str_contains((string) session('errors')?->first(), 'annulée'), 'panne chez Facebook → jamais annoncée comme une annulation');
        $r = $facebook(['email' => 'moussa@exemple.com']);
        ok(str_contains($r->getTargetUrl(), '/login') && ! $session->has('oauth_attente'), 'Facebook avec l\'e-mail d\'un compte existant → jamais relié automatiquement');
        $r = $facebook(['email' => 'fatou@exemple.com']);
        ok(str_ends_with($r->getTargetUrl(), '/auth/confirmer') && $session->get('oauth_attente.id') === '77', 'Facebook : nouvelle personne → page « Confirmer »');
        DB::table('users')->where('id', $awa->id)->update(['facebook_id' => '77']);
        $r = $facebook([], [], [['permission' => 'email', 'status' => 'declined']]);
        ok(str_ends_with($r->getTargetUrl(), '/auth/confirmer') && $session->get('oauth_attente.connexion') === $awa->id, 'personne déjà reliée à Facebook sans e-mail partagé → peut quand même se connecter');
        $page = $ctl->confirmer($req('/auth/confirmer'))->getContent();
        ok(Auth::guest() && str_contains($page, 'Confirmer la connexion') && str_contains($page, 'Changer de compte Facebook') && ! str_contains($page, 'name="cgu"'), 'Facebook : page « Confirmer la connexion », pas encore connectée');
        $ctl->valider($req('/auth/confirmer', [], 'POST', ['action' => 'annuler']));
        ok(Auth::guest() && ! $session->has('oauth_attente'), 'Facebook : Annuler → aucune connexion');
        $facebook(['email' => 'fatou@exemple.com']);
        DB::table('users')->where('id', $awa->id)->update(['facebook_id' => null]);
        $ctl->valider($req('/auth/confirmer', [], 'POST', ['action' => 'confirmer']));
        ok(Auth::guest(), 'compte Facebook délié entre-temps → connexion refusée');
        DB::table('users')->where('id', $awa->id)->update(['facebook_id' => '77']);
        $facebook(['email' => 'fatou@exemple.com']);
        $ctl->valider($req('/auth/confirmer', [], 'POST', ['action' => 'confirmer']));
        ok(Auth::id() === $awa->id, 'Facebook : Me connecter → connectée');
        Auth::logout();
        $u = $ctl->redirect($req('/auth/facebook', ['autre' => 1]), 'facebook')->getTargetUrl();
        ok(str_contains($u, 'auth_type=reauthenticate'), 'Changer de compte → Facebook redemande l\'identification');
        $envoyes = collect(Http::recorded())->map(fn ($x) => $x[0]->url());
        ok($envoyes->contains(fn ($x) => str_contains($x, '/me?') && str_contains($x, 'appsecret_proof=' . hash_hmac('sha256', 'fbtok', 'fbsecret'))), 'appels à la Graph API signés par appsecret_proof');
        ok($envoyes->every(fn ($x) => ! str_contains($x, 'v19.0')), 'aucun appel à la version v19.0 fermée');

        // — Charge utile d'un JWT malformé
        eq([OAuthController::charge('pas-un-jwt'), OAuthController::charge('a.!!!.c')], [[], []], 'jeton malformé → aucune donnée');
        $src = file_get_contents($root . '/resources/views/auth/register.php');
        ok(substr_count($src, 'inscription=1') >= 2, 'boutons de la page d\'inscription : Google et Facebook en mode inscription');
    } finally {
        Auth::logout();
        $reset();
        config(['database.default' => $oldDb, 'portfoliohub.oauth' => $oldOauth]);
    }
});
