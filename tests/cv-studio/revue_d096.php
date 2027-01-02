<?php

/** D-096 : statistiques de l'utilisateur, registre des installations. */

use App\Models\User;
use App\Services\Commande\Installations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function d096Base(callable $f): void
{
    $avant = config('database.default');
    config(['database.connections.d096' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false], 'database.default' => 'd096']);
    DB::purge('d096');
    try {
        $m = require dirname(__DIR__, 2) . '/database/migrations/2026_12_27_000006_installations.php';
        $m->up();
        $m->up();
        Schema::create('users', function ($t) { $t->id(); $t->string('fullname')->nullable(); $t->string('email')->nullable(); });
        $f();
    } finally {
        config(['database.default' => $avant]);
        DB::purge('d096');
    }
}

group('Application installée — registre réel (D-096)', function () {
    d096Base(function () {
        DB::table('users')->insert(['id' => 7, 'fullname' => 'Awa Test', 'email' => 'awa@exemple.test']);
        $a = '11111111-1111-4111-8111-111111111111';
        $env = function (string|array $etat, $app, int $uid = 0, string $ua = 'Mozilla/5.0 (Linux; Android 14) Chrome/131 Mobile') {
            $r = Request::create('/api/application', 'POST', ['etat' => $etat, 'appareil' => $app], [], [], ['HTTP_USER_AGENT' => $ua]);
            $u = new User();
            $u->id = $uid;
            $r->setUserResolver(fn () => $uid ? $u : null);

            return Installations::signal($r)['installee'];
        };
        foreach ([['ouverte', 'x'], [['ouverte'], $a], ['ouverte', [$a]], ['clic', $a]] as [$e, $i]) {
            $env($e, $i);
        }
        $env('ouverte', $a, 0, 'Googlebot/2.1');
        eq(DB::table('installations')->count(), 0, 'numéro invalide, liste, clic ou robot : rien de compté');
        $env('installee', $a);
        $env('ouverte', $a, 7);
        $env('ouverte', $a, 7);
        $l = Installations::lire();
        eq([$l['appareils'], $l['personnes'], $l['actives'], $l['liste'][0]['fois'], $l['liste'][0]['qui'], $l['liste'][0]['ou']], [1, 1, 1, 1, 'Awa Test', 'Android, Chrome'], 'un appareil, une personne, une ouverture (pas une par page)');
        eq([$env('question', '22222222-2222-4222-8222-222222222222', 7), $env('question', $a, 8), $env('question', $a, 7, 'Mozilla/5.0 (iPhone) Safari/604')], [true, false, false], 'réponse propre au compte et au type d\'appareil');
        DB::table('installations')->update(['ouverte_le' => now()->subDays(40)]);
        eq(Installations::lire()['liste'][0]['etat'], 'dort', '40 jours sans ouverture : dite « plus ouverte »');
        $env('retiree', $a);
        $l = Installations::lire();
        eq([$l['appareils'], $l['retirees'], $l['liste'][0]['etat']], [0, 1, 'retiree'], 'désinstallation : retirée du compte, gardée dans l\'historique');
        $env('ouverte', $a, 7);
        eq(Installations::lire()['appareils'], 1, 'réinstallée : comptée de nouveau, sans doublon');
    });
});

