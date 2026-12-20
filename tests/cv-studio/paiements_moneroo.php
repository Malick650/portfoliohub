<?php
/**
 * Paiements Moneroo réels et transparents (D-059, 20/12/2026).
 * Réponses Moneroo reproduites d'après la documentation officielle (GET /v1/payments/{id}/verify) et la forme des réponses
 * réelles conservées en base (Fedapay MTN avec frais, Kkiapay carte, PawaPay Cameroun en XAF) ; numéros et identifiants factices.
 * Base SQLite en mémoire dédiée, Moneroo simulé par Http::fake() : aucun appel réseau.
 * Chargé par tests/cv-studio/run.php.
 */

use App\Http\Controllers\MonerooWebhookController;
use App\Services\Payment\MonerooPaiement;
use App\Services\Payment\PaymentService;
use App\Support\Paiement\PaiementAffichage;
use App\Support\SecretVault;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

/** Réponse « verify » au format de la documentation Moneroo, ajustable. */
function ph_moneroo_reponse(string $id, array $over = []): array
{
    $xof = ['name' => 'CFA Franc BCEAO', 'symbol' => 'XOF', 'decimals' => 0, 'code' => 'XOF', 'subunit_to_unit' => 100];
    $base = [
        'id' => $id, 'status' => 'success', 'is_processed' => false, 'processed_at' => null, 'amount' => 3000, 'amount_formatted' => 'F CFA 3,000',
        'currency' => $xof, 'description' => 'Abonnement Pro', 'environment' => 'sandbox', 'initiated_at' => '2026-12-20T10:00:00.000000Z',
        'metadata' => ['plan_id' => '2', 'user_id' => '7'],
        'customer' => ['id' => 'cus1', 'first_name' => 'Awa', 'last_name' => 'Test', 'email' => 'awa@example.test', 'phone' => '22990000000'],
        'capture' => [
            'identifier' => 'cap-1', 'rate' => null, 'phone_number' => ['id' => 'ph1', 'public_id' => 'x', 'phone' => '22997123480', 'country_code' => 'BJ'],
            'failure_message' => null, 'failure_error_code' => null,
            'metadata' => ['network_transaction_id' => null, 'amount_debited' => '3125', 'commission' => '0.04', 'fees' => "F\u{202F}CFA\u{00A0}125", 'selected_payment_method' => 'momo_test'],
            'amount' => 3000, 'amount_formatted' => 'F CFA 3,000', 'currency' => $xof,
            'method' => ['id' => 'm1', 'name' => 'MTN MoMo Benin', 'short_code' => 'mtn_bj'],
            'gateway' => ['id' => 'g1', 'account_name' => 'Acme', 'name' => 'Fedapay (Sandbox)', 'short_code' => 'fedapay_sandbox', 'transaction_id' => 'FDP-998877', 'transaction_status' => 'approved', 'transaction_failure_message' => null],
            'context' => ['ip' => '203.0.113.9', 'user_agent' => ['browser' => 'Chrome'], 'country' => ['code' => 'BJ'], 'local' => 'fr'],
        ],
        'created_at' => '2026-12-20T10:00:00.000000Z',
    ];

    return array_replace_recursive($base, $over);
}

