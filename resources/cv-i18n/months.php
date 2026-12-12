<?php

/**
 * Mois abrégés (12 valeurs, de janvier à décembre) des langues SANS liste dans config/cv_studio_labels.php → 'months'
 * (fr, en, es, de, pt, it y sont déjà). Une ligne par langue ; voir App\Support\Cv\CvI18nBundle pour le format.
 * Servent à écrire une date dans la langue du CV (« févr. 2022 » → « feb. 2022 ») et à reconnaître un mois saisi.
 */
return [
    'rows' => [
        'nl' => 'jan.|feb.|mrt.|apr.|mei|jun.|jul.|aug.|sep.|okt.|nov.|dec.',
        'pl' => 'sty|lut|mar|kwi|maj|cze|lip|sie|wrz|paź|lis|gru',
        'ro' => 'ian.|feb.|mar.|apr.|mai|iun.|iul.|aug.|sept.|oct.|nov.|dec.',
        'ru' => 'янв.|февр.|март|апр.|май|июнь|июль|авг.|сент.|окт.|нояб.|дек.',
        'uk' => 'січ.|лют.|бер.|квіт.|трав.|черв.|лип.|серп.|вер.|жовт.|лист.|груд.',
        'tr' => 'Oca|Şub|Mar|Nis|May|Haz|Tem|Ağu|Eyl|Eki|Kas|Ara',
        'sv' => 'jan.|feb.|mars|apr.|maj|juni|juli|aug.|sep.|okt.|nov.|dec.',
        'da' => 'jan.|feb.|mar.|apr.|maj|jun.|jul.|aug.|sep.|okt.|nov.|dec.',
        'no' => 'jan.|feb.|mars|apr.|mai|juni|juli|aug.|sep.|okt.|nov.|des.',
        'fi' => 'tammi|helmi|maalis|huhti|touko|kesä|heinä|elo|syys|loka|marras|joulu',
        'cs' => 'led.|úno.|bře.|dub.|kvě.|čvn.|čvc.|srp.|zář.|říj.|lis.|pro.',
        'sk' => 'jan.|feb.|mar.|apr.|máj|jún|júl|aug.|sep.|okt.|nov.|dec.',
        'hu' => 'jan.|febr.|márc.|ápr.|máj.|jún.|júl.|aug.|szept.|okt.|nov.|dec.',
        'el' => 'Ιαν|Φεβ|Μαρ|Απρ|Μαΐ|Ιουν|Ιουλ|Αυγ|Σεπ|Οκτ|Νοε|Δεκ',
        'bg' => 'яну|фев|март|апр|май|юни|юли|авг|сеп|окт|ное|дек',
        'hr' => 'sij.|velj.|ožu.|tra.|svi.|lip.|srp.|kol.|ruj.|lis.|stu.|pro.',
        'id' => 'Jan|Feb|Mar|Apr|Mei|Jun|Jul|Agu|Sep|Okt|Nov|Des',
        'sw' => 'Jan|Feb|Mac|Apr|Mei|Jun|Jul|Ago|Sep|Okt|Nov|Des',
    ],
];
