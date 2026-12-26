<?php

/** Recherche dans n'importe quel pays : langue, métiers traduits, pays refusés par le service, villes, dates, télétravail, file sans tâche planifiée (D-086). */

use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Chercheurs\ChercheurGoogle;
use App\Services\Opportunites\Chercheurs\Formules;
use App\Services\Opportunites\Chercheurs\GoogleJobsChercheur;
use App\Services\Opportunites\Chercheurs\SitesWeb\OffresMonde;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Pays;
use App\Services\Opportunites\Noyau\ResultatBrut;
use App\Services\Opportunites\Noyau\Texte;
use App\Services\Opportunites\Noyau\Villes;
use App\Services\Opportunites\Orchestration\Chasse;
use App\Services\Opportunites\Pipeline\Extracteur;
use App\Services\Opportunites\Pipeline\Pipeline;
use App\Services\Opportunites\Services\Registre as Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

group('Détecteur — n\'importe quel pays, n\'importe quelle ville (D-086)', function () {
    foreach ([1, 2] as $_) {
        (require database_path('migrations/2026_12_26_000006_offres_ouvertes_a_plusieurs_pays.php'))->up();
    }
    // langue et métier du pays
    foreach (['NG' => ['en', 'accountant'], 'DE' => ['de', 'Buchhalter'], 'BR' => ['pt', 'contabilista'], 'MX' => ['es', 'contable'], 'BJ' => ['fr', 'Comptable'], 'JP' => ['en', 'accountant']] as $p => [$l, $m]) {
        $c = new Contexte($p, 'emploi', 'Comptable');
        eq([$c->langue, $c->metierLocal], [$l, $m], "$p : recherche en « $l », métier « $m »");
    }
    eq((new Contexte('BJ', 'emploi', 'accountant'))->metierLocal, 'Comptable', 'métier tapé en anglais pour le Bénin : cherché en français');
    eq((new Contexte('SN', 'emploi', 'Marketing'))->metierLocal, 'Marketing', '« Marketing » au Sénégal reste tel que tapé');
    $q = Formules::remplir('site:facebook.com/groups ("offre de stage" OR "stagiaire" OR "stage professionnel") "{pays_nom}" {metier}', $de = new Contexte('DE', 'stage', 'Comptable'), Services::get('stage'));
    ok(str_contains((string) $q, 'praktikum') && str_contains((string) $q, 'Deutschland') && ! str_contains((string) $q, 'stagiaire'), 'formule française écrite en allemand pour l\'Allemagne : ' . $q);
    // tous les pays donnent une requête Google Jobs que le service accepte
    $gj = new GoogleJobsChercheur();
    $f = (object) ['modele' => '{metier_or}', 'id' => 1, 'exploration' => 0];
    eq($gj->requete($f, new Contexte('KE', 'emploi', 'Enseignant'), Services::get('emploi'))->params['gl'], 'us', 'Kenya : pays refusé par le service, cherché autrement');
    eq($gj->requete($f, new Contexte('GN', 'emploi', 'Enseignant'), Services::get('emploi'))->params['gl'], 'fr', 'Guinée : idem, en français');
    eq($gj->requete($f, new Contexte('TG', 'emploi', 'Enseignant'), Services::get('emploi'))->params['gl'], 'tg', 'Togo : accepté, inchangé');
    ok(! isset($gj->requete($f, new Contexte('CU', 'emploi', 'Enseignant'), Services::get('emploi'))->params['location']), 'Cuba : jamais confondu avec la ville américaine');
    $vides = array_filter(array_keys(JobSearchEngine::world()), fn ($p) => $gj->requete($f, new Contexte((string) $p, 'emploi', 'Comptable'), Services::get('emploi')) === null || Pays::nomLocal((string) $p, Pays::langue((string) $p)) === (string) $p);
    eq(array_values($vides), [], count(JobSearchEngine::world()) . ' pays : chacun a une requête, une langue et un nom');
    // villes
    eq((new Contexte('ES', 'emploi', 'x', ville: 'Barcelone'))->villeDuPalier(), 'Barcelona', 'ville écrite comme dans le pays');
    ok(in_array('Barcelona', Villes::ecritures('barcelone'), true), 'la recherche accepte les deux écritures');
    // dates
    $auj = date('Y-m-d');
    foreach (['vor 5 Tagen' => 5, 'hace 2 días' => 2, 'há 1 dia' => 1, 'il y a 26 jours' => 26, '4 giorni fa' => 4, '1 month ago' => 30, 'il y a 19 heures' => 0] as $s => $j) {
        eq(Extracteur::dateRelative($s), date('Y-m-d', strtotime("-$j days")), "date « $s »");
    }
    $j = $gj->interpreter(['jobs_results' => [['title' => 'Comptable', 'extensions' => ['il y a 26 jours', 'À plein temps'], 'detected_extensions' => []]]], $gj->requete($f, new Contexte('TG', 'emploi', 'x'), Services::get('emploi')));
    eq($j[0]->structure['date'], 'il y a 26 jours', 'Google Jobs : date lue même hors de l\'anglais');
    // offres reconnues ou écartées
    ok(ChercheurGoogle::lienDOffre('https://ci.linkedin.com/jobs/view/secretaire-at-acme-123') && ChercheurGoogle::lienDOffre('https://www.emploi.ci/offre-emploi-cote-ivoire/secretaire-abidjan-1234567'), 'une page LinkedIn Jobs ou d\'offre numérotée est une offre, sans mot « recrute »');
    ok(! ChercheurGoogle::lienDOffre('https://www.emploi.ga/recrutement-gabon-cv/450399') && ! ChercheurGoogle::lienDOffre('https://www.dreamjob.ma/emploi/'), 'un CV ou une page de liste ne l\'est pas');
    ok(JobSearchEngine::notAnOffer('Am an ECD teacher i can handle up to grade 6 any job') && ! JobSearchEngine::notAnOffer('Teacher needed at Bonanza school'), 'une personne qui cherche un emploi n\'est pas une offre');
    eq(Texte::normaliser('𝙧𝙚𝙘𝙧𝙪𝙩𝙚 à 𝙩𝙧𝙖𝙫𝙚𝙧𝙨'), 'recrute a travers', 'lettres décoratives lues normalement');
    [$t, $e, $l] = JobSearchEngine::socialFields(['title' => 'Buchhalter (m/w/d) bei b\'mine hotels — Berlin | LinkedIn Jobs', 'link' => 'https://de.linkedin.com/jobs/view/1'], 'LinkedIn');
    ok(str_starts_with($t, 'Buchhalter'), 'LinkedIn : titre lu hors du français (' . $t . ' / ' . $e . ' / ' . $l . ')');
    $long = str_repeat('Poste de comptable en entreprise, expérience demandée. ', 4);
    eq(Pipeline::traiter(new ResultatBrut('sites_web', 'sites_web', 'Vacature Infirmier(e) in Ransart', $long, 'https://www.jobs.be/vacature/infirmier-1234567', ['lien_offre' => true]), new Contexte('HT', 'emploi', 'Infirmier'))['motif'], 'autre_pays', 'site belge sans mention d\'Haïti : écarté');
    $r = Pipeline::traiter(new ResultatBrut('google_jobs', 'google_jobs', 'Comptable sans date', $long, 'https://ex.test/offre/991', ['structuree' => true, 'employeur' => 'Société Sans Date']), new Contexte('TG', 'emploi', 'Comptable'));
    ok($r['valide'] && DB::table('job_offers')->where('id', $r['offre_id'])->value('date_publication') === null, 'date inconnue : laissée vide, jamais « aujourd\'hui »');
    // télétravail ouvert au pays
    $job = fn (string $t, array $pays, int $n) => ['title' => $t, 'companyName' => "Monde $n", 'applicationLink' => "https://himalayas.app/companies/m/jobs/$n", 'locationRestrictions' => $pays, 'description' => $long, 'pubDate' => time() - 86400, 'expiryDate' => time() + 864000, 'employmentType' => 'Full Time'];
    \App\Services\Opportunites\Noyau\LecteurWeb::$resolveur = fn () => ['93.184.216.34'];
    oppFake(['himalayas.app/*' => Http::response(['jobs' => [$job('Senior Accountant', [], 1), $job('Accountant Africa', ['Togo', 'Benin'], 2), $job('Welder', [], 3), ['expiryDate' => time() - 5] + $job('Accountant old', [], 4)]])]);
    $res = OffresMonde::lire($c = new Contexte('TG', 'emploi', 'Comptable'));
    eq(count($res), 2, 'télétravail : seules les offres du métier, non expirées, sont gardées');
    foreach ($res as $x) {
        Pipeline::traiter($x, $c);
    }
    $titres = fn (string $p) => array_column(JobSearchEngine::search('Comptable', '', $p)['offers'], 'titre');
    ok(in_array('Accountant Africa', $titres('TG'), true) && in_array('Accountant Africa', $titres('BJ'), true) && ! in_array('Accountant Africa', $titres('DE'), true), 'offre à distance montrée dans les pays où elle est ouverte, et seulement là');
    ok(in_array('Senior Accountant', $titres('DE'), true), 'offre ouverte au monde entier : montrée partout');
    ok(($titres('TG')[0] ?? '') !== 'Senior Accountant', 'les offres sur place passent avant le télétravail');
    $v = JobSearchEngine::search('Comptable', 'Kpalimé', 'TG');
    ok(count($v['ailleurs']) > 0, 'ville sans offre : les plus proches sont proposées à part (« ailleurs »)');
    // file sans tâche planifiée
    $vieille = (int) DB::table('chasses')->insertGetId(['ulid' => (string) \Illuminate\Support\Str::ulid(), 'cle' => sha1('vieille'), 'pays' => 'BJ', 'service' => 'emploi', 'statut' => 'attente', 'contexte' => '{}', 'budget_serp' => 6, 'created_at' => now()->subDays(3)]);
    (new \App\Jobs\Opportunites\TacheChasse($vieille))->handle();
    eq((array) DB::table('chasses')->where('id', $vieille)->first(['statut', 'motif_fin', 'appels_serp']), ['statut' => 'terminee', 'motif_fin' => 'delai', 'appels_serp' => 0], 'recherche oubliée depuis des jours : close sans dépenser un crédit');
    ok(str_contains((string) file_get_contents(base_path('routes/web.php')), "['signed:relative', 'throttle:40,1'])->name('opportunites.avancer')"), 'adresse qui fait avancer la file : signée et limitée');
    \App\Services\Opportunites\Noyau\LecteurWeb::$resolveur = null;
});
