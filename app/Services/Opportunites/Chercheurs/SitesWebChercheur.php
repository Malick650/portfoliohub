<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Chercheurs;

use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Noyau\Texte;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sites web (§ 7.5) : exploitation des sites qui ont déjà donné des offres dans le pays (site:a OR site:b…),
 * puis découverte de sites nouveaux (sites connus et agrégateurs exclus par -site:).
 * Étape 2 de la spécification : lecture directe gratuite, JSON-LD, ATS, ReliefWeb (modules à venir).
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

    /** Sites actifs du pays, du plus rentable au moins rentable (6 au plus par requête). @return list<string> */
    protected function sitesConnus(Contexte $c): array
    {
        if (! Schema::hasTable('job_sites')) {
            return [];
        }

        return DB::table('job_sites')->where('pays', $c->pays)->where('statut', 'actif')
            ->orderByDesc('offers')->limit(14)->pluck('domain')
            ->filter(fn ($d) => ! self::estAgregateur((string) $d))->values()->all();
    }
}
