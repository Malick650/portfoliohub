<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Chercheurs;

use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Noyau\Requete;
use App\Services\Opportunites\Noyau\Texte;
use App\Services\Opportunites\Services\Service;
use App\Services\Opportunites\Sources\Repertoire;

/**
 * Sites web (§ 7.5) : exploitation des sites qui ont déjà donné des offres dans le pays (site:a OR site:b…),
 * puis découverte de sites nouveaux (sites connus et agrégateurs exclus par -site:).
 * Les lectures gratuites (lecture directe, JSON-LD, ATS, ReliefWeb) sont dans SitesWeb\ et tournent dans TacheLectures.
 */
final class SitesWebChercheur extends ChercheurGoogle
{
    public function cle(): string
    {
        return 'sites_web';
    }

    public function libelle(): string
    {
        return 'sites locaux';
    }

    protected function garde(string $url): bool
    {
        $d = Texte::domaine($url);
        if ($d === '' || self::estAgregateur($d)) {
            return false;
        }

        return ! preg_match('/(youtube|wikipedia|pinterest|play\.google|apps\.apple|tiktok|instagram|twitter|x\.com|t\.me)/i', $d);
    }

    public static function estAgregateur(string $domaine): bool
    {
        foreach ((array) Reglages::get('agregateurs', []) as $a) {
            if ($domaine === $a || str_ends_with($domaine, '.' . $a)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Requête Google selon la formule (§ 7.5 modules 5 et 6, § 7.9.6) :
     *  - S1 (exploitation) : sites actifs du pays × service, de la famille de la chasse d'abord, 6 par requête ;
     *  - S1C (exploration) : meilleures candidates de la récolte, 6 sources testées par une seule requête ;
     *  - S2 / S3 (découverte à l'aveugle) : sources connues et agrégateurs exclus par -site:.
     */
    public function requete(object $formule, Contexte $c, Service $s): ?Requete
    {
        $quoi = match (true) {
            str_ends_with((string) $formule->code, 'C') => 'candidates',
            str_contains((string) $formule->modele, '{site_or}') => 'actives',
            default => 'connues',
        };
        $q = Formules::remplir((string) $formule->modele, $c, $s, Repertoire::domaines($c, $quoi));

        return $q === null ? null : Requete::google($this->cle(), $q, $c, (int) $formule->id, (bool) $formule->exploration);
    }
}
