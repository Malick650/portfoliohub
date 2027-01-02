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
            if (! preg_match('/\.(php|css|js)$/', $f) || preg_match('#/templates/|/lib/|/letter/|/emails/|ph-react|/polices\.css|/ecrans?[/.]|admin_templates_|admin_api_admin_templates|admin_ocean|ph-pdf#', $f)) {
                continue;
            }
            $c = (string) file_get_contents((string) $x);
            $c = preg_replace('/@font-face\s*\{[^}]*\}/', '', $c);
            $c = $f === 'public/css/ph-guide.css' ? preg_replace('/^\.wd[-{ ].*$/m', '', $c) : $c;   // aperçus des fichiers Word : la police du document (D-125)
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

group('Taille des textes selon l\'écran (D-106)', function () {
    $r = dirname(__DIR__, 2);
    // Boutons, marges et fenêtres suivent aussi l'écran (D-147)
    $prop = '/(?<![\w-])(padding|gap|min-height|max-width|height|width|font-size|border-radius)\s*:\s*[^;{}"<>]*?(?<![\w.#-])(\d*\.?\d+)px/';
    foreach (['public/css/ph-buttons.css', 'public/css/ph-popups.css', 'public/css/ph-checkout.css', 'public/css/ph-filtres.css'] as $f) {
        $css = preg_replace('~/\*.*?\*/|@media[^{]*~s', '', (string) file_get_contents("$r/$f"));
        preg_match_all($prop, $css, $m);
        $fixes = array_filter($m[2], fn ($n) => (float) $n > 1 && (float) $n < 900);
        ok(count($fixes) <= 2, "$f : boutons, marges et fenêtres en rem, ils suivent l'écran" . ($fixes ? ' (' . implode(', ', array_slice($fixes, 0, 5)) . ')' : ''));
    }
    $t = (string) file_get_contents("$r/public/css/ph-typography.css");
    ok(preg_match('/html\{font-size:clamp\(100%,[^)]*vw,200%\)\}/', $t) === 1 && preg_match('/max-width:599\.98px\)\{html\{font-size:clamp\(100%,[^)]*vw,112\.5%\)/', $t) === 1, 'la taille de base grandit avec l\'écran, sans jamais passer sous celle du navigateur');
    $petits = [];
    foreach (['app/Legacy', 'resources/views', 'public/css', 'public/js'] as $d) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$r/$d", FilesystemIterator::SKIP_DOTS)) as $x) {
            $f = str_replace('\\', '/', substr((string) $x, strlen($r) + 1));
            if (! preg_match('/\.(php|css|js)$/', $f) || preg_match('#/templates/|/lib/|ph-react|/letter/|/ecrans?[/.]|/emails/|ph-pdf|/polices\.css|cv-studio-preview|models/|accueil-(maquette|demos)|_preview\.php|cv/public|ph-soldes#', $f)) {
                continue;
            }
            preg_match_all('/(?<![\w-])font-size:\s*(\d*\.?\d+)(px|rem)\b/', (string) file_get_contents((string) $x), $m, PREG_SET_ORDER);
            foreach ($m as [$tout, $v, $u]) {
                $px = (float) $v * ($u === 'rem' ? 16 : 1);
                if ($px > 0 && $px < 12) {
                    $petits[] = "$f $tout";
                }
            }
        }
    }
    ok($petits === [], 'aucun texte de l\'interface sous 12 points' . ($petits ? ' : ' . implode(' | ', array_slice($petits, 0, 20)) : ''));
    $p = (string) file_get_contents("$r/app/Legacy/pub__footer_public.php");
    ok(substr_count($p, '<details class="ph-pied-g" open>') === 1 && str_contains($p, "matchMedia('(max-width:760px)')"), 'pied de page : rubriques à ouvrir sur téléphone, ouvertes sans script');
});
