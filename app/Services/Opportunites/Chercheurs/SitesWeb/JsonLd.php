<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Chercheurs\SitesWeb;

use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Noyau\LecteurWeb;
use App\Services\Opportunites\Noyau\ResultatBrut;
use App\Services\Opportunites\Noyau\Texte;

/**
 * Données structurées schema.org JobPosting (spécification § 7.5 module 2, test 11) : titre, employeur, lieu, dates,
 * type de contrat et description, sans rien deviner et sans IA. Voie prioritaire sur toute page lue.
 */
final class JsonLd
{
    /**
     * @return list<array{titre:string, employeur:string, lieu:string, pays:string, date:string, date_limite:string, contrat:string,
     *                    description:string, url:string, logo:string, teletravail:bool, site_employeur:string}>
     */
    public static function extraire(string $html, string $base = ''): array
    {
        if (! preg_match_all('#<script[^>]+type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $html, $m)) {
            return [];
        }
        $out = [];
        foreach ($m[1] as $json) {
            $json = trim($json);
            $d = json_decode($json, true);
            if (! is_array($d)) {
                $d = json_decode(html_entity_decode($json, ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);
            }
            if (is_array($d)) {
                self::parcourir($d, $base, $out, 0);
            }
        }

        return array_values($out);
    }

    private static function parcourir(array $d, string $base, array &$out, int $profondeur): void
    {
        if ($profondeur > 6 || count($out) >= 60) {
            return;
        }
        $type = $d['@type'] ?? '';
        $types = is_array($type) ? $type : [$type];
        if (in_array('JobPosting', array_map('strval', $types), true)) {
            $o = self::offre($d, $base);
            if ($o !== null) {
                $out[$o['url'] !== '' ? $o['url'] : sha1($o['titre'] . $o['employeur'])] = $o;
            }

            return;
        }
        foreach ($d as $v) {
            if (is_array($v)) {
                self::parcourir($v, $base, $out, $profondeur + 1);
            }
        }
    }

    private static function offre(array $d, string $base): ?array
    {
        $titre = trim(strip_tags(html_entity_decode((string) self::texte($d['title'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        if ($titre === '') {
            return null;
        }
        $org = $d['hiringOrganization'] ?? [];
        $employeur = is_array($org) ? (string) self::texte($org['name'] ?? '') : (string) self::texte($org);
        $siteEmployeur = is_array($org) ? (string) self::texte($org['sameAs'] ?? ($org['url'] ?? '')) : '';
        $lieux = $d['jobLocation'] ?? [];
        $lieux = is_array($lieux) && array_is_list($lieux) ? $lieux : [$lieux];
        $lieu = '';
        $pays = '';
        foreach ($lieux as $l) {
            $a = is_array($l) ? ($l['address'] ?? $l) : [];
            if (is_string($a)) {
                $lieu = $lieu !== '' ? $lieu : $a;
                continue;
            }
            if (! is_array($a)) {
                continue;
            }
            $ville = trim((string) self::texte($a['addressLocality'] ?? ''));
            $region = trim((string) self::texte($a['addressRegion'] ?? ''));
            $lieu = $lieu !== '' ? $lieu : trim($ville . ($region !== '' && $region !== $ville ? ', ' . $region : ''), ', ');
            $c = $a['addressCountry'] ?? '';
            $pays = $pays !== '' ? $pays : (string) (is_array($c) ? self::texte($c['name'] ?? '') : $c);
        }
        $teletravail = strtoupper((string) self::texte($d['jobLocationType'] ?? '')) === 'TELECOMMUTE';
        $contrat = $d['employmentType'] ?? '';
        $contrat = is_array($contrat) ? implode(' ', array_map('strval', array_filter($contrat, 'is_scalar'))) : (string) $contrat;
        $url = (string) self::texte($d['url'] ?? '');
        if ($url !== '' && $base !== '') {
            $url = LecteurWeb::absolue($url, $base);
        }
        $logo = is_array($org) ? (string) self::texte($org['logo'] ?? '') : '';

        return [
            'titre' => mb_substr($titre, 0, 255),
            'employeur' => mb_substr(trim(strip_tags($employeur)), 0, 190),
            'lieu' => mb_substr(trim(strip_tags($lieu)), 0, 190),
            'pays' => mb_substr(trim(strip_tags($pays)), 0, 80),
            'date' => self::date($d['datePosted'] ?? ''),
            'date_limite' => self::date($d['validThrough'] ?? ''),
            'contrat' => mb_substr(str_replace('_', ' ', $contrat), 0, 60),
            'description' => mb_substr(JobSearchEngine::toText((string) self::texte($d['description'] ?? '')), 0, 20000),
            'url' => $url !== '' ? Texte::urlPropre($url) : '',
            'logo' => preg_match('#^https://#', $logo) ? mb_substr($logo, 0, 600) : '',
            'teletravail' => $teletravail,
            'site_employeur' => preg_match('#^https?://#i', $siteEmployeur) ? $siteEmployeur : '',
        ];
    }

    /** Valeur texte d'un champ JSON-LD (chaîne, nombre, objet {name}/{@value}, ou première valeur d'une liste). */
    private static function texte(mixed $v): string
    {
        if (is_string($v) || is_int($v) || is_float($v)) {
            return (string) $v;
        }
        if (is_array($v)) {
            if (array_is_list($v)) {
                return $v === [] ? '' : self::texte($v[0]);
            }

            return self::texte($v['name'] ?? ($v['@value'] ?? ($v['url'] ?? ($v['@id'] ?? ''))));
        }

        return '';
    }

    private static function date(mixed $v): string
    {
        $s = trim(self::texte($v));
        $t = $s !== '' && preg_match('/\d{4}/', $s) ? strtotime($s) : false;

        return $t ? date('Y-m-d', $t) : '';
    }

    /** Offre JSON-LD → résultat pour le pipeline (structuré : aucune IA nécessaire). */
    public static function resultat(array $j, string $chercheur, string $source, string $urlRepli = '', ?int $formuleId = null): ResultatBrut
    {
        $url = $j['url'] !== '' ? $j['url'] : Texte::urlPropre($urlRepli);

        return new ResultatBrut($chercheur, 'sites_web', $j['titre'], $j['description'], $url, [
            'structuree' => true, 'employeur' => $j['employeur'], 'lieu' => $j['lieu'], 'date' => $j['date'], 'date_limite' => $j['date_limite'],
            'contrat' => $j['contrat'], 'logo' => $j['logo'], 'teletravail' => $j['teletravail'], 'pays_annonce' => $j['pays'],
        ], $formuleId, mb_substr($source, 0, 120));
    }
}
