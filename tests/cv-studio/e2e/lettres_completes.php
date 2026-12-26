<?php
/** Lettres de contrôle : tous les champs remplis avec des repères uniques, pour chaque modèle (emploi recherché, politesse et pièce jointe ne s'affichent plus : retirés à la demande de l'utilisateur). Écrit la liste des champs qui n'apparaissent pas (code 1). */
$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';
putenv('DB_CONNECTION=sqlite'); putenv('DB_DATABASE=:memory:');
$_ENV['DB_CONNECTION'] = $_SERVER['DB_CONNECTION'] = 'sqlite'; $_ENV['DB_DATABASE'] = $_SERVER['DB_DATABASE'] = ':memory:';
($app = require $root . '/bootstrap/app.php')->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Support\Letter\LetterContent;
use App\Support\Letter\LetterTemplates;

$c = LetterContent::normalize([
    'sender' => ['prenom' => 'Zprenom', 'nom' => 'Znom', 'poste' => 'Zmetier', 'poste_titre' => '1', 'adresse' => 'Zrue', 'cp' => 'Zcode', 'ville' => 'Zville', 'email' => 'zmail@exemple.test', 'telephone' => '+229 01001001'],
    'recipient' => ['entreprise' => 'Zentreprise', 'nom' => 'Zdestinataire', 'fonction' => 'Zfonction', 'adresse' => 'Zavenue', 'cp' => 'Zpostal', 'ville' => 'Zcite'],
    'lieu' => 'Zlieu', 'date' => '2026-12-20', 'objet' => 'Zobjet', 'salutation' => 'Zsalutation', 'body' => '<p>Zcorps <b>Zgras</b></p><ul><li>Zpuce</li></ul>', 'closing' => 'Zformule',
    'signature' => ['mode' => 'texte', 'text' => 'Zsignature', 'font' => 'dancing'], 'pj' => 'Zpiece',
]);
$bad = 0;
foreach (array_keys(LetterTemplates::TEMPLATES) as $k) {
    $html = LetterTemplates::render($c, $k, [], 'fr', []);
    $txt = mb_strtolower(html_entity_decode(strip_tags(preg_replace('~<(style|script)\b.*?</\1>~s', '', $html))));
    $abs = array_filter(['Zprenom', 'Znom', 'Zrue', 'Zcode', 'Zville', 'zmail@', '01001001', 'Zentreprise', 'Zdestinataire', 'Zfonction', 'Zavenue', 'Zpostal', 'Zcite', 'Zlieu', '20', '2026', 'Zobjet', 'Zsalutation', 'Zcorps', 'Zgras', 'Zpuce', 'Zsignature'], fn ($z) => ! str_contains($txt, mb_strtolower($z)));
    echo str_pad($k, 16), $abs ? 'manque : ' . implode(' ', $abs) : 'complet', "\n";
    $bad += count($abs);
}
exit($bad ? 1 : 0);
