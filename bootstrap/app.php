<?php

use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureAdminPermission;
use App\Http\Middleware\EnsureDatabaseHealthy;
use App\Http\Middleware\ForceHttps;
use App\Http\Middleware\InjectLiveScript;
use App\Http\Middleware\MaintenanceMode;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Hébergement derrière proxy (alwaysdata) : IP et https réels. Restreindre TRUSTED_PROXIES en production si connu.
        // X-Forwarded-Host n'est PAS accepté : un visiteur pouvait faire écrire un autre domaine dans les liens et redirections (D-067).
        $middleware->trustProxies(at: env('TRUSTED_PROXIES', '*'), headers: (is_file(dirname(__DIR__) . '/storage/framework/adresse-directe') ? 0 : Request::HEADER_X_FORWARDED_FOR)   // réglé seul par Relais (D-096)
            | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO);
        // Derrière Cloudflare : la vraie adresse du visiteur, avant tout le reste (D-111).
        $middleware->prepend(\App\Http\Middleware\AdresseCloudflare::class);
        // Aucune redirection vers une adresse que nous n'avons pas prévue (D-072).
        $middleware->append(\App\Http\Middleware\RedirectionsSures::class);
        // Adresses bloquées depuis le centre de commandement : arrêtées ici (D-095).
        $middleware->append(\App\Http\Middleware\AdresseBloquee::class);
        // Données illisibles ou démesurées : refusées avant tout traitement (D-067).
        $middleware->append(\App\Http\Middleware\EntreesPropres::class);
        // Mot de passe changé : toutes les autres connexions du compte sont coupées (D-067).
        $middleware->authenticateSessions();

        $middleware->web(prepend: [\App\Http\Middleware\Referencer::class, ForceHttps::class, EnsureDatabaseHealthy::class]);
        $middleware->web(append: [InjectLiveScript::class, SecurityHeaders::class, EnsureAccountActive::class, \App\Http\Middleware\DoubleVerification::class, MaintenanceMode::class, \App\Http\Middleware\SuiviTrafic::class]);

        $middleware->alias([
            'throttle' => \App\Http\Middleware\LimiteParAction::class,   // un compteur par action, pas un seul pour tout le site (D-091)
            'admin' => EnsureAdmin::class,
            'can.admin' => EnsureAdminPermission::class,
            'active' => EnsureAccountActive::class,
            // Comptes visiteurs (D-040) : ouverture sans inscription, limites, pages de connexion ouvertes aux visiteurs
            'visiteur' => \App\Http\Middleware\StartVisitor::class,
            'visiteur.limites' => \App\Http\Middleware\VisitorLimits::class,
            'plan.droit' => \App\Http\Middleware\PlanDroit::class,   // droits du plan d'abonnement (D-047)
            'guest' => \App\Http\Middleware\RedirectIfRealUser::class,
            'une.a.la.fois' => \App\Http\Middleware\UneALaFois::class,   // actions comptées : l'une après l'autre (D-096)
            'anti.robot' => \App\Http\Middleware\AntiRobot::class,   // case Cloudflare des pages de connexion (D-100)
            'anti.doublon' => \App\Http\Middleware\AntiDoublon::class,   // une même création envoyée deux fois n'est faite qu'une fois (D-060)
        ]);

        // Webhooks de paiement : authentifiés par signature HMAC, pas par jeton CSRF.
        $middleware->validateCsrfTokens(except: ['webhooks/*', 'api/portfolio/*', 'interne/*', 'api/mesure', 'api/application', 'desinscription/*']);   // interne/* : pont WhatsApp local, signé HMAC (§ 12.3)

        // Laravel range « auth » avant les middlewares sans priorité : « visiteur » doit passer juste avant lui (D-040).
        $middleware->prependToPriorityList(\Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class, \App\Http\Middleware\StartVisitor::class);
        // droits du plan (D-047) : après l'authentification, AVANT la limite de débit (un refus du plan ne consomme pas la limite)
        $middleware->appendToPriorityList(\Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class, \App\Http\Middleware\PlanDroit::class);
        // l'une après l'autre (D-096) : AVANT le contrôle du plan, qui compte les documents déjà créés
        $middleware->appendToPriorityList(\Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class, \App\Http\Middleware\UneALaFois::class);

        $middleware->redirectGuestsTo(fn () => route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Erreurs regroupées pour le centre de commandement (D-095) ; le journal habituel continue.
        $exceptions->report(function (\Throwable $e): void {
            \App\Services\Commande\Mesures::exception($e);
        });
        // Trop de requêtes : message en français, jamais « Too Many Attempts. ».
        $exceptions->render(function (\Illuminate\Http\Exceptions\ThrottleRequestsException $e, \Illuminate\Http\Request $request) {
            \App\Services\JournalSecurite::noter('trop_de_requetes', $request->is('login', 'verify-reset', 'verify-email', 'reset-password') ? 3 : 2,
                (string) rescue(static fn () => \App\Services\Commande\EssaisConnexion::limite($request), '', false));
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => 'Beaucoup de demandes en peu de temps. Patientez une minute, puis réessayez.'], 429, $e->getHeaders());
            }
        });
        // Une liste envoyée à la place d'un texte (outil d'attaque) : refus propre, jamais d'erreur interne (D-067).
        $exceptions->render(function (\Throwable $e, \Illuminate\Http\Request $request) {
            if (($e instanceof \ErrorException || $e instanceof \TypeError)
                && preg_match('/Array to string conversion|array given|of type string, array|Cannot access offset of type|Illegal offset type/', $e->getMessage())
                && array_filter($request->all(), 'is_array') !== []) {
                \App\Services\JournalSecurite::noter('entree_invalide', 2, 'liste envoyée à la place d\'un texte');

                return $request->expectsJson() || $request->is('api/*')
                    ? response()->json(['success' => false, 'message' => 'Données non valides : rechargez la page puis réessayez.'], 422)
                    : ($request->isMethodSafe() ? response('Adresse non valide.', 422)->header('Content-Type', 'text/plain; charset=utf-8')
                    : redirect()->back(fallback: '/')->withErrors(['email' => 'Données non valides. Vérifiez le formulaire puis réessayez.']));
            }
        });
        // Aucune trace technique n'est jamais montrée au visiteur (APP_DEBUG=false en production).
        // Jeton CSRF expiré (page restée ouverte, session perdue) : plus de page d'erreur « 419 ».
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) {
            \App\Services\JournalSecurite::noter('jeton_invalide', 1, 'jeton CSRF absent ou expiré');
            if ($request->is('logout')) {
                auth()->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login');
            }
            if ($request->expectsJson() || $request->is('api/*') || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Session expirée : rechargez la page puis réessayez.'], 419);
            }

            return redirect()->back(fallback: route('login'))->withInput($request->except(['password', 'password_confirmation', '_token']))
                ->withErrors(['email' => 'Votre session a expiré. Veuillez réessayer.']);
        });

        // Page 404 : mise en page d'origine du site.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, \Illuminate\Http\Request $request) {
            \App\Services\JournalSecurite::introuvable($request);
            if ($request->expectsJson() || $request->is('api/*')) {
                return null;
            }
            try {
                return \App\Support\Legacy\Runtime::endpoint('pub_404', $request, [], true)->setStatusCode(404);
            } catch (\Throwable) {
                return null; // repli : page d'erreur Laravel
            }
        });
    })->create();
