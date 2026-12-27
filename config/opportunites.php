<?php

/*
 | Détecteur d'opportunités : réglages non secrets (spécification § 4.3).
 | Chaque valeur peut être remplacée sans redéploiement par une ligne site_config « opportunites.<clé> »
 | (lue par App\Services\Opportunites\Noyau\Reglages, cache 60 s). Les clés API restent dans api_keys (chiffrées).
 */
return [
    'cache_heures' => 12,                 // R4 : une chasse identique est réutilisée pendant ce délai (si elle a trouvé quelque chose)
    'chasse_duree_max_s' => 120,
    'chasse_objectif_offres' => 30,       // offres notées 60 ou plus : la chasse s'arrête
    'serp_par_chasse' => 6,
    'serp_par_palier_suivant' => 4,
    'serp_par_utilisateur_jour' => 25,
    'serp_global_jour' => 300,
    'ia_par_chasse' => 3,
    'ia_global_jour' => 800,
    'ia_gratuite_moteur_jour' => 15,   // compte d'IA gratuit (50 par jour) : part du moteur d'offres, le reste sert aux utilisateurs (D-090)
    'exploration_part' => 0.2,
    'visiteur_recherches_ip_jour' => 30,
    'paliers_max' => 4,
    'note_minimale_affichage' => 35,
    // offre sans date limite : affichée tant que sa date de publication (ou d'enregistrement) a moins de N jours, puis expirée
    'duree_vie_offre_jours' => 60,
    // pont WhatsApp par code QR : adresses (séparées par des virgules) d'où il peut appeler /interne/whatsapp/*, en plus de 127.0.0.1
    'whatsapp_pont_ips' => '',
    'whatsapp_pays_defaut' => '',
    'solde_relecture_minutes' => 60,      // solde SerpApi relu au plus une fois par heure et par clé
    'cache_requetes_heures' => 24,
    'historique_max_par_utilisateur' => 200,

    // Lectures gratuites (§ 7.5, § 14.2) : lecture directe des sites, ATS, ReliefWeb, vérification des sources
    'telegram_max_canaux' => 6,       // chaînes Telegram lues gratuitement par chasse (§ 7.3)
    'lecture_directe_max' => 12,         // sources web lues directement par chasse
    'liste_decouverte_max' => 5,        // sites connus dont la page de liste est cherchée par chasse (D-048)
    'liste_reessai_jours' => 14,        // délai avant de rechercher la page de liste d'un site où elle n'a pas été trouvée
    'lecture_offres_par_source' => 8,    // pages d'offres nouvelles lues par source et par chasse
    'lecture_delai_ms' => 1000,          // délai minimal entre deux lectures d'un même domaine
    'lecture_timeout_s' => 8,
    'lecture_taille_max' => 2_000_000,   // 2 Mo au plus par page
    'lecture_duree_max_s' => 35,         // temps passé par une chasse en lectures gratuites
    'ats_max_par_chasse' => 5,
    'reliefweb_appname' => '',          // nom d'application ReliefWeb (obligatoire chez eux, à régler en administration) ; vide = ReliefWeb non lu
    'reliefweb_url' => 'https://api.reliefweb.int/v2/jobs',
    'recolte_max_par_chasse' => 200,     // nouvelles sources observées par chasse (§ 7.9.9)
    'verification_max_par_chasse' => 10,
    'rejet_jours' => 90,                 // une source rejetée n'est plus récoltée pendant ce délai
    'reexamen_jours' => 30,              // une source en pause est réessayée après ce délai

    // Jamais récoltés comme sources (§ 7.9.2) : moteurs, encyclopédies, vidéos, magasins d'applications, réseaux sans offres.
    'hotes_exclus' => [
        'google.', 'bing.com', 'yahoo.com', 'duckduckgo.com', 'wikipedia.org', 'wikimedia.org', 'youtube.com', 'youtu.be', 'vimeo.com',
        'dailymotion.com', 'play.google.com', 'apps.apple.com', 'pinterest.', 'reddit.com', 'quora.com', 'amazon.', 'scribd.com',
        'slideshare.net', 'medium.com', 'serpapi.com', 'bit.ly', 'lnkd.in', 'wa.me', 'goo.gl', 'tinyurl.com', 'whatsapp.com',
    ],
    // Pages de liste cherchées gratuitement à la vérification d'une source (§ 7.9.4)
    'chemins_liste' => ['/emplois', '/offres', '/offres-emploi', '/jobs', '/careers', '/recrutement', '/carrieres', '/stages', '/bourses'],
    // Mots d'un nom de source spécialisée (§ 7.9.4, § 7.9.5) ; un sous-domaine qui en contient un est gardé entier (§ 7.9.2)
    'mots_offre' => ['emploi', 'job', 'recrut', 'stage', 'bourse', 'carriere', 'career', 'talent', 'vacanc'],

    // Jamais inscrits comme sites de recherche (correction 4) : ce sont des agrégateurs ou des réseaux.
    'agregateurs' => [
        'linkedin.com', 'indeed.com', 'indeed.fr', 'glassdoor.com', 'glassdoor.fr', 'jooble.org', 'talent.com', 'careerjet.com',
        'google.com', 'facebook.com', 'x.com', 'twitter.com', 'instagram.com', 'tiktok.com', 't.me',
    ],

    // Anti-arnaque (§ 10 étape 5) : points par signal, par langue. Modifiables en administration.
    'arnaque' => [
        'argent' => ['points' => 50, 'mots' => ['frais de dossier', 'frais d\'inscription', 'frais de formation', 'payer pour postuler', 'caution',
            'processing fee', 'registration fee', 'application fee', 'pay to apply', 'taxa de inscricao']],
        'pyramide' => ['points' => 35, 'mots' => ['revenu illimite', 'gagnez', 'par jour depuis', 'travail depuis whatsapp', 'travaillez depuis votre telephone',
            'unlimited income', 'earn per day', 'work from whatsapp', 'crypto', 'forex', 'investissement garanti']],
        'mobile_money' => ['points' => 50, 'motif' => '/(mobile\s*money|momo|orange\s*money|wave|moov\s*money)[^.]{0,40}\d{3,}/u'],
        'majuscules' => ['points' => 10],
        'source_faible' => ['points' => 15],
        'employeur_confirme' => ['points' => 20],   // retiré du score : employeur nommé et retrouvé sur un autre canal
        // salaire par mois au-dessus de ces seuils, sans qualification demandée : +20
        'salaire' => ['points' => 20,
            'seuils_mois' => ['fcfa' => 750000, 'eur' => 6000, 'usd' => 6000, 'ngn' => 2000000, 'ghs' => 25000, 'kes' => 400000, 'mad' => 40000, 'dzd' => 300000, 'tnd' => 8000],
            'qualifications' => ['diplome', 'diplôme', 'bac', 'licence', 'master', 'bts', 'dut', 'experience', 'expérience', 'qualification', 'competences',
                'compétences', 'formation', 'niveau', 'profil recherche', 'profil', 'degree', 'qualified', 'years of'],
        ],
    ],
    'arnaque_rejet' => 60,
    'arnaque_verifier' => 40,

    // Poids du classement personnel (§ 10 quater), modifiables en administration.
    'classement_poids' => ['note' => 0.45, 'affinite' => 0.20, 'popularite' => 0.10, 'nouveaute' => 0.10, 'echeance' => 0.10, 'tendance' => 0.05],

    'modele_ia_rapide' => null,
    'modele_ia_eclaireur' => null,
];
