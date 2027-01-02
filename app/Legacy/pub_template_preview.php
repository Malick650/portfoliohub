<?php
// ============================================================
// template-preview.php — Prévisualisation d'un template portfolio
// ============================================================


$templateName = $_GET['template'] ?? 'marron';
// Normalisation : suppression des accents et mise en minuscules
// Nécessaire si le slug contient des caractères accentués ou encodés
$templateName = mb_strtolower(trim($templateName), 'UTF-8');
$templateName = \Illuminate\Support\Str::ascii($templateName);
$templateName = preg_replace('/[^a-z0-9_-]/', '-', $templateName);
$templateName = trim($templateName, '-') ?: 'marron';
$isDemo       = isset($_GET['demo']);

// Données de démonstration
// NB : les clés utilisées ici doivent correspondre exactement à celles produites
// par le formulaire réel (pages/utilisateur/portfolios.php + portfolio/save.php),
// sinon les sections correspondantes restent invisibles dans l'aperçu des modèles.
$demoData = [
    'prenom'        => 'Marie',
    'nom'           => 'Kouassi',
    'titre'         => 'Designer UI/UX & Développeuse Front-End',
    'bio'           => 'Passionnée par la création d\'interfaces élégantes et intuitives, je transforme les idées en expériences digitales mémorables. Forte de 5 ans d\'expérience, je combine design et code pour livrer des projets de haute qualité.',
    'email'         => 'marie.kouassi@email.com',
    'telephone'     => '+229 97 12 34 56',
    'whatsapp'      => '+229 97 12 34 56',
    'localisation'  => 'Cotonou, Bénin',
    'photo'         => 'uploads/demo/portfolio_demo_photo.svg',
    'nb_annees'     => 5,
    'nb_clients'    => 40,
    'nb_projets'    => 65,
    'stat_custom'   => '',
    'facebook'      => '#',
    'instagram'     => '#',
    'linkedin'      => '#',
    'github'        => '#',
    'expertises'    => [
        ['nom' => 'UI/UX Design',    'niveau' => 95, 'categorie' => 'design'],
        ['nom' => 'Figma',           'niveau' => 90, 'categorie' => 'design'],
        ['nom' => 'React.js',        'niveau' => 85, 'categorie' => 'dev'],
        ['nom' => 'JavaScript',      'niveau' => 88, 'categorie' => 'dev'],
        ['nom' => 'CSS/Sass',        'niveau' => 92, 'categorie' => 'dev'],
        ['nom' => 'Branding',        'niveau' => 80, 'categorie' => 'design'],
        ['nom' => 'Motion Design',   'niveau' => 75, 'categorie' => 'design'],
        ['nom' => 'Node.js',         'niveau' => 70, 'categorie' => 'dev'],
    ],
    'langues'       => [
        ['nom' => 'Français',  'niveau' => 'Natif'],
        ['nom' => 'Anglais',   'niveau' => 'Courant'],
        ['nom' => 'Fon',       'niveau' => 'Maternel'],
        ['nom' => 'Espagnol',  'niveau' => 'Intermédiaire'],
    ],
    'pourquoi_moi'  => [
        ['titre' => 'Livraison rapide',      'description' => 'Des délais respectés, du premier échange à la mise en ligne finale.'],
        ['titre' => 'Disponible 7j/7',       'description' => 'Une communication fluide et réactive tout au long du projet.'],
        ['titre' => 'Résultats garantis',    'description' => 'Un travail pensé pour convertir : design et performance vont de pair.'],
        ['titre' => 'Accompagnement continu','description' => 'Un suivi après livraison pour ajuster et faire évoluer le projet.'],
    ],
    'formations'    => [
        ['filiere' => 'Développement Web & Mobile', 'ecole' => 'UNSTIM',                 'annee' => '2020–2023', 'diplome' => 'Licence Professionnelle', 'diplome_image' => 'uploads/demo/demo_diploma.svg'],
        ['filiere' => 'UI/UX Design',                'ecole' => 'Formation en ligne (OpenClassrooms)', 'annee' => '2023', 'diplome' => 'Certificat', 'diplome_image' => 'uploads/demo/demo_diploma.svg'],
    ],
    'experiences'   => [
        ['lieu' => 'Afrotech Studio', 'date_debut' => '2022-01-01', 'date_fin' => '', 'duree' => '2022 – Présent', 'attestation' => 'Oui', 'attestation_image' => 'uploads/demo/demo_certificate.svg', 'description' => 'Direction artistique et développement front-end des projets clients.'],
        ['lieu' => 'Digital Wave',    'date_debut' => '2020-03-01', 'date_fin' => '2022-01-01', 'duree' => '2020 – 2022', 'attestation' => 'Oui', 'attestation_image' => 'uploads/demo/demo_certificate.svg', 'description' => 'Conception d\'interfaces pour applications web et mobile.'],
        ['lieu' => 'Créa Agency',     'date_debut' => '2019-01-01', 'date_fin' => '2020-01-01', 'duree' => '2019 – 2020', 'attestation' => 'Non', 'description' => 'Support design et intégration HTML/CSS.'],
    ],
    'projets'       => [
        [
            'titre'       => 'App E-Commerce Luxe',
            'description' => 'Refonte complète d\'une boutique en ligne haut de gamme avec une expérience utilisateur premium.',
            'photos'      => ['img/demo-projets/boutique-1.svg', 'img/demo-projets/boutique-2.svg', 'img/demo-projets/boutique-3.svg', 'img/demo-projets/boutique-4.svg', 'img/demo-projets/boutique-5.svg'],
            'lien_projet'        => '#',
            'tags'        => ['UI Design', 'React', 'Figma'],
        ],
        [
            'titre'       => 'Dashboard Analytics',
            'description' => 'Tableau de bord de visualisation de données pour une fintech africaine.',
            'photos'      => ['img/demo-projets/tableau-1.svg', 'img/demo-projets/tableau-2.svg', 'img/demo-projets/tableau-3.svg'],
            'lien_projet'        => '#',
            'tags'        => ['UX', 'Data Viz', 'Vue.js'],
        ],
        [
            'titre'       => 'Identité Visuelle',
            'description' => 'Création de l\'identité visuelle complète pour une startup tech de Dakar.',
            'photos'      => ['img/demo-projets/identite-1.svg', 'img/demo-projets/identite-2.svg', 'img/demo-projets/identite-3.svg', 'img/demo-projets/identite-4.svg'],
            'lien_projet'        => '#',
            'tags'        => ['Branding', 'Figma', 'Illustration'],
        ],
        [
            'titre'       => 'Application Mobile',
            'description' => 'Application de livraison de repas pour le marché ouest-africain.',
            'photos'      => ['img/demo-projets/livraison-1.svg', 'img/demo-projets/livraison-2.svg'],
            'lien_projet'        => '#',
            'tags'        => ['Mobile', 'UI/UX', 'Prototype'],
        ],
    ],
    'services'      => [
        ['titre' => 'Design UI/UX',        'description' => 'Conception d\'interfaces web et mobile centrées utilisateur, de la maquette au prototype interactif.'],
        ['titre' => 'Intégration Front-End','description' => 'Développement de sites et applications rapides, responsives et accessibles.'],
        ['titre' => 'Identité visuelle',   'description' => 'Création de logo, charte graphique et supports de marque cohérents.'],
    ],
    'formations_proposees' => [
        ['titre' => 'Initiation Figma',            'description' => 'Apprenez les bases du design d\'interface avec Figma en 4 semaines.', 'prix' => '25 000 FCFA', 'lien' => '#', 'image_path' => 'uploads/demo/demo_formation1.jpg'],
        ['titre' => 'Parcours UI/UX complet',      'description' => 'De la recherche utilisateur au prototype final, un accompagnement pas à pas.', 'prix' => '80 000 FCFA', 'lien' => '#', 'image_path' => 'uploads/demo/demo_formation2.jpg'],
    ],
    'temoignages'   => [
        [
            'nom'   => 'Jean Ahouansou',
            'poste' => 'Fondateur, Afrotech Studio',
            'note'  => 5,
            'texte' => 'Marie a totalement transformé notre interface. Un travail précis, livré dans les temps, avec une vraie écoute de nos besoins.',
            'photo' => 'uploads/demo/demo_client1.svg',
        ],
        [
            'nom'        => 'Larissa Codjo',
            'poste'      => 'Responsable produit, Digital Wave',
            'note'       => 5,
            'texte'      => 'Un accompagnement remarquable du début à la fin, je recommande vivement.',
            'photo'      => 'uploads/demo/demo_client2.svg',
            'video_path' => '',
            'lien_video' => '#',
        ],
    ],
    'faq'           => [
        ['question' => 'Quels sont vos délais de livraison ?',              'reponse' => 'En général entre 2 et 6 semaines selon la taille du projet, un planning précis est défini dès le départ.'],
        ['question' => 'Proposez-vous un accompagnement après livraison ?', 'reponse' => 'Oui, chaque projet inclut une période de suivi pour les ajustements et questions éventuelles.'],
        ['question' => 'Comment se déroule le paiement ?',                 'reponse' => 'Un acompte au démarrage, puis le solde à la livraison finale, avec un reçu pour chaque paiement.'],
    ],
    'reseaux'       => [
        ['reseau' => 'linkedin', 'lien' => '#'],
        ['reseau' => 'github',   'lien' => '#'],
        ['reseau' => 'behance',  'lien' => '#'],
        ['reseau' => 'twitter',  'lien' => '#'],
    ],
];

