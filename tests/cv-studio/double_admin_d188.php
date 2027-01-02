<?php

/** D-188 : deuxième vérification des administrateurs (clé d'accès, code par e-mail, codes de secours). */

use App\Services\DoubleAdmin;
use App\Support\Securite\{CleAcces, RefusCle};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, RateLimiter, Schema};

/** Appareil imité : signe comme un vrai téléphone, avec une vraie clé. */
function d188Appareil(): array
{
    $conf = ['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1'];
    foreach (['C:/php/extras/ssl/openssl.cnf', 'C:/Program Files/Git/mingw64/etc/ssl/openssl.cnf', 'C:/Program Files/Git/usr/ssl/openssl.cnf'] as $f) {
        if (PHP_OS_FAMILY === 'Windows' && is_file($f)) { $conf['config'] = $f; break; }
    }
    $k = openssl_pkey_new($conf);
    $der = base64_decode(preg_replace('/-----[^-]+-----|\s/', '', openssl_pkey_get_details($k)['key']));

    return ['k' => $k, 'der' => $der, 'id' => random_bytes(32)];
}

function d188Client(string $type, string $defi, string $origine): string
{
    return json_encode(['type' => $type, 'challenge' => $defi, 'origin' => $origine, 'crossOrigin' => false], JSON_UNESCAPED_SLASHES);
}

function d188Creer(array $a, string $defi, string $origine = 'https://jobespace.test', string $hote = 'jobespace.test', int $f = 0x45): array
{
    return ['id' => CleAcces::b64($a['id']), 'client' => CleAcces::b64(d188Client('webauthn.create', $defi, $origine)), 'cle' => CleAcces::b64($a['der']),
        'appareil' => CleAcces::b64(hash('sha256', $hote, true) . chr($f) . pack('N', 0) . str_repeat("\0", 16) . pack('n', 32) . $a['id'] . 'cose')];
}

function d188Signer(array $a, string $defi, int $n = 1, string $origine = 'https://jobespace.test', string $hote = 'jobespace.test', int $f = 0x05): array
{
    $client = d188Client('webauthn.get', $defi, $origine);
    $d = hash('sha256', $hote, true) . chr($f) . pack('N', $n);
    openssl_sign($d . hash('sha256', $client, true), $s, $a['k'], OPENSSL_ALGO_SHA256);

    return ['id' => CleAcces::b64($a['id']), 'client' => CleAcces::b64($client), 'appareil' => CleAcces::b64($d), 'signature' => CleAcces::b64($s)];
}

function d188Refus(callable $f): string
{
    try { $f(); } catch (RefusCle $e) { return $e->getMessage(); }

    return '';
}

group('Clé d\'accès d\'un appareil : signature, adresse, demande, copie (D-188)', function () {
    $a = d188Appareil();
    $o = 'https://jobespace.test'; $h = 'jobespace.test';
    $c = CleAcces::enregistrer(d188Creer($a, 'defi1'), 'defi1', $o, $h);
    ok(str_contains($c['cle'], 'BEGIN PUBLIC KEY'), 'clé publique enregistrée');
    $v = fn (array $r, string $defi = 'd', int $n = 0) => CleAcces::verifier($r, $defi, $o, $h, $c['cle'], $n);
    eq($v(d188Signer($a, 'd', 4)), 4, 'bonne signature : acceptée');
    ok(d188Refus(fn () => $v(d188Signer($a, 'autre'))) !== '', 'réponse à une ancienne demande : refusée');
    ok(d188Refus(fn () => $v(d188Signer($a, 'd', 1, 'https://jobespace-connexion.test'))) !== '', 'fausse adresse : refusée');
    ok(d188Refus(fn () => $v(d188Signer($a, 'd', 1, $o, 'autre.test'))) !== '', 'clé d\'un autre site : refusée');
    ok(d188Refus(fn () => $v(d188Signer($a, 'd', 1, $o, $h, 0x01))) !== '', 'ni empreinte, ni visage, ni code : refusée');
    ok(d188Refus(fn () => $v(['signature' => d188Signer(d188Appareil(), 'd')['signature']] + d188Signer($a, 'd'))) !== '', 'signature d\'un autre appareil : refusée');
    eq(d188Refus(fn () => $v(d188Signer($a, 'd', 4), 'd', 4)), 'clé copiée', 'compteur qui n\'avance pas : clé copiée');
    ok(d188Refus(fn () => $v(d188Creer($a, 'd'))) !== '', 'réponse d\'ajout à la place d\'une entrée : refusée');
    ok(d188Refus(fn () => $v(['client' => ['x'], 'appareil' => str_repeat('A', 9000)])) !== '' && d188Refus(fn () => $v([])) !== '', 'données tordues ou absentes : refusées sans erreur');
    ok(d188Refus(fn () => CleAcces::enregistrer(['id' => CleAcces::b64(random_bytes(32))] + d188Creer($a, 'd'), 'd', $o, $h)) !== '', 'identifiant différent de celui de l\'appareil : refusé');
});