group('Statistiques de l\'utilisateur — calculs et cloisonnement (D-096)', function () {
    d096Base(function () {
        Schema::create('portfolios', function ($t) { $t->id(); $t->integer('user_id'); foreach (['titre', 'prenom', 'nom', 'slug', 'telephone', 'whatsapp', 'email'] as $c) { $t->string($c)->nullable(); } $t->integer('est_publie')->default(1); $t->text('contact')->nullable(); });
        Schema::create('cv', function ($t) { $t->id(); $t->integer('user_id'); foreach (['titre', 'prenom', 'nom', 'slug', 'telephone', 'email'] as $c) { $t->string($c)->nullable(); } $t->integer('est_public')->default(1); });
        foreach (['portfolio', 'cv'] as $x) {
            Schema::create($x . '_visites', function ($t) use ($x) { $t->id(); $t->integer($x . '_id'); $t->date('visite_date'); $t->dateTime('visited_at'); foreach (['referer', 'traffic_source', 'device_type', 'pays_nom', 'ville', 'navigateur', 'os'] as $c) { $t->string($c)->nullable(); } });
        }
        DB::table('portfolios')->insert([['id' => 1, 'user_id' => 7, 'titre' => 'Mon site', 'slug' => 'a'], ['id' => 2, 'user_id' => 8, 'titre' => 'Site d\'un autre', 'slug' => 'b']]);
        $v = fn (int $p, int $j, string $ref, string $app = 'mobile') => DB::table('portfolio_visites')->insert(['portfolio_id' => $p, 'visite_date' => now()->subDays($j)->toDateString(), 'visited_at' => now()->subDays($j), 'referer' => $ref, 'traffic_source' => 'direct', 'device_type' => $app, 'pays_nom' => 'Bénin']);
        foreach ([[1, 0, 'https://www.google.com/'], [1, 2, ''], [1, 3, 'https://l.facebook.com/x'], [1, 40, ''], [2, 1, '']] as $l) {
            $v(...$l);
        }
        $s = \App\Services\Portfolio\Statistiques::lire(7, 30);
        eq([$s['total'], $s['avant'], count($s['docs']), array_sum(array_column($s['serie'], 'n'))], [3, 1, 1, 3], 'visites de la période, de celle d\'avant, et courbe d\'accord avec le total');
        eq([array_sum(array_column($s['origines'], 'n')), $s['pays'][0]['n']], [3, 3], 'provenance et pays : mêmes visites, aucune perdue');
        $x = \App\Services\Portfolio\Statistiques::lire(7, 30, 'p2');
        eq([$x['doc'], $x['total']], ['', 3], 'document d\'un autre compte demandé dans l\'adresse : ignoré');
        eq(\App\Services\Portfolio\Statistiques::lire(7, 9999)['jours'], 30, 'période inventée : 30 jours');
        eq(\App\Services\Portfolio\Statistiques::lire(9, 30)['docs'], [], 'compte sans document : page vide, sans erreur');
    });
});

group('Traductions — tout ou rien, mots oubliés, 24 langues (D-096)', function () {
    $ai = fn (array $suite) => new class($suite) extends \App\Services\Ai\AiTextService {
        public array $vus = [];
        public function __construct(private array $suite) {}
        public function complete(string $system, string $user, int $maxTokens = 1500, float $temperature = 0.3, string $service = '', array $images = [], ?callable $valide = null): array
        {
            $this->vus[] = json_decode($user, true);
            $f = array_shift($this->suite);

            return $f === null ? ['success' => false, 'status' => 502, 'error' => 'panne'] : ['success' => true, 'text' => json_encode($f(end($this->vus)))];
        }
    };
    $net = fn (string $k, string $v) => trim($v);
    $en = fn (array $t) => array_map(fn ($v) => 'EN ' . $v, $t);
    $T = \App\Services\Ai\Traducteur::class;
    $a = $ai([fn ($t) => ['t0' => 'Comptable', 't1' => 'Works well'], fn ($t) => ['t0' => 'Accountant']]);
    eq((new $T($a))->traduire(['titre' => 'Comptable', 'txt' => 'Travaille bien'], '', $net)['translations'], ['titre' => 'Accountant', 'txt' => 'Works well'], 'mot laissé en français : redemandé seul, puis traduit');
    eq(count($a->vus[1]), 1, 'la seconde demande ne contient que le mot oublié');
    $a = $ai([fn ($t) => ['t0' => 'Sage Saari', 't1' => 'Works well']]);
    ok((new $T($a))->traduire(['l' => 'Sage Saari', 'txt' => 'Travaille bien'], '', $net)['success'], 'nom de logiciel inchangé et seconde passe en panne : traduction gardée');
    $a = $ai([fn ($t) => ['t0' => 'A'], fn ($t) => []]);
    ok(! (new $T($a))->traduire(['a' => 'Un', 'b' => 'Deux'], '', $net)['success'], 'un texte manque après deux demandes : refusé, jamais deux langues mélangées');
    $a = $ai(array_fill(0, 6, $en));
    $long = array_map(fn ($i) => str_repeat("mot$i ", 400), range(1, 5));
    $r = (new $T($a))->traduire($long, '', $net);
    ok($r['success'] && count($r['translations']) === 5 && count($a->vus) >= 3, 'CV long : envoyé en plusieurs parties, rien de coupé');

    $L = \App\Support\Letter\LetterContent::class;
    eq(array_keys($L::LANGS), array_keys(config('cv_studio.languages')), 'lettres : les mêmes 24 langues que les CV');
    foreach (array_keys($L::LANGS) as $l) {
        $t = $L::texts($l);
        ok(min(array_map('mb_strlen', [$t['subject'], $t['salutation'], $t['closing'], $t['pj'], $t['apply'], $t['cv']])) > 1 && $L::formatDate('2026-12-07', $l) !== '' && ($l === 'fr' || $L::ui($l) !== []), "$l : formules, date et éditeur");
    }
    eq([$L::formatDate('2026-12-07', 'pl'), $L::formatDate('2026-12-07', 'hu'), $L::objet('assistante', 'fr'), $L::objet('Buchhalterin', 'de')], ['7 grudnia 2026', '2026. december 7.', "Candidature au poste d'assistante", 'Bewerbung als Buchhalterin'], 'dates et objet écrits comme dans la langue');
    $a = $ai([fn ($t) => array_map(fn ($v) => $v === 'comptable' ? 'accountant' : 'EN', $t)]);
    $r = (new \App\Services\Letter\LetterAiService($a))->translate(['objet' => 'Candidature au poste de comptable', 'salutation' => 'Madame, Monsieur,', 'body' => 'Bonjour à vous'], 'en');
    eq([$r['translations']['objet'], $r['translations']['salutation'], count($a->vus[0])], ['Application for the position of accountant', 'Dear Sir or Madam,', 2], 'lettre : formules fixes tirées de nos textes, sans l\'IA');
});

