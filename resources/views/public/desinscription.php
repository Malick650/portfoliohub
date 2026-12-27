<?php ob_start(); require __DIR__ . '/_haut.php'; echo str_replace('<title>', '<meta name="robots" content="noindex"><title>E-mails | ', (string) ob_get_clean()); ?>
<main><section class="gd-t"><div class="gd-in gd-seul gd-tete"><div>
<?php if ($quoi === null): ?>
    <h1>Ce lien ne fonctionne plus</h1>
    <p>Vous pouvez choisir les e-mails que vous recevez dans les paramètres de votre compte.</p>
<?php elseif ($fait === 'arrete'): ?>
    <h1>C’est fait</h1>
    <p>Vous ne recevrez plus <?= $quoi ?>. Vos codes de connexion, vos reçus et les réponses du support arrivent toujours.</p>
    <form method="post"><input type="hidden" name="choix" value="reprendre"><button class="gd-b gd-b2" type="submit">Les recevoir à nouveau</button></form>
<?php elseif ($fait === 'repris'): ?>
    <h1>C’est noté</h1>
    <p>Vous recevrez de nouveau <?= $quoi ?>.</p>
<?php else: ?>
    <h1>Arrêter ces e-mails ?</h1>
    <p>Vous ne recevrez plus <?= $quoi ?>. Le reste ne change pas.</p>
    <form method="post"><button class="gd-b" type="submit">Ne plus les recevoir</button></form>
<?php endif; ?>
</div></div></section></main>
<?php require_once app_path('Legacy/pub__footer_public.php'); ?>
</body>
</html>
