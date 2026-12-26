<?php
/**
 * Lettres : quatre modèles ajoutés le 20/12/2026 (Vertical, Horizontal, Informel, Metro), proposés avec Chrono.
 * Rendu réel de LetterTemplates (aucune base). Chargé par tests/cv-studio/run.php.
 */

use App\Support\Letter\LetterContent;
use App\Support\Letter\LetterTemplates;

group('Lettres — quatre nouveaux modèles (Vertical, Horizontal, Informel, Metro)', function () {
    $root = dirname(__DIR__, 2);
    $nouveaux = ['vertical', 'horizontal', 'informel', 'metro'];
    ok(array_diff(array_merge(['chrono'], $nouveaux), array_keys(LetterTemplates::offered())) === [], 'sélecteur : Chrono et les quatre nouveaux modèles proposés');
    eq(array_keys(LetterTemplates::offered()), array_keys(LetterTemplates::TEMPLATES), 'offered() : tous les modèles tant que l\'administrateur n\'en désactive aucun');
    ok(array_key_exists('luxe', LetterTemplates::offered('luxe')), 'une lettre au modèle Luxe garde son modèle dans le sélecteur');

    $c = LetterTemplates::sample('fr');
    $c['sender']['email'] = 'awa.kone@exemple.com';
    $c['sender']['photo'] = 'uploads/cv/1/photo.jpg';
    foreach ($nouveaux as $k) {
        $t = LetterTemplates::TEMPLATES[$k] ?? null;
        ok(is_array($t) && preg_match('/^#[0-9a-f]{6}$/', $t['accent']) === 1 && isset(LetterTemplates::fonts()[$t['font']]), "$k : couleur et police par défaut valides");
        ok(is_file($root . '/resources/views/letter/templates/' . $k . '.php'), "$k : page du modèle présente");
        $h = LetterTemplates::render($c, $k, [], 'fr', ['base' => '/app']);
        ok(str_contains($h, 'class="lt lt-' . $k . '"') && str_contains($h, 'Camille Laurent') && str_contains($h, 'Atelier Horizon') && str_contains($h, 'class="lt-body"'),
            "$k : nom, destinataire et texte rendus");
        ok(str_contains($h, '--accent:' . $t['accent'] . ';'), "$k : couleur du modèle sans personnalisation");
        ok(str_contains($h, 'awa.kone<wbr>@exemple.com'), "$k : adresse e-mail coupable avant « @ » seulement");
        ok(str_contains($h, '/app/uploads/cv/1/photo.jpg'), "$k : photo affichée quand elle existe");
        $sans = $c;
        $sans['sender']['photo'] = '';
        ok(! str_contains(LetterTemplates::render($sans, $k, [], 'fr', []), 'class="lt-photo'), "$k : aucun cadre de photo vide");
        $perso = LetterTemplates::render($c, $k, ['accent' => '#0f766e'], 'fr', []);
        ok(str_contains($perso, '--accent:#0f766e;'), "$k : couleur choisie par l'utilisateur respectée");
    }
    // Libellés de la fiche dans la langue de la lettre.
    foreach (['fr' => 'Informations personnelles', 'en' => 'Personal details', 'es' => 'Datos personales', 'de' => 'Persönliche Daten', 'pt' => 'Dados pessoais', 'it' => 'Dati personali'] as $l => $titre) {
        $h = LetterTemplates::render(LetterContent::normalize($c, $l), 'horizontal', [], $l, []);
        ok(str_contains($h, $titre), "horizontal en « $l » : « $titre »");
    }
    $h = LetterTemplates::render($c, 'informel', [], 'en', []);
    ok(str_contains($h, '>Email address<') && str_contains($h, '>Phone<'), 'informel en anglais : libellés traduits');
    // Texte hostile : échappé dans les nouvelles pages aussi.
    $x = $c;
    $x['sender']['nom'] = '<img src=x onerror=alert(1)>';
    $x['sender']['adresse'] = '"><script>alert(2)</script>';
    foreach ($nouveaux as $k) {
        $h = LetterTemplates::render($x, $k, ['accent' => 'red;}</style><script>alert(3)</script>'], 'fr', ['preview' => true]);
        ok(! str_contains($h, '<img src=x') && ! str_contains($h, '<script>alert') && substr_count($h, '<script>') === 1, "$k : texte et couleur hostiles neutralisés");
    }
});
