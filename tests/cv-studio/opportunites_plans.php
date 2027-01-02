<?php
/**
 * Corrections restantes du détecteur et outils / droits des plans (D-047, 19/12/2026) :
 * actualité des offres, médias WhatsApp, pont QR, sous-onglets de l'administration, référentiel des intitulés et tendances,
 * menu « Mes outils » / « Aide », droits des plans d'abonnement (IA, lettres, traductions, offres d'emploi).
 * Chargé par tests/cv-studio/run.php après opportunites_relation.php (mêmes tables, aucun appel réseau).
 */

use App\Http\Middleware\PlanDroit;
use App\Models\User;
use App\Services\Billing\PlanDroits;
use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Administration\Sections;
use App\Services\Opportunites\Chercheurs\Registre;
use App\Services\Opportunites\Classement\Intitules;
use App\Services\Opportunites\Classement\Tendances;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\WhatsApp\Medias;
use App\Services\Opportunites\WhatsApp\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

group('Détecteur — actualité des offres, médias, administration, intitulés (D-047, 19/12/2026)', function () {
    Reglages::forcer([]);
    $root = dirname(__DIR__, 2);

    // ── Actualité : une offre sans date limite trop ancienne, ou à date limite passée, n'est plus montrée ──
    $base = ['source' => 'test', 'pays' => 'BJ', 'description' => 'x', 'statut' => 'actif', 'service' => 'emploi'];
    $cols = array_flip(Schema::getColumnListing('job_offers'));
    $mk = function (array $a) use ($base, $cols) {
        return DB::table('job_offers')->insertGetId(array_intersect_key($a + $base + ['empreinte' => sha1(uniqid('', true)), 'created_at' => now(), 'updated_at' => now()], $cols));
    };
    $recente = $mk(['titre' => 'Actu récente', 'url' => 'https://ex.test/a1', 'date_publication' => date('Y-m-d', strtotime('-5 days'))]);
    $vieille = $mk(['titre' => 'Actu vieille', 'url' => 'https://ex.test/a2', 'date_publication' => date('Y-m-d', strtotime('-200 days')), 'created_at' => now()->subDays(200)]);
    $echue = $mk(['titre' => 'Actu échue', 'url' => 'https://ex.test/a3', 'date_publication' => date('Y-m-d', strtotime('-3 days')), 'date_limite' => date('Y-m-d', strtotime('-1 day'))]);
    $future = $mk(['titre' => 'Actu ouverte', 'url' => 'https://ex.test/a4', 'date_publication' => date('Y-m-d', strtotime('-300 days')), 'date_limite' => date('Y-m-d', strtotime('+10 days'))]);
    $qb = DB::table('job_offers as o')->whereIn('o.id', [$recente, $vieille, $echue, $future]);
    JobSearchEngine::filtreActualite($qb);
    $vus = $qb->pluck('o.id')->map(fn ($i) => (int) $i)->sort()->values()->all();
    eq($vus, [$recente, $future], 'actualité : seules les offres récentes ou à date limite non dépassée restent');
    Reglages::forcer(['duree_vie_offre_jours' => 2]);
    eq(JobSearchEngine::limiteActualite(), date('Y-m-d', strtotime('-7 days')), 'actualité : durée de vie jamais inférieure à 7 jours');
    Reglages::forcer([]);
    DB::table('job_offers')->whereIn('id', [$recente, $vieille, $echue, $future])->delete();

    // ── Médias WhatsApp : type réel lu dans les octets, jamais d'après le nom ──
    $png = "\x89PNG\r\n\x1a\n" . str_repeat("\0", 20);
    eq(Medias::typeReel($png), 'image/png', 'médias : PNG reconnu à ses octets');
    eq(Medias::typeReel('%PDF-1.4 bla'), 'application/pdf', 'médias : PDF reconnu à ses octets');
    eq(Medias::typeReel('<?php echo 1;'), null, 'médias : un script déguisé est refusé');
    ok(Medias::enregistrer('<html>pas une image</html>', 'image/jpeg') === null, 'médias : type annoncé ignoré, contenu refusé');
    $rel = Medias::enregistrer($png);
    ok(is_string($rel) && preg_match('#^whatsapp/\d{6}/[0-9a-f]{64}\.png$#', $rel) === 1, 'médias : rangé sous un nom tiré de son empreinte');
    if (is_string($rel)) {
        @unlink(storage_path('app/' . $rel));
    }

    // ── Pont QR : seule une image PNG en data URL est gardée ──
    if (Schema::hasTable('whatsapp_etat')) {
        WhatsApp::majEtat(['etat' => 'qr', 'qr_image' => 'data:image/png;base64,iVBORw0KGgo=']);
        ok(str_starts_with((string) DB::table('whatsapp_etat')->value('qr_courant'), 'data:image/png;base64,'), 'pont : code QR (image PNG) enregistré');
        WhatsApp::majEtat(['etat' => 'qr', 'qr_image' => 'javascript:alert(1)']);
        ok(DB::table('whatsapp_etat')->value('qr_courant') === null, 'pont : tout autre contenu de QR est refusé');
        WhatsApp::majEtat(['etat' => 'deconnecte']);
        WhatsApp::commandePont('deconnecter');
        eq(WhatsApp::commandePont(), 'deconnecter', 'pont : la commande est lue une fois…');
        eq(WhatsApp::commandePont(), null, '… puis effacée');
    }

    // ── Sous-onglets de l'administration ──
    foreach (Sections::NOMS as $nom) {
        $d = Sections::donnees($nom);
        ok(isset($d['titre'], $d['colonnes'], $d['lignes']) && is_array($d['lignes']), 'administration : sous-onglet « ' . $nom . ' » se charge');
    }
    $cle = (string) array_key_first(Registre::tous());
    ok(Sections::agir('chercheurCouper', ['cle' => $cle, 'pays' => 'BJ'])['ok'] ?? false, 'administration : chercheur coupé pour un pays');
    ok(Sections::coupe($cle, 'BJ') && ! Sections::coupe($cle, 'SN'), 'administration : coupure limitée à ce pays');
    Sections::agir('chercheurCouper', ['cle' => $cle, 'pays' => 'BJ']);
    ok(! Sections::coupe($cle, 'BJ'), 'administration : chercheur rétabli');
    ok(! (Sections::agir('chercheurCouper', ['cle' => 'inconnu', 'pays' => ''])['ok'] ?? true), 'administration : chercheur inconnu refusé');
    ok(! (Sections::agir('reglage', ['cle' => 'pas_un_reglage', 'valeur' => '1'])['ok'] ?? true), 'administration : réglage inconnu refusé');

    // ── Référentiel des intitulés et tendances ──
    (require $root . '/database/migrations/2026_12_19_000005_opportunites_intitules.php')->up();
    (require $root . '/database/migrations/2026_12_19_000005_opportunites_intitules.php')->up();
    ok(Schema::hasTable('intitules') && Schema::hasTable('intitules_observes') && Schema::hasTable('tendances') && Schema::hasColumn('job_offers', 'intitule_id'),
        'intitulés : migration appliquée deux fois sans erreur');
    Intitules::semer();
    $n = DB::table('intitules')->count();
    Intitules::semer();
    eq(DB::table('intitules')->count(), $n, 'intitulés : semis idempotent');
    Intitules::oublierCache();
    $ch = Intitules::trouver('Chauffeur poids lourd (H/F) – Cotonou');
    ok($ch !== null && stripos((string) Intitules::libelle($ch), 'chauffeur') !== false, 'intitulés : « Chauffeur poids lourd » rattaché au métier Chauffeur');
    eq(Intitules::trouver('Zzz inconnu qwerty'), null, 'intitulés : titre inconnu non rattaché');
    eq(Intitules::cle('Assistant(e) logistique H/F (Dakar)'), Intitules::cle('assistant logistique'), 'intitulés : clé sans genre, lieu ni casse');
    $ids = [];
    foreach (['A', 'B', 'C', 'D', 'E'] as $i => $emp) {
        Intitules::observer('Opérateur drone agricole', 'BJ', 'Employeur ' . $emp, 'source' . ($i % 2));
    }
    ok(Intitules::apprendre() >= 1 && DB::table('intitules')->where('statut', 'candidat')->exists(), 'intitulés : métier nouveau vu chez plusieurs employeurs → candidat à valider');
    $cand = (int) DB::table('intitules')->where('statut', 'candidat')->value('id');
    ok(Intitules::decider($cand, 'valider') && DB::table('intitules')->where('id', $cand)->value('statut') === 'actif', 'intitulés : candidat validé par l\'administrateur');
    $o = $mk(['titre' => 'Chauffeur livreur', 'url' => 'https://ex.test/t1', 'date_publication' => date('Y-m-d')]);
    Intitules::classerOffre($o, 'Chauffeur livreur', 'BJ');
    ok((int) DB::table('job_offers')->where('id', $o)->value('intitule_id') > 0, 'intitulés : offre rattachée à son métier');
    ok(Tendances::calculer() >= 1, 'tendances : calcul hebdomadaire');
    $top = Tendances::quiRecrutent('BJ');
    ok(is_array($top) && $top !== [] && isset($top[0]['intitule'], $top[0]['offres']), 'tendances : « métiers qui recrutent le plus » du pays');
    DB::table('job_offers')->where('id', $o)->delete();
});

