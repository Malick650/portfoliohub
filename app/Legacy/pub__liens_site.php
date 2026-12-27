<?php
/*
 * Liens publics du site, une seule liste pour l'en-tête de l'accueil et tous les pieds de page
 * (accueil, connexion, inscription, mot de passe oublié, pages légales, page introuvable).
 * Ajouter ou retirer une rubrique ici la met à jour partout.
 */
if (! function_exists('ph_liens_site')) {
    /** Les trois boutons de l'en-tête, sur l'accueil et les pages publiques (D-104). @return list<array{0:string,1:string,2:string}> [chemin, libellé, clé] */
    function ph_liens_menu(): array
    {
        $b = defined('BASE_PATH') ? BASE_PATH : '';

        return [[$b . '/', 'Accueil', ''], [$b . '/modeles', 'Modèles', 'modeles'], [$b . '/publier-une-offre', 'Je suis un recruteur', 'publier-une-offre']];
    }

    /** Rubriques de l'accueil (sections de démonstration) : [ancre, libellé court du menu, libellé du pied de page]. */
    function ph_liens_rubriques(): array
    {
        return [
            ['demo-offres', "Offres d'emploi", "Offres d'emploi"],
            ['demo-cv', 'CV', 'Création de CV'],
            ['demo-portfolio', 'Portfolio', 'Portfolio en ligne'],
            ['demo-lettre', 'Lettre', 'Lettre de motivation'],
            ['tarifs', 'Tarifs', 'Tarifs'],
            ['temoignages', 'Témoignages', 'Témoignages'],
        ];
    }

    /** Colonnes du pied de page : titre => [[adresse, libellé], …]. $surAccueil : ancres locales (#…) sans changer de page. */
    function ph_liens_site(bool $surAccueil = false): array
    {
        $b = defined('BASE_PATH') ? BASE_PATH : '';
        $ancre = fn (string $id) => ($surAccueil ? '' : $b . '/') . '#' . $id;
        $produit = array_map(fn ($r) => [$ancre($r[0]), $r[2]], ph_liens_rubriques());

        return [
            'Produit' => $produit,
            'Guides' => [
                [$b . '/modeles', 'Tous les modèles'],
                [$b . '/creer-un-cv', 'Créer un CV'],
                [$b . '/modeles-de-cv', 'Modèles de CV'],
                [$b . '/lettre-de-motivation', 'Créer une lettre de motivation'],
                [$b . '/creer-un-portfolio', 'Créer un portfolio'],
                [$b . '/creer-un-site-web', 'Créer un site web'],
                [$b . '/offres-d-emploi', 'Trouver des offres d’emploi'],
                [$b . '/guides', 'Tous les guides'],
            ],
            'Recruteurs et réseau' => [
                [$b . '/publier-une-offre', 'Publier une offre'],
                [$b . '/utilisateur/social', 'Réseau social'],
            ],
            'Compte' => [
                [$b . '/register', 'Créer un compte'],
                [$b . '/login', 'Connexion'],
                [$b . '/forgot-password', 'Mot de passe oublié'],
                [$b . '/a-propos', 'À propos'],
                [$b . '/comment-ca-marche', 'Comment ça marche'],
                [$b . '/contact', 'Contact'],
                [$b . '/support', 'Support'],
                [$b . '/cgu#alerte', 'Alerte aux arnaques'],
                // Application installable : ouvre la fenêtre d'installation du navigateur ou la marche à suivre (public/js/ph-installer.js).
                ['#installer', "Installer l'application"],
            ],
        ];
    }

    /** Phrase de présentation sous le logo du pied de page. */
    function ph_texte_pied(): string
    {
        return "Offres d'emploi, CV, portfolio et lettre de motivation : tout pour décrocher votre prochain poste, au même endroit. Ne payez jamais pour un recrutement.";
    }

    /** Barre légale du bas de page. */
    function ph_liens_legaux(): array
    {
        $b = defined('BASE_PATH') ? BASE_PATH : '';

        return [
            [$b . '/confidentialite', 'Politique de confidentialité'],
            [$b . '/mentions-legales', 'Mentions légales'],
            [$b . '/cgu', "Conditions d'utilisation"],
        ];
    }
}
