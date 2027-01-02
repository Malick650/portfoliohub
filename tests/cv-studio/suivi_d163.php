<?php

/** Centre de commandement : suivre une personne, réussite par action (D-163). */

use App\Services\Commande\Mesures;
use App\Services\Commande\Suivi;
use Illuminate\Support\Facades\Cache;

group('Réussite vue par la personne, fil de ses pages (D-163)', function () use ($root) {
    $l = static fn (int $u, string $s, int $ok, int $ms, int $t) => (object) ['user_id' => $u, 'service' => $s, 'ok' => $ok, 'duree_ms' => $ms, 'created_at' => date('Y-m-d H:i:s', 1_800_000_000 + $t)];
    $a = Mesures::actions([$l(1, 'cv_import', 0, 5000, 5), $l(1, 'cv_import', 1, 4000, 9), $l(2, 'cv_import', 1, 3000, 10), $l(1, 'cv_import', 0, 2000, 600), $l(1, 'cv_import', 1, 2000, 900)]);
    eq(count($a), 4, 'deux modèles essayés à la suite : une seule demande');
    ok($a[0]['ok'] && $a[0]['essais'] === 2 && $a[0]['ms'] === 9000, 'elle est réussie, avec le temps vraiment attendu');
    ok(! $a[2]['ok'] && $a[3]['ok'], 'une demande refaite plus tard par la personne compte à part');

    Cache::forget('suivi:piste:9501');
    Suivi::noter(9501, '/utilisateur/cv', 120);
    Suivi::noter(9501, '/utilisateur/cv', 120);
    Suivi::noter(9501, '/utilisateur/abonnement', null);
    $p = Cache::get('suivi:piste:9501');
    ok(count($p) === 2 && $p[1][1] === '/utilisateur/abonnement' && $p[1][2] === null, 'pages gardées dans l\'ordre, une page rouverte aussitôt compte une fois');
    for ($i = 0; $i < 210; $i++) {
        Suivi::noter(9501, '/p/' . $i, 1);
    }
    eq(count(Cache::get('suivi:piste:9501')), 200, 'fil limité aux 200 dernières pages');
    eq(Suivi::chercher('a'), [], 'recherche trop courte : rien');
    $adm = (string) file_get_contents($root . '/app/Legacy/admin_commande.php');
    ok(strpos($adm, "requireAdminPerm('commande')") < strpos($adm, "'suivre' =>"), 'réservé au droit « Centre de commandement »');
});
