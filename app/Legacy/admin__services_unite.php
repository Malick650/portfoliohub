<?php /* Services vendus à l'unité (D-144) : inclus dans admin_subscriptions_index.php. Tout est gardé en base (tarifs_services, abonnements). */
$__e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$__services = \App\Services\Billing\Tarifs::tous();
$__textes = [
    'creation_cv' => 'Le client paie pour télécharger et partager un CV.',
    'creation_portfolio' => 'Le client paie pour mettre un portfolio en ligne.',
    'traduction' => 'Le client paie pour faire traduire un CV ou une lettre dans une autre langue.',
    'adaptation' => 'Le client paie pour que son CV soit ajusté à une offre d’emploi.',
    'lettre' => 'Le client paie pour que l’IA écrive sa lettre de motivation.',
];
$__mots = array_map(fn ($s) => [$s[2], $s[3]], \App\Services\Billing\Tarifs::SERVICES);
?>
<section class="am-tarifs su" aria-labelledby="amTarifs" data-devise="<?= $__e(\App\Support\Paiement\Devises::nom(\App\Support\Paiement\Devises::cadre($deviseGlobale)[0])) ?>" data-mots="<?= $__e(json_encode($__mots, JSON_UNESCAPED_UNICODE)) ?>">
    <header>
        <h2 id="amTarifs">Services vendus à l’unité</h2>
        <p>Ce que paie un client quand le service n’est pas compris dans son plan, ou qu’il a déjà tout utilisé. Un achat déjà fait garde ses conditions.</p>
    </header>
    <div class="su-liste">
    <?php foreach ($__services as $code => $s): $creation = \App\Services\Billing\Tarifs::SERVICES[$code][1] === null; $vente = $s['en_vente'] || $creation; ?>
    <fieldset class="su-carte" data-service="<?= $code ?>">
        <legend class="su-titre"><?= $__e($s['nom']) ?></legend>
        <p class="su-texte"><?= $__textes[$code] ?></p>
        <?php if (! $creation): ?>
        <label class="am-inter su-vente"><input type="checkbox" role="switch" data-k="en_vente" <?= $vente ? 'checked' : '' ?>><i aria-hidden="true"></i>En vente</label>
        <?php else: $cle = $code === 'creation_cv' ? 'premier_cv_gratuit' : 'premier_portfolio_gratuit'; ?>
        <label class="am-inter su-vente"><input type="checkbox" role="switch" data-pg="<?= $cle ?>" <?= $__pgOn($cle) ? 'checked' : '' ?>><i aria-hidden="true"></i>Offrir le premier <?= $code === 'creation_cv' ? 'CV' : 'portfolio' ?></label>
        <?php endif; ?>
        <div class="su-champs">
            <div class="su-champ"><label for="su-<?= $code ?>-prix">Prix payé par le client</label>
                <div class="am-saisie"><input type="number" id="su-<?= $code ?>-prix" data-k="prix" min="0" step="any" inputmode="decimal" value="<?= $__e((string) \App\Support\Paiement\Devises::valeur($s['prix'], $s['devise'])) ?>"><span><?= $__e(\App\Support\Paiement\Devises::nom(\App\Support\Paiement\Devises::cadre($deviseGlobale)[0])) ?></span></div></div>
            <?php if (! $creation): ?>
            <div class="su-champ"><label for="su-<?= $code ?>-q">Combien de documents pour ce prix ?</label>
                <div class="am-saisie"><input type="number" id="su-<?= $code ?>-q" data-k="quantite" min="1" max="1000" step="1" inputmode="numeric" value="<?= (int) $s['quantite'] ?>"></div></div>
            <?php endif; ?>
            <div class="su-champ"><label for="su-<?= $code ?>-m">Combien de modifications ensuite ?</label>
                <div class="su-duo"><div class="am-saisie"><input type="number" id="su-<?= $code ?>-m" data-k="modifications" min="<?= $creation ? 1 : 0 ?>" max="10000" step="1" inputmode="numeric" value="<?= $s['modifications'] === null ? '' : (int) $s['modifications'] ?>"<?= $s['modifications'] === null ? ' disabled' : '' ?>></div>
                <label class="su-sl"><input type="checkbox" data-k="sans_limite" <?= $s['modifications'] === null ? 'checked' : '' ?>>Sans limite</label></div></div>
        </div>
        <?php if ($code === 'creation_cv'): ?>
        <label class="su-bloque"><input type="checkbox" data-k="bloque" <?= $s['bloque'] ? 'checked' : '' ?>><span><b>Bloquer le téléchargement quand les modifications sont épuisées</b><small>Décoché : le client télécharge toujours son CV.</small></span></label>
        <?php endif; ?>
        <p class="su-phrase" aria-live="polite"></p>
    </fieldset>
    <?php endforeach; ?>
    </div>
    <div class="su-pied"><button type="button" class="btn-save" id="suSave">Enregistrer les tarifs</button><p>Les suggestions, l’analyse et la lecture de documents par l’IA ne se vendent pas à l’unité : vous les activez dans chaque plan.</p></div>
