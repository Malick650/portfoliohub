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

group('Lettres — réglages des modèles : nom, formule, utilisations', function () {
    $root = dirname(__DIR__, 2);
    $b = \Illuminate\Support\Facades\DB::getSchemaBuilder();
    $crees = [];
    foreach (['settings' => ['setting_key', 'setting_value'], 'abonnements' => ['id', 'nom', 'prix', 'devise'], 'lettres' => ['id', 'template']] as $t => $cols) {
        if (! $b->hasTable($t)) {
            $crees[] = $t;
            $b->create($t, function ($x) use ($cols) { foreach ($cols as $c) { $c === 'id' ? $x->increments('id') : $x->text($c)->nullable(); } });
        }
        foreach ($cols as $c) {
            if (! $b->hasColumn($t, $c)) { $b->table($t, function ($x) use ($c) { $x->text($c)->nullable(); }); }   // table déjà créée, plus simple, par un autre groupe
        }
    }
    \Illuminate\Support\Facades\DB::beginTransaction();
    try {
        \Illuminate\Support\Facades\DB::table('settings')->whereIn('setting_key', ['lettre_templates_reglages', 'lettre_templates_actifs'])->delete();
        $plan = (int) \Illuminate\Support\Facades\DB::table('abonnements')->insertGetId(['nom' => 'Essai lettres', 'prix' => 5000, 'devise' => 'XOF']);
        ok(LetterTemplates::regler('luxe', ' <b>Prestige</b> ', 'Doré', $plan) && LetterTemplates::tous()['luxe']['name'] === 'Prestige' && LetterTemplates::tous()['luxe']['plan_nom'] === 'Essai lettres', 'nom et formule enregistrés, balises retirées');
        ok(! LetterTemplates::regler('luxe', '', '', null) && ! LetterTemplates::regler('inconnu', 'X', '', null) && ! LetterTemplates::regler('luxe', 'X', '', 999999), 'nom vide, modèle ou formule inconnus : refusés');
        $u = new \App\Models\User();
        $u->id = 987654;
        app()->instance(\App\Services\Billing\PlanService::class, new class extends \App\Services\Billing\PlanService {
            public float $p = 0;
            public function __construct() {}
            public function forUser($user): object { return (object) ['price' => $this->p]; }
        });
        ok(! in_array('luxe', LetterTemplates::accessibles($u), true) && isset(LetterTemplates::superieurs($u)['luxe']) && ! isset(LetterTemplates::offered(null, $u)['luxe']), 'formule gratuite : modèle payant montré à part, pas utilisable');
        ok(isset(LetterTemplates::offered('luxe', $u)['luxe']), 'une lettre déjà faite avec ce modèle le garde');
        app(\App\Services\Billing\PlanService::class)->p = 5000;
        ok(in_array('luxe', LetterTemplates::accessibles($u), true), 'formule au même prix : modèle utilisable');
        foreach (array_diff(array_keys(LetterTemplates::TEMPLATES), ['luxe', 'chrono']) as $k) { LetterTemplates::activer($k, false); }
        ok(! LetterTemplates::activer('chrono', false) && ! LetterTemplates::regler('chrono', 'Chrono', '', $plan), 'un modèle gratuit reste toujours actif');
        $avant = LetterTemplates::utilisations();
        $ligne = ['template' => 'metro'];
        foreach (['user_id' => 987654, 'langue' => 'fr'] as $c => $v) { if ($b->hasColumn('lettres', $c)) { $ligne[$c] = $v; } }
        \Illuminate\Support\Facades\DB::table('lettres')->insert([$ligne, ['template' => 'ancien-modele'] + $ligne]);
        $apres = LetterTemplates::utilisations();
        ok(($apres['metro'] ?? 0) === ($avant['metro'] ?? 0) + 1 && ($apres['chrono'] ?? 0) === ($avant['chrono'] ?? 0) + 1, 'chaque lettre enregistrée est comptée avec le modèle qui l\'affiche');
    } finally {
        \Illuminate\Support\Facades\DB::rollBack();
        app()->forgetInstance(\App\Services\Billing\PlanService::class);
        array_map(fn ($t) => $b->drop($t), $crees);   // les autres groupes créent leurs propres tables
    }
    $s = (string) file_get_contents($root . '/app/Services/Letter/LetterService.php');
    ok(substr_count($s, 'LetterTemplates::accessibles(') === 2, 'création et enregistrement vérifient la formule côté serveur');
    $v = (string) file_get_contents($root . '/app/Legacy/admin_cv_templates_preview.php');
    ok(str_contains($v, 'b.style.zoom=Math.min(1,w/W)'), 'aperçu d\'un modèle de CV : feuille à la largeur de l\'écran');
});
