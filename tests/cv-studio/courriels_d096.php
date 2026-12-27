<?php

/** D-096 : e-mails du site (forme, désinscription, relances espacées), contrôle du domaine d'envoi, adresse publique, processus de sécurité. */

use App\Services\Courriel;
use App\Support\Ui\NotifPrefs;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

function courrielsBase(callable $f): void
{
    $avant = [config('database.default'), config('mail.default'), config('app.url')];
    config(['database.connections.d096c' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false], 'database.default' => 'd096c', 'mail.default' => 'array', 'app.url' => 'https://exemple.test']);
    DB::purge('d096c');
    Mail::purge('array');
    Illuminate\Support\Facades\Cache::forget('ph.settings');   // réglages d'un lancement précédent, gardés 60 s
    try {
        Schema::create('users', function ($t) { $t->id(); $t->string('fullname')->nullable(); $t->string('email')->nullable(); $t->integer('plan')->default(1); $t->boolean('is_active')->default(1); $t->boolean('is_blocked')->default(0); $t->boolean('is_guest')->default(0); });
        Schema::create('settings', function ($t) { $t->string('setting_key')->primary(); $t->text('setting_value')->nullable(); $t->timestamps(); });
        Schema::create('abonnements', function ($t) { $t->id(); $t->integer('prix'); });
        foreach (['cv' => 'cv_id', 'portfolios' => 'portfolio_id'] as $table => $cle) {
            Schema::create($table, function ($t) { $t->id(); $t->integer('user_id'); $t->string('slug'); $t->boolean('est_publie')->default(0); $t->dateTime('updated_at'); });
            Schema::create(($table === 'cv' ? 'cv' : 'portfolio') . '_relance_log', function ($t) use ($cle) { $t->id(); $t->integer('user_id'); $t->integer($cle); $t->dateTime('sent_at'); });
        }
        DB::table('abonnements')->insert(['id' => 1, 'prix' => 0]);
        DB::table('users')->insert([['id' => 1, 'fullname' => 'Awa Test', 'email' => 'awa@exemple.test', 'is_guest' => 0], ['id' => 2, 'fullname' => 'Visiteur', 'email' => 'v2@visiteur.invalid', 'is_guest' => 1]]);
        $f(fn () => Mail::mailer('array')->getSymfonyTransport()->messages());
    } finally {
        Carbon::setTestNow();
        Illuminate\Support\Facades\Cache::forget('ph.settings');
        config(['database.default' => $avant[0], 'mail.default' => $avant[1], 'app.url' => $avant[2]]);
        DB::purge('d096c');
    }
}

group('E-mails du site — forme, désinscription, relances (D-096)', function () {
    courrielsBase(function (callable $boite) {
        eq(Courriel::envoyer('awa@exemple.test', "Awa\r\nBcc: pirate@exemple.test", "Bonjour\r\nBcc: pirate@exemple.test", ['titre' => 'Titre <b>x</b>', 'texte' => '<script>1</script>'], 'annonces', 1), true, 'annonce envoyée');
        $m = $boite()->last()->getOriginalMessage();
        ok(count($m->getBcc()) === 0 && ! str_contains((string) $m->getSubject(), "\n"), 'aucun destinataire ajouté par un retour à la ligne');
        ok(! str_contains((string) $m->getHtmlBody(), '<script>') && ! str_contains((string) $m->getHtmlBody(), '<b>x</b>'), 'texte échappé');
        ok(strlen((string) $m->getTextBody()) > 40, 'version texte toujours jointe');
        ok(str_contains((string) $m->getHeaders()->get('List-Unsubscribe')?->getBodyAsString(), 'https://exemple.test/desinscription/annonces-1-') && $m->getHeaders()->has('List-Unsubscribe-Post'), 'désinscription en un clic annoncée à Gmail');
        Courriel::envoyer('awa@exemple.test', 'Awa', 'Reçu', ['titre' => 'Reçu']);
        ok(! $boite()->last()->getOriginalMessage()->getHeaders()->has('List-Unsubscribe'), 'code, reçu, support : pas de désinscription');
        // Signature (D-114)
        $sg = $boite()->last()->getOriginalMessage();
        foreach ([(string) $sg->getHtmlBody(), (string) $sg->getTextBody()] as $corps) {
            ok(str_contains($corps, 'L’équipe ') && str_contains($corps, 'Nous ne demandons jamais votre mot de passe') && str_contains($corps, 'Notre seul site est exemple.test.'), 'signature du site en bas de chaque e-mail');
        }

        $j = Courriel::jeton(1, 'annonces');
        eq([Courriel::lireJeton($j), Courriel::lireJeton(substr($j, 0, -1) . (str_ends_with($j, '0') ? '1' : '0')), Courriel::lireJeton(str_replace('annonces-1-', 'annonces-2-', $j)), Courriel::lireJeton(str_replace('annonces', 'rappels', $j))], [[1, 'annonces'], null, null, null], 'lien : personnel, pour un seul type d\'envoi');
        $c = new \App\Http\Controllers\DesinscriptionController();
        $c->page(\Illuminate\Http\Request::create('/desinscription/' . $j), $j);
        ok(Courriel::accepte(1, 'annonces'), 'ouvrir le lien ne désinscrit pas (les robots ouvrent les liens)');
        $c->page(\Illuminate\Http\Request::create('/desinscription/' . $j, 'POST'), $j);
        $n = $boite()->count();
        eq([Courriel::envoyer('awa@exemple.test', 'Awa', 'x', ['titre' => 'x'], 'annonces', 1), Courriel::envoyer('awa@exemple.test', 'Awa', 'x', ['titre' => 'x'], 'rappels', 1), $boite()->count() - $n], [false, true, 1], 'désinscrit : plus d\'annonce, le reste continue');
        eq(Courriel::envoyer('v2@visiteur.invalid', '', 'x', ['titre' => 'x'], 'annonces', 2), false, 'visiteur sans compte : jamais d\'e-mail');

        // Relances : avant, une par heure pendant 30 jours
        $t0 = Carbon::parse('2026-12-01 08:00');
        DB::table('cv')->insert([['id' => 5, 'user_id' => 1, 'slug' => 'awa', 'updated_at' => $t0], ['id' => 6, 'user_id' => 2, 'slug' => 'v', 'updated_at' => $t0]]);
        DB::table('portfolios')->insert(['id' => 9, 'user_id' => 1, 'slug' => 'awa', 'updated_at' => $t0]);
        $dates = [];
        for ($h = 0; $h < 24 * 40; $h += 12) {
            Carbon::setTestNow($t0->copy()->addHours($h));
            foreach (['cv', 'portfolio'] as $s) {
                if (\App\Services\Relances::envoyer($s)['envoyes']) {
                    $dates[] = $h;
                }
            }
        }
        $ecarts = array_map(fn ($a, $b) => $b - $a, array_slice($dates, 0, -1), array_slice($dates, 1));
        ok(count($dates) === 6 && $dates[0] >= 24 && min($ecarts) >= 48, 'relances : trois au plus par document, jamais deux en 48 heures (' . implode(', ', $dates) . ')');
        eq(DB::table('cv_relance_log')->where('user_id', 2)->count(), 0, 'relances : visiteurs sans compte exclus');
        NotifPrefs::changer(1, 'mail_rappels', false);
        DB::table('cv_relance_log')->delete();
        DB::table('portfolio_relance_log')->delete();
        Carbon::setTestNow($t0->copy()->addDays(5));
        eq(\App\Services\Relances::envoyer('cv'), ['envoyes' => 0, 'erreurs' => 0], 'relances : désinscrit respecté');
    });
});

