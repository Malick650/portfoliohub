<?php

/** D-143 : formule d'un nouveau compte, choix de la formule à l'inscription, e-mails de fin d'abonnement, de paiement abandonné et de proposition. */

use App\Services\Billing\PlanService;
use App\Services\RelancesAbonnement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

function relancesBase(callable $f): void
{
    $avant = [config('database.default'), config('mail.default'), config('app.url')];
    config(['database.connections.d143' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false],
        'database.default' => 'd143', 'mail.default' => 'array', 'app.url' => 'https://exemple.test']);
    DB::purge('d143');
    Mail::purge('array');
    Illuminate\Support\Facades\Cache::forget('ph.settings');
    try {
        Schema::create('users', function ($t) { $t->id(); $t->string('fullname'); $t->string('email'); $t->integer('role')->default(App\Models\User::ROLE_USER); $t->integer('plan')->default(0); $t->dateTime('plan_end_date')->nullable();
            $t->boolean('is_active')->default(1); $t->boolean('is_blocked')->default(0); $t->boolean('is_guest')->default(0); $t->dateTime('created_at'); });
        Schema::create('settings', function ($t) { $t->increments('id'); $t->string('setting_key')->unique(); $t->text('setting_value')->nullable(); $t->timestamps(); });
        Schema::create('abonnements', function ($t) { $t->integer('id')->primary(); $t->string('nom'); $t->string('devise')->default('XOF'); $t->decimal('prix', 10, 2); $t->integer('duree_jours')->default(30); });
        foreach (['paiements' => 'abonnement_id', 'paiement_cv' => 'cv_slug', 'paiement' => 'portfolio_slug'] as $n => $c) {
            Schema::create($n, function ($t) use ($c) { $t->id(); $t->integer('user_id'); $t->integer('collab_user_id')->nullable(); $t->string($c); $t->decimal('montant', 10, 2)->default(1000); $t->string('devise')->default('XOF');
                $t->string('mode')->default('Live'); $t->string('statut'); $t->dateTime('created_at'); });
        }
        foreach (['cv_relance_log', 'portfolio_relance_log'] as $n) {
            Schema::create($n, function ($t) { $t->id(); $t->integer('user_id'); $t->dateTime('sent_at'); });
        }
        Carbon::setTestNow(Carbon::today('UTC')->setTime(11, 0));
        $f(fn () => collect(Mail::mailer('array')->getSymfonyTransport()->messages())->map(fn ($m) => $m->getOriginalMessage()->getTo()[0]->getAddress() . ' | ' . $m->getOriginalMessage()->getSubject())->all());
    } finally {
        Carbon::setTestNow();
        Illuminate\Support\Facades\Cache::forget('ph.settings');
        config(['database.default' => $avant[0], 'mail.default' => $avant[1], 'app.url' => $avant[2]]);
        DB::purge('d143');
    }
}

