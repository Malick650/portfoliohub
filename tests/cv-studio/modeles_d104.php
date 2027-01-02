<?php

/** Page « Modèles » : gammes, images, liens, retrait d'un modèle (D-104). */
use App\Services\Seo\Galerie;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

group('Page Modèles — gammes, images et liens (D-104)', function () {
    $root = dirname(__DIR__, 2);
    $avant = config('database.default');
    config(['database.connections.galerie' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''], 'database.default' => 'galerie']);
    DB::purge('galerie');
    Cache::forget('galerie.modeles.v4');
    try {
        foreach (['cv_templates' => 'slug', 'templates' => 'file_path'] as $t => $col) {
            Schema::create($t, function ($b) use ($col) {
                $b->increments('id');
                $b->string('nom');
                $b->string($col);
                $b->boolean('is_active')->default(true);
            });
        }
        foreach (['cvclassique', 'cvgray', 'cvgreen', 'cvmoderne', 'cvnavy', 'cvorange', 'cvrouge', 'cvteal', 'cvtwocol'] as $s) {
            DB::table('cv_templates')->insert(['nom' => 'CV ' . $s, 'slug' => $s]);
        }
        foreach (['clair', 'doree', 'lima', 'mack', 'marron', 'nova', 'ras', 'side', 'solo'] as $s) {
            DB::table('templates')->insert(['nom' => $s, 'file_path' => $s . '.php']);
        }
        $S = Galerie::sections();
        eq([array_column($S, 'cle'), array_column($S, 'total')], [['cv', 'lettre', 'portfolio'], [9, count(\App\Support\Letter\LetterTemplates::TEMPLATES), 9]], 'trois rubriques, aucun modèle oublié');
        $l = $gestes = [];
        foreach ($S as $s) {
            foreach ($s['gammes'] as $g) {
                $gestes[] = $g['geste'];
                array_push($l, ...$g['modeles']);
            }
        }
        ok(count($gestes) === count(array_unique($gestes)), 'chaque gamme a son propre mouvement');
        $js = file_get_contents($root . '/public/js/ph-modeles.js');
        ok(array_filter($gestes, fn ($g) => ! str_contains($js, "    $g: {")) === [], 'chaque mouvement existe dans le script');
        ok(count($l) === count(array_unique(array_column($l, 'img'))) && array_filter($l, fn ($m) => ! is_file($root . '/public' . $m['img'])) === [], 'une image par modèle, toutes présentes');

        $h = view('public.modeles', ['sections' => $S, 'metiers' => \App\Services\Seo\Metiers::tous(), 'cle' => 'modeles'])->render();
        ok(substr_count($h, '<h1') === 1 && substr_count($h, '<li style="--i:') === count($l) && substr_count($h, '/accueil/demo/') === 3, 'page : un titre, tous les modèles, trois démonstrations');
        // Les trois cartes du haut sont un décor (aria-hidden) : texte alternatif vide, comme il se doit. Toutes les autres images sont décrites.
        $main = substr($h, (int) strpos($h, '<main'), (int) strpos($h, '</main>') - (int) strpos($h, '<main'));
        $sansDecor = preg_replace('~<div class="mo-even" aria-hidden="true">.*?</div>~s', '', $main, -1, $nDecor);
        ok($nDecor === 1 && substr_count($sansDecor, '<img') >= count($l) && ! preg_match('/<img(?![^>]*alt="[^"]+")[^>]*>/', $sansDecor), 'chaque image a une description (décor mis à part)');
        ok(\App\Support\Seo\Referencement::page('modeles') !== null && str_contains(\App\Support\Seo\Referencement::plan(), '/modeles<'), 'page annoncée aux moteurs de recherche');

        // Vrais modèles (D-105) : chaque carte montre le modèle lui-même, en fenêtre et sans nouvel onglet.
        ok(substr_count($h, 'data-grand="') === count($l) && ! str_contains($h, 'target="_blank"'), 'chaque modèle s\'ouvre dans une fenêtre, jamais dans un nouvel onglet');
        ok(array_filter($l, fn ($m) => ! str_contains($m['lien'], '/template/') && ! str_starts_with($m['vrai'], '/modeles/vrai/')) === [], 'CV et lettres : affichés en vrai texte');
        foreach ($l as $m) {
            if (str_starts_with($m['img'], '/img/galerie/portfolio-')) { ok(is_file($root . '/public' . str_replace('.webp', '-tel.webp', $m['img'])) && getimagesize($root . '/public' . $m['img'])[0] === 1440, basename($m['img']) . ' : haute définition, ordinateur et téléphone'); }
        }
        foreach (array_keys(\App\Support\Letter\LetterTemplates::TEMPLATES) as $k) {
            $f = Galerie::feuille('lettre', $k);
            if (! str_contains($f, 'Dossou') || stripos($f, '<script') !== false) { ok(false, "lettre $k : vrai texte, sans script"); }
        }
        $cle = 'galerie.feuille.v2.' . Galerie::vrai('cv', 'inventé');
        ok(Galerie::feuille('cv', 'inconnu') === '' && Galerie::feuille('lettre', '../x') === '' && Galerie::feuille('cv', 'inventé') === '' && ! Cache::has($cle), 'adresse inventée : rien, et rien en cache');
        $rq = \Illuminate\Http\Request::create('/modeles/vrai/lettre/bandeau');
        $rp = (new \App\Http\Middleware\InjectLiveScript())->handle($rq, fn () => app(\App\Http\Controllers\SeoController::class)->vrai('lettre', 'bandeau'));
        $cc = (string) $rp->headers->get('Cache-Control');
        ok(stripos((string) $rp->getContent(), '<script') === false && str_contains($cc, 'private') && str_contains($cc, 'max-age=86400') && str_contains((string) $rp->headers->get('X-Robots-Tag'), 'noindex'), 'réponse : aucun script ajouté, gardée un jour par le seul navigateur du visiteur, hors des moteurs');
        ok(app('router')->getRoutes()->match(\Illuminate\Http\Request::create('/modeles/vrai/lettre/bandeau'))->getActionMethod() === 'vrai', 'adresse des modèles branchée');
        ok(array_filter(Galerie::ACCUEIL, fn ($x) => ! ($x[0] === 'cv' ? is_file($root . "/resources/views/cv/templates/$x[1].php") : isset(\App\Support\Letter\LetterTemplates::TEMPLATES[$x[1]]))) === [], 'accueil et guides : modèles existants');

        DB::table('cv_templates')->whereIn('slug', ['cvgray', 'cvgreen'])->update(['is_active' => 0]);
        Cache::forget('galerie.modeles.v4');
        $cv = Galerie::sections()[0];
        eq([$cv['total'], count($cv['gammes'])], [7, 2], 'modèle retiré par l\'administrateur : absent, et sa gamme vide disparaît');
    } finally {
        Cache::forget('galerie.modeles.v4');
        config(['database.default' => $avant]);
        DB::purge('galerie');
    }
});
