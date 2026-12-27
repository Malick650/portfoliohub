<?php
/**
 * Une seule police sur tout le site : Inter (demande du 27/12/2026, D-105). Les modèles de CV, de lettres et de portfolios gardent
 * les leurs : c'est l'utilisateur qui les choisit. Chargé par run.php ; seul : php tests/cv-studio/run.php police
 */
group('Une seule police : Inter partout (D-105)', function () {
    $r = dirname(__DIR__, 2);
    $anciens = 'Nunito|DM Sans|Syne|Instrument Serif';                    // alias d'Inter, si la page charge ph-typography.css
    $faux = [];
    $sansFeuille = [];
    foreach (['app/Legacy', 'resources/views', 'public/css', 'public/js'] as $d) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$r/$d", FilesystemIterator::SKIP_DOTS)) as $x) {
            $f = str_replace('\\', '/', substr((string) $x, strlen($r) + 1));
            if (! preg_match('/\.(php|css|js)$/', $f) || preg_match('#/templates/|/lib/|/letter/|/emails/|ph-react|polices\.css|/ecrans?[/.]|admin_templates_|admin_api_admin_templates|admin_ocean|ph-pdf#', $f)) {
                continue;
            }
            $c = (string) file_get_contents((string) $x);
            $c = preg_replace('/@font-face\s*\{[^}]*\}/', '', $c);
            preg_match_all('/(?<![\w-])font(?:-family)?:\s*([^;}"`]{3,160})/', $c, $m);
            foreach ($m[1] as $v) {
                if (preg_match('/\b(serif|sans-serif|monospace|system-ui)\b/', $v) && ! preg_match("/Inter|--ph-font|--font-|$anciens/", $v)) {
                    $faux[] = "$f : $v";
                }
            }
            if (preg_match("/font(-family)?:[^;}]*($anciens)/", $c) && str_contains($c, '<html') && ! preg_match('/ph-typography|layouts/', $c)) {
                $sansFeuille[] = $f;
            }
        }
    }
    ok($faux === [], 'aucune autre police dans l\'interface' . ($faux ? ' : ' . implode(' | ', array_slice($faux, 0, 40)) : ''));
    ok($sansFeuille === [], 'les pages chargent la police du site' . ($sansFeuille ? ' : ' . implode(', ', $sansFeuille) : ''));
});
