<?php
/**
 * Banc d'essai : rend UN modèle de CV avec une situation matrimoniale donnée (clé de la liste ou texte libre « Autre »).
 * Usage : php render_sm.php <modèle> <situation>   → HTML du CV sur la sortie standard (un modèle par processus :
 * certains modèles partagent des noms de fonctions et ne peuvent pas être chargés ensemble).
 */
$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$tpl = preg_replace('/[^a-z]/', '', (string) ($argv[1] ?? 'cvclassique'));
$row = App\Support\Cv\CvContent::attributes([
    'prenom' => 'Awa', 'nom' => 'Diallo', 'titre_poste' => 'Cheffe de projet', 'email' => 'awa@example.com',
    'genre' => 'femme', 'nationalite' => 'Béninoise', 'lieu_naissance' => 'Cotonou', 'date_naissance' => '1990-04-02',
    'situation_matrimoniale' => $argv[2] ?? '',
]);
// Valeur brute éventuellement hostile : on la glisse AUSSI telle quelle (sans le nettoyage du serveur) pour prouver
// que les modèles échappent eux-mêmes ce qu'ils affichent.
if (($argv[3] ?? '') === 'raw') {
    $row['situation_matrimoniale'] = (string) ($argv[2] ?? '');
}
$row += ['id' => 0, 'user_id' => 1, 'template_id' => 1, 'slug' => 'apercu', 'est_publie' => 1, 'photo_path' => null, 'section_config' => null, 'design_config' => null];
echo view("cv.templates.$tpl", ['cv' => $row])->render();