// ── Aperçu EN DIRECT : utilise ce que l'utilisateur a réellement saisi
// dans le formulaire (pages/utilisateur/portfolios.php), envoyé en POST
// au clic sur un modèle, AVANT même l'enregistrement du portfolio.
// Ceci permet de voir immédiatement le rendu réel (textes ET images)
// dans le modèle choisi, plutôt que des données de démonstration figées.
$isLive = isset($_GET['live']);
if ($isLive) {
    $rawLive  = $_POST['form_data'] ?? '';
    $liveData = $rawLive ? json_decode($rawLive, true) : null;

    if (is_array($liveData)) {
        $currentUserId = (int)($_SESSION['user_id'] ?? 0);

        // Photo de profil : encore en base64 côté formulaire tant que le
        // portfolio n'a pas été enregistré. On l'écrit temporairement sur
        // disque afin que les templates (qui attendent un chemin relatif
        // dans 'photo_path') puissent l'afficher normalement.
        if (!empty($liveData['photo_data'])) {
            $photoData = $liveData['photo_data'];
            if (strpos($photoData, 'data:image') === 0) {
                $tmpDir = public_path('uploads/tmp_preview') . '/' . $currentUserId . '/';
                if (!is_dir($tmpDir)) @mkdir($tmpDir, 0775, true);
                $ext = 'jpg';
                if (preg_match('/data:image\/(\w+);/', $photoData, $m)) {
                    $rawExt = strtolower($m[1]);
                    $ext = ($rawExt === 'jpeg') ? 'jpg' : $rawExt;
                    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) $ext = 'jpg';
                }
                $bytes = base64_decode(preg_replace('/^data:image\/\w+;base64,/', '', $photoData));
                if ($bytes && is_dir($tmpDir) && is_writable($tmpDir)) {
                    $fileName = 'live_photo.' . $ext;
                    if (@file_put_contents($tmpDir . $fileName, $bytes) !== false) {
                        $liveData['photo_path'] = 'uploads/tmp_preview/' . $currentUserId . '/' . $fileName . '?t=' . time();
                        ph_header('X-PH-Photo: ' . $liveData['photo_path']);   // la photo n'est envoyée qu'une fois (D-119)
                    }
                }
            } elseif (strpos($photoData, 'uploads/') === 0) {
                // Photo déjà uploadée (portfolio existant en cours de modification)
                $liveData['photo_path'] = $photoData;
            }
            unset($liveData['photo_data']);
        }

        // Formations : les images de diplôme sont déjà uploadées immédiatement
        // (ajax) dès la sélection du fichier — on aligne juste le nom de clé
        // sur celui attendu par les modèles ('diplome_image').
        if (!empty($liveData['formations']) && is_array($liveData['formations'])) {
            foreach ($liveData['formations'] as &$liveForm) {
                if (!empty($liveForm['diplome_data'])) $liveForm['diplome_image'] = $liveForm['diplome_data'];
                unset($liveForm['diplome_data']);
            }
            unset($liveForm);
        }

        // Expériences : image d'attestation déjà uploadée → même principe.
        if (!empty($liveData['experiences']) && is_array($liveData['experiences'])) {
            foreach ($liveData['experiences'] as &$liveExp) {
                if (!empty($liveExp['attestation_data'])) $liveExp['attestation_image'] = $liveExp['attestation_data'];
                unset($liveExp['attestation_data']);
            }
            unset($liveExp);
        }

        $demoData = array_merge($demoData, \App\Support\LienSur::nettoyer($liveData));
    }
}

