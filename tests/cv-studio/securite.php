<?php
/** Audit de sécurité avant lancement (D-067, 26/12/2026). Chargé par tests/cv-studio/run.php. */

use App\Services\JournalSecurite;
use App\Support\LienSur;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

group('Sécurité — liens et scripts injectés (D-067, 26/12/2026)', function () {
    foreach (['javascript:alert(1)', " JaVaScRiPt:alert(1)", "java\tscript:alert(1)", 'javascript&colon;alert(1)', '&#106;avascript:alert(1)', 'data:text/html,<script>', 'vbscript:x', 'file:///etc/passwd'] as $v) {
        ok(LienSur::propre($v) === '', 'lien refusé : ' . json_encode($v));
    }
    foreach (['https://exemple.com/a?b=c:d', 'http://x.fr', 'mailto:a@b.fr', 'tel:+22997', '#', '/portfolio/x', 'monsite.com', 'monsite.com:8080/x', ''] as $v) {
        ok(LienSur::propre($v) === $v, 'lien conservé : ' . json_encode($v));
    }
    $r = LienSur::nettoyer(['titre' => 'JavaScript: avancé', 'projets' => [['lien_projet' => 'javascript:x', 'lien_video' => 'https://youtu.be/a', 'nb' => 3]], 'facebook' => 'javascript:x']);
    ok($r['titre'] === 'JavaScript: avancé' && $r['projets'][0]['nb'] === 3, 'les textes ordinaires ne sont pas touchés');
    ok($r['projets'][0]['lien_projet'] === '' && $r['projets'][0]['lien_video'] === 'https://youtu.be/a' && $r['facebook'] === '', 'liens nettoyés à toute profondeur');

    $x = '"><img src=x onerror=PWN()></script><script>PWN()</script>';
    $it = array_fill_keys(['nom', 'niveau', 'titre', 'description', 'filiere', 'ecole', 'etablissement', 'ville', 'pays', 'annee', 'annee_debut', 'annee_fin', 'diplome', 'lieu', 'date_debut', 'poste', 'entreprise', 'texte', 'question', 'reponse', 'prix', 'langue', 'interet', 'organisme', 'telephone', 'email', 'categorie', 'duree'], $x)
        + ['lien_projet' => 'javascript:PWN()', 'lien_video' => 'javascript:PWN()', 'photos' => [$x], 'tags' => [$x], 'note' => 5];
    $cv = array_fill_keys(['prenom', 'nom', 'titre_poste', 'profil_resume', 'email', 'telephone', 'adresse', 'ville', 'pays', 'nationalite', 'permis'], $x);
    foreach (['competences', 'langues', 'formations', 'experiences', 'projets', 'certifications', 'centres_interet', 'references_pro'] as $k) {
        $cv[$k] = [$it];
    }
    foreach (glob(resource_path('views/cv/templates/*.php')) as $f) {
        $html = view('cv.templates.' . basename($f, '.php'), ['cv' => $cv])->render();
        ok(! str_contains($html, '<img src=x') && ! str_contains($html, '<script>PWN'), 'CV ' . basename($f, '.php') . ' : aucun code injecté ne passe');
    }
    $src = (string) file_get_contents(app_path('Support/Legacy/project_photo_zoom.php'));
    ok(str_contains($src, 'JSON_HEX_TAG'), 'portfolio : les titres de projets ne peuvent pas fermer la balise script');
});

