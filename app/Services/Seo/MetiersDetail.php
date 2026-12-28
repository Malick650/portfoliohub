<?php

declare(strict_types=1);

namespace App\Services\Seo;

/**
 * Suite des exemples de CV par métier (D-125) : ce qu'un exemple court ne dit pas, écrit métier par métier.
 *  exp       deux expériences fictives : [poste, employeur, période, [réalisations]]
 *  formation lignes de formation       plus      langues, permis ou outils à ajouter en bas du CV
 *  debutant / confirme                 accroches selon l'ancienneté
 *  phrases   [phrase faible, phrase qui convainc]
 *  mots      mots que les recruteurs et les logiciels de tri cherchent
 *  erreurs   erreurs propres au métier  entretien questions souvent posées   faq  [question, réponse]
 * Règle D-097 : aucun salaire ni chiffre de marché sans source ; les personnes et entreprises des exemples sont fictives.
 */
final class MetiersDetail
{
    /** @return array<string,mixed> */
    public static function un(string $cle): array
    {
        return self::tous()[$cle] ?? [];
    }

    /** @return array<string,array<string,mixed>> */
    public static function tous(): array
    {
        return self::bureau() + self::commerce() + self::technique() + self::service() + self::debut();
    }

    /** @return array<string,array<string,mixed>> */
    private static function bureau(): array
    {
        return [
            'comptable' => [
                'exp' => [
                    ['Comptable', 'Société commerciale, 45 salariés', '2022 à aujourd’hui', ['Saisie et lettrage de 300 factures par mois', 'Rapprochement mensuel de cinq comptes bancaires', 'Préparation des déclarations fiscales et sociales dans les délais', 'Dossier de clôture annuelle remis au cabinet externe']],
                    ['Assistant comptable', 'Cabinet d’expertise comptable', '2020 à 2022', ['Tenue des comptes de douze petites entreprises', 'Relance des pièces manquantes auprès des clients']],
                ],
                'formation' => ['Licence en comptabilité et gestion, 2020', 'BTS comptabilité et gestion, 2018'], 'plus' => 'Excel (tableaux croisés), Sage, français courant, anglais professionnel',
                'debutant' => 'Titulaire d’un BTS en comptabilité, six mois de stage en cabinet : saisie des pièces, rapprochements bancaires et classement. À l’aise sur Excel, je cherche un premier poste d’assistant comptable.',
                'confirme' => 'Comptable avec dix ans de pratique, responsable de la clôture et de deux assistants. Interlocuteur du cabinet externe et de l’administration fiscale lors des contrôles.',
                'phrases' => [['Chargé de la comptabilité de l’entreprise', 'Tenue complète des comptes d’une société de 45 salariés, clôture remise chaque année avant la date demandée'], ['Bonne maîtrise d’Excel', 'Tableau de suivi des impayés créé sous Excel et mis à jour chaque semaine pour la direction']],
                'mots' => ['lettrage', 'rapprochement bancaire', 'clôture', 'bilan', 'TVA', 'SYSCOHADA', 'paie', 'Sage'],
                'erreurs' => ['Écrire « comptabilité » sans préciser le cycle suivi : clients, fournisseurs, paie ou général.', 'Oublier le référentiel utilisé. En Afrique de l’Ouest et centrale, citez le SYSCOHADA ; en France, le plan comptable général.', 'Donner des chiffres confidentiels d’un ancien employeur : un volume suffit, jamais le nom d’un client.'],
                'entretien' => ['Comment traitez-vous une facture sans bon de commande ?', 'Racontez une clôture difficile.', 'Que faites-vous si le solde bancaire ne correspond pas ?'],
                'faq' => [['Quel diplôme mettre en avant pour un poste de comptable ?', 'Le plus élevé en lien avec la comptabilité, avec l’année et l’établissement. Si vous préparez un diplôme supérieur, écrivez « en cours » et l’année prévue.'], ['Faut-il citer tous les logiciels ?', 'Seulement ceux que vous sauriez utiliser dès demain. Classez-les : maîtrisé, déjà utilisé.']],
            ],
            'assistant-administratif' => [
                'exp' => [
                    ['Assistant administratif', 'Entreprise de services, 10 personnes', '2021 à aujourd’hui', ['Accueil de 25 visiteurs et 40 appels par jour', 'Courrier enregistré et distribué avant 10 heures', 'Réunion hebdomadaire préparée, compte rendu envoyé le jour même']],
                    ['Agent d’accueil', 'Établissement scolaire privé', '2019 à 2021', ['Inscription et dossiers de 400 élèves', 'Tenue du registre et des absences']],
                ],
                'formation' => ['BTS assistant de gestion, 2019', 'Baccalauréat, 2017'], 'plus' => 'Word, Excel, messagerie et agenda partagé, français soigné, anglais simple',
                'debutant' => 'Diplômé en gestion administrative, stage de trois mois à l’accueil d’une mairie. Orthographe sûre, frappe rapide et goût du classement.',
                'confirme' => 'Assistant administratif depuis huit ans, habitué à gérer seul le courrier, les achats de fournitures et les dossiers du personnel d’un service entier.',
                'phrases' => [['Gestion du courrier', 'Mise en place d’un registre numérique du courrier : chaque lettre se retrouve par nom ou par date'], ['Sens de l’organisation', 'Agenda de trois responsables tenu sans double rendez-vous']],
                'mots' => ['accueil', 'courrier', 'agenda', 'compte rendu', 'archivage', 'pack Office', 'standard téléphonique', 'fournitures'],
                'erreurs' => ['Laisser une faute d’orthographe : pour ce poste, elle suffit souvent à écarter le CV.', 'Aligner des qualités (« dynamique, motivé ») sans une seule tâche précise.', 'Oublier la taille du service et le nombre de personnes assistées.'],
                'entretien' => ['Deux responsables vous demandent un travail urgent en même temps : que faites-vous ?', 'Comment classez-vous un dossier papier et sa version numérique ?', 'Comment répondez-vous à un visiteur mécontent ?'],
                'faq' => [['Quelle différence avec un CV de secrétaire ?', 'L’assistant administratif touche souvent à plus de sujets : achats, dossiers du personnel, factures. Le secrétaire travaille surtout pour une personne ou une direction. Reprenez le mot exact de l’annonce.'], ['Dois-je passer un test ?', 'C’est fréquent : une lettre à rédiger ou un tableau à compléter. Entraînez-vous sur Word et Excel avant l’entretien.']],
            ],
            'secretaire' => [
                'exp' => [
                    ['Secrétaire de direction', 'Cabinet de conseil', '2021 à aujourd’hui', ['Agenda et déplacements du directeur', 'Rédaction de 15 courriers par semaine, relus et classés', 'Comptes rendus de réunion envoyés sous 24 heures']],
                    ['Secrétaire', 'Cabinet médical', '2018 à 2021', ['Prise de rendez-vous pour trois médecins', 'Dossiers des patients tenus dans le respect du secret']],
                ],
                'formation' => ['BTS secrétariat de direction, 2018'], 'plus' => 'Word, Excel, PowerPoint, prise de notes rapide, anglais courant à l’écrit',
                'debutant' => 'Jeune diplômé en secrétariat, stage dans une étude notariale : accueil, frappe de courriers et classement. Discret et à l’aise au téléphone.',
                'confirme' => 'Secrétaire de direction depuis douze ans auprès de dirigeants : conseils d’administration, voyages, dossiers confidentiels et coordination de deux secrétaires.',
                'phrases' => [['Secrétariat de direction', 'Agenda d’un directeur tenu sur quatre sites, avec déplacements réservés et dossiers prêts la veille'], ['Rédaction de courriers', 'Réponse préparée à chaque courrier en moins de deux jours, signée sans retouche dans la plupart des cas']],
                'mots' => ['agenda', 'compte rendu', 'confidentialité', 'rédaction', 'accueil téléphonique', 'déplacements', 'classement', 'PowerPoint'],
                'erreurs' => ['Taire le mot « confidentialité » alors que l’annonce parle de direction.', 'Annoncer « anglais courant » sans pouvoir tenir une conversation : le test est rapide.', 'Envoyer un CV mal aligné : la mise en page fait partie de l’épreuve.'],
                'entretien' => ['Une personne insiste pour parler au directeur, qui ne veut pas être dérangé. Que dites-vous ?', 'Comment préparez-vous un déplacement de trois jours ?', 'Quelle information gardez-vous pour vous, même face à un collègue ?'],
                'faq' => [['Faut-il indiquer sa vitesse de frappe ?', 'Oui si vous l’avez mesurée récemment. Sinon, montrez votre rapidité par un exemple concret : compte rendu envoyé le jour même.'], ['Peut-on se présenter pour une direction après un cabinet médical ?', 'Oui. Le secret, les rendez-vous serrés et l’accueil de personnes inquiètes sont des atouts réels : dites-le dans la lettre.']],
            ],
            'ressources-humaines' => [
                'exp' => [
                    ['Chargé des ressources humaines', 'Entreprise industrielle, 80 salariés', '2021 à aujourd’hui', ['Quinze recrutements menés en un an, de l’annonce à l’arrivée', 'Contrats, avenants et dossiers du personnel tenus à jour', 'Éléments variables de paie transmis chaque mois sans retard']],
                    ['Assistant RH', 'Société de transport', '2019 à 2021', ['Tri de candidatures et prise de rendez-vous', 'Suivi des congés et des visites médicales']],
                ],
                'formation' => ['Master en gestion des ressources humaines, 2019', 'Licence en droit, 2017'], 'plus' => 'Logiciel de paie, Excel, droit du travail du pays d’exercice, anglais professionnel',
                'debutant' => 'Diplômé en ressources humaines, stage de six mois au recrutement : rédaction d’annonces, tri de CV et accueil des candidats. Bonne connaissance du code du travail.',
                'confirme' => 'Responsable RH depuis neuf ans, équipe de trois personnes et 250 salariés suivis. Négociation avec les représentants du personnel et plan de formation annuel.',
                'phrases' => [['Participation au recrutement', 'Délai moyen entre l’annonce et l’embauche ramené de huit à cinq semaines grâce à un premier entretien par téléphone'], ['Gestion administrative du personnel', 'Quatre-vingts dossiers complets et vérifiés avant l’inspection du travail']],
                'mots' => ['recrutement', 'intégration', 'paie', 'droit du travail', 'contrats', 'formation', 'dialogue social', 'déclarations sociales'],
                'erreurs' => ['Mélanger recrutement, paie et formation sans dire ce que vous faisiez seul.', 'Citer des cas de salariés reconnaissables.', 'Oublier l’effectif : gérer 20 ou 500 personnes n’est pas le même métier.'],
                'entretien' => ['Un responsable veut embaucher sans contrat écrit : que répondez-vous ?', 'Comment annoncez-vous un refus à un candidat ?', 'Quelle règle du droit du travail revient le plus dans votre quotidien ?'],
                'faq' => [['Un juriste peut-il viser les ressources humaines ?', 'Oui, surtout pour les contrats et les relations sociales. Mettez en titre le poste visé et placez les matières de droit du travail en premier.'], ['Quel droit du travail indiquer ?', 'Celui du pays où vous avez exercé. Si vous changez de pays, écrivez que vous vous mettez à jour, sans prétendre le connaître déjà.']],
            ],
            'logisticien' => [
                'exp' => [
                    ['Logisticien', 'Distributeur alimentaire', '2021 à aujourd’hui', ['Quarante livraisons planifiées par semaine', 'Suivi de six transporteurs et comparaison des coûts', 'Dossiers de douane préparés avant l’arrivée des conteneurs']],
                    ['Assistant logistique', 'Organisation humanitaire', '2019 à 2021', ['Inventaire mensuel de trois entrepôts', 'Bons de sortie et suivi du carburant']],
                ],
                'formation' => ['Licence en transport et logistique, 2019'], 'plus' => 'Excel avancé, logiciel de gestion d’entrepôt, anglais professionnel, permis B',
                'debutant' => 'Diplômé en transport et logistique, stage au port : suivi de conteneurs, pointage et documents d’expédition. Prêt à travailler sur le terrain et en horaires décalés.',
                'confirme' => 'Responsable logistique, onze ans entre entreprise et organisations internationales. Budget transport, contrats de sous-traitance et équipe de huit personnes.',
                'phrases' => [['Gestion des stocks', 'Ruptures de stock divisées par deux en un an grâce à un seuil d’alerte par produit'], ['Suivi du transport', 'Retards signalés au client avant l’heure prévue, pour chaque livraison']],
                'mots' => ['approvisionnement', 'transport', 'entrepôt', 'douane', 'incoterms', 'inventaire', 'flotte', 'achats'],
                'erreurs' => ['Ne pas dire si vous veniez d’une ONG ou d’une entreprise : les procédures d’achat sont différentes.', 'Écrire « gestion de la logistique » sans volume ni zone.', 'Oublier les documents maîtrisés : connaissement, lettre de voiture, déclaration en douane.'],
                'entretien' => ['Un camion est bloqué à la frontière : quelles sont vos trois premières actions ?', 'Comment choisissez-vous un transporteur ?', 'Comment organisez-vous un inventaire sans arrêter le travail ?'],
                'faq' => [['Logisticien et magasinier, est-ce le même CV ?', 'Non. Le magasinier s’occupe du stock sur place ; le logisticien planifie achats, transport et délais. Gardez les missions qui correspondent à l’annonce.'], ['L’anglais est-il nécessaire ?', 'Souvent, pour les organisations internationales et l’import. Indiquez un niveau de A1 à C2 plutôt que « moyen ».']],
            ],
        ];
    }

