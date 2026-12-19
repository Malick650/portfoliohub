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
        $params = ['engine' => 'google_jobs', 'q' => $q, 'gl' => strtolower($c->pays), 'hl' => $c->langue,
            'location' => $ville !== '' ? $ville . ', ' . Pays::localisation($c->pays) : Pays::localisation($c->pays)];
        // « Chercher plus loin » : la page suivante de la même recherche plutôt que la même première page (3 pages au plus en 12 h)
        $page = $c->palier >= 2 ? CacheRequetes::lire(self::clePage($c)) : null;
        if ($page !== null && (string) ($page['jeton'] ?? '') !== '' && (int) ($page['pages'] ?? 0) < 3) {
            $params['next_page_token'] = (string) $page['jeton'];
        }

        return new Requete($this->cle(), $params, true, (int) $formule->id, (bool) $formule->exploration);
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
                'date' => (string) ($de['posted_at'] ?? ''),
                'contrat' => (string) ($de['schedule_type'] ?? ''),
                'teletravail' => ! empty($de['work_from_home']),
                'logo' => (string) ($j['thumbnail'] ?? ''),
                'via' => (string) ($j['via'] ?? ''),
            ], $r->formuleId, $lien !== '' ? Texte::domaine($lien) : (string) ($j['via'] ?? ''));
        }

        return $out;
    }
}
