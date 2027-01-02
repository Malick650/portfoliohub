<?php
/** D-100 — Case « Je ne suis pas un robot » (Cloudflare Turnstile). Réponses de Cloudflare simulées, aucun appel réseau. Chargé par run.php. */

use App\Http\Middleware\AntiRobot;
use App\Http\Middleware\SecurityHeaders;
use App\Support\VerificationRobot as V;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

group('D-100 — Vérification Cloudflare des pages de connexion', function () {
    $avant = config('portfoliohub.turnstile');
    $fake = function (mixed $reponse) {
        app()->forgetInstance(Factory::class);
        Http::clearResolvedInstance(Factory::class);
        Http::preventStrayRequests();
        Http::fake(['challenges.cloudflare.com/*' => $reponse]);
    };
    $csp = fn (string $u) => (string) (new SecurityHeaders)->handle(Request::create($u), fn () => new Illuminate\Http\Response('ok'))->headers->get('Content-Security-Policy');
    try {
        $fake(Http::response(['success' => false]));
        foreach ([['site_key' => null, 'secret_key' => null], ['site_key' => 'site', 'secret_key' => ''], ['site_key' => '', 'secret_key' => 'SECRET']] as $c) {
            config(['portfoliohub.turnstile' => $c]);
            ok(V::case('connexion') === '' && V::accepte(null, '1.2.3.4') && ! str_contains($csp('/login'), 'cloudflare'), 'une clé manque → ni case, ni contrôle, ni script extérieur');
        }
        eq(Http::recorded()->count(), 0, 'sans clés : Cloudflare jamais appelé');

        config(['portfoliohub.turnstile' => ['site_key' => 'site"><b>', 'secret_key' => 'SECRET']]);
        $h = V::case('connexion');
        ok(str_contains($h, 'data-action="connexion"') && ! str_contains($h, 'SECRET') && ! str_contains($h, '"><b>'), 'case affichée, clé secrète jamais dans la page');
        foreach (['/login', '/register', '/forgot-password'] as $u) {
            eq(substr_count($csp($u), V::HOTE), 2, "$u : Cloudflare autorisé (script et cadre)");
        }
        foreach (['/', '/admin', '/utilisateur/dashboard', '/login/autre', '/reset-password'] as $u) {
            ok(! str_contains($csp($u), 'cloudflare'), "$u : aucun script extérieur");
        }

        $fake(Http::response(['success' => true]));
        ok(V::accepte('jeton', '1.2.3.4'), 'réponse validée → passe');
        $d = Http::recorded()[0][0]->data();
        eq([$d['secret'], $d['response'], $d['remoteip']], ['SECRET', 'jeton', '1.2.3.4'], 'réponse, clé et adresse envoyées à Cloudflare');
        $fake(Http::response(['success' => false, 'error-codes' => ['timeout-or-duplicate']]));
        ok(! V::accepte('jeton', null), 'réponse déjà utilisée ou expirée → refus');
        $fake(Http::response(['success' => false, 'error-codes' => ['missing-input-response']]));
        ok(! V::accepte(null, null) && ! V::accepte(['x'], null) && ! V::accepte(str_repeat('a', 5000), null), 'case absente, liste ou texte démesuré → refus');
        eq(Http::recorded()->map(fn ($x) => $x[0]->data()['response'])->unique()->values()->all(), [''], 'valeurs anormales jamais transmises');
        $fake(Http::response(['success' => 'true']));
        ok(! V::accepte('jeton', null), 'seul un vrai « oui » de Cloudflare compte');

        $fake(Http::response('panne', 503));
        ok(! V::accepte(null, null), 'Cloudflare en panne → la case du site est demandée (D-166)');
        $fake(fn () => throw new Illuminate\Http\Client\ConnectionException('délai dépassé'));
        ok(! V::accepte(null, null), 'Cloudflare injoignable → la case du site est demandée (D-166)');
        $fake(Http::response(['success' => false, 'error-codes' => ['invalid-input-secret']], 400));
        ok(! V::accepte('jeton', null), 'mauvaise clé secrète → la case du site est demandée, personne ne passe sans contrôle');

        $fake(Http::response(['success' => false, 'error-codes' => ['missing-input-response']]));
        $passe = false;
        $err = null;
        try {
            (new AntiRobot)->handle(Request::create('/login', 'POST', ['email' => 'a@exemple.com']), function () use (&$passe) { $passe = true; });
        } catch (Illuminate\Validation\ValidationException $e) {
            $err = $e->errors()['email'][0] ?? null;
        }
        ok(! $passe && str_contains((string) $err, 'pas un robot'), 'formulaire refusé avant tout traitement, message clair');
        foreach (['login.store', 'register.store', 'password.forgot.store'] as $n) {
            $m = app('router')->getRoutes()->getByName($n)->gatherMiddleware();
            $i = array_search('anti.robot', $m, true);
            ok($i !== false && str_starts_with((string) $m[$i - 1], 'throttle:'), "$n : contrôle placé après la limite d'essais");
        }
    } finally {
        app()->forgetInstance(Factory::class);
        Http::clearResolvedInstance(Factory::class);
        config(['portfoliohub.turnstile' => $avant]);
    }
});

