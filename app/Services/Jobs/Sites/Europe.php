<?php

namespace App\Services\Jobs\Sites;

/**
 * EUROPE : les offres y sont concentrées sur quelques grandes plateformes nationales (service public de l'emploi et
 * sites privés) ; quelques adresses par pays suffisent, le moteur découvre le reste.
 */
final class Europe
{
    public const EMPLOI = [
        'FR' => ['francetravail.fr', 'apec.fr', 'welcometothejungle.com', 'hellowork.com', 'indeed.fr', 'cadremploi.fr', 'meteojob.com', 'taf4all.fr'],
        'BE' => ['leforem.be', 'actiris.brussels', 'vdab.be', 'stepstone.be', 'jobat.be', 'references.be'],
        'CH' => ['jobs.ch', 'jobup.ch', 'job-room.ch', 'jobscout24.ch'],
        'LU' => ['adem.public.lu', 'moovijob.com', 'jobs.lu'],
        'MC' => ['emploi.mc'],
        'DE' => ['arbeitsagentur.de', 'stepstone.de', 'indeed.de', 'xing.com'],
        'GB' => ['findajob.dwp.gov.uk', 'reed.co.uk', 'totaljobs.com', 'cv-library.co.uk', 'indeed.co.uk'],
        'IE' => ['jobs.ie', 'irishjobs.ie'],
        'ES' => ['infojobs.net', 'sepe.es', 'indeed.es', 'infoempleo.com'],
        'PT' => ['net-empregos.com', 'iefp.pt', 'sapo.pt', 'indeed.pt'],
        'IT' => ['infojobs.it', 'indeed.it', 'subito.it'],
        'NL' => ['werk.nl', 'nationalevacaturebank.nl', 'indeed.nl'],
        'AT' => ['ams.at', 'karriere.at'],
        'PL' => ['pracuj.pl', 'olx.pl'],
        'SE' => ['arbetsformedlingen.se'],
        'NO' => ['finn.no', 'nav.no'],
        'DK' => ['jobindex.dk'],
        'FI' => ['te-palvelut.fi'],
        'RO' => ['ejobs.ro', 'bestjobs.eu'],
        'GR' => ['kariera.gr'],
        'CZ' => ['jobs.cz'],
        'HU' => ['profession.hu'],
        'RU' => ['hh.ru'],
        'UA' => ['work.ua'],
        'TR' => ['kariyer.net'],
    ];

    public const STAGE = [
        'FR' => ['1jeune1solution.gouv.fr', 'letudiant.fr', 'hellowork.com', 'welcometothejungle.com', 'indeed.fr', 'iamstagiaire.com', 'civiweb.com'],
        'BE' => ['stepstone.be', 'jobat.be'], 'CH' => ['jobs.ch', 'jobup.ch'], 'DE' => ['praktikum.info', 'stepstone.de'],
        'GB' => ['ratemyplacement.co.uk', 'gradcracker.com'], 'ES' => ['infojobs.net', 'infopracticas.com'], 'IT' => ['infojobs.it'],
    ];

    /** Sites européens valables pour tous les pays de l'Union (EURES : offres et stages dans toute l'Europe). */
    public const UNION = ['eures.europa.eu'];

    public const PAYS_UNION = ['FR', 'BE', 'LU', 'DE', 'IE', 'ES', 'PT', 'IT', 'NL', 'AT', 'PL', 'SE', 'DK', 'FI', 'RO', 'GR', 'CZ', 'HU'];

    /** @return list<string> */
    public static function pour(string $pays, string $cat): array
    {
        $liste = $cat === 'stage' ? (self::STAGE[$pays] ?? []) : (self::EMPLOI[$pays] ?? []);

        return in_array($pays, self::PAYS_UNION, true) ? array_merge($liste, self::UNION) : $liste;
    }
}
