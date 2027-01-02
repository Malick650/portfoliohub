<?php

/** D-144 : services vendus à l'unité, réglés par l'administrateur et gardés en base. Achat, paiement falsifié, double clic, échec rendu, quantités et modifications. */

use App\Http\Middleware\PlanDroit;
use App\Models\User;
use App\Services\Billing\PlanDroits;
use App\Services\Billing\PlanService;
use App\Services\Billing\Tarifs;
use App\Services\Payment\IntegritePaiements;
use App\Services\Payment\PaymentService;
use App\Services\Payment\Recu;
use App\Support\SecretVault;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

group('Services à l\'unité : tarifs, achat et consommation (D-144)', function () {
    $root = dirname(__DIR__, 2);
    $oldDb = config('database.default');
    $connus = (new ReflectionClass(IntegritePaiements::class))->getProperty('colonnes');
    config(['database.connections.d144' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false], 'database.default' => 'd144']);
    DB::purge('d144');
    try {
        Schema::create('users', function ($t) { $t->increments('id'); $t->string('email')->nullable(); $t->string('fullname')->nullable(); $t->string('country')->nullable(); $t->unsignedInteger('plan')->nullable(); $t->dateTime('plan_end_date')->nullable(); $t->timestamps(); });
        Schema::create('abonnements', function ($t) {
            $t->increments('id'); $t->string('nom'); $t->decimal('prix', 10, 2)->default(0); $t->integer('duree_jours')->default(30); $t->string('devise')->default('XOF');
            foreach (['nombre_cv_max', 'nombre_portfolios_max', 'nb_tentatives_modification'] as $c) { $t->integer($c)->default(0); }
            $t->decimal('prix_creation_cv', 10, 2)->default(500); $t->decimal('prix_creation_portfolio', 10, 2)->default(5000);
            foreach (['ia_active', 'offres_temps_reel', 'offres_alertes', 'cv_inclus', 'portfolios_inclus'] as $c) { $t->boolean($c)->default(1); }
            foreach (['lettres_max', 'lettres_ia_mois', 'traductions_mois', 'adaptations_mois', 'imports_ia_mois', 'textes_ia_mois', 'appels_jour', 'appels_mois', 'recherches_jour'] as $c) { $t->integer($c)->nullable(); }
            $t->decimal('prix_traduction', 10, 2)->default(0);
        });
        Schema::create('usage_plan', function ($t) { $t->integer('user_id'); $t->string('droit'); $t->string('periode'); $t->integer('n')->default(0); $t->unique(['user_id', 'droit', 'periode']); });
        Schema::create('settings', function ($t) { $t->string('setting_key')->primary(); $t->text('setting_value')->nullable(); $t->timestamps(); });
        Schema::create('admin_payment_notifications', function ($t) { $t->increments('id'); $t->string('type'); $t->unsignedInteger('user_id'); $t->decimal('montant', 12, 2); $t->string('devise'); $t->string('reference'); $t->boolean('is_read')->default(false); $t->dateTime('created_at')->nullable(); });
        Schema::create('cv', function ($t) { $t->increments('id'); $t->unsignedInteger('user_id'); $t->string('slug'); $t->boolean('est_publie')->default(false); $t->integer('nb_modifications')->default(0); });
        Schema::create('lettres', function ($t) { $t->increments('id'); $t->unsignedInteger('user_id'); });
        foreach (['2026_11_07_000016_create_moyens_paiements_table', '2026_11_07_000017_create_paiement_table', '2026_11_07_000018_create_paiements_table', '2026_11_07_000019_create_paiement_cv_table',
            '2026_12_20_000001_paiements_details_moneroo', '2026_12_21_000001_paiements_numero_payeur'] as $m) {
            (require "$root/database/migrations/$m.php")->up();
        }
        foreach (['paiements', 'paiement', 'paiement_cv'] as $t) {
            if (! Schema::hasColumn($t, 'sceau')) { Schema::table($t, fn ($x) => $x->char('sceau', 64)->nullable()); }
        }
        Schema::table('users', fn ($t) => $t->char('plan_sceau', 64)->nullable());
        $connus->setValue(null, []);

        DB::table('abonnements')->insert([['id' => 1, 'nom' => 'BASIC', 'prix' => 0, 'ia_active' => 0, 'traductions_mois' => null, 'lettres_max' => 1, 'prix_traduction' => 499],
            ['id' => 2, 'nom' => 'PRO', 'prix' => 9999, 'ia_active' => 1, 'traductions_mois' => 1, 'lettres_max' => null, 'prix_traduction' => 0]]);
        $mig = require "$root/database/migrations/2027_01_02_000001_tarifs_unite.php";
        $mig->up();
        DB::table('tarifs_services')->where('code', 'adaptation')->update(['prix' => 350]);
        $mig->up();
        eq([DB::table('tarifs_services')->count(), (float) Tarifs::un('adaptation')['prix'], (float) Tarifs::un('traduction')['prix'], Tarifs::un('creation_cv')['modifications'], Tarifs::un('creation_portfolio')['modifications']],
            [5, 350.0, 499.0, 5, 10], 'migration : cinq services, relancée sans écraser un réglage');
        $basic = DB::table('abonnements')->find(1);
        eq([(int) $basic->extraction_active, $basic->traductions_mois, $basic->adaptations_mois, DB::table('abonnements')->find(2)->adaptations_mois], [0, 0, 0, null], 'migration : un plan sans IA garde les mêmes accès, écrits en clair');

        // ── Réglage par l'administrateur ──
        ok(str_contains((string) Tarifs::enregistrer(['traduction' => ['en_vente' => true, 'prix' => '', 'quantite' => 1, 'modifications' => 3]]), 'écrivez un prix'), 'réglage : prix vide refusé, avec une phrase claire');
        ok(Tarifs::enregistrer(['traduction' => ['en_vente' => true, 'prix' => 0, 'quantite' => 1, 'modifications' => 3]]) !== null && Tarifs::enregistrer(['creation_cv' => ['prix' => 0, 'modifications' => 5]]) !== null, 'réglage : un service en vente ne peut pas valoir 0');
        ok(Tarifs::enregistrer(['lettre' => ['en_vente' => true, 'prix' => 300, 'quantite' => 0, 'modifications' => 3]]) !== null && Tarifs::enregistrer(['lettre' => ['en_vente' => true, 'prix' => 300, 'quantite' => 1, 'modifications' => -2]]) !== null
            && Tarifs::enregistrer(['inconnu' => ['prix' => 1]]) !== null, 'réglage : quantité nulle, modifications négatives et service inconnu refusés');
        eq(Tarifs::enregistrer(['creation_cv' => ['prix' => 600, 'modifications' => 4], 'traduction' => ['en_vente' => true, 'prix' => 499, 'quantite' => 2, 'modifications' => 1], 'lettre' => ['en_vente' => true, 'prix' => 300, 'quantite' => 1, 'sans_limite' => true]]), null, 'réglage : enregistré');
        eq([(float) DB::table('abonnements')->min('prix_creation_cv'), (float) DB::table('abonnements')->max('prix_creation_cv'), Tarifs::un('lettre')['modifications'], Tarifs::contenu(Tarifs::un('traduction'))],
            [600.0, 600.0, null, '2 documents traduits, puis 1 modification pour chacun'], 'réglage : prix gardé en base pour tous les plans, phrase exacte pour le client');

        DB::table('users')->insert([['id' => 7, 'email' => 'awa@example.test', 'fullname' => 'Awa Test', 'plan' => 1], ['id' => 8, 'email' => 'bob@example.test', 'fullname' => 'Bob', 'plan' => 1], ['id' => 9, 'email' => 'eve@example.test', 'fullname' => 'Eve', 'plan' => 2]]);
        IntegritePaiements::scellerFormule(9);
        DB::table('cv')->insert([['id' => 5, 'user_id' => 7, 'slug' => 'a'], ['id' => 6, 'user_id' => 7, 'slug' => 'b'], ['id' => 50, 'user_id' => 8, 'slug' => 'c'], ['id' => 51, 'user_id' => 7, 'slug' => 'd']]);
        DB::table('moyens_paiements')->insert(['id' => 1, 'nom' => 'M', 'mode' => 'Sandbox', 'cle_sandbox' => SecretVault::encrypt('cle-sandbox-de-test'), 'cle_live' => null, 'active' => 1]);
        $awa = User::find(7);
        $eve = User::find(9);
        eq(app(PlanService::class)->forUser($awa)->cvModificationLimit, 0, 'CV : aucune barrière au téléchargement tant que le blocage n\'est pas coché (D-150)');
        (require "$root/database/migrations/2027_01_02_000003_telechargement_bloque.php")->up();
        eq(Tarifs::enregistrer(['creation_cv' => ['prix' => 600, 'modifications' => 4, 'bloque' => true]]), null, 'blocage coché pour un CV payé à l\'unité');
        eq([app(PlanService::class)->forUser($awa)->cvModificationLimit, app(PlanService::class)->forUser($awa)->portfolioModificationLimit, app(PlanService::class)->forUser($eve)->cvModificationLimit], [4, 10, 0],
            'modifications : celles du tarif sans abonnement payant, celles du plan sinon');

        // ── Refus avec le prix ──
        $mw = new PlanDroit();
        $essai = function (User $u, string $droit, array $corps, ?callable $suite = null) use ($mw) {
            $r = Request::create('/x', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($corps));
            $r->setUserResolver(fn () => $u);

            return $mw->handle($r, $suite ?? fn () => response()->json(['success' => true]), $droit);
        };
        $j = json_decode($essai($awa, 'traduction', ['lang' => 'en', 'cv' => ['cv_id' => 5]])->getContent(), true);
        ok(($j['plan_limite'] ?? false) && str_contains($j['achat']['prix'], '499') && $j['achat']['url'] === '/utilisateur/service/traduction', 'refus : le prix, le contenu et la page d\'achat sont donnés');
        $j = json_decode($essai($awa, 'import_ia', [])->getContent(), true);
        ok(($j['plan_limite'] ?? false) && ! isset($j['achat']), 'lecture de documents : jamais vendue, comprise ou non dans le plan');
        DB::table('abonnements')->where('id', 1)->update(['extraction_active' => 1]);
        $i = PlanDroits::pourInterface(User::find(7));
        eq([$code = $essai(User::find(7), 'import_ia', [])->getStatusCode(), $i['extraction'], $i['ia']], [200, true, false], 'case « Lecture de documents » cochée seule : ouverte, suggestions toujours fermées');
        DB::table('abonnements')->where('id', 1)->update(['extraction_active' => 0]);
        $essai($eve, 'traduction', ['lang' => 'en']);
        $j = json_decode($essai($eve, 'traduction', ['lang' => 'en'])->getContent(), true);
        ok(isset($j['achat']) && str_contains($j['message'], 'utilisé toutes'), 'abonné : quota du mois épuisé → achat à l\'unité proposé');

        // ── Achat ──
        $reponses = [];
        $envoye = null;
        $n = 0;
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(function ($req) use (&$reponses, &$envoye, &$n) {
            if (str_ends_with($req->url(), '/payments/initialize')) {
                $envoye = $req->data();
                $id = 'pay_srv' . ++$n;

                return Http::response(['message' => 'ok', 'data' => ['id' => $id, 'checkout_url' => 'https://checkout.moneroo.io/' . $id]], 201);
            }

            return preg_match('#/payments/([^/]+)/verify$#', $req->url(), $m) && isset($reponses[$m[1]]) ? Http::response(['message' => 'ok', 'data' => $reponses[$m[1]]], 200) : Http::response([], 404);
        });
        $svc = app(PaymentService::class);
        $rep = function (string $id, string $marque, int $montant, array $over = []) {
            $r = ph_moneroo_reponse($id, array_replace_recursive(['amount' => $montant, 'capture' => ['amount' => $montant, 'metadata' => ['amount_debited' => (string) $montant, 'fees' => null, 'commission' => null]]], $over));
            $r['metadata'] = ['service' => $marque, 'user_id' => '7'];

            return $r;
        };
        ok(! $svc->initService($awa, 'creation_cv', '::1')['success'] && ! $svc->initService($awa, 'inexistant', '::1')['success'], 'achat : seulement un vrai service');
        $r = $svc->initService($awa, 'traduction', '::1');
        $p = DB::table('paiement_cv')->where('reference', 'pay_srv1')->first();
        eq([$r['success'], $envoye['amount'], $envoye['metadata']['service'], (int) $p->cv_id, $p->service, (int) $p->quantite, (int) $p->modifications, $p->statut], [true, 499, 'traduction/2/1', 0, 'traduction', 2, 1, 'pending'], 'achat : prix et contenu viennent de la base');
        ok(! Tarifs::disponible(7, 'traduction'), 'achat commencé, pas payé : aucun droit');
        $reponses['pay_srv1'] = $rep('pay_srv1', 'traduction/2/1', 499, ['status' => 'pending']);
        eq($svc->initService($awa, 'traduction', '::1')['transaction_ref'] ?? '', 'pay_srv1', 'achat : double clic, même paiement repris');

        $reponses['pay_srv1'] = $rep('pay_srv1', 'lettre/9/x', 499);
        DB::table('paiement_cv')->update(['verifie_le' => now()->subMinute()]);   // le suivi ne relit pas deux fois en 3 secondes
        eq($svc->verify('cv', 'pay_srv1', 7)['payment_status'] ?? '', 'failed', 'paiement fait pour autre chose : refusé');
        $svc->initService($awa, 'traduction', '::1');
        $reponses['pay_srv2'] = $rep('pay_srv2', 'traduction/2/1', 100);
        eq($svc->verify('cv', 'pay_srv2', 7)['payment_status'] ?? '', 'failed', 'montant payé plus petit : refusé');
        $svc->initService($awa, 'traduction', '::1');
        $reponses['pay_srv3'] = $rep('pay_srv3', 'traduction/2/1', 499);
        eq([$svc->verify('cv', 'pay_srv3', 8)['success'], $svc->verify('cv', 'pay_srv3', 7)['payment_status'] ?? ''], [false, 'success'], 'paiement réussi, pour son compte seulement');
        $svc->verify('cv', 'pay_srv3', 7);
        $svc->verifyFromWebhook('pay_srv3');
        eq([Tarifs::solde(7, 'traduction'), (int) DB::table('cv')->sum('est_publie'), DB::table('admin_payment_notifications')->where('type', 'service')->count()], [['documents' => 2, 'modifications' => 0], 0, 1],
            'paiement confirmé plusieurs fois : un seul achat, aucun CV publié');
        $id3 = (int) DB::table('paiement_cv')->where('reference', 'pay_srv3')->value('id');
        $recu = Recu::lire('cv', $id3);
        ok($recu && $recu['objet'] === 'Traduction' && str_starts_with($recu['detail'], '2 documents traduits'), 'reçu : le service et son contenu');
        ok(! IntegritePaiements::documentPaye('cv', 0) && ! \App\Services\Billing\Tarifs::disponible(8, 'traduction'), 'un achat de service ne débloque aucun CV, ni un autre compte');

        // ── Consommation ──
        $code = fn ($rep) => $rep->getStatusCode();
        eq($code($essai($awa, 'traduction', ['lang' => 'en', 'cv' => ['cv_id' => 5]], fn () => response()->json(['success' => false], 503))), 503, 'échec de l\'IA : réponse transmise');
        eq(Tarifs::solde(7, 'traduction')['documents'], 2, 'échec de l\'IA : rien n\'est décompté');
        $suite = [$code($essai($awa, 'traduction', ['lang' => 'en', 'cv' => ['cv_id' => 0]])), $code($essai($awa, 'traduction', ['lang' => 'en', 'cv' => ['cv_id' => 5]])), $code($essai($awa, 'traduction', ['lang' => 'en', 'cv' => ['cv_id' => 6]])),
            $code($essai($awa, 'traduction', ['lang' => 'en', 'cv' => ['cv_id' => 51]]))];
        eq($suite, [200, 200, 200, 403], 'deux documents, une modification : le CV enregistré après coup reste le même document, le troisième est refusé');
        $j = json_decode($essai($awa, 'traduction', ['lang' => 'en', 'cv' => ['cv_id' => 5]])->getContent(), true);
        ok(isset($j['achat']) && str_contains($j['message'], 'modifications comprises'), 'modification de trop : refusée, avec le prix pour continuer');
        eq([$code($essai($awa, 'traduction', ['lang' => 'en', 'cv' => ['cv_id' => 6]])), $code($essai($awa, 'traduction', ['lang' => 'en', 'cv' => ['cv_id' => 6]]))], [200, 403], 'seconde modification refusée');
        eq(Tarifs::cle($awa, 'traduction', ['lang' => 'en', 'cv' => ['cv_id' => 50]]), 'cv:0:en', 'CV d\'un autre compte : jamais pris en compte');

        // ── Tricherie directe en base ──
        DB::table('paiement_cv')->where('id', $id3)->update(['quantite' => 500]);
        ok(! Tarifs::disponible(7, 'traduction'), 'quantité changée dans la base : sceau faux, aucun droit');
        $svc->actualiser('cv', \App\Models\PaiementCv::find($id3));
        $p = DB::table('paiement_cv')->find($id3);
        eq([(int) $p->quantite, (int) $p->modifications, IntegritePaiements::valide('cv', $p)], [2, 1, true], 'relecture chez le prestataire : la vraie quantité est remise');
        DB::table('paiement_cv')->insert(['user_id' => 7, 'cv_id' => 0, 'cv_slug' => 'service:adaptation', 'service' => 'adaptation', 'quantite' => 9, 'modifications' => 9, 'montant' => 350, 'devise' => 'XOF', 'mode' => 'Live', 'statut' => 'success', 'reference' => 'faux']);
        ok(! Tarifs::disponible(7, 'adaptation') && $code($essai($awa, 'adaptation', ['offre_id' => 1])) === 403, 'faux paiement ajouté dans la base : aucun droit');

        // ── Lettre : l'achat donne aussi la place de la garder ; changement de tarif ──
        DB::table('lettres')->insert(['user_id' => 7]);
        ok(isset(PlanDroits::verifier($awa, 'lettre_creation')['achat']), 'lettres du plan atteintes : achat proposé');
        $svc->initService($awa, 'lettre', '::1');
        $reponses['pay_srv4'] = $rep('pay_srv4', 'lettre/1/x', 300);
        $svc->verify('cv', 'pay_srv4', 7);
        ok(PlanDroits::verifier($awa, 'lettre_creation')['ok'], 'lettre achetée : une lettre de plus dans l\'espace');
        Tarifs::enregistrer(['lettre' => ['en_vente' => false, 'prix' => 900, 'quantite' => 1, 'modifications' => 0]]);
        eq(array_map(fn () => $code($essai($awa, 'lettre_ia', ['lettre_id' => 1])), range(1, 4)), [200, 200, 200, 200], 'service retiré de la vente : l\'achat déjà fait garde ses conditions');
        $i = PlanDroits::pourInterface($awa);
        ok($i['ia'] === false && $i['extraction'] === false && $i['traduction'] && $i['lettre'], 'interface : traduction vendue et lettre achetée visibles, suggestions et lecture cachées');
        Tarifs::enregistrer(['adaptation' => ['en_vente' => false, 'prix' => 300, 'quantite' => 1, 'modifications' => 0]]);
        ok(! PlanDroits::pourInterface($awa)['adaptation'] && ! isset(PlanDroits::verifier($awa, 'adaptation')['achat']), 'service ni compris ni vendu : caché et refusé sans prix');
    } finally {
        $connus->setValue(null, []);
        config(['database.default' => $oldDb]);
        DB::purge('d144');
    }
    $routes = (string) file_get_contents($root . '/routes/web.php');
    ok(str_contains($routes, "TarifsController::class)->middleware(['auth', 'admin', 'can.admin:subscriptions'"), 'réglage des tarifs : réservé au droit « abonnements »');
    $page = (string) file_get_contents($root . '/app/Legacy/admin_subscriptions_index.php');
    ok(! str_contains($page, 'illimité"') && ! str_contains($page, '0 = ') && str_contains($page, 'data-sl='), 'formulaire : plus de code à connaître, une case « Sans limite »');
});
