<?php

/**
 * ─────────────────────────────────────────────────────────────────────────────
 *  CV STUDIO — libellés FIXES des modèles de CV, par langue
 * ─────────────────────────────────────────────────────────────────────────────
 *  Seuls les libellés écrits dans les modèles sont traduits (titres de sections, « Naissance », « Présent »,
 *  états civils…). Le texte saisi par l'utilisateur n'est JAMAIS modifié.
 *
 *  Structure : 'words' => langue => [ « texte FRANÇAIS exact du modèle » => traduction ].
 *  Le français est la langue source : il n'a pas d'entrée (le texte est affiché tel quel).
 *
 *  • Un libellé qui se termine par « : » (« Naissance : ») est traduit à partir de sa base (« Naissance »),
 *    les deux-points sont ajoutés ensuite : inutile de les dupliquer ici.
 *  • Ajouter une langue : ajouter son code dans config/cv_studio.php → 'languages', puis son bloc ici.
 *  • Ajouter un libellé : l'ajouter dans CHAQUE langue ; un libellé manquant s'affiche en français (jamais vide).
 *  • Mois : 'months' sert à (a) reconnaître une date saisie (« Jan 2022 », « janvier 2022 ») et
 *    (b) l'afficher dans la langue choisie.
 */

return [

    'months' => [
        'fr' => ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'],
        'en' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        'es' => ['ene.', 'feb.', 'mar.', 'abr.', 'may.', 'jun.', 'jul.', 'ago.', 'sept.', 'oct.', 'nov.', 'dic.'],
        'de' => ['Jan.', 'Feb.', 'März', 'Apr.', 'Mai', 'Juni', 'Juli', 'Aug.', 'Sept.', 'Okt.', 'Nov.', 'Dez.'],
        'pt' => ['jan.', 'fev.', 'mar.', 'abr.', 'mai.', 'jun.', 'jul.', 'ago.', 'set.', 'out.', 'nov.', 'dez.'],
        'it' => ['gen.', 'feb.', 'mar.', 'apr.', 'mag.', 'giu.', 'lug.', 'ago.', 'set.', 'ott.', 'nov.', 'dic.'],
    ],

    /** Noms de mois complets reconnus à la saisie (toutes langues confondues), sans accent, en minuscules → n° du mois. */
    'month_names' => [
        'janvier' => 1, 'janv' => 1, 'jan' => 1, 'january' => 1, 'januar' => 1, 'enero' => 1, 'ene' => 1, 'janeiro' => 1, 'gennaio' => 1, 'gen' => 1,
        'fevrier' => 2, 'fevr' => 2, 'fev' => 2, 'february' => 2, 'feb' => 2, 'februar' => 2, 'febrero' => 2, 'fevereiro' => 2, 'febbraio' => 2,
        'mars' => 3, 'mar' => 3, 'march' => 3, 'marz' => 3, 'maerz' => 3, 'marzo' => 3, 'marco' => 3,
        'avril' => 4, 'avr' => 4, 'april' => 4, 'apr' => 4, 'abril' => 4, 'abr' => 4, 'aprile' => 4,
        'mai' => 5, 'may' => 5, 'mayo' => 5, 'maio' => 5, 'maggio' => 5, 'mag' => 5,
        'juin' => 6, 'jun' => 6, 'june' => 6, 'juni' => 6, 'junio' => 6, 'junho' => 6, 'giugno' => 6, 'giu' => 6,
        'juillet' => 7, 'juil' => 7, 'jul' => 7, 'july' => 7, 'juli' => 7, 'julio' => 7, 'julho' => 7, 'luglio' => 7, 'lug' => 7,
        'aout' => 8, 'aug' => 8, 'august' => 8, 'agosto' => 8, 'ago' => 8,
        'septembre' => 9, 'sept' => 9, 'sep' => 9, 'september' => 9, 'septiembre' => 9, 'setembro' => 9, 'settembre' => 9, 'set' => 9,
        'octobre' => 10, 'oct' => 10, 'october' => 10, 'oktober' => 10, 'okt' => 10, 'octubre' => 10, 'outubro' => 10, 'ottobre' => 10, 'ott' => 10, 'out' => 10,
        'novembre' => 11, 'nov' => 11, 'november' => 11, 'noviembre' => 11, 'novembro' => 11,
        'decembre' => 12, 'dec' => 12, 'december' => 12, 'dezember' => 12, 'dez' => 12, 'diciembre' => 12, 'dic' => 12, 'dezembro' => 12, 'dicembre' => 12,
    ],

    'words' => [

        'en' => [
            'Certification' => 'Certification', 'Certifications' => 'Certifications',
            'Compétences' => 'Skills', 'Compétences détaillées' => 'Detailed skills',
            'Expérience' => 'Experience', 'Expérience professionnelle' => 'Professional experience',
            'Expériences' => 'Experience', 'Expériences professionnelles' => 'Professional experience',
            'Formation' => 'Education', 'Formations académiques' => 'Education', 'Éducation' => 'Education',
            "Centres d'intérêt" => 'Interests', 'Intérêts' => 'Interests', 'Langues' => 'Languages', 'Logiciels' => 'Software',
            'Profil' => 'Profile', 'Profil professionnel' => 'Professional profile', 'À propos de moi' => 'About me',
            'Référence professionnelle' => 'Professional reference', 'Références' => 'References', 'Références professionnelles' => 'Professional references',
            'Contact' => 'Contact', 'Informations' => 'Information', 'Informations personnelles' => 'Personal information',
            'Naissance' => 'Born', 'Lieu' => 'Place', 'Lieu de naissance' => 'Place of birth', 'Lieu naiss.' => 'Birthplace',
            'Nationalité' => 'Nationality', 'Genre' => 'Gender', 'Situation' => 'Status', 'Situation familiale' => 'Marital status',
            'Adresse' => 'Address', 'Date de naissance' => 'Date of birth', 'Email' => 'Email', 'Tél' => 'Tel', 'Téléphone' => 'Phone', 'Site web' => 'Website',
            'Sur demande' => 'On request', 'Voir le certificat →' => 'View certificate →',
            'Célibataire' => 'Single', 'Célibataire sans enfant' => 'Single, no children', 'Célibataire avec enfant' => 'Single, with child',
            'Marié(e)' => 'Married', 'Divorcé(e)' => 'Divorced', 'Veuf/Veuve' => 'Widowed', 'En concubinage' => 'Cohabiting', 'Pacsé(e)' => 'Civil partnership',
            'Homme' => 'Male', 'Femme' => 'Female', 'Autre' => 'Other',
            'Bilingue' => 'Bilingual', 'Natif' => 'Native', 'Langue maternelle' => 'Native language', 'Présent' => 'Present',
        ],

        'es' => [
            'Certification' => 'Certificación', 'Certifications' => 'Certificaciones',
            'Compétences' => 'Competencias', 'Compétences détaillées' => 'Competencias detalladas',
            'Expérience' => 'Experiencia', 'Expérience professionnelle' => 'Experiencia profesional',
            'Expériences' => 'Experiencia', 'Expériences professionnelles' => 'Experiencia profesional',
            'Formation' => 'Formación', 'Formations académiques' => 'Formación académica', 'Éducation' => 'Educación',
            "Centres d'intérêt" => 'Intereses', 'Intérêts' => 'Intereses', 'Langues' => 'Idiomas', 'Logiciels' => 'Software',
            'Profil' => 'Perfil', 'Profil professionnel' => 'Perfil profesional', 'À propos de moi' => 'Sobre mí',
            'Référence professionnelle' => 'Referencia profesional', 'Références' => 'Referencias', 'Références professionnelles' => 'Referencias profesionales',
            'Contact' => 'Contacto', 'Informations' => 'Información', 'Informations personnelles' => 'Datos personales',
            'Naissance' => 'Nacimiento', 'Lieu' => 'Lugar', 'Lieu de naissance' => 'Lugar de nacimiento', 'Lieu naiss.' => 'Lugar nac.',
            'Nationalité' => 'Nacionalidad', 'Genre' => 'Género', 'Situation' => 'Situación', 'Situation familiale' => 'Estado civil',
            'Adresse' => 'Dirección', 'Date de naissance' => 'Fecha de nacimiento', 'Email' => 'Correo', 'Tél' => 'Tel.', 'Téléphone' => 'Teléfono', 'Site web' => 'Sitio web',
            'Sur demande' => 'Bajo petición', 'Voir le certificat →' => 'Ver certificado →',
            'Célibataire' => 'Soltero/a', 'Célibataire sans enfant' => 'Soltero/a sin hijos', 'Célibataire avec enfant' => 'Soltero/a con hijos',
            'Marié(e)' => 'Casado/a', 'Divorcé(e)' => 'Divorciado/a', 'Veuf/Veuve' => 'Viudo/a', 'En concubinage' => 'En pareja', 'Pacsé(e)' => 'Pareja de hecho',
            'Homme' => 'Hombre', 'Femme' => 'Mujer', 'Autre' => 'Otro',
            'Bilingue' => 'Bilingüe', 'Natif' => 'Nativo', 'Langue maternelle' => 'Lengua materna', 'Présent' => 'Actualidad',
        ],

        'de' => [
            'Certification' => 'Zertifikat', 'Certifications' => 'Zertifikate',
            'Compétences' => 'Kenntnisse', 'Compétences détaillées' => 'Detaillierte Kenntnisse',
            'Expérience' => 'Erfahrung', 'Expérience professionnelle' => 'Berufserfahrung',
            'Expériences' => 'Erfahrung', 'Expériences professionnelles' => 'Berufserfahrung',
            'Formation' => 'Ausbildung', 'Formations académiques' => 'Akademische Ausbildung', 'Éducation' => 'Bildung',
            "Centres d'intérêt" => 'Interessen', 'Intérêts' => 'Interessen', 'Langues' => 'Sprachen', 'Logiciels' => 'Software',
            'Profil' => 'Profil', 'Profil professionnel' => 'Berufsprofil', 'À propos de moi' => 'Über mich',
            'Référence professionnelle' => 'Berufliche Referenz', 'Références' => 'Referenzen', 'Références professionnelles' => 'Berufliche Referenzen',
            'Contact' => 'Kontakt', 'Informations' => 'Informationen', 'Informations personnelles' => 'Persönliche Daten',
            'Naissance' => 'Geboren', 'Lieu' => 'Ort', 'Lieu de naissance' => 'Geburtsort', 'Lieu naiss.' => 'Geburtsort',
            'Nationalité' => 'Staatsangehörigkeit', 'Genre' => 'Geschlecht', 'Situation' => 'Familienstand', 'Situation familiale' => 'Familienstand',
            'Adresse' => 'Adresse', 'Date de naissance' => 'Geburtsdatum', 'Email' => 'E-Mail', 'Tél' => 'Tel.', 'Téléphone' => 'Telefon', 'Site web' => 'Webseite',
            'Sur demande' => 'Auf Anfrage', 'Voir le certificat →' => 'Zertifikat ansehen →',
            'Célibataire' => 'Ledig', 'Célibataire sans enfant' => 'Ledig, keine Kinder', 'Célibataire avec enfant' => 'Ledig, mit Kind',
            'Marié(e)' => 'Verheiratet', 'Divorcé(e)' => 'Geschieden', 'Veuf/Veuve' => 'Verwitwet', 'En concubinage' => 'Lebensgemeinschaft', 'Pacsé(e)' => 'Eingetragene Partnerschaft',
            'Homme' => 'Männlich', 'Femme' => 'Weiblich', 'Autre' => 'Divers',
            'Bilingue' => 'Zweisprachig', 'Natif' => 'Muttersprache', 'Langue maternelle' => 'Muttersprache', 'Présent' => 'Heute',
        ],

        'pt' => [
            'Certification' => 'Certificação', 'Certifications' => 'Certificações',
            'Compétences' => 'Competências', 'Compétences détaillées' => 'Competências detalhadas',
            'Expérience' => 'Experiência', 'Expérience professionnelle' => 'Experiência profissional',
            'Expériences' => 'Experiência', 'Expériences professionnelles' => 'Experiência profissional',
            'Formation' => 'Formação', 'Formations académiques' => 'Formação académica', 'Éducation' => 'Educação',
            "Centres d'intérêt" => 'Interesses', 'Intérêts' => 'Interesses', 'Langues' => 'Idiomas', 'Logiciels' => 'Software',
            'Profil' => 'Perfil', 'Profil professionnel' => 'Perfil profissional', 'À propos de moi' => 'Sobre mim',
            'Référence professionnelle' => 'Referência profissional', 'Références' => 'Referências', 'Références professionnelles' => 'Referências profissionais',
            'Contact' => 'Contacto', 'Informations' => 'Informações', 'Informations personnelles' => 'Dados pessoais',
            'Naissance' => 'Nascimento', 'Lieu' => 'Local', 'Lieu de naissance' => 'Local de nascimento', 'Lieu naiss.' => 'Naturalidade',
            'Nationalité' => 'Nacionalidade', 'Genre' => 'Género', 'Situation' => 'Situação', 'Situation familiale' => 'Estado civil',
            'Adresse' => 'Morada', 'Date de naissance' => 'Data de nascimento', 'Email' => 'E-mail', 'Tél' => 'Tel.', 'Téléphone' => 'Telefone', 'Site web' => 'Website',
            'Sur demande' => 'A pedido', 'Voir le certificat →' => 'Ver certificado →',
            'Célibataire' => 'Solteiro(a)', 'Célibataire sans enfant' => 'Solteiro(a) sem filhos', 'Célibataire avec enfant' => 'Solteiro(a) com filhos',
            'Marié(e)' => 'Casado(a)', 'Divorcé(e)' => 'Divorciado(a)', 'Veuf/Veuve' => 'Viúvo(a)', 'En concubinage' => 'União de facto', 'Pacsé(e)' => 'União civil',
            'Homme' => 'Masculino', 'Femme' => 'Feminino', 'Autre' => 'Outro',
            'Bilingue' => 'Bilingue', 'Natif' => 'Nativo', 'Langue maternelle' => 'Língua materna', 'Présent' => 'Atual',
        ],

        'it' => [
            'Certification' => 'Certificazione', 'Certifications' => 'Certificazioni',
            'Compétences' => 'Competenze', 'Compétences détaillées' => 'Competenze dettagliate',
            'Expérience' => 'Esperienza', 'Expérience professionnelle' => 'Esperienza professionale',
            'Expériences' => 'Esperienza', 'Expériences professionnelles' => 'Esperienza professionale',
            'Formation' => 'Formazione', 'Formations académiques' => 'Formazione accademica', 'Éducation' => 'Istruzione',
            "Centres d'intérêt" => 'Interessi', 'Intérêts' => 'Interessi', 'Langues' => 'Lingue', 'Logiciels' => 'Software',
            'Profil' => 'Profilo', 'Profil professionnel' => 'Profilo professionale', 'À propos de moi' => 'Chi sono',
            'Référence professionnelle' => 'Referenza professionale', 'Références' => 'Referenze', 'Références professionnelles' => 'Referenze professionali',
            'Contact' => 'Contatti', 'Informations' => 'Informazioni', 'Informations personnelles' => 'Dati personali',
            'Naissance' => 'Nascita', 'Lieu' => 'Luogo', 'Lieu de naissance' => 'Luogo di nascita', 'Lieu naiss.' => 'Luogo nasc.',
            'Nationalité' => 'Nazionalità', 'Genre' => 'Sesso', 'Situation' => 'Stato', 'Situation familiale' => 'Stato civile',
            'Adresse' => 'Indirizzo', 'Date de naissance' => 'Data di nascita', 'Email' => 'E-mail', 'Tél' => 'Tel.', 'Téléphone' => 'Telefono', 'Site web' => 'Sito web',
            'Sur demande' => 'Su richiesta', 'Voir le certificat →' => 'Vedi certificato →',
            'Célibataire' => 'Celibe/Nubile', 'Célibataire sans enfant' => 'Celibe/Nubile senza figli', 'Célibataire avec enfant' => 'Celibe/Nubile con figli',
            'Marié(e)' => 'Coniugato/a', 'Divorcé(e)' => 'Divorziato/a', 'Veuf/Veuve' => 'Vedovo/a', 'En concubinage' => 'Convivente', 'Pacsé(e)' => 'Unione civile',
            'Homme' => 'Uomo', 'Femme' => 'Donna', 'Autre' => 'Altro',
            'Bilingue' => 'Bilingue', 'Natif' => 'Madrelingua', 'Langue maternelle' => 'Madrelingua', 'Présent' => 'Presente',
        ],
    ],
];
