<?php
/**
 * Banc d'essai « lettres » : rend une lettre d'exemple avec le VRAI moteur (App\Support\Letter\LetterTemplates), sans base de données.
 *
 * Usage : php tests/cv-studio/e2e/render_letter.php [modèle] [scénario] [langue]
 *   modèle   : chrono · professionnel · elegant · circulaire · moderne · luxe · classique · minimal · bandeau
 *   [4] preview | thumb (vignette) · [5] design en JSON (ex. {"lh":1.8,"margin":"l"})
 *   scénario : complet (défaut) · vide (aperçu avec repères grisés) · long (2 pages) · xss (texte hostile)
 */
$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Support\Letter\LetterContent;
use App\Support\Letter\LetterTemplates;

$tpl = $argv[1] ?? 'chrono';
$scn = $argv[2] ?? 'complet';
$lang = $argv[3] ?? 'fr';
$c = LetterContent::defaults($lang);
if ($scn !== 'vide') {
    $c['sender'] = ['prenom' => 'Awa', 'nom' => 'Koné', 'poste' => 'Développeuse web', 'poste_titre' => '1', 'photo' => 'uploads/sample-avatar.png', 'adresse' => '12 rue des Cocotiers', 'cp' => '01 BP 4521', 'ville' => 'Cotonou', 'email' => 'awa.kone@exemple.com', 'telephone' => '+229 97 00 11 22'];
    $c['recipient'] = ['entreprise' => 'Banque Atlantique Bénin', 'nom' => 'Mme Aïcha Dossou', 'fonction' => 'Responsable des ressources humaines', 'adresse' => 'Avenue Jean-Paul II', 'cp' => '01 BP 1234', 'ville' => 'Cotonou'];
    $c['lieu'] = 'Cotonou';
    $c['date'] = '2026-12-07';
    $c['objet'] = 'Candidature au poste de développeuse web';
    $para = "Passionnée par la création d'applications web fiables, je souhaite aujourd'hui rejoindre votre équipe technique. Mon parcours en développement full-stack m'a permis de livrer plusieurs plateformes utilisées au quotidien par des milliers de personnes.";
    $c['body'] = $scn === 'long' ? implode("\n\n", array_fill(0, 9, $para)) : $para . "\n\nAu sein de ma dernière mission, j'ai conduit la refonte d'un portail interne : réduction de moitié des temps de chargement, tests automatisés et documentation destinée aux nouveaux arrivants.\n\nJe serais heureuse de vous exposer ma motivation lors d'un entretien.";
    $c['signature']['text'] = 'Awa Koné';
    $c['pj'] = 'CV';
}
if ($scn === 'xss') {
    $c['sender']['nom'] = '<img src=x onerror=window.__xss=1>Awa';
    $c['sender']['photo'] = 'https://evil.example/x.png';
    $c['objet'] = '"><script>window.__xss=2</script>';
    $c['body'] = "<b onmouseover=window.__xss=3>Texte</b>\n\n&lt;script&gt;window.__xss=4&lt;/script&gt;";
}
$design = json_decode((string) ($argv[5] ?? '{}'), true) ?: [];
echo LetterTemplates::render($c, $tpl, $design, $lang, ['preview' => $scn === 'vide' || ($argv[4] ?? '') === 'preview', 'thumb' => ($argv[4] ?? '') === 'thumb', 'base' => 'http://localhost:8791']);
