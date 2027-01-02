<?php
/** Deuxième vérification des administrateurs (D-188). Trois états : entrer, activer, gérer ses appareils ; « cadre » = petite fenêtre dans l'administration. */
$h = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$v = static fn (string $f): string => '/' . $f . '?v=' . (int) @filemtime(public_path($f));
$jour = static fn ($d): string => $d ? date('d/m/Y', strtotime((string) $d)) : 'jamais';
$titre = $gestion ? 'Protéger votre entrée' : ($active ? 'Confirmez que c’est vous' : 'Protégez l’administration');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= $h($titre) ?> – <?= $h(getAppName()) ?></title>
<?= \App\Support\Ui\Theme::head() ?>
<link rel="stylesheet" href="<?= $v('css/ph-typography.css') ?>">
<style>
*{box-sizing:border-box;margin:0}
body{font-family:var(--ph-font,'Inter',system-ui,sans-serif);background:var(--bg,#f4f7fa);color:var(--text,#101426);min-height:100dvh;display:grid;place-items:center;padding:1.25rem}
.dv{--ligne:#dbdee2;--doux:#565d70;--fond:#fff;--bleu:#173dff;width:100%;max-width:27rem;background:var(--fond);border:1px solid var(--ligne);border-radius:.75rem;padding:clamp(1.25rem,5vw,2rem)}
[data-theme="dark"] .dv{--ligne:#2c2c33;--doux:#b4b4be;--fond:#0e0e11;--bleu:#3d5bff}
.dv-cadre{padding:0;display:block;background:var(--bg-card,#fff)}.dv-cadre .dv{border:0;border-radius:0;max-width:none}
.dv h1{font-size:1.375rem;font-weight:650;line-height:1.25;margin-bottom:.5rem}.dv h2{font-size:1rem;font-weight:600;margin:1.5rem 0 .375rem}
.dv p{font-size:.9375rem;line-height:1.55;color:var(--doux)}
.dv-b{display:flex;align-items:center;justify-content:center;width:100%;min-height:2.75rem;margin-top:.75rem;padding:.5rem 1rem;border-radius:.5rem;border:1px solid var(--ligne);background:transparent;color:inherit;font:600 .9375rem/1.3 inherit;font-family:inherit;cursor:pointer}
.dv-b.fort{background:var(--bleu);border-color:var(--bleu);color:#fff}.dv-b.lien{border-color:transparent;color:var(--doux);font-weight:500}
.dv-b.petit{width:auto;min-height:2.25rem;margin:0;padding:.25rem .75rem;font-size:.875rem;flex:none}
.dv-b:disabled{opacity:.55;cursor:progress}.dv :focus-visible{outline:2px solid var(--bleu);outline-offset:2px}
.dv [hidden]{display:none!important}
.dv label{display:block;font-size:.875rem;font-weight:600;margin-top:1rem}
.dv input{width:100%;min-height:2.875rem;margin-top:.375rem;padding:.5rem .875rem;border:1px solid var(--ligne);border-radius:.5rem;background:transparent;color:inherit;font:600 1.125rem/1.2 inherit;font-family:inherit;letter-spacing:.14em}
.dv-message{font-size:.9375rem;margin-top:1rem}.dv-message:empty{display:none}.dv-message.non{color:#b42318}.dv-message.bon{color:#067647}
[data-theme="dark"] .dv-message.non{color:#ff8f85}[data-theme="dark"] .dv-message.bon{color:#5fd39a}
.dv ul{list-style:none;padding:0}.dv-cles li{display:flex;align-items:center;justify-content:space-between;gap:.75rem;padding:.75rem 0;border-bottom:1px solid var(--ligne)}
.dv-cles b{display:block;font-size:.9375rem;font-weight:600;overflow-wrap:anywhere}.dv-cles small{font-size:.875rem;color:var(--doux)}
.dv-codes{display:grid;grid-template-columns:1fr 1fr;gap:.5rem;margin-top:.75rem}.dv-codes li{border:1px solid var(--ligne);border-radius:.375rem;padding:.5rem .25rem;text-align:center;font-weight:600;white-space:nowrap}
</style>
</head>
<body<?= $cadre ? ' class="dv-cadre"' : '' ?>>
<main class="dv" data-jeton="<?= $h(csrf_token()) ?>" data-cadre="<?= $cadre ? 1 : 0 ?>">
<h1><?= $h($titre) ?></h1>
<?php if ($gestion): ?>
<p>La deuxième vérification est activée. Même avec votre mot de passe, personne n’entre sans l’un de ces moyens.</p>
<h2>Vos appareils</h2>
<?php if ($cles): ?><ul class="dv-cles"><?php foreach ($cles as $c): ?>
<li><span><b><?= $h($c->nom) ?></b><small>Dernière utilisation : <?= $h($jour($c->utilise_le)) ?></small></span><button type="button" class="dv-b petit" data-faire="retirer" data-id="<?= (int) $c->id ?>">Retirer</button></li>
<?php endforeach; ?></ul><?php else: ?><p>Ajoutez cet appareil : vous entrerez avec votre empreinte, votre visage ou son code, sans attendre d’e-mail. Rien de tout cela n’est envoyé au site.</p><?php endif; ?>
<button type="button" class="dv-b <?= $cles ? '' : 'fort' ?>" data-faire="ajouter" data-cle>Ajouter cet appareil</button>
<h2>Codes de secours</h2>
<p><?= $secours ? 'Il vous reste ' . (int) $secours . ' code' . ($secours > 1 ? 's' : '') . '. En refaire annule les anciens.' : 'Huit codes à garder sur papier, pour entrer si vous perdez votre téléphone et votre boîte e-mail. Chacun sert une seule fois.' ?></p>
<div data-codes hidden><ul class="dv-codes"></ul><button type="button" class="dv-b" data-faire="copier">Copier les codes</button></div>
<button type="button" class="dv-b" data-faire="codes"><?= $secours ? 'Refaire des codes' : 'Créer mes codes' ?></button>
<p class="dv-message" role="status" aria-live="polite"></p>
<a class="dv-b lien" href="<?= $h($suite) ?>" style="text-decoration:none">Aller à l’administration</a>
<?php else: ?>
<p><?= $active ? 'Cette étape bloque quelqu’un qui aurait trouvé votre mot de passe.' : 'Un mot de passe peut être volé. Recopiez une fois le code reçu par e-mail : il sera ensuite demandé à chaque nouvel appareil.' ?></p>
<?php if ($cles): ?><button type="button" class="dv-b fort" data-faire="cle" data-cle>Utiliser mon appareil</button><?php endif; ?>
<button type="button" class="dv-b <?= $cles ? '' : 'fort' ?>" data-faire="envoyer">Recevoir un code par e-mail</button>
<form data-moyen="code" data-code hidden><label>Code envoyé à <?= $h($email) ?><input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required></label><button class="dv-b fort">Valider</button></form>
<?php if ($secours): ?><button type="button" class="dv-b" data-faire="secours">Utiliser un code de secours</button>
<form data-moyen="secours" data-secours hidden><label>Code de secours<input name="code" autocomplete="off" autocapitalize="characters" maxlength="14" required></label><button class="dv-b fort">Valider</button></form><?php endif; ?>
<p class="dv-message" role="status" aria-live="polite"></p>
<?php if ($cadre): ?><button type="button" class="dv-b lien" data-faire="fermer">Annuler</button>
<?php elseif (! $active): ?><button type="button" class="dv-b lien" data-faire="plus-tard">Plus tard</button>
<?php else: ?><form method="POST" action="/logout" data-quitter><?= csrf_field() ?><button class="dv-b lien">Me déconnecter</button></form><?php endif; ?>
<?php endif; ?>
</main>
<script src="<?= $v('js/ph-double.js') ?>"></script>
</body>
</html>
