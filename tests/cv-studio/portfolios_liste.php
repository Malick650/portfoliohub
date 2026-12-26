<?php
/**
 * « Mes portfolios » comme « Mes CV », taille de l'en-tête dans le formulaire, barre du haut des éditeurs,
 * « Ce que je cherche » et recherches récentes complètes (D-051, 19/12/2026).
 * Chargé par tests/cv-studio/run.php après recherche_paliers.php (aucun appel réseau).
 */

use App\Services\Opportunites\Apprentissage\Historique;
use Illuminate\Support\Facades\DB;

group('Mes portfolios comme Mes CV, en-tête du CV, recherches récentes (D-051, 19/12/2026)', function () {
    $root = dirname(__DIR__, 2);
    $lire = fn (string $f) => (string) file_get_contents($root . '/' . $f);

    // ── liste des portfolios : même composant que la liste des CV ──
    $liste = $lire('resources/views/user/partials/portfolio-list.php');
    $ed = $lire('resources/views/user/portfolio-editor.php');
    ok(str_contains($ed, "include resource_path('views/user/partials/portfolio-list.php')") && ! str_contains($ed, '<!-- CAROUSEL MES PORTFOLIOS -->'), 'portfolios : l\'ancien carrousel est remplacé par le composant liste');
    ok(str_contains($ed, '/css/cv-list.css') && str_contains($ed, '/js/portfolio-list.js'), 'portfolios : même feuille de style que « Mes CV » et script de la liste chargés');
    foreach (['data-view="cards"', 'data-view="tiles"', 'data-view="rows"', 'data-live="pfCarousel"', 'data-pfl-act="menu"', 'cvl-item--new'] as $m) {
        ok(str_contains($liste, $m), 'liste des portfolios : ' . $m);
    }
    ok(str_contains($liste, '$__e(') && ! preg_match('/<\?=\s*\$__r\[/', $liste), 'liste des portfolios : toute valeur de la base est échappée');
    $js = $lire('public/js/portfolio-list.js');
    foreach (["'edit', 'Modifier'", "'Voir le portfolio'", "'share', 'Partager'", "'rename', 'Renommer'", "'stats', 'Statistiques'", "'delete', 'Supprimer'"] as $m) {
        ok(str_contains($js, $m), 'menu ⋮ des portfolios : ' . $m);
    }
    ok(str_contains($js, "'ph_pf_view'") && str_contains($js, 'live:updated'), 'portfolios : présentation mémorisée, menu qui survit au rafraîchissement en direct');
    $web = $lire('routes/web.php');
    ok(str_contains($web, "'/api/utilisateur/portfolio/rename'") && str_contains($web, "'/api/utilisateur/portfolio/delete'"), 'routes « Renommer » et « Supprimer » des portfolios');
    $svc = $lire('app/Services/Portfolio/PortfolioService.php');
    ok(str_contains($svc, 'réservée aux formules payantes') && str_contains($svc, 'encore partagé') && str_contains($svc, "where('user_id', \$actor->id)"), 'suppression d\'un portfolio : formule payante, portfolio à soi, plus partagé (comme la page Statistiques)');
    ok(str_contains($lire('database/migrations/2026_12_19_000007_portfolios_doc_name.php'), "hasColumn('portfolios', 'doc_name')"), 'migration idempotente : portfolios.doc_name');

    // ── import du portfolio : carte et fenêtre, textes du portfolio ──
    ok(str_contains($ed, 'Importer mes documents') && str_contains($ed, 'Remplir mon portfolio à partir de mes documents') && ! str_contains($ed, 'Importer mon CV</button>'), 'portfolio : bouton « Importer mes documents », textes propres au portfolio');

    // ── barre du haut des éditeurs : sans « Mes outils » ni « Aide » ──
    $sb = $lire('resources/views/user/partials/sidebar.php');
    ok(str_contains($sb, "classList.contains('cv-editor-mode') || document.body.classList.contains('pf-editor-mode')) return;"), 'éditeurs de CV et de portfolio : pas de « Mes outils » ni « Aide » dans la barre du haut');

    // ── taille de l'en-tête dans le formulaire du CV (menu ⋮ « Informations personnelles ») ──
    $so = $lire('public/js/cv-studio/studio.secopts.js');
    ok(str_contains($so, "group('Taille de l’en-tête')") && str_contains($so, "['size_name', 'name', 'Nom et prénom']") && str_contains($so, 'D.set(h[0]'), 'formulaire du CV : taille du nom, du titre et des coordonnées dans le menu ⋮ de la section');

    // ── « Ce que je cherche » ──
    $of = $lire('app/Legacy/user_offres_emploi.php');
    ok(str_contains($of, 'PR_AIDE') && str_contains($of, 'js-pr-sw') && str_contains($of, 'js-pr-pill') && str_contains($of, 'Chargement de tes réglages'), '« Ce que je cherche » : explication par réglage, interrupteurs, pastilles, plus de bloc blanc au chargement');

    // ── recherches récentes : la recherche entière (métier, ville, pays, type), même sans métier ──
    DB::table('recherches_historique')->where('user_id', 9301)->delete();
    ok(Historique::enregistrer(9301, '', 'TG', 'stage') !== null, 'recherche sans métier (pays seul) : gardée');
    ok(Historique::enregistrer(9301, '', 'ALL', 'tout') === null, '« tous les pays » sans métier : non gardée');
    Historique::enregistrer(9301, 'comptable', 'TG', 'emploi');
    Historique::enregistrer(9301, 'comptable', 'TG', 'stage');
    Historique::enregistrer(9301, 'comptable', 'BJ', 'emploi', 'Cotonou');
    $r = Historique::recentes(9301);
    eq(count($r), 4, 'même métier dans un autre pays, une autre ville ou un autre type : recherches distinctes');
    ok(! array_key_exists('', Historique::metiersPonderes(9301)), 'une recherche sans métier ne devient pas un métier du profil');
    ok(str_contains($of, "parts.push(h.ville)") && str_contains($of, "PAYS.fr[h.pays]") && str_contains($of, "lieuIn.value = b.getAttribute('data-hv')") && str_contains($of, "'&h=1'"), 'page : « comptable · Lomé · Togo · Emploi », un clic remet métier, ville, pays et type');
    DB::table('recherches_historique')->where('user_id', 9301)->delete();
});
