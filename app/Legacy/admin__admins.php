<?php
/* Paramètres › Administrateurs (D-108) — inclus par admin_settings.php, super administrateur seulement. Règles : App\Support\Admin\Droits. */
use App\Support\Admin\Droits;

$droitsGrille = function (array $coches, string $form = ''): void {
    $groupe = ''; ?>
    <div class="dr-tete"><span>Sections ouvertes : <b data-dr-n><?= count($coches) ?></b> sur <?= count(Droits::SECTIONS) ?></span>
        <button type="button" class="dr-tout" data-dr="1">Tout cocher</button><button type="button" class="dr-tout" data-dr="0">Tout décocher</button></div>
    <?php foreach (Droits::SECTIONS as $cle => [$nom, $texte, , $g, $icone]):
        if ($g !== $groupe) { echo $groupe !== '' ? '</div></fieldset>' : '', '<fieldset class="dr-groupe"><legend>' . $g . '</legend><div class="dr-grille">'; $groupe = $g; } ?>
        <label class="dr-case"><input type="checkbox" name="permissions[]" value="<?= $cle ?>"<?= $form !== '' ? ' form="' . $form . '"' : '' ?><?= in_array($cle, $coches, true) ? ' checked' : '' ?>>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $icone ?>"/></svg><span><b><?= $nom ?></b><small><?= $texte ?></small></span><i aria-hidden="true"></i></label>
    <?php endforeach;
    echo '</div></fieldset>';
};
$alertesGrille = function (array $coches, array $sections): void { ?>
    <fieldset class="dr-groupe dr-alertes"><legend>Alertes reçues</legend><div class="dr-grille">
    <?php foreach (Droits::ALERTES as $cle => [$nom, $texte, $section]): $ferme = ! in_array($section, $sections, true); ?>
        <label class="dr-case<?= $ferme ? ' ferme' : '' ?>" data-besoin="<?= $section ?>"><input type="checkbox" name="alertes[]" value="<?= $cle ?>"<?= in_array($cle, $coches, true) ? ' checked' : '' ?><?= $ferme ? ' disabled' : '' ?>>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= str_ends_with($cle, '_mail') ? 'M4 4h16a2 2 0 012 2v12a2 2 0 01-2 2H4a2 2 0 01-2-2V6a2 2 0 012-2M22 6l-10 7L2 6' : 'M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 01-3.46 0' ?>"/></svg><span><b><?= $nom ?></b><small><?= $texte ?></small><em>Ouvrez d’abord « <?= Droits::SECTIONS[$section][0] ?> »</em></span><i aria-hidden="true"></i></label>
    <?php endforeach; ?>
    </div></fieldset>
<?php };
?>
<style>
.dr-tete{display:flex;align-items:center;flex-wrap:wrap;gap:.5rem;padding:1rem 1.25rem .25rem;font-size:.875rem;color:var(--text-2)}.dr-tete>span{flex:1 1 12.5rem}.dr-tete b{color:var(--text)}
.dr-tout{min-height:2.5rem;padding:0 .875rem;border:1px solid var(--border);border-radius:.5rem;background:var(--surface);color:var(--text);font:600 .875rem var(--font-body);cursor:pointer}.dr-tout:hover{border-color:var(--accent)}
.dr-groupe{border:0;margin:0;padding:.75rem 1.25rem .25rem;min-width:0}.dr-groupe legend{padding:0;margin-bottom:.5rem;font-size:.875rem;font-weight:600;color:var(--text-3)}
.dr-grille{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,17rem),1fr));gap:.625rem}
.dr-case{position:relative;display:flex;align-items:center;gap:.75rem;min-height:3.75rem;padding:.625rem .75rem;border:1px solid var(--border);border-radius:.625rem;background:var(--surface);cursor:pointer}
.dr-case input{position:absolute;opacity:0;width:100%;height:100%;inset:0;margin:0;cursor:pointer}
.dr-case svg{width:1.25rem;height:1.25rem;flex:0 0 auto;fill:none;stroke:var(--text-3);stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.dr-case span{flex:1;min-width:0}.dr-case b{display:block;font-size:.875rem;font-weight:600;color:var(--text)}.dr-case small{display:block;margin-top:1px;font-size:.875rem;line-height:1.4;color:var(--text-3)}
.dr-case i{width:1.25rem;height:1.25rem;flex:0 0 auto;border:1.5px solid var(--text-3);border-radius:.3125rem;background:var(--surface)}
.dr-case:hover{border-color:var(--accent)}.dr-case:has(:checked){border-color:var(--accent);background:var(--accent-soft)}.dr-case:has(:checked) svg{stroke:var(--accent)}
.dr-case:has(:checked) i{border-color:var(--accent);background:var(--accent) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23fff' stroke-width='3.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M20 6L9 17l-5-5'/%3E%3C/svg%3E") center/14px no-repeat}
.dr-case:focus-within{outline:2px solid var(--accent);outline-offset:2px}
.dr-case em{display:none;margin-top:.125rem;font-size:.875rem;font-style:normal;color:var(--warning)}.dr-case.ferme{opacity:.6;cursor:default}.dr-case.ferme em{display:block}.dr-case.ferme small{display:none}.dr-case.ferme:has(:checked){border-color:var(--border);background:var(--surface)}.dr-case.ferme:has(:checked) i{background:none;border-color:var(--text-3)}
.dr-note{margin:.75rem 1.25rem 0;font-size:.875rem;line-height:1.5;color:var(--text-3)}
.dr-pied{display:flex;justify-content:flex-end;margin-top:1rem;padding:.875rem 1.25rem;border-top:1px solid var(--border)}
.dr-pied button{display:inline-flex;align-items:center;justify-content:center;min-height:2.75rem}
.dr-mdp{border-top:1px solid var(--border)}.dr-mdp summary{display:flex;align-items:center;gap:.5rem;min-height:3rem;padding:0 1.25rem;font-size:.875rem;font-weight:600;color:var(--text);cursor:pointer;list-style:none}
.dr-mdp summary::-webkit-details-marker{display:none}.dr-mdp summary::after{content:"";width:.5rem;height:.5rem;margin-left:auto;border:solid var(--text-3);border-width:0 2px 2px 0;transform:rotate(45deg);transition:transform .2s}.dr-mdp[open] summary::after{transform:rotate(-135deg)}
.dr-champs{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,15rem),1fr));gap:.875rem;padding:.25rem 1.25rem 0}.dr-champs .form-group{margin:0}
#tab-admins .admin-card{margin-bottom:1.25rem}#tab-admins .al-name{font-size:.9375rem}#tab-admins .al-meta{white-space:normal;overflow-wrap:anywhere}
@media(max-width:700px){.dr-tete,.dr-champs,.dr-pied,.dr-mdp summary{padding-left:.875rem;padding-right:.875rem}.dr-groupe{padding-left:.875rem;padding-right:.875rem}.dr-note{margin-left:.875rem;margin-right:.875rem}.dr-tete>span{flex:1 0 100%}.dr-tout{flex:1;min-height:2.75rem}.dr-pied button{width:100%}#tab-admins .admin-card-header{flex-wrap:wrap}}
@media(max-width:700px){#tab-admins input:not([type=checkbox]){font-size:1rem;min-height:2.875rem}}
</style>
<div class="card" style="margin-bottom:1.75rem">
    <div class="card-header"><div><div class="card-title">Ajouter un administrateur</div><div class="card-sub">Il n’ouvrira que les sections que vous cochez. Tout le reste lui est refusé.</div></div></div>
    <form method="POST" data-ph-ajax data-ph-regions=".content" id="addAdminForm"><?= csrf_field() ?>
        <input type="hidden" name="action" value="add_admin">
        <div class="dr-champs" style="padding-top:1rem">
            <div class="form-group"><label for="nvNom">Nom complet</label><input type="text" id="nvNom" name="fullname" maxlength="100" autocomplete="off" required></div>
            <div class="form-group"><label for="nvMail">Adresse e-mail</label><input type="email" id="nvMail" name="email" maxlength="190" autocomplete="off" required></div>
            <div class="form-group"><label for="newAdminPwd">Mot de passe</label><input type="password" name="password" id="newAdminPwd" placeholder="10 caractères au minimum" minlength="10" autocomplete="new-password" required oninput="checkPwdStrength(this.value,'pwdBar1')">
                <div class="pwd-strength"><div class="pwd-bar" id="pwdBar1"></div></div></div>
        </div>
        <p class="dr-note" style="margin-top:.5rem">Donnez-lui ce mot de passe vous-même : il ne sera plus jamais affiché.</p>
        <?php $droitsGrille(($error !== '' && ($_POST['action'] ?? '') === 'add_admin') ? Droits::valides($_POST['permissions'] ?? []) : []); ?>
        <?php $alertesGrille(($error !== '' && ($_POST['action'] ?? '') === 'add_admin') ? array_filter((array) ($_POST['alertes'] ?? []), 'is_string') : ['support', 'support_mail', 'paiements'], $error !== '' ? Droits::valides($_POST['permissions'] ?? []) : []); ?>
        <div class="dr-pied"><button type="submit" class="btn-save">Créer l’administrateur</button></div>
    </form>
</div>

<div class="section-title">Administrateurs (<?= count($adminsList) ?>)</div>
<?php foreach ($adminsList as $a): $id = (int) $a['id']; $moi = $id === (int) $adminId; ?>
<div class="admin-card">
    <div class="admin-card-header">
        <div class="al-av"><?php if (! empty($a['avatar_url'])): ?><img src="<?= htmlspecialchars($a['avatar_url']) ?>" alt=""><?php else: ?><?= htmlspecialchars($a['initials']) ?><?php endif; ?></div>
        <div class="al-info"><div class="al-name"><?= htmlspecialchars($a['fullname'] ?: '—') ?></div><div class="al-meta"><?= htmlspecialchars($a['email']) ?>, depuis le <?= \App\Support\Heure::date('d/m/Y', strtotime($a['created_at'])) ?></div></div>
        <?php if ($moi): ?><span class="al-badge you">Vous</span><?php endif; ?>
        <span class="al-badge <?= $a['has_all'] ? 'super' : 'you' ?>"><?= $a['has_all'] ? 'Super administrateur' : ($a['permissions'] ? count($a['permissions']) . ' section' . (count($a['permissions']) > 1 ? 's' : '') : 'Aucun accès') ?></span>
    </div>
    <?php if ($moi): ?>
    <p class="dr-note" style="margin-bottom:.875rem">Votre propre compte : ses droits ne se changent pas ici, pour que vous ne puissiez pas vous enfermer dehors. Vos alertes, si.</p>
    <form method="POST" data-ph-ajax data-ph-regions=".content"><?= csrf_field() ?>
        <input type="hidden" name="action" value="update_alertes">
        <?php $alertesGrille($a['alertes'], array_keys(Droits::SECTIONS)); ?>
        <div class="dr-pied"><button type="submit" class="btn-save">Enregistrer mes alertes</button></div>
    </form>
    <?php else: ?>
    <form method="POST" data-ph-ajax data-ph-regions=".content"><?= csrf_field() ?>
        <input type="hidden" name="action" value="update_permissions"><input type="hidden" name="admin_id" value="<?= $id ?>">
        <?php $droitsGrille($a['has_all'] ? array_keys(Droits::SECTIONS) : $a['permissions']); ?>
        <?php $alertesGrille($a['alertes'], $a['has_all'] ? array_keys(Droits::SECTIONS) : $a['permissions']); ?>
        <p class="dr-note"><?= $a['has_all'] ? 'Ce compte a tous les pouvoirs. Si vous enregistrez, il devient un administrateur limité aux sections cochées.' : 'Tout décocher et enregistrer lui ferme toute l’administration, tout de suite.' ?></p>
        <div class="dr-pied"><button type="submit" class="btn-save">Enregistrer les droits</button></div>
    </form>
    <?php if (($a['auth_method'] ?? 'email') !== 'google' && ($a['auth_method'] ?? '') !== 'facebook'): ?>
    <details class="dr-mdp"><summary>Changer son mot de passe</summary>
        <form method="POST" data-ph-ajax data-ph-regions=".content"><?= csrf_field() ?>
            <input type="hidden" name="action" value="change_admin_password"><input type="hidden" name="target_admin_id" value="<?= $id ?>">
            <div class="dr-champs">
                <div class="form-group"><label for="mp<?= $id ?>">Nouveau mot de passe</label><input type="password" id="mp<?= $id ?>" name="new_admin_password" placeholder="10 caractères au minimum" minlength="10" autocomplete="new-password" required oninput="checkPwdStrength(this.value,'pwdBar-<?= $id ?>')"><div class="pwd-strength"><div class="pwd-bar" id="pwdBar-<?= $id ?>"></div></div></div>
                <div class="form-group"><label for="mc<?= $id ?>">Le même, encore une fois</label><input type="password" id="mc<?= $id ?>" name="confirm_admin_password" autocomplete="new-password" required></div>
            </div>
            <div class="dr-pied"><button type="submit" class="btn-save">Enregistrer le mot de passe</button></div>
        </form>
    </details>
    <?php endif; ?>
    <?php endif; ?>
</div>
<?php endforeach; ?>
