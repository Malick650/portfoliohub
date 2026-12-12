<?php
/**
 * Banc d'essai « page publique d'un CV » : rend resources/views/cv/public.php (la VRAIE vue, avec cv-public.css et ph-buttons.css) SANS base de données.
 * Usage : php tests/cv-studio/e2e/render_cvpublic.php [scénario]
 *   scénario : visiteur (défaut : CV payé, visiteur) · proprietaire-impaye (propriétaire, CV non publié : bandeau + boutons de paiement)
 *              · visiteur-impaye (visiteur, CV non publié)
 */
$root = dirname(__DIR__, 3);
define('BASE_PATH', '');
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$sc = $argv[1] ?? 'visiteur';
$cvRow = [
    'id' => 1, 'prenom' => 'Awa', 'nom' => 'Diallo', 'titre_poste' => 'Développeuse web', 'email' => 'awa@example.com', 'telephone' => '+229 97 00 11 22',
    'profil_resume' => 'Développeuse web passionnée.', 'localisation' => 'Cotonou, Bénin', 'experiences' => [], 'formations' => [], 'competences' => [],
    'langues' => [], 'projets' => [], 'certifications' => [], 'interets' => [], 'references' => [], 'photo_path' => '',
];
$vars = [
    'cvRow' => $cvRow, 'templateView' => 'cv.templates.cvclassique', 'slug' => 'awa-diallo',
    'isOwner' => $sc === 'proprietaire-impaye', 'isPaid' => $sc === 'visiteur', 'isAdminViewer' => false, 'isAdminDisabled' => false, 'autoPrint' => false,
    'appDisplayName' => 'PortfolioHub', 'appTagline' => 'Votre vitrine professionnelle',
    'metaTitle' => 'Awa Diallo – CV en ligne', 'metaDescription' => 'Développeuse web', 'metaUrl' => 'https://portfoliohub.example/cv/awa-diallo',
    'cvPhotoFull' => '', 'wmDataUri' => '',
];
echo view('cv.public', $vars)->render();
