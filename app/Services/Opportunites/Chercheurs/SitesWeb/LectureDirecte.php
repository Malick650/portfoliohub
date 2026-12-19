<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Chercheurs\SitesWeb;

use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\LecteurWeb;
use App\Services\Opportunites\Noyau\ResultatBrut;
use App\Services\Opportunites\Noyau\Texte;
use App\Services\Opportunites\Services\Registre as Services;
use App\Services\Opportunites\Sources\Repertoire;
use Illuminate\Support\Facades\DB;

/**
 * Lecture directe gratuite d'une source web (spécification § 7.5 module 1) :
 *  1. lit la page de liste (config_lecture.url_liste), avec ETag / Last-Modified : une page inchangée ne coûte presque rien ;
 *  2. JSON-LD JobPosting de la page d'abord (rien à deviner) ;
 *  3. sinon les liens d'offres : motif appris (config_lecture.motif_lien) ou repérage prudent (texte d'offre, adresse
 *     « /offre/ », « /job/ », numéro d'annonce) ; seuls les liens du métier cherché sont gardés ;
 *  4. lit chaque offre NOUVELLE (adresse absente de la base), JSON-LD d'abord, sinon le texte de la page.
 * Le motif des liens est appris à partir des offres valides : pas d'IA pour ça.
 */
final class LectureDirecte
{
    /**
     * @return array{resultats:list<ResultatBrut>, liens:list<string>, inchange:bool, bloque?:bool}|null  null si la source ne répond pas
     */
    public static function lire(object $source, Contexte $c, int $maxOffres, float $finAvant): ?array
    {
        $cfg = Repertoire::config($source->config_lecture);
        $urlListe = (string) ($cfg['url_liste'] ?? '');
        if ($urlListe === '') {
            return null;
        }
        $etag = (array) ($cfg['etags'][$urlListe] ?? []);
        $page = LecteurWeb::lire($urlListe, ['etag' => (string) ($etag['etag'] ?? ''), 'modifie' => (string) ($etag['modifie'] ?? '')]);
        if ($page !== null && in_array($page['code'], [401, 403, 429], true)) {
            // le site refuse notre robot : on ne contourne jamais une protection, il ne sera plus atteint que par Google (§ 7.5)
            return ['resultats' => [], 'liens' => [], 'inchange' => false, 'bloque' => true];
        }
        if ($page === null || ($page['code'] !== 200 && $page['code'] !== 304)) {
            return null;
        }
        if ($page['etag'] !== '' || $page['modifie'] !== '') {
            Repertoire::configurer((int) $source->id, ['etags' => [$urlListe => ['etag' => $page['etag'], 'modifie' => $page['modifie']]]]);
        }
        if ($page['code'] === 304) {
            return ['resultats' => [], 'liens' => [], 'inchange' => true];
        }
        $html = $page['corps'];
        $mots = self::motsDuMetier($c);
        $out = [];
        // 2. JSON-LD de la page de liste
        foreach (JsonLd::extraire($html, $page['url']) as $j) {
            if (self::duMetier($j['titre'] . ' ' . mb_substr($j['description'], 0, 400), $mots) && ! self::connue($j['url'])) {
                $out[] = JsonLd::resultat($j, 'lectures', (string) $source->identifiant, $page['url']);
            }
        }
        $liens = self::liens($html, $page['url']);
        if ($out !== []) {
            return ['resultats' => array_slice($out, 0, 40), 'liens' => array_keys($liens), 'inchange' => false];
        }
        // 3. liens d'offres
        $motif = (string) ($cfg['motif_lien'] ?? '');
        $hote = Texte::domaine($page['url']);
        $candidats = [];
        foreach ($liens as $url => $texte) {
            if (Texte::domaine($url) !== $hote && ! str_ends_with(Texte::domaine($url), '.' . $hote)) {
                continue;
            }
            $chemin = (string) parse_url($url, PHP_URL_PATH);
            $offre = $motif !== '' ? str_starts_with($chemin, $motif) && rtrim($chemin, '/') !== rtrim($motif, '/')
                : self::ressembleAUneOffre($texte, $chemin, $c);
            if ($offre && self::duMetier($texte . ' ' . $chemin, $mots) && $url !== $page['url'] && ! self::connue($url)) {
                $candidats[$url] = $texte;
            }
        }
        // 4. lecture des offres nouvelles
        foreach (array_slice($candidats, 0, max(0, $maxOffres), true) as $url => $texte) {
            if (microtime(true) > $finAvant) {
                break;
            }
            $r = self::lireOffre($url, $texte, (string) $source->identifiant);
            if ($r !== null) {
                $out[] = $r;
            }
        }

        return ['resultats' => $out, 'liens' => array_keys($liens), 'inchange' => false];
    }

