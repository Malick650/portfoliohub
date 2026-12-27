<?php $r = $r ?? null; $h = 'htmlspecialchars'; $init = static fn (string $s): string => implode(' ', array_map(fn ($m) => mb_strtoupper(mb_substr($m, 0, 1)) . '.', array_filter(preg_split('/\s+/u', $s) ?: [])));
ob_start(); require __DIR__ . '/_haut.php'; echo str_replace('<title>', '<meta name="robots" content="noindex"><title>Vérifier un reçu | ', (string) ob_get_clean()); ?>
<main>
<section class="gd-t"><div class="gd-in gd-seul gd-tete"><div>
<?php if ($r): ?>
    <h1>Ce reçu est authentique</h1>
    <p>Il a bien été établi par <?= $h(APP_NAME) ?>. Comparez les informations ci-dessous avec celles du document que vous avez en main.</p>
<?php else: ?>
    <h1>Ce reçu n’est pas reconnu</h1>
    <p>Aucun paiement réussi ne correspond au code « <?= $h($code) ?> ». Vérifiez que vous l’avez recopié en entier, tel qu’il est écrit au bas du reçu.</p>
<?php endif; ?>
</div></div></section>
<?php if ($r): ?>
<section class="gd-s gd-in"><dl class="gd-recu">
<?php foreach (['Reçu' => $r['numero'], 'Montant payé' => \App\Services\Payment\Recu::montant($r['total'], $r['devise']), 'Date' => \App\Services\Payment\Recu::date($r['quand']),
    'Objet' => $r['objet'], 'Client (initiales)' => $init($r['client']), 'Nature' => $r['essai'] ? 'Paiement d’essai, aucun argent débité' : 'Paiement réel'] as $l => $v): if ($v === '') { continue; } ?>
    <div><dt><?= $l ?></dt><dd><?= $h($v) ?></dd></div>
<?php endforeach; ?>
</dl></section>
<?php endif; ?>
</main>
<?php require_once app_path('Legacy/pub__footer_public.php'); ?>
</body>
</html>
