<?php

namespace App\Services\Jobs\Sites;

/**
 * AMÉRIQUES, ASIE, MOYEN-ORIENT, OCÉANIE : grandes plateformes nationales ; « XX » = sites valables pour tous les pays
 * (organisations internationales, ONG), interrogés en plus du pays choisi pour les stages.
 */
final class Monde
{
    public const EMPLOI = [
        'CA' => ['guichetemplois.gc.ca', 'jobboom.com', 'jobillico.com', 'emploiquebec.gouv.qc.ca', 'indeed.ca'],
        'US' => ['usajobs.gov', 'indeed.com', 'glassdoor.com', 'ziprecruiter.com', 'monster.com'],
        'MX' => ['occ.com.mx', 'computrabajo.com.mx', 'indeed.com.mx'],
        'BR' => ['vagas.com.br', 'catho.com.br', 'infojobs.com.br', 'indeed.com.br'],
        'AR' => ['zonajobs.com.ar', 'bumeran.com.ar', 'computrabajo.com.ar'],
        'CO' => ['elempleo.com', 'computrabajo.com.co'],
        'CL' => ['laborum.cl', 'trabajando.cl'],
        'PE' => ['bumeran.com.pe', 'computrabajo.com.pe'],
        'HT' => ['haitijob.com'],
        'IN' => ['naukri.com', 'foundit.in', 'indeed.co.in', 'shine.com'],
        'CN' => ['zhaopin.com', '51job.com'],
        'JP' => ['hellowork.mhlw.go.jp', 'en-japan.com', 'daijob.com'],
        'AE' => ['bayt.com', 'naukrigulf.com', 'gulftalent.com', 'dubizzle.com'],
        'SA' => ['bayt.com', 'naukrigulf.com', 'gulftalent.com'],
        'QA' => ['bayt.com', 'qatarliving.com', 'naukrigulf.com'],
        'KW' => ['bayt.com'], 'OM' => ['bayt.com'], 'BH' => ['bayt.com'], 'JO' => ['bayt.com'],
        'LB' => ['bayt.com', 'hirelebanon.com'],
        'AU' => ['seek.com.au', 'jora.com', 'indeed.com.au'],
        'NZ' => ['seek.co.nz', 'trademe.co.nz'],
        'SG' => ['mycareersfuture.gov.sg', 'jobstreet.com.sg'],
        'MY' => ['jobstreet.com.my'], 'PH' => ['jobstreet.com.ph'], 'ID' => ['jobstreet.co.id'], 'VN' => ['vietnamworks.com'],
        'PK' => ['rozee.pk'], 'BD' => ['bdjobs.com'], 'KR' => ['saramin.co.kr'],
    ];

    public const STAGE = [
        'CA' => ['jobboom.com', 'jobillico.com'], 'US' => ['internships.com', 'handshake.com', 'indeed.com'], 'IN' => ['internshala.com'],
        // organisations internationales (stages ouverts aux candidats de tous les pays)
        'XX' => ['careers.un.org', 'jobs.undp.org', 'unicef.org', 'worldbank.org', 'afdb.org', 'reliefweb.int', 'impactpool.org', 'jobs.au.int'],
    ];

    /** @return list<string> */
    public static function pour(string $pays, string $cat): array
    {
        return $cat === 'stage' ? (self::STAGE[$pays] ?? []) : (self::EMPLOI[$pays] ?? []);
    }
}
