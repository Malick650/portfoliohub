<?php /* Pied de page partagé — toutes les pages publiques, accueil compris ($phPiedAccueil : ancres locales). Liens : pub__liens_site.php */
require_once app_path('Legacy/pub__liens_site.php');
$phPiedNom = htmlspecialchars(APP_NAME);
?>
<style>
/* Du petit téléphone (280 px) au très grand écran : les colonnes se rangent d'elles-mêmes, sans largeur fixe (D-105). */
.ph-pied{background:#1534d6;color:#fff;margin-top:clamp(3rem,7vw,6.875rem);padding:clamp(2.5rem,5vw,5.5rem) 0 0;font-family:'Inter',system-ui,sans-serif;font-size:1.0625rem;line-height:1.5;position:relative;overflow-wrap:anywhere}
.ph-pied *{box-sizing:border-box}
.ph-pied-in{max-width:105rem;margin:0 auto;padding:0 max(clamp(1.25rem,3vw,3.5rem),env(safe-area-inset-left))}
.ph-pied-haut{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,4fr);gap:2.5rem clamp(2rem,5vw,6rem);padding-bottom:clamp(2rem,4vw,4rem)}
.ph-pied-cols{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:2.25rem 2rem}
.ph-pied-marque{display:flex;align-items:center;gap:.75rem;font-weight:600;font-size:1.5rem;letter-spacing:-.02em;color:#fff;margin-bottom:1rem}
.ph-pied-logo{width:2.75rem;height:2.75rem;background:#fff;color:#1534d6;border-radius:.75rem;display:flex;align-items:center;justify-content:center;flex-shrink:0;overflow:hidden}
.ph-pied-logo svg{color:#1534d6;stroke:#1534d6}
.ph-pied-txt{color:#e4e9ff;line-height:1.6;margin:0;max-width:42ch}
.ph-pied summary{list-style:none;pointer-events:none}.ph-pied summary::-webkit-details-marker{display:none}
.ph-pied h4{font-size:1.0625rem;font-weight:600;letter-spacing:0;text-transform:none;color:#fff;margin:0 0 .75rem}
.ph-pied ul{list-style:none;margin:0;padding:0}
.ph-pied a{color:#e4e9ff;text-decoration:none}
.ph-pied ul a{display:inline-block;padding:.3125rem 0;font-size:1rem}
.ph-pied a:hover{color:#fff;text-decoration:underline;text-underline-offset:4px}
.ph-pied a:focus-visible{outline:3px solid #fff;outline-offset:3px;border-radius:.25rem}
.ph-pied-bas{border-top:1px solid rgba(255,255,255,.28);padding:1.25rem 0 max(1.25rem,env(safe-area-inset-bottom));display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.5rem 1.75rem;font-size:1rem}
.ph-pied-legal{display:flex;flex-wrap:wrap;gap:.25rem 1.5rem}.ph-pied-legal a{padding:.375rem 0}
.ph-pied-copy{color:#e4e9ff;margin:0}
@media (max-width:1100px){.ph-pied-haut{grid-template-columns:minmax(0,1fr)}.ph-pied-txt{max-width:60ch}}
/* Téléphone : une rubrique par ligne, à ouvrir au doigt. Sans script, tout reste ouvert. */
@media (max-width:760px){
 .ph-pied{padding-top:2rem}.ph-pied-haut{gap:1.375rem;padding-bottom:.875rem}
 .ph-pied-marque{margin-bottom:.625rem;font-size:1.3rem}.ph-pied-logo{width:2.375rem;height:2.375rem;border-radius:.625rem}.ph-pied-txt{font-size:.98rem}
 .ph-pied-cols{grid-template-columns:minmax(0,1fr);gap:0;border-top:1px solid rgba(255,255,255,.28)}
 .ph-pied-g{border-bottom:1px solid rgba(255,255,255,.28)}
 .ph-pied summary{pointer-events:auto;cursor:pointer;display:flex;align-items:center;justify-content:space-between;min-height:3.25rem}
 .ph-pied summary:focus-visible{outline:3px solid #fff;outline-offset:-3px;border-radius:.375rem}
 .ph-pied summary::after{content:"";width:.5625rem;height:.5625rem;margin-right:.375rem;border:solid #fff;border-width:0 2px 2px 0;transform:translateY(-2px) rotate(45deg);transition:transform .2s}
 .ph-pied-g[open] summary::after{transform:translateY(2px) rotate(225deg)}
 .ph-pied h4{margin:0}
 .ph-pied ul{display:grid;grid-template-columns:repeat(auto-fit,minmax(8.75rem,1fr));gap:0 1rem;padding-bottom:.75rem}.ph-pied ul a{padding:.6875rem 0}
 .ph-pied-bas{border-top:0;padding-top:.375rem;font-size:.92rem}.ph-pied-legal{gap:0 1.25rem}.ph-pied-legal a{padding:.6875rem 0}
}
@media print{.ph-pied{display:none}}
</style>
<footer class="ph-pied">
    <div class="ph-pied-in">
        <div class="ph-pied-haut">
            <div>
                <div class="ph-pied-marque">
                    <div class="ph-pied-logo"><?= \App\Support\Ui\Plateforme::symbole() ?></div>
                    <?= $phPiedNom ?>
                </div>
                <p class="ph-pied-txt"><?= htmlspecialchars(ph_texte_pied()) ?></p>
                <?php if ($phPiedMail = \App\Support\Ui\Plateforme::email()): ?><p class="ph-pied-txt" style="margin-top:.625rem"><a href="mailto:<?= htmlspecialchars($phPiedMail) ?>" style="display:inline-block;padding:.625rem 0"><?= htmlspecialchars($phPiedMail) ?></a></p><?php endif; ?>
                <div style="margin-top:1.125rem"><?= \App\Support\Ui\Plateforme::rangee(true) ?></div>
            </div>
            <div class="ph-pied-cols"><?php foreach (ph_liens_site(! empty($phPiedAccueil)) as $phTitre => $phLiens): ?>
            <details class="ph-pied-g" open>
                <summary><h4><?= htmlspecialchars($phTitre) ?></h4></summary>
                <ul><?php foreach ($phLiens as [$phUrl, $phLib]): ?><li><a href="<?= htmlspecialchars($phUrl) ?>"><?= htmlspecialchars($phLib) ?></a></li><?php endforeach; ?></ul>
            </details>
            <?php endforeach; ?></div>
        </div>
        <div class="ph-pied-bas">
            <div class="ph-pied-legal"><?php foreach (ph_liens_legaux() as [$phUrl, $phLib]): ?><a href="<?= htmlspecialchars($phUrl) ?>"><?= htmlspecialchars($phLib) ?></a><?php endforeach; ?></div>
            <p class="ph-pied-copy">© <?= date('Y') ?> <?= $phPiedNom ?>. Tous droits réservés.</p>
        </div>
    </div>
</footer>
<script>
/* Pied de page : rubriques fermées sur téléphone, toujours ouvertes sur un écran large. */
(function(){var q=window.matchMedia('(max-width:760px)'),g=document.querySelectorAll('.ph-pied-g');function f(){g.forEach(function(d){d.open=!q.matches})}f();q.addEventListener&&q.addEventListener('change',f)})();
</script>
