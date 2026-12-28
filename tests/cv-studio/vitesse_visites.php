<?php

/** Structure de la base gardée en mémoire (D-083) et visites guidées par page (D-084). */

use App\Support\StructureEnMemoire;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

group('Vitesse — structure de la base en mémoire (D-083)', function () {
    $c = DB::connection();
    $c->getSchemaBuilder();
    $s = new class($c) extends \Illuminate\Database\Schema\SQLiteBuilder { use StructureEnMemoire; };
    $s::oublier();
    Schema::dropIfExists('essai_structure');
    // première ouverture après une mise en ligne : la structure est relue pendant les migrations, aucune page en erreur
    $guard = null;
    event(new \Illuminate\Database\Events\MigrationsStarted('up'));
    $guard = app()->bound('ph.structure.directe');
    event(new \Illuminate\Database\Events\MigrationsEnded('up'));
    ok($guard && ! app()->bound('ph.structure.directe'), 'migrations : structure de la base jamais lue en mémoire');
    config(['portfoliohub.auto_heal' => true]);
    $verrou = \Illuminate\Support\Facades\Cache::lock('ph.db.heal', 60);
    $verrou->get();
    $code = 0;
    try {
        (new \App\Services\DatabaseHealer())->heal();
    } catch (\Illuminate\Http\Exceptions\HttpResponseException $e) {
        $code = $e->getResponse()->getStatusCode();
    }
    $verrou->release();
    config(['portfoliohub.auto_heal' => false]);
    ok($code === 503, 'mise à jour en cours : page d\'attente qui se recharge seule');

    ok($s->hasTable('essai_structure') === false, 'table absente : « non »');
    Schema::create('essai_structure', fn ($t) => $t->id());
    ok($s->hasTable('essai_structure') === true, 'un « non » n\'est jamais gardé : la table créée est vue aussitôt');
    ok($s->hasColumn('essai_structure', 'nom') === false && $s->getColumnListing('essai_structure') === ['id'], 'colonne absente, liste exacte');
    DB::enableQueryLog(); DB::flushQueryLog();
    $s->hasTable('essai_structure'); $s->hasColumn('essai_structure', 'id'); $s->getColumnListing('essai_structure');
    $s->hasTable('essai_structure'); $s->hasColumn('essai_structure', 'id'); $s->getColumnListing('essai_structure');
    ok(count(DB::getQueryLog()) <= 1, 'questions déjà posées : la base n\'est plus interrogée');
    DB::disableQueryLog();
    $s->table('essai_structure', fn ($t) => $t->string('nom')->nullable());
    ok($s->hasColumn('essai_structure', 'nom') === true && in_array('nom', $s->getColumnListing('essai_structure'), true), 'après une migration, la nouvelle colonne est connue tout de suite');
    Schema::dropIfExists('essai_structure');
    $s::oublier();
});

group('Visites guidées — une par page (D-084)', function () {
    $js = file_get_contents(public_path('js/ph-visite.js'));
    foreach (['/utilisateur/dashboard', '/utilisateur/cv', '/utilisateur/portfolios', '/utilisateur/lettres', '/utilisateur/cv/12/edit', '/utilisateur/portfolios/3/edit', '/utilisateur/lettres/7/edit',
        '/utilisateur/offres-emploi', '/utilisateur/stats', '/utilisateur/social', '/utilisateur/abonnement', '/utilisateur/transactions', '/utilisateur/notifications', '/utilisateur/parametres', '/utilisateur/support'] as $u) {
        preg_match_all('#re: /(.+?)/, nom#', $js, $m);
        $n = count(array_filter($m[1], fn ($r) => preg_match('#' . str_replace('\/', '/', $r) . '#', $u) === 1));
        ok($n === 1, "$u : une visite, et une seule");
    }
    $menu = file_get_contents(resource_path('views/user/partials/sidebar.php'));
    ok(substr_count($menu, 'data-ph-visite') === 2, 'menu « Aide » : visite proposée sur ordinateur et sur téléphone');
});

group('Vitesse — pages préparées avant le clic (D-118)', function () {
    $a = fn (string $p, ?\App\Models\User $u = null) => \App\Http\Middleware\InjectLiveScript::avance($p, $u);
    $liens = fn (string $h) => json_decode(strip_tags($h), true)['prefetch'][0]['where']['and'][0]['href_matches'] ?? [];
    $client = (new \App\Models\User())->forceFill(['id' => 1, 'role' => \App\Models\User::ROLE_ADMIN + 1]);
    $admin = (new \App\Models\User())->forceFill(['id' => 2, 'role' => \App\Models\User::ROLE_ADMIN]);
    $v = $liens($a('/'));
    ok(in_array('/modeles', $v, true) && in_array('/creer-un-cv', $v, true) && ! array_filter($v, fn ($x) => str_starts_with($x, '/utilisateur') || str_starts_with($x, '/admin')),
        'visiteur : pages publiques seulement (aucun compte visiteur ouvert sans clic)');
    $c = $liens($a('utilisateur/dashboard', $client));
    ok(in_array('/utilisateur/cv', $c, true) && ! array_filter($c, fn ($x) => str_starts_with($x, '/admin')), 'client : ses pages, jamais l\'administration');
    ok(in_array('/admin/users', $liens($a('admin/dashboard', $admin)), true), 'administrateur : ses pages');
    $interdit = array_filter(array_merge($v, $c, $liens($a('admin/dashboard', $admin))), fn ($x) => preg_match('#logout|verify|notifications|payment-history|support|paiement$|/portfolio/|/cv/|auth/|api/|webhooks|\*#', $x));
    eq(array_values($interdit), [], 'jamais préparé : déconnexion, e-mail, « lu », paiement, visite d\'un portfolio');
    ok($a('accueil/demo/cv') === '' && $a('portfolio/x') === '', 'cadres et portfolios publics : rien ajouté');
});
