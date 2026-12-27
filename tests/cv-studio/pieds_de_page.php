<?php
/**
 * En-tête de l'accueil et pieds de page publics (20/12/2026) : une seule liste de liens (app/Legacy/pub__liens_site.php)
 * pour l'accueil, la connexion, l'inscription, le mot de passe oublié, les pages légales et la page introuvable.
 * Contrôles statiques (aucun rendu, aucune base). Chargé par tests/cv-studio/run.php.
 */

group('Pieds de page et en-tête de l\'accueil — liste commune de liens', function () {
    $root = dirname(__DIR__, 2);
    require_once $root . '/app/Legacy/pub__liens_site.php';
    $accueil = file_get_contents($root . '/app/Legacy/pub_accueil.php');

    // Chaque rubrique du menu correspond à une section réelle de l'accueil (démonstrations, tarifs, témoignages).
    $demos = file_exists($root . '/resources/views/accueil/demos.php') ? file_get_contents($root . '/resources/views/accueil/demos.php') : '';
    preg_match_all("/\\['([a-z]+)',/", substr($demos, 0, (int) strpos($demos, 'foreach ($__sections')), $m);
    foreach (ph_liens_rubriques() as [$id]) {
        $ok = str_starts_with($id, 'demo-') ? in_array(substr($id, 5), $m[1], true) && str_contains($demos, 'id="demo-<?= $__id ?>"') : str_contains($accueil, 'id="' . $id . '"');
        ok($ok, "rubrique « $id » : section présente sur l'accueil");
    }
    $ids = array_column(ph_liens_rubriques(), 0);
    foreach (['demo-offres', 'demo-cv', 'demo-portfolio', 'demo-lettre', 'tarifs', 'temoignages'] as $id) {
        ok(in_array($id, $ids, true), "pied de page : « $id » proposé");
    }

    // Toutes les adresses internes du pied de page existent dans les routes.
    $routes = file_get_contents($root . '/routes/web.php') . "'" . implode("' '", \App\Services\Seo\Guides::CLES) . "'";   // guides : la route prend ses adresses dans cette liste (D-116)
    foreach (ph_liens_site(false) as $titre => $liens) {
        foreach ($liens as [$url]) {
            if (str_contains($url, '#')) {
                continue;
            }
            $chemin = trim(parse_url($url, PHP_URL_PATH) ?? '', '/');
            ok(str_contains($routes, "'/" . $chemin . "'") || str_contains($routes, "'" . $chemin . "'") || str_contains($routes, "/" . $chemin . "'"),
                "pied de page ($titre) : « /$chemin » est une route du site");
        }
    }
    foreach (ph_liens_site(true) as $liens) {
        foreach ($liens as [$url]) {
            ok(! str_starts_with($url, '/#'), "accueil : ancre locale sans rechargement ($url)");
        }
    }

    eq(array_column(ph_liens_menu(), 1), ['Accueil', 'Modèles', 'Je suis un recruteur'], 'en-tête : trois boutons (D-104)');
    foreach (ph_liens_menu() as [$url]) {
        ok($url === '/' || str_contains($routes, "'" . $url . "'"), "en-tête : « $url » est une route du site");
    }
    ok(str_contains(file_get_contents("$root/app/Legacy/pub__entete.php"), 'is_guest'), 'en-tête : un visiteur sans compte voit « Connexion » et « Commencer »');
    foreach (['login', 'register'] as $page) {
        $v = file_get_contents("$root/resources/views/auth/$page.php");
        $ev = strpos($v, '$evTel = true');
        ok($ev !== false && $ev > strpos($v, 'class="form-sub"') && $ev > strpos($v, 'alert alert-error') && $ev < strpos($v, 'id="' . $page . 'Form"') && substr_count($v, '_eventail.php') === 2, "$page : modèles du site sur ordinateur, et sur téléphone sous le titre (et sous un message d'erreur), avant le formulaire");
    }

    // Un seul en-tête pour toutes les pages publiques, et aucun reste des anciens.
    foreach (['app/Legacy/pub_accueil.php', 'app/Legacy/pub__juridique.php', 'resources/views/public/_haut.php', 'resources/views/opportunites/publier.blade.php', 'resources/views/opportunites/recruteur.blade.php',
        'resources/views/auth/login.php', 'resources/views/auth/register.php', 'resources/views/auth/forgot.php', 'resources/views/auth/verify-email.php', 'resources/views/auth/verify-reset.php'] as $f) {
        $c = file_get_contents("$root/$f");
        ok(substr_count($c, 'pub__entete.php') === 1 && ! preg_match('/id="(navbar|mobileMenu)"|class="(gd-h|jh|op-marque)"/', $c), basename($f) . ' : en-tête commun, et lui seul');
    }

    // Plus de liens morts (« # » seul, « À propos » sans section) ni d'icônes de réseaux sans adresse.
    foreach (['app/Legacy/pub_accueil.php', 'app/Legacy/pub__footer_public.php', 'app/Legacy/pub_404.php'] as $f) {
        $c = file_get_contents($root . '/' . $f);
        $pied = strpos($c, '<footer') === false ? '' : substr($c, (int) strpos($c, '<footer'), (int) strpos($c, '</footer>') - (int) strpos($c, '<footer'));
        ok(! str_contains($pied, 'href="#"') && ! str_contains($pied, '#a-propos') && ! str_contains($pied, 'social-btn'), "$f : aucun lien mort dans le pied de page");
    }
    ok(str_contains($accueil, 'pub__entete.php') && str_contains($accueil, 'pub__footer_public.php') && ! str_contains($accueil, '<footer'),
        'accueil : en-tête, menu mobile et pied de page lisent la liste commune');
    ok(str_contains(file_get_contents($root . '/app/Legacy/pub__message.php'), "pub__footer_public.php") && str_contains(file_get_contents($root . '/app/Legacy/pub_404.php'), '$msgPiedDePage = true'), 'page introuvable : pied de page commun');
    foreach (['resources/views/auth/login.php', 'resources/views/auth/register.php', 'resources/views/auth/forgot.php', 'app/Legacy/pub__juridique.php', 'resources/views/public/_bas.php', 'resources/views/opportunites/publier.blade.php', 'resources/views/opportunites/recruteur.blade.php'] as $f) {
        ok(str_contains(file_get_contents($root . '/' . $f), 'pub__footer_public.php'), "$f : pied de page commun");
    }
});
