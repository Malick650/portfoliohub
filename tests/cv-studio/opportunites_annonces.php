<?php
/**
 * Lecture automatique d'une annonce collée, offres saisies par l'administrateur, emplois rangés parmi les bourses,
 * ville d'un extrait qui mélange plusieurs publications (D-089). Chargé par run.php après opportunites_relation.php.
 */

use App\Services\Opportunites\Pipeline\LectureReseaux;
use App\Services\Opportunites\Relation\AnalyseAnnonce;
use App\Services\Opportunites\Services\Bourse\Bourse;
use App\Services\Opportunites\Services\Registre;
use Illuminate\Support\Facades\DB;

group('Détecteur — annonce collée et offres de l\'administrateur (D-089)', function () {
    $a = AnalyseAnnonce::lire("AVIS DE RECRUTEMENT\nLa société SOTRAB SARL recrute un(e) Comptable confirmé(e) basé(e) à Cotonou.\nProfil : BAC+3 en comptabilité, 3 ans d'expérience minimum, maîtrise de Sage et Excel\nContrat : CDD\nSalaire : 200 000 à 250 000 FCFA par mois\nEnvoyez CV à rh@sotrab.example avant le 15 janvier 2099");
    $c = $a['champs'];
    ok(str_starts_with($c['poste'], 'Comptable') && $c['employeur'] === 'SOTRAB SARL' && $c['pays'] === 'BJ' && $c['ville'] === 'Cotonou', 'annonce en français : poste, entreprise, pays et ville lus');
    ok($c['type_contrat'] === 'CDD' && (int) $c['experience_min'] === 3 && str_contains($c['competences'], 'Sage') && $c['contact_email'] === 'rh@sotrab.example' && $c['date_limite'] === '2099-01-15',
        'contrat, expérience, compétences, contact et date limite lus');
    ok($a['alerte'] === '' || $a['alerte'] === null, 'annonce normale : aucune alerte');
    $e = AnalyseAnnonce::lire("We are hiring! Job Title: Registered Nurse\nCompany: Mercy Hospital\nLocation: Lagos, Nigeria\n5 years experience required. Apply: https://mercy.example/jobs/12")['champs'];
    ok($e['poste'] === 'Registered Nurse' && $e['pays'] === 'NG' && $e['lien'] === 'https://mercy.example/jobs/12', 'annonce en anglais : poste, pays et lien lus');
    $p = AnalyseAnnonce::lire("Vaga: Motorista de caminhão\nEmpresa: TransBrasil\nLocal: São Paulo\nEnviar currículo para rh@transbrasil.example")['champs'];
    ok($p['pays'] === 'BR' && $p['employeur'] === 'TransBrasil', 'annonce en portugais : pays et entreprise lus');
    ok(! empty(AnalyseAnnonce::lire("URGENT!!! Gagnez 500 000 FCFA par mois depuis votre téléphone. Frais d'inscription 5 000 FCFA à envoyer par Mobile Money.")['alerte']), 'annonce qui demande de l\'argent : alerte');
    ok(AnalyseAnnonce::lire("Offre d'emploi : Vendeur\nContact : 97000000", ['ville' => 'Parakou'])['champs']['ville'] === 'Parakou', 'ce qui est saisi à la main n\'est jamais remplacé');
    $vide = AnalyseAnnonce::lire('Bonjour à tous');
    ok($vide['champs']['employeur'] === '' && $vide['champs']['salaire'] === '' && $vide['manques'] !== [], 'rien n\'est inventé : ce qui manque est signalé');

    // envoi répété (double clic sans JavaScript) : la même réponse, donc le même lien privé, et un seul dépôt
    $saisie = ['poste' => 'Soudeur', 'employeur' => 'Atelier Double Clic', 'pays' => 'TG', 'ville' => 'Lomé', 'service' => 'emploi', 'contact_email' => 'rh@atelier.example', 'consentement' => '1',
        'description' => "Nous recherchons un soudeur confirmé pour notre atelier. Missions : assemblage, soudure à l'arc, contrôle des pièces. Trois ans d'expérience."];
    $envoi = fn () => app(\App\Http\Controllers\DepotOffreController::class)->deposer(\Illuminate\Http\Request::create('/publier-une-offre', 'POST', $saisie, [], [], ['REMOTE_ADDR' => '203.0.113.77']))->getContent();
    \Illuminate\Support\Facades\RateLimiter::clear('depot-offre:' . sha1('203.0.113.77'));   // compteur du jour gardé d'un lancement à l'autre sur le poste
    preg_match('#/recruteur/(\w{32})#', $envoi(), $l1);
    preg_match('#/recruteur/(\w{32})#', $envoi(), $l2);
    ok(($l1[1] ?? 'a') === ($l2[1] ?? 'b') && DB::table('depots_offres')->where('contact_nom', 'Atelier Double Clic')->count() === 1, 'envoi répété : même lien privé, un seul dépôt');

    // offre de l'administrateur : rangée comme celles du moteur
    $id = (int) DB::table('job_offers')->insertGetId(['titre' => 'Comptable', 'employeur' => 'Maison Alpha', 'lieu' => 'Porto-Novo', 'description' => 'Tenue de la comptabilité.', 'statut' => 'actif',
        'empreinte' => sha1('d089'), 'created_at' => now(), 'updated_at' => now()]);
    AnalyseAnnonce::ranger($id, ['pays' => 'BJ', 'service' => 'emploi', 'contact_email' => 'rh@alpha.example', 'contact_tel' => ''], false);
    $o = DB::table('job_offers')->find($id);
    ok($o->pays === 'BJ' && $o->service === 'emploi' && $o->ville === 'Porto-Novo' && (int) $o->note >= 70 && $o->contact_email === 'rh@alpha.example', 'offre de l\'administrateur : pays, ville, type, note et contact rangés');
    ok(in_array($id, array_column(App\Services\Jobs\JobSearchEngine::search('Comptable', '', 'BJ', 1, null, 'emploi')['offers'], 'id'), true), 'elle sort dans la recherche du métier, dans son pays');
    ok(! in_array($id, array_column(App\Services\Jobs\JobSearchEngine::search('Comptable', '', 'SN', 1, null, 'emploi')['offers'], 'id'), true), 'et pas dans un autre pays');

    // recrutement ≠ bourse
    ok(Bourse::estUnEmploi("Appel à candidatures pour le recrutement d'un Conducteur de Véhicule Administratif") && Bourse::estUnEmploi('Avis d’appel à candidatures pour le poste de Secrétaire Général(e)')
        && ! Bourse::estUnEmploi('Appel à candidatures : bourses de master 2027') && ! Bourse::estUnEmploi('Recrutement de boursiers pour études en Chine') && ! Bourse::estUnEmploi('PhD position in physics'),
        'un recrutement n\'est pas une bourse, une bourse reste une bourse');
    eq(Registre::classer("Appel à candidatures pour le recrutement d'un chauffeur", 'CDD, envoyer CV', 'bourse'), 'emploi', 'classé emploi même trouvé en cherchant une bourse');

    // extrait Google qui mélange plusieurs publications d'un groupe
    $extrait = 'Bahçeli 7 caddede çalıştırılmak üzere cafeye kadın garson aranıyor ... İSTANBUL ANADOLU YAKASI – ÇAM SAM PARK AVM ... garson aranıyor İSTANBUL';
    ok(! str_contains(LectureReseaux::passage('Bahçeli 7 caddede çalıştırılmak üzere cafeye kadın garson', $extrait), 'İSTANBUL'), 'la ville d\'une publication voisine n\'est pas donnée à l\'offre');
    ok(str_contains(LectureReseaux::passage('Recherche chauffeur poids lourd', 'Recherche chauffeur poids lourd à Lomé, CDI'), 'Lomé'), 'une publication seule garde sa ville');
    DB::table('job_offers')->where('id', $id)->delete();

    // métiers proches et CV (D-089)
    $v = fn (string $q) => App\Services\Jobs\JobSearchEngine::variants($q, 'BJ');
    ok(! in_array('manager', $v('Community manager'), true) && ! in_array('gerant', $v('Community manager'), true) && in_array('social media manager', $v('Community manager'), true), '« community manager » ne ramène pas les gérants');
    ok(in_array('gerant', $v('Manager'), true), '« manager » cherché seul garde sa famille');
    ok(! in_array('plombier', $v('Soudeur'), true) && ! in_array('pharmacien', $v('Infirmière'), true) && in_array('serveuse', $v('Serveur'), true), 'soudeur ≠ plombier, infirmière ≠ pharmacien, serveur = serveuse');
    $m = fn (string $x) => App\Services\Jobs\JobSearchEngine::metierDuTitre($x);
    ok($m('Étudiante en marketing digital') === 'marketing digital' && $m('Jeune diplômé') === '' && $m('Mon CV') === '' && $m('Comptable senior') === 'Comptable senior', 'titre de CV : le métier est gardé, le statut ne l\'est pas');
});
