<?php /* Pied de page partagé — toutes les pages publiques, accueil compris ($phPiedAccueil : ancres locales). Liens : pub__liens_site.php */
require_once app_path('Legacy/pub__liens_site.php');
$phPiedNom = htmlspecialchars(APP_NAME);
?>
<style>
/* Du petit téléphone (280 px) au très grand écran : les colonnes se rangent d'elles-mêmes, sans largeur fixe (D-105). */
.ph-pied{background:#1534d6;color:#fff;margin-top:clamp(48px,7vw,110px);padding:clamp(40px,5vw,88px) 0 0;font-family:'Inter',system-ui,sans-serif;font-size:17px;line-height:1.5;position:relative;overflow-wrap:anywhere}
.ph-pied *{box-sizing:border-box}
.ph-pied-in{max-width:1680px;margin:0 auto;padding:0 max(clamp(20px,3vw,56px),env(safe-area-inset-left))}
.ph-pied-haut{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,4fr);gap:40px clamp(32px,5vw,96px);padding-bottom:clamp(32px,4vw,64px)}
.ph-pied-cols{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:36px 32px}
.ph-pied-marque{display:flex;align-items:center;gap:12px;font-weight:600;font-size:24px;letter-spacing:-.02em;color:#fff;margin-bottom:16px}
.ph-pied-logo{width:44px;height:44px;background:#fff;color:#1534d6;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;overflow:hidden}
.ph-pied-logo svg{color:#1534d6;stroke:#1534d6}
.ph-pied-txt{color:#e4e9ff;line-height:1.6;margin:0;max-width:42ch}
.ph-pied h4{font-size:17px;font-weight:600;letter-spacing:0;text-transform:none;color:#fff;margin:0 0 12px}
.ph-pied ul{list-style:none;margin:0;padding:0}
.ph-pied a{color:#e4e9ff;text-decoration:none}
.ph-pied ul a{display:inline-block;padding:5px 0;font-size:16px}
.ph-pied a:hover{color:#fff;text-decoration:underline;text-underline-offset:4px}
.ph-pied a:focus-visible{outline:3px solid #fff;outline-offset:3px;border-radius:4px}
.ph-pied-bas{border-top:1px solid rgba(255,255,255,.28);padding:20px 0 max(20px,env(safe-area-inset-bottom));display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px 28px;font-size:16px}
.ph-pied-legal{display:flex;flex-wrap:wrap;gap:4px 24px}.ph-pied-legal a{padding:6px 0}
.ph-pied-copy{color:#e4e9ff;margin:0}
@media (max-width:1100px){.ph-pied-haut{grid-template-columns:minmax(0,1fr)}.ph-pied-txt{max-width:60ch}}
@media (max-width:760px){.ph-pied-cols{grid-template-columns:repeat(2,minmax(0,1fr));gap:32px 20px}.ph-pied ul a{padding:9px 0}.ph-pied-legal a{padding:9px 0}}
@media (max-width:330px){.ph-pied-cols{grid-template-columns:minmax(0,1fr)}}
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
                <div style="margin-top:18px"><?= \App\Support\Ui\Plateforme::rangee(true) ?></div>
            </div>
            <div class="ph-pied-cols"><?php foreach (ph_liens_site(! empty($phPiedAccueil)) as $phTitre => $phLiens): ?>
            <div>
                <h4><?= htmlspecialchars($phTitre) ?></h4>
                <ul><?php foreach ($phLiens as [$phUrl, $phLib]): ?><li><a href="<?= htmlspecialchars($phUrl) ?>"><?= htmlspecialchars($phLib) ?></a></li><?php endforeach; ?></ul>
            </div>
            <?php endforeach; ?></div>
        </div>
        <div class="ph-pied-bas">
            <div class="ph-pied-legal"><?php foreach (ph_liens_legaux() as [$phUrl, $phLib]): ?><a href="<?= htmlspecialchars($phUrl) ?>"><?= htmlspecialchars($phLib) ?></a><?php endforeach; ?></div>
            <p class="ph-pied-copy">© <?= date('Y') ?> <?= $phPiedNom ?>. Tous droits réservés.</p>
        </div>
    </div>
</footer>
