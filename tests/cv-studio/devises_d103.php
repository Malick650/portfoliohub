<?php

/** D-103 : argent en plusieurs monnaies, devise d'affichage, retraits réservés avant l'envoi. */

use App\Models\Setting;
use App\Support\Paiement\Devises;
use App\Support\Paiement\PaiementAffichage;
use App\Support\Paiement\RetraitSuivi;
use App\Support\Paiement\Soldes;
use App\Support\Paiement\TauxChange;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

group('D-103 — un paiement, sa valeur réelle en francs CFA', function () {
    $p = fn (array $x) => array_values(Devises::valeurs($x + ['montant' => 3000, 'devise' => 'XOF', 'verifie_le' => '2026-12-27', 'montant_recu' => 3000, 'devise_recue' => 'XOF']));
    eq($p(['montant_paye' => 3125, 'devise_payee' => 'XOF', 'frais' => 125]), [3000.0, 3125.0, 125.0], 'franc CFA : reçu, payé, frais');
    eq($p(['montant_paye' => 3030, 'devise_payee' => 'XAF', 'taux_change' => 1.01]), [3000.0, 3030.0, 0.0], 'Cameroun : 3 030 payés, 3 000 crédités');
    eq($p(['montant_paye' => 4.57, 'devise_payee' => 'EUR', 'taux_change' => 0.001524]), [3000.0, 2997.72, 0.0], 'euro : parité fixe 655,957');
    eq($p(['montant_paye' => 5.10, 'devise_payee' => 'USD', 'frais' => 0.10, 'taux_change' => 0.001667]), [3000.0, 3060.0, 60.0], 'dollar : converti au taux vraiment appliqué par la passerelle, frais compris');
    eq($p(['montant_paye' => 5.0, 'devise_payee' => 'USD', 'frais' => 0.10, 'taux_change' => 0.001667]), [3000.0, 3000.0, 60.0], 'dollar, frais à part du montant payé (carte)');
    eq(array_values(Devises::valeurs(['montant' => 10, 'devise' => 'USD', 'verifie_le' => 'x', 'montant_recu' => 10, 'devise_recue' => 'USD', 'montant_paye' => 6000, 'devise_payee' => 'XOF'])), [6000.0, 6000.0, 0.0], 'prix en dollars payé en francs CFA : la somme payée fait foi');
    eq(array_values(Devises::valeurs(['montant' => 10, 'devise' => 'USD'])), [null, null, null], 'aucun taux connu : jamais deviné');
    eq([Devises::montant(3000, 'XOF'), Devises::montant(3000, 'xaf'), Devises::montant(4.57, 'EUR'), Devises::montant(5, 'USD'), Devises::nom('GNF')], ['3 000 FCFA', '3 000 FCFA', '4,57 €', '5 $ US', 'GNF'], 'écriture : FCFA, centimes gardés');
    $l = \App\Services\Payment\MonerooPaiement::depuis(['capture' => ['rate' => '0.001524']]);
    eq($l->taux(), 0.001524, 'taux lu sans être arrondi à deux décimales (0,00 avant)');
});