group('D-110 — Case du site quand celle de Cloudflare ne peut pas servir', function () {
    $avant = config('portfoliohub.turnstile');
    $resoudre = function (string $d): string {
        for ($n = 0; ! V::resout($d, (string) $n); $n++);

        return $d . ':' . $n;
    };
    try {
        config(['portfoliohub.turnstile' => ['site_key' => 'site', 'secret_key' => 'SECRET']]);
        app()->forgetInstance(Factory::class);
        Http::clearResolvedInstance(Factory::class);
        Http::preventStrayRequests();
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false, 'error-codes' => ['missing-input-response']])]);
        $bon = $resoudre(V::defi(time() - 10));
        ok(V::accepte(null, '1.2.3.4', $bon), 'défi résolu → passe sans Cloudflare');
        eq(Http::recorded()->count(), 0, 'Cloudflare pas interrogé');
        ok(V::accepte(null, '1.2.3.4', $bon), 'double clic : même réponse, même adresse, dans la minute → passe');
        ok(! V::accepte(null, '5.6.7.8', $bon), 'réponse copiée vers une autre adresse → refus');
        Illuminate\Support\Carbon::setTestNow(now()->addSeconds(61));
        ok(! V::accepte(null, '1.2.3.4', $bon), 'même réponse une minute plus tard → refus');
        Illuminate\Support\Carbon::setTestNow();
        ok(! V::accepte(null, null, $resoudre(V::defi())), 'réponse immédiate (robot) → refus');
        ok(! V::accepte(null, null, $resoudre(V::defi(time() - 90000))), 'défi de plus de 24 h → refus');
        $d = V::defi(time() - 10);
        for ($n = 0; V::resout($d, (string) $n); $n++);
        ok(! V::accepte(null, null, "$d:$n"), 'calcul non fait → refus');
        $faux = (time() - 10) . '-' . bin2hex(random_bytes(12)) . '-' . str_repeat('a', 40);
        ok(! V::accepte(null, null, $resoudre($faux)), 'défi fabriqué, non signé par nous → refus');
        $change = preg_replace_callback('/^\d+/', fn ($m) => (string) ($m[0] - 5), V::defi());
        ok(! V::accepte(null, null, $resoudre($change)), 'date du défi modifiée → refus');
        foreach ([['x'], '', 'abc', str_repeat('9', 9000), $bon . "\n"] as $v) {
            ok(! V::accepte(null, null, $v), 'valeur anormale → refus');
        }
        session()->forget('robot_secours');   // laissé par le groupe D-100
        $h = V::case('inscription');
        ok(str_contains($h, "'error-callback'") && str_contains($h, "retry:'never'") && ! str_contains($h, 'data-secours'), 'une erreur de Cloudflare fait passer à la case du site');
        try {
            (new AntiRobot)->handle(Request::create('/register', 'POST'), fn () => null);
        } catch (Illuminate\Validation\ValidationException) {
        }
        ok(str_contains(V::case('inscription'), 'data-secours="1"'), 'après un refus, la case du site est proposée tout de suite');
        session()->forget('robot_secours');
    } finally {
        Illuminate\Support\Carbon::setTestNow();
        app()->forgetInstance(Factory::class);
        Http::clearResolvedInstance(Factory::class);
        config(['portfoliohub.turnstile' => $avant]);
    }
});

