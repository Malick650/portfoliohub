<?php

/** D-098 : plan conseillé avant un paiement à l'unité (choix du plan, phrases vraies, silence après « Ignorer », bilan). */

use App\Http\Controllers\User\PaymentPagesController;
use App\Models\Cv;
use App\Models\Portfolio;
use App\Models\User;
use App\Services\Billing\ConseilAbonnement as Conseil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

group('Plan conseillé avant de payer à l\'unité (D-098)', function () {
    $avant = config('database.default');
    config(['database.connections.d098' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false], 'database.default' => 'd098']);
    DB::purge('d098');
    try {
        $m = require dirname(__DIR__, 2) . '/database/migrations/2026_12_28_000001_conseils_abonnement.php';
        $m->up();
        $m->up();
        Schema::create('abonnements', function ($t) {
            $t->increments('id'); $t->string('nom'); $t->string('devise')->default('XOF'); $t->decimal('prix', 10, 2)->default(0);
            foreach (['duree_jours', 'nombre_cv_max', 'nombre_portfolios_max', 'nb_tentatives_modification'] as $c) { $t->integer($c)->default(0); }
            foreach (['prix_creation_cv', 'prix_creation_portfolio'] as $c) { $t->decimal($c, 10, 2)->default(0); }
            foreach (['cv_inclus', 'portfolios_inclus', 'ia_active', 'offres_temps_reel', 'offres_alertes'] as $c) { $t->boolean($c)->default(1); }
            foreach (['lettres_max', 'traductions_mois', 'adaptations_mois'] as $c) { $t->integer($c)->nullable(); }
        });
        foreach (['cv_templates', 'templates'] as $x) { Schema::create($x, function ($t) { $t->increments('id'); $t->integer('abonnement_id')->nullable(); }); }
        foreach (['cv', 'portfolios'] as $x) {
            Schema::create($x, function ($t) { $t->increments('id'); $t->integer('user_id'); $t->integer('template_id')->nullable(); $t->integer('modele_paye_id')->nullable(); $t->integer('est_publie')->default(0); $t->integer('nb_modifications')->default(0); $t->timestamps(); });
        }
        Schema::create('collaborateurs', function ($t) { $t->increments('id'); $t->string('item_type'); $t->integer('item_id'); $t->integer('user_id'); $t->string('access_level'); $t->integer('nb_modifications')->default(0); });
        Schema::create('paiements', function ($t) { $t->increments('id'); $t->integer('user_id'); $t->integer('abonnement_id'); $t->decimal('montant', 10, 2); $t->string('statut'); $t->dateTime('created_at'); });
        DB::table('abonnements')->insert([
            ['id' => 1, 'nom' => 'BASIC', 'prix' => 0, 'duree_jours' => 0, 'nombre_cv_max' => 1, 'nombre_portfolios_max' => 1, 'nb_tentatives_modification' => 4, 'offres_temps_reel' => 0, 'offres_alertes' => 0],
            ['id' => 2, 'nom' => 'STANDARD', 'prix' => 3000, 'duree_jours' => 30, 'nombre_cv_max' => 2, 'nombre_portfolios_max' => 5, 'nb_tentatives_modification' => 0, 'offres_temps_reel' => 1, 'offres_alertes' => 1],
            ['id' => 3, 'nom' => 'PREMIUM', 'prix' => 20000, 'duree_jours' => 30, 'nombre_cv_max' => 30, 'nombre_portfolios_max' => 8, 'nb_tentatives_modification' => 0, 'offres_temps_reel' => 1, 'offres_alertes' => 1],
        ]);
        foreach (['cv_templates', 'templates'] as $x) { DB::table($x)->insert([['id' => 1, 'abonnement_id' => 1], ['id' => 3, 'abonnement_id' => 3]]); }
        $u = function (int $id, int $plan, ?string $fin = null) { $x = new User(); $x->forceFill(['id' => $id, 'plan' => $plan, 'plan_end_date' => $fin]); $x->exists = true; return $x; };
        $cv = fn (int $uid, int $tpl = 1) => Cv::find(DB::table('cv')->insertGetId(['user_id' => $uid, 'template_id' => $tpl]));
        $pf = fn (int $uid, int $tpl = 1) => Portfolio::find(DB::table('portfolios')->insertGetId(['user_id' => $uid, 'template_id' => $tpl]));
        $libre = $u(1, 1);
        $a = $cv(1);
        $p = $pf(1);

        $c = Conseil::pour($libre, 'portfolio', $p, 8000, 'XOF');
        eq([$c['titre'], $c['plan']['prix'], $c['plan']['detail'], $c['ignorer']], ['Payez 5 000 FCFA de moins avec le plan Standard', '3 000 FCFA', 'Pour 30 jours', 'Ignorer et continuer à 8 000 FCFA'], 'plan moins cher que le portfolio : l\'économie exacte est écrite');
        $c = Conseil::pour($libre, 'cv', $a, 1000, 'XOF');
        ok($c['titre'] === 'Jusqu’à 2 CV et 5 portfolios pour 3 000 FCFA' && ! str_contains(json_encode($c, JSON_UNESCAPED_UNICODE), 'de moins'), 'CV moins cher que le plan : aucune économie annoncée');
        ok(in_array('Modifications illimitées, au lieu de 4', $c['avantages'], true) && in_array('Offres d’emploi cherchées en direct, avec alertes', $c['avantages'], true) && count(preg_grep('/IA|lettres|raductions/', $c['avantages'])) === 0, 'avantages : seulement ce que le plan gratuit n\'a pas');
        ok(str_contains($c['note'], 'ne se renouvelle pas') && str_contains($c['url'], rawurlencode('/utilisateur/apres-abonnement/cv/' . $a->id)), 'durée expliquée, retour vers le document');
        eq(Conseil::pour($libre, 'portfolio', $p, 8000, 'EUR')['titre'], 'Jusqu’à 2 CV et 5 portfolios pour 3 000 FCFA', 'devises différentes : prix jamais comparés');
        eq(\App\Support\Paiement\RetourPaiement::valider('/utilisateur/apres-abonnement/cv/3'), '/utilisateur/apres-abonnement/cv/3', 'adresse de retour acceptée après le paiement');

        eq(Conseil::plan($libre, 'cv', $cv(1, 3))?->id, 3, 'modèle du Premium : le Premium est conseillé, pas le moins cher');
        eq(Conseil::plan($libre, 'cv', $cv(1))?->id, 3, 'troisième CV : le plan limité à 2 n\'est pas conseillé');
        eq([Conseil::pour($u(2, 2, now()->addDays(9)->toDateTimeString()), 'cv', $cv(2), 1000, 'XOF'), Conseil::plan($u(3, 2, now()->subDay()->toDateTimeString()), 'cv', $cv(3))?->id], [null, 2], 'plan payant en cours : rien ; plan terminé : conseillé');
        DB::table('abonnements')->where('id', 2)->update(['nb_tentatives_modification' => 6]);
        eq([Conseil::plan($libre, 'cv', $a, 5)?->id, Conseil::plan($libre, 'cv', $a, 6)?->id], [2, 3], 'modifications déjà faites au-delà du plan : le suivant');
        DB::table('abonnements')->where('id', 2)->update(['nb_tentatives_modification' => 0]);

        // Réponses
        $ctl = app(PaymentPagesController::class);
        $env = function (User $qui, array $d) use ($ctl) { $r = Request::create('/api/utilisateur/conseil-abonnement', 'POST', $d); $r->setUserResolver(fn () => $qui); return $ctl->conseil($r)->getStatusCode(); };
        eq([$env($libre, ['type' => 'cv', 'id' => $a->id]), $env($libre, ['type' => 'cv', 'id' => $a->id]), $env($u(9, 1), ['type' => 'cv', 'id' => $a->id])], [200, 200, 404], 'le document d\'un autre compte est refusé');
        eq(DB::table('conseils_abonnement')->count(), 1, 'deux ouvertures le même jour : comptées une fois');
        $env($libre, ['type' => 'cv', 'id' => $a->id, 'choix' => 'ferme']);
        ok(Conseil::pour($libre, 'cv', $a, 1000, 'XOF') !== null, 'croix : la fenêtre revient au prochain clic');
        $env($libre, ['type' => 'cv', 'id' => $a->id, 'choix' => 'ignore']);
        ok(Conseil::pour($libre, 'cv', $a, 1000, 'XOF') === null && Conseil::pour($libre, 'portfolio', $p, 8000, 'XOF') !== null, 'ignorée : silence pour ce document seulement');
        DB::table('conseils_abonnement')->update(['choix_le' => now()->subHours(25)]);
        ok(Conseil::pour($libre, 'cv', $a, 1000, 'XOF') !== null, '25 heures après : proposée de nouveau');

        $env($libre, ['type' => 'portfolio', 'id' => $p->id, 'choix' => 'accepte']);
        DB::table('conseils_abonnement')->where('choix', 'accepte')->update(['choix_le' => now()->subHour()->toDateTimeString()]);
        $paye = fn (int $uid, int $plan, string $st, $quand) => DB::table('paiements')->insert(['user_id' => $uid, 'abonnement_id' => $plan, 'montant' => 3000, 'statut' => $st, 'created_at' => $quand->toDateTimeString()]);
        $paye(1, 2, 'succes', now()); $paye(1, 2, 'echec', now()); $paye(1, 3, 'succes', now()); $paye(1, 2, 'succes', now()->subDays(3)); $paye(5, 2, 'succes', now());
        $b = Conseil::bilan();
        eq([$b['vues'], $b['acceptes'], $b['ignores'], $b['payes'], $b['montant']], [2, 1, 1, 1, 3000.0], 'bilan : seul l\'abonnement réussi, du même plan et payé après, est compté');

        // Retour après l'abonnement
        $retour = function (User $qui, string $type, int $id, string $site = 'same-origin') use ($ctl) { $r = Request::create('/x', 'GET', [], [], [], ['HTTP_SEC_FETCH_SITE' => $site]); $r->setUserResolver(fn () => $qui); return (string) $ctl->apresAbonnement($r, $type, $id)->headers->get('Location'); };
        $pub = fn (int $id) => (int) DB::table('cv')->where('id', $id)->value('est_publie');
        $abonne = $u(1, 2, now()->addDays(30)->toDateTimeString());
        $retour($libre, 'cv', $a->id);
        $non = $pub($a->id);
        $retour($abonne, 'cv', $a->id, 'cross-site');
        $piege = $pub($a->id);
        $retour($u(2, 2, now()->addDays(9)->toDateTimeString()), 'cv', $a->id);
        $autre = $pub($a->id);
        $ou = $retour($abonne, 'cv', $a->id);
        eq([$non, $piege, $autre, $pub($a->id), str_ends_with($ou, '/utilisateur/cv/' . $a->id . '/edit')], [0, 0, 0, 1, true], 'publié seulement si le plan est payé, par son propriétaire, depuis le site');
        eq((int) DB::table('cv')->where('id', $a->id)->value('modele_paye_id'), 1, 'modèle compris : téléchargement débloqué');
    } finally {
        config(['database.default' => $avant]);
        DB::purge('d098');
    }
    $racine = dirname(__DIR__, 2);
    foreach (['payer-cv', 'payer'] as $v) {
        $s = file_get_contents($racine . '/resources/views/user/' . $v . '.php');
        ok(str_contains($s, 'PHConseil(CONSEIL, () => PAY.lancer())') && str_contains($s, 'json_encode($conseil ?? null, JSON_HEX_TAG'), $v . ' : fenêtre branchée, données protégées');
    }
});