group('D-103 — soldes, devise d\'affichage et retraits', function () {
    $avant = config('database.default');
    config(['database.connections.d103' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''], 'database.default' => 'd103']);
    DB::purge('d103');
    Cache::forget('ph.settings');
    Devises::oublier();
    Devises::$administration = true;
    $http = function (array $r) {
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake($r);
    };
    try {
        Schema::create('settings', function ($t) { $t->id(); $t->string('setting_key'); $t->text('setting_value')->nullable(); $t->timestamps(); });
        Schema::create('paiement_cv', function ($t) {
            $t->id(); $t->integer('user_id'); $t->string('reference')->nullable(); $t->decimal('montant', 12, 2); $t->string('devise')->nullable(); $t->string('mode'); $t->string('statut'); $t->dateTime('created_at')->nullable();
            $t->string('verifie_le')->nullable(); $t->string('moneroo_env')->nullable(); $t->decimal('montant_paye', 14, 2)->nullable(); $t->string('devise_payee')->nullable(); $t->decimal('frais', 14, 2)->nullable();
            $t->decimal('montant_recu', 14, 2)->nullable(); $t->string('devise_recue')->nullable(); $t->decimal('taux_change', 14, 6)->nullable(); $t->string('moyen_libelle')->nullable();
        });
        Schema::create('retraits', function ($t) { $t->id(); $t->string('reference')->nullable(); $t->decimal('montant', 12, 2); $t->string('devise')->default('XOF'); $t->string('mode'); $t->string('statut'); $t->string('moneroo_payout_id')->nullable(); $t->string('motif_echec')->nullable(); $t->text('metadata')->nullable(); $t->dateTime('processed_at')->nullable(); $t->timestamps(); });
        Schema::create('moyens_paiements', function ($t) { $t->id(); $t->boolean('active'); $t->text('cle_live')->nullable(); $t->text('cle_sandbox')->nullable(); });
        DB::table('moyens_paiements')->insert(['active' => 1, 'cle_live' => \App\Support\SecretVault::encrypt('k'), 'cle_sandbox' => null]);
        $n = 0;
        $pay = function (array $x) use (&$n) {
            DB::table('paiement_cv')->insert($x + ['user_id' => 1, 'reference' => 'p' . ++$n, 'montant' => 3000, 'devise' => 'XOF', 'mode' => 'live', 'statut' => 'success', 'verifie_le' => '2026-12-27', 'montant_recu' => 3000, 'devise_recue' => 'XOF', 'created_at' => now()]);
        };
        $pay(['montant_paye' => 3125, 'devise_payee' => 'XOF', 'frais' => 125]);
        $pay(['montant_paye' => 3030, 'devise_payee' => 'XAF']);
        $pay(['montant_paye' => 4.57, 'devise_payee' => 'EUR']);
        $pay(['montant_paye' => 5.10, 'devise_payee' => 'USD', 'frais' => 0.10, 'taux_change' => 0.001667]);
        $pay(['montant' => 10, 'devise' => 'USD', 'verifie_le' => null, 'montant_recu' => null, 'devise_recue' => null]);
        $s = Soldes::parMode()['live'];
        eq([$s['nb'], $s['recu'], $s['paye'], $s['frais'], $s['non_convertis']], [5, 12000.0, 12212.72, 185.0, 1], 'quatre monnaies : total exact, le paiement impossible à convertir est à part');
        $r = fn (array $x) => DB::table('retraits')->insertGetId($x + ['montant' => 1000, 'mode' => 'live', 'statut' => 'success', 'reference' => 'RET-X' . random_int(1, 1e9)]);
        $r([]); $r(['devise' => 'XAF', 'statut' => 'pending']); $r(['statut' => 'initiated']); $r(['statut' => 'statut_inconnu']); $r(['statut' => 'failed']);
        $r(['mode' => 'sandbox', 'devise' => 'USD', 'montant' => 100]);
        $t = Soldes::parMode();
        eq([$t['live']['retire'], $t['live']['en_cours'], $t['live']['retirable']], [1000.0, 3000.0, 8000.0], 'retrait en attente, envoyé ou de statut inconnu : toujours réservé');
        eq([$t['sandbox']['retire'], $t['sandbox']['retraits_hors']], [0.0, 1], 'retrait d\'essai en dollars jamais soustrait comme des francs CFA');
        $id = $r(['devise' => 'USD', 'montant' => 5]);
        eq(Soldes::retirable('live'), 0.0, 'retrait réel dans une monnaie inconnue du site : plus rien n\'est retirable');
        DB::table('retraits')->delete($id);
        $v = \App\Services\Commande\Ventes::lignes('live', time() - 86400, time() + 86400);
        eq([array_sum(array_column($v, 'montant')), $v[4]['hors'], $v[0]['devise']], [12000.0, '10 $ US', 'FCFA'], 'centre de commandement : mêmes règles, monnaie d\'origine gardée');

        // Devise d'affichage
        $choisir = function (string $d) { Setting::put('devise_affichage', $d); Devises::oublier(); };
        eq(Devises::total(655957), '655 957 FCFA', 'franc CFA par défaut');
        $choisir('EUR');
        eq([Devises::total(655957), Devises::total(3000), Devises::parFcfa('EUR'), Devises::parFcfa('GNF')], ['1 000,00 €', '4,57 €', 655.957, null], 'euro : parité fixe ; devise hors liste refusée');
        Devises::$administration = false;
        eq(Devises::total(3000), '3 000 FCFA', 'chez le client : toujours en francs CFA');
        Devises::$administration = true;
        $tx = PaiementAffichage::completer((array) DB::table('paiement_cv')->first());
        eq([$tx['montant_lisible'], $tx['montant_reel'], $tx['fcfa_paye']], ['4,76 €', '3 125 FCFA', 3125.0], 'historique : montant dans la devise choisie, somme réelle à côté');
        $choisir('USD');
        eq([Devises::affichage(), Devises::total(3000)], ['XOF', '3 000 FCFA'], 'dollar sans taux officiel : on reste en francs CFA, jamais un taux inventé');
        $bce = fn (string $jour, string $usd) => ['*' => Http::response("<Cube time='$jour'><Cube currency='USD' rate='$usd'/><Cube currency='GBP' rate='0.85'/><Cube currency='CHF' rate='0.93'/><Cube currency='CAD' rate='1.50'/></Cube>")];
        $http($bce(date('Y-m-d'), '1.10'));
        eq([TauxChange::actualiser(), Devises::total(655957), Devises::montant(5.1, 'USD')], [true, '1 100,00 $ US', '5,10 $ US'], 'taux officiel lu : 655 957 FCFA = 1 000 € = 1 100 $');
        $http($bce(date('Y-m-d'), '11.0'));
        eq([TauxChange::actualiser(), TauxChange::pour('USD')], [false, 1.1], 'taux aberrant : refusé, le dernier bon est gardé');
        $http(['*' => Http::response('panne', 500)]);
        eq([TauxChange::actualiser(), TauxChange::pour('USD')], [false, 1.1], 'service en panne : dernier bon taux gardé');
        Setting::put('taux_change', json_encode(['date' => date('Y-m-d', time() - 20 * 86400), 'taux' => ['USD' => 1.1]]));
        Devises::oublier();
        eq(Devises::affichage(), 'XOF', 'taux trop ancien : retour au franc CFA');
        $choisir('ZZZ');
        eq(Devises::affichage(), 'XOF', 'devise inconnue en base : franc CFA');
        eq(Soldes::parMode()['live']['recu'], 12000.0, 'les soldes et le contrôle des retraits ne dépendent jamais de la devise affichée');

        // Vérification d'un retrait
        $lire = fn (array $d) => $http(['*' => Http::response(['data' => $d + ['status' => 'success', 'amount' => 2000, 'currency' => 'XOF', 'metadata' => ['reference' => 'RET-A']]])]);
        $id = $r(['montant' => 2000, 'statut' => 'pending', 'reference' => 'RET-A', 'moneroo_payout_id' => 'po_a']);
        $verif = fn () => [RetraitSuivi::verifier((array) DB::table('retraits')->find($id), 'k')['success'], DB::table('retraits')->where('id', $id)->value('statut')];
        foreach ([['amount' => 20], ['currency' => 'USD'], ['metadata' => ['reference' => 'RET-B']], ['status' => 'failed', 'amount' => 20]] as $x) {
            $lire($x);
            eq($verif(), [false, 'pending'], 'retrait différent chez Moneroo (' . json_encode($x) . ') : ni validé, ni libéré');
        }
        $lire([]);
        eq($verif(), [true, 'success'], 'retrait identique : validé');
        $id2 = $r(['montant' => 2000, 'statut' => 'failed', 'reference' => 'RET-C', 'motif_echec' => 'Pas parti : vérifié sur Moneroo par un administrateur.']);
        $lire(['metadata' => ['reference' => 'RET-C']]);
        eq([RetraitSuivi::rattacher('po_c')?->statut, DB::table('retraits')->find($id2)->moneroo_payout_id], ['pending', 'po_c'], 'déclaré non parti par erreur, connu de Moneroo : réservé de nouveau');
        $id3 = $r(['montant' => 2000, 'statut' => 'failed', 'reference' => 'RET-D', 'motif_echec' => 'Moneroo a refusé le retrait']);
        $lire(['metadata' => ['reference' => 'RET-D']]);
        eq(RetraitSuivi::rattacher('po_d'), null, 'retrait refusé : jamais rouvert');

        $src = (string) file_get_contents(dirname(__DIR__, 2) . '/app/Legacy/admin_api_admin_retraits_create.php');
        ok(substr_count($src, 'INSERT INTO retraits') === 1 && strpos($src, 'INSERT INTO retraits') < strpos($src, '->initialiser($payload)') && strpos($src, 'Soldes::retirable(') < strpos($src, 'INSERT INTO retraits'),
            'retrait : solde contrôlé, ligne réservée, puis seulement l\'envoi');
    } finally {
        config(['database.default' => $avant]);
        DB::purge('d103');
        Devises::$administration = null;
        Cache::forget('ph.settings');
        Devises::oublier();
        Http::swap(new \Illuminate\Http\Client\Factory());
    }
});

