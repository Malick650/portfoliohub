<?php
/**
 * Recherche par pays et par ville (D-048, 19/12/2026) : villes rattachées à leur pays, offre rangée dans le pays de sa ville,
 * ville d'un autre pays refusée à la recherche, pages de liste des sites découvertes gratuitement, page des offres et administration.
 * Chargé par tests/cv-studio/run.php après opportunites_plans.php (mêmes tables, aucun appel réseau).
 */

use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Noyau\ResultatBrut;
use App\Services\Opportunites\Noyau\Villes;
use App\Services\Opportunites\Pipeline\Pipeline;
use App\Services\Opportunites\Sources\PagesListe;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

group('Recherche par pays et par ville (D-048, 19/12/2026)', function () {
    Reglages::forcer([]);
    $root = dirname(__DIR__, 2);

    // ── villes ↔ pays ──
    eq(Villes::pays('Lomé'), 'TG', 'Lomé → Togo');
    eq(Villes::pays('cotonou'), 'BJ', 'Cotonou (sans majuscule) → Bénin');
    eq(Villes::pays('Abidjan'), 'CI', 'Abidjan → Côte d\'Ivoire');
    ok(Villes::pays('Man') === null && Villes::pays('San') === null, 'noms ambigus ou trop courts (Man, San) : aucun pays déduit');
    eq(Villes::detecter('Comptable Documentaliste (H/F) - Lomé'), ['Lomé', 'TG'], 'ville lue dans un titre « … - Lomé »');
    eq(Villes::detecter('Assistant(e) Administratif(ve) - Cotonou')[1] ?? null, 'BJ', 'titre « … - Cotonou » : Bénin');
    ok(Villes::detecter('Comptable expérimenté, CDI') === null, 'titre sans ville : rien');
    $tg = Villes::duPays('TG');
    ok($tg[0] === 'Lomé' && in_array('Kara', $tg, true) && ! in_array('Cotonou', $tg, true), 'villes du Togo proposées (Lomé d\'abord), aucune ville du Bénin');

    // ── pipeline : lieu complété depuis le titre, offre rangée dans le pays de sa ville, employeur numérique retiré ──
    $c = new Contexte('TG', 'emploi', 'comptable');
    $r1 = Pipeline::traiter(new ResultatBrut('sites_web', 'sites_web', 'Comptable confirmé (H/F) - Lomé', 'Cabinet Akou recrute un comptable confirmé, CDI, poste basé à Lomé. Envoyer CV à rh@akou-cabinet.tg avant le 30/12/2027.', 'https://akou-cabinet.tg/offres/12', ['employeur' => '1315586276712375']), $c);
    $o1 = $r1['offre_id'] ? DB::table('job_offers')->where('id', $r1['offre_id'])->first() : null;
    ok($o1 && $o1->pays === 'TG' && $o1->lieu === 'Lomé', 'offre « … - Lomé » cherchée au Togo : lieu « Lomé », pays Togo');
    ok($o1 && trim((string) $o1->employeur) !== '1315586276712375', 'numéro de groupe Facebook jamais pris pour l\'employeur');
    $r2 = Pipeline::traiter(new ResultatBrut('sites_web', 'sites_web', 'Assistante administrative et financière - Cotonou', 'Société Bénin Logistique recrute une assistante administrative et financière, poste basé à Cotonou. Candidature : rh@beninlog.bj avant le 30/12/2027.', 'https://beninlog.bj/offres/3', ['employeur' => 'Bénin Logistique']), $c);
    $o2 = $r2['offre_id'] ? DB::table('job_offers')->where('id', $r2['offre_id'])->first() : null;
    ok(! $o2 || $o2->pays === 'BJ', 'offre « … - Cotonou » trouvée en cherchant au Togo : rangée au Bénin, jamais montrée au Togo');

    // ── recherche : ville dans le titre, offre mal rangée écartée, villes du pays renvoyées ──
    $cols = array_flip(Schema::getColumnListing('job_offers'));
    $mk = fn (array $a) => DB::table('job_offers')->insertGetId(array_intersect_key($a + ['source' => 'test', 'description' => 'Poste de comptable', 'statut' => 'actif', 'service' => 'emploi',
        'empreinte' => sha1(uniqid('', true)), 'date_publication' => date('Y-m-d'), 'created_at' => now(), 'updated_at' => now()], $cols));
    $mk(['titre' => 'Comptable junior - Kara', 'pays' => 'TG', 'lieu' => '', 'url' => 'https://ex.test/kara1']);
    $mk(['titre' => 'Comptable stagiaire - Cotonou', 'pays' => 'TG', 'lieu' => '', 'url' => 'https://ex.test/mal1']);
    $res = JobSearchEngine::search('comptable', 'Kara', 'TG');
    $titres = array_map(fn ($o) => $o['titre'] ?? '', $res['offers']);
    ok(in_array('Comptable junior - Kara', $titres, true), 'ville cherchée aussi dans le titre (lieu vide) : « Comptable junior - Kara » trouvée à Kara');
    $tout = array_map(fn ($o) => $o['titre'] ?? '', JobSearchEngine::search('comptable', '', 'TG')['offers']);
    ok(! in_array('Comptable stagiaire - Cotonou', $tout, true), 'offre « … - Cotonou » rangée au Togo avant la correction : plus montrée au Togo');
    ok(in_array('Lomé', $res['villes'] ?? [], true), 'la recherche renvoie les villes du pays choisi (proposées dans le champ « Ville »)');

    // ── contrôleur : ville d'un autre pays → message clair, pas de mélange ──
    $ctl = (string) file_get_contents($root . '/app/Http/Controllers/User/JobSearchController.php');
    ok(str_contains($ctl, "'lieu_hors_pays'") && str_contains($ctl, 'Villes::pays(trim(explode('), 'contrôleur : « Togo » + « Cotonou » → lieu_hors_pays (ville, pays de la ville, pays choisi en noms complets)');
    ok(str_contains($ctl, "\$res['stale'] = true;"), 'aucune offre en base : la plateforme part chercher tout de suite');

    // ── pages de liste : lien du pays, segment de pays remplacé ──
    $lien = PagesListe::lienDuPays('https://www.novojob.com/benin/', '<a href="/togo/offres-d-emploi">Togo</a><a href="/senegal/">Sénégal</a>', $c);
    eq($lien, 'https://www.novojob.com/togo/offres-d-emploi', 'site multi-pays : lien « Togo » suivi');
    $seg = PagesListe::lienDuPays('https://emploi.africa/sn/fr', '<a href="/sn/fr/offres">Offres</a>', $c);
    ok($seg !== null && str_contains($seg, '/tg/'), 'site redirigé vers un autre pays (/sn/fr) : segment remplacé par le pays cherché (/tg/)');
    $tl = (string) file_get_contents($root . '/app/Jobs/Opportunites/TacheLectures.php');
    ok(str_contains($tl, 'PagesListe::decouvrir') && str_contains($tl, 'TacheDecouverteListes::lancer'), 'chasse : pages de liste découvertes gratuitement, la suite examinée à part sans retarder la chasse');

    // ── page des offres ──
    $page = (string) file_get_contents($root . '/app/Legacy/user_offres_emploi.php');
    ok(str_contains($page, 'id="jsHead"') && str_contains($page, 'id="jsVillesList"') && str_contains($page, 'data-horspays'), 'page : en-tête collant (catégories + formulaire), villes du pays, proposition « Chercher au … »');
    ok(! preg_match("/var COLORS = \\[[^\\]]*#(f59e0b|ec4899|8bc34a|14b8a6|ef4444)/", $page), 'logos des offres : teintes de bleu seulement');

    // ── administration ──
    $adm = (string) file_get_contents($root . '/app/Legacy/admin_offres_emploi.php');
    ok(str_contains($adm, 'class="toolbar ao-bar"') && str_contains($adm, 'id="offPays"') && ! str_contains($adm, 'id="tabBtn-sources"') && str_contains($adm, 'Pays::nom($aoPays)'),
        'admin offres : cartes comme côté utilisateur, barre collante, filtre pays en noms complets, onglet « Sources » retiré');
    $sup = (string) file_get_contents($root . '/app/Legacy/admin_support.php');
    ok(str_contains($sup, 'id="asAttach"') && str_contains($sup, 'id="asPhoto"') && str_contains($sup, 'id="asEmojiBtn"') && str_contains($sup, 'SupportAttachments::store($user_id'), 'admin support : fichier, photo, emoji, pouce levé (mêmes règles que le formulaire des utilisateurs)');
    ok(str_contains($sup, '}, 2000);') && str_contains($sup, '!loadBusy'), 'admin support : actualisation toutes les 2 s, jamais deux requêtes à la fois (plus de 429)');
    $set = (string) file_get_contents($root . '/app/Legacy/admin_settings.php');
    $sub = (string) file_get_contents($root . '/app/Legacy/admin_subscriptions_index.php');
    ok(! str_contains($set, "'premier_cv_gratuit'        => isset") && str_contains($sub, 'Legacy/admin__services_unite.php') && str_contains((string) file_get_contents($root . '/app/Legacy/admin__services_unite.php'), 'data-pg="<?= $cle ?>"'), 'gratuité du premier CV / portfolio : réglée dans Abonnements, plus écrasée par Paramètres');

    // ── portfolios ──
    $pf = (string) file_get_contents($root . '/resources/views/user/portfolio-editor.php');
    $pf .= (string) file_get_contents($root . '/resources/views/user/partials/portfolio-list.php');   // liste « Mes portfolios » (D-051)
    ok(str_contains($pf, "'pf-editor-mode' : 'pf-list-mode'") && str_contains($pf, '/utilisateur/portfolios?nouveau=1'), 'portfolios : la liste d\'abord, le formulaire après « Nouveau portfolio » (comme « Mes CV »)');
    ok(! str_contains($pf, "rgba(16,24,40,.08);');") && str_contains($pf, "rgba(16,24,40,.08)'].join(';');"), 'éditeur de portfolio : script principal de nouveau valide (« ].join(\';\') » rétabli)');
});
