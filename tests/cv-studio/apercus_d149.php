<?php

/** D-149 : aperçus non payés. Le serveur seul décide du filigrane ; identifiant, modèle et plan falsifiés ne le retirent pas. */

use App\Models\User;
use App\Services\Billing\Deblocage;
use App\Services\Payment\IntegritePaiements;
use App\Support\Filigrane;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

group('Aperçus non payés : filigrane décidé par le serveur (D-149)', function () use ($root) {
    $avant = config('database.default');
    $connus = (new ReflectionClass(IntegritePaiements::class))->getProperty('colonnes');
    config(['database.connections.d149' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false], 'database.default' => 'd149']);
    DB::purge('d149');
    try {
        Schema::create('users', function ($t) { $t->increments('id'); $t->string('email')->nullable(); $t->unsignedInteger('plan')->nullable(); $t->dateTime('plan_end_date')->nullable(); $t->char('plan_sceau', 64)->nullable(); $t->timestamps(); });
        Schema::create('abonnements', function ($t) {
            $t->increments('id'); $t->string('nom'); $t->decimal('prix', 10, 2)->default(0); $t->integer('duree_jours')->default(30); $t->string('devise')->default('XOF');
            foreach (['nombre_cv_max', 'nombre_portfolios_max', 'nb_tentatives_modification'] as $c) { $t->integer($c)->default(0); }
            $t->decimal('prix_creation_cv', 10, 2)->default(500); $t->decimal('prix_creation_portfolio', 10, 2)->default(5000);
            foreach (['ia_active', 'offres_temps_reel', 'offres_alertes', 'cv_inclus', 'portfolios_inclus', 'telechargement_bloque'] as $c) { $t->boolean($c)->default(1); }
            foreach (['lettres_max', 'lettres_ia_mois'] as $c) { $t->integer($c)->nullable(); }
        });
        Schema::create('settings', function ($t) { $t->string('setting_key')->primary(); $t->text('setting_value')->nullable(); $t->timestamps(); });
        Schema::create('cv', function ($t) { $t->increments('id'); $t->unsignedInteger('user_id'); $t->integer('template_id'); $t->integer('modele_paye_id')->nullable(); $t->boolean('est_publie')->default(0); $t->integer('nb_modifications')->default(0); $t->dateTime('telecharge_le')->nullable(); $t->timestamps(); });
        Schema::create('portfolios', function ($t) { $t->increments('id'); $t->unsignedInteger('user_id'); $t->integer('template_id'); $t->boolean('est_publie')->default(0); $t->timestamps(); });
        foreach (['cv_templates', 'templates'] as $x) { Schema::create($x, function ($t) { $t->increments('id'); $t->string('nom'); $t->string('file_path'); $t->integer('abonnement_id')->nullable(); }); }
        Schema::create('collaborateurs', function ($t) { $t->increments('id'); $t->string('item_type'); $t->integer('item_id'); $t->integer('user_id'); $t->string('access_level')->default('edit'); $t->integer('nb_modifications')->default(0); $t->timestamps(); });
        foreach (['2026_11_07_000016_create_moyens_paiements_table', '2026_11_07_000017_create_paiement_table', '2026_11_07_000018_create_paiements_table', '2026_11_07_000019_create_paiement_cv_table',
            '2026_12_20_000001_paiements_details_moneroo', '2026_12_21_000001_paiements_numero_payeur'] as $m) {
            (require "$root/database/migrations/$m.php")->up();
        }
        foreach (['paiements', 'paiement', 'paiement_cv'] as $t) {
            if (! Schema::hasColumn($t, 'sceau')) { Schema::table($t, fn ($x) => $x->char('sceau', 64)->nullable()); }
        }
        $connus->setValue(null, []);

        DB::table('abonnements')->insert([['id' => 1, 'nom' => 'BASE', 'prix' => 0, 'nb_tentatives_modification' => 0], ['id' => 2, 'nom' => 'STANDARD', 'prix' => 9999, 'nb_tentatives_modification' => 2], ['id' => 3, 'nom' => 'PREMIUM', 'prix' => 19999, 'nb_tentatives_modification' => 0]]);
        foreach (['cv_templates', 'templates'] as $x) { DB::table($x)->insert([['id' => 1, 'nom' => 'A', 'file_path' => 'x/solo.php', 'abonnement_id' => 1], ['id' => 2, 'nom' => 'B', 'file_path' => 'x/nova.php', 'abonnement_id' => 1], ['id' => 3, 'nom' => 'C', 'file_path' => 'x/mack.php', 'abonnement_id' => 3]]); }
        $fin = now()->addDays(20)->format('Y-m-d H:i:s');
        DB::table('users')->insert([['id' => 7, 'plan' => 1, 'plan_end_date' => null, 'plan_sceau' => null], ['id' => 8, 'plan' => 2, 'plan_end_date' => $fin, 'plan_sceau' => IntegritePaiements::sceauFormule(8, 2, $fin)],
            ['id' => 9, 'plan' => 3, 'plan_end_date' => $fin, 'plan_sceau' => 'faux'], ['id' => 10, 'plan' => 1, 'plan_end_date' => null, 'plan_sceau' => null]]);
        $u = fn (int $id) => User::find($id);
        $h = now()->subHour(); $n = now();
        DB::table('cv')->insert([
            ['id' => 1, 'user_id' => 7, 'template_id' => 1, 'modele_paye_id' => null, 'est_publie' => 0, 'nb_modifications' => 0, 'telecharge_le' => null, 'updated_at' => $n],
            ['id' => 2, 'user_id' => 7, 'template_id' => 2, 'modele_paye_id' => 1, 'est_publie' => 1, 'nb_modifications' => 0, 'telecharge_le' => null, 'updated_at' => $n],
            ['id' => 3, 'user_id' => 8, 'template_id' => 1, 'modele_paye_id' => null, 'est_publie' => 0, 'nb_modifications' => 0, 'telecharge_le' => null, 'updated_at' => $n],
            ['id' => 4, 'user_id' => 8, 'template_id' => 1, 'modele_paye_id' => 1, 'est_publie' => 1, 'nb_modifications' => 2, 'telecharge_le' => $h, 'updated_at' => $n],
            ['id' => 5, 'user_id' => 8, 'template_id' => 1, 'modele_paye_id' => 1, 'est_publie' => 1, 'nb_modifications' => 2, 'telecharge_le' => $n, 'updated_at' => $h],
        ]);

        ok(! Deblocage::cv($u(7), 0, 1) && ! Deblocage::cv($u(7), 1, 1), 'CV nouveau ou jamais payé : filigrane');
        ok(Deblocage::cv($u(7), 2, 1) && ! Deblocage::cv($u(7), 2, 2), 'CV payé dans un modèle : un autre modèle reste un brouillon');
        ok(! Deblocage::cv($u(10), 2, 1), 'identifiant du CV payé d\'une autre personne : sans effet');
        DB::table('collaborateurs')->insert(['item_type' => 'cv', 'item_id' => 2, 'user_id' => 10]);
        ok(Deblocage::cv($u(10), 2, 1), 'CV partagé : droits du propriétaire');
        ok(Deblocage::cv($u(8), 3, 1) && Deblocage::cv($u(8), 0, 2), 'plan payé : pas de filigrane');
        ok(! Deblocage::cv($u(8), 3, 3) && ! Deblocage::cv($u(8), 3, 99), 'modèle d\'un plan supérieur ou inconnu : filigrane');
        ok(! Deblocage::cv($u(8), 4, 1) && Deblocage::cv($u(8), 5, 1), 'modifications épuisées : nouvelle version en brouillon, version déjà téléchargée intacte');
        ok(! Deblocage::cv($u(9), 0, 1), 'plan écrit à la main dans la base (sans sceau) : filigrane');

        DB::table('portfolios')->insert([['id' => 1, 'user_id' => 7, 'template_id' => 1, 'est_publie' => 1], ['id' => 2, 'user_id' => 7, 'template_id' => 1, 'est_publie' => 0], ['id' => 3, 'user_id' => 8, 'template_id' => 1, 'est_publie' => 1]]);
        ok(Deblocage::portfolio($u(7), 1, 'solo') && ! Deblocage::portfolio($u(7), 1, 'nova') && ! Deblocage::portfolio($u(7), 2, 'solo') && ! Deblocage::portfolio($u(7), 0, 'solo'), 'portfolio à l\'unité : seul le modèle payé, seul le portfolio publié');
        ok(! Deblocage::portfolio($u(7), 3, 'solo') && Deblocage::portfolio($u(8), 3, 'nova') && ! Deblocage::portfolio($u(8), 3, 'mack') && ! Deblocage::portfolio($u(8), 3, '../solo'), 'portfolio d\'un autre, modèle supérieur, nom falsifié : filigrane');
    } finally {
        $connus->setValue(null, []);
        config(['database.default' => $avant]);
        DB::purge('d149');
    }

    $p = Filigrane::poser('<html><body><p>Awa</p><script>"</body>"</script></body></html>');
    ok(str_contains($p, '<p>Awa</p>') && str_ends_with($p, '</script></body></html>') && substr_count($p, 'data:image/svg+xml') === 1 && str_contains($p, 'position:fixed!important'), 'filigrane posé juste avant la fin de la page');
    eq($p, Filigrane::poser('<html><body><p>Awa</p><script>"</body>"</script></body></html>'), 'identique d\'un rendu à l\'autre : l\'aperçu se met à jour sans recharger');
    $lu = fn (string $f) => (string) file_get_contents("$root/$f");
    ok(str_contains($lu('app/Services/Portfolio/CvPreviewService.php'), 'Deblocage::cv(') && str_contains($lu('app/Legacy/pub_template_preview.php'), 'Deblocage::portfolio(') && str_contains($lu('app/Legacy/user_cv_preview.php'), 'Deblocage::cv(')
        && str_contains($lu('app/Http/Controllers/PublicPortfolioController.php'), 'Filigrane::poser('), 'tous les aperçus passent par la même règle');
    ok(str_contains($lu('public/js/ph-cloche.js'), 'if (formulaire && !admin)') && str_contains($lu('resources/views/user/portfolio-editor.php'), 'data-sans-cloche'), 'pas de cloche sur les pages de formulaire');
    ok(str_contains($lu('public/js/portfolio-editor-studio.js'), 'right.insertBefore(plus(), ancre); right.insertBefore(publier(), ancre);') && str_contains($lu('resources/views/user/portfolio-editor.php'), 'PF_SLUG_JS && sig === PF_LAST'), 'portfolio : menu « ⋮ » et « Publier » ; partager sans changement n\'utilise aucune modification');
});
