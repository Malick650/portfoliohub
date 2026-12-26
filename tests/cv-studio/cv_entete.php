<?php
/**
 * CV : tailles de l'en-tête (nom et prénom, titre du poste, coordonnées) réglables à part, 19/12/2026.
 * Chargé par tests/cv-studio/run.php (aucune base, aucun réseau).
 */

use App\Support\Cv\CvDesign;
use App\Support\Cv\CvStudioConfig;

group('CV : tailles de l\'en-tête réglables (19/12/2026)', function () {
    $root = dirname(__DIR__, 2);
    eq(CvDesign::sanitize(['size_name' => 1.5, 'size_title' => '1.25', 'size_contact' => 1.1]), ['size_name' => 1.5, 'size_title' => 1.25, 'size_contact' => 1.1], 'nom, titre et coordonnées : coefficients conservés');
    eq(CvDesign::sanitize(['size_name' => 9, 'size_contact' => 0.1]), ['size_name' => 2.0, 'size_contact' => 0.7], 'valeurs bornées (nom ≤ 200 %, coordonnées ≥ 70 %)');
    eq(CvDesign::sanitize(['size_name' => 1, 'size_title' => 'grand', 'size_contact' => '1;color:red']), [], 'taille d\'origine, texte ou injection : rien de stocké');
    eq(CvDesign::sanitize(['size_title' => 1.234]), ['size_title' => 1.25], 'arrondi au pas du curseur (5 %)');

    $tpls = (array) config('cv_studio_templates');
    $sans = [];
    foreach (glob($root . '/resources/views/cv/templates/*.php') as $f) {
        $k = basename($f, '.php');
        $h = $tpls[$k]['header'] ?? null;
        if (! $h || empty($h['name']) || empty($h['title']) || empty($h['contact'])) { $sans[] = $k; continue; }
        $src = (string) file_get_contents($f);
        foreach ($h as $sel) {
            foreach (explode(',', $sel) as $one) {
                if (! preg_match('/class="(?:[^"]*\s)?' . preg_quote(ltrim(trim($one), '.'), '/') . '(?:\s[^"]*)?"/', $src)) { $sans[] = "$k ($one)"; }
            }
        }
    }
    eq($sans, [], 'chaque modèle désigne son nom, son titre et ses coordonnées, et ces classes existent dans le modèle');

    $css = CvDesign::css(['size_name' => 1.5, 'size_contact' => 1.2], 'cvclassique');
    ok(str_contains($css, '.hd-name{zoom:1.5}') && str_contains($css, '.hd-c,.civil-item{zoom:1.2}') && ! str_contains($css, '.hd-tit{'), 'CSS : seuls les éléments réglés sont agrandis (zoom)');
    eq(CvDesign::css([], 'cvclassique'), '', 'sans réglage : rendu strictement d\'origine');
    ok(isset(CvStudioConfig::headerSizes()['name']['max']), 'bornes transmises à l\'éditeur');

    $tb = (string) file_get_contents($root . '/public/js/cv-studio/studio.toolbar.js');
    $fm = (string) file_get_contents($root . '/public/js/cv-studio/studio.form.js');
    ok(str_contains($fm, 's.__design = designState()'), 'un changement de design seul est enregistré automatiquement (il compte dans « modifié »)');

    ok(str_contains($tb, "title('Taille de l\\'en-tête')") && str_contains($tb, "'size_contact', 'contact', 'Coordonnées'"), 'éditeur : trois curseurs dans le panneau « Police »');
});
