<?php

/** Images légères (D-081) et synchronisation entre appareils (D-082). */

use App\Http\Middleware\InjectLiveScript;
use App\Services\ImageLegere;

group('Images — version légère, envoi, chargement différé (D-081)', function () {
    $d = public_path('uploads/avatars');
    @mkdir($d, 0755, true);
    $nom = 'essai_' . bin2hex(random_bytes(6));
    $im = imagecreatetruecolor(1600, 800);
    imagefilledrectangle($im, 0, 0, 1599, 799, 0x1a3dff);
    imagejpeg($im, "$d/$nom.jpg", 95);
    imagealphablending($im, false);
    imagesavealpha($im, true);
    imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, 127));
    imagepng($im, "$d/$nom.png");
    try {
        $f = ImageLegere::chemin("avatars/$nom.jpg");
        ok($f && getimagesize($f)[2] === IMAGETYPE_WEBP && getimagesize($f)[0] === 480 && getimagesize($f)[1] === 240, 'photo de profil : WebP, 480 px, proportions gardées');
        ok(filesize("$d/$nom.jpg") > 0 && getimagesize("$d/$nom.jpg")[0] === 1600, "l'original n'est jamais modifié");
        $g = ImageLegere::chemin("avatars/$nom.png");
        ok($g && ((imagecolorat(imagecreatefromwebp($g), 5, 5) >> 24) & 127) > 100, 'la transparence est gardée');
        ImageLegere::supprimer("avatars/$nom.jpg");
        ok(! is_file($f), 'photo supprimée : sa version légère aussi');
        foreach (['../.env.jpg', 'avatars/../../x.png', 'avatars/absente.jpg', "avatars/$nom.php", '.cache/x.jpg'] as $u) {
            ok(ImageLegere::chemin($u) === null, "adresse refusée : $u");
        }
    } finally {
        foreach (["$d/$nom.jpg", "$d/$nom.png", public_path("mini/avatars/$nom.jpg.webp"), public_path("mini/avatars/$nom.png.webp")] as $x) {
            is_file($x) && unlink($x);
        }
    }
    $h = InjectLiveScript::imagesDifferees('<img src=1><img src=2><img src=3><img src=4><img loading="eager" src=5><script>var a="<img src=6>";</script><img src=7>');
    ok(substr_count($h, 'loading="lazy"') === 2 && str_contains($h, 'var a="<img src=6>"') && str_contains($h, '<img loading="eager" src=5>'), 'les 3 premières images tout de suite, les autres au défilement, scripts intacts');
    $ht = (string) file_get_contents(public_path('.htaccess'));
    ok(str_contains($ht, 'mini/$1.webp') && strpos($ht, 'mini/$1.webp') < strpos($ht, 'Send Requests To Front Controller'), 'le serveur web donne la version légère sans passer par PHP');
});

group('Direct — deux appareils, toutes les pages (D-082)', function () {
    $js = (string) file_get_contents(app_path('Support/Legacy/ph_live.js'));
    ok(str_contains($js, 'remplacer(r.doc)') && str_contains($js, "'lettre'"), 'lien public supprimé : message à la place du contenu, sans rechargement');
    // D-120 : modèle suivi à part (page entière remplacée), visite comptée une seule fois
    ok(str_contains((string) file_get_contents(app_path('Legacy/pub_api_live_version.php')), "'m' => substr(md5("), 'lien public : modèle affiché suivi à part');
    foreach (['PublicPortfolioController', 'PublicCvController'] as $c) {
        ok(str_contains((string) file_get_contents(app_path("Http/Controllers/$c.php")), '&& ! $request->has(\'direct\')'), "$c : page remplacée en direct, visite non recomptée");
    }
    $live = (string) file_get_contents(app_path('Http/Controllers/User/LiveController.php'));
    ok(str_contains($live, "case 'lettres'") && str_contains($live, "'c.user_id' => \$uid"), 'lettres et documents partagés suivis en direct');
    foreach (App\Http\Controllers\Admin\AdminLiveController::PAGES as $p => [$droit, $tables]) {
        ok(preg_match("#'" . $p . "': \\[#", (string) file_get_contents(public_path('js/ph-admin-live.js'))) === 1, "administration : $p suivie en direct");
        ok(str_contains((string) file_get_contents(base_path('routes/admin_legacy.php')), 'can.admin:' . $droit), "administration : $p exige un droit existant ($droit)");
    }
    foreach (['cv-studio/studio.list.js' => 'data-cv-id', 'portfolio-list.js' => 'data-pf-id', 'letter/letter-list.js' => 'data-lt-id'] as $f => $a) {
        $t = (string) file_get_contents(public_path('js/' . $f));
        ok(str_contains($t, "[$a=") && str_contains($t, "c.style.display = ''"), "$f : disparaît au clic, revient si le serveur refuse");
    }
});
