<?php

namespace App\Services\Jobs\Sites;

/**
 * BOURSES : sites d'annonces de bourses et grands programmes. « XX » = valables pour les candidats de tous les pays ;
 * les autres listes sont propres au pays (bourses nationales, agences d'études à l'étranger).
 */
final class Bourses
{
    public const MONDE = [
        'opportunitiesforafricans.com', 'afterschoolafrica.com', 'opportunitydesk.org', 'scholars4dev.com', 'scholarshipportal.com',
        'youthopportunitieshub.com', 'scholarshipsads.com', 'campusfrance.org', 'daad.de', 'erasmus-plus.ec.europa.eu',
        'chevening.org', 'mastercardfdn.org', 'fulbrightprogram.org', 'studyinholland.nl', 'studyinsweden.se', 'educanada.ca',
        'auf.org', 'afdb.org', 'worldbank.org', 'commonwealthscholarships.org', 'turkiyeburslari.gov.tr', 'csc.edu.cn',
        'stipendiumhungaricum.hu', 'studyinkorea.go.kr', 'mext.go.jp', 'bourses-etudes.net', 'etudiant.gouv.fr',
    ];

    public const PAYS = [
        'BJ' => ['bourses.bj', 'enseignementsuperieur.gouv.bj'], 'CI' => ['enseignement.gouv.ci', 'campusfrance.org'],
        'SN' => ['campusen.sn', 'mesri.gouv.sn'], 'CM' => ['minesup.gov.cm'], 'MA' => ['minhaty.ma', 'amci.ma'], 'TN' => ['bourse.tn'],
        'FR' => ['etudiant.gouv.fr', 'campusfrance.org', 'messervices.etudiant.gouv.fr'], 'CA' => ['educanada.ca', 'quebec.ca'],
        'NG' => ['scholarshipregion.com', 'myschoolgist.com'], 'GH' => ['scholarships.gov.gh'], 'KE' => ['helb.co.ke'],
    ];

    /** @return list<string> */
    public static function pour(string $pays): array
    {
        return $pays === 'XX' ? self::MONDE : (self::PAYS[$pays] ?? []);
    }
}