group('Extraction — serveur protégé, sans IA quand il le faut (D-096)', function () {
    $P = \App\Services\Ai\Places::class;
    $a = [$P::prendre('essai', 2), $P::prendre('essai', 2)];
    ok($a[0] !== null && $a[1] !== null && $P::prendre('essai', 2) === null, 'au-delà du nombre prévu : place refusée');
    $a[0]->release();
    ok(($b = $P::prendre('essai', 2)) !== null, 'place rendue : reprise tout de suite');
    $a[1]->release();
    $b->release();
    $src = file_get_contents(app_path('Legacy/pub_api_ai_extract.php'));
    ok(str_contains($src, "Places::prendre('import')") && str_contains($src, '$place->release()') && strpos($src, 'CvTexteBrut::complet') < strpos($src, 'if ($sansCle)'), 'import : lecture directe avant l\'IA, place toujours rendue');
    $f = tempnam(sys_get_temp_dir(), 'an');
    file_put_contents($f, "Nous recrutons un comptable à Cotonou.\nContrat à durée déterminée, envoyez votre CV à recrutement@exemple.bj avant la fin du mois.");
    $r = \App\Support\Letter\CvFileText::extract(new \Illuminate\Http\UploadedFile($f, 'annonce.txt', null, null, true), false);
    ok($r['success'] && str_contains($r['text'], 'comptable à Cotonou'), 'recruteur : texte d\'un fichier lu sans IA');
    $im = imagecreatetruecolor(400, 300);
    imagejpeg($im, $f);
    $r = \App\Support\Letter\CvFileText::extract(new \Illuminate\Http\UploadedFile($f, 'affiche.jpg', null, null, true), false);
    ok(! $r['success'] && ! empty($r['pages']), 'recruteur : une photo est rendue à l\'appareil, aucune IA dépensée');
    unlink($f);
});

