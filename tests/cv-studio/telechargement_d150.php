<?php

/** D-150 : modifications épuisées = téléchargement toujours permis, sauf blocage coché ; alors la page publique garde la dernière version autorisée. */

use App\Models\Cv;
use App\Models\User;
use App\Services\Billing\PlanService;
use App\Services\Billing\Tarifs;
use App\Services\Payment\IntegritePaiements;
use App\Services\Portfolio\CvService;
use App\Services\Portfolio\VersionPayee;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

group('Téléchargement après les modifications : libre, blocage au choix de l\'administrateur (D-150)', function () use ($root) {
    $avant = config('database.default');
    $connus = (new ReflectionClass(IntegritePaiements::class))->getProperty('colonnes');
    config(['database.connections.d150' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false], 'database.default' => 'd150']);
    DB::purge('d150');
    try {
        Schema::create('users', function ($t) { $t->increments('id'); $t->unsignedInteger('plan')->nullable(); $t->dateTime('plan_end_date')->nullable(); $t->char('plan_sceau', 64)->nullable(); $t->timestamps(); });
        Schema::create('abonnements', function ($t) { $t->increments('id'); $t->string('nom'); $t->decimal('prix', 10, 2)->default(0); $t->integer('duree_jours')->default(30); $t->string('devise')->default('XOF');
            foreach (['nombre_cv_max', 'nombre_portfolios_max', 'nb_tentatives_modification'] as $c) { $t->integer($c)->default(0); }
            $t->decimal('prix_creation_cv', 10, 2)->default(500); $t->decimal('prix_creation_portfolio', 10, 2)->default(5000); $t->boolean('cv_inclus')->default(1); $t->boolean('portfolios_inclus')->default(1); });
        Schema::create('cv', function ($t) { $t->increments('id'); $t->unsignedInteger('user_id'); $t->string('slug')->default('x'); $t->string('prenom')->nullable(); $t->string('photo_path')->nullable(); $t->integer('template_id'); $t->integer('modele_paye_id')->nullable(); $t->boolean('est_publie')->default(0); $t->boolean('desactive_admin')->default(0); $t->integer('nb_modifications')->default(0); $t->dateTime('telecharge_le')->nullable(); $t->timestamps(); });
        Schema::create('cv_templates', function ($t) { $t->increments('id'); $t->string('nom'); $t->integer('abonnement_id')->nullable(); });
        Schema::create('collaborateurs', function ($t) { $t->increments('id'); $t->string('item_type'); $t->integer('item_id'); $t->integer('user_id'); $t->integer('nb_modifications')->default(0); });
        Schema::create('settings', function ($t) { $t->string('setting_key')->primary(); $t->text('setting_value')->nullable(); $t->timestamps(); });
        (require "$root/database/migrations/2027_01_02_000001_tarifs_unite.php")->up();
        $connus->setValue(null, []);
        DB::table('abonnements')->insert([['id' => 1, 'nom' => 'STANDARD', 'prix' => 9999, 'nb_tentatives_modification' => 1], ['id' => 2, 'nom' => 'BASE', 'prix' => 0, 'nb_tentatives_modification' => 1]]);
        DB::table('cv_templates')->insert(['id' => 1, 'nom' => 'A', 'abonnement_id' => null]);
        $fin = now()->addDays(20)->format('Y-m-d H:i:s');
        DB::table('users')->insert([['id' => 7, 'plan' => 2, 'plan_end_date' => null, 'plan_sceau' => null], ['id' => 8, 'plan' => 1, 'plan_end_date' => $fin, 'plan_sceau' => IntegritePaiements::sceauFormule(8, 1, $fin)]]);
        $cv = fn (int $u) => DB::table('cv')->insertGetId(['user_id' => $u, 'prenom' => 'V1', 'template_id' => 1, 'modele_paye_id' => 1, 'est_publie' => 1, 'updated_at' => now()->subDay()]);
        $svc = app(CvService::class);
        $n = 0;
        $changer = function (int $id, string $v) use (&$n) { DB::table('cv')->where('id', $id)->update(['prenom' => $v, 'updated_at' => now()->addMinutes(++$n)]); };
        $vu = fn (int $id) => VersionPayee::affichee(Cv::find($id))['prenom'];
        $tel = fn (int $u, int $id) => $svc->prepareDownload(User::find($u), $id)['success'];

        // Avant la migration, puis après : aucune barrière.
        $a = $cv(7);
        ok($tel(7, $a), 'avant la migration : téléchargement permis, aucune erreur');
        $m = require "$root/database/migrations/2027_01_02_000003_telechargement_bloque.php";
        $m->up(); $m->up();
        ok(Schema::hasColumn('cv', 'version_payee') && (int) DB::table('abonnements')->value('telechargement_bloque') === 0 && (int) DB::table('tarifs_services')->max('telechargement_bloque') === 0 && DB::table('cv')->value('prenom') === 'V1',
            'migration relancée sans effet ; blocage décoché partout ; aucune donnée changée');
        $b = $cv(8);
        $toutes = true;
        for ($i = 2; $i < 10; $i++) { foreach ([[7, $a], [8, $b]] as [$u, $id]) { $changer($id, 'V' . $i); $toutes = $toutes && $tel($u, $id) && $vu($id) === 'V' . $i; } }
        ok($toutes, 'sans blocage : huit versions de suite téléchargées et en ligne, CV à l\'unité comme plan limité à 1');
        eq([app(PlanService::class)->forUser(User::find(7))->portfolioModificationLimit, app(PlanService::class)->forUser(User::find(8))->portfolioModificationLimit], [10, 1], 'portfolios : limites inchangées');

        // Blocage coché.
        eq(Tarifs::enregistrer(['creation_cv' => ['prix' => 500, 'modifications' => 1, 'bloque' => true]]), null, 'réglage enregistré');
        DB::table('abonnements')->update(['telechargement_bloque' => 1]);
        DB::table('cv')->update(['nb_modifications' => 0, 'telecharge_le' => null, 'version_payee' => null]);
        foreach ([[7, $a], [8, $b]] as [$u, $id]) {
            $changer($id, 'P1');
            ok($vu($id) === 'P1' && ! array_key_exists('version_payee', VersionPayee::affichee(Cv::find($id))), 'blocage : la première version vue est la version payée, la copie interne ne sort pas');
            $changer($id, 'P2');
            ok($vu($id) === 'P1', 'blocage : une modification non comptée ne passe pas par la page publique');
            ok($tel($u, $id) && $vu($id) === 'P2', 'blocage : modification comptée, la page publique suit');
            $changer($id, 'P3');
            ok(! $tel($u, $id) && $vu($id) === 'P2', 'blocage : limite atteinte, ni téléchargement ni page publique');
        }
        DB::table('cv')->where('id', $a)->update(['version_payee' => json_encode(['prenom' => 'Z', 'user_id' => 99, 'est_publie' => 0, 'slug' => 'autre', 'inconnu' => 1])]);
        $l = VersionPayee::affichee(Cv::find($a));
        ok($l['prenom'] === 'Z' && (int) $l['user_id'] === 7 && $l['slug'] === 'x' && (int) $l['est_publie'] === 1 && ! isset($l['inconnu']), 'la copie ne change ni le propriétaire, ni le lien, ni la publication');
        DB::table('abonnements')->update(['telechargement_bloque' => 0]);
        ok($tel(8, $b) && $vu($b) === 'P3', 'blocage décoché : tout redevient libre aussitôt');
        eq([Tarifs::enregistrer(['creation_cv' => ['prix' => 500, 'modifications' => 5]]), (int) DB::table('tarifs_services')->where('code', 'creation_cv')->value('telechargement_bloque')], [null, 1], 'un formulaire sans la case ne change pas le réglage');
    } finally {
        $connus->setValue(null, []);
        config(['database.default' => $avant]);
        DB::purge('d150');
    }

    $lu = fn (string $f) => (string) file_get_contents("$root/$f");
    ok(str_contains($lu('app/Http/Controllers/PublicCvController.php'), 'VersionPayee::affichee($cv)') && str_contains($lu('app/Services/Payment/PaymentService.php'), "['version_payee' => null]")
        && str_contains($lu('app/Services/Portfolio/CvService.php'), "'desactive_admin', 'version_payee']"), 'page publique, nouveau paiement et copie d\'un CV suivent la règle');
    ok(str_contains($lu('app/Legacy/admin_subscriptions_index.php'), "'planBloque'") && str_contains($lu('app/Legacy/admin__services_unite.php'), 'data-k="bloque"'), 'case à cocher dans chaque plan et pour le CV vendu à l\'unité');
    ok(str_contains($lu('app/Legacy/admin_payment_methods.php'), 'p.getComputedStyle(p.document.documentElement).fontSize'), 'moyens de paiement dans la page API : même taille de texte que la page');
});
