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
    Cache::forget('galerie.modeles.v1');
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
        ok(! preg_match('/<img(?![^>]*alt="[^"]+")[^>]*>/', substr($h, (int) strpos($h, '<main'), (int) strpos($h, '</main>') - (int) strpos($h, '<main'))), 'chaque image a une description');
        ok(\App\Support\Seo\Referencement::page('modeles') !== null && str_contains(\App\Support\Seo\Referencement::plan(), '/modeles<'), 'page annoncée aux moteurs de recherche');

        DB::table('cv_templates')->whereIn('slug', ['cvgray', 'cvgreen'])->update(['is_active' => 0]);
        Cache::forget('galerie.modeles.v1');
        $cv = Galerie::sections()[0];
        eq([$cv['total'], count($cv['gammes'])], [7, 2], 'modèle retiré par l\'administrateur : absent, et sa gamme vide disparaît');
    } finally {
        Cache::forget('galerie.modeles.v1');
        config(['database.default' => $avant]);
        DB::purge('galerie');
    }
});
