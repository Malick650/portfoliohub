<?php
// D-135 : effets d'un portfolio choisis par le membre, par partie ou par carte.

use App\Support\Portfolio\PortfolioDesign;

group('Portfolio : effets au choix (D-135)', function () {
    $p = PortfolioDesign::sanitize(['effets' => ['tout' => 'montee', 'projets:2' => 'volet', 'projets:0' => 'volet', 'projets:99' => 'volet', 'titres:1' => 'zoom', '"><script>' => 'zoom', 'why' => 'inconnu', 'faq' => ['x']],
        'survol' => ['services' => 'lueur', 'titres' => 'lueur', 'contact' => '<b>']]);
    eq($p, ['effets' => ['tout' => 'montee', 'projets:2' => 'volet'], 'survol' => ['services' => 'lueur']], 'seules les valeurs de la liste sont gardées');
    eq(PortfolioDesign::sanitize(['effets' => 'montee', 'survol' => null]), [], 'valeur mal formée : rien');
    $html = '<!doctype html><html lang="fr"><head><style>:root{--bg:#ffffff;--ink:#111111}</style></head><body></body></html>';
    foreach (array_keys(config('portfolio_design.templates')) as $t) {
        $r = PortfolioDesign::apply($html, ['effets' => ['tout' => 'zoom']], $t);
        ok(str_contains($r, 'data-pf-effets="{&quot;effets&quot;:{&quot;tout&quot;:&quot;zoom&quot;}}"') && substr_count($r, 'portfolio-effets.js') === 1 && str_contains($r, '--pfx-c:#'), "modèle $t : réglages et script présents une fois");
    }
    ok(! str_contains(PortfolioDesign::apply($html, ['motion' => 'none', 'effets' => ['tout' => 'zoom']], 'mack'), 'portfolio-effets'), 'animations « Aucune » : pas d\'effets');
    ok(! str_contains(PortfolioDesign::apply($html, ['buttons' => 'pill'], 'mack'), 'portfolio-effets'), 'sans effet réglé : aucun fichier de plus');
    $js = (string) file_get_contents(public_path('js/portfolio-effets.js'));
    $css = (string) file_get_contents(public_path('css/portfolio-effets.css'));
    $c = config('portfolio_design.effets');
    eq(array_filter(array_keys($c['entrees']), fn ($k) => ! preg_match('/^    ' . $k . ': function/m', $js)), [], 'chaque apparition proposée existe dans le script');
    eq(array_filter(array_keys($c['survols']), fn ($k) => ! str_contains($css, '.pfx-' . $k . ':is(')), [], 'chaque effet de carte proposé existe dans la feuille de style');
    foreach ($c['ambiances'] as $n => $a) {
        eq(PortfolioDesign::sanitize($a), $a, "mélange « $n » : valeurs toutes valides");
    }
});