group('E-mails du site — domaine d\'envoi et adresse publique (D-096)', function () {
    $dns = fn (array $t) => fn (string $n) => $t[$n] ?? [];
    $etat = fn (string $exp, string $site, array $t) => array_column(\App\Services\ControleCourriel::etat($exp, $site, $dns($t)), 'ok', 'nom');
    eq($etat('contact@site.com', 'www.site.com', ['site.com' => ['v=spf1 include:_spf.x -all'], '_dmarc.site.com' => ['v=DMARC1; p=none']]), ['Expéditeur' => true, 'SPF' => true, 'DMARC' => true], 'domaine prêt');
    eq($etat('contact@autre.net', 'site.com', ['autre.net' => ['v=spf1 a', 'v=spf1 b']]), ['Expéditeur' => false, 'SPF' => false, 'DMARC' => false], 'autre domaine, deux SPF, DMARC absent : signalés');
    eq($etat('', 'site.com', []), ['Expéditeur' => false], 'aucune adresse d\'envoi');
    courrielsBase(function () {
        \App\Support\Seo\Referencement::retenirAdresse(\Illuminate\Http\Request::create('http://site.com/admin'));
        eq((string) \App\Models\Setting::value('adresse_site', ''), '', 'adresse sans https : pas retenue');
        \App\Support\Seo\Referencement::retenirAdresse(\Illuminate\Http\Request::create('https://site.com/admin'));
        eq([\App\Support\Seo\Referencement::adresse('a'), Courriel::site('/b')], ['https://site.com/a', 'https://site.com/b'], 'tâche planifiée : la vraie adresse du site, jamais « localhost »');
    });
    $r = dirname(__DIR__, 2);
    $lire = fn (string $f) => (string) file_get_contents($r . '/' . $f);
    ok(str_contains($lire('public/sw.js'), 'm.titre ||') && ! str_contains($lire('app/Services/PushService.php'), 'PortfolioHub.'), 'notifications : nom réel du site');
    ok(! str_contains($lire('resources/views/auth/register.php'), '12K+') && ! str_contains($lire('resources/views/auth/login.php') . $lire('resources/views/auth/forgot.php'), 'quote-name">'), 'connexion et inscription : ni chiffre ni avis inventé');
    ok(strpos($lire('resources/views/auth/login.php'), 'id="loginForm"') < strpos($lire('resources/views/auth/login.php'), '<div class="mobile-preview-banner">'), 'téléphone : le formulaire avant l\'image');
    ok(preg_match_all('/8 caract|< 8\)/', $lire('resources/views/auth/register.php') . $lire('resources/views/auth/verify-reset.php') . $lire('app/Legacy/user_parametres.php') . $lire('app/Legacy/user_api_update_password.php')) === 0, 'mot de passe : la même règle annoncée et appliquée partout');
    ok(str_contains($lire('app/Legacy/social.php'), 'ub.is_blocked = 0') && str_contains($lire('app/Legacy/social.php'), 'explorer'), 'Explorer : comptes bloqués et refus de paraître respectés');
});
