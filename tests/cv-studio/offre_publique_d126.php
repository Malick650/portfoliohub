<?php

/** Page publique d'une offre de recruteur (D-126). Chargé après opportunites_relation.php (mêmes tables). */

use App\Services\Seo\OffrePublique;
use App\Support\Seo\Referencement;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

group('Offres de recruteurs — page publique relue, Google Emploi (D-126)', function () {
    $cache = Cache::get('ph.settings');
    Cache::put('ph.settings', (array) $cache, 600);
    $kernel = app(\Illuminate\Contracts\Http\Kernel::class);
    $get = fn (string $u) => $kernel->handle(\Illuminate\Http\Request::create($u, 'GET'));
    $jour = date('Y-m-d H:i:s', max(time(), strtotime(OffrePublique::DEPUIS) + 60));
    $nouvelle = function (array $o = [], array $d = []) use ($jour) {
        $id = (int) DB::table('job_offers')->insertGetId($o + ['titre' => 'Comptable <script>x</script>', 'employeur' => 'Cabinet Essai', 'ville' => 'Cotonou', 'lieu' => 'Cotonou', 'pays' => 'BJ', 'canal' => 'depot', 'statut' => 'actif', 'type_contrat' => 'Stage',
            'description' => "Tenue des comptes et déclarations.\n\nTrois ans d’expérience.\n\nCandidatures : rh@essai.example", 'lien_source' => 'javascript:alert(1)', 'empreinte' => sha1(uniqid('', true)), 'created_at' => now()]);
        DB::table('depots_offres')->insert($d + ['offre_id' => $id, 'jeton_hash' => hash('sha256', 'j' . $id), 'contact_email' => 'rh@essai.example', 'statut' => 'publie', 'expire_le' => date('Y-m-d H:i:s', strtotime($jour) + 30 * 86400), 'created_at' => $jour]);

        return $id;
    };
    Cache::forget('seo.offres.publiques');
    $id = $nouvelle();
    $chemin = '/' . OffrePublique::chemin($id, 'Comptable <script>x</script>');
    eq([$get($chemin)->getStatusCode(), OffrePublique::liste()], [410, []], 'offre déposée mais pas relue : aucune page publique');
    ok(OffrePublique::decider($id, true) && ! OffrePublique::decider($id, true), 'ouverte une seule fois par l’administrateur');
    $r = $get($chemin);
    $h = $r->getContent();
    eq([$r->getStatusCode(), $r->headers->get('X-Robots-Tag')], [200, null], 'offre relue : page ouverte aux moteurs');
    ok(! str_contains($h, '<script>x') && ! str_contains($h, 'javascript:alert'), 'titre protégé, lien dangereux jamais affiché');
    preg_match('#ld\+json">(.*?)</script>#s', $h, $m);
    $j = json_decode($m[1] ?? '', true)['@graph'][0] ?? [];
    eq([$j['@type'] ?? '', $j['hiringOrganization']['name'] ?? '', $j['jobLocation']['address']['addressCountry'] ?? '', $j['employmentType'] ?? '', isset($j['validThrough'], $j['datePosted'], $j['description']), isset($j['baseSalary'])],
        ['JobPosting', 'Cabinet Essai', 'BJ', 'INTERN', true, false], 'données Google Emploi complètes, sans salaire inventé');
    ok(str_contains($j['description'], 'Trois ans') && ! str_contains($j['description'], 'rh@essai') && str_contains($h, 'mailto:rh@essai.example'), 'contacts sur la page, pas dans la description');
    eq([$get("/offre/$id-autre-titre")->getStatusCode(), $get('/offre/999999-rien')->getStatusCode()], [301, 410], 'adresse unique ; offre inconnue : terminée');
    ok(str_contains(Referencement::plan(), $chemin . '<'), 'offre ouverte : dans le plan du site');
    $copie = $nouvelle(['canal' => 'web'], ['statut' => 'page']);
    $finie = $nouvelle(['date_limite' => date('Y-m-d', time() - 86400)], ['statut' => 'page']);
    $avant = $nouvelle([], ['statut' => 'page', 'created_at' => '2026-12-20 10:00:00']);
    eq([OffrePublique::trouver($copie), OffrePublique::trouver($finie), OffrePublique::trouver($avant)], [null, null, null], 'jamais une annonce copiée, finie, ou déposée avant que les recruteurs soient prévenus');
    ok(OffrePublique::retirer((object) ['offre_id' => $id]) && $get($chemin)->getStatusCode() === 410 && ! str_contains(Referencement::plan(), $chemin . '<'), 'poste pourvu : page fermée et retirée du plan tout de suite');
    DB::table('depots_offres')->whereIn('offre_id', [$id, $copie, $finie, $avant])->delete();
    DB::table('job_offers')->whereIn('id', [$id, $copie, $finie, $avant])->delete();
    Cache::forget('seo.offres.publiques');
    $cache === null ? Cache::forget('ph.settings') : Cache::put('ph.settings', $cache, 60);
});