group('Abonnements — nouveau compte, fin, paiement abandonné, proposition (D-143)', function () {
    relancesBase(function (callable $boite) {
        DB::table('abonnements')->insert([['id' => 1, 'nom' => 'Depart', 'prix' => 4999], ['id' => 2, 'nom' => 'Grand', 'prix' => 9999]]);
        eq(PlanService::depart(), 0, 'aucun plan à 0 : un nouveau compte n\'a aucun plan, jamais un plan payant offert');
        eq(PlanService::suiteInscription(0), '/utilisateur/abonnement', 'aucun plan à 0, rien choisi : on demande de prendre un abonnement');
        eq(PlanService::suiteInscription(2), '/utilisateur/paiement/2', 'plan payant choisi : paiement');
        DB::table('abonnements')->insert(['id' => 3, 'nom' => 'Zero', 'prix' => 0]);
        eq([PlanService::depart(), PlanService::suiteInscription(0), PlanService::suiteInscription(3)], [3, null, null], 'plan à 0 : attribué d\'office, sans paiement');

        $u = fn (int $id, int $plan, ?string $fin, string $cree, array $plus = []) => DB::table('users')->insert($plus + ['id' => $id, 'fullname' => "Nom$id", 'email' => "u$id@exemple.test", 'plan' => $plan, 'plan_end_date' => $fin, 'created_at' => $cree]);
        $ilya = fn (string $s) => now()->modify($s)->toDateTimeString();
        $u(1, 1, $ilya('+2 days'), $ilya('-100 days'));                     // fin proche
        $u(2, 1, $ilya('-1 day'), $ilya('-100 days'));                      // finie
        $u(3, 1, $ilya('+20 days'), $ilya('-100 days'));                    // tranquille
        $u(4, 3, null, $ilya('-100 days'));                                 // paiement abandonné
        $u(5, 3, null, $ilya('-10 days'));                                  // proposition
        $u(6, 3, null, $ilya('-10 days'), ['is_guest' => 1]);               // visiteur : rien
        $u(7, 3, null, $ilya('-100 days'));                                 // abandon puis achat réussi : rien
        $u(8, 3, null, $ilya('-100 days'));                                 // abandon en mode d'essai : rien
        $u(9, 3, null, $ilya('-10 days'), ['role' => App\Models\User::ROLE_ADMIN]);
        DB::table('paiement_cv')->insert([
            ['user_id' => 4, 'cv_slug' => 'a', 'statut' => 'failed', 'mode' => 'Live', 'created_at' => $ilya('-5 hours')],
            ['user_id' => 4, 'cv_slug' => 'a', 'statut' => 'pending', 'mode' => 'Live', 'created_at' => $ilya('-6 hours')],
            ['user_id' => 7, 'cv_slug' => 'b', 'statut' => 'failed', 'mode' => 'Live', 'created_at' => $ilya('-8 hours')],
            ['user_id' => 7, 'cv_slug' => 'b', 'statut' => 'success', 'mode' => 'Live', 'created_at' => $ilya('-7 hours')],
            ['user_id' => 8, 'cv_slug' => 'c', 'statut' => 'failed', 'mode' => 'Sandbox', 'created_at' => $ilya('-7 hours')],
        ]);
        eq(RelancesAbonnement::envoyer(), ['fin' => 2, 'abandon' => 1, 'offre' => 1, 'erreurs' => 0], 'un e-mail par situation, aux bonnes personnes seulement');
        $l = implode("\n", $boite());
        ok(str_contains($l, 'u1@exemple.test | Votre abonnement Depart se termine le') && str_contains($l, 'u2@exemple.test | Votre abonnement Depart est terminé')
            && str_contains($l, 'u4@exemple.test | Votre paiement n’est pas terminé') && str_contains($l, 'u5@exemple.test'), 'nom du plan lu dans la base');
        ok(! preg_match('/u[36789]@/', $l), 'ni abonné en cours, ni visiteur, ni achat abouti, ni essai, ni administrateur');
        eq(array_sum(RelancesAbonnement::envoyer()), 0, 'second passage : rien de répété');
        ok(RelancesAbonnement::recemment(4) && ! RelancesAbonnement::recemment(3), 'les rappels de CV et de portfolio attendent 48 heures après un e-mail d\'abonnement');
        Carbon::setTestNow(Carbon::today('UTC')->addDays(12)->setTime(23, 0));
        eq(array_sum(RelancesAbonnement::envoyer()), 0, 'jamais la nuit');
    });
    $src = '';
    foreach (['app/Http/Controllers/Auth/RegisterController.php', 'app/Http/Controllers/Auth/OAuthController.php', 'app/Support/Visiteur.php'] as $f) {
        $src .= file_get_contents(base_path($f));
    }
    ok(! str_contains($src, "Abonnement::orderBy('prix')->first()") && ! str_contains($src, "Abonnement::orderBy('prix')->value('id')"), 'aucune création de compte ne prend le plan le moins cher');
});
