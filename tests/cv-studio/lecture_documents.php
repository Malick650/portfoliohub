<?php

declare(strict_types=1);

/** Lecture des documents envoyés (D-091) : PDF, Word, texte, photo, scan, fichiers abîmés ; lecture directe ; un compteur par action. */

use App\Support\Cv\CvTexteBrut;
use App\Support\Documents\LecteurPdf;
use App\Support\Documents\TexteDocument;

group('Lecture des documents : chaque format', function () use ($root) {
    $dir = sys_get_temp_dir() . '/ph-doc-' . getmypid();
    @mkdir($dir);
    $f = function (string $nom, string $c) use ($dir): string {
        file_put_contents("$dir/$nom", $c);

        return "$dir/$nom";
    };
    $pdf = function (array $objets, string $fin = ''): string {
        $p = "%PDF-1.4\n";
        foreach ($objets as $i => $o) {
            $p .= ($i + 1) . " 0 obj\n$o\nendobj\n";
        }

        return $p . "trailer<</Root 1 0 R$fin>>";
    };
    $flux = fn (string $d, string $s) => '<<' . $d . '/Length ' . strlen($s) . ">>stream\n$s\nendstream";
    $base = ['<</Type/Catalog/Pages 2 0 R>>', '<</Type/Pages/Kids[3 0 R]/Count 1>>', '<</Type/Page/Parent 2 0 R/Contents 4 0 R/Resources<</Font<</F1 5 0 R>>/XObject<</I 5 0 R>>>>>>'];

    // police simple, accents en octal, deux lignes, texte en morceaux (TJ), flux compressé
    $c = "BT /F1 12 Tf 50 700 Td (Exp\\351rience professionnelle) Tj 0 -20 Td [(Comp)-20(table)-400(confirm\\351e)] TJ 0 -20 Td (Cotonou \\(B\\351nin\\) depuis 2021) Tj ET";
    $x = $f('simple.pdf', $pdf([...$base, $flux('/Filter/FlateDecode', gzcompress($c)), '<</Type/Font/Subtype/Type1/BaseFont/Helvetica/Encoding/WinAnsiEncoding>>']));
    eq(LecteurPdf::texte($x), "Expérience professionnelle\nComptable confirmée\nCotonou (Bénin) depuis 2021", 'PDF simple : accents, lignes et espaces');

    // police intégrée avec table ToUnicode (Word, Canva, Google Docs, Chrome) : la cause des « PDF sans texte »
    $cmap = "beginbfchar <0001> <0041> <0002> <00E9> endbfchar beginbfrange <0003> <0005> <0062> endbfrange";
    $x = $f('unicode.pdf', $pdf([...$base, $flux('', 'BT /F1 12 Tf 50 700 Td <00010002000300040005> Tj ET'),
        '<</Type/Font/Subtype/Type0/Encoding/Identity-H/DescendantFonts[<</DW 600>>]/ToUnicode 6 0 R>>', $flux('', $cmap)]));
    eq(LecteurPdf::texte($x), 'Aébcd', 'PDF à police intégrée : texte retrouvé par sa table');

    // scan : une image par page, aucun texte
    $im = imagecreatetruecolor(700, 900);
    imagefill($im, 0, 0, 0xFFFFFF);
    ob_start();
    imagejpeg($im);
    $jpg = (string) ob_get_clean();
    $x = $f('scan.pdf', $pdf([...$base, $flux('', 'q 595 0 0 842 0 0 cm /I Do Q'), $flux('/Type/XObject/Subtype/Image/Width 700/Height 900/ColorSpace/DeviceRGB/BitsPerComponent 8/Filter/DCTDecode', $jpg)]));
    ok(LecteurPdf::texte($x) === '' && count(TexteDocument::images($x, 'pdf')) === 1 && str_starts_with(TexteDocument::images($x, 'pdf')[0], 'data:image/jpeg;base64,'), 'PDF scanné : page rendue en image');

    foreach (['vide.pdf' => '', 'coupe.pdf' => substr($pdf([...$base, $flux('', $c)]), 0, 300), 'faux.pdf' => 'bonjour', 'protege.pdf' => $pdf($base, '/Encrypt 9 0 R')] as $n => $o) {
        $x = $f($n, $o);
        ok(LecteurPdf::texte($x) === '' && LecteurPdf::images($x) === [], "PDF $n : aucun plantage, aucun texte faux");
    }
    ok(LecteurPdf::protege("$dir/protege.pdf") && ! LecteurPdf::protege("$dir/scan.pdf"), 'PDF protégé reconnu, pour le dire à la personne');

    // Word : en-tête, zone de texte écrite deux fois dans le fichier, puces
    $w = fn (string $t) => "<w:p><w:r><w:t>$t</w:t></w:r></w:p>";
    $z = new ZipArchive;
    $z->open("$dir/cv.docx", ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $z->addFromString('word/document.xml', '<w:document><w:body>' . $w('Profil &amp; parcours') . '<mc:Choice>' . $w('Excel') . '</mc:Choice><mc:Fallback>' . $w('Excel') . '</mc:Fallback></w:body></w:document>');
    $z->addFromString('word/header1.xml', '<w:hdr>' . $w('Awa KOUDJO') . '</w:hdr>');
    $z->close();
    eq(TexteDocument::lire("$dir/cv.docx", 'docx'), "Awa KOUDJO\nProfil & parcours\nExcel", 'Word : en-tête lu, zone de texte sans doublon');
    ok(TexteDocument::lire($f('abime.docx', 'PK'), 'docx') === '' && TexteDocument::lire($f('x.doc', 'x'), 'doc') === null, 'Word abîmé ou ancien format : pas de plantage');

    eq(TexteDocument::lire($f('w.txt', mb_convert_encoding('Été à Cotonou', 'Windows-1252', 'UTF-8')), 'txt'), 'Été à Cotonou', 'texte de Windows : accents gardés');
    eq(TexteDocument::lire($f('u.txt', "\xFF\xFE" . mb_convert_encoding('Été', 'UTF-16LE', 'UTF-8')), 'txt'), 'Été', 'texte UTF-16 : accents gardés');

    $g = imagecreatetruecolor(3000, 1500);
    ob_start();
    imagejpeg($g);
    $u = TexteDocument::images($f('p.jpg', (string) ob_get_clean()), 'jpg')[0] ?? '';
    $t = getimagesizefromstring((string) base64_decode(substr($u, 23)));
    ok($t && max($t[0], $t[1]) === 1700 && TexteDocument::images($f('f.jpg', 'non'), 'jpg') === [], 'photo allégée à 1700 points ; fausse image refusée');
    array_map('unlink', glob("$dir/*") ?: []);
    rmdir($dir);
});

group('Lecture des documents : sans IA quand le texte suffit', function () use ($root) {
    $cv = "Mariam TRAORÉ\nAssistante de direction\nBamako, Mali\nmariam@example.test\nEXPÉRIENCES PROFESSIONNELLES\nJanv. 2021 – Déc.\n2024\nAssistante de direction – Banque du Sahel, Bamako\n• Gestion de l'agenda\n"
        . "Magasinier cariste 2015 - 2019\nLogistique du Port, Abidjan\nFORMATION\nLicence en secrétariat, Institut de Bamako, 2017\nCOMPÉTENCES\nWord, Excel, Rédaction\nLANGUES\nFrançais (courant)";
    $l = CvTexteBrut::lire($cv);
    ok($l['experiences'][0]['date_debut'] === '01/2021' && $l['experiences'][0]['date_fin'] === '12/2024', 'période coupée sur deux lignes');
    ok(($l['experiences'][1]['poste'] ?? '') === 'Magasinier cariste', 'un mot avant une année n\'est pas pris pour un mois');
    ok(CvTexteBrut::complet($cv), 'CV bien rangé : lu sans appeler l\'IA');
    ok(! CvTexteBrut::complet("Je m'appelle Paul Mensah, chauffeur à Lomé depuis 2012. " . str_repeat('Je conduis des camions sur les routes du Niger. ', 8)), 'texte libre : confié à l\'IA');
    ok(str_contains(CvTexteBrut::lire(str_replace('• Gestion', '« Gestion', $cv))['experiences'][0]['description'], "Gestion de l'agenda"), 'puce mal lue sur une photo');
});

group('Limites d\'envoi : un compteur par action', function () use ($root) {
    ok(str_contains((string) file_get_contents($root . '/bootstrap/app.php'), "'throttle' => \\App\\Http\\Middleware\\LimiteParAction::class"), 'limite par action branchée');
    $m = app(\App\Http\Middleware\LimiteParAction::class);
    $aller = function (string $uri, int $max) use ($m): int {
        $r = \Illuminate\Http\Request::create('/' . $uri, 'POST', [], [], [], ['REMOTE_ADDR' => '203.0.113.9']);
        $r->setRouteResolver(fn () => new \Illuminate\Routing\Route('POST', $uri, []));
        try {
            return $m->handle($r, fn () => response('ok'), $max, 1)->getStatusCode();
        } catch (\Illuminate\Http\Exceptions\ThrottleRequestsException) {
            return 429;
        }
    };
    for ($i = 0; $i < 20; $i++) {
        $aller('essai/enregistrer', 120);
    }
    eq($aller('essai/import', 2), 200, '20 enregistrements automatiques ne consomment pas la limite de l\'import');
    $aller('essai/import', 2);
    eq($aller('essai/import', 2), 429, 'la limite de l\'import reste appliquée');
});

group('Lecture des documents : poste d\'une annonce', function () {
    $l = \App\Services\Opportunites\Relation\AnalyseAnnonce::lire("LOGISTIQUE ATLANTIQUE SARL recrute\nUn magasinier cariste - Abidjan\n\nMissions : inventaire\nEnvoyez votre CV à rh@atlantique.example")['champs'];
    eq($l['poste'], 'Magasinier cariste', 'entreprise sur la première ligne : le poste est sur la suivante');
    eq($l['employeur'], 'LOGISTIQUE ATLANTIQUE SARL', 'employeur reconnu');
});

group('Modèles d\'IA : relève', function () {
    $avant = config('portfoliohub.openrouter.mode');
    config(['portfoliohub.openrouter.mode' => 'optimized']);
    \Illuminate\Support\Facades\Cache::put('ph_openrouter_models', ['a/seul' => ['in' => 1e-7, 'out' => 1e-7, 'image' => true], 'google/gemini-2.5-flash-lite' => ['in' => 1e-7, 'out' => 4e-7, 'image' => true],
        'openai/gpt-4o-mini' => ['in' => 1.5e-7, 'out' => 6e-7, 'image' => true]], 60);
    eq(\App\Services\Ai\AiModels::forService('cv_adapt')[0], 'google/gemini-2.5-flash-lite', 'adaptation : le moins cher qui convient');
    \App\Services\Ai\AiModels::signaler('google/gemini-2.5-flash-lite');
    eq(\App\Services\Ai\AiModels::forService('cv_adapt')[0], 'openai/gpt-4o-mini', 'modèle en panne : le suivant passe devant');
    \Illuminate\Support\Facades\Cache::put('ph_openrouter_models', ['openai/gpt-4o-mini' => ['in' => 1.5e-7, 'out' => 6e-7, 'image' => true]], 60);
    eq(\App\Services\Ai\AiModels::forService('jobs')[0], 'openai/gpt-4o-mini', 'candidats disparus : modèle d\'un autre service');
    \Illuminate\Support\Facades\Cache::forget('ph_openrouter_models');
    \Illuminate\Support\Facades\Cache::forget('ia:echec:' . sha1('google/gemini-2.5-flash-lite'));
    config(['portfoliohub.openrouter.mode' => $avant]);
});

group('Import : titres voisins, colonnes et ordre des PDF', function () {
    $m = new ReflectionMethod(\App\Support\Cv\CvTexteBrut::class, 'rubriques');
    $rang = function (string $titre) use ($m): string {
        [$t, $r] = $m->invoke(null, [$titre, 'valeur zq']);
        foreach ($r as $k => $v) {
            if (in_array('valeur zq', $v, true)) {
                return $k;
            }
        }

        return in_array($titre, $t, true) ? '' : 'ignorer';
    };
    foreach (['experiences' => ['Mes stages', 'EXPÉRIENCES PRO', 'Expérriences professionnelle', 'Career history'], 'formations' => ['Mon parcours scolaire', 'Études et diplômes', 'Qualifications'],
        'competences' => ['Mes principales qualités', 'Points forts', 'Compétances', 'Savoir-être'], 'logiciels' => ['Outils maîtrisés'], 'langues' => ['Langues étrangères'], 'profil' => ['Qui suis-je ?'],
        'centres_interet' => ['Passions'], 'references_pro' => ['Recommandations'], '' => ['Formation des utilisateurs', 'Gestion de projets', 'Responsable formation', 'Expérience client', 'Développement personnel']] as $k => $l) {
        foreach ($l as $x) {
            eq($rang($x), $k, 'titre « ' . $x . ' » : ' . ($k ?: 'contenu, pas une rubrique'));
        }
    }
    $cv = \App\Support\Cv\CvTexteBrut::lire("Nom : KONE\nPrénoms : Issa Paul\nSexe : M\nPoste recherché : Agent de sécurité\nPortable : 70 00 00 11\nCourriel : issa.kone@example.test\nMes stages\nGARDE PLUS SARL\t2020 – 2021\nAgent de sécurité\nRondes de nuit\nHÔTEL DU LAC\t2018 – 2019\nVeilleur\nAccueil");
    eq([$cv['nom'], $cv['prenom'], $cv['genre'], $cv['titre'], $cv['telephone']], ['KONE', 'Issa Paul', 'homme', 'Agent de sécurité', '70 00 00 11'], 'libellés voisins des champs reconnus');
    eq([$cv['experiences'][0]['poste'], $cv['experiences'][0]['entreprise'], $cv['experiences'][0]['description']], ['Agent de sécurité', 'GARDE PLUS SARL', 'Rondes de nuit'], 'entreprise écrite avant le poste : remise à sa place');
    eq(count($cv['experiences']), 2, 'liste sans puce : un bloc par date');
    $cv = \App\Support\Cv\CvTexteBrut::lire("Assistante de direction\nTraoré Mariam\nmariam@example.test\t+223 70 00 00 01\tBamako, Mali\nLangues\nFrançais\tC1-C2\nBambara\tNatif");
    eq([$cv['prenom'], $cv['nom'], $cv['titre'], $cv['localisation'], count($cv['langues'])], ['Mariam', 'Traoré', 'Assistante de direction', 'Bamako, Mali', 2], 'poste avant le nom, nom de famille en premier, ville et langues sur la ligne');
    $c = new ReflectionClass(\App\Support\Documents\LecteurPdf::class);
    $l = fn (float $x, float $y, string $t, float $h = 10) => ['x0' => $x, 'x' => $x + 5 * mb_strlen($t), 'y' => $y, 'h' => $h, 't' => $t];
    $page = [$l(40, 700, 'CONTACT'), $l(40, 600, 'LANGUES'), $l(300, 700, 'PROFIL'), $l(300, 600, 'FORMATION'), $l(40, 680, 'a@b.test'), $l(40, 660, '0102030405'), $l(40, 580, 'Français'), $l(300, 680, 'Sérieuse'), $l(300, 580, 'BTS'), $l(300, 560, 'Dakar')];
    eq(implode('|', array_column($c->getMethod('ordonner')->invoke(null, $page), 't')), 'CONTACT|a@b.test|0102030405|LANGUES|Français|PROFIL|Sérieuse|FORMATION|BTS|Dakar', 'titres peints avant le contenu : chaque colonne relue de haut en bas');
    $e = ['h' => 10.0, 't' => '', 's' => [[0, 'M'], [2, 'O'], [2, 'N'], [5.2, 'C'], [2, 'V'], [2, '.']]];
    eq($c->getMethod('espacees')->invoke(null, $e), 'MON CV.', 'lettres espacées : les mots sont reformés');
    ok(str_contains(\App\Support\Cv\CvLabels::periodDate('aujourd’hui', 'fr', null), 'Présent'), 'poste actuel affiché « Présent »');
    $page = fn (string $mot) => '<html><head></head><body><h1>' . $mot . '</h1></body></html>';
    eq(pfMotsLongs($page('Couturière')), $page('Couturière'), 'portfolio ordinaire : aucune ligne ajoutée');
    ok(str_contains(pfMotsLongs($page(str_repeat('anticonstitution', 3))), 'overflow-wrap:anywhere'), 'mot très long : coupé au lieu de dépasser de l’écran');
});
