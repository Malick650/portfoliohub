<?php
/**
 * Rend UN modèle de CV avec une configuration de sections donnée et écrit le HTML sur la sortie standard.
 *   php tests/cv-studio/e2e/render_cfg.php <modèle> '<json section_config>' [studio]
 * Un modèle déclare des fonctions globales : on ne peut en rendre qu'UN par processus (d'où ce script séparé).
 */
$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$tpl = $argv[1] ?? 'cvclassique';
// Un JSON peut aussi arriver encodé en base64 et préfixé « b64: » : sous Windows, escapeshellarg() remplace les guillemets
// par des espaces et abîmerait un JSON brut (docs/ETAT_ACTUEL.md, P-16). Le JSON brut reste accepté (banc navigateur).
$arg = static fn (int $i): string => str_starts_with((string) ($argv[$i] ?? ''), 'b64:') ? (string) base64_decode(substr($argv[$i], 4)) : (string) ($argv[$i] ?? 'null');
$cfg = json_decode($arg(2), true);
$payload = [
    'nom' => 'Diallo', 'prenom' => 'Awa', 'titre_poste' => 'Cheffe de projet', 'email' => 'a@example.com', 'telephone' => '+229 01',
    'profil_resume' => '<p>Profil texte.</p>',
    'date_naissance' => '1990-05-12', 'lieu_naissance' => 'Cotonou', 'nationalite' => 'Béninoise',   // bandeau « Naissance / Lieu / Nationalité » (hors section)
    'experiences' => [
        ['poste' => 'Chauffeur camion', 'entreprise' => 'Medlog', 'date_debut' => '2020', 'date_fin' => '', 'en_cours' => 1, 'description' => '<ul><li>Livraison</li></ul>'],
        ['poste' => 'Chauffeur PL', 'entreprise' => 'Medlog', 'date_debut' => '2015', 'date_fin' => '2019', 'description' => ''],
    ],
    'formations' => [['diplome' => 'Licence', 'etablissement' => 'Université', 'date_debut' => '2010', 'date_fin' => '2013']],
    'competences' => [['nom' => 'Gestion', 'niveau' => '5'], ['nom' => 'Agile', 'niveau' => '3']],
    'langues' => [['langue' => 'Français', 'niveau' => 'natif']],
    'references_pro' => [['nom' => 'M. Koffi', 'poste' => 'DG', 'entreprise' => 'ACME', 'telephone' => '0102']],
];
// 5e argument (facultatif) : valeurs saisies dans l'éditeur (JSON). Seules les clés connues du jeu d'essai sont reprises.
$over = json_decode($arg(4), true);
if (is_array($over)) {
    foreach (['nom', 'prenom', 'titre_poste', 'email', 'telephone', 'profil_resume'] as $k) {
        if (isset($over[$k]) && is_string($over[$k])) {
            $payload[$k] = mb_substr($over[$k], 0, 300);
        }
    }
}
$row = App\Support\Cv\CvContent::attributes($payload) + ['id' => 0, 'user_id' => 1, 'template_id' => 1, 'slug' => 'apercu', 'est_publie' => 1, 'photo_path' => null, 'design_config' => null];
$row['section_config'] = $cfg ? json_encode($cfg, JSON_UNESCAPED_UNICODE) : null;
App\Support\Cv\CvRender::setStudio(($argv[3] ?? '') === 'studio');
echo view("cv.templates.$tpl", ['cv' => $row])->render();
