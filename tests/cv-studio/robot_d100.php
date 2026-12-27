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
        ok(V::accepte(null, null), 'Cloudflare en panne → on peut se connecter');
        $fake(fn () => throw new Illuminate\Http\Client\ConnectionException('délai dépassé'));
        ok(V::accepte(null, null), 'Cloudflare injoignable → on peut se connecter');
        $fake(Http::response(['success' => false, 'error-codes' => ['invalid-input-secret']], 400));
        ok(V::accepte('jeton', null), 'mauvaise clé secrète → personne n\'est enfermé dehors');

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
