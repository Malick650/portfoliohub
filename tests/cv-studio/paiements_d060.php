<?php
/**
 * D-060 (20/12/2026) : numéro complet du payeur, volet « Détail de la transaction », soldes calculés une seule fois,
 * retraits Moneroo (POST /v1/payouts/initialize, GET /v1/payouts/{id}/verify, webhook payout.*), verrou anti-doublon,
 * boutons verrouillés pendant leur action, champs qui s'agrandissent.
 * Base SQLite en mémoire dédiée, Moneroo simulé par Http::fake() : aucun appel réseau. Chargé par tests/cv-studio/run.php.
 */

use App\Http\Controllers\MonerooWebhookController;
use App\Http\Middleware\AntiDoublon;
use App\Services\Payment\MonerooPaiement;
use App\Services\Payment\MonerooRetraits;
use App\Support\Paiement\PaiementAffichage;
use App\Support\Paiement\RetraitSuivi;
use App\Support\Paiement\Soldes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

group('Paiements D-060 — numéro complet et volet de détail', function () {
    $l = MonerooPaiement::depuis(ph_moneroo_reponse('pay_num'));
    eq($l->payeurNumero(), '+229 97123480', 'numéro complet au format international, comme le tableau de bord Moneroo');
    eq($l->colonnes()['payeur_numero'], '+229 97123480', 'numéro complet enregistré avec les autres colonnes');
    $carte = MonerooPaiement::depuis(ph_moneroo_reponse('pay_c', ['capture' => ['method' => ['short_code' => 'card_xof', 'name' => 'Carte']]]));
    eq($carte->payeurNumero(), null, 'carte : aucun numéro de téléphone présenté comme le moyen');
    eq([MonerooPaiement::formaterTelephone('97 12 34 56'), MonerooPaiement::formaterTelephone('12'), MonerooPaiement::formaterTelephone('+225 07 08 09 10 11')],
        ['97123456', null, '+225 0708091011'], 'format du numéro : sans indicatif gardé, trop court refusé, indicatif séparé');

    $tx = PaiementAffichage::completer(['statut' => 'success', 'montant' => 3000, 'devise' => 'XOF', 'montant_paye' => 3125, 'devise_payee' => 'XOF', 'frais' => 125,
        'montant_recu' => 3000, 'devise_recue' => 'XOF', 'moyen_libelle' => 'MTN MoMo Benin', 'moyen_type' => 'mobile_money', 'moyen_code' => 'mtn_bj',
        'payeur_masque' => '+229 ••••••80', 'payeur_numero' => '+229 97123480', 'moneroo_statut' => 'success', 'moneroo_env' => 'live', 'verifie_le' => '2026-12-20 10:00:00',
        'paye_le' => '2026-12-20 10:00:00', 'moneroo_id' => 'py_1', 'reference' => 'py_1', 'type_label' => 'Abonnement', 'item_nom' => 'Pro', 'created_at' => '2026-12-20 09:59:00',
        'user_fullname' => 'Awa', 'user_email' => 'awa@example.test', 'ip_payeur' => '203.0.113.9']);
    eq($tx['payeur_affiche'], '+229 97123480', 'historique : numéro complet affiché quand il est connu');
    $v = PaiementAffichage::volet($tx, false);
    $txt = json_encode($v, JSON_UNESCAPED_UNICODE);
    ok($v['montant'] === '3 125 FCFA' && $v['ton'] === 'ok' && $v['statut'] === 'Réussi', 'volet : montant payé, statut, ton');
    // Utilisateur (demande du 20/12/2026) : date, montant payé, moyen, référence ; aucun détail technique.
    $libs = array_map(fn ($l) => $l[0], $v['sections'][0]['lignes'] ?? []);
    eq($libs, ['Date du paiement', 'Montant payé', 'Moyen de paiement', 'Référence'], 'volet utilisateur : date, montant payé, moyen, référence seulement');
    ok(! str_contains($txt, 'success)') && ! str_contains($txt, 'Live (réel)') && ! str_contains($txt, '+229') && ! str_contains($txt, 'Moneroo') && ! str_contains($txt, 'Frais'),
        'volet utilisateur : ni statut Moneroo, ni environnement, ni numéro, ni frais');
    ok(! str_contains($txt, 'awa@example.test') && ! str_contains($txt, '203.0.113.9'), 'volet utilisateur : ni e-mail ni adresse IP (réservés à l\'administration)');
    $va = json_encode(PaiementAffichage::volet($tx, true), JSON_UNESCAPED_UNICODE);
    ok(str_contains($va, 'awa@example.test') && str_contains($va, '203.0.113.9') && str_contains($va, '"Client"'), 'volet administrateur : section Client (nom, e-mail, IP)');
    ok(str_contains($va, 'Réussi (success)') && str_contains($va, 'Live (réel)') && str_contains($va, '+229 97123480') && str_contains($va, '125 FCFA'),
        'volet administrateur : statut Moneroo brut, environnement, numéro complet, frais');
    $brut = ['statut' => 'pending', 'montant' => 20000, 'montant_paye' => 20000, 'moneroo_statut' => 'initiated', 'verifie_le' => '2026-12-20'];
    $init = json_encode(PaiementAffichage::volet(PaiementAffichage::completer($brut), true), JSON_UNESCAPED_UNICODE);
    ok(str_contains($init, 'Montant demandé au client') && ! str_contains($init, 'frais compris'),
        'volet : un paiement non abouti montre le montant demandé, jamais « payé »');
    $initU = json_encode(PaiementAffichage::volet(PaiementAffichage::completer($brut), false), JSON_UNESCAPED_UNICODE);
    ok(str_contains($initU, '"Montant"') && ! str_contains($initU, 'Montant payé') && str_contains($initU, 'Pas encore choisi'),
        'volet utilisateur : paiement non abouti → « Montant », moyen « Pas encore choisi »');
    foreach ($v['sections'] as $s) {
        foreach ($s['lignes'] as $ligne) {
            if (trim((string) $ligne[1]) === '') {
                ok(false, 'volet : ligne vide « ' . $ligne[0] . ' »');
            }
        }
    }

    $root = dirname(__DIR__, 2);
    $js = file_get_contents($root . '/public/js/ph-tx-volet.js');
    ok(str_contains($js, 'textContent') && ! preg_match('/innerHTML\s*=\s*[^\'"]/', $js), 'volet (JS) : tout est écrit en texte, jamais en HTML');
    ok(str_contains($js, "aria-modal") && str_contains($js, "'Escape'") && str_contains($js, "[data-tx-idx]"), 'volet (JS) : fenêtre accessible, Échap, ouverture au clic sur la ligne');
    foreach (['resources/views/user/transactions.php', 'app/Legacy/admin_payment_history.php', 'app/Legacy/admin_retrait.php'] as $f) {
        $c = file_get_contents($root . '/' . $f);
        ok(str_contains($c, 'ph-tx-volet.js') && substr_count($c, 'data-tx-idx="') === 2 && ! str_contains($c, 'id="detailOverlay"'), "$f : lignes et cartes cliquables, ancienne fenêtre retirée");
    }
});

