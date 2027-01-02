<?php
/**
 * Détecteur d'opportunités — lot 6 : alertes, dépôt d'offres par les recruteurs, mise en relation, WhatsApp de l'administrateur,
 * onglet « Détecteur » de l'administration (spécification § 12, § 14.1 ; tests d'acceptation 15, 18, 19, 20).
 * Chargé par tests/cv-studio/run.php après opportunites_profil.php (mêmes tables, aucun appel réseau).
 */

use App\Http\Controllers\WhatsAppController;
use App\Services\Opportunites\Administration\Detecteur;
use App\Services\Opportunites\Apprentissage\ProfilRecherche;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Relation\Alertes;
use App\Services\Opportunites\Relation\Correspondance;
use App\Services\Opportunites\Relation\DepotOffre;
use App\Services\Opportunites\WhatsApp\DecoupeurOffres;
use App\Services\Opportunites\WhatsApp\LectureMessage;
use App\Services\Opportunites\WhatsApp\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

group('Détecteur d\'opportunités — alertes, recruteurs, WhatsApp, administration (lot 6, 19/12/2026)', function () {
    Reglages::forcer([]);
    $root = dirname(__DIR__, 2);
    (require $root . '/database/migrations/2026_12_19_000004_opportunites_relation.php')->up();
    (require $root . '/database/migrations/2026_12_19_000004_opportunites_relation.php')->up();
    ok(Schema::hasTable('alertes_envoyees') && Schema::hasTable('alertes_groupes') && Schema::hasTable('depots_offres') && Schema::hasTable('mises_en_relation')
        && Schema::hasTable('whatsapp_messages') && Schema::hasTable('whatsapp_expediteurs') && Schema::hasTable('whatsapp_etat')
        && Schema::hasColumn('profils_recherche', 'alertes_actives') && Schema::hasColumn('profils_recherche', 'visible_recruteurs'),
        'migration du lot 6 appliquée deux fois sans erreur (idempotente, additive)');
    foreach (['email', 'fullname', 'phone'] as $col) {
        if (! Schema::hasColumn('users', $col)) {
            Schema::table('users', fn ($t) => $t->string($col)->nullable());
        }
    }
    DB::table('users')->insertOrIgnore([['id' => 701, 'is_guest' => 0], ['id' => 702, 'is_guest' => 0], ['id' => 703, 'is_guest' => 0]]);
    DB::table('users')->where('id', 701)->update(['email' => 'candidat701@example.test', 'fullname' => 'Candidat Test', 'phone' => '+22990000001']);
    DB::table('profils_recherche')->whereIn('user_id', [701, 702, 703])->delete();
    DB::table('alertes_envoyees')->delete();
    DB::table('alertes_groupes')->delete();
    ProfilRecherche::modifier(701, ['metiers' => ['Comptable'], 'villes' => ['Cotonou'], 'competences' => ['Sage'], 'pays' => 'BJ']);
    ProfilRecherche::modifier(702, ['metiers' => ['Comptable'], 'pays' => 'SN', 'pays_ouverts' => ['BJ']]);
    ProfilRecherche::modifier(703, ['metiers' => ['Comptable'], 'pays' => 'BJ', 'alertes_actives' => false, 'visible_recruteurs' => false]);
    $off = fn (array $o) => (int) DB::table('job_offers')->insertGetId($o + ['statut' => 'actif', 'pays' => 'BJ', 'service' => 'emploi', 'empreinte' => sha1(uniqid('', true)), 'created_at' => now()]);

    // ── test 15 : une offre notée 70 pour un profil déclenche une seule alerte ──
    $o1 = $off(['titre' => 'Comptable confirmé', 'employeur' => 'Cabinet Delta', 'lieu' => 'Cotonou', 'note' => 70, 'description' => 'Maîtrise de Sage.']);
    $m = Correspondance::pourOffre($o1);
    $ids = array_column($m, 'user_id');
    ok(in_array(701, $ids, true) && in_array(702, $ids, true) && ! in_array(703, $ids, true), 'correspondance : même pays ou pays ouvert, alertes coupées exclues');
    ok($m[0]['user_id'] === 701 && $m[0]['note'] === 79, 'note recalculée avec le profil : 70 + compétence (4) + ville (5)');
    Alertes::pourOffres([$o1]);
    Alertes::pourOffres([$o1]);
    eq(DB::table('alertes_envoyees')->where(['user_id' => 701, 'offre_id' => $o1])->count(), 1, 'test 15 : une offre notée 70 pour un profil déclenche une seule alerte pour cet utilisateur');
    eq(DB::table('alertes_groupes')->where('user_id', 701)->count(), 1, 'un message groupé créé');
    $o2 = $off(['titre' => 'Comptable junior', 'employeur' => 'Société Epsilon', 'note' => 66]);
    $o3 = $off(['titre' => 'Comptable stagiaire', 'employeur' => 'Société Zeta', 'note' => 55]);
    Alertes::pourOffres([$o2, $o3]);
    ok(DB::table('alertes_envoyees')->where(['user_id' => 701, 'offre_id' => $o2])->whereNull('groupe_id')->exists()
        && ! DB::table('alertes_envoyees')->where(['user_id' => 701, 'offre_id' => $o3])->exists() && DB::table('alertes_groupes')->where('user_id', 701)->count() === 1,
        'moins de 6 h après le dernier message : l\'alerte attend ; note sous 65 : aucune alerte');
    DB::table('alertes_groupes')->where('user_id', 701)->update(['created_at' => now()->subHours(7)]);
    Alertes::regrouperTout();
    eq(DB::table('alertes_groupes')->where('user_id', 701)->count(), 2, 'après 6 h : les alertes en attente partent dans un nouveau message (opportunites:apprendre)');
    $nl = Alertes::nonLues(701);
    ok($nl['nb'] === 2 && in_array($o1, $nl['offres'], true), 'page des offres : offres des alertes non lues');
    Alertes::marquerLues(701);
    eq(Alertes::nonLues(701)['nb'], 0, 'alertes marquées lues');

    // ── dépôt d'une offre par un recruteur (§ 12.2) ──
    $base = ['poste' => 'Comptable principal', 'employeur' => 'Groupe Omega', 'pays' => 'BJ', 'ville' => 'Cotonou', 'service' => 'emploi',
        'description' => 'Le Groupe Omega recrute un comptable principal pour tenir la comptabilité générale, préparer les états financiers et suivre la fiscalité. Expérience de 5 ans exigée.',
        'contact_email' => 'rh@omega.example', 'contact_tel' => '', 'date_limite' => date('Y-m-d', strtotime('+20 days')), 'consentement' => '1'];
    $r = DepotOffre::deposer(['consentement' => ''] + ['poste' => 'https://x.io'] + $base, '10.0.0.9');
    ok(! $r['ok'] && isset($r['erreurs']['poste'], $r['erreurs']['consentement']), 'dépôt : poste avec lien et consentement manquant refusés');
    $r = DepotOffre::deposer(['contact_email' => 'pas-un-mail'] + $base, '10.0.0.9');
    ok(! $r['ok'] && isset($r['erreurs']['contact_email']), 'dépôt : e-mail non valide refusé');
    $avantJobs = DB::table('jobs')->count();
    $r = DepotOffre::deposer($base, '10.0.0.9');
    $o = $r['ok'] ? DB::table('job_offers')->where('id', $r['offre_id'])->first() : null;
    ok($r['ok'] && strlen($r['jeton']) === 32 && $o && $o->canal === 'depot' && $o->statut === 'a_verifier' && $o->contact_email === 'rh@omega.example',
        'dépôt valide : jamais en ligne avant l’accord de l’administrateur (D-185)');
    $attend = DepotOffre::parJeton($r['jeton']);
    ok(DepotOffre::tableau($attend)['fiches'] === [] && ! DepotOffre::demander($attend, DepotOffre::ref(701, (int) $attend->id)), 'avant l’accord : aucun profil montré, aucun candidat contacté');
    ok(DB::table('jobs')->count() === $avantJobs, 'avant l’accord : aucune alerte aux candidats');
    $double = DepotOffre::deposer(['contact_email' => 'voleur@exemple.test'] + $base, '10.9.9.9');
    ok(! $double['ok'] && ! isset($double['jeton']) && DB::table('depots_offres')->where('offre_id', $r['offre_id'])->count() === 1, 'même offre renvoyée par quelqu’un d’autre : aucun lien privé, donc ni retrait ni profils');
    ok(App\Services\Opportunites\Administration\Detecteur::decider((int) $r['offre_id'], true) && DB::table('job_offers')->where('id', $r['offre_id'])->value('statut') === 'actif', 'publiée par l’administrateur');
    ok(DB::table('depots_offres')->where('jeton_hash', hash('sha256', $r['jeton']))->exists() && ! DB::table('depots_offres')->where('jeton_hash', $r['jeton'])->exists(),
        'lien privé : jeton stocké haché seulement');
    ok(DB::table('jobs')->count() > $avantJobs && DB::table('jobs')->where('payload', 'like', '%TacheAlertes%')->exists(), 'offre publiée : alertes mises en file');
    $arn = DepotOffre::deposer(['poste' => 'Agent commercial', 'description' => 'Recrutement urgent d\'agents commerciaux. Frais de dossier 10 000 FCFA à payer avant l\'entretien. Envoyez votre CV et le paiement par mobile money.'] + $base, '10.0.0.9');
    ok(! $arn['ok'] && str_contains($arn['message'], 'interdits'), 'dépôt avec « frais de dossier 10 000 FCFA » : rejeté (test 13)');

    // ── mise en relation (§ 12.4) ──
    $depot = DepotOffre::parJeton($r['jeton']);
    ok($depot !== null && DepotOffre::parJeton(str_repeat('a', 32)) === null && DepotOffre::parJeton('<script>') === null, 'lien privé : jeton exact seulement');
    $tab = DepotOffre::tableau($depot);
    $refs = array_column($tab['fiches'], 'ref');
    $json = json_encode($tab['fiches']);
    ok($tab['total'] >= 1 && ! str_contains($json, 'candidat701') && ! str_contains($json, 'Candidat Test') && $tab['fiches'][0]['metiers'] === ['Comptable'],
        'page recruteur : fiches anonymes (métier, compétences, ville) sans nom ni contact');
    ok(! in_array(DepotOffre::ref(703, (int) $depot->id), $refs, true), 'candidat qui a désactivé sa visibilité : absent des fiches');
    $ref701 = DepotOffre::ref(701, (int) $depot->id);
    ok(DepotOffre::demander($depot, $ref701) && ! DepotOffre::demander($depot, str_repeat('0', 20)), 'demande de mise en relation : référence connue seulement');
    $dem = DepotOffre::demandesCandidat(701);
    ok(count($dem) === 1 && $dem[0]['statut'] === 'demandee' && $dem[0]['contact'] === null, 'le candidat voit la demande, sans contact avant d\'accepter');
    ok(DepotOffre::repondre(701, $dem[0]['id'], true) && ! DepotOffre::repondre(701, $dem[0]['id'], false), 'le candidat accepte (une seule réponse)');
    $fiche = array_values(array_filter(DepotOffre::tableau($depot)['fiches'], fn ($f) => $f['ref'] === $ref701))[0];
    ok($fiche['contact']['email'] === 'candidat701@example.test' && DepotOffre::demandesCandidat(701)[0]['contact']['email'] === 'rh@omega.example',
        'acceptée : les deux contacts sont échangés');

    // ── WhatsApp de l'administrateur (§ 12.3) ──
    WhatsApp::definirSecret('pont_secret', 'secret-du-pont-de-test-1234567890');
    WhatsApp::definirSecret('cloud_secret_app', 'secret-application-meta-0987654321');
    WhatsApp::definirSecret('cloud_jeton_verification', 'jeton-verification-webhook-123');
    ok(WhatsApp::secret('pont_secret') === 'secret-du-pont-de-test-1234567890' && ! str_contains((string) DB::table('site_config')->where('name', 'opportunites.whatsapp_pont_secret')->value('value_enc'), 'secret-du-pont'),
        'secrets WhatsApp chiffrés dans site_config');
    DB::table('whatsapp_expediteurs')->delete();
    DB::table('whatsapp_messages')->delete();
    WhatsApp::ajouterExpediteur('+229 97 00 00 01', 'Admin');
    ok(WhatsApp::autorise('0022997000001') && ! WhatsApp::autorise('+22997000002') && DB::table('whatsapp_expediteurs')->value('numero_masque') === '+229 ·· ·· ·· 01'
        && ! DB::table('whatsapp_expediteurs')->where('numero_hash', 'like', '%97000001%')->exists(), 'expéditeurs : numéros hachés et masqués, comparés par hachage');

    $ctl = new WhatsAppController();
    $appel = function (string $uri, array $corps, string $ip, ?string $signature, string $entete = 'HTTP_X_PONT_SIGNATURE') {
        $json = json_encode($corps);
        $srv = ['REMOTE_ADDR' => $ip, 'CONTENT_TYPE' => 'application/json'];
        if ($signature !== null) {
            $srv[$entete] = $signature;
        }

        return Request::create($uri, 'POST', [], [], [], $srv, $json);
    };
    $msg = ['wa_id' => 'WA-1', 'de' => '+22997000001', 'type' => 'texte', 'texte' => 'Bonjour'];
    $sig = fn (array $c, string $s) => hash_hmac('sha256', json_encode($c), $s);
    $r1 = $ctl->pontMessage($appel('/interne/whatsapp/message', $msg, '127.0.0.1', 'mauvaise'));
    $r2 = $ctl->pontMessage($appel('/interne/whatsapp/message', $msg, '10.0.0.5', $sig($msg, 'secret-du-pont-de-test-1234567890')));
    $r3 = $ctl->pontMessage($appel('/interne/whatsapp/message', $msg, '127.0.0.1', $sig($msg, 'secret-du-pont-de-test-1234567890')));
    $r4 = $ctl->pontMessage($appel('/interne/whatsapp/message', $msg, '127.0.0.1', $sig($msg, 'secret-du-pont-de-test-1234567890')));
    ok($r1->getStatusCode() === 403 && $r2->getStatusCode() === 403 && $r3->getStatusCode() === 200 && $r4->getData(true)['statut'] === 'deja_recu'
        && DB::table('whatsapp_messages')->where('wa_id', 'WA-1')->count() === 1,
        'test 19 : /interne/whatsapp/* refuse une signature invalide ou une adresse autre que 127.0.0.1 ; un même wa_id ne crée qu\'une ligne');
    $cloud = ['entry' => [['changes' => [['value' => ['messages' => [['id' => 'wamid.1', 'from' => '22997000001', 'type' => 'text', 'text' => ['body' => 'Offre']]]]]]]]];
    $c1 = $ctl->cloudRecevoir($appel('/webhooks/whatsapp', $cloud, '1.2.3.4', 'sha256=' . str_repeat('0', 64), 'HTTP_X_HUB_SIGNATURE_256'));
    $c2 = $ctl->cloudRecevoir($appel('/webhooks/whatsapp', $cloud, '1.2.3.4', 'sha256=' . $sig($cloud, 'secret-application-meta-0987654321'), 'HTTP_X_HUB_SIGNATURE_256'));
    ok($c1->getStatusCode() === 403 && $c2->getStatusCode() === 200 && DB::table('whatsapp_messages')->where('wa_id', 'cloud:wamid.1')->exists(),
        'test 18 : le webhook WhatsApp refuse une signature invalide (et accepte la bonne)');
    $v = $ctl->cloudVerifier(Request::create('/webhooks/whatsapp', 'GET', ['hub_mode' => 'subscribe', 'hub_verify_token' => 'jeton-verification-webhook-123', 'hub_challenge' => '12345']));
    $v2 = $ctl->cloudVerifier(Request::create('/webhooks/whatsapp', 'GET', ['hub_mode' => 'subscribe', 'hub_verify_token' => 'faux', 'hub_challenge' => '12345']));
    ok($v->getContent() === '12345' && $v2->getStatusCode() === 403, 'vérification de l\'abonnement Cloud : jeton exact seulement');

    // test 20 : expéditeur non autorisé ignoré ; trois offres → trois créées ; offre déjà vue sur Facebook fusionnée
    $inconnu = WhatsApp::recevoir(['wa_id' => 'WA-2', 'de' => '+22990000099', 'texte' => str_repeat('Avis de recrutement comptable. ', 6)]);
    ok($inconnu['statut'] === 'ignore' && DB::table('whatsapp_messages')->where('wa_id', 'WA-2')->value('motif') === 'expediteur_non_autorise', 'test 20 : expéditeur non autorisé ignoré, sans réponse');
    $trois = "AVIS DE RECRUTEMENT : Logisticien\nLa société Kappa recrute un logisticien à Cotonou au Bénin. Envoyez votre CV à rh@kappa.example avant le 30/01/2027.\n-----\n"
        . "OFFRE D'EMPLOI : Chauffeur poids lourd\nTransports Lambda recrute un chauffeur poids lourd à Parakou, Bénin. Permis C exigé. Contact : 97 11 22 33.\n-----\n"
        . "RECRUTEMENT : Secrétaire de direction\nLe cabinet Sigma recrute une secrétaire de direction à Porto-Novo (Bénin). Dossier à recrutement@sigma.example.";
    ok(count(DecoupeurOffres::decouper($trois, false)) === 3, 'découpage gratuit : trois offres séparées par des lignes « ----- »');
    $w = WhatsApp::recevoir(['wa_id' => 'WA-3', 'de' => '+22997000001', 'texte' => $trois]);
    $res = LectureMessage::traiter((int) $w['id'], false);
    ok($res['statut'] === 'traite' && $res['creees'] === 3 && DB::table('job_offers')->where('canal', 'whatsapp')->where('pays', 'BJ')->where('statut', 'actif')->count() >= 3,
        'test 20 : un message autorisé contenant trois offres en crée trois (canal « whatsapp »)');
    $wid = (int) $w['id'];
    $champs = json_decode((string) DB::table('job_offers')->where('canal', 'whatsapp')->orderByDesc('id')->value('champs_service'), true);
    eq($champs['whatsapp_message_id'] ?? null, $wid, 'chaque offre garde le lien vers son message');
    // offre déjà vue sur Facebook
    $fb = new \App\Services\Opportunites\Noyau\ResultatBrut('facebook', 'facebook', 'Assistant comptable', 'La société Rho recrute un assistant comptable à Cotonou. Envoyez votre CV à rh@rho.example avant le 15/02/2027.',
        'https://www.facebook.com/groups/emploibenin/posts/123', ['employeur' => 'Société Rho', 'ia' => true]);
    $pfb = \App\Services\Opportunites\Pipeline\Pipeline::traiter($fb, new \App\Services\Opportunites\Noyau\Contexte('BJ', 'emploi', 'assistant comptable'));
    $w2 = WhatsApp::recevoir(['wa_id' => 'WA-4', 'de' => '+22997000001', 'texte' => "Avis de recrutement : Assistant comptable\nLa société Rho recrute un assistant comptable à Cotonou au Bénin. Envoyez votre CV à rh@rho.example avant le 15/02/2027."]);
    $res2 = LectureMessage::traiter((int) $w2['id'], false);
    ok($pfb['nouvelle'] && $res2['fusionnees'] === 1 && $res2['creees'] === 0, 'test 20 : une offre déjà vue sur Facebook est fusionnée au lieu d\'être recréée');
    $w3 = WhatsApp::recevoir(['wa_id' => 'WA-5', 'de' => '+22997000001', 'texte' => "Avis de recrutement : Électricien bâtiment\nL'entreprise Tau recrute un électricien bâtiment confirmé. Candidature par e-mail à rh@tau.example avant fin janvier."]);
    $res3 = LectureMessage::traiter((int) $w3['id'], false);
    ok($res3['a_verifier'] === 1, 'pays absent du message : l\'offre va « à vérifier »');
    $w4 = WhatsApp::recevoir(['wa_id' => 'WA-6', 'de' => '+22997000001', 'texte' => 'Bonjour, merci !']);
    ok(LectureMessage::traiter((int) $w4['id'], false)['motif'] === 'trop_court', 'pré-filtre : texte trop court ignoré avec son motif');

    // état de la liaison
    WhatsApp::majEtat(['etat' => 'qr', 'qr_image' => 'data:image/png;base64,QUJD', 'expire_dans' => 20]);
    ok(WhatsApp::etat()->etat === 'qr' && WhatsApp::etat()->qr_courant === 'data:image/png;base64,QUJD', 'état : code QR en attente (image PNG du pont)');
    WhatsApp::majEtat(['etat' => 'connecte', 'numero' => '+22997000077']);
    $e = WhatsApp::etat();
    ok($e->etat === 'connecte' && $e->qr_courant === null && $e->numero_masque === '+229 ·· ·· ·· 77', 'connecté : QR effacé, numéro masqué');
    DB::table('whatsapp_etat')->update(['dernier_battement' => now()->subMinutes(6)]);
    eq(WhatsApp::etat()->etat, 'erreur', 'sans battement du pont depuis 5 minutes : erreur');
    eq(count(DecoupeurOffres::lireIa('[{"texte":"Texte inventé qui ne vient pas du message et qui est assez long pour passer la limite de longueur minimale","poste":"<b>x</b>"}]', $trois)), 0,
        'découpage par IA : un texte qui ne vient pas du message est refusé');

    // ── administration ──
    $d = Detecteur::donnees();
    $dj = json_encode($d);
    ok(isset($d['tableau']['alertes_jour'], $d['whatsapp']['secrets']) && $d['whatsapp']['secrets']['pont_secret'] === true && ! str_contains($dj, 'secret-du-pont')
        && ! str_contains($dj, '97000001'), 'onglet Détecteur : aucun secret ni numéro en clair renvoyé');
    $aVerif = (int) DB::table('job_offers')->where('canal', 'whatsapp')->where('statut', 'a_verifier')->value('id');
    ok(Detecteur::decider($aVerif, true) && DB::table('job_offers')->where('id', $aVerif)->value('statut') === 'actif' && ! Detecteur::decider($aVerif, false), 'à vérifier : publier (une seule décision)');
    $routes = collect(app('router')->getRoutes()->getRoutes());
    $a = fn (string $m, string $u) => $routes->contains(fn ($r) => $r->uri() === $u && in_array($m, $r->methods(), true));
    ok($a('GET', 'publier-une-offre') && $a('POST', 'publier-une-offre') && $a('GET', 'recruteur/{jeton}') && $a('POST', 'webhooks/whatsapp') && $a('POST', 'interne/whatsapp/message')
        && $a('GET', 'api/utilisateur/opportunites/alertes') && $a('POST', 'api/utilisateur/opportunites/relations/{id}'), 'routes du lot 6 déclarées');
    $vue = file_get_contents($root . '/resources/views/opportunites/publier.blade.php');
    ok(str_contains($vue, 'name="site_web"') && str_contains($vue, '@csrf') && ! str_contains($vue, '{!!'), 'formulaire de dépôt : champ piège, jeton CSRF, aucun affichage non échappé');
    ok(! str_contains(file_get_contents($root . '/resources/views/opportunites/recruteur.blade.php'), '{!!'), 'page recruteur : aucun affichage non échappé');
});
