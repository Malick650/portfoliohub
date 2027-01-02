<?php

declare(strict_types=1);

namespace App\Support\Ui;

/**
 * Exemples écrits en gris dans les champs (D-186) : des personnes inventées, de métiers variés, une différente à chaque ouverture.
 * Jamais une vraie personne, jamais un métier du développement : la plupart des utilisateurs sont d'autres secteurs.
 */
final class Exemples
{
    private const PERSONNES = [
        ['prenom' => 'Aïcha', 'nom' => 'Dossou', 'titre' => 'Couturière et styliste', 'lien' => 'aicha-couture', 'filiere' => 'Mode et couture', 'ecole' => 'Centre de formation', 'entreprise' => 'Atelier de couture', 'realisation' => 'Robe de mariée, tenues de cérémonie', 'service' => 'Robe sur mesure, retouches', 'temoin' => 'Mariam T.'],
        ['prenom' => 'Kossi', 'nom' => 'Amegan', 'titre' => 'Électricien bâtiment', 'lien' => 'kossi-electricite', 'filiere' => 'Électricité', 'ecole' => 'Lycée technique', 'entreprise' => 'Entreprise de bâtiment', 'realisation' => 'Installation électrique d’une maison', 'service' => 'Installation, dépannage', 'temoin' => 'Paul K.'],
        ['prenom' => 'Fatou', 'nom' => 'Ndiaye', 'titre' => 'Cheffe cuisinière, traiteur', 'lien' => 'fatou-traiteur', 'filiere' => 'Hôtellerie et restauration', 'ecole' => 'École hôtelière', 'entreprise' => 'Hôtel ou restaurant', 'realisation' => 'Buffet de mariage pour 200 personnes', 'service' => 'Traiteur, gâteaux, buffet', 'temoin' => 'Awa S.'],
        ['prenom' => 'Ibrahim', 'nom' => 'Traoré', 'titre' => 'Commercial et vendeur', 'lien' => 'ibrahim-ventes', 'filiere' => 'Commerce et gestion', 'ecole' => 'École de commerce', 'entreprise' => 'Magasin ou grossiste', 'realisation' => 'Ouverture d’une boutique', 'service' => 'Vente en ligne, livraison', 'temoin' => 'Jeanne A.'],
        ['prenom' => 'Grâce', 'nom' => 'Mensah', 'titre' => 'Infirmière à domicile', 'lien' => 'grace-soins', 'filiere' => 'Soins infirmiers', 'ecole' => 'École de santé', 'entreprise' => 'Clinique ou centre de santé', 'realisation' => 'Campagne de sensibilisation', 'service' => 'Soins à domicile, suivi', 'temoin' => 'Rose M.'],
        ['prenom' => 'Yao', 'nom' => 'Kouassi', 'titre' => 'Photographe d’événements', 'lien' => 'yao-photo', 'filiere' => 'Photographie', 'ecole' => 'Centre de formation', 'entreprise' => 'Studio photo', 'realisation' => 'Reportage de mariage', 'service' => 'Photos de mariage, portraits', 'temoin' => 'Nadia B.'],
    ];

    /** @return array<string,string> */
    public static function personne(): array
    {
        return array_map(static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES), self::PERSONNES[array_rand(self::PERSONNES)]);
    }
}
