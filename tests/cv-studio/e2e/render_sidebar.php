<?php
/**
 * Banc d'essai « menu » : rend le VRAI composant resources/views/user/partials/sidebar.php (barre latérale + barre du bas du téléphone + feuilles)
 * dans une page minimale, sans base de données. Usage : php render_sidebar.php [/chemin-de-la-page] [non-lus-support] [options]
 *   le chemin choisit l'onglet actif (ex. /utilisateur/cv) ; options (séparées par des virgules) : fab · nobar
 * Sert aux tests navigateur de la barre du bas (tests/cv-studio/e2e/browser/tabbar.cjs) : les liens du menu mènent à d'autres pages du banc,
 * ce qui permet de tester le glissement de l'arche d'une page à l'autre.
 */
$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$path = $argv[1] ?? '/utilisateur/cv';
$_SERVER['REQUEST_URI'] = $path;
$nb_support_unread = (int) ($argv[2] ?? 0);
$opts = array_filter(explode(',', (string) ($argv[3] ?? '')));
$user_name = 'Awa Koné'; $user_email = 'awa@example.com'; $user_plan_name = 'Gratuit';
if (in_array('fab', $opts, true)) { $ph_nav_fab = true; }
if (in_array('nobar', $opts, true)) { $ph_nav_hide_mobile = true; }
?><!doctype html>
<html lang="fr"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Banc menu <?= htmlspecialchars($path, ENT_QUOTES) ?></title>
<link rel="stylesheet" href="/css/ph-sidebar.css">
<style>body{margin:0;font-family:system-ui,sans-serif;background:#f4f7fa;color:#1f2430}.c{padding:16px}.k{height:140px;margin:12px 0;border-radius:14px;background:#fff;border:1px solid #e3e6ee;padding:14px}input{width:100%;height:42px;box-sizing:border-box}h1{font-size:16px;overflow-wrap:anywhere}</style>
</head><body>
<?php include $root . '/resources/views/user/partials/sidebar.php'; ?>
<main class="c"><h1 id="pg"><?= htmlspecialchars($path, ENT_QUOTES) ?></h1><input id="champ" aria-label="champ">
<?php for ($i = 1; $i <= 12; $i++) { echo '<div class="k">Carte ' . $i . '</div>'; } ?>
</main>
</body></html>