    /** @return array<string,array<string,mixed>> */
    private static function commerce(): array
    {
        return [
            'commercial' => [
                'exp' => [
                    ['Commercial terrain', 'Distributeur de matériel de bureau', '2021 à aujourd’hui', ['Portefeuille de 60 clients professionnels', 'Vingt visites et trente appels de prospection par semaine', 'Objectif annuel atteint deux années de suite']],
                    ['Agent commercial', 'Opérateur de téléphonie', '2019 à 2021', ['Vente d’abonnements aux petites entreprises', 'Relance des factures impayées']],
                ],
                'formation' => ['BTS négociation et relation client, 2019'], 'plus' => 'Permis B, logiciel de suivi des clients, Excel, anglais de contact',
                'debutant' => 'Titulaire d’un BTS de vente, j’ai financé mes études en vendant sur les marchés. À l’aise au téléphone, je cherche un premier portefeuille à développer.',
                'confirme' => 'Responsable commercial, dix ans de vente aux entreprises, zone de trois régions et équipe de quatre vendeurs. Négociation de contrats annuels.',
                'phrases' => [['Développement du chiffre d’affaires', 'Dix-huit nouveaux clients signés en un an, dont trois parmi les dix plus gros de l’agence'], ['Bon relationnel', 'Neuf clients sur dix ont renouvelé leur contrat l’année suivante']],
                'mots' => ['prospection', 'portefeuille clients', 'négociation', 'objectifs', 'devis', 'fidélisation', 'CRM', 'secteur'],
                'erreurs' => ['Ne donner aucun résultat : sans chiffre, le recruteur imagine le pire.', 'Annoncer un pourcentage sans point de départ : « + 30 % » de quoi ?', 'Oublier le type de client : particuliers, commerces ou grandes entreprises.'],
                'entretien' => ['Vendez-moi l’objet posé sur cette table.', 'Un bon client demande une remise que vous ne pouvez pas accorder : que dites-vous ?', 'Racontez une vente perdue et ce qu’elle vous a appris.'],
                'faq' => [['Que mettre si je n’ai pas le droit de donner mes chiffres ?', 'Des proportions ou un rang : « objectif dépassé », « deuxième vendeur sur huit ». Vous restez vrai sans dévoiler l’entreprise.'], ['Le permis est-il indispensable ?', 'Pour un poste de terrain, presque toujours. Placez-le en haut, à côté de la zone que vous pouvez couvrir.']],
            ],
            'vendeur' => [
                'exp' => [
                    ['Vendeur prêt-à-porter', 'Boutique de centre-ville', '2023 à aujourd’hui', ['Conseil à une cinquantaine de clients par jour', 'Vitrine renouvelée toutes les deux semaines', 'Inventaire mensuel à deux']],
                    ['Vendeur', 'Magasin de chaussures', '2021 à 2023', ['Mise en rayon et étiquetage', 'Encaissement et fermeture du magasin']],
                ],
                'formation' => ['Baccalauréat, 2021'], 'plus' => 'Caisse enregistreuse, paiement mobile, disponible soirs et week-ends',
                'debutant' => 'Souriant et ponctuel, j’aide depuis trois ans au commerce familial : accueil, rangement et caisse. Disponible tout de suite, samedi compris.',
                'confirme' => 'Premier vendeur depuis sept ans, chargé des plannings, de la formation des nouveaux et des commandes. Habitué aux périodes de fêtes et de soldes.',
                'phrases' => [['Vente de vêtements', 'Un article complémentaire proposé à chaque client : ceinture, chemise ou retouche'], ['Tenue du rayon', 'Rayon homme réorganisé par taille : les clients trouvent seuls, les retours en réserve ont baissé']],
                'mots' => ['conseil client', 'encaissement', 'mise en rayon', 'inventaire', 'vitrine', 'fidélisation', 'réassort', 'polyvalence'],
                'erreurs' => ['Oublier ses disponibilités, première question de l’employeur.', 'Écrire « vendeur » sans dire quoi : vêtements, téléphones et pièces auto demandent des savoirs différents.', 'Mettre une photo de soirée ou en lunettes noires.'],
                'entretien' => ['Un client hésite entre deux articles : que faites-vous ?', 'Comment réagissez-vous si vous voyez un vol ?', 'Pourquoi notre magasin plutôt qu’un autre ?'],
                'faq' => [['Le travail au marché compte-t-il comme expérience ?', 'Oui. Écrivez ce que vous vendiez, le nombre de clients et ce que vous gériez seul : prix, caisse, stock.'], ['CV en main propre ou par internet ?', 'Pour une boutique, passez aux heures calmes et demandez le responsable. Gardez aussi le PDF pour l’envoyer par WhatsApp ou e-mail.']],
            ],
            'caissier' => [
                'exp' => [
                    ['Caissier', 'Supermarché', '2022 à aujourd’hui', ['Environ 200 clients par jour', 'Clôture de caisse sans écart sur douze mois', 'Formation de deux nouveaux caissiers']],
                    ['Caissier', 'Station-service', '2020 à 2022', ['Encaissement en espèces, carte et Mobile Money', 'Remise en banque quotidienne']],
                ],
                'formation' => ['Baccalauréat, série gestion, 2020'], 'plus' => 'Logiciel de caisse, calcul rapide, français et langues locales',
                'debutant' => 'Bachelier en gestion, rapide en calcul, j’ai tenu la caisse de la kermesse de mon école et du commerce de ma famille. Prêt à travailler le week-end.',
                'confirme' => 'Chef de caisse depuis cinq ans : douze caisses, plannings, contrôle des fonds et règlement des litiges avec les clients.',
                'phrases' => [['Encaissement des clients', 'Deux cents passages par jour, écart de caisse nul depuis un an'], ['Gestion des problèmes', 'Erreurs de prix réglées en moins de deux minutes, sans bloquer la file']],
                'mots' => ['encaissement', 'fond de caisse', 'clôture', 'Mobile Money', 'terminal de paiement', 'accueil', 'écart de caisse', 'fidélité'],
                'erreurs' => ['Cacher un écart de caisse passé si on vous pose la question : expliquez ce que vous avez changé.', 'Ne pas citer les moyens de paiement maîtrisés.', 'Oublier que le poste demande de rester debout et de travailler en horaires décalés.'],
                'entretien' => ['Il manque 5 000 dans votre caisse le soir : que faites-vous ?', 'Un client conteste un prix devant toute la file : comment réagissez-vous ?', 'Comment repérez-vous un faux billet ?'],
                'faq' => [['Comment prouver son honnêteté sur un CV ?', 'Par des faits : clôtures sans écart, remise en banque confiée, durée passée chez le même employeur, et une personne à contacter.'], ['Peut-on postuler sans expérience de caisse ?', 'Oui. Montrez que vous avez déjà tenu de l’argent pour d’autres : association, commerce familial, événement.']],
            ],
            'magasinier' => [
                'exp' => [
                    ['Magasinier', 'Grossiste en pièces automobiles', '2022 à aujourd’hui', ['Stock de 1 200 références', 'Trente commandes préparées par jour', 'Inventaire tournant chaque semaine']],
                    ['Manutentionnaire', 'Entrepôt portuaire', '2020 à 2022', ['Chargement et déchargement de conteneurs', 'Rangement par zone et par date']],
                ],
                'formation' => ['CAP magasinage, 2020', 'Formation à la conduite de chariot élévateur, 2022'], 'plus' => 'Lecteur de codes-barres, Excel, permis B',
                'debutant' => 'Formé au magasinage, stage de deux mois en entrepôt : réception, étiquetage et préparation de commandes. Soigneux et résistant.',
                'confirme' => 'Chef magasinier, neuf ans d’expérience, responsable de 5 000 références et de quatre personnes. Mise en place d’un rangement par rotation.',
                'phrases' => [['Rangement du magasin', 'Allées renommées et étiquetées : une pièce se trouve en moins d’une minute'], ['Réception des marchandises', 'Chaque livraison contrôlée avant signature, réserves écrites sur le bon']],
                'mots' => ['réception', 'préparation de commandes', 'inventaire', 'chariot élévateur', 'étiquetage', 'FIFO', 'bon de livraison', 'stock'],
                'erreurs' => ['Oublier la date de validité du permis cariste.', 'Ne pas donner le nombre de références ou de commandes.', 'Écrire « aide-magasinier » si vous teniez le magasin seul : décrivez votre vrai rôle.'],
                'entretien' => ['Le stock du logiciel ne correspond pas au rayon : que faites-vous ?', 'Comment signalez-vous une marchandise abîmée ?', 'Quelles règles suivez-vous avec un chariot élévateur ?'],
                'faq' => [['Le permis cariste est-il obligatoire ?', 'Pas pour tous les postes, mais il fait la différence. S’il est en cours, écrivez la date prévue.'], ['Faut-il savoir utiliser un ordinateur ?', 'De plus en plus. Citez le logiciel de stock ou, à défaut, votre pratique d’Excel.']],
            ],
            'community-manager' => [
                'exp' => [
                    ['Community manager', 'Agence de communication', '2023 à aujourd’hui', ['Pages de cinq commerces animées chaque semaine', 'Réponse aux messages en moins de deux heures en journée', 'Bilan mensuel remis à chaque client']],
                    ['Animateur de pages, indépendant', 'Restaurants et boutiques', '2021 à 2023', ['Photos, textes et petites vidéos', 'Budgets publicitaires suivis au jour le jour']],
                ],
                'formation' => ['Licence en communication, 2021'], 'plus' => 'Canva, montage vidéo sur téléphone, Meta Business Suite, français sans faute',
                'debutant' => 'Diplômé en communication, j’ai fait vivre la page de mon association pendant deux ans : publications, photos d’événements et réponses aux membres.',
                'confirme' => 'Responsable des réseaux sociaux depuis six ans : stratégie, calendrier, budget publicitaire et équipe de deux créateurs de contenu.',
                'phrases' => [['Gestion des réseaux sociaux', 'Page d’un restaurant passée de 800 à 4 500 abonnés en un an, sans achat d’abonnés'], ['Création de contenu', 'Trois publications par semaine, dont une vidéo tournée et montée sur place']],
                'mots' => ['calendrier éditorial', 'engagement', 'modération', 'publicité en ligne', 'statistiques', 'Canva', 'vidéo courte', 'ton de marque'],
                'erreurs' => ['Donner un nombre d’abonnés sans la durée ni le point de départ.', 'Oublier les liens : un recruteur ira voir tout de suite.', 'Laisser ses propres pages publiques en désordre.'],
                'entretien' => ['Un client publie un avis très négatif : quelle est votre réponse ?', 'Quels chiffres regardez-vous en premier le lundi ?', 'Quelle publication de notre page changeriez-vous, et pourquoi ?'],
                'faq' => [['Faut-il un diplôme pour ce métier ?', 'Les exemples comptent davantage. Deux pages bien tenues, avec leurs chiffres, valent mieux qu’un long intitulé.'], ['CV ou portfolio ?', 'Les deux : le CV pour le parcours, le portfolio pour montrer publications, visuels et résultats.']],
            ],
        ];
    }

