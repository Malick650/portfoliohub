<?php
/**
 * Détecteur d'opportunités — lot 4 : chaînes Telegram lues gratuitement (t.me/s), X / Instagram / TikTok en exploration,
 * éclaireur IA (spécification § 7.3, § 7.4, § 8.2, § 7.9.8 ; test d'acceptation 10).
 * Chargé par tests/cv-studio/run.php après opportunites_reseaux.php (mêmes tables, aucun appel réseau réel).
 */

use App\Jobs\Opportunites\TacheEclaireur;
use App\Jobs\Opportunites\TacheLectures;
use App\Services\Opportunites\Chercheurs\Registre as Chercheurs;
use App\Services\Opportunites\Chercheurs\Telegram\LectureTelegram;
use App\Services\Opportunites\Eclaireur\Eclaireur;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\LecteurWeb;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Sources\Repertoire;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

group('Détecteur d\'opportunités — Telegram lu gratuitement, autres réseaux, éclaireur (lot 4, 19/12/2026)', function () {
    Reglages::forcer([]);
    config(['opportunites.lecture_delai_ms' => 0]);
    LecteurWeb::$resolveur = fn (string $h) => ['93.184.216.34'];
    LecteurWeb::oublier();
    oppFake();
    $nouvelleChasse = function (string $pays = 'BJ', string $service = 'emploi', string $q = 'comptable', int $palier = 1) {
        $c = new Contexte($pays, $service, $q);
        $c->palier = $palier;

        return (int) DB::table('chasses')->insertGetId(['ulid' => (string) Str::ulid(), 'cle' => sha1(uniqid('', true)), 'pays' => $pays, 'service' => $service,
            'requete' => $q, 'palier' => $palier, 'statut' => 'en_cours', 'debut_le' => now(), 'budget_serp' => 6, 'taches_restantes' => 1,
            'contexte' => json_encode($c->versTableau()), 'created_at' => now()]);
    };
    $ctx = new Contexte('BJ', 'emploi', 'comptable');

    // ── page t.me/s simulée ──
    $msg = fn (int $id, string $texte, string $date) => '<div class="tgme_widget_message_wrap"><div class="tgme_widget_message text_not_supported_wrap js-widget_message" data-post="emploisbenin/' . $id . '">'
        . '<div class="tgme_widget_message_bubble"><div class="tgme_widget_message_text js-message_text" dir="auto">' . $texte . '</div>'
        . '<div class="tgme_widget_message_footer"><a class="tgme_widget_message_date" href="https://t.me/emploisbenin/' . $id . '"><time datetime="' . $date . 'T09:15:00+00:00" class="time">09:15</time></a></div>'
        . '</div></div></div>';
    $jour = fn (int $n) => date('Y-m-d', strtotime('-' . $n . ' days'));
    $page = '<html><body><section class="tgme_channel_history">'
        . $msg(101, '📌 <b>AVIS DE RECRUTEMENT</b><br>Le Cabinet Alpha recrute un comptable confirmé à Cotonou.<br>Dossier : rh@alpha.bj avant le 31/01/2027.', $jour(20))
        . $msg(102, '🔴 <b>Avis de recrutement : comptable</b><br>La société Beta recrute un comptable (CDI) à Cotonou. Candidature : rh@beta.bj avant le 15/02/2027. '
            . 'Voir aussi <a href="https://www.nouveau-site-emploi.bj/offres">nos offres</a>.', $jour(2))
        . $msg(103, '<b>Offre d\'emploi : aide-comptable</b><br>L\'ONG Gamma recrute un aide-comptable à Parakou. Envoyez votre CV à recrutement@gamma.org avant le 20/02/2027.', $jour(1))
        . $msg(104, 'Bonne journée à tous 🙏', $jour(1))
        . '</section></body></html>';
    $m = LectureTelegram::messages($page, 'emploisbenin');
    ok(count($m) === 4 && $m[1]['url'] === 'https://t.me/emploisbenin/102' && $m[1]['date'] === $jour(2) && str_contains($m[1]['texte'], "comptable\nLa société Beta")
        && $m[1]['liens'] === ['https://www.nouveau-site-emploi.bj/offres'], 'page t.me/s : texte (retours à la ligne gardés), date, lien du message et liens cités');
    eq(LectureTelegram::titre("📌 AVIS DE RECRUTEMENT\nLe cabinet recrute"), 'AVIS DE RECRUTEMENT', 'titre d\'un message : première ligne utile, sans émojis');

    // ── test 10 : une chaîne active lue gratuitement donne des offres sans appel payant ──
    DB::table('sources')->where('canal', 'telegram')->delete();
    $idT = Repertoire::inscrire(['canal' => 'telegram', 'identifiant' => 'emploisbenin', 'url' => 'https://t.me/s/emploisbenin', 'type' => 'chaine'], 'BJ', 'emploi', 'decouverte');
    DB::table('sources')->where('pays', 'BJ')->where('canal', 'web')->update(['lecture_directe' => false, 'config_lecture' => null]);
    DB::table('sources')->where('pays', 'BJ')->where('type', 'ats')->update(['statut' => 'rejete']);
    oppFake(['https://t.me/robots.txt' => Http::response("User-agent: *\nDisallow: /share\n", 200), 'https://t.me/s/emploisbenin' => Http::response($page, 200), '*' => Http::response('', 404)]);
    ok(TacheLectures::aFaire($ctx), 'une chaîne Telegram connue : la chasse lance ses lectures gratuites');
    $chT = $nouvelleChasse();
    (new TacheLectures($chT))->handle();
    $ch = DB::table('chasses')->where('id', $chT)->first();
    $sT = DB::table('sources')->where('id', $idT)->first();
    ok((int) $ch->offres_nouvelles === 2 && (int) $ch->appels_serp === 0 && ! collect(Http::recorded())->contains(fn ($p) => str_contains($p[0]->url(), 'serpapi')),
        't.me/s/<nom> simulée : 2 offres, aucun appel payant (test 10)');
    ok(DB::table('job_offers')->where('lien_source', 'https://t.me/emploisbenin/102')->value('contact_email') === 'rh@beta.bj'
        && ! DB::table('job_offers')->where('lien_source', 'https://t.me/emploisbenin/101')->exists(),
        'message vieux de 20 jours ignoré (14 jours au palier 1) ; contact extrait sans IA');
    ok($sT->statut === 'actif' && (int) $sT->offres_valides === 2, 'chaîne candidate : active après une lecture qui donne 2 offres valides (§ 7.3)');
    ok(DB::table('sources_observees')->where(['identifiant' => 'nouveau-site-emploi.bj', 'vue_par' => 'page'])->exists()
        || DB::table('sources_observees')->where('identifiant', 'nouveau-site-emploi.bj')->exists(), 'site cité dans un message : récolté comme source observée');
    DB::table('job_offers')->where('lien_source', 'like', 'https://t.me/emploisbenin/%')->delete();
    $chT3 = $nouvelleChasse('BJ', 'emploi', 'comptable', 3);
    (new TacheLectures($chT3))->handle();
    ok(DB::table('job_offers')->where('lien_source', 'https://t.me/emploisbenin/101')->exists(), 'palier 3 : les messages des 30 derniers jours sont gardés');
    DB::table('cache_requetes')->delete();   // règles robots.txt gardées en base : on les oublie pour ce cas
    oppFake(['https://t.me/robots.txt' => Http::response("User-agent: *\nDisallow: /\n", 200), '*' => Http::response('', 404)]);
    LecteurWeb::oublier();
    ok(LectureTelegram::lire('emploisbenin', $ctx) === null && ! collect(Http::recorded())->contains(fn ($p) => str_contains($p[0]->url(), '/s/emploisbenin')),
        'robots.txt qui interdit la lecture : la chaîne n\'est pas lue');
    LecteurWeb::oublier();
    ok(LectureTelegram::lire('x<y>', $ctx) === null, 'nom de chaîne invalide : rien n\'est lu');

    // ── X, Instagram, TikTok (§ 7.4) ──
    $x = Chercheurs::get('x');
    ok(abs($x->aPriori() - 0.2) < 0.001 && $x->sait($ctx), 'X : rendement de départ 0,2 (exploration seulement)');
    DB::table('stats_chercheurs')->updateOrInsert(['chercheur' => 'x', 'pays' => 'BJ', 'service' => 'emploi', 'famille' => ''],
        ['appels' => 10, 'offres_valides' => 0, 'rendement' => 0, 'maj_le' => now()]);
    ok(! $x->sait($ctx) && $x->sait(new Contexte('SN', 'emploi', 'comptable')), 'X : 10 requêtes sans offre au Bénin → plus essayé au Bénin (30 jours), toujours ailleurs');
    DB::table('stats_chercheurs')->where(['chercheur' => 'x', 'pays' => 'BJ'])->update(['maj_le' => now()->subDays(31)]);
    ok($x->sait($ctx), 'X : réessayé après 30 jours');
    DB::table('stats_chercheurs')->where(['chercheur' => 'x', 'pays' => 'BJ'])->delete();

    // ── éclaireur (§ 8.2) ──
    $rep = ['sources' => [
        ['canal' => 'web', 'identifiant' => 'emploi-local.bj', 'url' => 'https://www.emploi-local.bj/', 'type' => 'job_board'],
        ['canal' => 'telegram', 'identifiant' => 'jobsbenin229', 'url' => 'https://t.me/jobsbenin229', 'type' => 'chaine'],
        ['canal' => 'facebook', 'identifiant' => 'groupe', 'url' => 'https://www.facebook.com/groups/recrutementbenin', 'type' => 'groupe'],
        ['canal' => 'telegram', 'identifiant' => 'mensonge', 'url' => 'https://www.site-normal.bj/', 'type' => 'chaine'],
        ['canal' => 'web', 'identifiant' => 'indeed', 'url' => 'https://fr.indeed.com/', 'type' => 'job_board'],
        ['canal' => 'web', 'identifiant' => 'piege', 'url' => 'javascript:alert(1)', 'type' => 'job_board'],
        ['canal' => 'myspace', 'identifiant' => 'x', 'url' => 'https://myspace.com/x', 'type' => 'page'],
    ], 'mots' => ['avis de recrutement', '<script>', 'on recrute urgemment', 'https://x.bj']];
    $lu = Eclaireur::lire(json_encode($rep));
    ok(count($lu['sources']) === 5 && $lu['mots'] === ['avis de recrutement', 'on recrute urgemment'], 'réponse de l\'éclaireur validée : canal inconnu, adresse non http et mots avec balise ou URL rejetés');
    $chE = $nouvelleChasse();
    $res = Eclaireur::enregistrer($lu, $ctx, $chE);
    $obs = DB::table('sources_observees')->where('vue_par', 'eclaireur')->pluck('canal', 'identifiant')->all();
    ok($res['observees'] === 3 && isset($obs['emploi-local.bj'], $obs['jobsbenin229'], $obs['groups/recrutementbenin']) && ! isset($obs['site-normal.bj'])
        && ! DB::table('sources_observees')->where('identifiant', 'like', '%indeed%')->exists(),
        'propositions enregistrées comme observées (vue_par = éclaireur) ; adresse qui ne correspond pas au canal annoncé et agrégateur ignorés');
    ok(! DB::table('sources')->whereIn('identifiant', ['emploi-local.bj', 'jobsbenin229', 'groups/recrutementbenin'])->exists() && count($res['a_verifier']) === 2,
        'aucun privilège : rien n\'entre dans le répertoire sans vérification ; site et chaîne envoyés à la vérification gratuite');
    $gardees = \App\Services\Opportunites\Sources\Recolte::reserverVerifications($res['a_verifier'], $chE, true);
    ok(count($gardees) === 2 && ! DB::table('sources')->where('identifiant', 'jobsbenin229')->exists(), 'chaîne Telegram de l\'éclaireur : relue avant usage (pas de promotion directe)');
    ok(DB::table('formules')->where(['origine' => 'ia', 'pays' => 'BJ', 'chercheur' => 'facebook'])->count() === 2 && $res['formules'] === 2,
        'mots locaux proposés : formules (origine « ia ») jugées sur leur rendement comme les autres');
    DB::table('sources_observees')->where('identifiant', 'emploi-local.bj')->update(['statut' => 'rejetee', 'motif_rejet' => 'pas_d_offres', 'rejetee_le' => now()]);
    eq(Eclaireur::enregistrer(['sources' => [['canal' => 'web', 'url' => 'https://www.emploi-local.bj/', 'type' => 'job_board']], 'mots' => []], $ctx, $chE)['observees'], 0,
        'proposition déjà rejetée : pas reproposée');

    // quand il tourne : seulement avec l'IA configurée, au plus une fois par semaine si moins de 10 sources actives, sinon tous les 30 jours
    config(['portfoliohub.openrouter.key' => '']);
    ok(! Eclaireur::doitTourner($ctx), 'IA non configurée : pas d\'éclaireur');
    config(['portfoliohub.openrouter.key' => 'cle-de-test', 'portfoliohub.openrouter.url' => 'https://openrouter.ai/api/v1/chat/completions']);
    $cG = new Contexte('GH', 'emploi', 'accountant');
    ok(Eclaireur::doitTourner($cG), 'pays sans passage : l\'éclaireur tourne');
    Eclaireur::noterPassage($cG);
    ok(! Eclaireur::doitTourner($cG), 'passage noté : pas relancé pendant la semaine (même par un autre serveur)');

    // tâche complète : un appel d'IA pris sur le budget de la chasse, vérifications lancées, chasse non retardée
    oppFake(['openrouter.ai/*' => Http::response(['choices' => [['message' => ['content' => json_encode(['sources' => [
        ['canal' => 'web', 'identifiant' => 'jobs-accra.com.gh', 'url' => 'https://jobs-accra.com.gh/', 'type' => 'job_board']], 'mots' => []])]]]]), '*' => Http::response('', 404)]);
    $chG = $nouvelleChasse('GH', 'emploi', 'accountant');
    $restantes = (int) DB::table('chasses')->where('id', $chG)->value('taches_restantes');
    (new TacheEclaireur($chG))->handle();
    $cg = DB::table('chasses')->where('id', $chG)->first();
    ok((int) $cg->appels_ia === 1 && (int) $cg->taches_restantes === $restantes
        && DB::table('sources_observees')->where(['identifiant' => 'jobs-accra.com.gh', 'vue_par' => 'eclaireur', 'pays' => 'GH'])->value('statut') === 'en_verification'
        && collect(Http::recorded())->filter(fn ($p) => str_contains($p[0]->url(), 'openrouter'))->count() === 1,
        'tâche éclaireur : un seul appel d\'IA compté dans la chasse, sites proposés mis en vérification, la chasse ne l\'attend pas');
    Reglages::forcer(['ia_par_chasse' => 0]);
    oppFake();
    (new TacheEclaireur($nouvelleChasse('GH', 'emploi', 'accountant')))->handle();
    ok(count(Http::recorded()) === 0, 'budget d\'IA de la chasse épuisé : l\'éclaireur n\'appelle pas');
    config(['portfoliohub.openrouter.key' => '']);

    Reglages::forcer([]);
    LecteurWeb::oublier();
    oppFake();
});