group('D-167 — Case avant Google et Facebook, réponses non réutilisables', function () {
    $avant = config('portfoliohub.turnstile');
    $rep = ['success' => true, 'action' => 'connexion', 'hostname' => 'jobespace.test'];
    $poser = function (array $r) { app()->forgetInstance(Factory::class); Http::clearResolvedInstance(Factory::class); Http::preventStrayRequests(); Http::fake(['challenges.cloudflare.com/*' => Http::response($r)]); };
    try {
        config(['portfoliohub.turnstile' => ['site_key' => 'site', 'secret_key' => 'SECRET']]);
        $poser($rep);
        ok(V::accepte('j1', '9.9.9.1', null, 'a|mdp1', ['connexion'], 'jobespace.test'), 'réponse de la bonne page → passe');
        $poser(['success' => false, 'error-codes' => ['timeout-or-duplicate']]);
        ok(V::accepte('j1', '9.9.9.1', null, 'a|mdp1', ['connexion'], 'jobespace.test'), 'double clic, même envoi → passe');
        ok(! V::accepte('j1', '9.9.9.1', null, 'a|mdp2', ['connexion'], 'jobespace.test'), 'même réponse avec un autre mot de passe → refus');
        $poser(['action' => 'inscription'] + $rep);
        ok(! V::accepte('j2', '9.9.9.1', null, '', ['connexion'], 'jobespace.test'), 'réponse prise sur une autre page → refus');
        $poser(['hostname' => 'pirate.test'] + $rep);
        ok(! V::accepte('j3', '9.9.9.1', null, '', ['connexion'], 'jobespace.test'), 'réponse prise sur un autre site → refus');

        $poser(['success' => false, 'error-codes' => ['missing-input-response']]);
        $ouvert = false;
        $suite = function () use (&$ouvert) { $ouvert = true; return response('ok'); };
        session()->forget('oauth_attente');
        $r = (new AntiRobot)->handle(Request::create('/auth/google', 'GET', ['inscription' => 1, 'plan' => 2]), $suite);
        ok(! $ouvert && str_contains($r->getTargetUrl(), '/register?plan=2'), 'lien Google ouvert directement → retour à la case, plan gardé');
        try {
            (new AntiRobot)->handle(Request::create('/auth/facebook', 'POST'), $suite);
        } catch (Illuminate\Validation\ValidationException) {
        }
        ok(! $ouvert, 'Facebook sans réponse → jamais ouvert');
        foreach (['oauth.redirect', 'oauth.demarrer', 'login.store', 'register.store', 'password.forgot.store'] as $n) {
            ok(in_array('anti.robot', app('router')->getRoutes()->getByName($n)->gatherMiddleware(), true), $n . ' : case contrôlée par le serveur');
        }
        for ($i = 0; $i < 40; $i++) {
            Illuminate\Support\Facades\RateLimiter::hit('robot:secours:9.9.9.2', 600);
        }
        $d = V::defi(time() - 10);
        for ($n = 0; ! V::resout($d, (string) $n); $n++);
        ok(! V::accepte(null, '9.9.9.2', "$d:$n"), 'case du site utilisée en série depuis une adresse → Cloudflare seul compte');
    } finally {
        session()->forget('robot_secours');
        app()->forgetInstance(Factory::class);
        Http::clearResolvedInstance(Factory::class);
        config(['portfoliohub.turnstile' => $avant]);
    }
});
