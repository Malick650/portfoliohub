<?php
/**
 * Portfolios de contrôle : tous les champs remplis avec des repères uniques, pour chaque modèle (base locale de test uniquement).
 *   php tests/cv-studio/e2e/portfolios_complets.php <user_id> <id=modèle,…>   écrit le SQL ; adresses /portfolio/plein-<modèle>
 */
$ph = 'data:image/svg+xml,';
$l = [
    'prenom' => 'Zprenom', 'nom' => 'Znom', 'titre' => 'Ztitre', 'localisation' => 'Zlieu', 'bio' => 'Zbio', 'nb_projets' => 71, 'nb_clients' => 72, 'nb_annees' => 73, 'stat_custom' => 'Zstat',
    'email' => 'zmail@exemple.test', 'whatsapp' => '+22902002002', 'telephone' => '+22901001001', 'facebook' => 'https://facebook.com/zfacebook', 'instagram' => 'https://instagram.com/zinstagram', 'linkedin' => 'https://linkedin.com/in/zlinkedin',
    'competences' => [['nom' => 'Zcompetence']], 'langues' => [['nom' => 'Zlangue']], 'pourquoi_moi' => [['titre' => 'Zraison', 'description' => 'Zdescraison']],
    'services' => [['titre' => 'Zservice', 'description' => 'Zdescservice']], 'formations' => [['filiere' => 'Zfiliere', 'ecole' => 'Zecole', 'annee' => '2014', 'diplome' => 'Zdiplome']],
    'experiences' => [['lieu' => 'Zemployeur', 'date_debut' => '2017-01-01', 'date_fin' => '2019-01-01', 'duree' => '2 ans', 'attestation' => 'Oui']],
    'projets' => [['type' => 'titre', 'titre' => 'Zgroupe', 'texte' => 'Ztextegroupe'], ['titre' => 'Zprojet', 'description' => 'Zdescprojet', 'lien_video' => '', 'lien_projet' => 'https://zprojet.test', 'photos' => [], 'video_path' => '']],
    'formations_proposees' => [['titre' => 'Zoffre', 'description' => 'Zdescoffre', 'prix' => '15 500 F', 'lien' => 'https://zoffre.test']],
    'temoignages' => [['nom' => 'Ztemoin', 'poste' => 'Zpostetemoin', 'note' => '4', 'texte' => 'Zavis', 'lien_video' => '', 'video_path' => '', 'photo' => '']],
    'faq' => [['question' => 'Zquestion', 'reponse' => 'Zreponse']],
];
$h = fn ($v) => "X'" . bin2hex(is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (string) $v) . "'";
echo "DELETE FROM portfolios WHERE slug LIKE 'plein-%';\n";
foreach (explode(',', $argv[2] ?? '7,8,9,10,11,12,15,16,17') as $t) {
    $r = $l + ['user_id' => (int) $argv[1], 'template_id' => (int) $t, 'slug' => "plein-$t", 'est_publie' => 1];
    echo 'INSERT INTO portfolios (' . implode(',', array_keys($r)) . ') VALUES (' . implode(',', array_map($h, $r)) . ");\n";
}
