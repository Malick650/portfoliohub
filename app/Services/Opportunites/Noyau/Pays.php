<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Noyau;

use App\Services\Jobs\JobSearchEngine;

/**
 * Pays : nom, langue des formules, localisation Google, voisins, région. S'appuie sur la liste mondiale déjà en place
 * (JobSearchEngine::world()) pour ne pas dupliquer les 190+ pays pendant la migration (étape 6 : JobSearchEngine supprimé).
 */
final class Pays
{
    public const TOUS = 'ALL';

    private const LANGUE = [
        'en' => ['NG', 'GH', 'KE', 'ZA', 'UG', 'TZ', 'ZM', 'ZW', 'RW', 'SL', 'LR', 'GM', 'BW', 'NA', 'MW', 'ET', 'SS', 'GB', 'US', 'IE', 'IN', 'AU', 'NZ'],
        'pt' => ['AO', 'MZ', 'CV', 'GW', 'ST', 'BR', 'PT'],
        'ar' => ['EG', 'SA', 'AE', 'QA', 'KW', 'OM', 'BH', 'JO', 'LB', 'IQ', 'LY', 'SD'],
    ];

    private const REGION = [
        'afrique_ouest' => ['BJ', 'CI', 'SN', 'TG', 'BF', 'ML', 'NE', 'GN', 'GH', 'NG', 'SL', 'LR', 'GM', 'GW', 'CV', 'MR'],
        'afrique_centre' => ['CM', 'GA', 'CG', 'CD', 'CF', 'TD', 'GQ', 'ST', 'BI', 'RW'],
        'maghreb' => ['MA', 'DZ', 'TN', 'LY', 'EG'],
        'afrique_est' => ['KE', 'UG', 'TZ', 'ET', 'SO', 'DJ', 'MG', 'MU', 'KM', 'SC', 'MZ', 'MW', 'ZM', 'ZW'],
        'afrique_sud' => ['ZA', 'BW', 'NA', 'AO', 'LS', 'SZ'],
        'europe' => ['FR', 'BE', 'CH', 'LU', 'DE', 'ES', 'IT', 'PT', 'GB', 'IE', 'NL'],
        'amerique_nord' => ['CA', 'US'],
    ];

    public static function code(?string $saisie, bool $tousPermis = true): string
    {
        return JobSearchEngine::country($saisie, $tousPermis);
    }

    public static function nom(string $code): string
    {
        return JobSearchEngine::countryName($code);
    }

    /** Nom à donner à Google (paramètre location). */
    public static function localisation(string $code): string
    {
        return JobSearchEngine::locationName($code);
    }

    /** Langue des formules : fr par défaut (Afrique francophone, France), en / pt / ar selon le pays. Cameroun et Maroc : fr. */
    public static function langue(string $code): string
    {
        foreach (self::LANGUE as $l => $codes) {
            if (in_array($code, $codes, true)) {
                return $l;
            }
        }

        return 'fr';
    }

    public static function region(string $code): string
    {
        foreach (self::REGION as $r => $codes) {
            if (in_array($code, $codes, true)) {
                return $r;
            }
        }

        return 'monde';
    }

    /** Domaine national (.bj, .sn…) : bonus de découverte. */
    public static function domaineNational(string $domaine, string $code): bool
    {
        $tld = strtolower($code) === 'gb' ? 'uk' : strtolower($code);

        return str_ends_with($domaine, '.' . $tld);
    }
}