group('Sécurité — comptes, administration, réseau (D-067, 26/12/2026)', function () {
    $lire = fn (string $f) => (string) file_get_contents(base_path($f));
    foreach (['update', 'toggle_block', 'delete'] as $a) {
        ok(str_contains($lire("app/Legacy/admin_api_admin_users_$a.php"), 'adminProtegeCompte('), "utilisateurs/$a : compte administrateur protégé d'un sous-administrateur");
    }
    ok(str_contains($lire('app/Legacy/admin_api_admin_users_get.php'), "'password', 'remember_token', 'reset_token'"), 'fiche utilisateur : aucune empreinte ni code renvoyé');
    $s = $lire('app/Legacy/admin_settings.php');
    ok(! str_contains($s, 'encryptSecret(') && ! str_contains($s, 'decryptSecret('), 'administrateurs : plus aucun mot de passe relisible');
    ok(str_contains($s, 'Cochez au moins une section') && substr_count($s, 'Droits::enregistrer(') === 2, 'administrateurs : création et modification passent par Droits::enregistrer (D-108)');
    foreach (glob(app_path('Legacy/admin_api_*.php')) as $f) {
        if (str_contains((string) file_get_contents($f), "catch(Exception \$e) { \$GLOBALS['adminHasAllPerms'] = true")) {
            ok(false, basename($f) . ' : une erreur donne tous les droits');
        }
    }
    $p = $lire('app/Legacy/user_api_update_profile.php');
    ok(str_contains($p, 'password_verify') && str_contains($p, 'email_verified_at = NULL'), 'profil : mot de passe exigé pour changer d\'e-mail, nouvelle adresse non confirmée');
    ok(config('cors.allowed_origins') === [] && config('cors.supports_credentials') === false, 'API : aucun autre domaine autorisé');
    $b = $lire('bootstrap/app.php');
    ok(! str_contains($b, 'HEADER_X_FORWARDED_HOST') && str_contains($b, 'HEADER_X_FORWARDED_PROTO') && str_contains($b, 'authenticateSessions()'), 'domaine falsifié refusé ; mot de passe changé = autres connexions coupées');
    ok(is_file(base_path('composer.lock')) && version_compare(ltrim((string) \Composer\InstalledVersions::getPrettyVersion('laravel/framework'), 'v'), '12.77.0', '>='), 'bibliothèques : Laravel corrigé et versions verrouillées');
});

group('Sécurité — journal des activités suspectes (D-067, 26/12/2026)', function () {
    config(['database.connections.jsec' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false], 'cache.default' => 'array']);
    $avant = config('database.default');
    config(['database.default' => 'jsec']);
    DB::purge('jsec');
    $m = require base_path('database/migrations/2026_12_26_000002_journal_securite.php');
    $m->up();
    $m->up();
    ok(Schema::hasTable('journal_securite'), 'migration rejouable sans erreur');
    app()->instance('request', Illuminate\Http\Request::create('/.env?cle=secret'));
    JournalSecurite::introuvable(request());
    JournalSecurite::introuvable(request());
    $l = DB::table('journal_securite')->get();
    ok($l->count() === 1 && (int) $l[0]->nb === 2 && $l[0]->type === 'fichier_interdit', 'même tentative répétée : une ligne, comptée deux fois');
    ok($l[0]->chemin === '/.env' && ! str_contains(json_encode($l), 'secret'), 'les paramètres de l\'adresse ne sont pas conservés');
    app()->instance('request', Illuminate\Http\Request::create('/page-inconnue'));
    JournalSecurite::introuvable(request());
    ok(DB::table('journal_securite')->count() === 1, 'une simple page introuvable n\'est pas une attaque');
    for ($i = 0; $i < 80; $i++) {
        JournalSecurite::noter('essai', 2, 'n' . $i);
    }
    ok(DB::table('journal_securite')->count() <= 121, 'une attaque massive ne remplit pas la base');
    Schema::drop('journal_securite');
    JournalSecurite::noter('essai', 2, 'sans table');
    ok(true, 'journal indisponible : le site continue');
    config(['database.default' => $avant]);
});

