<?php
/** FedaPay en direct (D-146) : paiement, relecture, fraudes, changement de passerelle. FedaPay est simulé, base en mémoire. */

use App\Http\Controllers\FedapayWebhookController;
use App\Models\User;
use App\Services\Payment\IntegritePaiements;
use App\Services\Payment\MoyensAdmin;
use App\Services\Payment\Passerelles;
use App\Services\Payment\PaymentService;
use App\Support\Paiement\PaiementAffichage;
use App\Support\Paiement\RetraitSuivi;
use App\Support\Paiement\Soldes;
use App\Support\SecretVault;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

group('FedaPay en direct : paiement, relecture et fraudes (D-146)', function () {
    $root = dirname(__DIR__, 2);
    $avant = [config('database.default'), config('cache.default'), config('portfoliohub.integrite')];
    config(['database.connections.fdp' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false], 'database.default' => 'fdp', 'cache.default' => 'array', 'portfoliohub.integrite' => true]);
    DB::purge('fdp');
    $connus = new ReflectionProperty(IntegritePaiements::class, 'colonnes');
    $connusAvant = $connus->getValue();
    $http = Http::getFacadeRoot();
    try {
        $connus->setValue(null, []);
        Schema::create('users', function ($t) { $t->increments('id'); $t->string('email')->nullable(); $t->string('fullname')->nullable(); $t->unsignedInteger('plan')->nullable(); $t->dateTime('plan_end_date')->nullable(); $t->char('plan_sceau', 64)->nullable(); $t->timestamps(); });
        Schema::create('abonnements', function ($t) { $t->increments('id'); $t->string('nom'); $t->decimal('prix', 10, 2)->default(0); $t->integer('duree_jours')->default(30); $t->string('devise')->default('XOF'); });
        Schema::create('settings', function ($t) { $t->increments('id'); $t->string('setting_key')->unique(); $t->text('setting_value')->nullable(); $t->timestamps(); });
        Schema::create('admin_payment_notifications', function ($t) { $t->increments('id'); $t->string('type'); $t->unsignedInteger('user_id'); $t->decimal('montant', 12, 2); $t->string('devise'); $t->string('reference'); $t->boolean('is_read')->default(false); $t->timestamp('created_at')->nullable(); });
        foreach (['2026_11_07_000016_create_moyens_paiements_table', '2026_11_07_000017_create_paiement_table', '2026_11_07_000018_create_paiements_table', '2026_11_07_000019_create_paiement_cv_table',
            '2026_12_20_000001_paiements_details_moneroo', '2026_12_21_000001_paiements_numero_payeur'] as $m) {
            (require "$root/database/migrations/$m.php")->up();
        }
        foreach (['paiements', 'paiement', 'paiement_cv'] as $t) {
            if (! Schema::hasColumn($t, 'sceau')) { Schema::table($t, fn ($x) => $x->char('sceau', 64)->nullable()); }
        }
        DB::table('moyens_paiements')->insert(['id' => 1, 'nom' => 'MONEROO', 'mode' => 'Live', 'cle_live' => SecretVault::encrypt('cle-moneroo-reelle'), 'cle_sandbox' => null, 'active' => 1]);
        eq(Passerelles::moyen('moneroo')?->id, 1, 'avant la mise à jour de la base : la ligne existante est Moneroo, rien ne casse');
        ok(str_contains((string) MoyensAdmin::preparer(['passerelle' => 'fedapay', 'mode' => 'Live'])['erreur'], 'se met à jour'), 'avant la mise à jour : FedaPay demande de patienter');
        $mig = require "$root/database/migrations/2027_01_02_000002_passerelle_des_moyens.php";
        $mig->up();
        $mig->up();
        eq([DB::table('moyens_paiements')->value('passerelle'), SecretVault::decrypt(DB::table('moyens_paiements')->value('cle_live'))], ['moneroo', 'cle-moneroo-reelle'], 'migration : relancée sans effet, clé existante intacte');
        DB::table('users')->insert([['id' => 7, 'email' => 'awa@example.test', 'fullname' => 'Awa Test', 'plan' => 1], ['id' => 8, 'email' => 'bob@example.test', 'fullname' => 'Bob', 'plan' => 1]]);
        DB::table('abonnements')->insert([['id' => 1, 'nom' => 'BASIC', 'prix' => 0, 'devise' => 'XOF'], ['id' => 2, 'nom' => 'PRO', 'prix' => 3000, 'devise' => 'XOF'], ['id' => 3, 'nom' => 'EURO', 'prix' => 10, 'devise' => 'EUR']]);

        // ── FedaPay simulé ──
        $tx = [];
        $n = 100;
        $corps = null;
        $devise = 'XOF';
        $panne = false;
        $appels = [];
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(function ($r) use (&$tx, &$n, &$corps, &$devise, &$panne, &$appels) {
            $u = $r->url();
            $cle = substr($r->header('Authorization')[0] ?? '', 7);
            $appels[] = [parse_url($u, PHP_URL_HOST), $cle];
            if (str_contains($u, 'moneroo.io')) {
                if (str_ends_with($u, '/initialize')) { return Http::response(['data' => ['id' => 'pay_m1', 'checkout_url' => 'https://checkout.moneroo.io/pay_m1']], 201); }

                return Http::response(['data' => ['id' => 'pay_m1', 'status' => 'initiated', 'amount' => 3000, 'currency' => 'XOF', 'environment' => 'production']], 200);
            }
            if ($panne) { return Http::response('panne', 503); }
            $reel = parse_url($u, PHP_URL_HOST) === 'api.fedapay.com';
            if (! str_starts_with($cle, $reel ? 'sk_live_bon' : 'sk_sandbox_bon')) { return Http::response(['message' => 'Erreur d’authentification'], 401); }
            $chemin = parse_url($u, PHP_URL_PATH);
            if ($chemin === '/v1/balances') { return Http::response(['v1/balances' => [['id' => 1, 'currency_id' => 1, 'mode' => 'mtn', 'amount' => 0]]], 200); }
            if (str_starts_with($chemin, '/v1/currencies/')) { return Http::response(['v1/currency' => ['id' => 1, 'name' => 'FCFA', 'iso' => 952, 'code' => $devise]], 200); }
            if ($chemin === '/v1/transactions') {
                $corps = $r->data();
                $id = ++$n;
                $tx[$id] = ['klass' => 'v1/transaction', 'id' => $id, 'reference' => 'trx_' . $id, 'amount' => $corps['amount'], 'status' => 'pending', 'mode' => null, 'currency_id' => 1, 'custom_metadata' => $corps['custom_metadata'],
                    'amount_debited' => null, 'created_at' => '2027-01-02T10:00:00.000Z', 'metadata' => []];

                return Http::response(['v1/transaction' => $tx[$id]], 201);
            }
            if (preg_match('#^/v1/transactions/(\d+)/token$#', $chemin, $m)) {
                return Http::response(['token' => 'jeton', 'url' => ($GLOBALS['__fdp_url'] ?? 'https://process.fedapay.com/') . $m[1]], 200);
            }
            if (preg_match('#^/v1/transactions/(\d+)$#', $chemin, $m)) {
                return isset($tx[$m[1]]) ? Http::response(['v1/transaction' => $tx[$m[1]]], 200) : Http::response(['message' => 'introuvable'], 404);
            }

            return Http::response([], 404);
        });

        // ── Réglage par l'administrateur ──
        ok(MoyensAdmin::preparer(['passerelle' => 'inconnue', 'mode' => 'Live'])['erreur'] !== null && str_contains(MoyensAdmin::preparer(['passerelle' => 'moneroo', 'mode' => 'Live'])['erreur'], 'déjà dans la liste'), 'réglage : passerelle inconnue ou en double refusée');
        ok(str_contains(MoyensAdmin::preparer(['passerelle' => 'fedapay', 'mode' => 'Live', 'cle_live' => 'pk_live_abcdefghijklmn'])['erreur'], 'clé publique'), 'réglage : clé publique reconnue et refusée, avec une phrase claire');
        ok(str_contains(MoyensAdmin::preparer(['passerelle' => 'fedapay', 'mode' => 'Live', 'cle_live' => 'sk_sandbox_bonabcdefghij'])['erreur'], 'sk_live_'), 'réglage : clé d’essai à la place de la clé réelle refusée');
        ok(str_contains(MoyensAdmin::preparer(['passerelle' => 'fedapay', 'mode' => 'Live', 'cle_live' => 'sk_live_fausse_1234567'])['erreur'], '401'), 'réglage : clé essayée chez FedaPay avant d’être gardée');
        ok(str_contains(MoyensAdmin::preparer(['passerelle' => 'fedapay', 'mode' => 'Live', 'active' => '1'])['erreur'], 'manque la clé'), 'réglage : impossible d’encaisser sans clé');
        ok(str_contains(MoyensAdmin::preparer(['passerelle' => 'fedapay', 'mode' => 'Live', 'signature_live' => 'sk_live_bonabcdefghij'])['erreur'], 'signature'), 'réglage : clé secrète collée à la place de la signature refusée');
        $r = MoyensAdmin::preparer(['passerelle' => 'fedapay', 'mode' => 'Live', 'active' => '1', 'cle_live' => 'sk_live_bonabcdefghij', 'cle_sandbox' => 'sk_sandbox_bonabcdefghij', 'signature_live' => 'wh_live_secret1', 'signature_sandbox' => 'wh_sandbox_secret1']);
        eq([$r['erreur'], $r['cols']['passerelle'], SecretVault::decrypt($r['cols']['cle_live'])], [null, 'fedapay', 'sk_live_bonabcdefghij'], 'réglage : FedaPay accepté');
        ok(! str_contains(json_encode($r['cols']), 'sk_live_') && ! str_contains(json_encode($r['cols']), 'wh_live'), 'réglage : toutes les clés sont chiffrées');
        $r2 = MoyensAdmin::preparer(['passerelle' => 'fedapay', 'mode' => 'Live', 'active' => '1']);
        eq([$r2['erreur'], SecretVault::decrypt($r2['cols']['cle_live'] ?? '')], [null, 'sk_live_bonabcdefghij'], 'réglage : clé déjà donnée sur la page Retrait reprise');
        DB::table('moyens_paiements')->update(['active' => 0]);
        DB::table('moyens_paiements')->insert($r['cols'] + ['id' => 2]);
        $etat = json_encode(MoyensAdmin::etat(DB::table('moyens_paiements')->find(2)));
        ok(! str_contains($etat, 'lv1:') && ! str_contains($etat, 'bonabc') && str_contains($etat, 'sk_live_\\u2026ghij') && str_contains($etat, '"live":true'), 'écran : début et fin des clés seulement, jamais leur valeur entière');
        eq(MoyensAdmin::preparer(['mode' => 'Live', 'active' => '1', 'passerelle' => 'moneroo'], DB::table('moyens_paiements')->find(2))['cols']['passerelle'] ?? null, null, 'réglage : la passerelle d’une ligne ne change jamais');

        // ── Paiement ──
        $svc = app(PaymentService::class);
        $awa = User::find(7);
        $r = $svc->initSubscription($awa, 2, '/utilisateur/cv', false);
        eq([$r['success'], $r['transaction_ref'], $r['checkout_url']], [true, 'fpl_101', 'https://process.fedapay.com/101'], 'paiement : ouvert sur la page sécurisée de FedaPay');
        ok(! isset($corps['mode']) && ! isset($corps['customer']['phone_number']), 'paiement : aucun moyen imposé, la page FedaPay montre tous ceux du compte (Mobile Money et cartes)');
        eq([$corps['amount'], $corps['currency'], $corps['custom_metadata']['user_id'], $corps['custom_metadata']['plan_id']], [3000, ['iso' => 'XOF'], '7', '2'], 'paiement : prix de la base, monnaie, compte et plan envoyés');
        $res = null;
        try { $res = $svc->initSubscription($awa, 3); } catch (Throwable $e) { $res = $e->getMessage(); }
        ok(is_string($res) && str_contains($res, 'XOF'), 'paiement : un prix dans une autre monnaie n’est pas envoyé à FedaPay');
        $GLOBALS['__fdp_url'] = 'https://fedapay.com.pirate.test/';
        try { $res = $svc->initSubscription(User::find(8), 2); } catch (Throwable $e) { $res = $e->getMessage(); }
        unset($GLOBALS['__fdp_url']);
        ok(is_string($res) && DB::table('paiements')->where('user_id', 8)->count() === 0, 'paiement : adresse d’un faux FedaPay refusée');
        ok(Passerelles::lienSur('https://sandbox-process.fedapay.com/x') && ! Passerelles::lienSur('http://process.fedapay.com/x') && ! Passerelles::lienSur('https://notfedapay.com/x'), 'adresse : https et vrai domaine seulement');

        // Retour du client : l'adresse ne décide de rien.
        $retour = fn (array $q, ?int $u) => PaymentService::referenceDeRetour(Request::create('/utilisateur/paiement/fin/onglet', 'GET', $q), $u);
        eq([$retour(['id' => '101', 'status' => 'approved'], 7), $retour([], 7), $retour(['id' => '101'], 8), $retour(['id' => '101'], null), $retour(['id' => '999'], 7), $retour(['paymentId' => 'pay_x"<'], 7)],
            ['fpl_101', 'fpl_101', '', '', '', 'pay_x'], 'retour : paiement retrouvé pour son compte seulement, sans numéro aussi');
        eq($svc->verify('abonnement', 'fpl_101', 7)['payment_status'], 'pending', 'retour « approved » écrit dans l’adresse : sans effet tant que FedaPay ne confirme pas');
        eq((int) DB::table('users')->where('id', 7)->value('plan'), 1, 'aucun droit donné avant la confirmation');
        $relire = function (string $ref = 'fpl_101') use ($svc) { DB::table('paiements')->where('reference', $ref)->update(['verifie_le' => null]); return $svc->verify('abonnement', $ref, null)['payment_status'] ?? '?'; };

        // ── Messages de FedaPay ──
        $appeler = function (array $j, string $cle, ?int $t = null, ?string $entete = null) use ($svc) {
            $c = json_encode($j);
            $t ??= time();

            return app(FedapayWebhookController::class)(Request::create('/webhooks/fedapay', 'POST', [], [], [], ['HTTP_X_FEDAPAY_SIGNATURE' => $entete ?? "t=$t,s=" . hash_hmac('sha256', "$t.$c", $cle)], $c), $svc)->getStatusCode();
        };
        $msg = ['name' => 'transaction.approved', 'object' => 'transaction', 'entity' => ['id' => 101, 'status' => 'approved', 'amount' => 3000]];
        eq([$appeler($msg, 'mauvaise-cle'), $appeler($msg, 'wh_live_secret1', time() - 900), $appeler($msg, 'x', null, ''), $appeler($msg, 'x', null, 's=abc'), $appeler($msg, 'x', null, 't=abc,s=abc')], [403, 403, 403, 403, 403], 'message : fausse signature, vieux message rejoué ou en-tête vide refusés');
        eq([$appeler($msg, 'wh_live_secret1'), (int) DB::table('users')->where('id', 7)->value('plan')], [200, 1], 'message signé mais menteur : FedaPay relu, aucun droit donné');

        // ── Refus puis nouvel essai sur la même page ──
        $tx[101]['status'] = 'declined'; $tx[101]['mode'] = 'mtn'; $tx[101]['last_error_code'] = 'INSUFFICIENT_FUND';
        $appeler($msg, 'wh_live_secret1');
        eq(DB::table('paiements')->where('reference', 'fpl_101')->value('statut'), 'echec', 'refus : noté comme échoué');
        $tx[101]['status'] = 'approved'; $tx[101]['amount_debited'] = 3060; $tx[101]['metadata'] = ['paid_phone_number' => ['number' => '22997000000', 'country' => 'bj']];
        // ── Falsifications vues chez le prestataire ──
        foreach (['amount' => 100, 'custom_metadata' => ['user_id' => '8', 'plan_id' => '2']] as $champ => $faux) {
            $garde = $tx[101][$champ];
            $tx[101][$champ] = $faux;
            DB::table('paiements')->where('reference', 'fpl_101')->update(['statut' => 'en_attente', 'motif_echec' => null]);
            eq([$relire(), (int) DB::table('users')->where('id', 7)->value('plan')], ['failed', 1], "fraude : $champ différent refusé, aucun droit");
            eq($relire(), 'failed', 'fraude : un refus du site n’est jamais rattrapé');
            $tx[101][$champ] = $garde;
        }
        Cache::flush();
        $devise = 'GNF';
        DB::table('paiements')->where('reference', 'fpl_101')->update(['statut' => 'en_attente', 'motif_echec' => null]);
        eq([$relire(), (int) DB::table('users')->where('id', 7)->value('plan')], ['failed', 1], 'fraude : autre monnaie refusée');
        Cache::flush();
        $devise = 'XOF';
        DB::table('paiements')->where('reference', 'fpl_101')->update(['statut' => 'echec', 'motif_echec' => 'INSUFFICIENT_FUND']);
        $panne = true;
        eq([$appeler($msg, 'wh_live_secret1'), (int) DB::table('users')->where('id', 7)->value('plan')], [500, 1], 'FedaPay en panne : rien n’est donné, le message sera renvoyé');
        $panne = false;

        // ── Réussite ──
        eq([$appeler($msg, 'wh_live_secret1'), (int) DB::table('users')->where('id', 7)->value('plan')], [200, 2], 'paiement refusé puis réussi sur la même page : plan activé');
        $p = DB::table('paiements')->where('reference', 'fpl_101')->first();
        eq([$p->statut, (float) $p->montant_paye, (float) $p->frais, (float) $p->montant_recu, $p->passerelle, $p->passerelle_ref, $p->moneroo_env, $p->moyen_type, $p->payeur_numero], ['succes', 3060.0, 60.0, 3000.0, 'FedaPay', 'trx_101', 'live', 'mobile_money', '+229 97000000'], 'réussite : montant payé, frais, moyen et référence gardés');
        ok(IntegritePaiements::valide('abonnement', $p), 'réussite : paiement scellé');
        $fin = DB::table('users')->where('id', 7)->value('plan_end_date');
        $appeler($msg, 'wh_live_secret1');
        $svc->verify('abonnement', 'fpl_101', 7);
        eq([DB::table('users')->where('id', 7)->value('plan_end_date'), DB::table('admin_payment_notifications')->count()], [$fin, 1], 'message reçu deux fois : un seul effet');

        // ── Essai et réel ne se mélangent pas ──
        DB::table('paiements')->insert(['user_id' => 8, 'prenom' => 'B', 'nom' => 'B', 'abonnement_id' => 2, 'moyen_paiement_id' => 2, 'reference' => 'fps_101', 'montant' => 3000, 'devise' => 'XOF', 'mode' => 'Live', 'statut' => 'en_attente', 'created_at' => now()]);
        $res = null;
        try { $svc->verify('abonnement', 'fps_101', 8); } catch (Throwable $e) { $res = $e->getMessage(); }
        ok(str_contains((string) $res, 'invalide') && (int) DB::table('users')->where('id', 8)->value('plan') === 1, 'fraude : paiement d’essai présenté comme réel refusé');
        DB::table('paiements')->where('reference', 'fps_101')->delete();

        // ── Base modifiée à la main ──
        DB::table('paiements')->where('reference', 'fpl_101')->update(['user_id' => 8]);
        ok(! IntegritePaiements::valide('abonnement', DB::table('paiements')->where('reference', 'fpl_101')->first()), 'fraude : paiement donné à un autre compte dans la base, sceau faux');
        $svc->actualiser('abonnement', \App\Models\PaiementAbonnement::where('reference', 'fpl_101')->first());
        eq((int) DB::table('paiements')->where('reference', 'fpl_101')->value('user_id'), 7, 'fraude : vrai compte rétabli d’après FedaPay');
        $meta = $tx[101]['custom_metadata'];
        $tx[101]['custom_metadata'] = null;
        DB::table('paiements')->where('reference', 'fpl_101')->update(['user_id' => 8]);
        eq([$svc->actualiser('abonnement', \App\Models\PaiementAbonnement::where('reference', 'fpl_101')->first()), IntegritePaiements::valide('abonnement', DB::table('paiements')->where('reference', 'fpl_101')->first())], ['inconnu', false], 'fraude : sans preuve du compte, la ligne modifiée ne donne rien');
        $tx[101]['custom_metadata'] = $meta;
        $svc->actualiser('abonnement', \App\Models\PaiementAbonnement::where('reference', 'fpl_101')->first());

        // ── Changement de passerelle : chaque paiement est relu chez celui qui l'a encaissé ──
        $r = $svc->initSubscription(User::find(8), 2);
        eq($r['transaction_ref'], 'fpl_103', 'second client chez FedaPay');
        DB::table('moyens_paiements')->update(['active' => DB::raw('CASE WHEN id = 1 THEN 1 ELSE 0 END')]);
        $appels = [];
        $relire('fpl_103');
        eq(array_unique(array_column($appels, 0)), ['api.fedapay.com'], 'retour à Moneroo : un paiement FedaPay est toujours relu chez FedaPay');
        $r = $svc->initSubscription(User::find(8), 2);
        eq($r['transaction_ref'], 'pay_m1', 'retour à Moneroo : un paiement pas commencé repart chez Moneroo');
        DB::table('moyens_paiements')->update(['active' => DB::raw('CASE WHEN id = 2 THEN 1 ELSE 0 END')]);
        $appels = [];
        $relire('pay_m1');
        eq($appels, [['api.moneroo.io', 'cle-moneroo-reelle']], 'FedaPay encaisse : un paiement Moneroo est relu chez Moneroo, avec sa clé');
        eq(RetraitSuivi::cle('live'), 'cle-moneroo-reelle', 'retrait Moneroo : jamais la clé de FedaPay');
        $s = Soldes::parMode()['live'];
        eq([$s['recu'], $s['direct'], $s['retirable']], [3000.0, 3000.0, 0.0], 'retrait : l’argent encaissé par FedaPay n’est pas compté comme disponible chez Moneroo');

        // ── Affichage ──
        $ligne = PaiementAffichage::completer((array) DB::table('paiements')->where('reference', 'fpl_101')->first());
        $admin = json_encode(PaiementAffichage::volet($ligne, true), JSON_UNESCAPED_UNICODE);
        ok(str_contains($admin, 'Statut chez FedaPay') && ! str_contains($admin, 'Moneroo'), 'administration : le bon prestataire est nommé');
        ok(! preg_match('/fedapay|moneroo/i', json_encode(PaiementAffichage::volet($ligne, false))), 'client : aucun nom de prestataire');
        $pagePq = (string) file_get_contents(app_path('Legacy/admin_payment_methods.php'));
        ok(str_contains($pagePq, 'pqArreter(<?= $m[\'id\'] ?>)">Désactiver</button>') && ! str_contains($pagePq, "getElementById('pqActif').disabled"), 'réglage : la passerelle qui encaisse peut être désactivée');
        ok(MoyensAdmin::manque('fedapay', 'Live', null) !== null, 'choix : sans clé, FedaPay ne peut pas encaisser');
    } finally {
        unset($GLOBALS['__fdp_url']);
        Http::swap($http);
        $connus->setValue(null, $connusAvant);
        config(['database.default' => $avant[0], 'cache.default' => $avant[1], 'portfoliohub.integrite' => $avant[2]]);
        DB::purge('fdp');
    }
});

group('Numéros d\'essai des paiements (D-155)', function () {
    $tous = App\Support\Paiement\NumerosEssai::tous();
    $cles = array_map(fn ($n) => $n['passerelle'] . '|' . $n['numero'], $tous);
    ok(count($tous) > 40 && count($cles) === count(array_unique($cles)), 'chaque numéro une seule fois par passerelle');
    eq(array_filter($tous, fn ($n) => ! isset(App\Support\Paiement\NumerosEssai::RESULTATS[$n['resultat']]) || ! ctype_digit($n['numero'])), [], 'numéros en chiffres, résultat connu');
    eq(array_filter(App\Support\Paiement\NumerosEssai::passerelles(), fn ($l) => ! is_file(public_path("img/passerelles/$l.png"))), [], 'une icône pour chaque passerelle');
    $page = (string) file_get_contents(app_path('Legacy/admin_payment_methods.php'));
    ok(str_contains($page, 'admin__numeros_essai.php') && ! str_contains($page, 'sandboxNumbers'), 'moyens de paiement : rangée qui défile à la place de l\'ancien encadré');
});
