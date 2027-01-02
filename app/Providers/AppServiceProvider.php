<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Structure de la base gardée en mémoire (D-083) : jusqu'à vingt questions de moins à la base par page.
        $this->app->bind('db.schema', function ($app) {
            $c = $app['db']->connection();
            if (! in_array($c->getDriverName(), ['mysql', 'mariadb'], true)) {
                return $c->getSchemaBuilder();
            }
            $c->getSchemaBuilder();   // prépare la grammaire de la connexion

            return $c->getDriverName() === 'mariadb'
                ? new class($c) extends \Illuminate\Database\Schema\MariaDbBuilder { use \App\Support\StructureEnMemoire; }
                : new class($c) extends \Illuminate\Database\Schema\MySqlBuilder { use \App\Support\StructureEnMemoire; };
        });
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Database\Events\MigrationsStarted::class, fn () => $this->app->instance('ph.structure.directe', true));
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Database\Events\MigrationsEnded::class, function () {
            $this->app->forgetInstance('ph.structure.directe');
            \Illuminate\Support\Facades\Cache::forget('ph-structure');
            \Illuminate\Support\Facades\Cache::forever('ph-structure:n', bin2hex(random_bytes(6)));
        });
        // Les modèles hérités construisent leurs URLs avec BASE_PATH (le site est servi à la racine du domaine).
        if (! defined('BASE_PATH')) {
            define('BASE_PATH', '');
        }
        foreach ([
            'APP_ENV' => (string) config('app.env'),
            'OPENROUTER_API_URL' => (string) config('portfoliohub.openrouter.url'),
            'OPENROUTER_MODEL' => (string) config('portfoliohub.openrouter.model'), 'OPENROUTER_FREE_MODELS' => serialize([(string) config('portfoliohub.openrouter.model')]),
            'MAIL_HOST' => '', 'MAIL_PORT' => 587, 'MAIL_USERNAME' => '', 'MAIL_PASSWORD' => '', // réglages SMTP : lus par Laravel (.env), jamais exposés
            'MAIL_FROM' => (string) config('mail.from.address'),
        ] as $name => $value) {
            if (! defined($name)) {
                define($name, $value);
            }
        }
        if (! defined('APP_URL')) {
            define('APP_URL', ! app()->runningInConsole() && request()->getHost() !== '' ? request()->getSchemeAndHttpHost() : rtrim((string) config('app.url'), '/'));
        }
    }

    public function boot(): void
    {
        // Pays du compte : détecté à chaque connexion (donc dès l'inscription) tant qu'il est vide.
        // E-mails (D-096) : le nom affiché est celui du site, et le serveur se présente sous son vrai domaine (Gmail se méfie de « 127.0.0.1 »).
        $this->app->beforeResolving('mail.manager', function (): void {
            config(['mail.from.name' => \App\Models\Setting::platformName()]);
            if (! config('mail.mailers.smtp.local_domain')) {
                config(['mail.mailers.smtp.local_domain' => parse_url(\App\Support\Seo\Referencement::adresse(), PHP_URL_HOST) ?: null]);
            }
        });
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, fn ($e) => \App\Support\PaysInscription::remplir($e->user));
        // Centre de commandement (D-095) : chaque connexion réussie est notée (celles de l'administration le sont déjà par LoginController).
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function ($e) {
            if ((int) ($e->user->is_guest ?? 0) !== 1 && ! $e->user->isAdmin()) {
                \App\Services\JournalSecurite::noter('connexion', 1, 'compte n° ' . $e->user->id, (int) $e->user->id);
            }
        });

        // Clé OpenRouter : celle saisie dans l'administration (page « API », table api_keys) passe avant celle du .env.
        try {
            $row = \Illuminate\Support\Facades\DB::table('api_keys')->where('provider', 'openrouter')->where('is_active', 1)->orderBy('id')->first();
            $k = $row ? \App\Support\SecretVault::decrypt($row->key_enc) : null;
            if (! $row && \Illuminate\Support\Facades\DB::table('api_keys')->where('provider', 'openrouter')->exists()) {
                config(['portfoliohub.openrouter.key' => '']);   // toutes les clés sont désactivées dans l'administration : l'IA est arrêtée, la clé du .env ne prend pas le relais (D-131)
            }
            if (is_string($k) && $k !== '') {
                config(['portfoliohub.openrouter.key' => $k, 'portfoliohub.openrouter.mode' => ($row->mode ?? 'free') === 'optimized' ? 'optimized' : 'free']);
            }
        } catch (\Throwable) {
            // table absente ou base indisponible : clé du .env
        }
        if (! defined('OPENROUTER_API_KEY')) {
            define('OPENROUTER_API_KEY', (string) config('portfoliohub.openrouter.key'));
        }
        // Nom de la plateforme : celui des paramètres admin (table `settings`, clé app_name), jamais une valeur écrite en dur.
        // Défini ici (et non dans register()) car la base n'est pas encore utilisable à l'enregistrement.
        if (! defined('APP_NAME')) {
            define('APP_NAME', \App\Models\Setting::platformName());
        }
        // Slogan : réglage `app_tagline` des paramètres admin, à défaut celui de la configuration.
        if (! defined('APP_TAGLINE')) {
            $tagline = '';
            try {
                $tagline = trim((string) \App\Models\Setting::value('app_tagline', ''));
            } catch (\Throwable) {
                // base indisponible : slogan de la configuration
            }
            define('APP_TAGLINE', $tagline !== '' ? $tagline : (string) config('portfoliohub.tagline'));
        }
        // Nom d'expéditeur des e-mails : celui de la plateforme, sauf si MAIL_FROM_NAME a été fixé explicitement dans .env.
        if (config('mail.from.name') === config('app.name')) {
            config(['mail.from.name' => APP_NAME]);
        }
        if (! defined('MAIL_FROM_NAME')) {
            define('MAIL_FROM_NAME', (string) config('mail.from.name'));
        }

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
        // Domaine principal (D-097) : liens des e-mails et des notifications, y compris ceux de la tâche planifiée.
        if (($domaine = \App\Support\Seo\Referencement::domaine()) !== '') {
            config(['app.url' => 'https://' . $domaine]);
            if ($this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
                URL::forceRootUrl('https://' . $domaine);
            }
        }

        Password::defaults(fn () => Password::min(10)->letters()->numbers());

        // ── Limitation de débit (anti brute-force / anti-flood) ───────────────────────────────
        // Appareil déjà connecté à ce compte : compteur à part. Une attaque sur son e-mail ne ferme pas la porte au vrai titulaire (D-187).
        RateLimiter::for('login', function (Request $r) {
            $email = is_string($e = $r->input('email')) ? strtolower(trim($e)) : '';

            return [
                Limit::perMinute(20)->by('ip:' . $r->ip()),
                Limit::perMinutes(15, 5)->by(\App\Services\Commande\EssaisConnexion::estConnu($r, $email) ? 'email-connu:' . $r->ip() . '|' . $email : 'email:' . $email),
            ];
        });
        RateLimiter::for('register', fn (Request $r) => Limit::perHour(6)->by($r->ip()));
        // Codes à usage unique (D-063) : en plus de la limite par adresse + session, une limite PAR ADRESSE E-MAIL CIBLÉE. Les essais comptés dans la
        // seule session ne protègent pas : un robot repart d'une session neuve. L'e-mail vient de la session (inscription ou réinitialisation en cours).
        RateLimiter::for('otp', function (Request $r) {
            $limites = [Limit::perMinutes(15, 10)->by($r->ip() . '|' . $r->session()->getId())];
            $cible = strtolower(trim((string) ($r->session()->get('pending_reset.email') ?? $r->session()->get('pending_register.email') ?? '')));
            if ($cible !== '') {
                $limites[] = Limit::perMinutes(30, 10)->by('otp-email:' . $cible);
            }

            return $limites;
        });
        // Demandes de code : par adresse IP ET par adresse e-mail visée (chaque demande renouvelle le code et envoie un e-mail à la personne visée : D-063).
        // Sans e-mail dans la requête (renvoi du code d'inscription), seule la limite par adresse IP s'applique.
        RateLimiter::for('forgot', function (Request $r) {
            $limites = [Limit::perHour(6)->by('ip:' . $r->ip())];
            $cible = strtolower(trim((string) $r->input('email')));
            if ($cible !== '') {
                $limites[] = Limit::perHour(5)->by('email:' . $cible);
            }

            return $limites;
        });
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(120)->by($r->user()?->id ?: $r->ip()));
        // Vérifications « en direct » toutes les 2 s (notifications et support de l'administration), plusieurs onglets possibles.
        RateLimiter::for('direct', fn (Request $r) => Limit::perMinute(300)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('uploads', fn (Request $r) => Limit::perMinute(30)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('payments', fn (Request $r) => Limit::perMinute(10)->by($r->user()?->id ?: $r->ip()));
        // D-059 : le suivi d'un paiement vérifie toutes les 3 à 15 s (et au retour sur l'onglet) ; lecture Moneroo limitée côté serveur.
        RateLimiter::for('payments-verify', fn (Request $r) => Limit::perMinute(60)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('public-forms', fn (Request $r) => Limit::perMinutes(10, 5)->by($r->ip()));
        RateLimiter::for('global', fn (Request $r) => Limit::perMinute(240)->by($r->ip()));
    }
}
