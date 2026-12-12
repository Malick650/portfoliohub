<?php
/**
 * Banc d'essai « VRAI éditeur de CV » : rend resources/views/user/cv-editor.php (la vraie vue, avec son CSS et son formulaire) SANS base de données,
 * pour vérifier à l'écran ce que verra l'utilisateur sur téléphone et sur ordinateur (menu ⋮ des sections, titres collés, boutons pleine largeur…).
 * Les variables que le contrôleur fournirait en production reçoivent ici des valeurs d'exemple (aucun appel réseau, aucune écriture).
 * Les scripts du studio (public/js/cv-studio/*) sont servis par server.cjs ; les appels d'API échouent sans conséquence (pas de serveur d'API).
 * Usage : php tests/cv-studio/e2e/render_editor_real.php [?]   — sortie : la page HTML complète.
 */
$root = dirname(__DIR__, 3);
define('BASE_PATH', '');
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$_SERVER['REQUEST_URI'] = '/utilisateur/cv';
$__vars = [
    'cvId' => 1,
    'cvFormFrozen' => false,
    'cv_limit_reached' => false,
    'cvIsReadOnly' => false,
    'pfEstPublie' => false,
    'modif_limit_reached' => false,
    'nb_tentatives_modification' => 0,
    'pfPhotoUrl' => '',
    'pfNom' => 'Diallo',
    'pfPrenom' => 'Awa',
    'pfTitre' => 'Développeuse web',
    'pfDdn' => '',
    'pfLieuNaissance' => '',
    'pfNationalite' => '',
    'pfSituationMatrimoniale' => '',
    'pfLocalisation' => '',
    'pfEmail' => 'awa@example.com',
    'pfTelephone' => '+229 97 00 11 22',
    'pfWhatsapp' => '',
    'pfLinkedin' => '',
    'pfGithub' => '',
    'pfPortfolioUrl' => '',
    'pfProfil' => 'Profil texte.',
    'pfObjectif' => '',
    'cvTemplates' => array_map(static fn ($i, $slug, $nom) => ['id' => $i, 'nom' => $nom, 'slug' => $slug, 'file_path' => $slug, 'abonnement_nom' => 'Gratuit', 'abonnement_prix' => 0, 'ordre' => $i],
        [1, 2, 3, 4, 5, 6, 7], ['cvclassique', 'cvmoderne', 'cvnavy', 'cvgreen', 'cvtwocol', 'cvteal', 'cvorange'], ['Classique', 'Moderne', 'Marine', 'Vert', 'Deux colonnes', 'Sarcelle', 'Orange']),
    'user_plan_name' => 'Gratuit',
    'pfTemplateId' => 'cvclassique',
    'user_initials' => 'AK',
    'publicBaseUrl' => '',
    'pfSlug' => '',
    'userPortfolios' => [],
    'pfPhotoRelPath' => '',
    'pfPortfolioId' => '',
    'user_plan_prix' => '',
    'userCvTemplateIds' => [1, 2, 3, 4],
    'modifs_restantes' => [],
    'classiqueTemplateId' => '',
];
foreach ($__vars as $__k => $__v) { $$__k = $__v; }
include $root . '/resources/views/user/cv-editor.php';
