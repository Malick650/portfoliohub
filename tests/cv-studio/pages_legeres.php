<?php

/** Page publique des portfolios (D-121), pages plus légères (D-122). */

use App\Support\Ui\BlocsFixes;

group('Pages légères — scripts et styles fixes en fichiers (D-122)', function () {
    $dir = sys_get_temp_dir() . '/ph-blocs-' . getmypid();
    config(['portfoliohub.blocs_dossier' => $dir]);
    BlocsFixes::oublier();
    try {
        $n = BlocsFixes::refaire();
        ok($n > 40, "blocs préparés depuis les vues : $n");
        $fichiers = glob("$dir/*.{js,css}", GLOB_BRACE);
        ok($fichiers && ! array_filter($fichiers, fn ($f) => str_contains((string) file_get_contents($f), '<?')), 'aucun morceau de PHP dans un fichier public');
        $gros = str_repeat('/* long commentaire */ ', 120);
        ok(count(BlocsFixes::extraire("<script>$gros var a = <?= \$secret ?>;</script>")) === 0, 'valeur inconnue dans un script : il reste dans la page');
        ok(count(BlocsFixes::extraire("<script>$gros var a = <?= ph_val(json_encode(\$x)) ?>;</script>")) === 1, 'valeur déclarée (ph_val) : le reste du script part dans le fichier');
        ok(count(BlocsFixes::extraire("<style>$gros .a{stroke:url(#b)}</style>")) === 0, 'adresse relative dans un style : il reste dans la page');

        // Rendu réel d'un bloc : le fichier et la page redonnent exactement le même programme.
        $src = (string) file_get_contents(resource_path('views/user/cv-editor.php'));
        preg_match_all('#<script>(.*?)</script>#s', $src, $m);
        $bloc = (string) collect($m[1])->sortByDesc(fn ($x) => strlen($x))->first();
        $k = 0;
        $rendu = preg_replace_callback('#<\?=.*?\?>\n?#s', function () use (&$k) { return ph_val('"valeur-privee-' . $k++ . '"'); }, $bloc);
        $h = BlocsFixes::appliquer("<p>x</p><script>$rendu</script>");
        ok(preg_match('#<script>var PHV_(\w{12})=\["valeur-privee-0",.*?\]</script><script src="/blocs/((\w+)\.js)\?v=\d+"></script>#', $h, $x) === 1 && str_starts_with($x[3], $x[1]), 'éditeur de CV : programme en fichier, valeurs dans la page');
        $f = (string) file_get_contents("$dir/$x[2]");
        ok(! str_contains($f, 'valeur-privee') && substr_count($f, 'PHV_' . $x[1] . '[') === $k, 'aucune donnée de la page dans le fichier');
        eq(preg_replace_callback('/PHV_\w{12}\[(\d+)\]/', fn ($y) => '"valeur-privee-' . $y[1] . '"', $f), str_replace('/*§*/', '', $rendu), 'même programme, au caractère près');
        $pirate = "<script>$gros var a='/*§*/'+1;</script>";
        eq(BlocsFixes::appliquer($pirate), $pirate, 'bloc inconnu : jamais modifié, jamais écrit');
        array_map('unlink', $fichiers);
        ok(! str_contains(BlocsFixes::appliquer("<script>$rendu</script>"), '/blocs/'), 'fichier absent : le bloc reste dans la page');
    } finally {
        array_map('unlink', glob("$dir/*") ?: []);
        @rmdir($dir);
        config(['portfoliohub.blocs_dossier' => null]);
        BlocsFixes::oublier();
    }
    $l = (string) file_get_contents(app_path('Http/Middleware/InjectLiveScript.php'));
    ok(str_contains($l, "self::installable(\$p) && preg_match('#^(utilisateur|admin)/#', \$p)"), 'aperçus et impressions jamais allégés');
});

group('Modèles de portfolio — la page défile toute seule (D-123)', function () {
    foreach (glob(public_path('img/demos/site-*.mp4')) as $f) {
        $n = basename($f, '.mp4');
        if (! str_ends_with($n, '-tel')) { ok(\App\Services\Accueil\Ecrans::adresseFilm("$n-tel") !== null, "$n : film pour téléphone présent"); }
    }
    ob_start(); include resource_path('views/accueil/modeles.php'); $h = (string) ob_get_clean();
    eq(substr_count($h, 'data-film-tel="'), 3, 'accueil : les trois portfolios de l\'éventail défilent');
});

