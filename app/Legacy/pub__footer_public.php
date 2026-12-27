<?php /* Pied de page partagé — connexion, inscription, mot de passe oublié, pages légales, page introuvable. Liens : pub__liens_site.php */
require_once app_path('Legacy/pub__liens_site.php');
$phPiedNom = htmlspecialchars(APP_NAME);
?>
<style>
.ph-pied{background:#0b1f4b;padding:40px 0 0;margin-top:60px;font-family:inherit}
.ph-pied *{box-sizing:border-box}
.ph-pied-in{max-width:1080px;margin:0 auto;padding:0 24px}
.ph-pied-haut{display:grid;grid-template-columns:1.6fr 1fr 1fr 1fr 1fr;gap:32px;padding-bottom:32px;border-bottom:1px solid rgba(255,255,255,.08)}
.ph-pied-marque{display:flex;align-items:center;gap:10px;font-weight:600;font-size:1.05rem;color:#fff;margin-bottom:12px}
.ph-pied-logo{width:34px;height:34px;background:#173dff;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.ph-pied-txt{font-size:.85rem;color:rgba(255,255,255,.72);line-height:1.7;margin:0;max-width:280px}
.ph-pied h4{font-size:.72rem;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:rgba(255,255,255,.72);margin:0 0 14px}
.ph-pied ul{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:10px}
.ph-pied ul a{font-size:.85rem;color:rgba(255,255,255,.78);text-decoration:none;transition:color .2s}
.ph-pied a:hover{color:#fff}
.ph-pied-bas{padding:18px 0;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px}
.ph-pied-legal{display:flex;align-items:center;gap:16px;flex-wrap:wrap}
.ph-pied-legal a{font-size:.75rem;color:rgba(255,255,255,.7);text-decoration:none}
.ph-pied-copy{font-size:.75rem;color:rgba(255,255,255,.7);margin:0}
@media (max-width:860px){.ph-pied-haut{grid-template-columns:1fr 1fr}.ph-pied-haut>div:first-child{grid-column:1/-1}}
@media (max-width:480px){.ph-pied-haut{gap:28px 20px}.ph-pied ul a{display:inline-block;padding:2px 0}}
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
            <?php foreach (ph_liens_site(false) as $phTitre => $phLiens): ?>
            <div>
                <h4><?= htmlspecialchars($phTitre) ?></h4>
                <ul><?php foreach ($phLiens as [$phUrl, $phLib]): ?><li><a href="<?= htmlspecialchars($phUrl) ?>"><?= htmlspecialchars($phLib) ?></a></li><?php endforeach; ?></ul>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="ph-pied-bas">
            <div class="ph-pied-legal"><?php foreach (ph_liens_legaux() as [$phUrl, $phLib]): ?><a href="<?= htmlspecialchars($phUrl) ?>"><?= htmlspecialchars($phLib) ?></a><?php endforeach; ?></div>
            <p class="ph-pied-copy">© <?= date('Y') ?> <?= $phPiedNom ?>. Tous droits réservés.</p>
        </div>
    </div>
</footer>