group('Abonnements — limites ajoutées et reçus du serveur (D-096)', function () {
    $D = \App\Services\Billing\PlanDroits::class;
    $Q = \App\Services\Billing\QuotaRecherche::class;
    foreach (['abc', '-1', '1.5', '9999999'] as $x) {
        ok($D::valider(['recherches_jour' => $x]) !== null, "plan : « $x » refusé, jamais transformé en 0");
    }
    ok($D::valider(['prix' => 'abc']) !== null && $D::valider(['prix' => '3000', 'recherches_jour' => '', 'imports_ia_mois' => '5', 'duree_jours' => 30]) === null, 'plan : prix mal écrit refusé, champs vides acceptés (illimité)');

    if (! Schema::hasTable('abonnements')) {
        Schema::create('abonnements', function ($t) { $t->increments('id'); $t->string('nom'); $t->decimal('prix', 10, 2)->default(0); });
    }
    foreach (['devise' => 'string', 'duree_jours' => 'integer', 'nombre_portfolios_max' => 'integer', 'lettres_max' => 'integer', 'lettres_ia_mois' => 'integer', 'traductions_mois' => 'integer', 'appels_jour' => 'integer',
        'appels_mois' => 'integer', 'prix_traduction' => 'integer', 'ia_active' => 'boolean', 'offres_temps_reel' => 'boolean', 'offres_alertes' => 'boolean'] as $c => $type) {
        Schema::hasColumn('abonnements', $c) || Schema::table('abonnements', fn ($t) => $t->{$type}($c)->nullable());
    }
    if (! Schema::hasTable('usage_plan')) {
        Schema::create('usage_plan', function ($t) { $t->increments('id'); $t->integer('user_id'); $t->string('droit', 30); $t->string('periode', 7); $t->integer('n')->default(0); $t->unique(['user_id', 'droit', 'periode']); });
    }
    if (! Schema::hasTable('usage_utilisateur_jour')) {
        Schema::create('usage_utilisateur_jour', function ($t) { $t->integer('user_id'); $t->date('jour'); $t->integer('serp')->default(0); $t->integer('ia')->default(0); $t->integer('chasses')->default(0); $t->primary(['user_id', 'jour']); });
    }
    foreach ([1, 2] as $_) {
        (require database_path('migrations/2026_12_27_000007_limites_des_plans.php'))->up();
    }
    ok(Schema::hasColumn('abonnements', 'recherches_jour') && Schema::hasColumn('usage_utilisateur_jour', 'recherches'), 'migration rejouable');
    $plan = (int) DB::table('abonnements')->insertGetId(['nom' => 'Essai limites', 'prix' => 1000, 'ia_active' => 1, 'recherches_jour' => 2, 'imports_ia_mois' => 1, 'adaptations_mois' => 0]);
    $u = new \App\Models\User();
    $n = random_int(1000000, 900000000);   // cache partagé entre deux passages des tests : jamais le même compte
    $u->forceFill(['id' => $n, 'plan' => $plan, 'plan_end_date' => null]);
    $u->exists = true;
    $c = fn (string $q) => $Q::compterRecherche($u, $q, '', 'BJ', 'tout');
    eq([$c('comptable'), $c('Comptable'), $c('chauffeur'), $c('caissier'), $c('caissier'), $c('comptable'), $c('')], [true, true, true, false, false, true, true],
        'recherches du jour : la même ne compte qu\'une fois, une refusée le reste, feuilleter est libre');
    eq($Q::recherches($u)['utilise'], 2, 'recherches du jour : deux comptées');

    $mw = new \App\Http\Middleware\PlanDroit();
    $req = \Illuminate\Http\Request::create('/api/ai/extract', 'POST');
    $req->setUserResolver(fn () => $u);
    foreach (['{"success":false,"pages":[]}', '{"success":true,"model_used":""}'] as $corps) {
        $mw->handle($req, fn () => response($corps), 'import_ia');
    }
    eq($D::utilise($n, 'import_ia'), 0, 'import : lecture manquée ou faite sans IA, rien n\'est compté');
    $mw->handle($req, fn () => response('{"success":true,"model_used":"x"}'), 'import_ia');
    eq($mw->handle($req, fn () => response('{}'), 'import_ia')->getStatusCode(), 403, 'import : limite du mois respectée');
    ok(str_contains($D::verifier($u, 'adaptation')['message'], 'ne comprend pas'), 'limite à 0 : « non compris », pas « épuisé »');
    ok(count($D::consommation($u)) >= 6, 'page Abonnement : consommation affichée');
    DB::table('abonnements')->where('id', $plan)->delete();

    // Reçu : une ligne modifiée ou non payée n'en donne pas ; un code inventé est refusé
    $r = ['kind' => 'abonnement', 'numero' => 'R2026-A00001', 'code' => 'A1-ABCDEF012345', 'client' => 'Œuvrard Aïssatou', 'email' => 'a@exemple.test', 'pays' => 'Bénin', 'objet' => 'Abonnement PREMIUM', 'detail' => 'Accès de 30 jours',
        'quand' => strtotime('2026-12-20 10:00'), 'total' => 20600.0, 'devise' => 'XOF', 'prix' => 20000.0, 'frais' => 600.0, 'moyen' => 'MTN MoMo', 'payeur' => '', 'reference' => str_repeat('abc123', 20), 'operateur' => '', 'essai' => true];
    $pdf = \App\Services\Payment\Recu::pdf($r);
    ok(str_starts_with($pdf, '%PDF-1.7') && str_ends_with($pdf, '%%EOF') && strlen($pdf) < 250000 && str_contains($pdf, '/BaseFont /Inter-600') && str_contains($pdf, '/ToUnicode'), 'reçu : PDF complet, police du site, texte copiable');
    preg_match('/startxref\n(\d+)/', $pdf, $m);
    ok(substr($pdf, (int) $m[1], 4) === 'xref', 'reçu : structure du fichier juste');
    ok(\App\Services\Payment\Recu::verifier('A1-ZZZ') === null && \App\Services\Payment\Recu::lire('autre', 1) === null, 'reçu : code ou type inventé refusé');
    eq(\App\Services\Payment\Recu::lien('users', 1), '', 'reçu : aucune autre table lisible');
    ok(! str_contains(file_get_contents(base_path('routes/web.php')), "input('pdf')"), 'reçu : plus aucun PDF venu du navigateur');
});
