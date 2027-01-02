<?php /* Administration › Paramètres › Général : domaine principal et moteurs de recherche (D-097). */
$domActuel = \App\Support\Seo\Referencement::domaine();
$domIci = strtolower(request()->getHost());
$domPret = request()->isSecure() && $domIci !== 'localhost' && ! filter_var($domIci, FILTER_VALIDATE_IP);
$domBase = \App\Support\Seo\Referencement::base(); ?>
<div class="settings-grid" style="margin-top:1.5rem">
    <div class="card">
        <div class="card-header"><div><div class="card-title">Nom de domaine</div><div class="card-sub">L’adresse officielle du site. Les autres y renvoient toutes seules.</div></div></div>
        <div class="card-body">
            <div class="sysrow"><span class="sysrow-l">Vous êtes sur</span><span class="sysrow-r"><?= htmlspecialchars($domIci) ?></span></div>
            <div class="sysrow"><span class="sysrow-l">Domaine principal</span><span class="sysrow-r"><?= $domActuel !== '' ? htmlspecialchars($domActuel) : 'Aucun' ?></span></div>
            <form method="POST" data-ph-ajax data-ph-regions=".content" style="margin-top:1rem"><?= csrf_field() ?>
                <input type="hidden" name="action" value="save_domaine">
                <?php if ($domActuel !== ''): ?>
                    <p class="toggle-row-desc" style="margin-bottom:.75rem">Chaque ancien lien ouvre la même page sur <?= htmlspecialchars($domActuel) ?>.</p>
                    <button type="submit" name="choix" value="retirer" class="btn-save">Arrêter la redirection</button>
                <?php elseif ($domPret): ?>
                    <p class="toggle-row-desc" style="margin-bottom:.75rem">Faites-le quand cette adresse est bien votre nouveau domaine. Vous devrez vous reconnecter si vous veniez de l’ancienne adresse.</p>
                    <button type="submit" name="choix" value="activer" class="btn-save">Faire de <?= htmlspecialchars($domIci) ?> l’adresse du site</button>
                <?php else: ?>
                    <p class="toggle-row-desc">Reliez d’abord votre domaine à l’hébergement, puis ouvrez cette page avec lui, en https. Le bouton apparaîtra ici.</p>
                <?php endif; ?>
            </form>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><div><div class="card-title">Moteurs de recherche</div><div class="card-sub">Codes donnés par Google Search Console et Bing Webmaster Tools</div></div></div>
        <div class="card-body">
            <form method="POST" data-ph-ajax data-ph-regions=".content"><?= csrf_field() ?>
                <input type="hidden" name="action" value="save_domaine"><input type="hidden" name="choix" value="codes">
                <div class="form-group"><label for="vGoogle">Code Google</label><input type="text" id="vGoogle" name="verification_google" maxlength="300" value="<?= cfg($settings, 'verification_google', '') ?>" placeholder="Collez la balise ou le code"></div>
                <div class="form-group"><label for="vBing">Code Bing</label><input type="text" id="vBing" name="verification_bing" maxlength="300" value="<?= cfg($settings, 'verification_bing', '') ?>" placeholder="Collez la balise ou le code"></div>
                <div class="form-hint" style="margin-bottom:.75rem">Plan du site à leur donner : <?= htmlspecialchars($domBase) ?>/sitemap.xml</div>
                <button type="submit" class="btn-save">Enregistrer les codes</button>
            </form>
        </div>
    </div>
</div>
