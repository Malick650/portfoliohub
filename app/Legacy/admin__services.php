<?php /* Administration › Paramètres › Services extérieurs : où se connecter, avec quel compte, jusqu'à quand (D-099). */
$svx = \App\Support\Ui\ServicesExterieurs::class;
$svxOuvert = ($_POST['action'] ?? '') === 'save_service' && is_string($_POST['service'] ?? null) ? $_POST['service'] : '';
$svxRefus = $svxOuvert !== '' && $error !== '';   // refusé : on garde ce qui vient d'être écrit ?>
<style>
.svx{border:1px solid var(--border);border-radius:var(--radius-sm);background:var(--surface);margin-bottom:.625rem}
.svx summary{position:relative;display:flex;flex-wrap:wrap;align-items:center;gap:.25rem .875rem;padding:.875rem 2.75rem .875rem 1rem;cursor:pointer;list-style:none}
.svx summary::-webkit-details-marker{display:none}
.svx summary:focus-visible{outline:2px solid var(--accent);outline-offset:2px;border-radius:var(--radius-sm)}
.svx-t{flex:1 1 15rem;min-width:0}
.svx-t strong{display:block;font-size:.875rem;color:var(--text)}
.svx-t span{display:block;font-size:.875rem;color:var(--text-2);overflow-wrap:anywhere}
.svx-v{width:1rem;height:1rem;position:absolute;right:1rem;top:50%;margin-top:-.5rem;stroke:var(--text-2);fill:none;stroke-width:2;transition:transform .18s}
.svx[open] .svx-v{transform:rotate(180deg)}
.svx-e{font-size:.875rem;font-weight:600;color:var(--text-2)}
.svx-e.bon{color:var(--success)}.svx-e.voir{color:var(--warning)}
.svx-c{padding:.25rem 1rem 1rem;border-top:1px solid var(--border)}
.svx-g{display:grid;grid-template-columns:1fr 1fr;gap:0 1rem;margin-top:.875rem}
.svx .form-group input[type=url],.svx .form-group input[type=date],.svx .form-group textarea{width:100%;box-sizing:border-box;padding:.5625rem .8125rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;color:var(--text);background:var(--surface);outline:none}
.svx .form-group textarea{resize:vertical;min-height:4.75rem}
.svx .form-group textarea:focus{border-color:var(--accent)}
.svx-a{display:flex;flex-wrap:wrap;align-items:center;gap:.75rem 1.125rem}
.svx-a a{font-size:.875rem;font-weight:600;color:var(--accent-texte, var(--accent))}
@media(max-width:600px){.svx-g{grid-template-columns:1fr}.svx .form-group input,.svx .form-group textarea{font-size:1rem!important}}
@media(prefers-reduced-motion:reduce){.svx-v{transition:none}}
</style>
<p class="toggle-row-desc" style="margin:0 0 1rem;max-width:70ch">Tout ce qui fait marcher le site ailleurs que chez vous. Notez ici quel compte ouvre chaque service. N’écrivez jamais de mot de passe ni de clé : ils restent sur le serveur.</p>
<?php foreach ($svx::fiches() as $svxCle => $svxF):
    $svxS = $svx::LISTE[$svxCle];
    $svxE = $svx::etat($svxCle);
    $svxD = $svx::echeance($svxF['renouvellement']);
    if ($svxRefus && $svxOuvert === $svxCle) {
        foreach (array_keys($svxF) as $svxN) { $svxF[$svxN] = is_string($_POST[$svxN] ?? null) ? $_POST[$svxN] : ''; }
    }
    $svxH = fn (string $v) => htmlspecialchars($v, ENT_QUOTES); ?>
<details class="svx"<?= $svxRefus && $svxOuvert === $svxCle ? ' open' : '' ?>>
    <summary>
        <span class="svx-t"><strong><?= $svxH($svxS['nom']) ?></strong><span><?= $svxF['compte'] !== '' ? 'Compte : ' . $svxH($svxF['compte']) : $svxH($svxS['role']) ?></span></span>
        <?php if ($svxD): ?><span class="svx-e<?= $svxD['jours'] <= 30 ? ' voir' : '' ?>"><?= $svxH($svxD['texte']) ?></span><?php endif; ?>
        <?php if ($svxE['texte'] !== ''): ?><span class="svx-e <?= $svxE['ok'] ? 'bon' : 'voir' ?>"><?= $svxH($svxE['texte']) ?></span><?php endif; ?>
        <svg class="svx-v" viewBox="0 0 24 24" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
    </summary>
    <div class="svx-c">
        <form method="POST" data-ph-ajax data-ph-regions=".content"><?= csrf_field() ?>
            <input type="hidden" name="action" value="save_service"><input type="hidden" name="service" value="<?= $svxCle ?>">
            <div class="svx-g">
                <div class="form-group"><label for="svxC-<?= $svxCle ?>">Compte utilisé</label><input type="text" id="svxC-<?= $svxCle ?>" name="compte" maxlength="190" autocomplete="off" value="<?= $svxH($svxF['compte']) ?>" placeholder="Adresse e-mail ou nom du compte"></div>
                <div class="form-group"><label for="svxR-<?= $svxCle ?>">À renouveler le</label><input type="date" id="svxR-<?= $svxCle ?>" name="renouvellement" value="<?= $svxH($svxF['renouvellement']) ?>"></div>
            </div>
            <div class="form-group"><label for="svxL-<?= $svxCle ?>">Adresse pour le gérer</label><input type="url" id="svxL-<?= $svxCle ?>" name="lien" maxlength="300" value="<?= $svxH($svxF['lien']) ?>"></div>
            <div class="form-group"><label for="svxN-<?= $svxCle ?>">Notes</label><textarea id="svxN-<?= $svxCle ?>" name="notes" maxlength="1000" rows="3" placeholder="Ce qu’il faut savoir pour s’y retrouver"><?= $svxH($svxF['notes']) ?></textarea></div>
            <div class="svx-a"><button type="submit" class="btn-save">Enregistrer la fiche</button><?php if (str_starts_with($svxF['lien'], 'https://')): ?><a href="<?= $svxH($svxF['lien']) ?>" target="_blank" rel="noopener noreferrer">Ouvrir le service</a><?php endif; ?></div>
        </form>
    </div>
</details>
<?php endforeach; ?>