</section>
<style>
.su-liste{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,25rem),1fr));gap:1rem;padding:1.25rem}
.su-carte{min-width:0;margin:0;padding:1.125rem;border:1px solid var(--border-card);border-radius:.875rem;display:flex;flex-direction:column;gap:.875rem;position:relative}
.su-carte .su-titre{float:left;width:100%;padding:0;font-size:1rem;font-weight:600;color:var(--text)}
.su-texte{font-size:.875rem;line-height:1.5;color:var(--text-3);margin-top:-.5rem}
.su-vente{justify-self:start;align-self:flex-start}
.su-champs{display:grid;grid-template-columns:minmax(0,1fr);gap:.875rem}
.su-champ>label{display:block;margin-bottom:.375rem;font-size:.875rem;font-weight:600;color:var(--text)}
.su-champ .am-saisie input{height:2.875rem;padding-right:4rem;box-sizing:border-box}.su-champ .am-saisie input:disabled{opacity:.5}
.su-duo{display:flex;align-items:center;gap:.875rem}.su-duo .am-saisie{flex:1 1 auto;min-width:0}
.su-sl{display:inline-flex;align-items:center;gap:.5rem;min-height:2.75rem;font-size:.875rem;font-weight:500;color:var(--text);white-space:nowrap;cursor:pointer}
.su-sl input{width:1.25rem;height:1.25rem;margin:0;accent-color:#173dff}
.su-bloque{display:flex;align-items:flex-start;gap:.75rem;cursor:pointer;font-size:.875rem;line-height:1.5;color:var(--text)}.su-bloque[hidden]{display:none}.su-bloque input{flex:0 0 auto;width:1.25rem;height:1.25rem;margin:.0625rem 0 0;accent-color:#173dff}.su-bloque b{display:block;font-weight:600}.su-bloque small{font-size:.875rem;color:var(--text-3)}
.su-phrase{margin-top:auto;padding:.75rem .875rem;border-radius:.625rem;background:rgba(23,61,255,.07);font-size:.875rem;line-height:1.5;color:var(--text)}
.su-carte.off .su-champs{opacity:.5}.su-carte.off .su-phrase{background:var(--bg);color:var(--text-3)}
.su-pied{display:flex;align-items:center;gap:1.125rem;padding:1rem 1.25rem;border-top:1px solid var(--border-card)}
.su-pied .btn-save{flex:0 0 auto;min-height:2.875rem}.su-pied p{font-size:.875rem;line-height:1.5;color:var(--text-3)}
@media(max-width:640px){.su-liste{padding:.875rem;gap:.875rem}.su-carte{padding:1rem .875rem}.su-pied{flex-direction:column;align-items:stretch;padding:.875rem}.su-pied .btn-save{justify-content:center;width:100%}}
</style>
<script>
(function () {
    var sec = document.querySelector('.su'); if (!sec) { return; }
    var mots = JSON.parse(sec.dataset.mots), devise = sec.dataset.devise;
    function champ(c, k) { return c.querySelector('[data-k="' + k + '"]'); }
    function lire(c) {
        var v = champ(c, 'en_vente'), q = champ(c, 'quantite'), s = champ(c, 'sans_limite').checked;
        return { en_vente: v ? v.checked : true, prix: champ(c, 'prix').value.trim(), quantite: q ? q.value.trim() : '1', modifications: s ? null : champ(c, 'modifications').value.trim(), sans_limite: s, bloque: !!champ(c, 'bloque') && champ(c, 'bloque').checked };
    }
    function phrase(c) {
        var d = lire(c), m = mots[c.dataset.service], q = Number(d.quantite) || 0, n = Number(d.modifications) || 0;
        champ(c, 'modifications').disabled = d.sans_limite;
        c.classList.toggle('off', !d.en_vente);
        var bl = c.querySelector('.su-bloque'); if (bl) { bl.hidden = d.sans_limite; }
        c.querySelector('.su-phrase').textContent = !d.en_vente ? 'Ce service n’est pas vendu à l’unité. Seuls les plans qui le comprennent y donnent accès.'
            : 'Le client paie ' + (Number(d.prix) || 0).toLocaleString('fr-FR', { maximumFractionDigits: 2 }).replace(/\u202f/g, '\u00a0') + ' ' + devise + ' et reçoit ' + q + ' ' + m[q > 1 ? 1 : 0]
                + (d.sans_limite ? ', avec des modifications sans limite.' : n === 0 ? ', sans modification ensuite.' : '. Il peut ensuite ' + (q > 1 ? 'modifier chacun ' : 'le modifier ') + n + ' fois.' + (!bl ? '' : d.bloque ? ' Ensuite, il doit payer à nouveau pour télécharger.' : ' Il peut toujours le télécharger.'));
    }
    var cartes = Array.prototype.slice.call(sec.querySelectorAll('.su-carte'));
    cartes.forEach(function (c) { phrase(c); c.addEventListener('input', function () { phrase(c); }); c.addEventListener('change', function () { phrase(c); }); });
    document.getElementById('suSave').addEventListener('click', function () {
        var b = this, services = {}; cartes.forEach(function (c) { services[c.dataset.service] = lire(c); });
        b.disabled = true; b.textContent = 'Enregistrement…';
        fetch(API + '/services', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ services: services }) })
            .then(function (r) { return r.json(); })
            .then(function (d) { showToast(d.message || 'Une erreur est survenue.', d.success ? 'success' : 'error'); if (d.success) { phLiveSwap(['#cardsGrid', '#amResume']); } })
            .catch(function () { showToast('Connexion impossible. Réessayez.', 'error'); })
            .then(function () { b.disabled = false; b.textContent = 'Enregistrer les tarifs'; });
    });
})();
</script>
