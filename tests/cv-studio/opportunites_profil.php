<?php
/**
 * Détecteur d'opportunités — lot 5 : profil de recherche, classement personnel, « Ce que je cherche »,
 * « Nouveau depuis ta dernière visite » (spécification § 9.4, § 9 bis, § 9 ter, § 10 quater, § 11 ; tests d'acceptation 14 et 17).
 * Chargé par tests/cv-studio/run.php après opportunites_telegram.php (mêmes tables, aucun appel réseau).
 */

use App\Services\Opportunites\Apprentissage\ProfilRecherche;
use App\Services\Opportunites\Classement\ClassementPersonnel;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Sources\Normaliseur;
use App\Services\Opportunites\Sources\Repertoire;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

group('Détecteur d\'opportunités — profil de recherche et classement personnel (lot 5, 19/12/2026)', function () {
    Reglages::forcer([]);
    $root = dirname(__DIR__, 2);
    (require $root . '/database/migrations/2026_12_19_000003_opportunites_profil.php')->up();
    (require $root . '/database/migrations/2026_12_19_000003_opportunites_profil.php')->up();
    if (! Schema::hasTable('job_user_actions')) {
        foreach (glob($root . '/database/migrations/*job_user_actions*') as $jm) {
            (require $jm)->up();
        }
    }
    ok(Schema::hasTable('impressions') && Schema::hasColumn('profils_recherche', 'cv_empreinte') && Schema::hasColumn('profils_recherche', 'visite_precedente_le')
        && Schema::hasColumn('profils_recherche', 'suggestions_masquees'), 'migration du lot 5 appliquée deux fois sans erreur (idempotente, additive)');

    DB::table('users')->insertOrIgnore([['id' => 601, 'is_guest' => 0], ['id' => 602, 'is_guest' => 0], ['id' => 603, 'is_guest' => 1]]);
    DB::table('profils_recherche')->whereIn('user_id', [601, 602, 603])->delete();
    ok(ProfilRecherche::charger(603) === null, 'compte visiteur : aucun profil de recherche (rien n\'est retenu)');

    // ── profil : création, recherche tapée ──
    $p = ProfilRecherche::charger(601);
    ok($p !== null && $p['poids']['metiers'] === [] && DB::table('profils_recherche')->where('user_id', 601)->count() === 1, 'profil créé au premier chargement (sans CV : vide)');
    ProfilRecherche::recherche(601, 'Comptable');
    ProfilRecherche::recherche(601, 'comptable');
    $p = ProfilRecherche::charger(601);
    ok(count($p['poids']['metiers']) === 1 && $p['poids']['metiers']['comptable']['p'] === 0.5, 'une recherche tapée ajoute son métier au poids 0,5, une seule fois');

    // ── actions sur une offre ──
    $off = fn (array $o) => (int) DB::table('job_offers')->insertGetId($o + ['statut' => 'actif', 'pays' => 'BJ', 'service' => 'emploi', 'empreinte' => sha1(uniqid('', true)), 'created_at' => now()]);
    $A = $off(['titre' => 'Comptable confirmé', 'employeur' => 'Cabinet Alpha', 'lieu' => 'Cotonou', 'canal' => 'google_jobs', 'note' => 70,
        'description' => 'Maîtrise de Sage et de la fiscalité.', 'lien_source' => 'https://www.alpha-emploi.bj/offres/12']);
    $B = $off(['titre' => 'Comptable junior', 'employeur' => 'Société Beta', 'lieu' => 'Parakou', 'canal' => 'telegram', 'note' => 60,
        'date_limite' => date('Y-m-d', strtotime('+5 days')), 'lien_source' => 'https://t.me/emploisbenin/5']);
    $C = $off(['titre' => 'Chauffeur', 'employeur' => 'Transports Kappa', 'lieu' => 'Cotonou', 'canal' => 'google', 'note' => 80, 'lien_source' => 'https://kappa.bj/a']);
    $src = Normaliseur::source('https://www.alpha-emploi.bj/offres/12');
    DB::table('sources')->where(['canal' => $src['canal'], 'identifiant' => $src['identifiant']])->delete();
    $idS = Repertoire::inscrire($src, 'BJ', 'emploi', 'decouverte');
    DB::table('sources')->where('id', $idS)->update(['rendement' => 0.1, 'fiabilite' => 50]);

    ProfilRecherche::action(601, $A, 'sauvegarde');
    $p = ProfilRecherche::charger(601);
    ok(abs($p['poids']['metiers']['comptable']['p'] - 0.8) < 0.001 && abs($p['poids']['entreprises']['cabinet alpha']['p'] - 1.3) < 0.001
        && abs($p['poids']['canaux']['google_jobs']['p'] - 1.3) < 0.001 && abs($p['poids']['services']['emploi']['p'] - 1.3) < 0.001,
        'sauvegarde : +0,3 sur le métier, l\'entreprise, le canal et le service de l\'offre');
    ok(DB::table('actions_journal')->where(['user_id' => 601, 'offre_id' => $A, 'type' => 'sauvegarde'])->exists(), 'action inscrite dans le journal des actions');
    $s = DB::table('sources')->where('id', $idS)->first();
    ok((int) $s->sauvegardes === 1 && abs((float) $s->rendement - 0.15) < 0.001, 'sauvegarde : +1 sauvegarde et +0,05 au rendement de la source de l\'offre');
    ProfilRecherche::action(601, $A, 'signale');
    ok(abs((float) DB::table('sources')->where('id', $idS)->value('fiabilite') - 40) < 0.01, 'offre signalée : −10 points de fiabilité pour sa source');
    ProfilRecherche::action(601, $C, 'masque');
    $p = ProfilRecherche::charger(601);
    ok(abs($p['poids']['entreprises']['transports kappa']['p'] - 0.7) < 0.001, 'masquée : −0,3 depuis le neutre (1) pour l\'entreprise');
    for ($i = 0; $i < 12; $i++) {
        ProfilRecherche::action(601, $A, 'candidature');
    }
    $p = ProfilRecherche::charger(601);
    ok($p['poids']['metiers']['comptable']['p'] === 3.0, 'poids bornés à 3');
    ProfilRecherche::action(601, $B, 'inconnue');
    eq(DB::table('actions_journal')->where(['user_id' => 601, 'type' => 'inconnue'])->count(), 0, 'type d\'action inconnu : ignoré');

    // ── « Ce que je cherche » : correction par l'utilisateur (test 17 : aucune valeur HTML ni adresse) ──
    $p = ProfilRecherche::modifier(601, ['metiers' => ['Comptable', '<b>pirate</b>', 'https://x.io', 'Auditeur'], 'villes' => ['Cotonou'],
        'services' => ['emploi', 'tout-sauf'], 'pays' => 'Bénin', 'pays_ouverts' => ['TG', 'SN', 'BJ', 'zz']]);
    ok(array_keys($p['poids']['metiers']) === ['comptable', 'auditeur'] && $p['poids']['metiers']['comptable']['p'] === 3.0 && $p['poids']['metiers']['auditeur']['p'] === 1.0
        && array_keys($p['poids']['services']) === ['emploi'] && isset($p['poids']['villes']['cotonou']) && $p['modifie'],
        'modifier : un métier gardé garde son poids, un nouveau entre à 1, HTML et adresses refusés, services connus seulement');
    ok($p['pays'] === 'BJ' && $p['pays_ouverts'] === ['TG', 'SN'], 'modifier : pays reconnu, pays ouverts sans le pays principal ni code inconnu');
    $aff = ProfilRecherche::pourAffichage($p);
    ok($aff['metiers'][0]['libelle'] === 'Comptable' && ! isset($aff['entreprises']), 'affichage : du plus fort au plus faible, sans les axes internes');

    // ── classement personnel ──
    DB::table('job_user_actions')->insertOrIgnore(['user_id' => 601, 'offer_id' => $C, 'statut' => 'ignore', 'nb_clics' => 0, 'derniere_action' => now()]);
    DB::table('impressions')->where('user_id', 601)->delete();
    DB::table('actions_journal')->where(['user_id' => 601, 'type' => 'relance'])->delete();
    $liste = [['id' => $B, 'titre' => 'Comptable junior'], ['id' => $C, 'titre' => 'Chauffeur'], ['id' => $A, 'titre' => 'Comptable confirmé']];
    $r = ClassementPersonnel::classer(601, $liste, false);
    ok(count($r) === 2 && $r[0]['id'] === $A, 'classement : l\'offre masquée est exclue ; métier, ville et entreprise sauvegardée passent devant');
    ok(str_contains($r[0]['match'], 'Correspond à votre métier : Comptable') && str_contains($r[0]['match'], 'À Cotonou'), 'raisons affichées : phrases fixes à partir des composantes');
    ok(str_contains($r[1]['match'], 'Date limite dans 5 jours'), 'raison « Date limite dans 5 jours » quand l\'échéance compte');
    $imp = DB::table('impressions')->where('user_id', 601)->orderBy('position')->get();
    $comp = json_decode((string) $imp[0]->composantes, true);
    ok(count($imp) === 2 && (int) $imp[0]->offre_id === $A && isset($comp['N'], $comp['A'], $comp['P'], $comp['V'], $comp['E']) && $comp['V'] === 1,
        'impressions : position et composantes du score enregistrées, regroupées par jour');
    $score1 = $r[0]['score'];
    $r2 = ClassementPersonnel::classer(601, $liste, false);
    eq(DB::table('impressions')->where('user_id', 601)->count(), 2, 'même jour : une seule impression par offre');
    DB::table('actions_journal')->insert(['user_id' => 601, 'type' => 'relance', 'created_at' => now()]);
    $r3 = ClassementPersonnel::classer(601, $liste, false, false);
    $sA = fn ($l) => array_values(array_filter($l, fn ($o) => $o['id'] === $A))[0]['score'];
    ok($sA($r2) < $score1 && $sA($r3) <= $sA($r2) - 29, 'déjà montrée : nouveauté plus faible ; série de relances : −0,30 (les offres nouvelles passent devant)');

    // ── relance : canaux des offres montrées sans clic −0,1 ──
    $avant = ProfilRecherche::charger(601)['poids']['canaux']['google_jobs']['p'];
    ProfilRecherche::relance(601);
    ok(abs(ProfilRecherche::charger(601)['poids']['canaux']['google_jobs']['p'] - ($avant - 0.1)) < 0.001, 'relance : −0,1 pour les canaux des offres montrées sans clic');

    // ── diversité de la première page ──
    $ids = [];
    for ($i = 1; $i <= 6; $i++) {
        $ids[] = ['id' => $off(['titre' => 'Analyste financier ' . $i, 'employeur' => 'Groupe Gamma', 'canal' => 'google', 'note' => 95, 'lien_source' => 'https://gamma.bj/o/' . $i])];
    }
    $autres = [$off(['titre' => 'Contrôleur de gestion', 'employeur' => 'Delta SA', 'canal' => 'google', 'note' => 70, 'lien_source' => 'https://delta.bj/o']),
        $off(['titre' => 'Auditeur interne', 'employeur' => 'Epsilon', 'canal' => 'google', 'note' => 68, 'lien_source' => 'https://epsilon.bj/o'])];
    foreach ($autres as $x) {
        $ids[] = ['id' => $x];
    }
    $r = ClassementPersonnel::classer(602, $ids, false, false);
    $tete = array_map(fn ($o) => $o['id'], array_slice($r, 0, 5));
    ok(count($r) === 8 && in_array($autres[0], $tete, true) && in_array($autres[1], $tete, true), 'diversité : 3 offres au plus par entreprise en tête, les autres entreprises remontent');

    // ── nouvelle visite et nouveautés ──
    DB::table('profils_recherche')->where('user_id', 601)->update(['derniere_visite_le' => null, 'visite_precedente_le' => null]);
    ok(ProfilRecherche::visite(601) === null, 'première visite : pas de date de référence');
    $hier = date('Y-m-d H:i:s', strtotime('-1 day'));
    DB::table('profils_recherche')->where('user_id', 601)->update(['derniere_visite_le' => $hier]);
    DB::table('job_offers')->where('id', $B)->update(['created_at' => date('Y-m-d H:i:s', strtotime('-2 days'))]);
    $depuis = ProfilRecherche::visite(601);
    ok($depuis === $hier && ProfilRecherche::visite(601) === $hier, 'visite suivante : la date de référence reste celle de la visite précédente');
    eq(ClassementPersonnel::nouvellesDepuis([['id' => $A], ['id' => $B]], $depuis), 1, '« Nouveau depuis ta dernière visite » : offres arrivées depuis');

    // ── suggestion masquable ──
    $p = ProfilRecherche::charger(601);
    $sug = ProfilRecherche::suggestion($p);
    ok($sug !== null && $sug['cle'] === 'competences', 'une suggestion à la fois pour compléter le profil');
    ProfilRecherche::masquerSuggestion(601, 'competences');
    ok(ProfilRecherche::suggestion(ProfilRecherche::charger(601)) === null, 'suggestion masquée définitivement');

    // ── décroissance hebdomadaire, vider ──
    DB::table('profils_recherche')->where('user_id', 601)->update(['decroissance_le' => now()->subDays(8)]);
    DB::table('profils_recherche')->where('user_id', '<>', 601)->update(['decroissance_le' => now()]);
    eq(ProfilRecherche::decroitre(), 1, 'décroissance : profils non mis à jour depuis 7 jours');
    ok(abs(ProfilRecherche::charger(601)['poids']['metiers']['auditeur']['p'] - 0.98) < 0.001, 'poids × 0,98 chaque semaine');
    ok(ProfilRecherche::vider(601) && ProfilRecherche::charger(601)['poids']['metiers'] === [] && ! ProfilRecherche::charger(601)['modifie'], 'vider : tout ce qui a été appris est effacé');

    // ── test 14 : relancer la même recherche passe au palier 2 et ajoute 2 synonymes ──
    $c = new Contexte('BJ', 'emploi', 'comptable');
    $c->synonymes = ['aide-comptable', 'comptable général', 'chef comptable'];
    $c->palier = 2;
    ok(count($c->synonymesDuPalier()) === 2 && $c->villeDuPalier() === '', 'test 14 : palier 2 = 2 synonymes, sans la ville');

    // ── routes et interface ──
    $routes = collect(app('router')->getRoutes()->getRoutes());
    $a = fn (string $m, string $u) => $routes->contains(fn ($r) => $r->uri() === $u && in_array($m, $r->methods(), true));
    ok($a('GET', 'api/utilisateur/opportunites/profil') && $a('PUT', 'api/utilisateur/opportunites/profil') && $a('DELETE', 'api/utilisateur/opportunites/profil')
        && $a('POST', 'api/utilisateur/opportunites/suggestion/masquer'), 'routes « Ce que je cherche » et suggestion déclarées');
    $vue = file_get_contents($root . '/app/Legacy/user_offres_emploi.php');
    ok(str_contains($vue, 'id="jsTabPr"') && str_contains($vue, 'Nouveau depuis votre dernière visite') && str_contains($vue, "OPP + 'profil'")
        && ! preg_match('/serpapi|openrouter/i', substr($vue, strpos($vue, 'Ce que je cherche'))), 'page des offres : panneau « Ce que je cherche », bandeau des nouveautés, aucun nom de fournisseur');
});
