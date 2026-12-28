<?php

/** Exemples de CV complets, modèles Word, offres vivantes par pays, signature (D-125). */
group('Contenus — exemples complets, modèles Word, offres par pays (D-125)', function () {
    $M = \App\Services\Seo\Metiers::tous();
    $D = \App\Services\Seo\MetiersDetail::tous();
    eq([array_diff_key($M, $D), array_diff_key($D, $M)], [[], []], 'chaque métier a sa suite détaillée, et inversement');
    $manque = $textes = [];
    foreach ($D as $c => $d) {
        if (count($d['exp']) < 2 || $d['formation'] === [] || count($d['phrases']) < 2 || count($d['mots']) < 6 || count($d['erreurs']) < 3 || count($d['entretien']) < 3 || count($d['faq']) < 2 || $d['debutant'] === '' || $d['confirme'] === '') {
            $manque[] = $c;
        }
        $textes = array_merge($textes, [$d['debutant'], $d['confirme']], $d['erreurs'], $d['entretien'], array_column($d['faq'], 1), array_column($d['phrases'], 1));
    }
    eq($manque, [], 'chaque métier : expériences, formation, accroches, phrases, erreurs, entretien et questions');
    eq(count($textes), count(array_unique($textes)), 'aucun paragraphe répété d’un métier à l’autre');

    foreach (\App\Services\Seo\GuidesDetail::tous() as $c => $d) {
        $g = \App\Services\Seo\Guides::un($c);
        ok($g !== null && count(array_unique(array_column($g['faq'], 0))) === count($g['faq']) && count(array_unique(array_column($g['blocs'], 0))) === count($g['blocs']) && count($g['blocs']) > count($d['blocs'])
            && (! isset($d['film']) || is_file(public_path('img/demos/' . $d['film'][0] . '-ordi.mp4'))), "guide $c : complété, sans titre ni question en double, film présent");
    }

    $W = \App\Services\Seo\ModeleWord::class;
    $lire = function (string $f): array {
        $t = tempnam(sys_get_temp_dir(), 'phw');
        file_put_contents($t, $f);
        $z = new ZipArchive;
        $ok = $z->open($t) === true;
        $xml = [];
        for ($i = 0; $ok && $i < $z->numFiles; $i++) {
            $xml[$z->getNameIndex($i)] = (string) $z->getFromIndex($i);
        }
        $ok && $z->close();
        unlink($t);

        return $xml;
    };
    $faux = [];
    foreach (array_merge(array_keys($M), ['vierge']) as $c) {
        foreach (array_keys($W::STYLES) as $s) {
            $x = $lire((string) $W::cv($c, $s));
            if (count($x) !== 7 || in_array(false, array_map(fn ($v) => @simplexml_load_string($v) !== false, $x), true) || str_contains($x['word/document.xml'], '<w:tbl>')) {
                $faux[] = "$c-$s";
            }
        }
    }
    eq($faux, [], 'tous les modèles Word s’ouvrent : sept parties, XML valide, aucun tableau');
    $x = $lire((string) $W::lettre('comptable'));
    ok(str_contains($x['word/document.xml'] ?? '', 'Madame, Monsieur'), 'lettre Word remplie');
    eq([$W::cv('inconnu', 'classique'), $W::cv('comptable', 'inconnu'), $W::lettre('inconnu')], [null, null, null], 'modèle inconnu : rien');

    $kernel = app(\Illuminate\Contracts\Http\Kernel::class);
    $get = fn (string $u) => $kernel->handle(\Illuminate\Http\Request::create($u, 'GET'));
    $cache = \Illuminate\Support\Facades\Cache::get('ph.settings');
    \Illuminate\Support\Facades\Cache::put('ph.settings', (array) $cache, 600);
    $r = $get('/telecharger/cv-assistant-administratif-moderne.docx');
    eq([$r->getStatusCode(), str_contains((string) $r->headers->get('Content-Disposition'), 'modele-cv-assistant-administratif-moderne.docx'), str_contains((string) $r->headers->get('X-Robots-Tag'), 'noindex')], [200, true, true], 'téléchargement direct, nom clair, hors moteurs');
    eq([$get('/telecharger/lettre-comptable.docx')->getStatusCode(), $get('/telecharger/cv-inconnu-moderne.docx')->getStatusCode(), $get('/telecharger/cv-comptable-inconnu.docx')->getStatusCode()], [200, 404, 404], 'lettre servie ; métier ou style inconnu : introuvable');

    \Illuminate\Support\Facades\Cache::put('seo.vivantes.v1', ['pays' => ['BJ' => ['total' => 40, 'stages' => 6, 'villes' => ['Cotonou' => 20, 'Parakou' => 1], 'domaines' => ['Santé' => 9, 'Commerce & vente' => 7, 'BTP & industrie' => 3], 'metiers' => ['comptable' => 5, 'vendeur' => 4]]],
        'metiers' => ['comptable' => ['total' => 5, 'offres' => [['titre' => 'Comptable <b>', 'employeur' => 'Essai', 'ville' => 'Cotonou', 'pays' => 'BJ']]]]], 60);
    $h = $get('/exemple-cv/comptable')->getContent();
    ok(str_contains($h, 'Annonces récentes pour ce métier') && str_contains($h, 'Comptable &lt;b&gt;') && str_contains($h, '/telecharger/cv-comptable-classique.docx'), 'page de métier : annonces protégées et fichiers Word');
    ok(str_contains($h, 'Malick Ismael') && str_contains($h, 'datetime="' . \App\Support\Seo\Referencement::maj('exemple-cv/comptable') . '"'), 'page signée et datée');
    $h = $get('/offres-d-emploi/benin')->getContent();
    ok(str_contains($h, 'Qui recrute au Bénin en ce moment') && str_contains($h, 'Cotonou (20)') && ! str_contains($h, 'Parakou (1)') && str_contains($h, '/exemple-cv/comptable'), 'page pays : domaines, villes et métiers comptés');
    ok(str_contains($get('/modele-cv-word')->getContent(), '/telecharger/cv-vierge-elegant.docx'), 'page des modèles Word : fichiers vierges');
    ok(str_contains($get('/a-propos')->getContent(), 'id="fondateur"'), 'à propos : le fondateur est présenté');
    \Illuminate\Support\Facades\Cache::forget('seo.vivantes.v1');

    $P = [\App\Services\Seo\OffresVivantes::class, 'presentable'];
    eq([$P('BJ', 'Comptable senior', 'Essai SARL', 'Cotonou'), $P('BJ', 'Comptable', '', 'Mali'), $P('BJ', 'Responsable commerciale', 'RH-GUINEE', ''), $P('BJ', 'Appel pour pourvoir dix (10', 'ANIP', ''), $P('BJ', "BENIN Emploi's post", '', ''), $P('BJ', 'Assistant projet génie civil à', '', '')],
        [true, false, false, false, false, false], 'seules les annonces entières et du bon pays sont montrées');
    eq([\App\Services\Accueil\Demonstrations::employeur('Du même annonceur'), \App\Services\Accueil\Demonstrations::employeur('ECOMA')], ['', 'ECOMA'], 'fausse mention d’employeur retirée');
    ok(substr_count(\App\Support\Seo\Referencement::robots(), 'Disallow: /telecharger/') === 2 && str_contains($get('/creer-un-portfolio')->getContent(), '/portfolios">Portfolios de nos membres'), 'fichiers Word non parcourus par les robots ; portfolios des membres reliés');
    ok(! str_contains(\App\Support\Seo\Referencement::plan(), '/login<') && ! str_contains(\App\Support\Seo\Referencement::plan(), '/telecharger/'), 'plan du site : ni connexion ni fichiers');
    $cache === null ? \Illuminate\Support\Facades\Cache::forget('ph.settings') : \Illuminate\Support\Facades\Cache::put('ph.settings', $cache, 60);
});
