<?php /* E-mails automatiques (D-145) : inclus dans admin_subscriptions_index.php. Chaque case s'enregistre aussitôt dans settings. */ ?>
<section class="am-tarifs ea" aria-labelledby="eaTitre">
    <header>
        <h2 id="eaTitre">E-mails envoyés automatiquement</h2>
        <p>Cochez ceux que vos clients peuvent recevoir. Décoché : rien n’est envoyé. Le changement est enregistré tout de suite.</p>
    </header>
    <div class="ea-liste">
    <?php foreach (\App\Services\EnvoisAuto::LISTE as $code => [$titre, $quand]): ?>
        <label class="ea-l"><input type="checkbox" data-envoi="<?= $code ?>" <?= \App\Services\EnvoisAuto::actif($code) ? 'checked' : '' ?>><span><b><?= $titre ?></b><small><?= $quand ?></small></span></label>
    <?php endforeach; ?>
    </div>
</section>
<style>
.ea-liste{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,25rem),1fr));gap:0 2rem;padding:.5rem 1.25rem 1rem}
.ea-l{display:flex;align-items:flex-start;gap:.875rem;padding:.875rem 0;cursor:pointer;color:var(--text)}
.ea-l input{flex:0 0 auto;width:1.375rem;height:1.375rem;margin:1px 0 0;accent-color:#173dff}
.ea-l b{display:block;font-size:1rem;font-weight:600;line-height:1.4}.ea-l small{display:block;margin-top:.125rem;font-size:.875rem;line-height:1.5;color:var(--text-3)}
@media(max-width:640px){.ea-liste{padding:.375rem .875rem .75rem}}
</style>
<script>
document.querySelectorAll('[data-envoi]').forEach(function (c) {
    c.addEventListener('change', function () {
        var v = c.checked; c.disabled = true;
        fetch(API + '/courriels', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ code: c.dataset.envoi, actif: v }) })
            .then(function (r) { return r.json(); })
            .then(function (d) { if (!d.success) { c.checked = !v; } showToast(d.message || 'Une erreur est survenue.', d.success ? 'success' : 'error'); })
            .catch(function () { c.checked = !v; showToast('Connexion impossible. Réessayez.', 'error'); })
            .then(function () { c.disabled = false; });
    });
});
</script>
