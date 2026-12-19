<?php
/**
 * Détecteur d'opportunités — lot 3 : Facebook et LinkedIn (groupes appris, F3, mots déclencheurs par pays),
 * extraction par IA des publications, anti-arnaque complet (spécification § 7.1, § 7.2, § 10 ; test d'acceptation 9).
 * Chargé par tests/cv-studio/run.php après opportunites_sites.php (mêmes tables, aucun appel réseau réel).
 */

use App\Jobs\Opportunites\TacheChercheur;
use App\Services\Opportunites\Apprentissage\Declencheurs;
use App\Services\Opportunites\Chercheurs\Formules;
use App\Services\Opportunites\Chercheurs\Registre as Chercheurs;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Noyau\ResultatBrut;
use App\Services\Opportunites\Orchestration\Planificateur;
use App\Services\Opportunites\Pipeline\AntiArnaque;
use App\Services\Opportunites\Pipeline\ExtracteurIA;
use App\Services\Opportunites\Pipeline\Pipeline;
use App\Services\Opportunites\Services\Registre as Services;
use App\Services\Opportunites\Sources\Recolte;
use App\Services\Opportunites\Sources\Repertoire;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

group('Détecteur d\'opportunités — Facebook, LinkedIn, IA des publications, anti-arnaque complet (lot 3, 19/12/2026)', function () use ($root) {
    (require $root . '/database/migrations/2026_12_19_000002_opportunites_declencheurs.php')->up();
    (require $root . '/database/migrations/2026_12_19_000002_opportunites_declencheurs.php')->up();
    Reglages::forcer([]);
    oppFake();
    Formules::oublier();
    Formules::semer();
    $nouvelleChasse = function (string $pays = 'BJ', string $service = 'emploi', string $q = 'comptable', int $budget = 6) {
        return (int) DB::table('chasses')->insertGetId(['ulid' => (string) Str::ulid(), 'cle' => sha1(uniqid('', true)), 'pays' => $pays, 'service' => $service,
            'requete' => $q, 'statut' => 'en_cours', 'debut_le' => now(), 'budget_serp' => $budget, 'taches_restantes' => 1,
            'contexte' => json_encode((new Contexte($pays, $service, $q))->versTableau()), 'created_at' => now()]);
    };
    $svc = Services::get('emploi');
    $ctx = new Contexte('BJ', 'emploi', 'comptable');
    $f = fn ($ch, $code, $service = 'emploi') => DB::table('formules')->where(['chercheur' => $ch, 'service' => $service, 'code' => $code])->first();
    ok(Schema::hasTable('declencheurs_stats') && $f('facebook', 'F3') && $f('linkedin', 'L4') && $f('linkedin', 'L4')->exploration,
        'migration du lot 3 appliquée deux fois ; formules F3 (groupes appris) et L4 (entreprises, exploration) semées');

    // ── mots déclencheurs appris par pays (§ 7.1) ──
    DB::table('declencheurs_stats')->delete();   // les lots précédents ont déjà appris des mots pour le Bénin
    $mots = $svc->motsDeclencheurs('fr');
    eq(Declencheurs::choisir($svc, $ctx), array_slice($mots, 0, 3), 'sans données : les 3 premiers mots déclencheurs du service (rien ne change pour un pays nouveau)');
    $cible = $mots[5] ?? end($mots);
    for ($i = 0; $i < 6; $i++) {
        Declencheurs::noter($svc, $ctx, ucfirst($cible) . ' : comptable', 'Le cabinet ' . $cible . ' un comptable à Cotonou.', true);
        Declencheurs::noter($svc, $ctx, ucfirst($mots[0]) . ' : vendeur', 'Publication sans offre ' . $mots[0] . ' ici.', false);
    }
    $choix = Declencheurs::choisir($svc, $ctx);
    ok($choix[0] === $cible && ! in_array($mots[0], $choix, true), 'mot qui rapporte au Bénin (« ' . $cible . ' ») passe en tête ; mot qui ne rapporte rien sort des 3');
    ok(str_contains(Chercheurs::get('facebook')->requete($f('facebook', 'F1'), $ctx, $svc)->params['q'], '"' . $cible . '"')
        && Declencheurs::choisir($svc, new Contexte('CI', 'emploi', 'comptable')) === array_slice($mots, 0, 3),
        'F1 utilise les mots appris pour ce pays ; un autre pays garde les siens');
    DB::table('declencheurs_stats')->delete();

    // ── test 9 : groupe Facebook actif après 2 offres valides, F3 l'utilise à la chasse suivante ──
    DB::table('sources')->where('canal', 'facebook')->delete();
    $fb = Chercheurs::get('facebook');
    ok($fb->requete($f('facebook', 'F3'), $ctx, $svc) === null, 'sans groupe actif : F3 ne s\'applique pas (pas de requête payée pour rien)');
    $ch1 = $nouvelleChasse();
    Recolte::depuisReponse(['organic_results' => [['title' => 'Avis de recrutement : comptable', 'link' => 'https://www.facebook.com/groups/emploicotonou/posts/1',
        'snippet' => 'Le cabinet recrute un comptable']]], 'google', $ctx, $ch1);
    Recolte::offre('https://www.facebook.com/groups/emploicotonou/posts/1', $ctx, true);
    $g = DB::table('sources')->where(['canal' => 'facebook', 'identifiant' => 'groups/emploicotonou', 'pays' => 'BJ'])->first();
    ok($g && $g->statut === 'candidat', 'une offre valide : groupe inscrit comme candidat');
    Recolte::offre('https://www.facebook.com/groups/emploicotonou/posts/2', $ctx, true);
    eq(DB::table('sources')->where('id', $g->id)->value('statut'), 'actif', 'deux offres valides : le groupe passe actif (test 9)');
    $q3 = $fb->requete($f('facebook', 'F3'), $ctx, $svc);
    ok($q3 && str_contains($q3->params['q'], 'site:facebook.com/groups/emploicotonou') && str_contains($q3->params['q'], 'comptable') && $q3->sources === [(int) $g->id],
        'F3 interroge le groupe appris à la chasse suivante du même pays × service (test 9)');
    ok($fb->requete($f('facebook', 'F3'), new Contexte('SN', 'emploi', 'comptable'), $svc) === null, 'le groupe appris au Bénin n\'est pas utilisé pour le Sénégal');
    Planificateur::$alea = fn () => 0.5;
    $plan = Planificateur::repartir($ctx, 6);
    Planificateur::$alea = null;
    ok(($plan['plan']['facebook'][0] ?? 0) === (int) $f('facebook', 'F3')->id && array_sum(array_map('count', $plan['plan'])) === 6,
        'le plan de la chasse visite d\'abord les groupes appris (F3), sans dépasser le budget');

    // passage réel de F3 : rendement du groupe appris, pause après 4 passages vides
    \App\Services\ApiKeyStore::add('serpapi', 'Clé lot 3', str_repeat('c', 40) . 'CCCC', 100000, 1000);
    $offre = fn ($n) => ['title' => 'Avis de recrutement : comptable confirmé ' . $n, 'link' => 'https://www.facebook.com/groups/emploicotonou/posts/1' . $n,
        'snippet' => 'Le cabinet Alpha recrute un comptable confirmé à Cotonou. Envoyez votre CV à rh' . $n . '@alpha.bj avant le 30/01/2027.'];
    oppFake(['serpapi.com/account.json*' => Http::response(['total_searches_left' => 500]),
        'serpapi.com/search*' => Http::sequence()->push(['organic_results' => [$offre(1), $offre(2)]])->whenEmpty(Http::response(['organic_results' => []]))]);
    $ch2 = $nouvelleChasse();
    (new TacheChercheur($ch2, 'facebook', [(int) $f('facebook', 'F3')->id]))->handle();
    $g2 = DB::table('sources')->where('id', $g->id)->first();
    ok((int) $g2->requetes === 1 && (int) DB::table('chasses')->where('id', $ch2)->value('offres_nouvelles') === 2 && (int) $g2->passages_vides === 0 && (float) $g2->rendement > 0,
        'chasse avec F3 : 2 offres du groupe, passage du groupe compté et rendement appris');
    foreach ([1, 2, 3] as $i) {
        Repertoire::apresPassage((int) $g->id, 3, 0);
    }
    $g3 = DB::table('sources')->where('id', $g->id)->first();
    ok($g3->statut === 'actif' && (int) $g3->passages_vides === 3, 'groupe Facebook : encore actif après 3 passages vides');
    Repertoire::apresPassage((int) $g->id, 3, 0);
    ok(DB::table('sources')->where('id', $g->id)->value('statut') === 'pause' && $fb->requete($f('facebook', 'F3'), $ctx, $svc) === null,
        'pause après 4 passages vides (§ 7.1) ; F3 ne le visite plus jusqu\'au réexamen');

    // ── LinkedIn (§ 7.2) ──
    $l4 = Chercheurs::get('linkedin')->requete($f('linkedin', 'L4'), $ctx, $svc)->params['q'];
    ok(str_contains($l4, 'site:linkedin.com/company') && str_contains($l4, '"Bénin"'), 'L4 cherche les entreprises qui recrutent dans le pays (exploration)');
    $ch3 = $nouvelleChasse();
    Recolte::depuisReponse(['organic_results' => [['title' => 'Sonapra | Carrières', 'link' => 'https://bj.linkedin.com/company/sonapra', 'snippet' => 'Sonapra recrute : offres d\'emploi au Bénin']]],
        'google', $ctx, $ch3);
    ok(DB::table('sources_observees')->where(['canal' => 'linkedin', 'identifiant' => 'sonapra', 'pays' => 'BJ'])->exists()
        && Chercheurs::get('linkedin')->interpreter(['organic_results' => [['title' => 'Sonapra', 'link' => 'https://bj.linkedin.com/company/sonapra', 'snippet' => 'x']]],
            Chercheurs::get('linkedin')->requete($f('linkedin', 'L4'), $ctx, $svc)) === [],
        'page d\'entreprise LinkedIn : retenue comme source, jamais comme offre');

    // ── extraction par IA des publications (§ 10 étape 2) ──
    $pub = fn ($titre, $texte, $struct = []) => new ResultatBrut('facebook', 'facebook', $titre, $texte, 'https://www.facebook.com/groups/emploicotonou/posts/' . mt_rand(100, 99999), $struct);
    ok(ExtracteurIA::incomplet($pub('Avis de recrutement', 'x')) && ExtracteurIA::incomplet($pub('Comptable', 'x'))
        && ! ExtracteurIA::incomplet($pub('Comptable senior', 'x', ['employeur' => 'Alpha'])) && ExtracteurIA::incomplet($pub('On recrute !', 'x', ['employeur' => 'Alpha'])),
        'IA seulement si le poste ou l\'employeur manque');
    $lu = ExtracteurIA::lire('```json' . "\n" . '[{"index":0,"poste":"Comptable principal","employeur":"<b>Alpha</b>","ville":"https://x.bj","date_limite":"2027-02-30","est_une_offre":true},'
        . '{"index":1,"poste":"Chauffeur","employeur":"Beta SA","ville":"Porto-Novo","date_limite":"2027-01-31","est_une_offre":false},{"index":7,"poste":"X"},{"index":"0","poste":"Y"}]' . "\n```", 2);
    eq($lu, [0 => ['poste' => 'Comptable principal', 'employeur' => null, 'lieu' => null, 'date_limite' => null, 'est_une_offre' => true],
        1 => ['poste' => 'Chauffeur', 'employeur' => 'Beta SA', 'lieu' => 'Porto-Novo', 'date_limite' => '2027-01-31', 'est_une_offre' => false]],
        'réponse de l\'IA validée : HTML, URL et date impossible rejetés, index inconnus ignorés (test 17)');
    config(['portfoliohub.openrouter.key' => 'cle-de-test', 'portfoliohub.openrouter.url' => 'https://openrouter.ai/api/v1/chat/completions']);
    $iaRep = json_encode([['index' => 0, 'poste' => 'Comptable principal', 'employeur' => 'Cabinet Alpha', 'ville' => 'Cotonou', 'date_limite' => '2027-02-15', 'est_une_offre' => true],
        ['index' => 1, 'poste' => null, 'employeur' => null, 'ville' => null, 'date_limite' => null, 'est_une_offre' => false]]);
    oppFake(['openrouter.ai/*' => Http::response(['choices' => [['message' => ['content' => $iaRep]]]])]);
    $chI = $nouvelleChasse();
    $lot = [$pub('Avis de recrutement', 'Le Cabinet Alpha recrute un comptable principal pour Cotonou. Dossier avant le 15 février 2027 : rh@alpha.bj.'),
        $pub('Avis de recrutement', 'Je cherche un emploi de comptable, voici mon CV, contactez-moi au 97 00 00 00, recrutement souhaité.'),
        $pub('Comptable senior', 'Le Cabinet Gamma recrute un comptable senior.', ['employeur' => 'Cabinet Gamma'])];
    $lot = ExtracteurIA::completer($lot, $chI);
    $envoi = collect(Http::recorded())->filter(fn ($p) => str_contains($p[0]->url(), 'openrouter'));
    ok($envoi->count() === 1 && substr_count((string) $envoi->first()[0]->body(), 'post index') === 2 && (int) DB::table('chasses')->where('id', $chI)->value('appels_ia') === 1,
        'un seul appel d\'IA pour le lot (2 publications incomplètes), compté dans le budget de la chasse');
    $p0 = Pipeline::traiter($lot[0], $ctx, $chI);
    $o0 = DB::table('job_offers')->where('id', $p0['offre_id'])->first();
    ok($p0['valide'] && $o0->titre === 'Comptable principal' && $o0->employeur === 'Cabinet Alpha' && $o0->date_limite === '2027-02-15',
        'publication complétée par l\'IA : poste, employeur et date limite enregistrés');
    eq(Pipeline::traiter($lot[1], $ctx, $chI)['motif'], 'pas_une_offre', 'publication qui n\'est pas une offre (demandeur d\'emploi) : rejetée');
    Reglages::forcer(['ia_par_chasse' => 0]);
    oppFake();
    ExtracteurIA::completer([$pub('Avis de recrutement', 'Le cabinet Delta recrute un comptable.')], $nouvelleChasse());
    ok(count(Http::recorded()) === 0, 'budget d\'IA de la chasse épuisé : aucun appel, la publication passe sans IA');
    Reglages::forcer([]);

    // ── anti-arnaque complet (§ 10 étape 5) ──
    $sc = fn ($t, $x, ...$a) => AntiArnaque::evaluer($t, $x, ...$a);
    $s1 = $sc('Agent de saisie', 'Salaire : 1 200 000 FCFA par mois. Aucun prérequis, commencez demain.', null, null);
    $s2 = $sc('Comptable', 'Salaire : 1 200 000 FCFA par mois. Licence en comptabilité et 5 ans d\'expérience exigés.', 'Brasserie', null);
    $s3 = $sc('Agent', 'Rémunération 40 000 FCFA par jour, aucun prérequis.', null, null);
    $s4 = $sc('Agent', 'Rémunération 20 000 FCFA par jour, aucun prérequis.', null, null);
    ok(in_array('salaire', $s1['signaux'], true) && ! in_array('salaire', $s2['signaux'], true) && in_array('salaire', $s3['signaux'], true) && ! in_array('salaire', $s4['signaux'], true),
        'salaire très au-dessus de l\'usage local sans qualification : +20 (montant par jour ramené au mois)');
    $base = $sc('Comptable', 'Le cabinet recrute un comptable.', 'Cabinet', null)['score'];
    ok($sc('Comptable', 'Le cabinet recrute un comptable.', 'Cabinet', null, 10)['score'] === $base + 15
        && in_array('employeur_confirme', $sc('Comptable', 'Frais de dossier obligatoires.', 'Cabinet', null, null, true)['signaux'], true)
        && $sc('Comptable', 'Frais de dossier obligatoires.', 'Cabinet', null, null, true)['score'] === $sc('Comptable', 'Frais de dossier obligatoires.', 'Cabinet', null)['score'] - 20,
        'source peu fiable (< 20) : +15 ; employeur retrouvé sur un autre canal : -20');
    ok($sc('Assistant', 'Frais de dossier : 10 000 FCFA à payer par Mobile Money.', null, null)['score'] >= 60, 'frais de dossier avec montant : toujours rejeté (test 13)');
    DB::table('job_offers')->insert(['titre' => 'Chauffeur', 'employeur' => 'Brasserie Omega', 'pays' => 'BJ', 'canal' => 'google_jobs', 'statut' => 'actif',
        'empreinte' => sha1('omega1'), 'empreinte_contenu' => sha1('omega1c'), 'created_at' => now(), 'updated_at' => now()]);
    ok(AntiArnaque::employeurAilleurs('Brasserie Omega', 'BJ', 'facebook') && ! AntiArnaque::employeurAilleurs('Brasserie Omega', 'BJ', 'google_jobs')
        && ! AntiArnaque::employeurAilleurs('Brasserie Omega', 'SN', 'facebook'), 'employeur retrouvé : autre canal, même pays');
    $idPeu = Repertoire::inscrire(['canal' => 'web', 'identifiant' => 'douteux-jobs.bj', 'url' => 'https://douteux-jobs.bj/', 'type' => 'job_board'], 'BJ', 'emploi', 'decouverte');
    DB::table('sources')->where('id', $idPeu)->update(['fiabilite' => 10]);
    $pd = Pipeline::traiter(new ResultatBrut('sites_web', 'sites_web', 'Comptable (H/F) — Cabinet Zeta', 'Le cabinet Zeta recrute un comptable à Cotonou, CDI.',
        'https://douteux-jobs.bj/offre/1'), $ctx);
    $od = DB::table('job_offers')->where('id', $pd['offre_id'])->first();
    ok(str_contains((string) $od->note_details, 'source_faible') && (int) json_decode((string) $od->note_details, true)['fiabilite'] === 2,
        'fiabilité de la source utilisée par l\'anti-arnaque et la note');

    // ── même offre sur 3 canaux : +5, meilleure version gardée (§ 10 étape 4) ──
    $r = fn ($canal, $url, $texte) => new ResultatBrut($canal, $canal, 'Avis de recrutement : comptable unique', $texte, $url, ['employeur' => 'Cabinet Unique']);
    $pa = Pipeline::traiter($r('facebook', 'https://www.facebook.com/groups/x/posts/77', 'Le Cabinet Unique recrute un comptable à Cotonou.'), $ctx);
    $noteA = (int) DB::table('job_offers')->where('id', $pa['offre_id'])->value('note');
    Pipeline::traiter($r('linkedin', 'https://www.linkedin.com/posts/unique-77', 'Le Cabinet Unique recrute un comptable. Contact : rh@unique.bj'), $ctx);
    Pipeline::traiter($r('telegram', 'https://t.me/s/emploisbj/77', 'Le Cabinet Unique recrute un comptable à Cotonou.'), $ctx);
    Pipeline::traiter($r('x', 'https://x.com/emploibj/status/77', 'Le Cabinet Unique recrute un comptable.'), $ctx);
    $ou = DB::table('job_offers')->where('id', $pa['offre_id'])->first();
    ok(DB::table('job_offers')->where('employeur', 'Cabinet Unique')->count() === 1 && (int) $ou->note === min(100, $noteA + 5) && $ou->contact_email === 'rh@unique.bj',
        'même offre vue sur 4 canaux : une seule ligne, +5 une seule fois, contact de la meilleure version gardé (test 12)');

    Reglages::forcer([]);
    oppFake();
});
