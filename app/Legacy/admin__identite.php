<?php
/* Paramètres › Logo et réseaux (D-066) — inclus par admin_settings.php. Enregistrement : App\Support\Ui\Plateforme::enregistrer(). */
use App\Support\Ui\Plateforme;

$idV = fn (string $k, string $d = '') => htmlspecialchars((string) ($error !== '' && ($_POST['action'] ?? '') === 'save_identite' ? ($_POST[$k] ?? '') : ($settings[$k] ?? $d)));
$idLogo = Plateforme::logo();
$idSave = '<svg viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/></svg>';
?>
<style>
.id-logo{display:flex;align-items:center;gap:18px;flex-wrap:wrap}
.id-logo-v{width:88px;height:88px;border-radius:18px;background:#173dff;color:#fff;display:grid;place-items:center;overflow:hidden;border:1px solid var(--border);flex-shrink:0}
.id-logo-v>svg{width:40px;height:40px}
.id-btns{display:flex;flex-wrap:wrap;gap:8px}
.id-btns .btn-secondary svg{width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:2}
.id-btns .id-suppr{color:var(--danger)}.id-btns .id-suppr:hover{border-color:var(--danger);color:var(--danger)}
.id-res{display:flex;align-items:center;gap:12px;margin-bottom:12px}
.id-res>span{width:40px;height:40px;border-radius:50%;display:grid;place-items:center;background:#fff;border:1px solid var(--border);flex-shrink:0}
.id-res>div{flex:1;min-width:0}
.id-res label{display:block;font-size:12.5px;font-weight:600;color:var(--text-2);margin-bottom:4px}
.id-res input,.id-txt{width:100%;padding:9px 13px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:13px;color:var(--text);background:var(--bg);outline:none}
.id-res input:focus,.id-txt:focus{border-color:var(--accent)}
.id-txt{resize:vertical;min-height:92px;line-height:1.5}
@media(max-width:600px){.id-res input,.id-txt{font-size:16px}#tab-identite .btn-save{width:100%;justify-content:center}}
</style>
<form method="POST" enctype="multipart/form-data" data-ph-ajax data-ph-regions=".content" novalidate><?= csrf_field() ?>
<input type="hidden" name="action" value="save_identite">
<div class="settings-grid">
    <div>
        <div class="card">
            <div class="card-header"><div><div class="card-title">Logo de la plateforme</div><div class="card-sub">Affiché dans les menus, les pieds de page, les pages de connexion et l'onglet du navigateur.</div></div></div>
            <div class="card-body">
                <div class="id-logo">
                    <div class="id-logo-v" id="idLogoV" data-origine="<?= htmlspecialchars(Plateforme::SYMBOLE) ?>"><?= Plateforme::symbole() ?></div>
                    <div>
                        <div class="id-btns">
                            <label class="btn-secondary" for="idLogo" tabindex="0"><svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg><?= $idLogo ? 'Changer le logo' : 'Ajouter un logo' ?></label>
                            <?php if ($idLogo): ?><button type="button" class="btn-secondary id-suppr" onclick="idRetirerLogo(this)"><svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6M10 11v6M14 11v6M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg>Retirer</button><?php endif; ?>
                        </div>
                        <div class="form-hint" id="idLogoAide">Image carrée conseillée, PNG, JPG ou WebP, 3 Mo au maximum.</div>
                    </div>
                </div>
                <input type="file" name="logo" id="idLogo" accept="image/png,image/jpeg,image/webp" hidden onchange="idVoirLogo(this)">
                <input type="hidden" name="logo_retirer" id="idRetirer" value="">
            </div>
        </div>
        <div class="card">
            <div class="card-header"><div><div class="card-title">Section « Suivez-nous » de l'accueil</div><div class="card-sub">En bas de la page d'accueil. Elle apparaît dès qu'un réseau ou WhatsApp est renseigné.</div></div></div>
            <div class="card-body">
                <div class="toggle-row" style="padding-top:0;margin-bottom:14px">
                    <div class="toggle-row-info"><div class="toggle-row-label">Afficher la section</div></div>
                    <label class="toggle"><input type="checkbox" name="suivez_afficher" aria-label="Afficher la section" <?= ($settings['suivez_masquer'] ?? '0') === '1' ? '' : 'checked' ?>><span class="toggle-slider"></span></label>
                </div>
                <div class="form-group"><label for="idTitre">Titre</label><input type="text" id="idTitre" name="suivez_titre" maxlength="80" value="<?= $idV('suivez_titre') ?>" placeholder="<?= htmlspecialchars(Plateforme::titreParDefaut()) ?>"></div>
                <div class="form-group" style="margin-bottom:0"><label for="idTexte">Texte</label><textarea class="id-txt" id="idTexte" name="suivez_texte" maxlength="400" placeholder="<?= htmlspecialchars(Plateforme::texteParDefaut()) ?>"><?= $idV('suivez_texte') ?></textarea><div class="form-hint">Laissez vide pour garder le texte proposé.</div></div>
            </div>
        </div>
    </div>
    <div class="card" style="align-self:start">
        <div class="card-header"><div><div class="card-title">WhatsApp et réseaux sociaux</div><div class="card-sub">Seuls les réseaux renseignés s'affichent, avec leur icône, sur l'accueil et dans les pieds de page.</div></div></div>
        <div class="card-body">
            <div class="id-res"><span style="color:#25d366"><?= Plateforme::icone('whatsapp') ?></span><div><label for="idWa">Numéro WhatsApp</label><input type="tel" id="idWa" name="social_whatsapp" value="<?= $idV('social_whatsapp') ?>" placeholder="+229 01 00 00 00 00" inputmode="tel"></div></div>
            <?php foreach (Plateforme::RESEAUX as $cle => [$nom, $couleur, , $exemple]): ?>
            <div class="id-res"><span style="color:<?= $couleur ?>"><?= Plateforme::icone($cle) ?></span><div><label for="id-<?= $cle ?>"><?= $nom ?></label><input type="url" id="id-<?= $cle ?>" name="social_<?= $cle ?>" value="<?= $idV('social_' . $cle) ?>" placeholder="<?= $exemple ?>"></div></div>
            <?php endforeach; ?>
            <div class="form-hint">Pour retirer un réseau, videz son champ puis enregistrez.</div>
        </div>
    </div>
</div>
<div class="form-actions" style="margin-top:0"><button type="submit" class="btn-save"><?= $idSave ?>Enregistrer le logo et les réseaux</button></div>
</form>