// Variables pour le template
// On fusionne les métadonnées + les données complètes dans $portfolio
// pour que les templates de pages/utilisateur/templates/ fonctionnent correctement

// Alias de compatibilité : les templates utilisateur utilisent 'competences'
// mais les données de démo utilisent 'expertises'
if (!isset($demoData['competences']) && isset($demoData['expertises'])) {
    $demoData['competences'] = $demoData['expertises'];
}
// Alias photo / photo_path : tous les modèles de pages/utilisateur/templates/
// lisent $portfolio['photo_path'], alors que la clé de démo est 'photo'.
if (empty($demoData['photo_path']) && !empty($demoData['photo'])) {
    $demoData['photo_path'] = $demoData['photo'];
}
if (empty($demoData['photo']) && !empty($demoData['photo_path'])) {
    $demoData['photo'] = $demoData['photo_path'];
}
// Champs supplémentaires attendus par certains templates (filet de sécurité
// si un portfolio réel fusionné plus haut ne les contient pas du tout)
if (!isset($demoData['services']))             $demoData['services']             = [];
if (!isset($demoData['formations']))           $demoData['formations']           = [];
if (!isset($demoData['formations_proposees'])) $demoData['formations_proposees'] = [];
if (!isset($demoData['pourquoi_moi']))         $demoData['pourquoi_moi']         = [];
if (!isset($demoData['temoignages']))          $demoData['temoignages']          = [];
if (!isset($demoData['faq']))                  $demoData['faq']                  = [];