group('Sécurité — données envoyées sans navigateur (D-067, 26/12/2026)', function () {
    $m = new App\Http\Middleware\EntreesPropres;
    $passe = function (array $donnees) use ($m) {
        $r = Illuminate\Http\Request::create('/api/essai', 'POST', $donnees);
        $vu = null;
        $rep = $m->handle($r, function ($q) use (&$vu) {
            $vu = $q->all();

            return new Illuminate\Http\Response('ok');
        });

        return [$rep->getStatusCode(), $vu];
    };
    ok($passe(['nom' => 'Zoé « été » 😀', 'l' => [['a' => 1]]]) === [200, ['nom' => 'Zoé « été » 😀', 'l' => [['a' => 1]]]], 'données ordinaires : inchangées');
    ok($passe(['nom' => "Ada\0m", 'l' => [['t' => "x\0"]]]) === [200, ['nom' => 'Adam', 'l' => [['t' => 'x']]]], 'caractère nul retiré à toute profondeur');
    ok($passe(['nom' => "\xC3\x28"])[0] === 422, 'texte illisible refusé');
    $creux = 'x';
    for ($i = 0; $i < 30; $i++) {
        $creux = ['a' => $creux];
    }
    ok($passe(['c' => $creux])[0] === 422, 'champs emboîtés à l\'infini refusés');
    ok($passe(['c' => array_fill(0, 20001, 1)])[0] === 422, 'champs par milliers refusés');
    $r = Illuminate\Http\Request::create('/api/essai', 'POST', ['nom' => ['une', 'liste']], [], [], ['HTTP_ACCEPT' => 'application/json']);
    $rep = app(Illuminate\Contracts\Debug\ExceptionHandler::class)->render($r, new ErrorException('Array to string conversion'));
    ok($rep->getStatusCode() === 422 && ! str_contains((string) $rep->getContent(), 'Array to'), 'liste à la place d\'un texte : refus propre, sans détail technique');

    $h = (new App\Http\Middleware\SecurityHeaders)->handle(Illuminate\Http\Request::create('/'), fn () => new Illuminate\Http\Response('ok'))->headers->get('Content-Security-Policy');
    preg_match('/script-src ([^;]*)/', $h, $s);
    ok(! str_contains($s[1], 'http'), 'aucun script extérieur autorisé');
    $ext = [];
    foreach ([resource_path('views'), app_path('Legacy')] as $d) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS)) as $f) {
            if (preg_match('#<script[^>]+src=["\']https?://|<link[^>]+stylesheet[^>]+href=["\']https?://#i', (string) file_get_contents($f->getPathname()))) {
                $ext[] = $f->getFilename();
            }
        }
    }
    ok($ext === [], 'aucune page ne charge un script ou un style extérieur ' . implode(', ', $ext));
});

group('Pages communes et maintenance (26/12/2026)', function () {
    $lire = fn (string $f) => (string) file_get_contents(base_path($f));
    foreach (['cgu', 'confidentialite', 'mentions_legales'] as $p) {
        $t = $lire("app/Legacy/pub_$p.php");
        ok(str_contains($t, 'pub__juridique.php') && ! str_contains($t, "date('d/m/Y')") && ! preg_match('/#6D28D9/i', $t), "$p : gabarit commun, date réelle du texte");
    }
    foreach (['404', 'bloque', 'maintenance'] as $p) {
        ok(str_contains($lire("app/Legacy/pub_$p.php"), 'pub__message.php'), "$p : gabarit commun");
    }
    ok(! str_contains($lire('app/Legacy/pub_bloque.php'), '$_SESSION'), 'compte suspendu : message affiché même déconnecté');
    $ouverts = (new ReflectionClassConstant(App\Http\Middleware\MaintenanceMode::class, 'OUVERTS'))->getValue();
    foreach (['webhooks/moneroo', 'utilisateur/paiement/retour', 'api/utilisateur/payer/verify'] as $u) {
        ok(Illuminate\Http\Request::create('/' . $u)->is(...$ouverts), "maintenance : /$u reste ouvert");
    }
    foreach (['utilisateur/dashboard', 'api/utilisateur/payer/init', 'register'] as $u) {
        ok(! Illuminate\Http\Request::create('/' . $u)->is(...$ouverts), "maintenance : /$u est fermé");
    }
    $i = $lire('app/Http/Middleware/InjectLiveScript.php');
    ok(str_contains($i, '$apres') && str_contains($i, 'beforeinstallprompt'), 'scripts secondaires chargés après l\'affichage');
    $ai = $lire('app/Services/Ai/AiTextService.php');
    ok(str_contains($ai, 'clesIa()') && str_contains($ai, 'DELAI_TOTAL'), 'IA : clé suivante en cas de refus, durée totale bornée');
});

