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
    ok(preg_match_all('/8 caract|< 8\)/', $lire('resources/views/auth/register.php') . $lire('resources/views/auth/verify-reset.php') . $lire('app/Legacy/user_parametres.php') . $lire('app/Legacy/user_api_update_password.php')) === 0, 'mot de passe : la même règle annoncée et appliquée partout');
    ok(str_contains($lire('app/Legacy/social.php'), 'ub.is_blocked = 0') && str_contains($lire('app/Legacy/social.php'), 'explorer'), 'Explorer : comptes bloqués et refus de paraître respectés');
});

group('E-mail « J’aime » (D-183)', function () {
    courrielsBase(function (callable $boite) {
        $J = \App\Services\CourrielJaime::class;
        foreach (['portfolio_likes' => ['portfolio_id', 'user_id'], 'portfolio_notifications' => ['user_id', 'portfolio_id', 'from_user_id', 'is_read'], 'portfolio_visites' => ['portfolio_id']] as $table => $cols) {
            Schema::create($table, function ($t) use ($cols, $table) { $t->id(); foreach ($cols as $c) { $t->integer($c)->default(0); } if ($table === 'portfolio_notifications') { $t->string('type')->default('like'); } $t->dateTime('created_at')->nullable(); });
        }
        Schema::table('portfolios', fn ($t) => $t->string('titre')->nullable());
        DB::table('users')->insert([['id' => 3, 'fullname' => 'Koffi Essai', 'email' => 'k@exemple.test', 'is_guest' => 0], ['id' => 4, 'fullname' => 'www.gagnez.test Ici', 'email' => 'p@exemple.test', 'is_guest' => 0]]);
        DB::table('portfolios')->insert(['id' => 9, 'user_id' => 1, 'slug' => 'awa', 'titre' => 'Awa <b>Test</b>', 'est_publie' => 1, 'updated_at' => now()]);
        $t0 = Carbon::parse('2027-01-04 10:00');
        $aime = function (int $de) { DB::table('portfolio_likes')->insert(['portfolio_id' => 9, 'user_id' => $de, 'created_at' => now()]); DB::table('portfolio_notifications')->insert(['user_id' => 1, 'portfolio_id' => 9, 'from_user_id' => $de, 'created_at' => now()]); };
        $passe = function (Carbon $t) use ($J) { Carbon::setTestNow($t); return $J::envoyer()['envoyes']; };
        Carbon::setTestNow($t0);
        $aime(3);
        eq([$passe($t0->copy()->addMinutes(5)), $passe($t0->copy()->addMinutes(20)), $passe($t0->copy()->addMinutes(40))], [0, 1, 0], 'dix minutes d’attente, puis un seul e-mail');
        $m = $boite()->last()->getOriginalMessage();
        $h = (string) $m->getHtmlBody();
        ok($m->getSubject() === 'Koffi aime votre portfolio' && str_contains($h, 'Awa &lt;b&gt;Test') && str_contains($h, '/utilisateur/notifications') && str_contains($h, 'L’équipe ') && strlen((string) $m->getTextBody()) > 80, 'sujet clair, contenu échappé, bouton, signature, version texte');
        ok(str_contains((string) $m->getHeaders()->get('List-Unsubscribe')?->getBodyAsString(), '/desinscription/jaime-1-'), 'désinscription en un clic');
        eq([$J::prenom('www.gagnez.test Ici'), $J::prenom('ÉLODIE Test'), $J::prenom('')], [null, 'Élodie', null], 'un lien glissé dans un nom n’est jamais écrit');
        DB::table('portfolio_likes')->where('user_id', 3)->delete();
        $aime(3);
        eq($passe($t0->copy()->addDays(2)), 0, 'retiré puis remis : pas de second e-mail');
        DB::table('settings')->where('setting_key', 'courriel_jaime_1')->update(['setting_value' => '{}']);
        Carbon::setTestNow($t0->copy()->addDays(4));
        $aime(4);
        eq($passe($t0->copy()->addDays(4)->setTime(23, 0)), 0, 'jamais la nuit');
        NotifPrefs::changer(1, 'mail_likes', false);
        $passe($t0->copy()->addDays(5));
        eq($boite()->count(), 1, 'désinscrit : plus rien');
        eq(Courriel::lireJeton(Courriel::jeton(1, 'jaime')), [1, 'jaime'], 'lien de désinscription reconnu');
    });
    // Tous les e-mails passent par le modèle signé : aucun envoi direct ailleurs
    $hors = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path(), FilesystemIterator::SKIP_DOTS)) as $f) {
        $c = str_ends_with((string) $f, '.php') ? (string) file_get_contents((string) $f) : '';
        if (preg_match('/Mail::(send|raw|html|plain)\(|(?<![\w$>])mail\(\s*\$/', $c)) { $hors[] = basename((string) $f); }
        if (str_contains($c, 'extends Mailable') && ! str_contains($c, 'Courriel::contenu')) { $hors[] = basename((string) $f); }
    }
    eq(array_values(array_diff(array_unique($hors), ['PHPMailerShim.php'])), [], 'aucun e-mail sans la signature du site');
});