    /** @return array<string,array<string,mixed>> */
    private static function technique(): array
    {
        return [
            'developpeur-web' => [
                'exp' => [
                    ['Développeur web', 'Agence numérique', '2022 à aujourd’hui', ['Huit sites livrés en PHP et JavaScript', 'Temps de chargement d’une boutique réduit de 6 à 2 secondes', 'Relecture du code et tests avant chaque mise en ligne']],
                    ['Développeur junior', 'Service informatique d’une école', '2020 à 2022', ['Outil interne de suivi des notes', 'Correction d’anomalies et aide aux utilisateurs']],
                ],
                'formation' => ['Licence en informatique, 2020'], 'plus' => 'PHP, Laravel, JavaScript, MySQL, Git, Linux, anglais technique',
                'debutant' => 'Développeur formé à l’université et par projets personnels : trois applications en ligne, code public. Je cherche une équipe où le code est relu.',
                'confirme' => 'Développeur principal, neuf ans d’expérience. Choix techniques, accompagnement de trois développeurs et maintien en service d’une plateforme utilisée tous les jours.',
                'phrases' => [['Développement d’applications web', 'Module de paiement développé et testé, 300 commandes par mois sans intervention manuelle'], ['Connaissance de Git', 'Branches, relecture et retour arrière : aucune mise en ligne faite à la main']],
                'mots' => ['PHP', 'Laravel', 'JavaScript', 'API', 'base de données', 'tests', 'intégration continue', 'sécurité'],
                'erreurs' => ['Noter ses compétences avec des étoiles ou des pourcentages : personne ne sait ce que veut dire « 80 % en PHP ».', 'Citer vingt technologies vues une fois en cours.', 'Donner un lien de projet qui ne s’ouvre plus.'],
                'entretien' => ['Expliquez un bogue difficile et comment vous l’avez trouvé.', 'Comment protégez-vous un formulaire contre les abus ?', 'Que faites-vous avant de modifier un code que vous n’avez pas écrit ?'],
                'faq' => [['Faut-il mettre son compte GitHub ?', 'Oui s’il montre du code récent et lisible. Épinglez deux ou trois projets avec une courte explication.'], ['Un autodidacte peut-il postuler ?', 'Oui. Placez les projets avant la formation et dites votre rôle exact dans chacun.']],
            ],
            'graphiste' => [
                'exp' => [
                    ['Graphiste', 'Indépendant', '2022 à aujourd’hui', ['Vingt identités visuelles pour commerces et associations', 'Fichiers prêts pour l’imprimeur, sans retour pour erreur']],
                    ['Graphiste', 'Agence de publicité', '2020 à 2022', ['Affiches, brochures et visuels de campagne', 'Trois projets menés en parallèle']],
                ],
                'formation' => ['Diplôme en arts graphiques, 2020'], 'plus' => 'Photoshop, Illustrator, InDesign, Canva, bases de vidéo',
                'debutant' => 'Diplômé en arts graphiques, j’ai créé l’affiche du festival de mon école et le logo de deux commerces. Mon portfolio présente six projets expliqués.',
                'confirme' => 'Directeur artistique, douze ans d’agence : direction de projets, présentation aux clients et encadrement de deux graphistes.',
                'phrases' => [['Création de logos', 'Logo d’une boulangerie décliné sur enseigne, sac et réseaux sociaux'], ['Maîtrise de la suite Adobe', 'Brochure de 24 pages mise en page sous InDesign et livrée à l’imprimeur dans les délais']],
                'mots' => ['identité visuelle', 'charte graphique', 'mise en page', 'prépresse', 'typographie', 'Illustrator', 'réseaux sociaux', 'maquette'],
                'erreurs' => ['Faire un CV si décoré qu’on ne le lit plus.', 'Montrer des travaux d’école sans le dire.', 'Oublier de citer les autres : photographe, imprimeur, agence.'],
                'entretien' => ['Un client n’aime aucune de vos trois propositions : que faites-vous ?', 'Pourquoi cette police dans ce projet ?', 'Quels réglages vérifiez-vous avant l’impression ?'],
                'faq' => [['Combien de projets montrer ?', 'Six à dix, les meilleurs. Pour chacun : la demande, votre réponse et le résultat.'], ['Peut-on montrer un travail fait pour une agence ?', 'Souvent oui, avec le nom de l’agence et votre rôle. Demandez l’accord si le projet n’est pas public.']],
            ],
            'electricien' => [
                'exp' => [
                    ['Électricien du bâtiment', 'Entreprise d’électricité générale', '2021 à aujourd’hui', ['Installation complète de quinze maisons', 'Pose de tableaux et mise à la terre', 'Pannes réglées dans la journée pour les commerces du quartier']],
                    ['Aide-électricien', 'Chantiers résidentiels', '2018 à 2021', ['Saignées, tirage de câbles et pose de gaines', 'Préparation du matériel']],
                ],
                'formation' => ['CAP électricité, 2018', 'Formation aux installations solaires, 2023'], 'plus' => 'Habilitation électrique, permis B, outillage personnel',
                'debutant' => 'Titulaire d’un CAP, un an d’apprentissage sur des chantiers de maisons. Je sais tirer les câbles, raccorder et laisser un chantier propre.',
                'confirme' => 'Chef d’équipe, douze ans d’expérience, chantiers de logements et de bureaux. Lecture de plans, devis, commandes et contrôle final.',
                'phrases' => [['Travaux d’électricité', 'Installation d’un immeuble de huit appartements, contrôlée sans réserve à la livraison'], ['Dépannage', 'Recherche de panne méthodique, circuit par circuit, avec explication au client']],
                'mots' => ['tableau électrique', 'mise à la terre', 'câblage', 'habilitation', 'dépannage', 'photovoltaïque', 'courant faible', 'normes'],
                'erreurs' => ['Ne pas donner la date et le niveau de l’habilitation.', 'Oublier le type de chantier : maison, industrie ou solaire.', 'Joindre des photos sombres où l’on ne voit pas le travail.'],
                'entretien' => ['Quelles vérifications faites-vous avant de toucher à un tableau ?', 'Un disjoncteur saute sans cesse : par où commencez-vous ?', 'Comment expliquez-vous un surcoût à un client ?'],
                'faq' => [['Que faire si j’ai appris sur le tas, sans diplôme ?', 'Listez vos chantiers avec l’année et une personne à contacter. Renseignez-vous sur la validation des acquis dans votre pays.'], ['Le solaire mérite-t-il une ligne à part ?', 'Oui, si vous avez vraiment posé des panneaux : donnez la puissance ou le nombre d’installations.']],
            ],
            'ingenieur-genie-civil' => [
                'exp' => [
                    ['Ingénieur travaux', 'Entreprise de construction', '2021 à aujourd’hui', ['Immeuble de quatre étages, des fondations à la livraison', 'Coordination de 35 ouvriers et six sous-traitants', 'Réunion de chantier et compte rendu chaque semaine']],
                    ['Ingénieur d’études', 'Bureau d’études', '2019 à 2021', ['Métrés et notes de calcul', 'Plans d’exécution sous AutoCAD']],
                ],
                'formation' => ['Diplôme d’ingénieur en génie civil, 2019'], 'plus' => 'AutoCAD, logiciel de calcul de structure, MS Project, anglais professionnel, permis B',
                'debutant' => 'Jeune ingénieur en génie civil, projet de fin d’études sur un pont routier et stage de six mois sur un chantier de logements.',
                'confirme' => 'Directeur de travaux, quatorze ans d’expérience en bâtiment et routes. Budget, planning, sécurité et relation avec le maître d’ouvrage.',
                'phrases' => [['Suivi de chantier', 'Chantier de 18 mois livré à la date prévue, avec un planning revu chaque lundi'], ['Respect de la sécurité', 'Quart d’heure sécurité tous les matins, aucun accident grave sur la durée du chantier']],
                'mots' => ['conduite de travaux', 'métré', 'béton armé', 'planning', 'maître d’ouvrage', 'sous-traitance', 'topographie', 'contrôle qualité'],
                'erreurs' => ['Écrire « suivi de projets » sans type d’ouvrage ni surface.', 'S’attribuer un ouvrage entier quand on n’a traité qu’un lot.', 'Dépasser deux pages de CV : une liste de chantiers à part suffit.'],
                'entretien' => ['Le béton livré ne correspond pas à la commande : que décidez-vous ?', 'Comment rattrapez-vous deux semaines de retard ?', 'Quel ouvrage vous a le plus appris ?'],
                'faq' => [['Faut-il joindre une liste de projets ?', 'Oui, sur une page séparée ou dans un portfolio : photo, lieu, surface, montant si vous pouvez le dire, votre rôle.'], ['Études ou travaux : un seul CV ?', 'Deux versions valent mieux. Mettez en premier l’expérience qui correspond au poste.']],
            ],
            'macon' => [
                'exp' => [
                    ['Maçon', 'Entreprise de construction', '2020 à aujourd’hui', ['Fondations et murs d’une dizaine de maisons', 'Enduits intérieurs et extérieurs', 'Deux apprentis formés']],
                    ['Aide-maçon', 'Chantiers de quartier', '2016 à 2020', ['Préparation du mortier et du béton', 'Montage d’échafaudages']],
                ],
                'formation' => ['Apprentissage en maçonnerie, 2016'], 'plus' => 'Outillage personnel, déplacements possibles, lecture de plans simples',
                'debutant' => 'Aide-maçon depuis un an, solide et ponctuel. Je sais préparer le mortier, monter un mur droit et tenir un chantier rangé.',
                'confirme' => 'Chef de chantier maçonnerie, quinze ans de métier. Équipes de huit personnes, commandes de matériaux et contact avec le propriétaire.',
                'phrases' => [['Construction de maisons', 'Maison de quatre pièces montée en trois mois, des fondations au toit'], ['Travail soigné', 'Murs contrôlés au niveau et au fil à plomb à chaque rang']],
                'mots' => ['fondations', 'coffrage', 'ferraillage', 'parpaings', 'dalle', 'enduit', 'échafaudage', 'lecture de plans'],
                'erreurs' => ['Croire qu’un maçon n’a pas besoin de CV : une page simple avec trois chantiers suffit.', 'Oublier le téléphone d’un ancien client qui accepte de témoigner.', 'Ne pas dire dans quelles villes vous acceptez de travailler.'],
                'entretien' => ['Comment dosez-vous le béton d’une dalle ?', 'Que faites-vous s’il pleut le jour du coulage ?', 'Comment vérifiez-vous l’équerrage d’un mur ?'],
                'faq' => [['Je n’ai pas de contrat écrit pour mes anciens chantiers. Que faire ?', 'Notez l’année, la ville, l’ouvrage et le contact du propriétaire. Des photos datées aident beaucoup.'], ['Faut-il des photos dans le CV ?', 'Pas dans le CV lui-même. Mettez-les dans un portfolio et donnez le lien.']],
            ],
            'menuisier' => [
                'exp' => [
                    ['Menuisier', 'Atelier bois et aluminium', '2020 à aujourd’hui', ['Portes, fenêtres et placards sur mesure', 'Prise de mesures et pose chez le client', 'Entretien des machines de l’atelier']],
                    ['Apprenti menuisier', 'Atelier familial', '2017 à 2020', ['Débit, ponçage et vernissage', 'Aide à la pose']],
                ],
                'formation' => ['CAP menuiserie, 2020'], 'plus' => 'Lecture de plans, devis, permis B',
                'debutant' => 'Apprenti menuisier trois ans dans un atelier familial. Je sais débiter, assembler et finir un meuble simple, et je prends soin des machines.',
                'confirme' => 'Menuisier depuis quinze ans, responsable d’un atelier de cinq personnes : cuisines, escaliers, devis et relation avec les architectes.',
                'phrases' => [['Fabrication de meubles', 'Cuisine complète dessinée, fabriquée et posée en quatre semaines'], ['Pose de portes', 'Vingt portes posées dans un immeuble neuf, sans reprise après contrôle']],
                'mots' => ['sur mesure', 'agencement', 'aluminium', 'assemblage', 'pose', 'finition', 'débit', 'devis'],
                'erreurs' => ['Ne pas distinguer bois, aluminium et agencement.', 'Oublier les machines que vous savez régler.', 'Montrer trop de photos d’un même meuble.'],
                'entretien' => ['Comment calculez-vous la quantité de bois d’un meuble ?', 'La porte frotte après la pose : que faites-vous ?', 'Quelles protections portez-vous à la scie ?'],
                'faq' => [['Comment présenter un travail à son compte ?', 'Comme un emploi : « Menuisier indépendant », la période, le type de clients et trois réalisations.'], ['Le devis fait-il partie du métier ?', 'Oui dans beaucoup d’ateliers. Si vous savez le faire, dites-le : c’est un vrai avantage.']],
            ],
            'technicien-de-maintenance' => [
                'exp' => [
                    ['Technicien de maintenance', 'Usine agroalimentaire', '2021 à aujourd’hui', ['Entretien préventif de douze machines', 'Astreinte une semaine sur trois', 'Carnet de pannes rempli après chaque intervention']],
                    ['Technicien', 'Société de climatisation', '2018 à 2021', ['Dépannage chez les clients', 'Remplacement de moteurs et de compresseurs']],
                ],
                'formation' => ['BTS maintenance industrielle, 2018'], 'plus' => 'Schémas électriques et hydrauliques, soudure de base, permis B',
                'debutant' => 'Titulaire d’un BTS, stage de quatre mois dans une usine : graissage, contrôles et remplacement de roulements. Je sais lire un schéma et je note tout.',
                'confirme' => 'Responsable maintenance, douze ans en usine : planning préventif, stock de pièces, sous-traitants et équipe de cinq techniciens.',
                'phrases' => [['Réparation de machines', 'Panne récurrente d’un convoyeur supprimée en changeant l’alignement, après trois mois d’arrêts répétés'], ['Maintenance préventive', 'Contrôle mensuel de douze machines, tenu à jour dans un tableau partagé avec la production']],
                'mots' => ['préventif', 'correctif', 'diagnostic', 'automate', 'hydraulique', 'pneumatique', 'astreinte', 'GMAO'],
                'erreurs' => ['Écrire « maintenance » sans dire laquelle : industrielle, bâtiment, froid ou informatique.', 'Oublier les horaires acceptés : nuit, équipes, astreinte.', 'Ne pas citer les règles de consignation.'],
                'entretien' => ['Une machine s’arrête et la production attend : décrivez vos cinq premières minutes.', 'Quand décidez-vous d’appeler le fabricant ?', 'Comment sécurisez-vous une machine avant d’intervenir ?'],
                'faq' => [['Faut-il parler d’automates ?', 'Oui, même au niveau lecture de programme. Donnez la marque et ce que vous savez faire.'], ['Comment montrer la baisse des pannes ?', 'Comparez deux périodes : nombre d’arrêts par mois avant et après. Si vous n’avez pas le chiffre, décrivez la panne supprimée.']],
            ],
            'couturier' => [
                'exp' => [
                    ['Couturier', 'Atelier de couture', '2019 à aujourd’hui', ['Une quinzaine de tenues par semaine', 'Tenues de cérémonie en wax et bazin', 'Carnet de mesures de 150 clients']],
                    ['Apprenti couturier', 'Atelier de quartier', '2016 à 2019', ['Retouches et ourlets', 'Pose de fermetures et boutons']],
                ],
                'formation' => ['Fin d’apprentissage en couture, 2019'], 'plus' => 'Machine industrielle et surjeteuse, broderie, patronage',
                'debutant' => 'Fin d’apprentissage en couture, à l’aise pour les retouches et les tenues simples. Soigneux et rapide, je cherche un atelier pour progresser.',
                'confirme' => 'Maître couturier, quinze ans de métier, atelier de six personnes. Création de modèles, essayages et livraison de commandes de mariage.',
                'phrases' => [['Confection de vêtements', 'Vingt tenues assorties livrées pour un mariage, deux jours avant la date'], ['Retouches', 'Retouche simple rendue sous 24 heures']],
                'mots' => ['patronage', 'coupe', 'assemblage', 'surjeteuse', 'broderie', 'essayage', 'retouche', 'sur mesure'],
                'erreurs' => ['Ne pas citer les machines utilisées : une usine et un atelier ne demandent pas la même chose.', 'Oublier la cadence si vous visez une usine textile.', 'Prendre les tenues en photo sur un lit : préférez un cintre ou une personne d’accord pour poser.'],
                'entretien' => ['Le tissu fourni par le client est trop court : que proposez-vous ?', 'Comment respectez-vous trois dates le même jour ?', 'Montrez une tenue dont vous êtes fier et expliquez sa difficulté.'],
                'faq' => [['CV pour un atelier ou pour une usine : que changer ?', 'Pour l’atelier, mettez en avant le sur-mesure et le contact client. Pour l’usine, la machine, la cadence et la régularité.'], ['Peut-on postuler sans diplôme ?', 'Oui. L’attestation d’apprentissage et un album de créations parlent pour vous.']],
            ],
        ];
    }