group('D-103 — « FCFA » écrit partout', function () {
    $r = dirname(__DIR__, 2);
    $faux = [];
    foreach ([...glob($r . '/app/Legacy/*.php'), ...glob($r . '/resources/views/user/*.php'), ...glob($r . '/resources/views/user/partials/*.php'), ...glob($r . '/public/js/*.js')] as $f) {
        if (! str_contains($f, 'ph-react') && preg_match("/>[^<?]*\\bXOF\\b[^<?]*<|['\"] XOF['\"]/", (string) file_get_contents($f))) {
            $faux[] = basename($f);
        }
    }
    eq($faux, [], 'aucun « XOF » montré à l\'écran');
});

group('D-103 — erreurs des passerelles en clair', function () {
    $c = fn (string $m, string $g = 'retrait') => \App\Support\Paiement\ErreursPasserelle::expliquer($m, $g)['cause'] ?? null;
    $attendu = ['PAWAPAY_WALLET_OUT_OF_FUNDS' => 'pas assez d’argent', 'RECIPIENT_NOT_FOUND' => 'pas de compte Mobile Money', 'WALLET_LIMIT_REACHED' => 'plafond', 'CUSTOMER_NOT_ELIGIBLE' => 'bloqué', 'PAYOUTS_NOT_ALLOWED' => 'pas ouverts',
        'HTTP 401 (clé API refusée) · Unauthenticated.' => 'clé API est refusée', 'HTTP 422 (paramètres refusés) · recipient.msisdn : Numéro invalide pour mtn_bj' => 'numéro est refusé', 'HTTP 422 · The selected method is invalid.' => 'Aucune passerelle',
        'Invalid gateway credentials for Kkiapay' => 'clé d’une passerelle', 'HTTP 502 (erreur chez Moneroo)' => 'en panne', 'AMOUNT_OUT_OF_BOUNDS' => 'trop petit ou trop grand', 'Retrait cancelled chez Moneroo' => 'annulé', 'Numéro inactif (code recipient_inactive)' => 'n’est pas actif',
        'No active payout flow configuration found for MTN_MOMO_BEN / BEN / XOF' => 'pas activé les retraits', 'Request failed. Message from Gateway: You do not have permission to perform this operation.' => 'n’autorise pas les retraits',
        'Request failed. Message from Gateway: Unknown error (code 401)' => 'clé d’une passerelle', 'Payout transaction initiated successfully!' => 'avait accepté', "The currency 'USD' is not compatible with the payout method 'mtn_bj'." => 'cette monnaie',
        "The amount is not within the acceptable range for the payout method 'mtn_bj'. Min : F CFA 100, Max:F CFA 1,500,000" => 'trop petit ou trop grand'];
    foreach ($attendu as $m => $x) {
        ok(str_contains((string) $c($m), $x), 'retrait : ' . $m);
    }
    ok(str_contains((string) $c('INSUFFICIENT_BALANCE', 'paiement'), 'client n’avait pas assez'), 'paiement : solde du client, pas celui du site');
    eq($c('zz-1234'), null, 'message inconnu : aucune cause inventée');
});