    /** Une page d'offre → résultat (JSON-LD, sinon titre et description de la page). */
    public static function lireOffre(string $url, string $texteLien, string $source): ?ResultatBrut
    {
        $p = LecteurWeb::lire($url);
        if ($p === null || $p['code'] !== 200 || $p['corps'] === '') {
            return null;
        }
        $jl = JsonLd::extraire($p['corps'], $p['url']);
        if ($jl !== []) {
            return JsonLd::resultat($jl[0], 'lectures', $source, $url);
        }
        $desc = JobSearchEngine::extractDescription($p['corps']);
        if (JobSearchEngine::isErrorPage($desc)) {
            return null;
        }
        $titre = '';
        if (preg_match('#<h1\b[^>]*>(.*?)</h1>#is', $p['corps'], $m)) {
            $titre = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
        if ($titre === '' && preg_match('#<title\b[^>]*>(.*?)</title>#is', $p['corps'], $m)) {
            $titre = trim(preg_split('/\s[|\-–]\s/u', html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'))[0] ?? '');
        }
        // un <h1> qui ne porte que le nom du site (« mediacongo.net ») n'est pas un intitulé : le texte du lien d'offre le remplace
        $nomSite = Texte::normaliser(Texte::domaine($url));
        $nt = Texte::normaliser($titre);
        if ($titre === '' || $nt === $nomSite || str_replace(' ', '.', $nt) === $nomSite || str_word_count($nt) < 1) {
            $titre = $texteLien;
        }

        return new ResultatBrut('lectures', 'sites_web', mb_substr((string) preg_replace('/\s+/', ' ', $titre), 0, 255), mb_substr($desc, 0, 6000), Texte::urlPropre($url),
            ['lien_offre' => true], null, $source);
    }

    /** Liens d'une page : adresse absolue → texte du lien (le plus long vu). @return array<string,string> */
    public static function liens(string $html, string $base): array
    {
        $out = [];
        if (! preg_match_all('#<a\b[^>]*\bhref\s*=\s*(["\'])(.*?)\1[^>]*>(.*?)</a>#is', $html, $m, PREG_SET_ORDER)) {
            return [];
        }
        foreach (array_slice($m, 0, 1500) as $x) {
            $url = LecteurWeb::absolue($x[2], $base);
            if ($url === '' || ! preg_match('#^https?://#i', $url)) {
                continue;
            }
            $url = (string) preg_replace('/#.*$/', '', $url);
            $texte = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($x[3]), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            if (! isset($out[$url]) || mb_strlen($texte) > mb_strlen($out[$url])) {
                $out[$url] = mb_substr($texte, 0, 200);
            }
        }

        return $out;
    }

    /** Lien d'offre sans motif appris : texte d'offre, ou chemin « offre / job / emploi / poste… », ou numéro d'annonce. */
    private static function ressembleAUneOffre(string $texte, string $chemin, Contexte $c): bool
    {
        if (str_word_count(Texte::normaliser($texte)) < 2 || JobSearchEngine::notAnOffer($texte) || JobSearchEngine::isListingPage($texte, $chemin)) {
            return false;
        }
        $parChemin = (bool) preg_match('#/(offres?|jobs?|emplois?|postes?|recrutements?|vacanc[a-z]*|careers?|carrieres?|stages?|bourses?|annonces?|opportunit[a-z]*)[/-][^/]+#i', $chemin)
            || (bool) preg_match('#[/-]\d{4,}(\.html?)?/?$#', $chemin);

        return $parChemin || Services::get($c->service)->signal($texte, '') >= 40;
    }

    /** Mots du métier et des synonymes (4 lettres au moins) ; liste vide = pas de filtre (recherche « emploi »). @return list<string> */
    private static function motsDuMetier(Contexte $c): array
    {
        $mots = [];
        foreach (array_merge([$c->metier], $c->synonymes) as $v) {
            foreach (explode(' ', Texte::normaliser((string) $v)) as $w) {
                if (strlen($w) >= 4 && ! in_array($w, ['emploi', 'stage', 'bourse', 'offre', 'poste'], true)) {
                    $mots[] = substr($w, 0, 6);   // racine : « comptable » / « comptabilité » se rejoignent
                }
            }
        }

        return array_values(array_unique($mots));
    }

    /** @param list<string> $mots */
    private static function duMetier(string $texte, array $mots): bool
    {
        if ($mots === []) {
            return true;
        }
        $n = str_replace('-', ' ', Texte::normaliser($texte));
        foreach ($mots as $m) {
            if (str_contains($n, $m)) {
                return true;
            }
        }

        return false;
    }

    private static function connue(string $url): bool
    {
        if ($url === '') {
            return false;
        }
        $u = mb_substr(Texte::urlPropre($url), 0, 600);

        return DB::table('job_offers')->where('lien_source', $u)->orWhere('lien_origine', $u)->exists();
    }

    /**
     * Motif des liens d'offres appris à partir des offres valides d'une source (préfixe de chemin commun à au moins
     * 2 offres : « /offre/ », « /emploi/ »…). Rangé dans config_lecture.motif_lien, sans IA.
     *
     * @param  list<string>  $urlsValides
     */
    public static function apprendreMotif(int $sourceId, array $urlsValides): void
    {
        $compte = [];
        foreach ($urlsValides as $u) {
            $seg = explode('/', trim((string) parse_url($u, PHP_URL_PATH), '/'));
            if (count($seg) >= 2 && $seg[0] !== '' && ! preg_match('/^\d+$/', $seg[0])) {
                $compte['/' . $seg[0] . '/'] = ($compte['/' . $seg[0] . '/'] ?? 0) + 1;
            }
        }
        arsort($compte);
        $motif = (string) array_key_first($compte);
        if ($motif !== '' && $compte[$motif] >= 2) {
            Repertoire::configurer($sourceId, ['motif_lien' => $motif]);
        }
    }
}
