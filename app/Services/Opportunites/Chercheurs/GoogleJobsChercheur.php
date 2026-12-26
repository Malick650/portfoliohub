<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Chercheurs;

use App\Services\Opportunites\Noyau\CacheRequetes;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Pays;
use App\Services\Opportunites\Noyau\Requete;
use App\Services\Opportunites\Noyau\ResultatBrut;
use App\Services\Opportunites\Noyau\Texte;
use App\Services\Opportunites\Services\Service;

/**
 * Offres agrégées par Google (§ 7.6). Résultats structurés : aucune IA nécessaire.
 * La provenance affichée est le site où l'on postule, jamais le nom du moteur (§ 13.0). Pas de bourses.
 */
final class GoogleJobsChercheur implements Chercheur
{
    /**
     * Pays que le service refuse en « gl » pour Google Jobs (liste officielle relevée le 26/12/2026) : la recherche partait et revenait vide.
     * Elle est faite avec un autre « gl » et la position du pays, qui suffit (vérifié : 10 postes d'enseignant à Nairobi), D-086.
     */
    private const GL_REFUSES = [
        'AD', 'AF', 'AL', 'AM', 'AU', 'AZ', 'BA', 'BB', 'BD', 'BG', 'BN', 'BT', 'BW', 'BY', 'CN', 'CY', 'CZ', 'EE', 'ER', 'ET', 'FI', 'FJ', 'GD', 'GE', 'GF', 'GN',
        'GP', 'GQ', 'GW', 'HR', 'HU', 'IE', 'IL', 'IR', 'IS', 'KE', 'KG', 'KH', 'KM', 'KR', 'KZ', 'LA', 'LB', 'LC', 'LI', 'LR', 'LS', 'LT', 'LU', 'LV', 'MC', 'MD',
        'ME', 'MG', 'MK', 'MM', 'MN', 'MQ', 'MR', 'MT', 'MV', 'MW', 'NC', 'NE', 'NO', 'NP', 'NZ', 'PF', 'PG', 'PL', 'RE', 'RO', 'RS', 'SC', 'SD', 'SE', 'SI', 'SK',
        'SM', 'SO', 'SS', 'SY', 'SZ', 'TJ', 'TL', 'TM', 'TR', 'TZ', 'UA', 'UZ', 'VU', 'YE', 'YT',
    ];

    public function cle(): string
    {
        return 'google_jobs';
    }

    public function libelle(): string
    {
        return 'sites d\'emploi';
    }

    public function sait(Contexte $c): bool
    {
        return $c->service !== 'bourse';
    }

    public function aPriori(): float
    {
        return 0.5;
    }

    public function requete(object $formule, Contexte $c, Service $s): ?Requete
    {
        $q = Formules::remplir((string) $formule->modele, $c, $s);
        if ($q === null) {
            return null;
        }
        $ville = $c->villeDuPalier();
        $q .= $ville !== '' ? ' ' . $ville : '';   // la ville dans la recherche aussi : Google ne connaît pas la position des petites villes
        $params = ['engine' => 'google_jobs', 'q' => $q, 'gl' => in_array($c->pays, self::GL_REFUSES, true) ? ($c->langue === 'fr' ? 'fr' : 'us') : strtolower($c->pays), 'hl' => $c->langue,
            'location' => $ville !== '' ? $ville . ', ' . Pays::localisation($c->pays) : Pays::localisation($c->pays)];
        if (in_array($c->pays, ['CU', 'IR', 'SY'], true)) {
            $params['q'] .= ' ' . Pays::localisation($c->pays);   // positions inconnues du service (« Cuba » y est une ville du Missouri)
            unset($params['location']);
        }
        // « Chercher plus loin » : la page suivante de la même recherche plutôt que la même première page (3 pages au plus en 12 h)
        $page = $c->palier >= 2 ? CacheRequetes::lire(self::clePage($c)) : null;
        if ($page !== null && (string) ($page['jeton'] ?? '') !== '' && (int) ($page['pages'] ?? 0) < 3) {
            $params['next_page_token'] = (string) $page['jeton'];
        }

        return new Requete($this->cle(), $params, true, (int) $formule->id, (bool) $formule->exploration);
    }

    /** Hors de l'anglais, la date n'est donnée que dans les mentions affichées : « il y a 26 jours », « vor 5 Tagen »… (D-086). */
    private static function datePubliee(array $detectees, array $mentions): string
    {
        $d = (string) ($detectees['posted_at'] ?? '');
        foreach ($d === '' ? $mentions : [] as $m) {
            if (is_string($m) && mb_strlen($m) <= 30 && preg_match('/^(il y a|vor|hace|há|\d+\+? \w+ (ago|fa|geleden)|un|een|gestern|hier|ayer|ontem|ieri|gisteren)\b/iu', trim($m))
                && \App\Services\Opportunites\Pipeline\Extracteur::dateRelative($m) !== null) {
                return $m;
            }
        }

        return $d;
    }

    /** Jeton de la page suivante, gardé 12 h par recherche (pays, service, métier, ville). */
    public function apresReponse(array $reponse, Contexte $c): void
    {
        $jeton = (string) ($reponse['serpapi_pagination']['next_page_token'] ?? '');
        if ($jeton === '') {
            return;
        }
        $avant = CacheRequetes::lire(self::clePage($c));
        CacheRequetes::ecrire(self::clePage($c), ['jeton' => mb_substr($jeton, 0, 500), 'pages' => (int) ($avant['pages'] ?? 0) + 1], 12);
    }

    private static function clePage(Contexte $c): string
    {
        return CacheRequetes::cle(['google_jobs_page' => $c->pays . '|' . $c->service . '|' . Texte::normaliser($c->metier) . '|' . Texte::normaliser($c->ville)]);
    }

    public function interpreter(array $reponse, Requete $r): array
    {
        $out = [];
        foreach ((array) ($reponse['jobs_results'] ?? []) as $j) {
            if (! is_array($j) || trim((string) ($j['title'] ?? '')) === '') {
                continue;
            }
            $lien = '';
            $repli = '';
            foreach ((array) ($j['apply_options'] ?? []) as $a) {
                $l = Texte::urlPropre((string) ($a['link'] ?? ''));
                if ($l === '') {
                    continue;
                }
                $repli = $repli !== '' ? $repli : $l;
                if (! SitesWebChercheur::estAgregateur(Texte::domaine($l))) {
                    $lien = $l;   // site d'origine (employeur ou site d'emploi local) de préférence à un agrégateur
                    break;
                }
            }
            $lien = $lien !== '' ? $lien : ($repli !== '' ? $repli : Texte::urlPropre((string) ($j['share_link'] ?? '')));
            $de = (array) ($j['detected_extensions'] ?? []);
            $out[] = new ResultatBrut($this->cle(), $this->cle(), (string) $j['title'], (string) ($j['description'] ?? ''), $lien, [
                'structuree' => true,
                'job_id' => (string) ($j['job_id'] ?? ''),
                'employeur' => (string) ($j['company_name'] ?? ''),
                'lieu' => (string) ($j['location'] ?? ''),
                'date' => self::datePubliee($de, (array) ($j['extensions'] ?? [])),
                'contrat' => (string) ($de['schedule_type'] ?? ''),
                'teletravail' => ! empty($de['work_from_home']),
                'logo' => (string) ($j['thumbnail'] ?? ''),
                'via' => (string) ($j['via'] ?? ''),
            ], $r->formuleId, $lien !== '' ? Texte::domaine($lien) : (string) ($j['via'] ?? ''));
        }

        return $out;
    }
}
