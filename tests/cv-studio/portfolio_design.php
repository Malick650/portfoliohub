<?php
/**
 * Personnalisation des portfolios (barre sous l'aperçu) et modèles refaits (D-065) ; identité de la plateforme : logo,
 * réseaux sociaux, section « Suivez-nous », onglets des paramètres (D-066). Chargé par tests/cv-studio/run.php.
 */

use App\Support\Portfolio\PortfolioDesign;
use App\Support\Ui\Plateforme;

group('Portfolio — personnalisation du modèle (D-065, 26/12/2026)', function () {
    $root = dirname(__DIR__, 2);
    $p = PortfolioDesign::sanitize(['font_title' => 'inconnue', 'font_size' => 'l', 'gap' => 'm', 'corners' => 'round', 'buttons' => 'pill', 'motion' => 'x', 'line_height' => 9,
        'colors' => ['accent' => '#7C3AED', 'paper' => 'red;}</style>'], 'autre' => 1]);
    ok(! isset($p['font_title'], $p['gap'], $p['motion'], $p['autre']) && ! isset($p['gap']), 'réglages : valeurs inconnues et valeurs d\'origine ignorées');
    ok(strtolower($p['colors']['accent']) === '#7c3aed' && ! isset($p['colors']['paper']), 'réglages : couleur invalide refusée (pas d\'injection de style)');
    ok($p['line_height'] <= config('portfolio_design.line_height.max'), 'réglages : interligne borné');
    ok(PortfolioDesign::encode([]) === null && PortfolioDesign::encode('n\'importe quoi') === null, 'réglages vides : rien à enregistrer');

    $html = '<html><head><style>:root{--ac:#0b6b5f;--bg:#ffffff;--ink:#0f1413}.bt{border-radius:4px}</style></head><body></body></html>';
    ok(PortfolioDesign::apply($html, null, 'clair') === $html, 'sans réglage : le modèle est rendu tel quel, au caractère près');
    $r = PortfolioDesign::apply($html, ['colors' => ['accent' => '#7c3aed'], 'buttons' => 'pill'], 'clair');
    ok(str_contains($r, '--ac:#7c3aed') && ! str_contains($r, '#0b6b5f') && str_contains($r, 'id="pf-design"'), 'couleur principale remplacée, forme des boutons ajoutée');

    // lisibilité (D-093) : couleur trop claire sur le fond, texte blanc sur un bouton clair, textes secondaires
    $html = '<html><head><style>:root{--ac:#0b6b5f;--bg:#ffffff;--ink:#0f1413;--stone:#6b7371}.bt{background:var(--ac);color:#fff}.x{color:#fff}</style></head><body></body></html>';
    $jaune = PortfolioDesign::apply($html, ['colors' => ['accent' => '#fde047']], 'clair');
    preg_match('/--ac:(#[0-9a-f]{6})/i', $jaune, $m);
    ok(\App\Support\Cv\CvColor::contrast($m[1] ?? '#ffffff', '#ffffff') >= 3, 'jaune clair sur fond blanc : foncé jusqu\'à être lisible');
    ok(str_contains($jaune, '.x{color:#fff}'), 'un texte blanc hors bouton n\'est pas touché');
    $pale = '<html><head><style>:root{--bg:#171721;--ink:#ededf3;--ac:#5266eb}.bt{background:var(--ac);color:#fff}.nm{background:var(--ac);color:var(--ink)}</style></head><body></body></html>';
    $r = PortfolioDesign::apply($pale, ['colors' => ['accent' => '#fde047']], 'solo');
    ok(str_contains($r, '--ac:#fde047') && str_contains($r, '.bt{background:var(--ac);color:#17130a}') && str_contains($r, '.nm{background:var(--ac);color:#17130a}'), 'fond sombre : la couleur choisie reste, le texte des boutons devient foncé');
    $r = PortfolioDesign::apply($pale, ['colors' => ['ink' => '#8ea2ff']], 'solo');
    ok(str_contains($r, '.nm{background:var(--ac);color:#ededf3}'), 'couleur de texte choisie : les boutons gardent leur texte d\'origine');

    foreach (config('portfolio_design.templates') as $slug => $t) {
        $src = (string) file_get_contents("$root/resources/views/portfolio/templates/$slug.php");
        ok(stripos($src, $t['accent'][0]) !== false && str_contains($src, $t['paper'][0] . ':') && str_contains($src, $t['ink'][0] . ':'), "modèle $slug : ses couleurs déclarées existent dans sa feuille de style");
    }
    foreach (['marron', 'clair', 'lima', 'ras', 'solo'] as $slug) {
        $src = (string) file_get_contents("$root/resources/views/portfolio/templates/$slug.php");
        ok(is_file("$root/public/js/portfolio-$slug.js") && str_contains($src, "_commun.php"), "modèle $slug : données communes et animations propres");
        ok(str_contains($src, '$pied()') && str_contains($src, '$piedCss'), "modèle $slug : pied de page commun (D-127)");
    }
    // Base Mack (D-129) : mêmes projets, mêmes polices, un mouvement par modèle
    $effets = [];
    foreach (['marron', 'clair', 'lima', 'ras', 'solo', 'nova', 'side'] as $slug) {
        $src = (string) file_get_contents("$root/resources/views/portfolio/templates/$slug.php");
        preg_match("/\\\$projetsMack\\(.+, '([a-z]+)'\\)/", $src, $m); $effets[] = $m[1] ?? '';
        ok(isset($m[1]) && str_contains($src, "'Instrument Serif'") && str_contains($src, "'Inter'"), "modèle $slug : projets et polices de Mack");
        ok(str_contains((string) file_get_contents("$root/public/js/portfolio-projets.js"), ($m[1] ?? '?') . ': function'), "modèle $slug : son mouvement existe");
    }
    ok(count(array_unique($effets)) === 7, 'chaque modèle a son propre mouvement de projets');
    if (! function_exists('pf_video_info')) require_once "$root/app/Support/Legacy/video_embed.php";
    if (! function_exists('pf_video_inline_card')) require_once "$root/app/Support/Legacy/video_inline.php";
    (function () use ($root) {
        require "$root/resources/views/portfolio/_mack.php";
        $l = $projetsListe([['titre' => '<b>Un</b>', 'photos' => ['uploads/a.jpg', 'uploads/b.jpg', 'uploads/c.jpg', 'uploads/d.jpg', 'uploads/e.jpg', 'uploads/f.jpg'], 'lien_projet' => 'https://exemple.com/"x'], ['titre' => ''], ['titre' => 'Deux', 'description' => 'Texte']]);
        $h = $projetsMack($l, 'envol');
        ok(count($l) === 2 && substr_count($h, 'class="pm-o"') === 2, 'projets : un projet vide est ignoré');
        ok(str_contains($h, '&lt;b&gt;Un') && ! str_contains($h, '<b>Un') && ! str_contains($h, 'com/"x'), 'projets : textes et liens échappés');
        ok(substr_count($h, '<img ') === 5 && str_contains($h, '+1<') && str_contains($h, 'Photos (6)') && str_contains($h, 'src="/uploads/a.jpg"'), 'projets : mosaïque de cinq photos, le reste annoncé');
        $s = $servicesMack([['titre' => 'A', 'prix' => '5 000'], ['titre' => ''], ['titre' => 'B']]);
        ok(substr_count($s, '<li') === 2 && str_contains($s, '>02<') && str_contains($s, 'À partir de 5 000'), 'services : numérotés, prix affiché');
    })();
    ok(str_contains((string) file_get_contents("$root/resources/views/portfolio/_commun.php"), 'use ($portfolio) {'), "photos agrandies : le script reçoit les projets");
    $ed = (string) file_get_contents("$root/resources/views/user/portfolio-editor.php");
    ok(str_contains($ed, 'id="pfDesign"') && str_contains($ed, 'portfolio-editor-design.js') && str_contains($ed, 'portfolio-editor-formulaire.js'), 'éditeur : barre de personnalisation et formulaire chargés');
});