group('Diffusion avec le nom de chaque personne (D-184)', function () {
    $p = fn (string $t, string $n) => \App\Services\Diffusion::pour($t, $n);
    eq([$p('Salut {prénom}, ça va ?', 'awa koffi mensah'), $p('Cher {NOM} / { Prenom } / {nom complet}', 'Awa KOFFI'), $p('Salut {prénom}, ici {nom}.', 'Zoé')], ['Salut Awa, ça va ?', 'Cher Koffi / Awa / Awa Koffi', 'Salut Zoé, ici Zoé.'], 'prénom, nom, nom complet');
    eq([$p('Salut {prénom},', ''), $p('Prix {remise} $1 \\1', 'A$1 B'), $p('Salut {prénom}', 'awa.k87')], ['Salut,', 'Prix {remise} $1 \\1', 'Salut'], 'sans nom : phrase propre ; le reste du texte ne bouge pas');
    courrielsBase(function (callable $boite) use ($p) {
        Schema::create('broadcasts', function ($t) { $t->id(); $t->string('title'); $t->text('message'); $t->string('image_path')->nullable(); });
        Schema::create('broadcast_recipients', function ($t) { $t->id(); $t->integer('broadcast_id'); $t->integer('user_id'); $t->dateTime('sent_at'); $t->unique(['broadcast_id', 'user_id']); });
        DB::table('broadcasts')->insert(['id' => 1, 'title' => 'Du nouveau, {prénom}', 'message' => 'Salut {nom complet}']);
        \App\Services\Diffusion::envoyer(1, [['id' => 1, 'fullname' => 'Awa Test', 'email' => 'a@exemple.test'], ['id' => 3, 'fullname' => 'Ivo <b>X</b>', 'email' => 'i@exemple.test']]);
        [$a, $b] = array_map(fn ($m) => $m->getOriginalMessage(), $boite()->all());
        ok($a->getSubject() === 'Du nouveau, Awa' && str_contains((string) $a->getHtmlBody(), 'Salut Awa Test') && str_contains((string) $b->getHtmlBody(), 'Salut Ivo &lt;b&gt;X') && ! str_contains((string) $b->getHtmlBody(), 'Awa'), 'chacun son nom, toujours échappé');
    });
});

