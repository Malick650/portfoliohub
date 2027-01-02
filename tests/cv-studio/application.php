<?php
/**
 * Application installable (PWA, 20/12/2026) : description (manifeste), icônes, programme d'arrière-plan, page hors ligne,
 * injection dans les pages (app/Http/Middleware/InjectLiveScript.php). Le comportement du bouton et du programme d'arrière-plan
 * est testé dans tests/cv-studio/js/application.test.cjs. Chargé par tests/cv-studio/run.php.
 */

use App\Http\Controllers\ApplicationController;
use App\Http\Middleware\InjectLiveScript;

group('Application installable — manifeste, icônes, pages concernées', function () {
    $root = dirname(__DIR__, 2);

    $r = (new ApplicationController())->manifeste();
    $m = json_decode($r->getContent(), true);
    ok(str_starts_with((string) $r->headers->get('Content-Type'), 'application/manifest+json'), 'manifeste servi avec le bon type');
    ok(($m['display'] ?? '') === 'standalone' && ($m['scope'] ?? '') === '/' && str_starts_with((string) ($m['start_url'] ?? ''), '/utilisateur/dashboard'), 'ouverture en plein écran sur le tableau de bord');
    ok(trim((string) ($m['name'] ?? '')) !== '' && mb_strlen((string) ($m['short_name'] ?? '')) <= 12, 'nom et nom court (≤ 12 caractères, sous l\'icône)');
    $tailles = [];
    foreach ($m['icons'] ?? [] as $i) {
        // Icônes tirées du logo de l'administration (D-105) : servies par /marque/…, comme le navigateur les demande.
        $f = (string) \App\Services\Marque::fichier(basename((string) parse_url($i['src'], PHP_URL_PATH)));
        $dim = is_file($f) ? getimagesize($f) : false;
        ok($dim !== false && $dim[0] . 'x' . $dim[1] === $i['sizes'] && $dim['mime'] === 'image/png', "icône {$i['src']} : fichier PNG de {$i['sizes']}");
        $tailles[] = $i['sizes'] . '/' . ($i['purpose'] ?? 'any');
    }
    ok(in_array('192x192/any', $tailles, true) && in_array('512x512/any', $tailles, true) && in_array('512x512/maskable', $tailles, true), 'icônes 192 et 512, plus une icône adaptable (Android)');
    foreach (['/img/app/apple-touch-icon.png', '/img/app/favicon-32.png', '/sw.js', '/hors-ligne.html', '/js/ph-installer.js'] as $f) {
        ok(is_file($root . '/public' . $f), "fichier public présent : $f");
    }
    $routes = file_get_contents($root . '/routes/web.php');
    foreach ($m['shortcuts'] ?? [] as $s) {
        ok(str_contains($routes, "'" . $s['url'] . "'"), "raccourci « {$s['name']} » : adresse existante");
    }
    ok(str_contains($routes, "'/manifest.webmanifest'"), 'route du manifeste déclarée');

    // Programme d'arrière-plan : aucune page ni donnée gardée (D-009, données toujours à jour).
    $sw = file_get_contents($root . '/public/sw.js');
    ok(str_contains($sw, "r.mode !== 'navigate'") && ! preg_match('/cache\.put|\.put\(/', $sw), 'programme d\'arrière-plan : aucune page mise en cache, seulement la page hors ligne');

    // Pages concernées.
    foreach (['', 'login', 'register', 'tarifs', 'utilisateur/dashboard', 'utilisateur/cv', 'utilisateur/offres-emploi', 'utilisateur/cv/12/edit'] as $p) {
        ok(InjectLiveScript::installable($p) && InjectLiveScript::avecInstallation($p), "application proposée : /$p");
    }
    foreach (['portfolio/mon-site', 'cv/abc123', 'accueil/demo/cv', 'utilisateur/cv/12/preview', 'utilisateur/cv/12/print', 'utilisateur/lettres/3/preview', 'utilisateur/cv/preview-template', 'utilisateur/portfolios/4/preview', 'recruteur/' . str_repeat('a', 32)] as $p) {
        ok(! InjectLiveScript::installable($p), "pas de cloche sur /$p (page publique d'un utilisateur, aperçu ou démonstration)");
    }
    ok(InjectLiveScript::editeur('utilisateur/cv/12/edit') && InjectLiveScript::editeur('utilisateur/lettres/3/edit') && ! InjectLiveScript::editeur('utilisateur/cv'), 'éditeurs plein écran repérés (pas de bouton flottant)');

    // Injection réelle dans une page HTML.
    $mw = new InjectLiveScript();
    $page = '<!DOCTYPE html><html><head><title>t</title></head><body>' . str_repeat('x', 300) . '</body></html>';
    $html = function (string $uri) use ($mw, $page) {
        $req = \Illuminate\Http\Request::create($uri, 'GET');
        return (string) $mw->handle($req, fn () => response($page, 200, ['Content-Type' => 'text/html; charset=UTF-8']))->getContent();
    };
    $h = $html('/login');
    ok(str_contains($h, '<link rel="manifest" href="/manifest.webmanifest">') && strpos($h, 'rel="manifest"') < strpos($h, '</head>'), 'page du site : description de l\'application dans <head>');
    ok(str_contains($h, 'rel="apple-touch-icon"') && str_contains($h, 'name="theme-color"') && str_contains($h, '/js/ph-installer.js?v='), 'page du site : icône iPhone, couleur, bouton d\'installation');
    $h = $html('/portfolio/mon-site');
    ok(str_contains($h, 'ph-installer.js') && ! str_contains($h, 'ph-cloche.js'), 'portfolio public : bouton d\'installation (demande du 22/12/2026), jamais la cloche de notification');
    $h = $html('/utilisateur/cv/12/preview');
    ok(! str_contains($h, 'manifest') && ! str_contains($h, 'ph-installer'), 'aperçu : rien d\'ajouté');
    $h = $html('/utilisateur/cv/12/edit');
    ok(str_contains($h, 'ph-installer.js'), 'éditeur : bouton d\'installation proposé aussi');

    // Annonce de l'administration (D-094) : pages du site seulement, texte jamais exécuté.
    \Illuminate\Support\Facades\Cache::put('ph.settings', ['annonce_site' => 'Maintenance à 22 h </script><b>'], 60);
    $h = $html('/login');
    ok(str_contains($h, 'ph-avis.js') && str_contains($h, 'Maintenance') && ! str_contains($h, '22 h </script>'), 'annonce présente et neutralisée');
    ok(! str_contains($html('/portfolio/mon-site'), 'ph-avis.js') && ! str_contains($html('/admin/dashboard'), 'ph-avis.js'), 'annonce : ni sur un portfolio public, ni dans l\'administration');
    \Illuminate\Support\Facades\Cache::put('ph.settings', [], 60);
    ok(! str_contains($html('/login'), 'ph-avis.js'), 'sans annonce : rien d\'ajouté pour un visiteur');
    \Illuminate\Support\Facades\Cache::forget('ph.settings');
    // Initiale accentuée : une réponse JSON avec un octet coupé serait vide.
    foreach (glob($root . '/app/Legacy/*.php') as $f) {
        if (preg_match('/(?<!_)strtoupper\(\s*substr\(/', (string) file_get_contents($f))) { ok(false, 'initiale coupée au milieu d\'une lettre accentuée : ' . basename($f)); }
    }

    $soin = (string) file_get_contents($root . '/app/Services/DatabaseHealer.php');
    ok(strpos($soin, 'set_time_limit(180)') !== false && strpos($soin, 'set_time_limit(180)') < strpos($soin, 'if (! $this->isHealthy())'), 'première ouverture : la limite de 30 s est levée avant la vérification de la base');
    ok(str_contains($soin, '$this->heal($page ? 10.0 : 0.0)') && substr_count($soin, 'throw $this->attente();') === 3, 'mise à jour de la base découpée, page d\'attente qui se recharge seule');
    require_once $root . '/app/Legacy/pub__liens_site.php';
    $liens = array_merge(...array_values(ph_liens_site(false)));
    ok(! in_array(['#installer', "Installer l'application"], $liens, true) && str_contains((string) file_get_contents(dirname(__DIR__, 2) . '/resources/views/user/dashboard.php'), 'data-ph-installer'), 'installation proposée dans le tableau de bord, plus sur l\'accueil (D-131)');
    ok(str_contains($html('/'), '__phSansPastille=1') && ! str_contains($html('/utilisateur/dashboard'), '__phSansPastille'), 'accueil : aucune pastille par-dessus la page ; espace utilisateur : proposée');
});