group('Plateforme — logo, réseaux sociaux, « Suivez-nous », onglets (D-066, 26/12/2026)', function () {
    $root = dirname(__DIR__, 2);
    ok(Plateforme::adresse('facebook', 'facebook.com/essai') === 'https://facebook.com/essai', 'réseau : https ajouté');
    ok(Plateforme::adresse('youtube', 'http://www.youtube.com/@x') === 'https://www.youtube.com/@x', 'réseau : http devient https');
    foreach (['https://exemple.com/x', 'javascript:alert(1)', 'https://facebook.com.exemple.com/x', 'https://faux-facebook.com/x', ''] as $v) {
        ok(Plateforme::adresse('facebook', $v) === null, "réseau : « $v » refusé pour Facebook");
    }
    ok(Plateforme::adresse('inconnu', 'https://facebook.com/x') === null, 'réseau : seulement ceux de la liste');
    $adm = (string) file_get_contents("$root/app/Legacy/admin_settings.php");
    ok(str_contains($adm, 'save_identite') && str_contains($adm, 'admin__identite.php'), 'administration : formulaire « Réseaux et contact »');
    // E-mail de contact (D-113) : réglé au même endroit, montré seulement s'il est valable
    $avantMail = config('cache.default');
    config(['cache.default' => 'array']);
    $regle = static fn (string $m) => \Illuminate\Support\Facades\Cache::put('ph.settings', ['contact_email' => $m], 60);
    $regle('');
    ok(Plateforme::email() === null && Plateforme::phraseEmail() === '', 'e-mail de contact vide : rien ne s\'affiche');
    $regle('contact@exemple.com');
    ok(Plateforme::email() === 'contact@exemple.com' && str_contains(Plateforme::phraseEmail(), 'href="mailto:contact@exemple.com"'), 'e-mail de contact réglé : lien pour écrire');
    $regle('"><script>@x');
    ok(Plateforme::email() === null, 'e-mail de contact abîmé : jamais affiché');
    \Illuminate\Support\Facades\Cache::forget('ph.settings');
    config(['cache.default' => $avantMail]);
    ok(str_contains(implode(' ', Plateforme::enregistrer(['contact_email' => 'contact@'])), 'E-mail de contact'), 'e-mail de contact incomplet : refusé, rien n\'est enregistré');
    ok(! str_contains((string) file_get_contents("$root/app/Http/Controllers/User/SupportController.php"), "\$admin->email"), 'support : l\'adresse personnelle de l\'administrateur n\'est plus montrée');
    // Marque (D-105) : logo réglé à côté du nom, et lu partout au même endroit
    $gen = substr($adm, (int) strpos($adm, 'id="tab-general"'), 2500);
    ok(str_contains($gen, 'admin__logo.php') && str_contains($gen, 'name="app_name"') && str_contains($gen, 'multipart/form-data'), 'administration : logo et nom dans le même formulaire');
    $cacheAvant = config('cache.default');
    config(['cache.default' => 'array']);                                // sinon le test lit le logo enregistré sur le site local
    ok(str_contains(Plateforme::symbole(), '<img') && str_contains(Plateforme::symbole(), '/marque/icone-192.png'), 'sans logo enregistré : logo d\'origine, jamais un dessin recoloré');
    $M = \App\Services\Marque::class;
    config(['cache.default' => $cacheAvant]);
    ok($M::fichier('../../.env') === null && $M::fichier('icone-9999.png') === null && $M::fichier('connexion1.png') === null, 'images de la marque : seulement celles de la liste');
    $p = $M::fichier('partage.jpg');
    ok(is_string($p) && getimagesize($p)[0] === 1200 && getimagesize($p)[1] === 630, 'image de partage : 1200 × 630, au nom de la plateforme');
    $f = \Illuminate\Http\UploadedFile::fake()->create('logo.php', 4, 'image/png');
    ok(str_starts_with(Plateforme::enregistrerLogo($f, false), 'Logo :'), 'logo : un fichier qui n\'est pas une image est refusé');
    $ico = app(\App\Http\Controllers\ApplicationController::class)->favicon();
    ok($ico->headers->get('Content-Type') === 'image/x-icon' && str_starts_with($ico->getContent(), "\0\0\1\0\1\0") && substr($ico->getContent(), 23, 3) === 'PNG', '/favicon.ico : icône du site, tirée du logo');
    $tm = (string) file_get_contents("$root/resources/views/accueil/modeles.php");
    $ac = (string) file_get_contents("$root/app/Legacy/pub_accueil.php");
    ok(strpos($ac, 'id="tarifs"') < strpos($ac, 'accueil/modeles.php') && strpos($ac, 'accueil/modeles.php') < strpos($ac, 'class="cta-section"'), 'accueil : « tous les modèles » juste après les abonnements');
    ok(str_contains((string) file_get_contents("$root/app/Legacy/pub_accueil.php"), 'accueil/modeles.php') && str_contains($tm, '/modeles">Voir tous les modèles') && str_contains($tm, 'Galerie::sections()'), 'accueil : section « tous les modèles » avec son bouton, nombre lu dans la galerie');
    ok(! preg_match('/PortfolioHub/', (string) preg_replace('#^\s*(/?\*|//).*$#m', '', (string) file_get_contents("$root/public/js/ph-installer.js"))), 'fenêtre d\'installation : nom lu dans la page, pas écrit en dur');
    // Pied de page unique (D-105) : l'accueil inclut celui de toutes les pages publiques, il n'a plus le sien.
    $acc = (string) file_get_contents("$root/app/Legacy/pub_accueil.php");
    $sv = strpos($acc, 'accueil/suivez');
    $pp = strpos($acc, 'pub__footer_public.php');
    ok($sv !== false && $pp !== false && $sv < $pp && ! str_contains($acc, '<footer'), 'accueil : section « Suivez-nous » juste avant le pied de page commun');
    ok(str_contains((string) file_get_contents("$root/app/Legacy/pub__footer_public.php"), 'Plateforme::rangee(true)'), 'pied de page commun : icônes des réseaux renseignés');
    $par = (string) file_get_contents("$root/app/Legacy/user_parametres.php");
    foreach (['profile', 'securite', 'apparence', 'notifs', 'compte'] as $o) {
        ok(str_contains($par, 'data-onglet="' . $o . '"'), "paramètres : onglet $o");
    }
});

