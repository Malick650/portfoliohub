<?php
/**
 * En-tête unique des pages publiques (D-104) : accueil, modèles, recruteurs, guides, connexion, inscription, pages légales.
 * Une modification ici vaut partout. Style : public/css/ph-entete-public.css ; menu du téléphone : public/js/ph-entete-public.js.
 * À définir avant l'inclusion, au besoin : $peBandeau = false (pages centrées : pas de bandeau d'annonce).
 */
require_once app_path('Legacy/pub__liens_site.php');
$peBase = defined('BASE_PATH') ? BASE_PATH : '';
$peIci = trim(request()->path(), '/');
$peCo = isLoggedIn() && (int) (auth()->user()->is_guest ?? 0) !== 1;   // un visiteur sans compte (D-040) garde « Connexion » et « Commencer »
$peNom = htmlspecialchars(function_exists('getAppName') ? getAppName() : APP_NAME);
$peAnnonce = ($peBandeau ?? true) ? firstFreeAnnounceHtml() : '';
$peLiens = '';
foreach (ph_liens_menu() as [$peUrl, $peLib, $peCle]) {
    $peLiens .= '<li><a href="' . $peUrl . '"' . ($peCle === $peIci ? ' aria-current="page"' : '') . '>' . htmlspecialchars($peLib) . '</a></li>';
}
$peActions = $peCo
    ? '<a class="pe-b" href="' . $peBase . '/utilisateur/dashboard">Mes créations</a><a class="pe-b pe-b1" href="' . $peBase . '/utilisateur/dashboard">Tableau de bord</a>'
    : '<a class="pe-b" href="' . $peBase . '/login">Connexion</a><a class="pe-b pe-b1" href="' . $peBase . '/register">Commencer</a>';
?>
<link rel="stylesheet" href="<?= $peBase ?>/css/ph-entete-public.css?v=<?= (int) @filemtime(public_path('css/ph-entete-public.css')) ?>">
<?php if ($peAnnonce !== ''): ?><div class="pe-annonce" id="topAnnounce"><span><?= $peAnnonce ?></span></div><?php else: ?><style>:root{--announce-h:0px !important}</style><?php endif; ?>
<header class="pe" id="peEntete">
    <a class="pe-logo" href="<?= $peBase ?>/"><i><?= \App\Support\Ui\Plateforme::symbole() ?></i><span><?= $peNom ?></span></a>
    <nav class="pe-liens" aria-label="Menu principal"><ul><?= $peLiens ?></ul></nav>
    <div class="pe-act"><?= $peActions ?></div>
    <button class="pe-ham" id="peHam" type="button" aria-label="Menu" aria-expanded="false" aria-controls="peMenu"><i></i><i></i><i></i></button>
    <div class="pe-menu" id="peMenu" hidden><ul><?= $peLiens ?></ul><div><?= $peActions ?></div></div>
</header>
<script src="<?= $peBase ?>/js/ph-entete-public.js?v=<?= (int) @filemtime(public_path('js/ph-entete-public.js')) ?>" defer></script>