group('Paiements D-060 — soldes, retraits Moneroo, webhook payout', function () {
    $root = dirname(__DIR__, 2);
    $oldDb = config('database.default');
    $oldSecret = config('portfoliohub.moneroo.webhook_secret');
    config(['database.connections.d060' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false], 'database.default' => 'd060']);
    DB::purge('d060');
    try {
        foreach (['000016_create_moyens_paiements_table', '000017_create_paiement_table', '000018_create_paiements_table', '000019_create_paiement_cv_table', '000025_create_retraits_table'] as $m) {
            (require $root . '/database/migrations/2026_11_07_' . $m . '.php')->up();
        }
        (require $root . '/database/migrations/2026_12_20_000001_paiements_details_moneroo.php')->up();
        $mig = require $root . '/database/migrations/2026_12_21_000001_paiements_numero_payeur.php';
        $mig->up();
        $mig->up();
        ok(Schema::hasColumn('paiement_cv', 'payeur_numero') && Schema::hasColumn('retraits', 'erreur_technique') && Schema::hasColumn('retraits', 'moneroo_statut'),
            'migration D-060 : numéro complet sur les paiements, statut Moneroo et erreur technique sur les retraits, idempotente');

        $p = ['prenom' => 'A', 'nom' => 'T', 'abonnement_id' => 2, 'moyen_paiement_id' => 1, 'devise' => 'XOF', 'date_paiement' => '2026-12-01 10:00:00'];
        DB::table('paiements')->insert([
            $p + ['user_id' => 1, 'reference' => 'a', 'montant' => 3000, 'mode' => 'Live', 'statut' => 'succes', 'montant_paye' => 3125, 'frais' => 125, 'montant_recu' => 3000, 'verifie_le' => '2026-12-01', 'moneroo_env' => 'live'],
            $p + ['user_id' => 1, 'reference' => 'b', 'montant' => 5000, 'mode' => 'Live', 'statut' => 'succes', 'montant_paye' => null, 'frais' => null, 'montant_recu' => null, 'verifie_le' => null, 'moneroo_env' => null],
            $p + ['user_id' => 1, 'reference' => 'c', 'montant' => 9000, 'mode' => 'Live', 'statut' => 'echec', 'montant_paye' => 9300, 'frais' => 300, 'montant_recu' => 9000, 'verifie_le' => '2026-12-01', 'moneroo_env' => 'live'],
            $p + ['user_id' => 1, 'reference' => 'd', 'montant' => 2000, 'mode' => 'Live', 'statut' => 'succes', 'montant_paye' => 2080, 'frais' => 80, 'montant_recu' => 2000, 'verifie_le' => '2026-12-01', 'moneroo_env' => 'sandbox'],
        ]);
        DB::table('paiement_cv')->insert(['user_id' => 1, 'cv_id' => 1, 'cv_slug' => 'mon-cv', 'reference' => 'e', 'montant' => 1000, 'devise' => 'XOF', 'statut' => 'success', 'mode' => 'live', 'created_at' => '2026-12-01']);
        $r = ['devise' => 'XOF', 'methode' => 'mtn_bj', 'reference' => 'r'];
        DB::table('retraits')->insert([$r + ['montant' => 1500, 'mode' => 'live', 'statut' => 'success'], $r + ['montant' => 500, 'mode' => 'live', 'statut' => 'pending'],
            $r + ['montant' => 700, 'mode' => 'live', 'statut' => 'failed'], $r + ['montant' => 100, 'mode' => 'sandbox', 'statut' => 'success']]);
        $s = Soldes::parMode();
        eq([$s['live']['nb'], $s['live']['paye'], $s['live']['frais'], $s['live']['recu']], [3, 9125.0, 125.0, 9000.0],
            'soldes Live : payé par les clients (vérifié, frais compris) ; reçu = achats ; échecs exclus ; environnement Moneroo prioritaire');
        eq([$s['live']['retire'], $s['live']['en_cours'], $s['live']['retirable'], $s['live']['non_verifies']], [1500.0, 500.0, 7000.0, 2],
            'retirable = reçu − retraits réussis − retraits en cours (un retrait échoué ne compte pas)');
        eq([$s['sandbox']['recu'], $s['sandbox']['retirable']], [2000.0, 1900.0], 'Sandbox séparé du Live (environnement renvoyé par Moneroo)');

        // ── Retraits : appels Moneroo ──
        $vus = [];
        // Repart d'un client HTTP neuf : les simulations des autres groupes ne répondent pas à la place de celle-ci.
        app()->forgetInstance(\Illuminate\Http\Client\Factory::class);
        Http::clearResolvedInstance(\Illuminate\Http\Client\Factory::class);
        Http::fake(function ($req) use (&$vus) {
            $vus[] = $req->method() . ' ' . $req->url();
            $u = $req->url();
            if (str_ends_with($u, '/payouts/initialize')) {
                $b = $req->data();
                if (($b['recipient']['msisdn'] ?? '') === '22900000000') {
                    return Http::response(['message' => 'The given data was invalid.', 'errors' => ['recipient.msisdn' => ['Numéro invalide pour mtn_bj']]], 422);
                }
                if (($b['method'] ?? '') === 'panne') {
                    return Http::response('<html>Bad gateway</html>', 502);
                }

                return Http::response(['success' => true, 'message' => 'Payout transaction initialized successfully', 'data' => ['id' => 'po_ok']], 200);
            }
            if (str_contains($u, '/payouts/po_ok/verify')) {
                return Http::response(['message' => 'ok', 'data' => ['id' => 'po_ok', 'status' => 'success', 'disburse' => ['failure_message' => null]]], 200);
            }
            if (str_contains($u, '/payouts/po_ko/verify')) {
                return Http::response(['message' => 'ok', 'data' => ['id' => 'po_ko', 'status' => 'failed', 'disburse' => ['failure_message' => 'Numéro inactif', 'failure_error_code' => 'recipient_inactive']]], 200);
            }
            if (str_contains($u, '/payouts/po_att/verify')) {
                return Http::response(['message' => 'ok', 'data' => ['id' => 'po_att', 'status' => 'pending']], 200);
            }

            return Http::response(['message' => 'Payout not found'], 404);
        });
        $cli = new MonerooRetraits('CLE-FACTICE-D060');
        $ok = $cli->initialiser(['amount' => 1000, 'currency' => 'XOF', 'method' => 'mtn_bj', 'recipient' => ['msisdn' => '22997123456']]);
        eq([$ok['ok'], $ok['id'], $ok['http']], [true, 'po_ok', 200], 'retrait accepté même avec HTTP 200 (l\'ancien code n\'acceptait que 201)');
        $ko = $cli->initialiser(['amount' => 1000, 'currency' => 'XOF', 'method' => 'mtn_bj', 'recipient' => ['msisdn' => '22900000000']]);
        ok(! $ko['ok'] && str_contains($ko['erreur'], 'HTTP 422') && str_contains($ko['erreur'], 'recipient.msisdn : Numéro invalide pour mtn_bj'), 'erreur Moneroo détaillée : code HTTP, message, champ en cause');
        $panne = $cli->initialiser(['amount' => 1000, 'currency' => 'XOF', 'method' => 'panne', 'recipient' => ['msisdn' => '22997123456']]);
        ok(! $panne['ok'] && str_contains($panne['erreur'], 'HTTP 502') && str_contains($panne['erreur'], 'erreur chez Moneroo') && str_contains($panne['erreur'], 'Bad gateway'), 'panne Moneroo : réponse brute résumée');
        ok(! str_contains(json_encode([$ok, $ko, $panne]), 'CLE-FACTICE-D060'), 'la clé n\'apparaît dans aucun message');
        $cli->verifier('po_ok');
        ok((bool) preg_grep('#^GET .*/v1/payouts/po_ok/verify$#', $vus), 'vérification : GET /v1/payouts/{id}/verify (adresse de la documentation)');
        eq($cli->verifier('../x')['ok'], false, 'identifiant de retrait piégé refusé avant tout appel');

        // ── Suivi : statut final par Moneroo seulement ──
        DB::table('moyens_paiements')->insert(['id' => 1, 'nom' => 'Moneroo', 'active' => 1, 'mode' => 'Live', 'cle_sandbox' => 'sk_s', 'cle_live' => 'sk_l']);
        foreach (['po_ok', 'po_ko', 'po_att'] as $i => $pid) {
            DB::table('retraits')->insert($r + ['id' => 100 + $i, 'montant' => 100, 'mode' => 'live', 'statut' => 'pending', 'moneroo_payout_id' => $pid]);
        }
        $res = RetraitSuivi::verifier((array) DB::table('retraits')->find(100));
        eq([$res['statut'], DB::table('retraits')->where('id', 100)->value('statut'), DB::table('retraits')->where('id', 100)->value('moneroo_statut')], ['success', 'success', 'success'], 'retrait réussi chez Moneroo → réussi ici');
        $res = RetraitSuivi::verifier((array) DB::table('retraits')->find(101));
        eq([$res['statut'], DB::table('retraits')->where('id', 101)->value('motif_echec')], ['failed', 'Numéro inactif (code recipient_inactive)'], 'retrait échoué : motif et code de l\'opérateur');
        $res = RetraitSuivi::verifier((array) DB::table('retraits')->find(102));
        eq([$res['statut'], DB::table('retraits')->where('id', 102)->value('statut')], ['pending', 'pending'], 'retrait en attente chez Moneroo : reste en attente');
        // D-158 : « success » avec un message d'échec dans la même réponse (reçu de Moneroo le 02/01/2027)
        $d = fn (string $m, string $s = 'SUCCESS') => ['status' => 'success', 'disburse' => ['failure_message' => null, 'gateway' => ['transaction_status' => $s, 'transaction_failure_message' => $m]]];
        eq([RetraitSuivi::contradiction($d('This is a failed test payout.')), RetraitSuivi::contradiction($d('')), RetraitSuivi::contradiction($d('Successful')), RetraitSuivi::contradiction($d('', 'FAILED'))],
            ['This is a failed test payout.', null, null, 'Statut de la passerelle : failed'], 'succès contredit par la passerelle : reconnu');
        $l = ['statut' => 'success', 'metadata' => json_encode($d('This is a failed test payout.'))];
        eq([RetraitSuivi::vu($l + ['mode' => 'sandbox'])[0], RetraitSuivi::vu($l + ['mode' => 'live'])[0], RetraitSuivi::vu(['statut' => 'success', 'mode' => 'live', 'metadata' => json_encode($d(''))])], ['failed', 'doute', ['success', '']], 'essai : échoué ; réel : à vérifier ; jamais « réussi »');
        $x = RetraitSuivi::ecran(['statut' => 'failed', 'mode' => 'live', 'motif_echec' => 'Request failed. Message from Gateway: Unknown error (code 401)']);
        ok($x['ton'] === 'ko' && $x['passerelle'] === 'Request failed. Message from Gateway: Unknown error (code 401)' && str_contains($x['explication'], 'reconnectez'), 'écran : message de la passerelle mot pour mot, puis quoi faire');
        DB::table('retraits')->where('id', 101)->update(['moneroo_payout_id' => 'po_ok']);
        RetraitSuivi::verifier((array) DB::table('retraits')->find(101));
        eq(DB::table('retraits')->where('id', 101)->value('statut'), 'failed', 'un statut final n\'est jamais modifié');
        DB::table('retraits')->insert($r + ['id' => 103, 'montant' => 100, 'mode' => 'live', 'statut' => 'pending', 'moneroo_payout_id' => 'po_absent']);
        $res = RetraitSuivi::verifier((array) DB::table('retraits')->find(103));
        ok(! $res['success'] && str_contains((string) DB::table('retraits')->where('id', 103)->value('erreur_technique'), 'HTTP 404'), 'échec de vérification : erreur technique gardée sur le retrait');

        // ── Webhook payout.* : signature exigée, retrait relu chez Moneroo ──
        config(['portfoliohub.moneroo.webhook_secret' => 'secret-d060']);
        DB::table('retraits')->whereIn('id', [100, 101])->update(['moneroo_payout_id' => 'po_ancien']);   // références uniques, comme chez Moneroo
        DB::table('retraits')->insert($r + ['id' => 104, 'montant' => 100, 'mode' => 'live', 'statut' => 'pending', 'moneroo_payout_id' => 'po_ok']);
        $corps = json_encode(['event' => 'payout.success', 'data' => ['id' => 'po_ok', 'status' => 'success']]);
        $faux = Request::create('/webhooks/moneroo', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_MONEROO_SIGNATURE' => 'abc'], $corps);
        eq(app()->call([app(MonerooWebhookController::class), '__invoke'], ['request' => $faux])->getStatusCode(), 403, 'webhook payout sans signature valide : refusé');
        eq(DB::table('retraits')->where('id', 104)->value('statut'), 'pending', 'webhook refusé : retrait inchangé');
        $vrai = Request::create('/webhooks/moneroo', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_MONEROO_SIGNATURE' => hash_hmac('sha256', $corps, 'secret-d060')], $corps);
        eq(app()->call([app(MonerooWebhookController::class), '__invoke'], ['request' => $vrai])->getStatusCode(), 200, 'webhook payout signé : accepté');
        eq(DB::table('retraits')->where('id', 104)->value('statut'), 'success', 'webhook payout : statut relu chez Moneroo et appliqué');

        $create = file_get_contents($root . '/app/Legacy/admin_api_admin_retraits_create.php');
        ok(str_contains($create, 'Soldes::retirable($mode)') && str_contains($create, "Cache::lock('retrait:") && str_contains($create, "preg_replace('/\\D+/'") && str_contains($create, "'technique'"),
            'création d\'un retrait : solde commun, verrou contre le double envoi, numéro en chiffres, erreur technique renvoyée');
        ok(! str_contains($create, 'api.moneroo.io') && ! str_contains(file_get_contents($root . '/app/Legacy/admin_api_admin_retraits_verify.php'), 'api.moneroo.io'),
            'retraits : adresse Moneroo prise dans la configuration (plus d\'adresse codée en dur)');
    } finally {
        app()->forgetInstance(\Illuminate\Http\Client\Factory::class);
        Http::clearResolvedInstance(\Illuminate\Http\Client\Factory::class);
        Http::fake();
        config(['database.default' => $oldDb, 'portfoliohub.moneroo.webhook_secret' => $oldSecret]);
        DB::purge('d060');
    }
});

group('D-060 — verrou anti-doublon, boutons verrouillés, champs qui s\'agrandissent', function () {
    $root = dirname(__DIR__, 2);
    $mw = new AntiDoublon();
    $suivant = fn () => response()->json(['success' => true]);
    $req = fn (array $corps) => (Request::create('/api/utilisateur/support/send', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'REMOTE_ADDR' => '198.51.100.7'], json_encode($corps)));
    Cache::flush();
    eq($mw->handle($req(['message' => 'Bonjour']), $suivant)->getStatusCode(), 200, 'première action exécutée');
    eq($mw->handle($req(['message' => 'Bonjour']), $suivant)->getStatusCode(), 409, 'même action envoyée aussitôt : refusée (409)');
    eq($mw->handle($req(['message' => 'Autre message']), $suivant)->getStatusCode(), 200, 'action différente : jamais bloquée');
    eq($mw->handle(Request::create('/api/utilisateur/support/send', 'GET'), $suivant)->getStatusCode(), 200, 'lecture (GET) : jamais bloquée');
    $routes = file_get_contents($root . '/routes/web.php');
    foreach (["/register'", "/api/utilisateur/support/send'", "/api/utilisateur/lettres/create'", "/api/utilisateur/cv/duplicate'"] as $chemin) {
        $ligne = '';
        foreach (explode("\n", $routes) as $l) {
            if (str_contains($l, $chemin) && str_contains($l, 'Route::post')) {
                $ligne = $l;
            }
        }
        ok(str_contains($ligne, 'anti.doublon'), "verrou anti-doublon sur $chemin");
    }
    ok(str_contains($routes, "Route::middleware(['throttle:payments', 'anti.doublon'])"), 'verrou anti-doublon sur les lancements de paiement');

    $live = file_get_contents($root . '/app/Support/Legacy/ph_live.js');
    ok(str_contains($live, '__phVerrou') && str_contains($live, 'XMLHttpRequest.prototype.send') && str_contains($live, 'data-ph-libre') && str_contains($live, 'DUREE_MAX = 60000'),
        'boutons : verrouillés pendant une écriture (fetch et XHR), exclusion possible, 60 s au plus');
    ok(str_contains($live, 'e.defaultPrevented') && str_contains($live, "addEventListener('pageshow'"), 'formulaires : un seul envoi, déverrouillés au retour arrière');

    $champ = file_get_contents($root . '/public/js/ph-champ-auto.js');
    ok(str_contains($champ, 'PHChampAuto') && str_contains($champ, 'MutationObserver') && str_contains($champ, "e.key === 'Enter'"), 'champs qui s\'agrandissent : nouveaux champs pris en charge, Entrée ne crée pas de ligne');
    foreach (['cv-editor.php', 'portfolio-editor.php', 'lettre-editor.php'] as $v) {
        ok(str_contains(file_get_contents($root . '/resources/views/user/' . $v), 'ph-champ-auto.js'), "champs qui s'agrandissent chargés dans $v");
    }
});