group('Outils de la barre du haut et droits des plans d\'abonnement (D-047, 19/12/2026)', function () {
    $root = dirname(__DIR__, 2);

    // ── Menu : « Mes outils » / « Aide » (ordinateur) ──
    $ctx = \App\Support\Ui\UserNav::context([], '/utilisateur/cv');
    $outils = array_column($ctx['outils'], 'key');
    $espace = array_column($ctx['espace'], 'key');
    eq($espace, ['portfolios', 'cv', 'offres', 'lettre'], 'menu : les 4 entrées de l\'espace de travail restent dans la barre latérale');
    ok(in_array('dashboard', $outils, true) && in_array('support', $outils, true) && ! in_array('parametres', $outils, true) && ! in_array('cv', $outils, true),
        'menu : le reste passe dans « Mes outils », Paramètres reste dans la barre latérale');
    ok(array_filter($ctx['aide'], fn ($a) => str_contains($a['href'], '/utilisateur/support')) !== [], 'menu : « Aide » mène à l\'aide et au support');
    ok(array_filter($ctx['aide'], fn ($a) => $a['externe'] && ! str_starts_with($a['href'], 'https://')) === [], 'menu : lien externe d\'aide seulement en https');
    $sb = file_get_contents($root . '/resources/views/user/partials/sidebar.php');
    ok(str_contains($sb, 'id="phtModele"') && str_contains($sb, "querySelector('.topbar-right')"), 'menu : « Mes outils » et « Aide » posés dans la barre du haut de chaque page');
    $css = file_get_contents($root . '/public/css/ph-sidebar.css');
    ok(str_contains($css, '.pht { display: none; }') && str_contains($css, '@media (min-width: 1025px)'), 'menu : boutons du haut sur ordinateur seulement');

    // ── Droits des plans ──
    if (! Schema::hasTable('abonnements')) {
        Schema::create('abonnements', function ($t) {
            $t->increments('id'); $t->string('nom'); $t->decimal('prix', 10, 2)->default(0); $t->string('devise')->default('XOF'); $t->integer('duree_jours')->default(0);
            $t->integer('nombre_portfolios_max')->default(0); $t->integer('nombre_cv_max')->default(0); $t->integer('nb_tentatives_modification')->default(0);
            $t->decimal('prix_creation_portfolio', 10, 2)->default(0); $t->decimal('prix_creation_cv', 10, 2)->default(0);
        });
    }
    DB::table('abonnements')->insert([['id' => 91, 'nom' => 'Découverte', 'prix' => 0], ['id' => 92, 'nom' => 'Pro', 'prix' => 9000]]);
    $mig = require $root . '/database/migrations/2026_12_19_000006_abonnements_droits.php';
    $mig->up();
    $mig->up();
    ok(Schema::hasColumn('abonnements', 'ia_active') && Schema::hasColumn('abonnements', 'prix_traduction') && Schema::hasTable('usage_plan'), 'plans : migration des droits idempotente');
    ok(! (bool) DB::table('abonnements')->where('id', 91)->value('offres_temps_reel') && (bool) DB::table('abonnements')->where('id', 92)->value('offres_temps_reel'),
        'plans : plan gratuit sans recherche en direct, plan payant avec');
    ok((bool) DB::table('abonnements')->where('id', 91)->value('ia_active'), 'plans : l\'IA reste active par défaut (comportement inchangé)');

    $u = static function (int $id, int $plan) { $x = new User(); $x->forceFill(['id' => $id, 'plan' => $plan, 'plan_end_date' => null]); $x->exists = true; return $x; };
    $gratuit = $u(9101, 91);
    $pro = $u(9102, 92);
    ok(PlanDroits::verifier($gratuit, 'offres_temps_reel')['ok'] === false && PlanDroits::verifier($pro, 'offres_temps_reel')['ok'], 'plans : chasses refusées au plan gratuit, permises au payant');
    ok(PlanDroits::verifier($gratuit, 'offres_alertes')['ok'] === false, 'plans : alertes refusées au plan gratuit');

    DB::table('abonnements')->where('id', 91)->update(['ia_active' => 0]);
    ok(! PlanDroits::verifier($gratuit, 'ia')['ok'] && ! PlanDroits::verifier($gratuit, 'texte_ia')['ok'] && PlanDroits::verifier($gratuit, 'traduction')['ok'],
        'plans : « suggestions et analyse » décoché ne ferme pas les traductions, qui ont leur propre réglage (D-144)');
    ok(PlanDroits::pourInterface($gratuit)['ia'] === false, 'plans : l\'interface reçoit l\'ordre de masquer les boutons IA');
    $sb = file_get_contents($root . '/resources/views/user/partials/sidebar.php');
    ok(str_contains($sb, "classList.add('ph-sans-ia')") && str_contains(file_get_contents($root . '/public/css/ph-sidebar.css'), 'html.ph-sans-ia .cv-rte-action') && str_contains(file_get_contents($root . '/public/css/ph-sidebar.css'), 'html.ph-sans-lettre #leAiGroup'), 'plans : boutons IA masqués partout (classe ph-sans-ia)');
    ok(str_contains(file_get_contents($root . '/app/Support/Cv/CvStudioBoot.php'), "PlanDroits::pour("), 'plans : l\'assistant IA du CV suit le plan');

    DB::table('abonnements')->where('id', 92)->update(['traductions_mois' => 2, 'prix_traduction' => 500]);
    DB::table('usage_plan')->where('user_id', 9102)->delete();
    eq(PlanDroits::reste($pro, 'traduction'), 2, 'plans : quota de traductions du mois');
    $mw = new PlanDroit();
    $req = Request::create('/api/utilisateur/cv/ai/translate', 'POST');
    $req->setUserResolver(fn () => $pro);
    $okRep = fn () => response()->json(['success' => true]);
    $mw->handle($req, $okRep, 'traduction');
    $mw->handle($req, fn () => response()->json(['success' => false], 503), 'traduction');
    eq(PlanDroits::reste($pro, 'traduction'), 1, 'plans : seule une traduction réussie est comptée');
    $mw->handle($req, $okRep, 'traduction');
    $refus = $mw->handle($req, $okRep, 'traduction');
    $j = json_decode($refus->getContent(), true);
    ok($refus->getStatusCode() === 403 && ! empty($j['plan_limite']) && str_contains($j['message'], 'Vous avez utilisé toutes vos'), 'plans : quota épuisé → refus expliqué (achat à l\'unité : groupe D-144)');

    if (! Schema::hasTable('lettres')) {
        Schema::create('lettres', function ($t) { $t->increments('id'); $t->integer('user_id'); });
    }
    DB::table('abonnements')->where('id', 92)->update(['lettres_max' => 1]);
    DB::table('lettres')->where('user_id', 9102)->delete();
    ok(PlanDroits::verifier($pro, 'lettre_creation')['ok'], 'plans : création de lettre permise sous la limite');
    DB::table('lettres')->insert(['user_id' => 9102]);
    ok(! PlanDroits::verifier($pro, 'lettre_creation')['ok'], 'plans : limite de lettres du plan atteinte');

    // enregistrement depuis l'administration (vide = illimité, cases à cocher en booléens)
    PlanDroits::enregistrer(DB::connection()->getPdo(), 92, ['ia_active' => false, 'lettres_max' => '', 'traductions_mois' => '3', 'prix_traduction' => '750', 'inconnu' => 1]);
    $p = DB::table('abonnements')->where('id', 92)->first();
    ok((int) $p->ia_active === 0 && $p->lettres_max === null && (int) $p->traductions_mois === 3 && (float) $p->prix_traduction === 750.0, 'plans : droits enregistrés depuis le formulaire d\'administration');

    $routes = file_get_contents($root . '/routes/web.php');
    foreach (["'translate'])->middleware(['plan.droit:traduction'", "'suggest'])->middleware(['plan.droit:texte_ia'", "'adapt'])->middleware(['plan.droit:adaptation'", "'generate'])->middleware(['plan.droit:lettre_ia'",
        "'rewrite'])->middleware(['plan.droit:lettre_ia'", "'create'])->middleware(['une.a.la.fois:lettre', 'plan.droit:lettre_creation'", "'collect'])->middleware(['plan.droit:offres_temps_reel'",
        "'plus'])->middleware(['plan.droit:offres_temps_reel'", "'pub_api_ai_extract')->middleware(['plan.droit:import_ia'"] as $frag) {
        ok(str_contains($routes, $frag), 'plans : route protégée — ' . explode("'", $frag)[1]);
    }
    PlanDroits::oublier();
    ok(! PlanDroits::alertesPermises(9101), 'plans : les alertes ne sont pas créées pour un plan sans alertes');
    DB::table('abonnements')->whereIn('id', [91, 92])->delete();
    DB::table('usage_plan')->whereIn('user_id', [9101, 9102])->delete();
    PlanDroits::oublier();
});
