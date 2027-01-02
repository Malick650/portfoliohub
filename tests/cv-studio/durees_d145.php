<?php

/** D-145 : durée d'un plan à 0, comptes jamais payés, cases des e-mails automatiques. */

use App\Models\User;
use App\Services\Billing\PlanService;
use App\Services\EnvoisAuto;
use App\Services\Payment\IntegritePaiements;
use App\Services\RelancesAbonnement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

group('Durée des plans à 0, comptes jamais payés, cases des e-mails (D-145)', function () {
    $connus = (new ReflectionClass(IntegritePaiements::class))->getProperty('colonnes');
    $cache = config('cache.default');
    config(['cache.default' => 'array']);   // réglages lus dans un cache à part : les groupes lancés en même temps ne se gênent pas
    relancesBase(function (callable $boite) use ($connus) {
        $connus->setValue(null, []);
        Schema::table('users', function ($t) { $t->char('plan_sceau', 64)->nullable(); $t->dateTime('updated_at')->nullable(); $t->string('password')->nullable(); $t->string('username')->nullable(); $t->string('remember_token')->nullable(); });
        Schema::table('abonnements', function ($t) { $t->integer('nombre_cv_max')->default(3); $t->integer('nombre_portfolios_max')->default(3); $t->decimal('prix_creation_cv', 10, 2)->default(500); $t->decimal('prix_creation_portfolio', 10, 2)->default(5000); $t->integer('nb_tentatives_modification')->default(0); });
        Schema::create('usage_plan', function ($t) { $t->integer('user_id'); $t->string('droit'); $t->char('periode', 7); $t->integer('n')->default(0); $t->unique(['user_id', 'droit', 'periode']); });
        DB::table('abonnements')->insert([['id' => 1, 'nom' => 'STANDARD', 'prix' => 9999, 'duree_jours' => 30], ['id' => 3, 'nom' => 'ESSAI', 'prix' => 0, 'duree_jours' => 7]]);
        $cree = function (int $id, int $plan, array $plus = []) {
            DB::table('users')->insert($plus + ['id' => $id, 'fullname' => "Nom$id", 'email' => "u$id@exemple.test", 'plan' => $plan, 'created_at' => now()->subDays(100)]);

            return User::find($id);
        };
        $svc = app(PlanService::class);

        // ── Plan à 0 pour 7 jours ──
        PlanService::demarrer($cree(1, 3));
        $u = User::find(1);
        eq([$svc->forUser($u)->daysLeft, $svc->forUser($u)->expired, IntegritePaiements::formuleValide(1), PlanService::dejaUtilise($u, DB::table('abonnements')->find(3))], [7, false, true, true], 'plan à 0 pour 7 jours : la durée commence à la création du compte, une seule fois');
        DB::table('users')->where('id', 1)->update(['plan_end_date' => now()->subDays(2)]);
        IntegritePaiements::scellerFormule(1);
        $s = $svc->forUser(User::find(1));
        eq([$s->expired, $s->cvMax, $s->cvInclus], [true, 0, false], 'plan à 0 terminé : ses droits s\'arrêtent vraiment');
        DB::table('users')->where('id', 1)->update(['plan' => 1, 'plan_end_date' => now()->subDay()]);
        IntegritePaiements::scellerFormule(1);
        $u = User::find(1);
        eq([$svc->forUser($u)->cvInclus, PlanService::dejaUtilise($u, DB::table('abonnements')->find(3))], [false, true], 'abonnement payé terminé : l\'essai déjà pris ne revient pas');
        DB::table('abonnements')->where('id', 3)->update(['duree_jours' => 0]);
        eq([$svc->forUser($u)->cvInclus, PlanService::dejaUtilise($u, DB::table('abonnements')->find(3))], [true, false], 'plan à 0 « sans limite » : il prend la suite, et peut être repris');
        PlanService::demarrer($cree(2, 3));
        eq([User::find(2)->plan_end_date, $svc->forUser(User::find(2))->daysLeft], [null, null], 'plan à 0 sans limite : aucune date de fin');

        // ── Comptes STANDARD jamais payés ──
        foreach ([10, 11, 12] as $i) { $cree($i, 1); IntegritePaiements::scellerFormule($i); }
        $cree(13, 1, ['is_guest' => 1]);
        $cree(14, 1, ['role' => User::ROLE_ADMIN]);
        $cree(15, 1, ['plan_end_date' => now()->addDays(4)]);
        DB::table('paiements')->insert(['user_id' => 12, 'abonnement_id' => '1', 'statut' => 'succes', 'created_at' => now()->subDays(100)]);
        eq([RelancesAbonnement::finNonPayes(30, 100, false), DB::table('users')->whereIn('id', [10, 11])->whereNotNull('plan_end_date')->count()], [['concernes' => 2, 'dates' => 0, 'envoyes' => 0, 'erreurs' => 0], 0], 'sans accord : comptés seulement');
        $n = count($boite());
        eq(RelancesAbonnement::finNonPayes(30, 1, true), ['concernes' => 2, 'dates' => 1, 'envoyes' => 1, 'erreurs' => 0], 'petits lots possibles');
        eq(RelancesAbonnement::finNonPayes(30, 100, true)['dates'], 1, 'lot suivant : seulement ceux qui restent');
        eq(RelancesAbonnement::finNonPayes(30, 100, true), ['concernes' => 0, 'dates' => 0, 'envoyes' => 0, 'erreurs' => 0], 'relancé : plus rien à faire');
        $s = $svc->forUser(User::find(10));
        eq([$s->daysLeft, $s->expired, $s->cvMax, IntegritePaiements::formuleValide(10)], [31, false, 3, true], 'accès gardé jusqu\'à la fin du trentième jour, sceau refait');
        eq([DB::table('users')->whereIn('id', [12, 13, 14])->whereNotNull('plan_end_date')->count(), count($boite()) - $n], [0, 2], 'client qui a payé, visiteur et administrateur : intacts ; un seul e-mail par compte');
        ok(str_contains(implode($boite()), 'u10@exemple.test | Votre abonnement STANDARD reste ouvert jusqu’au'), 'e-mail : la date est dans le sujet');

        // ── Cases de l'administrateur ──
        EnvoisAuto::regler('depart', false);
        $cree(16, 1);
        eq(RelancesAbonnement::finNonPayes(30, 100, true), ['concernes' => 1, 'dates' => 1, 'envoyes' => 0, 'erreurs' => 0], 'case décochée : date posée, aucun e-mail');
        $cree(20, 1, ['plan_end_date' => now()->addDays(2)]);
        foreach (['fin', 'abandon', 'offre', 'cv', 'portfolio'] as $c) { EnvoisAuto::regler($c, false); }
        eq([RelancesAbonnement::envoyer(), \App\Services\Relances::envoyer('cv'), \App\Services\Relances::envoyer('portfolio')],
            [['fin' => 0, 'abandon' => 0, 'offre' => 0, 'erreurs' => 0], ['envoyes' => 0, 'erreurs' => 0], ['envoyes' => 0, 'erreurs' => 0]], 'toutes les cases décochées : rien ne part');
        EnvoisAuto::regler('fin', true);
        eq(RelancesAbonnement::envoyer(), ['fin' => 2, 'abandon' => 0, 'offre' => 0, 'erreurs' => 0], 'case recochée : seulement cette sorte repart');
        ok(! EnvoisAuto::regler('inconnu', true) && ! EnvoisAuto::actif('inconnu'), 'sorte inconnue refusée');
    });
    config(['cache.default' => $cache]);
    $connus->setValue(null, []);
    $root = dirname(__DIR__, 2);
    ok(str_contains((string) file_get_contents($root . '/routes/web.php'), "EnvoisAutoController::class)->middleware(['auth', 'admin', 'can.admin:subscriptions'"), 'cases : réservées au droit « abonnements »');
});