group('Sécurité — administration : fichiers créés, numéros et prix (D-067, 26/12/2026)', function () {
    foreach (['create', 'update'] as $a) {
        $t = (string) file_get_contents(app_path("Legacy/admin_api_admin_templates_$a.php"));
        ok(! str_contains($t, '{$nom}') && str_contains($t, '{$nomSafe}'), "modèle/$a : le nom saisi n'est jamais recopié tel quel dans un fichier PHP");
    }
    $m = new App\Http\Middleware\EntreesPropres;
    $code = fn (string $u, array $d) => $m->handle(Illuminate\Http\Request::create($u, 'POST', $d), fn () => new Illuminate\Http\Response('ok'))->getStatusCode();
    foreach ([['user_id' => ['x']], ['user_id' => true], ['id' => "1' OR 1=1"], ['prix' => '-5'], ['prix_creation_cv' => 'gratuit'], ['montant' => [9]], ['id' => '99999999999999']] as $d) {
        ok($code('/api/admin/essai', $d) === 422, 'administration, refusé : ' . json_encode($d));
    }
    foreach ([['user_id' => 12], ['id' => '7', 'abonnement_id' => null], ['abonnement_id' => ''], ['prix' => '1500,50'], ['google_client_id' => 'abc.apps'], ['user_ids' => [1, 2]]] as $d) {
        ok($code('/api/admin/essai', $d) === 200, 'administration, accepté : ' . json_encode($d));
    }
    ok($code('/api/utilisateur/essai', ['id' => ['x']]) === 422 && $code('/api/utilisateur/essai', ['template_id' => 'mack']) === 200, 'utilisateur : jamais de liste à la place d\'un numéro');
});

group('Paramètres : un seul onglet envoyé à la fois (D-107)', function () {
    $s = (string) file_get_contents(dirname(__DIR__, 2) . '/app/Legacy/admin_settings.php');
    foreach (['general', 'identite', 'services', 'admins', 'password', 'securite'] as $o) {
        ok(preg_match('/id="tab-' . $o . '"><\?php [^\n]*if \(\$onglet === \'' . $o . '\'\)/', $s) === 1, "onglet $o : contenu envoyé seulement quand il est ouvert");
    }
    ok(str_contains($s, "phLiveSwap(['.content']") && str_contains($s, "in_array(\$_GET['onglet'] ?? '', \$onglets, true)"), 'ouverture sans rechargement, onglets limités aux droits de la personne');
});

