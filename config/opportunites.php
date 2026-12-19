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
    'exploration_part' => 0.2,
    'visiteur_recherches_ip_jour' => 30,
    'paliers_max' => 4,
    'note_minimale_affichage' => 35,
    'solde_relecture_minutes' => 60,      // solde SerpApi relu au plus une fois par heure et par clé
    'cache_requetes_heures' => 24,
    'historique_max_par_utilisateur' => 200,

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
    ],
    'arnaque_rejet' => 60,
    'arnaque_verifier' => 40,

    // Poids du classement personnel (§ 10 quater), modifiables en administration.
    'classement_poids' => ['note' => 0.45, 'affinite' => 0.20, 'popularite' => 0.10, 'nouveaute' => 0.10, 'echeance' => 0.10, 'tendance' => 0.05],

    'modele_ia_rapide' => null,
    'modele_ia_eclaireur' => null,
];
