<?php
$root = '/home/claude/work/portfoliohub-laravel';
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$payload = [
  'nom' => 'Diallo', 'prenom' => 'Awa', 'titre_poste' => 'Cheffe de projet digital', 'email' => 'awa.diallo@example.com', 'telephone' => '+229 01 96 00 00 00',
  'profil_resume' => '<p>Cheffe de projet avec huit ans de pratique.</p>', 'objectif_professionnel' => '',
  'experiences' => [
    ['poste' => 'Chauffeur camion', 'entreprise' => 'Medlog Transport', 'date_debut' => '2020', 'date_fin' => '', 'en_cours' => 1, 'description' => '<ul><li>Livraison express</li></ul>'],
    ['poste' => 'Chauffeur poids lourds', 'entreprise' => 'Chez un particulier', 'date_debut' => '2015', 'date_fin' => '2019', 'description' => '<ul><li>Transport huile</li><li>Securite routiere</li></ul>'],
  ],
  'formations' => [['diplome' => 'Licence informatique', 'etablissement' => 'Universite Abomey', 'date_debut' => '2010', 'date_fin' => '2013']],
  'competences' => [['nom' => 'Gestion de projet'], ['nom' => 'Agile']],
];
$row = App\Support\Cv\CvContent::attributes($payload);
$row += ['id' => 0, 'user_id' => 1, 'template_id' => 1, 'slug' => 'apercu', 'est_publie' => 1, 'photo_path' => null, 'section_config' => null, 'design_config' => null];
foreach ([$argv[1] ?? ''] as $f) { $f = $root . '/resources/views/cv/templates/' . $f . '.php';
    $n = basename($f, '.php');
    App\Support\Cv\CvRender::setStudio(true);
    try { $html = view("cv.templates.$n", ['cv' => $row])->render(); } catch (Throwable $e) { fwrite(STDERR, "$n: " . $e->getMessage() . "\n"); continue; }
    App\Support\Cv\CvRender::setStudio(false);
    file_put_contents("/tmp/e2e/$n.html", $html);
    echo $n, ' ', strlen($html), "\n";
}
