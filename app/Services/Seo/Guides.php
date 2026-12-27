<?php

declare(strict_types=1);

namespace App\Services\Seo;

/** Pages de présentation ouvertes aux moteurs de recherche (D-097). Tout ce qui y est promis existe sur le site. */
final class Guides
{
    /** @return array<string,array<string,mixed>> */
    public static function tous(): array
    {
        $langues = count((array) config('cv_studio.languages', []));

        return [
            'creer-un-cv' => [
                'menu' => 'Créer un CV', 'titre' => 'Créer un CV en ligne, prêt à envoyer', 'seo' => 'Créer un CV en ligne : modèles, PDF et traduction',
                'desc' => 'Créez votre CV en ligne depuis un téléphone ou un ordinateur : modèles professionnels, aide à la rédaction, traduction et PDF. Commencez sans inscription.',
                'intro' => 'Remplissez vos informations, voyez le résultat pendant que vous écrivez, téléchargez le PDF. Votre ancien CV peut aussi remplir le formulaire à votre place.',
                'action' => ['Créer mon CV', '/utilisateur/cv'], 'images' => ['/img/accueil/cv-1.webp', '/img/accueil/cv-2.webp', '/img/accueil/cv-3.webp'],
                'blocs' => [
                    ['Comment créer son CV en quatre étapes', 'etapes', ['Importez votre ancien CV (PDF, Word ou photo) ou partez d’une page vide.', 'Complétez les rubriques : expérience, formation, compétences, langues.', 'Choisissez un modèle et vos couleurs. Le contenu reste le même quand vous en changez.', 'Téléchargez le PDF ou partagez le lien de votre CV.']],
                    ['Ce qu’un recruteur regarde en premier', 'liste', ['Le titre du poste visé, en haut et sans abréviation.', 'Les deux dernières expériences, avec des résultats et des chiffres vérifiables.', 'Les compétences demandées dans l’annonce, écrites avec les mêmes mots.', 'Un numéro de téléphone et un e-mail qui fonctionnent.']],
                    ['Un CV lisible par les logiciels de tri', 'texte', 'Beaucoup d’entreprises font lire les CV par un logiciel avant de les ouvrir. Le PDF produit ici contient du vrai texte, dans l’ordre de lecture, et non une image. L’outil d’adaptation compare aussi votre CV à une annonce et vous montre les mots qui manquent.'],
                ],
                'faq' => [
                    ['Puis-je commencer sans créer de compte ?', 'Oui. L’éditeur s’ouvre tout de suite. Vous créez un compte quand vous voulez garder votre travail.'],
                    ['Combien de pages doit faire un CV ?', 'Une page suffit le plus souvent en dessous de dix ans d’expérience. Au-delà, deux pages sont acceptées. L’éditeur propose un réglage « Tenir sur 1 page ».'],
                    ['En combien de langues puis-je traduire mon CV ?', "En $langues langues, dont le français, l’anglais, l’espagnol et l’allemand."],
                    ['Faut-il mettre une photo ?', 'Cela dépend du pays et de l’employeur. Elle est courante en Afrique de l’Ouest et en Europe du Sud, déconseillée au Royaume-Uni et en Amérique du Nord. Vous pouvez la masquer.'],
                ],
            ],
            'modeles-de-cv' => [
                'menu' => 'Modèles de CV', 'titre' => 'Modèles de CV professionnels', 'seo' => 'Modèles de CV professionnels à remplir en ligne',
                'desc' => 'Modèles de CV sobres, modernes ou colorés, à remplir en ligne et à télécharger en PDF. Changez de modèle sans rien retaper.',
                'intro' => 'Choisissez un modèle, écrivez vos informations, changez d’avis quand vous voulez : votre texte suit.',
                'action' => ['Choisir un modèle', '/utilisateur/cv'], 'galerie' => 'cv',
                'blocs' => [
                    ['Quel modèle choisir ?', 'liste', ['Banque, comptabilité, administration : un modèle classique, une seule couleur discrète.', 'Commerce, accueil, communication : une colonne colorée et une photo.', 'Création, web, artisanat : un modèle qui a du caractère, avec un lien vers votre portfolio.', 'Beaucoup d’expérience : deux colonnes, pour garder la page aérée.']],
                    ['Couleurs, polices et marges se règlent', 'texte', 'Chaque modèle accepte votre couleur, une autre police, un espacement plus serré ou plus large. L’aperçu montre exactement ce que contiendra le PDF.'],
                ],
                'faq' => [
                    ['Puis-je changer de modèle après avoir rempli mon CV ?', 'Oui, à tout moment. Vos informations restent en place.'],
                    ['Le PDF garde-t-il la mise en page ?', 'Oui. Il s’ouvre de la même façon sur téléphone, sur ordinateur et à l’impression.'],
                ],
            ],
            'lettre-de-motivation' => [
                'menu' => 'Lettre de motivation', 'titre' => 'Écrire une lettre de motivation qui parle du poste', 'seo' => 'Lettre de motivation : exemple, modèles et aide',
                'desc' => 'Écrivez votre lettre de motivation en ligne : modèles, exemple complet, aide à la rédaction à partir de votre CV et de l’annonce, PDF prêt à envoyer.',
                'intro' => 'Collez l’annonce, choisissez votre CV : l’assistant propose un texte tiré de votre parcours, que vous corrigez à votre façon.',
                'action' => ['Écrire ma lettre', '/utilisateur/lettres'], 'images' => ['/img/accueil/lettre-1.webp', '/img/accueil/lettre-2.webp', '/img/accueil/lettre-3.webp'],
                'blocs' => [
                    ['La structure qui fonctionne', 'etapes', ['L’entreprise : pourquoi cette offre, en une ou deux phrases précises.', 'Vous : deux faits de votre parcours qui répondent à l’annonce.', 'Ensemble : ce que vous ferez dans les premiers mois.', 'La fin : votre disponibilité et une formule de politesse simple.']],
                    ['Exemple de lettre de motivation', 'lettre', "Madame, Monsieur,\n\nVotre annonce pour un poste d’assistant administratif a retenu mon attention : vous cherchez une personne capable de tenir l’accueil et le courrier d’un service qui grandit.\n\nJ’assure aujourd’hui ces tâches pour une équipe de dix personnes. J’ai remis à plat le classement des dossiers et préparé un modèle de courrier que tout le service utilise.\n\nJe serais heureux de vous présenter mon travail lors d’un entretien. Je suis disponible dès le mois prochain.\n\nJe vous prie d’agréer, Madame, Monsieur, l’expression de mes salutations distinguées."],
                    ['Les erreurs qui coûtent un entretien', 'liste', ['Recopier le CV phrase par phrase.', 'Envoyer la même lettre à toutes les entreprises, avec l’ancien nom oublié au milieu.', 'Dépasser une page.', 'Promettre des compétences que vous ne pourrez pas montrer.']],
                ],
                'faq' => [
                    ['Quelle longueur pour une lettre de motivation ?', 'Trois ou quatre paragraphes courts, moins d’une page.'],
                    ['L’assistant invente-t-il des expériences ?', 'Il reçoit la consigne de n’utiliser que les faits de votre CV et de l’annonce. Relisez toujours avant d’envoyer : c’est vous qui signez.'],
                    ['Puis-je traduire ma lettre ?', "Oui, en $langues langues, avec les formules de politesse propres à chacune."],
                ],
            ],
            'creer-un-portfolio' => [
                'menu' => 'Créer un portfolio', 'titre' => 'Créer un portfolio en ligne sans savoir coder', 'seo' => 'Créer un portfolio en ligne sans coder',
                'desc' => 'Montrez vos projets sur une page à votre nom : photos, services, témoignages, contact WhatsApp. Un portfolio en ligne prêt à partager, sans coder.',
                'intro' => 'Une page à votre nom, avec vos projets, vos services et un bouton pour vous écrire. Vous la modifiez depuis votre téléphone.',
                'action' => ['Créer mon portfolio', '/utilisateur/portfolios?nouveau=1'], 'galerie' => 'portfolio',
                'blocs' => [
                    ['Pour qui ?', 'liste', ['Artisans : photos de chantiers, avant et après.', 'Graphistes, photographes, vidéastes : galerie et vidéos.', 'Développeurs : projets avec liens et technologies.', 'Formateurs et consultants : services, tarifs et témoignages.']],
                    ['Ce que votre page peut contenir', 'liste', ['Vos projets avec photos, vidéos et liens.', 'Vos services et vos formations, avec leur prix si vous le souhaitez.', 'Des témoignages et une foire aux questions.', 'Vos réseaux, votre WhatsApp et un formulaire de contact.']],
                    ['Vous voyez qui passe', 'texte', 'Une page de statistiques montre les visites de votre portfolio, les jours les plus actifs et la provenance des visiteurs.'],
                ],
                'faq' => [
                    ['Faut-il acheter un nom de domaine ?', 'Non. Votre portfolio a tout de suite une adresse à partager.'],
                    ['Mon portfolio apparaîtra-t-il sur Google ?', 'Un portfolio publié peut être trouvé par les moteurs de recherche. Donnez un titre précis à votre page et décrivez vos projets avec des mots simples.'],
                ],
            ],
            'offres-d-emploi' => [
                'menu' => 'Offres d’emploi', 'titre' => 'Offres d’emploi au Bénin, en Afrique et ailleurs', 'seo' => 'Offres d’emploi au Bénin et en Afrique, chaque jour',
                'desc' => 'Offres d’emploi et de stage au Bénin, en Afrique et dans le monde, réunies en une seule recherche et classées selon votre CV. Jamais de frais de recrutement.',
                'intro' => 'Une seule recherche réunit les annonces de nombreux sites. Avec votre CV, elles sont classées selon votre profil.',
                'action' => ['Trouver mon emploi', '/utilisateur/offres-emploi'], 'offres' => true,
                'blocs' => [
                    ['Reconnaître une fausse offre', 'liste', ['On vous demande de l’argent : dossier, formation, visa ou tenue. Un vrai recruteur ne fait jamais payer.', 'Le salaire est très élevé pour un poste sans condition.', 'L’adresse e-mail n’a aucun rapport avec l’entreprise nommée.', 'On vous presse d’envoyer votre pièce d’identité avant tout entretien.']],
                    ['Répondre mieux, pas plus', 'texte', 'Choisissez trois annonces qui vous correspondent plutôt que trente. Adaptez le haut du CV à chacune, reprenez les mots de l’annonce et envoyez une lettre courte qui parle de l’entreprise.'],
                ],
                'faq' => [
                    ['D’où viennent les annonces ?', 'De sites d’emploi, de pages d’entreprises et de recruteurs qui publient ici. La source est indiquée sur chaque offre.'],
                    ['La recherche est-elle limitée au Bénin ?', 'Non. Vous choisissez le pays et la ville, en Afrique, en Europe, en Amérique ou ailleurs.'],
                    ['Un recruteur peut-il publier une offre ?', 'Oui, depuis la page « Publier une offre », sans créer de compte.'],
                ],
            ],
        ];
    }
}
