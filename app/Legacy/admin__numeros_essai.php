<?php /* D-155 : numéros et cartes d'essai des paiements, sur une rangée qui défile. */
use App\Support\Paiement\NumerosEssai;
?>
<style>
.ne{margin-top:1.5rem;min-width:0}
.ne-tete{display:flex;align-items:flex-end;justify-content:space-between;gap:1rem;margin-bottom:.875rem}
.ne-tete h2{margin:0;font-size:1rem;font-weight:600;color:var(--text)}.ne-tete p{margin:.25rem 0 0;font-size:.875rem;line-height:1.5;color:var(--text-3)}
.ne-fleches{display:none;gap:.5rem;flex:none}.ne-fleches button{width:2.5rem;height:2.5rem;display:grid;place-items:center;border:1px solid var(--border);border-radius:.625rem;background:var(--surface);color:var(--text);cursor:pointer}.ne-fleches button:disabled{opacity:.4;cursor:default}
.ne-fleches svg{width:1.125rem;height:1.125rem;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.ne-choix,.ne-rail{display:flex;gap:.625rem;overflow-x:auto;overscroll-behavior-x:contain;-webkit-overflow-scrolling:touch}
.ne-choix{scrollbar-width:none;margin-bottom:.75rem;padding:2px}.ne-choix::-webkit-scrollbar{display:none}
.ne-choix button{flex:none;display:inline-flex;align-items:center;gap:.5rem;min-height:2.5rem;padding:0 .875rem;border:1px solid var(--border);border-radius:.625rem;background:var(--surface);color:var(--text-2);font:inherit;font-size:.875rem;font-weight:600;cursor:pointer}
.ne-choix button[aria-pressed=true]{border-color:var(--accent);background:var(--accent-soft);color:var(--text)}.ne-choix img{width:1.25rem;height:1.25rem;border-radius:.3125rem}
.ne-rail{scroll-snap-type:x proximity;scrollbar-width:thin;scrollbar-color:var(--border) transparent;padding:2px 2px .75rem;margin:0;list-style:none}
.ne-carte{flex:0 0 15.5rem;scroll-snap-align:start;display:flex;flex-direction:column;gap:.75rem;padding:1rem;border:1px solid var(--border);border-radius:.875rem;background:var(--surface)}
.ne-carte[hidden]{display:none}
.ne-qui{display:flex;align-items:center;gap:.625rem;min-width:0}.ne-qui img{flex:none;width:2.25rem;height:2.25rem;border-radius:.5625rem}.ne-qui span{min-width:0;font-size:.875rem;line-height:1.35;color:var(--text-3)}.ne-qui b{display:block;color:var(--text);font-weight:600}
.ne-num{margin:0;font-size:1.0625rem;font-weight:600;color:var(--text);font-variant-numeric:tabular-nums;white-space:nowrap}
.ne-suite{margin:0;font-size:.875rem;line-height:1.45;color:var(--text-2)}
.ne-pied{display:flex;align-items:center;justify-content:space-between;gap:.5rem;margin-top:auto}
.ne-res{padding:.1875rem .625rem;border-radius:.5rem;font-size:.875rem;font-weight:600}.ne-res.ok{background:var(--success-soft);color:var(--success)}.ne-res.ko{background:var(--danger-soft);color:var(--danger)}.ne-res.attente{background:var(--warning-soft);color:var(--warning)}
.ne-copie{min-height:2.5rem;padding:0 .875rem;border:1px solid var(--border);border-radius:.625rem;background:var(--bg);color:var(--text);font:inherit;font-size:.875rem;font-weight:600;cursor:pointer}.ne-copie:hover{border-color:var(--accent)}
.ne :is(button,.ne-rail):focus-visible{outline:2px solid var(--accent);outline-offset:2px}
@media(min-width:760px) and (hover:hover){.ne-fleches{display:flex}}
</style>
<section class="ne" id="numerosEssai" aria-labelledby="neT">
    <div class="ne-tete">
        <div><h2 id="neT">Numéros pour essayer un paiement</h2><p>Ils marchent seulement quand le moyen est en mode Essai. Aucun argent ne bouge.</p></div>
        <div class="ne-fleches"><button type="button" data-ne="-1" aria-label="Numéros précédents"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg></button><button type="button" data-ne="1" aria-label="Numéros suivants"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg></button></div>
    </div>
    <div class="ne-choix" role="group" aria-label="Passerelle">
        <button type="button" data-nep="" aria-pressed="true">Toutes</button>
        <?php foreach (NumerosEssai::passerelles() as $nom => $logo): ?>
        <button type="button" data-nep="<?= $nom ?>" aria-pressed="false"><img src="<?= BASE_PATH ?>/img/passerelles/<?= $logo ?>.png" alt="" width="20" height="20"><?= $nom ?></button>
        <?php endforeach; ?>
    </div>
    <ul class="ne-rail" id="neRail" tabindex="0" aria-label="Numéros d’essai">
        <?php foreach (NumerosEssai::tous() as $n): ?>
        <li class="ne-carte" data-p="<?= $n['passerelle'] ?>">
            <div class="ne-qui"><img src="<?= BASE_PATH ?>/img/passerelles/<?= $n['logo'] ?>.png" alt="" width="36" height="36" loading="lazy"><span><b><?= $n['passerelle'] ?></b><?= htmlspecialchars($n['reseau']) ?></span></div>
            <p class="ne-num"><?= htmlspecialchars($n['lisible']) ?></p>
            <?php if ($n['precision'] !== ''): ?><p class="ne-suite"><?= htmlspecialchars($n['precision']) ?></p><?php endif; ?>
            <div class="ne-pied"><span class="ne-res <?= $n['resultat'] ?>"><?= NumerosEssai::RESULTATS[$n['resultat']] ?></span><button type="button" class="ne-copie" data-copie="<?= $n['numero'] ?>">Copier</button></div>
        </li>
        <?php endforeach; ?>
    </ul>
</section>
<script>
(function () {
    const s = document.getElementById('numerosEssai'), r = document.getElementById('neRail'), f = s.querySelectorAll('[data-ne]');
    const bords = () => { f[0].disabled = r.scrollLeft < 4; f[1].disabled = r.scrollLeft + r.clientWidth > r.scrollWidth - 4; };
    s.addEventListener('click', e => {
        const b = e.target.closest('button'); if (!b) return;
        if (b.dataset.ne) r.scrollBy({ left: b.dataset.ne * r.clientWidth * .8, behavior: 'smooth' });
        else if ('nep' in b.dataset) {
            s.querySelectorAll('[data-nep]').forEach(x => x.setAttribute('aria-pressed', x === b));
            r.querySelectorAll('.ne-carte').forEach(c => { c.hidden = !!b.dataset.nep && c.dataset.p !== b.dataset.nep; });
            r.scrollLeft = 0; bords();
        } else if (b.dataset.copie) navigator.clipboard.writeText(b.dataset.copie).then(() => { b.textContent = 'Copié'; setTimeout(() => { b.textContent = 'Copier'; }, 1500); }, () => showToast('Copie impossible : sélectionnez le numéro.', 'error'));
    });
    r.addEventListener('scroll', bords, { passive: true }); addEventListener('resize', bords); bords();
})();
</script>
