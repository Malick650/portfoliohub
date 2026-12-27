<?php

declare(strict_types=1);

namespace App\Services\Seo;

/**
 * Exemples de CV et de lettre par métier (D-097) : un contenu écrit pour chaque métier, jamais un texte passe-partout.
 * Clé = adresse : /exemple-cv/<clé>. « ce » = groupe nominal pour les phrases (« de comptable », « d'infirmier »).
 */
final class Metiers
{
    /** @return array<string,array{nom:string,ce:string,accroche:string,missions:list<string>,competences:list<string>,conseil:string,lettre:string}> */
    public static function tous(): array
    {
        return [
            'comptable' => ['nom' => 'Comptable', 'ce' => 'de comptable',
                'accroche' => 'Comptable avec quatre ans d’expérience en entreprise commerciale : tenue des comptes, déclarations fiscales et préparation du bilan. Habitué aux délais de clôture et au travail avec un cabinet externe.',
                'missions' => ['Saisie et lettrage des factures clients et fournisseurs', 'Rapprochement bancaire mensuel de plusieurs comptes', 'Préparation des déclarations fiscales et sociales', 'Appui à la clôture annuelle et réponse aux auditeurs'],
                'competences' => ['Comptabilité générale', 'Rapprochement bancaire', 'Déclarations fiscales', 'Paie', 'Excel', 'Sage'],
                'conseil' => 'Citez le logiciel que vous maîtrisez vraiment et le volume traité : nombre de factures par mois, de comptes ou de salariés en paie. Ce sont les premiers chiffres qu’un recruteur cherche.',
                'lettre' => 'Depuis quatre ans, je tiens les comptes d’une entreprise commerciale, de la saisie des factures à la préparation du bilan. Je respecte les dates de clôture et je signale tôt ce qui ne correspond pas.'],
            'commercial' => ['nom' => 'Commercial', 'ce' => 'de commercial',
                'accroche' => 'Commercial terrain habitué à la prospection et au suivi d’un portefeuille de clients professionnels. À l’aise pour présenter une offre, négocier et conclure.',
                'missions' => ['Prospection de nouveaux clients par téléphone et sur le terrain', 'Présentation des produits et préparation des devis', 'Suivi des commandes, des paiements et des réclamations', 'Compte rendu hebdomadaire des visites et des ventes'],
                'competences' => ['Prospection', 'Négociation', 'Suivi de clientèle', 'Prise de parole', 'Rédaction de devis', 'Permis de conduire'],
                'conseil' => 'Donnez vos résultats : objectif fixé et objectif atteint, nombre de clients suivis, zone couverte. Une liste de tâches sans chiffre ressemble à toutes les autres.',
                'lettre' => 'Dans mon dernier poste, je suivais un portefeuille de clients professionnels tout en prospectant chaque semaine de nouveaux contacts. J’aime comprendre le besoin avant de proposer un prix.'],
            'assistant-administratif' => ['nom' => 'Assistant administratif', 'ce' => 'd’assistant administratif',
                'accroche' => 'Assistant administratif organisé, chargé de l’accueil, du courrier et du classement dans un service de dix personnes. Rédaction soignée et bonne maîtrise des outils bureautiques.',
                'missions' => ['Accueil des visiteurs et gestion des appels', 'Rédaction, mise en forme et suivi du courrier', 'Tenue de l’agenda et préparation des réunions', 'Classement des dossiers papier et numériques'],
                'competences' => ['Word et Excel', 'Rédaction', 'Accueil', 'Classement', 'Gestion d’agenda', 'Discrétion'],
                'conseil' => 'Soignez l’orthographe et la mise en page : pour ce poste, votre CV est déjà un échantillon de votre travail.',
                'lettre' => 'J’assure aujourd’hui l’accueil, le courrier et l’agenda d’un service de dix personnes. Mes collègues comptent sur moi pour retrouver un dossier vite et tenir les échéances.'],
            'infirmier' => ['nom' => 'Infirmier', 'ce' => 'd’infirmier',
                'accroche' => 'Infirmier diplômé d’État, expérience en médecine générale et aux urgences. Soins techniques, surveillance des patients et écoute des familles.',
                'missions' => ['Administration des traitements et surveillance des constantes', 'Pansements, prélèvements et pose de perfusions', 'Tenue du dossier de soins et transmissions à l’équipe', 'Information du patient et de sa famille'],
                'competences' => ['Soins infirmiers', 'Perfusion', 'Hygiène et asepsie', 'Gestes d’urgence', 'Transmissions écrites', 'Écoute'],
                'conseil' => 'Indiquez le service, le nombre de lits et vos horaires (jour, nuit, garde), puis votre diplôme et votre numéro d’inscription si l’employeur le demande.',
                'lettre' => 'Mon expérience en médecine générale et aux urgences m’a appris à garder mon calme, à prioriser et à transmettre une information claire à l’équipe suivante.'],
            'enseignant' => ['nom' => 'Enseignant', 'ce' => 'd’enseignant',
                'accroche' => 'Enseignant au collège depuis cinq ans, attentif à la progression de chaque élève. Cours préparés, évaluations régulières et échange suivi avec les parents.',
                'missions' => ['Préparation et animation des cours selon le programme', 'Conception et correction des évaluations', 'Soutien aux élèves en difficulté', 'Conseils de classe et rencontres avec les parents'],
                'competences' => ['Pédagogie', 'Gestion de classe', 'Évaluation', 'Préparation de cours', 'Outils numériques', 'Patience'],
                'conseil' => 'Précisez la matière, les niveaux et l’effectif des classes. Ajoutez un projet mené avec les élèves : club, sortie, concours.',
                'lettre' => 'J’enseigne au collège depuis cinq ans, dans des classes nombreuses et de niveaux différents. Je prépare chaque séance pour que l’élève le plus en retard trouve aussi sa place.'],
            'developpeur-web' => ['nom' => 'Développeur web', 'ce' => 'de développeur web',
                'accroche' => 'Développeur web spécialisé en PHP et JavaScript, de la base de données à l’interface. Habitué à livrer par petites étapes et à relire le code des autres.',
                'missions' => ['Développement de fonctionnalités en PHP et JavaScript', 'Conception et optimisation de la base de données', 'Correction d’anomalies et écriture de tests', 'Échanges avec le client et documentation'],
                'competences' => ['PHP', 'JavaScript', 'MySQL', 'Git', 'HTML et CSS', 'Tests'],
                'conseil' => 'Un lien vaut mieux qu’une longue liste de langages : ajoutez votre portfolio en ligne et deux projets que le recruteur peut ouvrir.',
                'lettre' => 'Je développe des sites et des outils internes, de la base de données à l’interface. Mon portfolio en ligne montre les projets que j’ai menés et le rôle que j’y ai tenu.'],
            'chauffeur' => ['nom' => 'Chauffeur', 'ce' => 'de chauffeur',
                'accroche' => 'Chauffeur livreur, permis valide, conduite prudente en ville et sur longue distance. Ponctuel, soigneux avec le véhicule et la marchandise.',
                'missions' => ['Livraison de marchandises selon la tournée du jour', 'Contrôle du véhicule avant chaque départ', 'Chargement, déchargement et bons de livraison', 'Relation avec les clients à la livraison'],
                'competences' => ['Conduite en ville', 'Conduite longue distance', 'Entretien courant', 'Lecture d’itinéraire', 'Ponctualité', 'Relation client'],
                'conseil' => 'Mettez les catégories de permis tout en haut du CV, avec le type de véhicule conduit. Sans cela, beaucoup de candidatures sont écartées dès la première lecture.',
                'lettre' => 'Je conduis chaque jour en ville et sur longue distance, sans accident ni marchandise perdue. Je contrôle mon véhicule avant de partir et je préviens dès qu’un retard se dessine.'],
            'vendeur' => ['nom' => 'Vendeur', 'ce' => 'de vendeur',
                'accroche' => 'Vendeur en boutique, souriant et à l’écoute, avec deux ans d’expérience en prêt-à-porter. Conseil, encaissement et tenue du rayon.',
                'missions' => ['Accueil et conseil des clients', 'Encaissement et contrôle de la caisse', 'Mise en rayon, étiquetage et inventaire', 'Présentation des nouveautés et des promotions'],
                'competences' => ['Accueil', 'Conseil client', 'Encaissement', 'Mise en rayon', 'Inventaire', 'Travail en équipe'],
                'conseil' => 'Nommez le type de produits vendus et précisez vos disponibilités : soirs, week-ends et jours de fête comptent beaucoup pour une boutique.',
                'lettre' => 'Depuis deux ans, j’accueille et je conseille les clients d’une boutique de prêt-à-porter. J’aime qu’un client reparte avec ce qu’il lui faut, et qu’il revienne.'],
            'serveur' => ['nom' => 'Serveur', 'ce' => 'de serveur',
                'accroche' => 'Serveur en restauration, rapide et attentif, habitué aux services de plus de quatre-vingts couverts. Bonne mémoire des commandes et sens de l’accueil.',
                'missions' => ['Mise en place de la salle', 'Accueil, prise de commande et service à table', 'Encaissement et clôture de caisse', 'Nettoyage et respect des règles d’hygiène'],
                'competences' => ['Service en salle', 'Prise de commande', 'Encaissement', 'Hygiène alimentaire', 'Rapidité', 'Anglais de base'],
                'conseil' => 'Indiquez le nombre de couverts et le type d’établissement. Une langue étrangère, même modeste, fait la différence dans les lieux touristiques.',
                'lettre' => 'Habitué aux services de plus de quatre-vingts couverts, je garde le sourire quand la salle est pleine et je travaille en lien étroit avec la cuisine.'],
            'electricien' => ['nom' => 'Électricien', 'ce' => 'd’électricien',
                'accroche' => 'Électricien du bâtiment, installation et dépannage en habitat et petits commerces. Travail propre et respect strict des règles de sécurité.',
                'missions' => ['Lecture de plans et pose du réseau électrique', 'Raccordement de tableaux, prises et éclairages', 'Recherche de pannes et remise en service', 'Contrôle de l’installation avant livraison'],
                'competences' => ['Installation électrique', 'Dépannage', 'Lecture de plans', 'Sécurité', 'Énergie solaire', 'Travail en hauteur'],
                'conseil' => 'Ajoutez vos habilitations et deux ou trois chantiers avec leur taille. Des photos de vos réalisations dans un portfolio convainquent plus vite qu’un long texte.',
                'lettre' => 'J’installe et je dépanne des réseaux électriques dans des maisons et de petits commerces. Je laisse un chantier propre et une installation contrôlée.'],
            'stage' => ['nom' => 'Stagiaire', 'ce' => 'de stage',
                'accroche' => 'Étudiant en deuxième année de gestion, à la recherche d’un stage de trois mois. Curieux, ponctuel et à l’aise avec Excel.',
                'missions' => ['Projet d’école : étude de marché pour un commerce de quartier', 'Trésorier de l’association étudiante', 'Cours particuliers de mathématiques à des collégiens', 'Aide à l’organisation d’un événement de deux cents personnes'],
                'competences' => ['Excel', 'Travail en équipe', 'Recherche documentaire', 'Prise de parole', 'Organisation', 'Anglais'],
                'conseil' => 'Écrivez les dates et la durée du stage dès le haut du CV, ainsi que l’école et le niveau. Vos projets d’étude et votre vie associative remplacent l’expérience.',
                'lettre' => 'Étudiant en deuxième année de gestion, je cherche un stage de trois mois pour mettre en pratique ce que j’apprends. J’ai déjà mené une étude de marché et tenu les comptes d’une association.'],
            'sans-experience' => ['nom' => 'Débutant sans expérience', 'ce' => 'sans expérience',
                'accroche' => 'Jeune diplômé motivé, disponible immédiatement, prêt à apprendre un métier sur le terrain. Sérieux, ponctuel et à l’aise avec le public.',
                'missions' => ['Bénévolat : distribution et accueil dans une association', 'Aide régulière dans le commerce familial', 'Capitaine d’une équipe de sport', 'Projet scolaire présenté devant un jury'],
                'competences' => ['Apprentissage rapide', 'Ponctualité', 'Accueil', 'Travail en équipe', 'Téléphone et ordinateur', 'Langues parlées'],
                'conseil' => 'Commencez par vos qualités et votre formation, puis montrez ce que vous avez déjà fait sans être payé : aide familiale, bénévolat, sport, projets. N’inventez jamais un emploi.',
                'lettre' => 'Je n’ai pas encore d’expérience professionnelle, mais j’ai déjà tenu des engagements : aide dans un commerce, bénévolat, projet scolaire. J’apprends vite et je suis disponible immédiatement.'],
        ];
    }
}