group('Paiements Moneroo — lecture de la réponse réelle (D-059)', function () {
    $l = MonerooPaiement::depuis(ph_moneroo_reponse('pay_mtn'));
    eq($l->statut(), 'success', 'statut lu');
    eq($l->montant(), 3000.0, 'montant demandé (prix du plan)');
    eq($l->montantPaye(), 3125.0, 'montant payé = total débité, frais compris');
    eq($l->frais(), 125.0, 'frais lus dans le texte « F CFA 125 »');
    eq($l->devise(), 'XOF', 'devise lue dans l\'objet currency');
    eq($l->moyenLibelle(), 'MTN MoMo Benin', 'moyen réel : opérateur');
    eq($l->moyenCode(), 'mtn_bj', 'code du moyen');
    eq($l->moyenType(), 'mobile_money', 'type : Mobile Money');
    eq($l->payeurMasque(), '+229 ••••••80', 'numéro masqué (indicatif + 2 derniers chiffres)');
    eq($l->passerelle(), 'Fedapay (Sandbox)', 'passerelle');
    eq($l->passerelleRef(), 'FDP-998877', 'référence de la passerelle');
    eq($l->environnement(), 'sandbox', 'environnement');
    $resume = json_encode($l->resume());
    ok(! str_contains($resume, '97123480') && ! str_contains($resume, '203.0.113.9') && ! str_contains($resume, 'awa@example.test') && ! str_contains($resume, '22990000000'),
        'copie conservée : ni numéro en clair, ni IP, ni e-mail');

    // Carte Kkiapay : frais donnés, total débité absent → montant capturé, aucun numéro de téléphone présenté comme la carte.
    $carte = MonerooPaiement::depuis(ph_moneroo_reponse('pay_card', ['capture' => [
        'metadata' => ['amount_debited' => null, 'commission' => null, 'fees' => "F\u{202F}CFA\u{00A0}120", 'selected_payment_method' => 'visa-non-local'],
        'method' => ['name' => 'Visa / MasterCard XOF', 'short_code' => 'card_xof'], 'gateway' => ['name' => 'Kkiapay (Sandbox)', 'short_code' => 'kkiapay_sandbox'],
    ]]));
    eq($carte->moyenType(), 'carte', 'carte : type');
    eq($carte->moyenLibelle(), 'Visa / MasterCard XOF', 'carte : libellé Moneroo');
    eq($carte->montantPaye(), 3000.0, 'carte : montant capturé (aucune addition supposée)');
    eq($carte->frais(), 120.0, 'carte : frais communiqués');
    eq($carte->payeurMasque(), null, 'carte : pas de 4 derniers chiffres inventés, pas de téléphone à la place');
    $carte4 = MonerooPaiement::depuis(ph_moneroo_reponse('pay_card4', ['capture' => ['method' => ['short_code' => 'card_xof', 'name' => 'Carte'], 'card' => ['last4' => '4242']]]));
    eq($carte4->payeurMasque(), '•••• 4242', 'carte : 4 derniers chiffres affichés seulement s\'ils sont fournis');

    // PawaPay Cameroun : capture en XAF avec un taux.
    $xaf = ['code' => 'XAF', 'symbol' => 'FCFA'];
    $pawa = MonerooPaiement::depuis(ph_moneroo_reponse('pay_cm', ['capture' => ['amount' => 3030, 'currency' => $xaf, 'rate' => 1.01, 'metadata' => ['amount_debited' => null, 'fees' => null, 'commission' => null],
        'method' => ['name' => 'MTN MoMo Cameroon', 'short_code' => 'mtn_cm'], 'gateway' => ['name' => 'PawaPay', 'transaction_id' => 'pp-1']]]));
    eq([$pawa->montantPaye(), $pawa->deviseCapture(), $pawa->taux(), $pawa->montant(), $pawa->devise()], [3030.0, 'XAF', 1.01, 3000.0, 'XOF'],
        'capture dans la devise du payeur : 3030 XAF payés pour 3000 XOF demandés');

    // Forme « retrieve » de la documentation : moyen et passerelle au premier niveau, devise en chaîne.
    $ret = MonerooPaiement::depuis(['id' => 'abc', 'status' => 'success', 'amount' => 100.0, 'currency' => 'USD', 'environment' => 'production',
        'payment_phone_number' => '+1234567890', 'method' => ['name' => 'Credit Card', 'code' => 'cc'], 'gateway' => ['name' => 'Stripe', 'code' => 'stripe']]);
    eq([$ret->devise(), $ret->moyenType(), $ret->passerelle(), $ret->environnement(), $ret->payeurMasque()], ['USD', 'carte', 'Stripe', 'live', null], 'forme « retrieve » comprise');

    eq(MonerooPaiement::nombre('F CFA 3,000'), 3000.0, 'nombre : séparateur de milliers');
    eq(MonerooPaiement::nombre('0.018'), 0.02, 'nombre : un taux n\'est pas pris pour des milliers');
    eq(MonerooPaiement::nombre("1\u{202F}250,50"), 1250.5, 'nombre : espace fine et virgule décimale');
    eq(MonerooPaiement::nombre('aucun'), null, 'nombre : texte sans chiffre');
    eq(MonerooPaiement::depuis(['status' => 'hacked'])->statut(), 'inconnu', 'statut non officiel ramené à « inconnu »');

    // Page d'origine : adresse interne seulement (aucune redirection vers un autre site).
    $R = \App\Support\Paiement\RetourPaiement::class;
    eq($R::valider('/utilisateur/cv/5/edit?x=1#haut', 'site.test'), '/utilisateur/cv/5/edit?x=1', 'retour : chemin interne accepté (ancre retirée)');
    eq($R::valider('https://site.test/utilisateur/cv', 'site.test'), '/utilisateur/cv', 'retour : adresse complète de notre domaine ramenée au chemin');
    eq([$R::valider('https://pirate.example/x', 'site.test'), $R::valider('//pirate.example/x', 'site.test'), $R::valider('/\\pirate.example', 'site.test'),
        $R::valider('javascript:alert(1)', 'site.test'), $R::valider('/utilisateur/payer_cv/a', 'site.test'), $R::valider('/logout', 'site.test'), $R::valider('/a/../api/x', 'site.test')],
        [null, null, null, null, null, null, null], 'retour : autre site, schéma, page de paiement, déconnexion et remontée refusés');
    eq($R::parDefaut('cv', 5), '/utilisateur/cv/5/edit', 'retour par défaut : éditeur du CV');
});