$portfolio     = array_merge($demoData, [
    'id'    => 0,
    'slug'  => 'demo',
    'title' => $demoData['nom'] . ' ' . $demoData['prenom'],
]);
$portfolioData = $demoData;
$data          = $demoData;
$user_name     = $demoData['nom'] . ' ' . $demoData['prenom'];
$user_email    = $demoData['email'];
$user_avatar   = $demoData['photo'];
$template_slug = $templateName;
$base_path     = BASE_PATH;
$uploads_url   = BASE_PATH . '/uploads/';

// Charger le template
// Priorité 1 : pages/utilisateur/templates/{slug}.php  (structure principale)
// Priorité 2 : pages/templates/{slug}/template.php     (ancienne structure)
// Fallback   : marron (si aucun fichier trouvé)
$__view = \App\Services\Portfolio\TemplateResolver::portfolioView($templateName . '.php', $templateName);
$templateFile = view()->getFinder()->find($__view); // modèle résolu dans resources/views/portfolio/templates (repli : marron)
if (!file_exists($templateFile)) {
    ph_status(404);
    echo '<p>Template introuvable.</p>';
    ph_exit();
}

// Personnalisation (titres de sections / titres de groupe) : même traitement que la page publique
$pfCustom = pfPrepareCustom($portfolio, $data, $demoData, $portfolioData);
$pfCustom['modele'] = basename($templateFile, '.php');
ob_start();
require $templateFile;
$pfHtml = pfApplyCustomization(ob_get_clean(), $pfCustom);
// D-149 : ce que l'utilisateur a saisi porte le filigrane tant que ce portfolio n'est pas débloqué dans ce modèle (la démonstration, jamais).
if ($isLive) {
    $pfActeur = request()->user();
    if (! $pfActeur || ! \App\Services\Billing\Deblocage::portfolio($pfActeur, (int) ($_POST['portfolio_id'] ?? 0), $pfCustom['modele'])) {
        $pfHtml = \App\Support\Filigrane::poser($pfHtml);
    }
}
echo $pfHtml;
