<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Setting;
use App\Support\Ui\Plateforme;

/**
 * Pages qui présentent le site lui-même (D-116) : ce que cherchent les gens (et les assistants IA) quand ils tapent son nom.
 * « Google corrige JobEspace en Jobescape » : ces pages disent clairement qui nous sommes, sans rien inventer.
 */
final class GuidesMarque
{
    /** Les cinq services, dans l'ordre des liens voulus sous le nom du site. @return array<string,array{0:string,1:string}> */
    public static function services(): array
    {
        return [
            'creer-un-cv' => ['Créer un CV', 'Modèles professionnels, import d’un ancien CV, traduction et PDF.'],
            'creer-un-portfolio' => ['Créer un portfolio', 'Vos projets et vos services sur une page à votre nom.'],
            'creer-un-site-web' => ['Créer un site web', 'Un site personnel ou vitrine d’une page, sans coder.'],
            'lettre-de-motivation' => ['Créer une lettre de motivation', 'Un texte tiré de votre CV et de l’annonce, à relire et à signer.'],
            'offres-d-emploi' => ['Trouver des offres d’emploi', 'Des annonces de nombreux sites, réunies en une seule recherche.'],
        ];
    }

    /** @return array<string,array<string,mixed>> */
    public static function tous(): array
    {
        $n = (string) rescue(fn () => Setting::platformName(), config('app.name'), false);
        $mail = (string) rescue(fn () => Plateforme::email(), '', false);
        $langues = count((array) config('cv_studio.languages', []));
        $commencer = ['Commencer', '/register'];

        return [
            'a-propos' => [
                'groupe' => 'marque', 'menu' => 'À propos', 'titre' => "Qu’est-ce que $n ?", 'seo' => "Qu’est-ce que $n ? À propos du site", 'sansMarque' => true,
                'desc' => "$n est un site en français pour créer son CV, sa lettre de motivation, son portfolio ou son site personnel, et trouver des offres d’emploi.",
                'intro' => 'Un seul endroit pour préparer sa candidature et montrer son travail, depuis un téléphone ou un ordinateur.',
                'reponse' => "$n est un site web en français qui réunit cinq services : créer un CV, écrire une lettre de motivation, créer un portfolio, créer un site personnel d’une page et chercher des offres d’emploi. Il est né au Bénin et s’adresse à tous les francophones. On peut commencer sans inscription.",
                'action' => $commencer, 'services' => true, 'fondateur' => true,
                'blocs' => [
                    ['Pour qui ?', 'liste', ['Les personnes qui cherchent un emploi, un stage ou une bourse.', 'Les étudiants et les jeunes diplômés.', 'Les indépendants, artisans et créatifs qui veulent montrer leur travail.', 'Les recruteurs, qui publient une offre sans créer de compte.']],
                    ['Nos règles', 'liste', ['Un candidat ne paie jamais pour postuler.', 'Le prix est affiché avant tout paiement.', 'La source de chaque offre d’emploi est indiquée.', 'L’assistant propose, vous décidez : il a la consigne de ne rien inventer sur votre parcours.']],
                ],
                'faq' => [
                    ["Qui a créé $n ?", "$n a été fondé par " . Auteur::NOM . ', au Bénin. Son profil Facebook public est lié sur cette page.'],
                    ["$n est-il un site fiable ?", "Les mentions légales, les conditions d’utilisation et une adresse de contact sont publiques. $n ne demande jamais votre mot de passe ni votre code secret Mobile Money, par e-mail ou par téléphone."],
                    ["$n est-il gratuit ?", 'Vous pouvez ouvrir l’éditeur et essayer les modèles sans payer ni donner de carte bancaire. Un CV non payé porte la mention « brouillon ». Les prix à l’unité et les plans sont sur la page Tarifs.'],
                    ["Que fait $n exactement ?", "Il aide à créer un CV en $langues langues, une lettre de motivation, un portfolio ou un site d’une page, et réunit des offres d’emploi venues de nombreux sites."],
                    ["Comment arrêter un abonnement $n ?", 'Il n’y a rien à annuler : un plan payé ne se renouvelle pas tout seul. À la fin de sa durée, les avantages du plan s’arrêtent et vos documents restent enregistrés.'],
                    ["$n et Jobescape, est-ce la même chose ?", "Non. $n (jobespace.com) sert à créer un CV, une lettre, un portfolio et à chercher un emploi. Jobescape est un autre site, sans lien avec nous."],
                ],
            ],
            'comment-ca-marche' => [
                'groupe' => 'marque', 'menu' => 'Comment ça marche', 'titre' => "Comment fonctionne $n ?", 'seo' => "Comment ça marche : CV, lettre, portfolio, emploi",
                'desc' => 'Comment ça marche : ouvrez un outil sans inscription, remplissez vos informations une fois, choisissez un modèle, puis partagez ou téléchargez.',
                'intro' => 'Vos informations servent partout : le CV nourrit la lettre, et la recherche d’emploi se règle sur votre profil.',
                'reponse' => 'Choisissez un service, remplissez vos informations, regardez le résultat se construire, puis téléchargez un PDF ou partagez un lien. Le compte devient utile quand vous voulez garder votre travail.',
                'action' => $commencer, 'services' => true,
                'blocs' => [
                    ['De la page vide à la candidature', 'etapes', ['Créez votre CV, ou importez l’ancien en PDF, Word ou photo.', 'Cherchez une offre par métier, ville ou pays.', 'Comparez votre CV à l’annonce et corrigez ce qui manque.', 'Préparez la lettre à partir du CV et de l’offre.', 'Ajoutez le lien de votre portfolio et postulez.']],
                    ['Vos informations restent à vous', 'texte', 'Votre CV et vos lettres sont privés tant que vous ne partagez pas leur lien. Un portfolio devient public seulement quand vous le publiez, et vous pouvez le retirer.'],
                ],
                'faq' => [
                    ['Faut-il installer une application ?', 'Non. Le site s’ouvre dans le navigateur. Vous pouvez l’ajouter à l’écran d’accueil de votre téléphone si vous le souhaitez.'],
                    ['Quels moyens de paiement sont acceptés ?', 'Les moyens disponibles dans votre pays s’affichent sur la page de paiement, avant de payer.'],
                    ['Puis-je utiliser le site hors du Bénin ?', 'Oui. Les outils fonctionnent partout et la recherche d’emploi propose de nombreux pays.'],
                ],
            ],
            'contact' => [
                'groupe' => 'marque', 'menu' => 'Contact', 'titre' => "Contacter $n", 'seo' => 'Contact et aide',
                'desc' => "Contacter l’équipe de $n : aide sur un CV, un portfolio, un paiement ou une offre d’emploi suspecte. Adresse e-mail et page de support.",
                'intro' => 'Une question, un paiement bloqué, une offre douteuse : écrivez-nous, une personne vous répond.',
                'reponse' => ($mail !== '' ? "Écrivez à $mail. " : '') . 'Si vous avez un compte, la page Support permet de suivre la conversation et de joindre une capture d’écran. Ne donnez jamais votre mot de passe.',
                'action' => ['Ouvrir le support', '/support'],
                'blocs' => [
                    ['Pour une réponse plus rapide', 'liste', ['Donnez l’adresse e-mail de votre compte.', 'Dites ce que vous faisiez et ce qui s’est affiché.', 'Pour un paiement : la date, le montant et le numéro de reçu.', 'Pour une offre suspecte : le lien ou le titre de l’annonce.']],
                    ['Reconnaître un vrai message de notre part', 'texte', 'Nos e-mails viennent de l’adresse du site et portent sa signature. Nous ne demandons ni mot de passe, ni code reçu par SMS, ni code secret Mobile Money.'],
                ],
                'faq' => [
                    ['Je suis recruteur, comment publier une offre ?', 'Depuis la page « Publier une offre », sans créer de compte. L’offre est vérifiée avant d’être montrée.'],
                    ['Comment supprimer mes données ?', 'Écrivez-nous depuis l’adresse de votre compte. La marche à suivre est aussi dans la politique de confidentialité.'],
                ],
            ],
        ];
    }
}
