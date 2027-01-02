<?php
// D-137 : les textes de l'interface suivent l'écran, 14 points au moins, sur tout le site (utilisateur et administrateur).

group('Textes de l\'interface : jamais sous 14 points, agrandis sur tablette (D-137)', function () {
    $typo = (string) file_get_contents(public_path('css/ph-typography.css'));
    ok(preg_match('/@media \(min-width:600px\) and \(max-width:1024px\)\{html\{font-size:clamp\(106\.25%/', $typo) === 1, 'tablette : toute l\'interface grandit');
    ok(str_contains($typo, ':where(button,input,select,textarea,optgroup,option,small){font-size:.875rem}'), 'bouton ou champ sans taille écrite : 14 points');
    $petits = [];
    $liste = array_merge(glob(public_path('css/*.css')) ?: [], glob(app_path('Legacy/*.php')) ?: [], glob(resource_path('views/{user,auth,public}/*.php'), GLOB_BRACE) ?: []);
    foreach ($liste as $f) {
        $n = basename($f);
        // maquettes dessinées de l'accueil, effets et aperçus de documents : ce ne sont pas des textes de l'interface
        if (preg_match('/^(accueil|mack|portfolio-effets|cv-studio-preview)|pdf/', $n)) {
            continue;
        }
        if (preg_match('/font-size\s*:\s*0?\.8(?:1\d*|[2-6]\d*)rem/', (string) file_get_contents($f))) {
            $petits[] = $n;
        }
    }
    eq($petits, [], 'aucune taille entre 13 et 14 points réintroduite');
    foreach (['cv-editor', 'portfolio-editor', 'lettre-editor'] as $v) {
        ok(substr_count((string) file_get_contents(resource_path("views/user/$v.php")), 'ph-taille-formulaires.css?v=') === 1, "$v : échelle commune des formulaires chargée");
    }
    // modèles de CV : dates, niveaux et étiquettes lisibles une fois imprimés ; adresse sur une ligne, aussi grande que la colonne le permet
    foreach (glob(resource_path('views/cv/templates/*.php')) ?: [] as $f) {
        ok(! preg_match('/font-size:\s*(?:calc\()?0?\.[56]\d*rem/', (string) file_get_contents($f)), basename($f) . ' : aucun texte sous .7rem');
    }
    $part = fn (string $v): float => preg_match('~100cqw/([\d.]+)~', cvLigne($v), $m) ? (float) $m[1] : 0.0;
    ok($part('linkedin.com/in/jeandupont') < 15, 'lettres étroites : le lien s\'écrit plus grand qu\'avant');
    ok($part('mmmmmmmmmm') > $part('iiiiiiiiii') * 2, 'largeur comptée lettre par lettre : « m » ne déborde pas');
    ok(! str_contains(cvLigne('a@b.fr'), '<wbr>'), 'adresse jamais coupée (D-095)');
});

group('Modèles de CV : le texte saisi garde ses minuscules (D-139)', function () {
    foreach (glob(resource_path('views/cv/templates/*.php')) ?: [] as $f) {
        $s = (string) file_get_contents($f);
        ok(! preg_match('/^\.(?:hd-name|tt|hd-n|hd-t|s-poste|s-name|mn-poste|mn-name|entry-meta|ex-t|h-name|lg-nm|ex-ttl)\{[^}]*text-transform:uppercase/m', $s), basename($f) . ' : nom, titre et postes affichés comme saisis');
        ok(str_contains($s, '<span style="text-transform:none">\'.htmlspecialchars($cfg[\'titles\'][$k],ENT_QUOTES'), basename($f) . ' : rubrique renommée affichée comme saisie, toujours protégée');
    }
});

group('Liens publics : contrôle toutes les 2 à 3 secondes (D-141)', function () {
    $s = (string) file_get_contents(base_path('app/Support/Legacy/ph_live.js'));
    ok(str_contains($s, 'return idle < 600000 ? 2000 : 3000;'), 'rythme : 2 s puis 3 s au plus');
    ok(str_contains($s, 'lastV === null || document.hidden) { schedule(); return; }'), 'onglet caché : aucune demande au serveur');
});
