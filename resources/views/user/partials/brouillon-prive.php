<?php
/**
 * Bandeau « brouillon privé » (D-074), en haut des formulaires de portfolio, de CV et de lettre quand le document dépasse la formule.
 * Variables : $bpType ('portfolio' | 'cv' | 'lettre'), $bpCompris (nombre compris dans la formule, 0 = type non compris), $user_plan_name.
 */
$__bpNom = ['portfolio' => 'portfolio', 'cv' => 'CV', 'lettre' => 'lettre'][$bpType] ?? 'document';
$__bpFem = $bpType === 'lettre';
$__bpFormule = htmlspecialchars((string) ($user_plan_name ?? ''), ENT_QUOTES, 'UTF-8');
$__bpBase = rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/');
?>
<div class="bp" role="status">
  <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.9 17.9A10 10 0 0 1 12 20C5 20 1 12 1 12a18 18 0 0 1 5.1-5.9M9.9 4.2A9 9 0 0 1 12 4c7 0 11 8 11 8a18 18 0 0 1-2.2 3.2"/><path d="M1 1l22 22"/></svg>
  <div class="bp-t">
    <b>Brouillon privé : vous seul le voyez</b>
    <p><?= (int) $bpCompris === 0
        ? 'Votre formule ' . $__bpFormule . ' ne comprend pas les ' . $__bpNom . ($bpType === 'cv' ? '' : 's') . '.'
        : 'Votre formule ' . $__bpFormule . ' comprend ' . (int) $bpCompris . ' ' . $__bpNom . ((int) $bpCompris > 1 && $bpType !== 'cv' ? 's' : '') . '.' ?>
      Remplissez <?= $__bpFem ? 'cette lettre' : 'ce ' . $__bpNom ?>, tout est enregistré. Choisissez une formule pour <?= $bpType === 'portfolio' ? 'le publier et le partager' : ($__bpFem ? 'la télécharger' : 'le télécharger et le partager') ?>.</p>
  </div>
  <a href="<?= $__bpBase ?>/utilisateur/abonnement">Choisir une formule</a>
</div>
<style>
.bp{display:flex;align-items:center;gap:.875rem;margin:0 0 1rem;padding:.875rem 1rem;border-radius:.75rem;background:#173dff;color:#fff;font-family:var(--ph-font,Inter,system-ui,sans-serif)}
.bp svg{flex:none}.bp-t{flex:1;min-width:0}.bp b{display:block;font-size:.875rem;font-weight:600}.bp p{margin:.125rem 0 0;font-size:.875rem;line-height:1.5}
.bp a{flex:none;padding:.625rem 1rem;border-radius:.5rem;background:#fff;color:#1230d6;font-size:.875rem;font-weight:600;text-decoration:none}
.bp a:focus-visible{outline:3px solid #fff;outline-offset:2px}
@media(max-width:640px){.bp{flex-wrap:wrap;gap:.625rem}.bp-t{flex-basis:calc(100% - 2.25rem)}.bp a{width:100%;text-align:center}}
</style>
