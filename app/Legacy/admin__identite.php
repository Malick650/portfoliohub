<?php
/* Paramètres › Réseaux et contact (D-066) — inclus par admin_settings.php. Enregistrement : App\Support\Ui\Plateforme::enregistrer(). */
use App\Support\Ui\Plateforme;

$idV = fn (string $k, string $d = '') => htmlspecialchars((string) ($error !== '' && ($_POST['action'] ?? '') === 'save_identite' ? ($_POST[$k] ?? '') : ($settings[$k] ?? $d)));
$idSave = '<svg viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/></svg>';
?>
<style>
.id-res{display:flex;align-items:center;gap:.75rem;margin-bottom:.75rem}
.id-res>span{width:2.5rem;height:2.5rem;border-radius:50%;display:grid;place-items:center;background:#fff;border:1px solid var(--border);flex-shrink:0}
.id-res>div{flex:1;min-width:0}
.id-res label{display:block;font-size:.875rem;font-weight:600;color:var(--text-2);margin-bottom:.25rem}
.id-res input,.id-txt{width:100%;padding:.5625rem .8125rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;color:var(--text);background:var(--bg);outline:none}
.id-res input:focus,.id-txt:focus{border-color:var(--accent)}
.id-txt{resize:vertical;min-height:5.75rem;line-height:1.5}
@media(max-width:600px){.id-res input,.id-txt{font-size:1rem}#tab-identite .btn-save{width:100%;justify-content:center}}
</style>
<form method="POST" data-ph-ajax data-ph-regions=".content" novalidate><?= csrf_field() ?>
<input type="hidden" name="action" value="save_identite">
<div class="settings-grid">
    <div>
        <div class="card">
            <div class="card-header"><div><div class="card-title">Section « Suivez-nous » de l'accueil</div><div class="card-sub">En bas de la page d'accueil. Elle apparaît dès qu'un réseau ou WhatsApp est renseigné.</div></div></div>
            <div class="card-body">
                <div class="toggle-row" style="padding-top:0;margin-bottom:.875rem">
                    <div class="toggle-row-info"><div class="toggle-row-label">Afficher la section</div></div>
                    <label class="toggle"><input type="checkbox" name="suivez_afficher" aria-label="Afficher la section" <?= ($settings['suivez_masquer'] ?? '0') === '1' ? '' : 'checked' ?>><span class="toggle-slider"></span></label>
                </div>
                <div class="form-group"><label for="idTitre">Titre</label><input type="text" id="idTitre" name="suivez_titre" maxlength="80" value="<?= $idV('suivez_titre') ?>" placeholder="<?= htmlspecialchars(Plateforme::titreParDefaut()) ?>"></div>
                <div class="form-group" style="margin-bottom:0"><label for="idTexte">Texte</label><textarea class="id-txt" id="idTexte" name="suivez_texte" maxlength="400" placeholder="<?= htmlspecialchars(Plateforme::texteParDefaut()) ?>"><?= $idV('suivez_texte') ?></textarea><div class="form-hint">Laissez vide pour garder le texte proposé.</div></div>
            </div>
        </div>
    </div>
    <div class="card" style="align-self:start">
        <div class="card-header"><div><div class="card-title">Contact et réseaux sociaux</div><div class="card-sub">Seuls les réseaux renseignés s'affichent, avec leur icône, sur l'accueil et dans les pieds de page.</div></div></div>
        <div class="card-body">
            <div class="id-res"><span><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg></span><div><label for="idMail">E-mail de contact</label><input type="email" id="idMail" name="contact_email" maxlength="190" value="<?= $idV('contact_email') ?>" placeholder="contact@votre-site.com" autocomplete="off"></div></div>
            <div class="id-res"><span style="color:#25d366"><?= Plateforme::icone('whatsapp') ?></span><div><label for="idWa">Numéro WhatsApp</label><input type="tel" id="idWa" name="social_whatsapp" value="<?= $idV('social_whatsapp') ?>" placeholder="+229 01 00 00 00 00" inputmode="tel"></div></div>
            <?php foreach (Plateforme::RESEAUX as $cle => [$nom, $couleur, , $exemple]): ?>
            <div class="id-res"><span style="color:<?= $couleur ?>"><?= Plateforme::icone($cle) ?></span><div><label for="id-<?= $cle ?>"><?= $nom ?></label><input type="url" id="id-<?= $cle ?>" name="social_<?= $cle ?>" value="<?= $idV('social_' . $cle) ?>" placeholder="<?= $exemple ?>"></div></div>
            <?php endforeach; ?>
            <div class="form-hint">Pour retirer un réseau, videz son champ puis enregistrez.</div>
        </div>
    </div>
</div>
<div class="form-actions" style="margin-top:0"><button type="submit" class="btn-save"><?= $idSave ?>Enregistrer</button></div>
</form>