group('Portfolio — miniatures des vidéos (D-128, 28/12/2026)', function () {
    require_once app_path('Support/Legacy/video_embed.php');
    $t = microtime(true);
    $u = pf_video_thumb(pf_video_info('https://www.instagram.com/reel/EssaiMiniature1/?x=1'));
    ok(str_contains($u, '/miniature-video?v=') && microtime(true) - $t < 0.5, 'miniature donnée sans attendre Instagram');
    ok(pf_video_thumb(pf_video_info('/uploads/x.mp4')) === '' && pf_video_thumb(pf_video_info('https://exemple.test/page')) === '', 'fichier déposé ou site inconnu : aucune copie');
    parse_str((string) parse_url($u, PHP_URL_QUERY), $q);
    ok(hash_equals(App\Services\MiniatureVideo::signer($q['v']), $q['s']), 'adresse signée');
    $c = app(App\Http\Controllers\ImageController::class);
    foreach (['signature changée' => ['v' => $q['v'], 's' => str_repeat('0', 32)], 'adresse interne non signée' => ['v' => base64_encode('http://127.0.0.1/'), 's' => '']] as $nom => $p) {
        $code = 0;
        try {
            $c->video(Illuminate\Http\Request::create('/miniature-video', 'GET', $p));
        } catch (Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $code = $e->getStatusCode();
        }
        ok($code === 404, "$nom : refusée");
    }
    $src = (string) file_get_contents(app_path('Support/Legacy/video_inline.php'));
    ok(str_contains($src, 'preload="none"') && ! str_contains($src, 'background-image:url(\''), 'vidéo déposée chargée seulement à l\'approche, miniature demandée une seule fois');
    ok(str_contains((string) file_get_contents(app_path('Legacy/pub_api_ai_extract.php')), '$maxTokensForType = 8000;'), 'extraction du portfolio : même longueur de réponse que pour le CV');
});

group('Portfolio Marron — cartes au défilement, aucun défilement de côté', function () {
    $r = dirname(__DIR__, 2);
    $v = (string) file_get_contents($r . '/resources/views/portfolio/templates/marron.php');
    $j = (string) file_get_contents($r . '/public/js/portfolio-marron.js');
    eq(substr_count($v, 'data-pile'), 6, 'Parcours, Formations et Avis : trois piles de cartes (et leurs trois règles de style)');
    ok(! str_contains($v, 'overflow-x:auto') && ! str_contains($v, 'scroll-snap'), 'plus aucune liste à faire défiler de côté');
    ok(str_contains($j, "PF.cartes(pc, 'cascade'") && str_contains($j, "PF.cartes(\$('foS'), 'roue')") && str_contains($j, "PF.cartes(\$('av'), 'livre')"), 'un geste propre à chaque section');
});
