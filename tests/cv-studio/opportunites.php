<?php
/**
 * Détecteur d'opportunités — lot 1 (socle) : tests d'acceptation de la spécification (§ 15.1) couverts par ce lot.
 * Chargé par tests/cv-studio/run.php (même lanceur, base SQLite en mémoire, aucun appel réseau : Http::fake()).
 */

use App\Services\Opportunites\Apprentissage\Historique;
use App\Services\Opportunites\Budget\Budget;
use App\Services\Opportunites\Budget\ComptesCles;
use App\Services\Opportunites\Chercheurs\Formules;
use App\Services\Opportunites\Clients\SerpApiClient;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Noyau\Requete;
use App\Services\Opportunites\Noyau\ResultatBrut;
use App\Services\Opportunites\Noyau\Texte;
use App\Services\Opportunites\Noyau\Verrou;
use App\Services\Opportunites\Orchestration\Chasse;
use App\Services\Opportunites\Orchestration\Planificateur;
use App\Services\Opportunites\Pipeline\Pipeline;
use App\Services\Opportunites\Recherche\Lancement;
use App\Services\Opportunites\Services\Registre as Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

/** Http::fake() empile ses réponses (la première qui correspond gagne) : chaque scénario repart d'un client neuf. */
function oppFake(mixed $reponses = null): void
{
    Http::swap(new \Illuminate\Http\Client\Factory());
    $reponses === null ? Http::fake() : Http::fake($reponses);
}