group('Deuxième vérification : entrer, confirmer, ne jamais enfermer dehors (D-188)', function () {
    d095Base(function () {
        (require base_path('database/migrations/2026_12_26_000002_journal_securite.php'))->up();
        $m = require base_path('database/migrations/2027_01_02_000004_cles_admin.php');
        $cache = config('cache.default'); $mail = config('mail.default');
        config(['cache.default' => 'array', 'mail.default' => 'array']);
        app('mail.manager')->forgetMailers();
        \Illuminate\Support\Facades\Cache::flush();
        $avant = request(); $url = config('app.url');
        if (! Schema::hasTable('settings')) { Schema::create('settings', function ($t) { $t->string('setting_key')->primary(); $t->text('setting_value')->nullable(); }); }
        Schema::create('users', function ($t) { $t->id(); $t->string('email'); $t->integer('role'); });
        DB::table('users')->insert([['id' => 7, 'email' => 'chef@exemple.com', 'role' => 0], ['id' => 8, 'email' => 'aide@exemple.com', 'role' => 0], ['id' => 9, 'email' => 'client@exemple.com', 'role' => 1]]);
        $u = (new App\Models\User)->forceFill(['id' => 7, 'email' => 'chef@exemple.com', 'fullname' => 'Chef', 'role' => 0, 'password' => 'hache-1']);
        $autre = (new App\Models\User)->forceFill(['id' => 8, 'email' => 'aide@exemple.com', 'fullname' => 'Aide', 'role' => 0, 'password' => 'hache-2']);
        $session = app('session')->driver('array');
        $req = function (string $chemin, string $methode = 'GET', array $d = [], array $serveur = []) use ($session, $u) {
            $r = Request::create('https://jobespace.test' . $chemin, $methode, $d, server: $serveur);
            $r->setLaravelSession($session);
            app()->instance('request', $r);
            $r->setUserResolver(fn () => $u);   // après : Laravel remet le sien en changeant de requête

            return $r;
        };
        $passe = fn ($r) => (new App\Http\Middleware\DoubleVerification)->handle($r, fn () => response('ok'));
        try {
            DoubleAdmin::oublier();
            eq($passe($req('/admin/dashboard'))->getContent(), 'ok', 'table pas encore créée : l\'administration reste ouverte');
            $m->up(); $m->up();
            DoubleAdmin::oublier();
            eq($passe($req('/admin/dashboard'))->getStatusCode(), 302, 'pas encore activée : proposée');
            $session->put('double_plus_tard', true);
            eq($passe($req('/admin/dashboard'))->getContent(), 'ok', '« Plus tard » : on entre');

            // code par e-mail
            eq(DoubleAdmin::envoyerCode($r = $req('/admin-verification/envoyer', 'POST'), $u), '', 'code envoyé');
            $message = app('mail.manager')->mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage();
            preg_match('/^(\d{6}) /', $message->getSubject(), $x);
            ok(isset($x[1]) && ! str_contains(json_encode($session->all()), $x[1]), 'code dans l\'e-mail, jamais en clair dans la session');
            ok(! DoubleAdmin::verifierCode($r, $autre, $x[1]), 'le code d\'un compte ne sert pas à un autre');
            ok(! DoubleAdmin::verifierCode($r, $u, $x[1] === '000000' ? '000001' : '000000'), 'mauvais code : refusé');
            ok(DoubleAdmin::verifierCode($r, $u, $x[1]) && DoubleAdmin::active($u), 'bon code : vérification activée');
            ok(! DoubleAdmin::verifierCode($r, $u, $x[1]), 'même code une deuxième fois : refusé');
            eq($passe($req('/admin/dashboard'))->getContent(), 'ok', 'confirmé : on entre');

            // confirmation récente pour les actions sensibles
            $retrait = fn () => $passe($req('/api/admin/retraits/create', 'POST', [], ['HTTP_ACCEPT' => 'application/json']));
            eq($retrait()->getContent(), 'ok', 'retrait juste après la confirmation');
            \Illuminate\Support\Carbon::setTestNow(now()->addMinutes(11));
            eq([$retrait()->getStatusCode(), json_decode($retrait()->getContent(), true)['double'] ?? ''], [423, 'geste'], 'retrait onze minutes après : à confirmer de nouveau');
            eq($passe($req('/admin/settings', 'POST', ['action' => 'add_admin'], ['HTTP_ACCEPT' => 'application/json']))->getStatusCode(), 423, 'ajouter un administrateur aussi');
            eq($passe($req('/api/admin/users/update', 'POST', ['user_id' => 7], ['HTTP_ACCEPT' => 'application/json']))->getStatusCode(), 423, 'changer l\'adresse d\'un administrateur aussi');
            eq($passe($req('/api/admin/users/update', 'POST', ['user_id' => 9]))->getContent(), 'ok', 'compte d\'un client : pas de confirmation');
            eq($passe($req('/admin/support', 'POST'))->getContent(), 'ok', 'action ordinaire : pas de confirmation');
            \Illuminate\Support\Carbon::setTestNow(now()->addHours(13));
            eq([$passe($req('/admin/dashboard'))->getStatusCode(), $passe($req('/api/admin/direct/x', 'GET', [], ['HTTP_ACCEPT' => 'application/json']))->getStatusCode(), $passe($req('/utilisateur/parametres'))->getStatusCode()], [302, 423, 302], 'treize heures après : tout est à confirmer, API et paramètres compris');
            eq($passe($req('/'))->getContent(), 'ok', 'les pages publiques restent ouvertes');
            eq($passe($req('/admin-verification'))->getContent(), 'ok', 'la page de vérification aussi');

            // codes de secours
            $codes = DoubleAdmin::nouveauxSecours($u);
            eq([count(array_unique($codes)), DoubleAdmin::secoursRestants($u)], [8, 8], 'huit codes différents');
            ok(! DB::table('cles_admin')->where('empreinte', str_replace('-', '', $codes[0]))->exists(), 'jamais gardés en clair');
            ok(! DoubleAdmin::verifierSecours($r, $autre, $codes[0]), 'code de secours d\'un autre compte : refusé');
            ok(DoubleAdmin::verifierSecours($r, $u, strtolower($codes[0])) && ! DoubleAdmin::verifierSecours($r, $u, $codes[0]), 'accepté une seule fois');
            $vieux = $codes[1]; DoubleAdmin::nouveauxSecours($u);
            ok(! DoubleAdmin::verifierSecours($r, $u, $vieux), 'anciens codes annulés par les nouveaux');

            // appareil
            $a = d188Appareil();
            $defi = DoubleAdmin::defi($r, $u, true)['challenge'];
            ok(DoubleAdmin::ajouterCle($r, $u, d188Creer($a, $defi), '<b>Mon</b> téléphone'), 'appareil ajouté');
            eq(DoubleAdmin::cles($u)[0]->nom, 'bMonb téléphone', 'nom nettoyé');
            ok(! DoubleAdmin::ajouterCle($r, $u, d188Creer(d188Appareil(), $defi), 'x'), 'même demande rejouée : refusée');
            $defi = DoubleAdmin::defi($r, $u, false)['challenge'];
            $s = d188Signer($a, $defi);
            ok(DoubleAdmin::verifierCle($r, $u, $s), 'entrée par l\'appareil');
            ok(! DoubleAdmin::verifierCle($r, $u, $s), 'même réponse rejouée : refusée');
            $defi = DoubleAdmin::defi($r, $autre, false)['challenge'];
            ok(! DoubleAdmin::verifierCle($r, $autre, d188Signer($a, $defi, 2)), 'appareil d\'un autre compte : refusé');
            $defi = DoubleAdmin::defi($r, $u, false)['challenge'];
            \Illuminate\Support\Carbon::setTestNow(now()->addMinutes(6));
            ok(! DoubleAdmin::verifierCle($r, $u, d188Signer($a, $defi, 3)), 'demande de plus de cinq minutes : refusée');

            // mot de passe changé, essais, remise à zéro
            DoubleAdmin::confirmer($r, $u, 'essai');
            ok(DoubleAdmin::quand($r, $u) > 0, 'confirmation valable');
            $u->password = 'hache-nouveau';
            eq(DoubleAdmin::quand($r, $u), 0, 'mot de passe changé : confirmation annulée');
            for ($i = 0; $i < 8; $i++) { DoubleAdmin::verifierSecours($r, $u, 'AAAAA-AAAA' . $i); }
            ok(DoubleAdmin::essaisEpuises($u), 'huit essais ratés : trente minutes d\'attente');
            eq((int) DB::table('journal_securite')->where('type', 'double_refus')->where('user_id', 7)->exists(), 1, 'refus notés au journal');
            for ($i = 0; $i < 6; $i++) { $e = DoubleAdmin::envoyerCode($r, $u); }
            ok(DoubleAdmin::envoyerCode($r, $u) !== '', 'pas plus de six e-mails par heure');
            ok(DoubleAdmin::remettreAZero(7) > 0 && ! DoubleAdmin::active($u), 'dépannage depuis le serveur');
        } finally {
            \Illuminate\Support\Carbon::setTestNow();
            app()->instance('request', $avant);
            config(['cache.default' => $cache, 'mail.default' => $mail]);
            app('mail.manager')->forgetMailers();
            \Illuminate\Support\Facades\Cookie::flushQueuedCookies();
            $session->flush();
            DoubleAdmin::oublier();
        }
    });
});
