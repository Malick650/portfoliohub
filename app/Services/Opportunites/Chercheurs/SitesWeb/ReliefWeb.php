<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Chercheurs\SitesWeb;

use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\LecteurWeb;
use App\Services\Opportunites\Noyau\Pays;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Noyau\ResultatBrut;
use App\Services\Opportunites\Noyau\Texte;

/**
 * ReliefWeb (spécification § 7.5 module 4) : API publique et gratuite des offres des ONG et de l'ONU, très utile pour
 * l'Afrique. Filtre par pays (country.iso3) et par métier. Le paramètre appname est obligatoire chez ReliefWeb :
 * tant qu'il n'est pas réglé en administration (site_config « opportunites.reliefweb_appname »), ReliefWeb n'est pas lu.
 */
final class ReliefWeb
{
    public static function disponible(Contexte $c): bool
    {
        return trim((string) Reglages::get('reliefweb_appname', '')) !== '' && Pays::iso3($c->pays) !== '' && in_array($c->service, ['emploi', 'stage'], true);
    }

    public static function url(Contexte $c): string
    {
        $p = [
            'appname' => trim((string) Reglages::get('reliefweb_appname', '')),
            'profile' => 'full', 'preset' => 'latest', 'limit' => 20,
            'filter' => ['operator' => 'AND', 'conditions' => array_values(array_filter([
                ['field' => 'country.iso3', 'value' => Pays::iso3($c->pays)],
                $c->service === 'stage' ? ['field' => 'type.name', 'value' => 'Internship'] : null,
            ]))],
        ];
        $q = trim($c->metier);
        if ($q !== '') {
            $p['query'] = ['value' => $q, 'fields' => ['title', 'body'], 'operator' => 'OR'];
        }

        return rtrim((string) Reglages::get('reliefweb_url', 'https://api.reliefweb.int/v2/jobs'), '?') . '?' . http_build_query($p);
    }

    /** @return list<ResultatBrut>|null  null si l'API ne répond pas */
    public static function lire(Contexte $c): ?array
    {
        if (! self::disponible($c)) {
            return [];
        }
        $d = LecteurWeb::json(self::url($c));
        if ($d === null) {
            return null;
        }
        $out = [];
        foreach ((array) ($d['data'] ?? []) as $item) {
            $f = (array) ($item['fields'] ?? []);
            $titre = trim((string) ($f['title'] ?? ''));
            $lien = Texte::urlPropre((string) ($f['url_alias'] ?? ($f['url'] ?? ($item['href'] ?? ''))));
            if ($titre === '' || ! preg_match('#^https://#', $lien)) {
                continue;
            }
            $ville = (string) ($f['city'][0]['name'] ?? '');
            $out[] = new ResultatBrut('lectures', 'sites_web', $titre, JobSearchEngine::toText((string) ($f['body-html'] ?? ($f['body'] ?? ''))), $lien, [
                'structuree' => true,
                'employeur' => (string) ($f['source'][0]['name'] ?? ($f['source'][0]['shortname'] ?? '')),
                'lieu' => trim($ville . ($ville !== '' ? ', ' : '') . (string) ($f['country'][0]['name'] ?? ''), ', '),
                'date' => self::date((string) ($f['date']['created'] ?? '')),
                'date_limite' => self::date((string) ($f['date']['closing'] ?? '')),
                'contrat' => (string) ($f['type'][0]['name'] ?? ''),
            ], null, 'reliefweb.int');
        }

        return $out;
    }

    private static function date(string $s): string
    {
        $t = $s !== '' ? strtotime($s) : false;

        return $t ? date('Y-m-d', $t) : '';
    }
}
