<?php

/** D-096 : failles trouvées pendant les attaques de la nuit du 27/12/2026. */

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

group('Sécurité — retraits : jamais deux fois le même argent (D-096)', function () {
    $r = dirname(__DIR__, 2);
    $src = (string) file_get_contents($r . '/app/Legacy/admin_api_admin_retraits_create.php');
    $verrou = strpos($src, "Cache::lock('retrait:plateforme'");
    ok($verrou !== false && $verrou < strpos($src, 'Soldes::retirable(') && strpos($src, 'Soldes::retirable(') < strpos($src, '->initialiser($payload)'), 'solde relu sous un verrou commun à tous les administrateurs, avant l\'envoi');

    $essai = function ($reponse) {
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(['*' => $reponse]);
        $x = (new \App\Services\Payment\MonerooRetraits('cle'))->initialiser(['amount' => 100]);

        return [$x['ok'], $x['incertain'] ?? false];
    };
    $coupe = fn (string $m) => fn () => throw new \Illuminate\Http\Client\ConnectionException($m);
    eq($essai($coupe('cURL error 28: Operation timed out after 30001 milliseconds with 0 bytes received')), [false, true], 'réponse jamais arrivée : retrait incertain, montant gardé réservé');
    eq($essai($coupe('cURL error 7: Failed to connect')), [false, false], 'connexion jamais faite : simple échec');
    eq([$essai(Http::response('', 502)), $essai(Http::response(['data' => []], 201)), $essai(Http::response(['message' => 'non'], 422)), $essai(Http::response(['data' => ['id' => 'po_1']], 201))],
        [[false, true], [false, true], [false, false], [true, false]], 'panne chez Moneroo ou réponse sans numéro : incertain ; refus net : échec ; accepté : réussi');

    $avant = config('database.default');
    config(['database.connections.d096s' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''], 'database.default' => 'd096s']);
    DB::purge('d096s');
    try {
        Schema::create('retraits', function ($t) { $t->id(); $t->string('reference'); $t->decimal('montant', 12, 2); $t->string('mode'); $t->string('statut'); $t->string('moneroo_payout_id')->nullable(); $t->string('motif_echec')->nullable(); $t->timestamps(); });
        Schema::create('moyens_paiements', function ($t) { $t->id(); $t->boolean('active'); $t->text('cle_live')->nullable(); $t->text('cle_sandbox')->nullable(); });
        DB::table('moyens_paiements')->insert(['active' => 1, 'cle_live' => \App\Support\SecretVault::encrypt('k'), 'cle_sandbox' => null]);
        DB::table('retraits')->insert(['reference' => 'RET-1', 'montant' => 5000, 'mode' => 'live', 'statut' => 'pending']);
        eq(\App\Support\Paiement\Soldes::parMode()['live']['en_cours'], 5000.0, 'retrait incertain : retiré du solde disponible');
        $lire = function (array $d) {
            Http::swap(new \Illuminate\Http\Client\Factory());
            Http::fake(['*' => Http::response(['data' => $d + ['status' => 'success']])]);

            return \App\Support\Paiement\RetraitSuivi::rattacher('po_9');
        };
        eq([$lire(['amount' => 5000, 'metadata' => ['reference' => 'RET-2']]), $lire(['amount' => 1, 'metadata' => ['reference' => 'RET-1']]), $lire(['amount' => 5000])], [null, null, null], 'autre référence, autre montant ou rien : pas rattaché');
        eq($lire(['amount' => 5000, 'metadata' => ['reference' => 'RET-1']])?->moneroo_payout_id, 'po_9', 'réponse perdue puis retrouvée : rattachée au bon retrait');
    } finally {
        config(['database.default' => $avant]);
        DB::purge('d096s');
        Http::swap(new \Illuminate\Http\Client\Factory());
    }
});

