<?php

/** D-160 : guide illustré, lisible sans compte ; images, positions et textes cohérents. */
group('Guide d’utilisation illustré (D-160)', function () use ($root) {
    $g = App\Services\Aide\GuideUtilisation::tout();
    $ids = $fautes = [];
    foreach ($g['chapitres'] as $c) {
        foreach ($c['ecrans'] as $e) {
            $ids[] = $e['id'];
            foreach ($e['vues'] as $f => $v) {
                if ($v['points'] === []) { $fautes[] = $e['id'] . "-$f sans explication"; }
                foreach ($v['points'] as $p) {
                    [$x, $y, $l, $h] = $p['zone'];
                    if ($x < -1 || $y < -1 || $x + $l > 101 || $y + $h > 101 || $l <= 0 || $h <= 0) { $fautes[] = $e['id'] . "-$f : " . $p['n'] . ' hors de l’image'; }
                }
                if (filesize($root . '/public' . strtok($v['image'], '?')) < 8000) { $fautes[] = $e['id'] . "-$f : image vide"; }
            }
        }
    }
    eq($fautes, [], 'chaque photo a ses éléments encerclés, à l’intérieur de l’image');
    eq(count($ids), count(array_unique($ids)), 'une adresse par écran');
    eq(array_column($g['chapitres'], 'cle'), ['demarrer', 'cv', 'lettre', 'portfolio', 'offres', 'plans', 'compte'], 'tous les services sont expliqués');
    ok(! preg_match('/gratuit|—/iu', json_encode($g, JSON_UNESCAPED_UNICODE)), 'textes : ni « gratuit », ni tiret long');
    $h = view('public.guide-utilisation', ['cle' => 'guide'])->render();
    ok(substr_count($h, '<h1') === 1 && str_contains($h, 'class="gu-z') && ! str_contains($h, 'localhost:8000/img'), 'page : un seul titre, éléments encerclés');
    $aide = array_column((array) config('ph_nav.aide'), 'href', 'label');
    eq($aide['Guide'] ?? null, '/guide', 'menu « Aide » : « Guide » ouvre le guide');
    require_once $root . '/app/Legacy/pub__liens_site.php';
    ok(in_array('Guide d’utilisation', array_column(array_merge(...array_values(ph_liens_site(false))), 1), true), 'pied de page : le même guide');
    ok(App\Support\Seo\Referencement::page('guide') !== null, 'moteurs de recherche : titre et description');

    $L = App\Services\Jobs\JobSearchEngine::loisirs([(object) ['titre_poste' => 'Comptable', 'centres_interet' => '[{"interet":"Échecs"},{"interet":"Lecture"}]']]);
    ok(isset($L['echecs'], $L['lecture'], $L['football']) && ! isset($L['comptabilite']), 'offres : les centres d’intérêt ne sont plus pris pour des compétences');
    ok(! isset(App\Services\Jobs\JobSearchEngine::loisirs([(object) ['titre_poste' => 'Professeur de danse', 'centres_interet' => '']])['danse']), 'offres : un loisir qui est le métier reste une compétence');
    $vue = (string) file_get_contents($root . '/app/Legacy/user_offres_emploi.php');
    ok(str_contains($vue, "function () { profil(false); reco(false); }") && str_contains($vue, '.js-pr:not([hidden])~*'), 'offres : quitter « Ce que je cherche » montre bien l’autre onglet');
});
