<?php

declare(strict_types=1);

namespace App\Services\Seo;

/**
 * Suite des guides principaux (D-125) : exemples rédigés, tableaux et film de l'outil, ajoutés après les blocs courts de Guides et GuidesPlus.
 * Même règle : tout ce qui est dit du site existe, aucun chiffre inventé présenté comme une étude.
 */
final class GuidesDetail
{
    /** @return array<string,array{film?:array{0:string,1:string},blocs?:list<array{0:string,1:string,2:mixed}>,faq?:list<array{0:string,1:string}>}> */
    public static function tous(): array
    {
        return [
            'creer-un-cv' => [
                'film' => ['cv', 'L’éditeur de CV en action'],
                'blocs' => [
                    ['Les rubriques d’un CV, dans l’ordre', 'tableau', [['Rubrique', 'Ce qu’il faut écrire', 'À éviter'],
                        ['En-tête', 'Nom, poste visé, téléphone avec l’indicatif, e-mail, ville', 'Le mot « Curriculum vitae », l’adresse complète'],
                        ['Accroche', 'Deux ou trois lignes : métier, années d’expérience, ce que vous savez bien faire', '« Dynamique et motivé », sans preuve'],
                        ['Expérience', 'Poste, entreprise, ville, dates, puis trois à cinq tâches', 'Un paragraphe entier par poste'],
                        ['Formation', 'Diplôme, établissement, année, du plus récent au plus ancien', 'Le CEPE ou le BEPC quand vous avez une licence'],
                        ['Compétences', 'Logiciels, machines, permis, langues avec le niveau réel', 'Des notes en étoiles que personne ne sait lire'],
                        ['Centres d’intérêt', 'Une activité précise, si elle dit quelque chose de vous', '« Lecture, voyage, musique »']]],
                    ['Écrire l’accroche', 'liste', ['Avec expérience : « Assistante de direction, six ans en cabinet d’avocats. Agenda de trois associés, classement des dossiers et accueil des clients. »', 'Débutant : « Titulaire d’une licence en banque et finance, stage de trois mois au guichet. Je cherche un premier poste de chargé de clientèle. »', 'Reconversion : « Enseignante pendant huit ans, formée à la gestion de paie. Je cherche un poste d’assistante des ressources humaines. »']],
                    ['Transformer une tâche en résultat', 'tableau', [['Avant', 'Après'],
                        ['Chargé de la vente', 'Vente au comptoir et tenue de la caisse, environ 60 clients par jour'],
                        ['Gestion du stock', 'Inventaire chaque lundi, commandes passées avant la rupture'],
                        ['Travail en équipe', 'Équipe de cinq personnes sur le chantier, relais entre le chef et les ouvriers'],
                        ['Bonne maîtrise d’Excel', 'Tableau de suivi des paiements créé sur Excel et utilisé par le service']]],
                    ['Quand on n’a pas d’expérience', 'texte', 'Remplacez la rubrique « Expérience » par « Stages et projets » et placez-la après la formation. Un stage, un projet d’école, une association, l’aide dans un commerce familial ou des cours donnés à domicile comptent, à condition de dire ce que vous avez fait. N’inventez rien : la première question de l’entretien portera sur cette ligne.'],
                    ['Adapter le CV à chaque annonce', 'etapes', ['Soulignez dans l’annonce les compétences qui reviennent deux fois.', 'Reprenez l’intitulé exact du poste comme titre de votre CV.', 'Remontez en premier les tâches qui répondent à l’annonce.', 'Retirez ce qui n’aide pas pour ce poste.', 'Gardez une copie par candidature : on vous en parlera à l’entretien.']],
                    ['Avant d’envoyer', 'liste', ['Le fichier s’appelle « CV Prénom Nom », pas « document final 3 ».', 'Les dates se suivent, et un trou de plusieurs mois a une explication simple.', 'Le numéro répond et la messagerie n’est pas pleine.', 'Une autre personne a relu l’orthographe.', 'Le PDF s’ouvre correctement sur un téléphone.']],
                ],
                'faq' => [
                    ['Faut-il écrire son âge et sa situation familiale ?', 'Rien n’oblige à le faire, sauf si l’annonce le demande. Ces lignes prennent la place d’une compétence.'],
                    ['PDF ou Word ?', 'Envoyez un PDF, sauf demande contraire : la mise en page ne bouge pas. Gardez une version modifiable pour vous.'],
                    ['Combien d’expériences faut-il mettre ?', 'Les trois ou quatre plus utiles pour le poste. Les plus anciennes tiennent en une ligne chacune.'],
                ],
            ],
            'modeles-de-cv' => [
                'blocs' => [
                    ['Une ou deux colonnes ?', 'tableau', [['Mise en page', 'Convient pour', 'À surveiller'],
                        ['Une colonne', 'Candidature en ligne, administration, banque', 'Peut dépasser une page si vous écrivez beaucoup'],
                        ['Deux colonnes', 'CV remis en main propre, commerce, accueil', 'Gardez l’expérience dans la grande colonne'],
                        ['Avec photo', 'Accueil, vente, hôtellerie, là où c’est l’usage', 'Une photo récente, fond uni, visage bien éclairé'],
                        ['Sans photo', 'Royaume-Uni, Canada, États-Unis', 'Le titre et l’accroche doivent accrocher seuls']]],
                    ['Ce qui rend un modèle illisible', 'liste', ['Un texte gris clair sur fond blanc, invisible une fois imprimé.', 'Plus de deux polices sur la même page.', 'Des barres de niveau à la place de mots.', 'Des marges si petites que l’imprimante coupe le texte.']],
                    ['Imprimer son CV', 'texte', 'Imprimez une page d’essai en noir et blanc : beaucoup de recruteurs le feront. Si un titre disparaît ou si une colonne devient sombre, choisissez une couleur plus foncée pour le texte et plus claire pour les fonds.'],
                ],
                'faq' => [
                    ['Existe-t-il des modèles à remplir dans Word ?', 'Oui. La page « Modèle de CV Word » propose trois fichiers vierges et des fichiers déjà remplis par métier, sans inscription.'],
                    ['Quel modèle pour un premier emploi ?', 'Un modèle simple à une colonne, avec la formation avant l’expérience. L’espace vide se remarque moins.'],
                ],
            ],
            'lettre-de-motivation' => [
                'film' => ['lettre', 'L’éditeur de lettre en action'],
                'blocs' => [
                    ['Commencer la lettre : cinq premières phrases', 'liste', ['Réponse à une annonce : « Votre annonce pour un poste de caissier à Cotonou demande de la rigueur en fin de journée : c’est ce que je fais depuis deux ans. »', 'Candidature spontanée : « Vous ouvrez un deuxième magasin à Porto-Novo. Je peux vous aider à former l’équipe de vente. »', 'Stage : « Étudiant en deuxième année de comptabilité, je cherche un stage de trois mois à partir de mars. »', 'Sans expérience : « Je n’ai pas encore travaillé dans un hôtel, mais j’accueille chaque samedi les visiteurs d’une association. »', 'Sur recommandation : « Madame Adjovi, qui travaille dans votre service, m’a conseillé de vous écrire. »']],
                    ['Exemple de lettre sans expérience', 'lettre', "Madame, Monsieur,\n\nJe viens d’obtenir mon BTS en secrétariat et votre annonce d’assistante administrative correspond à ce que j’ai appris : accueil, courrier et classement.\n\nPendant mon stage de deux mois dans une mairie, j’ai enregistré le courrier du jour et répondu au téléphone. J’ai aussi rangé les dossiers d’une année entière, que l’on retrouve maintenant par ordre alphabétique.\n\nJe sais que j’ai encore beaucoup à apprendre. J’arrive à l’heure, je note ce que l’on m’explique et je ne laisse pas un dossier à moitié fait.\n\nJe suis disponible tout de suite et je viendrai volontiers vous rencontrer.\n\nJe vous prie d’agréer, Madame, Monsieur, mes salutations distinguées."],
                    ['Des phrases usées à remplacer', 'tableau', [['À éviter', 'Mieux'],
                        ['Je me permets de vous écrire', 'Entrez directement dans le sujet'],
                        ['Votre entreprise leader sur le marché', 'Un fait précis : un produit, une agence, un projet que vous connaissez'],
                        ['Dynamique, motivé et rigoureux', 'Une situation où vous l’avez montré'],
                        ['Je suis à la recherche d’un emploi', 'Ce que vous pouvez faire pour ce service']]],
                    ['Lettre jointe ou message d’e-mail ?', 'texte', 'Quand l’annonce demande une lettre, joignez-la en PDF et écrivez dans l’e-mail trois lignes seulement : le poste, votre atout principal, votre numéro. Quand elle ne demande rien, une lettre courte écrite directement dans l’e-mail est souvent plus lue qu’une pièce jointe.'],
                    ['Terminer proprement', 'liste', ['Proposez une rencontre et donnez votre disponibilité.', 'Choisissez une seule formule de politesse, courte.', 'Reprenez la même formule d’appel qu’au début : « Madame », « Monsieur » ou les deux.', 'Signez avec votre prénom, votre nom et votre numéro.']],
                ],
                'faq' => [
                    ['À qui adresser la lettre quand on ne connaît pas le nom ?', '« Madame, Monsieur, » convient toujours. Si l’annonce donne un nom, utilisez-le et vérifiez son orthographe.'],
                    ['Faut-il écrire la lettre à la main ?', 'Seulement si l’annonce le demande. Sinon, une lettre tapée se lit mieux et s’envoie plus vite.'],
                    ['Faut-il parler du salaire ?', 'Non, sauf si l’annonce demande vos prétentions. Le sujet viendra à l’entretien.'],
                ],
            ],
            'creer-un-portfolio' => [
                'film' => ['portfolio', 'Le portfolio se remplit et se met à jour à l’écran'],
                'blocs' => [
                    ['Créer son portfolio, étape par étape', 'etapes', ['Choisissez un modèle : vous pourrez en changer, vos textes suivent.', 'Écrivez votre nom, votre métier et votre ville en haut de la page.', 'Ajoutez votre meilleur projet en premier, avec une image nette.', 'Décrivez vos services, avec un prix de départ si vous le souhaitez.', 'Ajoutez votre WhatsApp, vos réseaux et le formulaire de contact.', 'Publiez, puis ouvrez le lien sur un téléphone avant de l’envoyer.']],
                    ['Raconter un projet en quatre phrases', 'tableau', [['Question', 'Exemple d’un menuisier', 'Exemple d’une graphiste'],
                        ['Que voulait le client ?', 'Une cuisine dans une pièce de 6 m²', 'Un logo lisible sur une étiquette de jus'],
                        ['Qu’avez-vous fait ?', 'Mesures, plan, meubles en bois rouge', 'Trois pistes, puis une version finale'],
                        ['Avec quelle contrainte ?', 'Pose en deux jours, logement occupé', 'Une seule couleur pour réduire l’impression'],
                        ['Quel résultat ?', 'Photo après la pose, avis du client', 'L’étiquette photographiée en rayon']]],
                    ['De bonnes photos avec un téléphone', 'liste', ['Nettoyez l’objectif, placez-vous près d’une fenêtre ou dehors à l’ombre.', 'Tenez le téléphone droit et gardez le même angle pour un avant et après.', 'Rangez ce qui n’a rien à voir avec le travail montré.', 'Demandez l’accord du client avant de montrer son logement, son visage ou sa marque.']],
                    ['Faire venir des visiteurs', 'liste', ['Mettez le lien dans votre statut WhatsApp et dans la présentation de votre page Facebook.', 'Ajoutez-le en haut de votre CV et dans la signature de vos e-mails.', 'Imprimez l’adresse sur votre carte de visite ou votre devanture.', 'Ajoutez un projet chaque mois : une page vivante donne confiance.']],
                ],
                'faq' => [
                    ['Que mettre quand on débute ?', 'Un travail d’école, une réalisation pour un proche ou un projet personnel. Écrivez clairement dans quel cadre vous l’avez fait.'],
                    ['Puis-je modifier mon portfolio après l’avoir partagé ?', 'Oui. Le lien reste le même et la page se met à jour.'],
                    ['Un portfolio remplace-t-il un CV ?', 'Non. Le CV raconte votre parcours en une page, le portfolio montre votre travail. Envoyez le CV avec le lien du portfolio dedans.'],
                ],
            ],
            'creer-un-site-web' => [
                'film' => ['portfolio', 'Un site d’une page, rempli sans coder'],
                'blocs' => [
                    ['Que mettre sur la page selon l’activité', 'tableau', [['Activité', 'En haut de la page', 'Plus bas'],
                        ['Couture, coiffure', 'Photos de réalisations et ville', 'Tarifs, horaires, WhatsApp'],
                        ['Plomberie, électricité, BTP', 'Services et quartiers desservis', 'Chantiers avant et après'],
                        ['Cours et formation', 'Matières, niveaux, lieu', 'Prix, témoignages, questions fréquentes'],
                        ['Traiteur, pâtisserie', 'Trois plats ou gâteaux photographiés', 'Délais de commande, contact'],
                        ['Consultant', 'Le problème que vous réglez', 'Services, parcours, formulaire']]],
                    ['Écrire un titre que l’on comprend', 'liste', ['« Couturière à Cotonou, robes et tenues de cérémonie » dit tout en une ligne.', '« Bienvenue sur mon site » ne dit rien, ni au client ni à Google.', 'Écrivez le métier avec les mots du client : « réparation de téléphone » plutôt que « maintenance électronique ».']],
                    ['Site personnel, page Facebook ou les deux ?', 'texte', 'Une page Facebook sert à publier des nouvelles et à discuter. Un site garde vos services, vos prix et vos réalisations au même endroit, sans compte pour les lire et sans qu’une publication en chasse une autre. Le plus simple est d’avoir les deux et de mettre le lien du site dans la présentation de la page Facebook.'],
                    ['Avant de publier', 'liste', ['Appelez le numéro affiché et cliquez sur le bouton WhatsApp.', 'Ouvrez la page sur un téléphone, avec une connexion lente si possible.', 'Vérifiez les prix et la date de leur dernière modification.', 'Retirez les textes d’exemple que vous n’avez pas remplacés.']],
                ],
                'faq' => [
                    ['Puis-je vendre sur mon site ?', 'Vous pouvez présenter vos produits et recevoir les commandes par WhatsApp ou par formulaire. Il n’y a pas de panier ni de paiement du client sur la page.'],
                    ['Puis-je le créer depuis mon téléphone ?', 'Oui, l’éditeur fonctionne sur téléphone. Un ordinateur reste plus confortable pour les longs textes.'],
                ],
            ],
            'offres-d-emploi' => [
                'film' => ['offres', 'La recherche d’offres, classée selon le profil'],
                'blocs' => [
                    ['Chercher efficacement', 'etapes', ['Notez trois intitulés de votre métier : « commercial », « vendeur », « conseiller de vente ».', 'Choisissez votre pays, puis une ville si les réponses sont trop nombreuses.', 'Regardez la date : une annonce d’hier a plus de chances d’être encore ouverte.', 'Ouvrez l’annonce sur son site d’origine et vérifiez l’employeur.', 'Envoyez un CV adapté, puis notez la date pour relancer une semaine plus tard.']],
                    ['Vérifier un employeur en cinq minutes', 'liste', ['Cherchez son nom avec le mot « avis » ou « arnaque ».', 'Comparez l’adresse e-mail avec celle de son site officiel.', 'Appelez le numéro du site officiel, pas seulement celui de l’annonce.', 'Refusez tout entretien dans un lieu privé et prévenez un proche.']],
                    ['Relancer sans déranger', 'texte', 'Une semaine après l’envoi, écrivez trois lignes : le poste, la date de votre candidature, votre disponibilité. Une seule relance suffit. Si l’annonce donne une date limite, attendez quelques jours après cette date.'],
                ],
                'faq' => [
                    ['Faut-il payer pour postuler ?', 'Non, jamais. Si quelqu’un vous demande de l’argent, arrêtez l’échange et signalez l’offre.'],
                    ['Puis-je recevoir des alertes ?', 'Oui. Avec un compte et votre métier renseigné, vous recevez une alerte quand une offre correspond.'],
                ],
            ],
        ];
    }

    /** Guide complété : la suite vient après les blocs courts. @param array<string,mixed> $g @return array<string,mixed> */
    public static function completer(string $cle, array $g): array
    {
        $d = self::tous()[$cle] ?? null;
        if ($d === null) {
            return $g;
        }
        $g['film'] = $d['film'] ?? null;
        $g['blocs'] = array_merge($g['blocs'] ?? [], $d['blocs'] ?? []);
        $g['faq'] = array_merge($g['faq'] ?? [], $d['faq'] ?? []);

        return $g;
    }
}