group('Sécurité — adresse du visiteur et actions simultanées (D-096)', function () {
    $i = fn (string $x, string $r) => \App\Services\Commande\Relais::ignorer($x, $r);
    eq([$i('192.0.2.1, 41.1.1.1', '185.31.40.9'), $i('41.1.1.1', '185.31.40.9')], [false, false], 'relais qui ajoute la vraie adresse : X-Forwarded-For gardé');
    eq([$i('192.0.2.1', '41.1.1.1'), $i('192.0.2.1, 41.1.1.1', '41.1.1.1'), $i('', '41.1.1.1')], [true, true, true], 'adresse déjà vraie : X-Forwarded-For ignoré, personne ne peut en changer');
    $q = \Illuminate\Http\Request::create('/api/relais?j=inconnu');
    eq(\App\Services\Commande\Relais::repondre($q), null, 'sans jeton : aucune réponse');

    $m = new \App\Http\Middleware\UneALaFois();
    $u = new \App\Models\User();
    $u->forceFill(['id' => 96001]);
    $req = \Illuminate\Http\Request::create('/x', 'POST');
    $req->setUserResolver(fn () => $u);
    $cle = 'une:essai:' . hash('sha256', '96001');
    $pris = null;
    $m->handle($req, function () use ($cle, &$pris) { $pris = ! \Illuminate\Support\Facades\Cache::lock($cle, 5)->get(); return response('ok'); }, 'essai');
    ok($pris === true, 'pendant l\'action, une seconde du même compte attend');
    $libre = \Illuminate\Support\Facades\Cache::lock($cle, 5);
    ok($libre->get(), 'action finie : la suivante passe');
    $libre->release();
    $liste = app(\Illuminate\Contracts\Http\Kernel::class)->getMiddlewarePriority();
    ok(array_search(\App\Http\Middleware\UneALaFois::class, $liste, true) < array_search(\App\Http\Middleware\PlanDroit::class, $liste, true), 'attente AVANT le contrôle du plan, sinon les limites se dépassent');
    foreach (['portfolio/save', 'cv/save', 'cv/duplicate', 'cv/download', 'lettres/create', 'lettres/{id}/duplicate'] as $x) {
        $r = collect(\Illuminate\Support\Facades\Route::getRoutes()->getRoutes())->first(fn ($r) => $r->uri() === 'api/utilisateur/' . $x && in_array('POST', $r->methods(), true));
        ok($r && str_contains(implode(' ', $r->gatherMiddleware()), 'une.a.la.fois'), $x . ' : une à la fois');
    }
});

group('Sécurité — images piégées (D-096)', function () {
    $im = imagecreatetruecolor(4, 4);
    ob_start();
    imagepng($im);
    $png = (string) ob_get_clean();
    $bloc = fn (string $t, string $x) => pack('N', strlen($x)) . $t . $x . pack('N', crc32($t . $x));
    $geante = "\x89PNG\r\n\x1a\n" . $bloc('IHDR', pack('NNCCCCC', 60000, 60000, 8, 6, 0, 0, 0)) . $bloc('IEND', '');
    eq(array_map([\App\Support\ImageSure::class, 'octets'], [$png, $png . '<?php echo 1;', $png . '<SCRIPT>x</script>', $geante, 'texte']), [true, false, false, false, false],
        'vraie image acceptée ; code caché, image démesurée et faux fichier refusés');
    $m = app(\App\Services\MediaStore::class);
    eq($m->saveDataUri('data:image/png;base64,' . base64_encode($png . '<?php echo 1;'), 1, 'essai', 'x'), null, 'photo d\'un document : image piégée refusée');
});

group('Sécurité — textes des personnes dans les scripts des pages (D-096)', function () {
    $r = dirname(__DIR__, 2);
    $faux = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($r . '/resources/views', FilesystemIterator::SKIP_DOTS)) as $f) {
        if (! str_ends_with((string) $f, '.php')) {
            continue;
        }
        $s = (string) file_get_contents((string) $f);
        // « '<?= addslashes(…) » laisse passer </script> ; « onclick="f('<?= htmlspecialchars(…) » est décodé par le navigateur avant le script.
        if (preg_match_all("/'<\\?= ?addslashes\\((?!htmlspecialchars\\()/", $s) || preg_match('/ on[a-z]+="[^"<]*\'\/?<\?= ?htmlspecialchars\((?!addslashes|json_encode)/', $s)) {
            $faux[] = basename((string) $f);
        }
    }
    eq($faux, [], 'jamais de texte mis entre guillemets à la main dans un script : json_encode seulement');
    ok(str_contains((string) file_get_contents($r . '/resources/views/cv/public.php'), 'navigator.share({ title: <?= json_encode('), 'partage du CV public : le nom ne peut plus sortir du script');
});