group('Offre d’un recruteur : liens pièges et e-mail à l’administrateur (D-185)', function () {
    $L = \App\Services\Opportunites\Relation\LiensSuspects::class;
    $al = fn (string $t) => array_map(fn ($l) => count($l['alertes']) > 0, $L::lire($t));
    eq($al('Postuler : https://careers.google.com/x et https://www.onep.bj/emploi.pdf, www.cabinet-essai.bj'), [false, false, false], 'sites ordinaires : aucune alerte');
    foreach (['https://bit.ly/abc', 'https://facebook-emploi.com/login', 'https://paypal.com@pirate.test/x', 'https://203.0.113.9/cv', 'https://site.bj/offre.apk', 'https://xn--pple-43d.com', 'https://emploi.xyz', 'http://site.bj', 'https://wa.me/229000', 'https://g00gle.site.tk', 'https://google.com.pirate.net'] as $u) {
        eq($al('Voir ' . $u . '.'), [true], 'signalé : ' . $u);
    }
    courrielsBase(function (callable $boite) use ($L) {
        \App\Support\Admin\Droits::oublier();
        foreach (['role', 'super_admin'] as $c) { Schema::table('users', fn ($t) => $t->integer($c)->default(1)); }
        Schema::create('admin_permissions', function ($t) { $t->integer('admin_id'); $t->string('permission'); });
        Schema::create('job_offers', function ($t) { $t->id(); foreach (['titre', 'employeur', 'lieu', 'pays', 'statut', 'lien_source'] as $c) { $t->string($c)->nullable(); } $t->text('description'); });
        DB::table('users')->where('id', 1)->update(['role' => \App\Models\User::ROLE_ADMIN]);
        DB::table('users')->where('id', 2)->update(['super_admin' => 0]);
        DB::table('job_offers')->insert(['id' => 1, 'titre' => 'Soudeur <b>x</b>', 'employeur' => 'Atelier', 'lieu' => 'Lomé', 'pays' => 'TG', 'statut' => 'a_verifier', 'lien_source' => 'https://bit.ly/piege', 'description' => 'Texte']);
        \Illuminate\Support\Facades\RateLimiter::clear('courriel-depots');
        eq(\App\Services\Opportunites\Relation\DepotOffre::prevenir(1), 1, 'un e-mail à l’administrateur, sans qu’il soit connecté');
        $h = (string) $boite()->last()->getOriginalMessage()->getHtmlBody();
        ok(str_contains($h, 'Soudeur &lt;b&gt;') && str_contains($h, 'lien raccourci') && ! str_contains($h, '//bit.ly') && str_contains($h, '/admin/offres-emploi?onglet=detecteur'), 'le lien piège est signalé, jamais cliquable');
        DB::table('job_offers')->update(['statut' => 'actif']);
        eq(\App\Services\Opportunites\Relation\DepotOffre::prevenir(1), 0, 'déjà décidée : pas d’e-mail');
        \Illuminate\Support\Facades\RateLimiter::clear('courriel-depots');
        \App\Support\Admin\Droits::oublier();
    });
});

group('Exemples des champs : personnes inventées, métiers variés (D-186)', function () {
    $r = dirname(__DIR__, 2);
    foreach (['cv-editor.php', 'portfolio-editor.php', 'partials/letter-editor.php'] as $f) {
        preg_match_all('/(?:placeholder|aria-label)="([^"]*)"|[Ee]x(?:emple)? ?: ?([^<"]{2,120})/u', (string) file_get_contents("$r/resources/views/user/$f"), $m);
        eq(array_values(array_filter([...$m[1], ...$m[2]], fn ($t) => preg_match('/malick|\bcheck\b|développ|laravel|javascript|full.?stack|informatique|aws\b/iu', $t))), [], $f . ' : ni ses informations, ni exemple de développeur');
    }
    $vus = [];
    for ($i = 0; $i < 60; $i++) { $p = \App\Support\Ui\Exemples::personne(); $vus[$p['prenom']] = count($p); }
    ok(count($vus) > 2 && count(array_unique($vus)) === 1, 'une personne différente selon l’ouverture');
    $cv = json_encode([\App\Services\Accueil\Ecrans::cvFictif(0), \App\Services\Accueil\Ecrans::CV_TAPE], JSON_UNESCAPED_UNICODE);
    ok(! preg_match('/développeu|laravel|javascript|informatique|github\.com|aws\b/iu', $cv), 'CV d’exemple : pas un développeur');
    foreach (['user_cv_template_preview', 'pub_cv_template_public_preview', 'admin_cv_templates_preview'] as $f) {
        ok(str_contains((string) file_get_contents("$r/app/Legacy/$f.php"), 'Ecrans::cvFictif('), $f . ' : le même CV d’exemple partout');
    }
});
