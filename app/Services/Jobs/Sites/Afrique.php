<?php

namespace App\Services\Jobs\Sites;

/**
 * AFRIQUE : sites d'offres connus par pays, mémorisés d'office (13/12/2026). En Afrique, les offres sont éparpillées sur
 * des sites nationaux, des agrégateurs régionaux et les réseaux : la liste est donc large, et le moteur la complète
 * lui-même à chaque recherche (sites découverts par Google, ajoutés au répertoire job_sites). Un site qui ne rapporte rien
 * 3 fois de suite passe en pause tout seul : une entrée périmée ne coûte rien.
 * EMPLOI : sites d'emploi (les stages y sont souvent publiés aussi). STAGE : sites qui publient surtout des stages.
 */
final class Afrique
{
    /** Agrégateurs valables pour plusieurs pays d'Afrique francophone / anglophone. */
    public const FRANCOPHONE = ['alertejob.org', 'novojob.com', 'emploi.africa', 'africarecruit.com'];
    public const ANGLOPHONE = ['myjobmag.com', 'fuzu.com', 'jobberman.com', 'brightermonday.com'];

    public const EMPLOI = [
        'BJ' => ['anpe.bj', 'emploibenin.com', 'emploi.bj', 'beninemploi.com', 'jobsbenin.com', 'concoursbenin.com'],
        'CI' => ['educarriere.ci', 'emploi.ci', 'jobkonect.ai', 'agenceemploijeunes.ci', 'atoo.ci', 'rmo-jobcenter.com'],
        'SN' => ['senjob.com', 'emploisenegal.com', 'emploidakar.com', 'expat-dakar.com', 'senjobs.sn', 'anpej.sn'],
        'CM' => ['minajobs.net', 'emploi.cm', 'cameroondesks.com', 'jobincameroon.com', 'fne.cm', 'kamerpower.com'],
        'TG' => ['anpetogo.tg', 'emploitogo.com', 'togojobs.net'],
        'BF' => ['emploiburkina.com', 'anpe.bf', 'lefaso.net'],
        'ML' => ['emploimali.com', 'anpe-mali.org', 'maliweb.net'],
        'NE' => ['anpe-niger.ne', 'nigerjobs.net'],
        'GN' => ['emploiguinee.com', 'guineeemploi.com', 'agupe.gov.gn'],
        'GA' => ['gabonemploi.com', 'gabonreview.com'],
        'CG' => ['congoemploi.com', 'adiac-congo.com'],
        'CD' => ['mediacongo.net', 'emploirdc.com', 'congojobs.net'],
        'MG' => ['portaljob-madagascar.com', 'moov.mg', 'emploi.mg'],
        'MA' => ['rekrute.com', 'emploi.ma', 'marocannonces.com', 'anapec.org', 'dreamjob.ma', 'bayt.com'],
        'TN' => ['tanitjobs.com', 'keejob.com', 'emploi.nat.tn', 'optioncarriere.tn'],
        'DZ' => ['emploitic.com', 'emploipartner.com', 'ouedkniss.com', 'anem.dz'],
        'MR' => ['emploi.mr', 'beta.mr'],
        'TD' => ['tchadinfos.com', 'onama.td'],
        'CF' => ['emploicentrafrique.com'],
        'BI' => ['burundijobs.com', 'iwacu-burundi.org'],
        'RW' => ['jobinrwanda.com', 'mifotra.gov.rw', 'brightermonday.co.rw'],
        'DJ' => ['anefip.dj'],
        'MU' => ['myjob.mu', 'jobs.mu'],
        'NG' => ['jobberman.com', 'myjobmag.com', 'hotnigerianjobs.com', 'ngcareers.com', 'jobgurus.com.ng'],
        'GH' => ['jobberman.com.gh', 'jobwebghana.com', 'myjobmag.com.gh', 'ghanajob.com'],
        'KE' => ['brightermonday.co.ke', 'myjobmag.co.ke', 'fuzu.com', 'careerpointkenya.co.ke', 'kenyajob.com'],
        'UG' => ['brightermonday.co.ug', 'ugandajobline.com', 'fuzu.com'],
        'TZ' => ['brightermonday.co.tz', 'zoomtanzania.net', 'ajira.go.tz'],
        'ET' => ['ethiojobs.net', 'effoysira.com'],
        'ZA' => ['pnet.co.za', 'careers24.com', 'careerjunction.co.za', 'indeed.co.za', 'jobmail.co.za'],
        'EG' => ['wuzzuf.net', 'bayt.com', 'forasna.com'],
        'ZM' => ['gozambiajobs.com', 'jobsearchzm.com'],
        'ZW' => ['vacancymail.co.zw', 'ihararejobs.com'],
        'MZ' => ['emprego.co.mz', 'empregos.co.mz'],
        'AO' => ['angoemprego.com', 'jobartis.com'],
        'CV' => ['empregos.cv'],
        'SL' => ['jobsinsierraleone.com'],
        'LR' => ['liberiajobs.com'],
        'GM' => ['gambiajobs.com'],
    ];

    public const STAGE = [
        'BJ' => ['anpe.bj', 'concoursbenin.com'], 'CI' => ['agenceemploijeunes.ci', 'educarriere.ci'], 'SN' => ['anpej.sn', 'senjob.com'],
        'CM' => ['fne.cm', 'minajobs.net'], 'MA' => ['stagiaires.ma', 'rekrute.com'], 'TN' => ['tanitjobs.com', 'keejob.com'],
        'DZ' => ['emploitic.com'], 'NG' => ['myjobmag.com', 'jobberman.com'], 'KE' => ['brightermonday.co.ke', 'fuzu.com'],
        'ZA' => ['graduates24.com', 'pnet.co.za'], 'GH' => ['jobberman.com.gh'],
    ];

    /** Pays d'Afrique anglophone (agrégateurs ANGLOPHONE) ; les autres pays d'Afrique reçoivent FRANCOPHONE. */
    public const PAYS_ANGLOPHONES = ['NG', 'GH', 'KE', 'UG', 'TZ', 'ET', 'ZA', 'ZM', 'ZW', 'RW', 'SL', 'LR', 'GM', 'MW', 'BW', 'NA', 'SS'];

    /** @return list<string> */
    public static function pour(string $pays, string $cat): array
    {
        $liste = $cat === 'stage' ? (self::STAGE[$pays] ?? []) : (self::EMPLOI[$pays] ?? []);
        if ($cat !== 'stage' && (isset(self::EMPLOI[$pays]) || in_array($pays, self::PAYS_ANGLOPHONES, true))) {
            $liste = array_merge($liste, in_array($pays, self::PAYS_ANGLOPHONES, true) ? self::ANGLOPHONE : self::FRANCOPHONE);
        }

        return $liste;
    }
}
