<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sites d'emploi connus de 122 pays (D-086) : ils servent dès la première recherche dans le pays, puis l'apprentissage garde les bons.
 * Ajout seulement : une source déjà connue n'est jamais modifiée.
 */
return new class extends Migration
{
    private const SITES = [
        'NG' => 'jobberman.com myjobmag.com ngcareers.com hotnigerianjobs.com', 'GH' => 'jobberman.com.gh myjobmagghana.com joblistghana.com', 'KE' => 'brightermonday.co.ke myjobmag.co.ke fuzu.com careerpointkenya.co.ke',
        'UG' => 'brightermonday.co.ug greatugandajobs.com', 'TZ' => 'brightermonday.co.tz ajirayako.co.tz ajira.go.tz', 'ZA' => 'careers24.com pnet.co.za careerjunction.co.za myjobmag.co.za',
        'RW' => 'jobinrwanda.com', 'ET' => 'ethiojobs.net', 'ZM' => 'gozambiajobs.com', 'ZW' => 'vacancymail.co.zw', 'MW' => 'myjobo.com', 'MU' => 'myjob.mu',
        'MZ' => 'emprego.co.mz', 'AO' => 'jobartis.com', 'EG' => 'wuzzuf.net', 'SS' => 'southsudanngoforum.org', 'SL' => 'careers.sl', 'SA' => 'bayt.com gulftalent.com',
        'AE' => 'bayt.com gulftalent.com', 'QA' => 'bayt.com gulftalent.com', 'KW' => 'bayt.com gulftalent.com', 'OM' => 'bayt.com gulftalent.com', 'BH' => 'bayt.com gulftalent.com',
        'JO' => 'akhtaboot.com bayt.com', 'LB' => 'bayt.com hirelebanese.com', 'IQ' => 'bayt.com', 'PS' => 'jobs.ps', 'AF' => 'jobs.af acbar.org', 'IN' => 'naukri.com shine.com foundit.in',
        'PK' => 'rozee.pk mustakbil.com', 'BD' => 'bdjobs.com', 'LK' => 'topjobs.lk', 'NP' => 'merojob.com', 'MM' => 'jobnet.com.mm', 'KH' => 'camhr.com bongthom.com',
        'PH' => 'kalibrr.com jobstreet.com.ph', 'VN' => 'vietnamworks.com topcv.vn', 'ID' => 'loker.id kalibrr.com', 'MY' => 'ricebowl.my jobstreet.com.my',
        'SG' => 'mycareersfuture.gov.sg', 'TH' => 'jobthai.com jobtopgun.com', 'JP' => 'gaijinpot.com daijob.com', 'KR' => 'saramin.co.kr', 'CN' => '51job.com',
        'HK' => 'ctgoodjobs.hk jobsdb.com', 'TW' => '104.com.tw', 'MN' => 'zangia.mn', 'KZ' => 'hh.kz', 'UZ' => 'hh.uz', 'GE' => 'jobs.ge hr.ge', 'AM' => 'staff.am',
        'AZ' => 'boss.az', 'AU' => 'seek.com.au', 'NZ' => 'seek.co.nz trademe.co.nz', 'GB' => 'reed.co.uk totaljobs.com cv-library.co.uk', 'IE' => 'irishjobs.ie jobs.ie',
        'US' => 'dice.com careerbuilder.com usajobs.gov', 'DE' => 'stepstone.de arbeitsagentur.de', 'AT' => 'karriere.at', 'NL' => 'nationalevacaturebank.nl werkzoeken.nl',
        'ES' => 'infojobs.net tecnoempleo.com', 'IT' => 'infojobs.it subito.it', 'PT' => 'net-empregos.com itjobs.pt', 'PL' => 'pracuj.pl', 'RO' => 'ejobs.ro bestjobs.eu',
        'CZ' => 'jobs.cz prace.cz', 'SK' => 'profesia.sk', 'HU' => 'profession.hu', 'GR' => 'kariera.gr skywalker.gr', 'BG' => 'jobs.bg', 'HR' => 'mojposao.hr',
        'RS' => 'infostud.com', 'SI' => 'mojedelo.com', 'BA' => 'mojposao.ba', 'MK' => 'vrabotuvanje.com.mk', 'AL' => 'duapune.com', 'ME' => 'zaposli.me',
        'MD' => 'rabota.md', 'UA' => 'work.ua robota.ua', 'BY' => 'rabota.by', 'SE' => 'arbetsformedlingen.se', 'NO' => 'finn.no nav.no', 'DK' => 'jobindex.dk',
        'FI' => 'duunitori.fi', 'IS' => 'alfred.is', 'EE' => 'cv.ee', 'LV' => 'cv.lv', 'LT' => 'cvbankas.lt', 'MT' => 'jobsinmalta.com keepmeposted.com.mt',
        'CY' => 'ergodotisi.com', 'LU' => 'moovijob.com jobs.lu', 'TR' => 'kariyer.net', 'IL' => 'alljobs.co.il', 'BR' => 'vagas.com.br catho.com.br',
        'MX' => 'occ.com.mx', 'CO' => 'elempleo.com computrabajo.com', 'AR' => 'bumeran.com.ar zonajobs.com.ar', 'CL' => 'laborum.cl trabajando.cl',
        'PE' => 'bumeran.com.pe computrabajo.com', 'EC' => 'multitrabajos.com computrabajo.com', 'VE' => 'computrabajo.com', 'GT' => 'computrabajo.com tecoloco.com',
        'CR' => 'computrabajo.com', 'PA' => 'computrabajo.com konzerta.com', 'HN' => 'tecoloco.com', 'SV' => 'tecoloco.com', 'NI' => 'tecoloco.com',
        'DO' => 'computrabajo.com aldaba.com', 'BO' => 'computrabajo.com trabajito.com.bo', 'PY' => 'computrabajo.com', 'UY' => 'buscojobs.com.uy', 'HT' => 'jobpaw.com',
        'JM' => 'caribbeanjobs.com', 'TT' => 'caribbeanjobs.com', 'BB' => 'caribbeanjobs.com', 'BI' => 'intumwa.org', 'CV' => 'empregos.cv', 'NC' => 'job.nc',
        'RE' => 'emploi.re', 'GP' => 'domemploi.com', 'MQ' => 'domemploi.com', 'GF' => 'domemploi.com',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('sources')) {
            return;
        }
        $lignes = [];
        foreach (self::SITES as $pays => $sites) {
            foreach (explode(' ', $sites) as $d) {
                $lignes[] = ['canal' => 'web', 'identifiant' => $d, 'url' => 'https://' . $d . '/', 'pays' => $pays, 'service' => 'emploi', 'type' => 'job_board',
                    'origine' => 'depart', 'statut' => 'actif', 'lecture_directe' => false, 'created_at' => now(), 'updated_at' => now()];
            }
        }
        foreach (array_chunk($lignes, 100) as $lot) {
            DB::table('sources')->insertOrIgnore($lot);
        }
    }

    public function down(): void
    {
        // des sources apprises depuis peuvent porter ces noms : rien n'est effacé
    }
};