    /** @return array<string,array<string,mixed>> */
    private static function service(): array
    {
        return [
            'infirmier' => [
                'exp' => [
                    ['Infirmier diplômé d’État', 'Hôpital, service de médecine, 28 lits', '2021 à aujourd’hui', ['Suivi de douze patients par garde', 'Traitements, perfusions et surveillance', 'Accueil et encadrement de stagiaires']],
                    ['Infirmier', 'Centre de santé', '2018 à 2021', ['Consultations, pansements et vaccinations', 'Séances de prévention dans les écoles']],
                ],
                'formation' => ['Diplôme d’État d’infirmier, 2018', 'Formation aux gestes d’urgence, 2023'], 'plus' => 'Dossier de soins informatisé, français, langues parlées avec les patients',
                'debutant' => 'Infirmier nouvellement diplômé, stages en chirurgie, pédiatrie et urgences. Rigoureux sur l’hygiène et attentif aux transmissions.',
                'confirme' => 'Infirmier depuis douze ans, référent d’un service de chirurgie : organisation des soins, formation des nouveaux et suivi des protocoles.',
                'phrases' => [['Soins aux patients', 'Douze patients suivis par garde, transmissions écrites avant chaque relève'], ['Gestion des urgences', 'Tri et premiers soins dans un service recevant une soixantaine de passages par jour']],
                'mots' => ['soins infirmiers', 'perfusion', 'asepsie', 'transmissions', 'surveillance', 'protocole', 'urgence', 'éducation du patient'],
                'erreurs' => ['Oublier le numéro d’inscription à l’ordre quand l’employeur le demande.', 'Raconter un cas de patient reconnaissable.', 'Ne pas dire si vous acceptez les nuits et les week-ends.'],
                'entretien' => ['Vous constatez une erreur de dosage faite par un collègue : que faites-vous ?', 'Comment annoncez-vous une attente longue à une famille ?', 'Quel service vous conviendrait le moins, et pourquoi ?'],
                'faq' => [['Mon diplôme est-il valable dans un autre pays ?', 'Pas toujours. Renseignez-vous auprès de l’ordre infirmier ou de l’autorité de santé du pays visé avant de postuler, et écrivez où en est la démarche.'], ['Faut-il détailler ses stages ?', 'Oui en début de carrière : service, durée et gestes pratiqués. Après deux ou trois ans, une ligne suffit.']],
            ],
            'aide-soignant' => [
                'exp' => [
                    ['Aide-soignant', 'Clinique, service de gériatrie', '2021 à aujourd’hui', ['Accompagnement de dix patients par poste', 'Toilette, repas et aide à la marche', 'Changements signalés à l’équipe infirmière']],
                    ['Auxiliaire de vie', 'Service d’aide à domicile', '2019 à 2021', ['Aide quotidienne à quatre personnes âgées', 'Courses, repas et compagnie']],
                ],
                'formation' => ['Diplôme d’aide-soignant, 2019'], 'plus' => 'Gestes de premiers secours, manutention des malades, horaires de nuit possibles',
                'debutant' => 'Formation d’aide-soignant terminée cette année, stages en maternité et auprès de personnes âgées. Patient, propre et respectueux de la pudeur.',
                'confirme' => 'Aide-soignant depuis onze ans, habitué aux personnes dépendantes et à la fin de vie. Tuteur des élèves en stage.',
                'phrases' => [['Aide aux personnes âgées', 'Lever, toilette et petit-déjeuner de dix résidents, en respectant le rythme de chacun'], ['Bonne communication', 'Perte d’appétit d’une résidente signalée tôt, ce qui a permis un examen rapide']],
                'mots' => ['soins d’hygiène', 'mobilisation', 'confort', 'constantes', 'gériatrie', 'transmissions', 'prévention des escarres', 'domicile'],
                'erreurs' => ['Écrire des actes réservés à l’infirmier : restez dans votre rôle.', 'Oublier l’expérience auprès d’un proche malade, si elle a été longue et régulière.', 'Ne pas préciser vos horaires et votre moyen de transport.'],
                'entretien' => ['Une personne refuse sa toilette : que faites-vous ?', 'Comment préservez-vous votre dos ?', 'Qu’est-ce que vous signalez toujours à l’infirmière ?'],
                'faq' => [['Peut-on travailler sans diplôme ?', 'À domicile, des postes d’aide existent sans diplôme selon les pays. En hôpital, il est en général exigé.'], ['Comment parler d’un proche accompagné ?', 'Avec pudeur : « accompagnement quotidien d’un parent dépendant, deux ans ». Le reste se dit à l’entretien si vous le voulez.']],
            ],
            'enseignant' => [
                'exp' => [
                    ['Professeur de mathématiques', 'Collège privé', '2021 à aujourd’hui', ['Quatre classes de 45 élèves', 'Soutien hebdomadaire pour les élèves en difficulté', 'Club de calcul mental créé']],
                    ['Répétiteur', 'Cours à domicile', '2019 à 2021', ['Suivi de six élèves de la 6e à la 3e', 'Point mensuel avec les parents']],
                ],
                'formation' => ['Licence de mathématiques, 2019', 'Certificat d’aptitude pédagogique, 2021'], 'plus' => 'Tableur, diaporamas, français soigné, langues nationales',
                'debutant' => 'Licencié en mathématiques, deux ans de cours particuliers et un stage en classe de 4e. J’explique avec des exemples de la vie de tous les jours.',
                'confirme' => 'Enseignant depuis quinze ans, coordonnateur de la matière et membre de jurys d’examen. J’accompagne les nouveaux professeurs.',
                'phrases' => [['Enseignement des mathématiques', 'Quatre classes préparées au brevet, devoirs corrigés et rendus sous une semaine'], ['Projets pédagogiques', 'Concours interclasses organisé avec 120 élèves et trois collègues']],
                'mots' => ['programme', 'séquence', 'évaluation', 'gestion de classe', 'différenciation', 'soutien', 'examen', 'relation avec les parents'],
                'erreurs' => ['Oublier la matière dans le titre du CV.', 'Ne pas indiquer niveaux et effectifs.', 'Laisser passer une faute : les parents et la direction la verront aussi.'],
                'entretien' => ['La classe est agitée dès la première minute : comment commencez-vous ?', 'Comment aidez-vous un élève très en retard ?', 'Présentez une leçon que vous aimez donner.'],
                'faq' => [['Les cours particuliers comptent-ils ?', 'Oui, surtout au début : niveau, matière, nombre d’élèves et régularité.'], ['Public et privé : même dossier ?', 'Non. Le public passe souvent par un concours et une liste de pièces précise ; une école privée regarde le CV, la lettre et parfois un cours d’essai.']],
            ],
            'chauffeur' => [
                'exp' => [
                    ['Chauffeur livreur', 'Distributeur de boissons', '2021 à aujourd’hui', ['Trente points de livraison par jour', 'Bons signés et encaissements remis le soir', 'Contrôle du véhicule avant chaque départ']],
                    ['Chauffeur', 'Société de transport interurbain', '2017 à 2021', ['Trajets de 400 km avec passagers', 'Carnet de bord tenu chaque jour']],
                ],
                'formation' => ['Permis B, 2014', 'Permis poids lourd, 2017'], 'plus' => 'Mécanique de base, application de navigation, casier judiciaire disponible sur demande',
                'debutant' => 'Permis B depuis trois ans, conduite quotidienne en ville sans accident. Connaissance des quartiers, sérieux et disponible tôt le matin.',
                'confirme' => 'Chauffeur poids lourd depuis quatorze ans, longue distance et passages de frontière. Documents de transport en règle et véhicule suivi.',
                'phrases' => [['Livraison de marchandises', 'Trente livraisons par jour, sans marchandise perdue depuis deux ans'], ['Conduite prudente', 'Sept ans de conduite professionnelle sans accident responsable']],
                'mots' => ['permis B', 'permis poids lourd', 'tournée', 'livraison', 'entretien du véhicule', 'carnet de bord', 'transport de personnes', 'ponctualité'],
                'erreurs' => ['Cacher les catégories de permis en bas de page.', 'Oublier la date d’obtention : l’ancienneté du permis est souvent exigée.', 'Ne pas dire si vous acceptez de dormir en déplacement.'],
                'entretien' => ['Le véhicule fait un bruit anormal en route : que faites-vous ?', 'Vous serez en retard d’une heure : qui prévenez-vous ?', 'Que contrôlez-vous avant de partir ?'],
                'faq' => [['Faut-il scanner son permis dans le CV ?', 'Non. Écrivez les catégories et les dates. La copie se donne à l’employeur, jamais dans un document public : elle peut servir à une fraude.'], ['Conducteur de moto-taxi, est-ce une expérience ?', 'Oui. Donnez la ville, la durée et ce que cela prouve : connaissance des rues, contact client, prudence.']],
            ],
            'agent-de-securite' => [
                'exp' => [
                    ['Agent de sécurité', 'Centre commercial', '2022 à aujourd’hui', ['Contrôle des accès et rondes de nuit', 'Trente caméras surveillées', 'Rapport écrit après chaque incident']],
                    ['Gardien', 'Chantier de construction', '2020 à 2022', ['Registre des entrées de véhicules', 'Aucun vol de matériel sur la période']],
                ],
                'formation' => ['Formation d’agent de sécurité, 2020', 'Sécurité incendie et secourisme, 2023'], 'plus' => 'Radio, vidéosurveillance, travail de nuit et week-end',
                'debutant' => 'Formé à la sécurité et aux premiers secours, bonne condition physique, je reste calme et poli. Disponible de nuit comme de jour.',
                'confirme' => 'Chef de poste depuis huit ans : planning de dix agents, consignes, main courante et lien avec la police et les pompiers.',
                'phrases' => [['Surveillance du site', 'Ronde toutes les deux heures, chaque anomalie notée dans la main courante'], ['Gestion des conflits', 'Disputes calmées par la parole, sans intervention physique dans la grande majorité des cas']],
                'mots' => ['contrôle d’accès', 'ronde', 'main courante', 'vidéosurveillance', 'sécurité incendie', 'premiers secours', 'filtrage', 'consignes'],
                'erreurs' => ['Oublier l’agrément ou la carte professionnelle quand le pays l’exige.', 'Se présenter comme « bagarreur » : on cherche quelqu’un qui évite les coups.', 'Dévoiler les consignes de sécurité d’un ancien site.'],
                'entretien' => ['Une alarme incendie sonne à trois heures du matin : que faites-vous ?', 'Quelqu’un veut entrer sans badge en disant connaître le patron : que répondez-vous ?', 'Montrez comment vous rédigez un rapport.'],
                'faq' => [['L’armée ou la police comptent-elles ?', 'Oui. Indiquez les années et les missions qui servent au poste, sans détail sensible.'], ['Faut-il donner sa taille ?', 'Seulement si l’annonce le demande. La formation et le calme comptent davantage.']],
            ],
            'serveur' => [
                'exp' => [
                    ['Serveur', 'Restaurant, 90 couverts', '2022 à aujourd’hui', ['Rang de huit tables', 'Prise de commande sur tablette', 'Clôture de caisse deux soirs par semaine']],
                    ['Commis de salle', 'Hôtel', '2020 à 2022', ['Mise en place et petits-déjeuners', 'Banquets de 150 personnes']],
                ],
                'formation' => ['CAP restauration, 2020'], 'plus' => 'Anglais de service, disponible soirs, week-ends et fêtes',
                'debutant' => 'Motivé et souriant, j’ai servi lors de mariages et d’événements familiaux. Rapide, propre et prêt à apprendre le service en salle.',
                'confirme' => 'Chef de rang depuis six ans : accueil des groupes, conseil sur les plats et les vins, formation des commis.',
                'phrases' => [['Service en salle', 'Huit tables servies en même temps, plats annoncés et allergies signalées à la cuisine'], ['Bon contact', 'Clients habitués accueillis par leur nom et leur table préférée']],
                'mots' => ['mise en place', 'chef de rang', 'prise de commande', 'encaissement', 'banquet', 'hygiène', 'allergènes', 'débarrassage'],
                'erreurs' => ['Ne pas donner le nombre de couverts.', 'Oublier ses disponibilités du soir et du dimanche.', 'Mettre une adresse e-mail fantaisiste.'],
                'entretien' => ['Un plat revient froid : que dites-vous au client ?', 'Deux tables appellent en même temps : qui servez-vous ?', 'Que proposez-vous à un client allergique à l’arachide ?'],
                'faq' => [['Les extras comptent-ils ?', 'Oui. Regroupez-les : « Extras en salle, mariages et banquets, 2021 à 2023 ».'], ['Faut-il parler anglais ?', 'Dans un hôtel ou un lieu touristique, oui. Apprenez les phrases du service et dites votre vrai niveau.']],
            ],
            'cuisinier' => [
                'exp' => [
                    ['Cuisinier', 'Restaurant, 100 couverts par jour', '2021 à aujourd’hui', ['Plats chauds et sauces du midi et du soir', 'Commandes et rotation des produits frais', 'Fiches de recettes écrites pour l’équipe']],
                    ['Commis de cuisine', 'Hôtel', '2018 à 2021', ['Épluchage, découpe et mise en place', 'Nettoyage et relevé des températures']],
                ],
                'formation' => ['CAP cuisine, 2018'], 'plus' => 'Hygiène alimentaire, pâtisserie simple, service traiteur',
                'debutant' => 'Titulaire d’un CAP, stages dans deux restaurants. Rapide à la découpe, propre et ponctuel, je connais les bases des sauces et des cuissons.',
                'confirme' => 'Chef de cuisine depuis sept ans : cartes, coûts, achats au marché et brigade de six personnes.',
                'phrases' => [['Préparation des repas', 'Cent couverts par jour, plats envoyés en moins de quinze minutes au service de midi'], ['Gestion des stocks', 'Pertes réduites en cuisinant les produits par ordre d’arrivée']],
                'mots' => ['mise en place', 'cuisson', 'HACCP', 'chaîne du froid', 'fiche technique', 'brigade', 'traiteur', 'coût matière'],
                'erreurs' => ['Écrire « tous types de cuisine » : citez cinq plats que vous réussissez vraiment.', 'Oublier l’hygiène, première exigence de l’employeur.', 'Ne pas dire si vous étiez seul en cuisine ou en brigade.'],
                'entretien' => ['Il manque un produit en plein service : que faites-vous ?', 'Quel plat prépareriez-vous pour un essai ?', 'Comment conservez-vous une sauce ?'],
                'faq' => [['Faut-il proposer un essai ?', 'Oui, c’est courant : un service ou un plat. Demandez à l’avance la durée et les conditions.'], ['Comment présenter une activité de traiteur à domicile ?', 'Comme un emploi : période, nombre de repas, types d’événements et trois plats demandés.']],
            ],
            'receptionniste' => [
                'exp' => [
                    ['Réceptionniste', 'Hôtel de 60 chambres', '2021 à aujourd’hui', ['Trente arrivées et départs par jour', 'Réservations par téléphone et sur internet', 'Caisse et facturation']],
                    ['Hôte d’accueil', 'Résidence meublée', '2019 à 2021', ['Remise des clés et état des lieux', 'Renseignements touristiques']],
                ],
                'formation' => ['BTS tourisme, 2019'], 'plus' => 'Français, anglais (B2), logiciel hôtelier, horaires de nuit possibles',
                'debutant' => 'Diplômé en tourisme, stage de quatre mois à la réception d’un hôtel. Voix claire, tenue soignée et anglais utilisé tous les jours pendant le stage.',
                'confirme' => 'Chef de réception depuis six ans : plannings, tarifs, réclamations difficiles et équipe de cinq personnes.',
                'phrases' => [['Accueil des clients', 'Enregistrement en moins de cinq minutes, chambre vérifiée avant l’arrivée'], ['Gestion des plaintes', 'Solution proposée tout de suite : changement de chambre ou geste convenu avec la direction']],
                'mots' => ['check-in', 'réservation', 'facturation', 'logiciel hôtelier', 'accueil', 'réclamation', 'planning', 'langues'],
                'erreurs' => ['Surestimer son anglais.', 'Oublier la capacité de l’hôtel et le nombre d’arrivées.', 'Ne pas dire si vous acceptez la nuit.'],
                'entretien' => ['L’hôtel est complet et un client arrive avec une réservation : que faites-vous ?', 'Répondez-moi en anglais comme si je vous appelais pour une chambre.', 'Comment gardez-vous le sourire après une journée difficile ?'],
                'faq' => [['Réception d’hôtel ou d’entreprise : même CV ?', 'Non. À l’hôtel, mettez langues, réservations et caisse. En entreprise, l’accueil des visiteurs, le standard et le courrier.'], ['Quel niveau de langue écrire ?', 'Utilisez l’échelle de A1 à C2. B1 : vous vous débrouillez ; B2 : vous tenez une vraie conversation.']],
            ],
        ];
    }

