<?php
/* Paramètres › Général : choix du logo, à côté du nom (D-105). Inclus dans le formulaire « save_settings ». Le logo choisi s'affiche partout :
   en-tête, pieds de page, connexion, tableau de bord, administration, onglet du navigateur, application installée, e-mails, reçus, partages. */
use App\Support\Ui\Plateforme;

$idLogo = Plateforme::logo();
?>
<style>
.id-logo{display:flex;align-items:center;gap:1.125rem;flex-wrap:wrap}
.id-logo-v{width:5.5rem;height:5.5rem;border-radius:1.125rem;background:#173dff;color:#fff;display:grid;place-items:center;overflow:hidden;border:1px solid var(--border);flex-shrink:0}
.id-logo-v>svg{width:2.5rem;height:2.5rem}
.id-btns{display:flex;flex-wrap:wrap;gap:.5rem}
.id-btns .btn-secondary svg{width:.9375rem;height:.9375rem;stroke:currentColor;fill:none;stroke-width:2}
.id-btns .id-suppr{color:var(--danger)}.id-btns .id-suppr:hover{border-color:var(--danger);color:var(--danger)}
</style>
<div class="form-group">
<label>Logo de l'application</label>
                <div class="id-logo">
                    <div class="id-logo-v" id="idLogoV" data-origine="<?= htmlspecialchars('<img src="' . \App\Services\Marque::url('icone-192.png') . '" alt="">') ?>"><?= Plateforme::symbole() ?></div>
                    <div>
                        <div class="id-btns">
                            <label class="btn-secondary" for="idLogo" tabindex="0"><svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg><?= $idLogo ? 'Changer le logo' : 'Ajouter un logo' ?></label>
                            <?php if ($idLogo): ?><button type="button" class="btn-secondary id-suppr" onclick="idRetirerLogo(this)"><svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6M10 11v6M14 11v6M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg>Retirer</button><?php endif; ?>
                        </div>
                        <div class="form-hint" id="idLogoAide">Il s'affichera partout sur la plateforme. Image carrée conseillée, PNG, JPG ou WebP, 3 Mo au maximum.</div>
                    </div>
                </div>
                <input type="file" name="logo" id="idLogo" accept="image/png,image/jpeg,image/webp" hidden onchange="idVoirLogo(this)">
                <input type="hidden" name="logo_retirer" id="idRetirer" value="">
</div>