group('D-103 — prix à virgule : le client qui a payé est toujours servi', function () {
    $svc = (new ReflectionClass(\App\Services\Payment\PaymentService::class))->newInstanceWithoutConstructor();
    $m = new ReflectionMethod($svc, 'controler');
    $lu = fn (float $n) => \App\Services\Payment\MonerooPaiement::depuis(['id' => 'py_x', 'status' => 'success', 'amount' => $n, 'currency' => 'XOF', 'environment' => 'live']);
    $p = (new \App\Models\PaiementAbonnement())->forceFill(['montant' => 1999.90, 'devise' => 'XOF', 'mode' => 'Live', 'user_id' => 1]);
    eq([$m->invoke($svc, 'abonnement', $p, $lu(2000)), $m->invoke($svc, 'abonnement', $p, $lu(1999))], [null, null], '1 999,90 demandé : 2 000 payé, ou 1 999 pour une ancienne demande');
    eq([$m->invoke($svc, 'abonnement', $p, $lu(1998)), $m->invoke($svc, 'abonnement', $p, $lu(20))], array_fill(0, 2, 'montant différent de celui attendu'), 'montant inférieur : toujours refusé');
});

group('D-157 — devise du site : un seul réglage, des prix exacts', function () {
    $avant = config('database.default');
    config(['database.connections.d157' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''], 'database.default' => 'd157']);
    DB::purge('d157');
    Cache::forget('ph.settings');
    Devises::oublier();
    Devises::$administration = false;
    $choisir = function (string $d) { Setting::put('devise_site', $d); Devises::oublier(); };
    $taux = function (array $t) { Setting::put('taux_change', json_encode(['date' => date('Y-m-d'), 'taux' => $t, 'lu' => time()])); Devises::oublier(); };
    $S = \App\Support\Paiement\PrixSaisis::class;
    try {
        Schema::create('settings', function ($t) { $t->id(); $t->string('setting_key'); $t->text('setting_value')->nullable(); $t->timestamps(); });
        Schema::create('abonnements', function ($t) { $t->id(); $t->string('nom'); $t->decimal('prix', 12, 2); $t->string('devise')->default('XOF'); $t->decimal('prix_creation_cv', 12, 2)->default(0); $t->decimal('prix_creation_portfolio', 12, 2)->default(0); });
        Schema::create('tarifs_services', function ($t) { $t->id(); $t->string('code'); $t->boolean('en_vente')->default(1); $t->decimal('prix', 12, 2)->default(0); $t->integer('quantite')->default(1); $t->integer('modifications')->nullable(); $t->timestamps(); });
        DB::table('abonnements')->insert([['nom' => 'A', 'prix' => 4999], ['nom' => 'B', 'prix' => 9999]]);
        DB::table('tarifs_services')->insert(['code' => 'lettre', 'prix' => 300]);
        $taux(['USD' => 1.0585, 'GBP' => 0.833, 'CAD' => 1.5278, 'CHF' => 0.9209]);

        Setting::put('devise_affichage', 'USD');
        Devises::oublier();
        eq([Devises::prix(9999), Devises::debite(9999)], ['9 999 FCFA', ''], 'ancienne devise de l\'administration : les clients ne changent pas de devise tant que rien n\'est choisi dans les Paramètres');
        $choisir('EUR');
        eq([Devises::prix(9999), Devises::parts(9999), Devises::prix(0), Devises::debite(9999)], ['15,24 €', ['15,24', '€'], '0 €', 'Somme exacte demandée au paiement : 9 999 FCFA'], 'euro : prix converti, somme débitée annoncée');
        eq(Devises::prix(20, 'USD'), '18,89 €', 'prix gardé en dollars, montré en euros');
        Devises::$administration = true;
        eq(Devises::total(655957), '1 000,00 €', 'administration : même devise que le site');
        Devises::$administration = false;

        $ecarts = [];
        foreach (array_keys(Devises::CHOIX) as $c) {
            $choisir($c);
            foreach ([1, 99, 300, 499, 500, 4999, 9999, 19999, 123457] as $f) {
                if ($S::entree(Devises::valeur($f), (float) $f) !== (float) $f) { $ecarts[] = "$c $f non touché"; }
            }
            foreach ([0.99, 1.0, 4.99, 9.9, 15.0, 29.99, 1234.56] as $m) {
                $m = $c === 'XOF' ? round($m * 100) : $m;
                if (Devises::valeur($S::entree($m, null)) !== (float) $m) { $ecarts[] = "$c $m tapé"; }
            }
        }
        eq($ecarts, [], 'six devises : enregistrer sans toucher au prix ne le change jamais, un prix tapé se relit à l\'identique');
        $choisir('USD');
        foreach (['EUR', 'GBP', 'CAD', 'CHF', 'XOF'] as $c) { $choisir($c); Devises::prix(9999); }
        eq([(float) DB::table('abonnements')->find(2)->prix, Devises::prix(9999)], [9999.0, '9 999 FCFA'], 'faire le tour des devises et revenir : même prix, base intacte');

        $choisir('USD');
        $f = $S::entree(15.0, 9999.0);
        DB::table('abonnements')->where('id', 2)->update(['prix' => $f]);
        $S::noter('plan:2', 15.0);
        eq(App\Services\Billing\Tarifs::enregistrer(['lettre' => ['en_vente' => 1, 'prix' => '0.99', 'quantite' => '1', 'modifications' => '3']]), null, 'service tapé en dollars : accepté');
        eq([$f, (float) DB::table('tarifs_services')->value('prix'), array_keys($S::lire())], [9296.0, 614.0, ['plan:2', 'service:lettre']], '15 $ et 0,99 $ gardés en francs CFA, prix tapés retenus');
        $taux(['USD' => 1.10, 'GBP' => 0.833, 'CAD' => 1.5278, 'CHF' => 0.9209]);
        $S::suivreLesTaux();
        $p = DB::table('abonnements')->orderBy('id')->pluck('prix')->map(fn ($v) => (float) $v)->all();
        eq([$p, Devises::prix($p[1]), Devises::prix(DB::table('tarifs_services')->value('prix'))], [[4999.0, 8945.0], '15 $ US', '0,99 $ US'], 'nouveau taux : 15 $ reste 15 $, la somme en francs CFA suit, les autres prix ne bougent pas');
        $choisir('XOF');
        $S::noter('plan:2', 9000.0);
        eq(array_keys($S::lire()), ['service:lettre'], 'prix retapé en francs CFA : il ne suit plus aucun taux');
        $choisir('USD');
        Setting::put('taux_change', json_encode(['date' => date('Y-m-d', time() - 20 * 86400), 'taux' => ['USD' => 1.1]]));
        Devises::oublier();
        eq(Devises::prix(9999), '9 999 FCFA', 'taux trop ancien : prix en francs CFA, jamais un montant faux');
    } finally {
        config(['database.default' => $avant]);
        DB::purge('d157');
        Devises::$administration = null;
        Cache::forget('ph.settings');
        Devises::oublier();
    }
    $r = dirname(__DIR__, 2);
    ok(str_contains((string) file_get_contents($r . '/app/Http/Controllers/Admin/DeviseController.php'), 'abort_unless(\App\Support\Admin\Droits::estSuper('), 'seul l\'administrateur principal change la devise du site');
});
