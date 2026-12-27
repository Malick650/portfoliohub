<?php /* Pied de page partagé — toutes les pages publiques, accueil compris ($phPiedAccueil : ancres locales). Liens : pub__liens_site.php */
require_once app_path('Legacy/pub__liens_site.php');
$phPiedNom = htmlspecialchars(APP_NAME);
?>
<style>
/* Du petit téléphone (280 px) au très grand écran : les colonnes se rangent d'elles-mêmes, sans largeur fixe (D-105). */
.ph-pied{background:#1534d6;color:#fff;margin-top:clamp(48px,7vw,110px);padding:clamp(40px,5vw,88px) 0 0;font-family:'Inter',system-ui,sans-serif;font-size:1.0625rem;line-height:1.5;position:relative;overflow-wrap:anywhere}
.ph-pied *{box-sizing:border-box}
.ph-pied-in{max-width:1680px;margin:0 auto;padding:0 max(clamp(20px,3vw,56px),env(safe-area-inset-left))}
.ph-pied-haut{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,4fr);gap:40px clamp(32px,5vw,96px);padding-bottom:clamp(32px,4vw,64px)}
.ph-pied-cols{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:36px 32px}
.ph-pied-marque{display:flex;align-items:center;gap:12px;font-weight:600;font-size:1.5rem;letter-spacing:-.02em;color:#fff;margin-bottom:16px}
.ph-pied-logo{width:44px;height:44px;background:#fff;color:#1534d6;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;overflow:hidden}
.ph-pied-logo svg{color:#1534d6;stroke:#1534d6}
.ph-pied-txt{color:#e4e9ff;line-height:1.6;margin:0;max-width:42ch}
.ph-pied summary{list-style:none;pointer-events:none}.ph-pied summary::-webkit-details-marker{display:none}
.ph-pied h4{font-size:1.0625rem;font-weight:600;letter-spacing:0;text-transform:none;color:#fff;margin:0 0 12px}
.ph-pied ul{list-style:none;margin:0;padding:0}
.ph-pied a{color:#e4e9ff;text-decoration:none}
.ph-pied ul a{display:inline-block;padding:5px 0;font-size:1rem}
.ph-pied a:hover{color:#fff;text-decoration:underline;text-underline-offset:4px}
.ph-pied a:focus-visible{outline:3px solid #fff;outline-offset:3px;border-radius:4px}
.ph-pied-bas{border-top:1px solid rgba(255,255,255,.28);padding:20px 0 max(20px,env(safe-area-inset-bottom));display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px 28px;font-size:1rem}
.ph-pied-legal{display:flex;flex-wrap:wrap;gap:4px 24px}.ph-pied-legal a{padding:6px 0}
.ph-pied-copy{color:#e4e9ff;margin:0}
@media (max-width:1100px){.ph-pied-haut{grid-template-columns:minmax(0,1fr)}.ph-pied-txt{max-width:60ch}}
/* Téléphone : une rubrique par ligne, à ouvrir au doigt. Sans script, tout reste ouvert. */
@media (max-width:760px){
 .ph-pied{padding-top:32px}.ph-pied-haut{gap:22px;padding-bottom:14px}
 .ph-pied-marque{margin-bottom:10px;font-size:1.3rem}.ph-pied-logo{width:38px;height:38px;border-radius:10px}.ph-pied-txt{font-size:.98rem}
 .ph-pied-cols{grid-template-columns:minmax(0,1fr);gap:0;border-top:1px solid rgba(255,255,255,.28)}
 .ph-pied-g{border-bottom:1px solid rgba(255,255,255,.28)}
 .ph-pied summary{pointer-events:auto;cursor:pointer;display:flex;align-items:center;justify-content:space-between;min-height:52px}
 .ph-pied summary:focus-visible{outline:3px solid #fff;outline-offset:-3px;border-radius:6px}
 .ph-pied summary::after{content:"";width:9px;height:9px;margin-right:6px;border:solid #fff;border-width:0 2px 2px 0;transform:translateY(-2px) rotate(45deg);transition:transform .2s}
 .ph-pied-g[open] summary::after{transform:translateY(2px) rotate(225deg)}
 .ph-pied h4{margin:0}
 .ph-pied ul{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:0 16px;padding-bottom:12px}.ph-pied ul a{padding:11px 0}
 .ph-pied-bas{border-top:0;padding-top:6px;font-size:.92rem}.ph-pied-legal{gap:0 20px}.ph-pied-legal a{padding:11px 0}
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
                <?php if ($phPiedMail = \App\Support\Ui\Plateforme::email()): ?><p class="ph-pied-txt" style="margin-top:10px"><a href="mailto:<?= htmlspecialchars($phPiedMail) ?>" style="display:inline-block;padding:10px 0"><?= htmlspecialchars($phPiedMail) ?></a></p><?php endif; ?>
                <div style="margin-top:18px"><?= \App\Support\Ui\Plateforme::rangee(true) ?></div>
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