    /** @return array<string,array<string,mixed>> */
    private static function debut(): array
    {
        return [
            'stage' => [
                'exp' => [
                    ['Étude de marché', 'Projet d’école, équipe de quatre', '2026', ['Soixante commerçants interrogés', 'Rapport de vingt pages présenté devant un jury']],
                    ['Trésorier', 'Association étudiante', '2025 à 2026', ['Suivi des cotisations de 80 membres', 'Budget d’une journée de 200 personnes']],
                ],
                'formation' => ['Deuxième année de gestion, université, en cours', 'Baccalauréat, 2024'], 'plus' => 'Excel, présentation orale, français, anglais (B1)',
                'debutant' => 'Étudiant en première année, premier stage d’un mois recherché pour découvrir l’entreprise. Sérieux, curieux et volontaire pour les tâches simples.',
                'confirme' => 'Étudiant en master, déjà deux stages. Je cherche un stage de fin d’études de six mois avec une mission précise et un rapport à soutenir.',
                'phrases' => [['Recherche stage dans votre entreprise', 'Stage de trois mois recherché en comptabilité, de juin à août, dans le cadre de ma deuxième année'], ['Projet de groupe', 'Enquête auprès de 60 commerçants : j’ai écrit le questionnaire et analysé les réponses sous Excel']],
                'mots' => ['stage conventionné', 'dates', 'durée', 'projet tutoré', 'Excel', 'rapport', 'association', 'langues'],
                'erreurs' => ['Oublier les dates : l’entreprise écarte ce qu’elle ne peut pas planifier.', 'Envoyer le même message à cinquante entreprises.', 'Remplir deux pages : une seule suffit largement.'],
                'entretien' => ['Pourquoi notre entreprise et pas une autre ?', 'Que devez-vous apprendre pendant ce stage ?', 'Parlez-moi d’un projet où quelque chose s’est mal passé.'],
                'faq' => [['Quand chercher son stage ?', 'Deux à quatre mois avant le début. Relancez poliment une fois, dix jours après l’envoi.'], ['Faut-il parler de la rémunération ?', 'Attendez la fin de l’entretien. Les règles changent selon le pays et la durée : renseignez-vous auprès de votre école.']],
            ],
            'sans-experience' => [
                'exp' => [
                    ['Aide au commerce familial', 'Boutique de quartier', '2023 à aujourd’hui', ['Accueil des clients et rangement', 'Caisse tenue le samedi']],
                    ['Bénévole', 'Association locale', '2024 à 2025', ['Accueil de 100 personnes lors de distributions', 'Affiches et messages aux membres']],
                ],
                'formation' => ['Baccalauréat, 2025'], 'plus' => 'Téléphone et ordinateur, langues parlées, disponible immédiatement',
                'debutant' => 'Bachelier, disponible immédiatement, habitué à aider dans un commerce. J’arrive à l’heure, j’écoute les consignes et je pose des questions.',
                'confirme' => 'Jeune diplômé, plusieurs missions courtes et un engagement associatif de deux ans. Je cherche un premier contrat stable pour apprendre un métier.',
                'phrases' => [['Aucune expérience', 'Deux ans d’aide au commerce familial : accueil, rangement et caisse du samedi'], ['Motivé et dynamique', 'Capitaine de l’équipe de football du quartier : convocations, horaires et matériel']],
                'mots' => ['disponible immédiatement', 'premier emploi', 'accueil', 'travail en équipe', 'ponctualité', 'formation', 'bénévolat', 'polyvalence'],
                'erreurs' => ['Écrire « sans expérience » en titre : mettez le poste visé.', 'Inventer un emploi : un appel suffit pour le découvrir.', 'Laisser une rubrique vide au lieu de la supprimer.'],
                'entretien' => ['Pourquoi devrions-nous prendre quelqu’un qui débute ?', 'Racontez une fois où l’on a compté sur vous.', 'Où vous voyez-vous dans un an ?'],
                'faq' => [['Que mettre dans la rubrique expérience ?', 'Tout ce que vous avez vraiment fait pour d’autres : commerce familial, garde d’enfants, bénévolat, projet scolaire, sport. Renommez la rubrique « Expériences et engagements ».'], ['Quel titre donner à son CV ?', 'Le poste demandé : « Vendeur débutant, disponible immédiatement ». Le recruteur sait tout de suite où vous classer.']],
            ],
        ];
    }
}
