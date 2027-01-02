<?php /* D-157 : rappel de la devise du site, réglée dans Administration › Paramètres. */
$phD = \App\Support\Paiement\Devises::pourJs(); ?>
<span class="ph-devise">Montants en <?= htmlspecialchars(mb_strtolower(\App\Support\Paiement\Devises::CHOIX[$phD['code']] ?? $phD['code'])) ?></span>
<?php if ($phD['note'] !== ''): ?><small class="ph-devise-note" data-devise-note><?= htmlspecialchars($phD['note']) ?></small><?php endif; ?>
<?php if (! empty($GLOBALS['adminHasAllPerms'])): ?><a class="ph-devise-lien" href="<?= BASE_PATH ?>/admin/settings?onglet=general#deviseSite">Changer de devise</a><?php endif; ?>
