<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Chercheurs\SitesWeb;

use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\LecteurWeb;
use App\Services\Opportunites\Noyau\ResultatBrut;
use App\Services\Opportunites\Noyau\Texte;
use App\Services\Opportunites\Noyau\Villes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Offres africaines de Taf4all, lues avec l'accord de son créateur (donné à l'administrateur, 26/12/2026, D-087).
 * robots.txt du site respecté par LecteurWeb ; chaque offre renvoie à sa page d'origine et la source est citée.
 * Une page = jusqu'à 100 offres déjà propres (intitulé, employeur, ville, dates) : aucun crédit de recherche.
 */
final class Taf4all
{
    public const SOURCE = 'taf4all.fr';

    private const BASE = 'https://www.taf4all.fr/emploi/';

    /** Pays → nom dans les adresses du site. */
    public const PAYS = [
        'BJ' => 'benin', 'BF' => 'burkina-faso', 'CM' => 'cameroun', 'CG' => 'congo-brazzaville', 'CI' => 'cote-ivoire', 'DJ' => 'djibouti', 'GA' => 'gabon', 'GH' => 'ghana',
        'GN' => 'guinee', 'KE' => 'kenya', 'LR' => 'liberia', 'MG' => 'madagascar', 'MW' => 'malawi', 'ML' => 'mali', 'MZ' => 'mozambique', 'NE' => 'niger', 'NG' => 'nigeria',
        'UG' => 'ouganda', 'CF' => 'rca', 'CD' => 'rdc', 'RW' => 'rwanda', 'SN' => 'senegal', 'SL' => 'sierra-leone', 'TZ' => 'tanzanie', 'TD' => 'tchad', 'TG' => 'togo', 'ZM' => 'zambie',
    ];

    public static function disponible(Contexte $c): bool
    {
        return isset(self::PAYS[$c->pays]) && in_array($c->service, ['emploi', 'stage'], true);
    }

    /**
     * Page du métier d'abord, puis pages générales du pays (une page de plus à chaque « chercher plus loin »).
     *
     * @return list<ResultatBrut>
     */
    public static function lire(Contexte $c): array
    {
        $pays = self::PAYS[$c->pays] ?? '';
        if ($pays === '') {
            return [];
        }
        // le site est en français : métier tapé d'abord, puis son nom local (« teacher » en Ouganda)
        $sujets = $c->service === 'stage' && trim($c->metier) === '' ? ['stagiaire'] : array_values(array_unique(array_filter([Str::slug($c->metier), Str::slug($c->metierLocal)])));
        $page = max(1, $c->palier);
        $offres = [];
        foreach ($sujets as $sujet) {
            $offres = array_merge($offres, self::page($pays . '/' . $sujet, $page));
        }
        if (count($offres) < 10) {
            $offres = array_merge($offres, self::page($pays, $page));
        }
        $villes = $c->ville !== '' ? array_map(fn ($v) => Texte::normaliser($v), Villes::ecritures($c->ville)) : [];
        $vus = [];
        $out = [];
        foreach ($offres as $j) {
            $id = (int) ($j['id'] ?? 0);
            $titre = trim((string) ($j['title'] ?? ''));
            $fin = substr((string) ($j['expires_at'] ?? ''), 0, 10);
            if ($id === 0 || $titre === '' || isset($vus[$id]) || ($fin !== '' && $fin < date('Y-m-d'))) {
                continue;
            }
            $vus[$id] = true;
            $ville = trim((string) ($j['city'] ?? ''));
            $lieu = $ville !== '' ? $ville : trim((string) ($j['location'] ?? ''));
            $employeur = trim((string) ($j['company'] ?? ''));
            $out[] = [
                $villes !== [] && in_array(Texte::normaliser($lieu), $villes, true) ? 0 : 1,
                new ResultatBrut('lectures', 'sites_web', $titre, trim($titre . ($employeur !== '' ? ' — ' . $employeur : '') . ($lieu !== '' ? ' — ' . $lieu : '')) . '. Offre publiée sur Taf4all : la description complète est sur la page de l\'offre.',
                    'https://www.taf4all.fr/offre/' . $id . '-' . Str::slug($titre), [
                        'structuree' => true, 'employeur' => $employeur, 'lieu' => $lieu, 'pays_annonce' => (string) ($j['country'] ?? ''),
                        'date' => substr((string) ($j['published_at'] ?? ''), 0, 10), 'date_limite' => $fin,
                    ], null, self::SOURCE),
            ];
        }
        usort($out, fn ($a, $b) => $a[0] <=> $b[0]);   // la ville demandée d'abord

        return array_column($out, 1);
    }

    /** Offres d'une page du site, gardées 6 h : dix personnes qui cherchent la même chose ne la lisent qu'une fois. @return list<array<string,mixed>> */
    private static function page(string $chemin, int $page): array
    {
        $cle = 'opp:taf4all:' . sha1($chemin . '|' . $page);
        $garde = Cache::get($cle);
        if (is_array($garde)) {
            return $garde;
        }
        $r = LecteurWeb::lire(self::BASE . $chemin . ($page > 1 ? '?page=' . $page : ''), ['delai' => 18]);   // pages longues (100 offres) : premier affichage parfois lent
        if ($r === null || $r['code'] !== 200 || ! preg_match('#<script id="__NEXT_DATA__"[^>]*>(.*?)</script>#s', $r['corps'], $m)) {
            if ($r !== null && $r['code'] === 404) {
                Cache::put($cle, [], 86400);
            }

            return [];
        }
        $p = json_decode($m[1], true)['props']['pageProps'] ?? [];
        $jobs = [];
        foreach ((array) ($p['jobs'] ?? []) as $j) {
            if (is_array($j)) {
                $jobs[] = array_intersect_key($j, array_flip(['id', 'title', 'company', 'city', 'location', 'country', 'published_at', 'expires_at']));
            }
        }
        Cache::put($cle, $jobs, 21600);

        return $jobs;
    }
}
