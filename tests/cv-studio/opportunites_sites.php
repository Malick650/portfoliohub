<?php
/**
 * Détecteur d'opportunités — lot 2 : sites web, lectures gratuites, sources découvertes (spécification § 7.5, § 7.6, § 7.9 ;
 * test d'acceptation 11). Chargé par tests/cv-studio/run.php après opportunites.php (mêmes tables, aucun appel réseau réel).
 */

use App\Jobs\Opportunites\TacheLectures;
use App\Jobs\Opportunites\TacheVerificationSources;
use App\Services\Opportunites\Chercheurs\Formules;
use App\Services\Opportunites\Chercheurs\Registre as Chercheurs;
use App\Services\Opportunites\Chercheurs\SitesWeb\Ats;
use App\Services\Opportunites\Chercheurs\SitesWeb\JsonLd;
use App\Services\Opportunites\Chercheurs\SitesWeb\LectureDirecte;
use App\Services\Opportunites\Chercheurs\SitesWeb\ReliefWeb;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\LecteurWeb;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Pipeline\Pipeline;
use App\Services\Opportunites\Sources\Normaliseur;
use App\Services\Opportunites\Sources\Recolte;
use App\Services\Opportunites\Sources\Repertoire;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

group('Détecteur d\'opportunités — sites web, lectures gratuites, sources découvertes (lot 2, 19/12/2026)', function () use ($root) {
    (require $root . '/database/migrations/2026_12_19_000001_opportunites_sources.php')->up();
    (require $root . '/database/migrations/2026_12_19_000001_opportunites_sources.php')->up();
    Reglages::forcer([]);
    config(['opportunites.lecture_delai_ms' => 0]);
    LecteurWeb::$resolveur = fn (string $h) => ['93.184.216.34'];
    LecteurWeb::oublier();
    $nouvelleChasse = function (string $pays = 'BJ', string $service = 'emploi', string $q = 'comptable') {
        return (int) DB::table('chasses')->insertGetId(['ulid' => (string) Str::ulid(), 'cle' => sha1(uniqid('', true)), 'pays' => $pays, 'service' => $service,
            'requete' => $q, 'statut' => 'en_cours', 'debut_le' => now(), 'budget_serp' => 6, 'taches_restantes' => 1,
            'contexte' => json_encode((new Contexte($pays, $service, $q))->versTableau()), 'created_at' => now()]);
    };

    // ── migration : répertoire de départ ──
    ok(Schema::hasTable('sources') && Schema::hasTable('sources_observees') && Schema::hasColumn('chasses', 'observations') && Schema::hasColumn('chasses', 'verifications'),
        'migration du lot 2 appliquée deux fois sans erreur (sources, sources_observees, plafonds par chasse)');
    $eb = DB::table('sources')->where(['canal' => 'web', 'identifiant' => 'emploibenin.com', 'pays' => 'BJ', 'service' => 'emploi'])->first();
    ok($eb && $eb->lecture_directe && str_contains((string) $eb->config_lecture, 'recherche-jobs-benin') && $eb->statut === 'actif',
        'pages de liste déjà connues (LISTING_URLS) importées : lecture directe gratuite dès la première chasse');
    ok(DB::table('sources')->where('origine', 'depart')->count() >= 20 && ! DB::table('sources')->whereIn('identifiant', ['linkedin.com', 'indeed.com', 'facebook.com'])->exists(),
        'sites de départ importés une fois dans sources ; aucun agrégateur (correction 4)');

    // ── normalisation (§ 7.9.2) ──
    $n = fn ($u) => ($s = Normaliseur::source($u)) ? $s['canal'] . ':' . $s['identifiant'] : null;
    eq([$n('https://www.facebook.com/groups/EmploiBenin/posts/123?ref=x'), $n('https://m.facebook.com/AgenceRH/photos/1'), $n('https://t.me/s/Offres_Benin'), $n('https://t.me/offres_benin')],
        ['facebook:groups/emploibenin', 'facebook:agencerh', 'telegram:offres_benin', 'telegram:offres_benin'], 'Facebook et Telegram : groupe, page, chaîne (t.me/s et t.me = même source)');
    eq([$n('https://www.linkedin.com/company/sonapra/'), $n('https://www.linkedin.com/jobs/view/123'), $n('https://recrutement.societe.co.sn/offre/4'), $n('https://www.emploi.bj/x'),
        $n('https://blog.societe.com/a')], ['linkedin:sonapra', null, 'web:recrutement.societe.co.sn', 'web:emploi.bj', 'web:societe.com'],
        'web : domaine enregistrable (societe.co.sn), sous-domaine « recrutement » gardé entier ; une offre LinkedIn n\'est pas une source');
    eq([$n('https://www.youtube.com/watch?v=1'), $n('https://fr.indeed.com/x'), $n('https://bit.ly/abc'), $n('https://fr.wikipedia.org/wiki/Emploi'), $n('http://10.0.0.1/a')],
        [null, null, null, null, null], 'jamais récoltés : vidéos, agrégateurs, liens raccourcis, encyclopédies, adresses IP');

    // ── lecture sûre (§ 14.2) ──
    ok(LecteurWeb::verifier('http://127.0.0.1/') === null && LecteurWeb::verifier('http://localhost/') === null && LecteurWeb::verifier('https://site.bj:8080/') === null
        && LecteurWeb::verifier('ftp://site.bj/') === null && LecteurWeb::verifier('https://user:pw@site.bj/') === null && LecteurWeb::verifier('https://site.bj/') !== null,
        'anti-SSRF : adresses locales, ports inhabituels, autres protocoles et identifiants refusés');
    LecteurWeb::$resolveur = fn (string $h) => $h === 'piege.bj' ? ['93.184.216.34', '10.0.0.5'] : ['93.184.216.34'];
    ok(LecteurWeb::verifier('https://piege.bj/') === null, 'anti-SSRF : un nom qui mène aussi vers une adresse privée est refusé (après résolution DNS)');
    oppFake(['https://redir.bj/robots.txt' => Http::response('', 404), 'https://redir.bj/*' => Http::response('', 302, ['Location' => 'http://10.0.0.1/admin'])]);
    ok(LecteurWeb::lire('https://redir.bj/page') === null && ! collect(Http::recorded())->contains(fn ($p) => str_contains($p[0]->url(), '10.0.0.1')),
        'anti-SSRF : une redirection vers le réseau interne est revérifiée et refusée (aucune requête envoyée)');
    LecteurWeb::$resolveur = fn (string $h) => ['93.184.216.34'];
    eq(LecteurWeb::regles("User-agent: *\nDisallow: /prive\nAllow: /prive/offres\n\nUser-agent: AutreBot\nDisallow: /"), ['interdit' => ['/prive'], 'permis' => ['/prive/offres']],
        'robots.txt : règles du groupe « * » lues');
    oppFake(['https://robots.bj/robots.txt' => Http::response("User-agent: *\nDisallow: /prive\nAllow: /prive/offres\n", 200)]);
    ok(LecteurWeb::autorise('https://robots.bj/offres') && ! LecteurWeb::autorise('https://robots.bj/prive/x') && LecteurWeb::autorise('https://robots.bj/prive/offres/1'),
        'robots.txt respecté (la règle la plus précise l\'emporte)');
    LecteurWeb::autorise('https://robots.bj/autre');
    eq(collect(Http::recorded())->filter(fn ($p) => str_contains($p[0]->url(), 'robots.txt'))->count(), 1, 'robots.txt lu une seule fois puis gardé en base (partagé par tous les serveurs)');

    // ── JSON-LD (test 11) ──
    $page = '<html><head><script type="application/ld+json">{"@context":"https://schema.org","@graph":[{"@type":"Organization","name":"X"},'
        . '{"@type":"JobPosting","title":"Comptable principal (H/F)","hiringOrganization":{"@type":"Organization","name":"Brasserie du Bénin","sameAs":"https://brasserie.bj"},'
        . '"jobLocation":{"@type":"Place","address":{"@type":"PostalAddress","addressLocality":"Cotonou","addressCountry":"BJ"}},"datePosted":"' . date('Y-m-d', strtotime('-2 days'))
        . '","validThrough":"2027-02-15T23:59","employmentType":"FULL_TIME","description":"<p>La Brasserie recrute un comptable principal.</p><ul><li>Bac+4 en comptabilité</li></ul>",'
        . '"url":"/offres/12-comptable-principal"}]}</script></head><body></body></html>';
    $jl = JsonLd::extraire($page, 'https://emploi-test.bj/offres');
    ok(count($jl) === 1 && $jl[0]['titre'] === 'Comptable principal (H/F)' && $jl[0]['employeur'] === 'Brasserie du Bénin' && $jl[0]['lieu'] === 'Cotonou'
        && $jl[0]['date_limite'] === '2027-02-15' && $jl[0]['url'] === 'https://emploi-test.bj/offres/12-comptable-principal' && str_contains($jl[0]['description'], '• Bac+4'),
        'JSON-LD JobPosting : titre, employeur, lieu, dates, description et adresse absolue, sans IA (test 11)');
    oppFake();
    $p = Pipeline::traiter(JsonLd::resultat($jl[0], 'lectures', 'emploi-test.bj'), new Contexte('BJ', 'emploi', 'comptable'));
    $o = DB::table('job_offers')->where('id', $p['offre_id'])->first();
    ok($p['valide'] && $o->employeur === 'Brasserie du Bénin' && $o->date_limite === '2027-02-15' && $o->date_publication === date('Y-m-d', strtotime('-2 days')) && $o->type_contrat === 'Temps plein'
        && count(Http::recorded()) === 0, 'offre JSON-LD enregistrée avec ses dates et son contrat, sans aucun appel (test 11)');
    $jl[0]['pays'] = 'France';
    $jl[0]['url'] = 'https://emploi-test.bj/offres/13';
    $jl[0]['titre'] = 'Comptable junior à Paris';
    eq(Pipeline::traiter(JsonLd::resultat($jl[0], 'lectures', 'emploi-test.bj'), new Contexte('BJ', 'emploi', 'comptable'))['motif'], 'autre_pays',
        'offre structurée située dans un autre pays : pas rangée dans le pays de la chasse (correction 5)');

    // ── récolte (§ 7.9) ──
    DB::table('sources_observees')->delete();
    $ch1 = $nouvelleChasse();
    $ctx = new Contexte('BJ', 'emploi', 'comptable');
    $rep = ['organic_results' => [
        ['title' => 'Avis de recrutement : comptable', 'link' => 'https://www.facebook.com/groups/jobs.cotonou/posts/9', 'snippet' => 'Le cabinet recrute un comptable'],
        ['title' => 'Offre d\'emploi : comptable H/F', 'link' => 'https://www.nouveau-emploi.bj/offre/77', 'snippet' => 'recrutement comptable CDI Cotonou'],
        ['title' => 'Comptable — Wikipédia', 'link' => 'https://fr.wikipedia.org/wiki/Comptable', 'snippet' => 'définition'],
        ['title' => 'Comptable - Indeed', 'link' => 'https://fr.indeed.com/q-comptable', 'snippet' => 'offres'],
        ['title' => 'Blog des PME', 'link' => 'https://www.pme-conseil.com/article', 'snippet' => 'conseils de gestion'],
    ]];
    $verif = Recolte::depuisReponse($rep, 'google', $ctx, $ch1);
    $obs = DB::table('sources_observees')->orderBy('id')->pluck('identifiant')->all();
    eq($obs, ['groups/jobs.cotonou', 'nouveau-emploi.bj', 'pme-conseil.com'], 'récolte : toutes les sources des résultats notées, sauf encyclopédie et agrégateur, sans aucun appel');
    $nv = DB::table('sources_observees')->where('identifiant', 'nouveau-emploi.bj')->first();
    ok(count($verif) === 2 && in_array((int) $nv->id, $verif, true) && (float) $nv->score_candidat > 0.3 && (int) $nv->apparitions_signal === 1,
        'site local et spécialisé (.bj, « emploi ») vu avec un signal : à vérifier ; site sans signal : seulement noté (note ' . $nv->score_candidat . ')');
    ok(! DB::table('sources')->where('identifiant', 'nouveau-emploi.bj')->exists(), 'une source seulement vue n\'entre pas dans le répertoire de travail');
    $ch2 = $nouvelleChasse();
    Recolte::depuisReponse($rep, 'google', $ctx, $ch2);
    eq((int) DB::table('sources_observees')->where('identifiant', 'pme-conseil.com')->value('requetes_distinctes'), 2, 'compteur de chasses distinctes');
    $res = Recolte::reserverVerifications($verif, $ch1);
    ok(DB::table('sources')->where(['canal' => 'facebook', 'identifiant' => 'groups/jobs.cotonou', 'statut' => 'candidat'])->exists() && $res === [(int) $nv->id]
        && DB::table('sources_observees')->where('id', $nv->id)->value('statut') === 'en_verification',
        'groupe Facebook promu sans relecture (le résultat Google tient lieu de vérification) ; site web mis en vérification');
    Reglages::forcer(['recolte_max_par_chasse' => 0]);
    Recolte::depuisReponse(['organic_results' => [['title' => 'Recrutement', 'link' => 'https://autre-site.bj/x', 'snippet' => 'recrute']]], 'google', $ctx, $ch1);
    ok(! DB::table('sources_observees')->where('identifiant', 'autre-site.bj')->exists(), 'plafond de nouvelles observations par chasse respecté (§ 7.9.9)');
    Reglages::forcer([]);
    Recolte::depuisReponse(['jobs_results' => [['title' => 'Comptable', 'description' => 'recrute un comptable', 'via' => 'via EmploiBenin.com',
        'apply_options' => [['link' => 'https://www.linkedin.com/jobs/view/5'], ['link' => 'https://careers.sobebra.bj/job/5']]]]], 'google_jobs', $ctx, $ch1);
    ok(DB::table('sources_observees')->where(['identifiant' => 'careers.sobebra.bj', 'vue_par' => 'google_jobs'])->exists()
        && ! DB::table('sources_observees')->where('identifiant', 'emploibenin.com')->exists(),
        'Google Jobs : site où l\'on postule récolté ; site déjà au répertoire et agrégateur ignorés');

    // offre valide → promotion immédiate ; 3 offres valides → active ; arnaque → rejet
    for ($i = 0; $i < 3; $i++) {
        Recolte::offre('https://www.pme-conseil.com/offre/' . $i, $ctx, true);
    }
    $s = DB::table('sources')->where(['identifiant' => 'pme-conseil.com', 'pays' => 'BJ'])->first();
    ok($s && $s->statut === 'actif' && (int) $s->offres_valides === 3 && DB::table('sources_observees')->where('identifiant', 'pme-conseil.com')->value('statut') === 'promue',
        'une offre valide inscrit la source (promotion immédiate) ; active après 3 offres valides');
    Recolte::depuisReponse(['organic_results' => [['title' => 'Recrutement urgent', 'link' => 'https://arnaque-jobs.bj/x', 'snippet' => 'recrute 50 agents']]], 'google', $ctx, $ch2);
    Recolte::offre('https://arnaque-jobs.bj/x', $ctx, false, 100);
    $ar = DB::table('sources_observees')->where('identifiant', 'arnaque-jobs.bj')->first();
    ok($ar->statut === 'rejetee' && $ar->motif_rejet === 'arnaque' && Recolte::observer(['canal' => 'web', 'identifiant' => 'arnaque-jobs.bj', 'url' => 'https://arnaque-jobs.bj/', 'type' => 'carriere'],
        $ctx, $ch2, true, 'google') === null, 'offre au-dessus du seuil d\'arnaque : source rejetée, plus récoltée pendant 90 jours');
    DB::table('sources')->where('id', $s->id)->update(['passages_vides' => 0]);
    foreach ([1, 2, 3] as $i) {
        Repertoire::apresPassage((int) $s->id, 5, 0);
    }
    $s = DB::table('sources')->where('id', $s->id)->first();
    ok($s->statut === 'pause' && $s->prochain_reexamen_le !== null && (float) $s->rendement < 1, 'source active : en pause après 3 passages vides, réexamen dans 30 jours');

    // ── vérification gratuite (§ 7.9.4) ──
    oppFake([
        'https://nouveau-emploi.bj/robots.txt' => Http::response("User-agent: *\nDisallow: /admin\n", 200),
        'https://nouveau-emploi.bj/' => Http::response('<html><body><a href="/offres">Toutes nos offres</a><a href="/offre/1">Offre d\'emploi : comptable confirmé</a>'
            . '<a href="/offre/2">Avis de recrutement : chauffeur</a><a href="https://boards.greenhouse.io/sobebra">Carrières</a></body></html>', 200),
        'https://ferme.bj/robots.txt' => Http::response("User-agent: *\nDisallow: /\n", 200),
        '*' => Http::response('', 404),
    ]);
    (new TacheVerificationSources($ch1, [(int) $nv->id]))->verifier((int) $nv->id);
    $src = DB::table('sources')->where(['identifiant' => 'nouveau-emploi.bj', 'pays' => 'BJ'])->first();
    ok($src && $src->statut === 'candidat' && str_contains((string) $src->config_lecture, 'https://nouveau-emploi.bj/offres')
        && DB::table('sources_observees')->where('id', $nv->id)->value('statut') === 'promue', 'vérification : la page répond, contient des offres ; page de liste trouvée (lecture directe possible)');
    ok(DB::table('sources_observees')->where(['identifiant' => 'greenhouse:sobebra', 'type' => 'ats'])->exists(), 'lien vers un ATS repéré sur la page : noté pour une lecture gratuite');
    DB::table('sources_observees')->insert(['canal' => 'web', 'identifiant' => 'ferme.bj', 'pays' => 'BJ', 'service' => 'emploi', 'statut' => 'en_verification', 'apparitions' => 2]);
    $idF = (int) DB::table('sources_observees')->where('identifiant', 'ferme.bj')->value('id');
    (new TacheVerificationSources($ch1, [$idF]))->verifier($idF);
    eq(DB::table('sources_observees')->where('id', $idF)->value('motif_rejet'), 'interdite_aux_robots', 'site interdit aux robots : rejeté, jamais lu');

    // ── lecture directe (§ 7.5 module 1) ──
    DB::table('sources')->where('id', $src->id)->update(['config_lecture' => json_encode(['url_liste' => 'https://nouveau-emploi.bj/offres'])]);
    $liste = '<html><body><h1>Offres</h1><a href="/offre/101-comptable-senior">Comptable senior (H/F)</a><a href="/offre/102-aide-comptable">Aide-comptable</a>'
        . '<a href="/offre/103-chauffeur">Chauffeur poids lourds</a><a href="/a-propos">À propos de nous</a></body></html>';
    $offreJl = '<html><head><script type="application/ld+json">{"@type":"JobPosting","title":"Comptable senior (H/F)","hiringOrganization":{"name":"Cabinet Alpha"},'
        . '"jobLocation":{"address":{"addressLocality":"Cotonou","addressCountry":"Bénin"}},"datePosted":"' . date('Y-m-d') . '","description":"Le cabinet Alpha recrute un comptable senior pour son bureau de Cotonou. CDI."}</script></head></html>';
    $offreHtml = '<html><head><title>Aide-comptable | Nouveau Emploi</title></head><body><h1>Aide-comptable</h1><div class="description">La société Beta recrute un aide-comptable à Porto-Novo. '
        . 'Missions : saisie des pièces, rapprochements bancaires. Envoyez votre CV à rh@beta.bj avant le 30/01/2027.</div></body></html>';
    oppFake([
        'https://nouveau-emploi.bj/robots.txt' => Http::response("User-agent: *\nDisallow: /admin\n", 200),
        'https://nouveau-emploi.bj/offres' => Http::sequence()->push($liste, 200, ['ETag' => '"v1"'])->push('', 304, ['ETag' => '"v1"']),
        'https://nouveau-emploi.bj/offre/101-comptable-senior' => Http::response($offreJl, 200),
        'https://nouveau-emploi.bj/offre/102-aide-comptable' => Http::response($offreHtml, 200),
        '*' => Http::response('', 404),
    ]);
    $srcObj = DB::table('sources')->where('id', $src->id)->first();
    $lu = LectureDirecte::lire($srcObj, new Contexte('BJ', 'emploi', 'comptable'), 8, microtime(true) + 30);
    $titres = array_map(fn ($r) => $r->titre, $lu['resultats']);
    sort($titres);
    eq($titres, ['Aide-comptable', 'Comptable senior (H/F)'], 'lecture directe : liens d\'offres du métier lus (JSON-LD, sinon texte de la page) ; chauffeur et « À propos » ignorés');
    ok(! collect(Http::recorded())->contains(fn ($p) => str_contains($p[0]->url(), 'chauffeur')) && str_contains((string) DB::table('sources')->where('id', $src->id)->value('config_lecture'), 'v1'),
        'aucune page hors métier lue ; ETag de la page de liste gardé');
    $lu2 = LectureDirecte::lire(DB::table('sources')->where('id', $src->id)->first(), new Contexte('BJ', 'emploi', 'comptable'), 8, microtime(true) + 30);
    ok($lu2['inchange'] && collect(Http::recorded())->last()[0]->header('If-None-Match') === ['"v1"'], 'relecture conditionnelle : page inchangée (304), rien d\'autre lu');
    LectureDirecte::apprendreMotif((int) $src->id, ['https://nouveau-emploi.bj/offre/101-comptable-senior', 'https://nouveau-emploi.bj/offre/102-aide-comptable']);
    ok(str_contains((string) DB::table('sources')->where('id', $src->id)->value('config_lecture'), '"motif_lien":"/offre/"'), 'motif des liens d\'offres appris (« /offre/ »), sans IA');

    // tâche complète : lectures gratuites d'une chasse
    DB::table('sources')->where('id', $src->id)->update(['config_lecture' => json_encode(['url_liste' => 'https://nouveau-emploi.bj/offres', 'motif_lien' => '/offre/'])]);
    DB::table('job_offers')->where('lien_source', 'like', 'https://nouveau-emploi.bj/%')->delete();
    DB::table('sources')->where('pays', 'BJ')->where('id', '!=', $src->id)->update(['lecture_directe' => false, 'config_lecture' => null]);
    oppFake([
        'https://nouveau-emploi.bj/robots.txt' => Http::response("User-agent: *\n", 200),
        'https://nouveau-emploi.bj/offres' => Http::response($liste, 200),
        'https://nouveau-emploi.bj/offre/101-comptable-senior' => Http::response($offreJl, 200),
        'https://nouveau-emploi.bj/offre/102-aide-comptable' => Http::response($offreHtml, 200),
        '*' => Http::response('', 404),
    ]);
    $chL = $nouvelleChasse();
    DB::table('chasses')->where('id', $chL)->update(['contexte' => json_encode((new Contexte('BJ', 'emploi', 'comptable'))->versTableau())]);
    ok(TacheLectures::aFaire(new Contexte('BJ', 'emploi', 'comptable')), 'une source lisible gratuitement existe : la chasse lance ses lectures gratuites');
    (new TacheLectures($chL))->handle();
    $chx = DB::table('chasses')->where('id', $chL)->first();
    $sx = DB::table('sources')->where('id', $src->id)->first();
    ok((int) $chx->offres_nouvelles === 2 && $chx->statut === 'terminee' && (int) $chx->appels_serp === 0 && (int) $sx->requetes >= 1 && (float) $sx->rendement > 0,
        'lectures gratuites : 2 offres nouvelles, aucun appel payant, chasse terminée, rendement de la source appris');
    ok(DB::table('job_offers')->where('lien_source', 'https://nouveau-emploi.bj/offre/102-aide-comptable')->value('contact_email') === 'rh@beta.bj',
        'offre lue sur la page : contact et date limite extraits sans IA');
    eq(Chercheurs::libelle('lectures'), 'sites d\'emploi du pays', 'libellé montré pendant les lectures gratuites (aucun nom de fournisseur)');

    // site qui refuse notre robot : jamais contourné, atteint par Google seulement
    $idBl = Repertoire::inscrire(['canal' => 'web', 'identifiant' => 'protege.bj', 'url' => 'https://protege.bj/', 'type' => 'job_board'], 'BJ', 'emploi', 'depart', ['url_liste' => 'https://protege.bj/offres']);
    DB::table('sources')->where('id', $idBl)->update(['statut' => 'actif', 'lecture_directe' => true]);
    oppFake(['https://protege.bj/robots.txt' => Http::response('', 404), 'https://protege.bj/offres' => Http::response('Access denied', 403), '*' => Http::response('', 404)]);
    $chP = $nouvelleChasse();
    DB::table('sources')->where('id', $src->id)->update(['statut' => 'rejete']);
    (new TacheLectures($chP))->handle();
    $bl = DB::table('sources')->where('id', $idBl)->first();
    ok(! $bl->lecture_directe && str_contains((string) $bl->config_lecture, 'url_liste_bloquee') && ! str_contains((string) $bl->config_lecture, '"url_liste"')
        && $bl->statut === 'actif' && in_array('protege.bj', Repertoire::domaines(new Contexte('BJ', 'emploi', 'comptable'), 'actives', 50), true)
        && collect(Http::recorded())->filter(fn ($p) => str_contains($p[0]->url(), 'protege.bj/offres'))->count() === 1,
        'site qui refuse notre robot (403) : plus de lecture directe, jamais de contournement ; reste interrogé par Google');
    DB::table('sources')->where('id', $src->id)->update(['statut' => 'candidat']);

    // ── ATS (§ 7.5 module 3) ──
    eq(Ats::depuisLiens(['https://boards.greenhouse.io/acme/jobs/1', 'https://jobs.lever.co/beta-co', 'https://apply.workable.com/gamma/', 'https://exemple.bj']),
        [['type' => 'greenhouse', 'entreprise' => 'acme'], ['type' => 'lever', 'entreprise' => 'beta-co'], ['type' => 'workable', 'entreprise' => 'gamma']], 'ATS repérés à partir des liens d\'une page');
    oppFake(['https://boards-api.greenhouse.io/v1/boards/acme/jobs*' => Http::response(['jobs' => [
        ['title' => 'Accountant', 'absolute_url' => 'https://boards.greenhouse.io/acme/jobs/1', 'location' => ['name' => 'Cotonou, Benin'], 'updated_at' => '2026-12-18T10:00:00Z', 'content' => '&lt;p&gt;Accountant role&lt;/p&gt;'],
        ['title' => 'Accountant', 'absolute_url' => 'https://boards.greenhouse.io/acme/jobs/2', 'location' => ['name' => 'Paris, France'], 'updated_at' => '2026-12-18T10:00:00Z', 'content' => ''],
    ]])]);
    $ats = Ats::lire('greenhouse', 'acme', new Contexte('BJ', 'emploi', 'comptable'));
    ok(count($ats) === 1 && $ats[0]->url === 'https://boards.greenhouse.io/acme/jobs/1' && $ats[0]->structure['date'] === '2026-12-18' && $ats[0]->texte === 'Accountant role',
        'ATS Greenhouse : seules les offres du pays sont gardées, champs structurés');

    // ── ReliefWeb (§ 7.5 module 4) ──
    oppFake();
    ok(! ReliefWeb::disponible(new Contexte('BJ', 'emploi', 'comptable')) && ReliefWeb::lire(new Contexte('BJ', 'emploi', 'comptable')) === [] && count(Http::recorded()) === 0,
        'ReliefWeb : pas lu tant que le nom d\'application (appname) n\'est pas réglé');
    Reglages::forcer(['reliefweb_appname' => 'portfoliohub-test']);
    $url = urldecode(ReliefWeb::url(new Contexte('BJ', 'emploi', 'comptable')));
    ok(str_contains($url, 'appname=portfoliohub-test') && str_contains($url, '[field]=country.iso3') && str_contains($url, '[value]=ben') && str_contains($url, 'query[value]=comptable'),
        'ReliefWeb : filtre par pays (country.iso3) et par métier');
    oppFake(['https://api.reliefweb.int/*' => Http::response(['data' => [['fields' => ['title' => 'Finance Officer', 'url_alias' => 'https://reliefweb.int/job/1/finance-officer',
        'body' => 'The NGO is hiring a finance officer in Cotonou.', 'source' => [['name' => 'UNICEF']], 'country' => [['name' => 'Benin']], 'city' => [['name' => 'Cotonou']],
        'date' => ['created' => '2026-12-17T00:00:00+00:00', 'closing' => '2027-01-10T00:00:00+00:00'], 'type' => [['name' => 'Job']]]]]])]);
    $rw = ReliefWeb::lire(new Contexte('BJ', 'emploi', 'comptable'));
    ok(count($rw) === 1 && $rw[0]->structure['employeur'] === 'UNICEF' && $rw[0]->structure['date_limite'] === '2027-01-10' && $rw[0]->structure['lieu'] === 'Cotonou, Benin',
        'ReliefWeb : offres des ONG et de l\'ONU lues avec employeur, lieu et date limite');
    Reglages::forcer([]);

    // ── requêtes Google des sites (§ 7.5 modules 5-6, § 7.9.6) ──
    Formules::oublier();
    Formules::semer();
    $sw = Chercheurs::get('sites_web');
    $svc = \App\Services\Opportunites\Services\Registre::get('emploi');
    $f = fn ($code) => DB::table('formules')->where(['chercheur' => 'sites_web', 'service' => 'emploi', 'code' => $code])->first();
    DB::table('sources')->where(['pays' => 'BJ', 'service' => 'emploi', 'canal' => 'web'])->where('identifiant', '!=', 'anpe.bj')->where('statut', 'actif')->update(['statut' => 'candidat']);
    DB::table('sources')->where(['pays' => 'BJ', 'service' => 'emploi', 'identifiant' => 'anpe.bj'])->update(['statut' => 'actif']);
    $q1 = $sw->requete($f('S1'), new Contexte('BJ', 'emploi', 'comptable'), $svc)->params['q'];
    $qc = $sw->requete($f('S1C'), new Contexte('BJ', 'emploi', 'comptable'), $svc)->params['q'];
    $q2 = $sw->requete($f('S2'), new Contexte('BJ', 'emploi', 'comptable'), $svc)->params['q'];
    ok(str_contains($q1, 'site:anpe.bj') && ! str_contains($q1, 'nouveau-emploi.bj'), 'exploitation (S1) : sites actifs du pays seulement');
    ok(str_contains($qc, 'site:') && ! str_contains($qc, 'site:anpe.bj') && $f('S1C')->exploration, 'exploration (S1C) : candidates de la récolte testées six par requête');
    ok(str_contains($q2, '-site:anpe.bj') && str_contains($q2, '-site:linkedin.com'), 'découverte (S2) : sources connues et agrégateurs exclus');

    // ── Google Jobs : page suivante pour le palier suivant (§ 7.6) ──
    $gj = Chercheurs::get('google_jobs');
    $fgj = DB::table('formules')->where(['chercheur' => 'google_jobs', 'service' => 'emploi'])->first();
    $c1 = new Contexte('BJ', 'emploi', 'comptable');
    $gj->apresReponse(['serpapi_pagination' => ['next_page_token' => 'JETON-2']], $c1);
    $c2 = new Contexte('BJ', 'emploi', 'comptable');
    $c2->palier = 2;
    ok(! isset($gj->requete($fgj, $c1, $svc)->params['next_page_token']) && ($gj->requete($fgj, $c2, $svc)->params['next_page_token'] ?? '') === 'JETON-2',
        '« Chercher plus loin » : Google Jobs reprend à la page suivante au lieu de repayer la première');

    // ── budget payant épuisé : les lectures gratuites de la chasse continuent ──
    oppFake();
    Reglages::forcer(['serp_global_jour' => 0]);
    $chB = $nouvelleChasse();
    DB::table('chasses')->where('id', $chB)->update(['taches_restantes' => 2]);
    (new \App\Jobs\Opportunites\TacheChercheur($chB, 'sites_web', [(int) $f('S2')->id]))->handle();
    $b1 = DB::table('chasses')->where('id', $chB)->first();
    \App\Services\Opportunites\Orchestration\Chasse::finTache($chB, TacheLectures::CLE);
    $b2 = DB::table('chasses')->where('id', $chB)->first();
    ok($b1->statut === 'en_cours' && $b1->motif_fin === 'budget' && $b2->statut === 'terminee' && $b2->motif_fin === 'budget' && count(Http::recorded()) === 0,
        'budget payant épuisé : seul le chercheur payant s\'arrête, la chasse finit après ses lectures gratuites (motif « budget » gardé)');
    Reglages::forcer([]);

    // ── Phase 0 sans confirmation : rien n'est lancé ──
    oppFake();
    $avant = DB::table('chasses')->count();
    \Illuminate\Support\Facades\Artisan::call('opportunites:phase0');
    ok(DB::table('chasses')->count() === $avant && count(Http::recorded()) === 0 && str_contains(\Illuminate\Support\Facades\Artisan::output(), '--confirmer'),
        'Phase 0 sans --confirmer : n\'affiche que le plan, aucune chasse ni aucun appel');

    LecteurWeb::oublier();
    Reglages::forcer([]);
    oppFake();
});
