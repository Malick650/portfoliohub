<?php
// Lot 2 des demandes du 02/01/2027 (D-132) : vraies offres seulement, recherche en phrase, recherche par entreprise, limite expliquée.

use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Noyau\Villes;
use App\Services\Opportunites\Pipeline\Qualite;
use App\Services\Opportunites\Recherche\Phrase;

group('Vraies offres seulement : articles, CV et pages de site écartés (D-132)', function () {
    foreach (['Recrutement Benin : Achats - Profil CV N° 473372 - Bac+2', 'AKtualité ReKrute.com', 'Ressources partenaires', "Détails de l'annonce", "Remote Jobs Opportunities' Post",
        "Annette Hübschle, PhD's Post", 'RFQ: Development of an Integrated System', "AMI pour l'étude de faisabilité", 'REPUBLIQUE DU BENIN', 'Knutsford', 'P177461-8adac3a1-3f1d-4a0e-8b5b',
        'Comment un réceptionniste béninois peut-il travailler en', 'Bonsoir ici les collègues de la France', 'Logiciel de recrutement Bénin : PME et ONG'] as $t) {
        ok(Qualite::refus($t, 'recrutement au Bénin', 'sites_web', 'https://exemple.bj/page') !== '', 'écarté : ' . $t);
    }
    foreach (['Chauffeur', 'Barman', 'Secrétaire Graphiste', 'Full Stack Senior Developer', 'Comptable (H/F) - Cotonou', 'Femme de ménage logée', "Recrutement d'un(e) Spécialiste en analyse d'appels d'offres",
        'Cyber Defense Africa recrute un analyste en cybersécurité', 'Chargé(e) du Projet RISE', 'محاسب'] as $t) {
        eq(Qualite::refus($t, 'Nous recrutons', 'sites_web', 'https://exemple.bj/offre-1'), '', 'gardé : ' . $t);
    }
    ok(Qualite::refus('Responsable', 'Belle journée avec notre équipe', 'facebook', 'https://facebook.com/x') !== '', 'réseau : une publication qui ne recrute pas est écartée');
    ok(! JobSearchEngine::listingTitle("Offre d'emploi : Secrétaire de chantier bilingue (H/F)") && ! JobSearchEngine::listingTitle('OFFRE DE STAGE – DÉVELOPPEUR JUNIOR')
        && ! JobSearchEngine::listingTitle('Maçons, ferrailleurs, coffreurs, plombiers') && JobSearchEngine::listingTitle("Offres d'emploi Comptable"), 'une annonce « Offre d\'emploi : … » n\'est plus cachée');
});

group('Titres et employeurs nettoyés (D-132)', function () {
    eq(Qualite::titre('Driver (Administrative) 617 views'), 'Driver (Administrative)', 'compteur de vues retiré');
    eq(Qualite::titre("Détails de l'annonce", "Recrutement  Recrutement d'un(e) secrétaire graphiste  Publier par : Synergie plus"), "Recrutement d'un(e) secrétaire graphiste", 'intitulé relu dans le texte');
    eq([Qualite::employeur('Du même annonceur'), Qualite::employeur('Incognito'), Qualite::employeur('SUNU Assurances')], ['', '', 'SUNU Assurances'], 'faux employeurs retirés');
});

