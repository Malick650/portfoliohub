<?php
/** D-101 — Soldes lus chez les passerelles. Réponses simulées d'après les documentations officielles, aucun appel réseau. Chargé par run.php. */

use App\Models\Setting;
use App\Services\Payment\SoldesPasserelles as S;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

group('D-101 — Soldes lus directement chez les passerelles', function () {
    $creee = ! Schema::hasTable('settings');
    if ($creee) {
        Schema::create('settings', function ($t) {
            $t->id();
            $t->string('setting_key')->unique();
            $t->text('setting_value')->nullable();
            $t->timestamps();
        });
    }
    $avant = Cache::get('ph.settings');
    Cache::forget('ph.settings');
    $fake = function (array $r) {
        app()->forgetInstance(Factory::class);
        Http::clearResolvedInstance(Factory::class);
        Http::preventStrayRequests();
        Http::fake($r);
    };
    $pawa = fn (array $b) => ['api.pawapay.io/v2/wallet-balances' => Http::response(['balances' => $b])];
    $w = fn ($m, $p = 'CMR', $d = 'XAF', $o = '') => ['country' => $p, 'balance' => $m, 'currency' => $d, 'provider' => $o];
    try {
        $fake([]);
        eq([S::lire('pawapay', 'live')['etat'], S::lire('kkiapay', 'live')['etat'], S::lire('autre', 'live')['etat'], S::lire('pawapay', 'autre')['etat']], ['cle', 'indisponible', 'indisponible', 'indisponible'], 'sans clé, sans lecture possible ou inconnu : aucun montant');
        eq(Http::recorded()->count(), 0, 'et aucun appel');

        $jeton = 'eyJhbGciOiJFUzI1NiJ9.JETON-PAWAPAY-ESSAI';
        $fake($pawa([$w('0.00', 'BEN', 'XOF'), $w('2976.97')]));
        eq(S::enregistrerCle('pawapay', 'live', "  $jeton\n")['success'], true, 'clé PawaPay acceptée après une vraie lecture');
        $enBase = (string) DB::table('settings')->where('setting_key', 'solde_cle_pawapay_live')->value('setting_value');
        ok($enBase !== '' && ! str_contains($enBase, 'JETON'), 'clé chiffrée en base');
        $l = S::lire('pawapay', 'live');
        eq([$l['etat'], array_column($l['lignes'], 'affiche'), array_column($l['lignes'], 'nom'), $l['total']], ['ok', ["2\u{202f}976,97", '0'], ['Cameroun', 'Bénin'], null], 'montant au centime près, portefeuille garni en premier, monnaies jamais additionnées');
        $r = Http::recorded()->last()[0];
        eq([$r->url(), $r->method(), $r->header('Authorization')[0]], ['https://api.pawapay.io/v2/wallet-balances', 'GET', 'Bearer ' . $jeton], 'bonne adresse, lecture seule, bonne clé');
        ok(! str_contains((string) json_encode($l), 'JETON'), 'clé jamais renvoyée à la page');
        $n = Http::recorded()->count();
        S::lire('pawapay', 'live');
        eq(Http::recorded()->count(), $n + 1, 'chaque lecture interroge le prestataire');
        eq(S::lire('pawapay', 'sandbox')['etat'], 'cle', 'la clé réelle ne sert jamais en mode essai');

        foreach ([401 => 'Clé refusée', 403 => 'Accès refusé', 429 => 'Trop de demandes', 503 => 'Panne', 302 => 'inattendue'] as $code => $dit) {
            $fake(['*' => Http::response(['balances' => [$w('999')]], $code)]);
            $l = S::lire('pawapay', 'live');
            ok($l['etat'] === 'erreur' && $l['lignes'] === [] && str_contains($l['message'], $dit), "réponse $code : erreur dite, aucun montant");
        }
        $fake(['*' => fn () => throw new Illuminate\Http\Client\ConnectionException('cURL error 28')]);
        ok(str_contains(S::lire('pawapay', 'live')['message'], 'ne répond pas'), 'prestataire injoignable : dit, sans montant');
        foreach (['vide' => [], 'texte' => [$w('abc')], 'exposant' => [$w('1e9')], 'nombre à virgule' => [$w(12.5)], 'absent' => [$w(null)], 'monnaie absente' => [$w('5', 'BEN', '')], 'une ligne fausse sur deux' => [$w('5'), $w('?')]] as $nom => $b) {
            $fake($pawa($b));
            $l = S::lire('pawapay', 'live');
            ok($l['etat'] === 'erreur' && $l['lignes'] === [], "réponse illisible ($nom) : jamais transformée en montant");
        }
        $fake(['*' => Http::response('<html>', 200)]);
        eq(S::lire('pawapay', 'live')['etat'], 'erreur', 'page web au lieu d’un solde : refusée');

        $feda = fn ($soldes, $devise = 'XOF') => ['api.fedapay.com/v1/balances' => Http::response($soldes), 'api.fedapay.com/v1/currencies/*' => $devise ? Http::response(['v1/currency' => ['id' => 1, 'code' => $devise]]) : Http::response([], 404)];
        $b = fn ($m, $mode = 'mtn') => ['id' => 1, 'klass' => 'v1/balance', 'currency_id' => 1, 'account_id' => 1, 'amount' => $m, 'mode' => $mode];
        $fake([]);
        foreach (['pk_live_abcdefghijkl' => 'publique', 'sk_sandbox_abcdefghijkl' => 'sk_live_', 'sk_live_abc def ghijkl' => 'complète', 'court' => 'complète'] as $k => $dit) {
            $x = S::enregistrerCle('fedapay', 'live', $k);
            ok(! $x['success'] && str_contains($x['message'], $dit), 'clé FedaPay refusée avant tout envoi : ' . substr($k, 0, 11));
        }
        eq([S::enregistrerCle('kkiapay', 'live', 'sk_live_abcdefghijkl')['success'], S::enregistrerCle('fedapay', 'x', 'sk_live_abcdefghijkl')['success'], Http::recorded()->count()], [false, false, 0], 'passerelle ou mode inconnu : rien n’est envoyé');
        $fake(['*' => Http::response([], 401)]);
        ok(! S::enregistrerCle('fedapay', 'live', 'sk_live_abcdefghijkl')['success'] && ! S::aCle('fedapay', 'live'), 'clé refusée par FedaPay : non enregistrée');
        $fake($feda(['v1/balances' => [$b(952), $b(12500, 'moov')]]));
        ok(S::enregistrerCle('fedapay', 'live', 'sk_live_abcdefghijkl')['success'], 'clé FedaPay enregistrée');
        $l = S::lire('fedapay', 'live');
        eq([$l['total'], array_column($l['lignes'], 'nom'), array_column($l['lignes'], 'devise')], ["13\u{202f}452", ['MTN', 'Moov'], ['XOF', 'XOF']], 'FedaPay : un solde par moyen de paiement et leur total');
        $fake($feda([$b(952)]));
        eq(S::lire('fedapay', 'live')['lignes'][0]['affiche'], '952', 'FedaPay : liste simple de la documentation, lue aussi');
        $fake($feda(['v1/balances' => [$b(952), $b(10, 'moov')]], ''));
        $l = S::lire('fedapay', 'live');
        eq([$l['etat'], $l['total'], $l['lignes'][0]['devise']], ['ok', null, ''], 'monnaie inconnue : dite inconnue, sans total');

        eq([S::ecrire('0.00'), S::ecrire('1000000'), S::ecrire('-1500.50'), S::ecrire('007'), S::ecrire('123456789012345.67')], ['0', "1\u{202f}000\u{202f}000", "−1\u{202f}500,50", '7', "123\u{202f}456\u{202f}789\u{202f}012\u{202f}345,67"], 'écriture des montants sans arrondi');
        eq([S::retirerCle('fedapay', 'live'), S::retirerCle('fedapay', 'live'), S::lire('fedapay', 'live')['etat'], S::aCle('pawapay', 'live')], [true, false, 'cle', true], 'clé retirée, les autres restent');
        foreach (S::LISTE as $c => $p) {
            ok(is_file(public_path("img/passerelles/$c.png")) && str_starts_with($p['console'], 'https://'), $p['nom'] . ' : logo et adresse présents');
        }
    } finally {
        $creee ? Schema::drop('settings') : DB::table('settings')->where('setting_key', 'like', 'solde_cle_%')->delete();
        $avant === null ? Cache::forget('ph.settings') : Cache::put('ph.settings', $avant, 60);
    }
    $r = file_get_contents(base_path('routes/admin_legacy.php'));
    ok(preg_match_all("#/api/admin/soldes.*can\.admin:retrait.*throttle#", $r) === 2, 'droit « retrait » exigé et demandes limitées');
    ok(str_contains(file_get_contents(app_path('Legacy/admin_api_admin_soldes_cle.php')), 'permissions()->exists()'), 'clés réservées au super administrateur');
});
