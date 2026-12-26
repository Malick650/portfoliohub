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

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Hébergement derrière proxy (alwaysdata) : IP et https réels. Restreindre TRUSTED_PROXIES en production si connu.
        $middleware->trustProxies(at: env('TRUSTED_PROXIES', '*'));

        $middleware->web(prepend: [ForceHttps::class, EnsureDatabaseHealthy::class]);
        $middleware->web(append: [InjectLiveScript::class, SecurityHeaders::class, EnsureAccountActive::class, MaintenanceMode::class]);

        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'can.admin' => EnsureAdminPermission::class,
            'active' => EnsureAccountActive::class,
            // Comptes visiteurs (D-040) : ouverture sans inscription, limites, pages de connexion ouvertes aux visiteurs
            'visiteur' => \App\Http\Middleware\StartVisitor::class,
            'visiteur.limites' => \App\Http\Middleware\VisitorLimits::class,
            'plan.droit' => \App\Http\Middleware\PlanDroit::class,   // droits du plan d'abonnement (D-047)
            'guest' => \App\Http\Middleware\RedirectIfRealUser::class,
            'anti.doublon' => \App\Http\Middleware\AntiDoublon::class,   // une même création envoyée deux fois n'est faite qu'une fois (D-060)
        ]);

        // Webhooks de paiement : authentifiés par signature HMAC, pas par jeton CSRF.
        $middleware->validateCsrfTokens(except: ['webhooks/*', 'api/portfolio/*', 'interne/*']);   // interne/* : pont WhatsApp local, signé HMAC (§ 12.3)

        // Laravel range « auth » avant les middlewares sans priorité : « visiteur » doit passer juste avant lui (D-040).
        $middleware->prependToPriorityList(\Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class, \App\Http\Middleware\StartVisitor::class);
        // droits du plan (D-047) : après l'authentification, AVANT la limite de débit (un refus du plan ne consomme pas la limite)
        $middleware->appendToPriorityList(\Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class, \App\Http\Middleware\PlanDroit::class);

        $middleware->redirectGuestsTo(fn () => route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Trop de requêtes : message en français, jamais « Too Many Attempts. ».
        $exceptions->render(function (\Illuminate\Http\Exceptions\ThrottleRequestsException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => 'Beaucoup de demandes en peu de temps. Patientez une minute, puis réessayez.'], 429, $e->getHeaders());
            }
        });
        // Aucune trace technique n'est jamais montrée au visiteur (APP_DEBUG=false en production).
        // Jeton CSRF expiré (page restée ouverte, session perdue) : plus de page d'erreur « 419 ».
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) {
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
