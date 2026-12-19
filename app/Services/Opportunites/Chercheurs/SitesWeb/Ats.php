<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Chercheurs\SitesWeb;

use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\LecteurWeb;
use App\Services\Opportunites\Noyau\Pays;
use App\Services\Opportunites\Noyau\ResultatBrut;
use App\Services\Opportunites\Noyau\Texte;

/**
 * Logiciels de recrutement publics (spécification § 7.5 module 3) : listes JSON gratuites de Greenhouse, Lever,
 * SmartRecruiters et Workable. Le type d'ATS est repéré sur les pages lues (liens vers ces domaines) ;
 * seules les offres du pays de la chasse sont gardées.
 */
final class Ats
{
    /** Liens d'une page → ATS repérés. @param list<string> $liens  @return list<array{type:string, entreprise:string}> */
    public static function depuisLiens(array $liens): array
    {
        $motifs = [
            'greenhouse' => '#^https?://(?:boards|job-boards)(?:\.eu)?\.greenhouse\.io/(?:embed/job_board\?for=)?([A-Za-z0-9_-]+)#i',
            'lever' => '#^https?://jobs\.(?:eu\.)?lever\.co/([A-Za-z0-9_.-]+)#i',
            'smartrecruiters' => '#^https?://(?:careers|jobs)\.smartrecruiters\.com/([A-Za-z0-9_-]+)#i',
            'workable' => '#^https?://apply\.workable\.com/([A-Za-z0-9_-]+)#i',
        ];
        $out = [];
        foreach ($liens as $l) {
            foreach ($motifs as $type => $m) {
                if (preg_match($m, (string) $l, $x)) {
                    $e = strtolower($x[1]);
                    if (! in_array($e, ['api', 'embed', 'j', 'jobs', 'v1'], true)) {
                        $out[$type . ':' . $e] = ['type' => $type, 'entreprise' => $e];
                    }
                }
            }
        }

        return array_values($out);
    }

    public static function urlListe(string $type, string $entreprise): string
    {
        $e = rawurlencode($entreprise);

        return match ($type) {
            'greenhouse' => 'https://boards-api.greenhouse.io/v1/boards/' . $e . '/jobs?content=true',
            'lever' => 'https://api.lever.co/v0/postings/' . $e . '?mode=json',
            'smartrecruiters' => 'https://api.smartrecruiters.com/v1/companies/' . $e . '/postings',
            'workable' => 'https://apply.workable.com/api/v1/widget/accounts/' . $e,
            default => '',
        };
    }

    /** Offres de l'ATS situées dans le pays de la chasse. @return list<ResultatBrut>|null  null si l'API ne répond pas */
    public static function lire(string $type, string $entreprise, Contexte $c): ?array
    {
        $url = self::urlListe($type, $entreprise);
        $d = $url !== '' ? LecteurWeb::json($url) : null;
        if ($d === null) {
            return null;
        }
        $offres = match ($type) {
            'greenhouse' => array_map(fn ($j) => [
                'titre' => $j['title'] ?? '', 'url' => $j['absolute_url'] ?? '', 'lieu' => $j['location']['name'] ?? '', 'date' => $j['updated_at'] ?? '',
                'texte' => html_entity_decode((string) ($j['content'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'employeur' => $j['company_name'] ?? '', 'contrat' => '',
            ], (array) ($d['jobs'] ?? [])),
            'lever' => array_map(fn ($j) => [
                'titre' => $j['text'] ?? '', 'url' => $j['hostedUrl'] ?? '', 'lieu' => $j['categories']['location'] ?? '',
                'date' => isset($j['createdAt']) && is_numeric($j['createdAt']) ? date('Y-m-d', (int) ($j['createdAt'] / 1000)) : '',
                'texte' => (string) ($j['descriptionPlain'] ?? ($j['description'] ?? '')), 'employeur' => '', 'contrat' => $j['categories']['commitment'] ?? '',
            ], array_is_list($d) ? $d : []),
            'smartrecruiters' => array_map(fn ($j) => [
                'titre' => $j['name'] ?? '', 'url' => isset($j['id']) ? 'https://jobs.smartrecruiters.com/' . rawurlencode($entreprise) . '/' . rawurlencode((string) $j['id']) : '',
                'lieu' => trim(($j['location']['city'] ?? '') . ', ' . strtoupper((string) ($j['location']['country'] ?? '')), ', '), 'date' => $j['releasedDate'] ?? '',
                'texte' => '', 'employeur' => $j['company']['name'] ?? '', 'contrat' => $j['typeOfEmployment']['label'] ?? '',
            ], (array) ($d['content'] ?? [])),
            'workable' => array_map(fn ($j) => [
                'titre' => $j['title'] ?? '', 'url' => $j['url'] ?? ($j['shortlink'] ?? ''), 'lieu' => trim(($j['city'] ?? '') . ', ' . ($j['country'] ?? ''), ', '),
                'date' => $j['published_on'] ?? ($j['created_at'] ?? ''), 'texte' => (string) ($j['description'] ?? ''), 'employeur' => $d['name'] ?? '',
                'contrat' => $j['employment_type'] ?? '',
            ], (array) ($d['jobs'] ?? [])),
            default => [],
        };
        $out = [];
        foreach ($offres as $o) {
            $titre = trim((string) $o['titre']);
            $lien = Texte::urlPropre((string) $o['url']);
            if ($titre === '' || $lien === '' || ! self::dansLePays((string) $o['lieu'], $c->pays)) {
                continue;
            }
            $out[] = new ResultatBrut('lectures', 'sites_web', $titre, JobSearchEngine::toText((string) $o['texte']), $lien, [
                'structuree' => true, 'employeur' => (string) ($o['employeur'] !== '' ? $o['employeur'] : ucfirst($entreprise)), 'lieu' => (string) $o['lieu'],
                'date' => self::date((string) $o['date']), 'contrat' => (string) $o['contrat'],
            ], null, Texte::domaine($lien));
            if (count($out) >= 40) {
                break;
            }
        }

        return $out;
    }

    /** Lieu de l'offre dans le pays ? (code ISO, nom français ou anglais du pays). */
    public static function dansLePays(string $lieu, string $pays): bool
    {
        $n = ' ' . Texte::normaliser($lieu) . ' ';
        if (trim($n) === '') {
            return false;
        }
        if (preg_match('/[\s,]' . strtolower($pays) . '\s*$/', ' ' . strtolower(trim($lieu)))) {
            return true;
        }
        foreach ([Pays::nom($pays), Pays::localisation($pays)] as $nom) {
            $nom = Texte::normaliser($nom);
            if ($nom !== '' && str_contains($n, ' ' . $nom . ' ')) {
                return true;
            }
        }
        // ville du pays seule (« Cotonou ») : le pays reconnu à partir du dernier morceau du lieu
        $morceaux = array_map('trim', explode(',', $lieu));

        return JobSearchEngine::resolveCountry((string) end($morceaux)) === $pays;
    }

    private static function date(string $s): string
    {
        $t = $s !== '' && preg_match('/\d{4}/', $s) ? strtotime($s) : false;

        return $t ? date('Y-m-d', $t) : '';
    }
}
