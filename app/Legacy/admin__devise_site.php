<?php /* Paramètres › Devise du site (D-157). Enregistrée dès le choix, sans recharger la page. */
$phDV = \App\Support\Paiement\Devises::pourJs();
$phPlans = rescue(fn () => \Illuminate\Support\Facades\DB::table('abonnements')->orderBy('prix')->get(['nom', 'prix', 'devise']), collect(), false); ?>
<?= \App\Support\Paiement\Devises::script() ?>
<div class="card" id="deviseSite">
    <div class="card-header">
        <div class="card-icon blue"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M15 9.2A3.4 3.4 0 009.2 12 3.4 3.4 0 0015 14.8M7.5 11h5M7.5 13h5"/></svg></div>
        <div><div class="card-title">Devise du site</div><div class="card-sub">Tous les prix, de la page d’accueil à l’administration</div></div>
    </div>
    <div class="card-body">
        <div class="form-group">
            <label for="deviseSiteChoix">Devise</label>
            <select id="deviseSiteChoix" data-devise><?php foreach (\App\Support\Paiement\Devises::CHOIX as $phC => $phN): ?><option value="<?= $phC ?>"<?= $phC === $phDV['code'] ? ' selected' : '' ?>><?= htmlspecialchars($phN . ' (' . \App\Support\Paiement\Devises::nom($phC) . ')') ?></option><?php endforeach; ?></select>
            <div class="form-hint" data-devise-note><?= htmlspecialchars($phDV['note']) ?></div>
        </div>
        <dl class="ds-prix" id="dsPrix"><?php foreach ($phPlans as $phP): ?><div><dt><?= htmlspecialchars((string) $phP->nom) ?></dt><dd><?= htmlspecialchars(\App\Support\Paiement\Devises::prix($phP->prix, $phP->devise)) ?></dd></div><?php endforeach; ?></dl>
        <p class="form-hint">Les prix que vous tapez sont dans cette devise. Le paiement part en francs CFA, et le client voit la somme exacte avant de payer. Les paiements déjà faits ne changent pas.</p>
    </div>
</div>
<style>
.ds-prix{display:grid;margin:0 0 .75rem;border:1px solid var(--border);border-radius:.625rem;font-size:.9375rem}.ds-prix:empty{display:none}
.ds-prix div{display:flex;justify-content:space-between;gap:1rem;padding:.625rem .875rem}.ds-prix div+div{border-top:1px solid var(--border)}
.ds-prix dt{color:var(--text-2)}.ds-prix dd{margin:0;font-weight:600;font-variant-numeric:tabular-nums;white-space:nowrap}
</style>
<script>
document.addEventListener('ph:devise', function () {
    fetch(location.pathname + '?onglet=general', { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) {
        var n = new DOMParser().parseFromString(t, 'text/html').getElementById('dsPrix'); if (n) { document.getElementById('dsPrix').replaceWith(n); }
        if (window.showToast) { window.showToast('Devise du site enregistrée.', 'success'); }
    });
});
</script>