group('Les cinq services en cartes (D-124)', function () {
    ob_start(); include resource_path('views/public/_services.php'); $h = (string) ob_get_clean();
    foreach (array_keys(\App\Services\Seo\GuidesMarque::services()) as $c) { ok(str_contains($h, "/$c\">") && preg_match("#sv5-$c\".*?<img #s", $h) === 1, "$c : lien et image"); }
    preg_match_all('#src="[^"]*?(/img/[^?"]+)#', $h, $m);
    ok($m[1] && ! array_filter($m[1], fn ($f) => ! is_file(public_path($f))), 'toutes les images existent');
    ok(preg_match('/class="mq-boutons".*?_services\.php/s', (string) file_get_contents(resource_path('views/accueil/demos.php'))) === 1, 'accueil sur ordinateur : boutons, puis cartes à la suite');
    ok(preg_match('/@media\(max-width:760px\)\{\s*\.mq-hero\{display:flex.*?\.mq-scene\{order:1\}\.mq-hero>\.mq-actions\{order:2/s', (string) file_get_contents(public_path('css/accueil-maquette.css'))) === 1, 'accueil sur téléphone : boutons juste après les trois cartes');
    ok(str_contains((string) file_get_contents(public_path('css/ph-services.css')), '.mq-services .sv5 li:last-child{grid-column:1/-1}'), 'accueil : cartes sur tous les écrans, la dernière en largeur');
});

group('Portfolios publiés — page ouverte à tous (D-121)', function () {
    foreach (['login', 'register'] as $v) {
        $s = (string) file_get_contents(resource_path("views/auth/$v.php"));
        ok(str_contains($s, '/utilisateur/social?voir=1"') && ! str_contains($s, 'mobile-dark-panel') && ! str_contains($s, 'mobile-preview-banner'), "$v : « Voir les portfolios » ouvre la page sociale, rien entre ce bouton et le pied de page");
    }
    $r = (new \App\Http\Middleware\StartVisitor())->handle(\Illuminate\Http\Request::create('/utilisateur/social?q=dev'), fn () => response('non'));
    ok($r->isRedirect() && str_ends_with((string) $r->headers->get('Location'), '/portfolios?q=dev'), 'ancienne adresse sans compte : page publique, jamais la connexion');
    $r = (new \App\Http\Middleware\StartVisitor())->handle(\Illuminate\Http\Request::create('/utilisateur/social?voir=1', 'GET', [], [], [], ['HTTP_USER_AGENT' => 'Mozilla/5.0 (compatible; Googlebot/2.1)']), fn () => response('non'));
    ok($r->isRedirect(), 'robot : page publique, aucun compte visiteur ouvert');
    ok(\App\Support\Visiteur::allowed('api/utilisateur/offres/alerte'), 'visiteur : son accord à l\'avis de vigilance est gardé, il ne revient pas en boucle');
    ok(\App\Support\Visiteur::allowed('utilisateur/social') && ! \App\Support\Visiteur::allowed('api/utilisateur/portfolio/like'), 'visiteur : regarde, mais aimer demande un compte');
    ok(in_array('portfolios', array_column(\App\Support\Seo\Referencement::adresses(), 0), true) && \App\Support\Seo\Referencement::visible('portfolios'), 'page proposée aux moteurs, présente dans le plan du site');
    ok(str_contains(\App\Support\Seo\Referencement::llms(), '/portfolios)'), 'page annoncée aux assistants IA');
    $v = (string) file_get_contents(resource_path('views/public/portfolios.php'));
    ok(preg_match_all('/<\?= \$pf\[/', $v) === 0 && str_contains($v, '$h($pf[\'slug\'])'), 'toute valeur de la base est échappée');
    ok(str_contains((string) file_get_contents(app_path('Legacy/social.php')), '"explorer\":false'), 'un membre peut retirer ses portfolios de la page');
});
