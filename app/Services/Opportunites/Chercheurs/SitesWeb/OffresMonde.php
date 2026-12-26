<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Chercheurs\SitesWeb;

use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Classement\Intitules;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\LecteurWeb;
use App\Services\Opportunites\Noyau\ResultatBrut;
use App\Services\Opportunites\Noyau\Texte;
use App\Services\Opportunites\Noyau\Traduction;

/**
 * Offres à distance ouvertes au pays cherché (D-086) : API publique et gratuite de Himalayas, sans clé, avec un filtre par pays.
 * N'importe quel pays a donc de vraies offres, même sans crédit de recherche. Conditions du service : lien « applicationLink »
 * laissé tel quel, source citée sur l'offre, offre retirée à sa date de fin, jamais transmise à un autre site d'emploi.
 */
final class OffresMonde
{
    public const SOURCE = 'Himalayas';

    private const URL = 'https://himalayas.app/jobs/api/search';

    public static function disponible(Contexte $c): bool
    {
        return $c->ville === '' || $c->palier >= 2 ? in_array($c->service, ['emploi', 'stage'], true) : false;   // ville précisée : la ville d'abord
    }

    /** @return list<ResultatBrut>|null  null si l'API ne répond pas */
    public static function lire(Contexte $c): ?array
    {
        $metier = trim($c->metier);
        $en = Traduction::metier($metier, 'en') ?? $metier;
        $p = ['country' => $c->pays, 'sort' => $metier === '' ? 'recent' : 'relevant', 'page' => max(1, $c->palier)];
        if ($en !== '') {
            $p['q'] = $en;
        }
        if ($c->service === 'stage') {
            $p['q'] = trim('intern ' . $en);
        }
        $d = LecteurWeb::json(self::URL . '?' . http_build_query($p));
        if ($d === null) {
            return null;
        }
        $code = $metier !== '' ? (Intitules::reperer($metier)['code'] ?? null) : null;
        $mots = Texte::motsIsoles($en . ' ' . $metier);
        $out = [];
        foreach ((array) ($d['jobs'] ?? []) as $j) {
            $titre = trim((string) ($j['title'] ?? ''));
            $lien = (string) ($j['applicationLink'] ?? '');
            if ($titre === '' || ! preg_match('#^https://himalayas\.app/#', $lien) || (int) ($j['expiryDate'] ?? 0) < time()) {
                continue;
            }
            // l'API élargit beaucoup : seules les offres du métier cherché sont gardées
            $t = Texte::normaliser($titre);
            if ($metier !== '' && ! ($code !== null && (Intitules::reperer($titre)['code'] ?? '') === $code)
                && array_filter($mots, fn ($m) => str_contains(' ' . $t . ' ', ' ' . $m . ' ')) === []) {
                continue;
            }
            $ouverts = [];
            foreach ((array) ($j['locationRestrictions'] ?? []) as $n) {
                $code2 = is_string($n) ? JobSearchEngine::resolveCountry($n) : null;
                if ($code2 !== null) {
                    $ouverts[$code2] = true;
                }
            }
            if (($j['locationRestrictions'] ?? []) !== [] && $ouverts === []) {
                continue;   // pays illisibles : on ne prétend pas que l'offre est ouverte ici
            }
            $out[] = new ResultatBrut('lectures', 'sites_web', $titre, JobSearchEngine::toText((string) ($j['description'] ?? ($j['excerpt'] ?? ''))), $lien, [
                'structuree' => true, 'teletravail' => true,
                'pays_ouverts' => $ouverts === [] ? '*' : ',' . implode(',', array_keys($ouverts)) . ',',
                'employeur' => (string) ($j['companyName'] ?? ''),
                'lieu' => 'Télétravail',
                'date' => date('Y-m-d', (int) ($j['pubDate'] ?? time())),
                'date_limite' => date('Y-m-d', (int) $j['expiryDate']),
                'contrat' => (string) ($j['employmentType'] ?? ''),
                'logo' => (string) ($j['companyLogo'] ?? ''),
            ], null, 'himalayas.app');
        }

        return $out;
    }
}