group('Recherche écrite comme on parle (D-132)', function () {
    $l = fn (string $q, string $pays = 'BJ') => array_intersect_key(Phrase::lire($q, '', $pays, 'tout'), ['q' => 1, 'lieu' => 1, 'pays' => 1, 'cat' => 1]);
    eq($l('je cherche des offres dans la comptabilité aux environs de Cotonou, Calavi'), ['q' => 'comptabilité', 'lieu' => 'Cotonou, Abomey-Calavi', 'pays' => 'BJ', 'cat' => 'tout'], 'métier et deux villes compris');
    eq($l('domaine de la caisse ou la gestion')['q'], 'caisse, gestion', 'deux métiers');
    eq($l('comptable au Togo'), ['q' => 'comptable', 'lieu' => '', 'pays' => 'TG', 'cat' => 'tout'], 'pays dit dans la phrase');
    eq($l('technicien en électricité à Lomé'), ['q' => 'technicien en électricité', 'lieu' => 'Lomé', 'pays' => 'TG', 'cat' => 'tout'], 'ville d\'un autre pays');
    eq($l('stage en marketing digital à Parakou'), ['q' => 'marketing digital', 'lieu' => 'Parakou', 'pays' => 'BJ', 'cat' => 'stage'], 'type d\'offre compris');
    foreach (['comptable', 'Community manager', 'chef de projet', 'agent de sécurité', 'développeur web et mobile', 'SUNU', 'emploi'] as $q) {
        eq($l($q)['q'], $q, 'laissé tel quel : ' . $q);
    }
    eq(array_column(Villes::toutes('porto novo puis parakou'), 0), ['Porto-Novo', 'Parakou'], 'villes dans l\'ordre du texte');
});

group('Recherche par entreprise (D-132)', function () {
    $p = Phrase::lire('chauffeur chez SUNU à Cotonou', '', 'BJ', 'tout');
    eq([$p['q'], $p['entreprise'], $p['lieu']], ['chauffeur SUNU', 'SUNU', 'Cotonou'], 'entreprise reconnue');
    ok(Phrase::estEntreprise('sunu') && ! Phrase::estEntreprise('comptable'), 'le nom donné sert aux recherches des autres ; un métier n\'est pas une entreprise');
});

group('Offres : limite expliquée, pays à écrire, premiers résultats sans attendre (D-132)', function () use ($root) {
    $v = (string) file_get_contents($root . '/app/Legacy/user_offres_emploi.php');
    ok(str_contains($v, 'if (explicit && limite) { quota(d.quota, true); }') && str_contains($v, '(demandee || !S.offers.length && !VENUE) && window.phQuota'), 'la fenêtre de limite s\'ouvre aussi quand des offres enregistrées sont affichées');
    ok(str_contains($v, 'écrivez ou choisissez') && str_contains($v, 'Écrivez le nom de votre pays'), 'le champ Pays dit qu\'on peut écrire');
    ok(str_contains($v, 'id="jsCompris"') && str_contains($v, 'comprendre(d.compris)'), 'la recherche comprise est montrée');
    ok(str_contains((string) file_get_contents($root . '/app/Services/Opportunites/Noyau/Comprehension.php'), '! $attend &&') && str_contains((string) file_get_contents($root . '/app/Jobs/Opportunites/TacheLectures.php'), 'apprendreSynonymes'), 'l\'IA n\'est plus attendue avant les premières offres');
});

group('Fenêtre « Créez votre CV », message d\'abonnement et rang sans métier (D-132)', function () use ($root) {
    $v = (string) file_get_contents($root . '/resources/views/user/partials/popup-cv.php');
    ok(str_contains($v, "['classique', 'moderne'") && str_contains($v, 'defiler();') && is_file($root . '/public/img/galerie/cv-classique.webp') && ! str_contains($v, 'ojcv-job'), 'les vrais modèles de CV se succèdent, le Classique d\'abord');
    ok(str_contains((string) file_get_contents($root . '/public/js/ph-bandeau-fixe.js'), "toggle('ph-devant', croise)"), 'le message passe devant la barre de recherche en montant');
    $m = fn (string $k, string $t) => \App\Services\Opportunites\Apprentissage\ProfilRecherche::metierDe(['metiers' => [$k => ['l' => $k, 'p' => 1.0]]], $t)['l'] ?? null;
    eq([$m('manager', 'Community Manager - Cotonou'), $m('manager', 'Manager H/F'), $m('comptable', 'Comptable junior')], [null, 'manager', 'comptable'], '« Manager » seul ne correspond plus à « Community Manager »');
});
