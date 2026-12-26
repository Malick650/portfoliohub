<?php
/**
 * Brouillons privés (D-074) et sceaux d'intégrité des paiements et des formules (D-075), 26/12/2026.
 * Base SQLite en mémoire dédiée, Moneroo simulé : aucun appel réseau. Chargé par tests/cv-studio/run.php (après paiements_moneroo.php).
 */

use App\Models\PaiementAbonnement;
use App\Models\PaiementCv;
use App\Models\User;
use App\Services\Billing\Brouillons;
use App\Services\Billing\PlanDroits;
use App\Services\Billing\PlanService;
use App\Services\Payment\IntegritePaiements;
use App\Services\Payment\PaymentService;
use App\Support\SecretVault;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

group('Intégrité des paiements et brouillons privés (D-074, D-075)', function () {
    $root = dirname(__DIR__, 2);
    $oldDb = config('database.default');
    $oldCache = config('cache.default');
    config(['database.connections.inttest' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false], 'database.default' => 'inttest', 'cache.default' => 'array']);
    DB::purge('inttest');
    Cache::flush();
    try {
        Schema::create('users', function ($t) { $t->increments('id'); $t->string('email')->nullable(); $t->string('fullname')->nullable(); $t->unsignedInteger('plan')->nullable(); $t->dateTime('plan_end_date')->nullable(); $t->timestamps(); });
        Schema::create('admin_payment_notifications', function ($t) { $t->increments('id'); $t->string('type'); $t->unsignedInteger('user_id'); $t->decimal('montant', 12, 2); $t->string('devise'); $t->string('reference'); $t->boolean('is_read')->default(false); $t->dateTime('created_at')->nullable(); });
        foreach (['cv', 'portfolios', 'lettres'] as $t) {
            Schema::create($t, function ($t) { $t->increments('id'); $t->unsignedInteger('user_id'); $t->boolean('est_publie')->default(false); $t->timestamps(); });
        }
        foreach (['000001_create_abonnements_table', '000016_create_moyens_paiements_table', '000017_create_paiement_table', '000018_create_paiements_table', '000019_create_paiement_cv_table'] as $m) {
            (require $root . '/database/migrations/2026_11_07_' . $m . '.php')->up();
        }
        foreach (['2026_12_19_000006_abonnements_droits', '2026_12_20_000001_paiements_details_moneroo', '2026_12_21_000001_paiements_numero_payeur', '2026_12_26_000002_journal_securite', '2026_12_26_000003_formules_types_compris'] as $m) {
            (require $root . '/database/migrations/' . $m . '.php')->up();
        }
        DB::table('abonnements')->delete();
        DB::table('abonnements')->insert([
            ['id' => 1, 'nom' => 'Gratuit', 'prix' => 0, 'duree_jours' => 0, 'devise' => 'XOF', 'nombre_portfolios_max' => 1, 'nombre_cv_max' => 1, 'lettres_max' => 1, 'cv_inclus' => 1, 'portfolios_inclus' => 1],
            ['id' => 2, 'nom' => 'Pro', 'prix' => 3000, 'duree_jours' => 30, 'devise' => 'XOF', 'nombre_portfolios_max' => 2, 'nombre_cv_max' => 0, 'lettres_max' => null, 'cv_inclus' => 1, 'portfolios_inclus' => 0],
        ]);
        DB::table('users')->insert([['id' => 7, 'plan' => 2, 'plan_end_date' => now()->addDays(9)], ['id' => 8, 'plan' => 1, 'plan_end_date' => null], ['id' => 9, 'plan' => 2, 'plan_end_date' => now()->subDay()]]);
        DB::table('moyens_paiements')->insert(['id' => 1, 'nom' => 'Test', 'mode' => 'Sandbox', 'cle_sandbox' => SecretVault::encrypt('cle-de-test'), 'cle_live' => null, 'active' => 1]);
        $abo = fn (string $ref, array $x = []) => DB::table('paiements')->insertGetId($x + ['user_id' => 7, 'prenom' => 'A', 'nom' => 'T', 'abonnement_id' => 2, 'moyen_paiement_id' => 1,
            'reference' => $ref, 'montant' => 3000, 'devise' => 'XOF', 'mode' => 'Sandbox', 'statut' => 'succes', 'created_at' => now()->subHour(), 'updated_at' => now()]);
        $ancien = $abo('pay_ancien');

        $mig = require $root . '/database/migrations/2026_12_26_000004_sceaux_integrite.php';
        $mig->up();
        $lire = fn (int $id) => DB::table('paiements')->find($id);
        ok(IntegritePaiements::valide('abonnement', $lire($ancien)) && IntegritePaiements::formuleValide(7), 'migration : paiements et formules existants scellés');
        $reponses = [];
        Http::swap(new \Illuminate\Http\Client\Factory());   // sans les réponses simulées des fichiers précédents
        Http::fake(function ($req) use (&$reponses) {
            preg_match('#/payments/([^/]+)/verify$#', $req->url(), $m);
            $r = $reponses[$m[1] ?? ''] ?? null;

            return $r === 500 ? Http::response('panne', 500) : ($r ? Http::response(['data' => $r], 200) : Http::response(['message' => 'introuvable'], 404));
        });
        $svc = app(PaymentService::class);
        $alertes = fn () => DB::table('admin_payment_notifications')->where('type', 'alerte')->count();

        // ── Montant, compte et formule changés à la main : Moneroo rétablit tout ──
        $reponses['pay_ancien'] = ph_moneroo_reponse('pay_ancien');
        DB::table('paiements')->where('id', $ancien)->update(['montant' => 90000, 'user_id' => 8, 'abonnement_id' => 1]);
        ok(! IntegritePaiements::valide('abonnement', $lire($ancien)), 'base modifiée : le sceau ne correspond plus');
        $mig->up();
        ok(! IntegritePaiements::valide('abonnement', $lire($ancien)), 'relancer la migration ne rescelle pas une ligne falsifiée');
        $svc->controlerReussis();
        $p = $lire($ancien);
        eq([(float) $p->montant, (int) $p->user_id, (int) $p->abonnement_id, IntegritePaiements::valide('abonnement', $p)], [3000.0, 7, 2, true], 'montant, compte et formule repris de Moneroo');
        eq([$alertes(), DB::table('journal_securite')->where('type', 'paiement_falsifie')->count()], [1, 1], 'administration prévenue + journal de sécurité');
        ok(str_contains(\App\Support\Paiement\PaiementNotifs::dernierAdmin()['texte'], 'Alerte de sécurité'), 'notification lisible, pas présentée comme un paiement reçu');

        // ── Faux paiement inventé dans la base ──
        $faux = $abo('pay_invente', ['user_id' => 8]);
        $svc->controlerReussis();
        eq($lire($faux)->statut, 'echec', 'faux paiement : annulé, Moneroo ne le connaît pas');
        $attente = $abo('pay_att', ['statut' => 'en_attente', 'user_id' => 8]);
        $reponses['pay_att'] = ph_moneroo_reponse('pay_att', ['status' => 'pending', 'metadata' => ['user_id' => '8']]);
        DB::table('paiements')->where('id', $attente)->update(['statut' => 'succes']);
        eq([$svc->verify('abonnement', 'pay_att', 8)['payment_status'], $lire($attente)->statut], ['failed', 'echec'], 'paiement en attente marqué « réussi » à la main : refusé dès la première vérification');
        $panne = $abo('pay_panne', ['user_id' => 8]);
        $reponses['pay_panne'] = 500;
        eq([$svc->actualiser('abonnement', PaiementAbonnement::find($panne)), $lire($panne)->statut], ['inconnu', 'succes'], 'Moneroo en panne : rien n\'est annulé, le paiement reste sans droit');

        // ── Paiement scellé que Moneroo n'indique plus réussi : alerte, sans rétrogradation ──
        $reponses['pay_ancien'] = ph_moneroo_reponse('pay_ancien', ['status' => 'failed']);
        $svc->actualiser('abonnement', PaiementAbonnement::find($ancien));
        eq($lire($ancien)->statut, 'succes', 'paiement authentique : jamais annulé tout seul');

        // ── Encaissement inférieur au prix, réponse sans identifiant ──
        $moins = $abo('pay_moins', ['statut' => 'en_attente']);
        $reponses['pay_moins'] = ph_moneroo_reponse('pay_moins', ['capture' => ['amount' => 100]]);
        eq($svc->verify('abonnement', 'pay_moins', 7)['payment_status'], 'failed', 'encaissement inférieur au prix : refusé');
        $abo('pay_sansid', ['statut' => 'en_attente']);
        $reponses['pay_sansid'] = ph_moneroo_reponse('pay_sansid', ['id' => 'autre']);
        $leve = false;
        try { $svc->verify('abonnement', 'pay_sansid', 7); } catch (\RuntimeException) { $leve = true; }
        ok($leve, 'réponse d\'une autre transaction : jamais acceptée');

        // ── Formule donnée directement dans la base ──
        $plans = app(PlanService::class);
        eq($plans->forUser(User::find(7))->price, 3000.0, 'formule scellée : droits de la formule');
        DB::table('users')->where('id', 8)->update(['plan' => 2, 'plan_end_date' => now()->addYear()]);
        eq([$plans->forUser(User::find(8))->price, PlanDroits::pour(User::find(8))['gratuit']], [0.0, true], 'formule payante écrite à la main : aucun droit payant');
        IntegritePaiements::scellerFormule(8);
        eq($plans->forUser(User::find(8))->price, 3000.0, 'formule activée par le site : reconnue');
        DB::table('users')->where('id', 7)->update(['plan_end_date' => now()->addYears(5)]);
        eq($plans->forUser(User::find(7))->price, 0.0, 'date de fin prolongée à la main : formule ignorée');
        IntegritePaiements::scellerFormule(7);
        DB::table('users')->where('id', 8)->update(['plan' => 1, 'plan_end_date' => null]);
        IntegritePaiements::scellerFormule(8);
        $echu = $plans->forUser(User::find(9));
        eq([$echu->expired, $echu->price, $echu->cvMax], [true, 0.0, 1], 'formule échue : droits de la formule gratuite');

        // ── Brouillons privés ──
        foreach ([1, 2] as $i) { DB::table('cv')->insert(['id' => $i, 'user_id' => 8]); }
        $u8 = User::find(8); $u7 = User::find(7);
        eq([Brouillons::horsFormule($u8, 'cv', 1), Brouillons::horsFormule($u8, 'cv', 2), Brouillons::horsFormule($u8, 'cv'), Brouillons::plein($u8, 'cv')], [false, true, true, false],
            '1 CV compris : le premier est compris, le deuxième est un brouillon, la création reste ouverte');
        eq(Brouillons::horsFormule($u7, 'cv', 2), false, 'CV d\'un autre compte : jamais pris pour un brouillon à soi');
        eq([Brouillons::compris($u7, 'cv'), Brouillons::compris($u7, 'portfolio'), Brouillons::horsFormule($u7, 'portfolio')], [null, 0, true], '0 = illimité ; portfolios « non compris » : brouillon dès le premier');
        $x = ['user_id' => 8, 'cv_id' => 2, 'montant' => 500, 'devise' => 'XOF', 'statut' => 'success', 'created_at' => now(), 'updated_at' => now()];
        $pid = DB::table('paiement_cv')->insertGetId(array_intersect_key($x + ['cv_slug' => 'x', 'prenom' => 'A', 'nom' => 'B', 'mode' => 'Sandbox'], array_flip(Schema::getColumnListing('paiement_cv'))));
        eq(Brouillons::horsFormule($u8, 'cv', 2), true, 'faux paiement de CV écrit dans la base : le CV reste un brouillon');
        IntegritePaiements::sceller('cv', $pid);
        eq(Brouillons::horsFormule($u8, 'cv', 2), false, 'CV payé à l\'unité : débloqué');
        for ($i = 3; $i <= 6; $i++) { DB::table('cv')->insert(['id' => $i, 'user_id' => 8]); }
        ok(Brouillons::plein($u8, 'cv'), 'au-delà de 5 brouillons : création refusée');
        DB::table('lettres')->insert([['id' => 1, 'user_id' => 8], ['id' => 2, 'user_id' => 8]]);
        eq([Brouillons::horsFormule($u8, 'lettre', 1), Brouillons::horsFormule($u8, 'lettre', 2)], [false, true], 'lettres : la limite de la formule est appliquée');
    } finally {
        Http::fake();
        config(['database.default' => $oldDb, 'cache.default' => $oldCache]);
        DB::purge('inttest');
    }
    $pub = (string) file_get_contents($root . '/app/Http/Controllers/PublicCvController.php');
    ok(str_contains($pub, '! $isPaid && ! $isOwner && ! $isAdminViewer'), 'page publique : un CV non publié est fermé aux autres');
    ok(! str_contains((string) file_get_contents($root . '/routes/admin_legacy.php'), 'update-status'), 'plus aucune route ne permet de marquer un paiement « réussi » à la main');
});