group('Paiements Moneroo — vérification serveur, contrôles et activation unique (D-059)', function () {
    $root = dirname(__DIR__, 2);
    $oldDb = config('database.default');
    $oldSecret = config('portfoliohub.moneroo.webhook_secret');
    config(['database.connections.paytest' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false], 'database.default' => 'paytest']);
    DB::purge('paytest');
    try {
        Schema::create('users', function ($t) { $t->increments('id'); $t->string('email')->nullable(); $t->string('fullname')->nullable(); $t->unsignedInteger('plan')->nullable(); $t->dateTime('plan_end_date')->nullable(); $t->timestamps(); });
        Schema::create('abonnements', function ($t) { $t->increments('id'); $t->string('nom'); $t->decimal('prix', 10, 2)->default(0); $t->integer('duree_jours')->default(30); $t->string('devise')->default('XOF'); });
        Schema::create('admin_payment_notifications', function ($t) { $t->increments('id'); $t->string('type'); $t->unsignedInteger('user_id'); $t->decimal('montant', 12, 2); $t->string('devise'); $t->string('reference'); $t->boolean('is_read')->default(false); $t->dateTime('created_at')->nullable(); });
        Schema::create('cv', function ($t) { $t->increments('id'); $t->unsignedInteger('user_id'); $t->unsignedInteger('template_id')->nullable(); $t->string('slug'); $t->boolean('est_publie')->default(false); $t->integer('nb_modifications')->default(0); $t->unsignedInteger('modele_paye_id')->nullable(); $t->timestamps(); });
        Schema::create('collaborateurs', function ($t) { $t->increments('id'); $t->string('item_type'); $t->unsignedInteger('item_id'); $t->unsignedInteger('user_id'); $t->string('access_level')->default('view'); $t->integer('nb_modifications')->default(0); });
        foreach (['000016_create_moyens_paiements_table', '000017_create_paiement_table', '000018_create_paiements_table', '000019_create_paiement_cv_table'] as $m) {
            (require $root . '/database/migrations/2026_11_07_' . $m . '.php')->up();
        }
        DB::table('paiements')->insert(['user_id' => 7, 'prenom' => 'A', 'nom' => 'T', 'abonnement_id' => 2, 'moyen_paiement_id' => 1, 'reference' => 'pay_ancien',
            'montant' => 3000, 'devise' => 'XOF', 'mode' => 'Sandbox', 'statut' => 'succes', 'date_paiement' => '2026-10-01 12:00:00',
            'metadata' => json_encode(ph_moneroo_reponse('pay_ancien'))]);   // ancien paiement : réponse brute conservée, sans colonnes D-059
        $mig = require $root . '/database/migrations/2026_12_20_000001_paiements_details_moneroo.php';
        $mig->up();
        $mig->up();   // idempotente
        $mig60 = require $root . '/database/migrations/2026_12_21_000001_paiements_numero_payeur.php';
        $mig60->up();
        $mig60->up();   // D-060 : numéro complet du payeur, idempotente
        $toutes = true;
        foreach (['paiements', 'paiement', 'paiement_cv'] as $t) {
            foreach (PaiementAffichage::COLONNES as $c) {
                $toutes = $toutes && Schema::hasColumn($t, $c);
            }
        }
        ok($toutes, 'migration : colonnes D-059 sur les trois tables, idempotente');
        eq((string) DB::table('paiements')->where('reference', 'pay_ancien')->value('statut'), 'succes', 'migration : données existantes intactes');

        DB::table('users')->insert([['id' => 7, 'email' => 'awa@example.test', 'fullname' => 'Awa Test'], ['id' => 8, 'email' => 'bob@example.test', 'fullname' => 'Bob']]);
        DB::table('abonnements')->insert([['id' => 1, 'nom' => 'Gratuit', 'prix' => 0], ['id' => 2, 'nom' => 'Pro', 'prix' => 3000]]);
        DB::table('moyens_paiements')->insert(['id' => 1, 'nom' => 'Mon numéro / mobile money', 'mode' => 'Sandbox', 'cle_sandbox' => SecretVault::encrypt('cle-sandbox-de-test'), 'cle_live' => null, 'active' => 1]);
        DB::table('cv')->insert(['id' => 5, 'user_id' => 7, 'template_id' => 3, 'slug' => 'cv-awa', 'est_publie' => 0]);

        $abo = function (string $ref, array $extra = []) {
            DB::table('paiements')->insert($extra + ['user_id' => 7, 'prenom' => 'A', 'nom' => 'T', 'abonnement_id' => 2, 'moyen_paiement_id' => 1, 'reference' => $ref,
                'montant' => 3000, 'devise' => 'XOF', 'mode' => 'Sandbox', 'statut' => 'en_attente']);
        };
        $reponses = [];
        $appels = 0;
        Http::fake(function ($req) use (&$reponses, &$appels) {
            if (str_ends_with($req->url(), '/payments/initialize')) {
                $GLOBALS['__ph_init'] = ($GLOBALS['__ph_init'] ?? 0) + 1;
                $id = 'pay_new' . $GLOBALS['__ph_init'];
                $GLOBALS['__ph_init_corps'][] = $req->data();

                return Http::response(['message' => 'ok', 'data' => ['id' => $id, 'checkout_url' => 'https://checkout.moneroo.io/' . $id]], 201);
            }
            if (! preg_match('#/payments/([^/]+)/verify$#', $req->url(), $m)) {
                return Http::response(['message' => 'introuvable'], 404);
            }
            $appels++;
            ok($req->hasHeader('Authorization', 'Bearer cle-sandbox-de-test'), 'appel Moneroo avec la clé du mode enregistré');

            return isset($reponses[$m[1]]) ? Http::response(['message' => 'ok', 'data' => $reponses[$m[1]], 'errors' => null], 200) : Http::response(['message' => 'introuvable'], 404);
        });
        $svc = app(PaymentService::class);

        // ── Paiement réussi : activation, détails réels enregistrés ──
        $abo('pay_ok');
        $reponses['pay_ok'] = ph_moneroo_reponse('pay_ok');
        $r = $svc->verify('abonnement', 'pay_ok', 7);
        eq($r['payment_status'] ?? null, 'success', 'réussi : statut renvoyé');
        $p = DB::table('paiements')->where('reference', 'pay_ok')->first();
        eq([(string) $p->statut, (float) $p->montant_paye, (float) $p->frais, (float) $p->montant_recu, $p->moyen_libelle, $p->moyen_type, $p->payeur_masque, $p->passerelle, $p->moneroo_statut],
            ['succes', 3125.0, 125.0, 3000.0, 'MTN MoMo Benin', 'mobile_money', '+229 ••••••80', 'Fedapay (Sandbox)', 'success'], 'réussi : montant payé, frais, moyen réel et numéro masqué enregistrés');
        ok($p->paye_le !== null && $p->verifie_le !== null, 'réussi : dates de paiement et de vérification');
        ok(! str_contains((string) $p->metadata, '97123480') && ! str_contains((string) $p->metadata, '203.0.113.9'), 'réussi : metadata sans numéro en clair ni IP');
        eq((int) DB::table('users')->where('id', 7)->value('plan'), 2, 'réussi : abonnement activé');
        eq(DB::table('admin_payment_notifications')->count(), 1, 'réussi : une notification administrateur');

        // ── Idempotence : navigateur + webhook + relance → aucun second effet, aucun nouvel appel ──
        $avant = $appels;
        $svc->verify('abonnement', 'pay_ok', 7);
        $svc->verifyFromWebhook('pay_ok');
        eq(DB::table('admin_payment_notifications')->count(), 1, 'idempotence : pas de seconde activation');
        eq($appels, $avant, 'idempotence : paiement vérifié, plus d\'appel à Moneroo');

        // ── Un autre compte ne peut pas vérifier ce paiement ──
        eq($svc->verify('abonnement', 'pay_ok', 8)['success'], false, 'navigateur : paiement d\'un autre compte introuvable');

        // ── Refus : montant, devise absente, environnement, compte, plan ──
        $cas = [
            'pay_montant' => [['amount' => 100], 'montant différent'],
            'pay_devise' => [['currency' => null], 'devise différente'],
            'pay_env' => [['environment' => 'live'], 'environnement'],
            'pay_compte' => [['metadata' => ['user_id' => '8']], 'autre compte'],
            'pay_plan' => [['metadata' => ['plan_id' => '1']], 'élément payé différent'],
        ];
        DB::table('users')->where('id', 7)->update(['plan' => 1]);
        foreach ($cas as $ref => [$over, $motif]) {
            $abo($ref);
            $rep = ph_moneroo_reponse($ref, $over);
            if (array_key_exists('currency', $over) && $over['currency'] === null) {
                unset($rep['currency']);
            }
            $reponses[$ref] = $rep;
            $r = $svc->verify('abonnement', $ref, 7);
            $row = DB::table('paiements')->where('reference', $ref)->first();
            ok(($r['payment_status'] ?? '') === 'failed' && $row->statut === 'echec' && str_contains((string) $row->motif_echec, $motif), "refus : $motif → échec motivé");
        }
        eq((int) DB::table('users')->where('id', 7)->value('plan'), 1, 'refus : aucun abonnement activé');
        eq(DB::table('admin_payment_notifications')->count(), 1, 'refus : aucune notification de paiement');

        // ── Le montant payé envoyé par le navigateur est ignoré : seule la référence compte ──
        $abo('pay_attente');
        $reponses['pay_attente'] = ph_moneroo_reponse('pay_attente', ['status' => 'pending', 'capture' => ['method' => ['name' => 'Moov Money Benin', 'short_code' => 'moov_bj']]]);
        eq($svc->verify('abonnement', 'pay_attente', 7)['payment_status'], 'pending', 'en attente : reste en attente');
        $row = DB::table('paiements')->where('reference', 'pay_attente')->first();
        eq([$row->statut, $row->moneroo_statut, $row->moyen_libelle], ['en_attente', 'pending', 'Moov Money Benin'], 'en attente : moyen déjà enregistré, rien activé');

        $abo('pay_annule');
        $reponses['pay_annule'] = ph_moneroo_reponse('pay_annule', ['status' => 'cancelled', 'capture' => ['failure_message' => 'Annulé par le client']]);
        eq($svc->verify('abonnement', 'pay_annule', 7)['payment_status'], 'failed', 'annulé : échec');
        eq((string) DB::table('paiements')->where('reference', 'pay_annule')->value('motif_echec'), 'Annulé par le client', 'annulé : motif enregistré');

        // ── Moneroo renvoie une autre transaction : refus ──
        $abo('pay_autre');
        $reponses['pay_autre'] = ph_moneroo_reponse('pay_xyz');
        try {
            $svc->verify('abonnement', 'pay_autre', 7);
            fail('autre transaction : une exception était attendue');
        } catch (RuntimeException $e) {
            ok(DB::table('paiements')->where('reference', 'pay_autre')->value('statut') === 'en_attente', 'autre transaction renvoyée : refusée, rien activé');
        }

        // ── Ancien paiement déjà réussi sans détails : complété sans second effet ──
        $reponses['pay_ancien'] = ph_moneroo_reponse('pay_ancien');
        $svc->verify('abonnement', 'pay_ancien', 7);
        $row = DB::table('paiements')->where('reference', 'pay_ancien')->first();
        ok($row->moyen_libelle === 'MTN MoMo Benin' && (float) $row->montant_paye === 3125.0 && DB::table('admin_payment_notifications')->count() === 1, 'ancien paiement : détails complétés, aucun effet rejoué');
        DB::table('paiements')->where('reference', 'pay_ancien')->update(PaiementAffichage::COLONNES ? array_fill_keys(PaiementAffichage::COLONNES, null) : []);

        // ── CV : publication + modèle payé, détails carte ──
        DB::table('paiement_cv')->insert(['user_id' => 7, 'cv_id' => 5, 'cv_slug' => 'cv-awa', 'montant' => 500, 'devise' => 'XOF', 'mode' => 'Sandbox',
            'moneroo_payment_id' => 'pay_cv', 'reference' => 'pay_cv', 'statut' => 'pending']);
        $reponses['pay_cv'] = ph_moneroo_reponse('pay_cv', ['amount' => 500, 'metadata' => ['cv_id' => '5', 'user_id' => '7', 'plan_id' => null],
            'capture' => ['amount' => 500, 'metadata' => ['amount_debited' => null, 'fees' => 'F CFA 20'], 'method' => ['name' => 'Visa / MasterCard XOF', 'short_code' => 'card_xof']]]);
        eq($svc->verify('cv', 'pay_cv', 7)['payment_status'], 'success', 'CV : paiement carte accepté');
        $cvRow = DB::table('paiement_cv')->where('reference', 'pay_cv')->first();
        $cv = DB::table('cv')->where('id', 5)->first();
        ok((int) $cv->est_publie === 1 && (int) $cv->modele_paye_id === 3 && $cvRow->moyen_type === 'carte' && $cvRow->payeur_masque === null && (float) $cvRow->frais === 20.0,
            'CV : publié, modèle payé mémorisé, carte sans chiffres inventés, frais enregistrés');

        // ── Webhook : signature, événement, re-vérification ──
        config(['portfoliohub.moneroo.webhook_secret' => 'secret-webhook-test']);
        $abo('pay_hook');
        $reponses['pay_hook'] = ph_moneroo_reponse('pay_hook');
        $corps = json_encode(['event' => 'payment.success', 'data' => ['id' => 'pay_hook', 'amount' => 1, 'status' => 'success']]);
        $envoyer = function (string $corps, ?string $sig) {
            $req = Request::create('/webhooks/moneroo', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'] + ($sig !== null ? ['HTTP_X_MONEROO_SIGNATURE' => $sig] : []), $corps);

            return app(MonerooWebhookController::class)($req, app(PaymentService::class));
        };
        eq($envoyer($corps, 'faux')->getStatusCode(), 403, 'webhook : signature fausse refusée (403)');
        eq($envoyer($corps, null)->getStatusCode(), 403, 'webhook : signature absente refusée');
        eq(DB::table('paiements')->where('reference', 'pay_hook')->value('statut'), 'en_attente', 'webhook refusé : rien activé');
        eq($envoyer($corps, hash_hmac('sha256', $corps, 'secret-webhook-test'))->getStatusCode(), 200, 'webhook : signature HMAC-SHA256 du corps brut acceptée');
        $hook = DB::table('paiements')->where('reference', 'pay_hook')->first();
        ok($hook->statut === 'succes' && $hook->moyen_libelle === 'MTN MoMo Benin', 'webhook : re-vérifié auprès de Moneroo puis activé avec le moyen réel (le montant du corps est ignoré)');
        eq($envoyer($corps, hash_hmac('sha256', $corps, 'secret-webhook-test'))->getStatusCode(), 200, 'webhook en double : 200, sans effet');
        eq(DB::table('admin_payment_notifications')->count(), 3, 'webhook en double : une seule activation');
        $payout = json_encode(['event' => 'payout.success', 'data' => ['id' => 'pay_attente']]);
        $avant = $appels;
        eq($envoyer($payout, hash_hmac('sha256', $payout, 'secret-webhook-test'))->getStatusCode(), 200, 'webhook « payout » : accusé sans traitement');
        eq($appels, $avant, 'webhook « payout » : aucun appel de paiement');

        // ── Relance planifiée : un paiement en attente devenu réussi est appliqué une fois ──
        DB::table('paiements')->where('reference', 'pay_attente')->update(['created_at' => now()->subMinutes(30)]);
        $reponses['pay_attente'] = ph_moneroo_reponse('pay_attente');
        DB::table('users')->where('id', 7)->update(['plan' => 1]);
        $b = $svc->relancerEnAttente(48, 50);
        ok($b['reussis'] === 1 && (int) DB::table('users')->where('id', 7)->value('plan') === 2, 'relance : paiement en attente devenu réussi appliqué');

        // ── Rattrapage : lecture seule par défaut, --apply ne remplit que les colonnes vides ──
        DB::table('paiements')->insert(['user_id' => 7, 'prenom' => 'A', 'nom' => 'T', 'abonnement_id' => 2, 'moyen_paiement_id' => 1, 'reference' => 'pay_oublie',
            'montant' => 3000, 'devise' => 'XOF', 'mode' => 'Sandbox', 'statut' => 'en_attente', 'created_at' => now()->subDays(10),
            'metadata' => json_encode(ph_moneroo_reponse('pay_oublie'))]);
        $avantAppels = $appels;
        Artisan::call('ph:paiements-rattrapage', ['--sans-moneroo' => true]);
        $sortie = Artisan::output();
        ok(DB::table('paiements')->where('reference', 'pay_ancien')->value('moyen_libelle') === null, 'rattrapage : lecture seule par défaut');
        ok(str_contains($sortie, 'PAYÉ MAIS NON ACTIVÉ'), 'rattrapage : paiement réussi chez Moneroo mais en attente ici signalé');
        Artisan::call('ph:paiements-rattrapage', ['--sans-moneroo' => true, '--apply' => true]);
        $anc = DB::table('paiements')->where('reference', 'pay_ancien')->first();
        $oub = DB::table('paiements')->where('reference', 'pay_oublie')->first();
        ok($anc->moyen_libelle === 'MTN MoMo Benin' && (float) $anc->montant_paye === 3125.0 && (string) $anc->paye_le === '2026-10-01 12:00:00', 'rattrapage --apply : ancien paiement complété (date d\'origine)');
        ok(str_contains((string) $anc->metadata, '22997123480'), 'rattrapage : metadata existante jamais modifiée');
        ok($oub->statut === 'en_attente' && $oub->moyen_libelle === null && (int) DB::table('users')->where('id', 7)->value('plan') === 2, 'rattrapage : paiement en attente jamais activé ni complété automatiquement');
        eq($appels, $avantAppels, 'rattrapage --sans-moneroo : aucun appel à Moneroo');

        // ── Lancement : reprise du même paiement, verrou, page d'origine (D-059) ──
        $user8 = \App\Models\User::find(8);
        DB::table('users')->where('id', 8)->update(['plan' => 1]);
        $GLOBALS['__ph_init'] = 0;
        $GLOBALS['__ph_init_corps'] = [];
        $r1 = $svc->initSubscription($user8, 2, '/utilisateur/cv/5/edit?onglet=design', true);
        $p1 = DB::table('paiements')->where('reference', 'pay_new1')->first();
        ok(($r1['success'] ?? false) && $r1['checkout_url'] === 'https://checkout.moneroo.io/pay_new1' && $r1['reprise'] === false, 'lancement : paiement créé');
        ok($p1 && $p1->checkout_url === 'https://checkout.moneroo.io/pay_new1' && $p1->retour_url === '/utilisateur/cv/5/edit?onglet=design' && $p1->moneroo_statut === 'initiated',
            'lancement : lien Moneroo, page d\'origine et étape « initié » enregistrés');
        ok(str_ends_with((string) ($GLOBALS['__ph_init_corps'][0]['return_url'] ?? ''), '/utilisateur/paiement/fin/fenetre'), 'lancement : retour Moneroo vers la page de fin (fenêtre)');
        $reponses['pay_new1'] = ph_moneroo_reponse('pay_new1', ['status' => 'pending', 'metadata' => ['user_id' => '8']]);
        $r2 = $svc->initSubscription($user8, 2, null, true);
        ok(($r2['reprise'] ?? false) === true && $r2['transaction_ref'] === 'pay_new1' && $r2['checkout_url'] === 'https://checkout.moneroo.io/pay_new1', 'croix puis « Reprendre » : MÊME paiement, même lien');
        eq($GLOBALS['__ph_init'], 1, 'reprise : aucun second paiement créé chez Moneroo');
        eq(DB::table('paiements')->where(['user_id' => 8, 'statut' => 'en_attente'])->count(), 1, 'reprise : aucune ligne en double');
        eq((string) DB::table('paiements')->where('reference', 'pay_new1')->value('moneroo_statut'), 'pending', 'reprise : étape « en cours » enregistrée (visible par l\'administrateur)');
        $v = $svc->verify('abonnement', 'pay_new1', 8);
        ok(($v['etape'] ?? '') === 'pending' && ($v['retour_url'] ?? '') === '/utilisateur/cv/5/edit?onglet=design', 'vérification : étape et page d\'origine renvoyées au propriétaire');
        $appelsAvant = $appels;
        $reponses['pay_new1'] = ph_moneroo_reponse('pay_new1', ['status' => 'cancelled', 'metadata' => ['user_id' => '8']]);
        $vc = $svc->verify('abonnement', 'pay_new1', 8);
        ok(($vc['payment_status'] ?? '') === 'pending' && DB::table('paiements')->where('reference', 'pay_new1')->value('statut') === 'en_attente',
            'suivi du navigateur : une lecture de moins de 3 s suffit (Moneroo n\'est pas sollicité à chaque appel)');
        eq($appels, $appelsAvant, 'suivi du navigateur : aucun appel Moneroo dans les 3 s');
        $svc->verifyFromWebhook('pay_new1');
        ok(DB::table('paiements')->where('reference', 'pay_new1')->value('statut') === 'echec', 'webhook : interroge toujours Moneroo, même juste après le suivi');
        DB::table('paiements')->where('reference', 'pay_new1')->update(['statut' => 'en_attente', 'moneroo_statut' => 'pending', 'verifie_le' => now()->subMinute()]);
        \Illuminate\Support\Carbon::setTestNow(now()->addSeconds(5));
        $r3 = $svc->initSubscription($user8, 2, 'https://pirate.example/vol', false);
        ok(($r3['transaction_ref'] ?? '') === 'pay_new2' && DB::table('paiements')->where('reference', 'pay_new1')->value('statut') === 'echec', 'paiement annulé chez Moneroo : enregistré, nouveau paiement créé');
        ok(DB::table('paiements')->where('reference', 'pay_new2')->value('retour_url') === null, 'page d\'origine d\'un autre site refusée');
        ok(str_ends_with((string) ($GLOBALS['__ph_init_corps'][1]['return_url'] ?? ''), '/utilisateur/paiement/fin/onglet'), 'téléphone : retour Moneroo dans le même onglet');
        $reponses['pay_new2'] = ph_moneroo_reponse('pay_new2', ['metadata' => ['user_id' => '8']]);
        \Illuminate\Support\Carbon::setTestNow(now()->addSeconds(5));
        $r4 = $svc->initSubscription($user8, 2, null, true);
        ok(($r4['payment_status'] ?? '') === 'success' && ($r4['deja_paye'] ?? false) && (int) DB::table('users')->where('id', 8)->value('plan') === 2 && $GLOBALS['__ph_init'] === 2,
            'paiement déjà payé à la reprise : appliqué une fois, aucun nouveau paiement');
        $verrou = \Illuminate\Support\Facades\Cache::lock('ph-paiement:abonnement:8:2', 30);
        $verrou->get();
        $svc->attenteVerrou = 0;
        $r5 = $svc->initSubscription($user8, 2, null, true);
        $verrou->release();
        ok(($r5['success'] ?? true) === false && str_contains($r5['message'] ?? '', 'déjà en cours'), 'verrou : deux lancements simultanés impossibles');
        $svc->attenteVerrou = 8;

        // ── Page de fin (adresse de retour donnée à Moneroo) ──
        $req = Request::create('/utilisateur/paiement/fin/fenetre', 'GET', ['paymentId' => 'pay_new2', 'paymentStatus' => 'success']);
        $req->setUserResolver(fn () => $user8);
        $vue = app(\App\Http\Controllers\User\PaymentPagesController::class)->fin($req, 'fenetre');
        $html = $vue->getContent();
        ok(str_contains($html, '/utilisateur/paiement/2?payment_return=1&amp;paymentId=pay_new2') && str_contains($html, "BroadcastChannel('ph-paiement')") && str_contains($html, 'location.origin'),
            'page de fin : prévient la page de départ (même site), sinon y renvoie');
        $req2 = Request::create('/utilisateur/paiement/fin/onglet', 'GET', ['paymentId' => 'pay_new2']);
        $req2->setUserResolver(fn () => $user8);
        $redir = app(\App\Http\Controllers\User\PaymentPagesController::class)->fin($req2, 'onglet');
        ok(str_ends_with($redir->headers->get('Location'), '/utilisateur/paiement/2?payment_return=1&paymentId=pay_new2'), 'page de fin (téléphone) : renvoi vers la page de paiement qui vérifie');
        $req3 = Request::create('/utilisateur/paiement/fin/onglet', 'GET', ['paymentId' => 'pay_ok']);
        $req3->setUserResolver(fn () => $user8);
        ok(str_contains(app(\App\Http\Controllers\User\PaymentPagesController::class)->fin($req3, 'onglet')->headers->get('Location'), '/utilisateur/transactions'),
            'page de fin : la référence d\'un autre compte ne révèle rien');

        \Illuminate\Support\Carbon::setTestNow();
        // ── Administration en direct ──
        $live = app(\App\Http\Controllers\Admin\PaiementsLiveController::class);
        $v1 = json_decode($live->version()->getContent(), true)['v'] ?? '';
        $v1b = json_decode($live->version()->getContent(), true)['v'] ?? '';
        DB::table('paiements')->where('reference', 'pay_new2')->update(['moneroo_statut' => 'pending']);
        $v2 = json_decode($live->version()->getContent(), true)['v'] ?? '';
        ok($v1 !== '' && $v1 === $v1b && $v1 !== $v2, 'administration : l\'empreinte change dès qu\'une étape de paiement change');
        eq([PaiementAffichage::etape('en_attente', 'initiated'), PaiementAffichage::etape('pending', 'pending'), PaiementAffichage::etape('echec', 'cancelled'), PaiementAffichage::etape('succes', 'success')],
            ['Initié', 'En cours', 'Annulé', 'Réussi'], 'étapes affichées : Initié, En cours, Annulé, Réussi');

        // ── Affichage de l'historique ──
        $vu = PaiementAffichage::completer((array) DB::table('paiements')->where('reference', 'pay_ok')->first());
        eq([$vu['montant_affiche'], $vu['moyen_affiche'], $vu['verifie']], [3125.0, 'MTN MoMo Benin', true], 'historique : montant payé et moyen réel affichés');
        $nv = PaiementAffichage::completer(['montant' => 3000, 'devise' => 'XOF', 'moyen_libelle' => null, 'verifie_le' => null, 'moneroo_statut' => null]);
        eq([$nv['montant_affiche'], $nv['moyen_affiche'], $nv['verifie']], [3000.0, 'Non vérifié auprès de Moneroo', false], 'historique : paiement non vérifié signalé, jamais « Mon numéro / mobile money »');
        $user = file_get_contents($root . '/resources/views/user/transactions.php');
        $admin = file_get_contents($root . '/app/Legacy/admin_payment_history.php');
        ok(str_contains($user, "montant_affiche") && str_contains($user, 'PHTxVolet') && ! str_contains($admin, "\$tx['moyen_nom']?:") && str_contains($admin, "PaiementAffichage::volet(\$t, true)"),
            'historiques utilisateur et administrateur : montant payé, frais, moyen réel (volet de détail D-060)');
    } finally {
        Http::fake();
        config(['database.default' => $oldDb, 'portfoliohub.moneroo.webhook_secret' => $oldSecret]);
        DB::purge('paytest');
    }
});
