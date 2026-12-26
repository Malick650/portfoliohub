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
        'fr' => ['BJ', 'TG', 'CI', 'SN', 'BF', 'ML', 'NE', 'GN', 'CM', 'GA', 'CG', 'CD', 'TD', 'CF', 'BI', 'MG', 'KM', 'DJ', 'MA', 'TN', 'DZ', 'MR', 'HT',
            'FR', 'BE', 'CH', 'LU', 'MC', 'CA', 'RE', 'GP', 'MQ', 'GF', 'YT', 'NC', 'PF', 'WF', 'PM', 'BL', 'MF'],
        'pt' => ['AO', 'MZ', 'CV', 'GW', 'ST', 'BR', 'PT', 'TL'],
        // Golfe : les annonces y sont surtout en anglais (langue par défaut)
        'ar' => ['EG', 'SA', 'JO', 'LB', 'IQ', 'LY', 'SD', 'YE', 'SY', 'PS'],
        'es' => ['ES', 'MX', 'CO', 'AR', 'PE', 'CL', 'EC', 'VE', 'BO', 'PY', 'UY', 'CR', 'PA', 'GT', 'HN', 'SV', 'NI', 'DO', 'CU', 'PR', 'GQ'],
        'de' => ['DE', 'AT', 'LI'],
        'it' => ['IT', 'SM', 'VA'],
        'nl' => ['NL', 'SR'],
        'tr' => ['TR'],
        'pl' => ['PL'],
        'ro' => ['RO', 'MD'],
        'ru' => ['RU', 'BY', 'KZ', 'KG'],
        'id' => ['ID'],
    ];

    /** Noms écrits dans la langue du pays quand ils diffèrent de l'anglais (l'extension intl n'est pas toujours là). */
    private const LOCAUX = ['DE' => 'Deutschland', 'AT' => 'Österreich', 'ES' => 'España', 'MX' => 'México', 'PE' => 'Perú', 'PA' => 'Panamá',
        'DO' => 'República Dominicana', 'IT' => 'Italia', 'NL' => 'Nederland', 'BR' => 'Brasil', 'MZ' => 'Moçambique', 'CV' => 'Cabo Verde',
        'GW' => 'Guiné-Bissau', 'ST' => 'São Tomé', 'GQ' => 'Guinea Ecuatorial',
        'TR' => 'Türkiye', 'PL' => 'Polska', 'RO' => 'România', 'RU' => 'Россия', 'BY' => 'Беларусь', 'KZ' => 'Казахстан', 'EG' => 'مصر', 'SA' => 'السعودية',
        'JO' => 'الأردن', 'LB' => 'لبنان', 'IQ' => 'العراق', 'LY' => 'ليبيا', 'SD' => 'السودان', 'YE' => 'اليمن', 'SY' => 'سوريا', 'PS' => 'فلسطين'];

    private const REGION = [
        'afrique_ouest' => ['BJ', 'CI', 'SN', 'TG', 'BF', 'ML', 'NE', 'GN', 'GH', 'NG', 'SL', 'LR', 'GM', 'GW', 'CV', 'MR'],
        'afrique_centre' => ['CM', 'GA', 'CG', 'CD', 'CF', 'TD', 'GQ', 'ST', 'BI', 'RW'],
        'maghreb' => ['MA', 'DZ', 'TN', 'LY', 'EG'],
        'afrique_est' => ['KE', 'UG', 'TZ', 'ET', 'SO', 'DJ', 'MG', 'MU', 'KM', 'SC', 'MZ', 'MW', 'ZM', 'ZW'],
        'afrique_sud' => ['ZA', 'BW', 'NA', 'AO', 'LS', 'SZ'],
        'europe' => ['FR', 'BE', 'CH', 'LU', 'DE', 'ES', 'IT', 'PT', 'GB', 'IE', 'NL'],
        'amerique_nord' => ['CA', 'US'],
    ];

    /** Codes ISO 3166 alpha-3 (filtre country.iso3 de ReliefWeb) : Afrique entière et pays où ReliefWeb publie le plus. */
    private const ISO3 = [
        'DZ' => 'dza', 'AO' => 'ago', 'BJ' => 'ben', 'BW' => 'bwa', 'BF' => 'bfa', 'BI' => 'bdi', 'CV' => 'cpv', 'CM' => 'cmr',
        'CF' => 'caf', 'TD' => 'tcd', 'KM' => 'com', 'CG' => 'cog', 'CD' => 'cod', 'CI' => 'civ', 'DJ' => 'dji', 'EG' => 'egy',
        'GQ' => 'gnq', 'ER' => 'eri', 'SZ' => 'swz', 'ET' => 'eth', 'GA' => 'gab', 'GM' => 'gmb', 'GH' => 'gha', 'GN' => 'gin',
        'GW' => 'gnb', 'KE' => 'ken', 'LS' => 'lso', 'LR' => 'lbr', 'LY' => 'lby', 'MG' => 'mdg', 'MW' => 'mwi', 'ML' => 'mli',
        'MR' => 'mrt', 'MU' => 'mus', 'MA' => 'mar', 'MZ' => 'moz', 'NA' => 'nam', 'NE' => 'ner', 'NG' => 'nga', 'RW' => 'rwa',
        'ST' => 'stp', 'SN' => 'sen', 'SC' => 'syc', 'SL' => 'sle', 'SO' => 'som', 'ZA' => 'zaf', 'SS' => 'ssd', 'SD' => 'sdn',
        'TZ' => 'tza', 'TG' => 'tgo', 'TN' => 'tun', 'UG' => 'uga', 'ZM' => 'zmb', 'ZW' => 'zwe',
        'FR' => 'fra', 'BE' => 'bel', 'CH' => 'che', 'CA' => 'can', 'US' => 'usa', 'GB' => 'gbr', 'DE' => 'deu', 'HT' => 'hti',
        'LB' => 'lbn', 'SY' => 'syr', 'IQ' => 'irq', 'AF' => 'afg', 'YE' => 'yem', 'PS' => 'pse', 'JO' => 'jor', 'UA' => 'ukr',
        'MM' => 'mmr', 'BD' => 'bgd', 'PK' => 'pak', 'CO' => 'col', 'VE' => 'ven',
    ];

    public static function iso3(string $code): string
    {
        return self::ISO3[strtoupper($code)] ?? '';
    }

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

    /** Langue des annonces du pays (D-086) ; anglais pour tout pays absent du tableau. */
    public static function langue(string $code): string
    {
        foreach (self::LANGUE as $l => $codes) {
            if (in_array($code, $codes, true)) {
                return $l;
            }
        }

        return 'en';
    }

    /** Nom du pays dans la langue de ses annonces (« Deutschland », « España ») ; à défaut le nom anglais. */
    public static function nomLocal(string $code, string $langue): string
    {
        if ($langue === 'fr') {
            return self::nom($code);
        }
        if (isset(self::LOCAUX[$code])) {
            return self::LOCAUX[$code];
        }
        $n = class_exists(\Locale::class) ? (string) \Locale::getDisplayRegion('-' . $code, $langue) : '';

        return $n !== '' && $n !== $code ? $n : self::localisation($code);
    }

    /** Pays africains (bourses « ouvertes aux Africains »). @return list<string> */
    public static function afrique(): array
    {
        $a = [];
        foreach (['afrique_ouest', 'afrique_centre', 'maghreb', 'afrique_est', 'afrique_sud'] as $r) {
            $a = array_merge($a, self::REGION[$r]);
        }

        return array_values(array_unique(array_merge($a, ['ER', 'SS', 'SD'])));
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