group('Détecteur d\'opportunités — socle, budget, chasses (lot 1, 19/12/2026)', function () use ($root) {
    // ── tables ──
    if (! Schema::hasTable('job_offers')) {
        (require $root . '/database/migrations/2026_11_07_000013_create_job_offers_table.php')->up();
    }
    if (! Schema::hasTable('users')) {
        Schema::create('users', function ($t) {
            $t->increments('id');
            $t->string('email')->nullable();
            $t->boolean('is_guest')->default(false);
        });
    } elseif (! Schema::hasColumn('users', 'is_guest')) {
        Schema::table('users', fn ($t) => $t->boolean('is_guest')->default(false));
    }
    foreach (['2026_12_13_000001_create_api_keys_table', '2026_12_13_000002_job_search_engine', '2026_12_13_000003_job_engine_synonyms',
        '2026_12_13_000004_ai_modes_site_config', '2026_12_13_000005_job_categories'] as $m) {
        (require $root . '/database/migrations/' . $m . '.php')->up();
    }
    $migs = array_merge(glob($root . '/database/migrations/2026_12_15_*.php'), glob($root . '/database/migrations/2026_12_19_*.php'));
    foreach ($migs as $m) {
        (require $m)->up();
    }
    foreach ($migs as $m) {
        (require $m)->up();   // idempotentes
    }
    ok(Schema::hasTable('chasses') && Schema::hasTable('chasse_offres') && Schema::hasTable('formules') && Schema::hasTable('stats_chercheurs')
        && Schema::hasTable('cache_requetes') && Schema::hasTable('api_usage_cles_jour') && Schema::hasTable('usage_utilisateur_jour')
        && Schema::hasTable('recherches_historique') && Schema::hasTable('profils_recherche') && Schema::hasTable('actions_journal')
        && Schema::hasTable('opportunites_verrous') && Schema::hasTable('jobs') && Schema::hasColumn('job_offers', 'ulid') && Schema::hasColumn('job_offers', 'empreinte_contenu')
        && Schema::hasColumn('api_keys', 'mois_appels'), '6 migrations du détecteur appliquées deux fois sans erreur (idempotentes, additives)');
    DB::table('api_keys')->delete();
    DB::table('job_offers')->delete();
    $GLOBALS['JOBS_NO_NETWORK'] = true;
    // aucune résolution DNS réelle en test : toute adresse lue par le détecteur passe par Http::fake()
    \App\Services\Opportunites\Noyau\LecteurWeb::$resolveur = fn (string $h) => ['93.184.216.34'];
    config(['opportunites.lecture_delai_ms' => 0]);   // pas d'attente entre deux lectures d'un même site en test
    Reglages::forcer([]);
    Formules::oublier();

    // ── noyau ──
    eq(Texte::normaliser('  Développeur  Web (H/F) '), 'developpeur web h f', 'texte normalisé : minuscules, sans accents, ponctuation retirée');
    eq(Texte::urlPropre('https://Emploi.bj/offre/12?utm_source=fb&id=4&fbclid=x#haut'), 'https://emploi.bj/offre/12?id=4', 'URL canonique : paramètres de suivi et fragment retirés');
    eq(Texte::like('50%_x'), '%50\%\_x%', 'LIKE : % et _ échappés');
    ok(Texte::valeurSure('<b>x</b>') === null && Texte::valeurSure('voir https://x.y') === null && Texte::valeurSure('Comptable') === 'Comptable', 'valeur venue d\'une IA : balises et URL refusées (test 17)');
    $c1 = new Contexte('SN', 'emploi', 'Comptable', synonymes: ['aide-comptable', 'gestionnaire comptable', 'chargé de comptabilité']);
    $c2 = new Contexte('SN', 'emploi', 'comptable ');
    ok($c1->cle() === $c2->cle() && $c1->cle() !== (new Contexte('CI', 'emploi', 'comptable'))->cle(), 'clé de chasse : même recherche = même clé, quel que soit l\'utilisateur (R4) ; autre pays = autre clé');
    $c1->palier = 2;
    eq(count($c1->synonymesDuPalier()), 2, 'palier 2 : 2 synonymes ajoutés (test 14)');

    // ── services ──
    ok(Services::get('emploi')->signal('Avis de recrutement : comptable', 'Le cabinet recrute un comptable CDI') >= 50, 'service Emploi : « avis de recrutement » donne un signal net');
    eq([Services::classer('Offre de stage en marketing', 'stagiaire'), Services::classer('Bourse de master entièrement financée', 'appel à candidatures'), Services::classer('Comptable H/F', 'CDI à Dakar')],
        ['stage', 'bourse', 'emploi'], 'classement du service : stage, bourse, emploi');
    ok(Services::signalMax('Les 10 astuces pour réussir sa vie', 'motivation du lundi') < 30, 'texte sans rapport : signal < 30 pour les trois services (rejeté au pré-filtre)');

    // ── verrou partagé (plusieurs serveurs) ──
    $j = Verrou::prendre('essai', 10);
    ok($j !== null && Verrou::prendre('essai', 10) === null, 'verrou en base : un second preneur est refusé tant que le premier le tient');
    Verrou::rendre('essai', $j);
    ok(Verrou::prendre('essai', 10) !== null, 'verrou rendu : il peut être repris');

    // ── déclenchement : aucun appel externe, une seule chasse pour deux recherches identiques (tests 1 et 2) ──
    oppFake();
    DB::table('users')->insert([['id' => 501, 'is_guest' => 0], ['id' => 502, 'is_guest' => 1]]);
    $ctx = new Contexte('SN', 'emploi', 'comptable', userId: 501);
    $t0 = microtime(true);
    $a = Chasse::declencher($ctx);
    $b = Chasse::declencher(new Contexte('SN', 'emploi', 'Comptable', userId: 777));
    $ms = (microtime(true) - $t0) * 1000;
    ok($a['id'] > 0 && $a['id'] === $b['id'] && $b['reprise'], 'deux recherches identiques ne créent qu\'une chasse (test 2)');
    ok(count(Http::recorded()) === 0, 'aucun appel HTTP pendant le déclenchement (test 1)');
    ok($ms < 500, 'déclenchement sans appel externe, en moins de 500 ms (test 1 : ' . round($ms) . ' ms)');
    eq((int) DB::table('jobs')->where('queue', 'opportunites')->count(), 1, 'une tâche de chasse poussée dans la file « opportunites » (base de données, partagée par tous les serveurs)');
    eq(Lancement::chasses(502, 'comptable', '', 'SN', 'emploi'), [], 'un compte visiteur ne déclenche aucune chasse (test 7)');
    eq(Lancement::chasses(501, 'comptable', '', 'ALL', 'emploi'), [], '« Tous les pays » : base seulement, aucune chasse');
    // correction 3 : une chasse terminée SANS résultat ne bloque pas 12 h ; avec résultat, elle est réutilisée
    DB::table('chasses')->where('id', $a['id'])->update(['statut' => 'terminee', 'fin_le' => now(), 'offres_trouvees' => 0]);
    $c = Chasse::declencher($ctx);
    ok($c['id'] !== $a['id'] && ! $c['reprise'], 'chasse vide terminée : la recherche suivante relance une chasse (correction 3, test 6)');
    DB::table('chasses')->where('id', $c['id'])->update(['statut' => 'terminee', 'fin_le' => now(), 'offres_trouvees' => 4]);
    $d = Chasse::declencher($ctx);
    ok($d['id'] === $c['id'] && $d['reprise'], 'chasse avec résultats terminée il y a moins de 12 h : réutilisée sans nouvelle chasse (R4, test 2)');
    $tout = Lancement::chasses(501, 'assistant', '', 'BJ', 'tout');
    eq(array_map(fn ($x) => $x['service'], $tout), ['emploi', 'stage', 'bourse'], '« Tout » : trois chasses liées (emploi, stage, bourse)');
    eq(DB::table('chasses')->whereIn('ulid', array_column($tout, 'id'))->orderBy('id')->pluck('budget_serp')->all(), [4, 1, 1], '« Tout » : budget partagé 60 / 20 / 20 (6 requêtes → 4 + 1 + 1)');

    // ── budget (tests 3, 4, 5) ──
    oppFake(['serpapi.com/account.json*' => Http::response(['total_searches_left' => 500])]);
    \App\Services\ApiKeyStore::add('serpapi', 'Clé A', str_repeat('a', 40) . 'AAAA', 1000, 30);
    \App\Services\ApiKeyStore::add('serpapi', 'Clé B', str_repeat('b', 40) . 'BBBB', 1000, 30);
    [$ka, $kb] = DB::table('api_keys')->orderBy('id')->pluck('id')->all();
    $idB = DB::table('chasses')->insertGetId(['ulid' => (string) \Illuminate\Support\Str::ulid(), 'cle' => sha1('b'), 'pays' => 'SN', 'service' => 'emploi',
        'statut' => 'en_cours', 'budget_serp' => Budget::ouvrirChasse(1), 'created_at' => now()]);
    $pris = 0;
    for ($i = 0; $i < 9; $i++) {
        if (Budget::reserverSerp($idB, null)) {
            $pris++;
        }
    }
    eq($pris, 6, 'serp_par_chasse = 6 : jamais plus de 6 appels pour une chasse, même si les chercheurs en demandent plus (test 3)');
    DB::table('api_usage_cles_jour')->updateOrInsert(['api_key_id' => $ka, 'jour' => date('Y-m-d')], ['provider' => 'serpapi', 'appels' => 30, 'erreurs' => 0]);   // les réservations ci-dessus sont déjà comptées sur la clé
    eq(array_column(ComptesCles::utilisables('serpapi'), 'id'), [$kb], 'clé A à son plafond du jour (30) : la clé B reste utilisable (plafond PAR CLÉ, test 4)');
    DB::table('api_keys')->where('id', $kb)->update(['mois' => date('Y-m'), 'mois_appels' => 1000]);
    eq(ComptesCles::utilisables('serpapi'), [], 'clé B à son quota du mois : plus utilisée (test 4)');
    DB::table('api_keys')->where('id', $kb)->update(['mois_appels' => 0]);
    ComptesCles::compter('serpapi', $kb, false);
    eq([(int) DB::table('api_keys')->where('id', $kb)->value('mois_appels'), (int) DB::table('api_usage_cles_jour')->where(['api_key_id' => $kb, 'jour' => date('Y-m-d')])->value('appels')], [1, 1], 'un appel compté sur la clé (jour et mois) et sur le total du service');
    Reglages::forcer(['serp_global_jour' => 0]);
    $idG = DB::table('chasses')->insertGetId(['ulid' => (string) \Illuminate\Support\Str::ulid(), 'cle' => sha1('g'), 'pays' => 'SN', 'service' => 'emploi',
        'statut' => 'en_cours', 'budget_serp' => 6, 'created_at' => now()]);
    ok(Budget::reserverSerp($idG, null) === null && Budget::epuiseAujourdhui(), 'budget global du jour atteint : aucun appel réservé (test 5)');
    Reglages::forcer(['serp_global_jour' => 300]);

    // ── client : « aucun résultat » et cache 24 h (tests 6 et 24) ──
    DB::table('api_usage_cles_jour')->delete();
    $appels = 0;
    oppFake(function ($req) use (&$appels) {
        if (str_contains($req->url(), 'account.json')) {
            return Http::response(['total_searches_left' => 500]);
        }
        $appels++;

        return str_contains($req->url(), 'rien')
            ? Http::response(['error' => "Google hasn't returned any results for this query."])
            : Http::response(['organic_results' => [['title' => 'Comptable', 'link' => 'https://emploi-exemple.sn/offre/1', 'snippet' => 'recrute']], 'search_metadata' => ['raw_html_file' => 'x']]);
    });
    $idC = DB::table('chasses')->insertGetId(['ulid' => (string) \Illuminate\Support\Str::ulid(), 'cle' => sha1('c'), 'pays' => 'SN', 'service' => 'emploi', 'statut' => 'en_cours', 'budget_serp' => 6, 'created_at' => now()]);
    $rien = SerpApiClient::chercher(Requete::google('sites_web', 'rien du tout', $ctx), $idC, 501);
    ok($rien['reponse'] === [] && $rien['erreur'] === '', '« Google n\'a rien trouvé » : réponse vide normale, pas une erreur (test 6)');
    $r1 = SerpApiClient::chercher(Requete::google('sites_web', 'comptable dakar', $ctx), $idC, 501);
    $r2 = SerpApiClient::chercher(Requete::google('sites_web', 'comptable dakar', $ctx), $idG, 501);
    ok($appels === 2 && ! $r1['cache'] && $r2['cache'] && ($r2['reponse']['organic_results'][0]['title'] ?? '') === 'Comptable', 'même formule jouée par deux chasses : un seul appel payé (cache_requetes, test 24)');
    ok(! str_contains((string) DB::table('cache_requetes')->value('reponse'), 'aaaa') && ! isset($r2['reponse']['search_metadata']), 'cache : ni clé ni métadonnées de recherche gardées');
    eq(Budget::usageUtilisateur(501, 'serp'), 2, 'appels comptés pour l\'utilisateur du jour (une personne ne vide pas le budget de tous)');

    // ── D-095 : clé refusée en pleine recherche, la suivante répond à la MÊME demande ──
    $cles = [];
    oppFake(function ($req) use (&$cles) {
        if (str_contains($req->url(), 'account.json')) {
            return Http::response(['total_searches_left' => 500]);
        }
        $cles[] = $c = substr((string) ($req->data()['api_key'] ?? ''), -4);

        return count($cles) === 1 ? Http::response(['error' => 'Your account has run out of searches.'], 429)
            : Http::response(['organic_results' => [['title' => 'Relève', 'link' => 'https://emploi-exemple.sn/offre/9', 'snippet' => 'recrute']]]);
    });
    DB::table('api_usage_cles_jour')->delete();
    $avantU = Budget::usageUtilisateur(501, 'serp');
    $rel = SerpApiClient::chercher(Requete::google('sites_web', 'plombier thies', $ctx), $idC, 501);
    ok(($rel['reponse']['organic_results'][0]['title'] ?? '') === 'Relève' && count($cles) === 2 && $cles[0] !== $cles[1], 'clé épuisée : la clé suivante prend la relève, la recherche n\'est pas perdue');
    eq(Budget::usageUtilisateur(501, 'serp') - $avantU, 1, 'relève : la personne n\'est comptée qu\'une fois');
    SerpApiClient::chercher(Requete::google('sites_web', 'macon thies', $ctx), $idC, 501);
    eq($cles[2], $cles[1], 'la clé refusée est laissée de côté ensuite');
    \Illuminate\Support\Facades\Cache::flush();
    DB::table('api_usage_cles_jour')->delete();

    // ── pipeline (tests 12, 13, correction 10) ──
    $pc = new Contexte('SN', 'emploi', 'comptable', ville: 'Dakar');
    $fb = Pipeline::traiter(new ResultatBrut('facebook', 'facebook', 'Avis de recrutement : Comptable', 'Groupe Kane recrute un comptable à Dakar. Contact : rh@groupekane.sn, date limite : 30/12/2027', 'https://www.facebook.com/groups/emploisn/posts/1', ['employeur' => 'Groupe Kane']), $pc);
    $site = Pipeline::traiter(new ResultatBrut('sites_web', 'sites_web', 'Avis de recrutement : Comptable', 'Groupe Kane recrute un comptable, poste basé à Dakar, CDI.', 'https://emploi-exemple.sn/offre/77', ['employeur' => 'Groupe Kane']), $pc);
    ok($fb['valide'] && $fb['nouvelle'] && $site['valide'] && ! $site['nouvelle'] && $site['offre_id'] === $fb['offre_id'], 'même offre vue sur Facebook et sur un site : une seule ligne (test 12)');
    $o = DB::table('job_offers')->where('id', $fb['offre_id'])->first();
    ok($o->contact_email === 'rh@groupekane.sn' && $o->date_limite === '2027-12-30' && $o->service === 'emploi' && strlen((string) $o->ulid) === 26 && (int) $o->note >= 60,
        'offre enrichie sans IA : contact, date limite, service, ULID, note ' . $o->note);
    ok(in_array('emploi-exemple.sn', [], true) || str_contains((string) $o->note_details, 'sites_web'), 'la ligne garde les canaux où l\'offre a été vue (signe d\'une vraie offre)');
    $arn = Pipeline::traiter(new ResultatBrut('facebook', 'facebook', 'Recrutement urgent agents commerciaux', 'Nous recrutons 20 agents. Frais de dossier 10 000 FCFA à payer avant l\'entretien.', 'https://www.facebook.com/groups/x/posts/9'), $pc);
    ok(! $arn['valide'] && $arn['motif'] === 'arnaque', '« frais de dossier 10 000 FCFA » : rejeté (anti-arnaque, test 13)');
    $liste = Pipeline::traiter(new ResultatBrut('sites_web', 'sites_web', '120 offres d\'emploi à Dakar', 'Toutes les offres d\'emploi du moment, recrutement, CDI, CDD', 'https://emploi-exemple.sn/offres'), $pc);
    ok(! $liste['valide'], 'page de liste (« 120 offres d\'emploi à Dakar ») : rejetée au pré-filtre');
    DB::table('job_offers')->where('id', $fb['offre_id'])->update(['statut' => 'expire']);
    Pipeline::traiter(new ResultatBrut('facebook', 'facebook', 'Avis de recrutement : Comptable', 'Groupe Kane recrute un comptable à Dakar.', 'https://www.facebook.com/groups/emploisn/posts/1', ['employeur' => 'Groupe Kane']), $pc);
    eq(DB::table('job_offers')->where('id', $fb['offre_id'])->value('statut'), 'actif', 'offre expirée qui réapparaît : réactivée (correction 10)');

    // ── planificateur : échantillonnage de Thompson (test 23) ──
    mt_srand(42);
    $gagne = 0;
    for ($i = 0; $i < 1000; $i++) {
        if (Planificateur::beta(70 + 1, 30 + 1) > Planificateur::beta(10 + 1, 90 + 1)) {
            $gagne++;
        }
    }
    ok($gagne > 950, 'Thompson : sur 1 000 tirages, la formule à 70 % de succès l\'emporte sur celle à 10 % (' . $gagne . ')');
    Formules::semer();
    ok(DB::table('formules')->where('origine', 'base')->count() >= 25, 'formules de base semées (Facebook, LinkedIn, Telegram, sites, Google Jobs ; stage et bourse)');
    $plan = Planificateur::repartir(new Contexte('BJ', 'emploi', 'comptable'), 6);
    ok(array_sum(array_map('count', $plan['plan'])) === 6 && $plan['exploration'] >= 1 && count($plan['plan']) >= 3, 'plan de 6 requêtes réparti entre plusieurs chercheurs, avec au moins une exploration (test 23)');
    ok(! isset($plan['plan']['google_jobs']) || Services::get('bourse') && ! isset(Planificateur::repartir(new Contexte('BJ', 'bourse', 'master'), 6)['plan']['google_jobs']), 'bourses : jamais Google Jobs');
    $fid = (int) DB::table('formules')->where(['chercheur' => 'facebook', 'service' => 'emploi', 'code' => 'F1'])->value('id');
    DB::table('formules')->where('id', $fid)->update(['succes' => 60, 'echecs' => 5, 'offres_par_appel' => 6]);
    $f1 = 0;
    for ($i = 0; $i < 40; $i++) {
        $p = Planificateur::repartir(new Contexte('BJ', 'emploi', 'comptable'), 1);
        $f1 += in_array($fid, $p['plan']['facebook'] ?? [], true) ? 1 : 0;
    }
    ok($f1 >= 30, 'une formule qui rapporte reçoit la requête la plupart du temps (' . $f1 . '/40)');

    // ── chasse complète simulée : offres stockées, apprentissage, état sans nom de fournisseur ──
    DB::table('api_usage_cles_jour')->delete();
    DB::table('cache_requetes')->delete();
    DB::table('usage_utilisateur_jour')->delete();
    Reglages::forcer(['ia_par_chasse' => 0]);
    oppFake(function ($req) {
        $u = urldecode($req->url());
        if (str_contains($u, 'account.json')) {
            return Http::response(['total_searches_left' => 500]);
        }
        if (str_contains($u, 'engine=google_jobs')) {
            return Http::response(['jobs_results' => [['title' => 'Comptable confirmé', 'company_name' => 'Banque Atlantique', 'location' => 'Cotonou, Bénin', 'job_id' => 'gj-77',
                'description' => 'La banque recrute un comptable confirmé, CDI, à Cotonou.', 'detected_extensions' => ['posted_at' => 'il y a 2 jours', 'schedule_type' => 'CDI'],
                'apply_options' => [['link' => 'https://www.linkedin.com/jobs/view/1'], ['link' => 'https://carrieres.banque-exemple.bj/offre/77?utm_source=google']]]]]);
        }

        return Http::response(['organic_results' => [['title' => 'Avis de recrutement : Comptable (H/F) - Cotonou', 'link' => 'https://www.facebook.com/groups/emploibenin/posts/55',
            'snippet' => 'Société Alpha recrute un comptable à Cotonou. Envoyez votre CV à jobs@alpha.bj avant le 20/01/2027.']]]);
    });
    DB::table('formules')->where(['chercheur' => 'google_jobs', 'service' => 'emploi'])->update(['succes' => 40, 'echecs' => 2, 'offres_par_appel' => 8]);
    $flow = Chasse::declencher(new Contexte('BJ', 'emploi', 'comptable', userId: 501));
    $idF = $flow['id'];
    (new \App\Jobs\Opportunites\TacheChasse($idF))->handle();
    $planF = json_decode((string) DB::table('chasses')->where('id', $idF)->value('plan'), true);
    $chs = DB::table('chasses')->where('id', $idF)->first();
    foreach (DB::table('jobs')->where('queue', 'opportunites')->get() as $job) {
        $cmd = unserialize(json_decode($job->payload, true)['data']['command']);
        if (($cmd instanceof \App\Jobs\Opportunites\TacheChercheur || $cmd instanceof \App\Jobs\Opportunites\TacheLectures) && $cmd->chasseId === $idF) {
            $cmd->handle();
        }
    }
    $chs = DB::table('chasses')->where('id', $idF)->first();
    ok($chs->statut === 'terminee' && (int) $chs->appels_serp <= 6 && (int) $chs->offres_nouvelles >= 2, 'chasse simulée : terminée, ' . $chs->appels_serp . ' appels (≤ 6), ' . $chs->offres_nouvelles . ' offres nouvelles');
    $gj = DB::table('job_offers')->where('external_id', 'gj-77')->first();
    ok($gj && $gj->lien_source === 'https://carrieres.banque-exemple.bj/offre/77' && $gj->canal === 'google_jobs', 'Google Jobs : lien vers le site de l\'employeur (pas l\'agrégateur), paramètres de suivi retirés');
    ok(DB::table('sources')->where(['canal' => 'web', 'identifiant' => 'carrieres.banque-exemple.bj', 'pays' => 'BJ'])->exists() && ! DB::table('sources')->where('identifiant', 'linkedin.com')->exists(),
        'site de l\'employeur ajouté au répertoire du pays ; agrégateur jamais inscrit (correction 4)');
    ok((float) DB::table('formules')->sum('succes') > 60 && DB::table('stats_chercheurs')->where('pays', 'BJ')->exists(), 'apprentissage : succès des formules et rendement des chercheurs mis à jour');
    $etat = Chasse::etat((string) $chs->ulid);
    $json = json_encode($etat, JSON_UNESCAPED_UNICODE);
    ok($etat['termine'] && ! preg_match('/serpapi|openrouter|google_jobs|api_key|formule/i', $json) && in_array('Facebook', $etat['canaux_fouilles'], true),
        'état de la chasse pour le navigateur : canaux en clair (« Facebook »…), aucun nom de fournisseur ni formule (§ 13.0)');

    // ── tâches planifiées : aucun appel externe (test 8) ──
    oppFake();
    \Illuminate\Support\Facades\Artisan::call('opportunites:apprendre');
    \Illuminate\Support\Facades\Artisan::call('opportunites:expirer');
    ok(count(Http::recorded()) === 0, 'opportunites:apprendre et opportunites:expirer : aucun appel externe (test 8)');
    $sch = (string) file_get_contents($root . '/routes/console.php');
    ok(str_contains($sch, "queue:work database --queue=opportunites") && str_contains($sch, "opportunites:expirer"), 'cron : file des chasses traitée chaque minute, entretien chaque nuit');

    // ── historique des recherches (demande du 19/12/2026) ──
    DB::table('recherches_historique')->delete();
    $h1 = Historique::enregistrer(501, 'Comptable', 'BJ', 'emploi', 'Cotonou', 12);
    $h2 = Historique::enregistrer(501, 'comptable ', 'BJ', 'emploi', 'Cotonou', 15);
    Historique::enregistrer(501, 'Assistant de direction', 'BJ', 'emploi');
    ok($h1 !== null && $h1 === $h2 && (int) DB::table('recherches_historique')->where('id', $h1)->value('nb_resultats') === 15, 'même recherche dans les 30 minutes : une seule ligne, mise à jour');
    eq(Historique::enregistrer(502, 'Comptable', 'BJ', 'emploi'), null, 'compte visiteur : aucune recherche enregistrée');
    eq(array_column(Historique::recentes(501), 'requete'), ['Assistant de direction', 'Comptable'], 'recherches récentes, de la plus récente à la plus ancienne, sans doublon');
    DB::table('recherches_historique')->where('id', $h1)->update(['clics' => 2]);
    eq(array_key_first(Historique::metiersPonderes(501, 'BJ')), 'comptable', 'métiers pondérés : la recherche qui a mené à des clics pèse le plus');
    $reco = \App\Services\Jobs\JobSearchEngine::recommended(501, 'BJ');
    ok(in_array('Comptable', $reco['titres'], true) && collect($reco['offers'])->contains(fn ($x) => str_contains((string) ($x['match'] ?? ''), 'D\'après vos recherches')),
        '« Pour vous » : sans CV, les offres viennent de l\'historique (« D\'après vos recherches : Comptable »)');
    eq(Historique::vider(501), 2, 'l\'utilisateur peut vider son historique');

    // ── visiteurs, sécurité, non-fuite ──
    $allowed = implode(' ', \App\Support\Visiteur::ALLOWED);
    ok(str_contains($allowed, '(recherche|detail/\d+)') && ! str_contains($allowed, 'collecte') && ! str_contains($allowed, 'recommandees'), 'visiteur : recherche dans la base seulement ; chasses et recommandations demandent un compte (correction 8)');
    $page = (string) file_get_contents($root . '/app/Legacy/user_offres_emploi.php');
    ok(str_contains($page, ".replace(/\"/g, '&quot;').replace(/'/g, '&#39;')") && str_contains($page, "!/^https:\\/\\//i.test(o.logo)"), 'page des offres : échappement de & < > " \' et logo seulement en https (correction 6, test 16)');
    ok(str_contains($page, "OPP + 'chasse/'") && str_contains($page, 'data-guest=') && ! preg_match('/serpapi|openrouter/i', $page), 'page : suit les chasses par l\'API du site ; aucun nom de fournisseur dans le JavaScript (§ 13.0)');
    $admin = (string) file_get_contents($root . '/app/Legacy/admin_api.php');
    ok(! str_contains($admin, "'reveal'") && ! method_exists(\App\Services\ApiKeyStore::class, 'reveal') && ! isset(\App\Services\ApiKeyStore::details($ka)['key']['secret']), 'administration : plus aucune action qui réaffiche une clé en clair (correction 7, test 16)');
    DB::table('job_offers')->insert(['titre' => 'Offre trop faible', 'statut' => 'actif', 'empreinte' => sha1('faible'), 'pays' => 'BJ', 'note' => 10, 'created_at' => now()]);
    DB::table('job_offers')->insert(['titre' => 'Offre sans pays', 'statut' => 'actif', 'empreinte' => sha1('sanspays'), 'pays' => null, 'created_at' => now()]);
    $titres = array_column(\App\Services\Jobs\JobSearchEngine::search('', '', 'BJ')['offers'], 'titre');
    ok(! in_array('Offre trop faible', $titres, true) && ! in_array('Offre sans pays', $titres, true), 'recherche : offre sous la note minimale cachée ; offre sans pays plus rangée d\'office au Bénin (correction 5)');
    Reglages::forcer([]);
    oppFake();
});