group('Droits des administrateurs impossibles à contourner (D-108)', function () {
    $racine = dirname(__DIR__, 2);
    // 1. Aucune trace de l'ancienne règle « aucune ligne = tous les droits »
    $restes = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($racine . '/app', FilesystemIterator::SKIP_DOTS)) as $f) {
        $t = $f->getExtension() === 'php' && $f->getFilename() !== 'Droits.php' ? (string) file_get_contents($f->getPathname()) : '';
        if (preg_match('/adminHasAllPerms\'\] = (?:empty\(|true)|adminHasAllPerms\'\] \?\? true|->permissions\(\)|NOT IN \(\s*SELECT DISTINCT admin_id/', $t)) {
            $restes[] = $f->getFilename();
        }
    }
    ok($restes === [], 'ancienne règle absente partout : ' . implode(', ', $restes));
    // 2. Chaque adresse de l'administration demande une section connue
    $routes = (string) file_get_contents($racine . '/routes/admin_legacy.php');
    preg_match_all('/^\s*Route::(?!redirect).*$/m', $routes, $l);
    $sans = array_filter($l[0], fn ($x) => str_contains($x, "'/") && ! str_contains($x, 'can.admin:'));
    preg_match_all("/can\.admin:([a-z-]+)/", $routes, $m);
    ok($sans === [] && array_diff($m[1], array_keys(App\Support\Admin\Droits::SECTIONS)) === [], 'toutes les adresses exigent une section de la liste');
    // 3. Vraie base : le contrôle lui-même
    $avant = config('database.default');
    config(['database.connections.droits' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''], 'database.default' => 'droits']);
    App\Support\Admin\Droits::oublier();
    try {
        Illuminate\Support\Facades\Schema::create('users', function ($t) { $t->increments('id'); $t->string('email')->nullable(); $t->integer('role'); });
        Illuminate\Support\Facades\Schema::create('admin_permissions', function ($t) { $t->integer('admin_id'); $t->string('permission'); });
        foreach ([1 => 0, 2 => 0, 3 => 1] as $id => $role) Illuminate\Support\Facades\DB::table('users')->insert(['id' => $id, 'email' => "u$id@essai.test", 'role' => $role]);
        Illuminate\Support\Facades\DB::table('admin_permissions')->insert(['admin_id' => 2, 'permission' => 'support']);
        $mig = require $racine . '/database/migrations/2026_12_28_000002_super_administrateurs.php';
        $mig->up();
        $u = fn ($id) => App\Models\User::find($id);
        $D = App\Support\Admin\Droits::class;
        ok($D::supers() === [1] && $D::estSuper($u(1)) && ! $D::estSuper($u(2)) && ! $D::estSuper($u(3)), 'mise à jour : seuls les administrateurs sans restriction deviennent super administrateurs');
        ok($D::peut('support', $u(2)) && ! $D::peut('users', $u(2)) && ! $D::peut('support', $u(3)), 'une section cochée s’ouvre, les autres non, un utilisateur jamais');
        Illuminate\Support\Facades\DB::table('admin_permissions')->where('admin_id', 2)->delete();
        $mig->up();
        ok(! $D::estSuper($u(2)) && $D::de($u(2)) === [] && $D::accueil($u(2)) === null, 'droits effacés, mise à jour rejouée : aucun accès, jamais tous les droits');
        $D::enregistrer(2, array_merge(array_keys($D::SECTIONS), ['super_admin', 'invente', ['x']]));
        ok(! $D::estSuper($u(2)) && count($D::de($u(2))) === count($D::SECTIONS) && Illuminate\Support\Facades\DB::table('admin_permissions')->count() === count($D::SECTIONS), 'tout coché ne fait pas un super administrateur ; un nom inventé est ignoré');
        $D::enregistrer(2, ['settings']);
        $essai = function (string $section, string $url) use ($u) {
            $q = Illuminate\Http\Request::create($url); $q->setUserResolver(fn () => $u(2));
            try {
                return (new App\Http\Middleware\EnsureAdminPermission)->handle($q, fn () => response('ouvert'), $section);
            } catch (Symfony\Component\HttpKernel\Exception\HttpException $e) {
                return response('', $e->getStatusCode());
            }
        };
        ok($essai('retrait', '/admin/retrait')->getStatusCode() === 403 && $essai('settings', '/admin/settings')->getContent() === 'ouvert', 'adresse tapée à la main : refusée');
        ok(str_ends_with((string) $essai('dashboard', '/admin/dashboard')->headers->get('Location'), '/admin/settings'), 'après la connexion : première page autorisée, pas une erreur');
    } finally {
        config(['database.default' => $avant]);
        App\Support\Admin\Droits::oublier();
    }
});

group('Ni emoji ni sticker dans l’interface (D-109)', function () {
    $racine = dirname(__DIR__, 2); $trouves = [];
    foreach (['app/Legacy', 'app/Support/Chat', 'app/Support/Legacy', 'resources/views'] as $d) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$racine/$d", FilesystemIterator::SKIP_DOTS)) as $f) {
            // La messagerie garde le choix d'emojis de la personne qui écrit
            if (in_array($f->getFilename(), ['admin_support.php', 'support.php'], true)) continue;
            if (preg_match('/[\x{1F000}-\x{1FAFF}\x{26A0}\x{2705}\x{274C}\x{2728}\x{26D4}\x{2753}\x{23F3}]/u', (string) file_get_contents($f->getPathname()))) $trouves[] = $f->getFilename();
        }
    }
    ok($trouves === [], 'aucun emoji : ' . implode(', ', $trouves));
    ok(str_contains(ico('lieu'), '<svg') && str_contains(ico('inconnue'), '<svg'), 'icônes au trait');
});
