<?php

declare(strict_types=1);

namespace App\Services\Seo;

/**
 * Pages de guide complémentaires (D-116), choisies d'après les recherches réellement tapées dans Google au Bénin, en Côte d'Ivoire,
 * au Sénégal et en France. Même format que Guides. « reponse » = la réponse directe, en haut de page, que reprennent aussi les assistants IA.
 * Règle : tout ce qui est dit du site existe ; ce qui se paie est dit.
 */
final class GuidesPlus
{
    private const CV = ['Créer mon CV', '/utilisateur/cv'];
    private const LETTRE = ['Écrire ma lettre', '/utilisateur/lettres'];
    private const PF = ['Créer mon portfolio', '/utilisateur/portfolios?nouveau=1'];

    /** @return array<string,array<string,mixed>> */
    public static function tous(): array
    {
        $langues = count((array) config('cv_studio.languages', []));

        return [
            'cv-gratuit' => [
                'groupe' => 'cv', 'menu' => 'CV gratuit en ligne', 'titre' => 'Faire un CV gratuit en ligne, sans inscription', 'seo' => 'CV gratuit en ligne, sans inscription',
                'desc' => 'Créez un CV gratuit en ligne sans inscription ni carte bancaire : modèles professionnels, aide à la rédaction. Ce qui est gratuit et ce qui se paie.',
                'intro' => 'Ouvrez l’éditeur, remplissez vos rubriques et voyez votre CV se construire. Aucun compte ni carte bancaire pour commencer.',
                'reponse' => 'Oui, vous pouvez créer un CV gratuitement en ligne : l’éditeur s’ouvre sans inscription et vous essayez les modèles librement. Un CV non payé porte la mention « brouillon ». Le prix pour l’enlever est affiché sur la page Tarifs avant tout paiement.',
                'action' => self::CV,
                'blocs' => [
                    ['Ce qui est gratuit, ce qui ne l’est pas', 'tableau', [['', 'Gratuit', 'Payant'], ['Ouvrir l’éditeur et remplir son CV', 'Oui', ''], ['Essayer les modèles et les couleurs', 'Oui', ''], ['Importer un ancien CV', 'Oui, dans les limites du plan', 'Plus de documents selon le plan'], ['Document sans la mention « brouillon »', '', 'À l’unité ou avec un plan']]],
                    ['Faire son CV en dix minutes', 'etapes', ['Notez le poste visé : il devient le titre du CV.', 'Ajoutez vos deux dernières expériences, la plus récente en premier.', 'Écrivez trois tâches par poste, avec un chiffre quand vous en avez un.', 'Ajoutez diplômes, langues et compétences demandées dans l’annonce.', 'Relisez à voix haute, puis faites relire par une autre personne.']],
                    ['Attention aux sites « gratuits »', 'texte', 'Certains sites demandent une carte bancaire au moment du téléchargement, puis la débitent chaque mois. Avant de passer une heure sur un CV, cherchez la page des tarifs et vérifiez si l’abonnement se renouvelle tout seul.'],
                ],
                'faq' => [
                    ['Faut-il créer un compte pour faire un CV ?', 'Non pour commencer. Un compte sert à garder votre CV et à le retrouver sur un autre appareil.'],
                    ['Faut-il une carte bancaire ?', 'Non. Vous pouvez remplir et essayer votre CV sans aucun moyen de paiement.'],
                    ['Puis-je faire mon CV sur un téléphone ?', 'Oui. L’éditeur fonctionne sur téléphone, tablette et ordinateur.'],
                ],
            ],
            'cv-avec-ia' => [
                'groupe' => 'cv', 'menu' => 'CV avec l’IA', 'titre' => 'Créer un CV avec l’intelligence artificielle', 'seo' => 'Créer un CV avec l’IA à partir d’un ancien CV',
                'desc' => 'Créez votre CV avec l’IA : elle lit votre ancien CV, propose des phrases plus claires, compare à une annonce et traduit. Vous gardez le dernier mot.',
                'intro' => 'L’assistant lit votre ancien document, range vos informations au bon endroit et propose des phrases plus nettes. Vous acceptez, vous corrigez ou vous refusez.',
                'reponse' => 'Pour créer un CV avec l’IA, donnez-lui votre ancien CV et l’annonce visée, puis demandez-lui de reformuler, pas d’inventer. L’IA fait gagner du temps sur la mise en forme et le choix des mots ; vérifiez toujours les dates, les chiffres et les compétences.',
                'action' => self::CV,
                'blocs' => [
                    ['Ce que l’assistant fait pour vous', 'liste', ['Lire un ancien CV en PDF, en Word ou en photo et remplir les rubriques.', 'Proposer une accroche et des phrases plus courtes pour vos missions.', 'Comparer votre CV à une annonce et montrer les mots qui manquent.', "Traduire le CV en $langues langues."]],
                    ['Ce qu’il ne faut pas lui laisser faire', 'liste', ['Ajouter une expérience, un diplôme ou un chiffre que vous ne pouvez pas prouver.', 'Écrire des phrases toutes faites : « dynamique, motivé, rigoureux » ne dit rien de vous.', 'Envoyer le résultat sans relecture.']],
                    ['Bien demander à une IA', 'texte', 'Donnez le poste, l’entreprise, votre tâche exacte et le résultat obtenu. « J’ai tenu la caisse d’un magasin de quartier, 80 clients par jour, sans écart à la clôture » produit une bien meilleure phrase que « j’étais caissier ».'],
                ],
                'faq' => [
                    ['Un recruteur peut-il voir qu’un CV est écrit par une IA ?', 'Il remarque surtout les phrases vagues qui se ressemblent toutes. Des faits précis et vos propres mots règlent le problème.'],
                    ['L’IA peut-elle remplir mon CV à partir d’une photo ?', 'Oui, si la photo est nette et le texte lisible. Vérifiez ensuite les dates et les noms propres.'],
                    ['Mes informations sont-elles publiques ?', 'Non. Votre CV reste privé tant que vous ne partagez pas son lien.'],
                ],
            ],
            'modele-cv-word' => [
                'groupe' => 'cv', 'menu' => 'Modèles de CV Word gratuits', 'titre' => 'Modèle de CV Word gratuit à télécharger', 'seo' => 'Modèle de CV Word gratuit à télécharger',
                'desc' => 'Modèles de CV Word gratuits à télécharger sans compte : vierges ou déjà remplis pour 28 profils, faciles à modifier et lisibles par les logiciels de tri.',
                'intro' => 'Trois présentations, vierges ou déjà remplies pour votre métier. Le fichier s’ouvre dans Word, Google Docs et LibreOffice.',
                'reponse' => 'Choisissez un modèle, téléchargez le fichier Word, remplacez le texte entre crochets, puis enregistrez une copie en PDF pour l’envoi. C’est gratuit, sans compte ni adresse e-mail.',
                'action' => self::CV, 'word' => true,
                'blocs' => [
                    ['Remplir le modèle dans Word', 'etapes', ['Téléchargez le modèle et enregistrez-le sous « CV-Prénom-Nom ».', 'Cliquez sur chaque texte entre crochets et remplacez-le.', 'Supprimez les rubriques vides : une rubrique sans contenu fait mauvais effet.', 'Reprenez le titre exact du poste et trois mots de l’annonce.', 'Relisez sur téléphone, puis enregistrez en PDF.']],
                    ['Enregistrer en PDF', 'liste', ['Dans Word : Fichier, Enregistrer sous, puis PDF.', 'Dans Google Docs : Fichier, Télécharger, Document PDF.', 'Dans LibreOffice : Fichier, Exporter vers, Exporter au format PDF.', 'Sur téléphone : ouvrez le fichier dans Google Docs ou Word, puis le menu Partager ou Imprimer en PDF.']],
                    ['Word et PDF comparés', 'tableau', [['', 'Word', 'PDF'], ['Mise en page identique partout', 'Non', 'Oui'], ['Facile à modifier par vous', 'Oui', 'Depuis l’éditeur qui l’a créé'], ['Modifiable par erreur chez le recruteur', 'Oui', 'Non'], ['Lisible sur téléphone', 'Selon l’application', 'Oui'], ['À choisir pour', 'Une annonce qui le demande', 'Tous les autres envois']]],
                    ['Pourquoi ces modèles sont simples', 'texte', 'Ils n’ont ni tableau, ni zone de texte, ni image : ces éléments se décalent d’un ordinateur à l’autre et sont mal lus par certains logiciels de tri. Les titres sont de vrais titres Word, ce qui aide aussi les personnes qui utilisent un lecteur d’écran.'],
                ],
                'faq' => [
                    ['Ces modèles Word sont-ils vraiment gratuits ?', 'Oui. Le téléchargement est direct, sans compte, sans carte bancaire et sans filigrane. Vous pouvez les modifier et les utiliser pour toutes vos candidatures.'],
                    ['Quelle différence avec l’éditeur de CV en ligne ?', 'Dans Word, vous gérez vous-même la mise en page. L’éditeur en ligne la garde propre pendant que vous écrivez, propose plus de modèles, traduit le CV et le compare à une annonce ; un CV non payé y porte la mention « brouillon ».'],
                    ['Puis-je télécharger en Word le CV créé en ligne ?', 'Non, l’éditeur produit un PDF. Les fichiers Word de cette page sont des modèles séparés, à remplir sur votre appareil.'],
                    ['Faut-il envoyer son CV en Word ou en PDF ?', 'En PDF, sauf si l’annonce demande un fichier Word. Le PDF garde la même mise en page partout.'],
                    ['Puis-je ouvrir ces fichiers sans Word ?', 'Oui, avec Google Docs ou LibreOffice, qui sont gratuits, sur ordinateur comme sur téléphone pour Google Docs.'],
                ],
            ],
            'cv-canadien' => [
                'groupe' => 'cv', 'menu' => 'CV canadien', 'titre' => 'Faire un CV canadien : règles et exemple', 'seo' => 'CV canadien : règles, exemple et modèle',
                'desc' => 'CV canadien : pas de photo, pas d’âge, des résultats chiffrés, une ou deux pages. Les règles, l’ordre des rubriques et un exemple à reprendre en ligne.',
                'intro' => 'Au Canada, le CV parle de vos résultats, jamais de votre vie privée. Voici ce qu’il faut enlever, ce qu’il faut ajouter et dans quel ordre.',
                'reponse' => 'Un CV canadien ne contient ni photo, ni âge, ni situation de famille, ni nationalité. Il tient sur une ou deux pages, commence par un résumé de vos compétences et décrit chaque emploi par des verbes d’action et des résultats chiffrés.',
                'action' => self::CV,
                'blocs' => [
                    ['CV habituel et CV canadien', 'tableau', [['', 'Afrique de l’Ouest, France', 'Canada'], ['Photo', 'Courante', 'À enlever'], ['Âge, situation de famille', 'Parfois', 'À enlever'], ['Début du CV', 'Titre du poste', 'Résumé des compétences'], ['Expériences', 'Liste de tâches', 'Verbes d’action et résultats'], ['Références', 'Rares', 'À donner si on les demande']]],
                    ['L’ordre des rubriques', 'etapes', ['Nom, ville, téléphone, courriel, lien vers votre portfolio.', 'Résumé : trois lignes sur votre métier et vos points forts.', 'Compétences demandées dans l’annonce.', 'Expériences, de la plus récente à la plus ancienne.', 'Formation, avec l’équivalence canadienne si vous l’avez.', 'Langues : précisez votre niveau de français et d’anglais.']],
                    ['Exemple de ligne d’expérience', 'texte', 'Au lieu de « Chargé de la vente », écrivez : « Conseillé 40 clients par jour et augmenté les ventes du rayon de 15 % en six mois ». Le verbe d’abord, le résultat ensuite. Gardez seulement des chiffres que vous pouvez expliquer.'],
                ],
                'faq' => [
                    ['Combien de pages pour un CV canadien ?', 'Une ou deux pages. Deux pages sont normales à partir de quelques années d’expérience.'],
                    ['Faut-il un CV en anglais ?', "En français pour le Québec et les postes francophones, en anglais ailleurs. Vous pouvez garder les deux versions : le site traduit votre CV en $langues langues."],
                    ['Un employeur peut-il me demander de l’argent pour un visa ?', 'Non. Un employeur ou un agent qui réclame de l’argent pour une offre d’emploi au Canada est un signe d’arnaque.'],
                ],
            ],
            'cv-etudiant' => [
                'groupe' => 'cv', 'menu' => 'CV étudiant', 'titre' => 'CV étudiant : stage, premier emploi, Campus France', 'seo' => 'CV étudiant : exemple pour stage et Campus France',
                'desc' => 'CV étudiant sans expérience : quoi écrire, dans quel ordre, et comment l’adapter à un stage, un premier emploi ou un dossier Campus France.',
                'intro' => 'Vous avez plus à raconter que vous ne le pensez : projets de cours, associations, petits emplois, aide à la boutique familiale.',
                'reponse' => 'Un CV étudiant met la formation en premier, puis les projets, les stages et les engagements. Il tient sur une page. Pour Campus France, ajoutez vos notes marquantes, vos langues avec leur niveau et un projet d’études en lien avec la formation demandée.',
                'action' => self::CV,
                'blocs' => [
                    ['Quoi mettre quand on n’a pas travaillé', 'liste', ['Un projet de cours : le sujet, votre rôle, le résultat.', 'Une association, un club, un événement que vous avez aidé à organiser.', 'Un petit emploi ou une aide régulière : cours particuliers, vente, garde d’enfants.', 'Un logiciel ou une langue que vous utilisez vraiment.']],
                    ['Pour un dossier Campus France', 'liste', ['Gardez les mêmes dates et intitulés que sur vos diplômes.', 'Indiquez votre niveau de français et d’anglais, avec le test passé si vous en avez un.', 'Montrez la suite logique entre vos études, la formation demandée et votre métier.', 'Expliquez en une ligne une année sans études : travail, santé, concours.']],
                ],
                'faq' => [
                    ['Un CV étudiant doit-il avoir une photo ?', 'Ce n’est pas obligatoire. Si vous en mettez une, choisissez un fond simple et une tenue correcte.'],
                    ['Faut-il mettre ses notes ?', 'Seulement si elles vous servent : mention, classement, bonne moyenne dans la matière visée.'],
                ],
            ],
            'cv-ats' => [
                'groupe' => 'cv', 'menu' => 'CV compatible ATS', 'titre' => 'CV compatible ATS : passer le tri des logiciels', 'seo' => 'CV compatible ATS : les règles et la vérification',
                'desc' => 'ATS : le logiciel qui trie les CV avant le recruteur. Les règles simples pour être bien lu et l’outil qui compare votre CV à une annonce.',
                'intro' => 'Beaucoup d’entreprises reçoivent les candidatures dans un logiciel. S’il lit mal votre CV, le recruteur risque de ne jamais l’ouvrir.',
                'reponse' => 'Un CV compatible ATS est un fichier avec du vrai texte, des titres de rubriques simples (Expérience, Formation, Compétences) et les mots exacts de l’annonce. Évitez les CV en image, les informations écrites dans des dessins et les intitulés inventés.',
                'action' => self::CV,
                'blocs' => [
                    ['Les règles à suivre', 'liste', ['Un PDF avec du texte que l’on peut sélectionner, jamais une photo du CV.', 'Des rubriques aux noms habituels.', 'Le titre du poste écrit comme dans l’annonce.', 'Les sigles expliqués une fois : « GRH (gestion des ressources humaines) ».', 'Pas de jauges à étoiles seules : écrivez aussi le niveau en mots.']],
                    ['Faire le test vous-même', 'texte', 'Ouvrez votre PDF, sélectionnez tout le texte et collez-le dans un message vide. Si les phrases sortent dans le désordre ou si des mots manquent, un logiciel aura le même problème.'],
                ],
                'faq' => [
                    ['Que veut dire ATS ?', 'Applicant Tracking System : un logiciel de suivi des candidatures. Il range les CV et aide le recruteur à les chercher par mots.'],
                    ['Faut-il répéter les mots-clés plusieurs fois ?', 'Non. Une fois au bon endroit suffit. Un recruteur lit aussi votre CV, et une liste de mots répétés se voit.'],
                    ['Les modèles de JobEspace sont-ils lisibles par ces logiciels ?', 'Le PDF contient du vrai texte dans l’ordre de lecture. Aucun site ne peut garantir le résultat de chaque logiciel.'],
                ],
            ],
            'traduire-un-cv' => [
                'groupe' => 'cv', 'menu' => 'Traduire son CV', 'titre' => 'Traduire son CV en anglais ou dans une autre langue', 'seo' => 'Traduire son CV en anglais et autres langues',
                'desc' => "Traduisez votre CV en anglais, espagnol, allemand, portugais, arabe… $langues langues. Les pièges à éviter pour les diplômes, les titres et les niveaux.",
                'intro' => 'Votre CV en français devient un CV en anglais en gardant sa mise en page. Vous relisez, vous corrigez, vous gardez les deux versions.',
                'reponse' => 'Pour traduire un CV, ne traduisez pas mot à mot : adaptez le titre du poste au pays, gardez le nom d’origine du diplôme avec une explication, et changez les formats de date et de téléphone. Faites relire par quelqu’un qui parle la langue.',
                'action' => self::CV,
                'blocs' => [
                    ['Les mots qui trompent en anglais', 'tableau', [['Français', 'Anglais correct', 'À éviter'], ['Licence', 'Bachelor’s degree', 'License'], ['Stage', 'Internship', 'Stage'], ['Formation', 'Education', 'Formation'], ['Baccalauréat', 'High school diploma (Baccalauréat)', 'Bachelor'], ['Expérience professionnelle', 'Work experience', 'Professional experiences']]],
                    ['Adapter, pas seulement traduire', 'liste', ['Royaume-Uni, États-Unis, Canada : enlevez la photo et l’âge.', 'Allemagne : gardez des dates complètes et un ordre strict.', 'Écrivez le téléphone avec l’indicatif du pays, par exemple +229.', 'Donnez votre niveau de langue selon l’échelle A1 à C2.']],
                ],
                'faq' => [
                    ['En combien de langues puis-je traduire mon CV ?', "En $langues langues, depuis l’éditeur."],
                    ['Puis-je garder mon CV français ?', 'Oui. La traduction n’efface pas la version d’origine.'],
                ],
            ],
            'lettre-de-motivation-simple' => [
                'groupe' => 'lettre', 'menu' => 'Lettre simple et courte', 'titre' => 'Lettre de motivation simple et courte', 'seo' => 'Lettre de motivation simple et courte : exemple',
                'desc' => 'Lettre de motivation simple et courte : un exemple de dix lignes à adapter à tout type d’emploi, avec ou sans expérience, et les phrases à changer.',
                'intro' => 'Dix lignes suffisent si chacune sert à quelque chose. Voici un exemple court, et les trois endroits à modifier à chaque envoi.',
                'reponse' => 'Une lettre de motivation simple tient en trois paragraphes : le poste visé et pourquoi cette entreprise, un fait qui prouve que vous savez faire le travail, votre disponibilité pour un entretien. Entre 100 et 150 mots suffisent.',
                'action' => self::LETTRE,
                'blocs' => [
                    ['Exemple à adapter', 'lettre', "Madame, Monsieur,\n\nVotre entreprise recherche un vendeur pour sa boutique du centre-ville. J’habite le quartier, je connais votre clientèle et ce poste m’intéresse.\n\nPendant deux ans, j’ai tenu un stand de téléphonie : accueil, vente, encaissement et inventaire chaque semaine. Je sais écouter un client et lui proposer ce qui correspond à son budget.\n\nJe suis disponible tout de suite et je serais heureux de vous rencontrer. Je vous prie d’agréer, Madame, Monsieur, mes salutations distinguées."],
                    ['Les trois phrases à changer à chaque fois', 'etapes', ['Le nom de l’entreprise et ce qui vous attire chez elle.', 'Le fait qui prouve que vous savez faire ce travail-là.', 'Votre disponibilité réelle.']],
                    ['Et une lettre « passe-partout » ?', 'texte', 'Elle se repère en trois secondes. Gardez une base commune si vous voulez aller vite, mais changez au moins le premier paragraphe : c’est le seul que tous les recruteurs lisent.'],
                ],
                'faq' => [
                    ['Peut-on écrire une lettre de motivation en cinq lignes ?', 'Oui dans un message ou un formulaire. Gardez le poste, un fait et votre disponibilité.'],
                    ['Que dire sans expérience ?', 'Parlez d’une situation réelle où vous avez montré la qualité demandée : école, association, famille, petit commerce.'],
                ],
            ],
            'lettre-de-motivation-stage' => [
                'groupe' => 'lettre', 'menu' => 'Lettre pour un stage', 'titre' => 'Lettre de motivation pour un stage', 'seo' => 'Lettre de motivation pour un stage : exemple',
                'desc' => 'Lettre de motivation pour un stage professionnel ou académique : exemple complet, structure et erreurs à éviter. À adapter en ligne et télécharger en PDF.',
                'intro' => 'Pour un stage, on ne vous demande pas d’avoir déjà tout fait. On veut savoir ce que vous apprenez, ce que vous pouvez aider à faire et quand.',
                'reponse' => 'Une lettre pour un stage indique dès le début votre école, votre niveau, les dates et la durée du stage. Elle explique ensuite ce que vous voulez apprendre et une tâche où vous pouvez déjà aider l’équipe.',
                'action' => self::LETTRE,
                'blocs' => [
                    ['Exemple de lettre pour un stage', 'lettre', "Madame, Monsieur,\n\nÉtudiante en deuxième année de comptabilité, je cherche un stage de trois mois à partir de mars. Votre cabinet accompagne des petites entreprises de la région : c’est le domaine dans lequel je veux travailler.\n\nEn cours, j’ai tenu la comptabilité complète d’une entreprise fictive, de la saisie des factures au bilan. Je peux aider dès les premiers jours à la saisie et au classement des pièces.\n\nCe stage me permettrait de voir comment se prépare une vraie clôture. Je joins ma convention et je reste à votre disposition pour un entretien.\n\nJe vous prie d’agréer, Madame, Monsieur, mes salutations distinguées."],
                    ['À ne pas oublier', 'liste', ['Les dates exactes et la durée.', 'Si la convention de stage est obligatoire.', 'Le service où vous aimeriez travailler.', 'Un numéro où l’on peut vous joindre.']],
                ],
                'faq' => [
                    ['Quelle différence entre stage académique et stage professionnel ?', 'Le stage académique est demandé par l’école pour valider l’année, avec une convention. Le stage professionnel se fait après le diplôme pour gagner de l’expérience.'],
                    ['Quand envoyer sa demande ?', 'Deux à trois mois avant la date de début. Relancez une fois, poliment, après dix jours.'],
                ],
            ],
            'lettre-de-motivation-campus-france' => [
                'groupe' => 'lettre', 'menu' => 'Lettre Campus France', 'titre' => 'Lettre de motivation Campus France', 'seo' => 'Lettre de motivation Campus France : exemple',
                'desc' => 'Lettre de motivation et projet d’études Campus France : la structure attendue, un exemple à adapter et les erreurs qui font douter le jury.',
                'intro' => 'Une bonne motivation montre un chemin : ce que vous avez étudié, pourquoi cette formation précise, et le métier que vous ferez ensuite.',
                'reponse' => 'Pour Campus France, expliquez le lien entre vos études passées, la formation demandée et votre projet professionnel. Citez deux éléments précis du programme et changez le texte pour chaque établissement. Un texte identique partout se remarque.',
                'action' => self::LETTRE,
                'blocs' => [
                    ['La structure à suivre', 'etapes', ['Votre parcours : diplôme, matières fortes, stage ou projet.', 'La formation : deux éléments précis du programme et ce qu’ils vous apportent.', 'Le projet professionnel : le métier visé, le secteur, le pays.', 'La préparation : niveau de langue, budget prévu, logement envisagé.']],
                    ['Exemple à adapter', 'lettre', "Madame, Monsieur,\n\nTitulaire d’une licence en économie, je souhaite rejoindre votre master en gestion de projet. Mon mémoire portait sur le financement des petites exploitations agricoles : j’y ai découvert combien le suivi d’un projet décide de sa réussite.\n\nVotre cours sur l’évaluation des projets et le stage de six mois en deuxième année correspondent à ce que je veux apprendre.\n\nJe veux ensuite travailler comme chargé de projet dans une organisation agricole de mon pays, où ces compétences manquent.\n\nJe vous remercie de l’attention portée à ma candidature et vous prie d’agréer, Madame, Monsieur, mes salutations distinguées."],
                    ['Les erreurs qui coûtent cher', 'liste', ['Écrire que l’on choisit la France « parce que c’est un beau pays ».', 'Demander une formation sans lien avec ses études, sans l’expliquer.', 'Laisser le nom d’une autre université dans le texte.', 'Annoncer un projet que vous ne saurez pas défendre à l’entretien.']],
                ],
                'faq' => [
                    ['JobEspace est-il lié à Campus France ?', 'Non. Ce guide est indépendant. Les démarches officielles, les dates et les longueurs de texte autorisées se vérifient sur le site de Campus France de votre pays.'],
                    ['Peut-on envoyer la même lettre à plusieurs universités ?', 'Gardez votre parcours et votre projet, mais réécrivez la partie sur la formation pour chacune.'],
                ],
            ],
            'lettre-de-motivation-bourse' => [
                'groupe' => 'lettre', 'menu' => 'Lettre pour une bourse', 'titre' => 'Lettre de motivation pour une bourse d’études', 'seo' => 'Lettre de motivation pour une bourse d’études',
                'desc' => 'Lettre de motivation pour une demande de bourse d’études : ce que lit le jury, la structure, un exemple à adapter et les pièces à vérifier.',
                'intro' => 'Un jury de bourse choisit une personne et un projet. Montrez ce que vous avez déjà fait et ce que la bourse rendra possible.',
                'reponse' => 'Une lettre pour une bourse présente vos résultats, votre projet d’études, l’utilité de ce projet pour les autres et la raison pour laquelle la bourse est nécessaire. Reprenez un par un les critères publiés par l’organisme.',
                'action' => self::LETTRE,
                'blocs' => [
                    ['Ce que le jury cherche', 'liste', ['Des résultats vérifiables : notes, classement, concours, publications.', 'Un projet précis : établissement, formation, durée.', 'Un effet au-delà de vous : votre métier, votre région, votre domaine.', 'De l’engagement : association, tutorat, initiative.']],
                    ['Exemple à adapter', 'lettre', "Madame, Monsieur,\n\nPremière de ma promotion en génie civil, je présente ma candidature à votre bourse pour un master en gestion de l’eau.\n\nPendant mon stage, j’ai participé au contrôle d’un forage qui alimente trois villages. J’ai vu qu’une panne simple pouvait priver d’eau des familles pendant des semaines, faute de technicien formé.\n\nVotre bourse me permettrait de suivre cette formation que ma famille ne peut pas financer. À mon retour, je veux former des équipes locales d’entretien.\n\nJe vous remercie de l’attention portée à mon dossier et vous prie d’agréer, Madame, Monsieur, mes salutations distinguées."],
                ],
                'faq' => [
                    ['Faut-il payer pour demander une bourse ?', 'Méfiez-vous. Un organisme sérieux publie ses règles sur son propre site et ne réclame pas d’argent par WhatsApp ou Mobile Money.'],
                    ['Où trouver des bourses ?', 'Sur les sites des ambassades, des universités et des ministères. La recherche d’offres du site réunit aussi des annonces de bourses.'],
                ],
            ],
            'demande-d-emploi' => [
                'groupe' => 'lettre', 'menu' => 'Demande d’emploi', 'titre' => 'Demande d’emploi : modèle simple à adapter', 'seo' => 'Demande d’emploi : modèle simple et exemple',
                'desc' => 'Modèle de demande d’emploi simple : présentation, objet, formules de politesse et exemple complet adressé à un directeur, à envoyer en PDF ou à recopier.',
                'intro' => 'La demande d’emploi est une lettre officielle : vos coordonnées, le destinataire, un objet clair, puis trois paragraphes courts.',
                'reponse' => 'Une demande d’emploi commence par vos coordonnées à gauche, le destinataire à droite, le lieu et la date, puis l’objet « Demande d’emploi ». Elle dit quel poste vous cherchez, ce que vous savez faire et quand vous êtes disponible.',
                'action' => self::LETTRE,
                'blocs' => [
                    ['Exemple de demande d’emploi', 'lettre', "Objet : demande d’emploi, poste de chauffeur\n\nMonsieur le Directeur,\n\nJ’ai l’honneur de solliciter un poste de chauffeur dans votre entreprise.\n\nTitulaire des permis B et C, je conduis depuis six ans pour une société de livraison, sans accident. J’assure aussi l’entretien courant du véhicule et le suivi des bons de livraison.\n\nJe suis disponible dès maintenant et je peux me présenter pour un essai. Vous trouverez mon CV et la copie de mes permis avec cette lettre.\n\nDans l’attente de votre réponse, je vous prie d’agréer, Monsieur le Directeur, l’expression de mon profond respect."],
                    ['Manuscrite ou tapée ?', 'texte', 'Tapée, sauf si l’annonce demande une lettre manuscrite, ce qui arrive encore dans l’administration et les concours. Dans ce cas, recopiez votre texte proprement sur une feuille blanche non lignée, sans rature.'],
                    ['Les pièces à joindre', 'liste', ['Un CV à jour.', 'La copie des diplômes ou permis demandés.', 'Vos attestations de travail.', 'Jamais votre pièce d’identité avant d’avoir vérifié l’employeur.']],
                ],
                'faq' => [
                    ['Quelle différence avec une lettre de motivation ?', 'La demande d’emploi est plus courte et plus officielle. La lettre de motivation explique davantage pourquoi vous et pourquoi cette entreprise.'],
                    ['À qui l’adresser si on ne connaît pas le nom ?', 'À « Monsieur le Directeur » ou « Madame la Directrice des ressources humaines », ou simplement « Madame, Monsieur ».'],
                ],
            ],
            'demande-de-stage' => [
                'groupe' => 'lettre', 'menu' => 'Demande de stage', 'titre' => 'Demande de stage : modèle académique et professionnel', 'seo' => 'Demande de stage : modèle et exemple simple',
                'desc' => 'Modèle de demande de stage académique ou professionnel à adresser à un directeur : présentation, objet, exemple complet et conseils de relance.',
                'intro' => 'Un modèle clair à adresser à une entreprise, une banque, un ministère ou un port. Changez les parties propres à votre situation.',
                'reponse' => 'Une demande de stage indique l’objet « Demande de stage », votre filière et votre niveau, la période souhaitée et le service visé. Joignez votre CV et la lettre de recommandation de l’école si elle existe.',
                'action' => self::LETTRE,
                'blocs' => [
                    ['Exemple de demande de stage', 'lettre', "Objet : demande de stage académique de trois mois\n\nMadame la Directrice,\n\nÉtudiant en troisième année de logistique, je sollicite un stage dans votre service transit du 1er avril au 30 juin.\n\nMa formation m’a appris à lire les documents de transport et à suivre un stock sur Excel. Je souhaite découvrir le passage en douane et la préparation des dossiers.\n\nMa convention est prête et mon école assure le suivi du stage. Vous trouverez mon CV avec cette lettre.\n\nJe vous prie d’agréer, Madame la Directrice, l’expression de mon profond respect."],
                    ['Augmenter ses chances', 'etapes', ['Préparez dix entreprises, pas cent.', 'Trouvez le nom du responsable du service.', 'Déposez ou envoyez la demande deux à trois mois avant.', 'Relancez par téléphone après dix jours.', 'Notez chaque envoi : date, contact, réponse.']],
                ],
                'faq' => [
                    ['Un stage doit-il être payé ?', 'Cela dépend du pays et de la durée. Demandez-le avec tact à l’entretien. En revanche, vous ne devez jamais payer pour obtenir un stage.'],
                    ['Peut-on faire une demande sans annonce ?', 'Oui, c’est même courant. Précisez alors le service et ce que vous pouvez y faire.'],
                ],
            ],
            'candidature-spontanee' => [
                'groupe' => 'lettre', 'menu' => 'Candidature spontanée', 'titre' => 'Candidature spontanée : lettre et e-mail', 'seo' => 'Candidature spontanée : exemple de lettre et d’e-mail',
                'desc' => 'Candidature spontanée : à qui l’envoyer, quoi écrire, exemple de lettre et message court à mettre dans l’e-mail ou sur WhatsApp.',
                'intro' => 'Beaucoup de postes se pourvoient avant qu’une annonce paraisse. Une candidature spontanée réussie montre que vous connaissez l’entreprise.',
                'reponse' => 'Une candidature spontanée propose vos services sans annonce. Elle doit citer un besoin précis de l’entreprise, ce que vous savez faire pour y répondre et le poste souhaité. Envoyez-la au responsable du service plutôt qu’à une adresse générale.',
                'action' => self::LETTRE,
                'blocs' => [
                    ['Le message qui accompagne le CV', 'lettre', "Bonjour Madame Koffi,\n\nVotre entreprise vient d’ouvrir un deuxième point de vente. Je suis gestionnaire de stock depuis trois ans et je sais mettre en place un inventaire dès l’ouverture.\n\nMon CV est joint. Puis-je vous appeler jeudi matin pour en parler ?\n\nBien cordialement,\nPrénom Nom, téléphone"],
                    ['Trouver le bon moment', 'liste', ['Une ouverture, un déménagement, un nouveau contrat annoncé.', 'Une saison chargée qui approche : fêtes, rentrée, récolte.', 'Une annonce récente pour un poste voisin du vôtre.']],
                ],
                'faq' => [
                    ['Quel objet mettre dans l’e-mail ?', '« Candidature spontanée, votre métier, votre nom ». Court et facile à retrouver.'],
                    ['Combien de temps avant de relancer ?', 'Une semaine à dix jours, une seule fois, avec un message court.'],
                ],
            ],
            'exemple-de-portfolio' => [
                'groupe' => 'portfolio', 'menu' => 'Exemples de portfolio', 'titre' => 'Exemples de portfolio à regarder et à reprendre', 'seo' => 'Exemples de portfolio en ligne par métier',
                'desc' => 'Exemples de portfolio en ligne pour graphiste, développeur, photographe, artisan ou étudiant : quoi montrer, dans quel ordre, avec des modèles à ouvrir.',
                'intro' => 'Ouvrez les modèles en grand, regardez l’ordre des rubriques, puis choisissez celui qui convient à votre métier.',
                'reponse' => 'Un portfolio est une page qui montre votre travail : trois à six projets avec image, votre rôle et le résultat, puis vos services et un moyen de vous joindre. Le CV raconte votre parcours ; le portfolio le prouve.',
                'action' => self::PF, 'galerie' => 'portfolio',
                'blocs' => [
                    ['Quoi montrer selon votre métier', 'tableau', [['Métier', 'À montrer en premier', 'À ajouter'], ['Graphiste', 'Logos, affiches, identités', 'La demande du client et vos choix'], ['Développeur', 'Sites et applications en ligne', 'Technologies et lien du projet'], ['Photographe, vidéaste', 'Une série courte et cohérente', 'Tarifs et délais'], ['Artisan, BTP', 'Photos avant et après', 'Durée et lieu du chantier'], ['Étudiant', 'Projets de cours et de stage', 'Votre part du travail']]],
                    ['Présenter un projet', 'etapes', ['Une image nette, prise de face.', 'Le besoin de départ, en une phrase.', 'Ce que vous avez fait, vous.', 'Le résultat : chiffre, avis du client, lien.']],
                ],
                'faq' => [
                    ['Combien de projets mettre ?', 'Trois bons projets valent mieux que douze moyens. Commencez par le meilleur.'],
                    ['Comment faire un portfolio sans client ?', 'Montrez des projets d’école, un travail fait pour vous ou une commande imaginée, en l’écrivant clairement.'],
                    ['Portfolio en PDF ou en ligne ?', 'En ligne : un seul lien toujours à jour, lisible sur téléphone. Le PDF reste utile pour une pièce jointe demandée.'],
                ],
            ],
            'creer-un-site-web' => [
                'groupe' => 'portfolio', 'menu' => 'Créer un site personnel', 'titre' => 'Créer un site web personnel sans coder', 'seo' => 'Créer un site web personnel ou vitrine sans coder',
                'desc' => 'Créez un site web personnel d’une page sans coder : présentation, services, projets, contact WhatsApp. Pour indépendants, artisans et demandeurs d’emploi.',
                'intro' => 'Un site d’une page à votre nom, prêt à partager : qui vous êtes, ce que vous faites, vos réalisations et un bouton pour vous écrire.',
                'reponse' => 'Pour créer un site web personnel sans coder, choisissez un modèle, remplissez vos textes et vos photos, puis partagez le lien. JobEspace crée des sites d’une page : portfolio, page de services, présentation d’indépendant. Il ne crée pas de boutique en ligne avec panier.',
                'action' => self::PF, 'galerie' => 'portfolio',
                'blocs' => [
                    ['Ce que l’on peut faire, ce que l’on ne peut pas', 'tableau', [['Besoin', 'Sur JobEspace'], ['Site personnel ou CV en ligne', 'Oui'], ['Page vitrine d’artisan ou d’indépendant', 'Oui'], ['Services avec prix et contact WhatsApp', 'Oui'], ['Galerie de photos et vidéos', 'Oui'], ['Boutique avec panier et livraison', 'Non'], ['Blog avec de nombreux articles', 'Non']]],
                    ['Mettre son site en ligne', 'etapes', ['Choisissez un modèle.', 'Ajoutez votre nom, votre métier et votre ville : ce sont les mots que l’on cherche.', 'Présentez trois réalisations avec photo.', 'Ajoutez votre WhatsApp et vos réseaux.', 'Publiez et partagez le lien.']],
                    ['Être trouvé sur Google', 'liste', ['Écrivez votre métier et votre ville dans le titre.', 'Décrivez chaque service avec des mots simples.', 'Mettez le lien sur vos réseaux et votre carte de visite.', 'Actualisez vos réalisations.']],
                ],
                'faq' => [
                    ['Combien coûte un site personnel ?', 'Vous pouvez le créer et l’essayer sans payer. Les prix et ce que comprend chaque plan sont sur la page Tarifs.'],
                    ['Faut-il un hébergeur et un nom de domaine ?', 'Non. Votre site a une adresse sur JobEspace dès qu’il est publié.'],
                    ['Combien de temps faut-il ?', 'Une première version se fait en une heure environ si vos textes et photos sont prêts.'],
                ],
            ],
        ];
    }
}
